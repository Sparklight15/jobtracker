<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class StoreAvatarRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.required' => __('profile.avatar_invalid'),
            'avatar.file' => __('profile.avatar_invalid'),
            'avatar.mimes' => __('profile.avatar_invalid'),
            'avatar.max' => __('profile.avatar_too_large'),
            'avatar.uploaded' => __('profile.avatar_too_large'),
        ];
    }
}
