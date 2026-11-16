<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JobCheckboxTest extends TestCase
{
    use DatabaseTransactions;

    public function test_document_checkboxes_are_editable_in_the_table(): void
    {
        $user = User::factory()->create();
        $status = $user->statuses()->create(['name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1]);
        $user->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A', 'needs_cv' => true,
        ]);

        $html = $this->actingAs($user)->get(route('master.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('class="mt-check" disabled', $html);
        $this->assertSame(1, preg_match_all('/class="mt-check" checked/', $html));
    }

    public function test_a_single_checkbox_can_be_saved_alone(): void
    {
        $user = User::factory()->create();
        $status = $user->statuses()->create(['name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1]);
        $job = $user->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A', 'needs_cv' => true,
        ]);

        $this->actingAs($user)
            ->patchJson(route('jobs.update', $job), ['needs_portfolio' => true])
            ->assertOk()
            ->assertJsonPath('data.needs_portfolio', true)
            ->assertJsonPath('data.needs_cv', true)
            ->assertJsonPath('data.title', 'Dev');

        $this->actingAs($user)
            ->patchJson(route('jobs.update', $job), ['needs_cv' => false])
            ->assertOk()
            ->assertJsonPath('data.needs_cv', false);
    }
}
