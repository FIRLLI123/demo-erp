<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login Masuk &bull; Velo Dash</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_wahana.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            /* Token tema Velo Dash (rose & slate yang sudah dipakai di seluruh dashboard) */
            --vd-red: #E11D48;
            --vd-red-dark: #BE123C;
            --vd-red-light: #F43F5E;
            --vd-black: #0F172A;
            --vd-black-2: #1E293B;
            --vd-surface: #F8FAFC;
            --vd-ink: #0F172A;
            --vd-muted: #64748B;
            --vd-border: #E2E8F0;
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
            height: 100vh;
            height: 100dvh;
            min-height: 600px;
            overflow: hidden;
            background: var(--vd-surface);
        }
        .vd-stage.vd-kb { min-height: 0; }

        /* Lapisan 1: panel form */
        .vd-form-panel {
            position: absolute;
            z-index: 1;
            top: 0; bottom: 0; right: 0;
            left: 54%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-y: auto;
            background: var(--vd-surface);
            transition: opacity .2s ease;
        }
        .vd-form-col { width: 100%; max-width: 380px; margin: auto 0; }

        /* Lapisan 3-4: cairan */
        .vd-liquid { position: absolute; inset: 0; z-index: 3; pointer-events: none; contain: paint; }

        /* Lapisan 5: isi panel kiri */
        .vd-left {
            position: absolute;
            z-index: 5;
            top: 0; left: 0; bottom: 0;
            width: 42%;
            pointer-events: none;
            color: #fff;
            transition: opacity .35s ease;
        }
        .vd-stage.vd-leaving .vd-form-panel { opacity: 0; }
        .vd-stage.vd-leaving .vd-left { opacity: 0; }
        .vd-stage.vd-flooding .vd-form-panel { pointer-events: none; }

        .vd-brand-pill {
            position: absolute;
            left: 36px; top: 34px;
            display: inline-flex; align-items: center; gap: 9px;
            background: #fff;
            border-radius: 14px;
            padding: 6px 14px 6px 6px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, .25);
        }
        .vd-brand-pill img { width: 32px; height: 32px; object-fit: contain; border-radius: 9px; display: block; }
        .vd-brand-pill span { font-size: 15px; font-weight: 800; color: var(--vd-ink); letter-spacing: .2px; }
        .vd-brand-pill b { color: var(--vd-red); font-weight: 800; }

        .vd-tagline {
            position: absolute;
            left: 36px; right: 36px; bottom: 46px;
        }
        .vd-tagline h2 { margin: 0; font-size: 22px; line-height: 1.3; font-weight: 800; color: #fff; }
        .vd-tagline p { margin: 8px 0 0; font-size: 13px; color: rgba(255, 255, 255, .65); line-height: 1.5; }

        /* ============ MASKOT ============ */
        .vd-mascot-wrap {
            position: absolute;
            left: 50%; top: 46%;
            width: 240px;
            transform: translate(-50%, -50%);
        }
        .vd-mascot { position: relative; width: 100%; }
        .vd-mascot::after {
            content: "";
            position: absolute;
            left: 14%; right: 14%; bottom: -10px; height: 22px;
            background: radial-gradient(ellipse at center, rgba(244, 63, 94, .45), transparent 70%);
            filter: blur(4px);
            z-index: -1;
        }
        .vd-mascot-svg { display: block; width: 100%; height: auto; overflow: visible; transform-origin: 50% 100%; }
        .vd-mascot[data-state="idle"] .vd-mascot-svg,
        .vd-mascot[data-state="watching"] .vd-mascot-svg,
        .vd-mascot[data-state="hiding"] .vd-mascot-svg,
        .vd-mascot[data-state="peek"] .vd-mascot-svg { animation: vdBreathe 2.4s ease-in-out infinite; }
        .vd-mascot[data-state="error"] .vd-mascot-svg { animation: vdSquashShake .6s ease-in-out both; }
        .vd-mascot[data-state="happy"] .vd-mascot-svg { animation: vdJump .7s ease-in-out infinite; }

        @keyframes vdBreathe {
            0%, 100% { transform: scale(1, 1); }
            25% { transform: scale(1.07, .92); }
            50% { transform: scale(.95, 1.07); }
            75% { transform: scale(1.04, .96); }
        }
        @keyframes vdSquashShake {
            0% { transform: scale(1, 1); }
            15% { transform: scale(1.18, .78) translateX(0); }
            35% { transform: scale(1.18, .78) translateX(-6px); }
            55% { transform: scale(1.1, .86) translateX(6px); }
            75% { transform: scale(1.04, .95) translateX(-3px); }
            100% { transform: scale(1, 1) translateX(0); }
        }
        @keyframes vdJump {
            0% { transform: translateY(0) scale(1.14, .82); }
            50% { transform: translateY(-34px) scale(.9, 1.14); }
            100% { transform: translateY(0) scale(1.14, .82); }
        }

        .m-face { transition: transform .2s ease; transform: translate(calc(var(--ex, 0) * .25px), calc(var(--ey, 0) * .25px)); }
        .m-eyes { transition: transform .2s ease; transform: translate(calc(var(--ex, 0) * 1px), calc(var(--ey, 0) * 1px)); }
        .m-eye-open { transform-box: fill-box; transform-origin: center; animation: vdBlink 4.2s infinite; }
        @keyframes vdBlink { 0%, 94%, 100% { transform: scaleY(1); } 96.5% { transform: scaleY(.1); } }
        .m-hand { transition: transform .45s cubic-bezier(.3, 1.5, .5, 1); transform-box: fill-box; transform-origin: center; }
        .vd-mascot[data-state="idle"] .m-hand-l, .vd-mascot[data-state="watching"] .m-hand-l { animation: vdHand 2.4s ease-in-out infinite; }
        .vd-mascot[data-state="idle"] .m-hand-r, .vd-mascot[data-state="watching"] .m-hand-r { animation: vdHand 2.4s ease-in-out .4s infinite; }
        @keyframes vdHand { 0%, 100% { transform: translateY(0) scale(1); } 50% { transform: translateY(-3px) scale(1.06); } }
        .vd-mascot[data-state="hiding"] .m-hand-l { transform: translate(24px, -54px); }
        .vd-mascot[data-state="hiding"] .m-hand-r { transform: translate(-24px, -54px); }

        .m-eye-x, .m-eye-happy, .m-mouth-open, .m-mouth-sad { display: none; }
        .vd-mascot[data-state="error"] .m-eye-open,
        .vd-mascot[data-state="happy"] .m-eye-open { display: none; }
        .vd-mascot[data-state="error"] .m-eye-x { display: inline; }
        .vd-mascot[data-state="happy"] .m-eye-happy { display: inline; }
        .vd-mascot[data-state="error"] .m-mouth-smile,
        .vd-mascot[data-state="happy"] .m-mouth-smile { display: none; }
        .vd-mascot[data-state="error"] .m-mouth-sad { display: inline; }
        .vd-mascot[data-state="happy"] .m-mouth-open { display: inline; }

        /* Objek ritel melayang & gelembung */
        .vd-obj { position: absolute; animation: vdFloat 5s ease-in-out infinite alternate; filter: drop-shadow(0 6px 10px rgba(0, 0, 0, .35)); }
        .vd-obj-coin { left: 12%; top: 20%; width: 46px; animation-delay: 0s; }
        .vd-obj-box { right: 12%; top: 26%; width: 50px; animation-delay: -1.7s; }
        .vd-obj-receipt { left: 18%; top: 66%; width: 44px; animation-delay: -3.1s; }
        @keyframes vdFloat {
            0% { transform: translateY(0) rotate(-4deg); }
            100% { transform: translateY(-10px) rotate(4deg); }
        }
        .vd-bub {
            position: absolute; bottom: 70px; border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, rgba(244, 63, 94, .55), rgba(225, 29, 72, .08));
            opacity: 0;
            animation: vdRise 9s linear infinite;
        }
        @keyframes vdRise {
            0% { transform: translateY(0) scale(.6); opacity: 0; }
            15% { opacity: .9; }
            85% { opacity: .9; }
            100% { transform: translateY(-260px) scale(1.1); opacity: 0; }
        }

        /* ============ FORM ============ */
        .vd-head { display: flex; align-items: center; gap: 14px; margin: 0 0 26px; }
        .vd-logo { flex: 0 0 auto; display: block; width: 52px; height: 52px; object-fit: contain; }
        .vd-title { margin: 0; font-size: 27px; line-height: 1.15; font-weight: 800; letter-spacing: -.3px; color: var(--vd-ink); }

        .vd-notice {
            display: flex; align-items: center; gap: 8px;
            margin: 0 0 14px; padding: 10px 12px; border-radius: 12px;
            background: #fff; border: 1.5px solid var(--vd-border);
            font-size: 12.5px; color: var(--vd-ink);
        }
        .vd-field { margin-bottom: 14px; }
        .vd-field label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--vd-ink); }
        .vd-input-wrap { position: relative; }
        .vd-input-wrap .vd-ic {
            position: absolute; left: 14px; top: 50%; width: 18px; height: 18px; margin-top: -9px;
            color: var(--vd-muted); transition: color .2s ease; pointer-events: none;
        }
        .vd-input-wrap:focus-within .vd-ic { color: var(--vd-red); }
        .vd-input {
            width: 100%; height: 50px;
            padding: 0 14px 0 44px;
            background: #fff;
            border: 1.5px solid var(--vd-border);
            border-radius: 13px;
            font: inherit; font-size: 14px; font-weight: 500; color: var(--vd-ink);
            transition: border-color .2s ease, box-shadow .2s ease;
            outline: none;
        }
        .vd-input.has-eye { padding-right: 48px; }
        .vd-input::placeholder { color: var(--vd-muted); opacity: 1; }
        .vd-input:focus { border-color: var(--vd-red); box-shadow: 0 0 0 4px rgba(225, 29, 72, .12); }
        .vd-input[aria-invalid="true"] { border-color: var(--vd-red); }
        .vd-input:disabled { opacity: .65; cursor: not-allowed; }
        .vd-eye {
            position: absolute; right: 6px; top: 50%; width: 38px; height: 38px; margin-top: -19px;
            display: inline-flex; align-items: center; justify-content: center;
            background: transparent; border: 0; border-radius: 10px; color: var(--vd-muted); cursor: pointer;
        }
        .vd-eye:hover { color: var(--vd-ink); }
        .vd-eye:focus-visible, .vd-check input:focus-visible, .vd-btn:focus-visible {
            outline: 3px solid var(--vd-red); outline-offset: 2px;
        }
        .vd-eye svg { width: 18px; height: 18px; }

        .vd-row { display: flex; align-items: center; justify-content: space-between; margin: 2px 0 6px; }
        .vd-check { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 12.5px; color: var(--vd-muted); user-select: none; }
        .vd-check input {
            appearance: none; -webkit-appearance: none;
            width: 18px; height: 18px; margin: 0;
            border: 1.5px solid var(--vd-border); border-radius: 6px; background: #fff; cursor: pointer;
            display: inline-grid; place-content: center; transition: background .15s ease, border-color .15s ease;
        }
        .vd-check input::after {
            content: ""; width: 9px; height: 5px;
            border-left: 2px solid #fff; border-bottom: 2px solid #fff;
            transform: rotate(-45deg) scale(0); margin-top: -2px; transition: transform .12s ease;
        }
        .vd-check input:checked { background: var(--vd-red); border-color: var(--vd-red); }
        .vd-check input:checked::after { transform: rotate(-45deg) scale(1); }

        .vd-error {
            min-height: 20px; margin: 4px 0 10px;
            font-size: 12.5px; font-weight: 500; line-height: 1.4; color: var(--vd-red);
        }
        .vd-error.show { animation: vdFadeIn .15s ease both; }
        @keyframes vdFadeIn { from { opacity: 0; } to { opacity: 1; } }

        .vd-btn {
            width: 100%; height: 52px;
            border: 0; border-radius: 14px;
            background: linear-gradient(135deg, var(--vd-red), var(--vd-red-dark));
            color: #fff; font: inherit; font-size: 15px; font-weight: 600;
            box-shadow: 0 10px 20px rgba(225, 29, 72, .32);
            cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            transition: transform .12s ease, box-shadow .2s ease, opacity .2s ease;
        }
        .vd-btn:active:not(:disabled) { transform: scale(.985); }
        .vd-btn:disabled { cursor: not-allowed; }
        .vd-dots { display: none; align-items: center; gap: 6px; }
        .vd-dots i { width: 9px; height: 9px; border-radius: 50%; background: #fff; animation: vdDot .9s ease-in-out infinite; }
        .vd-dots i:nth-child(2) { animation-delay: .15s; }
        .vd-dots i:nth-child(3) { animation-delay: .3s; }
        @keyframes vdDot { 0%, 100% { transform: scale(.55); opacity: .7; } 50% { transform: scale(1); opacity: 1; } }
        .vd-btn.loading .vd-btn-label { display: none; }
        .vd-btn.loading .vd-dots { display: inline-flex; }

        .vd-foot { margin: 16px 0 0; text-align: center; font-size: 11.5px; color: var(--vd-muted); }
        .vd-form-col.vd-shake { animation: vdShakeX .5s ease both; }
        @keyframes vdShakeX {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            45% { transform: translateX(6px); }
            70% { transform: translateX(-4px); }
            88% { transform: translateX(3px); }
        }

        /* ============ TABLET ============ */
        @media (max-width: 1023px) {
            .vd-form-panel { left: 48%; }
            .vd-form-col { max-width: 340px; }
            .vd-left { width: 38%; }
            .vd-mascot-wrap { width: 200px; }
            .vd-brand-pill { left: 24px; top: 26px; }
            .vd-tagline { left: 24px; right: 24px; bottom: 36px; }
            .vd-tagline h2 { font-size: 18px; }
            .vd-tagline p { font-size: 12px; }
            .vd-obj-coin { left: 8%; }
            .vd-obj-box { right: 8%; }
        }

        /* ============ MOBILE (sumbu cairan diputar) ============ */
        @media (max-width: 767px) {
            .vd-form-panel { left: 0; top: 36%; align-items: flex-start; padding: 22px 20px 28px; }
            .vd-form-col { max-width: 420px; margin: 0 auto; }
            .vd-head { gap: 12px; margin-bottom: 18px; }
            .vd-logo { width: 44px; height: 44px; }
            .vd-title { font-size: 22px; }
            .vd-left { width: 100%; height: 34%; min-height: 220px; bottom: auto; }
            .vd-mascot-wrap { width: 120px; top: 58%; }
            .vd-brand-pill { left: 16px; top: 14px; padding: 4px 12px 4px 4px; }
            .vd-brand-pill img { width: 26px; height: 26px; }
            .vd-brand-pill span { font-size: 13px; }
            .vd-tagline, .vd-obj, .vd-bub { display: none; }
            .vd-stage.vd-kb .vd-left { height: 22%; min-height: 120px; }
            .vd-stage.vd-kb .vd-form-panel { top: 24%; }
            .vd-stage.vd-kb .vd-mascot-wrap { width: 80px; top: 60%; }
            .vd-stage.vd-kb .vd-brand-pill { display: none; }
        }

        /* ============ GERAK DIKURANGI ============ */
        @media (prefers-reduced-motion: reduce) {
            .vd-mascot-svg, .m-eye-open, .m-hand, .vd-obj, .vd-bub, .vd-form-col { animation: none !important; }
            .m-face, .m-eyes, .m-hand, .vd-form-panel, .vd-left { transition: none !important; }
            .vd-bub { display: none; }
        }
    </style>
</head>
<body>
<main class="vd-stage" id="vdStage">

    <!-- Lapisan 1: Panel form -->
    <section class="vd-form-panel" id="vdFormPanel">
        <div class="vd-form-col" id="vdFormCol">
            <div class="vd-head">
                <img class="vd-logo" src="{{ asset('images/logo_wahana.png') }}" alt="Velo Dash">
                <h1 class="vd-title">Selamat datang kembali</h1>
            </div>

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
                               placeholder="nama@distripos.com"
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
                        <input type="checkbox" name="remember" value="1">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <p class="vd-error @if(isset($errors) && $errors->any()) show @endif" id="vdError" role="alert" aria-live="assertive">@if(isset($errors) && $errors->any()){{ $errors->first() }}@endif</p>

                <button type="submit" class="vd-btn" id="vdSubmit" aria-busy="false">
                    <span class="vd-btn-label">Masuk ke Sistem</span>
                    <span class="vd-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                </button>
            </form>

            <p class="vd-foot">&copy; {{ date('Y') }} Velo Dash &bull; PT. Wahana Putra Yudha</p>
        </div>
    </section>

    <!-- Lapisan 3-4: Cairan merah (belakang) & hitam (depan) digambar oleh velo-liquid.js -->
    <div class="vd-liquid" id="vdLiquid" aria-hidden="true"></div>

    <!-- Lapisan 5: Isi panel kiri (dekoratif) -->
    <div class="vd-left" id="vdLeft" aria-hidden="true">
        <div class="vd-brand-pill">
            <img src="{{ asset('images/logo_wahana.png') }}" alt="">
            <span>Velo <b>Dash</b></span>
        </div>

        <span class="vd-bub" style="left:14%; width:22px; height:22px; animation-delay:0s"></span>
        <span class="vd-bub" style="left:62%; width:16px; height:16px; animation-delay:-2.6s"></span>
        <span class="vd-bub" style="left:38%; width:46px; height:46px; animation-delay:-5.1s"></span>
        <span class="vd-bub" style="left:80%; width:28px; height:28px; animation-delay:-7.2s"></span>

        <svg class="vd-obj vd-obj-coin" viewBox="0 0 46 46"><circle cx="23" cy="23" r="21" fill="#FBD38D" stroke="#E0A33A" stroke-width="2"/><circle cx="23" cy="23" r="15.5" fill="none" stroke="#E0A33A" stroke-width="1.4" stroke-dasharray="2 3"/><text x="23" y="28" text-anchor="middle" font-size="14" font-weight="800" fill="#8A5A00" font-family="Plus Jakarta Sans, sans-serif">Rp</text></svg>
        <svg class="vd-obj vd-obj-box" viewBox="0 0 50 52"><polygon points="25,4 46,15 25,26 4,15" fill="#FFE3E8"/><polygon points="4,15 25,26 25,48 4,37" fill="#FB7185"/><polygon points="46,15 25,26 25,48 46,37" fill="#E11D48"/><polygon points="14,10 35,21 35,26 29,23 29,17 8,7" fill="#fff" opacity=".35"/></svg>
        <svg class="vd-obj vd-obj-receipt" viewBox="0 0 44 52"><path d="M4 2h36v46l-4.5-3-4.5 3-4.5-3-4.5 3-4.5-3-4.5 3-4.5-3-4.5 3z" fill="#fff"/><rect x="10" y="10" width="24" height="3" rx="1.5" fill="#CBD5E1"/><rect x="10" y="17" width="18" height="3" rx="1.5" fill="#CBD5E1"/><rect x="10" y="24" width="21" height="3" rx="1.5" fill="#CBD5E1"/><rect x="10" y="33" width="24" height="4" rx="2" fill="#E11D48"/></svg>

        <div class="vd-mascot-wrap">
            <div class="vd-mascot" id="vdMascot" data-state="idle">
                <svg class="vd-mascot-svg" viewBox="0 0 200 170" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="vdSlimeBody" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#FFF7E4"/>
                            <stop offset="1" stop-color="#F3D9A6"/>
                        </linearGradient>
                    </defs>
                    <ellipse cx="54" cy="40" rx="15" ry="19" transform="rotate(-18 54 40)" fill="#F8E7C0" stroke="#D9B97E" stroke-width="3"/>
                    <ellipse cx="146" cy="40" rx="15" ry="19" transform="rotate(18 146 40)" fill="#F8E7C0" stroke="#D9B97E" stroke-width="3"/>
                    <path d="M16 150C16 70 54 20 100 20s84 50 84 130c0 8-6 12-14 12H30c-8 0-14-4-14-12Z" fill="url(#vdSlimeBody)" stroke="#D9B97E" stroke-width="3"/>
                    <g class="m-face">
                        <ellipse cx="56" cy="110" rx="11" ry="7" fill="#FF9A8B" opacity=".7"/>
                        <ellipse cx="144" cy="110" rx="11" ry="7" fill="#FF9A8B" opacity=".7"/>
                        <g class="m-eyes">
                            <g>
                                <g class="m-eye-open"><ellipse cx="74" cy="92" rx="8" ry="10" fill="#2B1B12"/><circle cx="77" cy="88" r="3" fill="#fff"/></g>
                                <path class="m-eye-x" d="M67 85 81 99M81 85 67 99" stroke="#2B1B12" stroke-width="3.4" stroke-linecap="round" fill="none"/>
                                <path class="m-eye-happy" d="M65 97Q74 83 83 97" stroke="#2B1B12" stroke-width="3.6" stroke-linecap="round" fill="none"/>
                            </g>
                            <g>
                                <g class="m-eye-open"><ellipse cx="126" cy="92" rx="8" ry="10" fill="#2B1B12"/><circle cx="129" cy="88" r="3" fill="#fff"/></g>
                                <path class="m-eye-x" d="M119 85 133 99M133 85 119 99" stroke="#2B1B12" stroke-width="3.4" stroke-linecap="round" fill="none"/>
                                <path class="m-eye-happy" d="M117 97Q126 83 135 97" stroke="#2B1B12" stroke-width="3.6" stroke-linecap="round" fill="none"/>
                            </g>
                        </g>
                        <path class="m-mouth-smile" d="M88 114Q100 127 112 114" stroke="#BE123C" stroke-width="3.4" stroke-linecap="round" fill="none"/>
                        <path class="m-mouth-open" d="M86 112Q100 142 114 112Z" fill="#BE123C" stroke="#BE123C" stroke-width="2" stroke-linejoin="round"/>
                        <path class="m-mouth-sad" d="M89 125Q100 113 111 125" stroke="#BE123C" stroke-width="3.4" stroke-linecap="round" fill="none"/>
                    </g>
                    <g class="m-hand m-hand-l"><ellipse cx="50" cy="146" rx="15" ry="12" fill="#FFF1D0" stroke="#D9B97E" stroke-width="3"/></g>
                    <g class="m-hand m-hand-r"><ellipse cx="150" cy="146" rx="15" ry="12" fill="#FFF1D0" stroke="#D9B97E" stroke-width="3"/></g>
                </svg>
            </div>
        </div>

        <div class="vd-tagline">
            <h2>Kelola penjualan, stok, dan outlet dalam satu tempat.</h2>
            <p>Perdana, voucher, dan modem, rapi dan cepat.</p>
        </div>
    </div>
</main>

<script src="{{ asset('js/velo-liquid.js') }}?v={{ @filemtime(public_path('js/velo-liquid.js')) }}"></script>
<script src="{{ asset('js/velo-login.js') }}?v={{ @filemtime(public_path('js/velo-login.js')) }}"></script>
</body>
</html>
