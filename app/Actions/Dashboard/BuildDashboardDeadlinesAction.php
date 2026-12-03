<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lowongan yang belum dilamar dan deadline-nya belum lewat, diurutkan dari yang terdekat.
 * Tidak mengikuti rentang kalender: selalu dihitung dari hari ini.
 */
final class BuildDashboardDeadlinesAction
{
    /**
     * @return Collection<int, JobPosting>
     */
    public function execute(User $user, CarbonImmutable $today): Collection
    {
        return $user->jobPostings()
            ->with(['priority', 'sentTo'])
            ->whereNotNull('deadline')
            ->whereDate('deadline', '>=', $today->toDateString())
            ->whereHas('status', fn ($q) => $q->where('stage_key', StageKey::Unapplied->value))
            ->orderBy('deadline')
            ->orderBy('id')
            ->limit((int) config('saka.dashboard.deadline_rows'))
            ->get();
    }
}
