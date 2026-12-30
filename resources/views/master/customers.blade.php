<x-app-layout>
    <x-slot name="title">Master Data Toko & Outlet Pelanggan</x-slot>
    <x-slot name="headerTitle">Toko & Outlet Pelanggan</x-slot>
    <x-slot name="badge">Master Customer</x-slot>

    <div x-data="customerMasterApp()">
        
        <!-- Tab Navigation Bar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs mb-5 overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 pt-3.5 flex items-center justify-between gap-4 flex-wrap">
                <div class="flex gap-6 text-xs font-bold overflow-x-auto">
                    <button type="button"
                            @click="activeTab = 'customers'"
                            :class="activeTab === 'customers' ? 'text-amber-600 border-b-2 border-amber-600 pb-3 font-extrabold' : 'text-slate-500 hover:text-slate-800 pb-3 cursor-pointer'"
                            class="whitespace-nowrap">
                        1. Data Master Outlet ({{ number_format($customers->total()) }})
                    </button>
                    <button type="button"
                            @click="activeTab = 'requests'"
                            :class="activeTab === 'requests' ? 'text-indigo-600 border-b-2 border-indigo-600 pb-3 font-extrabold' : 'text-slate-500 hover:text-slate-800 pb-3 cursor-pointer'"
                            class="flex items-center gap-1.5 whitespace-nowrap">
                        <span>2. Pengajuan Outlet Baru</span>
                        @if(($pendingRequestsCount ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300">
                                {{ $pendingRequestsCount }} Pending
                            </span>
                        @else
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-slate-100 text-slate-600">
                                {{ count($customerRequests ?? []) }}
                            </span>
                        @endif
                    </button>
                </div>

                <div class="pb-3 flex items-center gap-2" x-show="activeTab === 'customers'">
                    <a :href="'{{ route('master.export', 'customers') }}?' + new URLSearchParams({ q: searchQuery || '', tap_id: '{{ request('tap_id', 'ALL') }}', status: '{{ request('status', 'ALL') }}' }).toString()"
                       class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-xs transition-all cursor-pointer">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                        <span>Export Excel</span>
                    </a>
                    @can('master.create')
                    <button type="button" 
                            @click="createOpen = !createOpen" 
                            class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-2 shadow-sm transition-all active:scale-95 shrink-0 cursor-pointer">
                        <i data-lucide="store" class="w-4 h-4 text-amber-400"></i>
                        <span x-text="createOpen ? 'Tutup Formulir' : '+ Tambah Toko Baru'"></span>
                    </button>
                    @endcan
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                    {{ session('success') }}
                </span>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 cursor-pointer">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                    {{ session('error') }}
                </span>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 cursor-pointer">&times;</button>
            </div>
        @endif

        <div x-show="activeTab === 'customers'">

        <!-- ============================================== -->
        <!-- FORM TAMBAH TOKO BARU (INLINE CARD)            -->
        <!-- ============================================== -->
        <div x-show="createOpen" x-cloak x-transition class="mb-6 bg-white rounded-2xl border-2 border-amber-500/30 p-5 shadow-lg">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-amber-100 text-amber-700">
                        <i data-lucide="store" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm">Registrasi Outlet / Toko Baru</h3>
                        <p class="text-[11px] text-slate-500">Lengkapi profil toko, status DigiPOS, data pajak (NPWP), dan limit kredit</p>
                    </div>
                </div>
                <button @click="createOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('master.customers.store') }}">
                @csrf

                <!-- Toggle Khusus Outlet DS (END-USER) -->
                <div class="mb-4 p-3.5 rounded-xl border-2 transition-all"
                     :class="isDsEndUser ? 'bg-indigo-50/80 border-indigo-400' : 'bg-slate-50 border-slate-200'">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox"
                               name="is_ds_end_user"
                               value="1"
                               x-model="isDsEndUser"
                               @change="if (isDsEndUser) { isDigipos = true; }"
                               class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-extrabold text-slate-900">Khusus Outlet DS (END-USER)</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold"
                                      :class="isDsEndUser ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-600'"
                                      x-text="isDsEndUser ? 'MODE END-USER AKTIF' : 'Outlet Reguler'"></span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">
                                Centang jika penjualan ke <strong>End-User / Direct Sales (DS)</strong> bukan toko fisik.
                                Nama otomatis berawalan <strong>END-USER</strong>; cukup isi <strong>Nama DS</strong>, <strong>ID DigiPOS</strong>, dan <strong>Wilayah TAP</strong> (kolom lainnya boleh kosong).
                            </p>
                        </div>
                    </label>
                </div>

                <!-- Section 1: Profil Toko, Tipe & Limit Plafon -->
                <div class="mb-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                    <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i data-lucide="info" class="w-3.5 h-3.5 text-amber-600"></i>
                        <span x-text="isDsEndUser ? '1. Profil Outlet DS (END-USER)' : '1. Profil Toko'"></span>
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div :class="isDsEndUser ? 'md:col-span-2' : ''">
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                <span x-text="isDsEndUser ? 'Nama DS / End-User' : 'Nama Toko / Outlet'"></span>
                                <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-stretch">
                                <span x-show="isDsEndUser" x-cloak
                                      class="inline-flex items-center px-3 rounded-l-xl bg-indigo-600 text-white text-xs font-mono font-extrabold tracking-wide select-none shrink-0">
                                    END-USER
                                </span>
                                <input type="text"
                                       name="name"
                                       required
                                       :placeholder="isDsEndUser ? 'Ketik nama DS, misal: BUDI SANTOSO' : ''"
                                       :class="isDsEndUser ? 'rounded-r-xl border-l-0 border-indigo-300 focus:ring-indigo-500/20' : 'rounded-xl border-slate-200 focus:ring-amber-500/20'"
                                       class="w-full text-xs font-semibold bg-white border px-3 py-2.5 focus:outline-none focus:ring-2">
                            </div>
                            <span x-show="isDsEndUser" x-cloak class="text-[10px] text-indigo-700 font-semibold block mt-1">
                                Otomatis tersimpan dengan awalan <strong>END-USER</strong> di depan nama yang Anda ketik.
                            </span>
                        </div>

                        {{-- Tipe Outlet di-hide dan default RETAIL sesuai permintaan user --}}
                        <input type="hidden" name="type" value="RETAIL">

                        <div x-show="isDsEndUser" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ID DigiPOS <span class="text-rose-500">*</span></label>
                            <input type="text"
                                   name="digipos_id"
                                   :disabled="!isDsEndUser"
                                   :required="isDsEndUser"
                                   placeholder="Masukkan ID DigiPOS DS..."
                                   class="w-full text-xs font-mono font-bold bg-white border border-indigo-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor RS / Chip Mkios Utama</label>
                            <input type="text" name="nomor_rs" :disabled="isDsEndUser" class="w-full text-xs font-mono font-bold bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Limit Plafon Piutang (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" name="credit_limit" value="10000000" min="0" step="1" :disabled="isDsEndUser" :required="!isDsEndUser" class="w-full text-xs font-mono font-bold bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                            <span class="text-[10px] text-slate-500 block mt-0.5">Batas maksimal piutang penjualan toko</span>
                        </div>
                    </div>

                    <!-- Hidden Default Konsinyasi -->
                    <input type="hidden" name="is_consignment" value="1">

                    <!-- Toggle Checkbox DigiPOS (khusus Outlet Reguler; untuk DS sudah aktif & input ID DigiPOS di atas) -->
                    <div x-show="!isDsEndUser" class="mt-4 pt-3.5 border-t border-slate-200/90">
                        <div class="p-3.5 rounded-xl border transition-all" :class="isDigipos ? 'bg-rose-50/50 border-rose-200' : 'bg-white border-slate-200'">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" name="is_digipos" value="1" x-model="isDigipos" :disabled="isDsEndUser" class="mt-0.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500 w-4 h-4 cursor-pointer">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-slate-900">Outlet DigiPOS Telkomsel</span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold" :class="isDigipos ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-slate-200 text-slate-600'" x-text="isDigipos ? 'DigiPOS Aktif' : 'Non-DigiPOS'"></span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Centang jika outlet memiliki akun DigiPOS resmi dari Telkomsel</p>
                                    
                                    <div x-show="isDigipos" x-cloak class="mt-2.5">
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">ID DigiPOS Toko</label>
                                        <input type="text" name="digipos_id" :disabled="isDsEndUser" class="w-full text-xs font-mono font-bold bg-white border border-rose-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-rose-500/20">
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Data Pemilik & Identitas Pajak (KTP & NPWP) -->
                <div x-show="!isDsEndUser" class="mb-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                    <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-indigo-600"></i>
                        <span>2. Identitas Pemilik & Pajak (KTP & NPWP)</span>
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik (Sesuai KTP)</label>
                            <input type="text" name="customer_pic" placeholder="" class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor KTP Pemilik</label>
                            <input type="text" name="customer_ktp" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor NPWP Toko / PIC</label>
                            <input type="text" name="npwp" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Sesuai NPWP</label>
                            <input type="text" name="alamat_npwp" placeholder="" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Wilayah Distribusi, Kontak & Alamat (Kelurahan di-hide) -->
                <div class="mb-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                    <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span x-text="isDsEndUser ? '2. Wilayah Operasional TAP' : '3. Wilayah Operasional, Jadwal PJP & Alamat'"></span>
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div :class="isDsEndUser ? 'md:col-span-2' : ''">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Wilayah TAP <span class="text-rose-500">*</span></label>
                            <select name="tap_id" required
                                    :class="isDsEndUser ? 'border-indigo-300 focus:ring-2 focus:ring-indigo-500/20' : 'border-slate-200'"
                                    class="w-full text-xs font-bold bg-white border rounded-xl px-3 py-2.5 focus:outline-none">
                                @if(count($taps) > 1)
                                    <option value="">-- Pilih Wilayah TAP --</option>
                                @endif
                                @foreach($taps as $tap)
                                    <option value="{{ $tap->id }}" {{ count($taps) === 1 ? 'selected' : '' }}>{{ $tap->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / WA Toko</label>
                            <input type="text" name="phone" placeholder="" class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>

                        <!-- Spinner Wilayah Berjenjang: Provinsi -> Kota/Kab -> Kecamatan -->
                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi</label>
                            <select name="provinsi_name" 
                                    x-model="createRegion.provinsi_name"
                                    @change="onCreateProvinsiChange()"
                                    class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20 cursor-pointer">
                                <option value="">-- Pilih Provinsi --</option>
                                <template x-for="p in masterProvinsi" :key="p.id">
                                    <option :value="p.name" x-text="p.name"></option>
                                </template>
                            </select>
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten</label>
                            <select name="kota_name" 
                                    x-model="createRegion.kota_name"
                                    @change="onCreateKotaChange()"
                                    :disabled="!createRegion.provinsi_name"
                                    class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20 cursor-pointer disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="">-- Pilih Kota / Kab --</option>
                                <template x-for="k in createKotaOptions" :key="k.id">
                                    <option :value="k.name" x-text="k.name"></option>
                                </template>
                            </select>
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                            <select name="kecamatan_name" 
                                    x-model="createRegion.kecamatan_name"
                                    :disabled="!createRegion.kota_name"
                                    class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20 cursor-pointer disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="">-- Pilih Kecamatan --</option>
                                <template x-for="c in createKecamatanOptions" :key="c.id">
                                    <option :value="c.name" x-text="c.name"></option>
                                </template>
                            </select>
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Toko</label>
                            <input type="text" name="address" placeholder="" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Latitude</label>
                            <input type="number" step="any" name="latitude" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>

                        <div x-show="!isDsEndUser">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Longitude</label>
                            <input type="number" step="any" name="longitude" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="createOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm transition-all">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan Data Toko</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ============================================== -->
        <!-- MODAL EDIT CUSTOMER                            -->
        <!-- ============================================== -->
        <template x-if="editModalOpen && editData">
            <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="editModalOpen = false">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto" @click.stop>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 sticky top-0 bg-white z-10">
                        <div>
                            <h3 class="font-bold text-slate-900 text-sm">Edit Data Toko [<span x-text="editData.code"></span>]</h3>
                            <p class="text-[11px] text-slate-400">Perbarui rincian profil outlet, status DigiPOS, NPWP, dan plafon kredit</p>
                        </div>
                        <button @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                    </div>

                    <form :action="'/master/customers/update/' + editData.id" method="POST">
                        @csrf
                        <div class="space-y-4 mb-5">
                            <!-- Section Profil & Plafon -->
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                                <h4 class="text-xs font-bold text-slate-800 mb-3 flex items-center gap-1.5">
                                    <i data-lucide="store" class="w-3.5 h-3.5 text-amber-600"></i>
                                    <span>Profil Toko & Status Kerjasama</span>
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Toko / Outlet <span class="text-rose-500">*</span></label>
                                        <input type="text" name="name" x-model="editData.name" required class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Outlet</label>
                                        <select name="type" x-model="editData.type" class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                                            <option value="RETAIL">RETAIL (Outlet Konter)</option>
                                            <option value="GROSIR">GROSIR (Sub Dealer)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor RS / Chip Mkios Utama</label>
                                        <input type="text" name="nomor_rs" x-model="editData.nomor_rs" class="w-full text-xs font-mono font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Limit Plafon Piutang (Rp)</label>
                                        <input type="number" name="credit_limit" x-model.number="editData.credit_limit" min="0" step="1" class="w-full text-xs font-mono font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 focus:outline-none">
                                    </div>
                                </div>

                                <!-- Info Live Sisa Limit + Kalkulator Tambah Cepat -->
                                <div class="mb-3 p-3 rounded-xl bg-amber-50/70 border border-amber-200/90 text-xs space-y-2" x-data="{ addAmount: '' }">
                                    <div class="grid grid-cols-3 gap-2">
                                        <div>
                                            <span class="text-[10px] font-semibold text-slate-500 block">Piutang + SO Terpakai</span>
                                            <span class="font-mono font-extrabold text-rose-700" x-text="'Rp ' + Number(editData.used_limit || 0).toLocaleString('id-ID')"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-semibold text-slate-500 block">Sisa Limit Saat Ini</span>
                                            <span class="font-mono font-extrabold text-slate-700" x-text="'Rp ' + Number(editData.remaining_limit || 0).toLocaleString('id-ID')"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-semibold text-slate-500 block">Estimasi Sisa Limit Baru</span>
                                            <span class="font-mono font-extrabold"
                                                  :class="((Number(editData.credit_limit) || 0) - (Number(editData.used_limit) || 0)) > 0 ? 'text-emerald-700' : 'text-rose-600'"
                                                  x-text="'Rp ' + Math.max(0, (Number(editData.credit_limit) || 0) - (Number(editData.used_limit) || 0)).toLocaleString('id-ID')"></span>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-t border-amber-200/70 flex items-center gap-2">
                                        <span class="text-[10.5px] font-bold text-amber-900 shrink-0">Tambah Cepat:</span>
                                        <input type="number"
                                               x-model.number="addAmount"
                                               min="0"
                                               step="1"
                                               placeholder="Misal: 5000000"
                                               class="flex-1 text-xs font-mono font-bold bg-white border border-amber-300 rounded-lg px-2.5 py-1 focus:outline-none">
                                        <button type="button"
                                                @click="if ((Number(addAmount) || 0) > 0) { editData.credit_limit = (Number(editData.credit_limit) || 0) + Number(addAmount); addAmount = ''; }"
                                                class="px-3 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold cursor-pointer shrink-0">
                                            + Tambahkan ke Plafon
                                        </button>
                                    </div>
                                </div>

                                <!-- Hidden Default Konsinyasi -->
                                <input type="hidden" name="is_consignment" value="1">

                                <!-- Toggle Checkbox DigiPOS Edit -->
                                <div class="pt-3 border-t border-slate-200">
                                    <div class="p-3 rounded-xl border transition-all" :class="editData.is_digipos ? 'bg-rose-50/50 border-rose-200' : 'bg-white border-slate-200'">
                                        <label class="flex items-start gap-2.5 cursor-pointer">
                                            <input type="checkbox" name="is_digipos" value="1" x-model="editData.is_digipos" class="mt-0.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500 w-4 h-4 cursor-pointer">
                                            <div class="flex-1">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-xs font-bold text-slate-900">Outlet DigiPOS</span>
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold" :class="editData.is_digipos ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-600'" x-text="editData.is_digipos ? 'DigiPOS Aktif' : 'Non-DigiPOS'"></span>
                                                </div>
                                                <div x-show="editData.is_digipos" class="mt-2">
                                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">ID DigiPOS Toko</label>
                                                    <input type="text" name="digipos_id" x-model="editData.digipos_id" class="w-full text-xs font-mono font-bold bg-white border border-rose-300 rounded-lg px-2.5 py-1.5 focus:outline-none">
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Section Pajak (NPWP) & Pemilik -->
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                                <h4 class="text-xs font-bold text-slate-800 mb-3 flex items-center gap-1.5">
                                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-indigo-600"></i>
                                    <span>Identitas Pemilik & Pajak (KTP & NPWP)</span>
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik (Sesuai KTP)</label>
                                        <input type="text" name="customer_pic" x-model="editData.customer_pic" placeholder="" class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">No. KTP Pemilik</label>
                                        <input type="text" name="customer_ktp" x-model="editData.customer_ktp" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor NPWP Toko / PIC</label>
                                        <input type="text" name="npwp" x-model="editData.npwp" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Sesuai NPWP</label>
                                        <input type="text" name="alamat_npwp" x-model="editData.alamat_npwp" placeholder="" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                </div>
                            </div>

                            <!-- Section Operasional & Wilayah (Kelurahan di-hide) -->
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                                <h4 class="text-xs font-bold text-slate-800 mb-3 flex items-center gap-1.5">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-emerald-600"></i>
                                    <span>Operasional, Wilayah & Alamat</span>
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Wilayah TAP <span class="text-rose-500">*</span></label>
                                        <select name="tap_id" x-model="editData.tap_id" class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2">
                                            @foreach($taps as $tap)
                                                <option value="{{ $tap->id }}">{{ $tap->name }}</option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="sales_id" :value="editData.sales_id">
                                        <input type="hidden" name="hari_pjp" :value="editData.hari_pjp">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi</label>
                                        <select name="provinsi_name" 
                                                x-model="editData.provinsi_name"
                                                @change="onEditProvinsiChange()"
                                                class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2 cursor-pointer">
                                            <option value="">-- Pilih Provinsi --</option>
                                            <template x-for="p in masterProvinsi" :key="p.id">
                                                <option :value="p.name" x-text="p.name" :selected="editData && editData.provinsi_name === p.name"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten</label>
                                        <select name="kota_name" 
                                                x-model="editData.kota_name"
                                                @change="onEditKotaChange()"
                                                :disabled="!editData || !editData.provinsi_name"
                                                class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2 cursor-pointer disabled:bg-slate-100 disabled:text-slate-400">
                                            <option value="">-- Pilih Kota / Kab --</option>
                                            <template x-for="k in editKotaOptions" :key="k.id">
                                                <option :value="k.name" x-text="k.name" :selected="editData && editData.kota_name === k.name"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                                        <select name="kecamatan_name" 
                                                x-model="editData.kecamatan_name"
                                                :disabled="!editData || !editData.kota_name"
                                                class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2 cursor-pointer disabled:bg-slate-100 disabled:text-slate-400">
                                            <option value="">-- Pilih Kecamatan --</option>
                                            <template x-for="c in editKecamatanOptions" :key="c.id">
                                                <option :value="c.name" x-text="c.name" :selected="editData && editData.kecamatan_name === c.name"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / WA</label>
                                        <input type="text" name="phone" x-model="editData.phone" class="w-full text-xs font-medium bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap</label>
                                        <input type="text" name="address" x-model="editData.address" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Keaktifan</label>
                                        <select name="status" x-model="editData.status" class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2">
                                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Latitude</label>
                                        <input type="number" step="any" name="latitude" x-model="editData.latitude" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Longitude</label>
                                        <input type="number" step="any" name="longitude" x-model="editData.longitude" placeholder="" class="w-full text-xs font-mono bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
                                <i data-lucide="check" class="w-4 h-4"></i>
                                <span>Perbarui Toko</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ============================================== -->
        <!-- FILTER WILAYAH, TIPE & PENCARIAN (REUSABLE UI) -->
        <!-- ============================================== -->
        <x-filter-territory
            tab="customers"
            :server-side="true"
            :action="route('master.customers')"
            :show-area="true"
            :show-cluster="true"
            :show-tap="true"
            :show-type="true"
            type-mode="customer"
            :show-search="false"
            :areas="$areas"
            :clusters="$clusters"
            :taps="$taps"
            :customers-count="$customers->count()"
            :total-count="$customers->total()" />

        <!-- ============================================== -->
        <!-- TABEL MASTER TOKO                              -->
        <!-- ============================================== -->
        <div class="relative bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Loading Overlay saat pindah page / filter / search -->
            <div x-show="isLoadingCustomers" x-cloak
                 class="absolute inset-0 z-20 bg-white/80 backdrop-blur-[1px] flex flex-col items-center justify-center gap-2.5">
                <div class="w-8 h-8 border-4 border-amber-500 border-t-transparent rounded-full animate-spin"></div>
                <span class="text-xs font-bold text-slate-700">Memuat data toko &amp; outlet...</span>
            </div>
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold text-slate-800">Daftar Toko &amp; Outlet Pelanggan</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] bg-slate-200 text-slate-700 font-mono font-bold">{{ number_format($customers->total()) }} Toko</span>
                </div>

                <!-- Kotak Search Konsisten Pojok Kanan Atas Tabel (Server-Side) -->
                <form method="GET" action="{{ route('master.customers') }}" @submit="isLoadingCustomers = true" data-no-loading class="flex items-center gap-1.5 w-full sm:w-auto">
                    @foreach(['area_id', 'cluster_id', 'tap_id', 'type', 'per_page'] as $keepKey)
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
                               value="{{ request('search', '') }}"
                               placeholder="Cari nama, kode, DigiPOS, RS, PIC..."
                               class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-3 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none transition-all">
                    </div>
                    <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer shrink-0">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-emerald-400"></i>
                        <span>Cari</span>
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Kode Toko</th>
                            <th class="py-3 px-4">Nama Toko & PIC</th>
                            <th class="py-3 px-4">ID DigiPOS & No. RS</th>
                            <th class="py-3 px-4">Wilayah TAP / Area</th>
                            <th class="py-3 px-4 text-center">Tipe Outlet</th>
                            <th class="py-3 px-4 text-right">Limit Kredit</th>
                            <th class="py-3 px-4 text-right">Sisa Piutang (AR)</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($customers as $c)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-amber-900">
                                    {{ $c->code }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="font-extrabold text-slate-900 block text-xs">{{ $c->name }}</span>
                                    @if($c->customer_pic)
                                        <span class="text-[11px] text-slate-600 block">
                                            <strong class="text-slate-700">PIC:</strong> {{ $c->customer_pic }}
                                            @if($c->customer_ktp)
                                                <span class="text-slate-400 font-mono text-[10px]">({{ $c->customer_ktp }})</span>
                                            @endif
                                        </span>
                                    @endif
                                    @if($c->npwp)
                                        <span class="text-[10px] text-slate-500 font-mono block mt-0.5">
                                            <strong class="text-slate-600">NPWP:</strong> {{ $c->npwp }}
                                        </span>
                                    @endif
                                    <span class="text-[11px] text-slate-400 block truncate max-w-xs mt-0.5">{{ $c->address }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-xs">
                                    @if($c->is_digipos)
                                        <div class="flex items-center gap-1.5 text-slate-900 font-bold font-mono">
                                            <i data-lucide="smartphone" class="w-3.5 h-3.5 text-rose-500 shrink-0"></i>
                                            <span>{{ $c->digipos_id ?? '-' }}</span>
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200">DigiPOS</span>
                                        </div>
                                    @else
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">Non-DigiPOS</span>
                                        </div>
                                    @endif
                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                        <span class="font-mono text-[11px] font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded border border-slate-200" title="Nomor RS Utama Toko">
                                            RS: {{ $c->primary_rs_number }}
                                        </span>
                                        @if(($c->total_rs_count ?? 0) > 1)
                                            <button type="button" 
                                                    @click.stop="openRsModalById({{ $c->id }})"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition-all cursor-pointer"
                                                    title="Toko ini memiliki {{ $c->total_rs_count }} chip RS. Klik untuk kelola multi chip.">
                                                <i data-lucide="layers" class="w-3 h-3"></i>
                                                <span>+{{ $c->total_rs_count - 1 }} RS</span>
                                            </button>
                                        @else
                                            <button type="button" 
                                                    @click.stop="openRsModalById({{ $c->id }})"
                                                    class="text-slate-400 hover:text-indigo-600 p-0.5 transition cursor-pointer"
                                                    title="Tambah / Kelola Nomor RS Toko">
                                                <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="font-semibold text-slate-800 block">{{ $c->tap_name }}</span>
                                    @if($c->kecamatan_name || $c->kota_name)
                                        <span class="text-[11px] text-slate-400 block truncate max-w-xs">
                                            {{ $c->kecamatan_name ? 'Kec. ' . $c->kecamatan_name : '' }}{{ $c->kecamatan_name && $c->kota_name ? ', ' : '' }}{{ $c->kota_name }}
                                        </span>
                                    @endif
                                    @if($c->latitude && $c->longitude)
                                        <a href="https://maps.google.com/?q={{ $c->latitude }},{{ $c->longitude }}" target="_blank" class="inline-flex items-center gap-1 text-[10px] font-mono text-indigo-600 hover:underline mt-0.5">
                                             <i data-lucide="map-pin" class="w-3 h-3"></i>
                                            <span>{{ number_format($c->latitude, 5) }}, {{ number_format($c->longitude, 5) }}</span>
                                        </a>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold 
                                        {{ $c->type === 'GROSIR' ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-blue-100 text-blue-700 border border-blue-200' }}">
                                        {{ $c->type }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono">
                                    <span class="font-bold text-slate-800 block">Rp {{ number_format($c->credit_limit, 0, ',', '.') }}</span>
                                    <span class="text-[10.5px] font-extrabold block mt-0.5 {{ ($c->remaining_limit ?? 0) > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        Sisa: Rp {{ number_format($c->remaining_limit ?? 0, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    @if($c->unpaid_ar_amount > 0)
                                        <span class="font-mono font-extrabold text-rose-600 block">
                                            Rp {{ number_format($c->unpaid_ar_amount, 0, ',', '.') }}
                                        </span>
                                        <span class="text-[10px] text-slate-400 block">{{ $c->unpaid_ar_count }} Faktur</span>
                                    @else
                                        <span class="text-emerald-700 font-bold text-[11px]">Lunas (Rp 0)</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <x-master-status-toggle entity="customers" :id="$c->id" :name="$c->name" :active="$c->status === 'ACTIVE'" />
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @can('master.edit')
                                    <button type="button" 
                                            @click.stop="openEditModalById({{ $c->id }})" 
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition-all cursor-pointer">
                                        Edit
                                    </button>
                                    @else
                                    <span class="text-[10px] text-slate-400">-</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-10 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center gap-1.5">
                                        <i data-lucide="store" class="w-7 h-7 text-slate-300"></i>
                                        <span class="text-xs font-semibold">Tidak ada data outlet yang sesuai dengan filter atau pencarian.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Server-Side Pagination Bar -->
            <div class="p-4 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <div class="flex items-center gap-3">
                    <div>
                        Menampilkan <strong class="text-slate-800">{{ number_format($customers->firstItem() ?? 0) }}</strong> - <strong class="text-slate-800">{{ number_format($customers->lastItem() ?? 0) }}</strong> dari <strong class="text-slate-800">{{ number_format($customers->total()) }}</strong> data Toko
                    </div>
                    <span class="text-slate-300">|</span>
                    <label class="flex items-center gap-1.5 text-xs">
                        <span>Baris:</span>
                        <select x-model="perPage" @change="submitFilterForm()" class="border border-slate-200 rounded-lg px-2 py-1 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-1 focus:ring-amber-500 cursor-pointer">
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                </div>

                @if($customers->hasPages())
                    @php
                        $current = $customers->currentPage();
                        $last = $customers->lastPage();
                        $pages = [];
                        if ($last <= 7) {
                            $pages = range(1, $last);
                        } elseif ($current <= 4) {
                            $pages = [1, 2, 3, 4, 5, '...', $last];
                        } elseif ($current >= $last - 3) {
                            $pages = [1, '...', $last - 4, $last - 3, $last - 2, $last - 1, $last];
                        } else {
                            $pages = [1, '...', $current - 1, $current, $current + 1, '...', $last];
                        }
                    @endphp
                    <div class="flex items-center gap-1">
                        @if($customers->onFirstPage())
                            <span class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-400 opacity-50 cursor-not-allowed text-xs font-bold flex items-center gap-1">
                                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                                <span>Prev</span>
                            </span>
                        @else
                            <a href="{{ $customers->previousPageUrl() }}" @click="isLoadingCustomers = true" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 text-xs font-bold transition-all flex items-center gap-1">
                                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                                <span>Prev</span>
                            </a>
                        @endif

                        @foreach($pages as $p)
                            @if($p === '...')
                                <span class="min-w-[30px] h-7 px-1.5 flex items-center justify-center text-xs text-slate-400 cursor-default">...</span>
                            @elseif($p === $current)
                                <span class="min-w-[30px] h-7 px-1.5 rounded-lg border border-amber-600 bg-amber-600 text-white font-extrabold text-xs flex items-center justify-center shadow-xs">{{ $p }}</span>
                            @else
                                <a href="{{ $customers->url($p) }}" @click="isLoadingCustomers = true" class="min-w-[30px] h-7 px-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-100 font-semibold text-xs flex items-center justify-center transition-all">{{ $p }}</a>
                            @endif
                        @endforeach

                        @if($customers->hasMorePages())
                            <a href="{{ $customers->nextPageUrl() }}" @click="isLoadingCustomers = true" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 text-xs font-bold transition-all flex items-center gap-1">
                                <span>Next</span>
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                            </a>
                        @else
                            <span class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-400 opacity-50 cursor-not-allowed text-xs font-bold flex items-center gap-1">
                                <span>Next</span>
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        </div><!-- End Tab 1: customers -->

        <!-- ============================================== -->
        <!-- TAB 2: PENGAJUAN OUTLET BARU DARI MOBILE       -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'requests'" x-cloak class="space-y-4">
            <!-- Filter Bar Client-Side -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold">
                    <button type="button" @click="reqStatusFilter = 'PENDING'"
                            :class="reqStatusFilter === 'PENDING' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl transition cursor-pointer">
                        Pending (<span x-text="reqCounts.pending"></span>)
                    </button>
                    <button type="button" @click="reqStatusFilter = 'APPROVED'"
                            :class="reqStatusFilter === 'APPROVED' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl transition cursor-pointer">
                        Disetujui (<span x-text="reqCounts.approved"></span>)
                    </button>
                    <button type="button" @click="reqStatusFilter = 'REJECTED'"
                            :class="reqStatusFilter === 'REJECTED' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl transition cursor-pointer">
                        Ditolak (<span x-text="reqCounts.rejected"></span>)
                    </button>
                    <button type="button" @click="reqStatusFilter = 'ALL'"
                            :class="reqStatusFilter === 'ALL' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl transition cursor-pointer">
                        Semua (<span x-text="allRequests.length"></span>)
                    </button>
                </div>

                <x-search-input model="reqSearch" placeholder="Cari nama outlet, kode ORQ, sales, TAP..." width="w-full sm:w-72" />
            </div>

            <!-- Tabel Pengajuan -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-3 px-4 font-bold">Kode &amp; Outlet</th>
                                <th class="py-3 px-4 font-bold">PIC &amp; Kontak</th>
                                <th class="py-3 px-4 font-bold">Sales &amp; TAP</th>
                                <th class="py-3 px-4 font-bold">Wilayah &amp; Lokasi</th>
                                <th class="py-3 px-4 font-bold text-center">Status</th>
                                <th class="py-3 px-4 font-bold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="r in filteredRequests" :key="'oreq-' + r.id">
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-4 align-top">
                                        <div class="font-mono text-[10px] font-bold text-indigo-700" x-text="r.request_code"></div>
                                        <div class="font-extrabold text-slate-900 text-xs mt-0.5" x-text="r.name"></div>
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            <template x-if="r.is_digipos">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200"
                                                      x-text="'DigiPOS: ' + (r.digipos_id || '-')"></span>
                                            </template>
                                            <template x-if="!r.is_digipos">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-500">Non-DigiPOS</span>
                                            </template>
                                            <template x-if="r.nomor_rs">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-50 text-amber-800 border border-amber-200"
                                                      x-text="'RS: ' + r.nomor_rs"></span>
                                            </template>
                                            <template x-if="r.hari_pjp">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"
                                                      x-text="'Usulan PJP: ' + r.hari_pjp"></span>
                                            </template>
                                        </div>
                                        <template x-if="r.approved_customer_code">
                                            <div class="mt-1 text-[10px] font-mono font-bold text-emerald-700"
                                                 x-text="'Kode Resmi: ' + r.approved_customer_code"></div>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4 align-top">
                                        <div class="font-bold text-slate-800" x-text="r.customer_pic"></div>
                                        <div class="font-mono text-[11px] text-slate-600 mt-0.5" x-text="r.phone"></div>
                                        <template x-if="r.customer_ktp">
                                            <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'KTP: ' + r.customer_ktp"></div>
                                        </template>
                                        <template x-if="r.npwp">
                                            <div class="text-[10px] text-slate-400 font-mono" x-text="'NPWP: ' + r.npwp"></div>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4 align-top">
                                        <div class="font-bold text-slate-900" x-text="r.sales_name || '-'"></div>
                                        <div class="text-[10px] font-mono text-slate-500" x-text="r.sales_code || ''"></div>
                                        <span class="mt-1 inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100"
                                              x-text="r.tap_name || '-'"></span>
                                        <div class="text-[10px] text-slate-400 mt-1" x-text="formatDateShort(r.created_at)"></div>
                                    </td>
                                    <td class="py-3.5 px-4 align-top max-w-xs">
                                        <div class="font-semibold text-slate-800"
                                             x-text="'Kec. ' + (r.kecamatan_name || '-') + ', ' + (r.kota_name || '-')"></div>
                                        <div class="text-[10px] text-slate-500" x-text="r.provinsi_name || ''"></div>
                                        <div class="text-[11px] text-slate-600 mt-0.5 line-clamp-2" x-text="r.address"></div>
                                        <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                            <button type="button"
                                                    @click="openMapPreview(r)"
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-bold cursor-pointer">
                                                <i data-lucide="map-pin" class="w-3 h-3"></i>
                                                <span>Lihat Peta</span>
                                            </button>
                                            <span class="text-[10px] font-mono text-slate-400"
                                                  x-text="Number(r.latitude).toFixed(5) + ', ' + Number(r.longitude).toFixed(5)"></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 align-top text-center">
                                        <template x-if="r.status === 'PENDING'">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">PENDING</span>
                                        </template>
                                        <template x-if="r.status === 'APPROVED'">
                                            <div>
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">DISETUJUI</span>
                                                <div class="text-[10px] text-slate-500 mt-1" x-text="'Oleh: ' + (r.reviewed_by_name || '-')"></div>
                                                <template x-if="r.approved_hari_pjp">
                                                    <div class="text-[10px] font-bold text-amber-700" x-text="'PJP: ' + r.approved_hari_pjp"></div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="r.status === 'REJECTED'">
                                            <div>
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">DITOLAK</span>
                                                <div class="text-[10px] text-rose-600 mt-1 max-w-[160px] mx-auto" x-text="r.rejection_reason || '-'"></div>
                                            </div>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4 align-top text-center">
                                        @can('master.customers.approve')
                                        <template x-if="r.status === 'PENDING'">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <button type="button"
                                                        @click="openApproveModal(r)"
                                                        class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] cursor-pointer transition inline-flex items-center gap-1">
                                                    <span>Review &amp; Setujui</span>
                                                </button>
                                                <button type="button"
                                                        @click="openRejectModal(r)"
                                                        class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] cursor-pointer transition">
                                                    Tolak
                                                </button>
                                            </div>
                                        </template>
                                        <template x-if="r.status !== 'PENDING'">
                                            <button type="button"
                                                    @click="openApproveModal(r)"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] cursor-pointer transition">
                                                Lihat Detail
                                            </button>
                                        </template>
                                        @else
                                        <button type="button"
                                                @click="openApproveModal(r)"
                                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] cursor-pointer transition">
                                            Lihat Detail
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                            </template>
                            <template x-if="filteredRequests.length === 0">
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-xs text-slate-400 italic">
                                        Tidak ada data pengajuan outlet pada filter ini.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL PREVIEW PETA (OPENSTREETMAP / LEAFLET GRATIS) -->
        <template x-if="mapModalOpen && mapTarget">
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="closeMapPreview()">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-5 shadow-2xl" @click.stop>
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-sm" x-text="'Lokasi Outlet: ' + mapTarget.name"></h3>
                            <p class="text-[11px] text-slate-500 mt-0.5" x-text="mapTarget.address"></p>
                        </div>
                        <button type="button" @click="closeMapPreview()" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                    <div id="outletRequestLeafletMap" class="w-full h-72 rounded-xl border border-slate-200 overflow-hidden bg-slate-100"></div>
                    <div class="mt-3 flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono text-slate-600" x-text="'Lat: ' + mapTarget.latitude + ' • Lng: ' + mapTarget.longitude"></span>
                        <a :href="'https://maps.google.com/?q=' + mapTarget.latitude + ',' + mapTarget.longitude"
                           target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold border border-indigo-200">
                            Buka di Google Maps
                        </a>
                    </div>
                </div>
            </div>
        </template>

        <!-- MODAL REVIEW & APPROVE PENGAJUAN OUTLET -->
        <template x-if="approveModalOpen && approveTarget">
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" @click.self="approveModalOpen = false">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full shadow-2xl overflow-hidden max-h-[92vh] flex flex-col" @click.stop>
                    <!-- Header -->
                    <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 flex items-start justify-between gap-3 shrink-0">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-extrabold text-slate-900 text-sm" x-text="approveTarget.status === 'PENDING' ? 'Review & Persetujuan Pengajuan Outlet' : 'Detail Pengajuan Outlet'"></h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border"
                                      :class="approveTarget.status === 'PENDING' ? 'bg-amber-100 text-amber-800 border-amber-200' : (approveTarget.status === 'APPROVED' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-rose-100 text-rose-800 border-rose-200')"
                                      x-text="approveTarget.status"></span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                <span class="font-mono font-bold text-indigo-700" x-text="approveTarget.request_code"></span>
                                • Diajukan oleh <strong class="text-slate-700" x-text="approveTarget.sales_name || '-'"></strong>
                                (<span x-text="approveTarget.tap_name || '-'"></span>)
                                • <span x-text="formatDateShort(approveTarget.created_at)"></span>
                            </p>
                        </div>
                        <button type="button" @click="approveModalOpen = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <!-- Scrollable Body -->
                    <div class="p-5 overflow-y-auto space-y-4 text-xs">
                        <!-- Checklist Kelengkapan Data -->
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wider">Checklist Kelengkapan Data Sales</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-800"
                                      x-text="getReviewChecklist(approveTarget).filter(i => i.ok).length + ' / ' + getReviewChecklist(approveTarget).length + ' Terisi'"></span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                                <template x-for="chk in getReviewChecklist(approveTarget)" :key="chk.label">
                                    <div class="px-2.5 py-1.5 rounded-lg border flex items-center gap-1.5 text-[11px] font-bold"
                                         :class="chk.ok ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50/70 text-amber-800 border-amber-200'">
                                        <span class="font-extrabold" x-text="chk.ok ? '✓' : '–'"></span>
                                        <span class="truncate" x-text="chk.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Blok 1 & 2: Profil Toko + Identitas Pemilik -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2">
                                <div class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-1.5">1. Profil Toko</div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">Nama Outlet</span>
                                    <span class="col-span-2 font-extrabold text-slate-900" x-text="approveTarget.name || '-'"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">Status DigiPOS</span>
                                    <span class="col-span-2 font-bold" :class="approveTarget.is_digipos ? 'text-rose-700' : 'text-slate-500'"
                                          x-text="approveTarget.is_digipos ? ('DigiPOS • ' + (approveTarget.digipos_id || '-')) : 'Non-DigiPOS'"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">Nomor RS</span>
                                    <span class="col-span-2 font-mono font-bold text-slate-800" x-text="approveTarget.nomor_rs || '-'"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">Usulan PJP</span>
                                    <span class="col-span-2">
                                        <template x-if="approveTarget.hari_pjp">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-indigo-100 text-indigo-800" x-text="approveTarget.hari_pjp"></span>
                                        </template>
                                        <template x-if="!approveTarget.hari_pjp">
                                            <span class="text-slate-400 italic">Tidak diisi sales</span>
                                        </template>
                                    </span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">Catatan Sales</span>
                                    <span class="col-span-2 text-slate-700" x-text="approveTarget.notes || '-'"></span>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2">
                                <div class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-1.5">2. Identitas Pemilik &amp; Pajak</div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">Nama Pemilik</span>
                                    <span class="col-span-2 font-bold text-slate-900" x-text="approveTarget.customer_pic || '-'"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">No. HP / WA</span>
                                    <span class="col-span-2 font-mono font-bold text-slate-800" x-text="approveTarget.phone || '-'"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">No. KTP (NIK)</span>
                                    <span class="col-span-2 font-mono text-slate-700" x-text="approveTarget.customer_ktp || '-'"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">No. NPWP</span>
                                    <span class="col-span-2 font-mono text-slate-700" x-text="approveTarget.npwp || '-'"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    <span class="text-slate-500">Alamat NPWP</span>
                                    <span class="col-span-2 text-slate-700" x-text="approveTarget.alamat_npwp || '-'"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Blok 3: Wilayah & Alamat + GPS -->
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                <span class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wider">3. Wilayah, Alamat &amp; Titik Lokasi GPS</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="openMapPreview(approveTarget)"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-bold cursor-pointer">
                                        Lihat Peta
                                    </button>
                                    <a :href="'https://maps.google.com/?q=' + approveTarget.latitude + ',' + approveTarget.longitude"
                                       target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                        Google Maps
                                    </a>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Provinsi</span>
                                    <span class="font-bold text-slate-800" x-text="approveTarget.provinsi_name || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Kota / Kabupaten</span>
                                    <span class="font-bold text-slate-800" x-text="approveTarget.kota_name || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Kecamatan</span>
                                    <span class="font-bold text-slate-800" x-text="approveTarget.kecamatan_name || '-'"></span>
                                </div>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 block">Alamat Lengkap</span>
                                <span class="font-semibold text-slate-800" x-text="approveTarget.address || '-'"></span>
                            </div>
                            <div class="text-[10px] font-mono text-slate-500"
                                 x-text="'Koordinat: ' + Number(approveTarget.latitude || 0).toFixed(6) + ', ' + Number(approveTarget.longitude || 0).toFixed(6)"></div>
                        </div>

                        <!-- Panel Keputusan PIC (Hanya saat PENDING dan punya permission approve) -->
                        @can('master.customers.approve')
                        <template x-if="approveTarget.status === 'PENDING'">
                            <form :action="'/master/customers/requests/' + approveTarget.id + '/approve'" method="POST"
                                  class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-3.5">
                                @csrf
                                <div class="text-[11px] font-extrabold text-emerald-900 uppercase tracking-wider">Keputusan &amp; Pengaturan Persetujuan PIC</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Limit Plafon Piutang (Rp)</label>
                                        <input type="number" name="credit_limit" value="10000000" min="0" step="1"
                                               class="w-full text-xs font-mono font-bold bg-white border border-emerald-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Hari Kunjungan PJP (Opsional)</label>
                                        <select name="hari_pjp" x-model="approveHariPjp"
                                                class="w-full text-xs font-bold bg-white border border-emerald-300 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                                            <option value="">-- Belum Ditentukan (Atur nanti di Master PJP) --</option>
                                            <option value="SENIN">SENIN</option>
                                            <option value="SELASA">SELASA</option>
                                            <option value="RABU">RABU</option>
                                            <option value="KAMIS">KAMIS</option>
                                            <option value="JUMAT">JUMAT</option>
                                            <option value="SABTU">SABTU</option>
                                            <option value="MINGGU">MINGGU</option>
                                        </select>
                                        <p class="text-[10px] text-emerald-800 mt-1"
                                           x-text="approveTarget.hari_pjp ? ('Otomatis terisi sesuai usulan sales (' + approveTarget.hari_pjp + '), bisa diubah PIC jika perlu.') : 'Sales tidak memilih hari kunjungan; PIC dapat menentukan di sini atau nanti di Master PJP.'"></p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-emerald-200/80">
                                    <button type="button"
                                            @click="const t = approveTarget; approveModalOpen = false; openRejectModal(t);"
                                            class="px-4 py-2 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold rounded-xl text-xs cursor-pointer transition">
                                        Data Salah / Tolak Pengajuan
                                    </button>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="approveModalOpen = false" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">Batal</button>
                                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold rounded-xl text-xs cursor-pointer shadow-xs">
                                            Setujui &amp; Aktifkan Outlet
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </template>
                        @endcan

                        <!-- Info Hasil Keputusan (Jika sudah APPROVED / REJECTED) -->
                        <template x-if="approveTarget.status !== 'PENDING'">
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                <div class="text-[11px] text-slate-600">
                                    <span x-show="approveTarget.status === 'APPROVED'" x-text="'Disetujui oleh ' + (approveTarget.reviewed_by_name || '-') + (approveTarget.approved_hari_pjp ? ' • PJP: ' + approveTarget.approved_hari_pjp : '')"></span>
                                    <span x-show="approveTarget.status === 'REJECTED'" class="text-rose-700 font-semibold" x-text="'Ditolak: ' + (approveTarget.rejection_reason || '-')"></span>
                                </div>
                                <button type="button" @click="approveModalOpen = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">Tutup</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- MODAL TOLAK PENGAJUAN OUTLET -->
        <template x-if="rejectModalOpen && rejectTarget">
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="rejectModalOpen = false">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-2xl" @click.stop>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <div>
                            <h3 class="font-extrabold text-rose-700 text-sm">Tolak Pengajuan Outlet</h3>
                            <p class="text-[11px] text-slate-500" x-text="rejectTarget.request_code + ' • ' + rejectTarget.name"></p>
                        </div>
                        <button type="button" @click="rejectModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                    <form :action="'/master/customers/requests/' + rejectTarget.id + '/reject'" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                            <textarea name="rejection_reason" rows="3" required placeholder="Contoh: Outlet sudah terdaftar sebelumnya / titik lokasi tidak sesuai"
                                      class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:outline-none"></textarea>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs cursor-pointer">Tolak Pengajuan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ============================================== -->
        <!-- MODAL KELOLA MULTI NOMOR RS CUSTOMER           -->
        <!-- ============================================== -->
        <template x-if="rsModalOpen && rsCustomer">
            <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="rsModalOpen = false">
                <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto" @click.stop>
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-rose-500 to-red-600 text-white flex items-center justify-center font-bold shadow-sm">
                                <i data-lucide="smartphone" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-extrabold text-slate-900 text-sm" x-text="rsCustomer.name"></h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-100 text-amber-800" x-text="rsCustomer.code"></span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    DigiPOS ID: <span class="font-mono font-bold text-slate-700" x-text="rsCustomer.digipos_id || '-'"></span> • Manajemen Multi Nomor Chip RS
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="rsModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold p-1">
                            &times;
                        </button>
                    </div>

                    <!-- List Nomor RS Saat Ini -->
                    <div class="mb-6">
                        <div class="flex items-center justify-between mb-2.5">
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                <i data-lucide="list" class="w-3.5 h-3.5 text-indigo-500"></i>
                                <span>Daftar Nomor Chip RS Terdaftar</span>
                            </h4>
                            <span class="text-[11px] font-mono text-slate-400" x-text="rsList.length + ' Chip RS Terdata'"></span>
                        </div>

                        <!-- Loading State -->
                        <div x-show="rsLoading" class="py-6 text-center text-xs text-slate-400 flex items-center justify-center gap-2">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin text-indigo-500"></i>
                            <span>Memuat data chip RS...</span>
                        </div>

                        <!-- Table Chip RS -->
                        <div x-show="!rsLoading" class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50/30">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-600 font-bold border-b border-slate-200 text-[10px] uppercase">
                                    <tr>
                                        <th class="py-2.5 px-3">Nomor RS / Chip</th>
                                        <th class="py-2.5 px-3">Nama / Label Chip</th>
                                        <th class="py-2.5 px-3 text-center">Tipe Transaksi</th>
                                        <th class="py-2.5 px-3 text-center">Utama (Primary)</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-center w-16">Hapus</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/70 font-medium">
                                    <template x-for="(rs, idx) in rsList" :key="rs.id">
                                        <tr class="hover:bg-white transition-colors">
                                            <td class="py-3 px-3 font-mono font-extrabold text-slate-900">
                                                <span x-text="rs.rs_number"></span>
                                            </td>
                                            <td class="py-3 px-3 text-slate-700">
                                                <span class="font-bold block" x-text="rs.rs_name || 'Chip #' + (idx+1)"></span>
                                                <span class="text-[10px] text-slate-400" x-text="rs.notes || '-'"></span>
                                            </td>
                                            <td class="py-3 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-200/70 text-slate-700" x-text="rs.chip_type"></span>
                                            </td>
                                            <td class="py-3 px-3 text-center">
                                                <template x-if="rs.is_primary">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 inline-flex items-center gap-1">
                                                        <i data-lucide="star" class="w-3 h-3 text-amber-600 fill-amber-500"></i>
                                                        <span>RS UTAMA</span>
                                                    </span>
                                                </template>
                                                <template x-if="!rs.is_primary">
                                                    @can('master.edit')
                                                    <button type="button" 
                                                            @click="setPrimaryRs(rs.id)"
                                                            class="px-2 py-0.5 rounded text-[10px] font-bold text-slate-600 hover:text-amber-700 hover:bg-amber-50 border border-slate-200 hover:border-amber-300 transition cursor-pointer">
                                                        Jadikan Utama
                                                    </button>
                                                    @else
                                                    <span class="text-[10px] text-slate-400">-</span>
                                                    @endcan
                                                </template>
                                            </td>
                                            <td class="py-3 px-3 text-center">
                                                @can('master.edit')
                                                <button type="button" 
                                                        @click="window.toggleMasterStatus('customer_rs', rs.id, rs.rs_number, $el)"
                                                        data-no-loading
                                                        class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                        :class="rs.status === 'ACTIVE' ? 'bg-emerald-500' : 'bg-slate-300'"
                                                        role="switch" 
                                                        :aria-checked="rs.status === 'ACTIVE' ? 'true' : 'false'"
                                                        :title="rs.status === 'ACTIVE' ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'">
                                                    <span data-toggle-knob 
                                                          class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-xs ring-0 transition duration-200 ease-in-out"
                                                          :class="rs.status === 'ACTIVE' ? 'translate-x-4' : 'translate-x-0'"></span>
                                                </button>
                                                @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold" :class="rs.status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400'" x-text="rs.status"></span>
                                                @endcan
                                            </td>
                                            <td class="py-3 px-3 text-center">
                                                @can('master.edit')
                                                <button type="button" 
                                                        @click="deleteRs(rs.id)"
                                                        :disabled="rsList.length <= 1"
                                                        class="p-1 rounded text-rose-500 hover:text-rose-700 hover:bg-rose-50 disabled:opacity-20 disabled:hover:bg-transparent transition cursor-pointer"
                                                        title="Hapus nomor RS ini">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                                @else
                                                <span class="text-[10px] text-slate-400">-</span>
                                                @endcan
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="rsList.length === 0">
                                        <tr>
                                            <td colspan="6" class="py-5 text-center text-slate-400 italic">
                                                Belum ada nomor RS terdaftar untuk outlet ini.
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Form Tambah Nomor RS Baru -->
                    @can('master.create')
                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80">
                        <h4 class="text-xs font-bold text-slate-900 mb-3 flex items-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-600"></i>
                            <span>Tambah Nomor Chip RS Baru ke Outlet Ini</span>
                        </h4>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Nomor Chip RS (MSISDN) <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="newRs.rs_number" placeholder="" class="w-full text-xs font-mono font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-indigo-500/20">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Label / Nama Chip</label>
                                <input type="text" x-model="newRs.rs_name" placeholder="" class="w-full text-xs font-semibold bg-white border border-slate-200 rounded-xl px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Peruntukan Transaksi</label>
                                <select x-model="newRs.chip_type" class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    <option value="ALL">ALL (Semua Transaksi)</option>
                                    <option value="DATA">DATA (Paket Data)</option>
                                    <option value="PERDANA">PERDANA (Starter Pack SA)</option>
                                    <option value="REGULER">REGULER (Pulsa Biasa)</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" x-model="newRs.is_primary" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs text-slate-700 font-semibold">Jadikan sebagai <strong>Nomor RS Utama</strong> toko</span>
                            </label>

                            <button type="button" 
                                    @click="submitNewRs()" 
                                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs flex items-center justify-center gap-1.5 shadow-sm transition-all cursor-pointer">
                                <i data-lucide="check" class="w-4 h-4"></i>
                                <span>Tambahkan Chip RS</span>
                            </button>
                        </div>
                    </div>
                    @endcan

                    <!-- Footer -->
                    <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                        <span class="flex items-center gap-1">
                            <i data-lucide="info" class="w-3.5 h-3.5 text-slate-400"></i>
                            Perubahan nomor RS utama akan otomatis tersinkron ke profil outlet & DigiPOS.
                        </span>
                        <button type="button" @click="rsModalOpen = false; window.location.reload();" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs">
                            Selesai & Tutup
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
    <script>
        function customerMasterApp() {
            return {
                createOpen: false,
                isDsEndUser: false,
                isDigipos: true,
                editModalOpen: false,
                editData: null,

                // Master Wilayah Indonesia (Tabel: master_provinsi, master_kota_kab, master_kecamatan)
                masterProvinsi: @json($masterProvinsi ?? []),
                masterKotaKab: @json($masterKotaKab ?? []),
                masterKecamatan: @json($masterKecamatan ?? []),

                // Form Tambah Region State
                createRegion: {
                    provinsi_name: 'Jawa Barat',
                    kota_name: '',
                    kecamatan_name: ''
                },

                get createKotaOptions() {
                    if (!this.createRegion.provinsi_name) return [];
                    const prov = this.masterProvinsi.find(p => p.name === this.createRegion.provinsi_name);
                    if (!prov) return [];
                    return this.masterKotaKab.filter(k => k.provinsi_id == prov.id);
                },

                get createKecamatanOptions() {
                    if (!this.createRegion.kota_name) return [];
                    const kota = this.masterKotaKab.find(k => k.name === this.createRegion.kota_name);
                    if (!kota) return [];
                    return this.masterKecamatan.filter(c => c.kota_kab_id == kota.id);
                },

                onCreateProvinsiChange() {
                    this.createRegion.kota_name = '';
                    this.createRegion.kecamatan_name = '';
                },

                onCreateKotaChange() {
                    this.createRegion.kecamatan_name = '';
                },

                // Modal Edit Region Cascading Computed
                get editKotaOptions() {
                    if (!this.editData || !this.editData.provinsi_name) return [];
                    const prov = this.masterProvinsi.find(p => p.name === this.editData.provinsi_name);
                    if (!prov) return [];
                    return this.masterKotaKab.filter(k => k.provinsi_id == prov.id);
                },

                get editKecamatanOptions() {
                    if (!this.editData || !this.editData.kota_name) return [];
                    const kota = this.masterKotaKab.find(k => k.name === this.editData.kota_name);
                    if (!kota) return [];
                    return this.masterKecamatan.filter(c => c.kota_kab_id == kota.id);
                },

                onEditProvinsiChange() {
                    if (this.editData) {
                        this.editData.kota_name = '';
                        this.editData.kecamatan_name = '';
                    }
                },

                onEditKotaChange() {
                    if (this.editData) {
                        this.editData.kecamatan_name = '';
                    }
                },

                // Cascading Filter & Pagination Server-Side (Sinkron dengan x-filter-territory)
                activeTab: '{{ request('tab', 'customers') }}',
                allRequests: @json($customerRequests ?? []),
                reqStatusFilter: 'PENDING',
                reqSearch: '',
                mapModalOpen: false,
                mapTarget: null,
                leafletMap: null,
                approveModalOpen: false,
                approveTarget: null,
                approveHariPjp: '',
                rejectModalOpen: false,
                rejectTarget: null,

                get reqCounts() {
                    return {
                        pending: this.allRequests.filter(x => x.status === 'PENDING').length,
                        approved: this.allRequests.filter(x => x.status === 'APPROVED').length,
                        rejected: this.allRequests.filter(x => x.status === 'REJECTED').length,
                    };
                },

                get filteredRequests() {
                    const q = (this.reqSearch || '').trim().toLowerCase();
                    return this.allRequests.filter(r => {
                        if (this.reqStatusFilter !== 'ALL' && r.status !== this.reqStatusFilter) return false;
                        if (!q) return true;
                        return (r.name && r.name.toLowerCase().includes(q)) ||
                               (r.request_code && r.request_code.toLowerCase().includes(q)) ||
                               (r.sales_name && r.sales_name.toLowerCase().includes(q)) ||
                               (r.tap_name && r.tap_name.toLowerCase().includes(q)) ||
                               (r.customer_pic && r.customer_pic.toLowerCase().includes(q)) ||
                               (r.digipos_id && r.digipos_id.toLowerCase().includes(q));
                    });
                },

                formatDateShort(val) {
                    if (!val) return '-';
                    try {
                        const d = new Date(val.replace(' ', 'T'));
                        return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                    } catch (_) {
                        return val;
                    }
                },

                openApproveModal(r) {
                    this.approveTarget = r;
                    this.approveHariPjp = (r && r.hari_pjp) ? String(r.hari_pjp).toUpperCase() : '';
                    this.approveModalOpen = true;
                },

                getReviewChecklist(r) {
                    if (!r) return [];
                    return [
                        { label: 'Nama Outlet', ok: !!(r.name && String(r.name).trim()) },
                        { label: r.is_digipos ? 'ID DigiPOS' : 'Non-DigiPOS', ok: !r.is_digipos || !!(r.digipos_id && String(r.digipos_id).trim()) },
                        { label: 'Nomor RS', ok: !!(r.nomor_rs && String(r.nomor_rs).trim()) },
                        { label: 'PIC & No. HP', ok: !!(r.customer_pic && r.phone) },
                        { label: 'No. KTP', ok: !!(r.customer_ktp && String(r.customer_ktp).trim()) },
                        { label: 'NPWP', ok: !!(r.npwp && String(r.npwp).trim()) },
                        { label: 'Alamat & GPS', ok: !!(r.address && r.latitude && r.longitude) },
                        { label: 'Hari PJP', ok: !!(r.hari_pjp && String(r.hari_pjp).trim()) },
                    ];
                },

                openRejectModal(r) {
                    this.rejectTarget = r;
                    this.rejectModalOpen = true;
                },

                openMapPreview(r) {
                    this.mapTarget = r;
                    this.mapModalOpen = true;
                    this.$nextTick(() => {
                        this.ensureLeafletAndRender(Number(r.latitude), Number(r.longitude), r.name);
                    });
                },

                closeMapPreview() {
                    if (this.leafletMap) {
                        this.leafletMap.remove();
                        this.leafletMap = null;
                    }
                    this.mapModalOpen = false;
                },

                ensureLeafletAndRender(lat, lng, label) {
                    const render = () => {
                        const el = document.getElementById('outletRequestLeafletMap');
                        if (!el || typeof L === 'undefined') return;
                        if (this.leafletMap) {
                            this.leafletMap.remove();
                            this.leafletMap = null;
                        }
                        this.leafletMap = L.map(el).setView([lat, lng], 16);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; OpenStreetMap contributors'
                        }).addTo(this.leafletMap);
                        L.marker([lat, lng]).addTo(this.leafletMap).bindPopup(label || 'Lokasi Outlet').openPopup();
                    };

                    if (typeof L !== 'undefined') {
                        render();
                        return;
                    }

                    if (!document.getElementById('leaflet-css-cdn')) {
                        const link = document.createElement('link');
                        link.id = 'leaflet-css-cdn';
                        link.rel = 'stylesheet';
                        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                        document.head.appendChild(link);
                    }

                    if (!document.getElementById('leaflet-js-cdn')) {
                        const script = document.createElement('script');
                        script.id = 'leaflet-js-cdn';
                        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                        script.onload = render;
                        document.head.appendChild(script);
                    } else {
                        setTimeout(render, 300);
                    }
                },

                isLoadingCustomers: false,
                pageCustomers: @json($customers->items()),
                allClusters: @json($clusters),
                allTaps: @json($taps),
                selectedArea: '{{ request('area_id', '') }}',
                selectedCluster: '{{ request('cluster_id', '') }}',
                selectedTap: '{{ request('tap_id', '') }}',
                selectedType: '{{ request('type', 'ALL') ?: 'ALL' }}',
                searchQuery: @json(request('search', '')),
                perPage: '{{ $perPage }}',

                onServerSubmit() {
                    this.isLoadingCustomers = true;
                },

                submitFilterForm() {
                    this.isLoadingCustomers = true;
                    this.$nextTick(() => this.$refs.filterForm.submit());
                },

                get clusterOptions() {
                    if (!this.selectedArea) return this.allClusters;
                    return this.allClusters.filter(c => String(c.area_id) === String(this.selectedArea));
                },

                get tapOptions() {
                    if (this.selectedCluster) {
                        return this.allTaps.filter(t => String(t.cluster_id) === String(this.selectedCluster));
                    }
                    if (this.selectedArea) {
                        const clsIds = this.clusterOptions.map(c => String(c.id));
                        return this.allTaps.filter(t => clsIds.includes(String(t.cluster_id)));
                    }
                    return this.allTaps;
                },

                onAreaChange() {
                    this.selectedCluster = '';
                    this.selectedTap = '';
                    this.submitFilterForm();
                },

                onClusterChange() {
                    this.selectedTap = '';
                    this.submitFilterForm();
                },

                onTapChange() {
                    this.submitFilterForm();
                },

                onTypeChange() {
                    this.submitFilterForm();
                },

                onSearchClear() {
                    this.submitFilterForm();
                },

                hasActiveFilter() {
                    return Boolean(this.selectedArea || this.selectedCluster || this.selectedTap || (this.selectedType && this.selectedType !== 'ALL') || this.searchQuery);
                },

                resetFilter() {
                    this.isLoadingCustomers = true;
                    window.location.href = '{{ route('master.customers') }}' + '?per_page=' + encodeURIComponent(this.perPage);
                },

                // Modal Multi Nomor RS
                rsModalOpen: false,
                rsCustomer: null,
                rsList: [],
                rsLoading: false,
                newRs: {
                    rs_number: '',
                    rs_name: '',
                    chip_type: 'ALL',
                    is_primary: false,
                    notes: ''
                },

                openEditModalById(id) {
                    const found = this.pageCustomers.find(x => String(x.id) === String(id));
                    if (!found) return;
                    this.openEditModal(found);
                },

                openRsModalById(id) {
                    const found = this.pageCustomers.find(x => String(x.id) === String(id));
                    if (!found) return;
                    this.openRsModal(found);
                },

                openEditModal(customer) {
                    this.editData = Object.assign({}, customer);
                    this.editData.tap_id = customer.tap_id ? String(customer.tap_id) : '';
                    this.editData.sales_id = customer.sales_id ? String(customer.sales_id) : '';
                    this.editData.hari_pjp = customer.hari_pjp || '';
                    this.editData.provinsi_name = customer.provinsi_name || '';
                    this.editData.kota_name = customer.kota_name || '';
                    this.editData.kecamatan_name = customer.kecamatan_name || '';
                    this.editData.status = customer.status || 'ACTIVE';
                    this.editData.is_digipos = customer.is_digipos === 1 || customer.is_digipos === '1' || customer.is_digipos === true;
                    this.editData.is_consignment = customer.is_consignment === 1 || customer.is_consignment === '1' || customer.is_consignment === true;
                    this.editModalOpen = true;
                    this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
                },

                async openRsModal(customer) {
                    this.rsCustomer = customer;
                    this.rsModalOpen = true;
                    this.resetNewRs();
                    await this.loadRsList();
                },

                resetNewRs() {
                    this.newRs = {
                        rs_number: '',
                        rs_name: '',
                        chip_type: 'ALL',
                        is_primary: false,
                        notes: ''
                    };
                },

                async loadRsList() {
                    if (!this.rsCustomer) return;
                    this.rsLoading = true;
                    try {
                        const res = await fetch(`/master/customers/${this.rsCustomer.id}/rs-numbers`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.rsList = data.rs_numbers;
                        }
                    } catch (e) {
                        console.error('Failed to load RS numbers:', e);
                    } finally {
                        this.rsLoading = false;
                        this.$nextTick(() => { lucide.createIcons(); });
                    }
                },

                async submitNewRs() {
                    if (!this.newRs.rs_number) {
                        alert('Nomor RS wajib diisi!');
                        return;
                    }
                    try {
                        const res = await fetch('{{ route('master.customers.rs-numbers.store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                customer_id: this.rsCustomer.id,
                                ...this.newRs
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            window.showToast(data.message, 'success', 'Chip RS Ditambahkan');
                            this.resetNewRs();
                            await this.loadRsList();
                        } else {
                            window.showToast(data.message || 'Gagal menyimpan chip RS', 'error', 'Perhatian');
                        }
                    } catch (e) {
                        window.showToast(e.message || 'Terjadi kesalahan sistem', 'error', 'Error');
                    }
                },

                async setPrimaryRs(id) {
                    try {
                        const res = await fetch(`/master/customers/rs-numbers/set-primary/${id}`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            window.showToast(data.message, 'success', 'RS Utama Diperbarui');
                            await this.loadRsList();
                        }
                    } catch (e) {
                        window.showToast('Gagal mengubah nomor RS utama', 'error', 'Error');
                    }
                },

                async deleteRs(id) {
                    if (!confirm('Hapus nomor RS ini dari outlet?')) return;
                    try {
                        const res = await fetch(`/master/customers/rs-numbers/delete/${id}`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            window.showToast(data.message, 'success', 'Nomor RS Dihapus');
                            await this.loadRsList();
                        } else {
                            window.showToast(data.message, 'error', 'Perhatian');
                        }
                    } catch (e) {
                        window.showToast('Gagal menghapus nomor RS', 'error', 'Error');
                    }
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
