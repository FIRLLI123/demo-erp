/*!
 * Velo Dash — Liquid Morph Engine
 * Dipakai bersama oleh halaman login (banjir) dan layout dashboard (sapuan/reveal).
 * JavaScript murni, tanpa pustaka animasi. Lihat PRD: design_animated_lquidmorphin_login_to_dashboard.prd
 */
(function (global) {
    'use strict';

    var NS = 'http://www.w3.org/2000/svg';
    var RM = !!(global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches);

    // Warna default = token tema Velo Dash (rose-600/700/500 & slate-900/800)
    var DEF = {
        redDark: '#BE123C',
        redLight: '#F43F5E',
        black: '#0F172A',
        black2: '#1E293B'
    };

    var easeInOut = function (k) { return k < 0.5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2; };
    var easeOut = function (k) { return 1 - Math.pow(1 - k, 3); };

    function cssVar(el, name, fb) {
        try {
            var v = global.getComputedStyle(el).getPropertyValue(name).trim();
            return v || fb;
        } catch (e) { return fb; }
    }

    function mk(tag, attrs) {
        var n = document.createElementNS(NS, tag);
        for (var k in attrs) { n.setAttribute(k, attrs[k]); }
        return n;
    }

    // x(y,t) = base + A * (3 gelombang sinus)
    function edge(x, y, t, a, p, s) {
        return x + a * (0.55 * Math.sin(y / (90 * s) + t * 0.9 + p) +
                        0.30 * Math.sin(y / (43 * s) - t * 1.25 + p * 1.7) +
                        0.45 * Math.sin(y / (170 * s) + t * 0.55 + p * 0.6));
    }

    // main = panjang sumbu utama (W di desktop, H di mobile), cross = sumbu gelombang.
    function band(L, R, t, p, main, cross, vertical, step, boost) {
        var k = Math.min(1.5, Math.max(0.6, main / 960));
        var s = cross / 600;
        var a = (12 + 22 * boost) * k;
        var ys = [], d = '', i, e;
        for (var y = -step; y <= cross + step; y += step) { ys.push(y); }
        for (i = 0; i < ys.length; i++) {
            e = edge(R * main, ys[i], t, a, p, s).toFixed(1);
            d += (i ? 'L' : 'M') + (vertical ? (ys[i] + ',' + e) : (e + ',' + ys[i]));
        }
        for (i = ys.length - 1; i >= 0; i--) {
            e = edge(L * main, ys[i], t, a, p + 1.3, s).toFixed(1);
            d += 'L' + (vertical ? (ys[i] + ',' + e) : (e + ',' + ys[i]));
        }
        return d + 'Z';
    }

    function Layer(host) {
        var self = this;
        this.host = host;
        this.vertical = false;
        this.S = { rR: 0.498, bR: 0.452, rL: -0.44, bL: -0.44, boost: 0 };
        this.runId = 0;
        this.t = 0;
        this.running = false;
        this.raf = 0;
        this.last = 0;
        this.slow = 1;
        this._frames = 0;
        this._acc = 0;
        this.W = 0;
        this.H = 0;

        var uid = 'vd' + Math.floor(Math.random() * 1e6);
        var cRedDark = cssVar(host, '--vd-red-dark', DEF.redDark);
        var cRedLight = cssVar(host, '--vd-red-light', DEF.redLight);
        var cBlack = cssVar(host, '--vd-black', DEF.black);
        var cBlack2 = cssVar(host, '--vd-black-2', DEF.black2);

        var svg = mk('svg', { 'aria-hidden': 'true', focusable: 'false', preserveAspectRatio: 'none' });
        svg.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none;contain:paint;display:block';

        var defs = mk('defs', {});
        var gr = mk('linearGradient', { id: uid + 'r', x1: '0', y1: '0', x2: '1', y2: '0' });
        gr.appendChild(mk('stop', { offset: '0', 'stop-color': cRedDark }));
        gr.appendChild(mk('stop', { offset: '1', 'stop-color': cRedLight }));
        var gb = mk('linearGradient', { id: uid + 'b', x1: '0', y1: '0', x2: '1', y2: '1' });
        gb.appendChild(mk('stop', { offset: '0', 'stop-color': cBlack }));
        gb.appendChild(mk('stop', { offset: '1', 'stop-color': cBlack2 }));
        defs.appendChild(gr);
        defs.appendChild(gb);
        svg.appendChild(defs);

        this.red = mk('path', { fill: 'url(#' + uid + 'r)' });
        this.black = mk('path', {
            fill: 'url(#' + uid + 'b)',
            stroke: cRedLight,
            'stroke-opacity': '0.55',
            'stroke-width': '1.5',
            'stroke-linejoin': 'round'
        });
        svg.appendChild(this.red);
        svg.appendChild(this.black);
        host.appendChild(svg);
        this.svg = svg;

        this.measure();
        if (global.ResizeObserver) {
            this.ro = new global.ResizeObserver(function () { self.measure(); self.draw(); });
            this.ro.observe(host);
        } else {
            global.addEventListener('resize', function () { self.measure(); self.draw(); });
        }
        document.addEventListener('visibilitychange', function () { self.last = performance.now(); });
    }

    Layer.prototype.measure = function () {
        var r = this.host.getBoundingClientRect();
        this.W = r.width;
        this.H = r.height;
        if (this.W && this.H) {
            this.svg.setAttribute('viewBox', '0 0 ' + this.W + ' ' + this.H);
        }
    };

    Layer.prototype.setVertical = function (v) {
        this.vertical = !!v;
        this.draw();
    };

    Layer.prototype.draw = function () {
        if (!this.W || !this.H) { return; }
        var S = this.S;
        var main = this.vertical ? this.H : this.W;
        var cross = this.vertical ? this.W : this.H;
        var step = (this.vertical ? 18 : 12) * this.slow;
        var t = RM ? 0 : this.t;
        this.red.setAttribute('d', band(S.rL, S.rR, t, 0, main, cross, this.vertical, step, S.boost));
        this.black.setAttribute('d', band(S.bL, S.bR, t, 0.7, main, cross, this.vertical, step, S.boost));
    };

    Layer.prototype.start = function () {
        if (RM || this.running) { return; }
        var self = this;
        this.running = true;
        this.last = performance.now();
        var loop = function (now) {
            if (!self.running) { return; }
            var dtMs = now - self.last;
            self.last = now;
            self.t += Math.min(0.05, dtMs / 1000);
            // Perangkat lemah: bila rata-rata frame > 24 ms, turunkan jumlah titik setengahnya.
            if (self.slow === 1 && self._frames < 90) {
                if (dtMs < 200) { self._acc += dtMs; self._frames++; }
                if (self._frames === 90 && (self._acc / 90) > 24) { self.slow = 2; }
            }
            self.draw();
            self.raf = global.requestAnimationFrame(loop);
        };
        this.raf = global.requestAnimationFrame(loop);
    };

    Layer.prototype.stop = function () {
        this.running = false;
        if (this.raf) { global.cancelAnimationFrame(this.raf); this.raf = 0; }
    };

    Layer.prototype.cancel = function () { this.runId++; };

    Layer.prototype.destroy = function () {
        this.runId++;
        this.stop();
        if (this.ro) { this.ro.disconnect(); }
        if (this.svg && this.svg.parentNode) { this.svg.parentNode.removeChild(this.svg); }
    };

    // Menggeser satu nilai di S; berhenti bila runId berubah (dibatalkan).
    Layer.prototype.tween = function (key, to, ms, id, ease, delay) {
        var self = this;
        ease = ease || easeInOut;
        delay = delay || 0;
        return new Promise(function (res) {
            setTimeout(function () {
                if (id !== self.runId) { return res(); }
                if (RM) { self.S[key] = to; self.draw(); return res(); }
                var from = self.S[key], t0 = performance.now();
                var step = function (now) {
                    if (id !== self.runId) { return res(); }
                    var k = Math.min(1, (now - t0) / ms);
                    self.S[key] = from + (to - from) * ease(k);
                    if (k < 1) { global.requestAnimationFrame(step); } else { res(); }
                };
                global.requestAnimationFrame(step);
            }, delay);
        });
    };

    // Banjir: cairan menutup seluruh layar.
    Layer.prototype.flood = function () {
        var id = ++this.runId, self = this;
        this.start();
        return Promise.all([
            this.tween('rR', 1.354, 1200, id, easeInOut, 0),
            this.tween('bR', 1.375, 1200, id, easeInOut, 160),
            this.tween('boost', 1, 500, id, easeOut, 0).then(function () {
                return self.tween('boost', 0, 700, id, easeInOut, 100);
            })
        ]);
    };

    // Sapuan: tepi kiri menyapu layar membuka dashboard.
    Layer.prototype.sweep = function () {
        var id = ++this.runId, self = this;
        this.start();
        return Promise.all([
            this.tween('bL', 1.146, 950, id, easeInOut, 0),
            this.tween('rL', 1.167, 950, id, easeInOut, 190),
            this.tween('boost', 1, 450, id, easeOut, 0).then(function () {
                return self.tween('boost', 0, 600, id, easeInOut, 50);
            })
        ]);
    };

    // Riak kecil saat login gagal.
    Layer.prototype.ripple = function () {
        var id = ++this.runId, self = this;
        this.start();
        return this.tween('boost', 0.6, 250, id, easeOut, 0).then(function () {
            return self.tween('boost', 0, 500, id, easeInOut, 0);
        });
    };

    // Pindah ke posisi diam baru (mis. saat ganti ukuran layar / keyboard muncul).
    Layer.prototype.moveRest = function (bR, rR, ms) {
        var id = ++this.runId;
        if (RM || !ms) { this.S.bR = bR; this.S.rR = rR; this.draw(); return Promise.resolve(); }
        return Promise.all([
            this.tween('bR', bR, ms, id, easeInOut, 0),
            this.tween('rR', rR, ms, id, easeInOut, 0)
        ]);
    };

    /* ------------------------------------------------------------------
     * REVEAL DI DASHBOARD
     * Dipicu penanda sessionStorage 'vd-reveal' yang diset halaman login
     * setelah autentikasi benar-benar berhasil. Overlay awal dipasang oleh
     * snippet inline di <head> layout supaya tidak ada kedipan putih.
     * ------------------------------------------------------------------ */
    function collectItems() {
        var main = document.querySelector('main');
        if (!main) { return []; }
        var items = [].slice.call(main.children);
        if (items.length === 1) { items = [].slice.call(items[0].children); }
        return items.filter(function (el) {
            var tag = (el.tagName || '').toLowerCase();
            return tag !== 'script' && tag !== 'style' && tag !== 'template';
        }).slice(0, 14);
    }

    function runReveal() {
        var overlay = document.getElementById('vd-overlay');
        if (!overlay) { return; }
        global.__vdRunning = true;

        var items = collectItems();
        items.forEach(function (el) { el.style.opacity = '0'; });
        var anims = [];
        var finished = false;
        var layer = new Layer(overlay);
        layer.setVertical(global.innerWidth < 768);
        layer.S.rR = 1.354; layer.S.bR = 1.375; layer.S.rL = -0.44; layer.S.bL = -0.44;
        layer.draw();
        overlay.style.background = 'transparent';
        layer.start();

        function finish() {
            if (finished) { return; }
            finished = true;
            layer.cancel();
            layer.destroy();
            if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
            anims.forEach(function (a) { try { a.cancel(); } catch (e) {} });
            items.forEach(function (el) { el.style.opacity = ''; });
            document.removeEventListener('keydown', finish, true);
            global.removeEventListener('pagehide', finish);
        }

        // Ketuk / tekan tombol apa pun = lompat ke akhir.
        overlay.style.pointerEvents = 'auto';
        overlay.addEventListener('pointerdown', finish, { once: true });
        document.addEventListener('keydown', finish, true);
        global.addEventListener('pagehide', finish);

        setTimeout(function () {
            if (finished) { return; }
            var sweep = layer.sweep();
            // Elemen dashboard muncul berurutan, mulai 150 ms setelah sapuan.
            items.forEach(function (el, i) {
                el.style.opacity = '';
                if (el.animate) {
                    anims.push(el.animate(
                        [{ opacity: 0, transform: 'translateY(14px)' }, { opacity: 1, transform: 'translateY(0)' }],
                        { duration: 550, delay: 150 + i * 70, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'backwards' }
                    ));
                }
            });
            sweep.then(function () { setTimeout(finish, 80); });
        }, 200);
    }

    function initReveal() {
        // Gerak dikurangi: tanpa cairan, halaman memudar masuk ~250 ms.
        if (global.__vdFade) {
            var de = document.documentElement;
            global.requestAnimationFrame(function () {
                de.style.transition = 'opacity 250ms ease';
                de.style.opacity = '1';
                setTimeout(function () { de.style.transition = ''; de.style.opacity = ''; }, 300);
            });
            return;
        }
        if (!global.__vdReveal) { return; }

        var started = false;
        var go = function () { if (started) { return; } started = true; runReveal(); };
        if (document.readyState === 'complete') { go(); }
        else { global.addEventListener('load', go); }
        // Bila dashboard lambat siap: paling lama 4 detik, lalu sapuan dipaksa berjalan.
        setTimeout(go, 4000);
    }

    global.VeloLiquid = { Layer: Layer, reduced: RM };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReveal);
    } else {
        initReveal();
    }
})(window);
