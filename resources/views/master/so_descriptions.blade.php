<x-app-layout>
    <x-slot name="title">Master Deskripsi SO</x-slot>
    <x-slot name="headerTitle">Master Deskripsi SO (Per Cluster)</x-slot>
    <x-slot name="badge">Master Data</x-slot>

    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editForm: { id: null, cluster_id: '', code: '', name: '', status: 'ACTIVE' },
        openEdit(item) {
            this.editForm = {
                id: item.id,
                cluster_id: String(item.cluster_id),
                code: item.code || '',
                name: item.name || '',
                status: item.status || 'ACTIVE'
            };
            this.editModalOpen = true;
            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        }
    }" class="space-y-5">

        @if(!$tableReady)
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold">
                Tabel <code>so_descriptions</code> belum tersedia di database. Jalankan <code>php artisan migrate</code> terlebih dahulu.
            </div>
        @endif

        <!-- Top Header & Actions -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Master Deskripsi Sales Order (SO)</span>
                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">PER CLUSTER</span>
                </h2>
                <p class="text-xs text-slate-500">Daftar pilihan Deskripsi SO yang wajib dipilih saat input SO di Web &amp; Aplikasi Mobile Velo Force.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('master.export', ['entity' => 'so_descriptions', 'cluster_id' => $clusterId, 'status' => $status, 'q' => $q]) }}"
                   class="px-3.5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold flex items-center gap-1.5 shadow-sm transition-all cursor-pointer">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>
                @can('master.create')
                <button type="button" @click="addModalOpen = true; $nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); })"
                        class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold flex items-center gap-1.5 shadow-sm transition-all cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Deskripsi SO</span>
                </button>
                @endcan
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase">Total Deskripsi SO</div>
                    <div class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ number_format($kpi['total'], 0, ',', '.') }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i data-lucide="list-checks" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-emerald-700 uppercase">Aktif (Tampil di SO)</div>
                    <div class="text-2xl font-extrabold text-emerald-700 mt-0.5">{{ number_format($kpi['active'], 0, ',', '.') }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase">Non-Aktif</div>
                    <div class="text-2xl font-extrabold text-slate-500 mt-0.5">{{ number_format($kpi['inactive'], 0, ',', '.') }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center">
                    <i data-lucide="pause-circle" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('master.so-descriptions.index') }}"
              class="bg-slate-200/75 p-4 rounded-2xl border border-slate-300 flex flex-wrap items-end gap-3 text-xs">
            <div class="w-full sm:w-56">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Filter Cluster</label>
                <select name="cluster_id" onchange="this.form.submit()"
                        class="w-full bg-white border border-slate-400 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none">
                    <option value="ALL">-- Semua Cluster --</option>
                    @foreach($clusters as $c)
                        <option value="{{ $c->id }}" {{ (string) $clusterId === (string) $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->area_name }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-40">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()"
                        class="w-full bg-white border border-slate-400 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none">
                    <option value="ALL" {{ $status === 'ALL' ? 'selected' : '' }}>-- Semua Status --</option>
                    <option value="ACTIVE" {{ $status === 'ACTIVE' ? 'selected' : '' }}>AKTIF</option>
                    <option value="INACTIVE" {{ $status === 'INACTIVE' ? 'selected' : '' }}>NON-AKTIF</option>
                </select>
            </div>

            <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Pencarian</label>
                <div class="relative flex items-center">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none"></i>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode, nama deskripsi, atau cluster..."
                           class="w-full bg-white border border-slate-400 rounded-xl pl-8 pr-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:border-slate-900">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('master.so-descriptions.index') }}" class="px-3.5 py-2 bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 rounded-xl text-xs font-bold">
                    Reset
                </a>
            </div>
        </form>

        <!-- Data Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Kode</th>
                            <th class="py-3 px-4">Deskripsi SO</th>
                            <th class="py-3 px-4">Cluster</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4">Dibuat / Diubah</th>
                            <th class="py-3 px-4 text-center w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($descriptions as $idx => $item)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-4 text-center text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $item->code }}</td>
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $item->name }}</td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-800 block">{{ $item->cluster_name }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $item->area_name ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($item->status === 'ACTIVE')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">AKTIF</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-500 border border-slate-200">NON-AKTIF</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-[11px] text-slate-500">
                                    <div>Oleh: <strong class="text-slate-700">{{ $item->updated_by ?: ($item->created_by ?: '-') }}</strong></div>
                                    <div class="text-[10px] text-slate-400">{{ $item->updated_at ? date('d/m/Y H:i', strtotime($item->updated_at)) : '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @can('master.edit')
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click='openEdit(@json($item))'
                                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-900 hover:text-white text-slate-700 font-bold text-[11px] transition-colors cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('master.so-descriptions.toggle', $item->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2 py-1 rounded-lg text-[11px] font-bold transition-colors cursor-pointer {{ $item->status === 'ACTIVE' ? 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' }}"
                                                    title="Toggle Aktif / Non-Aktif">
                                                {{ $item->status === 'ACTIVE' ? 'Off' : 'On' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('master.so-descriptions.delete', $item->id) }}"
                                              onsubmit="return confirm('Hapus Deskripsi SO {{ addslashes($item->name) }}?')" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white font-bold text-[11px] border border-rose-200 transition-colors cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <p class="font-bold text-slate-600">Belum ada data Master Deskripsi SO.</p>
                                    <p class="text-[11px] mt-1">Klik tombol <strong>Tambah Deskripsi SO</strong> untuk menambahkan pilihan deskripsi per Cluster.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL TAMBAH DESKRIPSI SO -->
        <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div @click.outside="addModalOpen = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                    <h3 class="text-sm font-extrabold text-slate-900">Tambah Deskripsi SO Baru</h3>
                    <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('master.so-descriptions.store') }}" class="p-5 space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Cluster <span class="text-rose-500">*</span></label>
                        <select name="cluster_id" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                            <option value="">-- Pilih Cluster --</option>
                            @foreach($clusters as $c)
                                <option value="{{ $c->id }}" {{ count($clusters) === 1 ? 'selected' : '' }}>{{ $c->name }} ({{ $c->area_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode <span class="text-slate-400 font-normal">(opsional, otomatis jika kosong)</span></label>
                        <input type="text" name="code" maxlength="40" placeholder="Contoh: DSO-001"
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 font-mono font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Deskripsi SO <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required maxlength="150" placeholder="Contoh: Penjualan Reguler / Promo Akhir Bulan"
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL EDIT DESKRIPSI SO -->
        <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div @click.outside="editModalOpen = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                    <h3 class="text-sm font-extrabold text-slate-900">Edit Deskripsi SO</h3>
                    <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" :action="'{{ url('/master/so-descriptions/update') }}/' + editForm.id" class="p-5 space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Cluster <span class="text-rose-500">*</span></label>
                        <select name="cluster_id" x-model="editForm.cluster_id" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                            @foreach($clusters as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->area_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                        <input type="text" name="code" x-model="editForm.code" required maxlength="40"
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 font-mono font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Deskripsi SO <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="editForm.name" required maxlength="150"
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Status</label>
                        <select name="status" x-model="editForm.status" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                            <option value="ACTIVE">AKTIF</option>
                            <option value="INACTIVE">NON-AKTIF</option>
                        </select>
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
