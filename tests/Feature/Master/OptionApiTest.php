<?php

namespace Tests\Feature\Master;

use App\Enums\OptionType;
use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Option;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OptionApiTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function makeOption(OptionType $type, string $value, array $extra = [], ?User $owner = null): Option
    {
        return ($owner ?? $this->user)->options()->create(['type' => $type, 'value' => $value, 'sort_order' => 1] + $extra);
    }

    private function makeJobUsing(Option $option): JobPosting
    {
        $status = $this->user->statuses()->create([
            'name' => 'Dilamar', 'stage_key' => StageKey::Applied, 'sort_order' => 1,
        ]);

        return $this->user->jobPostings()->create([
            'status_id' => $status->id,
            'title' => 'Dev',
            'company' => 'PT A',
            $option->type->jobPostingColumn() => $option->id,
        ]);
    }

    public function test_store_creates_option_for_the_logged_in_user(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('options.store'), ['type' => 'industry', 'value' => '  Fin   tech  '])
            ->assertCreated()
            ->assertJsonPath('data.value', 'Fin tech');

        $this->assertDatabaseHas('options', [
            'user_id' => $this->user->id, 'type' => 'industry', 'value' => 'Fin tech', 'sort_order' => 1,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('options.store'), ['type' => 'industry', 'value' => 'Energi'])
            ->assertJsonPath('data.sort_order', 2);
    }

    public function test_unknown_type_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('options.store'), ['type' => 'hacker', 'value' => 'X'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');
    }

    public function test_empty_value_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('options.store'), ['type' => 'industry', 'value' => '   '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('value');
    }

    public function test_duplicate_name_with_different_case_is_rejected(): void
    {
        $this->makeOption(OptionType::Contract, 'Magang');

        $this->actingAs($this->user)
            ->postJson(route('options.store'), ['type' => 'contract', 'value' => 'magang'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('value');
    }

    public function test_new_priority_gets_the_next_weight(): void
    {
        $this->makeOption(OptionType::Priority, 'Rendah', ['weight' => 3]);

        $this->actingAs($this->user)
            ->postJson(route('options.store'), ['type' => 'priority', 'value' => 'Opsional'])
            ->assertJsonPath('data.weight', 4);
    }

    public function test_unused_option_is_deleted_permanently(): void
    {
        $option = $this->makeOption(OptionType::Industry, 'Teknologi');

        $this->actingAs($this->user)
            ->deleteJson(route('options.destroy', $option))
            ->assertOk()
            ->assertJsonPath('data.result', 'deleted')
            ->assertJsonPath('message', __('master.option_deleted'));

        $this->assertDatabaseMissing('options', ['id' => $option->id]);
    }

    public function test_used_option_is_archived_and_label_stays_on_the_job(): void
    {
        $option = $this->makeOption(OptionType::Industry, 'Teknologi');
        $job = $this->makeJobUsing($option);

        $this->actingAs($this->user)
            ->deleteJson(route('options.destroy', $option))
            ->assertOk()
            ->assertJsonPath('data.result', 'archived')
            ->assertJsonPath('message', __('master.option_archived'));

        $this->assertSoftDeleted($option);
        $this->assertSame('Teknologi', $job->fresh()->industry->value);
    }

    public function test_option_used_only_by_a_deleted_job_is_still_archived(): void
    {
        $option = $this->makeOption(OptionType::Source, 'LinkedIn');
        $this->makeJobUsing($option)->delete();

        $this->actingAs($this->user)
            ->deleteJson(route('options.destroy', $option))
            ->assertJsonPath('data.result', 'archived');

        $this->assertSoftDeleted($option);
    }

    public function test_recreating_an_archived_option_revives_it(): void
    {
        $old = $this->makeOption(OptionType::Source, 'linkedin');
        $old->delete();

        $this->actingAs($this->user)
            ->postJson(route('options.store'), ['type' => 'source', 'value' => 'LinkedIn'])
            ->assertCreated();

        $this->assertSame(1, $this->user->options()->withTrashed()->where('type', 'source')->count());
        $this->assertSame('LinkedIn', Option::find($old->id)->value);
    }

    public function test_rename_works_and_keeps_the_same_name_with_new_case_valid(): void
    {
        $option = $this->makeOption(OptionType::Contract, 'Kontrak');

        $this->actingAs($this->user)
            ->patchJson(route('options.update', $option), ['value' => 'KONTRAK'])
            ->assertOk()
            ->assertJsonPath('data.value', 'KONTRAK');

        $this->assertSame('KONTRAK', $option->fresh()->value);
    }

    public function test_rename_to_an_existing_name_is_rejected(): void
    {
        $this->makeOption(OptionType::Contract, 'Magang');
        $option = $this->makeOption(OptionType::Contract, 'Kontrak', ['sort_order' => 2]);

        $this->actingAs($this->user)
            ->patchJson(route('options.update', $option), ['value' => 'magang'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('value');
    }

    public function test_rename_to_a_name_in_the_archive_is_rejected(): void
    {
        $this->makeOption(OptionType::Contract, 'Freelance')->delete();
        $option = $this->makeOption(OptionType::Contract, 'Kontrak', ['sort_order' => 2]);

        $this->actingAs($this->user)
            ->patchJson(route('options.update', $option), ['value' => 'freelance'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('value');
    }

    public function test_other_users_option_cannot_be_changed_or_deleted(): void
    {
        $other = User::factory()->create();
        $option = $this->makeOption(OptionType::Industry, 'Rahasia', [], $other);

        $this->actingAs($this->user)
            ->patchJson(route('options.update', $option), ['value' => 'Ubah'])
            ->assertForbidden()
            ->assertJsonPath('message', __('master.forbidden'));

        $this->actingAs($this->user)
            ->deleteJson(route('options.destroy', $option))
            ->assertForbidden();

        $this->assertSame('Rahasia', $option->fresh()->value);
    }

    public function test_guest_gets_401_as_json(): void
    {
        $this->postJson(route('options.store'), ['type' => 'industry', 'value' => 'X'])
            ->assertUnauthorized();
    }
}
