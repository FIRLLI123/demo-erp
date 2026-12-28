<x-app-layout>
    <x-slot name="title">Master Data Tim Sales</x-slot>
    <x-slot name="headerTitle">Master Data Tim Sales</x-slot>
    <x-slot name="badge">Sales Force • Types • Levels</x-slot>

    <div x-data="salesMasterApp()" class="pb-12">
        
        <!-- Tab Navigation Buttons -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs mb-6 overflow-hidden">
            <div class="border-b border-slate-200/80 px-6 pt-4 flex items-center justify-between gap-4 flex-wrap">
                <div class="flex gap-6 text-xs font-bold overflow-x-auto">
                    <button @click="activeTab = 'sales'" 
                            :class="activeTab === 'sales' ? 'text-purple-600 border-b-2 border-purple-600 pb-3 font-extrabold' : 'text-slate-500 hover:text-slate-800 pb-3 cursor-pointer'">
                        1. Data Tim Sales ({{ count($salesList) }})
                    </button>
                    <button @click="activeTab = 'mapping'" 
                            :class="activeTab === 'mapping' ? 'text-indigo-600 border-b-2 border-indigo-600 pb-3 font-extrabold' : 'text-slate-500 hover:text-slate-800 pb-3 cursor-pointer'"
                            class="flex items-center gap-1.5 whitespace-nowrap">
                        <span>2. Mapping Tim SPV</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono"
                              :class="activeTab === 'mapping' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600'"
                              x-text="allSpvs.length"></span>
                        <template x-if="allUnassignedActiveSales.length > 0">
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200"
                                  :title="allUnassignedActiveSales.length + ' Sales aktif belum memiliki SPV'"
                                  x-text="allUnassignedActiveSales.length + ' belum SPV'"></span>
                        </template>
                    </button>
                    <button @click="activeTab = 'types'" 
                            :class="activeTab === 'types' ? 'text-purple-600 border-b-2 border-purple-600 pb-3 font-extrabold' : 'text-slate-500 hover:text-slate-800 pb-3 cursor-pointer'">
                        3. Master Tipe Sales ({{ count($salesTypes) }})
                    </button>
                    <button @click="activeTab = 'levels'" 
                            :class="activeTab === 'levels' ? 'text-purple-600 border-b-2 border-purple-600 pb-3 font-extrabold' : 'text-slate-500 hover:text-slate-800 pb-3 cursor-pointer'">
                        4. Master Level Sales ({{ count($salesLevels) }})
                    </button>
                </div>

                <!-- Action Button Contextual to Tab -->
                <div class="pb-3 flex items-center gap-2">
                    <a x-show="activeTab === 'sales'"
                       :href="'{{ route('master.export', 'sales') }}?' + new URLSearchParams({ q: searchSales || '' }).toString()"
                       class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                        <span>Export Excel</span>
                    </a>
                    @can('master.create')
                    <template x-if="activeTab === 'sales'">
                        <button type="button" 
                                @click="createOpen = !createOpen" 
                                class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all active:scale-95 cursor-pointer">
                            <i data-lucide="user-plus" class="w-4 h-4 text-emerald-400"></i>
                            <span x-text="createOpen ? 'Tutup Form' : '+ Tambah Sales Baru'"></span>
                        </button>
                    </template>
                    <template x-if="activeTab === 'types'">
                        <button type="button" 
                                @click="openTypeModal()" 
                                class="px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all active:scale-95 cursor-pointer">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>+ Tambah Tipe Sales</span>
                        </button>
                    </template>
                    <template x-if="activeTab === 'levels'">
                        <button type="button" 
                                @click="openLevelModal()" 
                                class="px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all active:scale-95 cursor-pointer">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>+ Tambah Level Sales</span>
                        </button>
                    </template>
                    @endcan
                </div>
            </div>
        </div>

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

        <!-- ============================================================= -->
        <!-- TAB 1: DATA TIM SALES                                         -->
        <!-- ============================================================= -->
        <div x-show="activeTab === 'sales'">
            
            <!-- FORM TAMBAH SALES BARU (COLLAPSIBLE) -->
            <div x-show="createOpen" x-cloak x-transition class="mb-6 bg-white rounded-2xl border-2 border-emerald-500/40 p-6 shadow-lg">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-emerald-100 text-emerald-700">
                            <i data-lucide="user-plus" class="w-4 h-4"></i>
                        </span>
                        <h3 class="font-extrabold text-slate-900 text-sm">Pendaftaran Sales Baru</h3>
                    </div>
                    <button @click="createOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('master.sales-team.store') }}">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 mb-4">
                        
                        <!-- 0. Kode Sales (Custom / Auto) -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-700">Kode Sales</label>
                                <span class="text-[10px] text-slate-400">Opsional (kosong = auto)</span>
                            </div>
                            <input type="text" name="code" maxlength="50" placeholder="Contoh: SF-BGR-001 (atau kosongkan)" class="w-full text-xs font-mono font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- 1. Nama Lengkap -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sales <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" required placeholder="Contoh: Andi Pratama" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- 2. No Telepon / WA -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp / HP <span class="text-rose-500">*</span></label>
                            <input type="text" name="phone" required placeholder="0812xxxxxxxx" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- 3. Email Sales -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" placeholder="sales@distripos.com" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- 4. Penugasan TAP -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kantor TAP Induk <span class="text-rose-500">*</span></label>
                            <select name="tap_id" x-model="createTapId" @change="onCreateTapChange()" required class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                                @foreach($taps as $tap)
                                    <option value="{{ $tap->id }}">{{ $tap->name }} ({{ $tap->cluster_name ?? '' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 5. Tipe Sales (Dinamis dari Master Tipe) -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-xs font-bold text-slate-700">Tipe Sales</label>
                                <button type="button" @click="activeTab = 'types'; openTypeModal()" class="text-[10px] font-bold text-purple-600 hover:underline cursor-pointer">
                                    + Kelola Tipe
                                </button>
                            </div>
                            <select name="sales_type" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                                @foreach($salesTypes as $st)
                                    <option value="{{ $st->type_name }}">{{ $st->type_name }} {{ $st->type_desc ? '('.$st->type_desc.')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 6. Level Sales (Dinamis dari Master Level) -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-xs font-bold text-slate-700">Level Jabatan</label>
                                <button type="button" @click="activeTab = 'levels'; openLevelModal()" class="text-[10px] font-bold text-purple-600 hover:underline cursor-pointer">
                                    + Kelola Level
                                </button>
                            </div>
                            <select name="sales_level" x-model="createLevel" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                                @foreach($salesLevels as $sl)
                                    <option value="{{ $sl->level_name }}">{{ $sl->level_name }} {{ $sl->level_desc ? '('.$sl->level_desc.')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 6b. Supervisor (SPV) - Khusus Level SALES (Wajib 1 TAP) -->
                        <div x-show="createLevel === 'SALES'" x-cloak>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-700">Supervisor (SPV)</label>
                                <span class="text-[10px] font-semibold text-indigo-600">Wajib 1 TAP</span>
                            </div>
                            <select name="supervisor_id" x-model="createSupervisorId" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                                <option value="">-- Belum Ditentukan --</option>
                                <template x-for="spv in createSpvOptions" :key="'cspv-' + spv.id">
                                    <option :value="spv.id" x-text="'[' + spv.code + '] ' + spv.name + ' (' + spv.tap_name + ')'"></option>
                                </template>
                            </select>
                            <p x-show="createSpvOptions.length === 0" class="text-[10px] text-amber-600 mt-1">Belum ada SPV pada TAP yang dipilih.</p>
                        </div>

                        <!-- 7. Plafon Limit Stok Kanvas (Rp) -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Plafon Limit Stok (Rp)</label>
                            <input type="number" name="sales_limit" value="20000000" min="0" step="500000" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none font-mono">
                        </div>

                        <!-- 8. No HP Seller Bakulku / Digipos -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No HP Digipos / Bakulku</label>
                            <input type="text" name="bakulku_phone" placeholder="0813xxxxxxxx" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none font-mono">
                        </div>

                        <!-- 9. Tipe NGRS -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tipe NGRS</label>
                            <select name="ngrs_type" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                                <option value="Digipos">Digipos</option>
                                <option value="MKIOS">MKIOS</option>
                                <option value="Bulk">Bulk Transaksi</option>
                            </select>
                        </div>

                        <!-- 10. Alamat Domisili -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Domisili</label>
                            <input type="text" name="address" placeholder="Alamat rumah / domisili sales" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                        </div>

                        <!-- 11. Status Kehadiran -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kehadiran Hari Ini</label>
                            <select name="hadir" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                                <option value="1">HADIR (Aktif Bertugas)</option>
                                <option value="0">LIBUR / CUTI / IZIN</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="createOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Simpan Sales</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- FILTER WILAYAH & TIPE SALES CLIENT-SIDE (REUSABLE UI) -->
            <x-filter-territory
                tab="sales"
                :show-area="true"
                :show-cluster="true"
                :show-tap="true"
                :show-type="true"
                type-mode="sales"
                :sales-types="$salesTypes"
                :show-search="false"
                :areas="$areas"
                :clusters="$clusters"
                :taps="$taps" />

            <!-- TABEL MASTER SALES -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-800">Daftar Tenaga Sales Force</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200 text-slate-700" x-text="filteredCount + ' Sales'"></span>
                    </div>
                    <x-search-input model="searchSales" placeholder="Cari nama, kode SLS, no HP, TAP..." width="w-full sm:w-72" />
                </div>
                <div class="overflow-x-auto" x-show="filteredCount > 0">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Sales Force</th>
                                <th class="py-3 px-4">Tipe & Level</th>
                                <th class="py-3 px-4">Wilayah TAP & Gudang</th>
                                {{-- Disembunyikan sesuai permintaan user: Plafon Limit Stok & Akun Digipos / Bakulku
                                <th class="py-3 px-4 text-right">Plafon Limit Stok</th>
                                <th class="py-3 px-4">Akun Digipos / Bakulku</th>
                                --}}
                                <th class="py-3 px-4 text-center">Presensi</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach($salesList as $s)
                                <tr x-show="paginatedSalesIds.includes({{ $s->id }})" 
                                    x-transition
                                    class="hover:bg-slate-50/80 transition-colors">
                                    
                                    <!-- 1. Sales Person Name & Code (BERSIH DARI INFORMASI ALAMAT DUMMY) -->
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-purple-700 to-indigo-800 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                                {{ strtoupper(substr($s->name, 0, 2)) }}
                                            </div>
                                            <div>
                                                <span class="font-extrabold text-slate-900 block text-xs">{{ $s->name }}</span>
                                                <div class="flex items-center gap-2 mt-0.5">
                                                    <span class="px-1.5 py-0.2 rounded font-mono font-bold text-[10px] bg-purple-50 text-purple-700 border border-purple-200">
                                                        {{ $s->code }}
                                                    </span>
                                                    <span class="text-[11px] text-slate-500 font-mono">{{ $s->phone }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 2. Tipe & Level Sales + SPV / Tim -->
                                    <td class="py-3.5 px-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                                {{ $s->sales_type }}
                                            </span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold {{ strtoupper((string)$s->sales_level) === 'SPV' ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                {{ $s->sales_level }}
                                            </span>
                                        </div>
                                        @if(strtoupper((string)$s->sales_level) === 'SALES')
                                            <div class="mt-1">
                                                @if(!empty($s->supervisor_name))
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                        <i data-lucide="user-check" class="w-3 h-3"></i>
                                                        <span>SPV: {{ $s->supervisor_name }}</span>
                                                    </span>
                                                @else
                                                    <span class="text-[10px] text-slate-400 italic">Belum ada SPV</span>
                                                @endif
                                            </div>
                                        @elseif(strtoupper((string)$s->sales_level) === 'SPV')
                                            <div class="mt-1">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <i data-lucide="users" class="w-3 h-3"></i>
                                                    <span>{{ $s->subordinate_count ?? 0 }} Sales Binaan</span>
                                                </span>
                                            </div>
                                        @endif
                                    </td>

                                    <!-- 3. Wilayah TAP & Gudang Kanvas -->
                                    <td class="py-3.5 px-4">
                                        <div>
                                            <span class="font-bold text-slate-800 block">{{ $s->tap_name }}</span>
                                            <span class="text-[10px] text-slate-400 font-medium">{{ $s->cluster_name }} &bull; {{ $s->area_name }}</span>
                                            <div class="mt-1">
                                                @if($s->warehouse_name)
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200 inline-flex items-center gap-1">
                                                        <i data-lucide="truck" class="w-3 h-3"></i>
                                                        <span class="truncate max-w-[140px]">{{ $s->warehouse_name }}</span>
                                                    </span>
                                                @else
                                                    <span class="text-slate-400 italic text-[10px]">Tanpa Gudang</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Disembunyikan sesuai permintaan user: Plafon Limit Stok & Akun Digipos / Bakulku
                                    <!-- 4. Plafon Limit Stok & Sisa Limit -->
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="space-y-0.5">
                                            <span class="text-xs font-bold text-slate-900 block font-mono">
                                                <x-money :value="$s->sales_limit" />
                                            </span>
                                            <span class="text-[10px] text-emerald-700 font-semibold block font-mono">
                                                Sisa: <x-money :value="$s->sisa_limit" />
                                            </span>
                                        </div>
                                    </td>

                                    <!-- 5. Akun Digipos & Bakulku -->
                                    <td class="py-3.5 px-4">
                                        <div class="space-y-0.5">
                                            <span class="font-mono text-xs text-slate-800 block font-semibold">
                                                {{ $s->bakulku_phone ?? '-' }}
                                            </span>
                                            <span class="text-[10px] px-1.5 py-0.2 rounded font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                {{ $s->ngrs_type ?? 'Digipos' }}
                                            </span>
                                        </div>
                                    </td>
                                    --}}

                                    <!-- 6. Presensi Kehadiran -->
                                    <td class="py-3.5 px-4 text-center">
                                        @if($s->hadir)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                <span>Hadir</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                <span>Absen</span>
                                            </span>
                                        @endif
                                    </td>

                                    <!-- 7. Status Keaktifan Toggle -->
                                    <td class="py-3.5 px-4 text-center">
                                        <x-master-status-toggle entity="sales" :id="$s->id" :name="$s->name" :active="$s->status === 'ACTIVE'" />
                                    </td>

                                    <!-- 8. Tombol Aksi -->
                                    <td class="py-3.5 px-4 text-center">
                                        @can('master.edit')
                                        <div class="flex items-center justify-center gap-1.5">
                                            @if(strtoupper((string)$s->sales_level) === 'SPV')
                                            <button type="button"
                                                    @click.stop="openSpvTeamModal({{ $s->id }})"
                                                    class="px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1"
                                                    title="Pilih daftar sales di bawah SPV ini">
                                                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                                <span>Tim</span>
                                            </button>
                                            @endif
                                            <button type="button" 
                                                    @click.stop="openEditModalById({{ $s->id }})" 
                                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-purple-50 hover:text-purple-700 hover:border-purple-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                                                Edit
                                            </button>
                                        </div>
                                        @else
                                        <span class="text-[10px] text-slate-400">-</span>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <!-- Pagination Bar Tim Sales -->
                    <div class="p-4 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                        <div class="flex items-center gap-3">
                            <div>
                                Menampilkan <strong class="text-slate-800" x-text="salesPaginationStart"></strong> - <strong class="text-slate-800" x-text="salesPaginationEnd"></strong> dari <strong class="text-slate-800" x-text="filteredCount"></strong> data Sales
                            </div>
                            <span class="text-slate-300">|</span>
                            <label class="flex items-center gap-1.5 text-xs">
                                <span>Baris:</span>
                                <select x-model="salesPerPage" @change="salesPage = 1" class="border border-slate-200 rounded-lg px-2 py-1 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-1 focus:ring-purple-500">
                                    <option value="10">10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="ALL">Semua</option>
                                </select>
                            </label>
                        </div>

                        <!-- Page Navigation Buttons -->
                        <div class="flex items-center gap-1" x-show="totalSalesPages > 1">
                            <button type="button" 
                                    @click="salesPage = Math.max(1, salesPage - 1)" 
                                    :disabled="salesPage === 1"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed text-xs font-bold transition-all flex items-center gap-1">
                                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                                <span>Prev</span>
                            </button>

                            <template x-for="(p, idx) in displayedSalesPages" :key="idx">
                                <button type="button"
                                        @click="if (p !== '...') salesPage = p"
                                        :disabled="p === '...'"
                                        :class="salesPage === p ? 'bg-purple-600 text-white font-extrabold border-purple-600 shadow-xs' : (p === '...' ? 'cursor-default border-transparent text-slate-400' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100 font-semibold')"
                                        class="min-w-[30px] h-7 px-1.5 rounded-lg border text-xs flex items-center justify-center transition-all"
                                        x-text="p">
                                </button>
                            </template>

                            <button type="button" 
                                    @click="salesPage = Math.min(totalSalesPages, salesPage + 1)" 
                                    :disabled="salesPage === totalSalesPages"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed text-xs font-bold transition-all flex items-center gap-1">
                                <span>Next</span>
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State jika hasil filter sales nihil -->
                <div x-show="filteredCount === 0" x-cloak class="p-8">
                    <x-empty-state 
                        icon="filter-x"
                        title="Sales Tidak Ditemukan"
                        subtitle="Tidak ada personel sales yang cocok dengan kombinasi filter wilayah dan tipe ini."
                        action-click="resetFilter()"
                        action-label="Reset Semua Filter"
                        action-icon="rotate-ccw" />
                </div>
            </div>

        </div>

        <!-- ============================================================= -->
        <!-- TAB 2: MASTER SALES TYPE                                      -->
        <!-- ============================================================= -->
        <div x-show="activeTab === 'types'" x-cloak>
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm">Daftar Tipe Saluran Penjualan (Sales Type)</h3>
                        <p class="text-xs text-slate-500">Tipe saluran kerja sales (misal: SF, DS, Sales Event, Sales NGRS, Sales Indihome).</p>
                    </div>
                    <x-search-input model="searchType" placeholder="Cari tipe sales..." width="w-full sm:w-60" accent="purple" />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 w-16">ID</th>
                                <th class="py-3 px-4">Kode Tipe Sales</th>
                                <th class="py-3 px-4">Deskripsi / Keterangan</th>
                                <th class="py-3 px-4 text-center">Jumlah Personel</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach($salesTypes as $st)
                                @php
                                    $countSales = $salesList->where('sales_type', $st->type_name)->count();
                                @endphp
                                <tr x-show="isTypeVisible({{ json_encode($st) }})"
                                    class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-4 font-mono font-bold text-slate-400">#{{ $st->id }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            {{ $st->type_name }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-700">
                                        {{ $st->type_desc ?? '-' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold font-mono {{ $countSales > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $countSales }} Sales
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <x-master-status-toggle entity="sales_types" :id="$st->id" :name="$st->type_name" :active="$st->status === 'ACTIVE'" />
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @can('master.edit')
                                        <div class="flex items-center justify-center gap-1">
                                            <button type="button" 
                                                    @click.stop="openTypeModal(@js($st))" 
                                                    class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-purple-50 hover:text-purple-600 text-slate-600 transition-colors cursor-pointer"
                                                    title="Edit Tipe">
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <form method="POST" action="{{ route('master.sales-types.delete', $st->id) }}" onsubmit="return confirm('Hapus tipe sales {{ $st->type_name }}?')">
                                                @csrf
                                                <button type="submit" 
                                                        class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 hover:text-rose-600 text-slate-400 transition-colors cursor-pointer"
                                                        title="Hapus Tipe">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                        @else
                                        <span class="text-[10px] text-slate-400">-</span>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================================= -->
        <!-- TAB 3: MASTER SALES LEVEL                                     -->
        <!-- ============================================================= -->
        <div x-show="activeTab === 'levels'" x-cloak>
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm">Daftar Jenjang Jabatan Sales (Sales Level)</h3>
                        <p class="text-xs text-slate-500">Struktur level/jabatan tenaga penjualan (misal: SALES, SPV, BM, GM).</p>
                    </div>
                    <x-search-input model="searchLevel" placeholder="Cari level sales..." width="w-full sm:w-60" accent="purple" />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 w-16">ID</th>
                                <th class="py-3 px-4">Level Name (Kode)</th>
                                <th class="py-3 px-4">Level Description</th>
                                <th class="py-3 px-4 text-center">Jumlah Personel</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach($salesLevels as $sl)
                                @php
                                    $countLevel = $salesList->where('sales_level', $sl->level_name)->count();
                                @endphp
                                <tr x-show="isLevelVisible({{ json_encode($sl) }})"
                                    class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-4 font-mono font-bold text-slate-400">#{{ $sl->id }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            {{ $sl->level_name }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">
                                        {{ $sl->level_desc ?? '-' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold font-mono {{ $countLevel > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $countLevel }} Sales
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <x-master-status-toggle entity="sales_levels" :id="$sl->id" :name="$sl->level_name" :active="$sl->status === 'ACTIVE'" />
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @can('master.edit')
                                        <div class="flex items-center justify-center gap-1">
                                            <button type="button" 
                                                    @click.stop="openLevelModal(@js($sl))" 
                                                    class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-purple-50 hover:text-purple-600 text-slate-600 transition-colors cursor-pointer"
                                                    title="Edit Level">
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <form method="POST" action="{{ route('master.sales-levels.delete', $sl->id) }}" onsubmit="return confirm('Hapus level sales {{ $sl->level_name }}?')">
                                                @csrf
                                                <button type="submit" 
                                                        class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 hover:text-rose-600 text-slate-400 transition-colors cursor-pointer"
                                                        title="Hapus Level">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                        @else
                                        <span class="text-[10px] text-slate-400">-</span>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================================= -->
        <!-- TAB 2: MAPPING TIM SPV (DRAG & DROP 2 KOLOM + SIMPAN MANUAL)  -->
        <!-- ============================================================= -->
        <div x-show="activeTab === 'mapping'" x-cloak class="space-y-4">

            <!-- Filter & Ringkasan Bar -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <span class="p-1.5 rounded-lg bg-indigo-100 text-indigo-700">
                                <i data-lucide="git-branch" class="w-4 h-4"></i>
                            </span>
                            Mapping Tim SPV &amp; Sales Binaan
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">
                            <strong>Tarik (drag)</strong> nama sales dari panel kiri ke kartu SPV yang <strong>1 TAP</strong>, pindah antar kartu SPV, atau tarik kembali ke kiri / klik <strong>&times;</strong> untuk melepas SPV. Lalu klik <strong>Simpan Perubahan</strong>.
                        </p>
                    </div>

                    <!-- Mini KPI Pills -->
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <div class="px-3 py-1.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-800 font-bold">
                            <span class="font-mono" x-text="filteredSpvs.length"></span> SPV
                        </div>
                        <div class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">
                            <span class="font-mono" x-text="mappedSalesCount"></span> Sales Terpetakan
                        </div>
                        <div class="px-3 py-1.5 rounded-xl font-bold border"
                             :class="unassignedActiveSales.length > 0 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-500'">
                            <span class="font-mono" x-text="unassignedActiveSales.length"></span> Belum Punya SPV
                        </div>
                    </div>
                </div>

                <!-- Filter Controls (100% Client-Side) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4 pt-4 border-t border-slate-100">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Filter Kantor TAP</label>
                        <select x-model="mappingTapFilter" class="w-full text-xs font-bold bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="">Semua TAP ({{ count($taps) }})</option>
                            @foreach($taps as $tap)
                                <option value="{{ $tap->id }}">{{ $tap->name }} ({{ $tap->cluster_name ?? '' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Cari SPV / Sales / TAP</label>
                        <div class="relative">
                            <input type="text"
                                   x-model="mappingSearch"
                                   placeholder="Ketik nama SPV, kode SLS, nama sales binaan, atau nama TAP..."
                                   class="w-full text-xs font-semibold bg-slate-50 border border-slate-300 rounded-xl pl-3.5 pr-9 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <button type="button"
                                    x-show="mappingSearch"
                                    @click="mappingSearch = ''"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer text-sm font-bold">&times;</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inline Warning Notice (misal drop ke beda TAP) -->
            <div x-show="mappingNotice"
                 x-transition
                 class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold shadow-2xs">
                <div class="flex items-center gap-2">
                    <i data-lucide="shield-alert" class="w-4 h-4 shrink-0 text-rose-600"></i>
                    <span x-text="mappingNotice"></span>
                </div>
                <button type="button" @click="mappingNotice = ''" class="text-rose-500 hover:text-rose-700 font-bold text-sm cursor-pointer">&times;</button>
            </div>

            <!-- Sticky Action Bar: Simpan Perubahan Mapping (Opsi B: Simpan Manual) -->
            @can('master.edit')
            <div x-show="pendingMappingChanges.length > 0"
                 x-transition
                 class="sticky top-16 z-30 flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-3.5 rounded-2xl bg-slate-900 text-white shadow-xl border border-indigo-400/40">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-400/20 text-amber-300 font-mono font-extrabold text-xs border border-amber-400/30"
                          x-text="pendingMappingChanges.length"></span>
                    <div>
                        <div class="text-xs font-extrabold">
                            <span x-text="pendingMappingChanges.length"></span> perubahan mapping belum disimpan
                        </div>
                        <div class="text-[11px] text-slate-300">
                            Periksa kembali susunan tim SPV, lalu klik tombol simpan di samping kanan.
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            @click="resetMappingChanges()"
                            class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 font-bold text-xs transition-colors cursor-pointer">
                        Batal / Reset
                    </button>
                    <form method="POST" action="{{ route('master.sales-team.bulk-mapping') }}" class="inline">
                        @csrf
                        <input type="hidden" name="changes_json" :value="JSON.stringify(pendingMappingChanges)">
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs flex items-center gap-1.5 shadow-md transition-all active:scale-95 cursor-pointer">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i>
                            <span>Simpan Perubahan Mapping</span>
                        </button>
                    </form>
                </div>
            </div>
            @endcan

            <!-- SPLIT 2 KOLOM (Opsi 2): KIRI = BELUM PUNYA SPV | KANAN = GRID CARD SPV -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                <!-- KOLOM KIRI: DAFTAR SALES BELUM PUNYA SPV (DRAGGABLE + DROP ZONE LEPAS SPV) -->
                <div class="lg:col-span-4 lg:sticky lg:top-20">
                    <div @dragover="onUnassignedDragOver($event)"
                         @dragleave="onZoneDragLeave('unassigned')"
                         @drop="onUnassignedDrop($event)"
                         class="bg-white rounded-2xl border-2 transition-all overflow-hidden shadow-xs"
                         :class="dragOverZone === 'unassigned'
                            ? 'border-amber-500 ring-4 ring-amber-400/25 bg-amber-50/40'
                            : (draggingSales && draggingSales.supervisor_id ? 'border-dashed border-amber-400' : 'border-slate-200/90')">

                        <!-- Header Kolom Kiri -->
                        <div class="p-4 border-b border-slate-100 bg-amber-50/70">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="p-1.5 rounded-lg bg-amber-200/80 text-amber-800 shrink-0">
                                        <i data-lucide="user-x" class="w-4 h-4"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-xs font-extrabold text-amber-950 truncate">Sales Belum Punya SPV</h3>
                                        <p class="text-[10px] text-amber-800/85">Tarik ke kartu SPV di kanan (1 TAP)</p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-extrabold shrink-0"
                                      :class="unassignedActiveSales.length > 0 ? 'bg-amber-200 text-amber-900' : 'bg-emerald-100 text-emerald-700'"
                                      x-text="unassignedActiveSales.length"></span>
                            </div>

                            <!-- Drop Hint saat drag sales dari kartu SPV -->
                            <div x-show="draggingSales && draggingSales.supervisor_id"
                                 class="mt-2.5 px-3 py-2 rounded-xl bg-amber-100 border border-dashed border-amber-400 text-[11px] font-bold text-amber-900 text-center">
                                Lepas di sini untuk melepas <span x-text="draggingSales ? draggingSales.name : ''"></span> dari SPV
                            </div>
                        </div>

                        <!-- List Draggable Sales Belum Punya SPV -->
                        <div class="p-3 space-y-2 max-h-[64vh] overflow-y-auto">
                            <template x-for="us in unassignedActiveSales" :key="'unassigned-' + us.id">
                                <div draggable="true"
                                     @dragstart="onSalesDragStart($event, us)"
                                     @dragend="onSalesDragEnd()"
                                     class="group flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 hover:bg-indigo-50/70 border transition-all cursor-grab active:cursor-grabbing select-none"
                                     :class="draggingSales && draggingSales.id === us.id
                                        ? 'opacity-40 border-indigo-400 scale-98'
                                        : (isSalesMappingDirty(us) ? 'border-amber-400 bg-amber-50/60' : 'border-slate-200/80 hover:border-indigo-300')">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="text-slate-300 group-hover:text-indigo-500 font-bold text-sm leading-none shrink-0" title="Tarik ke kartu SPV">&#8942;&#8942;</span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-xs font-extrabold text-slate-800 truncate" x-text="us.name"></span>
                                                <span x-show="isSalesMappingDirty(us)" class="px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[9px] font-extrabold shrink-0">Dilepas</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 flex items-center gap-1.5 flex-wrap mt-0.5">
                                                <span class="font-mono font-bold text-amber-700" x-text="us.code"></span>
                                                <span>&bull;</span>
                                                <span class="font-semibold text-slate-600" x-text="us.tap_name"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <span x-show="!hasSpvInTap(us.tap_id)"
                                              class="text-[9px] px-1.5 py-0.5 rounded bg-rose-50 text-rose-600 font-bold border border-rose-200"
                                              title="Belum ada personel berlevel SPV di TAP ini">No SPV</span>
                                    </div>
                                </div>
                            </template>

                            <!-- Empty state jika semua sales sudah punya SPV -->
                            <div x-show="unassignedActiveSales.length === 0" class="py-8 px-4 text-center">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-2">
                                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                                </div>
                                <p class="text-xs font-bold text-slate-700">Semua Sales Sudah Punya SPV</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">Tarik sales dari kartu SPV di kanan ke area ini jika ingin melepas SPV-nya.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: GRID KARTU SPV (DROP ZONES) -->
                <div class="lg:col-span-8">
                    <div x-show="filteredSpvs.length > 0" class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                        <template x-for="spv in filteredSpvs" :key="'spv-card-' + spv.id">
                            <div @dragover="onSpvDragOver($event, spv)"
                                 @dragleave="onZoneDragLeave('spv-' + spv.id)"
                                 @drop="onSpvDrop($event, spv)"
                                 class="bg-white rounded-2xl border-2 shadow-xs transition-all flex flex-col overflow-hidden"
                                 :class="{
                                    'border-indigo-500 ring-4 ring-indigo-500/20 scale-[1.01]': dragOverZone === ('spv-' + spv.id),
                                    'border-dashed border-emerald-400 bg-emerald-50/20': dragOverZone !== ('spv-' + spv.id) && canDropOnSpv(spv),
                                    'opacity-45 border-slate-200': isWrongTapForSpv(spv),
                                    'border-slate-200/80 hover:border-indigo-300': !draggingSales || (!canDropOnSpv(spv) && !isWrongTapForSpv(spv))
                                 }">

                                <!-- Card Header -->
                                <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-extrabold text-xs shrink-0 shadow-xs"
                                                 x-text="(spv.name || 'S').substring(0, 2).toUpperCase()"></div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <h3 class="text-sm font-extrabold text-slate-900 truncate" x-text="spv.name"></h3>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                                          :class="spv.status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                                          x-text="spv.status"></span>
                                                </div>
                                                <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5 flex-wrap">
                                                    <span class="font-mono font-bold text-indigo-700" x-text="spv.code"></span>
                                                    <span>&bull;</span>
                                                    <span class="font-semibold text-slate-700" x-text="spv.tap_name"></span>
                                                </div>
                                            </div>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold font-mono shrink-0"
                                              :class="getSpvMembers(spv).length > 0 ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-500'"
                                              x-text="getSpvMembers(spv).length + ' Sales'"></span>
                                    </div>

                                    <!-- Drop Hint Banner saat drag sales 1-TAP -->
                                    <div x-show="canDropOnSpv(spv)"
                                         class="mt-2.5 px-3 py-1.5 rounded-xl text-[11px] font-bold text-center transition-colors"
                                         :class="dragOverZone === ('spv-' + spv.id) ? 'bg-indigo-600 text-white' : 'bg-emerald-100/80 text-emerald-800 border border-dashed border-emerald-400'">
                                        Lepas di sini untuk memindahkan <span x-text="draggingSales ? draggingSales.name : ''"></span> ke tim ini
                                    </div>
                                    <div x-show="isWrongTapForSpv(spv)"
                                         class="mt-2.5 px-3 py-1 rounded-xl bg-slate-100 text-[10px] font-semibold text-slate-500 text-center">
                                        Beda TAP (khusus <span x-text="spv.tap_name"></span>)
                                    </div>
                                </div>

                                <!-- Card Body: List Sales Binaan (Setiap item draggable ke SPV lain / kiri + tombol X lepas) -->
                                <div class="p-4 flex-1">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                                        Anggota Tim (1 TAP: <span class="text-slate-600" x-text="spv.tap_name"></span>)
                                    </div>

                                    <div x-show="getSpvMembers(spv).length > 0" class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                                        <template x-for="m in getSpvMembers(spv)" :key="'mem-' + spv.id + '-' + m.id">
                                            <div draggable="true"
                                                 @dragstart="onSalesDragStart($event, m)"
                                                 @dragend="onSalesDragEnd()"
                                                 class="group flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl border text-xs transition-all cursor-grab active:cursor-grabbing select-none"
                                                 :class="draggingSales && draggingSales.id === m.id
                                                    ? 'opacity-40 border-indigo-400 bg-indigo-50'
                                                    : (isSalesMappingDirty(m) ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50 hover:bg-indigo-50/60 border-slate-200/70 hover:border-indigo-300')">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="text-slate-300 group-hover:text-indigo-500 font-bold text-sm leading-none shrink-0" title="Tarik untuk pindah SPV atau lepas">&#8942;&#8942;</span>
                                                    <div class="min-w-0">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="font-bold text-slate-800 truncate" x-text="m.name"></span>
                                                            <span x-show="isSalesMappingDirty(m)" class="px-1.5 py-0.5 rounded bg-emerald-200 text-emerald-900 text-[9px] font-extrabold shrink-0">Baru</span>
                                                        </div>
                                                        <div class="text-[10px] text-slate-500 font-mono" x-text="m.code + ' • ' + (m.sales_type || 'SALES')"></div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold"
                                                          :class="m.status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-200 text-slate-600'"
                                                          x-text="m.status"></span>
                                                    @can('master.edit')
                                                    <button type="button"
                                                            @click.stop="unassignSalesFromSpv(m.id)"
                                                            title="Lepas sales ini dari SPV"
                                                            class="w-5 h-5 rounded-md bg-white hover:bg-rose-100 text-slate-400 hover:text-rose-600 border border-slate-200 hover:border-rose-300 flex items-center justify-center font-bold text-xs transition-colors cursor-pointer">&times;</button>
                                                    @endcan
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <div x-show="getSpvMembers(spv).length === 0" class="py-7 px-3 text-center rounded-xl border border-dashed border-slate-200 bg-slate-50/40">
                                        <p class="text-xs text-slate-400 font-medium">Belum ada sales binaan.</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">Tarik sales dari panel kiri ke kartu ini, atau klik tombol Kelola Anggota Tim.</p>
                                    </div>
                                </div>

                                <!-- Card Footer -->
                                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/40 flex items-center justify-between gap-2">
                                    <span class="text-[10px] text-slate-500" x-text="getSameTapSalesCount(spv.tap_id) + ' kandidat di TAP ini'"></span>
                                    @can('master.edit')
                                    <button type="button"
                                            @click.stop="openSpvTeamModal(spv.id)"
                                            class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-2xs transition-all active:scale-95 cursor-pointer">
                                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                        <span>Kelola Anggota Tim</span>
                                    </button>
                                    @endcan
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Empty State Jika Tidak Ada SPV -->
                    <div x-show="filteredSpvs.length === 0" class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                            <i data-lucide="users" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-700">Tidak Ada Data SPV Ditemukan</h3>
                        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                            Pastikan sudah ada personel dengan Level Jabatan <strong>SPV</strong> pada tab <em>1. Data Tim Sales</em>, atau ubah filter TAP/pencarian Anda.
                        </p>
                        @can('master.create')
                        <button type="button"
                                @click="activeTab = 'sales'; createOpen = true; createLevel = 'SPV';"
                                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs shadow-xs transition-all cursor-pointer">
                            <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Personel SPV Baru</span>
                        </button>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================= -->
        <!-- MODAL EDIT SALES                                              -->
        <!-- ============================================================= -->
        <template x-if="editModalOpen && editData">
            <div @click.self="editModalOpen = false" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 shrink-0">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold">
                                <i data-lucide="user-cog" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-slate-900 text-sm">Edit Profil Sales [<span x-text="editData.code"></span>]</h3>
                                <p class="text-[11px] text-slate-400 font-mono" x-text="editData.name"></p>
                            </div>
                        </div>
                        <button @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                    </div>

                    <form :action="'/master/sales-team/update/' + editData.id" method="POST" class="overflow-y-auto pr-1 flex-1 space-y-3.5">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Sales <span class="text-rose-500">*</span></label>
                                <input type="text" name="code" x-model="editData.code" required maxlength="50" class="w-full text-xs font-mono font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-500/20">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sales <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" x-model="editData.name" required class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Telepon / WA</label>
                                <input type="text" name="phone" x-model="editData.phone" required class="w-full text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Email Sales</label>
                                <input type="email" name="email" x-model="editData.email" class="w-full text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Penugasan TAP</label>
                                <select name="tap_id" x-model="editData.tap_id" @change="onEditTapChange()" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    @foreach($taps as $tap)
                                        <option value="{{ $tap->id }}">{{ $tap->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Tipe Sales (Dinamis dari Master Tipe) -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Saluran Sales</label>
                                <select name="sales_type" x-model="editData.sales_type" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    @foreach($salesTypes as $st)
                                        <option value="{{ $st->type_name }}">{{ $st->type_name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Level Sales (Dinamis dari Master Level) -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Level Jenjang Jabatan</label>
                                <select name="sales_level" x-model="editData.sales_level" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    @foreach($salesLevels as $sl)
                                        <option value="{{ $sl->level_name }}">{{ $sl->level_name }} ({{ $sl->level_desc }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Supervisor (SPV) - Khusus Level SALES (Wajib 1 TAP) -->
                            <div x-show="editData.sales_level === 'SALES'" x-cloak>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-bold text-slate-700">Supervisor (SPV)</label>
                                    <span class="text-[10px] font-semibold text-indigo-600">Wajib 1 TAP</span>
                                </div>
                                <select name="supervisor_id" x-ref="editSpvSelect" x-model="editData.supervisor_id" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="">-- Belum Ditentukan --</option>
                                    <template x-for="spv in editSpvOptions" :key="'espv-' + spv.id">
                                        <option :value="String(spv.id)" :selected="String(spv.id) === String(editData.supervisor_id)" x-text="'[' + spv.code + '] ' + spv.name + ' (' + spv.tap_name + ')'"></option>
                                    </template>
                                </select>
                                <p x-show="editSpvOptions.length === 0" class="text-[10px] text-amber-600 mt-1">Belum ada SPV pada TAP yang dipilih.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Plafon Limit Stok (Rp)</label>
                                <input type="number" name="sales_limit" x-model="editData.sales_limit" step="500000" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">No HP Seller Digipos / Bakulku</label>
                                <input type="text" name="bakulku_phone" x-model="editData.bakulku_phone" class="w-full text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tipe NGRS Telkomsel</label>
                                <select name="ngrs_type" x-model="editData.ngrs_type" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="Digipos">Digipos</option>
                                    <option value="MKIOS">MKIOS</option>
                                    <option value="Bulk">Bulk Transaksi</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Status Kehadiran</label>
                                <select name="hadir" x-model="editData.hadir" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="1">HADIR (Aktif Bertugas)</option>
                                    <option value="0">LIBUR / CUTI / IZIN</option>
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Domisili</label>
                                <input type="text" name="address" x-model="editData.address" class="w-full text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Status Akun</label>
                                <select name="status" x-model="editData.status" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="ACTIVE">ACTIVE (Aktif Bertugas)</option>
                                    <option value="INACTIVE">INACTIVE (Nonaktif / Resign)</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100 shrink-0">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs cursor-pointer transition-all">
                                Perbarui Data Sales
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ============================================================= -->
        <!-- MODAL KELOLA TIM SPV (BULK ASSIGN SALES KE SPV)               -->
        <!-- ============================================================= -->
        <template x-if="spvTeamModalOpen && spvTeamTarget">
            <div @click.self="spvTeamModalOpen = false" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full p-6 shadow-2xl max-h-[88vh] flex flex-col">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 shrink-0">
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                                <span class="p-1.5 rounded-lg bg-indigo-100 text-indigo-700">
                                    <i data-lucide="users" class="w-4 h-4"></i>
                                </span>
                                <span>Kelola Tim SPV: <span x-text="spvTeamTarget.name"></span></span>
                            </h3>
                            <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono font-bold text-indigo-700" x-text="spvTeamTarget.code"></span>
                                <span>&bull;</span>
                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-[10px]" x-text="'Wajib 1 TAP: ' + spvTeamTarget.tap_name"></span>
                                <span>&bull;</span>
                                <strong class="text-slate-700" x-text="spvTeamSelectedIds.length"></strong> sales dipilih
                            </p>
                        </div>
                        <button type="button" @click="spvTeamModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>

                    <div class="mb-3 shrink-0">
                        <input type="text"
                               x-model="spvTeamSearch"
                               placeholder="Cari nama atau kode SLS sales di TAP ini..."
                               class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    </div>

                    <form :action="'/master/sales-team/' + spvTeamTarget.id + '/assign-team'" method="POST" class="flex-1 flex flex-col min-h-0">
                        @csrf
                        <input type="hidden" name="return_tab" :value="activeTab">
                        <template x-for="sid in spvTeamSelectedIds" :key="'hid-' + sid">
                            <input type="hidden" name="sales_ids[]" :value="sid">
                        </template>
                        <div class="flex-1 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-xl bg-slate-50/40">
                            <template x-for="member in spvTeamCandidates" :key="member.id">
                                <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 hover:bg-white cursor-pointer transition-colors">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <input type="checkbox"
                                               :value="member.id"
                                               :checked="spvTeamSelectedIds.includes(member.id)"
                                               @change="toggleSpvMember(member.id)"
                                               class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-900 truncate" x-text="member.name"></div>
                                            <div class="text-[10px] text-slate-500 flex items-center gap-1.5 flex-wrap">
                                                <span class="font-mono font-bold text-purple-700" x-text="member.code"></span>
                                                <span>&bull;</span>
                                                <span x-text="member.tap_name"></span>
                                                <span>&bull;</span>
                                                <span x-text="member.sales_type"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <template x-if="member.supervisor_id && Number(member.supervisor_id) === Number(spvTeamTarget.id)">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Tim Ini</span>
                                        </template>
                                        <template x-if="member.supervisor_id && Number(member.supervisor_id) !== Number(spvTeamTarget.id)">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200" x-text="'SPV: ' + (member.supervisor_name || '-')"></span>
                                        </template>
                                        <template x-if="!member.supervisor_id">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Belum ada SPV</span>
                                        </template>
                                    </div>
                                </label>
                            </template>
                            <template x-if="spvTeamCandidates.length === 0">
                                <div class="py-8 text-center text-xs text-slate-400 italic">
                                    Tidak ada personel berlevel SALES pada TAP yang sama (<span x-text="spvTeamTarget.tap_name"></span>).
                                </div>
                            </template>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-4 mt-4 border-t border-slate-100 shrink-0">
                            <span class="text-[11px] text-slate-500">
                                Centang sales yang menjadi binaan SPV ini.
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="spvTeamModalOpen = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs cursor-pointer transition-all">
                                    Simpan Tim SPV
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ============================================================= -->
        <!-- MODAL FORM: TAMBAH & EDIT SALES TYPE                          -->
        <!-- ============================================================= -->
        <div x-show="showTypeModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl" @click.outside="showTypeModal = false">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <h3 class="font-extrabold text-slate-900 text-sm" x-text="isTypeEdit ? 'Edit Tipe Sales' : 'Tambah Tipe Sales Baru'"></h3>
                    <button @click="showTypeModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>

                <form :action="typeFormAction" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode / Nama Tipe Sales <span class="text-rose-500">*</span></label>
                        <input type="text" name="type_name" x-model="typeForm.type_name" required placeholder="Contoh: SF, DS, Sales Event" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Deskripsi</label>
                        <input type="text" name="type_desc" x-model="typeForm.type_desc" placeholder="Contoh: Sales Force Lapangan / Canvasser" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>

                    <div x-show="isTypeEdit">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                        <select name="status" x-model="typeForm.status" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showTypeModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs cursor-pointer transition-all">
                            Simpan Tipe
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================= -->
        <!-- MODAL FORM: TAMBAH & EDIT SALES LEVEL                         -->
        <!-- ============================================================= -->
        <div x-show="showLevelModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl" @click.outside="showLevelModal = false">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <h3 class="font-extrabold text-slate-900 text-sm" x-text="isLevelEdit ? 'Edit Level Sales' : 'Tambah Level Sales Baru'"></h3>
                    <button @click="showLevelModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>

                <form :action="levelFormAction" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Level Name (Kode Jabatan) <span class="text-rose-500">*</span></label>
                        <input type="text" name="level_name" x-model="levelForm.level_name" required placeholder="Contoh: SALES, SPV, BM, GM" class="w-full text-xs font-bold uppercase bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Level Description (Nama Lengkap Jabatan)</label>
                        <input type="text" name="level_desc" x-model="levelForm.level_desc" placeholder="Contoh: SUPERVISOR, BRANCH MANAGER" class="w-full text-xs uppercase bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>

                    <div x-show="isLevelEdit">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                        <select name="status" x-model="levelForm.status" class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none">
                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showLevelModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs cursor-pointer transition-all">
                            Simpan Level
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        function salesMasterApp() {
            return {
                activeTab: '{{ request('tab', 'sales') }}',
                createOpen: false,
                createLevel: 'SALES',
                createTapId: '{{ $taps->first()->id ?? '' }}',
                createSupervisorId: '',
                editModalOpen: false,
                editData: null,

                // Tab Mapping Tim SPV (Drag & Drop + Simpan Manual)
                mappingTapFilter: '',
                mappingSearch: '',
                draggingSales: null,
                dragOverZone: null,
                mappingNotice: '',
                originalSupervisorMap: {},

                // Modal Kelola Tim SPV
                spvTeamModalOpen: false,
                spvTeamTarget: null,
                spvTeamSearch: '',
                spvTeamSelectedIds: [],

                selectedArea: '',
                selectedCluster: '',
                selectedTap: '',
                selectedType: 'ALL',
                searchSales: '',
                searchType: '',
                searchLevel: '',

                allClusters: @json($clusters),
                allTaps: @json($taps),
                allSales: @json($salesList),

                // Paginasi Tim Sales
                salesPage: 1,
                salesPerPage: 10,

                // Modal State Sales Type
                showTypeModal: false,
                isTypeEdit: false,
                typeFormAction: '',
                typeForm: { id: null, type_name: '', type_desc: '', status: 'ACTIVE' },

                // Modal State Sales Level
                showLevelModal: false,
                isLevelEdit: false,
                levelFormAction: '',
                levelForm: { id: null, level_name: '', level_desc: '', status: 'ACTIVE' },

                init() {
                    // Snapshot awal supervisor_id tiap sales untuk melacak perubahan (Simpan Manual)
                    const snap = {};
                    (this.allSales || []).forEach(s => {
                        snap[String(s.id)] = s.supervisor_id ? Number(s.supervisor_id) : null;
                    });
                    this.originalSupervisorMap = snap;

                    const params = new URLSearchParams(window.location.search);
                    if (params.has('tab')) {
                        this.activeTab = params.get('tab');
                    }

                    this.$watch('salesPage', () => this.refreshIcons());
                    this.$watch('salesPerPage', () => { this.salesPage = 1; this.refreshIcons(); });
                    this.$watch('searchSales', () => { this.salesPage = 1; this.refreshIcons(); });
                    this.$watch('activeTab', () => this.refreshIcons());
                    this.$watch('mappingTapFilter', () => this.refreshIcons());
                    this.$watch('mappingSearch', () => this.refreshIcons());

                    this.refreshIcons();
                },

                // Opsi Cluster Berdasarkan Area
                get clusterOptions() {
                    if (!this.selectedArea) return this.allClusters;
                    return this.allClusters.filter(c => String(c.area_id) === String(this.selectedArea));
                },

                // Opsi TAP Berdasarkan Cluster / Area
                get tapOptions() {
                    if (this.selectedCluster) {
                        return this.allTaps.filter(t => String(t.cluster_id) === String(this.selectedCluster));
                    }
                    if (this.selectedArea) {
                        return this.allTaps.filter(t => String(t.area_id) === String(this.selectedArea));
                    }
                    return this.allTaps;
                },

                onAreaChange() {
                    this.selectedCluster = '';
                    this.selectedTap = '';
                    this.salesPage = 1;
                    this.refreshIcons();
                },

                onClusterChange() {
                    this.selectedTap = '';
                    this.salesPage = 1;
                    this.refreshIcons();
                },

                onTapChange() {
                    this.salesPage = 1;
                    this.refreshIcons();
                },

                onTypeChange() {
                    this.salesPage = 1;
                    this.refreshIcons();
                },

                onSearchChange() {
                    this.salesPage = 1;
                    this.refreshIcons();
                },

                resetFilter() {
                    this.selectedArea = '';
                    this.selectedCluster = '';
                    this.selectedTap = '';
                    this.selectedType = 'ALL';
                    this.searchSales = '';
                    this.salesPage = 1;
                    this.refreshIcons();
                },

                hasActiveFilter() {
                    return Boolean(
                        this.selectedArea || 
                        this.selectedCluster || 
                        this.selectedTap || 
                        (this.selectedType && this.selectedType !== 'ALL') ||
                        this.searchSales
                    );
                },

                isSalesVisible(s) {
                    if (this.selectedArea && String(s.area_id) !== String(this.selectedArea)) return false;
                    if (this.selectedCluster && String(s.cluster_id) !== String(this.selectedCluster)) return false;
                    if (this.selectedTap && String(s.tap_id) !== String(this.selectedTap)) return false;
                    if (this.selectedType !== 'ALL' && s.sales_type !== this.selectedType) return false;
                    if (this.searchSales) {
                        const q = this.searchSales.toLowerCase();
                        const match = (s.name && s.name.toLowerCase().includes(q)) ||
                                      (s.code && s.code.toLowerCase().includes(q)) ||
                                      (s.phone && s.phone.toLowerCase().includes(q)) ||
                                      (s.email && s.email.toLowerCase().includes(q)) ||
                                      (s.tap_name && s.tap_name.toLowerCase().includes(q)) ||
                                      (s.cluster_name && s.cluster_name.toLowerCase().includes(q)) ||
                                      (s.area_name && s.area_name.toLowerCase().includes(q)) ||
                                      (s.sales_type && s.sales_type.toLowerCase().includes(q)) ||
                                      (s.sales_level && s.sales_level.toLowerCase().includes(q)) ||
                                      (s.supervisor_name && s.supervisor_name.toLowerCase().includes(q)) ||
                                      (s.bakulku_phone && s.bakulku_phone.toLowerCase().includes(q)) ||
                                      (s.warehouse_name && s.warehouse_name.toLowerCase().includes(q));
                        if (!match) return false;
                    }
                    return true;
                },

                isTypeVisible(st) {
                    if (!this.searchType) return true;
                    const q = this.searchType.toLowerCase();
                    return (st.type_name && st.type_name.toLowerCase().includes(q)) ||
                           (st.type_desc && st.type_desc.toLowerCase().includes(q));
                },

                isLevelVisible(sl) {
                    if (!this.searchLevel) return true;
                    const q = this.searchLevel.toLowerCase();
                    return (sl.level_name && sl.level_name.toLowerCase().includes(q)) ||
                           (sl.level_desc && sl.level_desc.toLowerCase().includes(q));
                },

                get filteredSales() {
                    return this.allSales.filter(s => this.isSalesVisible(s));
                },

                get filteredCount() {
                    return this.filteredSales.length;
                },

                // Logika Paginasi Tim Sales
                get totalSalesPages() {
                    if (this.salesPerPage === 'ALL') return 1;
                    const perPage = parseInt(this.salesPerPage, 10) || 10;
                    return Math.max(1, Math.ceil(this.filteredCount / perPage));
                },

                get paginatedSalesIds() {
                    if (this.salesPerPage === 'ALL') {
                        return this.filteredSales.map(s => s.id);
                    }
                    const perPage = parseInt(this.salesPerPage, 10) || 10;
                    const start = (this.salesPage - 1) * perPage;
                    return this.filteredSales.slice(start, start + perPage).map(s => s.id);
                },

                get salesPaginationStart() {
                    if (this.filteredCount === 0) return 0;
                    if (this.salesPerPage === 'ALL') return 1;
                    const perPage = parseInt(this.salesPerPage, 10) || 10;
                    return (this.salesPage - 1) * perPage + 1;
                },

                get salesPaginationEnd() {
                    if (this.salesPerPage === 'ALL') return this.filteredCount;
                    const perPage = parseInt(this.salesPerPage, 10) || 10;
                    return Math.min(this.salesPage * perPage, this.filteredCount);
                },

                get displayedSalesPages() {
                    const current = this.salesPage;
                    const total = this.totalSalesPages;
                    if (total <= 7) {
                        return Array.from({ length: total }, (_, i) => i + 1);
                    }
                    if (current <= 4) {
                        return [1, 2, 3, 4, 5, '...', total];
                    }
                    if (current >= total - 3) {
                        return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
                    }
                    return [1, '...', current - 1, current, current + 1, '...', total];
                },

                openEditModalById(id) {
                    const found = this.allSales.find(x => String(x.id) === String(id));
                    if (!found) return;
                    this.openEditModal(found);
                },

                openEditModal(s) {
                    this.editData = {
                        ...s,
                        tap_id: s.tap_id ? String(s.tap_id) : '',
                        sales_type: s.sales_type || '',
                        sales_level: s.sales_level || 'SALES',
                        supervisor_id: s.supervisor_id ? String(s.supervisor_id) : '',
                        status: s.status || 'ACTIVE',
                    };
                    // Pastikan supervisor_id yang tampil memang 1 TAP dengan sales
                    if (this.editData.supervisor_id) {
                        const validSpv = this.allSales.find(
                            x => String(x.id) === String(this.editData.supervisor_id) &&
                                 String(x.sales_level).toUpperCase() === 'SPV' &&
                                 String(x.tap_id) === String(this.editData.tap_id)
                        );
                        if (!validSpv) {
                            this.editData.supervisor_id = '';
                        }
                    }
                    const targetSpvId = this.editData.supervisor_id;
                    this.editModalOpen = true;
                    this.$nextTick(() => {
                        if (this.editData) {
                            this.editData.supervisor_id = targetSpvId;
                        }
                        if (this.$refs.editSpvSelect) {
                            this.$refs.editSpvSelect.value = targetSpvId;
                        }
                        setTimeout(() => {
                            if (this.$refs.editSpvSelect && this.editData) {
                                this.$refs.editSpvSelect.value = this.editData.supervisor_id || '';
                            }
                        }, 30);
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    });
                },

                get createSpvOptions() {
                    if (!this.createTapId) return [];
                    return this.allSales.filter(
                        x => String(x.sales_level).toUpperCase() === 'SPV' &&
                             String(x.tap_id) === String(this.createTapId)
                    );
                },

                onCreateTapChange() {
                    if (this.createSupervisorId) {
                        const stillValid = this.createSpvOptions.some(s => String(s.id) === String(this.createSupervisorId));
                        if (!stillValid) this.createSupervisorId = '';
                    }
                },

                get editSpvOptions() {
                    if (!this.editData || !this.editData.tap_id) return [];
                    return this.allSales.filter(
                        x => String(x.sales_level).toUpperCase() === 'SPV' &&
                             String(x.tap_id) === String(this.editData.tap_id) &&
                             String(x.id) !== String(this.editData.id)
                    );
                },

                onEditTapChange() {
                    if (this.editData && this.editData.supervisor_id) {
                        const stillValid = this.editSpvOptions.some(s => String(s.id) === String(this.editData.supervisor_id));
                        if (!stillValid) this.editData.supervisor_id = '';
                    }
                },

                // === TAB MAPPING TIM SPV ===
                get allSpvs() {
                    return this.allSales.filter(x => String(x.sales_level || '').trim().toUpperCase() === 'SPV');
                },

                get allUnassignedActiveSales() {
                    return this.allSales.filter(x => {
                        if (String(x.sales_level || '').trim().toUpperCase() !== 'SALES') return false;
                        if (String(x.status || '').trim().toUpperCase() !== 'ACTIVE') return false;
                        if (!x.supervisor_id) return true;
                        // Cek apakah SPV-nya valid & 1 TAP
                        const spv = this.allSales.find(s => String(s.id) === String(x.supervisor_id) && String(s.sales_level || '').trim().toUpperCase() === 'SPV');
                        return !spv || String(spv.tap_id) !== String(x.tap_id);
                    });
                },

                get unassignedActiveSales() {
                    const q = (this.mappingSearch || '').trim().toLowerCase();
                    return this.allUnassignedActiveSales.filter(x => {
                        if (this.mappingTapFilter && String(x.tap_id) !== String(this.mappingTapFilter)) return false;
                        if (!q) return true;
                        return (x.name && x.name.toLowerCase().includes(q)) ||
                               (x.code && x.code.toLowerCase().includes(q)) ||
                               (x.tap_name && x.tap_name.toLowerCase().includes(q));
                    });
                },

                // === DRAG & DROP + SIMPAN MANUAL ===
                get pendingMappingChanges() {
                    const list = [];
                    (this.allSales || []).forEach(s => {
                        if (String(s.sales_level || '').trim().toUpperCase() !== 'SALES') return;
                        const orig = this.originalSupervisorMap[String(s.id)] ?? null;
                        const curr = s.supervisor_id ? Number(s.supervisor_id) : null;
                        if (orig !== curr) {
                            list.push({ sales_id: Number(s.id), supervisor_id: curr });
                        }
                    });
                    return list;
                },

                isSalesMappingDirty(sales) {
                    if (!sales) return false;
                    const orig = this.originalSupervisorMap[String(sales.id)] ?? null;
                    const curr = sales.supervisor_id ? Number(sales.supervisor_id) : null;
                    return orig !== curr;
                },

                resetMappingChanges() {
                    (this.allSales || []).forEach(s => {
                        const orig = this.originalSupervisorMap[String(s.id)] ?? null;
                        s.supervisor_id = orig;
                        if (orig) {
                            const spv = this.allSales.find(x => Number(x.id) === Number(orig));
                            s.supervisor_name = spv ? spv.name : null;
                            s.supervisor_code = spv ? spv.code : null;
                        } else {
                            s.supervisor_name = null;
                            s.supervisor_code = null;
                        }
                    });
                    this.mappingNotice = '';
                    this.refreshIcons();
                },

                onSalesDragStart(event, sales) {
                    this.draggingSales = sales;
                    this.mappingNotice = '';
                    if (event && event.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                        event.dataTransfer.setData('text/plain', String(sales.id));
                    }
                },

                onSalesDragEnd() {
                    this.draggingSales = null;
                    this.dragOverZone = null;
                },

                canDropOnSpv(spv) {
                    if (!this.draggingSales || !spv) return false;
                    return String(this.draggingSales.tap_id) === String(spv.tap_id) &&
                           String(this.draggingSales.supervisor_id || '') !== String(spv.id);
                },

                isWrongTapForSpv(spv) {
                    if (!this.draggingSales || !spv) return false;
                    return String(this.draggingSales.tap_id) !== String(spv.tap_id);
                },

                onSpvDragOver(event, spv) {
                    if (!this.draggingSales || !spv) return;
                    if (String(this.draggingSales.tap_id) === String(spv.tap_id)) {
                        event.preventDefault();
                        if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
                        this.dragOverZone = 'spv-' + spv.id;
                    }
                },

                onZoneDragLeave(zoneKey) {
                    if (this.dragOverZone === zoneKey) {
                        this.dragOverZone = null;
                    }
                },

                onSpvDrop(event, spv) {
                    event.preventDefault();
                    const dragged = this.draggingSales;
                    this.dragOverZone = null;
                    this.draggingSales = null;
                    if (!dragged || !spv) return;

                    if (String(dragged.tap_id) !== String(spv.tap_id)) {
                        this.mappingNotice = `Tidak dapat memindahkan ${dragged.name} (${dragged.tap_name}) ke SPV ${spv.name} (${spv.tap_name}) — wajib 1 TAP yang sama.`;
                        return;
                    }

                    const target = this.allSales.find(x => Number(x.id) === Number(dragged.id));
                    if (target) {
                        target.supervisor_id = Number(spv.id);
                        target.supervisor_name = spv.name;
                        target.supervisor_code = spv.code;
                        this.mappingNotice = '';
                        this.refreshIcons();
                    }
                },

                onUnassignedDragOver(event) {
                    if (!this.draggingSales || !this.draggingSales.supervisor_id) return;
                    event.preventDefault();
                    if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
                    this.dragOverZone = 'unassigned';
                },

                onUnassignedDrop(event) {
                    event.preventDefault();
                    const dragged = this.draggingSales;
                    this.dragOverZone = null;
                    this.draggingSales = null;
                    if (!dragged) return;
                    this.unassignSalesFromSpv(dragged.id);
                },

                unassignSalesFromSpv(salesId) {
                    const target = this.allSales.find(x => Number(x.id) === Number(salesId));
                    if (target) {
                        target.supervisor_id = null;
                        target.supervisor_name = null;
                        target.supervisor_code = null;
                        this.mappingNotice = '';
                        this.refreshIcons();
                    }
                },

                getSpvMembers(spv) {
                    if (!spv) return [];
                    return this.allSales.filter(
                        x => String(x.sales_level || '').trim().toUpperCase() === 'SALES' &&
                             String(x.tap_id) === String(spv.tap_id) &&
                             String(x.supervisor_id) === String(spv.id)
                    );
                },

                getSameTapSalesCount(tapId) {
                    return this.allSales.filter(
                        x => String(x.sales_level || '').trim().toUpperCase() === 'SALES' &&
                             String(x.tap_id) === String(tapId)
                    ).length;
                },

                hasSpvInTap(tapId) {
                    return this.allSpvs.some(s => String(s.tap_id) === String(tapId));
                },

                get filteredSpvs() {
                    const q = (this.mappingSearch || '').trim().toLowerCase();
                    return this.allSpvs.filter(spv => {
                        if (this.mappingTapFilter && String(spv.tap_id) !== String(this.mappingTapFilter)) return false;
                        if (!q) return true;
                        const matchSelf = (spv.name && spv.name.toLowerCase().includes(q)) ||
                                          (spv.code && spv.code.toLowerCase().includes(q)) ||
                                          (spv.tap_name && spv.tap_name.toLowerCase().includes(q));
                        if (matchSelf) return true;
                        // Cocokkan juga dengan nama/kode anggota timnya
                        return this.getSpvMembers(spv).some(m =>
                            (m.name && m.name.toLowerCase().includes(q)) ||
                            (m.code && m.code.toLowerCase().includes(q))
                        );
                    });
                },

                get mappedSalesCount() {
                    return this.filteredSpvs.reduce((acc, spv) => acc + this.getSpvMembers(spv).length, 0);
                },

                openSpvTeamModal(spvId) {
                    const spv = this.allSales.find(x => String(x.id) === String(spvId));
                    if (!spv) return;
                    this.spvTeamTarget = spv;
                    this.spvTeamSearch = '';
                    this.spvTeamSelectedIds = this.allSales
                        .filter(x =>
                            String(x.sales_level).toUpperCase() === 'SALES' &&
                            String(x.tap_id) === String(spv.tap_id) &&
                            String(x.supervisor_id) === String(spv.id)
                        )
                        .map(x => Number(x.id));
                    this.spvTeamModalOpen = true;
                    this.refreshIcons();
                },

                get spvTeamCandidates() {
                    if (!this.spvTeamTarget) return [];
                    const q = (this.spvTeamSearch || '').trim().toLowerCase();
                    return this.allSales.filter(x => {
                        if (String(x.sales_level).toUpperCase() !== 'SALES') return false;
                        if (String(x.tap_id) !== String(this.spvTeamTarget.tap_id)) return false;
                        if (!q) return true;
                        return (x.name && x.name.toLowerCase().includes(q)) ||
                               (x.code && x.code.toLowerCase().includes(q)) ||
                               (x.tap_name && x.tap_name.toLowerCase().includes(q));
                    });
                },

                toggleSpvMember(salesId) {
                    const id = Number(salesId);
                    if (this.spvTeamSelectedIds.includes(id)) {
                        this.spvTeamSelectedIds = this.spvTeamSelectedIds.filter(x => x !== id);
                    } else {
                        this.spvTeamSelectedIds = [...this.spvTeamSelectedIds, id];
                    }
                },

                // Handlers untuk Modal Sales Type
                openTypeModal(item = null) {
                    if (item) {
                        this.isTypeEdit = true;
                        this.typeFormAction = "/master/sales-types/update/" + item.id;
                        this.typeForm = { id: item.id, type_name: item.type_name, type_desc: item.type_desc || '', status: item.status || 'ACTIVE' };
                    } else {
                        this.isTypeEdit = false;
                        this.typeFormAction = "{{ route('master.sales-types.store') }}";
                        this.typeForm = { id: null, type_name: '', type_desc: '', status: 'ACTIVE' };
                    }
                    this.showTypeModal = true;
                },

                // Handlers untuk Modal Sales Level
                openLevelModal(item = null) {
                    if (item) {
                        this.isLevelEdit = true;
                        this.levelFormAction = "/master/sales-levels/update/" + item.id;
                        this.levelForm = { id: item.id, level_name: item.level_name, level_desc: item.level_desc || '', status: item.status || 'ACTIVE' };
                    } else {
                        this.isLevelEdit = false;
                        this.levelFormAction = "{{ route('master.sales-levels.store') }}";
                        this.levelForm = { id: null, level_name: '', level_desc: '', status: 'ACTIVE' };
                    }
                    this.showLevelModal = true;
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
