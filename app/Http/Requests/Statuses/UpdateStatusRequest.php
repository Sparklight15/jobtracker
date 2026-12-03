<?php

declare(strict_types=1);

namespace App\Http\Requests\Statuses;

use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Hanya nama yang boleh diganti; stage_key tidak pernah diterima. */
class UpdateStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('status'));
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
        /** @var Status $status */
        $status = $this->route('status');

        return [
            'name' => ['required', 'string', 'max:50',
                Rule::unique('statuses', 'name')
                    ->where('user_id', $status->user_id)
                    ->ignore($status->id)],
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
