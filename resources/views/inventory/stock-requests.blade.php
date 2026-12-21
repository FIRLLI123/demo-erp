<x-app-layout>
    <x-slot name="title">Request Stok Sales (Quick SM)</x-slot>
    <x-slot name="headerTitle">Request Stok Sales</x-slot>
    <x-slot name="badge">SRQ &bull; Quick SM</x-slot>

    <div x-data="stockRequestWebApp()" x-init="initIcons()">
        <!-- Header & Instant Client-Side Tabs -->
        <div class="mb-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Antrean Request Stok Sales</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200">LANGSUNG KE ADMIN</span>
                </h2>
                <p class="text-xs text-slate-500">Daftar permintaan stok langsung dari sales. Pilih Gudang Sumber (MAIN / INVENTORY) untuk langsung kirim SM ke Gudang Sales.</p>
            </div>

            <!-- Instant Client-Side Tabs (Zero Reload!) -->
            <div class="flex items-center gap-1.5 bg-slate-200/70 p-1 rounded-2xl shrink-0 flex-wrap">
                <button type="button"
                        @click="setTab('READY')"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all cursor-pointer"
                        :class="activeTab === 'READY' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                    <span>Siap Kirim</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px]"
                          :class="activeTab === 'READY' ? 'bg-white/25 text-white' : 'bg-amber-200 text-amber-900'"
                          x-text="readyCount"></span>
                </button>
                <button type="button"
                        @click="setTab('SENT')"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all cursor-pointer"
                        :class="activeTab === 'SENT' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                    <span>Sudah Dikirim</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px]"
                          :class="activeTab === 'SENT' ? 'bg-white/25 text-white' : 'bg-slate-300/70 text-slate-700'"
                          x-text="sentCount"></span>
                </button>
                <button type="button"
                        @click="setTab('REJECTED')"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all cursor-pointer"
                        :class="activeTab === 'REJECTED' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                    <span>Ditolak Admin</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px]"
                          :class="activeTab === 'REJECTED' ? 'bg-white/25 text-white' : 'bg-slate-300/70 text-slate-700'"
                          x-text="rejectedCount"></span>
                </button>
                <button type="button"
                        @click="setTab('ALL')"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all cursor-pointer"
                        :class="activeTab === 'ALL' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                    <span>Semua</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px]"
                          :class="activeTab === 'ALL' ? 'bg-white/25 text-white' : 'bg-slate-300/70 text-slate-700'"
                          x-text="dateFilteredRequests.length"></span>
                </button>
            </div>
        </div>

        <!-- Baris Filter Periode Tanggal (Seperti Stock Movement) -->
        <div class="mb-4 p-3.5 rounded-2xl bg-slate-200/75 border border-slate-300 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-bold text-slate-700 mr-1 flex items-center gap-1">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-500"></i>
                    <span>Periode Tanggal Request:</span>
                </span>
                <button type="button"
                        @click="setDatePreset('ALL')"
                        class="px-3 py-1.5 rounded-xl font-bold transition-all cursor-pointer"
                        :class="datePreset === 'ALL' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-300'">
                    Semua
                </button>
                <button type="button"
                        @click="setDatePreset('TODAY')"
                        class="px-3 py-1.5 rounded-xl font-bold transition-all cursor-pointer"
                        :class="datePreset === 'TODAY' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-300'">
                    Hari Ini
                </button>
                <button type="button"
                        @click="setDatePreset('7DAYS')"
                        class="px-3 py-1.5 rounded-xl font-bold transition-all cursor-pointer"
                        :class="datePreset === '7DAYS' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-300'">
                    7 Hari
                </button>
                <button type="button"
                        @click="setDatePreset('MONTH')"
                        class="px-3 py-1.5 rounded-xl font-bold transition-all cursor-pointer"
                        :class="datePreset === 'MONTH' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-300'">
                    Bulan Ini
                </button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <input type="date"
                       x-model="dateFrom"
                       @change="datePreset = 'CUSTOM'"
                       class="bg-white border border-slate-400 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:outline-none">
                <span class="text-slate-500 font-bold">s/d</span>
                <input type="date"
                       x-model="dateTo"
                       @change="datePreset = 'CUSTOM'"
                       class="bg-white border border-slate-400 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:outline-none">
                <button type="button"
                        x-show="datePreset !== 'ALL' || dateFrom || dateTo"
                        x-cloak
                        @click="setDatePreset('ALL')"
                        class="px-2.5 py-1.5 rounded-xl bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold cursor-pointer">
                    Reset
                </button>
            </div>
        </div>

        <!-- Tabel Antrean Request Stok (Client-Side Reactive) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold text-slate-800">Daftar Request Stok Sales (SRQ)</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200 text-slate-700" x-text="filteredRequests.length + ' data'"></span>
                </div>
                <x-search-input model="searchQuery" placeholder="Cari No. SRQ, Sales, SPV, Gudang, Produk, No. SM..." width="w-full sm:w-80" />
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">No. Request (SRQ)</th>
                            <th class="py-3 px-4">Sales &amp; Gudang Tujuan</th>
                            <th class="py-3 px-4">Jalur Pengajuan</th>
                            <th class="py-3 px-4">Item &amp; Qty Diminta</th>
                            <th class="py-3 px-4 text-center">Status / Ref SM</th>
                            <th class="py-3 px-4 text-center w-44">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        <template x-for="req in paginatedRequests" :key="req.id">
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                    <div class="font-mono font-extrabold text-slate-900" x-text="req.doc_number"></div>
                                    <div class="text-[11px] text-slate-500 mt-0.5" x-text="req.request_date_label"></div>
                                    <template x-if="req.resubmit_count > 0">
                                        <span class="inline-flex items-center px-1.5 py-0.5 mt-1 rounded text-[9.5px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300"
                                              x-text="'PENGAJUAN ULANG #' + req.resubmit_count"></span>
                                    </template>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-bold text-slate-900">
                                        <span x-text="req.sales_name"></span>
                                        <span class="font-mono text-[10px] text-slate-400" x-text="'[' + req.sales_code + ']'"></span>
                                    </div>
                                    <div class="text-[11px] text-sky-800 font-semibold mt-0.5" x-text="'Tujuan: ' + req.dest_warehouse_name"></div>
                                    <div class="text-[10px] text-slate-400" x-text="req.tap_name + ' • ' + req.cluster_name"></div>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <template x-if="req.spv_action_by_name && req.spv_action_by_name !== '-'">
                                        <div>
                                            <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold text-[11px]">
                                                <span x-text="'✓ ' + req.spv_action_by_name"></span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 mt-1 font-mono" x-text="req.spv_action_at"></div>
                                            <template x-if="req.spv_notes">
                                                <div class="text-[10px] italic text-slate-500 mt-0.5" x-text="'&quot;' + req.spv_notes + '&quot;'"></div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!req.spv_action_by_name || req.spv_action_by_name === '-'">
                                        <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-sky-50 border border-sky-200 text-sky-800 font-bold text-[11px]">
                                            <span>Langsung ke Admin</span>
                                        </div>
                                    </template>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="space-y-1">
                                        <template x-for="it in req.items" :key="it.product_id">
                                            <div class="flex items-center justify-between gap-3 text-[11px] bg-slate-50 px-2 py-1 rounded-lg border border-slate-100">
                                                <span class="font-semibold text-slate-800">
                                                    <span x-text="it.product_name"></span>
                                                    <span class="font-mono text-[10px] text-slate-400" x-text="'(' + it.sku + ')'"></span>
                                                </span>
                                                <span class="font-mono font-extrabold text-slate-900 shrink-0" x-text="Number(it.quantity).toLocaleString('id-ID') + ' ' + it.uom"></span>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-1.5 font-bold">
                                        <span x-text="'Total: ' + req.items.length + ' item • ' + Number(req.total_qty).toLocaleString('id-ID') + ' pcs'"></span>
                                        <template x-if="req.notes">
                                            <span class="block font-normal italic text-slate-500 mt-0.5" x-text="'Catatan Sales: ' + req.notes"></span>
                                        </template>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
                                    <template x-if="req.status === 'APPROVED_SPV'">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-300">
                                            SIAP KIRIM
                                        </span>
                                    </template>
                                    <template x-if="req.status === 'SENT'">
                                        <div>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 inline-block mb-1">
                                                TERKIRIM (SM)
                                            </span>
                                            <div class="font-mono text-[11px] font-bold text-cyan-800" x-text="req.sm_number || '-'"></div>
                                            <div class="text-[10px] text-slate-500" x-text="'Dari: ' + (req.source_warehouse_name || '-')"></div>
                                            <div class="text-[10px] text-slate-400" x-text="req.admin_action_at || ''"></div>
                                        </div>
                                    </template>
                                    <template x-if="req.status === 'REJECTED_ADMIN'">
                                        <div>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300 inline-block mb-1">
                                                DITOLAK ADMIN
                                            </span>
                                            <div class="text-[10px] text-rose-700 max-w-[180px] mx-auto whitespace-normal italic" x-text="req.admin_notes ? ('&quot;' + req.admin_notes + '&quot;') : ''"></div>
                                        </div>
                                    </template>
                                </td>

                                <td class="py-3.5 px-4 align-top text-center">
                                    <template x-if="req.status === 'APPROVED_SPV'">
                                        <div>
                                            @can('stock_movement.create')
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <button type="button"
                                                            @click="openSendModal(req)"
                                                            class="px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-[11px] font-extrabold flex items-center gap-1 shadow-xs cursor-pointer">
                                                        <span>Kirim</span>
                                                    </button>
                                                    <button type="button"
                                                            @click="openRejectModal(req)"
                                                            class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-bold flex items-center gap-1 cursor-pointer">
                                                        <span>Tolak</span>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="text-slate-400 text-[11px]">View Only</span>
                                            @endcan
                                        </div>
                                    </template>
                                    <template x-if="req.status !== 'APPROVED_SPV'">
                                        <span class="text-slate-400 text-[11px]">Selesai</span>
                                    </template>
                                </td>
                            </tr>
                        </template>

                        <template x-if="filteredRequests.length === 0">
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    Belum ada Request Stok Sales pada tab / filter pencarian ini.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div x-show="filteredRequests.length > 0"
                 class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2 text-slate-600 font-medium">
                    <span>
                        Menampilkan
                        <strong class="text-slate-900" x-text="pageStartIndex"></strong> -
                        <strong class="text-slate-900" x-text="pageEndIndex"></strong>
                        dari <strong class="text-slate-900" x-text="filteredRequests.length.toLocaleString('id-ID')"></strong> data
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
                    <template x-for="p in visiblePages" :key="'srq-pg-' + p">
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

        <!-- ======================================================= -->
        <!-- MODAL KIRIM CEPAT (QUICK SM COMPLETED)                  -->
        <!-- ======================================================= -->
        <div x-show="sendModalOpen" x-cloak
             @click.self="sendModalOpen = false"
             class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden" @click.stop>
                <div class="px-5 py-4 bg-sky-50 border-b border-sky-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                            <i data-lucide="send" class="w-4 h-4 text-sky-600"></i>
                            <span>Kirim Cepat Stok (Quick SM COMPLETED)</span>
                        </h3>
                        <p class="text-[11px] text-slate-600 mt-0.5" x-text="activeReq ? (activeReq.doc_number + ' • ACC SPV: ' + activeReq.spv_action_by_name + ' (' + activeReq.spv_action_at + ')') : ''"></p>
                    </div>
                    <button type="button" @click="sendModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST"
                      :action="activeReq ? `{{ url('inventory/stock-requests') }}/${activeReq.id}/send` : '#'"
                      data-loading-title="Menerbitkan SM Cepat"
                      data-loading-sub="Memindahkan stok dari Gudang Sumber ke Gudang Sales..."
                      data-doctype="SM">
                    @csrf
                    <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto">
                        <!-- Gudang Sumber & Gudang Tujuan (Otomatis) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">
                                    Pilih Gudang Sumber (MAIN / INVENTORY) <span class="text-rose-500">*</span>
                                </label>
                                <select name="source_warehouse_id"
                                        x-model="selectedSourceWhId"
                                        required
                                        class="w-full text-xs font-bold text-slate-900 bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-sky-500">
                                    <option value="">-- Pilih Gudang Sumber --</option>
                                    <template x-for="wh in eligibleSourceWarehouses" :key="wh.id">
                                        <option :value="wh.id" x-text="`[${wh.type}] ${wh.name} (${wh.tap_name})`"></option>
                                    </template>
                                </select>
                                <span class="text-[10px] text-slate-500 block mt-1" x-show="eligibleSourceWarehouses.length > 0">
                                    Khusus gudang MAIN &amp; INVENTORY dari TAP <strong class="text-slate-700" x-text="activeReq ? activeReq.tap_name : '-'"></strong>.
                                </span>
                                <span class="text-[10px] text-rose-600 font-bold block mt-1" x-show="activeReq && eligibleSourceWarehouses.length === 0">
                                    Belum ada gudang MAIN / INVENTORY aktif di TAP <span x-text="activeReq ? activeReq.tap_name : '-'"></span>.
                                </span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">
                                    Gudang Tujuan (Otomatis Gudang Sales)
                                </label>
                                <div class="w-full px-3 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-extrabold text-emerald-900 flex items-center gap-2">
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                                    <span x-text="activeReq ? (activeReq.dest_warehouse_name + ' — ' + activeReq.sales_name) : '-'"></span>
                                </div>
                                <span class="text-[10px] text-emerald-700 block mt-1">Stok langsung berpindah (SM COMPLETED) saat klik Kirim.</span>
                            </div>
                        </div>

                        <!-- Tabel Real-time Cek Stok Sumber vs Qty Request -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-extrabold text-slate-800">Rincian Item &amp; Ketersediaan Stok Gudang Sumber:</span>
                                <template x-if="selectedSourceWhId && hasInsufficientStock">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                                        Ada item stok kurang di gudang ini!
                                    </span>
                                </template>
                            </div>
                            <div class="border border-slate-200 rounded-xl overflow-hidden">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-100 text-slate-600 font-bold border-b border-slate-200">
                                        <tr>
                                            <th class="py-2 px-3">Produk</th>
                                            <th class="py-2 px-3 text-right">Qty Diminta</th>
                                            <th class="py-2 px-3 text-right">Stok Gudang Sumber</th>
                                            <th class="py-2 px-3 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="it in (activeReq ? activeReq.items : [])" :key="it.product_id">
                                            <tr>
                                                <td class="py-2 px-3">
                                                    <span class="font-bold text-slate-900 block" x-text="it.product_name"></span>
                                                    <span class="font-mono text-[10px] text-slate-400" x-text="it.sku"></span>
                                                </td>
                                                <td class="py-2 px-3 text-right font-mono font-extrabold text-slate-900" x-text="it.quantity + ' ' + it.uom"></td>
                                                <td class="py-2 px-3 text-right font-mono font-bold"
                                                    :class="!selectedSourceWhId ? 'text-slate-400' : (getAvailableStock(it.product_id) >= it.quantity ? 'text-emerald-700' : 'text-rose-600')"
                                                    x-text="selectedSourceWhId ? (getAvailableStock(it.product_id) + ' ' + it.uom) : '-'"></td>
                                                <td class="py-2 px-3 text-center">
                                                    <template x-if="!selectedSourceWhId">
                                                        <span class="text-[10px] text-slate-400">Pilih gudang</span>
                                                    </template>
                                                    <template x-if="selectedSourceWhId && getAvailableStock(it.product_id) >= it.quantity">
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">CUKUP</span>
                                                    </template>
                                                    <template x-if="selectedSourceWhId && getAvailableStock(it.product_id) < it.quantity">
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">KURANG</span>
                                                    </template>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Pengiriman (Opsional)</label>
                            <input type="text" name="notes" placeholder="e.g. Pengiriman alokasi stok pagi" class="w-full text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:outline-none">
                        </div>
                    </div>

                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                        <button type="button" @click="sendModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="!selectedSourceWhId || hasInsufficientStock"
                                class="px-5 py-2.5 bg-sky-600 hover:bg-sky-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white rounded-xl text-xs font-extrabold flex items-center gap-1.5 shadow-sm cursor-pointer">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            <span>Kirim &amp; Terbitkan SM (COMPLETED)</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================= -->
        <!-- MODAL TOLAK REQUEST OLEH ADMIN INVENTORY                -->
        <!-- ======================================================= -->
        <div x-show="rejectModalOpen" x-cloak
             @click.self="rejectModalOpen = false"
             class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden" @click.stop>
                <div class="px-5 py-4 bg-rose-50 border-b border-rose-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-rose-900 text-sm">Tolak Request Stok Sales</h3>
                        <p class="text-[11px] text-rose-700" x-text="activeReq ? (activeReq.doc_number + ' • ' + activeReq.sales_name) : ''"></p>
                    </div>
                    <button type="button" @click="rejectModalOpen = false" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST"
                      :action="activeReq ? `{{ url('inventory/stock-requests') }}/${activeReq.id}/reject` : '#'"
                      data-loading-title="Memproses Penolakan"
                      data-loading-sub="Mengirim notifikasi penolakan ke SPV dan Sales..."
                      data-doctype="SRQ">
                    @csrf
                    <div class="p-5 space-y-3">
                        <p class="text-xs text-slate-600">
                            Notifikasi penolakan akan dikirim ke <strong>Sales</strong> dan <strong>SPV</strong>. Sales dapat mengedit &amp; mengajukan ulang lewat SPV.
                        </p>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                            <textarea name="reason" rows="3" required placeholder="Contoh: Stok fisik di gudang MAIN sedang kosong, silakan kurangi qty atau ganti varian..." class="w-full text-xs font-medium bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:border-rose-500"></textarea>
                        </div>
                    </div>

                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold cursor-pointer">
                            Ya, Tolak Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function stockRequestWebApp() {
            return {
                activeTab: '{{ $initialTab ?? 'READY' }}',
                searchQuery: @json($initialSearch ?? ''),
                datePreset: 'ALL', // ALL | TODAY | 7DAYS | MONTH | CUSTOM
                dateFrom: '',
                dateTo: '',
                todayStr: '{{ date("Y-m-d") }}',
                currentPage: 1,
                perPage: 15,
                allRequests: @json($requestsList ?? []),

                sendModalOpen: false,
                rejectModalOpen: false,
                activeReq: null,
                selectedSourceWhId: '',
                allSourceWarehouses: @json($sourceWarehouses ?? []),
                stockBalancesMap: @json($stockBalancesMap ?? []),

                initIcons() {
                    this.$watch('activeTab', () => { this.currentPage = 1; });
                    this.$watch('searchQuery', () => { this.currentPage = 1; });
                    this.$watch('datePreset', () => { this.currentPage = 1; });
                    this.$watch('dateFrom', () => { this.currentPage = 1; });
                    this.$watch('dateTo', () => { this.currentPage = 1; });
                    this.$watch('perPage', () => { this.currentPage = 1; });
                    this.$nextTick(() => {
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    });
                },

                setTab(tab) {
                    this.activeTab = tab;
                },

                setDatePreset(preset) {
                    this.datePreset = preset;
                    const today = new Date(this.todayStr + 'T00:00:00');
                    const fmt = (d) => {
                        const y = d.getFullYear();
                        const m = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        return `${y}-${m}-${day}`;
                    };

                    if (preset === 'ALL') {
                        this.dateFrom = '';
                        this.dateTo = '';
                    } else if (preset === 'TODAY') {
                        this.dateFrom = this.todayStr;
                        this.dateTo = this.todayStr;
                    } else if (preset === '7DAYS') {
                        const start = new Date(today);
                        start.setDate(start.getDate() - 6);
                        this.dateFrom = fmt(start);
                        this.dateTo = this.todayStr;
                    } else if (preset === 'MONTH') {
                        const start = new Date(today.getFullYear(), today.getMonth(), 1);
                        this.dateFrom = fmt(start);
                        this.dateTo = this.todayStr;
                    }
                },

                get dateFilteredRequests() {
                    return this.allRequests.filter(r => {
                        const d = (r.request_date || '').trim();
                        if (this.dateFrom && d && d < this.dateFrom) return false;
                        if (this.dateTo && d && d > this.dateTo) return false;
                        return true;
                    });
                },

                get readyCount() {
                    return this.dateFilteredRequests.filter(r => r.status === 'APPROVED_SPV').length;
                },
                get sentCount() {
                    return this.dateFilteredRequests.filter(r => r.status === 'SENT').length;
                },
                get rejectedCount() {
                    return this.dateFilteredRequests.filter(r => r.status === 'REJECTED_ADMIN').length;
                },

                get filteredRequests() {
                    const q = (this.searchQuery || '').trim().toLowerCase();
                    return this.dateFilteredRequests.filter(r => {
                        if (this.activeTab === 'READY' && r.status !== 'APPROVED_SPV') return false;
                        if (this.activeTab === 'SENT' && r.status !== 'SENT') return false;
                        if (this.activeTab === 'REJECTED' && r.status !== 'REJECTED_ADMIN') return false;
                        if (!q) return true;
                        const hay = [
                            r.doc_number,
                            r.sales_name,
                            r.sales_code,
                            r.spv_action_by_name,
                            r.dest_warehouse_name,
                            r.source_warehouse_name || '',
                            r.sm_number || '',
                            r.tap_name,
                            ...(r.items || []).map(it => (it.product_name || '') + ' ' + (it.sku || ''))
                        ].join(' ').toLowerCase();
                        return hay.includes(q);
                    });
                },

                get totalPages() {
                    return Math.max(1, Math.ceil(this.filteredRequests.length / (Number(this.perPage) || 15)));
                },

                get paginatedRequests() {
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    const start = (page - 1) * size;
                    return this.filteredRequests.slice(start, start + size);
                },

                get pageStartIndex() {
                    if (this.filteredRequests.length === 0) return 0;
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    return (page - 1) * size + 1;
                },

                get pageEndIndex() {
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    return Math.min(page * size, this.filteredRequests.length);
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
                    this.currentPage = Math.max(1, Math.min(this.totalPages, p));
                },

                get eligibleSourceWarehouses() {
                    if (!this.activeReq || !this.activeReq.tap_id) {
                        return [];
                    }
                    const tapId = String(this.activeReq.tap_id);
                    return this.allSourceWarehouses.filter(w => String(w.tap_id) === tapId);
                },

                getAvailableStock(productId) {
                    if (!this.selectedSourceWhId) return 0;
                    const whMap = this.stockBalancesMap[this.selectedSourceWhId] || {};
                    return Number(whMap[productId] || 0);
                },

                get hasInsufficientStock() {
                    if (!this.activeReq || !this.selectedSourceWhId) return false;
                    return this.activeReq.items.some(it => this.getAvailableStock(it.product_id) < Number(it.quantity));
                },

                openSendModal(reqData) {
                    this.activeReq = reqData;
                    this.selectedSourceWhId = '';
                    this.rejectModalOpen = false;
                    this.sendModalOpen = true;
                    this.$nextTick(() => {
                        if (this.eligibleSourceWarehouses.length === 1) {
                            this.selectedSourceWhId = String(this.eligibleSourceWarehouses[0].id);
                        }
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    });
                },

                openRejectModal(reqData) {
                    this.activeReq = reqData;
                    this.sendModalOpen = false;
                    this.rejectModalOpen = true;
                    this.$nextTick(() => {
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    });
                }
            };
        }
    </script>
    @endpush
</x-app-layout>
