<?php

declare(strict_types=1);

namespace App\Actions\Jobs;

use App\Models\JobPosting;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Membuat lowongan beserta baris riwayat status pertamanya, dalam satu transaksi. */
final class CreateJobAction
{
    /**
     * @param  array<string, mixed>  $data  hasil validasi (bukan input mentah)
     */
    public function execute(User $user, array $data): JobPosting
    {
        return DB::transaction(function () use ($user, $data) {
            $status = $user->statuses()->findOrFail($data['status_id']);

            $data['found_at'] = $data['found_at'] ?? Carbon::today();
            $data['applied_at'] = $data['applied_at'] ?? $status->impliedAppliedDate();
            $data['status_changed_at'] = now();

            $job = $user->jobPostings()->create($data);

            StatusHistory::create([
                'job_posting_id' => $job->id,
                'from_status_id' => null,
                'to_status_id' => $status->id,
                'changed_at' => now(),
            ]);

            return $job->refresh();
        });
    }
}
