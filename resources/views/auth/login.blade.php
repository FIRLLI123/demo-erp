<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $hostNow = strtolower((string) request()->getHost());
        $isStagingWeb = $hostNow === '103.163.139.69'
            || (app()->environment('staging') && !str_contains($hostNow, 'wahanaputrayudha'));
    @endphp
    <title>{{ $isStagingWeb ? '[STAGING] ' : '' }}Login Masuk &bull; Velo Dash</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_wahana.png') }}">

    <!-- Split Door Reveal pasca Logout ATAU Opsi 3 Center Intro saat awal buka Login -->
    <script>
        (function () {
            try {
                var rm = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
                var m = sessionStorage.getItem('vd-logout-reveal');
                if (m) {
                    sessionStorage.removeItem('vd-logout-reveal');
                    if (Date.now() - (parseInt(m, 10) || 0) <= 15000) {
                        document.documentElement.classList.add('vd-from-logout');
                        if (rm) {
                            window.__vdLoginFade = 1;
                            document.documentElement.style.opacity = '0';
                            return;
                        }
                        window.__vdLogoutReveal = 1;
                        var o = document.createElement('div');
                        o.id = 'vd-login-reveal-overlay';
                        o.setAttribute('aria-hidden', 'true');
                        o.style.cssText = 'position:fixed;inset:0;z-index:2147483000;overflow:hidden;pointer-events:auto';
                        o.innerHTML =
                            '<div data-vd-door="left" style="position:absolute;top:0;bottom:0;left:0;width:50.5%;background:linear-gradient(145deg,#9E193E 0%,#7A102D 58%,#4E0A1D 100%);box-shadow:8px 0 32px rgba(0,0,0,.32);will-change:transform"></div>' +
                            '<div data-vd-door="right" style="position:absolute;top:0;bottom:0;right:0;width:50.5%;background:linear-gradient(215deg,#9E193E 0%,#7A102D 58%,#4E0A1D 100%);box-shadow:-8px 0 32px rgba(0,0,0,.32);will-change:transform"></div>' +
                            '<div data-vd-door="seam" style="position:absolute;top:0;bottom:0;left:50%;width:2px;margin-left:-1px;background:linear-gradient(180deg,transparent,rgba(244,114,146,.65),transparent)"></div>' +
                            '<div data-vd-door="crest" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);display:flex;flex-direction:column;align-items:center;gap:12px;color:#fff;font-family:\'Plus Jakarta Sans\',system-ui,sans-serif">' +
                                '<div style="width:68px;height:68px;border-radius:18px;background:#fff;padding:9px;box-shadow:0 18px 38px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center">' +
                                    '<img src="{{ asset('images/logo_wahana.png') }}" alt="" style="width:100%;height:100%;object-fit:contain;display:block">' +
                                '</div>' +
                                '<div style="font-size:18px;font-weight:800;letter-spacing:.2px">Velo <span style="color:#F47292">Dash</span></div>' +
                            '</div>';
                        document.documentElement.appendChild(o);
                        setTimeout(function () {
                            var el = document.getElementById('vd-login-reveal-overlay');
                            if (el && !window.__vdLoginRevealRunning && el.parentNode) { el.parentNode.removeChild(el); }
                        }, 5000);
                        return;
                    }
                }

                // Kunjungan normal awal buka Login: Opsi 3 Center Logo Intro -> Diagonal Dock
                if (!rm) {
                    window.__vdCenterIntro = 1;
                    document.documentElement.classList.add('vd-intro-pending');
                    var intro = document.createElement('div');
                    intro.id = 'vd-intro-overlay';
                    intro.setAttribute('aria-hidden', 'true');
                    intro.style.cssText = 'position:fixed;inset:0;z-index:2147483000;background:linear-gradient(145deg,#9E193E 0%,#7A102D 55%,#4E0A1D 100%);clip-path:polygon(0 0,100% 0,100% 100%,0 100%);display:flex;align-items:center;justify-content:center;pointer-events:auto;will-change:clip-path,opacity';
                    intro.innerHTML =
                        '<div data-vd-intro="crest" style="display:flex;flex-direction:column;align-items:center;gap:11px;color:#fff;font-family:\'Plus Jakarta Sans\',system-ui,sans-serif;transition:opacity 200ms ease,transform 220ms ease">' +
                            '<div style="width:72px;height:72px;border-radius:19px;background:#fff;padding:10px;box-shadow:0 20px 44px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center">' +
                                '<img src="{{ asset('images/logo_wahana.png') }}" alt="" style="width:100%;height:100%;object-fit:contain;display:block">' +
                            '</div>' +
                            '<div style="font-size:21px;font-weight:800;letter-spacing:.2px">Velo <span style="color:#F47292">Dash</span></div>' +
                            '<div style="font-size:11px;font-weight:700;letter-spacing:.9px;opacity:.86">PT. WAHANA PUTRA YUDHA</div>' +
                        '</div>';
                    document.documentElement.appendChild(intro);
                    setTimeout(function () {
                        var el = document.getElementById('vd-intro-overlay');
                        if (el && !window.__vdIntroRunning && el.parentNode) {
                            el.parentNode.removeChild(el);
                            document.documentElement.classList.remove('vd-intro-pending');
                        }
                    }, 4000);
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --vd-maroon-1: #9E193E;
            --vd-maroon-2: #7A102D;
            --vd-maroon-3: #4E0A1D;
            --vd-maroon-soft: #F47292;
            --vd-green: #16A34A;
            --vd-ink: #0F172A;
            --vd-muted: #64748B;
            --vd-border: #DCE3EE;
            --vd-surface: #F4F6FA;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; min-height: 100%; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--vd-ink);
            background: var(--vd-surface);
            -webkit-font-smoothing: antialiased;
        }

        /* ============ STAGE ============ */
        .vd-stage {
            position: relative;
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            overflow: hidden;
            background:
                radial-gradient(circle at 92% 16%, rgba(158, 25, 62, 0.055), transparent 36%),
                radial-gradient(circle at 62% 88%, rgba(148, 163, 184, 0.14), transparent 44%),
                linear-gradient(135deg, #FFFFFF 0%, #F2F4F9 100%);
        }

        /* ============ LEFT MAROON DIAGONAL PANEL ============ */
        .vd-left {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 53%;
            clip-path: polygon(0 0, 100% 0, 82% 100%, 0 100%);
            background:
                radial-gradient(circle at 80% 10%, rgba(235, 80, 118, 0.36), transparent 46%),
                linear-gradient(145deg, var(--vd-maroon-1) 0%, var(--vd-maroon-2) 52%, var(--vd-maroon-3) 100%);
            color: #fff;
            padding: 52px 76px 40px 56px;
            overflow: hidden;
            z-index: 2;
            display: flex;
            flex-direction: column;
        }

        .vd-left-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            z-index: 2;
        }
        .vd-logo-box {
            width: 58px;
            height: 58px;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 12px 26px rgba(0, 0, 0, 0.24);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 7px;
            flex-shrink: 0;
        }
        .vd-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .vd-left-title {
            font-size: 34px;
            font-weight: 800;
            letter-spacing: -0.6px;
            line-height: 1;
            color: #fff;
        }
        .vd-left-title span {
            color: var(--vd-maroon-soft);
        }
        .vd-left-sub {
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.8px;
            color: rgba(255, 255, 255, 0.86);
            margin-top: 6px;
        }

        .vd-left-divider {
            width: 72px;
            height: 2px;
            margin: 22px 0 24px;
            position: relative;
            z-index: 2;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.92), rgba(255, 255, 255, 0.08));
        }

        .vd-left-headline {
            margin: 0;
            font-size: clamp(22px, 2.2vw, 30px);
            line-height: 1.28;
            font-weight: 800;
            max-width: 410px;
            position: relative;
            z-index: 2;
            letter-spacing: -0.3px;
        }

        .vd-mod-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 26px;
            position: relative;
            z-index: 2;
            max-width: 390px;
        }
        .vd-mod-card {
            width: 84px;
            padding: 13px 6px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.11);
            border: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            text-align: center;
            transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), background 200ms ease, border-color 200ms ease, box-shadow 220ms ease;
            cursor: default;
        }
        .vd-mod-card:hover {
            background: rgba(255, 255, 255, 0.20);
            border-color: rgba(255, 255, 255, 0.48);
            transform: translateY(-3px);
            box-shadow: 0 10px 22px rgba(0, 0, 0, 0.22);
        }
        .vd-mod-card svg {
            width: 22px;
            height: 22px;
            stroke: #fff;
            fill: none;
            stroke-width: 1.85;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .vd-mod-card span {
            display: block;
            margin-top: 6px;
            font-size: 11px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.94);
        }

        .vd-tap-wrap {
            margin-top: auto;
            padding-top: 28px;
            padding-bottom: 14px;
            position: relative;
            z-index: 2;
        }
        .vd-tap-wrap img {
            display: block;
            height: clamp(86px, 12vh, 114px);
            width: auto;
            max-width: 82%;
            object-fit: contain;
            filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.24));
        }

        .vd-bottom-wave {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            height: 160px;
            pointer-events: none;
            z-index: 1;
        }

        /* ============ RIGHT FLOATING CARD PANEL ============ */
        .vd-right {
            position: relative;
            z-index: 3;
            margin-left: 48%;
            width: 52%;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 28px;
        }

        .vd-card {
            width: 100%;
            max-width: 428px;
            background: #fff;
            border-radius: 24px;
            padding: 36px 36px 28px;
            box-shadow:
                0 24px 54px rgba(15, 23, 42, 0.085),
                0 0 0 1px rgba(226, 232, 240, 0.85);
            text-align: center;
        }

        .vd-card-logo {
            width: 58px;
            height: 58px;
            margin: 0 auto 10px;
            border-radius: 15px;
            border: 1.5px solid #F1D5DC;
            background: #FFF9FA;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 7px;
        }
        .vd-card-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .vd-card-co {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.45px;
            color: var(--vd-ink);
        }
        .vd-card-co .g {
            color: var(--vd-green);
        }
        .vd-card-title {
            margin: 12px 0 6px;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.35px;
            color: var(--vd-ink);
            line-height: 1.2;
        }
        .vd-card-title span {
            color: var(--vd-maroon-1);
        }
        .vd-card-sub {
            margin: 0 0 24px;
            font-size: 13px;
            color: var(--vd-muted);
            line-height: 1.5;
        }

        .vd-notice {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 16px;
            padding: 10px 13px;
            border-radius: 12px;
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            font-size: 12.5px;
            font-weight: 600;
            color: #166534;
            text-align: left;
        }

        .vd-field {
            text-align: left;
            margin-bottom: 14px;
        }
        .vd-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            transition: color 180ms ease;
        }
        .vd-field:hover label,
        .vd-field:focus-within label {
            color: var(--vd-maroon-1);
        }
        .vd-input-wrap {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
        }
        .vd-input-wrap::before {
            content: "";
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 3.5px;
            border-radius: 0 4px 4px 0;
            background: linear-gradient(180deg, var(--vd-maroon-1), var(--vd-maroon-soft));
            transform: scaleY(0);
            transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 3;
            pointer-events: none;
        }
        .vd-input-wrap:hover::before,
        .vd-input-wrap:focus-within::before {
            transform: scaleY(1);
        }
        .vd-input-wrap .vd-ic {
            position: absolute;
            left: 14px;
            top: 50%;
            width: 17px;
            height: 17px;
            margin-top: -8.5px;
            color: var(--vd-maroon-1);
            opacity: 0.72;
            pointer-events: none;
            z-index: 2;
            transition: opacity .2s ease, transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .vd-input-wrap:hover .vd-ic,
        .vd-input-wrap:focus-within .vd-ic {
            opacity: 1;
            transform: translateX(2px);
        }
        .vd-input {
            width: 100%;
            height: 48px;
            padding: 0 14px 0 42px;
            background: #fff;
            border: 1.5px solid var(--vd-border);
            border-radius: 12px;
            font: inherit;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--vd-ink);
            outline: none;
            transition: border-color .22s ease, box-shadow .22s ease, background-color .22s ease;
        }
        .vd-input-wrap:hover .vd-input:not(:disabled) {
            border-color: rgba(158, 25, 62, 0.50);
            background-color: #FFF9FA;
            box-shadow: 0 4px 14px rgba(158, 25, 62, 0.08);
        }
        .vd-input.has-eye {
            padding-right: 46px;
        }
        .vd-input::placeholder {
            color: #94A3B8;
            opacity: 1;
        }
        .vd-input:focus {
            border-color: var(--vd-maroon-1);
            box-shadow: 0 0 0 4px rgba(158, 25, 62, 0.11);
        }
        .vd-input[aria-invalid="true"] {
            border-color: #DC2626;
        }
        .vd-input:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .vd-eye {
            position: absolute;
            right: 5px;
            top: 50%;
            width: 38px;
            height: 38px;
            margin-top: -19px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: 0;
            border-radius: 10px;
            color: var(--vd-muted);
            cursor: pointer;
        }
        .vd-eye:hover { color: var(--vd-ink); }
        .vd-eye:focus-visible,
        .vd-check input:focus-visible,
        .vd-btn:focus-visible {
            outline: 3px solid var(--vd-maroon-1);
            outline-offset: 2px;
        }
        .vd-eye svg { width: 18px; height: 18px; }

        .vd-row {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin: 4px 0 6px;
        }
        .vd-check {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            user-select: none;
        }
        .vd-check input {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            margin: 0;
            border: 1.5px solid #CBD5E1;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
            display: inline-grid;
            place-content: center;
            transition: background .15s ease, border-color .15s ease;
        }
        .vd-check input::after {
            content: "";
            width: 9px;
            height: 5px;
            border-left: 2px solid #fff;
            border-bottom: 2px solid #fff;
            transform: rotate(-45deg) scale(0);
            margin-top: -2px;
            transition: transform .12s ease;
        }
        .vd-check input:checked {
            background: var(--vd-maroon-1);
            border-color: var(--vd-maroon-1);
        }
        .vd-check input:checked::after {
            transform: rotate(-45deg) scale(1);
        }

        .vd-error {
            min-height: 18px;
            margin: 4px 0 12px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.4;
            color: #DC2626;
            text-align: left;
        }
        .vd-error.show { animation: vdFadeIn .15s ease both; }
        @keyframes vdFadeIn { from { opacity: 0; } to { opacity: 1; } }

        .vd-btn {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 50px;
            border: 0;
            border-radius: 13px;
            background: linear-gradient(135deg, var(--vd-maroon-1) 0%, var(--vd-maroon-3) 100%);
            color: #fff;
            font: inherit;
            font-size: 14.5px;
            font-weight: 700;
            box-shadow: 0 12px 24px rgba(158, 25, 62, 0.30);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform .16s ease, filter .18s ease, box-shadow .22s ease;
        }
        .vd-btn::after {
            content: "";
            position: absolute;
            top: -20%;
            left: -60%;
            width: 45%;
            height: 140%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.26), transparent);
            transform: skewX(-24deg);
            transition: left 550ms cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        .vd-btn:hover:not(:disabled) {
            transform: translateY(-1.5px);
            filter: brightness(1.06);
            box-shadow: 0 14px 28px rgba(158, 25, 62, 0.40);
        }
        .vd-btn:hover:not(:disabled)::after {
            left: 130%;
        }
        .vd-btn:active:not(:disabled) { transform: scale(.985); }
        .vd-btn:disabled { cursor: not-allowed; opacity: .9; }

        /* ============ MODAL KONFIRMASI PERANGKAT AKTIF ============ */
        .vd-force-backdrop {
            position: fixed;
            inset: 0;
            z-index: 950;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.62);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }
        .vd-force-backdrop.open {
            display: flex;
            animation: vdFadeIn .18s ease both;
        }
        .vd-force-modal {
            width: 100%;
            max-width: 410px;
            background: #fff;
            border-radius: 20px;
            padding: 26px 26px 22px;
            box-shadow: 0 28px 60px rgba(15, 23, 42, 0.34), 0 0 0 1px rgba(158, 25, 62, 0.14);
            text-align: left;
            animation: vdForcePop .22s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes vdForcePop {
            from { opacity: 0; transform: translateY(10px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .vd-force-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        .vd-force-icon {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            background: #FFF1F4;
            color: var(--vd-maroon-1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1px solid #FECDD6;
        }
        .vd-force-title {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: #0F172A;
            line-height: 1.25;
        }
        .vd-force-body {
            margin: 0 0 20px;
            font-size: 13.5px;
            line-height: 1.55;
            color: #475569;
        }
        .vd-force-body strong {
            color: #0F172A;
            font-weight: 700;
        }
        .vd-force-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }
        .vd-force-cancel {
            height: 42px;
            padding: 0 16px;
            border-radius: 11px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFC;
            color: #475569;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }
        .vd-force-cancel:hover {
            background: #F1F5F9;
            border-color: #CBD5E1;
            color: #0F172A;
        }
        .vd-force-confirm {
            height: 42px;
            padding: 0 18px;
            border-radius: 11px;
            border: 0;
            background: linear-gradient(135deg, var(--vd-maroon-1) 0%, var(--vd-maroon-3) 100%);
            color: #fff;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 8px 18px rgba(158, 25, 62, 0.28);
            cursor: pointer;
            transition: filter .15s ease, transform .12s ease;
        }
        .vd-force-confirm:hover { filter: brightness(1.08); }
        .vd-force-confirm:active { transform: scale(0.98); }

        /* ============ OPSI B: PRECISION RING CURSOR ============ */
        .vd-cursor-ring {
            position: fixed;
            top: 0;
            left: 0;
            width: 28px;
            height: 28px;
            margin-left: -14px;
            margin-top: -14px;
            border-radius: 50%;
            border: 1.5px solid rgba(158, 25, 62, 0.55);
            background: rgba(158, 25, 62, 0.06);
            pointer-events: none;
            z-index: 9990;
            opacity: 0;
            transition:
                width 220ms cubic-bezier(0.22, 1, 0.36, 1),
                height 220ms cubic-bezier(0.22, 1, 0.36, 1),
                margin 220ms cubic-bezier(0.22, 1, 0.36, 1),
                border-color 200ms ease,
                background-color 200ms ease,
                opacity 200ms ease;
            will-change: transform;
        }
        .vd-cursor-ring.visible { opacity: 1; }
        .vd-cursor-ring.on-dark {
            border-color: rgba(255, 255, 255, 0.65);
            background: rgba(255, 255, 255, 0.08);
        }
        .vd-cursor-ring.on-mod {
            width: 38px;
            height: 38px;
            margin-left: -19px;
            margin-top: -19px;
            border-color: rgba(255, 255, 255, 0.85);
            background: rgba(255, 255, 255, 0.14);
        }
        .vd-cursor-ring.on-field {
            width: 40px;
            height: 40px;
            margin-left: -20px;
            margin-top: -20px;
            border-color: rgba(158, 25, 62, 0.78);
            background: rgba(158, 25, 62, 0.09);
        }
        .vd-cursor-ring.on-btn {
            width: 46px;
            height: 46px;
            margin-left: -23px;
            margin-top: -23px;
            border-color: rgba(244, 114, 146, 0.92);
            background: rgba(255, 255, 255, 0.14);
        }
        @media (hover: none), (pointer: coarse) {
            .vd-cursor-ring { display: none !important; }
        }

        .vd-dots { display: none; align-items: center; gap: 6px; }
        .vd-dots i {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #fff;
            animation: vdDot .9s ease-in-out infinite;
        }
        .vd-dots i:nth-child(2) { animation-delay: .15s; }
        .vd-dots i:nth-child(3) { animation-delay: .3s; }
        @keyframes vdDot {
            0%, 100% { transform: scale(.55); opacity: .7; }
            50% { transform: scale(1); opacity: 1; }
        }
        .vd-btn.loading .vd-btn-label { display: none; }
        .vd-btn.loading .vd-dots { display: inline-flex; }

        .vd-foot {
            margin: 20px 0 0;
            text-align: center;
            font-size: 11px;
            color: #94A3B8;
        }

        .vd-card.vd-shake { animation: vdShakeX .48s ease both; }
        @keyframes vdShakeX {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            45% { transform: translateX(6px); }
            70% { transform: translateX(-4px); }
            88% { transform: translateX(3px); }
        }

        /* ============ OPSI C: SPLIT DOOR OVERLAY ============ */
        .vd-door-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            pointer-events: none;
            overflow: hidden;
        }
        .vd-door-overlay.active {
            pointer-events: auto;
        }
        .vd-door-half {
            position: absolute;
            top: 0;
            bottom: 0;
            width: 50.5%;
            will-change: transform;
            transition: transform 420ms cubic-bezier(0.76, 0, 0.24, 1);
        }
        .vd-door-left {
            left: 0;
            background: linear-gradient(145deg, #9E193E 0%, #7A102D 58%, #4E0A1D 100%);
            transform: translateX(-102%);
            box-shadow: 8px 0 32px rgba(0, 0, 0, 0.32);
        }
        .vd-door-right {
            right: 0;
            background: linear-gradient(215deg, #9E193E 0%, #7A102D 58%, #4E0A1D 100%);
            transform: translateX(102%);
            box-shadow: -8px 0 32px rgba(0, 0, 0, 0.32);
        }
        .vd-door-overlay.closed .vd-door-left,
        .vd-door-overlay.closed .vd-door-right {
            transform: translateX(0);
        }
        .vd-door-seam {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 50%;
            width: 2px;
            margin-left: -1px;
            background: linear-gradient(180deg, transparent, rgba(244, 114, 146, 0.65), transparent);
            opacity: 0;
            transition: opacity 220ms ease;
        }
        .vd-door-overlay.closed .vd-door-seam {
            opacity: 1;
        }
        .vd-door-crest {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.88);
            opacity: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            color: #fff;
            transition: opacity 240ms ease 140ms, transform 300ms cubic-bezier(0.22, 1, 0.36, 1) 140ms;
        }
        .vd-door-overlay.closed .vd-door-crest {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
        }
        .vd-door-crest-logo {
            width: 68px;
            height: 68px;
            border-radius: 18px;
            background: #fff;
            padding: 9px;
            box-shadow: 0 18px 38px rgba(0, 0, 0, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .vd-door-crest-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .vd-door-crest-title {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.2px;
        }
        .vd-door-crest-title span { color: var(--vd-maroon-soft); }

        /* ============ TABLET & MOBILE ============ */
        @media (max-width: 1023px) {
            .vd-left {
                position: relative;
                width: 100%;
                height: auto;
                clip-path: polygon(0 0, 100% 0, 100% 88%, 0 100%);
                padding: 28px 24px 44px;
            }
            .vd-left-title { font-size: 26px; }
            .vd-left-divider { margin: 14px 0 14px; }
            .vd-left-headline { font-size: 18px; max-width: 100%; }
            .vd-mod-grid { display: none; }
            .vd-tap-wrap { display: none; }
            .vd-bottom-wave { height: 90px; opacity: 0.65; }
            .vd-right {
                margin-left: 0;
                width: 100%;
                min-height: auto;
                padding: 12px 20px 36px;
                margin-top: -18px;
            }
            .vd-card { padding: 28px 24px 24px; }
        }

        @media (max-width: 480px) {
            .vd-left-headline { display: none; }
            .vd-left-divider { display: none; }
            .vd-left { padding: 22px 20px 34px; }
            .vd-card-title { font-size: 21px; }
        }

        /* ============ OPSI 3: CENTER LOGO INTRO -> DIAGONAL DOCK ============ */
        html.vd-intro-pending .vd-card {
            opacity: 0;
            filter: blur(10px);
            transform: translateY(20px) scale(0.95);
        }
        @keyframes vdCardBlurIn {
            0%   { opacity: 0; filter: blur(10px); transform: translateY(20px) scale(0.95); }
            100% { opacity: 1; filter: blur(0);    transform: translateY(0) scale(1); }
        }
        html.vd-intro-reveal .vd-card {
            animation: vdCardBlurIn 560ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        /* ============ REDUCED MOTION ============ */
        @media (prefers-reduced-motion: reduce) {
            .vd-card.vd-shake, .vd-dots i, .vd-card { animation: none !important; }
            .vd-door-half, .vd-door-crest, .vd-door-seam { transition: none !important; }
        }
    </style>
</head>
<body>
<main class="vd-stage" id="vdStage">

    <!-- Panel Kiri Maroon Diagonal -->
    <aside class="vd-left" aria-hidden="true">
        <div class="vd-left-brand">
            <div class="vd-logo-box">
                <img src="{{ asset('images/logo_wahana.png') }}" alt="">
            </div>
            <div>
                <div class="vd-left-title">Velo <span>Dash</span></div>
                <div class="vd-left-sub">PT. WAHANA PUTRA YUDHA</div>
            </div>
        </div>

        <div class="vd-left-divider"></div>
        <h2 class="vd-left-headline">Integrated Sales &amp; Distribution Management System</h2>

        <div class="vd-mod-grid">
            <div class="vd-mod-card">
                <svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                <span>Penjualan</span>
            </div>
            <div class="vd-mod-card">
                <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                <span>Persediaan</span>
            </div>
            <div class="vd-mod-card">
                <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <span>Distribusi</span>
            </div>
            <div class="vd-mod-card">
                <svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                <span>Laporan</span>
            </div>
        </div>

        <!-- Logo Telkomsel Authorized Partner (TAP) Putih Transparan -->
        <div class="vd-tap-wrap">
            <img src="{{ asset('images/logo_tap_white.png') }}?v={{ @filemtime(public_path('images/logo_tap_white.png')) }}" alt="Telkomsel Authorized Partner">
        </div>

        <!-- Gelombang Lembut Kiri Bawah -->
        <svg class="vd-bottom-wave" viewBox="0 0 580 160" preserveAspectRatio="none">
            <path d="M0,100 Q160,145 340,90 T580,58 L580,160 L0,160 Z" fill="rgba(255, 255, 255, 0.11)"/>
            <path d="M0,126 Q180,156 360,112 T580,86 L580,160 L0,160 Z" fill="rgba(244, 114, 146, 0.14)"/>
        </svg>
    </aside>

    <!-- Panel Kanan: Floating Login Card -->
    <section class="vd-right">
        <div class="vd-card" id="vdFormCol">
            <div class="vd-card-logo">
                <img src="{{ asset('images/logo_wahana.png') }}" alt="Velo Dash">
            </div>
            <div class="vd-card-co"><span class="g">PT. WAHANA</span> PUTRA YUDHA</div>
            <h1 class="vd-card-title">Selamat Datang di <span>VeloDash</span></h1>
            <p class="vd-card-sub">Silakan masuk untuk mengakses sistem<br>Sales &amp; Distribution.</p>

            @if($isStagingWeb)
                <div style="margin: 0 0 16px 0; padding: 12px 14px; border-radius: 14px; background: #FFFBEB; border: 2px solid #F59E0B; color: #78350F; text-align: left; font-size: 12px; line-height: 1.45;">
                    <div style="font-weight: 800; font-size: 12.5px; color: #B45309; display: flex; align-items: center; gap: 6px; margin-bottom: 4px;">
                        <span>&#9888;&#65039;</span>
                        <span>SERVER STAGING / UJI COBA (BUKAN PRODUCTION)</span>
                    </div>
                    <div style="margin-bottom: 8px;">
                        Ini adalah server simulasi/testing (<strong>{{ request()->getHost() }}</strong>). Untuk input transaksi operasional resmi, silakan gunakan web <strong>Production</strong>:
                    </div>
                    <a href="https://velo.wahanaputrayudha.my.id/login"
                       style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 9px; background: #B45309; color: #FFFFFF; font-weight: 800; font-size: 11.5px; text-decoration: none;">
                        <span>Buka Velo Dash Production &rarr;</span>
                    </a>
                </div>
            @endif

            @if(session('success'))
                <div class="vd-notice" role="status">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <form id="vdForm" method="POST" action="{{ route('login.post') }}" novalidate>
                @csrf

                <div class="vd-field">
                    <label for="vdEmail">Email Pengguna</label>
                    <div class="vd-input-wrap">
                        <svg class="vd-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input class="vd-input" id="vdEmail" type="email" name="email"
                               value="{{ old('email', '') }}"
                               placeholder="nama@wahanaputrayudha.co.id"
                               autocomplete="username" autofocus required
                               aria-describedby="vdError"
                               @if(isset($errors) && $errors->any()) aria-invalid="true" @endif>
                    </div>
                </div>

                <div class="vd-field">
                    <label for="vdPass">Kata Sandi</label>
                    <div class="vd-input-wrap">
                        <svg class="vd-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <input class="vd-input has-eye" id="vdPass" type="password" name="password"
                               placeholder="Masukkan kata sandi"
                               autocomplete="current-password" required
                               aria-describedby="vdError">
                        <button type="button" class="vd-eye" id="vdEye" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <svg id="vdEyeOn" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg id="vdEyeOff" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none"><path d="M9.9 5.2A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.9M6.6 6.6A16.9 16.9 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 4.4-1"/><path d="m2 2 20 20"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                        </button>
                    </div>
                </div>

                <div class="vd-row">
                    <label class="vd-check">
                        <input type="checkbox" id="vdRemember" name="remember" value="1" checked>
                        <span>Ingat saya</span>
                    </label>
                </div>

                <p class="vd-error @if(isset($errors) && $errors->any()) show @endif" id="vdError" role="alert" aria-live="assertive">@if(isset($errors) && $errors->any()){{ $errors->first() }}@endif</p>

                <button type="submit" class="vd-btn" id="vdSubmit" aria-busy="false">
                    <span class="vd-btn-label">Masuk ke Sistem</span>
                    <span class="vd-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                </button>
            </form>

            <p class="vd-foot">&copy; {{ date('Y') }} VeloDash &bull; PT. Wahana Putra Yudha. All rights reserved.</p>
        </div>
    </section>

    <!-- Precision Ring Cursor (Opsi B, desktop mouse only) -->
    <div class="vd-cursor-ring" id="vdCursorRing" aria-hidden="true"></div>

    <!-- Modal Konfirmasi: Akun Aktif di Perangkat Lain -->
    <div class="vd-force-backdrop" id="vdForceBackdrop" role="dialog" aria-modal="true" aria-labelledby="vdForceTitle" aria-hidden="true">
        <div class="vd-force-modal">
            <div class="vd-force-head">
                <div class="vd-force-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                </div>
                <h2 class="vd-force-title" id="vdForceTitle">Akun Aktif di Perangkat Lain</h2>
            </div>
            <p class="vd-force-body">
                Akun ini sedang login di <strong id="vdForceDevice">Perangkat lain</strong> <span id="vdForceSinceWrap">(<span id="vdForceSince"></span>)</span>. Keluarkan perangkat lama untuk masuk di perangkat ini?
            </p>
            <div class="vd-force-actions">
                <button type="button" class="vd-force-cancel" id="vdForceCancel">Batal</button>
                <button type="button" class="vd-force-confirm" id="vdForceConfirm">Keluarkan &amp; Masuk</button>
            </div>
        </div>
    </div>

    <!-- Overlay Transisi Opsi C: Split Door -->
    <div class="vd-door-overlay" id="vdDoorOverlay" aria-hidden="true">
        <div class="vd-door-half vd-door-left"></div>
        <div class="vd-door-half vd-door-right"></div>
        <div class="vd-door-seam"></div>
        <div class="vd-door-crest">
            <div class="vd-door-crest-logo">
                <img src="{{ asset('images/logo_wahana.png') }}" alt="">
            </div>
            <div class="vd-door-crest-title">Velo <span>Dash</span></div>
        </div>
    </div>
</main>

<script src="{{ asset('js/velo-login.js') }}?v={{ @filemtime(public_path('js/velo-login.js')) }}"></script>
</body>
</html>
