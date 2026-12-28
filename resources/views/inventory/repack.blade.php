<x-app-layout>
    <x-slot name="title">Repack Out & Repack In (RO - RI)</x-slot>
    <x-slot name="headerTitle">Repack Out & Repack In (RO - RI)</x-slot>
    <x-slot name="badge">DocType: RPKOUT & RPKIN</x-slot>

    <div x-data="repackApp()" x-init="initData()">
        
        <!-- Flash Alert -->
        <x-alert />

        <!-- Top Action & Navigation Tabs -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Konversi & Pengemasan Ulang (Repack)</span>
                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">PT WAHANA PUTRA YUDHA</span>
                </h2>
                <p class="text-xs text-slate-500">Operasional Repack Resmi PT Wahana Putra Yudha: Penggabungan 2 komponen bahan (Fisik 0K + Saldo Bulk) menjadi 1 produk baru bernilai setara</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('reports.index', ['type' => 'REPACK']) }}" 
                   class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all shrink-0">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-amber-600"></i>
                    <span>Rekap Repack (Excel/PDF)</span>
                </a>

                <!-- Tab Switcher with Distinct Active Colors -->
                <div class="flex items-center gap-2 bg-slate-200/70 p-1 rounded-2xl shrink-0">
                    <button type="button" 
                            @click="activeTab = 'RO'"
                            class="px-4 py-2 rounded-xl text-xs font-extrabold flex items-center gap-2 transition-all shadow-xs"
                            :class="activeTab === 'RO' ? 'bg-amber-500 text-white shadow-md' : 'text-slate-600 hover:text-slate-900'">
                        <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                        <span>1. Repack Out (RO)</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/20">{{ count($roList) }}</span>
                    </button>

                    <button type="button" 
                            @click="activeTab = 'RI'"
                            class="px-4 py-2 rounded-xl text-xs font-extrabold flex items-center gap-2 transition-all shadow-xs"
                            :class="activeTab === 'RI' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:text-slate-900'">
                        <i data-lucide="arrow-down-left" class="w-4 h-4"></i>
                        <span>2. Repack In (RI)</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/20">{{ count($riList) }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 1: REPACK OUT (RO / RPKOUT)                -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'RO'" x-cloak>
            
            <div class="mb-4 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-100 text-amber-800 border border-amber-300">
                        DocType: RPKOUT
                    </span>
                    <span class="text-xs text-slate-500">Keluarkan 2 SKU komponen pembentuk dari stok gudang</span>
                </div>

                @canany(['stock_opname.create', 'stock_movement.create'])
                <button type="button" 
                        @click="createRoOpen = !createRoOpen" 
                        class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm transition-all active:scale-95">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-amber-400"></i>
                    <span x-text="createRoOpen ? 'Tutup Form' : '+ Buat RO Baru (RPKOUT)'"></span>
                </button>
                @endcanany
            </div>

            <!-- FORM BUAT RO BARU (2 KOMPONEN) -->
            <div x-show="createRoOpen" x-cloak x-transition class="mb-6 bg-white rounded-2xl border-2 border-amber-500/40 p-5 shadow-lg">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="boxes" class="w-4 h-4 text-amber-600"></i>
                        <span>Formulir Pengeluaran Bahan Repack (RO - RPKOUT)</span>
                    </h3>
                    <button @click="createRoOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('inventory.repack.store-ro') }}" 
                      enctype="multipart/form-data"
                      @submit="isSubmittingRo = true"
                      data-loading-title="Memproses Repack Out (RO)"
                      data-loading-sub="{{ $iccidEnabled ? 'Mengurangi stok 2 komponen bahan & merilis dokumen RO...' : 'Mengurangi stok bahan baku & merilis dokumen RO...' }}"
                      data-doctype="RPKOUT">
                    @csrf

                    <!-- Header Form -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <!-- Searchable Lokasi Gudang Bahan -->
                        <div class="relative" @click.outside="roWhDropdownOpen = false">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Gudang Bahan <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="warehouse_id" :value="roWarehouseId" required>
                            <div class="relative flex items-center">
                                <input type="text"
                                       x-model="roWhSearchText"
                                       @focus="roWhDropdownOpen = true"
                                       @click="roWhDropdownOpen = true"
                                       @input="roWhDropdownOpen = true; if (!roWhSearchText) { roWarehouseId = ''; onRoWarehouseChange(); }"
                                       placeholder="Ketik nama / tipe gudang..."
                                       autocomplete="off"
                                       class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-8 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500">
                                <button type="button"
                                        x-show="roWarehouseId || roWhSearchText"
                                        @click="clearRoWarehouse()"
                                        class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                        title="Ganti gudang">
                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button"
                                        x-show="!roWarehouseId && !roWhSearchText"
                                        @click="roWhDropdownOpen = !roWhDropdownOpen"
                                        class="absolute right-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                            <div x-show="roWhDropdownOpen"
                                 x-cloak
                                 class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl divide-y divide-slate-100">
                                <template x-for="(wh, wIdx) in filteredRoWarehouses" :key="'ro-wh-' + wh.id + '-' + wIdx">
                                    <button type="button"
                                            @click="selectRoWarehouse(wh)"
                                            class="w-full text-left px-3 py-2 hover:bg-amber-50 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                            :class="String(roWarehouseId) === String(wh.id) ? 'bg-amber-50/70' : ''">
                                        <span class="font-bold text-slate-900 text-xs truncate" x-text="wh.name"></span>
                                        <span class="shrink-0 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-600" x-text="wh.type"></span>
                                    </button>
                                </template>
                                <div x-show="filteredRoWarehouses.length === 0" class="px-3 py-3 text-center text-slate-400 text-xs">
                                    Gudang tidak ditemukan.
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Transaksi</label>
                            <input type="date" name="repack_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Notes</label>
                            <input type="text" name="notes" value="Repack Komponen Bahan Baru" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                        </div>
                    </div>

                    <!-- 2 KOMPONEN BAHAN REPACK -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                        
                        <!-- KOMPONEN 1: BAHAN UTAMA / FISIK (ICCID / QUANTITY) -->
                        <div class="border-2 border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <div class="flex items-center justify-between pb-2 mb-3 border-b border-slate-200">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-5 h-5 rounded-full bg-amber-500 text-white font-mono font-bold text-[11px] flex items-center justify-center">1</span>
                                    <span class="text-xs font-extrabold text-slate-800">Komponen 1 (Produk / Bahan Fisik)</span>
                                </div>
                                @if($iccidEnabled)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-purple-100 text-purple-700">Tracking: ICCID</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-200 text-slate-700">Tracking: QUANTITY</span>
                                @endif
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Produk Bahan</label>
                                    <input type="hidden" name="comp1_product_id" :value="comp1Id" required>
                                    <div class="relative" @click.outside="comp1DropdownOpen = false">
                                        <div class="relative flex items-center">
                                            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none"></i>
                                            <input type="text"
                                                   x-model="comp1SearchText"
                                                   :disabled="!roWarehouseId"
                                                   @focus="if (roWarehouseId) comp1DropdownOpen = true"
                                                   @input="if (roWarehouseId) { comp1DropdownOpen = true; if (comp1Id) { comp1Id = ''; comp1Cost = 0; comp1SelectedIccids = []; } }"
                                                   :placeholder="roWarehouseId ? (comp1Options.length > 0 ? 'Ketik cari SKU atau nama produk bahan...' : 'Tidak ada stok produk di gudang ini') : 'Pilih Lokasi Gudang Bahan dahulu'"
                                                   autocomplete="off"
                                                   class="w-full text-xs font-bold text-slate-800 bg-white border border-slate-200 rounded-lg pl-8 pr-7 py-1.5 focus:outline-none focus:border-amber-500 disabled:bg-slate-100 disabled:text-slate-400">
                                            <button type="button"
                                                    x-show="comp1Id || comp1SearchText"
                                                    x-cloak
                                                    @click="clearComp1()"
                                                    class="absolute right-2 text-slate-400 hover:text-rose-600 cursor-pointer"
                                                    title="Ganti produk">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>

                                        <div x-show="comp1DropdownOpen && roWarehouseId"
                                             x-cloak
                                             class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                            <template x-for="rp in filteredComp1Options" :key="rp.id">
                                                <button type="button"
                                                        @click="selectComp1(rp)"
                                                        :class="String(comp1Id) === String(rp.id) ? 'bg-amber-50' : 'hover:bg-slate-50'"
                                                        class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-bold text-slate-900 truncate" x-text="rp.name"></div>
                                                        <div class="text-[10px] font-mono text-slate-500" x-text="rp.sku"></div>
                                                    </div>
                                                    <span class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                                          x-text="'Stok: ' + rp.available_qty.toLocaleString('id-ID')"></span>
                                                </button>
                                            </template>
                                            <template x-if="filteredComp1Options.length === 0">
                                                <div class="px-3 py-3 text-center text-xs text-slate-400 italic">
                                                    Tidak ada produk bahan yang cocok di gudang ini.
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between text-xs font-mono">
                                    <span class="text-slate-500">Harga Modal Satuan:</span>
                                    <span class="font-bold text-slate-800">Rp <span x-text="comp1Cost.toLocaleString('id-ID')"></span></span>
                                </div>

                                @if($iccidEnabled)
                                    <!-- Input ICCID -->
                                    <div class="pt-2 border-t border-slate-200">
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="text-[11px] font-bold text-slate-700">Metode Serial ICCID:</label>
                                            <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-100 text-[10px] font-bold">
                                                <button type="button" @click="comp1IccidMode = 'SELECT'" :class="comp1IccidMode === 'SELECT' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500'" class="px-2 py-0.5 rounded-md">Pilih Stok</button>
                                                <button type="button" @click="comp1IccidMode = 'PASTE'" :class="comp1IccidMode === 'PASTE' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500'" class="px-2 py-0.5 rounded-md">Paste Teks</button>
                                                <button type="button" @click="comp1IccidMode = 'UPLOAD'" :class="comp1IccidMode === 'UPLOAD' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500'" class="px-2 py-0.5 rounded-md">Upload CSV</button>
                                            </div>
                                        </div>

                                        <input type="hidden" name="comp1_iccid_mode" :value="comp1IccidMode">

                                        <!-- Mode Select -->
                                        <div x-show="comp1IccidMode === 'SELECT'">
                                            <div class="flex items-center justify-between text-[11px] mb-1">
                                                <span class="text-slate-500">Centang unit di gudang asal:</span>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" @click="selectAllComp1Iccids()" class="text-amber-600 font-bold hover:underline">Pilih Semua</button>
                                                    <span>&bull;</span>
                                                    <button type="button" @click="comp1SelectedIccids = []" class="text-slate-400 font-bold hover:underline">Reset</button>
                                                </div>
                                            </div>
                                            <div class="max-h-32 overflow-y-auto border border-slate-200 rounded-lg p-2 grid grid-cols-2 gap-1.5 bg-white">
                                                <template x-for="iccid in getComp1AvailableIccids()" :key="iccid.id">
                                                    <label class="flex items-center gap-1.5 text-[10px] font-mono bg-slate-50 p-1 rounded border border-slate-200 cursor-pointer hover:bg-amber-50">
                                                        <input type="checkbox" 
                                                               name="comp1_selected_iccids[]" 
                                                               :value="iccid.iccid_number"
                                                               x-model="comp1SelectedIccids"
                                                               class="rounded text-amber-600 focus:ring-amber-500 w-3.5 h-3.5">
                                                        <span x-text="iccid.iccid_number" class="truncate"></span>
                                                    </label>
                                                </template>
                                                <template x-if="getComp1AvailableIccids().length === 0">
                                                    <div class="col-span-full py-2 text-center text-slate-400 text-xs">
                                                        Tidak ada ICCID berstatus AVAILABLE di gudang ini.
                                                    </div>
                                                </template>
                                            </div>
                                        </div>

                                        <!-- Mode Paste -->
                                        <div x-show="comp1IccidMode === 'PASTE'">
                                            <textarea name="comp1_iccid_text" 
                                                      x-model="comp1IccidText" 
                                                      rows="3" 
                                                      placeholder="Paste serial ICCID disini (1 serial per baris)..." 
                                                      class="w-full text-xs font-mono bg-white border border-slate-200 rounded-lg p-2 focus:outline-none"></textarea>
                                        </div>

                                        <!-- Mode Upload -->
                                        <div x-show="comp1IccidMode === 'UPLOAD'">
                                            <input type="file" name="comp1_iccid_file" accept=".csv,.txt" class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-amber-50 file:text-amber-700">
                                            <div class="mt-1 text-[10px]">
                                                <a href="{{ route('inventory.repack.download-template') }}" class="text-amber-600 hover:underline font-bold">Download Template CSV</a>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <!-- Input Kuantitas Fisik Biasa jika ICCID mati -->
                                    <div class="pt-2 border-t border-slate-200">
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah Fisik yang Digunakan (Qty Pcs) <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <input type="number" 
                                                   name="comp1_quantity" 
                                                   x-model.number="comp1ManualQty" 
                                                   min="1" 
                                                   required 
                                                   placeholder="Contoh: 100" 
                                                   class="w-full text-xs font-mono font-bold text-slate-800 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                                            <span class="absolute right-3 top-1.5 text-[10px] font-bold text-slate-400">PCS</span>
                                        </div>
                                        <template x-if="roWarehouseId && comp1Id">
                                            <span class="text-[10px] text-slate-400 block mt-1">Stok fisik tersedia di gudang: <strong class="text-emerald-600 font-mono" x-text="getComp1Stock().toLocaleString('id-ID') + ' pcs'"></strong></span>
                                        </template>
                                    </div>
                                @endif

                                <div class="mt-2 flex items-center justify-between text-xs font-bold pt-2 border-t border-slate-200">
                                    <span class="text-slate-600">Total Kuantitas Komponen 1:</span>
                                    <span class="font-mono text-purple-700 font-extrabold"><span x-text="comp1Qty"></span> pcs</span>
                                </div>
                                <div class="flex items-center justify-between text-xs font-bold mt-1">
                                    <span class="text-slate-600">Subtotal Komponen 1:</span>
                                    <span class="font-mono text-slate-900">Rp <span x-text="(comp1Qty * comp1Cost).toLocaleString('id-ID')"></span></span>
                                </div>
                            </div>
                        </div>

                        <!-- KOMPONEN 2: BAHAN SALDO BULK (QUANTITY) -->
                        <div class="border-2 border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <div class="flex items-center justify-between pb-2 mb-3 border-b border-slate-200">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-5 h-5 rounded-full bg-amber-500 text-white font-mono font-bold text-[11px] flex items-center justify-center">2</span>
                                    <span class="text-xs font-extrabold text-slate-800">Komponen Saldo (NGRS Bulk)</span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-blue-100 text-blue-700">Tracking: QUANTITY</span>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Produk Saldo Bulk</label>
                                    <input type="hidden" name="comp2_product_id" :value="comp2Id" required>
                                    <div class="relative" @click.outside="comp2DropdownOpen = false">
                                        <div class="relative flex items-center">
                                            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none"></i>
                                            <input type="text"
                                                   x-model="comp2SearchText"
                                                   :disabled="!roWarehouseId"
                                                   @focus="if (roWarehouseId) comp2DropdownOpen = true"
                                                   @input="if (roWarehouseId) { comp2DropdownOpen = true; if (comp2Id) { comp2Id = ''; comp2Cost = 0; } }"
                                                   :placeholder="roWarehouseId ? (comp2Options.length > 0 ? 'Ketik cari SKU atau nama NGRS Bulk...' : 'Tidak ada stok Bulk/Saldo di gudang ini') : 'Pilih Lokasi Gudang Bahan dahulu'"
                                                   autocomplete="off"
                                                   class="w-full text-xs font-bold text-slate-800 bg-white border border-slate-200 rounded-lg pl-8 pr-7 py-1.5 focus:outline-none focus:border-amber-500 disabled:bg-slate-100 disabled:text-slate-400">
                                            <button type="button"
                                                    x-show="comp2Id || comp2SearchText"
                                                    x-cloak
                                                    @click="clearComp2()"
                                                    class="absolute right-2 text-slate-400 hover:text-rose-600 cursor-pointer"
                                                    title="Ganti produk">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>

                                        <div x-show="comp2DropdownOpen && roWarehouseId"
                                             x-cloak
                                             class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                            <template x-for="bp in filteredComp2Options" :key="bp.id">
                                                <button type="button"
                                                        @click="selectComp2(bp)"
                                                        :class="String(comp2Id) === String(bp.id) ? 'bg-amber-50' : 'hover:bg-slate-50'"
                                                        class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-bold text-slate-900 truncate" x-text="bp.name"></div>
                                                        <div class="text-[10px] font-mono text-slate-500" x-text="bp.sku"></div>
                                                    </div>
                                                    <span class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                                          x-text="'Stok: ' + bp.available_qty.toLocaleString('id-ID')"></span>
                                                </button>
                                            </template>
                                            <template x-if="filteredComp2Options.length === 0">
                                                <div class="px-3 py-3 text-center text-xs text-slate-400 italic">
                                                    Tidak ada produk Bulk/Saldo yang cocok di gudang ini.
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between text-xs font-mono">
                                    <span class="text-slate-500">Harga Modal / Saldo:</span>
                                    <span class="font-bold text-slate-800">Rp <span x-text="comp2Cost.toLocaleString('id-ID')"></span></span>
                                </div>

                                <div class="flex items-center justify-between text-xs font-mono">
                                    <span class="text-slate-500">Stok Saldo Tersedia:</span>
                                    <span class="font-bold text-emerald-700"><span x-text="getComp2AvailableStock()"></span> saldo</span>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Jumlah Saldo yang Dihabiskan (Qty)</label>
                                    <input type="number" 
                                           name="comp2_quantity" 
                                           x-model.number="comp2Qty" 
                                           min="1" 
                                           required 
                                           placeholder="Contoh: 14900"
                                           class="w-full text-xs font-mono font-bold text-center bg-white border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                </div>

                                <div class="pt-4 border-t border-slate-200">
                                    <div class="flex items-center justify-between text-xs font-bold">
                                        <span class="text-slate-600">Subtotal Komponen 2:</span>
                                        <span class="font-mono text-slate-900">Rp <span x-text="(comp2Qty * comp2Cost).toLocaleString('id-ID')"></span></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- TOTAL NILAI RO STRIP -->
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <i data-lucide="calculator" class="w-5 h-5 text-amber-700"></i>
                            <div>
                                <span class="text-xs font-bold text-slate-700">Total Nilai RO (Repack Out):</span>
                                <div class="text-lg font-extrabold text-amber-900 font-mono">
                                    Rp <span x-text="totalRoAmount.toLocaleString('id-ID')"></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="createRoOpen = false" class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 font-bold rounded-xl text-xs border border-slate-200">
                                Batal
                            </button>
                            <button type="submit" 
                                    :disabled="isSubmittingRo"
                                    :class="isSubmittingRo ? 'opacity-50 cursor-not-allowed bg-amber-400' : 'bg-amber-600 hover:bg-amber-700'"
                                    class="px-5 py-2.5 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm transition-all active:scale-95 cursor-pointer">
                                <i x-show="!isSubmittingRo" data-lucide="check" class="w-4 h-4"></i>
                                <span x-show="isSubmittingRo" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                <span x-text="isSubmittingRo ? 'Memproses RO...' : 'Simpan & Rilis RO (RPKOUT)'"></span>
                            </button>
                        </div>
                    </div>

                </form>
            </div>

            <!-- TABEL MASTER REPACK OUT (RO) -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
                <div class="p-4 border-b border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h4 class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">Histori Dokumen Repack Out (RO)</h4>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200 text-slate-700">{{ count($roList) }} Transaksi</span>
                    </div>
                    <x-search-input model="searchRo" placeholder="Cari No. RO, Gudang, Catatan, Status..." width="w-full sm:w-72" />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">No. Dokumen RO</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Gudang</th>
                                <th class="py-3 px-4">Catatan</th>
                                <th class="py-3 px-4 text-center">Komponen Keluar</th>
                                <th class="py-3 px-4 text-right">Total Nilai RO</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($roList as $ro)
                                <tr x-show="matchRepackSearch(searchRo, @js(($ro->doc_number ?? '') . ' ' . ($ro->warehouse_name ?? '') . ' ' . ($ro->notes ?? '') . ' ' . ($ro->status ?? '')))"
                                    @click="selectRo({{ json_encode($ro) }})" 
                                    class="cursor-pointer transition-colors"
                                    :class="selectedRo && selectedRo.id === {{ $ro->id }} ? 'bg-amber-50/80 border-l-4 border-amber-500' : 'hover:bg-slate-50/70'">
                                    
                                    <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-600 text-white font-mono font-bold">RO</span>
                                            <span>{{ $ro->doc_number }}</span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-600">
                                        {{ date('d M Y', strtotime($ro->repack_date)) }}
                                    </td>

                                    <td class="py-3.5 px-4 font-bold text-slate-800">
                                        {{ $ro->warehouse_name }}
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-600 max-w-[170px]">
                                        @if(!empty($ro->notes))
                                            <span class="text-[11px] font-medium text-slate-700 block truncate" title="{{ $ro->notes }}">
                                                {{ $ro->notes }}
                                            </span>
                                        @else
                                            <span class="text-slate-400 font-mono text-xs">-</span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                            {{ count($ro->items) }} Komponen
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-4 text-right font-mono font-extrabold text-slate-900">
                                        Rp {{ number_format($ro->total_amount, 0, ',', '.') }}
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        @if($ro->status === 'VOID')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                                VOID
                                            </span>
                                        @elseif($ro->status === 'OPEN')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 animate-pulse">
                                                OPEN (Siap RI)
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                COMPLETED
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" 
                                                    class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all flex items-center gap-1 shadow-xs"
                                                    :class="selectedRo && selectedRo.id === {{ $ro->id }} ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600'">
                                                <span x-text="selectedRo && selectedRo.id === {{ $ro->id }} ? 'Aktif' : 'Detail'"></span>
                                                <i data-lucide="chevron-down" class="w-3 h-3 transition-transform" :class="selectedRo && selectedRo.id === {{ $ro->id }} ? 'rotate-180 text-white' : ''"></i>
                                            </button>
                                            @canany(['stock_opname.create', 'stock_movement.create'])
                                            @if($ro->status === 'OPEN')
                                                <button type="button"
                                                        @click.stop="openVoidModal({{ $ro->id }}, '{{ $ro->doc_number }}', 'RO', '{{ addslashes($ro->warehouse_name) }}')"
                                                        class="px-2 py-1 rounded-lg text-[11px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer"
                                                        title="Void RO & kembalikan stok bahan">
                                                    Void
                                                </button>
                                            @elseif($ro->status === 'COMPLETED')
                                                <button type="button"
                                                        @click.stop="activeTab = 'RI'"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-bold bg-slate-100 hover:bg-slate-200 text-slate-500 border border-slate-200 transition cursor-pointer"
                                                        title="RO sudah di-RI. Klik untuk buka tab Repack In dan Void RI terlebih dahulu.">
                                                    Void via RI
                                                </button>
                                            @endif
                                            @endcanany
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">
                                        Belum ada dokumen Repack Out (RO). Klik "+ Buat RO Baru" untuk memulai.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- INLINE DETAIL PANEL RO -->
            <div x-show="selectedRo" x-cloak class="scroll-mt-4" id="roDetailSection">
                <div class="rounded-2xl border-2 border-slate-300 shadow-lg overflow-hidden bg-white mb-8">
                    <div class="bg-slate-900 text-white px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold bg-amber-500 text-white">
                                DETAIL RO (RPKOUT)
                            </span>
                            <h4 class="text-base font-extrabold text-white tracking-tight" x-text="selectedRo ? selectedRo.doc_number : ''"></h4>
                        </div>
                        <div class="flex items-center gap-3 text-xs">
                            <span class="text-slate-400">Gudang: <strong class="text-white" x-text="selectedRo ? selectedRo.warehouse_name : ''"></strong></span>
                            <span class="font-mono font-bold text-amber-400">Total: Rp <span x-text="selectedRo ? Number(selectedRo.total_amount).toLocaleString('id-ID') : '0'"></span></span>
                        </div>
                    </div>

                    <div class="p-6">
                        <template x-if="selectedRo && selectedRo.notes">
                            <div class="mb-4 px-4 py-2.5 bg-amber-50/70 border border-amber-200/80 rounded-xl flex items-start gap-2.5">
                                <i data-lucide="file-text" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                                <div>
                                    <span class="text-[11px] font-bold text-amber-900 block">Catatan Repack Out:</span>
                                    <span class="text-xs text-slate-700 font-medium" x-text="selectedRo.notes"></span>
                                </div>
                            </div>
                        </template>

                        <h5 class="text-xs font-bold text-slate-700 uppercase mb-2">2 Komponen Bahan yang Dikeluarkan dari Gudang:</h5>
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white mb-4">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                    <tr>
                                        <th class="py-2.5 px-4">Komponen</th>
                                        <th class="py-2.5 px-4">Tipe & Tracking</th>
                                        <th class="py-2.5 px-4 text-center">Kuantitas</th>
                                        <th class="py-2.5 px-4 text-right">Harga Modal</th>
                                        <th class="py-2.5 px-4 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium">
                                    <template x-for="(item, idx) in (selectedRo ? selectedRo.items : [])" :key="idx">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="py-3 px-4 font-bold text-slate-900">
                                                <span class="font-mono text-[10px] text-slate-400 block" x-text="item.sku"></span>
                                                <span x-text="item.product_name"></span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold"
                                                      :class="(!iccidEnabled || item.tracking_method !== 'ICCID') ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'"
                                                      x-text="!iccidEnabled ? 'QUANTITY' : item.tracking_method">
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 text-center font-mono font-bold text-slate-800">
                                                <span x-text="item.quantity.toLocaleString('id-ID')"></span>
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono text-slate-600">
                                                Rp <span x-text="Number(item.unit_cost).toLocaleString('id-ID')"></span>
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono font-extrabold text-slate-900">
                                                Rp <span x-text="Number(item.subtotal).toLocaleString('id-ID')"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Accordion ICCID jika ada -->
                        <template x-if="iccidEnabled && selectedRo && selectedRo.iccids && selectedRo.iccids.length > 0">
                            <div class="p-3.5 rounded-xl bg-purple-50/60 border border-purple-200">
                                <span class="text-xs font-bold text-purple-900 block mb-2">
                                    Daftar ICCID Komponen Fisik yang Dikeluarkan (<span x-text="selectedRo.iccids.length"></span> unit):
                                </span>
                                <div class="max-h-32 overflow-y-auto grid grid-cols-2 sm:grid-cols-4 gap-1 bg-white p-2 rounded-lg border border-purple-100">
                                    <template x-for="iccid in selectedRo.iccids" :key="iccid">
                                        <span class="text-[10px] font-mono font-semibold text-purple-800 bg-purple-50 px-1.5 py-0.5 rounded truncate" x-text="iccid"></span>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================== -->
        <!-- TAB 2: REPACK IN (RI / RPKIN)                  -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'RI'" x-cloak>
            
            <div class="mb-4 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-100 text-indigo-800 border border-indigo-300">
                        DocType: RPKIN
                    </span>
                    <span class="text-xs text-slate-500">Pemasukan 1 SKU produk hasil repack ke gudang (Nilai konversi sama dengan RO)</span>
                </div>

                @canany(['stock_opname.create', 'stock_movement.create'])
                <button type="button" 
                        @click="createRiOpen = !createRiOpen" 
                        class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm transition-all active:scale-95">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-indigo-400"></i>
                    <span x-text="createRiOpen ? 'Tutup Form' : '+ Buat RI Baru (RPKIN)'"></span>
                </button>
                @endcanany
            </div>

            <!-- FORM BUAT RI BARU (MENGAMBIL DATA RO OPEN) -->
            <div x-show="createRiOpen" x-cloak x-transition class="mb-6 bg-white rounded-2xl border-2 border-indigo-500/40 p-5 shadow-lg">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="package-plus" class="w-4 h-4 text-indigo-600"></i>
                        <span>Formulir Pemasukan Hasil Repack (RI - RPKIN)</span>
                    </h3>
                    <button @click="createRiOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('inventory.repack.store-ri') }}" 
                      @submit="isSubmittingRi = true"
                      data-loading-title="Memproses Repack In"
                      data-loading-sub="{{ $iccidEnabled ? 'Memasukkan produk hasil repack & update serial ICCID...' : 'Memasukkan produk hasil repack & menambah stok gudang...' }}"
                      data-doctype="RPKIN">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Dokumen RO Referensi <span class="text-rose-500">*</span></label>
                            <select name="ref_ro_doc_number" 
                                    x-model="selectedRoDocNumber" 
                                    @change="onSelectedRoDocChange()"
                                    required 
                                    class="w-full text-xs font-bold text-indigo-900 bg-indigo-50/70 border border-indigo-200 rounded-xl px-3 py-2 focus:outline-none">
                                <option value="">-- Pilih Dokumen RO yang Siap di-Repack --</option>
                                @foreach($openRoList as $openRo)
                                    <option value="{{ $openRo->doc_number }}">
                                        {{ $openRo->doc_number }} (Rp {{ number_format($openRo->total_amount, 0, ',', '.') }}) - {{ $openRo->warehouse_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pemasukan <span class="text-rose-500">*</span></label>
                            <input type="date" name="repack_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Notes</label>
                            <input type="text" name="notes" placeholder="Catatan repack in" value="Repack In Produk Jadi" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                        </div>
                    </div>

                    <!-- PREVIEW NILAI & KUANTITAS REPACK + DAFTAR MULTI-ITEM HASIL RI -->
                    <template x-if="currentRoObj">
                        <div class="mb-5 space-y-4">
                            <!-- Ringkasan Target Qty & Modal dari RO -->
                            <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200">
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                    <div>
                                        <span class="text-slate-500 block text-[11px]">Target Qty RO:</span>
                                        <span class="text-sm font-extrabold font-mono text-indigo-950" x-text="getRoOutputQty().toLocaleString('id-ID') + ' pcs'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block text-[11px]">Total Qty Diinput:</span>
                                        <span class="text-sm font-extrabold font-mono"
                                              :class="riRemainingQty === 0 ? 'text-emerald-700' : (riRemainingQty < 0 ? 'text-rose-600' : 'text-amber-700')"
                                              x-text="riTotalInputQty.toLocaleString('id-ID') + ' pcs'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block text-[11px]">Sisa Belum Dialokasikan:</span>
                                        <span class="text-sm font-extrabold font-mono"
                                              :class="riRemainingQty === 0 ? 'text-emerald-700' : (riRemainingQty < 0 ? 'text-rose-600' : 'text-amber-700')"
                                              x-text="(riRemainingQty === 0 ? '0 pcs (Pas)' : (riRemainingQty > 0 ? riRemainingQty.toLocaleString('id-ID') + ' pcs' : 'Kelebihan ' + Math.abs(riRemainingQty).toLocaleString('id-ID') + ' pcs'))"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block text-[11px]">Modal Satuan / Total RO:</span>
                                        <span class="text-sm font-extrabold font-mono text-emerald-700"
                                              x-text="'Rp ' + Math.round(currentRoObj.total_amount / (getRoOutputQty() || 1)).toLocaleString('id-ID') + ' / pcs'"></span>
                                        <span class="text-[10px] text-slate-400 block font-mono" x-text="'Total: Rp ' + Number(currentRoObj.total_amount).toLocaleString('id-ID')"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Multi-Item Produk Hasil Repack -->
                            <div class="border border-slate-200 rounded-xl p-3.5 bg-slate-50/60">
                                <div class="flex items-center justify-between mb-2.5">
                                    <div>
                                        <span class="text-xs font-extrabold text-slate-800">Daftar Produk Hasil Repack (Multi-Item)</span>
                                        <span class="text-[10px] text-slate-500 block">Bisa masukkan 1 atau banyak item produk baru dari 1 RO. Total Qty harus sama dengan Target Qty RO.</span>
                                    </div>
                                    <button type="button"
                                            @click="addRiOutputRow()"
                                            class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold flex items-center gap-1 shadow-xs cursor-pointer shrink-0">
                                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                        <span>Tambah Item</span>
                                    </button>
                                </div>

                                <div class="space-y-2.5">
                                    <template x-for="(row, idx) in riOutputItems" :key="'ri-out-row-' + idx">
                                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-start bg-white border border-slate-200 rounded-xl p-2.5">
                                            <!-- Searchable Produk Hasil -->
                                            <div class="md:col-span-7 relative" @click.outside="row.dropdownOpen = false">
                                                <label class="block text-[10px] font-bold text-slate-500 mb-1" x-text="'Item Hasil #' + (idx + 1)"></label>
                                                <input type="hidden" :name="`items[${idx}][product_id]`" :value="row.product_id" required>
                                                <div class="relative flex items-center">
                                                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                                                    <input type="text"
                                                           x-model="row.searchText"
                                                           @focus="row.dropdownOpen = true"
                                                           @input="row.dropdownOpen = true; if (row.product_id) row.product_id = '';"
                                                           placeholder="Ketik cari SKU atau nama produk jadi..."
                                                           autocomplete="off"
                                                           class="w-full text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg pl-8 pr-7 py-2 focus:bg-white focus:outline-none focus:border-indigo-500">
                                                    <button type="button"
                                                            x-show="row.product_id || row.searchText"
                                                            x-cloak
                                                            @click="clearRiOutputRow(idx)"
                                                            class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                                            title="Ganti produk">
                                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </div>

                                                <div x-show="row.dropdownOpen"
                                                     x-cloak
                                                     class="absolute left-0 right-0 mt-1 max-h-52 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                                                    <template x-for="op in filterOutputProductsForRow(row.searchText)" :key="'op-' + idx + '-' + op.id">
                                                        <button type="button"
                                                                @click="selectRiOutputRow(idx, op)"
                                                                :class="String(row.product_id) === String(op.id) ? 'bg-indigo-50' : 'hover:bg-slate-50'"
                                                                class="w-full text-left px-3 py-2 transition-colors cursor-pointer">
                                                            <div class="text-xs font-bold text-slate-900 truncate" x-text="op.name"></div>
                                                            <div class="text-[10px] font-mono text-slate-500" x-text="op.sku + ' • ' + (op.type || '')"></div>
                                                        </button>
                                                    </template>
                                                    <template x-if="filterOutputProductsForRow(row.searchText).length === 0">
                                                        <div class="px-3 py-3 text-center text-xs text-slate-400 italic">
                                                            Produk hasil repack tidak ditemukan.
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>

                                            <!-- Qty -->
                                            <div class="md:col-span-3">
                                                <div class="flex items-center justify-between mb-1">
                                                    <label class="block text-[10px] font-bold text-slate-500">Qty (pcs) <span class="text-rose-500">*</span></label>
                                                    <button type="button"
                                                            x-show="riRemainingQty > 0"
                                                            @click="fillRemainingQty(idx)"
                                                            class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 underline cursor-pointer">
                                                        +Isi Sisa
                                                    </button>
                                                </div>
                                                <input type="number"
                                                       :name="`items[${idx}][quantity]`"
                                                       x-model.number="row.quantity"
                                                       min="1"
                                                       required
                                                       class="w-full text-xs font-mono font-extrabold text-right bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 focus:bg-white focus:outline-none focus:border-indigo-500">
                                            </div>

                                            <!-- Subtotal Estimasi + Hapus -->
                                            <div class="md:col-span-2 flex items-end justify-between gap-2 pt-4 md:pt-5">
                                                <div class="text-right flex-1">
                                                    <span class="text-[10px] text-slate-400 block">Nilai</span>
                                                    <span class="text-[11px] font-mono font-bold text-slate-700"
                                                          x-text="'Rp ' + Math.round((Number(row.quantity) || 0) * (currentRoObj.total_amount / (getRoOutputQty() || 1))).toLocaleString('id-ID')"></span>
                                                </div>
                                                <button type="button"
                                                        x-show="riOutputItems.length > 1"
                                                        @click="removeRiOutputRow(idx)"
                                                        class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 border border-rose-200 cursor-pointer shrink-0"
                                                        title="Hapus baris">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
                        <div class="text-[11px] font-bold" x-show="currentRoObj && riRemainingQty !== 0" x-cloak
                             :class="riRemainingQty < 0 ? 'text-rose-600' : 'text-amber-700'">
                            <span x-text="riRemainingQty > 0 ? 'Alokasikan sisa ' + riRemainingQty.toLocaleString('id-ID') + ' pcs lagi agar sama dengan Target Qty RO.' : 'Total Qty melebihi Target Qty RO sebesar ' + Math.abs(riRemainingQty).toLocaleString('id-ID') + ' pcs.'"></span>
                        </div>
                        <div class="flex items-center justify-end gap-2 ml-auto">
                            <button type="button" @click="createRiOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" 
                                    :disabled="isSubmittingRi || !currentRoObj || riRemainingQty !== 0 || hasInvalidRiRow"
                                    :class="(isSubmittingRi || !currentRoObj || riRemainingQty !== 0 || hasInvalidRiRow) ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'"
                                    class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm transition-all active:scale-95">
                            <template x-if="!isSubmittingRi">
                                <div class="flex items-center gap-1.5">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    <span>Simpan & Masukkan ke Stok (RPKIN)</span>
                                </div>
                            </template>
                            <template x-if="isSubmittingRi">
                                <div class="flex items-center gap-1.5">
                                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span>Memproses RI...</span>
                                </div>
                            </template>
                        </button>
                        </div>
                    </div>

                </form>
            </div>

            <!-- TABEL MASTER REPACK IN (RI) -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
                <div class="p-4 border-b border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h4 class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">Histori Dokumen Repack In (RI)</h4>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200 text-slate-700">{{ count($riList) }} Transaksi</span>
                    </div>
                    <x-search-input model="searchRi" placeholder="Cari No. RI, Ref RO, Gudang, Catatan..." width="w-full sm:w-72" />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">No. Dokumen RI</th>
                                <th class="py-3 px-4">Ref Dokumen RO</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Gudang</th>
                                <th class="py-3 px-4">Catatan</th>
                                <th class="py-3 px-4 text-center">Produk Hasil</th>
                                <th class="py-3 px-4 text-right">Total Nilai RI</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($riList as $ri)
                                <tr x-show="matchRepackSearch(searchRi, @js(($ri->doc_number ?? '') . ' ' . ($ri->ro_doc_number ?? '') . ' ' . ($ri->warehouse_name ?? '') . ' ' . ($ri->notes ?? '') . ' ' . ($ri->status ?? '')))"
                                    @click="selectRi({{ json_encode($ri) }})" 
                                    class="cursor-pointer transition-colors"
                                    :class="selectedRi && selectedRi.id === {{ $ri->id }} ? 'bg-indigo-50/80 border-l-4 border-indigo-600' : 'hover:bg-slate-50/70'">
                                    
                                    <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-indigo-600 text-white font-mono font-bold">RI</span>
                                            <span>{{ $ri->doc_number }}</span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 font-mono font-bold text-amber-700">
                                        {{ $ri->ref_doc_number }}
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-600">
                                        {{ date('d M Y', strtotime($ri->repack_date)) }}
                                    </td>

                                    <td class="py-3.5 px-4 font-bold text-slate-800">
                                        {{ $ri->warehouse_name }}
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-600 max-w-[170px]">
                                        @if(!empty($ri->notes))
                                            <span class="text-[11px] font-medium text-slate-700 block truncate" title="{{ $ri->notes }}">
                                                {{ $ri->notes }}
                                            </span>
                                        @else
                                            <span class="text-slate-400 font-mono text-xs">-</span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 text-center font-bold text-indigo-900">
                                        @php
                                            $riItemCount = is_array($ri->items ?? null) ? count($ri->items) : 0;
                                            $riTotalQty = collect($ri->items ?? [])->sum('quantity');
                                        @endphp
                                        @if($riItemCount === 1)
                                            {{ $ri->items[0]->product_name }} ({{ number_format($ri->items[0]->quantity) }} pcs)
                                        @elseif($riItemCount > 1)
                                            <span class="block">{{ $riItemCount }} Produk ({{ number_format($riTotalQty) }} pcs)</span>
                                            <span class="text-[10px] font-normal text-slate-500 block truncate max-w-[200px] mx-auto">
                                                {{ $ri->items[0]->product_name }} +{{ $riItemCount - 1 }} lainnya
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 text-right font-mono font-extrabold text-slate-900">
                                        Rp {{ number_format($ri->total_amount, 0, ',', '.') }}
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        @if($ri->status === 'VOID')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                                VOID
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                {{ $ri->status }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" 
                                                    class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all flex items-center gap-1 shadow-xs"
                                                    :class="selectedRi && selectedRi.id === {{ $ri->id }} ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'">
                                                <span x-text="selectedRi && selectedRi.id === {{ $ri->id }} ? 'Aktif' : 'Detail'"></span>
                                                <i data-lucide="chevron-down" class="w-3 h-3 transition-transform" :class="selectedRi && selectedRi.id === {{ $ri->id }} ? 'rotate-180 text-white' : ''"></i>
                                            </button>
                                            @canany(['stock_opname.create', 'stock_movement.create'])
                                            @if($ri->status !== 'VOID')
                                                <button type="button"
                                                        @click.stop="openVoidModal({{ $ri->id }}, '{{ $ri->doc_number }}', 'RI', '{{ addslashes($ri->warehouse_name) }}')"
                                                        class="px-2 py-1 rounded-lg text-[11px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer"
                                                        title="Void RI, tarik stok produk jadi & buka kembali RO">
                                                    Void
                                                </button>
                                            @endif
                                            @endcanany
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-slate-400">
                                        Belum ada dokumen Repack In (RI). Selesaikan proses Repack Out terlebih dahulu.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- INLINE DETAIL PANEL RI -->
            <div x-show="selectedRi" x-cloak class="scroll-mt-4" id="riDetailSection">
                <div class="rounded-2xl border-2 border-slate-300 shadow-lg overflow-hidden bg-white mb-8">
                    <div class="bg-slate-900 text-white px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold bg-indigo-500 text-white">
                                DETAIL RI (RPKIN)
                            </span>
                            <h4 class="text-base font-extrabold text-white tracking-tight" x-text="selectedRi ? selectedRi.doc_number : ''"></h4>
                        </div>
                        <div class="flex items-center gap-3 text-xs">
                            <span class="text-slate-400">Ref RO: <strong class="text-amber-400 font-mono" x-text="selectedRi ? selectedRi.ref_doc_number : ''"></strong></span>
                            <span class="font-mono font-bold text-emerald-400">Total Nilai Masuk: Rp <span x-text="selectedRi ? Number(selectedRi.total_amount).toLocaleString('id-ID') : '0'"></span></span>
                        </div>
                    </div>

                    <div class="p-6">
                        <template x-if="selectedRi && selectedRi.notes">
                            <div class="mb-4 px-4 py-2.5 bg-indigo-50/70 border border-indigo-200/80 rounded-xl flex items-start gap-2.5">
                                <i data-lucide="file-text" class="w-4 h-4 text-indigo-600 shrink-0 mt-0.5"></i>
                                <div>
                                    <span class="text-[11px] font-bold text-indigo-900 block">Catatan Repack In:</span>
                                    <span class="text-xs text-slate-700 font-medium" x-text="selectedRi.notes"></span>
                                </div>
                            </div>
                        </template>

                        <h5 class="text-xs font-bold text-slate-700 uppercase mb-2">Produk Hasil Repack yang Masuk ke Gudang:</h5>
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white mb-4">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                    <tr>
                                        <th class="py-2.5 px-4">Produk Hasil</th>
                                        <th class="py-2.5 px-4">Tipe & Tracking</th>
                                        <th class="py-2.5 px-4 text-center">Kuantitas Masuk</th>
                                        <th class="py-2.5 px-4 text-right">Harga Modal Satuan</th>
                                        <th class="py-2.5 px-4 text-right">Total Nilai RI</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium">
                                    <template x-for="(item, idx) in (selectedRi ? selectedRi.items : [])" :key="idx">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="py-3 px-4 font-bold text-slate-900">
                                                <span class="font-mono text-[10px] text-slate-400 block" x-text="item.sku"></span>
                                                <span x-text="item.product_name"></span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold"
                                                      :class="(!iccidEnabled || item.tracking_method !== 'ICCID') ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'"
                                                      x-text="!iccidEnabled ? 'QUANTITY' : item.tracking_method"></span>
                                            </td>
                                            <td class="py-3 px-4 text-center font-mono font-bold text-slate-800">
                                                <span x-text="item.quantity.toLocaleString('id-ID')"></span> pcs
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono text-emerald-700 font-bold">
                                                Rp <span x-text="Number(item.unit_cost).toLocaleString('id-ID')"></span>
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono font-extrabold text-slate-900">
                                                Rp <span x-text="Number(item.subtotal).toLocaleString('id-ID')"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Accordion ICCID yang kini dimiliki produk baru -->
                        <template x-if="iccidEnabled && selectedRi && selectedRi.iccids && selectedRi.iccids.length > 0">
                            <div class="p-3.5 rounded-xl bg-purple-50/60 border border-purple-200">
                                <span class="text-xs font-bold text-purple-900 block mb-2">
                                    Unit Serial ICCID Hasil Konversi (<span x-text="selectedRi.iccids.length"></span> unit):
                                </span>
                                <div class="max-h-32 overflow-y-auto grid grid-cols-2 sm:grid-cols-4 gap-1 bg-white p-2 rounded-lg border border-purple-100">
                                    <template x-for="iccid in selectedRi.iccids" :key="iccid">
                                        <span class="text-[10px] font-mono font-semibold text-purple-800 bg-purple-50 px-1.5 py-0.5 rounded truncate" x-text="iccid"></span>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

        </div>

        <!-- MODAL KONFIRMASI VOID REPACK (RO / RI) -->
        <template x-if="showVoidModal">
            <div @click.self="showVoidModal = false" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl" @click.stop>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200" x-text="'VOID ' + voidTarget.type"></span>
                            <h3 class="font-extrabold text-slate-900 text-sm" x-text="voidTarget.docNumber"></h3>
                        </div>
                        <button type="button" @click="showVoidModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>

                    <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs leading-relaxed">
                        <template x-if="voidTarget.type === 'RO'">
                            <p><strong>Perhatian:</strong> Void RO akan mengembalikan seluruh stok bahan mentah ke gudang <strong x-text="voidTarget.warehouseName"></strong> dan mengubah status RO menjadi <strong>VOID</strong>.</p>
                        </template>
                        <template x-if="voidTarget.type === 'RI'">
                            <p><strong>Perhatian:</strong> Void RI akan menarik kembali stok produk hasil repack dari gudang <strong x-text="voidTarget.warehouseName"></strong>, mengubah status RI menjadi <strong>VOID</strong>, dan membuka kembali dokumen RO referensi menjadi <strong>OPEN</strong>.</p>
                        </template>
                    </div>

                    <form :action="'{{ url('/inventory/repack/void') }}/' + voidTarget.id" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Void <span class="text-rose-500">*</span></label>
                            <input type="text"
                                   name="void_reason"
                                   x-model="voidReason"
                                   required
                                   maxlength="255"
                                   placeholder="Contoh: Salah input produk hasil / salah qty"
                                   class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:border-rose-400">
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="showVoidModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs cursor-pointer">
                                Konfirmasi Void
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

    </div>

    @push('scripts')
    <script>
        function repackApp() {
            return {
                activeTab: 'RO',
                searchRo: '',
                searchRi: '',
                matchRepackSearch(q, hay) {
                    const needle = String(q || '').trim().toLowerCase();
                    if (!needle) return true;
                    return String(hay || '').toLowerCase().includes(needle);
                },
                createRoOpen: false,
                createRiOpen: false,
                selectedRo: null,
                selectedRi: null,
                iccidEnabled: @json($iccidEnabled),
                isSubmittingRo: false,
                isSubmittingRi: false,
                comp1ManualQty: 0,

                // RO Form States
                allWarehouses: @json($warehouses ?? []),
                roWarehouseId: '',
                roWhSearchText: '',
                roWhDropdownOpen: false,

                get filteredRoWarehouses() {
                    const list = Array.isArray(this.allWarehouses) ? this.allWarehouses : Object.values(this.allWarehouses || {});
                    const q = String(this.roWhSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(w =>
                        String(w.name || '').toLowerCase().includes(q) ||
                        String(w.type || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectRoWarehouse(wh) {
                    this.roWarehouseId = String(wh.id);
                    this.roWhSearchText = `[${wh.type}] ${wh.name}`;
                    this.roWhDropdownOpen = false;
                    this.onRoWarehouseChange();
                },

                clearRoWarehouse() {
                    this.roWarehouseId = '';
                    this.roWhSearchText = '';
                    this.roWhDropdownOpen = true;
                    this.onRoWarehouseChange();
                },
                comp1Id: '',
                comp1SearchText: '',
                comp1DropdownOpen: false,
                comp1Cost: 0,
                comp1IccidMode: 'SELECT',
                comp1SelectedIccids: [],
                comp1IccidText: '',

                comp2Id: '',
                comp2SearchText: '',
                comp2DropdownOpen: false,
                comp2Cost: 0,
                comp2Qty: 0,

                // RI Form States (Multi-Item Output)
                selectedRoDocNumber: '',
                currentRoObj: null,
                riOutputItems: [
                    { product_id: '', searchText: '', dropdownOpen: false, quantity: 0 }
                ],

                rawPhysicalProducts: @json($rawPhysicalProducts),
                bulkProducts: @json($bulkProducts),
                outputProducts: @json($outputProducts),
                stockBalances: @json($stockBalances),
                availableIccids: @json($availableIccids),
                openRoList: @json($openRoList),

                get comp1Options() {
                    if (!this.roWarehouseId) return [];
                    const qtyByProduct = {};
                    for (const b of this.stockBalances) {
                        if (String(b.warehouse_id) === String(this.roWarehouseId) && Number(b.quantity) > 0) {
                            qtyByProduct[String(b.product_id)] = Number(b.quantity);
                        }
                    }
                    return this.rawPhysicalProducts
                        .filter(p => qtyByProduct[String(p.id)] > 0)
                        .map(p => ({ ...p, available_qty: qtyByProduct[String(p.id)] }));
                },

                get comp2Options() {
                    if (!this.roWarehouseId) return [];
                    const qtyByProduct = {};
                    for (const b of this.stockBalances) {
                        if (String(b.warehouse_id) === String(this.roWarehouseId) && Number(b.quantity) > 0) {
                            qtyByProduct[String(b.product_id)] = Number(b.quantity);
                        }
                    }
                    return this.bulkProducts
                        .filter(p => qtyByProduct[String(p.id)] > 0)
                        .map(p => ({ ...p, available_qty: qtyByProduct[String(p.id)] }));
                },

                get outputProductOptions() {
                    if (!this.currentRoObj || !this.currentRoObj.warehouse_cluster_id) {
                        return this.outputProducts;
                    }
                    const cid = String(this.currentRoObj.warehouse_cluster_id);
                    return this.outputProducts.filter(p => !p.cluster_id || String(p.cluster_id) === cid);
                },

                get filteredComp1Options() {
                    const q = (this.comp1SearchText || '').trim().toLowerCase();
                    if (!q) return this.comp1Options.slice(0, 60);
                    return this.comp1Options.filter(p =>
                        (p.name && p.name.toLowerCase().includes(q)) ||
                        (p.sku && p.sku.toLowerCase().includes(q))
                    ).slice(0, 60);
                },

                get filteredComp2Options() {
                    const q = (this.comp2SearchText || '').trim().toLowerCase();
                    if (!q) return this.comp2Options.slice(0, 60);
                    return this.comp2Options.filter(p =>
                        (p.name && p.name.toLowerCase().includes(q)) ||
                        (p.sku && p.sku.toLowerCase().includes(q))
                    ).slice(0, 60);
                },

                filterOutputProductsForRow(searchText) {
                    const q = (searchText || '').trim().toLowerCase();
                    if (!q) return this.outputProductOptions.slice(0, 60);
                    return this.outputProductOptions.filter(p =>
                        (p.name && p.name.toLowerCase().includes(q)) ||
                        (p.sku && p.sku.toLowerCase().includes(q))
                    ).slice(0, 60);
                },

                get riTotalInputQty() {
                    return (this.riOutputItems || []).reduce((sum, r) => sum + (parseInt(r.quantity, 10) || 0), 0);
                },

                get riRemainingQty() {
                    if (!this.currentRoObj) return 0;
                    return this.getRoOutputQty() - this.riTotalInputQty;
                },

                get hasInvalidRiRow() {
                    if (!this.riOutputItems || this.riOutputItems.length === 0) return true;
                    return this.riOutputItems.some(r => !r.product_id || (parseInt(r.quantity, 10) || 0) <= 0);
                },

                addRiOutputRow() {
                    const sisa = Math.max(0, this.riRemainingQty);
                    this.riOutputItems.push({
                        product_id: '',
                        searchText: '',
                        dropdownOpen: false,
                        quantity: sisa > 0 ? sisa : 1
                    });
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                removeRiOutputRow(idx) {
                    if (this.riOutputItems.length <= 1) return;
                    this.riOutputItems.splice(idx, 1);
                },

                selectRiOutputRow(idx, op) {
                    if (!this.riOutputItems[idx]) return;
                    this.riOutputItems[idx].product_id = String(op.id);
                    this.riOutputItems[idx].searchText = '[' + op.sku + '] ' + op.name;
                    this.riOutputItems[idx].dropdownOpen = false;
                },

                clearRiOutputRow(idx) {
                    if (!this.riOutputItems[idx]) return;
                    this.riOutputItems[idx].product_id = '';
                    this.riOutputItems[idx].searchText = '';
                    this.riOutputItems[idx].dropdownOpen = true;
                },

                fillRemainingQty(idx) {
                    if (!this.riOutputItems[idx] || this.riRemainingQty <= 0) return;
                    this.riOutputItems[idx].quantity = (parseInt(this.riOutputItems[idx].quantity, 10) || 0) + this.riRemainingQty;
                },

                selectComp1(rp) {
                    this.comp1Id = String(rp.id);
                    this.comp1SearchText = '[' + rp.sku + '] ' + rp.name;
                    this.comp1Cost = parseFloat(rp.cost_price) || 0;
                    this.comp1SelectedIccids = [];
                    this.comp1DropdownOpen = false;
                },

                clearComp1() {
                    this.comp1Id = '';
                    this.comp1SearchText = '';
                    this.comp1Cost = 0;
                    this.comp1SelectedIccids = [];
                    this.comp1DropdownOpen = true;
                },

                selectComp2(bp) {
                    this.comp2Id = String(bp.id);
                    this.comp2SearchText = '[' + bp.sku + '] ' + bp.name;
                    this.comp2Cost = parseFloat(bp.cost_price) || 0;
                    this.comp2DropdownOpen = false;
                },

                clearComp2() {
                    this.comp2Id = '';
                    this.comp2SearchText = '';
                    this.comp2Cost = 0;
                    this.comp2DropdownOpen = true;
                },

                selectRiOutput(op) {
                    this.riOutputProductId = String(op.id);
                    this.riOutputSearchText = '[' + op.sku + '] ' + op.name;
                    this.riOutputDropdownOpen = false;
                },

                clearRiOutput() {
                    this.riOutputProductId = '';
                    this.riOutputSearchText = '';
                    this.riOutputDropdownOpen = true;
                },

                get comp1Qty() {
                    if (!this.iccidEnabled) {
                        return Number(this.comp1ManualQty) || 0;
                    }
                    if (this.comp1IccidMode === 'SELECT') {
                        return this.comp1SelectedIccids.length;
                    } else if (this.comp1IccidMode === 'PASTE') {
                        return this.comp1IccidText ? this.comp1IccidText.split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean).length : 0;
                    } else {
                        return 1;
                    }
                },

                get totalRoAmount() {
                    const sub1 = (this.comp1Qty || 0) * (this.comp1Cost || 0);
                    const sub2 = (this.comp2Qty || 0) * (this.comp2Cost || 0);
                    return sub1 + sub2;
                },

                initData() {
                    const firstRo = @json($roList->first());
                    if (firstRo) this.selectedRo = firstRo;

                    const firstRi = @json($riList->first());
                    if (firstRi) this.selectedRi = firstRi;

                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                selectRo(ro) {
                    this.selectedRo = ro;
                    this.$nextTick(() => {
                        lucide.createIcons();
                        const el = document.getElementById('roDetailSection');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                },

                selectRi(ri) {
                    this.selectedRi = ri;
                    this.$nextTick(() => {
                        lucide.createIcons();
                        const el = document.getElementById('riDetailSection');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                },

                onRoWarehouseChange() {
                    this.comp1Id = '';
                    this.comp1SearchText = '';
                    this.comp1DropdownOpen = false;
                    this.comp1Cost = 0;
                    this.comp1SelectedIccids = [];
                    this.comp2Id = '';
                    this.comp2SearchText = '';
                    this.comp2DropdownOpen = false;
                    this.comp2Cost = 0;
                },

                onComp1Change() {
                    const found = this.comp1Options.find(p => String(p.id) === String(this.comp1Id));
                    this.comp1Cost = found ? (parseFloat(found.cost_price) || 0) : 0;
                    this.comp1SelectedIccids = [];
                },

                onComp2Change() {
                    const found = this.comp2Options.find(p => String(p.id) === String(this.comp2Id));
                    this.comp2Cost = found ? (parseFloat(found.cost_price) || 0) : 0;
                },

                getComp1Stock() {
                    if (!this.roWarehouseId || !this.comp1Id) return 0;
                    const found = this.stockBalances.find(b => b.warehouse_id == this.roWarehouseId && b.product_id == this.comp1Id);
                    return found ? parseInt(found.quantity) : 0;
                },

                getComp1AvailableIccids() {
                    if (!this.roWarehouseId || !this.comp1Id) return [];
                    return this.availableIccids.filter(u => u.warehouse_id == this.roWarehouseId && u.product_id == this.comp1Id);
                },

                selectAllComp1Iccids() {
                    const list = this.getComp1AvailableIccids();
                    this.comp1SelectedIccids = list.map(u => u.iccid_number);
                },

                getComp2AvailableStock() {
                    if (!this.roWarehouseId || !this.comp2Id) return 0;
                    const found = this.stockBalances.find(b => b.warehouse_id == this.roWarehouseId && b.product_id == this.comp2Id);
                    return found ? parseInt(found.quantity) : 0;
                },

                onSelectedRoDocChange() {
                    this.currentRoObj = this.openRoList.find(r => r.doc_number === this.selectedRoDocNumber) || null;
                    const defaultQty = this.currentRoObj ? this.getRoOutputQty() : 0;
                    this.riOutputItems = [
                        { product_id: '', searchText: '', dropdownOpen: false, quantity: defaultQty }
                    ];
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                getRoOutputQty() {
                    if (!this.currentRoObj || !this.currentRoObj.items) return 1;
                    const item1 = this.currentRoObj.items.find(i => i.item_type === 'INPUT') || this.currentRoObj.items[0];
                    return item1 ? parseInt(item1.quantity) : 1;
                },

                // Modal Void RO / RI
                showVoidModal: false,
                voidReason: '',
                voidTarget: { id: null, docNumber: '', type: 'RO', warehouseName: '' },

                openVoidModal(id, docNumber, type, warehouseName) {
                    this.voidTarget = { id, docNumber, type, warehouseName };
                    this.voidReason = '';
                    this.showVoidModal = true;
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
