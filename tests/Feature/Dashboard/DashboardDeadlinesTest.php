<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Dashboard\BuildDashboardDeadlinesAction;
use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DashboardDeadlinesTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    private Status $unapplied;

    private Status $applied;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->unapplied = $this->makeStatus($this->user, 'Belum Dilamar', StageKey::Unapplied);
        $this->applied = $this->makeStatus($this->user, 'Dilamar', StageKey::Applied);
    }

    private function makeStatus(User $owner, string $name, StageKey $stage): Status
    {
        return $owner->statuses()->create([
            'name' => $name, 'stage_key' => $stage, 'sort_order' => (int) $owner->statuses()->max('sort_order') + 1,
        ]);
    }

    private function job(string $company, ?string $deadline, ?Status $status = null, ?User $owner = null): JobPosting
    {
        $owner ??= $this->user;
        $status ??= $owner->is($this->user)
            ? $this->unapplied
            : $this->makeStatus($owner, 'Belum Dilamar', StageKey::Unapplied);

        return $owner->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => $company, 'deadline' => $deadline,
        ]);
    }

    /**
     * @return Collection<int, JobPosting>
     */
    private function rows(): Collection
    {
        return app(BuildDashboardDeadlinesAction::class)->execute($this->user, CarbonImmutable::parse('2026-11-17'));
    }

    public function test_rows_are_sorted_by_nearest_deadline_and_skip_past_ones(): void
    {
        $this->job('C', '2026-11-20');
        $this->job('Lewat', '2026-11-16');
        $this->job('A', '2026-11-17');
        $this->job('B', '2026-11-18');

        $this->assertSame(['A', 'B', 'C'], $this->rows()->pluck('company')->all());
    }

    public function test_only_unapplied_jobs_with_a_deadline_of_the_user_are_listed(): void
    {
        $this->job('Sudah dilamar', '2026-11-18', $this->applied);
        $this->job('Tanpa deadline', null);
        $this->job('Milik orang lain', '2026-11-18', null, User::factory()->create());
        $this->job('Dihapus', '2026-11-18')->delete();
        $this->job('Valid', '2026-11-19');

        $this->assertSame(['Valid'], $this->rows()->pluck('company')->all());
    }

    public function test_row_count_comes_from_config(): void
    {
        config(['saka.dashboard.deadline_rows' => 2]);

        foreach (['A' => '18', 'B' => '19', 'C' => '20'] as $company => $day) {
            $this->job($company, '2026-11-'.$day);
        }

        $this->assertSame(['A', 'B'], $this->rows()->pluck('company')->all());
    }

    public function test_page_lists_deadlines_and_shows_a_message_when_there_are_none(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Tidak ada deadline dalam waktu dekat.');

        $this->job('Studio Kopi', today()->addDays(2)->toDateString());

        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Studio Kopi')
            ->assertDontSee('Tidak ada deadline dalam waktu dekat.');
    }
}
