<?php

declare(strict_types=1);

namespace App\Actions\Statuses;

use App\Models\Status;

final class UpdateStatusAction
{
    public function execute(Status $status, string $name): Status
    {
        $status->update(['name' => $name]);

        return $status;
    }
}
