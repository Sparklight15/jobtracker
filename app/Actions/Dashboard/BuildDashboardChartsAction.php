<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\User;
use App\Services\Dashboard\ApplicationTrendService;
use Carbon\CarbonImmutable;

/**
 * Merakit data dua grafik tren Dashboard. Grafik berakhir pada tanggal "sampai" kalender;
 * panjang jendelanya dipilih user lewat switch di kartu grafik (semua jendela dikirim sekaligus).
 */
final class BuildDashboardChartsAction
{
    public function __construct(private readonly ApplicationTrendService $trends) {}

    /**
     * @return array{applications: array<string, mixed>, funnel: array<int, mixed>, has_data: bool}
     */
    public function execute(User $user, CarbonImmutable $to): array
    {
        $applications = $this->trends->applications($user, $to);

        return [
            'applications' => $applications,
            'funnel' => $this->trends->funnel($user, $to),
            'has_data' => $this->hasData($applications['month']),
        ];
    }

    /**
     * Cukup melihat jendela terpanjang (bulanan): jendela lain adalah bagian darinya.
     *
     * @param  list<array{date: string, count: int}>  $months
     */
    private function hasData(array $months): bool
    {
        return array_sum(array_column($months, 'count')) > 0;
    }
}
