<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'nadia@example.com';

    private const PASSWORD = 'rahasia123';

    private const TEST_IP = '127.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear($this->throttleKey());
    }

    public function test_guest_can_see_login_page(): void
    {
        $this->withoutVite();

        $this->get(route('login'))->assertOk();
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->createUser();

        $this->post(route('login.store'), $this->credentials())
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_case_insensitive(): void
    {
        $user = $this->createUser();

        $this->post(route('login.store'), $this->credentials(['email' => 'NADIA@Example.COM']))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->createUser();

        $this->post(route('login.store'), $this->credentials(['password' => 'salah-total']))
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);

        $this->assertGuest();
    }

    public function test_unknown_email_gets_same_message_as_wrong_password(): void
    {
        $this->post(route('login.store'), $this->credentials(['email' => 'tidakada@example.com']))
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);

        $this->assertGuest();
    }

    public function test_empty_fields_fail_validation(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_max_attempts(): void
    {
        $this->createUser();

        $this->failLoginTimes((int) config('saka_auth.login.max_attempts'));

        // Password benar pun ditolak selama kunci aktif.
        $this->post(route('login.store'), $this->credentials())
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_successful_login_clears_failed_attempts(): void
    {
        $this->createUser();

        $this->failLoginTimes(2);
        $this->post(route('login.store'), $this->credentials());

        $this->assertSame(0, RateLimiter::attempts($this->throttleKey()));
    }

    public function test_user_can_logout(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_from_protected_pages(): void
    {
        foreach (['/dashboard', '/master', '/profile'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    private function createUser(): User
    {
        return User::query()->create([
            'name' => 'nadia',
            'email' => self::EMAIL,
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function credentials(array $overrides = []): array
    {
        return array_merge([
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ], $overrides);
    }

    private function failLoginTimes(int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->post(route('login.store'), $this->credentials(['password' => 'salah-total']));
        }
    }

    private function throttleKey(): string
    {
        return Str::transliterate(self::EMAIL.'|'.self::TEST_IP);
    }
}
