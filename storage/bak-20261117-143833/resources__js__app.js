import './bootstrap';

// Animasi masuk halaman auth. Dijalankan segera (tidak menunggu DOMContentLoaded).
sakaPageEnter();

// Tombol "Tambah Loker" di sidebar (.sb-promo-btn atau elemen ber-atribut data-add-loker):
// - di halaman Data Master  -> langsung buka form input loker
// - di halaman lain         -> pindah ke Data Master (lewat PJAX biasa), lalu form terbuka otomatis
// Dipasang di fase capture & lebih awal dari setupPjax(), jadi lebih dulu dari handler PJAX.
document.addEventListener('click', (e) => {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const el = e.target.closest && e.target.closest('.sb-promo-btn, [data-add-loker]');
    if (!el) return;

    if (typeof window.sakaOpenLokerForm === 'function') {          // sudah di Data Master
        e.preventDefault();
        e.stopImmediatePropagation();
        window.sakaOpenLokerForm();
        return;
    }

    try { sessionStorage.setItem('saka_open_add', String(Date.now())); } catch (err) { /* abaikan */ }
    const hasNav = el.matches('a[href]') || /window\.location\.href/.test(el.getAttribute('onclick') || '');
    if (hasNav) return;                                            // biar link / PJAX yang pindah halaman
    e.preventDefault();
    e.stopImmediatePropagation();
    if (typeof sakaPjaxGo === 'function' && document.getElementById('app-sidebar')) sakaPjaxGo('/master');
    else window.location.href = '/master';
}, true);

/**
 * Satu pintu untuk semua fetch JSON ke server (CSRF, Accept, sesi habis, error).
 * - Sukses: mengembalikan JSON. Sesi habis (401/419): pindah ke login, mengembalikan null.
 * - Gagal: melempar { status, message, errors } untuk ditangani pemanggil.
 * - Body FormData dikirim apa adanya; browser mengisi Content-Type (boundary) sendiri.
 */
async function sakaApi(url, method = 'GET', body = null) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    const token = meta ? meta.getAttribute('content') : (window.sakaCsrf || '');
    const isForm = typeof FormData !== 'undefined' && body instanceof FormData;

    const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': token };
    if (body && !isForm) headers['Content-Type'] = 'application/json';

    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
        body: body ? (isForm ? body : JSON.stringify(body)) : null
    });

    if (res.status === 401 || res.status === 419) { sakaSessionExpired(res.status); return null; }

    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw { status: res.status, message: json.message, errors: json.errors };
    return json;
}
window.sakaApi = sakaApi;

// Sesi habis (401) atau token CSRF kedaluwarsa (419): beri tahu dulu, jangan pindah halaman diam-diam.
let sakaSessionShown = false;
function sakaSessionExpired(status) {
    if (sakaSessionShown || window.location.pathname === '/login') return;
    sakaSessionShown = true;
    const needLogin = status === 401;
    const go = () => {
        if (needLogin) window.location.assign('/login');
        else window.location.reload();
    };
    const a = window.sakaAlert;
    if (!a || typeof a.error !== 'function') { go(); return; }
    Promise.resolve(a.error({
        title: sakaT('err_sess_title'),
        message: sakaT(needLogin ? 'err_sess_401' : 'err_sess_419'),
        actions: [{ label: sakaT(needLogin ? 'err_sess_login' : 'err_sess_reload'), variant: 'primary', value: true }],
    })).then(go, go);
}

document.addEventListener('DOMContentLoaded', () => {
    console.log('SAKA Frontend Environment Initialized.');

    // 1 & 2. Tema + Bahasa (cukup sekali; tidak diulang saat pindah halaman)
    initPreferences();

    // 3-6. Semua komponen milik halaman (DIULANG setiap pindah halaman lewat PJAX)
    initPageContent();

    // 7. Sidebar Makro / Mikro + pill aktif yang meluncur (cukup sekali, sidebar permanen)
    setupSidebar();

    // 8. Pindah halaman tanpa me-refresh sidebar (PJAX).
    //    Halaman tanpa sidebar (login/register) tetap pakai fade biasa.
    setupPjax();
});

// Semua yang hidup di dalam isi halaman. Dipanggil saat load pertama DAN setiap kali isi halaman diganti.
function initPageContent() {
    // 2b. Foto profil (klik avatar untuk ganti) (disimpan ke server)
    setupAvatarUpload();
    setupProfileForm();
    setupResetLinkButton();

    // 3. Pop-up Filter & Kalender
    setupPopups();
    setupDateRange();

    // 4. Toggle Password (Auth)
    setupPasswordToggle('toggle-password', 'password-input');
    setupPasswordToggle('toggle-password-confirm', 'password-confirm-input');

    // 5. Kanban Master Form Modal + Search/Filter papan Kanban
    setupKanbanModal();
    setupKanbanFilters();

    // 6. Chart & kartu Dashboard
    setupLineChart();
    setupApplicationsChart();
    setupSourceDonut();
    setupSegmentMatrix();
    setupTopLocations();
    setupListingHeatmap();
    setupMetricInfo();
    setupSparklines();
    setupChartEntrances();
}

// ===================================================================
// SIDEBAR MAKRO / MIKRO
// Markup: resources/views/components/sidebar.blade.php
// Mode mikro = class .is-micro pada #app-sidebar, disimpan di localStorage
// ===================================================================
function setupSidebar() {
    const sidebar = document.getElementById('app-sidebar');
    if (!sidebar) return;
    const buttons = sidebar.querySelectorAll('[data-sidebar-toggle]');

    const apply = (micro, persist) => {
        sidebar.classList.toggle('is-micro', micro);
        buttons.forEach(b => b.setAttribute('aria-expanded', String(!micro)));
        if (persist) sakaSet('saka_sidebar_collapsed', String(micro));
    };

    apply(sakaGet('saka_sidebar_collapsed', 'false', ['true', 'false']) === 'true', false);
    buttons.forEach(b => b.addEventListener('click', () => apply(!sidebar.classList.contains('is-micro'), true)));

    // Ubah dari tab lain -> ikut
    window.addEventListener('storage', (e) => {
        if (e.key === 'saka_sidebar_collapsed') {
            apply(sakaGet('saka_sidebar_collapsed', 'false', ['true', 'false']) === 'true', false);
        }
    });


    // ---- Pill aktif: satu indikator yang MELUNCUR ke menu aktif saat pindah halaman ----
    const pill = document.createElement('span');
    pill.className = 'sb-pill no-anim';
    pill.setAttribute('aria-hidden', 'true');
    sidebar.insertBefore(pill, sidebar.firstChild);
    sidebar.classList.add('has-pill');

    const place = () => {
        const el = sidebar.querySelector('.sb-item.is-active');
        if (!el || getComputedStyle(pill).display === 'none') { pill.classList.remove('is-on'); return; }
        const a = sidebar.getBoundingClientRect();
        const r = el.getBoundingClientRect();
        const wasOn = pill.classList.contains('is-on');
        if (!wasOn) pill.classList.add('no-anim');           // muncul pertama kali: langsung di tempat, tanpa meluncur dari mana-mana
        pill.style.setProperty('--x', (r.left - a.left - sidebar.clientLeft) + 'px');
        pill.style.setProperty('--y', (r.top - a.top - sidebar.clientTop) + 'px');
        pill.style.width = r.width + 'px';
        pill.style.height = r.height + 'px';
        if (!wasOn) { void pill.offsetWidth; pill.classList.remove('no-anim'); }
        pill.classList.add('is-on');
    };
    sidebar._sbPlace = place;                                // dipanggil PJAX setelah menu aktif berubah
    place();
    requestAnimationFrame(() => requestAnimationFrame(() => pill.classList.remove('no-anim')));

    // Lebar sidebar berubah (makro <-> mikro / resize): pill ikut tanpa delay
    let settle;
    if ('ResizeObserver' in window) {
        new ResizeObserver(() => {
            pill.classList.add('no-anim');
            place();
            clearTimeout(settle);
            settle = setTimeout(() => pill.classList.remove('no-anim'), 120);
        }).observe(sidebar);
    } else {
        window.addEventListener('resize', place);
    }
    const sc = sidebar.querySelector('.sb-scroll');
    if (sc) sc.addEventListener('scroll', place, { passive: true });
}

// ===================================================================
// PJAX: pindah halaman TANPA me-refresh sidebar
// Cara kerja: klik link internal -> fetch halaman tujuan -> yang diganti hanya isi halaman
// (semua elemen selain sidebar). Sidebar tidak pernah dibongkar/dibuat ulang, jadi
// posisi, mode makro/mikro, scroll & hover-nya tetap; hanya pill aktif yang meluncur.
// Gagal / halaman tujuan tanpa sidebar (mis. login) -> otomatis navigasi biasa.
// Opt-out per link: data-pjax="off". Elemen yang harus tetap di tempat: data-pjax-keep.
// ===================================================================
let sakaPageAC = new AbortController();      // listener milik halaman aktif; di-abort saat pindah halaman
function onPage(target, type, fn, opts) {
    const o = (opts && typeof opts === 'object') ? opts : { capture: !!opts };
    target.addEventListener(type, fn, Object.assign({}, o, { signal: sakaPageAC.signal }));
}

const SAKA_PJAX_TTL = 3000;                  // ms: hasil prefetch saat hover masih dipakai
const SAKA_HEAD_SEL = 'style, link[rel~="stylesheet"]';
const sakaPjaxCache = new Map();
const sakaHeadOwned = new WeakSet();         // style/link bawaan server (bukan suntikan library)
let sakaNavToken = 0;
let sakaNavAC = null;
let sakaCurrentKey = '';

function sakaPageKey(u) { return u.pathname + u.search; }

// Efek fade lama untuk navigasi biasa (login/register, logout, fallback)
function sakaFadeNavigate(url) {
    const wrapper = document.querySelector('.login-page-wrapper') || document.querySelector('.dashboard-wrapper');
    if (wrapper) {
        wrapper.style.transition = 'opacity 0.4s ease, filter 0.4s ease, transform 0.4s ease';
        wrapper.style.opacity = '0';
        wrapper.style.filter = 'blur(12px)';
        wrapper.style.transform = 'scale(1.02)';
    }
    setTimeout(() => { window.location.href = url; }, 380);
}

function setupFadeLinks() {
    document.querySelectorAll('a, [onclick*="window.location.href"]').forEach(element => {
        element.addEventListener('click', (e) => {
            const onclickAttr = element.getAttribute('onclick');
            let targetUrl = element.getAttribute('href');
            if (!targetUrl && onclickAttr) {
                const match = onclickAttr.match(/'(.*?)'/);
                if (match) targetUrl = match[1];
            }
            if (targetUrl && targetUrl.startsWith('/')) {
                e.preventDefault();
                sakaFadeNavigate(targetUrl);
            }
        });
    });
}

function sakaPjaxFetch(url, signal) {
    return fetch(url, { credentials: 'same-origin', signal, headers: { 'Accept': 'text/html,application/xhtml+xml' } })
        .then(res => {
            const type = res.headers.get('content-type') || '';
            if (!res.ok || type.indexOf('text/html') === -1) throw new Error('pjax-bad-response');
            return res.text().then(text => ({ text, finalUrl: res.url }));
        });
}

// Rantai elemen dari sidebar sampai <body>: [sidebar, induk, ..., body]
function sakaChain(el) {
    const chain = [el];
    while (el && el.tagName !== 'BODY') {
        el = el.parentElement;
        if (!el) return null;
        chain.push(el);
    }
    return chain;
}

// Node lama yang TIDAK dihapus saat tukar isi
function sakaKeepOld(n) {
    if (n.nodeType !== 1) return false;
    if (n.hasAttribute('data-pjax-keep')) return true;
    if (n.tagName === 'SCRIPT') return !!n.src || /app-sidebar/.test(n.textContent);
    return false;
}
// Node baru yang TIDAK dimasukkan (sudah ada / sudah jalan)
function sakaSkipNew(n, loaded) {
    if (n.nodeType !== 1) return false;
    if (n.hasAttribute('data-pjax-keep')) return true;
    if (n.tagName === 'SCRIPT') return (n.src && loaded.has(n.src)) || (!n.src && /app-sidebar/.test(n.textContent));
    return false;
}

// Elemen isi halaman (selain sidebar) -> dipakai untuk efek fade-out
function sakaContentElements(chain) {
    const out = [];
    for (let i = 1; i < chain.length; i++) {
        Array.from(chain[i].children).forEach(c => {
            if (c !== chain[i - 1] && ['SCRIPT', 'STYLE', 'LINK', 'TEMPLATE'].indexOf(c.tagName) === -1) out.push(c);
        });
    }
    return out;
}

// CSS halaman baru: tambah yang belum ada (tunggu termuat agar tidak berkedip), buang milik halaman lama
async function sakaSyncHead(doc) {
    const key = (el) => (el.tagName === 'LINK' ? 'l:' + el.href : 's:' + el.textContent.trim());
    const oldEls = Array.from(document.head.querySelectorAll(SAKA_HEAD_SEL));
    const newEls = Array.from(doc.head.querySelectorAll(SAKA_HEAD_SEL));
    const oldKeys = new Set(oldEls.map(key));
    const newKeys = new Set(newEls.map(key));
    const waits = [];
    newEls.forEach(el => {
        if (oldKeys.has(key(el))) return;
        const imp = document.importNode(el, true);
        sakaHeadOwned.add(imp);
        if (imp.tagName === 'LINK') {
            waits.push(new Promise(res => { imp.onload = imp.onerror = res; setTimeout(res, 3000); }));
        }
        document.head.appendChild(imp);
    });
    if (waits.length) await Promise.all(waits);
    return () => oldEls.forEach(el => { if (sakaHeadOwned.has(el) && !newKeys.has(key(el))) el.remove(); });
}

function sakaSyncHeadMeta(doc) {
    const nt = doc.querySelector('title');
    const ot = document.querySelector('title');
    if (nt && ot) {
        ot.textContent = nt.textContent;
        Array.from(ot.attributes).forEach(a => ot.removeAttribute(a.name));
        Array.from(nt.attributes).forEach(a => ot.setAttribute(a.name, a.value));
    } else if (nt) {
        document.head.appendChild(document.importNode(nt, true));
    }
    const nm = doc.querySelector('meta[name="csrf-token"]');
    const om = document.querySelector('meta[name="csrf-token"]');
    if (nm && om) om.setAttribute('content', nm.getAttribute('content'));
    else if (nm) document.head.appendChild(document.importNode(nm, true));
}

// Tukar semua isi halaman di setiap level induk sidebar; sidebar sendiri tidak disentuh
function sakaSwap(oldChain, newChain) {
    const loaded = new Set(Array.from(document.scripts).map(s => s.src).filter(Boolean));
    const inserted = [];
    document.documentElement.className = newChain[newChain.length - 1].ownerDocument.documentElement.className;
    for (let i = 1; i < oldChain.length; i++) {
        const po = oldChain[i], pn = newChain[i], ho = oldChain[i - 1], hn = newChain[i - 1];
        ['class', 'style'].forEach(attr => {
            const v = pn.getAttribute(attr);
            if (v === null) po.removeAttribute(attr); else po.setAttribute(attr, v);
        });
        Array.from(po.childNodes).forEach(n => { if (n !== ho && !sakaKeepOld(n)) po.removeChild(n); });
        let before = true;
        Array.from(pn.childNodes).forEach(n => {
            if (n === hn) { before = false; return; }
            if (sakaSkipNew(n, loaded)) return;
            const imp = document.importNode(n, true);
            if (before) po.insertBefore(imp, ho); else po.appendChild(imp);
            inserted.push(imp);
        });
    }
    return inserted;
}

// Script yang diimpor lewat DOMParser tidak jalan sendiri -> jalankan manual, berurutan.
// - inline klasik: indirect eval (const/let tidak bentrok saat halaman dikunjungi ulang; var/function tetap global)
// - DOMContentLoaded / load yang didaftarkan skrip inline -> dipanggil langsung setelah semua skrip jalan
// - listener document/window dari skrip inline ikut dibersihkan saat pindah halaman berikutnya
async function sakaRunScripts(roots) {
    const scripts = [];
    roots.forEach(n => {
        if (n.nodeType !== 1) return;
        if (n.tagName === 'SCRIPT') scripts.push(n);
        else n.querySelectorAll('script').forEach(s => scripts.push(s));
    });
    if (!scripts.length) return true;

    const deferred = [];
    const dAdd = document.addEventListener;
    const wAdd = window.addEventListener;
    const wrap = (orig, deferType) => function (type, fn, opts) {
        if (type === deferType && typeof fn === 'function') { deferred.push(fn); return; }
        const o = (opts && typeof opts === 'object') ? opts : { capture: !!opts };
        return orig.call(this, type, fn, o.signal ? o : Object.assign({}, o, { signal: sakaPageAC.signal }));
    };
    let ok = true;
    let n = 0;
    document.addEventListener = wrap(dAdd, 'DOMContentLoaded');
    window.addEventListener = wrap(wAdd, 'load');
    try {
        for (const old of scripts) {
            const type = (old.getAttribute('type') || '').toLowerCase();
            if (old.src || type === 'module') {
                await new Promise(res => {
                    const s = document.createElement('script');
                    Array.from(old.attributes).forEach(a => s.setAttribute(a.name, a.value));
                    if (!old.src) s.text = old.textContent; else s.async = false;
                    if (old.src) { s.onload = s.onerror = () => res(); setTimeout(res, 8000); }
                    old.replaceWith(s);
                    if (!old.src) res();
                });
                continue;
            }
            if (type && type !== 'text/javascript' && type !== 'application/javascript') continue;   // json / template, dll.
            try {
                (0, eval)(old.textContent + '\n//# sourceURL=saka-pjax-inline-' + (++n) + '.js');
            } catch (err) {
                console.error('[SAKA pjax] error di skrip inline halaman:', err);
                ok = false;
            }
        }
    } finally {
        delete document.addEventListener;
        delete window.addEventListener;
    }
    deferred.forEach(fn => {
        try { fn.call(document, new Event('DOMContentLoaded')); }
        catch (err) { console.error('[SAKA pjax] error di handler DOMContentLoaded:', err); ok = false; }
    });
    return ok;
}

// Samakan menu aktif, hitungan status & profil dengan sidebar versi server halaman tujuan
function sakaSyncSidebar(newSb) {
    const sb = document.getElementById('app-sidebar');
    if (!sb || !newSb) return;
    const a = sb.querySelectorAll('a');
    const b = newSb.querySelectorAll('a');
    if (a.length === b.length) {
        a.forEach((el, i) => {
            el.classList.toggle('is-active', b[i].classList.contains('is-active'));
            if (b[i].hasAttribute('aria-current')) el.setAttribute('aria-current', b[i].getAttribute('aria-current'));
            else el.removeAttribute('aria-current');
        });
    }
    ['.sb-count', '.sb-user-name', '.sb-user-mail', '.sb-avatar'].forEach(sel => {
        const x = sb.querySelectorAll(sel);
        const y = newSb.querySelectorAll(sel);
        if (x.length !== y.length) return;
        x.forEach((el, i) => { if (el.textContent !== y[i].textContent) el.textContent = y[i].textContent; });
    });
    if (typeof sb._sbPlace === 'function') sb._sbPlace();     // pill meluncur ke menu aktif yang baru
}

// Pasang ulang semua yang menempel di isi halaman baru
function sakaReinitPage() {
    setupThemeSwitcher();
    setupLanguageSwitcher();
    applyTheme(sakaGet('saka_theme', 'light', SAKA_THEMES), false);
    setLanguage(sakaGet('saka_lang', 'id', SAKA_LANGS), false);
    initPageContent();
}

function sakaScrollAfterNav(hash, y) {
    if (hash && hash.length > 1) {
        let el = null;
        try { el = document.getElementById(decodeURIComponent(hash.slice(1))); } catch (err) { /* abaikan */ }
        if (el) { el.scrollIntoView(); return; }
    }
    window.scrollTo({ top: y || 0, left: 0, behavior: 'instant' });
}

async function sakaPjaxGo(url, opts) {
    const push = !opts || opts.push !== false;
    const y = (opts && opts.y) || 0;
    const target = new URL(url, location.href);
    const token = ++sakaNavToken;
    if (sakaNavAC) sakaNavAC.abort();
    sakaNavAC = new AbortController();

    const sb = document.getElementById('app-sidebar');
    const oldChain = sb && sakaChain(sb);
    if (!oldChain) { location.href = target.href; return; }

    sakaContentElements(oldChain).forEach(el => el.classList.add('pjax-leaving'));
    document.documentElement.classList.add('pjax-busy');
    if (push) {
        try { history.replaceState(Object.assign({}, history.state, { saka: true, y: window.scrollY }), ''); } catch (err) { /* abaikan */ }
    }

    try {
        const key = sakaPageKey(target);
        const hit = sakaPjaxCache.get(key);
        let res;
        if (hit && Date.now() - hit.t < SAKA_PJAX_TTL) { sakaPjaxCache.delete(key); res = await hit.p; }
        else res = await sakaPjaxFetch(target.origin + key, sakaNavAC.signal);
        if (token !== sakaNavToken) return;

        const doc = new DOMParser().parseFromString(res.text, 'text/html');
        const newSb = doc.getElementById('app-sidebar');
        const newChain = newSb && sakaChain(newSb);
        if (!newChain || newChain.length !== oldChain.length) {   // tujuan tanpa sidebar (login, dll.) -> navigasi biasa
            sakaFadeNavigate(target.href);
            return;
        }

        const finalUrl = new URL(res.finalUrl || target.href, location.href);
        finalUrl.hash = target.hash;
        const dropOldHead = await sakaSyncHead(doc);
        if (token !== sakaNavToken) return;

        if (push) history.pushState({ saka: true, y: 0 }, '', finalUrl.href);
        sakaCurrentKey = sakaPageKey(finalUrl);

        sakaPageAC.abort();                                        // lepas listener halaman lama
        sakaPageAC = new AbortController();

        const inserted = sakaSwap(oldChain, newChain);
        dropOldHead();
        sakaSyncHeadMeta(doc);
        sakaSyncSidebar(newSb);

        inserted.forEach(el => {                                   // fade-in isi baru (sidebar tidak ikut)
            if (el.nodeType !== 1 || ['SCRIPT', 'STYLE', 'LINK', 'TEMPLATE'].indexOf(el.tagName) !== -1) return;
            el.classList.add('pjax-enter');
            const done = (ev) => { if (!ev || ev.target === el) { el.classList.remove('pjax-enter'); el.removeEventListener('animationend', done); } };
            el.addEventListener('animationend', done);
            setTimeout(() => done(null), 900);
        });

        const ok = await sakaRunScripts(inserted);
        sakaReinitPage();
        sakaScrollAfterNav(finalUrl.hash, y);
        document.dispatchEvent(new CustomEvent('saka:pagechange', { detail: { url: finalUrl.href } }));
        if (!ok) {
            console.warn('[SAKA pjax] ada skrip halaman yang error saat dipindah, memuat ulang halaman ini.');
            location.reload();
        }
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        console.warn('[SAKA pjax] gagal, pakai navigasi biasa:', err);
        location.href = target.href;
    } finally {
        if (token === sakaNavToken) document.documentElement.classList.remove('pjax-busy');
    }
}

