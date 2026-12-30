<x-app-layout>
    <x-slot name="title">Sales Order</x-slot>
    <x-slot name="headerTitle">Sales Order & Pengiriman</x-slot>
    <x-slot name="badge">SO &bull; GD &bull; AR</x-slot>

    <div x-data="salesApp()" x-init="initData()">
        
        <!-- Flash Alert Feedback -->
        <x-alert />

        <!-- Top Action Bar -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">
                    Pesanan Penjualan & Pengiriman
                </h2>
            </div>

            <div class="flex items-center gap-2">
                @can('reports.view')
                <a href="{{ route('reports.index', ['type' => 'SALES']) }}" 
                   class="px-3.5 py-2.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all shrink-0">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-rose-600"></i>
                    <span>Rekap Laporan</span>
                </a>
                @endcan
                @can('so.create')
                <button type="button" 
                        @click="createSoOpen = !createSoOpen" 
                        class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-2 shadow-sm transition-all active:scale-95 shrink-0 cursor-pointer">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-amber-400"></i>
                    <span x-text="createSoOpen ? 'Tutup Form' : '+ Buat SO Baru'"></span>
                </button>
                @endcan
            </div>
        </div>

        <!-- ============================================== -->
        <!-- FORM PEMBUATAN SO BARU (INLINE CARD)           -->
        <!-- ============================================== -->
        <div x-show="createSoOpen" x-cloak x-transition class="mb-6 bg-white rounded-2xl border-2 border-amber-500/40 p-5 shadow-lg">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <i data-lucide="shopping-bag" class="w-4 h-4 text-amber-600"></i>
                    <span>Form Sales Order (SO)</span>
                </h3>
                <button @click="createSoOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('sales.store') }}" 
                  enctype="multipart/form-data"
                  @submit="isSubmitting = true"
                  data-loading-title="Menerbitkan Sales Order"
                  data-loading-sub="Menyimpan pesanan dan memproses stok..."
                  data-doctype="SO">
                @csrf

                <!-- Header Info -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-3">
                    <!-- 1. Searchable Outlet / Customer -->
                    <div class="relative" @click.outside="customerDropdownOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Outlet / Customer <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="customer_id" :value="selectedCustomerId" required>
                        <div class="relative flex items-center">
                            <input type="text"
                                   x-model="customerSearchText"
                                   @focus="customerDropdownOpen = true"
                                   @click="customerDropdownOpen = true"
                                   @input="customerDropdownOpen = true; if (!customerSearchText) { selectedCustomerId = ''; creditInfo = null; }"
                                   placeholder="Ketik nama / kode customer..."
                                   autocomplete="off"
                                   class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-8 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500">
                            <button type="button"
                                    x-show="selectedCustomerId || customerSearchText"
                                    @click="clearCustomer()"
                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                    title="Hapus pilihan customer">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-show="!selectedCustomerId && !customerSearchText"
                                    @click="customerDropdownOpen = !customerDropdownOpen"
                                    class="absolute right-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div x-show="customerDropdownOpen"
                             x-cloak
                             class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl divide-y divide-slate-100">
                            <template x-for="(c, cIdx) in filteredCustomerOptions" :key="'cust-' + c.id + '-' + cIdx">
                                <button type="button"
                                        @click="selectCustomer(c)"
                                        class="w-full text-left px-3 py-2 hover:bg-amber-50 transition-colors cursor-pointer"
                                        :class="String(selectedCustomerId) === String(c.id) ? 'bg-amber-50/70' : ''">
                                    <span class="font-bold text-slate-900 block text-xs truncate" x-text="c.name"></span>
                                    <span class="font-mono text-[10px] text-slate-500" x-text="(c.code || '-') + ' • ' + (c.type || 'RETAIL')"></span>
                                </button>
                            </template>
                            <div x-show="filteredCustomerOptions.length === 0" class="px-3 py-3 text-center text-slate-400 text-xs">
                                Customer tidak ditemukan.
                            </div>
                        </div>
                    </div>

                    <!-- 2. Searchable Sales Kanvaser / PIC -->
                    <div class="relative" @click.outside="salesDropdownOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Sales Kanvaser / PIC <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="sales_id" :value="selectedSalesId" required>
                        <div class="relative flex items-center">
                            <input type="text"
                                   x-model="salesSearchText"
                                   @focus="salesDropdownOpen = true"
                                   @click="salesDropdownOpen = true"
                                   @input="salesDropdownOpen = true; if (!salesSearchText) { selectedSalesId = ''; }"
                                   placeholder="Ketik nama / kode sales..."
                                   autocomplete="off"
                                   class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-8 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500">
                            <button type="button"
                                    x-show="selectedSalesId || salesSearchText"
                                    @click="clearSales()"
                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                    title="Hapus pilihan sales">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-show="!selectedSalesId && !salesSearchText"
                                    @click="salesDropdownOpen = !salesDropdownOpen"
                                    class="absolute right-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div x-show="salesDropdownOpen"
                             x-cloak
                             class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl divide-y divide-slate-100">
                            <template x-for="(s, sIdx) in filteredSalesOptions" :key="'sls-' + s.id + '-' + sIdx">
                                <button type="button"
                                        @click="selectSales(s)"
                                        class="w-full text-left px-3 py-2 hover:bg-amber-50 transition-colors cursor-pointer"
                                        :class="String(selectedSalesId) === String(s.id) ? 'bg-amber-50/70' : ''">
                                    <span class="font-bold text-slate-900 block text-xs truncate" x-text="s.name"></span>
                                    <span class="font-mono text-[10px] text-slate-500" x-text="(s.code || '-') + (s.warehouse_name ? ' • ' + s.warehouse_name : '')"></span>
                                </button>
                            </template>
                            <div x-show="filteredSalesOptions.length === 0" class="px-3 py-3 text-center text-slate-400 text-xs">
                                Sales tidak ditemukan.
                            </div>
                        </div>
                    </div>

                    <!-- 3. Searchable Gudang Sumber Stok -->
                    <div class="relative" @click.outside="warehouseDropdownOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Gudang Sumber Stok <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="warehouse_id" :value="selectedWarehouseId" required>
                        <div class="relative flex items-center">
                            <input type="text"
                                   x-model="warehouseSearchText"
                                   @focus="warehouseDropdownOpen = true"
                                   @click="warehouseDropdownOpen = true"
                                   @input="warehouseDropdownOpen = true; if (!warehouseSearchText) { selectedWarehouseId = ''; onWarehouseChange(); }"
                                   placeholder="Ketik nama / tipe gudang..."
                                   autocomplete="off"
                                   class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-8 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 shadow-2xs">
                            <button type="button"
                                    x-show="selectedWarehouseId || warehouseSearchText"
                                    @click="clearWarehouse()"
                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                    title="Hapus pilihan gudang">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-show="!selectedWarehouseId && !warehouseSearchText"
                                    @click="warehouseDropdownOpen = !warehouseDropdownOpen"
                                    class="absolute right-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div x-show="warehouseDropdownOpen"
                             x-cloak
                             class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl divide-y divide-slate-100">
                            <template x-for="(wh, wIdx) in filteredWarehouseOptions" :key="'wh-' + wh.id + '-' + wIdx">
                                <button type="button"
                                        @click="selectWarehouse(wh)"
                                        class="w-full text-left px-3 py-2 hover:bg-amber-50 transition-colors cursor-pointer"
                                        :class="String(selectedWarehouseId) === String(wh.id) ? 'bg-amber-50/70' : ''">
                                    <span class="font-bold text-slate-900 block text-xs truncate" x-text="wh.name"></span>
                                    <span class="font-mono text-[10px] text-slate-500" x-text="'[' + (wh.type || '-') + '] ' + (wh.tap_name || '')"></span>
                                </button>
                            </template>
                            <div x-show="filteredWarehouseOptions.length === 0" class="px-3 py-3 text-center text-slate-400 text-xs">
                                Gudang tidak ditemukan.
                            </div>
                        </div>
                        <template x-if="selectedWarehouseInfo">
                            <span class="text-[10px] text-amber-700 font-bold mt-1 block truncate" x-text="selectedWarehouseInfo"></span>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pesanan</label>
                        <input type="date" name="order_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                    </div>

                    <!-- Searchable Spinner + Custom Ketik: Deskripsi SO (Wajib) -->
                    <div class="relative" @click.outside="soDescDropdownOpen = false">
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-slate-700">
                                Deskripsi SO <span class="text-rose-500">*</span>
                            </label>
                            <span x-show="selectedSoDescId" x-cloak class="text-[9.5px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">Master</span>
                            <span x-show="!selectedSoDescId && soDescSearchText.trim().length > 0" x-cloak class="text-[9.5px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">Custom</span>
                        </div>
                        <input type="hidden" name="so_description_id" :value="selectedSoDescId">
                        <div class="relative flex items-center">
                            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                            <input type="text"
                                   name="so_description_text"
                                   x-model="soDescSearchText"
                                   @focus="soDescDropdownOpen = true"
                                   @click="soDescDropdownOpen = true"
                                   @input="soDescDropdownOpen = true; selectedSoDescId = '';"
                                   placeholder="Pilih master / ketik custom..."
                                   autocomplete="off"
                                   maxlength="255"
                                   required
                                   class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-8 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                            <button type="button"
                                    x-show="selectedSoDescId || soDescSearchText"
                                    x-cloak
                                    @click="clearSoDesc()"
                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-show="!selectedSoDescId && !soDescSearchText"
                                    @click="soDescDropdownOpen = !soDescDropdownOpen"
                                    class="absolute right-2.5 text-slate-400 hover:text-slate-700 cursor-pointer">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div x-show="soDescDropdownOpen"
                             x-cloak
                             class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                            <template x-if="soDescSearchText.trim().length > 0 && !filteredSoDescriptionOptions.some(d => String(d.name || '').toLowerCase() === soDescSearchText.trim().toLowerCase())">
                                <button type="button"
                                        @click="selectedSoDescId = ''; soDescDropdownOpen = false;"
                                        class="w-full text-left px-3 py-2 bg-amber-50/70 hover:bg-amber-100/70 text-amber-900 flex items-center justify-between gap-2 text-xs transition-colors cursor-pointer">
                                    <span class="truncate">Gunakan custom: <strong x-text="soDescSearchText.trim()"></strong></span>
                                    <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded bg-amber-200/80 text-amber-900 shrink-0">CUSTOM</span>
                                </button>
                            </template>
                            <template x-for="desc in filteredSoDescriptionOptions" :key="'so-desc-' + desc.id">
                                <button type="button"
                                        @click="selectSoDesc(desc)"
                                        :class="String(selectedSoDescId) === String(desc.id) ? 'bg-amber-50 text-amber-900' : 'hover:bg-slate-50 text-slate-800'"
                                        class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 text-xs transition-colors cursor-pointer">
                                    <span class="font-bold truncate" x-text="desc.name"></span>
                                    <span class="text-[10px] font-mono text-slate-400 shrink-0" x-text="desc.code"></span>
                                </button>
                            </template>
                            <div x-show="filteredSoDescriptionOptions.length === 0 && soDescSearchText.trim().length === 0" class="px-3 py-3 text-center text-[11px] text-slate-400 italic">
                                Belum ada Master Deskripsi SO untuk cluster ini. Ketik langsung untuk deskripsi custom.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Live Customer Credit Info Strip -->
                <div x-show="creditInfo" x-cloak class="mb-4 p-3 rounded-xl border text-xs transition-all"
                     :class="creditInfo && (creditInfo.credit_limit <= 0 || grandTotal > creditInfo.remaining_limit) ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-slate-50 border-slate-200 text-slate-700'">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <i data-lucide="shield-alert" class="w-4 h-4 shrink-0" 
                               :class="creditInfo && (creditInfo.credit_limit <= 0 || grandTotal > creditInfo.remaining_limit) ? 'text-rose-600' : 'text-slate-500'"></i>
                            <div>
                                <span class="font-bold text-slate-900" x-text="creditInfo ? creditInfo.customer_name : ''"></span>
                                <span class="text-slate-500 text-[11px] ml-1">
                                    &bull; Plafon Limit: <strong class="font-mono text-slate-800">Rp <span x-text="creditInfo ? creditInfo.credit_limit.toLocaleString('id-ID') : 0"></span></strong>
                                    &bull; Piutang + SO Aktif: <strong class="font-mono text-slate-800">Rp <span x-text="creditInfo ? creditInfo.used_limit.toLocaleString('id-ID') : 0"></span></strong>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-semibold text-slate-500">Sisa Limit Tersedia:</span>
                            <span class="font-mono font-extrabold px-2.5 py-1 rounded-lg text-xs"
                                  :class="creditInfo && (creditInfo.credit_limit <= 0 || grandTotal > creditInfo.remaining_limit) ? 'bg-rose-200/80 text-rose-900 border border-rose-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-300'">
                                Rp <span x-text="creditInfo ? creditInfo.remaining_limit.toLocaleString('id-ID') : 0"></span>
                            </span>
                        </div>
                    </div>
                    <!-- Warning Message Over Limit -->
                    <template x-if="creditInfo && creditInfo.credit_limit <= 0">
                        <div class="mt-2 pt-2 border-t border-rose-200 text-[11px] font-bold text-rose-700 flex items-center gap-1.5">
                            <i data-lucide="alert-octagon" class="w-3.5 h-3.5"></i>
                            <span>Customer memiliki Limit Rp 0. Tidak diizinkan membuat Sales Order!</span>
                        </div>
                    </template>
                    <template x-if="creditInfo && creditInfo.credit_limit > 0 && grandTotal > creditInfo.remaining_limit">
                        <div class="mt-2 pt-2 border-t border-rose-200 text-[11px] font-bold text-rose-700 flex items-center gap-1.5">
                            <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                            <span>Total SO ini melebihi sisa limit kredit customer! Harap kurangi kuantitas item atau lunasi piutang terlebih dahulu.</span>
                        </div>
                    </template>
                </div>

                <!-- Multi-Item Rows Table dengan Searchable Product Selector -->
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-bold text-slate-800">Daftar Barang yang Dipesan</label>
                        <button type="button" @click="addItemRow()" class="text-xs font-bold text-amber-700 hover:text-amber-800 flex items-center gap-1 cursor-pointer">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i> Tambah Baris
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(row, index) in items" :key="index">
                            <div class="border border-slate-200 rounded-xl p-3 bg-slate-50/60">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                                    
                                    <!-- Searchable Produk -->
                                    <div class="{{ ($iccidEnabled ?? config('erp.enable_iccid', false)) ? 'md:col-span-4' : 'md:col-span-5' }} relative" @click.outside="row.dropdownOpen = false">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Produk</label>
                                        <input type="hidden" :name="`items[${index}][product_id]`" :value="row.product_id" required>
                                        
                                        <div class="relative flex items-center">
                                            <input type="text"
                                                   x-model="row.searchText"
                                                   @focus="row.dropdownOpen = true"
                                                   @input="row.dropdownOpen = true"
                                                   :disabled="!selectedWarehouseId"
                                                   :placeholder="!selectedWarehouseId ? 'Pilih Sales dulu' : 'Cari produk...'"
                                                   class="w-full text-xs font-bold text-slate-800 bg-white border border-slate-200 rounded-lg pl-3 pr-8 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500 disabled:bg-slate-100 disabled:cursor-not-allowed">
                                            <button type="button"
                                                    x-show="row.product_id"
                                                    @click="clearProductRow(index)"
                                                    class="absolute right-2 text-slate-400 hover:text-rose-600 cursor-pointer"
                                                    title="Ganti produk">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>

                                        <!-- Dropdown List Hasil Pencarian -->
                                        <div x-show="row.dropdownOpen && selectedWarehouseId"
                                             x-cloak
                                             class="absolute z-40 left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl divide-y divide-slate-100">
                                            <template x-for="prod in filterProductsForRow(row.searchText)" :key="prod.id">
                                                <button type="button"
                                                        @click="selectProductForRow(index, prod)"
                                                        class="w-full text-left px-3 py-2 hover:bg-amber-50 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <div>
                                                        <span class="font-bold text-slate-900 block text-xs" x-text="prod.name"></span>
                                                        <span class="font-mono text-[10px] text-slate-500" x-text="prod.sku + ' • Tipe: ' + prod.type"></span>
                                                    </div>
                                                    <div class="text-right shrink-0">
                                                        <span class="font-mono text-[11px] font-bold text-amber-700 block" x-text="'Rp ' + Number(prod.selling_price).toLocaleString('id-ID')"></span>
                                                        <span class="text-[10px] font-semibold" :class="getAvailableStock(prod.id) > 0 ? 'text-emerald-600' : 'text-rose-500'" x-text="'Stok: ' + getAvailableStock(prod.id) + ' pcs'"></span>
                                                    </div>
                                                </button>
                                            </template>
                                            <div x-show="filterProductsForRow(row.searchText).length === 0" class="px-3 py-3 text-center text-slate-400 text-xs">
                                                Produk tidak ditemukan di gudang ini.
                                            </div>
                                        </div>
                                    </div>

                                    @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                        <!-- Tracking Info -->
                                        <div class="md:col-span-2">
                                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tracking</label>
                                            <span class="inline-block px-2 py-1 rounded text-[11px] font-bold font-mono"
                                                  :class="row.tracking_method === 'ICCID' ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-blue-100 text-blue-700 border border-blue-200'"
                                                  x-text="row.tracking_method || '-'">
                                            </span>
                                        </div>
                                    @endif

                                    <!-- Harga Satuan (Bisa Diedit Manual, Default dari Master Produk) -->
                                    <div class="{{ ($iccidEnabled ?? config('erp.enable_iccid', false)) ? 'md:col-span-2' : 'md:col-span-2' }}">
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-[11px] font-bold text-slate-600">Harga Satuan</label>
                                            <template x-if="row.default_price && row.unit_price !== row.default_price">
                                                <button type="button" 
                                                        @click="row.unit_price = row.default_price" 
                                                        class="text-[10px] text-amber-600 hover:text-amber-800 font-semibold underline cursor-pointer"
                                                        title="Kembalikan ke harga master produk">
                                                    Reset
                                                </button>
                                            </template>
                                        </div>
                                        <div class="relative flex items-center">
                                            <span class="absolute left-2.5 text-[11px] font-bold text-slate-400 select-none">Rp</span>
                                            <input type="number" 
                                                   :name="`items[${index}][unit_price]`" 
                                                   x-model.number="row.unit_price" 
                                                   min="0" 
                                                   step="any"
                                                   :disabled="!row.product_id"
                                                   placeholder="0"
                                                   required
                                                   class="w-full text-xs font-mono font-bold text-slate-800 bg-white border border-slate-200 rounded-lg pl-8 pr-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500 disabled:bg-slate-100">
                                        </div>
                                        <template x-if="row.default_price && row.unit_price !== row.default_price">
                                            <span class="text-[9px] text-amber-600 font-medium block mt-0.5">
                                                Master: Rp <span x-text="Number(row.default_price).toLocaleString('id-ID')"></span>
                                            </span>
                                        </template>
                                    </div>

                                    <!-- Quantity Input / Display -->
                                    <div class="{{ ($iccidEnabled ?? config('erp.enable_iccid', false)) ? 'md:col-span-2' : 'md:col-span-2' }}">
                                        @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                            <template x-if="row.tracking_method === 'QUANTITY' || !row.tracking_method">
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Kuantitas</label>
                                                    <input type="number" 
                                                           :name="`items[${index}][quantity]`" 
                                                           x-model.number="row.quantity" 
                                                           min="1" 
                                                           :max="getAvailableStock(row.product_id)" 
                                                           required 
                                                           :disabled="!row.product_id"
                                                           class="w-full text-xs font-bold text-center bg-white border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500 disabled:bg-slate-100">
                                                </div>
                                            </template>

                                            <template x-if="row.tracking_method === 'ICCID'">
                                                <div>
                                                    <label class="block text-[11px] font-bold text-purple-700 mb-1">Total Unit (Otomatis)</label>
                                                    <div class="py-1.5 px-2 bg-purple-50 text-purple-700 font-mono font-bold text-xs text-center rounded-lg border border-purple-200">
                                                        <span x-text="getIccidCount(row)"></span> unit
                                                    </div>
                                                    <input type="hidden" :name="`items[${index}][quantity]`" :value="getIccidCount(row)">
                                                </div>
                                            </template>
                                        @else
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kuantitas</label>
                                                <div class="flex items-center gap-1.5">
                                                    <input type="number" 
                                                           :name="`items[${index}][quantity]`" 
                                                           x-model.number="row.quantity" 
                                                           min="1" 
                                                           :max="getAvailableStock(row.product_id)" 
                                                           required 
                                                           :disabled="!row.product_id"
                                                           class="w-full text-xs font-bold text-center bg-white border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500 disabled:bg-slate-100">
                                                    <span class="text-[11px] text-slate-400 font-medium shrink-0">pcs</span>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Subtotal -->
                                    <div class="{{ ($iccidEnabled ?? config('erp.enable_iccid', false)) ? 'md:col-span-2' : 'md:col-span-2' }}">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Subtotal</label>
                                        <div class="text-xs font-mono font-extrabold text-slate-900 py-1.5 truncate">
                                            Rp <span x-text="getRowSubtotal(row).toLocaleString('id-ID')"></span>
                                        </div>
                                    </div>

                                    <!-- Delete Button -->
                                    <div class="md:col-span-1 pt-6 text-center">
                                        <button type="button" @click="removeItemRow(index)" class="text-slate-400 hover:text-rose-600 transition-colors p-1 cursor-pointer" x-show="items.length > 1">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </div>

                                @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                    <!-- SUB-SECTION: ICCID SELECTION IF PRODUCT IS ICCID -->
                                    <template x-if="row.tracking_method === 'ICCID' && row.product_id && selectedWarehouseId">
                                        <div class="mt-3 pt-3 border-t border-slate-200/80 bg-white rounded-lg p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-[11px] font-bold text-slate-700">Metode Serial ICCID:</span>
                                                    <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-100 text-[10px] font-bold">
                                                        <button type="button" @click="row.iccid_mode = 'SELECT'" :class="row.iccid_mode === 'SELECT' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500'" class="px-2 py-0.5 rounded-md">
                                                            Pilih Stok (<span x-text="getIccidsForProduct(row.product_id).length"></span>)
                                                        </button>
                                                        <button type="button" @click="row.iccid_mode = 'PASTE'" :class="row.iccid_mode === 'PASTE' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500'" class="px-2 py-0.5 rounded-md">
                                                            Paste Serial
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            <input type="hidden" :name="`items[${index}][iccid_mode]`" :value="row.iccid_mode">

                                            <!-- Mode Select -->
                                            <div x-show="row.iccid_mode === 'SELECT'">
                                                <div class="flex items-center justify-between mb-1.5 text-[11px]">
                                                    <span class="text-slate-500">Centang nomor serial yang dipesan:</span>
                                                    <div class="flex items-center gap-2">
                                                        <button type="button" @click="selectAllIccids(index)" class="text-amber-600 font-bold hover:underline cursor-pointer">Pilih Semua</button>
                                                        <span>&bull;</span>
                                                        <button type="button" @click="row.selected_iccids = []" class="text-slate-400 font-bold hover:underline cursor-pointer">Reset</button>
                                                    </div>
                                                </div>

                                                <div class="max-h-32 overflow-y-auto border border-slate-200 rounded-lg p-2 grid grid-cols-2 sm:grid-cols-4 gap-1.5 bg-slate-50/50">
                                                    <template x-for="iccid in getIccidsForProduct(row.product_id)" :key="iccid.id">
                                                        <label class="flex items-center gap-1.5 text-[10px] font-mono bg-white p-1 rounded border border-slate-200 cursor-pointer hover:bg-amber-50/50">
                                                            <input type="checkbox" 
                                                                   :name="`items[${index}][selected_iccids][]`" 
                                                                   :value="iccid.iccid_number"
                                                                   x-model="row.selected_iccids"
                                                                   class="rounded text-amber-600 focus:ring-amber-500 w-3.5 h-3.5">
                                                            <span x-text="iccid.iccid_number" class="truncate"></span>
                                                        </label>
                                                    </template>
                                                    <template x-if="getIccidsForProduct(row.product_id).length === 0">
                                                        <div class="col-span-full py-2 text-center text-slate-400 text-xs">
                                                            Tidak ada serial AVAILABLE di gudang ini.
                                                        </div>
                                                    </template>
                                                </div>
                                                <div class="mt-1 text-[11px] text-slate-500">
                                                    Terpilih: <span class="font-bold font-mono text-purple-700" x-text="row.selected_iccids.length"></span> unit.
                                                </div>
                                            </div>

                                            <!-- Mode Paste -->
                                            <div x-show="row.iccid_mode === 'PASTE'">
                                                <textarea :name="`items[${index}][iccid_text]`" 
                                                          x-model="row.iccid_text" 
                                                          rows="2" 
                                                          placeholder="Paste serial ICCID disini (1 per baris)..." 
                                                          class="w-full text-xs font-mono bg-white border border-slate-200 rounded-lg p-2 focus:outline-none"></textarea>
                                            </div>
                                        </div>
                                    </template>
                                @endif

                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-500 uppercase">Total Nilai Tagihan:</span>
                        <span class="text-base font-extrabold text-slate-900 font-mono">
                            Rp <span x-text="grandTotal.toLocaleString('id-ID')"></span>
                        </span>
                        <span class="text-xs text-slate-400 font-medium">(<span x-text="totalQty"></span> pcs)</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="createSoOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" 
                                :disabled="isSubmitting || (creditInfo && (creditInfo.credit_limit <= 0 || grandTotal > creditInfo.remaining_limit))"
                                class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm transition-all active:scale-95 cursor-pointer">
                            <template x-if="!isSubmitting">
                                <div class="flex items-center gap-1.5">
                                    <i data-lucide="check" class="w-4 h-4 text-amber-400"></i>
                                    <span>Simpan Sales Order (SO)</span>
                                </div>
                            </template>
                            <template x-if="isSubmitting">
                                <div class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span>Menyimpan Pesanan...</span>
                                </div>
                            </template>
                        </button>
                    </div>
                </div>

            </form>
        </div>

        <!-- ============================================================== -->
        <!-- KOMPONEN UI: FILTER SERVER-SIDE (TANGGAL, WILAYAH & SEARCH)    -->
        <!-- ============================================================== -->
        <form id="soFilterForm" x-ref="soFilterForm" method="GET" action="{{ route('sales.index') }}" class="space-y-3 mb-5">
            <input type="hidden" name="date_preset" :value="datePreset">
            <input type="hidden" name="per_page" value="{{ $perPage ?? 15 }}">

            <!-- Filter Tanggal Server-Side -->
            <div class="bg-slate-200/75 border border-slate-300 rounded-2xl p-3.5 shadow-2xs">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 flex items-center gap-1.5 mr-1">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-rose-600"></i>
                            <span>Periode Tanggal SO:</span>
                        </span>
                        <div class="inline-flex items-center p-0.5 bg-slate-100 rounded-xl gap-0.5">
                            <button type="button"
                                    @click="applyServerDatePreset('all')"
                                    class="px-3 py-1 rounded-lg text-xs transition-all cursor-pointer {{ ($datePreset ?? 'today') === 'all' ? 'bg-slate-900 text-white font-extrabold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold' }}">
                                Semua
                            </button>
                            <button type="button"
                                    @click="applyServerDatePreset('today')"
                                    class="px-3 py-1 rounded-lg text-xs transition-all cursor-pointer {{ ($datePreset ?? 'today') === 'today' ? 'bg-rose-600 text-white font-extrabold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold' }}">
                                Hari Ini
                            </button>
                            <button type="button"
                                    @click="applyServerDatePreset('7days')"
                                    class="px-3 py-1 rounded-lg text-xs transition-all cursor-pointer {{ ($datePreset ?? 'today') === '7days' ? 'bg-rose-600 text-white font-extrabold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold' }}">
                                7 Hari
                            </button>
                            <button type="button"
                                    @click="applyServerDatePreset('this_month')"
                                    class="px-3 py-1 rounded-lg text-xs transition-all cursor-pointer {{ ($datePreset ?? 'today') === 'this_month' ? 'bg-rose-600 text-white font-extrabold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold' }}">
                                Bulan Ini
                            </button>
                        </div>
                    </div>

                    <!-- Input Tanggal Custom (Server-Side) -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1">
                            <span class="text-[11px] text-slate-400 font-semibold">Dari:</span>
                            <input type="date"
                                   name="start_date"
                                   x-model="startDate"
                                   @change="datePreset = 'custom'; submitFilterForm()"
                                   class="text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer">
                        </div>
                        <span class="text-slate-300 text-xs">-</span>
                        <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1">
                            <span class="text-[11px] text-slate-400 font-semibold">Sampai:</span>
                            <input type="date"
                                   name="end_date"
                                   x-model="endDate"
                                   @change="datePreset = 'custom'; submitFilterForm()"
                                   class="text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer">
                        </div>
                        @if(!empty($startDate) || !empty($endDate))
                            <button type="button"
                                    @click="applyServerDatePreset('all')"
                                    title="Reset Filter Tanggal"
                                    class="px-2.5 py-1 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-xl border border-rose-200 flex items-center gap-1 transition-colors cursor-pointer">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                <span>Reset Tanggal</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Filter Wilayah Server-Side -->
            <div class="bg-slate-200/75 border border-slate-300 rounded-2xl p-3 shadow-2xs flex flex-wrap items-center gap-2.5">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 flex items-center gap-1.5 mr-1">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-600"></i>
                    <span>Wilayah:</span>
                </span>
                <select name="area_id" x-model="selectedArea" @change="selectedCluster = ''; selectedTap = ''; submitFilterForm()"
                        class="text-xs font-bold bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 focus:outline-none cursor-pointer">
                    <option value="">Semua Area</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }}</option>
                    @endforeach
                </select>
                <select name="cluster_id" x-model="selectedCluster" @change="selectedTap = ''; submitFilterForm()"
                        class="text-xs font-bold bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 focus:outline-none cursor-pointer">
                    <option value="">Semua Cluster</option>
                    <template x-for="c in clusterOptions" :key="'flt-c-' + c.id">
                        <option :value="String(c.id)" :selected="String(selectedCluster) === String(c.id)" x-text="c.name"></option>
                    </template>
                </select>
                <select name="tap_id" x-model="selectedTap" @change="submitFilterForm()"
                        class="text-xs font-bold bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 focus:outline-none cursor-pointer">
                    <option value="">Semua TAP</option>
                    <template x-for="t in tapOptions" :key="'flt-t-' + t.id">
                        <option :value="String(t.id)" :selected="String(selectedTap) === String(t.id)" x-text="t.name"></option>
                    </template>
                </select>
                @if(!empty($areaId) || !empty($clusterId) || !empty($tapId) || !empty($sourceFilter) || !empty($statusFilter) || !empty($showVoid) || !empty($searchSo))
                    <a href="{{ route('sales.index') }}" class="ml-auto px-3 py-1.5 rounded-xl bg-white border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-bold transition-colors">
                        Reset Semua Filter
                    </a>
                @endif
            </div>
        </form>

        <!-- ============================================== -->
        <!-- BAGIAN 1: HEADER TABLE (DAFTAR DOKUMEN SO)     -->
        <!-- ============================================== -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                <div class="flex items-center gap-2.5">
                    <h3 class="font-extrabold text-slate-900 text-xs flex items-center gap-2">
                        <i data-lucide="shopping-bag" class="w-4 h-4 text-slate-700"></i>
                        <span>Daftar Sales Order (SO)</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold font-mono">{{ number_format($orders->total()) }} data</span>
                    </h3>
                </div>

                <!-- Kontrol Filter Status, Void & Search Server-Side (Enter / Klik Cari) -->
                <div class="flex items-center gap-2.5 flex-wrap">
                    <!-- Dropdown Filter Sumber & Status SO -->
                    <div class="flex items-center gap-1.5 bg-white border border-slate-200 rounded-xl px-2.5 py-1 text-xs shadow-2xs">
                        <span class="text-slate-400 font-semibold text-[11px]">Sumber:</span>
                        <select form="soFilterForm" name="source" @change="submitFilterForm()" class="text-xs font-bold text-teal-800 bg-transparent focus:outline-none cursor-pointer">
                            <option value="" {{ empty($sourceFilter) ? 'selected' : '' }}>Semua SO</option>
                            <option value="DIRECT" {{ ($sourceFilter ?? '') === 'DIRECT' ? 'selected' : '' }}>SO Langsung</option>
                            <option value="CONSIGNMENT" {{ ($sourceFilter ?? '') === 'CONSIGNMENT' ? 'selected' : '' }}>SO Konsinyasi</option>
                        </select>
                        <span class="text-slate-300">|</span>
                        <span class="text-slate-400 font-semibold text-[11px]">Status:</span>
                        <select form="soFilterForm" name="status" @change="submitFilterForm()" class="text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer">
                            <option value="" {{ empty($statusFilter) ? 'selected' : '' }}>Semua Status</option>
                            <option value="DRAFT" {{ ($statusFilter ?? '') === 'DRAFT' ? 'selected' : '' }}>DRAFT</option>
                            <option value="PENDING_APPROVAL" {{ ($statusFilter ?? '') === 'PENDING_APPROVAL' ? 'selected' : '' }}>PENDING APPROVAL</option>
                            <option value="APPROVED" {{ ($statusFilter ?? '') === 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
                            <option value="DELIVERED" {{ ($statusFilter ?? '') === 'DELIVERED' ? 'selected' : '' }}>DELIVERED</option>
                            <option value="COMPLETED" {{ ($statusFilter ?? '') === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
                        </select>
                    </div>

                    <!-- Checkbox Void -->
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border transition-all cursor-pointer select-none text-xs font-bold {{ !empty($showVoid) ? 'bg-rose-50 border-rose-300 text-rose-800 shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        <input type="checkbox"
                               form="soFilterForm"
                               name="show_void"
                               value="1"
                               {{ !empty($showVoid) ? 'checked' : '' }}
                               @change="submitFilterForm()"
                               class="rounded text-rose-600 focus:ring-rose-500 w-4 h-4 cursor-pointer border-slate-300">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="ban" class="w-3.5 h-3.5 {{ !empty($showVoid) ? 'text-rose-600' : 'text-slate-400' }}"></i>
                            <span>Tampilkan SO yang Di-VOID</span>
                        </span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold {{ !empty($showVoid) ? 'bg-rose-200/80 text-rose-900' : 'bg-slate-100 text-slate-500' }}">
                            {{ number_format($voidCount ?? 0) }} Void
                        </span>
                    </label>

                    <!-- Search Server-Side: Baru proses saat tekan Enter atau klik tombol Cari -->
                    <div class="flex items-center gap-1.5 w-full sm:w-auto">
                        <div class="vd-search-wrap relative inline-flex items-center w-full sm:w-64">
                            <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                            </div>
                            <input type="text"
                                   form="soFilterForm"
                                   name="q"
                                   value="{{ $searchSo ?? '' }}"
                                   placeholder="Cari No. SO, Customer, Sales, Deskripsi..."
                                   class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-400 rounded-xl pl-8 pr-3 py-1.5 text-slate-900 placeholder-slate-400 shadow-xs focus:outline-none focus:border-slate-700">
                        </div>
                        <button type="submit" form="soFilterForm" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer shrink-0 shadow-xs">
                            Cari
                        </button>
                        @if(!empty($searchSo))
                            <button type="button"
                                    @click="document.querySelector('input[form=soFilterForm][name=q]').value = ''; submitFilterForm()"
                                    class="px-2.5 py-1.5 rounded-xl bg-white border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-bold cursor-pointer shrink-0">
                                Reset
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">No. SO</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Customer</th>
                            <th class="py-3 px-4">Sales & Gudang</th>
                            <th class="py-3 px-4">Deskripsi SO</th>
                            <th class="py-3 px-4 text-center">Qty</th>
                            <th class="py-3 px-4 text-right">Total</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($orders as $so)
                            <tr @click="selectSoById({{ $so->id }})"
                                class="cursor-pointer transition-colors"
                                :class="selectedSo && selectedSo.id === {{ $so->id }} ? 'bg-amber-50/80 border-l-4 border-amber-500' : 'hover:bg-slate-50/70'">
                                
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                    <div class="flex items-center gap-1.5">
                                        @if(($so->order_source ?? 'DIRECT') === 'CONSIGNMENT')
                                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-teal-700 text-white font-mono font-bold">KN</span>
                                        @else
                                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-600 text-white font-mono font-bold">SO</span>
                                        @endif
                                        <span>{{ $so->doc_number }}</span>
                                    </div>
                                    @if(($so->order_source ?? 'DIRECT') === 'CONSIGNMENT')
                                        <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-teal-50 text-teal-800 border border-teal-200 font-sans">
                                            Konsinyasi{{ !empty($so->consignment_number) ? ' • ' . $so->consignment_number : '' }}
                                        </span>
                                    @else
                                        <span class="text-[10px] text-slate-400 block font-normal">{{ $so->channel }}</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-slate-600">
                                    {{ date('d M Y', strtotime($so->order_date)) }}
                                </td>

                                <td class="py-3.5 px-4">
                                    <span class="font-bold text-slate-900 block">{{ $so->customer_name }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $so->customer_code }} &bull; {{ $so->customer_type }}</span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <span class="font-bold text-slate-800 block">{{ $so->sales_name }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $so->warehouse_name }}</span>
                                </td>

                                <td class="py-3.5 px-4 max-w-[180px]">
                                    @if(!empty($so->so_description_name))
                                        <span class="inline-block px-2 py-0.5 rounded-md text-[10.5px] font-bold truncate max-w-full {{ !empty($so->so_description_id) ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}" title="{{ $so->so_description_name }}">
                                            {{ $so->so_description_name }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 font-mono text-xs">-</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-800">
                                    {{ number_format($so->total_qty) }} pcs
                                </td>

                                <td class="py-3.5 px-4 text-right font-mono font-extrabold text-slate-900">
                                    Rp {{ number_format($so->grand_total, 0, ',', '.') }}
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                        {{ $so->status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-800' : ($so->status === 'APPROVED' ? 'bg-blue-100 text-blue-800' : ($so->status === 'PENDING_APPROVAL' ? 'bg-amber-100 text-amber-800 border border-amber-300' : ($so->status === 'VOID' ? 'bg-slate-200 text-slate-700 font-mono' : 'bg-rose-100 text-rose-800'))) }}">
                                        {{ $so->status }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" 
                                                class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all flex items-center gap-1 shadow-xs cursor-pointer"
                                                :class="selectedSo && selectedSo.id === {{ $so->id }} ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600'">
                                            <span x-text="selectedSo && selectedSo.id === {{ $so->id }} ? 'Aktif' : 'Detail'"></span>
                                            <i data-lucide="chevron-down" class="w-3 h-3 transition-transform" :class="selectedSo && selectedSo.id === {{ $so->id }} ? 'rotate-180 text-white' : ''"></i>
                                        </button>

                                        {{-- Tombol Edit Deskripsi SO (hanya deskripsi, dari master aktif atau manual) --}}
                                        @canany(['so.create', 'so.approve', 'approvals.manage'])
                                        @if($so->status !== 'VOID')
                                            <button type="button"
                                                    @click.stop="openEditDescModal({{ $so->id }})"
                                                    title="Edit Deskripsi SO"
                                                    class="px-2 py-1 rounded-lg text-xs font-bold bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 transition-all cursor-pointer flex items-center gap-1">
                                                <i data-lucide="pencil" class="w-3 h-3"></i>
                                                <span>Edit</span>
                                            </button>
                                        @endif
                                        @endcanany

                                        {{-- Tombol Void Cepat di Baris Tabel jika SO belum lunas/selesai --}}
                                        @can('so.void')
                                        @if(!in_array($so->status, ['COMPLETED', 'VOID']) && (!$so->invoice || ($so->invoice->status === 'UNPAID' && (float)$so->invoice->paid_amount == 0)))
                                            <form method="POST" action="{{ route('sales.void', $so->id) }}"
                                                  data-confirm="Konfirmasi Void / Pembatalan SO"
                                                  data-confirm-text="Apakah Anda yakin ingin melakukan VOID (Pembatalan) pada pesanan {{ $so->doc_number }}?{{ $so->status === 'DELIVERED' ? ' Barang yang sudah terkirim akan dikembalikan ke stok gudang.' : '' }} Limit customer dan kuota order akan dipulihkan."
                                                  data-confirm-type="danger"
                                                  data-confirm-btn="Ya, Void SO"
                                                  data-cancel-btn="Tidak, Kembali"
                                                  data-loading-title="Memproses Void SO"
                                                  data-loading-sub="Membatalkan dokumen Sales Order {{ $so->doc_number }}..."
                                                  data-doctype="VOID"
                                                  class="inline">
                                                @csrf
                                                <button type="submit" 
                                                        title="Batalkan / Void Sales Order"
                                                        class="px-2 py-1 rounded-lg text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition-all cursor-pointer flex items-center gap-1">
                                                    <i data-lucide="ban" class="w-3 h-3"></i>
                                                    <span>Void</span>
                                                </button>
                                            </form>
                                        @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8">
                                    <x-empty-state title="Tidak Ada Dokumen SO" description="Belum ada Sales Order yang sesuai dengan filter wilayah, tanggal, status, atau pencarian Anda." icon="file-search" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Server-Side Pagination Bar SO -->
            <div class="p-4 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <div class="flex items-center gap-3">
                    <div>
                        Menampilkan <strong class="text-slate-800">{{ $orders->firstItem() ?? 0 }}</strong> - <strong class="text-slate-800">{{ $orders->lastItem() ?? 0 }}</strong> dari <strong class="text-slate-800">{{ number_format($orders->total()) }}</strong> data SO
                    </div>
                    <span class="text-slate-300">|</span>
                    <form method="GET" action="{{ route('sales.index') }}" class="inline-flex items-center gap-1.5 text-xs">
                        @foreach(request()->except('page', 'per_page') as $k => $v)
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endforeach
                        <span>Baris:</span>
                        <select name="per_page" onchange="this.form.submit()" class="border border-slate-200 rounded-lg px-2 py-1 bg-white text-xs font-semibold text-slate-700 focus:outline-none cursor-pointer">
                            @foreach([10, 15, 25, 50, 100] as $pp)
                                <option value="{{ $pp }}" {{ ($perPage ?? 15) == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div>
                    {{ $orders->links() }}
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- BAGIAN 2: DETAIL PANEL INLINE (DI BAWAH TABEL) -->
        <!-- ============================================== -->
        <div x-show="selectedSo" x-cloak class="scroll-mt-4" id="detailSection">
            <div class="rounded-2xl border-2 border-slate-300 shadow-lg overflow-hidden bg-white mb-8">
                
                <!-- Distinct Dark Header Strip for Detail Panel -->
                <div class="bg-slate-900 text-white px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-800">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold bg-amber-500 text-slate-950 shadow-sm">
                            RINCIAN SO
                        </span>
                        <h4 class="text-base font-extrabold text-white tracking-tight" x-text="selectedSo ? selectedSo.doc_number : ''"></h4>
                        <span class="text-xs text-slate-400">&bull;</span>
                        <span class="text-xs font-bold text-amber-400" x-text="selectedSo ? selectedSo.customer_name : ''"></span>
                    </div>

                    <!-- Workflow Action Buttons in Header Strip -->
                    <div class="flex items-center gap-2">
                        
                        <!-- 1. Indikator Menunggu Approval di Pusat Persetujuan -->
                        <template x-if="selectedSo && selectedSo.status === 'PENDING_APPROVAL'">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('approvals.index', ['tab' => 'pending', 'type' => 'SALES_ORDER']) }}"
                                   class="px-3.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs flex items-center gap-1.5 shadow-sm active:scale-95 transition-all">
                                    <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                                    <span>Menunggu Approval di Pusat Persetujuan</span>
                                </a>
                            </div>
                        </template>

                        <!-- 2. Tombol Sending Good (Gudang) jika sudah APPROVED -->
                        @can('delivery.create')
                        <template x-if="selectedSo && selectedSo.status === 'APPROVED'">
                            <form method="POST" :action="`{{ url('sales/deliver') }}/${selectedSo.id}`"
                                  data-loading-title="Memproses Pengiriman Barang"
                                  data-loading-sub="Menerbitkan Surat Jalan (GD) dan Faktur Piutang (AR)..."
                                  data-doctype="GD">
                                @csrf
                                <button type="submit" class="px-4 py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white font-bold rounded-lg text-xs flex items-center gap-1.5 shadow-sm active:scale-95 animate-pulse cursor-pointer">
                                    <i data-lucide="truck" class="w-4 h-4"></i>
                                    <span>Kirim Barang (Sending Good & GD)</span>
                                </button>
                            </form>
                        </template>
                        @endcan

                        <!-- 3. Tombol Cetak Nota jika DELIVERED -->
                        <template x-if="selectedSo && selectedSo.status === 'DELIVERED'">
                            <a :href="`{{ url('sales/print-nota') }}/${selectedSo.id}`" target="_blank"
                               class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-amber-300 font-bold rounded-lg text-xs flex items-center gap-1.5 border border-slate-700">
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                <span>Cetak Nota Penjualan</span>
                            </a>
                        </template>

                        <!-- 4. Tombol Void SO (Hadir di PENDING_APPROVAL, APPROVED, hingga DELIVERED selama belum ada pembayaran AR) -->
                        @can('so.void')
                        <template x-if="selectedSo && !['COMPLETED', 'VOID'].includes(selectedSo.status) && (!selectedSo.invoice || (selectedSo.invoice.status === 'UNPAID' && parseFloat(selectedSo.invoice.paid_amount || 0) === 0))">
                            <form method="POST" 
                                  :action="`{{ url('sales/void') }}/${selectedSo.id}`"
                                  data-confirm="Konfirmasi Void / Pembatalan SO"
                                  :data-confirm-text="'Apakah Anda yakin ingin membatalkan (VOID) Sales Order ' + selectedSo.doc_number + '?' + (selectedSo.status === 'DELIVERED' ? ' Barang yang sudah terkirim akan dikembalikan ke gudang.' : '') + ' Limit customer dan kuota order akan dipulihkan.'"
                                  data-confirm-type="danger"
                                  data-confirm-btn="Ya, Void SO Ini"
                                  data-cancel-btn="Tidak, Kembali"
                                  data-loading-title="Memproses Void SO"
                                  data-loading-sub="Membatalkan Sales Order & memulihkan stok/limit..."
                                  data-doctype="VOID">
                                @csrf
                                <button type="submit" class="px-3.5 py-1.5 bg-rose-900/60 hover:bg-rose-700 text-rose-200 hover:text-white font-bold rounded-lg text-xs flex items-center gap-1.5 shadow-sm active:scale-95 border border-rose-600/40 cursor-pointer">
                                    <i data-lucide="ban" class="w-3.5 h-3.5"></i>
                                    <span>Void SO</span>
                                </button>
                            </form>
                        </template>
                        @endcan

                    </div>
                </div>

                <div class="p-6">
                    
                    <!-- WORKFLOW STEPPER CARD -->
                    <div class="mb-6 p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
                            
                            <!-- Step 1: SO -->
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shrink-0">1</div>
                                <div>
                                    <span class="font-extrabold text-slate-800 block">Sales Order (SO)</span>
                                    <span class="font-mono text-[10px] text-slate-500" x-text="selectedSo ? selectedSo.doc_number : ''"></span>
                                </div>
                            </div>

                            <!-- Step 2: Approval -->
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shrink-0"
                                     :class="selectedSo && (selectedSo.status === 'APPROVED' || selectedSo.status === 'DELIVERED') ? 'bg-emerald-600 text-white' : (selectedSo && selectedSo.status === 'REJECTED' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white')">
                                    2
                                </div>
                                <div>
                                    <span class="font-extrabold text-slate-800 block">Finance Approval</span>
                                    <span class="text-[10px] font-bold"
                                          :class="selectedSo && (selectedSo.status === 'APPROVED' || selectedSo.status === 'DELIVERED') ? 'text-emerald-700' : 'text-amber-700'"
                                          x-text="selectedSo ? selectedSo.status : ''"></span>
                                </div>
                            </div>

                            <!-- Step 3: Surat Jalan GD -->
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shrink-0"
                                     :class="selectedSo && selectedSo.delivery ? 'bg-emerald-600 text-white' : 'bg-slate-300 text-slate-600'">
                                    3
                                </div>
                                <div>
                                    <span class="font-extrabold text-slate-800 block">Surat Jalan (GD)</span>
                                    <span class="font-mono text-[10px] font-bold text-cyan-800"
                                          x-text="selectedSo && selectedSo.delivery ? selectedSo.delivery.doc_number : 'Belum Dikirim'"></span>
                                </div>
                            </div>

                            <!-- Step 4: Piutang AR -->
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shrink-0"
                                     :class="selectedSo && selectedSo.invoice ? 'bg-emerald-600 text-white' : 'bg-slate-300 text-slate-600'">
                                    4
                                </div>
                                <div>
                                    <span class="font-extrabold text-slate-800 block">Faktur Piutang (AR)</span>
                                    <span class="font-mono text-[10px] font-bold text-rose-800"
                                          x-text="selectedSo && selectedSo.invoice ? selectedSo.invoice.doc_number : 'Belum Terbit'"></span>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Deskripsi SO Banner -->
                    <template x-if="selectedSo">
                        <div class="mb-4 px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-bold text-slate-700 shrink-0">Deskripsi SO:</span>
                                <template x-if="selectedSo.so_description_name">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold border truncate"
                                          :class="selectedSo.so_description_id ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-slate-100 text-slate-700 border-slate-200'"
                                          x-text="selectedSo.so_description_name"></span>
                                </template>
                                <template x-if="!selectedSo.so_description_name">
                                    <span class="text-slate-400 italic">Belum ada deskripsi</span>
                                </template>
                            </div>
                            @canany(['so.create', 'so.approve', 'approvals.manage'])
                            <button type="button"
                                    x-show="selectedSo.status !== 'VOID'"
                                    @click="openEditDescModal(selectedSo.id)"
                                    class="shrink-0 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-[11px] font-bold transition cursor-pointer">
                                Ubah Deskripsi
                            </button>
                            @endcanany
                        </div>
                    </template>

                    <!-- Detail Line Items Table -->
                    <div class="mb-5">
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                    <tr>
                                        <th class="py-2.5 px-4">Produk</th>
                                        <th class="py-2.5 px-4">Tipe</th>
                                        @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                            <th class="py-2.5 px-4">Tracking</th>
                                        @endif
                                        <th class="py-2.5 px-4 text-center">Kuantitas</th>
                                        <th class="py-2.5 px-4 text-right">Harga Jual</th>
                                        <th class="py-2.5 px-4 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium">
                                    <template x-for="(item, idx) in (selectedSo ? selectedSo.items : [])" :key="idx">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="py-3 px-4 font-bold text-slate-900">
                                                <span class="font-mono text-[10px] text-slate-400 block" x-text="item.sku"></span>
                                                <span x-text="item.product_name"></span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                                      :class="item.product_type === 'SA' ? 'bg-rose-100 text-rose-700' : 'bg-indigo-100 text-indigo-700'"
                                                      x-text="item.product_type">
                                                </span>
                                            </td>
                                            @if($iccidEnabled ?? config('erp.enable_iccid', false))
                                                <td class="py-3 px-4 font-mono text-[11px] font-bold"
                                                    :class="item.tracking_method === 'ICCID' ? 'text-purple-700' : 'text-blue-700'"
                                                    x-text="item.tracking_method">
                                                </td>
                                            @endif
                                            <td class="py-3 px-4 text-center font-mono font-bold text-slate-800">
                                                <span x-text="item.quantity.toLocaleString('id-ID')"></span> pcs
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono text-slate-600">
                                                Rp <span x-text="Number(item.unit_price).toLocaleString('id-ID')"></span>
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono font-extrabold text-slate-900">
                                                Rp <span x-text="Number(item.subtotal).toLocaleString('id-ID')"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if($iccidEnabled ?? config('erp.enable_iccid', false))
                        <!-- Accordion Unit ICCID jika ada -->
                        <template x-if="selectedSo && selectedSo.iccids && selectedSo.iccids.length > 0">
                            <div class="mt-4 p-4 rounded-xl bg-purple-50/70 border border-purple-200/80">
                                <span class="text-xs font-bold text-purple-900 block mb-2">
                                    Serial ICCID Terkait Transaksi Ini (<span x-text="selectedSo.iccids.length"></span> unit):
                                </span>
                                <div class="max-h-32 overflow-y-auto grid grid-cols-2 sm:grid-cols-4 gap-1.5 bg-white p-2.5 rounded-lg border border-purple-100">
                                    <template x-for="iccid in selectedSo.iccids" :key="iccid">
                                        <span class="px-2 py-1 rounded bg-purple-50 text-purple-800 font-mono text-[11px] border border-purple-200 truncate" x-text="iccid"></span>
                                    </template>
                                </div>
                            </div>
                        </template>
                    @endif

                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- MODAL SALES RETUR                              -->
        <!-- ============================================== -->
        {{-- MODAL SALES RETUR (DI-HIDE SESUAI INSTRUKSI KLIEN) --}}
        {{--
        <div x-show="returnModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="undo-2" class="w-4 h-4 text-rose-600"></i>
                        <span>Formulir Sales Retur (Pengembalian Barang)</span>
                    </h3>
                    <button @click="returnModalOpen = false" class="text-slate-400 hover:text-slate-700">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('sales.return') }}">
                    @csrf
                    <input type="hidden" name="sales_order_id" :value="selectedSo ? selectedSo.id : ''">

                    <div class="space-y-4 mb-5">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div class="flex justify-between mb-1">
                                <span class="text-slate-500">No. SO:</span>
                                <span class="font-mono font-bold text-slate-800" x-text="selectedSo ? selectedSo.doc_number : ''"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Customer:</span>
                                <span class="font-bold text-slate-800" x-text="selectedSo ? selectedSo.customer_name : ''"></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Produk yang Diretur</label>
                            <template x-for="(item, idx) in (selectedSo ? selectedSo.items : [])" :key="idx">
                                <div class="flex items-center justify-between p-2 rounded-lg border border-slate-200 mb-2 bg-white">
                                    <div>
                                        <span class="font-bold text-xs text-slate-800 block" x-text="item.product_name"></span>
                                        <span class="text-[10px] text-slate-400 font-mono">Dipesan: <span x-text="item.quantity"></span> pcs</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">
                                        <label class="text-[10px] font-bold text-slate-500">Qty Retur:</label>
                                        <input type="number" 
                                               :name="`items[${idx}][quantity]`" 
                                               value="1" 
                                               min="0" 
                                               :max="item.quantity" 
                                               class="w-16 text-center text-xs font-bold border border-slate-200 rounded px-1.5 py-1">
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Pengembalian (Notes)</label>
                            <textarea name="notes" rows="2" placeholder="Contoh: Fisik rusak / cacat produksi" class="w-full text-xs border border-slate-200 rounded-lg p-2 focus:outline-none"></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="returnModalOpen = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Konfirmasi Retur</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        --}}

        <!-- MODAL EDIT DESKRIPSI SO (HANYA DESKRIPSI: MASTER AKTIF ATAU MANUAL) -->
        <template x-if="editDescModalOpen && editDescTarget">
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="editDescModalOpen = false">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full shadow-2xl overflow-visible" @click.stop>
                    <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 rounded-t-2xl flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-sm">Edit Deskripsi Sales Order</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                <span class="font-mono font-bold text-indigo-700" x-text="editDescTarget.doc_number"></span>
                                • <span x-text="editDescTarget.customer_name || '-'"></span>
                            </p>
                        </div>
                        <button type="button" @click="editDescModalOpen = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <form :action="'/sales/update-description/' + editDescTarget.id" method="POST" class="p-5 space-y-4 text-xs">
                        @csrf
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Deskripsi Saat Ini</div>
                            <div class="font-bold text-slate-800" x-text="editDescTarget.so_description_name || '-'"></div>
                        </div>

                        <div class="relative" @click.outside="editDescDropdownOpen = false">
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-700">Deskripsi SO Baru <span class="text-rose-500">*</span></label>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                      :class="editDescSelectedId ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-800'"
                                      x-text="editDescSelectedId ? 'Dari Master Aktif' : 'Teks Manual / Custom'"></span>
                            </div>

                            <input type="hidden" name="so_description_id" :value="editDescSelectedId">

                            <div class="relative flex items-center">
                                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                <input type="text"
                                       name="so_description_text"
                                       x-model="editDescSearchText"
                                       @focus="editDescDropdownOpen = true"
                                       @click="editDescDropdownOpen = true"
                                       @input="editDescDropdownOpen = true; editDescSelectedId = '';"
                                       required
                                       maxlength="255"
                                       autocomplete="off"
                                       placeholder="Pilih dari Master Deskripsi aktif atau ketik manual..."
                                       class="w-full text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-xl pl-8 pr-8 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                <button type="button"
                                        x-show="editDescSearchText"
                                        @click="editDescSearchText = ''; editDescSelectedId = ''; editDescDropdownOpen = true;"
                                        class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                        title="Bersihkan">
                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>

                            <div x-show="editDescDropdownOpen"
                                 x-cloak
                                 class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                <template x-for="d in filteredEditDescOptions" :key="'edit-sodesc-' + d.id">
                                    <button type="button"
                                            @click="selectEditDescMaster(d)"
                                            :class="String(editDescSelectedId) === String(d.id) ? 'bg-indigo-50 text-indigo-800' : 'hover:bg-slate-50 text-slate-800'"
                                            class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                        <span class="text-xs font-bold truncate" x-text="d.name"></span>
                                        <span class="shrink-0 text-[10px] font-mono text-slate-400" x-text="d.code || ''"></span>
                                    </button>
                                </template>
                                <template x-if="filteredEditDescOptions.length === 0">
                                    <div class="px-3 py-3 text-[11px] text-slate-500">
                                        Tidak ada di master aktif — teks yang Anda ketik akan disimpan sebagai <strong>Deskripsi Manual</strong>.
                                    </div>
                                </template>
                            </div>

                            <p class="text-[10px] text-slate-500 mt-1.5">
                                Hanya menampilkan Master Deskripsi SO aktif (yang belum di-VOID) untuk cluster terkait. Perubahan tidak memengaruhi stok, GD, maupun AR dan tercatat di Audit Trail.
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="editDescModalOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold rounded-xl text-xs cursor-pointer shadow-xs">
                                Simpan Deskripsi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

    </div>

    @push('scripts')
    <script>
        function salesApp() {
            const rawOrders = @json($orders->items());

            return {
                createSoOpen: false,
                returnModalOpen: false,
                isSubmitting: false,
                iccidEnabled: {{ ($iccidEnabled ?? config('erp.enable_iccid', false)) ? 'true' : 'false' }},
                selectedSo: rawOrders.length > 0 ? rawOrders[0] : null,
                selectedWarehouseId: '',
                selectedWarehouseName: '',
                selectedSalesId: '',
                selectedCustomerId: '',
                selectedSoDescId: '',
                creditInfo: null,

                // Searchable Combobox State (Customer, Sales, Gudang Sumber, Deskripsi SO)
                customerSearchText: '',
                customerDropdownOpen: false,
                salesSearchText: '',
                salesDropdownOpen: false,
                warehouseSearchText: '',
                warehouseDropdownOpen: false,
                soDescSearchText: '',
                soDescDropdownOpen: false,

                // Data Records (hanya halaman aktif dari Server-Side Pagination)
                allOrders: rawOrders,
                allClusters: @json($clusters ?? []),
                allTaps: @json($taps ?? []),
                allSoDescriptions: @json($soDescriptions ?? []),

                // Modal Edit Deskripsi SO
                editDescModalOpen: false,
                editDescTarget: null,
                editDescSelectedId: '',
                editDescSearchText: '',
                editDescDropdownOpen: false,

                openEditDescModal(soId) {
                    const found = (this.allOrders || []).find(o => Number(o.id) === Number(soId));
                    if (!found) return;
                    this.editDescTarget = found;
                    this.editDescSelectedId = found.so_description_id ? String(found.so_description_id) : '';
                    this.editDescSearchText = found.so_description_name || '';
                    this.editDescDropdownOpen = false;
                    this.editDescModalOpen = true;
                    this.$nextTick(() => {
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    });
                },

                get filteredEditDescOptions() {
                    let list = Array.isArray(this.allSoDescriptions) ? this.allSoDescriptions : [];
                    if (this.editDescTarget && this.editDescTarget.cluster_id) {
                        list = list.filter(d => String(d.cluster_id) === String(this.editDescTarget.cluster_id));
                    }
                    const q = String(this.editDescSearchText || '').trim().toLowerCase();
                    if (!q) return list;
                    return list.filter(d =>
                        String(d.name || '').toLowerCase().includes(q) ||
                        String(d.code || '').toLowerCase().includes(q)
                    );
                },

                selectEditDescMaster(item) {
                    this.editDescSelectedId = String(item.id);
                    this.editDescSearchText = item.name;
                    this.editDescDropdownOpen = false;
                },

                // Filter Server-Side State
                datePreset: @json($datePreset ?? 'today'),
                startDate: @json($startDate ?? ''),
                endDate: @json($endDate ?? ''),
                selectedArea: @json($areaId ?? ''),
                selectedCluster: @json($clusterId ?? ''),
                selectedTap: @json($tapId ?? ''),
                searchSo: @json($searchSo ?? ''),
                sourceFilter: @json($sourceFilter ?? ''),
                statusFilter: @json($statusFilter ?? ''),
                showVoid: {{ !empty($showVoid) ? 'true' : 'false' }},

                submitFilterForm() {
                    this.$nextTick(() => {
                        if (this.$refs.soFilterForm) {
                            this.$refs.soFilterForm.submit();
                        }
                    });
                },

                applyServerDatePreset(preset) {
                    this.datePreset = preset;
                    if (preset !== 'custom') {
                        this.startDate = '';
                        this.endDate = '';
                    }
                    this.submitFilterForm();
                },

                // Pagination SO
                soPage: 1,
                soPerPage: '10',

                items: [
                    {
                        product_id: '',
                        searchText: '',
                        dropdownOpen: false,
                        tracking_method: '',
                        unit_price: 0,
                        default_price: 0,
                        quantity: 1,
                        iccid_mode: 'SELECT',
                        selected_iccids: [],
                        iccid_text: ''
                    }
                ],

                customersList: @json($customers),
                salesList: @json($salesList),
                warehouses: @json($warehouses ?? []),
                products: @json($products),
                stockBalances: @json($stockBalances),
                availableIccids: @json($availableIccids),

                get filteredCustomerOptions() {
                    const list = Array.isArray(this.customersList) ? this.customersList : Object.values(this.customersList || {});
                    const q = String(this.customerSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(c =>
                        String(c.name || '').toLowerCase().includes(q) ||
                        String(c.code || '').toLowerCase().includes(q) ||
                        String(c.type || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectCustomer(c) {
                    this.selectedCustomerId = c.id;
                    this.customerSearchText = `[${c.code || '-'}] ${c.name}`;
                    this.customerDropdownOpen = false;
                    this.onCustomerChange();
                },

                clearCustomer() {
                    this.selectedCustomerId = '';
                    this.customerSearchText = '';
                    this.creditInfo = null;
                    this.customerDropdownOpen = true;
                },

                get filteredSalesOptions() {
                    const raw = Array.isArray(this.salesList) ? this.salesList : Object.values(this.salesList || {});
                    // Deduplikasi berdasarkan sales.id agar tidak bentrok jika sales punya >1 gudang aktif
                    const seen = new Set();
                    const list = raw.filter(s => {
                        if (!s || seen.has(s.id)) return false;
                        seen.add(s.id);
                        return true;
                    });
                    const q = String(this.salesSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(s =>
                        String(s.name || '').toLowerCase().includes(q) ||
                        String(s.code || '').toLowerCase().includes(q) ||
                        String(s.warehouse_name || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectSales(s) {
                    this.selectedSalesId = s.id;
                    this.salesSearchText = `[${s.code || '-'}] ${s.name}`;
                    this.salesDropdownOpen = false;
                    this.onSalesChange();
                },

                clearSales() {
                    this.selectedSalesId = '';
                    this.salesSearchText = '';
                    this.salesDropdownOpen = true;
                },

                get filteredWarehouseOptions() {
                    const list = Array.isArray(this.warehouses) ? this.warehouses : Object.values(this.warehouses || {});
                    const q = String(this.warehouseSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(w =>
                        String(w.name || '').toLowerCase().includes(q) ||
                        String(w.type || '').toLowerCase().includes(q) ||
                        String(w.tap_name || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectWarehouse(wh) {
                    this.selectedWarehouseId = wh.id;
                    this.warehouseSearchText = `[${wh.type}] ${wh.name}`;
                    this.warehouseDropdownOpen = false;
                    // Reset Deskripsi SO jika cluster gudang berubah dan deskripsi lama beda cluster
                    if (this.selectedSoDescId) {
                        const curDesc = this.allSoDescriptions.find(d => String(d.id) === String(this.selectedSoDescId));
                        if (curDesc && wh.cluster_id && String(curDesc.cluster_id) !== String(wh.cluster_id)) {
                            this.selectedSoDescId = '';
                            this.soDescSearchText = '';
                        }
                    }
                    this.onWarehouseChange();
                },

                clearWarehouse() {
                    this.selectedWarehouseId = '';
                    this.warehouseSearchText = '';
                    this.warehouseDropdownOpen = true;
                    this.onWarehouseChange();
                },

                get activeSoClusterId() {
                    if (!this.selectedWarehouseId) return null;
                    const wh = this.warehouses.find(w => String(w.id) === String(this.selectedWarehouseId));
                    return wh && wh.cluster_id ? String(wh.cluster_id) : null;
                },

                get filteredSoDescriptionOptions() {
                    let list = Array.isArray(this.allSoDescriptions) ? this.allSoDescriptions : [];
                    if (this.activeSoClusterId) {
                        list = list.filter(d => String(d.cluster_id) === this.activeSoClusterId);
                    }
                    const q = String(this.soDescSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(d =>
                        String(d.name || '').toLowerCase().includes(q) ||
                        String(d.code || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectSoDesc(desc) {
                    this.selectedSoDescId = String(desc.id);
                    this.soDescSearchText = desc.name;
                    this.soDescDropdownOpen = false;
                },

                clearSoDesc() {
                    this.selectedSoDescId = '';
                    this.soDescSearchText = '';
                    this.soDescDropdownOpen = true;
                },

                get voidCount() {
                    return this.allOrders.filter(so => so.status === 'VOID').length;
                },

                get clusterOptions() {
                    if (!this.selectedArea) return this.allClusters;
                    return this.allClusters.filter(c => String(c.area_id) === String(this.selectedArea));
                },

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
                    this.resetPage();
                    this.syncSelection();
                    this.refreshIcons();
                },

                onClusterChange() {
                    this.selectedTap = '';
                    this.resetPage();
                    this.syncSelection();
                    this.refreshIcons();
                },

                onTapChange() {
                    this.resetPage();
                    this.syncSelection();
                    this.refreshIcons();
                },

                onSearchChange() {
                    this.resetPage();
                    this.syncSelection();
                    this.refreshIcons();
                },

                hasActiveFilter() {
                    return Boolean(this.selectedArea || this.selectedCluster || this.selectedTap || this.searchSo || this.startDate || this.endDate || this.sourceFilter || this.statusFilter || this.showVoid);
                },

                resetFilter() {
                    this.selectedArea = '';
                    this.selectedCluster = '';
                    this.selectedTap = '';
                    this.searchSo = '';
                    this.sourceFilter = '';
                    this.statusFilter = '';
                    this.showVoid = false;
                    this.setClientDatePreset('all');
                },

                setClientDatePreset(type) {
                    const now = new Date();
                    const pad = n => String(n).padStart(2, '0');
                    const fmt = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

                    if (type === 'all') {
                        this.startDate = '';
                        this.endDate = '';
                    } else if (type === 'today') {
                        const todayStr = fmt(now);
                        this.startDate = todayStr;
                        this.endDate = todayStr;
                    } else if (type === '7days') {
                        const past = new Date();
                        past.setDate(past.getDate() - 6);
                        this.startDate = fmt(past);
                        this.endDate = fmt(now);
                    } else if (type === 'this_month') {
                        const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                        const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                        this.startDate = fmt(firstDay);
                        this.endDate = fmt(lastDay);
                    }
                    this.resetPage();
                    this.syncSelection();
                    this.refreshIcons();
                },

                isPresetActive(type) {
                    const now = new Date();
                    const pad = n => String(n).padStart(2, '0');
                    const fmt = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                    if (type === 'today') {
                        const todayStr = fmt(now);
                        return this.startDate === todayStr && this.endDate === todayStr;
                    }
                    if (type === '7days') {
                        const past = new Date();
                        past.setDate(past.getDate() - 6);
                        return this.startDate === fmt(past) && this.endDate === fmt(now);
                    }
                    if (type === 'this_month') {
                        const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                        const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                        return this.startDate === fmt(firstDay) && this.endDate === fmt(lastDay);
                    }
                    return false;
                },

                resetPage() {
                    this.soPage = 1;
                },

                refreshIcons() {
                    this.$nextTick(() => {
                        if (typeof lucide !== 'undefined' && lucide.createIcons) {
                            lucide.createIcons();
                        }
                    });
                },

                isOrderVisible(so) {
                    if (!this.showVoid && so.status === 'VOID') return false;

                    if (this.selectedArea && String(so.area_id) !== String(this.selectedArea)) return false;
                    if (this.selectedCluster && String(so.cluster_id) !== String(this.selectedCluster)) return false;
                    if (this.selectedTap && String(so.tap_id) !== String(this.selectedTap)) return false;

                    if (this.sourceFilter) {
                        const src = (so.order_source || 'DIRECT').toUpperCase();
                        if (src !== this.sourceFilter) return false;
                    }
                    if (this.statusFilter && so.status !== this.statusFilter) return false;

                    if (this.startDate) {
                        const soDate = so.order_date ? String(so.order_date).substring(0, 10) : '';
                        if (soDate && soDate < this.startDate) return false;
                    }
                    if (this.endDate) {
                        const soDate = so.order_date ? String(so.order_date).substring(0, 10) : '';
                        if (soDate && soDate > this.endDate) return false;
                    }

                    if (this.searchSo) {
                        const q = this.searchSo.toLowerCase().trim();
                        const gdDoc = so.delivery ? (so.delivery.doc_number || '') : '';
                        const match = (so.doc_number && so.doc_number.toLowerCase().includes(q)) ||
                                      (gdDoc && gdDoc.toLowerCase().includes(q)) ||
                                      (so.customer_name && so.customer_name.toLowerCase().includes(q)) ||
                                      (so.customer_code && so.customer_code.toLowerCase().includes(q)) ||
                                      (so.sales_name && so.sales_name.toLowerCase().includes(q)) ||
                                      (so.warehouse_name && so.warehouse_name.toLowerCase().includes(q)) ||
                                      (so.tap_name && so.tap_name.toLowerCase().includes(q)) ||
                                      (so.cluster_name && so.cluster_name.toLowerCase().includes(q)) ||
                                      (so.so_description_name && so.so_description_name.toLowerCase().includes(q)) ||
                                      (so.notes && so.notes.toLowerCase().includes(q));
                        if (!match) return false;
                    }
                    return true;
                },

                get filteredOrders() {
                    return this.allOrders.filter(so => this.isOrderVisible(so));
                },

                get totalSoPages() {
                    if (this.soPerPage === 'ALL') return 1;
                    const perPage = parseInt(this.soPerPage, 10) || 10;
                    return Math.max(1, Math.ceil(this.filteredOrders.length / perPage));
                },

                get paginatedOrderIds() {
                    if (this.soPerPage === 'ALL') return this.filteredOrders.map(so => so.id);
                    const perPage = parseInt(this.soPerPage, 10) || 10;
                    const start = (this.soPage - 1) * perPage;
                    return this.filteredOrders.slice(start, start + perPage).map(so => so.id);
                },

                get soPaginationStart() {
                    if (this.filteredOrders.length === 0) return 0;
                    if (this.soPerPage === 'ALL') return 1;
                    const perPage = parseInt(this.soPerPage, 10) || 10;
                    return (this.soPage - 1) * perPage + 1;
                },

                get soPaginationEnd() {
                    if (this.filteredOrders.length === 0) return 0;
                    if (this.soPerPage === 'ALL') return this.filteredOrders.length;
                    const perPage = parseInt(this.soPerPage, 10) || 10;
                    return Math.min(this.soPage * perPage, this.filteredOrders.length);
                },

                get displayedSoPages() {
                    const current = this.soPage;
                    const total = this.totalSoPages;
                    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
                    if (current <= 4) return [1, 2, 3, 4, 5, '...', total];
                    if (current >= total - 3) return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
                    return [1, '...', current - 1, current, current + 1, '...', total];
                },

                syncSelection() {
                    this.$nextTick(() => {
                        if (this.selectedSo && !this.isOrderVisible(this.selectedSo)) {
                            this.selectedSo = this.filteredOrders.length > 0 ? this.filteredOrders[0] : null;
                        } else if (!this.selectedSo && this.filteredOrders.length > 0) {
                            this.selectedSo = this.filteredOrders[0];
                        }
                    });
                },

                selectSoById(soId) {
                    const found = this.allOrders.find(o => o.id === soId);
                    if (found) {
                        this.selectedSo = found;
                        this.$nextTick(() => {
                            this.refreshIcons();
                            const el = document.getElementById('detailSection');
                            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        });
                    }
                },

                get selectedWarehouseInfo() {
                    if (!this.selectedWarehouseId) return '';
                    const wh = this.warehouses.find(w => w.id == this.selectedWarehouseId);
                    if (!wh) return '';
                    return `Tipe: [${wh.type}] • TAP: ${wh.tap_name || '-'} • Cluster: ${wh.cluster_name || '-'}`;
                },

                get grandTotal() {
                    return this.items.reduce((acc, row) => acc + this.getRowSubtotal(row), 0);
                },

                get totalQty() {
                    return this.items.reduce((acc, row) => {
                        if (this.iccidEnabled && row.tracking_method === 'ICCID') {
                            return acc + (this.getIccidCount(row) || 0);
                        }
                        return acc + (parseInt(row.quantity) || 0);
                    }, 0);
                },

                initData() {
                    // Auto Hari Ini
                    this.setClientDatePreset('today');

                    if (this.filteredOrders.length > 0) {
                        this.selectedSo = this.filteredOrders[0];
                    } else if (this.allOrders.length > 0) {
                        this.selectedSo = this.allOrders[0];
                    }

                    this.$watch('searchSo', () => {
                        this.resetPage();
                        this.syncSelection();
                        this.refreshIcons();
                    });

                    this.refreshIcons();
                },

                selectSo(so) {
                    this.selectedSo = so;
                    this.$nextTick(() => {
                        this.refreshIcons();
                        const el = document.getElementById('detailSection');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                },

                openReturnModal() {
                    this.returnModalOpen = true;
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                addItemRow() {
                    this.items.push({
                        product_id: '',
                        searchText: '',
                        dropdownOpen: false,
                        tracking_method: '',
                        unit_price: 0,
                        default_price: 0,
                        quantity: 1,
                        iccid_mode: 'SELECT',
                        selected_iccids: [],
                        iccid_text: ''
                    });
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                removeItemRow(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },

                onWarehouseChange() {
                    this.items.forEach(row => {
                        row.product_id = '';
                        row.searchText = '';
                        row.dropdownOpen = false;
                        row.tracking_method = '';
                        row.unit_price = 0;
                        row.default_price = 0;
                        row.selected_iccids = [];
                        row.iccid_text = '';
                    });
                },

                onSalesChange() {
                    // Ketika sales dipilih, jika belum memilih gudang atau ingin default, 
                    // set gudang kanvas milik sales tersebut jika ada di daftar wewenang user,
                    // tapi user TETAP DAPAT mengganti/memilih gudang lain dari dropdown
                    if (this.selectedSalesId && !this.selectedWarehouseId) {
                        const sales = this.salesList.find(s => s.id == this.selectedSalesId);
                        if (sales && sales.warehouse_id) {
                            const matchedWh = this.warehouses.find(w => w.id == sales.warehouse_id);
                            if (matchedWh) {
                                this.selectedWarehouseId = matchedWh.id;
                                this.warehouseSearchText = `[${matchedWh.type}] ${matchedWh.name}`;
                                this.onWarehouseChange();
                            }
                        }
                    }

                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                async onCustomerChange() {
                    if (!this.selectedCustomerId) {
                        this.creditInfo = null;
                        return;
                    }
                    try {
                        const res = await fetch(`{{ url('sales/customer-credit') }}/${this.selectedCustomerId}`);
                        if (res.ok) {
                            this.creditInfo = await res.json();
                            this.$nextTick(() => {
                                lucide.createIcons();
                            });
                        }
                    } catch (e) {
                        console.error('Failed to load customer credit info:', e);
                    }
                },

                getAvailableProductsInWarehouse() {
                    if (!this.selectedWarehouseId) return [];
                    const warehouseBalances = this.stockBalances.filter(b => b.warehouse_id == this.selectedWarehouseId && b.quantity > 0);
                    const prodIds = warehouseBalances.map(b => b.product_id);
                    return this.products.filter(p => prodIds.includes(p.id));
                },

                filterProductsForRow(searchText) {
                    const list = this.getAvailableProductsInWarehouse();
                    if (!searchText || !searchText.trim()) return list;
                    const q = searchText.toLowerCase().trim();
                    return list.filter(p => 
                        (p.name && p.name.toLowerCase().includes(q)) || 
                        (p.sku && p.sku.toLowerCase().includes(q)) ||
                        (p.type && p.type.toLowerCase().includes(q))
                    );
                },

                selectProductForRow(index, prod) {
                    const row = this.items[index];
                    row.product_id = prod.id;
                    row.searchText = `[${prod.type}] ${prod.name} (Stok: ${this.getAvailableStock(prod.id)})`;
                    row.dropdownOpen = false;
                    row.tracking_method = prod.tracking_method;
                    const price = parseFloat(prod.selling_price) || 0;
                    row.unit_price = price;
                    row.default_price = price;
                    row.selected_iccids = [];
                    row.iccid_text = '';
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                clearProductRow(index) {
                    const row = this.items[index];
                    row.product_id = '';
                    row.searchText = '';
                    row.dropdownOpen = false;
                    row.tracking_method = '';
                    row.unit_price = 0;
                    row.default_price = 0;
                    row.selected_iccids = [];
                    row.iccid_text = '';
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                getAvailableStock(productId) {
                    if (!this.selectedWarehouseId || !productId) return 0;
                    const found = this.stockBalances.find(b => b.warehouse_id == this.selectedWarehouseId && b.product_id == productId);
                    return found ? parseInt(found.quantity) : 0;
                },

                getIccidsForProduct(productId) {
                    if (!this.selectedWarehouseId || !productId) return [];
                    return this.availableIccids.filter(u => u.warehouse_id == this.selectedWarehouseId && u.product_id == productId);
                },

                selectAllIccids(index) {
                    const row = this.items[index];
                    const list = this.getIccidsForProduct(row.product_id);
                    row.selected_iccids = list.map(u => u.iccid_number);
                },

                getIccidCount(row) {
                    if (row.iccid_mode === 'SELECT') {
                        return row.selected_iccids ? row.selected_iccids.length : 0;
                    } else if (row.iccid_mode === 'PASTE') {
                        return row.iccid_text ? row.iccid_text.split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean).length : 0;
                    }
                    return 0;
                },

                getRowSubtotal(row) {
                    const price = parseFloat(row.unit_price) || 0;
                    const qty = (this.iccidEnabled && row.tracking_method === 'ICCID') ? this.getIccidCount(row) : (parseInt(row.quantity) || 0);
                    return price * qty;
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
