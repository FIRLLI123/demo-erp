<x-app-layout>
    <x-slot name="title">Menu Mobile</x-slot>
    <x-slot name="headerTitle">Pengaturan Menu Mobile</x-slot>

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
        $resolveTileMeta = function ($type, $val) use ($presetIcons) {
            $t = strtoupper(trim((string) $type));
            $k = strtolower(trim((string) $val));
            if ($t === 'PRESET' && isset($presetIcons[$k])) {
                return [
                    'start' => $presetIcons[$k]['tile_start'] ?? '#8A1538',
                    'end' => $presetIcons[$k]['tile_end'] ?? '#E0527A',
                    'tile_svg' => $presetIcons[$k]['tile_svg'] ?? null,
                    'path' => $presetIcons[$k]['path'] ?? $presetIcons['package']['path'],
                ];
            }
            return [
                'start' => '#8A1538',
                'end' => '#E0527A',
                'tile_svg' => null,
                'path' => $t === 'SVG_PATH' ? trim((string) $val) : ($presetIcons['package']['path'] ?? ''),
            ];
        };
    @endphp

    <div x-data="{
        modalOpen: false,
        modalMode: 'create_header',
        formAction: '',
        previewLevel: 'ALL',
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
            disabled_message: '',
            allowed_sales_levels: []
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
                disabled_message: '',
                allowed_sales_levels: []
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
                disabled_message: h.disabled_message || '',
                allowed_sales_levels: Array.isArray(h.allowed_levels) ? [...h.allowed_levels] : []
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
                disabled_message: '',
                allowed_sales_levels: Array.isArray(h.allowed_levels) ? [...h.allowed_levels] : []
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
                disabled_message: d.disabled_message || '',
                allowed_sales_levels: Array.isArray(d.allowed_levels) ? [...d.allowed_levels] : []
            };
            this.modalOpen = true;
        },
        toggleAllowedLevel(lvl) {
            const key = String(lvl).toUpperCase();
            if (this.form.allowed_sales_levels.includes(key)) {
                this.form.allowed_sales_levels = this.form.allowed_sales_levels.filter(x => x !== key);
            } else {
                this.form.allowed_sales_levels = [...this.form.allowed_sales_levels, key];
            }
        },
        isHeaderVisibleForPreview(allowedLevels, activeDetailsLevels) {
            if (this.previewLevel === 'ALL') return true;
            const lvl = this.previewLevel;
            if (Array.isArray(allowedLevels) && allowedLevels.length > 0 && !allowedLevels.includes(lvl)) {
                return false;
            }
            if (Array.isArray(activeDetailsLevels) && activeDetailsLevels.length > 0) {
                const anyDetailMatch = activeDetailsLevels.some(dLvls => !Array.isArray(dLvls) || dLvls.length === 0 || dLvls.includes(lvl));
                if (!anyDetailMatch) return false;
            }
            return true;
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

        <!-- Top Bar & KPI Summary -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="flex flex-wrap items-center gap-3">
                <div class="bg-white px-4 py-3 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center border border-rose-100">
                        <i data-lucide="layout-grid" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Header Aktif</p>
                        <p class="text-base font-extrabold text-slate-900 leading-tight">{{ count($activeHeaders) }} <span class="text-xs font-semibold text-slate-400">/ {{ count($headers) }}</span></p>
                    </div>
                </div>

                <div class="bg-white px-4 py-3 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                        <i data-lucide="git-branch" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Detail Aktif</p>
                        <p class="text-base font-extrabold text-slate-900 leading-tight">{{ $activeDetails }} <span class="text-xs font-semibold text-slate-400">/ {{ $totalDetails }}</span></p>
                    </div>
                </div>
            </div>

            @can('master.create')
            <button type="button"
                    @click="openCreateHeader()"
                    class="px-4 py-2.5 bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer shrink-0">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Tambah Header Menu</span>
            </button>
            @endcan
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <!-- Kolom Kiri (2/3): Daftar Header & Sub-Menu Detail -->
            <div class="xl:col-span-2 space-y-4">
                @forelse($headers as $hdr)
                    @php
                        $hdrTile = $resolveTileMeta($hdr->icon_type, $hdr->icon_value);
                        $activeDetailCount = collect($hdr->details)->where('is_active', true)->count();
                    @endphp
                    <div class="bg-white rounded-2xl border {{ $hdr->is_active ? 'border-slate-200/90' : 'border-dashed border-slate-300 opacity-75' }} shadow-sm overflow-hidden">
                        <!-- Baris Header -->
                        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/50 {{ count($hdr->details) > 0 ? 'border-b border-slate-100' : '' }}">
                            <div class="flex items-start gap-3.5">
                                <div class="w-11 h-11 rounded-[13px] flex items-center justify-center shrink-0 relative shadow-md"
                                     style="background: linear-gradient(135deg, {{ $hdrTile['start'] }}, {{ $hdrTile['end'] }});">
                                    @if(strtoupper($hdr->icon_type) === 'IMAGE_URL')
                                        <img src="{{ $hdr->icon_value }}" alt="{{ $hdr->title }}" class="w-7 h-7 object-contain">
                                    @elseif(!empty($hdrTile['tile_svg']))
                                        <svg viewBox="0 0 48 48" class="w-7 h-7">{!! $hdrTile['tile_svg'] !!}</svg>
                                    @else
                                        <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="#FFFFFF" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="{{ $hdrTile['path'] }}"></path>
                                        </svg>
                                    @endif
                                    <span class="absolute -top-1.5 -left-1.5 w-5 h-5 rounded-full bg-slate-900 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white">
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
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">AKTIF</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">HIDE</span>
                                        @endif
                                        @if(!$hdr->is_enabled)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">TERKUNCI</span>
                                        @endif
                                    </div>
                                    @if($hdr->subtitle)
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $hdr->subtitle }}</p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-slate-400">
                                        <span class="font-semibold text-slate-600">{{ $hdr->icon_type }}</span>
                                        <span>•</span>
                                        @if($activeDetailCount > 0)
                                            <span class="text-indigo-600 font-semibold">{{ $activeDetailCount }} Sub-Menu</span>
                                        @else
                                            <span class="font-semibold text-slate-600">{{ $hdr->action_type }}{{ $hdr->target_key ? " ({$hdr->target_key})" : '' }}</span>
                                        @endif
                                        <span>•</span>
                                        @if(empty($hdr->allowed_levels))
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Semua Level</span>
                                        @else
                                            @foreach($hdr->allowed_levels as $al)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $al }}</span>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Aksi Header -->
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @can('master.edit')
                                <form method="POST" action="{{ route('master.mobile-menus.headers.toggle', $hdr->id) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $hdr->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                                        {{ $hdr->is_active ? 'Hide' : 'Tampilkan' }}
                                    </button>
                                </form>
                                @endcan

                                @can('master.create')
                                <button type="button"
                                        @click="openCreateDetail(@js($hdr), {{ count($hdr->details) + 1 }})"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition cursor-pointer">
                                    + Detail
                                </button>
                                @endcan

                                @can('master.edit')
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
                                @endcan
                            </div>
                        </div>

                        <!-- Daftar Detail Sub-Menu -->
                        @if(count($hdr->details) > 0)
                            <div class="p-4 bg-white">
                                <div class="space-y-2">
                                    @foreach($hdr->details as $dtl)
                                        @php
                                            $dtlTile = $resolveTileMeta($dtl->icon_type, $dtl->icon_value);
                                        @endphp
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-xl border {{ $dtl->is_active ? 'border-slate-100 bg-slate-50/70' : 'border-dashed border-slate-200 bg-slate-50/30 opacity-65' }}">
                                            <div class="flex items-center gap-3">
                                                <span class="w-6 h-6 rounded-lg bg-slate-200/80 text-slate-700 text-[10px] font-bold flex items-center justify-center shrink-0">
                                                    {{ $dtl->sort_order }}
                                                </span>
                                                <div class="w-9 h-9 rounded-[11px] flex items-center justify-center shrink-0 shadow-sm"
                                                     style="background: linear-gradient(135deg, {{ $dtlTile['start'] }}, {{ $dtlTile['end'] }});">
                                                    @if(strtoupper($dtl->icon_type) === 'IMAGE_URL')
                                                        <img src="{{ $dtl->icon_value }}" alt="{{ $dtl->title }}" class="w-5 h-5 object-contain">
                                                    @elseif(!empty($dtlTile['tile_svg']))
                                                        <svg viewBox="0 0 48 48" class="w-5 h-5">{!! $dtlTile['tile_svg'] !!}</svg>
                                                    @else
                                                        <svg viewBox="0 0 24 24" class="w-4.5 h-4.5" fill="none" stroke="#FFFFFF" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="{{ $dtlTile['path'] }}"></path>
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
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-200 text-slate-600">HIDE</span>
                                                        @endif
                                                        @if(!$dtl->is_enabled)
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">TERKUNCI</span>
                                                        @endif
                                                    </div>
                                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                                        <p class="text-[11px] text-slate-500">
                                                            {{ $dtl->subtitle ? $dtl->subtitle . ' • ' : '' }}<span class="font-mono text-[10px] text-slate-400">{{ $dtl->action_type }}{{ $dtl->target_key ? ":{$dtl->target_key}" : '' }}</span>
                                                        </p>
                                                        @if(empty($dtl->allowed_levels))
                                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Semua Level</span>
                                                        @else
                                                            @foreach($dtl->allowed_levels as $al)
                                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $al }}</span>
                                                            @endforeach
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            @can('master.edit')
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
                                            @endcan
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white rounded-2xl p-10 text-center text-slate-400 border border-slate-200 text-xs">
                        Belum ada data menu.
                    </div>
                @endforelse
            </div>

            <!-- Kolom Kanan (1/3): Live Preview Tampilan Beranda Mobile -->
            <div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sticky top-24">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h4 class="text-sm font-extrabold text-slate-900">Preview Beranda</h4>
                        <select x-model="previewLevel"
                                class="text-[11px] font-bold bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-slate-700 focus:outline-none focus:border-indigo-500 cursor-pointer">
                            <option value="ALL">Semua Level</option>
                            @foreach($salesLevels as $sl)
                                <option value="{{ strtoupper($sl->level_name) }}">Level: {{ strtoupper($sl->level_name) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Mockup Layar Beranda #F3F5FA (Grid 4 Kolom Ubin Gradien PRD) -->
                    <div class="rounded-3xl p-4 bg-[#F3F5FA] border border-slate-200/80 shadow-inner">
                        <p class="text-sm font-bold text-[#252938] mb-3 px-0.5">Menu</p>

                        @if($activeHeaders->isEmpty())
                            <div class="py-8 text-center text-xs text-slate-400">
                                Semua menu di-hide
                            </div>
                        @else
                            <div class="grid grid-cols-4 gap-2">
                                @foreach($activeHeaders as $item)
                                    @php
                                        $previewTile = $resolveTileMeta($item->icon_type, $item->icon_value);
                                        $activeDetailsCol = collect($item->details)->where('is_active', true)->values();
                                        $subCount = $activeDetailsCol->count();
                                        $activeDetailsLevels = $activeDetailsCol->map(fn ($d) => $d->allowed_levels ?? [])->values()->all();
                                    @endphp
                                    <div x-show="isHeaderVisibleForPreview(@js($item->allowed_levels ?? []), @js($activeDetailsLevels))"
                                         class="min-h-[86px] rounded-[14px] bg-white shadow-[0_2px_6px_rgba(37,41,56,0.10)] flex flex-col items-center justify-start pt-2.5 pb-1.5 px-1 relative {{ !$item->is_enabled ? 'opacity-55' : '' }}">
                                        @if($item->badge_text)
                                            <span class="absolute -top-1 right-0.5 px-1.5 py-0.2 rounded-full bg-[#D92B45] text-white text-[7px] font-bold">
                                                {{ $item->badge_text }}
                                            </span>
                                        @elseif($subCount > 0)
                                            <span class="absolute top-1 right-1 w-4 h-4 rounded-full bg-[#FDE7ED] text-[#8A1538] text-[8px] font-extrabold flex items-center justify-center" title="{{ $subCount }} Sub-menu">
                                                {{ $subCount }}
                                            </span>
                                        @endif

                                        <div class="w-10 h-10 rounded-[12px] flex items-center justify-center shadow-[0_3px_6px_rgba(37,41,56,0.22)] shrink-0"
                                             style="background: linear-gradient(135deg, {{ $previewTile['start'] }}, {{ $previewTile['end'] }});">
                                            @if(strtoupper($item->icon_type) === 'IMAGE_URL')
                                                <img src="{{ $item->icon_value }}" alt="{{ $item->title }}" class="w-6 h-6 object-contain">
                                            @elseif(!empty($previewTile['tile_svg']))
                                                <svg viewBox="0 0 48 48" class="w-6 h-6">{!! $previewTile['tile_svg'] !!}</svg>
                                            @else
                                                <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="#FFFFFF" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="{{ $previewTile['path'] }}"></path>
                                                </svg>
                                            @endif
                                        </div>
                                        <span class="text-[10px] leading-tight font-medium text-[#252938] mt-1.5 text-center line-clamp-2 w-full">{{ $item->title }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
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

                <form method="POST" :action="formAction" class="mt-5 space-y-4" novalidate>
                    @csrf
                    <template x-if="modalMode.includes('detail')">
                        <input type="hidden" name="header_id" :value="form.header_id">
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode *</label>
                            <input type="text" name="code" x-model="form.code" required
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono uppercase focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Menu *</label>
                            <input type="text" name="title" x-model="form.title" required placeholder="Order"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Urutan *</label>
                            <input type="number" name="sort_order" x-model="form.sort_order" min="1" max="999" required
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Subjudul</label>
                            <input type="text" name="subtitle" x-model="form.subtitle" placeholder="Opsional"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Badge</label>
                            <input type="text" name="badge_text" x-model="form.badge_text" maxlength="25" placeholder="Opsional"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                        </div>
                    </div>

                    <!-- Pengaturan Ikon Dinamis -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-extrabold text-slate-800">Ikon</label>
                            <div class="flex items-center gap-3">
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                    <input type="radio" name="icon_type" value="PRESET" x-model="form.icon_type"
                                           @change="if (!presets[form.icon_value]) form.icon_value = 'cart'">
                                    <span>Preset</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                    <input type="radio" name="icon_type" value="SVG_PATH" x-model="form.icon_type"
                                           @change="if (presets[form.icon_value]) form.icon_value = presets[form.icon_value].path">
                                    <span>SVG Path</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                    <input type="radio" name="icon_type" value="IMAGE_URL" x-model="form.icon_type"
                                           @change="if (!form.icon_value.startsWith('http')) form.icon_value = ''">
                                    <span>Image URL</span>
                                </label>
                            </div>
                        </div>

                        <!-- Mode 1: Grid Preset Ubin Gradien -->
                        <div x-show="form.icon_type === 'PRESET'">
                            <input type="hidden" :name="form.icon_type === 'PRESET' ? 'icon_value' : ''" :value="form.icon_value">
                            <div class="grid grid-cols-4 sm:grid-cols-6 gap-2">
                                <template x-for="(info, key) in presets" :key="key">
                                    <button type="button"
                                            @click="form.icon_value = key"
                                            :title="info.label + ' (' + key + ')'"
                                            :class="form.icon_value === key ? 'ring-2 ring-[#8A1538] bg-[#FDE7ED] border-[#8A1538]' : 'bg-white border-slate-200 hover:bg-slate-50'"
                                            class="p-2 rounded-xl border flex flex-col items-center justify-center gap-1 transition cursor-pointer">
                                        <div class="w-9 h-9 rounded-[10px] flex items-center justify-center shadow-sm"
                                             :style="'background: linear-gradient(135deg, ' + (info.tile_start || '#8A1538') + ', ' + (info.tile_end || '#E0527A') + ');'">
                                            <template x-if="info.tile_svg">
                                                <svg viewBox="0 0 48 48" class="w-6 h-6" x-html="info.tile_svg"></svg>
                                            </template>
                                            <template x-if="!info.tile_svg">
                                                <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="#FFFFFF" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                    <path :d="info.path"></path>
                                                </svg>
                                            </template>
                                        </div>
                                        <span class="text-[9px] font-semibold text-slate-600 truncate max-w-full" x-text="key"></span>
                                    </button>
                                </template>
                            </div>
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
                                          placeholder="M4,8 L12,4 L20,8 V16 L12,20 L4,16 Z"
                                          class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono"></textarea>
                            </div>
                        </div>

                        <!-- Mode 3: Image URL -->
                        <div x-show="form.icon_type === 'IMAGE_URL'">
                            <input type="text" inputmode="url"
                                   :name="form.icon_type === 'IMAGE_URL' ? 'icon_value' : ''"
                                   x-model="form.icon_value"
                                   placeholder="https://.../icon.png"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono">
                        </div>
                    </div>

                    <!-- Aksi Tujuan Saat Diklik -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Aksi *</label>
                            <select name="action_type" x-model="form.action_type"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                                <option value="COMING_SOON">COMING_SOON</option>
                                <option value="SCREEN">SCREEN</option>
                                <option value="URL">URL</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Target Key / URL</label>
                            <input type="text" name="target_key" list="mobileTargetKeys" x-model="form.target_key" placeholder="Opsional"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono">
                            <datalist id="mobileTargetKeys">
                                <option value="order_fisik"></option>
                                <option value="order_deposit"></option>
                            </datalist>
                        </div>
                    </div>

                    <!-- Hak Akses Level Sales (Multi-Pilih) -->
                    <div class="p-4 rounded-2xl bg-indigo-50/50 border border-indigo-200/70 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <label class="text-xs font-extrabold text-slate-800 block">Hak Akses Level Sales</label>
                                <p class="text-[11px] text-slate-500">Kosongkan / pilih "Semua Level" agar tampil di seluruh level, atau centang level tertentu saja.</p>
                            </div>
                            <button type="button"
                                    @click="form.allowed_sales_levels = []"
                                    :class="form.allowed_sales_levels.length === 0 ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition cursor-pointer shrink-0">
                                Semua Level
                            </button>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach($salesLevels as $sl)
                                @php $lvlCode = strtoupper($sl->level_name); @endphp
                                <label :class="form.allowed_sales_levels.includes('{{ $lvlCode }}') ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300'"
                                       class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition select-none">
                                    <input type="checkbox"
                                           name="allowed_sales_levels[]"
                                           value="{{ $lvlCode }}"
                                           :checked="form.allowed_sales_levels.includes('{{ $lvlCode }}')"
                                           @change="toggleAllowedLevel('{{ $lvlCode }}')"
                                           class="sr-only">
                                    <span class="font-mono">{{ $lvlCode }}</span>
                                    @if($sl->level_desc && strtoupper($sl->level_desc) !== $lvlCode)
                                        <span class="text-[10px] opacity-80 font-medium">({{ $sl->level_desc }})</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Status Tampil & Kunci Sementara -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded text-rose-600">
                            <span class="text-xs font-bold text-slate-800">Tampilkan di UI (Aktif)</span>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" name="is_enabled" value="1" x-model="form.is_enabled" class="rounded text-rose-600">
                            <span class="text-xs font-bold text-slate-800">Izinkan Diklik</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pesan Info / Terkunci</label>
                        <input type="text" name="disabled_message" x-model="form.disabled_message"
                               placeholder="Opsional"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
