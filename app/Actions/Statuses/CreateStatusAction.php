<?php

declare(strict_types=1);

namespace App\Actions\Statuses;

use App\Enums\StageKey;
use App\Models\Status;
use App\Models\User;

/** Membuat status baru, atau menghidupkan kembali status terarsip dengan stage_key lamanya. */
final class CreateStatusAction
{
    public function execute(User $user, string $name, StageKey $stageKey): Status
    {
        $existing = $user->statuses()->withTrashed()->where('name', $name)->first();

        if ($existing) {
            // stage_key lama dipertahankan: mengubahnya akan mengubah arti riwayat dan metrik.
            $existing->restore();
            $existing->update(['name' => $name]);

            return $existing;
        }

        return $user->statuses()->create([
            'name' => $name,
            'stage_key' => $stageKey,
            'sort_order' => (int) $user->statuses()->withTrashed()->max('sort_order') + 1,
        ]);
    }
}
