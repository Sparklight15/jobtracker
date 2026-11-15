<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Mengganti password lewat token dari email reset.
 * Satu transaksi: password baru, token dihapus, semua sesi lama user dicabut.
 */
final class ResetUserPasswordAction
{
    // Field tempat view reset menampilkan error token.
    private const ERROR_FIELD = 'email';

    private const DATABASE_SESSION_DRIVER = 'database';

    /**
     * @param  array{token: string, email: string, password: string, password_confirmation: string}  $credentials
     *
     * @throws ValidationException
     */
    public function execute(array $credentials): void
    {
        $status = DB::transaction(
            fn (): string => Password::reset($credentials, $this->applyNewPassword(...)),
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->fail();
        }
    }

    private function applyNewPassword(User $user, string $password): void
    {
        // Cast 'hashed' di model User yang meng-hash password ini.
        $user->forceFill(['password' => $password])->save();

        $this->revokeSessions($user);

        event(new PasswordReset($user));
    }

    // Sesi di perangkat lain tidak boleh tetap hidup setelah password diganti.
    private function revokeSessions(User $user): void
    {
        if (config('session.driver') !== self::DATABASE_SESSION_DRIVER) {
            return;
        }

        DB::table((string) config('session.table'))
            ->where('user_id', $user->getKey())
            ->delete();
    }

    /**
     * @throws ValidationException
     */
    private function fail(): never
    {
        // Token salah, token kedaluwarsa, dan email tak terdaftar memakai pesan yang sama,
        // agar orang luar tidak bisa menebak email mana yang terdaftar.
        throw ValidationException::withMessages([
            self::ERROR_FIELD => trans('passwords.token'),
        ]);
    }
}
