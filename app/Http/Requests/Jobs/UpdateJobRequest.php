<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use Illuminate\Validation\Validator;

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

    /**
     * Update parsial: bandingkan gaji baru dengan gaji yang sudah tersimpan,
     * karena aturan gte hanya jalan bila kedua field dikirim bersamaan.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->hasAny(['salary_min', 'salary_max'])) {
                return;
            }

            $job = $this->route('job');
            $min = $this->has('salary_min') ? $this->input('salary_min') : $job->salary_min;
            $max = $this->has('salary_max') ? $this->input('salary_max') : $job->salary_max;

            if ($min !== null && $max !== null && (int) $max < (int) $min) {
                $v->errors()->add('salary_max', __('master.salary_range_invalid'));
            }
        });
    }
}
