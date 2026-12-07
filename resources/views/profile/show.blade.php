<x-app-layout>
    <x-slot name="title">Profil Akun & Keamanan</x-slot>
    <x-slot name="headerTitle">Profil Saya & Keamanan Akun</x-slot>

    @php
        $initials = collect(explode(' ', trim($userRow->name ?? 'US')))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
        $roleLabel = $userRow->role_name ?? ($user->getRoleNames()->first() ?? 'Staff');
    @endphp

    <div class="max-w-6xl mx-auto space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
                <span class="flex items-center gap-2">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    {{ session('success') }}
                </span>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 cursor-pointer">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between shadow-xs">
                <span class="flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                    {{ session('error') }}
                </span>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- Hero Card Profil -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#8A1538] via-[#781132] to-[#252938] text-white p-6 md:p-8 shadow-lg">
            <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
            <div class="absolute right-24 -bottom-16 w-44 h-44 rounded-full bg-rose-400/20 blur-2xl pointer-events-none"></div>

            <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex items-center gap-5">
                    <div class="w-20 h-20 rounded-2xl bg-white/15 border border-white/25 backdrop-blur-xs flex items-center justify-center text-2xl font-extrabold tracking-wide shadow-md shrink-0">
                        {{ $initials ?: 'US' }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white border border-white/25">
                                {{ $roleLabel }}
                            </span>
                            @if($userRow->is_active)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-400/20 text-emerald-200 border border-emerald-300/30">
                                    Akun Aktif
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-400/25 text-rose-100 border border-rose-300/30">
                                    Nonaktif
                                </span>
                            @endif
                            @if(!empty($baseScope['is_ho_readonly']))
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-400/20 text-amber-100 border border-amber-300/30">
                                    HO Read-Only
                                </span>
                            @endif
                        </div>
                        <h1 class="text-2xl font-extrabold tracking-tight">{{ $userRow->name }}</h1>
                        <p class="text-xs text-white/75 mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="mail" class="w-3.5 h-3.5 text-rose-200"></i>
                                {{ $userRow->email }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="phone" class="w-3.5 h-3.5 text-rose-200"></i>
                                {{ $userRow->phone ?: 'Belum diisi' }}
                            </span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="#ganti-password"
                       class="px-4 py-2.5 rounded-xl bg-white text-[#8A1538] hover:bg-rose-50 text-xs font-extrabold flex items-center gap-2 shadow-sm transition">
                        <i data-lucide="key-round" class="w-4 h-4"></i>
                        <span>Ganti Password</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" data-no-loading>
                        @csrf
                        <button type="submit"
                                class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs font-bold flex items-center gap-2 transition cursor-pointer">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Grid Konten Utama -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri (2/3): Identitas, Wilayah, TTD -->
            <div class="lg:col-span-2 space-y-6">
                <!-- 1. Informasi Akun & Role -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-rose-50 text-[#8A1538] flex items-center justify-center">
                                <i data-lucide="user-check" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900">Informasi Akun & Otoritas</h2>
                                <p class="text-[11px] text-slate-500">Detail identitas pengguna dan hak akses peran di Wahana POS</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-mono text-slate-400">ID #{{ $userRow->id }}</span>
                    </div>

                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nama Lengkap</span>
                            <p class="font-bold text-slate-900 mt-1 text-sm">{{ $userRow->name }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email Login</span>
                            <p class="font-bold text-slate-900 mt-1 text-sm">{{ $userRow->email }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor Telepon / WhatsApp</span>
                            <p class="font-bold text-slate-900 mt-1 text-sm">{{ $userRow->phone ?: '-' }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Role / Hak Akses Menu</span>
                            <p class="font-bold text-[#8A1538] mt-1 text-sm flex items-center gap-1.5">
                                <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                                <span>{{ $roleLabel }}</span>
                            </p>
                        </div>
                        @if($salesInfo)
                            <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100 sm:col-span-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-500">Tautan Sales Force</span>
                                <p class="font-bold text-slate-900 mt-1 text-sm">
                                    {{ $salesInfo->name }} ({{ $salesInfo->code }}) — TAP {{ $salesInfo->tap_name ?? '-' }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <!-- Daftar Permission Aktif -->
                    <div class="px-5 pb-5">
                        <p class="text-[11px] font-bold text-slate-600 mb-2">Izin Menu Aktif ({{ $permissions->count() }})</p>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($permissions as $perm)
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200/80 text-[10px] font-mono font-semibold">
                                    {{ $perm }}
                                </span>
                            @empty
                                <span class="text-xs text-slate-400 italic">Belum ada izin khusus pada role ini.</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- 2. Wilayah & Gudang yang Diizinkan -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i data-lucide="map-pinned" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900">Cakupan Wilayah & Gudang Diizinkan</h2>
                                <p class="text-[11px] text-slate-500">Filter otomatis data transaksi & master berdasarkan otorisasi wilayah Anda</p>
                            </div>
                        </div>
                        @if(!empty($baseScope['is_full_access']))
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                AKSES PENUH (SEMUA WILAYAH)
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                WILAYAH TERBATAS
                            </span>
                        @endif
                    </div>

                    <div class="p-5 space-y-4 text-xs">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-center">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">Area</p>
                                <p class="text-lg font-extrabold text-slate-900 mt-0.5">{{ $allowedAreas->count() }}</p>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-center">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">Cluster</p>
                                <p class="text-lg font-extrabold text-[#8A1538] mt-0.5">{{ $allowedClusters->count() }}</p>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-center">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">TAP</p>
                                <p class="text-lg font-extrabold text-indigo-700 mt-0.5">{{ $allowedTaps->count() }}</p>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-center">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">Gudang</p>
                                <p class="text-lg font-extrabold text-emerald-700 mt-0.5">{{ $allowedWarehouses->count() }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold text-slate-600 mb-2">Cluster yang Diizinkan</p>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse($allowedClusters as $cl)
                                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-[#8A1538] border border-rose-200/80 text-[11px] font-bold">
                                        {{ $cl->name }} <span class="text-rose-400 font-normal">({{ $cl->area_name }})</span>
                                    </span>
                                @empty
                                    <span class="text-slate-400 italic">Belum ada cluster yang dimapping.</span>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold text-slate-600 mb-2">TAP yang Diizinkan</p>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse($allowedTaps as $tp)
                                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[11px] font-semibold">
                                        {{ $tp->name }}
                                    </span>
                                @empty
                                    <span class="text-slate-400 italic">Belum ada TAP yang dimapping.</span>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold text-slate-600 mb-2">Gudang yang Diizinkan ({{ $allowedWarehouses->count() }})</p>
                            <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto pr-1">
                                @forelse($allowedWarehouses as $wh)
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/70 text-[11px] font-semibold">
                                        {{ $wh->name }} <span class="text-[10px] font-mono text-emerald-600">[{{ $wh->type }}]</span>
                                    </span>
                                @empty
                                    <span class="text-slate-400 italic">Belum ada gudang yang dimapping.</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Tanda Tangan Digital (TTD) -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                            <i data-lucide="pen-tool" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Tanda Tangan Digital (TTD)</h2>
                            <p class="text-[11px] text-slate-500">Digunakan otomatis pada dokumen cetak nota, kwitansi, dan persetujuan</p>
                        </div>
                    </div>
                    <div class="p-5">
                        @if($signatureUrl)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-300 flex flex-col items-center justify-center">
                                <img src="{{ $signatureUrl }}" alt="Tanda Tangan {{ $userRow->name }}" class="max-h-28 object-contain">
                                <span class="mt-2 text-[11px] font-semibold text-slate-500">{{ $userRow->name }}</span>
                            </div>
                        @else
                            <div class="p-6 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400">
                                <i data-lucide="file-signature" class="w-7 h-7 mx-auto mb-1.5 text-slate-300"></i>
                                <p class="font-semibold text-slate-500">Tanda tangan digital belum diunggah</p>
                                <p class="text-[11px] mt-0.5">Hubungi Admin untuk mengunggah gambar TTD pada menu Master Pengguna.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan (1/3): Ganti Password & Aktivitas Terakhir -->
            <div class="space-y-6">
                <!-- Form Ganti Password -->
                <div id="ganti-password"
                     x-data="{ showOld: false, showNew: false, showConfirm: false, newPwd: '' }"
                     class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden scroll-mt-24">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2.5 bg-gradient-to-r from-rose-50/70 to-white">
                        <span class="w-9 h-9 rounded-xl bg-[#8A1538] text-white flex items-center justify-center shadow-xs">
                            <i data-lucide="lock-keyhole" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Ganti Password</h2>
                            <p class="text-[11px] text-slate-500">Perbarui kata sandi akun secara berkala</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.change-password') }}" class="p-5 space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Password Lama <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input :type="showOld ? 'text' : 'password'"
                                       name="current_password"
                                       required
                                       placeholder="Masukkan password saat ini"
                                       class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-3.5 pr-10 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8A1538]/20 focus:border-[#8A1538]">
                                <button type="button" @click="showOld = !showOld" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i :data-lucide="showOld ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Password Baru <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input :type="showNew ? 'text' : 'password'"
                                       name="new_password"
                                       x-model="newPwd"
                                       required
                                       minlength="6"
                                       placeholder="Minimal 6 karakter"
                                       class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-3.5 pr-10 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8A1538]/20 focus:border-[#8A1538]">
                                <button type="button" @click="showNew = !showNew" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i :data-lucide="showNew ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <div class="mt-1.5 flex items-center gap-1.5" x-show="newPwd.length > 0" x-cloak>
                                <div class="h-1 flex-1 rounded-full transition-colors" :class="newPwd.length >= 6 ? 'bg-emerald-500' : 'bg-rose-400'"></div>
                                <div class="h-1 flex-1 rounded-full transition-colors" :class="newPwd.length >= 8 ? 'bg-emerald-500' : 'bg-slate-200'"></div>
                                <div class="h-1 flex-1 rounded-full transition-colors" :class="newPwd.length >= 10 && /[0-9]/.test(newPwd) ? 'bg-emerald-600' : 'bg-slate-200'"></div>
                                <span class="text-[10px] font-bold" :class="newPwd.length >= 8 ? 'text-emerald-600' : (newPwd.length >= 6 ? 'text-amber-600' : 'text-rose-600')"
                                      x-text="newPwd.length >= 10 && /[0-9]/.test(newPwd) ? 'Kuat' : (newPwd.length >= 6 ? 'Cukup' : 'Terlalu pendek')"></span>
                            </div>
                            @error('new_password')
                                <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Password Baru <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input :type="showConfirm ? 'text' : 'password'"
                                       name="new_password_confirmation"
                                       required
                                       minlength="6"
                                       placeholder="Ulangi password baru"
                                       class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl pl-3.5 pr-10 py-2.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8A1538]/20 focus:border-[#8A1538]">
                                <button type="button" @click="showConfirm = !showConfirm" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i :data-lucide="showConfirm ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#650D2B] hover:opacity-95 text-white text-xs font-extrabold shadow-sm flex items-center justify-center gap-2 transition cursor-pointer">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                            <span>Simpan Password Baru</span>
                        </button>
                    </form>
                </div>

                <!-- Aktivitas Terakhir Akun -->
                @if($recentActivities->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center gap-2">
                        <i data-lucide="history" class="w-4 h-4 text-slate-500"></i>
                        <h3 class="text-xs font-extrabold text-slate-800">Aktivitas Terakhir Akun</h3>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($recentActivities as $act)
                            <div class="px-5 py-3 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-800">{{ $act->action }}</span>
                                    <span class="font-mono text-[10px] text-slate-400">
                                        {{ \Carbon\Carbon::parse($act->created_at)->format('d/m H:i') }}
                                    </span>
                                </div>
                                <p class="text-slate-500 mt-0.5 line-clamp-2">{{ $act->description }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
