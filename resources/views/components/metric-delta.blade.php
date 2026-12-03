@php
    $value = $value ?? null;
    $flat = $value === null || (float) $value === 0.0;
    $up = ! $flat && $value > 0;
    $good = $goodWhen === 'up' ? $up : ! $up;
    $tone = $flat ? 'mc-tone-warn' : ($good ? 'mc-tone-good' : 'mc-tone-bad');
    $text = $value === null
        ? '&ndash;'
        : rtrim(rtrim(number_format(abs((float) $value), 1, ',', '.'), '0'), ',') . $unit;
@endphp
<div class="mc-delta"><span class="mc-delta-val {{ $tone }}"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">@if ($flat)<path d="M5 12h14"></path>@elseif ($up)<path d="M12 19V5"></path><path d="M5 12l7-7 7 7"></path>@else<path d="M12 5v14"></path><path d="M19 12l-7 7-7-7"></path>@endif</svg>{!! $text !!}</span><span class="mc-delta-note" data-i18n="metric_vs_last">vs periode lalu</span></div>