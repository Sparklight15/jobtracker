<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
{
    /**
     * Boleh kirim salah satu atau keduanya. Nilai yang sah diambil dari config/saka.php.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'locale' => ['sometimes', 'required', 'string', Rule::in(config('saka.locales'))],
            'theme' => ['sometimes', 'required', 'string', Rule::in(config('saka.themes'))],
        ];
    }
}
