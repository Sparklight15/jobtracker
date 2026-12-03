{{-- Baris tabel Data dicetak server. Format tanggal dan rupiah sama dengan JS (BULAN, fmtRp) supaya filter tetap cocok. --}}
@php
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $fmtDate = fn ($d) => $d ? $d->format('d').' '.$months[$d->month - 1].' '.$d->year : '-';
    $fmtRp = fn ($v) => $v ? 'Rp '.number_format($v, 0, ',', '.') : '-';
    $dash = fn ($v) => filled($v) ? $v : '-';
    $trash = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--error-color)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path></svg>';
@endphp
@foreach ($jobs as $job)
    @php
        $statusClass = match ($job->status->stage_key->value) {
            'applied' => 'badge-dilamar',
            'screening' => 'badge-screening',
            'interview' => 'badge-interview',
            default => 'mt-badge-neutral',
        };
        $prioClass = match ($job->priority?->weight) {
            1 => 'badge-high',
            2 => 'badge-med',
            default => 'mt-badge-neutral',
        };
    @endphp
    <tr data-id="{{ $job->id }}">
        {{-- Kolom No: checkbox pilih baris (untuk hapus massal) + nomor urut. Kelas mt-rowsel sengaja bukan mt-check (itu milik checkbox berkas). --}}
        <td class="mt-sl mt-no"><label class="mt-sel"><input type="checkbox" class="mt-rowsel" aria-label="Pilih lowongan ini"><span class="mt-num">{{ $loop->iteration }}</span></label></td>
        <td>{{ $fmtDate($job->found_at) }}</td>
        <td><b>{{ $job->title }}</b></td>
        <td>{{ $job->company }}</td>
        <td>{{ $dash($job->industry?->value) }}</td>
        <td>{{ $dash($job->location?->value) }}</td>
        <td>{{ $dash($job->workSystem?->value) }}</td>
        <td>{{ $dash($job->contract?->value) }}</td>
        <td class="num">{{ $fmtRp($job->salary_min) }}</td>
        <td class="num">{{ $fmtRp($job->salary_max) }}</td>
        <td>{{ $dash($job->source?->value) }}</td>
        <td>
            @if ($job->link)
                <a class="mt-link" href="{{ $job->link }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $job->link) }}</a>
            @else
                -
            @endif
        </td>
        <td>{{ $fmtDate($job->deadline) }}</td>
        <td>{{ $fmtDate($job->applied_at) }}</td>
        <td>{{ $dash($job->sentTo?->value) }}</td>
        <td><span class="status-badge {{ $statusClass }}">{{ $job->status->name }}</span></td>
        <td>@if ($job->priority)<span class="status-badge {{ $prioClass }}">{{ $job->priority->value }}</span>@else - @endif</td>
        <td class="c"><input type="checkbox" class="mt-check" @checked($job->needs_cv) aria-label="centang" data-i18n-aria="mt_aria_check"></td>
        <td class="c"><input type="checkbox" class="mt-check" @checked($job->needs_portfolio) aria-label="centang" data-i18n-aria="mt_aria_check"></td>
        <td class="c"><input type="checkbox" class="mt-check" @checked($job->needs_cover) aria-label="centang" data-i18n-aria="mt_aria_check"></td>
        <td class="c"><input type="checkbox" class="mt-check" @checked($job->needs_cert) aria-label="centang" data-i18n-aria="mt_aria_check"></td>
        <td>{{ $dash($job->recruiter_name) }}</td>
        <td>{{ $dash($job->recruiter_contact) }}</td>
        <td class="mt-note" title="{{ $job->notes }}">{{ $dash($job->notes) }}</td>
        <td>-</td>
        <td class="mt-sr"><button type="button" class="mt-del" aria-label="Hapus baris" data-i18n-aria="mt_aria_delrow">{!! $trash !!}</button></td>
    </tr>
@endforeach