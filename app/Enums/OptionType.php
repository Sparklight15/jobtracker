<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Jenis pilihan dropdown di tabel `options`.
 * Nama mengikuti kolom relasi di `job_postings` (priority_id, work_system_id, dst).
 */
enum OptionType: string
{
    case Priority = 'priority';
    case Industry = 'industry';
    case WorkSystem = 'work_system';
    case Contract = 'contract';
    case Source = 'source';
    case SentTo = 'sent_to';
    case Location = 'location';

    /**
     * Nama kolom relasi di tabel job_postings untuk jenis opsi ini.
     */
    public function jobPostingColumn(): string
    {
        return $this->value.'_id';
    }
}
