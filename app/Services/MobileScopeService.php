<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MobileScopeService
{
    public static function normalizeLevel(?string $rawLevel): string
    {
        $lvl = strtoupper(trim((string) $rawLevel));
        if (in_array($lvl, ['GM', 'BM', 'SPV'], true)) {
            return $lvl;
        }
        return 'SALES';
    }

    /**
     * Mengembalikan opsi filter hierarki untuk Mobile (Dashboard & Riwayat Penjualan):
     * - GM       : Semua Cluster -> Semua TAP -> Semua Sales
     * - BM & SPV : Terkunci di Cluster-nya -> Semua TAP di Cluster -> Semua Sales di Cluster
     * - SALES    : Tidak bisa memilih filter (hanya data pribadi)
     */
    public static function getFilterOptions(array $salesProfile): array
    {
        $level = self::normalizeLevel($salesProfile['sales_level'] ?? null);
        $clusterId = !empty($salesProfile['cluster_id']) ? (int) $salesProfile['cluster_id'] : null;
        $clusterName = (string) ($salesProfile['cluster_name'] ?? '-');

        if ($level === 'SALES') {
            return [
                'level' => 'SALES',
                'can_filter' => false,
                'can_filter_cluster' => false,
                'locked_cluster_id' => $clusterId,
                'locked_cluster_name' => $clusterName,
                'clusters' => [],
                'taps' => [],
                'sales' => [],
            ];
        }

        $isGm = ($level === 'GM');

        $clustersQuery = DB::table('clusters')
            ->where('status', 'ACTIVE')
            ->select('id', 'code', 'name')
            ->orderBy('name');
        if (!$isGm && $clusterId) {
            $clustersQuery->where('id', $clusterId);
        }
        $clusters = $clustersQuery->get()->map(fn ($c) => [
            'id' => (int) $c->id,
            'code' => (string) ($c->code ?? ''),
            'name' => (string) ($c->name ?? ''),
        ])->values()->all();

        $tapsQuery = DB::table('taps')
            ->where('taps.status', 'ACTIVE')
            ->select('taps.id', 'taps.code', 'taps.name', 'taps.cluster_id')
            ->orderBy('taps.name');
        if (!$isGm && $clusterId) {
            $tapsQuery->where('taps.cluster_id', $clusterId);
        }
        $taps = $tapsQuery->get()->map(fn ($t) => [
            'id' => (int) $t->id,
            'code' => (string) ($t->code ?? ''),
            'name' => (string) ($t->name ?? ''),
            'cluster_id' => $t->cluster_id ? (int) $t->cluster_id : null,
        ])->values()->all();

        $salesQuery = DB::table('sales')
            ->join('taps', 'sales.tap_id', '=', 'taps.id')
            ->where('sales.status', 'ACTIVE')
            ->where(function ($q) {
                $q->whereNull('sales.sales_level')
                  ->orWhereRaw("UPPER(TRIM(sales.sales_level)) = 'SALES'");
            })
            ->select(
                'sales.id',
                'sales.code',
                'sales.name',
                'sales.tap_id',
                'taps.name as tap_name',
                'taps.cluster_id'
            )
            ->orderBy('sales.name');

        if (!$isGm && $clusterId) {
            $salesQuery->where('taps.cluster_id', $clusterId);
        }

        $salesList = $salesQuery->get()->map(fn ($s) => [
            'id' => (int) $s->id,
            'code' => (string) ($s->code ?? ''),
            'name' => (string) ($s->name ?? ''),
            'tap_id' => $s->tap_id ? (int) $s->tap_id : null,
            'tap_name' => (string) ($s->tap_name ?? ''),
            'cluster_id' => $s->cluster_id ? (int) $s->cluster_id : null,
        ])->values()->all();

        return [
            'level' => $level,
            'can_filter' => true,
            'can_filter_cluster' => $isGm,
            'locked_cluster_id' => $isGm ? null : $clusterId,
            'locked_cluster_name' => $isGm ? null : $clusterName,
            'clusters' => $clusters,
            'taps' => $taps,
            'sales' => $salesList,
        ];
    }

    /**
     * Resolusi daftar sales_id yang berhak dilihat berdasarkan level jabatan + filter pilihan user.
     * Menjamin BM/SPV tidak dapat mengintip cluster lain dan SALES selalu terkunci pada dirinya sendiri.
     */
    public static function resolveScope(
        array $salesProfile,
        ?int $reqClusterId = null,
        ?int $reqTapId = null,
        ?int $reqSalesId = null
    ): array {
        $actorId = (int) ($salesProfile['id'] ?? 0);
        $level = self::normalizeLevel($salesProfile['sales_level'] ?? null);
        $actorClusterId = !empty($salesProfile['cluster_id']) ? (int) $salesProfile['cluster_id'] : null;

        if ($level === 'SALES') {
            return [
                'level' => 'SALES',
                'is_multi_sales' => false,
                'sales_ids' => $actorId > 0 ? [$actorId] : [],
                'applied_cluster_id' => $actorClusterId,
                'applied_tap_id' => !empty($salesProfile['tap_id']) ? (int) $salesProfile['tap_id'] : null,
                'applied_sales_id' => $actorId,
            ];
        }

        $effectiveClusterId = ($level === 'GM') ? ($reqClusterId ?: null) : $actorClusterId;
        $effectiveTapId = $reqTapId ?: null;
        $effectiveSalesId = $reqSalesId ?: null;

        $q = DB::table('sales')
            ->join('taps', 'sales.tap_id', '=', 'taps.id')
            ->where('sales.status', 'ACTIVE');

        if ($effectiveClusterId) {
            $q->where('taps.cluster_id', $effectiveClusterId);
        }
        if ($effectiveTapId) {
            $q->where('sales.tap_id', $effectiveTapId);
        }
        if ($effectiveSalesId) {
            $q->where('sales.id', $effectiveSalesId);
        } else {
            // Jika tidak spesifik 1 sales, sertakan semua sales aktif di scope (termasuk jika ada akun level lain yang pernah input SO)
            $q->where(function ($sub) {
                $sub->whereNull('sales.sales_level')
                    ->orWhereRaw("UPPER(TRIM(sales.sales_level)) IN ('SALES', 'SPV', 'BM', 'GM')");
            });
        }

        $salesIds = $q->pluck('sales.id')->map(fn ($id) => (int) $id)->values()->all();

        return [
            'level' => $level,
            'is_multi_sales' => true,
            'sales_ids' => $salesIds,
            'applied_cluster_id' => $effectiveClusterId,
            'applied_tap_id' => $effectiveTapId,
            'applied_sales_id' => $effectiveSalesId,
        ];
    }
}
