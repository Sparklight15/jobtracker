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
}
