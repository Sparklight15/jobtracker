<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class MasterPageTest extends TestCase
{
    use DatabaseTransactions;

    private function makeJob(User $user): JobPosting
    {
        $status = $user->statuses()->create([
            'name' => 'Dilamar',
            'stage_key' => StageKey::Applied,
            'sort_order' => 1,
        ]);

        return $user->jobPostings()->create([
            'status_id' => $status->id,
            'title' => 'Backend Developer',
            'company' => 'PT Contoh',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('master.index'))->assertRedirect(route('login'));
    }

    public function test_logged_in_user_can_open_the_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('master.index'))
            ->assertOk();
    }

    public function test_old_kanban_link_still_redirects(): void
    {
        $this->get('/kanban')->assertRedirect('/master#kanban');
    }

    public function test_owner_can_update_and_delete_own_job(): void
    {
        $user = User::factory()->create();
        $job = $this->makeJob($user);

        $this->assertTrue(Gate::forUser($user)->allows('update', $job));
        $this->assertTrue(Gate::forUser($user)->allows('delete', $job));
    }

    public function test_other_user_cannot_update_or_delete_the_job(): void
    {
        $job = $this->makeJob(User::factory()->create());
        $stranger = User::factory()->create();

        $this->assertTrue(Gate::forUser($stranger)->denies('update', $job));
        $this->assertTrue(Gate::forUser($stranger)->denies('delete', $job));
    }

    public function test_option_and_status_policies_check_the_owner(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $job = $this->makeJob($owner);

        $this->assertTrue(Gate::forUser($owner)->allows('update', $job->status));
        $this->assertTrue(Gate::forUser($stranger)->denies('delete', $job->status));
    }
}
