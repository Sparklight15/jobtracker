<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Dashboard\BuildDashboardDelayAction;
use App\Enums\StageKey;
use App\Models\Status;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardDelayTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    private Status $applied;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->applied = $this->user->statuses()->create([
            'name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1,
        ]);
    }

    private function job(string $found, string $applied, ?User $owner = null): void
    {
        $owner ??= $this->user;
        $status = $owner->is($this->user) ? $this->applied : $owner->statuses()->create([
            'name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1,
        ]);

        $owner->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A',
            'found_at' => $found, 'applied_at' => $applied,
        ]);
    }

    /**
     * @return array{total: int, buckets: list<array{label: string, count: int, height: float}>}
     */
    private function delay(): array
    {
        return app(BuildDashboardDelayAction::class)->execute(
            $this->user,
            CarbonImmutable::parse('2026-10-01'),
            CarbonImmutable::parse('2026-10-31'),
        );
    }

    public function test_user_without_applications_gets_zero_total_and_configured_buckets(): void
    {
        $d = $this->delay();

        $this->assertSame(0, $d['total']);
        $this->assertSame(['0-1 hr', '2-3 hr', '4-6 hr', '7-10 hr', '>10 hr'], array_column($d['buckets'], 'label'));
        $this->assertSame([0, 0, 0, 0, 0], array_column($d['buckets'], 'count'));
    }

    public function test_jobs_fall_into_the_right_bucket(): void
    {
        $this->job('2026-10-01', '2026-10-02');
        $this->job('2026-10-01', '2026-10-04');
        $this->job('2026-10-01', '2026-10-20');

        $d = $this->delay();

        $this->assertSame(3, $d['total']);
        $this->assertSame([1, 1, 0, 0, 1], array_column($d['buckets'], 'count'));
    }

    public function test_height_is_relative_to_the_tallest_bar(): void
    {
        $this->job('2026-10-01', '2026-10-01');
        $this->job('2026-10-02', '2026-10-02');
        $this->job('2026-10-01', '2026-10-05');

        $b = $this->delay()['buckets'];

        $this->assertEquals(100, $b[0]['height']);
        $this->assertEquals(50, $b[2]['height']);
        $this->assertEquals(0, $b[1]['height']);
    }

    public function test_applied_before_found_counts_as_zero_days(): void
    {
        $this->job('2026-10-10', '2026-10-08');

        $this->assertSame(1, $this->delay()['buckets'][0]['count']);
    }

    public function test_other_users_jobs_and_dates_outside_the_range_are_ignored(): void
    {
        $this->job('2026-10-01', '2026-10-02', User::factory()->create());
        $this->job('2026-08-01', '2026-08-02');

        $this->assertSame(0, $this->delay()['total']);
    }
}
