<?php

declare(strict_types=1);

namespace App\Actions\Jobs;

use App\Models\JobPosting;

/** Soft delete: riwayat status tetap ada, dan status/opsi yang dipakainya tetap bisa diarsipkan. */
final class DeleteJobAction
{
    public function execute(JobPosting $job): void
    {
        $job->delete();
    }
}
