<?php

return [

    // Dipakai Password broker (status internal).
    'reset' => 'Password kamu sudah diubah. Silakan login dengan password baru.',
    'sent' => 'Link reset password sudah dikirim.',
    'throttled' => 'Tunggu sebentar sebelum mencoba lagi.',
    'user' => 'Kami tidak menemukan akun dengan email itu.',

    // Satu pesan untuk token salah, token kedaluwarsa, dan email tak terdaftar,
    // supaya orang luar tidak bisa menebak email mana yang terdaftar.
    'token' => 'Link reset password tidak valid atau sudah kedaluwarsa.',

    // Pesan di halaman lupa password: selalu sama, terdaftar atau tidak.
    'link_sent' => 'Kalau email terdaftar, link reset password sudah dikirim. Cek inbox dan folder spam ya.',

    // Isi email.
    'mail_subject' => 'Reset password SAKA',
    'mail_intro' => 'Kamu menerima email ini karena ada permintaan reset password untuk akunmu.',
    'mail_action' => 'Reset password',
    'mail_expire' => 'Link ini berlaku :minutes menit. Kalau bukan kamu yang meminta, abaikan saja email ini.',

];
