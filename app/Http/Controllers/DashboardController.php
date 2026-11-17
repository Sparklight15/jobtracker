<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildDashboardChartsAction;
use App\Actions\Dashboard\BuildDashboardDeadlinesAction;
use App\Actions\Dashboard\BuildDashboardDelayAction;
use App\Actions\Dashboard\BuildDashboardMetricsAction;
use App\Actions\Dashboard\BuildDashboardSegmentsAction;
use App\Http\Requests\DashboardRequest;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

final class DashboardController
{
    public function index(
        DashboardRequest $request,
        BuildDashboardMetricsAction $metrics,
        BuildDashboardChartsAction $charts,
        BuildDashboardDelayAction $delay,
        BuildDashboardDeadlinesAction $deadlines,
        BuildDashboardSegmentsAction $segments,
    ): View {
        [$from, $to] = $request->range();
        $user = $request->user();

        return view('dashboard', [
            'metrics' => $metrics->execute($user, $from, $to),
            'charts' => $charts->execute($user, $to),
            'delay' => $delay->execute($user, $from, $to),
            'deadlines' => $deadlines->execute($user, CarbonImmutable::today()),
            'seg' => $segments->execute($user, $from, $to),
            'from' => $from,
            'to' => $to,
        ]);
    }
}
