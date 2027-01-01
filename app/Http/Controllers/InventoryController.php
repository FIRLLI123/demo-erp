<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    /**
     * Normalisasi parameter as_of_date (maksimal hari ini, default hari ini).
     *
     * @return array{0: string, 1: bool} [$asOfDate, $isHistorical]
     */
    private function resolveAsOfDate(Request $request): array
    {
        $today = now()->toDateString();
        $raw = trim((string) $request->input('as_of_date', ''));

        if ($raw === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return [$today, false];
        }

        if ($raw >= $today) {
            return [$today, false];
        }

        return [$raw, true];
    }

    /**
     * Rollback saldo stok saat ini ke posisi akhir tanggal $asOfDate (Cut-Off Date)
     * menggunakan agregasi mutasi setelah tanggal tersebut:
     *   qty_as_of = current_qty - SUM(IN > asOfDate) + SUM(OUT > asOfDate)
     */
    private function applyAsOfDateRollback($rows, string $asOfDate): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $deltas = TerritoryScope::applyWarehouseScope(DB::table('stock_mutations'), 'stock_mutations.warehouse_id')
            ->whereDate('stock_mutations.date', '>', $asOfDate)
            ->select(
                'stock_mutations.warehouse_id',
                'stock_mutations.product_id',
                DB::raw("SUM(CASE WHEN stock_mutations.mutation_type = 'IN' THEN stock_mutations.quantity ELSE -stock_mutations.quantity END) as net_delta_after")
            )
            ->groupBy('stock_mutations.warehouse_id', 'stock_mutations.product_id')
            ->get();

        $deltaMap = [];
        foreach ($deltas as $d) {
            $deltaMap[$d->warehouse_id . ':' . $d->product_id] = (int) $d->net_delta_after;
        }

        foreach ($rows as $row) {
            $key = $row->warehouse_id . ':' . $row->product_id;
            if (isset($deltaMap[$key])) {
                $row->quantity = max(0, (int) $row->quantity - $deltaMap[$key]);
            }
        }
    }

    public function index(Request $request)
    {
        [$asOfDate, $isHistoricalBalance] = $this->resolveAsOfDate($request);

        // 1. Stock Balances grouped by Warehouse with product details and tap info
        $stockBalances = TerritoryScope::applyWarehouseScope(DB::table('stock_balances'), 'stock_balances.warehouse_id')
            ->join('warehouses', 'stock_balances.warehouse_id', '=', 'warehouses.id')
            ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->join('products', 'stock_balances.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->select(
                'stock_balances.*',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'products.name as product_name',
                'products.sku',
                'products.type as product_type',
                'products.category_id',
                'product_categories.name as category_name',
                'product_categories.code as category_code',
                'products.tracking_method',
                'products.cost_price'
            )
            ->orderBy('warehouses.type')
            ->orderBy('warehouses.name')
            ->orderBy('products.name')
            ->get();

        if ($isHistoricalBalance) {
            $this->applyAsOfDateRollback($stockBalances, $asOfDate);
        }

        // 2. ICCID Units with warehouse & product info (hanya jika fitur aktif di env)
        $iccidEnabled = (bool) config('erp.enable_iccid', false);
        $iccids = $iccidEnabled
            ? TerritoryScope::applyWarehouseScope(DB::table('iccid_units'), 'iccid_units.warehouse_id')
                ->join('products', 'iccid_units.product_id', '=', 'products.id')
                ->leftJoin('warehouses', 'iccid_units.warehouse_id', '=', 'warehouses.id')
                ->select('iccid_units.*', 'products.name as product_name', 'products.sku', 'warehouses.name as warehouse_name')
                ->orderBy('iccid_units.id', 'desc')
                ->take(100)
                ->get()
            : collect([]);

        // 3. Stock Movements (SM)
        $movements = TerritoryScope::applyWarehouseScope(DB::table('stock_movements'), 'stock_movements.source_warehouse_id')
            ->join('warehouses as sw', 'stock_movements.source_warehouse_id', '=', 'sw.id')
            ->join('warehouses as dw', 'stock_movements.destination_warehouse_id', '=', 'dw.id')
            ->select('stock_movements.*', 'sw.name as source_wh', 'dw.name as dest_wh')
            ->orderBy('stock_movements.created_at', 'desc')
            ->get();

        // 4. Total Stock Mutations Ledger (data detail dimuat server-side via AJAX /inventory/mutations-data agar tidak terpotong limit 500)
        $totalMutationsCount = TerritoryScope::applyWarehouseScope(DB::table('stock_mutations'), 'stock_mutations.warehouse_id')->count();

        // 5. Master data untuk filter
        $warehouses = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')
                ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->where('warehouses.status', 'ACTIVE')
                ->select('warehouses.*', 'taps.name as tap_name'),
            'warehouses.id'
        )
            ->orderBy('warehouses.type')
            ->orderBy('warehouses.name')
            ->get();

        $taps = TerritoryScope::applyTapScope(DB::table('taps')->where('status', 'ACTIVE')->orderBy('name'), 'taps.id')->get();

        $productCategories = DB::table('product_categories')
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $products = DB::table('products')
            ->where('status', 'ACTIVE')
            ->select('id', 'sku', 'name')
            ->orderBy('name')
            ->get();

        return view('inventory.index', compact(
            'stockBalances', 
            'iccids', 
            'movements', 
            'totalMutationsCount',
            'warehouses',
            'taps',
            'productCategories',
            'products',
            'iccidEnabled',
            'asOfDate',
            'isHistoricalBalance'
        ));
    }

    /**
     * Helper bersama untuk menyusun query Buku Kartu Stok (Tab 2) beserta opsi Sembunyikan VOID
     * (1 paket pasangan GD+VOID_SO, RO/RI+VOID_RO/VOID_RI, SM+SM_REJECT/SM_CANCEL) + hitung ulang
     * Saldo Akhir secara dinamis via SQL window function agar saldo selalu nyambung 100%.
     */
    private function buildMutationsQuery(Request $request)
    {
        $mutationType = strtoupper(trim((string) $request->input('mutation_type', 'ALL')));
        $docType = strtoupper(trim((string) $request->input('doc_type', 'ALL')));
        $warehouseId = trim((string) $request->input('warehouse_id', 'ALL'));
        $productId = trim((string) $request->input('product_id', 'ALL'));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        $hideVoid = (string) $request->input('hide_void', '1') === '1';
        $sort = strtoupper(trim((string) $request->input('sort', 'ASC')));
        if (!in_array($sort, ['ASC', 'DESC'], true)) {
            $sort = 'ASC';
        }

        if ($startDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = '';
        }
        if ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = '';
        }

        $baseQuery = TerritoryScope::applyWarehouseScope(DB::table('stock_mutations'), 'stock_mutations.warehouse_id')
            ->join('warehouses', 'stock_mutations.warehouse_id', '=', 'warehouses.id')
            ->join('products', 'stock_mutations.product_id', '=', 'products.id');

        if ($warehouseId !== '' && $warehouseId !== 'ALL' && is_numeric($warehouseId)) {
            $baseQuery->where('stock_mutations.warehouse_id', (int) $warehouseId);
        }

        if ($productId !== '' && $productId !== 'ALL' && is_numeric($productId)) {
            $baseQuery->where('stock_mutations.product_id', (int) $productId);
        }

        // Batasi upper bound tanggal di baseQuery agar ringan tapi saldo awal sebelum start_date tetap terhitung akurat
        if ($endDate !== '') {
            $baseQuery->where('stock_mutations.date', '<=', $endDate);
        }

        if ($hideVoid) {
            // 1. Sembunyikan pasangan VOID_SO & GD-nya (GD yang sudah di-VOID telah terhapus dari goods_deliveries)
            $baseQuery->whereNotIn('stock_mutations.doc_type', ['VOID_SO', 'VOID_RO', 'VOID_RI', 'SM_REJECT', 'SM_CANCEL']);
            $baseQuery->where(function ($q) {
                $q->where('stock_mutations.doc_type', '!=', 'GD')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('goods_deliveries')
                            ->whereColumn('goods_deliveries.doc_number', 'stock_mutations.doc_number');
                    });
            });
            // 2. Sembunyikan RO/RI yang berstatus VOID
            $baseQuery->where(function ($q) {
                $q->whereNotIn('stock_mutations.doc_type', ['RO', 'RI', 'RPKOUT', 'RPKIN'])
                    ->orWhereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('repacks')
                            ->whereColumn('repacks.doc_number', 'stock_mutations.doc_number')
                            ->where('repacks.status', 'VOID');
                    });
            });
            // 3. Sembunyikan SM yang berstatus REJECTED / CANCELLED
            $baseQuery->where(function ($q) {
                $q->where('stock_mutations.doc_type', '!=', 'SM')
                    ->orWhereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('stock_movements')
                            ->whereColumn('stock_movements.doc_number', 'stock_mutations.doc_number')
                            ->whereIn('stock_movements.status', ['REJECTED', 'CANCELLED']);
                    });
            });

            $baseQuery->select(
                'stock_mutations.id',
                'stock_mutations.date',
                'stock_mutations.warehouse_id',
                'stock_mutations.product_id',
                'stock_mutations.doc_type',
                'stock_mutations.doc_number',
                'stock_mutations.mutation_type',
                'stock_mutations.quantity',
                DB::raw("SUM(CASE WHEN stock_mutations.mutation_type = 'IN' THEN stock_mutations.quantity ELSE -stock_mutations.quantity END) OVER (PARTITION BY stock_mutations.warehouse_id, stock_mutations.product_id ORDER BY stock_mutations.date ASC, stock_mutations.id ASC) as balance_after"),
                'stock_mutations.notes',
                'warehouses.name as warehouse_name',
                'warehouses.type as warehouse_type',
                'products.name as product_name',
                'products.sku'
            );
        } else {
            $baseQuery->select(
                'stock_mutations.id',
                'stock_mutations.date',
                'stock_mutations.warehouse_id',
                'stock_mutations.product_id',
                'stock_mutations.doc_type',
                'stock_mutations.doc_number',
                'stock_mutations.mutation_type',
                'stock_mutations.quantity',
                'stock_mutations.balance_after',
                'stock_mutations.notes',
                'warehouses.name as warehouse_name',
                'warehouses.type as warehouse_type',
                'products.name as product_name',
                'products.sku'
            );
        }

        // Bungkus dengan subquery agar filter tanggal / mutation_type / doc_type TIDAK merusak perhitungan running balance_after
        $query = DB::query()->fromSub($baseQuery, 'mut');

        if ($startDate !== '') {
            $query->where('mut.date', '>=', $startDate);
        }
        if ($endDate !== '') {
            $query->where('mut.date', '<=', $endDate);
        }

        if (in_array($mutationType, ['IN', 'OUT'], true)) {
            $query->where('mut.mutation_type', $mutationType);
        }

        if ($docType !== '' && $docType !== 'ALL') {
            if ($docType === 'RPKOUT') {
                $query->whereIn('mut.doc_type', ['RPKOUT', 'RO']);
            } elseif ($docType === 'RPKIN') {
                $query->whereIn('mut.doc_type', ['RPKIN', 'RI']);
            } else {
                $query->where('mut.doc_type', $docType);
            }
        }

        if ($sort === 'ASC') {
            $query->orderBy('mut.date', 'asc')->orderBy('mut.id', 'asc');
        } else {
            $query->orderBy('mut.date', 'desc')->orderBy('mut.id', 'desc');
        }

        return $query;
    }

    /**
     * Endpoint JSON Server-Side Filter & Pagination untuk Tab 2: Buku Kartu Stok (In - Out).
     */
    public function mutationsData(Request $request)
    {
        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 50;
        }

        $query = $this->buildMutationsQuery($request);

        $agg = (clone $query)->reorder()->select([])->selectRaw("
            COALESCE(SUM(CASE WHEN mut.mutation_type = 'IN' THEN mut.quantity ELSE 0 END), 0) as total_in,
            COALESCE(SUM(CASE WHEN mut.mutation_type = 'OUT' THEN mut.quantity ELSE 0 END), 0) as total_out
        ")->first();

        $totalIn = (int) ($agg->total_in ?? 0);
        $totalOut = (int) ($agg->total_out ?? 0);

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
            'summary' => [
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'net_qty' => $totalIn - $totalOut,
            ],
        ]);
    }

    /**
     * Export Excel (.xlsx) Buku Kartu Stok (In - Out) sesuai filter aktif di Tab 2 /inventory.
     */
    public function exportMutations(Request $request)
    {
        $rows = $this->buildMutationsQuery($request)->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku Kartu Stok');

        $headers = [
            'No',
            'Tanggal',
            'Gudang',
            'Tipe Gudang',
            'SKU',
            'Nama Produk',
            'Jenis Dok',
            'No. Dokumen',
            'Tipe Mutasi',
            'Qty',
            'Saldo Akhir',
            'Keterangan',
        ];

        $hideVoid = (string) $request->input('hide_void', '1') === '1';
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        $periodLabel = ($startDate !== '' || $endDate !== '')
            ? (($startDate ?: 'Awal') . ' s/d ' . ($endDate ?: 'Sekarang'))
            : 'Semua Tanggal';

        $sheet->setCellValue('A1', 'BUKU KARTU STOK (MUTASI IN - OUT) — PT WAHANA PUTRA YUDHA');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F172A');

        $filterInfo = 'Periode: ' . $periodLabel
            . ' | Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB'
            . ' | Mode VOID: ' . ($hideVoid ? 'Disembunyikan (Bersih)' : 'Ditampilkan')
            . ' | Total Baris: ' . number_format($rows->count(), 0, ',', '.');
        $sheet->setCellValue('A2', $filterInfo);
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');

        $headerRow = 4;
        foreach ($headers as $idx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $h);
        }
        $sheet->getStyle("A{$headerRow}:L{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        $rowNum = $headerRow + 1;
        $totalIn = 0;
        $totalOut = 0;

        foreach ($rows as $i => $m) {
            $isIn = strtoupper((string) $m->mutation_type) === 'IN';
            $qty = (int) $m->quantity;
            if ($isIn) {
                $totalIn += $qty;
            } else {
                $totalOut += $qty;
            }

            $sheet->setCellValue("A{$rowNum}", $i + 1);
            $sheet->setCellValue("B{$rowNum}", $m->date);
            $sheet->setCellValue("C{$rowNum}", $m->warehouse_name);
            $sheet->setCellValue("D{$rowNum}", $m->warehouse_type);
            $sheet->setCellValue("E{$rowNum}", $m->sku);
            $sheet->setCellValue("F{$rowNum}", $m->product_name);
            $sheet->setCellValue("G{$rowNum}", $m->doc_type);
            $sheet->setCellValue("H{$rowNum}", $m->doc_number);
            $sheet->setCellValue("I{$rowNum}", $isIn ? 'MASUK' : 'KELUAR');
            $sheet->setCellValue("J{$rowNum}", $isIn ? $qty : -$qty);
            $sheet->setCellValue("K{$rowNum}", (int) $m->balance_after);
            $sheet->setCellValue("L{$rowNum}", $m->notes ?: '-');

            $sheet->getStyle("J{$rowNum}")->getFont()->setBold(true)->getColor()->setRGB($isIn ? '047857' : 'E11D48');
            $sheet->getStyle("K{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("J{$rowNum}:K{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
            $rowNum++;
        }

        // Baris Ringkasan Total IN & OUT
        $sheet->setCellValue("A{$rowNum}", 'TOTAL MUTASI (FILTER AKTIF)');
        $sheet->mergeCells("A{$rowNum}:I{$rowNum}");
        $sheet->setCellValue("J{$rowNum}", $totalIn - $totalOut);
        $sheet->setCellValue("K{$rowNum}", '');
        $sheet->setCellValue("L{$rowNum}", 'Total IN: +' . number_format($totalIn, 0, ',', '.') . ' | Total OUT: -' . number_format($totalOut, 0, ',', '.'));
        $sheet->getStyle("A{$rowNum}:L{$rowNum}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
        ]);
        $sheet->getStyle("J{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Buku_Kartu_Stok_' . now()->format('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export Excel (.xlsx) Saldo Stok per Gudang sesuai filter aktif di halaman /inventory
     */
    public function exportBalances(Request $request)
    {
        [$asOfDate, $isHistorical] = $this->resolveAsOfDate($request);

        $whType = strtoupper(trim((string) $request->input('wh_type', 'ALL')));
        $warehouseId = trim((string) $request->input('warehouse_id', 'ALL'));
        $productType = trim((string) $request->input('product_type', 'ALL'));
        $hideZero = (string) $request->input('hide_zero', '1') === '1';
        $search = trim((string) $request->input('q', ''));

        $query = TerritoryScope::applyWarehouseScope(DB::table('stock_balances'), 'stock_balances.warehouse_id')
            ->join('warehouses', 'stock_balances.warehouse_id', '=', 'warehouses.id')
            ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->join('products', 'stock_balances.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->select(
                'stock_balances.warehouse_id',
                'stock_balances.product_id',
                'stock_balances.quantity',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'products.name as product_name',
                'products.sku',
                'products.type as product_type',
                'products.category_id',
                'product_categories.name as category_name',
                'product_categories.code as category_code',
                'products.cost_price'
            );

        if ($whType !== '' && $whType !== 'ALL') {
            $query->where('warehouses.type', $whType);
        }

        if ($warehouseId !== '' && $warehouseId !== 'ALL' && is_numeric($warehouseId)) {
            $query->where('stock_balances.warehouse_id', (int) $warehouseId);
        }

        // Saat mode Live, filter quantity > 0 bisa langsung di SQL;
        // saat mode Historis, filter quantity > 0 wajib dijalankan SETELAH rollback agar stok yang hari ini 0 tapi kemarin > 0 tidak hilang.
        if ($hideZero && !$isHistorical) {
            $query->where('stock_balances.quantity', '>', 0);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('warehouses.name', 'like', $like)
                    ->orWhere('warehouses.code', 'like', $like)
                    ->orWhere('products.name', 'like', $like)
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhere('taps.name', 'like', $like);
            });
        }

        $rows = $query
            ->orderBy('warehouses.type')
            ->orderBy('warehouses.name')
            ->orderBy('products.name')
            ->get();

        if ($isHistorical) {
            $this->applyAsOfDateRollback($rows, $asOfDate);
            if ($hideZero) {
                $rows = $rows->filter(fn ($r) => (int) ($r->quantity ?? 0) > 0)->values();
            }
        }

        // Filter kategori produk (sama persis dengan logic frontend termasuk fallback produk lama)
        if ($productType !== '' && $productType !== 'ALL') {
            if (str_starts_with($productType, 'CAT_')) {
                $catId = (int) str_replace('CAT_', '', $productType);
                $catMeta = DB::table('product_categories')->where('id', $catId)->first();
                $rows = $rows->filter(function ($item) use ($catId, $catMeta) {
                    if ($item->category_id !== null && $item->category_id !== '') {
                        return (int) $item->category_id === $catId;
                    }
                    if (!$catMeta) return false;
                    $pType = strtoupper(trim((string) ($item->product_type ?? '')));
                    $cCode = strtoupper(trim((string) ($catMeta->code ?? '')));
                    $cName = strtoupper(trim((string) ($catMeta->name ?? '')));
                    return ($cCode !== '' && $pType === $cCode)
                        || ($cCode !== '' && $pType !== '' && str_ends_with($cCode, '-' . $pType))
                        || ($cName !== '' && $pType !== '' && str_contains($cName, $pType));
                })->values();
            } else {
                $rows = $rows->filter(fn ($item) => (string) $item->product_type === $productType)->values();
            }
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Saldo Stok Gudang');

        // Judul & Info Filter
        $asOfFormatted = date('d/m/Y', strtotime($asOfDate));
        $titleSuffix = $isHistorical ? " (PER TANGGAL {$asOfFormatted})" : '';
        $sheet->setCellValue('A1', 'LAPORAN SALDO STOK PER GUDANG' . $titleSuffix . ' — PT WAHANA PUTRA YUDHA');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F172A');

        $filterNotes = [];
        $filterNotes[] = $isHistorical ? "Posisi Stok: Per {$asOfFormatted} (Historis)" : 'Posisi Stok: Hari Ini (Live)';
        if ($whType !== 'ALL') $filterNotes[] = "Tipe: {$whType}";
        if ($warehouseId !== 'ALL' && is_numeric($warehouseId)) {
            $whLabel = DB::table('warehouses')->where('id', (int) $warehouseId)->value('name');
            if ($whLabel) $filterNotes[] = "Gudang: {$whLabel}";
        }
        if ($search !== '') $filterNotes[] = "Cari: \"{$search}\"";
        $filterSummary = implode(' | ', $filterNotes);

        $sheet->setCellValue('A2', 'Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB   •   Filter: ' . $filterSummary);
        $sheet->mergeCells('A2:K2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('475569');

        // Header Kolom
        $headers = [
            'No',
            'Area TAP',
            'Kode Gudang',
            'Nama Gudang',
            'Tipe Gudang',
            'Kategori',
            'SKU Produk',
            'Nama Produk',
            'Stok Fisik (Pcs)',
            'Harga Modal (Rp)',
            'Nilai Persediaan (Rp)',
        ];
        $sheet->fromArray($headers, null, 'A4');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ];
        $sheet->getStyle('A4:K4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $rowNum = 5;
        $totalQty = 0;
        $totalVal = 0.0;

        foreach ($rows as $idx => $r) {
            $qty = (int) ($r->quantity ?? 0);
            $cost = (float) ($r->cost_price ?? 0);
            $val = $qty * $cost;
            $totalQty += $qty;
            $totalVal += $val;

            $sheet->fromArray([
                $idx + 1,
                (string) ($r->tap_name ?? '-'),
                (string) ($r->warehouse_code ?? '-'),
                (string) ($r->warehouse_name ?? '-'),
                (string) ($r->warehouse_type ?? '-'),
                (string) ($r->category_name ?: ($r->product_type ?: '-')),
                (string) ($r->sku ?? '-'),
                (string) ($r->product_name ?? '-'),
                $qty,
                $cost,
                $val,
            ], null, "A{$rowNum}");

            if ($idx % 2 === 1) {
                $sheet->getStyle("A{$rowNum}:K{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }
            $rowNum++;
        }

        // Baris Total
        $sheet->setCellValue("A{$rowNum}", 'TOTAL KESELURUHAN (' . count($rows) . ' BARIS)');
        $sheet->mergeCells("A{$rowNum}:H{$rowNum}");
        $sheet->setCellValue("I{$rowNum}", $totalQty);
        $sheet->setCellValue("J{$rowNum}", '');
        $sheet->setCellValue("K{$rowNum}", $totalVal);

        $sheet->getStyle("A{$rowNum}:K{$rowNum}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2E8F0'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
            ],
        ]);

        // Border & Format Angka
        if ($rowNum > 5) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("A5:K{$lastDataRow}")->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                ->getColor()->setRGB('E2E8F0');
            $sheet->getStyle("A5:A{$lastDataRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E5:E{$lastDataRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("I5:I{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("J5:K{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("I5:K{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A5');

        $filename = $isHistorical
            ? 'Saldo_Stok_Per_' . str_replace('-', '', $asOfDate) . '.xlsx'
            : 'Saldo_Stok_Gudang_' . now()->format('Ymd_Hi') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function repack()
    {
        return redirect()->route('inventory.repack');
    }

    public function quickSm(Request $request)
    {
        $mainWh = DB::table('warehouses')->where('type', 'MAIN')->first();
        $slsWh = DB::table('warehouses')->where('type', 'SALES')->first();
        $prod = DB::table('products')->where('tracking_method', 'QUANTITY')->first();

        DB::beginTransaction();
        try {
            $docNum = \App\Services\DocumentNumberService::generate('SM', 'stock_movements', ['warehouse_id' => $mainWh->id], date('Y-m-d'));
            $smId = DB::table('stock_movements')->insertGetId(\App\Services\AuditStamp::onCreateTx('stock_movements', [
                'doc_type' => 'SM',
                'doc_number' => $docNum,
                'source_warehouse_id' => $mainWh->id,
                'destination_warehouse_id' => $slsWh->id,
                'movement_date' => date('Y-m-d'),
                'status' => 'COMPLETED',
                'notes' => 'Alokasi stok kanvas harian ke sales motor',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            DB::table('stock_movement_items')->insert(\App\Services\AuditStamp::onCreateTx('stock_movement_items', [
                'stock_movement_id' => $smId,
                'product_id' => $prod->id,
                'quantity' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // Deduct source and add to destination
            DB::table('stock_balances')->where('warehouse_id', $mainWh->id)->where('product_id', $prod->id)->decrement('quantity', 50);
            DB::table('stock_balances')->where('warehouse_id', $slsWh->id)->where('product_id', $prod->id)->increment('quantity', 50);

            // Record in Stock Mutations Ledger (OUT from MAIN)
            $balMain = DB::table('stock_balances')->where('warehouse_id', $mainWh->id)->where('product_id', $prod->id)->value('quantity') ?? 0;
            DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                'date' => date('Y-m-d'),
                'warehouse_id' => $mainWh->id,
                'product_id' => $prod->id,
                'doc_type' => 'SM',
                'doc_number' => $docNum,
                'mutation_type' => 'OUT',
                'quantity' => 50,
                'balance_after' => $balMain,
                'notes' => "Mutasi keluar ke {$slsWh->name}",
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // Record in Stock Mutations Ledger (IN to SALES)
            $balSls = DB::table('stock_balances')->where('warehouse_id', $slsWh->id)->where('product_id', $prod->id)->value('quantity') ?? 0;
            DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                'date' => date('Y-m-d'),
                'warehouse_id' => $slsWh->id,
                'product_id' => $prod->id,
                'doc_type' => 'SM',
                'doc_number' => $docNum,
                'mutation_type' => 'IN',
                'quantity' => 50,
                'balance_after' => $balSls,
                'notes' => "Penerimaan mutasi dari {$mainWh->name}",
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'STOCK_MOVEMENT',
                "Mutasi Cepat {$docNum}: 50 pcs {$prod->name} dari {$mainWh->name} ke {$slsWh->name}.",
                $docNum,
                'INFO',
                null,
                ['produk' => $prod->name, 'qty' => 50, 'gudang_asal' => $mainWh->name, 'gudang_tujuan' => $slsWh->name]
            );

            return redirect()->back()->with('success', "Mutasi Stok [{$docNum}] berhasil! 50 pcs dipindahkan & kartu stok dicatat.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mutasi: ' . $e->getMessage());
        }
    }

    /**
     * Simpan Stock Adjustment Multi-Gudang sekaligus (hasil Paste Excel: SKU | QTY | GUDANG) dalam 1 TAP.
     * - Item/SKU sama pada gudang berbeda diperbolehkan.
     * - Dikelompokkan per gudang -> 1 nomor dokumen ADJ per gudang dalam 1 transaksi database atomik.
     */
    public function storeMultiWarehouseAdjustment(Request $request)
    {
        $request->validate([
            'tap_id' => 'required|exists:taps,id',
            'date' => 'required|date',
            'notes' => 'required|string|max:255',
            'entries' => 'required|array|min:1',
            'entries.*.warehouse_id' => 'required|exists:warehouses,id',
            'entries.*.product_id' => 'required|exists:products,id',
            'entries.*.type' => 'required|in:PLUS,MINUS',
            'entries.*.quantity' => 'required|integer|min:1',
        ]);

        $tapId = (int) $request->input('tap_id');
        $date = (string) $request->input('date');
        $notes = trim((string) $request->input('notes'));
        $entries = $request->input('entries', []);

        if (!TerritoryScope::canAccessTap($tapId)) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki wewenang pada TAP terpilih.');
        }

        // Validasi anti-duplikat pasangan (warehouse_id + product_id)
        $seenPairs = [];
        $groupedByWh = [];
        foreach ($entries as $row) {
            $whId = (int) $row['warehouse_id'];
            $pid = (int) $row['product_id'];
            $pairKey = "{$whId}:{$pid}";
            if (isset($seenPairs[$pairKey])) {
                return redirect()->back()->with('error', 'Terdapat duplikat SKU pada gudang yang sama. Harap gabungkan atau perbaiki terlebih dahulu.');
            }
            $seenPairs[$pairKey] = true;
            $groupedByWh[$whId][$pid] = [
                'warehouse_id' => $whId,
                'product_id' => $pid,
                'type' => strtoupper((string) $row['type']),
                'quantity' => (int) $row['quantity'],
            ];
        }

        $whIds = array_keys($groupedByWh);
        sort($whIds);

        $whMap = DB::table('warehouses')
            ->whereIn('id', $whIds)
            ->where('status', 'ACTIVE')
            ->get()
            ->keyBy('id');

        foreach ($whIds as $whId) {
            if (!isset($whMap[$whId])) {
                return redirect()->back()->with('error', "Gudang ID #{$whId} tidak valid atau non-aktif.");
            }
            if ((int) $whMap[$whId]->tap_id !== $tapId) {
                return redirect()->back()->with('error', "Gudang [{$whMap[$whId]->name}] tidak berada di TAP yang dipilih.");
            }
            if (!TerritoryScope::canAccessWarehouse($whId)) {
                return redirect()->back()->with('error', "Akses ditolak untuk gudang [{$whMap[$whId]->name}].");
            }
        }

        $allProdIds = collect($entries)->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->all();
        $prodMap = DB::table('products')->whereIn('id', $allProdIds)->get()->keyBy('id');

        DB::beginTransaction();
        try {
            $createdDocs = [];
            $totalItemsSaved = 0;
            $hasSaTables = \Illuminate\Support\Facades\Schema::hasTable('stock_adjustments')
                && \Illuminate\Support\Facades\Schema::hasTable('stock_adjustment_items');

            foreach ($whIds as $whId) {
                $wh = $whMap[$whId];
                $itemsForWh = $groupedByWh[$whId];
                ksort($itemsForWh); // urut product_id ASC agar bebas deadlock

                $docNumber = \App\Services\DocumentNumberService::generate(
                    'ADJ',
                    'stock_mutations',
                    ['warehouse_id' => $whId],
                    $date,
                    ['doc_type' => 'ADJ']
                );

                $whItemsBuffer = [];
                $whQtyIn = 0;
                $whQtyOut = 0;
                $nowWh = now();

                foreach ($itemsForWh as $pid => $it) {
                    $prod = $prodMap[$pid] ?? null;
                    $prodLabel = $prod ? "{$prod->name} ({$prod->sku})" : "Produk #{$pid}";
                    $qty = (int) $it['quantity'];
                    $type = $it['type'];

                    $balRow = DB::table('stock_balances')
                        ->where('warehouse_id', $whId)
                        ->where('product_id', $pid)
                        ->lockForUpdate()
                        ->first();

                    $currStock = $balRow ? (int) $balRow->quantity : 0;

                    if ($type === 'MINUS' && $currStock < $qty) {
                        throw new \Exception("Stok {$prodLabel} di {$wh->name} tidak mencukupi (Tersedia: {$currStock}, Pengurangan: {$qty}).");
                    }

                    if ($type === 'PLUS') {
                        $newBalance = $currStock + $qty;
                        if ($balRow) {
                            DB::table('stock_balances')
                                ->where('id', $balRow->id)
                                ->update(['quantity' => $newBalance, 'updated_at' => $nowWh]);
                        } else {
                            DB::table('stock_balances')->insert([
                                'warehouse_id' => $whId,
                                'product_id' => $pid,
                                'quantity' => $newBalance,
                                'reserved_quantity' => 0,
                                'created_at' => $nowWh,
                                'updated_at' => $nowWh,
                            ]);
                        }
                        $mutType = 'IN';
                        $mutNote = "[Penyesuaian Fisik +] {$notes}";
                        $whQtyIn += $qty;
                    } else {
                        $newBalance = $currStock - $qty;
                        DB::table('stock_balances')
                            ->where('id', $balRow->id)
                            ->update(['quantity' => $newBalance, 'updated_at' => $nowWh]);
                        $mutType = 'OUT';
                        $mutNote = "[Penyesuaian Fisik -] {$notes}";
                        $whQtyOut += $qty;
                    }

                    DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                        'date' => $date,
                        'warehouse_id' => $whId,
                        'product_id' => $pid,
                        'doc_type' => 'ADJ',
                        'doc_number' => $docNumber,
                        'mutation_type' => $mutType,
                        'quantity' => $qty,
                        'balance_after' => $newBalance,
                        'notes' => $mutNote,
                        'created_at' => $nowWh,
                        'updated_at' => $nowWh,
                    ]));

                    $whItemsBuffer[] = [
                        'warehouse_id' => $whId,
                        'product_id' => $pid,
                        'mutation_type' => $mutType,
                        'quantity' => $qty,
                        'balance_before' => $currStock,
                        'balance_after' => $newBalance,
                        'notes' => $mutNote,
                        'created_at' => $nowWh,
                        'updated_at' => $nowWh,
                    ];

                    $totalItemsSaved++;
                }

                // Simpan 1 dokumen Header + Detail SA per gudang
                if ($hasSaTables && !empty($whItemsBuffer)) {
                    $adjTypeHeader = ($whQtyIn > 0 && $whQtyOut > 0) ? 'MIXED' : ($whQtyOut > 0 ? 'MINUS' : 'PLUS');
                    $saHeaderId = DB::table('stock_adjustments')->insertGetId(\App\Services\AuditStamp::onCreateTx('stock_adjustments', [
                        'doc_type' => 'ADJ',
                        'doc_number' => $docNumber,
                        'adjustment_date' => $date,
                        'warehouse_id' => $whId,
                        'adjustment_type' => $adjTypeHeader,
                        'description' => $notes,
                        'total_items' => count($whItemsBuffer),
                        'total_qty_in' => $whQtyIn,
                        'total_qty_out' => $whQtyOut,
                        'status' => 'POSTED',
                        'created_at' => $nowWh,
                        'updated_at' => $nowWh,
                    ]));

                    foreach ($whItemsBuffer as &$bufRow) {
                        $bufRow['stock_adjustment_id'] = $saHeaderId;
                    }
                    unset($bufRow);
                    DB::table('stock_adjustment_items')->insert($whItemsBuffer);
                }

                $createdDocs[] = $docNumber;
            }

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'STOCK_ADJUSTMENT',
                "Stock Adjustment Multi-Gudang: " . count($createdDocs) . " gudang, {$totalItemsSaved} baris penyesuaian (" . implode(', ', array_slice($createdDocs, 0, 5)) . (count($createdDocs) > 5 ? ', ...' : '') . "). Alasan: {$notes}",
                $createdDocs[0] ?? null,
                'WARNING',
                null,
                [
                    'jumlah_gudang' => count($createdDocs),
                    'total_baris' => $totalItemsSaved,
                    'alasan' => $notes,
                ]
            );

            return redirect()->route('inventory.adjustment')->with(
                'success',
                "Penyesuaian Multi-Gudang berhasil! {$totalItemsSaved} item pada " . count($createdDocs) . " gudang resmi disimpan (" . implode(', ', array_slice($createdDocs, 0, 4)) . (count($createdDocs) > 4 ? ' +' . (count($createdDocs) - 4) . ' dok' : '') . ")."
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan penyesuaian multi-gudang: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Stock Adjustment (+/-)
     */
    public function adjustment(Request $request)
    {
        $query = DB::table('stock_mutations')
            ->join('warehouses', 'stock_mutations.warehouse_id', '=', 'warehouses.id')
            ->join('products', 'stock_mutations.product_id', '=', 'products.id')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
            ->where('stock_mutations.doc_type', 'ADJ')
            ->select(
                'stock_mutations.*',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'clusters.name as cluster_name',
                'products.name as product_name',
                'products.sku',
                'products.type as product_type'
            )
            ->orderByDesc('stock_mutations.id');

        TerritoryScope::applyWarehouseScope($query, 'stock_mutations.warehouse_id');

        $adjustments = $query->get();

        $whQuery = DB::table('warehouses')
            ->where('status', 'ACTIVE')
            ->orderBy('type')
            ->orderBy('name');
        TerritoryScope::applyWarehouseScope($whQuery, 'id');
        $warehouses = $whQuery->get();

        $products = DB::table('products')
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $balancesQuery = DB::table('stock_balances')
            ->select('warehouse_id', 'product_id', 'quantity');
        TerritoryScope::applyWarehouseScope($balancesQuery, 'warehouse_id');
        $balances = $balancesQuery->get();

        $tapsQuery = DB::table('taps')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->where('taps.status', 'ACTIVE')
            ->select('taps.id', 'taps.code', 'taps.name', 'taps.cluster_id', 'clusters.name as cluster_name')
            ->orderBy('taps.name');
        TerritoryScope::applyTapScope($tapsQuery, 'taps.id');
        $taps = $tapsQuery->get();

        $totalAdj = $adjustments->count();
        $totalPlus = $adjustments->where('mutation_type', 'IN')->sum('quantity');
        $totalMinus = $adjustments->where('mutation_type', 'OUT')->sum('quantity');
        $totalWarehouseAffected = $adjustments->pluck('warehouse_id')->unique()->count();

        // Dokumen SA (Header & Detail) dari tabel stock_adjustments
        $saDocuments = collect();
        $saItemsByDoc = [];
        $hasSaTables = \Illuminate\Support\Facades\Schema::hasTable('stock_adjustments')
            && \Illuminate\Support\Facades\Schema::hasTable('stock_adjustment_items');

        if ($hasSaTables) {
            $docQuery = DB::table('stock_adjustments')
                ->join('warehouses', 'stock_adjustments.warehouse_id', '=', 'warehouses.id')
                ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->select(
                    'stock_adjustments.*',
                    'warehouses.name as warehouse_name',
                    'warehouses.code as warehouse_code',
                    'warehouses.type as warehouse_type',
                    'taps.name as tap_name',
                    'clusters.name as cluster_name'
                )
                ->orderByDesc('stock_adjustments.id');

            TerritoryScope::applyWarehouseScope($docQuery, 'stock_adjustments.warehouse_id');
            $saDocuments = $docQuery->limit(500)->get();

            $docIds = $saDocuments->pluck('id')->all();
            if (!empty($docIds)) {
                $itemRows = DB::table('stock_adjustment_items')
                    ->join('products', 'stock_adjustment_items.product_id', '=', 'products.id')
                    ->whereIn('stock_adjustment_items.stock_adjustment_id', $docIds)
                    ->select(
                        'stock_adjustment_items.*',
                        'products.sku',
                        'products.name as product_name',
                        'products.uom'
                    )
                    ->orderBy('stock_adjustment_items.id')
                    ->get();

                foreach ($itemRows as $ir) {
                    $saItemsByDoc[$ir->stock_adjustment_id][] = $ir;
                }
            }
        }

        return view('inventory.adjustment', compact(
            'adjustments',
            'saDocuments',
            'saItemsByDoc',
            'hasSaTables',
            'warehouses',
            'taps',
            'products',
            'balances',
            'totalAdj',
            'totalPlus',
            'totalMinus',
            'totalWarehouseAffected'
        ));
    }

    /**
     * Proses Simpan Stock Adjustment (+/-) Multi-Item dengan Update Stok Realtime
     */
    public function storeAdjustment(Request $request)
    {
        // Mendukung input multi-item (items[]) maupun fallback single-item
        $isBatch = $request->has('items') && is_array($request->input('items'));

        if ($isBatch) {
            $request->validate([
                'warehouse_id' => 'required|exists:warehouses,id',
                'date' => 'nullable|date',
                'notes' => 'required|string|max:255',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.adjustment_type' => 'required|in:PLUS,MINUS',
                'items.*.quantity' => 'required|integer|min:1',
            ], [
                'items.required' => 'Isi minimal 1 produk yang ingin disesuaikan stoknya.',
                'items.min' => 'Isi minimal 1 produk yang ingin disesuaikan stoknya.',
            ]);
            $rawItems = $request->input('items', []);
        } else {
            $request->validate([
                'warehouse_id' => 'required|exists:warehouses,id',
                'date' => 'nullable|date',
                'product_id' => 'required|exists:products,id',
                'adjustment_type' => 'required|in:PLUS,MINUS',
                'quantity' => 'required|integer|min:1',
                'notes' => 'required|string|max:255',
            ]);
            $rawItems = [[
                'product_id' => $request->input('product_id'),
                'adjustment_type' => $request->input('adjustment_type'),
                'quantity' => $request->input('quantity'),
            ]];
        }

        $warehouseId = (int) $request->input('warehouse_id');
        $adjDate = $request->input('date') ?: date('Y-m-d');
        $notes = trim((string) $request->input('notes'));

        // Validasi hak akses wilayah user terhadap gudang
        if (!TerritoryScope::canAccessWarehouse($warehouseId)) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki wewenang untuk gudang ini.');
        }

        // Bersihkan & pastikan tidak ada product_id ganda
        $normalizedItems = [];
        foreach ($rawItems as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            $type = strtoupper((string) ($row['adjustment_type'] ?? 'PLUS'));
            if ($pid <= 0 || $qty <= 0 || !in_array($type, ['PLUS', 'MINUS'], true)) {
                continue;
            }
            $normalizedItems[$pid] = [
                'product_id' => $pid,
                'adjustment_type' => $type,
                'quantity' => $qty,
            ];
        }

        if (empty($normalizedItems)) {
            return redirect()->back()->with('error', 'Minimal 1 produk harus memiliki qty penyesuaian lebih dari 0.');
        }

        $productNames = DB::table('products')
            ->whereIn('id', array_keys($normalizedItems))
            ->pluck('name', 'id');

        DB::beginTransaction();
        try {
            $docNum = \App\Services\DocumentNumberService::generate(
                'ADJ',
                'stock_mutations',
                ['warehouse_id' => $warehouseId],
                $adjDate,
                ['doc_type' => 'ADJ']
            );

            $totalItems = 0;
            $totalPlusQty = 0;
            $totalMinusQty = 0;
            $hasMinus = false;
            $now = now();
            $saItemsBuffer = [];

            foreach ($normalizedItems as $item) {
                $productId = $item['product_id'];
                $type = $item['adjustment_type'];
                $qty = $item['quantity'];
                $prodName = $productNames[$productId] ?? "Produk #{$productId}";

                $balance = DB::table('stock_balances')
                    ->where('warehouse_id', $warehouseId)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                $currentStock = $balance ? (int) $balance->quantity : 0;

                if ($type === 'MINUS' && $currentStock < $qty) {
                    throw new \Exception("Stok '{$prodName}' tidak mencukupi (Stok saat ini: {$currentStock} pcs, dikurangi: {$qty} pcs).");
                }

                if (!$balance) {
                    DB::table('stock_balances')->insert([
                        'warehouse_id' => $warehouseId,
                        'product_id' => $productId,
                        'quantity' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                if ($type === 'PLUS') {
                    DB::table('stock_balances')
                        ->where('warehouse_id', $warehouseId)
                        ->where('product_id', $productId)
                        ->increment('quantity', $qty);
                    $mutationType = 'IN';
                    $balanceAfter = $currentStock + $qty;
                    $totalPlusQty += $qty;
                } else {
                    DB::table('stock_balances')
                        ->where('warehouse_id', $warehouseId)
                        ->where('product_id', $productId)
                        ->decrement('quantity', $qty);
                    $mutationType = 'OUT';
                    $balanceAfter = $currentStock - $qty;
                    $totalMinusQty += $qty;
                    $hasMinus = true;
                }

                $mutNote = "[Penyesuaian Fisik " . ($type === 'PLUS' ? '+' : '-') . "] {$notes}";

                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $adjDate,
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'doc_type' => 'ADJ',
                    'doc_number' => $docNum,
                    'mutation_type' => $mutationType,
                    'quantity' => $qty,
                    'balance_after' => $balanceAfter,
                    'notes' => $mutNote,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));

                $saItemsBuffer[] = [
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'mutation_type' => $mutationType,
                    'quantity' => $qty,
                    'balance_before' => $currentStock,
                    'balance_after' => $balanceAfter,
                    'notes' => $mutNote,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $totalItems++;
            }

            // Simpan Header & Detail Dokumen SA
            if (
                \Illuminate\Support\Facades\Schema::hasTable('stock_adjustments')
                && \Illuminate\Support\Facades\Schema::hasTable('stock_adjustment_items')
                && !empty($saItemsBuffer)
            ) {
                $adjTypeHeader = ($totalPlusQty > 0 && $totalMinusQty > 0) ? 'MIXED' : ($totalMinusQty > 0 ? 'MINUS' : 'PLUS');
                $saHeaderId = DB::table('stock_adjustments')->insertGetId(\App\Services\AuditStamp::onCreateTx('stock_adjustments', [
                    'doc_type' => 'ADJ',
                    'doc_number' => $docNum,
                    'adjustment_date' => $adjDate,
                    'warehouse_id' => $warehouseId,
                    'adjustment_type' => $adjTypeHeader,
                    'description' => $notes,
                    'total_items' => $totalItems,
                    'total_qty_in' => $totalPlusQty,
                    'total_qty_out' => $totalMinusQty,
                    'status' => 'POSTED',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));

                foreach ($saItemsBuffer as &$bufRow) {
                    $bufRow['stock_adjustment_id'] = $saHeaderId;
                }
                unset($bufRow);
                DB::table('stock_adjustment_items')->insert($saItemsBuffer);
            }

            // Catat ke Audit Log jika tabel ada
            if (\Illuminate\Support\Facades\Schema::hasTable('activity_logs')) {
                $wh = DB::table('warehouses')->where('id', $warehouseId)->first();
                $authUser = auth()->user();

                DB::table('activity_logs')->insert([
                    'user_id' => $authUser ? $authUser->id : 1,
                    'user_name' => $authUser ? $authUser->name : 'Supervisor Logistik / Admin',
                    'user_role' => $authUser && $authUser->role ? $authUser->role->name : 'Warehouse Supervisor',
                    'action' => $hasMinus ? 'STOCK_ADJUSTMENT_DEDUCT' : 'STOCK_ADJUSTMENT_ADD',
                    'module' => 'INVENTORY',
                    'doc_number' => $docNum,
                    'severity' => $hasMinus ? 'WARNING' : 'INFO',
                    'description' => "Penyesuaian stok {$totalItems} produk di " . ($wh->name ?? 'Gudang') . " (+{$totalPlusQty} pcs / -{$totalMinusQty} pcs). Alasan: {$notes}",
                    'ip_address' => $request->ip() ?? '127.0.0.1',
                    'user_agent' => $request->userAgent() ?? 'System Desktop',
                    'created_at' => $now,
                ]);
            }

            DB::commit();
            $summaryParts = [];
            if ($totalPlusQty > 0) $summaryParts[] = "+{$totalPlusQty} pcs";
            if ($totalMinusQty > 0) $summaryParts[] = "-{$totalMinusQty} pcs";
            $summaryText = implode(' / ', $summaryParts);

            return redirect()->route('inventory.adjustment')->with(
                'success',
                "Penyesuaian stok fisik berhasil disimpan untuk {$totalItems} produk ({$summaryText}). Dokumen: {$docNum}."
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', "Gagal menyimpan penyesuaian: " . $e->getMessage());
        }
    }

    /**
     * Unduh Excel (.xlsx) Referensi Daftar SKU Produk per Cluster + Contoh Format Paste SA
     */
    public function downloadAdjustmentSkuReference(Request $request)
    {
        $scope = TerritoryScope::for();
        $clusterIds = $scope['cluster_ids'] ?? [];
        $hasClusterCol = \Illuminate\Support\Facades\Schema::hasColumn('products', 'cluster_id');

        $productsQuery = DB::table('products')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->leftJoin('clusters', 'products.cluster_id', '=', 'clusters.id')
            ->where('products.status', 'ACTIVE');

        if ($hasClusterCol && !$scope['is_full_access'] && !empty($clusterIds)) {
            $productsQuery->where(function ($q) use ($clusterIds) {
                $q->whereIn('products.cluster_id', $clusterIds)
                  ->orWhereNull('products.cluster_id');
            });
        } elseif ($hasClusterCol && !empty($scope['active_cluster_id'])) {
            $activeCid = (int) $scope['active_cluster_id'];
            $productsQuery->where(function ($q) use ($activeCid) {
                $q->where('products.cluster_id', $activeCid)
                  ->orWhereNull('products.cluster_id');
            });
        }

        $products = $productsQuery
            ->select(
                'products.id',
                'products.sku',
                'products.name',
                'products.uom',
                'products.type',
                'product_categories.name as category_name',
                'clusters.name as cluster_name'
            )
            ->orderBy('products.sku')
            ->get();

        // Hitung total stok produk pada gudang-gudang di cluster aktif
        $stockQuery = DB::table('stock_balances')
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_id');
        TerritoryScope::applyWarehouseScope($stockQuery, 'warehouse_id');
        $stockByProduct = $stockQuery->pluck('total_qty', 'product_id');

        $clusterLabel = 'Semua Cluster';
        if (!empty($scope['active_cluster_id'])) {
            $clusterLabel = DB::table('clusters')->where('id', (int) $scope['active_cluster_id'])->value('name') ?: $clusterLabel;
        } elseif (!empty($clusterIds)) {
            $names = DB::table('clusters')->whereIn('id', $clusterIds)->pluck('name')->all();
            if (!empty($names)) {
                $clusterLabel = implode(', ', $names);
            }
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // ===== SHEET 1: DAFTAR SKU PRODUK (PER CLUSTER) =====
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Daftar SKU Produk');

        $sheet1->setCellValue('A1', 'DAFTAR SKU PRODUK AKTIF — ' . strtoupper($clusterLabel));
        $sheet1->mergeCells('A1:F1');
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('0F172A');

        $sheet1->setCellValue('A2', 'Gunakan kolom SKU persis seperti di bawah ini untuk Copy-Paste ke form Stock Adjustment. Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB');
        $sheet1->mergeCells('A2:F2');
        $sheet1->getStyle('A2')->getFont()->setItalic(true)->setSize(9.5)->getColor()->setRGB('475569');

        $sheet1->fromArray(['SKU (WAJIB PERSIS)', 'NAMA PRODUK', 'KATEGORI', 'SATUAN', 'CLUSTER', 'TOTAL STOK CLUSTER'], null, 'A4');
        $sheet1->getStyle('A4:F4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet1->getRowDimension(4)->setRowHeight(22);

        $r = 5;
        foreach ($products as $idx => $p) {
            $qtyCluster = (int) ($stockByProduct[$p->id] ?? 0);
            $sheet1->fromArray([
                (string) $p->sku,
                (string) $p->name,
                (string) ($p->category_name ?: ($p->type ?: '-')),
                (string) ($p->uom ?: 'PCS'),
                (string) ($p->cluster_name ?: 'Global'),
                $qtyCluster,
            ], null, "A{$r}");

            if ($idx % 2 === 1) {
                $sheet1->getStyle("A{$r}:F{$r}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }
            $r++;
        }

        if ($r > 5) {
            $last = $r - 1;
            $sheet1->getStyle("F5:F{$last}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("F5:F{$last}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            $sheet1->getStyle("A4:F{$last}")->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                ->getColor()->setRGB('E2E8F0');
        }
        foreach (range('A', 'F') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet1->freezePane('A5');

        // ===== SHEET 2: CONTOH FORMAT PASTE SA =====
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Contoh Format Paste');

        $sheet2->setCellValue('A1', 'CONTOH FORMAT COPY-PASTE KE STOCK ADJUSTMENT (BLOK LALU CTRL+C -> CTRL+V)');
        $sheet2->mergeCells('A1:D1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');

        $sheet2->setCellValue('A3', 'FORMAT 2 KOLOM (Otomatis: angka positif = + Tambah, angka negatif = - Kurang)');
        $sheet2->getStyle('A3')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('047857');
        $sheet2->fromArray(['SKU', 'QTY'], null, 'A4');
        $sheet2->getStyle('A4:B4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
        ]);
        $sampleSku1 = $products->first()->sku ?? 'CONTOH-SKU-001';
        $sampleSku2 = $products->skip(1)->first()->sku ?? 'CONTOH-SKU-002';
        $sheet2->fromArray([$sampleSku1, 50], null, 'A5');
        $sheet2->fromArray([$sampleSku2, -10], null, 'A6');

        $sheet2->setCellValue('A9', 'FORMAT 3 KOLOM (Opsional: isi kolom TIPE dengan + / - / PLUS / MINUS)');
        $sheet2->getStyle('A9')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('4338CA');
        $sheet2->fromArray(['SKU', 'TIPE', 'QTY'], null, 'A10');
        $sheet2->getStyle('A10:C10')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
        ]);
        $sheet2->fromArray([$sampleSku1, '+', 50], null, 'A11');
        $sheet2->fromArray([$sampleSku2, '-', 10], null, 'A12');

        foreach (range('A', 'D') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $safeCluster = preg_replace('/[^A-Za-z0-9_-]+/', '_', $clusterLabel);
        $filename = "Daftar_SKU_SA_{$safeCluster}_" . now()->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Halaman Dedicated Inspeksi Detail Nomor Serial ICCID per Produk & Gudang
     */
    public function iccids(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');
        $productId = $request->get('product_id');
        $status = $request->get('status', 'ALL');
        $search = $request->get('q');

        $query = DB::table('iccid_units')
            ->join('products', 'iccid_units.product_id', '=', 'products.id')
            ->leftJoin('warehouses', 'iccid_units.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->leftJoin('customers', 'iccid_units.customer_id', '=', 'customers.id')
            ->select(
                'iccid_units.*',
                'products.name as product_name',
                'products.sku',
                'products.type as product_type',
                'products.tracking_method',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'customers.name as customer_name'
            );

        if ($warehouseId && $warehouseId !== 'ALL') {
            $query->where('iccid_units.warehouse_id', $warehouseId);
        }
        if ($productId && $productId !== 'ALL') {
            $query->where('iccid_units.product_id', $productId);
        }
        if ($status && $status !== 'ALL') {
            $query->where('iccid_units.status', $status);
        }
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('iccid_units.iccid_number', 'like', "%{$search}%")
                  ->orWhere('iccid_units.last_doc_number', 'like', "%{$search}%");
            });
        }

        $iccids = $query->orderByDesc('iccid_units.id')->paginate(50)->withQueryString();

        // Info Konteks Produk & Gudang jika difilter
        $currentWarehouse = null;
        $currentProduct = null;
        $stockBalance = null;
        $serialRange = null;

        if ($warehouseId && $warehouseId !== 'ALL') {
            $currentWarehouse = DB::table('warehouses')
                ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->where('warehouses.id', $warehouseId)
                ->select('warehouses.*', 'taps.name as tap_name')
                ->first();
        }

        if ($productId && $productId !== 'ALL') {
            $currentProduct = DB::table('products')->where('id', $productId)->first();
        }

        if ($currentWarehouse && $currentProduct) {
            $stockBalance = DB::table('stock_balances')
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->first();

            $minSerial = DB::table('iccid_units')
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->min('iccid_number');

            $maxSerial = DB::table('iccid_units')
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->max('iccid_number');

            if ($minSerial && $maxSerial) {
                $serialRange = (object) [
                    'min' => $minSerial,
                    'max' => $maxSerial
                ];
            }
        }

        // Master Data untuk Filter Dropdown
        $warehouses = DB::table('warehouses')
            ->where('status', 'ACTIVE')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $products = DB::table('products')
            ->where('tracking_method', 'ICCID')
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        // KPI Ringkasan
        $kpiBaseQuery = DB::table('iccid_units');
        if ($warehouseId && $warehouseId !== 'ALL') {
            $kpiBaseQuery->where('warehouse_id', $warehouseId);
        }
        if ($productId && $productId !== 'ALL') {
            $kpiBaseQuery->where('product_id', $productId);
        }

        $kpi = [
            'total_units' => (clone $kpiBaseQuery)->count(),
            'available' => (clone $kpiBaseQuery)->where('status', 'AVAILABLE')->count(),
            'reserved' => (clone $kpiBaseQuery)->where('status', 'RESERVED')->count(),
            'sold' => (clone $kpiBaseQuery)->where('status', 'SOLD')->count(),
        ];

        return view('inventory.iccids', compact(
            'iccids',
            'warehouses',
            'products',
            'currentWarehouse',
            'currentProduct',
            'stockBalance',
            'serialRange',
            'kpi',
            'warehouseId',
            'productId',
            'status',
            'search'
        ));
    }

    /**
     * Void Dokumen Stock Adjustment (Header & Detail) dengan pembalikan saldo aman (anti-minus)
     */
    public function voidAdjustment(Request $request, int $id)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('stock_adjustments')) {
            return redirect()->back()->with('error', 'Tabel stock_adjustments belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        }

        $request->validate([
            'void_reason' => 'required|string|max:500',
        ], [
            'void_reason.required' => 'Alasan pembatalan (VOID) wajib diisi.',
        ]);

        $header = DB::table('stock_adjustments')->where('id', $id)->first();
        if (!$header) {
            return redirect()->back()->with('error', 'Dokumen Stock Adjustment tidak ditemukan.');
        }

        if (!TerritoryScope::canAccessWarehouse((int) $header->warehouse_id)) {
            return redirect()->back()->with('error', 'Akses ditolak: Dokumen SA berada di luar wilayah gudang Anda.');
        }

        if (strtoupper((string) $header->status) === 'VOID') {
            return redirect()->back()->with('error', "Dokumen {$header->doc_number} sudah berstatus VOID sebelumnya.");
        }

        $items = DB::table('stock_adjustment_items')
            ->join('products', 'stock_adjustment_items.product_id', '=', 'products.id')
            ->where('stock_adjustment_items.stock_adjustment_id', $id)
            ->select('stock_adjustment_items.*', 'products.name as product_name', 'products.sku')
            ->orderBy('stock_adjustment_items.product_id')
            ->get();

        if ($items->isEmpty()) {
            return redirect()->back()->with('error', "Dokumen {$header->doc_number} tidak memiliki detail item untuk dibatalkan.");
        }

        $voidReason = trim((string) $request->input('void_reason'));
        $authUser = auth()->user();
        $actorName = $authUser ? (string) $authUser->name : 'Admin';
        $whName = (string) (DB::table('warehouses')->where('id', (int) $header->warehouse_id)->value('name') ?: "Gudang #{$header->warehouse_id}");
        $todayStr = date('Y-m-d');
        $now = now();

        DB::beginTransaction();
        try {
            // Re-lock header agar tidak double-void secara bersamaan
            $lockedHeader = DB::table('stock_adjustments')->where('id', $id)->lockForUpdate()->first();
            if (!$lockedHeader || strtoupper((string) $lockedHeader->status) === 'VOID') {
                throw new \Exception("Dokumen {$header->doc_number} sudah berstatus VOID.");
            }

            foreach ($items as $it) {
                $whId = (int) $it->warehouse_id;
                $pid = (int) $it->product_id;
                $qty = (int) $it->quantity;
                $origMut = strtoupper((string) $it->mutation_type); // IN atau OUT

                $balRow = DB::table('stock_balances')
                    ->where('warehouse_id', $whId)
                    ->where('product_id', $pid)
                    ->lockForUpdate()
                    ->first();

                $currStock = $balRow ? (int) $balRow->quantity : 0;

                if ($origMut === 'IN') {
                    // SA aslinya menambah stok -> Void harus mengurangi stok kembali (cek anti-minus!)
                    if ($currStock < $qty) {
                        throw new \Exception(
                            "Gagal VOID {$header->doc_number}: Stok '{$it->product_name}' ({$it->sku}) di {$whName} saat ini hanya {$currStock} pcs, sedangkan yang mau dibatalkan {$qty} pcs (sebagian stok sudah terpakai/keluar)."
                        );
                    }
                    $newBal = $currStock - $qty;
                    DB::table('stock_balances')->where('id', $balRow->id)->update([
                        'quantity' => $newBal,
                        'updated_at' => $now,
                    ]);
                    $revMutType = 'OUT';
                } else {
                    // SA aslinya mengurangi stok -> Void mengembalikan stok (+)
                    $newBal = $currStock + $qty;
                    if ($balRow) {
                        DB::table('stock_balances')->where('id', $balRow->id)->update([
                            'quantity' => $newBal,
                            'updated_at' => $now,
                        ]);
                    } else {
                        DB::table('stock_balances')->insert([
                            'warehouse_id' => $whId,
                            'product_id' => $pid,
                            'quantity' => $newBal,
                            'reserved_quantity' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                    $revMutType = 'IN';
                }

                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $todayStr,
                    'warehouse_id' => $whId,
                    'product_id' => $pid,
                    'doc_type' => 'VOID_ADJ',
                    'doc_number' => $header->doc_number,
                    'mutation_type' => $revMutType,
                    'quantity' => $qty,
                    'balance_after' => $newBal,
                    'notes' => "[VOID SA {$header->doc_number}] {$voidReason}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            DB::table('stock_adjustments')->where('id', $id)->update(\App\Services\AuditStamp::onUpdateTx('stock_adjustments', [
                'status' => 'VOID',
                'void_reason' => $voidReason,
                'voided_by' => $actorName,
                'voided_at' => $now,
                'updated_at' => $now,
            ]));

            DB::commit();

            \App\Services\ActivityLogger::log(
                'INVENTORY',
                'VOID_STOCK_ADJUSTMENT',
                "Melakukan VOID Stock Adjustment {$header->doc_number} di {$whName} (" . count($items) . " item). Alasan: {$voidReason}",
                (string) $header->doc_number,
                'WARNING',
                ['status' => 'POSTED'],
                ['status' => 'VOID', 'void_reason' => $voidReason, 'voided_by' => $actorName]
            );

            return redirect()->route('inventory.adjustment')->with(
                'success',
                "Dokumen SA {$header->doc_number} berhasil di-VOID dan stok {$whName} telah dikembalikan ke posisi semula."
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cetak Berita Acara Stock Adjustment (Print View / Save as PDF)
     */
    public function printAdjustmentBeritaAcara(int $id)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('stock_adjustments')) {
            abort(404, 'Tabel stock_adjustments belum tersedia.');
        }

        $doc = DB::table('stock_adjustments')
            ->join('warehouses', 'stock_adjustments.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->where('stock_adjustments.id', $id)
            ->select(
                'stock_adjustments.*',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'clusters.name as cluster_name'
            )
            ->first();

        if (!$doc) {
            abort(404, 'Dokumen Stock Adjustment tidak ditemukan.');
        }

        if (!TerritoryScope::canAccessWarehouse((int) $doc->warehouse_id)) {
            abort(403, 'Akses ditolak: Dokumen SA berada di luar wilayah Anda.');
        }

        $items = DB::table('stock_adjustment_items')
            ->join('products', 'stock_adjustment_items.product_id', '=', 'products.id')
            ->where('stock_adjustment_items.stock_adjustment_id', $id)
            ->select(
                'stock_adjustment_items.*',
                'products.sku',
                'products.name as product_name',
                'products.uom'
            )
            ->orderBy('stock_adjustment_items.id')
            ->get();

        return view('inventory.print-adjustment', compact('doc', 'items'));
    }
}
