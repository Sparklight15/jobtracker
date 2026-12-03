<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JobStatusEndpointTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function makeStatus(string $name, StageKey $stage, ?User $owner = null): Status
    {
        $owner ??= $this->user;

        return $owner->statuses()->create([
            'name' => $name, 'stage_key' => $stage, 'sort_order' => (int) $owner->statuses()->max('sort_order') + 1,
        ]);
    }

    private function job(Status $status, ?User $owner = null): JobPosting
    {
        return ($owner ?? $this->user)->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A',
        ]);
    }

    public function test_move_changes_status_records_history_and_fills_applied_date(): void
    {
        $from = $this->makeStatus('Belum Dilamar', StageKey::Unapplied);
        $to = $this->makeStatus('Interview', StageKey::Interview);
        $job = $this->job($from);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.status', $job), ['stage_key' => 'interview'])
            ->assertOk()
            ->assertJsonPath('data.id', $job->id)
            ->assertJsonPath('data.status_id', $to->id)
            ->assertJsonPath('data.stage_key', 'interview')
            ->assertJsonPath('data.status_name', 'Interview')
            ->assertJsonPath('data.applied_at', today()->toDateString());

        $this->assertSame($to->id, $job->fresh()->status_id);
        $this->assertDatabaseHas('status_histories', [
            'job_posting_id' => $job->id, 'from_status_id' => $from->id, 'to_status_id' => $to->id,
        ]);
    }

    public function test_move_to_unapplied_or_cancelled_leaves_applied_date_empty(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->makeStatus('Belum Dilamar', StageKey::Unapplied);
        $this->makeStatus('Tidak Jadi', StageKey::Cancelled);

        foreach (['unapplied', 'cancelled'] as $stage) {
            $job = $this->job($applied);

            $this->actingAs($this->user)
                ->patchJson(route('jobs.status', $job), ['stage_key' => $stage])
                ->assertOk()
                ->assertJsonPath('data.stage_key', $stage)
                ->assertJsonPath('data.applied_at', null);
        }
    }

    public function test_earliest_status_wins_when_several_share_the_stage(): void
    {
        $from = $this->makeStatus('Dilamar', StageKey::Applied);
        $first = $this->makeStatus('Interview HR', StageKey::Interview);
        $this->makeStatus('Interview User', StageKey::Interview);
        $job = $this->job($from);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.status', $job), ['stage_key' => 'interview'])
            ->assertOk()
            ->assertJsonPath('data.status_id', $first->id);
    }

    public function test_stage_the_user_has_no_status_for_is_rejected(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $other = User::factory()->create();
        $this->makeStatus('Interview Orang Lain', StageKey::Interview, $other);
        $job = $this->job($applied);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.status', $job), ['stage_key' => 'interview'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stage_key']);

        $this->assertSame($applied->id, $job->fresh()->status_id);
        $this->assertDatabaseCount('status_histories', 0);
    }

    public function test_missing_or_unknown_stage_key_is_rejected(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $job = $this->job($applied);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.status', $job), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stage_key']);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.status', $job), ['stage_key' => 'terbang'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stage_key']);
    }

    public function test_moving_to_the_same_stage_writes_no_history(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $job = $this->job($applied);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.status', $job), ['stage_key' => 'applied'])
            ->assertOk();

        $this->assertDatabaseCount('status_histories', 0);
    }

    public function test_other_user_cannot_move_the_job(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $job = $this->job($applied);
        $other = User::factory()->create();
        $this->makeStatus('Interview', StageKey::Interview, $other);

        $this->actingAs($other)
            ->patchJson(route('jobs.status', $job), ['stage_key' => 'interview'])
            ->assertForbidden();

        $this->assertSame($applied->id, $job->fresh()->status_id);
    }

    public function test_deleted_job_is_not_found(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->makeStatus('Interview', StageKey::Interview);
        $job = $this->job($applied);
        $job->delete();

        $this->actingAs($this->user)
            ->patchJson(route('jobs.status', $job->id), ['stage_key' => 'interview'])
            ->assertNotFound();
    }

    public function test_guest_gets_401_as_json(): void
    {
        $job = $this->job($this->makeStatus('Dilamar', StageKey::Applied));

        $this->patchJson(route('jobs.status', $job), ['stage_key' => 'applied'])
            ->assertUnauthorized();
    }
}
