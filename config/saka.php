<?php

use App\Enums\OptionType;
use App\Enums\StageKey;

/*
|--------------------------------------------------------------------------
| Data bawaan SAKA
|--------------------------------------------------------------------------
| Diisi otomatis ke akun baru oleh RegisterUserAction.
| Urutan di bawah = urutan tampil (sort_order dimulai dari 1).
| Opsi "priority" memakai `weight` (1 = paling penting) untuk pengurutan dan dashboard.
*/

return [

    'statuses' => [
        ['name' => 'Belum Dilamar', 'stage_key' => StageKey::Unapplied->value],
        ['name' => 'Dilamar', 'stage_key' => StageKey::Applied->value],
        ['name' => 'Screening', 'stage_key' => StageKey::Screening->value],
        ['name' => 'Interview', 'stage_key' => StageKey::Interview->value],
        ['name' => 'Offering', 'stage_key' => StageKey::Offering->value],
        ['name' => 'Diterima', 'stage_key' => StageKey::Accepted->value],
        ['name' => 'Tidak Jadi', 'stage_key' => StageKey::Cancelled->value],
        ['name' => 'Ditolak', 'stage_key' => StageKey::Rejected->value],
    ],

    'options' => [

        OptionType::Priority->value => [
            ['value' => 'Tinggi', 'weight' => 1],
            ['value' => 'Sedang', 'weight' => 2],
            ['value' => 'Rendah', 'weight' => 3],
        ],

        OptionType::Industry->value => [
            ['value' => 'Teknologi'],
            ['value' => 'Retail & E-commerce'],
            ['value' => 'Konsultan'],
            ['value' => 'Perbankan & Keuangan'],
            ['value' => 'Pendidikan'],
            ['value' => 'Kesehatan'],
            ['value' => 'Manufaktur'],
            ['value' => 'Media & Kreatif'],
        ],

        OptionType::WorkSystem->value => [
            ['value' => 'WFO/On-Site'],
            ['value' => 'Hybrid'],
            ['value' => 'WFH/Remote'],
        ],

        OptionType::Contract->value => [
            ['value' => 'Full-time'],
            ['value' => 'Magang'],
            ['value' => 'Kontrak'],
            ['value' => 'Freelance'],
            ['value' => 'Part-time'],
        ],

        OptionType::Source->value => [
            ['value' => 'LinkedIn'],
            ['value' => 'JobStreet'],
            ['value' => 'Glints'],
            ['value' => 'Kalibrr'],
            ['value' => 'Instagram'],
            ['value' => 'WA Grup'],
        ],

        OptionType::SentTo->value => [
            ['value' => 'Email HR'],
            ['value' => 'Portal Karir'],
            ['value' => 'WhatsApp'],
            ['value' => 'Website Perusahaan'],
        ],

        OptionType::Location->value => [
            ['value' => 'Jakarta'],
            ['value' => 'Bandung'],
            ['value' => 'Surabaya'],
            ['value' => 'Yogyakarta'],
            ['value' => 'Remote'],
        ],

    ],

    'locales' => ['id', 'en'],
    'themes' => ['light', 'dark'],
];
