<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileStockMovementController extends Controller
{
    /**
     * GET /api/mobile/stock-movements/init
     * Data awal untuk form Kirim Stok antar Sales 1 TAP:
     * - Info gudang pengirim
     * - Daftar sales tujuan aktif dalam 1 TAP (punya gudang SALES aktif, bukan diri sendiri)
     * - Daftar produk berstok > 0 (tidak expired) di gudang pengirim
     */
    public function initForm(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if ($ctx === null) {
            return $this->forbiddenResponse('Profil Sales atau Gudang Sales tidak ditemukan pada akun ini.');
        }

        $sales = $ctx['sales'];
        $warehouse = $ctx['warehouse'];
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        // 1. Rekan sesama SALES aktif dalam 1 TAP yang memiliki gudang SALES aktif
        $peerSales = DB::table('sales')
            ->join('warehouses', function ($j) {
                $j->on('warehouses.sales_id', '=', 'sales.id')
                    ->where('warehouses.type', '=', 'SALES')
                    ->where('warehouses.status', '=', 'ACTIVE');
            })
            ->where('sales.status', 'ACTIVE')
            ->where('sales.tap_id', (int) $sales->tap_id)
            ->where('sales.id', '!=', (int) $sales->id)
            ->where(function ($q) {
                $q->whereNull('sales.sales_level')
                    ->orWhereRaw("UPPER(TRIM(sales.sales_level)) = 'SALES'");
            })
            ->select(
                'sales.id as sales_id',
                'sales.code as sales_code',
                'sales.name as sales_name',
                'warehouses.id as warehouse_id',
                'warehouses.name as warehouse_name'
            )
            ->orderBy('sales.name')
            ->get()
            ->unique('sales_id')
            ->map(fn ($p) => [
                'sales_id' => (int) $p->sales_id,
                'sales_code' => (string) ($p->sales_code ?? ''),
                'sales_name' => (string) ($p->sales_name ?? ''),
                'warehouse_id' => (int) $p->warehouse_id,
                'warehouse_name' => (string) ($p->warehouse_name ?? ''),
            ])
            ->values()
            ->all();

        // 2. Daftar item berstok > 0 (tersedia & tidak expired) di gudang pengirim
        $products = DB::table('stock_balances')
            ->join('products', 'stock_balances.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->where('stock_balances.warehouse_id', (int) $warehouse->id)
            ->where('products.status', 'ACTIVE')
            ->whereRaw('(stock_balances.quantity - COALESCE(stock_balances.reserved_quantity, 0)) > 0')
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('products.expired_date')
                    ->orWhere('products.expired_date', '>=', $todayStr);
            })
            ->select(
                'products.id',
                'products.sku',
                'products.name',
                'products.uom',
                'products.type',
                'product_categories.name as category_name',
                DB::raw('(stock_balances.quantity - COALESCE(stock_balances.reserved_quantity, 0)) as available_qty')
            )
            ->orderBy('products.name')
            ->get()
            ->map(fn ($p) => [
                'product_id' => (int) $p->id,
                'sku' => (string) ($p->sku ?? ''),
                'name' => (string) ($p->name ?? ''),
                'uom' => (string) ($p->uom ?: 'pcs'),
                'type_label' => (string) ($p->category_name ?: ($p->type ?: 'Produk')),
                'available_qty' => (int) $p->available_qty,
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'own_warehouse' => [
                    'id' => (int) $warehouse->id,
                    'name' => (string) $warehouse->name,
                    'tap_name' => (string) ($sales->tap_name ?? ''),
                ],
                'peer_sales' => $peerSales,
                'products' => $products,
            ],
        ]);
    }

    /**
     * GET /api/mobile/stock-movements
     * Mengembalikan daftar:
     * - incoming: stok masuk untuk gudang sales ini (PENDING dari sesama Sales atau Admin Web + riwayat COMPLETED/REJECTED)
     * - outgoing: stok keluar yang dikirim oleh gudang sales ini (PENDING/COMPLETED/REJECTED/CANCELLED)
     */
    public function index(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if ($ctx === null) {
            return $this->forbiddenResponse('Profil Sales atau Gudang Sales tidak ditemukan pada akun ini.');
        }

        $warehouseId = (int) $ctx['warehouse']->id;

        $incomingRaw = DB::table('stock_movements as sm')
            ->join('warehouses as src', 'sm.source_warehouse_id', '=', 'src.id')
            ->join('warehouses as dst', 'sm.destination_warehouse_id', '=', 'dst.id')
            ->leftJoin('sales as src_sales', 'src.sales_id', '=', 'src_sales.id')
            ->leftJoin('users as creator', 'sm.created_by', '=', 'creator.id')
            ->where('sm.destination_warehouse_id', $warehouseId)
            ->select(
                'sm.*',
                'src.name as source_warehouse_name',
                'src.type as source_warehouse_type',
                'src_sales.name as source_sales_name',
                'dst.name as dest_warehouse_name',
                'creator.name as creator_name'
            )
            ->orderByRaw("CASE WHEN sm.status = 'PENDING' THEN 0 ELSE 1 END")
            ->orderByDesc('sm.id')
            ->limit(60)
            ->get();

        $outgoingRaw = DB::table('stock_movements as sm')
            ->join('warehouses as src', 'sm.source_warehouse_id', '=', 'src.id')
            ->join('warehouses as dst', 'sm.destination_warehouse_id', '=', 'dst.id')
            ->leftJoin('sales as dst_sales', 'dst.sales_id', '=', 'dst_sales.id')
            ->where('sm.source_warehouse_id', $warehouseId)
            ->select(
                'sm.*',
                'src.name as source_warehouse_name',
                'dst.name as dest_warehouse_name',
                'dst.type as dest_warehouse_type',
                'dst_sales.name as dest_sales_name'
            )
            ->orderByRaw("CASE WHEN sm.status = 'PENDING' THEN 0 ELSE 1 END")
            ->orderByDesc('sm.id')
            ->limit(60)
            ->get();

        $allIds = $incomingRaw->pluck('id')->merge($outgoingRaw->pluck('id'))->unique()->values()->all();
        $itemsBySm = [];
        if (!empty($allIds)) {
            $itemRows = DB::table('stock_movement_items as smi')
                ->join('products', 'smi.product_id', '=', 'products.id')
                ->whereIn('smi.stock_movement_id', $allIds)
                ->select(
                    'smi.stock_movement_id',
                    'smi.product_id',
                    'smi.quantity',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom'
                )
                ->get();

            foreach ($itemRows as $ir) {
                $itemsBySm[(int) $ir->stock_movement_id][] = [
                    'product_id' => (int) $ir->product_id,
                    'sku' => (string) ($ir->sku ?? ''),
                    'product_name' => (string) ($ir->product_name ?? ''),
                    'uom' => (string) ($ir->uom ?: 'pcs'),
                    'quantity' => (int) ($ir->quantity ?? 0),
                ];
            }
        }

        $pendingIncomingCount = 0;
        $incoming = $incomingRaw->map(function ($r) use ($itemsBySm, &$pendingIncomingCount) {
            $id = (int) $r->id;
            $status = strtoupper((string) ($r->status ?? 'PENDING'));
            $items = $itemsBySm[$id] ?? [];
            $totalQty = array_sum(array_column($items, 'quantity'));
            $isFromSales = strtoupper((string) ($r->source_warehouse_type ?? '')) === 'SALES';
            // Transfer antar Sales wajib disetujui Admin di Dashboard Web (Opsi A)
            $requiresAdminApproval = $isFromSales;
            $canApprove = ($status === 'PENDING') && !$requiresAdminApproval;
            if ($canApprove) {
                $pendingIncomingCount++;
            }
            $senderLabel = $isFromSales
                ? ((string) ($r->source_sales_name ?: $r->source_warehouse_name))
                : ((string) $r->source_warehouse_name . ' (Admin)');

            return [
                'id' => $id,
                'doc_number' => (string) ($r->doc_number ?? ''),
                'movement_date' => (string) ($r->movement_date ?? ''),
                'time' => !empty($r->created_at) ? Carbon::parse($r->created_at)->timezone('Asia/Jakarta')->format('H:i') : '',
                'status' => $status,
                'direction' => 'INCOMING',
                'sender_label' => $senderLabel,
                'receiver_label' => (string) ($r->dest_warehouse_name ?? ''),
                'is_from_admin' => !$isFromSales,
                'requires_admin_approval' => $requiresAdminApproval,
                'can_approve' => $canApprove,
                'notes' => (string) ($r->notes ?? ''),
                'total_qty' => (int) $totalQty,
                'items_count' => count($items),
                'items' => $items,
            ];
        })->values()->all();

        $outgoing = $outgoingRaw->map(function ($r) use ($itemsBySm) {
            $id = (int) $r->id;
            $status = strtoupper((string) ($r->status ?? 'PENDING'));
            $items = $itemsBySm[$id] ?? [];
            $totalQty = array_sum(array_column($items, 'quantity'));
            $isToSales = strtoupper((string) ($r->dest_warehouse_type ?? '')) === 'SALES';
            $receiverLabel = !empty($r->dest_sales_name)
                ? (string) $r->dest_sales_name
                : (string) ($r->dest_warehouse_name ?? '');

            return [
                'id' => $id,
                'doc_number' => (string) ($r->doc_number ?? ''),
                'movement_date' => (string) ($r->movement_date ?? ''),
                'time' => !empty($r->created_at) ? Carbon::parse($r->created_at)->timezone('Asia/Jakarta')->format('H:i') : '',
                'status' => $status,
                'direction' => 'OUTGOING',
                'sender_label' => (string) ($r->source_warehouse_name ?? ''),
                'receiver_label' => $receiverLabel,
                'is_from_admin' => false,
                'requires_admin_approval' => $isToSales,
                'can_approve' => false,
                'notes' => (string) ($r->notes ?? ''),
                'total_qty' => (int) $totalQty,
                'items_count' => count($items),
                'items' => $items,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'pending_incoming_count' => $pendingIncomingCount,
                'incoming' => $incoming,
                'outgoing' => $outgoing,
            ],
        ]);
    }

    /**
     * POST /api/mobile/stock-movements/send
     * Sales mengirim stok dari gudangnya sendiri ke rekan Sales aktif dalam 1 TAP yang sama.
     * Status awal: PENDING (stok pengirim langsung dipotong / in-transit, menunggu approval sales penerima).
     */
    public function send(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if ($ctx === null) {
            return $this->forbiddenResponse('Profil Sales atau Gudang Sales tidak ditemukan pada akun ini.');
        }

        $sales = $ctx['sales'];
        $user = $ctx['user'];
        $sourceWh = $ctx['warehouse'];

        $validated = $request->validate([
            'target_sales_id' => 'required|integer',
            'notes' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $targetSalesId = (int) $validated['target_sales_id'];
        if ($targetSalesId === (int) $sales->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengirim stok ke gudang Anda sendiri.',
            ], 422);
        }

        $targetSales = DB::table('sales')
            ->where('id', $targetSalesId)
            ->where('status', 'ACTIVE')
            ->where('tap_id', (int) $sales->tap_id)
            ->first();

        if (!$targetSales) {
            return response()->json([
                'success' => false,
                'message' => 'Sales tujuan tidak valid atau bukan berada dalam 1 TAP yang sama.',
            ], 422);
        }

        $destWh = DB::table('warehouses')
            ->where('sales_id', $targetSalesId)
            ->where('type', 'SALES')
            ->where('status', 'ACTIVE')
            ->orderBy('id')
            ->first();

        if (!$destWh) {
            return response()->json([
                'success' => false,
                'message' => "Gudang aktif untuk sales {$targetSales->name} belum tersedia.",
            ], 422);
        }

        // Gabungkan duplikat product_id jika ada
        $mergedItems = [];
        foreach ($validated['items'] as $it) {
            $pid = (int) $it['product_id'];
            $qty = (int) $it['quantity'];
            if ($pid > 0 && $qty > 0) {
                $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + $qty;
            }
        }
        if (empty($mergedItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal pilih 1 item untuk dikirim.',
            ], 422);
        }

        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $notes = trim((string) ($validated['notes'] ?? ''));

        DB::beginTransaction();
        try {
            $docNumber = DocumentNumberService::generate(
                'SM',
                'stock_movements',
                ['warehouse_id' => (int) $sourceWh->id, 'tap_id' => (int) $sales->tap_id],
                $todayStr
            );

            $smId = DB::table('stock_movements')->insertGetId(\App\Services\AuditStamp::onCreateTx('stock_movements', [
                'doc_type' => 'SM',
                'doc_number' => $docNumber,
                'source_warehouse_id' => (int) $sourceWh->id,
                'destination_warehouse_id' => (int) $destWh->id,
                'movement_date' => $todayStr,
                'status' => 'PENDING',
                'notes' => $notes !== '' ? $notes : "Transfer antar sales: {$sales->name} -> {$targetSales->name}",
                'created_by' => (int) $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ], $user));

            $totalQty = 0;
            $totalAmount = 0.0;
            $itemPreviewNames = [];

            foreach ($mergedItems as $pid => $qty) {
                $prod = DB::table('products')->where('id', $pid)->first();
                if (!$prod) {
                    throw new \Exception('Salah satu produk tidak ditemukan.');
                }

                $bal = DB::table('stock_balances')
                    ->where('warehouse_id', (int) $sourceWh->id)
                    ->where('product_id', $pid)
                    ->lockForUpdate()
                    ->first();

                $avail = $bal ? ((int) $bal->quantity - (int) ($bal->reserved_quantity ?? 0)) : 0;
                if ($avail < $qty) {
                    throw new \Exception("Stok {$prod->name} tidak mencukupi (Tersedia: {$avail}, Diminta: {$qty}).");
                }

                $newSrcQty = max(0, (int) $bal->quantity - $qty);
                DB::table('stock_balances')
                    ->where('id', $bal->id)
                    ->update(['quantity' => $newSrcQty, 'updated_at' => now()]);

                DB::table('stock_movement_items')->insert(\App\Services\AuditStamp::onCreateTx('stock_movement_items', [
                    'stock_movement_id' => $smId,
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $user));

                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $todayStr,
                    'warehouse_id' => (int) $sourceWh->id,
                    'product_id' => $pid,
                    'doc_type' => 'SM',
                    'doc_number' => $docNumber,
                    'mutation_type' => 'OUT',
                    'quantity' => $qty,
                    'balance_after' => $newSrcQty,
                    'notes' => "Transfer ke {$targetSales->name} (Menunggu Approval)",
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $user));

                $totalQty += $qty;
                $totalAmount += $qty * (float) ($prod->cost_price ?? 0);
                if (count($itemPreviewNames) < 2) {
                    $itemPreviewNames[] = "{$prod->name} ({$qty})";
                }
            }

            // Wajib masuk antrean Pusat Persetujuan Web (Approval Admin di Dashboard)
            if (Schema::hasTable('approvals')) {
                DB::table('approvals')->insert(\App\Services\AuditStamp::onCreateTx('approvals', [
                    'approval_type' => 'STOCK_MOVEMENT',
                    'doc_number' => $docNumber,
                    'reference_id' => $smId,
                    'tap_id' => (int) $sales->tap_id,
                    'warehouse_id' => (int) $destWh->id,
                    'requestor_name' => "{$sales->name} ({$sourceWh->name})",
                    'party_name' => "Tujuan: {$destWh->name}",
                    'requested_amount' => $totalAmount > 0 ? $totalAmount : $totalQty,
                    'description' => "Transfer antar sales {$totalQty} pcs dari {$sales->name} ke {$targetSales->name}. Wajib approval Admin di Dashboard.",
                    'status' => 'PENDING',
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $user));
            }

            // Notifikasi info untuk Sales Penerima (stok masuk setelah di-approve Admin di Dashboard)
            $this->logSalesActivity(
                salesId: (int) $targetSales->id,
                userId: (int) ($targetSales->user_id ?: $user->id),
                tapId: (int) $sales->tap_id,
                type: 'SM_INCOMING',
                title: "Stok Masuk dari {$sales->name}",
                subtitle: "{$docNumber} • {$totalQty} pcs (" . implode(', ', $itemPreviewNames) . ') — Menunggu approval Admin di Dashboard',
                badgeText: 'TUNGGU ADMIN',
                badgeTone: 'amber',
                refId: $smId
            );

            // Notifikasi info untuk Sales Pengirim
            $this->logSalesActivity(
                salesId: (int) $sales->id,
                userId: (int) $user->id,
                tapId: (int) $sales->tap_id,
                type: 'SM_SENT',
                title: "Kirim Stok ke {$targetSales->name}",
                subtitle: "{$docNumber} • {$totalQty} pcs • Menunggu approval Admin di Dashboard",
                badgeText: 'TUNGGU ADMIN',
                badgeTone: 'ink',
                refId: $smId
            );

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'CREATE_STOCK_MOVEMENT',
                "Sales Mobile mengajukan Transfer Stok {$docNumber} ({$totalQty} pcs) ke {$targetSales->name}.",
                $docNumber,
                'INFO',
                null,
                ['tujuan' => $targetSales->name, 'total_qty' => $totalQty . ' pcs', 'status' => 'PENDING'],
                $user
            );

            return response()->json([
                'success' => true,
                'message' => "Transfer {$docNumber} ({$totalQty} pcs) ke {$targetSales->name} berhasil diajukan. Menunggu approval Admin di Dashboard.",
                'data' => [
                    'id' => $smId,
                    'doc_number' => $docNumber,
                    'total_qty' => $totalQty,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim stok: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/mobile/stock-movements/{id}/approve
     * Sales penerima menyetujui stok masuk -> stok resmi bertambah ke gudang sales penerima.
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if ($ctx === null) {
            return $this->forbiddenResponse('Profil Sales atau Gudang Sales tidak ditemukan pada akun ini.');
        }

        $sales = $ctx['sales'];
        $user = $ctx['user'];
        $destWh = $ctx['warehouse'];
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        DB::beginTransaction();
        try {
            $sm = DB::table('stock_movements')->where('id', $id)->lockForUpdate()->first();
            if (!$sm) {
                throw new \Exception('Dokumen transfer stok tidak ditemukan.');
            }
            if ((int) $sm->destination_warehouse_id !== (int) $destWh->id) {
                throw new \Exception('Anda bukan penerima dokumen transfer stok ini.');
            }
            if (strtoupper((string) $sm->status) !== 'PENDING') {
                throw new \Exception("Dokumen {$sm->doc_number} sudah diproses sebelumnya (status: {$sm->status}).");
            }

            // Guard Opsi A: Transfer antar Sales wajib approval Admin di Dashboard Web
            $srcWhCheck = DB::table('warehouses')->where('id', (int) $sm->source_warehouse_id)->first();
            if ($srcWhCheck && strtoupper((string) $srcWhCheck->type) === 'SALES') {
                throw new \Exception('Stock Movement antar Sales wajib disetujui oleh Admin melalui Dashboard Web.');
            }

            $items = DB::table('stock_movement_items')->where('stock_movement_id', $sm->id)->get();
            $totalQty = 0;

            foreach ($items as $it) {
                $qty = (int) $it->quantity;
                $totalQty += $qty;

                $destBal = DB::table('stock_balances')
                    ->where('warehouse_id', (int) $destWh->id)
                    ->where('product_id', (int) $it->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($destBal) {
                    $newQty = (int) $destBal->quantity + $qty;
                    DB::table('stock_balances')
                        ->where('id', $destBal->id)
                        ->update(['quantity' => $newQty, 'updated_at' => now()]);
                } else {
                    $newQty = $qty;
                    DB::table('stock_balances')->insert([
                        'warehouse_id' => (int) $destWh->id,
                        'product_id' => (int) $it->product_id,
                        'quantity' => $newQty,
                        'reserved_quantity' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $todayStr,
                    'warehouse_id' => (int) $destWh->id,
                    'product_id' => (int) $it->product_id,
                    'doc_type' => 'SM',
                    'doc_number' => $sm->doc_number,
                    'mutation_type' => 'IN',
                    'quantity' => $qty,
                    'balance_after' => $newQty,
                    'notes' => "Diterima oleh {$sales->name} via Mobile",
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $user));
            }

            DB::table('stock_movements')->where('id', $sm->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_movements', [
                'status' => 'COMPLETED',
                'updated_at' => now(),
            ], $user));

            // Sinkronkan status di tabel approvals Web
            if (Schema::hasTable('approvals')) {
                DB::table('approvals')
                    ->where('approval_type', 'STOCK_MOVEMENT')
                    ->where('reference_id', $sm->id)
                    ->where('status', 'PENDING')
                    ->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                        'status' => 'APPROVED',
                        'approver_name' => (string) ($sales->name ?: $user->name),
                        'approver_notes' => 'Diterima oleh Sales via Mobile.',
                        'action_date' => now(),
                        'updated_at' => now(),
                    ], $user));
            }

            // Notifikasi untuk penerima & pengirim (jika pengirim adalah sales)
            $this->logSalesActivity(
                salesId: (int) $sales->id,
                userId: (int) $user->id,
                tapId: (int) $sales->tap_id,
                type: 'SM_APPROVED',
                title: "Stok Masuk Diterima ({$sm->doc_number})",
                subtitle: "{$totalQty} pcs resmi masuk ke {$destWh->name}",
                badgeText: 'DITERIMA',
                badgeTone: 'success',
                refId: (int) $sm->id
            );

            $srcWh = DB::table('warehouses')->where('id', (int) $sm->source_warehouse_id)->first();
            if ($srcWh && strtoupper((string) $srcWh->type) === 'SALES' && !empty($srcWh->sales_id)) {
                $srcSales = DB::table('sales')->where('id', (int) $srcWh->sales_id)->first();
                if ($srcSales) {
                    $this->logSalesActivity(
                        salesId: (int) $srcSales->id,
                        userId: (int) ($srcSales->user_id ?: $user->id),
                        tapId: (int) $srcSales->tap_id,
                        type: 'SM_APPROVED',
                        title: "Kiriman Stok Diterima {$sales->name}",
                        subtitle: "{$sm->doc_number} • {$totalQty} pcs telah disetujui penerima",
                        badgeText: 'DITERIMA',
                        badgeTone: 'success',
                        refId: (int) $sm->id
                    );
                }
            }

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'APPROVE_STOCK_MOVEMENT',
                "Sales Mobile menerima Mutasi Stok {$sm->doc_number} ({$totalQty} pcs).",
                $sm->doc_number,
                'INFO',
                ['status' => 'PENDING'],
                ['status' => 'COMPLETED', 'total_qty' => $totalQty . ' pcs'],
                $user
            );

            return response()->json([
                'success' => true,
                'message' => "Stok masuk {$sm->doc_number} ({$totalQty} pcs) berhasil diterima!",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/mobile/stock-movements/{id}/reject
     * Sales penerima menolak stok masuk -> stok dikembalikan utuh ke gudang pengirim.
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if ($ctx === null) {
            return $this->forbiddenResponse('Profil Sales atau Gudang Sales tidak ditemukan pada akun ini.');
        }

        $request->validate([
            'reason' => 'required|string|max:255',
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $sales = $ctx['sales'];
        $user = $ctx['user'];
        $destWh = $ctx['warehouse'];
        $reason = trim((string) $request->input('reason'));
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        DB::beginTransaction();
        try {
            $sm = DB::table('stock_movements')->where('id', $id)->lockForUpdate()->first();
            if (!$sm) {
                throw new \Exception('Dokumen transfer stok tidak ditemukan.');
            }
            if ((int) $sm->destination_warehouse_id !== (int) $destWh->id) {
                throw new \Exception('Anda bukan penerima dokumen transfer stok ini.');
            }
            if (strtoupper((string) $sm->status) !== 'PENDING') {
                throw new \Exception("Dokumen {$sm->doc_number} sudah diproses sebelumnya (status: {$sm->status}).");
            }

            // Guard Opsi A: Transfer antar Sales wajib ditolak/disetujui Admin di Dashboard Web
            $srcWhCheck = DB::table('warehouses')->where('id', (int) $sm->source_warehouse_id)->first();
            if ($srcWhCheck && strtoupper((string) $srcWhCheck->type) === 'SALES') {
                throw new \Exception('Stock Movement antar Sales wajib diproses (disetujui/ditolak) oleh Admin melalui Dashboard Web.');
            }

            $totalQty = $this->returnStockToSource($sm, $todayStr, 'SM_REJECT', "Ditolak {$sales->name}: {$reason}");

            $newNotes = trim(($sm->notes ? $sm->notes . ' | ' : '') . "[DITOLAK {$sales->name}: {$reason}]");
            DB::table('stock_movements')->where('id', $sm->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_movements', [
                'status' => 'REJECTED',
                'notes' => $newNotes,
                'updated_at' => now(),
            ], $user));

            if (Schema::hasTable('approvals')) {
                DB::table('approvals')
                    ->where('approval_type', 'STOCK_MOVEMENT')
                    ->where('reference_id', $sm->id)
                    ->where('status', 'PENDING')
                    ->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                        'status' => 'REJECTED',
                        'approver_name' => (string) ($sales->name ?: $user->name),
                        'approver_notes' => "Ditolak Sales via Mobile: {$reason}",
                        'action_date' => now(),
                        'updated_at' => now(),
                    ], $user));
            }

            $this->logSalesActivity(
                salesId: (int) $sales->id,
                userId: (int) $user->id,
                tapId: (int) $sales->tap_id,
                type: 'SM_REJECTED',
                title: "Stok Masuk Ditolak ({$sm->doc_number})",
                subtitle: "{$totalQty} pcs dikembalikan ke pengirim • Alasan: {$reason}",
                badgeText: 'DITOLAK',
                badgeTone: 'maroon',
                refId: (int) $sm->id
            );

            $srcWh = DB::table('warehouses')->where('id', (int) $sm->source_warehouse_id)->first();
            if ($srcWh && strtoupper((string) $srcWh->type) === 'SALES' && !empty($srcWh->sales_id)) {
                $srcSales = DB::table('sales')->where('id', (int) $srcWh->sales_id)->first();
                if ($srcSales) {
                    $this->logSalesActivity(
                        salesId: (int) $srcSales->id,
                        userId: (int) ($srcSales->user_id ?: $user->id),
                        tapId: (int) $srcSales->tap_id,
                        type: 'SM_REJECTED',
                        title: "Kiriman Stok Ditolak {$sales->name}",
                        subtitle: "{$sm->doc_number} • {$totalQty} pcs dikembalikan ke gudang Anda ({$reason})",
                        badgeText: 'DITOLAK',
                        badgeTone: 'maroon',
                        refId: (int) $sm->id
                    );
                }
            }

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'REJECT_STOCK_MOVEMENT',
                "Sales Mobile menolak Mutasi Stok {$sm->doc_number} ({$totalQty} pcs). Alasan: {$reason}",
                $sm->doc_number,
                'WARNING',
                ['status' => 'PENDING'],
                ['status' => 'REJECTED', 'alasan' => $reason],
                $user
            );

            return response()->json([
                'success' => true,
                'message' => "Stok masuk {$sm->doc_number} ditolak dan {$totalQty} pcs telah dikembalikan ke gudang pengirim.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/mobile/stock-movements/{id}/cancel
     * Sales pengirim membatalkan kiriman selama status masih PENDING -> stok dikembalikan ke gudang pengirim.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if ($ctx === null) {
            return $this->forbiddenResponse('Profil Sales atau Gudang Sales tidak ditemukan pada akun ini.');
        }

        $sales = $ctx['sales'];
        $user = $ctx['user'];
        $sourceWh = $ctx['warehouse'];
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        DB::beginTransaction();
        try {
            $sm = DB::table('stock_movements')->where('id', $id)->lockForUpdate()->first();
            if (!$sm) {
                throw new \Exception('Dokumen transfer stok tidak ditemukan.');
            }
            if ((int) $sm->source_warehouse_id !== (int) $sourceWh->id) {
                throw new \Exception('Anda bukan pengirim dokumen transfer stok ini.');
            }
            if (strtoupper((string) $sm->status) !== 'PENDING') {
                throw new \Exception("Dokumen {$sm->doc_number} tidak dapat dibatalkan karena sudah berstatus {$sm->status}.");
            }

            $totalQty = $this->returnStockToSource($sm, $todayStr, 'SM_CANCEL', "Dibatalkan pengirim ({$sales->name})");

            $newNotes = trim(($sm->notes ? $sm->notes . ' | ' : '') . "[DIBATALKAN oleh {$sales->name}]");
            DB::table('stock_movements')->where('id', $sm->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_movements', [
                'status' => 'CANCELLED',
                'notes' => $newNotes,
                'updated_at' => now(),
            ], $user));

            if (Schema::hasTable('approvals')) {
                DB::table('approvals')
                    ->where('approval_type', 'STOCK_MOVEMENT')
                    ->where('reference_id', $sm->id)
                    ->where('status', 'PENDING')
                    ->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                        'status' => 'REJECTED',
                        'approver_name' => (string) ($sales->name ?: $user->name),
                        'approver_notes' => 'Dibatalkan oleh Sales pengirim via Mobile.',
                        'action_date' => now(),
                        'updated_at' => now(),
                    ], $user));
            }

            $this->logSalesActivity(
                salesId: (int) $sales->id,
                userId: (int) $user->id,
                tapId: (int) $sales->tap_id,
                type: 'SM_CANCELLED',
                title: "Kiriman Stok Dibatalkan ({$sm->doc_number})",
                subtitle: "{$totalQty} pcs dikembalikan ke gudang Anda",
                badgeText: 'BATAL',
                badgeTone: 'ink',
                refId: (int) $sm->id
            );

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Kiriman {$sm->doc_number} berhasil dibatalkan. {$totalQty} pcs dikembalikan ke gudang Anda.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function returnStockToSource(object $sm, string $todayStr, string $docType, string $note): int
    {
        $items = DB::table('stock_movement_items')->where('stock_movement_id', $sm->id)->get();
        $totalQty = 0;

        foreach ($items as $it) {
            $qty = (int) $it->quantity;
            $totalQty += $qty;

            $srcBal = DB::table('stock_balances')
                ->where('warehouse_id', (int) $sm->source_warehouse_id)
                ->where('product_id', (int) $it->product_id)
                ->lockForUpdate()
                ->first();

            if ($srcBal) {
                $newQty = (int) $srcBal->quantity + $qty;
                DB::table('stock_balances')
                    ->where('id', $srcBal->id)
                    ->update(['quantity' => $newQty, 'updated_at' => now()]);
            } else {
                $newQty = $qty;
                DB::table('stock_balances')->insert([
                    'warehouse_id' => (int) $sm->source_warehouse_id,
                    'product_id' => (int) $it->product_id,
                    'quantity' => $newQty,
                    'reserved_quantity' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                'date' => $todayStr,
                'warehouse_id' => (int) $sm->source_warehouse_id,
                'product_id' => (int) $it->product_id,
                'doc_type' => $docType,
                'doc_number' => $sm->doc_number,
                'mutation_type' => 'IN',
                'quantity' => $qty,
                'balance_after' => $newQty,
                'notes' => $note,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        return $totalQty;
    }

    private function logSalesActivity(
        int $salesId,
        int $userId,
        int $tapId,
        string $type,
        string $title,
        string $subtitle,
        string $badgeText,
        string $badgeTone,
        int $refId
    ): void {
        if (!Schema::hasTable('sales_activities')) {
            return;
        }
        DB::table('sales_activities')->insert([
            'user_id' => $userId,
            'sales_id' => $salesId,
            'tap_id' => $tapId ?: null,
            'customer_id' => null,
            'activity_type' => $type,
            'title' => mb_substr($title, 0, 180),
            'subtitle' => mb_substr($subtitle, 0, 255),
            'badge_text' => mb_substr($badgeText, 0, 40),
            'badge_tone' => $badgeTone,
            'reference_type' => 'STOCK_MOVEMENT',
            'reference_id' => $refId,
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function resolveSalesContext(Request $request): ?array
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return null;
        }

        $sales = DB::table('sales')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->where('sales.id', $user->sales_id)
            ->select('sales.*', 'taps.name as tap_name')
            ->first();

        if (!$sales) {
            return null;
        }

        $warehouse = DB::table('warehouses')
            ->where('sales_id', (int) $sales->id)
            ->where('type', 'SALES')
            ->where('status', 'ACTIVE')
            ->orderBy('id')
            ->first();

        if (!$warehouse) {
            return null;
        }

        return [
            'user' => $user,
            'sales' => $sales,
            'warehouse' => $warehouse,
        ];
    }

    private function forbiddenResponse(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 403);
    }
}
