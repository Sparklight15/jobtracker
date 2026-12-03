<?php

declare(strict_types=1);

namespace App\Actions\Options;

use App\Enums\RemovalResult;
use App\Models\JobPosting;
use App\Models\Option;

/** Hapus permanen bila belum pernah dipakai, arsipkan bila pernah dipakai lowongan. */
final class DeleteOptionAction
{
    public function execute(Option $option): RemovalResult
    {
        // withTrashed: lowongan yang sudah dihapus tetap menunjuk ke opsi ini (foreign key restrict).
        $isUsed = JobPosting::withTrashed()
            ->where($option->type->jobPostingColumn(), $option->id)
            ->exists();

        if (! $isUsed) {
            $option->forceDelete();

            return RemovalResult::Deleted;
        }

        $option->delete();

        return RemovalResult::Archived;
    }
}
