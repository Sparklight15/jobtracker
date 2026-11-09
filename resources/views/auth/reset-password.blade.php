<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n-title-key="au_title_reset">Reset Password - SAKA (Saya Akan Kerja)</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style"
        href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Instrument+Serif:ital@0;1&family=Poppins:wght@400;500;600;700;800&display=swap"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Instrument+Serif:ital@0;1&family=Poppins:wght@400;500;600;700;800&display=swap">
    </noscript>

    <!-- Terapkan tema tersimpan sebelum render (cegah kedip putih di dark mode) -->
    <script>
        try {
            var t = localStorage.getItem('saka_theme');
            var l = localStorage.getItem('saka_lang');
            document.documentElement.setAttribute('data-theme', t === 'dark' ? 'dark' : 'light');
            document.documentElement.setAttribute('lang', l === 'en' ? 'en' : 'id');
        } catch (e) {}
    </script>

    <!-- Vite CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    @php
        // Token & email datang dari link di email reset: /reset-password/{token}?email=...
        // Sesuaikan dua baris ini kalau route/controller-mu mengirimnya dengan nama lain.
        $resetToken = $token ?? request()->route('token');
        $resetEmail = old('email', $email ?? request('email'));
    @endphp

    {{-- .login-page-wrapper dipakai app.js untuk efek fade saat pindah halaman --}}
    <div class="login-page-wrapper ln-stage">
        <div class="ln-layout">

            <!-- Kiri: form password baru -->
            <form class="ln-form" action="/reset-password" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $resetToken }}">
                {{-- Input tampilan di bawah berstatus disabled (tidak ikut terkirim), jadi email dikirim lewat hidden ini --}}
                <input type="hidden" name="email" value="{{ $resetEmail }}">

                <h2 data-i18n="au_rp_h2">Password baru</h2>

                <div class="ln-group">
                    <label for="email" data-i18n="au_email">Email</label>
                    <div class="ln-field">
                        <input id="email" class="input-field" type="email" value="{{ $resetEmail }}"
                            autocomplete="email" disabled>
                    </div>
                    {{-- Laravel melaporkan token kadaluarsa/tidak valid lewat error 'email' --}}
                    @error('email')
                        <p class="error-msg-text" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Ikon default = mata terbuka ("tampilkan"); setelah diklik berganti mata dicoret.
                     Nama class eye-closed / eye-open dibiarkan karena dipakai CSS & app.js. --}}
                <div class="ln-group">
                    <label for="password-input" data-i18n="au_rp_new">Password baru</label>
                    <div class="ln-field password-input-wrapper">
                        <input id="password-input" class="input-field" type="password" name="password"
                            placeholder="••••••••" autocomplete="new-password" required>
                        <button type="button" id="toggle-password" class="password-toggle-btn" title="Lihat password"
                            data-i18n-title="au_show_pass" data-i18n-aria="au_show_pass" aria-label="Lihat password">
                            <svg class="eye-closed" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" style="display:none;" aria-hidden="true">
                                <path
                                    d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                                </path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="error-msg-text" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ln-group">
                    <label for="password-confirm-input" data-i18n="au_rp_confirm">Konfirmasi password baru</label>
                    <div class="ln-field password-input-wrapper">
                        <input id="password-confirm-input" class="input-field" type="password"
                            name="password_confirmation" placeholder="••••••••" autocomplete="new-password" required>
                        <button type="button" id="toggle-password-confirm" class="password-toggle-btn"
                            title="Lihat password" data-i18n-title="au_show_pass" data-i18n-aria="au_show_pass"
                            aria-label="Lihat password">
                            <svg class="eye-closed" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" style="display:none;"
                                aria-hidden="true">
                                <path
                                    d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                                </path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <p class="error-msg-text" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="ln-cta" data-i18n="au_rp_cta">Simpan password baru</button>

                <p class="ln-foot"><a class="ln-link" href="/login" data-i18n="au_back_login">Balik ke login</a>
                </p>
            </form>

            <!-- Kanan: branding + headline -->
            <div class="ln-hero">
                <div class="ln-logo"><i aria-hidden="true">!!</i><span>Saya Akan <b>Kerja!</b></span></div>
                <h1><span data-i18n="au_rp_h1_a">bikin</span> <em data-i18n="au_rp_h1_b">password baru</em> <span
                        data-i18n="au_rp_h1_c">disini</span></h1>
                <p data-i18n="au_rp_p">pilih yang gampang diinget, tapi susah ditebak orang lain.</p>
            </div>

        </div>
    </div>

</body>

</html>
