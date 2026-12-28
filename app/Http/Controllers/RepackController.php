<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RepackController extends Controller
{
    public function index()
    {
        $iccidEnabled = (bool) config('erp.enable_iccid', false);

        // 1. Ambil transaksi Repack Out (RO) terfilter wilayah user
        $roQuery = DB::table('repacks')
            ->join('warehouses', 'repacks.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->where('repacks.doc_type', 'RPKOUT')
            ->select('repacks.*', 'warehouses.name as warehouse_name', 'warehouses.type as warehouse_type', 'taps.cluster_id as warehouse_cluster_id')
            ->orderBy('repacks.id', 'desc');
        TerritoryScope::applyWarehouseScope($roQuery, 'repacks.warehouse_id');
        $roListRaw = $roQuery->get();

        // 2. Ambil transaksi Repack In (RI) terfilter wilayah user
        $riQuery = DB::table('repacks')
            ->join('warehouses', 'repacks.warehouse_id', '=', 'warehouses.id')
            ->where('repacks.doc_type', 'RPKIN')
            ->select('repacks.*', 'warehouses.name as warehouse_name', 'warehouses.type as warehouse_type')
            ->orderBy('repacks.id', 'desc');
        TerritoryScope::applyWarehouseScope($riQuery, 'repacks.warehouse_id');
        $riListRaw = $riQuery->get();

        // 3. Ambil items untuk seluruh repack
        $allRepackIds = $roListRaw->pluck('id')->merge($riListRaw->pluck('id'))->unique()->toArray();
        $itemsByRepack = [];
        if (!empty($allRepackIds)) {
            $items = DB::table('repack_items')
                ->join('products', 'repack_items.product_id', '=', 'products.id')
                ->whereIn('repack_items.repack_id', $allRepackIds)
                ->select(
                    'repack_items.*',
                    'products.name as product_name',
                    'products.sku',
                    'products.type as product_type',
                    'products.tracking_method'
                )
                ->get();

            foreach ($items as $item) {
                $itemsByRepack[$item->repack_id][] = $item;
            }
        }

        // 4. Ambil ICCID yang terkait dengan dokumen RO dan RI (Hanya jika ICCID aktif)
        $allDocNumbers = $roListRaw->pluck('doc_number')->merge($riListRaw->pluck('doc_number'))->unique()->toArray();
        $iccidsByDoc = [];
        if ($iccidEnabled && !empty($allDocNumbers)) {
            $iccids = DB::table('iccid_units')
                ->whereIn('last_doc_type', ['RPKOUT', 'RPKIN'])
                ->whereIn('last_doc_number', $allDocNumbers)
                ->select('iccid_number', 'product_id', 'last_doc_number')
                ->get();

            foreach ($iccids as $u) {
                $iccidsByDoc[$u->last_doc_number][] = $u->iccid_number;
            }
        }

        $roList = $roListRaw->map(function ($ro) use ($itemsByRepack, $iccidsByDoc) {
            $ro->items = $itemsByRepack[$ro->id] ?? [];
            $ro->iccids = $iccidsByDoc[$ro->doc_number] ?? [];
            return $ro;
        });

        $riList = $riListRaw->map(function ($ri) use ($itemsByRepack, $iccidsByDoc) {
            $ri->items = $itemsByRepack[$ri->id] ?? [];
            $ri->iccids = $iccidsByDoc[$ri->doc_number] ?? [];
            return $ri;
        });

        // 5. Daftar RO yang masih OPEN untuk dibuatkan RI
        $openRoList = $roList->filter(function ($ro) {
            return $ro->status === 'OPEN';
        })->values();

        // 6. Master data pendukung terfilter wilayah user
        $scope = TerritoryScope::for();
        $whQuery = DB::table('warehouses')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->where('warehouses.status', 'ACTIVE')
            ->select('warehouses.*', 'taps.cluster_id')
            ->orderBy('warehouses.type')
            ->orderBy('warehouses.name');
        TerritoryScope::applyWarehouseScope($whQuery, 'warehouses.id');
        $warehouses = $whQuery->get();

        // Saldo stok > 0 terfilter wilayah (untuk memastikan dropdown bahan hanya menampilkan item berstok di gudang terpilih)
        $balQuery = DB::table('stock_balances')
            ->where('quantity', '>', 0)
            ->select('warehouse_id', 'product_id', 'quantity');
        TerritoryScope::applyWarehouseScope($balQuery, 'warehouse_id');
        $stockBalances = $balQuery->get();

        $inStockProductIds = $stockBalances->pluck('product_id')->unique()->values()->all();

        // Produk Bahan 1 (hanya produk aktif yang punya stok > 0 di gudang wilayah user)
        $rawPhysicalProducts = collect();
        if (!empty($inStockProductIds)) {
            $rawPhysicalQuery = DB::table('products')
                ->where('status', 'ACTIVE')
                ->whereIn('id', $inStockProductIds)
                ->select('id', 'sku', 'name', 'type', 'tracking_method', 'cost_price', 'cluster_id');
            if ($iccidEnabled) {
                $rawPhysicalQuery->where('tracking_method', 'ICCID');
            }
            $rawPhysicalProducts = $rawPhysicalQuery
                ->orderBy('type')
                ->orderBy('name')
                ->get();
        }

        // Produk Bahan 2 (Bulk Saldo / Pulsa Kuota yang punya stok > 0 di gudang wilayah user)
        $bulkProducts = collect();
        if (!empty($inStockProductIds)) {
            $bulkProducts = DB::table('products')
                ->where('status', 'ACTIVE')
                ->whereIn('id', $inStockProductIds)
                ->where('tracking_method', 'QUANTITY')
                ->where(function ($q) {
                    $q->where('sku', 'like', 'BULK%')
                      ->orWhere('name', 'like', '%BULK%')
                      ->orWhere('name', 'like', '%Saldo%')
                      ->orWhere('name', 'like', '%NGRS%');
                })
                ->select('id', 'sku', 'name', 'type', 'tracking_method', 'cost_price', 'cluster_id')
                ->orderBy('name')
                ->get();
        }

        // Produk Hasil Repack (Produk jadi SA / Voucher kuota, difilter cluster wilayah user)
        $outputQuery = DB::table('products')
            ->where('status', 'ACTIVE')
            ->where('sku', 'not like', 'RAW%')
            ->where('sku', 'not like', 'BULK%')
            ->select('id', 'sku', 'name', 'type', 'cluster_id')
            ->orderBy('type')
            ->orderBy('name');
        if (!$scope['is_full_access']) {
            $allowedClusterIds = $scope['cluster_ids'] ?? [];
            $outputQuery->where(function ($q) use ($allowedClusterIds) {
                $q->whereNull('cluster_id');
                if (!empty($allowedClusterIds)) {
                    $q->orWhereIn('cluster_id', $allowedClusterIds);
                }
            });
        }
        $outputProducts = $outputQuery->get();

        $availableIccids = collect();
        if ($iccidEnabled) {
            $iccidQuery = DB::table('iccid_units')
                ->where('status', 'AVAILABLE')
                ->select('id', 'iccid_number', 'warehouse_id', 'product_id');
            TerritoryScope::applyWarehouseScope($iccidQuery, 'warehouse_id');
            $availableIccids = $iccidQuery->get();
        }

        return view('inventory.repack', compact(
            'roList',
            'riList',
            'openRoList',
            'warehouses',
            'rawPhysicalProducts',
            'bulkProducts',
            'outputProducts',
            'stockBalances',
            'availableIccids',
            'iccidEnabled'
        ));
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_iccid_repack_ro.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ICCID']);
            fputcsv($file, ['8962000000000001']);
            fputcsv($file, ['8962000000000002']);
            fputcsv($file, ['8962000000000003']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function storeRo(Request $request)
    {
        $warehouseId = (int)$request->input('warehouse_id');
        $repackDate = $request->input('repack_date', date('Y-m-d'));
        $notes = $request->input('notes', 'Pengeluaran Komponen Bahan Repack');

        // Validasi hak akses wilayah user terhadap gudang
        if (!TerritoryScope::canAccessWarehouse($warehouseId)) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki wewenang untuk gudang ini.');
        }

        // Komponen 1 (Fisik 0K)
        $comp1Id = (int)$request->input('comp1_product_id');
        $iccidMode = $request->input('comp1_iccid_mode', 'SELECT');

        // Komponen 2 (Bulk Kuota)
        $comp2Id = (int)$request->input('comp2_product_id');
        $comp2Qty = (int)$request->input('comp2_quantity');

        if (!$warehouseId || !$comp1Id || !$comp2Id) {
            return redirect()->back()->with('error', 'Lengkapi pilihan Gudang dan 2 Komponen Bahan Repack!');
        }

        if ($comp2Qty <= 0) {
            return redirect()->back()->with('error', 'Isi jumlah saldo/kuantitas Komponen 2 (NGRS Bulk)!');
        }

        $warehouse = DB::table('warehouses')->where('id', $warehouseId)->first();
        $prod1 = DB::table('products')->where('id', $comp1Id)->first();
        $prod2 = DB::table('products')->where('id', $comp2Id)->first();

        $iccidEnabled = (bool) config('erp.enable_iccid', false);
        $targetIccids = [];

        if ($iccidEnabled) {
            // Kumpulkan ICCID untuk Komponen 1 jika feature flag aktif
            if ($iccidMode === 'SELECT') {
                $targetIccids = $request->input('comp1_selected_iccids', []);
            } elseif ($iccidMode === 'PASTE') {
                $rawText = $request->input('comp1_iccid_text', '');
                $lines = preg_split('/[\r\n,]+/', $rawText);
                foreach ($lines as $line) {
                    $clean = trim($line);
                    if (!empty($clean)) $targetIccids[] = $clean;
                }
            } elseif ($iccidMode === 'UPLOAD') {
                if ($request->hasFile('comp1_iccid_file')) {
                    $file = $request->file('comp1_iccid_file');
                    $handle = fopen($file->getRealPath(), 'r');
                    $first = true;
                    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                        if ($first) { $first = false; continue; }
                        if (isset($data[0]) && trim($data[0]) !== '') {
                            $targetIccids[] = trim($data[0]);
                        }
                    }
                    fclose($handle);
                }
            }

            $targetIccids = array_values(array_unique(array_filter($targetIccids)));
            if (empty($targetIccids)) {
                return redirect()->back()->with('error', "Pilih atau upload nomor ICCID untuk komponen {$prod1->name}!");
            }
            $comp1Qty = count($targetIccids);
        } else {
            // Mode QUANTITY murni (ICCID Dinonaktifkan)
            $comp1Qty = (int) $request->input('comp1_quantity', 0);
            if ($comp1Qty <= 0) {
                return redirect()->back()->with('error', "Isi jumlah kuantitas fisik untuk komponen {$prod1->name}!");
            }
        }

        // Hitung Nilai Finansial RO
        $cost1 = (float)$prod1->cost_price;
        $subtotal1 = $comp1Qty * $cost1;

        $cost2 = (float)$prod2->cost_price;
        $subtotal2 = $comp2Qty * $cost2;

        $totalRoAmount = $subtotal1 + $subtotal2;

        DB::beginTransaction();
        try {
            // Validasi saldo Komponen 1
            if ($iccidEnabled) {
                $validIccidCount = DB::table('iccid_units')
                    ->where('warehouse_id', $warehouseId)
                    ->where('product_id', $comp1Id)
                    ->where('status', 'AVAILABLE')
                    ->whereIn('iccid_number', $targetIccids)
                    ->count();

                if ($validIccidCount !== $comp1Qty) {
                    throw new \Exception("Beberapa nomor ICCID tidak valid atau bukan status AVAILABLE di {$warehouse->name}!");
                }
            } else {
                $currBal1 = DB::table('stock_balances')
                    ->where('warehouse_id', $warehouseId)
                    ->where('product_id', $comp1Id)
                    ->value('quantity') ?? 0;

                if ($currBal1 < $comp1Qty) {
                    throw new \Exception("Saldo {$prod1->name} di {$warehouse->name} tidak mencukupi (Tersedia: {$currBal1}, Diminta: {$comp1Qty})!");
                }
            }

            // Validasi saldo Komponen 2 (Bulk)
            $bulkStock = DB::table('stock_balances')
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $comp2Id)
                ->value('quantity') ?? 0;

            if ($bulkStock < $comp2Qty) {
                throw new \Exception("Saldo {$prod2->name} di {$warehouse->name} tidak mencukupi (Tersedia: {$bulkStock}, Diminta: {$comp2Qty})!");
            }

            // Generate No Dokumen RO
            $docNumber = \App\Services\DocumentNumberService::generate('RO', 'repacks', ['warehouse_id' => $warehouseId], $repackDate, ['doc_type' => 'RPKOUT']);

            $repackId = DB::table('repacks')->insertGetId(\App\Services\AuditStamp::onCreateTx('repacks', [
                'doc_type' => 'RPKOUT',
                'doc_number' => $docNumber,
                'warehouse_id' => $warehouseId,
                'repack_date' => $repackDate,
                'status' => 'OPEN',
                'total_amount' => $totalRoAmount,
                'notes' => $notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // Insert 2 items input ke repack_items
            DB::table('repack_items')->insert([
                \App\Services\AuditStamp::onCreateTx('repack_items', [
                    'repack_id' => $repackId,
                    'product_id' => $comp1Id,
                    'item_type' => 'INPUT',
                    'quantity' => $comp1Qty,
                    'unit_cost' => $cost1,
                    'subtotal' => $subtotal1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
                \App\Services\AuditStamp::onCreateTx('repack_items', [
                    'repack_id' => $repackId,
                    'product_id' => $comp2Id,
                    'item_type' => 'INPUT',
                    'quantity' => $comp2Qty,
                    'unit_cost' => $cost2,
                    'subtotal' => $subtotal2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            ]);

            // Update status ICCID menjadi RESERVED jika fitur ICCID aktif
            if ($iccidEnabled && !empty($targetIccids)) {
                DB::table('iccid_units')
                    ->whereIn('iccid_number', $targetIccids)
                    ->update([
                        'status' => 'RESERVED',
                        'last_doc_type' => 'RPKOUT',
                        'last_doc_number' => $docNumber,
                        'updated_at' => now(),
                    ]);
            }

            // Potong Saldo Komponen 1
            $currBal1 = DB::table('stock_balances')->where('warehouse_id', $warehouseId)->where('product_id', $comp1Id)->value('quantity') ?? 0;
            $newBal1 = max(0, $currBal1 - $comp1Qty);
            DB::table('stock_balances')->where('warehouse_id', $warehouseId)->where('product_id', $comp1Id)->update([
                'quantity' => $newBal1,
                'updated_at' => now()
            ]);

            // Potong Saldo Komponen 2
            $newBal2 = max(0, $bulkStock - $comp2Qty);
            DB::table('stock_balances')->where('warehouse_id', $warehouseId)->where('product_id', $comp2Id)->update([
                'quantity' => $newBal2,
                'updated_at' => now()
            ]);

            // Catat Kartu Stok (OUT)
            DB::table('stock_mutations')->insert([
                \App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $repackDate,
                    'warehouse_id' => $warehouseId,
                    'product_id' => $comp1Id,
                    'doc_type' => 'RO',
                    'doc_number' => $docNumber,
                    'mutation_type' => 'OUT',
                    'quantity' => $comp1Qty,
                    'balance_after' => $newBal1,
                    'notes' => "Komponen Fisik Repack Out ({$docNumber})",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
                \App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $repackDate,
                    'warehouse_id' => $warehouseId,
                    'product_id' => $comp2Id,
                    'doc_type' => 'RO',
                    'doc_number' => $docNumber,
                    'mutation_type' => 'OUT',
                    'quantity' => $comp2Qty,
                    'balance_after' => $newBal2,
                    'notes' => "Komponen Saldo Bulk Repack Out ({$docNumber})",
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            ]);

            DB::commit();
            return redirect()->route('inventory.repack')->with('success', "Dokumen {$docNumber} (Total Nilai: Rp " . number_format($totalRoAmount, 0, ',', '.') . ") berhasil disimpan! Komponen siap diproses menjadi produk baru di tab Repack In (RI).");

        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses Repack Out: ' . $e->getMessage());
        }
    }

    public function storeRi(Request $request)
    {
        $roDocNumber = trim((string) $request->input('ref_ro_doc_number', ''));
        $repackDate = $request->input('repack_date', date('Y-m-d'));
        $notes = trim((string) $request->input('notes', 'Pemasukan Produk Hasil Repack'));

        // Dukung multi-item output (items[i][product_id], items[i][quantity]) + fallback single output_product_id
        $rawItems = $request->input('items', []);
        if (empty($rawItems) && $request->filled('output_product_id')) {
            $rawItems = [[
                'product_id' => (int) $request->input('output_product_id'),
                'quantity' => null, // akan diisi otomatis = target qty RO
            ]];
        }

        if (!$roDocNumber || empty($rawItems)) {
            return redirect()->back()->with('error', 'Pilih Dokumen RO Referensi dan minimal 1 Produk Hasil Repack!');
        }

        $ro = DB::table('repacks')
            ->where('doc_type', 'RPKOUT')
            ->where('doc_number', $roDocNumber)
            ->first();

        if (!$ro) {
            return redirect()->back()->with('error', "Dokumen RO {$roDocNumber} tidak ditemukan!");
        }

        // Validasi hak akses wilayah user terhadap gudang dokumen RO
        if (!TerritoryScope::canAccessWarehouse((int)$ro->warehouse_id)) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki wewenang untuk gudang ini.');
        }

        if ($ro->status !== 'OPEN') {
            return redirect()->back()->with('error', "Dokumen RO {$roDocNumber} sudah selesai di-repack sebelumnya!");
        }

        $iccidEnabled = (bool) config('erp.enable_iccid', false);

        // Ambil komponen fisik pertama dari RO ini sebagai target total qty output
        $comp1Item = DB::table('repack_items')
            ->where('repack_id', $ro->id)
            ->where('item_type', 'INPUT')
            ->orderBy('id', 'asc')
            ->first();

        $roTargetQty = $comp1Item ? (int) $comp1Item->quantity : 1;
        $totalAmount = (float) $ro->total_amount;

        // Validasi & agregasi item output (jika produk sama dipilih di >1 baris, gabungkan qty-nya)
        $qtyByProduct = [];
        foreach ($rawItems as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $qty = isset($row['quantity']) && $row['quantity'] !== null && $row['quantity'] !== ''
                ? (int) $row['quantity']
                : $roTargetQty;
            if ($pid <= 0) {
                continue;
            }
            if ($qty <= 0) {
                return redirect()->back()->with('error', 'Kuantitas setiap item produk hasil RI minimal 1 pcs!');
            }
            $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + $qty;
        }

        if (empty($qtyByProduct)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 Produk Hasil Repack yang valid!');
        }

        $totalOutputQty = array_sum($qtyByProduct);
        if ($totalOutputQty !== $roTargetQty) {
            return redirect()->back()->with(
                'error',
                "Total kuantitas produk hasil RI ({$totalOutputQty} pcs) harus sama persis dengan kuantitas bahan fisik RO ({$roTargetQty} pcs)!"
            );
        }

        $productMap = DB::table('products')
            ->whereIn('id', array_keys($qtyByProduct))
            ->get()
            ->keyBy('id');

        foreach (array_keys($qtyByProduct) as $pid) {
            if (!isset($productMap[$pid])) {
                return redirect()->back()->with('error', "Produk hasil ID #{$pid} tidak valid!");
            }
        }

        $unitCost = $roTargetQty > 0 ? ($totalAmount / $roTargetQty) : $totalAmount;

        DB::beginTransaction();
        try {
            // Lock RO agar kebal double-submit
            $lockedRo = DB::table('repacks')->where('id', $ro->id)->lockForUpdate()->first();
            if (!$lockedRo || $lockedRo->status !== 'OPEN') {
                throw new \Exception("Dokumen RO {$roDocNumber} sudah selesai di-repack oleh proses lain.");
            }

            // Generate No Dokumen RI
            $docNumber = \App\Services\DocumentNumberService::generate('RI', 'repacks', ['warehouse_id' => $ro->warehouse_id], $repackDate, ['doc_type' => 'RPKIN']);

            $riId = DB::table('repacks')->insertGetId(\App\Services\AuditStamp::onCreateTx('repacks', [
                'doc_type' => 'RPKIN',
                'doc_number' => $docNumber,
                'ref_doc_type' => 'RPKOUT',
                'ref_doc_number' => $ro->doc_number,
                'warehouse_id' => $ro->warehouse_id,
                'repack_date' => $repackDate,
                'status' => 'COMPLETED',
                'total_amount' => $totalAmount,
                'notes' => $notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // Urutkan product_id ASC agar lock stock_balances bebas deadlock
            ksort($qtyByProduct);
            $productIds = array_keys($qtyByProduct);
            $itemCount = count($productIds);
            $allocatedAmount = 0.0;
            $summaryParts = [];

            foreach ($productIds as $idx => $outPid) {
                $itemQty = (int) $qtyByProduct[$outPid];
                $outProd = $productMap[$outPid];
                $isLast = ($idx === $itemCount - 1);
                $itemSubtotal = $isLast
                    ? round(max(0, $totalAmount - $allocatedAmount), 2)
                    : round($unitCost * $itemQty, 2);
                $allocatedAmount += $itemSubtotal;

                // Insert item output ke repack_items
                DB::table('repack_items')->insert(\App\Services\AuditStamp::onCreateTx('repack_items', [
                    'repack_id' => $riId,
                    'product_id' => $outPid,
                    'item_type' => 'OUTPUT',
                    'quantity' => $itemQty,
                    'unit_cost' => round($unitCost, 2),
                    'subtotal' => $itemSubtotal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));

                // Konversi unit ICCID per item jika fitur ICCID aktif
                if ($iccidEnabled) {
                    $iccidIds = DB::table('iccid_units')
                        ->where('last_doc_type', 'RPKOUT')
                        ->where('last_doc_number', $ro->doc_number)
                        ->orderBy('id', 'asc')
                        ->limit($itemQty)
                        ->pluck('id')
                        ->all();

                    if (!empty($iccidIds)) {
                        DB::table('iccid_units')
                            ->whereIn('id', $iccidIds)
                            ->update([
                                'product_id' => $outPid,
                                'status' => 'AVAILABLE',
                                'last_doc_type' => 'RPKIN',
                                'last_doc_number' => $docNumber,
                                'updated_at' => now(),
                            ]);
                    }
                }

                // Tambah stok Produk Baru di gudang (dengan row lock)
                $destBalanceRow = DB::table('stock_balances')
                    ->where('warehouse_id', $ro->warehouse_id)
                    ->where('product_id', $outPid)
                    ->lockForUpdate()
                    ->first();

                if ($destBalanceRow) {
                    $newBalance = (int) $destBalanceRow->quantity + $itemQty;
                    DB::table('stock_balances')
                        ->where('id', $destBalanceRow->id)
                        ->update(['quantity' => $newBalance, 'updated_at' => now()]);
                } else {
                    $newBalance = $itemQty;
                    DB::table('stock_balances')->insert([
                        'warehouse_id' => $ro->warehouse_id,
                        'product_id' => $outPid,
                        'quantity' => $newBalance,
                        'reserved_quantity' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Catat Kartu Stok (IN) per item
                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $repackDate,
                    'warehouse_id' => $ro->warehouse_id,
                    'product_id' => $outPid,
                    'doc_type' => 'RI',
                    'doc_number' => $docNumber,
                    'mutation_type' => 'IN',
                    'quantity' => $itemQty,
                    'balance_after' => $newBalance,
                    'notes' => "Hasil Repack In dari {$ro->doc_number} (Nilai: Rp " . number_format($itemSubtotal, 0, ',', '.') . ")",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));

                $summaryParts[] = "{$outProd->name} ({$itemQty} pcs)";
            }

            // Update status RO menjadi COMPLETED
            DB::table('repacks')->where('id', $ro->id)->update(\App\Services\AuditStamp::onUpdateTx('repacks', [
                'status' => 'COMPLETED',
                'updated_at' => now(),
            ]));

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'REPACK_IN',
                "Menerbitkan Repack In {$docNumber} (Ref: {$ro->doc_number}) berisi {$itemCount} item ({$totalOutputQty} pcs): " . implode(', ', $summaryParts) . ".",
                $docNumber,
                'INFO',
                ['status_ro' => 'OPEN'],
                ['status_ro' => 'COMPLETED', 'jumlah_item' => $itemCount, 'total_qty' => $totalOutputQty . ' pcs']
            );

            $msgDetail = $itemCount === 1
                ? $summaryParts[0]
                : "{$itemCount} item produk ({$totalOutputQty} pcs)";

            return redirect()->route('inventory.repack')->with('success', "Dokumen {$docNumber} berhasil diterbitkan! {$msgDetail} (Total Nilai: Rp " . number_format($totalAmount, 0, ',', '.') . ") resmi masuk ke stok gudang.");

        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses Repack In: ' . $e->getMessage());
        }
    }

    /**
     * Void Dokumen Repack Out (RO) atau Repack In (RI) dengan pembalikan stok atomik.
     * - Void RI: tarik kembali stok produk jadi (validasi saldo cukup), ubah RI jadi VOID, buka kembali RO jadi OPEN.
     * - Void RO: hanya boleh jika status OPEN (belum ada RI aktif), kembalikan stok bahan ke gudang, ubah RO jadi VOID.
     */
    public function void(Request $request, $id)
    {
        $request->validate([
            'void_reason' => 'required|string|max:255',
        ], [
            'void_reason.required' => 'Alasan void wajib diisi.',
        ]);

        $repack = DB::table('repacks')->where('id', (int) $id)->first();
        if (!$repack) {
            return redirect()->back()->with('error', 'Dokumen Repack tidak ditemukan.');
        }

        if (!TerritoryScope::canAccessWarehouse((int) $repack->warehouse_id)) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki wewenang untuk gudang dokumen ini.');
        }

        if (strtoupper((string) $repack->status) === 'VOID') {
            return redirect()->back()->with('error', "Dokumen {$repack->doc_number} sudah berstatus VOID.");
        }

        $reason = trim((string) $request->input('void_reason'));
        $userName = auth()->user()->name ?? 'System';
        $todayStr = date('Y-m-d');
        $nowStamp = now()->format('d/m/Y H:i');
        $iccidEnabled = (bool) config('erp.enable_iccid', false);
        $voidTag = "[VOID oleh {$userName} - {$nowStamp}: {$reason}]";
        $updatedNotes = trim(($repack->notes ? $repack->notes . ' | ' : '') . $voidTag);

        if ($repack->doc_type === 'RPKOUT') {
            // Cek apakah RO sudah jadi RI aktif
            $hasActiveRi = DB::table('repacks')
                ->where('doc_type', 'RPKIN')
                ->where('ref_doc_number', $repack->doc_number)
                ->where('status', '!=', 'VOID')
                ->exists();

            if ($repack->status !== 'OPEN' || $hasActiveRi) {
                return redirect()->back()->with('error', "Dokumen RO {$repack->doc_number} sudah memiliki Repack In (RI) aktif. Silakan Void dokumen RI terlebih dahulu.");
            }

            DB::beginTransaction();
            try {
                $inputItems = DB::table('repack_items')
                    ->where('repack_id', $repack->id)
                    ->where('item_type', 'INPUT')
                    ->get();

                foreach ($inputItems as $item) {
                    $balRow = DB::table('stock_balances')
                        ->where('warehouse_id', $repack->warehouse_id)
                        ->where('product_id', $item->product_id)
                        ->first();

                    if ($balRow) {
                        $newQty = (int) $balRow->quantity + (int) $item->quantity;
                        DB::table('stock_balances')
                            ->where('id', $balRow->id)
                            ->update(['quantity' => $newQty, 'updated_at' => now()]);
                    } else {
                        $newQty = (int) $item->quantity;
                        DB::table('stock_balances')->insert([
                            'warehouse_id' => $repack->warehouse_id,
                            'product_id' => $item->product_id,
                            'quantity' => $newQty,
                            'reserved_quantity' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                        'date' => $todayStr,
                        'warehouse_id' => $repack->warehouse_id,
                        'product_id' => $item->product_id,
                        'doc_type' => 'VOID_RO',
                        'doc_number' => $repack->doc_number,
                        'mutation_type' => 'IN',
                        'quantity' => (int) $item->quantity,
                        'balance_after' => $newQty,
                        'notes' => "Void RO {$repack->doc_number} ({$reason}) oleh {$userName}",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }

                if ($iccidEnabled) {
                    DB::table('iccid_units')
                        ->where('last_doc_type', 'RPKOUT')
                        ->where('last_doc_number', $repack->doc_number)
                        ->update([
                            'status' => 'AVAILABLE',
                            'updated_at' => now(),
                        ]);
                }

                DB::table('repacks')->where('id', $repack->id)->update(\App\Services\AuditStamp::onUpdateTx('repacks', [
                    'status' => 'VOID',
                    'notes' => $updatedNotes,
                    'updated_at' => now(),
                ]));

                DB::commit();
                return redirect()->route('inventory.repack')->with('success', "Dokumen RO {$repack->doc_number} berhasil di-VOID! Seluruh stok bahan telah dikembalikan ke gudang.");
            } catch (\Throwable $e) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Gagal memproses Void RO: ' . $e->getMessage());
            }
        }

        if ($repack->doc_type === 'RPKIN') {
            DB::beginTransaction();
            try {
                $outputItems = DB::table('repack_items')
                    ->join('products', 'repack_items.product_id', '=', 'products.id')
                    ->where('repack_items.repack_id', $repack->id)
                    ->where('repack_items.item_type', 'OUTPUT')
                    ->select('repack_items.*', 'products.name as product_name')
                    ->get();

                // Validasi ketersediaan stok hasil repack sebelum ditarik balik
                foreach ($outputItems as $item) {
                    $balRow = DB::table('stock_balances')
                        ->where('warehouse_id', $repack->warehouse_id)
                        ->where('product_id', $item->product_id)
                        ->first();

                    $avail = $balRow ? ((int) $balRow->quantity - (int) ($balRow->reserved_quantity ?? 0)) : 0;
                    if ($avail < (int) $item->quantity) {
                        throw new \Exception("Stok {$item->product_name} di gudang tidak mencukupi untuk dibatalkan (Tersedia: {$avail}, Dibutuhkan: {$item->quantity}). Kemungkinan barang sudah terjual atau dipindahkan.");
                    }
                }

                foreach ($outputItems as $item) {
                    $balRow = DB::table('stock_balances')
                        ->where('warehouse_id', $repack->warehouse_id)
                        ->where('product_id', $item->product_id)
                        ->first();

                    $newQty = max(0, (int) $balRow->quantity - (int) $item->quantity);
                    DB::table('stock_balances')
                        ->where('id', $balRow->id)
                        ->update(['quantity' => $newQty, 'updated_at' => now()]);

                    DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                        'date' => $todayStr,
                        'warehouse_id' => $repack->warehouse_id,
                        'product_id' => $item->product_id,
                        'doc_type' => 'VOID_RI',
                        'doc_number' => $repack->doc_number,
                        'mutation_type' => 'OUT',
                        'quantity' => (int) $item->quantity,
                        'balance_after' => $newQty,
                        'notes' => "Void RI {$repack->doc_number} ({$reason}) oleh {$userName}",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }

                // Ubah status RI menjadi VOID
                DB::table('repacks')->where('id', $repack->id)->update(\App\Services\AuditStamp::onUpdateTx('repacks', [
                    'status' => 'VOID',
                    'notes' => $updatedNotes,
                    'updated_at' => now(),
                ]));

                // Buka kembali RO referensi menjadi OPEN agar bisa di-RI ulang atau di-Void RO
                if (!empty($repack->ref_doc_number)) {
                    $refRo = DB::table('repacks')
                        ->where('doc_type', 'RPKOUT')
                        ->where('doc_number', $repack->ref_doc_number)
                        ->first();

                    if ($refRo && $refRo->status !== 'VOID') {
                        DB::table('repacks')->where('id', $refRo->id)->update(\App\Services\AuditStamp::onUpdateTx('repacks', [
                            'status' => 'OPEN',
                            'updated_at' => now(),
                        ]));

                        if ($iccidEnabled) {
                            $origComp1 = DB::table('repack_items')
                                ->where('repack_id', $refRo->id)
                                ->where('item_type', 'INPUT')
                                ->orderBy('id', 'asc')
                                ->first();

                            if ($origComp1) {
                                DB::table('iccid_units')
                                    ->where('last_doc_type', 'RPKIN')
                                    ->where('last_doc_number', $repack->doc_number)
                                    ->update([
                                        'product_id' => $origComp1->product_id,
                                        'status' => 'RESERVED',
                                        'last_doc_type' => 'RPKOUT',
                                        'last_doc_number' => $refRo->doc_number,
                                        'updated_at' => now(),
                                    ]);
                            }
                        }
                    }
                }

                DB::commit();
                return redirect()->route('inventory.repack')->with('success', "Dokumen RI {$repack->doc_number} berhasil di-VOID! Stok produk jadi telah ditarik kembali dan dokumen RO {$repack->ref_doc_number} kembali berstatus OPEN.");
            } catch (\Throwable $e) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Gagal memproses Void RI: ' . $e->getMessage());
            }
        }

        return redirect()->back()->with('error', 'Jenis dokumen Repack tidak dikenali.');
    }
}

