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

            <!-- Gaya kontrol hapus massal (checkbox pilih semua, tombol hapus terpilih, baris terpilih) -->
            <style>
                .mt-bulk {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }

                .mt-selall {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    cursor: pointer;
                    user-select: none;
                    white-space: nowrap;
                }

                .mt-sel {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    cursor: pointer;
                }

                .mt-selall input,
                .mt-sel input {
                    width: 16px;
                    height: 16px;
                    margin: 0;
                    cursor: pointer;
                    accent-color: var(--link-color);
                }

                .mt-bulk-del {
                    color: var(--error-color);
                    border-color: var(--error-color);
                    white-space: nowrap;
                }

                .mt-bulk-del[hidden] {
                    display: none !important;
                }

                .mt-bulk-del:disabled {
                    opacity: .55;
                    cursor: wait;
                }

                .mt-table tr.is-selected>td:not(.mt-sl):not(.mt-sr) {
                    background: var(--pill-bg);
                }

                .mt-table tr.is-selected>td.mt-no {
                    box-shadow: inset 3px 0 0 var(--pink-accent);
                }
            </style>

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
                                    <div class="mt-fgroup" data-fkey="lokasi" data-fcol="Lokasi" data-fopsi="8">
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

                        <!-- Hapus massal: checkbox pilih semua + tombol hapus terpilih (hanya di tab Data) -->
                        <div class="mt-bulk" data-show-in="data">
                            <label class="btn-outline-auth mt-filter-btn mt-selall" for="mt-select-all">
                                <input type="checkbox" id="mt-select-all" aria-label="Pilih semua lowongan">
                                <span id="mt-selall-label">Pilih semua</span>
                            </label>
                            <button id="mt-bulk-delete" type="button"
                                class="btn-outline-auth mt-filter-btn mt-bulk-del" hidden>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"></path>
                                </svg>
                                <span id="mt-bulk-label">Hapus</span>
                                <span>(<span id="mt-bulk-count">0</span>)</span>
                            </button>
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
                            @include('master.job-rows')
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
                                <th data-i18n="kb_filter_loc">Lokasi</th>
                                <th class="mt-sr" data-i18n="mt_th_action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="mt-opsi-body">
                            @include('master.option-rows')
                            <tr id="mt-opsi-addrow" class="mt-addrow" tabindex="0" role="button"
                                aria-label="Tambah opsi baru" data-i18n-aria="mt_aria_addopt">
                                <td class="mt-sl mt-no mt-add">
                                    +</td>
                                <td colspan="8" class="mt-add-hint" data-i18n="mt_add_option_hint">Klik untuk
                                    menambah opsi baru...</td>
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
                @include('master.kanban-board')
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
                        <input class="input-field" type="text" data-mk="title"
                            placeholder="cth: Frontend Developer" data-i18n-placeholder="mt_ph_pos">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_comp">Nama Perusahaan *</label>
                        <input class="input-field" type="text" data-mk="company"
                            placeholder="cth: PT Maju Digital" data-i18n-placeholder="mt_ph_comp">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_ind">Industri</label>
                        @include('master.modal-select', ['k' => 'industry_id', 'type' => 'industry'])
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_source">Sumber Lowongan</label>
                        @include('master.modal-select', ['k' => 'source_id', 'type' => 'source'])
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
                        @include('master.modal-select', ['k' => 'location_id', 'type' => 'location'])
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_workstyle">Sistem Kerja</label>
                        @include('master.modal-select', ['k' => 'work_system_id', 'type' => 'work_system'])
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_contract">Tipe Kontrak</label>
                        @include('master.modal-select', ['k' => 'contract_id', 'type' => 'contract'])
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_link">Link Loker (URL)</label>
                        <input class="input-field" type="url" data-mk="link" placeholder="https://...">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_min_salary">Gaji Minimum</label>
                        <input class="input-field" type="text" data-mk="salary_min"
                            placeholder="cth: Rp 5.000.000" data-i18n-placeholder="mt_ph_min">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_max_salary">Gaji Maksimum</label>
                        <input class="input-field" type="text" data-mk="salary_max"
                            placeholder="cth: Rp 8.000.000" data-i18n-placeholder="mt_ph_max">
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
                        @include('master.modal-select', ['k' => 'status_id', 'type' => 'status'])
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_prio">Skala Prioritas</label>
                        @include('master.modal-select', ['k' => 'priority_id', 'type' => 'priority'])
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label>Dikirim ke</label>
                        @include('master.modal-select', ['k' => 'sent_to_id', 'type' => 'sent_to'])
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_deadline">Deadline Lowongan</label>
                        <input class="input-field" type="date" data-mk="deadline">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_date_applied">Tanggal Melamar</label>
                        <input class="input-field" type="date" data-mk="applied_at">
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
                        <input class="input-field" type="text" data-mk="recruiter_name"
                            placeholder="cth: Rina Hartono" data-i18n-placeholder="mt_ph_rec">
                    </div>
                    <div class="form-row" style="margin:0;">
                        <label data-i18n="lbl_contact">Kontak Recruiter</label>
                        <input class="input-field" type="text" data-mk="recruiter_contact"
                            placeholder="cth: rina@email.com" data-i18n-placeholder="mt_ph_contact">
                    </div>
                </div>
                <label style="margin-bottom:8px; font-weight:600; font-size:12px;" data-i18n="lbl_files">Kelengkapan
                    Berkas:</label>
                <div style="display:flex; gap:16px; flex-wrap:wrap; font-size:13px;">
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            data-mk="needs_cv" style="accent-color:var(--link-color);"> <span
                            data-i18n="chk_cv">Perlu CV</span></label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            data-mk="needs_portfolio" style="accent-color:var(--link-color);"> <span
                            data-i18n="chk_portfolio">Perlu
                            Portofolio</span></label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            data-mk="needs_cover" style="accent-color:var(--link-color);"> <span
                            data-i18n="chk_cover">Perlu Surat
                            Lamaran</span></label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox"
                            data-mk="needs_cert" style="accent-color:var(--link-color);"> <span
                            data-i18n="chk_cert">Perlu
                            Sertifikat</span></label>
                </div>
            </div>

            <div class="form-row">
                <label data-i18n="lbl_notes">Catatan Tambahan</label>
                <input class="input-field" type="text" data-mk="notes"
                    placeholder="cth: Syarat tambahan, max usia 27, dll...">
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

            // Hapus massal: id lowongan yang dicentang (bertahan antar halaman pagination)
            const selAll = document.getElementById('mt-select-all');
            const bulkBtn = document.getElementById('mt-bulk-delete');
            const bulkCount = document.getElementById('mt-bulk-count');
            const selected = new Set();
            let bulkBusy = false;
            const BULK_CHUNK = 500; // samakan dengan DeleteManyJobsRequest::MAX_IDS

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
                    t: 'select',
                    opsi: 8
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

            const OPSI_COLS = @json($optionColumns);
            const optionItems = (idx) => {
                const out = [];
                document.querySelectorAll(`#mt-opsi-body td[data-type="${OPSI_COLS[idx - 1]}"][data-id]`)
                    .forEach(td => {
                        const teks = (td.textContent || '').trim();
                        if (teks && !out.some(o => o.teks === teks)) out.push({
                            id: +td.dataset.id,
                            teks
                        });
                    });
                return out;
            };
            const optionsFor = (idx) => optionItems(idx).map(o => o.teks);
            const refreshSelects = () => {
                newRow.querySelectorAll('select[data-opsi]').forEach(sel => {
                    const cur = sel.value;
                    const items = optionItems(+sel.dataset.opsi);
                    const idOf = Object.fromEntries(items.map(o => [o.teks, o.id]));
                    const list = items.map(o => o.teks);
                    sel.innerHTML = '<option value="">-</option>' + list.map(v =>
                        `<option value="${esc(v)}" data-id="${idOf[v]}">${esc(v)}</option>`).join(
                        '');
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
                    '<td class="mt-sl mt-no"><label class="mt-sel"><input type="checkbox" class="mt-rowsel" aria-label="Pilih lowongan ini"><span class="mt-num"></span></label></td>' +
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
            const stageOfStatus = (id) => {
                const board = document.querySelector('.kb-board');
                try {
                    return JSON.parse(board.dataset.stages || '{}')[id] || null;
                } catch (e) {
                    return null;
                }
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
            const addCard = (tr, d, saved) => {
                const stage = stageOfStatus(saved && saved.status_id);
                const col = stage && document.querySelector('.kb-board .kanban-col[data-kb-stage="' + stage +
                    '"]');
                if (!col) return;
                const card = document.createElement('div');
                card.className = 'kanban-card';
                card.dataset.id = saved.id;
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
                decorateCard(card);
                bump(col, 1);
                notifyKanban();
            };
            const removeCard = (tr) => {
                const id = tr.dataset.id;
                if (!id) return;
                const card = document.querySelector('.kb-board .kanban-card[data-id="' + id + '"]');
                if (!card) return;
                const col = card.closest('.kanban-col');
                card.remove();
                bump(col, -1);
                notifyKanban();
            };

            /* ---------- lowongan baru dari modal "Form Lowongan Pekerjaan" ---------- */
            const modalEl = document.getElementById('master-form-modal');
            if (modalEl) modalEl.addEventListener('saka:job-created', (ev) => {
                const s = ev.detail.data;
                const L = ev.detail.labels || {};
                const d = {
                    found: s.found_at || '',
                    title: s.title,
                    company: s.company,
                    industry: L.industry_id || '',
                    loc: L.location_id || '',
                    work: L.work_system_id || '',
                    contract: L.contract_id || '',
                    smin: s.salary_min || '',
                    smax: s.salary_max || '',
                    source: L.source_id || '',
                    link: s.link || '',
                    deadline: s.deadline || '',
                    applied: s.applied_at || '',
                    sentTo: L.sent_to_id || '',
                    status: L.status_id || '',
                    prio: L.priority_id || '',
                    cv: s.needs_cv,
                    port: s.needs_portfolio,
                    cover: s.needs_cover,
                    cert: s.needs_cert,
                    recruiter: s.recruiter_name || '',
                    contact: s.recruiter_contact || '',
                    notes: s.notes || ''
                };
                const tr = buildRow(d);
                tr.dataset.id = s.id;
                rows.push(tr);
                addCard(tr, d, s);
                if (searchEl && state.q) {
                    searchEl.value = '';
                    state.q = '';
                }
                if (filterCount()) resetFilter(false);
                state.page = 1e9;
                render();
            });

            /* ---------- pindah kartu: menu "Pindah ke..." + drag and drop ---------- */
            const kbBoard = document.querySelector('.kb-board');
            const kbCols = () => Array.from(document.querySelectorAll('.kb-board .kanban-col'));
            const kbLabel = (col) => {
                const l = col.querySelector('.card-label');
                return l ? l.textContent.trim() : col.dataset.kbStage;
            };
            const syncRow = (saved) => {
                const tr = rows.find(r => r.dataset.id === String(saved.id));
                if (!tr) return;
                tr.children[15].innerHTML = statusBadge(saved.status_name);
                tr.children[13].textContent = fmtDate(saved.applied_at || '');
            };
            const moveCard = async (card, stage) => {
                const to = document.querySelector('.kb-board .kanban-col[data-kb-stage="' + stage + '"]');
                const from = card.closest('.kanban-col');
                if (!to || to === from || card.dataset.busy) return;
                card.dataset.busy = '1';
                card.style.opacity = '.55';
                try {
                    const res = await sakaApi('/jobs/' + card.dataset.id + '/status', 'PATCH', {
                        stage_key: stage
                    });
                    if (!res) return;
                    to.appendChild(card);
                    bump(from, -1);
                    bump(to, 1);
                    syncRow(res.data);
                    notifyKanban();
                } catch (err) {
                    const first = err && err.errors ? Object.values(err.errors)[0] : null;
                    sakaAlert.error({
                        title: sakaT('mt_err_save'),
                        message: (first && first[0]) || (err && err.status && err.message) || sakaT(
                            'mt_err_net')
                    });
                } finally {
                    delete card.dataset.busy;
                    card.style.opacity = '';
                }
            };
            const closeMenu = () => {
                document.querySelectorAll('.kb-menu').forEach(m => m.remove());
            };
            const openMenu = (card) => {
                closeMenu();
                const cur = card.closest('.kanban-col');
                const menu = document.createElement('div');
                menu.className = 'kb-menu';
                menu.style.cssText =
                    'position:absolute; top:36px; right:10px; z-index:20; min-width:150px; padding:6px; ' +
                    'background:var(--card-bg); border:1px solid var(--card-border); border-radius:12px; box-shadow:var(--card-shadow);';
                kbCols().forEach(col => {
                    if (col === cur) return;
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.textContent = kbLabel(col);
                    item.style.cssText =
                        'display:block; width:100%; text-align:left; background:none; border:0; ' +
                        'padding:6px 10px; border-radius:8px; font-size:12px; color:var(--text-main); cursor:pointer;';
                    item.addEventListener('click', (e) => {
                        e.stopPropagation();
                        closeMenu();
                        moveCard(card, col.dataset.kbStage);
                    });
                    menu.appendChild(item);
                });
                card.appendChild(menu);
                setTimeout(() => {
                    const off = (e) => {
                        if (!menu.contains(e.target)) {
                            closeMenu();
                            document.removeEventListener('click', off);
                        }
                    };
                    document.addEventListener('click', off);
                }, 0);
            };
            const decorateCard = (card) => {
                if (card.dataset.kbReady) return;
                card.dataset.kbReady = '1';
                card.draggable = true;
                card.style.position = 'relative';
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = '⋯';
                btn.setAttribute('aria-label', 'Pindah ke...');
                btn.style.cssText = 'position:absolute; top:8px; right:10px; background:none; border:0; ' +
                    'font-size:18px; line-height:1; color:var(--text-muted); cursor:pointer;';
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openMenu(card);
                });
                card.appendChild(btn);
                card.addEventListener('dragstart', (e) => {
                    closeMenu();
                    e.dataTransfer.setData('text/plain', card.dataset.id);
                    e.dataTransfer.effectAllowed = 'move';
                });
            };
            if (kbBoard) {
                kbBoard.querySelectorAll('.kanban-card').forEach(decorateCard);
                kbBoard.addEventListener('dragover', (e) => {
                    const col = e.target.closest('.kanban-col');
                    if (!col) return;
                    e.preventDefault();
                    col.style.outline = '2px dashed var(--pink-accent)';
                });
                kbBoard.addEventListener('dragleave', (e) => {
                    const col = e.target.closest('.kanban-col');
                    if (col && !col.contains(e.relatedTarget)) col.style.outline = '';
                });
                kbBoard.addEventListener('drop', (e) => {
                    const col = e.target.closest('.kanban-col');
                    if (!col) return;
                    e.preventDefault();
                    col.style.outline = '';
                    const id = e.dataTransfer.getData('text/plain');
                    const card = id && kbBoard.querySelector('.kanban-card[data-id="' + id + '"]');
                    if (card) moveCard(card, col.dataset.kbStage);
                });
            }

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
                    const num = r.querySelector('.mt-num');
                    if (num) num.textContent = i + 1;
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
                syncSelection(list);
            };

            /* ---------- hapus massal: pilih baris, pilih semua, hapus terpilih ---------- */
            const BULK_TEXT = {
                id: {
                    all: 'Pilih semua',
                    del: 'Hapus',
                    ariaAll: 'Pilih semua lowongan',
                    ariaRow: 'Pilih lowongan ini',
                    title: 'Hapus {n} lowongan?',
                    msg: '{n} lowongan terpilih akan dihapus dari Data Master. Riwayat statusnya tetap tersimpan.',
                    done: '{n} lowongan dihapus.'
                },
                en: {
                    all: 'Select all',
                    del: 'Delete',
                    ariaAll: 'Select all jobs',
                    ariaRow: 'Select this job',
                    title: 'Delete {n} jobs?',
                    msg: '{n} selected jobs will be removed from Master Data. Their status history is kept.',
                    done: '{n} jobs deleted.'
                }
            };
            const bt = (key, vars) => {
                const lang = (document.documentElement.getAttribute('lang') || 'id').slice(0, 2);
                let s = (BULK_TEXT[lang] || BULK_TEXT.id)[key];
                Object.keys(vars || {}).forEach(k => {
                    s = s.split('{' + k + '}').join(vars[k]);
                });
                return s;
            };
            const applyBulkLabels = () => {
                const a = document.getElementById('mt-selall-label');
                const d = document.getElementById('mt-bulk-label');
                if (a) a.textContent = bt('all');
                if (d) d.textContent = bt('del');
                if (selAll) selAll.setAttribute('aria-label', bt('ariaAll'));
                rows.forEach(r => {
                    const cb = r.querySelector('.mt-rowsel');
                    if (cb) cb.setAttribute('aria-label', bt('ariaRow'));
                });
            };
            // Samakan centang, sorotan baris, dan tombol dengan isi `selected`.
            // Baris yang tidak lagi lolos search/filter dilepas dari pilihan, supaya tidak ada yang terhapus tanpa terlihat.
            const syncSelection = (list) => {
                if (!selAll || !bulkBtn) return;
                const visible = new Set(list.map(r => r.dataset.id));
                selected.forEach(id => {
                    if (!visible.has(id)) selected.delete(id);
                });
                rows.forEach(r => {
                    const on = selected.has(r.dataset.id);
                    const cb = r.querySelector('.mt-rowsel');
                    if (cb) cb.checked = on;
                    r.classList.toggle('is-selected', on);
                });
                const n = selected.size;
                bulkBtn.hidden = n === 0;
                bulkCount.textContent = n;
                selAll.disabled = list.length === 0;
                selAll.checked = list.length > 0 && n === list.length;
                selAll.indeterminate = n > 0 && n < list.length;
            };
            const removeDeleted = (goneIds) => {
                const gone = new Set(goneIds.map(String));
                for (let i = rows.length - 1; i >= 0; i--) {
                    if (!gone.has(rows[i].dataset.id)) continue;
                    const card = document.querySelector('.kb-board .kanban-card[data-id="' + rows[i].dataset
                        .id + '"]');
                    if (card) {
                        bump(card.closest('.kanban-col'), -1);
                        card.remove();
                    }
                    rows[i].remove();
                    rows.splice(i, 1);
                }
                gone.forEach(id => selected.delete(id));
                notifyKanban();
                render();
            };

            tbody.addEventListener('change', (e) => {
                const cb = e.target;
                if (!cb.matches || !cb.matches('input.mt-rowsel')) return;
                const tr = cb.closest('tr');
                if (!tr || !tr.dataset.id) return;
                if (cb.checked) selected.add(tr.dataset.id);
                else selected.delete(tr.dataset.id);
                syncSelection(filtered());
            });
            if (selAll) selAll.addEventListener('change', () => {
                if (selAll.checked) filtered().forEach(r => selected.add(r.dataset.id));
                else selected.clear();
                syncSelection(filtered());
            });
            if (bulkBtn) bulkBtn.addEventListener('click', async () => {
                if (bulkBusy || !selected.size) return;
                const ids = Array.from(selected).map(Number);
                const ya = await sakaAlert.confirm({
                    title: bt('title', {
                        n: ids.length
                    }),
                    message: bt('msg', {
                        n: ids.length
                    }),
                    confirmText: sakaT('mt_del_yes')
                });
                if (!ya) return;
                bulkBusy = true;
                bulkBtn.disabled = true;
                const gone = [];
                let failed = false;
                try {
                    for (let i = 0; i < ids.length; i += BULK_CHUNK) {
                        const res = await sakaApi('/jobs', 'DELETE', {
                            ids: ids.slice(i, i + BULK_CHUNK)
                        });
                        if (!res) {
                            failed = true;
                            break;
                        } // sesi habis, sudah dialihkan ke login
                        gone.push(...res.data.deleted_ids);
                    }
                } catch (err) {
                    failed = true;
                    const first = err && err.errors ? Object.values(err.errors)[0] : null;
                    sakaAlert.error({
                        title: sakaT('mt_err_del'),
                        message: (first && first[0]) || (err && err.status && err.message) ||
                            sakaT('mt_err_net')
                    });
                } finally {
                    if (gone.length) removeDeleted(
                    gone); // yang sudah terhapus di server tetap hilang dari tabel
                    bulkBusy = false;
                    bulkBtn.disabled = false;
                }
                if (!failed) sakaAlert.success({
                    title: sakaT('mt_del_done'),
                    message: bt('done', {
                        n: gone.length
                    })
                });
            });
            document.addEventListener('saka:langchange', applyBulkLabels);

            /* ---------- simpan baris ---------- */
            let posting = false;
            const save = async () => {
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

                if (posting) return;
                const idOf = (k) => {
                    const o = els(k).selectedOptions && els(k).selectedOptions[0];
                    return o && o.dataset.id ? +o.dataset.id : null;
                };
                const num = (v) => {
                    const n = String(v || '').replace(/\D/g, '');
                    return n ? +n : null;
                };
                const statusId = idOf('status');
                if (!statusId) {
                    els('status').classList.add('is-invalid');
                    els('status').focus();
                    toast('Pilih status lamaran.', true);
                    return;
                }
                posting = true;
                let saved;
                try {
                    saved = await sakaApi('/jobs', 'POST', {
                        title: d.title,
                        company: d.company,
                        status_id: statusId,
                        industry_id: idOf('industry'),
                        location_id: idOf('loc'),
                        work_system_id: idOf('work'),
                        contract_id: idOf('contract'),
                        source_id: idOf('source'),
                        sent_to_id: idOf('sentTo'),
                        priority_id: idOf('prio'),
                        salary_min: num(d.smin),
                        salary_max: num(d.smax),
                        found_at: d.found || null,
                        deadline: d.deadline || null,
                        applied_at: d.applied || null,
                        link: d.link || null,
                        recruiter_name: d.recruiter || null,
                        recruiter_contact: d.contact || null,
                        needs_cv: d.cv,
                        needs_portfolio: d.port,
                        needs_cover: d.cover,
                        needs_cert: d.cert,
                        notes: d.notes || null
                    });
                } catch (err) {
                    const first = err && err.errors ? Object.values(err.errors)[0] : null;
                    sakaAlert.error({
                        title: sakaT('mt_err_save'),
                        message: (first && first[0]) || (err && err.status && err.message) || sakaT(
                            'mt_err_net')
                    });
                    return;
                } finally {
                    posting = false;
                }
                if (!saved) return;
                d.found = saved.data.found_at || d.found;
                d.applied = saved.data.applied_at || '';

                const tr = buildRow(d);
                tr.dataset.id = saved.data.id;
                rows.push(tr);
                addCard(tr, d, saved.data);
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

            tbody.addEventListener('click', async (e) => {
                const del = e.target.closest('.mt-del');
                if (!del) return;
                const tr = del.closest('tr');
                if (!tr || tr === newRow || tr.dataset.busy) return;
                const ya = await sakaAlert.confirm({
                    title: sakaT('mt_delrow_title'),
                    message: sakaT('mt_delrow_msg'),
                    confirmText: sakaT('mt_del_yes')
                });
                if (!ya) return;
                tr.dataset.busy = '1';
                try {
                    if (tr.dataset.id) {
                        const res = await sakaApi('/jobs/' + tr.dataset.id, 'DELETE');
                        if (!res) return;
                    }
                    const i = rows.indexOf(tr);
                    if (i > -1) rows.splice(i, 1);
                    removeCard(tr);
                    render();
                    sakaAlert.success({
                        title: sakaT('mt_del_done'),
                        message: sakaT('mt_delrow_done')
                    });
                } catch (err) {
                    sakaAlert.error({
                        title: sakaT('mt_err_del'),
                        message: (err && err.status && err.message) || sakaT('mt_err_net')
                    });
                } finally {
                    delete tr.dataset.busy;
                }
            });
            /* ---------- edit sel langsung di tabel Data: klik sel, Enter/pindah fokus = simpan, Esc = batal ---------- */
            const CELL = {
                1: {
                    f: 'found_at',
                    t: 'date'
                },
                2: {
                    f: 'title',
                    t: 'text'
                },
                3: {
                    f: 'company',
                    t: 'text'
                },
                4: {
                    f: 'industry_id',
                    t: 'opt',
                    o: 1
                },
                5: {
                    f: 'location_id',
                    t: 'opt',
                    o: 8
                },
                6: {
                    f: 'work_system_id',
                    t: 'opt',
                    o: 2
                },
                7: {
                    f: 'contract_id',
                    t: 'opt',
                    o: 3
                },
                8: {
                    f: 'salary_min',
                    t: 'num'
                },
                9: {
                    f: 'salary_max',
                    t: 'num'
                },
                10: {
                    f: 'source_id',
                    t: 'opt',
                    o: 4
                },
                11: {
                    f: 'link',
                    t: 'text'
                },
                12: {
                    f: 'deadline',
                    t: 'date'
                },
                13: {
                    f: 'applied_at',
                    t: 'date'
                },
                14: {
                    f: 'sent_to_id',
                    t: 'opt',
                    o: 5
                },
                15: {
                    f: 'status_id',
                    t: 'opt',
                    o: 6
                },
                16: {
                    f: 'priority_id',
                    t: 'opt',
                    o: 7
                },
                21: {
                    f: 'recruiter_name',
                    t: 'text'
                },
                22: {
                    f: 'recruiter_contact',
                    t: 'text'
                },
                23: {
                    f: 'notes',
                    t: 'text'
                }
            };
            const REQUIRED = ['title', 'company', 'status_id'];
            const textToIso = (txt) => {
                const m = String(txt).trim().match(/^(\d{1,2})\s+([A-Za-z]{3})\s+(\d{4})$/);
                if (!m) return '';
                const mo = BULAN.findIndex(b => b.toLowerCase() === m[2].toLowerCase());
                return mo < 0 ? '' : m[3] + '-' + String(mo + 1).padStart(2, '0') + '-' + m[1].padStart(2, '0');
            };
            const placeCard = (id, stage) => {
                const card = document.querySelector('.kb-board .kanban-card[data-id="' + id + '"]');
                const to = stage && document.querySelector('.kb-board .kanban-col[data-kb-stage="' + stage +
                    '"]');
                if (!card || !to) return;
                const from = card.closest('.kanban-col');
                if (from === to) return;
                to.appendChild(card);
                bump(from, -1);
                bump(to, 1);
                notifyKanban();
            };
            const refreshCard = (tr) => {
                const card = document.querySelector('.kb-board .kanban-card[data-id="' + tr.dataset.id + '"]');
                if (!card) return;
                const txt = (i) => {
                    const v = tr.children[i].textContent.trim();
                    return v === '-' ? '' : v;
                };
                const company = card.querySelector('b');
                const title = card.querySelector('.card-subtext');
                const box = card.querySelector('div[style*="flex-wrap"]');
                if (company) company.textContent = txt(3);
                if (title) title.textContent = txt(2);
                if (box) {
                    box.innerHTML = '';
                    const loc = txt(5);
                    const src = txt(10);
                    if (loc) {
                        const s = document.createElement('span');
                        s.className = 'kanban-pill';
                        const k = {
                            bandung: 'loc_bandung',
                            jakarta: 'loc_jakarta',
                            remote: 'loc_remote'
                        } [loc.toLowerCase()];
                        if (k) s.setAttribute('data-i18n', k);
                        s.textContent = loc;
                        box.appendChild(s);
                    }
                    if (src) {
                        const s = document.createElement('span');
                        s.className = 'kanban-pill';
                        s.textContent = src;
                        box.appendChild(s);
                    }
                }
                notifyKanban();
            };
            const startCellEdit = (tr, td, cfg) => {
                const items = cfg.t === 'opt' ? optionItems(cfg.o) : [];
                const html = td.innerHTML;
                const shown = td.textContent.replace(/\s+/g, ' ').trim();
                const a = td.querySelector('a');
                let cur;
                if (cfg.t === 'opt') {
                    const it = items.find(o => o.teks === shown);
                    cur = it ? String(it.id) : '';
                } else if (cfg.t === 'num') cur = shown.replace(/\D/g, '');
                else if (cfg.t === 'date') cur = textToIso(shown);
                else if (cfg.f === 'link') cur = a ? a.getAttribute('href') : '';
                else cur = shown === '-' ? '' : shown;

                let el;
                if (cfg.t === 'opt') {
                    el = document.createElement('select');
                    const base = cfg.f === 'status_id' ? '' : '<option value="">-</option>';
                    el.innerHTML = base + items.map(o => `<option value="${o.id}">${esc(o.teks)}</option>`)
                        .join('');
                    el.value = cur;
                } else {
                    el = document.createElement('input');
                    el.type = cfg.t === 'date' ? 'date' : 'text';
                    if (cfg.t === 'num') el.inputMode = 'numeric';
                    el.value = cur;
                }
                el.className = 'mt-in mt-edit';
                const conv = (s) => {
                    if (cfg.t === 'num') {
                        const d = s.replace(/\D/g, '');
                        return d === '' ? null : Number(d);
                    }
                    if (cfg.t === 'opt') return s === '' ? null : Number(s);
                    return s === '' ? null : s;
                };
                td.innerHTML = '';
                td.appendChild(el);
                el.focus();

                let finished = false;
                const restore = () => {
                    td.innerHTML = html;
                };
                const finish = async (save) => {
                    if (finished) return;
                    finished = true;
                    if (!save) {
                        restore();
                        return;
                    }
                    const raw = el.value.trim();
                    const val = conv(raw);
                    if (val === conv(cur)) {
                        restore();
                        return;
                    }
                    if (val === null && REQUIRED.includes(cfg.f)) {
                        restore();
                        sakaAlert.error({
                            title: sakaT('mt_err_save'),
                            message: 'Kolom ini wajib diisi.'
                        });
                        return;
                    }
                    const label = cfg.t === 'opt' && raw !== '' ? el.options[el.selectedIndex].text :
                    '';
                    tr.dataset.busy = '1';
                    td.style.opacity = '.55';
                    try {
                        const res = await sakaApi('/jobs/' + tr.dataset.id, 'PATCH', {
                            [cfg.f]: val
                        });
                        if (!res) {
                            restore();
                            return;
                        }
                        const s = res.data;
                        const f = cfg.f;
                        if (f === 'title') td.innerHTML = '<b>' + esc(s.title) + '</b>';
                        else if (f === 'link') td.innerHTML = s.link ?
                            `<a class="mt-link" href="${esc(s.link)}" target="_blank" rel="noopener">${esc(s.link.replace(/^https?:\/\//, ''))}</a>` :
                            '-';
                        else if (f === 'notes') {
                            td.textContent = s.notes || '-';
                            td.title = s.notes || '';
                        } else if (cfg.t === 'num') td.textContent = fmtRp(s[f] || '');
                        else if (cfg.t === 'date') td.textContent = fmtDate(s[f] || '');
                        else if (f === 'status_id') td.innerHTML = statusBadge(label);
                        else if (f === 'priority_id') td.innerHTML = prioBadge(label);
                        else if (cfg.t === 'opt') td.textContent = label || '-';
                        else td.textContent = s[f] || '-';

                        if (f === 'status_id') {
                            tr.children[13].textContent = fmtDate(s.applied_at || '');
                            placeCard(tr.dataset.id, stageOfStatus(s.status_id));
                        }
                        if (['title', 'company', 'location_id', 'source_id'].includes(f)) refreshCard(
                            tr);
                    } catch (err) {
                        restore();
                        const first = err && err.errors ? Object.values(err.errors)[0] : null;
                        sakaAlert.error({
                            title: sakaT('mt_err_save'),
                            message: (first && first[0]) || (err && err.status && err
                                .message) || sakaT('mt_err_net')
                        });
                    } finally {
                        delete tr.dataset.busy;
                        td.style.opacity = '';
                    }
                };
                el.addEventListener('blur', () => finish(true));
                if (cfg.t === 'opt') el.addEventListener('change', () => el.blur());
                el.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        el.blur();
                    } else if (e.key === 'Escape') {
                        e.preventDefault();
                        finish(false);
                    }
                });
            };
            tbody.addEventListener('click', (e) => {
                if (e.target.closest('a, input, select, button')) return;
                const td = e.target.closest('td');
                const tr = td && td.parentElement;
                if (!tr || !tr.dataset.id || tr.dataset.busy) return;
                if (tr.classList.contains('mt-newrow') || tr.classList.contains('mt-addrow')) return;
                const cfg = CELL[Array.prototype.indexOf.call(tr.children, td)];
                if (!cfg || td.querySelector('.mt-edit')) return;
                startCellEdit(tr, td, cfg);
            });

            /* ---------- centang berkas (CV/Portofolio/Surat/Sertifikat): simpan per klik ---------- */
            const CHK_FIELDS = ['needs_cv', 'needs_portfolio', 'needs_cover', 'needs_cert'];
            tbody.addEventListener('change', async (e) => {
                const el = e.target;
                if (!el.matches || !el.matches('input.mt-check')) return;
                const tr = el.closest('tr');
                if (!tr || !tr.dataset.id) return;
                const field = CHK_FIELDS[Array.from(tr.querySelectorAll('input.mt-check')).indexOf(el)];
                if (!field) return;
                const want = el.checked;
                el.disabled = true;
                try {
                    const res = await sakaApi('/jobs/' + tr.dataset.id, 'PATCH', {
                        [field]: want
                    });
                    if (!res) el.checked = !want;
                } catch (err) {
                    el.checked = !want;
                    sakaAlert.error({
                        title: sakaT('mt_err_save'),
                        message: (err && err.status && err.message) || sakaT('mt_err_net')
                    });
                } finally {
                    el.disabled = false;
                }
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

            /* ---------- TAB OPSI: sel diedit langsung, simpan dan hapus lewat server ---------- */
            (function setupOpsiSheet() {
                const oTable = document.getElementById('mt-opsi-table');
                const oBody = document.getElementById('mt-opsi-body');
                const oAdd = document.getElementById('mt-opsi-addrow');
                if (!oTable || !oBody || !oAdd) return;
                const oWrap = oTable.closest('.mt-wrap');
                const oHeads = Array.from(oTable.querySelectorAll('thead th')).map(th => th.textContent.trim());
                const COLS = @json($optionColumns);
                const STAGES = @json(__('master.stages'));
                const endpoint = (type, id) => (type === 'status' ? '/statuses' : '/options') + (id ? '/' + id :
                    '');
                const errText = (err) => {
                    if (err && err.errors) {
                        const first = Object.values(err.errors)[0];
                        if (first && first[0]) return first[0];
                    }
                    return (err && err.status && err.message) ? err.message : sakaT('mt_err_net');
                };
                const busy = new WeakSet();
                let saving = false;

                /* ---------- sel: teks bisa diedit + tombol hapus ---------- */
                const cellText = (td) => {
                    const s = td.querySelector('.mt-ctext');
                    return (s ? s.textContent : td.textContent).replace(/\s+/g, ' ').trim();
                };
                const delBtn = () =>
                    `<button type="button" class="mt-celldel" aria-label="${esc(sakaT('mt_aria_delcell'))}" data-i18n-aria="mt_aria_delcell">${TRASH}</button>`;
                const paint = (td) => {
                    const filled = !!td.dataset.id;
                    const editable = filled || td.dataset.type !==
                    'status'; // status baru hanya dari baris input
                    td.innerHTML =
                        `<span class="mt-ctext" contenteditable="${editable ? 'true' : 'false'}" spellcheck="false">${esc(cellText(td))}</span>` +
                        (filled ? delBtn() : '');
                };
                const fill = (td, data) => {
                    td.dataset.id = data.id;
                    if (td.dataset.type === 'status') td.dataset.stage = data.stage_key;
                    td.textContent = data.value !== undefined ? data.value : data.name;
                    paint(td);
                };
                const clear = (td) => {
                    delete td.dataset.id;
                    delete td.dataset.stage;
                    td.textContent = '';
                    paint(td);
                };
                const renumber = () => {
                    let n = 0;
                    Array.from(oBody.children).forEach(tr => {
                        if (tr !== oAdd && tr !== oNew) tr.firstElementChild.textContent = ++n;
                    });
                };
                const makeRow = () => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = '<td class="mt-sl mt-no"></td>' +
                        COLS.map(t => `<td data-type="${t}"></td>`).join('') +
                        '<td class="mt-sr"></td>';
                    tr.querySelectorAll('td[data-type]').forEach(paint);
                    oBody.insertBefore(tr, oAdd);
                    renumber();
                    return tr;
                };
                const slotFor = (type) =>
                    oBody.querySelector(`td[data-type="${type}"]:not([data-id])`) ||
                    makeRow().querySelector(`td[data-type="${type}"]`);

                /* ---------- baris input (tambah opsi / status baru) ---------- */
                const oNew = document.createElement('tr');
                oNew.className = 'mt-newrow';
                oNew.hidden = true;
                const stageSel =
                    `<select class="mt-in mt-stage" aria-label="${esc(sakaT('mt_stage_label'))}">` +
                    `<option value="">${esc(sakaT('mt_stage_ph'))}</option>` +
                    Object.keys(STAGES).map(k => `<option value="${k}">${esc(STAGES[k])}</option>`).join('') +
                    '</select>';
                let cells = '<td class="mt-sl mt-no mt-add" title="Opsi baru">+</td>';
                COLS.forEach((type, i) => {
                    const head = oHeads[i + 1] || type;
                    cells +=
                        `<td><input class="mt-in" type="text" data-type="${type}" placeholder="${esc(head)}" autocomplete="off" aria-label="${esc(head)}">${type === 'status' ? stageSel : ''}</td>`;
                });
                cells +=
                    '<td class="mt-sr"><div class="mt-act"><button type="button" class="mt-addbtn" data-act="save" title="Simpan opsi (Enter)" aria-label="Simpan opsi">\u2713</button>' +
                    '<button type="button" class="mt-cancelbtn" data-act="cancel" title="Tutup (Esc)" aria-label="Tutup baris input">\u2715</button></div></td>';
                oNew.innerHTML = cells;
                oBody.appendChild(oNew);
                oBody.querySelectorAll('td[data-type]').forEach(paint);

                const inputs = () => Array.from(oNew.querySelectorAll('input'));
                const stageEl = () => oNew.querySelector('select.mt-stage');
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

                const save = async () => {
                    if (saving) return;
                    const entries = inputs()
                        .map(el => ({
                            type: el.dataset.type,
                            value: el.value.replace(/\s+/g, ' ').trim(),
                            el
                        }))
                        .filter(x => x.value);
                    if (!entries.length) {
                        inputs().forEach(el => el.classList.add('is-invalid'));
                        inputs()[0].focus();
                        toast(sakaT('mt_toast_opt_empty'), true);
                        return;
                    }
                    const stage = stageEl();
                    if (entries.some(x => x.type === 'status') && !stage.value) {
                        stage.classList.add('is-invalid');
                        stage.focus();
                        toast(sakaT('mt_toast_stage'), true);
                        return;
                    }
                    saving = true;
                    let ok = 0;
                    try {
                        for (const x of entries) {
                            try {
                                const body = x.type === 'status' ?
                                    {
                                        name: x.value,
                                        stage_key: stage.value
                                    } :
                                    {
                                        type: x.type,
                                        value: x.value
                                    };
                                const res = await sakaApi(endpoint(x.type), 'POST', body);
                                if (!res) return;
                                fill(slotFor(x.type), res.data);
                                x.el.value = '';
                                x.el.classList.remove('is-invalid');
                                if (x.type === 'status') stage.value = '';
                                ok++;
                            } catch (err) {
                                x.el.classList.add('is-invalid');
                                x.el.focus();
                                sakaAlert.error({
                                    title: sakaT('mt_err_save'),
                                    message: errText(err)
                                });
                                break;
                            }
                        }
                    } finally {
                        saving = false;
                    }
                    if (ok) {
                        refreshSelects(); // dropdown di tab Data ikut update
                        oWrap.scrollTop = oWrap.scrollHeight;
                        toast(sakaT('mt_toast_opt_saved', {
                            n: ok
                        }));
                    }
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

                /* ---------- edit sel langsung: PATCH (sel berisi) / POST (sel kosong) ---------- */
                const commit = async (s) => {
                    const td = s.closest('td');
                    if (!td) return;
                    const type = td.dataset.type;
                    const id = td.dataset.id;
                    const orig = s.dataset.orig || '';
                    const text = s.textContent.replace(/\s+/g, ' ').trim();
                    if (text === orig || !text || busy.has(td)) {
                        s.textContent = orig;
                        return;
                    }
                    busy.add(td);
                    try {
                        const res = id ?
                            await sakaApi(endpoint(type, id), 'PATCH', type === 'status' ? {
                                name: text
                            } : {
                                value: text
                            }) :
                            await sakaApi(endpoint(type), 'POST', {
                                type,
                                value: text
                            });
                        if (!res) return;
                        fill(td, res.data);
                        refreshSelects();
                        toast(id ? sakaT('mt_toast_opt_upd') : sakaT('mt_toast_opt_saved', {
                            n: 1
                        }));
                    } catch (err) {
                        s.textContent = orig;
                        sakaAlert.error({
                            title: sakaT('mt_err_save'),
                            message: errText(err)
                        });
                    } finally {
                        busy.delete(td);
                    }
                };
                oBody.addEventListener('focusin', (e) => {
                    const s = e.target.closest('.mt-ctext');
                    if (s) s.dataset.orig = s.textContent.replace(/\s+/g, ' ').trim();
                });
                oBody.addEventListener('focusout', (e) => {
                    const s = e.target.closest('.mt-ctext');
                    if (s) commit(s);
                });
                oBody.addEventListener('keydown', (e) => {
                    const s = e.target.closest('.mt-ctext');
                    if (!s) return;
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        s.blur();
                    } else if (e.key === 'Escape') {
                        e.preventDefault();
                        e.stopPropagation();
                        s.textContent = s.dataset.orig || '';
                        s.blur();
                    }
                });
                oBody.addEventListener('paste', (e) => {
                    if (!e.target.closest('.mt-ctext')) return;
                    e.preventDefault();
                    const t = (e.clipboardData || window.clipboardData).getData('text').replace(/\s+/g,
                        ' ');
                    document.execCommand('insertText', false, t);
                });

                /* ---------- hapus per sel (konfirmasi sakaAlert, hasil: dihapus / diarsipkan) ---------- */
                oBody.addEventListener('click', async (e) => {
                    const btn = e.target.closest('.mt-celldel');
                    if (!btn) return;
                    const td = btn.closest('td');
                    const id = td.dataset.id;
                    const type = td.dataset.type;
                    if (!id || busy.has(td)) return;
                    const ya = await sakaAlert.confirm({
                        title: sakaT('mt_del_title'),
                        message: sakaT('mt_del_msg', {
                            name: cellText(td)
                        }),
                        confirmText: sakaT('mt_del_yes')
                    });
                    if (!ya) return;
                    busy.add(td);
                    try {
                        const res = await sakaApi(endpoint(type, id), 'DELETE');
                        if (!res) return;
                        const tr = td.closest('tr');
                        clear(td); // dikosongkan di tempat, kolom tidak bergeser
                        if (!tr.querySelector('td[data-id]')) {
                            tr.remove();
                            renumber();
                        }
                        refreshSelects();
                        sakaAlert.success({
                            title: res.data.result === 'archived' ? sakaT(
                                'mt_del_archived') : sakaT('mt_del_done'),
                            message: res.message
                        });
                    } catch (err) {
                        sakaAlert.error({
                            title: sakaT('mt_err_del'),
                            message: errText(err)
                        });
                    } finally {
                        busy.delete(td);
                    }
                });
            })();



            tbody.appendChild(addRow); // urutan paling bawah: [klik untuk menambah] -> [baris input]
            tbody.appendChild(newRow);
            newRow.hidden = true; // awalnya tertutup; terbuka setelah baris diklik
            resetNewRow();
            applyBulkLabels();
            render();
        });
    </script>
</body>

</html>
