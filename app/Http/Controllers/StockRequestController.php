<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\MobileOrderController;
use App\Services\DocumentNumberService;
use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockRequestController extends Controller
{
    public function index(Request $request)
    {
        $tab = strtoupper((string) $request->input('tab', 'READY')); // READY | SENT | REJECTED | ALL
        if (!in_array($tab, ['READY', 'SENT', 'REJECTED', 'ALL'], true)) {
            $tab = 'READY';
        }
        $search = trim((string) $request->input('search', ''));

        $baseQuery = DB::table('stock_requests')
            ->join('sales', 'stock_requests.sales_id', '=', 'sales.id')
            ->leftJoin('sales as spv', 'stock_requests.supervisor_id', '=', 'spv.id')
            ->leftJoin('taps', 'stock_requests.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('warehouses as dest_wh', 'stock_requests.destination_warehouse_id', '=', 'dest_wh.id')
            ->leftJoin('warehouses as src_wh', 'stock_requests.source_warehouse_id', '=', 'src_wh.id')
            ->leftJoin('stock_movements', 'stock_requests.stock_movement_id', '=', 'stock_movements.id')
            ->whereIn('stock_requests.status', ['APPROVED_SPV', 'SENT', 'REJECTED_ADMIN']);

        TerritoryScope::applyTapScope($baseQuery, 'stock_requests.tap_id');

        // Ambil seluruh antrean relevan untuk filtering & tab switcher 100% client-side (instan tanpa reload)
        $rawRequests = $baseQuery
            ->select(
                'stock_requests.*',
                'sales.name as sales_name',
                'sales.code as sales_code',
                'spv.name as supervisor_name',
                'taps.name as tap_name',
                'clusters.name as cluster_name',
                'clusters.area_id as cluster_area_id',
                'dest_wh.name as dest_warehouse_name',
                'dest_wh.code as dest_warehouse_code',
                'src_wh.name as source_warehouse_name',
                'stock_movements.doc_number as sm_number'
            )
            ->orderByRaw("CASE WHEN stock_requests.status = 'APPROVED_SPV' THEN 0 ELSE 1 END")
            ->orderByDesc('stock_requests.spv_action_at')
            ->orderByDesc('stock_requests.id')
            ->limit(500)
            ->get();

        $reqIds = $rawRequests->pluck('id')->all();
        $itemsByReq = [];
        if (!empty($reqIds)) {
            $rawItems = DB::table('stock_request_items')
                ->join('products', 'stock_request_items.product_id', '=', 'products.id')
                ->whereIn('stock_request_items.stock_request_id', $reqIds)
                ->select(
                    'stock_request_items.*',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom'
                )
                ->orderBy('stock_request_items.id')
                ->get();

            foreach ($rawItems as $it) {
                $itemsByReq[$it->stock_request_id][] = [
                    'product_id' => (int) $it->product_id,
                    'sku' => (string) ($it->sku ?? '-'),
                    'product_name' => (string) ($it->product_name ?? '-'),
                    'uom' => (string) ($it->uom ?? 'PCS'),
                    'quantity' => (int) $it->quantity,
                ];
            }
        }

        $requestsList = $rawRequests->map(function ($r) use ($itemsByReq) {
            $items = $itemsByReq[$r->id] ?? [];
            $totalQty = collect($items)->sum('quantity');
            return [
                'id' => (int) $r->id,
                'doc_number' => (string) $r->doc_number,
                'request_date' => $r->request_date ? date('Y-m-d', strtotime($r->request_date)) : '',
                'request_date_label' => $r->request_date ? date('d M Y', strtotime($r->request_date)) : '-',
                'status' => (string) $r->status,
                'resubmit_count' => (int) ($r->resubmit_count ?? 0),
                'sales_name' => (string) ($r->sales_name ?? '-'),
                'sales_code' => (string) ($r->sales_code ?? '-'),
                'dest_warehouse_name' => (string) ($r->dest_warehouse_name ?? '-'),
                'source_warehouse_name' => $r->source_warehouse_name ? (string) $r->source_warehouse_name : null,
                'tap_id' => $r->tap_id ? (int) $r->tap_id : null,
                'tap_name' => (string) ($r->tap_name ?? '-'),
                'cluster_name' => (string) ($r->cluster_name ?? '-'),
                'cluster_area_id' => $r->cluster_area_id ? (int) $r->cluster_area_id : null,
                'spv_action_by_name' => (string) ($r->spv_action_by_name ?: ($r->supervisor_name ?? '-')),
                'spv_action_at' => $r->spv_action_at ? date('d M Y • H:i', strtotime($r->spv_action_at)) . ' WIB' : '-',
                'spv_notes' => $r->spv_notes ? (string) $r->spv_notes : null,
                'admin_action_at' => $r->admin_action_at ? date('d M Y H:i', strtotime($r->admin_action_at)) : null,
                'admin_notes' => $r->admin_notes ? (string) $r->admin_notes : null,
                'sm_number' => $r->sm_number ? (string) $r->sm_number : null,
                'notes' => $r->notes ? (string) $r->notes : null,
                'total_qty' => (int) $totalQty,
                'items' => $items,
            ];
        })->values()->all();

        // Daftar Gudang Sumber: HANYA MAIN & INVENTORY sesuai hak akses wilayah user (TIDAK menampilkan gudang SALES!)
        $sourceWarehouses = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')
                ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->where('warehouses.status', 'ACTIVE')
                ->whereIn('warehouses.type', ['MAIN', 'INVENTORY'])
                ->select(
                    'warehouses.id',
                    'warehouses.code',
                    'warehouses.name',
                    'warehouses.type',
                    'warehouses.tap_id',
                    'taps.name as tap_name',
                    'clusters.name as cluster_name',
                    'clusters.area_id'
                )
                ->orderByRaw("CASE WHEN warehouses.type = 'MAIN' THEN 0 ELSE 1 END")
                ->orderBy('warehouses.name'),
            'warehouses.id'
        )->get();

        // Map stok gudang sumber untuk preview stok real-time di modal Kirim Cepat
        $sourceWhIds = $sourceWarehouses->pluck('id')->all();
        $stockBalancesMap = [];
        if (!empty($sourceWhIds)) {
            $balRows = DB::table('stock_balances')
                ->whereIn('warehouse_id', $sourceWhIds)
                ->where('quantity', '>', 0)
                ->select('warehouse_id', 'product_id', 'quantity')
                ->get();

            foreach ($balRows as $b) {
                $stockBalancesMap[$b->warehouse_id][$b->product_id] = (int) $b->quantity;
            }
        }

        return view('inventory.stock-requests', [
            'requestsList' => $requestsList,
            'initialTab' => $tab,
            'initialSearch' => $search,
            'sourceWarehouses' => $sourceWarehouses,
            'stockBalancesMap' => $stockBalancesMap,
        ]);
    }

    /**
     * Kirim Cepat (Quick SM COMPLETED) dari Gudang Sumber (MAIN / INVENTORY) ke Gudang Sales pemohon.
     */
    public function send(Request $request, int $id)
    {
        $sourceWhId = (int) $request->input('source_warehouse_id');
        $adminNotes = trim((string) $request->input('notes', ''));

        if (!$sourceWhId) {
            return redirect()->back()->with('error', 'Silakan pilih Gudang Sumber (MAIN / INVENTORY) terlebih dahulu!');
        }

        $srq = DB::table('stock_requests')->where('id', $id)->first();
        if (!$srq) {
            return redirect()->back()->with('error', 'Dokumen Request Stok tidak ditemukan!');
        }

        if ($srq->tap_id && !TerritoryScope::canAccessTap((int) $srq->tap_id)) {
            return redirect()->back()->with('error', 'Akses ditolak: Request Stok berada di luar wilayah wewenang Anda!');
        }

        if ($srq->status !== 'APPROVED_SPV') {
            return redirect()->back()->with('error', 'Request Stok ini tidak berstatus Siap Kirim (ACC SPV)!');
        }

        if (!TerritoryScope::canAccessWarehouse($sourceWhId)) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki hak akses pada Gudang Sumber tersebut!');
        }

        $sourceWh = DB::table('warehouses')
            ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->where('warehouses.id', $sourceWhId)
            ->where('warehouses.status', 'ACTIVE')
            ->select('warehouses.*', 'taps.cluster_id', 'clusters.area_id')
            ->first();

        if (!$sourceWh || !in_array($sourceWh->type, ['MAIN', 'INVENTORY'], true)) {
            return redirect()->back()->with('error', 'Gudang Sumber wajib bertipe MAIN atau INVENTORY dan berstatus ACTIVE!');
        }

        $destWh = DB::table('warehouses')
            ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->where('warehouses.id', $srq->destination_warehouse_id)
            ->select('warehouses.*', 'taps.cluster_id', 'clusters.area_id')
            ->first();

        if (!$destWh) {
            return redirect()->back()->with('error', 'Gudang Tujuan (Gudang Sales) tidak ditemukan!');
        }

        if ((int) $sourceWh->tap_id !== (int) $destWh->tap_id) {
            return redirect()->back()->with('error', 'Gudang Sumber (MAIN / INVENTORY) wajib berasal dari TAP yang sama dengan Sales pemohon!');
        }

        $reqItems = DB::table('stock_request_items')
            ->join('products', 'stock_request_items.product_id', '=', 'products.id')
            ->where('stock_request_items.stock_request_id', $srq->id)
            ->select('stock_request_items.*', 'products.name as product_name', 'products.sku')
            ->get();

        if ($reqItems->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada item pada Request Stok ini!');
        }

        $todayStr = date('Y-m-d');
        $now = now();
        $adminName = auth()->user()->name ?? 'Admin Inventory';

        DB::beginTransaction();
        try {
            // Re-lock request agar tidak double-submit
            $lockedSrq = DB::table('stock_requests')->where('id', $srq->id)->lockForUpdate()->first();
            if (!$lockedSrq || $lockedSrq->status !== 'APPROVED_SPV') {
                throw new \Exception('Request Stok sudah diproses oleh petugas lain.');
            }

            // 1. Terbitkan Dokumen SM (langsung COMPLETED)
            $smNumber = DocumentNumberService::generate(
                'SM',
                'stock_movements',
                ['warehouse_id' => $sourceWhId],
                $todayStr
            );

            $smNotes = "Quick SM dari Request Stok [{$srq->doc_number}] (ACC SPV: {$srq->spv_action_by_name})"
                . ($adminNotes !== '' ? " | {$adminNotes}" : '');

            $smId = DB::table('stock_movements')->insertGetId(\App\Services\AuditStamp::onCreateTx('stock_movements', [
                'doc_type' => 'SM',
                'doc_number' => $smNumber,
                'source_warehouse_id' => $sourceWhId,
                'destination_warehouse_id' => $destWh->id,
                'movement_date' => $todayStr,
                'status' => 'COMPLETED',
                'notes' => $smNotes,
                'created_by' => auth()->id(),
                'created_at' => $now,
                'updated_at' => $now,
            ]));

            $totalQty = 0;

            // 2. Validasi & pindahkan stok per item (OUT dari sumber, IN ke gudang sales)
            foreach ($reqItems as $it) {
                $qty = (int) $it->quantity;
                $totalQty += $qty;

                $srcBalRow = DB::table('stock_balances')
                    ->where('warehouse_id', $sourceWhId)
                    ->where('product_id', $it->product_id)
                    ->lockForUpdate()
                    ->first();

                $currSrcQty = $srcBalRow ? (int) $srcBalRow->quantity : 0;
                if ($currSrcQty < $qty) {
                    throw new \Exception("Stok {$it->product_name} di {$sourceWh->name} tidak mencukupi (Tersedia: {$currSrcQty} pcs, Diminta: {$qty} pcs).");
                }

                $newSrcQty = $currSrcQty - $qty;
                DB::table('stock_balances')
                    ->where('warehouse_id', $sourceWhId)
                    ->where('product_id', $it->product_id)
                    ->update(['quantity' => $newSrcQty, 'updated_at' => $now]);

                // Mutasi OUT di Gudang Sumber
                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $todayStr,
                    'warehouse_id' => $sourceWhId,
                    'product_id' => $it->product_id,
                    'doc_type' => 'SM',
                    'doc_number' => $smNumber,
                    'mutation_type' => 'OUT',
                    'quantity' => $qty,
                    'balance_after' => $newSrcQty,
                    'notes' => "Kirim Cepat SM dari Request [{$srq->doc_number}] ke {$destWh->name}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));

                // Tambah Saldo Gudang Tujuan (Gudang Sales)
                $destBalRow = DB::table('stock_balances')
                    ->where('warehouse_id', $destWh->id)
                    ->where('product_id', $it->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($destBalRow) {
                    $newDestQty = ((int) $destBalRow->quantity) + $qty;
                    DB::table('stock_balances')
                        ->where('warehouse_id', $destWh->id)
                        ->where('product_id', $it->product_id)
                        ->update(['quantity' => $newDestQty, 'updated_at' => $now]);
                } else {
                    $newDestQty = $qty;
                    DB::table('stock_balances')->insert([
                        'warehouse_id' => $destWh->id,
                        'product_id' => $it->product_id,
                        'quantity' => $newDestQty,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // Mutasi IN di Gudang Sales
                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $todayStr,
                    'warehouse_id' => $destWh->id,
                    'product_id' => $it->product_id,
                    'doc_type' => 'SM',
                    'doc_number' => $smNumber,
                    'mutation_type' => 'IN',
                    'quantity' => $qty,
                    'balance_after' => $newDestQty,
                    'notes' => "Penerimaan Cepat SM dari {$sourceWh->name} (Request [{$srq->doc_number}])",
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));

                // Detail item SM
                DB::table('stock_movement_items')->insert(\App\Services\AuditStamp::onCreateTx('stock_movement_items', [
                    'stock_movement_id' => $smId,
                    'product_id' => $it->product_id,
                    'quantity' => $qty,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            // 3. Update status stock_requests -> SENT
            DB::table('stock_requests')->where('id', $srq->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_requests', [
                'status' => 'SENT',
                'source_warehouse_id' => $sourceWhId,
                'stock_movement_id' => $smId,
                'admin_action_by' => auth()->id(),
                'admin_action_by_name' => $adminName,
                'admin_action_at' => $now,
                'admin_notes' => $adminNotes !== '' ? $adminNotes : null,
                'updated_at' => $now,
            ]));

            // 4. Kirim notifikasi ke Sales (info)
            $salesUserId = (int) (DB::table('users')->where('sales_id', $srq->sales_id)->value('id') ?? 0);
            MobileOrderController::logSalesActivity([
                'user_id' => $salesUserId,
                'sales_id' => (int) $srq->sales_id,
                'tap_id' => $srq->tap_id,
                'activity_type' => 'STOCK_REQUEST_SENT',
                'title' => "Stok Request Dikirim • {$smNumber}",
                'subtitle' => "Request {$srq->doc_number} ({$totalQty} pcs) dikirim dari {$sourceWh->name} ke {$destWh->name}.",
                'badge_text' => 'DIKIRIM SM',
                'badge_tone' => 'emerald',
                'reference_type' => 'STOCK_REQUEST',
                'reference_id' => (int) $srq->id,
                'meta' => ['clickable' => false, 'sm_number' => $smNumber],
                'occurred_at' => $now,
            ]);

            // Sinkronkan status di tabel approvals (Pusat Persetujuan)
            if (\Illuminate\Support\Facades\Schema::hasTable('approvals')) {
                DB::table('approvals')
                    ->where('approval_type', 'STOCK_REQUEST')
                    ->where('reference_id', $srq->id)
                    ->where('status', 'PENDING')
                    ->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                        'status' => 'APPROVED',
                        'approver_name' => $adminName,
                        'approver_notes' => "Dikirim via {$smNumber} dari {$sourceWh->name} ({$totalQty} pcs).",
                        'action_date' => $now,
                        'updated_at' => $now,
                    ]));
            }

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'APPROVE_STOCK_REQUEST',
                "Menyetujui & mengirim Request Stok {$srq->doc_number} via {$smNumber} ({$totalQty} pcs) dari {$sourceWh->name} ke {$destWh->name}.",
                $srq->doc_number,
                'INFO',
                ['status' => $srq->status ?? 'APPROVED_SPV'],
                [
                    'status' => 'COMPLETED',
                    'no_sm' => $smNumber,
                    'gudang_asal' => $sourceWh->name,
                    'gudang_tujuan' => $destWh->name,
                    'total_qty' => $totalQty . ' pcs',
                ]
            );

            $targetRedirect = $request->input('redirect_to') === 'approvals'
                ? route('approvals.index')
                : route('inventory.stock-requests', ['tab' => 'READY']);

            return redirect($targetRedirect)
                ->with('success', "Berhasil! Request [{$srq->doc_number}] telah dikirim via [{$smNumber}] (COMPLETED) dari {$sourceWh->name} ke {$destWh->name} ({$totalQty} pcs).");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses kirim stok: ' . $e->getMessage());
        }
    }

    /**
     * Tolak Request Stok oleh Admin Inventory (wajib alasan) -> notif ke SPV dan Sales.
     */
    public function reject(Request $request, int $id)
    {
        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            return redirect()->back()->with('error', 'Alasan penolakan wajib diisi!');
        }

        $srq = DB::table('stock_requests')->where('id', $id)->first();
        if (!$srq) {
            return redirect()->back()->with('error', 'Dokumen Request Stok tidak ditemukan!');
        }

        if ($srq->tap_id && !TerritoryScope::canAccessTap((int) $srq->tap_id)) {
            return redirect()->back()->with('error', 'Akses ditolak: Request Stok berada di luar wilayah wewenang Anda!');
        }

        if ($srq->status !== 'APPROVED_SPV') {
            return redirect()->back()->with('error', 'Hanya Request Stok berstatus Siap Kirim (ACC SPV) yang dapat ditolak oleh Admin!');
        }

        $now = now();
        $adminName = auth()->user()->name ?? 'Admin Inventory';
        $salesRow = DB::table('sales')->where('id', $srq->sales_id)->first();
        $salesName = $salesRow ? (string) $salesRow->name : 'Sales';

        DB::beginTransaction();
        try {
            DB::table('stock_requests')->where('id', $srq->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_requests', [
                'status' => 'REJECTED_ADMIN',
                'admin_action_by' => auth()->id(),
                'admin_action_by_name' => $adminName,
                'admin_action_at' => $now,
                'admin_notes' => $reason,
                'updated_at' => $now,
            ]));

            // Notif ke Sales (info)
            $salesUserId = (int) (DB::table('users')->where('sales_id', $srq->sales_id)->value('id') ?? 0);
            MobileOrderController::logSalesActivity([
                'user_id' => $salesUserId,
                'sales_id' => (int) $srq->sales_id,
                'tap_id' => $srq->tap_id,
                'activity_type' => 'STOCK_REQUEST_REJECTED_ADMIN',
                'title' => "Request Stok Ditolak Admin • {$srq->doc_number}",
                'subtitle' => "Ditolak {$adminName}: {$reason}. Silakan edit & ajukan ulang lewat SPV.",
                'badge_text' => 'DITOLAK ADMIN',
                'badge_tone' => 'rose',
                'reference_type' => 'STOCK_REQUEST',
                'reference_id' => (int) $srq->id,
                'meta' => ['clickable' => false],
                'occurred_at' => $now,
            ]);

            // Notif ke SPV juga (info)
            if (!empty($srq->supervisor_id)) {
                $spvUserId = (int) (DB::table('users')->where('sales_id', $srq->supervisor_id)->value('id') ?? 0);
                MobileOrderController::logSalesActivity([
                    'user_id' => $spvUserId,
                    'sales_id' => (int) $srq->supervisor_id,
                    'tap_id' => $srq->tap_id,
                    'activity_type' => 'STOCK_REQUEST_REJECTED_ADMIN_SPV',
                    'title' => "Request {$salesName} Ditolak Admin • {$srq->doc_number}",
                    'subtitle' => "Ditolak {$adminName}: {$reason}",
                    'badge_text' => 'DITOLAK ADMIN',
                    'badge_tone' => 'rose',
                    'reference_type' => 'STOCK_REQUEST',
                    'reference_id' => (int) $srq->id,
                    'meta' => ['clickable' => false],
                    'occurred_at' => $now,
                ]);
            }

            // Sinkronkan status di tabel approvals (Pusat Persetujuan)
            if (\Illuminate\Support\Facades\Schema::hasTable('approvals')) {
                DB::table('approvals')
                    ->where('approval_type', 'STOCK_REQUEST')
                    ->where('reference_id', $srq->id)
                    ->where('status', 'PENDING')
                    ->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                        'status' => 'REJECTED',
                        'approver_name' => $adminName,
                        'approver_notes' => $reason,
                        'action_date' => $now,
                        'updated_at' => $now,
                    ]));
            }

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'REJECT_STOCK_REQUEST',
                "Menolak Request Stok {$srq->doc_number}. Alasan: {$reason}",
                $srq->doc_number,
                'WARNING',
                ['status' => $srq->status ?? 'APPROVED_SPV'],
                ['status' => 'REJECTED', 'alasan' => $reason]
            );

            $targetRedirect = $request->input('redirect_to') === 'approvals'
                ? route('approvals.index')
                : route('inventory.stock-requests', ['tab' => 'READY']);

            return redirect($targetRedirect)
                ->with('success', "Request Stok [{$srq->doc_number}] berhasil ditolak. Notifikasi telah dikirim ke Sales.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menolak Request Stok: ' . $e->getMessage());
        }
    }
}
