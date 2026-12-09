<x-app-layout>
    <x-slot name="title">Request Stok Sales (Quick SM)</x-slot>
    <x-slot name="headerTitle">Request Stok Sales</x-slot>
    <x-slot name="badge">SRQ &bull; Quick SM</x-slot>

    <div x-data="stockRequestWebApp()">
        <!-- Header & Tabs -->
        <div class="mb-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Antrean Request Stok Sales (ACC SPV)</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200">QUICK SM COMPLETED</span>
                </h2>
                <p class="text-xs text-slate-500">Daftar permintaan stok dari sales yang sudah disetujui SPV. Pilih Gudang Sumber (MAIN / INVENTORY) untuk langsung kirim SM ke Gudang Sales.</p>
            </div>

            <!-- Tabs -->
            <div class="flex items-center gap-1.5 bg-slate-200/70 p-1 rounded-2xl shrink-0 flex-wrap">
                <a href="{{ route('inventory.stock-requests', ['tab' => 'READY', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all {{ $tab === 'READY' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <span>Siap Kirim (ACC SPV)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'READY' ? 'bg-white/25 text-white' : 'bg-amber-200 text-amber-900' }}">{{ $counts['ready'] }}</span>
                </a>
                <a href="{{ route('inventory.stock-requests', ['tab' => 'SENT', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all {{ $tab === 'SENT' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <span>Sudah Dikirim</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'SENT' ? 'bg-white/25 text-white' : 'bg-slate-300/70 text-slate-700' }}">{{ $counts['sent'] }}</span>
                </a>
                <a href="{{ route('inventory.stock-requests', ['tab' => 'REJECTED', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all {{ $tab === 'REJECTED' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <span>Ditolak Admin</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'REJECTED' ? 'bg-white/25 text-white' : 'bg-slate-300/70 text-slate-700' }}">{{ $counts['rejected'] }}</span>
                </a>
                <a href="{{ route('inventory.stock-requests', ['tab' => 'ALL', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all {{ $tab === 'ALL' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <span>Semua</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'ALL' ? 'bg-white/25 text-white' : 'bg-slate-300/70 text-slate-700' }}">{{ $counts['all'] }}</span>
                </a>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="mb-4 bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs">
            <form method="GET" action="{{ route('inventory.stock-requests') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari No. SRQ, Nama Sales, Nama SPV, Gudang Sales, atau No. SM..."
                           class="w-full pl-9 pr-3 py-2 text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-sky-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-sky-400"></i>
                    <span>Cari</span>
                </button>
                @if($search !== '')
                <a href="{{ route('inventory.stock-requests', ['tab' => $tab]) }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold text-center">
                    Reset
                </a>
                @endif
            </form>
        </div>

        <!-- Tabel Antrean Request Stok -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">No. Request (SRQ)</th>
                            <th class="py-3 px-4">Sales &amp; Gudang Tujuan</th>
                            <th class="py-3 px-4">Disetujui Oleh SPV</th>
                            <th class="py-3 px-4">Item &amp; Qty Diminta</th>
                            <th class="py-3 px-4 text-center">Status / Ref SM</th>
                            <th class="py-3 px-4 text-center w-44">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($requests as $req)
                            @php
                                $reqItems = $itemsByReq[$req->id] ?? [];
                                $totalQty = collect($reqItems)->sum('quantity');
                                $payloadForModal = [
                                    'id' => $req->id,
                                    'doc_number' => $req->doc_number,
                                    'sales_name' => $req->sales_name,
                                    'sales_code' => $req->sales_code,
                                    'dest_warehouse_name' => $req->dest_warehouse_name,
                                    'cluster_area_id' => $req->cluster_area_id,
                                    'spv_action_by_name' => $req->spv_action_by_name ?: $req->supervisor_name,
                                    'spv_action_at' => $req->spv_action_at ? date('d M Y, H:i', strtotime($req->spv_action_at)) : '-',
                                    'notes' => $req->notes,
                                    'items' => collect($reqItems)->map(fn($it) => [
                                        'product_id' => (int) $it->product_id,
                                        'sku' => $it->sku,
                                        'product_name' => $it->product_name,
                                        'uom' => $it->uom ?? 'PCS',
                                        'quantity' => (int) $it->quantity,
                                    ])->values()->all(),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                    <div class="font-mono font-extrabold text-slate-900">{{ $req->doc_number }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ date('d M Y', strtotime($req->request_date)) }}</div>
                                    @if((int)($req->resubmit_count ?? 0) > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 mt-1 rounded text-[9.5px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300">
                                            PENGAJUAN ULANG #{{ $req->resubmit_count }}
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-bold text-slate-900">{{ $req->sales_name }} <span class="font-mono text-[10px] text-slate-400">[{{ $req->sales_code }}]</span></div>
                                    <div class="text-[11px] text-sky-800 font-semibold mt-0.5 flex items-center gap-1">
                                        <i data-lucide="warehouse" class="w-3 h-3 text-sky-600"></i>
                                        <span>Tujuan: {{ $req->dest_warehouse_name ?? '-' }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400">{{ $req->tap_name ?? '-' }} &bull; {{ $req->cluster_name ?? '-' }}</div>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold text-[11px]">
                                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        <span>{{ $req->spv_action_by_name ?: ($req->supervisor_name ?? '-') }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1 font-mono">
                                        {{ $req->spv_action_at ? date('d M Y • H:i', strtotime($req->spv_action_at)) . ' WIB' : '-' }}
                                    </div>
                                    @if($req->spv_notes)
                                        <div class="text-[10px] italic text-slate-500 mt-0.5">"{{ $req->spv_notes }}"</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="space-y-1">
                                        @foreach($reqItems as $it)
                                            <div class="flex items-center justify-between gap-3 text-[11px] bg-slate-50 px-2 py-1 rounded-lg border border-slate-100">
                                                <span class="font-semibold text-slate-800">{{ $it->product_name }} <span class="font-mono text-[10px] text-slate-400">({{ $it->sku }})</span></span>
                                                <span class="font-mono font-extrabold text-slate-900 shrink-0">{{ number_format($it->quantity) }} {{ $it->uom ?? 'pcs' }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-1.5 font-bold">
                                        Total: {{ count($reqItems) }} item &bull; {{ number_format($totalQty) }} pcs
                                        @if($req->notes)
                                            <span class="block font-normal italic text-slate-500 mt-0.5">Catatan Sales: {{ $req->notes }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
                                    @if($req->status === 'APPROVED_SPV')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-300">
                                            SIAP KIRIM
                                        </span>
                                    @elseif($req->status === 'SENT')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 block mb-1">
                                            TERKIRIM (SM)
                                        </span>
                                        <div class="font-mono text-[11px] font-bold text-cyan-800">{{ $req->sm_number ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-500">Dari: {{ $req->source_warehouse_name ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $req->admin_action_at ? date('d M Y H:i', strtotime($req->admin_action_at)) : '' }}</div>
                                    @elseif($req->status === 'REJECTED_ADMIN')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300 block mb-1">
                                            DITOLAK ADMIN
                                        </span>
                                        <div class="text-[10px] text-rose-700 max-w-[180px] mx-auto whitespace-normal italic">"{{ $req->admin_notes }}"</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top text-center">
                                    @if($req->status === 'APPROVED_SPV')
                                        @can('stock_movement.create')
                                            <div class="flex items-center justify-center gap-1.5">
                                                <button type="button"
                                                        @click="openSendModal({{ json_encode($payloadForModal) }})"
                                                        class="px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-[11px] font-extrabold flex items-center gap-1 shadow-xs cursor-pointer">
                                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                                    <span>Kirim</span>
                                                </button>
                                                <button type="button"
                                                        @click="openRejectModal({{ json_encode($payloadForModal) }})"
                                                        class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-bold flex items-center gap-1 cursor-pointer">
                                                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                                    <span>Tolak</span>
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-slate-400 text-[11px]">View Only</span>
                                        @endcan
                                    @else
                                        <span class="text-slate-400 text-[11px]">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    Belum ada Request Stok Sales pada tab ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($requests->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                    {{ $requests->links() }}
                </div>
            @endif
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
                                <span class="text-[10px] text-slate-400 block mt-1">Hanya menampilkan gudang MAIN &amp; INVENTORY dalam wilayah akses Anda.</span>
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
                sendModalOpen: false,
                rejectModalOpen: false,
                activeReq: null,
                selectedSourceWhId: '',
                allSourceWarehouses: @json($sourceWarehouses ?? []),
                stockBalancesMap: @json($stockBalancesMap ?? []),

                get eligibleSourceWarehouses() {
                    if (!this.activeReq || !this.activeReq.cluster_area_id) {
                        return this.allSourceWarehouses;
                    }
                    const areaId = String(this.activeReq.cluster_area_id);
                    const filtered = this.allSourceWarehouses.filter(w => String(w.area_id) === areaId);
                    return filtered.length > 0 ? filtered : this.allSourceWarehouses;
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
