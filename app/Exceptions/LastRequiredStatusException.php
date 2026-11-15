<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\StageKey;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Status terakhir bermakna wajib (unapplied/applied) tidak boleh dihapus. */
class LastRequiredStatusException extends RuntimeException
{
    public function __construct(public readonly StageKey $stageKey)
    {
        parent::__construct(__('master.last_required_status', [
            'stage' => __('master.stages.'.$stageKey->value),
        ]));
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 409);
    }
}
