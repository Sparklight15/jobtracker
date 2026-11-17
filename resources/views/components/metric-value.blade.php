@php
    // null = belum ada data: tampil "–" (bukan 0 atau 0%). Teks non-angka (mis. "3/10") tampil apa adanya.
    $display = is_numeric($value)
        ? rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',')
        : $value;
@endphp
<div class="mc-value">@if ($value === null)&ndash;@else{{ $display }}{{ $suffix ?? '' }}@endif</div>
