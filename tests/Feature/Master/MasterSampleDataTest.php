<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterSampleDataTest extends TestCase
{
    use DatabaseTransactions;

    public function test_master_page_has_no_sample_rows_or_cards(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('master.index'))
            ->assertOk()
            ->getContent();

        // Placeholder form (mis. "cth: PT Maju Digital") adalah teks petunjuk, bukan data contoh.
        $visible = preg_replace('/placeholder="[^"]*"/', '', $html);

        foreach (['PT Maju Digital', 'Studio Kopi', 'Nusa Tech', 'Warna Labs', 'Retail & E-commerce', 'seedDummy'] as $sample) {
            $this->assertStringNotContainsString($sample, $visible);
        }
        $this->assertStringNotContainsString('class="kanban-card"', $html);
    }
}
