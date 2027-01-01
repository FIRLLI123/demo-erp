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

        <!-- Tab Switcher Riwayat SA -->
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="historyTab = 'DOCS'"
                    :class="historyTab === 'DOCS' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 cursor-pointer">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                <span>1. Dokumen SA (Header &amp; Detail)</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono"
                      :class="historyTab === 'DOCS' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                      x-text="saDocuments.length"></span>
            </button>
            <button type="button"
                    @click="historyTab = 'LOG'"
                    :class="historyTab === 'LOG' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 cursor-pointer">
                <i data-lucide="history" class="w-4 h-4"></i>
                <span>2. Log Mutasi SA (Semua / Data Lama)</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono"
                      :class="historyTab === 'LOG' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                      x-text="adjustments.length"></span>
            </button>
        </div>

        <!-- TAB 1: DOKUMEN SA (HEADER & DETAIL + CETAK BA + VOID) -->
        <div x-show="historyTab === 'DOCS'" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-300 bg-slate-200/75 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-xl p-0.5 bg-slate-300/70 text-xs font-bold">
                        <button type="button" @click="docStatusFilter = 'ALL'"
                                :class="docStatusFilter === 'ALL' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-700 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">Semua</button>
                        <button type="button" @click="docStatusFilter = 'POSTED'"
                                :class="docStatusFilter === 'POSTED' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-700 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">POSTED</button>
                        <button type="button" @click="docStatusFilter = 'VOID'"
                                :class="docStatusFilter === 'VOID' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-700 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">VOID</button>
                    </div>
                    <span class="text-[11px] font-semibold text-slate-600">
                        Menampilkan <strong x-text="filteredSaDocs.length"></strong> dokumen SA
                    </span>
                </div>
                <div class="w-full md:w-72">
                    <input type="text" x-model="docSearch" placeholder="Cari no. ADJ, gudang, deskripsi, pembuat..."
                           class="w-full text-xs font-semibold bg-white border border-slate-400 rounded-xl px-3 py-1.5 text-slate-800 focus:outline-none focus:border-slate-900">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                            <th class="py-3 px-4">No. Dokumen</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Gudang</th>
                            <th class="py-3 px-4 text-center">Item &amp; Total Qty</th>
                            <th class="py-3 px-4">Deskripsi / Berita Acara</th>
                            <th class="py-3 px-4">Dibuat Oleh</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        <template x-for="doc in filteredSaDocs" :key="'sadoc-' + doc.id">
                            <tr class="hover:bg-slate-50/70 transition-colors" :class="doc.status === 'VOID' ? 'bg-rose-50/30 opacity-80' : ''">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 whitespace-nowrap" x-text="doc.doc_number"></td>
                                <td class="py-3 px-4 text-slate-600 whitespace-nowrap" x-text="doc.adjustment_date"></td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800" x-text="doc.warehouse_name"></div>
                                    <div class="text-[10px] text-slate-400" x-text="(doc.tap_name || '-') + ' • ' + (doc.warehouse_type || '')"></div>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="font-bold text-slate-800" x-text="(doc.total_items || 0) + ' item'"></div>
                                    <div class="text-[10px] font-mono">
                                        <span x-show="Number(doc.total_qty_in) > 0" class="text-emerald-700 font-extrabold" x-text="'+' + Number(doc.total_qty_in).toLocaleString('id-ID')"></span>
                                        <span x-show="Number(doc.total_qty_in) > 0 && Number(doc.total_qty_out) > 0" class="text-slate-400"> / </span>
                                        <span x-show="Number(doc.total_qty_out) > 0" class="text-rose-700 font-extrabold" x-text="'-' + Number(doc.total_qty_out).toLocaleString('id-ID')"></span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 max-w-xs">
                                    <div class="text-slate-700 line-clamp-2" x-text="doc.description || '-'"></div>
                                    <template x-if="doc.status === 'VOID' && doc.void_reason">
                                        <div class="text-[10px] text-rose-700 font-semibold mt-0.5" x-text="'Alasan Void: ' + doc.void_reason"></div>
                                    </template>
                                </td>
                                <td class="py-3 px-4 text-[11px] text-slate-600">
                                    <div class="font-bold text-slate-800" x-text="doc.created_by || '-'"></div>
                                    <template x-if="doc.status === 'VOID'">
                                        <div class="text-[10px] text-rose-600" x-text="'Void: ' + (doc.voided_by || '-')"></div>
                                    </template>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border"
                                          :class="doc.status === 'VOID' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200'"
                                          x-text="doc.status"></span>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openSaDocDetail(doc)"
                                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-900 hover:text-white text-slate-700 font-bold text-[11px] transition cursor-pointer">
                                            Detail
                                        </button>
                                        <a :href="'{{ url('/inventory/adjustment/print') }}/' + doc.id" target="_blank"
                                           class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 font-bold text-[11px] transition">
                                            Cetak BA
                                        </a>
                                        @can('stock_opname.create')
                                        <template x-if="doc.status === 'POSTED'">
                                            <button type="button" @click="openSaVoidModal(doc)"
                                                    class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold text-[11px] transition cursor-pointer">
                                                Void
                                            </button>
                                        </template>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <template x-if="filteredSaDocs.length === 0">
                            <tr>
                                <td colspan="8" class="py-10 text-center text-slate-400">
                                    <p class="font-bold text-slate-600">Belum ada dokumen SA (Header &amp; Detail) yang sesuai filter.</p>
                                    <p class="text-[11px] mt-1">
                                        Dokumen SA baru akan otomatis muncul di sini lengkap dengan tombol <strong>Cetak Berita Acara</strong> &amp; <strong>Void</strong>.
                                        Untuk melihat histori SA lama, klik tab <button type="button" @click="historyTab = 'LOG'" class="text-indigo-600 font-bold underline cursor-pointer">2. Log Mutasi SA</button>.
                                    </p>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: Filter & Table Card (Tampilan Log Mutasi SA Lama — Utuh) -->
        <div x-show="historyTab === 'LOG'" x-cloak class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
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
                    
                    <!-- Header Modal + Tab Switcher (1 Gudang vs Multi-Gudang Paste Excel) -->
                    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/80 rounded-t-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                                <i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900">Form Stock Adjustment</h3>
                                <p class="text-[11px] text-slate-500" x-text="modalTab === 'SINGLE' ? 'Mode 1 Gudang: pilih gudang lalu isi qty di baris produk.' : 'Mode Multi-Gudang: pilih TAP lalu paste SKU | QTY | GUDANG langsung dari Excel.'"></p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="inline-flex rounded-xl p-1 bg-slate-200/80 text-xs font-extrabold">
                                <button type="button"
                                        @click="modalTab = 'SINGLE'"
                                        :class="modalTab === 'SINGLE' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">
                                    1 Gudang
                                </button>
                                <button type="button"
                                        @click="modalTab = 'MULTI_WH'; $nextTick(() => { if (window.lucide) lucide.createIcons(); })"
                                        :class="modalTab === 'MULTI_WH' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer inline-flex items-center gap-1">
                                    <i data-lucide="clipboard-paste" class="w-3.5 h-3.5"></i>
                                    <span>Multi-Gudang (Excel)</span>
                                </button>
                            </div>
                            <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg cursor-pointer">
                                <i data-lucide="x" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- TAB 1: FORM 1 GUDANG (MULTI-ITEM EXISTING — TIDAK DISENGGOL) -->
                    <form x-show="modalTab === 'SINGLE'"
                          action="{{ route('inventory.adjustment.store') }}" 
                          method="POST" 
                          @submit="handleFormSubmit($event)" 
                          data-loading-title="Memproses Penyesuaian Stok"
                          data-loading-sub="Menyesuaikan saldo fisik gudang & mencatat kartu mutasi..."
                          data-doctype="ADJ">
                        @csrf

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

                                    <button type="button"
                                            @click="togglePastePanel()"
                                            :disabled="!formWarehouse"
                                            :class="!formWarehouse ? 'opacity-40 cursor-not-allowed bg-slate-200 text-slate-500' : (pastePanelOpen ? 'bg-indigo-700 text-white shadow-xs' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-2xs')"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition-all cursor-pointer"
                                            title="Paste langsung SKU & Qty dari Excel">
                                        <i data-lucide="clipboard-paste" class="w-3.5 h-3.5"></i>
                                        <span>Paste dari Excel</span>
                                    </button>

                                    <a href="{{ route('inventory.adjustment.sku-reference') }}"
                                       class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 inline-flex items-center gap-1 transition-all cursor-pointer"
                                       title="Unduh daftar SKU produk aktif per cluster (.xlsx)">
                                        <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        <span>Daftar SKU</span>
                                    </a>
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

                            <!-- 2b. Panel Paste dari Excel (Strict SKU Exact Match) -->
                            <div x-show="pastePanelOpen && formWarehouse" x-cloak x-transition
                                 class="p-4 rounded-2xl bg-indigo-50/70 border-2 border-indigo-200 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <h4 class="text-xs font-extrabold text-indigo-950 flex items-center gap-1.5">
                                            <i data-lucide="clipboard-paste" class="w-4 h-4 text-indigo-600"></i>
                                            <span>Paste dari Excel (Wajib SKU Persis)</span>
                                        </h4>
                                        <p class="text-[11px] text-indigo-800/80 mt-0.5">
                                            Blok 2 kolom <code class="font-mono font-bold bg-white/80 px-1 rounded">SKU | QTY</code> (angka minus otomatis <strong>- Kurang</strong>) atau 3 kolom <code class="font-mono font-bold bg-white/80 px-1 rounded">SKU | +/- | QTY</code> di Excel, lalu <strong>Ctrl+V</strong> di bawah.
                                        </p>
                                    </div>
                                    <button type="button" @click="pastePanelOpen = false" class="self-start sm:self-center text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>

                                <textarea x-model="pasteRawText"
                                          @input="parsePasteData()"
                                          rows="4"
                                          placeholder="Contoh (paste langsung dari Excel):&#10;VF-0K-BYU-FISIK-BY-U	50&#10;SP-TELKOMSEL-3GB	-10"
                                          class="w-full text-xs font-mono bg-white border border-indigo-300 rounded-xl p-3 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"></textarea>

                                <!-- Ringkasan & Tabel Preview Validasi Paste -->
                                <template x-if="pasteParsedRows.length > 0">
                                    <div class="space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                                    Total: <span class="font-mono" x-text="pasteParsedRows.length"></span> baris
                                                </span>
                                                <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800">
                                                    Valid: <span class="font-mono" x-text="pasteValidCount"></span>
                                                </span>
                                                <span x-show="pasteErrorCount > 0" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white">
                                                    Error / Duplikat: <span class="font-mono" x-text="pasteErrorCount"></span> (Wajib diperbaiki dulu!)
                                                </span>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="clearPasteData()" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-[11px] font-bold cursor-pointer">
                                                    Bersihkan
                                                </button>
                                                <button type="button"
                                                        @click="applyPasteToGrid()"
                                                        :disabled="pasteValidCount === 0 || pasteErrorCount > 0"
                                                        :class="(pasteValidCount === 0 || pasteErrorCount > 0) ? 'opacity-45 cursor-not-allowed bg-slate-400' : 'bg-indigo-600 hover:bg-indigo-700'"
                                                        class="px-3.5 py-1.5 rounded-xl text-white text-[11px] font-extrabold shadow-xs transition-all cursor-pointer">
                                                    Terapkan ke Form SA (<span x-text="pasteValidCount"></span> Item)
                                                </button>
                                            </div>
                                        </div>

                                        <div class="border border-indigo-200 rounded-xl overflow-hidden bg-white max-h-48 overflow-y-auto">
                                            <table class="w-full text-left text-[11px]">
                                                <thead class="sticky top-0 bg-slate-100 text-slate-600 font-bold border-b border-slate-200">
                                                    <tr>
                                                        <th class="py-1.5 px-2.5 text-center w-12">Baris</th>
                                                        <th class="py-1.5 px-2.5">SKU</th>
                                                        <th class="py-1.5 px-2.5">Nama Produk</th>
                                                        <th class="py-1.5 px-2.5 text-right">Stok</th>
                                                        <th class="py-1.5 px-2.5 text-center">Adjust</th>
                                                        <th class="py-1.5 px-2.5 text-right">Saldo Akhir</th>
                                                        <th class="py-1.5 px-2.5">Status Validasi</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    <template x-for="pr in pasteParsedRows" :key="'pr-' + pr.line">
                                                        <tr :class="pr.valid ? 'bg-emerald-50/30' : 'bg-rose-50/80'">
                                                            <td class="py-1.5 px-2.5 text-center font-mono text-slate-500" x-text="pr.line"></td>
                                                            <td class="py-1.5 px-2.5 font-mono font-bold text-slate-900" x-text="pr.sku"></td>
                                                            <td class="py-1.5 px-2.5 font-semibold text-slate-700 truncate max-w-[180px]" x-text="pr.product ? pr.product.name : '-'"></td>
                                                            <td class="py-1.5 px-2.5 text-right font-mono text-slate-600" x-text="pr.product ? pr.stock.toLocaleString('id-ID') : '-'"></td>
                                                            <td class="py-1.5 px-2.5 text-center font-mono font-extrabold"
                                                                :class="pr.type === 'PLUS' ? 'text-emerald-700' : 'text-rose-600'"
                                                                x-text="pr.qty > 0 ? ((pr.type === 'PLUS' ? '+' : '-') + pr.qty.toLocaleString('id-ID')) : '-'"></td>
                                                            <td class="py-1.5 px-2.5 text-right font-mono font-bold text-slate-800" x-text="pr.product && pr.qty > 0 ? pr.finalStock.toLocaleString('id-ID') : '-'"></td>
                                                            <td class="py-1.5 px-2.5">
                                                                <span x-show="pr.valid" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">Valid</span>
                                                                <span x-show="!pr.valid" class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px]" x-text="pr.error"></span>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </template>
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

                    <!-- TAB 2: FORM MULTI-GUDANG (PASTE EXCEL: SKU | QTY | GUDANG PER TAP) -->
                    <form x-show="modalTab === 'MULTI_WH'" x-cloak
                          action="{{ route('inventory.adjustment.store-multi-warehouse') }}"
                          method="POST"
                          @submit="handleMultiWhSubmit($event)"
                          data-loading-title="Memproses SA Multi-Gudang"
                          data-loading-sub="Menyesuaikan saldo banyak gudang sekaligus secara atomik..."
                          data-doctype="ADJ">
                        @csrf

                        <div class="p-5 space-y-4 text-xs">
                            <!-- 1. Pilih TAP, Tanggal, Alasan -->
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                <div class="md:col-span-5">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block font-bold text-slate-700">Pilih TAP <span class="text-rose-500">*</span></label>
                                        <span x-show="mwTapId" x-cloak class="text-[10px] font-bold text-indigo-700" x-text="mwTapWarehouses.length + ' gudang aktif'"></span>
                                    </div>
                                    <select name="tap_id"
                                            x-model="mwTapId"
                                            @change="onMwTapChange()"
                                            required
                                            class="w-full text-xs font-bold bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:ring-indigo-500 focus:border-indigo-500 cursor-pointer">
                                        <option value="">-- Pilih TAP Terlebih Dahulu --</option>
                                        @foreach(($taps ?? []) as $tap)
                                            <option value="{{ $tap->id }}">{{ $tap->name }}{{ !empty($tap->cluster_name) ? ' (' . $tap->cluster_name . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="md:col-span-3">
                                    <label class="block font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                                    <input type="date" name="date" x-model="mwDate" required
                                           class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>

                                <div class="md:col-span-4">
                                    <label class="block font-bold text-slate-700 mb-1">Alasan Penyesuaian <span class="text-rose-500">*</span></label>
                                    <input type="text" name="notes" x-model="mwNotes" required maxlength="255"
                                           placeholder="Contoh: SA Saldo Awal Sales TAP Tajur"
                                           class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>

                            <!-- 2. Area Paste 3 Kolom dari Excel -->
                            <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200 space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <div class="font-extrabold text-indigo-950 flex items-center gap-1.5">
                                            <i data-lucide="clipboard-paste" class="w-4 h-4 text-indigo-600"></i>
                                            <span>Paste 3 Kolom dari Excel: <span class="font-mono">SKU | QTY | GUDANG (Nama Sales)</span></span>
                                        </div>
                                        <p class="text-[11px] text-indigo-800/80 mt-0.5">
                                            SKU wajib persis. Nama gudang boleh nama pendek sales (misal <strong>ANWAR</strong> &rarr; otomatis dicocokkan ke gudang di TAP terpilih). Item sama di gudang berbeda <strong>tidak dianggap duplikat</strong>.
                                        </p>
                                    </div>
                                    <button type="button"
                                            x-show="mwRawText"
                                            @click="clearMwPaste()"
                                            class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-[11px] font-bold cursor-pointer shrink-0">
                                        Bersihkan
                                    </button>
                                </div>

                                <textarea x-model="mwRawText"
                                          @input="parseMwPaste()"
                                          :disabled="!mwTapId"
                                          rows="5"
                                          :placeholder="!mwTapId ? 'Pilih TAP terlebih dahulu di atas sebelum paste data dari Excel...' : 'Paste langsung 3 kolom dari Excel di sini (Tab / titik koma):\nVF-0K-BYU-FISIK-BY-U\t100\tANWAR\nVF-0K-BYU-FISIK-BY-U\t50\tFIRMAN\nSP-TELKOMSEL-3GB\t-10\tANWAR'"
                                          class="w-full font-mono text-xs bg-white border border-indigo-300 rounded-xl p-3 text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 disabled:bg-slate-100 disabled:cursor-not-allowed"></textarea>

                                <!-- Ringkasan & Preview Validasi -->
                                <template x-if="mwParsedRows.length > 0">
                                    <div class="space-y-2.5 pt-1">
                                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                            <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-800">
                                                Total: <span class="font-mono" x-text="mwParsedRows.length"></span> baris
                                            </span>
                                            <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800">
                                                Valid: <span class="font-mono" x-text="mwValidCount"></span>
                                            </span>
                                            <span x-show="mwAmbiguousCount > 0" class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 border border-amber-300">
                                                Ambigu (Pilih Gudang): <span class="font-mono" x-text="mwAmbiguousCount"></span>
                                            </span>
                                            <span x-show="mwErrorCount > 0" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white">
                                                Error / Duplikat: <span class="font-mono" x-text="mwErrorCount"></span>
                                            </span>
                                            <span x-show="mwAffectedWhCount > 0" class="px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-800">
                                                Gudang: <span class="font-mono" x-text="mwAffectedWhCount"></span>
                                            </span>
                                        </div>

                                        <div class="max-h-64 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-2xs">
                                            <table class="w-full text-left text-[11px] border-collapse">
                                                <thead class="bg-slate-100 text-slate-600 font-bold uppercase sticky top-0 z-10 border-b border-slate-200">
                                                    <tr>
                                                        <th class="py-2 px-2.5 w-10 text-center">#</th>
                                                        <th class="py-2 px-2.5">SKU &amp; Produk</th>
                                                        <th class="py-2 px-2.5 text-right w-28">Qty</th>
                                                        <th class="py-2 px-2.5">Excel Gudang</th>
                                                        <th class="py-2 px-2.5">Gudang Tujuan (Smart-Match)</th>
                                                        <th class="py-2 px-2.5">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    <template x-for="row in mwParsedRows" :key="'mw-row-' + row.line">
                                                        <tr :class="row.status === 'VALID' ? 'bg-emerald-50/30' : (row.status === 'AMBIGUOUS' ? 'bg-amber-50/60' : 'bg-rose-50/60')">
                                                            <td class="py-2 px-2.5 text-center font-mono text-slate-400" x-text="row.line"></td>
                                                            <td class="py-2 px-2.5">
                                                                <span class="font-mono font-bold text-slate-900 block" x-text="row.sku"></span>
                                                                <span class="text-[10px] text-slate-500 block truncate max-w-[200px]" x-text="row.productName || '-'"></span>
                                                            </td>
                                                            <td class="py-2 px-2.5 text-right font-mono font-extrabold whitespace-nowrap"
                                                                :class="row.type === 'PLUS' ? 'text-emerald-700' : 'text-rose-700'"
                                                                x-text="row.qty > 0 ? ((row.type === 'PLUS' ? '+' : '-') + row.qty.toLocaleString('id-ID')) : '-'"></td>
                                                            <td class="py-2 px-2.5 font-mono text-slate-700" x-text="row.rawWh || '-'"></td>
                                                            <td class="py-2 px-2.5">
                                                                <template x-if="row.status === 'AMBIGUOUS'">
                                                                    <select @change="resolveMwAmbiguous(row.rawWhKey, $event.target.value)"
                                                                            class="w-full text-[11px] font-bold bg-white border-2 border-amber-400 rounded-lg px-2 py-1 text-slate-900 focus:outline-none cursor-pointer">
                                                                        <option value="">-- Pilih Gudang (otomatis samakan semua) --</option>
                                                                        <template x-for="cand in row.candidates" :key="'cand-' + row.line + '-' + cand.id">
                                                                            <option :value="cand.id" x-text="cand.name + ' [' + cand.type + ']'"></option>
                                                                        </template>
                                                                    </select>
                                                                </template>
                                                                <template x-if="row.status !== 'AMBIGUOUS' && row.warehouseName">
                                                                    <div>
                                                                        <span class="font-bold text-slate-900 block" x-text="row.warehouseName"></span>
                                                                        <span class="text-[10px] font-mono text-slate-500"
                                                                              x-text="'Stok: ' + row.currStock.toLocaleString('id-ID') + ' → ' + row.afterStock.toLocaleString('id-ID')"></span>
                                                                    </div>
                                                                </template>
                                                                <template x-if="row.status !== 'AMBIGUOUS' && !row.warehouseName">
                                                                    <span class="text-rose-600 font-semibold italic">Tidak ditemukan di TAP ini</span>
                                                                </template>
                                                            </td>
                                                            <td class="py-2 px-2.5">
                                                                <template x-if="row.status === 'VALID'">
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">OK</span>
                                                                </template>
                                                                <template x-if="row.status === 'AMBIGUOUS'">
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200 text-amber-900">Pilih Gudang</span>
                                                                </template>
                                                                <template x-if="row.status === 'ERROR'">
                                                                    <span class="text-rose-700 font-bold text-[10.5px]" x-text="row.error"></span>
                                                                </template>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Hidden Inputs Payload Baris Valid -->
                            <template x-for="(vRow, vIdx) in mwValidRows" :key="'mw-hid-' + vIdx">
                                <div>
                                    <input type="hidden" :name="'entries[' + vIdx + '][warehouse_id]'" :value="vRow.warehouseId">
                                    <input type="hidden" :name="'entries[' + vIdx + '][product_id]'" :value="vRow.productId">
                                    <input type="hidden" :name="'entries[' + vIdx + '][type]'" :value="vRow.type">
                                    <input type="hidden" :name="'entries[' + vIdx + '][quantity]'" :value="vRow.qty">
                                </div>
                            </template>
                        </div>

                        <!-- Footer Modal Multi-Gudang -->
                        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/80 rounded-b-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-xs text-slate-600 font-semibold">
                                <span x-show="!mwCanSubmit && mwParsedRows.length > 0" class="text-amber-700">
                                    Pastikan semua baris berstatus <strong>OK</strong> (tidak ada error / ambigu) serta Alasan terisi.
                                </span>
                                <span x-show="mwCanSubmit" class="text-emerald-700 font-bold">
                                    Siap menyimpan <span class="font-mono" x-text="mwValidCount"></span> item ke <span class="font-mono" x-text="mwAffectedWhCount"></span> gudang sekaligus.
                                </span>
                            </div>
                            <div class="flex items-center justify-end gap-2.5">
                                <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                        :disabled="!mwCanSubmit"
                                        :class="!mwCanSubmit ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-indigo-600 hover:bg-indigo-700'"
                                        class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                                    <i x-show="!isSubmitting" data-lucide="check" class="w-4 h-4"></i>
                                    <span x-show="isSubmitting" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                    <span x-text="isSubmitting ? 'Menyimpan...' : ('Simpan SA Multi-Gudang (' + mwValidCount + ' Item • ' + mwAffectedWhCount + ' Gudang)')"></span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL DETAIL DOKUMEN SA -->
        <template x-if="detailDoc">
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="detailDoc = null">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full shadow-2xl overflow-hidden max-h-[90vh] flex flex-col" @click.stop>
                    <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-extrabold text-slate-900 text-sm" x-text="'Detail Dokumen SA — ' + detailDoc.doc_number"></h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border"
                                      :class="detailDoc.status === 'VOID' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200'"
                                      x-text="detailDoc.status"></span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5" x-text="detailDoc.warehouse_name + ' • ' + detailDoc.adjustment_date + ' • Dibuat oleh: ' + (detailDoc.created_by || '-')"></p>
                        </div>
                        <button type="button" @click="detailDoc = null" class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>
                    <div class="p-5 overflow-y-auto space-y-4 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-bold text-slate-400 uppercase mb-0.5">Deskripsi / Catatan Berita Acara</div>
                            <div class="font-semibold text-slate-800 whitespace-pre-line" x-text="detailDoc.description || '-'"></div>
                        </div>
                        <template x-if="detailDoc.status === 'VOID'">
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800">
                                <strong>DOKUMEN DI-VOID</strong> oleh <strong x-text="detailDoc.voided_by || '-'"></strong>.
                                Alasan: <span x-text="detailDoc.void_reason || '-'"></span>
                            </div>
                        </template>
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-600 font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3 w-10 text-center">No</th>
                                        <th class="py-2 px-3">SKU &amp; Produk</th>
                                        <th class="py-2 px-3 text-center">Tipe</th>
                                        <th class="py-2 px-3 text-right">Stok Awal</th>
                                        <th class="py-2 px-3 text-right">Qty Adj</th>
                                        <th class="py-2 px-3 text-right">Saldo Akhir</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(it, idx) in (saItemsByDoc[detailDoc.id] || [])" :key="'sait-' + it.id">
                                        <tr>
                                            <td class="py-2 px-3 text-center font-mono text-slate-400" x-text="idx + 1"></td>
                                            <td class="py-2 px-3">
                                                <div class="font-bold text-slate-900" x-text="it.product_name"></div>
                                                <div class="text-[10px] font-mono text-slate-500" x-text="it.sku"></div>
                                            </td>
                                            <td class="py-2 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold"
                                                      :class="it.mutation_type === 'IN' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                                      x-text="it.mutation_type === 'IN' ? 'MASUK (+)' : 'KELUAR (-)'"></span>
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-600" x-text="Number(it.balance_before || 0).toLocaleString('id-ID')"></td>
                                            <td class="py-2 px-3 text-right font-mono font-extrabold"
                                                :class="it.mutation_type === 'IN' ? 'text-emerald-700' : 'text-rose-700'"
                                                x-text="(it.mutation_type === 'IN' ? '+' : '-') + Number(it.quantity || 0).toLocaleString('id-ID')"></td>
                                            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900" x-text="Number(it.balance_after || 0).toLocaleString('id-ID')"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <a :href="'{{ url('/inventory/adjustment/print') }}/' + detailDoc.id" target="_blank"
                               class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs">
                                Cetak Berita Acara (PDF)
                            </a>
                            <button type="button" @click="detailDoc = null" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- MODAL VOID DOKUMEN SA -->
        <template x-if="voidDocTarget">
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="voidDocTarget = null">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full shadow-2xl overflow-hidden" @click.stop>
                    <div class="px-5 py-4 border-b border-slate-100 bg-rose-50 flex items-center justify-between">
                        <div>
                            <h3 class="font-extrabold text-rose-800 text-sm">Konfirmasi VOID Stock Adjustment</h3>
                            <p class="text-[11px] text-rose-700 font-mono font-bold mt-0.5" x-text="voidDocTarget.doc_number + ' • ' + voidDocTarget.warehouse_name"></p>
                        </div>
                        <button type="button" @click="voidDocTarget = null" class="text-rose-400 hover:text-rose-700 text-xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>
                    <form :action="'{{ url('/inventory/adjustment/void') }}/' + voidDocTarget.id" method="POST" class="p-5 space-y-4 text-xs">
                        @csrf
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] leading-relaxed">
                            Pembatalan (VOID) akan mengembalikan saldo seluruh item pada dokumen ini ke posisi semula dan mencatat mutasi pembalik <strong>VOID_ADJ</strong>. Jika stok hasil penambahan sudah terlanjur terjual/berkurang, sistem akan menolak VOID secara otomatis agar stok tidak minus.
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan VOID <span class="text-rose-500">*</span></label>
                            <textarea name="void_reason" rows="3" required placeholder="Contoh: Salah input qty / salah pilih gudang"
                                      class="w-full text-xs bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:border-rose-500"></textarea>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" @click="voidDocTarget = null" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs cursor-pointer">Ya, Void Dokumen SA</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

    </div>

    <!-- Alpine App Logic -->
    <script>
        function stockAdjustmentApp() {
            return {
                historyTab: 'DOCS', // 'DOCS' | 'LOG'
                saDocuments: @json($saDocuments ?? []),
                saItemsByDoc: @json($saItemsByDoc ?? []),
                docStatusFilter: 'ALL',
                docSearch: '',
                detailDoc: null,
                voidDocTarget: null,

                get filteredSaDocs() {
                    const q = String(this.docSearch || '').trim().toLowerCase();
                    return (this.saDocuments || []).filter(d => {
                        if (this.docStatusFilter !== 'ALL' && d.status !== this.docStatusFilter) return false;
                        if (!q) return true;
                        return String(d.doc_number || '').toLowerCase().includes(q)
                            || String(d.warehouse_name || '').toLowerCase().includes(q)
                            || String(d.tap_name || '').toLowerCase().includes(q)
                            || String(d.description || '').toLowerCase().includes(q)
                            || String(d.created_by || '').toLowerCase().includes(q);
                    });
                },

                openSaDocDetail(doc) {
                    this.detailDoc = doc;
                },

                openSaVoidModal(doc) {
                    this.voidDocTarget = doc;
                },

                isModalOpen: false,
                modalTab: 'SINGLE', // 'SINGLE' | 'MULTI_WH'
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
                allTaps: @json($taps ?? []),

                // Tab 2: SA Multi-Gudang (Paste Excel: SKU | QTY | GUDANG per TAP)
                mwTapId: '',
                mwDate: '{{ date("Y-m-d") }}',
                mwNotes: '',
                mwRawText: '',
                mwManualWhMap: {}, // { [normalizedRawWh]: warehouseId } untuk resolve ambigu 1x -> semua baris
                mwParsedRows: [],

                get mwTapWarehouses() {
                    if (!this.mwTapId) return [];
                    return this.allWarehouses.filter(w => String(w.tap_id) === String(this.mwTapId));
                },

                get mwValidRows() {
                    return this.mwParsedRows.filter(r => r.status === 'VALID');
                },

                get mwValidCount() {
                    return this.mwValidRows.length;
                },

                get mwAmbiguousCount() {
                    return this.mwParsedRows.filter(r => r.status === 'AMBIGUOUS').length;
                },

                get mwErrorCount() {
                    return this.mwParsedRows.filter(r => r.status === 'ERROR').length;
                },

                get mwAffectedWhCount() {
                    return new Set(this.mwValidRows.map(r => r.warehouseId)).size;
                },

                get mwCanSubmit() {
                    return !this.isSubmitting
                        && Boolean(this.mwTapId)
                        && Boolean(this.mwDate)
                        && String(this.mwNotes || '').trim().length > 0
                        && this.mwValidCount > 0
                        && this.mwAmbiguousCount === 0
                        && this.mwErrorCount === 0;
                },

                onMwTapChange() {
                    this.mwManualWhMap = {};
                    if (this.mwRawText) {
                        this.parseMwPaste();
                    } else {
                        this.mwParsedRows = [];
                    }
                },

                clearMwPaste() {
                    this.mwRawText = '';
                    this.mwManualWhMap = {};
                    this.mwParsedRows = [];
                },

                resolveMwAmbiguous(rawWhKey, chosenWhId) {
                    if (!rawWhKey || !chosenWhId) return;
                    this.mwManualWhMap[rawWhKey] = Number(chosenWhId);
                    this.parseMwPaste();
                },

                getStockFor(whId, prodId) {
                    const found = this.balances.find(b => String(b.warehouse_id) === String(whId) && String(b.product_id) === String(prodId));
                    return found ? Number(found.quantity || 0) : 0;
                },

                matchWarehouseInTap(rawWh) {
                    const clean = String(rawWh || '').trim();
                    const key = clean.toUpperCase();
                    if (!clean) return { status: 'NOT_FOUND', warehouse: null, candidates: [] };

                    const list = this.mwTapWarehouses;
                    // 1. Jika user sudah pernah memilih resolusi manual untuk teks ini
                    if (this.mwManualWhMap[key]) {
                        const manual = list.find(w => Number(w.id) === Number(this.mwManualWhMap[key]));
                        if (manual) return { status: 'EXACT', warehouse: manual, candidates: [manual] };
                    }

                    // 2. Exact match kode atau nama gudang
                    const exact = list.find(w =>
                        String(w.name || '').trim().toUpperCase() === key ||
                        String(w.code || '').trim().toUpperCase() === key
                    );
                    if (exact) return { status: 'EXACT', warehouse: exact, candidates: [exact] };

                    // 3. Smart-match: cocokkan nama pendek sales / sebagian nama gudang (case-insensitive)
                    const partial = list.filter(w =>
                        String(w.name || '').toUpperCase().includes(key) ||
                        String(w.code || '').toUpperCase().includes(key)
                    );
                    if (partial.length === 1) {
                        return { status: 'EXACT', warehouse: partial[0], candidates: partial };
                    }
                    if (partial.length > 1) {
                        return { status: 'AMBIGUOUS', warehouse: null, candidates: partial };
                    }

                    return { status: 'NOT_FOUND', warehouse: null, candidates: [] };
                },

                parseMwPaste() {
                    const raw = String(this.mwRawText || '');
                    const lines = raw.split(/\r?\n/);
                    const skuMap = this.productBySkuMap;
                    const seenPairs = new Set();
                    const rows = [];

                    lines.forEach((lineStr, idx) => {
                        const trimmed = lineStr.trim();
                        if (!trimmed) return;

                        // Pisahkan berdasarkan Tab (Excel copy), atau titik koma / pipa
                        const cols = trimmed.includes('\t')
                            ? trimmed.split('\t').map(c => c.trim())
                            : trimmed.split(/[;|]/).map(c => c.trim());

                        // Lewati baris header jika user ikut copy header (SKU | QTY | GUDANG)
                        if (idx === 0 && cols.length >= 2 && /^(sku|kode)$/i.test(cols[0]) && /^(qty|jumlah|kuantitas)$/i.test(cols[1])) {
                            return;
                        }

                        const lineNo = idx + 1;
                        const skuRaw = (cols[0] || '').trim();
                        const qtyRaw = (cols[1] || '').trim();
                        const whRaw = (cols[2] || '').trim();
                        const whKey = whRaw.toUpperCase();

                        // Parse angka qty (dukung -10, +50, 1.000, 1,000)
                        const normalizedQty = qtyRaw.replace(/\s+/g, '').replace(/\./g, '').replace(/,/g, '');
                        const parsedNum = Number(normalizedQty);
                        const qtyValid = normalizedQty !== '' && Number.isFinite(parsedNum) && Number.isInteger(parsedNum) && parsedNum !== 0;
                        const adjType = parsedNum < 0 ? 'MINUS' : 'PLUS';
                        const absQty = qtyValid ? Math.abs(parsedNum) : 0;

                        const prod = skuRaw ? skuMap[skuRaw.toUpperCase()] : null;
                        const whMatch = this.matchWarehouseInTap(whRaw);

                        let status = 'VALID';
                        let error = '';
                        let currStock = 0;
                        let afterStock = 0;

                        if (cols.length < 3 || !skuRaw || !qtyRaw || !whRaw) {
                            status = 'ERROR';
                            error = 'Wajib 3 kolom: SKU | QTY | GUDANG';
                        } else if (!prod) {
                            status = 'ERROR';
                            error = 'SKU tidak ditemukan (wajib persis)';
                        } else if (!qtyValid) {
                            status = 'ERROR';
                            error = 'Qty harus bilangan bulat ≠ 0';
                        } else if (whMatch.status === 'NOT_FOUND') {
                            status = 'ERROR';
                            error = 'Gudang tidak ditemukan di TAP ini';
                        } else if (whMatch.status === 'AMBIGUOUS') {
                            status = 'AMBIGUOUS';
                        } else {
                            const pairKey = `${whMatch.warehouse.id}:${prod.id}`;
                            currStock = this.getStockFor(whMatch.warehouse.id, prod.id);
                            afterStock = adjType === 'PLUS' ? (currStock + absQty) : (currStock - absQty);

                            if (seenPairs.has(pairKey)) {
                                status = 'ERROR';
                                error = 'Duplikat SKU di gudang yang sama';
                            } else if (adjType === 'MINUS' && currStock < absQty) {
                                status = 'ERROR';
                                error = `Stok kurang (Tersedia: ${currStock.toLocaleString('id-ID')})`;
                            } else {
                                seenPairs.add(pairKey);
                            }
                        }

                        rows.push({
                            line: lineNo,
                            sku: skuRaw,
                            productId: prod ? prod.id : null,
                            productName: prod ? prod.name : '',
                            type: adjType,
                            qty: absQty,
                            rawWh: whRaw,
                            rawWhKey: whKey,
                            warehouseId: whMatch.warehouse ? whMatch.warehouse.id : null,
                            warehouseName: whMatch.warehouse ? whMatch.warehouse.name : '',
                            candidates: whMatch.candidates || [],
                            currStock,
                            afterStock,
                            status,
                            error,
                        });
                    });

                    this.mwParsedRows = rows;
                },

                handleMultiWhSubmit(e) {
                    if (!this.mwCanSubmit) {
                        e.preventDefault();
                        return;
                    }
                    this.isSubmitting = true;
                },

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

                // Paste dari Excel states (Strict SKU Exact Match)
                pastePanelOpen: false,
                pasteRawText: '',
                pasteParsedRows: [],

                get productBySkuMap() {
                    const map = {};
                    for (const p of this.allProducts) {
                        const key = String(p.sku || '').trim().toUpperCase();
                        if (key) map[key] = p;
                    }
                    return map;
                },

                get pasteValidCount() {
                    return this.pasteParsedRows.filter(r => r.valid).length;
                },

                get pasteErrorCount() {
                    return this.pasteParsedRows.filter(r => !r.valid).length;
                },

                togglePastePanel() {
                    if (!this.formWarehouse) return;
                    this.pastePanelOpen = !this.pastePanelOpen;
                    if (this.pastePanelOpen && this.pasteRawText) {
                        this.parsePasteData();
                    }
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                clearPasteData() {
                    this.pasteRawText = '';
                    this.pasteParsedRows = [];
                },

                parsePasteData() {
                    const raw = String(this.pasteRawText || '');
                    const lines = raw.split(/\r?\n/);
                    const rows = [];
                    const seenSkuLines = {};

                    lines.forEach((lineStr, idx) => {
                        const trimmed = lineStr.trim();
                        if (!trimmed) return;

                        // Pisahkan berdasarkan TAB (default Excel), fallback ; atau ,
                        let cols = lineStr.split('\t').map(c => c.trim());
                        if (cols.length < 2) {
                            if (trimmed.includes(';')) {
                                cols = trimmed.split(';').map(c => c.trim());
                            } else if (trimmed.includes(',')) {
                                cols = trimmed.split(',').map(c => c.trim());
                            }
                        }

                        // Auto-skip baris header jika baris pertama berisi "SKU"
                        const firstUpper = String(cols[0] || '').toUpperCase();
                        if (rows.length === 0 && (firstUpper === 'SKU' || firstUpper === 'KODE_SKU' || firstUpper === 'SKU (WAJIB PERSIS)')) {
                            return;
                        }

                        const lineNo = idx + 1;
                        const skuRaw = String(cols[0] || '').trim();
                        const skuKey = skuRaw.toUpperCase();
                        const product = this.productBySkuMap[skuKey] || null;

                        let type = 'PLUS';
                        let qty = 0;
                        let error = '';

                        if (!skuRaw) {
                            error = 'SKU kosong';
                        } else if (!product) {
                            error = 'SKU tidak ditemukan di master';
                        }

                        if (cols.length >= 3) {
                            // Format 3 kolom: SKU | TIPE (+/-) | QTY
                            const dirRaw = String(cols[1] || '').trim().toUpperCase();
                            const qtyRaw = String(cols[2] || '').replace(/[.,\s]/g, '');
                            if (['+', 'PLUS', 'IN', 'TAMBAH'].includes(dirRaw)) {
                                type = 'PLUS';
                            } else if (['-', 'MINUS', 'OUT', 'KURANG'].includes(dirRaw)) {
                                type = 'MINUS';
                            } else if (!error) {
                                error = 'Tipe tidak valid (gunakan + atau -)';
                            }
                            const n = parseInt(qtyRaw, 10);
                            if (isNaN(n) || n <= 0) {
                                if (!error) error = 'Qty harus angka > 0';
                            } else {
                                qty = Math.abs(n);
                            }
                        } else if (cols.length === 2) {
                            // Format 2 kolom: SKU | QTY (negatif = MINUS, positif = PLUS)
                            const qtyStr = String(cols[1] || '').replace(/[.,\s]/g, '');
                            const n = parseInt(qtyStr, 10);
                            if (isNaN(n) || n === 0) {
                                if (!error) error = 'Qty harus angka bulat != 0';
                            } else if (n < 0) {
                                type = 'MINUS';
                                qty = Math.abs(n);
                            } else {
                                type = 'PLUS';
                                qty = n;
                            }
                        } else {
                            if (!error) error = 'Format kolom kurang (butuh SKU & QTY)';
                        }

                        const stock = product ? this.getProductStockInWh(product.id) : 0;
                        const finalStock = type === 'PLUS' ? (stock + qty) : (stock - qty);

                        if (!error && type === 'MINUS' && qty > stock) {
                            error = `Stok kurang (Stok: ${stock}, Kurang: ${qty})`;
                        }

                        const rowObj = {
                            line: lineNo,
                            sku: skuRaw || '-',
                            skuKey,
                            product,
                            stock,
                            type,
                            qty,
                            finalStock,
                            valid: !error,
                            error,
                        };

                        if (skuKey) {
                            if (!seenSkuLines[skuKey]) seenSkuLines[skuKey] = [];
                            seenSkuLines[skuKey].push(rowObj);
                        }
                        rows.push(rowObj);
                    });

                    // Tandai semua baris dengan SKU duplikat (tidak digabung diam-diam demi keamanan)
                    for (const [skuKey, grp] of Object.entries(seenSkuLines)) {
                        if (grp.length > 1) {
                            const lineNums = grp.map(r => r.line).join(', ');
                            for (const r of grp) {
                                r.valid = false;
                                r.error = `Duplikat SKU (baris ${lineNums})`;
                            }
                        }
                    }

                    this.pasteParsedRows = rows;
                },

                applyPasteToGrid() {
                    if (this.pasteValidCount === 0 || this.pasteErrorCount > 0) return;
                    const updated = { ...this.entries };
                    for (const r of this.pasteParsedRows) {
                        if (r.valid && r.product && r.qty > 0) {
                            updated[String(r.product.id)] = {
                                type: r.type,
                                qty: r.qty,
                            };
                        }
                    }
                    this.entries = updated;
                    this.pastePanelOpen = false;
                    this.clearPasteData();
                    this.gridFilter = 'FILLED';
                },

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
                    if (this.pastePanelOpen && this.pasteRawText) {
                        this.parsePasteData();
                    }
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
                    this.pastePanelOpen = false;
                    this.clearPasteData();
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

