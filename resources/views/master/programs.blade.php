<x-app-layout>
    <x-slot name="title">Master Program Harga</x-slot>
    <x-slot name="headerTitle">Master Program Harga</x-slot>
    <x-slot name="badge">Promo & Event per Cluster</x-slot>

    <div x-data="programMasterApp()" class="pb-12">

        <!-- Header & Action Button -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Master Program Harga</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-700 border border-indigo-200 uppercase">WEB & MOBILE READY</span>
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a x-show="activeTab === 'programs'"
                   :href="'{{ route('master.export', 'programs') }}?' + new URLSearchParams({ q: searchProgram || '' }).toString()"
                   class="px-3.5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>
                <a x-show="activeTab === 'items'" x-cloak
                   :href="'{{ route('master.programs.template') }}' + (selectedProgramId ? '?program_id=' + selectedProgramId : '')"
                   class="px-3.5 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                    <span>Download Template (2 Sheet)</span>
                </a>

                @can('master.create')
                <button type="button"
                        x-show="activeTab === 'items'" x-cloak
                        @click="openUploadModal()"
                        :disabled="!selectedProgramId"
                        class="px-3.5 py-2.5 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-40 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                    <i data-lucide="file-up" class="w-4 h-4 text-emerald-200"></i>
                    <span>Upload Excel Item</span>
                </button>

                <button type="button"
                        x-show="activeTab === 'programs'"
                        @click="openProgramModal()"
                        class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4 text-emerald-400"></i>
                    <span>Tambah Program Baru</span>
                </button>

                <button type="button"
                        x-show="activeTab === 'items'" x-cloak
                        @click="openItemModal()"
                        :disabled="!selectedProgramId"
                        class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 disabled:opacity-40 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4 text-emerald-400"></i>
                    <span>Tambah Item Program</span>
                </button>
                @endcan
            </div>
        </div>

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-2xs">
                <span class="flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                    {{ session('success') }}
                </span>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 cursor-pointer">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between shadow-2xs">
                <span class="flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                    {{ session('error') }}
                </span>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 cursor-pointer">&times;</button>
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ============================================== -->
        <!-- TAB NAVIGASI: DAFTAR PROGRAM | HARGA ITEM      -->
        <!-- ============================================== -->
        <div class="mb-5 border-b border-slate-200 flex flex-wrap items-center gap-1">
            <button type="button"
                    @click="activeTab = 'programs'"
                    :class="activeTab === 'programs' ? 'border-rose-600 text-rose-700 bg-rose-50/50' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="px-4 py-2.5 text-xs font-extrabold border-b-2 rounded-t-xl transition-all flex items-center gap-2 cursor-pointer">
                <i data-lucide="sparkles" class="w-4 h-4"></i>
                <span>Daftar Program</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-slate-200/80 text-slate-700">{{ count($programs) }}</span>
            </button>

            <button type="button"
                    @click="activeTab = 'items'"
                    :class="activeTab === 'items' ? 'border-rose-600 text-rose-700 bg-rose-50/50' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="px-4 py-2.5 text-xs font-extrabold border-b-2 rounded-t-xl transition-all flex items-center gap-2 cursor-pointer">
                <i data-lucide="list-checks" class="w-4 h-4"></i>
                <span>Setting Harga Item Program</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-slate-200/80 text-slate-700">{{ count($programItems) }}</span>
            </button>
        </div>

        <!-- ============================================== -->
        <!-- TAB 1: DAFTAR PROGRAM                          -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'programs'">
            <!-- Filter Wilayah & Search -->
            <div class="bg-slate-50/80 border border-slate-200/90 rounded-2xl p-3.5 mb-5 shadow-2xs">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 flex items-center gap-1.5 mr-1">
                            <i data-lucide="filter" class="w-3.5 h-3.5 text-rose-600"></i>
                            <span>Filter:</span>
                        </span>

                        <!-- Area -->
                        <div class="relative inline-flex items-center">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-cyan-600">
                                <i data-lucide="map" class="w-3.5 h-3.5"></i>
                            </div>
                            <select x-model="filterArea" @change="filterCluster = ''; programPage = 1" :class="filterArea ? 'border-rose-500 ring-2 ring-rose-500/10 text-rose-900 bg-rose-50/20' : 'border-slate-200 bg-white text-slate-800'" class="min-w-[165px] text-xs font-bold border rounded-xl pl-9 pr-8 py-2 focus:outline-none cursor-pointer appearance-none">
                                <option value="">-- Semua Area --</option>
                                @foreach($areas as $ar)
                                    <option value="{{ $ar->id }}">{{ $ar->name }}</option>
                                @endforeach
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </div>
                        </div>

                        <!-- Cluster -->
                        <div class="relative inline-flex items-center">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-amber-600">
                                <i data-lucide="grid" class="w-3.5 h-3.5"></i>
                            </div>
                            <select x-model="filterCluster" @change="programPage = 1" :class="filterCluster ? 'border-rose-500 ring-2 ring-rose-500/10 text-rose-900 bg-rose-50/20' : 'border-slate-200 bg-white text-slate-800'" class="min-w-[175px] text-xs font-bold border rounded-xl pl-9 pr-8 py-2 focus:outline-none cursor-pointer appearance-none">
                                <option value="">-- Semua Cluster --</option>
                                <template x-for="cls in filterClusterOptions" :key="cls.id">
                                    <option :value="String(cls.id)" x-text="cls.name"></option>
                                </template>
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </div>
                        </div>

                        <x-search-input model="searchProgram" placeholder="Cari kode atau nama program..." width="w-full sm:w-64" accent="rose" />

                        <button type="button" x-show="filterArea || filterCluster || searchProgram" x-cloak @click="filterArea = ''; filterCluster = ''; searchProgram = ''; programPage = 1" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-200 hover:bg-rose-100 hover:text-rose-700 text-slate-600 text-xs font-bold cursor-pointer">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i> Reset
                        </button>
                    </div>

                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500 shrink-0">
                        <span>Menampilkan:</span>
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-bold text-slate-800 shadow-2xs">
                            <strong class="text-rose-600" x-text="filteredPrograms.length"></strong>
                            <span class="text-slate-400 font-normal"> / <span x-text="allPrograms.length"></span> data</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Table Daftar Program -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Kode & Nama Program</th>
                                <th class="py-3 px-4">Cakupan Wilayah</th>
                                <th class="py-3 px-4">Periode Berlaku</th>
                                <th class="py-3 px-4 text-center">Jumlah Item</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @php($todayStr = now()->toDateString())
                            @forelse($programs as $prg)
                                @php($isExpired = !empty($prg->end_date) && $prg->end_date < $todayStr)
                                @php($isUpcoming = !$isExpired && !empty($prg->start_date) && $prg->start_date > $todayStr)
                                @php($isInactive = $prg->status !== 'ACTIVE')
                                <tr x-show="paginatedProgramIds.includes({{ $prg->id }})" class="{{ $isExpired ? 'bg-rose-50/35 hover:bg-rose-50/60' : 'hover:bg-slate-50/70' }}">
                                    <td class="py-3.5 px-4">
                                        <span class="px-1.5 py-0.5 rounded font-mono font-bold text-[10px] bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $prg->code }}</span>
                                        <span class="font-extrabold text-slate-900 block text-xs mt-1">{{ $prg->name }}</span>
                                        @if($prg->description)
                                            <span class="text-[11px] text-slate-400 block truncate max-w-sm">{{ $prg->description }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($prg->tap_name)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">TAP: {{ $prg->tap_name }}</span>
                                            <span class="block text-[10px] text-slate-400 mt-0.5">{{ $prg->cluster_name }} &bull; {{ $prg->area_name }}</span>
                                        @elseif($prg->cluster_name)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Cluster: {{ $prg->cluster_name }}</span>
                                            <span class="block text-[10px] text-slate-400 mt-0.5">{{ $prg->area_name }}</span>
                                        @elseif($prg->area_name)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-50 text-cyan-800 border border-cyan-200">Area: {{ $prg->area_name }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Nasional (Semua Cluster)</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px]">
                                        @if($prg->start_date || $prg->end_date)
                                            <span class="{{ $isExpired ? 'text-rose-700 line-through' : 'text-slate-700' }} font-bold block">
                                                {{ $prg->start_date ? date('d M Y', strtotime($prg->start_date)) : 'Mulai sekarang' }}
                                                &rarr;
                                                {{ $prg->end_date ? date('d M Y', strtotime($prg->end_date)) : 'Tanpa batas' }}
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic block">Tanpa batas tanggal</span>
                                        @endif
                                        @if($isExpired)
                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full font-sans text-[10px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200"
                                                  title="Tanggal berakhir sudah lewat. Program ini tidak akan muncul di aplikasi mobile.">
                                                <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                                EXPIRED &bull; Tidak Tampil di Mobile
                                            </span>
                                        @elseif($isUpcoming)
                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full font-sans text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200"
                                                  title="Periode program belum dimulai. Belum tampil di aplikasi mobile.">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                BELUM MULAI &bull; Belum Tampil di Mobile
                                            </span>
                                        @elseif($isInactive)
                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full font-sans text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">
                                                <i data-lucide="pause-circle" class="w-3 h-3"></i>
                                                NONAKTIF &bull; Tidak Tampil di Mobile
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full font-sans text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i data-lucide="smartphone" class="w-3 h-3"></i>
                                                Tampil di Mobile
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $prg->items_count }} Item
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <x-master-status-toggle entity="programs" :id="$prg->id" :name="$prg->name" :active="$prg->status === 'ACTIVE'" />
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button"
                                                    @click="goToProgramItems({{ $prg->id }})"
                                                    class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold transition-all cursor-pointer">
                                                Atur Item
                                            </button>
                                            @can('master.edit')
                                            <button type="button"
                                                    @click="openProgramModal({{ json_encode($prg) }})"
                                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-[11px] font-bold cursor-pointer">
                                                Edit
                                            </button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-400">
                                        Belum ada program harga terdaftar. Klik <strong>Tambah Program Baru</strong> untuk membuat program (misal: Event Sekolah, Promo Ramadan, dll.).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 2: SETTING HARGA ITEM PROGRAM              -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'items'" x-cloak>
            <!-- Selector Program -->
            <div class="bg-slate-50/80 border border-slate-200/90 rounded-2xl p-4 mb-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 flex-1">
                    <span class="text-xs font-extrabold text-slate-700">Pilih Program:</span>
                    <div class="relative inline-flex items-center flex-1 max-w-md">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-indigo-600">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                        </div>
                        <select x-model="selectedProgramId" class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl pl-9 pr-8 py-2 focus:outline-none focus:border-indigo-500 cursor-pointer appearance-none">
                            <option value="">-- Pilih Program untuk Diatur --</option>
                            @foreach($programs as $prg)
                                @php($optExpired = !empty($prg->end_date) && $prg->end_date < $todayStr)
                                @php($optUpcoming = !$optExpired && !empty($prg->start_date) && $prg->start_date > $todayStr)
                                <option value="{{ $prg->id }}">
                                    [{{ $prg->code }}] {{ $prg->name }} ({{ $prg->tap_name ?? $prg->cluster_name ?? $prg->area_name ?? 'Nasional' }}){{ $optExpired ? ' [EXPIRED]' : ($optUpcoming ? ' [BELUM MULAI]' : ($prg->status !== 'ACTIVE' ? ' [NONAKTIF]' : '')) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                        </div>
                    </div>
                </div>

                <div class="text-xs text-slate-500 font-medium" x-show="selectedProgramId">
                    Total Item: <strong class="text-slate-900" x-text="selectedProgramItems.length"></strong> produk
                </div>
            </div>

            <!-- Banner Info Status Mobile untuk Program Terpilih -->
            <template x-if="selectedProgramMobileState && selectedProgramMobileState.type !== 'LIVE'">
                <div class="mb-4 px-4 py-3 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs"
                     :class="{
                        'bg-rose-50 border-rose-200 text-rose-800': selectedProgramMobileState.type === 'EXPIRED',
                        'bg-amber-50 border-amber-200 text-amber-900': selectedProgramMobileState.type === 'UPCOMING',
                        'bg-slate-100 border-slate-200 text-slate-700': selectedProgramMobileState.type === 'INACTIVE'
                     }">
                    <div class="flex items-start gap-2.5">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 mt-0.5"
                              :class="{
                                'bg-rose-600 text-white': selectedProgramMobileState.type === 'EXPIRED',
                                'bg-amber-500 text-white': selectedProgramMobileState.type === 'UPCOMING',
                                'bg-slate-600 text-white': selectedProgramMobileState.type === 'INACTIVE'
                              }"
                              x-text="selectedProgramMobileState.badge"></span>
                        <p class="font-semibold leading-relaxed" x-text="selectedProgramMobileState.message"></p>
                    </div>
                    @can('master.edit')
                    <button type="button"
                            @click="openProgramModal(selectedProgramObj)"
                            class="shrink-0 px-3 py-1.5 rounded-xl bg-white border border-current/20 font-bold text-[11px] hover:bg-white/80 cursor-pointer">
                        Edit Periode / Status
                    </button>
                    @endcan
                </div>
            </template>

            <!-- Table Item Program -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Produk</th>
                                <th class="py-3 px-4 text-right">Harga Normal Wilayah</th>
                                <th class="py-3 px-4 text-center">Mode Penyesuaian</th>
                                <th class="py-3 px-4 text-right">Harga Jadi Program</th>
                                <th class="py-3 px-4 text-center">Selisih</th>
                                <th class="py-3 px-4 text-center">Min Qty</th>
                                <th class="py-3 px-4 text-center w-32">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <template x-if="!selectedProgramId">
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-slate-400">
                                        Pilih salah satu <strong>Program</strong> di atas (atau klik <strong>Atur Item</strong> dari Tab Daftar Program) untuk melihat dan mengatur harga itemnya.
                                    </td>
                                </tr>
                            </template>

                            @foreach($programItems as $it)
                                <tr x-show="String(selectedProgramId) === '{{ $it->program_id }}'" class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-4">
                                        <span class="font-bold text-slate-900 block">{{ $it->product_name }}</span>
                                        <span class="text-[10px] font-mono text-slate-400">{{ $it->product_sku }}</span>
                                        @if($it->notes)
                                            <span class="text-[10px] text-slate-500 block mt-0.5">{{ $it->notes }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono text-slate-600">
                                        Rp {{ number_format($it->normal_selling_price, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($it->price_mode === 'FIXED')
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Harga Fix</span>
                                        @elseif($it->price_mode === 'DISCOUNT_NOMINAL')
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Diskon -Rp {{ number_format($it->price_value, 0, ',', '.') }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Markup +Rp {{ number_format($it->price_value, 0, ',', '.') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono font-extrabold text-slate-900 text-sm">
                                        Rp {{ number_format($it->final_price, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-mono">
                                        @if($it->price_diff < 0)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                Turun Rp {{ number_format(abs($it->price_diff), 0, ',', '.') }}
                                            </span>
                                        @elseif($it->price_diff > 0)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                                Naik +Rp {{ number_format($it->price_diff, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400 text-[10px]">Sama</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-700">
                                        {{ $it->min_qty }} pcs
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @can('master.edit')
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" @click="openItemModal({{ json_encode($it) }})" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 text-xs font-bold cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('master.program-items.delete', $it->id) }}" onsubmit="return confirm('Hapus item ini dari program?')">
                                                @csrf
                                                <input type="hidden" name="program_id" value="{{ $it->program_id }}">
                                                <button type="submit" class="px-2 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                        @else
                                        <span class="text-[10px] text-slate-400">-</span>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach

                            <tr x-show="selectedProgramId && selectedProgramItems.length === 0" x-cloak>
                                <td colspan="7" class="py-10 text-center text-slate-400">
                                    Belum ada item produk pada program ini. Klik <strong>Tambah Item Program</strong> di kanan atas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- MODAL TAMBAH / EDIT PROGRAM                    -->
        <!-- ============================================== -->
        <template x-if="showProgramModal">
            <div @click.self="showProgramModal = false" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full p-6 shadow-2xl">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <h3 class="font-extrabold text-slate-900 text-sm" x-text="isProgramEdit ? 'Edit Program Harga' : 'Tambah Program Harga Baru'"></h3>
                        <button type="button" @click="showProgramModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                    <form :action="programFormAction" method="POST" class="space-y-3.5">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Program <span class="text-rose-500">*</span></label>
                                <input type="text" name="code" x-model="programForm.code" required placeholder="PRG-SEKOLAH-01" class="w-full text-xs font-mono font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Program <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" x-model="programForm.name" required placeholder="Program Event Sekolah" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Area (Kosong = Nasional)</label>
                                <select name="area_id" x-model="programForm.area_id" @change="programForm.cluster_id = ''; programForm.tap_id = ''" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="">-- Nasional --</option>
                                    @foreach($areas as $ar)
                                        <option value="{{ $ar->id }}">{{ $ar->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Cluster (Utama)</label>
                                <select name="cluster_id" x-model="programForm.cluster_id" @change="programForm.tap_id = ''" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="">-- Semua Cluster --</option>
                                    <template x-for="cls in modalClusterOptions" :key="cls.id">
                                        <option :value="String(cls.id)" :selected="String(cls.id) === String(programForm.cluster_id)" x-text="cls.name"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">TAP (Opsional)</label>
                                <select name="tap_id" x-model="programForm.tap_id" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="">-- Semua TAP --</option>
                                    <template x-for="tp in modalTapOptions" :key="tp.id">
                                        <option :value="String(tp.id)" :selected="String(tp.id) === String(programForm.tap_id)" x-text="tp.name"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                                <input type="date" name="start_date" x-model="programForm.start_date" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Berakhir</label>
                                <input type="date" name="end_date" x-model="programForm.end_date" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Program</label>
                            <textarea name="description" x-model="programForm.description" rows="2" placeholder="Syarat / catatan program..." class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"></textarea>
                        </div>

                        <template x-if="isProgramEdit">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                                <select name="status" x-model="programForm.status" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="ACTIVE">ACTIVE</option>
                                    <option value="INACTIVE">INACTIVE</option>
                                </select>
                            </div>
                        </template>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="showProgramModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 text-white font-bold rounded-xl text-xs cursor-pointer">Simpan Program</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ============================================== -->
        <!-- MODAL TAMBAH / EDIT ITEM PROGRAM               -->
        <!-- ============================================== -->
        <template x-if="showItemModal">
            <div @click.self="showItemModal = false" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <h3 class="font-extrabold text-slate-900 text-sm" x-text="isItemEdit ? 'Edit Harga Item Program' : 'Tambah Item Harga Program'"></h3>
                        <button type="button" @click="showItemModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                    <form :action="itemFormAction" method="POST" @submit="validateItemFormSubmit($event)" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="program_id" :value="selectedProgramId">
                        <input type="hidden" name="product_id" :value="itemForm.product_id">

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Filter Tipe Produk</label>
                            <select x-model="itemProductTypeFilter"
                                    @change="itemProductDropdownOpen = true"
                                    class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:border-slate-400 focus:outline-none">
                                <option value="" x-text="'-- Semua Tipe Produk (' + allProducts.length + ') --'"></option>
                                <template x-for="t in itemProductTypeOptions" :key="'ptype-' + t.key">
                                    <option :value="t.key" x-text="t.label + ' (' + t.count + ')'"></option>
                                </template>
                            </select>
                        </div>

                        <div class="relative" @click.away="itemProductDropdownOpen = false">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Produk <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="text"
                                       x-model="itemProductSearchText"
                                       @focus="itemProductDropdownOpen = true"
                                       @input="itemForm.product_id = ''; itemProductDropdownOpen = true"
                                       @keydown.escape="itemProductDropdownOpen = false"
                                       placeholder="Ketik SKU atau nama produk..."
                                       autocomplete="off"
                                       class="w-full text-xs font-bold bg-slate-50 border rounded-xl pl-3 pr-14 py-2 focus:outline-none"
                                       :class="itemProductError ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200 focus:border-slate-400'">
                                <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                                    <button type="button"
                                            x-show="itemProductSearchText"
                                            @click.stop="clearItemProduct()"
                                            title="Hapus pilihan"
                                            class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                                        &times;
                                    </button>
                                    <button type="button"
                                            @click.stop="itemProductDropdownOpen = !itemProductDropdownOpen"
                                            class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 transition-transform" :class="itemProductDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <p x-show="itemProductError" x-text="itemProductError" class="mt-1 text-[11px] font-bold text-rose-600"></p>

                            <div x-show="itemProductDropdownOpen"
                                 x-transition
                                 class="absolute z-50 mt-1 w-full bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto divide-y divide-slate-100">
                                <template x-if="filteredItemProducts.length === 0">
                                    <div class="px-3.5 py-3 text-xs text-slate-400 text-center font-semibold">
                                        Produk tidak ditemukan.
                                    </div>
                                </template>
                                <template x-for="prod in filteredItemProducts" :key="'prog-prod-' + prod.id">
                                    <button type="button"
                                            @click="selectItemProduct(prod)"
                                            class="w-full text-left px-3 py-2 hover:bg-slate-50 transition flex items-start justify-between gap-2 cursor-pointer"
                                            :class="String(itemForm.product_id) === String(prod.id) ? 'bg-emerald-50/70' : ''">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-mono text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700" x-text="prod.sku"></span>
                                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700" x-text="prod.category_name || prod.type || 'Lainnya'"></span>
                                            </div>
                                            <p class="text-xs font-bold text-slate-800 truncate mt-0.5" x-text="prod.name"></p>
                                        </div>
                                        <span class="shrink-0 font-mono text-[11px] font-bold text-slate-600 mt-0.5"
                                              x-text="'Rp ' + Number(prod.selling_price || 0).toLocaleString('id-ID')"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mode Harga <span class="text-rose-500">*</span></label>
                                <select name="price_mode" x-model="itemForm.price_mode" required class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="FIXED">Harga Fix (Langsung Set Harga Jadi)</option>
                                    <option value="DISCOUNT_NOMINAL">Potongan / Diskon (- Rp)</option>
                                    <option value="MARKUP_NOMINAL">Kenaikan / Markup (+ Rp)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nilai (Rp) <span class="text-rose-500">*</span></label>
                                <input type="number" name="price_value" x-model="itemForm.price_value" required min="0" step="1" placeholder="Contoh: 4500" class="w-full text-xs font-mono font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Minimal Qty Pembelian</label>
                                <input type="number" name="min_qty" x-model="itemForm.min_qty" min="1" class="w-full text-xs font-mono font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                                <input type="text" name="notes" x-model="itemForm.notes" placeholder="Keterangan promo..." class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="showItemModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 text-white font-bold rounded-xl text-xs cursor-pointer">Simpan Item</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL UPLOAD EXCEL ITEM PROGRAM (2 SHEET TEMPLATE) -->
        <template x-if="showUploadModal">
            <div @click.self="showUploadModal = false" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-4xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-sm">Upload Massal Item & Harga Program Event</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Gunakan template 2 sheet: <strong>Sheet 1</strong> untuk format upload & <strong>Sheet 2</strong> referensi Master Item sesuai cluster Anda.
                            </p>
                        </div>
                        <button type="button" @click="showUploadModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <input type="file"
                                   accept=".xlsx,.xls,.csv"
                                   @change="onUploadFileSelected($event)"
                                   class="text-xs file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 cursor-pointer">
                        </div>
                        <div class="flex items-center gap-2">
                            <a :href="'{{ route('master.programs.template') }}' + (selectedProgramId ? '?program_id=' + selectedProgramId : '')"
                               class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                                <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i>
                                <span>Unduh Template</span>
                            </a>
                            <button type="button"
                                    @click="previewUpload()"
                                    :disabled="!uploadFile || isPreviewingUpload"
                                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-40 text-white text-xs font-bold cursor-pointer">
                                <span x-text="isPreviewingUpload ? 'Memeriksa...' : 'Preview & Validasi'"></span>
                            </button>
                        </div>
                    </div>

                    <template x-if="uploadError">
                        <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold" x-text="uploadError"></div>
                    </template>

                    <template x-if="uploadPreview">
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">Total Baris</span>
                                    <p class="text-lg font-extrabold text-slate-900" x-text="uploadPreview.total_rows"></p>
                                </div>
                                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                                    <span class="text-[10px] font-bold text-emerald-600 uppercase">Valid (Baru)</span>
                                    <p class="text-lg font-extrabold text-emerald-800" x-text="uploadPreview.will_insert"></p>
                                </div>
                                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200">
                                    <span class="text-[10px] font-bold text-amber-600 uppercase">Valid (Update)</span>
                                    <p class="text-lg font-extrabold text-amber-800" x-text="uploadPreview.will_update"></p>
                                </div>
                                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200">
                                    <span class="text-[10px] font-bold text-rose-600 uppercase">Ditolak / Error</span>
                                    <p class="text-lg font-extrabold text-rose-800" x-text="uploadPreview.invalid_count"></p>
                                </div>
                            </div>

                            <template x-if="uploadPreview.invalid_rows.length > 0">
                                <div class="rounded-xl border border-rose-200 overflow-hidden">
                                    <div class="px-3.5 py-2 bg-rose-50 text-rose-800 text-xs font-extrabold">
                                        Baris Tidak Valid (Tidak Akan Disimpan)
                                    </div>
                                    <div class="max-h-40 overflow-y-auto">
                                        <table class="w-full text-left text-[11px]">
                                            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-rose-100">
                                                <tr>
                                                    <th class="py-2 px-3">Baris</th>
                                                    <th class="py-2 px-3">SKU</th>
                                                    <th class="py-2 px-3">Alasan Error</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-rose-100">
                                                <template x-for="inv in uploadPreview.invalid_rows" :key="inv.row">
                                                    <tr>
                                                        <td class="py-1.5 px-3 font-mono font-bold" x-text="'#' + inv.row"></td>
                                                        <td class="py-1.5 px-3 font-mono" x-text="inv.sku || '-'"></td>
                                                        <td class="py-1.5 px-3 text-rose-700 font-semibold" x-text="inv.reason"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </template>

                            <template x-if="uploadPreview.valid_rows.length > 0">
                                <div class="rounded-xl border border-emerald-200 overflow-hidden">
                                    <div class="px-3.5 py-2 bg-emerald-50 text-emerald-800 text-xs font-extrabold">
                                        Data Siap Disimpan (<span x-text="uploadPreview.valid_count"></span> item)
                                    </div>
                                    <div class="max-h-56 overflow-y-auto">
                                        <table class="w-full text-left text-[11px]">
                                            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-emerald-100">
                                                <tr>
                                                    <th class="py-2 px-3">SKU & Produk</th>
                                                    <th class="py-2 px-3">Mode</th>
                                                    <th class="py-2 px-3 text-right">Nilai Harga</th>
                                                    <th class="py-2 px-3 text-center">Min Qty</th>
                                                    <th class="py-2 px-3 text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <template x-for="vr in uploadPreview.valid_rows" :key="vr.row">
                                                    <tr>
                                                        <td class="py-1.5 px-3">
                                                            <span class="font-mono font-bold text-slate-800" x-text="vr.sku"></span>
                                                            <span class="block text-slate-500" x-text="vr.product_name"></span>
                                                        </td>
                                                        <td class="py-1.5 px-3 font-mono text-[10px]" x-text="vr.price_mode"></td>
                                                        <td class="py-1.5 px-3 text-right font-mono font-bold" x-text="'Rp ' + Number(vr.price_value).toLocaleString('id-ID')"></td>
                                                        <td class="py-1.5 px-3 text-center font-mono" x-text="vr.min_qty"></td>
                                                        <td class="py-1.5 px-3 text-center">
                                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold"
                                                                  :class="vr.action === 'UPDATE' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
                                                                  x-text="vr.action"></span>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </template>

                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" @click="showUploadModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">Batal</button>
                                <button type="button"
                                        @click="confirmUpload()"
                                        :disabled="uploadPreview.valid_count === 0 || isConfirmingUpload"
                                        class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-40 text-white font-bold rounded-xl text-xs cursor-pointer">
                                    <span x-text="isConfirmingUpload ? 'Menyimpan...' : 'Simpan ' + uploadPreview.valid_count + ' Item Valid'"></span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
    <script>
        function programMasterApp() {
            return {
                activeTab: 'programs',
                allPrograms: @json($programs),
                allProgramItems: @json($programItems),
                allProducts: @json($products),
                allClusters: @json($clusters),
                allTaps: @json($taps),

                // Filter Tab 1
                filterArea: '',
                filterCluster: '',
                searchProgram: '',
                programPage: 1,
                programPerPage: 10,

                // Tab 2 Selected Program
                selectedProgramId: '',
                todayStr: '{{ now()->toDateString() }}',

                // Modal Program
                showProgramModal: false,
                isProgramEdit: false,
                programFormAction: '',
                programForm: {},

                // Modal Item Program
                showItemModal: false,
                isItemEdit: false,
                itemFormAction: '',
                itemForm: {},
                itemProductTypeFilter: '',
                itemProductSearchText: '',
                itemProductDropdownOpen: false,
                itemProductError: '',

                // Modal Upload Excel Item Program
                showUploadModal: false,
                uploadFile: null,
                isPreviewingUpload: false,
                isConfirmingUpload: false,
                uploadPreview: null,
                uploadError: '',

                init() {
                    const params = new URLSearchParams(window.location.search);
                    if (params.has('tab') && ['programs', 'items'].includes(params.get('tab'))) {
                        this.activeTab = params.get('tab');
                    }
                    if (params.has('program_id')) {
                        this.selectedProgramId = params.get('program_id');
                    }
                    this.$watch('activeTab', () => this.refreshIcons());
                    this.refreshIcons();
                },

                get filterClusterOptions() {
                    if (!this.filterArea) return this.allClusters;
                    return this.allClusters.filter(c => String(c.area_id) === String(this.filterArea));
                },

                get modalClusterOptions() {
                    if (!this.programForm.area_id) return this.allClusters;
                    return this.allClusters.filter(c => String(c.area_id) === String(this.programForm.area_id));
                },

                get modalTapOptions() {
                    if (this.programForm.cluster_id) {
                        return this.allTaps.filter(t => String(t.cluster_id) === String(this.programForm.cluster_id));
                    }
                    if (this.programForm.area_id) {
                        return this.allTaps.filter(t => String(t.area_id) === String(this.programForm.area_id));
                    }
                    return this.allTaps;
                },

                get filteredPrograms() {
                    return this.allPrograms.filter(p => {
                        if (this.filterArea && String(p.area_id) !== String(this.filterArea)) return false;
                        if (this.filterCluster && String(p.cluster_id) !== String(this.filterCluster)) return false;
                        if (this.searchProgram) {
                            const q = this.searchProgram.toLowerCase();
                            const match = (p.code && p.code.toLowerCase().includes(q)) ||
                                          (p.name && p.name.toLowerCase().includes(q)) ||
                                          (p.cluster_name && p.cluster_name.toLowerCase().includes(q)) ||
                                          (p.tap_name && p.tap_name.toLowerCase().includes(q));
                            if (!match) return false;
                        }
                        return true;
                    });
                },

                get paginatedProgramIds() {
                    return this.filteredPrograms.map(p => p.id);
                },

                get selectedProgramObj() {
                    if (!this.selectedProgramId) return null;
                    return this.allPrograms.find(p => String(p.id) === String(this.selectedProgramId)) || null;
                },

                get selectedProgramMobileState() {
                    const p = this.selectedProgramObj;
                    if (!p) return null;
                    if (p.end_date && String(p.end_date) < this.todayStr) {
                        return {
                            type: 'EXPIRED',
                            badge: 'EXPIRED',
                            message: `Periode program sudah berakhir pada ${p.end_date}. Program ini TIDAK akan muncul di aplikasi mobile sampai tanggal berakhir diperpanjang atau dikosongkan.`,
                        };
                    }
                    if (p.start_date && String(p.start_date) > this.todayStr) {
                        return {
                            type: 'UPCOMING',
                            badge: 'BELUM MULAI',
                            message: `Program baru mulai berlaku pada ${p.start_date}. Program ini belum muncul di aplikasi mobile hingga tanggal mulai tiba.`,
                        };
                    }
                    if (p.status !== 'ACTIVE') {
                        return {
                            type: 'INACTIVE',
                            badge: 'NONAKTIF',
                            message: 'Status program saat ini NONAKTIF sehingga tidak akan muncul di aplikasi mobile.',
                        };
                    }
                    return { type: 'LIVE', badge: 'AKTIF', message: '' };
                },

                get selectedProgramItems() {
                    if (!this.selectedProgramId) return [];
                    return this.allProgramItems.filter(it => String(it.program_id) === String(this.selectedProgramId));
                },

                get itemProductTypeOptions() {
                    const map = new Map();
                    for (const p of this.allProducts) {
                        const key = String(p.category_code || p.type || 'LAINNYA').toUpperCase();
                        const label = String(p.category_name || p.type || 'Lainnya');
                        if (!map.has(key)) {
                            map.set(key, { key, label, count: 0 });
                        }
                        map.get(key).count++;
                    }
                    return Array.from(map.values()).sort((a, b) => a.label.localeCompare(b.label));
                },

                get filteredItemProducts() {
                    const typeFilter = String(this.itemProductTypeFilter || '').toUpperCase();
                    const q = String(this.itemProductSearchText || '').trim().toLowerCase();
                    return this.allProducts.filter(p => {
                        if (typeFilter) {
                            const pKey = String(p.category_code || p.type || 'LAINNYA').toUpperCase();
                            if (pKey !== typeFilter) return false;
                        }
                        if (q) {
                            const hay = `[${p.sku || ''}] ${p.name || ''} ${p.category_name || ''} ${p.type || ''}`.toLowerCase();
                            if (!hay.includes(q)) return false;
                        }
                        return true;
                    });
                },

                formatProductOptionLabel(prod) {
                    if (!prod) return '';
                    return `[${prod.sku}] ${prod.name}`;
                },

                selectItemProduct(prod) {
                    this.itemForm.product_id = String(prod.id);
                    this.itemProductSearchText = this.formatProductOptionLabel(prod);
                    this.itemProductDropdownOpen = false;
                    this.itemProductError = '';
                },

                clearItemProduct() {
                    this.itemForm.product_id = '';
                    this.itemProductSearchText = '';
                    this.itemProductDropdownOpen = true;
                    this.itemProductError = '';
                },

                validateItemFormSubmit(e) {
                    if (!this.itemForm.product_id) {
                        e.preventDefault();
                        this.itemProductError = 'Silakan pilih produk dari daftar terlebih dahulu.';
                        this.itemProductDropdownOpen = true;
                    }
                },

                goToProgramItems(programId) {
                    this.selectedProgramId = String(programId);
                    this.activeTab = 'items';
                    this.refreshIcons();
                },

                openProgramModal(item = null) {
                    if (item) {
                        this.isProgramEdit = true;
                        this.programFormAction = '/master/programs/update/' + item.id;
                        this.programForm = {
                            code: item.code || '',
                            name: item.name || '',
                            area_id: item.area_id ? String(item.area_id) : '',
                            cluster_id: item.cluster_id ? String(item.cluster_id) : '',
                            tap_id: item.tap_id ? String(item.tap_id) : '',
                            start_date: item.start_date || '',
                            end_date: item.end_date || '',
                            description: item.description || '',
                            status: item.status || 'ACTIVE',
                        };
                    } else {
                        this.isProgramEdit = false;
                        this.programFormAction = '{{ route('master.programs.store') }}';
                        this.programForm = {
                            code: '', name: '', area_id: '', cluster_id: '', tap_id: '',
                            start_date: '', end_date: '', description: '', status: 'ACTIVE',
                        };
                    }
                    this.showProgramModal = true;
                },

                openItemModal(item = null) {
                    if (!this.selectedProgramId) return;
                    this.itemProductTypeFilter = '';
                    this.itemProductDropdownOpen = false;
                    this.itemProductError = '';
                    if (item) {
                        this.isItemEdit = true;
                        this.itemFormAction = '/master/program-items/update/' + item.id;
                        this.itemForm = {
                            product_id: String(item.product_id),
                            price_mode: item.price_mode || 'FIXED',
                            price_value: item.price_value || 0,
                            min_qty: item.min_qty || 1,
                            notes: item.notes || '',
                        };
                        const matched = this.allProducts.find(p => String(p.id) === String(item.product_id));
                        this.itemProductSearchText = matched
                            ? this.formatProductOptionLabel(matched)
                            : `[${item.product_sku || ''}] ${item.product_name || ''}`.trim();
                    } else {
                        this.isItemEdit = false;
                        this.itemFormAction = '{{ route('master.program-items.store') }}';
                        this.itemForm = {
                            product_id: '', price_mode: 'FIXED', price_value: 0, min_qty: 1, notes: '',
                        };
                        this.itemProductSearchText = '';
                    }
                    this.showItemModal = true;
                },

                openUploadModal() {
                    if (!this.selectedProgramId) return;
                    this.uploadFile = null;
                    this.uploadPreview = null;
                    this.uploadError = '';
                    this.isPreviewingUpload = false;
                    this.isConfirmingUpload = false;
                    this.showUploadModal = true;
                    this.refreshIcons();
                },

                onUploadFileSelected(e) {
                    this.uploadFile = e.target.files[0] || null;
                    this.uploadPreview = null;
                    this.uploadError = '';
                },

                async previewUpload() {
                    if (!this.uploadFile || !this.selectedProgramId) return;
                    this.isPreviewingUpload = true;
                    this.uploadError = '';
                    this.uploadPreview = null;
                    try {
                        const fd = new FormData();
                        fd.append('program_id', this.selectedProgramId);
                        fd.append('file', this.uploadFile);
                        const res = await fetch('{{ route('master.program-items.preview-upload') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                                'Accept': 'application/json',
                            },
                            body: fd,
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.uploadError = data.message || 'Gagal memvalidasi file upload.';
                        } else {
                            this.uploadPreview = data;
                        }
                    } catch (err) {
                        this.uploadError = 'Terjadi kesalahan jaringan saat membaca file.';
                    } finally {
                        this.isPreviewingUpload = false;
                    }
                },

                async confirmUpload() {
                    if (!this.uploadPreview || !this.uploadPreview.valid_rows?.length) return;
                    this.isConfirmingUpload = true;
                    this.uploadError = '';
                    try {
                        const res = await fetch('{{ route('master.program-items.confirm-upload') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                program_id: this.selectedProgramId,
                                rows: this.uploadPreview.valid_rows,
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.uploadError = data.message || 'Gagal menyimpan data upload.';
                        } else {
                            window.location.href = data.redirect_url || window.location.href;
                        }
                    } catch (err) {
                        this.uploadError = 'Terjadi kesalahan jaringan saat menyimpan data.';
                    } finally {
                        this.isConfirmingUpload = false;
                    }
                },

                refreshIcons() {
                    this.$nextTick(() => {
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    });
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
