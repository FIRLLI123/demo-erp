<x-app-layout>
    <x-slot name="title">Informasi Device Pengguna</x-slot>
    <x-slot name="headerTitle">Informasi Device Pengguna</x-slot>
    <x-slot name="badge">Device &amp; APK Monitor</x-slot>

<div class="space-y-5">
    <!-- KPI Ringkas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Perangkat</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i data-lucide="monitor-smartphone" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ number_format($stats['total']) }}</p>
            <p class="text-[11px] text-slate-400 font-medium mt-0.5">1 user = 1 perangkat terakhir</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Mobile (Velo Force)</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="smartphone" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-emerald-700">{{ number_format($stats['mobile']) }}</p>
            <p class="text-[11px] text-slate-400 font-medium mt-0.5">Perangkat Android sales</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Web (Velo Dash)</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="laptop" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-indigo-700">{{ number_format($stats['web']) }}</p>
            <p class="text-[11px] text-slate-400 font-medium mt-0.5">Browser admin &amp; manajemen</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Versi APK Aktif</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="package-check" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ count($stats['apk_versions']) }}</p>
            <p class="text-[11px] text-slate-400 font-medium mt-0.5 truncate">
                @if(!empty($stats['apk_versions']))
                    Terbanyak: {{ array_key_first($stats['apk_versions']) }}
                @else
                    Belum ada data APK
                @endif
            </p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
        <form method="GET" action="{{ route('reports.devices') }}" class="flex flex-wrap items-center gap-3">
            <!-- Platform Tabs -->
            <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-bold">
                @foreach(['ALL' => 'Semua', 'MOBILE' => 'Mobile (Velo Force)', 'WEB' => 'Web (Velo Dash)'] as $pKey => $pLabel)
                    <a href="{{ route('reports.devices', array_filter(['platform' => $pKey === 'ALL' ? null : $pKey, 'app_version' => $apkFilter, 'q' => $search])) }}"
                       class="px-3 py-1.5 rounded-lg transition-all {{ $platformFilter === $pKey ? 'bg-slate-900 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>

            <input type="hidden" name="platform" value="{{ $platformFilter }}">

            <!-- Filter Versi APK -->
            <select name="app_version" onchange="this.form.submit()"
                    class="text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:outline-none focus:border-indigo-500 cursor-pointer">
                <option value="">-- Semua Versi APK --</option>
                @foreach($apkVersionOptions as $ver)
                    <option value="{{ $ver }}" {{ $apkFilter === $ver ? 'selected' : '' }}>
                        APK {{ $ver }} ({{ $stats['apk_versions'][$ver] ?? 0 }} user)
                    </option>
                @endforeach
            </select>

            <!-- Search -->
            <div class="relative flex-1 min-w-[210px]">
                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Cari nama, email, HP, browser, versi APK, IP..."
                       class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-3 py-2 focus:bg-white focus:outline-none focus:border-indigo-500">
            </div>

            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                Terapkan
            </button>

            @if($platformFilter !== 'ALL' || $apkFilter !== '' || $search !== '')
                <a href="{{ route('reports.devices') }}"
                   class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Informasi Device -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <span class="text-xs font-extrabold text-slate-800">Daftar Perangkat Terakhir Pengguna</span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700">
                {{ $devices->count() }} data
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Pengguna &amp; Role</th>
                        <th class="py-3 px-4">Platform</th>
                        <th class="py-3 px-4">Perangkat (Brand / Model)</th>
                        <th class="py-3 px-4">Sistem Operasi</th>
                        <th class="py-3 px-4">Versi APK</th>
                        <th class="py-3 px-4">IP &amp; Device ID</th>
                        <th class="py-3 px-4">Terakhir Tercatat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($devices as $d)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-extrabold text-slate-900">{{ $d->user_name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">{{ $d->user_email }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold">
                                        {{ $d->role_name ?? 'Staff' }}
                                    </span>
                                    @if(!empty($d->sales_tap_name) || !empty($d->user_tap_name))
                                        <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                            {{ $d->sales_tap_name ?? $d->user_tap_name }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                @if($d->platform === 'MOBILE')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10.5px] font-extrabold">
                                        <i data-lucide="smartphone" class="w-3.5 h-3.5"></i>
                                        <span>Velo Force</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10.5px] font-extrabold">
                                        <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                                        <span>Velo Dash Web</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $d->device_name ?: '-' }}</div>
                                @if($d->device_brand || $d->device_model)
                                    <div class="text-[11px] text-slate-500">
                                        {{ trim(($d->device_brand ?? '') . ' • ' . ($d->device_model ?? ''), ' •') }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-slate-800">{{ $d->os_version ?: ($d->os_name ?: '-') }}</span>
                            </td>
                            <td class="py-3 px-4">
                                @if($d->platform === 'MOBILE')
                                    @if(!empty($d->app_version))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-mono text-[11px] font-extrabold">
                                            v{{ ltrim($d->app_version, 'vV') }}
                                            @if(!empty($d->app_build))
                                                <span class="text-amber-600 font-normal">({{ $d->app_build }})</span>
                                            @endif
                                        </span>
                                    @else
                                        <span class="text-[11px] text-slate-400 italic">APK Lama</span>
                                    @endif
                                @else
                                    <span class="text-[11px] text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px]">
                                <div class="text-slate-700 font-semibold">{{ $d->ip_address ?: '-' }}</div>
                                @if(!empty($d->device_id))
                                    <div class="text-[10px] text-slate-400 truncate max-w-[140px]" title="{{ $d->device_id }}">
                                        ID: {{ $d->device_id }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-[11px] text-slate-600">
                                <div class="font-bold text-slate-800">
                                    {{ \App\Services\DeviceSessionGuard::formatSince($d->synced_at ?? $d->updated_at) }}
                                </div>
                                @if(!empty($d->last_login_at))
                                    <div class="text-[10px] text-slate-400">
                                        Login: {{ \App\Services\DeviceSessionGuard::formatSince($d->last_login_at) }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs font-semibold">
                                Belum ada data perangkat tercatat. Data akan muncul otomatis saat pengguna login.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</x-app-layout>
