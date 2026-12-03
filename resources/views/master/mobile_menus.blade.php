<x-app-layout>
    <x-slot name="title">Pengaturan Menu Aplikasi Mobile</x-slot>
    <x-slot name="headerTitle">Pengaturan Menu Aplikasi Mobile (APK)</x-slot>
    <x-slot name="badge">Server-Driven UI</x-slot>

    @php
        $activeHeaders = collect($headers)->where('is_active', true)->values();
        $totalDetails = collect($headers)->sum(fn ($h) => count($h->details));
        $activeDetails = collect($headers)->sum(fn ($h) => collect($h->details)->where('is_active', true)->count());

        $resolveBladeSvg = function ($type, $val) use ($presetIcons) {
            $t = strtoupper(trim((string) $type));
            $v = trim((string) $val);
            if ($t === 'SVG_PATH') return $v;
            if ($t === 'PRESET') {
                $k = strtolower($v);
                return $presetIcons[$k]['path'] ?? $presetIcons['package']['path'];
            }
            return null;
        };
    @endphp

    <div x-data="{
        modalOpen: false,
        modalMode: 'create_header',
        formAction: '',
        presets: @js($presetIcons),
        form: {
            header_id: '',
            header_title: '',
            code: '',
            title: '',
            subtitle: '',
            icon_type: 'PRESET',
            icon_value: 'cart',
            action_type: 'COMING_SOON',
            target_key: '',
            badge_text: '',
            sort_order: 1,
            is_active: true,
            is_enabled: true,
            disabled_message: ''
        },
        openCreateHeader() {
            this.modalMode = 'create_header';
            this.formAction = '{{ route('master.mobile-menus.headers.store') }}';
            this.form = {
                header_id: '',
                header_title: '',
                code: 'HDR_',
                title: '',
                subtitle: '',
                icon_type: 'PRESET',
                icon_value: 'cart',
                action_type: 'COMING_SOON',
                target_key: '',
                badge_text: '',
                sort_order: {{ count($headers) + 1 }},
                is_active: true,
                is_enabled: true,
                disabled_message: ''
            };
            this.modalOpen = true;
        },
        openEditHeader(h) {
            this.modalMode = 'edit_header';
            this.formAction = '{{ url('/master/mobile-menus/headers/update') }}/' + h.id;
            this.form = {
                header_id: '',
                header_title: '',
                code: h.code || '',
                title: h.title || '',
                subtitle: h.subtitle || '',
                icon_type: h.icon_type || 'PRESET',
                icon_value: h.icon_value || 'cart',
                action_type: h.action_type || 'COMING_SOON',
                target_key: h.target_key || '',
                badge_text: h.badge_text || '',
                sort_order: h.sort_order || 1,
                is_active: Boolean(h.is_active),
                is_enabled: Boolean(h.is_enabled),
                disabled_message: h.disabled_message || ''
            };
            this.modalOpen = true;
        },
        openCreateDetail(h, nextOrder) {
            this.modalMode = 'create_detail';
            this.formAction = '{{ route('master.mobile-menus.details.store') }}';
            this.form = {
                header_id: h.id,
                header_title: h.title,
                code: 'DTL_' + (h.code || '').replace(/^HDR_/, '') + '_' + nextOrder,
                title: '',
                subtitle: '',
                icon_type: 'PRESET',
                icon_value: h.icon_type === 'PRESET' ? h.icon_value : 'package',
                action_type: 'COMING_SOON',
                target_key: '',
                badge_text: '',
                sort_order: nextOrder,
                is_active: true,
                is_enabled: true,
                disabled_message: ''
            };
            this.modalOpen = true;
        },
        openEditDetail(d, headerTitle) {
            this.modalMode = 'edit_detail';
            this.formAction = '{{ url('/master/mobile-menus/details/update') }}/' + d.id;
            this.form = {
                header_id: d.header_id,
                header_title: headerTitle,
                code: d.code || '',
                title: d.title || '',
                subtitle: d.subtitle || '',
                icon_type: d.icon_type || 'PRESET',
                icon_value: d.icon_value || 'package',
                action_type: d.action_type || 'COMING_SOON',
                target_key: d.target_key || '',
                badge_text: d.badge_text || '',
                sort_order: d.sort_order || 1,
                is_active: Boolean(d.is_active),
                is_enabled: Boolean(d.is_enabled),
                disabled_message: d.disabled_message || ''
            };
            this.modalOpen = true;
        },
        previewSvgPath() {
            if (this.form.icon_type === 'SVG_PATH') return this.form.icon_value || '';
            if (this.form.icon_type === 'PRESET') {
                const k = (this.form.icon_value || '').toLowerCase();
                return (this.presets[k] && this.presets[k].path) ? this.presets[k].path : '';
            }
            return '';
        }
    }">

        <!-- Top Banner & Action -->
        <div class="mb-6 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h2 class="text-base font-extrabold text-slate-900">MANAJEMEN MENU DINAMIS BERANDA MOBILE</h2>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">TANPA UPDATE APK</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Atur Header Menu & Sub-Menu Detail, urutan tampil, sembunyikan menu (<code class="font-mono text-rose-600">Hide</code>), kunci sementara, hingga ikon vektor SVG secara real-time.
                </p>
            </div>
            <button type="button"
                    @click="openCreateHeader()"
                    class="px-4 py-2.5 bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white rounded-xl text-xs font-bold flex items-center gap-2 shadow-sm cursor-pointer shrink-0">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Tambah Header Menu</span>
            </button>
        </div>

        <!-- KPI Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Header Menu Aktif</p>
                    <p class="text-xl font-extrabold text-slate-900 mt-0.5">{{ count($activeHeaders) }} <span class="text-xs font-semibold text-slate-400">/ {{ count($headers) }} Total</span></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center border border-rose-100">
                    <i data-lucide="layout-grid" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Sub-Menu Detail Aktif</p>
                    <p class="text-xl font-extrabold text-slate-900 mt-0.5">{{ $activeDetails }} <span class="text-xs font-semibold text-slate-400">/ {{ $totalDetails }} Total</span></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                    <i data-lucide="git-branch" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Mode Ikon Didukung</p>
                    <p class="text-sm font-extrabold text-slate-800 mt-1">Preset • Custom SVG Path • Image URL</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100">
                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <!-- Kolom Kiri (2/3): Daftar Header & Sub-Menu Detail -->
            <div class="xl:col-span-2 space-y-4">
                @forelse($headers as $hdr)
                    @php
                        $hdrSvg = $resolveBladeSvg($hdr->icon_type, $hdr->icon_value);
                        $activeDetailCount = collect($hdr->details)->where('is_active', true)->count();
                    @endphp
                    <div class="bg-white rounded-2xl border {{ $hdr->is_active ? 'border-slate-200/90' : 'border-dashed border-slate-300 opacity-75' }} shadow-sm overflow-hidden">
                        <!-- Baris Header -->
                        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/50 border-b border-slate-100">
                            <div class="flex items-start gap-3.5">
                                <div class="w-12 h-12 rounded-2xl bg-[#ECEFF6] shadow-inner border border-white flex items-center justify-center shrink-0 relative">
                                    @if(strtoupper($hdr->icon_type) === 'IMAGE_URL')
                                        <img src="{{ $hdr->icon_value }}" alt="{{ $hdr->title }}" class="w-6 h-6 object-contain">
                                    @else
                                        <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="#A0243C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="{{ $hdrSvg }}"></path>
                                        </svg>
                                    @endif
                                    <span class="absolute -top-1.5 -left-1.5 w-5 h-5 rounded-full bg-slate-900 text-white text-[10px] font-bold flex items-center justify-center">
                                        {{ $hdr->sort_order }}
                                    </span>
                                </div>

                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-extrabold text-slate-900">{{ $hdr->title }}</h3>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-200/80 text-slate-700">{{ $hdr->code }}</span>
                                        @if($hdr->badge_text)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">{{ $hdr->badge_text }}</span>
                                        @endif
                                        @if($hdr->is_active)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">TAMPIL DI UI</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">DI-HIDE</span>
                                        @endif
                                        @if(!$hdr->is_enabled)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">TERKUNCI</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ $hdr->subtitle ?: 'Tanpa subjudul' }}
                                    </p>
                                    <div class="flex flex-wrap items-center gap-3 mt-1.5 text-[11px] text-slate-400">
                                        <span>Ikon: <strong class="text-slate-600">{{ $hdr->icon_type }}</strong></span>
                                        <span>•</span>
                                        @if($activeDetailCount > 0)
                                            <span class="text-indigo-600 font-semibold">Membuka {{ $activeDetailCount }} Sub-Menu Detail</span>
                                        @else
                                            <span>Aksi Langsung: <strong class="text-slate-600">{{ $hdr->action_type }}{{ $hdr->target_key ? " ({$hdr->target_key})" : '' }}</strong></span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Aksi Header -->
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <form method="POST" action="{{ route('master.mobile-menus.headers.toggle', $hdr->id) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $hdr->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                                        {{ $hdr->is_active ? 'Hide' : 'Tampilkan' }}
                                    </button>
                                </form>

                                <button type="button"
                                        @click="openCreateDetail(@js($hdr), {{ count($hdr->details) + 1 }})"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition cursor-pointer">
                                    + Detail
                                </button>

                                <button type="button"
                                        @click="openEditHeader(@js($hdr))"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                    Edit
                                </button>

                                <form method="POST" action="{{ route('master.mobile-menus.headers.delete', $hdr->id) }}"
                                      onsubmit="return confirm('Hapus Header Menu {{ $hdr->title }} beserta seluruh sub-menu detailnya?');">
                                    @csrf
                                    <button type="submit"
                                            class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                            title="Hapus Header">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Daftar Detail Sub-Menu -->
                        <div class="p-4 bg-white">
                            @if(count($hdr->details) > 0)
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                    Daftar Sub-Menu Detail ({{ count($hdr->details) }})
                                </p>
                                <div class="space-y-2">
                                    @foreach($hdr->details as $dtl)
                                        @php
                                            $dtlSvg = $resolveBladeSvg($dtl->icon_type, $dtl->icon_value);
                                        @endphp
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-xl border {{ $dtl->is_active ? 'border-slate-100 bg-slate-50/70' : 'border-dashed border-slate-200 bg-slate-50/30 opacity-65' }}">
                                            <div class="flex items-center gap-3">
                                                <span class="w-6 h-6 rounded-lg bg-slate-200/80 text-slate-700 text-[10px] font-bold flex items-center justify-center shrink-0">
                                                    {{ $dtl->sort_order }}
                                                </span>
                                                <div class="w-9 h-9 rounded-xl bg-[#ECEFF6] flex items-center justify-center shrink-0">
                                                    @if(strtoupper($dtl->icon_type) === 'IMAGE_URL')
                                                        <img src="{{ $dtl->icon_value }}" alt="{{ $dtl->title }}" class="w-5 h-5 object-contain">
                                                    @else
                                                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="#A0243C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="{{ $dtlSvg }}"></path>
                                                        </svg>
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="text-xs font-bold text-slate-800">{{ $dtl->title }}</span>
                                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-mono bg-slate-200 text-slate-600">{{ $dtl->code }}</span>
                                                        @if($dtl->badge_text)
                                                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-rose-100 text-rose-700">{{ $dtl->badge_text }}</span>
                                                        @endif
                                                        @if(!$dtl->is_active)
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-200 text-slate-600">DI-HIDE</span>
                                                        @endif
                                                        @if(!$dtl->is_enabled)
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">TERKUNCI</span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-500">
                                                        {{ $dtl->subtitle ?: '-' }} • <span class="font-mono text-[10px] text-slate-400">{{ $dtl->action_type }}{{ $dtl->target_key ? ":{$dtl->target_key}" : '' }}</span>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <form method="POST" action="{{ route('master.mobile-menus.details.toggle', $dtl->id) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $dtl->is_active ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                                        {{ $dtl->is_active ? 'Hide' : 'Tampilkan' }}
                                                    </button>
                                                </form>
                                                <button type="button"
                                                        @click="openEditDetail(@js($dtl), @js($hdr->title))"
                                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 cursor-pointer">
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('master.mobile-menus.details.delete', $dtl->id) }}"
                                                      onsubmit="return confirm('Hapus sub-menu {{ $dtl->title }}?');">
                                                    @csrf
                                                    <button type="submit" class="p-1 rounded-lg text-slate-400 hover:text-rose-600 cursor-pointer">
                                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="flex items-center justify-between text-xs text-slate-400 px-1">
                                    <span>Tanpa Sub-Menu Detail — Saat diklik di Beranda HP langsung menjalankan aksi Header.</span>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl p-10 text-center text-slate-400 border border-slate-200">
                        Belum ada konfigurasi menu mobile. Klik tombol <strong>Tambah Header Menu</strong> di kanan atas.
                    </div>
                @endforelse
            </div>

            <!-- Kolom Kanan (1/3): Live Preview Tampilan Beranda Mobile -->
            <div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sticky top-24">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-900">Pratinjau Grid HP</h4>
                            <p class="text-[11px] text-slate-500">Simulasi menu aktif di Beranda WAHANA POS</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Neumorphism</span>
                    </div>

                    <!-- Mockup Layar Beranda #ECEFF6 -->
                    <div class="rounded-3xl p-4 bg-[#ECEFF6] border border-slate-200/80 shadow-inner">
                        <p class="text-xs font-semibold text-[#23252E] mb-3 px-1">Menu</p>

                        @if($activeHeaders->isEmpty())
                            <div class="py-8 text-center text-xs text-slate-400">
                                Semua menu sedang di-hide
                            </div>
                        @else
                            @foreach($activeHeaders->chunk(3) as $rowChunk)
                                <div class="flex justify-center gap-3 mb-3 last:mb-0">
                                    @foreach($rowChunk as $item)
                                        @php
                                            $previewSvg = $resolveBladeSvg($item->icon_type, $item->icon_value);
                                            $subCount = collect($item->details)->where('is_active', true)->count();
                                        @endphp
                                        <div class="w-[30%] aspect-square rounded-2xl bg-[#ECEFF6] shadow-[4px_4px_9px_#C8D0DF,-4px_-4px_9px_#FFFFFF] flex flex-col items-center justify-center p-2 relative {{ !$item->is_enabled ? 'opacity-55' : '' }}">
                                            @if($item->badge_text)
                                                <span class="absolute top-1.5 right-1.5 px-1.5 py-0.2 rounded-full bg-[#A0243C] text-white text-[8px] font-bold">
                                                    {{ $item->badge_text }}
                                                </span>
                                            @elseif($subCount > 0)
                                                <span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-[#14A0243C] text-[#A0243C] text-[8px] font-extrabold flex items-center justify-center" title="{{ $subCount }} Sub-menu">
                                                    {{ $subCount }}
                                                </span>
                                            @endif

                                            @if(strtoupper($item->icon_type) === 'IMAGE_URL')
                                                <img src="{{ $item->icon_value }}" alt="{{ $item->title }}" class="w-6 h-6 object-contain">
                                            @else
                                                <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="#A0243C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="{{ $previewSvg }}"></path>
                                                </svg>
                                            @endif
                                            <span class="text-[10px] font-medium text-[#23252E] mt-1.5 truncate max-w-full">{{ $item->title }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-4 p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-[11px] text-slate-500 space-y-1">
                        <p>• <strong>Tanpa Detail:</strong> Klik kartu langsung membuka halaman tujuan.</p>
                        <p>• <strong>Punya Detail:</strong> Klik kartu memunculkan pilihan sub-menu di bagian bawah layar HP.</p>
                        <p>• <strong>SVG Path:</strong> Bisa isi atribut <code class="font-mono text-rose-600">d="..."</code> dari ikon 24×24 apa pun tanpa perlu update APK.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Header maupun Detail -->
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" @click.away="modalOpen = false">
            <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl border border-slate-100" @click.stop>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <span class="text-[11px] font-bold text-rose-600 uppercase tracking-wider"
                              x-text="modalMode.includes('header') ? 'Konfigurasi Header Menu' : 'Konfigurasi Detail Sub-Menu (' + form.header_title + ')'"></span>
                        <h3 class="text-base font-extrabold text-slate-900"
                            x-text="modalMode.startsWith('create') ? 'Tambah Menu Baru' : 'Perbarui Pengaturan Menu'"></h3>
                    </div>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" :action="formAction" class="mt-5 space-y-4">
                    @csrf
                    <template x-if="modalMode.includes('detail')">
                        <input type="hidden" name="header_id" :value="form.header_id">
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Unik *</label>
                            <input type="text" name="code" x-model="form.code" required
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono uppercase focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tampil di UI *</label>
                            <input type="text" name="title" x-model="form.title" required placeholder="Contoh: Order"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Urutan Tampil *</label>
                            <input type="number" name="sort_order" x-model="form.sort_order" min="1" max="999" required
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Subjudul / Keterangan</label>
                            <input type="text" name="subtitle" x-model="form.subtitle" placeholder="Keterangan singkat sub-menu"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Label Badge Kecil</label>
                            <input type="text" name="badge_text" x-model="form.badge_text" maxlength="25" placeholder="Opsional: BARU"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                    </div>

                    <!-- Pengaturan Ikon Dinamis -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-extrabold text-slate-800">Sumber Ikon Menu</label>
                            <div class="flex items-center gap-2">
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                    <input type="radio" name="icon_type" value="PRESET" x-model="form.icon_type"
                                           @change="if (!presets[form.icon_value]) form.icon_value = 'cart'">
                                    <span>Preset Bawaan</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                    <input type="radio" name="icon_type" value="SVG_PATH" x-model="form.icon_type"
                                           @change="if (presets[form.icon_value]) form.icon_value = presets[form.icon_value].path">
                                    <span>Custom SVG Path (24×24)</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                    <input type="radio" name="icon_type" value="IMAGE_URL" x-model="form.icon_type"
                                           @change="if (!form.icon_value.startsWith('http')) form.icon_value = ''">
                                    <span>URL Gambar</span>
                                </label>
                            </div>
                        </div>

                        <!-- Mode 1: Grid Preset -->
                        <div x-show="form.icon_type === 'PRESET'">
                            <input type="hidden" :name="form.icon_type === 'PRESET' ? 'icon_value' : ''" :value="form.icon_value">
                            <div class="grid grid-cols-5 sm:grid-cols-10 gap-2">
                                <template x-for="(info, key) in presets" :key="key">
                                    <button type="button"
                                            @click="form.icon_value = key"
                                            :title="info.label + ' (' + key + ')'"
                                            :class="form.icon_value === key ? 'ring-2 ring-rose-600 bg-rose-50 border-rose-300' : 'bg-white border-slate-200 hover:bg-slate-100'"
                                            class="p-2.5 rounded-xl border flex flex-col items-center justify-center transition cursor-pointer">
                                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="#A0243C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path :d="info.path"></path>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5">
                                Dipilih: <strong class="font-mono text-rose-700" x-text="form.icon_value"></strong>
                            </p>
                        </div>

                        <!-- Mode 2: Custom SVG Path -->
                        <div x-show="form.icon_type === 'SVG_PATH'" class="flex items-start gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-[#ECEFF6] border border-white shadow-inner flex items-center justify-center shrink-0">
                                <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="#A0243C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path :d="previewSvgPath()"></path>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <textarea :name="form.icon_type === 'SVG_PATH' ? 'icon_value' : ''"
                                          x-model="form.icon_value"
                                          rows="2"
                                          placeholder="Contoh path 24x24: M4,8 L12,4 L20,8 V16 L12,20 L4,16 Z"
                                          class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono"></textarea>
                                <p class="text-[10px] text-slate-400 mt-1">Tempel isi atribut <code class="font-mono">d="..."</code> dari SVG viewport 24×24. Aplikasi Flutter langsung menggambarnya tanpa perlu update APK.</p>
                            </div>
                        </div>

                        <!-- Mode 3: Image URL -->
                        <div x-show="form.icon_type === 'IMAGE_URL'">
                            <input type="url"
                                   :name="form.icon_type === 'IMAGE_URL' ? 'icon_value' : ''"
                                   x-model="form.icon_value"
                                   placeholder="https://.../icon.png"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono">
                        </div>
                    </div>

                    <!-- Aksi Tujuan Saat Diklik -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Aksi Klik *</label>
                            <select name="action_type" x-model="form.action_type"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                                <option value="COMING_SOON">COMING_SOON (Tampilkan Info / Segera Hadir)</option>
                                <option value="SCREEN">SCREEN (Buka Layar Modul Flutter)</option>
                                <option value="URL">URL (Buka Link Eksternal / Web)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Target Key / Route / URL</label>
                            <input type="text" name="target_key" x-model="form.target_key" placeholder="Contoh: order_so / stok_balance"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono">
                        </div>
                    </div>

                    <!-- Status Tampil & Kunci Sementara -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded text-rose-600">
                            <div>
                                <span class="text-xs font-bold text-slate-800 block">Tampilkan di UI Mobile (Aktif)</span>
                                <span class="text-[10px] text-slate-500">Matikan untuk menyembunyikan menu (Hide)</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" name="is_enabled" value="1" x-model="form.is_enabled" class="rounded text-rose-600">
                            <div>
                                <span class="text-xs font-bold text-slate-800 block">Izinkan Menu Diklik</span>
                                <span class="text-[10px] text-slate-500">Matikan untuk mengunci menu sementara</span>
                            </div>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pesan Kustom (Saat Segera Hadir / Menu Dikunci)</label>
                        <input type="text" name="disabled_message" x-model="form.disabled_message"
                               placeholder="Opsional, contoh: Menu sedang ditutup untuk proses stok opname."
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
