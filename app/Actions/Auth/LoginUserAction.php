<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginUserAction
{
    // Field tempat view login menampilkan semua error autentikasi.
    private const ERROR_FIELD = 'email';

    /**
     * @throws ValidationException
     */
    public function execute(string $email, string $password, string $ip): void
    {
        $throttleKey = $this->throttleKey($email, $ip);

        $this->ensureNotThrottled($throttleKey);

        if (! Auth::attempt(['email' => $email, 'password' => $password])) {
            $this->failAttempt($throttleKey);
        }

        RateLimiter::clear($throttleKey);

        // Cegah session fixation. Dipanggil eksplisit supaya niatnya terlihat,
        // walau guard sudah memigrasi session saat login.
        session()->regenerate();
    }

    private function throttleKey(string $email, string $ip): string
    {
        // Kunci per email + IP: satu penyerang tidak mengunci akun orang lain dari IP berbeda.
        return Str::transliterate($email.'|'.$ip);
    }

    /**
     * @throws ValidationException
     */
    private function ensureNotThrottled(string $throttleKey): void
    {
        $maxAttempts = (int) config('saka_auth.login.max_attempts');

        if (! RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            return;
        }

        throw ValidationException::withMessages([
            self::ERROR_FIELD => trans('auth.throttle', [
                'seconds' => RateLimiter::availableIn($throttleKey),
            ]),
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function failAttempt(string $throttleKey): never
    {
        RateLimiter::hit($throttleKey, (int) config('saka_auth.login.decay_seconds'));

        // Pesan sama untuk email tak terdaftar dan password salah, agar email tidak bisa ditebak.
        throw ValidationException::withMessages([
            self::ERROR_FIELD => trans('auth.failed'),
        ]);
    }
}
