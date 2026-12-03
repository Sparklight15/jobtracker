<?php

declare(strict_types=1);

namespace App\Actions\Jobs;

use App\Models\JobPosting;
use Illuminate\Support\Facades\DB;

/** Mengubah lowongan. Perpindahan status diserahkan ke ChangeJobStatusAction. */
final class UpdateJobAction
{
    public function __construct(private readonly ChangeJobStatusAction $changeStatus) {}

    /**
     * @param  array<string, mixed>  $data  hasil validasi (bukan input mentah)
     */
    public function execute(JobPosting $job, array $data): JobPosting
    {
        return DB::transaction(function () use ($job, $data) {
            $newStatusId = $data['status_id'] ?? null;
            unset($data['status_id']);

            $job->fill($data)->save(); // applied_at dari user diisi dulu, jadi tidak ditimpa otomatis

            if ($newStatusId !== null && (int) $newStatusId !== (int) $job->status_id) {
                $this->changeStatus->execute($job, $job->user->statuses()->findOrFail($newStatusId));
            }

            return $job->refresh();
        });
    }
}
