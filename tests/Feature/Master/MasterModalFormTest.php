<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterModalFormTest extends TestCase
{
    use DatabaseTransactions;

    public function test_modal_has_dropdowns_filled_from_the_users_options_and_statuses(): void
    {
        $user = User::factory()->create();
        $unapplied = $user->statuses()->create(['name' => 'Belum Dilamar', 'stage_key' => StageKey::Unapplied, 'sort_order' => 1]);
        $applied = $user->statuses()->create(['name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 2]);
        $industry = $user->options()->create(['type' => 'industry', 'value' => 'Teknologi', 'sort_order' => 1]);
        $other = User::factory()->create();
        $other->options()->create(['type' => 'industry', 'value' => 'Rahasia Orang Lain', 'sort_order' => 1]);

        $html = $this->actingAs($user)->get(route('master.index'))->assertOk()->getContent();

        foreach (['industry_id', 'source_id', 'location_id', 'work_system_id', 'contract_id', 'priority_id', 'status_id'] as $key) {
            $this->assertStringContainsString('<select class="input-field" data-mk="'.$key.'">', $html);
        }
        $this->assertStringContainsString('<option value="'.$industry->id.'">Teknologi</option>', $html);
        $this->assertStringNotContainsString('Rahasia Orang Lain', $html);
        $this->assertStringContainsString('<option value="'.$unapplied->id.'" selected>Belum Dilamar</option>', $html);
        $this->assertStringContainsString('<option value="'.$applied->id.'">Dilamar</option>', $html);
    }

    public function test_modal_text_fields_carry_keys_for_the_script(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('master.index'))->getContent();

        foreach (['title', 'company', 'link', 'salary_min', 'salary_max', 'deadline', 'applied_at',
            'recruiter_name', 'recruiter_contact', 'notes', 'needs_cv', 'needs_portfolio', 'needs_cover', 'needs_cert'] as $key) {
            $this->assertStringContainsString('data-mk="'.$key.'"', $html, $key);
        }
    }

    public function test_save_button_no_longer_shows_a_fake_success_alert(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringNotContainsString("alert('Data lowongan berhasil", $js);
        $this->assertStringContainsString("sakaApi('/jobs', 'POST'", $js);
    }
}
