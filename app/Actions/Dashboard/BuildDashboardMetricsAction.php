<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\StageKey;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Menghitung metrik kartu Dashboard. Semua aturan memakai stage_key, bukan nama status.
 * Periode ditentukan oleh applied_at; pembanding = rentang sama panjang tepat sebelumnya.
 */
final class BuildDashboardMetricsAction
{
    private const SPARK_WEEKS = 10;

    /**
     * @return array<string, mixed>
     */
    public function execute(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $length = (int) $from->diffInDays($to) + 1;
        $prevTo = $from->subDay();
        $prevFrom = $prevTo->subDays($length - 1);

        $current = $this->summarize($user, $from, $to);
        $previous = $this->summarize($user, $prevFrom, $prevTo);

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'applied' => $current['applied'],
            'response_rate' => $current['response_rate'],
            'interview_rate' => $current['interview_rate'],
            'avg_days_to_apply' => $current['avg_days'],
            'ghosted' => $this->ghosted($user),
            'deadline_soon' => $this->deadlineSoon($user),
            'delta' => [
                'applied_pct' => $previous['applied'] > 0
                    ? round(($current['applied'] - $previous['applied']) / $previous['applied'] * 100, 1)
                    : null,
                'response_rate' => round($current['response_rate'] - $previous['response_rate'], 1),
                'interview_rate' => round($current['interview_rate'] - $previous['interview_rate'], 1),
                'avg_days' => round($current['avg_days'] - $previous['avg_days'], 1),
            ],
            'spark_applied' => $this->weeklyApplied($user, $to),
        ];
    }

    /**
     * @return array{applied: int, response_rate: float, interview_rate: float, avg_days: float}
     */
    private function summarize(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $jobs = $user->jobPostings()
            ->whereBetween('applied_at', [$from->toDateString(), $to->toDateString()])
            ->get(['id', 'found_at', 'applied_at']);

        $total = $jobs->count();

        if ($total === 0) {
            return ['applied' => 0, 'response_rate' => 0.0, 'interview_rate' => 0.0, 'avg_days' => 0.0];
        }

        $ids = $jobs->pluck('id')->all();
        $responded = $this->reached($ids, [
            StageKey::Screening, StageKey::Interview, StageKey::Offering, StageKey::Accepted, StageKey::Rejected,
        ]);
        $interviewed = $this->reached($ids, [StageKey::Interview, StageKey::Offering, StageKey::Accepted]);

        $days = $jobs->avg(fn ($job) => max(0, (int) $job->found_at->diffInDays($job->applied_at)));

        return [
            'applied' => $total,
            'response_rate' => round($responded / $total * 100, 1),
            'interview_rate' => round($interviewed / $total * 100, 1),
            'avg_days' => round((float) $days, 1),
        ];
    }

    /**
     * Jumlah lowongan yang pernah masuk salah satu tahap (menurut riwayat status).
     *
     * @param  list<int>  $jobIds
     * @param  list<StageKey>  $stages
     */
    private function reached(array $jobIds, array $stages): int
    {
        $values = array_map(fn (StageKey $stage) => $stage->value, $stages);

        return StatusHistory::query()
            ->whereIn('job_posting_id', $jobIds)
            ->whereHas('toStatus', fn ($query) => $query->whereIn('stage_key', $values))
            ->distinct()
            ->count('job_posting_id');
    }

    /** Masih berstatus "Dilamar" tetapi tidak berubah lebih dari 14 hari. */
    private function ghosted(User $user): int
    {
        return $user->jobPostings()
            ->whereHas('status', fn ($query) => $query->where('stage_key', StageKey::Applied->value))
            ->where('status_changed_at', '<', now()->subDays(14))
            ->count();
    }

    /** Belum dilamar, deadline dalam 7 hari ke depan (hari ini ikut). */
    private function deadlineSoon(User $user): int
    {
        return $user->jobPostings()
            ->whereHas('status', fn ($query) => $query->where('stage_key', StageKey::Unapplied->value))
            ->whereBetween('deadline', [today()->toDateString(), today()->addDays(7)->toDateString()])
            ->count();
    }

    /**
     * Jumlah lamaran per blok 7 hari, 10 blok, blok terakhir berakhir pada $to.
     *
     * @return list<int>
     */
    private function weeklyApplied(User $user, CarbonImmutable $to): array
    {
        $first = $to->subDays(self::SPARK_WEEKS * 7 - 1);

        $dates = $user->jobPostings()
            ->whereBetween('applied_at', [$first->toDateString(), $to->toDateString()])
            ->pluck('applied_at')
            ->map(fn ($date) => $date->toDateString());

        $series = [];

        for ($i = 0; $i < self::SPARK_WEEKS; $i++) {
            $end = $to->subDays(7 * (self::SPARK_WEEKS - 1 - $i));
            $start = $end->subDays(6)->toDateString();
            $stop = $end->toDateString();

            $series[] = $dates->filter(fn (string $d) => $d >= $start && $d <= $stop)->count();
        }

        return $series;
    }
}
