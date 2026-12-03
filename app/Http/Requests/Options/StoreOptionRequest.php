<?php

declare(strict_types=1);

namespace App\Http\Requests\Options;

use App\Enums\OptionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['value' => Str::squish((string) $this->input('value'))]);
    }

    /**
     * Hanya cek kembar di antara opsi AKTIF; yang terarsip dihidupkan kembali di Action.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(OptionType::class)],
            'value' => ['required', 'string', 'max:100',
                Rule::unique('options', 'value')
                    ->where('user_id', $this->user()->id)
                    ->where('type', $this->input('type'))
                    ->whereNull('deleted_at')],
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