function setupPjax() {
    const sidebar = document.getElementById('app-sidebar');
    if (!sidebar) { setupFadeLinks(); return; }                    // login / register
    if (!window.fetch || !window.DOMParser || !window.AbortController || !history.pushState) return;

    try { history.scrollRestoration = 'manual'; } catch (err) { /* abaikan */ }
    try { history.replaceState(Object.assign({}, history.state, { saka: true, y: window.scrollY }), ''); } catch (err) { /* abaikan */ }
    sakaCurrentKey = sakaPageKey(location);
    document.head.querySelectorAll(SAKA_HEAD_SEL).forEach(el => sakaHeadOwned.add(el));

    // Klik link internal (juga elemen dengan onclick="window.location.href='...'")
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const el = e.target.closest && e.target.closest('a[href], [onclick*="window.location.href"]');
        if (!el) return;
        let href = el.getAttribute('href');
        if (!href) {
            const m = (el.getAttribute('onclick') || '').match(/window\.location\.href\s*=\s*['"]([^'"]+)['"]/);
            href = m ? m[1] : null;
        }
        if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;
        if ((el.getAttribute('target') || '_self') !== '_self' || el.hasAttribute('download')) return;
        let u;
        try { u = new URL(href, location.href); } catch (err) { return; }
        if (u.origin !== location.origin) return;
        if (sakaPageKey(u) === sakaPageKey(location) && u.hash) return;   // anchor di halaman yang sama: biar browser
        e.preventDefault();
        e.stopImmediatePropagation();                                     // cegah onclick="window.location.href" jalan sendiri
        if (el.closest('[data-pjax="off"]')) { sakaFadeNavigate(u.href); return; }
        sakaPjaxGo(u.href);
    }, true);

    // Tombol Back / Forward
    window.addEventListener('popstate', (e) => {
        if (sakaPageKey(location) === sakaCurrentKey) return;             // cuma ganti #hash
        sakaPjaxGo(location.href, { push: false, y: (e.state && e.state.y) || 0 });
    });

    // Prefetch saat hover menu sidebar supaya pindah halaman terasa instan
    sidebar.addEventListener('mouseover', (e) => {
        const a = e.target.closest && e.target.closest('a[href]');
        if (!a || a.closest('[data-pjax="off"]')) return;
        let u;
        try { u = new URL(a.getAttribute('href'), location.href); } catch (err) { return; }
        if (u.origin !== location.origin) return;
        const key = sakaPageKey(u);
        if (key === sakaCurrentKey) return;
        const hit = sakaPjaxCache.get(key);
        if (hit && Date.now() - hit.t < SAKA_PJAX_TTL) return;
        const p = sakaPjaxFetch(u.origin + key);
        p.catch(() => sakaPjaxCache.delete(key));
        sakaPjaxCache.set(key, { t: Date.now(), p });
    });
}

// ===================================================================
// FOTO PROFIL
// Klik avatar di halaman Profil -> pilih gambar -> dipotong persegi 256px -> dikirim ke server
// (POST multipart, field "avatar"; hapus = DELETE). Foto disimpan di server (kolom avatar_path),
// jadi ikut di semua perangkat. Halaman dirender server dengan foto yang benar; setelah unggah/hapus,
// avatar di sidebar (permanen, tidak diganti PJAX) dan di halaman Profil diperbarui dari avatar_url balasan.
// Alamat tujuan: data-upload-url dan data-destroy-url pada tombol .avatar-edit.
// ===================================================================
const SAKA_AVATAR_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const SAKA_AVATAR_MAX = 5 * 1024 * 1024;

function sakaApplyAvatar(url) {
    document.querySelectorAll('.sb-avatar, [data-avatar]').forEach(el => {
        if (url) { el.style.setProperty('--avatar-url', 'url("' + url + '")'); el.classList.add('has-photo'); }
        else { el.style.removeProperty('--avatar-url'); el.classList.remove('has-photo'); }
    });
    document.querySelectorAll('[data-avatar-remove]').forEach(b => { b.hidden = !url; });
}

function sakaAvatarProcess(file) {
    return new Promise((resolve, reject) => {
        const objUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            const S = 256;
            const side = Math.min(img.naturalWidth, img.naturalHeight);
            const sx = (img.naturalWidth - side) / 2;
            const sy = (img.naturalHeight - side) / 2;
            const cv = document.createElement('canvas');
            cv.width = cv.height = S;
            const ctx = cv.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, S, S);
            ctx.drawImage(img, sx, sy, side, side, 0, 0, S, S);
            URL.revokeObjectURL(objUrl);
            cv.toBlob(blob => {
                if (blob) resolve({ blob });
                else reject(new Error('blob'));
            }, 'image/jpeg', 0.88);
        };
        img.onerror = () => { URL.revokeObjectURL(objUrl); reject(new Error('read')); };
        img.src = objUrl;
    });
}

function setupAvatarUpload() {
    // Sisa penyimpanan lama (sebelum foto pindah ke server)
    try { localStorage.removeItem('saka_avatar'); } catch (e) { /* abaikan */ }

    const pick = document.querySelector('[data-avatar-pick]');
    const input = document.querySelector('[data-avatar-input]');
    if (!pick || !input) return;
    const uploadUrl = pick.getAttribute('data-upload-url');
    const destroyUrl = pick.getAttribute('data-destroy-url');
    if (!uploadUrl || !destroyUrl) return;
    const msg = document.querySelector('[data-avatar-msg]');
    const remove = document.querySelector('[data-avatar-remove]');
    let busy = false;

    const say = (key, bad) => {
        if (!msg) return;
        if (key) { msg.setAttribute('data-i18n', key); msg.textContent = sakaT(key); }
        else { msg.removeAttribute('data-i18n'); msg.textContent = ''; }
        msg.classList.toggle('is-error', !!bad);
    };


    pick.addEventListener('click', () => { if (!busy) input.click(); });

    input.addEventListener('change', async () => {
        const file = input.files && input.files[0];
        input.value = '';
        if (!file || busy) return;
        if (SAKA_AVATAR_TYPES.indexOf(file.type) === -1) { say('avatar_err_type', true); return; }
        if (file.size > SAKA_AVATAR_MAX) { say('avatar_err_size', true); return; }

        let out;
        try { out = await sakaAvatarProcess(file); }
        catch (err) { say('avatar_err_read', true); return; }

        busy = true;
        try {
            const fd = new FormData();
            fd.append('avatar', out.blob, 'avatar.jpg');
            const json = await sakaApi(uploadUrl, 'POST', fd);
            if (!json) return; // sesi habis, sudah dialihkan ke login
            sakaApplyAvatar(json.data.avatar_url);
            say('avatar_ok', false);
        } catch (err) {
            say('avatar_err_upload', true);
        } finally {
            busy = false;
        }
    });

    if (remove) {
        remove.addEventListener('click', async () => {
            if (busy) return;
            busy = true;
            try {
                const json = await sakaApi(destroyUrl, 'DELETE');
                if (!json) return; // sesi habis, sudah dialihkan ke login
                sakaApplyAvatar(null);
                say('', false);
            } catch (err) {
                say('avatar_err_remove', true);
            } finally {
                busy = false;
            }
        });
    }
}
// ===================================================================
// PROFIL: kirim tautan reset password ke email akun yang sedang login
// ===================================================================
function setupResetLinkButton() {
    const btn = document.getElementById('btn-send-reset-link');
    if (!btn) return;
    const url = btn.getAttribute('data-send-url');
    if (!url) return;
    let busy = false;

    const fail = (message) => {
        const a = window.sakaAlert;
        if (a && typeof a.error === 'function') a.error({ title: 'Gagal', message });
        else alert(message);
    };

    btn.addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        btn.disabled = true;
        try {
            const json = await sakaApi(url, 'POST');
            if (!json) return; // sesi habis, sudah dialihkan ke login
            window.sakaAlert.success({ title: 'Terkirim', message: json.message });
        } catch (err) {
            fail((err && err.message) || 'Gagal mengirim tautan, coba lagi.');
        } finally {
            busy = false;
            btn.disabled = false;
        }
    });
}
function setupPopups() {
    const calendarBtn = document.getElementById('calendar-btn');
    const calendarPopup = document.getElementById('calendar-popup');
    const calendarClose = document.getElementById('calendar-close');

    const filterBtn = document.getElementById('filter-btn');
    const filterPopup = document.getElementById('filter-popup');
    const filterClose = document.getElementById('filter-close');

    if (calendarBtn && calendarPopup) {
        calendarBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            calendarPopup.style.display = calendarPopup.style.display === 'block' ? 'none' : 'block';
            if (filterPopup) filterPopup.style.display = 'none';
        });
        if (calendarClose) calendarClose.addEventListener('click', () => { calendarPopup.style.display = 'none'; });
    }

    if (filterBtn && filterPopup) {
        filterBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            filterPopup.style.display = filterPopup.style.display === 'block' ? 'none' : 'block';
            if (calendarPopup) calendarPopup.style.display = 'none';
        });
        if (filterClose) filterClose.addEventListener('click', () => { filterPopup.style.display = 'none'; });
    }

    onPage(document, 'click', (e) => {
        if (calendarPopup && !calendarPopup.contains(e.target) && e.target !== calendarBtn) {
            calendarPopup.style.display = 'none';
        }
        if (filterPopup && !filterPopup.contains(e.target) && e.target !== filterBtn) {
            filterPopup.style.display = 'none';
        }
    });

    document.querySelectorAll('.popup-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            chip.parentElement.querySelectorAll('.popup-chip').forEach(c => c.classList.remove('on'));
            chip.classList.add('on');
        });
    });
}

// Filter periode Dashboard: chip mengisi tanggal, tombol Terapkan memuat ulang halaman
// dengan ?from=&to= (server yang memvalidasi dan menghitung ulang semua kartu).
function setupDateRange() {
    const from = document.getElementById('cal-from');
    const to = document.getElementById('cal-to');
    const apply = document.getElementById('cal-apply');
    if (!from || !to || !apply) return;

    document.querySelectorAll('.popup-chip[data-from]').forEach(chip => {
        chip.addEventListener('click', () => {
            from.value = chip.dataset.from;
            to.value = chip.dataset.to;
        });
    });

    apply.addEventListener('click', () => {
        if (!from.value || !to.value || from.value > to.value) {
            window.sakaAlert.error({ title: sakaT('cal_invalid_title'), message: sakaT('cal_invalid') });
            return;
        }
        sakaPjaxGo(`/dashboard?from=${from.value}&to=${to.value}`);
    });
}

function setupKanbanModal() {
    const modal = document.getElementById('master-form-modal');
    const openUploadBtn = document.getElementById('open-modal-upload');
    const openManualBtn = document.getElementById('open-modal-manual');
    const closeBtn = document.getElementById('close-modal-btn');
    const cancelBtn = document.getElementById('cancel-modal-btn');
    const saveBtn = document.getElementById('save-modal-btn');
    const modalTitle = document.getElementById('modal-title');

    window.sakaOpenLokerForm = null;            // hanya ada di halaman yang punya form (Data Master)
    if (!modal) return;

    const openModal = (title) => {
        if (modalTitle) modalTitle.textContent = title;
        modal.style.display = 'flex';
        modal.scrollTop = 0;
    };
    window.sakaOpenLokerForm = () => openModal(sakaT('modal_add_title'));

    // Datang dari tombol "Tambah Loker" di halaman lain -> buka form sekarang (penanda hanya berlaku 10 detik)
    try {
        const t = Number(sessionStorage.getItem('saka_open_add'));
        sessionStorage.removeItem('saka_open_add');
        if (t && Date.now() - t < 10000) openModal(sakaT('modal_add_title'));
    } catch (err) { /* abaikan */ }

    const closeModal = () => {
        modal.style.display = 'none';
    };

    if (openUploadBtn) {
        openUploadBtn.addEventListener('click', () => openModal('Upload & Validasi Ekstraksi Gambar Loker'));
    }
    if (openManualBtn) {
        openManualBtn.addEventListener('click', () => openModal('Tambah Lowongan Baru'));
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeModal);
    }
    if (saveBtn) {
        let saving = false;
        const fields = () => Array.from(modal.querySelectorAll('[data-mk]'));
        const resetForm = () => fields().forEach(el => {
            if (el.type === 'checkbox') el.checked = false;
            else if (el.tagName === 'SELECT') el.selectedIndex = Math.max(0, Array.from(el.options).findIndex(o => o.defaultSelected));
            else el.value = '';
        });
        saveBtn.addEventListener('click', async () => {
            if (saving) return;
            const body = {};
            const labels = {};
            fields().forEach(el => {
                const k = el.dataset.mk;
                if (el.type === 'checkbox') { body[k] = el.checked; return; }
                let v = el.value.trim();
                if (el.tagName === 'SELECT') labels[k] = v ? el.options[el.selectedIndex].text : '';
                if (v === '') return;
                if (k === 'salary_min' || k === 'salary_max') {
                    v = v.replace(/\D/g, '');
                    if (v === '') return;
                    v = Number(v);
                } else if (/_id$/.test(k)) {
                    v = Number(v);
                }
                body[k] = v;
            });
            if (!body.title || !body.company) {
                sakaAlert.error({ title: sakaT('mt_err_save'), message: 'Judul lowongan dan nama perusahaan wajib diisi.' });
                return;
            }
            if (!body.status_id) {
                sakaAlert.error({ title: sakaT('mt_err_save'), message: 'Pilih status lamaran.' });
                return;
            }
            saving = true;
            saveBtn.disabled = true;
            try {
                const saved = await sakaApi('/jobs', 'POST', body);
                if (!saved) return;
                closeModal();
                resetForm();
                modal.dispatchEvent(new CustomEvent('saka:job-created', { detail: { data: saved.data, labels } }));
                sakaAlert.success({ title: saved.message || 'OK', message: '' });
            } catch (err) {
                const first = err && err.errors ? Object.values(err.errors)[0] : null;
                sakaAlert.error({
                    title: sakaT('mt_err_save'),
                    message: (first && first[0]) || (err && err.status && err.message) || sakaT('mt_err_net')
                });
            } finally {
                saving = false;
                saveBtn.disabled = false;
            }
        });
    }

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });
}

