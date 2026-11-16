<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use App\Enums\StageKey;
use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeJobStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('job'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stage_key' => ['required', Rule::enum(StageKey::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stage_key.*' => __('master.status_invalid'),
        ];
    }

    /**
     * Status milik user dengan makna tahap yang diminta (urutan paling awal bila ada beberapa).
     */
    public function targetStatus(): ?Status
    {
        return $this->user()->statuses()
            ->where('stage_key', $this->validated('stage_key'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }
}
