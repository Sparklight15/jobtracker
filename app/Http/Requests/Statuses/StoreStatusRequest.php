<?php

declare(strict_types=1);

namespace App\Http\Requests\Statuses;

use App\Enums\StageKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => Str::squish((string) $this->input('name'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50',
                Rule::unique('statuses', 'name')
                    ->where('user_id', $this->user()->id)
                    ->whereNull('deleted_at')],
            'stage_key' => ['required', Rule::enum(StageKey::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => __('master.status_name_taken')];
    }
}
