<x-app-layout>
    <x-slot name="title">Inventori & Saldo Stok per Gudang</x-slot>
    <x-slot name="headerTitle">Inventori, Stok per Gudang & Kartu Mutasi</x-slot>
    <x-slot name="badge">Stok & Kartu Mutasi</x-slot>

    <div x-data="inventoryApp()" x-init="initData()">

        <!-- Top Header & Quick Action -->
        <div class="mb-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Monitoring Stok Fisik &amp; Kartu Mutasi</span>
                    <span class="px-2 py-0.5 rounded text-[10.5px] font-bold bg-rose-100 text-rose-800 border border-rose-200">PT WAHANA PUTRA YUDHA</span>
                </h2>
                <p class="text-[11.5px] text-slate-500">Posisi saldo stok resmi di seluruh gudang (MAIN, Persediaan &amp; Kanvas Sales)</p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @if(config('erp.enable_iccid', false))
                <a href="{{ route('inventory.iccids') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-purple-200 text-purple-700 hover:bg-purple-50 flex items-center gap-1.5 shadow-2xs transition-all">
                    <i data-lucide="scan-barcode" class="w-4 h-4 text-purple-600"></i>
                    <span>Tracking Serial ICCID</span>
                </a>
                @endif
                @can('stock_movement.view')
                <a href="{{ route('stock-movement.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 shadow-2xs transition-all">
                    <i data-lucide="arrow-left-right" class="w-4 h-4 text-cyan-600"></i>
                    <span>Transfer Antar Gudang (SM)</span>
                </a>
                @endcan
                @canany(['stock_opname.view', 'stock_movement.view'])
                <a href="{{ route('inventory.repack') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 shadow-2xs transition-all">
                    <i data-lucide="repeat" class="w-4 h-4 text-amber-600"></i>
                    <span>Repack 0K (RO &bull; RI)</span>
                </a>
                @endcanany
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TABBED CONTAINER                               -->
        <!-- ============================================== -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
            
            <!-- Navigation Tabs Header -->
            <div class="border-b border-slate-200/80 px-6 pt-3 flex flex-wrap items-center justify-between gap-4 bg-slate-50/50">
                <div class="flex items-center gap-6 text-xs font-bold">
                    <button type="button" 
                            @click="activeTab = 'balances'" 
                            class="pb-3 border-b-2 flex items-center gap-1.5 transition-all"
                            :class="activeTab === 'balances' ? 'text-rose-600 border-rose-600 font-extrabold' : 'text-slate-500 border-transparent hover:text-slate-800'">
                        <i data-lucide="boxes" class="w-4 h-4"></i>
                        <span>1. Saldo Stok per Gudang</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-200" x-text="filteredBalances.length"></span>
                    </button>

                    <button type="button" 
                            @click="openMutationsTab()" 
                            class="pb-3 border-b-2 flex items-center gap-1.5 transition-all cursor-pointer"
                            :class="activeTab === 'mutations' ? 'text-rose-600 border-rose-600 font-extrabold' : 'text-slate-500 border-transparent hover:text-slate-800'">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                        <span>2. Buku Kartu Stok (In - Out)</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-200" x-text="Number(mutationsTotal).toLocaleString('id-ID')"></span>
                    </button>

                    @if($iccidEnabled ?? config('erp.enable_iccid', false))
                    <button type="button" 
                            @click="activeTab = 'iccids'" 
                            class="pb-3 border-b-2 flex items-center gap-1.5 transition-all"
                            :class="activeTab === 'iccids' ? 'text-rose-600 border-rose-600 font-extrabold' : 'text-slate-500 border-transparent hover:text-slate-800'">
                        <i data-lucide="scan-barcode" class="w-4 h-4"></i>
                        <span>3. Tracking Serial ICCID</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-200" x-text="filteredIccids.length"></span>
                    </button>
                    @endif

                    <button type="button" 
                            @click="activeTab = 'movements'" 
                            class="pb-3 border-b-2 flex items-center gap-1.5 transition-all"
                            :class="activeTab === 'movements' ? 'text-rose-600 border-rose-600 font-extrabold' : 'text-slate-500 border-transparent hover:text-slate-800'">
                        <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                        <span>{{ ($iccidEnabled ?? config('erp.enable_iccid', false)) ? '4. Dokumen Mutasi (SM)' : '3. Dokumen Mutasi (SM)' }}</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-200">{{ count($movements) }}</span>
                    </button>
                </div>

                <div class="pb-2">
                    <button type="button" @click="resetFilters()" class="text-[11px] font-bold text-slate-400 hover:text-rose-600 flex items-center gap-1 transition-colors">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset Semua Filter</span>
                    </button>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- TAB 1: SALDO STOK PER GUDANG                   -->
            <!-- ============================================== -->
            <div x-show="activeTab === 'balances'" class="p-6">
                
                <!-- MULTI-LEVEL FILTER BAR -->
                <div class="mb-5 p-4 rounded-2xl bg-slate-200/75 border border-slate-300 space-y-3.5">

                    <!-- Baris 0: Posisi Saldo Per Tanggal (Cut-Off Date) -->
                    @php
                        $todayStr = now()->toDateString();
                        $yesterdayStr = now()->subDay()->toDateString();
                        $activeAsOf = $asOfDate ?? $todayStr;
                        $isHist = (bool) ($isHistoricalBalance ?? false);
                    @endphp
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 pb-3 border-b border-slate-300/80">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-bold text-slate-600 mr-1 flex items-center gap-1">
                                <i data-lucide="calendar-clock" class="w-3.5 h-3.5 text-slate-500"></i> Per Tanggal:
                            </span>
                            <a href="{{ route('inventory.index') }}"
                               class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer {{ !$isHist ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-300' }}">
                                Hari Ini (Live)
                            </a>
                            <a href="{{ route('inventory.index', ['as_of_date' => $yesterdayStr]) }}"
                               class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $activeAsOf === $yesterdayStr ? 'bg-amber-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-amber-50 border border-slate-300' }}">
                                Kemarin ({{ date('d M', strtotime($yesterdayStr)) }})
                            </a>
                            <div class="flex items-center gap-1.5 bg-white border border-slate-400 rounded-xl px-2.5 py-1">
                                <span class="text-[11px] font-bold text-slate-500">Pilih Tanggal:</span>
                                <input type="date"
                                       value="{{ $activeAsOf }}"
                                       max="{{ $todayStr }}"
                                       @change="applyAsOfDate($event.target.value)"
                                       class="text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer">
                            </div>
                        </div>

                        @if($isHist)
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                                    <i data-lucide="history" class="w-3.5 h-3.5 text-amber-700"></i>
                                    Mode Historis • Saldo per {{ date('d M Y', strtotime($activeAsOf)) }}
                                </span>
                                <a href="{{ route('inventory.index') }}"
                                   class="text-[11px] font-bold text-rose-600 hover:text-rose-800 underline underline-offset-2">
                                    Kembali ke Hari Ini
                                </a>
                            </div>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 self-start lg:self-auto">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Live • Posisi Stok Saat Ini ({{ date('d M Y') }})
                            </span>
                        @endif
                    </div>

                    <!-- Baris 1: Filter Tipe Gudang (Pills) -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <!-- Tipe Gudang Pills -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-bold text-slate-600 mr-1 flex items-center gap-1">
                                <i data-lucide="warehouse" class="w-3.5 h-3.5 text-slate-500"></i> Tipe Gudang:
                            </span>
                            <button type="button" 
                                    @click="selectedWhType = 'ALL'" 
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer"
                                    :class="selectedWhType === 'ALL' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-300'">
                                Semua Gudang
                            </button>
                            <button type="button" 
                                    @click="selectedWhType = 'MAIN'" 
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                                    :class="selectedWhType === 'MAIN' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-300'">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                Gudang Utama (MAIN)
                            </button>
                            <button type="button" 
                                    @click="selectedWhType = 'INVENTORY'" 
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                                    :class="selectedWhType === 'INVENTORY' ? 'bg-cyan-700 text-white shadow-xs' : 'bg-white text-cyan-800 hover:bg-cyan-50 border border-cyan-300'">
                                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                Gudang Persediaan (INV)
                            </button>
                            <button type="button" 
                                    @click="selectedWhType = 'SALES'" 
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                                    :class="selectedWhType === 'SALES' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white text-rose-800 hover:bg-rose-50 border border-rose-300'">
                                <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                                Kanvas Sales (SALES)
                            </button>
                        </div>
                    </div>

                    <!-- Baris 2: Filter Kategori Produk & Dropdown Gudang Spesifik -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-3 border-t border-slate-300/80">
                        <!-- Tipe Produk Pills (Dinamis dari Master Tipe Produk) -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-bold text-slate-500 mr-1 flex items-center gap-1">
                                <i data-lucide="tag" class="w-3.5 h-3.5 text-slate-400"></i> Tipe Produk:
                            </span>
                            <button type="button" 
                                    @click="selectedProductType = 'ALL'" 
                                    class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer"
                                    :class="selectedProductType === 'ALL' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'">
                                Semua Tipe
                            </button>
                            @foreach($productCategories as $cat)
                                <button type="button"
                                        @click="selectedProductType = 'CAT_{{ $cat->id }}'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer"
                                        :class="selectedProductType === 'CAT_{{ $cat->id }}' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200'">
                                    {{ $cat->name }}
                                </button>
                            @endforeach
                        </div>

                        <!-- Dropdown Spesifik Gudang (Searchable) & Toggle Sembunyikan Stok 0 -->
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="relative w-64 sm:w-72" @click.outside="whDropdownOpen = false">
                                <div class="relative flex items-center">
                                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                    <input type="text"
                                           x-model="whSearchText"
                                           @focus="whDropdownOpen = true"
                                           @click="whDropdownOpen = true"
                                           @input="whDropdownOpen = true; if (!whSearchText.trim()) { selectedSpecificWh = 'ALL'; }"
                                           placeholder="-- Semua Gudang Spesifik --"
                                           autocomplete="off"
                                           class="w-full text-xs font-bold text-slate-800 bg-white border border-slate-400 rounded-xl pl-8 pr-8 py-1.5 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-slate-900">
                                    <button type="button"
                                            x-show="selectedSpecificWh !== 'ALL' || whSearchText"
                                            x-cloak
                                            @click="clearSpecificWarehouse()"
                                            class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                            title="Reset pilihan gudang">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <button type="button"
                                            x-show="selectedSpecificWh === 'ALL' && !whSearchText"
                                            @click="whDropdownOpen = !whDropdownOpen"
                                            class="absolute right-2.5 text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>

                                <div x-show="whDropdownOpen"
                                     x-cloak
                                     class="absolute left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                    <button type="button"
                                            @click="selectSpecificWarehouse(null)"
                                            :class="selectedSpecificWh === 'ALL' ? 'bg-rose-50 text-rose-700' : 'hover:bg-slate-50 text-slate-700'"
                                            class="w-full text-left px-3 py-2 text-xs font-bold transition-colors cursor-pointer">
                                        -- Semua Gudang Spesifik --
                                    </button>
                                    <template x-for="wh in filteredWarehouseOptions" :key="'inv-wh-' + wh.id">
                                        <button type="button"
                                                @click="selectSpecificWarehouse(wh)"
                                                :class="String(selectedSpecificWh) === String(wh.id) ? 'bg-rose-50' : 'hover:bg-slate-50'"
                                                class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-900 truncate" x-text="wh.name"></div>
                                                <div class="text-[10px] text-slate-400 truncate" x-text="wh.tap_name || ''"></div>
                                            </div>
                                            <span class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-600" x-text="wh.type"></span>
                                        </button>
                                    </template>
                                    <template x-if="filteredWarehouseOptions.length === 0">
                                        <div class="px-3 py-4 text-center text-xs text-slate-400 italic">
                                            Gudang tidak ditemukan.
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <label class="flex items-center gap-1.5 text-xs font-bold text-slate-600 cursor-pointer select-none shrink-0">
                                <input type="checkbox" x-model="hideZeroStock" class="rounded text-rose-600 focus:ring-rose-500 w-3.5 h-3.5">
                                <span>Sembunyikan Stok 0</span>
                            </label>
                        </div>
                    </div>

                </div>

                <!-- TABEL DATA SALDO STOK -->
                <div class="rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-extrabold text-slate-800">Daftar Saldo Stok per Gudang</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200 text-slate-700" x-text="filteredBalances.length + ' baris'"></span>
                            @if(!empty($isHistoricalBalance))
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                    Per {{ date('d M Y', strtotime($asOfDate)) }}
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <a :href="exportBalancesUrl"
                               class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white flex items-center justify-center gap-1.5 shadow-2xs transition-all shrink-0 cursor-pointer">
                                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                                <span>Export Excel</span>
                            </a>
                            <x-search-input model="searchQuery" placeholder="Cari barang, SKU, TAP, atau nama gudang..." width="w-full sm:w-80" />
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Gudang & Lokasi TAP</th>
                                <th class="py-3 px-4 text-center">Tipe Gudang</th>
                                <th class="py-3 px-4">Kategori</th>
                                <th class="py-3 px-4">SKU Produk</th>
                                <th class="py-3 px-4">Nama Produk</th>
                                @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                    <th class="py-3 px-4 text-center">Tracking</th>
                                @endif
                                <th class="py-3 px-4 text-right">Stok Fisik Tersedia</th>
                                @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                    <th class="py-3 px-4 text-center">Aksi Serial</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <template x-for="item in filteredBalances" :key="item.id">
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3 px-4">
                                        <span class="font-bold text-slate-900 block" x-text="item.warehouse_name"></span>
                                        <span class="text-[11px] text-slate-400 block" x-text="'Area TAP: ' + item.tap_name"></span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <template x-if="item.warehouse_type === 'MAIN'">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold bg-slate-900 text-white">
                                                MAIN TAP
                                            </span>
                                        </template>
                                        <template x-if="item.warehouse_type === 'INVENTORY'">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold bg-cyan-700 text-white">
                                                INVENTORY
                                            </span>
                                        </template>
                                        <template x-if="item.warehouse_type === 'SALES'">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold bg-rose-600 text-white">
                                                SALES MOTOR
                                            </span>
                                        </template>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"
                                              x-text="item.category_name || item.product_type || '-'">
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 font-mono font-semibold text-slate-600" x-text="item.sku"></td>
                                    <td class="py-3 px-4 font-bold text-slate-900" x-text="item.product_name"></td>
                                    @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                    <td class="py-3 px-4 text-center">
                                        <template x-if="item.tracking_method === 'ICCID'">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-purple-50 text-purple-700 border border-purple-200">
                                                SERIAL ICCID
                                            </span>
                                        </template>
                                        <template x-if="item.tracking_method === 'QUANTITY'">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-blue-50 text-blue-700 border border-blue-200">
                                                QUANTITY
                                            </span>
                                        </template>
                                    </td>
                                    @endif
                                    <td class="py-3 px-4 text-right">
                                        <span class="font-mono font-extrabold text-sm"
                                              :class="item.quantity > 50 ? 'text-slate-900' : (item.quantity > 0 ? 'text-amber-700' : 'text-slate-400')"
                                              x-text="Number(item.quantity).toLocaleString('id-ID')"></span>
                                        <span class="text-[11px] font-normal text-slate-400" x-text="item.sku.startsWith('BULK-') ? 'saldo' : 'pcs'"></span>
                                    </td>
                                    @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <template x-if="item.tracking_method === 'ICCID'">
                                            <a :href="'{{ route('inventory.iccids') }}?warehouse_id=' + item.warehouse_id + '&product_id=' + item.product_id + '&status=AVAILABLE'"
                                               class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-bold bg-purple-50 text-purple-700 hover:bg-purple-100 hover:text-purple-800 border border-purple-200 transition-all shadow-2xs group">
                                                <i data-lucide="scan-barcode" class="w-3.5 h-3.5 text-purple-600 group-hover:scale-110 transition-transform"></i>
                                                <span>Lihat Serial</span>
                                                <i data-lucide="arrow-right" class="w-3 h-3 text-purple-400 group-hover:translate-x-0.5 transition-transform"></i>
                                            </a>
                                        </template>
                                        <template x-if="item.tracking_method !== 'ICCID'">
                                            <span class="text-[10px] font-mono text-slate-400 uppercase tracking-wider bg-slate-100 px-2 py-1 rounded-lg">
                                                Non-Serial
                                            </span>
                                        </template>
                                    </td>
                                    @endif
                                </tr>
                            </template>

                            <template x-if="filteredBalances.length === 0">
                                <tr>
                                    <td colspan="{{ ($iccidEnabled ?? config('erp.enable_iccid', false)) ? 8 : 6 }}" class="py-12 text-center text-slate-400">
                                        <i data-lucide="package-x" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                                        <p class="font-bold">Tidak ada data stok yang sesuai dengan filter yang dipilih.</p>
                                        <button type="button" @click="resetFilters()" class="text-xs text-rose-600 hover:underline mt-1 font-semibold">Reset Filter</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-xs text-slate-500 font-medium">
                    <span>Menampilkan <strong class="text-slate-800" x-text="filteredBalances.length"></strong> posisi saldo stok</span>
                    <span>Total Stok pada Filter Ini: <strong class="font-mono text-slate-800" x-text="totalFilteredQuantity.toLocaleString('id-ID')"></strong> unit/saldo</span>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- TAB 2: BUKU KARTU STOK (MUTASI IN - OUT)        -->
            <!-- ============================================== -->
            <div x-show="activeTab === 'mutations'" class="p-6">
                
                <!-- FILTER KARTU STOK -->
                <div class="mb-5 p-4 rounded-2xl bg-slate-200/75 border border-slate-300 space-y-3 text-xs">
                    <!-- Baris 1: Tipe Mutasi & Dokumen -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-slate-600">Filter Tipe Mutasi:</span>
                            <button type="button" @click="mutationTypeFilter = 'ALL'; fetchMutations(1)" class="px-2.5 py-1 rounded-lg font-bold cursor-pointer" :class="mutationTypeFilter === 'ALL' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-300'">Semua</button>
                            <button type="button" @click="mutationTypeFilter = 'IN'; fetchMutations(1)" class="px-2.5 py-1 rounded-lg font-bold cursor-pointer" :class="mutationTypeFilter === 'IN' ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-700 border border-emerald-300'">+ Masuk (IN)</button>
                            <button type="button" @click="mutationTypeFilter = 'OUT'; fetchMutations(1)" class="px-2.5 py-1 rounded-lg font-bold cursor-pointer" :class="mutationTypeFilter === 'OUT' ? 'bg-rose-600 text-white' : 'bg-white text-rose-700 border border-rose-300'">- Keluar (OUT)</button>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-slate-600">Dokumen:</span>
                            <select x-model="mutationDocFilter" @change="fetchMutations(1)" class="bg-white border border-slate-400 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:outline-none">
                                <option value="ALL">Semua Dokumen</option>
                                <option value="GR">GR (Penerimaan PO)</option>
                                <option value="GD">GD (Pengiriman Sales)</option>
                                <option value="SM">SM (Transfer Gudang)</option>
                                <option value="ADJ">ADJ (Stock Adjustment)</option>
                                <option value="RPKOUT">RPKOUT (Repack Out)</option>
                                <option value="RPKIN">RPKIN (Repack In)</option>
                                <option value="SR">SR (Retur Penjualan)</option>
                            </select>

                            <button type="button"
                                    @click="mutationSortOrder = (mutationSortOrder === 'ASC' ? 'DESC' : 'ASC'); fetchMutations(1)"
                                    class="px-2.5 py-1.5 rounded-xl bg-white border border-slate-400 text-slate-700 hover:bg-slate-50 font-bold flex items-center gap-1 cursor-pointer"
                                    title="Ubah urutan kartu stok">
                                <i data-lucide="arrow-up-down" class="w-3.5 h-3.5 text-slate-500"></i>
                                <span x-text="mutationSortOrder === 'ASC' ? 'Urutan: Awal → Akhir' : 'Urutan: Terbaru → Lama'"></span>
                            </button>

                            <a :href="exportMutationsUrl"
                               class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                                <span>Export Excel</span>
                            </a>
                        </div>
                    </div>

                    <!-- Baris 2: Filter Periode Tanggal -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-300/80">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-bold text-slate-600 mr-1">Periode Tanggal:</span>
                            <button type="button" @click="setMutationDatePreset('TODAY')"
                                    class="px-2.5 py-1 rounded-lg font-bold cursor-pointer"
                                    :class="mutationDatePreset === 'TODAY' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-300 hover:bg-slate-50'">Hari Ini</button>
                            <button type="button" @click="setMutationDatePreset('7DAYS')"
                                    class="px-2.5 py-1 rounded-lg font-bold cursor-pointer"
                                    :class="mutationDatePreset === '7DAYS' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-300 hover:bg-slate-50'">7 Hari</button>
                            <button type="button" @click="setMutationDatePreset('MONTH')"
                                    class="px-2.5 py-1 rounded-lg font-bold cursor-pointer"
                                    :class="mutationDatePreset === 'MONTH' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-300 hover:bg-slate-50'">Bulan Ini</button>
                            <button type="button" @click="setMutationDatePreset('ALL')"
                                    class="px-2.5 py-1 rounded-lg font-bold cursor-pointer"
                                    :class="mutationDatePreset === 'ALL' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-300 hover:bg-slate-50'">Semua</button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-slate-600">Dari:</span>
                                <input type="date" x-model="mutationStartDate" @change="mutationDatePreset = 'CUSTOM'; fetchMutations(1)"
                                       class="bg-white border border-slate-400 rounded-xl px-2.5 py-1 text-xs font-semibold text-slate-800 focus:outline-none">
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-slate-600">s/d:</span>
                                <input type="date" x-model="mutationEndDate" @change="mutationDatePreset = 'CUSTOM'; fetchMutations(1)"
                                       class="bg-white border border-slate-400 rounded-xl px-2.5 py-1 text-xs font-semibold text-slate-800 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Baris 3: Filter Gudang (Searchable) & Nama Item (Searchable) -->
                    <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-slate-300/80">
                        <!-- Searchable Dropdown Gudang -->
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-600 shrink-0">Gudang:</span>
                            <div class="relative w-64" @click.outside="mutWhDropdownOpen = false">
                                <div class="relative flex items-center">
                                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                    <input type="text"
                                           x-model="mutWhSearchText"
                                           @focus="mutWhDropdownOpen = true"
                                           @click="mutWhDropdownOpen = true"
                                           @input="mutWhDropdownOpen = true; if (!mutWhSearchText.trim() && mutationWhFilter !== 'ALL') { mutationWhFilter = 'ALL'; fetchMutations(1); }"
                                           placeholder="-- Semua Gudang --"
                                           autocomplete="off"
                                           class="w-full text-xs font-bold text-slate-800 bg-white border border-slate-400 rounded-xl pl-8 pr-8 py-1.5 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-slate-900">
                                    <button type="button"
                                            x-show="mutationWhFilter !== 'ALL' || mutWhSearchText"
                                            x-cloak
                                            @click="clearMutationWarehouse()"
                                            class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                            title="Reset gudang">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <button type="button"
                                            x-show="mutationWhFilter === 'ALL' && !mutWhSearchText"
                                            @click="mutWhDropdownOpen = !mutWhDropdownOpen"
                                            class="absolute right-2.5 text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                                <div x-show="mutWhDropdownOpen"
                                     x-cloak
                                     class="absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                    <button type="button"
                                            @click="selectMutationWarehouse(null)"
                                            :class="mutationWhFilter === 'ALL' ? 'bg-rose-50 text-rose-700' : 'hover:bg-slate-50 text-slate-700'"
                                            class="w-full text-left px-3 py-2 text-xs font-bold transition-colors cursor-pointer">
                                        -- Semua Gudang --
                                    </button>
                                    <template x-for="wh in filteredMutWarehouseOptions" :key="'mut-wh-' + wh.id">
                                        <button type="button"
                                                @click="selectMutationWarehouse(wh)"
                                                :class="String(mutationWhFilter) === String(wh.id) ? 'bg-rose-50' : 'hover:bg-slate-50'"
                                                class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-900 truncate" x-text="wh.name"></div>
                                                <div class="text-[10px] text-slate-400 truncate" x-text="wh.tap_name || ''"></div>
                                            </div>
                                            <span class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-600" x-text="wh.type"></span>
                                        </button>
                                    </template>
                                    <template x-if="filteredMutWarehouseOptions.length === 0">
                                        <div class="px-3 py-4 text-center text-xs text-slate-400 italic">Gudang tidak ditemukan.</div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Searchable Dropdown Nama Item / Produk -->
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-600 shrink-0">Item / Produk:</span>
                            <div class="relative w-72 sm:w-80" @click.outside="mutProdDropdownOpen = false">
                                <div class="relative flex items-center">
                                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                    <input type="text"
                                           x-model="mutProdSearchText"
                                           @focus="mutProdDropdownOpen = true"
                                           @click="mutProdDropdownOpen = true"
                                           @input="mutProdDropdownOpen = true; if (!mutProdSearchText.trim() && mutationProductFilter !== 'ALL') { mutationProductFilter = 'ALL'; fetchMutations(1); }"
                                           placeholder="-- Semua Item / Produk --"
                                           autocomplete="off"
                                           class="w-full text-xs font-bold text-slate-800 bg-white border border-slate-400 rounded-xl pl-8 pr-8 py-1.5 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-slate-900">
                                    <button type="button"
                                            x-show="mutationProductFilter !== 'ALL' || mutProdSearchText"
                                            x-cloak
                                            @click="clearMutationProduct()"
                                            class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                            title="Reset item">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <button type="button"
                                            x-show="mutationProductFilter === 'ALL' && !mutProdSearchText"
                                            @click="mutProdDropdownOpen = !mutProdDropdownOpen"
                                            class="absolute right-2.5 text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                                <div x-show="mutProdDropdownOpen"
                                     x-cloak
                                     class="absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                    <button type="button"
                                            @click="selectMutationProduct(null)"
                                            :class="mutationProductFilter === 'ALL' ? 'bg-rose-50 text-rose-700' : 'hover:bg-slate-50 text-slate-700'"
                                            class="w-full text-left px-3 py-2 text-xs font-bold transition-colors cursor-pointer">
                                        -- Semua Item / Produk --
                                    </button>
                                    <template x-for="prod in filteredMutProductOptions" :key="'mut-prod-' + prod.id">
                                        <button type="button"
                                                @click="selectMutationProduct(prod)"
                                                :class="String(mutationProductFilter) === String(prod.id) ? 'bg-rose-50' : 'hover:bg-slate-50'"
                                                class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-900 truncate" x-text="prod.name"></div>
                                                <div class="text-[10px] font-mono text-slate-400 truncate" x-text="prod.sku || ''"></div>
                                            </div>
                                        </button>
                                    </template>
                                    <template x-if="filteredMutProductOptions.length === 0">
                                        <div class="px-3 py-4 text-center text-xs text-slate-400 italic">Item tidak ditemukan.</div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RINGKASAN TOTAL MASUK / KELUAR / NET (SEMUA HALAMAN SESUAI FILTER) -->
                <div class="mb-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 flex items-center justify-between">
                        <div>
                            <div class="text-[11px] font-bold text-emerald-700 uppercase tracking-wide">Total Masuk (IN)</div>
                            <div class="text-[10px] text-emerald-600 mt-0.5">Akumulasi sesuai filter aktif</div>
                        </div>
                        <div class="font-mono text-lg font-extrabold text-emerald-700"
                             x-text="'+' + Number(mutationsSummaryIn).toLocaleString('id-ID') + ' pcs'"></div>
                    </div>
                    <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 flex items-center justify-between">
                        <div>
                            <div class="text-[11px] font-bold text-rose-700 uppercase tracking-wide">Total Keluar (OUT)</div>
                            <div class="text-[10px] text-rose-600 mt-0.5">Akumulasi sesuai filter aktif</div>
                        </div>
                        <div class="font-mono text-lg font-extrabold text-rose-600"
                             x-text="'-' + Number(mutationsSummaryOut).toLocaleString('id-ID') + ' pcs'"></div>
                    </div>
                    <div class="rounded-xl bg-slate-100 border border-slate-300 px-4 py-3 flex items-center justify-between">
                        <div>
                            <div class="text-[11px] font-bold text-slate-700 uppercase tracking-wide">Selisih Mutasi (Net)</div>
                            <div class="text-[10px] text-slate-500 mt-0.5">Total Masuk − Total Keluar</div>
                        </div>
                        <div class="font-mono text-lg font-extrabold"
                             :class="mutationsSummaryNet >= 0 ? 'text-slate-900' : 'text-rose-700'"
                             x-text="(mutationsSummaryNet > 0 ? '+' : '') + Number(mutationsSummaryNet).toLocaleString('id-ID') + ' pcs'"></div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-xs">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Gudang</th>
                                <th class="py-3 px-4">Produk</th>
                                <th class="py-3 px-4">Dokumen</th>
                                <th class="py-3 px-4 text-center">Tipe</th>
                                <th class="py-3 px-4 text-right">Qty</th>
                                <th class="py-3 px-4 text-right">Saldo Akhir</th>
                                <th class="py-3 px-4">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <template x-if="mutationsLoading">
                                <tr>
                                    <td colspan="8" class="py-10 text-center text-slate-500">
                                        <span class="inline-flex items-center gap-2 font-bold">
                                            <svg class="animate-spin h-4 w-4 text-rose-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                                            </svg>
                                            Memuat data buku kartu stok...
                                        </span>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="!mutationsLoading">
                                <template x-for="m in mutationRows" :key="m.id">
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="py-3 px-4 text-slate-500 whitespace-nowrap" x-text="m.date"></td>
                                        <td class="py-3 px-4 font-bold text-slate-800" x-text="m.warehouse_name"></td>
                                        <td class="py-3 px-4">
                                            <span class="font-bold text-slate-900 block" x-text="m.product_name"></span>
                                            <span class="font-mono text-[10px] text-slate-400" x-text="m.sku"></span>
                                        </td>
                                        <td class="py-3 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] text-white mr-1"
                                                  :class="m.doc_type === 'GR' ? 'bg-emerald-600' : (m.doc_type === 'GD' ? 'bg-amber-600' : (m.doc_type === 'SM' ? 'bg-cyan-700' : 'bg-purple-600'))"
                                                  x-text="m.doc_type">
                                            </span>
                                            <span x-text="m.doc_number"></span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <template x-if="m.mutation_type === 'IN'">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                    MASUK
                                                </span>
                                            </template>
                                            <template x-if="m.mutation_type === 'OUT'">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                                    KELUAR
                                                </span>
                                            </template>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-extrabold text-sm whitespace-nowrap"
                                            :class="m.mutation_type === 'IN' ? 'text-emerald-700' : 'text-rose-600'"
                                            x-text="(m.mutation_type === 'IN' ? '+' : '-') + Number(m.quantity).toLocaleString('id-ID')">
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap" x-text="Number(m.balance_after).toLocaleString('id-ID')"></td>
                                        <td class="py-3 px-4 text-slate-500" x-text="m.notes || '-'"></td>
                                    </tr>
                                </template>
                            </template>
                            <template x-if="!mutationsLoading && mutationRows.length === 0">
                                <tr>
                                    <td colspan="8" class="py-10 text-center text-slate-400">
                                        <p class="font-bold">Tidak ada data mutasi kartu stok yang sesuai filter.</p>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <!-- SERVER-SIDE PAGINATION BAR TAB 2 -->
                    <div x-show="mutationsTotal > 0" x-cloak
                         class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="flex flex-wrap items-center gap-3 text-slate-600">
                            <span>
                                Menampilkan <strong class="text-slate-900" x-text="Number(mutationsFrom).toLocaleString('id-ID')"></strong>
                                – <strong class="text-slate-900" x-text="Number(mutationsTo).toLocaleString('id-ID')"></strong>
                                dari <strong class="text-slate-900" x-text="Number(mutationsTotal).toLocaleString('id-ID')"></strong> mutasi
                            </span>
                            <div class="inline-flex items-center gap-1.5">
                                <span class="text-[11px] font-semibold text-slate-500">Baris:</span>
                                <select x-model.number="mutationsPerPage" @change="fetchMutations(1)"
                                        class="text-xs font-bold bg-white border border-slate-300 rounded-lg px-2 py-1 text-slate-800 focus:outline-none cursor-pointer">
                                    <option value="25">25 / hal</option>
                                    <option value="50">50 / hal</option>
                                    <option value="100">100 / hal</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click="fetchMutations(mutationsPage - 1)"
                                    :disabled="mutationsPage <= 1 || mutationsLoading"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                &laquo; Prev
                            </button>
                            <span class="px-2.5 py-1.5 font-bold text-slate-700">
                                Hal <span x-text="mutationsPage"></span> / <span x-text="mutationsLastPage"></span>
                            </span>
                            <button type="button"
                                    @click="fetchMutations(mutationsPage + 1)"
                                    :disabled="mutationsPage >= mutationsLastPage || mutationsLoading"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                Next &raquo;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            @if($iccidEnabled ?? config('erp.enable_iccid', false))
            <!-- ============================================== -->
            <!-- TAB 3: TRACKING SERIAL ICCID                   -->
            <!-- ============================================== -->
            <div x-show="activeTab === 'iccids'" class="p-6">
                
                <!-- FILTER ICCID -->
                <div class="mb-5 p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-slate-600">Filter Status:</span>
                        <button type="button" @click="iccidStatusFilter = 'ALL'" class="px-2.5 py-1 rounded-lg font-bold" :class="iccidStatusFilter === 'ALL' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200'">Semua</button>
                        <button type="button" @click="iccidStatusFilter = 'AVAILABLE'" class="px-2.5 py-1 rounded-lg font-bold" :class="iccidStatusFilter === 'AVAILABLE' ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-700 border border-emerald-200'">AVAILABLE</button>
                        <button type="button" @click="iccidStatusFilter = 'RESERVED'" class="px-2.5 py-1 rounded-lg font-bold" :class="iccidStatusFilter === 'RESERVED' ? 'bg-amber-600 text-white' : 'bg-white text-amber-700 border border-amber-200'">RESERVED</button>
                        <button type="button" @click="iccidStatusFilter = 'SOLD'" class="px-2.5 py-1 rounded-lg font-bold" :class="iccidStatusFilter === 'SOLD' ? 'bg-blue-600 text-white' : 'bg-white text-blue-700 border border-blue-200'">SOLD</button>
                        <button type="button" @click="iccidStatusFilter = 'REPACKED'" class="px-2.5 py-1 rounded-lg font-bold" :class="iccidStatusFilter === 'REPACKED' ? 'bg-purple-600 text-white' : 'bg-white text-purple-700 border border-purple-200'">REPACKED</button>
                    </div>

                    <div class="w-64">
                        <input type="text" x-model="iccidSearch" placeholder="Cari nomor ICCID..." class="w-full text-xs font-mono font-bold px-3 py-1.5 bg-white border border-slate-200 rounded-lg focus:outline-none">
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-xs">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Nomor Seri ICCID</th>
                                <th class="py-3 px-4">Produk Perdana</th>
                                <th class="py-3 px-4">Gudang</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4">Doc Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <template x-for="u in filteredIccids" :key="u.id">
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4 font-mono font-extrabold text-purple-900" x-text="u.iccid_number"></td>
                                    <td class="py-3 px-4 font-bold text-slate-800" x-text="u.product_name"></td>
                                    <td class="py-3 px-4 text-slate-700 font-semibold" x-text="u.warehouse_name || '-'"></td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="u.status === 'AVAILABLE' ? 'bg-emerald-100 text-emerald-800' : (u.status === 'RESERVED' ? 'bg-amber-100 text-amber-800' : (u.status === 'SOLD' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800'))"
                                              x-text="u.status"></span>
                                    </td>
                                    <td class="py-3 px-4 font-mono text-[11px] text-slate-500">
                                        <span class="px-1.5 py-0.5 bg-slate-200 text-slate-800 rounded mr-1" x-text="u.last_doc_type"></span>
                                        <span x-text="u.last_doc_number"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- ============================================== -->
            <!-- TAB 4: STOCK MOVEMENTS (SM)                    -->
            <!-- ============================================== -->
            <div x-show="activeTab === 'movements'" class="p-6">
                <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-xs">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">DocType & Nomor SM</th>
                                <th class="py-3 px-4">Gudang Asal</th>
                                <th class="py-3 px-4">Gudang Tujuan</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach($movements as $sm)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] bg-cyan-700 text-white mr-1">{{ $sm->doc_type }}</span>
                                        {{ $sm->doc_number }}
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $sm->source_wh }}</td>
                                    <td class="py-3.5 px-4 font-bold text-rose-600">{{ $sm->dest_wh }}</td>
                                    <td class="py-3.5 px-4 text-slate-500">{{ date('d M Y', strtotime($sm->movement_date)) }}</td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            {{ $sm->status }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500">{{ $sm->notes }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </div>

    @push('scripts')
    <script>
        function inventoryApp() {
            return {
                activeTab: 'balances',

                // Master Raw Data from Controller
                allBalances: @json($stockBalances),
                allIccids: @json($iccids),
                allWarehouses: @json($warehouses),
                allProducts: @json($products),
                categoryMap: @json($productCategories->keyBy('id')),

                // Server-side state for Tab 2 (Mutations)
                mutationRows: [],
                mutationsLoaded: false,
                mutationsLoading: false,
                mutationsPage: 1,
                mutationsLastPage: 1,
                mutationsPerPage: 50,
                mutationsTotal: {{ (int) ($totalMutationsCount ?? 0) }},
                mutationsFrom: 0,
                mutationsTo: 0,
                mutationsSummaryIn: 0,
                mutationsSummaryOut: 0,
                mutationsSummaryNet: 0,
                hideVoidMutations: true,
                mutationDatePreset: 'MONTH',
                mutationStartDate: '{{ now()->startOfMonth()->toDateString() }}',
                mutationEndDate: '{{ now()->toDateString() }}',
                mutationsEndpoint: @json(route('inventory.mutations-data')),
                exportMutationsBaseUrl: @json(route('inventory.export-mutations')),

                // Filters for Tab 1 (Balances)
                asOfDate: @json($asOfDate ?? now()->toDateString()),
                todayDate: @json(now()->toDateString()),
                inventoryIndexBaseUrl: @json(route('inventory.index')),
                selectedWhType: 'ALL',       // 'ALL', 'MAIN', 'INVENTORY', 'SALES'
                selectedSpecificWh: 'ALL',   // 'ALL' or warehouse_id
                whSearchText: '',
                whDropdownOpen: false,
                selectedProductType: 'ALL',  // 'ALL', 'SA', 'VOUCHER', 'MODEM', 'RAW_BULK'
                searchQuery: '',
                hideZeroStock: true,

                // Filters for Tab 2 (Mutations)
                mutationTypeFilter: 'ALL',
                mutationDocFilter: 'ALL',
                mutationSortOrder: 'ASC', // ASC = kronologis (Awal -> Akhir, baca dari atas ke bawah)
                mutationWhFilter: 'ALL',
                mutWhSearchText: '',
                mutWhDropdownOpen: false,
                mutationProductFilter: 'ALL',
                mutProdSearchText: '',
                mutProdDropdownOpen: false,

                // Filters for Tab 3 (ICCIDs)
                iccidStatusFilter: 'ALL',
                iccidSearch: '',

                initData() {
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                // KPI Calculations
                get kpiMainStock() {
                    return this.allBalances
                        .filter(b => b.warehouse_type === 'MAIN' && !b.sku.startsWith('BULK-'))
                        .reduce((sum, b) => sum + (parseInt(b.quantity) || 0), 0);
                },

                get kpiInvStock() {
                    return this.allBalances
                        .filter(b => b.warehouse_type === 'INVENTORY' && !b.sku.startsWith('BULK-'))
                        .reduce((sum, b) => sum + (parseInt(b.quantity) || 0), 0);
                },

                get kpiSalesStock() {
                    return this.allBalances
                        .filter(b => b.warehouse_type === 'SALES' && !b.sku.startsWith('BULK-'))
                        .reduce((sum, b) => sum + (parseInt(b.quantity) || 0), 0);
                },

                get kpiRawStock() {
                    return this.allBalances
                        .filter(b => b.sku.startsWith('RAW-') || b.sku.startsWith('BULK-'))
                        .reduce((sum, b) => sum + (parseInt(b.quantity) || 0), 0);
                },

                // Filter Actions
                setWarehouseTypeFilter(type) {
                    this.activeTab = 'balances';
                    this.selectedWhType = type;
                    this.$nextTick(() => {
                        window.scrollTo({ top: 300, behavior: 'smooth' });
                    });
                },

                setProductTypeFilter(type) {
                    this.activeTab = 'balances';
                    this.selectedProductType = type;
                    this.$nextTick(() => {
                        window.scrollTo({ top: 300, behavior: 'smooth' });
                    });
                },

                get filteredWarehouseOptions() {
                    const list = Array.isArray(this.allWarehouses) ? this.allWarehouses : Object.values(this.allWarehouses || {});
                    const q = String(this.whSearchText || '').trim().toLowerCase();
                    return list.filter(w => {
                        if (this.selectedWhType !== 'ALL' && w.type !== this.selectedWhType) {
                            return false;
                        }
                        if (!q) return true;
                        return String(w.name || '').toLowerCase().includes(q)
                            || String(w.type || '').toLowerCase().includes(q)
                            || String(w.tap_name || '').toLowerCase().includes(q);
                    }).slice(0, 80);
                },

                selectSpecificWarehouse(wh) {
                    if (!wh) {
                        this.selectedSpecificWh = 'ALL';
                        this.whSearchText = '';
                    } else {
                        this.selectedSpecificWh = String(wh.id);
                        this.whSearchText = '[' + wh.type + '] ' + wh.name;
                    }
                    this.whDropdownOpen = false;
                },

                clearSpecificWarehouse() {
                    this.selectedSpecificWh = 'ALL';
                    this.whSearchText = '';
                    this.whDropdownOpen = true;
                },

                applyAsOfDate(val) {
                    const picked = String(val || '').trim();
                    if (!picked || picked >= this.todayDate) {
                        window.location.href = this.inventoryIndexBaseUrl;
                        return;
                    }
                    window.location.href = this.inventoryIndexBaseUrl + '?as_of_date=' + encodeURIComponent(picked);
                },

                get exportBalancesUrl() {
                    const params = new URLSearchParams({
                        as_of_date: this.asOfDate || this.todayDate,
                        wh_type: this.selectedWhType || 'ALL',
                        warehouse_id: this.selectedSpecificWh || 'ALL',
                        product_type: this.selectedProductType || 'ALL',
                        hide_zero: this.hideZeroStock ? '1' : '0',
                        q: (this.searchQuery || '').trim(),
                    });
                    return '{{ route("inventory.export-balances") }}?' + params.toString();
                },

                resetFilters() {
                    this.selectedWhType = 'ALL';
                    this.selectedSpecificWh = 'ALL';
                    this.whSearchText = '';
                    this.whDropdownOpen = false;
                    this.selectedProductType = 'ALL';
                    this.searchQuery = '';
                    this.hideZeroStock = false;
                    this.mutationTypeFilter = 'ALL';
                    this.mutationDocFilter = 'ALL';
                    this.mutationWhFilter = 'ALL';
                    this.mutWhSearchText = '';
                    this.mutWhDropdownOpen = false;
                    this.mutationProductFilter = 'ALL';
                    this.mutProdSearchText = '';
                    this.mutProdDropdownOpen = false;
                    this.iccidStatusFilter = 'ALL';
                    this.iccidSearch = '';
                },

                // Tab 1 Filter Logic
                get filteredBalances() {
                    return this.allBalances.filter(item => {
                        // 1. Filter Tipe Gudang
                        if (this.selectedWhType !== 'ALL' && item.warehouse_type !== this.selectedWhType) {
                            return false;
                        }

                        // 2. Filter Gudang Spesifik
                        if (this.selectedSpecificWh !== 'ALL' && item.warehouse_id != this.selectedSpecificWh) {
                            return false;
                        }

                        // 3. Filter Tipe / Kategori Produk (dinamis dari product_categories + fallback produk lama)
                        if (this.selectedProductType !== 'ALL') {
                            if (this.selectedProductType === 'RAW_BULK') {
                                if (!item.sku.startsWith('RAW-') && !item.sku.startsWith('BULK-')) return false;
                            } else if (this.selectedProductType.startsWith('CAT_')) {
                                const catId = this.selectedProductType.replace('CAT_', '');
                                const itemCatId = (item.category_id !== null && item.category_id !== undefined && String(item.category_id) !== '')
                                    ? String(item.category_id)
                                    : '';
                                if (itemCatId !== '') {
                                    if (itemCatId !== catId) return false;
                                } else {
                                    const catMeta = this.categoryMap ? this.categoryMap[catId] : null;
                                    if (!catMeta) return false;
                                    const pType = String(item.product_type || '').toUpperCase().trim();
                                    const cCode = String(catMeta.code || '').toUpperCase().trim();
                                    const cName = String(catMeta.name || '').toUpperCase().trim();
                                    const matched =
                                        (cCode && pType === cCode) ||
                                        (cCode && pType !== '' && cCode.endsWith('-' + pType)) ||
                                        (cName && pType !== '' && cName.includes(pType));
                                    if (!matched) return false;
                                }
                            } else {
                                if (item.product_type !== this.selectedProductType) return false;
                            }
                        }

                        // 4. Sembunyikan Stok Kosong
                        if (this.hideZeroStock && parseInt(item.quantity) <= 0) {
                            return false;
                        }

                        // 5. Search Query
                        if (this.searchQuery) {
                            const q = this.searchQuery.toLowerCase();
                            const matchWh = item.warehouse_name.toLowerCase().includes(q);
                            const matchProd = item.product_name.toLowerCase().includes(q);
                            const matchSku = item.sku.toLowerCase().includes(q);
                            const matchTap = item.tap_name.toLowerCase().includes(q);
                            if (!matchWh && !matchProd && !matchSku && !matchTap) return false;
                        }

                        return true;
                    });
                },

                get totalFilteredQuantity() {
                    return this.filteredBalances.reduce((sum, item) => sum + (parseInt(item.quantity) || 0), 0);
                },

                // Tab 2 Searchable Dropdown Options & Actions
                get filteredMutWarehouseOptions() {
                    const list = Array.isArray(this.allWarehouses) ? this.allWarehouses : Object.values(this.allWarehouses || {});
                    const q = String(this.mutWhSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(w =>
                        String(w.name || '').toLowerCase().includes(q)
                        || String(w.type || '').toLowerCase().includes(q)
                        || String(w.tap_name || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectMutationWarehouse(wh) {
                    if (!wh) {
                        this.mutationWhFilter = 'ALL';
                        this.mutWhSearchText = '';
                    } else {
                        this.mutationWhFilter = String(wh.id);
                        this.mutWhSearchText = '[' + wh.type + '] ' + wh.name;
                    }
                    this.mutWhDropdownOpen = false;
                    this.fetchMutations(1);
                },

                clearMutationWarehouse() {
                    this.mutationWhFilter = 'ALL';
                    this.mutWhSearchText = '';
                    this.mutWhDropdownOpen = true;
                    this.fetchMutations(1);
                },

                get filteredMutProductOptions() {
                    const list = Array.isArray(this.allProducts) ? this.allProducts : Object.values(this.allProducts || {});
                    const q = String(this.mutProdSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(p =>
                        String(p.name || '').toLowerCase().includes(q)
                        || String(p.sku || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectMutationProduct(prod) {
                    if (!prod) {
                        this.mutationProductFilter = 'ALL';
                        this.mutProdSearchText = '';
                    } else {
                        this.mutationProductFilter = String(prod.id);
                        this.mutProdSearchText = prod.name + (prod.sku ? ' [' + prod.sku + ']' : '');
                    }
                    this.mutProdDropdownOpen = false;
                    this.fetchMutations(1);
                },

                clearMutationProduct() {
                    this.mutationProductFilter = 'ALL';
                    this.mutProdSearchText = '';
                    this.mutProdDropdownOpen = true;
                    this.fetchMutations(1);
                },

                setMutationDatePreset(preset) {
                    this.mutationDatePreset = preset;
                    const today = new Date();
                    const fmt = (d) => {
                        const y = d.getFullYear();
                        const m = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        return `${y}-${m}-${day}`;
                    };
                    if (preset === 'TODAY') {
                        const t = fmt(today);
                        this.mutationStartDate = t;
                        this.mutationEndDate = t;
                    } else if (preset === '7DAYS') {
                        const start = new Date(today);
                        start.setDate(today.getDate() - 6);
                        this.mutationStartDate = fmt(start);
                        this.mutationEndDate = fmt(today);
                    } else if (preset === 'MONTH') {
                        const start = new Date(today.getFullYear(), today.getMonth(), 1);
                        this.mutationStartDate = fmt(start);
                        this.mutationEndDate = fmt(today);
                    } else {
                        this.mutationStartDate = '';
                        this.mutationEndDate = '';
                    }
                    this.fetchMutations(1);
                },

                get exportMutationsUrl() {
                    const params = new URLSearchParams({
                        mutation_type: this.mutationTypeFilter || 'ALL',
                        doc_type: this.mutationDocFilter || 'ALL',
                        warehouse_id: this.mutationWhFilter || 'ALL',
                        product_id: this.mutationProductFilter || 'ALL',
                        start_date: this.mutationStartDate || '',
                        end_date: this.mutationEndDate || '',
                        sort: this.mutationSortOrder || 'ASC',
                        hide_void: this.hideVoidMutations ? '1' : '0',
                    });
                    return this.exportMutationsBaseUrl + '?' + params.toString();
                },

                openMutationsTab() {
                    this.activeTab = 'mutations';
                    if (!this.mutationsLoaded) {
                        this.fetchMutations(1);
                    }
                },

                async fetchMutations(page = 1) {
                    if (page < 1) page = 1;
                    this.mutationsLoading = true;
                    try {
                        const params = new URLSearchParams({
                            page: String(page),
                            per_page: String(this.mutationsPerPage || 50),
                            mutation_type: this.mutationTypeFilter || 'ALL',
                            doc_type: this.mutationDocFilter || 'ALL',
                            warehouse_id: this.mutationWhFilter || 'ALL',
                            product_id: this.mutationProductFilter || 'ALL',
                            start_date: this.mutationStartDate || '',
                            end_date: this.mutationEndDate || '',
                            sort: this.mutationSortOrder || 'ASC',
                            hide_void: this.hideVoidMutations ? '1' : '0',
                        });
                        const res = await fetch(this.mutationsEndpoint + '?' + params.toString(), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const json = await res.json();
                        this.mutationRows = Array.isArray(json.data) ? json.data : [];
                        this.mutationsPage = Number(json.current_page || 1);
                        this.mutationsLastPage = Number(json.last_page || 1);
                        this.mutationsTotal = Number(json.total || 0);
                        this.mutationsFrom = Number(json.from || 0);
                        this.mutationsTo = Number(json.to || 0);
                        this.mutationsSummaryIn = Number(json.summary?.total_in || 0);
                        this.mutationsSummaryOut = Number(json.summary?.total_out || 0);
                        this.mutationsSummaryNet = Number(json.summary?.net_qty || 0);
                        this.mutationsLoaded = true;
                    } catch (err) {
                        console.error('Gagal memuat buku kartu stok:', err);
                    } finally {
                        this.mutationsLoading = false;
                        this.$nextTick(() => {
                            if (typeof lucide !== 'undefined') lucide.createIcons();
                        });
                    }
                },

                // Tab 3 Filter Logic
                get filteredIccids() {
                    return this.allIccids.filter(u => {
                        if (this.iccidStatusFilter !== 'ALL' && u.status !== this.iccidStatusFilter) return false;
                        if (this.iccidSearch && !u.iccid_number.toLowerCase().includes(this.iccidSearch.toLowerCase())) return false;
                        return true;
                    });
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
