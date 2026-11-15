<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n-title-key="au_title_login">Login - SAKA (Saya Akan Kerja)</title>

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

    {{-- .login-page-wrapper dipakai app.js untuk efek fade saat pindah halaman --}}
    <div class="login-page-wrapper ln-stage">
        <div class="ln-layout">

            <!-- Kiri: form login -->
            <form class="ln-form" action="{{ route('login.store', absolute: false) }}" method="POST">
                @csrf
                <h2 data-i18n="au_login_h2">Login</h2>

                {{-- Pesan dari server, mis. setelah password berhasil diubah --}}
                @if (session('status'))
                    <p class="success-msg-text" role="status">{{ session('status') }}</p>
                @endif

                <div class="ln-group">
                    <div class="ln-field">
                        <input id="email" class="input-field" type="email" name="email"
                            value="{{ old('email') }}" placeholder="email" aria-label="Email"
                            data-i18n-placeholder="au_email_ph_short" data-i18n-aria="au_email" autocomplete="email"
                            required>
                    </div>
                    @error('email')
                        <p class="error-msg-text" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ln-group">
                    <div class="ln-field password-input-wrapper">
                        <input id="password-input" class="input-field" type="password" name="password"
                            placeholder="password" aria-label="Password" data-i18n-placeholder="au_password_ph"
                            data-i18n-aria="au_password" autocomplete="current-password" required>
                        {{-- Ikon default = mata terbuka ("tampilkan"); setelah diklik berganti mata dicoret.
                             Nama class eye-closed / eye-open dibiarkan karena dipakai CSS & app.js. --}}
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

                <a class="ln-link ln-forgot" href="{{ route('password.request', absolute: false) }}" data-i18n="au_login_forgot">Lupa password?</a>

                <button type="submit" class="ln-cta" data-i18n="au_login_cta">Sign in</button>

                <p class="ln-foot">
                    <span data-i18n="au_login_foot_a">kalau belum punya akun,</span> <a class="ln-link" href="{{ route('register', absolute: false) }}"
                        data-i18n="au_login_foot_b">daftar dulu aja</a>
                </p>
            </form>

            <!-- Kanan: branding + headline -->
            <div class="ln-hero">
                <div class="ln-logo"><i aria-hidden="true">!!</i><span>Saya Akan <b>Kerja!</b></span></div>
                <h1><span data-i18n="au_login_h1_a">Udah apply kerja sana sini,</span> <em
                        data-i18n="au_login_h1_b">terima aku</em> <span data-i18n="au_login_h1_c">pliss!</span></h1>
                <p data-i18n="au_login_p">Masuk dulu biar tahu lamarannya udah sampe mana.</p>
            </div>

        </div>
    </div>

</body>

</html>
