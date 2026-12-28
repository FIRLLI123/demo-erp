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

class MobileStockRequestController extends Controller
{
    public const ACTIVE_STATUSES = [
        'PENDING_SPV',
        'RESUBMITTED',
        'APPROVED_SPV',
        'REJECTED_SPV',
        'REJECTED_ADMIN',
    ];

    /**
     * GET /api/mobile/stock-requests/products
     * Katalog seluruh produk aktif + sisa stok sales saat ini + status request aktif sales.
     */
    public function products(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $salesWh = $this->resolveSalesWarehouse((int) $sales->id);
        $supervisor = $sales->supervisor_id
            ? DB::table('sales')->where('id', $sales->supervisor_id)->first()
            : null;

        // Sisa stok di gudang sales saat ini (hanya sebagai info bagi sales)
        $stockByProduct = $salesWh
            ? DB::table('stock_balances')
                ->where('warehouse_id', $salesWh->id)
                ->pluck('quantity', 'product_id')
                ->all()
            : [];

        $masterCategories = Schema::hasTable('product_categories')
            ? DB::table('product_categories')
                ->where('status', 'ACTIVE')
                ->orderBy('id')
                ->get()
            : collect();

        $typeMap = [];
        foreach ($masterCategories as $idx => $cat) {
            $key = 'CAT_' . $cat->id;
            $typeMap[$key] = [
                'key' => $key,
                'label' => (string) ($cat->name ?? $cat->code ?? 'Produk'),
                'order' => $idx + 1,
            ];
        }

        // Filter item: hanya produk aktif & belum expired yang punya stok > 0
        // di gudang MAIN atau INVENTORY pada TAP sales tersebut.
        // Catatan privasi: jumlah stok gudang MAIN/INV tidak dikirim ke response Sales.
        $tapWarehouseIds = !empty($sales->tap_id)
            ? DB::table('warehouses')
                ->where('tap_id', (int) $sales->tap_id)
                ->whereIn('type', ['MAIN', 'INVENTORY'])
                ->where('status', 'ACTIVE')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $hasReservedCol = Schema::hasColumn('stock_balances', 'reserved_quantity');
        $availableTapProductIds = !empty($tapWarehouseIds)
            ? DB::table('stock_balances')
                ->whereIn('warehouse_id', $tapWarehouseIds)
                ->whereRaw($hasReservedCol ? '(quantity - COALESCE(reserved_quantity, 0)) > 0' : 'quantity > 0')
                ->distinct()
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        if (empty($availableTapProductIds)) {
            $productsRows = collect();
        } else {
            $productsQuery = DB::table('products')
                ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
                ->where('products.status', 'ACTIVE')
                ->whereIn('products.id', $availableTapProductIds);

            $this->applyNonVirtualProductFilter($productsQuery, true);

            if (Schema::hasColumn('products', 'expired_date')) {
                $todayStr = Carbon::today()->toDateString();
                $productsQuery->where(function ($q) use ($todayStr) {
                    $q->whereNull('products.expired_date')
                        ->orWhere('products.expired_date', '>=', $todayStr);
                });
            }

            $productsRows = $productsQuery
                ->select(
                    'products.id',
                    'products.sku',
                    'products.name',
                    'products.uom',
                    'products.type as raw_type',
                    'products.category_id',
                    'product_categories.name as category_name'
                )
                ->orderBy('products.category_id')
                ->orderBy('products.name')
                ->get();
        }

        $productsPayload = [];
        $usedTypeKeys = [];
        foreach ($productsRows as $p) {
            if ($p->category_id && isset($typeMap['CAT_' . $p->category_id])) {
                $tKey = 'CAT_' . $p->category_id;
                $tLabel = $typeMap[$tKey]['label'];
            } else {
                $tKey = 'OTHER';
                $tLabel = (string) ($p->category_name ?: ($p->raw_type ?: 'Lainnya'));
                if (!isset($typeMap[$tKey])) {
                    $typeMap[$tKey] = ['key' => $tKey, 'label' => $tLabel, 'order' => 999];
                }
            }

            $usedTypeKeys[$tKey] = true;
            $productsPayload[] = [
                'id' => (int) $p->id,
                'sku' => (string) ($p->sku ?? '-'),
                'name' => (string) ($p->name ?? '-'),
                'uom' => (string) ($p->uom ?? 'PCS'),
                'type_key' => $tKey,
                'type_label' => $tLabel,
                'current_sales_stock' => (int) ($stockByProduct[$p->id] ?? 0),
            ];
        }

        $activeRow = $this->findActiveRequestForSales((int) $sales->id);
        $activePayload = $activeRow ? $this->formatRequestRow($activeRow) : null;

        return response()->json([
            'success' => true,
            'data' => [
                'can_create_new' => $activePayload === null && $salesWh !== null,
                'block_reason' => $this->resolveBlockReason($activePayload, $supervisor, $salesWh),
                'supervisor_name' => $supervisor ? (string) $supervisor->name : null,
                'warehouse_name' => $salesWh ? (string) $salesWh->name : null,
                'active_request' => $activePayload,
                'product_types' => collect($typeMap)
                    ->filter(fn ($v, $k) => isset($usedTypeKeys[$k]))
                    ->sortBy('order')
                    ->values()
                    ->all(),
                'products' => $productsPayload,
            ],
        ]);
    }

