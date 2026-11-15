<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OptionSheetScriptTest extends TestCase
{
    use DatabaseTransactions;

    public function test_script_receives_column_order_and_stage_keys_from_server(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('master.index'))
            ->assertOk()
            ->assertSee('const COLS = ["industry","work_system","contract","source","sent_to","status","priority","location"];', false)
            ->assertSee('"unapplied":', false)
            ->assertSee('"rejected":', false);
    }
}
