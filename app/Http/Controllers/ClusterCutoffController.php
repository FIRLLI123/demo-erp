<?php

namespace App\Http\Controllers;

use App\Models\Cluster;
use App\Models\ClusterSoCutoff;
use App\Services\AuditStamp;
use App\Services\OrderCutoffService;
use App\Services\TerritoryScope;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ClusterCutoffController extends Controller
{
    /**
     * Halaman master pengaturan jam close SO per cluster.
     */
    public function index()
    {
        // Ambil cluster sesuai hak akses wilayah & filter active cluster session user
        $clusters = TerritoryScope::applyClusterScope(
            Cluster::with(['area', 'cutoff']),
            'clusters.id'
        )->orderBy('name', 'asc')->get();

        // Siapkan status cutoff saat ini untuk tiap cluster
        $now = Carbon::now();
        $cutoffStatuses = [];

        foreach ($clusters as $cluster) {
            $cutoff = $cluster->cutoff;
            if ($cutoff) {
                $status = $cutoff->checkStatus($now);
            } else {
                // Default jika belum pernah disetting
                $status = [
                    'is_open' => true,
                    'status' => 'OPEN',
                    'reason' => 'Default (Belum disetting)',
                    'close_time' => '17:00',
                ];
            }
            $cutoffStatuses[$cluster->id] = $status;
        }

        $printConfig = \App\Services\MobileSettingService::getPrintConfig();

        return view('master.cluster_cutoffs', compact('clusters', 'cutoffStatuses', 'printConfig'));
    }

    /**
     * Simpan pengaturan aktif/nonaktif fitur Print Thermal APK Mobile (SO Fisik & Deposit).
     */
    public function updateMobilePrintSettings(Request $request)
    {
        $fisikEnabled = $request->boolean('print_so_fisik_enabled');
        $depositEnabled = $request->boolean('print_deposit_enabled');

        \App\Services\MobileSettingService::setBool(
            \App\Services\MobileSettingService::KEY_PRINT_FISIK,
            $fisikEnabled,
            auth()->id()
        );
        \App\Services\MobileSettingService::setBool(
            \App\Services\MobileSettingService::KEY_PRINT_DEPOSIT,
            $depositEnabled,
            auth()->id()
        );

        return redirect()->route('master.cluster-cutoffs.index')->with(
            'success',
            'Pengaturan Print Thermal APK Mobile berhasil disimpan (SO Fisik: '
            . ($fisikEnabled ? 'AKTIF' : 'NONAKTIF')
            . ', Deposit: '
            . ($depositEnabled ? 'AKTIF' : 'NONAKTIF')
            . ').'
        );
    }

    /**
     * Simpan / Perbarui pengaturan jam cutoff per cluster.
     */
    public function update(Request $request, $clusterId)
    {
        $cluster = Cluster::findOrFail($clusterId);

        if (!TerritoryScope::canAccessCluster((int) $cluster->id)) {
            return redirect()->route('master.cluster-cutoffs.index')
                ->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk Cluster tersebut.');
        }

        $request->validate([
            'close_time' => 'required',
            'notes' => 'nullable|string|max:255',
        ]);

        $isActive = $request->boolean('is_active');
        $closeTime = $request->input('close_time');
        if (strlen($closeTime) === 5) {
            $closeTime .= ':00';
        }

        $cutoff = ClusterSoCutoff::firstOrNew(['cluster_id' => $cluster->id]);
        $isNew = !$cutoff->exists;
        $cutoff->fill([
            'close_time' => $closeTime,
            'is_active' => $isActive,
            'notes' => $request->input('notes'),
        ]);
        $actor = AuditStamp::actorName();
        if ($isNew && AuditStamp::hasColumn('cluster_so_cutoffs', 'created_by')) {
            $cutoff->created_by = $actor;
        }
        if (AuditStamp::hasColumn('cluster_so_cutoffs', 'updated_by')) {
            $cutoff->updated_by = $actor;
        }
        $cutoff->save();

        return redirect()->route('master.cluster-cutoffs.index')
            ->with('success', "Pengaturan jam close untuk {$cluster->name} berhasil disimpan.");
    }

    /**
     * Toggle Force Close hari ini (Darurat Tutup Hari Ini).
     * Jika diaktifkan, otomatis reset besok harinya.
     */
    public function toggleForceClose(Request $request, $clusterId)
    {
        $cluster = Cluster::findOrFail($clusterId);

        if (!TerritoryScope::canAccessCluster((int) $cluster->id)) {
            return redirect()->route('master.cluster-cutoffs.index')
                ->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk Cluster tersebut.');
        }

        $today = Carbon::today()->toDateString();

        $cutoff = ClusterSoCutoff::firstOrNew(['cluster_id' => $cluster->id]);
        $isNew = !$cutoff->exists;
        if ($isNew) {
            $cutoff->close_time = '17:00:00';
            $cutoff->is_active = true;
        }

        // Jika saat ini force closed pada hari ini, maka buka kembali
        if (!$isNew && $cutoff->is_force_closed && $cutoff->force_closed_date && $cutoff->force_closed_date->format('Y-m-d') === $today) {
            $cutoff->is_force_closed = false;
            $cutoff->force_closed_date = null;
            $msg = "Order untuk {$cluster->name} dibuka kembali hari ini.";
        } else {
            // Tutup paksa hari ini
            $cutoff->is_force_closed = true;
            $cutoff->force_closed_date = $today;
            $cutoff->notes = $request->input('notes', 'Pemesanan hari ini telah ditutup oleh Administrator.');
            $msg = "Order untuk {$cluster->name} berhasil ditutup untuk hari ini (akan otomatis buka besok).";
        }

        $actor = AuditStamp::actorName();
        if ($isNew && AuditStamp::hasColumn('cluster_so_cutoffs', 'created_by')) {
            $cutoff->created_by = $actor;
        }
        if (AuditStamp::hasColumn('cluster_so_cutoffs', 'updated_by')) {
            $cutoff->updated_by = $actor;
        }
        $cutoff->save();

        return redirect()->route('master.cluster-cutoffs.index')->with('success', $msg);
    }

    /**
     * API Endpoint untuk APK Sales / Frontend mengecek status cut-off cluster.
     * URL: GET /api/cluster-cutoffs/{clusterId}/status
     */
    public function getStatusApi($clusterId)
    {
        $cluster = Cluster::find($clusterId);
        if (!$cluster) {
            return response()->json([
                'success' => false,
                'message' => 'Cluster tidak ditemukan.',
            ], 404);
        }

        $now = Carbon::now();
        $status = OrderCutoffService::checkByClusterId((int)$clusterId, $now);

        return response()->json([
            'success' => true,
            'cluster_id' => $cluster->id,
            'cluster_code' => $cluster->code,
            'cluster_name' => $cluster->name,
            'server_time' => $now->format('H:i:s'),
            'server_date' => $now->format('Y-m-d'),
            'is_open' => $status['is_open'],
            'status' => $status['status'],
            'close_time' => $status['close_time'],
            'message' => $status['reason'],
        ]);
    }
}
