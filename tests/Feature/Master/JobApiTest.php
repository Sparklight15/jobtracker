<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Option;
use App\Models\Status;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JobApiTest extends TestCase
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

    private function option(User $owner, string $type, string $value): Option
    {
        return $owner->options()->create(['type' => $type, 'value' => $value, 'sort_order' => 1]);
    }

    private function job(Status $status, ?User $owner = null): JobPosting
    {
        return ($owner ?? $this->user)->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A',
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(Status $status, array $extra = []): array
    {
        return array_merge(['title' => 'Frontend Dev', 'company' => 'PT A', 'status_id' => $status->id], $extra);
    }

    public function test_store_creates_job_and_first_history(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);
        $industry = $this->option($this->user, 'industry', 'Teknologi');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, [
                'title' => '  Frontend   Dev ',
                'industry_id' => $industry->id,
                'salary_min' => 5000000,
                'salary_max' => 8000000,
                'needs_cv' => true,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.title', 'Frontend Dev')
            ->assertJsonPath('data.industry_id', $industry->id)
            ->assertJsonPath('data.applied_at', today()->toDateString())
            ->assertJsonPath('data.needs_cv', true)
            ->assertJsonPath('data.needs_cert', false);

        $job = $this->user->jobPostings()->firstOrFail();
        $this->assertNotNull($job->found_at);
        $this->assertDatabaseHas('status_histories', [
            'job_posting_id' => $job->id, 'from_status_id' => null, 'to_status_id' => $status->id,
        ]);
    }

    public function test_store_in_unapplied_stage_leaves_applied_date_empty(): void
    {
        $status = $this->makeStatus('Belum Dilamar', StageKey::Unapplied);

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status))
            ->assertCreated()
            ->assertJsonPath('data.applied_at', null);
    }

    public function test_store_requires_title_company_and_status(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'company', 'status_id']);
    }

    public function test_store_rejects_status_and_options_that_are_not_valid_for_the_user(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);
        $other = User::factory()->create();
        $foreignStatus = $this->makeStatus('Punya Orang', StageKey::Applied, $other);
        $foreignOption = $this->option($other, 'industry', 'Orang Lain');
        $archived = $this->option($this->user, 'industry', 'Lama');
        $archived->delete();
        $source = $this->option($this->user, 'source', 'LinkedIn');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($foreignStatus))
            ->assertStatus(422)->assertJsonValidationErrors('status_id');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['industry_id' => $foreignOption->id]))
            ->assertStatus(422)->assertJsonValidationErrors('industry_id');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['industry_id' => $archived->id]))
            ->assertStatus(422)->assertJsonValidationErrors('industry_id');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['industry_id' => $source->id]))
            ->assertStatus(422)->assertJsonValidationErrors('industry_id');
    }

    public function test_salary_and_link_rules(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['salary_min' => 8000000, 'salary_max' => 5000000]))
            ->assertStatus(422)->assertJsonValidationErrors('salary_max');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['link' => 'javascript:alert(1)']))
            ->assertStatus(422)->assertJsonValidationErrors('link');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['link' => 'https://contoh.id/loker/1']))
            ->assertCreated();
    }

    public function test_title_is_limited_to_one_hundred_fifty_characters(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['title' => str_repeat('a', 151)]))
            ->assertStatus(422)->assertJsonValidationErrors('title');

        $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status, ['title' => str_repeat('a', 150)]))
            ->assertCreated();
    }

    public function test_update_changes_fields_but_never_owner_or_image(): void
    {
        $job = $this->job($this->makeStatus('Dilamar', StageKey::Applied));
        $other = User::factory()->create();

        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $job), ['title' => 'Baru', 'user_id' => $other->id, 'image_path' => 'x.png'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Baru');

        $job->refresh();
        $this->assertSame($this->user->id, $job->user_id);
        $this->assertNull($job->image_path);
    }

    public function test_status_change_records_history_and_fills_applied_date(): void
    {
        $from = $this->makeStatus('Belum Dilamar', StageKey::Unapplied);
        $to = $this->makeStatus('Dilamar', StageKey::Applied);
        $job = $this->job($from);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $job), ['status_id' => $to->id])
            ->assertOk()
            ->assertJsonPath('data.status_id', $to->id)
            ->assertJsonPath('data.applied_at', today()->toDateString());

        $this->assertDatabaseHas('status_histories', [
            'job_posting_id' => $job->id, 'from_status_id' => $from->id, 'to_status_id' => $to->id,
        ]);
    }

    public function test_explicit_applied_date_is_kept_on_status_change(): void
    {
        $from = $this->makeStatus('Belum Dilamar', StageKey::Unapplied);
        $to = $this->makeStatus('Dilamar', StageKey::Applied);
        $job = $this->job($from);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $job), ['status_id' => $to->id, 'applied_at' => '2026-01-05'])
            ->assertOk()
            ->assertJsonPath('data.applied_at', '2026-01-05');
    }

    public function test_moving_to_cancelled_does_not_set_applied_date(): void
    {
        $from = $this->makeStatus('Belum Dilamar', StageKey::Unapplied);
        $to = $this->makeStatus('Tidak Jadi', StageKey::Cancelled);
        $job = $this->job($from);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $job), ['status_id' => $to->id])
            ->assertOk()
            ->assertJsonPath('data.applied_at', null);
    }

    public function test_same_status_writes_no_history(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);
        $job = $this->job($status);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $job), ['status_id' => $status->id, 'title' => 'Sama'])
            ->assertOk();

        $this->assertSame(0, StatusHistory::where('job_posting_id', $job->id)->count());
    }

    public function test_other_user_cannot_update_or_delete(): void
    {
        $job = $this->job($this->makeStatus('Dilamar', StageKey::Applied));
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->patchJson(route('jobs.update', $job), ['title' => 'X'])
            ->assertForbidden();

        $this->actingAs($stranger)
            ->deleteJson(route('jobs.destroy', $job))
            ->assertForbidden();

        $this->assertSame('Dev', $job->fresh()->title);
    }

    public function test_destroy_soft_deletes_and_keeps_history(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);

        $id = $this->actingAs($this->user)
            ->postJson(route('jobs.store'), $this->payload($status))
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->user)
            ->deleteJson(route('jobs.destroy', $id))
            ->assertOk();

        $this->assertSoftDeleted('job_postings', ['id' => $id]);
        $this->assertDatabaseHas('status_histories', ['job_posting_id' => $id]);
    }

    public function test_deleted_job_is_not_found(): void
    {
        $job = $this->job($this->makeStatus('Dilamar', StageKey::Applied));
        $job->delete();

        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $job->id), ['title' => 'X'])
            ->assertNotFound();
    }

    public function test_guest_gets_401_as_json(): void
    {
        $this->postJson(route('jobs.store'), [])->assertUnauthorized();
    }
}
