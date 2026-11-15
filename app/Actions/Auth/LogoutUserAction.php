<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Auth;

final class LogoutUserAction
{
    public function execute(): void
    {
        Auth::guard('web')->logout();

        // Invalidate agar session lama tidak bisa dipakai ulang, regenerate token agar CSRF lama hangus.
        session()->invalidate();
        session()->regenerateToken();
    }
}
