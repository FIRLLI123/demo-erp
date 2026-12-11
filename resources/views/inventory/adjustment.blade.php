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
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Filter Bar -->
            <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Filter Tipe Penyesuaian -->
                    <div class="inline-flex rounded-xl p-0.5 bg-slate-200/70 text-xs font-bold">
                        <button type="button" @click="typeFilter = 'ALL'" 
                                :class="typeFilter === 'ALL' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all">Semua Tipe</button>
                        <button type="button" @click="typeFilter = 'IN'" 
                                :class="typeFilter === 'IN' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1">
                            <span>(+) Tambah</span>
                        </button>
                        <button type="button" @click="typeFilter = 'OUT'" 
                                :class="typeFilter === 'OUT' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1">
                            <span>(-) Kurang</span>
                        </button>
                    </div>

                    <!-- Filter Gudang -->
                    <select x-model="whFilter" class="text-xs font-semibold bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-700 focus:ring-slate-900 focus:border-slate-900">
                        <option value="ALL">Semua Gudang</option>
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->type }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Search -->
                <div class="relative w-full md:w-64">
                    <input type="text" x-model="searchQuery" placeholder="Cari no. dok, produk, catatan..." class="w-full pl-9 pr-3 py-1.5 text-xs bg-white border border-slate-300 rounded-xl focus:ring-slate-900 focus:border-slate-900">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2"></i>
                </div>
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
                        <template x-for="item in filteredAdjustments" :key="item.id">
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

                <!-- Modal Panel -->
                <div x-show="isModalOpen" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-3xl text-left overflow-visible shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-100">
                    
                    <form action="{{ route('inventory.adjustment.store') }}" 
                          method="POST" 
                          @submit="isSubmitting = true" 
                          data-loading-title="Memproses Penyesuaian Stok"
                          data-loading-sub="Menyesuaikan saldo fisik gudang & mencatat kartu mutasi..."
                          data-doctype="ADJ">
                        @csrf
                        <!-- Header Modal -->
                        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center">
                                    <i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-extrabold text-slate-900">Form Stock Adjustment</h3>
                                    <p class="text-[11px] text-slate-500">Penyesuaian saldo fisik gudang</p>
                                </div>
                            </div>
                            <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                                <i data-lucide="x" class="w-5 h-5"></i>
                            </button>
                        </div>

                        <!-- Form Body -->
                        <div class="p-6 space-y-4 text-xs">
                            <!-- 1. Pilihan Gudang -->
                            <!-- 1. Pilihan Gudang (Searchable) -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Gudang <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="warehouse_id" :value="formWarehouse" required>
                                <div class="relative" @click.outside="whDropdownOpen = false">
                                    <div class="relative flex items-center">
                                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                        <input type="text"
                                               x-model="whSearchText"
                                               @focus="whDropdownOpen = true"
                                               @click="whDropdownOpen = true"
                                               @input="whDropdownOpen = true; if (!whSearchText) { formWarehouse = ''; currentStock = 0; }"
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
                                         class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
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

                            <!-- 2. Pilihan Produk (Searchable seperti PO & SM) -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Produk <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="product_id" :value="formProduct" required>
                                <div class="relative" @click.outside="productDropdownOpen = false">
                                    <div class="relative flex items-center">
                                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                        <input type="text"
                                               x-model="productSearchText"
                                               @focus="productDropdownOpen = true"
                                               @input="productDropdownOpen = true; if (formProduct) { formProduct = ''; currentStock = 0; }"
                                               placeholder="Ketik cari SKU atau nama produk..."
                                               autocomplete="off"
                                               class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl pl-8 pr-8 py-2 text-slate-800 focus:ring-slate-900 focus:border-slate-900">
                                        <button type="button"
                                                x-show="formProduct || productSearchText"
                                                x-cloak
                                                @click="clearProduct()"
                                                class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                                title="Ganti produk">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>

                                    <div x-show="productDropdownOpen"
                                         x-cloak
                                         class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                        <template x-for="prod in filteredProductOptions" :key="prod.id">
                                            <button type="button"
                                                    @click="selectProduct(prod)"
                                                    :class="String(formProduct) === String(prod.id) ? 'bg-purple-50' : 'hover:bg-slate-50'"
                                                    class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-slate-900 truncate" x-text="prod.name"></div>
                                                    <div class="text-[10px] font-mono text-slate-500" x-text="prod.sku"></div>
                                                </div>
                                                <template x-if="formWarehouse">
                                                    <span class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold"
                                                          :class="getProductStockInWh(prod.id) > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400'"
                                                          x-text="'Stok: ' + getProductStockInWh(prod.id).toLocaleString('id-ID')"></span>
                                                </template>
                                            </button>
                                        </template>
                                        <template x-if="filteredProductOptions.length === 0">
                                            <div class="px-3 py-4 text-center text-xs text-slate-400 italic">
                                                Produk tidak ditemukan.
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <!-- Info Saldo Stok Ringkas -->
                            <div x-show="formWarehouse && formProduct" class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs">
                                <div>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Stok Saat Ini</span>
                                    <span class="text-sm font-extrabold font-mono text-slate-900" x-text="currentStock.toLocaleString('id-ID') + ' pcs'"></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Estimasi Stok Akhir</span>
                                    <span class="text-sm font-extrabold font-mono" :class="estimatedFinalStock < 0 ? 'text-rose-600' : 'text-purple-700'" x-text="estimatedFinalStock.toLocaleString('id-ID') + ' pcs'"></span>
                                </div>
                            </div>

                            <!-- Peringatan jika stok minus melebihi saldo -->
                            <div x-show="formType === 'MINUS' && formQty > currentStock" class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2 text-xs">
                                <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 text-rose-600"></i>
                                <span class="text-[11px] font-semibold">Pengurangan melebihi stok yang ada (stok saat ini: <strong x-text="currentStock"></strong> pcs).</span>
                            </div>

                            <!-- 3. Jenis Penyesuaian (+ / -) -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1.5">Tipe Penyesuaian <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-2 gap-3">
                                    <!-- Option Plus -->
                                    <label class="cursor-pointer border-2 rounded-xl py-2.5 px-3 flex items-center justify-center gap-2 transition-all font-bold text-xs"
                                           :class="formType === 'PLUS' ? 'border-emerald-500 bg-emerald-50/70 text-emerald-800 shadow-2xs' : 'border-slate-200 hover:border-slate-300 text-slate-600'">
                                        <input type="radio" name="adjustment_type" value="PLUS" x-model="formType" class="text-emerald-600 focus:ring-emerald-500">
                                        <span class="flex items-center gap-1.5">
                                            <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-600"></i>
                                            <span>Penambahan (+)</span>
                                        </span>
                                    </label>

                                    <!-- Option Minus -->
                                    <label class="cursor-pointer border-2 rounded-xl py-2.5 px-3 flex items-center justify-center gap-2 transition-all font-bold text-xs"
                                           :class="formType === 'MINUS' ? 'border-rose-500 bg-rose-50/70 text-rose-800 shadow-2xs' : 'border-slate-200 hover:border-slate-300 text-slate-600'">
                                        <input type="radio" name="adjustment_type" value="MINUS" x-model="formType" class="text-rose-600 focus:ring-rose-500">
                                        <span class="flex items-center gap-1.5">
                                            <i data-lucide="minus-circle" class="w-4 h-4 text-rose-600"></i>
                                            <span>Pengurangan (-)</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <!-- 4. Jumlah Qty -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jumlah (Qty) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="number" name="quantity" min="1" x-model.number="formQty" required placeholder="Contoh: 10" class="w-full text-xs font-mono font-bold bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:ring-slate-900 focus:border-slate-900">
                                    <span class="absolute right-3 top-2 text-[11px] font-bold text-slate-400">PCS</span>
                                </div>
                            </div>

                            <!-- 5. Alasan / Catatan Penyesuaian -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Alasan Penyesuaian <span class="text-rose-500">*</span></label>
                                <textarea name="notes" rows="2" required placeholder="Contoh: Hasil stock opname / kemasan rusak" class="w-full text-xs bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:ring-slate-900 focus:border-slate-900"></textarea>
                            </div>
                        </div>

                        <!-- Footer Modal -->
                        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-end gap-2.5">
                            <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" 
                                    :disabled="isSubmitting || !formWarehouse || !formProduct || (formType === 'MINUS' && formQty > currentStock)"
                                    :class="(isSubmitting || !formWarehouse || !formProduct || (formType === 'MINUS' && formQty > currentStock)) ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-slate-900 hover:bg-slate-800'"
                                    class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                                <i x-show="!isSubmitting" data-lucide="check" class="w-4 h-4 text-emerald-400"></i>
                                <span x-show="isSubmitting" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Penyesuaian'"></span>
                            </button>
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
                searchQuery: '',
                adjustments: @json($adjustments),
                balances: @json($balances),
                allProducts: @json($products),
                allWarehouses: @json($warehouses),

                // Form states
                formWarehouse: '',
                whSearchText: '',
                whDropdownOpen: false,
                formProduct: '',
                productSearchText: '',
                productDropdownOpen: false,
                formType: 'PLUS',
                formQty: 1,
                currentStock: 0,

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
                    this.updateCurrentStock();
                },

                clearWarehouse() {
                    this.formWarehouse = '';
                    this.whSearchText = '';
                    this.currentStock = 0;
                    this.whDropdownOpen = true;
                },

                get filteredProductOptions() {
                    const q = (this.productSearchText || '').trim().toLowerCase();
                    if (!q) return this.allProducts.slice(0, 60);
                    return this.allProducts.filter(p =>
                        (p.name && p.name.toLowerCase().includes(q)) ||
                        (p.sku && p.sku.toLowerCase().includes(q))
                    ).slice(0, 60);
                },

                getProductStockInWh(productId) {
                    if (!this.formWarehouse) return 0;
                    const match = this.balances.find(b =>
                        String(b.warehouse_id) === String(this.formWarehouse) &&
                        String(b.product_id) === String(productId)
                    );
                    return match ? Number(match.quantity) : 0;
                },

                selectProduct(prod) {
                    this.formProduct = String(prod.id);
                    this.productSearchText = prod.name + ' [' + prod.sku + ']';
                    this.productDropdownOpen = false;
                    this.updateCurrentStock();
                },

                clearProduct() {
                    this.formProduct = '';
                    this.productSearchText = '';
                    this.currentStock = 0;
                    this.productDropdownOpen = true;
                },

                init() {
                    // refresh lucide icons
                    this.$nextTick(() => {
                        if (window.lucide) {
                            window.lucide.createIcons();
                        }
                    });
                },

                openModal() {
                    this.isSubmitting = false;
                    this.isModalOpen = true;
                    this.updateCurrentStock();
                    this.$nextTick(() => {
                        if (window.lucide) {
                            window.lucide.createIcons();
                        }
                    });
                },

                closeModal() {
                    this.isModalOpen = false;
                },

                updateCurrentStock() {
                    if (!this.formWarehouse || !this.formProduct) {
                        this.currentStock = 0;
                        return;
                    }

                    const match = this.balances.find(b => 
                        String(b.warehouse_id) === String(this.formWarehouse) && 
                        String(b.product_id) === String(this.formProduct)
                    );

                    this.currentStock = match ? Number(match.quantity) : 0;
                },

                get estimatedFinalStock() {
                    const qty = Number(this.formQty) || 0;
                    if (this.formType === 'PLUS') {
                        return this.currentStock + qty;
                    } else {
                        return this.currentStock - qty;
                    }
                },

                get filteredAdjustments() {
                    return this.adjustments.filter(item => {
                        // Filter Type
                        if (this.typeFilter !== 'ALL' && item.mutation_type !== this.typeFilter) {
                            return false;
                        }

                        // Filter Warehouse
                        if (this.whFilter !== 'ALL' && String(item.warehouse_id) !== String(this.whFilter)) {
                            return false;
                        }

                        // Search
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
                }
            }
        }
    </script>
</x-app-layout>

