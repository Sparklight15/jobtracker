<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StatusApiTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function makeStatus(string $name, StageKey $stage, int $order = 1, ?User $owner = null): Status
    {
        return ($owner ?? $this->user)->statuses()->create([
            'name' => $name, 'stage_key' => $stage, 'sort_order' => $order,
        ]);
    }

    private function makeJobIn(Status $status): JobPosting
    {
        return $this->user->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A',
        ]);
    }

    public function test_store_requires_a_valid_stage_key(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('statuses.store'), ['name' => 'Tes'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stage_key');

        $this->actingAs($this->user)
            ->postJson(route('statuses.store'), ['name' => 'Tes', 'stage_key' => 'ngawur'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stage_key');
    }

    public function test_status_name_is_limited_to_fifty_characters(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('statuses.store'), ['name' => str_repeat('a', 51), 'stage_key' => 'interview'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $status = $this->makeStatus('Dilamar', StageKey::Applied);

        $this->actingAs($this->user)
            ->patchJson(route('statuses.update', $status), ['name' => str_repeat('a', 51)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->actingAs($this->user)
            ->postJson(route('statuses.store'), ['name' => str_repeat('a', 50), 'stage_key' => 'interview'])
            ->assertCreated();
    }

    public function test_store_creates_status_at_the_end(): void
    {
        $this->makeStatus('Dilamar', StageKey::Applied, 5);

        $this->actingAs($this->user)
            ->postJson(route('statuses.store'), ['name' => 'Final Interview', 'stage_key' => 'interview'])
            ->assertCreated()
            ->assertJsonPath('data.stage_key', 'interview')
            ->assertJsonPath('data.sort_order', 6);

        $this->assertDatabaseHas('statuses', ['user_id' => $this->user->id, 'name' => 'Final Interview']);
    }

    public function test_rename_changes_only_the_name(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);

        $this->actingAs($this->user)
            ->patchJson(route('statuses.update', $status), ['name' => 'Sudah Kirim', 'stage_key' => 'rejected'])
            ->assertOk();

        $status->refresh();
        $this->assertSame('Sudah Kirim', $status->name);
        $this->assertSame(StageKey::Applied, $status->stage_key);
    }

    public function test_status_used_by_an_active_job_cannot_be_deleted(): void
    {
        $status = $this->makeStatus('Interview', StageKey::Interview);
        $this->makeJobIn($status);

        $this->actingAs($this->user)
            ->deleteJson(route('statuses.destroy', $status))
            ->assertStatus(409)
            ->assertJsonPath('message', __('master.status_in_use'));

        $this->assertDatabaseHas('statuses', ['id' => $status->id, 'deleted_at' => null]);
    }

    public function test_last_required_status_cannot_be_deleted(): void
    {
        $status = $this->makeStatus('Belum Dilamar', StageKey::Unapplied);

        $this->actingAs($this->user)
            ->deleteJson(route('statuses.destroy', $status))
            ->assertStatus(409);

        $this->assertDatabaseHas('statuses', ['id' => $status->id]);
    }

    public function test_required_status_can_be_deleted_when_another_one_remains(): void
    {
        $first = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->makeStatus('Sudah Kirim', StageKey::Applied, 2);

        $this->actingAs($this->user)
            ->deleteJson(route('statuses.destroy', $first))
            ->assertOk()
            ->assertJsonPath('data.result', 'deleted');

        $this->assertDatabaseMissing('statuses', ['id' => $first->id]);
    }

    public function test_never_used_status_is_deleted_permanently(): void
    {
        $status = $this->makeStatus('Screening', StageKey::Screening);

        $this->actingAs($this->user)
            ->deleteJson(route('statuses.destroy', $status))
            ->assertOk()
            ->assertJsonPath('data.result', 'deleted');

        $this->assertDatabaseMissing('statuses', ['id' => $status->id]);
    }

    public function test_status_with_history_but_no_active_job_is_archived(): void
    {
        $old = $this->makeStatus('Screening', StageKey::Screening);
        $current = $this->makeStatus('Dilamar', StageKey::Applied, 2);
        $job = $this->makeJobIn($current);
        StatusHistory::create([
            'job_posting_id' => $job->id,
            'from_status_id' => $old->id,
            'to_status_id' => $current->id,
            'changed_at' => now(),
        ]);

        $this->actingAs($this->user)
            ->deleteJson(route('statuses.destroy', $old))
            ->assertOk()
            ->assertJsonPath('data.result', 'archived');

        $this->assertSoftDeleted($old);
    }

    public function test_status_used_only_by_a_deleted_job_is_archived(): void
    {
        $status = $this->makeStatus('Offering', StageKey::Offering);
        $this->makeJobIn($status)->delete();

        $this->actingAs($this->user)
            ->deleteJson(route('statuses.destroy', $status))
            ->assertOk()
            ->assertJsonPath('data.result', 'archived');

        $this->assertSoftDeleted($status);
    }

    public function test_recreating_an_archived_status_revives_it_with_its_old_stage_key(): void
    {
        $old = $this->makeStatus('Interview', StageKey::Interview);
        $old->delete();

        $this->actingAs($this->user)
            ->postJson(route('statuses.store'), ['name' => 'interview', 'stage_key' => 'rejected'])
            ->assertCreated()
            ->assertJsonPath('data.stage_key', 'interview');

        $this->assertSame(1, $this->user->statuses()->withTrashed()->count());
        $this->assertNull(Status::withTrashed()->find($old->id)->deleted_at);
    }

    public function test_other_users_status_cannot_be_changed_or_deleted(): void
    {
        $other = User::factory()->create();
        $status = $this->makeStatus('Rahasia', StageKey::Screening, 1, $other);

        $this->actingAs($this->user)
            ->patchJson(route('statuses.update', $status), ['name' => 'Ubah'])
            ->assertForbidden();

        $this->actingAs($this->user)
            ->deleteJson(route('statuses.destroy', $status))
            ->assertForbidden();
    }
}