// Kamus Terjemahan Bahasa Lengkap (ID / EN)
const translations = {
    id: {
        // ---- Halaman auth & demo alert ----
        au_title_login: "Login - SAKA (Saya Akan Kerja)",
        au_title_register: "Daftar - SAKA (Saya Akan Kerja)",
        au_title_forgot: "Lupa Password - SAKA (Saya Akan Kerja)",
        au_title_reset: "Reset Password - SAKA (Saya Akan Kerja)",
        au_title_alert: "Contoh Pop Up Alert - SAKA",
        au_email: "Email",
        au_email_ph: "nama@email.com",
        au_email_ph_short: "email",
        au_password: "Password",
        au_password_ph: "password",
        au_show_pass: "Lihat password",
        au_login_h2: "Login",
        au_login_forgot: "Lupa password?",
        au_login_cta: "Sign in",
        au_login_foot_a: "kalau belum punya akun,",
        au_login_foot_b: "daftar dulu aja",
        au_login_h1_a: "Udah apply kerja sana sini,",
        au_login_h1_b: "terima aku",
        au_login_h1_c: "pliss!",
        au_login_p: "Masuk dulu biar tahu lamarannya udah sampe mana.",
        au_reg_h2: "Daftar",
        au_reg_confirm: "Konfirmasi password",
        au_reg_cta: "Daftar",
        au_reg_foot_a: "Udah punya akun?",
        au_reg_foot_b: "Login",
        au_reg_h1_a: "baru mulai cari kerja?",
        au_reg_h1_b: "sini, bikin akun",
        au_reg_h1_c: "dulu aja",
        au_reg_p: "cukup email sama password, sisanya gampang.",
        au_fp_h2: "Reset password",
        au_fp_cta: "Kirim link reset",
        au_fp_foot: "Belum masuk? Cek folder spam ya.",
        au_back_login: "Balik ke login",
        au_fp_h1_a: "lupa password?",
        au_fp_h1_b: "tenang,",
        au_fp_h1_c: "bisa direset.",
        au_fp_p: "masukin email kamu, nanti kami kirim link buat bikin password baru.",
        au_rp_h2: "Password baru",
        au_rp_new: "Password baru",
        au_rp_confirm: "Konfirmasi password baru",
        au_rp_cta: "Simpan password baru",
        au_rp_h1_a: "bikin",
        au_rp_h1_b: "password baru",
        au_rp_h1_c: "disini",
        au_rp_p: "pilih yang gampang diinget, tapi susah ditebak orang lain.",
        au_demo_h2: "Coba pop up",
        au_demo_success: "Sukses",
        au_demo_pending: "Diproses",
        au_demo_error: "Error",
        au_demo_confirm: "Hapus lamaran (konfirmasi)",
        au_demo_theme: "Ganti tema terang / gelap",
        au_demo_h1_a: "template",
        au_demo_h1_b: "pop up",
        au_demo_h1_c: "alert",
        au_demo_p: "empat tipe: sukses, diproses, error, dan konfirmasi. Panggil dari mana saja lewat",
        al_demo_saved_title: "Lamaran tersimpan!",
        al_demo_saved_msg: "Lamaranmu udah masuk ke daftar. Semangat nunggu kabar baiknya ya.",
        al_demo_badge: "Dilamar",
        al_demo_detail: "Lihat Detail",
        al_demo_again: "Tambah Lagi",
        al_demo_pending_msg: "Prosesnya butuh waktu lebih lama dari biasanya. Tunggu sebentar ya.",
        al_demo_error_html: 'Coba lagi atau hubungi <a href="#">bantuan</a> kalau masalahnya masih ada.',
        al_demo_del_title: "Hapus lamaran ini?",
        al_demo_del_html: 'Data lamaran dan catatannya bakal <b class="al-danger">hilang permanen</b>. Yakin mau lanjut?',
        al_demo_del_yes: "Ya, Hapus",
        al_demo_del_no: "Batal",
        al_demo_deleted_title: "Lamaran dihapus",
        al_demo_deleted_msg: "Datanya sudah dibersihkan dari daftar.",
        nav_dashboard: "▦ Dashboard",
        nav_kanban: "▤ Kanban",
        nav_master: "▩ Data Master",
        btn_logout: "Logout",
        header_label: "DASHBOARD",
        header_title_1: "udah sejauh mana lamarannya?",
        header_title_2: "cek aja disini.",
        kanban_label: "Kanban",
        kanban_title_1: "Pantau lamaran di sini,",
        kanban_title_2: "dan tambah lagi.",
        profile_label: "Profil",
        profile_title_1: "akun",
        profile_title_2: "kamu.",
        feat_main: "✨ FITUR UTAMA",
        add_job_title: "Tambah Lowongan Baru",
        add_job_desc: "Upload gambar poster/screenshot lowongan untuk ekstraksi AI otomatis, atau tambah data secara mandiri.",
        btn_upload_img: "Upload Gambar Loker",
        btn_add_loker: "+ Tambah loker",
        kb_search_ph: "Cari perusahaan atau posisi atau lokasi...",
        kb_filter: "Filter",
        kb_filter_title: "Filter lowongan",
        kb_filter_loc: "Lokasi",
        kb_filter_src: "Sumber",
        kb_filter_all: "Semua",
        kb_filter_reset: "Reset filter",
        col_unapplied: "BELUM DILAMAR",
        col_applied: "DILAMAR",
        col_screening: "SCREENING",
        col_interview: "INTERVIEW",
        col_offering: "OFFERING",
        col_accepted: "DITERIMA",
        col_cancelled: "TIDAK JADI",
        col_rejected: "DITOLAK",
        pos_ui: "UI Designer",
        pos_writer: "Content Writer",
        pos_fe: "Frontend Dev",
        pos_intern: "Product Intern",
        pos_ux: "UX Researcher",
        pos_designer: "Designer",
        loc_bandung: "Bandung",
        loc_remote: "Remote",
        loc_jakarta: "Jakarta",
        dl_nov: "Deadline 8 Nov",
        portal_career: "Situs karier",
        modal_form_title: "Form Lowongan Pekerjaan",
        modal_form_desc: "Lengkapi detail informasi lowongan kerja di bawah ini untuk dicatat ke dalam Data Master & Papan Kanban SAKA.",
        sec_1: "1. Informasi Utama",
        sec_2: "2. Lokasi, Kontrak & Kompensasi",
        sec_3: "3. Status, Prioritas & Timeline",
        sec_4: "4. Dokumen & Kontak Recruiter",
        lbl_pos: "Judul Lowongan / Posisi *",
        lbl_comp: "Nama Perusahaan *",
        lbl_ind: "Industri",
        lbl_source: "Sumber Lowongan",
        lbl_loc: "Lokasi",
        lbl_workstyle: "Sistem Kerja",
        lbl_contract: "Tipe Kontrak",
        lbl_link: "Link Loker (URL)",
        lbl_min_salary: "Gaji Minimum",
        lbl_max_salary: "Gaji Maksimum",
        lbl_status: "Status Lamaran",
        lbl_prio: "Skala Prioritas",
        lbl_deadline: "Deadline Lowongan",
        lbl_date_applied: "Tanggal Melamar",
        lbl_recruiter: "Nama Recruiter",
        lbl_contact: "Kontak Recruiter",
        lbl_files: "Kelengkapan Berkas:",
        chk_cv: "Perlu CV",
        chk_portfolio: "Perlu Portofolio",
        chk_cover: "Perlu Surat Lamaran",
        chk_cert: "Perlu Sertifikat",
        lbl_notes: "Catatan Tambahan",
        btn_cancel: "Batal",
        btn_save: "Simpan Data",
        lbl_username: "Username",
        lbl_email: "Email",
        btn_save_profile: "Simpan",
        mt_tab_data: "Data",
        mt_tab_opsi: "Opsi",
        mt_filter_title: "Filter Data Master",
        mt_f_salary: "Range Gaji (Rp)",
        mt_f_deadline: "Range Tanggal Deadline",
        mt_f_status: "Status",
        mt_f_porto: "Portofolio",
        mt_f_cover: "Surat Lamaran",
        mt_f_cert: "Sertifikat",
        mt_need: "Perlu",
        mt_noneed: "Tidak perlu",
        mt_reset: "Reset",
        mt_apply: "Terapkan",
        mt_th_found: "Tanggal Ditemukan",
        mt_th_title: "Judul Lowongan",
        mt_th_company: "Nama Perusahaan",
        mt_th_link: "Link Loker",
        mt_th_sentto: "Lamaran Dikirim Ke",
        mt_th_notes: "Catatan",
        mt_th_image: "Gambar",
        mt_th_delete: "Hapus",
        mt_show: "Tampilkan",
        mt_th_action: "Aksi",
        mt_add_option_hint: "Klik untuk menambah opsi baru...",
        mt_min: "Min",
        mt_max: "Maks",
        mt_from: "Dari",
        mt_to: "Sampai",
        mt_ph_pos: "cth: Frontend Developer",
        mt_ph_comp: "cth: PT Maju Digital",
        mt_ph_ind: "cth: Teknologi / E-commerce",
        mt_ph_src: "cth: LinkedIn / JobStreet",
        mt_ph_loc: "cth: Jakarta / Bandung",
        mt_ph_ws: "cth: WFO / WFH / Hybrid",
        mt_ph_ct: "cth: Full-time / Magang",
        mt_ph_min: "cth: Rp 5.000.000",
        mt_ph_max: "cth: Rp 8.000.000",
        mt_ph_prio: "Tinggi / Sedang / Rendah",
        mt_ph_rec: "cth: Rina Hartono",
        mt_ph_contact: "cth: rina@email.com",
        mt_aria_search: "Cari",
        mt_aria_delrow: "Hapus baris",
        mt_aria_rows: "Jumlah baris",
        mt_aria_addopt: "Tambah opsi baru",
        mt_aria_check: "centang",
        mt_toast_link: "Link harus diawali http:// atau https://",
        mt_toast_row: "Baris #{n} tersimpan",
        mt_toast_opt_empty: "Isi minimal satu kolom opsi.",
        mt_toast_opt: "Opsi #{n} tersimpan",
        mt_of: "{a}–{b} dari {n}",
        mt_of_zero: "0 dari 0",
        mt_add_loker_hint: "Klik untuk menambah loker baru...",
        mt_opsi_hint: "* Klik sel pada tabel opsi untuk mengedit langsung",
        mt_aria_delcell: "Hapus opsi ini",
        mt_del_title: "Hapus opsi?",
        mt_del_msg: "Opsi {name} akan dihapus. Kalau pernah dipakai lowongan, opsi dipindah ke arsip.",
        mt_del_yes: "Ya, Hapus",
        mt_del_done: "Dihapus",
        mt_del_archived: "Diarsipkan",
        mt_err_save: "Gagal menyimpan",
        mt_err_del: "Gagal menghapus",
        mt_err_net: "Tidak bisa terhubung ke server.",
        err_sess_title: "Sesi berakhir",
        err_sess_401: "Kamu perlu login lagi untuk melanjutkan.",
        err_sess_419: "Halaman sudah terlalu lama terbuka. Muat ulang dulu, lalu coba lagi.",
        err_sess_login: "Login lagi",
        err_sess_reload: "Muat ulang",
        mt_stage_label: "Makna tahap",
        mt_stage_ph: "Makna tahap...",
        mt_toast_stage: "Pilih makna tahap untuk status baru.",
        mt_toast_opt_upd: "Opsi diperbarui",
        mt_toast_opt_saved: "{n} opsi tersimpan",
        mt_delrow_title: "Hapus lowongan?",
        mt_delrow_msg: "Lowongan ini akan dihapus dari Data Master. Riwayat statusnya tetap tersimpan.",
        mt_delrow_done: "Lowongan dihapus.",
        master_label: "Data Master",
        master_title_1: "semua lowongan",
        master_title_2: "tercatat di sini.",
        sb_lamaran: "Lamaran",
        sb_st_belum: "Belum Dilamar",
        sb_st_dilamar: "Dilamar",
        sb_st_screening: "Screening",
        sb_st_interview: "Interview",
        sb_st_offering: "Offering",
        sb_st_diterima: "Diterima",
        sb_st_batal: "Tidak Jadi",
        sb_st_ditolak: "Ditolak",
        sb_main: "Menu Utama",
        sb_account: "Akun",
        sb_dashboard: "Dashboard",
        sb_kanban: "Kanban",
        sb_master: "Data Master",
        sb_profile: "Profil",
        sb_logout: "Keluar",
        sb_toggle: "Ubah ukuran sidebar",
        sb_expand: "Perluas / ciutkan",
        sb_promo_title: "Tambah Lowongan",
        sb_promo_desc: "Catat lowongan baru atau upload gambar poster untuk diekstrak otomatis.",
        sb_promo_btn: "Tambah Loker",
        modal_add_title: "Tambah Lowongan Baru",
        avatar_change: "Ganti foto profil",
        avatar_remove: "Hapus foto",
        avatar_ok: "Foto profil diperbarui.",
        avatar_err_type: "Pilih file gambar JPG, PNG, atau WebP.",
        avatar_err_size: "Ukuran gambar maksimal 5 MB.",
        avatar_err_read: "Gambar tidak bisa dibaca, coba file lain.",
        avatar_err_remove: "Gagal menghapus foto, coba lagi.",
        avatar_err_upload: "Gagal mengunggah foto, coba lagi.",
        title_change_pass: "Keamanan Password",
        desc_reset_pass: "Demi keamanan akun, password tidak diubah langsung di halaman ini. Klik tombol di bawah untuk mengirimkan tautan pemulihan dan instruksi reset password langsung ke email terdaftar kamu.",
        desc_email_target: "Tautan akan dikirim ke alamat email ini.",
        btn_send_reset: "Kirim Tautan Reset Password",
        title_light: "Mode Terang",
        title_dark: "Mode Gelap",
        cal_pick_date: "Pilih Tanggal",
        cal_pick_range: "Pilih Periode Tanggal",
        cal_last_30: "30 Hari Terakhir",
        cal_last_6m: "6 Bulan Terakhir",
        cal_invalid_title: "Tanggal tidak valid",
        cal_invalid: "Isi kedua tanggal, dan tanggal awal tidak boleh setelah tanggal akhir.",
        empty_banner_title: "Dashboard-mu masih kosong",
        empty_banner_text: "Simpan lowongan pertamamu, lalu metrik dan grafik akan terisi otomatis.",
        empty_banner_cta: "Tambah lowongan pertama",
        empty_period_title: "Tidak ada lamaran pada periode ini",
        empty_period_text: "Coba perluas rentang tanggalnya untuk melihat lamaranmu.",
        empty_period_cta: "Lihat 6 bulan terakhir",
empty_chart: "Belum ada lamaran pada rentang waktu grafik ini.",
        empty_deadline: "Tidak ada deadline dalam waktu dekat.",
        cal_from: "Dari Tanggal",
        cal_to: "Sampai Tanggal",
        cal_apply: "Terapkan Tanggal",
        aria_close: "Tutup",
        lbl_old_pass: "Password lama",
        lbl_new_pass: "Password baru",
        lbl_confirm_pass: "Konfirmasi Password",
        btn_save_pass: "Simpan password baru",
        title_appearance: "Tampilan & Bahasa",
        lbl_lang_pref: "Bahasa",
        lbl_theme_pref: "Tema",
        metric_vs_last: "vs periode lalu",
        metric_applied: "Total Dilamar",
        metric_response: "Response Rate",
        metric_interview: "Interview Rate",
        metric_days: "Hari Temu → Lamar",
        metric_ghosted: "Tanpa Kabar > 14 hr",
        metric_followup: "perlu follow-up",
        metric_deadline: "Deadline ≤ 7 hr",
        metric_unapplied: "belum dilamar",
        info_tag: "Info metrik",
        info_applied: "Jumlah lowongan yang sudah kamu lamar dari total lowongan yang kamu simpan.",
        info_response: "Persentase lamaranmu yang sudah dibalas oleh perusahaan.",
        info_interview: "Persentase lamaranmu yang berhasil lanjut sampai tahap interview.",
        info_days: "Rata-rata berapa hari kamu butuh dari menemukan lowongan sampai melamar, makin kecil makin baik.",
        info_ghosted: "Jumlah lamaran yang lebih dari 14 hari belum ada kabar, jadi mungkin perlu kamu follow-up.",
        info_deadline: "Jumlah lowongan yang belum kamu lamar padahal deadline-nya tinggal 7 hari atau kurang.",
        info_response_card: "Persentase lamaranmu yang dibalas perusahaan, dipecah per kelompok yang kamu pilih (sumber, industri, lokasi, dll). Berguna buat tahu jalur mana yang paling responsif.",
        info_dist_card: "Sebaran berapa hari kamu butuh dari menemukan lowongan sampai melamar. Kalau batang tertinggi ada di sisi kanan, berarti kamu cenderung menunda.",
        info_segment_card: "Tabel silang yang membandingkan response rate antar dua kategori lamaranmu, misalnya sumber × prioritas. Pilih sendiri baris dan kolomnya, tombol panah untuk menukar. Sel putus-putus artinya sampelnya kurang dari 3 lamaran.",
        info_prio_card: "Membandingkan prioritas yang kamu kasih ke tiap lowongan dengan hasil akhirnya: dapat respon, tanpa kabar, atau ditolak. n adalah jumlah lamaran di tiap prioritas.",
        info_loc_card: "Lokasi lowongan yang paling sering kamu lamar, ditampilkan di peta beserta persentasenya dari total lamaran.",
        info_table_card: "Lowongan yang belum kamu lamar, diurutkan dari deadline terdekat dan prioritas tinggi di atas.",
        info_weekly_card: "Jumlah lamaran yang kamu kirim per minggu atau per bulan (ganti lewat switch di bawah judul). Garis tren menunjukkan seberapa konsisten kamu melamar.",
        info_funnel_card: "Perbandingan jumlah lamaran yang kamu kirim dengan jumlah yang dapat respon dari perusahaan selama periode yang dipilih. Makin dekat dua garisnya, makin banyak lamaran yang dibalas.",
        chart_weekly_title: "Tren Lamaran",
        chart_weekly_desc: "Seberapa konsisten kamu melamar",
        bc_applied: "Lamaran",
        bc_trend: "Tren",
        bc_week: "Minggu",
        bc_month: "Bulan",
        chart_funnel_title: "Lamaran Dikirim vs Dibalas",
        chart_funnel_desc: "Lamaran terkirim vs respon yang masuk",
        lc_range_7: "7 Hari",
        lc_range_30: "30 Hari",
        lc_range_90: "3 Bulan",
        lc_applied: "Dilamar",
        lc_response: "Respon",
        funnel_applied: "Dilamar · 31",
        funnel_screening: "Screening · 13",
        funnel_interview: "Interview · 9",
        funnel_offering: "Offering · 3",
        funnel_accepted: "Diterima · 2",
        stat_response_title: "Response rate",
        stat_response_desc: "Kelompok yang paling menghasilkan panggilan",
        dc_group_by: "Kelompokkan per",
        dc_aria: "Grafik donat respon per",
        sm_dim_priority: "Prioritas",
        "v_Tinggi": "Tinggi",
        "v_Sedang": "Sedang",
        "v_Rendah": "Rendah",
        dc_total: "Total respon",
        dc_ring_resp: "Respon",
        dc_ring_applied: "Lamaran",
        dc_ring_ghost: "Tanpa respon",
        stat_industry_title: "Industri × Sistem Kerja",
        stat_industry_desc: "Segmen yang paling menerima profilmu",
        ind_tech: "Teknologi",
        ind_media: "Media & Kreatif",
        stat_segment_title: "Segmentasi lamaran",
        sm_rows: "Baris",
        sm_cols: "Kolom",
        sm_swap: "Tukar baris dan kolom",
        sm_dim_industry: "Industri",
        sm_dim_work_system: "Sistem Kerja",
        sm_dim_location: "Lokasi",
        sm_dim_contract: "Tipe Kontrak",
        sm_dim_source: "Sumber Lowongan",
        sm_other: "Lainnya",
        sm_unset: "Tidak diisi",
        sm_best_rate: "Paling responsif",
        sm_nodata: "Belum cukup data (min. 3 lamaran per segmen)",
        sm_note: "Sel putus-putus: sampel kurang dari 3 lamaran",
        sm_tip: "{r} dari {n} lamaran direspon",
        stat_dist_title: "Jeda Lamaran",
        stat_dist_desc: "Apakah kamu cenderung menunda?",
        stat_prio_title: "Prioritas vs hasil",
        stat_loc_title: "Top Location",
        loc_empty: "Belum ada data lokasi",
        loc_tip: "{n} lamaran",
        stat_list_title: "Listing",
        info_list_card: "Kapan lowongan ditambahkan. Makin pekat warnanya, makin banyak lowongan di jam itu. Arahkan kursor ke kotak untuk melihat jumlahnya.",
        list_week: "Minggu",
        list_month: "Bulan",
        list_year: "Tahun",
        list_less: "Sedikit",
        list_more: "Banyak",
        list_meta: "<b>{n}</b> lowongan · Update terakhir <b>{d}</b> pukul <b>{t}</b>",
        list_meta_empty: "Belum ada lowongan",
        list_tip: "{n} lowongan",
        list_prev: "Sebelumnya",
        list_next: "Berikutnya",
        stat_prio_desc: "Seberapa akurat penilaian prioritasmu?",
        prio_high: "Prioritas Tinggi",
        prio_med: "Prioritas Sedang",
        prio_low: "Prioritas Rendah",
        leg_resp: "Dapat respon",
        leg_ghost: "Tanpa kabar",
        leg_rej: "Ditolak",
        table_title: "Deadline terdekat",
        table_desc: "Belum dilamar, prioritas tinggi di atas",
        table_btn_all: "Lihat semua",
        th_company: "Perusahaan",
        th_position: "Posisi",
        th_priority: "Prioritas",
        th_deadline: "Deadline",
        th_sent: "Dikirim ke",
        job_1_pos: "UI Designer",
        job_2_pos: "Content Writer",
        job_3_pos: "Product Intern",
        pri_high: "Tinggi",
        pri_med: "Sedang",
        btn_apply: "Lamar"
    },
    en: {
        // ---- Auth pages & alert demo ----
        au_title_login: "Login - SAKA (Saya Akan Kerja)",
        au_title_register: "Sign Up - SAKA (Saya Akan Kerja)",
        au_title_forgot: "Forgot Password - SAKA (Saya Akan Kerja)",
        au_title_reset: "Reset Password - SAKA (Saya Akan Kerja)",
        au_title_alert: "Pop Up Alert Demo - SAKA",
        au_email: "Email",
        au_email_ph: "name@email.com",
        au_email_ph_short: "email",
        au_password: "Password",
        au_password_ph: "password",
        au_show_pass: "Show password",
        au_login_h2: "Login",
        au_login_forgot: "Forgot password?",
        au_login_cta: "Sign in",
        au_login_foot_a: "no account yet?",
        au_login_foot_b: "sign up here",
        au_login_h1_a: "Applied to jobs everywhere,",
        au_login_h1_b: "please hire me",
        au_login_h1_c: "pliss!",
        au_login_p: "Log in to see where your applications stand.",
        au_reg_h2: "Sign up",
        au_reg_confirm: "Confirm password",
        au_reg_cta: "Sign up",
        au_reg_foot_a: "Already have an account?",
        au_reg_foot_b: "Login",
        au_reg_h1_a: "just started job hunting?",
        au_reg_h1_b: "come on, make an account",
        au_reg_h1_c: "first",
        au_reg_p: "just an email and a password, the rest is easy.",
        au_fp_h2: "Reset password",
        au_fp_cta: "Send reset link",
        au_fp_foot: "Nothing yet? Check your spam folder.",
        au_back_login: "Back to login",
        au_fp_h1_a: "forgot your password?",
        au_fp_h1_b: "no worries,",
        au_fp_h1_c: "you can reset it.",
        au_fp_p: "enter your email and we'll send a link to create a new password.",
        au_rp_h2: "New password",
        au_rp_new: "New password",
        au_rp_confirm: "Confirm new password",
        au_rp_cta: "Save new password",
        au_rp_h1_a: "create a",
        au_rp_h1_b: "new password",
        au_rp_h1_c: "here",
        au_rp_p: "pick something easy to remember but hard for others to guess.",
        au_demo_h2: "Try the pop up",
        au_demo_success: "Success",
        au_demo_pending: "Processing",
        au_demo_error: "Error",
        au_demo_confirm: "Delete application (confirm)",
        au_demo_theme: "Switch light / dark theme",
        au_demo_h1_a: "pop up",
        au_demo_h1_b: "alert",
        au_demo_h1_c: "template",
        au_demo_p: "four types: success, processing, error, and confirmation. Call it from anywhere via",
        al_demo_saved_title: "Application saved!",
        al_demo_saved_msg: "Your application is on the list. Fingers crossed for good news.",
        al_demo_badge: "Applied",
        al_demo_detail: "View Details",
        al_demo_again: "Add Another",
        al_demo_pending_msg: "This is taking longer than usual. Hang tight.",
        al_demo_error_html: 'Try again or contact <a href="#">support</a> if the problem keeps happening.',
        al_demo_del_title: "Delete this application?",
        al_demo_del_html: 'The application and its notes will be <b class="al-danger">permanently lost</b>. Sure you want to continue?',
        al_demo_del_yes: "Yes, Delete",
        al_demo_del_no: "Cancel",
        al_demo_deleted_title: "Application deleted",
        al_demo_deleted_msg: "The data has been cleared from the list.",
        nav_dashboard: "▦ Dashboard",
        nav_kanban: "▤ Kanban",
        nav_master: "▩ Data Master",
        btn_logout: "Logout",
        header_label: "DASHBOARD",
        header_title_1: "how far along are your applications?",
        header_title_2: "check them right here.",
        kanban_label: "Kanban",
        kanban_title_1: "Track applications here,",
        kanban_title_2: "and add more.",
        profile_label: "Profile",
        profile_title_1: "your",
        profile_title_2: "account.",
        feat_main: "✨ CORE FEATURE",
        add_job_title: "Add New Job",
        add_job_desc: "Upload poster/screenshot images for automated AI extraction, or add data manually.",
        btn_upload_img: "Upload Job Image",
        btn_add_loker: "+ Add job",
        kb_search_ph: "Search company, position, or location...",
        kb_filter: "Filter",
        kb_filter_title: "Filter jobs",
        kb_filter_loc: "Location",
        kb_filter_src: "Source",
        kb_filter_all: "All",
        kb_filter_reset: "Reset filters",
        col_unapplied: "UNAPPLIED",
        col_applied: "APPLIED",
        col_screening: "SCREENING",
        col_interview: "INTERVIEW",
        col_offering: "OFFERING",
        col_accepted: "ACCEPTED",
        col_cancelled: "CANCELLED",
        col_rejected: "REJECTED",
        pos_ui: "UI Designer",
        pos_writer: "Content Writer",
        pos_fe: "Frontend Dev",
        pos_intern: "Product Intern",
        pos_ux: "UX Researcher",
        pos_designer: "Designer",
        loc_bandung: "Bandung",
        loc_remote: "Remote",
        loc_jakarta: "Jakarta",
        dl_nov: "Deadline Nov 8",
        portal_career: "Career site",
        modal_form_title: "Job Application Form",
        modal_form_desc: "Complete the job details below to record them into SAKA's Data Master & Kanban Board.",
        sec_1: "1. Main Information",
        sec_2: "2. Location, Contract & Compensation",
        sec_3: "3. Status, Priority & Timeline",
        sec_4: "4. Documents & Recruiter Contact",
        lbl_pos: "Job Title / Position *",
        lbl_comp: "Company Name *",
        lbl_ind: "Industry",
        lbl_source: "Job Source",
        lbl_loc: "Location",
        lbl_workstyle: "Work Style",
        lbl_contract: "Contract Type",
        lbl_link: "Job Link (URL)",
        lbl_min_salary: "Minimum Salary",
        lbl_max_salary: "Maximum Salary",
        lbl_status: "Application Status",
        lbl_prio: "Priority Scale",
        lbl_deadline: "Application Deadline",
        lbl_date_applied: "Date Applied",
        lbl_recruiter: "Recruiter Name",
        lbl_contact: "Recruiter Contact",
        lbl_files: "Required Documents:",
        chk_cv: "Requires CV",
        chk_portfolio: "Requires Portfolio",
        chk_cover: "Requires Cover Letter",
        chk_cert: "Requires Certificate",
        lbl_notes: "Additional Notes",
        btn_cancel: "Cancel",
        btn_save: "Save Data",
        lbl_username: "Username",
        lbl_email: "Email",
        btn_save_profile: "Save",
        mt_tab_data: "Data",
        mt_tab_opsi: "Options",
        mt_filter_title: "Filter Master Data",
        mt_f_salary: "Salary Range (Rp)",
        mt_f_deadline: "Deadline Date Range",
        mt_f_status: "Status",
        mt_f_porto: "Portfolio",
        mt_f_cover: "Cover Letter",
        mt_f_cert: "Certificate",
        mt_need: "Required",
        mt_noneed: "Not required",
        mt_reset: "Reset",
        mt_apply: "Apply",
        mt_th_found: "Date Found",
        mt_th_title: "Job Title",
        mt_th_company: "Company Name",
        mt_th_link: "Job Link",
        mt_th_sentto: "Application Sent To",
        mt_th_notes: "Notes",
        mt_th_image: "Image",
        mt_th_delete: "Delete",
        mt_show: "Show",
        mt_th_action: "Action",
        mt_add_option_hint: "Click to add a new option...",
        mt_min: "Min",
        mt_max: "Max",
        mt_from: "From",
        mt_to: "To",
        mt_ph_pos: "e.g.: Frontend Developer",
        mt_ph_comp: "e.g.: PT Maju Digital",
        mt_ph_ind: "e.g.: Technology / E-commerce",
        mt_ph_src: "e.g.: LinkedIn / JobStreet",
        mt_ph_loc: "e.g.: Jakarta / Bandung",
        mt_ph_ws: "e.g.: WFO / WFH / Hybrid",
        mt_ph_ct: "e.g.: Full-time / Internship",
        mt_ph_min: "e.g.: Rp 5,000,000",
        mt_ph_max: "e.g.: Rp 8,000,000",
        mt_ph_prio: "High / Medium / Low",
        mt_ph_rec: "e.g.: Rina Hartono",
        mt_ph_contact: "e.g.: rina@email.com",
        mt_aria_search: "Search",
        mt_aria_delrow: "Delete row",
        mt_aria_rows: "Rows per page",
        mt_aria_addopt: "Add new option",
        mt_aria_check: "check",
        mt_toast_link: "Link must start with http:// or https://",
        mt_toast_row: "Row #{n} saved",
        mt_toast_opt_empty: "Fill in at least one option column.",
        mt_toast_opt: "Option #{n} saved",
        mt_of: "{a}–{b} of {n}",
        mt_of_zero: "0 of 0",
        mt_add_loker_hint: "Click to add a new job...",
        mt_opsi_hint: "* Click a cell in the options table to edit it directly",
        mt_aria_delcell: "Delete this option",
        mt_del_title: "Delete option?",
        mt_del_msg: "Option {name} will be deleted. If a job has used it, it is moved to the archive.",
        mt_del_yes: "Yes, Delete",
        mt_del_done: "Deleted",
        mt_del_archived: "Archived",
        mt_err_save: "Could not save",
        mt_err_del: "Could not delete",
        mt_err_net: "Cannot reach the server.",
        err_sess_title: "Session ended",
        err_sess_401: "Please log in again to continue.",
        err_sess_419: "This page has been open too long. Reload it, then try again.",
        err_sess_login: "Log in again",
        err_sess_reload: "Reload",
        mt_stage_label: "Stage meaning",
        mt_stage_ph: "Stage meaning...",
        mt_toast_stage: "Pick a stage meaning for the new status.",
        mt_toast_opt_upd: "Option updated",
        mt_toast_opt_saved: "{n} option(s) saved",
        mt_delrow_title: "Delete job?",
        mt_delrow_msg: "This job will be removed from Master Data. Its status history is kept.",
        mt_delrow_done: "Job deleted.",
        master_label: "Master Data",
        master_title_1: "all your jobs,",
        master_title_2: "recorded here.",
        sb_lamaran: "Applications",
        sb_st_belum: "Not Applied Yet",
        sb_st_dilamar: "Applied",
        sb_st_screening: "Screening",
        sb_st_interview: "Interview",
        sb_st_offering: "Offering",
        sb_st_diterima: "Accepted",
        sb_st_batal: "Cancelled",
        sb_st_ditolak: "Rejected",
        sb_main: "Main",
        sb_account: "Account",
        sb_dashboard: "Dashboard",
        sb_kanban: "Kanban",
        sb_master: "Master Data",
        sb_profile: "Profile",
        sb_logout: "Log out",
        sb_toggle: "Resize sidebar",
        sb_expand: "Expand / collapse",
        sb_promo_title: "Add a Job",
        sb_promo_desc: "Log a new job or upload a poster image for automatic extraction.",
        sb_promo_btn: "Add Job",
        modal_add_title: "Add New Job",
        avatar_change: "Change profile photo",
        avatar_remove: "Remove photo",
        avatar_ok: "Profile photo updated.",
        avatar_err_type: "Choose a JPG, PNG, or WebP image.",
        avatar_err_size: "Image must be 5 MB or smaller.",
        avatar_err_read: "Could not read that image, try another file.",
        avatar_err_remove: "Could not remove the photo, please try again.",
        avatar_err_upload: "Upload failed, please try again.",
        title_change_pass: "Password Security",
        desc_reset_pass: "For your account's security, passwords are not changed directly on this page. Click the button below to send a recovery link and reset instructions to your registered email.",
        desc_email_target: "The link will be sent to this email address.",
        btn_send_reset: "Send Password Reset Link",
        title_light: "Light mode",
        title_dark: "Dark mode",
        cal_pick_date: "Pick dates",
        cal_pick_range: "Pick Date Range",
        cal_last_30: "Last 30 Days",
        cal_last_6m: "Last 6 Months",
        cal_invalid_title: "Invalid date",
        cal_invalid: "Fill in both dates, and the start date can't be after the end date.",
        empty_banner_title: "Your dashboard is still empty",
        empty_banner_text: "Save your first job and the metrics and charts will fill in automatically.",
        empty_banner_cta: "Add your first job",
        empty_period_title: "No applications in this period",
        empty_period_text: "Try widening the date range to see your applications.",
        empty_period_cta: "View last 6 months",
empty_chart: "No applications in this chart's date range yet.",
        empty_deadline: "No upcoming deadlines.",
        cal_from: "From Date",
        cal_to: "To Date",
        cal_apply: "Apply Dates",
        aria_close: "Close",
        lbl_old_pass: "Old password",
        lbl_new_pass: "New password",
        lbl_confirm_pass: "Confirm Password",
        btn_save_pass: "Save new password",
        title_appearance: "Appearance & Language",
        lbl_lang_pref: "Language",
        lbl_theme_pref: "Theme",
        metric_vs_last: "vs previous period",
        metric_applied: "Total Applied",
        metric_response: "Response Rate",
        metric_interview: "Interview Rate",
        metric_days: "Days Found → Apply",
        metric_ghosted: "No Response > 14 days",
        metric_followup: "needs follow-up",
        metric_deadline: "Deadline ≤ 7 days",
        metric_unapplied: "not applied",
        info_tag: "Metric info",
        info_applied: "How many jobs you have applied to, out of all the jobs you have saved.",
        info_response: "The percentage of your applications that a company has replied to.",
        info_interview: "The percentage of your applications that made it to the interview stage.",
        info_days: "On average, how many days it takes you to apply after finding a job. Lower is better.",
        info_ghosted: "Applications with no news for over 14 days, which may be worth a follow-up.",
        info_deadline: "Jobs you have not applied to yet whose deadline is 7 days away or less.",
        info_response_card: "The percentage of your applications that a company has replied to, split by the group you pick (source, industry, location, etc.). Handy for spotting which channels respond best.",
        info_dist_card: "How many days it takes you to apply after finding a job. If the tallest bar sits on the right, you tend to procrastinate.",
        info_segment_card: "A cross table comparing response rate across two categories of your applications, such as source × priority. Pick your own rows and columns, and use the arrow button to swap them. A dashed cell means fewer than 3 applications.",
        info_prio_card: "Compares the priority you gave each job with how it turned out: got a response, no news, or rejected. n is the number of applications at each priority.",
        info_loc_card: "The job locations you apply to most, shown on the map with their share of your total applications.",
        info_table_card: "Jobs you have not applied to yet, sorted by nearest deadline with high priority on top.",
        info_weekly_card: "How many applications you sent per week or per month (switch below the title). The trend line shows how consistently you apply.",
        info_funnel_card: "Compares the applications you sent with the ones that got a response over the selected period. The closer the two lines, the more of your applications get replies.",
        chart_weekly_title: "Application Trend",
        chart_weekly_desc: "How consistently you apply",
        bc_applied: "Applications",
        bc_trend: "Trend",
        bc_week: "Week",
        bc_month: "Month",
        chart_funnel_title: "Applications Sent vs Replied",
        chart_funnel_desc: "Applications sent vs responses received",
        lc_range_7: "7 Days",
        lc_range_30: "30 Days",
        lc_range_90: "3 Months",
        lc_applied: "Applied",
        lc_response: "Responses",
        funnel_applied: "Applied · 31",
        funnel_screening: "Screening · 13",
        funnel_interview: "Interview · 9",
        funnel_offering: "Offering · 3",
        funnel_accepted: "Accepted · 2",
        stat_response_title: "Response rate",
        stat_response_desc: "Groups generating the most callbacks",
        dc_group_by: "Group by",
        dc_aria: "Response donut chart by",
        sm_dim_priority: "Priority",
        "v_Tinggi": "High",
        "v_Sedang": "Medium",
        "v_Rendah": "Low",
        dc_total: "Total responses",
        dc_ring_resp: "Responded",
        dc_ring_applied: "Applied",
        dc_ring_ghost: "No response",
        stat_industry_title: "Industry × Work Style",
        stat_industry_desc: "Segments most welcoming to your profile",
        ind_tech: "Technology",
        ind_media: "Media & Creative",
        stat_segment_title: "Application segments",
        sm_rows: "Rows",
        sm_cols: "Columns",
        sm_swap: "Swap rows and columns",
        sm_dim_industry: "Industry",
        sm_dim_work_system: "Work Style",
        sm_dim_location: "Location",
        sm_dim_contract: "Contract Type",
        sm_dim_source: "Job Source",
        sm_other: "Others",
        sm_unset: "Not set",
        sm_best_rate: "Most responsive",
        sm_nodata: "Not enough data yet (min. 3 applications per segment)",
        sm_note: "Dashed cells: fewer than 3 applications",
        sm_tip: "{r} of {n} applications got a response",
        "v_Teknologi": "Technology",
        "v_Media & Kreatif": "Media & Creative",
        "v_Keuangan": "Finance",
        "v_Pendidikan": "Education",
        "v_Magang": "Internship",
        "v_Kontrak": "Contract",
        stat_dist_title: "Application Lag",
        stat_dist_desc: "Do you tend to procrastinate?",
        stat_prio_title: "Priority vs outcome",
        stat_loc_title: "Top Locations",
        loc_empty: "No location data yet",
        loc_tip: "{n} applications",
        stat_list_title: "Listings",
        info_list_card: "When listings were added. The darker the cell, the more listings at that hour. Hover a cell to see the count.",
        list_week: "Week",
        list_month: "Month",
        list_year: "Year",
        list_less: "Less",
        list_more: "More",
        list_meta: "<b>{n}</b> listings · Last update on <b>{d}</b> at <b>{t}</b>",
        list_meta_empty: "No listings yet",
        list_tip: "{n} listings",
        list_prev: "Previous",
        list_next: "Next",
        stat_prio_desc: "How accurate is your priority rating?",
        prio_high: "High Priority",
        prio_med: "Medium Priority",
        prio_low: "Low Priority",
        leg_resp: "Got response",
        leg_ghost: "No news",
        leg_rej: "Rejected",
        table_title: "Upcoming deadlines",
        table_desc: "Unapplied, high priority on top",
        table_btn_all: "View all",
        th_company: "Company",
        th_position: "Position",
        th_priority: "Priority",
        th_deadline: "Deadline",
        th_sent: "Sent to",
        job_1_pos: "UI Designer",
        job_2_pos: "Content Writer",
        job_3_pos: "Product Intern",
        pri_high: "High",
        pri_med: "Medium",
        btn_apply: "Apply"
    }
};

