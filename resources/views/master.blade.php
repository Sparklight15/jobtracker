<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - SAKA (Saya Akan Kerja)</title>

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

    <div class="dashboard-wrapper" style="display:flex; min-height:100vh;">

        <!-- PANGGIL KOMPONEN SIDEBAR -->
        @include('components.sidebar')

        <!-- MAIN CONTENT AREA -->
        <main style="flex:1; padding:32px 40px; min-width:0;">

            <!-- Header Top Bar -->
            <div
                style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:12px; flex-wrap:wrap; gap:16px;">
                <div>
                    <div class="card-label" data-i18n="master_label">Data Master</div>
                    <h1 style="font-size:36px; margin-top:4px; margin-bottom:0; font-weight:800; line-height:1.1;">
                        <span data-i18n="master_title_1">semua lowongan,</span>
                        <em style="font-family:'Instrument Serif',serif; font-style:italic; font-weight:400; color:var(--pink-accent);"
                            data-i18n="master_title_2">tercatat di sini.</em>
                    </h1>
                </div>
            </div>

            <!-- Toolbar Tab Switch & Search / Filter -->
            <div class="mt-toolbar">

                <!-- Tab Switch: Data, Opsi & Kanban -->
                <div class="seg-switch mt-tabs" id="master-tab-switch">
                    <span class="on" data-tab="data" data-i18n="mt_tab_data">Data</span>
                    <span data-tab="opsi" data-i18n="mt_tab_opsi">Opsi</span>
                    <span data-tab="kanban">Kanban</span>
                </div>

                <div class="mt-tools">
                    <!-- Search + Filter: Data & Opsi -->
                    <div class="mt-find" data-show-in="data opsi">
                        <input class="input-field mt-search" placeholder="Cari perusahaan atau posisi atau lokasi..."
                            data-i18n-placeholder="kb_search_ph" aria-label="Cari" data-i18n-aria="mt_aria_search">

                        <!-- Tombol Filter dengan Pop-up Card -->
                        <div class="mt-filter-wrap" data-show-in="data">
                            <button id="master-filter-btn" type="button" class="btn-outline-auth mt-filter-btn">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M3 5h18l-7 8v6l-4 2v-8z"></path>
                                </svg>
                                <span data-i18n="kb_filter">Filter</span>
                                <span class="kb-filter-count" id="master-filter-count" hidden>0</span>
                            </button>

                            <!-- Pop-up Card Filter Master Data -->
                            <div id="master-filter-popup" class="filter-popup-card mt-filter-pop" style="display:none;">
                                <div class="mt-fhead">
                                    <b style="font-size:14px;" data-i18n="mt_filter_title">Filter Data Master</b>
                                    <button type="button" class="popup-close-btn" id="master-filter-close">✕</button>
                                </div>

                                <div class="mt-fbody">
                                    <div class="mt-fgroup" data-fkey="industri" data-fcol="Industri" data-fopsi="1">
                                        <div class="mt-flabel" data-i18n="sm_dim_industry">Industri</div>
                                        <div class="kb-chips"></div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="lokasi" data-fcol="Lokasi">
                                        <div class="mt-flabel" data-i18n="kb_filter_loc">Lokasi</div>
                                        <div class="kb-chips"></div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="work" data-fcol="Sistem Kerja" data-fopsi="2">
                                        <div class="mt-flabel" data-i18n="sm_dim_work_system">Sistem Kerja</div>
                                        <div class="kb-chips"></div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="contract" data-fcol="Tipe Kontrak" data-fopsi="3">
                                        <div class="mt-flabel" data-i18n="sm_dim_contract">Tipe Kontrak</div>
                                        <div class="kb-chips"></div>
                                    </div>
                                    <div class="mt-fgroup">
                                        <div class="mt-flabel" data-i18n="mt_f_salary">Range Gaji (Rp)</div>
                                        <div class="mt-frange">
                                            <input type="number" id="f-smin" class="popup-input" min="0"
                                                step="100000" inputmode="numeric" placeholder="Min"
                                                data-i18n-placeholder="mt_min" aria-label="Min">
                                            <span class="mt-fdash">–</span>
                                            <input type="number" id="f-smax" class="popup-input" min="0"
                                                step="100000" inputmode="numeric" placeholder="Maks"
                                                data-i18n-placeholder="mt_max" aria-label="Maks">
                                        </div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="source" data-fcol="Sumber Lowongan"
                                        data-fopsi="4">
                                        <div class="mt-flabel" data-i18n="kb_filter_src">Sumber</div>
                                        <div class="kb-chips"></div>
                                    </div>
                                    <div class="mt-fgroup">
                                        <div class="mt-flabel" data-i18n="mt_f_deadline">Range Tanggal Deadline</div>
                                        <div class="mt-frange">
                                            <input type="date" id="f-dmin" class="popup-input"
                                                placeholder="Dari" data-i18n-placeholder="mt_from" aria-label="Dari">
                                            <span class="mt-fdash">–</span>
                                            <input type="date" id="f-dmax" class="popup-input"
                                                placeholder="Sampai" data-i18n-placeholder="mt_to"
                                                aria-label="Sampai">
                                        </div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="status" data-fcol="Status" data-fopsi="6">
                                        <div class="mt-flabel" data-i18n="mt_f_status">Status</div>
                                        <div class="kb-chips"></div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="priority" data-fcol="Prioritas"
                                        data-fopsi="7">
                                        <div class="mt-flabel" data-i18n="sm_dim_priority">Prioritas</div>
                                        <div class="kb-chips"></div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="cv" data-fcol="Perlu CV" data-fbool="1">
                                        <div class="mt-flabel">CV</div>
                                        <div class="kb-chips">
                                            <span class="popup-chip on" data-value=""
                                                data-i18n="kb_filter_all">Semua</span>
                                            <span class="popup-chip" data-value="1" data-i18n="mt_need">Perlu</span>
                                            <span class="popup-chip" data-value="0" data-i18n="mt_noneed">Tidak
                                                perlu</span>
                                        </div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="porto" data-fcol="Perlu Portofolio"
                                        data-fbool="1">
                                        <div class="mt-flabel" data-i18n="mt_f_porto">Portofolio</div>
                                        <div class="kb-chips">
                                            <span class="popup-chip on" data-value=""
                                                data-i18n="kb_filter_all">Semua</span>
                                            <span class="popup-chip" data-value="1" data-i18n="mt_need">Perlu</span>
                                            <span class="popup-chip" data-value="0" data-i18n="mt_noneed">Tidak
                                                perlu</span>
                                        </div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="cover" data-fcol="Perlu Surat Lamaran"
                                        data-fbool="1">
                                        <div class="mt-flabel" data-i18n="mt_f_cover">Surat Lamaran</div>
                                        <div class="kb-chips">
                                            <span class="popup-chip on" data-value=""
                                                data-i18n="kb_filter_all">Semua</span>
                                            <span class="popup-chip" data-value="1" data-i18n="mt_need">Perlu</span>
                                            <span class="popup-chip" data-value="0" data-i18n="mt_noneed">Tidak
                                                perlu</span>
                                        </div>
                                    </div>
                                    <div class="mt-fgroup" data-fkey="cert" data-fcol="Perlu Sertifikat"
                                        data-fbool="1">
                                        <div class="mt-flabel" data-i18n="mt_f_cert">Sertifikat</div>
                                        <div class="kb-chips">
                                            <span class="popup-chip on" data-value=""
                                                data-i18n="kb_filter_all">Semua</span>
                                            <span class="popup-chip" data-value="1" data-i18n="mt_need">Perlu</span>
                                            <span class="popup-chip" data-value="0" data-i18n="mt_noneed">Tidak
                                                perlu</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-ffoot">
                                    <button type="button" class="btn-outline-auth"
                                        style="flex:1; height:36px; font-size:12px;" id="master-filter-reset"
                                        data-i18n="mt_reset">Reset</button>
                                    <button type="button" class="btn-main-auth"
                                        style="flex:1; height:36px; font-size:12px;" id="master-filter-apply"
                                        data-i18n="mt_apply">Terapkan</button>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Search + Filter: Kanban -->
                    <div class="mt-find" data-show-in="kanban" style="display:none;">
                        <label class="kb-search kb-in-master">
                            <svg class="kb-search-ico" width="16" height="16" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="search" id="kanban-search" class="input-field" autocomplete="off"
                                placeholder="Cari perusahaan atau posisi atau lokasi..."
                                data-i18n-placeholder="kb_search_ph" aria-label="Cari lowongan">
                        </label>

                        <div class="kb-filter-wrap kb-in-master" data-show-in="none" style="display:none;">
                            <button type="button" id="filter-btn" class="icon-filter-btn kb-btn">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                </svg>
                                <span data-i18n="kb_filter">Filter</span>
                                <span class="kb-filter-count" hidden>0</span>
                            </button>

                            <div id="filter-popup" class="filter-popup-card kb-filter-pop" style="display:none;">
                                <div
                                    style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                    <b style="font-size:14px;" data-i18n="kb_filter_title">Filter lowongan</b>
                                    <button type="button" class="popup-close-btn" id="filter-close">✕</button>
                                </div>

                                <div class="kb-fgroup" data-group="loc">
                                    <div class="card-label" data-i18n="kb_filter_loc">Lokasi</div>
                                    <div class="kb-chips">
                                        <span class="popup-chip on" data-token=""
                                            data-i18n="kb_filter_all">Semua</span>
                                        <span class="popup-chip" data-token="loc_bandung"
                                            data-i18n="loc_bandung">Bandung</span>
                                        <span class="popup-chip" data-token="loc_jakarta"
                                            data-i18n="loc_jakarta">Jakarta</span>
                                        <span class="popup-chip" data-token="loc_remote"
                                            data-i18n="loc_remote">Remote</span>
                                    </div>
                                </div>

                                <div class="kb-fgroup" data-group="src">
                                    <div class="card-label" data-i18n="kb_filter_src">Sumber</div>
                                    <div class="kb-chips">
                                        <span class="popup-chip on" data-token=""
                                            data-i18n="kb_filter_all">Semua</span>
                                        <span class="popup-chip" data-token="LinkedIn">LinkedIn</span>
                                        <span class="popup-chip" data-token="Instagram">Instagram</span>
                                        <span class="popup-chip" data-token="WA grup">WA grup</span>
                                        <span class="popup-chip" data-token="portal_career"
                                            data-i18n="portal_career">Situs karier</span>
                                    </div>
                                </div>

                                <button type="button" id="kb-filter-reset" class="kb-filter-reset"
                                    data-i18n="kb_filter_reset">Reset filter</button>
                            </div>
                        </div>

                    </div>

                    <!-- Aksi: upload gambar loker (tambah manual = isi baris paling bawah tabel) -->
                    <div class="mt-actions">
                        <button id="open-modal-upload" type="button"
                            class="btn-outline-auth kb-btn kb-btn--sm kb-btn--upload" title="Upload Gambar Loker"
                            aria-label="Upload Gambar Loker" data-i18n-title="btn_upload_img"
                            data-i18n-aria="btn_upload_img">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2">
                                </rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                            <span data-i18n="btn_upload_img">Upload Gambar Loker</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- TAB 1: VIEW DATA TABLE -->
            <div id="tab-content-data" class="tab-pane">
                <div class="xs mt-wrap">
                    <table class="mt-table" id="mt-data-table">
                        <thead>
                            <tr>
                                <th class="mt-sl mt-no" data-head="No">No</th>
                                <th data-head="Tanggal Ditemukan" data-i18n="mt_th_found">Tanggal Ditemukan</th>
                                <th data-head="Judul Lowongan" data-i18n="mt_th_title">Judul Lowongan</th>
                                <th data-head="Nama Perusahaan" data-i18n="mt_th_company">Nama Perusahaan</th>
                                <th data-head="Industri" data-i18n="sm_dim_industry">Industri</th>
                                <th data-head="Lokasi" data-i18n="kb_filter_loc">Lokasi</th>
                                <th data-head="Sistem Kerja" data-i18n="sm_dim_work_system">Sistem Kerja</th>
                                <th data-head="Tipe Kontrak" data-i18n="sm_dim_contract">Tipe Kontrak</th>
                                <th data-head="Gaji Minimum" data-i18n="lbl_min_salary">Gaji Minimum</th>
                                <th data-head="Gaji Maksimum" data-i18n="lbl_max_salary">Gaji Maksimum</th>
                                <th data-head="Sumber Lowongan" data-i18n="lbl_source">Sumber Lowongan</th>
                                <th data-head="Link Loker" data-i18n="mt_th_link">Link Loker</th>
                                <th data-head="Deadline" data-i18n="th_deadline">Deadline</th>
                                <th data-head="Tanggal Melamar" data-i18n="lbl_date_applied">Tanggal Melamar</th>
                                <th data-head="Lamaran Dikirim Ke" data-i18n="mt_th_sentto">Lamaran Dikirim Ke</th>
                                <th data-head="Status" data-i18n="mt_f_status">Status</th>
                                <th data-head="Prioritas" data-i18n="sm_dim_priority">Prioritas</th>
                                <th data-head="Perlu CV" data-i18n="chk_cv">Perlu CV</th>
                                <th data-head="Perlu Portofolio" data-i18n="chk_portfolio">Perlu Portofolio</th>
                                <th data-head="Perlu Surat Lamaran" data-i18n="chk_cover">Perlu Surat Lamaran</th>
                                <th data-head="Perlu Sertifikat" data-i18n="chk_cert">Perlu Sertifikat</th>
                                <th data-head="Nama Recruiter" data-i18n="lbl_recruiter">Nama Recruiter</th>
                                <th data-head="Kontak Recruiter" data-i18n="lbl_contact">Kontak Recruiter</th>
                                <th data-head="Catatan" data-i18n="mt_th_notes">Catatan</th>
                                <th data-head="Gambar" data-i18n="mt_th_image">Gambar</th>
                                <th class="mt-sr" data-head="Hapus" data-i18n="mt_th_delete">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="mt-data-body">
                            <tr>
                                <td class="mt-sl mt-no">
                                    1</td>
                                <td>01 Okt 2026</td>
                                <td><b>Marketing Intern</b></td>
                                <td>PT Besok Sukses Money Maker</td>
                                <td>Retail & E-commerce</td>
                                <td>Bandung</td>
                                <td>WFO/On-Site</td>
                                <td>Magang</td>
                                <td class="num">Rp 4.000.000</td>
                                <td class="num">Rp 7.500.000</td>
                                <td>LinkedIn</td>
                                <td class="mt-link">linkedin.com/jobs/1000</td>
                                <td>10 Nov 2026</td>
                                <td>-</td>
                                <td>Email HR</td>
                                <td><span class="status-badge"
                                        style="background:var(--pill-bg); color:var(--text-muted);">○ Belum
                                        Dilamar</span></td>
                                <td><span class="status-badge badge-high">Tinggi</span></td>
                                <td class="c"><input type="checkbox" checked class="mt-check"
                                        aria-label="centang" data-i18n-aria="mt_aria_check"></td>
                                <td class="c"><input type="checkbox" class="mt-check" aria-label="centang"
                                        data-i18n-aria="mt_aria_check">
                                </td>
                                <td class="c"><input type="checkbox" checked class="mt-check"
                                        aria-label="centang" data-i18n-aria="mt_aria_check"></td>
                                <td class="c"><input type="checkbox" checked class="mt-check"
                                        aria-label="centang" data-i18n-aria="mt_aria_check"></td>
                                <td>Rina Hartono</td>
                                <td>rina@pt.id</td>
                                <td class="mt-note">Syarat tambahan:
                                    maks. usia 27, S1 semua jurusan</td>
                                <td><span class="mt-thumb">▦</span>
                                </td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    2</td>
                                <td>02 Okt 2026</td>
                                <td><b>Staff Admin</b></td>
                                <td>CV Pasti Diterima Abadi</td>
                                <td>Konsultan</td>
                                <td>Jakarta</td>
                                <td>Hybrid</td>
                                <td>Full-time</td>
                                <td class="num">Rp 6.000.000</td>
                                <td class="num">Rp 9.500.000</td>
                                <td>JobStreet</td>
                                <td class="mt-link">jobstreet.com/jobs/1001</td>
                                <td>11 Nov 2026</td>
                                <td>-</td>
                                <td>Portal karir</td>
                                <td><span class="status-badge badge-dilamar">➤ Dilamar</span></td>
                                <td><span class="status-badge badge-med">Sedang</span></td>
                                <td class="c"><input type="checkbox" checked class="mt-check"
                                        aria-label="centang" data-i18n-aria="mt_aria_check"></td>
                                <td class="c"><input type="checkbox" checked class="mt-check"
                                        aria-label="centang" data-i18n-aria="mt_aria_check"></td>
                                <td class="c"><input type="checkbox" class="mt-check" aria-label="centang"
                                        data-i18n-aria="mt_aria_check">
                                </td>
                                <td class="c"><input type="checkbox" class="mt-check" aria-label="centang"
                                        data-i18n-aria="mt_aria_check">
                                </td>
                                <td>Rina Hartono</td>
                                <td>rina@cv.id</td>
                                <td class="mt-note">Syarat tambahan:
                                    maks. usia 27, S1 semua jurusan</td>
                                <td><span class="mt-thumb">▦</span>
                                </td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer: jumlah baris & pagination -->
                <div class="mt-foot">
                    <div class="mt-size">
                        <span data-i18n="mt_show">Tampilkan</span>
                        <div class="seg-switch" id="mt-size-switch" role="group" aria-label="Jumlah baris"
                            data-i18n-aria="mt_aria_rows">
                            <span class="on" data-size="10">10</span>
                            <span data-size="100">100</span>
                            <span data-size="all" data-i18n="kb_filter_all">Semua</span>
                        </div>
                    </div>
                    <div class="mt-pager-wrap">
                        <span class="card-subtext" id="mt-info"></span>
                        <div class="mt-pager" id="mt-pager"></div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: VIEW OPSI TABLE -->
            <div id="tab-content-opsi" class="tab-pane" style="display:none;">
                <div class="xs mt-wrap">
                    <table class="mt-table" id="mt-opsi-table">
                        <thead>
                            <tr>
                                <th class="mt-sl mt-no">
                                    No</th>
                                <th data-i18n="sm_dim_industry">Industri</th>
                                <th data-i18n="sm_dim_work_system">Sistem Kerja</th>
                                <th data-i18n="sm_dim_contract">Tipe Kontrak</th>
                                <th data-i18n="lbl_source">Sumber Lowongan</th>
                                <th data-i18n="mt_th_sentto">Lamaran Dikirim Ke</th>
                                <th data-i18n="lbl_status">Status Lamaran</th>
                                <th data-i18n="lbl_prio">Skala Prioritas</th>
                                <th class="mt-sr" data-i18n="mt_th_action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="mt-opsi-body">
                            <tr>
                                <td class="mt-sl mt-no">
                                    1</td>
                                <td contenteditable="true">Retail & E-commerce</td>
                                <td contenteditable="true">WFO/On-Site</td>
                                <td contenteditable="true">Magang</td>
                                <td contenteditable="true">LinkedIn</td>
                                <td contenteditable="true">Email HR</td>
                                <td contenteditable="true">○ Belum Dilamar</td>
                                <td contenteditable="true">Tinggi</td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    2</td>
                                <td contenteditable="true">Konsultan</td>
                                <td contenteditable="true">Hybrid</td>
                                <td contenteditable="true">Full-time</td>
                                <td contenteditable="true">JobStreet</td>
                                <td contenteditable="true">Portal Karir</td>
                                <td contenteditable="true">➤ Dilamar</td>
                                <td contenteditable="true">Sedang</td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    3</td>
                                <td contenteditable="true">Teknologi</td>
                                <td contenteditable="true">WFH/Remote</td>
                                <td contenteditable="true">Kontrak</td>
                                <td contenteditable="true">Glints</td>
                                <td contenteditable="true">WhatsApp</td>
                                <td contenteditable="true">Screening</td>
                                <td contenteditable="true">Rendah</td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    4</td>
                                <td contenteditable="true">Perbankan & Keuangan</td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true">Freelance</td>
                                <td contenteditable="true">Kalibrr</td>
                                <td contenteditable="true">Website Perusahaan</td>
                                <td contenteditable="true">Interview</td>
                                <td contenteditable="true"></td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    5</td>
                                <td contenteditable="true">Pendidikan</td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true">Part-time</td>
                                <td contenteditable="true">Instagram</td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true">Offering</td>
                                <td contenteditable="true"></td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    6</td>
                                <td contenteditable="true">Kesehatan</td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true">WA Grup</td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true">Diterima</td>
                                <td contenteditable="true"></td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    7</td>
                                <td contenteditable="true">Manufaktur</td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true">Tidak Jadi</td>
                                <td contenteditable="true"></td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="mt-sl mt-no">
                                    8</td>
                                <td contenteditable="true">Media & Kreatif</td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true"></td>
                                <td contenteditable="true">Ditolak</td>
                                <td contenteditable="true"></td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-del" aria-label="Hapus baris"
                                        data-i18n-aria="mt_aria_delrow">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                            stroke="var(--error-color)" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr id="mt-opsi-addrow" class="mt-addrow" tabindex="0" role="button"
                                aria-label="Tambah opsi baru" data-i18n-aria="mt_aria_addopt">
                                <td class="mt-sl mt-no mt-add">
                                    +</td>
                                <td colspan="7" class="mt-add-hint">Klik untuk menambah opsi baru...</td>
                                <td class="mt-sr">
                                    <button type="button" class="mt-addbtn" tabindex="-1"
                                        aria-hidden="true">+</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: VIEW KANBAN -->
            <div id="tab-content-kanban" class="tab-pane" style="display:none;">
                <!-- Kanban Columns Container -->
                <div class="kb-board">

                    <!-- Col 1: Belum Dilamar -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_unapplied">BELUM DILAMAR</span>
                            <span class="kanban-count-badge">3</span>
                        </div>
                        <div class="kanban-card">
                            <b style="font-size:15px; color:var(--text-main);">PT Maju Digital</b>
                            <div class="card-subtext" style="margin:2px 0 10px 0;" data-i18n="pos_ui">UI Designer
                            </div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="kanban-pill" data-i18n="loc_bandung">Bandung</span> <span
                                    class="kanban-pill">LinkedIn</span>
                            </div>
                        </div>
                        <div class="kanban-card">
                            <b style="font-size:15px; color:var(--text-main);">Studio Kopi</b>
                            <div class="card-subtext" style="margin:2px 0 10px 0;" data-i18n="pos_writer">Content
                                Writer
                            </div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="kanban-pill" data-i18n="loc_remote">Remote</span> <span
                                    class="kanban-pill">Instagram</span>
                            </div>
                        </div>
                    </div>

                    <!-- Col 2: Dilamar -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_applied">DILAMAR</span>
                            <span class="kanban-count-badge">5</span>
                        </div>
                        <div class="kanban-card">
                            <b style="font-size:15px; color:var(--text-main);">Nusa Tech</b>
                            <div class="card-subtext" style="margin:2px 0 10px 0;" data-i18n="pos_fe">Frontend Dev
                            </div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="kanban-pill" data-i18n="loc_jakarta">Jakarta</span> <span
                                    class="kanban-pill" data-i18n="dl_nov">Deadline 8 Nov</span>
                            </div>
                        </div>
                    </div>

                    <!-- Col 3: Screening -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_screening">SCREENING</span>
                            <span class="kanban-count-badge">2</span>
                        </div>
                        <div class="kanban-card">
                            <b style="font-size:15px; color:var(--text-main);">Kreasi Co</b>
                            <div class="card-subtext" style="margin:2px 0 10px 0;" data-i18n="pos_intern">Product
                                Intern
                            </div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="kanban-pill" data-i18n="loc_bandung">Bandung</span> <span
                                    class="kanban-pill" data-i18n="portal_career">Situs karier</span>
                            </div>
                        </div>
                    </div>

                    <!-- Col 4: Interview -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_interview">INTERVIEW</span>
                            <span class="kanban-count-badge">3</span>
                        </div>
                        <div class="kanban-card">
                            <b style="font-size:15px; color:var(--text-main);">Warna Labs</b>
                            <div class="card-subtext" style="margin:2px 0 10px 0;" data-i18n="pos_ux">UX Researcher
                            </div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="kanban-pill" data-i18n="loc_remote">Remote</span> <span
                                    class="kanban-pill">WA grup</span>
                            </div>
                        </div>
                    </div>

                    <!-- Col 5: Offering -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_offering">OFFERING</span>
                            <span class="kanban-count-badge">1</span>
                        </div>
                        <div class="kanban-card">
                            <b style="font-size:15px; color:var(--text-main);">Langit Media</b>
                            <div class="card-subtext" style="margin:2px 0 10px 0;" data-i18n="pos_designer">Designer
                            </div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="kanban-pill" data-i18n="loc_jakarta">Jakarta</span> <span
                                    class="kanban-pill">LinkedIn</span>
                            </div>
                        </div>
                    </div>

                    <!-- Col 6: Diterima -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_accepted">DITERIMA</span>
                            <span class="kanban-count-badge">2</span>
                        </div>
                    </div>

                    <!-- Col 7: Tidak Jadi -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_cancelled">TIDAK JADI</span>
                            <span class="kanban-count-badge">1</span>
                        </div>
                    </div>

                    <!-- Col 8: Ditolak -->
                    <div class="kanban-col">
                        <div class="kanban-col-header">
                            <span class="card-label" data-i18n="col_rejected">DITOLAK</span>
                            <span class="kanban-count-badge">4</span>
                        </div>
                    </div>

                </div>
            </div>

            <p id="opsi-hint" class="card-subtext" style="margin-top:12px; font-style:italic;"
                data-i18n="mt_opsi_hint">* Klik sel pada tabel opsi untuk mengedit langsung</p>

        </main>
    </div>

    <!-- MODAL FORM -->
    <div id="master-form-modal"
        style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(6px); z-index:999; overflow-y:auto; padding:40px 20px; align-items:flex-start; justify-content:center;">
        <div class="auth-card-box"
            style="max-width:760px; width:100%; position:relative; padding:32px; border-radius:24px; margin:auto;">

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <h3 id="modal-title" style="font-size:22px; font-weight:800; margin:0; color:var(--text-main);"
                    data-i18n="modal_form_title">Form Lowongan Pekerjaan</h3>
                <button id="close-modal-btn" class="popup-close-btn" style="font-size:18px;">✕</button>
            </div>

            <p class="card-subtext" style="margin-bottom:20px;" data-i18n="modal_form_desc">Lengkapi detail informasi
                lowongan kerja di bawah ini untuk dicatat ke dalam Data Master & Papan Kanban SAKA.</p>

            <!-- SECTION 1: INFORMASI UTAMA -->
            <div
                style="background:var(--pill-bg); padding:18px; border-radius:18px; margin-bottom:16px; border:1px solid var(--card-border);">
                <div class="card-label" style="color:var(--link-color); margin-bottom:12px;" data-i18n="sec_1">1.
                    Informasi Utama</div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px;">
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_pos">Judul Lowongan / Posisi *</label>
                        <input class="input-field" type="text" placeholder="cth: Frontend Developer"
                            data-i18n-placeholder="mt_ph_pos">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_comp">Nama Perusahaan *</label>
                        <input class="input-field" type="text" placeholder="cth: PT Maju Digital"
                            data-i18n-placeholder="mt_ph_comp">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_ind">Industri</label>
                        <input class="input-field" type="text" placeholder="cth: Teknologi / E-commerce"
                            data-i18n-placeholder="mt_ph_ind">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_source">Sumber Lowongan</label>
                        <input class="input-field" type="text" placeholder="cth: LinkedIn / JobStreet"
                            data-i18n-placeholder="mt_ph_src">
                    </div>
                </div>
            </div>

            <!-- SECTION 2: LOKASI & GAJI -->
            <div
                style="background:var(--pill-bg); padding:18px; border-radius:18px; margin-bottom:16px; border:1px solid var(--card-border);">
                <div class="card-label" style="color:var(--link-color); margin-bottom:12px;" data-i18n="sec_2">2.
                    Lokasi, Kontrak & Kompensasi</div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px;">
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_loc">Lokasi</label>
                        <input class="input-field" type="text" placeholder="cth: Jakarta / Bandung"
                            data-i18n-placeholder="mt_ph_loc">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_workstyle">Sistem Kerja</label>
                        <input class="input-field" type="text" placeholder="cth: WFO / WFH / Hybrid"
                            data-i18n-placeholder="mt_ph_ws">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_contract">Tipe Kontrak</label>
                        <input class="input-field" type="text" placeholder="cth: Full-time / Magang"
                            data-i18n-placeholder="mt_ph_ct">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_link">Link Loker (URL)</label>
                        <input class="input-field" type="url" placeholder="https://...">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_min_salary">Gaji Minimum</label>
                        <input class="input-field" type="text" placeholder="cth: Rp 5.000.000"
                            data-i18n-placeholder="mt_ph_min">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_max_salary">Gaji Maksimum</label>
                        <input class="input-field" type="text" placeholder="cth: Rp 8.000.000"
                            data-i18n-placeholder="mt_ph_max">
                    </div>
                </div>
            </div>

            <!-- SECTION 3: STATUS & JADWAL -->
            <div
                style="background:var(--pill-bg); padding:18px; border-radius:18px; margin-bottom:16px; border:1px solid var(--card-border);">
                <div class="card-label" style="color:var(--link-color); margin-bottom:12px;" data-i18n="sec_3">3.
                    Status, Prioritas & Timeline</div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px;">
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_status">Status Lamaran</label>
                        <input class="input-field" type="text" value="Belum Dilamar">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_prio">Skala Prioritas</label>
                        <input class="input-field" type="text" placeholder="Tinggi / Sedang / Rendah"
                            data-i18n-placeholder="mt_ph_prio">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_deadline">Deadline Lowongan</label>
                        <input class="input-field" type="date">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_date_applied">Tanggal Melamar</label>
                        <input class="input-field" type="date">
                    </div>
                </div>
            </div>

            <!-- SECTION 4: KEBUTUHAN DOKUMEN & KONTAK -->
            <div
                style="background:var(--pill-bg); padding:18px; border-radius:18px; margin-bottom:16px; border:1px solid var(--card-border);">
                <div class="card-label" style="color:var(--link-color); margin-bottom:12px;" data-i18n="sec_4">4.
                    Dokumen & Kontak Recruiter</div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px; margin-bottom:14px;">
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_recruiter">Nama Recruiter</label>
                        <input class="input-field" type="text" placeholder="cth: Rina Hartono"
                            data-i18n-placeholder="mt_ph_rec">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_contact">Kontak Recruiter</label>
                        <input class="input-field" type="text" placeholder="cth: rina@email.com"
                            data-i18n-placeholder="mt_ph_contact">
                    </div>
                </div>
                <label style="margin-bottom:8px; font-weight:600; font-size:12px;" data-i18n="lbl_files">Kelengkapan
                    Berkas:</label>
                <div style="display:flex; gap:16px; flex-wrap:wrap; font-size:13px;">
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            style="accent-color:var(--link-color);"> <span data-i18n="chk_cv">Perlu CV</span></label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            style="accent-color:var(--link-color);"> <span data-i18n="chk_portfolio">Perlu
                            Portofolio</span></label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            style="accent-color:var(--link-color);"> <span data-i18n="chk_cover">Perlu Surat
                            Lamaran</span></label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            style="accent-color:var(--link-color);"> <span data-i18n="chk_cert">Perlu
                            Sertifikat</span></label>
                </div>
            </div>

            <div class="form-row">
                <label data-i18n="lbl_notes">Catatan Tambahan</label>
                <input class="input-field" type="text" placeholder="cth: Syarat tambahan, max usia 27, dll...">
            </div>

            <div style="display:flex; gap:12px; margin-top:24px;">
                <button id="cancel-modal-btn" class="btn-outline-auth" style="flex:1; height:46px;"
                    data-i18n="btn_cancel">Batal</button>
                <button id="save-modal-btn" class="btn-main-auth" style="flex:1; height:46px;"
                    data-i18n="btn_save">Simpan Data</button>
            </div>

        </div>
    </div>

    <!-- Script Interaktif Tab & Filter Popup Master -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabSpans = document.querySelectorAll('#master-tab-switch span');
            const panes = {
                data: document.getElementById('tab-content-data'),
                opsi: document.getElementById('tab-content-opsi'),
                kanban: document.getElementById('tab-content-kanban'),
            };
            const opsiHint = document.getElementById('opsi-hint');

            let currentTab = null; // kosong saat pertama dibuka: halaman sudah beranimasi sendiri
            const showTab = (name) => {
                if (!panes[name]) name = 'data';
                const tabChanged = currentTab !== null && currentTab !== name;
                currentTab = name;

                tabSpans.forEach(s => s.classList.toggle('on', s.getAttribute('data-tab') === name));
                Object.keys(panes).forEach(key => {
                    if (panes[key]) panes[key].style.display = key === name ? 'block' : 'none';
                });

                // Panel tab yang baru tampil masuk dengan blur -> jernih
                if (tabChanged && window.sakaEnter) window.sakaEnter(panes[name]);

                // Search & filter menyesuaikan tab aktif (data/opsi vs kanban)
                document.querySelectorAll('[data-show-in]').forEach(el => {
                    const visible = el.getAttribute('data-show-in').split(' ').includes(name);
                    el.style.display = visible ? '' : 'none';
                });

                // Tutup semua pop-up filter saat pindah tab
                ['master-filter-popup', 'filter-popup'].forEach(id => {
                    const p = document.getElementById(id);
                    if (p) p.style.display = 'none';
                });

                document.documentElement.classList.add(
                    'mt-page'
                ); // sembunyikan scrollbar halaman di semua tab (tabel & kanban sudah punya scrollbar pink sendiri)
                if (opsiHint) opsiHint.style.display = (name === 'opsi' || name === 'data') ? '' : 'none';

                document.dispatchEvent(new CustomEvent('mt:tab', {
                    detail: name
                }));

                // Simpan tab aktif di URL (#kanban) supaya bisa di-bookmark / tetap setelah refresh
                history.replaceState(null, '', name === 'data' ? location.pathname : '#' + name);
            };

            tabSpans.forEach(span => {
                span.addEventListener('click', () => showTab(span.getAttribute('data-tab')));
            });

            // Buka tab sesuai hash URL (mis. /master#kanban)
            showTab(location.hash.replace('#', '') || 'data');

            const filterBtn = document.getElementById('master-filter-btn');
            const filterPopup = document.getElementById('master-filter-popup');
            const filterClose = document.getElementById('master-filter-close');

            if (filterBtn && filterPopup) {
                filterBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    filterPopup.style.display = filterPopup.style.display === 'block' ? 'none' : 'block';
                });
                filterClose.addEventListener('click', () => {
                    filterPopup.style.display = 'none';
                });
                document.addEventListener('click', (e) => {
                    if (filterPopup && !filterPopup.contains(e.target) && e.target !== filterBtn) {
                        filterPopup.style.display = 'none';
                    }
                });
            }
        });
    </script>
    <!-- Data Master: input langsung di baris paling bawah (gaya spreadsheet) + pagination -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const table = document.getElementById('mt-data-table');
            const tbody = document.getElementById('mt-data-body');
            if (!table || !tbody) return;

            const LAST_N = 10; // "Terakhir" = 10 baris terakhir
            const state = {
                size: '10',
                page: 1,
                q: ''
            };
            const rows = Array.from(tbody.querySelectorAll('tr')); // baris awal dari HTML
            const heads = Array.from(table.querySelectorAll('thead th')).map(th => (th.dataset.head || th
                .textContent).trim());
            const wrap = table.closest('.mt-wrap');
            const info = document.getElementById('mt-info');
            const pager = document.getElementById('mt-pager');
            const sizeSwitch = document.getElementById('mt-size-switch');
            const searchEl = document.querySelector('.mt-find[data-show-in="data opsi"] .mt-search');

            /* ---------- util ---------- */
            const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const esc = (s) => String(s).replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const dash = (v) => v ? esc(v) : '-';
            const fmtDate = (iso) => {
                if (!iso) return '-';
                const [y, mo, d] = iso.split('-');
                return `${d} ${BULAN[+mo - 1]} ${y}`;
            };
            const fmtRp = (v) => {
                const n = String(v).replace(/\D/g, '');
                return n ? 'Rp ' + Number(n).toLocaleString('id-ID') : '-';
            };
            const today = () => {
                const t = new Date();
                return `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;
            };

            let toastTimer;
            const toast = (msg, isErr) => {
                let t = document.getElementById('mt-toast');
                if (!t) {
                    t = document.createElement('div');
                    t.id = 'mt-toast';
                    t.setAttribute('role', 'status');
                    document.body.appendChild(t);
                }
                t.textContent = msg;
                t.className = 'mt-toast show' + (isErr ? ' err' : '');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => t.classList.remove('show'), 2800);
            };

            /* ---------- definisi kolom input (urutan = urutan kolom tabel, setelah "No") ---------- */
            // opsi: nomor kolom di tabel tab Opsi -> dropdown otomatis ikut isi tab Opsi
            const FIELDS = [{
                    k: 'found',
                    t: 'date'
                },
                {
                    k: 'title',
                    t: 'text',
                    ph: 'Judul lowongan *'
                },
                {
                    k: 'company',
                    t: 'text',
                    ph: 'Nama perusahaan *'
                },
                {
                    k: 'industry',
                    t: 'select',
                    opsi: 1
                },
                {
                    k: 'loc',
                    t: 'text',
                    ph: 'Lokasi'
                },
                {
                    k: 'work',
                    t: 'select',
                    opsi: 2
                },
                {
                    k: 'contract',
                    t: 'select',
                    opsi: 3
                },
                {
                    k: 'smin',
                    t: 'text',
                    ph: 'Rp',
                    num: true
                },
                {
                    k: 'smax',
                    t: 'text',
                    ph: 'Rp',
                    num: true
                },
                {
                    k: 'source',
                    t: 'select',
                    opsi: 4
                },
                {
                    k: 'link',
                    t: 'url',
                    ph: 'https://...'
                },
                {
                    k: 'deadline',
                    t: 'date'
                },
                {
                    k: 'applied',
                    t: 'date'
                },
                {
                    k: 'sentTo',
                    t: 'select',
                    opsi: 5
                },
                {
                    k: 'status',
                    t: 'select',
                    opsi: 6
                },
                {
                    k: 'prio',
                    t: 'select',
                    opsi: 7
                },
                {
                    k: 'cv',
                    t: 'check'
                }, {
                    k: 'port',
                    t: 'check'
                }, {
                    k: 'cover',
                    t: 'check'
                }, {
                    k: 'cert',
                    t: 'check'
                },
                {
                    k: 'recruiter',
                    t: 'text',
                    ph: 'Nama recruiter'
                },
                {
                    k: 'contact',
                    t: 'text',
                    ph: 'Email / HP'
                },
                {
                    k: 'notes',
                    t: 'text',
                    ph: 'Catatan'
                },
            ];

            const control = (f, i) => {
                const label = esc(heads[i + 1] || f.k);
                if (f.t === 'select')
                    return `<td><select class="mt-in" data-k="${f.k}" data-opsi="${f.opsi}" aria-label="${label}"></select></td>`;
                if (f.t === 'check')
                    return `<td class="c"><input type="checkbox" class="mt-check" data-k="${f.k}" aria-label="${label}"></td>`;
                const extra = f.num ? ' inputmode="numeric" data-num="1"' : '';
                return `<td><input class="mt-in" type="${f.t}" data-k="${f.k}" placeholder="${f.ph || ''}" autocomplete="off" aria-label="${label}"${extra}></td>`;
            };

            /* ---------- baris input (paling bawah) ---------- */
            const newRow = document.createElement('tr');
            newRow.className = 'mt-newrow';
            newRow.innerHTML =
                '<td class="mt-sl mt-no mt-add" title="Baris baru">+</td>' +
                FIELDS.map(control).join('') +
                '<td class="c"><span class="mt-muted">-</span></td>' +
                '<td class="mt-sr"><div class="mt-act"><button type="button" class="mt-addbtn" id="mt-save-row" title="Simpan baris (Enter)" aria-label="Simpan baris">✓</button><button type="button" class="mt-cancelbtn" id="mt-cancel-row" title="Tutup (Esc)" aria-label="Tutup baris input">✕</button></div></td>';

            /* ---------- baris "klik untuk menambah" (tampilan awal, sama seperti tab Opsi) ---------- */
            const addRow = document.createElement('tr');
            addRow.className = 'mt-addrow';
            addRow.tabIndex = 0;
            addRow.setAttribute('role', 'button');
            addRow.setAttribute('aria-label', 'Tambah loker baru');
            addRow.innerHTML =
                '<td class="mt-sl mt-no mt-add">+</td>' +
                `<td colspan="${FIELDS.length + 1}" class="mt-add-hint" data-i18n="mt_add_loker_hint">${sakaT('mt_add_loker_hint')}</td>` +
                '<td class="mt-sr"><button type="button" class="mt-addbtn" tabindex="-1" aria-hidden="true">+</button></td>';
            const openForm = () => {
                addRow.hidden = true;
                newRow.hidden = false;
                wrap.scrollTop = wrap.scrollHeight;
                newRow.querySelector('[data-k="title"]').focus({
                    preventScroll: true
                });
            };
            const closeForm = () => {
                newRow.hidden = true;
                addRow.hidden = false;
                addRow.focus({
                    preventScroll: true
                });
            };
            addRow.addEventListener('click', openForm);
            addRow.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openForm();
                }
            });

            const optionsFor = (idx) => {
                const out = [];
                document.querySelectorAll('#tab-content-opsi tbody tr').forEach(tr => {
                    if (tr.children.length < 9) return; // lewati baris "+ tambah opsi"
                    const v = (tr.children[idx].textContent || '').trim();
                    if (v && !out.includes(v)) out.push(v);
                });
                return out;
            };
            const refreshSelects = () => {
                newRow.querySelectorAll('select[data-opsi]').forEach(sel => {
                    const cur = sel.value;
                    const list = optionsFor(+sel.dataset.opsi);
                    sel.innerHTML = '<option value="">-</option>' + list.map(v =>
                        `<option value="${esc(v)}">${esc(v)}</option>`).join('');
                    if (list.includes(cur)) sel.value = cur;
                    else if (sel.dataset.k === 'status') {
                        const d = list.find(v => /belum/i.test(v));
                        if (d) sel.value = d;
                    }
                });
            };
            const resetNewRow = () => {
                newRow.querySelectorAll('[data-k]').forEach(el => {
                    if (el.type === 'checkbox') el.checked = false;
                    else el.value = '';
                    el.classList.remove('is-invalid');
                });
                newRow.querySelector('[data-k="found"]').value = today();
                refreshSelects();
            };
            const collect = () => {
                const d = {};
                newRow.querySelectorAll('[data-k]').forEach(el => {
                    d[el.dataset.k] = el.type === 'checkbox' ? el.checked : el.value.trim();
                });
                return d;
            };

            /* ---------- baris data ---------- */
            const statusBadge = (s) => {
                if (!s) return '-';
                const l = s.toLowerCase();
                const cls = /belum/.test(l) ? 'mt-badge-neutral' : /screening/.test(l) ? 'badge-screening' :
                    /interview/.test(l) ? 'badge-interview' : /dilamar/.test(l) ? 'badge-dilamar' :
                    'mt-badge-neutral';
                return `<span class="status-badge ${cls}">${esc(s)}</span>`;
            };
            const prioBadge = (p) => {
                if (!p) return '-';
                const l = p.toLowerCase();
                const cls = /tinggi/.test(l) ? 'badge-high' : /sedang/.test(l) ? 'badge-med' :
                    'mt-badge-neutral';
                return `<span class="status-badge ${cls}">${esc(p)}</span>`;
            };
            const TRASH =
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--error-color)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path></svg>';
            const buildRow = (d) => {
                const tr = document.createElement('tr');
                const chk = (v) =>
                    `<td class="c"><input type="checkbox" class="mt-check" aria-label="centang" data-i18n-aria="mt_aria_check"${v ? ' checked' : ''}></td>`;
                const link = d.link ?
                    `<a class="mt-link" href="${esc(d.link)}" target="_blank" rel="noopener">${esc(d.link.replace(/^https?:\/\//, ''))}</a>` :
                    '-';
                tr.innerHTML =
                    '<td class="mt-sl mt-no"></td>' +
                    `<td>${fmtDate(d.found)}</td><td><b>${esc(d.title)}</b></td><td>${esc(d.company)}</td>` +
                    `<td>${dash(d.industry)}</td><td>${dash(d.loc)}</td><td>${dash(d.work)}</td><td>${dash(d.contract)}</td>` +
                    `<td class="num">${fmtRp(d.smin)}</td><td class="num">${fmtRp(d.smax)}</td><td>${dash(d.source)}</td>` +
                    `<td>${link}</td><td>${fmtDate(d.deadline)}</td><td>${fmtDate(d.applied)}</td><td>${dash(d.sentTo)}</td>` +
                    `<td>${statusBadge(d.status)}</td><td>${prioBadge(d.prio)}</td>` +
                    chk(d.cv) + chk(d.port) + chk(d.cover) + chk(d.cert) +
                    `<td>${dash(d.recruiter)}</td><td>${dash(d.contact)}</td><td class="mt-note" title="${esc(d.notes)}">${dash(d.notes)}</td>` +
                    '<td>-</td>' +
                    `<td class="mt-sr"><button type="button" class="mt-del" aria-label="Hapus baris" data-i18n-aria="mt_aria_delrow">${TRASH}</button></td>`;
                return tr;
            };

            /* ---------- sinkron ke papan Kanban ---------- */
            const colIndex = (s) => {
                const l = (s || '').toLowerCase();
                if (/belum/.test(l)) return 0;
                if (/screening/.test(l)) return 2;
                if (/interview/.test(l)) return 3;
                if (/offer/.test(l)) return 4;
                if (/diterima/.test(l)) return 5;
                if (/tidak jadi|batal/.test(l)) return 6;
                if (/tolak/.test(l)) return 7;
                if (/dilamar/.test(l)) return 1;
                return 0;
            };
            const notifyKanban = () => document.dispatchEvent(new CustomEvent('saka:langchange', {
                detail: {
                    lang: localStorage.getItem('saka_lang') || 'id'
                }
            }));
            const bump = (col, delta) => {
                const b = col && col.querySelector('.kanban-count-badge');
                if (!b) return;
                const cur = parseInt(b.dataset.total !== undefined ? b.dataset.total : b.textContent, 10) || 0;
                b.dataset.total = String(Math.max(0, cur + delta));
                b.textContent = b.dataset.total;
            };
            const addCard = (tr, d) => {
                const col = document.querySelectorAll('.kb-board .kanban-col')[colIndex(d.status)];
                if (!col) return;
                const card = document.createElement('div');
                card.className = 'kanban-card';
                const key = {
                    bandung: 'loc_bandung',
                    jakarta: 'loc_jakarta',
                    remote: 'loc_remote'
                } [(d.loc || '').toLowerCase()];
                const pills = [];
                if (d.loc) pills.push(
                    `<span class="kanban-pill"${key ? ` data-i18n="${key}"` : ''}>${esc(d.loc)}</span>`);
                if (d.source) pills.push(`<span class="kanban-pill">${esc(d.source)}</span>`);
                card.innerHTML = `<b style="font-size:15px; color:var(--text-main);">${esc(d.company)}</b>` +
                    `<div class="card-subtext" style="margin:2px 0 10px 0;">${esc(d.title)}</div>` +
                    `<div style="display:flex; gap:6px; flex-wrap:wrap;">${pills.join(' ')}</div>`;
                col.appendChild(card);
                bump(col, 1);
                tr._card = card;
                tr._col = col;
                notifyKanban();
            };
            const removeCard = (tr) => {
                if (!tr._card) return;
                tr._card.remove();
                bump(tr._col, -1);
                notifyKanban();
            };

            /* ---------- render + pagination ---------- */
            /* ---------- filter popup: state + pencocokan baris ---------- */
            const F = {
                chips: {},
                smin: '',
                smax: '',
                dmin: '',
                dmax: ''
            };
            let resetFilter = () => {}; // diisi oleh setupMasterFilter()
            const nrm = (v) => String(v || '').replace(/\s+/g, ' ').trim().toLowerCase();
            const colIdx = (name) => heads.findIndex(h => nrm(h) === nrm(name));
            const cellOf = (tr, name) => tr.children[colIdx(name)];
            const numOf = (v) => {
                const d = String(v).replace(/\D/g, '');
                return d ? +d : null;
            };
            const dateOf = (v) => {
                const m = String(v).trim().match(/^(\d{1,2})\s+([A-Za-z]{3})\s+(\d{4})$/);
                if (!m) return null;
                const mo = BULAN.findIndex(b => b.toLowerCase() === m[2].toLowerCase());
                return mo < 0 ? null : new Date(+m[3], mo, +m[1]).getTime();
            };
            const isoOf = (iso) => {
                if (!iso) return null;
                const [y, m, d] = iso.split('-');
                return new Date(+y, +m - 1, +d).getTime();
            };
            const filterCount = () => Object.values(F.chips).filter(c => c.v !== '').length +
                ((F.smin || F.smax) ? 1 : 0) + ((F.dmin || F.dmax) ? 1 : 0);
            const matchF = (tr) => {
                for (const key in F.chips) {
                    const c = F.chips[key];
                    if (c.v === '') continue;
                    const td = cellOf(tr, c.col);
                    if (!td) return false;
                    if (c.bool) {
                        const cb = td.querySelector('input[type="checkbox"]');
                        if ((cb && cb.checked ? '1' : '0') !== c.v) return false;
                    } else if (nrm(td.textContent) !== nrm(c.v)) return false;
                }
                if (F.smin || F.smax) {
                    const lo = numOf(cellOf(tr, 'Gaji Minimum').textContent);
                    const hi = numOf(cellOf(tr, 'Gaji Maksimum').textContent);
                    if (lo === null && hi === null) return false;
                    const rlo = lo === null ? hi : lo,
                        rhi = hi === null ? lo : hi;
                    if (F.smax && rlo > +F.smax) return false;
                    if (F.smin && rhi < +F.smin) return false;
                }
                if (F.dmin || F.dmax) {
                    const d = dateOf(cellOf(tr, 'Deadline').textContent);
                    if (d === null) return false;
                    if (F.dmin && d < isoOf(F.dmin)) return false;
                    if (F.dmax && d > isoOf(F.dmax)) return false;
                }
                return true;
            };
            const filtered = () => {
                const q = state.q.trim().toLowerCase();
                return rows.filter(r => (!q || r.textContent.toLowerCase().includes(q)) && matchF(r));
            };
            const renderPager = (pages) => {
                if (state.size === 'all' || state.size === 'last' || pages <= 1) {
                    pager.innerHTML = '';
                    return;
                }
                const p = state.page;
                const btn = (label, page, nav, dis) =>
                    `<button type="button" class="${!nav && page === p ? 'btn-main-auth' : 'btn-outline-auth'} mt-pg" data-page="${page}"${dis ? ' disabled' : ''}>${label}</button>`;
                const nums = [...new Set([1, pages, p - 1, p, p + 1])].filter(x => x >= 1 && x <= pages).sort((
                    a, b) => a - b);
                let html = btn('‹', p - 1, true, p === 1),
                    prev = 0;
                nums.forEach(x => {
                    if (prev && x - prev > 1) html += '<span class="mt-gap">…</span>';
                    html += btn(x, x);
                    prev = x;
                });
                pager.innerHTML = html + btn('›', p + 1, true, p === pages);
            };
            const render = () => {
                const list = filtered(),
                    n = list.length;
                let start = 0,
                    end = n,
                    pages = 1;
                if (state.size === 'last') {
                    start = Math.max(0, n - LAST_N);
                } else if (state.size !== 'all') {
                    const size = +state.size;
                    pages = Math.max(1, Math.ceil(n / size));
                    state.page = Math.min(Math.max(1, state.page), pages);
                    start = (state.page - 1) * size;
                    end = Math.min(n, start + size);
                }
                rows.forEach((r, i) => {
                    r.firstElementChild.textContent = i + 1;
                }); // No = urutan asli
                Array.from(tbody.children).forEach(tr => {
                    if (tr !== newRow && tr !== addRow) tr.remove();
                });
                list.slice(start, end).forEach(r => tbody.insertBefore(r, addRow));
                info.textContent = n ? sakaT('mt_of', {
                    a: start + 1,
                    b: end,
                    n: n
                }) : sakaT('mt_of_zero');
                renderPager(pages);
            };

            /* ---------- simpan baris ---------- */
            const save = () => {
                const d = collect();
                const els = (k) => newRow.querySelector(`[data-k="${k}"]`);
                let bad = null,
                    msg = '';
                ['title', 'company'].forEach(k => {
                    const miss = !d[k];
                    els(k).classList.toggle('is-invalid', miss);
                    if (miss && !bad) {
                        bad = els(k);
                        msg = 'Judul lowongan dan nama perusahaan wajib diisi.';
                    }
                });
                const badLink = !!d.link && !els('link').checkValidity();
                els('link').classList.toggle('is-invalid', badLink);
                if (badLink && !bad) {
                    bad = els('link');
                    msg = sakaT('mt_toast_link');
                }
                if (bad) {
                    bad.focus();
                    toast(msg, true);
                    return;
                }

                const tr = buildRow(d);
                rows.push(tr);
                addCard(tr, d);
                resetNewRow();
                if (searchEl && state.q) {
                    searchEl.value = '';
                    state.q = '';
                }
                if (filterCount()) resetFilter(false);
                state.page = 1e9; // lompat ke halaman terakhir
                render();
                wrap.scrollTop = wrap.scrollHeight;
                toast(sakaT('mt_toast_row', {
                    n: rows.length
                }));
                els('title').focus({
                    preventScroll: true
                });
            };

            /* ---------- event ---------- */
            newRow.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeForm();
                    return;
                }
                if (e.key === 'Enter' && e.target.matches('input:not([type=checkbox]), select')) {
                    e.preventDefault();
                    save();
                }
            });
            newRow.addEventListener('input', (e) => {
                e.target.classList.remove('is-invalid');
                if (e.target.dataset.num) {
                    const n = e.target.value.replace(/\D/g, '');
                    e.target.value = n ? Number(n).toLocaleString('id-ID') : '';
                }
            });
            newRow.querySelector('#mt-save-row').addEventListener('click', save);
            newRow.querySelector('#mt-cancel-row').addEventListener('click', closeForm);

            tbody.addEventListener('click', (e) => {
                const del = e.target.closest('.mt-del');
                if (!del) return;
                const tr = del.closest('tr');
                if (!tr || tr === newRow || !confirm('Hapus baris ini?')) return;
                const i = rows.indexOf(tr);
                if (i > -1) rows.splice(i, 1);
                removeCard(tr);
                render();
            });
            pager.addEventListener('click', (e) => {
                const b = e.target.closest('[data-page]');
                if (!b || b.disabled) return;
                state.page = +b.dataset.page;
                render();
            });
            sizeSwitch.querySelectorAll('span').forEach(sp => sp.addEventListener('click', () => {
                sizeSwitch.querySelectorAll('span').forEach(s => s.classList.toggle('on', s === sp));
                state.size = sp.dataset.size;
                state.page = 1;
                render();
                if (state.size !== 'all') wrap.scrollTop = wrap.scrollHeight;
            }));
            if (searchEl) searchEl.addEventListener('input', () => {
                state.q = searchEl.value;
                state.page = 1;
                render();
            });

            /* ---------- popup filter Data: chip ikut isi tab Opsi, Terapkan & Reset ---------- */
            (function setupMasterFilter() {
                const pop = document.getElementById('master-filter-popup');
                const btn = document.getElementById('master-filter-btn');
                const cnt = document.getElementById('master-filter-count');
                if (!pop || !btn) return;
                const groups = Array.from(pop.querySelectorAll('.mt-fgroup[data-fkey]'));
                const val = (id) => pop.querySelector('#' + id);

                const valuesFor = (g) => {
                    if (g.dataset.fopsi) return optionsFor(+g.dataset.fopsi);
                    const out = [];
                    rows.forEach(tr => {
                        const td = cellOf(tr, g.dataset.fcol);
                        const v = td ? td.textContent.replace(/\s+/g, ' ').trim() : '';
                        if (v && v !== '-' && !out.some(o => nrm(o) === nrm(v))) out.push(v);
                    });
                    return out;
                };
                // Isi ulang chip + samakan tampilan dengan filter yang sedang aktif
                const sync = () => {
                    groups.forEach(g => {
                        const box = g.querySelector('.kb-chips');
                        const cur = F.chips[g.dataset.fkey] ? F.chips[g.dataset.fkey].v : '';
                        if (!g.dataset.fbool) {
                            const list = valuesFor(g);
                            if (cur && !list.some(v => nrm(v) === nrm(cur))) list.push(cur);
                            box.innerHTML =
                                '<span class="popup-chip" data-value="" data-i18n="kb_filter_all">Semua</span>' +
                                list.map(v =>
                                    `<span class="popup-chip" data-value="${esc(v)}">${esc(v)}</span>`
                                ).join('');
                        }
                        box.querySelectorAll('.popup-chip').forEach(c =>
                            c.classList.toggle('on', c.dataset.value === cur));
                    });
                    val('f-smin').value = F.smin;
                    val('f-smax').value = F.smax;
                    val('f-dmin').value = F.dmin;
                    val('f-dmax').value = F.dmax;
                };
                const paint = () => {
                    const n = filterCount();
                    cnt.hidden = n === 0;
                    cnt.textContent = n;
                    btn.classList.toggle('has-filter', n > 0);
                };
                const apply = () => {
                    groups.forEach(g => {
                        const on = g.querySelector('.popup-chip.on');
                        F.chips[g.dataset.fkey] = {
                            col: g.dataset.fcol,
                            bool: !!g.dataset.fbool,
                            v: on ? on.dataset.value : ''
                        };
                    });
                    F.smin = val('f-smin').value.trim();
                    F.smax = val('f-smax').value.trim();
                    F.dmin = val('f-dmin').value;
                    F.dmax = val('f-dmax').value;
                    paint();
                    state.page = 1;
                    render();
                };
                resetFilter = (doRender) => {
                    F.chips = {};
                    F.smin = F.smax = F.dmin = F.dmax = '';
                    sync();
                    paint();
                    if (doRender !== false) {
                        state.page = 1;
                        render();
                    }
                };

                pop.addEventListener('click', (e) => {
                    const chip = e.target.closest('.popup-chip');
                    if (!chip || !pop.contains(chip)) return;
                    chip.parentElement.querySelectorAll('.popup-chip').forEach(c => c.classList.toggle(
                        'on', c === chip));
                });
                btn.addEventListener('click', sync);
                document.getElementById('master-filter-apply').addEventListener('click', () => {
                    apply();
                    pop.style.display = 'none';
                });
                document.getElementById('master-filter-reset').addEventListener('click', () => resetFilter(
                    true));
                sync();
            })();
            document.addEventListener('mt:tab', refreshSelects); // dropdown ikut tab Opsi

            /* ---------- TAB OPSI: baris "klik untuk menambah" -> baris input ---------- */
            (function setupOpsiSheet() {
                const oTable = document.getElementById('mt-opsi-table');
                const oBody = document.getElementById('mt-opsi-body');
                const oAdd = document.getElementById('mt-opsi-addrow');
                if (!oTable || !oBody || !oAdd) return;
                const oWrap = oTable.closest('.mt-wrap');
                const oHeads = Array.from(oTable.querySelectorAll('thead th')).map(th => th.textContent.trim());
                const N = 7; // kolom opsi (di luar No & Aksi)

                const oNew = document.createElement('tr');
                oNew.className = 'mt-newrow';
                oNew.hidden = true;
                let cells = '<td class="mt-sl mt-no mt-add" title="Opsi baru">+</td>';
                for (let i = 1; i <= N; i++) {
                    cells +=
                        `<td><input class="mt-in" type="text" data-i="${i}" placeholder="${esc(oHeads[i])}" autocomplete="off" aria-label="${esc(oHeads[i])}"></td>`;
                }
                cells +=
                    '<td class="mt-sr"><div class="mt-act"><button type="button" class="mt-addbtn" data-act="save" title="Simpan opsi (Enter)" aria-label="Simpan opsi">✓</button>' +
                    '<button type="button" class="mt-cancelbtn" data-act="cancel" title="Tutup (Esc)" aria-label="Tutup baris input">✕</button></div></td>';
                oNew.innerHTML = cells;
                oBody.appendChild(oNew);

                const inputs = () => Array.from(oNew.querySelectorAll('input'));
                const renumber = () => {
                    let n = 0;
                    Array.from(oBody.children).forEach(tr => {
                        if (tr !== oAdd && tr !== oNew) tr.firstElementChild.textContent = ++n;
                    });
                };
                const open = () => {
                    oAdd.hidden = true;
                    oNew.hidden = false;
                    oWrap.scrollTop = oWrap.scrollHeight;
                    inputs()[0].focus({
                        preventScroll: true
                    });
                };
                const close = () => {
                    oNew.hidden = true;
                    oAdd.hidden = false;
                    oAdd.focus({
                        preventScroll: true
                    });
                };

                const save = () => {
                    const vals = inputs().map(el => el.value.trim());
                    if (!vals.some(Boolean)) {
                        inputs().forEach(el => el.classList.add('is-invalid'));
                        inputs()[0].focus();
                        toast(sakaT('mt_toast_opt_empty'), true);
                        return;
                    }
                    const tr = document.createElement('tr');
                    tr.innerHTML = '<td class="mt-sl mt-no"></td>' +
                        vals.map(v => `<td contenteditable="true">${esc(v)}</td>`).join('') +
                        `<td class="mt-sr"><button type="button" class="mt-del" aria-label="Hapus baris" data-i18n-aria="mt_aria_delrow">${TRASH}</button></td>`;
                    oBody.insertBefore(tr, oAdd);
                    inputs().forEach(el => {
                        el.value = '';
                        el.classList.remove('is-invalid');
                    });
                    renumber();
                    oWrap.scrollTop = oWrap.scrollHeight;
                    inputs()[0].focus({
                        preventScroll: true
                    });
                    refreshSelects(); // dropdown di tab Data ikut update
                    toast(sakaT('mt_toast_opt', {
                        n: oBody.children.length - 2
                    }));
                };

                oAdd.addEventListener('click', open);
                oAdd.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        open();
                    }
                });
                oNew.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        e.preventDefault();
                        close();
                    } else if (e.key === 'Enter' && e.target.matches('input')) {
                        e.preventDefault();
                        save();
                    }
                });
                oNew.addEventListener('input', (e) => e.target.classList.remove('is-invalid'));
                oNew.addEventListener('click', (e) => {
                    const a = e.target.closest('[data-act]');
                    if (!a) return;
                    if (a.dataset.act === 'save') save();
                    else close();
                });
                oBody.addEventListener('click', (e) => {
                    const del = e.target.closest('.mt-del');
                    if (!del) return;
                    const tr = del.closest('tr');
                    if (!tr || tr === oNew || !confirm('Hapus baris opsi ini?')) return;
                    tr.remove();
                    renumber();
                    refreshSelects();
                });
            })();


            /* ================================================================
               DATA DUMMY: 50 loker contoh supaya tabel & papan Kanban terlihat penuh.
               HAPUS blok ini (sampai penanda "AKHIR DATA DUMMY") kalau sudah pakai data asli.
               ================================================================ */
            (function seedDummy() {
                const COMPANIES = ['PT Maju Digital', 'Studio Kopi', 'Nusa Tech', 'Garuda Kreasi',
                    'Bandung Kreatif Studio',
                    'PT Sinar Mandiri', 'Kopi Senja Group', 'Lintas Data Indonesia', 'Bhumi Hijau Energi',
                    'Teras Finansial',
                    'Cakrawala Media', 'Medika Prima', 'Warung Digital', 'Pustaka Edu', 'Tirta Logistik',
                    'Aksara Studio', 'Jaya Manufaktur', 'Karya Anak Bangsa', 'Sentra Retail',
                    'Wira Konsultan',
                    'Pelita Bank Digital', 'Rasa Nusantara', 'Ombak Interaktif', 'Langit Biru Travel',
                    'Sigma Analytics'
                ];
                const TITLES = ['UI/UX Designer', 'Content Writer', 'Frontend Developer', 'Marketing Intern',
                    'Data Analyst',
                    'Graphic Designer', 'Social Media Specialist', 'Backend Developer', 'Product Intern',
                    'HR Staff',
                    'Business Analyst', 'Video Editor', 'Digital Marketing', 'QA Engineer',
                    'Project Coordinator',
                    'Customer Success', 'Copywriter', 'Mobile Developer', 'Finance Staff',
                    'Admin Operasional'
                ];
                const INDUSTRY = ['Teknologi', 'Retail & E-commerce', 'Konsultan', 'Perbankan & Keuangan',
                    'Pendidikan',
                    'Kesehatan', 'Manufaktur', 'Media & Kreatif'
                ];
                const LOCS = ['Bandung', 'Jakarta', 'Remote', 'Surabaya', 'Yogyakarta', 'Bekasi', 'Tangerang'];
                const WORK = ['WFO/On-Site', 'Hybrid', 'WFH/Remote'];
                const CONTRACT = ['Magang', 'Full-time', 'Kontrak', 'Freelance', 'Part-time'];
                const SOURCE = ['LinkedIn', 'JobStreet', 'Instagram', 'WA Grup', 'Glints', 'Kalibrr'];
                const SENT = ['Email HR', 'Portal Karir', 'WhatsApp', 'Website Perusahaan'];
                const PRIO = ['Tinggi', 'Sedang', 'Rendah'];
                const RECRUITER = ['Rina Lestari', 'Dimas Pratama', 'Sari Wulandari', 'Bagas Nugroho',
                    'Intan Permata'
                ];
                const NOTES = ['Cek portofolio dulu', 'Follow up minggu depan', 'Referensi dari teman',
                    'Gaji bisa nego',
                    'Perlu tes online', '', ''
                ];
                // 50 status: kolom kanban terisi tidak merata (supaya ada yang panjang, ada yang pendek)
                const STATUS = [].concat(
                    Array(14).fill('○ Belum Dilamar'), Array(12).fill('➤ Dilamar'), Array(8).fill(
                        'Screening'),
                    Array(6).fill('Interview'), Array(3).fill('Offering'), Array(2).fill('Diterima'),
                    Array(2).fill('Tidak Jadi'), Array(3).fill('Ditolak'));
                const iso = (dt) =>
                    `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
                const addDays = (base, n) => {
                    const x = new Date(base);
                    x.setDate(x.getDate() + n);
                    return x;
                };
                const base = new Date(2026, 8, 15); // 15 Sep 2026

                for (let i = 0; i < 50; i++) {
                    const status = STATUS[(i * 7) % 50]; // acak-tapi-tetap (deterministik)
                    const found = addDays(base, Math.floor(i * 1.4));
                    const smin = (3 + (i % 9)) * 1000000;
                    const applied = status === '○ Belum Dilamar' ? '' : iso(addDays(found, 2 + (i % 5)));
                    const d = {
                        found: iso(found),
                        title: TITLES[i % TITLES.length],
                        company: COMPANIES[(i * 3) % COMPANIES.length],
                        industry: INDUSTRY[i % INDUSTRY.length],
                        loc: LOCS[(i * 5) % LOCS.length],
                        work: WORK[i % WORK.length],
                        contract: CONTRACT[(i * 2) % CONTRACT.length],
                        smin: String(smin),
                        smax: String(smin + (2 + (i % 4)) * 1000000),
                        source: SOURCE[(i * 5) % SOURCE.length],
                        link: `https://example.com/loker/${1001 + i}`,
                        deadline: iso(addDays(found, 14 + (i % 21))),
                        applied: applied,
                        sentTo: SENT[i % SENT.length],
                        status: status,
                        prio: PRIO[(i * 7) % PRIO.length],
                        cv: true,
                        port: i % 2 === 0,
                        cover: i % 3 === 0,
                        cert: i % 5 === 0,
                        recruiter: RECRUITER[i % RECRUITER.length],
                        contact: `hr${i + 1}@example.com`,
                        notes: NOTES[i % NOTES.length]
                    };
                    const tr = buildRow(d);
                    rows.push(tr);
                    addCard(tr, d);
                }
                // Angka di badge kolom disamakan dengan jumlah card yang benar-benar ada
                document.querySelectorAll('.kb-board .kanban-col').forEach(col => {
                    const b = col.querySelector('.kanban-count-badge');
                    if (!b) return;
                    b.dataset.total = String(col.querySelectorAll('.kanban-card').length);
                    b.textContent = b.dataset.total;
                });
            })();
            /* ================= AKHIR DATA DUMMY ================= */

            tbody.appendChild(addRow); // urutan paling bawah: [klik untuk menambah] -> [baris input]
            tbody.appendChild(newRow);
            newRow.hidden = true; // awalnya tertutup; terbuka setelah baris diklik
            resetNewRow();
            render();
        });
    </script>
</body>

</html>
