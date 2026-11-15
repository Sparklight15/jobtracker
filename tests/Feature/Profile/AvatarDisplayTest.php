<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarDisplayTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_profile_and_sidebar_show_the_saved_avatar(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['avatar_path' => 'avatars/foto.jpg'])->save();
        $needle = "--avatar-url: url('".$user->fresh()->avatar_url."')";

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee($needle, false);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee($needle, false);
    }

    public function test_pages_without_avatar_show_no_photo_style(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertDontSee('--avatar-url: url(', false);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('--avatar-url: url(', false);
    }

    public function test_remove_button_is_hidden_without_avatar_and_visible_with_one(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get(route('profile.edit'))->getContent();
        $this->assertMatchesRegularExpression('/data-avatar-remove\s+hidden/', $html);

        $user->forceFill(['avatar_path' => 'avatars/foto.jpg'])->save();

        $html = $this->actingAs($user)->get(route('profile.edit'))->getContent();
        $this->assertDoesNotMatchRegularExpression('/data-avatar-remove\s+hidden/', $html);
    }
}
