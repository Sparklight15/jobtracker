<?php

declare(strict_types=1);

namespace App\Actions\Options;

use App\Enums\OptionType;
use App\Models\Option;
use App\Models\User;

/** Membuat opsi baru, atau menghidupkan kembali opsi terarsip yang namanya sama. */
final class CreateOptionAction
{
    public function execute(User $user, OptionType $type, string $value): Option
    {
        // Collation database tidak membedakan huruf besar-kecil, jadi "linkedin" menemukan "LinkedIn".
        $existing = $user->options()->withTrashed()
            ->where('type', $type->value)
            ->where('value', $value)
            ->first();

        if ($existing) {
            $existing->restore();
            $existing->update(['value' => $value]); // pakai ketikan terbaru

            return $existing;
        }

        return $user->options()->create([
            'type' => $type,
            'value' => $value,
            'weight' => $type === OptionType::Priority ? $this->nextWeight($user) : null,
            'sort_order' => $this->nextSortOrder($user, $type),
        ]);
    }

    // Arsip ikut dihitung supaya urutan dan bobot tidak bentrok dengan opsi yang bisa hidup lagi.
    private function nextSortOrder(User $user, OptionType $type): int
    {
        return (int) $user->options()->withTrashed()->where('type', $type->value)->max('sort_order') + 1;
    }

    private function nextWeight(User $user): int
    {
        return (int) $user->options()->withTrashed()
            ->where('type', OptionType::Priority->value)->max('weight') + 1;
    }
}
