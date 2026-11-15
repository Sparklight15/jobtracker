<?php

declare(strict_types=1);

namespace App\Actions\Statuses;

use App\Enums\RemovalResult;
use App\Exceptions\LastRequiredStatusException;
use App\Exceptions\StatusInUseException;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\StatusHistory;

/** Tolak (masih dipakai), arsipkan (pernah dipakai), atau hapus permanen (belum pernah dipakai). */
final class DeleteStatusAction
{
    public function execute(Status $status): RemovalResult
    {
        if ($status->jobPostings()->exists()) { // lowongan yang sudah dihapus tidak dihitung
            throw new StatusInUseException;
        }

        $this->ensureRequiredStageRemains($status);

        $everUsed = JobPosting::withTrashed()->where('status_id', $status->id)->exists()
            || StatusHistory::where('from_status_id', $status->id)
                ->orWhere('to_status_id', $status->id)->exists();

        if (! $everUsed) {
            $status->forceDelete();

            return RemovalResult::Deleted;
        }

        $status->delete();

        return RemovalResult::Archived;
    }

    private function ensureRequiredStageRemains(Status $status): void
    {
        if (! $status->stage_key->isRequired()) {
            return;
        }

        $othersLeft = $status->user->statuses()
            ->where('stage_key', $status->stage_key->value)
            ->whereKeyNot($status->id)
            ->exists();

        if (! $othersLeft) {
            throw new LastRequiredStatusException($status->stage_key);
        }
    }
}
