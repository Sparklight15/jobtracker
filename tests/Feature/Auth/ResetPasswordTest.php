<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Auth\ResetUserPasswordAction;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'penguji@example.com';

    private const OLD_PASSWORD = 'password-lama-1';

    private const NEW_PASSWORD = 'password-baru-2';

    // Teks asli (bukan __()) supaya ketahuan kalau lang/id tidak termuat.
    private const TOKEN_MESSAGE = 'Link reset password tidak valid atau sudah kedaluwarsa.';

    private const RESET_MESSAGE = 'Password kamu sudah diubah. Silakan login dengan password baru.';

    protected function setUp(): void
    {
        parent::setUp();

        // Hitungan throttle disimpan di cache; bersihkan supaya tes tidak saling mengganggu.
        Cache::flush();
    }

    public function test_guest_can_see_reset_page_with_token_and_email(): void
    {
        $this->withoutVite();

        $this->get(route('password.reset', ['token' => 'abc123', 'email' => self::EMAIL]))
            ->assertOk()
            ->assertSee('name="token" value="abc123"', false)
            ->assertSee(self::EMAIL);
    }

    public function test_authenticated_user_is_redirected_away(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('password.reset', ['token' => 'abc123']))
            ->assertRedirect(route('dashboard'));
    }

    public function test_valid_token_changes_password_and_redirects_to_login(): void
    {
        $user = $this->createUser();
        $token = Password::createToken($user);

        $this->submitReset($token)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', self::RESET_MESSAGE);

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => self::EMAIL]);
    }

    public function test_only_the_new_password_works_for_login_afterwards(): void
    {
        $user = $this->createUser();

        $this->submitReset(Password::createToken($user));

        $this->post(route('login.store'), ['email' => self::EMAIL, 'password' => self::OLD_PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => self::EMAIL, 'password' => self::NEW_PASSWORD])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_token_cannot_be_used_twice(): void
    {
        $user = $this->createUser();
        $token = Password::createToken($user);

        $this->submitReset($token);

        $this->submitReset($token, ['password' => 'password-lain-3', 'password_confirmation' => 'password-lain-3'])
            ->assertSessionHasErrors(['email' => self::TOKEN_MESSAGE]);

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_wrong_token_is_rejected_and_returns_to_the_reset_page(): void
    {
        $user = $this->createUser();
        Password::createToken($user);

        $this->submitReset('token-salah')
            ->assertRedirect(route('password.reset', ['token' => 'token-salah', 'email' => self::EMAIL]))
            ->assertSessionHasErrors(['email' => self::TOKEN_MESSAGE]);

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_unknown_email_gets_the_same_message_as_a_wrong_token(): void
    {
        $this->submitReset('token-apa-saja', ['email' => 'tidakada@example.com'])
            ->assertSessionHasErrors(['email' => self::TOKEN_MESSAGE]);
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->createUser();
        $token = Password::createToken($user);

        DB::table('password_reset_tokens')
            ->where('email', self::EMAIL)
            ->update(['created_at' => now()->subMinutes((int) config('auth.passwords.users.expire') + 1)]);

        $this->submitReset($token)->assertSessionHasErrors(['email' => self::TOKEN_MESSAGE]);

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_short_password_is_rejected(): void
    {
        $user = $this->createUser();
        $token = Password::createToken($user);

        $this->submitReset($token, ['password' => 'pendek1', 'password_confirmation' => 'pendek1'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_mismatched_confirmation_is_rejected(): void
    {
        $user = $this->createUser();
        $token = Password::createToken($user);

        $this->submitReset($token, ['password_confirmation' => 'beda-sama-sekali'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_email_is_normalized_to_lowercase(): void
    {
        $user = $this->createUser();
        $token = Password::createToken($user);

        $this->submitReset($token, ['email' => 'PENGUJI@Example.COM'])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_requests_are_limited_to_five_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->submitReset('token-salah')->assertSessionHasErrors('email');
        }

        $this->submitReset('token-salah')->assertStatus(429);
    }

    public function test_other_sessions_of_the_user_are_revoked(): void
    {
        $user = $this->createUser();
        $table = (string) config('session.table');

        // Action dipanggil langsung, jadi driver dipaksa 'database' hanya untuk tes ini.
        config(['session.driver' => 'database']);
        DB::table($table)->insert([
            'id' => 'sesi-lama-perangkat-lain',
            'user_id' => $user->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'uji',
            'payload' => '',
            'last_activity' => time(),
        ]);

        app(ResetUserPasswordAction::class)->execute($this->credentials(Password::createToken($user)));

        $this->assertDatabaseMissing($table, ['id' => 'sesi-lama-perangkat-lain']);
    }

    public function test_password_reset_event_is_dispatched(): void
    {
        Event::fake([PasswordReset::class]);

        $user = $this->createUser();

        app(ResetUserPasswordAction::class)->execute($this->credentials(Password::createToken($user)));

        Event::assertDispatched(PasswordReset::class);
    }

    public function test_login_page_shows_the_success_message_after_reset(): void
    {
        $this->withoutVite();

        $user = $this->createUser();
        $token = Password::createToken($user);

        $this->followingRedirects();

        $this->submitReset($token)->assertSee(self::RESET_MESSAGE);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function submitReset(string $token, array $overrides = []): TestResponse
    {
        return $this->from(route('password.reset', ['token' => $token, 'email' => self::EMAIL]))
            ->post(route('password.update'), $this->credentials($token, $overrides));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array{token: string, email: string, password: string, password_confirmation: string}
     */
    private function credentials(string $token, array $overrides = []): array
    {
        return array_merge([
            'token' => $token,
            'email' => self::EMAIL,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], $overrides);
    }

    private function createUser(): User
    {
        return User::query()->create([
            'name' => 'penguji',
            'email' => self::EMAIL,
            'password' => Hash::make(self::OLD_PASSWORD),
        ]);
    }
}
