<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - SAKA (Saya Akan Kerja)</title>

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

    <meta name="csrf-token" content="{{ csrf_token() }}">


    <!-- Vite CSS & JS -->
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
                style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:16px; flex-wrap:wrap; gap:16px;">
                <div>
                    <div class="card-label" data-i18n="profile_label">Profil</div>
                    <h1 style="font-size:36px; margin-top:6px; margin-bottom:0; font-weight:800; line-height:1.1;">
                        <span data-i18n="profile_title_1">akun</span>
                        <em style="font-family:'Instrument Serif',serif; font-style:italic; font-weight:400; color:var(--pink-accent);"
                            data-i18n="profile_title_2">kamu.</em>
                    </h1>
                </div>
            </div>

            <!-- Profile Content Grid -->
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; align-items:stretch;">

                <!-- Card 1: Informasi Akun -->
                <div class="auth-card-box hover-lift"
                    style="padding:28px; display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <div style="display:flex; gap:16px; align-items:center; margin-bottom:24px;">
                            {{-- Foto profil: klik untuk ganti. Opsional kirim ke server: isi data-upload-url (POST, field "avatar") --}}
                            <button type="button" class="avatar-edit" data-avatar-pick data-upload-url="{{ route('profile.avatar.store') }}" data-destroy-url="{{ route('profile.avatar.destroy') }}"
                                title="Ganti foto profil" aria-label="Ganti foto profil" data-i18n-title="avatar_change"
                                data-i18n-aria="avatar_change">
                                <span class="avatar-edit-face{{ $user->avatar_url ? ' has-photo' : '' }}" data-avatar data-profile-initial @if ($user->avatar_url) style="--avatar-url: url('{{ $user->avatar_url }}')" @endif>{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                                <span class="avatar-edit-badge" aria-hidden="true">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path
                                            d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z">
                                        </path>
                                        <circle cx="12" cy="13" r="4"></circle>
                                    </svg>
                                </span>
                            </button>
                            <input type="file" data-avatar-input accept="image/png,image/jpeg,image/webp" hidden>
                            <div>
                                <h2 style="font-size:18px; font-weight:800; margin:0;" data-profile-name>{{ $user->name }}</h2>
                                <p class="card-subtext" style="margin:0;" data-profile-email>{{ $user->email }}</p>
                                <button type="button" class="avatar-remove" data-avatar-remove @unless ($user->avatar_url) hidden @endunless
                                    data-i18n="avatar_remove">Hapus foto</button>
                            </div>
                        </div>
                        <p class="avatar-msg" data-avatar-msg aria-live="polite"></p>

                        <div class="form-row">
                            <label data-i18n="lbl_username">Username</label>
                            <input class="input-field" type="text" id="profile-name" name="name" value="{{ $user->name }}" maxlength="255" autocomplete="name">
                        </div>
                        <div class="form-row">
                            <label data-i18n="lbl_email">Email</label>
                            <input class="input-field" type="email" id="profile-email" value="{{ $user->email }}" disabled>
                        </div>
                    </div>
                    <button class="btn-main-auth" id="btn-save-profile" type="button" data-update-url="{{ route('profile.update', absolute: false) }}" style="margin-top:16px;" data-i18n="btn_save_profile">Simpan</button>
                </div>

                <!-- Card 2: Keamanan & Reset Password (Konsep Baru) -->
                <div class="auth-card-box hover-lift"
                    style="padding:28px; display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <h2 style="font-size:18px; font-weight:800; margin-bottom:12px;" data-i18n="title_change_pass">
                            Keamanan Password</h2>
                        <p class="card-subtext" style="line-height:1.6; margin-bottom:20px;"
                            data-i18n="desc_reset_pass">
                            Demi keamanan akun, password tidak diubah langsung di halaman ini. Klik tombol di bawah
                            untuk mengirimkan tautan pemulihan dan instruksi reset password langsung ke email terdaftar
                            kamu.
                        </p>
                    </div>

                    <div
                        style="background:var(--pill-bg); padding:14px 16px; border-radius:14px; border:1px dashed var(--card-border); margin-bottom:16px;">
                        <div style="font-size:12px; font-weight:600; color:var(--text-main);">📧 <span data-profile-email>{{ $user->email }}</span></div>
                        <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"
                            data-i18n="desc_email_target">Tautan akan dikirim ke alamat email ini.</div>
                    </div>

                    <button id="btn-send-reset-link" class="btn-outline-auth"
                        style="width:100%; height:46px; border-color:var(--link-color); color:var(--link-color);"
                        data-i18n="btn_send_reset">Kirim Tautan Reset Password</button>
                </div>

                <!-- Card 3: Pengaturan Tampilan & Bahasa -->
                <div class="auth-card-box hover-lift" style="padding:28px; height:auto; grid-column: span 2;">
                    <h2 style="font-size:18px; font-weight:800; margin-bottom:16px;" data-i18n="title_appearance">
                        Tampilan & Bahasa</h2>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; align-items:center;">

                        <!-- Toggle Bahasa: ID / EN -->
                        <div>
                            <p class="card-subtext" style="margin-bottom:8px; font-weight:600;"
                                data-i18n="lbl_lang_pref">Bahasa</p>
                            <div class="seg-switch" id="profile-lang-switch">
                                <span class="on" data-lang="id">ID</span>
                                <span data-lang="en">EN</span>
                            </div>
                        </div>

                        <!-- Toggle Tema: Ikon Matahari & Bulan -->
                        <div>
                            <p class="card-subtext" style="margin-bottom:8px; font-weight:600;"
                                data-i18n="lbl_theme_pref">Tema</p>
                            <div class="seg-switch" id="profile-theme-switch">
                                <span id="profile-theme-light" class="on" title="Mode Terang"
                                    data-i18n-title="title_light"
                                    style="display:flex; align-items:center; justify-content:center; padding:6px 12px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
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
                                <span id="profile-theme-dark" title="Mode Gelap" data-i18n-title="title_dark"
                                    style="display:flex; align-items:center; justify-content:center; padding:6px 12px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                    </svg>
                                </span>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

        </main>
    </div>

    <!-- Script Interaktif Tombol Reset Password -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnReset = document.getElementById('btn-send-reset-link');
            if (!btnReset) return;
            const msg = {
                id: 'Tautan reset password berhasil dikirim ke email nadia@email.com. Silakan periksa inbox atau folder spam Anda.',
                en: 'A password reset link has been sent to nadia@email.com. Please check your inbox or spam folder.'
            };
            btnReset.addEventListener('click', () => {
                const lang = localStorage.getItem('saka_lang') === 'en' ? 'en' : 'id';
                alert(msg[lang]);
            });
        });
    </script>
</body>

</html>
