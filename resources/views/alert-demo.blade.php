<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n-title-key="au_title_alert">Contoh Pop Up Alert - SAKA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style"
        href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Instrument+Serif:ital@0;1&family=Poppins:wght@400;500;600;700;800&display=swap"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Instrument+Serif:ital@0;1&family=Poppins:wght@400;500;600;700;800&display=swap">
    </noscript>

    <script>
        try {
            var t = localStorage.getItem('saka_theme');
            var l = localStorage.getItem('saka_lang');
            document.documentElement.setAttribute('data-theme', t === 'dark' ? 'dark' : 'light');
            document.documentElement.setAttribute('lang', l === 'en' ? 'en' : 'id');
        } catch (e) {}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    {{-- Halaman uji untuk template pop up alert. Hapus halaman ini + route /alert-demo kalau sudah tidak dibutuhkan. --}}
    <div class="login-page-wrapper ln-stage">
        <div class="ln-layout">

            <div class="ln-form">
                <h2 data-i18n="au_demo_h2">Coba pop up</h2>
                <button type="button" class="ln-cta" id="demo-success" data-i18n="au_demo_success">Sukses</button>
                <button type="button" class="ln-cta" id="demo-pending" data-i18n="au_demo_pending">Diproses</button>
                <button type="button" class="ln-cta" id="demo-error" data-i18n="au_demo_error">Error</button>
                <button type="button" class="ln-cta" id="demo-confirm" data-i18n="au_demo_confirm">Hapus lamaran
                    (konfirmasi)</button>
                <p class="ln-foot">
                    <button type="button" id="demo-theme" class="ln-link"
                        style="background:none;border:0;padding:0;cursor:pointer;font:inherit;font-weight:700"
                        data-i18n="au_demo_theme">Ganti tema terang / gelap</button>
                </p>
            </div>

            <div class="ln-hero">
                <div class="ln-logo"><i aria-hidden="true">!!</i><span>Saya Akan <b>Kerja!</b></span></div>
                <h1><span data-i18n="au_demo_h1_a">template</span> <em data-i18n="au_demo_h1_b">pop up</em> <span
                        data-i18n="au_demo_h1_c">alert</span></h1>
                <p><span data-i18n="au_demo_p">empat tipe: sukses, diproses, error, dan konfirmasi. Panggil dari mana
                        saja lewat</span> <code>sakaAlert</code>.</p>
            </div>

        </div>
    </div>

    <script>
        // Dipasang saat klik, karena app.js (module) baru siap setelah halaman ini selesai dimuat.
        // Semua teks diambil lewat sakaT(key) supaya mengikuti bahasa pilihan user (kamus di app.js).
        document.getElementById('demo-success').addEventListener('click', function() {
            sakaAlert.show({
                type: 'success',
                title: sakaT('al_demo_saved_title'),
                message: sakaT('al_demo_saved_msg'),
                badge: sakaT('al_demo_badge'),
                actions: [{
                        label: sakaT('al_demo_detail'),
                        variant: 'secondary',
                        value: 'detail'
                    },
                    {
                        label: sakaT('al_demo_again'),
                        variant: 'primary',
                        value: 'again'
                    },
                ],
            }).then(function(pilihan) {
                console.log('Pilihan:', pilihan);
            });
        });

        document.getElementById('demo-pending').addEventListener('click', function() {
            sakaAlert.pending({
                message: sakaT('al_demo_pending_msg'),
                actions: [{
                    label: sakaT('al_demo_detail'),
                    variant: 'secondary'
                }],
            });
        });

        document.getElementById('demo-error').addEventListener('click', function() {
            sakaAlert.error({
                html: sakaT('al_demo_error_html'),
            });
        });

        document.getElementById('demo-confirm').addEventListener('click', async function() {
            const ya = await sakaAlert.confirm({
                title: sakaT('al_demo_del_title'),
                html: sakaT('al_demo_del_html'),
                confirmText: sakaT('al_demo_del_yes'),
                cancelText: sakaT('al_demo_del_no'),
            });
            if (ya) sakaAlert.success({
                title: sakaT('al_demo_deleted_title'),
                message: sakaT('al_demo_deleted_msg')
            });
        });

        // Ganti tema lewat fungsi bersama di app.js (ikut tersimpan ke localStorage)
        document.getElementById('demo-theme').addEventListener('click', function() {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            sakaApplyTheme(next);
        });
    </script>

</body>

</html>
