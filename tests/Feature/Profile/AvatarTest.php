<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_user_can_upload_avatar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('a.jpg', 256, 256)])
            ->assertOk()
            ->assertJsonPath('message', 'Foto profil berhasil diperbarui.')
            ->assertJsonStructure(['data' => ['avatar_url']]);

        $path = $user->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertNotNull($user->fresh()->avatar_url);
    }

    public function test_new_avatar_replaces_and_deletes_the_old_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertOk();
        $old = $user->fresh()->avatar_path;

        $this->actingAs($user)->postJson(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('b.png')])->assertOk();
        $new = $user->fresh()->avatar_path;

        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
    }

    public function test_non_image_file_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->create('x.pdf', 100, 'application/pdf')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar' => 'Pilih file gambar JPG, PNG, atau WebP.']);

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_oversized_image_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('big.jpg')->size(6000)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar' => 'Ukuran gambar maksimal 5 MB.']);

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_missing_file_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('profile.avatar.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');
    }

    public function test_user_can_remove_avatar(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertOk();
        $path = $user->fresh()->avatar_path;

        $this->actingAs($user)
            ->deleteJson(route('profile.avatar.destroy'))
            ->assertOk()
            ->assertJsonPath('message', 'Foto profil dihapus.')
            ->assertJsonPath('data.avatar_url', null);

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_removing_when_there_is_no_avatar_is_harmless(): void
    {
        $this->actingAs(User::factory()->create())
            ->deleteJson(route('profile.avatar.destroy'))
            ->assertOk()
            ->assertJsonPath('data.avatar_url', null);
    }

    public function test_guest_cannot_upload_or_remove_avatar(): void
    {
        $this->postJson(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertUnauthorized();
        $this->deleteJson(route('profile.avatar.destroy'))->assertUnauthorized();
    }
}
