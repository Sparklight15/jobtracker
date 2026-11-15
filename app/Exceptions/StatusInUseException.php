<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Status masih dipakai lowongan aktif, jadi tidak boleh dihapus. */
class StatusInUseException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('master.status_in_use'));
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 409);
    }
}
