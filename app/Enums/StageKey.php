<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Makna sebuah status lamaran. Nama status boleh diganti user,
 * tetapi seluruh metrik dan aturan bisnis memakai kunci ini.
 */
enum StageKey: string
{
    case Unapplied = 'unapplied';
    case Applied = 'applied';
    case Screening = 'screening';
    case Interview = 'interview';
    case Offering = 'offering';
    case Accepted = 'accepted';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    /** Wajib selalu ada minimal satu status per user dengan makna ini. */
    public function isRequired(): bool
    {
        return in_array($this, [self::Unapplied, self::Applied], true);
    }

    /** Tahap yang berarti lamaran sudah dikirim ("Tidak Jadi" bisa berarti tidak jadi melamar). */
    public function meansApplied(): bool
    {
        return ! in_array($this, [self::Unapplied, self::Cancelled], true);
    }
}
