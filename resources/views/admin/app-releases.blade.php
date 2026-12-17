<x-app-layout>
    <x-slot name="title">Rilis &amp; Update APK Velo Force</x-slot>
    <x-slot name="headerTitle">Rilis &amp; Update APK Velo Force</x-slot>
    <x-slot name="badge">IT-DEV Exclusive • OTA Force Update</x-slot>

    <div class="space-y-5 pb-12">

        <!-- Header Ringkas + Status Versi Aktif -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <!-- Form Upload Rilis APK Baru -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="p-2 rounded-xl bg-rose-100 text-rose-700">
                            <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Upload Versi APK Baru</h2>
                            <p class="text-[11px] text-slate-500">Hanya terlihat &amp; dapat diakses oleh akun IT-DEV.</p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200">IT-DEV</span>
                </div>

                <form method="POST" action="{{ route('admin.app-releases.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Version Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="version_name" value="{{ old('version_name') }}" required
                                   placeholder="Contoh: 1.0.5"
                                   class="w-full text-xs font-mono font-bold bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Version Code (Build) <span class="text-rose-500">*</span></label>
                            <input type="number" name="version_code" value="{{ old('version_code', $activeRelease ? ($activeRelease->version_code + 1) : 2) }}" min="1" required
                                   placeholder="Contoh: 5"
                                   class="w-full text-xs font-mono font-bold bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">
                            <p class="text-[10px] text-slate-400 mt-1">Harus &gt; build sebelumnya agar HP otomatis mendeteksi update.</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">File APK Release (.apk) <span class="text-rose-500">*</span></label>
                        <input type="file" name="apk_file" accept=".apk,application/vnd.android.package-archive" required
                               class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 bg-slate-50 border border-slate-300 rounded-xl p-1.5 cursor-pointer">
                        <p class="text-[10px] text-slate-500 mt-1">
                            Folder simpan aktif: <span class="font-mono font-bold {{ $apkStoragePrimary ? 'text-emerald-700' : 'text-amber-700' }}">{{ $apkStorageDir }}</span>
                            @if(!$apkStoragePrimary)
                                <span class="text-amber-700">(fallback karena <span class="font-mono">{{ $apkStorageConfigured }}</span> belum writable)</span>
                            @endif
                            &bull; Limit PHP: <span class="font-mono font-bold">{{ $uploadMaxSize }}</span> / <span class="font-mono font-bold">{{ $postMaxSize }}</span>.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Pembaruan (Release Notes)</label>
                        <textarea name="release_notes" rows="3"
                                  placeholder="Contoh: Perbaikan fitur konsinyasi, konfirmasi login perangkat lain, dan peningkatan performa."
                                  class="w-full text-xs bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">{{ old('release_notes') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label class="flex items-start gap-2.5 p-3 rounded-xl bg-rose-50/70 border border-rose-200 cursor-pointer">
                            <input type="checkbox" name="is_force_update" value="1" checked class="mt-0.5 rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                            <div>
                                <div class="text-xs font-extrabold text-rose-900">Wajib Update (Paksa)</div>
                                <div class="text-[10px] text-rose-700">Aplikasi terkunci hingga user selesai update.</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" checked class="mt-0.5 rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <div class="text-xs font-extrabold text-emerald-900">Langsung Aktifkan</div>
                                <div class="text-[10px] text-emerald-700">Jadikan rilis ini versi target saat ini.</div>
                            </div>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white font-extrabold rounded-xl text-xs flex items-center justify-center gap-2 shadow-sm transition-all active:scale-[0.99] cursor-pointer">
                        <i data-lucide="rocket" class="w-4 h-4"></i>
                        <span>Upload &amp; Publikasikan APK</span>
                    </button>
                </form>
            </div>

            <!-- Panel Kanan: Status Versi Aktif & Sebaran Versi di Lapangan -->
            <div class="lg:col-span-7 space-y-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Versi Aktif Saat Ini (Target OTA)</h3>
                        @if($activeRelease)
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $activeRelease->is_force_update ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                                {{ $activeRelease->is_force_update ? 'WAJIB UPDATE (PAKSA)' : 'UPDATE OPSIONAL' }}
                            </span>
                        @endif
                    </div>

                    @if($activeRelease)
                        <div class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xl font-black font-mono text-slate-900">v{{ $activeRelease->version_name }}</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-indigo-100 text-indigo-800 font-mono font-bold text-xs">Build {{ $activeRelease->version_code }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-1 font-mono">
                                    {{ $activeRelease->file_name }} &bull; {{ number_format(($activeRelease->file_size ?? 0) / 1048576, 2) }} MB &bull; {{ number_format($activeRelease->download_count) }}x diunduh
                                </div>
                                @if($activeRelease->release_notes)
                                    <p class="text-xs text-slate-700 mt-2 bg-white p-2.5 rounded-lg border border-slate-200/80">{{ $activeRelease->release_notes }}</p>
                                @endif
                            </div>
                            <a href="{{ url('/api/mobile/app-version/download/' . $activeRelease->id) }}"
                               class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs inline-flex items-center gap-1.5 shadow-2xs transition-colors">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Tes Download APK</span>
                            </a>
                        </div>
                    @else
                        <div class="p-6 text-center rounded-xl border border-dashed border-slate-300 bg-slate-50/50 text-xs text-slate-500">
                            Belum ada rilis APK aktif. Upload file <span class="font-mono font-bold">.apk</span> pertama di form sebelah kiri.
                        </div>
                    @endif
                </div>

                <!-- Sebaran Versi APK User Mobile di Lapangan -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Sebaran Versi APK di HP User</h3>
                        <a href="{{ route('reports.devices') }}" class="text-[11px] font-bold text-indigo-600 hover:underline">Lihat Detail Device &rarr;</a>
                    </div>
                    @if($deviceVersionCounts->isEmpty())
                        <p class="text-xs text-slate-400 italic">Belum ada data perangkat mobile yang tercatat.</p>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach($deviceVersionCounts as $dv)
                                @php
                                    $isLatest = $activeRelease && (int) ($dv->app_build ?? 0) >= (int) $activeRelease->version_code;
                                @endphp
                                <div class="px-3 py-2 rounded-xl border text-xs flex items-center gap-2 {{ $isLatest ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
                                    <span class="font-mono font-extrabold">v{{ $dv->app_version ?: '-' }}</span>
                                    @if($dv->app_build)
                                        <span class="text-[10px] font-mono opacity-75">(Build {{ $dv->app_build }})</span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded-md bg-white/80 font-mono font-bold text-[11px]">{{ $dv->total }} user</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Tabel Riwayat Rilis APK -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <h3 class="text-xs font-extrabold text-slate-800">Riwayat Rilis APK Velo Force ({{ $releases->count() }})</h3>
                <span class="text-[11px] text-slate-500 font-mono">Endpoint: GET /api/mobile/app-version</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Versi</th>
                            <th class="py-3 px-4">Mode Update</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">File &amp; Ukuran</th>
                            <th class="py-3 px-4">Catatan</th>
                            <th class="py-3 px-4 text-center">Unduhan</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($releases as $rel)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-mono font-extrabold text-slate-900">v{{ $rel->version_name }}</div>
                                    <div class="text-[10px] font-mono text-indigo-700 font-bold">Build {{ $rel->version_code }}</div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <form method="POST" action="{{ route('admin.app-releases.toggle-force', $rel->id) }}">
                                        @csrf
                                        <button type="submit"
                                                title="Klik untuk ganti mode Wajib / Opsional"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-extrabold cursor-pointer transition-colors {{ $rel->is_force_update ? 'bg-rose-100 text-rose-700 border border-rose-200 hover:bg-rose-200' : 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100' }}">
                                            {{ $rel->is_force_update ? 'WAJIB (PAKSA)' : 'Opsional' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if($rel->is_active)
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 border border-emerald-200">AKTIF</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.app-releases.activate', $rel->id) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 hover:bg-indigo-100 text-slate-600 hover:text-indigo-700 border border-slate-200 cursor-pointer">
                                                Aktifkan
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-mono text-[11px] font-semibold text-slate-800">{{ $rel->file_name }}</div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ number_format(($rel->file_size ?? 0) / 1048576, 2) }} MB
                                        &bull; {{ \Carbon\Carbon::parse($rel->created_at)->format('d M Y H:i') }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 max-w-xs">
                                    <p class="text-[11px] text-slate-600 line-clamp-2">{{ $rel->release_notes ?: '-' }}</p>
                                </td>
                                <td class="py-3 px-4 text-center font-mono font-bold text-slate-700">
                                    {{ number_format($rel->download_count) }}x
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ url('/api/mobile/app-version/download/' . $rel->id) }}"
                                           title="Download APK"
                                           class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 transition-colors">
                                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.app-releases.destroy', $rel->id) }}"
                                              onsubmit="return confirm('Hapus rilis v{{ $rel->version_name }} beserta file APK-nya?')">
                                            @csrf
                                            <button type="submit"
                                                    title="Hapus Rilis"
                                                    class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 text-slate-500 hover:text-rose-700 transition-colors cursor-pointer">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-xs text-slate-400 italic">Belum ada riwayat rilis APK.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
