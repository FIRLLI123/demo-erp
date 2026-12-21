<x-app-layout>
    <x-slot name="title">Stock Adjustment (+/-) - Penyesuaian Stok Fisik</x-slot>
    <x-slot name="headerTitle">Stock Adjustment (Penyesuaian Stok)</x-slot>
    <x-slot name="badge">Inventori & Logistik</x-slot>

    <div x-data="stockAdjustmentApp()" x-init="init()" class="space-y-6">

        <!-- Flash / Session Alert -->
        <x-alert />

        <!-- Top Header & Action -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Penyesuaian Stok Fisik (Stock Adjustment)</span>
                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-100 text-purple-800 border border-purple-200">REALTIME UPDATE</span>
                </h2>
                <p class="text-xs text-slate-500">Penyesuaian saldo fisik gudang (+ Penambahan / - Pengurangan) akibat hasil opname, barang rusak, atau koreksi audit.</p>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('inventory.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 shadow-xs transition-all">
                    <i data-lucide="boxes" class="w-4 h-4 text-slate-500"></i>
                    <span>Saldo Stok Seluruh Gudang</span>
                </a>
                @can('stock_opname.create')
                <button @click="openModal()" type="button" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white flex items-center gap-2 shadow-sm hover:shadow transition-all">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-rose-400"></i>
                    <span>Buat Penyesuaian Stok</span>
                </button>
                @endcan
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <!-- 1. Total Penyesuaian -->
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Penyesuaian</span>
                    <span class="p-1 rounded-lg bg-slate-100 text-slate-700">
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    </span>
                </div>
                <div class="text-2xl font-extrabold font-mono text-slate-900">
                    {{ number_format($totalAdj, 0, ',', '.') }}
                    <span class="text-xs font-normal text-slate-400">dokumen</span>
                </div>
                <span class="text-[10px] text-slate-400 block mt-1">Total riwayat mutasi penyesuaian</span>
            </div>

            <!-- 2. Stok Masuk (+) -->
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Koreksi Tambah (+)</span>
                    <span class="p-1 rounded-lg bg-emerald-100 text-emerald-700">
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </span>
                </div>
                <div class="text-2xl font-extrabold font-mono text-emerald-600">
                    +{{ number_format($totalPlus, 0, ',', '.') }}
                    <span class="text-xs font-normal text-slate-400">pcs</span>
                </div>
                <span class="text-[10px] text-slate-400 block mt-1">Temuan fisik lebih opname</span>
            </div>

            <!-- 3. Stok Keluar (-) -->
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Koreksi Kurang (-)</span>
                    <span class="p-1 rounded-lg bg-rose-100 text-rose-700">
                        <i data-lucide="arrow-down-right" class="w-3.5 h-3.5"></i>
                    </span>
                </div>
                <div class="text-2xl font-extrabold font-mono text-rose-600">
                    -{{ number_format($totalMinus, 0, ',', '.') }}
                    <span class="text-xs font-normal text-slate-400">pcs</span>
                </div>
                <span class="text-[10px] text-slate-400 block mt-1">Barang rusak / hilang / selisih</span>
            </div>

            <!-- 4. Gudang Terdampak -->
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[11px] font-bold text-purple-700 uppercase tracking-wider">Gudang Terdampak</span>
                    <span class="p-1 rounded-lg bg-purple-100 text-purple-700">
                        <i data-lucide="warehouse" class="w-3.5 h-3.5"></i>
                    </span>
                </div>
                <div class="text-2xl font-extrabold font-mono text-purple-950">
                    {{ $totalWarehouseAffected }}
                    <span class="text-xs font-normal text-slate-400">lokasi</span>
                </div>
                <span class="text-[10px] text-slate-400 block mt-1">Titik simpan dengan adjustment</span>
            </div>
        </div>

        <!-- Filter & Table Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
            <!-- Filter Bar -->
            <div class="p-4 rounded-t-2xl border-b border-slate-300 bg-slate-200/75 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Filter Tipe Penyesuaian -->
                    <div class="inline-flex rounded-xl p-0.5 bg-slate-300/70 text-xs font-bold">
                        <button type="button" @click="typeFilter = 'ALL'" 
                                :class="typeFilter === 'ALL' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-700 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">Semua Tipe</button>
                        <button type="button" @click="typeFilter = 'IN'" 
                                :class="typeFilter === 'IN' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-700 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 cursor-pointer">
                            <span>(+) Tambah</span>
                        </button>
                        <button type="button" @click="typeFilter = 'OUT'" 
                                :class="typeFilter === 'OUT' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-700 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 cursor-pointer">
                            <span>(-) Kurang</span>
                        </button>
                    </div>

                    <!-- Filter Gudang (Searchable) -->
                    <div class="relative w-64" @click.outside="filterWhDropdownOpen = false">
                        <div class="relative flex items-center">
                            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                            <input type="text"
                                   x-model="filterWhSearchText"
                                   @focus="filterWhDropdownOpen = true"
                                   @click="filterWhDropdownOpen = true"
                                   @input="filterWhDropdownOpen = true; if (!filterWhSearchText.trim()) { whFilter = 'ALL'; }"
                                   placeholder="-- Semua Gudang --"
                                   autocomplete="off"
                                   class="w-full text-xs font-semibold bg-white border border-slate-400 rounded-xl pl-8 pr-8 py-1.5 text-slate-800 focus:ring-slate-900 focus:border-slate-900">
                            <button type="button"
                                    x-show="whFilter !== 'ALL' || filterWhSearchText"
                                    x-cloak
                                    @click="clearFilterWh()"
                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                    title="Reset gudang">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-show="whFilter === 'ALL' && !filterWhSearchText"
                                    @click="filterWhDropdownOpen = !filterWhDropdownOpen"
                                    class="absolute right-2.5 text-slate-400 hover:text-slate-700 cursor-pointer">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div x-show="filterWhDropdownOpen"
                             x-cloak
                             class="absolute left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 divide-y divide-slate-100">
                            <button type="button"
                                    @click="selectFilterWh(null)"
                                    :class="whFilter === 'ALL' ? 'bg-purple-50 text-purple-700' : 'hover:bg-slate-50 text-slate-700'"
                                    class="w-full text-left px-3 py-2 text-xs font-bold transition-colors cursor-pointer">
                                -- Semua Gudang --
                            </button>
                            <template x-for="wh in filteredFilterWhOptions" :key="'flt-wh-' + wh.id">
                                <button type="button"
                                        @click="selectFilterWh(wh)"
                                        :class="String(whFilter) === String(wh.id) ? 'bg-purple-50' : 'hover:bg-slate-50'"
                                        class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                    <span class="text-xs font-bold text-slate-900 truncate" x-text="wh.name"></span>
                                    <span class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-600" x-text="wh.type"></span>
                                </button>
                            </template>
                            <template x-if="filteredFilterWhOptions.length === 0">
                                <div class="px-3 py-4 text-center text-xs text-slate-400 italic">Gudang tidak ditemukan.</div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Search (Pojok Kanan Atas) -->
                <x-search-input model="searchQuery" placeholder="Cari no. dok, produk, catatan..." width="w-full md:w-72" />
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                            <th class="py-3 px-4">No. Dokumen</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Gudang</th>
                            <th class="py-3 px-4">Produk</th>
                            <th class="py-3 px-4 text-center">Jenis</th>
                            <th class="py-3 px-4 text-right">Qty Penyesuaian</th>
                            <th class="py-3 px-4 text-right">Saldo Akhir</th>
                            <th class="py-3 px-4">Keterangan / Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <template x-for="item in paginatedAdjustments" :key="item.id">
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900" x-text="item.doc_number"></td>
                                <td class="py-3 px-4 text-slate-500 whitespace-nowrap" x-text="item.date"></td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800" x-text="item.warehouse_name"></div>
                                    <span class="text-[10px] text-slate-400 uppercase font-mono" x-text="item.warehouse_type"></span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900" x-text="item.product_name"></div>
                                    <span class="text-[10px] text-slate-400 font-mono" x-text="item.sku"></span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span x-show="item.mutation_type === 'IN'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <i data-lucide="plus" class="w-3 h-3"></i> PENAMBAHAN
                                    </span>
                                    <span x-show="item.mutation_type === 'OUT'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        <i data-lucide="minus" class="w-3 h-3"></i> PENGURANGAN
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-extrabold" :class="item.mutation_type === 'IN' ? 'text-emerald-600' : 'text-rose-600'">
                                    <span x-text="item.mutation_type === 'IN' ? '+' + item.quantity.toLocaleString('id-ID') : '-' + item.quantity.toLocaleString('id-ID')"></span>
                                    <span class="text-[10px] text-slate-400 font-normal">pcs</span>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900">
                                    <span x-text="item.balance_after.toLocaleString('id-ID')"></span>
                                    <span class="text-[10px] text-slate-400 font-normal">pcs</span>
                                </td>
                                <td class="py-3 px-4 max-w-xs text-slate-600 text-xs truncate" :title="item.notes" x-text="item.notes"></td>
                            </tr>
                        </template>
                        <tr x-show="filteredAdjustments.length === 0">
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                    <i data-lucide="inbox" class="w-6 h-6"></i>
                                </div>
                                <p class="text-xs font-semibold">Tidak ada riwayat penyesuaian stok yang sesuai filter.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div x-show="filteredAdjustments.length > 0"
                 class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 rounded-b-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2 text-slate-600 font-medium">
                    <span>
                        Menampilkan
                        <strong class="text-slate-900" x-text="pageStartIndex"></strong> -
                        <strong class="text-slate-900" x-text="pageEndIndex"></strong>
                        dari <strong class="text-slate-900" x-text="filteredAdjustments.length.toLocaleString('id-ID')"></strong> data
                    </span>
                    <span class="text-slate-300">|</span>
                    <label class="inline-flex items-center gap-1.5">
                        <span>Baris:</span>
                        <select x-model.number="perPage" class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-bold text-slate-800 focus:outline-none">
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                </div>

                <div class="flex items-center gap-1 flex-wrap">
                    <button type="button"
                            @click="goToPage(currentPage - 1)"
                            :disabled="currentPage <= 1"
                            :class="currentPage <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200 cursor-pointer'"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 font-bold text-slate-700">
                        Prev
                    </button>
                    <template x-for="p in visiblePages" :key="'adj-pg-' + p">
                        <button type="button"
                                @click="goToPage(p)"
                                :class="p === currentPage ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'"
                                class="min-w-[30px] px-2 py-1 rounded-lg border font-bold cursor-pointer"
                                x-text="p">
                        </button>
                    </template>
                    <button type="button"
                            @click="goToPage(currentPage + 1)"
                            :disabled="currentPage >= totalPages"
                            :class="currentPage >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200 cursor-pointer'"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 font-bold text-slate-700">
                        Next
                    </button>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- MODAL FORM: BUAT STOCK ADJUSTMENT REALTIME     -->
        <!-- ============================================== -->
        <div x-show="isModalOpen" 
             x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto" 
             aria-labelledby="modal-title" 
             role="dialog" 
             aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <!-- Backdrop -->
                <div x-show="isModalOpen" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 transition-opacity bg-slate-900/60 backdrop-blur-xs" 
                     @click="closeModal()"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal Panel (Opsi 1: Tabel Isi Langsung Multi-Item) -->
                <div x-show="isModalOpen" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-3xl text-left overflow-visible shadow-2xl transform transition-all sm:my-6 sm:align-middle sm:max-w-5xl sm:w-full border border-slate-200">
                    
                    <form action="{{ route('inventory.adjustment.store') }}" 
                          method="POST" 
                          @submit="handleFormSubmit($event)" 
                          data-loading-title="Memproses Penyesuaian Stok"
                          data-loading-sub="Menyesuaikan saldo fisik gudang & mencatat kartu mutasi..."
                          data-doctype="ADJ">
                        @csrf
                        <!-- Header Modal -->
                        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/80 rounded-t-3xl flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center">
                                    <i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-extrabold text-slate-900">Form Stock Adjustment Multi-Item</h3>
                                    <p class="text-[11px] text-slate-500">Pilih gudang, lalu isi qty langsung di baris produk yang ingin disesuaikan (baris kosong otomatis diabaikan).</p>
                                </div>
                            </div>
                            <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg cursor-pointer">
                                <i data-lucide="x" class="w-5 h-5"></i>
                            </button>
                        </div>

                        <!-- Form Body -->
                        <div class="p-5 space-y-4 text-xs">
                            <!-- 1. Baris Header Form: Gudang, Tanggal, Alasan -->
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                <!-- Pilihan Gudang (Searchable) -->
                                <div class="md:col-span-5">
                                    <label class="block font-bold text-slate-700 mb-1">Gudang <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="warehouse_id" :value="formWarehouse" required>
                                    <div class="relative" @click.outside="whDropdownOpen = false">
                                        <div class="relative flex items-center">
                                            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                            <input type="text"
                                                   x-model="whSearchText"
                                                   @focus="whDropdownOpen = true"
                                                   @click="whDropdownOpen = true"
                                                   @input="whDropdownOpen = true; if (!whSearchText) { formWarehouse = ''; }"
                                                   placeholder="Ketik cari nama / tipe gudang..."
                                                   autocomplete="off"
                                                   class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl pl-8 pr-8 py-2 text-slate-800 focus:ring-slate-900 focus:border-slate-900">
                                            <button type="button"
                                                    x-show="formWarehouse || whSearchText"
                                                    x-cloak
                                                    @click="clearWarehouse()"
                                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                                    title="Ganti gudang">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <button type="button"
                                                    x-show="!formWarehouse && !whSearchText"
                                                    @click="whDropdownOpen = !whDropdownOpen"
                                                    class="absolute right-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                        <div x-show="whDropdownOpen"
                                             x-cloak
                                             class="absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                            <template x-for="(wh, wIdx) in filteredWarehouseOptions" :key="'adj-wh-' + wh.id + '-' + wIdx">
                                                <button type="button"
                                                        @click="selectWarehouse(wh)"
                                                        :class="String(formWarehouse) === String(wh.id) ? 'bg-purple-50' : 'hover:bg-slate-50'"
                                                        class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <span class="text-xs font-bold text-slate-900 truncate" x-text="wh.name"></span>
                                                    <span class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-600" x-text="wh.type"></span>
                                                </button>
                                            </template>
                                            <template x-if="filteredWarehouseOptions.length === 0">
                                                <div class="px-3 py-4 text-center text-xs text-slate-400 italic">
                                                    Gudang tidak ditemukan.
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tanggal -->
                                <div class="md:col-span-3">
                                    <label class="block font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                                    <input type="date" name="date" x-model="formDate" required
                                           class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:ring-slate-900 focus:border-slate-900">
                                </div>

                                <!-- Alasan Umum -->
                                <div class="md:col-span-4">
                                    <label class="block font-bold text-slate-700 mb-1">Alasan Penyesuaian <span class="text-rose-500">*</span></label>
                                    <input type="text" name="notes" x-model="formNotes" required maxlength="255"
                                           placeholder="Contoh: Hasil stock opname / barang rusak"
                                           class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:ring-slate-900 focus:border-slate-900">
                                </div>
                            </div>

                            <!-- 2. Toolbar Tabel Produk -->
                            <div class="p-3 rounded-2xl bg-slate-100/90 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <!-- Filter Tab Baris -->
                                    <div class="inline-flex rounded-xl p-0.5 bg-slate-200/90 text-[11px] font-bold">
                                        <button type="button" @click="gridFilter = 'ALL'"
                                                :class="gridFilter === 'ALL' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                                class="px-2.5 py-1 rounded-lg transition-all cursor-pointer">
                                            Semua (<span x-text="allProducts.length"></span>)
                                        </button>
                                        <button type="button" @click="gridFilter = 'IN_STOCK'"
                                                :class="gridFilter === 'IN_STOCK' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                                class="px-2.5 py-1 rounded-lg transition-all cursor-pointer">
                                            Berstok (&gt;0)
                                        </button>
                                        <button type="button" @click="gridFilter = 'FILLED'"
                                                :class="gridFilter === 'FILLED' ? 'bg-purple-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                                class="px-2.5 py-1 rounded-lg transition-all cursor-pointer">
                                            Terisi (<span x-text="selectedItemsList.length"></span>)
                                        </button>
                                    </div>

                                    <!-- Set Default Arah Massal -->
                                    <div class="inline-flex items-center gap-1 pl-1 border-l border-slate-300 text-[11px]">
                                        <span class="text-slate-500 font-semibold hidden sm:inline">Default:</span>
                                        <button type="button" @click="setDefaultDirection('PLUS')"
                                                :class="defaultType === 'PLUS' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-300'"
                                                class="px-2 py-1 rounded-lg font-bold transition-all cursor-pointer">+ Tambah</button>
                                        <button type="button" @click="setDefaultDirection('MINUS')"
                                                :class="defaultType === 'MINUS' ? 'bg-rose-600 text-white' : 'bg-white text-slate-600 border border-slate-300'"
                                                class="px-2 py-1 rounded-lg font-bold transition-all cursor-pointer">- Kurang</button>
                                    </div>

                                    <button type="button"
                                            x-show="selectedItemsList.length > 0"
                                            x-cloak
                                            @click="resetAllEntries()"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 cursor-pointer">
                                        Reset Isian
                                    </button>
                                </div>

                                <!-- Search Cepat Produk -->
                                <div class="relative w-full md:w-64">
                                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                    <input type="text"
                                           x-model="productSearchText"
                                           placeholder="Cari SKU / nama produk..."
                                           autocomplete="off"
                                           class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl pl-8 pr-7 py-1.5 text-slate-800 focus:ring-slate-900 focus:border-slate-900">
                                    <button type="button" x-show="productSearchText" x-cloak @click="productSearchText = ''"
                                            class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- 3. Tabel Isi Langsung Produk -->
                            <div class="border border-slate-200 rounded-2xl overflow-hidden bg-white">
                                <template x-if="!formWarehouse">
                                    <div class="py-12 px-6 text-center">
                                        <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center mx-auto mb-2.5">
                                            <i data-lucide="warehouse" class="w-5 h-5"></i>
                                        </div>
                                        <p class="text-xs font-bold text-slate-700">Pilih Gudang Terlebih Dahulu</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Daftar stok produk per gudang akan langsung tampil di sini untuk diisi cepat.</p>
                                    </div>
                                </template>

                                <template x-if="formWarehouse">
                                    <div class="max-h-[45vh] overflow-y-auto">
                                        <table class="w-full text-left text-xs">
                                            <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                                <tr>
                                                    <th class="py-2.5 px-3.5">Produk & SKU</th>
                                                    <th class="py-2.5 px-3 text-right w-24">Stok Sistem</th>
                                                    <th class="py-2.5 px-3 text-center w-36">Tipe (+/-)</th>
                                                    <th class="py-2.5 px-3 text-right w-32">Qty Adjust</th>
                                                    <th class="py-2.5 px-3.5 text-right w-28">Saldo Akhir</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <template x-for="prod in visibleGridProducts" :key="'grid-p-' + prod.id">
                                                    <tr :class="getRowBgClass(prod.id)" class="transition-colors">
                                                        <td class="py-2 px-3.5">
                                                            <div class="font-bold text-slate-900 leading-tight" x-text="prod.name"></div>
                                                            <div class="text-[10px] font-mono text-slate-400 mt-0.5" x-text="prod.sku"></div>
                                                        </td>
                                                        <td class="py-2 px-3 text-right font-mono font-bold"
                                                            :class="getProductStockInWh(prod.id) > 0 ? 'text-slate-800' : 'text-slate-300'"
                                                            x-text="getProductStockInWh(prod.id).toLocaleString('id-ID')">
                                                        </td>
                                                        <td class="py-2 px-3 text-center">
                                                            <div class="inline-flex rounded-lg p-0.5 bg-slate-100 border border-slate-200">
                                                                <button type="button"
                                                                        @click="setRowType(prod.id, 'PLUS')"
                                                                        :class="getRowType(prod.id) === 'PLUS' ? 'bg-emerald-600 text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                                                        class="px-2 py-1 rounded-md text-[11px] font-extrabold transition-all cursor-pointer">
                                                                    + Tambah
                                                                </button>
                                                                <button type="button"
                                                                        @click="setRowType(prod.id, 'MINUS')"
                                                                        :class="getRowType(prod.id) === 'MINUS' ? 'bg-rose-600 text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                                                        class="px-2 py-1 rounded-md text-[11px] font-extrabold transition-all cursor-pointer">
                                                                    - Kurang
                                                                </button>
                                                            </div>
                                                        </td>
                                                        <td class="py-2 px-3 text-right">
                                                            <input type="number"
                                                                   min="0"
                                                                   step="1"
                                                                   :value="getRowQty(prod.id) || ''"
                                                                   @input="setRowQty(prod.id, $event.target.value)"
                                                                   placeholder="0"
                                                                   :class="isRowInvalid(prod.id) ? 'border-rose-500 bg-rose-50 text-rose-700' : (getRowQty(prod.id) > 0 ? (getRowType(prod.id) === 'PLUS' ? 'border-emerald-500 bg-emerald-50/40 text-emerald-800' : 'border-rose-400 bg-rose-50/40 text-rose-800') : 'border-slate-300 bg-white text-slate-800')"
                                                                   class="w-24 text-right text-xs font-mono font-extrabold border rounded-lg px-2.5 py-1.5 focus:ring-slate-900 focus:border-slate-900">
                                                        </td>
                                                        <td class="py-2 px-3.5 text-right font-mono font-extrabold">
                                                            <template x-if="getRowQty(prod.id) > 0">
                                                                <div>
                                                                    <span :class="isRowInvalid(prod.id) ? 'text-rose-600' : (getRowType(prod.id) === 'PLUS' ? 'text-emerald-700' : 'text-amber-700')"
                                                                          x-text="getRowFinalStock(prod.id).toLocaleString('id-ID')"></span>
                                                                    <span x-show="isRowInvalid(prod.id)" class="block text-[9px] font-sans font-bold text-rose-600">Stok kurang!</span>
                                                                </div>
                                                            </template>
                                                            <template x-if="!(getRowQty(prod.id) > 0)">
                                                                <span class="text-slate-300">-</span>
                                                            </template>
                                                        </td>
                                                    </tr>
                                                </template>
                                                <template x-if="visibleGridProducts.length === 0">
                                                    <tr>
                                                        <td colspan="5" class="py-8 text-center text-xs text-slate-400 italic">
                                                            Tidak ada produk yang cocok dengan filter / pencarian.
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </template>
                            </div>

                            <!-- Hidden inputs hanya untuk baris yang terisi (qty > 0) -->
                            <div class="hidden">
                                <template x-for="(entry, idx) in selectedItemsList" :key="'submit-item-' + entry.product_id">
                                    <div>
                                        <input type="hidden" :name="'items[' + idx + '][product_id]'" :value="entry.product_id">
                                        <input type="hidden" :name="'items[' + idx + '][adjustment_type]'" :value="entry.type">
                                        <input type="hidden" :name="'items[' + idx + '][quantity]'" :value="entry.qty">
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Footer Modal dengan Ringkasan Realtime -->
                        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/80 rounded-b-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-200/80 text-slate-800 font-bold">
                                    Terpilih: <span class="font-mono" x-text="selectedItemsList.length"></span> produk
                                </span>
                                <span x-show="totalSelectedPlus > 0" x-cloak class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-mono font-bold">
                                    +<span x-text="totalSelectedPlus.toLocaleString('id-ID')"></span> pcs
                                </span>
                                <span x-show="totalSelectedMinus > 0" x-cloak class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-800 font-mono font-bold">
                                    -<span x-text="totalSelectedMinus.toLocaleString('id-ID')"></span> pcs
                                </span>
                                <span x-show="invalidRowCount > 0" x-cloak class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold">
                                    <span x-text="invalidRowCount"></span> baris stok kurang!
                                </span>
                            </div>

                            <div class="flex items-center justify-end gap-2.5">
                                <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" 
                                        :disabled="!canSubmit"
                                        :class="!canSubmit ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-slate-900 hover:bg-slate-800'"
                                        class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                                    <i x-show="!isSubmitting" data-lucide="check" class="w-4 h-4 text-emerald-400"></i>
                                    <span x-show="isSubmitting" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                    <span x-text="isSubmitting ? 'Menyimpan...' : ('Simpan Penyesuaian' + (selectedItemsList.length > 0 ? ' (' + selectedItemsList.length + ' Item)' : ''))"></span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

    <!-- Alpine App Logic -->
    <script>
        function stockAdjustmentApp() {
            return {
                isModalOpen: false,
                isSubmitting: false,
                typeFilter: 'ALL',
                whFilter: 'ALL',
                filterWhSearchText: '',
                filterWhDropdownOpen: false,
                searchQuery: '',
                currentPage: 1,
                perPage: 15,
                adjustments: @json($adjustments),
                balances: @json($balances),
                allProducts: @json($products),
                allWarehouses: @json($warehouses),

                // Form Multi-Item states
                formWarehouse: '',
                whSearchText: '',
                whDropdownOpen: false,
                formDate: '{{ date("Y-m-d") }}',
                formNotes: '',
                productSearchText: '',
                gridFilter: 'ALL', // ALL | IN_STOCK | FILLED
                defaultType: 'PLUS',
                entries: {}, // { [productId]: { type: 'PLUS'|'MINUS', qty: number } }

                get balanceMap() {
                    const map = {};
                    if (!this.formWarehouse) return map;
                    const whStr = String(this.formWarehouse);
                    for (const b of this.balances) {
                        if (String(b.warehouse_id) === whStr) {
                            map[String(b.product_id)] = Number(b.quantity) || 0;
                        }
                    }
                    return map;
                },

                get filteredWarehouseOptions() {
                    const list = Array.isArray(this.allWarehouses) ? this.allWarehouses : Object.values(this.allWarehouses || {});
                    const q = String(this.whSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(w =>
                        String(w.name || '').toLowerCase().includes(q) ||
                        String(w.type || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectWarehouse(wh) {
                    this.formWarehouse = String(wh.id);
                    this.whSearchText = wh.name + ' (' + wh.type + ')';
                    this.whDropdownOpen = false;
                },

                clearWarehouse() {
                    this.formWarehouse = '';
                    this.whSearchText = '';
                    this.whDropdownOpen = true;
                },

                getProductStockInWh(productId) {
                    if (!this.formWarehouse) return 0;
                    return this.balanceMap[String(productId)] || 0;
                },

                getRowType(productId) {
                    const key = String(productId);
                    return (this.entries[key] && this.entries[key].type) ? this.entries[key].type : this.defaultType;
                },

                getRowQty(productId) {
                    const key = String(productId);
                    return (this.entries[key] && Number(this.entries[key].qty) > 0) ? Number(this.entries[key].qty) : 0;
                },

                setRowType(productId, type) {
                    const key = String(productId);
                    const curQty = this.getRowQty(productId);
                    this.entries = {
                        ...this.entries,
                        [key]: { type: type, qty: curQty }
                    };
                },

                setRowQty(productId, rawVal) {
                    const key = String(productId);
                    const parsed = Math.max(0, parseInt(rawVal, 10) || 0);
                    const curType = this.getRowType(productId);
                    if (parsed <= 0) {
                        const copy = { ...this.entries };
                        delete copy[key];
                        this.entries = copy;
                    } else {
                        this.entries = {
                            ...this.entries,
                            [key]: { type: curType, qty: parsed }
                        };
                    }
                },

                setDefaultDirection(dir) {
                    this.defaultType = dir;
                },

                resetAllEntries() {
                    this.entries = {};
                },

                getRowFinalStock(productId) {
                    const stock = this.getProductStockInWh(productId);
                    const qty = this.getRowQty(productId);
                    return this.getRowType(productId) === 'PLUS' ? (stock + qty) : (stock - qty);
                },

                isRowInvalid(productId) {
                    const qty = this.getRowQty(productId);
                    if (qty <= 0) return false;
                    return this.getRowType(productId) === 'MINUS' && qty > this.getProductStockInWh(productId);
                },

                getRowBgClass(productId) {
                    const qty = this.getRowQty(productId);
                    if (qty <= 0) return 'hover:bg-slate-50/80';
                    if (this.isRowInvalid(productId)) return 'bg-rose-50/90';
                    return this.getRowType(productId) === 'PLUS' ? 'bg-emerald-50/50' : 'bg-amber-50/50';
                },

                get selectedItemsList() {
                    const out = [];
                    for (const [pid, val] of Object.entries(this.entries)) {
                        const qty = Number(val && val.qty) || 0;
                        if (qty > 0) {
                            out.push({
                                product_id: pid,
                                type: val.type || this.defaultType,
                                qty: qty
                            });
                        }
                    }
                    return out;
                },

                get totalSelectedPlus() {
                    return this.selectedItemsList
                        .filter(i => i.type === 'PLUS')
                        .reduce((sum, i) => sum + i.qty, 0);
                },

                get totalSelectedMinus() {
                    return this.selectedItemsList
                        .filter(i => i.type === 'MINUS')
                        .reduce((sum, i) => sum + i.qty, 0);
                },

                get invalidRowCount() {
                    return this.selectedItemsList.filter(i => this.isRowInvalid(i.product_id)).length;
                },

                get canSubmit() {
                    return !this.isSubmitting
                        && Boolean(this.formWarehouse)
                        && this.formNotes.trim().length > 0
                        && this.selectedItemsList.length > 0
                        && this.invalidRowCount === 0;
                },

                get visibleGridProducts() {
                    const q = (this.productSearchText || '').trim().toLowerCase();
                    return this.allProducts.filter(p => {
                        if (this.gridFilter === 'IN_STOCK' && this.getProductStockInWh(p.id) <= 0) {
                            return false;
                        }
                        if (this.gridFilter === 'FILLED' && this.getRowQty(p.id) <= 0) {
                            return false;
                        }
                        if (q) {
                            const name = String(p.name || '').toLowerCase();
                            const sku = String(p.sku || '').toLowerCase();
                            return name.includes(q) || sku.includes(q);
                        }
                        return true;
                    });
                },

                handleFormSubmit(event) {
                    if (!this.canSubmit) {
                        event.preventDefault();
                        return;
                    }
                    this.isSubmitting = true;
                },

                init() {
                    this.$watch('typeFilter', () => { this.currentPage = 1; });
                    this.$watch('whFilter', () => { this.currentPage = 1; });
                    this.$watch('searchQuery', () => { this.currentPage = 1; });
                    this.$watch('perPage', () => { this.currentPage = 1; });
                    this.$nextTick(() => {
                        if (window.lucide) {
                            window.lucide.createIcons();
                        }
                    });
                },

                get filteredFilterWhOptions() {
                    const list = Array.isArray(this.allWarehouses) ? this.allWarehouses : Object.values(this.allWarehouses || {});
                    const q = String(this.filterWhSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(w =>
                        String(w.name || '').toLowerCase().includes(q) ||
                        String(w.type || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectFilterWh(wh) {
                    if (!wh) {
                        this.whFilter = 'ALL';
                        this.filterWhSearchText = '';
                    } else {
                        this.whFilter = String(wh.id);
                        this.filterWhSearchText = wh.name + ' (' + wh.type + ')';
                    }
                    this.filterWhDropdownOpen = false;
                },

                clearFilterWh() {
                    this.whFilter = 'ALL';
                    this.filterWhSearchText = '';
                    this.filterWhDropdownOpen = true;
                },

                openModal() {
                    this.isSubmitting = false;
                    this.entries = {};
                    this.productSearchText = '';
                    this.gridFilter = 'ALL';
                    this.isModalOpen = true;
                    this.$nextTick(() => {
                        if (window.lucide) {
                            window.lucide.createIcons();
                        }
                    });
                },

                closeModal() {
                    if (this.isSubmitting) return;
                    this.isModalOpen = false;
                },

                get filteredAdjustments() {
                    return this.adjustments.filter(item => {
                        if (this.typeFilter !== 'ALL' && item.mutation_type !== this.typeFilter) {
                            return false;
                        }
                        if (this.whFilter !== 'ALL' && String(item.warehouse_id) !== String(this.whFilter)) {
                            return false;
                        }
                        if (this.searchQuery.trim() !== '') {
                            const q = this.searchQuery.toLowerCase();
                            const doc = (item.doc_number || '').toLowerCase();
                            const prod = (item.product_name || '').toLowerCase();
                            const wh = (item.warehouse_name || '').toLowerCase();
                            const notes = (item.notes || '').toLowerCase();
                            return doc.includes(q) || prod.includes(q) || wh.includes(q) || notes.includes(q);
                        }
                        return true;
                    });
                },

                get totalPages() {
                    return Math.max(1, Math.ceil(this.filteredAdjustments.length / (Number(this.perPage) || 15)));
                },

                get paginatedAdjustments() {
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    const start = (page - 1) * size;
                    return this.filteredAdjustments.slice(start, start + size);
                },

                get pageStartIndex() {
                    if (this.filteredAdjustments.length === 0) return 0;
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    return (page - 1) * size + 1;
                },

                get pageEndIndex() {
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    return Math.min(page * size, this.filteredAdjustments.length);
                },

                get visiblePages() {
                    const total = this.totalPages;
                    const cur = Math.min(this.currentPage, total);
                    const start = Math.max(1, cur - 2);
                    const end = Math.min(total, start + 4);
                    const adjStart = Math.max(1, end - 4);
                    const pages = [];
                    for (let p = adjStart; p <= end; p++) pages.push(p);
                    return pages;
                },

                goToPage(p) {
                    const target = Math.max(1, Math.min(this.totalPages, p));
                    this.currentPage = target;
                }
            }
        }
    </script>
</x-app-layout>

