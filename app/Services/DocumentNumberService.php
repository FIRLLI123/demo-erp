<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DocumentNumberService
{
    /**
     * Resolve kode dokumen cluster (misal: BGR, SKB, MDN) berdasarkan cluster_id, tap_id, atau warehouse_id.
     */
    public static function resolveClusterDocCode(?int $clusterId = null, ?int $tapId = null, ?int $warehouseId = null): string
    {
        if (!$clusterId && $warehouseId) {
            $tapId = $tapId ?: (int) DB::table('warehouses')->where('id', $warehouseId)->value('tap_id');
        }

        if (!$clusterId && $tapId) {
            $clusterId = (int) DB::table('taps')->where('id', $tapId)->value('cluster_id');
        }

        if (!$clusterId && function_exists('session')) {
            $sessCluster = session('active_cluster_id');
            if (!empty($sessCluster) && $sessCluster !== 'all') {
                $clusterId = (int) $sessCluster;
            }
        }

        if ($clusterId) {
            $hasDocCode = Schema::hasColumn('clusters', 'doc_code');
            $cols = $hasDocCode ? ['id', 'code', 'doc_code'] : ['id', 'code'];
            $cluster = DB::table('clusters')->select($cols)->where('id', $clusterId)->first();

            if ($cluster) {
                $raw = $hasDocCode && !empty($cluster->doc_code)
                    ? strtoupper(trim((string) $cluster->doc_code))
                    : preg_replace('/^(CLS|CLUSTER)[-_]?/i', '', strtoupper(trim((string) ($cluster->code ?? ''))));

                $clean = preg_replace('/[^A-Z0-9]/', '', (string) $raw);
                if ($clean !== '') {
                    return substr($clean, 0, 10);
                }
            }
        }

        return 'HO';
    }

    /**
     * Generate nomor dokumen terstandar Format A:
     *   {PREFIX}/{CLUSTER_DOC_CODE}/{YYYYMMDD}/{00001}
     * Reset ke 00001 setiap tanggal per cluster per doctype.
     *
     * @param  string      $prefix     Contoh: PO, GR, SM, RO, RI, ADJ, SO, GD, AR, SR, TTK, BBM
     * @param  string      $table      Nama tabel target yang menyimpan kolom doc_number
     * @param  array       $context    ['cluster_id' => ?, 'tap_id' => ?, 'warehouse_id' => ?]
     * @param  string|null $date       Tanggal transaksi (default hari ini)
     * @param  array|null  $extraWhere Filter tambahan opsional (misal ['doc_type' => 'RPKOUT'])
     * @param  bool        $useLock    Gunakan lockForUpdate() saat berada di dalam transaksi
     */
    public static function generate(
        string $prefix,
        string $table,
        array $context = [],
        ?string $date = null,
        ?array $extraWhere = null,
        bool $useLock = true
    ): string {
        $cleanPrefix = strtoupper(trim($prefix));
        $docCode = static::resolveClusterDocCode(
            isset($context['cluster_id']) ? (int) $context['cluster_id'] : null,
            isset($context['tap_id']) ? (int) $context['tap_id'] : null,
            isset($context['warehouse_id']) ? (int) $context['warehouse_id'] : null
        );

        try {
            $ymd = $date ? Carbon::parse($date)->format('Ymd') : date('Ymd');
        } catch (\Throwable $e) {
            $ymd = date('Ymd');
        }

        $base = "{$cleanPrefix}/{$docCode}/{$ymd}/";

        $query = DB::table($table)->where('doc_number', 'like', $base . '%');
        if (!empty($extraWhere)) {
            foreach ($extraWhere as $col => $val) {
                $query->where($col, $val);
            }
        }
        if ($useLock && DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $existingNumbers = $query->pluck('doc_number');
        $maxSeq = 0;
        foreach ($existingNumbers as $num) {
            $parts = explode('/', (string) $num);
            $last = end($parts);
            if ($last !== false && ctype_digit($last)) {
                $seq = (int) $last;
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        $candidate = $base . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);

        // Pastikan benar-benar unik apabila terjadi race condition
        while (DB::table($table)->where('doc_number', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $base . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
