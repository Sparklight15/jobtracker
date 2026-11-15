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
    /**
     * Mengembalikan status broker (Password::RESET_LINK_SENT, RESET_THROTTLED, dst).
     * Halaman lupa password mengabaikannya supaya orang luar tidak bisa menebak
     * email mana yang terdaftar; halaman Profil memakainya untuk pesan ke user.
     */
    public function execute(string $email): string
    {
        return Password::sendResetLink(['email' => $email]);
    }
}
