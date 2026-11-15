<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JobPosting;
use App\Models\Option;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/** Menyiapkan data tiga tab Data Master sekaligus (eager loading, tanpa N+1). */
class MasterPageService
{
    /**
     * Urutan kolom tabel Opsi. "status" berasal dari tabel statuses, sisanya dari OptionType.
     * Lokasi sengaja di paling kanan supaya nomor kolom lama (data-fopsi 1 sampai 7) tidak bergeser.
     */
    public const OPTION_COLUMNS = [
        'industry', 'work_system', 'contract', 'source', 'sent_to', 'status', 'priority', 'location',
    ];

    public function __construct(private readonly OptionTableService $optionTable) {}

    /**
     * @return array{statuses: Collection, options: BaseCollection, jobs: Collection, optionColumns: list<string>, optionRows: list<array<string, mixed>>}
     */
    public function forUser(User $user): array
    {
        $statuses = $user->statuses()->orderBy('sort_order')->get();
        $options = $user->options()->orderBy('sort_order')->get()
            ->groupBy(fn (Option $option) => $option->type->value);

        return [
            'statuses' => $statuses,
            'options' => $options,
            'jobs' => $user->jobPostings()
                ->with(JobPosting::DISPLAY_RELATIONS)
                ->orderBy('found_at')->orderBy('id')
                ->get(),
            'optionColumns' => self::OPTION_COLUMNS,
            'optionRows' => $this->optionTable->rows($this->columns($statuses, $options)),
        ];
    }

    /**
     * @return array<string, BaseCollection<int, mixed>>
     */
    private function columns(Collection $statuses, BaseCollection $options): array
    {
        $columns = [];

        foreach (self::OPTION_COLUMNS as $key) {
            $columns[$key] = $key === 'status' ? $statuses : $options->get($key, new BaseCollection);
        }

        return $columns;
    }
}
