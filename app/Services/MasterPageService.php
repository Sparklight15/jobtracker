<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JobPosting;
use App\Models\Option;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Menyiapkan data tiga tab Data Master sekaligus (eager loading, tanpa N+1). */
class MasterPageService
{
    /**
     * @return array{statuses: Collection, options: \Illuminate\Support\Collection, jobs: Collection}
     */
    public function forUser(User $user): array
    {
        return [
            'statuses' => $user->statuses()->orderBy('sort_order')->get(),
            'options' => $user->options()->orderBy('sort_order')->get()
                ->groupBy(fn (Option $option) => $option->type->value),
            'jobs' => $user->jobPostings()
                ->with(JobPosting::DISPLAY_RELATIONS)
                ->orderBy('found_at')->orderBy('id')
                ->get(),
        ];
    }
}