// ===================================================================
// PREFERENSI GLOBAL: TEMA (light/dark) & BAHASA (id/en)
// Sumber kebenaran = localStorage ('saka_theme', 'saka_lang').
// Toggle di halaman mana pun (dashboard / profil / dll) cukup memanggil
// applyTheme() / setLanguage(); semua toggle lain ikut sinkron, dan halaman
// lain membaca nilai yang sama saat dibuka (juga lewat tombol Back & tab lain).
// ===================================================================
const SAKA_THEMES = ['light', 'dark'];
const SAKA_LANGS = ['id', 'en'];

function sakaGet(key, fallback, allowed) {
    let v = null;
    try { v = localStorage.getItem(key); } catch (e) { /* storage diblokir */ }
    return allowed.includes(v) ? v : fallback;
}
function sakaSet(key, value) {
    try { localStorage.setItem(key, value); } catch (e) { /* abaikan */ }
}

// ---- SIMPAN PREFERENSI KE SERVER (hanya dari klik toggle; diam-diam gagal kalau offline/tamu) ----
let sakaPrefTimer = null;
let sakaPrefPending = {};
function sakaSavePreference(change) {
    if (!window.sakaPrefUrl) return;
    Object.assign(sakaPrefPending, change);
    clearTimeout(sakaPrefTimer);
    sakaPrefTimer = setTimeout(async () => {
        const body = sakaPrefPending;
        sakaPrefPending = {};
        try {
            await sakaApi(window.sakaPrefUrl, 'PATCH', body);
        } catch (e) { /* abaikan: tampilan sudah berubah, tersimpan lokal */ }
    }, 300);
}

// ---- TEMA ----------------------------------------------------------
function syncThemeButtons(theme) {
    // Dukung id dashboard (#theme-light/#theme-dark) & profil (#profile-theme-*)
    [['theme-light', 'theme-dark'], ['profile-theme-light', 'profile-theme-dark']].forEach(([l, d]) => {
        const lightBtn = document.getElementById(l);
        const darkBtn = document.getElementById(d);
        if (lightBtn) lightBtn.classList.toggle('on', theme === 'light');
        if (darkBtn) darkBtn.classList.toggle('on', theme === 'dark');
    });
}

function applyTheme(theme, persist = true) {
    if (!SAKA_THEMES.includes(theme)) theme = 'light';
    document.documentElement.setAttribute('data-theme', theme);
    if (persist) sakaSet('saka_theme', theme);
    syncThemeButtons(theme);
}

function setupThemeSwitcher() {
    [['theme-light', 'theme-dark'], ['profile-theme-light', 'profile-theme-dark']].forEach(([l, d]) => {
        const lightBtn = document.getElementById(l);
        const darkBtn = document.getElementById(d);
        if (lightBtn) lightBtn.addEventListener('click', () => { applyTheme('light'); sakaSavePreference({ theme: 'light' }); });
        if (darkBtn) darkBtn.addEventListener('click', () => { applyTheme('dark'); sakaSavePreference({ theme: 'dark' }); });
    });
}

// ---- BAHASA --------------------------------------------------------
function syncLangButtons(lang) {
    document.querySelectorAll('#lang-switch span[data-lang], #profile-lang-switch span[data-lang]').forEach(s => {
        s.classList.toggle('on', s.getAttribute('data-lang') === lang);
    });
}

function setLanguage(lang, persist = true) {
    if (!SAKA_LANGS.includes(lang)) lang = 'id';
    const dict = translations[lang] || translations.id;

    document.documentElement.setAttribute('lang', lang);
    document.querySelectorAll('[data-i18n]').forEach(el => {
        const key = el.getAttribute('data-i18n');
        if (dict[key] !== undefined) el.textContent = dict[key];
    });
    document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
        const key = el.getAttribute('data-i18n-placeholder');
        if (dict[key] !== undefined) el.setAttribute('placeholder', dict[key]);
    });
    document.querySelectorAll('[data-i18n-title]').forEach(el => {
        const key = el.getAttribute('data-i18n-title');
        if (dict[key] !== undefined) el.setAttribute('title', dict[key]);
    });
    document.querySelectorAll('[data-i18n-tip]').forEach(el => {
        const key = el.getAttribute('data-i18n-tip');
        if (dict[key] !== undefined) el.setAttribute('data-tip', dict[key]);
    });
    document.querySelectorAll('[data-i18n-aria]').forEach(el => {
        const key = el.getAttribute('data-i18n-aria');
        if (dict[key] !== undefined) el.setAttribute('aria-label', dict[key]);
    });
    const pt = document.querySelector('title[data-i18n-title-key]');
    if (pt) {
        const tv = dict[pt.getAttribute('data-i18n-title-key')];
        if (tv !== undefined) document.title = tv;
    }

    if (persist) sakaSet('saka_lang', lang);
    syncLangButtons(lang);
    document.dispatchEvent(new CustomEvent('saka:langchange', { detail: { lang } }));
}

function setupLanguageSwitcher() {
    document.querySelectorAll('#lang-switch span[data-lang], #profile-lang-switch span[data-lang]').forEach(span => {
        span.addEventListener('click', () => { const lg = span.getAttribute('data-lang'); setLanguage(lg); sakaSavePreference({ locale: lg }); });
    });
}


// Helper terjemahan global (dipakai skrip inline di blade, mis. toast & teks dinamis)
// Contoh: sakaT('mt_toast_row', { n: 3 })
window.sakaT = function (key, vars) {
    const lang = sakaGet('saka_lang', 'id', SAKA_LANGS);
    let str = (translations[lang] || translations.id)[key];
    if (str === undefined) str = translations.id[key] !== undefined ? translations.id[key] : key;
    if (vars) Object.keys(vars).forEach(k => { str = str.split('{' + k + '}').join(vars[k]); });
    return str;
};

// Dipakai halaman di luar app.js (mis. alert-demo). Preferensi tetap tersimpan di localStorage.
window.sakaApplyTheme = (theme) => applyTheme(theme);
window.sakaSetLanguage = (lang) => setLanguage(lang);

// ---- INIT + SINKRONISASI -------------------------------------------
function initPreferences() {
    const theme = sakaGet('saka_theme', 'light', SAKA_THEMES);
    const lang = sakaGet('saka_lang', 'id', SAKA_LANGS);

    setupThemeSwitcher();
    setupLanguageSwitcher();
    applyTheme(theme, false);
    setLanguage(lang, false);

    // Tab/jendela lain mengubah preferensi -> ikut berubah di sini
    window.addEventListener('storage', (e) => {
        if (e.key === 'saka_theme') applyTheme(sakaGet('saka_theme', 'light', SAKA_THEMES), false);
        if (e.key === 'saka_lang') setLanguage(sakaGet('saka_lang', 'id', SAKA_LANGS), false);
    });

    // Tombol Back/Forward (bfcache) -> baca ulang preferensi terbaru
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        applyTheme(sakaGet('saka_theme', 'light', SAKA_THEMES), false);
        setLanguage(sakaGet('saka_lang', 'id', SAKA_LANGS), false);
        const wrapper = document.querySelector('.login-page-wrapper, .dashboard-wrapper');
        if (wrapper) { wrapper.style.opacity = ''; wrapper.style.filter = ''; wrapper.style.transform = ''; }
    });
}

function setupPasswordToggle(btnId, inputId) {
    const toggleBtn = document.getElementById(btnId);
    const passwordInput = document.getElementById(inputId);

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            toggleBtn.classList.toggle('show-password', type === 'text');
        });
    }
}

