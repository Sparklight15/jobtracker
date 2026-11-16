<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JobTableRenderTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function makeStatus(User $owner, string $name): Status
    {
        return $owner->statuses()->create(['name' => $name, 'stage_key' => StageKey::Applied, 'sort_order' => 1]);
    }

    public function test_job_row_carries_id_and_formatted_cells(): void
    {
        $status = $this->makeStatus($this->user, 'Dilamar');
        $industry = $this->user->options()->create(['type' => 'industry', 'value' => 'Teknologi', 'sort_order' => 1]);
        $job = $this->user->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Frontend Dev', 'company' => 'PT A',
            'industry_id' => $industry->id, 'salary_min' => 5000000, 'found_at' => '2026-03-05',
        ]);

        $this->actingAs($this->user)->get(route('master.index'))
            ->assertOk()
            ->assertSee('<tr data-id="'.$job->id.'">', false)
            ->assertSee('<b>Frontend Dev</b>', false)
            ->assertSee('05 Mar 2026')
            ->assertSee('Rp 5.000.000')
            ->assertSee('Teknologi');
    }

    public function test_other_users_and_deleted_jobs_are_hidden(): void
    {
        $other = User::factory()->create();
        $other->jobPostings()->create([
            'status_id' => $this->makeStatus($other, 'Dilamar')->id, 'title' => 'Loker Orang Lain', 'company' => 'PT B',
        ]);
        $deleted = $this->user->jobPostings()->create([
            'status_id' => $this->makeStatus($this->user, 'Dilamar')->id, 'title' => 'Loker Terhapus', 'company' => 'PT C',
        ]);
        $deleted->delete();

        $this->actingAs($this->user)->get(route('master.index'))
            ->assertOk()
            ->assertDontSee('Loker Orang Lain')
            ->assertDontSee('Loker Terhapus');
    }

    public function test_job_title_is_escaped(): void
    {
        $this->user->jobPostings()->create([
            'status_id' => $this->makeStatus($this->user, 'Dilamar')->id, 'title' => '<script>x()</script>', 'company' => 'PT D',
        ]);

        $this->actingAs($this->user)->get(route('master.index'))
            ->assertOk()
            ->assertDontSee('<script>x()</script>', false);
    }
}
