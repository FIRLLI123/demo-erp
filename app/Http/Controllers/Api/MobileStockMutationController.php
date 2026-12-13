<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileStockMutationController extends Controller
{
    /**
     * GET /api/mobile/stock-mutations/filters
     * Mengembalikan opsi filter (TAP, SPV, Sales, Gudang MAIN/INVENTORY) sesuai level jabatan.
     */
    public function filters(Request $request): JsonResponse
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

        $taps = [];
        $supervisors = [];
        $salesList = [];
        $nonSalesWarehouses = [];
        $ownWarehouseName = '';

        if ($level === 'SALES') {
            $wh = DB::table('warehouses')
                ->where('sales_id', (int) $actor->id)
                ->where('status', 'ACTIVE')
                ->orderBy('id')
                ->first();
            $ownWarehouseName = $wh ? (string) $wh->name : ('Gudang ' . $actor->name);
        } elseif ($level === 'SPV') {
            $tapId = (int) ($actor->tap_id ?? 0);
            $salesList = DB::table('sales')
                ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                ->where('sales.status', 'ACTIVE')
                ->where('sales.supervisor_id', (int) $actor->id)
                ->when($tapId > 0, fn ($q) => $q->where('sales.tap_id', $tapId))
                ->select('sales.id', 'sales.code', 'sales.name', 'sales.tap_id', 'taps.name as tap_name', 'sales.supervisor_id')
                ->orderBy('sales.name')
                ->get()
                ->map(fn ($s) => [
                    'id' => (int) $s->id,
                    'code' => (string) ($s->code ?? ''),
                    'name' => (string) ($s->name ?? ''),
                    'tap_id' => $s->tap_id ? (int) $s->tap_id : null,
                    'tap_name' => (string) ($s->tap_name ?? ''),
                    'supervisor_id' => $s->supervisor_id ? (int) $s->supervisor_id : null,
                ])
                ->values()
                ->all();

            if ($tapId > 0) {
                $nonSalesWarehouses = DB::table('warehouses')
                    ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
                    ->where('warehouses.status', 'ACTIVE')
                    ->where('warehouses.tap_id', $tapId)
                    ->whereIn('warehouses.type', ['MAIN', 'INVENTORY'])
                    ->select('warehouses.id', 'warehouses.code', 'warehouses.name', 'warehouses.type', 'warehouses.tap_id', 'taps.name as tap_name')
                    ->orderBy('warehouses.type')
                    ->orderBy('warehouses.name')
                    ->get()
                    ->map(fn ($w) => [
                        'id' => (int) $w->id,
                        'code' => (string) ($w->code ?? ''),
                        'name' => (string) ($w->name ?? ''),
                        'type' => (string) ($w->type ?? ''),
                        'tap_id' => $w->tap_id ? (int) $w->tap_id : null,
                        'tap_name' => (string) ($w->tap_name ?? ''),
                    ])
                    ->values()
                    ->all();
            }
        } elseif ($level === 'BM') {
            $tapId = (int) ($actor->tap_id ?? 0);
            if ($tapId > 0) {
                $supervisors = DB::table('sales')
                    ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                    ->where('sales.status', 'ACTIVE')
                    ->where('sales.tap_id', $tapId)
                    ->whereRaw("UPPER(TRIM(sales.sales_level)) = 'SPV'")
                    ->select('sales.id', 'sales.code', 'sales.name', 'sales.tap_id', 'taps.name as tap_name')
                    ->orderBy('sales.name')
                    ->get()
                    ->map(fn ($s) => [
                        'id' => (int) $s->id,
                        'code' => (string) ($s->code ?? ''),
                        'name' => (string) ($s->name ?? ''),
                        'tap_id' => (int) $s->tap_id,
                        'tap_name' => (string) ($s->tap_name ?? ''),
                    ])
                    ->values()
                    ->all();

                $salesList = DB::table('sales')
                    ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                    ->where('sales.status', 'ACTIVE')
                    ->where('sales.tap_id', $tapId)
                    ->where(function ($q) {
                        $q->whereNull('sales.sales_level')
                            ->orWhereRaw("UPPER(TRIM(sales.sales_level)) = 'SALES'");
                    })
                    ->select('sales.id', 'sales.code', 'sales.name', 'sales.tap_id', 'taps.name as tap_name', 'sales.supervisor_id')
                    ->orderBy('sales.name')
                    ->get()
                    ->map(fn ($s) => [
                        'id' => (int) $s->id,
                        'code' => (string) ($s->code ?? ''),
                        'name' => (string) ($s->name ?? ''),
                        'tap_id' => (int) $s->tap_id,
                        'tap_name' => (string) ($s->tap_name ?? ''),
                        'supervisor_id' => $s->supervisor_id ? (int) $s->supervisor_id : null,
                    ])
                    ->values()
                    ->all();

                $nonSalesWarehouses = DB::table('warehouses')
                    ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
                    ->where('warehouses.status', 'ACTIVE')
                    ->where('warehouses.tap_id', $tapId)
                    ->whereIn('warehouses.type', ['MAIN', 'INVENTORY'])
                    ->select('warehouses.id', 'warehouses.code', 'warehouses.name', 'warehouses.type', 'warehouses.tap_id', 'taps.name as tap_name')
                    ->orderBy('warehouses.type')
                    ->orderBy('warehouses.name')
                    ->get()
                    ->map(fn ($w) => [
                        'id' => (int) $w->id,
                        'code' => (string) ($w->code ?? ''),
                        'name' => (string) ($w->name ?? ''),
                        'type' => (string) ($w->type ?? ''),
                        'tap_id' => $w->tap_id ? (int) $w->tap_id : null,
                        'tap_name' => (string) ($w->tap_name ?? ''),
                    ])
                    ->values()
                    ->all();
            }
        } elseif ($level === 'GM' && $clusterId > 0) {
            $taps = DB::table('taps')
                ->where('cluster_id', $clusterId)
                ->where('status', 'ACTIVE')
                ->select('id', 'name')
                ->orderBy('name')
                ->get()
                ->map(fn ($t) => [
                    'id' => (int) $t->id,
                    'name' => (string) $t->name,
                ])
                ->values()
                ->all();

            $tapIds = array_column($taps, 'id');
            if (!empty($tapIds)) {
                $supervisors = DB::table('sales')
                    ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                    ->where('sales.status', 'ACTIVE')
                    ->whereIn('sales.tap_id', $tapIds)
                    ->whereRaw("UPPER(TRIM(sales.sales_level)) = 'SPV'")
                    ->select('sales.id', 'sales.code', 'sales.name', 'sales.tap_id', 'taps.name as tap_name')
                    ->orderBy('taps.name')
                    ->orderBy('sales.name')
                    ->get()
                    ->map(fn ($s) => [
                        'id' => (int) $s->id,
                        'code' => (string) ($s->code ?? ''),
                        'name' => (string) ($s->name ?? ''),
                        'tap_id' => $s->tap_id ? (int) $s->tap_id : null,
                        'tap_name' => (string) ($s->tap_name ?? ''),
                    ])
                    ->values()
                    ->all();

                $salesList = DB::table('sales')
                    ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                    ->where('sales.status', 'ACTIVE')
                    ->whereIn('sales.tap_id', $tapIds)
                    ->where(function ($q) {
                        $q->whereNull('sales.sales_level')
                            ->orWhereRaw("UPPER(TRIM(sales.sales_level)) = 'SALES'");
                    })
                    ->select('sales.id', 'sales.code', 'sales.name', 'sales.tap_id', 'taps.name as tap_name', 'sales.supervisor_id')
                    ->orderBy('taps.name')
                    ->orderBy('sales.name')
                    ->get()
                    ->map(fn ($s) => [
                        'id' => (int) $s->id,
                        'code' => (string) ($s->code ?? ''),
                        'name' => (string) ($s->name ?? ''),
                        'tap_id' => $s->tap_id ? (int) $s->tap_id : null,
                        'tap_name' => (string) ($s->tap_name ?? ''),
                        'supervisor_id' => $s->supervisor_id ? (int) $s->supervisor_id : null,
                    ])
                    ->values()
                    ->all();

                $nonSalesWarehouses = DB::table('warehouses')
                    ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
                    ->where('warehouses.status', 'ACTIVE')
                    ->whereIn('warehouses.tap_id', $tapIds)
                    ->whereIn('warehouses.type', ['MAIN', 'INVENTORY'])
                    ->select('warehouses.id', 'warehouses.code', 'warehouses.name', 'warehouses.type', 'warehouses.tap_id', 'taps.name as tap_name')
                    ->orderBy('taps.name')
                    ->orderBy('warehouses.type')
                    ->orderBy('warehouses.name')
                    ->get()
                    ->map(fn ($w) => [
                        'id' => (int) $w->id,
                        'code' => (string) ($w->code ?? ''),
                        'name' => (string) ($w->name ?? ''),
                        'type' => (string) ($w->type ?? ''),
                        'tap_id' => $w->tap_id ? (int) $w->tap_id : null,
                        'tap_name' => (string) ($w->tap_name ?? ''),
                    ])
                    ->values()
                    ->all();
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'sales_level' => $level,
                'scope_label' => $this->scopeLabelFor($level),
                'own_warehouse_name' => $ownWarehouseName,
                'taps' => $taps,
                'supervisors' => $supervisors,
                'sales_list' => $salesList,
                'non_sales_warehouses' => $nonSalesWarehouses,
            ],
        ]);
    }

    /**
     * GET /api/mobile/stock-mutations
     * Menampilkan daftar mutasi stok + summary (Masuk, Keluar, Total Transaksi) sesuai hak akses level jabatan.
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

        // 1. Tanggal & Rentang
        $now = Carbon::now('Asia/Jakarta');
        $range = strtoupper(trim((string) $request->query('range', '7D')));
        if (!in_array($range, ['TODAY', '7D', '30D', 'CUSTOM'], true)) {
            $range = '7D';
        }

        if ($range === 'TODAY') {
            $dateFrom = $now->toDateString();
            $dateTo = $now->toDateString();
        } elseif ($range === '30D') {
            $dateFrom = $now->copy()->subDays(29)->toDateString();
            $dateTo = $now->toDateString();
        } elseif ($range === 'CUSTOM') {
            $rawFrom = trim((string) $request->query('start_date', ''));
            $rawTo = trim((string) $request->query('end_date', ''));
            $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawFrom) ? $rawFrom : $now->copy()->subDays(6)->toDateString();
            $dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTo) ? $rawTo : $now->toDateString();
            if ($dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }
        } else {
            $dateFrom = $now->copy()->subDays(6)->toDateString();
            $dateTo = $now->toDateString();
        }

        // 2. Tentukan daftar warehouse_id yang boleh dilihat berdasarkan level jabatan + filter
        $allowedWarehouseIds = $this->resolveAllowedWarehouseIds(
            request: $request,
            actor: $actor,
            level: $level,
            clusterId: $clusterId
        );

        $mutationType = strtoupper(trim((string) $request->query('mutation_type', 'ALL')));
        if (!in_array($mutationType, ['ALL', 'IN', 'OUT'], true)) {
            $mutationType = 'ALL';
        }

        $keyword = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(10, (int) $request->query('per_page', 25)));

        if (empty($allowedWarehouseIds)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'sales_level' => $level,
                    'scope_label' => $this->scopeLabelFor($level),
                    'range' => $range,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'summary' => [
                        'total_in' => 0,
                        'total_out' => 0,
                        'total_rows' => 0,
                    ],
                    'items' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => $perPage,
                        'total' => 0,
                        'has_more' => false,
                    ],
                ],
            ]);
        }

        $baseQuery = DB::table('stock_mutations')
            ->join('products', 'stock_mutations.product_id', '=', 'products.id')
            ->join('warehouses', 'stock_mutations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->leftJoin('sales', 'warehouses.sales_id', '=', 'sales.id')
            ->whereIn('stock_mutations.warehouse_id', $allowedWarehouseIds)
            ->whereBetween('stock_mutations.date', [$dateFrom, $dateTo]);

        if ($mutationType !== 'ALL') {
            $baseQuery->where('stock_mutations.mutation_type', $mutationType);
        }

        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $baseQuery->where(function ($sub) use ($like) {
                $sub->where('products.name', 'like', $like)
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhere('stock_mutations.doc_number', 'like', $like)
                    ->orWhere('stock_mutations.doc_type', 'like', $like)
                    ->orWhere('stock_mutations.notes', 'like', $like)
                    ->orWhere('warehouses.name', 'like', $like)
                    ->orWhere('sales.name', 'like', $like);
            });
        }

        // 3. Summary agregat (Masuk, Keluar, Total Baris)
        $agg = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as total_rows,
                COALESCE(SUM(CASE WHEN stock_mutations.mutation_type = 'IN' THEN stock_mutations.quantity ELSE 0 END), 0) as total_in,
                COALESCE(SUM(CASE WHEN stock_mutations.mutation_type = 'OUT' THEN stock_mutations.quantity ELSE 0 END), 0) as total_out
            ")
            ->first();

        $totalRows = (int) ($agg->total_rows ?? 0);
        $totalIn = (int) ($agg->total_in ?? 0);
        $totalOut = (int) ($agg->total_out ?? 0);
        $lastPage = max(1, (int) ceil($totalRows / $perPage));
        $offset = ($page - 1) * $perPage;

        // 4. Data halaman ini
        $rows = (clone $baseQuery)
            ->select(
                'stock_mutations.id',
                'stock_mutations.date',
                'stock_mutations.doc_type',
                'stock_mutations.doc_number',
                'stock_mutations.mutation_type',
                'stock_mutations.quantity',
                'stock_mutations.balance_after',
                'stock_mutations.notes',
                'stock_mutations.created_at',
                'products.id as product_id',
                'products.sku as product_sku',
                'products.name as product_name',
                'products.uom as product_uom',
                'warehouses.id as warehouse_id',
                'warehouses.code as warehouse_code',
                'warehouses.name as warehouse_name',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'sales.name as sales_name'
            )
            ->orderByDesc('stock_mutations.date')
            ->orderByDesc('stock_mutations.id')
            ->offset($offset)
            ->limit($perPage)
            ->get();

        $items = $rows->map(function ($r) {
            $timeStr = !empty($r->created_at)
                ? Carbon::parse($r->created_at)->timezone('Asia/Jakarta')->format('H:i')
                : '';

            return [
                'id' => (int) $r->id,
                'date' => (string) $r->date,
                'time' => $timeStr,
                'doc_type' => (string) ($r->doc_type ?? ''),
                'doc_number' => (string) ($r->doc_number ?? ''),
                'mutation_type' => strtoupper((string) ($r->mutation_type ?? 'IN')),
                'quantity' => (int) ($r->quantity ?? 0),
                'balance_after' => (int) ($r->balance_after ?? 0),
                'notes' => (string) ($r->notes ?? ''),
                'product_id' => (int) $r->product_id,
                'product_sku' => (string) ($r->product_sku ?? ''),
                'product_name' => (string) ($r->product_name ?? ''),
                'uom' => (string) ($r->product_uom ?: 'pcs'),
                'warehouse_id' => (int) $r->warehouse_id,
                'warehouse_code' => (string) ($r->warehouse_code ?? ''),
                'warehouse_name' => (string) ($r->warehouse_name ?? ''),
                'warehouse_type' => strtoupper((string) ($r->warehouse_type ?? 'SALES')),
                'tap_name' => (string) ($r->tap_name ?? ''),
                'sales_name' => (string) ($r->sales_name ?? ''),
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'sales_level' => $level,
                'scope_label' => $this->scopeLabelFor($level),
                'range' => $range,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'summary' => [
                    'total_in' => $totalIn,
                    'total_out' => $totalOut,
                    'total_rows' => $totalRows,
                ],
                'items' => $items,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $totalRows,
                    'has_more' => $page < $lastPage,
                ],
            ],
        ]);
    }

    /**
     * GET /api/mobile/stock-balances
     * Menampilkan stok item per gudang / gabungan gudang sesuai level jabatan (SALES/SPV/BM/GM)
     * termasuk Gudang MAIN & INVENTORY untuk BM/GM, dan opsi include_zero (tampilkan stok 0).
     */
    public function balances(Request $request): JsonResponse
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
        $todayDate = Carbon::now('Asia/Jakarta')->toDateString();

        $allowedWarehouseIds = $this->resolveAllowedWarehouseIds(
            request: $request,
            actor: $actor,
            level: $level,
            clusterId: $clusterId,
            allowSpvTapWarehouses: true
        );

        $includeZero = filter_var($request->query('include_zero', false), FILTER_VALIDATE_BOOLEAN);
        $typeFilter = strtoupper(trim((string) $request->query('type', 'ALL')));
        $keyword = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(10, (int) $request->query('per_page', 25)));

        if (empty($allowedWarehouseIds)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'sales_level' => $level,
                    'scope_label' => $this->scopeLabelFor($level, true),
                    'warehouse_count' => 0,
                    'summary' => [
                        'total_qty' => 0,
                        'total_sku' => 0,
                        'low_stock_count' => 0,
                        'expired_count' => 0,
                    ],
                    'product_types' => [],
                    'items' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => $perPage,
                        'total' => 0,
                        'has_more' => false,
                    ],
                ],
            ]);
        }

        // Ambil seluruh baris stock_balances pada gudang yang diizinkan
        $rows = DB::table('stock_balances')
            ->join('products', 'stock_balances.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->join('warehouses', 'stock_balances.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->whereIn('stock_balances.warehouse_id', $allowedWarehouseIds)
            ->where('products.status', 'ACTIVE')
            ->select(
                'stock_balances.product_id',
                'stock_balances.warehouse_id',
                'stock_balances.quantity',
                'stock_balances.reserved_quantity',
                'products.sku',
                'products.name as product_name',
                'products.type as product_type',
                'products.uom',
                'products.min_stock',
                'products.expired_date',
                'product_categories.code as category_code',
                'product_categories.name as category_name',
                'warehouses.name as warehouse_name',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name'
            )
            ->get();

        // Agregasi per produk
        $byProduct = [];
        foreach ($rows as $r) {
            $pid = (int) $r->product_id;
            $qty = (int) ($r->quantity ?? 0);
            $reserved = (int) ($r->reserved_quantity ?? 0);
            $avail = max(0, $qty - $reserved);

            if (!isset($byProduct[$pid])) {
                $typeKey = strtoupper(trim((string) ($r->category_code ?: ($r->product_type ?: 'LAINNYA'))));
                $typeLabel = trim((string) ($r->category_name ?: ($r->product_type ?: 'Lainnya')));
                $expDate = !empty($r->expired_date) ? (string) $r->expired_date : null;
                $isExpired = $expDate !== null && $expDate < $todayDate;

                $byProduct[$pid] = [
                    'product_id' => $pid,
                    'sku' => (string) ($r->sku ?? ''),
                    'product_name' => (string) ($r->product_name ?? ''),
                    'type_key' => $typeKey,
                    'type_label' => $typeLabel,
                    'uom' => (string) ($r->uom ?: 'pcs'),
                    'min_stock' => (int) ($r->min_stock ?? 0),
                    'expired_date' => $expDate,
                    'is_expired' => $isExpired,
                    'total_qty' => 0,
                    'reserved_qty' => 0,
                    'available_qty' => 0,
                    'warehouses' => [],
                ];
            }

            $byProduct[$pid]['total_qty'] += $qty;
            $byProduct[$pid]['reserved_qty'] += $reserved;
            $byProduct[$pid]['available_qty'] += $avail;

            if ($avail > 0 || $includeZero) {
                $byProduct[$pid]['warehouses'][] = [
                    'warehouse_id' => (int) $r->warehouse_id,
                    'warehouse_name' => (string) ($r->warehouse_name ?? ''),
                    'warehouse_type' => strtoupper((string) ($r->warehouse_type ?? 'SALES')),
                    'tap_name' => (string) ($r->tap_name ?? ''),
                    'quantity' => $qty,
                    'available_qty' => $avail,
                ];
            }
        }

        // Filter include_zero & hitung summary global (sebelum filter tab tipe/keyword)
        $allProducts = [];
        $typeCounter = [];
        $totalQtyAll = 0;
        $totalSkuAll = 0;
        $lowStockCount = 0;
        $expiredCount = 0;

        foreach ($byProduct as $p) {
            if (!$includeZero && $p['available_qty'] <= 0) {
                continue;
            }

            $isLow = !$p['is_expired']
                && $p['available_qty'] > 0
                && $p['min_stock'] > 0
                && $p['available_qty'] <= $p['min_stock'];
            $p['is_low_stock'] = $isLow;

            // Urutkan breakdown gudang dari qty terbanyak
            usort($p['warehouses'], fn ($a, $b) => $b['available_qty'] <=> $a['available_qty']);

            $allProducts[] = $p;
            $totalQtyAll += $p['available_qty'];
            $totalSkuAll++;
            if ($p['is_expired']) {
                $expiredCount++;
            } else {
                if ($isLow) {
                    $lowStockCount++;
                }
                $tk = $p['type_key'];
                if (!isset($typeCounter[$tk])) {
                    $typeCounter[$tk] = [
                        'key' => $tk,
                        'label' => $p['type_label'],
                        'count' => 0,
                    ];
                }
                $typeCounter[$tk]['count']++;
            }
        }

        $productTypes = array_values($typeCounter);
        usort($productTypes, fn ($a, $b) => strcasecmp($a['label'], $b['label']));

        // Terapkan filter tab tipe & keyword pencarian
        $filtered = array_values(array_filter($allProducts, function ($p) use ($typeFilter, $keyword) {
            if ($typeFilter === 'EXPIRED') {
                if (!$p['is_expired']) {
                    return false;
                }
            } elseif ($typeFilter !== 'ALL' && $typeFilter !== '') {
                if ($p['is_expired'] || $p['type_key'] !== $typeFilter) {
                    return false;
                }
            }

            if ($keyword !== '') {
                $q = mb_strtolower($keyword);
                $hay = mb_strtolower($p['sku'] . ' ' . $p['product_name'] . ' ' . $p['type_label']);
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }

            return true;
        }));

        // Urutkan: stok > 0 dulu, qty terbesar dulu, lalu nama A-Z
        usort($filtered, function ($a, $b) {
            if ($a['available_qty'] !== $b['available_qty']) {
                return $b['available_qty'] <=> $a['available_qty'];
            }
            return strcasecmp($a['product_name'], $b['product_name']);
        });

        $totalFiltered = count($filtered);
        $lastPage = max(1, (int) ceil($totalFiltered / $perPage));
        $offset = ($page - 1) * $perPage;
        $pagedItems = array_slice($filtered, $offset, $perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_level' => $level,
                'scope_label' => $this->scopeLabelFor($level, true),
                'warehouse_count' => count($allowedWarehouseIds),
                'summary' => [
                    'total_qty' => $totalQtyAll,
                    'total_sku' => $totalSkuAll,
                    'low_stock_count' => $lowStockCount,
                    'expired_count' => $expiredCount,
                ],
                'product_types' => $productTypes,
                'items' => $pagedItems,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $totalFiltered,
                    'has_more' => $page < $lastPage,
                ],
            ],
        ]);
    }

    private function resolveAllowedWarehouseIds(
        Request $request,
        object $actor,
        string $level,
        int $clusterId,
        bool $allowSpvTapWarehouses = false
    ): array {
        $filterTapId = (int) $request->query('tap_id', 0);
        $filterSpvId = (int) $request->query('spv_id', 0);
        $filterSalesId = (int) $request->query('sales_id', 0);
        $filterWarehouseId = (int) $request->query('warehouse_id', 0);
        $filterWhType = strtoupper(trim((string) $request->query('warehouse_type', 'ALL')));
        if (!in_array($filterWhType, ['ALL', 'MAIN', 'INVENTORY', 'SALES'], true)) {
            $filterWhType = 'ALL';
        }

        // 1. SALES: hanya gudang milik sendiri
        if ($level === 'SALES') {
            return DB::table('warehouses')
                ->where('sales_id', (int) $actor->id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        // 2. SPV: gudang SALES milik anak buah binaan (1 TAP)
        //    + (khusus menu Stok) gudang MAIN & INVENTORY pada TAP SPV tersebut
        if ($level === 'SPV') {
            $tapId = (int) ($actor->tap_id ?? 0);
            $teamSalesIds = DB::table('sales')
                ->where('status', 'ACTIVE')
                ->where('supervisor_id', (int) $actor->id)
                ->when($tapId > 0, fn ($q) => $q->where('tap_id', $tapId))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (!$allowSpvTapWarehouses) {
                if (empty($teamSalesIds)) {
                    return [];
                }
                if ($filterSalesId > 0) {
                    if (!in_array($filterSalesId, $teamSalesIds, true)) {
                        return [];
                    }
                    $teamSalesIds = [$filterSalesId];
                }
                return DB::table('warehouses')
                    ->where('type', 'SALES')
                    ->whereIn('sales_id', $teamSalesIds)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            // Khusus menu Stok: SPV dapat melihat MAIN, INVENTORY pada TAP-nya + gudang SALES binaannya
            $tapNonSalesWhIds = $tapId > 0
                ? DB::table('warehouses')
                    ->where('tap_id', $tapId)
                    ->whereIn('type', ['MAIN', 'INVENTORY'])
                    ->where('status', 'ACTIVE')
                    ->when(
                        in_array($filterWhType, ['MAIN', 'INVENTORY'], true),
                        fn ($q) => $q->where('type', $filterWhType)
                    )
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            if ($filterWarehouseId > 0) {
                return in_array($filterWarehouseId, $tapNonSalesWhIds, true)
                    ? [$filterWarehouseId]
                    : [];
            }

            if ($filterSalesId > 0) {
                if (!in_array($filterSalesId, $teamSalesIds, true)) {
                    return [];
                }
                return DB::table('warehouses')
                    ->where('type', 'SALES')
                    ->where('sales_id', $filterSalesId)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            if (in_array($filterWhType, ['MAIN', 'INVENTORY'], true)) {
                return $tapNonSalesWhIds;
            }

            $salesWhIds = !empty($teamSalesIds)
                ? DB::table('warehouses')
                    ->where('type', 'SALES')
                    ->whereIn('sales_id', $teamSalesIds)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            if ($filterWhType === 'SALES') {
                return $salesWhIds;
            }

            return array_values(array_unique(array_merge($tapNonSalesWhIds, $salesWhIds)));
        }

        // 3. BM (1 TAP) & GM (semua TAP dalam 1 Cluster): termasuk MAIN, INVENTORY, SALES
        $allowedTapIds = [];
        if ($level === 'BM') {
            if (!empty($actor->tap_id)) {
                $allowedTapIds = [(int) $actor->tap_id];
            }
        } elseif ($level === 'GM' && $clusterId > 0) {
            $allowedTapIds = DB::table('taps')
                ->where('cluster_id', $clusterId)
                ->where('status', 'ACTIVE')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if (empty($allowedTapIds)) {
            return [];
        }

        if ($level === 'GM' && $filterTapId > 0) {
            if (!in_array($filterTapId, $allowedTapIds, true)) {
                return [];
            }
            $allowedTapIds = [$filterTapId];
        }

        $whQuery = DB::table('warehouses')
            ->whereIn('warehouses.tap_id', $allowedTapIds)
            ->whereIn('warehouses.type', ['MAIN', 'INVENTORY', 'SALES']);

        if ($filterWarehouseId > 0) {
            $whQuery->where('warehouses.id', $filterWarehouseId);
        } else {
            if ($filterWhType !== 'ALL') {
                $whQuery->where('warehouses.type', $filterWhType);
            }

            if ($filterSalesId > 0) {
                $whQuery->where('warehouses.type', 'SALES')
                    ->where('warehouses.sales_id', $filterSalesId);
            } elseif ($filterSpvId > 0) {
                $spvSalesIds = DB::table('sales')
                    ->where('supervisor_id', $filterSpvId)
                    ->whereIn('tap_id', $allowedTapIds)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if (empty($spvSalesIds)) {
                    return [];
                }
                $whQuery->where('warehouses.type', 'SALES')
                    ->whereIn('warehouses.sales_id', $spvSalesIds);
            }
        }

        return $whQuery->pluck('warehouses.id')
            ->map(fn ($id) => (int) $id)
            ->all();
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

    private function scopeLabelFor(string $level, bool $includeSpvTapWarehouses = false): string
    {
        return match ($level) {
            'SPV' => $includeSpvTapWarehouses
                ? 'Gudang MAIN, INVENTORY & Tim Sales (1 TAP)'
                : 'Gudang Tim Sales Binaan (1 TAP)',
            'BM' => 'Gudang MAIN, INVENTORY & Sales (1 TAP)',
            'GM' => 'Gudang MAIN, INVENTORY & Sales (1 Cluster)',
            default => 'Gudang Sales Pribadi Anda',
        };
    }
}
