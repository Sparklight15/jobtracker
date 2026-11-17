<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildDashboardChartsAction;
use App\Actions\Dashboard\BuildDashboardMetricsAction;
use App\Http\Requests\DashboardRequest;
use Illuminate\Contracts\View\View;

final class DashboardController
{
    public function index(
        DashboardRequest $request,
        BuildDashboardMetricsAction $metrics,
        BuildDashboardChartsAction $charts,
    ): View {
        [$from, $to] = $request->range();
        $user = $request->user();

        return view('dashboard', [
            'metrics' => $metrics->execute($user, $from, $to),
            'charts' => $charts->execute($user, $to),
            'from' => $from,
            'to' => $to,
        ]);
    }
}
