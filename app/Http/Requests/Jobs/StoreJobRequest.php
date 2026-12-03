<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

class StoreJobRequest extends JobRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function presence(): array
    {
        return ['required'];
    }
}
