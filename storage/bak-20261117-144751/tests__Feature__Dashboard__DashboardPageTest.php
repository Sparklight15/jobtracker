<?php

namespace Tests\Feature\Dashboard;

use App\Enums\DashboardState;
use App\Enums\StageKey;
use App\Models\Status;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->user = User::factory()->create();
    }

    private function makeStatus(StageKey $stage): Status
    {
        return $this->user->statuses()->create([
            'name' => $stage->value, 'stage_key' => $stage,
            'sort_order' => (int) $this->user->statuses()->max('sort_order') + 1,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_default_range_is_last_30_days(): void
    {
        $response = $this->actingAs($this->user)->get('/dashboard');

        $response->assertOk();
        $period = $response->viewData('metrics')['period'];
        $today = CarbonImmutable::today();

        $this->assertSame($today->toDateString(), $period['to']);
        $this->assertSame($today->subDays(29)->toDateString(), $period['from']);
    }

    public function test_custom_range_is_used(): void
    {
        $response = $this->actingAs($this->user)->get('/dashboard?from=2026-10-01&to=2026-10-31');

        $response->assertOk();
        $this->assertSame('2026-10-01', $response->viewData('metrics')['period']['from']);
        $this->assertSame('2026-10-31', $response->viewData('metrics')['period']['to']);
    }

    public function test_from_after_to_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard?from=2026-11-10&to=2026-11-01')
            ->assertSessionHasErrors('to');
    }

    public function test_only_one_date_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard?from=2026-11-01')
            ->assertSessionHasErrors('to');
    }

    public function test_applied_count_uses_applied_over_total_format(): void
    {
        $this->user->jobPostings()->create([
            'status_id' => $this->makeStatus(StageKey::Applied)->id, 'title' => 'Dev', 'company' => 'PT A',
            'found_at' => '2026-10-08', 'applied_at' => '2026-10-10',
        ]);

        $this->actingAs($this->user)
            ->get('/dashboard?from=2026-10-01&to=2026-10-31')
            ->assertOk()
            ->assertViewHas('metrics', fn (array $m) => $m['total_jobs'] === 1)
            ->assertSee('1/1');
    }

    public function test_new_account_sees_banner_and_dashes_instead_of_zeros(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('metrics', fn (array $m) => $m['state'] === DashboardState::NoJobs)
            ->assertSee('Dashboard-mu masih kosong')
            ->assertSee('Tambah lowongan pertama')
            ->assertSee('&ndash;', false)
            ->assertDontSee('0/0')
            ->assertDontSee('data-spark', false);
    }

    public function test_empty_period_shows_message_but_keeps_real_deadline_count(): void
    {
        $this->user->jobPostings()->create([
            'status_id' => $this->makeStatus(StageKey::Unapplied)->id, 'title' => 'Dev', 'company' => 'PT A',
            'deadline' => today()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('metrics', fn (array $m) => $m['state'] === DashboardState::EmptyPeriod
                && $m['total_jobs'] === 1
                && $m['deadline_soon'] === 1)
            ->assertSee('Tidak ada lamaran pada periode ini')
            ->assertSee('Lihat 6 bulan terakhir')
            ->assertDontSee('Dashboard-mu masih kosong')
            ->assertDontSee('data-spark', false);
    }

    public function test_ready_state_shows_no_empty_messages_and_four_sparklines(): void
    {
        $this->user->jobPostings()->create([
            'status_id' => $this->makeStatus(StageKey::Applied)->id, 'title' => 'Dev', 'company' => 'PT A',
            'found_at' => '2026-10-08', 'applied_at' => '2026-10-10',
        ]);

        $response = $this->actingAs($this->user)->get('/dashboard?from=2026-10-01&to=2026-10-31');

        $response->assertOk()
            ->assertDontSee('Dashboard-mu masih kosong')
            ->assertDontSee('Tidak ada lamaran pada periode ini');
        $this->assertSame(4, substr_count($response->getContent(), 'data-spark='));
    }

    public function test_calendar_presets_carry_server_computed_dates(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-preset="6m"', false)
            ->assertSee('data-to="'.today()->toDateString().'"', false)
            ->assertSee('data-from="'.today()->subDays(29)->toDateString().'"', false);
    }

    public function test_new_account_sees_chart_placeholders_instead_of_charts(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('charts', fn (array $c) => $c['has_data'] === false)
            ->assertSee('Belum ada lamaran pada rentang waktu grafik ini.')
            ->assertDontSee('id="bc-wrap"', false)
            ->assertDontSee('id="lc-wrap"', false)
            ->assertDontSee('sakaLineChartData');
    }

    public function test_ready_state_draws_both_charts_and_ships_their_data(): void
    {
        $this->user->jobPostings()->create([
            'status_id' => $this->makeStatus(StageKey::Applied)->id, 'title' => 'Dev', 'company' => 'PT A',
            'found_at' => '2026-10-08', 'applied_at' => '2026-10-10',
        ]);

        $this->actingAs($this->user)
            ->get('/dashboard?from=2026-10-01&to=2026-10-31')
            ->assertOk()
            ->assertViewHas('charts', fn (array $c) => $c['has_data'] === true)
            ->assertSee('id="bc-wrap"', false)
            ->assertSee('id="lc-wrap"', false)
            ->assertSee('window.sakaApplicationsChartData', false)
            ->assertSee('window.sakaLineChartData', false)
            ->assertDontSee('Belum ada lamaran pada rentang waktu grafik ini.');
    }

    public function test_charts_end_on_the_calendar_end_date(): void
    {
        $this->user->jobPostings()->create([
            'status_id' => $this->makeStatus(StageKey::Applied)->id, 'title' => 'Dev', 'company' => 'PT A',
            'found_at' => '2026-10-08', 'applied_at' => '2026-10-10',
        ]);

        $charts = $this->actingAs($this->user)
            ->get('/dashboard?from=2026-10-01&to=2026-10-31')
            ->viewData('charts');

        $this->assertSame('2026-10-31', last($charts['funnel'][7])['date']);
    }
}
