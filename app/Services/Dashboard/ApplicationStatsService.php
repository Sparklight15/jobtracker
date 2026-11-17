<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Rumus metrik lamaran untuk sekumpulan lowongan. Satu-satunya tempat rumus ini
 * ditulis, jadi kartu, sparkline, dan grafik dijamin memakai hitungan yang sama.
 */
final class ApplicationStatsService
{
    /**
     * Tahap yang berarti perusahaan sudah membalas.
     *
     * @var list<StageKey>
     */
    private const RESPONDED = [
        StageKey::Screening, StageKey::Interview, StageKey::Offering, StageKey::Accepted, StageKey::Rejected,
    ];

    /**
     * Tahap yang berarti lamaran sampai ke interview.
     *
     * @var list<StageKey>
     */
    private const INTERVIEWED = [StageKey::Interview, StageKey::Offering, StageKey::Accepted];

    /**
     * Lowongan aktif milik user yang dilamar pada rentang tanggal (kedua ujung termasuk).
     * Kolom dibatasi seperlunya karena dihitung dalam jumlah besar.
     *
     * @return Collection<int, JobPosting>
     */
    public function appliedBetween(User $user, string $from, string $to): Collection
    {
        return $user->jobPostings()
            ->whereBetween('applied_at', [$from, $to])
            ->get(['id', 'found_at', 'applied_at']);
    }

    /**
     * Rate bernilai null kalau tidak ada lamaran, supaya tampilan bisa "–" (bukan 0%).
     * $reach boleh diisi dari luar agar banyak kelompok (mis. per minggu) memakai satu kali query.
     *
     * @param  Collection<int, JobPosting>  $jobs
     * @param  array{responded: array<int, int>, interviewed: array<int, int>}|null  $reach
     * @return array{applied: int, response_rate: float|null, interview_rate: float|null, avg_days: float|null}
     */
    public function summarize(Collection $jobs, ?array $reach = null): array
    {
        $total = $jobs->count();

        if ($total === 0) {
            return ['applied' => 0, 'response_rate' => null, 'interview_rate' => null, 'avg_days' => null];
        }

        $reach ??= $this->reach($jobs);

        return [
            'applied' => $total,
            'response_rate' => $this->percentage($jobs, $reach['responded']),
            'interview_rate' => $this->percentage($jobs, $reach['interviewed']),
            'avg_days' => round((float) $jobs->avg(fn (JobPosting $job) => $this->daysToApply($job)), 1),
        ];
    }

    /**
     * @param  Collection<int, JobPosting>  $jobs
     * @return array{responded: array<int, int>, interviewed: array<int, int>}
     */
    public function reach(Collection $jobs): array
    {
        return [
            'responded' => $this->respondedIds($jobs),
            'interviewed' => $this->interviewedIds($jobs),
        ];
    }

    /**
     * Id lowongan yang pernah masuk tahap "dibalas" (menurut riwayat status), id sebagai kunci.
     *
     * @param  Collection<int, JobPosting>  $jobs
     * @return array<int, int>
     */
    public function respondedIds(Collection $jobs): array
    {
        return $this->reachedIds($jobs->pluck('id')->all(), self::RESPONDED);
    }

    /**
     * @param  Collection<int, JobPosting>  $jobs
     * @return array<int, int>
     */
    public function interviewedIds(Collection $jobs): array
    {
        return $this->reachedIds($jobs->pluck('id')->all(), self::INTERVIEWED);
    }

    /**
     * @param  Collection<int, JobPosting>  $jobs
     * @param  array<int, int>  $reachedIds
     */
    public function countReached(Collection $jobs, array $reachedIds): int
    {
        return $jobs->filter(fn (JobPosting $job) => isset($reachedIds[$job->id]))->count();
    }

    /**
     * @param  Collection<int, JobPosting>  $jobs
     * @param  array<int, int>  $reachedIds
     */
    private function percentage(Collection $jobs, array $reachedIds): float
    {
        return round($this->countReached($jobs, $reachedIds) / $jobs->count() * 100, 1);
    }

    /** Selisih tidak pernah negatif, kalau tanggal diisi terbalik dianggap 0 hari. */
    private function daysToApply(JobPosting $job): int
    {
        return max(0, (int) $job->found_at->diffInDays($job->applied_at));
    }

    /**
     * @param  list<int>  $jobIds
     * @param  list<StageKey>  $stages
     * @return array<int, int> Id dijadikan kunci agar pengecekan cepat (isset).
     */
    private function reachedIds(array $jobIds, array $stages): array
    {
        $values = array_map(fn (StageKey $stage) => $stage->value, $stages);

        $ids = StatusHistory::query()
            ->whereIn('job_posting_id', $jobIds)
            ->whereHas('toStatus', fn ($query) => $query->whereIn('stage_key', $values))
            ->distinct()
            ->pluck('job_posting_id')
            ->all();

        return array_flip($ids);
    }
}
