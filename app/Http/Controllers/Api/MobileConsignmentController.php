<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class MobileConsignmentController extends Controller
{
    /**
     * GET /api/mobile/consignments?tab=open|history&q=&sales_id=
     * Daftar konsinyasi sesuai scope level jabatan:
     * - SALES : milik pribadi (bisa buat, SO, retur)
     * - SPV   : tim sales binaan (1 TAP) — Read-Only
     * - BM    : seluruh sales (1 TAP) — Read-Only
     * - GM    : seluruh sales (1 Cluster) — Read-Only
     */
    public function index(Request $request): JsonResponse
    {
        $ctx = $this->resolveContext($request);
        if ($ctx === null) {
            return $this->salesNotFoundResponse();
        }

        $actor = $ctx['sales'];
        $level = $ctx['level'];
        $clusterId = $ctx['cluster_id'];
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        $tab = strtolower(trim((string) $request->query('tab', 'open')));
        if (!in_array($tab, ['open', 'history'], true)) {
            $tab = 'open';
        }
        $q = trim((string) $request->query('q', ''));
        $filterSalesId = (int) $request->query('sales_id', 0);

        $scopedSales = $this->resolveScopedSalesRows($actor, $level, $clusterId);
        $scopedSalesIds = array_column($scopedSales, 'id');

        if (empty($scopedSalesIds)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'sales_level' => $level,
                    'scope_label' => $this->scopeLabelFor($level),
                    'can_create' => $level === 'SALES',
                    'sales_options' => [],
                    'summary' => [
                        'open_count' => 0,
                        'expired_count' => 0,
                        'open_qty' => 0,
                        'open_estimated_total' => 0,
                    ],
                    'items' => [],
                ],
            ]);
        }

        $targetSalesIds = $scopedSalesIds;
        if ($level !== 'SALES' && $filterSalesId > 0 && in_array($filterSalesId, $scopedSalesIds, true)) {
            $targetSalesIds = [$filterSalesId];
        }

        // Summary selalu dari konsinyasi OPEN pada scope terpilih
        $openRows = DB::table('consignments')
            ->whereIn('sales_id', $targetSalesIds)
            ->where('status', 'OPEN')
            ->select('total_qty', 'estimated_total', 'expired_date')
            ->get();

        $openCount = $openRows->count();
        $expiredCount = 0;
        $openQty = 0;
        $openEstTotal = 0.0;
        foreach ($openRows as $r) {
            $openQty += (int) $r->total_qty;
            $openEstTotal += (float) $r->estimated_total;
            if (!empty($r->expired_date) && (string) $r->expired_date < $todayStr) {
                $expiredCount++;
            }
        }

        $query = DB::table('consignments')
            ->join('customers', 'consignments.customer_id', '=', 'customers.id')
            ->join('sales', 'consignments.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'consignments.tap_id', '=', 'taps.id')
            ->leftJoin('sales_orders', 'consignments.sales_order_id', '=', 'sales_orders.id')
            ->whereIn('consignments.sales_id', $targetSalesIds)
            ->select(
                'consignments.*',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'customers.address as customer_address',
                'customers.nomor_rs as customer_nomor_rs',
                'customers.digipos_id as customer_digipos_id',
                'sales.name as sales_name',
                'sales.code as sales_code',
                'taps.name as tap_name',
                'sales_orders.doc_number as so_number',
                'sales_orders.grand_total as so_grand_total'
            );

        if ($tab === 'open') {
            $query->where('consignments.status', 'OPEN');
        } else {
            $query->where('consignments.status', '!=', 'OPEN');
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('consignments.doc_number', 'like', $like)
                    ->orWhere('consignments.return_doc_number', 'like', $like)
                    ->orWhere('customers.name', 'like', $like)
                    ->orWhere('customers.code', 'like', $like)
                    ->orWhere('customers.nomor_rs', 'like', $like)
                    ->orWhere('sales.name', 'like', $like);
            });
        }

        $rows = $tab === 'open'
            ? $query->orderBy('consignments.expired_date')->orderByDesc('consignments.id')->limit(100)->get()
            : $query->orderByDesc('consignments.settled_at')->orderByDesc('consignments.id')->limit(100)->get();

        $formatted = $this->formatConsignments($rows, $todayStr);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_level' => $level,
                'scope_label' => $this->scopeLabelFor($level),
                'can_create' => $level === 'SALES',
                'sales_options' => $level === 'SALES' ? [] : $scopedSales,
                'summary' => [
                    'open_count' => $openCount,
                    'expired_count' => $expiredCount,
                    'open_qty' => $openQty,
                    'open_estimated_total' => (int) round($openEstTotal),
                ],
                'items' => $formatted,
            ],
        ]);
    }

    /**
     * GET /api/mobile/consignments/create-init?q=
     * Khusus SALES: daftar outlet TAP + katalog produk is_consignment=1 yang ada stok di gudang sales.
     */
    public function createInit(Request $request): JsonResponse
    {
        $ctx = $this->resolveContext($request);
        if ($ctx === null) {
            return $this->salesNotFoundResponse();
        }
        if ($ctx['level'] !== 'SALES') {
            return response()->json([
                'success' => false,
                'message' => 'Pembuatan konsinyasi hanya tersedia untuk level SALES.',
            ], 403);
        }

        $sales = $ctx['sales'];
        $warehouse = $this->resolveSalesWarehouse((int) $sales->id);
        $today = Carbon::now('Asia/Jakarta');
        $todayStr = $today->toDateString();
        $q = trim((string) $request->query('q', ''));

        // Outlet 1 TAP milik sales + flag apakah sudah punya konsinyasi OPEN
        $openByCustomer = DB::table('consignments')
            ->where('status', 'OPEN')
            ->pluck('doc_number', 'customer_id')
            ->all();

        $outletQuery = DB::table('customers')
            ->where('status', 'ACTIVE')
            ->when(!empty($sales->tap_id), fn ($qb) => $qb->where('tap_id', (int) $sales->tap_id));

        if ($q !== '') {
            $like = '%' . $q . '%';
            $outletQuery->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('nomor_rs', 'like', $like)
                    ->orWhere('digipos_id', 'like', $like);
            });
        }

        $outlets = $outletQuery
            ->orderBy('name')
            ->limit(40)
            ->select('id', 'code', 'name', 'address', 'nomor_rs', 'digipos_id')
            ->get()
            ->map(function ($c) use ($openByCustomer) {
                $cid = (int) $c->id;
                return [
                    'id' => $cid,
                    'code' => (string) ($c->code ?? '-'),
                    'name' => (string) ($c->name ?? '-'),
                    'address' => (string) ($c->address ?? ''),
                    'nomor_rs' => $c->nomor_rs ? (string) $c->nomor_rs : null,
                    'digipos_id' => $c->digipos_id ? (string) $c->digipos_id : null,
                    'has_open_consignment' => isset($openByCustomer[$cid]),
                    'open_consignment_number' => isset($openByCustomer[$cid]) ? (string) $openByCustomer[$cid] : null,
                ];
            })
            ->values()
            ->all();

        // Katalog produk: HANYA produk is_consignment = 1 yang punya stok > 0 di gudang sales
        $productsPayload = [];
        $typesMap = [];

        if ($warehouse) {
            $hasReserved = Schema::hasColumn('stock_balances', 'reserved_quantity');
            $stockRows = DB::table('stock_balances')
                ->join('products', 'stock_balances.product_id', '=', 'products.id')
                ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
                ->where('stock_balances.warehouse_id', $warehouse->id)
                ->where('products.status', 'ACTIVE')
                ->where('products.is_consignment', 1)
                ->whereRaw($hasReserved ? '(stock_balances.quantity - COALESCE(stock_balances.reserved_quantity, 0)) > 0' : 'stock_balances.quantity > 0')
                ->when(Schema::hasColumn('products', 'expired_date'), function ($qb) use ($todayStr) {
                    $qb->where(function ($sub) use ($todayStr) {
                        $sub->whereNull('products.expired_date')
                            ->orWhere('products.expired_date', '>=', $todayStr);
                    });
                })
                ->select(
                    'products.id',
                    'products.sku',
                    'products.name',
                    'products.uom',
                    'products.selling_price',
                    'products.category_id',
                    'products.type as raw_type',
                    'product_categories.name as category_name',
                    'stock_balances.quantity',
                    $hasReserved ? 'stock_balances.reserved_quantity' : DB::raw('0 as reserved_quantity')
                )
                ->orderBy('products.category_id')
                ->orderBy('products.name')
                ->get();

            $territory = $this->resolveSalesTerritory($sales);
            $allActivePrices = Schema::hasTable('product_prices')
                ? DB::table('product_prices')
                    ->where('status', 'ACTIVE')
                    ->get()
                    ->groupBy('product_id')
                : collect();

            foreach ($stockRows as $p) {
                $avail = max(0, (int) $p->quantity - (int) ($p->reserved_quantity ?? 0));
                if ($avail <= 0) {
                    continue;
                }

                $unitPrice = $this->resolveProductUnitPrice((int) $p->id, (float) ($p->selling_price ?? 0), $allActivePrices, $territory);
                $tKey = $p->category_id ? ('CAT_' . $p->category_id) : 'OTHER';
                $tLabel = trim((string) ($p->category_name ?: ($p->raw_type ?: 'Lainnya')));
                if (!isset($typesMap[$tKey])) {
                    $typesMap[$tKey] = ['key' => $tKey, 'label' => $tLabel];
                }

                $productsPayload[] = [
                    'id' => (int) $p->id,
                    'sku' => (string) ($p->sku ?? '-'),
                    'name' => (string) ($p->name ?? '-'),
                    'uom' => (string) ($p->uom ?: 'pcs'),
                    'type_key' => $tKey,
                    'type_label' => $tLabel,
                    'stock' => $avail,
                    'unit_price' => (int) round($unitPrice),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'warehouse_name' => $warehouse ? (string) $warehouse->name : null,
                'default_expired_date' => $today->copy()->addDays(7)->toDateString(),
                'min_expired_date' => $todayStr,
                'outlets' => $outlets,
                'product_types' => array_values($typesMap),
                'products' => $productsPayload,
            ],
        ]);
    }

    /**
     * POST /api/mobile/consignments/submit
     * Khusus SALES: buat konsinyasi baru (KN/...) — potong stok gudang sales langsung, belum jadi SO/AR.
     */
    public function submit(Request $request): JsonResponse
    {
        $ctx = $this->resolveContext($request);
        if ($ctx === null) {
            return $this->salesNotFoundResponse();
        }
        if ($ctx['level'] !== 'SALES') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya level SALES yang dapat membuat konsinyasi.',
            ], 403);
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];
        $warehouse = $this->resolveSalesWarehouse((int) $sales->id);
        if (!$warehouse) {
            return response()->json([
                'success' => false,
                'message' => 'Gudang kanvas aktif Anda belum terdaftar.',
            ], 422);
        }

        $today = Carbon::now('Asia/Jakarta');
        $todayStr = $today->toDateString();

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'expired_date' => 'required|date|after_or_equal:' . $todayStr,
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
            'photo_base64' => 'required|string|min:100',
            'notes' => 'nullable|string|max:255',
        ], [
            'expired_date.after_or_equal' => 'Tanggal expired konsinyasi minimal hari ini.',
            'items.required' => 'Pilih minimal 1 item konsinyasi.',
            'photo_base64.required' => 'Foto bukti penitipan dari kamera wajib diambil.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $customerId = (int) $request->input('customer_id');
        $expiredDate = (string) $request->input('expired_date');
        $notes = trim((string) $request->input('notes', ''));
        $rawPhoto = trim((string) $request->input('photo_base64', ''));

        // Decode & validasi foto bukti kamera sebelum transaksi DB
        if (str_contains($rawPhoto, ',')) {
            $rawPhoto = substr($rawPhoto, strpos($rawPhoto, ',') + 1);
        }
        $photoBytes = base64_decode($rawPhoto, true);
        if ($photoBytes === false || strlen($photoBytes) < 100) {
            return response()->json([
                'success' => false,
                'message' => 'Format foto bukti tidak valid. Silakan ambil foto ulang.',
            ], 422);
        }
        if (strlen($photoBytes) > 4 * 1024 * 1024) {
            return response()->json([
                'success' => false,
                'message' => 'Ukuran foto terlalu besar (maksimal 4 MB).',
            ], 422);
        }

        $customer = DB::table('customers')->where('id', $customerId)->where('status', 'ACTIVE')->first();
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet tidak ditemukan atau tidak aktif.',
            ], 404);
        }

        // Gabungkan qty jika product_id duplikat
        $groupedQty = [];
        foreach ((array) $request->input('items', []) as $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            $qty = (int) ($it['quantity'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $groupedQty[$pid] = ($groupedQty[$pid] ?? 0) + $qty;
            }
        }
        if (empty($groupedQty)) {
            return response()->json([
                'success' => false,
                'message' => 'Daftar item konsinyasi kosong.',
            ], 422);
        }

        $territory = $this->resolveSalesTerritory($sales);
        $allActivePrices = Schema::hasTable('product_prices')
            ? DB::table('product_prices')
                ->where('status', 'ACTIVE')
                ->get()
                ->groupBy('product_id')
            : collect();

        $hasReserved = Schema::hasColumn('stock_balances', 'reserved_quantity');

        DB::beginTransaction();
        try {
            // Aturan 1 outlet = maksimal 1 konsinyasi aktif (OPEN)
            $existingOpen = DB::table('consignments')
                ->where('customer_id', $customerId)
                ->where('status', 'OPEN')
                ->lockForUpdate()
                ->first();

            if ($existingOpen) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Outlet {$customer->name} masih memiliki konsinyasi aktif ({$existingOpen->doc_number}). Selesaikan atau Retur terlebih dahulu.",
                ], 422);
            }

            $products = DB::table('products')
                ->whereIn('id', array_keys($groupedQty))
                ->where('status', 'ACTIVE')
                ->get()
                ->keyBy('id');

            $prepared = [];
            $totalQty = 0;
            $estimatedTotal = 0.0;

            foreach ($groupedQty as $pid => $qty) {
                $prod = $products->get($pid);
                if (!$prod || empty($prod->is_consignment)) {
                    DB::rollBack();
                    $pName = $prod ? $prod->name : "ID #{$pid}";
                    return response()->json([
                        'success' => false,
                        'message' => "Produk {$pName} tidak terdaftar sebagai item Konsinyasi.",
                    ], 422);
                }

                $bal = DB::table('stock_balances')
                    ->where('warehouse_id', $warehouse->id)
                    ->where('product_id', $pid)
                    ->lockForUpdate()
                    ->first();

                $avail = $bal ? max(0, (int) $bal->quantity - ($hasReserved ? (int) ($bal->reserved_quantity ?? 0) : 0)) : 0;
                if ($avail < $qty) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok {$prod->name} di gudang Anda tidak cukup (tersedia {$avail}, diminta {$qty}).",
                    ], 422);
                }

                $unitPrice = $this->resolveProductUnitPrice($pid, (float) ($prod->selling_price ?? 0), $allActivePrices, $territory);
                $totalQty += $qty;
                $estimatedTotal += ($unitPrice * $qty);

                $prepared[] = [
                    'product_id' => $pid,
                    'product_name' => (string) $prod->name,
                    'sku' => (string) ($prod->sku ?? '-'),
                    'uom' => (string) ($prod->uom ?: 'pcs'),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'stock_row_id' => (int) $bal->id,
                    'stock_before' => (int) $bal->quantity,
                ];
            }

            $docContext = [
                'cluster_id' => $ctx['cluster_id'] ?: null,
                'tap_id' => $sales->tap_id ? (int) $sales->tap_id : null,
                'warehouse_id' => (int) $warehouse->id,
            ];
            $knNumber = DocumentNumberService::generate('KN', 'consignments', $docContext, $todayStr);
            $now = Carbon::now('Asia/Jakarta');

            // Simpan file foto bukti ke storage/app/public/consignments/YYYYMM/ (selalu writable di Linux & Windows)
            $monthDir = $now->format('Ym');
            $safeCode = preg_replace('/[^A-Za-z0-9\-]/', '_', $knNumber);
            $fileName = "{$safeCode}_" . $now->format('His') . '.jpg';

            $storageDir = storage_path("app/public/consignments/{$monthDir}");
            if (!is_dir($storageDir) && !@mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
                throw new \RuntimeException("Direktori penyimpanan foto tidak dapat dibuat: {$storageDir}");
            }
            $written = @file_put_contents($storageDir . DIRECTORY_SEPARATOR . $fileName, $photoBytes);
            if ($written === false) {
                throw new \RuntimeException('Gagal menulis file foto bukti konsinyasi ke storage.');
            }
            $photoPath = "consignment-photos/{$monthDir}/{$fileName}";

            $consignmentId = DB::table('consignments')->insertGetId(\App\Services\AuditStamp::onCreateTx('consignments', [
                'doc_number' => $knNumber,
                'consignment_date' => $todayStr,
                'consignment_datetime' => $now,
                'expired_date' => $expiredDate,
                'sales_id' => (int) $sales->id,
                'warehouse_id' => (int) $warehouse->id,
                'customer_id' => $customerId,
                'tap_id' => $sales->tap_id ? (int) $sales->tap_id : null,
                'cluster_id' => $ctx['cluster_id'] ?: null,
                'status' => 'OPEN',
                'total_qty' => $totalQty,
                'sold_qty' => 0,
                'returned_qty' => 0,
                'estimated_total' => round($estimatedTotal, 2),
                'notes' => $notes !== '' ? $notes : null,
                'photo_path' => $photoPath,
                'created_by' => (int) ($user->id ?? 0),
                'created_at' => $now,
                'updated_at' => $now,
            ], $user));

            foreach ($prepared as $item) {
                DB::table('consignment_items')->insert(\App\Services\AuditStamp::onCreateTx('consignment_items', [
                    'consignment_id' => $consignmentId,
                    'product_id' => $item['product_id'],
                    'qty_consigned' => $item['quantity'],
                    'qty_sold' => 0,
                    'qty_returned' => 0,
                    'unit_price' => $item['unit_price'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));

                $newStock = max(0, $item['stock_before'] - $item['quantity']);
                DB::table('stock_balances')
                    ->where('id', $item['stock_row_id'])
                    ->update([
                        'quantity' => $newStock,
                        'updated_at' => $now,
                    ]);

                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $todayStr,
                    'warehouse_id' => (int) $warehouse->id,
                    'product_id' => $item['product_id'],
                    'doc_type' => 'KN',
                    'doc_number' => $knNumber,
                    'mutation_type' => 'OUT',
                    'quantity' => $item['quantity'],
                    'balance_after' => $newStock,
                    'notes' => "Titip Konsinyasi ({$knNumber}) ke {$customer->name}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));
            }

            MobileOrderController::logSalesActivity([
                'user_id' => (int) ($user->id ?? 0),
                'sales_id' => (int) $sales->id,
                'tap_id' => $sales->tap_id ? (int) $sales->tap_id : null,
                'customer_id' => $customerId,
                'activity_type' => 'CONSIGNMENT_CREATE',
                'title' => "Konsinyasi di {$customer->name}",
                'subtitle' => "{$knNumber} • {$totalQty} pcs • Exp " . Carbon::parse($expiredDate)->format('d M Y'),
                'badge_text' => 'Konsinyasi',
                'badge_tone' => 'emerald',
                'reference_type' => 'CONSIGNMENT',
                'reference_id' => $consignmentId,
                'meta' => ['doc_number' => $knNumber],
                'occurred_at' => $now,
            ]);

            DB::commit();

            $createdRow = DB::table('consignments')
                ->join('customers', 'consignments.customer_id', '=', 'customers.id')
                ->join('sales', 'consignments.sales_id', '=', 'sales.id')
                ->leftJoin('taps', 'consignments.tap_id', '=', 'taps.id')
                ->leftJoin('sales_orders', 'consignments.sales_order_id', '=', 'sales_orders.id')
                ->where('consignments.id', $consignmentId)
                ->select(
                    'consignments.*',
                    'customers.code as customer_code',
                    'customers.name as customer_name',
                    'customers.address as customer_address',
                    'customers.nomor_rs as customer_nomor_rs',
                    'customers.digipos_id as customer_digipos_id',
                    'sales.name as sales_name',
                    'sales.code as sales_code',
                    'taps.name as tap_name',
                    'sales_orders.doc_number as so_number',
                    'sales_orders.grand_total as so_grand_total'
                )
                ->first();

            $formatted = $this->formatConsignments(collect([$createdRow]), $todayStr);

            return response()->json([
                'success' => true,
                'message' => "Konsinyasi {$knNumber} berhasil dibuat.",
                'data' => [
                    'consignment' => $formatted[0] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan konsinyasi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/mobile/consignments/{id}/settle-init
     * Khusus SALES: muat detail item konsinyasi + daftar Program Event aktif untuk penyelesaian (SO / Auto-Retur RK).
     */
    public function settleInit(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveContext($request);
        if ($ctx === null) {
            return $this->salesNotFoundResponse();
        }
        if ($ctx['level'] !== 'SALES') {
            return response()->json([
                'success' => false,
                'message' => 'Penyelesaian konsinyasi hanya untuk level SALES.',
            ], 403);
        }

        $sales = $ctx['sales'];
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        $row = DB::table('consignments')
            ->join('customers', 'consignments.customer_id', '=', 'customers.id')
            ->join('sales', 'consignments.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'consignments.tap_id', '=', 'taps.id')
            ->leftJoin('sales_orders', 'consignments.sales_order_id', '=', 'sales_orders.id')
            ->where('consignments.id', $id)
            ->where('consignments.sales_id', (int) $sales->id)
            ->select(
                'consignments.*',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'customers.address as customer_address',
                'customers.nomor_rs as customer_nomor_rs',
                'customers.digipos_id as customer_digipos_id',
                'sales.name as sales_name',
                'sales.code as sales_code',
                'taps.name as tap_name',
                'sales_orders.doc_number as so_number',
                'sales_orders.grand_total as so_grand_total'
            )
            ->first();

        if (!$row) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen konsinyasi tidak ditemukan.',
            ], 404);
        }

        $formattedList = $this->formatConsignments(collect([$row]), $todayStr);
        $consignment = $formattedList[0];

        // Program Event aktif yang relevan dengan item konsinyasi & wilayah sales
        $productIds = array_column($consignment['items'], 'product_id');
        $normalPriceByProduct = [];
        foreach ($consignment['items'] as $ci) {
            $normalPriceByProduct[(int) $ci['product_id']] = (float) $ci['unit_price'];
        }
        $territory = $this->resolveSalesTerritory($sales);
        $programs = $this->getActiveProgramsForProducts($productIds, $territory, $todayStr, $normalPriceByProduct);

        return response()->json([
            'success' => true,
            'data' => [
                'consignment' => $consignment,
                'programs' => $programs,
            ],
        ]);
    }

    /**
     * POST /api/mobile/consignments/{id}/settle
     * Khusus SALES: selesaikan konsinyasi dalam 1 transaksi atomik:
     * - Item laku (qty_sold > 0) -> terbit SO (order_source='CONSIGNMENT', consignment_id) + GD + AR (tanpa potong stok lagi)
     * - Item sisa (qty_consigned - qty_sold > 0) -> otomatis ter-Retur (RK/...) kembali ke gudang sales
     * - Bebas jam close cutoff (tercatat tanggal & jam di settled_at)
     */
    public function settle(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveContext($request);
        if ($ctx === null) {
            return $this->salesNotFoundResponse();
        }
        if ($ctx['level'] !== 'SALES') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya level SALES yang dapat menyelesaikan konsinyasi.',
            ], 403);
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];

        $validator = Validator::make($request->all(), [
            'sold_items' => 'nullable|array',
            'sold_items.*.product_id' => 'required|integer',
            'sold_items.*.qty_sold' => 'required|integer|min:0',
            'program_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $soldMap = [];
        foreach ((array) $request->input('sold_items', []) as $si) {
            $pid = (int) ($si['product_id'] ?? 0);
            $qs = max(0, (int) ($si['qty_sold'] ?? 0));
            if ($pid > 0) {
                $soldMap[$pid] = $qs;
            }
        }

        $programId = $request->input('program_id') ? (int) $request->input('program_id') : null;
        $notes = trim((string) $request->input('notes', ''));
        $now = Carbon::now('Asia/Jakarta');
        $todayStr = $now->toDateString();

        DB::beginTransaction();
        try {
            $consign = DB::table('consignments')
                ->where('id', $id)
                ->where('sales_id', (int) $sales->id)
                ->lockForUpdate()
                ->first();

            if (!$consign) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen konsinyasi tidak ditemukan.',
                ], 404);
            }

            if ($consign->status !== 'OPEN') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Konsinyasi {$consign->doc_number} sudah diselesaikan sebelumnya ({$consign->status}).",
                ], 422);
            }

            $customer = DB::table('customers')->where('id', $consign->customer_id)->first();
            $warehouse = DB::table('warehouses')->where('id', $consign->warehouse_id)->first();
            if (!$customer || !$warehouse) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Data outlet atau gudang sales tidak ditemukan.',
                ], 422);
            }

            $items = DB::table('consignment_items')
                ->join('products', 'consignment_items.product_id', '=', 'products.id')
                ->where('consignment_items.consignment_id', $consign->id)
                ->select(
                    'consignment_items.*',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom',
                    'products.selling_price'
                )
                ->orderBy('consignment_items.id')
                ->get();

            // Validasi program event jika dipilih
            $selectedProgram = null;
            $programRuleMap = [];
            if ($programId && Schema::hasTable('programs')) {
                $selectedProgram = DB::table('programs')
                    ->where('id', $programId)
                    ->where('status', 'ACTIVE')
                    ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $todayStr))
                    ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $todayStr))
                    ->first();

                if ($selectedProgram && Schema::hasTable('program_items')) {
                    $programRuleMap = DB::table('program_items')
                        ->where('program_id', $selectedProgram->id)
                        ->get()
                        ->keyBy('product_id')
                        ->all();
                }
            }

            $territory = $this->resolveSalesTerritory($sales);
            $allActivePrices = Schema::hasTable('product_prices')
                ? DB::table('product_prices')
                    ->where('status', 'ACTIVE')
                    ->get()
                    ->groupBy('product_id')
                : collect();

            $soldLines = [];
            $returnLines = [];
            $totalSoldQty = 0;
            $totalReturnedQty = 0;
            $normalSubtotalTotal = 0.0;
            $grandTotal = 0.0;

            foreach ($items as $it) {
                $pid = (int) $it->product_id;
                $consigned = (int) $it->qty_consigned;
                $qtySold = (int) ($soldMap[$pid] ?? 0);

                if ($qtySold < 0 || $qtySold > $consigned) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Qty laku untuk {$it->product_name} tidak valid (maks {$consigned} pcs).",
                    ], 422);
                }

                $qtyRet = $consigned - $qtySold;
                $totalSoldQty += $qtySold;
                $totalReturnedQty += $qtyRet;

                DB::table('consignment_items')
                    ->where('id', $it->id)
                    ->update(\App\Services\AuditStamp::onUpdateTx('consignment_items', [
                        'qty_sold' => $qtySold,
                        'qty_returned' => $qtyRet,
                        'updated_at' => $now,
                    ], $user));

                if ($qtySold > 0) {
                    $normalPrice = $this->resolveProductUnitPrice($pid, (float) ($it->selling_price ?? $it->unit_price), $allActivePrices, $territory);
                    $progRule = $programRuleMap[$pid] ?? null;
                    $finalPrice = $progRule
                        ? $this->computeProgramPrice($normalPrice, (string) $progRule->price_mode, (float) $progRule->price_value)
                        : $normalPrice;
                    $lineNormal = $normalPrice * $qtySold;
                    $lineSub = $finalPrice * $qtySold;
                    $normalSubtotalTotal += $lineNormal;
                    $grandTotal += $lineSub;

                    $soldLines[] = [
                        'product_id' => $pid,
                        'sku' => (string) ($it->sku ?? '-'),
                        'name' => (string) $it->product_name,
                        'uom' => (string) ($it->uom ?: 'pcs'),
                        'quantity' => $qtySold,
                        'normal_price' => (int) round($normalPrice),
                        'unit_price' => (int) round($finalPrice),
                        'subtotal' => (int) round($lineSub),
                    ];
                }

                if ($qtyRet > 0) {
                    $returnLines[] = [
                        'product_id' => $pid,
                        'name' => (string) $it->product_name,
                        'quantity' => $qtyRet,
                    ];
                }
            }

            $docContext = [
                'cluster_id' => $consign->cluster_id ? (int) $consign->cluster_id : ($ctx['cluster_id'] ?: null),
                'tap_id' => $consign->tap_id ? (int) $consign->tap_id : ($sales->tap_id ? (int) $sales->tap_id : null),
                'warehouse_id' => (int) $warehouse->id,
            ];

            $soId = null;
            $soNumber = null;
            $gdNumber = null;
            $arNumber = null;
            $soReceipt = null;

            // 1. Jika ada yang laku -> Terbitkan SO + GD + AR (TANPA memotong stok gudang sales lagi!)
            if ($totalSoldQty > 0) {
                $soNumber = DocumentNumberService::generate('SO', 'sales_orders', $docContext, $todayStr);
                $promoSaving = max(0.0, $normalSubtotalTotal - $grandTotal);
                $composedNotes = "SO dari Konsinyasi {$consign->doc_number}"
                    . ($selectedProgram ? " [Program: {$selectedProgram->name}]" : '')
                    . ($notes !== '' ? " • {$notes}" : '');

                $soInsert = [
                    'doc_type' => 'SO',
                    'doc_number' => $soNumber,
                    'tap_id' => $sales->tap_id,
                    'warehouse_id' => $warehouse->id,
                    'sales_id' => $sales->id,
                    'customer_id' => $customer->id,
                    'order_date' => $todayStr,
                    'channel' => 'MOBILE_SALES',
                    'order_source' => 'CONSIGNMENT',
                    'consignment_id' => (int) $consign->id,
                    'status' => 'DELIVERED',
                    'subtotal' => $normalSubtotalTotal > $grandTotal ? $normalSubtotalTotal : $grandTotal,
                    'discount' => $promoSaving,
                    'grand_total' => $grandTotal,
                    'notes' => mb_substr($composedNotes, 0, 255),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (Schema::hasColumn('sales_orders', 'program_id')) {
                    $soInsert['program_id'] = $selectedProgram ? $selectedProgram->id : null;
                }
                $soId = DB::table('sales_orders')->insertGetId(\App\Services\AuditStamp::onCreateTx('sales_orders', $soInsert, $user));

                foreach ($soldLines as $sl) {
                    DB::table('sales_order_items')->insert(\App\Services\AuditStamp::onCreateTx('sales_order_items', [
                        'sales_order_id' => $soId,
                        'product_id' => $sl['product_id'],
                        'quantity' => $sl['quantity'],
                        'unit_price' => $sl['unit_price'],
                        'subtotal' => $sl['subtotal'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $user));
                }

                $gdNumber = DocumentNumberService::generate('GD', 'goods_deliveries', $docContext, $todayStr);
                DB::table('goods_deliveries')->insert(\App\Services\AuditStamp::onCreateTx('goods_deliveries', [
                    'doc_type' => 'GD',
                    'doc_number' => $gdNumber,
                    'ref_doc_type' => 'SO',
                    'ref_doc_number' => $soNumber,
                    'sales_order_id' => $soId,
                    'warehouse_id' => $warehouse->id,
                    'customer_id' => $customer->id,
                    'delivery_date' => $todayStr,
                    'recipient_name' => $customer->name,
                    'status' => 'DELIVERED',
                    'notes' => "Realisasi Konsinyasi ({$consign->doc_number} -> {$soNumber})",
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));

                $arNumber = DocumentNumberService::generate('AR', 'accounts_receivable', $docContext, $todayStr);
                $dueDateStr = Carbon::today('Asia/Jakarta')->addDays(7)->toDateString();
                DB::table('accounts_receivable')->insert(\App\Services\AuditStamp::onCreateTx('accounts_receivable', [
                    'doc_type' => 'AR',
                    'ar_category' => 'FISIK',
                    'deposit_type' => null,
                    'doc_number' => $arNumber,
                    'ref_doc_type' => 'SO',
                    'ref_doc_number' => $soNumber,
                    'sales_order_id' => $soId,
                    'deposit_id' => null,
                    'customer_id' => $customer->id,
                    'tap_id' => $sales->tap_id ?? $customer->tap_id ?? null,
                    'sales_id' => $sales->id,
                    'invoice_date' => $todayStr,
                    'due_date' => $dueDateStr,
                    'total_amount' => $grandTotal,
                    'paid_amount' => 0,
                    'balance_amount' => $grandTotal,
                    'status' => 'UNPAID',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));

                $tapName = $sales->tap_id ? (string) (DB::table('taps')->where('id', $sales->tap_id)->value('name') ?? '') : '';
                $soReceipt = [
                    'sales_order_id' => $soId,
                    'so_number' => $soNumber,
                    'gd_number' => $gdNumber,
                    'ar_number' => $arNumber,
                    'order_date' => $now->format('d M Y'),
                    'order_time' => $now->format('H:i'),
                    'due_date' => Carbon::parse($dueDateStr)->format('d M Y'),
                    'sales_name' => (string) $sales->name,
                    'sales_code' => (string) ($sales->code ?? '-'),
                    'warehouse_name' => (string) $warehouse->name,
                    'customer_id' => (int) $customer->id,
                    'customer_name' => (string) $customer->name,
                    'customer_code' => (string) ($customer->code ?? '-'),
                    'customer_address' => (string) ($customer->address ?? '-'),
                    'customer_nomor_rs' => $customer->nomor_rs ? (string) $customer->nomor_rs : null,
                    'customer_digipos_id' => $customer->digipos_id ? (string) $customer->digipos_id : null,
                    'payment_status' => 'PIUTANG (TEMPO 7 HARI)',
                    'program_name' => $selectedProgram ? (string) $selectedProgram->name : null,
                    'notes' => $composedNotes,
                    'total_qty' => $totalSoldQty,
                    'subtotal' => (int) round($normalSubtotalTotal > $grandTotal ? $normalSubtotalTotal : $grandTotal),
                    'discount' => (int) round($promoSaving),
                    'grand_total' => (int) round($grandTotal),
                    'receipt_meta' => [
                        'company_name' => 'PT. WAHANA PUTRA YUDHA',
                        'company_subtitle' => 'Authorized Distributor Telkomsel',
                        'branch_label' => $tapName !== '' ? $tapName : 'Velo Dash',
                        'footer_note' => 'SO Konsinyasi (' . $consign->doc_number . ') • Terima kasih.',
                    ],
                    'items' => array_map(fn ($sl) => [
                        'product_id' => $sl['product_id'],
                        'sku' => $sl['sku'],
                        'name' => $sl['name'],
                        'uom' => $sl['uom'],
                        'quantity' => $sl['quantity'],
                        'unit_price' => $sl['unit_price'],
                        'subtotal' => $sl['subtotal'],
                    ], $soldLines),
                ];
            }

            // 2. Jika ada sisa (totalReturnedQty > 0) -> Otomatis Retur (RK/...) kembali ke gudang sales!
            $rkNumber = null;
            if ($totalReturnedQty > 0) {
                $rkNumber = $this->generateReturnNumber($docContext, $todayStr);

                foreach ($returnLines as $rl) {
                    $bal = DB::table('stock_balances')
                        ->where('warehouse_id', $warehouse->id)
                        ->where('product_id', $rl['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if ($bal) {
                        $newStock = (int) $bal->quantity + $rl['quantity'];
                        DB::table('stock_balances')
                            ->where('id', $bal->id)
                            ->update([
                                'quantity' => $newStock,
                                'updated_at' => $now,
                            ]);
                    } else {
                        $newStock = $rl['quantity'];
                        DB::table('stock_balances')->insert([
                            'warehouse_id' => $warehouse->id,
                            'product_id' => $rl['product_id'],
                            'quantity' => $newStock,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                        'date' => $todayStr,
                        'warehouse_id' => $warehouse->id,
                        'product_id' => $rl['product_id'],
                        'doc_type' => 'RK',
                        'doc_number' => $rkNumber,
                        'mutation_type' => 'IN',
                        'quantity' => $rl['quantity'],
                        'balance_after' => $newStock,
                        'notes' => "Retur Konsinyasi ({$consign->doc_number} -> {$rkNumber}) dari {$customer->name}",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $user));
                }
            }

            // 3. Tutup dokumen konsinyasi
            if ($totalSoldQty > 0 && $totalReturnedQty > 0) {
                $finalStatus = 'PARTIAL_RETURNED';
                $msg = "Konsinyasi selesai: {$soNumber} ({$totalSoldQty} pcs) & Retur otomatis {$rkNumber} ({$totalReturnedQty} pcs).";
            } elseif ($totalSoldQty > 0) {
                $finalStatus = 'SOLD';
                $msg = "Konsinyasi terjual habis: {$soNumber} ({$totalSoldQty} pcs).";
            } else {
                $finalStatus = 'RETURNED';
                $msg = "Seluruh sisa konsinyasi berhasil diretur ({$rkNumber} • {$totalReturnedQty} pcs).";
            }

            DB::table('consignments')
                ->where('id', $consign->id)
                ->update(\App\Services\AuditStamp::onUpdateTx('consignments', [
                    'status' => $finalStatus,
                    'sold_qty' => $totalSoldQty,
                    'returned_qty' => $totalReturnedQty,
                    'sales_order_id' => $soId,
                    'return_doc_number' => $rkNumber,
                    'settled_at' => $now,
                    'notes' => $notes !== '' ? $notes : $consign->notes,
                    'updated_at' => $now,
                ], $user));

            MobileOrderController::logSalesActivity([
                'user_id' => (int) ($user->id ?? 0),
                'sales_id' => (int) $sales->id,
                'tap_id' => $sales->tap_id ? (int) $sales->tap_id : null,
                'customer_id' => (int) $customer->id,
                'activity_type' => $totalSoldQty > 0 ? 'CONSIGNMENT_SETTLED' : 'CONSIGNMENT_RETURNED',
                'title' => ($totalSoldQty > 0 ? "SO Konsinyasi di " : "Retur Konsinyasi dari ") . $customer->name,
                'subtitle' => $msg,
                'badge_text' => $totalSoldQty > 0 ? 'SO Konsi' : 'Retur RK',
                'badge_tone' => $totalSoldQty > 0 ? 'maroon' : 'amber',
                'reference_type' => $soId ? 'SALES_ORDER' : 'CONSIGNMENT',
                'reference_id' => $soId ?: (int) $consign->id,
                'meta' => [
                    'kn_number' => $consign->doc_number,
                    'so_number' => $soNumber,
                    'rk_number' => $rkNumber,
                ],
                'occurred_at' => $now,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'consignment_id' => (int) $consign->id,
                    'doc_number' => (string) $consign->doc_number,
                    'status' => $finalStatus,
                    'sold_qty' => $totalSoldQty,
                    'returned_qty' => $totalReturnedQty,
                    'so_number' => $soNumber,
                    'return_doc_number' => $rkNumber,
                    'so_receipt' => $soReceipt,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses konsinyasi: ' . $e->getMessage(),
            ], 500);
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function generateReturnNumber(array $context, string $dateStr): string
    {
        $clusterCode = DocumentNumberService::resolveClusterDocCode(
            $context['cluster_id'] ?? null,
            $context['tap_id'] ?? null,
            $context['warehouse_id'] ?? null
        );
        $dateCompact = Carbon::parse($dateStr)->format('Ymd');
        $prefix = "RK/{$clusterCode}/{$dateCompact}/";

        $last = DB::table('consignments')
            ->where('return_doc_number', 'like', $prefix . '%')
            ->orderByDesc('return_doc_number')
            ->value('return_doc_number');

        $nextSeq = 1;
        if ($last) {
            $parts = explode('/', (string) $last);
            $lastNum = (int) end($parts);
            $nextSeq = $lastNum + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
    }

    private function formatConsignments($rows, string $todayStr): array
    {
        $ids = collect($rows)->pluck('id')->all();
        $itemsByConsign = !empty($ids)
            ? DB::table('consignment_items')
                ->join('products', 'consignment_items.product_id', '=', 'products.id')
                ->whereIn('consignment_items.consignment_id', $ids)
                ->select(
                    'consignment_items.*',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom'
                )
                ->orderBy('consignment_items.id')
                ->get()
                ->groupBy('consignment_id')
            : collect();

        $today = Carbon::parse($todayStr);
        $out = [];

        foreach ($rows as $row) {
            $rawItems = $itemsByConsign->get($row->id, collect());
            $itemsArr = [];
            foreach ($rawItems as $it) {
                $qtyConsigned = (int) $it->qty_consigned;
                $unitPrice = (int) round((float) ($it->unit_price ?? 0));
                $itemsArr[] = [
                    'product_id' => (int) $it->product_id,
                    'sku' => (string) ($it->sku ?? '-'),
                    'product_name' => (string) ($it->product_name ?? '-'),
                    'uom' => (string) ($it->uom ?: 'pcs'),
                    'qty_consigned' => $qtyConsigned,
                    'qty_sold' => (int) ($it->qty_sold ?? 0),
                    'qty_returned' => (int) ($it->qty_returned ?? 0),
                    'unit_price' => $unitPrice,
                    'subtotal_estimated' => $qtyConsigned * $unitPrice,
                ];
            }

            $dt = $row->consignment_datetime ? Carbon::parse($row->consignment_datetime) : Carbon::parse($row->consignment_date);
            $exp = Carbon::parse($row->expired_date);
            $isExpired = $row->status === 'OPEN' && $row->expired_date < $todayStr;
            $daysLeft = (int) $today->diffInDays($exp, false);
            $settledAt = $row->settled_at ? Carbon::parse($row->settled_at) : null;

            $statusLabel = match ((string) $row->status) {
                'OPEN' => $isExpired ? 'Expired' : 'Aktif Dititip',
                'SOLD' => 'Terjual Habis',
                'PARTIAL_RETURNED' => 'SO + Retur Sisa',
                'RETURNED' => 'Diretur Semua',
                default => (string) $row->status,
            };

            $out[] = [
                'id' => (int) $row->id,
                'doc_number' => (string) $row->doc_number,
                'consignment_date' => (string) $row->consignment_date,
                'consignment_date_label' => $dt->format('d M Y'),
                'consignment_time' => $dt->format('H:i'),
                'expired_date' => (string) $row->expired_date,
                'expired_date_label' => $exp->format('d M Y'),
                'is_expired' => $isExpired,
                'days_left' => $daysLeft,
                'status' => (string) $row->status,
                'status_label' => $statusLabel,
                'customer_id' => (int) $row->customer_id,
                'customer_code' => (string) ($row->customer_code ?? '-'),
                'customer_name' => (string) ($row->customer_name ?? '-'),
                'customer_address' => (string) ($row->customer_address ?? ''),
                'customer_nomor_rs' => $row->customer_nomor_rs ? (string) $row->customer_nomor_rs : null,
                'customer_digipos_id' => $row->customer_digipos_id ? (string) $row->customer_digipos_id : null,
                'sales_id' => (int) $row->sales_id,
                'sales_name' => (string) ($row->sales_name ?? '-'),
                'sales_code' => (string) ($row->sales_code ?? '-'),
                'tap_name' => (string) ($row->tap_name ?? ''),
                'total_qty' => (int) ($row->total_qty ?? 0),
                'sold_qty' => (int) ($row->sold_qty ?? 0),
                'returned_qty' => (int) ($row->returned_qty ?? 0),
                'estimated_total' => (int) round((float) ($row->estimated_total ?? 0)),
                'sales_order_id' => $row->sales_order_id ? (int) $row->sales_order_id : null,
                'so_number' => $row->so_number ? (string) $row->so_number : null,
                'so_grand_total' => $row->so_grand_total !== null ? (int) round((float) $row->so_grand_total) : null,
                'return_doc_number' => $row->return_doc_number ? (string) $row->return_doc_number : null,
                'settled_at_label' => $settledAt ? $settledAt->format('d M Y, H:i') : null,
                'notes' => $row->notes ? (string) $row->notes : null,
                'photo_path' => !empty($row->photo_path) ? (string) $row->photo_path : null,
                'photo_url' => !empty($row->photo_path) ? url((string) $row->photo_path) : null,
                'items' => $itemsArr,
            ];
        }

        return $out;
    }

    private function computeProgramPrice(float $normalPrice, string $mode, float $val): float
    {
        $cleanMode = strtoupper(trim($mode));
        if ($cleanMode === 'FIXED') {
            return max(0.0, $val);
        }
        if ($cleanMode === 'DISCOUNT_NOMINAL') {
            return max(0.0, $normalPrice - $val);
        }
        if ($cleanMode === 'MARKUP_NOMINAL') {
            return max(0.0, $normalPrice + $val);
        }
        return $normalPrice;
    }

    private function getActiveProgramsForProducts(array $productIds, array $territory, string $todayStr, array $normalPriceByProduct = []): array
    {
        if (empty($productIds) || !Schema::hasTable('programs') || !Schema::hasTable('program_items')) {
            return [];
        }

        $tapId = $territory['tap_id'];
        $clusterId = $territory['cluster_id'];
        $areaId = $territory['area_id'];

        $programs = DB::table('programs')
            ->where('status', 'ACTIVE')
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $todayStr))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $todayStr))
            ->where(function ($q) use ($tapId, $clusterId, $areaId) {
                $q->where(fn ($s) => $s->whereNull('area_id')->whereNull('cluster_id')->whereNull('tap_id'));
                if ($areaId) {
                    $q->orWhere(fn ($s) => $s->where('area_id', $areaId)->whereNull('cluster_id')->whereNull('tap_id'));
                }
                if ($clusterId) {
                    $q->orWhere(fn ($s) => $s->where('cluster_id', $clusterId)->whereNull('tap_id'));
                }
                if ($tapId) {
                    $q->orWhere('tap_id', $tapId);
                }
            })
            ->orderBy('name')
            ->get();

        if ($programs->isEmpty()) {
            return [];
        }

        $pItems = DB::table('program_items')
            ->whereIn('program_id', $programs->pluck('id')->all())
            ->whereIn('product_id', $productIds)
            ->get()
            ->groupBy('program_id');

        $out = [];
        foreach ($programs as $prog) {
            $matched = $pItems->get($prog->id, collect());
            if ($matched->isEmpty()) {
                continue;
            }
            $priceMap = [];
            foreach ($matched as $mi) {
                $pid = (int) $mi->product_id;
                $baseNormal = (float) ($normalPriceByProduct[$pid] ?? 0);
                $computed = $this->computeProgramPrice($baseNormal, (string) $mi->price_mode, (float) $mi->price_value);
                $priceMap[(string) $pid] = (int) round($computed);
            }
            $out[] = [
                'id' => (int) $prog->id,
                'code' => (string) ($prog->code ?? ''),
                'name' => (string) $prog->name,
                'description' => (string) ($prog->description ?? ''),
                'end_date_label' => $prog->end_date ? Carbon::parse($prog->end_date)->format('d M Y') : null,
                'item_prices' => $priceMap,
            ];
        }

        return $out;
    }

    private function resolveProductUnitPrice(int $productId, float $fallbackPrice, $allActivePrices, array $territory): float
    {
        $rows = $allActivePrices->get($productId);
        if (!$rows || $rows->isEmpty()) {
            return $fallbackPrice;
        }

        $tapId = $territory['tap_id'];
        $clusterId = $territory['cluster_id'];
        $areaId = $territory['area_id'];

        $best = null;
        $bestRank = -1;
        foreach ($rows as $pr) {
            $rank = -1;
            if ($tapId && (int) ($pr->tap_id ?? 0) === $tapId) {
                $rank = 3;
            } elseif ($clusterId && empty($pr->tap_id) && (int) ($pr->cluster_id ?? 0) === $clusterId) {
                $rank = 2;
            } elseif ($areaId && empty($pr->tap_id) && empty($pr->cluster_id) && (int) ($pr->area_id ?? 0) === $areaId) {
                $rank = 1;
            } elseif (empty($pr->tap_id) && empty($pr->cluster_id) && empty($pr->area_id)) {
                $rank = 0;
            }
            if ($rank > $bestRank) {
                $bestRank = $rank;
                $best = $pr;
            }
        }

        $overridePrice = $best ? (float) ($best->selling_price ?? 0) : 0.0;
        return $overridePrice > 0 ? $overridePrice : $fallbackPrice;
    }

    private function resolveSalesTerritory(object $sales): array
    {
        $tapId = $sales->tap_id ? (int) $sales->tap_id : null;
        $clusterId = null;
        $areaId = null;
        if ($tapId) {
            $tap = DB::table('taps')->where('id', $tapId)->first();
            if ($tap) {
                $clusterId = $tap->cluster_id ? (int) $tap->cluster_id : null;
                if ($clusterId) {
                    $areaId = DB::table('clusters')->where('id', $clusterId)->value('area_id');
                    $areaId = $areaId ? (int) $areaId : null;
                }
            }
        }
        return ['tap_id' => $tapId, 'cluster_id' => $clusterId, 'area_id' => $areaId];
    }

    private function resolveScopedSalesRows(object $actor, string $level, int $clusterId): array
    {
        if ($level === 'SALES') {
            return [[
                'id' => (int) $actor->id,
                'code' => (string) ($actor->code ?? ''),
                'name' => (string) ($actor->name ?? ''),
            ]];
        }

        $q = DB::table('sales')
            ->where('status', 'ACTIVE')
            ->where(function ($sub) {
                $sub->whereNull('sales_level')
                    ->orWhereRaw("UPPER(TRIM(sales_level)) = 'SALES'");
            });

        if ($level === 'SPV') {
            $q->where('supervisor_id', (int) $actor->id)
                ->when(!empty($actor->tap_id), fn ($s) => $s->where('tap_id', (int) $actor->tap_id));
        } elseif ($level === 'BM') {
            if (empty($actor->tap_id)) {
                return [];
            }
            $q->where('tap_id', (int) $actor->tap_id);
        } elseif ($level === 'GM') {
            if ($clusterId <= 0) {
                return [];
            }
            $tapIds = DB::table('taps')->where('cluster_id', $clusterId)->where('status', 'ACTIVE')->pluck('id')->all();
            if (empty($tapIds)) {
                return [];
            }
            $q->whereIn('tap_id', $tapIds);
        }

        return $q->orderBy('name')
            ->select('id', 'code', 'name')
            ->get()
            ->map(fn ($s) => [
                'id' => (int) $s->id,
                'code' => (string) ($s->code ?? ''),
                'name' => (string) ($s->name ?? ''),
            ])
            ->values()
            ->all();
    }

    private function resolveSalesWarehouse(int $salesId): ?object
    {
        return DB::table('warehouses')
            ->where('sales_id', $salesId)
            ->where('status', 'ACTIVE')
            ->orderBy('id')
            ->first();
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
            'SPV' => 'Konsinyasi Tim Sales Binaan (1 TAP)',
            'BM' => 'Konsinyasi Seluruh Sales (1 TAP)',
            'GM' => 'Konsinyasi Seluruh Sales (1 Cluster)',
            default => 'Konsinyasi Pribadi Anda',
        };
    }

    private function salesNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Profil Sales tidak ditemukan pada akun ini.',
        ], 403);
    }
}
