<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileStatsController extends Controller
{
    /**
     * GET /api/mobile/stats?period=7D|THIS_MONTH|LAST_MONTH
     *
     * Statistik dinamis untuk Tab 1 Mobile:
     * - SALES : statistik pribadi
     * - SPV   : statistik gabungan tim sales binaan (1 TAP)
     * - BM    : statistik gabungan seluruh sales (1 TAP)
     * - GM    : statistik gabungan seluruh sales (1 Cluster)
     */
    public function index(Request $request): JsonResponse
    {
        $ctx = $this->resolveContext($request);
        if ($ctx === null) {
            return response()->json([
                'success' => false,
                'message' => 'Profil Sales tidak ditemukan pada akun ini.',
            ], 403);
        }

        $actor = $ctx['sales'];
        $level = $ctx['level'];
        $clusterId = $ctx['cluster_id'];

        $now = Carbon::now('Asia/Jakarta');
        $period = strtoupper(trim((string) $request->query('period', '7D')));
        if (!in_array($period, ['7D', 'THIS_MONTH', 'LAST_MONTH'], true)) {
            $period = '7D';
        }

        if ($period === 'THIS_MONTH') {
            $start = $now->copy()->startOfMonth();
            $end = $now->copy();
            $periodLabel = 'Bulan Ini';
        } elseif ($period === 'LAST_MONTH') {
            $start = $now->copy()->subMonthNoOverflow()->startOfMonth();
            $end = $now->copy()->subMonthNoOverflow()->endOfMonth();
            $periodLabel = 'Bulan Lalu';
        } else {
            $start = $now->copy()->subDays(6)->startOfDay();
            $end = $now->copy();
            $periodLabel = '7 Hari Terakhir';
        }

        $dateFrom = $start->toDateString();
        $dateTo = $end->toDateString();

        $salesIds = $this->resolveScopedSalesIds($actor, $level, $clusterId);
        $excludedStatuses = ['CANCELLED', 'REJECTED', 'VOID'];
        $hasCheckins = Schema::hasTable('sales_checkins');

        if (empty($salesIds)) {
            return response()->json([
                'success' => true,
                'data' => $this->emptyPayload($level, $period, $periodLabel, $dateFrom, $dateTo),
            ]);
        }

        // 1. Agregat SO Fisik (murni penjualan fisik, tanpa transaksi deposit)
        $soAgg = DB::table('sales_orders')
            ->whereIn('sales_id', $salesIds)
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', $excludedStatuses)
            ->selectRaw('COUNT(*) as so_count, COUNT(DISTINCT customer_id) as outlet_count, COALESCE(SUM(grand_total), 0) as total_amount')
            ->first();

        $fisikAmount = (int) round((float) ($soAgg->total_amount ?? 0));
        $fisikSoCount = (int) ($soAgg->so_count ?? 0);
        $outletCount = (int) ($soAgg->outlet_count ?? 0);

        $fisikQty = (int) DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->whereIn('sales_orders.sales_id', $salesIds)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotIn('sales_orders.status', $excludedStatuses)
            ->sum('sales_order_items.quantity');

        $totalOmzet = $fisikAmount;

        // 2. Kunjungan & Kunjungan Efektif (murni SO Fisik per outlet unik per hari)
        $visitCount = 0;
        if ($hasCheckins) {
            $visitCount = (int) DB::table('sales_checkins')
                ->whereIn('sales_id', $salesIds)
                ->whereBetween(DB::raw('DATE(checkin_at)'), [$dateFrom, $dateTo])
                ->selectRaw("COUNT(DISTINCT CONCAT(sales_id, ':', customer_id, ':', DATE(checkin_at))) as cnt")
                ->value('cnt');
        }

        $ecPairs = [];
        $soEcRows = DB::table('sales_orders')
            ->whereIn('sales_id', $salesIds)
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', $excludedStatuses)
            ->select('sales_id', 'customer_id', 'order_date')
            ->distinct()
            ->get();
        foreach ($soEcRows as $r) {
            $ecPairs["{$r->sales_id}:{$r->customer_id}:{$r->order_date}"] = true;
        }
        $ecCount = count($ecPairs);
        if ($visitCount < $ecCount) {
            $visitCount = $ecCount;
        }

        // 3. Grafik Batang Dinamis (Murni SO Fisik)
        $bars = $this->buildChartBars($salesIds, $period, $start, $end, $excludedStatuses);

        // 4. Komposisi Penjualan per Tipe Produk (Dinamis dari product_categories)
        $compRows = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->whereIn('sales_orders.sales_id', $salesIds)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotIn('sales_orders.status', $excludedStatuses)
            ->select(
                'products.category_id',
                'product_categories.name as category_name',
                'products.type as raw_type',
                'sales_order_items.quantity',
                'sales_order_items.subtotal'
            )
            ->get();

        $typeBuckets = [];
        $compTotalAmount = 0.0;
        foreach ($compRows as $r) {
            $label = trim((string) ($r->category_name ?: ($r->raw_type ?: 'Lainnya')));
            $key = $r->category_id ? ('CAT_' . $r->category_id) : ('TYPE_' . strtoupper($label));
            if (!isset($typeBuckets[$key])) {
                $typeBuckets[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'amount' => 0.0,
                    'qty' => 0,
                ];
            }
            $amt = (float) ($r->subtotal ?? 0);
            $typeBuckets[$key]['amount'] += $amt;
            $typeBuckets[$key]['qty'] += (int) ($r->quantity ?? 0);
            $compTotalAmount += $amt;
        }

        $sortedBuckets = array_values($typeBuckets);
        usort($sortedBuckets, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        // Maksimal 5 segmen agar bar komposisi tetap rapi (sisanya digabung ke 'Lainnya')
        if (count($sortedBuckets) > 5) {
            $top4 = array_slice($sortedBuckets, 0, 4);
            $others = array_slice($sortedBuckets, 4);
            $otherAmt = 0.0;
            $otherQty = 0;
            foreach ($others as $o) {
                $otherAmt += $o['amount'];
                $otherQty += $o['qty'];
            }
            $top4[] = [
                'key' => 'OTHER',
                'label' => 'Lainnya',
                'amount' => $otherAmt,
                'qty' => $otherQty,
            ];
            $sortedBuckets = $top4;
        }

        $compositionByType = [];
        $remainingPct = 100;
        $bucketCount = count($sortedBuckets);
        foreach ($sortedBuckets as $idx => $b) {
            if ($compTotalAmount <= 0) {
                $pct = 0;
            } elseif ($idx === $bucketCount - 1) {
                $pct = max(0, $remainingPct);
            } else {
                $pct = (int) round(($b['amount'] / $compTotalAmount) * 100);
                if ($pct === 0 && $b['amount'] > 0 && $remainingPct > 1) {
                    $pct = 1;
                }
                $pct = min($pct, $remainingPct);
                $remainingPct -= $pct;
            }

            $compositionByType[] = [
                'key' => $b['key'],
                'label' => $b['label'],
                'amount' => (int) round($b['amount']),
                'qty' => (int) $b['qty'],
                'pct' => $pct,
            ];
        }

        // 5. Top 5 Produk Terlaris
        $topProducts = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->whereIn('sales_orders.sales_id', $salesIds)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotIn('sales_orders.status', $excludedStatuses)
            ->select(
                'products.id as product_id',
                'products.sku',
                'products.name',
                'products.uom',
                DB::raw('SUM(sales_order_items.quantity) as total_qty'),
                DB::raw('COALESCE(SUM(sales_order_items.subtotal), 0) as total_amount')
            )
            ->groupBy('products.id', 'products.sku', 'products.name', 'products.uom')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_amount')
            ->limit(5)
            ->get()
            ->map(fn ($p) => [
                'product_id' => (int) $p->product_id,
                'sku' => (string) ($p->sku ?? ''),
                'name' => (string) ($p->name ?? ''),
                'uom' => (string) ($p->uom ?: 'pcs'),
                'qty' => (int) ($p->total_qty ?? 0),
                'amount' => (int) round((float) ($p->total_amount ?? 0)),
            ])
            ->values()
            ->all();

        // 6. Top 5 Outlet Kontributor Terbesar (Murni SO Fisik)
        $topOutlets = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->whereIn('sales_orders.sales_id', $salesIds)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotIn('sales_orders.status', $excludedStatuses)
            ->select(
                'customers.id as customer_id',
                'customers.code',
                'customers.name',
                DB::raw('COUNT(*) as trx_count'),
                DB::raw('COALESCE(SUM(sales_orders.grand_total), 0) as total_amount')
            )
            ->groupBy('customers.id', 'customers.code', 'customers.name')
            ->orderByDesc('total_amount')
            ->limit(5)
            ->get()
            ->map(fn ($o) => [
                'customer_id' => (int) $o->customer_id,
                'code' => (string) ($o->code ?? ''),
                'name' => (string) ($o->name ?? ''),
                'trx_count' => (int) $o->trx_count,
                'amount' => (int) round((float) $o->total_amount),
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'sales_level' => $level,
                'scope_label' => $this->scopeLabelFor($level),
                'period' => $period,
                'period_label' => $periodLabel,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'kpi' => [
                    'total_omzet' => $totalOmzet,
                    'fisik_amount' => $fisikAmount,
                    'fisik_qty' => $fisikQty,
                    'fisik_so_count' => $fisikSoCount,
                    'outlet_count' => $outletCount,
                    'deposit_total' => 0,
                    'deposit_la_amount' => 0,
                    'deposit_finpay_amount' => 0,
                    'deposit_count' => 0,
                    'visit_count' => $visitCount,
                    'ec_count' => $ecCount,
                ],
                'chart_title' => $period === '7D' ? 'Omzet Harian (7 Hari)' : "Omzet Mingguan ($periodLabel)",
                'bars' => $bars,
                'composition_by_type' => $compositionByType,
                'composition' => [
                    'fisik_pct' => $totalOmzet > 0 ? 100 : 0,
                    'la_pct' => 0,
                    'finpay_pct' => 0,
                    'fisik_amount' => $fisikAmount,
                    'la_amount' => 0,
                    'finpay_amount' => 0,
                ],
                'top_products' => $topProducts,
                'top_outlets' => $topOutlets,
            ],
        ]);
    }

    private function buildChartBars(
        array $salesIds,
        string $period,
        Carbon $start,
        Carbon $end,
        array $excludedStatuses
    ): array {
        $dateFrom = $start->toDateString();
        $dateTo = $end->toDateString();

        // Kumpulkan omzet harian murni SO Fisik
        $dailyTotals = [];
        $soDaily = DB::table('sales_orders')
            ->whereIn('sales_id', $salesIds)
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', $excludedStatuses)
            ->selectRaw('DATE(order_date) as d, COALESCE(SUM(grand_total), 0) as amt')
            ->groupBy(DB::raw('DATE(order_date)'))
            ->get();

        foreach ($soDaily as $row) {
            $dailyTotals[(string) $row->d] = ($dailyTotals[(string) $row->d] ?? 0.0) + (float) $row->amt;
        }

        $rawBars = [];
        if ($period === '7D') {
            $dayNames = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
            for ($i = 0; $i < 7; $i++) {
                $d = $start->copy()->addDays($i);
                $iso = $d->toDateString();
                $rawBars[] = [
                    'label' => $dayNames[$d->dayOfWeekIso] ?? 'Har',
                    'sub' => $d->format('d/m'),
                    'amount' => (int) round($dailyTotals[$iso] ?? 0),
                ];
            }
        } else {
            // Kelompokkan menjadi Minggu 1 .. Minggu 5 dalam bulan tersebut
            $weeks = [
                1 => ['label' => 'Mgg 1', 'sub' => '1-7', 'amount' => 0.0],
                2 => ['label' => 'Mgg 2', 'sub' => '8-14', 'amount' => 0.0],
                3 => ['label' => 'Mgg 3', 'sub' => '15-21', 'amount' => 0.0],
                4 => ['label' => 'Mgg 4', 'sub' => '22-28', 'amount' => 0.0],
                5 => ['label' => 'Mgg 5', 'sub' => '29-31', 'amount' => 0.0],
            ];
            foreach ($dailyTotals as $iso => $amt) {
                $dayNum = (int) substr($iso, 8, 2);
                $wIdx = min(5, (int) ceil($dayNum / 7));
                $weeks[$wIdx]['amount'] += $amt;
            }
            $maxDay = (int) $end->day;
            $weekCount = min(5, max(1, (int) ceil($maxDay / 7)));
            for ($w = 1; $w <= $weekCount; $w++) {
                $rawBars[] = [
                    'label' => $weeks[$w]['label'],
                    'sub' => $weeks[$w]['sub'],
                    'amount' => (int) round($weeks[$w]['amount']),
                ];
            }
        }

        $maxAmt = 0;
        foreach ($rawBars as $b) {
            if ($b['amount'] > $maxAmt) {
                $maxAmt = $b['amount'];
            }
        }

        return array_map(function ($b) use ($maxAmt) {
            $pct = $maxAmt > 0 ? (int) round(($b['amount'] / $maxAmt) * 100) : 0;
            return [
                'label' => $b['label'],
                'sub' => $b['sub'],
                'amount' => $b['amount'],
                'percent' => $pct,
                'is_peak' => $maxAmt > 0 && $b['amount'] === $maxAmt,
            ];
        }, $rawBars);
    }

    private function resolveScopedSalesIds(object $actor, string $level, int $clusterId): array
    {
        if ($level === 'SALES') {
            return [(int) $actor->id];
        }

        if ($level === 'SPV') {
            return DB::table('sales')
                ->where('status', 'ACTIVE')
                ->where('supervisor_id', (int) $actor->id)
                ->when(!empty($actor->tap_id), fn ($q) => $q->where('tap_id', (int) $actor->tap_id))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($level === 'BM') {
            if (empty($actor->tap_id)) {
                return [];
            }
            return DB::table('sales')
                ->where('status', 'ACTIVE')
                ->where('tap_id', (int) $actor->tap_id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($level === 'GM' && $clusterId > 0) {
            return DB::table('sales')
                ->join('taps', 'sales.tap_id', '=', 'taps.id')
                ->where('sales.status', 'ACTIVE')
                ->where('taps.cluster_id', $clusterId)
                ->pluck('sales.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return [];
    }

    private function resolveContext(Request $request): ?array
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return null;
        }

        $sales = DB::table('sales')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->where('sales.id', $user->sales_id)
            ->select('sales.*', 'taps.name as tap_name', 'taps.cluster_id as tap_cluster_id')
            ->first();

        if (!$sales) {
            return null;
        }

        $level = strtoupper(trim((string) ($sales->sales_level ?? 'SALES')));
        if (!in_array($level, ['SALES', 'SPV', 'BM', 'GM'], true)) {
            $level = 'SALES';
        }

        return [
            'user' => $user,
            'sales' => $sales,
            'level' => $level,
            'cluster_id' => (int) ($sales->tap_cluster_id ?? 0),
        ];
    }

    private function scopeLabelFor(string $level): string
    {
        return match ($level) {
            'SPV' => 'Tim Sales Binaan (1 TAP)',
            'BM' => 'Seluruh Sales (1 TAP)',
            'GM' => 'Seluruh Sales (1 Cluster)',
            default => 'Performa Pribadi',
        };
    }

    private function emptyPayload(string $level, string $period, string $periodLabel, string $dateFrom, string $dateTo): array
    {
        return [
            'sales_level' => $level,
            'scope_label' => $this->scopeLabelFor($level),
            'period' => $period,
            'period_label' => $periodLabel,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'kpi' => [
                'total_omzet' => 0,
                'fisik_amount' => 0,
                'fisik_qty' => 0,
                'fisik_so_count' => 0,
                'outlet_count' => 0,
                'deposit_total' => 0,
                'deposit_la_amount' => 0,
                'deposit_finpay_amount' => 0,
                'deposit_count' => 0,
                'visit_count' => 0,
                'ec_count' => 0,
            ],
            'chart_title' => $period === '7D' ? 'Omzet Harian (7 Hari)' : "Omzet Mingguan ($periodLabel)",
            'bars' => [],
            'composition_by_type' => [],
            'composition' => [
                'fisik_pct' => 0,
                'la_pct' => 0,
                'finpay_pct' => 0,
                'fisik_amount' => 0,
                'la_amount' => 0,
                'finpay_amount' => 0,
            ],
            'top_products' => [],
            'top_outlets' => [],
        ];
    }
}
