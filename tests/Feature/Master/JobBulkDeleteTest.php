<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JobBulkDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private function makeStatus(User $user): Status
    {
        return $user->statuses()->create(['name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1]);
    }

    private function makeJob(User $user, Status $status, string $title): JobPosting
    {
        return $user->jobPostings()->create([
            'status_id' => $status->id, 'title' => $title, 'company' => 'PT A',
        ]);
    }

    public function test_selected_jobs_are_deleted_in_one_request(): void
    {
        $user = User::factory()->create();
        $status = $this->makeStatus($user);
        $a = $this->makeJob($user, $status, 'Dev A');
        $b = $this->makeJob($user, $status, 'Dev B');
        $kept = $this->makeJob($user, $status, 'Dev C');

        $this->actingAs($user)
            ->deleteJson(route('jobs.destroy-many'), ['ids' => [$a->id, $b->id]])
            ->assertOk()
            ->assertJsonPath('data.count', 2)
            ->assertJsonCount(2, 'data.deleted_ids');

        $this->assertSoftDeleted($a);
        $this->assertSoftDeleted($b);
        $this->assertNotSoftDeleted($kept);
    }

    public function test_jobs_of_other_users_are_never_deleted(): void
    {
        $user = User::factory()->create();
        $mine = $this->makeJob($user, $this->makeStatus($user), 'Punyaku');

        $other = User::factory()->create();
        $theirs = $this->makeJob($other, $this->makeStatus($other), 'Punya orang');

        $this->actingAs($user)
            ->deleteJson(route('jobs.destroy-many'), ['ids' => [$mine->id, $theirs->id]])
            ->assertOk()
            ->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.deleted_ids', [$mine->id]);

        $this->assertSoftDeleted($mine);
        $this->assertNotSoftDeleted($theirs);
    }

    public function test_at_least_one_id_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->deleteJson(route('jobs.destroy-many'), ['ids' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids');
    }

    public function test_ids_must_be_integers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->deleteJson(route('jobs.destroy-many'), ['ids' => ['abc']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids.0');
    }

    public function test_guest_cannot_bulk_delete(): void
    {
        $this->deleteJson(route('jobs.destroy-many'), ['ids' => [1]])->assertUnauthorized();
    }

    public function test_master_page_renders_bulk_controls_and_row_checkboxes(): void
    {
        $user = User::factory()->create();
        $this->makeJob($user, $this->makeStatus($user), 'Dev');

        $html = $this->actingAs($user)->get(route('master.index'))->assertOk()->getContent();

        $this->assertStringContainsString('id="mt-select-all"', $html);
        $this->assertStringContainsString('id="mt-bulk-delete"', $html);
        $this->assertSame(1, preg_match_all('/class="mt-rowsel"/', $html));
    }
}