    /**
     * GET /api/mobile/stock-requests/my
     * Daftar riwayat & status request stok milik sales yang login.
     */
    public function myRequests(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $salesWh = $this->resolveSalesWarehouse((int) $sales->id);
        $supervisor = $sales->supervisor_id
            ? DB::table('sales')->where('id', $sales->supervisor_id)->first()
            : null;

        $rows = $this->baseRequestQuery()
            ->where('stock_requests.sales_id', $sales->id)
            ->orderByDesc('stock_requests.id')
            ->limit(50)
            ->get();

        $formatted = $this->formatRequestCollection($rows);
        $activePayload = collect($formatted)->first(
            fn ($r) => in_array($r['status'], self::ACTIVE_STATUSES, true)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'can_create_new' => $activePayload === null && $salesWh !== null,
                'block_reason' => $this->resolveBlockReason($activePayload, $supervisor, $salesWh),
                'supervisor_name' => $supervisor ? (string) $supervisor->name : null,
                'warehouse_name' => $salesWh ? (string) $salesWh->name : null,
                'active_request' => $activePayload,
                'requests' => $formatted,
            ],
        ]);
    }

    /**
     * POST /api/mobile/stock-requests/submit
     * Sales mengajukan request stok baru (status PENDING_SPV).
     */
    public function submit(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];

        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|min:1',
            'items.*.quantity' => 'required|integer|min:1|max:999999',
            'notes' => 'nullable|string|max:255',
        ], [
            'items.required' => 'Pilih minimal 1 item produk untuk diajukan.',
            'items.min' => 'Pilih minimal 1 item produk untuk diajukan.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Request Stok Sales kini langsung masuk ke Admin Gudang (tanpa wajib SPV)
        $supervisorId = !empty($sales->supervisor_id) ? (int) $sales->supervisor_id : null;

        $salesWh = $this->resolveSalesWarehouse((int) $sales->id);
        if (!$salesWh) {
            return response()->json([
                'success' => false,
                'message' => 'Gudang Sales aktif Anda belum terdaftar. Hubungi Admin Inventory.',
            ], 422);
        }

        // Aturan ketat: 1 request aktif per sales sampai SENT atau CANCELLED
        $existingActive = $this->findActiveRequestForSales((int) $sales->id);
        if ($existingActive) {
            return response()->json([
                'success' => false,
                'message' => "Anda masih memiliki Request Stok aktif [{$existingActive->doc_number}] dengan status {$this->statusLabel($existingActive->status)}. Selesaikan atau batalkan terlebih dahulu.",
            ], 422);
        }

        $preparedItems = $this->prepareValidItems($request->input('items', []));
        if (empty($preparedItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Item produk yang dipilih tidak valid atau tidak aktif.',
            ], 422);
        }

        $todayStr = Carbon::today()->toDateString();
        $now = now();
        $notes = trim((string) $request->input('notes', ''));
        $tapId = (int) ($sales->tap_id ?: $salesWh->tap_id);

        DB::beginTransaction();
        try {
            $docNumber = DocumentNumberService::generate(
                'SRQ',
                'stock_requests',
                ['tap_id' => $tapId, 'warehouse_id' => $salesWh->id],
                $todayStr
            );

            $reqId = DB::table('stock_requests')->insertGetId(\App\Services\AuditStamp::onCreateTx('stock_requests', [
                'doc_type' => 'SRQ',
                'doc_number' => $docNumber,
                'tap_id' => $tapId ?: null,
                'sales_id' => $sales->id,
                'supervisor_id' => $supervisorId,
                'destination_warehouse_id' => $salesWh->id,
                'request_date' => $todayStr,
                'status' => 'APPROVED_SPV',
                'resubmit_count' => 0,
                'notes' => $notes !== '' ? $notes : null,
                'created_by' => $user->id ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ], $user));

            foreach ($preparedItems as $it) {
                DB::table('stock_request_items')->insert(\App\Services\AuditStamp::onCreateTx('stock_request_items', [
                    'stock_request_id' => $reqId,
                    'product_id' => $it['product_id'],
                    'quantity' => $it['quantity'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));
            }

            $itemSummary = $this->buildItemSummaryText($preparedItems);
            $totalReqQty = (int) collect($preparedItems)->sum('quantity');

            // Sinkronkan ke Pusat Persetujuan Web (/approvals) agar ikut badge notif & bisa diproses langsung
            if (\Illuminate\Support\Facades\Schema::hasTable('approvals')) {
                DB::table('approvals')->insert(\App\Services\AuditStamp::onCreateTx('approvals', [
                    'approval_type' => 'STOCK_REQUEST',
                    'doc_number' => $docNumber,
                    'reference_id' => $reqId,
                    'tap_id' => $tapId ?: null,
                    'warehouse_id' => $salesWh->id,
                    'requestor_name' => "{$sales->name} ({$sales->code})",
                    'party_name' => "Tujuan: {$salesWh->name}",
                    'requested_amount' => $totalReqQty,
                    'description' => "Request Stok {$totalReqQty} pcs ({$itemSummary})" . ($notes !== '' ? " • Catatan: {$notes}" : ''),
                    'status' => 'PENDING',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));
            }

            // Notif ke Sales (langsung antre ke Admin Gudang tanpa SPV)
            MobileOrderController::logSalesActivity([
                'user_id' => (int) ($user->id ?? 0),
                'sales_id' => (int) $sales->id,
                'tap_id' => $tapId ?: null,
                'activity_type' => 'STOCK_REQUEST_CREATED',
                'title' => "Request Stok Diajukan • {$docNumber}",
                'subtitle' => "Menunggu proses Admin Gudang • {$itemSummary}",
                'badge_text' => 'MENUNGGU ADMIN',
                'badge_tone' => 'sky',
                'reference_type' => 'STOCK_REQUEST',
                'reference_id' => (int) $reqId,
                'meta' => ['clickable' => false],
                'occurred_at' => $now,
            ]);

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'STOCK_REQUEST',
                "Sales Mobile mengajukan Request Stok {$docNumber} ({$itemSummary}).",
                $docNumber,
                'INFO',
                null,
                ['ringkasan' => $itemSummary, 'status' => 'APPROVED_SPV'],
                $user
            );

            $createdRow = $this->baseRequestQuery()->where('stock_requests.id', $reqId)->first();

            return response()->json([
                'success' => true,
                'message' => "Request Stok [{$docNumber}] berhasil dikirim langsung ke Admin Gudang.",
                'data' => $createdRow ? $this->formatRequestRow($createdRow) : null,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengajukan Request Stok: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/mobile/stock-requests/{id}/resubmit
     * Edit & Ajukan Ulang request yang ditolak (REJECTED_SPV / REJECTED_ADMIN) -> status RESUBMITTED.
     */
    public function resubmit(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];

        $row = DB::table('stock_requests')->where('id', $id)->first();
        if (!$row || (int) $row->sales_id !== (int) $sales->id) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen Request Stok tidak ditemukan.',
            ], 404);
        }

        if (!in_array($row->status, ['REJECTED_SPV', 'REJECTED_ADMIN'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Request Stok hanya dapat diedit & diajukan ulang apabila berstatus Ditolak (SPV / Admin). Request yang masih pending hanya dapat dibatalkan.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|min:1',
            'items.*.quantity' => 'required|integer|min:1|max:999999',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $preparedItems = $this->prepareValidItems($request->input('items', []));
        if (empty($preparedItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Item produk yang dipilih tidak valid atau tidak aktif.',
            ], 422);
        }

        $supervisorId = !empty($sales->supervisor_id)
            ? (int) $sales->supervisor_id
            : (!empty($row->supervisor_id) ? (int) $row->supervisor_id : null);

        $now = now();
        $notes = trim((string) $request->input('notes', ''));
        $newResubmitCount = ((int) $row->resubmit_count) + 1;

        DB::beginTransaction();
        try {
            DB::table('stock_requests')->where('id', $row->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_requests', [
                'supervisor_id' => $supervisorId,
                'request_date' => Carbon::today()->toDateString(),
                'status' => 'APPROVED_SPV',
                'resubmit_count' => $newResubmitCount,
                'notes' => $notes !== '' ? $notes : null,
                'updated_at' => $now,
            ], $user));

            DB::table('stock_request_items')->where('stock_request_id', $row->id)->delete();
            foreach ($preparedItems as $it) {
                DB::table('stock_request_items')->insert(\App\Services\AuditStamp::onCreateTx('stock_request_items', [
                    'stock_request_id' => $row->id,
                    'product_id' => $it['product_id'],
                    'quantity' => $it['quantity'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));
            }

            $itemSummary = $this->buildItemSummaryText($preparedItems);
            $totalReqQty = (int) collect($preparedItems)->sum('quantity');

            // Sinkronkan pengajuan ulang ke Pusat Persetujuan Web (/approvals)
            if (\Illuminate\Support\Facades\Schema::hasTable('approvals')) {
                $existingApp = DB::table('approvals')
                    ->where('approval_type', 'STOCK_REQUEST')
                    ->where('reference_id', $row->id)
                    ->orderByDesc('id')
                    ->first();
                $descText = "Request Stok (Revisi #{$newResubmitCount}) {$totalReqQty} pcs ({$itemSummary})" . ($notes !== '' ? " • Catatan: {$notes}" : '');
                if ($existingApp) {
                    DB::table('approvals')->where('id', $existingApp->id)->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                        'requested_amount' => $totalReqQty,
                        'description' => $descText,
                        'status' => 'PENDING',
                        'approver_name' => null,
                        'approver_notes' => null,
                        'action_date' => null,
                        'updated_at' => $now,
                    ], $user));
                } else {
                    $destWhName = DB::table('warehouses')->where('id', $row->destination_warehouse_id)->value('name') ?? 'Gudang Sales';
                    DB::table('approvals')->insert(\App\Services\AuditStamp::onCreateTx('approvals', [
                        'approval_type' => 'STOCK_REQUEST',
                        'doc_number' => $row->doc_number,
                        'reference_id' => $row->id,
                        'tap_id' => $row->tap_id ?: null,
                        'warehouse_id' => $row->destination_warehouse_id ?: null,
                        'requestor_name' => "{$sales->name} ({$sales->code})",
                        'party_name' => "Tujuan: {$destWhName}",
                        'requested_amount' => $totalReqQty,
                        'description' => $descText,
                        'status' => 'PENDING',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $user));
                }
            }

            // Notif ke Sales (pengajuan ulang langsung masuk Admin Gudang)
            MobileOrderController::logSalesActivity([
                'user_id' => (int) ($user->id ?? 0),
                'sales_id' => (int) $sales->id,
                'tap_id' => $row->tap_id,
                'activity_type' => 'STOCK_REQUEST_RESUBMITTED',
                'title' => "Pengajuan Ulang Stok • {$row->doc_number}",
                'subtitle' => "Revisi ke-{$newResubmitCount} dikirim ke Admin Gudang • {$itemSummary}",
                'badge_text' => 'AJUAN ULANG',
                'badge_tone' => 'sky',
                'reference_type' => 'STOCK_REQUEST',
                'reference_id' => (int) $row->id,
                'meta' => ['clickable' => false],
                'occurred_at' => $now,
            ]);

            DB::commit();

            $updatedRow = $this->baseRequestQuery()->where('stock_requests.id', $row->id)->first();

            return response()->json([
                'success' => true,
                'message' => "Pengajuan ulang Request Stok [{$row->doc_number}] berhasil dikirim ke Admin Gudang.",
                'data' => $updatedRow ? $this->formatRequestRow($updatedRow) : null,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengajukan ulang Request Stok: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/mobile/stock-requests/{id}/cancel
     * Sales membatalkan request yang masih PENDING_SPV / RESUBMITTED / REJECTED_SPV / REJECTED_ADMIN.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];

        $row = DB::table('stock_requests')->where('id', $id)->first();
        if (!$row || (int) $row->sales_id !== (int) $sales->id) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen Request Stok tidak ditemukan.',
            ], 404);
        }

        if (!in_array($row->status, ['PENDING_SPV', 'RESUBMITTED', 'APPROVED_SPV', 'REJECTED_SPV', 'REJECTED_ADMIN'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Request Stok yang sudah dikirim atau dibatalkan tidak dapat dibatalkan lagi.',
            ], 422);
        }

        $now = now();
        DB::table('stock_requests')->where('id', $row->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_requests', [
            'status' => 'CANCELLED',
            'updated_at' => $now,
        ], $user));

        if (\Illuminate\Support\Facades\Schema::hasTable('approvals')) {
            DB::table('approvals')
                ->where('approval_type', 'STOCK_REQUEST')
                ->where('reference_id', $row->id)
                ->where('status', 'PENDING')
                ->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                    'status' => 'REJECTED',
                    'approver_name' => (string) ($sales->name ?? 'Sales'),
                    'approver_notes' => 'Dibatalkan oleh Sales via Mobile.',
                    'action_date' => $now,
                    'updated_at' => $now,
                ], $user));
        }

        MobileOrderController::logSalesActivity([
            'user_id' => (int) ($user->id ?? 0),
            'sales_id' => (int) $sales->id,
            'tap_id' => $row->tap_id,
            'activity_type' => 'STOCK_REQUEST_CANCELLED',
            'title' => "Request Stok Dibatalkan • {$row->doc_number}",
            'subtitle' => 'Pengajuan request stok dibatalkan oleh sales.',
            'badge_text' => 'DIBATALKAN',
            'badge_tone' => 'slate',
            'reference_type' => 'STOCK_REQUEST',
            'reference_id' => (int) $row->id,
            'meta' => ['clickable' => false],
            'occurred_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Request Stok [{$row->doc_number}] berhasil dibatalkan.",
        ]);
    }

    /**
     * GET /api/mobile/stock-requests/spv-list?tab=pending|history|all
     * Khusus SPV: daftar request stok dari semua sales di bawahnya.
     */
    public function spvList(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $spv = $ctx['sales'];
        $tab = strtolower(trim((string) $request->query('tab', 'pending')));

        $pendingCount = DB::table('stock_requests')
            ->where('supervisor_id', $spv->id)
            ->whereIn('status', ['PENDING_SPV', 'RESUBMITTED'])
            ->count();

        $query = $this->baseRequestQuery()
            ->where('stock_requests.supervisor_id', $spv->id);

        if ($tab === 'pending') {
            $query->whereIn('stock_requests.status', ['PENDING_SPV', 'RESUBMITTED']);
        } elseif ($tab === 'history') {
            $query->whereIn('stock_requests.status', ['APPROVED_SPV', 'REJECTED_SPV', 'REJECTED_ADMIN', 'SENT', 'CANCELLED']);
        }

        $rows = $query
            ->orderByRaw("CASE WHEN stock_requests.status IN ('PENDING_SPV', 'RESUBMITTED') THEN 0 ELSE 1 END")
            ->orderByDesc('stock_requests.updated_at')
            ->limit(80)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'tab' => $tab,
                'pending_count' => (int) $pendingCount,
                'requests' => $this->formatRequestCollection($rows, true),
            ],
        ]);
    }

    /**
     * POST /api/mobile/stock-requests/{id}/spv-action
     * Khusus SPV: Accept (APPROVE) atau Tolak (REJECT dengan alasan wajib).
     */
    public function spvAction(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $spvUser = $ctx['user'];
        $spv = $ctx['sales'];

        $validator = Validator::make($request->all(), [
            'action' => 'required|string|in:APPROVE,REJECT',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $action = strtoupper((string) $request->input('action'));
        $notes = trim((string) $request->input('notes', ''));

        if ($action === 'REJECT' && $notes === '') {
            return response()->json([
                'success' => false,
                'message' => 'Alasan penolakan wajib diisi agar sales dapat melakukan revisi.',
            ], 422);
        }

        $row = DB::table('stock_requests')->where('id', $id)->first();
        if (!$row || (int) $row->supervisor_id !== (int) $spv->id) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen Request Stok tidak ditemukan atau bukan tanggung jawab SPV Anda.',
            ], 404);
        }

        if (!in_array($row->status, ['PENDING_SPV', 'RESUBMITTED'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Request Stok [{$row->doc_number}] sudah diproses sebelumnya (Status: {$this->statusLabel($row->status)}).",
            ], 422);
        }

        $salesRow = DB::table('sales')->where('id', $row->sales_id)->first();
        $salesName = $salesRow ? (string) $salesRow->name : 'Sales';
        $salesUserId = $this->resolveUserIdBySalesId((int) $row->sales_id);
        $now = now();

        DB::beginTransaction();
        try {
            if ($action === 'APPROVE') {
                DB::table('stock_requests')->where('id', $row->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_requests', [
                    'status' => 'APPROVED_SPV',
                    'spv_action_by' => $spv->id,
                    'spv_action_by_name' => $spv->name,
                    'spv_action_at' => $now,
                    'spv_notes' => $notes !== '' ? $notes : null,
                    'updated_at' => $now,
                ], $spvUser));

                // Notif ke Sales (info)
                MobileOrderController::logSalesActivity([
                    'user_id' => $salesUserId,
                    'sales_id' => (int) $row->sales_id,
                    'tap_id' => $row->tap_id,
                    'activity_type' => 'STOCK_REQUEST_APPROVED_SPV',
                    'title' => "Request Stok Disetujui SPV • {$row->doc_number}",
                    'subtitle' => "Disetujui oleh {$spv->name}. Menunggu pengiriman dari Admin Inventory.",
                    'badge_text' => 'ACC SPV',
                    'badge_tone' => 'emerald',
                    'reference_type' => 'STOCK_REQUEST',
                    'reference_id' => (int) $row->id,
                    'meta' => ['clickable' => false],
                    'occurred_at' => $now,
                ]);

                // Notif log ke SPV (info)
                MobileOrderController::logSalesActivity([
                    'user_id' => (int) ($spvUser->id ?? 0),
                    'sales_id' => (int) $spv->id,
                    'tap_id' => $row->tap_id,
                    'activity_type' => 'STOCK_REQUEST_SPV_APPROVED_LOG',
                    'title' => "Anda Menyetujui Request • {$salesName}",
                    'subtitle' => "{$row->doc_number} diteruskan ke antrean kirim Admin Inventory.",
                    'badge_text' => 'DISETUJUI',
                    'badge_tone' => 'emerald',
                    'reference_type' => 'STOCK_REQUEST',
                    'reference_id' => (int) $row->id,
                    'meta' => ['clickable' => false],
                    'occurred_at' => $now,
                ]);

                $msg = "Request Stok [{$row->doc_number}] dari {$salesName} berhasil DISETUJUI dan diteruskan ke Admin Inventory.";
            } else {
                DB::table('stock_requests')->where('id', $row->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_requests', [
                    'status' => 'REJECTED_SPV',
                    'spv_action_by' => $spv->id,
                    'spv_action_by_name' => $spv->name,
                    'spv_action_at' => $now,
                    'spv_notes' => $notes,
                    'updated_at' => $now,
                ], $spvUser));

                // Notif ke Sales (info + alasan tolak)
                MobileOrderController::logSalesActivity([
                    'user_id' => $salesUserId,
                    'sales_id' => (int) $row->sales_id,
                    'tap_id' => $row->tap_id,
                    'activity_type' => 'STOCK_REQUEST_REJECTED_SPV',
                    'title' => "Request Stok Ditolak SPV • {$row->doc_number}",
                    'subtitle' => "Ditolak {$spv->name}: {$notes}",
                    'badge_text' => 'DITOLAK SPV',
                    'badge_tone' => 'rose',
                    'reference_type' => 'STOCK_REQUEST',
                    'reference_id' => (int) $row->id,
                    'meta' => ['clickable' => false],
                    'occurred_at' => $now,
                ]);

                // Notif log ke SPV (info)
                MobileOrderController::logSalesActivity([
                    'user_id' => (int) ($spvUser->id ?? 0),
                    'sales_id' => (int) $spv->id,
                    'tap_id' => $row->tap_id,
                    'activity_type' => 'STOCK_REQUEST_SPV_REJECTED_LOG',
                    'title' => "Anda Menolak Request • {$salesName}",
                    'subtitle' => "{$row->doc_number} • Alasan: {$notes}",
                    'badge_text' => 'DITOLAK',
                    'badge_tone' => 'rose',
                    'reference_type' => 'STOCK_REQUEST',
                    'reference_id' => (int) $row->id,
                    'meta' => ['clickable' => false],
                    'occurred_at' => $now,
                ]);

                $msg = "Request Stok [{$row->doc_number}] dari {$salesName} telah DITOLAK.";
            }

            DB::commit();

            $updated = $this->baseRequestQuery()->where('stock_requests.id', $row->id)->first();
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $updated ? $this->formatRequestRow($updated) : null,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses approval: ' . $e->getMessage(),
            ], 500);
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function baseRequestQuery()
    {
        return DB::table('stock_requests')
            ->join('sales', 'stock_requests.sales_id', '=', 'sales.id')
            ->leftJoin('sales as spv', 'stock_requests.supervisor_id', '=', 'spv.id')
            ->leftJoin('warehouses as dest_wh', 'stock_requests.destination_warehouse_id', '=', 'dest_wh.id')
            ->leftJoin('warehouses as src_wh', 'stock_requests.source_warehouse_id', '=', 'src_wh.id')
            ->leftJoin('stock_movements', 'stock_requests.stock_movement_id', '=', 'stock_movements.id')
            ->select(
                'stock_requests.*',
                'sales.name as sales_name',
                'sales.code as sales_code',
                'spv.name as supervisor_name',
                'dest_wh.name as dest_warehouse_name',
                'src_wh.name as source_warehouse_name',
                'stock_movements.doc_number as sm_number'
            );
    }

    private function formatRequestCollection($rows, bool $includeTapWarehouseStock = false): array
    {
        $ids = collect($rows)->pluck('id')->all();
        $itemsByReq = !empty($ids)
            ? DB::table('stock_request_items')
                ->join('products', 'stock_request_items.product_id', '=', 'products.id')
                ->whereIn('stock_request_items.stock_request_id', $ids)
                ->select(
                    'stock_request_items.stock_request_id',
                    'stock_request_items.product_id',
                    'stock_request_items.quantity',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom'
                )
                ->orderBy('stock_request_items.id')
                ->get()
                ->groupBy('stock_request_id')
            : collect();

        $tapStockContext = null;
        if ($includeTapWarehouseStock && !empty($ids)) {
            $tapIds = collect($rows)
                ->pluck('tap_id')
                ->filter(fn ($tid) => !empty($tid))
                ->map(fn ($tid) => (int) $tid)
                ->unique()
                ->values()
                ->all();

            $productIds = $itemsByReq
                ->flatten(1)
                ->pluck('product_id')
                ->map(fn ($pid) => (int) $pid)
                ->unique()
                ->values()
                ->all();

            $hasWhByTap = [];
            $stockByTapProduct = [];

            if (!empty($tapIds)) {
                $tapWarehouses = DB::table('warehouses')
                    ->whereIn('tap_id', $tapIds)
                    ->whereIn('type', ['MAIN', 'INVENTORY'])
                    ->where('status', 'ACTIVE')
                    ->select('id', 'tap_id', 'type')
                    ->get();

                $whMap = [];
                foreach ($tapWarehouses as $wh) {
                    $tid = (int) $wh->tap_id;
                    $wType = strtoupper((string) $wh->type);
                    $hasWhByTap[$tid][$wType] = true;
                    $whMap[(int) $wh->id] = ['tap_id' => $tid, 'type' => $wType];
                }

                if (!empty($whMap) && !empty($productIds)) {
                    $hasReservedCol = Schema::hasColumn('stock_balances', 'reserved_quantity');
                    $balQuery = DB::table('stock_balances')
                        ->whereIn('warehouse_id', array_keys($whMap))
                        ->whereIn('product_id', $productIds)
                        ->select(
                            'warehouse_id',
                            'product_id',
                            'quantity',
                            $hasReservedCol ? 'reserved_quantity' : DB::raw('0 as reserved_quantity')
                        )
                        ->get();

                    foreach ($balQuery as $b) {
                        $info = $whMap[(int) $b->warehouse_id] ?? null;
                        if (!$info) {
                            continue;
                        }
                        $avail = max(0, (int) $b->quantity - (int) ($b->reserved_quantity ?? 0));
                        $tid = $info['tap_id'];
                        $wType = $info['type'];
                        $pid = (int) $b->product_id;
                        $stockByTapProduct[$tid][$pid][$wType] = ($stockByTapProduct[$tid][$pid][$wType] ?? 0) + $avail;
                    }
                }
            }

            $tapStockContext = [
                'has_wh' => $hasWhByTap,
                'stock' => $stockByTapProduct,
            ];
        }

        $out = [];
        foreach ($rows as $row) {
            $out[] = $this->formatRequestRow($row, $itemsByReq->get($row->id, collect()), $tapStockContext);
        }
        return $out;
    }

    private function formatRequestRow(object $row, $preloadedItems = null, ?array $tapStockContext = null): array
    {
        $rawItems = $preloadedItems ?? DB::table('stock_request_items')
            ->join('products', 'stock_request_items.product_id', '=', 'products.id')
            ->where('stock_request_items.stock_request_id', $row->id)
            ->select(
                'stock_request_items.product_id',
                'stock_request_items.quantity',
                'products.sku',
                'products.name as product_name',
                'products.uom'
            )
            ->orderBy('stock_request_items.id')
            ->get();

        $tapId = (int) ($row->tap_id ?? 0);
        $hasMainWh = $tapStockContext !== null
            ? (bool) ($tapStockContext['has_wh'][$tapId]['MAIN'] ?? false)
            : false;
        $hasInvWh = $tapStockContext !== null
            ? (bool) ($tapStockContext['has_wh'][$tapId]['INVENTORY'] ?? false)
            : false;

        $items = [];
        $totalQty = 0;
        foreach ($rawItems as $it) {
            $qty = (int) $it->quantity;
            $pid = (int) $it->product_id;
            $totalQty += $qty;

            $itemData = [
                'product_id' => $pid,
                'sku' => (string) ($it->sku ?? '-'),
                'product_name' => (string) ($it->product_name ?? '-'),
                'uom' => (string) ($it->uom ?? 'PCS'),
                'quantity' => $qty,
            ];

            if ($tapStockContext !== null) {
                $mainStock = (int) ($tapStockContext['stock'][$tapId][$pid]['MAIN'] ?? 0);
                $invStock = (int) ($tapStockContext['stock'][$tapId][$pid]['INVENTORY'] ?? 0);
                $itemData['tap_main_stock'] = $mainStock;
                $itemData['tap_inv_stock'] = $invStock;
                $itemData['tap_total_stock'] = $mainStock + $invStock;
                $itemData['has_main_wh'] = $hasMainWh;
                $itemData['has_inv_wh'] = $hasInvWh;
            }

            $items[] = $itemData;
        }

        $createdAt = $row->created_at ? Carbon::parse($row->created_at) : now();
        $spvAt = $row->spv_action_at ? Carbon::parse($row->spv_action_at) : null;
        $adminAt = $row->admin_action_at ? Carbon::parse($row->admin_action_at) : null;

        $rejectionReason = null;
        $rejectedBy = null;
        if ($row->status === 'REJECTED_SPV') {
            $rejectionReason = $row->spv_notes;
            $rejectedBy = 'SPV ' . ($row->spv_action_by_name ?: ($row->supervisor_name ?? ''));
        } elseif ($row->status === 'REJECTED_ADMIN') {
            $rejectionReason = $row->admin_notes;
            $rejectedBy = 'Admin ' . ($row->admin_action_by_name ?: 'Inventory');
        }

        return [
            'id' => (int) $row->id,
            'doc_number' => (string) $row->doc_number,
            'request_date' => (string) $row->request_date,
            'request_date_label' => $createdAt->format('d M Y'),
            'request_time' => $createdAt->format('H:i'),
            'status' => (string) $row->status,
            'status_label' => $this->statusLabel((string) $row->status),
            'is_resubmitted' => ((int) ($row->resubmit_count ?? 0)) > 0,
            'resubmit_count' => (int) ($row->resubmit_count ?? 0),
            'sales_id' => (int) $row->sales_id,
            'sales_name' => (string) ($row->sales_name ?? '-'),
            'sales_code' => (string) ($row->sales_code ?? '-'),
            'supervisor_name' => (string) ($row->supervisor_name ?? '-'),
            'dest_warehouse_name' => (string) ($row->dest_warehouse_name ?? '-'),
            'source_warehouse_name' => $row->source_warehouse_name ? (string) $row->source_warehouse_name : null,
            'sm_number' => $row->sm_number ? (string) $row->sm_number : null,
            'notes' => $row->notes ? (string) $row->notes : null,
            'spv_action_by_name' => $row->spv_action_by_name ? (string) $row->spv_action_by_name : null,
            'spv_action_at_label' => $spvAt ? $spvAt->format('d M Y, H:i') : null,
            'spv_notes' => $row->spv_notes ? (string) $row->spv_notes : null,
            'admin_action_by_name' => $row->admin_action_by_name ? (string) $row->admin_action_by_name : null,
            'admin_action_at_label' => $adminAt ? $adminAt->format('d M Y, H:i') : null,
            'admin_notes' => $row->admin_notes ? (string) $row->admin_notes : null,
            'rejection_reason' => $rejectionReason ? (string) $rejectionReason : null,
            'rejected_by' => $rejectedBy ? trim((string) $rejectedBy) : null,
            'can_edit' => in_array($row->status, ['REJECTED_SPV', 'REJECTED_ADMIN'], true),
            'can_cancel' => in_array($row->status, ['PENDING_SPV', 'RESUBMITTED', 'APPROVED_SPV', 'REJECTED_SPV', 'REJECTED_ADMIN'], true),
            'total_items' => count($items),
            'total_qty' => $totalQty,
            'items' => $items,
        ];
    }

    private function findActiveRequestForSales(int $salesId): ?object
    {
        return $this->baseRequestQuery()
            ->where('stock_requests.sales_id', $salesId)
            ->whereIn('stock_requests.status', self::ACTIVE_STATUSES)
            ->orderByDesc('stock_requests.id')
            ->first();
    }

    private function resolveBlockReason(?array $activePayload, ?object $supervisor, ?object $salesWh): ?string
    {
        if (!$salesWh) {
            return 'Gudang Sales aktif Anda belum terdaftar. Hubungi Admin.';
        }
        if ($activePayload !== null) {
            return "Masih ada request aktif ({$activePayload['doc_number']} - {$activePayload['status_label']}).";
        }
        return null;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'PENDING_SPV' => 'Menunggu Admin Gudang',
            'RESUBMITTED' => 'Pengajuan Ulang',
            'APPROVED_SPV' => 'Menunggu Admin Gudang',
            'REJECTED_SPV' => 'Ditolak SPV',
            'REJECTED_ADMIN' => 'Ditolak Admin',
            'SENT' => 'Sudah Dikirim (SM)',
            'CANCELLED' => 'Dibatalkan',
            default => $status,
        };
    }

    private function prepareValidItems(array $rawItems): array
    {
        $grouped = [];
        foreach ($rawItems as $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            $qty = (int) ($it['quantity'] ?? 0);
            if ($pid <= 0 || $qty <= 0) continue;
            $grouped[$pid] = ($grouped[$pid] ?? 0) + $qty;
        }
        if (empty($grouped)) return [];

        $productsQuery = DB::table('products')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->whereIn('products.id', array_keys($grouped))
            ->where('products.status', 'ACTIVE');

        $this->applyNonVirtualProductFilter($productsQuery, true);

        $products = $productsQuery
            ->select('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('id');

        $prepared = [];
        foreach ($grouped as $pid => $qty) {
            if (!isset($products[$pid])) continue;
            $prepared[] = [
                'product_id' => $pid,
                'product_name' => (string) $products[$pid]->name,
                'quantity' => $qty,
            ];
        }
        return $prepared;
    }

    /**
     * Kecualikan produk virtual & saldo NGRS dari Request Stok fisik mobile.
     */
    private function applyNonVirtualProductFilter($query, bool $hasCategoryJoin = false): void
    {
        if (Schema::hasColumn('products', 'is_virtual')) {
            $query->where(function ($q) {
                $q->whereNull('products.is_virtual')
                    ->orWhere('products.is_virtual', 0);
            });
        }

        $query->where(function ($q) use ($hasCategoryJoin) {
            $q->whereRaw('UPPER(COALESCE(products.name, "")) NOT LIKE ?', ['%NGRS%'])
                ->whereRaw('UPPER(COALESCE(products.sku, "")) NOT LIKE ?', ['%NGRS%'])
                ->whereRaw('UPPER(COALESCE(products.type, "")) NOT LIKE ?', ['%NGRS%']);
            if ($hasCategoryJoin) {
                $q->whereRaw('UPPER(COALESCE(product_categories.name, "")) NOT LIKE ?', ['%NGRS%']);
            }
        });
    }

    private function buildItemSummaryText(array $preparedItems): string
    {
        $parts = [];
        $totalQty = 0;
        foreach (array_slice($preparedItems, 0, 2) as $it) {
            $parts[] = "{$it['product_name']} ({$it['quantity']} pcs)";
        }
        foreach ($preparedItems as $it) {
            $totalQty += $it['quantity'];
        }
        $extra = count($preparedItems) > 2 ? ' +' . (count($preparedItems) - 2) . ' item lainnya' : '';
        return implode(', ', $parts) . $extra . " • Total {$totalQty} pcs";
    }

    private function resolveSalesContext(Request $request): ?array
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return null;
        }

        $sales = DB::table('sales')->where('id', $user->sales_id)->first();
        if (!$sales) {
            return null;
        }

        return ['user' => $user, 'sales' => $sales];
    }

    private function resolveSalesWarehouse(int $salesId): ?object
    {
        return DB::table('warehouses')
            ->where('sales_id', $salesId)
            ->where('status', 'ACTIVE')
            ->orderBy('id')
            ->first();
    }

    private function resolveUserIdBySalesId(int $salesId): int
    {
        return (int) (DB::table('users')->where('sales_id', $salesId)->value('id') ?? 0);
    }

    private function salesNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Profil Sales tidak ditemukan pada akun ini.',
        ], 403);
    }
}
