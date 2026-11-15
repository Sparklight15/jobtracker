<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileSchemaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_users_table_has_the_profile_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['avatar_path', 'locale', 'theme']));
    }

    public function test_name_of_100_characters_is_saved(): void
    {
        $user = User::factory()->create();
        $name = str_repeat('a', 100);

        $this->actingAs($user)
            ->patchJson(route('profile.update'), ['name' => $name])
            ->assertOk();

        $this->assertSame($name, $user->fresh()->name);
    }

    public function test_name_longer_than_100_characters_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('profile.update'), ['name' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }
}
