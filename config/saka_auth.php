<?php

return [

    'login' => [
        // Batas percobaan gagal per kombinasi email + IP sebelum dikunci sementara.
        'max_attempts' => 5,

        // Lama kunci (detik); percobaan gagal hangus setelah jeda ini.
        'decay_seconds' => 60,
    ],

    'password' => [
        // Panjang minimal password baru (dipakai Register dan Reset Password).
        'min_length' => 8,
    ],

];
