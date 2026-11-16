<?php

namespace Tests\Feature\Master;

use App\Enums\StageKey;
use App\Models\JobPosting;
use App\Models\Status;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KanbanBoardRenderTest extends TestCase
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
    private function job(Status $status, string $title, string $company = 'PT A', ?User $owner = null, array $extra = []): JobPosting
    {
        return ($owner ?? $this->user)->jobPostings()->create(array_merge([
            'status_id' => $status->id, 'title' => $title, 'company' => $company,
        ], $extra));
    }

    private function board(): DOMXPath
    {
        $html = $this->actingAs($this->user)->get(route('master.index'))->assertOk()->getContent();

        libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }

    private function cardCount(DOMXPath $xp, string $stage): int
    {
        return $xp->query('//div[contains(@class,"kb-board")]/div[@data-kb-stage="'.$stage.'"]/div[contains(@class,"kanban-card")]')->length;
    }

    private function cardText(DOMXPath $xp, string $stage): string
    {
        $text = '';
        foreach ($xp->query('//div[contains(@class,"kb-board")]/div[@data-kb-stage="'.$stage.'"]/div[contains(@class,"kanban-card")]') as $node) {
            $text .= ' '.preg_replace('/\s+/', ' ', $node->textContent);
        }

        return $text;
    }

    private function badge(DOMXPath $xp, string $stage): string
    {
        return trim($xp->query('//div[contains(@class,"kb-board")]/div[@data-kb-stage="'.$stage.'"]//span[contains(@class,"kanban-count-badge")]')->item(0)->textContent);
    }

    public function test_board_always_has_eight_columns_in_stage_order(): void
    {
        $stages = [];
        foreach ($this->board()->query('//div[contains(@class,"kb-board")]/div/@data-kb-stage') as $attr) {
            $stages[] = $attr->value;
        }

        $this->assertSame(array_map(fn (StageKey $s) => $s->value, StageKey::cases()), $stages);
    }

    public function test_cards_go_to_the_column_of_their_stage_key_not_their_name(): void
    {
        $interview = $this->makeStatus('Wawancara', StageKey::Interview);
        $applied = $this->makeStatus('Sudah Kirim', StageKey::Applied);
        $this->job($interview, 'Satu');
        $this->job($applied, 'Dua');

        $xp = $this->board();

        $this->assertSame(1, $this->cardCount($xp, 'interview'));
        $this->assertStringContainsString('Satu', $this->cardText($xp, 'interview'));
        $this->assertSame(1, $this->cardCount($xp, 'applied'));
        $this->assertStringContainsString('Dua', $this->cardText($xp, 'applied'));
        $this->assertSame(0, $this->cardCount($xp, 'unapplied'));
    }

    public function test_statuses_sharing_a_stage_share_one_column_and_badge_counts_cards(): void
    {
        $a = $this->makeStatus('Interview HR', StageKey::Interview);
        $b = $this->makeStatus('Interview User', StageKey::Interview);
        $this->job($a, 'Satu');
        $this->job($b, 'Dua');

        $xp = $this->board();

        $this->assertSame(2, $this->cardCount($xp, 'interview'));
        $this->assertSame('2', $this->badge($xp, 'interview'));
        $this->assertSame('0', $this->badge($xp, 'rejected'));
    }

    public function test_other_users_and_deleted_jobs_are_hidden(): void
    {
        $mine = $this->makeStatus('Dilamar', StageKey::Applied);
        $other = User::factory()->create();
        $theirs = $this->makeStatus('Dilamar', StageKey::Applied, $other);
        $this->job($theirs, 'Rahasia', 'PT Lain', $other);
        $this->job($mine, 'Dihapus')->delete();
        $this->job($mine, 'Tampil');

        $xp = $this->board();

        $this->assertSame(1, $this->cardCount($xp, 'applied'));
        $this->assertStringContainsString('Tampil', $this->cardText($xp, 'applied'));
        $this->assertStringNotContainsString('Rahasia', $this->cardText($xp, 'applied'));
    }

    public function test_card_carries_job_id_and_known_location_translation_key(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);
        $bandung = $this->user->options()->create(['type' => 'location', 'value' => 'Bandung', 'sort_order' => 1]);
        $job = $this->job($status, 'Dev', 'PT A', null, ['location_id' => $bandung->id]);

        $xp = $this->board();

        $this->assertSame(1, $xp->query('//div[contains(@class,"kb-board")]//div[@data-id="'.$job->id.'"]//span[@data-i18n="loc_bandung"]')->length);
    }

    public function test_board_exposes_status_to_stage_map_for_the_script(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);

        $xp = $this->board();
        $json = $xp->query('//div[contains(@class,"kb-board")]/@data-stages')->item(0)->value;

        $this->assertSame('applied', json_decode($json, true)[$status->id]);
    }

    public function test_card_text_is_escaped(): void
    {
        $status = $this->makeStatus('Dilamar', StageKey::Applied);
        $this->job($status, '<i>x</i>');

        $html = $this->actingAs($this->user)->get(route('master.index'))->getContent();

        $this->assertStringNotContainsString('<i>x</i>', $html);
        $this->assertStringContainsString('&lt;i&gt;x&lt;/i&gt;', $html);
    }
}
