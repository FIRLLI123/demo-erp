<x-app-layout>
    <x-slot name="title">Audit Trail & Log Aktivitas</x-slot>
    <x-slot name="headerTitle">Audit Trail</x-slot>
    <x-slot name="badge">Crosscheck</x-slot>

    @php
        $hasActiveFilter = !empty($search)
            || $currentModule !== 'ALL'
            || $currentSeverity !== 'ALL'
            || ($currentUser ?? 'ALL') !== 'ALL'
            || $currentDate !== 'ALL'
            || !empty($dateFrom)
            || !empty($dateTo);

        $dateLabelMap = [
            'ALL' => 'Semua Tanggal',
            'TODAY' => 'Hari Ini',
            'WEEK' => '7 Hari Terakhir',
            'MONTH' => 'Bulan Ini',
        ];
        $activeDateLabel = $currentDate === 'CUSTOM'
            ? (($dateFrom ?: '...') . ' s/d ' . ($dateTo ?: '...'))
            : ($dateLabelMap[$currentDate] ?? 'Semua Tanggal');
    @endphp

    <div class="space-y-4" x-data="auditTrailApp()">

        <!-- Strip KPI Ringkas (Clickable Quick Filters) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('reports.audit', array_merge(request()->except('page', 'date_from', 'date_to'), ['date' => $currentDate === 'TODAY' ? 'ALL' : 'TODAY'])) }}"
               class="bg-white px-4 py-3 rounded-xl border transition-all flex items-center justify-between {{ $currentDate === 'TODAY' ? 'border-indigo-400 ring-2 ring-indigo-500/15 bg-indigo-50/30' : 'border-slate-200/80 hover:border-slate-300' }}">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500">Hari Ini</p>
                    <p class="text-xl font-extrabold text-slate-900 leading-tight mt-0.5">{{ number_format($kpi['total_today']) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i data-lucide="activity" class="w-4 h-4"></i>
                </div>
            </a>

            <a href="{{ route('reports.audit', array_merge(request()->except('page'), ['severity' => $currentSeverity === 'CRITICAL' ? 'ALL' : 'CRITICAL'])) }}"
               class="bg-white px-4 py-3 rounded-xl border transition-all flex items-center justify-between {{ $currentSeverity === 'CRITICAL' ? 'border-rose-400 ring-2 ring-rose-500/15 bg-rose-50/30' : 'border-slate-200/80 hover:border-rose-200' }}">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500">Kritikal / Otorisasi</p>
                    <p class="text-xl font-extrabold text-rose-600 leading-tight mt-0.5">{{ number_format($kpi['critical_count']) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <i data-lucide="shield-alert" class="w-4 h-4"></i>
                </div>
            </a>

            <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500">Transaksi &amp; Stok</p>
                    <p class="text-xl font-extrabold text-slate-900 leading-tight mt-0.5">{{ number_format($kpi['financial_stock']) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </div>
            </div>

            <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500">User Aktif</p>
                    <p class="text-xl font-extrabold text-slate-900 leading-tight mt-0.5">{{ number_format($kpi['active_users']) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">

            <!-- Filter Bar -->
            <div class="p-3.5 border-b border-slate-200 bg-slate-50/90">
                <form x-ref="filterForm" action="{{ route('reports.audit') }}" method="GET" class="flex flex-wrap items-center justify-between gap-2.5">
                    <input type="hidden" name="per_page" value="{{ $perPage ?? 25 }}">
                    <input type="hidden" name="user" :value="selectedUser">
                    <input type="hidden" name="date" :value="selectedDatePreset">
                    <input type="hidden" name="date_from" :value="selectedDatePreset === 'CUSTOM' ? customDateFrom : ''">
                    <input type="hidden" name="date_to" :value="selectedDatePreset === 'CUSTOM' ? customDateTo : ''">

                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Modul -->
                        <select name="module" onchange="this.form.submit()" class="text-xs bg-white border border-slate-300 rounded-xl px-2.5 py-2 text-slate-800 font-semibold focus:outline-none focus:border-slate-500 cursor-pointer">
                            <option value="ALL" {{ $currentModule === 'ALL' ? 'selected' : '' }}>Semua Modul</option>
                            <option value="SALES" {{ $currentModule === 'SALES' ? 'selected' : '' }}>Penjualan</option>
                            <option value="FINANCE" {{ $currentModule === 'FINANCE' ? 'selected' : '' }}>Keuangan</option>
                            <option value="INVENTORY" {{ $currentModule === 'INVENTORY' ? 'selected' : '' }}>Gudang</option>
                            <option value="PROCUREMENT" {{ $currentModule === 'PROCUREMENT' ? 'selected' : '' }}>Pengadaan</option>
                            <option value="MASTER" {{ $currentModule === 'MASTER' ? 'selected' : '' }}>Master Data</option>
                            <option value="SECURITY" {{ $currentModule === 'SECURITY' ? 'selected' : '' }}>Keamanan</option>
                        </select>

                        <!-- Tingkat -->
                        <select name="severity" onchange="this.form.submit()" class="text-xs bg-white border border-slate-300 rounded-xl px-2.5 py-2 text-slate-800 font-semibold focus:outline-none focus:border-slate-500 cursor-pointer">
                            <option value="ALL" {{ $currentSeverity === 'ALL' ? 'selected' : '' }}>Semua Tingkat</option>
                            <option value="INFO" {{ $currentSeverity === 'INFO' ? 'selected' : '' }}>Info</option>
                            <option value="WARNING" {{ $currentSeverity === 'WARNING' ? 'selected' : '' }}>Peringatan</option>
                            <option value="CRITICAL" {{ $currentSeverity === 'CRITICAL' ? 'selected' : '' }}>Kritikal</option>
                        </select>

                        <!-- Searchable Filter Pilih User -->
                        <div class="relative" @click.outside="userDropdownOpen = false">
                            <button type="button"
                                    @click="userDropdownOpen = !userDropdownOpen; $nextTick(() => $refs.userSearchInput && $refs.userSearchInput.focus())"
                                    class="inline-flex items-center gap-1.5 text-xs bg-white border rounded-xl px-3 py-2 font-semibold transition-colors cursor-pointer {{ ($currentUser ?? 'ALL') !== 'ALL' ? 'border-indigo-400 text-indigo-800 bg-indigo-50/40' : 'border-slate-300 text-slate-800 hover:bg-slate-50' }}">
                                <i data-lucide="user" class="w-3.5 h-3.5 text-slate-500"></i>
                                <span class="max-w-[140px] truncate" x-text="selectedUser === 'ALL' ? 'Semua User' : selectedUser"></span>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                            </button>

                            <div x-show="userDropdownOpen"
                                 x-cloak
                                 x-transition
                                 class="absolute left-0 mt-1.5 w-64 bg-white border border-slate-200 rounded-xl shadow-xl z-50 overflow-hidden">
                                <div class="p-2 border-b border-slate-100 bg-slate-50">
                                    <input type="text"
                                           x-ref="userSearchInput"
                                           x-model="userSearchQuery"
                                           placeholder="Ketik nama user..."
                                           class="w-full text-xs bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 focus:outline-none focus:border-indigo-400">
                                </div>
                                <div class="max-h-56 overflow-y-auto divide-y divide-slate-100">
                                    <button type="button"
                                            @click="selectUser('ALL')"
                                            :class="selectedUser === 'ALL' ? 'bg-indigo-50 text-indigo-800 font-bold' : 'text-slate-700 hover:bg-slate-50'"
                                            class="w-full text-left px-3 py-2 text-xs transition-colors cursor-pointer">
                                        Semua User
                                    </button>
                                    <template x-for="u in filteredUserOptions" :key="u.user_name">
                                        <button type="button"
                                                @click="selectUser(u.user_name)"
                                                :class="selectedUser === u.user_name ? 'bg-indigo-50 text-indigo-800 font-bold' : 'text-slate-800 hover:bg-slate-50'"
                                                class="w-full text-left px-3 py-2 text-xs transition-colors cursor-pointer">
                                            <span class="block font-semibold truncate" x-text="u.user_name"></span>
                                            <span class="block text-[10px] text-slate-400 truncate" x-text="u.user_role || '-'"></span>
                                        </button>
                                    </template>
                                    <div x-show="filteredUserOptions.length === 0" class="px-3 py-3 text-center text-[11px] text-slate-400 italic">
                                        User tidak ditemukan
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filter Periode & Kustom Tanggal -->
                        <div class="relative" @click.outside="dateDropdownOpen = false">
                            <button type="button"
                                    @click="dateDropdownOpen = !dateDropdownOpen"
                                    class="inline-flex items-center gap-1.5 text-xs bg-white border rounded-xl px-3 py-2 font-semibold transition-colors cursor-pointer {{ $currentDate !== 'ALL' ? 'border-amber-400 text-amber-900 bg-amber-50/40' : 'border-slate-300 text-slate-800 hover:bg-slate-50' }}">
                                <i data-lucide="calendar-days" class="w-3.5 h-3.5 text-amber-600"></i>
                                <span>{{ $activeDateLabel }}</span>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                            </button>

                            <div x-show="dateDropdownOpen"
                                 x-cloak
                                 x-transition
                                 class="absolute left-0 mt-1.5 w-72 bg-white border border-slate-200 rounded-xl shadow-xl z-50 p-3 space-y-2.5">
                                <div class="grid grid-cols-2 gap-1.5">
                                    <button type="button" @click="applyDatePreset('ALL')"
                                            class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-left cursor-pointer {{ $currentDate === 'ALL' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                        Semua Tanggal
                                    </button>
                                    <button type="button" @click="applyDatePreset('TODAY')"
                                            class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-left cursor-pointer {{ $currentDate === 'TODAY' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                        Hari Ini
                                    </button>
                                    <button type="button" @click="applyDatePreset('WEEK')"
                                            class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-left cursor-pointer {{ $currentDate === 'WEEK' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                        7 Hari Terakhir
                                    </button>
                                    <button type="button" @click="applyDatePreset('MONTH')"
                                            class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-left cursor-pointer {{ $currentDate === 'MONTH' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                        Bulan Ini
                                    </button>
                                </div>

                                <div class="pt-2 border-t border-slate-100">
                                    <div class="text-[10px] font-bold text-slate-500 mb-1.5">Kustom Tanggal:</div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[10px] text-slate-400 mb-0.5">Dari</label>
                                            <input type="date" x-model="customDateFrom" class="w-full text-[11px] font-semibold bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:border-amber-500">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-slate-400 mb-0.5">Sampai</label>
                                            <input type="date" x-model="customDateTo" class="w-full text-[11px] font-semibold bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:border-amber-500">
                                        </div>
                                    </div>
                                    <div class="mt-2 flex justify-end">
                                        <button type="button" @click="applyCustomDate()" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold cursor-pointer">
                                            Terapkan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($hasActiveFilter)
                            <a href="{{ route('reports.audit') }}" class="text-xs text-rose-700 bg-white border border-rose-200 hover:bg-rose-50 px-2.5 py-2 rounded-xl font-bold">
                                Reset
                            </a>
                        @endif
                    </div>

                    <!-- Search -->
                    <div class="flex items-center gap-1.5 w-full sm:w-auto">
                        <div class="vd-search-wrap relative inline-flex items-center w-full sm:w-64">
                            <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500">
                                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                            </div>
                            <input type="text" name="q" value="{{ $search }}" placeholder="Cari dokumen, aksi, IP..."
                                   class="vd-search-field w-full text-xs font-semibold bg-white border border-slate-300 rounded-xl pl-8 pr-3 py-2 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-slate-500">
                        </div>
                        <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer shrink-0">
                            Cari
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel 5 Kolom Ringkas -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-2.5 px-4 w-32">Waktu</th>
                            <th class="py-2.5 px-4 w-52">Pelaku</th>
                            <th class="py-2.5 px-4 w-64">Aktivitas &amp; Dokumen</th>
                            <th class="py-2.5 px-4">Ringkasan</th>
                            <th class="py-2.5 px-4 w-24 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($logs as $log)
                            @php
                                $sevBorder = $log->severity === 'CRITICAL'
                                    ? 'border-l-4 border-l-rose-500 bg-rose-50/15'
                                    : ($log->severity === 'WARNING' ? 'border-l-4 border-l-amber-400 bg-amber-50/10' : 'border-l-4 border-l-transparent');

                                $moduleMeta = [
                                    'SALES' => ['Penjualan', 'bg-blue-50 text-blue-700 border-blue-200'],
                                    'FINANCE' => ['Keuangan', 'bg-rose-50 text-rose-700 border-rose-200'],
                                    'INVENTORY' => ['Gudang', 'bg-cyan-50 text-cyan-700 border-cyan-200'],
                                    'PROCUREMENT' => ['Pengadaan', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                    'MASTER' => ['Master', 'bg-amber-50 text-amber-800 border-amber-200'],
                                    'SECURITY' => ['Keamanan', 'bg-purple-50 text-purple-700 border-purple-200'],
                                ];
                                [$modLabel, $modClass] = $moduleMeta[$log->module] ?? [$log->module, 'bg-slate-100 text-slate-700 border-slate-200'];
                                $hasSnapshot = !empty($log->old_values) || !empty($log->new_values);
                            @endphp
                            <tr @click="viewDetail({{ json_encode($log) }})"
                                class="{{ $sevBorder }} hover:bg-slate-50/90 transition-colors cursor-pointer group">

                                <!-- 1. Waktu -->
                                <td class="py-3 px-4 whitespace-nowrap align-middle">
                                    <span class="font-mono font-bold text-slate-800 block text-[11px]">{{ $log->formatted_date }}</span>
                                    <span class="font-mono text-[10.5px] text-slate-400">{{ $log->formatted_time }}</span>
                                </td>

                                <!-- 2. Pelaku + Ikon Web/HP -->
                                <td class="py-3 px-4 align-middle">
                                    <div class="flex items-center gap-2">
                                        @if(($log->resolved_platform ?? 'WEB') === 'MOBILE')
                                            <span title="Mobile App ({{ $log->resolved_device_label }})"
                                                  class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                                                <i data-lucide="smartphone" class="w-3.5 h-3.5"></i>
                                            </span>
                                        @else
                                            <span title="Web Browser ({{ $log->resolved_device_label }})"
                                                  class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center shrink-0">
                                                <i data-lucide="monitor" class="w-3.5 h-3.5"></i>
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-900 block truncate max-w-[160px]">{{ $log->user_name }}</span>
                                            <span class="text-[10px] text-slate-400 block truncate max-w-[160px]">{{ $log->user_role }}</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- 3. Aktivitas & Dokumen -->
                                <td class="py-3 px-4 align-middle">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $modClass }}">
                                            {{ $modLabel }}
                                        </span>
                                        <span class="font-bold text-slate-800 text-[11.5px]">{{ $log->resolved_action_label }}</span>
                                        @if($log->severity === 'CRITICAL')
                                            <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0" title="Kritikal"></span>
                                        @elseif($log->severity === 'WARNING')
                                            <span class="w-2 h-2 rounded-full bg-amber-400 shrink-0" title="Peringatan"></span>
                                        @endif
                                    </div>
                                    @if($log->doc_number)
                                        <span class="inline-block mt-1 font-mono font-bold text-[10.5px] text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                                            {{ $log->doc_number }}
                                        </span>
                                    @endif
                                </td>

                                <!-- 4. Ringkasan -->
                                <td class="py-3 px-4 align-middle max-w-md">
                                    <p class="text-slate-600 text-[11.5px] leading-snug line-clamp-2">
                                        {{ $log->description }}
                                    </p>
                                </td>

                                <!-- 5. Detail -->
                                <td class="py-3 px-4 text-right whitespace-nowrap align-middle">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors {{ $hasSnapshot ? 'bg-indigo-50 text-indigo-700 border-indigo-200 group-hover:bg-indigo-600 group-hover:text-white' : 'bg-slate-50 text-slate-600 border-slate-200 group-hover:bg-slate-900 group-hover:text-white' }}">
                                        <span>Detail</span>
                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400">
                                    <i data-lucide="file-search" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                    <p class="text-xs font-bold text-slate-600">Tidak ada log aktivitas yang sesuai</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
                <div class="flex items-center gap-2.5">
                    <span>
                        <strong class="text-slate-800">{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}</strong> dari <strong class="text-slate-800">{{ number_format($logs->total()) }}</strong> log
                    </span>
                    <span class="text-slate-300">|</span>
                    <form method="GET" action="{{ route('reports.audit') }}" class="inline-flex items-center gap-1.5">
                        @foreach(request()->except('page', 'per_page') as $k => $v)
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endforeach
                        <select name="per_page" onchange="this.form.submit()" class="border border-slate-300 rounded-lg px-2 py-1 bg-white text-xs font-semibold text-slate-700 cursor-pointer">
                            @foreach([25, 50, 100] as $pp)
                                <option value="{{ $pp }}" {{ ($perPage ?? 25) == $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div>
                    {{ $logs->links() }}
                </div>
            </div>
        </div>

        <!-- Modal Detail Crosscheck (Lengkap: Perangkat, IP, Device ID & Tabel Diff Sebelum -> Sesudah) -->
        <div x-show="modalOpen"
             x-cloak
             @keydown.escape.window="modalOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
             x-transition.opacity>

            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-2xl w-full max-h-[88vh] flex flex-col overflow-hidden text-left"
                 @click.away="modalOpen = false">

                <!-- Modal Header -->
                <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-3 bg-slate-50/70">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-extrabold text-slate-900" x-text="selectedLog.resolved_action_label || selectedLog.action"></span>
                            <template x-if="selectedLog.doc_number">
                                <span class="font-mono font-bold text-xs px-2 py-0.5 rounded bg-slate-200/80 text-slate-800" x-text="selectedLog.doc_number"></span>
                            </template>
                            <template x-if="selectedLog.severity === 'CRITICAL'">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700">KRITIKAL</span>
                            </template>
                            <template x-if="selectedLog.severity === 'WARNING'">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">PERINGATAN</span>
                            </template>
                        </div>
                        <p class="text-[11px] font-mono text-slate-500 mt-0.5" x-text="selectedLog.formatted_datetime"></p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-5 overflow-y-auto space-y-4">
                    <!-- Ringkasan -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 leading-relaxed" x-text="selectedLog.description"></div>

                    <!-- Identitas Pelaku & Perangkat (IP, Browser/HP, Device ID) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-xl border border-slate-200 bg-white">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Pelaku</span>
                            <span class="font-bold text-slate-900 block mt-0.5" x-text="selectedLog.user_name || '-'"></span>
                            <span class="text-[11px] text-slate-500" x-text="selectedLog.user_role || '-'"></span>
                        </div>
                        <div class="p-3 rounded-xl border border-slate-200 bg-white">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Perangkat &amp; Platform</span>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-extrabold"
                                      :class="selectedLog.resolved_platform === 'MOBILE' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'"
                                      x-text="selectedLog.resolved_platform || 'WEB'"></span>
                                <span class="font-bold text-slate-900 truncate" x-text="selectedLog.resolved_device_label || '-'"></span>
                            </div>
                        </div>
                        <div class="p-3 rounded-xl border border-slate-200 bg-white">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">IP Address</span>
                            <span class="font-mono font-bold text-slate-800 block mt-0.5" x-text="selectedLog.resolved_ip || '-'"></span>
                        </div>
                        <div class="p-3 rounded-xl border border-slate-200 bg-white">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Device ID</span>
                            <span class="font-mono text-[11px] font-semibold text-slate-700 break-all block mt-0.5" x-text="selectedLog.resolved_device_id || '-'"></span>
                        </div>
                    </div>

                    <!-- Tabel Perbandingan Sebelum -> Sesudah -->
                    <template x-if="diffRows.length > 0">
                        <div>
                            <div class="text-[11px] font-extrabold text-slate-700 mb-2">Perubahan Data</div>
                            <div class="border border-slate-200 rounded-xl overflow-hidden">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-100 text-slate-600 font-bold text-[10px] uppercase border-b border-slate-200">
                                        <tr>
                                            <th class="py-2 px-3 w-1/3">Field</th>
                                            <th class="py-2 px-3 w-1/3">Sebelum</th>
                                            <th class="py-2 px-3 w-1/3">Sesudah</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="row in diffRows" :key="row.key">
                                            <tr :class="row.changed ? 'bg-amber-50/40' : ''">
                                                <td class="py-2 px-3 font-semibold text-slate-700 capitalize" x-text="row.label"></td>
                                                <td class="py-2 px-3 break-words"
                                                    :class="row.changed && row.before !== '-' ? 'text-rose-600 line-through' : 'text-slate-500'"
                                                    x-text="row.before"></td>
                                                <td class="py-2 px-3 break-words"
                                                    :class="row.changed ? 'font-bold text-emerald-700' : 'text-slate-700'"
                                                    x-text="row.after"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Modal Footer -->
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between">
                    <span class="font-mono text-[10px] text-slate-400" x-text="'Kode Aksi: ' + (selectedLog.action || '-')"></span>
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold bg-slate-900 text-white hover:bg-slate-800 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

    </div>

    <script>
        function auditTrailApp() {
            return {
                modalOpen: false,
                selectedLog: {},
                diffRows: [],

                // Filter User (Searchable)
                userOptions: @json($userOptions ?? []),
                selectedUser: @json($currentUser ?? 'ALL'),
                userDropdownOpen: false,
                userSearchQuery: '',

                // Filter Tanggal (Preset & Kustom)
                selectedDatePreset: @json($currentDate ?? 'ALL'),
                customDateFrom: @json($dateFrom ?? ''),
                customDateTo: @json($dateTo ?? ''),
                dateDropdownOpen: false,

                get filteredUserOptions() {
                    const q = String(this.userSearchQuery || '').trim().toLowerCase();
                    if (!q) return this.userOptions;
                    return this.userOptions.filter(u =>
                        String(u.user_name || '').toLowerCase().includes(q) ||
                        String(u.user_role || '').toLowerCase().includes(q)
                    );
                },

                selectUser(userName) {
                    this.selectedUser = userName;
                    this.userDropdownOpen = false;
                    this.$nextTick(() => this.$refs.filterForm.submit());
                },

                applyDatePreset(preset) {
                    this.selectedDatePreset = preset;
                    this.customDateFrom = '';
                    this.customDateTo = '';
                    this.dateDropdownOpen = false;
                    this.$nextTick(() => this.$refs.filterForm.submit());
                },

                applyCustomDate() {
                    if (!this.customDateFrom && !this.customDateTo) {
                        this.applyDatePreset('ALL');
                        return;
                    }
                    this.selectedDatePreset = 'CUSTOM';
                    this.dateDropdownOpen = false;
                    this.$nextTick(() => this.$refs.filterForm.submit());
                },

                formatVal(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    if (typeof val === 'object') return JSON.stringify(val);
                    return String(val);
                },

                viewDetail(log) {
                    this.selectedLog = log;
                    let oldObj = null;
                    let newObj = null;

                    try {
                        oldObj = log.old_values ? (typeof log.old_values === 'string' ? JSON.parse(log.old_values) : log.old_values) : null;
                    } catch (e) { oldObj = null; }

                    try {
                        newObj = log.new_values ? (typeof log.new_values === 'string' ? JSON.parse(log.new_values) : log.new_values) : null;
                    } catch (e) { newObj = null; }

                    const keys = Array.from(new Set([
                        ...Object.keys(oldObj || {}),
                        ...Object.keys(newObj || {}),
                    ]));

                    this.diffRows = keys.map(k => {
                        const before = oldObj && Object.prototype.hasOwnProperty.call(oldObj, k) ? this.formatVal(oldObj[k]) : '-';
                        const after = newObj && Object.prototype.hasOwnProperty.call(newObj, k) ? this.formatVal(newObj[k]) : '-';
                        return {
                            key: k,
                            label: k.replace(/_/g, ' '),
                            before,
                            after,
                            changed: before !== after,
                        };
                    });

                    this.modalOpen = true;
                    this.$nextTick(() => {
                        if (window.lucide) lucide.createIcons();
                    });
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) lucide.createIcons();
        });
    </script>
</x-app-layout>
