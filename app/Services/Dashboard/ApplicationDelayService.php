<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Sebaran jeda (hari) dari menemukan lowongan sampai melamar.
 * Jeda negatif (dilamar sebelum "ditemukan") dihitung 0.
 */
final class ApplicationDelayService
{
    public function __construct(private readonly ApplicationStatsService $stats) {}

    /**
     * @return array{total: int, buckets: list<array{label: string, count: int, height: float}>}
     */
    public function distribution(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $ranges = array_values((array) config('saka.dashboard.delay_buckets'));
        $counts = array_fill(0, count($ranges), 0);
        $total = 0;

        foreach ($this->stats->appliedBetween($user, $from->toDateString(), $to->toDateString()) as $job) {
            if ($job->found_at === null || $job->applied_at === null) {
                continue;
            }

            $days = max(0, (int) $job->found_at->diffInDays($job->applied_at, false));

            foreach ($ranges as $i => [$min, $max]) {
                if ($days >= $min && ($max === null || $days <= $max)) {
                    $counts[$i]++;
                    $total++;

                    break;
                }
            }
        }

        $peak = max($counts ?: [0]) ?: 1;
        $buckets = [];

        foreach ($ranges as $i => [$min, $max]) {
            $buckets[] = [
                'label' => $this->label($min, $max),
                'count' => $counts[$i],
                'height' => round($counts[$i] / $peak * 100, 2),
            ];
        }

        return ['total' => $total, 'buckets' => $buckets];
    }

    private function label(int $min, ?int $max): string
    {
        return match (true) {
            $max === null => '>'.($min - 1).' hr',
            $min === $max => $min.' hr',
            default => $min.'-'.$max.' hr',
        };
    }
}
