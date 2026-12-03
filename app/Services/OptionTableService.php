<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Collection;

/** Menyusun tabel Opsi dari daftar per kolom: baris ke-n = opsi ke-n di tiap kolom. */
class OptionTableService
{
    /**
     * @param  array<string, Collection<int, mixed>>  $columns
     * @return list<array<string, mixed>> null = sel kosong
     */
    public function rows(array $columns): array
    {
        $total = collect($columns)->map->count()->max();

        if (! $total) {
            return [];
        }

        return collect(range(0, $total - 1))
            ->map(fn (int $i) => collect($columns)
                ->map(fn (Collection $items) => $items->values()->get($i))
                ->all())
            ->all();
    }
}
