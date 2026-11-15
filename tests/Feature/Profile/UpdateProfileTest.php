<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_update_name(): void
    {
        $user = User::factory()->create(['name' => 'Nama Lama']);

        $this->actingAs($user)
            ->patchJson(route('profile.update'), ['name' => 'Nama Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru');

        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_email_sent_to_endpoint_does_not_change_email(): void
    {
        $user = User::factory()->create(['email' => 'asli@example.com']);

        $this->actingAs($user)
            ->patchJson(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'ganti@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.email', 'asli@example.com');

        $this->assertSame('asli@example.com', $user->fresh()->email);
    }

    public function test_name_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('profile.update'), ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_guest_cannot_update_profile(): void
    {
        $this->patchJson(route('profile.update'), ['name' => 'X'])
            ->assertUnauthorized();
    }
}