// ===================================================================
// LINE CHART: Funnel Konversi (Dilamar vs Respon)
// ===================================================================
function setupLineChart() {
    const wrap = document.getElementById('lc-wrap');
    const svg = document.getElementById('lc-svg');
    const tip = document.getElementById('lc-tip');
    const rangeSwitch = document.getElementById('lc-range');
    if (!wrap || !svg || !tip) return;

    const PINK = '#F0589A';
    const PURPLE = '#A56BEA';
    const H = 220;
    const PAD = { l: 30, r: 10, t: 14, b: 28 };

    // ---- DATA ----------------------------------------------------
    // Data dari server (BuildDashboardChartsAction), dikirim lewat <script> di dashboard.blade.php:
    // window.sakaLineChartData = { "7": [{date:"2026-10-29", applied:2, resp:1}, ...], "30": [...], "90": [...] }
    // date = hari terakhir blok. Tanpa data, Blade tidak menggambar kartu ini sama sekali.
    const externalData = window.sakaLineChartData;
    if (!externalData) return;

    const DATA = Object.fromEntries(Object.entries(externalData).map(([k, rows]) => [
        k, rows.map(r => ({ date: new Date(r.date + 'T00:00:00'), applied: r.applied, resp: r.resp }))
    ]));

    // ---- STATE ---------------------------------------------------
    let range = '30';
    let W = 0;
    let rows = [];
    let xs = [], ya = [], yr = [];
    let activeIdx = 0;
    let animNext = true, animWait = true;   // animasi masuk: sekali saat terlihat, lalu tiap ganti periode

    const lang = () => localStorage.getItem('saka_lang') || 'id';
    const t = (key) => (translations[lang()] || translations.id)[key] || key;
    const locale = () => (lang() === 'en' ? 'en-US' : 'id-ID');
    const fmtShort = (d) => d.toLocaleDateString(locale(), { day: 'numeric', month: 'short' });
    const fmtFull = (d) => d.toLocaleDateString(locale(), { day: 'numeric', month: 'short', year: 'numeric' });

    // Kurva halus yang tidak "overshoot" (monotone cubic)
    function curvePath(p) {
        const n = p.length;
        if (n < 2) return '';
        const dx = [], m = [], tg = [];
        for (let i = 0; i < n - 1; i++) {
            dx[i] = p[i + 1][0] - p[i][0];
            m[i] = (p[i + 1][1] - p[i][1]) / dx[i];
        }
        tg[0] = m[0];
        tg[n - 1] = m[n - 2];
        for (let i = 1; i < n - 1; i++) {
            tg[i] = m[i - 1] * m[i] <= 0 ? 0 : (m[i - 1] + m[i]) / 2;
        }
        for (let i = 0; i < n - 1; i++) {
            if (m[i] === 0) { tg[i] = 0; tg[i + 1] = 0; continue; }
            const a = tg[i] / m[i], b = tg[i + 1] / m[i], s = a * a + b * b;
            if (s > 9) {
                const k = 3 / Math.sqrt(s);
                tg[i] = k * a * m[i];
                tg[i + 1] = k * b * m[i];
            }
        }
        let d = `M${p[0][0]},${p[0][1]}`;
        for (let i = 0; i < n - 1; i++) {
            const h = dx[i] / 3;
            d += ` C${p[i][0] + h},${p[i][1] + tg[i] * h} ${p[i + 1][0] - h},${p[i + 1][1] - tg[i + 1] * h} ${p[i + 1][0]},${p[i + 1][1]}`;
        }
        return d;
    }

    function render() {
        W = wrap.clientWidth;
        rows = DATA[range] || [];
        if (!W || rows.length < 2) return;

        const n = rows.length;
        const L = PAD.l, R = W - PAD.r, T = PAD.t, B = H - PAD.b;
        const maxVal = Math.max(...rows.map(r => r.applied), ...rows.map(r => r.resp), 1);
        const step = Math.max(1, Math.ceil(maxVal / 4));
        const top = step * 4;

        const X = (i) => L + (i * (R - L)) / (n - 1);
        const Y = (v) => B - (v / top) * (B - T);

        xs = rows.map((_, i) => X(i));
        ya = rows.map(r => Y(r.applied));
        yr = rows.map(r => Y(r.resp));

        const pa = xs.map((x, i) => [x, ya[i]]);
        const pr = xs.map((x, i) => [x, yr[i]]);
        const la = curvePath(pa);
        const lr = curvePath(pr);
        const area = (d) => `${d} L${R},${B} L${L},${B} Z`;

        // Grid + label sumbu Y
        let grid = '';
        for (let k = 0; k <= 4; k++) {
            const v = step * k;
            const y = Y(v);
            grid += `<line class="${k === 0 ? 'lc-grid-base' : 'lc-grid-line'}" x1="${L}" x2="${R}" y1="${y}" y2="${y}"/>` +
                    `<text class="lc-axis-text" x="${L - 8}" y="${y + 3}" text-anchor="end">${v}</text>`;
        }

        // Label sumbu X (4-5 tick merata)
        const tickCount = Math.min(n, W < 340 ? 4 : 5);
        let xl = '';
        for (let k = 0; k < tickCount; k++) {
            const i = Math.round((k * (n - 1)) / (tickCount - 1));
            const anchor = k === 0 ? 'start' : (k === tickCount - 1 ? 'end' : 'middle');
            xl += `<text class="lc-axis-text" x="${xs[i]}" y="${H - 8}" text-anchor="${anchor}">${fmtShort(rows[i].date)}</text>`;
        }

        const play = animNext, wait = animWait;
        animNext = false; animWait = false;
        sakaSettle(svg);

        svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
        svg.innerHTML = `
            <defs>
                <linearGradient id="lcAreaApplied" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="${PINK}" stop-opacity=".30"/>
                    <stop offset="1" stop-color="${PINK}" stop-opacity="0"/>
                </linearGradient>
                <linearGradient id="lcAreaResponse" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="${PURPLE}" stop-opacity=".32"/>
                    <stop offset="1" stop-color="${PURPLE}" stop-opacity="0"/>
                </linearGradient>
            </defs>
            ${grid}${xl}
            <path class="lc-area" d="${area(la)}" fill="url(#lcAreaApplied)"/>
            <path class="lc-area lc-area--r" d="${area(lr)}" fill="url(#lcAreaResponse)"/>
            <path class="lc-line" d="${la}" pathLength="1" fill="none" stroke="${PINK}" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"/>
            <path class="lc-line lc-line--r" d="${lr}" pathLength="1" fill="none" stroke="${PURPLE}" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"/>
            <g id="lc-hover">
                <line id="lc-vline" class="lc-vline" x1="0" x2="0" y1="${T}" y2="${B}"/>
                <circle id="lc-dot-a" class="lc-hover-dot" cx="0" cy="0" r="3.5" stroke="${PINK}"/>
                <circle id="lc-dot-r" class="lc-hover-dot" cx="0" cy="0" r="3.5" stroke="${PURPLE}"/>
            </g>`;

        activeIdx = Math.min(activeIdx, n - 1);
        showAt(n - 2); // default: titik kedua dari kanan, seperti contoh desain
        if (play) sakaPlay(svg, wait);
    }

    function showAt(i) {
        if (!rows.length) return;
        i = Math.max(0, Math.min(rows.length - 1, i));
        activeIdx = i;
        const x = xs[i];

        const vline = svg.querySelector('#lc-vline');
        const dotA = svg.querySelector('#lc-dot-a');
        const dotR = svg.querySelector('#lc-dot-r');
        if (!vline || !dotA || !dotR) return;

        // pakai transform (bukan cx/cy) supaya garis & titik bisa meluncur halus (lihat CSS)
        vline.style.transform = `translateX(${x}px)`;
        dotA.style.transform = `translate(${x}px, ${ya[i]}px)`;
        dotR.style.transform = `translate(${x}px, ${yr[i]}px)`;

        const r = rows[i];
        tip.innerHTML = `
            <div class="lc-tip-date">${fmtFull(r.date)}</div>
            <div class="lc-tip-row"><i class="lc-dot lc-dot-applied"></i><b>${r.applied}</b> ${t('lc_applied').toLowerCase()}</div>
            <div class="lc-tip-row"><i class="lc-dot lc-dot-response"></i><b>${r.resp}</b> ${t('lc_response').toLowerCase()}</div>`;
        tip.style.display = 'block';

        const tw = tip.offsetWidth;
        const th = tip.offsetHeight;
        const left = Math.min(Math.max(x - tw / 2, 0), W - tw);
        const highest = Math.min(ya[i], yr[i]);
        let topPos = highest - th - 12;
        if (topPos < 0) topPos = Math.max(ya[i], yr[i]) + 12; // kalau mentok atas, taruh di bawah titik
        tip.style.left = left + 'px';
        tip.style.top = topPos + 'px';
    }

    function indexFromPointer(e) {
        const rect = svg.getBoundingClientRect();
        const px = e.clientX - rect.left;
        const L = PAD.l, R = W - PAD.r;
        return Math.round(((px - L) / (R - L)) * (rows.length - 1));
    }

    // ---- EVENTS --------------------------------------------------
    wrap.addEventListener('pointermove', (e) => showAt(indexFromPointer(e)));
    wrap.addEventListener('pointerdown', (e) => showAt(indexFromPointer(e)));
    wrap.addEventListener('pointerleave', () => showAt(rows.length - 2));
    wrap.addEventListener('pointerenter', () => wrap.classList.add('is-hover'));
    wrap.addEventListener('pointerleave', () => wrap.classList.remove('is-hover'));

    if (rangeSwitch) {
        rangeSwitch.querySelectorAll('span[data-range]').forEach(btn => {
            btn.addEventListener('click', () => {
                rangeSwitch.querySelectorAll('span').forEach(s => s.classList.remove('on'));
                btn.classList.add('on');
                range = btn.getAttribute('data-range');
                animNext = true;
                render();
            });
        });
    }

    // Ganti bahasa -> label tanggal & tooltip ikut berubah
    onPage(document, 'saka:langchange', render);

    // Responsif: gambar ulang saat lebar kartu berubah
    let raf = 0;
    const scheduleRender = () => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(render);
    };
    if ('ResizeObserver' in window) {
        new ResizeObserver(scheduleRender).observe(wrap);
    } else {
        onPage(window, 'resize', scheduleRender);
    }

    render();
}

// ===================================================================
// BAR + LINE CHART: Lamaran per minggu / bulan
// ===================================================================
function setupApplicationsChart() {
    const wrap = document.getElementById('bc-wrap');
    const svg = document.getElementById('bc-svg');
    const tip = document.getElementById('bc-tip');
    const rangeSwitch = document.getElementById('bc-range');
    if (!wrap || !svg || !tip) return;

    const PINK = '#F0589A';
    const H = 220;
    const LINE_GAP = 14; // jarak garis pink di atas puncak batang (px)
    const PAD = { l: 30, r: 10, t: 22, b: 28 };

    // ---- DATA ----------------------------------------------------
    // Data dari server (BuildDashboardChartsAction), dikirim lewat <script> di dashboard.blade.php:
    // window.sakaApplicationsChartData = {
    //   week:  [{date:"2026-09-14", count:4}, ...],   // date = hari pertama blok 7 hari
    //   month: [{date:"2026-06-01", count:5}, ...]    // date = tanggal 1 bulan tsb
    // }
    // Tanpa data, Blade tidak menggambar kartu ini sama sekali.
    const ext = window.sakaApplicationsChartData;
    if (!ext) return;

    const parse = (rows) => rows.map(r => ({ date: new Date(r.date + 'T00:00:00'), count: r.count }));
    const DATA = { week: parse(ext.week || []), month: parse(ext.month || []) };

    // ---- STATE ---------------------------------------------------
    let range = 'week';
    let W = 0;
    let rows = [], xs = [], barTops = [], lineY = [];
    let activeIdx = 0;
    let animNext = true, animWait = true;   // animasi masuk: sekali saat terlihat, lalu tiap ganti periode

    const lang = () => localStorage.getItem('saka_lang') || 'id';
    const t = (key) => (translations[lang()] || translations.id)[key] || key;
    const locale = () => (lang() === 'en' ? 'en-US' : 'id-ID');
    const fmtDay = (d) => d.toLocaleDateString(locale(), { day: 'numeric', month: 'short' });
    const fmtMonth = (d) => d.toLocaleDateString(locale(), { month: 'short' });
    const fmtMonthFull = (d) => d.toLocaleDateString(locale(), { month: 'long', year: 'numeric' });
    const tickLabel = (d) => (range === 'week' ? fmtDay(d) : fmtMonth(d));
    const tipTitle = (d) => {
        if (range === 'month') return fmtMonthFull(d);
        const e = new Date(d);
        e.setDate(d.getDate() + 6);
        return `${fmtDay(d)} – ${e.toLocaleDateString(locale(), { day: 'numeric', month: 'short', year: 'numeric' })}`;
    };

    // Kurva halus melengkung (Catmull-Rom -> bezier) lewat semua titik
    function curvePath(p) {
        const n = p.length;
        if (n < 2) return '';
        let d = `M${p[0][0]},${p[0][1]}`;
        for (let i = 0; i < n - 1; i++) {
            const p0 = p[i - 1] || p[i], p1 = p[i], p2 = p[i + 1], p3 = p[i + 2] || p2;
            const c1x = p1[0] + (p2[0] - p0[0]) / 6, c1y = p1[1] + (p2[1] - p0[1]) / 6;
            const c2x = p2[0] - (p3[0] - p1[0]) / 6, c2y = p2[1] - (p3[1] - p1[1]) / 6;
            d += ` C${c1x},${c1y} ${c2x},${c2y} ${p2[0]},${p2[1]}`;
        }
        return d;
    }

    function render() {
        W = wrap.clientWidth;
        rows = DATA[range] || [];
        if (!W || rows.length < 2) return;

        const n = rows.length;
        const L = PAD.l, R = W - PAD.r, T = PAD.t, B = H - PAD.b;

        const maxVal = Math.max(...rows.map(r => r.count), 1);
        const step = Math.max(1, Math.ceil(maxVal / 4));
        const top = step * 4;
        const Y = (v) => B - (v / top) * (B - T);

        const slot = (R - L) / n;
        const barW = Math.min(30, slot * 0.56);
        xs = rows.map((_, i) => L + slot * (i + 0.5));
        barTops = rows.map(r => Y(r.count));
        lineY = barTops.map(y => y - LINE_GAP); // garis melayang tepat di atas batang

        // Grid + label sumbu Y
        let grid = '';
        for (let k = 0; k <= 4; k++) {
            const v = step * k;
            const y = Y(v);
            grid += `<line class="${k === 0 ? 'lc-grid-base' : 'lc-grid-line'}" x1="${L}" x2="${R}" y1="${y}" y2="${y}"/>` +
                    `<text class="lc-axis-text" x="${L - 8}" y="${y + 3}" text-anchor="end">${v}</text>`;
        }

        // Label sumbu X (lewati satu kalau slot terlalu sempit)
        const skip = slot < 44 ? 2 : 1;
        let xl = '';
        rows.forEach((r, i) => {
            if ((n - 1 - i) % skip !== 0) return;
            xl += `<text class="lc-axis-text" x="${xs[i]}" y="${H - 8}" text-anchor="middle">${tickLabel(r.date)}</text>`;
        });

        // Batang (sudut atas membulat)
        let bars = '';
        rows.forEach((r, i) => {
            const h = B - barTops[i];
            if (h <= 0) return;
            const x = xs[i] - barW / 2;
            const rad = Math.min(8, barW / 2, h);
            bars += `<path d="M${x},${B} V${barTops[i] + rad} A${rad},${rad} 0 0 1 ${x + rad},${barTops[i]} H${x + barW - rad} A${rad},${rad} 0 0 1 ${x + barW},${barTops[i] + rad} V${B} Z" class="bc-bar" data-i="${i}" style="--i:${i}" fill="url(#bcBar)"/>`;
        });

        // Garis tren + titik penanda (awal, tengah, akhir)
        const linePath = curvePath(xs.map((x, i) => [x, lineY[i]]));
        const marks = [0, Math.floor((n - 1) / 2), n - 1]
            .map(i => `<circle class="bc-mark" cx="${xs[i]}" cy="${lineY[i]}" r="4" fill="${PINK}"/>`).join('');

        const play = animNext, wait = animWait;
        animNext = false; animWait = false;
        sakaSettle(svg);

        svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
        svg.innerHTML = `
            <defs>
                <linearGradient id="bcBar" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#9B7BEA"/>
                    <stop offset="1" stop-color="#CDBCF5"/>
                </linearGradient>
            </defs>
            ${grid}${xl}${bars}
            <path class="bc-line" d="${linePath}" pathLength="1" fill="none" stroke="${PINK}" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"/>
            ${marks}
            <g id="bc-hover">
                <line id="bc-vline" class="lc-vline" x1="0" x2="0" y1="${T}" y2="${B}"/>
                <circle id="bc-dot" class="bc-mark bc-mark-active" cx="0" cy="0" r="6" fill="${PINK}"/>
            </g>`;

        activeIdx = n - 1; // default: periode terakhir, seperti contoh desain
        showAt(activeIdx);
        if (play) sakaPlay(svg, wait);
    }

    function showAt(i) {
        if (!rows.length) return;
        i = Math.max(0, Math.min(rows.length - 1, i));
        activeIdx = i;
        const x = xs[i];

        const vline = svg.querySelector('#bc-vline');
        const dot = svg.querySelector('#bc-dot');
        if (!vline || !dot) return;

        // transform (bukan cx/cy) supaya garis & titik meluncur halus; batang aktif ikut disorot
        vline.style.transform = `translateX(${x}px)`;
        dot.style.transform = `translate(${x}px, ${lineY[i]}px)`;
        svg.querySelectorAll('.bc-bar').forEach(b => b.classList.toggle('is-active', +b.dataset.i === i));

        const r = rows[i];
        tip.innerHTML = `
            <div class="lc-tip-date">${tipTitle(r.date)}</div>
            <div class="lc-tip-row"><i class="lc-dot bc-dot-bar"></i><b>${r.count}</b> ${t('bc_applied').toLowerCase()}</div>`;
        tip.style.display = 'block';

        const tw = tip.offsetWidth;
        const th = tip.offsetHeight;
        const left = Math.min(Math.max(x - tw / 2, 0), W - tw);
        const highest = Math.min(barTops[i], lineY[i]);
        let topPos = highest - th - 12;
        if (topPos < 0) topPos = Math.max(barTops[i], lineY[i]) + 12;
        tip.style.left = left + 'px';
        tip.style.top = topPos + 'px';
    }

    function indexFromPointer(e) {
        const rect = svg.getBoundingClientRect();
        const px = e.clientX - rect.left;
        const L = PAD.l, R = W - PAD.r;
        return Math.floor(((px - L) / (R - L)) * rows.length);
    }

    // ---- EVENTS --------------------------------------------------
    wrap.addEventListener('pointermove', (e) => showAt(indexFromPointer(e)));
    wrap.addEventListener('pointerdown', (e) => showAt(indexFromPointer(e)));
    wrap.addEventListener('pointerleave', () => showAt(rows.length - 1));
    wrap.addEventListener('pointerenter', () => wrap.classList.add('is-hover'));
    wrap.addEventListener('pointerleave', () => wrap.classList.remove('is-hover'));

    // Switch periode (Minggu / Bulan)
    if (rangeSwitch) {
        rangeSwitch.querySelectorAll('span[data-range]').forEach(btn => {
            btn.addEventListener('click', () => {
                rangeSwitch.querySelectorAll('span').forEach(s => s.classList.remove('on'));
                btn.classList.add('on');
                range = btn.getAttribute('data-range');
                animNext = true;
                render();
            });
        });
    }

    // Ganti bahasa -> label tanggal & tooltip ikut berubah
    onPage(document, 'saka:langchange', render);

    // Responsif: gambar ulang saat lebar kartu berubah
    let raf = 0;
    const scheduleRender = () => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(render);
    };
    if ('ResizeObserver' in window) {
        new ResizeObserver(scheduleRender).observe(wrap);
    } else {
        onPage(window, 'resize', scheduleRender);
    }

    render();
}

// ===================================================================
// DATA CONTOH LAMARAN (dipakai donut & matrix segmentasi)
// ===================================================================
// Untuk data asli dari Laravel, isi sebelum app.js jalan, satu objek per lamaran:
// window.sakaSegmentData = [{ industry:"Teknologi", work_system:"WFH", location:"Remote",
//     contract:"Full-time", source:"LinkedIn", priority:"Tinggi", responded:1 }, ...]
// responded: 1/true kalau lamaran mendapat respon, 0/false kalau belum.
const SAKA_SAMPLE_APPLICATIONS = [
        ["Teknologi", "Hybrid", "Bandung", "Magang", "LinkedIn", 1, "Tinggi"],
        ["Teknologi", "WFO", "Jakarta", "Kontrak", "LinkedIn", 0, "Sedang"],
        ["Teknologi", "Hybrid", "Jakarta", "Freelance", "LinkedIn", 1, "Sedang"],
        ["Teknologi", "WFO", "Remote", "Full-time", "LinkedIn", 0, "Rendah"],
        ["Pendidikan", "Hybrid", "Bandung", "Magang", "JobStreet", 0, "Tinggi"],
        ["E-commerce", "Hybrid", "Remote", "Full-time", "LinkedIn", 0, "Sedang"],
        ["Media & Kreatif", "WFH", "Remote", "Full-time", "Glints", 1, "Rendah"],
        ["Teknologi", "WFO", "Jakarta", "Magang", "Glints", 0, "Tinggi"],
        ["Media & Kreatif", "WFO", "Jakarta", "Magang", "LinkedIn", 0, "Sedang"],
        ["Teknologi", "WFH", "Surabaya", "Kontrak", "Kalibrr", 0, "Sedang"],
        ["Teknologi", "WFH", "Jakarta", "Magang", "Glints", 1, "Rendah"],
        ["Teknologi", "WFO", "Jakarta", "Full-time", "Glints", 1, "Tinggi"],
        ["Teknologi", "WFH", "Remote", "Full-time", "LinkedIn", 1, "Sedang"],
        ["Media & Kreatif", "Hybrid", "Bandung", "Full-time", "LinkedIn", 0, "Rendah"],
        ["Teknologi", "WFO", "Remote", "Magang", "Glints", 0, "Tinggi"],
        ["Pendidikan", "WFH", "Remote", "Magang", "LinkedIn", 1, "Sedang"],
        ["Pendidikan", "WFO", "Jakarta", "Full-time", "LinkedIn", 0, "Sedang"],
        ["E-commerce", "WFH", "Remote", "Full-time", "Glints", 0, "Rendah"],
        ["Teknologi", "Hybrid", "Bandung", "Full-time", "LinkedIn", 0, "Tinggi"],
        ["Teknologi", "Hybrid", "Bandung", "Full-time", "Glints", 1, "Sedang"],
        ["Teknologi", "WFO", "Remote", "Full-time", "LinkedIn", 1, "Rendah"],
        ["Keuangan", "WFO", "Surabaya", "Full-time", "LinkedIn", 0, "Tinggi"],
        ["Teknologi", "Hybrid", "Remote", "Full-time", "Kalibrr", 0, "Sedang"],
        ["E-commerce", "Hybrid", "Jakarta", "Full-time", "Glints", 0, "Sedang"],
        ["Teknologi", "WFO", "Bandung", "Full-time", "JobStreet", 0, "Rendah"],
        ["E-commerce", "Hybrid", "Jakarta", "Magang", "JobStreet", 0, "Tinggi"],
        ["Keuangan", "WFO", "Bandung", "Full-time", "Glints", 0, "Sedang"],
        ["Media & Kreatif", "WFH", "Remote", "Magang", "Kalibrr", 0, "Rendah"],
        ["Teknologi", "WFO", "Bandung", "Full-time", "Glints", 0, "Tinggi"],
        ["Teknologi", "Hybrid", "Jakarta", "Kontrak", "JobStreet", 0, "Sedang"],
        ["Teknologi", "WFO", "Bandung", "Full-time", "JobStreet", 1, "Sedang"],
        ["Media & Kreatif", "WFO", "Jakarta", "Full-time", "Glints", 0, "Rendah"],
        ["E-commerce", "Hybrid", "Remote", "Full-time", "JobStreet", 0, "Tinggi"],
        ["Media & Kreatif", "WFH", "Remote", "Kontrak", "LinkedIn", 1, "Sedang"],
        ["Teknologi", "WFH", "Remote", "Magang", "LinkedIn", 1, "Rendah"],
        ["Teknologi", "WFH", "Remote", "Full-time", "LinkedIn", 1, "Tinggi"],
        ["Pendidikan", "WFH", "Remote", "Full-time", "LinkedIn", 1, "Sedang"],
        ["Teknologi", "Hybrid", "Bandung", "Kontrak", "Kalibrr", 1, "Sedang"],
        ["E-commerce", "WFH", "Surabaya", "Freelance", "JobStreet", 0, "Rendah"],
        ["Teknologi", "WFO", "Jakarta", "Full-time", "LinkedIn", 0, "Tinggi"],
        ["Teknologi", "Hybrid", "Surabaya", "Full-time", "Glints", 0, "Sedang"],
        ["Teknologi", "Hybrid", "Surabaya", "Kontrak", "JobStreet", 1, "Rendah"]
].map(r => ({
    industry: r[0], work_system: r[1], location: r[2],
    contract: r[3], source: r[4], responded: r[5], priority: r[6]
}));

