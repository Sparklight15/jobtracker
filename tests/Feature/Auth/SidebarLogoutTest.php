<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SidebarLogoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sidebar_logout_is_a_post_form_with_csrf_token(): void
    {
        $this->withoutVite();

        $user = User::query()->create([
            'name' => 'nadia',
            'email' => 'nadia@example.com',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('action="/logout"', false);
        $response->assertSee('name="_token"', false);
        $response->assertDontSee('href="/login"', false);
    }
}
