<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Deret mingguan untuk sparkline kartu metrik. Tiap blok = 7 hari berdasarkan
 * applied_at, blok terakhir berakhir pada $to.
 */
final class MetricSparklineService
{
    public function __construct(
        private readonly ApplicationStatsService $stats,
        private readonly AppliedDateBuckets $buckets,
    ) {}

    /**
     * Minggu tanpa lamaran digambar 0 (bukan dilewati) supaya sumbu waktunya tetap utuh.
     *
     * @return array{applied: list<int>, response_rate: list<float>, interview_rate: list<float>, avg_days: list<float>}
     */
    public function weekly(User $user, CarbonImmutable $to): array
    {
        $weeks = (int) config('saka.dashboard.spark_weeks');
        $blocks = $this->buckets->rolling($to, AppliedDateBuckets::DAYS_PER_WEEK, $weeks);
        $jobs = $this->stats->appliedBetween($user, $blocks[0][0], $to->toDateString());
        $reach = $this->stats->reach($jobs);
        $series = ['applied' => [], 'response_rate' => [], 'interview_rate' => [], 'avg_days' => []];

        foreach ($blocks as $block) {
            $summary = $this->stats->summarize($this->buckets->jobsIn($jobs, $block), $reach);

            $series['applied'][] = $summary['applied'];
            $series['response_rate'][] = $summary['response_rate'] ?? 0.0;
            $series['interview_rate'][] = $summary['interview_rate'] ?? 0.0;
            $series['avg_days'][] = $summary['avg_days'] ?? 0.0;
        }

        return $series;
    }
}
