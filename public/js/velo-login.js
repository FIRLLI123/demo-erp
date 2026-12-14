/*!
 * Velo Dash — Halaman Login (Liquid Morph)
 * Membungkus form login yang sudah ada: autentikasi tetap lewat POST /login (AuthController::login),
 * animasi banjir HANYA dijalankan setelah server menyatakan login berhasil.
 */
(function () {
    'use strict';

    var stage = document.getElementById('vdStage');
    if (!stage || !window.VeloLiquid) { return; }

    var RM = window.VeloLiquid.reduced;
    var form = document.getElementById('vdForm');
    var formCol = document.getElementById('vdFormCol');
    var em = document.getElementById('vdEmail');
    var pw = document.getElementById('vdPass');
    var eyeBtn = document.getElementById('vdEye');
    var eyeOn = document.getElementById('vdEyeOn');
    var eyeOff = document.getElementById('vdEyeOff');
    var errEl = document.getElementById('vdError');
    var btn = document.getElementById('vdSubmit');
    var mascot = document.getElementById('vdMascot');
    var remember = form.querySelector('input[name="remember"]');

    var layer = new window.VeloLiquid.Layer(document.getElementById('vdLiquid'));
    var busy = false;
    var flooding = false;
    var navigated = false;
    var showPw = false;
    var lockMascot = false;
    var runId = 0;
    var skipFn = null;

    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    /* ---------------- Posisi diam cairan (responsif) ---------------- */
    var baseH = Math.max(window.innerHeight, (window.visualViewport && window.visualViewport.height) || 0);

    function restTargets() {
        var w = window.innerWidth;
        var kb = stage.classList.contains('vd-kb');
        if (w >= 1024) { return { v: false, b: 0.452, r: 0.498 }; }
        if (w >= 768) { return { v: false, b: 0.40, r: 0.44 }; }
        return kb ? { v: true, b: 0.195, r: 0.22 } : { v: true, b: 0.30, r: 0.335 };
    }

    function applyRest(immediate) {
        if (flooding) { return; }
        var t = restTargets();
        if (layer.vertical !== t.v) { layer.setVertical(t.v); immediate = true; }
        layer.moveRest(t.b, t.r, immediate ? 0 : 350);
    }

    function checkKeyboard() {
        var vv = window.visualViewport;
        if (!vv || window.innerWidth >= 768) {
            if (stage.classList.contains('vd-kb')) { stage.classList.remove('vd-kb'); stage.style.height = ''; applyRest(false); }
            return;
        }
        if (vv.height > baseH) { baseH = vv.height; }
        var kb = vv.height < baseH * 0.78;
        if (kb !== stage.classList.contains('vd-kb')) {
            stage.classList.toggle('vd-kb', kb);
            stage.style.height = kb ? (vv.height + 'px') : '';
            applyRest(false);
        } else if (kb) {
            stage.style.height = vv.height + 'px';
        }
    }

    applyRest(true);
    if (!RM) { layer.start(); }
    window.addEventListener('resize', function () { baseH = Math.max(baseH, window.innerHeight); applyRest(false); checkKeyboard(); });
    window.addEventListener('orientationchange', function () { setTimeout(function () { baseH = window.innerHeight; checkKeyboard(); applyRest(true); }, 250); });
    if (window.visualViewport) { window.visualViewport.addEventListener('resize', checkKeyboard); }

    /* ---------------- Maskot ---------------- */
    function baseState() {
        var a = document.activeElement;
        if (a === pw) { return showPw ? 'peek' : 'hiding'; }
        if (a === em) { return 'watching'; }
        return 'idle';
    }

    function updateEyes() {
        var s = mascot.dataset.state, ex = 0, ey = 0;
        if (!RM) {
            if (s === 'watching') {
                var n = Math.min(em.value.length, 14);
                ex = -6 + (n / 14) * 12;
                ey = 5;
            } else if (s === 'peek') {
                ex = -6; ey = -4;
            }
        }
        mascot.style.setProperty('--ex', ex);
        mascot.style.setProperty('--ey', ey);
    }

    function setMascot(state) {
        mascot.dataset.state = state;
        updateEyes();
    }

    function refreshMascot() {
        if (lockMascot) { return; }
        setMascot(baseState());
    }

    em.addEventListener('focus', refreshMascot);
    em.addEventListener('input', function () { if (!lockMascot) { updateEyes(); } });
    em.addEventListener('blur', function () { setTimeout(refreshMascot, 0); });
    pw.addEventListener('focus', refreshMascot);
    pw.addEventListener('blur', function () { setTimeout(refreshMascot, 0); });

    eyeBtn.addEventListener('click', function () {
        showPw = !showPw;
        pw.type = showPw ? 'text' : 'password';
        eyeBtn.setAttribute('aria-pressed', showPw ? 'true' : 'false');
        eyeBtn.setAttribute('aria-label', showPw ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        eyeOn.style.display = showPw ? 'none' : '';
        eyeOff.style.display = showPw ? '' : 'none';
        // Saat tombol mata ditekan fokus pindah ke tombol; tetap perlakukan sebagai interaksi password.
        if (!lockMascot) { setMascot(showPw ? 'peek' : (document.activeElement === pw ? 'hiding' : 'idle')); }
    });

    // Fokus di mobile: pastikan field yang diisi tidak tertutup keyboard.
    [em, pw].forEach(function (f) {
        f.addEventListener('focus', function () {
            if (window.innerWidth < 768) {
                setTimeout(function () { try { f.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (e) {} }, 300);
            }
        });
    });

    /* ---------------- Status loading / error ---------------- */
    function setLoading(on) {
        btn.classList.toggle('loading', on);
        btn.disabled = on;
        btn.setAttribute('aria-busy', on ? 'true' : 'false');
        em.disabled = on;
        pw.disabled = on;
        eyeBtn.disabled = on;
        if (remember) { remember.disabled = on; }
    }

    function clearError() {
        errEl.textContent = '';
        errEl.classList.remove('show');
        em.removeAttribute('aria-invalid');
        pw.removeAttribute('aria-invalid');
    }

    function showError(msg, focusField) {
        errEl.textContent = msg;
        errEl.classList.remove('show');
        void errEl.offsetWidth;
        errEl.classList.add('show');
        em.setAttribute('aria-invalid', 'true');
        if (focusField === pw) { pw.setAttribute('aria-invalid', 'true'); }
    }

    function firstError(data) {
        if (!data) { return ''; }
        if (data.errors) {
            var k = Object.keys(data.errors)[0];
            if (k && data.errors[k] && data.errors[k][0]) { return data.errors[k][0]; }
        }
        return data.message || '';
    }

    function failSequence(msg, data) {
        setLoading(false);
        var emailBad = !em.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em.value.trim());
        var target = emailBad ? em : pw;
        if (target === pw) { pw.value = ''; }
        showError(msg, target);

        layer.ripple();
        lockMascot = true;
        setMascot('error');
        if (!RM) {
            formCol.classList.remove('vd-shake');
            void formCol.offsetWidth;
            formCol.classList.add('vd-shake');
        }
        setTimeout(function () {
            formCol.classList.remove('vd-shake');
            lockMascot = false;
            refreshMascot();
        }, 800);
        target.focus();
        busy = false;
    }

    /* ---------------- Urutan sukses (PRD 7.1) ---------------- */
    function goDashboard(url) {
        if (navigated) { return; }
        navigated = true;
        try { sessionStorage.setItem('vd-reveal', String(Date.now())); } catch (e) {}
        window.location.assign(url);
    }

    async function playSuccess(url) {
        var id = ++runId;
        flooding = true;
        stage.classList.add('vd-flooding');
        lockMascot = true;
        setMascot('happy');
        skipFn = function () { goDashboard(url); };

        if (RM) {
            // Gerak dikurangi: tanpa banjir, memudar ~250 ms lalu pindah.
            document.documentElement.style.transition = 'opacity 250ms ease';
            document.documentElement.style.opacity = '0';
            await sleep(260);
            if (id !== runId) { return; }
            goDashboard(url);
            return;
        }

        await sleep(400);
        if (id !== runId) { return; }
        layer.flood();

        // t = 1400 ms: layar sudah tertutup; ganti di bawah cairan lalu pindah ke dashboard.
        await sleep(1000);
        if (id !== runId) { return; }
        stage.classList.add('vd-leaving');
        goDashboard(url);
    }

    function skipOnInput() { if (skipFn) { skipFn(); } }
    document.addEventListener('pointerdown', skipOnInput, true);
    document.addEventListener('keydown', function (e) { if (skipFn && flooding) { e.preventDefault(); skipFn(); } }, true);

    /* ---------------- Submit ---------------- */
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (busy) { return; }
        busy = true;
        clearError();

        var emailVal = em.value.trim();
        if (!emailVal || !pw.value) {
            failSequence(!emailVal ? 'Email wajib diisi.' : 'Kata sandi wajib diisi.', null);
            if (emailVal) { pw.focus(); }
            return;
        }

        var body = new FormData(form); // diambil sebelum field dikunci
        setLoading(true);
        var t0 = performance.now();
        var ok = false, data = null, msg = '', redirect = '';

        try {
            var res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') || {}).content || ''
                },
                body: body,
                credentials: 'same-origin'
            });
            try { data = await res.json(); } catch (err) { data = null; }
            if (res.ok && data && data.success && data.redirect) {
                ok = true;
                redirect = data.redirect;
            } else if (res.status === 419) {
                msg = 'Sesi halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
            } else {
                msg = firstError(data) || 'Terjadi kesalahan pada server. Silakan coba lagi.';
            }
        } catch (err) {
            msg = 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.';
        }

        // Loading tampil minimal 600 ms supaya tidak berkedip.
        var wait = 600 - (performance.now() - t0);
        if (wait > 0) { await sleep(wait); }

        if (ok) {
            btn.classList.remove('loading');
            btn.setAttribute('aria-busy', 'false');
            playSuccess(redirect);
        } else {
            failSequence(msg, data);
        }
    });

    // Back/forward cache atau pindah halaman saat animasi: batalkan dengan bersih.
    window.addEventListener('pagehide', function () { runId++; layer.cancel(); layer.stop(); });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { window.location.reload(); } });

    refreshMascot();
})();
