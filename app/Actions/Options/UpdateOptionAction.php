<?php

declare(strict_types=1);

namespace App\Actions\Options;

use App\Models\Option;

final class UpdateOptionAction
{
    public function execute(Option $option, string $value): Option
    {
        $option->update(['value' => $value]);

        return $option;
    }
}
