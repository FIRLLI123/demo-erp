<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\AuditStamp;
use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SoDescriptionController extends Controller
{
    public function index(Request $request)
    {
        $clusterId = trim((string) $request->input('cluster_id', 'ALL'));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));
        $q = trim((string) $request->input('q', ''));

        $clusters = TerritoryScope::applyClusterScope(
            DB::table('clusters')
                ->join('areas', 'clusters.area_id', '=', 'areas.id')
                ->where('clusters.status', 'ACTIVE')
                ->select('clusters.*', 'areas.name as area_name')
                ->orderBy('clusters.name'),
            'clusters.id'
        )->get();

        $descriptions = collect();
        $tableReady = Schema::hasTable('so_descriptions');

        if ($tableReady) {
            $query = DB::table('so_descriptions')
                ->join('clusters', 'so_descriptions.cluster_id', '=', 'clusters.id')
                ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
                ->select(
                    'so_descriptions.*',
                    'clusters.name as cluster_name',
                    'clusters.code as cluster_code',
                    'areas.name as area_name'
                );

            TerritoryScope::applyClusterScope($query, 'so_descriptions.cluster_id');

            if ($clusterId !== '' && $clusterId !== 'ALL' && is_numeric($clusterId)) {
                $query->where('so_descriptions.cluster_id', (int) $clusterId);
            }

            if (in_array($status, ['ACTIVE', 'INACTIVE'], true)) {
                $query->where('so_descriptions.status', $status);
            }

            if ($q !== '') {
                $like = "%{$q}%";
                $query->where(function ($w) use ($like) {
                    $w->where('so_descriptions.name', 'like', $like)
                        ->orWhere('so_descriptions.code', 'like', $like)
                        ->orWhere('clusters.name', 'like', $like);
                });
            }

            $descriptions = $query
                ->orderBy('clusters.name')
                ->orderBy('so_descriptions.name')
                ->get();
        }

        $kpi = [
            'total' => $descriptions->count(),
            'active' => $descriptions->where('status', 'ACTIVE')->count(),
            'inactive' => $descriptions->where('status', 'INACTIVE')->count(),
        ];

        return view('master.so_descriptions', compact(
            'descriptions',
            'clusters',
            'clusterId',
            'status',
            'q',
            'kpi',
            'tableReady'
        ));
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('so_descriptions')) {
            return redirect()->back()->with('error', 'Tabel so_descriptions belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        }

        $request->validate([
            'cluster_id' => 'required|integer|exists:clusters,id',
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:40|unique:so_descriptions,code',
        ]);

        $clusterId = (int) $request->input('cluster_id');
        if (!TerritoryScope::canAccessCluster($clusterId)) {
            return redirect()->route('master.so-descriptions.index')
                ->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk Cluster tersebut.');
        }

        $name = trim((string) $request->input('name'));

        // Cek duplikasi nama aktif dalam 1 cluster (deskripsi yang sudah di-VOID tidak menghalangi pembuatan baru)
        $duplicate = DB::table('so_descriptions')
            ->where('cluster_id', $clusterId)
            ->where('status', 'ACTIVE')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicate) {
            return redirect()->route('master.so-descriptions.index')
                ->with('error', "Deskripsi SO aktif \"{$name}\" sudah terdaftar pada Cluster tersebut.");
        }

        $code = strtoupper(trim((string) $request->input('code', '')));
        if ($code === '') {
            $nextNum = ((int) DB::table('so_descriptions')->max('id')) + 1;
            $code = 'DSO-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            while (DB::table('so_descriptions')->where('code', $code)->exists()) {
                $nextNum++;
                $code = 'DSO-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            }
        }

        $newId = DB::table('so_descriptions')->insertGetId(AuditStamp::onCreate('so_descriptions', [
            'cluster_id' => $clusterId,
            'code' => $code,
            'name' => $name,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        ActivityLogger::log(
            'MASTER',
            'CREATE_SO_DESCRIPTION',
            "Menambahkan Master Deskripsi SO [{$code}] {$name}",
            $code,
            'INFO',
            null,
            ['id' => $newId, 'cluster_id' => $clusterId, 'code' => $code, 'name' => $name]
        );

        return redirect()->route('master.so-descriptions.index')
            ->with('success', "Deskripsi SO [{$code}] {$name} berhasil ditambahkan.");
    }

    /**
     * Void Deskripsi SO (soft non-aktif).
     * Baris tidak dihapus agar SO lama & laporan historis tetap menampilkan deskripsi aslinya,
     * namun tidak akan muncul lagi pada pilihan buat SO baru (Web & Mobile).
     */
    public function void(int $id)
    {
        $row = DB::table('so_descriptions')->where('id', $id)->first();
        if (!$row) {
            return redirect()->route('master.so-descriptions.index')->with('error', 'Data Deskripsi SO tidak ditemukan.');
        }

        if (!TerritoryScope::canAccessCluster((int) $row->cluster_id)) {
            return redirect()->route('master.so-descriptions.index')
                ->with('error', 'Akses ditolak: Data Deskripsi SO berada di luar wilayah Cluster Anda.');
        }

        if (strtoupper((string) $row->status) !== 'ACTIVE') {
            return redirect()->route('master.so-descriptions.index')
                ->with('error', "Deskripsi SO [{$row->name}] sudah berstatus VOID.");
        }

        DB::table('so_descriptions')->where('id', $id)->update(AuditStamp::onUpdate('so_descriptions', [
            'status' => 'INACTIVE',
            'updated_at' => now(),
        ]));

        ActivityLogger::log(
            'MASTER',
            'VOID_SO_DESCRIPTION',
            "Melakukan VOID pada Master Deskripsi SO [{$row->code}] {$row->name}",
            (string) ($row->code ?? $id),
            'WARNING',
            ['status' => 'ACTIVE'],
            ['status' => 'INACTIVE', 'id' => $id, 'cluster_id' => (int) $row->cluster_id]
        );

        return redirect()->route('master.so-descriptions.index')
            ->with('success', "Deskripsi SO [{$row->name}] berhasil di-VOID. Data SO lama tetap aman, dan deskripsi ini tidak akan muncul saat membuat SO baru.");
    }
}
