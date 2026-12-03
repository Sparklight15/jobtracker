<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\JobPosting;
use App\Models\User;
use App\Services\Dashboard\ApplicationSegmentService;
use Carbon\CarbonImmutable;

/**
 * Data widget segmentasi (donut, matriks, lokasi), "Prioritas vs hasil", dan heatmap listing.
 * Heatmap tidak mengikuti kalender: dia punya navigasi minggu/bulan sendiri.
 */
final class BuildDashboardSegmentsAction
{
    public function __construct(private readonly ApplicationSegmentService $segments) {}

    /**
     * @return array{segments: list<array<string, int|string>>, priority: list<array<string, int|string>>, listing: list<string>}
     */
    public function execute(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $data = $this->segments->build($user, $from, $to);

        return [
            'segments' => $data['rows'],
            'priority' => $data['priority'],
            'listing' => $this->listing($user),
        ];
    }

    /**
     * @return list<string>
     */
    private function listing(User $user): array
    {
        return $user->jobPostings()
            ->latest('created_at')
            ->limit((int) config('saka.dashboard.listing_max'))
            ->get(['id', 'created_at'])
            ->map(fn (JobPosting $job) => $job->created_at?->format('Y-m-d H:i:s'))
            ->filter()
            ->values()
            ->all();
    }
}
