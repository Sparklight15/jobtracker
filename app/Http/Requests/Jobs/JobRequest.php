<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use App\Enums\OptionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Aturan bersama untuk tambah dan ubah lowongan. image_path dan user_id tidak pernah diterima. */
abstract class JobRequest extends FormRequest
{
    /**
     * @return list<string> ['required'] saat tambah, ['sometimes', 'required'] saat ubah sebagian
     */
    abstract protected function presence(): array;

    protected function prepareForValidation(): void
    {
        foreach (['title', 'company'] as $key) {
            if ($this->has($key)) {
                $this->merge([$key => Str::squish((string) $this->input($key))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        $rules = [
            'title' => [...$this->presence(), 'string', 'max:150'],
            'company' => [...$this->presence(), 'string', 'max:150'],
            'status_id' => [...$this->presence(), 'integer',
                Rule::exists('statuses', 'id')->where('user_id', $userId)->whereNull('deleted_at')],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:999999999999',
                ...($this->filled('salary_min') ? ['gte:salary_min'] : [])],
            'found_at' => ['nullable', 'date_format:Y-m-d'],
            'deadline' => ['nullable', 'date_format:Y-m-d'],
            'applied_at' => ['nullable', 'date_format:Y-m-d'],
            'link' => ['nullable', 'url:http,https', 'max:500'],
            'recruiter_name' => ['nullable', 'string', 'max:150'],
            'recruiter_contact' => ['nullable', 'string', 'max:150'],
            'needs_cv' => ['sometimes', 'boolean'],
            'needs_portfolio' => ['sometimes', 'boolean'],
            'needs_cover' => ['sometimes', 'boolean'],
            'needs_cert' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        foreach (OptionType::cases() as $type) {
            $rules[$type->jobPostingColumn()] = ['nullable', 'integer',
                Rule::exists('options', 'id')
                    ->where('user_id', $userId)
                    ->where('type', $type->value)
                    ->whereNull('deleted_at')];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = ['status_id.exists' => __('master.status_invalid')];

        foreach (OptionType::cases() as $type) {
            $messages[$type->jobPostingColumn().'.exists'] = __('master.option_invalid');
        }

        return $messages;
    }
}
