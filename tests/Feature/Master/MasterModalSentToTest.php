<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterModalSentToTest extends TestCase
{
    use DatabaseTransactions;

    public function test_modal_has_sent_to_dropdown_filled_from_the_users_options(): void
    {
        $user = User::factory()->create();
        $option = $user->options()->create(['type' => 'sent_to', 'value' => 'Email HR', 'sort_order' => 1]);

        $html = $this->actingAs($user)->get(route('master.index'))->assertOk()->getContent();

        $this->assertStringContainsString('<select class="input-field" data-mk="sent_to_id">', $html);
        $this->assertStringContainsString('<option value="'.$option->id.'">Email HR</option>', $html);
    }
}
