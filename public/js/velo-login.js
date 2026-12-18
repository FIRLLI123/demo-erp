/*!
 * Velo Dash — Halaman Login (Executive Split Door Transition)
 * Autentikasi tetap melalui POST /login (AuthController::login).
 * Transisi Split Door HANYA dijalankan setelah server menyatakan login berhasil.
 */
(function () {
    'use strict';

    var form = document.getElementById('vdForm');
    if (!form) { return; }

    var RM = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var formCol = document.getElementById('vdFormCol');
    var em = document.getElementById('vdEmail');
    var pw = document.getElementById('vdPass');
    var eyeBtn = document.getElementById('vdEye');
    var eyeOn = document.getElementById('vdEyeOn');
    var eyeOff = document.getElementById('vdEyeOff');
    var errEl = document.getElementById('vdError');
    var btn = document.getElementById('vdSubmit');
    var doorOverlay = document.getElementById('vdDoorOverlay');
    var remember = form.querySelector('input[name="remember"]');
    var forceBackdrop = document.getElementById('vdForceBackdrop');
    var forceDeviceEl = document.getElementById('vdForceDevice');
    var forceSinceEl = document.getElementById('vdForceSince');
    var forceSinceWrap = document.getElementById('vdForceSinceWrap');
    var forceCancelBtn = document.getElementById('vdForceCancel');
    var forceConfirmBtn = document.getElementById('vdForceConfirm');

    var busy = false;
    var transitioning = false;
    var navigated = false;
    var showPw = false;
    var runId = 0;
    var skipFn = null;

    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    /* ---------------- Ingat Saya (Simpan & Isi Ulang Email + Password) ---------------- */
    var CRED_KEY = 'vd_saved_login_v1';
    function encodeCred(obj) {
        try { return btoa(unescape(encodeURIComponent(JSON.stringify(obj)))); } catch (e) { return ''; }
    }
    function decodeCred(str) {
        try { return JSON.parse(decodeURIComponent(escape(atob(str)))); } catch (e) { return null; }
    }
    function saveRememberedCreds(emailVal, passVal) {
        try {
            var encoded = encodeCred({ e: emailVal, p: passVal });
            if (encoded) { localStorage.setItem(CRED_KEY, encoded); }
        } catch (e) {}
    }
    function clearRememberedCreds() {
        try { localStorage.removeItem(CRED_KEY); } catch (e) {}
    }
    (function restoreRememberedCreds() {
        try {
            var raw = localStorage.getItem(CRED_KEY);
            if (!raw) { return; }
            var saved = decodeCred(raw);
            if (!saved || typeof saved !== 'object') { return; }
            if (saved.e && !em.value.trim()) { em.value = String(saved.e); }
            if (saved.p && !pw.value) { pw.value = String(saved.p); }
            if (remember) { remember.checked = true; }
        } catch (e) {}
    })();
    if (remember) {
        remember.addEventListener('change', function () {
            if (!remember.checked) { clearRememberedCreds(); }
        });
    }

    /* ---------------- Toggle kata sandi ---------------- */
    if (eyeBtn) {
        eyeBtn.addEventListener('click', function () {
            showPw = !showPw;
            pw.type = showPw ? 'text' : 'password';
            eyeBtn.setAttribute('aria-pressed', showPw ? 'true' : 'false');
            eyeBtn.setAttribute('aria-label', showPw ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            if (eyeOn) { eyeOn.style.display = showPw ? 'none' : ''; }
            if (eyeOff) { eyeOff.style.display = showPw ? '' : 'none'; }
        });
    }

    /* ---------------- Status loading / error ---------------- */
    function setLoading(on) {
        btn.classList.toggle('loading', on);
        btn.disabled = on;
        btn.setAttribute('aria-busy', on ? 'true' : 'false');
        em.disabled = on;
        pw.disabled = on;
        if (eyeBtn) { eyeBtn.disabled = on; }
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

    function failSequence(msg) {
        setLoading(false);
        var emailBad = !em.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em.value.trim());
        var target = emailBad ? em : pw;
        if (target === pw) { pw.value = ''; }
        showError(msg, target);

        if (!RM && formCol) {
            formCol.classList.remove('vd-shake');
            void formCol.offsetWidth;
            formCol.classList.add('vd-shake');
            setTimeout(function () { formCol.classList.remove('vd-shake'); }, 520);
        }
        target.focus();
        busy = false;
    }

    /* ---------------- Transisi sukses: Opsi C Split Door ---------------- */
    function goDashboard(url) {
        if (navigated) { return; }
        navigated = true;
        try { sessionStorage.setItem('vd-reveal', String(Date.now())); } catch (e) {}
        window.location.assign(url);
    }

    async function playSuccess(url) {
        var id = ++runId;
        transitioning = true;
        skipFn = function () { goDashboard(url); };

        if (RM || !doorOverlay) {
            document.documentElement.style.transition = 'opacity 220ms ease';
            document.documentElement.style.opacity = '0';
            await sleep(230);
            if (id !== runId) { return; }
            goDashboard(url);
            return;
        }

        doorOverlay.classList.add('active');
        // Pastikan browser membaca state awal sebelum menutup pintu.
        void doorOverlay.offsetWidth;
        doorOverlay.classList.add('closed');

        // Tunggu pintu maroon menutup rapat + logo Velo Dash tampil sebentar (~520 ms) lalu pindah.
        await sleep(520);
        if (id !== runId) { return; }
        goDashboard(url);
    }

    function skipOnInput() { if (skipFn && transitioning) { skipFn(); } }
    document.addEventListener('pointerdown', skipOnInput, true);
    document.addEventListener('keydown', function (e) {
        if (skipFn && transitioning) {
            e.preventDefault();
            skipFn();
        }
    }, true);

    /* ---------------- Modal Konfirmasi Perangkat Aktif ---------------- */
    function openForceModal(deviceName, sinceText) {
        if (!forceBackdrop) { return false; }
        if (forceDeviceEl) { forceDeviceEl.textContent = deviceName || 'Perangkat lain'; }
        if (forceSinceEl && forceSinceWrap) {
            if (sinceText) {
                forceSinceEl.textContent = sinceText;
                forceSinceWrap.style.display = '';
            } else {
                forceSinceWrap.style.display = 'none';
            }
        }
        forceBackdrop.classList.add('open');
        forceBackdrop.setAttribute('aria-hidden', 'false');
        if (forceConfirmBtn) { forceConfirmBtn.focus(); }
        return true;
    }

    function closeForceModal() {
        if (!forceBackdrop) { return; }
        forceBackdrop.classList.remove('open');
        forceBackdrop.setAttribute('aria-hidden', 'true');
    }

    if (forceCancelBtn) {
        forceCancelBtn.addEventListener('click', function () {
            closeForceModal();
            pw.focus();
        });
    }
    if (forceBackdrop) {
        forceBackdrop.addEventListener('click', function (ev) {
            if (ev.target === forceBackdrop) {
                closeForceModal();
            }
        });
    }
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && forceBackdrop && forceBackdrop.classList.contains('open')) {
            closeForceModal();
        }
    });
    if (forceConfirmBtn) {
        forceConfirmBtn.addEventListener('click', function () {
            closeForceModal();
            submitLogin(true);
        });
    }

    /* ---------------- Submit ---------------- */
    async function submitLogin(forceLogin) {
        if (busy) { return; }
        busy = true;
        clearError();

        var emailVal = em.value.trim();
        if (!emailVal || !pw.value) {
            failSequence(!emailVal ? 'Email wajib diisi.' : 'Kata sandi wajib diisi.');
            if (emailVal) { pw.focus(); }
            return;
        }

        var body = new FormData(form);
        if (forceLogin) {
            body.set('force_login', '1');
        }
        setLoading(true);
        var t0 = performance.now();
        var ok = false, data = null, msg = '', redirect = '', needForceConfirm = false;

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
            } else if (res.status === 423 && data && data.can_force_login && !forceLogin) {
                needForceConfirm = true;
            } else if (res.status === 419) {
                msg = 'Sesi halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
            } else {
                msg = firstError(data) || 'Terjadi kesalahan pada server. Silakan coba lagi.';
            }
        } catch (err) {
            msg = 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.';
        }

        // Loading tampil minimal 420 ms agar tidak berkedip terlalu cepat.
        var wait = 420 - (performance.now() - t0);
        if (wait > 0) { await sleep(wait); }

        if (ok) {
            if (remember && remember.checked) {
                saveRememberedCreds(emailVal, pw.value);
            } else {
                clearRememberedCreds();
            }
            btn.classList.remove('loading');
            btn.setAttribute('aria-busy', 'false');
            playSuccess(redirect);
        } else if (needForceConfirm) {
            setLoading(false);
            busy = false;
            if (!openForceModal(data.active_device, data.active_since)) {
                failSequence(firstError(data) || 'Akun sedang aktif di perangkat lain.');
            }
        } else {
            failSequence(msg);
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        submitLogin(false);
    });

    window.addEventListener('pagehide', function () { runId++; });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { window.location.reload(); } });

    /* ---------------- Reveal Split Door pasca Logout ---------------- */
    function initLogoutReveal() {
        if (window.__vdLoginFade) {
            var de = document.documentElement;
            window.requestAnimationFrame(function () {
                de.style.transition = 'opacity 240ms ease';
                de.style.opacity = '1';
                setTimeout(function () { de.style.transition = ''; de.style.opacity = ''; }, 280);
            });
            return;
        }
        if (!window.__vdLogoutReveal) { return; }

        var overlay = document.getElementById('vd-login-reveal-overlay');
        if (!overlay) { return; }
        window.__vdLoginRevealRunning = true;

        var leftDoor = overlay.querySelector('[data-vd-door="left"]');
        var rightDoor = overlay.querySelector('[data-vd-door="right"]');
        var seam = overlay.querySelector('[data-vd-door="seam"]');
        var crest = overlay.querySelector('[data-vd-door="crest"]');
        var done = false;

        function finish() {
            if (done) { return; }
            done = true;
            if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
            document.removeEventListener('keydown', finish, true);
        }

        overlay.addEventListener('pointerdown', finish, { once: true });
        document.addEventListener('keydown', finish, true);

        setTimeout(function () {
            if (done) { return; }
            if (crest) {
                crest.style.transition = 'opacity 180ms ease, transform 200ms ease';
                crest.style.opacity = '0';
                crest.style.transform = 'translate(-50%, -50%) scale(0.92)';
            }
            if (seam) {
                seam.style.transition = 'opacity 160ms ease';
                seam.style.opacity = '0';
            }
            setTimeout(function () {
                if (done) { return; }
                var ease = 'transform 600ms cubic-bezier(0.76, 0, 0.24, 1)';
                if (leftDoor) {
                    leftDoor.style.transition = ease;
                    leftDoor.style.transform = 'translateX(-103%)';
                }
                if (rightDoor) {
                    rightDoor.style.transition = ease;
                    rightDoor.style.transform = 'translateX(103%)';
                }
                setTimeout(finish, 640);
            }, 120);
        }, 100);
    }

    /* ---------------- Opsi 3: Center Logo Intro -> Diagonal Dock ---------------- */
    function initCenterIntro() {
        if (!window.__vdCenterIntro) { return; }

        var intro = document.getElementById('vd-intro-overlay');
        if (!intro) {
            document.documentElement.classList.remove('vd-intro-pending');
            return;
        }
        window.__vdIntroRunning = true;

        var crest = intro.querySelector('[data-vd-intro="crest"]');
        var done = false;

        function finish() {
            if (done) { return; }
            done = true;
            document.documentElement.classList.remove('vd-intro-pending');
            document.documentElement.classList.add('vd-intro-reveal');
            if (intro.parentNode) { intro.parentNode.removeChild(intro); }
            document.removeEventListener('keydown', finish, true);
        }

        intro.addEventListener('pointerdown', finish, { once: true });
        document.addEventListener('keydown', finish, true);

        setTimeout(function () {
            if (done) { return; }
            if (crest) {
                crest.style.opacity = '0';
                crest.style.transform = 'scale(0.92)';
            }

            setTimeout(function () {
                if (done) { return; }
                var targetClip = window.innerWidth >= 1024
                    ? 'polygon(0 0, 53% 0, 43.46% 100%, 0 100%)'
                    : 'polygon(0 0, 100% 0, 100% 24%, 0 28%)';

                intro.style.transition = 'clip-path 620ms cubic-bezier(0.76, 0, 0.24, 1)';
                intro.style.clipPath = targetClip;

                document.documentElement.classList.remove('vd-intro-pending');
                document.documentElement.classList.add('vd-intro-reveal');

                setTimeout(function () {
                    if (done) { return; }
                    intro.style.transition = 'opacity 260ms ease';
                    intro.style.opacity = '0';
                    intro.style.pointerEvents = 'none';
                    setTimeout(finish, 270);
                }, 560);
            }, 130);
        }, 300);
    }

    /* ---------------- Opsi B: Precision Ring Cursor (desktop mouse only) ---------------- */
    function initCursorRing() {
        var ring = document.getElementById('vdCursorRing');
        if (!ring || RM) { return; }
        if (window.matchMedia && !window.matchMedia('(hover: hover) and (pointer: fine)').matches) { return; }

        var tx = -100, ty = -100, rx = -100, ry = -100;
        var visible = false;
        var raf = 0;

        function tick() {
            rx += (tx - rx) * 0.22;
            ry += (ty - ry) * 0.22;
            ring.style.transform = 'translate3d(' + rx.toFixed(1) + 'px,' + ry.toFixed(1) + 'px,0)';
            if (visible) {
                raf = window.requestAnimationFrame(tick);
            } else {
                raf = 0;
            }
        }

        function hideRing() {
            visible = false;
            ring.classList.remove('visible', 'on-dark', 'on-mod', 'on-field', 'on-btn');
        }

        document.addEventListener('pointermove', function (e) {
            if (e.pointerType && e.pointerType !== 'mouse') { hideRing(); return; }
            if (transitioning || document.getElementById('vd-intro-overlay') || document.getElementById('vd-login-reveal-overlay')) {
                hideRing();
                return;
            }
            tx = e.clientX;
            ty = e.clientY;
            if (!visible) {
                rx = tx;
                ry = ty;
                visible = true;
                ring.classList.add('visible');
                if (!raf) { raf = window.requestAnimationFrame(tick); }
            }

            var target = e.target;
            if (target && target.closest) {
                var onLeft = !!target.closest('.vd-left');
                var onMod = !!target.closest('.vd-mod-card');
                var onField = !!target.closest('.vd-input-wrap');
                var onBtn = !!target.closest('.vd-btn');
                ring.classList.toggle('on-dark', onLeft);
                ring.classList.toggle('on-mod', onMod);
                ring.classList.toggle('on-field', onField);
                ring.classList.toggle('on-btn', onBtn);
            }
        }, { passive: true });

        document.addEventListener('pointerleave', hideRing);
        window.addEventListener('blur', hideRing);
        window.addEventListener('pagehide', function () {
            hideRing();
            if (raf) { window.cancelAnimationFrame(raf); raf = 0; }
        });
    }

    initLogoutReveal();
    initCenterIntro();
    initCursorRing();
})();
