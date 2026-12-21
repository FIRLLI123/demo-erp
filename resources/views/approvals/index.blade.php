<x-app-layout>
    <x-slot name="title">Pusat Persetujuan Terpadu</x-slot>
    <x-slot name="headerTitle">Pusat Persetujuan Terpadu</x-slot>
    <x-slot name="badge">Otorisasi & Kontrol</x-slot>

    <div class="space-y-6" x-data="approvalCenter()">

        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        Otorisasi Terpadu
                    </span>
                    <span class="text-xs text-slate-400">Multi-Divisi (Sales, Finance, Purchasing)</span>
                </div>
                <h2 class="text-xl font-bold text-slate-900 tracking-tight">Pusat Persetujuan (Approval Center)</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Verifikasi otorisasi Sales Order kredit/tempo, permintaan limit plafon toko, dan Purchase Order bernilai besar.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                    <span>Role: Finance & Otorisator</span>
                </span>
            </div>
        </div>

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

        <!-- Category Tab Cards (Klik kartu untuk berpindah jenis approval — anti salah klik!) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ min(6, count($allowedTypes) + (count($allowedTypes) > 1 ? 1 : 0)) }} gap-3">
            @foreach($allowedTypes as $aType)
                @php
                    $meta = $typeMetaMap[$aType] ?? null;
                    if (!$meta) continue;
                    $isActiveType = $currentType === $aType;
                @endphp
                <a href="{{ route('approvals.index', ['tab' => $currentTab, 'type' => $aType, 'q' => $search]) }}"
                   class="p-4 rounded-xl border shadow-xs flex items-center justify-between transition-all cursor-pointer {{ $isActiveType ? $meta['activeCard'] : 'bg-white border-slate-200/80 hover:border-slate-300 hover:bg-slate-50/70' }}">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider {{ $isActiveType ? $meta['countColor'] : 'text-slate-500' }} truncate">{{ $meta['title'] }}</p>
                        </div>
                        <h3 class="text-xl font-extrabold mt-1 {{ $meta['countColor'] }}">
                            {{ $meta['count'] }} <span class="text-xs font-normal text-slate-400">{{ $meta['unit'] }}</span>
                        </h3>
                        <p class="text-[10px] text-slate-500 mt-0.5 truncate">{{ $meta['sub'] }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border {{ $meta['iconBox'] }}">
                        <i data-lucide="{{ $meta['icon'] }}" class="w-5 h-5"></i>
                    </div>
                </a>
            @endforeach

            @if(count($allowedTypes) > 1)
                <a href="{{ route('approvals.index', ['tab' => $currentTab, 'type' => 'ALL', 'q' => $search]) }}"
                   class="p-4 rounded-xl border shadow-xs flex items-center justify-between transition-all cursor-pointer {{ $currentType === 'ALL' ? 'border-amber-500 ring-2 ring-amber-500/30 bg-amber-50/70' : 'bg-white border-slate-200/80 hover:border-slate-300 hover:bg-slate-50/70' }}">
                    <div class="min-w-0">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider {{ $currentType === 'ALL' ? 'text-amber-800' : 'text-slate-500' }}">Semua Jenis</p>
                        <h3 class="text-xl font-extrabold text-slate-900 mt-1">{{ $kpi['pending_count'] }} <span class="text-xs font-normal text-slate-400">total</span></h3>
                        <p class="text-[10px] text-amber-700 font-semibold mt-0.5">Gabungan semua izin</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200">
                        <i data-lucide="layers" class="w-5 h-5"></i>
                    </div>
                </a>
            @endif
        </div>

        <!-- Main Content Box -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">

            <!-- Banner Penanda Kategori Aktif (Mencegah salah approve antar jenis) -->
            @if($activeMeta)
                <div class="px-5 py-2.5 border-b flex items-center justify-between gap-2 text-xs font-bold {{ $activeMeta['bannerBg'] }}">
                    <div class="flex items-center gap-2">
                        <i data-lucide="{{ $activeMeta['icon'] }}" class="w-4 h-4 shrink-0"></i>
                        <span>Kategori Aktif: <strong>{{ $activeMeta['short'] }}</strong> — Seluruh baris di bawah ini khusus jenis tersebut.</span>
                    </div>
                    <span class="text-[11px] font-mono opacity-80">{{ count($approvals) }} dokumen</span>
                </div>
            @elseif($currentType === 'ALL')
                <div class="px-5 py-2.5 border-b bg-amber-50 border-amber-200 text-amber-900 flex items-center justify-between gap-2 text-xs font-bold">
                    <div class="flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 text-amber-600"></i>
                        <span>Mode Gabungan (Semua Jenis) — Perhatikan badge jenis di tiap baris sebelum klik Setujui, atau klik kartu kategori di atas agar terpisah.</span>
                    </div>
                    <span class="text-[11px] font-mono opacity-80">{{ count($approvals) }} dokumen</span>
                </div>
            @endif
            
            <!-- Filter Toolbar -->
            <div class="p-4 border-b border-slate-200 bg-slate-50/50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                
                <!-- Tabs Status -->
                <div class="flex items-center gap-1 bg-slate-200/60 p-1 rounded-xl">
                    <a href="{{ route('approvals.index', ['tab' => 'pending', 'type' => $currentType, 'q' => $search]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $currentTab === 'pending' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Menunggu Tindakan
                        @if($kpi['pending_count'] > 0)
                            <span class="ml-1.5 px-1.5 py-0.2 bg-amber-500 text-white text-[10px] rounded-full font-bold">
                                {{ $kpi['pending_count'] }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('approvals.index', ['tab' => 'history', 'type' => $currentType, 'q' => $search]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $currentTab === 'history' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Riwayat Selesai
                        <span class="ml-1 text-[10px] text-slate-400 font-mono">({{ $kpi['approved_count'] + $kpi['rejected_count'] }})</span>
                    </a>
                    <a href="{{ route('approvals.index', ['tab' => 'all', 'type' => $currentType, 'q' => $search]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $currentTab === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Semua
                    </a>
                </div>

                <!-- Type Filter & Search -->
                <form action="{{ route('approvals.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $currentTab }}">
                    
                    <!-- Filter Type (hanya menampilkan jenis sesuai permission user) -->
                    @if(count($allowedTypes) > 1)
                        <select name="type" onchange="this.form.submit()" class="text-xs bg-white border border-slate-400 rounded-xl px-3 py-2 text-slate-800 font-semibold focus:outline-none focus:ring-1 focus:ring-slate-500">
                            @foreach($allowedTypes as $aType)
                                @if(isset($typeMetaMap[$aType]))
                                    <option value="{{ $aType }}" {{ $currentType === $aType ? 'selected' : '' }}>{{ $typeMetaMap[$aType]['title'] }}</option>
                                @endif
                            @endforeach
                            <option value="ALL" {{ $currentType === 'ALL' ? 'selected' : '' }}>Semua Jenis (Gabungan)</option>
                        </select>
                    @else
                        <input type="hidden" name="type" value="{{ $currentType }}">
                    @endif

                    <!-- Search Input (Pojok Kanan Atas) -->
                    <div class="vd-search-wrap relative inline-flex items-center w-full sm:w-72">
                        <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" name="q" value="{{ $search }}" placeholder="Cari dokumen, toko, pengaju..."
                               class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-3 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none transition-all">
                    </div>

                    @if(!empty($search) || $currentType !== 'ALL')
                        <a href="{{ route('approvals.index', ['tab' => $currentTab]) }}" class="text-xs text-rose-700 bg-white border border-rose-300 hover:bg-rose-50 px-2.5 py-1.5 rounded-xl font-bold">Reset</a>
                    @endif
                </form>
            </div>

            <!-- Table Listing -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/70 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[10px]">
                            <th class="py-3 px-4">Dokumen</th>
                            <th class="py-3 px-4">Jenis Pengajuan</th>
                            <th class="py-3 px-4">Pihak Terkait & Pemohon</th>
                            <th class="py-3 px-4 text-right">Nilai Nominal</th>
                            <th class="py-3 px-4">Alasan & Keterangan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($approvals as $item)
                            @php
                                $rowAccent = match($item->approval_type) {
                                    'STOCK_REQUEST' => 'border-l-4 border-l-sky-500',
                                    'STOCK_MOVEMENT' => 'border-l-4 border-l-cyan-500',
                                    'SALES_ORDER' => 'border-l-4 border-l-blue-500',
                                    'CREDIT_LIMIT' => 'border-l-4 border-l-purple-500',
                                    'PURCHASE_ORDER' => 'border-l-4 border-l-emerald-500',
                                    default => 'border-l-4 border-l-slate-300',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors {{ $rowAccent }}">
                                
                                <!-- Nomor Dokumen & Tanggal -->
                                <td class="py-3.5 px-4">
                                    <span class="font-mono font-bold text-slate-900 block">{{ $item->doc_number }}</span>
                                    <span class="text-[10px] text-slate-400 flex items-center gap-1 mt-0.5">
                                        <i data-lucide="calendar" class="w-3 h-3"></i>
                                        {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y, H:i') }}
                                    </span>
                                </td>

                                <!-- Jenis Pengajuan -->
                                <td class="py-3.5 px-4">
                                    @if($item->approval_type === 'SALES_ORDER')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                            <i data-lucide="shopping-bag" class="w-3 h-3"></i> Sales Order
                                        </span>
                                    @elseif($item->approval_type === 'STOCK_REQUEST')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                                            <i data-lucide="package-plus" class="w-3 h-3 text-sky-600"></i> Request Stok (SRQ)
                                        </span>
                                    @elseif($item->approval_type === 'STOCK_MOVEMENT')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-cyan-50 text-cyan-800 border border-cyan-200">
                                            <i data-lucide="arrow-left-right" class="w-3 h-3 text-cyan-600"></i> Mutasi Masuk (SM)
                                        </span>
                                    @elseif($item->approval_type === 'CREDIT_LIMIT')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                            <i data-lucide="credit-card" class="w-3 h-3"></i> Limit Kredit Toko
                                        </span>
                                    @elseif($item->approval_type === 'PURCHASE_ORDER')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i data-lucide="file-text" class="w-3 h-3"></i> PO Principal
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                            {{ $item->approval_type }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Pihak Terkait & Pemohon -->
                                <td class="py-3.5 px-4">
                                    <span class="font-semibold text-slate-900 block">{{ $item->party_name }}</span>
                                    <span class="text-[10px] text-slate-500 flex items-center gap-1 mt-0.5">
                                        <i data-lucide="user" class="w-3 h-3 text-slate-400"></i>
                                        Diajukan oleh: <strong class="font-medium text-slate-600">{{ $item->requestor_name }}</strong>
                                    </span>
                                </td>

                                <!-- Nilai Nominal / Qty -->
                                <td class="py-3.5 px-4 text-right">
                                    @if($item->approval_type === 'STOCK_REQUEST')
                                        <span class="font-bold text-sky-800 block font-mono">
                                            {{ number_format($item->requested_amount, 0, ',', '.') }} pcs
                                        </span>
                                        <span class="text-[10px] text-sky-600 font-medium">Total Qty Diminta</span>
                                    @else
                                        <span class="font-bold text-slate-900 block font-mono">
                                            Rp {{ number_format($item->requested_amount, 0, ',', '.') }}
                                        </span>
                                        @if($item->approval_type === 'CREDIT_LIMIT')
                                            <span class="text-[10px] text-purple-600 font-medium">Pengajuan Plafon Baru</span>
                                        @elseif($item->approval_type === 'SALES_ORDER')
                                            <span class="text-[10px] text-blue-600 font-medium">Nilai Transaksi</span>
                                        @elseif($item->approval_type === 'STOCK_MOVEMENT')
                                            <span class="text-[10px] text-cyan-600 font-medium">Estimasi Nilai Mutasi</span>
                                        @endif
                                    @endif
                                </td>

                                <!-- Alasan & Keterangan -->
                                <td class="py-3.5 px-4 max-w-xs">
                                    <p class="text-slate-600 text-[11px] leading-relaxed line-clamp-2" title="{{ $item->description }}">
                                        {{ $item->description ?: '-' }}
                                    </p>
                                    @if($item->approver_notes && $item->status !== 'PENDING')
                                        <div class="mt-1.5 p-1.5 bg-slate-50 border border-slate-200 rounded text-[10px] text-slate-700">
                                            <span class="font-semibold text-slate-900">Catatan Otorisator:</span> {{ $item->approver_notes }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Status Badge -->
                                <td class="py-3.5 px-4 text-center">
                                    @if($item->status === 'PENDING')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Menunggu Otorisasi
                                        </span>
                                    @elseif($item->status === 'APPROVED')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i data-lucide="check" class="w-3 h-3"></i>
                                            Disetujui
                                        </span>
                                        <span class="block text-[9px] text-slate-400 mt-0.5">
                                            {{ \Carbon\Carbon::parse($item->action_date)->format('d/m/y H:i') }}
                                        </span>
                                    @elseif($item->status === 'REJECTED')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <i data-lucide="x" class="w-3 h-3"></i>
                                            Ditolak
                                        </span>
                                        <span class="block text-[9px] text-slate-400 mt-0.5">
                                            {{ \Carbon\Carbon::parse($item->action_date)->format('d/m/y H:i') }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi Tindakan -->
                                <td class="py-3.5 px-4 text-right">
                                    @if($item->status === 'PENDING')
                                        @if($item->approval_type === 'STOCK_REQUEST')
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button"
                                                        @click="openSrqSendModal({{ (int) $item->reference_id }})"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-sky-600 text-white hover:bg-sky-700 transition shadow-xs flex items-center gap-1 cursor-pointer">
                                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                                    <span>Proses &amp; Kirim</span>
                                                </button>
                                                <button type="button"
                                                        @click="openSrqRejectModal({{ (int) $item->reference_id }})"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 transition shadow-xs flex items-center gap-1 cursor-pointer">
                                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                    <span>Tolak</span>
                                                </button>
                                            </div>
                                        @else
                                            <div class="flex items-center justify-end gap-1.5">
                                                <!-- Tombol Setujui -->
                                                <button type="button" 
                                                        @click="openConfirmModal({{ $item->id }}, '{{ $item->doc_number }}', '{{ addslashes($item->party_name) }}', 'APPROVE', '{{ number_format($item->requested_amount, 0, ',', '.') }}', '{{ $item->approval_type }}', {{ (int) ($item->reference_id ?? 0) }})"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-xs flex items-center gap-1 cursor-pointer">
                                                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                    <span>Setujui</span>
                                                </button>

                                                <!-- Tombol Tolak -->
                                                <button type="button" 
                                                        @click="openConfirmModal({{ $item->id }}, '{{ $item->doc_number }}', '{{ addslashes($item->party_name) }}', 'REJECT', '{{ number_format($item->requested_amount, 0, ',', '.') }}', '{{ $item->approval_type }}', {{ (int) ($item->reference_id ?? 0) }})"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 transition shadow-xs flex items-center gap-1 cursor-pointer">
                                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                    <span>Tolak</span>
                                                </button>
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-[11px] text-slate-400 italic">Selesai dievaluasi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                        <i data-lucide="inbox" class="w-6 h-6"></i>
                                    </div>
                                    <p class="text-xs font-medium text-slate-600">Tidak ada pengajuan dalam kriteria ini</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Semua permohonan telah selesai diproses atau filter tidak cocok.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pastikan jenis dokumen dan detail di bawah ini sudah sesuai sebelum memproses:
                            </p>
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

    </div>

    <script>
        function approvalCenter() {
            return {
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
                activeSrq: null,
                activeSm: null,
                selectedSourceWhId: '',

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
