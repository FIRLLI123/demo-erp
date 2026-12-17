@extends('layouts.app')

@section('content')
<div x-data="consignmentWebApp()" class="space-y-6">
    <!-- KPI Ringkasan Konsinyasi (Tema Deep Teal + Amber) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-teal-700 to-teal-900 text-white rounded-2xl p-5 shadow-md">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-teal-200">Konsinyasi Aktif</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-white/15 text-teal-100">OPEN</span>
            </div>
            <div class="text-2xl font-extrabold">{{ number_format($summary['open_count']) }} Outlet</div>
            <div class="text-xs text-teal-200 mt-1">{{ number_format($summary['open_qty']) }} pcs sedang dititipkan</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Estimasi Nilai Titip</span>
                <span class="w-2.5 h-2.5 rounded-full bg-teal-600"></span>
            </div>
            <div class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($summary['open_estimated_total'], 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-1">Barang aktif di outlet</div>
        </div>

        <div class="bg-white rounded-2xl border {{ $summary['expired_count'] > 0 ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }} p-5 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider {{ $summary['expired_count'] > 0 ? 'text-rose-700' : 'text-slate-500' }}">Melewati Expired</span>
                <span class="w-2.5 h-2.5 rounded-full {{ $summary['expired_count'] > 0 ? 'bg-rose-600 animate-pulse' : 'bg-slate-300' }}"></span>
            </div>
            <div class="text-2xl font-extrabold {{ $summary['expired_count'] > 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ number_format($summary['expired_count']) }} Dokumen</div>
            <div class="text-xs text-slate-500 mt-1">Perlu tindak lanjut SO / Retur</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Realisasi (SO / Retur)</span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
            </div>
            <div class="text-xl font-extrabold text-slate-900">
                <span class="text-emerald-700">{{ number_format($summary['sold_qty']) }}</span>
                <span class="text-slate-300 mx-1">/</span>
                <span class="text-amber-700">{{ number_format($summary['returned_qty']) }}</span>
                <span class="text-xs font-semibold text-slate-400">pcs</span>
            </div>
            <div class="text-xs text-slate-500 mt-1">Terjual jadi SO / Diretur (RK)</div>
        </div>
    </div>

    <!-- Filter Bar (Client-Side Instant) -->
    <div class="bg-slate-200/75 rounded-2xl border border-slate-300 p-4 shadow-xs space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-1.5 flex-wrap">
                <button type="button" @click="statusFilter = 'ALL'"
                        :class="statusFilter === 'ALL' ? 'bg-teal-700 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    Semua (<span x-text="rows.length"></span>)
                </button>
                <button type="button" @click="statusFilter = 'OPEN'"
                        :class="statusFilter === 'OPEN' ? 'bg-teal-700 text-white' : 'bg-white text-teal-800 border border-teal-300 hover:bg-teal-50'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    Aktif (OPEN)
                </button>
                <button type="button" @click="statusFilter = 'EXPIRED'"
                        :class="statusFilter === 'EXPIRED' ? 'bg-rose-600 text-white' : 'bg-white text-rose-700 border border-rose-300 hover:bg-rose-50'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    Expired
                </button>
                <button type="button" @click="statusFilter = 'SOLD'"
                        :class="statusFilter === 'SOLD' ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-700 border border-emerald-300 hover:bg-emerald-50'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    Terjual Habis
                </button>
                <button type="button" @click="statusFilter = 'PARTIAL_RETURNED'"
                        :class="statusFilter === 'PARTIAL_RETURNED' ? 'bg-sky-600 text-white' : 'bg-white text-sky-700 border border-sky-300 hover:bg-sky-50'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    SO + Retur Sisa
                </button>
                <button type="button" @click="statusFilter = 'RETURNED'"
                        :class="statusFilter === 'RETURNED' ? 'bg-amber-600 text-white' : 'bg-white text-amber-800 border border-amber-300 hover:bg-amber-50'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    Diretur Semua
                </button>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <select x-model="salesFilter" class="text-xs font-bold bg-white border border-slate-400 rounded-xl px-3 py-2 text-slate-800">
                    <option value="ALL">Semua Sales</option>
                    @foreach($salesList as $sl)
                        <option value="{{ $sl['id'] }}">{{ $sl['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Tabel Data Konsinyasi -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="text-xs font-extrabold text-slate-800">Daftar Transaksi Konsinyasi (KN / RK)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200 text-slate-700" x-text="filteredRows.length + ' data'"></span>
            </div>
            <x-search-input model="search" placeholder="Cari KN / SO / RK / Outlet / Sales..." width="w-full sm:w-80" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Dokumen KN & Tanggal</th>
                        <th class="py-3.5 px-4">Outlet & Sales</th>
                        <th class="py-3.5 px-4 text-center">Expired</th>
                        <th class="py-3.5 px-4 text-center">Qty (Titip / SO / Retur)</th>
                        <th class="py-3.5 px-4">Ref Hasil (SO / RK)</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="row in filteredRows" :key="row.id">
                        <tr class="hover:bg-teal-50/30 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-mono font-extrabold text-teal-800" x-text="row.doc_number"></div>
                                <div class="text-[11px] text-slate-400 mt-0.5" x-text="row.consignment_datetime_label"></div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900" x-text="row.customer_name"></div>
                                <div class="text-[11px] text-slate-500">
                                    <span x-text="row.sales_name"></span>
                                    <span class="mx-1">&bull;</span>
                                    <span x-text="row.tap_name"></span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold"
                                      :class="row.is_expired ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700'"
                                      x-text="row.expired_date_label"></span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono whitespace-nowrap">
                                <span class="font-extrabold text-teal-800" x-text="row.total_qty"></span>
                                <span class="text-slate-300 mx-1">/</span>
                                <span class="font-bold text-emerald-700" x-text="row.sold_qty"></span>
                                <span class="text-slate-300 mx-1">/</span>
                                <span class="font-bold text-amber-700" x-text="row.returned_qty"></span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex flex-col gap-1">
                                    <template x-if="row.so_number">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 w-fit">
                                            <span x-text="row.so_number"></span>
                                            <span x-text="'(Rp ' + Number(row.so_grand_total || 0).toLocaleString('id-ID') + ')'"></span>
                                        </span>
                                    </template>
                                    <template x-if="row.return_doc_number">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-amber-50 text-amber-800 border border-amber-200 w-fit"
                                              x-text="row.return_doc_number"></span>
                                    </template>
                                    <template x-if="!row.so_number && !row.return_doc_number">
                                        <span class="text-[11px] text-slate-400">Belum diselesaikan</span>
                                    </template>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold"
                                      :class="statusBadgeClass(row)"
                                      x-text="statusText(row)"></span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="openDetail(row)"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 cursor-pointer">
                                        Detail
                                    </button>
                                    <template x-if="row.photo_url">
                                        <button type="button" @click="openPhoto(row)"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 cursor-pointer">
                                            Foto
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredRows.length === 0">
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400 font-medium">
                                Belum ada data konsinyasi yang sesuai filter.
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Detail Item Konsinyasi -->
    <template x-if="detailRow">
        <div @click.self="detailRow = null" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-5 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="text-xs font-mono font-extrabold text-teal-700" x-text="detailRow.doc_number"></div>
                        <h3 class="text-base font-extrabold text-slate-900" x-text="detailRow.customer_name"></h3>
                        <p class="text-[11px] text-slate-500" x-text="detailRow.sales_name + ' • ' + detailRow.consignment_datetime_label"></p>
                    </div>
                    <button type="button" @click="detailRow = null" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] uppercase font-bold text-slate-500 border-b">
                                <th class="py-2 px-2 text-left">Produk</th>
                                <th class="py-2 px-2 text-right">Titip</th>
                                <th class="py-2 px-2 text-right">SO</th>
                                <th class="py-2 px-2 text-right">Retur</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(it, idx) in detailRow.items" :key="idx">
                                <tr>
                                    <td class="py-2 px-2 font-semibold text-slate-800" x-text="it.product_name"></td>
                                    <td class="py-2 px-2 text-right font-mono font-bold text-teal-800" x-text="it.qty_consigned + ' ' + it.uom"></td>
                                    <td class="py-2 px-2 text-right font-mono font-bold text-emerald-700" x-text="it.qty_sold"></td>
                                    <td class="py-2 px-2 text-right font-mono font-bold text-amber-700" x-text="it.qty_returned"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <template x-if="detailRow.settled_at_label">
                    <div class="text-[11px] text-slate-500 bg-slate-50 rounded-xl px-3 py-2">
                        Diselesaikan pada: <strong class="text-slate-800" x-text="detailRow.settled_at_label"></strong>
                    </div>
                </template>
                <template x-if="detailRow.notes">
                    <div class="text-[11px] text-slate-600 italic" x-text="'Catatan: ' + detailRow.notes"></div>
                </template>
            </div>
        </div>
    </template>

    <!-- Modal Preview Foto Bukti Kamera -->
    <template x-if="photoRow">
        <div @click.self="photoRow = null" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-2xl border border-slate-700 max-w-xl w-full overflow-hidden shadow-2xl">
                <div class="flex items-center justify-between px-4 py-3 border-b border-slate-800">
                    <div class="text-xs font-bold text-white" x-text="'Bukti Foto • ' + photoRow.doc_number + ' (' + photoRow.customer_name + ')'"></div>
                    <button type="button" @click="photoRow = null" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
                </div>
                <div class="p-3 bg-black flex items-center justify-center">
                    <img :src="photoRow.photo_url" alt="Bukti Foto Konsinyasi" class="max-h-[70vh] w-auto object-contain rounded-lg">
                </div>
            </div>
        </div>
    </template>
</div>

@push('scripts')
<script>
    function consignmentWebApp() {
        return {
            rows: @json($consignments),
            statusFilter: 'ALL',
            salesFilter: 'ALL',
            search: '',
            detailRow: null,
            photoRow: null,

            get filteredRows() {
                const q = this.search.trim().toLowerCase();
                return this.rows.filter(r => {
                    if (this.statusFilter === 'EXPIRED') {
                        if (!r.is_expired) return false;
                    } else if (this.statusFilter !== 'ALL' && r.status !== this.statusFilter) {
                        return false;
                    }
                    if (this.salesFilter !== 'ALL' && String(r.sales_id) !== String(this.salesFilter)) {
                        return false;
                    }
                    if (q) {
                        const hay = [r.doc_number, r.so_number, r.return_doc_number, r.customer_name, r.customer_code, r.sales_name, r.tap_name].join(' ').toLowerCase();
                        if (!hay.includes(q)) return false;
                    }
                    return true;
                });
            },

            statusText(r) {
                if (r.status === 'OPEN') return r.is_expired ? 'EXPIRED' : 'AKTIF';
                if (r.status === 'SOLD') return 'TERJUAL HABIS';
                if (r.status === 'PARTIAL_RETURNED') return 'SO + RETUR';
                if (r.status === 'RETURNED') return 'DIRETUR';
                return r.status;
            },

            statusBadgeClass(r) {
                if (r.status === 'OPEN') return r.is_expired ? 'bg-rose-100 text-rose-700' : 'bg-teal-100 text-teal-800';
                if (r.status === 'SOLD') return 'bg-emerald-100 text-emerald-700';
                if (r.status === 'PARTIAL_RETURNED') return 'bg-sky-100 text-sky-700';
                return 'bg-amber-100 text-amber-800';
            },

            openDetail(r) { this.detailRow = r; },
            openPhoto(r) { this.photoRow = r; }
        };
    }
</script>
@endpush
@endsection
