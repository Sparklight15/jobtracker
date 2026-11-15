<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_change_theme_and_locale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('profile.preferences.update'), ['theme' => 'dark', 'locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('message', 'Pengaturan tersimpan.')
            ->assertJsonPath('data.theme', 'dark')
            ->assertJsonPath('data.locale', 'en');

        $this->assertSame('dark', $user->fresh()->theme);
        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_sending_only_theme_keeps_the_locale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('profile.preferences.update'), ['theme' => 'dark'])
            ->assertOk();

        $this->assertSame('dark', $user->fresh()->theme);
        $this->assertSame('id', $user->fresh()->locale);
    }

    public function test_unknown_values_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('profile.preferences.update'), ['theme' => 'neon', 'locale' => 'xx'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['theme', 'locale']);

        $this->assertSame('light', $user->fresh()->theme);
        $this->assertSame('id', $user->fresh()->locale);
    }

    public function test_guest_cannot_change_preferences(): void
    {
        $this->patchJson(route('profile.preferences.update'), ['theme' => 'dark'])
            ->assertUnauthorized();
    }

    public function test_pages_with_sidebar_carry_the_saved_preferences(): void
    {
        $user = User::factory()->create();
        $user->update(['theme' => 'dark', 'locale' => 'en']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('sakaPrefUrl', false)
            ->assertSee('"dark"', false)
            ->assertSee('"en"', false);
    }
}
