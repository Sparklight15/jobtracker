<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Deret waktu untuk dua grafik tren Dashboard. Semua jendela berakhir pada $to dan
 * dikelompokkan menurut applied_at, jadi "dibalas" = lamaran dari blok itu yang kemudian dibalas
 * (selaras dengan kartu Response Rate).
 */
final class ApplicationTrendService
{
    public function __construct(
        private readonly ApplicationStatsService $stats,
        private readonly AppliedDateBuckets $buckets,
    ) {}

    /**
     * Batang "Tren Lamaran". date = hari pertama blok (minggu) atau tanggal 1 (bulan).
     *
     * @return array{week: list<array{date: string, count: int}>, month: list<array{date: string, count: int}>}
     */
    public function applications(User $user, CarbonImmutable $to): array
    {
        $weeks = $this->buckets->rolling(
            $to,
            AppliedDateBuckets::DAYS_PER_WEEK,
            (int) config('saka.dashboard.bar_weeks'),
        );
        $months = $this->buckets->months($to, (int) config('saka.dashboard.bar_months'));

        return [
            'week' => $this->counts($user, $weeks, $to),
            'month' => $this->counts($user, $months, $to),
        ];
    }

    /**
     * Garis "Dikirim vs Dibalas". Kunci = panjang jendela (hari), date = hari terakhir blok.
     *
     * @return array<int, list<array{date: string, applied: int, resp: int}>>
     */
    public function funnel(User $user, CarbonImmutable $to): array
    {
        $series = [];

        foreach ((array) config('saka.dashboard.funnel_ranges') as $days => $range) {
            $blocks = $this->buckets->rolling($to, (int) $range['step_days'], (int) $range['points']);
            $series[(int) $days] = $this->funnelPoints($user, $blocks, $to);
        }

        return $series;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $blocks
     * @return list<array{date: string, count: int}>
     */
    private function counts(User $user, array $blocks, CarbonImmutable $to): array
    {
        $jobs = $this->stats->appliedBetween($user, $blocks[0][0], $to->toDateString());

        return array_map(fn (array $block) => [
            'date' => $block[0],
            'count' => $this->buckets->jobsIn($jobs, $block)->count(),
        ], $blocks);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $blocks
     * @return list<array{date: string, applied: int, resp: int}>
     */
    private function funnelPoints(User $user, array $blocks, CarbonImmutable $to): array
    {
        $jobs = $this->stats->appliedBetween($user, $blocks[0][0], $to->toDateString());
        $responded = $this->stats->respondedIds($jobs);

        return array_map(function (array $block) use ($jobs, $responded): array {
            $inBlock = $this->buckets->jobsIn($jobs, $block);

            return [
                'date' => $block[1],
                'applied' => $inBlock->count(),
                'resp' => $this->stats->countReached($inBlock, $responded),
            ];
        }, $blocks);
    }
}
