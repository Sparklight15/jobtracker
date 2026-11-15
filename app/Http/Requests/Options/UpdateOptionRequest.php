<?php

declare(strict_types=1);

namespace App\Http\Requests\Options;

use App\Models\Option;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('option'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['value' => Str::squish((string) $this->input('value'))]);
    }

    /**
     * Cek kembar termasuk opsi terarsip (batasan unik database tetap berlaku di arsip).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Option $option */
        $option = $this->route('option');

        return [
            'value' => ['required', 'string', 'max:100',
                Rule::unique('options', 'value')
                    ->where('user_id', $option->user_id)
                    ->where('type', $option->type->value)
                    ->ignore($option->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['value.unique' => __('master.option_name_taken')];
    }
}
