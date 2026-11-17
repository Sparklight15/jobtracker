<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * Rentang tervalidasi; bawaan N hari terakhir sesuai config (hari ini ikut).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(): array
    {
        $data = $this->validated();

        if (empty($data['from']) || empty($data['to'])) {
            $to = CarbonImmutable::today();

            return [$to->subDays((int) config('saka.dashboard.default_range_days') - 1), $to];
        }

        return [
            CarbonImmutable::createFromFormat('Y-m-d', $data['from'])->startOfDay(),
            CarbonImmutable::createFromFormat('Y-m-d', $data['to'])->startOfDay(),
        ];
    }
}
