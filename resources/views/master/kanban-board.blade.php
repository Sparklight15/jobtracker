{{-- Papan Kanban dicetak server: 8 kolom tetap menurut makna tahap (stage_key), bukan menurut nama status. --}}
@php
    $byStage = $jobs->groupBy(fn ($job) => $job->status->stage_key->value);
    $stageOf = $statuses->mapWithKeys(fn ($status) => [$status->id => $status->stage_key->value]);
    $knownLocations = ['bandung', 'jakarta', 'remote'];
@endphp
<div class="kb-board" data-stages="{{ $stageOf->toJson() }}">
    @foreach (\App\Enums\StageKey::cases() as $stage)
        @php $cards = $byStage->get($stage->value, collect()); @endphp
        <div class="kanban-col" data-kb-stage="{{ $stage->value }}">
            <div class="kanban-col-header">
                <span class="card-label" data-i18n="col_{{ $stage->value }}">{{ mb_strtoupper(__('master.stages.'.$stage->value)) }}</span>
                <span class="kanban-count-badge">{{ $cards->count() }}</span>
            </div>
            @foreach ($cards as $job)
                @php
                    $loc = $job->location?->value;
                    $locKey = $loc && in_array(mb_strtolower($loc), $knownLocations, true) ? 'loc_'.mb_strtolower($loc) : null;
                @endphp
                <div class="kanban-card" data-id="{{ $job->id }}">
                    <b style="font-size:15px; color:var(--text-main);">{{ $job->company }}</b>
                    <div class="card-subtext" style="margin:2px 0 10px 0;">{{ $job->title }}</div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        @if ($loc)<span class="kanban-pill"@if ($locKey) data-i18n="{{ $locKey }}"@endif>{{ $loc }}</span>@endif
                        @if ($job->source)<span class="kanban-pill">{{ $job->source->value }}</span>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>