// ===================================================================
// DONUT CHART: Response rate (dimensi bisa dipilih lewat dropdown)
// ===================================================================
function setupSourceDonut() {
    const svg = document.getElementById('dc-svg');
    const donut = document.getElementById('dc-donut');
    const legend = document.getElementById('dc-legend');
    const numEl = document.getElementById('dc-num');
    const labelEl = document.getElementById('dc-label');
    const subEl = document.getElementById('dc-sub');
    const dimSel = document.getElementById('dc-dim');
    if (!svg || !donut || !legend || !numEl || !labelEl || !subEl || !dimSel) return;

    // Dimensi yang bisa dipilih (urutan = urutan di dropdown)
    const DIMS = ['source', 'industry', 'location', 'work_system', 'contract', 'priority'];
    const MAX_ITEMS = 5;   // + "Lainnya" = 6 warna
    const FIXED_ORDER = { priority: ['Tinggi', 'Sedang', 'Rendah'] };
    const OTHER = '\u0000other';
    const state = { dim: 'source' };
    let animNext = true, animWait = true;   // animasi masuk: sekali saat terlihat, lalu tiap ganti dimensi

    const COLORS = ['#F0589A', '#A56BEA', '#C9A8F5', '#F8C8A8', '#E9A0D0', '#8FA8F0'];
    // Radial bertingkat: 3 cincin, tiap cincin dipotong jadi tile berjarak.
    // Urutan dalam -> luar: Respon (pekat), Lamaran (sedang), Tanpa respon (pudar).
    const CX = 80, CY = 80;
    const RINGS = [
        { key: 'dc_ring_resp',    r0: 41.0, r1: 51.0, tiles: 18, opacity: 1,    val: r => r.responded },
        { key: 'dc_ring_applied', r0: 53.5, r1: 63.5, tiles: 22, opacity: 0.58, val: r => r.applied },
        { key: 'dc_ring_ghost',   r0: 66.0, r1: 76.0, tiles: 28, opacity: 0.30, val: r => Math.max(r.applied - r.responded, 0) }
    ];
    const TILE_GAP = 2.2;  // celah antar tile (satuan viewBox)
    const ROUND = 1;       // radius sudut membulat (stroke-linejoin round)

    // ---- DATA ----------------------------------------------------
    // Sumber data: satu objek per lamaran (lihat SAKA_SAMPLE_APPLICATIONS di atas)
    const APPS = (window.sakaSegmentData || SAKA_SAMPLE_APPLICATIONS).map(r => {
        const o = { responded: Number(r.responded) > 0 ? 1 : 0 };
        DIMS.forEach(d => { o[d] = String(r[d] == null ? '' : r[d]).trim(); });
        return o;
    });

    let DATA = [];     // [{ key, applied, responded }]
    let total = 0;
    let shares = [];

    // Kelompokkan lamaran menurut dimensi terpilih; nilai kecil digabung ke "Lainnya"
    const aggregate = () => {
        const dim = state.dim;
        const map = new Map();
        APPS.forEach(r => {
            const o = map.get(r[dim]) || { key: r[dim], applied: 0, responded: 0 };
            o.applied++; o.responded += r.responded;
            map.set(r[dim], o);
        });
        let list = [...map.values()];
        const fixed = FIXED_ORDER[dim];
        list.sort((a, b) => {
            if (fixed) {
                const ia = fixed.indexOf(a.key), ib = fixed.indexOf(b.key);
                if (ia !== ib) return (ia < 0 ? 99 : ia) - (ib < 0 ? 99 : ib);
            }
            return b.responded - a.responded || b.applied - a.applied ||
                   String(a.key).localeCompare(String(b.key));
        });
        if (list.length > MAX_ITEMS + 1) {
            const rest = list.slice(MAX_ITEMS);
            list = list.slice(0, MAX_ITEMS).concat({
                key: OTHER,
                applied: rest.reduce((s, r) => s + r.applied, 0),
                responded: rest.reduce((s, r) => s + r.responded, 0)
            });
        }
        DATA = list;
        total = DATA.reduce((s, r) => s + r.responded, 0);

        // Persentase bulat yang totalnya pas 100 (largest remainder)
        shares = (() => {
            if (!total) return DATA.map(() => 0);
            const raw = DATA.map(r => (r.responded * 100) / total);
            const base = raw.map(Math.floor);
            let rest = 100 - base.reduce((s, v) => s + v, 0);
            raw.map((v, i) => [v - base[i], i]).sort((a, b) => b[0] - a[0]).forEach(([, i]) => {
                if (rest > 0) { base[i]++; rest--; }
            });
            return base;
        })();
    };

    const lang = () => localStorage.getItem('saka_lang') || 'id';
    const t = (key) => (translations[lang()] || translations.id)[key] || key;
    const color = (i) => COLORS[i % COLORS.length];
    const esc = (s) => String(s).replace(/[&<>"']/g, ch => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    const nameOf = (r) => {
        if (r.key === OTHER) return t('sm_other');
        if (r.key === '') return t('sm_unset');
        return (translations[lang()] || translations.id)['v_' + r.key] || r.key;
    };

    // ---- GAMBAR --------------------------------------------------
    // Bagi n tile ke tiap sumber sesuai porsinya (minimal 1 tile bila nilainya > 0)
    const allocTiles = (vals, n) => {
        const tot = vals.reduce((s, v) => s + v, 0);
        if (!tot) return vals.map(() => 0);
        const raw = vals.map(v => (v * n) / tot);
        const cnt = raw.map((x, i) => (vals[i] > 0 ? Math.max(1, Math.floor(x)) : 0));
        let diff = n - cnt.reduce((s, v) => s + v, 0);
        const order = raw
            .map((x, i) => [x - Math.floor(x), i])
            .filter(([, i]) => vals[i] > 0)
            .sort((p, q) => q[0] - p[0]);
        for (let k = 0; diff > 0 && order.length; k++, diff--) cnt[order[k % order.length][1]]++;
        while (diff < 0) {
            const j = cnt.indexOf(Math.max(...cnt));
            if (cnt[j] <= 1) break;
            cnt[j]--; diff++;
        }
        return cnt;
    };

    // Potongan cincin (annular sector), dikecilkan ROUND agar stroke round membulatkan sudutnya
    const tilePath = (r0, r1, a0, a1) => {
        const ri = r0 + ROUND, ro = r1 - ROUND;
        const gi = (TILE_GAP + ROUND * 2) / ri / 2;   // setengah celah sudut di sisi dalam
        const go = (TILE_GAP + ROUND * 2) / ro / 2;   // setengah celah sudut di sisi luar
        const p = (r, a) => `${(CX + r * Math.cos(a)).toFixed(2)} ${(CY + r * Math.sin(a)).toFixed(2)}`;
        return `M${p(ro, a0 + go)}A${ro} ${ro} 0 0 1 ${p(ro, a1 - go)}` +
               `L${p(ri, a1 - gi)}A${ri} ${ri} 0 0 0 ${p(ri, a0 + gi)}Z`;
    };

    const drawTiles = () => {
    let segs = '';
    if (total) {
        RINGS.forEach((ring, ri) => {
            const vals = DATA.map(ring.val);
            const counts = allocTiles(vals, ring.tiles);
            const step = (Math.PI * 2) / ring.tiles;
            let idx = 0;
            segs += `<g opacity="${ring.opacity}">`;
            DATA.forEach((r, i) => {
                for (let k = 0; k < counts[i]; k++, idx++) {
                    const a0 = -Math.PI / 2 + idx * step;
                    segs += `<path class="dc-seg" data-i="${i}" style="--n:${idx + ri * 6}" d="${tilePath(ring.r0, ring.r1, a0, a0 + step)}"
                        fill="${color(i)}" stroke="${color(i)}"><title>${esc(nameOf(r))} \u00b7 ${t(ring.key)}: ${vals[i]}</title></path>`;
                }
            });
            segs += '</g>';
        });
    } else {
        segs = RINGS.map(ring => {
            const rm = (ring.r0 + ring.r1) / 2;
            return `<circle cx="${CX}" cy="${CY}" r="${rm}" fill="none" stroke="var(--pill-bg)" stroke-width="${ring.r1 - ring.r0}"/>`;
        }).join('');
    }
    sakaSettle(svg);
    svg.innerHTML = segs;
    if (animNext) { sakaPlay(svg, animWait); animNext = false; animWait = false; }
    bind(svg, '.dc-seg');
    };

    const renderLegend = () => {
        legend.innerHTML = DATA.map((r, i) => `
        <div class="dc-row" data-i="${i}">
            <i class="lc-dot" style="background:${color(i)}"></i>
            <span class="dc-name">${esc(nameOf(r))}</span>
            <span class="dc-pct">${shares[i]}%</span>
        </div>`).join('') +
        `<div class="dc-key">${RINGS.map(g => t(g.key)).join(' \u00b7 ')}</div>`;
        legend.querySelectorAll('.dc-row').forEach(el => {
            const i = +el.dataset.i;
            el.addEventListener('pointerenter', () => setActive(i));
            el.addEventListener('pointerdown', () => setActive(i));
            el.addEventListener('pointerleave', () => setActive(null));
        });
    };

    // ---- INTERAKSI -----------------------------------------------
    function setActive(i) {
        const has = i !== null && DATA[i];
        donut.classList.toggle('has-active', !!has);
        svg.querySelectorAll('.dc-seg').forEach(el => el.classList.toggle('is-active', has && +el.dataset.i === i));
        legend.querySelectorAll('.dc-row').forEach(el => el.classList.toggle('is-active', has && +el.dataset.i === i));

        if (has) {
            const r = DATA[i];
            const rate = r.applied ? Math.round((r.responded / r.applied) * 100) : 0;
            numEl.textContent = r.responded;
            labelEl.textContent = nameOf(r);
            subEl.textContent = `${rate}% rate`;
        } else {
            numEl.textContent = total;
            labelEl.textContent = t('dc_total');
            subEl.textContent = '';
        }
    }

    const bind = (root, selector) => {
        root.querySelectorAll(selector).forEach(el => {
            const i = +el.dataset.i;
            el.addEventListener('pointerenter', () => setActive(i));
            el.addEventListener('pointerdown', () => setActive(i));
            el.addEventListener('pointerleave', () => setActive(null));
        });
    };

    const fillSelect = () => {
        dimSel.innerHTML = DIMS.map(d =>
            `<option value="${d}"${d === state.dim ? ' selected' : ''}>${esc(t('sm_dim_' + d))}</option>`).join('');
    };
    const refresh = () => {
        aggregate();
        svg.setAttribute('aria-label', `${t('dc_aria')} ${t('sm_dim_' + state.dim)}`);
        drawTiles();
        renderLegend();
        setActive(null);
    };

    dimSel.addEventListener('change', () => {
        state.dim = DIMS.includes(dimSel.value) ? dimSel.value : 'source';
        animNext = true;
        refresh();
    });

    // Ganti bahasa -> opsi dropdown, tooltip tile, keterangan cincin, dan label tengah ikut berubah
    onPage(document, 'saka:langchange', () => { fillSelect(); refresh(); });

    fillSelect();
    refresh();
}

// ===================================================================
// MATRIX SEGMENTASI (pivot baris x kolom, dimensi bisa dipilih)
// ===================================================================
function setupSegmentMatrix() {
    const grid = document.getElementById('sm-grid');
    let animNext = true, animWait = true;   // animasi masuk: sekali saat terlihat, lalu tiap ganti baris/kolom
    const rowSel = document.getElementById('sm-row');
    const colSel = document.getElementById('sm-col');
    const swapBtn = document.getElementById('sm-swap');
    const insightEl = document.getElementById('sm-insight');
    const noteEl = document.getElementById('sm-note');
    if (!grid || !rowSel || !colSel || !swapBtn || !insightEl) return;

    const DIMS = ['industry', 'work_system', 'location', 'contract', 'source'];
    const MAX_ROWS = 5;   // jumlah baris maksimum (termasuk "Lainnya")
    const MAX_COLS = 4;   // jumlah kolom maksimum (termasuk "Lainnya")
    const MIN_N = 3;      // sampel minimum agar persentase dianggap layak
    const OTHER = '\u0000other';

    // ---- DATA ----------------------------------------------------
    const DATA = (window.sakaSegmentData || SAKA_SAMPLE_APPLICATIONS).map(r => {
        const o = { responded: Number(r.responded) > 0 ? 1 : 0 };
        DIMS.forEach(d => { o[d] = String(r[d] == null ? '' : r[d]).trim(); });
        return o;
    });

    const state = { row: 'industry', col: 'work_system' };

    const lang = () => localStorage.getItem('saka_lang') || 'id';
    const dict = () => translations[lang()] || translations.id;
    const t = (key) => dict()[key] || key;
    const esc = (s) => String(s).replace(/[&<>"']/g, c => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const valLabel = (v) => {
        if (v === OTHER) return t('sm_other');
        if (v === '') return t('sm_unset');
        return dict()['v_' + v] || v;
    };

    // ---- AGREGASI ------------------------------------------------
    // Nilai teratas (urut jumlah lamaran) dipertahankan, sisanya digabung ke "Lainnya"
    function keepValues(dim, max) {
        const tot = new Map();
        DATA.forEach(r => {
            const o = tot.get(r[dim]) || { n: 0, r: 0 };
            o.n++; o.r += r.responded;
            tot.set(r[dim], o);
        });
        const sorted = [...tot.entries()]
            .sort((a, b) => b[1].n - a[1].n || b[1].r - a[1].r || String(a[0]).localeCompare(String(b[0])))
            .map(e => e[0]);
        if (sorted.length <= max) return sorted;
        return sorted.slice(0, max - 1).concat(OTHER);
    }

    function build() {
        const rows = keepValues(state.row, MAX_ROWS);
        const cols = keepValues(state.col, MAX_COLS);
        const rset = new Set(rows), cset = new Set(cols);
        const cells = new Map();
        DATA.forEach(r => {
            const rv = rset.has(r[state.row]) ? r[state.row] : OTHER;
            const cv = cset.has(r[state.col]) ? r[state.col] : OTHER;
            const k = rv + '\u0001' + cv;
            const o = cells.get(k) || { n: 0, r: 0 };
            o.n++; o.r += r.responded;
            cells.set(k, o);
        });
        return { rows, cols, cells, get: (rv, cv) => cells.get(rv + '\u0001' + cv) || { n: 0, r: 0 } };
    }

    // ---- GAMBAR --------------------------------------------------
    function render() {
        const m = build();
        const pct = (c) => Math.round((c.r / c.n) * 100);

        let maxRate = 0, best = null, hasLow = false;
        m.rows.forEach(rv => m.cols.forEach(cv => {
            const c = m.get(rv, cv);
            if (!c.n) return;
            if (c.n >= MIN_N) maxRate = Math.max(maxRate, c.r / c.n);
            if (c.n < MIN_N) { hasLow = true; return; }
            const better = !best || c.r / c.n > best.c.r / best.c.n ||
                (c.r / c.n === best.c.r / best.c.n && c.n > best.c.n);
            if (better) best = { rv, cv, c };
        }));

        grid.style.gridTemplateColumns = `minmax(64px, 1.3fr) repeat(${m.cols.length}, minmax(0, 1fr))`;

        let html = '<span></span>' + m.cols.map(cv =>
            `<span class="card-label sm-col-h" title="${esc(valLabel(cv))}">${esc(valLabel(cv))}</span>`).join('');

        m.rows.forEach((rv, ri) => {
            html += `<span class="sm-row-h" title="${esc(valLabel(rv))}">${esc(valLabel(rv))}</span>`;
            m.cols.forEach((cv, ci) => {
                const c = m.get(rv, cv);
                if (!c.n) { html += `<div class="sm-cell is-empty" style="--d:${ri + ci}">–</div>`; return; }

                const tip = `${valLabel(rv)} × ${valLabel(cv)}: ${t('sm_tip').replace('{r}', c.r).replace('{n}', c.n)} (${pct(c)}%)`;
                const low = c.n < MIN_N;

                let style = '';
                if (!low) {
                    const ratio = maxRate ? (c.r / c.n) / maxRate : 0;
                    const a = 0.28 + 0.66 * ratio;
                    // teks gelap hanya di atas warna yang cukup pekat (aman untuk dark mode)
                    style = `background:rgba(240,88,154,${a.toFixed(2)}); color:${a >= 0.5 ? '#2A1450' : 'var(--text-main)'};`;
                }
                html += `<div class="sm-cell${low ? ' is-low' : ''}" style="${style}--d:${ri + ci};" title="${esc(tip)}">` +
                        `<b>${pct(c)}%</b><small>n=${c.n}</small></div>`;
            });
        });
        sakaSettle(grid);
        grid.innerHTML = html;
        if (animNext) { sakaPlay(grid, animWait); animNext = false; animWait = false; }

        if (noteEl) {
            noteEl.textContent = t('sm_note');
            noteEl.hidden = !hasLow;
        }

        if (best) {
            insightEl.innerHTML = `<b>${esc(t('sm_best_rate'))}:</b> ` +
                `${esc(valLabel(best.rv))} × ${esc(valLabel(best.cv))} (${pct(best.c)}%, n=${best.c.n})`;
        } else {
            insightEl.textContent = t('sm_nodata');
        }
    }

    // ---- KONTROL -------------------------------------------------
    function fillSelects() {
        const opts = (sel) => DIMS.map(d =>
            `<option value="${d}"${d === sel ? ' selected' : ''}>${esc(t('sm_dim_' + d))}</option>`).join('');
        rowSel.innerHTML = opts(state.row);
        colSel.innerHTML = opts(state.col);
        swapBtn.setAttribute('aria-label', t('sm_swap'));
        swapBtn.title = t('sm_swap');
    }

    // Baris dan kolom tidak boleh dimensi yang sama -> kalau bentrok, saling tukar
    rowSel.addEventListener('change', () => {
        if (rowSel.value === state.col) state.col = state.row;
        state.row = rowSel.value;
        animNext = true;
        fillSelects(); render();
    });
    colSel.addEventListener('change', () => {
        if (colSel.value === state.row) state.row = state.col;
        state.col = colSel.value;
        animNext = true;
        fillSelects(); render();
    });
    swapBtn.addEventListener('click', () => {
        [state.row, state.col] = [state.col, state.row];
        animNext = true;
        fillSelects(); render();
    });
    onPage(document, 'saka:langchange', () => { fillSelects(); render(); });

    fillSelects();
    render();
}

// ===================================================================
// TOMBOL INFO (!) PADA KARTU METRIK DASHBOARD
// ===================================================================
// ===================================================================
// TOP LOCATION: peta Indonesia (dot-matrix) + daftar kota teratas
// ===================================================================
// Data: memakai sumber yang sama dengan donut & matrix (window.sakaSegmentData
// atau SAKA_SAMPLE_APPLICATIONS), field `location` = nama kota.
// Kota yang belum ada di CITY_GEO tetap muncul di daftar (tanpa titik di peta).
// "Remote" selalu tampil di daftar tetapi tidak punya titik di peta.
function setupTopLocations() {
    const svg = document.getElementById('tl-svg');
    const mapBox = document.getElementById('tl-map');
    const list = document.getElementById('tl-list');
    if (!svg || !mapBox || !list) return;

    const MAX_ROWS = 5;
    const COLORS = ['#F0589A', '#A56BEA', '#F8A878', '#8FA8F0', '#C9A8F5'];
    const SVG_NS = 'http://www.w3.org/2000/svg';

    // Kode badge + koordinat [lon, lat]; kunci = nama kota huruf kecil
    const CITY_GEO = {
        'jakarta': ['JKT', 106.85, -6.20], 'bandung': ['BDG', 107.61, -6.91],
        'surabaya': ['SBY', 112.75, -7.25], 'yogyakarta': ['YOG', 110.37, -7.80],
        'jogja': ['YOG', 110.37, -7.80], 'semarang': ['SMG', 110.42, -6.97],
        'malang': ['MLG', 112.63, -7.98], 'medan': ['MDN', 98.67, 3.59],
        'denpasar': ['DPS', 115.22, -8.65], 'bali': ['DPS', 115.22, -8.65],
        'makassar': ['MKS', 119.43, -5.15], 'palembang': ['PLM', 104.75, -2.99],
        'balikpapan': ['BPN', 116.83, -1.24], 'pontianak': ['PTK', 109.33, -0.03],
        'banjarmasin': ['BJM', 114.59, -3.32], 'manado': ['MDO', 124.84, 1.49],
        'batam': ['BTM', 104.03, 1.13], 'pekanbaru': ['PKU', 101.45, 0.51],
        'padang': ['PDG', 100.35, -0.95], 'tangerang': ['TNG', 106.63, -6.18],
        'bekasi': ['BKS', 107.00, -6.24], 'depok': ['DPK', 106.82, -6.40],
        'bogor': ['BGR', 106.80, -6.60], 'bandar lampung': ['LPG', 105.26, -5.43],
        'lampung': ['LPG', 105.26, -5.43], 'solo': ['SLO', 110.82, -7.57],
        'surakarta': ['SLO', 110.82, -7.57], 'cirebon': ['CRB', 108.55, -6.73],
        'jayapura': ['JYP', 140.70, -2.53], 'ambon': ['AMQ', 128.19, -3.70],
        'kupang': ['KOE', 123.60, -10.17], 'mataram': ['MTR', 116.10, -8.58],
        'samarinda': ['SRI', 117.15, -0.50], 'banda aceh': ['BNA', 95.32, 5.55],
        'aceh': ['BNA', 95.32, 5.55]
    };
    const REMOTE = new Set(['remote', 'wfh', 'anywhere']);

    // Cocokkan nama bebas ("Jakarta Selatan", "Kota Bandung") ke kunci CITY_GEO
    const lookup = (name) => {
        const n = name.toLowerCase().replace(/^kota\s+|^kab\.?\s+|^kabupaten\s+/, '').trim();
        if (CITY_GEO[n]) return CITY_GEO[n];
        const hit = Object.keys(CITY_GEO).find(k => n.startsWith(k + ' ') || n.startsWith(k + ','));
        return hit ? CITY_GEO[hit] : null;
    };

    // ---- Peta: poligon kasar tiap pulau [lon, lat] -> grid titik --------
    const LON0 = 94.5, LON1 = 141.5, LAT0 = 7.2, LAT1 = -10.6;   // batas peta
    const W = 480, H = 182;   // rasio W:H harus sama dengan viewBox di blade
    const X = lon => (lon - LON0) / (LON1 - LON0) * W;
    const Y = lat => (LAT0 - lat) / (LAT0 - LAT1) * H;

    const ISLANDS = [
        // Sumatra
        [[95.3,5.55],[96.5,5.2],[97.7,4.6],[98.8,3.8],[99.8,3.3],[100.4,2.4],[101.4,1.7],[102.0,1.2],[103.0,0.5],[103.5,-0.8],[104.2,-1.0],[104.8,-2.0],[106.0,-3.2],[105.7,-4.5],[105.8,-5.7],[105.0,-5.9],[103.9,-5.2],[102.3,-3.8],[101.3,-2.8],[100.35,-0.95],[99.0,0.6],[98.8,1.7],[97.8,2.2],[96.1,4.1]],
        // Jawa
        [[105.2,-6.8],[106.0,-6.0],[106.8,-6.0],[108.3,-6.3],[109.0,-6.8],[110.4,-6.9],[111.0,-6.5],[112.0,-6.9],[112.8,-6.9],[113.9,-7.7],[114.5,-8.7],[113.0,-8.3],[111.0,-8.2],[109.0,-7.8],[107.5,-7.7],[106.5,-7.4],[105.5,-6.9]],
        // Madura
        [[112.7,-7.0],[114.0,-7.0],[113.9,-7.2],[112.8,-7.2]],
        // Bali, Lombok, Sumbawa, Flores, Sumba, Timor
        [[114.4,-8.15],[115.2,-8.1],[115.7,-8.4],[115.2,-8.8],[114.6,-8.7]],
        [[115.8,-8.4],[116.4,-8.3],[116.7,-8.9],[116.0,-8.9]],
        [[116.8,-8.4],[118.0,-8.3],[119.0,-8.5],[118.5,-9.0],[117.0,-9.0]],
        [[119.9,-8.5],[122.8,-8.3],[123.0,-8.7],[121.0,-8.95],[120.0,-8.8]],
        [[119.0,-9.5],[120.2,-9.4],[119.9,-10.1],[119.2,-9.9]],
        [[123.5,-10.2],[124.1,-9.3],[125.2,-9.0],[127.0,-8.4],[127.3,-8.6],[126.0,-9.4],[124.5,-10.3]],
        // Kalimantan (Borneo)
        [[109.6,2.1],[110.5,1.8],[111.5,2.7],[113.0,3.2],[114.3,4.5],[115.4,5.0],[116.2,6.2],[117.0,7.0],[118.0,6.2],[118.2,5.0],[117.8,4.2],[117.5,3.0],[117.8,1.6],[118.9,1.0],[117.9,0.0],[117.5,-0.8],[116.8,-1.3],[116.5,-2.2],[116.2,-3.2],[115.7,-3.9],[114.6,-4.0],[114.0,-3.4],[112.6,-3.5],[111.5,-3.0],[110.2,-2.9],[110.0,-1.8],[109.3,-0.5],[109.0,0.6]],
        // Bangka, Belitung
        [[105.1,-1.6],[106.8,-2.0],[106.6,-3.0],[105.2,-2.4]],
        [[107.5,-2.5],[108.3,-2.6],[108.2,-3.3],[107.5,-3.2]],
        // Sulawesi: lengan utara, badan, lengan barat daya, lengan tenggara, Banggai
        [[120.0,1.0],[121.5,1.2],[123.0,1.0],[124.5,1.7],[125.2,1.6],[124.6,0.8],[123.2,0.5],[121.5,0.5],[120.5,0.1]],
        [[119.8,-0.8],[120.0,0.8],[121.3,0.5],[122.0,-1.0],[122.2,-2.3],[121.2,-2.9],[120.3,-2.8],[119.2,-2.7],[119.3,-1.5]],
        [[119.2,-2.7],[120.3,-2.8],[120.5,-4.0],[120.4,-5.5],[119.7,-5.7],[119.4,-5.0],[119.5,-3.7]],
        [[121.2,-2.9],[122.2,-2.5],[123.0,-3.5],[122.6,-4.8],[122.0,-5.4],[121.3,-4.5],[121.0,-3.7]],
        [[121.2,-1.0],[123.4,-0.8],[123.3,-1.6],[122.2,-1.6]],
        // Maluku: Halmahera, Seram, Buru
        [[127.4,1.8],[128.2,1.4],[128.0,0.4],[128.4,-0.5],[127.6,-0.6],[127.7,0.4],[127.4,1.0]],
        [[128.0,-3.0],[130.8,-2.9],[130.5,-3.5],[128.3,-3.5]],
        [[126.5,-3.2],[127.4,-3.3],[127.2,-3.9],[126.5,-3.7]],
        // Papua
        [[130.9,-0.9],[131.3,-0.2],[132.5,-0.4],[133.8,-0.7],[134.1,-1.4],[134.0,-2.6],[135.0,-3.4],[136.4,-2.3],[138.0,-1.6],[139.8,-2.4],[141.0,-2.6],[141.0,-9.1],[139.7,-8.2],[138.2,-8.3],[137.7,-7.2],[138.0,-5.5],[136.5,-4.4],[135.0,-4.4],[133.5,-4.0],[132.5,-3.8],[132.3,-3.0],[131.3,-2.6],[131.0,-1.6]]
    ];
    // Semenanjung Malaya: konteks saja, digambar lebih pudar
    const CONTEXT = [
        [[100.3,6.4],[102.2,6.2],[103.4,4.6],[103.5,2.8],[104.2,1.4],[103.4,1.3],[101.5,2.6],[100.6,4.5],[100.1,5.6]]
    ];

    const inPoly = (x, y, p) => {
        let c = false;
        for (let i = 0, j = p.length - 1; i < p.length; j = i++) {
            const xi = p[i][0], yi = p[i][1], xj = p[j][0], yj = p[j][1];
            if (((yi > y) !== (yj > y)) && (x < (xj - xi) * (y - yi) / (yj - yi) + xi)) c = !c;
        }
        return c;
    };
    const dotPath = (polys) => {
        const STEP = 0.5;
        let d = '';
        for (let lat = LAT0; lat >= LAT1; lat -= STEP) {
            for (let lon = LON0; lon <= LON1; lon += STEP) {
                if (polys.some(p => inPoly(lon, lat, p))) {
                    d += `M${X(lon).toFixed(1)} ${Y(lat).toFixed(1)}h0`;
                }
            }
        }
        return d;
    };
    // Titik darat dihitung sekali saja (tidak berubah antar render)
    const LAND_D = dotPath(ISLANDS);
    const CTX_D = dotPath(CONTEXT);

    // ---- Data ------------------------------------------------------
    const APPS = (window.sakaSegmentData || SAKA_SAMPLE_APPLICATIONS)
        .map(r => String(r.location == null ? '' : r.location).trim())
        .filter(Boolean);

    const aggregate = () => {
        const map = new Map();
        APPS.forEach(name => {
            const key = name.toLowerCase();
            const o = map.get(key) || { name, n: 0 };
            o.n++;
            map.set(key, o);
        });
        const total = APPS.length;
        const rows = [...map.values()].sort((a, b) => b.n - a.n || a.name.localeCompare(b.name));

        // Persentase bulat yang totalnya pas 100 (largest remainder), lalu ambil top N
        const raw = rows.map(r => (r.n * 100) / total);
        const base = raw.map(Math.floor);
        let rest = 100 - base.reduce((s, v) => s + v, 0);
        raw.map((v, i) => [v - base[i], i]).sort((a, b) => b[0] - a[0]).forEach(([, i]) => {
            if (rest > 0) { base[i]++; rest--; }
        });
        rows.forEach((r, i) => { r.pct = base[i]; });
        return rows.slice(0, MAX_ROWS);
    };

    const dict = () => (translations[localStorage.getItem('saka_lang')] || translations.id);
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const badgeCode = (name) => {
        const g = lookup(name);
        if (g) return g[0];
        if (REMOTE.has(name.toLowerCase())) return 'RMT';
        return name.replace(/[^A-Za-z]/g, '').slice(0, 3).toUpperCase() || '—';
    };

    let animNext = true, animWait = true;   // animasi masuk: sekali saat terlihat
    const render = () => {
        const rows = aggregate();
        const t = dict();

        if (!rows.length) {
            svg.innerHTML = '';
            list.innerHTML = `<li class="tl-empty">${esc(t.loc_empty || 'Belum ada data lokasi')}</li>`;
            return;
        }

        // Peta: titik darat + pin kota
        const maxN = Math.max(...rows.map(r => r.n));
        let pins = '';
        rows.map((r, i) => [r, i]).reverse().forEach(([r, i]) => {
            const g = lookup(r.name);
            if (!g) return;
            const c = COLORS[i % COLORS.length];
            const rad = 2.6 + 3.2 * Math.sqrt(r.n / maxN);
            pins += `<g class="tl-pin" data-i="${i}" style="--n:${i}">
                <circle class="tl-pin-halo" cx="${X(g[1]).toFixed(1)}" cy="${Y(g[2]).toFixed(1)}" r="${(rad * 2.1).toFixed(1)}" fill="${c}" opacity=".24"/>
                <circle class="tl-pin-core" cx="${X(g[1]).toFixed(1)}" cy="${Y(g[2]).toFixed(1)}" r="${rad.toFixed(1)}" fill="${c}"/>
                <title>${esc(r.name)}: ${esc((t.loc_tip || '{n}').replace('{n}', r.n))}</title>
            </g>`;
        });
        sakaSettle(mapBox); sakaSettle(list);
        svg.innerHTML = `
            <path class="tl-land-dim" d="${CTX_D}" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" fill="none"/>
            <path class="tl-land" d="${LAND_D}" stroke="currentColor" stroke-width="3.3" stroke-linecap="round" fill="none"/>
            ${pins}`;

        // Daftar kota
        list.innerHTML = rows.map((r, i) => `
            <li class="tl-row" data-i="${i}" style="--c:${COLORS[i % COLORS.length]};--i:${i}">
                <span class="tl-badge" aria-hidden="true">${esc(badgeCode(r.name))}</span>
                <span class="tl-name">${esc(r.name)}</span>
                <span class="tl-pct">${r.pct}%</span>
            </li>`).join('');

        // Hover baris -> sorot titik di peta
        list.querySelectorAll('.tl-row').forEach(row => {
            const i = row.dataset.i;
            const on = (flag) => {
                const pin = svg.querySelector(`.tl-pin[data-i="${i}"]`);
                mapBox.classList.toggle('has-focus', flag && !!pin);
                if (pin) pin.classList.toggle('on', flag);
            };
            row.addEventListener('mouseenter', () => on(true));
            row.addEventListener('mouseleave', () => on(false));
        });

        // Hover titik di peta -> sorot baris di daftar
        svg.querySelectorAll('.tl-pin').forEach(pin => {
            const row = list.querySelector(`.tl-row[data-i="${pin.dataset.i}"]`);
            if (!row) return;
            const on = (flag) => {
                row.classList.toggle('is-hot', flag);
                pin.classList.toggle('on', flag);
                mapBox.classList.toggle('has-focus', flag);
            };
            pin.addEventListener('mouseenter', () => on(true));
            pin.addEventListener('mouseleave', () => on(false));
        });

        if (animNext) {
            sakaPlay(mapBox, animWait); sakaPlay(list, animWait);
            animNext = false; animWait = false;
        }
    };

    render();
    onPage(document, 'saka:langchange', render);
}

function setupMetricInfo() {
    const cards = document.querySelectorAll('.metric-card, .info-card');
    if (!cards.length) return;

    const closeAll = (except) => {
        cards.forEach(card => {
            if (card === except) return;
            card.classList.remove('info-open');
            const btn = card.querySelector('.mc-info-btn');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        });
    };

    cards.forEach(card => {
        const btn = card.querySelector('.mc-info-btn');
        if (!btn) return;

        btn.addEventListener('click', () => {
            const willOpen = !card.classList.contains('info-open');
            closeAll(card);
            card.classList.toggle('info-open', willOpen);
            btn.setAttribute('aria-expanded', String(willOpen));
        });

        const closeBtn = card.querySelector('.mc-pop-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                card.classList.remove('info-open');
                btn.setAttribute('aria-expanded', 'false');
                btn.focus();
            });
        }
    });

    // Klik di luar tombol/popover -> tutup
    onPage(document, 'click', (e) => {
        if (!e.target.closest('.mc-info-btn, .mc-popover')) closeAll();
    });

    // Tekan Esc -> tutup
    onPage(document, 'keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
}

// ===================================================================
// LISTING: heatmap lowongan (jam x hari / bulan)
// ===================================================================
// Data asli dari Laravel, isi sebelum app.js jalan: daftar waktu lowongan ditambahkan
//   window.sakaListingData = ["2026-11-03T14:20:00", "2026-11-04 09:05:00", ...];
// (boleh juga objek { created_at: "..." }). Kalau kosong, dipakai data contoh.
function setupListingHeatmap() {
    const plot = document.getElementById('lh-plot');
    const meta = document.getElementById('lh-meta');
    const seg = document.getElementById('lh-seg');
    const rangeEl = document.getElementById('lh-range');
    const prevBtn = document.getElementById('lh-prev');
    const nextBtn = document.getElementById('lh-next');
    if (!plot || !meta || !seg || !rangeEl || !prevBtn || !nextBtn) return;

    const H0 = 0, H1 = 23;                       // rentang jam: 00.00 - 23.59 (24 jam)
    const STEP = 2;                              // tiap baris = 2 jam
    const NH = Math.ceil((H1 - H0 + 1) / STEP);  // 12 baris: 00,02,...,22
    const lang = () => localStorage.getItem('saka_lang') || 'id';
    const dict = () => (translations[lang()] || translations.id);
    const loc = () => (lang() === 'en' ? 'en-US' : 'id-ID');
    const pad = n => String(n).padStart(2, '0');
    const esc = v => String(v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // ---- Data contoh (deterministik) kalau window.sakaListingData kosong ----
    const makeSample = () => {
        let seed = 20261105;
        const rnd = () => { seed = (seed * 1664525 + 1013904223) >>> 0; return seed / 4294967296; };
        const now = new Date(), out = [];
        for (let d = 0; d < 800; d++) {
            const day = new Date(now);
            day.setDate(now.getDate() - d);
            const wk = (day.getDay() === 0 || day.getDay() === 6) ? 0.35 : 1;
            for (let h = H0; h <= H1; h++) {
                const lam = wk * (0.22 + 1.1 * Math.exp(-Math.pow((h - 14) / 4, 2)));
                const L = Math.exp(-lam);
                let k = 0, p = 1;
                do { k++; p *= rnd(); } while (p > L);
                for (let j = 0; j < k - 1; j++) {
                    const t = new Date(day);
                    t.setHours(h, Math.floor(rnd() * 60), 0, 0);
                    if (t <= now) out.push(t);
                }
            }
        }
        return out;
    };

    const toDate = (v) => {
        if (v && typeof v === 'object' && !(v instanceof Date)) v = v.created_at || v.date || v.posted_at;
        if (typeof v === 'string') v = v.replace(' ', 'T');
        return v instanceof Date ? v : new Date(v);
    };
    const raw = (window.sakaListingData && window.sakaListingData.length) ? window.sakaListingData : makeSample();
    const stamps = raw.map(toDate).filter(d => !isNaN(d));

    // ---- Agregasi: per hari & per bulan, 12 slot jam -------------------
    const dayKey = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    const monKey = d => d.getFullYear() + '-' + pad(d.getMonth() + 1);
    const byDay = {}, byMon = {};
    let last = null;
    stamps.forEach(d => {
        const r = Math.floor((Math.min(H1, Math.max(H0, d.getHours())) - H0) / STEP);
        (byDay[dayKey(d)] = byDay[dayKey(d)] || new Array(NH).fill(0))[r]++;
        (byMon[monKey(d)] = byMon[monKey(d)] || new Array(NH).fill(0))[r]++;
        if (!last || d > last) last = d;
    });

    let mode = 'week', off = 0;
    let animNext = true, animWait = true;   // animasi masuk: sekali saat terlihat, lalu tiap ganti mode/periode

    const hourLabel = h => lang() === 'en' ? ((h % 12 || 12) + (h < 12 ? ' am' : ' pm')) : (pad(h) + '.00');

    // ---- Susun kolom sesuai mode & offset ----------------------------
    const build = () => {
        const today = new Date(); today.setHours(0, 0, 0, 0);
        const L = loc();
        const cols = [];
        let range = '';
        if (mode === 'week') {
            // dua minggu kalender (Sen-Min); offset geser per minggu
            const start = new Date(today);
            start.setDate(today.getDate() - ((today.getDay() + 6) % 7) - 7 + off * 7);
            for (let i = 0; i < 14; i++) {
                const d = new Date(start); d.setDate(start.getDate() + i);
                cols.push({
                    label: d.toLocaleDateString(L, { weekday: 'short' }).replace('.', '') + '\n' + d.getDate(),
                    title: d.toLocaleDateString(L, { weekday: 'short', day: 'numeric', month: 'short' }),
                    future: d > today, vals: byDay[dayKey(d)]
                });
            }
            const a = new Date(start), b = new Date(start); b.setDate(b.getDate() + 13);
            range = a.toLocaleDateString(L, { day: 'numeric', month: 'short' }) + ' – ' +
                b.toLocaleDateString(L, { day: 'numeric', month: 'short', year: '2-digit' });
        } else if (mode === 'month') {
            const base = new Date(today.getFullYear(), today.getMonth() + off, 1);
            const n = new Date(base.getFullYear(), base.getMonth() + 1, 0).getDate();
            for (let i = 1; i <= n; i++) {
                const d = new Date(base.getFullYear(), base.getMonth(), i);
                cols.push({
                    label: (i === 1 || i % 5 === 0) ? String(i) : '',
                    title: d.toLocaleDateString(L, { weekday: 'short', day: 'numeric', month: 'short' }),
                    future: d > today, vals: byDay[dayKey(d)]
                });
            }
            range = base.toLocaleDateString(L, { month: 'long', year: 'numeric' });
        } else {
            const y = today.getFullYear() + off;
            for (let m = 0; m < 12; m++) {
                const d = new Date(y, m, 1);
                cols.push({
                    label: d.toLocaleDateString(L, { month: 'short' }).replace('.', ''),
                    title: d.toLocaleDateString(L, { month: 'long', year: 'numeric' }),
                    future: d > today, vals: byMon[y + '-' + pad(m + 1)]
                });
            }
            range = String(y);
        }
        return { cols, range };
    };

    const render = () => {
        const t = dict();
        const L = loc();
        const { cols, range } = build();
        rangeEl.textContent = range;
        nextBtn.disabled = off >= 0;
        prevBtn.setAttribute('aria-label', t.list_prev || 'Sebelumnya');
        nextBtn.setAttribute('aria-label', t.list_next || 'Berikutnya');
        seg.querySelectorAll('.lh-tab').forEach(b => {
            const on = b.dataset.mode === mode;
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-selected', String(on));
        });

        // Meta: total lowongan + update terakhir
        if (last) {
            meta.innerHTML = (t.list_meta || '')
                .replace('{n}', stamps.length.toLocaleString(L))
                .replace('{d}', esc(last.toLocaleDateString(L, { day: 'numeric', month: 'short' })))
                .replace('{t}', pad(last.getHours()) + ':' + pad(last.getMinutes()));
        } else {
            meta.textContent = t.list_meta_empty || '';
        }

        // Nilai tertinggi (hanya kolom yang sudah lewat)
        let max = 0;
        cols.forEach(c => { if (!c.future && c.vals) c.vals.forEach(v => { if (v > max) max = v; }); });

        const N = cols.length;
        const tpl = `repeat(${N}, minmax(0, 1fr))`;
        let cells = '', rowLbl = '';
        for (let r = NH - 1; r >= 0; r--) {               // jam paling akhir di atas
            const hr = H0 + r * STEP;
            rowLbl += `<span>${hourLabel(hr)}</span>`;
            cols.forEach((c, ci) => {
                if (c.future) { cells += `<i class="lh-cell lh-cell--off" style="--col:${ci};--row:${NH - 1 - r}"></i>`; return; }
                const v = c.vals ? c.vals[r] : 0;
                const p = v && max ? Math.round(16 + 84 * v / max) : 7;
                cells += `<i class="lh-cell${v ? '' : ' lh-cell--zero'}" style="--p:${p}%;--col:${ci};--row:${NH - 1 - r}" data-v="${v}" data-c="${ci}" data-h="${hr}"></i>`;
            });
        }
        const colLbl = cols.map(c => `<span>${esc(c.label)}</span>`).join('');

        sakaSettle(plot);
        plot.innerHTML = `
            <div class="lh-cells" style="grid-template-columns:${tpl}">${cells}</div>
            <div class="lh-rows">${rowLbl}</div>
            <div class="lh-cols" style="grid-template-columns:${tpl}">${colLbl}</div>
            <div class="lh-tip" role="tooltip"></div>`;
        if (animNext) { sakaPlay(plot, animWait); animNext = false; animWait = false; }

        // Tooltip
        const tip = plot.querySelector('.lh-tip');
        plot.querySelectorAll('.lh-cell[data-c]').forEach(el => {
            el.addEventListener('mouseenter', () => {
                const c = cols[+el.dataset.c];
                tip.innerHTML = `<b>${(t.list_tip || '{n}').replace('{n}', el.dataset.v)}</b><span>${esc(c.title)} · ${hourLabel(+el.dataset.h)} – ${hourLabel((+el.dataset.h + STEP) % 24)}</span>`;
                const pr = plot.getBoundingClientRect(), er = el.getBoundingClientRect();
                tip.style.left = (er.left - pr.left + er.width / 2) + 'px';
                tip.style.top = (er.top - pr.top) + 'px';
                tip.classList.add('on');
            });
            el.addEventListener('mouseleave', () => tip.classList.remove('on'));
        });
    };

    seg.addEventListener('click', (e) => {
        const b = e.target.closest('.lh-tab');
        if (!b || b.dataset.mode === mode) return;
        mode = b.dataset.mode; off = 0; animNext = true; render();
    });
    prevBtn.addEventListener('click', () => { off--; animNext = true; render(); });
    nextBtn.addEventListener('click', () => { if (off < 0) { off++; animNext = true; render(); } });

    render();
    onPage(document, 'saka:langchange', render);
}

// ===================================================================
// SPARKLINE PADA KARTU METRIK (animasi masuk halus)
// Data diambil dari atribut: data-spark="3,4,6,5,8" data-tone="purple"
// ===================================================================
function setupSparklines() {
    const els = document.querySelectorAll('.mc-spark[data-spark]');
    if (!els.length) return;

    const TONES = {
        purple: '#A56BEA',
        pink: '#F0589A',
        orange: '#F59E5B',
        red: '#E5516B'
    };
    const W = 96, H = 48, PX = 3, PY = 6;

    els.forEach((el, idx) => {
        const vals = (el.getAttribute('data-spark') || '')
            .split(',').map(Number).filter(v => !Number.isNaN(v));
        if (vals.length < 2) return;

        const color = TONES[el.getAttribute('data-tone')] || TONES.pink;
        const min = Math.min(...vals);
        const max = Math.max(...vals);
        const span = (max - min) || 1;

        const pts = vals.map((v, i) => [
            PX + (i * (W - PX * 2)) / (vals.length - 1),
            PY + (1 - (v - min) / span) * (H - PY * 2)
        ]);

        const f = (n) => n.toFixed(1);
        const line = sparkCurve(pts); // kurva halus -> puncak & lembah tumpul
        const last = pts[pts.length - 1];
        const area = `${line} L${f(last[0])},${H} L${f(pts[0][0])},${H} Z`;
        const gid = 'spkGrad' + idx;

        el.innerHTML = `
            <svg viewBox="0 0 ${W} ${H}" focusable="false">
                <defs>
                    <linearGradient id="${gid}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="${color}" stop-opacity=".38"/>
                        <stop offset="1" stop-color="${color}" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path class="spk-area" d="${area}" fill="url(#${gid})"/>
                <path class="spk-line" d="${line}" pathLength="1" stroke="${color}"/>
                <circle class="spk-dot" cx="${f(last[0])}" cy="${f(last[1])}" r="2" fill="${color}"/>
            </svg>`;

        // Jeda bertingkat antar kartu supaya masuknya mengalir
        el.style.setProperty('--spk-delay', (idx * 0.09).toFixed(2) + 's');
    });

    const reveal = (el) => el.classList.add('is-in');

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    reveal(entry.target);
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.25 });
        els.forEach(el => io.observe(el));
    } else {
        requestAnimationFrame(() => els.forEach(reveal));
    }
}

