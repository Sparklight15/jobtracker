<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardState;
use App\Enums\StageKey;
use App\Models\User;
use App\Services\Dashboard\ApplicationStatsService;
use App\Services\Dashboard\MetricSparklineService;
use Carbon\CarbonImmutable;

/**
 * Menyusun metrik kartu Dashboard. Semua aturan memakai stage_key, bukan nama status.
 * Periode ditentukan oleh applied_at; pembanding = rentang sama panjang tepat sebelumnya.
 */
final class BuildDashboardMetricsAction
{
    public function __construct(
        private readonly ApplicationStatsService $stats,
        private readonly MetricSparklineService $sparklines,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);

        $current = $this->summarizePeriod($user, $from, $to);
        $previous = $this->summarizePeriod($user, $previousFrom, $previousTo);
        $totalJobs = $user->jobPostings()->count();

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'state' => $this->state($totalJobs, $current['applied']),
            'total_jobs' => $totalJobs,
            'applied' => $current['applied'],
            'response_rate' => $current['response_rate'],
            'interview_rate' => $current['interview_rate'],
            'avg_days_to_apply' => $current['avg_days'],
            'ghosted' => $this->ghosted($user),
            'deadline_soon' => $this->deadlineSoon($user),
            'delta' => $this->deltas($current, $previous),
            'spark' => $this->sparklines->weekly($user, $to),
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function previousRange(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $length = (int) $from->diffInDays($to) + 1;
        $previousTo = $from->subDay();

        return [$previousTo->subDays($length - 1), $previousTo];
    }

    /**
     * @return array{applied: int, response_rate: float|null, interview_rate: float|null, avg_days: float|null}
     */
    private function summarizePeriod(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $jobs = $this->stats->appliedBetween($user, $from->toDateString(), $to->toDateString());

        return $this->stats->summarize($jobs);
    }

    private function state(int $totalJobs, int $appliedInPeriod): DashboardState
    {
        if ($totalJobs === 0) {
            return DashboardState::NoJobs;
        }

        if ($appliedInPeriod === 0) {
            return DashboardState::EmptyPeriod;
        }

        return DashboardState::Ready;
    }

    /**
     * Delta null = tidak ada pembanding yang bermakna (periode lalu kosong), tampil "–".
     *
     * @param  array{applied: int, response_rate: float|null, interview_rate: float|null, avg_days: float|null}  $current
     * @param  array{applied: int, response_rate: float|null, interview_rate: float|null, avg_days: float|null}  $previous
     * @return array{applied_pct: float|null, response_rate: float|null, interview_rate: float|null, avg_days: float|null}
     */
    private function deltas(array $current, array $previous): array
    {
        return [
            'applied_pct' => $this->percentChange($current['applied'], $previous['applied']),
            'response_rate' => $this->difference($current['response_rate'], $previous['response_rate']),
            'interview_rate' => $this->difference($current['interview_rate'], $previous['interview_rate']),
            'avg_days' => $this->difference($current['avg_days'], $previous['avg_days']),
        ];
    }

    private function percentChange(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    private function difference(?float $current, ?float $previous): ?float
    {
        if ($current === null || $previous === null) {
            return null;
        }

        return round($current - $previous, 1);
    }

    /** Masih berstatus "Dilamar" tetapi tidak berubah melebihi batas hari di config. */
    private function ghosted(User $user): int
    {
        $limit = (int) config('saka.dashboard.ghosted_after_days');

        return $user->jobPostings()
            ->whereHas('status', fn ($query) => $query->where('stage_key', StageKey::Applied->value))
            ->where('status_changed_at', '<', now()->subDays($limit))
            ->count();
    }

    /** Belum dilamar, deadline dalam jendela hari di config (hari ini ikut). */
    private function deadlineSoon(User $user): int
    {
        $window = (int) config('saka.dashboard.deadline_window_days');

        return $user->jobPostings()
            ->whereHas('status', fn ($query) => $query->where('stage_key', StageKey::Unapplied->value))
            ->whereBetween('deadline', [today()->toDateString(), today()->addDays($window)->toDateString()])
            ->count();
    }
}
