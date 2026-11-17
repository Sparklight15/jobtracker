<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SAKA (Saya Akan Kerja)</title>

    <!-- Terapkan tema & bahasa tersimpan SEBELUM halaman dirender (tanpa kedipan) -->
    <script>
        (function() {
            try {
                var t = localStorage.getItem('saka_theme');
                var l = localStorage.getItem('saka_lang');
                document.documentElement.setAttribute('data-theme', t === 'dark' ? 'dark' : 'light');
                document.documentElement.setAttribute('lang', l === 'en' ? 'en' : 'id');
            } catch (e) {}
        })();
    </script>

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Instrument+Serif:ital@0;1&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Vite CSS & JS -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @php
        $m = $metrics;
        $state = $m['state'];
        $noJobs = $state === \App\Enums\DashboardState::NoJobs;
        $hasData = $state === \App\Enums\DashboardState::Ready;

        $rangeTo = today()->toDateString();
        $range30From = today()->subDays((int) config('saka.dashboard.default_range_days') - 1)->toDateString();
        $range6mFrom = today()->subMonths((int) config('saka.dashboard.long_range_months'))->addDay()->toDateString();
        $is30 = $from->toDateString() === $range30From && $to->toDateString() === $rangeTo;
    @endphp

    <div class="dashboard-wrapper" style="display:flex; min-height:100vh;">

        <!-- SIDEBAR GANDA -->
        @include('components.sidebar')

        <!-- MAIN CONTENT AREA -->
        <main style="flex:1; padding:32px 40px; min-width:0;">

            <!-- Header Top bar -->
            <div
                style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; flex-wrap:wrap; gap:16px;">
                <div>
                    <div class="card-label" data-i18n="header_label">DASHBOARD</div>
                    <h1 style="font-size:36px; margin-top:4px; margin-bottom:0; font-weight:800; line-height:1.1;">
                        <span data-i18n="header_title_1">udah sejauh mana lamarannya?</span><br>
                        <em style="font-family:'Instrument Serif',serif; font-style:italic; font-weight:400; color:var(--pink-accent);"
                            data-i18n="header_title_2">cek aja disini.</em>
                    </h1>
                </div>

                <!-- Kumpulan Tombol di Pojok Kanan Atas -->
                <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">

                    <!-- 1. Kalender -->
                    <div style="position:relative;">
                        <button id="calendar-btn" class="icon-filter-btn" title="Pilih Tanggal"
                            data-i18n-title="cal_pick_date">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span id="calendar-label" style="font-size:12px; font-weight:500;">{{ $from->locale("id")->translatedFormat("j M Y") }} &ndash; {{ $to->locale("id")->translatedFormat("j M Y") }}</span>
                        </button>

                        <div id="calendar-popup" class="filter-popup-card" style="display:none;">
                            <div
                                style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                <b style="font-size:14px;" data-i18n="cal_pick_range">Pilih Periode Tanggal</b>
                                <button class="popup-close-btn" id="calendar-close"
                                    data-i18n-aria="aria_close">✕</button>
                            </div>
                            <div style="display:flex; gap:6px; margin-bottom:10px;">
                                <span class="popup-chip{{ $is30 ? " on" : "" }}" data-preset="30" data-from="{{ $range30From }}" data-to="{{ $rangeTo }}" style="font-size:11px; padding:4px 10px;" data-i18n="cal_last_30">30 Hari Terakhir</span>
                                <span class="popup-chip" data-preset="6m" data-from="{{ $range6mFrom }}" data-to="{{ $rangeTo }}" style="font-size:11px; padding:4px 10px;" data-i18n="cal_last_6m">6 Bulan Terakhir</span>
                            </div>
                            <div class="date-range-grid">
                                <div>
                                    <label style="font-size:10px; color:var(--text-muted); margin-bottom:2px;"
                                        data-i18n="cal_from">Dari Tanggal</label>
                                    <input type="date" class="popup-input" id="cal-from" value="{{ $from->toDateString() }}">
                                </div>
                                <div>
                                    <label style="font-size:10px; color:var(--text-muted); margin-bottom:2px;"
                                        data-i18n="cal_to">Sampai Tanggal</label>
                                    <input type="date" class="popup-input" id="cal-to" value="{{ $to->toDateString() }}">
                                </div>
                            </div>
                            <button type="button" id="cal-apply" class="btn-main-auth" style="width:100%; height:36px; margin-top:14px; font-size:12px;" data-i18n="cal_apply">Terapkan Tanggal</button>
                        </div>
                    </div>

                    <!-- 2. Toggle Bahasa -->
                    <div class="seg-switch" id="lang-switch">
                        <span class="on" data-lang="id">ID</span><span data-lang="en">EN</span>
                    </div>

                    <!-- 3. Toggle Tema -->
                    <div class="seg-switch" id="theme-switch">
                        <span id="theme-light" class="on" title="Mode Terang" data-i18n-title="title_light">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="4"></circle>
                                <line x1="12" y1="2" x2="12" y2="4"></line>
                                <line x1="12" y1="20" x2="12" y2="22"></line>
                                <line x1="4.93" y1="4.93" x2="6.34" y2="6.34"></line>
                                <line x1="17.66" y1="17.66" x2="19.07" y2="19.07"></line>
                                <line x1="2" y1="12" x2="4" y2="12"></line>
                                <line x1="20" y1="12" x2="22" y2="12"></line>
                                <line x1="4.93" y1="19.07" x2="6.34" y2="17.66"></line>
                                <line x1="17.66" y1="6.34" x2="19.07" y2="4.93"></line>
                            </svg>
                        </span>

                        <span id="theme-dark" title="Mode Gelap" data-i18n-title="title_dark">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                            </svg>
                        </span>
                    </div>

                </div>
            </div>

            @if ($noJobs)
                <div class="empty-banner auth-card-box" role="status">
                    <div>
                        <div class="empty-banner-title" data-i18n="empty_banner_title">Dashboard-mu masih kosong</div>
                        <p class="empty-banner-text" data-i18n="empty_banner_text">Simpan lowongan pertamamu, lalu metrik dan grafik akan terisi otomatis.</p>
                    </div>
                    <a href="{{ route('master.index') }}" class="btn-main-auth" data-add-loker data-i18n="empty_banner_cta">Tambah lowongan pertama</a>
                </div>
            @elseif ($state === \App\Enums\DashboardState::EmptyPeriod)
                <div class="empty-banner auth-card-box" role="status">
                    <div>
                        <div class="empty-banner-title" data-i18n="empty_period_title">Tidak ada lamaran pada periode ini</div>
                        <p class="empty-banner-text" data-i18n="empty_period_text">Coba perluas rentang tanggalnya untuk melihat lamaranmu.</p>
                    </div>
                    @if ($from->toDateString() > $range6mFrom)
                        <a href="{{ route('dashboard', ['from' => $range6mFrom, 'to' => $rangeTo]) }}" class="btn-main-auth" data-i18n="empty_period_cta">Lihat 6 bulan terakhir</a>
                    @endif
                </div>
            @endif

            <!-- Metrics Grid Cards (6 Cards) -->
            <div class="metric-grid">
                <div class="auth-card-box metric-card">
                    <div class="mc-icon mc-icon--purple">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 2L11 13"></path>
                            <path d="M22 2l-7 20-4-9-9-4 20-7z"></path>
                        </svg>
                    </div>
                    <div class="mc-body">
                        <div class="mc-label" data-i18n="metric_applied">Total Dilamar</div>
                        @include("components.metric-value", ["value" => $noJobs ? null : $m["applied"] . "/" . $m["total_jobs"]])
                        @unless ($noJobs)
                            @include("components.metric-delta", ["value" => $m["delta"]["applied_pct"], "unit" => "%", "goodWhen" => "up"])
                        @endunless
                    </div>
                    @if ($hasData)
                        <div class="mc-spark" data-tone="purple" data-spark="{{ implode(",", $m["spark"]["applied"]) }}" aria-hidden="true"></div>
                    @endif
                    <button type="button" class="mc-info-btn" aria-label="Info" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </button>
                    <div class="mc-popover" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="metric_applied">Total Dilamar</div>
                        <p class="mc-pop-text" data-i18n="info_applied">Jumlah lowongan yang sudah kamu lamar dari
                            total lowongan yang kamu simpan.</p>
                        <div class="mc-pop-foot">
                            <span class="mc-pop-tag" data-i18n="info_tag">Info metrik</span>
                            <button type="button" class="mc-pop-close" aria-label="Tutup"><svg width="14"
                                    height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button>
                        </div>
                    </div>
                </div>
                <div class="auth-card-box metric-card">
                    <div class="mc-icon mc-icon--purple">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="20" x2="12" y2="10"></line>
                            <line x1="18" y1="20" x2="18" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="16"></line>
                        </svg>
                    </div>
                    <div class="mc-body">
                        <div class="mc-label" data-i18n="metric_response">Response Rate</div>
                        @include("components.metric-value", ["value" => $m["response_rate"], "suffix" => "%"])
                        @if ($hasData)
                            @include("components.metric-delta", ["value" => $m["delta"]["response_rate"], "unit" => "%", "goodWhen" => "up"])
                        @endif
                    </div>
                    @if ($hasData)
                        <div class="mc-spark" data-tone="purple" data-spark="{{ implode(",", $m["spark"]["response_rate"]) }}" aria-hidden="true"></div>
                    @endif
                    <button type="button" class="mc-info-btn" aria-label="Info" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </button>
                    <div class="mc-popover" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="metric_response">Response Rate</div>
                        <p class="mc-pop-text" data-i18n="info_response">Persentase lamaranmu yang sudah dibalas oleh
                            perusahaan.</p>
                        <div class="mc-pop-foot">
                            <span class="mc-pop-tag" data-i18n="info_tag">Info metrik</span>
                            <button type="button" class="mc-pop-close" aria-label="Tutup"><svg width="14"
                                    height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button>
                        </div>
                    </div>
                </div>
                <div class="auth-card-box metric-card">
                    <div class="mc-icon mc-icon--pink">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="6"></circle>
                            <circle cx="12" cy="12" r="2"></circle>
                        </svg>
                    </div>
                    <div class="mc-body">
                        <div class="mc-label" data-i18n="metric_interview">Interview Rate</div>
                        @include("components.metric-value", ["value" => $m["interview_rate"], "suffix" => "%"])
                        @if ($hasData)
                            @include("components.metric-delta", ["value" => $m["delta"]["interview_rate"], "unit" => "%", "goodWhen" => "up"])
                        @endif
                    </div>
                    @if ($hasData)
                        <div class="mc-spark" data-tone="pink" data-spark="{{ implode(",", $m["spark"]["interview_rate"]) }}" aria-hidden="true"></div>
                    @endif
                    <button type="button" class="mc-info-btn" aria-label="Info" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </button>
                    <div class="mc-popover" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="metric_interview">Interview Rate</div>
                        <p class="mc-pop-text" data-i18n="info_interview">Persentase lamaranmu yang berhasil lanjut
                            sampai tahap interview.</p>
                        <div class="mc-pop-foot">
                            <span class="mc-pop-tag" data-i18n="info_tag">Info metrik</span>
                            <button type="button" class="mc-pop-close" aria-label="Tutup"><svg width="14"
                                    height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button>
                        </div>
                    </div>
                </div>
                <div class="auth-card-box metric-card">
                    <div class="mc-icon mc-icon--orange">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="mc-body">
                        <div class="mc-label" data-i18n="metric_days">Hari Temu → Lamar</div>
                        @include("components.metric-value", ["value" => $m["avg_days_to_apply"], "suffix" => " hr"])
                        @if ($hasData)
                            @include("components.metric-delta", ["value" => $m["delta"]["avg_days"], "unit" => " hr", "goodWhen" => "down"])
                        @endif
                    </div>
                    @if ($hasData)
                        <div class="mc-spark" data-tone="orange" data-spark="{{ implode(",", $m["spark"]["avg_days"]) }}" aria-hidden="true"></div>
                    @endif
                    <button type="button" class="mc-info-btn" aria-label="Info" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </button>
                    <div class="mc-popover" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="metric_days">Hari Temu → Lamar</div>
                        <p class="mc-pop-text" data-i18n="info_days">Rata-rata berapa hari kamu butuh dari menemukan
                            lowongan sampai melamar, makin kecil makin baik.</p>
                        <div class="mc-pop-foot">
                            <span class="mc-pop-tag" data-i18n="info_tag">Info metrik</span>
                            <button type="button" class="mc-pop-close" aria-label="Tutup"><svg width="14"
                                    height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button>
                        </div>
                    </div>
                </div>
                <div class="auth-card-box metric-card">
                    <div class="mc-icon mc-icon--red">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <div class="mc-body">
                        <div class="mc-label" data-i18n="metric_ghosted">Tanpa Kabar &gt; 14 hr</div>
                        @include("components.metric-value", ["value" => $noJobs ? null : $m["ghosted"]])
                        <div class="mc-delta"><span class="mc-delta-val mc-tone-bad"><svg width="12"
                                    height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg><span data-i18n="metric_followup">perlu follow-up</span></span></div>
                    </div>
                    <button type="button" class="mc-info-btn" aria-label="Info" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </button>
                    <div class="mc-popover" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="metric_ghosted">Tanpa Kabar &gt; 14 hr</div>
                        <p class="mc-pop-text" data-i18n="info_ghosted">Jumlah lamaran yang lebih dari 14 hari belum
                            ada kabar, jadi mungkin perlu kamu follow-up.</p>
                        <div class="mc-pop-foot">
                            <span class="mc-pop-tag" data-i18n="info_tag">Info metrik</span>
                            <button type="button" class="mc-pop-close" aria-label="Tutup"><svg width="14"
                                    height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button>
                        </div>
                    </div>
                </div>
                <div class="auth-card-box metric-card">
                    <div class="mc-icon mc-icon--orange">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                            <line x1="4" y1="22" x2="4" y2="15"></line>
                        </svg>
                    </div>
                    <div class="mc-body">
                        <div class="mc-label" data-i18n="metric_deadline">Deadline ≤ 7 hr</div>
                        @include("components.metric-value", ["value" => $noJobs ? null : $m["deadline_soon"]])
                        <div class="mc-delta"><span class="mc-delta-val mc-tone-warn"><svg width="12"
                                    height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                                    <line x1="4" y1="22" x2="4" y2="15"></line>
                                </svg><span data-i18n="metric_unapplied">belum dilamar</span></span></div>
                    </div>
                    <button type="button" class="mc-info-btn" aria-label="Info" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </button>
                    <div class="mc-popover" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="metric_deadline">Deadline ≤ 7 hr</div>
                        <p class="mc-pop-text" data-i18n="info_deadline">Jumlah lowongan yang belum kamu lamar padahal
                            deadline-nya tinggal 7 hari atau kurang.</p>
                        <div class="mc-pop-foot">
                            <span class="mc-pop-tag" data-i18n="info_tag">Info metrik</span>
                            <button type="button" class="mc-pop-close" aria-label="Tutup"><svg width="14"
                                    height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div style="display:grid; grid-template-columns:1.4fr 1fr; gap:16px; margin-top:16px;">
                <!-- Lamaran per minggu / bulan (Bar + Line Chart) -->
                <div class="info-card auth-card-box" style="padding:22px;">
                    <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="chart_weekly_title">Tren Lamaran</div>
                        <p class="mc-pop-text" data-i18n="info_weekly_card">Jumlah lamaran yang kamu kirim per minggu
                            atau per bulan (ganti lewat switch di bawah judul). Garis tren menunjukkan seberapa
                            konsisten kamu
                            melamar.</p>
                        <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                    width="14" height="14" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button></div>
                    </div>
                    <div
                        style="display:flex; flex-direction:column; align-items:flex-start; margin-bottom:12px; gap:10px;">
                        <div>
                            <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                                    class="mc-info-btn mc-info-btn--inline" aria-label="Info"
                                    aria-expanded="false"><svg width="16" height="16" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12"></line>
                                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                    </svg></button><span data-i18n="chart_weekly_title">Tren Lamaran</span></h2>
                        </div>

                        @if ($charts['has_data'])
                            <!-- Switch periode -->
                            <div class="seg-switch" id="bc-range">
                                <span class="on" data-range="week" data-i18n="bc_week">Minggu</span><span
                                    data-range="month" data-i18n="bc_month">Bulan</span>
                            </div>
                        @endif
                    </div>

                    @if ($charts['has_data'])
                        <!-- Legend -->
                        <div class="lc-legend">
                            <span class="lc-legend-item"><i class="lc-dot bc-dot-bar"></i><span
                                    data-i18n="bc_applied">Lamaran</span></span>
                            <span class="lc-legend-item"><i class="lc-dot lc-dot-applied"></i><span
                                    data-i18n="bc_trend">Tren</span></span>
                        </div>

                        <!-- Chart (digambar oleh setupApplicationsChart() di app.js) -->
                        <div class="lc-wrap bc-wrap" id="bc-wrap">
                            <svg id="bc-svg" class="lc-svg" role="img"
                                aria-label="Grafik batang lamaran per minggu atau bulan"></svg>
                            <div id="bc-tip" class="lc-tip"></div>
                        </div>
                    @else
                        @include('components.chart-empty')
                    @endif
                </div>


                <!-- Funnel Konversi (Line Chart) -->
                <div class="info-card auth-card-box" style="padding:22px;">
                    <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="chart_funnel_title">Lamaran Dikirim vs Dibalas</div>
                        <p class="mc-pop-text" data-i18n="info_funnel_card">Perbandingan jumlah lamaran yang kamu
                            kirim dengan jumlah yang dapat respon dari perusahaan selama periode yang dipilih. Makin
                            dekat dua garisnya, makin banyak lamaran yang dibalas.</p>
                        <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                    width="14" height="14" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button></div>
                    </div>
                    <div
                        style="display:flex; flex-direction:column; align-items:flex-start; margin-bottom:12px; gap:10px;">
                        <div>
                            <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                                    class="mc-info-btn mc-info-btn--inline" aria-label="Info"
                                    aria-expanded="false"><svg width="16" height="16" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12"></line>
                                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                    </svg></button><span data-i18n="chart_funnel_title">Lamaran Dikirim vs
                                    Dibalas</span>
                            </h2>
                        </div>
                        @if ($charts['has_data'])
                            <div class="seg-switch" id="lc-range">
                                <span data-range="7" data-i18n="lc_range_7">7 Hari</span><span class="on"
                                    data-range="30" data-i18n="lc_range_30">30 Hari</span><span data-range="90"
                                    data-i18n="lc_range_90">3 Bulan</span>
                            </div>
                        @endif
                    </div>

                    @if ($charts['has_data'])
                        <!-- Legend -->
                        <div class="lc-legend">
                            <span class="lc-legend-item"><i class="lc-dot lc-dot-applied"></i><span
                                    data-i18n="lc_applied">Dilamar</span></span>
                            <span class="lc-legend-item"><i class="lc-dot lc-dot-response"></i><span
                                    data-i18n="lc_response">Respon</span></span>
                        </div>

                        <!-- Chart (digambar oleh setupLineChart() di app.js) -->
                        <div class="lc-wrap" id="lc-wrap">
                            <svg id="lc-svg" class="lc-svg" role="img"
                                aria-label="Grafik garis lamaran dan respon"></svg>
                            <div id="lc-tip" class="lc-tip"></div>
                        </div>
                    @else
                        @include('components.chart-empty')
                    @endif
                </div>
            </div>

            <!-- Additional Complete Statistics Grid -->
            <div class="stats-row" style="margin-top:16px;">

                <!-- Response Rate per Sumber (Donut Chart) -->
                <div class="info-card auth-card-box" style="padding:22px;">
                    <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="stat_response_title">Response rate</div>
                        <p class="mc-pop-text" data-i18n="info_response_card">Persentase lamaranmu yang dibalas
                            perusahaan, dipecah per kelompok pilihanmu (sumber, industri, lokasi, dll).</p>
                        <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                    width="14" height="14" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button></div>
                    </div>
                    <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                            class="mc-info-btn mc-info-btn--inline" aria-label="Info" aria-expanded="false"><svg
                                width="16" height="16" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg></button><span data-i18n="stat_response_title">Response rate</span></h2>

                    <!-- Pilihan dimensi donut (diisi oleh setupSourceDonut() di app.js) -->
                    <div class="sm-controls dc-controls">
                        <label class="sm-field">
                            <span class="card-label" data-i18n="dc_group_by">Kelompokkan per</span>
                            <select id="dc-dim" class="sm-select"></select>
                        </label>
                    </div>

                    <!-- Donut (digambar oleh setupSourceDonut() di app.js) -->
                    <div class="dc-layout">
                        <div class="dc-donut" id="dc-donut">
                            <svg id="dc-svg" viewBox="0 0 160 160" role="img"
                                aria-label="Grafik donat respon"></svg>
                            <div class="dc-center">
                                <span class="dc-num" id="dc-num"></span>
                                <span class="dc-label" id="dc-label"></span>
                                <span class="dc-sub" id="dc-sub"></span>
                            </div>
                        </div>
                        <div class="dc-legend" id="dc-legend"></div>
                    </div>
                </div>

                <!-- Kolom tengah: Distribusi (atas) + Prioritas vs hasil (bawah) -->
                <div class="stats-col">
                    <!-- Distribusi hari temu → lamar -->
                    <div class="info-card auth-card-box" style="padding:22px;">
                        <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                            <div class="mc-pop-title" data-i18n="stat_dist_title">Jeda Lamaran</div>
                            <p class="mc-pop-text" data-i18n="info_dist_card">Sebaran berapa hari kamu butuh dari
                                menemukan lowongan sampai melamar.</p>
                            <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                    metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                        width="14" height="14" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg></button></div>
                        </div>
                        <div
                            style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
                            <div>
                                <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                                        class="mc-info-btn mc-info-btn--inline" aria-label="Info"
                                        aria-expanded="false"><svg width="16" height="16" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="8" x2="12" y2="12">
                                            </line>
                                            <line x1="12" y1="16" x2="12.01" y2="16">
                                            </line>
                                        </svg></button><span data-i18n="stat_dist_title">Jeda Lamaran</span></h2>
                            </div>
                        </div>
                        <div class="dist-chart" role="img" aria-label="Distribusi hari temu ke lamar">
                            <div class="dist-col">
                                <div class="dist-plot">
                                    <div class="dist-bar" style="--h:33.33"><span class="dist-val">4</span></div>
                                </div>
                                <span class="dist-label">0-1 hr</span>
                            </div>
                            <div class="dist-col">
                                <div class="dist-plot">
                                    <div class="dist-bar" style="--h:75.00"><span class="dist-val">9</span></div>
                                </div>
                                <span class="dist-label">2-3 hr</span>
                            </div>
                            <div class="dist-col">
                                <div class="dist-plot">
                                    <div class="dist-bar" style="--h:100.00"><span class="dist-val">12</span></div>
                                </div>
                                <span class="dist-label">4-6 hr</span>
                            </div>
                            <div class="dist-col">
                                <div class="dist-plot">
                                    <div class="dist-bar" style="--h:50.00"><span class="dist-val">6</span></div>
                                </div>
                                <span class="dist-label">7-10 hr</span>
                            </div>
                            <div class="dist-col">
                                <div class="dist-plot">
                                    <div class="dist-bar" style="--h:25.00"><span class="dist-val">3</span></div>
                                </div>
                                <span class="dist-label">&gt;10 hr</span>
                            </div>
                        </div>
                    </div>

                    <!-- Prioritas vs hasil -->
                    <div class="info-card auth-card-box pv-card" style="padding:22px;">
                        <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                            <div class="mc-pop-title" data-i18n="stat_prio_title">Prioritas vs hasil</div>
                            <p class="mc-pop-text" data-i18n="info_prio_card">Perbandingan prioritas tiap lowongan
                                dengan hasil akhirnya.</p>
                            <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                    metrik</span><button type="button" class="mc-pop-close"
                                    aria-label="Tutup"><svg width="14" height="14" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2.4"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18">
                                        </line>
                                        <line x1="6" y1="6" x2="18" y2="18">
                                        </line>
                                    </svg></button></div>
                        </div>
                        <div
                            style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
                            <div>
                                <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button
                                        type="button" class="mc-info-btn mc-info-btn--inline" aria-label="Info"
                                        aria-expanded="false"><svg width="16" height="16"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="8" x2="12" y2="12">
                                            </line>
                                            <line x1="12" y1="16" x2="12.01" y2="16">
                                            </line>
                                        </svg></button><span data-i18n="stat_prio_title">Prioritas vs hasil</span>
                                </h2>
                            </div>
                        </div>

                        <!-- Baris bar: tinggi bar mengikuti sisa ruang kartu (diatur di app.css .pv-*) -->
                        <div class="pv-list">
                            <div class="pv-row">
                                <div class="pv-head"><b data-i18n="prio_high">Prioritas Tinggi</b><span
                                        class="card-subtext">n=11</span></div>
                                <div class="pv-bar">
                                    <span class="pv-seg pv-seg--resp" style="width:55%;">55%</span>
                                    <span class="pv-seg pv-seg--ghost" style="width:25%;">25%</span>
                                    <span class="pv-seg pv-seg--rej" style="width:20%;">20%</span>
                                </div>
                            </div>

                            <div class="pv-row">
                                <div class="pv-head"><b data-i18n="prio_med">Prioritas Sedang</b><span
                                        class="card-subtext">n=14</span></div>
                                <div class="pv-bar">
                                    <span class="pv-seg pv-seg--resp" style="width:38%;">38%</span>
                                    <span class="pv-seg pv-seg--ghost" style="width:40%;">40%</span>
                                    <span class="pv-seg pv-seg--rej" style="width:22%;">22%</span>
                                </div>
                            </div>

                            <div class="pv-row">
                                <div class="pv-head"><b data-i18n="prio_low">Prioritas Rendah</b><span
                                        class="card-subtext">n=6</span></div>
                                <div class="pv-bar">
                                    <span class="pv-seg pv-seg--resp" style="width:20%;">20%</span>
                                    <span class="pv-seg pv-seg--ghost" style="width:30%;">30%</span>
                                    <span class="pv-seg pv-seg--rej" style="width:50%;">50%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Legend selalu nempel di dasar kartu -->
                        <div class="pv-legend">
                            <span class="pv-chip pv-chip--resp" data-i18n="leg_resp">Dapat respon</span>
                            <span class="pv-chip pv-chip--ghost" data-i18n="leg_ghost">Tanpa kabar</span>
                            <span class="pv-chip pv-chip--rej" data-i18n="leg_rej">Ditolak</span>
                        </div>
                    </div>
                </div>

                <!-- Segmentasi lamaran: pivot baris x kolom (digambar oleh setupSegmentMatrix() di app.js) -->
                <div class="info-card auth-card-box" style="padding:22px;">
                    <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="stat_segment_title">Segmentasi lamaran</div>
                        <p class="mc-pop-text" data-i18n="info_segment_card">Tabel silang response rate antar dua
                            kategori lamaran.</p>
                        <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                    width="14" height="14" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button></div>
                    </div>
                    <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                            class="mc-info-btn mc-info-btn--inline" aria-label="Info" aria-expanded="false"><svg
                                width="16" height="16" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg></button><span data-i18n="stat_segment_title">Segmentasi lamaran</span></h2>

                    <div class="sm-controls" style="margin-top:12px;">
                        <label class="sm-field">
                            <span class="card-label" data-i18n="sm_rows">Baris</span>
                            <select id="sm-row" class="sm-select"></select>
                        </label>
                        <button type="button" id="sm-swap" class="sm-swap">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 7h11l-3-3M17 17H6l3 3" />
                            </svg>
                        </button>
                        <label class="sm-field">
                            <span class="card-label" data-i18n="sm_cols">Kolom</span>
                            <select id="sm-col" class="sm-select"></select>
                        </label>
                    </div>

                    <div class="sm-grid" id="sm-grid" role="img" aria-label="Matriks segmentasi lamaran">
                    </div>
                    <div class="sm-note" id="sm-note" hidden></div>
                    <div class="sm-insight" id="sm-insight" aria-live="polite"></div>
                </div>

            </div>

            <!-- Statistik Tambahan -->
            <div class="stats-pair" style="margin-top:16px;">

                <!-- Top Locations (digambar oleh setupTopLocations() di app.js) -->
                <div class="info-card auth-card-box tl-card" style="padding:22px;">
                    <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="stat_loc_title">Top Location</div>
                        <p class="mc-pop-text" data-i18n="info_loc_card">Lokasi lowongan yang paling sering kamu
                            lamar.</p>
                        <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                    width="14" height="14" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button></div>
                    </div>
                    <div class="tl-head"
                        style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
                        <div>
                            <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                                    class="mc-info-btn mc-info-btn--inline" aria-label="Info"
                                    aria-expanded="false"><svg width="16" height="16" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12">
                                        </line>
                                        <line x1="12" y1="16" x2="12.01" y2="16">
                                        </line>
                                    </svg></button><span data-i18n="stat_loc_title">Top Location</span></h2>
                        </div>
                    </div>
                    <div class="tl-map" id="tl-map">
                        <svg id="tl-svg" viewBox="0 0 480 182" role="img"
                            aria-label="Peta lokasi lamaran"></svg>
                    </div>
                    <ul class="tl-list" id="tl-list"></ul>
                </div>

                <!-- Listing: heatmap lowongan per hari x jam (digambar oleh setupListingHeatmap() di app.js) -->
                <div class="info-card auth-card-box lh-card" style="padding:22px;">
                    <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                        <div class="mc-pop-title" data-i18n="stat_list_title">Listing</div>
                        <p class="mc-pop-text" data-i18n="info_list_card">Kapan lowongan ditambahkan. Makin pekat
                            warnanya, makin banyak lowongan di jam itu. Arahkan kursor ke kotak untuk melihat jumlahnya.
                        </p>
                        <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                                metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                    width="14" height="14" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg></button></div>
                    </div>
                    <div
                        style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:6px;">
                        <div>
                            <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                                    class="mc-info-btn mc-info-btn--inline" aria-label="Info"
                                    aria-expanded="false"><svg width="16" height="16" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12">
                                        </line>
                                        <line x1="12" y1="16" x2="12.01" y2="16">
                                        </line>
                                    </svg></button><span data-i18n="stat_list_title">Listing</span></h2>
                        </div>
                    </div>
                    <div class="lh-meta card-subtext" id="lh-meta"></div>

                    <div class="lh-toolbar">
                        <div class="lh-seg" role="tablist" id="lh-seg">
                            <button type="button" role="tab" class="lh-tab is-on" data-mode="week"
                                data-i18n="list_week">Minggu</button>
                            <button type="button" role="tab" class="lh-tab" data-mode="month"
                                data-i18n="list_month">Bulan</button>
                            <button type="button" role="tab" class="lh-tab" data-mode="year"
                                data-i18n="list_year">Tahun</button>
                        </div>
                        <div class="lh-nav">
                            <button type="button" class="lh-arrow" id="lh-prev"
                                aria-label="Sebelumnya">&#8249;</button>
                            <span class="lh-range" id="lh-range"></span>
                            <button type="button" class="lh-arrow" id="lh-next"
                                aria-label="Berikutnya">&#8250;</button>
                        </div>
                    </div>

                    <div class="lh-plot" id="lh-plot"></div>

                    <div class="lh-legend">
                        <span data-i18n="list_less">Sedikit</span>
                        <i class="lh-scale"></i>
                        <span data-i18n="list_more">Banyak</span>
                    </div>
                </div>

            </div>

            <!-- Table Section: Deadline Terdekat -->
            <div class="info-card auth-card-box" style="margin-top:16px; padding:22px;">
                <div class="mc-popover mc-popover--left" role="dialog" aria-label="Info">
                    <div class="mc-pop-title" data-i18n="table_title">Deadline terdekat</div>
                    <p class="mc-pop-text" data-i18n="info_table_card">Lowongan yang belum kamu lamar, diurutkan
                        dari deadline terdekat.</p>
                    <div class="mc-pop-foot"><span class="mc-pop-tag" data-i18n="info_tag">Info
                            metrik</span><button type="button" class="mc-pop-close" aria-label="Tutup"><svg
                                width="14" height="14" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg></button></div>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:12px; align-items:center;">
                    <div>
                        <h2 class="ic-title" style="font-size:17px; font-weight:800;"><button type="button"
                                class="mc-info-btn mc-info-btn--inline" aria-label="Info"
                                aria-expanded="false"><svg width="16" height="16" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg></button><span data-i18n="table_title">Deadline terdekat</span></h2>
                    </div>
                    <button class="btn-outline-auth" style="height:36px; padding:0 16px;"
                        data-i18n="table_btn_all">Lihat semua</button>
                </div>
                <table class="dashboard-table">
                    <tr>
                        <th data-i18n="th_company">Perusahaan</th>
                        <th data-i18n="th_position">Posisi</th>
                        <th data-i18n="th_priority">Prioritas</th>
                        <th data-i18n="th_deadline">Deadline</th>
                        <th data-i18n="th_sent">Dikirim ke</th>
                        <th></th>
                    </tr>
                    <tr>
                        <td><b>PT Maju Digital</b></td>
                        <td data-i18n="job_1_pos">UI Designer</td>
                        <td><span class="status-badge badge-high" data-i18n="pri_high">Tinggi</span></td>
                        <td>10 Nov</td>
                        <td data-i18n="portal_career">Portal karir</td>
                        <td><button class="btn-outline-auth" style="height:30px; font-size:12px; padding:0 12px;"
                                data-i18n="btn_apply">Lamar</button></td>
                    </tr>
                    <tr>
                        <td><b>Studio Kopi</b></td>
                        <td data-i18n="job_2_pos">Content Writer</td>
                        <td><span class="status-badge badge-med" data-i18n="pri_med">Sedang</span></td>
                        <td>11 Nov</td>
                        <td>Email HR</td>
                        <td><button class="btn-outline-auth" style="height:30px; font-size:12px; padding:0 12px;"
                                data-i18n="btn_apply">Lamar</button></td>
                    </tr>
                    <tr>
                        <td><b>Kreasi Co</b></td>
                        <td data-i18n="job_3_pos">Product Intern</td>
                        <td><span class="status-badge badge-high" data-i18n="pri_high">Tinggi</span></td>
                        <td>12 Nov</td>
                        <td>LinkedIn</td>
                        <td><button class="btn-outline-auth" style="height:30px; font-size:12px; padding:0 12px;"
                                data-i18n="btn_apply">Lamar</button></td>
                    </tr>
                </table>
            </div>

            @if ($charts['has_data'])
                {{-- Data kedua grafik tren dihitung server; JS hanya menggambar. --}}
                <script>
                    window.sakaApplicationsChartData = @json($charts['applications']);
                    window.sakaLineChartData = @json($charts['funnel']);
                </script>
            @endif

        </main>
    </div>

</body>

</html>
