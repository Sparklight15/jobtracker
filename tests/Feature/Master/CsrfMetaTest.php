<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CsrfMetaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pages_with_sidebar_carry_the_csrf_meta_tag(): void
    {
        $user = User::factory()->create();

        foreach (['dashboard', 'master.index', 'profile.edit'] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertSee('name="csrf-token"', false);
        }
    }
}
