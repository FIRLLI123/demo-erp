<x-app-layout>
    <x-slot name="title">Keuangan & Piutang</x-slot>
    <x-slot name="headerTitle">Pelunasan & Keuangan</x-slot>
    <x-slot name="badge">AR &bull; TTK &bull; BBM</x-slot>

    <div x-data="financeApp()" x-init="initData()">
        
        <!-- Top Action & Navigation Tabs -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">
                    Pelunasan Piutang & Kas/Bank
                </h2>
            </div>

            <div class="flex items-center gap-2">
                @can('finance.create_ttk')
                <button type="button" 
                        @click="openTtkModal()"
                        class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all cursor-pointer">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>+ Buat TTK</span>
                </button>
                @endcan

                @can('finance.create_bbm')
                <button type="button" 
                        @click="openBbmTunaiModal()"
                        class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all cursor-pointer">
                    <i data-lucide="landmark" class="w-4 h-4"></i>
                    <span>+ BBM Tunai</span>
                    @if(count($pendingCashTtk) > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-amber-400 text-slate-900 font-extrabold">{{ count($pendingCashTtk) }}</span>
                    @endif
                </button>
                @endcan

                <!-- Tab Switcher with Distinct Colors -->
                <div class="flex items-center gap-1.5 bg-slate-200/70 p-1 rounded-2xl shrink-0">
                    <button type="button" 
                            @click="activeTab = 'AR'"
                            class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all shadow-xs cursor-pointer"
                            :class="activeTab === 'AR' ? 'bg-amber-600 text-white shadow-md' : 'text-slate-600 hover:text-slate-900'">
                        <i data-lucide="receipt" class="w-4 h-4"></i>
                        <span>Piutang (AR)</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/20">{{ number_format($receivables->total()) }}</span>
                    </button>

                    <button type="button" 
                            @click="activeTab = 'TTK'"
                            class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all shadow-xs cursor-pointer"
                            :class="activeTab === 'TTK' ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-600 hover:text-slate-900'">
                        <i data-lucide="badge-check" class="w-4 h-4"></i>
                        <span>Kasir (TTK)</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/20">{{ number_format($payments->total()) }}</span>
                    </button>

                    <button type="button" 
                            @click="activeTab = 'BBM'"
                            class="px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition-all shadow-xs cursor-pointer"
                            :class="activeTab === 'BBM' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:text-slate-900'">
                        <i data-lucide="landmark" class="w-4 h-4"></i>
                        <span>Bank Masuk (BBM)</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/20">{{ number_format($bankReceipts->total()) }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================= -->
        <!-- MODAL SETOR KASIR KE BANK (BUAT BBM TUNAI DARI TTK TUNAI) -->
        <!-- ======================================================= -->
        <div x-show="createBbmTunaiOpen" x-cloak x-transition class="mb-6 bg-white rounded-2xl border-2 border-indigo-500/50 p-5 shadow-2xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="p-2 bg-indigo-100 text-indigo-700 rounded-xl">
                        <i data-lucide="landmark" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                            <span>Penerbitan Bukti Bank Masuk (BBM Tunai) - Setor Kasir ke Bank</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">KASIR &rarr; BANK</span>
                        </h3>
                        <p class="text-[11px] text-slate-500">Pilih Tanda Terima Kasir (TTK Tunai) dari kasir/brankas TAP yang uang fisiknya disetorkan ke rekening bank operasional perusahaan.</p>
                    </div>
                </div>
                <button @click="createBbmTunaiOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            @if(count($pendingCashTtk) === 0)
                <div class="py-10 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200 p-6">
                    <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                        <i data-lucide="check" class="w-6 h-6"></i>
                    </div>
                    <h4 class="text-sm font-bold text-slate-800">Semua Uang Kasir Tunai Sudah Disetorkan ke Bank!</h4>
                    <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">Saat ini tidak ada transaksi TTK Tunai yang tertunda. Semua pembayaran tunai telah diterbitkan Bukti Bank Masuk (BBM Tunai).</p>
                    <button type="button" @click="createBbmTunaiOpen = false" class="mt-4 px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition-all">
                        Tutup Formulir
                    </button>
                </div>
            @else
                <form method="POST" action="{{ route('finance.store-bbm-tunai') }}"
                      data-loading-title="Menerbitkan Bukti Bank Masuk Tunai"
                      data-loading-sub="Memproses setoran kas kasir ke rekening bank operasional..."
                      data-doctype="BBM">
                    @csrf

                    <!-- Grid Info Bank Penerima & Tanggal Setor -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 p-4 rounded-xl bg-slate-50/80 border border-slate-200">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Rekening Bank Operasional Tujuan <span class="text-rose-500">*</span>
                            </label>
                            <select x-model="selectedBankId" 
                                    @change="onBankSelectionChange('BBM')"
                                    class="w-full text-xs font-bold text-slate-900 bg-white border border-slate-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <template x-for="b in companyBanks" :key="b.id">
                                    <option :value="b.id" x-text="`${b.bank_name} - ${b.account_number} (${b.account_holder})`"></option>
                                </template>
                            </select>
                            <input type="hidden" name="bank_name" :value="bbmBankName">
                            <input type="hidden" name="account_number" :value="bbmAccountNumber">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Setor ke Bank <span class="text-rose-500">*</span></label>
                            <input type="date" name="receipt_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / No. Slip Setoran Bank</label>
                            <input type="text" name="notes" placeholder="e.g. Setoran Tunai Canvas Pasar Minggu" class="w-full text-xs font-medium bg-white border border-slate-300 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>
                    </div>

                    <!-- Tabel Pilihan TTK Tunai -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold text-slate-800">Daftar TTK Tunai yang Siap Disetorkan ke Bank:</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    {{ count($pendingCashTtk) }} TTK Belum Ber-BBM
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="selectAllPendingCashTtk()" class="px-2.5 py-1 text-[11px] font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg border border-indigo-200 transition-all">
                                    Pilih Semua TTK
                                </button>
                                <button type="button" @click="deselectAllPendingCashTtk()" class="px-2.5 py-1 text-[11px] font-bold bg-slate-50 text-slate-600 hover:bg-slate-100 rounded-lg border border-slate-200 transition-all">
                                    Reset Pilihan
                                </button>
                            </div>
                        </div>

                        <div class="border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100/90 text-slate-600 font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">Pilih</th>
                                        <th class="py-2.5 px-3">No. Dokumen TTK</th>
                                        <th class="py-2.5 px-3">Tanggal TTK</th>
                                        <th class="py-2.5 px-3">Toko / Outlet</th>
                                        <th class="py-2.5 px-3">Sales Terkait</th>
                                        <th class="py-2.5 px-3 text-center">Faktur AR</th>
                                        <th class="py-2.5 px-3 text-right">Nominal Kas (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($pendingCashTtk as $pct)
                                        <tr class="hover:bg-indigo-50/40 cursor-pointer transition-colors"
                                            :class="selectedCashTtkIds.includes({{ $pct->id }}) ? 'bg-indigo-50/60 font-medium' : ''"
                                            @click="toggleCashTtkId({{ $pct->id }})">
                                            <td class="py-2.5 px-3 text-center" @click.stop>
                                                <input type="checkbox" 
                                                       name="payment_ids[]" 
                                                       value="{{ $pct->id }}"
                                                       :checked="selectedCashTtkIds.includes({{ $pct->id }})"
                                                       @change="toggleCashTtkId({{ $pct->id }})"
                                                       class="rounded text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer">
                                            </td>
                                            <td class="py-2.5 px-3 font-mono font-bold text-emerald-800">
                                                {{ $pct->doc_number }}
                                                @if(($pct->payment_category ?? 'FISIK') === 'CAMPURAN')
                                                    <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-sans font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                                                        CAMPURAN
                                                    </span>
                                                @elseif(($pct->payment_category ?? 'FISIK') === 'DEPOSIT')
                                                    <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-sans font-extrabold {{ ($pct->deposit_type ?? '') === 'FINPAY' ? 'bg-violet-100 text-violet-800 border border-violet-200' : (($pct->deposit_type ?? '') === 'MIXED' ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-sky-100 text-sky-800 border border-sky-200') }}">
                                                        DEP {{ ($pct->deposit_type ?? '') === 'MIXED' ? 'LA+FP' : $pct->deposit_type }}
                                                    </span>
                                                @else
                                                    <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-sans font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                        FISIK
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-slate-600">
                                                {{ date('d M Y', strtotime($pct->payment_date)) }}
                                            </td>
                                            <td class="py-2.5 px-3 font-bold text-slate-900">
                                                {{ $pct->customer_name }}
                                                <span class="block text-[10px] text-slate-400 font-normal">Kasir: {{ $pct->cashier_name }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-slate-700 font-semibold">
                                                {{ $pct->sales_summary }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                                    {{ $pct->ar_count }} Faktur
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono font-extrabold text-emerald-700">
                                                Rp {{ number_format($pct->amount, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                                    <tr>
                                        <td colspan="5" class="py-3 px-3 text-right text-slate-700">
                                            Total Kas Fisik yang Disetorkan ke Bank:
                                        </td>
                                        <td colspan="2" class="py-3 px-3 text-right font-mono text-sm font-extrabold text-indigo-700" x-text="'Rp ' + calculatedTotalCashDeposit.toLocaleString('id-ID')"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                        <div class="text-xs text-slate-500 font-medium flex items-center gap-1.5">
                            <i data-lucide="shield-check" class="w-4 h-4 text-indigo-600"></i>
                            <span>Dokumen Bukti Bank Masuk (BBM Tunai) otomatis diterbitkan untuk setiap TTK yang disetor.</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="createBbmTunaiOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-800">
                                Batal
                            </button>
                            <button type="submit" 
                                    :disabled="selectedCashTtkIds.length === 0"
                                    class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white rounded-xl text-xs font-extrabold flex items-center gap-2 shadow-md transition-all">
                                <i data-lucide="landmark" class="w-4 h-4"></i>
                                <span x-text="'Setorkan ke Bank & Terbitkan BBM Tunai (' + selectedCashTtkIds.length + ' TTK)'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>

        <!-- ============================================== -->
        <!-- FORM PELUNASAN TTK (GABUNGAN FISIK & DEPOSIT)  -->
        <!-- ============================================== -->
        <div x-show="createTtkOpen" x-cloak x-transition
             class="mb-6 bg-white rounded-2xl border-2 border-emerald-500/40 p-5 shadow-xl">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="p-2 rounded-xl bg-emerald-100 text-emerald-700">
                        <i data-lucide="badge-check" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-extrabold text-slate-900 text-sm">Formulir Tanda Terima Kasir (TTK)</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">FISIK &bull; DEPOSIT LA &bull; FINPAY</span>
                        </div>
                        <p class="text-[11px] text-slate-500">Pilih TAP &amp; Sales penanggung jawab, lalu centang faktur AR Fisik maupun Deposit (LA / FINPAY) yang disetor.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="createTtkOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('finance.store-ttk') }}" 
                  data-loading-title="Memproses Pembayaran Kasir"
                  data-loading-sub="Menerbitkan TTK dan mengalokasikan saldo pelunasan AR..."
                  data-doctype="TTK">
                @csrf

                <!-- Grid Baris 1: Filter TAP & Sales + Info Transaksi -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                    
                    <!-- 1. Searchable Pilih TAP (Sesuai Hak Akses User) -->
                    <div class="relative" @click.outside="tapDropdownOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Pilih TAP <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="tap_id" :value="selectedTapId" required>
                        <div class="relative flex items-center">
                            <input type="text"
                                   x-model="tapSearchText"
                                   @focus="tapDropdownOpen = true"
                                   @click="tapDropdownOpen = true"
                                   @input="tapDropdownOpen = true; if (!tapSearchText) { selectedTapId = ''; onTapChange(); }"
                                   placeholder="Ketik nama / kode TAP..."
                                   autocomplete="off"
                                   class="w-full text-xs font-bold text-slate-900 bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-8 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                            <button type="button"
                                    x-show="selectedTapId || tapSearchText"
                                    @click="clearTtkTap()"
                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                    title="Hapus pilihan TAP">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-show="!selectedTapId && !tapSearchText"
                                    @click="tapDropdownOpen = !tapDropdownOpen"
                                    class="absolute right-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div x-show="tapDropdownOpen"
                             x-cloak
                             class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl divide-y divide-slate-100">
                            <template x-for="(t, tIdx) in filteredTapOptions" :key="'ttk-tap-' + t.id + '-' + tIdx">
                                <button type="button"
                                        @click="selectTtkTap(t)"
                                        class="w-full text-left px-3 py-2 hover:bg-emerald-50 transition-colors cursor-pointer"
                                        :class="String(selectedTapId) === String(t.id) ? 'bg-emerald-50/70' : ''">
                                    <span class="font-bold text-slate-900 block text-xs truncate" x-text="t.name"></span>
                                    <span class="font-mono text-[10px] text-slate-500" x-text="'[' + (t.code || '-') + '] ' + (t.cluster_name || 'Cluster')"></span>
                                </button>
                            </template>
                            <div x-show="filteredTapOptions.length === 0" class="px-3 py-3 text-center text-slate-400 text-xs">
                                TAP tidak ditemukan.
                            </div>
                        </div>
                    </div>

                    <!-- 2. Searchable Pilih Sales (Per Sales di TAP Terpilih) -->
                    <div class="relative" @click.outside="salesDropdownOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Pilih Sales Penanggung Jawab <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="sales_id" :value="selectedSalesId" required>
                        <div class="relative flex items-center">
                            <input type="text"
                                   x-model="salesSearchText"
                                   @focus="if (selectedTapId) salesDropdownOpen = true"
                                   @click="if (selectedTapId) salesDropdownOpen = true"
                                   @input="salesDropdownOpen = true; if (!salesSearchText) { selectedSalesId = ''; onSalesChange(); }"
                                   :disabled="!selectedTapId"
                                   :placeholder="!selectedTapId ? 'Pilih TAP terlebih dahulu...' : 'Ketik nama / kode sales...'"
                                   autocomplete="off"
                                   class="w-full text-xs font-bold text-slate-900 bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-8 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-100 disabled:cursor-not-allowed">
                            <button type="button"
                                    x-show="(selectedSalesId || salesSearchText) && selectedTapId"
                                    @click="clearTtkSales()"
                                    class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                    title="Hapus pilihan sales">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-show="!selectedSalesId && !salesSearchText && selectedTapId"
                                    @click="salesDropdownOpen = !salesDropdownOpen"
                                    class="absolute right-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div x-show="salesDropdownOpen && selectedTapId"
                             x-cloak
                             class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl divide-y divide-slate-100">
                            <template x-for="(s, sIdx) in filteredSalesSearchOptions" :key="'ttk-sls-' + s.id + '-' + sIdx">
                                <button type="button"
                                        @click="selectTtkSales(s)"
                                        class="w-full text-left px-3 py-2 hover:bg-emerald-50 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                        :class="String(selectedSalesId) === String(s.id) ? 'bg-emerald-50/70' : ''">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900 block text-xs truncate" x-text="s.name"></span>
                                        <span class="font-mono text-[10px] text-slate-500" x-text="s.code || '-'"></span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                                          :class="getSalesUnpaidCount(s.id) > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-400'"
                                          x-text="getSalesUnpaidCount(s.id) + ' Faktur'"></span>
                                </button>
                            </template>
                            <div x-show="filteredSalesSearchOptions.length === 0" class="px-3 py-3 text-center text-slate-400 text-xs">
                                Sales tidak ditemukan di TAP ini.
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pembayaran</label>
                        <input type="date"
                               name="payment_date"
                               x-model="ttkPaymentDate"
                               min="{{ now()->subDays(7)->toDateString() }}"
                               max="{{ now()->toDateString() }}"
                               required
                               class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        <span class="text-[10px] text-slate-400 block mt-1">Maks. backdate 7 hari ({{ now()->subDays(7)->format('d M Y') }} – Hari Ini). Tanggal dokumen TTK.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kasir / Penerima</label>
                        <input type="text" name="cashier_name" value="{{ auth()->user()->name ?? 'Kasir' }}" required class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                    </div>
                </div>

                <!-- DAFTAR FAKTUR AR MILIK SALES TERPILIH (MULTI-AR GABUNGAN FISIK & DEPOSIT) -->
                <div x-show="selectedSalesId" class="mb-5">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 mb-2.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-extrabold text-slate-800">Daftar Faktur Piutang (AR) Outstanding:</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800" x-text="filteredSalesArList.length + ' / ' + salesArList.length + ' Faktur'"></span>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <!-- Filter Tanggal AR (Preset Report + Kustom Tanggal) -->
                            <div class="relative" @click.outside="ttkArDateOpen = false">
                                <button type="button"
                                        @click="ttkArDateOpen = !ttkArDateOpen"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-[11px] font-bold transition-all cursor-pointer"
                                        :class="ttkArDatePreset !== 'ALL' ? 'bg-amber-50 border-amber-400 text-amber-900 shadow-2xs' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50'">
                                    <i data-lucide="calendar-days" class="w-3.5 h-3.5 text-amber-600"></i>
                                    <span x-text="'Tgl AR: ' + ttkArDateLabel"></span>
                                    <i data-lucide="chevron-down" class="w-3 h-3 text-slate-400"></i>
                                </button>

                                <div x-show="ttkArDateOpen"
                                     x-cloak
                                     x-transition
                                     class="absolute right-0 mt-1.5 w-72 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 p-3 space-y-2.5">
                                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Filter Tanggal Faktur AR</div>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <button type="button" @click="setTtkArDatePreset('ALL')"
                                                :class="ttkArDatePreset === 'ALL' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer text-left">Semua Tanggal</button>
                                        <button type="button" @click="setTtkArDatePreset('today')"
                                                :class="ttkArDatePreset === 'today' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer text-left">Hari Ini</button>
                                        <button type="button" @click="setTtkArDatePreset('this_week')"
                                                :class="ttkArDatePreset === 'this_week' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer text-left">Minggu Ini</button>
                                        <button type="button" @click="setTtkArDatePreset('this_month')"
                                                :class="ttkArDatePreset === 'this_month' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer text-left">Bulan Ini</button>
                                        <button type="button" @click="setTtkArDatePreset('last_month')"
                                                :class="ttkArDatePreset === 'last_month' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer text-left col-span-2">Bulan Kemarin</button>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100">
                                        <div class="text-[10px] font-bold text-slate-500 mb-1.5">Kustom Tanggal Manual:</div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-400 mb-0.5">Dari</label>
                                                <input type="date"
                                                       x-model="ttkArDateFrom"
                                                       @change="ttkArDatePreset = (ttkArDateFrom || ttkArDateTo) ? 'custom' : 'ALL'"
                                                       class="w-full text-[11px] font-semibold bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:border-amber-500">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-400 mb-0.5">Sampai</label>
                                                <input type="date"
                                                       x-model="ttkArDateTo"
                                                       @change="ttkArDatePreset = (ttkArDateFrom || ttkArDateTo) ? 'custom' : 'ALL'"
                                                       class="w-full text-[11px] font-semibold bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:border-amber-500">
                                            </div>
                                        </div>
                                        <div class="mt-2 flex justify-end">
                                            <button type="button" @click="ttkArDateOpen = false" class="px-3 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-bold cursor-pointer">Terapkan</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Filter Cepat Kategori AR (Opsional, Default Semua) -->
                            <div class="flex items-center gap-0.5 bg-slate-100 border border-slate-200 p-0.5 rounded-lg text-[11px] font-bold">
                                <button type="button" @click="ttkArCategoryFilter = 'ALL'"
                                        :class="ttkArCategoryFilter === 'ALL' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                        class="px-2 py-1 rounded-md transition-all cursor-pointer">Semua</button>
                                <button type="button" @click="ttkArCategoryFilter = 'FISIK'"
                                        :class="ttkArCategoryFilter === 'FISIK' ? 'bg-emerald-600 text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                        class="px-2 py-1 rounded-md transition-all cursor-pointer">Fisik</button>
                                <button type="button" @click="ttkArCategoryFilter = 'DEPOSIT_LA'"
                                        :class="ttkArCategoryFilter === 'DEPOSIT_LA' ? 'bg-sky-600 text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                        class="px-2 py-1 rounded-md transition-all cursor-pointer">Dep LA</button>
                                <button type="button" @click="ttkArCategoryFilter = 'DEPOSIT_FINPAY'"
                                        :class="ttkArCategoryFilter === 'DEPOSIT_FINPAY' ? 'bg-violet-600 text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                        class="px-2 py-1 rounded-md transition-all cursor-pointer">Dep Finpay</button>
                            </div>

                            <button type="button" @click="selectAllAr()" class="px-2.5 py-1.5 text-[11px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg border border-emerald-200 transition-all cursor-pointer inline-flex items-center gap-1">
                                <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                <span>Pilih Semua</span>
                            </button>
                            <button type="button" @click="deselectAllAr()" class="px-2.5 py-1.5 text-[11px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg border border-rose-200 transition-all cursor-pointer inline-flex items-center gap-1">
                                <i data-lucide="x-square" class="w-3.5 h-3.5"></i>
                                <span>Hapus Semua</span>
                            </button>
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-xl overflow-hidden shadow-xs">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100/80 text-slate-600 font-bold border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3 w-10 text-center">
                                        <input type="checkbox"
                                               :checked="isAllArSelected"
                                               @change="toggleAllAr($event.target.checked)"
                                               title="Pilih Semua / Hapus Semua"
                                               class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                                    </th>
                                    <th class="py-2.5 px-3">No. Faktur AR</th>
                                    <th class="py-2.5 px-3">Outlet / RS / Digipos</th>
                                    <th class="py-2.5 px-3">Ref Dokumen &amp; Kategori</th>
                                    <th class="py-2.5 px-3">Deskripsi / Catatan</th>
                                    <th class="py-2.5 px-3 text-right">Total Tagihan</th>
                                    <th class="py-2.5 px-3 text-right">Sisa Piutang Awal</th>
                                    <th class="py-2.5 px-3 text-right w-44">Nominal Bayar (Rp)</th>
                                    <th class="py-2.5 px-3 text-right">Sisa Setelah Bayar</th>
                                    <th class="py-2.5 px-3 text-center w-24">Aksi / Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="ar in filteredSalesArList" :key="ar.id">
                                    <tr :class="selectedAllocations[ar.id]?.selected ? 'bg-emerald-50/40 font-medium' : 'hover:bg-slate-50'">
                                        <td class="py-2.5 px-3 text-center">
                                            <input type="checkbox" 
                                                   :checked="selectedAllocations[ar.id]?.selected" 
                                                   @change="toggleArSelection(ar)"
                                                   class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                                        </td>
                                        <td class="py-2.5 px-3 font-mono font-bold text-amber-900">
                                            <span class="block" x-text="ar.doc_number"></span>
                                            <span class="text-[10px] font-normal text-slate-400" x-text="ar.invoice_date ? 'Tgl: ' + String(ar.invoice_date).slice(0, 10) : ''"></span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="font-bold text-slate-900 block" x-text="ar.customer_name"></span>
                                            <span class="text-[10px] font-mono text-slate-400" x-text="ar.customer_code + (ar.customer_nomor_rs ? ' • RS: ' + ar.customer_nomor_rs : '') + (ar.customer_digipos_id ? ' • Digi: ' + ar.customer_digipos_id : '')"></span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="font-mono text-slate-700" x-text="ar.so_number || '-'"></span>
                                            <template x-if="ar.ar_category === 'DEPOSIT'">
                                                <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-extrabold"
                                                      :class="ar.deposit_type === 'FINPAY' ? (((ar.finpay_subtype || '').toUpperCase() === 'ST' || String(ar.ref_doc_number || '').toUpperCase().startsWith('DFPST/')) ? 'bg-fuchsia-100 text-fuchsia-800 border border-fuchsia-200' : 'bg-violet-100 text-violet-800 border border-violet-200') : 'bg-sky-100 text-sky-800 border border-sky-200'"
                                                      x-text="ar.deposit_type === 'FINPAY' ? ('DEPOSIT FINPAY' + ((ar.finpay_subtype || '').toUpperCase() === 'ST' || String(ar.ref_doc_number || '').toUpperCase().startsWith('DFPST/') ? ' ST' : ((ar.finpay_subtype || '').toUpperCase() === 'REG' || String(ar.ref_doc_number || '').toUpperCase().startsWith('DFPREG/') ? ' REG' : ''))) : ('DEPOSIT ' + (ar.deposit_type || ''))"></span>
                                            </template>
                                            <template x-if="ar.ar_category !== 'DEPOSIT' && ar.so_channel === 'MOBILE_SALES'">
                                                <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                                                    FISIK &bull; MOBILE
                                                </span>
                                            </template>
                                            <template x-if="ar.ar_category !== 'DEPOSIT' && ar.so_channel === 'WEB_ADMIN'">
                                                <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                    FISIK &bull; OFFICE
                                                </span>
                                            </template>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-700">
                                            <span class="text-xs italic text-slate-600" x-text="ar.so_notes || '-'"></span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono text-slate-600" x-text="'Rp ' + Number(ar.total_amount).toLocaleString('id-ID')"></td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-700" x-text="'Rp ' + Number(ar.balance_amount).toLocaleString('id-ID')"></td>
                                        <td class="py-2.5 px-3 text-right">
                                            <input type="number" 
                                                   :name="'allocations[' + ar.id + '][amount]'" 
                                                   x-model.number="selectedAllocations[ar.id].amount"
                                                   @input="onAmountInput(ar)"
                                                   :disabled="!selectedAllocations[ar.id]?.selected"
                                                   :max="ar.balance_amount"
                                                   min="0"
                                                   class="w-full text-right font-mono text-xs font-bold px-2 py-1.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                                   :class="selectedAllocations[ar.id]?.selected ? 'bg-white border-emerald-400 text-emerald-900' : 'bg-slate-100 border-slate-200 text-slate-400'">
                                        </td>
                                        <!-- Realtime Sisa Piutang Setelah Bayar -->
                                        <td class="py-2.5 px-3 text-right">
                                            <template x-if="selectedAllocations[ar.id]?.selected">
                                                <div>
                                                    <span class="font-mono font-extrabold text-xs block" 
                                                          :class="getArRemaining(ar) === 0 ? 'text-emerald-700' : 'text-amber-700'" 
                                                          x-text="'Rp ' + Number(getArRemaining(ar)).toLocaleString('id-ID')">
                                                    </span>
                                                    <template x-if="getArRemaining(ar) === 0">
                                                        <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                            LUNAS
                                                        </span>
                                                    </template>
                                                    <template x-if="getArRemaining(ar) > 0 && selectedAllocations[ar.id].amount > 0">
                                                        <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                            CICILAN
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="!selectedAllocations[ar.id]?.selected">
                                                <span class="font-mono text-slate-400 text-xs">-</span>
                                            </template>
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <button type="button" 
                                                    @click="payFullAr(ar)"
                                                    class="px-2 py-1 text-[10px] font-bold rounded bg-slate-200 hover:bg-emerald-600 hover:text-white transition-all cursor-pointer">
                                                Lunas
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredSalesArList.length === 0">
                                    <td colspan="10" class="py-6 px-4 text-center text-slate-400 text-xs italic">
                                        Tidak ada faktur AR belum lunas yang sesuai dengan filter tanggal/kategori ini.
                                    </td>
                                </tr>
                            </tbody>
                            {{-- Hidden inputs untuk AR yang sudah tercentang namun sedang tersembunyi oleh filter tanggal/kategori --}}
                            <template x-for="ar in hiddenSelectedSalesArList" :key="'hidden-ar-' + ar.id">
                                <input type="hidden" :name="'allocations[' + ar.id + '][amount]'" :value="selectedAllocations[ar.id]?.amount || 0">
                            </template>
                            <tfoot class="bg-slate-50 font-bold border-t border-slate-200 divide-y divide-slate-100">
                                <tr>
                                    <td colspan="6" class="py-2.5 px-3 text-right text-slate-600">
                                        Total Piutang Faktur Terpilih:
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800" x-text="'Rp ' + calculatedSelectedTotalAr.toLocaleString('id-ID')"></td>
                                    <td class="py-2.5 px-3 text-right font-mono text-sm font-extrabold text-emerald-700" x-text="'Rp ' + calculatedTotalPay.toLocaleString('id-ID')"></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-extrabold" :class="calculatedTotalRemainingBalance > 0 ? 'text-amber-700' : 'text-emerald-700'" x-text="'Rp ' + calculatedTotalRemainingBalance.toLocaleString('id-ID')"></td>
                                    <td class="py-2.5 px-3 text-center text-[10px] text-slate-500" x-text="selectedCount + ' Faktur'"></td>
                                </tr>
                                <tr>
                                    <td colspan="10" class="py-2 px-3 bg-slate-100/60 text-right text-xs">
                                        <div class="flex items-center justify-between">
                                            <span class="text-slate-500 font-normal">
                                                *Faktur yang masih memiliki sisa saldo akan berstatus <strong>PARTIAL</strong> dan otomatis dapat disetorkan kembali pada TTK berikutnya.
                                            </span>
                                            <div class="flex items-center gap-3">
                                                <span class="text-[11px] text-slate-600">Status Pembayaran:</span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200" x-text="paidCount + ' Lunas'"></span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200" x-text="partialCount + ' Cicilan (Sebagian)'"></span>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Grid Baris 2: Metode Pembayaran & Detail BBM -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Metode Pembayaran <span class="text-rose-500">*</span>
                        </label>
                        <select name="payment_method" 
                                x-model="paymentMethod" 
                                required 
                                class="w-full text-xs font-bold text-slate-900 bg-white border border-slate-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <option value="CASH">Tunai (Kasir TAP - Perlu Setor BBM)</option>
                            <option value="TRANSFER">Non Tunai / Transfer Bank (BBM Otomatis)</option>
                        </select>
                    </div>

                    <!-- Info Kasir jika Pembayaran TUNAI -->
                    <div x-show="paymentMethod === 'CASH'" class="md:col-span-2 p-3 bg-amber-50 rounded-xl border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5">
                        <i data-lucide="banknote" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
                        <div>
                            <span class="font-extrabold block text-amber-950">Pembayaran Kasir Tunai (Physical Cash)</span>
                            <span class="text-[11px] text-amber-800 leading-relaxed block mt-0.5">
                                Uang fisik disimpan di brankas/kasir TAP. <strong>BBM Tunai TIDAK langsung dibuat</strong>, melainkan disetorkan nanti melalui tab <b>Bukti Bank Masuk (BBM)</b> saat uang kas disetor ke bank.
                            </span>
                        </div>
                    </div>

                    <!-- Input Bank Penerima jika NON-TUNAI -->
                    <div x-show="paymentMethod !== 'CASH'" class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Rekening Bank Penerima (Master Bank) <span class="text-rose-500">*</span>
                        </label>
                        <select x-model="selectedTtkBankId" 
                                @change="onBankSelectionChange('TTK')"
                                class="w-full text-xs font-bold text-slate-900 bg-white border border-slate-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <template x-for="b in companyBanks" :key="b.id">
                                <option :value="b.id" x-text="`${b.bank_name} - ${b.account_number} (${b.account_holder})`"></option>
                            </template>
                        </select>
                        <input type="hidden" name="bank_name" :value="ttkBankName">
                        <input type="hidden" name="account_number" :value="ttkAccountNumber">
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan</label>
                        <input type="text" name="notes" placeholder="e.g. Pembayaran pelunasan faktur SA & Voucher Fisik" class="w-full text-xs font-medium bg-white border border-slate-300 rounded-xl px-3 py-2.5 focus:outline-none">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="createTtkOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-800">
                        Batal
                    </button>
                    <button type="submit" 
                            :disabled="calculatedTotalPay <= 0"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white rounded-xl text-xs font-extrabold flex items-center gap-2 shadow-md transition-all">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        <span x-text="paymentMethod === 'CASH' ? 'Simpan TTK (Penerimaan Tunai Kasir)' : 'Simpan TTK & Terbitkan BBM Non Tunai'"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ============================================== -->
        <!-- TAB 1: DAFTAR PIUTANG USAHA (AR)               -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'AR'" x-cloak>
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="receipt" class="w-4 h-4 text-amber-600"></i>
                        <span>Faktur Piutang Usaha (AR)</span>
                    </h3>

                    <!-- Filter Kategori AR & Search Server-Side -->
                    <form method="GET" action="{{ route('finance.index') }}" class="flex items-center gap-2.5 flex-wrap">
                        <input type="hidden" name="tab" value="AR">
                        <input type="hidden" name="per_page" value="{{ $perPage ?? 20 }}">
                        <div class="flex items-center gap-1 bg-slate-200/75 border border-slate-300 p-1 rounded-xl text-xs font-bold flex-wrap">
                            @foreach(['ALL' => ['Semua', 'bg-white text-slate-900'], 'FISIK' => ['Fisik (SO)', 'bg-emerald-600 text-white'], 'DEPOSIT_LA' => ['Deposit LA', 'bg-sky-600 text-white'], 'DEPOSIT_FINPAY' => ['Deposit FINPAY', 'bg-violet-600 text-white']] as $fKey => [$fLabel, $fActive])
                                <button type="submit" name="ar_filter" value="{{ $fKey }}"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer {{ ($arFilter ?? 'ALL') === $fKey ? $fActive . ' shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $fLabel }}
                                </button>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-1.5">
                            <div class="vd-search-wrap relative inline-flex items-center w-56 sm:w-64">
                                <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                                    <i data-lucide="search" class="w-4 h-4"></i>
                                </div>
                                <input type="text" name="ar_q" value="{{ $arSearch ?? '' }}" placeholder="Cari No. AR, SO/DLA, Customer, Sales..."
                                       class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-3 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none">
                            </div>
                            <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Cari</button>
                            @if(($arFilter ?? 'ALL') !== 'ALL' || !empty($arSearch))
                                <a href="{{ route('finance.index', ['tab' => 'AR', 'per_page' => $perPage ?? 20]) }}" class="px-2.5 py-2 rounded-xl bg-white border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-bold">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-600 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">No. AR</th>
                                <th class="py-3 px-4">Ref Dokumen &amp; Kategori</th>
                                <th class="py-3 px-4">Customer</th>
                                <th class="py-3 px-4">Sales</th>
                                <th class="py-3 px-4">Jatuh Tempo</th>
                                <th class="py-3 px-4 text-right">Tagihan</th>
                                <th class="py-3 px-4 text-right">Terbayar</th>
                                <th class="py-3 px-4 text-right">Sisa Piutang</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($receivables as $ar)
                                @php
                                    $isDepositAr = ($ar->ar_category ?? 'FISIK') === 'DEPOSIT';
                                    $isFinpayAr = $isDepositAr && (($ar->deposit_type ?? '') === 'FINPAY');
                                    $isLaAr = $isDepositAr && !$isFinpayAr;
                                    $arRowBorder = $isFinpayAr ? 'border-l-4 border-violet-500' : ($isLaAr ? 'border-l-4 border-sky-500' : 'border-l-4 border-amber-400');
                                    $arNoColor = $isFinpayAr ? 'text-violet-700' : ($isLaAr ? 'text-sky-700' : 'text-amber-800');
                                    $arRefColor = $isFinpayAr ? 'text-violet-900' : ($isLaAr ? 'text-sky-900' : 'text-slate-700');
                                    $arHoverBg = $isFinpayAr ? 'hover:bg-violet-50/50' : ($isLaAr ? 'hover:bg-sky-50/50' : 'hover:bg-amber-50/40');
                                    $arSelectedBg = $isFinpayAr ? 'bg-violet-50/80' : ($isLaAr ? 'bg-sky-50/80' : 'bg-amber-50/70');
                                    $arBtnColor = $isFinpayAr ? 'bg-violet-600 hover:bg-violet-700' : ($isLaAr ? 'bg-sky-600 hover:bg-sky-700' : 'bg-emerald-600 hover:bg-emerald-700');
                                @endphp
                                <tr class="{{ $arRowBorder }} {{ $arHoverBg }} transition-colors cursor-pointer"
                                    :class="selectedAr?.id === {{ $ar->id }} ? '{{ $arSelectedBg }}' : ''"
                                    @click="selectAr({{ json_encode($ar) }})">
                                    <td class="py-3.5 px-4 font-mono font-extrabold {{ $arNoColor }}">
                                        {{ $ar->doc_number }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-mono {{ $arRefColor }} font-bold">{{ $ar->so_number ?? '-' }}</div>
                                        @if($isFinpayAr)
                                            @php
                                                $arFpSub = strtoupper(trim((string) ($ar->finpay_subtype ?? '')));
                                                if ($arFpSub === '') {
                                                    $refU = strtoupper((string) ($ar->ref_doc_number ?? ''));
                                                    if (str_starts_with($refU, 'DFPREG/')) $arFpSub = 'REG';
                                                    elseif (str_starts_with($refU, 'DFPST/')) $arFpSub = 'ST';
                                                }
                                            @endphp
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-extrabold {{ $arFpSub === 'ST' ? 'bg-fuchsia-600' : 'bg-violet-600' }} text-white shadow-2xs tracking-wide">
                                                DEPOSIT FINPAY{{ $arFpSub !== '' ? ' ' . $arFpSub : '' }}
                                            </span>
                                        @elseif($isLaAr)
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-extrabold bg-sky-600 text-white shadow-2xs tracking-wide">
                                                DEPOSIT LA
                                            </span>
                                        @elseif($ar->so_channel === 'MOBILE_SALES')
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                                                FISIK &bull; MOBILE
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                FISIK &bull; OFFICE
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        {{ $ar->customer_name }}
                                        <span class="block text-[11px] font-normal text-slate-400">Code: {{ $ar->customer_code }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">
                                        {{ $ar->sales_name ?? 'TAP Admin' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        {{ date('d M Y', strtotime($ar->due_date)) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono font-bold text-slate-800">
                                        Rp {{ number_format($ar->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono text-emerald-600">
                                        Rp {{ number_format($ar->paid_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono font-extrabold text-rose-600">
                                        Rp {{ number_format($ar->balance_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($ar->status === 'PAID')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                LUNAS (PAID)
                                            </span>
                                        @elseif($ar->status === 'PARTIAL')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300">
                                                PARTIAL
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                                                UNPAID
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center" @click.stop>
                                        @if($ar->status !== 'PAID' && $ar->balance_amount > 0)
                                            <button type="button" 
                                                    @click="quickPaySingleAr({{ json_encode($ar) }})" 
                                                    class="px-2.5 py-1 {{ $arBtnColor }} text-white rounded-lg text-[11px] font-bold shadow-xs transition-all cursor-pointer">
                                                Bayar TTK
                                            </button>
                                        @else
                                            <span class="text-slate-400 text-xs italic">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="py-8 text-center text-slate-400">
                                        Belum ada data Piutang (AR).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Server-Side Pagination Footer (AR) -->
                @if($receivables->total() > 0)
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 text-slate-600 font-medium">
                        <span>
                            Menampilkan <strong class="text-slate-900">{{ $receivables->firstItem() }}</strong> -
                            <strong class="text-slate-900">{{ $receivables->lastItem() }}</strong>
                            dari <strong class="text-slate-900">{{ number_format($receivables->total()) }}</strong> faktur AR
                        </span>
                        <span class="text-slate-300">|</span>
                        <form method="GET" action="{{ route('finance.index') }}" class="inline-flex items-center gap-1.5">
                            @foreach(request()->except(['per_page', 'ar_page', 'tab']) as $k => $v)
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endforeach
                            <input type="hidden" name="tab" value="AR">
                            <span>Baris:</span>
                            <select name="per_page" onchange="this.form.submit()" class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-bold text-slate-800">
                                @foreach([10, 20, 50, 100] as $sz)
                                    <option value="{{ $sz }}" {{ ($perPage ?? 20) == $sz ? 'selected' : '' }}>{{ $sz }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div>
                        {{ $receivables->appends(['tab' => 'AR'])->links() }}
                    </div>
                </div>
                @endif
            </div>

            <!-- INLINE DETAIL PIUTANG DI BAWAH TABEL -->
            <template x-if="selectedAr">
                <div id="arDetailSection" class="mt-4 bg-white rounded-2xl border border-amber-500/30 p-5 shadow-sm">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-100 text-amber-800">DETAIL AR</span>
                            <h4 class="font-bold text-slate-900 text-xs font-mono" x-text="selectedAr.doc_number"></h4>
                        </div>
                        <span class="text-xs text-slate-400">Klik baris lain pada tabel untuk mengganti preview</span>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                        <div class="p-3 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px]">Toko / Pelanggan:</span>
                            <span class="font-extrabold text-slate-800" x-text="selectedAr.customer_name"></span>
                            <span class="block text-[11px] text-slate-500" x-text="'Telp: ' + (selectedAr.customer_phone || '-')"></span>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px]">Sales Penanggung Jawab:</span>
                            <span class="font-extrabold text-slate-800" x-text="selectedAr.sales_name || 'TAP Admin'"></span>
                            <span class="block text-[11px] font-bold text-purple-600" x-text="selectedAr.so_channel"></span>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px]">Ref Sales Order:</span>
                            <span class="font-mono font-bold text-slate-800" x-text="selectedAr.so_number || '-'"></span>
                        </div>
                        <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-200">
                            <span class="text-amber-800 block text-[10px] font-bold">Sisa Piutang Saat Ini:</span>
                            <span class="font-mono text-sm font-extrabold text-rose-600" x-text="'Rp ' + Number(selectedAr.balance_amount).toLocaleString('id-ID')"></span>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- ============================================== -->
        <!-- TAB 2: DAFTAR TANDA TERIMA KASIR (TTK)         -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'TTK'" x-cloak>
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="badge-check" class="w-4 h-4 text-emerald-600"></i>
                        <span>Tanda Terima Kasir (TTK)</span>
                    </h3>

                    <!-- Filter Kategori TTK & Search Server-Side -->
                    <form method="GET" action="{{ route('finance.index') }}" class="flex items-center gap-2.5 flex-wrap">
                        <input type="hidden" name="tab" value="TTK">
                        <input type="hidden" name="per_page" value="{{ $perPage ?? 20 }}">
                        <div class="flex items-center gap-1 bg-slate-200/75 border border-slate-300 p-1 rounded-xl text-xs font-bold flex-wrap">
                            @foreach(['ALL' => ['Semua', 'bg-white text-slate-900'], 'FISIK' => ['TTK Fisik', 'bg-emerald-600 text-white'], 'DEPOSIT_LA' => ['TTK Deposit LA', 'bg-sky-600 text-white'], 'DEPOSIT_FINPAY' => ['TTK Deposit FINPAY', 'bg-violet-600 text-white'], 'CAMPURAN' => ['Campuran', 'bg-amber-600 text-white']] as $fKey => [$fLabel, $fActive])
                                <button type="submit" name="ttk_filter" value="{{ $fKey }}"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer {{ ($ttkFilter ?? 'ALL') === $fKey ? $fActive . ' shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $fLabel }}
                                </button>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-1.5">
                            <div class="vd-search-wrap relative inline-flex items-center w-56 sm:w-64">
                                <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                                    <i data-lucide="search" class="w-4 h-4"></i>
                                </div>
                                <input type="text" name="ttk_q" value="{{ $ttkSearch ?? '' }}" placeholder="Cari No. TTK, Customer, Sales, Ref BBM..."
                                       class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-3 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none">
                            </div>
                            <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Cari</button>
                            @if(($ttkFilter ?? 'ALL') !== 'ALL' || !empty($ttkSearch))
                                <a href="{{ route('finance.index', ['tab' => 'TTK', 'per_page' => $perPage ?? 20]) }}" class="px-2.5 py-2 rounded-xl bg-white border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-bold">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-600 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">No. TTK</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Customer</th>
                                <th class="py-3 px-4">Sales</th>
                                <th class="py-3 px-4">Metode</th>
                                <th class="py-3 px-4 text-center">Faktur</th>
                                <th class="py-3 px-4 text-right">Pembayaran</th>
                                <th class="py-3 px-4">Ref BBM</th>
                                <th class="py-3 px-4 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($payments as $p)
                                @php
                                    $ttkCatRow = strtoupper((string) ($p->payment_category ?? 'FISIK'));
                                    $ttkDepRow = strtoupper((string) ($p->deposit_type ?? ''));
                                    $isCampuranTtk = $ttkCatRow === 'CAMPURAN';
                                    $isDepTtk = $ttkCatRow === 'DEPOSIT';
                                    $isMixedDepTtk = $isDepTtk && $ttkDepRow === 'MIXED';
                                    $isFinpayTtk = $isDepTtk && $ttkDepRow === 'FINPAY';
                                    $isLaTtk = $isDepTtk && !$isFinpayTtk && !$isMixedDepTtk;
                                    $ttkBorder = $isCampuranTtk ? 'border-l-4 border-amber-500' : ($isMixedDepTtk ? 'border-l-4 border-indigo-500' : ($isFinpayTtk ? 'border-l-4 border-violet-500' : ($isLaTtk ? 'border-l-4 border-sky-500' : 'border-l-4 border-emerald-400')));
                                    $ttkNoColor = $isCampuranTtk ? 'text-amber-800' : ($isMixedDepTtk ? 'text-indigo-700' : ($isFinpayTtk ? 'text-violet-700' : ($isLaTtk ? 'text-sky-700' : 'text-emerald-800')));
                                @endphp
                                <tr class="{{ $ttkBorder }} hover:bg-emerald-50/40 transition-colors cursor-pointer"
                                    :class="selectedPayment?.id === {{ $p->id }} ? 'bg-emerald-50/70' : ''"
                                    @click="selectPayment({{ json_encode($p) }})">
                                    <td class="py-3.5 px-4 font-mono font-extrabold {{ $ttkNoColor }}">
                                        <div>{{ $p->doc_number }}</div>
                                        @if($isCampuranTtk)
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-sans font-extrabold bg-amber-600 text-white shadow-2xs tracking-wide">
                                                TTK CAMPURAN
                                            </span>
                                        @elseif($isMixedDepTtk)
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-sans font-extrabold bg-indigo-600 text-white shadow-2xs tracking-wide">
                                                TTK DEPOSIT LA+FP
                                            </span>
                                        @elseif($isFinpayTtk)
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-sans font-extrabold bg-violet-600 text-white shadow-2xs tracking-wide">
                                                TTK DEPOSIT FINPAY
                                            </span>
                                        @elseif($isLaTtk)
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-sans font-extrabold bg-sky-600 text-white shadow-2xs tracking-wide">
                                                TTK DEPOSIT LA
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-md text-[9.5px] font-sans font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                                TTK FISIK
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        {{ date('d M Y', strtotime($p->payment_date)) }}
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        {{ $p->customer_name }}
                                        <span class="block text-[11px] font-normal text-slate-400">Kasir: {{ $p->cashier_name }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700 font-semibold">
                                        {{ $p->sales_summary }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($p->payment_method === 'CASH')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                TUNAI (CASH)
                                            </span>
                                        @elseif($p->payment_method === 'TRANSFER')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                TRANSFER BANK
                                            </span>
                                        @elseif($p->payment_method === 'DEPOSIT')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                                SALDO TITIPAN
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                POTONGAN RETUR
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $p->ar_count }} Faktur
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono font-extrabold text-emerald-700">
                                        Rp {{ number_format($p->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if(!empty($p->bbm_number))
                                            <div class="font-mono text-indigo-700 font-bold">{{ $p->bbm_number }}</div>
                                            @if($p->bbm_type === 'TUNAI')
                                                <span class="text-[9px] font-extrabold text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">BBM TUNAI</span>
                                            @elseif($p->bbm_type === 'NON_TUNAI')
                                                <span class="text-[9px] font-extrabold text-indigo-700 bg-indigo-50 px-1.5 py-0.2 rounded border border-indigo-200">BBM NON TUNAI</span>
                                            @endif
                                        @else
                                            @if($p->payment_method === 'CASH')
                                                <div class="inline-flex flex-col items-start gap-1">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 inline-flex items-center gap-1">
                                                        <i data-lucide="clock" class="w-3 h-3 text-amber-600"></i>
                                                        <span>Menunggu Setor Bank</span>
                                                    </span>
                                                    <button type="button" 
                                                            @click.stop="openBbmTunaiModal({{ $p->id }})"
                                                            class="text-[10px] font-extrabold text-indigo-600 hover:text-indigo-800 hover:underline inline-flex items-center gap-0.5">
                                                        <span>+ BBM Tunai</span>
                                                        <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="text-slate-400 font-mono text-xs">-</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center" @click.stop>
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="{{ route('finance.print-kwitansi', $p->id) }}" 
                                               target="_blank"
                                               class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition-all">
                                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                                <span>Kwitansi</span>
                                            </a>

                                            {{-- Tombol Void TTK jika belum berstatus VOID --}}
                                            @if(($p->status ?? 'COMPLETED') !== 'VOID')
                                                @can('finance.void_payment')
                                                <form method="POST" action="{{ route('finance.void-ttk', $p->id) }}"
                                                      data-confirm="Konfirmasi Void / Pembatalan TTK"
                                                      data-confirm-text="Apakah Anda yakin ingin membatalkan (VOID) Tanda Terima Kasir {{ $p->doc_number }}?{{ !empty($p->bbm_number) ? ' Peringatan: Dokumen ini terhubung ke BBM ' . $p->bbm_number . ' dan harus di-VOID BBM-nya terlebih dahulu.' : ' Saldo faktur piutang (AR) akan dikembalikan ke kondisi belum lunas.' }}"
                                                      data-confirm-type="danger"
                                                      data-confirm-btn="Ya, Void TTK"
                                                      data-cancel-btn="Tidak, Kembali"
                                                      data-loading-title="Memproses Void TTK"
                                                      data-loading-sub="Membatalkan TTK & memulihkan saldo piutang..."
                                                      data-doctype="VOID"
                                                      class="inline">
                                                    @csrf
                                                    <button type="submit" 
                                                            title="Batalkan / Void TTK"
                                                            class="px-2 py-1 rounded-lg text-[11px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition-all cursor-pointer flex items-center gap-0.5">
                                                        <i data-lucide="ban" class="w-3 h-3"></i>
                                                        <span>Void</span>
                                                    </button>
                                                </form>
                                                @endcan
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-200 text-slate-600">VOID</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-8 text-center text-slate-400">
                                        Belum ada transaksi Tanda Terima Kasir (TTK).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Server-Side Pagination Footer (TTK) -->
                @if($payments->total() > 0)
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 text-slate-600 font-medium">
                        <span>
                            Menampilkan <strong class="text-slate-900">{{ $payments->firstItem() }}</strong> -
                            <strong class="text-slate-900">{{ $payments->lastItem() }}</strong>
                            dari <strong class="text-slate-900">{{ number_format($payments->total()) }}</strong> transaksi TTK
                        </span>
                        <span class="text-slate-300">|</span>
                        <form method="GET" action="{{ route('finance.index') }}" class="inline-flex items-center gap-1.5">
                            @foreach(request()->except(['per_page', 'ttk_page', 'tab']) as $k => $v)
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endforeach
                            <input type="hidden" name="tab" value="TTK">
                            <span>Baris:</span>
                            <select name="per_page" onchange="this.form.submit()" class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-bold text-slate-800">
                                @foreach([10, 20, 50, 100] as $sz)
                                    <option value="{{ $sz }}" {{ ($perPage ?? 20) == $sz ? 'selected' : '' }}>{{ $sz }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div>
                        {{ $payments->appends(['tab' => 'TTK'])->links() }}
                    </div>
                </div>
                @endif
            </div>

            <!-- INLINE DETAIL TTK DI BAWAH TABEL -->
            <template x-if="selectedPayment">
                <div class="mt-4 bg-white rounded-2xl border border-emerald-500/30 p-5 shadow-sm">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800">DETAIL TTK</span>
                            <h4 class="font-bold text-slate-900 text-xs font-mono" x-text="selectedPayment.doc_number"></h4>
                            <span class="text-xs text-slate-500" x-text="'&bull; Toko: ' + selectedPayment.customer_name"></span>
                        </div>
                        <a :href="'/finance/print-kwitansi/' + selectedPayment.id" target="_blank" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold flex items-center gap-1.5 shadow-xs transition-all">
                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                            <span>Cetak Kwitansi TTK</span>
                        </a>
                    </div>

                    <div class="mb-3">
                        <span class="text-xs font-bold text-slate-700 block mb-2">Rincian Alokasi Faktur AR yang Dilunasi:</span>
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3">No. AR</th>
                                        <th class="py-2 px-3">Ref SO & Channel</th>
                                        <th class="py-2 px-3">Sales Penanggung Jawab</th>
                                        <th class="py-2 px-3 text-right">Saldo Sebelum</th>
                                        <th class="py-2 px-3 text-right">Nominal Bayar</th>
                                        <th class="py-2 px-3 text-right">Sisa Saldo</th>
                                        <th class="py-2 px-3 text-center">Status AR</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="alloc in selectedPayment.allocations" :key="alloc.id">
                                        <tr class="hover:bg-slate-50">
                                            <td class="py-2 px-3 font-mono font-bold text-amber-900" x-text="alloc.ar_number"></td>
                                            <td class="py-2 px-3">
                                                <span class="font-mono text-slate-700" x-text="alloc.so_number || '-'"></span>
                                                <template x-if="alloc.so_channel === 'MOBILE_SALES'">
                                                    <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-900 border border-amber-300">MOBILE</span>
                                                </template>
                                            </td>
                                            <td class="py-2 px-3 font-medium text-slate-800" x-text="alloc.sales_name || '-'"></td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-500" x-text="'Rp ' + Number(alloc.balance_before).toLocaleString('id-ID')"></td>
                                            <td class="py-2 px-3 text-right font-mono font-extrabold text-emerald-700" x-text="'Rp ' + Number(alloc.amount).toLocaleString('id-ID')"></td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-700" x-text="'Rp ' + Number(alloc.balance_after).toLocaleString('id-ID')"></td>
                                            <td class="py-2 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                      :class="alloc.ar_status === 'PAID' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                                      x-text="alloc.ar_status"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- ============================================== -->
        <!-- TAB 3: BUKTI BANK MASUK (BBM - 1 MENU TERPADU) -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'BBM'" x-cloak>
            
            <!-- Banner Kas Tunai Belum Disetor ke Bank -->
            @if(count($pendingCashTtk) > 0)
                <div class="mb-5 p-4 rounded-2xl bg-amber-50/70 border border-amber-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="p-2 bg-amber-100 text-amber-800 rounded-xl">
                            <i data-lucide="banknote" class="w-5 h-5"></i>
                        </span>
                        <div>
                            <h4 class="text-xs font-bold text-slate-900">
                                {{ count($pendingCashTtk) }} TTK Tunai Belum Disetor ke Bank &bull; Total: <span class="font-mono text-emerald-700 font-extrabold">Rp {{ number_format($pendingCashTtk->sum('amount'), 0, ',', '.') }}</span>
                            </h4>
                        </div>
                    </div>

                    <button type="button" 
                            @click="openBbmTunaiModal()"
                            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all shrink-0 cursor-pointer">
                        <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                        <span>Setorkan ke Bank (BBM Tunai)</span>
                    </button>
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-slate-50/50">
                    <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="landmark" class="w-4 h-4 text-indigo-600"></i>
                        <span>Bukti Bank Masuk (BBM)</span>
                    </h3>

                    <div class="flex items-center gap-2.5">
                        <button type="button" 
                                @click="openBbmTunaiModal()"
                                class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i>
                            <span>BBM Tunai</span>
                            @if(count($pendingCashTtk) > 0)
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white text-indigo-800 font-extrabold">{{ count($pendingCashTtk) }}</span>
                            @endif
                        </button>

                        <!-- Filter Toggle BBM Tunai vs Non-Tunai & Search Server-Side -->
                        <form method="GET" action="{{ route('finance.index') }}" class="flex items-center gap-2 flex-wrap">
                            <input type="hidden" name="tab" value="BBM">
                            <input type="hidden" name="per_page" value="{{ $perPage ?? 20 }}">
                            <div class="flex items-center gap-1 bg-slate-200/60 p-1 rounded-xl text-xs font-bold">
                                <button type="submit" name="bbm_filter" value="ALL"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer {{ ($bbmFilter ?? 'ALL') === 'ALL' ? 'bg-white text-indigo-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    Semua ({{ number_format($bankReceipts->total()) }})
                                </button>
                                <button type="submit" name="bbm_filter" value="TUNAI"
                                        class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 cursor-pointer {{ ($bbmFilter ?? 'ALL') === 'TUNAI' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                                    Tunai
                                </button>
                                <button type="submit" name="bbm_filter" value="NON_TUNAI"
                                        class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 cursor-pointer {{ ($bbmFilter ?? 'ALL') === 'NON_TUNAI' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-300"></span>
                                    Non Tunai
                                </button>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <div class="vd-search-wrap relative inline-flex items-center w-56 sm:w-64">
                                    <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                                        <i data-lucide="search" class="w-4 h-4"></i>
                                    </div>
                                    <input type="text" name="bbm_q" value="{{ $bbmSearch ?? '' }}" placeholder="Cari No. BBM, Ref TTK, Customer, Bank..."
                                           class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-3 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none">
                                </div>
                                <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Cari</button>
                                @if(($bbmFilter ?? 'ALL') !== 'ALL' || !empty($bbmSearch))
                                    <a href="{{ route('finance.index', ['tab' => 'BBM', 'per_page' => $perPage ?? 20]) }}" class="px-2.5 py-2 rounded-xl bg-white border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-bold">Reset</a>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-600 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">No. BBM</th>
                                <th class="py-3 px-4 text-center">Tipe</th>
                                <th class="py-3 px-4">Ref TTK</th>
                                <th class="py-3 px-4">Customer</th>
                                <th class="py-3 px-4">Rekening Penerima</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4 text-center">Faktur</th>
                                <th class="py-3 px-4 text-right">Penerimaan</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <template x-for="bbm in filteredBbmList" :key="bbm.id">
                                <tr class="hover:bg-indigo-50/40 transition-colors cursor-pointer"
                                    :class="selectedBbm?.id === bbm.id ? 'bg-indigo-50/70 border-l-4 border-indigo-600' : ''"
                                    @click="selectBbm(bbm)">
                                    <td class="py-3.5 px-4 font-mono font-bold text-indigo-900" x-text="bbm.doc_number"></td>
                                    <td class="py-3.5 px-4 text-center">
                                        <template x-if="bbm.receipt_type === 'TUNAI'">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                BBM TUNAI
                                            </span>
                                        </template>
                                        <template x-if="bbm.receipt_type === 'NON_TUNAI'">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                BBM NON TUNAI
                                            </span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-emerald-700 font-bold">
                                        <span x-text="bbm.ttk_number || '-'" class="block"></span>
                                        <template x-if="bbm.payment_category === 'CAMPURAN'">
                                            <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-sans font-extrabold bg-amber-100 text-amber-800">CAMPURAN</span>
                                        </template>
                                        <template x-if="bbm.payment_category === 'DEPOSIT'">
                                            <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-sans font-extrabold"
                                                  :class="bbm.payment_deposit_type === 'FINPAY' ? 'bg-violet-100 text-violet-800' : (bbm.payment_deposit_type === 'MIXED' ? 'bg-indigo-100 text-indigo-800' : 'bg-sky-100 text-sky-800')"
                                                  x-text="'DEPOSIT ' + (bbm.payment_deposit_type === 'MIXED' ? 'LA+FP' : (bbm.payment_deposit_type || ''))"></span>
                                        </template>
                                        <template x-if="bbm.payment_category !== 'DEPOSIT' && bbm.payment_category !== 'CAMPURAN'">
                                            <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-sans font-bold bg-slate-100 text-slate-600">FISIK</span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        <span x-text="bbm.customer_name || '-'"></span>
                                        <span class="block text-[11px] font-normal text-slate-400" x-text="'Sales: ' + (bbm.sales_summary || '-')"></span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="font-bold text-slate-800 block" x-text="bbm.bank_name"></span>
                                        <span class="font-mono text-slate-500 text-[11px] block" x-text="bbm.account_number || '-'"></span>
                                        <template x-if="bbm.bbm_notes">
                                            <span class="block text-[10.5px] text-slate-500 italic mt-0.5 max-w-[200px] truncate" :title="bbm.bbm_notes" x-text="bbm.bbm_notes"></span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600" x-text="bbm.receipt_date"></td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700" x-text="(bbm.ar_count || 0) + ' Faktur'"></span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono font-extrabold text-indigo-900" x-text="'Rp ' + Number(bbm.amount).toLocaleString('id-ID')"></td>
                                    <td class="py-3.5 px-4 text-center">
                                        <template x-if="bbm.status === 'VOID'">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600 font-mono">
                                                VOID
                                            </span>
                                        </template>
                                        <template x-if="bbm.status !== 'VOID'">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                VERIFIED
                                            </span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4 text-center" @click.stop>
                                        @can('finance.void_payment')
                                        <template x-if="bbm.status !== 'VOID'">
                                            <form method="POST" :action="`{{ url('finance/void-bbm') }}/${bbm.id}`"
                                                  data-confirm="Konfirmasi Void / Pembatalan BBM"
                                                  :data-confirm-text="'Apakah Anda yakin ingin membatalkan (VOID) Bukti Bank Masuk ' + bbm.doc_number + '? Status TTK terkait akan kembali ke belum disetor ke bank.'"
                                                  data-confirm-type="danger"
                                                  data-confirm-btn="Ya, Void BBM"
                                                  data-cancel-btn="Tidak, Kembali"
                                                  data-loading-title="Memproses Void BBM"
                                                  data-loading-sub="Membatalkan Bukti Bank Masuk..."
                                                  data-doctype="VOID"
                                                  class="inline">
                                                @csrf
                                                <button type="submit" 
                                                        title="Batalkan / Void BBM"
                                                        class="px-2 py-1 rounded-lg text-[11px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition-all cursor-pointer flex items-center gap-0.5 mx-auto">
                                                    <i data-lucide="ban" class="w-3 h-3"></i>
                                                    <span>Void</span>
                                                </button>
                                            </form>
                                        </template>
                                        @endcan
                                        <template x-if="bbm.status === 'VOID'">
                                            <span class="text-slate-400 font-mono text-[10px]">-</span>
                                        </template>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="filteredBbmList.length === 0">
                                <tr>
                                    <td colspan="9" class="py-8 text-center text-slate-400">
                                        Tidak ada data Bukti Bank Masuk (BBM) untuk filter ini.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Server-Side Pagination Footer (BBM) -->
                @if($bankReceipts->total() > 0)
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 text-slate-600 font-medium">
                        <span>
                            Menampilkan <strong class="text-slate-900">{{ $bankReceipts->firstItem() }}</strong> -
                            <strong class="text-slate-900">{{ $bankReceipts->lastItem() }}</strong>
                            dari <strong class="text-slate-900">{{ number_format($bankReceipts->total()) }}</strong> dokumen BBM
                        </span>
                        <span class="text-slate-300">|</span>
                        <form method="GET" action="{{ route('finance.index') }}" class="inline-flex items-center gap-1.5">
                            @foreach(request()->except(['per_page', 'bbm_page', 'tab']) as $k => $v)
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endforeach
                            <input type="hidden" name="tab" value="BBM">
                            <span>Baris:</span>
                            <select name="per_page" onchange="this.form.submit()" class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-bold text-slate-800">
                                @foreach([10, 20, 50, 100] as $sz)
                                    <option value="{{ $sz }}" {{ ($perPage ?? 20) == $sz ? 'selected' : '' }}>{{ $sz }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div>
                        {{ $bankReceipts->appends(['tab' => 'BBM'])->links() }}
                    </div>
                </div>
                @endif
            </div>

            <!-- INLINE DETAIL BBM DI BAWAH TABEL -->
            <template x-if="selectedBbm">
                <div class="mt-4 bg-white rounded-2xl border border-indigo-500/30 p-5 shadow-sm">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold"
                                  :class="selectedBbm.receipt_type === 'TUNAI' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800'"
                                  x-text="'DETAIL ' + (selectedBbm.receipt_type === 'TUNAI' ? 'BBM TUNAI' : 'BBM NON TUNAI')"></span>
                            <h4 class="font-bold text-slate-900 text-xs font-mono" x-text="selectedBbm.doc_number"></h4>
                            <span class="text-xs text-slate-500" x-text="'&bull; Toko: ' + (selectedBbm.customer_name || '-')"></span>
                        </div>
                        <span class="text-xs font-mono font-bold text-indigo-700" x-text="'Total: Rp ' + Number(selectedBbm.amount).toLocaleString('id-ID')"></span>
                    </div>

                    <div>
                        <span class="text-xs font-bold text-slate-700 block mb-2">Faktur AR Terkait Penerimaan Ini:</span>
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3">No. AR</th>
                                        <th class="py-2 px-3">Ref SO & Channel</th>
                                        <th class="py-2 px-3">Sales Penanggung Jawab</th>
                                        <th class="py-2 px-3 text-right">Nominal Masuk</th>
                                        <th class="py-2 px-3 text-right">Sisa Piutang Setelah Bayar</th>
                                        <th class="py-2 px-3 text-center">Status AR</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="alloc in selectedBbm.allocations" :key="alloc.id">
                                        <tr class="hover:bg-slate-50">
                                            <td class="py-2 px-3 font-mono font-bold text-amber-900" x-text="alloc.ar_number"></td>
                                            <td class="py-2 px-3">
                                                <span class="font-mono text-slate-700" x-text="alloc.so_number || '-'"></span>
                                                <template x-if="alloc.so_channel === 'MOBILE_SALES'">
                                                    <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-900 border border-amber-300">MOBILE</span>
                                                </template>
                                            </td>
                                            <td class="py-2 px-3 font-medium text-slate-800" x-text="alloc.sales_name || '-'"></td>
                                            <td class="py-2 px-3 text-right font-mono font-extrabold text-indigo-700" x-text="'Rp ' + Number(alloc.amount).toLocaleString('id-ID')"></td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-700" x-text="'Rp ' + Number(alloc.balance_after).toLocaleString('id-ID')"></td>
                                            <td class="py-2 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                      :class="alloc.ar_status === 'PAID' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                                      x-text="alloc.ar_status"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </template>
        </div>

    </div>

    @push('scripts')
    <script>
        function financeApp() {
            return {
                activeTab: '{{ request('tab', 'AR') }}',
                arFilter: 'ALL',
                ttkListFilter: 'ALL',
                bbmFilter: 'ALL',
                createTtkOpen: false,
                createBbmTunaiOpen: false,
                ttkCategory: 'FISIK',
                ttkDepositType: '',

                // Selection Objects for inline detail view
                selectedAr: null,
                selectedPayment: null,
                selectedBbm: null,
                searchAr: '',
                searchTtk: '',
                searchBbm: '',
                matchFinSearch(q, hay) {
                    const needle = String(q || '').trim().toLowerCase();
                    if (!needle) return true;
                    return String(hay || '').toLowerCase().includes(needle);
                },

                // TTK Multi-AR Form State (Berdasarkan TAP & Sales)
                ttkPaymentDate: '{{ old('payment_date', date('Y-m-d')) }}',
                ttkArDateOpen: false,
                ttkArDatePreset: 'ALL',
                ttkArDateFrom: '',
                ttkArDateTo: '',
                ttkArCategoryFilter: 'ALL',
                selectedTapId: '',
                selectedSalesId: '',
                tapSearchText: '',
                tapDropdownOpen: false,
                salesSearchText: '',
                salesDropdownOpen: false,
                paymentMethod: 'CASH',
                accessibleTaps: @json($accessibleTaps ?? []),
                accessibleSales: @json($accessibleSales ?? []),
                unpaidReceivables: @json($unpaidReceivables),
                bankReceiptsList: @json($bankReceipts->items()),
                paymentsList: @json($payments->items()),
                pendingCashTtkList: @json($pendingCashTtk),
                companyBanks: @json($companyBanks),

                salesArList: [],
                selectedAllocations: {}, // format: { arId: { selected: true/false, amount: 100000 } }

                // Bank Selection State
                selectedBankId: '',
                bbmBankName: '',
                bbmAccountNumber: '',

                selectedTtkBankId: '',
                ttkBankName: '',
                ttkAccountNumber: '',

                // BBM Tunai State
                selectedCashTtkIds: [],

                initData() {
                    // Inisialisasi default bank dari master company_banks
                    if (this.companyBanks && this.companyBanks.length > 0) {
                        const defaultBank = this.companyBanks[0];
                        this.selectedBankId = defaultBank.id;
                        this.bbmBankName = defaultBank.bank_name;
                        this.bbmAccountNumber = defaultBank.account_number;

                        this.selectedTtkBankId = defaultBank.id;
                        this.ttkBankName = defaultBank.bank_name;
                        this.ttkAccountNumber = defaultBank.account_number;
                    }

                    const firstAr = @json($receivables->first());
                    if (firstAr) this.selectedAr = firstAr;

                    const firstPayment = @json($payments->first());
                    if (firstPayment) this.selectedPayment = firstPayment;

                    const firstBbm = @json($bankReceipts->first());
                    if (firstBbm) this.selectedBbm = firstBbm;

                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                get filteredBbmList() {
                    const base = this.bbmFilter === 'ALL'
                        ? this.bankReceiptsList
                        : this.bankReceiptsList.filter(b => b.receipt_type === this.bbmFilter);
                    const q = String(this.searchBbm || '').trim().toLowerCase();
                    if (!q) return base;
                    return base.filter(b =>
                        String(b.doc_number || '').toLowerCase().includes(q) ||
                        String(b.ttk_number || '').toLowerCase().includes(q) ||
                        String(b.customer_name || '').toLowerCase().includes(q) ||
                        String(b.bank_name || '').toLowerCase().includes(q) ||
                        String(b.account_number || '').toLowerCase().includes(q)
                    );
                },

                get selectedCount() {
                    return Object.values(this.selectedAllocations).filter(a => a.selected && a.amount > 0).length;
                },

                get calculatedTotalPay() {
                    return Object.values(this.selectedAllocations)
                        .filter(a => a.selected)
                        .reduce((sum, a) => sum + (parseFloat(a.amount) || 0), 0);
                },

                get calculatedSelectedTotalAr() {
                    return this.salesArList
                        .filter(ar => this.selectedAllocations[ar.id]?.selected)
                        .reduce((sum, ar) => sum + (parseFloat(ar.balance_amount) || 0), 0);
                },

                get calculatedTotalRemainingBalance() {
                    return Math.max(0, this.calculatedSelectedTotalAr - this.calculatedTotalPay);
                },

                get paidCount() {
                    return this.salesArList.filter(ar => {
                        const alloc = this.selectedAllocations[ar.id];
                        return alloc && alloc.selected && parseFloat(alloc.amount) >= parseFloat(ar.balance_amount);
                    }).length;
                },

                get partialCount() {
                    return this.salesArList.filter(ar => {
                        const alloc = this.selectedAllocations[ar.id];
                        return alloc && alloc.selected && parseFloat(alloc.amount) > 0 && parseFloat(alloc.amount) < parseFloat(ar.balance_amount);
                    }).length;
                },

                getArRemaining(ar) {
                    const alloc = this.selectedAllocations[ar.id];
                    if (!alloc || !alloc.selected) return parseFloat(ar.balance_amount) || 0;
                    const payAmt = parseFloat(alloc.amount) || 0;
                    return Math.max(0, (parseFloat(ar.balance_amount) || 0) - payAmt);
                },

                get calculatedTotalCashDeposit() {
                    return this.pendingCashTtkList
                        .filter(p => this.selectedCashTtkIds.includes(p.id))
                        .reduce((sum, p) => sum + (parseFloat(p.amount) || 0), 0);
                },

                onBankSelectionChange(target) {
                    if (target === 'BBM') {
                        const bank = this.companyBanks.find(b => b.id == this.selectedBankId);
                        if (bank) {
                            this.bbmBankName = bank.bank_name;
                            this.bbmAccountNumber = bank.account_number;
                        }
                    } else if (target === 'TTK') {
                        const bank = this.companyBanks.find(b => b.id == this.selectedTtkBankId);
                        if (bank) {
                            this.ttkBankName = bank.bank_name;
                            this.ttkAccountNumber = bank.account_number;
                        }
                    }
                },

                openBbmTunaiModal(paymentId = null) {
                    this.createBbmTunaiOpen = true;
                    this.createTtkOpen = false;

                    if (paymentId) {
                        this.selectedCashTtkIds = [paymentId];
                    } else if (this.selectedCashTtkIds.length === 0) {
                        // Default pilih semua pending TTK Tunai
                        this.selectedCashTtkIds = this.pendingCashTtkList.map(p => p.id);
                    }

                    this.$nextTick(() => {
                        lucide.createIcons();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                },

                toggleCashTtkId(id) {
                    const idx = this.selectedCashTtkIds.indexOf(id);
                    if (idx > -1) {
                        this.selectedCashTtkIds.splice(idx, 1);
                    } else {
                        this.selectedCashTtkIds.push(id);
                    }
                },

                selectAllPendingCashTtk() {
                    this.selectedCashTtkIds = this.pendingCashTtkList.map(p => p.id);
                },

                deselectAllPendingCashTtk() {
                    this.selectedCashTtkIds = [];
                },

                selectAr(ar) {
                    this.selectedAr = ar;
                    this.$nextTick(() => {
                        lucide.createIcons();
                        const el = document.getElementById('arDetailSection');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                },

                selectPayment(payment) {
                    this.selectedPayment = payment;
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                selectBbm(bbm) {
                    this.selectedBbm = bbm;
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                matchesCategoryFilter(filterVal, category, depType) {
                    const cat = (category || 'FISIK').toUpperCase();
                    const dt = (depType || '').toUpperCase();
                    if (filterVal === 'ALL') return true;
                    if (filterVal === 'FISIK') return cat === 'FISIK';
                    if (filterVal === 'DEPOSIT_LA') return cat === 'DEPOSIT' && dt === 'LA';
                    if (filterVal === 'DEPOSIT_FINPAY') return cat === 'DEPOSIT' && dt === 'FINPAY';
                    return true;
                },

                openTtkModal() {
                    this.createTtkOpen = true;
                    this.createBbmTunaiOpen = false;
                    this.onSalesChange();
                    this.$nextTick(() => {
                        lucide.createIcons();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                },

                setTtkArDatePreset(preset) {
                    this.ttkArDatePreset = preset;
                    const now = new Date();
                    const pad = n => String(n).padStart(2, '0');
                    const fmt = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

                    if (preset === 'ALL') {
                        this.ttkArDateFrom = '';
                        this.ttkArDateTo = '';
                    } else if (preset === 'today') {
                        const s = fmt(now);
                        this.ttkArDateFrom = s;
                        this.ttkArDateTo = s;
                    } else if (preset === 'this_week') {
                        // Senin s/d Minggu pekan berjalan
                        const day = now.getDay(); // 0=Min, 1=Sen, ...
                        const diffToMon = day === 0 ? -6 : 1 - day;
                        const mon = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMon);
                        const sun = new Date(mon.getFullYear(), mon.getMonth(), mon.getDate() + 6);
                        this.ttkArDateFrom = fmt(mon);
                        this.ttkArDateTo = fmt(sun);
                    } else if (preset === 'this_month') {
                        const first = new Date(now.getFullYear(), now.getMonth(), 1);
                        const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                        this.ttkArDateFrom = fmt(first);
                        this.ttkArDateTo = fmt(last);
                    } else if (preset === 'last_month') {
                        const first = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                        const last = new Date(now.getFullYear(), now.getMonth(), 0);
                        this.ttkArDateFrom = fmt(first);
                        this.ttkArDateTo = fmt(last);
                    }
                    this.ttkArDateOpen = false;
                },

                get ttkArDateLabel() {
                    if (this.ttkArDatePreset === 'today') return 'Hari Ini';
                    if (this.ttkArDatePreset === 'this_week') return 'Minggu Ini';
                    if (this.ttkArDatePreset === 'this_month') return 'Bulan Ini';
                    if (this.ttkArDatePreset === 'last_month') return 'Bulan Kemarin';
                    if (this.ttkArDatePreset === 'custom') {
                        const f = this.ttkArDateFrom || '...';
                        const t = this.ttkArDateTo || '...';
                        return `${f} s/d ${t}`;
                    }
                    return 'Semua';
                },

                isArMatchingFilters(ar) {
                    // Filter kategori opsional di tabel AR TTK
                    if (!this.matchesCategoryFilter(this.ttkArCategoryFilter, ar.ar_category, ar.deposit_type)) {
                        return false;
                    }
                    // Filter tanggal AR (invoice_date)
                    const invDate = String(ar.invoice_date || '').slice(0, 10);
                    if (this.ttkArDateFrom && (!invDate || invDate < this.ttkArDateFrom)) {
                        return false;
                    }
                    if (this.ttkArDateTo && (!invDate || invDate > this.ttkArDateTo)) {
                        return false;
                    }
                    return true;
                },

                get filteredSalesArList() {
                    return (this.salesArList || []).filter(ar => this.isArMatchingFilters(ar));
                },

                get hiddenSelectedSalesArList() {
                    const visibleIds = new Set(this.filteredSalesArList.map(ar => ar.id));
                    return (this.salesArList || []).filter(ar =>
                        !visibleIds.has(ar.id) &&
                        this.selectedAllocations[ar.id]?.selected &&
                        (parseFloat(this.selectedAllocations[ar.id]?.amount) || 0) > 0
                    );
                },

                get filteredTapOptions() {
                    const list = Array.isArray(this.accessibleTaps) ? this.accessibleTaps : Object.values(this.accessibleTaps || {});
                    const q = String(this.tapSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(t =>
                        String(t.name || '').toLowerCase().includes(q) ||
                        String(t.code || '').toLowerCase().includes(q) ||
                        String(t.cluster_name || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectTtkTap(t) {
                    this.selectedTapId = t.id;
                    this.tapSearchText = `[${t.code || '-'}] ${t.name}`;
                    this.tapDropdownOpen = false;
                    this.onTapChange();
                },

                clearTtkTap() {
                    this.selectedTapId = '';
                    this.tapSearchText = '';
                    this.tapDropdownOpen = true;
                    this.onTapChange();
                },

                get filteredSalesList() {
                    if (!this.selectedTapId) return [];
                    const raw = Array.isArray(this.accessibleSales) ? this.accessibleSales : Object.values(this.accessibleSales || {});
                    const seen = new Set();
                    return raw.filter(s => {
                        if (!s || s.tap_id != this.selectedTapId || seen.has(s.id)) return false;
                        seen.add(s.id);
                        return true;
                    });
                },

                get filteredSalesSearchOptions() {
                    const list = this.filteredSalesList;
                    const q = String(this.salesSearchText || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 80);
                    return list.filter(s =>
                        String(s.name || '').toLowerCase().includes(q) ||
                        String(s.code || '').toLowerCase().includes(q)
                    ).slice(0, 80);
                },

                selectTtkSales(s) {
                    this.selectedSalesId = s.id;
                    this.salesSearchText = `[${s.code || '-'}] ${s.name}`;
                    this.salesDropdownOpen = false;
                    this.onSalesChange();
                },

                clearTtkSales() {
                    this.selectedSalesId = '';
                    this.salesSearchText = '';
                    this.salesDropdownOpen = true;
                    this.onSalesChange();
                },

                getSalesUnpaidCount(salesId) {
                    return this.unpaidReceivables.filter(
                        ar => ar.sales_id == salesId
                    ).length;
                },

                onTapChange() {
                    this.selectedSalesId = '';
                    this.salesSearchText = '';
                    this.salesDropdownOpen = false;
                    this.salesArList = [];
                    this.selectedAllocations = {};
                },

                onSalesChange() {
                    if (!this.selectedSalesId) {
                        this.salesArList = [];
                        this.selectedAllocations = {};
                        return;
                    }

                    // Gabungkan seluruh AR outstanding (Fisik + Deposit LA + Deposit Finpay) milik sales terpilih
                    this.salesArList = this.unpaidReceivables.filter(
                        ar => ar.sales_id == this.selectedSalesId
                    );

                    // Inisialisasi map alokasi
                    this.selectedAllocations = {};
                    this.salesArList.forEach(ar => {
                        this.selectedAllocations[ar.id] = {
                            selected: false,
                            amount: 0
                        };
                    });
                },

                toggleArSelection(ar) {
                    const item = this.selectedAllocations[ar.id];
                    item.selected = !item.selected;
                    if (item.selected) {
                        item.amount = parseFloat(ar.balance_amount) || 0;
                    } else {
                        item.amount = 0;
                    }
                },

                payFullAr(ar) {
                    const item = this.selectedAllocations[ar.id];
                    item.selected = true;
                    item.amount = parseFloat(ar.balance_amount) || 0;
                },

                onAmountInput(ar) {
                    const item = this.selectedAllocations[ar.id];
                    if (item.amount > parseFloat(ar.balance_amount)) {
                        item.amount = parseFloat(ar.balance_amount);
                    }
                    if (item.amount > 0) {
                        item.selected = true;
                    }
                },

                get isAllArSelected() {
                    const visible = this.filteredSalesArList;
                    if (!visible || visible.length === 0) return false;
                    return visible.every(ar => Boolean(this.selectedAllocations[ar.id]?.selected));
                },

                toggleAllAr(checked) {
                    if (checked) {
                        this.selectAllAr();
                    } else {
                        this.deselectAllAr();
                    }
                },

                selectAllAr() {
                    const updated = { ...this.selectedAllocations };
                    this.filteredSalesArList.forEach(ar => {
                        updated[ar.id] = {
                            selected: true,
                            amount: parseFloat(ar.balance_amount) || 0
                        };
                    });
                    this.selectedAllocations = updated;
                },

                deselectAllAr() {
                    const updated = { ...this.selectedAllocations };
                    this.filteredSalesArList.forEach(ar => {
                        updated[ar.id] = {
                            selected: false,
                            amount: 0
                        };
                    });
                    this.selectedAllocations = updated;
                },

                quickPaySingleAr(ar) {
                    this.createTtkOpen = true;
                    this.createBbmTunaiOpen = false;
                    this.ttkArDatePreset = 'ALL';
                    this.ttkArDateFrom = '';
                    this.ttkArDateTo = '';
                    this.ttkArCategoryFilter = 'ALL';
                    
                    // Set TAP & Sales sesuai data AR (sinkron dengan combobox search)
                    if (ar.sales_tap_id) {
                        this.selectedTapId = ar.sales_tap_id;
                    } else {
                        const foundSales = this.accessibleSales.find(s => s.id == ar.sales_id);
                        if (foundSales) {
                            this.selectedTapId = foundSales.tap_id;
                        }
                    }

                    const foundTap = this.accessibleTaps.find(t => t.id == this.selectedTapId);
                    this.tapSearchText = foundTap ? `[${foundTap.code || '-'}] ${foundTap.name}` : '';
                    this.tapDropdownOpen = false;

                    this.$nextTick(() => {
                        this.selectedSalesId = ar.sales_id;
                        const foundSalesObj = this.accessibleSales.find(s => s.id == ar.sales_id);
                        this.salesSearchText = foundSalesObj ? `[${foundSalesObj.code || '-'}] ${foundSalesObj.name}` : '';
                        this.salesDropdownOpen = false;
                        this.onSalesChange();

                        this.$nextTick(() => {
                            if (this.selectedAllocations[ar.id]) {
                                this.payFullAr(ar);
                            }
                            lucide.createIcons();
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        });
                    });
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
