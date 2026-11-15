<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SendResetLinkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_logged_in_user_gets_a_reset_link_at_their_own_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('profile.send-reset'))
            ->assertOk()
            ->assertJsonPath('message', 'Tautan reset password sudah dikirim ke email kamu. Cek inbox atau folder spam ya.');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_second_request_within_a_minute_is_throttled(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('profile.send-reset'))->assertOk();
        $this->actingAs($user)->postJson(route('profile.send-reset'))
            ->assertStatus(429)
            ->assertJsonPath('message', 'Tautan baru saja dikirim. Tunggu satu menit sebelum meminta lagi.');

        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    public function test_guest_cannot_send_a_reset_link_from_profile(): void
    {
        $this->postJson(route('profile.send-reset'))->assertUnauthorized();
    }

    public function test_reset_works_while_logged_in_and_ends_the_session(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->actingAs($user)
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));
    }
}