// Kurva halus (monotone cubic) untuk sparkline: sudut tajam jadi tumpul
function sparkCurve(p) {
    const n = p.length;
    if (n < 2) return '';
    const dx = [], m = [], tg = [];
    for (let i = 0; i < n - 1; i++) {
        dx[i] = p[i + 1][0] - p[i][0];
        m[i] = (p[i + 1][1] - p[i][1]) / dx[i];
    }
    tg[0] = m[0];
    tg[n - 1] = m[n - 2];
    for (let i = 1; i < n - 1; i++) {
        tg[i] = m[i - 1] * m[i] <= 0 ? 0 : (m[i - 1] + m[i]) / 2;
    }
    for (let i = 0; i < n - 1; i++) {
        if (m[i] === 0) { tg[i] = 0; tg[i + 1] = 0; continue; }
        const a = tg[i] / m[i], b = tg[i + 1] / m[i], s = a * a + b * b;
        if (s > 9) {
            const k = 3 / Math.sqrt(s);
            tg[i] = k * a * m[i];
            tg[i + 1] = k * b * m[i];
        }
    }
    const r = (v) => v.toFixed(1);
    let d = `M${r(p[0][0])},${r(p[0][1])}`;
    for (let i = 0; i < n - 1; i++) {
        const h = dx[i] / 3;
        d += ` C${r(p[i][0] + h)},${r(p[i][1] + tg[i] * h)} ${r(p[i + 1][0] - h)},${r(p[i + 1][1] - tg[i + 1] * h)} ${r(p[i + 1][0])},${r(p[i + 1][1])}`;
    }
    return d;
}

