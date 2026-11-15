<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// Membandingkan dengan teks asli (bukan trans()) supaya ketahuan kalau file lang/id tidak termuat.
class LoginMessageTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'tidakada@example.com';

    private const TEST_IP = '127.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear($this->throttleKey());
    }

    protected function tearDown(): void
    {
        RateLimiter::clear($this->throttleKey());

        parent::tearDown();
    }

    public function test_failed_login_message_is_in_indonesian(): void
    {
        $this->attemptWrongLogin()
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);
    }

    public function test_throttle_message_is_in_indonesian(): void
    {
        $this->withoutVite();

        $maxAttempts = (int) config('saka_auth.login.max_attempts');

        for ($i = 0; $i < $maxAttempts; $i++) {
            $this->attemptWrongLogin();
        }

        // Percobaan berikutnya diikuti sampai halaman login tampil, lalu pesannya dibaca dari halaman itu.
        $this->followingRedirects();

        $this->attemptWrongLogin()
            ->assertSee('Terlalu banyak percobaan login');
    }

    private function attemptWrongLogin(): TestResponse
    {
        return $this->from(route('login'))->post(route('login.store'), [
            'email' => self::EMAIL,
            'password' => 'salah-total',
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(self::EMAIL.'|'.self::TEST_IP);
    }
}
