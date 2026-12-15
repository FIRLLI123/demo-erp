/*!
 * Velo Dash — Dashboard Reveal (Opsi C: Split Door Reveal)
 * Membuka pintu maroon dari tengah ke kiri-kanan setelah login sukses,
 * tanpa kedipan putih karena overlay awal dipasang inline di <head>.
 */
(function (global) {
    'use strict';

    function collectItems() {
        var main = document.querySelector('main');
        if (!main) { return []; }
        var items = [].slice.call(main.children);
        if (items.length === 1) { items = [].slice.call(items[0].children); }
        return items.filter(function (el) {
            var tag = (el.tagName || '').toLowerCase();
            return tag !== 'script' && tag !== 'style' && tag !== 'template';
        }).slice(0, 12);
    }

    function runReveal() {
        var overlay = document.getElementById('vd-overlay');
        if (!overlay) { return; }
        global.__vdRunning = true;

        var leftDoor = overlay.querySelector('[data-vd-door="left"]');
        var rightDoor = overlay.querySelector('[data-vd-door="right"]');
        var seam = overlay.querySelector('[data-vd-door="seam"]');
        var crest = overlay.querySelector('[data-vd-door="crest"]');

        var items = collectItems();
        items.forEach(function (el) { el.style.opacity = '0'; });
        var anims = [];
        var finished = false;

        function finish() {
            if (finished) { return; }
            finished = true;
            if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
            anims.forEach(function (a) { try { a.cancel(); } catch (e) {} });
            items.forEach(function (el) { el.style.opacity = ''; });
            document.removeEventListener('keydown', finish, true);
            global.removeEventListener('pagehide', finish);
        }

        // Klik atau tekan tombol apa pun langsung menyelesaikan reveal.
        overlay.style.pointerEvents = 'auto';
        overlay.addEventListener('pointerdown', finish, { once: true });
        document.addEventListener('keydown', finish, true);
        global.addEventListener('pagehide', finish);

        setTimeout(function () {
            if (finished) { return; }

            // 1. Pudarkan crest & garis tengah lebih dulu
            if (crest) {
                crest.style.transition = 'opacity 180ms ease, transform 200ms ease';
                crest.style.opacity = '0';
                crest.style.transform = 'translate(-50%, -50%) scale(0.92)';
            }
            if (seam) {
                seam.style.transition = 'opacity 160ms ease';
                seam.style.opacity = '0';
            }

            // 2. Belah pintu maroon ke kiri & kanan
            setTimeout(function () {
                if (finished) { return; }
                var ease = 'transform 620ms cubic-bezier(0.76, 0, 0.24, 1)';
                if (leftDoor) {
                    leftDoor.style.transition = ease;
                    leftDoor.style.transform = 'translateX(-103%)';
                }
                if (rightDoor) {
                    rightDoor.style.transition = ease;
                    rightDoor.style.transform = 'translateX(103%)';
                }

                // 3. Elemen dashboard muncul lembut berurutan
                items.forEach(function (el, i) {
                    el.style.opacity = '';
                    if (el.animate) {
                        anims.push(el.animate(
                            [{ opacity: 0, transform: 'translateY(12px)' }, { opacity: 1, transform: 'translateY(0)' }],
                            { duration: 480, delay: 140 + i * 55, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'backwards' }
                        ));
                    }
                });

                setTimeout(finish, 680);
            }, 130);
        }, 120);
    }

    function initReveal() {
        if (global.__vdFade) {
            var de = document.documentElement;
            global.requestAnimationFrame(function () {
                de.style.transition = 'opacity 240ms ease';
                de.style.opacity = '1';
                setTimeout(function () { de.style.transition = ''; de.style.opacity = ''; }, 280);
            });
            return;
        }
        if (!global.__vdReveal) { return; }

        var started = false;
        var go = function () { if (started) { return; } started = true; runReveal(); };
        if (document.readyState === 'complete') { go(); }
        else { global.addEventListener('load', go); }
        setTimeout(go, 2800);
    }

    /* ------------------------------------------------------------------
     * TRANSISI LOGOUT: Tutup pintu maroon Split Door lalu submit /logout
     * ------------------------------------------------------------------ */
    function initLogoutTransition() {
        var loggingOut = false;

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') { return; }
            var action = (form.getAttribute('action') || '').toLowerCase();
            if (!/\/logout(\?|$)/.test(action)) { return; }
            if (loggingOut) { e.preventDefault(); return; }

            loggingOut = true;
            e.preventDefault();

            var rm = !!(global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches);
            var btns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            btns.forEach(function (b) { b.disabled = true; });

            function doSubmit() {
                try { sessionStorage.setItem('vd-logout-reveal', String(Date.now())); } catch (err) {}
                HTMLFormElement.prototype.submit.call(form);
            }

            if (rm) {
                document.documentElement.style.transition = 'opacity 200ms ease';
                document.documentElement.style.opacity = '0';
                setTimeout(doSubmit, 210);
                return;
            }

            var iconEl = document.querySelector('link[rel="icon"]');
            var logoUrl = (iconEl && iconEl.href) ? iconEl.href : '/images/logo_wahana.png';

            var o = document.createElement('div');
            o.id = 'vd-logout-overlay';
            o.setAttribute('aria-hidden', 'true');
            o.style.cssText = 'position:fixed;inset:0;z-index:2147483000;overflow:hidden;pointer-events:auto';
            o.innerHTML =
                '<div data-vd-door="left" style="position:absolute;top:0;bottom:0;left:0;width:50.5%;background:linear-gradient(145deg,#9E193E 0%,#7A102D 58%,#4E0A1D 100%);box-shadow:8px 0 32px rgba(0,0,0,.32);transform:translateX(-102%);transition:transform 400ms cubic-bezier(0.76,0,0.24,1);will-change:transform"></div>' +
                '<div data-vd-door="right" style="position:absolute;top:0;bottom:0;right:0;width:50.5%;background:linear-gradient(215deg,#9E193E 0%,#7A102D 58%,#4E0A1D 100%);box-shadow:-8px 0 32px rgba(0,0,0,.32);transform:translateX(102%);transition:transform 400ms cubic-bezier(0.76,0,0.24,1);will-change:transform"></div>' +
                '<div data-vd-door="seam" style="position:absolute;top:0;bottom:0;left:50%;width:2px;margin-left:-1px;background:linear-gradient(180deg,transparent,rgba(244,114,146,.65),transparent);opacity:0;transition:opacity 200ms ease"></div>' +
                '<div data-vd-door="crest" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) scale(0.88);opacity:0;display:flex;flex-direction:column;align-items:center;gap:12px;color:#fff;font-family:\'Plus Jakarta Sans\',system-ui,sans-serif;transition:opacity 220ms ease 130ms,transform 280ms cubic-bezier(0.22,1,0.36,1) 130ms">' +
                    '<div style="width:68px;height:68px;border-radius:18px;background:#fff;padding:9px;box-shadow:0 18px 38px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center">' +
                        '<img src="' + logoUrl + '" alt="" style="width:100%;height:100%;object-fit:contain;display:block">' +
                    '</div>' +
                    '<div style="font-size:18px;font-weight:800;letter-spacing:.2px">Velo <span style="color:#F47292">Dash</span></div>' +
                '</div>';
            document.documentElement.appendChild(o);

            // Force reflow lalu tutup pintu maroon
            void o.offsetWidth;
            var leftDoor = o.querySelector('[data-vd-door="left"]');
            var rightDoor = o.querySelector('[data-vd-door="right"]');
            var seam = o.querySelector('[data-vd-door="seam"]');
            var crest = o.querySelector('[data-vd-door="crest"]');
            if (leftDoor) { leftDoor.style.transform = 'translateX(0)'; }
            if (rightDoor) { rightDoor.style.transform = 'translateX(0)'; }
            if (seam) { seam.style.opacity = '1'; }
            if (crest) {
                crest.style.opacity = '1';
                crest.style.transform = 'translate(-50%, -50%) scale(1)';
            }

            setTimeout(doSubmit, 480);
        }, true);
    }

    /* ------------------------------------------------------------------
     * OPSI 1: SOFT PRECISION RING CURSOR DI DASHBOARD (DESKTOP MOUSE ONLY)
     * ------------------------------------------------------------------ */
    function initDashboardCursor() {
        if (global.matchMedia) {
            if (global.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
            if (!global.matchMedia('(hover: hover) and (pointer: fine)').matches) { return; }
        }
        if (document.getElementById('vd-dash-cursor')) { return; }

        var ring = document.createElement('div');
        ring.id = 'vd-dash-cursor';
        ring.setAttribute('aria-hidden', 'true');
        document.body.appendChild(ring);

        var tx = -100, ty = -100, rx = -100, ry = -100;
        var visible = false;
        var raf = 0;

        function tick() {
            rx += (tx - rx) * 0.24;
            ry += (ty - ry) * 0.24;
            ring.style.transform = 'translate3d(' + rx.toFixed(1) + 'px,' + ry.toFixed(1) + 'px,0)';
            if (visible) {
                raf = global.requestAnimationFrame(tick);
            } else {
                raf = 0;
            }
        }

        function hide() {
            visible = false;
            ring.classList.remove('visible', 'on-dark', 'on-action', 'on-table');
        }

        document.addEventListener('pointermove', function (e) {
            if (e.pointerType && e.pointerType !== 'mouse') { hide(); return; }
            if (document.getElementById('vd-overlay') || document.getElementById('vd-logout-overlay')) {
                hide();
                return;
            }
            tx = e.clientX;
            ty = e.clientY;
            if (!visible) {
                rx = tx;
                ry = ty;
                visible = true;
                ring.classList.add('visible');
                if (!raf) { raf = global.requestAnimationFrame(tick); }
            }

            var target = e.target;
            if (target && target.closest) {
                var onDark = !!target.closest('aside, [data-vd-cluster], [data-vd-avatar]');
                var onAction = !!target.closest('a, button, select, summary, [role="button"], input[type="checkbox"], input[type="radio"]');
                var onTable = !onAction && !onDark && !!target.closest('table, input, textarea');
                ring.classList.toggle('on-dark', onDark);
                ring.classList.toggle('on-action', onAction);
                ring.classList.toggle('on-table', onTable);
            }
        }, { passive: true });

        document.addEventListener('pointerleave', hide);
        global.addEventListener('blur', hide);
        global.addEventListener('pagehide', function () {
            hide();
            if (raf) { global.cancelAnimationFrame(raf); raf = 0; }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initReveal();
            initLogoutTransition();
            initDashboardCursor();
        });
    } else {
        initReveal();
        initLogoutTransition();
        initDashboardCursor();
    }
})(window);
