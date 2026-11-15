<?php

namespace App\Models;

use App\Enums\OptionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobPosting extends Model
{
    use SoftDeletes;

    /**
     * Relasi yang dimuat sekaligus (eager loading) saat lowongan ditampilkan.
     *
     * @var list<string>
     */
    public const DISPLAY_RELATIONS = [
        'status', 'industry', 'workSystem', 'contract', 'source', 'sentTo', 'priority', 'location',
    ];

    /**
     * `user_id` sengaja tidak masuk: pemilik selalu dari relasi, tidak dari input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'status_id',
        'title',
        'company',
        'industry_id',
        'work_system_id',
        'contract_id',
        'source_id',
        'sent_to_id',
        'priority_id',
        'location_id',
        'salary_min',
        'salary_max',
        'found_at',
        'deadline',
        'applied_at',
        'status_changed_at',
        'link',
        'recruiter_name',
        'recruiter_contact',
        'needs_cv',
        'needs_portfolio',
        'needs_cover',
        'needs_cert',
        'notes',
        'image_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'found_at' => 'date',
            'deadline' => 'date',
            'applied_at' => 'date',
            'status_changed_at' => 'datetime',
            'needs_cv' => 'boolean',
            'needs_portfolio' => 'boolean',
            'needs_cover' => 'boolean',
            'needs_cert' => 'boolean',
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
     * withTrashed: status terarsip tetap tampil di lowongan lama.
     *
     * @return BelongsTo<Status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class)->withTrashed();
    }

    /**
     * @return HasMany<StatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class);
    }

    /**
     * withTrashed: label opsi terarsip tetap tampil di lowongan lama.
     *
     * @return BelongsTo<Option, $this>
     */
    private function optionRelation(OptionType $type): BelongsTo
    {
        return $this->belongsTo(Option::class, $type->jobPostingColumn())->withTrashed();
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function industry(): BelongsTo
    {
        return $this->optionRelation(OptionType::Industry);
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function workSystem(): BelongsTo
    {
        return $this->optionRelation(OptionType::WorkSystem);
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->optionRelation(OptionType::Contract);
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function source(): BelongsTo
    {
        return $this->optionRelation(OptionType::Source);
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function sentTo(): BelongsTo
    {
        return $this->optionRelation(OptionType::SentTo);
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function priority(): BelongsTo
    {
        return $this->optionRelation(OptionType::Priority);
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function location(): BelongsTo
    {
        return $this->optionRelation(OptionType::Location);
    }
}
