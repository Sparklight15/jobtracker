<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Dashboard\BuildDashboardChartsAction;
use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    private Status $applied;

    private Status $screening;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->screening = $this->makeStatus('Screening', StageKey::Screening);
    }

    private function makeStatus(string $name, StageKey $stage, ?User $owner = null): Status
    {
        $owner ??= $this->user;

        return $owner->statuses()->create([
            'name' => $name, 'stage_key' => $stage, 'sort_order' => (int) $owner->statuses()->max('sort_order') + 1,
        ]);
    }

    private function appliedOn(string $date, ?User $owner = null): JobPosting
    {
        $owner ??= $this->user;
        $status = $owner->is($this->user) ? $this->applied : $this->makeStatus('Dilamar', StageKey::Applied, $owner);

        return $owner->jobPostings()->create([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A', 'applied_at' => $date,
        ]);
    }

    private function history(JobPosting $job, Status $to): void
    {
        StatusHistory::create([
            'job_posting_id' => $job->id, 'from_status_id' => null, 'to_status_id' => $to->id, 'changed_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function charts(): array
    {
        return app(BuildDashboardChartsAction::class)->execute($this->user, CarbonImmutable::parse('2026-10-30'));
    }

    public function test_user_without_applications_gets_empty_series_with_configured_sizes(): void
    {
        $c = $this->charts();

        $this->assertFalse($c['has_data']);
        $this->assertCount(8, $c['applications']['week']);
        $this->assertCount(6, $c['applications']['month']);
        $this->assertSame([7, 30, 90], array_keys($c['funnel']));
        $this->assertCount(7, $c['funnel'][7]);
        $this->assertCount(10, $c['funnel'][30]);
        $this->assertCount(13, $c['funnel'][90]);
    }

    public function test_bar_window_sizes_come_from_config(): void
    {
        config(['saka.dashboard.bar_weeks' => 3, 'saka.dashboard.bar_months' => 2]);

        $c = $this->charts();

        $this->assertCount(3, $c['applications']['week']);
        $this->assertCount(2, $c['applications']['month']);
    }

    public function test_weekly_bars_are_rolling_blocks_ending_on_the_last_day(): void
    {
        $this->appliedOn('2026-10-30');
        $this->appliedOn('2026-10-24');
        $this->appliedOn('2026-10-23');

        $week = $this->charts()['applications']['week'];

        $this->assertSame(['date' => '2026-10-24', 'count' => 2], $week[7]);
        $this->assertSame(['date' => '2026-10-17', 'count' => 1], $week[6]);
        $this->assertSame('2026-09-05', $week[0]['date']);
    }

    public function test_monthly_bars_use_calendar_months_and_ignore_days_after_the_end_date(): void
    {
        $this->appliedOn('2026-10-05');
        $this->appliedOn('2026-10-30');
        $this->appliedOn('2026-10-31');
        $this->appliedOn('2026-09-20');

        $month = $this->charts()['applications']['month'];

        $this->assertSame(['date' => '2026-10-01', 'count' => 2], $month[5]);
        $this->assertSame(['date' => '2026-09-01', 'count' => 1], $month[4]);
        $this->assertSame('2026-05-01', $month[0]['date']);
    }

    public function test_funnel_counts_applied_and_responded_per_block(): void
    {
        $replied = $this->appliedOn('2026-10-30');
        $this->history($replied, $this->screening);
        $this->appliedOn('2026-10-30');
        $this->appliedOn('2026-10-29');

        $funnel = $this->charts()['funnel'];

        $this->assertSame(['date' => '2026-10-30', 'applied' => 2, 'resp' => 1], $funnel[7][6]);
        $this->assertSame(['date' => '2026-10-29', 'applied' => 1, 'resp' => 0], $funnel[7][5]);
        $this->assertSame(['date' => '2026-10-30', 'applied' => 3, 'resp' => 1], $funnel[30][9]);
        $this->assertSame(['date' => '2026-10-30', 'applied' => 3, 'resp' => 1], $funnel[90][12]);
    }

    public function test_a_job_that_passed_several_response_stages_is_counted_once(): void
    {
        $interview = $this->makeStatus('Interview', StageKey::Interview);
        $job = $this->appliedOn('2026-10-30');
        $this->history($job, $this->screening);
        $this->history($job, $interview);

        $this->assertSame(1, $this->charts()['funnel'][7][6]['resp']);
    }

    public function test_other_users_and_deleted_jobs_are_not_counted(): void
    {
        $this->appliedOn('2026-10-30', User::factory()->create());
        $this->appliedOn('2026-10-29')->delete();

        $c = $this->charts();

        $this->assertFalse($c['has_data']);
        $this->assertSame(0, array_sum(array_column($c['funnel'][90], 'applied')));
    }

    public function test_has_data_looks_at_the_longest_window_only(): void
    {
        $this->appliedOn('2026-06-15');

        $c = $this->charts();

        $this->assertTrue($c['has_data']);
        $this->assertSame(0, array_sum(array_column($c['funnel'][90], 'applied')));
    }
}
