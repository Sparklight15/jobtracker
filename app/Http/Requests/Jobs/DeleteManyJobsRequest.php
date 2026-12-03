<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use Illuminate\Foundation\Http\FormRequest;

class DeleteManyJobsRequest extends FormRequest
{
    /** Batas id per permintaan. Samakan dengan BULK_CHUNK di master.blade.php. */
    public const MAX_IDS = 500;

    public function authorize(): bool
    {
        // Kepemilikan dijaga di DeleteManyJobsAction (query selalu lewat relasi user).
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_IDS],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map('intval', $this->validated('ids')));
    }
}
