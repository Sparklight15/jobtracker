<?php

namespace App\Models;

use App\Enums\StageKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Status extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'stage_key',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage_key' => StageKey::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Hanya lowongan aktif; lowongan yang sudah dihapus tidak dihitung.
     *
     * @return HasMany<JobPosting, $this>
     */
    public function jobPostings(): HasMany
    {
        return $this->hasMany(JobPosting::class);
    }

    /**
     * Tanggal melamar otomatis saat lowongan dipindah ke status ini
     * (null bila tahapnya belum berarti melamar).
     */
    public function impliedAppliedDate(): ?Carbon
    {
        return $this->stage_key->meansApplied() ? Carbon::today() : null;
    }
}
