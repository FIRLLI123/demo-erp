<x-app-layout>
    <x-slot name="title">Master Rencana Kunjungan (PJP)</x-slot>
    <x-slot name="headerTitle">Rencana Kunjungan Sales (PJP)</x-slot>
    <x-slot name="badge">Master Data</x-slot>

    <div x-data="pjpMasterApp()">

        <!-- Header Actions & Summary -->
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="px-3 py-1.5 rounded-xl bg-slate-900 text-white flex items-center gap-2 text-xs font-bold shadow-xs">
                    <i data-lucide="calendar" class="w-4 h-4 text-amber-400"></i>
                    <span>{{ number_format($totalSchedules) }} Jadwal</span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 flex items-center gap-2 text-xs font-bold shadow-xs">
                    <i data-lucide="store" class="w-4 h-4 text-rose-500"></i>
                    <span>{{ number_format($totalCoveredOutlets) }} Outlet</span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 flex items-center gap-2 text-xs font-bold shadow-xs">
                    <i data-lucide="users" class="w-4 h-4 text-emerald-600"></i>
                    <span>{{ number_format($totalActiveSales) }} Sales</span>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('master.export', ['entity' => 'pjp', 'sales_id' => request('sales_id', 'ALL'), 'day' => request('day', 'ALL'), 'tap_id' => request('tap_id', 'ALL'), 'search' => request('search', '')]) }}"
                   class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition cursor-pointer">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('master.pjp.template') }}" class="px-3 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition">
                    <i data-lucide="download" class="w-4 h-4 text-slate-500"></i>
                    <span>Unduh Template</span>
                </a>

                @can('master.create')
                <button type="button" @click="openUploadModal = true; resetUploadState()" class="px-3.5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition">
                    <i data-lucide="file-up" class="w-4 h-4 text-emerald-200"></i>
                    <span>Upload Excel</span>
                </button>

                <button type="button" @click="createOpen = !createOpen" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition">
                    <i data-lucide="plus" class="w-4 h-4 text-amber-400"></i>
                    <span x-text="createOpen ? 'Tutup Form' : 'Tambah Manual'"></span>
                </button>
                @endcan
            </div>
        </div>

        @if(session('success'))
            <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                    {{ session('success') }}
                </span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 font-bold">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                    {{ session('error') }}
                </span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 font-bold">&times;</button>
            </div>
        @endif

        <!-- Form Tambah Manual Inline -->
        <div x-show="createOpen" x-cloak x-transition class="mb-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <span class="font-extrabold text-slate-800 text-xs uppercase tracking-wider">Tambah Jadwal Kunjungan</span>
                <button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('master.pjp.store') }}" @submit="validateCreateSubmit($event)">
                @csrf
                <input type="hidden" name="sales_id" :value="createSalesId">
                <input type="hidden" name="customer_id" :value="createCustomerId">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4">
                    <!-- Searchable Sales -->
                    <div class="relative" @click.away="createSalesOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Sales <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="text"
                                   x-model="createSalesSearch"
                                   @focus="createSalesOpen = true"
                                   @input="createSalesId = ''; createSalesOpen = true; createError = ''"
                                   @keydown.escape="createSalesOpen = false"
                                   placeholder="Ketik kode / nama sales..."
                                   autocomplete="off"
                                   class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-14 py-2.5 focus:outline-none focus:border-slate-400">
                            <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                                <button type="button" x-show="createSalesSearch" @click.stop="clearCreateSales()" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                                <button type="button" @click.stop="createSalesOpen = !createSalesOpen" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                                    <svg class="w-3.5 h-3.5 transition-transform" :class="createSalesOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                            </div>
                        </div>
                        <div x-show="createSalesOpen" x-transition class="absolute z-50 mt-1 w-full bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto divide-y divide-slate-100">
                            <template x-if="filteredCreateSales.length === 0">
                                <div class="px-3 py-2.5 text-xs text-slate-400 text-center">Sales tidak ditemukan.</div>
                            </template>
                            <template x-for="s in filteredCreateSales" :key="'csales-' + s.id">
                                <button type="button" @click="selectCreateSales(s)"
                                        class="w-full text-left px-3 py-2 hover:bg-slate-50 transition cursor-pointer"
                                        :class="String(createSalesId) === String(s.id) ? 'bg-emerald-50/70' : ''">
                                    <span class="font-mono text-[10px] font-bold text-slate-500 block" x-text="s.code"></span>
                                    <span class="text-xs font-bold text-slate-800 block truncate" x-text="s.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Searchable Outlet -->
                    <div class="md:col-span-2 relative" @click.away="createCustomerOpen = false">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Outlet <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="text"
                                   x-model="createCustomerSearch"
                                   @focus="createCustomerOpen = true"
                                   @input="createCustomerId = ''; createCustomerOpen = true; createError = ''"
                                   @keydown.escape="createCustomerOpen = false"
                                   placeholder="Ketik kode / nama outlet..."
                                   autocomplete="off"
                                   class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-14 py-2.5 focus:outline-none focus:border-slate-400">
                            <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                                <button type="button" x-show="createCustomerSearch" @click.stop="clearCreateCustomer()" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                                <button type="button" @click.stop="createCustomerOpen = !createCustomerOpen" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                                    <svg class="w-3.5 h-3.5 transition-transform" :class="createCustomerOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                            </div>
                        </div>
                        <div x-show="createCustomerOpen" x-transition class="absolute z-50 mt-1 w-full bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto divide-y divide-slate-100">
                            <template x-if="filteredCreateCustomers.length === 0">
                                <div class="px-3 py-2.5 text-xs text-slate-400 text-center">Outlet tidak ditemukan.</div>
                            </template>
                            <template x-for="c in filteredCreateCustomers" :key="'ccust-' + c.id">
                                <button type="button" @click="selectCreateCustomer(c)"
                                        class="w-full text-left px-3 py-2 hover:bg-slate-50 transition cursor-pointer"
                                        :class="String(createCustomerId) === String(c.id) ? 'bg-emerald-50/70' : ''">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200" x-text="c.code"></span>
                                        <span class="text-xs font-bold text-slate-800 truncate" x-text="c.name"></span>
                                    </div>
                                </button>
                            </template>
                            <template x-if="filteredCreateCustomersCount > 80">
                                <div class="px-3 py-1.5 text-[10px] text-slate-400 text-center bg-slate-50">
                                    Menampilkan 80 dari <span x-text="filteredCreateCustomersCount"></span> outlet — ketik lebih spesifik untuk mempersempit.
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hari Kunjungan</label>
                        <select name="day" required class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                            @foreach($days as $day)
                                <option value="{{ $day }}">{{ $day }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <p x-show="createError" x-text="createError" class="mb-3 text-xs font-bold text-rose-600"></p>

                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                    <input type="text" name="notes" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="createOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs">
                        Simpan
                    </button>
                </div>
            </form>
        </div>

        <!-- Filter Bar -->
        <div class="mb-4 bg-slate-200/75 rounded-2xl border border-slate-300 p-3.5 shadow-xs">
            <form x-ref="pjpFilterForm" method="GET" action="{{ route('master.pjp') }}" class="flex flex-wrap items-end gap-3">
                @if(request()->filled('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                <input type="hidden" name="sales_id" :value="filterSalesId">

                <div class="min-w-[230px] flex-1 sm:flex-initial relative" @click.away="filterSalesOpen = false">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Filter Sales</label>
                    <div class="relative flex items-center">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                        <input type="text"
                               x-model="filterSalesSearch"
                               @focus="filterSalesOpen = true"
                               @click="filterSalesOpen = true"
                               @input="filterSalesOpen = true"
                               @keydown.escape="filterSalesOpen = false"
                               placeholder="-- Semua Sales --"
                               autocomplete="off"
                               class="w-full text-xs font-bold bg-white border border-slate-400 rounded-xl pl-8 pr-8 py-2 text-slate-800 focus:outline-none focus:border-slate-900">
                        <button type="button"
                                x-show="filterSalesId !== 'ALL' || filterSalesSearch"
                                x-cloak
                                @click.stop="clearFilterSales()"
                                class="absolute right-2.5 text-slate-400 hover:text-rose-600 cursor-pointer"
                                title="Reset filter sales">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                        <button type="button"
                                x-show="filterSalesId === 'ALL' && !filterSalesSearch"
                                @click.stop="filterSalesOpen = !filterSalesOpen"
                                class="absolute right-2.5 text-slate-400 hover:text-slate-700 cursor-pointer">
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                    <div x-show="filterSalesOpen"
                         x-cloak
                         class="absolute left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 divide-y divide-slate-100">
                        <button type="button"
                                @click="selectFilterSales(null)"
                                :class="filterSalesId === 'ALL' ? 'bg-emerald-50 text-emerald-700' : 'hover:bg-slate-50 text-slate-700'"
                                class="w-full text-left px-3 py-2 text-xs font-bold transition cursor-pointer">
                            -- Semua Sales --
                        </button>
                        <template x-for="s in filteredFilterSales" :key="'fsales-' + s.id">
                            <button type="button"
                                    @click="selectFilterSales(s)"
                                    :class="String(filterSalesId) === String(s.id) ? 'bg-emerald-50' : 'hover:bg-slate-50'"
                                    class="w-full text-left px-3 py-2 transition cursor-pointer">
                                <span class="font-mono text-[10px] font-bold text-slate-500 block" x-text="s.code"></span>
                                <span class="text-xs font-bold text-slate-800 block truncate" x-text="s.name"></span>
                            </button>
                        </template>
                        <template x-if="filteredFilterSales.length === 0">
                            <div class="px-3 py-3 text-center text-xs text-slate-400 italic">Sales tidak ditemukan.</div>
                        </template>
                    </div>
                </div>

                <div class="min-w-[150px] flex-1 sm:flex-initial">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Filter Hari</label>
                    <select name="day" onchange="this.form.submit()" class="w-full text-xs font-bold bg-white border border-slate-300 rounded-xl px-3 py-2 focus:outline-none">
                        <option value="ALL">Semua Hari</option>
                        @foreach($days as $day)
                            <option value="{{ $day }}" {{ request('day') == $day ? 'selected' : '' }}>{{ $day }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[170px] flex-1 sm:flex-initial">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Filter Wilayah TAP</label>
                    <select name="tap_id" onchange="this.form.submit()" class="w-full text-xs font-bold bg-white border border-slate-300 rounded-xl px-3 py-2 focus:outline-none">
                        <option value="ALL">Semua TAP</option>
                        @foreach($taps as $tap)
                            <option value="{{ $tap->id }}" {{ request('tap_id') == $tap->id ? 'selected' : '' }}>{{ $tap->name }}</option>
                        @endforeach
                    </select>
                </div>

                @if(request()->hasAny(['sales_id', 'day', 'tap_id', 'search']))
                    <a href="{{ route('master.pjp') }}" class="px-3.5 py-2 bg-slate-300/80 hover:bg-rose-100 hover:text-rose-700 text-slate-700 font-bold rounded-xl text-xs shrink-0 transition">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Tabel Daftar PJP -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold text-slate-800">Daftar Jadwal Kunjungan Sales</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] bg-slate-200 text-slate-700 font-mono font-bold">{{ number_format($pjps->total()) }} Baris</span>
                </div>
                <form method="GET" action="{{ route('master.pjp') }}" class="flex items-center gap-1.5 w-full sm:w-auto">
                    @foreach(['sales_id', 'day', 'tap_id'] as $keepKey)
                        @if(request()->filled($keepKey))
                            <input type="hidden" name="{{ $keepKey }}" value="{{ request($keepKey) }}">
                        @endif
                    @endforeach
                    <div class="vd-search-wrap relative inline-flex items-center flex-1 sm:w-72">
                        <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600 transition-colors">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Cari outlet, sales, catatan PJP..."
                               class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-3 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none transition-all">
                    </div>
                    <button type="submit" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-emerald-400"></i>
                        <span>Cari</span>
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Sales Pembina</th>
                            <th class="py-3 px-4">Hari Kunjungan</th>
                            <th class="py-3 px-4">Outlet / Toko</th>
                            <th class="py-3 px-4">Wilayah TAP</th>
                            <th class="py-3 px-4">Catatan</th>
                            <th class="py-3 px-4 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($pjps as $pjp)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3 px-4">
                                    <span class="font-extrabold text-slate-900 block text-xs">{{ $pjp->sales_name }}</span>
                                    <span class="text-[10px] font-mono text-slate-500 block">{{ $pjp->sales_code }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    @php
                                        $badgeColor = match($pjp->day) {
                                            'SENIN' => 'bg-blue-100 text-blue-800 border-blue-200',
                                            'SELASA' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'RABU' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            'KAMIS' => 'bg-purple-100 text-purple-800 border-purple-200',
                                            'JUMAT' => 'bg-rose-100 text-rose-800 border-rose-200',
                                            'SABTU' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                            default => 'bg-slate-100 text-slate-800 border-slate-200'
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-md text-[11px] font-extrabold border {{ $badgeColor }}">
                                        {{ $pjp->day }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-extrabold text-slate-900 text-xs">{{ $pjp->customer_name }}</span>
                                        <span class="text-[10px] font-mono text-amber-800 bg-amber-50 px-1.5 py-0.2 rounded border border-amber-200">{{ $pjp->customer_code }}</span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 block truncate max-w-sm">{{ $pjp->customer_address }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-700">
                                    {{ $pjp->tap_name ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-500 text-[11px]">
                                    {{ $pjp->notes ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @can('master.edit')
                                    <div class="flex items-center justify-center gap-1">
                                        <button type="button" @click.stop="openEditModalById({{ $pjp->id }})" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('master.pjp.delete', $pjp->id) }}" onsubmit="return confirm('Hapus jadwal ini?');" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-bold">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                    @else
                                    <span class="text-[10px] text-slate-400">-</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-400">
                                    <span>Tidak ada jadwal kunjungan yang sesuai dengan filter.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <div>
                    Menampilkan <strong class="text-slate-800">{{ number_format($pjps->firstItem() ?? 0) }}</strong> - <strong class="text-slate-800">{{ number_format($pjps->lastItem() ?? 0) }}</strong> dari <strong class="text-slate-800">{{ number_format($pjps->total()) }}</strong> jadwal
                </div>
                <div>
                    {{ $pjps->links() }}
                </div>
            </div>
        </div>

        <!-- Modal Edit Jadwal -->
        <template x-if="editModalOpen && editData">
            <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="editModalOpen = false">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl" @click.stop>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <i data-lucide="edit-3" class="w-4 h-4 text-amber-500"></i>
                            <span class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">Edit Manual Jadwal PJP</span>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                    </div>

                    <form :action="'{{ url('/master/pjp/update') }}/' + editData.id" method="POST" @submit="validateEditSubmit($event)">
                        @csrf
                        <input type="hidden" name="sales_id" :value="editData.sales_id">
                        <input type="hidden" name="customer_id" :value="editData.customer_id">
                        <div class="space-y-3.5 mb-5">
                            <!-- Searchable Sales Pembina -->
                            <div class="relative" @click.away="editSalesOpen = false">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Sales Pembina <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="text"
                                           x-model="editSalesSearch"
                                           @focus="editSalesOpen = true"
                                           @input="editData.sales_id = ''; editSalesOpen = true; editError = ''"
                                           @keydown.escape="editSalesOpen = false"
                                           placeholder="Ketik kode / nama sales..."
                                           autocomplete="off"
                                           class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-14 py-2.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                    <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                                        <button type="button" x-show="editSalesSearch" @click.stop="clearEditSales()" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                                        <button type="button" @click.stop="editSalesOpen = !editSalesOpen" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                                            <svg class="w-3.5 h-3.5 transition-transform" :class="editSalesOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                        </button>
                                    </div>
                                </div>
                                <div x-show="editSalesOpen" x-transition class="absolute z-50 mt-1 w-full bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100">
                                    <template x-if="filteredEditSales.length === 0">
                                        <div class="px-3 py-2.5 text-xs text-slate-400 text-center">Sales tidak ditemukan.</div>
                                    </template>
                                    <template x-for="s in filteredEditSales" :key="'esales-' + s.id">
                                        <button type="button" @click="selectEditSales(s)"
                                                class="w-full text-left px-3 py-2 hover:bg-slate-50 transition cursor-pointer"
                                                :class="String(editData.sales_id) === String(s.id) ? 'bg-amber-50/80' : ''">
                                            <span class="font-mono text-[10px] font-bold text-slate-500 block" x-text="s.code"></span>
                                            <span class="text-xs font-bold text-slate-800 block truncate" x-text="s.name"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Searchable Outlet / Toko -->
                            <div class="relative" @click.away="editCustomerOpen = false">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Outlet / Toko <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="text"
                                           x-model="editCustomerSearch"
                                           @focus="editCustomerOpen = true"
                                           @input="editData.customer_id = ''; editCustomerOpen = true; editError = ''"
                                           @keydown.escape="editCustomerOpen = false"
                                           placeholder="Ketik kode / nama outlet..."
                                           autocomplete="off"
                                           class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-14 py-2.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                    <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                                        <button type="button" x-show="editCustomerSearch" @click.stop="clearEditCustomer()" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                                        <button type="button" @click.stop="editCustomerOpen = !editCustomerOpen" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                                            <svg class="w-3.5 h-3.5 transition-transform" :class="editCustomerOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                        </button>
                                    </div>
                                </div>
                                <div x-show="editCustomerOpen" x-transition class="absolute z-50 mt-1 w-full bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100">
                                    <template x-if="filteredEditCustomers.length === 0">
                                        <div class="px-3 py-2.5 text-xs text-slate-400 text-center">Outlet tidak ditemukan.</div>
                                    </template>
                                    <template x-for="c in filteredEditCustomers" :key="'ecust-' + c.id">
                                        <button type="button" @click="selectEditCustomer(c)"
                                                class="w-full text-left px-3 py-2 hover:bg-slate-50 transition cursor-pointer"
                                                :class="String(editData.customer_id) === String(c.id) ? 'bg-amber-50/80' : ''">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200" x-text="c.code"></span>
                                                <span class="text-xs font-bold text-slate-800 truncate" x-text="c.name"></span>
                                            </div>
                                        </button>
                                    </template>
                                    <template x-if="filteredEditCustomersCount > 80">
                                        <div class="px-3 py-1.5 text-[10px] text-slate-400 text-center bg-slate-50">
                                            Menampilkan 80 dari <span x-text="filteredEditCustomersCount"></span> outlet — ketik lebih spesifik.
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <p x-show="editError" x-text="editError" class="text-xs font-bold text-rose-600"></p>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Hari Kunjungan <span class="text-rose-500">*</span></label>
                                <select name="day" x-model="editData.day" required class="w-full text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                    @foreach($days as $day)
                                        <option value="{{ $day }}">{{ $day }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                                <input type="text" name="notes" x-model="editData.notes" placeholder="Contoh: Rute reguler pagi" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition shadow-sm">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- Modal Upload Excel dengan Preview 2-Stage -->
        <template x-if="openUploadModal">
            <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="openUploadModal = false">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-4xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto" @click.stop>
                    
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <div>
                            <span class="font-extrabold text-slate-900 text-sm">Upload & Pratinjau Mapping PJP</span>
                            <span x-show="uploadStage === 'preview'" class="ml-2 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                Mode Pratinjau
                            </span>
                        </div>
                        <button type="button" @click="openUploadModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                    </div>

                    <!-- STAGE 1: Pilih File -->
                    <div x-show="uploadStage === 'select'">
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Pilih File Excel (.xlsx) atau CSV (.csv)</label>
                            <input type="file" x-ref="fileInput" @change="onFileSelected($event)" accept=".xlsx,.csv,.txt" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 border border-slate-200 rounded-xl p-2 bg-slate-50">
                        </div>

                        <div x-show="errorMessage" class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                            <span x-text="errorMessage"></span>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="openUploadModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs">
                                Batal
                            </button>
                            <button type="button" @click="submitPreview()" :disabled="!selectedFile || isProcessing" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white font-bold rounded-xl text-xs flex items-center gap-1.5">
                                <span x-show="!isProcessing">Pratinjau Data</span>
                                <span x-show="isProcessing">Membaca File...</span>
                            </button>
                        </div>
                    </div>

                    <!-- STAGE 2: Pratinjau Data Sebelum Masuk DB -->
                    <div x-show="uploadStage === 'preview'">
                        <!-- Summary Cards -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Total Baris File</span>
                                <span class="text-base font-extrabold text-slate-900 font-mono" x-text="previewData ? previewData.total_rows : 0"></span>
                            </div>
                            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                                <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider block">Baris Valid (Siap Simpan)</span>
                                <span class="text-base font-extrabold text-emerald-800 font-mono" x-text="previewData ? previewData.valid_count : 0"></span>
                            </div>
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200">
                                <span class="text-[10px] font-bold text-rose-700 uppercase tracking-wider block">Baris Tidak Valid (Dilewati)</span>
                                <span class="text-base font-extrabold text-rose-800 font-mono" x-text="previewData ? previewData.invalid_count : 0"></span>
                            </div>
                        </div>

                        <!-- Affected Sales List -->
                        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                            <span class="text-xs font-bold block mb-1">Sales yang Terpengaruh:</span>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="s in (previewData ? previewData.affected_sales : [])" :key="s.id">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white text-amber-900 border border-amber-300">
                                        <span x-text="s.name"></span> (<span x-text="s.code"></span>): <strong x-text="s.total_outlets"></strong> outlet
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- Preview Table -->
                        <div class="mb-4 border border-slate-200 rounded-xl overflow-hidden max-h-72 overflow-y-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0">
                                    <tr>
                                        <th class="py-2 px-3 text-center">Baris</th>
                                        <th class="py-2 px-3">Sales</th>
                                        <th class="py-2 px-3">Outlet</th>
                                        <th class="py-2 px-3 text-center">Hari</th>
                                        <th class="py-2 px-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="r in (previewData ? previewData.rows : [])" :key="r.row_num">
                                        <tr :class="!r.is_valid ? 'bg-rose-50/60' : 'hover:bg-slate-50'">
                                            <td class="py-2 px-3 text-center font-mono text-slate-500" x-text="r.row_num"></td>
                                            <td class="py-2 px-3">
                                                <span class="font-bold text-slate-800 block" x-text="r.sales_name"></span>
                                                <span class="text-[10px] font-mono text-slate-500" x-text="r.sales_code"></span>
                                            </td>
                                            <td class="py-2 px-3">
                                                <span class="font-bold text-slate-800 block" x-text="r.customer_name"></span>
                                                <span class="text-[10px] font-mono text-slate-500" x-text="r.customer_code"></span>
                                            </td>
                                            <td class="py-2 px-3 text-center font-bold text-slate-700" x-text="r.day"></td>
                                            <td class="py-2 px-3 text-center">
                                                <span x-show="r.is_valid" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    Valid
                                                </span>
                                                <span x-show="!r.is_valid" :title="r.error_msg" class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200 cursor-help" x-text="r.error_msg">
                                                </span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                            <button type="button" @click="resetUploadState()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs">
                                Ganti File
                            </button>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="openUploadModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs">
                                    Batal
                                </button>
                                <button type="button" @click="submitConfirm()" :disabled="!previewData || previewData.valid_count === 0 || isProcessing" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
                                    <span x-show="!isProcessing">Konfirmasi & Simpan ke Database</span>
                                    <span x-show="isProcessing">Menyimpan...</span>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </template>

    </div>

    @push('scripts')
    <script>
        function pjpMasterApp() {
            return {
                createOpen: false,
                editModalOpen: false,
                editData: null,
                pagePjps: @json($pjps->items()),
                allSales: @json($salesList->map(fn($s) => ['id' => $s->id, 'code' => $s->code, 'name' => $s->name])->values()),
                allCustomers: @json($customersList->map(fn($c) => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name])->values()),

                // Searchable Combobox: Filter Sales di Filter Bar
                filterSalesId: @json((string) request('sales_id', 'ALL')),
                filterSalesSearch: @json(
                    ($selSales = $salesList->firstWhere('id', (int) request('sales_id')))
                        ? '[' . $selSales->code . '] ' . $selSales->name
                        : ''
                ),
                filterSalesOpen: false,

                // Searchable Combobox: Tambah Jadwal
                createSalesId: '',
                createSalesSearch: '',
                createSalesOpen: false,
                createCustomerId: '',
                createCustomerSearch: '',
                createCustomerOpen: false,
                createError: '',

                // Searchable Combobox: Edit Jadwal
                editSalesSearch: '',
                editSalesOpen: false,
                editCustomerSearch: '',
                editCustomerOpen: false,
                editError: '',

                get filteredFilterSales() {
                    const q = String(this.filterSalesSearch || '').trim().toLowerCase();
                    if (!q) return this.allSales.slice(0, 80);
                    return this.allSales.filter(s => (`[${s.code || ''}] ${s.name || ''}`).toLowerCase().includes(q)).slice(0, 80);
                },

                selectFilterSales(s) {
                    if (!s) {
                        this.filterSalesId = 'ALL';
                        this.filterSalesSearch = '';
                    } else {
                        this.filterSalesId = String(s.id);
                        this.filterSalesSearch = `[${s.code}] ${s.name}`;
                    }
                    this.filterSalesOpen = false;
                    this.$nextTick(() => {
                        if (this.$refs.pjpFilterForm) this.$refs.pjpFilterForm.submit();
                    });
                },

                clearFilterSales() {
                    this.filterSalesId = 'ALL';
                    this.filterSalesSearch = '';
                    this.filterSalesOpen = false;
                    this.$nextTick(() => {
                        if (this.$refs.pjpFilterForm) this.$refs.pjpFilterForm.submit();
                    });
                },

                get filteredCreateSales() {
                    const q = String(this.createSalesSearch || '').trim().toLowerCase();
                    if (!q) return this.allSales;
                    return this.allSales.filter(s => (`[${s.code || ''}] ${s.name || ''}`).toLowerCase().includes(q));
                },

                get _matchedCreateCustomers() {
                    const q = String(this.createCustomerSearch || '').trim().toLowerCase();
                    if (!q) return this.allCustomers;
                    return this.allCustomers.filter(c => (`[${c.code || ''}] ${c.name || ''}`).toLowerCase().includes(q));
                },

                get filteredCreateCustomers() {
                    return this._matchedCreateCustomers.slice(0, 80);
                },

                get filteredCreateCustomersCount() {
                    return this._matchedCreateCustomers.length;
                },

                get filteredEditSales() {
                    const q = String(this.editSalesSearch || '').trim().toLowerCase();
                    if (!q) return this.allSales;
                    return this.allSales.filter(s => (`[${s.code || ''}] ${s.name || ''}`).toLowerCase().includes(q));
                },

                get _matchedEditCustomers() {
                    const q = String(this.editCustomerSearch || '').trim().toLowerCase();
                    if (!q) return this.allCustomers;
                    return this.allCustomers.filter(c => (`[${c.code || ''}] ${c.name || ''}`).toLowerCase().includes(q));
                },

                get filteredEditCustomers() {
                    return this._matchedEditCustomers.slice(0, 80);
                },

                get filteredEditCustomersCount() {
                    return this._matchedEditCustomers.length;
                },

                selectCreateSales(s) {
                    this.createSalesId = String(s.id);
                    this.createSalesSearch = `[${s.code}] ${s.name}`;
                    this.createSalesOpen = false;
                    this.createError = '';
                },

                clearCreateSales() {
                    this.createSalesId = '';
                    this.createSalesSearch = '';
                    this.createSalesOpen = true;
                },

                selectCreateCustomer(c) {
                    this.createCustomerId = String(c.id);
                    this.createCustomerSearch = `[${c.code}] ${c.name}`;
                    this.createCustomerOpen = false;
                    this.createError = '';
                },

                clearCreateCustomer() {
                    this.createCustomerId = '';
                    this.createCustomerSearch = '';
                    this.createCustomerOpen = true;
                },

                validateCreateSubmit(e) {
                    if (!this.createSalesId) {
                        e.preventDefault();
                        this.createError = 'Silakan pilih Sales dari daftar terlebih dahulu.';
                        this.createSalesOpen = true;
                        return;
                    }
                    if (!this.createCustomerId) {
                        e.preventDefault();
                        this.createError = 'Silakan pilih Outlet dari daftar terlebih dahulu.';
                        this.createCustomerOpen = true;
                    }
                },

                selectEditSales(s) {
                    if (!this.editData) return;
                    this.editData.sales_id = String(s.id);
                    this.editSalesSearch = `[${s.code}] ${s.name}`;
                    this.editSalesOpen = false;
                    this.editError = '';
                },

                clearEditSales() {
                    if (this.editData) this.editData.sales_id = '';
                    this.editSalesSearch = '';
                    this.editSalesOpen = true;
                },

                selectEditCustomer(c) {
                    if (!this.editData) return;
                    this.editData.customer_id = String(c.id);
                    this.editCustomerSearch = `[${c.code}] ${c.name}`;
                    this.editCustomerOpen = false;
                    this.editError = '';
                },

                clearEditCustomer() {
                    if (this.editData) this.editData.customer_id = '';
                    this.editCustomerSearch = '';
                    this.editCustomerOpen = true;
                },

                validateEditSubmit(e) {
                    if (!this.editData || !this.editData.sales_id) {
                        e.preventDefault();
                        this.editError = 'Silakan pilih Sales dari daftar terlebih dahulu.';
                        this.editSalesOpen = true;
                        return;
                    }
                    if (!this.editData.customer_id) {
                        e.preventDefault();
                        this.editError = 'Silakan pilih Outlet dari daftar terlebih dahulu.';
                        this.editCustomerOpen = true;
                    }
                },
                
                openUploadModal: false,
                uploadStage: 'select', // 'select' | 'preview'
                selectedFile: null,
                isProcessing: false,
                errorMessage: '',
                previewData: null,

                openEditModalById(id) {
                    const found = this.pagePjps.find(x => String(x.id) === String(id));
                    if (!found) return;
                    this.openEditModal(found);
                },

                openEditModal(data) {
                    this.editData = {
                        ...data,
                        sales_id: data.sales_id ? String(data.sales_id) : '',
                        customer_id: data.customer_id ? String(data.customer_id) : '',
                        day: data.day || '',
                        notes: data.notes || '',
                    };
                    const sMatch = this.allSales.find(s => String(s.id) === this.editData.sales_id);
                    this.editSalesSearch = sMatch
                        ? `[${sMatch.code}] ${sMatch.name}`
                        : (data.sales_name ? `[${data.sales_code || ''}] ${data.sales_name}` : '');
                    const cMatch = this.allCustomers.find(c => String(c.id) === this.editData.customer_id);
                    this.editCustomerSearch = cMatch
                        ? `[${cMatch.code}] ${cMatch.name}`
                        : (data.customer_name ? `[${data.customer_code || ''}] ${data.customer_name}` : '');
                    this.editSalesOpen = false;
                    this.editCustomerOpen = false;
                    this.editError = '';
                    this.editModalOpen = true;
                    this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
                },

                resetUploadState() {
                    this.uploadStage = 'select';
                    this.selectedFile = null;
                    this.isProcessing = false;
                    this.errorMessage = '';
                    this.previewData = null;
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                },

                onFileSelected(event) {
                    const files = event.target.files;
                    if (files && files.length > 0) {
                        this.selectedFile = files[0];
                        this.errorMessage = '';
                    }
                },

                async submitPreview() {
                    if (!this.selectedFile) {
                        this.errorMessage = 'Silakan pilih file terlebih dahulu.';
                        return;
                    }

                    this.isProcessing = true;
                    this.errorMessage = '';

                    const formData = new FormData();
                    formData.append('file', this.selectedFile);

                    try {
                        const res = await fetch('{{ route('master.pjp.preview-upload') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: formData
                        });

                        const data = await res.json();
                        if (data.success) {
                            this.previewData = data;
                            this.uploadStage = 'preview';
                        } else {
                            this.errorMessage = data.message || 'Gagal memproses file.';
                        }
                    } catch (e) {
                        this.errorMessage = 'Terjadi kesalahan sistem saat membaca file: ' + e.message;
                    } finally {
                        this.isProcessing = false;
                        this.$nextTick(() => { lucide.createIcons(); });
                    }
                },

                async submitConfirm() {
                    if (!this.previewData || !this.previewData.preview_token) return;

                    this.isProcessing = true;
                    try {
                        const res = await fetch('{{ route('master.pjp.confirm-upload') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                preview_token: this.previewData.preview_token
                            })
                        });

                        const data = await res.json();
                        if (data.success) {
                            window.location.reload();
                        } else {
                            alert(data.message || 'Gagal menyimpan data.');
                            this.isProcessing = false;
                        }
                    } catch (e) {
                        alert('Terjadi kesalahan sistem: ' + e.message);
                        this.isProcessing = false;
                    }
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
