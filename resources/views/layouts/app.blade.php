<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} | Velo Dash</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_wahana.png') }}">

    <!-- Instant Theme Loader: pasang tema tersimpan sebelum first paint (nol kedipan warna) -->
    <script>
        (function () {
            try {
                var t = localStorage.getItem('vd-theme');
                if (t && ['original', 'burgundy', 'soft-burgundy', 'emerald', 'navy', 'teal', 'plum', 'indigo', 'espresso', 'obsidian'].indexOf(t) !== -1) {
                    document.documentElement.setAttribute('data-vd-theme', t);
                }
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/velo-themes.css') }}?v={{ @filemtime(public_path('css/velo-themes.css')) }}">

    <!-- Split Door Reveal: bila datang dari login sukses, pasang pintu maroon tertutup sejak render pertama (tanpa kedipan putih) -->
    <script>
        (function () {
            try {
                var m = sessionStorage.getItem('vd-reveal');
                if (!m) { return; }
                sessionStorage.removeItem('vd-reveal');
                if (Date.now() - (parseInt(m, 10) || 0) > 15000) { return; }
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    window.__vdFade = 1;
                    document.documentElement.style.opacity = '0';
                    return;
                }
                window.__vdReveal = 1;
                var o = document.createElement('div');
                o.id = 'vd-overlay';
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
                // Pengaman: overlay tidak boleh menggantung bila skrip reveal gagal dimuat.
                setTimeout(function () {
                    var el = document.getElementById('vd-overlay');
                    if (el && !window.__vdRunning && el.parentNode) { el.parentNode.removeChild(el); }
                }, 6000);
            } catch (e) {}
        })();
    </script>
    <script src="{{ asset('js/velo-reveal.js') }}?v={{ @filemtime(public_path('js/velo-reveal.js')) }}" defer></script>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN with typography & forms -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        },
                        telco: {
                            red: '#ED1C24',
                            dark: '#0F172A',
                            accent: '#F59E0B',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js & Plugins -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <!-- ApexCharts CDN -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        [x-cloak] { display: none !important; }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Modern Loading Bar Shimmer */
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
        .animate-shimmer {
            animation: shimmer 1.6s infinite ease-in-out;
        }

        /* Modern Conic Spinner */
        @keyframes spinSlow {
            to { transform: rotate(360deg); }
        }
        .animate-spin-smooth {
            animation: spinSlow 0.9s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }

        /* Penanda visual seragam untuk seluruh baris dokumen berstatus VOID (PO, GR, SO, GD, AR, SM, TTK, BBM, Deposit, SA, Repack) */
        tr.vd-row-void {
            background-color: #ffe4e6 !important;
            background-image: repeating-linear-gradient(
                -45deg,
                rgba(244, 63, 94, 0.06),
                rgba(244, 63, 94, 0.06) 10px,
                rgba(244, 63, 94, 0.13) 10px,
                rgba(244, 63, 94, 0.13) 12px
            ) !important;
            box-shadow: inset 6px 0 0 0 #dc2626;
            border-top: 1px solid #fda4af !important;
            border-bottom: 1px solid #fda4af !important;
        }
        tr.vd-row-void:hover {
            background-color: #fecdd3 !important;
        }
        tr.vd-row-void > td {
            color: #881337 !important;
            opacity: 1 !important;
        }
        tr.vd-row-void > td:not(.vd-no-strike) {
            text-decoration: line-through;
            text-decoration-color: rgba(220, 38, 38, 0.65);
            text-decoration-thickness: 1.5px;
        }
        tr.vd-row-void > td button,
        tr.vd-row-void > td a,
        tr.vd-row-void > td .vd-void-badge,
        tr.vd-row-void > td .vd-void-pill {
            text-decoration: none !important;
            opacity: 1 !important;
        }
        tr.vd-row-void .vd-void-badge {
            background-color: #dc2626 !important;
            color: #ffffff !important;
            border-color: #991b1b !important;
            font-weight: 800 !important;
            letter-spacing: 0.05em;
            box-shadow: 0 1px 3px rgba(220, 38, 38, 0.35);
        }
        .vd-void-pill {
            display: inline-flex;
            align-items: center;
            padding: 1px 6px;
            margin-right: 6px;
            border-radius: 5px;
            background-color: #dc2626;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.06em;
            line-height: 1.3;
            vertical-align: middle;
            text-decoration: none !important;
        }
    </style>
    @stack('styles')
    <template id="vd-page-styles">@stack('styles')</template>
</head>
<body class="h-full text-slate-800 antialiased font-sans" x-data="globalApp()" x-init="initApp()"
      @show-global-loading.window="showLoading($event.detail.title, $event.detail.subtitle, $event.detail.docType)"
      @hide-global-loading.window="hideLoading()"
      @show-global-toast.window="showToast($event.detail.message, $event.detail.type, $event.detail.title)">

    <!-- ========================================== -->
    <!-- GLOBAL LOADING MODAL (MODERN & ULTRA FAST) -->
    <!-- ========================================== -->
    <div x-show="isLoading" 
         x-cloak 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[100000] flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-md">
        
        <div class="relative bg-white/95 rounded-3xl max-w-sm w-full p-7 shadow-2xl border border-slate-100/80 overflow-hidden transform transition-all text-center"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <!-- Shimmer Top Accent Bar -->
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-slate-100 overflow-hidden">
                <div class="h-full w-1/2 bg-gradient-to-r from-rose-500 via-amber-400 to-rose-600 rounded-full animate-shimmer"></div>
            </div>

            <!-- Double-Ring Modern Spinner with Icon Center -->
            <div class="relative w-20 h-20 mx-auto mb-5 flex items-center justify-center">
                <!-- Outer Pulse Ring -->
                <div class="absolute inset-0 rounded-full bg-rose-500/10 animate-ping opacity-75"></div>
                
                <!-- Rotating Gradient Border Ring 1 -->
                <div class="absolute inset-0 rounded-full border-3 border-transparent border-t-rose-600 border-r-amber-500 animate-spin-smooth"></div>
                
                <!-- Counter-Rotating Border Ring 2 -->
                <div class="absolute inset-2 rounded-full border-2 border-transparent border-b-cyan-500 border-l-slate-900 animate-spin" style="animation-duration: 1.8s; animation-direction: reverse;"></div>
                
                <!-- Center Core Badge -->
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-slate-900 to-slate-800 text-white flex items-center justify-center shadow-lg shadow-slate-900/30">
                    <template x-if="loadingDocType">
                        <span class="text-[10px] font-mono font-extrabold text-rose-400" x-text="loadingDocType"></span>
                    </template>
                    <template x-if="!loadingDocType">
                        <i data-lucide="cpu" class="w-5 h-5 text-rose-500 animate-pulse"></i>
                    </template>
                </div>
            </div>

            <!-- Text Information -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h4 class="text-base font-extrabold text-slate-900 tracking-tight" x-text="loadingTitle"></h4>
                </div>
                <p class="text-xs text-slate-500 font-medium leading-relaxed px-2" x-text="loadingSubtitle"></p>
            </div>

            <!-- Micro Steps Pill -->
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-center gap-2 text-[11px] font-semibold text-slate-400">
                <span class="flex items-center gap-1">
                    <i data-lucide="database" class="w-3.5 h-3.5 text-cyan-500"></i> Mutasi DB
                </span>
                <span>&bull;</span>
                <span class="flex items-center gap-1">
                    <i data-lucide="file-check-2" class="w-3.5 h-3.5 text-emerald-500"></i> Trace Audit
                </span>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- GLOBAL TOAST NOTIFICATION (AUTO DISMISS)   -->
    <!-- ========================================== -->
    <div x-show="toast.show" 
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:translate-x-4"
         x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 sm:translate-x-0"
         x-transition:leave-end="opacity-0 sm:translate-x-4"
         class="fixed top-6 right-6 z-[9998] max-w-sm w-full bg-white rounded-2xl shadow-2xl border border-slate-100 p-4 flex items-start gap-3.5 overflow-hidden">
        
        <!-- Toast Icon -->
        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
             :class="toast.type === 'error' ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600'">
            <template x-if="toast.type === 'error'">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
            </template>
            <template x-if="toast.type !== 'error'">
                <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </template>
        </div>

        <!-- Toast Text Content -->
        <div class="flex-1 min-w-0 pt-0.5">
            <h5 class="text-xs font-bold text-slate-900" x-text="toast.title"></h5>
            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed" x-text="toast.message"></p>
        </div>

        <!-- Close Button -->
        <button @click="toast.show = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>

    <!-- ========================================== -->
    <!-- GLOBAL CONFIRMATION & RESPONSE MODALS      -->
    <!-- ========================================== -->
    <x-confirm-modal />
    <x-response-modal />

    <div class="min-h-full flex">
        <!-- Sidebar for Desktop & Mobile Overlay -->
        <aside 
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out flex flex-col shadow-2xl lg:shadow-none lg:static lg:relative">
            <!-- Motif B: Topographic Contour Lines + Silk Wave Decor (aktif pada tema non-Original) -->
            <svg class="vd-sb-motif" viewBox="0 0 280 560" preserveAspectRatio="none" aria-hidden="true">
                <g fill="none" stroke="rgba(255,255,255,0.11)" stroke-width="1.2">
                    <path d="M290,90 C180,115 210,220 120,275 C40,325 110,410 290,420"/>
                    <path d="M290,120 C198,142 224,235 145,286 C75,332 135,398 290,404"/>
                    <path d="M290,152 C216,170 238,248 172,294 C112,336 162,386 290,388"/>
                    <path d="M290,185 C235,200 250,262 200,302 C152,340 192,374 290,372"/>
                    <path d="M-10,250 C65,275 45,355 110,405"/>
                    <path d="M-10,282 C52,302 35,368 88,412"/>
                </g>
            </svg>
            <svg class="vd-sb-wave" viewBox="0 0 260 220" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0,115 C60,72 150,158 260,96 L260,220 L0,220 Z" style="fill: var(--vdt-wave-1)"/>
                <path d="M0,150 C85,108 165,184 260,132 L260,220 L0,220 Z" style="fill: var(--vdt-wave-2)"/>
                <path d="M0,180 C95,150 175,204 260,164 L260,220 L0,220 Z" style="fill: var(--vdt-wave-3)"/>
            </svg>
            
            <!-- Brand Header -->
            <div class="h-20 flex items-center justify-between px-5 border-b border-slate-800/80 bg-slate-950/60">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-white p-1 flex items-center justify-center shadow-lg shadow-red-500/15 shrink-0">
                        <img src="{{ asset('images/logo_wahana.png') }}" alt="Velo Dash" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-extrabold text-base text-white tracking-tight truncate">Velo <span class="text-rose-400">Dash</span></span>
                        </div>
                        <p class="text-[10px] text-slate-400 font-bold tracking-wide truncate">PT. WAHANA PUTRA YUDHA</p>
                    </div>
                </div>
                <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Organization Context Badge -->
            <div class="px-5 py-2.5 border-b border-slate-800/60 bg-slate-900/40">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400 flex items-center gap-1.5 text-[11px]">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-rose-400"></i> Distributor Resmi
                    </span>
                    <span class="font-extrabold text-white bg-slate-800 px-2 py-0.5 rounded text-[10px] border border-slate-700/60">
                        AREA JABODETABEK
                    </span>
                </div>
            </div>

            <!-- Navigation Links with Smooth Collapsible Dropdowns -->
            <nav x-data="{
                openMenus: {
                    master: {{ request()->routeIs('master.*') ? 'true' : 'false' }},
                    procurement: {{ (request()->routeIs('procurement*') || request()->routeIs('stock-movement*') || request()->routeIs('inventory.*')) ? 'true' : 'false' }},
                    sales: {{ (request()->routeIs('sales*') && !request()->routeIs('sales.deposits*')) ? 'true' : 'false' }},
                    finance: {{ (request()->routeIs('finance*') || request()->routeIs('sales.deposits*')) ? 'true' : 'false' }},
                    reports: {{ request()->routeIs('reports*') ? 'true' : 'false' }},
                    tracking: {{ request()->routeIs('tracking*') ? 'true' : 'false' }}
                },
                toggle(key) {
                    this.openMenus[key] = !this.openMenus[key];
                },
                collapseAll() {
                    Object.keys(this.openMenus).forEach(k => this.openMenus[k] = false);
                },
                expandAll() {
                    Object.keys(this.openMenus).forEach(k => this.openMenus[k] = true);
                },
                isAllCollapsed() {
                    return !Object.values(this.openMenus).some(v => v);
                }
            }" class="flex-1 overflow-y-auto px-4 py-4 space-y-3">
                <!-- Group: CORE (Dashboard) -->
                <div>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs uppercase tracking-wider font-bold transition-all {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-lg shadow-red-600/30 ring-1 ring-white/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Dashboard Utama</span>
                    </a>
                </div>

                <!-- Group: APPROVAL CENTER -->
                @canany(['approvals.manage', 'approvals.stock_request', 'approvals.stock_movement', 'approvals.sales_order', 'approvals.credit_limit', 'approvals.purchase_order', 'so.approve', 'stock_movement.approve'])
                <div x-data="approvalBadgeApp()" x-init="initBadge()">
                    <a href="{{ route('approvals.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs uppercase tracking-wider font-bold transition-all {{ request()->routeIs('approvals*') ? 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-lg shadow-red-600/30 ring-1 ring-white/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="shield-check" class="w-4 h-4 {{ request()->routeIs('approvals*') ? 'text-white' : 'text-amber-400' }}"></i>
                            <span>Pusat Persetujuan</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <template x-if="pendingCount > 0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-extrabold bg-rose-600 text-white shadow-sm ring-1 ring-white/30 animate-pulse"
                                      x-text="pendingCount"></span>
                            </template>
                            <span class="text-[9px] bg-amber-500/20 text-amber-300 border border-amber-500/30 font-mono px-1.5 py-0.5 rounded font-bold">APPROVAL</span>
                        </div>
                    </a>
                </div>
                @endcanany

                <!-- Toolbar Toggle Collapse / Expand Semua Sub-Menu -->
                <div class="px-2 pt-2.5 pb-1 flex items-center justify-between text-[11px] text-slate-400 font-semibold uppercase tracking-wider border-t border-slate-800/70">
                    <span class="text-[10px] text-slate-400 font-bold tracking-wider">Modul Operasional</span>
                    <button type="button" 
                            @click="isAllCollapsed() ? expandAll() : collapseAll()" 
                            class="flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-bold text-slate-300 hover:text-white bg-slate-800/80 hover:bg-slate-800 transition border border-slate-700/60 cursor-pointer select-none">
                        <template x-if="!isAllCollapsed()">
                            <span class="flex items-center gap-1 text-rose-400">
                                <i data-lucide="chevrons-up" class="w-3 h-3"></i>
                                <span>Tutup Semua</span>
                            </span>
                        </template>
                        <template x-if="isAllCollapsed()">
                            <span class="flex items-center gap-1 text-emerald-400">
                                <i data-lucide="chevrons-down" class="w-3 h-3"></i>
                                <span>Buka Semua</span>
                            </span>
                        </template>
                    </button>
                </div>

                <!-- Group: MASTER HIERARKI (Collapsible Dropdown) -->
                @canany(['master.view', 'roles.manage'])
                <div class="space-y-1">
                    <button type="button" @click="toggle('master')" 
                            :class="openMenus.master ? 'bg-slate-800/90 text-white font-bold ring-1 ring-slate-700/60 shadow-xs' : 'text-slate-300 hover:bg-slate-800/50 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all select-none text-left focus:outline-none group">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="network" :class="openMenus.master ? 'text-rose-400' : 'text-slate-400 group-hover:text-slate-200'" class="w-4 h-4 transition-colors"></i>
                            <span class="font-bold">Master & Organisasi</span>
                        </div>
                        <span class="inline-flex items-center justify-center transition-transform duration-300 ease-in-out" :class="openMenus.master ? 'rotate-90 text-rose-400' : 'text-slate-500 group-hover:text-slate-300'">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <!-- Sub-Menu (Tree View Indented) -->
                    <div x-show="openMenus.master" x-collapse.duration.300ms class="ml-4 pl-3.5 my-1.5 space-y-1 border-l-2 border-slate-800">
                        @can('master.view')
                        <a href="{{ route('master.organization') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.organization*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.organization*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                            <span>Area, Cluster, TAP, Gudang</span>
                        </a>
                        <a href="{{ route('master.products') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.products*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.products*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                            <span>Produk</span>
                        </a>
                        <a href="{{ route('master.programs') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.programs*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.programs*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                            <span>Program Event</span>
                        </a>
                        <a href="{{ route('master.sales-team') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.sales-team*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.sales-team*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                            <span>Sales</span>
                        </a>
                        <a href="{{ route('master.customers') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.customers*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.customers*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                            <span>Outlet</span>
                        </a>
                        <a href="{{ route('master.pjp') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.pjp*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.pjp*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                            <span>Rencana Kunjungan (PJP)</span>
                        </a>
                        <a href="{{ route('master.banks') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.banks*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.banks*') ? 'bg-blue-400 ring-2 ring-blue-400/40' : 'bg-slate-600' }}"></span>
                                <span>Rekening Bank</span>
                            </div>
                            <span class="text-[9px] bg-blue-500/20 text-blue-400 px-1.5 py-0.5 rounded font-mono font-bold">FINANCE</span>
                        </a>
                        <a href="{{ route('master.vendors') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.vendors*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.vendors*') ? 'bg-emerald-400 ring-2 ring-emerald-400/40' : 'bg-slate-600' }}"></span>
                                <span>Vendor</span>
                            </div>
                            <span class="text-[9px] bg-emerald-500/20 text-emerald-400 px-1.5 py-0.5 rounded font-mono font-bold">VENDOR</span>
                        </a>
                        <a href="{{ route('master.cluster-cutoffs.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.cluster-cutoffs*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.cluster-cutoffs*') ? 'bg-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-600' }}"></span>
                                <span>Jam Close SO (Cutoff)</span>
                            </div>
                            <span class="text-[9px] bg-amber-500/20 text-amber-400 px-1.5 py-0.5 rounded font-mono font-bold">CUTOFF</span>
                        </a>
                        <a href="{{ route('master.so-descriptions.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.so-descriptions*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.so-descriptions*') ? 'bg-rose-400 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                                <span>Deskripsi SO</span>
                            </div>
                            <span class="text-[9px] bg-rose-500/20 text-rose-300 px-1.5 py-0.5 rounded font-mono font-bold">SO</span>
                        </a>
                        {{-- Hidden from sidebar per user request (masih bisa diakses via URL /master/mobile-menus)
                        <a href="{{ route('master.mobile-menus.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.mobile-menus*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.mobile-menus*') ? 'bg-rose-400 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                                <span>Menu Aplikasi Mobile</span>
                            </div>
                            <span class="text-[9px] bg-rose-500/20 text-rose-300 px-1.5 py-0.5 rounded font-mono font-bold">MOBILE</span>
                        </a>
                        --}}
                        @endcan
                        @canany(['master.view', 'roles.manage'])
                        <a href="{{ route('master.users') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.users*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.users*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                            <span>Pengguna/Akun</span>
                        </a>
                        @endcanany
                        @if(\App\Services\DeviceSessionGuard::isItDev(Auth::user()))
                        <a href="{{ route('master.roles.matrix') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('master.roles.matrix*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-indigo-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('master.roles.matrix*') ? 'bg-indigo-400 ring-2 ring-indigo-400/40' : 'bg-slate-600' }}"></span>
                                <span>Hak Akses & Role</span>
                            </div>
                            <span class="text-[9px] bg-rose-500/20 text-rose-300 px-1.5 py-0.5 rounded font-mono font-bold">IT-DEV</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endcanany
                            
                <!-- Group: PENGADAAN & DISTRIBUSI (Collapsible Dropdown) -->
                @canany(['po.view', 'gr.view', 'stock_movement.view', 'stock_request.view', 'approvals.stock_request', 'stock_opname.view', 'stock_opname.create', 'inventory.view'])
                <div class="space-y-1">
                    <button type="button" @click="toggle('procurement')" 
                            :class="openMenus.procurement ? 'bg-slate-800/90 text-white font-bold ring-1 ring-slate-700/60 shadow-xs' : 'text-slate-300 hover:bg-slate-800/50 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all select-none text-left focus:outline-none group">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="package-check" :class="openMenus.procurement ? 'text-rose-400' : 'text-slate-400 group-hover:text-slate-200'" class="w-4 h-4 transition-colors"></i>
                            <span class="font-bold">Pengadaan & Distribusi</span>
                        </div>
                        <span class="inline-flex items-center justify-center transition-transform duration-300 ease-in-out" :class="openMenus.procurement ? 'rotate-90 text-rose-400' : 'text-slate-500 group-hover:text-slate-300'">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <!-- Sub-Menu (Tree View Indented) -->
                    <div x-show="openMenus.procurement" x-collapse.duration.300ms class="ml-4 pl-3.5 my-1.5 space-y-1 border-l-2 border-slate-800">
                        @canany(['po.view', 'gr.view'])
                        <a href="{{ route('procurement.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ (request()->routeIs('procurement.index*') || request()->routeIs('procurement.create-gr*')) ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ (request()->routeIs('procurement.index*') || request()->routeIs('procurement.create-gr*')) ? 'bg-emerald-400 ring-2 ring-emerald-400/40' : 'bg-slate-600' }}"></span>
                                <span>PO & Penerimaan (GR)</span>
                            </div>
                            <span class="text-[9px] bg-emerald-500/20 text-emerald-400 px-1.5 py-0.5 rounded font-mono font-bold">PO-GR</span>
                        </a>
                        @endcanany
                        @if(config('erp.enable_purchase_returns', false))
                        @can('po.view')
                        <a href="{{ route('procurement.returns') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('procurement.returns*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('procurement.returns*') ? 'bg-rose-400 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                                <span>Purchase Retur (Retur PO)</span>
                            </div>
                            <span class="text-[9px] bg-rose-500/20 text-rose-400 px-1.5 py-0.5 rounded font-mono font-bold">RETUR PO</span>
                        </a>
                        @endcan
                        @endif
                        @can('stock_movement.view')
                        <a href="{{ route('stock-movement.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('stock-movement*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('stock-movement*') ? 'bg-cyan-400 ring-2 ring-cyan-400/40' : 'bg-slate-600' }}"></span>
                                <span>Stock Movement (SM)</span>
                            </div>
                            <span class="text-[9px] bg-cyan-500/20 text-cyan-400 px-1.5 py-0.5 rounded font-mono font-bold">SM</span>
                        </a>
                        @endcan
                        @canany(['stock_request.view', 'approvals.stock_request', 'approvals.manage'])
                        <a href="{{ route('inventory.stock-requests') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('inventory.stock-requests*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.stock-requests*') ? 'bg-sky-400 ring-2 ring-sky-400/40' : 'bg-slate-600' }}"></span>
                                <span>Request Stok Sales</span>
                            </div>
                            <span class="text-[9px] bg-sky-500/20 text-sky-400 px-1.5 py-0.5 rounded font-mono font-bold">SRQ</span>
                        </a>
                        @endcanany
                        @canany(['stock_opname.view', 'stock_opname.create'])
                        <a href="{{ route('inventory.adjustment') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('inventory.adjustment*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.adjustment*') ? 'bg-purple-400 ring-2 ring-purple-400/40' : 'bg-slate-600' }}"></span>
                                <span>Stock Adjustment (+/-)</span>
                            </div>
                            <span class="text-[9px] bg-purple-500/20 text-purple-400 px-1.5 py-0.5 rounded font-mono font-bold">ADJUST</span>
                        </a>
                        @endcanany
                        @canany(['inventory.view', 'stock_movement.view'])
                        <a href="{{ route('inventory.repack') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('inventory.repack*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.repack*') ? 'bg-indigo-400 ring-2 ring-indigo-400/40' : 'bg-slate-600' }}"></span>
                                <span>Repack In & Out</span>
                            </div>
                            <span class="text-[9px] bg-indigo-500/20 text-indigo-400 px-1.5 py-0.5 rounded font-mono font-bold">RO-RI</span>
                        </a>
                        @endcanany
                        @can('inventory.view')
                        <a href="{{ route('inventory.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('inventory.index*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.index*') ? 'bg-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-600' }}"></span>
                                <span>Laporan Inventory & Stok</span>
                            </div>
                            <span class="text-[9px] bg-amber-500/20 text-amber-400 px-1.5 py-0.5 rounded font-mono font-bold">STOK</span>
                        </a>
                        @if(config('erp.enable_iccid', false))
                        <a href="{{ route('inventory.iccids') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('inventory.iccids*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('inventory.iccids*') ? 'bg-purple-400 ring-2 ring-purple-400/40' : 'bg-slate-600' }}"></span>
                                <span>Tracking Serial ICCID</span>
                            </div>
                            <span class="text-[9px] bg-purple-500/20 text-purple-400 px-1.5 py-0.5 rounded font-mono font-bold">ICCID</span>
                        </a>
                        @endif
                        @endcan
                    </div>
                </div>
                @endcanany

                <!-- Group: PENJUALAN (Collapsible Dropdown) -->
                @canany(['so.view', 'delivery.view', 'consignment.view'])
                <div class="space-y-1">
                    <button type="button" @click="toggle('sales')" 
                            :class="openMenus.sales ? 'bg-slate-800/90 text-white font-bold ring-1 ring-slate-700/60 shadow-xs' : 'text-slate-300 hover:bg-slate-800/50 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all select-none text-left focus:outline-none group">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="shopping-bag" :class="openMenus.sales ? 'text-rose-400' : 'text-slate-400 group-hover:text-slate-200'" class="w-4 h-4 transition-colors"></i>
                            <span class="font-bold">Penjualan Lapangan</span>
                        </div>
                        <span class="inline-flex items-center justify-center transition-transform duration-300 ease-in-out" :class="openMenus.sales ? 'rotate-90 text-rose-400' : 'text-slate-500 group-hover:text-slate-300'">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <!-- Sub-Menu (Tree View Indented) -->
                    <div x-show="openMenus.sales" x-collapse.duration.300ms class="ml-4 pl-3.5 my-1.5 space-y-1 border-l-2 border-slate-800">
                        @canany(['so.view', 'delivery.view'])
                        <a href="{{ route('sales.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('sales.index*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('sales.index*') ? 'bg-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-600' }}"></span>
                                <span>Sales Order & Delivery</span>
                            </div>
                            <span class="text-[9px] bg-amber-500/20 text-amber-400 px-1.5 py-0.5 rounded font-mono font-bold">SO-GD</span>
                        </a>
                        @endcanany
                        @can('consignment.view')
                        <a href="{{ route('sales.consignments') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('sales.consignments*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-teal-400 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('sales.consignments*') ? 'bg-teal-400 ring-2 ring-teal-400/40' : 'bg-slate-600' }}"></span>
                                <span>Konsinyasi</span>
                            </div>
                            <span class="text-[9px] bg-teal-500/20 text-teal-300 px-1.5 py-0.5 rounded font-mono font-bold">KN-RK</span>
                        </a>
                        @endcan
                        {{-- Hidden from sidebar per user request (masih bisa diakses via URL /sales/targets)
                        @can('so.view')
                        <a href="{{ route('sales.targets') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('sales.targets*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('sales.targets*') ? 'bg-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-600' }}"></span>
                                <span>Target & Komisi Sales</span>
                            </div>
                            <span class="text-[9px] bg-amber-500/20 text-amber-400 px-1.5 py-0.5 rounded font-mono font-bold">LEADERBOARD</span>
                        </a>
                        @endcan
                        --}}
                    </div>
                </div>
                @endcanany

                <!-- Group: KEUANGAN & KAS/BANK (Collapsible Dropdown) -->
                @canany(['finance.view', 'deposit.view'])
                <div class="space-y-1">
                    <button type="button" @click="toggle('finance')" 
                            :class="openMenus.finance ? 'bg-slate-800/90 text-white font-bold ring-1 ring-slate-700/60 shadow-xs' : 'text-slate-300 hover:bg-slate-800/50 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all select-none text-left focus:outline-none group">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="receipt" :class="openMenus.finance ? 'text-rose-400' : 'text-slate-400 group-hover:text-slate-200'" class="w-4 h-4 transition-colors"></i>
                            <span class="font-bold">Keuangan & Kas/Bank</span>
                        </div>
                        <span class="inline-flex items-center justify-center transition-transform duration-300 ease-in-out" :class="openMenus.finance ? 'rotate-90 text-rose-400' : 'text-slate-500 group-hover:text-slate-300'">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <!-- Sub-Menu (Tree View Indented) -->
                    <div x-show="openMenus.finance" x-collapse.duration.300ms class="ml-4 pl-3.5 my-1.5 space-y-1 border-l-2 border-slate-800">
                        @can('finance.view')
                        <a href="{{ route('finance.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('finance*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('finance*') ? 'bg-rose-400 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                                <span>Piutang & Kasir (TTK/BBM)</span>
                            </div>
                            <span class="text-[9px] bg-rose-500/20 text-rose-400 px-1.5 py-0.5 rounded font-mono font-bold">FINANCE</span>
                        </a>
                        @endcan
                        @can('deposit.view')
                        <a href="{{ route('sales.deposits') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('sales.deposits*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('sales.deposits*') ? 'bg-sky-400 ring-2 ring-sky-400/40' : 'bg-slate-600' }}"></span>
                                <span>Deposit</span>
                            </div>
                            <span class="text-[9px] bg-sky-500/20 text-sky-400 px-1.5 py-0.5 rounded font-mono font-bold">LA/FP</span>
                        </a>
                        @endcan
                    </div>
                </div>
                @endcanany

                <!-- Group: PUSAT LAPORAN & EKSPOR (Collapsible Dropdown) -->
                @canany(['reports.view', 'audit.view', 'devices.view'])
                <div class="space-y-1">
                    <button type="button" @click="toggle('reports')" 
                            :class="openMenus.reports ? 'bg-slate-800/90 text-white font-bold ring-1 ring-slate-700/60 shadow-xs' : 'text-slate-300 hover:bg-slate-800/50 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all select-none text-left focus:outline-none group">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="file-spreadsheet" :class="openMenus.reports ? 'text-rose-400' : 'text-slate-400 group-hover:text-slate-200'" class="w-4 h-4 transition-colors"></i>
                            <span class="font-bold">Pusat Laporan & Ekspor</span>
                        </div>
                        <span class="inline-flex items-center justify-center transition-transform duration-300 ease-in-out" :class="openMenus.reports ? 'rotate-90 text-rose-400' : 'text-slate-500 group-hover:text-slate-300'">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <!-- Sub-Menu (Tree View Indented) -->
                    <div x-show="openMenus.reports" x-collapse.duration.300ms class="ml-4 pl-3.5 my-1.5 space-y-1 border-l-2 border-slate-800">
                        @can('reports.view')
                        <a href="{{ route('reports.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('reports.index*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('reports.index*') ? 'bg-emerald-400 ring-2 ring-emerald-400/40' : 'bg-slate-600' }}"></span>
                                <span>Pusat Laporan Terpadu</span>
                            </div>
                            <span class="text-[9px] bg-emerald-500/20 text-emerald-400 px-1.5 py-0.5 rounded font-mono font-bold">REPORT</span>
                        </a>
                        @endcan
                        @can('audit.view')
                        <a href="{{ route('reports.audit') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('reports.audit*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('reports.audit*') ? 'bg-indigo-400 ring-2 ring-indigo-400/40' : 'bg-slate-600' }}"></span>
                                <span>Audit Trail & Aktivitas</span>
                            </div>
                            <span class="text-[9px] bg-indigo-500/20 text-indigo-400 px-1.5 py-0.5 rounded font-mono font-bold">AUDIT LOG</span>
                        </a>
                        @endcan
                        @can('devices.view')
                        <a href="{{ route('reports.devices') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('reports.devices*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('reports.devices*') ? 'bg-emerald-400 ring-2 ring-emerald-400/40' : 'bg-slate-600' }}"></span>
                                <span>Informasi Device</span>
                            </div>
                            <span class="text-[9px] bg-emerald-500/20 text-emerald-300 px-1.5 py-0.5 rounded font-mono font-bold">DEVICE</span>
                        </a>
                        @endcan
                        @if(\App\Services\DeviceSessionGuard::isItDev(Auth::user()))
                        <a href="{{ route('admin.app-releases.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('admin.app-releases*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.app-releases*') ? 'bg-rose-400 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                                <span>Rilis &amp; Update APK</span>
                            </div>
                            <span class="text-[9px] bg-rose-500/20 text-rose-300 px-1.5 py-0.5 rounded font-mono font-bold">IT-DEV</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endcanany

                <!-- Group: TRACKING & INFORMASI (Di-hide sesuai permintaan) -->
                {{-- 
                <div class="space-y-1">
                    <button type="button" @click="toggle('tracking')" 
                            :class="openMenus.tracking ? 'bg-slate-800/90 text-white font-bold ring-1 ring-slate-700/60 shadow-xs' : 'text-slate-300 hover:bg-slate-800/50 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all select-none text-left focus:outline-none group">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="map-pin" :class="openMenus.tracking ? 'text-rose-400' : 'text-slate-400 group-hover:text-slate-200'" class="w-4 h-4 transition-colors"></i>
                            <span class="font-bold">Tracking & Informasi</span>
                        </div>
                        <span class="inline-flex items-center justify-center transition-transform duration-300 ease-in-out" :class="openMenus.tracking ? 'rotate-90 text-rose-400' : 'text-slate-500 group-hover:text-slate-300'">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <!-- Sub-Menu (Tree View Indented) -->
                    <div x-show="openMenus.tracking" x-collapse.duration.300ms class="ml-4 pl-3.5 my-1.5 space-y-1 border-l-2 border-slate-800">
                        <a href="{{ route('tracking.locations') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('tracking.locations*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('tracking.locations*') ? 'bg-rose-500 ring-2 ring-rose-400/40' : 'bg-slate-600' }}"></span>
                                <span>Tracking Lokasi Sales (GPS)</span>
                            </div>
                            <span class="text-[9px] bg-rose-500/20 text-rose-400 px-1.5 py-0.5 rounded font-mono font-bold">LIVE MAP</span>
                        </a>
                        <a href="{{ route('tracking.pjp') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('tracking.pjp*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('tracking.pjp*') ? 'bg-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-600' }}"></span>
                                <span>Rencana Kunjungan (PJP)</span>
                            </div>
                            <span class="text-[9px] bg-amber-500/20 text-amber-400 px-1.5 py-0.5 rounded font-mono font-bold">CALL PLAN</span>
                        </a>
                        <a href="{{ route('tracking.devices') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('tracking.devices*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-rose-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white font-medium' }}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('tracking.devices*') ? 'bg-indigo-400 ring-2 ring-indigo-400/40' : 'bg-slate-600' }}"></span>
                                <span>Informasi Device Mobile</span>
                            </div>
                            <span class="text-[9px] bg-indigo-500/20 text-indigo-400 px-1.5 py-0.5 rounded font-mono font-bold">MDM</span>
                        </a>
                    </div>
                </div>
                --}}

                <!-- Menu Paling Bawah: MASTER UI SHOWCASE & TEST LAB (Di-hide sesuai permintaan) -->
                {{-- 
                <div class="pt-3 mt-3 border-t border-slate-800/80">
                    <a href="{{ route('ui.showcase') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs transition-all {{ request()->routeIs('ui.showcase*') ? 'bg-[#1E293B] text-white font-extrabold border-l-4 border-indigo-500 shadow-md ring-1 ring-white/10' : 'text-slate-400 hover:bg-slate-800/60 hover:text-white font-semibold' }}">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="layout-template" class="w-4 h-4 text-indigo-400"></i>
                            <span>Master UI Components</span>
                        </div>
                        <span class="text-[9px] bg-indigo-500/20 text-indigo-300 px-1.5 py-0.5 rounded font-mono font-bold">TEST LAB</span>
                    </a>
                </div>
                --}}
            </nav>

            <!-- Bottom User & Role Profile -->
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/70">
                <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-900 border border-slate-800">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-tr from-rose-600 via-red-500 to-amber-500 flex items-center justify-center text-white font-bold text-sm shadow-md">
                        {{ strtoupper(substr(Auth::user()->name ?? 'AD', 0, 2)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-white truncate">{{ Auth::user()->name ?? 'Administrator' }}</p>
                        <p class="text-[10px] text-rose-400 flex items-center gap-1 font-medium truncate">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                            <span class="truncate">{{ \App\Services\TerritoryScope::getActiveClusterName() }}</span>
                        </p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" data-no-loading>
                        @csrf
                        <button type="submit" title="Keluar dari Sistem (Logout)" class="text-slate-400 hover:text-rose-400 p-1.5 rounded-lg hover:bg-slate-800 transition cursor-pointer">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div data-vd-canvas class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-50">
            @php
                $hostNow = strtolower((string) request()->getHost());
                $isStagingWeb = $hostNow === '103.163.139.69'
                    || (app()->environment('staging') && !str_contains($hostNow, 'wahanaputrayudha'));
            @endphp
            @if($isStagingWeb)
                <div class="bg-amber-500 text-slate-950 px-4 py-2 text-xs font-extrabold flex flex-wrap items-center justify-between gap-2 shadow-xs z-50">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-slate-950 text-amber-300 text-[10px] font-mono tracking-wider">STAGING</span>
                        <span>MODE STAGING / UJI COBA ({{ request()->getHost() }}) &mdash; Data di server ini BUKAN data Production resmi.</span>
                    </div>
                    <a href="https://velo.wahanaputrayudha.my.id"
                       class="px-3 py-1 rounded-lg bg-slate-950 hover:bg-slate-800 text-white text-[11px] font-bold transition">
                        Pindah ke Production &rarr;
                    </a>
                </div>
            @endif

            <!-- Topbar Header -->
            <header class="h-20 bg-white border-b border-slate-200/80 px-6 flex items-center justify-between sticky top-0 z-40 shadow-sm">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-slate-500 hover:text-slate-900 p-2 rounded-lg hover:bg-slate-100">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                    <div id="vd-header-title">
                        <h1 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                            {{ $headerTitle ?? 'Dashboard Operasional' }}
                            @if(isset($badge))
                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-600 border border-rose-200">
                                    {{ $badge }}
                                </span>
                            @endif
                        </h1>
                        <p class="text-[11px] text-slate-500 font-medium hidden sm:block">Enterprise Telco Distribution Management System</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @php
                        $accessibleClusters = \App\Services\TerritoryScope::getUserAccessibleClusters();
                        $activeClusterId = session('active_cluster_id');
                    @endphp

                    <!-- Cluster Scope Switcher (Dinamis Sesuai Mapping Wilayah User) -->
                    @if($accessibleClusters->count() > 1)
                        <form method="POST" action="{{ route('switch-cluster') }}" data-vd-cluster class="flex items-center gap-1.5 bg-slate-900 text-white p-1 rounded-xl border border-slate-700/90 text-xs shadow-sm" data-no-loading>
                            @csrf
                            <span class="text-rose-400 text-[10px] pl-2 pr-1 font-bold font-mono uppercase flex items-center gap-1">
                                <i data-lucide="network" class="w-3.5 h-3.5 text-rose-500"></i>
                                <span class="hidden sm:inline">Cluster:</span>
                            </span>
                            <select name="cluster_id" onchange="this.form.submit()" class="text-xs font-bold bg-slate-800 hover:bg-slate-750 text-white border-none rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-rose-500 cursor-pointer max-w-[180px] sm:max-w-[260px] truncate transition-colors">
                                <option value="all" {{ (empty($activeClusterId) || $activeClusterId === 'all') ? 'selected' : '' }}>
                                    🌐 SEMUA CLUSTER ({{ $accessibleClusters->count() }} CLUSTER)
                                </option>
                                @foreach($accessibleClusters as $c)
                                    <option value="{{ $c->id }}" {{ $activeClusterId == $c->id ? 'selected' : '' }}>
                                        🏢 {{ $c->name }} ({{ $c->area_name }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @elseif($accessibleClusters->count() === 1)
                        @php $singleC = $accessibleClusters->first(); @endphp
                        <div data-vd-cluster class="flex items-center gap-2 bg-slate-900 border border-slate-700/80 text-white px-3 py-1.5 rounded-xl text-xs font-bold shadow-xs">
                            <i data-lucide="network" class="w-3.5 h-3.5 text-rose-400"></i>
                            <span class="text-slate-400 text-[11px]">Cluster:</span>
                            <span class="text-white">{{ $singleC->name }}</span>
                        </div>
                    @endif

                    <!-- Theme Switcher (Opsi 1: Topbar Kanan) -->
                    <div class="relative"
                         x-data="{
                             themeOpen: false,
                             currentTheme: document.documentElement.getAttribute('data-vd-theme') || 'original',
                             themes: [
                                 { key: 'original', label: 'Original', desc: 'Slate Dark', dot: '#0F172A', ring: '#E11D48' },
                                 { key: 'burgundy', label: 'Burgundy', desc: 'Deep Maroon', dot: '#7A0E2C', ring: '#B81D46' },
                                 { key: 'soft-burgundy', label: 'Soft Burgundy', desc: 'Warm Wine', dot: '#6E2B3E', ring: '#94435A' },
                                 { key: 'emerald', label: 'Emerald', desc: 'Forest Green', dot: '#065F46', ring: '#10B981' },
                                 { key: 'navy', label: 'Navy', desc: 'Royal Blue', dot: '#0E2A4D', ring: '#1D63D8' },
                                 { key: 'teal', label: 'Ocean Teal', desc: 'Fresh Cyan', dot: '#0E666B', ring: '#14B8A6' },
                                 { key: 'plum', label: 'Royal Plum', desc: 'Imperial Violet', dot: '#581C87', ring: '#9333EA' },
                                 { key: 'indigo', label: 'Midnight Indigo', desc: 'Modern Cobalt', dot: '#312E81', ring: '#6366F1' },
                                 { key: 'espresso', label: 'Warm Espresso', desc: 'Luxury Bronze', dot: '#633924', ring: '#D97706' },
                                 { key: 'obsidian', label: 'Obsidian Gold', desc: 'Carbon & Gold', dot: '#18181B', ring: '#CA8A04' }
                             ],
                             pickTheme(key, evt) {
                                 if (key === this.currentTheme) {
                                     this.themeOpen = false;
                                     return;
                                 }
                                 const apply = () => {
                                     this.currentTheme = key;
                                     if (key === 'original') {
                                         document.documentElement.removeAttribute('data-vd-theme');
                                     } else {
                                         document.documentElement.setAttribute('data-vd-theme', key);
                                     }
                                     try { localStorage.setItem('vd-theme', key); } catch (e) {}
                                     this.themeOpen = false;
                                 };

                                 const rm = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
                                 if (rm || typeof document.startViewTransition !== 'function') {
                                     apply();
                                     return;
                                 }

                                 let x = evt && evt.clientX ? evt.clientX : window.innerWidth - 96;
                                 let y = evt && evt.clientY ? evt.clientY : 40;
                                 if ((!evt || (!evt.clientX && !evt.clientY)) && evt && evt.currentTarget) {
                                     const r = evt.currentTarget.getBoundingClientRect();
                                     x = r.left + r.width / 2;
                                     y = r.top + r.height / 2;
                                 }
                                 const maxR = Math.hypot(
                                     Math.max(x, window.innerWidth - x),
                                     Math.max(y, window.innerHeight - y)
                                 );

                                 const foundTheme = this.themes.find(t => t.key === key);
                                 const ringColor = foundTheme ? foundTheme.ring : '#F47292';

                                 const oldRing = document.getElementById('vd-theme-ring');
                                 if (oldRing && oldRing.parentNode) { oldRing.parentNode.removeChild(oldRing); }

                                 // Ukuran cincin berlubang 100% di dalam viewport agar snapshot View Transition tidak terpotong
                                 const baseSize = Math.max(220, Math.min(480, Math.floor(Math.min(window.innerWidth, window.innerHeight) - 48)));
                                 const half = baseSize / 2;
                                 const endScale = (maxR / half).toFixed(4);
                                 const tx = (x - half).toFixed(1);
                                 const ty = (y - half).toFixed(1);

                                 const ring = document.createElement('div');
                                 ring.id = 'vd-theme-ring';
                                 ring.setAttribute('aria-hidden', 'true');
                                 ring.style.cssText =
                                     'position:fixed;left:0;top:0;pointer-events:none;border-radius:50%;background:transparent;' +
                                     'width:' + baseSize + 'px;height:' + baseSize + 'px;' +
                                     'border:2.5px solid ' + ringColor + ';' +
                                     'box-shadow:0 0 18px ' + ringColor + ',inset 0 0 14px ' + ringColor + ';' +
                                     'view-transition-name:vd-theme-ring;';

                                 try {
                                     const vt = document.startViewTransition(() => {
                                         apply();
                                         document.body.appendChild(ring);
                                     });
                                     const duration = 1180;
                                     const easing = 'cubic-bezier(0.4, 0, 0.2, 1)';
                                     let hideTimer = null;
                                     vt.ready.then(() => {
                                         document.documentElement.animate(
                                             {
                                                 clipPath: [
                                                     `circle(0px at ${x}px ${y}px)`,
                                                     `circle(${maxR}px at ${x}px ${y}px)`
                                                 ]
                                             },
                                             {
                                                 duration,
                                                 easing,
                                                 fill: 'forwards',
                                                 pseudoElement: '::view-transition-new(root)'
                                             }
                                         );
                                         document.documentElement.animate(
                                             {
                                                 transform: [
                                                     `translate(${tx}px, ${ty}px) scale(0.01)`,
                                                     `translate(${tx}px, ${ty}px) scale(${endScale})`
                                                 ]
                                             },
                                             {
                                                 duration,
                                                 easing,
                                                 fill: 'forwards',
                                                 pseudoElement: '::view-transition-group(vd-theme-ring)'
                                             }
                                         );
                                         document.documentElement.animate(
                                             [
                                                 { opacity: 1, offset: 0 },
                                                 { opacity: 0.92, offset: 0.72 },
                                                 { opacity: 0, offset: 0.92 },
                                                 { opacity: 0, offset: 1 }
                                             ],
                                             {
                                                 duration,
                                                 easing: 'linear',
                                                 fill: 'forwards',
                                                 pseudoElement: '::view-transition-new(vd-theme-ring)'
                                             }
                                         );
                                         // Sembunyikan elemen DOM asli setelah ring selesai memudar (92%), tepat sebelum View Transition berakhir agar nol kedipan di kiri atas
                                         hideTimer = setTimeout(() => {
                                             ring.style.visibility = 'hidden';
                                             ring.style.opacity = '0';
                                         }, Math.round(duration * 0.93));
                                     });
                                     vt.finished.finally(() => {
                                         if (hideTimer) { clearTimeout(hideTimer); }
                                         if (ring.parentNode) { ring.parentNode.removeChild(ring); }
                                     });
                                 } catch (e) {
                                     if (ring.parentNode) { ring.parentNode.removeChild(ring); }
                                     apply();
                                 }
                             },
                             activeDot() {
                                 const found = this.themes.find(t => t.key === this.currentTheme);
                                 return found ? found.dot : '#0F172A';
                             }
                         }"
                         @keydown.escape.window="themeOpen = false">
                        <button type="button"
                                @click="themeOpen = !themeOpen"
                                title="Ganti Tema Warna"
                                class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200/80 flex items-center justify-center text-slate-600 transition-colors relative cursor-pointer">
                            <i data-lucide="palette" class="w-5 h-5"></i>
                            <span class="absolute bottom-1.5 right-1.5 w-2.5 h-2.5 rounded-full ring-2 ring-white"
                                  :style="'background:' + activeDot()"></span>
                        </button>

                        <div x-show="themeOpen"
                             x-cloak
                             @click.outside="themeOpen = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 mt-2.5 w-80 bg-white rounded-2xl border border-slate-200/90 shadow-xl py-2 z-50 overflow-hidden">
                            <div class="px-3.5 py-2 border-b border-slate-100 flex items-center justify-between">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Tema Warna</p>
                                <span class="text-[10px] font-bold text-slate-400">10 Pilihan</span>
                            </div>
                            <div class="p-2 grid grid-cols-2 gap-1">
                                <template x-for="t in themes" :key="t.key">
                                    <button type="button"
                                            @click="pickTheme(t.key, $event)"
                                            :class="currentTheme === t.key ? 'bg-slate-100/95 text-slate-900 ring-1 ring-slate-200' : 'text-slate-700 hover:bg-slate-50'"
                                            class="w-full flex items-center justify-between px-2 py-2 rounded-xl text-left transition cursor-pointer">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <span class="w-4 h-4 rounded-full shadow-inner shrink-0 ring-2 ring-offset-1"
                                                  :style="'background:' + t.dot + '; --tw-ring-color:' + (currentTheme === t.key ? t.ring : 'transparent')"></span>
                                            <span class="min-w-0">
                                                <span class="block text-[11.5px] font-bold leading-tight truncate" x-text="t.label"></span>
                                                <span class="block text-[9.5px] text-slate-400 font-medium truncate" x-text="t.desc"></span>
                                            </span>
                                        </span>
                                        <span x-show="currentTheme === t.key"
                                              class="w-3.5 h-3.5 rounded-full flex items-center justify-center text-white text-[9px] font-bold shrink-0"
                                              :style="'background:' + t.dot">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Notification Pill -->
                    <div class="relative">
                        <button class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200/80 flex items-center justify-center text-slate-600 transition-colors relative">
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-white animate-pulse"></span>
                        </button>
                    </div>

                    <!-- Profile Dropdown (Pojok Kanan Atas, Samping Lonceng) -->
                    @php
                        $navUser = auth()->user();
                        $navInitials = collect(explode(' ', trim($navUser->name ?? 'US')))
                            ->filter()
                            ->take(2)
                            ->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))
                            ->implode('');
                        $navRoleName = $navUser && $navUser->role_id
                            ? (\Illuminate\Support\Facades\DB::table('roles')->where('id', $navUser->role_id)->value('name') ?? 'Staff')
                            : 'Staff';
                    @endphp
                    <div class="relative" x-data="{ profileOpen: false }" @keydown.escape.window="profileOpen = false">
                        <button type="button"
                                @click="profileOpen = !profileOpen"
                                title="Profil Akun & Pengaturan"
                                data-vd-avatar
                                class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#8A1538] to-[#650D2B] hover:opacity-95 text-white flex items-center justify-center font-extrabold text-xs shadow-sm ring-2 ring-rose-100 transition-all cursor-pointer">
                            {{ $navInitials ?: 'US' }}
                        </button>

                        <div x-show="profileOpen"
                             x-cloak
                             @click.outside="profileOpen = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 mt-2.5 w-60 bg-white rounded-2xl border border-slate-200/90 shadow-xl py-2 z-50 overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/70">
                                <p class="text-xs font-extrabold text-slate-900 truncate">{{ $navUser->name ?? 'Pengguna' }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $navUser->email ?? '' }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-[#8A1538] border border-rose-200/70">
                                    {{ $navRoleName }}
                                </span>
                            </div>

                            <div class="py-1">
                                <a href="{{ route('profile.show') }}"
                                   class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 hover:text-[#8A1538] transition">
                                    <i data-lucide="user-circle-2" class="w-4 h-4 text-slate-400"></i>
                                    <span>Lihat Profil</span>
                                </a>
                                <a href="{{ route('profile.show') }}#ganti-password"
                                   class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 hover:text-[#8A1538] transition">
                                    <i data-lucide="key-round" class="w-4 h-4 text-slate-400"></i>
                                    <span>Ganti Password</span>
                                </a>
                            </div>

                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('logout') }}" data-no-loading>
                                    @csrf
                                    <button type="submit"
                                            class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer text-left">
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Keluar (Logout)</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Body -->
            <main id="vd-main-content" class="flex-1 overflow-y-auto p-6 md:p-8">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- FLOATING AI ASSISTANT (NISA - VIRTUAL ERP OPERATIONS COPILOT) -->
    <!-- ============================================================ -->
    @if(false) {{-- Sementara di-hide sesuai permintaan; ubah ke @if(true) untuk mengaktifkan kembali --}}
    <div x-data="aiAssistantWidget()" class="fixed bottom-6 right-6 z-50 flex flex-col items-end">
        
        <!-- Jendela Chat Popover AI -->
        <div x-show="isOpen" 
             x-cloak 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-8 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-8 scale-95"
             class="w-[370px] sm:w-[410px] h-[540px] max-h-[85vh] bg-white rounded-3xl shadow-2xl border border-slate-200/90 flex flex-col overflow-hidden mb-3.5 backdrop-blur-md">
            
            <!-- Header Chat Widget -->
            <div class="px-4 py-3.5 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white flex items-center justify-between border-b border-slate-800 shadow-sm shrink-0">
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <img src="{{ asset('images/avatar.jpeg') }}" 
                             alt="Nisa AI Assistant" 
                             class="w-11 h-11 rounded-full object-cover border-2 border-rose-400 shadow-md bg-white">
                        <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-400 border-2 border-slate-900 animate-pulse"></span>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <h4 class="font-extrabold text-sm text-white tracking-tight">Nisa</h4>
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-gradient-to-r from-rose-500 to-pink-500 text-white uppercase tracking-wider">
                                AI Copilot
                            </span>
                        </div>
                        <p class="text-[10px] text-slate-300 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            <span>Virtual Operations Assistant &bull; PT WPY</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1 text-slate-400">
                    <button type="button" @click="clearChat()" title="Bersihkan Percakapan" class="p-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition-colors">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </button>
                    <button type="button" @click="isOpen = false" title="Tutup Chat" class="p-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition-colors">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Body Percakapan (Scrollable) -->
            <div id="aiChatMessagesBox" class="flex-1 p-4 overflow-y-auto space-y-3.5 bg-slate-50/80 text-xs">
                
                <!-- Pesan Sambutan Awal dari Nisa -->
                <div class="flex items-start gap-2.5">
                    <img src="{{ asset('images/avatar.jpeg') }}" 
                         alt="Nisa" 
                         class="w-8 h-8 rounded-full object-cover border border-rose-300 shrink-0 mt-0.5 shadow-xs bg-white">
                    <div class="bg-white border border-slate-200 p-3.5 rounded-2xl rounded-tl-xs shadow-xs text-slate-800 max-w-[85%] leading-relaxed">
                        <p class="font-semibold text-slate-900 mb-1">Halo! Saya <span class="text-rose-600 font-extrabold">Nisa</span> 👋</p>
                        <p class="text-[11px] text-slate-600">
                            Asisten pintar ERP Distribusi. Butuh info penjualan sales, stok gudang, piutang toko, kas belum setor, atau tracking GPS? Tanyakan saja ya!
                        </p>
                    </div>
                </div>

                <!-- Quick Prompt Pills (Pertanyaan Cepat) -->
                <div class="pt-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-2 px-1">
                        Pertanyaan Cepat Rekomendasi:
                    </span>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" 
                                @click="askQuick('Siapa sales dengan omzet tertinggi hari ini?')"
                                class="px-2.5 py-1.5 bg-white hover:bg-rose-50 text-slate-700 hover:text-rose-700 font-bold rounded-xl border border-slate-200 hover:border-rose-300 shadow-xs text-[11px] flex items-center gap-1.5 transition-all text-left">
                            <span>🏆 Top Sales Leaderboard</span>
                        </button>
                        <button type="button" 
                                @click="askQuick('Berapa sisa stok barang di gudang saat ini?')"
                                class="px-2.5 py-1.5 bg-white hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 font-bold rounded-xl border border-slate-200 hover:border-indigo-300 shadow-xs text-[11px] flex items-center gap-1.5 transition-all text-left">
                            <span>📦 Cek Stok Gudang</span>
                        </button>
                        <button type="button" 
                                @click="askQuick('Toko mana saja yang piutangnya belum lunas?')"
                                class="px-2.5 py-1.5 bg-white hover:bg-amber-50 text-slate-700 hover:text-amber-800 font-bold rounded-xl border border-slate-200 hover:border-amber-300 shadow-xs text-[11px] flex items-center gap-1.5 transition-all text-left">
                            <span>💰 Piutang Toko (AR)</span>
                        </button>
                        <button type="button" 
                                @click="askQuick('Ada berapa uang kasir yang belum disetor ke bank (BBM)?')"
                                class="px-2.5 py-1.5 bg-white hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 font-bold rounded-xl border border-slate-200 hover:border-emerald-300 shadow-xs text-[11px] flex items-center gap-1.5 transition-all text-left">
                            <span>🏦 Kasir Belum Setor (BBM)</span>
                        </button>
                        <button type="button" 
                                @click="askQuick('Bagaimana status live tracking sales di lapangan?')"
                                class="px-2.5 py-1.5 bg-white hover:bg-purple-50 text-slate-700 hover:text-purple-800 font-bold rounded-xl border border-slate-200 hover:border-purple-300 shadow-xs text-[11px] flex items-center gap-1.5 transition-all text-left">
                            <span>📍 Tracking GPS Sales</span>
                        </button>
                        <button type="button" 
                                @click="askQuick('Jelaskan alur TTK Tunai ke BBM Tunai')"
                                class="px-2.5 py-1.5 bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-800 font-bold rounded-xl border border-slate-200 hover:border-blue-300 shadow-xs text-[11px] flex items-center gap-1.5 transition-all text-left">
                            <span>ℹ️ Alur TTK ke BBM</span>
                        </button>
                    </div>
                </div>

                <!-- Loop Pesan Percakapan -->
                <template x-for="(msg, index) in messages" :key="index">
                    <div>
                        <!-- Pesan User (Kanan) -->
                        <template x-if="msg.sender === 'user'">
                            <div class="flex justify-end mb-2">
                                <div class="bg-gradient-to-r from-rose-600 to-indigo-600 text-white p-3 rounded-2xl rounded-tr-xs shadow-xs max-w-[85%] leading-relaxed font-medium">
                                    <p x-text="msg.text" class="text-[11.5px]"></p>
                                    <span class="block text-right text-[9px] text-white/70 mt-1" x-text="msg.time"></span>
                                </div>
                            </div>
                        </template>

                        <!-- Pesan Nisa (Kiri) -->
                        <template x-if="msg.sender === 'nisa'">
                            <div class="flex items-start gap-2.5 mb-2">
                                <img src="{{ asset('images/avatar.jpeg') }}" 
                                     alt="Nisa" 
                                     class="w-8 h-8 rounded-full object-cover border border-rose-300 shrink-0 mt-0.5 shadow-xs bg-white">
                                <div class="bg-white border border-slate-200 p-3.5 rounded-2xl rounded-tl-xs shadow-xs text-slate-800 max-w-[85%] leading-relaxed">
                                    <div class="text-[11.5px] space-y-1.5 whitespace-pre-line" x-html="formatMessage(msg.text)"></div>
                                    <span class="block text-right text-[9px] text-slate-400 mt-1" x-text="msg.time"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Animasi Nisa Sedang Mengetik -->
                <div x-show="isTyping" x-cloak class="flex items-start gap-2.5">
                    <img src="{{ asset('images/avatar.jpeg') }}" 
                         alt="Nisa" 
                         class="w-8 h-8 rounded-full object-cover border border-rose-300 shrink-0 mt-0.5 shadow-xs bg-white">
                    <div class="bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl rounded-tl-xs shadow-xs flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-rose-500 animate-bounce"></span>
                        <span class="w-2 h-2 rounded-full bg-indigo-500 animate-bounce" style="animation-delay: 0.15s"></span>
                        <span class="w-2 h-2 rounded-full bg-purple-500 animate-bounce" style="animation-delay: 0.3s"></span>
                        <span class="text-[10px] text-slate-400 ml-1 font-semibold">Nisa sedang berpikir...</span>
                    </div>
                </div>

            </div>

            <!-- Footer Input Chat -->
            <div class="p-3 bg-white border-t border-slate-200/90 shrink-0">
                <div class="flex items-center gap-2">
                    <input type="text" 
                           x-model="inputQuery"
                           @keydown.enter.prevent="sendMessage()"
                           placeholder="Ketik pertanyaan untuk Nisa..." 
                           class="flex-1 bg-slate-100 hover:bg-slate-50 focus:bg-white border border-slate-200 focus:border-rose-500 rounded-xl px-3.5 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-500/20 font-medium transition-all">
                    <button type="button" 
                            @click="sendMessage()"
                            :disabled="!inputQuery.trim() || isTyping"
                            class="w-9 h-9 rounded-xl bg-gradient-to-tr from-rose-600 via-pink-600 to-indigo-600 hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed text-white flex items-center justify-center shadow-md transition-all shrink-0">
                        <i data-lucide="send" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="mt-1.5 flex items-center justify-between text-[10px] text-slate-400 px-1">
                    <span>✨ AI Virtual Copilot</span>
                    <span class="font-mono">Distribution Management</span>
                </div>
            </div>
        </div>

        <!-- Floating Button (FAB) & Greeting Badge -->
        <div class="flex items-center gap-3">
            <!-- Greeting Tooltip Pill -->
            <div x-show="showGreeting && !isOpen" 
                 x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-x-4"
                 x-transition:enter-end="opacity-100 translate-x-0"
                 class="bg-white/95 border border-slate-200/80 py-1.5 px-3 rounded-2xl shadow-xl flex items-center gap-2 text-xs font-bold text-slate-800 backdrop-blur-sm cursor-pointer hover:bg-slate-50 transition-all"
                 @click="isOpen = true; showGreeting = false;">
                <span class="flex h-2 w-2 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                </span>
                <span>Tanya Nisa (AI Copilot) ✨</span>
                <button type="button" @click.stop="showGreeting = false" class="text-slate-400 hover:text-slate-600 ml-1">
                    <i data-lucide="x" class="w-3 h-3"></i>
                </button>
            </div>

            <!-- Tombol Utama Bulat (FAB) -->
            <button type="button" 
                    @click="isOpen = !isOpen; showGreeting = false; $nextTick(() => lucide.createIcons());"
                    class="w-14 h-14 rounded-full bg-gradient-to-tr from-rose-600 via-purple-600 to-indigo-600 p-0.5 text-white shadow-2xl hover:scale-105 active:scale-95 transition-all relative flex items-center justify-center group focus:outline-none focus:ring-4 focus:ring-rose-500/30">
                <div class="w-full h-full rounded-full overflow-hidden relative border-2 border-white/90 bg-white">
                    <img src="{{ asset('images/avatar.jpeg') }}" 
                         alt="Nisa AI Assistant" 
                         class="w-full h-full object-cover">
                </div>
                <!-- Status Dot Hijau Online -->
                <span class="absolute bottom-0 right-0 w-4 h-4 rounded-full bg-emerald-500 border-2 border-white shadow-sm flex items-center justify-center">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                </span>
            </button>
        </div>

    </div>
    @endif

    <!-- Initialize Lucide Icons & Global App State -->
    <script>
        function globalApp() {
            return {
                sidebarOpen: false,
                activeRole: 'Super Admin',
                isLoading: false,
                loadingTitle: 'Memproses Transaksi...',
                loadingSubtitle: 'Sedang memvalidasi stok & menerbitkan dokumen...',
                loadingDocType: '',
                toast: {
                    show: false,
                    message: '',
                    type: 'success',
                    title: 'Berhasil'
                },

                showLoading(title = 'Memproses Permintaan...', subtitle = 'Sedang sinkronisasi database ERP...', docType = '') {
                    this.loadingTitle = title;
                    this.loadingSubtitle = subtitle;
                    this.loadingDocType = docType;
                    this.isLoading = true;
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                hideLoading() {
                    this.isLoading = false;
                },

                showToast(message, type = 'success', title = 'Berhasil') {
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.title = title;
                    this.toast.show = true;
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                    setTimeout(() => {
                        this.toast.show = false;
                    }, 5500);
                },

                initApp() {
                    @if(session('success'))
                        this.showToast(@json(session('success')), 'success', 'Operasi Berhasil');
                    @endif
                    @if(session('error'))
                        this.showToast(@json(session('error')), 'error', 'Perhatian');
                    @endif
                    @if(isset($errors) && $errors->any())
                        this.showToast(@json($errors->first()), 'error', 'Gagal Menyimpan');
                    @endif

                    // Otomatis intercept semua form submit untuk menampilkan loading modern (kecuali chat AI, no-loading, atau yang dibatalkan)
                    document.addEventListener('submit', (e) => {
                        if (e.defaultPrevented) return;
                        const form = e.target;
                        if (form && form.tagName && form.tagName.toLowerCase() === 'form') {
                            if (form.closest('[x-data*="aiAssistantWidget"]') || form.hasAttribute('data-no-loading')) {
                                return;
                            }
                            if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== 'true') {
                                return;
                            }
                            const customTitle = form.getAttribute('data-loading-title') || 'Memproses Transaksi...';
                            const customSub = form.getAttribute('data-loading-sub') || 'Menyimpan perubahan ke database ERP & menerbitkan dokumen...';
                            const docType = form.getAttribute('data-doctype') || '';
                            this.showLoading(customTitle, customSub, docType);
                        }
                    });
                }
            }
        }

        // Window Helper Functions
        window.showLoading = function(title, subtitle, docType) {
            if (window.Alpine && document.body._x_dataStack) {
                Alpine.$data(document.body).showLoading(title, subtitle, docType);
                return;
            }
            window.dispatchEvent(new CustomEvent('show-global-loading', { 
                detail: { title, subtitle, docType } 
            }));
        };

        window.hideLoading = function() {
            if (window.Alpine && document.body._x_dataStack) {
                Alpine.$data(document.body).hideLoading();
                return;
            }
            window.dispatchEvent(new CustomEvent('hide-global-loading'));
        };

        window.showToast = function(message, type = 'success', title = 'Berhasil') {
            window.dispatchEvent(new CustomEvent('show-global-toast', { 
                detail: { message, type, title } 
            }));
        };

        // Universal Master Switch Toggle Status (ACTIVE <-> INACTIVE / 00 <-> 99)
        window.toggleMasterStatus = async function(entity, id, name, btnEl) {
            if (!btnEl || btnEl.disabled) return;
            
            btnEl.disabled = true;
            btnEl.classList.add('opacity-60', 'cursor-wait');
            
            const knobEl = btnEl.querySelector('[data-toggle-knob]');
            const labelEl = btnEl.parentElement ? btnEl.parentElement.querySelector('[data-toggle-label]') : null;

            try {
                const response = await fetch('{{ route('master.toggle-status') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ entity: entity, id: id })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    const finalActive = data.is_active;
                    btnEl.setAttribute('aria-checked', finalActive ? 'true' : 'false');
                    
                    if (finalActive) {
                        btnEl.classList.remove('bg-slate-300');
                        btnEl.classList.add('bg-emerald-500');
                        if (knobEl) {
                            knobEl.classList.remove('translate-x-0');
                            knobEl.classList.add('translate-x-4');
                        }
                        if (labelEl) {
                            labelEl.textContent = 'AKTIF';
                            labelEl.classList.remove('text-slate-400');
                            labelEl.classList.add('text-emerald-700');
                        }
                        btnEl.setAttribute('title', 'Klik untuk Menonaktifkan (Jadikan 99/INACTIVE)');
                    } else {
                        btnEl.classList.remove('bg-emerald-500');
                        btnEl.classList.add('bg-slate-300');
                        if (knobEl) {
                            knobEl.classList.remove('translate-x-4');
                            knobEl.classList.add('translate-x-0');
                        }
                        if (labelEl) {
                            labelEl.textContent = 'NONAKTIF';
                            labelEl.classList.remove('text-emerald-700');
                            labelEl.classList.add('text-slate-400');
                        }
                        btnEl.setAttribute('title', 'Klik untuk Mengaktifkan (Jadikan 00/ACTIVE)');
                    }

                    window.showToast(
                        data.message || `Status berhasil diubah menjadi ${finalActive ? 'AKTIF' : 'NON-AKTIF'}`,
                        finalActive ? 'success' : 'error',
                        finalActive ? 'Status Aktif (00)' : 'Status Non-Aktif (99)'
                    );
                } else {
                    throw new Error(data.message || 'Gagal mengubah status di server.');
                }
            } catch (err) {
                console.error('Toggle status error:', err);
                window.showToast(err.message || 'Terjadi kesalahan sistem saat memperbarui status.', 'error', 'Gagal Memperbarui');
            } finally {
                btnEl.disabled = false;
                btnEl.classList.remove('opacity-60', 'cursor-wait');
            }
        };

        document.addEventListener("DOMContentLoaded", function() {
            lucide.createIcons();
        });

        // ============================================
        // ALPINE JS COMPONENT: NISA AI ASSISTANT WIDGET
        // ============================================
        function aiAssistantWidget() {
            return {
                isOpen: false,
                showGreeting: true,
                isTyping: false,
                inputQuery: '',
                messages: [],

                init() {
                    setTimeout(() => {
                        this.showGreeting = false;
                    }, 12000);
                },

                askQuick(query) {
                    this.inputQuery = query;
                    this.sendMessage();
                },

                clearChat() {
                    this.messages = [];
                },

                scrollToBottom() {
                    this.$nextTick(() => {
                        const box = document.getElementById('aiChatMessagesBox');
                        if (box) {
                            box.scrollTop = box.scrollHeight;
                        }
                    });
                },

                formatMessage(text) {
                    if (!text) return '';
                    return text
                        .replace(/\*\*(.*?)\*\*/g, '<strong class="font-extrabold text-slate-900">$1</strong>')
                        .replace(/\n/g, '<br>');
                },

                async sendMessage() {
                    const text = this.inputQuery.trim();
                    if (!text || this.isTyping) return;

                    const now = new Date();
                    const timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');

                    // 1. Tambahkan pesan user
                    this.messages.push({
                        sender: 'user',
                        text: text,
                        time: timeStr
                    });

                    this.inputQuery = '';
                    this.isTyping = true;
                    this.scrollToBottom();

                    try {
                        const response = await fetch('{{ route('ai.chat') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ message: text })
                        });

                        const data = await response.json();
                        
                        setTimeout(() => {
                            this.isTyping = false;
                            this.messages.push({
                                sender: 'nisa',
                                text: data.reply || 'Maaf, saya belum memahami pertanyaan tersebut. Bisa tanyakan hal lain seputar operasional ERP?',
                                time: data.timestamp || timeStr
                            });
                            this.scrollToBottom();
                            this.$nextTick(() => {
                                lucide.createIcons();
                            });
                        }, 400);

                    } catch (error) {
                        this.isTyping = false;
                        this.messages.push({
                            sender: 'nisa',
                            text: 'Maaf, terjadi kendala saat menghubungkan ke asisten AI. Silakan coba lagi sebentar ya.',
                            time: timeStr
                        });
                        this.scrollToBottom();
                    }
                }
            }
        }

        // Live Polling Badge Notifikasi Approval Center (Real-Time tanpa refresh)
        function approvalBadgeApp() {
            return {
                pendingCount: 0,
                intervalTimer: null,
                initBadge() {
                    this.fetchCount();
                    // Poll otomatis setiap 30 detik
                    this.intervalTimer = setInterval(() => {
                        this.fetchCount();
                    }, 30000);
                },
                async fetchCount() {
                    try {
                        const res = await fetch('{{ route('approvals.pending-count') }}', {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.pendingCount = data.count || 0;
                        }
                    } catch (e) {
                        // ignore network glitch
                    }
                }
            }
        }
    </script>
    @stack('scripts')
    <script>
        // Auto-highlight seluruh baris tabel dokumen yang berstatus VOID di semua menu (PO, GR, SO, GD, AR, SM, TTK, BBM, Deposit, SA, Repack)
        (function () {
            const VOID_LABELS = new Set(['VOID', 'DIBATALKAN', 'DIBATALKAN (VOID)', 'CANCELLED', 'VOIDED']);

            function markVoidRows(root) {
                const rows = (root || document).querySelectorAll('tbody tr');
                rows.forEach((tr) => {
                    // Lewati baris sub-detail expandable (biasanya 1 td dengan colspan besar)
                    const tds = tr.children;
                    if (!tds || tds.length <= 1) {
                        tr.classList.remove('vd-row-void');
                        return;
                    }

                    let matchedBadge = null;
                    const spans = tr.querySelectorAll('span');
                    for (let i = 0; i < spans.length; i++) {
                        const sp = spans[i];
                        // Abaikan span di dalam tombol/form aksi (seperti tombol "Void")
                        if (sp.closest('button, a, form')) continue;
                        // Abaikan span yang masih punya child element
                        if (sp.children.length > 0) continue;
                        const txt = (sp.textContent || '').trim().toUpperCase();
                        if (VOID_LABELS.has(txt)) {
                            matchedBadge = sp;
                            break;
                        }
                    }

                    if (matchedBadge) {
                        tr.classList.add('vd-row-void');
                        matchedBadge.classList.add('vd-void-badge');
                        const badgeTd = matchedBadge.closest('td');
                        if (badgeTd) badgeTd.classList.add('vd-no-strike');
                        // Kolom aksi (yang berisi button/form) jangan dicoret
                        for (let j = 0; j < tds.length; j++) {
                            if (tds[j].querySelector('button, form, a')) {
                                tds[j].classList.add('vd-no-strike');
                            }
                        }
                        // Sisipkan pill kecil [VOID] di kolom nomor dokumen (kolom teks pertama) agar langsung terlihat dari kiri
                        if (!tr.querySelector('.vd-void-pill')) {
                            let targetTd = tds[0];
                            if (targetTd && (targetTd.querySelector('input[type="checkbox"], button') || (targetTd.textContent || '').trim().length <= 3) && tds[1]) {
                                targetTd = tds[1];
                            }
                            if (targetTd && targetTd !== badgeTd) {
                                const pill = document.createElement('span');
                                pill.className = 'vd-void-pill';
                                pill.textContent = 'VOID';
                                targetTd.insertBefore(pill, targetTd.firstChild);
                            }
                        }
                    } else {
                        tr.classList.remove('vd-row-void');
                        const oldPill = tr.querySelector('.vd-void-pill');
                        if (oldPill) oldPill.remove();
                    }
                });
            }

            let timer = null;
            function scheduleMark() {
                if (timer) clearTimeout(timer);
                timer = setTimeout(() => markVoidRows(document), 60);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => markVoidRows(document));
            } else {
                markVoidRows(document);
            }

            const observer = new MutationObserver(scheduleMark);
            observer.observe(document.body, { childList: true, subtree: true, characterData: true });
        })();
    </script>
</body>
</html>
