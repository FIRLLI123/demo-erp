<x-app-layout>
    <x-slot name="title">Executive Visual Dashboard</x-slot>
    <x-slot name="headerTitle">Dashboard Operasional & Distribusi</x-slot>
    <x-slot name="badge">Live Monitoring</x-slot>

    <!-- Top Context Bar (Mengikuti Filter Cluster di Navbar Atas) -->
    <div class="mb-8 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                <h2 class="text-base font-extrabold text-slate-800">DISTRIBUTION CENTER</h2>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">TELKOMSEL AUTHORIZED PARTNER</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Executive Dashboard Operasional & Monitoring Distribusi Wilayah Real-Time</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200/80 text-xs font-bold text-rose-700">
                <i data-lucide="layers" class="w-3.5 h-3.5 text-rose-600"></i>
                <span>{{ $activeClusterName }}</span>
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-600">
                <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400"></i>
                <span>{{ $activeTapCount }} TAP • {{ $activeWarehouseCount }} Gudang</span>
            </div>
        </div>
    </div>

    <!-- 4 Primary KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
        <!-- Card 1: Total Sales Omset -->
        <div class="relative bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 w-28 h-28 bg-gradient-to-br from-rose-500/10 to-red-500/0 rounded-full blur-2xl"></div>
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Sales (SO)</span>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center border border-rose-100">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($totalSales, 0, ',', '.') }}</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                @if($salesGrowthPct > 0)
                    <span class="text-emerald-600 font-semibold flex items-center gap-1">
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i> +{{ $salesGrowthPct }}% bln ini
                    </span>
                @elseif($salesGrowthPct < 0)
                    <span class="text-rose-600 font-semibold flex items-center gap-1">
                        <i data-lucide="arrow-down-right" class="w-3.5 h-3.5"></i> {{ $salesGrowthPct }}% bln ini
                    </span>
                @else
                    <span class="text-slate-500 font-semibold flex items-center gap-1">
                        <i data-lucide="minus" class="w-3.5 h-3.5"></i> 0% vs bln lalu
                    </span>
                @endif
                <span class="text-slate-400 font-medium">
                    {{ $totalSoCount }} SO{{ $pendingSO > 0 ? " • {$pendingSO} Pending" : '' }}
                </span>
            </div>
        </div>

        <!-- Card 2: Outstanding AR (Piutang) -->
        <div class="relative bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 w-28 h-28 bg-gradient-to-br from-amber-500/10 to-orange-500/0 rounded-full blur-2xl"></div>
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Piutang (AR) Berjalan</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($outstandingAR, 0, ',', '.') }}</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $unpaidArCount > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ $unpaidArCount > 0 ? "{$unpaidArCount} Invoice Belum Lunas" : '0 Tagihan Tertunggak' }}
                </span>
                <span class="{{ $overdueArCount > 0 ? 'text-rose-600 font-bold' : 'text-slate-400 font-medium' }}">
                    {{ $overdueArCount > 0 ? "{$overdueArCount} Jatuh Tempo" : 'DocType: AR' }}
                </span>
            </div>
        </div>

        <!-- Card 3: Total Fisik Stok Gudang & Kanvas -->
        <div class="relative bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 w-28 h-28 bg-gradient-to-br from-cyan-500/10 to-blue-500/0 rounded-full blur-2xl"></div>
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Stok Tersedia</span>
                <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center border border-cyan-100">
                    <i data-lucide="package-check" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900">{{ number_format($totalStockQty, 0, ',', '.') }}</span>
                <span class="text-xs font-semibold text-slate-500">Unit Produk</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-cyan-700 font-medium">
                    @if(config('erp.enable_iccid'))
                        {{ number_format($totalIccidAvailable, 0, ',', '.') }} ICCID • {{ number_format($salesStock, 0, ',', '.') }} Kanvas
                    @else
                        Main {{ number_format($mainStock, 0, ',', '.') }} • Kanvas {{ number_format($salesStock, 0, ',', '.') }}
                    @endif
                </span>
                <span class="text-slate-400">di {{ $activeWarehouseCount }} Gudang</span>
            </div>
        </div>

        <!-- Card 4: Kas / Pelunasan Masuk -->
        <div class="relative bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 w-28 h-28 bg-gradient-to-br from-emerald-500/10 to-green-500/0 rounded-full blur-2xl"></div>
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kas Masuk (FP & TTK)</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($cashInTotal, 0, ',', '.') }}</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-emerald-600 font-semibold flex items-center gap-1">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                    @if($cashInTodayOnly > 0)
                        Hari ini Rp {{ number_format($cashInTodayOnly, 0, ',', '.') }}
                    @else
                        {{ $paymentCount }} Transaksi Bayar
                    @endif
                </span>
                <span class="text-slate-400 font-semibold">{{ $collectionRatePct }}% Tertagih</span>
            </div>
        </div>
    </div>

    <!-- Charts Row 1: Sales Velocity & Stock Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Sales Velocity Area Chart (2 Cols) -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Tren Penjualan 7 Hari Terakhir</h3>
                    <p class="text-xs text-slate-500">Perbandingan omset Sales Order (SO) harian dari Mobile Sales vs Web Admin</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span> Mobile Sales
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-cyan-50 text-cyan-700 border border-cyan-200">
                        <span class="w-2 h-2 rounded-full bg-cyan-500"></span> Web Admin
                    </span>
                </div>
            </div>
            <div id="salesVelocityChart" class="w-full h-72"></div>
        </div>

        <!-- Stock Distribution by Warehouse Type Donut Chart (1 Col) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="mb-4">
                <h3 class="font-bold text-slate-900 text-base">Rasio Posisi Stok</h3>
                <p class="text-xs text-slate-500">Main TAP vs Inv TAP vs Kanvas Sales</p>
            </div>
            @if(($mainStock + $invStock + $salesStock) > 0)
                <div id="stockDistributionChart" class="w-full flex items-center justify-center h-64"></div>
            @else
                <div class="w-full h-64 flex flex-col items-center justify-center text-slate-400 text-xs gap-2">
                    <i data-lucide="package-open" class="w-8 h-8 text-slate-300"></i>
                    <span>Belum ada saldo stok aktif pada cakupan wilayah ini</span>
                </div>
            @endif
            @php
                $totalAllStock = (int) $mainStock + (int) $invStock + (int) $salesStock;
                $fmtCompact = function ($val) {
                    $v = (float) $val;
                    if ($v >= 1000000000) return number_format($v / 1000000000, 2, ',', '.') . ' M';
                    if ($v >= 1000000) return number_format($v / 1000000, 2, ',', '.') . ' Jt';
                    if ($v >= 10000) return number_format($v / 1000, 1, ',', '.') . ' Rb';
                    return number_format((int) $v, 0, ',', '.');
                };
                $fmtPct = function ($val) use ($totalAllStock) {
                    if ($totalAllStock <= 0 || $val <= 0) return '0%';
                    $p = ($val / $totalAllStock) * 100;
                    if ($p < 0.01) return '<0,01%';
                    return number_format($p, 2, ',', '.') . '%';
                };
            @endphp
            <div class="grid grid-cols-3 gap-2 pt-4 border-t border-slate-100 text-center text-xs">
                <div class="bg-slate-50 p-2 rounded-xl" title="Main TAP: {{ number_format($mainStock, 0, ',', '.') }} pcs">
                    <p class="text-[10px] text-slate-400 font-bold uppercase">Main TAP</p>
                    <p class="font-extrabold text-slate-800 text-sm mt-0.5 truncate">{{ $fmtCompact($mainStock) }}</p>
                    <p class="text-[10px] font-mono font-bold text-slate-500 mt-0.5">{{ $fmtPct($mainStock) }}</p>
                </div>
                <div class="bg-slate-50 p-2 rounded-xl" title="Inv TAP: {{ number_format($invStock, 0, ',', '.') }} pcs">
                    <p class="text-[10px] text-slate-400 font-bold uppercase">Inv TAP</p>
                    <p class="font-extrabold text-blue-600 text-sm mt-0.5 truncate">{{ $fmtCompact($invStock) }}</p>
                    <p class="text-[10px] font-mono font-bold text-blue-500 mt-0.5">{{ $fmtPct($invStock) }}</p>
                </div>
                <div class="bg-slate-50 p-2 rounded-xl" title="Kanvas Sales: {{ number_format($salesStock, 0, ',', '.') }} pcs">
                    <p class="text-[10px] text-slate-400 font-bold uppercase">Kanvas</p>
                    <p class="font-extrabold text-rose-600 text-sm mt-0.5 truncate">{{ $fmtCompact($salesStock) }}</p>
                    <p class="text-[10px] font-mono font-bold text-rose-500 mt-0.5">{{ $fmtPct($salesStock) }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 & Leaderboard -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Chart 3: Omset per TAP -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <h3 class="font-bold text-slate-900 text-base">Pencapaian per TAP</h3>
                    <p class="text-xs text-slate-500 truncate">Perbandingan omset TAP ({{ $activeClusterName }})</p>
                </div>
                @if($topTap && $topTap->total_omset > 0)
                    <span class="shrink-0 text-xs font-bold text-rose-600 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-100">
                        Top: {{ preg_replace('/^TAP\s+/i', '', $topTap->name) }}
                    </span>
                @else
                    <span class="shrink-0 text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">
                        Belum ada omset
                    </span>
                @endif
            </div>
            @if(count($tapChartLabels) > 0)
                <div id="tapPerformanceChart" class="w-full h-64"></div>
            @else
                <div class="w-full h-64 flex flex-col items-center justify-center text-slate-400 text-xs gap-2">
                    <i data-lucide="bar-chart-3" class="w-8 h-8 text-slate-300"></i>
                    <span>Tidak ada TAP aktif pada cakupan wilayah ini</span>
                </div>
            @endif
        </div>

        <!-- Sales Force Leaderboard (2 Cols) -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Top Sales Force Leaderboard</h3>
                    <p class="text-xs text-slate-500">Performa penjualan kanvas lapangan real-time ({{ $activeClusterName }})</p>
                </div>
                <span class="text-xs font-semibold text-slate-500 flex items-center gap-1.5">
                    <i data-lucide="award" class="w-4 h-4 text-amber-500"></i> Top {{ count($salesLeaderboard) }} Sales
                </span>
            </div>

            <div class="space-y-3.5">
                @forelse($salesLeaderboard as $idx => $sls)
                    <div class="flex items-center justify-between p-3.5 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-3.5">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center font-extrabold text-xs shadow-sm
                                {{ $idx === 0 && $sls->total_omset > 0 ? 'bg-gradient-to-tr from-amber-400 to-yellow-500 text-slate-950 ring-2 ring-amber-300' : 'bg-slate-200 text-slate-700' }}">
                                #{{ $idx + 1 }}
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                                    {{ $sls->name }}
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-200 text-slate-700 font-semibold">{{ $sls->code }}</span>
                                </h4>
                                <p class="text-xs text-slate-500 flex items-center gap-1">
                                    <i data-lucide="map-pin" class="w-3 h-3 text-rose-500"></i> {{ $sls->tap_name }}
                                </p>
                            </div>
                        </div>

                        <div class="text-right">
                            <p class="text-sm font-extrabold text-slate-900">Rp {{ number_format($sls->total_omset, 0, ',', '.') }}</p>
                            <p class="text-[11px] text-slate-500 font-medium">{{ $sls->total_trx }} Sales Order</p>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs text-slate-400">
                        Belum ada data Sales Force aktif pada wilayah ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Live Transaction Feeds & Audit Trail (SO, GD, AR, FP) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden" x-data="{ traceModalOpen: false, activeTrace: {} }">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h3 class="font-bold text-slate-900 text-base">Alur Transaksi & Audit Trail Dokumen</h3>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Jejak lengkap perjalanan transaksi (DocType: SO → GD → AR → FP/TTK)</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('sales.index') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors flex items-center gap-1.5">
                    <span>Lihat Semua SO</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-6">DocType & No. Dokumen</th>
                        <th class="py-3.5 px-4">Channel Input</th>
                        <th class="py-3.5 px-4">Outlet / Customer</th>
                        <th class="py-3.5 px-4">Sales & TAP</th>
                        <th class="py-3.5 px-4">Grand Total</th>
                        <th class="py-3.5 px-4">Status Transaksi</th>
                        <th class="py-3.5 px-6 text-center">Jejak Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentOrders as $order)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-6 font-mono font-bold text-slate-900">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900 text-white">
                                        {{ $order->doc_type }}
                                    </span>
                                    <span>{{ $order->doc_number }}</span>
                                </div>
                                <span class="text-[10px] text-slate-400 font-sans block mt-0.5">Tgl: {{ date('d M Y', strtotime($order->order_date)) }}</span>
                            </td>
                            <td class="py-4 px-4">
                                @if($order->channel === 'MOBILE_SALES')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="smartphone" class="w-3 h-3 text-emerald-600"></i> Mobile Sales
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="monitor" class="w-3 h-3 text-indigo-600"></i> Web Admin
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                <span class="font-bold text-slate-900 block">{{ $order->customer_name }}</span>
                                <span class="text-[11px] text-slate-400">{{ $order->customer_code }} • {{ $order->customer_type ?? 'OUTLET' }}</span>
                            </td>
                            <td class="py-4 px-4">
                                <span class="font-semibold text-slate-800 block">{{ $order->sales_name }}</span>
                                <span class="text-[11px] text-rose-600 font-medium">{{ $order->tap_name }}</span>
                            </td>
                            <td class="py-4 px-4 font-mono font-bold text-slate-900">
                                Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-4">
                                @if($order->status === 'COMPLETED')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        COMPLETED (Lunas)
                                    </span>
                                @elseif($order->status === 'DELIVERED')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-cyan-100 text-cyan-800">
                                        DELIVERED (Terkirim)
                                    </span>
                                @elseif($order->status === 'APPROVED')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                        APPROVED (Siap Kirim)
                                    </span>
                                @elseif($order->status === 'PENDING_APPROVAL')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 animate-pulse">
                                        PENDING FINANCE
                                    </span>
                                @elseif($order->status === 'REJECTED' || $order->status === 'VOID')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                        {{ $order->status }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                        {{ $order->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-center">
                                <button
                                    type="button"
                                    @click="traceModalOpen = true; activeTrace = @js([
                                        'so' => $order->doc_number,
                                        'soDesc' => 'Tanggal SO: ' . date('d M Y', strtotime($order->order_date)) . ' • Status: ' . $order->status,
                                        'total' => 'Rp ' . number_format($order->grand_total, 0, ',', '.'),
                                        'customer' => $order->customer_name . ' (' . $order->customer_code . ')',
                                        'gd' => $order->trace_gd_number,
                                        'gdDesc' => $order->trace_gd_desc,
                                        'ar' => $order->trace_ar_number,
                                        'arDesc' => $order->trace_ar_desc,
                                        'fp' => $order->trace_fp_number,
                                        'fpDesc' => $order->trace_fp_desc,
                                    ])"
                                    class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-xs font-bold transition-all inline-flex items-center gap-1.5 border border-rose-200 cursor-pointer">
                                    <i data-lucide="git-merge" class="w-3.5 h-3.5"></i>
                                    <span>Lacak Jejak</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">Belum ada transaksi sales order pada cakupan wilayah ini</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Traceability Modal (100% Data Riil Database) -->
        <div x-show="traceModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" @click.away="traceModalOpen = false">
            <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-100" @click.stop>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <span class="text-xs font-bold text-rose-600 uppercase tracking-wider">Audit Trail Traceability</span>
                        <h4 class="text-base font-extrabold text-slate-900">Perjalanan Dokumen Transaksi</h4>
                    </div>
                    <button type="button" @click="traceModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <div class="py-6">
                    <div class="p-3 bg-slate-50 rounded-xl mb-6 flex justify-between items-center text-xs">
                        <div>
                            <span class="text-slate-400 block">Customer:</span>
                            <span class="font-bold text-slate-900" x-text="activeTrace.customer"></span>
                        </div>
                        <div class="text-right">
                            <span class="text-slate-400 block">Nilai Transaksi:</span>
                            <span class="font-extrabold text-rose-600" x-text="activeTrace.total"></span>
                        </div>
                    </div>

                    <!-- Flow Diagram -->
                    <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                        <!-- Step 1: SO -->
                        <div class="relative flex items-start gap-4">
                            <span class="absolute -left-6 mt-1 w-5 h-5 rounded-full bg-slate-900 text-white flex items-center justify-center text-[10px] font-bold ring-4 ring-white">1</span>
                            <div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900 text-white font-mono">DocType: SO</span>
                                <h5 class="font-bold text-slate-800 text-xs mt-1" x-text="activeTrace.so"></h5>
                                <p class="text-[11px] text-slate-500" x-text="activeTrace.soDesc"></p>
                            </div>
                        </div>

                        <!-- Step 2: GD -->
                        <div class="relative flex items-start gap-4">
                            <span class="absolute -left-6 mt-1 w-5 h-5 rounded-full text-white flex items-center justify-center text-[10px] font-bold ring-4 ring-white"
                                  :class="activeTrace.gd ? 'bg-cyan-600' : 'bg-slate-300'">2</span>
                            <div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono"
                                      :class="activeTrace.gd ? 'bg-cyan-600 text-white' : 'bg-slate-100 text-slate-500'">DocType: GD</span>
                                <h5 class="font-bold text-xs mt-1"
                                    :class="activeTrace.gd ? 'text-slate-800' : 'text-slate-400'"
                                    x-text="activeTrace.gd ? activeTrace.gd + ' (Surat Jalan)' : 'Belum Diterbitkan'"></h5>
                                <p class="text-[11px] text-slate-500" x-text="activeTrace.gdDesc"></p>
                            </div>
                        </div>

                        <!-- Step 3: AR -->
                        <div class="relative flex items-start gap-4">
                            <span class="absolute -left-6 mt-1 w-5 h-5 rounded-full text-white flex items-center justify-center text-[10px] font-bold ring-4 ring-white"
                                  :class="activeTrace.ar ? 'bg-amber-500' : 'bg-slate-300'">3</span>
                            <div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono"
                                      :class="activeTrace.ar ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-500'">DocType: AR</span>
                                <h5 class="font-bold text-xs mt-1"
                                    :class="activeTrace.ar ? 'text-slate-800' : 'text-slate-400'"
                                    x-text="activeTrace.ar ? activeTrace.ar + ' (Faktur Piutang)' : 'Belum Terbentuk'"></h5>
                                <p class="text-[11px] text-slate-500" x-text="activeTrace.arDesc"></p>
                            </div>
                        </div>

                        <!-- Step 4: FP & TTK -->
                        <div class="relative flex items-start gap-4">
                            <span class="absolute -left-6 mt-1 w-5 h-5 rounded-full text-white flex items-center justify-center text-[10px] font-bold ring-4 ring-white"
                                  :class="activeTrace.fp ? 'bg-emerald-600' : 'bg-slate-300'">4</span>
                            <div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono"
                                      :class="activeTrace.fp ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500'">DocType: FP / TTK</span>
                                <h5 class="font-bold text-xs mt-1"
                                    :class="activeTrace.fp ? 'text-slate-800' : 'text-slate-400'"
                                    x-text="activeTrace.fp ? activeTrace.fp : 'Belum Ada Pembayaran'"></h5>
                                <p class="text-[11px] text-slate-500" x-text="activeTrace.fpDesc"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="button" @click="traceModalOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            function formatShortRupiah(val) {
                var num = Number(val) || 0;
                if (num >= 1000000000) {
                    return 'Rp ' + (num / 1000000000).toFixed(1).replace('.', ',') + ' M';
                }
                if (num >= 1000000) {
                    return 'Rp ' + (num / 1000000).toFixed(1).replace('.', ',') + ' Jt';
                }
                if (num >= 1000) {
                    return 'Rp ' + Math.round(num / 1000).toLocaleString('id-ID') + ' Rb';
                }
                return 'Rp ' + num.toLocaleString('id-ID');
            }

            // 1. Sales Velocity Area Chart (Dinamis 7 Hari Terakhir)
            var elVelocity = document.querySelector("#salesVelocityChart");
            if (elVelocity) {
                var optionsVelocity = {
                    series: [{
                        name: 'Mobile Sales',
                        data: @json($velocityMobileData)
                    }, {
                        name: 'Web Admin',
                        data: @json($velocityWebData)
                    }],
                    chart: {
                        type: 'area',
                        height: 270,
                        toolbar: { show: false },
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
                    },
                    colors: ['#ED1C24', '#06B6D4'],
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.45,
                            opacityTo: 0.05,
                            stops: [20, 100]
                        }
                    },
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 3 },
                    xaxis: {
                        categories: @json($velocityLabels),
                        labels: { style: { colors: '#64748B', fontSize: '11px', fontWeight: 600 } }
                    },
                    yaxis: {
                        labels: {
                            formatter: formatShortRupiah,
                            style: { colors: '#64748B', fontSize: '11px' }
                        }
                    },
                    tooltip: {
                        y: {
                            formatter: function(val) {
                                return 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');
                            }
                        }
                    },
                    legend: { show: false }
                };
                new ApexCharts(elVelocity, optionsVelocity).render();
            }

            // 2. Stock Distribution Donut (Dinamis Main vs Inventory vs Kanvas)
            var elStock = document.querySelector("#stockDistributionChart");
            if (elStock) {
                var rawStockValues = [{{ (int) $mainStock }}, {{ (int) $invStock }}, {{ (int) $salesStock }}];
                var rawStockTotal = rawStockValues.reduce(function(a, b) { return a + b; }, 0);

                function formatCompactStock(val) {
                    var n = Number(val) || 0;
                    if (n >= 1000000000) return (n / 1000000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' M';
                    if (n >= 1000000) return (n / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Jt';
                    if (n >= 10000) return (n / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' Rb';
                    return n.toLocaleString('id-ID');
                }

                function formatRealPct(val) {
                    if (rawStockTotal <= 0 || val <= 0) return '0%';
                    var pct = (val / rawStockTotal) * 100;
                    if (pct < 0.01) return '<0,01%';
                    return pct.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
                }

                // Beri porsi visual minimum 5% untuk kategori yang > 0 agar slice Main TAP / Kanvas
                // tetap terlihat jelas meski ada 1 kategori yang nilainya jauh lebih besar (miliaran)
                var visualSeries = rawStockValues.map(function(v) {
                    if (v <= 0 || rawStockTotal <= 0) return 0;
                    var pct = (v / rawStockTotal) * 100;
                    return Math.max(pct, 5);
                });

                var optionsStock = {
                    series: visualSeries,
                    labels: ['Main TAP', 'Inventory TAP', 'Kanvas Sales'],
                    chart: {
                        type: 'donut',
                        height: 250,
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
                    },
                    colors: ['#0F172A', '#3B82F6', '#ED1C24'],
                    legend: {
                        position: 'bottom',
                        fontSize: '11px',
                        fontWeight: 600
                    },
                    tooltip: {
                        y: {
                            formatter: function(val, opts) {
                                var idx = opts && typeof opts.seriesIndex === 'number' ? opts.seriesIndex : 0;
                                var realVal = rawStockValues[idx] || 0;
                                return realVal.toLocaleString('id-ID') + ' pcs (' + formatRealPct(realVal) + ')';
                            }
                        }
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '70%',
                                labels: {
                                    show: true,
                                    name: {
                                        show: true,
                                        fontSize: '11px',
                                        fontWeight: 700,
                                        color: '#64748B'
                                    },
                                    value: {
                                        show: true,
                                        fontSize: '15px',
                                        fontWeight: 800,
                                        color: '#0F172A',
                                        formatter: function(val, opts) {
                                            var idx = opts && opts.w && opts.w.globals && opts.w.globals.series
                                                ? opts.w.globals.series.indexOf(Number(val))
                                                : -1;
                                            if (idx >= 0 && rawStockValues[idx] !== undefined) {
                                                return formatCompactStock(rawStockValues[idx]);
                                            }
                                            return formatCompactStock(rawStockTotal);
                                        }
                                    },
                                    total: {
                                        show: true,
                                        label: 'Total Stok',
                                        fontSize: '11px',
                                        fontWeight: 700,
                                        color: '#64748B',
                                        formatter: function() {
                                            return formatCompactStock(rawStockTotal);
                                        }
                                    }
                                }
                            }
                        }
                    },
                    dataLabels: { enabled: false }
                };
                new ApexCharts(elStock, optionsStock).render();
            }

            // 3. TAP Performance Bar Chart (Dinamis Mengikuti Cluster Terpilih)
            var elTap = document.querySelector("#tapPerformanceChart");
            if (elTap) {
                var optionsTap = {
                    series: [{
                        name: 'Omset Penjualan',
                        data: @json($tapChartData)
                    }],
                    chart: {
                        type: 'bar',
                        height: 240,
                        toolbar: { show: false },
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
                    },
                    colors: ['#ED1C24', '#F59E0B', '#6366F1', '#10B981', '#06B6D4', '#8B5CF6', '#EC4899', '#0F172A'],
                    plotOptions: {
                        bar: {
                            distributed: true,
                            borderRadius: 8,
                            columnWidth: '45%'
                        }
                    },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: @json($tapChartLabels),
                        labels: { style: { colors: '#64748B', fontSize: '11px', fontWeight: 600 } }
                    },
                    yaxis: {
                        labels: {
                            formatter: formatShortRupiah,
                            style: { colors: '#64748B', fontSize: '11px' }
                        }
                    },
                    tooltip: {
                        y: {
                            formatter: function(val) {
                                return 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');
                            }
                        }
                    },
                    legend: { show: false }
                };
                new ApexCharts(elTap, optionsTap).render();
            }
        });
    </script>
    @endpush
</x-app-layout>
