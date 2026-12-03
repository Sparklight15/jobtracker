<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\User;
use App\Services\Dashboard\ApplicationDelayService;
use Carbon\CarbonImmutable;

final class BuildDashboardDelayAction
{
    public function __construct(private readonly ApplicationDelayService $delay) {}

    /**
     * @return array{total: int, buckets: list<array{label: string, count: int, height: float}>}
     */
    public function execute(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->delay->distribution($user, $from, $to);
    }
}
