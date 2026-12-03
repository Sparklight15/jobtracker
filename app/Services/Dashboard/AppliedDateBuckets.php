<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\JobPosting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Memotong waktu menjadi blok-blok berurutan (mundur dari tanggal akhir) dan mengelompokkan
 * lowongan berdasarkan applied_at. Dipakai sparkline dan grafik tren agar pembagian waktunya sama.
 * Blok berupa pasangan [awal, akhir] bertanggal ISO, kedua ujung termasuk.
 */
final class AppliedDateBuckets
{
    public const DAYS_PER_WEEK = 7;

    /**
     * Blok sepanjang $stepDays hari, blok terakhir berakhir pada $end, blok tertua lebih dulu.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function rolling(CarbonImmutable $end, int $stepDays, int $count): array
    {
        $buckets = [];

        for ($i = 0; $i < $count; $i++) {
            $last = $end->subDays($stepDays * ($count - 1 - $i));
            $buckets[] = [$last->subDays($stepDays - 1)->toDateString(), $last->toDateString()];
        }

        return $buckets;
    }

    /**
     * Bulan kalender; bulan terakhir dipotong di $end supaya tidak memuat hari setelahnya.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function months(CarbonImmutable $end, int $count): array
    {
        $buckets = [];

        for ($i = 0; $i < $count; $i++) {
            $start = $end->startOfMonth()->subMonths($count - 1 - $i);
            $buckets[] = [$start->toDateString(), $start->endOfMonth()->min($end)->toDateString()];
        }

        return $buckets;
    }

    /**
     * @param  Collection<int, JobPosting>  $jobs
     * @param  array{0: string, 1: string}  $bucket
     * @return Collection<int, JobPosting>
     */
    public function jobsIn(Collection $jobs, array $bucket): Collection
    {
        [$start, $last] = $bucket;

        return $jobs->filter(function (JobPosting $job) use ($start, $last): bool {
            $date = $job->applied_at->toDateString();

            return $date >= $start && $date <= $last;
        });
    }
}
