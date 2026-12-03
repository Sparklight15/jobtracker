<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterLocationFilterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_location_filter_group_follows_the_options_tab(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('master.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-fkey="lokasi" data-fcol="Lokasi" data-fopsi="8"', $html);
    }
}
