<x-app-layout>
    <x-slot name="title">Pusat Persetujuan Terpadu</x-slot>
    <x-slot name="headerTitle">Pusat Persetujuan Terpadu</x-slot>
    <x-slot name="badge">Otorisasi & Kontrol</x-slot>

    <div class="space-y-4" x-data="approvalCenter()">

        @php
            $allowedTypes = $allowedTypes ?? ['STOCK_REQUEST', 'STOCK_MOVEMENT', 'SALES_ORDER', 'CREDIT_LIMIT', 'PURCHASE_ORDER'];
            $typeMetaMap = [
                'STOCK_REQUEST' => [
                    'title' => 'Request Stok (SRQ)',
                    'short' => 'REQUEST STOK SALES (SRQ)',
                    'unit' => 'request',
                    'sub' => 'Pilih gudang sumber & kirim SM',
                    'icon' => 'package-plus',
                    'count' => $kpi['srq_pending'] ?? 0,
                    'activeCard' => 'border-sky-500 ring-2 ring-sky-500/30 bg-sky-50/70',
                    'iconBox' => 'bg-sky-100 text-sky-700 border-sky-200',
                    'countColor' => 'text-sky-800',
                    'bannerBg' => 'bg-sky-50 border-sky-200 text-sky-900',
                ],
                'STOCK_MOVEMENT' => [
                    'title' => 'Mutasi Stok (SM)',
                    'short' => 'MUTASI STOK (SM)',
                    'unit' => 'mutasi',
                    'sub' => 'SM antar Sales & antar Gudang',
                    'icon' => 'arrow-left-right',
                    'count' => $kpi['sm_pending'] ?? 0,
                    'activeCard' => 'border-cyan-500 ring-2 ring-cyan-500/30 bg-cyan-50/70',
                    'iconBox' => 'bg-cyan-100 text-cyan-700 border-cyan-200',
                    'countColor' => 'text-cyan-800',
                    'bannerBg' => 'bg-cyan-50 border-cyan-200 text-cyan-900',
                ],
                'SALES_ORDER' => [
                    'title' => 'Sales Order (SO)',
                    'short' => 'SALES ORDER (SO)',
                    'unit' => 'order',
                    'sub' => 'Otorisasi order penjualan',
                    'icon' => 'shopping-cart',
                    'count' => $kpi['so_pending'] ?? 0,
                    'activeCard' => 'border-blue-500 ring-2 ring-blue-500/30 bg-blue-50/70',
                    'iconBox' => 'bg-blue-100 text-blue-700 border-blue-200',
                    'countColor' => 'text-blue-800',
                    'bannerBg' => 'bg-blue-50 border-blue-200 text-blue-900',
                ],
                'CREDIT_LIMIT' => [
                    'title' => 'Plafon Kredit Toko',
                    'short' => 'PLAFON KREDIT TOKO',
                    'unit' => 'toko',
                    'sub' => 'Permintaan naik limit outlet',
                    'icon' => 'credit-card',
                    'count' => $kpi['credit_pending'] ?? 0,
                    'activeCard' => 'border-purple-500 ring-2 ring-purple-500/30 bg-purple-50/70',
                    'iconBox' => 'bg-purple-100 text-purple-700 border-purple-200',
                    'countColor' => 'text-purple-800',
                    'bannerBg' => 'bg-purple-50 border-purple-200 text-purple-900',
                ],
                'PURCHASE_ORDER' => [
                    'title' => 'PO Principal',
                    'short' => 'PURCHASE ORDER (PO)',
                    'unit' => 'pengadaan',
                    'sub' => 'Otorisasi pengadaan stok',
                    'icon' => 'file-text',
                    'count' => $kpi['po_pending'] ?? 0,
                    'activeCard' => 'border-emerald-500 ring-2 ring-emerald-500/30 bg-emerald-50/70',
                    'iconBox' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                    'countColor' => 'text-emerald-800',
                    'bannerBg' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                ],
            ];
            $activeMeta = $typeMetaMap[$currentType] ?? null;
        @endphp

        <!-- Category Tab Cards (100% Client-Side, 0 Reload + Badge Notif Merah) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-{{ min(6, count($allowedTypes) + (count($allowedTypes) > 1 ? 1 : 0)) }} gap-3">
            @foreach($allowedTypes as $aType)
                @php
                    $meta = $typeMetaMap[$aType] ?? null;
                    if (!$meta) continue;
                @endphp
                <button type="button"
                        @click="setType('{{ $aType }}')"
                        :class="currentType === '{{ $aType }}' ? '{{ $meta['activeCard'] }}' : 'bg-white border-slate-200/80 hover:border-slate-300 hover:bg-slate-50/70'"
                        class="relative text-left px-4 py-3 rounded-xl border shadow-xs flex items-center justify-between gap-2 transition-all cursor-pointer">
                    <span x-show="countPendingByType('{{ $aType }}') > 0"
                          x-cloak
                          class="absolute -top-2 -right-2 min-w-[22px] h-[22px] px-1.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold flex items-center justify-center shadow-sm ring-2 ring-white"
                          x-text="countPendingByType('{{ $aType }}')"></span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider truncate"
                           :class="currentType === '{{ $aType }}' ? '{{ $meta['countColor'] }}' : 'text-slate-500'">{{ $meta['title'] }}</p>
                        <h3 class="text-xl font-extrabold mt-0.5 {{ $meta['countColor'] }}">
                            <span x-text="countPendingByType('{{ $aType }}')"></span>
                            <span class="text-[11px] font-normal text-slate-400">{{ $meta['unit'] }}</span>
                        </h3>
                    </div>
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 border {{ $meta['iconBox'] }}">
                        <i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4"></i>
                    </div>
                </button>
            @endforeach

            @if(count($allowedTypes) > 1)
                <button type="button"
                        @click="setType('ALL')"
                        :class="currentType === 'ALL' ? 'border-amber-500 ring-2 ring-amber-500/30 bg-amber-50/70' : 'bg-white border-slate-200/80 hover:border-slate-300 hover:bg-slate-50/70'"
                        class="relative text-left px-4 py-3 rounded-xl border shadow-xs flex items-center justify-between gap-2 transition-all cursor-pointer">
                    <span x-show="totalPendingCount > 0"
                          x-cloak
                          class="absolute -top-2 -right-2 min-w-[22px] h-[22px] px-1.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold flex items-center justify-center shadow-sm ring-2 ring-white"
                          x-text="totalPendingCount"></span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider"
                           :class="currentType === 'ALL' ? 'text-amber-800' : 'text-slate-500'">Semua</p>
                        <h3 class="text-xl font-extrabold text-slate-900 mt-0.5">
                            <span x-text="totalPendingCount"></span>
                            <span class="text-[11px] font-normal text-slate-400">total</span>
                        </h3>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                    </div>
                </button>
            @endif
        </div>

        <!-- Main Content Box -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">

            <!-- Penanda Kategori Aktif (Reaktif Client-Side) -->
            <div class="px-4 py-2 border-b flex items-center justify-between gap-2 text-xs font-extrabold"
                 :class="activeBannerClass">
                <div class="flex items-center gap-2">
                    <span x-text="activeCategoryTitle"></span>
                </div>
                <span class="text-[11px] font-mono opacity-80" x-text="filteredApprovals.length + ' dokumen'"></span>
            </div>
            
            <!-- Filter Toolbar (100% Client-Side) -->
            <div class="p-4 border-b border-slate-200 bg-slate-50/50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                
                <!-- Tabs Status -->
                <div class="flex items-center gap-1 bg-slate-200/60 p-1 rounded-xl">
                    <button type="button"
                            @click="setTab('pending')"
                            :class="currentTab === 'pending' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer">
                        <span>Menunggu Tindakan</span>
                        <span x-show="currentTypePendingCount > 0"
                              x-cloak
                              class="ml-1.5 px-1.5 py-0.2 bg-amber-500 text-white text-[10px] rounded-full font-bold"
                              x-text="currentTypePendingCount"></span>
                    </button>
                    <button type="button"
                            @click="setTab('history')"
                            :class="currentTab === 'history' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer">
                        <span>Riwayat Selesai</span>
                        <span class="ml-1 text-[10px] text-slate-400 font-mono" x-text="'(' + currentTypeHistoryCount + ')'"></span>
                    </button>
                    <button type="button"
                            @click="setTab('all')"
                            :class="currentTab === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer">
                        Semua
                    </button>
                </div>

                <!-- Search Input (Live Client-Side) -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="vd-search-wrap relative inline-flex items-center w-full sm:w-72">
                        <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" x-model="searchQuery" placeholder="Cari dokumen, toko, pengaju..."
                               class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-8 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none transition-all">
                        <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''"
                                class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Table Listing (100% Client-Side + Pagination) -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/70 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[10px]">
                            <th class="py-3 px-4">Dokumen</th>
                            <th class="py-3 px-4">Jenis Pengajuan</th>
                            <th class="py-3 px-4">Pihak Terkait &amp; Pemohon</th>
                            <th class="py-3 px-4 text-right">Nilai / Qty</th>
                            <th class="py-3 px-4">Alasan &amp; Keterangan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="item in paginatedApprovals" :key="'app-row-' + item.id">
                            <tr class="hover:bg-slate-50/80 transition-colors border-l-4" :class="rowAccentClass(item.approval_type)">
                                <!-- Nomor Dokumen & Tanggal -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-mono font-bold text-slate-900 block" x-text="item.doc_number"></span>
                                    <span class="text-[10px] text-slate-400 block mt-0.5" x-text="item.created_at_label"></span>
                                </td>

                                <!-- Jenis Pengajuan -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold border"
                                          :class="typeBadgeClass(item.approval_type)"
                                          x-text="typeBadgeLabel(item.approval_type)"></span>
                                </td>

                                <!-- Pihak Terkait & Pemohon -->
                                <td class="py-3.5 px-4">
                                    <template x-if="item.approval_type === 'STOCK_MOVEMENT' && getSmDetail(item.reference_id)">
                                        <div class="space-y-0.5">
                                            <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
                                                <span class="text-[10px] font-bold uppercase text-slate-400">Dari:</span>
                                                <span class="font-bold text-slate-900" x-text="getSmDetail(item.reference_id).source_warehouse_name"></span>
                                            </div>
                                            <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
                                                <span class="text-[10px] font-bold uppercase text-cyan-600">&rarr; Ke:</span>
                                                <span class="font-bold text-cyan-800" x-text="getSmDetail(item.reference_id).dest_warehouse_name"></span>
                                                <template x-if="getSmDetail(item.reference_id).is_sales_to_sales">
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">ANTAR SALES</span>
                                                </template>
                                            </div>
                                            <span class="text-[10px] text-slate-500 block">
                                                Diajukan: <strong class="font-medium text-slate-600" x-text="item.requestor_name"></strong>
                                            </span>
                                        </div>
                                    </template>
                                    <template x-if="!(item.approval_type === 'STOCK_MOVEMENT' && getSmDetail(item.reference_id))">
                                        <div>
                                            <span class="font-semibold text-slate-900 block" x-text="item.party_name"></span>
                                            <span class="text-[10px] text-slate-500 block mt-0.5">
                                                Diajukan: <strong class="font-medium text-slate-600" x-text="item.requestor_name"></strong>
                                            </span>
                                        </div>
                                    </template>
                                </td>

                                <!-- Nilai Nominal / Qty -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <template x-if="item.approval_type === 'STOCK_REQUEST'">
                                        <div>
                                            <span class="font-bold text-sky-800 block font-mono" x-text="formatNumber(item.requested_amount) + ' pcs'"></span>
                                            <span class="text-[10px] text-sky-600 font-medium">Total Qty</span>
                                        </div>
                                    </template>
                                    <template x-if="item.approval_type === 'STOCK_MOVEMENT'">
                                        <div>
                                            <span class="font-bold text-cyan-800 block font-mono" x-text="formatNumber(getSmDetail(item.reference_id)?.total_qty || 0) + ' pcs'"></span>
                                            <span class="text-[10px] text-cyan-600 font-medium" x-text="(getSmDetail(item.reference_id)?.items?.length || 0) + ' item'"></span>
                                        </div>
                                    </template>
                                    <template x-if="item.approval_type !== 'STOCK_REQUEST' && item.approval_type !== 'STOCK_MOVEMENT'">
                                        <div>
                                            <span class="font-bold text-slate-900 block font-mono" x-text="'Rp ' + formatNumber(item.requested_amount)"></span>
                                        </div>
                                    </template>
                                </td>

                                <!-- Alasan & Keterangan -->
                                <td class="py-3.5 px-4 max-w-xs">
                                    <template x-if="item.approval_type === 'STOCK_MOVEMENT' && getSmDetail(item.reference_id)?.items?.length">
                                        <div class="mb-1 space-y-0.5">
                                            <template x-for="(smIt, idx) in getSmDetail(item.reference_id).items.slice(0, 2)" :key="'sm-prev-' + item.id + '-' + idx">
                                                <div class="flex items-center justify-between gap-2 text-[10.5px] bg-cyan-50/70 border border-cyan-100 rounded px-2 py-0.5">
                                                    <span class="font-semibold text-slate-800 truncate" x-text="smIt.product_name"></span>
                                                    <span class="font-mono font-bold text-cyan-800 shrink-0" x-text="formatNumber(smIt.quantity) + ' ' + (smIt.uom || 'pcs')"></span>
                                                </div>
                                            </template>
                                            <template x-if="getSmDetail(item.reference_id).items.length > 2">
                                                <button type="button"
                                                        @click="openSmDetailModal(item)"
                                                        class="text-[10px] font-bold text-cyan-700 hover:text-cyan-900 underline cursor-pointer">
                                                    <span x-text="'+' + (getSmDetail(item.reference_id).items.length - 2) + ' item lainnya (lihat semua)'"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                    <p class="text-slate-600 text-[11px] leading-relaxed line-clamp-2" :title="item.description" x-text="item.description || '-'"></p>
                                    <template x-if="item.approver_notes && item.status !== 'PENDING'">
                                        <div class="mt-1.5 p-1.5 bg-slate-50 border border-slate-200 rounded text-[10px] text-slate-700">
                                            <span class="font-semibold text-slate-900">Catatan:</span>
                                            <span x-text="item.approver_notes"></span>
                                        </div>
                                    </template>
                                </td>

                                <!-- Status Badge -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <template x-if="item.status === 'PENDING'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Menunggu
                                        </span>
                                    </template>
                                    <template x-if="item.status === 'APPROVED'">
                                        <div>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Disetujui
                                            </span>
                                            <span class="block text-[9px] text-slate-400 mt-0.5" x-text="item.action_date_label"></span>
                                        </div>
                                    </template>
                                    <template x-if="item.status === 'REJECTED'">
                                        <div>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                Ditolak
                                            </span>
                                            <span class="block text-[9px] text-slate-400 mt-0.5" x-text="item.action_date_label"></span>
                                        </div>
                                    </template>
                                </td>

                                <!-- Aksi Tindakan -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <template x-if="item.status === 'PENDING' && item.approval_type === 'STOCK_REQUEST'">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button type="button"
                                                    @click="openSrqSendModal(item.reference_id)"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-sky-600 text-white hover:bg-sky-700 transition shadow-xs cursor-pointer">
                                                Proses &amp; Kirim
                                            </button>
                                            <button type="button"
                                                    @click="openSrqRejectModal(item.reference_id)"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 transition shadow-xs cursor-pointer">
                                                Tolak
                                            </button>
                                        </div>
                                    </template>
                                    <template x-if="item.status === 'PENDING' && item.approval_type !== 'STOCK_REQUEST'">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <template x-if="item.approval_type === 'STOCK_MOVEMENT' && getSmDetail(item.reference_id)">
                                                <button type="button"
                                                        @click="openSmDetailModal(item)"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-cyan-50 text-cyan-800 border border-cyan-200 hover:bg-cyan-100 transition shadow-xs cursor-pointer">
                                                    Detail
                                                </button>
                                            </template>
                                            <button type="button"
                                                    @click="openConfirmModal(item.id, item.doc_number, item.party_name, 'APPROVE', formatNumber(item.requested_amount), item.approval_type, item.reference_id)"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-xs cursor-pointer">
                                                Setujui
                                            </button>
                                            <button type="button"
                                                    @click="openConfirmModal(item.id, item.doc_number, item.party_name, 'REJECT', formatNumber(item.requested_amount), item.approval_type, item.reference_id)"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 transition shadow-xs cursor-pointer">
                                                Tolak
                                            </button>
                                        </div>
                                    </template>
                                    <template x-if="item.status !== 'PENDING'">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <template x-if="item.approval_type === 'STOCK_MOVEMENT' && getSmDetail(item.reference_id)">
                                                <button type="button"
                                                        @click="openSmDetailModal(item)"
                                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition cursor-pointer">
                                                    Lihat Detail
                                                </button>
                                            </template>
                                            <template x-if="!(item.approval_type === 'STOCK_MOVEMENT' && getSmDetail(item.reference_id))">
                                                <span class="text-[11px] text-slate-400 italic">Selesai</span>
                                            </template>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                        </template>

                        <template x-if="filteredApprovals.length === 0">
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <p class="text-xs font-semibold text-slate-500">Tidak ada pengajuan pada kategori ini.</p>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer (Client-Side) -->
            <div x-show="filteredApprovals.length > 0"
                 class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2 text-slate-600 font-medium">
                    <span>
                        Menampilkan
                        <strong class="text-slate-900" x-text="pageStartIndex"></strong> -
                        <strong class="text-slate-900" x-text="pageEndIndex"></strong>
                        dari <strong class="text-slate-900" x-text="filteredApprovals.length.toLocaleString('id-ID')"></strong> data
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
                    <template x-for="p in visiblePages" :key="'app-pg-' + p">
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

        <!-- Modal Konfirmasi Otorisasi (Approve / Reject) -->
        <div x-show="modalOpen" 
             x-cloak 
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-lg w-full p-6 text-left"
                 @click.away="modalOpen = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">
                
                <form action="{{ route('approvals.process') }}" method="POST" data-no-loading>
                    @csrf
                    <input type="hidden" name="approval_id" :value="selectedId">
                    <input type="hidden" name="action" :value="selectedAction">

                    <!-- Modal Header (Tegas per Jenis Approval) -->
                    <div class="flex items-start gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                             :class="selectedAction === 'APPROVE' ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-rose-50 text-rose-600 border border-rose-100'">
                            <template x-if="selectedAction === 'APPROVE'">
                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                            </template>
                            <template x-if="selectedAction === 'REJECT'">
                                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            </template>
                        </div>
                        <div>
                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider mb-1"
                                  :class="selectedType === 'STOCK_MOVEMENT' ? 'bg-cyan-100 text-cyan-800' : (selectedType === 'SALES_ORDER' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700')"
                                  x-text="selectedTypeLabel"></span>
                            <h4 class="text-base font-extrabold text-slate-900" 
                                x-text="(selectedAction === 'APPROVE' ? 'Setujui ' : 'Tolak ') + selectedTypeLabel"></h4>
                        </div>
                    </div>

                    <!-- Document Brief -->
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 mb-3 text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nomor Dokumen:</span>
                            <span class="font-mono font-bold text-slate-900" x-text="selectedDoc"></span>
                        </div>
                        <template x-if="selectedType === 'STOCK_MOVEMENT' && activeSm">
                            <div class="space-y-1.5 pt-1 border-t border-slate-200">
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">Dari Gudang:</span>
                                    <span class="font-bold text-slate-900 text-right" x-text="activeSm.source_warehouse_name"></span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">Ke Gudang:</span>
                                    <span class="font-bold text-cyan-800 text-right" x-text="activeSm.dest_warehouse_name"></span>
                                </div>
                                <template x-if="activeSm.is_sales_to_sales">
                                    <div class="pt-0.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-extrabold">
                                            TRANSFER ANTAR SALES (MOBILE)
                                        </span>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="!(selectedType === 'STOCK_MOVEMENT' && activeSm)">
                            <div class="space-y-1.5">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Pihak / Outlet:</span>
                                    <span class="font-semibold text-slate-900" x-text="selectedParty"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Nilai Transaksi:</span>
                                    <span class="font-mono font-bold text-slate-900" x-text="'Rp ' + selectedAmount"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Detail Item Mutasi Stok (SM) -->
                    <template x-if="selectedType === 'STOCK_MOVEMENT' && activeSm && activeSm.items && activeSm.items.length > 0">
                        <div class="mb-4 border border-cyan-200 rounded-xl overflow-hidden">
                            <div class="px-3 py-1.5 bg-cyan-50 border-b border-cyan-200 flex items-center justify-between text-[11px] font-bold text-cyan-900">
                                <span>Rincian Barang Dipindahkan</span>
                                <span class="font-mono" x-text="'Total ' + activeSm.total_qty + ' pcs'"></span>
                            </div>
                            <div class="max-h-36 overflow-y-auto divide-y divide-slate-100 text-xs">
                                <template x-for="(it, idx) in activeSm.items" :key="'sm-cf-it-' + idx">
                                    <div class="px-3 py-1.5 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-800 block truncate" x-text="it.product_name"></span>
                                            <span class="text-[10px] font-mono text-slate-400" x-text="it.sku"></span>
                                        </div>
                                        <span class="font-mono font-extrabold text-slate-900 shrink-0" x-text="Number(it.quantity).toLocaleString('id-ID') + ' ' + it.uom"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Notes Input -->
                    <div class="mb-5">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Catatan / Catatan Evaluasi Otorisator
                            <span class="text-slate-400 font-normal" x-show="selectedAction === 'APPROVE'">(Opsional)</span>
                            <span class="text-rose-500 font-bold" x-show="selectedAction === 'REJECT'">* Alasan penolakan</span>
                        </label>
                        <textarea name="notes" rows="3" 
                                  class="w-full text-xs border border-slate-200 rounded-lg p-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-400"
                                  :placeholder="selectedAction === 'APPROVE' ? 'Masukkan catatan bila diperlukan (misal: Disetujui dengan syarat tempo maks 14 hari)...' : 'Masukkan alasan penolakan dokumen pengajuan...'"></textarea>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="modalOpen = false" 
                                class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                            Batal
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 rounded-lg text-xs font-semibold text-white transition shadow-xs flex items-center gap-1.5"
                                :class="selectedAction === 'APPROVE' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'">
                            <span x-text="selectedAction === 'APPROVE' ? 'Setujui Dokumen' : 'Tolak Dokumen'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Kirim Cepat Request Stok (Quick SM) langsung dari Pusat Approval -->
        <div x-show="srqSendModalOpen" x-cloak
             @click.self="srqSendModalOpen = false"
             class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden" @click.stop>
                <div class="px-5 py-4 bg-sky-50 border-b border-sky-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                            <i data-lucide="send" class="w-4 h-4 text-sky-600"></i>
                            <span>Proses &amp; Kirim Cepat Request Stok (Quick SM)</span>
                        </h3>
                        <p class="text-[11px] text-slate-600 mt-0.5" x-text="activeSrq ? (activeSrq.doc_number + ' • ' + activeSrq.sales_name + ' [' + activeSrq.sales_code + ']') : ''"></p>
                    </div>
                    <button type="button" @click="srqSendModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST"
                      :action="activeSrq ? `{{ url('inventory/stock-requests') }}/${activeSrq.id}/send` : '#'"
                      data-loading-title="Menerbitkan SM Cepat"
                      data-loading-sub="Memindahkan stok dari Gudang Sumber ke Gudang Sales..."
                      data-doctype="SM">
                    @csrf
                    <input type="hidden" name="redirect_to" value="approvals">

                    <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto">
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
                                    <template x-for="wh in eligibleSourceWarehouses" :key="'app-src-wh-' + wh.id">
                                        <option :value="String(wh.id)" x-text="'[' + wh.type + '] ' + wh.name"></option>
                                    </template>
                                </select>
                                <p x-show="activeSrq && eligibleSourceWarehouses.length === 0" class="text-[11px] text-rose-600 font-semibold mt-1">
                                    Tidak ditemukan Gudang MAIN/INVENTORY aktif pada TAP ini.
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Gudang Tujuan (Sales)</label>
                                <div class="w-full text-xs font-extrabold text-sky-900 bg-sky-50 border border-sky-200 rounded-xl px-3 py-2.5"
                                     x-text="activeSrq ? activeSrq.dest_warehouse_name : '-'"></div>
                                <div class="text-[10px] text-slate-400 mt-1" x-text="activeSrq ? (activeSrq.tap_name + ' • ' + activeSrq.cluster_name) : ''"></div>
                            </div>
                        </div>

                        <!-- Tabel Cek Stok Tersedia per Item -->
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3">Produk</th>
                                        <th class="py-2 px-3 text-right">Qty Diminta</th>
                                        <th class="py-2 px-3 text-right">Stok Sumber</th>
                                        <th class="py-2 px-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="it in (activeSrq ? activeSrq.items : [])" :key="'app-srq-it-' + it.product_id">
                                        <tr>
                                            <td class="py-2 px-3">
                                                <div class="font-bold text-slate-900" x-text="it.product_name"></div>
                                                <div class="text-[10px] font-mono text-slate-400" x-text="it.sku"></div>
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono font-extrabold text-slate-900" x-text="Number(it.quantity).toLocaleString('id-ID') + ' ' + it.uom"></td>
                                            <td class="py-2 px-3 text-right font-mono font-bold"
                                                :class="!selectedSourceWhId ? 'text-slate-400' : (getAvailableStock(it.product_id) >= Number(it.quantity) ? 'text-emerald-700' : 'text-rose-600')"
                                                x-text="selectedSourceWhId ? (getAvailableStock(it.product_id).toLocaleString('id-ID') + ' ' + it.uom) : '-'"></td>
                                            <td class="py-2 px-3 text-center">
                                                <template x-if="!selectedSourceWhId">
                                                    <span class="text-[10px] text-slate-400">Pilih gudang</span>
                                                </template>
                                                <template x-if="selectedSourceWhId && getAvailableStock(it.product_id) >= Number(it.quantity)">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Cukup</span>
                                                </template>
                                                <template x-if="selectedSourceWhId && getAvailableStock(it.product_id) < Number(it.quantity)">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Kurang</span>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Pengiriman (Opsional)</label>
                            <input type="text" name="admin_notes" placeholder="Contoh: Stok fisik sudah dicek dan diserahkan..."
                                   class="w-full text-xs bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:border-sky-500">
                        </div>
                    </div>

                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="srqSendModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="!selectedSourceWhId || hasInsufficientStock"
                                :class="(!selectedSourceWhId || hasInsufficientStock) ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-sky-600 hover:bg-sky-700'"
                                class="px-4 py-2 text-white rounded-xl text-xs font-extrabold flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            <span>Setujui &amp; Kirim SM Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak Request Stok langsung dari Pusat Approval -->
        <div x-show="srqRejectModalOpen" x-cloak
             @click.self="srqRejectModalOpen = false"
             class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden" @click.stop>
                <div class="px-5 py-4 bg-rose-50 border-b border-rose-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-rose-900 text-sm">Tolak Request Stok Sales</h3>
                        <p class="text-[11px] text-rose-700" x-text="activeSrq ? (activeSrq.doc_number + ' • ' + activeSrq.sales_name) : ''"></p>
                    </div>
                    <button type="button" @click="srqRejectModalOpen = false" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST"
                      :action="activeSrq ? `{{ url('inventory/stock-requests') }}/${activeSrq.id}/reject` : '#'"
                      data-loading-title="Memproses Penolakan"
                      data-loading-sub="Mengirim notifikasi penolakan ke Sales..."
                      data-doctype="SRQ">
                    @csrf
                    <input type="hidden" name="redirect_to" value="approvals">
                    <div class="p-5 space-y-3">
                        <p class="text-xs text-slate-600">
                            Notifikasi penolakan akan dikirim ke <strong>Sales</strong>. Sales dapat mengedit &amp; mengajukan ulang request stoknya.
                        </p>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                            <textarea name="reason" rows="3" required placeholder="Contoh: Stok fisik di gudang sedang kosong, silakan kurangi qty..." class="w-full text-xs font-medium bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:border-rose-500"></textarea>
                        </div>
                    </div>

                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="srqRejectModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold cursor-pointer">
                            Ya, Tolak Request
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Detail Mutasi Stok (SM): Gudang Asal -> Tujuan + Daftar Item & Qty -->
        <div x-show="smDetailModalOpen"
             x-cloak
             @keydown.escape.window="smDetailModalOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
             x-transition.opacity>
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-2xl w-full max-h-[88vh] flex flex-col overflow-hidden text-left"
                 @click.away="smDetailModalOpen = false">
                <!-- Header -->
                <div class="px-5 py-4 border-b border-slate-100 bg-cyan-50/70 flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-cyan-600 text-white uppercase">Mutasi Stok (SM)</span>
                            <span class="font-mono font-extrabold text-sm text-slate-900" x-text="smDetailItem?.doc_number || '-'"></span>
                            <template x-if="smDetailData?.is_sales_to_sales">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">ANTAR SALES (MOBILE)</span>
                            </template>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Diajukan oleh <strong class="text-slate-700" x-text="smDetailItem?.requestor_name || '-'"></strong>
                            &bull; <span x-text="smDetailItem?.created_at_label || '-'"></span>
                        </p>
                    </div>
                    <button type="button" @click="smDetailModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- Body -->
                <div class="p-5 overflow-y-auto space-y-4">
                    <!-- Rute Gudang Asal -> Tujuan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-xs">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Dari Gudang Asal</span>
                            <span class="font-extrabold text-slate-900 block mt-0.5" x-text="smDetailData?.source_warehouse_name || '-'"></span>
                            <span class="text-[10px] font-mono text-slate-500" x-text="smDetailData?.source_warehouse_type || ''"></span>
                        </div>
                        <div class="sm:border-l sm:border-slate-200 sm:pl-3">
                            <span class="text-[10px] font-bold uppercase text-cyan-600 block">&rarr; Ke Gudang Tujuan</span>
                            <span class="font-extrabold text-cyan-900 block mt-0.5" x-text="smDetailData?.dest_warehouse_name || '-'"></span>
                            <span class="text-[10px] font-mono text-cyan-700" x-text="smDetailData?.dest_warehouse_type || ''"></span>
                        </div>
                    </div>

                    <!-- Daftar Barang & Qty -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-extrabold text-slate-800">Daftar Barang Mutasi</span>
                            <span class="text-[11px] font-mono font-bold text-cyan-800" x-text="(smDetailData?.items?.length || 0) + ' item • Total ' + formatNumber(smDetailData?.total_qty || 0) + ' pcs'"></span>
                        </div>
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-600 font-bold text-[10px] uppercase border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3 w-10 text-center">No</th>
                                        <th class="py-2 px-3">Produk &amp; SKU</th>
                                        <th class="py-2 px-3 text-right w-28">Qty</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(it, idx) in (smDetailData?.items || [])" :key="'smd-it-' + idx">
                                        <tr class="hover:bg-slate-50">
                                            <td class="py-2.5 px-3 text-center font-mono text-slate-400" x-text="idx + 1"></td>
                                            <td class="py-2.5 px-3">
                                                <span class="font-bold text-slate-900 block" x-text="it.product_name"></span>
                                                <span class="font-mono text-[10px] text-slate-400" x-text="it.sku"></span>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono font-extrabold text-cyan-800 whitespace-nowrap" x-text="formatNumber(it.quantity) + ' ' + (it.uom || 'pcs')"></td>
                                        </tr>
                                    </template>
                                    <template x-if="!smDetailData?.items?.length">
                                        <tr>
                                            <td colspan="3" class="py-6 text-center text-slate-400 italic">Tidak ada detail item pada mutasi ini.</td>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot class="bg-slate-50 border-t border-slate-200 font-bold">
                                    <tr>
                                        <td colspan="2" class="py-2.5 px-3 text-right text-slate-600">Total Qty Mutasi:</td>
                                        <td class="py-2.5 px-3 text-right font-mono text-cyan-900" x-text="formatNumber(smDetailData?.total_qty || 0) + ' pcs'"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Catatan -->
                    <template x-if="smDetailData?.notes || smDetailItem?.description">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                            <span class="font-bold text-slate-900 block mb-0.5">Keterangan:</span>
                            <span x-text="smDetailData?.notes || smDetailItem?.description"></span>
                        </div>
                    </template>
                </div>

                <!-- Footer -->
                <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
                    <button type="button" @click="smDetailModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                        Tutup
                    </button>
                    <template x-if="smDetailItem && smDetailItem.status === 'PENDING'">
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="smDetailModalOpen = false; openConfirmModal(smDetailItem.id, smDetailItem.doc_number, smDetailItem.party_name, 'REJECT', formatNumber(smDetailItem.requested_amount), smDetailItem.approval_type, smDetailItem.reference_id)"
                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 cursor-pointer">
                                Tolak
                            </button>
                            <button type="button"
                                    @click="smDetailModalOpen = false; openConfirmModal(smDetailItem.id, smDetailItem.doc_number, smDetailItem.party_name, 'APPROVE', formatNumber(smDetailItem.requested_amount), smDetailItem.approval_type, smDetailItem.reference_id)"
                                    class="px-4 py-2 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">
                                Setujui Mutasi
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div>

    <script>
        function approvalCenter() {
            return {
                // Client-Side Data & Filter State (0 Reload!)
                allApprovals: @json($approvalsJson ?? []),
                currentTab: @json($currentTab ?? 'pending'),
                currentType: @json($currentType ?? 'ALL'),
                searchQuery: @json($search ?? ''),
                currentPage: 1,
                perPage: 15,

                modalOpen: false,
                selectedId: null,
                selectedDoc: '',
                selectedParty: '',
                selectedAction: 'APPROVE',
                selectedAmount: '',
                selectedType: '',

                // State Modal Request Stok (SRQ) & Detail Mutasi Stok (SM)
                srqDetailsMap: @json($srqDetailsMap ?? (object) []),
                smDetailsMap: @json($smDetailsMap ?? (object) []),
                allSourceWarehouses: @json($sourceWarehouses ?? []),
                stockBalancesMap: @json($stockBalancesMap ?? (object) []),
                srqSendModalOpen: false,
                srqRejectModalOpen: false,
                smDetailModalOpen: false,
                smDetailItem: null,
                smDetailData: null,
                activeSrq: null,
                activeSm: null,
                selectedSourceWhId: '',

                getSmDetail(refId) {
                    if (!refId) return null;
                    return this.smDetailsMap[refId] || this.smDetailsMap[String(refId)] || null;
                },

                openSmDetailModal(item) {
                    const detail = this.getSmDetail(item.reference_id);
                    if (!detail) return;
                    this.smDetailItem = item;
                    this.smDetailData = detail;
                    this.smDetailModalOpen = true;
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                init() {
                    this.$watch('searchQuery', () => { this.currentPage = 1; });
                    this.$watch('perPage', () => { this.currentPage = 1; });
                },

                setType(t) {
                    this.currentType = t;
                    this.currentPage = 1;
                },

                setTab(tab) {
                    this.currentTab = tab;
                    this.currentPage = 1;
                },

                countPendingByType(type) {
                    return this.allApprovals.filter(a => a.status === 'PENDING' && a.approval_type === type).length;
                },

                get totalPendingCount() {
                    return this.allApprovals.filter(a => a.status === 'PENDING').length;
                },

                get currentTypePendingCount() {
                    return this.allApprovals.filter(a =>
                        a.status === 'PENDING' && (this.currentType === 'ALL' || a.approval_type === this.currentType)
                    ).length;
                },

                get currentTypeHistoryCount() {
                    return this.allApprovals.filter(a =>
                        (a.status === 'APPROVED' || a.status === 'REJECTED') && (this.currentType === 'ALL' || a.approval_type === this.currentType)
                    ).length;
                },

                get filteredApprovals() {
                    const q = (this.searchQuery || '').trim().toLowerCase();
                    return this.allApprovals.filter(a => {
                        if (this.currentTab === 'pending' && a.status !== 'PENDING') return false;
                        if (this.currentTab === 'history' && a.status !== 'APPROVED' && a.status !== 'REJECTED') return false;
                        if (this.currentType !== 'ALL' && a.approval_type !== this.currentType) return false;
                        if (q) {
                            const sm = a.approval_type === 'STOCK_MOVEMENT' ? this.getSmDetail(a.reference_id) : null;
                            const smParts = sm ? [
                                sm.source_warehouse_name,
                                sm.dest_warehouse_name,
                                ...(sm.items || []).map(it => (it.product_name || '') + ' ' + (it.sku || ''))
                            ] : [];
                            const hay = [a.doc_number, a.party_name, a.requestor_name, a.description, ...smParts].join(' ').toLowerCase();
                            if (!hay.includes(q)) return false;
                        }
                        return true;
                    });
                },

                get totalPages() {
                    return Math.max(1, Math.ceil(this.filteredApprovals.length / (Number(this.perPage) || 15)));
                },

                get paginatedApprovals() {
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    const start = (page - 1) * size;
                    return this.filteredApprovals.slice(start, start + size);
                },

                get pageStartIndex() {
                    if (this.filteredApprovals.length === 0) return 0;
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    return (page - 1) * size + 1;
                },

                get pageEndIndex() {
                    const size = Number(this.perPage) || 15;
                    const page = Math.min(this.currentPage, this.totalPages);
                    return Math.min(page * size, this.filteredApprovals.length);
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

                formatNumber(val) {
                    return Number(val || 0).toLocaleString('id-ID');
                },

                get activeCategoryTitle() {
                    const map = {
                        'STOCK_REQUEST': 'REQUEST STOK SALES (SRQ)',
                        'STOCK_MOVEMENT': 'MUTASI STOK (SM)',
                        'SALES_ORDER': 'SALES ORDER (SO)',
                        'CREDIT_LIMIT': 'PLAFON KREDIT TOKO',
                        'PURCHASE_ORDER': 'PURCHASE ORDER (PO)',
                        'ALL': 'SEMUA JENIS',
                    };
                    return map[this.currentType] || this.currentType;
                },

                get activeBannerClass() {
                    const map = {
                        'STOCK_REQUEST': 'bg-sky-50 border-sky-200 text-sky-900',
                        'STOCK_MOVEMENT': 'bg-cyan-50 border-cyan-200 text-cyan-900',
                        'SALES_ORDER': 'bg-blue-50 border-blue-200 text-blue-900',
                        'CREDIT_LIMIT': 'bg-purple-50 border-purple-200 text-purple-900',
                        'PURCHASE_ORDER': 'bg-emerald-50 border-emerald-200 text-emerald-900',
                        'ALL': 'bg-amber-50 border-amber-200 text-amber-900',
                    };
                    return map[this.currentType] || 'bg-slate-50 border-slate-200 text-slate-800';
                },

                rowAccentClass(type) {
                    const map = {
                        'STOCK_REQUEST': 'border-l-sky-500',
                        'STOCK_MOVEMENT': 'border-l-cyan-500',
                        'SALES_ORDER': 'border-l-blue-500',
                        'CREDIT_LIMIT': 'border-l-purple-500',
                        'PURCHASE_ORDER': 'border-l-emerald-500',
                    };
                    return map[type] || 'border-l-slate-300';
                },

                typeBadgeClass(type) {
                    const map = {
                        'STOCK_REQUEST': 'bg-sky-50 text-sky-800 border-sky-200',
                        'STOCK_MOVEMENT': 'bg-cyan-50 text-cyan-800 border-cyan-200',
                        'SALES_ORDER': 'bg-blue-50 text-blue-700 border-blue-200',
                        'CREDIT_LIMIT': 'bg-purple-50 text-purple-700 border-purple-200',
                        'PURCHASE_ORDER': 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    };
                    return map[type] || 'bg-slate-100 text-slate-700 border-slate-200';
                },

                typeBadgeLabel(type) {
                    const map = {
                        'STOCK_REQUEST': 'Request Stok (SRQ)',
                        'STOCK_MOVEMENT': 'Mutasi Stok (SM)',
                        'SALES_ORDER': 'Sales Order (SO)',
                        'CREDIT_LIMIT': 'Plafon Kredit',
                        'PURCHASE_ORDER': 'PO Principal',
                    };
                    return map[type] || type;
                },

                get selectedTypeLabel() {
                    const map = {
                        'STOCK_MOVEMENT': 'Mutasi Stok (SM)',
                        'SALES_ORDER': 'Sales Order (SO)',
                        'CREDIT_LIMIT': 'Plafon Kredit Toko',
                        'PURCHASE_ORDER': 'Purchase Order (PO)',
                        'STOCK_REQUEST': 'Request Stok (SRQ)',
                    };
                    return map[this.selectedType] || this.selectedType || 'Dokumen';
                },

                get eligibleSourceWarehouses() {
                    if (!this.activeSrq || !this.activeSrq.tap_id) return [];
                    const tapId = String(this.activeSrq.tap_id);
                    return this.allSourceWarehouses.filter(w => String(w.tap_id) === tapId);
                },

                getAvailableStock(productId) {
                    if (!this.selectedSourceWhId) return 0;
                    const whMap = this.stockBalancesMap[this.selectedSourceWhId] || {};
                    return Number(whMap[productId] || 0);
                },

                get hasInsufficientStock() {
                    if (!this.activeSrq || !this.selectedSourceWhId) return false;
                    return (this.activeSrq.items || []).some(it => this.getAvailableStock(it.product_id) < Number(it.quantity));
                },

                openSrqSendModal(srqId) {
                    const detail = this.srqDetailsMap[srqId] || this.srqDetailsMap[String(srqId)] || null;
                    if (!detail) return;
                    this.activeSrq = detail;
                    this.selectedSourceWhId = '';
                    this.srqRejectModalOpen = false;
                    this.srqSendModalOpen = true;
                    this.$nextTick(() => {
                        if (this.eligibleSourceWarehouses.length === 1) {
                            this.selectedSourceWhId = String(this.eligibleSourceWarehouses[0].id);
                        }
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                openSrqRejectModal(srqId) {
                    const detail = this.srqDetailsMap[srqId] || this.srqDetailsMap[String(srqId)] || null;
                    if (!detail) return;
                    this.activeSrq = detail;
                    this.srqSendModalOpen = false;
                    this.srqRejectModalOpen = true;
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                openConfirmModal(id, doc, party, action, amount, type, refId = 0) {
                    this.selectedId = id;
                    this.selectedDoc = doc;
                    this.selectedParty = party;
                    this.selectedAction = action;
                    this.selectedAmount = amount;
                    this.selectedType = type;
                    this.activeSm = (type === 'STOCK_MOVEMENT' && refId)
                        ? (this.smDetailsMap[refId] || this.smDetailsMap[String(refId)] || null)
                        : null;
                    this.modalOpen = true;

                    this.$nextTick(() => {
                        if (window.lucide) {
                            window.lucide.createIcons();
                        }
                    });
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</x-app-layout>
