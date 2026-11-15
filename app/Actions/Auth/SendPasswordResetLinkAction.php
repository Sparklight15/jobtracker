<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Password;

/**
 * Meminta Password broker membuat token dan mengirim link reset.
 * Dipakai ulang oleh halaman Profil (kirim link reset untuk user yang sedang login).
 */
final class SendPasswordResetLinkAction
{
    public function execute(string $email): void
    {
        // Status dari broker sengaja diabaikan: user selalu melihat pesan yang sama,
        // jadi orang luar tidak bisa menebak email mana yang terdaftar atau sedang dibatasi.
        Password::sendResetLink(['email' => $email]);
    }
}