// ===================================================================
// ANIMASI MASUK CHART (dipakai semua chart di dashboard)
// Cara kerja: elemen "root" chart diberi class .anim-run -> CSS (app.css, blok
// "ANIMASI CHART") memainkan animasi masuk anak-anaknya. .anim-wait menahan
// animasi sampai root terlihat di layar. Render ulang karena resize / ganti
// bahasa TIDAK memutar animasi lagi (lihat sakaSettle).
// ===================================================================
function sakaReduceMotion() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
}

// Panggil SEBELUM isi root diganti (innerHTML): matikan animasi kecuali masih menunggu tampil
function sakaSettle(root) {
    if (root && !root.classList.contains('anim-wait')) root.classList.remove('anim-run');
}

// Panggil SETELAH isi root diganti: mulai (ulang) animasi masuk.
// wait = true -> tahan sampai root benar-benar terlihat (scroll)
function sakaPlay(root, wait) {
    if (!root) return;
    root.classList.remove('anim-run');
    if (sakaReduceMotion()) { root.classList.remove('anim-wait'); return; }
    void root.offsetWidth;                 // paksa reflow supaya animasi mulai dari awal
    root.classList.add('anim-run');
    if (!wait) { root.classList.remove('anim-wait'); return; }

    root.classList.add('anim-wait');
    if (root._sakaIO) root._sakaIO.disconnect();
    if (!('IntersectionObserver' in window)) { root.classList.remove('anim-wait'); return; }
    const io = new IntersectionObserver((entries) => {
        if (entries.some(e => e.isIntersecting)) {
            root.classList.remove('anim-wait');
            io.disconnect();
            root._sakaIO = null;
        }
    }, { threshold: 0.2 });
    io.observe(root);
    root._sakaIO = io;
}

// Chart yang markup-nya statis di Blade: Distribusi (batang) & Prioritas vs hasil (bar bertumpuk)
function setupChartEntrances() {
    [['.dist-chart', '.dist-col'], ['.pv-list', '.pv-row']].forEach(([rootSel, itemSel]) => {
        document.querySelectorAll(rootSel).forEach(root => {
            root.querySelectorAll(itemSel).forEach((el, i) => el.style.setProperty('--i', i));
            sakaPlay(root, true);
        });
    });
}

// ===================================================================
// KANBAN: search + filter kartu (client-side)
// - Search: cocok ke seluruh teks kartu (perusahaan, posisi, lokasi, sumber)
// - Filter: Lokasi & Sumber (satu pilihan per grup), dicocokkan ke pill di kartu
// - Badge jumlah di header kolom ikut berubah saat ada search/filter aktif
// ===================================================================
function setupKanbanFilters() {
    const input = document.getElementById('kanban-search');
    if (!input) return;

    const filterBtn = document.getElementById('filter-btn');
    const countEl = filterBtn ? filterBtn.querySelector('.kb-filter-count') : null;
    const resetBtn = document.getElementById('kb-filter-reset');
    const groups = Array.from(document.querySelectorAll('.kb-fgroup'));
    const state = { q: '', loc: '', src: '' };

    const norm = (v) => String(v).toLowerCase().replace(/\s+/g, ' ').trim();
    const pillHas = (card, token) => Array.from(card.querySelectorAll('.kanban-pill')).some(p =>
        p.getAttribute('data-i18n') === token || norm(p.textContent) === norm(token));

    // Simpan jumlah asli tiap kolom supaya bisa dikembalikan saat filter dimatikan
    const badgeOf = (col) => col.querySelector('.kanban-count-badge');
    document.querySelectorAll('.kanban-col').forEach(col => {
        const b = badgeOf(col);
        if (b && b.dataset.total === undefined) b.dataset.total = b.textContent.trim();
    });

    const apply = () => {
        const q = norm(state.q);
        const nFilters = (state.loc ? 1 : 0) + (state.src ? 1 : 0);
        const active = !!q || nFilters > 0;

        document.querySelectorAll('.kanban-card').forEach(card => {
            const ok = (!q || norm(card.textContent).includes(q)) &&
                       (!state.loc || pillHas(card, state.loc)) &&
                       (!state.src || pillHas(card, state.src));
            card.style.display = ok ? '' : 'none';
        });

        document.querySelectorAll('.kanban-col').forEach(col => {
            const b = badgeOf(col);
            if (!b) return;
            b.textContent = active
                ? Array.from(col.querySelectorAll('.kanban-card')).filter(c => c.style.display !== 'none').length
                : (b.dataset.total || b.textContent);
        });

        if (filterBtn) filterBtn.classList.toggle('has-filter', nFilters > 0);
        if (countEl) { countEl.hidden = nFilters === 0; countEl.textContent = nFilters; }
    };

    input.addEventListener('input', () => { state.q = input.value; apply(); });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && input.value) { input.value = ''; state.q = ''; apply(); }
    });

    groups.forEach(group => {
        const key = group.getAttribute('data-group');
        group.querySelectorAll('.popup-chip').forEach(chip => {
            chip.addEventListener('click', () => {
                state[key] = chip.getAttribute('data-token') || '';
                apply();
            });
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            state.loc = ''; state.src = '';
            groups.forEach(g => g.querySelectorAll('.popup-chip').forEach((c, i) => c.classList.toggle('on', i === 0)));
            apply();
        });
    }

    // Ganti bahasa -> teks kartu berubah, hitung ulang hasil search
    onPage(document, 'saka:langchange', apply);
}

/* ===================================================================
   SAKA – POP UP ALERT (template)
   Letak: bagian paling bawah resources/js/app.js
   Gaya : blok ".al-*" di resources/css/app.css

   Pakai (global, bisa dari blade mana pun maupun dari app.js):

     sakaAlert.success({ title, message })
     sakaAlert.pending({ ... })
     sakaAlert.error({ ... })
     const ya = await sakaAlert.confirm({ title, message, confirmText: 'Ya, Hapus' })   // true / false

   Atau versi lengkap:

     const hasil = await sakaAlert.show({
         type: 'success' | 'pending' | 'error' | 'warning',
         title: 'Judul',                 // "\n" = ganti baris
         message: 'Teks biasa',          // aman (diisi sebagai teks)
         html: 'Teks <b>berformat</b>',  // alternatif message; HANYA untuk string buatan sendiri, jangan data user
         badge: 'Dilamar',               // opsional, pil kecil di bawah pesan
         badgeTone: 'dilamar',           // dilamar | menunggu | interview | screening | diterima
         actions: [
             { label: 'Batal',  variant: 'secondary', value: false, autofocus: true },
             { label: 'Ya, Hapus', variant: 'primary', value: true },
         ],
         dismissible: true,              // Esc / klik latar menutup
         dismissValue: null,             // nilai yang dikembalikan saat ditutup tanpa memilih tombol
     });

   show() mengembalikan Promise berisi `value` tombol yang diklik (atau label-nya kalau value
   tidak diisi). Tombol juga boleh punya onClick(event); return false = jangan tutup.
   Hanya satu pop up tampil sekali; memanggil show() lagi menutup yang lama.
   Bahasa default mengikuti <html lang> (diatur setLanguage di app.js).
   =================================================================== */

const AL_ICONS = {
    success: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>',
    pending: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>',
    error: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M9 9l6 6M15 9l-6 6"></path></svg>',
    warning: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7.5v5.5"></path><path d="M12 16.5h.01"></path></svg>',
};

// Teks bawaan untuk preset (dipakai kalau pemanggil tidak mengisi sendiri)
const AL_TEXT = {
    id: {
        ok: 'Oke', close: 'Tutup', back: 'Kembali', cancel: 'Batal', proceed: 'Ya, Lanjut',
        successTitle: 'Berhasil!', successMsg: 'Perubahanmu sudah tersimpan.',
        pendingTitle: 'Lagi diproses...', pendingMsg: 'Prosesnya butuh waktu lebih lama dari biasanya. Tunggu sebentar ya.',
        errorTitle: 'Waduh!\nAda yang salah', errorMsg: 'Coba lagi atau hubungi bantuan kalau masalahnya masih ada.',
        confirmTitle: 'Yakin mau lanjut?', confirmMsg: 'Tindakan ini nggak bisa dibatalkan.',
    },
    en: {
        ok: 'OK', close: 'Close', back: 'Go back', cancel: 'Cancel', proceed: 'Yes, continue',
        successTitle: 'Done!', successMsg: 'Your changes have been saved.',
        pendingTitle: 'Still working...', pendingMsg: 'This is taking longer than usual. Hang tight.',
        errorTitle: 'Oops!\nSomething went wrong', errorMsg: 'Try again, or contact support if the problem keeps happening.',
        confirmTitle: 'Sure you want to continue?', confirmMsg: "This can't be undone.",
    },
};
const alText = () => AL_TEXT[(document.documentElement.getAttribute('lang') || 'id').slice(0, 2)] || AL_TEXT.id;

let alCurrent = null;
let alUid = 0;

function alClose(value) {
    if (!alCurrent) return;
    const c = alCurrent;
    alCurrent = null;
    document.removeEventListener('keydown', c.onKey, true);
    c.overlay.classList.remove('is-open');
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    setTimeout(() => {
        c.overlay.remove();
        if (!alCurrent) document.documentElement.classList.remove('al-lock');
    }, reduce ? 0 : 220);
    if (c.prevFocus && typeof c.prevFocus.focus === 'function' && document.contains(c.prevFocus)) {
        try { c.prevFocus.focus({ preventScroll: true }); } catch (e) { /* abaikan */ }
    }
    c.resolve(value);
}

function alShow(opts = {}) {
    const type = AL_ICONS[opts.type] ? opts.type : 'success';
    const dismissible = opts.dismissible !== false;
    const dismissValue = opts.dismissValue !== undefined ? opts.dismissValue : null;

    if (alCurrent) alClose(dismissValue);

    return new Promise((resolve) => {
        const id = ++alUid;
        const actions = Array.isArray(opts.actions) && opts.actions.length
            ? opts.actions
            : [{ label: alText().ok, variant: 'primary' }];

        const overlay = document.createElement('div');
        overlay.className = 'al-overlay';

        const card = document.createElement('div');
        card.className = 'al-card';
        card.setAttribute('role', 'alertdialog');
        card.setAttribute('aria-modal', 'true');
        card.setAttribute('aria-labelledby', 'al-title-' + id);
        card.setAttribute('data-type', type);

        const glow = document.createElement('div');
        glow.className = 'al-glow';
        glow.setAttribute('aria-hidden', 'true');

        const icon = document.createElement('div');
        icon.className = 'al-icon';
        icon.innerHTML = AL_ICONS[type]; // konstanta di atas, aman

        const title = document.createElement('h2');
        title.className = 'al-title';
        title.id = 'al-title-' + id;
        title.textContent = opts.title || '';

        card.append(glow, icon, title);

        if (opts.html || opts.message) {
            const msg = document.createElement('p');
            msg.className = 'al-msg';
            msg.id = 'al-msg-' + id;
            if (opts.html) msg.innerHTML = opts.html; // hanya string buatan sendiri
            else msg.textContent = opts.message;
            card.appendChild(msg);
            card.setAttribute('aria-describedby', msg.id);
        }

        if (opts.badge) {
            const badge = document.createElement('span');
            badge.className = 'al-badge';
            badge.setAttribute('data-tone', opts.badgeTone || 'dilamar');
            badge.textContent = opts.badge;
            card.appendChild(badge);
        }

        const bar = document.createElement('div');
        bar.className = 'al-actions';
        let focusBtn = null;
        actions.forEach((a) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'al-btn al-btn--' + (a.variant === 'secondary' ? 'secondary' : 'primary');
            btn.textContent = a.label;
            btn.addEventListener('click', (ev) => {
                if (typeof a.onClick === 'function' && a.onClick(ev) === false) return;
                alClose(a.value !== undefined ? a.value : a.label);
            });
            if (a.autofocus) focusBtn = btn;
            bar.appendChild(btn);
        });
        if (!focusBtn) focusBtn = bar.lastElementChild; // default: tombol terakhir (biasanya aksi utama)
        card.appendChild(bar);
        overlay.appendChild(card);

        const onKey = (e) => {
            if (e.key === 'Escape' && dismissible) {
                e.preventDefault();
                e.stopPropagation();
                alClose(dismissValue);
            } else if (e.key === 'Tab') {
                const f = card.querySelectorAll('button, a[href]');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                else if (!card.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
            }
        };
        document.addEventListener('keydown', onKey, true);

        let downOnOverlay = false;
        overlay.addEventListener('mousedown', (e) => { downOnOverlay = e.target === overlay; });
        overlay.addEventListener('click', (e) => {
            if (dismissible && downOnOverlay && e.target === overlay) alClose(dismissValue);
        });

        alCurrent = { overlay, resolve, onKey, prevFocus: document.activeElement };
        document.documentElement.classList.add('al-lock');
        document.body.appendChild(overlay);
        requestAnimationFrame(() => {
            overlay.classList.add('is-open');
            if (focusBtn) focusBtn.focus({ preventScroll: true });
        });
    });
}

window.sakaAlert = {
    show: alShow,
    close: (value) => alClose(value !== undefined ? value : null),

    success: (o = {}) => {
        const t = alText();
        return alShow({ type: 'success', title: t.successTitle, message: t.successMsg,
            actions: [{ label: t.ok, variant: 'primary' }], ...o });
    },
    pending: (o = {}) => {
        const t = alText();
        return alShow({ type: 'pending', title: t.pendingTitle, message: t.pendingMsg,
            actions: [{ label: t.close, variant: 'secondary' }], ...o });
    },
    error: (o = {}) => {
        const t = alText();
        return alShow({ type: 'error', title: t.errorTitle, message: t.errorMsg,
            actions: [{ label: t.back, variant: 'primary' }], ...o });
    },
    // Konfirmasi: mengembalikan Promise<boolean>. Esc / klik latar = false.
    confirm: (o = {}) => {
        const t = alText();
        const { confirmText, cancelText, ...rest } = o;
        return alShow({
            type: 'warning', title: t.confirmTitle, message: t.confirmMsg,
            dismissValue: false,
            actions: [
                { label: cancelText || t.cancel, variant: 'secondary', value: false, autofocus: true },
                { label: confirmText || t.proceed, variant: 'primary', value: true },
            ],
            ...rest,
        }).then((v) => v === true);
    },
};

// Jalankan ulang animasi masuk (blur -> jernih) pada satu elemen, mis. panel tab Data Master.
// Gaya animasinya ada di app.css (.saka-enter / @keyframes sakaBlurIn).
window.sakaEnter = function (el) {
    if (!el) return;
    el.classList.remove('saka-enter');
    void el.offsetWidth;                       // paksa reflow supaya animasi mulai dari awal
    el.classList.add('saka-enter');
    const done = (ev) => {
        if (ev && ev.target !== el) return;
        el.classList.remove('saka-enter');
        el.removeEventListener('animationend', done);
    };
    el.addEventListener('animationend', done);
    setTimeout(() => done(null), 1200);        // jaga-jaga kalau animationend tidak terpanggil
};


// Animasi masuk halaman auth (blur -> jernih). Gaya awal (disembunyikan) & jaring pengaman ada di app.css (html:not(.saka-ready)).
// Dimulai SETELAH halaman selesai dimuat dan tenang (event load, font siap, lalu 2 frame), supaya animasinya tidak
// habis terpotong oleh kerja berat saat load (inisialisasi JS, ganti font, layout bergeser) dan benar-benar terlihat.
// Tiap tahap punya batas waktu, jadi halaman tidak menunggu terlalu lama kalau ada yang lambat.
function sakaPageEnter() {
    const root = document.documentElement;
    const wrap = document.querySelector('.login-page-wrapper, .lg-stage');
    if (!wrap) { root.classList.add('saka-ready'); return; }       // bukan halaman auth
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !wrap.animate) { root.classList.add('saka-ready'); return; }

    const wait = (p, ms) => Promise.race([p, new Promise(res => setTimeout(res, ms))]);
    const loaded = new Promise(res => {
        if (document.readyState === 'complete') res();
        else window.addEventListener('load', () => res(), { once: true });
    });

    wait(loaded, 1500)
        .then(() => wait(document.fonts ? document.fonts.ready : Promise.resolve(), 300))
        .then(() => new Promise(res => setTimeout(res, 60)))
        .then(() => new Promise(res => requestAnimationFrame(() => requestAnimationFrame(res))))
        .then(() => {
            root.classList.add('saka-ready');                      // tampilkan halaman
            const cs = getComputedStyle(root);
            const blur = cs.getPropertyValue('--saka-blur-auth').trim() || '18px';
            const dur = (parseFloat(cs.getPropertyValue('--saka-dur-auth')) || 1.4) * 1000;
            const ease = cs.getPropertyValue('--saka-ease-auth').trim() || 'ease-in-out';
            wrap.animate(
                [{ opacity: 0, filter: 'blur(' + blur + ')' }, { opacity: 1, filter: 'blur(0px)' }],
                { duration: dur, easing: ease, fill: 'backwards' }
            );
        });
}

// ===================================================================
// PROFIL: simpan nama ke server (PATCH, balasan JSON)
// Alamat tujuan diambil dari data-update-url pada tombol Simpan.
// ===================================================================
function setupProfileForm() {
    const btn = document.getElementById('btn-save-profile');
    const nameInput = document.getElementById('profile-name');
    if (!btn || !nameInput) return;

    const clearErrors = () => {
        document.querySelectorAll('[data-profile-error]').forEach(el => el.remove());
    };

    const showError = (input, text) => {
        const p = document.createElement('p');
        p.className = 'error-msg-text';
        p.setAttribute('role', 'alert');
        p.setAttribute('data-profile-error', '');
        p.textContent = text;
        (input.closest('.form-row') || input.parentElement).appendChild(p);
    };

    btn.addEventListener('click', async () => {
        clearErrors();
        btn.disabled = true;
        try {
            let json;
            try {
                json = await sakaApi(btn.dataset.updateUrl, 'PATCH', { name: nameInput.value });
            } catch (err) {
                if (err && err.status === 422) {
                    const errs = err.errors || {};
                    if (errs.name) showError(nameInput, errs.name[0]);
                    return;
                }
                if (err && err.status) {
                    window.sakaAlert.error({ title: 'Gagal menyimpan', message: err.message || 'Terjadi kesalahan, coba lagi.' });
                    return;
                }
                throw err; // gangguan jaringan: ditangani catch di bawah
            }
            if (!json) return; // sesi habis, sudah dialihkan ke login

            // Tampilan ikut data terbaru dari server (email sudah huruf kecil)
            const d = json.data;
            nameInput.value = d.name;
            document.querySelectorAll('[data-profile-name]').forEach(el => { el.textContent = d.name; });
            document.querySelectorAll('[data-profile-email]').forEach(el => { el.textContent = d.email; });
            document.querySelectorAll('[data-profile-initial]').forEach(el => { el.textContent = d.name.charAt(0).toUpperCase(); });
            // Sidebar permanen (tidak ikut diganti PJAX), jadi diperbarui manual
            document.querySelectorAll('.sb-user-name').forEach(el => { el.textContent = d.name; });
            document.querySelectorAll('.sb-avatar:not(.has-photo)').forEach(el => { el.textContent = d.name.charAt(0).toUpperCase(); });
            document.querySelectorAll('.sb-user-mail').forEach(el => { el.textContent = d.email; });

            window.sakaAlert.success({ title: 'Tersimpan', message: json.message });
        } catch (err) {
            window.sakaAlert.error({ title: 'Gagal menyimpan', message: 'Tidak bisa terhubung ke server.' });
        } finally {
            btn.disabled = false;
        }
    });
}