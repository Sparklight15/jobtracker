<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'penguji@example.com';

    // Teks asli (bukan __()) supaya ketahuan kalau lang/id tidak termuat.
    private const LINK_SENT_MESSAGE = 'Kalau email terdaftar, link reset password sudah dikirim. Cek inbox dan folder spam ya.';

    protected function setUp(): void
    {
        parent::setUp();

        // Hitungan throttle disimpan di cache; bersihkan supaya tes tidak saling mengganggu.
        Cache::flush();

        Notification::fake();
    }

    public function test_guest_can_see_forgot_password_page(): void
    {
        $this->withoutVite();

        $this->get(route('password.request'))->assertOk();
    }

    public function test_authenticated_user_is_redirected_away(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('password.request'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_registered_email_receives_reset_notification(): void
    {
        $user = $this->createUser();

        $this->requestLink(self::EMAIL)
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', self::LINK_SENT_MESSAGE);

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => self::EMAIL]);
    }

    public function test_unregistered_email_gets_same_message_and_no_notification(): void
    {
        $this->requestLink('tidakada@example.com')
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', self::LINK_SENT_MESSAGE);

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'tidakada@example.com']);
    }

    public function test_email_is_normalized_to_lowercase(): void
    {
        $user = $this->createUser();

        $this->requestLink('PENGUJI@Example.COM');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->requestLink('bukan-email')->assertSessionHasErrors('email');

        $this->requestLink('')->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_reset_link_carries_token_and_email(): void
    {
        $user = $this->createUser();

        $this->requestLink(self::EMAIL);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user): bool {
            $url = $notification->toMail($user)->actionUrl;

            return str_contains($url, '/reset-password/')
                && str_contains($url, 'email='.urlencode(self::EMAIL));
        });
    }

    public function test_second_request_within_a_minute_sends_only_one_email(): void
    {
        $user = $this->createUser();

        $this->requestLink(self::EMAIL);
        $this->requestLink(self::EMAIL)->assertSessionHas('status', self::LINK_SENT_MESSAGE);

        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    public function test_requests_are_limited_to_five_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->requestLink('tidakada@example.com')->assertRedirect(route('password.request'));
        }

        $this->requestLink('tidakada@example.com')->assertStatus(429);
    }

    private function requestLink(string $email): TestResponse
    {
        return $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $email]);
    }

    private function createUser(): User
    {
        return User::query()->create([
            'name' => 'penguji',
            'email' => self::EMAIL,
            'password' => Hash::make('rahasia123'),
        ]);
    }
}
