{{--
    resources/views/components/sidebar.blade.php
    Sidebar SAKA: dua mode dalam satu komponen
      - Makro : panel lengkap (logo, menu berlabel, kartu aksi, profil)
      - Mikro : rail ikon saja (tooltip muncul saat hover)
    Mode disimpan di localStorage ('saka_sidebar_collapsed') dan dikontrol oleh setupSidebar() di app.js.
    Sidebar ini PERMANEN: pindah halaman lewat PJAX (app.js) hanya mengganti isi halaman, sidebar tidak dibongkar.
    Syarat: @include sidebar ini di SEMUA halaman ber-sidebar dengan posisi/struktur layout yang sama.
    Keluar (logout) berupa form POST + CSRF, BUKAN link: jangan diubah jadi <a>.
    Sidebar hanya dipakai di halaman yang sudah di balik middleware auth, jadi user selalu ada.

--}}
@php
    $sbUser = auth()->user();
    $sbName = $sbUser->name;
    $sbEmail = $sbUser->email;
    $sbInitial = strtoupper(mb_substr($sbName, 0, 1));
    $sbAvatar = $sbUser->avatar_url;

    // Ikon (stroke 2, 24x24)
    $ico = [
        'dashboard' =>
            '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'master' =>
            '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.66 3.58 3 8 3s8-1.34 8-3V5"/><path d="M4 11v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.58-7 8-7s8 3 8 7"/>',
        'logout' =>
            '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
    ];

    $mainNav = [
        [
            'href' => '/dashboard',
            'key' => 'sb_dashboard',
            'label' => 'Dashboard',
            'icon' => 'dashboard',
            'active' => request()->is('dashboard*'),
        ],
        [
            'href' => '/master',
            'key' => 'sb_master',
            'label' => 'Data Master',
            'icon' => 'master',
            'active' => request()->is('master*'),
        ],
    ];
@endphp

<aside id="app-sidebar" class="sb" aria-label="Navigasi utama">

    {{-- Header: logo pink "!!" = tombol makro/mikro, klik untuk buka/tutup --}}
    <div class="sb-head">
        <button type="button" class="sb-logo" data-sidebar-toggle aria-expanded="true" data-i18n-aria="sb_toggle"
            data-i18n-tip="sb_expand" data-tip="Perluas / ciutkan" aria-label="Ubah ukuran sidebar">!!</button>
        <span class="sb-brand-name sb-fade">Saya Akan <b>Kerja!</b></span>
    </div>

    <div class="sb-scroll">
        {{-- MAIN --}}
        <div class="sb-section"><span data-i18n="sb_main">Menu Utama</span></div>
        <nav class="sb-nav">
            @foreach ($mainNav as $item)
                <a href="{{ $item['href'] }}" class="sb-item {{ $item['active'] ? 'is-active' : '' }}"
                    @if ($item['active']) aria-current="page" @endif data-tip="{{ $item['label'] }}"
                    data-i18n-tip="{{ $item['key'] }}" data-i18n-aria="{{ $item['key'] }}"
                    aria-label="{{ $item['label'] }}">
                    <svg class="sb-ico" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">{!! $ico[$item['icon']] !!}</svg>
                    <span class="sb-label sb-fade" data-i18n="{{ $item['key'] }}">{{ $item['label'] }}</span>
                    @if (!empty($item['badge']))
                        <span class="sb-badge">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Kartu aksi (hanya mode makro) --}}
    <div class="sb-promo">
        <div class="sb-promo-title" data-i18n="sb_promo_title">Tambah Lowongan</div>
        <p class="sb-promo-desc" data-i18n="sb_promo_desc">Catat lowongan baru atau upload gambar poster untuk diekstrak
            otomatis.</p>
        <a href="/master" class="sb-promo-btn" data-i18n="sb_promo_btn">Buka Data Master</a>
    </div>

    {{-- Footer: profil pengguna + keluar --}}
    <div class="sb-foot">
        <a href="{{ route('profile.edit', absolute: false) }}" class="sb-user {{ request()->is('profile*') ? 'is-active' : '' }}"
            data-tip="{{ $sbName }}" aria-label="{{ $sbName }}">
            <span class="sb-avatar{{ $sbAvatar ? ' has-photo' : '' }}" @if ($sbAvatar) style="--avatar-url: url('{{ $sbAvatar }}')" @endif>{{ $sbInitial }}</span>
            <span class="sb-user-text sb-fade">
                <span class="sb-user-name">{{ $sbName }}</span>
                <span class="sb-user-mail">{{ $sbEmail }}</span>
            </span>
            <svg class="sb-user-chev sb-fade" width="16" height="16" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
        </a>
        {{-- Form POST biasa (bukan link) agar tidak dicegat PJAX dan terlindungi CSRF --}}
        <form method="POST" action="{{ route('logout', absolute: false) }}" class="sb-logout-form"
            data-pjax="off">
            @csrf
            <button type="submit" class="sb-item sb-item--logout" data-tip="Keluar" data-i18n-tip="sb_logout"
                data-i18n-aria="sb_logout" aria-label="Keluar">
                <svg class="sb-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">{!! $ico['logout'] !!}</svg>
                <span class="sb-label sb-fade" data-i18n="sb_logout">Keluar</span>
            </button>
        </form>
    </div>
</aside>
<script>
    /* Terapkan mode mikro sebelum paint agar tidak ada lompatan lebar saat pindah halaman */
    /* Preferensi tersimpan di server: dipakai untuk simpan klik toggle, dan mengisi perangkat baru */
    window.sakaPrefUrl = @json(route('profile.preferences.update'));
    window.sakaCsrf = @json(csrf_token());
    try {
        if (!localStorage.getItem('saka_theme')) localStorage.setItem('saka_theme', @json($sbUser->theme));
        if (!localStorage.getItem('saka_lang')) localStorage.setItem('saka_lang', @json($sbUser->locale));
    } catch (e) {}
    try {
        if (localStorage.getItem('saka_sidebar_collapsed') === 'true') {
            document.getElementById('app-sidebar').classList.add('is-micro');
        }
    } catch (e) {}
</script>