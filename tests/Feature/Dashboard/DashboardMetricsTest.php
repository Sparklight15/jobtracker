<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Dashboard\BuildDashboardMetricsAction;
use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $extra
     */
    private function job(Status $status, array $extra = [], ?User $owner = null): JobPosting
    {
        return ($owner ?? $this->user)->jobPostings()->create(array_merge([
            'status_id' => $status->id, 'title' => 'Dev', 'company' => 'PT A',
        ], $extra));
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
    private function metrics(?User $user = null): array
    {
        return (new BuildDashboardMetricsAction)->execute(
            $user ?? $this->user,
            CarbonImmutable::parse('2026-10-01'),
            CarbonImmutable::parse('2026-10-30'),
        );
    }

    public function test_user_without_data_gets_zeros(): void
    {
        $m = $this->metrics();

        $this->assertSame(0, $m['applied']);
        $this->assertEquals(0.0, $m['response_rate']);
        $this->assertEquals(0.0, $m['interview_rate']);
        $this->assertEquals(0.0, $m['avg_days_to_apply']);
        $this->assertSame(0, $m['ghosted']);
        $this->assertSame(0, $m['deadline_soon']);
        $this->assertNull($m['delta']['applied_pct']);
        $this->assertCount(10, $m['spark_applied']);
    }

    public function test_applied_counts_only_the_period_own_and_active_jobs(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->job($applied, ['applied_at' => '2026-10-05']);
        $this->job($applied, ['applied_at' => '2026-10-30']);
        $this->job($applied, ['applied_at' => '2026-09-30']);
        $this->job($applied, ['applied_at' => '2026-10-10'])->delete();
        $other = User::factory()->create();
        $this->job($this->makeStatus('Dilamar', StageKey::Applied, $other), ['applied_at' => '2026-10-10'], $other);

        $this->assertSame(2, $this->metrics()['applied']);
    }

    public function test_response_and_interview_rates_follow_status_history(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $screening = $this->makeStatus('Screening', StageKey::Screening);
        $interview = $this->makeStatus('Interview', StageKey::Interview);
        $rejected = $this->makeStatus('Ditolak', StageKey::Rejected);

        $silent = $this->job($applied, ['applied_at' => '2026-10-02']);
        $this->history($silent, $applied);

        $screened = $this->job($applied, ['applied_at' => '2026-10-03']);
        $this->history($screened, $applied);
        $this->history($screened, $screening);

        $turnedDown = $this->job($applied, ['applied_at' => '2026-10-04']);
        $this->history($turnedDown, $applied);
        $this->history($turnedDown, $rejected);

        $interviewed = $this->job($applied, ['applied_at' => '2026-10-05']);
        $this->history($interviewed, $applied);
        $this->history($interviewed, $interview);

        $m = $this->metrics();

        $this->assertSame(4, $m['applied']);
        $this->assertEquals(75.0, $m['response_rate']);
        $this->assertEquals(25.0, $m['interview_rate']);
    }

    public function test_average_days_from_found_to_applied(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->job($applied, ['found_at' => '2026-10-01', 'applied_at' => '2026-10-03']);
        $this->job($applied, ['found_at' => '2026-10-01', 'applied_at' => '2026-10-05']);

        $this->assertEquals(3.0, $this->metrics()['avg_days_to_apply']);
    }

    public function test_ghosted_counts_only_old_jobs_still_in_applied_stage(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $screening = $this->makeStatus('Screening', StageKey::Screening);

        $this->job($applied, ['status_changed_at' => now()->subDays(20)]);
        $this->job($applied, ['status_changed_at' => now()->subDays(3)]);
        $this->job($screening, ['status_changed_at' => now()->subDays(20)]);

        $this->assertSame(1, $this->metrics()['ghosted']);
    }

    public function test_deadline_soon_counts_only_unapplied_jobs_due_within_seven_days(): void
    {
        $unapplied = $this->makeStatus('Belum Dilamar', StageKey::Unapplied);
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);

        $this->job($unapplied, ['deadline' => today()->addDays(3)->toDateString()]);
        $this->job($unapplied, ['deadline' => today()->toDateString()]);
        $this->job($unapplied, ['deadline' => today()->addDays(10)->toDateString()]);
        $this->job($unapplied, ['deadline' => today()->subDay()->toDateString()]);
        $this->job($applied, ['deadline' => today()->addDays(2)->toDateString()]);

        $this->assertSame(2, $this->metrics()['deadline_soon']);
    }

    public function test_delta_compares_with_the_previous_period_of_equal_length(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->job($applied, ['applied_at' => '2026-09-10']);
        $this->job($applied, ['applied_at' => '2026-09-20']);
        foreach (['2026-10-02', '2026-10-03', '2026-10-04'] as $date) {
            $this->job($applied, ['applied_at' => $date]);
        }

        $this->assertEquals(50.0, $this->metrics()['delta']['applied_pct']);
    }

    public function test_weekly_sparkline_has_ten_buckets_ending_on_the_last_day(): void
    {
        $applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->job($applied, ['applied_at' => '2026-10-30']);
        $this->job($applied, ['applied_at' => '2026-10-24']);
        $this->job($applied, ['applied_at' => '2026-10-23']);

        $spark = $this->metrics()['spark_applied'];

        $this->assertCount(10, $spark);
        $this->assertSame(2, $spark[9]);
        $this->assertSame(1, $spark[8]);
    }
}
