<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\Option;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OptionTableRenderTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function option(User $owner, string $type, string $value, int $order = 1): Option
    {
        return $owner->options()->create(['type' => $type, 'value' => $value, 'sort_order' => $order]);
    }

    private function page(): TestResponse
    {
        return $this->actingAs($this->user)->get(route('master.index'))->assertOk();
    }

    public function test_option_cell_carries_type_and_id(): void
    {
        $industry = $this->option($this->user, 'industry', 'Teknologi');

        $this->page()->assertSee('<td data-type="industry" data-id="'.$industry->id.'">Teknologi</td>', false);
    }

    public function test_empty_cells_keep_their_type(): void
    {
        $this->option($this->user, 'industry', 'Teknologi');

        $this->page()
            ->assertSee('<td data-type="location"></td>', false)
            ->assertSee('<td data-type="sent_to"></td>', false);
    }

    public function test_status_cell_carries_stage(): void
    {
        $status = $this->user->statuses()->create([
            'name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1,
        ]);

        $this->page()->assertSee(
            '<td data-type="status" data-id="'.$status->id.'" data-stage="applied">Dilamar</td>',
            false
        );
    }

    public function test_longest_column_decides_the_row_count(): void
    {
        $this->option($this->user, 'industry', 'Teknologi', 1);
        $second = $this->option($this->user, 'industry', 'Konsultan', 2);

        $this->page()
            ->assertSee('<td class="mt-sl mt-no">2</td>', false)
            ->assertSee('<td data-type="industry" data-id="'.$second->id.'">Konsultan</td>', false);
    }

    public function test_archived_and_other_users_options_are_hidden(): void
    {
        $archived = $this->option($this->user, 'source', 'Sumber Lama');
        $archived->delete();
        $this->option(User::factory()->create(), 'source', 'Punya Orang Lain');

        $this->page()
            ->assertDontSee('Sumber Lama')
            ->assertDontSee('Punya Orang Lain');
    }

    public function test_add_row_spans_all_eight_columns(): void
    {
        $this->page()->assertSee('colspan="8" class="mt-add-hint"', false);
    }
}
