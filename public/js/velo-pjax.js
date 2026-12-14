/*!
 * Velo Dash — Smart Sidebar PJAX (Partial Swap)
 * Mengganti hanya area konten <main>, judul header, & script halaman saat berpindah menu sidebar,
 * sehingga Sidebar & Topbar tetap diam 100% (tanpa berkedip dan tanpa reload).
 */
(function (global) {
    'use strict';

    var mainEl = document.getElementById('vd-main-content');
    var sidebarNav = document.querySelector('aside nav');
    var headerTitleEl = document.getElementById('vd-header-title');
    var pageScriptsEl = document.getElementById('vd-page-scripts');
    if (!mainEl || !sidebarNav) { return; }

    var activeController = null;
    var prefetchCache = {}; // url -> { html, finalUrl, ts }
    var PREFETCH_TTL = 15000;
    var loadedExternalScripts = {};

    // Catat semua <script src> yang sudah dimuat di halaman awal agar tidak diunduh ulang
    [].slice.call(document.querySelectorAll('script[src]')).forEach(function (s) {
        loadedExternalScripts[s.src] = true;
    });

    // Bar progress tipis di atas area konten (tidak menyentuh sidebar)
    var progressBar = document.createElement('div');
    progressBar.id = 'vd-pjax-bar';
    progressBar.setAttribute('aria-hidden', 'true');
    progressBar.style.cssText = 'position:fixed;top:0;left:0;height:2.5px;width:0%;z-index:99999;background:linear-gradient(90deg,#E11D48,#F43F5E,#FB7185);box-shadow:0 0 8px rgba(244,63,94,.65);opacity:0;pointer-events:none;transition:width 260ms cubic-bezier(.22,1,.36,1),opacity 180ms ease';
    document.body.appendChild(progressBar);

    var barTimer = null;
    function startLoadingVisual() {
        if (barTimer) clearTimeout(barTimer);
        barTimer = setTimeout(function () {
            progressBar.style.opacity = '1';
            progressBar.style.width = '72%';
        }, 70);
        mainEl.style.transition = 'opacity 110ms ease';
        mainEl.style.opacity = '0.58';
    }

    function finishLoadingVisual() {
        if (barTimer) { clearTimeout(barTimer); barTimer = null; }
        progressBar.style.width = '100%';
        setTimeout(function () {
            progressBar.style.opacity = '0';
            setTimeout(function () { progressBar.style.width = '0%'; }, 180);
        }, 120);
        mainEl.style.opacity = '1';
    }

    function isSafePjaxUrl(href) {
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return false;
        try {
            var u = new URL(href, global.location.href);
            if (u.origin !== global.location.origin) return false;
            var p = u.pathname.toLowerCase();
            var q = u.search.toLowerCase();
            if (p.indexOf('/logout') !== -1 || p.indexOf('/login') !== -1) return false;
            if (p.indexOf('/switch-') !== -1 || p.indexOf('/api/') !== -1) return false;
            if (p.indexOf('export') !== -1 || p.indexOf('download') !== -1 || p.indexOf('print') !== -1 || p.indexOf('pdf') !== -1 || p.indexOf('excel') !== -1) return false;
            if (q.indexOf('export=') !== -1 || q.indexOf('download=') !== -1) return false;
            return true;
        } catch (e) {
            return false;
        }
    }

    function normalizeHref(href) {
        try {
            var u = new URL(href, global.location.href);
            return u.pathname.replace(/\/+$/, '') + u.search;
        } catch (e) {
            return href;
        }
    }

    function syncSidebarActiveClasses(doc) {
        var newNav = doc.querySelector('aside nav');
        if (!newNav) return;

        var newMap = {};
        [].slice.call(newNav.querySelectorAll('a[href]')).forEach(function (a) {
            newMap[normalizeHref(a.href)] = a;
        });

        [].slice.call(sidebarNav.querySelectorAll('a[href]')).forEach(function (curA) {
            var key = normalizeHref(curA.href);
            var matched = newMap[key];
            if (!matched) return;
            if (curA.className !== matched.className) {
                curA.className = matched.className;
            }
            // Sinkronkan juga titik indikator / ikon di dalam <a>
            var curSpans = curA.querySelectorAll('span');
            var newSpans = matched.querySelectorAll('span');
            if (curSpans.length === newSpans.length) {
                for (var i = 0; i < curSpans.length; i++) {
                    if (curSpans[i].className !== newSpans[i].className) {
                        curSpans[i].className = newSpans[i].className;
                    }
                }
            }
        });
    }

    function syncPageStyles(doc) {
        // Hapus style dinamis dari halaman PJAX sebelumnya
        [].slice.call(document.head.querySelectorAll('[data-vd-pjax-style="1"]')).forEach(function (el) {
            el.parentNode.removeChild(el);
        });

        // Tambahkan style/link khusus halaman baru (mis. Leaflet CSS di Tracking)
        var newStylesTpl = doc.getElementById('vd-page-styles');
        if (!newStylesTpl || !newStylesTpl.content) return;
        [].slice.call(newStylesTpl.content.children).forEach(function (node) {
            var tag = (node.tagName || '').toLowerCase();
            if (tag === 'link' && node.href) {
                if (document.head.querySelector('link[href="' + node.href + '"]')) return;
            }
            var clone = node.cloneNode(true);
            clone.setAttribute('data-vd-pjax-style', '1');
            document.head.appendChild(clone);
        });
    }

    function loadExternalScript(src) {
        if (loadedExternalScripts[src]) return Promise.resolve();
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = src;
            s.async = false;
            s.onload = function () { loadedExternalScripts[src] = true; resolve(); };
            s.onerror = function () { reject(new Error('Failed to load ' + src)); };
            document.head.appendChild(s);
        });
    }

    async function executeScripts(scriptNodes) {
        var domReadyCallbacks = [];
        var origAdd = document.addEventListener.bind(document);

        // Tangkap listener DOMContentLoaded dari script halaman baru agar tetap berjalan
        document.addEventListener = function (type, listener, options) {
            if (type === 'DOMContentLoaded' && typeof listener === 'function') {
                domReadyCallbacks.push(listener);
                return;
            }
            return origAdd(type, listener, options);
        };

        try {
            for (var i = 0; i < scriptNodes.length; i++) {
                var oldS = scriptNodes[i];
                if (oldS.type && oldS.type !== 'text/javascript' && oldS.type !== 'application/javascript') {
                    continue;
                }
                if (oldS.src) {
                    await loadExternalScript(oldS.src);
                } else {
                    var code = (oldS.textContent || '').trim();
                    if (!code) continue;
                    // Jalankan di global scope agar fungsi Alpine (function xxxApp()) tetap terdaftar di window
                    (0, eval)(code);
                }
            }
        } finally {
            document.addEventListener = origAdd;
        }

        return domReadyCallbacks;
    }

    async function fetchPageHtml(url, signal) {
        var cached = prefetchCache[url];
        if (cached && (Date.now() - cached.ts) < PREFETCH_TTL) {
            delete prefetchCache[url];
            return cached;
        }

        var res = await fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-Velo-Pjax': '1',
                'Accept': 'text/html, application/xhtml+xml'
            },
            credentials: 'same-origin',
            signal: signal
        });

        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }

        var ct = (res.headers.get('content-type') || '').toLowerCase();
        if (ct.indexOf('text/html') === -1) {
            throw new Error('Non-HTML response');
        }

        var html = await res.text();
        return { html: html, finalUrl: res.url || url };
    }

    async function navigateTo(url, pushHistory) {
        if (activeController) {
            try { activeController.abort(); } catch (e) {}
        }
        activeController = new AbortController();
        var signal = activeController.signal;

        startLoadingVisual();

        try {
            var payload = await fetchPageHtml(url, signal);
            if (signal.aborted) return;

            // Jika server mengarahkan ke halaman login (sesi habis), lakukan redirect penuh
            if (payload.finalUrl && payload.finalUrl.indexOf('/login') !== -1) {
                global.location.assign(payload.finalUrl);
                return;
            }

            var parser = new DOMParser();
            var doc = parser.parseFromString(payload.html, 'text/html');
            var newMain = doc.getElementById('vd-main-content');
            if (!newMain) {
                global.location.assign(url);
                return;
            }

            // 1. Bersihkan Alpine tree lama di <main> agar tidak bocor memori
            if (global.Alpine && typeof global.Alpine.destroyTree === 'function') {
                try { global.Alpine.destroyTree(mainEl); } catch (e) {}
            }

            // 2. Sinkronkan title, header, styles, dan highlight aktif di sidebar (sidebar tetap diam!)
            if (doc.title) document.title = doc.title;
            var newHeaderTitle = doc.getElementById('vd-header-title');
            if (headerTitleEl && newHeaderTitle) {
                headerTitleEl.innerHTML = newHeaderTitle.innerHTML;
            }
            syncPageStyles(doc);
            syncSidebarActiveClasses(doc);

            // 3. Kumpulkan script halaman baru dari #vd-page-scripts dan dari dalam <main>
            var scriptsToRun = [];
            var newPageScripts = doc.getElementById('vd-page-scripts');
            if (newPageScripts) {
                [].slice.call(newPageScripts.querySelectorAll('script')).forEach(function (s) {
                    scriptsToRun.push(s);
                });
            }
            [].slice.call(newMain.querySelectorAll('script')).forEach(function (s) {
                scriptsToRun.push(s);
                s.parentNode.removeChild(s);
            });

            // 4. Ganti isi <main> & reset scroll konten ke atas
            mainEl.innerHTML = newMain.innerHTML;
            mainEl.scrollTop = 0;

            // 5. Update URL sebelum script halaman jalan (supaya window.location sesuai)
            var targetUrl = payload.finalUrl || url;
            if (pushHistory) {
                global.history.pushState({ vdPjax: true, url: targetUrl }, '', targetUrl);
            }

            // 6. Jalankan script halaman baru DULU (agar fungsi x-data Alpine terdefinisi)
            var domReadyCbs = await executeScripts(scriptsToRun);

            // 7. Inisialisasi ulang Alpine.js pada <main>, jalankan callback DOMContentLoaded, & render Lucide icons
            if (global.Alpine && typeof global.Alpine.initTree === 'function') {
                global.Alpine.initTree(mainEl);
            }
            for (var c = 0; c < domReadyCbs.length; c++) {
                try { domReadyCbs[c](); } catch (err) { console.error('[VeloPJAX] init error:', err); }
            }
            if (global.lucide && typeof global.lucide.createIcons === 'function') {
                global.lucide.createIcons();
            }

            // Tutup drawer sidebar otomatis bila di layar mobile
            if (global.innerWidth < 1024 && global.Alpine) {
                try {
                    var bodyData = global.Alpine.$data(document.body);
                    if (bodyData && bodyData.sidebarOpen) bodyData.sidebarOpen = false;
                } catch (e) {}
            }

            finishLoadingVisual();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            // Pengaman: jika terjadi error apa pun, otomatis fallback ke navigasi normal
            global.location.assign(url);
        }
    }

    // Intercept klik hanya pada link di dalam Sidebar (<aside nav>)
    sidebarNav.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-pjax')) return;
        if (!isSafePjaxUrl(a.href)) return;

        e.preventDefault();
        if (normalizeHref(a.href) === normalizeHref(global.location.href)) return;
        navigateTo(a.href, true);
    });

    // Hover prefetch di memori (15 detik) agar klik sidebar terasa instan
    sidebarNav.addEventListener('pointerenter', function (e) {
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || !a.href || !isSafePjaxUrl(a.href)) return;
        if (normalizeHref(a.href) === normalizeHref(global.location.href)) return;
        var cached = prefetchCache[a.href];
        if (cached && (Date.now() - cached.ts) < PREFETCH_TTL) return;

        fetch(a.href, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Velo-Pjax': '1', 'Accept': 'text/html' },
            credentials: 'same-origin'
        }).then(function (res) {
            if (!res.ok) return null;
            var ct = (res.headers.get('content-type') || '').toLowerCase();
            if (ct.indexOf('text/html') === -1) return null;
            return res.text().then(function (html) {
                prefetchCache[a.href] = { html: html, finalUrl: res.url || a.href, ts: Date.now() };
            });
        }).catch(function () {});
    }, true);

    // Dukung tombol Back / Forward browser
    global.history.replaceState({ vdPjax: true, url: global.location.href }, '', global.location.href);
    global.addEventListener('popstate', function (e) {
        if (e.state && e.state.vdPjax) {
            navigateTo(global.location.href, false);
        } else {
            global.location.reload();
        }
    });
})(window);
