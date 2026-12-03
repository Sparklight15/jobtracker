<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Dashboard\BuildDashboardSegmentsAction;
use App\Enums\OptionType;
use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Option;
use App\Models\Status;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardSegmentsTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    private Status $applied;

    private Status $screening;

    private Status $rejected;

    private Option $high;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->applied = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->screening = $this->makeStatus('Screening', StageKey::Screening);
        $this->rejected = $this->makeStatus('Ditolak', StageKey::Rejected);
        $this->high = $this->makeOption(OptionType::Priority, 'Tinggi', 1);
    }

    private function makeStatus(string $name, StageKey $stage): Status
    {
        return $this->user->statuses()->create([
            'name' => $name, 'stage_key' => $stage, 'sort_order' => (int) $this->user->statuses()->max('sort_order') + 1,
        ]);
    }

    private function makeOption(OptionType $type, string $value, int $weight = 0): Option
    {
        return Option::forceCreate([
            'user_id' => $this->user->id, 'type' => $type, 'value' => $value, 'weight' => $weight, 'sort_order' => 1,
        ]);
    }

    private function job(string $date, ?Status $status = null, ?Option $priority = null, array $extra = []): JobPosting
    {
        return $this->user->jobPostings()->create($extra + [
            'status_id' => ($status ?? $this->applied)->id, 'title' => 'Dev', 'company' => 'PT A',
            'applied_at' => $date, 'priority_id' => $priority?->id,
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
    private function data(): array
    {
        return app(BuildDashboardSegmentsAction::class)->execute(
            $this->user,
            CarbonImmutable::parse('2026-10-01'),
            CarbonImmutable::parse('2026-10-31'),
        );
    }

    public function test_user_without_applications_gets_empty_payloads(): void
    {
        $d = $this->data();

        $this->assertSame([], $d['segments']);
        $this->assertSame([], $d['priority']);
        $this->assertSame([], $d['listing']);
    }

    public function test_segment_rows_carry_option_labels_and_responded_flag(): void
    {
        $source = $this->makeOption(OptionType::Source, 'LinkedIn');
        $replied = $this->job('2026-10-10', null, null, ['source_id' => $source->id]);
        $this->history($replied, $this->screening);
        $this->job('2026-10-11');

        $rows = $this->data()['segments'];

        $this->assertCount(2, $rows);
        $this->assertSame('LinkedIn', $rows[0]['source']);
        $this->assertSame(1, $rows[0]['responded']);
        $this->assertSame('Tidak diisi', $rows[1]['source']);
        $this->assertSame(0, $rows[1]['responded']);
    }

    public function test_priority_splits_into_responded_ghosted_and_rejected(): void
    {
        $replied = $this->job('2026-10-10', null, $this->high);
        $this->history($replied, $this->screening);
        $this->job('2026-10-11', null, $this->high);
        $rejected = $this->job('2026-10-12', $this->rejected, $this->high);
        $this->history($rejected, $this->rejected);

        $this->assertSame(
            [['label' => 'Tinggi', 'n' => 3, 'resp' => 33, 'ghost' => 34, 'rej' => 33]],
            $this->data()['priority'],
        );
    }

    public function test_priorities_are_ordered_by_weight_and_jobs_without_priority_are_skipped(): void
    {
        $low = $this->makeOption(OptionType::Priority, 'Rendah', 3);
        $this->job('2026-10-10', null, $low);
        $this->job('2026-10-11', null, $this->high);
        $this->job('2026-10-12');

        $this->assertSame(['Tinggi', 'Rendah'], array_column($this->data()['priority'], 'label'));
    }

    public function test_other_users_deleted_jobs_and_dates_outside_the_range_are_ignored(): void
    {
        $other = User::factory()->create();
        $otherStatus = $other->statuses()->create(['name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1]);
        $other->jobPostings()->create([
            'status_id' => $otherStatus->id, 'title' => 'Dev', 'company' => 'PT B', 'applied_at' => '2026-10-10',
        ]);
        $this->job('2026-10-10')->delete();
        $this->job('2026-08-10');

        $this->assertSame([], $this->data()['segments']);
    }

    public function test_listing_is_capped_by_config_and_not_limited_by_the_calendar(): void
    {
        config(['saka.dashboard.listing_max' => 2]);

        foreach (['2026-01-10', '2026-05-10', '2026-10-10'] as $date) {
            $this->job($date);
        }

        $this->assertCount(2, $this->data()['listing']);
    }

    public function test_page_ships_segment_and_listing_data_and_real_priority_rows(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('window.sakaSegmentData = []', false)
            ->assertSee('window.sakaListingData = []', false)
            ->assertDontSee('n=11');

        $job = $this->job(today()->toDateString(), null, $this->high);

        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('n=1')
            ->assertSee('Tinggi')
            ->assertSee($job->created_at->format('Y-m-d H:i:s'), false)
            ->assertDontSee('n=11');
    }
}
