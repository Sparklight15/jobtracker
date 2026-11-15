<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

class UpdateJobRequest extends JobRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('job'));
    }

    protected function presence(): array
    {
        return ['sometimes', 'required'];
    }
}
