<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Keadaan Dashboard yang menentukan tampilan kosong.
 * Diputuskan di server supaya Blade dan JS tidak menebak sendiri.
 */
enum DashboardState: string
{
    /** Akun belum menyimpan satu lowongan pun. */
    case NoJobs = 'no_jobs';

    /** Ada lowongan, tetapi tidak ada lamaran pada periode yang dipilih. */
    case EmptyPeriod = 'empty_period';

    /** Ada minimal satu lamaran pada periode: semua kartu bisa dihitung. */
    case Ready = 'ready';
}
