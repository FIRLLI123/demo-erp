<?php

namespace App\Http\Controllers;

use App\Services\DeviceSessionGuard;
use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApprovalController extends Controller
{
    /**
     * Daftar jenis approval yang diizinkan untuk user saat ini berdasarkan permission per jenis.
     */
    protected function allowedApprovalTypes($user = null): array
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return [];
        }

        $allTypes = ['STOCK_REQUEST', 'STOCK_MOVEMENT', 'SALES_ORDER', 'CREDIT_LIMIT', 'PURCHASE_ORDER'];
        if (DeviceSessionGuard::isItDev($user) || $user->hasRole('Super User') || $user->can('approvals.manage')) {
            return $allTypes;
        }

        $allowed = [];
        if ($user->can('approvals.stock_request')) {
            $allowed[] = 'STOCK_REQUEST';
        }
        if ($user->can('approvals.stock_movement') || $user->can('stock_movement.approve')) {
            $allowed[] = 'STOCK_MOVEMENT';
        }
        if ($user->can('approvals.sales_order') || $user->can('so.approve')) {
            $allowed[] = 'SALES_ORDER';
        }
        if ($user->can('approvals.credit_limit')) {
            $allowed[] = 'CREDIT_LIMIT';
        }
        if ($user->can('approvals.purchase_order')) {
            $allowed[] = 'PURCHASE_ORDER';
        }

        return $allowed;
    }

    /**
     * Tampilkan Pusat Persetujuan Terpadu (Approval Center).
     */
    public function index(Request $request)
    {
        // Sinkronisasi otomatis SRQ pending yang mungkin sudah ada sebelum fitur integrasi ini
        $this->syncPendingStockRequests();

        $allowedTypes = $this->allowedApprovalTypes();
        $tab = $request->get('tab', 'pending'); // 'pending' | 'history' | 'all'
        $requestedType = $request->get('type');
        $search = $request->get('q');

        // Hitung Metrik KPI terlebih dahulu (terfilter wilayah + permission jenis approval user)
        $baseKpiQuery = DB::table('approvals');
        $this->applyScope($baseKpiQuery);

        $pendingBase = (clone $baseKpiQuery)->where('approvals.status', 'PENDING');
        $approvedBase = (clone $baseKpiQuery)->where('approvals.status', 'APPROVED');
        $rejectedBase = (clone $baseKpiQuery)->where('approvals.status', 'REJECTED');

        $kpi = [
            'pending_count' => (clone $pendingBase)->count(),
            'pending_amount' => (clone $pendingBase)->sum('requested_amount'),
            'approved_count' => (clone $approvedBase)->count(),
            'approved_amount' => (clone $approvedBase)->sum('requested_amount'),
            'rejected_count' => (clone $rejectedBase)->count(),
            'so_pending' => (clone $pendingBase)->where('approval_type', 'SALES_ORDER')->count(),
            'sm_pending' => (clone $pendingBase)->where('approval_type', 'STOCK_MOVEMENT')->count(),
            'srq_pending' => (clone $pendingBase)->where('approval_type', 'STOCK_REQUEST')->count(),
            'credit_pending' => (clone $pendingBase)->where('approval_type', 'CREDIT_LIMIT')->count(),
            'po_pending' => (clone $pendingBase)->where('approval_type', 'PURCHASE_ORDER')->count(),
        ];

        // Anti-Salah-Approve: default TIDAK mencampur semua jenis (otomatis pilih kategori pertama yg punya pending, atau kategori izin pertama)
        $pendingByType = [
            'STOCK_REQUEST' => $kpi['srq_pending'],
            'STOCK_MOVEMENT' => $kpi['sm_pending'],
            'SALES_ORDER' => $kpi['so_pending'],
            'CREDIT_LIMIT' => $kpi['credit_pending'],
            'PURCHASE_ORDER' => $kpi['po_pending'],
        ];

        if ($requestedType === 'ALL' && count($allowedTypes) > 1) {
            $type = 'ALL';
        } elseif (!empty($requestedType) && in_array($requestedType, $allowedTypes, true)) {
            $type = $requestedType;
        } else {
            // Pilih kategori pertama yang sedang ada antrean pending
            $type = $allowedTypes[0] ?? 'ALL';
            foreach ($allowedTypes as $t) {
                if (($pendingByType[$t] ?? 0) > 0) {
                    $type = $t;
                    break;
                }
            }
        }

        // Ambil seluruh data approvals terfilter wilayah & permission user (maks 500 terbaru) untuk switching tab/kartu/search/pagination 100% client-side tanpa reload
        $query = DB::table('approvals');
        $this->applyScope($query);

        $approvals = $query
            ->orderByRaw("CASE WHEN approvals.status = 'PENDING' THEN 0 ELSE 1 END")
            ->orderByDesc('approvals.created_at')
            ->limit(500)
            ->get();

        $approvalsJson = $approvals->map(function ($a) {
            return [
                'id' => (int) $a->id,
                'approval_type' => (string) $a->approval_type,
                'doc_number' => (string) $a->doc_number,
                'reference_id' => $a->reference_id ? (int) $a->reference_id : 0,
                'requestor_name' => (string) ($a->requestor_name ?? '-'),
                'party_name' => (string) ($a->party_name ?? '-'),
                'requested_amount' => (float) ($a->requested_amount ?? 0),
                'description' => (string) ($a->description ?? ''),
                'status' => (string) ($a->status ?? 'PENDING'),
                'approver_name' => $a->approver_name ? (string) $a->approver_name : null,
                'approver_notes' => $a->approver_notes ? (string) $a->approver_notes : null,
                'created_at_label' => !empty($a->created_at) ? \Carbon\Carbon::parse($a->created_at)->format('d M Y, H:i') : '-',
                'action_date_label' => !empty($a->action_date) ? \Carbon\Carbon::parse($a->action_date)->format('d/m/y H:i') : '',
            ];
        })->values()->all();

        // Muat detail SRQ + daftar Gudang Sumber (MAIN/INVENTORY) + stok tersedia agar modal Kirim Cepat bisa langsung jalan di /approvals
        $srqIds = $approvals->where('approval_type', 'STOCK_REQUEST')->pluck('reference_id')->filter()->unique()->values()->all();
        $srqDetailsMap = [];
        $sourceWarehouses = [];
        $stockBalancesMap = [];

        if (!empty($srqIds) && Schema::hasTable('stock_requests')) {
            $srqRows = DB::table('stock_requests')
                ->join('sales', 'stock_requests.sales_id', '=', 'sales.id')
                ->leftJoin('taps', 'stock_requests.tap_id', '=', 'taps.id')
                ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->leftJoin('warehouses as dest_wh', 'stock_requests.destination_warehouse_id', '=', 'dest_wh.id')
                ->whereIn('stock_requests.id', $srqIds)
                ->select(
                    'stock_requests.*',
                    'sales.name as sales_name',
                    'sales.code as sales_code',
                    'taps.name as tap_name',
                    'clusters.name as cluster_name',
                    'dest_wh.name as dest_warehouse_name'
                )
                ->get();

            $srqItemsRaw = DB::table('stock_request_items')
                ->join('products', 'stock_request_items.product_id', '=', 'products.id')
                ->whereIn('stock_request_items.stock_request_id', $srqIds)
                ->select(
                    'stock_request_items.*',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom'
                )
                ->orderBy('stock_request_items.id')
                ->get();

            $itemsBySrq = [];
            foreach ($srqItemsRaw as $it) {
                $itemsBySrq[(int) $it->stock_request_id][] = [
                    'product_id' => (int) $it->product_id,
                    'sku' => (string) ($it->sku ?? '-'),
                    'product_name' => (string) ($it->product_name ?? '-'),
                    'uom' => (string) ($it->uom ?? 'PCS'),
                    'quantity' => (int) $it->quantity,
                ];
            }

            foreach ($srqRows as $r) {
                $items = $itemsBySrq[(int) $r->id] ?? [];
                $srqDetailsMap[(int) $r->id] = [
                    'id' => (int) $r->id,
                    'doc_number' => (string) $r->doc_number,
                    'status' => (string) $r->status,
                    'sales_name' => (string) ($r->sales_name ?? '-'),
                    'sales_code' => (string) ($r->sales_code ?? '-'),
                    'dest_warehouse_name' => (string) ($r->dest_warehouse_name ?? '-'),
                    'tap_id' => $r->tap_id ? (int) $r->tap_id : null,
                    'tap_name' => (string) ($r->tap_name ?? '-'),
                    'cluster_name' => (string) ($r->cluster_name ?? '-'),
                    'notes' => $r->notes ? (string) $r->notes : null,
                    'total_qty' => (int) collect($items)->sum('quantity'),
                    'items' => $items,
                ];
            }

            $sourceWarehouses = TerritoryScope::applyWarehouseScope(
                DB::table('warehouses')
                    ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
                    ->where('warehouses.status', 'ACTIVE')
                    ->whereIn('warehouses.type', ['MAIN', 'INVENTORY'])
                    ->select(
                        'warehouses.id',
                        'warehouses.code',
                        'warehouses.name',
                        'warehouses.type',
                        'warehouses.tap_id',
                        'taps.name as tap_name'
                    ),
                'warehouses.id'
            )
                ->orderBy('warehouses.type')
                ->orderBy('warehouses.name')
                ->get()
                ->values()
                ->all();

            $sourceWhIds = collect($sourceWarehouses)->pluck('id')->all();
            if (!empty($sourceWhIds)) {
                $balRows = DB::table('stock_balances')
                    ->whereIn('warehouse_id', $sourceWhIds)
                    ->select('warehouse_id', 'product_id', 'quantity', 'reserved_quantity')
                    ->get();
                foreach ($balRows as $b) {
                    $avail = max(0, (int) $b->quantity - (int) ($b->reserved_quantity ?? 0));
                    $stockBalancesMap[(int) $b->warehouse_id][(int) $b->product_id] = $avail;
                }
            }
        }

        // Muat detail item Mutasi Stok (SM) agar modal konfirmasi SM menampilkan Gudang Asal -> Tujuan & daftar barang
        $smIds = $approvals->where('approval_type', 'STOCK_MOVEMENT')->pluck('reference_id')->filter()->unique()->values()->all();
        $smDetailsMap = [];
        if (!empty($smIds) && Schema::hasTable('stock_movements')) {
            $smRows = DB::table('stock_movements as sm')
                ->join('warehouses as src', 'sm.source_warehouse_id', '=', 'src.id')
                ->join('warehouses as dst', 'sm.destination_warehouse_id', '=', 'dst.id')
                ->whereIn('sm.id', $smIds)
                ->select(
                    'sm.id',
                    'sm.doc_number',
                    'sm.notes',
                    'src.name as source_warehouse_name',
                    'src.type as source_warehouse_type',
                    'dst.name as dest_warehouse_name',
                    'dst.type as dest_warehouse_type'
                )
                ->get();

            $smItemRows = DB::table('stock_movement_items as smi')
                ->join('products', 'smi.product_id', '=', 'products.id')
                ->whereIn('smi.stock_movement_id', $smIds)
                ->select(
                    'smi.stock_movement_id',
                    'smi.quantity',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom'
                )
                ->get();

            $itemsBySm = [];
            foreach ($smItemRows as $it) {
                $itemsBySm[(int) $it->stock_movement_id][] = [
                    'sku' => (string) ($it->sku ?? '-'),
                    'product_name' => (string) ($it->product_name ?? '-'),
                    'uom' => (string) ($it->uom ?: 'pcs'),
                    'quantity' => (int) $it->quantity,
                ];
            }

            foreach ($smRows as $sm) {
                $items = $itemsBySm[(int) $sm->id] ?? [];
                $smDetailsMap[(int) $sm->id] = [
                    'id' => (int) $sm->id,
                    'doc_number' => (string) $sm->doc_number,
                    'source_warehouse_name' => (string) $sm->source_warehouse_name,
                    'source_warehouse_type' => strtoupper((string) $sm->source_warehouse_type),
                    'dest_warehouse_name' => (string) $sm->dest_warehouse_name,
                    'dest_warehouse_type' => strtoupper((string) $sm->dest_warehouse_type),
                    'is_sales_to_sales' => strtoupper((string) $sm->source_warehouse_type) === 'SALES'
                        && strtoupper((string) $sm->dest_warehouse_type) === 'SALES',
                    'notes' => (string) ($sm->notes ?? ''),
                    'total_qty' => (int) collect($items)->sum('quantity'),
                    'items' => $items,
                ];
            }
        }

        return view('approvals.index', [
            'headerTitle' => 'Pusat Persetujuan Terpadu',
            'badge' => 'Otorisasi & Kontrol',
            'approvals' => $approvals,
            'approvalsJson' => $approvalsJson,
            'kpi' => $kpi,
            'allowedTypes' => $allowedTypes,
            'currentTab' => $tab,
            'currentType' => $type,
            'search' => $search,
            'srqDetailsMap' => $srqDetailsMap,
            'smDetailsMap' => $smDetailsMap,
            'sourceWarehouses' => $sourceWarehouses,
            'stockBalancesMap' => $stockBalancesMap,
        ]);
    }

    /**
     * API JSON untuk live badge notifikasi di Sidebar (tanpa refresh).
     */
    public function getPendingCount(Request $request)
    {
        $this->syncPendingStockRequests();

        $query = DB::table('approvals')->where('approvals.status', 'PENDING');
        $this->applyScope($query);
        $count = $query->count();

        return response()->json([
            'count' => $count,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Pastikan setiap Request Stok (SRQ) berstatus APPROVED_SPV memiliki baris PENDING di tabel approvals.
     */
    protected function syncPendingStockRequests(): void
    {
        if (!Schema::hasTable('approvals') || !Schema::hasTable('stock_requests')) {
            return;
        }

        $pendingSrqs = DB::table('stock_requests')
            ->join('sales', 'stock_requests.sales_id', '=', 'sales.id')
            ->leftJoin('warehouses as dest_wh', 'stock_requests.destination_warehouse_id', '=', 'dest_wh.id')
            ->where('stock_requests.status', 'APPROVED_SPV')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('approvals')
                    ->whereColumn('approvals.reference_id', 'stock_requests.id')
                    ->where('approvals.approval_type', 'STOCK_REQUEST')
                    ->where('approvals.status', 'PENDING');
            })
            ->select(
                'stock_requests.id',
                'stock_requests.doc_number',
                'stock_requests.tap_id',
                'stock_requests.destination_warehouse_id',
                'stock_requests.notes',
                'stock_requests.created_at',
                'sales.name as sales_name',
                'sales.code as sales_code',
                'dest_wh.name as dest_warehouse_name'
            )
            ->limit(100)
            ->get();

        if ($pendingSrqs->isEmpty()) {
            return;
        }

        $ids = $pendingSrqs->pluck('id')->all();
        $qtyBySrq = DB::table('stock_request_items')
            ->whereIn('stock_request_id', $ids)
            ->select('stock_request_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('COUNT(*) as item_count'))
            ->groupBy('stock_request_id')
            ->get()
            ->keyBy('stock_request_id');

        $now = now();
        foreach ($pendingSrqs as $srq) {
            $meta = $qtyBySrq[$srq->id] ?? null;
            $totalQty = $meta ? (int) $meta->total_qty : 0;
            $itemCount = $meta ? (int) $meta->item_count : 0;
            $destName = $srq->dest_warehouse_name ?: 'Gudang Sales';
            $notesPart = !empty($srq->notes) ? " • Catatan: {$srq->notes}" : '';

            DB::table('approvals')->insert(\App\Services\AuditStamp::onCreateTx('approvals', [
                'approval_type' => 'STOCK_REQUEST',
                'doc_number' => $srq->doc_number,
                'reference_id' => $srq->id,
                'tap_id' => $srq->tap_id ?: null,
                'warehouse_id' => $srq->destination_warehouse_id ?: null,
                'requestor_name' => "{$srq->sales_name} ({$srq->sales_code})",
                'party_name' => "Tujuan: {$destName}",
                'requested_amount' => $totalQty,
                'description' => "Request Stok {$totalQty} pcs ({$itemCount} item){$notesPart}",
                'status' => 'PENDING',
                'created_at' => $srq->created_at ?: $now,
                'updated_at' => $now,
            ]));
        }
    }

    /**
     * Terapkan scope hak akses wilayah & pilihan Cluster aktif (TAP & Warehouse) ke query approvals.
     */
    protected function applyScope($query): void
    {
        $user = Auth::user();
        if (!$user) {
            $query->whereRaw('1 = 0');
            return;
        }

        // 1. Batasi jenis approval sesuai permission granular milik user
        $allowedTypes = $this->allowedApprovalTypes($user);
        if (empty($allowedTypes)) {
            $query->whereRaw('1 = 0');
            return;
        }
        $query->whereIn('approvals.approval_type', $allowedTypes);

        // 2. Batasi wilayah (Area / Cluster / TAP / Warehouse)
        $scope = TerritoryScope::for($user);
        if ($scope['is_full_access']) {
            return;
        }

        $accessibleTapIds = $scope['tap_ids'] ?? [];
        $accessibleWhIds = $scope['warehouse_ids'] ?? [];

        if (empty($accessibleTapIds) && empty($accessibleWhIds)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->where(function ($q) use ($accessibleTapIds, $accessibleWhIds) {
            if (!empty($accessibleTapIds)) {
                $q->whereIn('approvals.tap_id', $accessibleTapIds);
            }
            if (!empty($accessibleWhIds)) {
                $q->orWhereIn('approvals.warehouse_id', $accessibleWhIds);
            }
        });
    }

    /**
     * Validasi apakah dokumen pengajuan berada dalam wilayah hak akses & Cluster aktif user.
     */
    protected function canAccessApproval(object $approval): bool
    {
        $scope = TerritoryScope::for();
        if ($scope['is_full_access']) {
            return true;
        }

        $tapOk = !empty($approval->tap_id) && in_array((int) $approval->tap_id, $scope['tap_ids'] ?? [], true);
        $whOk = !empty($approval->warehouse_id) && in_array((int) $approval->warehouse_id, $scope['warehouse_ids'] ?? [], true);

        return $tapOk || $whOk;
    }

    /**
     * Proses Persetujuan / Penolakan Pengajuan Dokumen.
     */
    public function process(Request $request)
    {
        $request->validate([
            'approval_id' => 'required|integer',
            'action' => 'required|in:APPROVE,REJECT',
            'notes' => 'nullable|string|max:500',
        ]);

        $approval = DB::table('approvals')->where('id', $request->approval_id)->first();
        if (!$approval) {
            return redirect()->back()->with('error', 'Dokumen pengajuan tidak ditemukan!');
        }

        if ($approval->status !== 'PENDING') {
            return redirect()->back()->with('error', 'Dokumen ini sudah diproses sebelumnya!');
        }

        if (!$this->canAccessApproval($approval)) {
            return redirect()->back()->with('error', 'Akses ditolak: Dokumen pengajuan berada di luar cakupan wilayah/cluster Anda!');
        }

        $user = Auth::user();

        // Validasi hak akses permission per jenis approval
        $allowedTypes = $this->allowedApprovalTypes($user);
        if (!in_array($approval->approval_type, $allowedTypes, true)) {
            return redirect()->back()->with('error', "Akses ditolak: Anda tidak memiliki izin untuk memproses persetujuan jenis [{$approval->approval_type}]!");
        }

        $action = $request->action;
        $notes = $request->notes ?? ($action === 'APPROVE' ? 'Disetujui sesuai otorisasi operasional.' : 'Ditolak.');
        $approverName = $user ? $user->name : 'Admin Operasional';

        DB::beginTransaction();
        try {
            // 1. Update status tabel approvals
            DB::table('approvals')->where('id', $approval->id)->update(\App\Services\AuditStamp::onUpdateTx('approvals', [
                'status' => $action === 'APPROVE' ? 'APPROVED' : 'REJECTED',
                'approver_name' => $approverName,
                'approver_notes' => $notes,
                'action_date' => now(),
                'updated_at' => now(),
            ]));

            // 2. Cascade update ke entitas terkait
            if ($approval->approval_type === 'SALES_ORDER' && $approval->reference_id) {
                if ($action === 'APPROVE') {
                    DB::table('sales_orders')->where('id', $approval->reference_id)->update(\App\Services\AuditStamp::onUpdateTx('sales_orders', [
                        'status' => 'APPROVED',
                        'updated_at' => now(),
                    ]));
                } else {
                    DB::table('sales_orders')->where('id', $approval->reference_id)->update(\App\Services\AuditStamp::onUpdateTx('sales_orders', [
                        'status' => 'REJECTED',
                        'updated_at' => now(),
                    ]));

                    // Lepas reservasi serial ICCID
                    $so = DB::table('sales_orders')->where('id', $approval->reference_id)->first();
                    if ($so) {
                        DB::table('iccid_units')
                            ->where('last_doc_type', 'SO')
                            ->where('last_doc_number', $so->doc_number)
                            ->where('status', 'RESERVED')
                            ->update([
                                'status' => 'AVAILABLE',
                                'warehouse_id' => $so->warehouse_id,
                                'last_doc_type' => null,
                                'last_doc_number' => null,
                                'updated_at' => now(),
                            ]);
                    }
                }
            } elseif ($approval->approval_type === 'STOCK_MOVEMENT' && $approval->reference_id) {
                $sm = DB::table('stock_movements')->where('id', $approval->reference_id)->lockForUpdate()->first();
                if (!$sm) {
                    throw new \Exception("Dokumen Mutasi Stok (SM) tidak ditemukan!");
                }
                if (strtoupper((string) $sm->status) !== 'PENDING') {
                    throw new \Exception("Dokumen SM {$sm->doc_number} sudah berstatus {$sm->status} dan tidak dapat diproses ulang.");
                }

                $sourceWh = DB::table('warehouses')->where('id', $sm->source_warehouse_id)->first();
                $destWh = DB::table('warehouses')->where('id', $sm->destination_warehouse_id)->first();
                $smItems = DB::table('stock_movement_items')->where('stock_movement_id', $sm->id)->get();
                $totalSmQty = (int) $smItems->sum('quantity');

                if ($action === 'APPROVE') {
                    // Update status SM menjadi COMPLETED
                    DB::table('stock_movements')->where('id', $sm->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_movements', [
                        'status' => 'COMPLETED',
                        'updated_at' => now(),
                    ]));

                    // MASUKKAN STOK KE GUDANG TUJUAN (GR RECEIPT)
                    foreach ($smItems as $it) {
                        $prod = DB::table('products')->where('id', $it->product_id)->first();
                        $isIccidTracking = config('erp.enable_iccid', false) && ($prod && $prod->tracking_method === 'ICCID');

                        if (!$isIccidTracking) {
                            // Tambah saldo kuantitas gudang tujuan
                            $destBalanceRow = DB::table('stock_balances')
                                ->where('warehouse_id', $sm->destination_warehouse_id)
                                ->where('product_id', $it->product_id)
                                ->first();

                            if ($destBalanceRow) {
                                $newDestBalance = (int)$destBalanceRow->quantity + (int)$it->quantity;
                                DB::table('stock_balances')
                                    ->where('id', $destBalanceRow->id)
                                    ->update(['quantity' => $newDestBalance, 'updated_at' => now()]);
                            } else {
                                $newDestBalance = (int)$it->quantity;
                                DB::table('stock_balances')->insert([
                                    'warehouse_id' => $sm->destination_warehouse_id,
                                    'product_id' => $it->product_id,
                                    'quantity' => $newDestBalance,
                                    'reserved_quantity' => 0,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }

                            // Catat Kartu Stok IN di gudang tujuan
                            DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                                'date' => now()->format('Y-m-d'),
                                'warehouse_id' => $sm->destination_warehouse_id,
                                'product_id' => $it->product_id,
                                'doc_type' => 'SM',
                                'doc_number' => $sm->doc_number,
                                'mutation_type' => 'IN',
                                'quantity' => (int)$it->quantity,
                                'balance_after' => $newDestBalance,
                                'notes' => "Terima SM Masuk dari {$sourceWh->name} (Disetujui {$approverName})",
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]));
                        } else {
                            // Update unit ICCID yang IN_TRANSIT menjadi AVAILABLE di gudang tujuan
                            DB::table('iccid_units')
                                ->where('last_doc_type', 'SM')
                                ->where('last_doc_number', $sm->doc_number)
                                ->where('status', 'IN_TRANSIT')
                                ->where('product_id', $it->product_id)
                                ->update([
                                    'status' => 'AVAILABLE',
                                    'warehouse_id' => $sm->destination_warehouse_id,
                                    'updated_at' => now(),
                                ]);

                            // Tambah saldo kuantitas gudang tujuan
                            $destBalanceRow = DB::table('stock_balances')
                                ->where('warehouse_id', $sm->destination_warehouse_id)
                                ->where('product_id', $it->product_id)
                                ->first();

                            if ($destBalanceRow) {
                                $newDestBalance = (int)$destBalanceRow->quantity + (int)$it->quantity;
                                DB::table('stock_balances')
                                    ->where('id', $destBalanceRow->id)
                                    ->update(['quantity' => $newDestBalance, 'updated_at' => now()]);
                            } else {
                                $newDestBalance = (int)$it->quantity;
                                DB::table('stock_balances')->insert([
                                    'warehouse_id' => $sm->destination_warehouse_id,
                                    'product_id' => $it->product_id,
                                    'quantity' => $newDestBalance,
                                    'reserved_quantity' => 0,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }

                            // Catat Kartu Stok IN
                            DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                                'date' => now()->format('Y-m-d'),
                                'warehouse_id' => $sm->destination_warehouse_id,
                                'product_id' => $it->product_id,
                                'doc_type' => 'SM',
                                'doc_number' => $sm->doc_number,
                                'mutation_type' => 'IN',
                                'quantity' => (int)$it->quantity,
                                'balance_after' => $newDestBalance,
                                'notes' => "Terima SM {$it->quantity} ICCID dari {$sourceWh->name} (Disetujui {$approverName})",
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]));
                        }
                    }

                    // Kirim notifikasi ke Mobile Sales Pengirim & Penerima (jika gudang SALES)
                    $this->notifySalesMovementDecision($sm, $sourceWh, $destWh, $totalSmQty, true, $approverName, $notes);
                } else {
                    // JIKA REJECT SM: Kembalikan stok ke gudang asal (Rollback)
                    $rejectNote = trim(($sm->notes ? $sm->notes . ' | ' : '') . "[DITOLAK Admin {$approverName}: {$notes}]");
                    DB::table('stock_movements')->where('id', $sm->id)->update(\App\Services\AuditStamp::onUpdateTx('stock_movements', [
                        'status' => 'REJECTED',
                        'notes' => $rejectNote,
                        'updated_at' => now(),
                    ]));

                    foreach ($smItems as $it) {
                        $prod = DB::table('products')->where('id', $it->product_id)->first();
                        $isIccidTracking = config('erp.enable_iccid', false) && ($prod && $prod->tracking_method === 'ICCID');

                        // Kembalikan saldo kuantitas gudang asal
                        $sourceBalRow = DB::table('stock_balances')
                            ->where('warehouse_id', $sm->source_warehouse_id)
                            ->where('product_id', $it->product_id)
                            ->first();

                        $restoreSourceBal = ($sourceBalRow ? (int)$sourceBalRow->quantity : 0) + (int)$it->quantity;
                        if ($sourceBalRow) {
                            DB::table('stock_balances')
                                ->where('id', $sourceBalRow->id)
                                ->update(['quantity' => $restoreSourceBal, 'updated_at' => now()]);
                        } else {
                            DB::table('stock_balances')->insert([
                                'warehouse_id' => $sm->source_warehouse_id,
                                'product_id' => $it->product_id,
                                'quantity' => $restoreSourceBal,
                                'reserved_quantity' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }

                        // Catat pembatalan / rollback mutasi masuk kembali ke asal
                        DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                            'date' => now()->format('Y-m-d'),
                            'warehouse_id' => $sm->source_warehouse_id,
                            'product_id' => $it->product_id,
                            'doc_type' => 'SM',
                            'doc_number' => $sm->doc_number,
                            'mutation_type' => 'IN',
                            'quantity' => (int)$it->quantity,
                            'balance_after' => $restoreSourceBal,
                            'notes' => "Pengembalian SM (Ditolak Admin {$approverName}: {$notes})",
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]));

                        if ($isIccidTracking) {
                            DB::table('iccid_units')
                                ->where('last_doc_type', 'SM')
                                ->where('last_doc_number', $sm->doc_number)
                                ->where('status', 'IN_TRANSIT')
                                ->where('product_id', $it->product_id)
                                ->update([
                                    'status' => 'AVAILABLE',
                                    'warehouse_id' => $sm->source_warehouse_id,
                                    'last_doc_type' => null,
                                    'last_doc_number' => null,
                                    'updated_at' => now(),
                                ]);
                        }
                    }

                    // Kirim notifikasi ke Mobile Sales Pengirim & Penerima (jika gudang SALES)
                    $this->notifySalesMovementDecision($sm, $sourceWh, $destWh, $totalSmQty, false, $approverName, $notes);
                }
            } elseif ($approval->approval_type === 'CREDIT_LIMIT' && $approval->reference_id) {
                if ($action === 'APPROVE') {
                    // Update credit_limit pelanggan
                    DB::table('customers')->where('id', $approval->reference_id)->update(\App\Services\AuditStamp::onUpdate('customers', [
                        'credit_limit' => $approval->requested_amount,
                        'updated_at' => now(),
                    ]));
                }
            } elseif ($approval->approval_type === 'PURCHASE_ORDER' && $approval->reference_id) {
                if ($action === 'APPROVE') {
                    DB::table('purchase_orders')->where('id', $approval->reference_id)->update(\App\Services\AuditStamp::onUpdateTx('purchase_orders', [
                        'status' => 'APPROVED',
                        'updated_at' => now(),
                    ]));
                } else {
                    DB::table('purchase_orders')->where('id', $approval->reference_id)->update(\App\Services\AuditStamp::onUpdateTx('purchase_orders', [
                        'status' => 'CANCELLED',
                        'updated_at' => now(),
                    ]));
                }
            }

            DB::commit();

            $statusText = $action === 'APPROVE' ? 'disetujui' : 'ditolak';
            $logModuleMap = [
                'SALES_ORDER' => 'SALES',
                'STOCK_MOVEMENT' => 'INVENTORY',
                'STOCK_REQUEST' => 'INVENTORY',
                'CREDIT_LIMIT' => 'FINANCE',
                'PURCHASE_ORDER' => 'PROCUREMENT',
            ];
            $logActionPrefix = $action === 'APPROVE' ? 'APPROVE_' : 'REJECT_';
            \App\Services\ActivityLogger::log(
                $logModuleMap[$approval->approval_type] ?? 'SECURITY',
                $logActionPrefix . $approval->approval_type,
                ($action === 'APPROVE' ? 'Menyetujui' : 'Menolak') . " pengajuan {$approval->doc_number} ({$approval->party_name})" . (!empty($notes) ? ". Catatan: {$notes}" : '.'),
                $approval->doc_number,
                'CRITICAL',
                ['status' => 'PENDING'],
                ['status' => $action === 'APPROVE' ? 'APPROVED' : 'REJECTED', 'catatan' => $notes ?: '-']
            );

            return redirect()->back()->with('success', "Pengajuan [{$approval->doc_number}] ({$approval->party_name}) berhasil {$statusText}.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses persetujuan: ' . $e->getMessage());
        }
    }

    /**
     * Pastikan tersedianya data realistis untuk demo.
     */
    // private function ensureInitialData(): void
    // {
    //     if (DB::table('approvals')->count() > 0) {
    //         return;
    //     }

    //     // Cari SO yang statusnya PENDING_APPROVAL jika ada
    //     $pendingSo = DB::table('sales_orders')->where('status', 'PENDING_APPROVAL')->first();
    //     $soRefId = $pendingSo ? $pendingSo->id : 3;
    //     $soDocNum = $pendingSo ? $pendingSo->doc_number : 'SO/202611/0003';
    //     $soAmount = $pendingSo ? $pendingSo->grand_total : 4875000;
    //     $defaultTapId = DB::table('taps')->where('status', 'ACTIVE')->orderBy('id')->value('id') ?? 1;
    //     $soTapId = $pendingSo ? $pendingSo->tap_id : (DB::table('sales_orders')->where('id', $soRefId)->value('tap_id') ?? $defaultTapId);
    //     $soWhId = $pendingSo ? $pendingSo->warehouse_id : DB::table('sales_orders')->where('id', $soRefId)->value('warehouse_id');
    //     $so2Row = DB::table('sales_orders')->where('id', 2)->first();
    //     $cust1TapId = DB::table('customers')->where('id', 1)->value('tap_id') ?? $defaultTapId;
    //     $cust2TapId = DB::table('customers')->where('id', 2)->value('tap_id') ?? $defaultTapId;
    //     $cust3TapId = DB::table('customers')->where('id', 3)->value('tap_id') ?? $defaultTapId;

    //     $now = now();

    //     $records = [
    //         // 1. Pending: Sales Order tempo melebihi plafon
    //         [
    //             'approval_type' => 'SALES_ORDER',
    //             'doc_number' => $soDocNum,
    //             'reference_id' => $soRefId,
    //             'tap_id' => $soTapId,
    //             'warehouse_id' => $soWhId,
    //             'requestor_name' => 'Rian Hidayat (Sales Canvas)',
    //             'party_name' => 'Toko Berkah Cellindo',
    //             'requested_amount' => $soAmount,
    //             'description' => 'Order Kartu Perdana & Voucher Fisik Telkomsel dengan pembayaran tempo 14 hari. Melampaui sisa plafon kredit toko (Sisa plafon: Rp 2.500.000).',
    //             'status' => 'PENDING',
    //             'approver_name' => null,
    //             'approver_notes' => null,
    //             'action_date' => null,
    //             'created_at' => $now->copy()->subHours(2),
    //             'updated_at' => $now->copy()->subHours(2),
    //         ],
    //         // 2. Pending: Kenaikan Plafon Kredit Toko
    //         [
    //             'approval_type' => 'CREDIT_LIMIT',
    //             'doc_number' => 'REQ/CR/202611/0001',
    //             'reference_id' => 1, // Toko Berkah Cellindo
    //             'tap_id' => $cust1TapId,
    //             'warehouse_id' => null,
    //             'requestor_name' => 'Budi Santoso (Supervisor Sales)',
    //             'party_name' => 'Toko Berkah Cellindo',
    //             'requested_amount' => 20000000,
    //             'description' => 'Pengajuan kenaikan limit kredit toko dari Rp 5.000.000 menjadi Rp 20.000.000. Alasan: Toko membuka cabang kedua dan rekam jejak pembayaran tepat waktu selama 3 bulan berturut-turut.',
    //             'status' => 'PENDING',
    //             'approver_name' => null,
    //             'approver_notes' => null,
    //             'action_date' => null,
    //             'created_at' => $now->copy()->subHours(5),
    //             'updated_at' => $now->copy()->subHours(5),
    //         ],
    //         // 3. Pending: Pengadaan Purchase Order Besar ke Principal
    //         [
    //             'approval_type' => 'PURCHASE_ORDER',
    //             'doc_number' => 'PO/202611/0019',
    //             'reference_id' => null,
    //             'tap_id' => $defaultTapId,
    //             'warehouse_id' => null,
    //             'requestor_name' => 'Divisi Logistik & Purchasing',
    //             'party_name' => 'PT Telekomunikasi Selular (Principal)',
    //             'requested_amount' => 85000000,
    //             'description' => 'Pengadaan buffer stok Kartu Perdana 4G/5G Special Edition 10.000 pcs antisipasi peak season libur akhir tahun. Membutuhkan persetujuan otorisasi Direktur.',
    //             'status' => 'PENDING',
    //             'approver_name' => null,
    //             'approver_notes' => null,
    //             'action_date' => null,
    //             'created_at' => $now->copy()->subHours(8),
    //             'updated_at' => $now->copy()->subHours(8),
    //         ],
    //         // 4. Pending: Kenaikan Plafon Kredit Toko lain
    //         [
    //             'approval_type' => 'CREDIT_LIMIT',
    //             'doc_number' => 'REQ/CR/202611/0002',
    //             'reference_id' => 3, // Sentral Phone Plaza
    //             'tap_id' => $cust3TapId,
    //             'warehouse_id' => null,
    //             'requestor_name' => 'Dimas Pratama (Direct Sales)',
    //             'party_name' => 'Sentral Phone Plaza',
    //             'requested_amount' => 35000000,
    //             'description' => 'Pengajuan plafon kredit dari Rp 10.000.000 menjadi Rp 35.000.000 untuk pengadaan paket perdana kuota besar bulk order.',
    //             'status' => 'PENDING',
    //             'approver_name' => null,
    //             'approver_notes' => null,
    //             'action_date' => null,
    //             'created_at' => $now->copy()->subDay(),
    //             'updated_at' => $now->copy()->subDay(),
    //         ],
    //         // 5. Approved: Riwayat Sales Order disetujui
    //         [
    //             'approval_type' => 'SALES_ORDER',
    //             'doc_number' => 'SO/202611/0002',
    //             'reference_id' => 2,
    //             'tap_id' => $so2Row ? $so2Row->tap_id : $defaultTapId,
    //             'warehouse_id' => $so2Row ? $so2Row->warehouse_id : null,
    //             'requestor_name' => 'Budi Santoso (Supervisor Sales)',
    //             'party_name' => 'Mitra Reload Grosir',
    //             'requested_amount' => 6400000,
    //             'description' => 'Order kuota voucher fisik grosir tempo 7 hari.',
    //             'status' => 'APPROVED',
    //             'approver_name' => 'Admin Operasional (Finance Head)',
    //             'approver_notes' => 'Disetujui. Toko memiliki histori piutang lancar.',
    //             'action_date' => $now->copy()->subDays(2),
    //             'created_at' => $now->copy()->subDays(3),
    //             'updated_at' => $now->copy()->subDays(2),
    //         ],
    //         // 6. Rejected: Riwayat Pengajuan ditolak
    //         [
    //             'approval_type' => 'CREDIT_LIMIT',
    //             'doc_number' => 'REQ/CR/202611/0000',
    //             'reference_id' => 2,
    //             'tap_id' => $cust2TapId,
    //             'warehouse_id' => null,
    //             'requestor_name' => 'Rian Hidayat (Sales Canvas)',
    //             'party_name' => 'Mitra Reload Grosir',
    //             'requested_amount' => 50000000,
    //             'description' => 'Pengajuan plafon ekstrem menjadi Rp 50.000.000.',
    //             'status' => 'REJECTED',
    //             'approver_name' => 'Admin Operasional (Finance Head)',
    //             'approver_notes' => 'Ditolak. Nilai limit melampaui rasio perputaran piutang maksimum (maksimal Rp 30.000.000).',
    //             'action_date' => $now->copy()->subDays(4),
    //             'created_at' => $now->copy()->subDays(5),
    //             'updated_at' => $now->copy()->subDays(4),
    //         ],
    //     ];

    //     DB::table('approvals')->insert($records);
    // }

    /**
     * Kirim notifikasi ke aplikasi Mobile Sales Pengirim & Penerima saat Admin
     * menyetujui / menolak dokumen Stock Movement dari Dashboard Web.
     */
    private function notifySalesMovementDecision(
        object $sm,
        ?object $sourceWh,
        ?object $destWh,
        int $totalQty,
        bool $approved,
        string $approverName,
        string $notes
    ): void {
        if (!Schema::hasTable('sales_activities')) {
            return;
        }

        $now = now();
        $actType = $approved ? 'SM_APPROVED' : 'SM_REJECTED';
        $badgeText = $approved ? 'DISETUJUI' : 'DITOLAK';
        $badgeTone = $approved ? 'success' : 'maroon';

        // 1. Notifikasi untuk Sales Penerima (jika gudang tujuan adalah gudang SALES)
        if ($destWh && strtoupper((string) ($destWh->type ?? '')) === 'SALES' && !empty($destWh->sales_id)) {
            $dstSales = DB::table('sales')->where('id', (int) $destWh->sales_id)->first();
            if ($dstSales) {
                $dstUserId = (int) (DB::table('users')->where('sales_id', (int) $dstSales->id)->value('id') ?: (Auth::id() ?? 0));
                $title = $approved
                    ? "Stok Masuk Disetujui Admin ({$sm->doc_number})"
                    : "Stok Masuk Ditolak Admin ({$sm->doc_number})";
                $subtitle = $approved
                    ? "{$totalQty} pcs resmi masuk ke {$destWh->name} • Disetujui {$approverName}"
                    : "{$totalQty} pcs dibatalkan oleh {$approverName}" . ($notes !== '' ? " ({$notes})" : '');

                DB::table('sales_activities')->insert([
                    'user_id' => $dstUserId,
                    'sales_id' => (int) $dstSales->id,
                    'tap_id' => $dstSales->tap_id ?: null,
                    'customer_id' => null,
                    'activity_type' => $actType,
                    'title' => mb_substr($title, 0, 180),
                    'subtitle' => mb_substr($subtitle, 0, 255),
                    'badge_text' => $badgeText,
                    'badge_tone' => $badgeTone,
                    'reference_type' => 'STOCK_MOVEMENT',
                    'reference_id' => (int) $sm->id,
                    'occurred_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 2. Notifikasi untuk Sales Pengirim (jika gudang asal adalah gudang SALES)
        if ($sourceWh && strtoupper((string) ($sourceWh->type ?? '')) === 'SALES' && !empty($sourceWh->sales_id)) {
            $srcSales = DB::table('sales')->where('id', (int) $sourceWh->sales_id)->first();
            if ($srcSales) {
                $srcUserId = (int) (DB::table('users')->where('sales_id', (int) $srcSales->id)->value('id') ?: (Auth::id() ?? 0));
                $dstName = $destWh ? $destWh->name : 'Tujuan';
                $title = $approved
                    ? "Kiriman Stok Disetujui Admin ({$sm->doc_number})"
                    : "Kiriman Stok Ditolak Admin ({$sm->doc_number})";
                $subtitle = $approved
                    ? "{$totalQty} pcs telah masuk ke {$dstName} • Disetujui {$approverName}"
                    : "{$totalQty} pcs dikembalikan ke gudang Anda • {$approverName}" . ($notes !== '' ? ": {$notes}" : '');

                DB::table('sales_activities')->insert([
                    'user_id' => $srcUserId,
                    'sales_id' => (int) $srcSales->id,
                    'tap_id' => $srcSales->tap_id ?: null,
                    'customer_id' => null,
                    'activity_type' => $actType,
                    'title' => mb_substr($title, 0, 180),
                    'subtitle' => mb_substr($subtitle, 0, 255),
                    'badge_text' => $badgeText,
                    'badge_tone' => $badgeTone,
                    'reference_type' => 'STOCK_MOVEMENT',
                    'reference_id' => (int) $sm->id,
                    'occurred_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
