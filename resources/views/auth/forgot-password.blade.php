<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n-title-key="au_title_forgot">Lupa Password - SAKA (Saya Akan Kerja)</title>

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

            <!-- Kiri: form reset password -->
            <form class="ln-form" action="{{ route('password.email', absolute: false) }}" method="POST">
                @csrf
                <h2 class="ln-title-center" data-i18n="au_fp_h2">Reset password</h2>

                {{-- Pesan sukses dari server (selalu sama, email terdaftar atau tidak).
                     Gaya .success-msg-text ada di app.css. --}}
                @if (session('status'))
                    <p class="success-msg-text" role="status">
                        {{ session('status') }}</p>
                @endif

                <div class="ln-group">
                    <label for="email" data-i18n="au_email">Email</label>
                    <div class="ln-field">
                        <input id="email" class="input-field" type="email" name="email"
                            value="{{ old('email') }}" placeholder="nama@email.com" data-i18n-placeholder="au_email_ph"
                            autocomplete="email" required>
                    </div>
                    @error('email')
                        <p class="error-msg-text" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="ln-cta" data-i18n="au_fp_cta">Kirim link reset</button>

                <p class="ln-foot" data-i18n="au_fp_foot">Belum masuk? Cek folder spam ya.</p>
                <p class="ln-foot"><a class="ln-link" href="{{ route('login', absolute: false) }}"
                        data-i18n="au_back_login">Balik ke login</a></p>
            </form>

            <!-- Kanan: branding + headline -->
            <div class="ln-hero">
                <div class="ln-logo"><i aria-hidden="true">!!</i><span>Saya Akan <b>Kerja!</b></span></div>
                <h1><span data-i18n="au_fp_h1_a">lupa password?</span> <em data-i18n="au_fp_h1_b">tenang,</em> <span
                        data-i18n="au_fp_h1_c">bisa direset.</span></h1>
                <p data-i18n="au_fp_p">masukin email kamu, nanti kami kirim link buat bikin password baru.</p>
            </div>

        </div>
    </div>

</body>

</html>