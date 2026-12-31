<x-app-layout>
    <x-slot name="title">Transaksi Deposit (LA & FINPAY)</x-slot>
    <x-slot name="headerTitle">Transaksi Deposit Sales</x-slot>
    <x-slot name="badge">DLA &bull; DFP &bull; AR Deposit</x-slot>

    <div x-data="depositMonitorApp()">
        <!-- Header & Quick Filter Pills -->
        <div class="mb-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Monitoring Transaksi Deposit (LA &amp; FINPAY)</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200">INPUT VIA MOBILE SALES</span>
                </h2>
                <p class="text-xs text-slate-500">Daftar transaksi deposit outlet / RS / Digipos yang diinput sales melalui aplikasi mobile beserta status pelunasan AR-nya.</p>
            </div>

            <div class="flex items-center gap-2">
                @can('finance.view')
                <a href="{{ route('finance.index') }}"
                   class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all">
                    <i data-lucide="badge-check" class="w-4 h-4"></i>
                    <span>Ke Halaman Pelunasan TTK</span>
                </a>
                @endcan
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="bg-white rounded-2xl border border-sky-200/80 p-4 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-slate-500 uppercase">Deposit LA</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800">{{ number_format($summary['count_la']) }} Trx</span>
                </div>
                <div class="font-mono text-base font-extrabold text-sky-900">
                    Rp {{ number_format($summary['total_la'], 0, ',', '.') }}
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-violet-200/80 p-4 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-slate-500 uppercase">Deposit FINPAY</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-violet-100 text-violet-800">{{ number_format($summary['count_finpay']) }} Trx</span>
                </div>
                <div class="font-mono text-base font-extrabold text-violet-900">
                    Rp {{ number_format($summary['total_finpay'], 0, ',', '.') }}
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-slate-500 uppercase">Sudah Disetor (TTK)</span>
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                </div>
                <div class="font-mono text-base font-extrabold text-emerald-700">
                    Rp {{ number_format($summary['total_paid'], 0, ',', '.') }}
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-rose-200/80 p-4 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-slate-500 uppercase">Sisa Piutang Deposit</span>
                    <i data-lucide="clock" class="w-4 h-4 text-rose-600"></i>
                </div>
                <div class="font-mono text-base font-extrabold text-rose-600">
                    Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="mb-5 bg-slate-200/75 p-4 rounded-2xl border border-slate-300 shadow-xs">
            <form method="GET" action="{{ route('sales.deposits') }}" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div>
                        <x-filter-date-range
                            :standalone="false"
                            :start-date="$startDate"
                            :end-date="$endDate"
                            label="Periode Tanggal" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Deposit</label>
                        <select name="deposit_type" class="w-full text-xs font-bold bg-white border border-slate-400 rounded-xl px-3 py-2.5 focus:outline-none focus:border-sky-500">
                            <option value="ALL" {{ $depositType === 'ALL' ? 'selected' : '' }}>-- Semua (LA &amp; FINPAY) --</option>
                            <option value="LA" {{ $depositType === 'LA' ? 'selected' : '' }}>Deposit LA (DLA)</option>
                            <option value="FINPAY" {{ $depositType === 'FINPAY' ? 'selected' : '' }}>Deposit FINPAY (REG &amp; ST)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kantor TAP</label>
                        <select name="tap_id" x-model="filterTapId" @change="filterSalesId = ''" class="w-full text-xs font-semibold bg-white border border-slate-400 rounded-xl px-3 py-2.5 focus:outline-none focus:border-sky-500">
                            <option value="">-- Semua TAP --</option>
                            @foreach($accessibleTaps as $tap)
                                <option value="{{ $tap->id }}" {{ (string)$tapId === (string)$tap->id ? 'selected' : '' }}>
                                    {{ $tap->name }} ({{ $tap->cluster_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Sales</label>
                        <select name="sales_id" x-model="filterSalesId" class="w-full text-xs font-semibold bg-white border border-slate-400 rounded-xl px-3 py-2.5 focus:outline-none focus:border-sky-500">
                            <option value="">-- Semua Sales --</option>
                            <template x-for="s in filteredSalesOptions" :key="s.id">
                                <option :value="String(s.id)" :selected="String(s.id) === String(filterSalesId)" x-text="s.name + (s.code ? ' [' + s.code + ']' : '')"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Tagihan AR</label>
                        <select name="ar_status" class="w-full text-xs font-semibold bg-white border border-slate-400 rounded-xl px-3 py-2.5 focus:outline-none focus:border-sky-500">
                            <option value="ALL" {{ $arStatus === 'ALL' ? 'selected' : '' }}>-- Semua Status --</option>
                            <option value="OUTSTANDING" {{ $arStatus === 'OUTSTANDING' ? 'selected' : '' }}>Belum Lunas (Outstanding)</option>
                            <option value="PAID" {{ $arStatus === 'PAID' ? 'selected' : '' }}>Sudah Lunas (PAID)</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-300/80">
                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <i data-lucide="filter" class="w-3.5 h-3.5 text-sky-400"></i>
                            <span>Terapkan Filter</span>
                        </button>
                        <a href="{{ route('sales.deposits') }}" class="px-3.5 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-xl text-xs font-bold flex items-center gap-1.5">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 text-slate-500"></i>
                            <span>Reset</span>
                        </a>
                    </div>
                    <span class="text-xs text-slate-700 font-medium">
                        Total Aktif: <strong class="text-slate-900">{{ number_format($summary['total_confirmed']) }}</strong> transaksi
                        &bull; Nilai: <strong class="font-mono text-slate-900">Rp {{ number_format($summary['total_deposit'], 0, ',', '.') }}</strong>
                    </span>
                </div>
            </form>
        </div>

        <!-- Tabel Transaksi Deposit -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold text-slate-800">Daftar Transaksi Deposit (LA / FINPAY)</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200 text-slate-700">{{ $deposits->total() }} data</span>
                </div>
                <x-search-input model="quickSearch" placeholder="Cari No DLA/DFP, AR, Outlet, RS, Sales..." width="w-full sm:w-80" />
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3 w-10 text-center"></th>
                            <th class="py-3 px-4">No. Dokumen Deposit</th>
                            <th class="py-3 px-4 text-center">Tipe</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Outlet / RS / Digipos</th>
                            <th class="py-3 px-4">Sales &amp; TAP</th>
                            <th class="py-3 px-4">Faktur AR</th>
                            <th class="py-3 px-4 text-right">Nilai Deposit</th>
                            <th class="py-3 px-4 text-right">Terbayar</th>
                            <th class="py-3 px-4 text-right">Sisa Tagihan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($deposits as $dep)
                            @php
                                $depPayments = $dep->ar_id ? ($paymentsByAr[$dep->ar_id] ?? []) : [];
                                $rsNo = $dep->nomor_rs ?: $dep->customer_nomor_rs;
                                $digiId = $dep->digipos_id ?: $dep->customer_digipos_id;
                                $canVoid = $dep->status === 'CONFIRMED' && ((float)($dep->ar_paid_amount ?? 0) <= 0);
                            @endphp
                            <tr x-show="matchDepositSearch(@js(($dep->doc_number ?? '') . ' ' . ($dep->ar_doc_number ?? '') . ' ' . ($dep->customer_name ?? '') . ' ' . ($rsNo ?? '') . ' ' . ($digiId ?? '') . ' ' . ($dep->sales_name ?? '') . ' ' . ($dep->tap_name ?? '')))"
                                @click="toggleRow({{ $dep->id }})"
                                :class="expanded[{{ $dep->id }}] ? 'bg-sky-50/40' : 'hover:bg-slate-50'"
                                class="cursor-pointer transition-colors">
                                <td class="py-3 px-3 text-center" @click.stop="toggleRow({{ $dep->id }})">
                                    <button type="button"
                                            class="w-6 h-6 rounded-lg flex items-center justify-center border transition-all cursor-pointer mx-auto"
                                            :class="expanded[{{ $dep->id }}] ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-500 border-slate-300 hover:bg-slate-100'">
                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 transition-transform"
                                           :class="expanded[{{ $dep->id }}] ? 'rotate-90' : ''"></i>
                                    </button>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ $dep->doc_number }}
                                    <span class="block text-[10px] text-slate-400 font-normal">{{ $dep->channel }}</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @php
                                        $fpSub = strtoupper(trim((string) ($dep->finpay_subtype ?? '')));
                                        if ($fpSub === '' && $dep->deposit_type === 'FINPAY') {
                                            $docU = strtoupper((string) ($dep->doc_number ?? ''));
                                            if (str_starts_with($docU, 'DFPREG/')) $fpSub = 'REG';
                                            elseif (str_starts_with($docU, 'DFPST/')) $fpSub = 'ST';
                                        }
                                    @endphp
                                    @if($dep->deposit_type === 'LA')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200">
                                            LA
                                        </span>
                                    @elseif($fpSub === 'ST')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-fuchsia-100 text-fuchsia-800 border border-fuchsia-200">
                                            FINPAY ST
                                        </span>
                                    @elseif($fpSub === 'REG')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-violet-100 text-violet-800 border border-violet-200">
                                            FINPAY REG
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-violet-100 text-violet-800 border border-violet-200">
                                            FINPAY
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                    {{ date('d M Y', strtotime($dep->deposit_date)) }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-900 block">{{ $dep->customer_name }}</span>
                                    <span class="text-[10px] font-mono text-slate-500 block">
                                        {{ $dep->customer_code }}
                                        @if($rsNo) &bull; RS: {{ $rsNo }} @endif
                                        @if($digiId) &bull; Digi: {{ $digiId }} @endif
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-800 block">{{ $dep->sales_name ?? '-' }}</span>
                                    <span class="text-[10px] text-slate-500">{{ $dep->tap_name ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-amber-800 whitespace-nowrap">
                                    {{ $dep->ar_number ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    Rp {{ number_format($dep->amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-emerald-700 whitespace-nowrap">
                                    Rp {{ number_format($dep->ar_paid_amount ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-extrabold text-rose-600 whitespace-nowrap">
                                    Rp {{ number_format($dep->ar_balance_amount ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    @if($dep->status === 'VOID')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-extrabold bg-slate-200 text-slate-600">
                                            VOID
                                        </span>
                                    @elseif(($dep->ar_status ?? 'UNPAID') === 'PAID')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            LUNAS (PAID)
                                        </span>
                                    @elseif(($dep->ar_status ?? '') === 'PARTIAL')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                                            PARTIAL
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                                            UNPAID
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center" @click.stop>
                                    @if($canVoid)
                                        @canany(['so.void', 'finance.void_payment'])
                                            <form method="POST" action="{{ route('sales.deposits.void', $dep->id) }}"
                                                  data-confirm="Konfirmasi Void Transaksi Deposit"
                                                  data-confirm-text="Apakah Anda yakin ingin membatalkan (VOID) transaksi Deposit {{ $dep->doc_number }} ({{ $dep->deposit_type }}) senilai Rp {{ number_format($dep->amount, 0, ',', '.') }}? Faktur AR terkait ({{ $dep->ar_number ?? '-' }}) yang belum dibayar akan ikut dibatalkan."
                                                  data-confirm-type="danger"
                                                  data-confirm-btn="Ya, Void Deposit"
                                                  data-cancel-btn="Batal"
                                                  data-loading-title="Memproses Void Deposit"
                                                  data-loading-sub="Membatalkan transaksi deposit dan faktur AR terkait..."
                                                  data-doctype="VOID"
                                                  class="inline">
                                                @csrf
                                                <button type="submit"
                                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition-all cursor-pointer inline-flex items-center gap-1">
                                                    <i data-lucide="ban" class="w-3 h-3"></i>
                                                    <span>Void</span>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-slate-400 text-[11px]">-</span>
                                        @endcanany
                                    @else
                                        <span class="text-slate-400 text-[11px]">-</span>
                                    @endif
                                </td>
                            </tr>

                            <!-- Detail Expandable: Catatan & Riwayat Pembayaran TTK -->
                            <tr x-show="expanded[{{ $dep->id }}]" x-cloak class="bg-slate-50/80 border-b border-sky-200">
                                <td colspan="12" class="p-4 pl-12">
                                    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs pb-2 border-b border-slate-100">
                                            <div class="flex items-center gap-3 flex-wrap">
                                                <span class="font-bold text-slate-700">Catatan: <span class="font-normal text-slate-600">{{ $dep->notes ?: '-' }}</span></span>
                                                @if($dep->external_ref)
                                                    <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-700">Ref Eksternal: {{ $dep->external_ref }}</span>
                                                @endif
                                            </div>
                                            @if($dep->ar_due_date)
                                                <span class="text-[11px] text-slate-500">Jatuh Tempo AR: <strong class="text-slate-800">{{ date('d M Y', strtotime($dep->ar_due_date)) }}</strong></span>
                                            @endif
                                        </div>

                                        <div>
                                            <span class="text-[11px] font-extrabold text-slate-700 uppercase block mb-2">Riwayat Pelunasan Kasir (TTK):</span>
                                            @if(count($depPayments) > 0)
                                                <table class="w-full text-left text-xs border border-slate-100 rounded-lg overflow-hidden">
                                                    <thead class="bg-slate-100 text-slate-600 font-bold text-[10px] uppercase">
                                                        <tr>
                                                            <th class="py-2 px-3">No. TTK</th>
                                                            <th class="py-2 px-3">Tanggal Bayar</th>
                                                            <th class="py-2 px-3">Metode</th>
                                                            <th class="py-2 px-3">Kasir</th>
                                                            <th class="py-2 px-3 text-right">Nominal Bayar</th>
                                                            <th class="py-2 px-3 text-right">Sisa Setelah Bayar</th>
                                                            <th class="py-2 px-3 text-center">Status TTK</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100">
                                                        @foreach($depPayments as $pay)
                                                            <tr>
                                                                <td class="py-2 px-3 font-mono font-bold text-emerald-800">{{ $pay->ttk_number }}</td>
                                                                <td class="py-2 px-3 text-slate-600">{{ date('d M Y', strtotime($pay->payment_date)) }}</td>
                                                                <td class="py-2 px-3 font-semibold text-slate-700">{{ $pay->payment_method }}</td>
                                                                <td class="py-2 px-3 text-slate-600">{{ $pay->cashier_name }}</td>
                                                                <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                                                                <td class="py-2 px-3 text-right font-mono text-slate-700">Rp {{ number_format($pay->balance_after, 0, ',', '.') }}</td>
                                                                <td class="py-2 px-3 text-center">
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $pay->payment_status === 'VOID' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                                        {{ $pay->payment_status }}
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @else
                                                <div class="text-xs text-slate-400 italic py-2">Belum ada riwayat pembayaran TTK untuk transaksi deposit ini.</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="py-10 text-center text-slate-400">
                                    Belum ada data transaksi Deposit (LA / FINPAY) pada filter periode dan wilayah ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($deposits->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                    {{ $deposits->links() }}
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        function depositMonitorApp() {
            return {
                expanded: {},
                quickSearch: @js($search ?? ''),
                matchDepositSearch(hay) {
                    const q = String(this.quickSearch || '').trim().toLowerCase();
                    if (!q) return true;
                    return String(hay || '').toLowerCase().includes(q);
                },
                filterTapId: '{{ $tapId }}',
                filterSalesId: '{{ $salesId }}',
                allSales: @json($accessibleSales ?? []),

                get filteredSalesOptions() {
                    if (!this.filterTapId) return this.allSales;
                    var self = this;
                    return this.allSales.filter(function(s) {
                        return String(s.tap_id) === String(self.filterTapId);
                    });
                },

                toggleRow(id) {
                    this.expanded[id] = !this.expanded[id];
                    this.$nextTick(function() {
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    });
                }
            };
        }
    </script>
    @endpush
</x-app-layout>
