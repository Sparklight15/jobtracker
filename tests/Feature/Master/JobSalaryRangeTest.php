<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JobSalaryRangeTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    private JobPosting $job;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $status = $this->user->statuses()->create(['name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1]);
        $this->job = $this->user->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A',
            'salary_min' => 5000000, 'salary_max' => 8000000,
        ]);
    }

    public function test_max_below_the_stored_min_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $this->job), ['salary_max' => 1000000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['salary_max']);

        $this->assertSame(8000000, $this->job->fresh()->salary_max);
    }

    public function test_min_above_the_stored_max_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $this->job), ['salary_min' => 9000000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['salary_max']);

        $this->assertSame(5000000, $this->job->fresh()->salary_min);
    }

    public function test_valid_partial_changes_and_clearing_are_accepted(): void
    {
        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $this->job), ['salary_max' => 6000000])
            ->assertOk()
            ->assertJsonPath('data.salary_max', 6000000);

        $this->actingAs($this->user)
            ->patchJson(route('jobs.update', $this->job), ['salary_min' => null])
            ->assertOk()
            ->assertJsonPath('data.salary_min', null);
    }
}
