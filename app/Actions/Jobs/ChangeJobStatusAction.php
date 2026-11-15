<?php

declare(strict_types=1);

namespace App\Actions\Jobs;

use App\Models\JobPosting;
use App\Models\Status;
use App\Models\StatusHistory;
use Illuminate\Support\Facades\DB;

/**
 * Memindahkan lowongan ke status lain: mencatat riwayat, memperbarui status_changed_at,
 * dan mengisi applied_at otomatis (hanya bila masih kosong) untuk tahap yang berarti melamar.
 */
final class ChangeJobStatusAction
{
    public function execute(JobPosting $job, Status $to): JobPosting
    {
        if ((int) $job->status_id === (int) $to->id) {
            return $job;
        }

        return DB::transaction(function () use ($job, $to) {
            StatusHistory::create([
                'job_posting_id' => $job->id,
                'from_status_id' => $job->status_id,
                'to_status_id' => $to->id,
                'changed_at' => now(),
            ]);

            $job->status_id = $to->id;
            $job->status_changed_at = now();
            $job->applied_at ??= $to->impliedAppliedDate();
            $job->save();

            return $job;
        });
    }
}
