<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $reportType = $request->input('type', 'SALES');
        $format = $request->input('format', 'summary');
        $startDate = $request->input('start_date', date('Y-m-01'));
        $endDate = $request->input('end_date', date('Y-m-d'));
        $areaId = $request->input('area_id', '');
        $clusterId = $request->input('cluster_id', '');
        $tapId = $request->input('tap_id', 'ALL');
        $warehouseId = $request->input('warehouse_id', 'ALL');
        $docType = $request->input('doc_type', 'ALL');
        $depositType = $request->input('deposit_type', 'ALL');
        $arStatus = $request->input('ar_status', 'ALL');
        $orderSource = strtoupper((string) $request->input('order_source', 'ALL'));
        if (!in_array($orderSource, ['ALL', 'DIRECT', 'CONSIGNMENT'], true)) {
            $orderSource = 'ALL';
        }
        $soDescriptionId = trim((string) $request->input('so_description_id', 'ALL'));

        // Master data filter dibatasi sesuai TerritoryScope user
        $areas = TerritoryScope::applyAreaScope(
            DB::table('areas')->where('status', 'ACTIVE')->orderBy('name'),
            'areas.id'
        )->get();

        $clusters = TerritoryScope::applyClusterScope(
            DB::table('clusters')->where('status', 'ACTIVE')->orderBy('name'),
            'clusters.id'
        )->get();

        $taps = TerritoryScope::applyTapScope(
            DB::table('taps')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->where('taps.status', 'ACTIVE')
                ->select('taps.*', 'clusters.area_id')
                ->orderBy('taps.name'),
            'taps.id'
        )->get();

        $whQuery = DB::table('warehouses')
            ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->where('warehouses.status', 'ACTIVE')
            ->select('warehouses.*', 'taps.cluster_id', 'clusters.area_id');

        if ($reportType === 'PO_GR') {
            $whQuery->where('warehouses.type', 'MAIN');
        }

        $warehouses = TerritoryScope::applyWarehouseScope(
            $whQuery->orderBy('warehouses.name'),
            'warehouses.id'
        )->get();

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $soDescriptions = \Illuminate\Support\Facades\Schema::hasTable('so_descriptions')
            ? TerritoryScope::applyClusterScope(
                DB::table('so_descriptions')
                    ->select('so_descriptions.id', 'so_descriptions.cluster_id', 'so_descriptions.code', 'so_descriptions.name', 'so_descriptions.status')
                    ->orderBy('so_descriptions.name'),
                'so_descriptions.cluster_id'
            )->get()
            : collect([]);

        $data = $this->getReportData($reportType, $startDate, $endDate, $tapId, $warehouseId, $format, $areaId, $clusterId, $perPage);

        return view('reports.index', [
            'reportType' => $reportType,
            'format' => $format,
            'perPage' => $perPage,
            'docType' => $docType,
            'depositType' => $depositType,
            'arStatus' => $arStatus,
            'orderSource' => $orderSource,
            'soDescriptionId' => $soDescriptionId,
            'soDescriptions' => $soDescriptions,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'areaId' => $areaId,
            'clusterId' => $clusterId,
            'tapId' => $tapId,
            'warehouseId' => $warehouseId,
            'areas' => $areas,
            'clusters' => $clusters,
            'taps' => $taps,
            'warehouses' => $warehouses,
            'records' => $data['records'],
            'summary' => $data['summary'],
            'title' => $data['title'],
        ]);
    }

    public function exportExcel(Request $request)
    {
        $reportType = $request->input('type', 'SALES');
        $format = $request->input('format', 'summary');
        $startDate = $request->input('start_date', date('Y-m-01'));
        $endDate = $request->input('end_date', date('Y-m-d'));
        $areaId = $request->input('area_id', '');
        $clusterId = $request->input('cluster_id', '');
        $tapId = $request->input('tap_id', 'ALL');
        $warehouseId = $request->input('warehouse_id', 'ALL');

        $data = $this->getReportData($reportType, $startDate, $endDate, $tapId, $warehouseId, $format, $areaId, $clusterId);

        $formatSuffix = (in_array($reportType, ['PO_GR', 'SM', 'REPACK', 'SALES', 'SALES_SUMMARY', 'AR', 'DEPOSIT', 'CASH_BANK']) && $format === 'detailed') ? 'Detail_Item' : 'Rekap_Ringkas';
        $fileName = "Laporan_{$reportType}_{$formatSuffix}_PT_Wahana_Putra_Yudha_" . date('Ymd_His') . ".xlsx";

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr(str_replace(['*', ':', '/', '\\', '?', '[', ']'], '_', $reportType), 0, 31));

        // Judul & Header Perusahaan
        $sheet->setCellValue('A1', 'PT WAHANA PUTRA YUDHA');
        $sheet->setCellValue('A2', 'TELKOMSEL AUTHORIZED PARTNER');
        $sheet->setCellValue('A3', $data['title'] ?? 'Laporan ERP');
        $sheet->setCellValue('A4', 'Periode: ' . date('d-m-Y', strtotime($startDate)) . ' s/d ' . date('d-m-Y', strtotime($endDate)) . ' | Tanggal Cetak: ' . date('d-m-Y H:i:s'));

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFCC0000'));
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF666666'));

        // Baris Header Kolom
        $headerRow = 6;
        $headers = $data['headers'] ?? [];
        $colIndex = 1;
        foreach ($headers as $headerText) {
            $cellCoord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex) . $headerRow;
            $sheet->setCellValue($cellCoord, $headerText);
            $colIndex++;
        }

        $highestColString = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($headers)));

        // Style Table Header (Dark Blue / Teal styling with white bold text)
        $sheet->getStyle("A{$headerRow}:{$highestColString}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B']
            ],
            'alignment' => [
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            ]
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        // Baris Data
        $currentRow = 7;
        foreach ($data['rows'] as $row) {
            $colIndex = 1;
            foreach ($row as $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $headerName = strtolower($headers[$colIndex - 1] ?? '');

                // Cek apakah kolom ini adalah kolom uang/harga/rupiah atau kuantitas/pcs
                $isCurrency = (
                    str_contains($headerName, 'rp') ||
                    str_contains($headerName, 'harga') ||
                    str_contains($headerName, 'subtotal') ||
                    str_contains($headerName, 'total') ||
                    str_contains($headerName, 'nominal') ||
                    str_contains($headerName, 'modal') ||
                    str_contains($headerName, 'penjualan') ||
                    str_contains($headerName, 'piutang') ||
                    str_contains($headerName, 'terbayar') ||
                    str_contains($headerName, 'sisa') ||
                    str_contains($headerName, 'saldo') ||
                    str_contains($headerName, 'debet') ||
                    str_contains($headerName, 'kredit') ||
                    str_contains($headerName, 'amount')
                ) && !str_contains($headerName, 'qty') && !str_contains($headerName, 'pcs');

                $isQuantity = str_contains($headerName, 'qty') || str_contains($headerName, 'pcs') || str_contains($headerName, 'kuantitas');

                // Jika nilai dalam format string angka Indonesia (cth: "55.000", "2.910.000,00", dll)
                $cleanVal = is_string($val) ? trim($val) : $val;
                if (is_string($cleanVal) && preg_match('/^-?[\d\.]+$/', $cleanVal) && !preg_match('/^[0\.\-]+$/', $cleanVal) && str_contains($cleanVal, '.')) {
                    // Deteksi angka ribuan dengan titik (cth: "55.000" -> 55000)
                    $numericVal = (float) str_replace('.', '', $cleanVal);
                } elseif (is_numeric($cleanVal)) {
                    $numericVal = (float) $cleanVal;
                } else {
                    $numericVal = null;
                }

                if ($numericVal !== null && ($isCurrency || $isQuantity || is_numeric($cleanVal))) {
                    $sheet->setCellValueExplicit($colLetter . $currentRow, $numericVal, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                    if ($isCurrency) {
                        $sheet->getStyle($colLetter . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                        $sheet->getStyle($colLetter . $currentRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                    } elseif ($isQuantity) {
                        $sheet->getStyle($colLetter . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                        $sheet->getStyle($colLetter . $currentRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                    }
                } else {
                    $sheet->setCellValueExplicit($colLetter . $currentRow, (string)$val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    // Center align untuk tanggal, status, nomor dokumen pendek
                    if (str_contains($headerName, 'tanggal') || str_contains($headerName, 'status') || str_contains($headerName, 'channel')) {
                        $sheet->getStyle($colLetter . $currentRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                    }
                }

                $colIndex++;
            }
            $sheet->getRowDimension($currentRow)->setRowHeight(20);
            $currentRow++;
        }

        // Summary Row jika ada
        if (!empty($data['excel_summary'])) {
            $colIndex = 1;
            foreach ($data['excel_summary'] as $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $headerName = strtolower($headers[$colIndex - 1] ?? '');

                $isCurrency = (
                    str_contains($headerName, 'rp') ||
                    str_contains($headerName, 'harga') ||
                    str_contains($headerName, 'subtotal') ||
                    str_contains($headerName, 'total') ||
                    str_contains($headerName, 'nominal') ||
                    str_contains($headerName, 'penjualan') ||
                    str_contains($headerName, 'piutang') ||
                    str_contains($headerName, 'terbayar') ||
                    str_contains($headerName, 'sisa')
                ) && !str_contains($headerName, 'qty') && !str_contains($headerName, 'pcs');

                $isQuantity = str_contains($headerName, 'qty') || str_contains($headerName, 'pcs');

                $cleanVal = is_string($val) ? trim($val) : $val;
                if (is_string($cleanVal) && preg_match('/^-?[\d\.]+$/', $cleanVal) && !preg_match('/^[0\.\-]+$/', $cleanVal) && str_contains($cleanVal, '.')) {
                    $numericVal = (float) str_replace('.', '', $cleanVal);
                } elseif (is_numeric($cleanVal)) {
                    $numericVal = (float) $cleanVal;
                } else {
                    $numericVal = null;
                }

                if ($numericVal !== null) {
                    $sheet->setCellValueExplicit($colLetter . $currentRow, $numericVal, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                    $sheet->getStyle($colLetter . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle($colLetter . $currentRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                } else {
                    $sheet->setCellValueExplicit($colLetter . $currentRow, (string)$val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $colIndex++;
            }

            $sheet->getStyle("A{$currentRow}:{$highestColString}{$currentRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F1F5F9']
                ]
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $currentRow++;
        }

        // Border untuk seluruh tabel
        $dataEndRow = $currentRow - 1;
        if ($dataEndRow >= $headerRow) {
            $sheet->getStyle("A{$headerRow}:{$highestColString}{$dataEndRow}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
        }

        // Auto size columns
        foreach (range(1, count($headers)) as $col) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function printPdf(Request $request)
    {
        $reportType = $request->input('type', 'SALES');
        $format = $request->input('format', 'summary');
        $startDate = $request->input('start_date', date('Y-m-01'));
        $endDate = $request->input('end_date', date('Y-m-d'));
        $areaId = $request->input('area_id', '');
        $clusterId = $request->input('cluster_id', '');
        $tapId = $request->input('tap_id', 'ALL');
        $warehouseId = $request->input('warehouse_id', 'ALL');

        $data = $this->getReportData($reportType, $startDate, $endDate, $tapId, $warehouseId, $format, $areaId, $clusterId);

        return view('reports.print-pdf', [
            'reportType' => $reportType,
            'format' => $format,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'title' => $data['title'],
            'headers' => $data['headers'],
            'rows' => $data['rows'],
            'summary' => $data['summary'],
            'records' => $data['records'],
        ]);
    }

    private function getReportData($type, $start, $end, $tapId, $whId, $format = 'summary', $areaId = '', $clusterId = '', ?int $perPage = null)
    {
        switch ($type) {
            case 'PO_GR':
                return $this->getPoGrData($start, $end, $tapId, $whId, $format, $areaId, $clusterId, $perPage);
            case 'SM':
                return $this->getSmData($start, $end, $tapId, $whId, $format, $areaId, $clusterId, $perPage);
            case 'REPACK':
                return $this->getRepackData($start, $end, $whId, $format, $areaId, $clusterId, $tapId, request()->input('doc_type', 'ALL'), $perPage);
            case 'SALES':
                return $this->getSalesData($start, $end, $tapId, $whId, $format, $areaId, $clusterId, $perPage);
            case 'SALES_SUMMARY':
                return $this->getSalesSummaryData($start, $end, $tapId, $whId, $format, $areaId, $clusterId, $perPage);
            case 'AR':
                return $this->getArData($start, $end, $tapId, $format, $perPage);
            case 'DEPOSIT':
                return $this->getDepositData(
                    $start,
                    $end,
                    $tapId,
                    $format,
                    $areaId,
                    $clusterId,
                    request()->input('deposit_type', 'ALL'),
                    request()->input('ar_status', 'ALL'),
                    $perPage
                );
            case 'CASH_BANK':
                return $this->getCashBankData($start, $end, $tapId, $format, $perPage);
            case 'STOCK':
                return $this->getStockData($start, $end, $tapId, $whId, $perPage);
            default:
                return $this->getSalesData($start, $end, $tapId, $whId, $format, $areaId, $clusterId, $perPage);
        }
    }

    private function getSalesSummaryData($start, $end, $tapId, $whId, $format = 'summary', $areaId = '', $clusterId = '', ?int $perPage = null)
    {
        $excludedStatuses = ['VOID', 'CANCELLED', 'REJECTED'];

        $query = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('sales', 'sales_orders.sales_id', '=', 'sales.id')
            ->join('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->join('taps', 'sales_orders.tap_id', '=', 'taps.id')
            ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->whereBetween('sales_orders.order_date', [$start, $end])
            ->whereNotIn('sales_orders.status', $excludedStatuses)
            ->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('goods_deliveries')
                    ->whereColumn('goods_deliveries.sales_order_id', 'sales_orders.id');
            });

        $orderSource = strtoupper((string) request()->input('order_source', 'ALL'));
        if ($orderSource === 'CONSIGNMENT') {
            $query->where('sales_orders.order_source', 'CONSIGNMENT');
        } elseif ($orderSource === 'DIRECT') {
            $query->where(function ($q) {
                $q->whereNull('sales_orders.order_source')
                    ->orWhere('sales_orders.order_source', 'DIRECT');
            });
        }

        $hasSoDescSummary = \Illuminate\Support\Facades\Schema::hasTable('so_descriptions')
            && \Illuminate\Support\Facades\Schema::hasColumn('sales_orders', 'so_description_id');
        if ($hasSoDescSummary) {
            $query->leftJoin('so_descriptions', 'sales_orders.so_description_id', '=', 'so_descriptions.id');
        }

        $summarySelectCols = [
            'sales_order_items.id as item_row_id',
            'sales_order_items.sales_order_id',
            'sales_order_items.product_id',
            'sales_order_items.quantity',
            'sales_order_items.unit_price',
            'sales_order_items.subtotal',
            'products.sku',
            'products.name as product_name',
            'products.type as raw_type',
            'products.uom',
            'products.cost_price as product_cost_price',
            'product_categories.name as category_name',
            'sales_orders.doc_number as so_number',
            'sales_orders.order_date',
            'sales_orders.status as so_status',
            'customers.name as customer_name',
            'customers.code as customer_code',
            'customers.digipos_id as customer_digipos_id',
            'sales.name as sales_name',
            'taps.name as tap_name',
            'warehouses.name as warehouse_name',
        ];
        if ($hasSoDescSummary) {
            $summarySelectCols[] = DB::raw("COALESCE(NULLIF(so_descriptions.name, ''), NULLIF(sales_orders.notes, '')) as so_description_name");
        } else {
            $summarySelectCols[] = 'sales_orders.notes as so_description_name';
        }
        $query->select($summarySelectCols);

        // Terapkan hak akses wilayah user
        TerritoryScope::applyWarehouseScope($query, 'sales_orders.warehouse_id');

        if (!empty($areaId) && $areaId !== 'ALL') {
            $query->where('clusters.area_id', $areaId);
        }
        if (!empty($clusterId) && $clusterId !== 'ALL') {
            $query->where('taps.cluster_id', $clusterId);
        }
        if (!empty($tapId) && $tapId !== 'ALL') {
            $query->where('sales_orders.tap_id', $tapId);
        }
        if (!empty($whId) && $whId !== 'ALL') {
            $query->where('sales_orders.warehouse_id', $whId);
        }

        $soDescIdFilter = trim((string) request()->input('so_description_id', 'ALL'));
        if ($soDescIdFilter !== '' && $soDescIdFilter !== 'ALL' && is_numeric($soDescIdFilter)
            && \Illuminate\Support\Facades\Schema::hasColumn('sales_orders', 'so_description_id')) {
            $query->where('sales_orders.so_description_id', (int) $soDescIdFilter);
        }

        // Server-side SQL pagination untuk tampilan Web (ringan & cepat walau jutaan baris)
        if ($perPage !== null) {
            $agg = (clone $query)->reorder()->select([])->selectRaw("
                COUNT(DISTINCT sales_order_items.product_id) as total_products,
                COUNT(DISTINCT sales_order_items.sales_order_id) as total_so,
                COALESCE(SUM(sales_order_items.quantity), 0) as grand_qty,
                COALESCE(SUM(COALESCE(sales_order_items.subtotal, sales_order_items.quantity * sales_order_items.unit_price)), 0) as grand_sales,
                COALESCE(SUM(sales_order_items.quantity * COALESCE(products.cost_price, 0)), 0) as grand_cost
            ")->first();

            $groupedSub = (clone $query)->reorder()->select(
                'sales_order_items.product_id',
                'products.sku',
                'products.name as product_name',
                'products.type as raw_type',
                'products.uom',
                'product_categories.name as category_name',
                DB::raw('COUNT(DISTINCT sales_order_items.sales_order_id) as so_count'),
                DB::raw('SUM(sales_order_items.quantity) as total_qty'),
                DB::raw('SUM(COALESCE(sales_order_items.subtotal, sales_order_items.quantity * sales_order_items.unit_price)) as total_sales'),
                DB::raw('SUM(sales_order_items.quantity * COALESCE(products.cost_price, 0)) as total_cost')
            )->groupBy(
                'sales_order_items.product_id',
                'products.sku',
                'products.name',
                'products.type',
                'products.uom',
                'product_categories.name'
            );

            $paginator = DB::query()
                ->fromSub($groupedSub, 'ss')
                ->orderByDesc('total_sales')
                ->orderByDesc('total_qty')
                ->paginate($perPage)
                ->withQueryString();

            $pageProductIds = $paginator->getCollection()->pluck('product_id')->map(fn ($v) => (int) $v)->all();
            $detailsByProduct = [];
            if (!empty($pageProductIds)) {
                $pageRawItems = (clone $query)
                    ->whereIn('sales_order_items.product_id', $pageProductIds)
                    ->orderByDesc('sales_orders.order_date')
                    ->orderByDesc('sales_orders.id')
                    ->get();

                foreach ($pageRawItems as $it) {
                    $pid = (int) $it->product_id;
                    $qty = (int) $it->quantity;
                    $unitPrice = (float) $it->unit_price;
                    $subtotal = (float) ($it->subtotal ?? ($qty * $unitPrice));
                    $unitCost = (float) ($it->product_cost_price ?? 0);
                    $costTotal = $qty * $unitCost;
                    $detailsByProduct[$pid][] = (object) [
                        'order_date' => $it->order_date,
                        'so_number' => $it->so_number,
                        'so_status' => $it->so_status,
                        'customer_name' => $it->customer_name,
                        'customer_code' => $it->customer_code,
                        'customer_digipos_id' => $it->customer_digipos_id ?? '-',
                        'sales_name' => $it->sales_name,
                        'tap_name' => $it->tap_name,
                        'warehouse_name' => $it->warehouse_name,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'subtotal' => $subtotal,
                        'unit_cost' => $unitCost,
                        'cost_total' => $costTotal,
                        'margin' => $subtotal - $costTotal,
                    ];
                }
            }

            $paginator->getCollection()->transform(function ($g) use ($detailsByProduct) {
                $pid = (int) $g->product_id;
                $totalQty = (int) $g->total_qty;
                $totalSales = (float) $g->total_sales;
                $totalCost = (float) $g->total_cost;
                $totalMargin = $totalSales - $totalCost;

                return (object) [
                    'product_id' => $pid,
                    'sku' => (string) ($g->sku ?? '-'),
                    'product_name' => (string) ($g->product_name ?? '-'),
                    'type_label' => trim((string) ($g->category_name ?: $g->raw_type ?: '-')),
                    'uom' => (string) ($g->uom ?: 'PCS'),
                    'so_count' => (int) $g->so_count,
                    'total_qty' => $totalQty,
                    'total_sales' => $totalSales,
                    'total_cost' => $totalCost,
                    'total_margin' => $totalMargin,
                    'avg_price' => $totalQty > 0 ? ($totalSales / $totalQty) : 0,
                    'margin_pct' => $totalSales > 0 ? (($totalMargin / $totalSales) * 100) : 0,
                    'details' => $detailsByProduct[$pid] ?? [],
                ];
            });

            $grandSales = (float) ($agg->grand_sales ?? 0);
            $grandCost = (float) ($agg->grand_cost ?? 0);
            $grandMargin = $grandSales - $grandCost;

            return [
                'title' => $format === 'detailed'
                    ? 'Laporan Summary Penjualan Per Item (Detail Transaksi)'
                    : 'Laporan Summary Penjualan Per Item (Rekap Header)',
                'headers' => [],
                'rows' => [],
                'excel_summary' => [],
                'records' => $paginator,
                'summary' => [
                    'total_records' => (int) ($agg->total_products ?? 0),
                    'total_so' => (int) ($agg->total_so ?? 0),
                    'total_qty' => (int) ($agg->grand_qty ?? 0),
                    'total_amount' => $grandSales,
                    'total_cost' => $grandCost,
                    'total_margin' => $grandMargin,
                    'margin_pct' => $grandSales > 0 ? (($grandMargin / $grandSales) * 100) : 0,
                ],
            ];
        }

        $rawItems = $query
            ->orderByDesc('sales_orders.order_date')
            ->orderByDesc('sales_orders.id')
            ->get();

        // Kelompokkan per produk (Header) + simpan detail transaksi tiap produk
        $grouped = [];
        $allSoIds = [];

        foreach ($rawItems as $it) {
            $pid = (int) $it->product_id;
            $qty = (int) $it->quantity;
            $unitPrice = (float) $it->unit_price;
            $subtotal = (float) ($it->subtotal ?? ($qty * $unitPrice));
            $unitCost = (float) ($it->product_cost_price ?? 0);
            $costTotal = $qty * $unitCost;
            $margin = $subtotal - $costTotal;
            $typeLabel = trim((string) ($it->category_name ?: $it->raw_type ?: '-'));

            $allSoIds[(int) $it->sales_order_id] = true;

            if (!isset($grouped[$pid])) {
                $grouped[$pid] = (object) [
                    'product_id' => $pid,
                    'sku' => (string) ($it->sku ?? '-'),
                    'product_name' => (string) ($it->product_name ?? '-'),
                    'type_label' => $typeLabel,
                    'uom' => (string) ($it->uom ?: 'PCS'),
                    'so_ids' => [],
                    'so_count' => 0,
                    'total_qty' => 0,
                    'total_sales' => 0.0,
                    'total_cost' => 0.0,
                    'total_margin' => 0.0,
                    'avg_price' => 0.0,
                    'margin_pct' => 0.0,
                    'details' => [],
                ];
            }

            $grouped[$pid]->so_ids[(int) $it->sales_order_id] = true;
            $grouped[$pid]->total_qty += $qty;
            $grouped[$pid]->total_sales += $subtotal;
            $grouped[$pid]->total_cost += $costTotal;
            $grouped[$pid]->total_margin += $margin;
            $grouped[$pid]->details[] = (object) [
                'order_date' => $it->order_date,
                'so_number' => $it->so_number,
                'so_description_name' => $it->so_description_name ?? '-',
                'so_status' => $it->so_status,
                'customer_name' => $it->customer_name,
                'customer_code' => $it->customer_code,
                'customer_digipos_id' => $it->customer_digipos_id ?? '-',
                'sales_name' => $it->sales_name,
                'tap_name' => $it->tap_name,
                'warehouse_name' => $it->warehouse_name,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
                'unit_cost' => $unitCost,
                'cost_total' => $costTotal,
                'margin' => $margin,
            ];
        }

        // Hitung rata-rata harga, persentase margin, dan jumlah SO unik per item
        $records = collect(array_values($grouped))->map(function ($g) {
            $g->so_count = count($g->so_ids);
            unset($g->so_ids);
            $g->avg_price = $g->total_qty > 0 ? ($g->total_sales / $g->total_qty) : 0;
            $g->margin_pct = $g->total_sales > 0 ? (($g->total_margin / $g->total_sales) * 100) : 0;
            return $g;
        })->sort(function ($a, $b) {
            // Urut default: Total Penjualan terbesar, lalu Total Qty terbanyak
            $cmpSales = $b->total_sales <=> $a->total_sales;
            if ($cmpSales !== 0) {
                return $cmpSales;
            }
            return $b->total_qty <=> $a->total_qty;
        })->values();

        $grandQty = (int) $records->sum('total_qty');
        $grandSales = (float) $records->sum('total_sales');
        $grandCost = (float) $records->sum('total_cost');
        $grandMargin = (float) $records->sum('total_margin');
        $grandMarginPct = $grandSales > 0 ? (($grandMargin / $grandSales) * 100) : 0;

        if ($format === 'detailed') {
            $headers = [
                'SKU',
                'Nama Produk',
                'Tipe',
                'Tanggal',
                'No. SO',
                'Deskripsi SO',
                'Outlet',
                'ID Digipos',
                'Sales',
                'TAP',
                'Qty (Pcs)',
                'Harga Jual (Rp)',
                'Total Penjualan (Rp)',
            ];

            $rows = [];
            foreach ($records as $rec) {
                foreach ($rec->details as $d) {
                    $rows[] = [
                        $rec->sku,
                        $rec->product_name,
                        $rec->type_label,
                        date('d-m-Y', strtotime($d->order_date)),
                        $d->so_number,
                        $d->so_description_name ?? '-',
                        $d->customer_name,
                        $d->customer_digipos_id ?: '-',
                        $d->sales_name,
                        $d->tap_name,
                        $d->quantity,
                        round($d->unit_price),
                        round($d->subtotal),
                    ];
                }
            }

            $excelSummary = [
                'GRAND TOTAL',
                $records->count() . ' SKU / ' . count($allSoIds) . ' SO',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                $grandQty,
                '',
                round($grandSales),
            ];
            $title = 'Laporan Summary Penjualan Per Item (Detail Transaksi)';
        } else {
            $headers = [
                'SKU',
                'Nama Produk',
                'Tipe',
                'Jml SO',
                'Total Qty (Pcs)',
                'Harga Rata-Rata (Rp)',
                'Total Penjualan (Rp)',
            ];

            $rows = [];
            foreach ($records as $rec) {
                $rows[] = [
                    $rec->sku,
                    $rec->product_name,
                    $rec->type_label,
                    $rec->so_count,
                    $rec->total_qty,
                    round($rec->avg_price),
                    round($rec->total_sales),
                ];
            }

            $excelSummary = [
                'GRAND TOTAL',
                $records->count() . ' SKU Terjual',
                '',
                count($allSoIds),
                $grandQty,
                '',
                round($grandSales),
            ];
            $title = 'Laporan Summary Penjualan Per Item (Rekap Header)';
        }

        return [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'excel_summary' => $excelSummary,
            'records' => $records,
            'summary' => [
                'total_records' => $records->count(),
                'total_so' => count($allSoIds),
                'total_qty' => $grandQty,
                'total_amount' => $grandSales,
                'total_cost' => $grandCost,
                'total_margin' => $grandMargin,
                'margin_pct' => $grandMarginPct,
            ],
        ];
    }

    private function getSalesData($start, $end, $tapId, $whId, $format = 'summary', $areaId = '', $clusterId = '', ?int $perPage = null)
    {
        $query = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('sales', 'sales_orders.sales_id', '=', 'sales.id')
            ->join('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->join('taps', 'sales_orders.tap_id', '=', 'taps.id')
            ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('goods_deliveries', 'sales_orders.id', '=', 'goods_deliveries.sales_order_id')
            ->leftJoin('accounts_receivable', 'sales_orders.id', '=', 'accounts_receivable.sales_order_id')
            ->leftJoin('consignments', 'sales_orders.consignment_id', '=', 'consignments.id')
            ->whereBetween('sales_orders.order_date', [$start, $end])
            ->whereNotNull('goods_deliveries.id')
            ->whereNotIn('sales_orders.status', ['VOID', 'CANCELLED', 'REJECTED']);

        $orderSource = strtoupper((string) request()->input('order_source', 'ALL'));
        if ($orderSource === 'CONSIGNMENT') {
            $query->where('sales_orders.order_source', 'CONSIGNMENT');
        } elseif ($orderSource === 'DIRECT') {
            $query->where(function ($q) {
                $q->whereNull('sales_orders.order_source')
                    ->orWhere('sales_orders.order_source', 'DIRECT');
            });
        }

        $hasSoDesc = \Illuminate\Support\Facades\Schema::hasTable('so_descriptions')
            && \Illuminate\Support\Facades\Schema::hasColumn('sales_orders', 'so_description_id');

        if ($hasSoDesc) {
            $query->leftJoin('so_descriptions', 'sales_orders.so_description_id', '=', 'so_descriptions.id');
        }

        $soSelectCols = [
            'sales_orders.*',
            'consignments.doc_number as consignment_number',
            'customers.name as customer_name',
            'customers.code as customer_code',
            'customers.digipos_id as customer_digipos_id',
            'customers.type as customer_type',
            'sales.name as sales_name',
            'warehouses.name as warehouse_name',
            'taps.name as tap_name',
            'clusters.name as cluster_name',
            'goods_deliveries.doc_number as gd_number',
            'goods_deliveries.delivery_date as gd_date',
            'accounts_receivable.doc_number as ar_number',
            'accounts_receivable.status as ar_status',
        ];
        if ($hasSoDesc) {
            $soSelectCols[] = DB::raw("COALESCE(NULLIF(so_descriptions.name, ''), NULLIF(sales_orders.notes, '')) as so_description_name");
            $soSelectCols[] = 'so_descriptions.code as so_description_code';
        } else {
            $soSelectCols[] = 'sales_orders.notes as so_description_name';
        }

        $query->select($soSelectCols)
            ->orderBy('sales_orders.id', 'desc');

        TerritoryScope::applyTapScope($query, 'sales_orders.tap_id');
        TerritoryScope::applyWarehouseScope($query, 'sales_orders.warehouse_id');

        if (!empty($areaId)) {
            $query->where('clusters.area_id', $areaId);
        }
        if (!empty($clusterId)) {
            $query->where('taps.cluster_id', $clusterId);
        }
        if ($tapId !== 'ALL' && !empty($tapId)) $query->where('sales_orders.tap_id', $tapId);
        if ($whId !== 'ALL' && !empty($whId)) $query->where('sales_orders.warehouse_id', $whId);

        $soDescIdFilter = trim((string) request()->input('so_description_id', 'ALL'));
        if ($hasSoDesc && $soDescIdFilter !== '' && $soDescIdFilter !== 'ALL' && is_numeric($soDescIdFilter)) {
            $query->where('sales_orders.so_description_id', (int) $soDescIdFilter);
        }

        if ($perPage !== null) {
            $agg = (clone $query)->reorder()->select([])->selectRaw("
                COUNT(*) as total_records,
                COALESCE(SUM(sales_orders.grand_total), 0) as total_amount,
                SUM(CASE WHEN sales_orders.status = 'DELIVERED' THEN 1 ELSE 0 END) as total_delivered
            ")->first();

            $soIdSub = (clone $query)->reorder()->select('sales_orders.id');
            $totalQtyAll = (int) DB::table('sales_order_items')->whereIn('sales_order_id', $soIdSub)->sum('quantity');

            $paginator = $query->paginate($perPage)->withQueryString();
            $soIds = $paginator->getCollection()->pluck('id')->all();

            $itemsBySo = [];
            if (!empty($soIds)) {
                $soItems = DB::table('sales_order_items')
                    ->join('products', 'sales_order_items.product_id', '=', 'products.id')
                    ->whereIn('sales_order_items.sales_order_id', $soIds)
                    ->select(
                        'sales_order_items.*',
                        'products.sku',
                        'products.name as product_name',
                        'products.type as product_type',
                        'products.tracking_method'
                    )
                    ->get();

                foreach ($soItems as $item) {
                    $itemsBySo[$item->sales_order_id][] = $item;
                }
            }

            $paginator->getCollection()->transform(function ($so) use ($itemsBySo) {
                $so->items = $itemsBySo[$so->id] ?? [];
                $so->total_qty = collect($so->items)->sum('quantity');
                return $so;
            });

            return [
                'title' => 'Laporan Rekapitulasi Penjualan & Pengiriman Barang (SO - GD - AR)',
                'headers' => [],
                'records' => $paginator,
                'rows' => [],
                'summary' => [
                    'total_records' => (int) ($agg->total_records ?? 0),
                    'total_amount' => (float) ($agg->total_amount ?? 0),
                    'total_qty' => $totalQtyAll,
                    'total_delivered' => (int) ($agg->total_delivered ?? 0),
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get();

        // Ambil item produk untuk masing-masing SO
        $soIds = $records->pluck('id')->toArray();
        $itemsBySo = [];
        if (!empty($soIds)) {
            $soItems = DB::table('sales_order_items')
                ->join('products', 'sales_order_items.product_id', '=', 'products.id')
                ->whereIn('sales_order_items.sales_order_id', $soIds)
                ->select(
                    'sales_order_items.*',
                    'products.sku',
                    'products.name as product_name',
                    'products.type as product_type',
                    'products.tracking_method'
                )
                ->get();

            foreach ($soItems as $item) {
                $itemsBySo[$item->sales_order_id][] = $item;
            }
        }

        $totalNominal = 0;
        $totalQtyAll = 0;
        $totalDeliveredCount = 0;

        $records = $records->map(function ($so) use ($itemsBySo, &$totalQtyAll, &$totalDeliveredCount) {
            $so->items = $itemsBySo[$so->id] ?? [];
            $so->total_qty = collect($so->items)->sum('quantity');
            $totalQtyAll += $so->total_qty;
            if ($so->status === 'DELIVERED') {
                $totalDeliveredCount++;
            }
            return $so;
        });

        $rows = [];

        if ($format === 'detailed') {
            $headers = [
                'No. SO',
                'Tanggal SO',
                'Toko / Outlet',
                'ID Digipos',
                'Kode Toko',
                'Sales Kanvaser',
                'Gudang Asal',
                'Channel',
                'Deskripsi SO',
                'No. GD (Surat Jalan)',
                'No. Faktur AR',
                'Status AR',
                'Status SO',
                'SKU',
                'Nama Produk',
                'Tipe Produk',
                'Qty (pcs)',
                'Harga Jual Satuan (Rp)',
                'Subtotal (Rp)',
                'Catatan'
            ];

            foreach ($records as $r) {
                $totalNominal += (float)$r->grand_total;
                if (!empty($r->items)) {
                    foreach ($r->items as $it) {
                        $rows[] = [
                            $r->doc_number,
                            $r->order_date,
                            $r->customer_name,
                            $r->customer_digipos_id ?: '-',
                            $r->customer_code,
                            $r->sales_name,
                            $r->warehouse_name,
                            $r->channel,
                            $r->so_description_name ?? '-',
                            $r->gd_number ?? '-',
                            $r->ar_number ?? '-',
                            $r->ar_status ?? '-',
                            $r->status,
                            $it->sku,
                            $it->product_name,
                            $it->product_type,
                            number_format($it->quantity, 0, ',', '.'),
                            number_format($it->unit_price, 0, ',', '.'),
                            number_format($it->subtotal, 0, ',', '.'),
                            $r->notes ?? '-',
                        ];
                    }
                } else {
                    $rows[] = [
                        $r->doc_number,
                        $r->order_date,
                        $r->customer_name,
                        $r->customer_digipos_id ?: '-',
                        $r->customer_code,
                        $r->sales_name,
                        $r->warehouse_name,
                        $r->channel,
                        $r->so_description_name ?? '-',
                        $r->gd_number ?? '-',
                        $r->ar_number ?? '-',
                        $r->ar_status ?? '-',
                        $r->status,
                        '-',
                        '-',
                        '-',
                        '0',
                        '0',
                        '0',
                        $r->notes ?? '-',
                    ];
                }
            }

            $excelSummary = ['TOTAL KESELURUHAN', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', number_format($totalQtyAll, 0, ',', '.'), '', number_format($totalNominal, 0, ',', '.'), ''];
        } else {
            // Summary Format
            $headers = ['No. SO', 'Tanggal', 'Toko / Pelanggan', 'ID Digipos', 'Sales Kanvaser', 'Gudang Asal', 'Channel', 'Deskripsi SO', 'No. GD (Surat Jalan)', 'No. Faktur AR', 'Status SO', 'Total Qty (pcs)', 'Total Penjualan (Rp)'];
            foreach ($records as $r) {
                $totalNominal += (float)$r->grand_total;
                $rows[] = [
                    $r->doc_number,
                    $r->order_date,
                    $r->customer_name . " ({$r->customer_code})",
                    $r->customer_digipos_id ?: '-',
                    $r->sales_name,
                    $r->warehouse_name,
                    $r->channel,
                    $r->so_description_name ?? '-',
                    $r->gd_number ?? '-',
                    $r->ar_number ?? '-',
                    $r->status,
                    number_format($r->total_qty, 0, ',', '.'),
                    number_format($r->grand_total, 0, ',', '.'),
                ];
            }
            $excelSummary = ['TOTAL PENJUALAN', '', '', '', '', '', '', '', '', '', '', number_format($totalQtyAll, 0, ',', '.'), number_format($totalNominal, 0, ',', '.')];
        }

        return [
            'title' => 'Laporan Rekapitulasi Penjualan & Pengiriman Barang (SO - GD - AR)',
            'headers' => $headers,
            'records' => $records,
            'rows' => $rows,
            'summary' => [
                'total_records' => count($records),
                'total_amount' => $totalNominal,
                'total_qty' => $totalQtyAll,
                'total_delivered' => $totalDeliveredCount,
            ],
            'excel_summary' => $excelSummary,
        ];
    }

    private function getPoGrData($start, $end, $tapId, $whId = 'ALL', $format = 'summary', $areaId = '', $clusterId = '', ?int $perPage = null)
    {
        $query = DB::table('purchase_orders')
            ->join('taps', 'purchase_orders.tap_id', '=', 'taps.id')
            ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->join('areas', 'clusters.area_id', '=', 'areas.id')
            ->leftJoin('vendors', 'purchase_orders.vendor_id', '=', 'vendors.id')
            ->leftJoin('users as creator', 'purchase_orders.created_by', '=', 'creator.id')
            ->leftJoin('goods_receipts', 'purchase_orders.id', '=', 'goods_receipts.purchase_order_id')
            ->leftJoin('users as receiver', 'goods_receipts.received_by', '=', 'receiver.id')
            ->leftJoin('warehouses', 'goods_receipts.warehouse_id', '=', 'warehouses.id')
            ->whereBetween('purchase_orders.order_date', [$start, $end])
            ->whereNotNull('goods_receipts.id')
            ->whereNotIn('purchase_orders.status', ['VOID', 'CANCELLED'])
            ->whereNotIn('goods_receipts.status', ['VOID', 'CANCELLED'])
            ->select(
                'purchase_orders.*',
                'taps.name as tap_name',
                'taps.code as tap_code',
                'clusters.name as cluster_name',
                'areas.name as area_name',
                'vendors.name as vendor_name',
                'vendors.code as vendor_code',
                'creator.name as creator_name',
                'goods_receipts.id as gr_id',
                'goods_receipts.doc_number as gr_number',
                'goods_receipts.received_date',
                'goods_receipts.created_at as gr_created_at',
                'goods_receipts.do_number',
                'goods_receipts.do_file_path',
                'receiver.name as receiver_name',
                'warehouses.name as destination_warehouse'
            )
            ->orderBy('purchase_orders.id', 'desc');

        TerritoryScope::applyTapScope($query, 'purchase_orders.tap_id');

        if (!empty($areaId)) {
            $query->where('clusters.area_id', $areaId);
        }
        if (!empty($clusterId)) {
            $query->where('taps.cluster_id', $clusterId);
        }
        if ($tapId !== 'ALL' && !empty($tapId)) $query->where('purchase_orders.tap_id', $tapId);
        if ($whId !== 'ALL' && !empty($whId)) {
            $whTapId = DB::table('warehouses')->where('id', $whId)->value('tap_id');
            $query->where(function($q) use ($whId, $whTapId) {
                $q->where('goods_receipts.warehouse_id', $whId);
                if ($whTapId) {
                    $q->orWhere(function($sq) use ($whTapId) {
                        $sq->whereNull('goods_receipts.id')->where('purchase_orders.tap_id', $whTapId);
                    });
                }
            });
        }

        if ($perPage !== null) {
            $agg = (clone $query)->reorder()->select([])->selectRaw("
                COUNT(*) as total_records,
                COALESCE(SUM(purchase_orders.total_amount), 0) as total_amount
            ")->first();

            $poIdSub = (clone $query)->reorder()->select('purchase_orders.id');
            $totalPoQtyAll = (int) DB::table('purchase_order_items')->whereIn('purchase_order_id', $poIdSub)->sum('quantity');

            $grIdSub = (clone $query)->reorder()->whereNotNull('goods_receipts.id')->select('goods_receipts.id');
            $totalGrQtyAll = (int) DB::table('goods_receipt_items')->whereIn('goods_receipt_id', $grIdSub)->sum('quantity_received');

            $paginator = $query->paginate($perPage)->withQueryString();
            $pageCol = $paginator->getCollection();
            $poIds = $pageCol->pluck('id')->all();
            $grIds = $pageCol->pluck('gr_id')->filter()->unique()->all();

            $itemsByPo = [];
            if (!empty($poIds)) {
                $poItems = DB::table('purchase_order_items')
                    ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
                    ->whereIn('purchase_order_items.purchase_order_id', $poIds)
                    ->select(
                        'purchase_order_items.*',
                        'products.sku',
                        'products.name as product_name',
                        'products.type as product_type'
                    )
                    ->get();

                $grItemsMap = [];
                if (!empty($grIds)) {
                    $rawGrItems = DB::table('goods_receipt_items')
                        ->whereIn('goods_receipt_id', $grIds)
                        ->select('goods_receipt_id', 'product_id', 'quantity_received')
                        ->get();
                    foreach ($rawGrItems as $gi) {
                        $grItemsMap[$gi->goods_receipt_id][$gi->product_id] = (int) $gi->quantity_received;
                    }
                }

                foreach ($poItems as $item) {
                    $parentPo = $pageCol->firstWhere('id', $item->purchase_order_id);
                    $grId = $parentPo->gr_id ?? null;
                    $item->quantity_received = ($grId && isset($grItemsMap[$grId][$item->product_id]))
                        ? $grItemsMap[$grId][$item->product_id]
                        : 0;
                    $itemsByPo[$item->purchase_order_id][] = $item;
                }
            }

            $paginator->getCollection()->transform(function ($po) use ($itemsByPo) {
                $po->items = $itemsByPo[$po->id] ?? [];
                $po->total_po_qty = collect($po->items)->sum('quantity');
                $po->total_gr_qty = collect($po->items)->sum('quantity_received');
                $po->vendor_display = $po->vendor_name ?: ($po->supplier_name ?: 'Vendor Utama');
                return $po;
            });

            return [
                'title' => 'Laporan Rekapitulasi Pengadaan Barang & Penerimaan Fisik (PO - GR)',
                'headers' => [],
                'records' => $paginator,
                'rows' => [],
                'format' => $format,
                'summary' => [
                    'total_records' => (int) ($agg->total_records ?? 0),
                    'total_amount' => (float) ($agg->total_amount ?? 0),
                    'total_po_qty' => $totalPoQtyAll,
                    'total_gr_qty' => $totalGrQtyAll,
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get();

        $poIds = $records->pluck('id')->toArray();
        $grIds = $records->pluck('gr_id')->filter()->unique()->toArray();

        $itemsByPo = [];
        if (!empty($poIds)) {
            $poItems = DB::table('purchase_order_items')
                ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
                ->whereIn('purchase_order_items.purchase_order_id', $poIds)
                ->select(
                    'purchase_order_items.*',
                    'products.sku',
                    'products.name as product_name',
                    'products.type as product_type'
                )
                ->get();

            $grItemsMap = [];
            if (!empty($grIds)) {
                $rawGrItems = DB::table('goods_receipt_items')
                    ->whereIn('goods_receipt_id', $grIds)
                    ->select('goods_receipt_id', 'product_id', 'quantity_received')
                    ->get();
                foreach ($rawGrItems as $gi) {
                    $grItemsMap[$gi->goods_receipt_id][$gi->product_id] = (int)$gi->quantity_received;
                }
            }

            foreach ($poItems as $item) {
                $parentPo = $records->firstWhere('id', $item->purchase_order_id);
                $grId = $parentPo->gr_id ?? null;
                $item->quantity_received = ($grId && isset($grItemsMap[$grId][$item->product_id]))
                    ? $grItemsMap[$grId][$item->product_id]
                    : 0;
                $itemsByPo[$item->purchase_order_id][] = $item;
            }
        }

        // Attach items and compute aggregations
        $records = $records->map(function ($po) use ($itemsByPo) {
            $po->items = $itemsByPo[$po->id] ?? [];
            $po->total_po_qty = collect($po->items)->sum('quantity');
            $po->total_gr_qty = collect($po->items)->sum('quantity_received');
            $po->vendor_display = $po->vendor_name ?: ($po->supplier_name ?: 'Vendor Utama');
            return $po;
        });

        $totalNominal = 0;
        $totalPoQtyAll = 0;
        $totalGrQtyAll = 0;
        $rows = [];

        if ($format === 'detailed') {
            $headers = [
                'No. PO',
                'Waktu PO',
                'Pembuat PO',
                'Vendor / Supplier',
                'TAP',
                'Cluster',
                'No. GR (Penerimaan)',
                'Waktu GR',
                'Petugas Gudang',
                'No. DO Telkomsel',
                'Gudang Penerima',
                'Status PO',
                'SKU',
                'Nama Produk',
                'Tipe Produk',
                'Qty Dipesan (PO)',
                'Qty Diterima (GR)',
                'Harga Modal (Rp)',
                'Subtotal (Rp)'
            ];

            foreach ($records as $r) {
                $totalNominal += (float)$r->total_amount;
                $totalPoQtyAll += (int)$r->total_po_qty;
                $totalGrQtyAll += (int)$r->total_gr_qty;

                if (!empty($r->items)) {
                    foreach ($r->items as $item) {
                        $rows[] = [
                            $r->doc_number,
                            date('d/m/Y H:i', strtotime($r->created_at ?? $r->order_date)),
                            $r->creator_name ?? 'Admin',
                            $r->vendor_display,
                            $r->tap_name,
                            $r->cluster_name,
                            $r->gr_number ?? '-',
                            $r->gr_created_at ? date('d/m/Y H:i', strtotime($r->gr_created_at)) : ($r->received_date ? date('d/m/Y', strtotime($r->received_date)) : '-'),
                            $r->receiver_name ?? '-',
                            $r->do_number ?? '-',
                            $r->destination_warehouse ?? '-',
                            $r->status,
                            $item->sku,
                            $item->product_name,
                            $item->product_type,
                            (int)$item->quantity,
                            $r->gr_number ? (int)$item->quantity_received : 0,
                            number_format($item->cost_price, 0, ',', '.'),
                            number_format($item->subtotal, 0, ',', '.'),
                        ];
                    }
                } else {
                    $rows[] = [
                        $r->doc_number,
                        date('d/m/Y H:i', strtotime($r->created_at ?? $r->order_date)),
                        $r->creator_name ?? 'Admin',
                        $r->vendor_display,
                        $r->tap_name,
                        $r->cluster_name,
                        $r->gr_number ?? '-',
                        $r->gr_created_at ? date('d/m/Y H:i', strtotime($r->gr_created_at)) : ($r->received_date ? date('d/m/Y', strtotime($r->received_date)) : '-'),
                        $r->receiver_name ?? '-',
                        $r->do_number ?? '-',
                        $r->destination_warehouse ?? '-',
                        $r->status,
                        '-',
                        'Tidak ada item',
                        '-',
                        0,
                        0,
                        '0',
                        number_format($r->total_amount, 0, ',', '.'),
                    ];
                }
            }

            return [
                'title' => 'Laporan Rincian Detail Pengadaan & Penerimaan Barang (PO - GR per Item)',
                'headers' => $headers,
                'records' => $records,
                'rows' => $rows,
                'format' => 'detailed',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalNominal,
                    'total_po_qty' => $totalPoQtyAll,
                    'total_gr_qty' => $totalGrQtyAll,
                ],
                'excel_summary' => ['TOTAL RINCIAN', '', '', '', '', '', '', '', '', '', '', '', '', '', '', number_format($totalPoQtyAll, 0, ',', '.'), number_format($totalGrQtyAll, 0, ',', '.'), '', number_format($totalNominal, 0, ',', '.')],
            ];
        } else {
            // Mode Summary
            $headers = [
                'No. PO',
                'Waktu PO',
                'Pembuat PO',
                'Vendor / Supplier',
                'TAP & Cluster',
                'No. GR (Penerimaan)',
                'Waktu GR',
                'Petugas Gudang',
                'No. DO Telkomsel',
                'Gudang Penerima',
                'Total Qty PO',
                'Total Qty GR',
                'Status PO',
                'Total Nilai Pengadaan (Rp)'
            ];

            foreach ($records as $r) {
                $totalNominal += (float)$r->total_amount;
                $totalPoQtyAll += (int)$r->total_po_qty;
                $totalGrQtyAll += (int)$r->total_gr_qty;

                $rows[] = [
                    $r->doc_number,
                    date('d/m/Y H:i', strtotime($r->created_at ?? $r->order_date)),
                    $r->creator_name ?? 'Admin',
                    $r->vendor_display,
                    $r->tap_name . ' (' . $r->cluster_name . ')',
                    $r->gr_number ?? '-',
                    $r->gr_created_at ? date('d/m/Y H:i', strtotime($r->gr_created_at)) : ($r->received_date ? date('d/m/Y', strtotime($r->received_date)) : '-'),
                    $r->receiver_name ?? '-',
                    $r->do_number ?? '-',
                    $r->destination_warehouse ?? '-',
                    number_format($r->total_po_qty, 0, ',', '.') . ' pcs',
                    $r->gr_number ? number_format($r->total_gr_qty, 0, ',', '.') . ' pcs' : '-',
                    $r->status,
                    number_format($r->total_amount, 0, ',', '.'),
                ];
            }

            return [
                'title' => 'Laporan Rekapitulasi Pengadaan Barang & Penerimaan Fisik (PO - GR)',
                'headers' => $headers,
                'records' => $records,
                'rows' => $rows,
                'format' => 'summary',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalNominal,
                    'total_po_qty' => $totalPoQtyAll,
                    'total_gr_qty' => $totalGrQtyAll,
                ],
                'excel_summary' => ['TOTAL PENGADAAN', '', '', '', '', '', '', '', '', '', number_format($totalPoQtyAll, 0, ',', '.'), number_format($totalGrQtyAll, 0, ',', '.'), '', number_format($totalNominal, 0, ',', '.')],
            ];
        }
    }

    private function getSmData($start, $end, $tapId, $whId, $format = 'summary', $areaId = '', $clusterId = '', ?int $perPage = null)
    {
        $query = DB::table('stock_movements')
            ->join('warehouses as sw', 'stock_movements.source_warehouse_id', '=', 'sw.id')
            ->join('warehouses as dw', 'stock_movements.destination_warehouse_id', '=', 'dw.id')
            ->leftJoin('taps as stap', 'sw.tap_id', '=', 'stap.id')
            ->leftJoin('clusters as scls', 'stap.cluster_id', '=', 'scls.id')
            ->leftJoin('areas as sar', 'scls.area_id', '=', 'sar.id')
            ->leftJoin('taps as dtap', 'dw.tap_id', '=', 'dtap.id')
            ->leftJoin('clusters as dcls', 'dtap.cluster_id', '=', 'dcls.id')
            ->leftJoin('areas as dar', 'dcls.area_id', '=', 'dar.id')
            ->leftJoin('users as creator', 'stock_movements.created_by', '=', 'creator.id')
            ->whereBetween('stock_movements.movement_date', [$start, $end])
            ->select(
                'stock_movements.*',
                'sw.name as source_wh',
                'sw.code as source_wh_code',
                'sw.type as source_wh_type',
                'dw.name as dest_wh',
                'dw.code as dest_wh_code',
                'dw.type as dest_wh_type',
                'stap.name as source_tap_name',
                'dtap.name as dest_tap_name',
                'scls.name as source_cluster_name',
                'dcls.name as dest_cluster_name',
                'sar.name as source_area_name',
                'dar.name as dest_area_name',
                'creator.name as creator_name'
            )
            ->orderBy('stock_movements.id', 'desc');

        $scope = TerritoryScope::for();
        if (!$scope['is_full_access']) {
            if (empty($scope['warehouse_ids'])) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($q) use ($scope) {
                    $q->whereIn('stock_movements.source_warehouse_id', $scope['warehouse_ids'])
                      ->orWhereIn('stock_movements.destination_warehouse_id', $scope['warehouse_ids']);
                });
            }
        }

        if (!empty($areaId)) {
            $query->where(function ($q) use ($areaId) {
                $q->where('scls.area_id', $areaId)
                  ->orWhere('dcls.area_id', $areaId);
            });
        }
        if (!empty($clusterId)) {
            $query->where(function ($q) use ($clusterId) {
                $q->where('stap.cluster_id', $clusterId)
                  ->orWhere('dtap.cluster_id', $clusterId);
            });
        }
        if ($tapId !== 'ALL' && !empty($tapId)) {
            $query->where(function ($q) use ($tapId) {
                $q->where('sw.tap_id', $tapId)
                  ->orWhere('dw.tap_id', $tapId);
            });
        }
        if ($whId !== 'ALL' && !empty($whId)) {
            $query->where(function ($q) use ($whId) {
                $q->where('stock_movements.source_warehouse_id', $whId)
                  ->orWhere('stock_movements.destination_warehouse_id', $whId);
            });
        }

        if ($perPage !== null) {
            $totalRecords = (int) (clone $query)->reorder()->count();
            $smIdSub = (clone $query)->reorder()->select('stock_movements.id');
            $totalPcs = (int) DB::table('stock_movement_items')->whereIn('stock_movement_id', $smIdSub)->sum('quantity');

            $paginator = $query->paginate($perPage)->withQueryString();
            $smIds = $paginator->getCollection()->pluck('id')->all();

            $itemsBySm = [];
            if (!empty($smIds)) {
                $items = DB::table('stock_movement_items')
                    ->join('products', 'stock_movement_items.product_id', '=', 'products.id')
                    ->whereIn('stock_movement_items.stock_movement_id', $smIds)
                    ->select(
                        'stock_movement_items.*',
                        'products.name as product_name',
                        'products.sku',
                        'products.type as product_type',
                        'products.tracking_method'
                    )
                    ->get();
                foreach ($items as $item) {
                    $itemsBySm[$item->stock_movement_id][] = $item;
                }
            }

            $paginator->getCollection()->transform(function ($sm) use ($itemsBySm) {
                $sm->items = $itemsBySm[$sm->id] ?? [];
                $sm->total_qty = collect($sm->items)->sum('quantity');
                $sm->creator_display = $sm->creator_name ?: 'Petugas Gudang';
                return $sm;
            });

            return [
                'title' => 'Laporan Rekapitulasi Transfer & Mutasi Antar Gudang (SM)',
                'headers' => [],
                'rows' => [],
                'records' => $paginator,
                'format' => $format,
                'summary' => [
                    'total_records' => $totalRecords,
                    'total_amount' => $totalPcs,
                    'total_qty' => $totalPcs,
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get();
        $smIds = $records->pluck('id')->toArray();
        $itemsBySm = [];
        if (!empty($smIds)) {
            $items = DB::table('stock_movement_items')
                ->join('products', 'stock_movement_items.product_id', '=', 'products.id')
                ->whereIn('stock_movement_items.stock_movement_id', $smIds)
                ->select(
                    'stock_movement_items.*',
                    'products.name as product_name',
                    'products.sku',
                    'products.type as product_type',
                    'products.tracking_method'
                )
                ->get();
            foreach ($items as $item) {
                $itemsBySm[$item->stock_movement_id][] = $item;
            }
        }

        // Attach items and compute total quantity per movement
        $records = $records->map(function ($sm) use ($itemsBySm) {
            $sm->items = $itemsBySm[$sm->id] ?? [];
            $sm->total_qty = collect($sm->items)->sum('quantity');
            $sm->creator_display = $sm->creator_name ?: 'Petugas Gudang';
            return $sm;
        });

        $totalPcs = 0;
        $totalItems = 0;
        $rows = [];

        if ($format === 'detailed') {
            // DETAILED (Per Baris Item Produk)
            $headers = [
                'No. Dokumen SM',
                'Tanggal Mutasi',
                'Jam Transaksi',
                'Dibuat Oleh',
                'Gudang Asal',
                'Tipe Gudang Asal',
                'Gudang Tujuan',
                'Tipe Gudang Tujuan',
                'SKU Produk',
                'Nama Produk',
                'Tipe Produk',
                'Qty Dipindahkan (Pcs)',
                'Status',
                'Keterangan / Keperluan',
            ];

            foreach ($records as $sm) {
                $items = $sm->items;
                $formattedTime = $sm->created_at ? date('H:i:s', strtotime($sm->created_at)) : '-';

                if (empty($items)) {
                    $rows[] = [
                        $sm->doc_number,
                        $sm->movement_date,
                        $formattedTime,
                        $sm->creator_display,
                        $sm->source_wh,
                        $sm->source_wh_type,
                        $sm->dest_wh,
                        $sm->dest_wh_type,
                        '-',
                        '-',
                        '-',
                        0,
                        $sm->status,
                        $sm->notes ?? '-',
                    ];
                } else {
                    foreach ($items as $item) {
                        $qty = (int)$item->quantity;
                        $totalPcs += $qty;
                        $totalItems++;

                        $rows[] = [
                            $sm->doc_number,
                            $sm->movement_date,
                            $formattedTime,
                            $sm->creator_display,
                            $sm->source_wh,
                            $sm->source_wh_type,
                            $sm->dest_wh,
                            $sm->dest_wh_type,
                            $item->sku,
                            $item->product_name,
                            $item->product_type,
                            $qty,
                            $sm->status,
                            $sm->notes ?? '-',
                        ];
                    }
                }
            }

            return [
                'title' => 'Laporan Rincian Transfer & Mutasi Antar Gudang (SM) Detail per Item',
                'headers' => $headers,
                'rows' => $rows,
                'records' => $records,
                'format' => 'detailed',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalPcs,
                    'total_qty' => $totalPcs,
                    'total_items_count' => $totalItems,
                ],
                'excel_summary' => ['TOTAL RINCIAN MUTASI', '', '', '', '', '', '', '', '', '', '', number_format($totalPcs, 0, ',', '.'), '', ''],
            ];

        } else {
            // SUMMARY (Rekap 1 Baris per Dokumen SM)
            $headers = [
                'No. Dokumen SM',
                'Tanggal Mutasi',
                'Jam Transaksi',
                'Dibuat Oleh',
                'Gudang Asal',
                'Tipe Asal',
                'Gudang Tujuan',
                'Tipe Tujuan',
                'Rincian Item Singkat',
                'Jumlah Jenis Item',
                'Total Qty (Pcs)',
                'Status',
                'Keterangan / Keperluan',
            ];

            foreach ($records as $sm) {
                $itemList = $sm->items;
                $itemDesc = collect($itemList)->map(fn($i) => "{$i->sku} ({$i->quantity} pcs)")->implode(', ');
                $sumQty = $sm->total_qty;
                $totalPcs += $sumQty;
                $formattedTime = $sm->created_at ? date('H:i:s', strtotime($sm->created_at)) : '-';

                $rows[] = [
                    $sm->doc_number,
                    $sm->movement_date,
                    $formattedTime,
                    $sm->creator_display,
                    $sm->source_wh,
                    $sm->source_wh_type,
                    $sm->dest_wh,
                    $sm->dest_wh_type,
                    $itemDesc ?: 'N/A',
                    count($itemList),
                    $sumQty,
                    $sm->status,
                    $sm->notes ?? '-',
                ];
            }

            return [
                'title' => 'Laporan Rekapitulasi Transfer & Mutasi Antar Gudang (SM)',
                'headers' => $headers,
                'rows' => $rows,
                'records' => $records,
                'format' => 'summary',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalPcs,
                    'total_qty' => $totalPcs,
                ],
                'excel_summary' => ['TOTAL MUTASI FISIK', '', '', '', '', '', '', '', '', '', number_format($totalPcs, 0, ',', '.'), '', ''],
            ];
        }
    }

    private function getRepackData($start, $end, $whId, $format = 'summary', $areaId = '', $clusterId = '', $tapId = 'ALL', $docType = 'ALL', ?int $perPage = null)
    {
        $query = DB::table('repacks')
            ->join('warehouses', 'repacks.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
            ->whereBetween('repacks.repack_date', [$start, $end])
            ->select(
                'repacks.*',
                'warehouses.name as warehouse_name',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'clusters.name as cluster_name',
                'areas.name as area_name'
            )
            ->orderBy('repacks.id', 'desc');

        TerritoryScope::applyWarehouseScope($query, 'repacks.warehouse_id');

        if ($whId !== 'ALL') $query->where('repacks.warehouse_id', $whId);
        if ($tapId !== 'ALL') $query->where('warehouses.tap_id', $tapId);
        if (!empty($clusterId)) $query->where('taps.cluster_id', $clusterId);
        if (!empty($areaId)) $query->where('clusters.area_id', $areaId);

        if ($docType === 'RPKOUT') {
            $query->where('repacks.doc_type', 'RPKOUT');
        } elseif ($docType === 'RPKIN') {
            $query->where('repacks.doc_type', 'RPKIN');
        }

        if ($perPage !== null) {
            $agg = (clone $query)->reorder()->select([])->selectRaw("
                COUNT(*) as total_records,
                COALESCE(SUM(repacks.total_amount), 0) as total_amount,
                SUM(CASE WHEN repacks.doc_type = 'RPKOUT' THEN 1 ELSE 0 END) as total_ro_count,
                SUM(CASE WHEN repacks.doc_type = 'RPKIN' THEN 1 ELSE 0 END) as total_ri_count,
                COALESCE(SUM(CASE WHEN repacks.doc_type = 'RPKOUT' THEN repacks.total_amount ELSE 0 END), 0) as total_ro_amount,
                COALESCE(SUM(CASE WHEN repacks.doc_type = 'RPKIN' THEN repacks.total_amount ELSE 0 END), 0) as total_ri_amount
            ")->first();

            $roIdSub = (clone $query)->reorder()->where('repacks.doc_type', 'RPKOUT')->select('repacks.id');
            $riIdSub = (clone $query)->reorder()->where('repacks.doc_type', 'RPKIN')->select('repacks.id');

            $totalComp1Qty = (int) DB::table('repack_items as ri')
                ->whereIn('ri.repack_id', $roIdSub)
                ->whereRaw("ri.id = (SELECT MIN(r2.id) FROM repack_items r2 WHERE r2.repack_id = ri.repack_id AND r2.item_type = 'INPUT')")
                ->sum('ri.quantity');

            $totalOutputQty = (int) DB::table('repack_items as ri')
                ->whereIn('ri.repack_id', $riIdSub)
                ->whereRaw("ri.id = (SELECT MIN(r2.id) FROM repack_items r2 WHERE r2.repack_id = ri.repack_id AND r2.item_type = 'OUTPUT')")
                ->sum('ri.quantity');

            $paginator = $query->paginate($perPage)->withQueryString();
            $repackIds = $paginator->getCollection()->pluck('id')->all();

            $itemsByRepack = [];
            if (!empty($repackIds)) {
                $items = DB::table('repack_items')
                    ->join('products', 'repack_items.product_id', '=', 'products.id')
                    ->whereIn('repack_items.repack_id', $repackIds)
                    ->select(
                        'repack_items.*',
                        'products.name as product_name',
                        'products.sku',
                        'products.type as product_type',
                        'products.tracking_method'
                    )
                    ->orderBy('repack_items.id')
                    ->get();

                foreach ($items as $item) {
                    $itemsByRepack[$item->repack_id][] = $item;
                }
            }

            $paginator->getCollection()->transform(function ($r) use ($itemsByRepack) {
                $r->items = $itemsByRepack[$r->id] ?? [];
                return $r;
            });

            return [
                'title' => 'Laporan Rekapitulasi Konversi Repack (RO & RI)',
                'headers' => [],
                'records' => $paginator,
                'rows' => [],
                'format' => $format,
                'summary' => [
                    'total_records' => (int) ($agg->total_records ?? 0),
                    'total_ro_count' => (int) ($agg->total_ro_count ?? 0),
                    'total_ri_count' => (int) ($agg->total_ri_count ?? 0),
                    'total_comp1_qty' => $totalComp1Qty,
                    'total_output_qty' => $totalOutputQty,
                    'total_ro_amount' => (float) ($agg->total_ro_amount ?? 0),
                    'total_ri_amount' => (float) ($agg->total_ri_amount ?? 0),
                    'total_amount' => (float) ($agg->total_amount ?? 0),
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get();

        // Ambil items untuk seluruh repack terkait
        $repackIds = $records->pluck('id')->toArray();
        $itemsByRepack = [];
        if (!empty($repackIds)) {
            $items = DB::table('repack_items')
                ->join('products', 'repack_items.product_id', '=', 'products.id')
                ->whereIn('repack_items.repack_id', $repackIds)
                ->select(
                    'repack_items.*',
                    'products.name as product_name',
                    'products.sku',
                    'products.type as product_type',
                    'products.tracking_method'
                )
                ->orderBy('repack_items.id')
                ->get();

            foreach ($items as $item) {
                $itemsByRepack[$item->repack_id][] = $item;
            }
        }

        $totalNominal = 0;
        $totalRoCount = 0;
        $totalRiCount = 0;
        $totalComp1Qty = 0;
        $totalOutputQty = 0;
        $totalRoAmount = 0;
        $totalRiAmount = 0;

        foreach ($records as $r) {
            $r->items = $itemsByRepack[$r->id] ?? [];
            $totalNominal += (float)$r->total_amount;

            if ($r->doc_type === 'RPKOUT') {
                $totalRoCount++;
                $totalRoAmount += (float)$r->total_amount;
                // Item pertama / INPUT adalah bahan fisik
                $firstInput = collect($r->items)->firstWhere('item_type', 'INPUT') ?? ($r->items[0] ?? null);
                if ($firstInput) {
                    $totalComp1Qty += (int)$firstInput->quantity;
                }
            } elseif ($r->doc_type === 'RPKIN') {
                $totalRiCount++;
                $totalRiAmount += (float)$r->total_amount;
                // Item pertama / OUTPUT adalah produk jadi
                $firstOutput = collect($r->items)->firstWhere('item_type', 'OUTPUT') ?? ($r->items[0] ?? null);
                if ($firstOutput) {
                    $totalOutputQty += (int)$firstOutput->quantity;
                }
            }
        }

        $summaryData = [
            'total_records' => count($records),
            'total_ro_count' => $totalRoCount,
            'total_ri_count' => $totalRiCount,
            'total_comp1_qty' => $totalComp1Qty,
            'total_output_qty' => $totalOutputQty,
            'total_ro_amount' => $totalRoAmount,
            'total_ri_amount' => $totalRiAmount,
            'total_amount' => $totalNominal,
        ];

        $rows = [];
        if ($format === 'detailed') {
            $headers = [
                'No. Dokumen',
                'Jenis (RO/RI)',
                'Tanggal Repack',
                'Gudang Operasional',
                'Ref Dokumen',
                'Status',
                'Role Item',
                'SKU Produk',
                'Nama Produk',
                'Tracking',
                'Qty (Pcs)',
                'Harga Satuan (Rp)',
                'Subtotal (Rp)',
                'Keterangan',
            ];

            foreach ($records as $r) {
                if (empty($r->items)) {
                    $rows[] = [
                        $r->doc_number,
                        $r->doc_type,
                        $r->repack_date,
                        $r->warehouse_name,
                        $r->ref_doc_number ?? '-',
                        $r->status,
                        '-', '-', '-', '-', 0, 0,
                        number_format($r->total_amount, 0, ',', '.'),
                        $r->notes ?? '-',
                    ];
                } else {
                    foreach ($r->items as $idx => $it) {
                        $roleLabel = ($r->doc_type === 'RPKOUT')
                            ? ($it->item_type === 'INPUT' ? 'Bahan Fisik (0K)' : 'Bahan Saldo (Bulk)')
                            : 'Produk Jadi (Output)';

                        $rows[] = [
                            $idx === 0 ? $r->doc_number : '',
                            $idx === 0 ? $r->doc_type : '',
                            $idx === 0 ? $r->repack_date : '',
                            $idx === 0 ? $r->warehouse_name : '',
                            $idx === 0 ? ($r->ref_doc_number ?? '-') : '',
                            $idx === 0 ? $r->status : '',
                            $roleLabel,
                            $it->sku,
                            $it->product_name,
                            'QUANTITY',
                            number_format($it->quantity, 0, ',', '.'),
                            number_format($it->unit_cost, 0, ',', '.'),
                            number_format($it->subtotal, 0, ',', '.'),
                            $idx === 0 ? ($r->notes ?? '-') : '',
                        ];
                    }
                }
            }

            return [
                'title' => 'Laporan Rincian Lengkap Konversi Produk Repack (RO - RI)',
                'headers' => $headers,
                'records' => $records,
                'rows' => $rows,
                'summary' => $summaryData,
                'excel_summary' => ['TOTAL NILAI KONVERSI', '', '', '', '', '', '', '', '', '', '', '', number_format($totalNominal, 0, ',', '.'), ''],
            ];
        }

        // Summary format
        foreach ($records as $r) {
            $rows[] = [
                $r->doc_number,
                $r->doc_type,
                $r->repack_date,
                $r->warehouse_name,
                $r->ref_doc_number ?? '-',
                $r->status,
                number_format($r->total_amount, 0, ',', '.'),
                $r->notes ?? '-',
            ];
        }

        return [
            'title' => 'Laporan Rekapitulasi Konversi Produk Repack (RO - RI)',
            'headers' => ['No. Dokumen', 'Jenis (RO/RI)', 'Tanggal Repack', 'Gudang Operasional', 'Ref Dokumen', 'Status', 'Total Nilai Konversi (Rp)', 'Keterangan'],
            'records' => $records,
            'rows' => $rows,
            'summary' => $summaryData,
            'excel_summary' => ['TOTAL NILAI REPACK', '', '', '', '', '', number_format($totalNominal, 0, ',', '.'), ''],
        ];
    }

    private function getArData($start, $end, $tapId = 'ALL', $format = 'summary', ?int $perPage = null)
    {
        $hasSoDesc = \Illuminate\Support\Facades\Schema::hasTable('so_descriptions')
            && \Illuminate\Support\Facades\Schema::hasColumn('sales_orders', 'so_description_id');
        $hasArNotes = \Illuminate\Support\Facades\Schema::hasColumn('accounts_receivable', 'notes');

        $query = DB::table('accounts_receivable')
            ->join('customers', 'accounts_receivable.customer_id', '=', 'customers.id')
            ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('sales', 'sales_orders.sales_id', '=', 'sales.id');

        if ($hasSoDesc) {
            $query->leftJoin('so_descriptions', 'sales_orders.so_description_id', '=', 'so_descriptions.id');
        }

        $arNotesExpr = $hasArNotes
            ? ($hasSoDesc
                ? "COALESCE(NULLIF(accounts_receivable.notes, ''), NULLIF(so_descriptions.name, ''), NULLIF(sales_orders.notes, '')) as ar_notes"
                : "COALESCE(NULLIF(accounts_receivable.notes, ''), NULLIF(sales_orders.notes, '')) as ar_notes")
            : ($hasSoDesc
                ? "COALESCE(NULLIF(so_descriptions.name, ''), NULLIF(sales_orders.notes, '')) as ar_notes"
                : "NULLIF(sales_orders.notes, '') as ar_notes");

        $query->whereBetween('accounts_receivable.invoice_date', [$start, $end])
            ->where(function ($q) {
                $q->whereNull('accounts_receivable.ar_category')
                  ->orWhere('accounts_receivable.ar_category', 'FISIK');
            })
            ->where('accounts_receivable.status', '!=', 'PAID')
            ->where('accounts_receivable.balance_amount', '>', 0)
            ->select(
                'accounts_receivable.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.phone as customer_phone',
                'sales.name as sales_name',
                'sales_orders.doc_number as so_number',
                DB::raw($arNotesExpr)
            )
            ->orderBy('accounts_receivable.id', 'desc');

        TerritoryScope::applyTapScope($query, 'customers.tap_id');
        if ($tapId !== 'ALL') $query->where('customers.tap_id', $tapId);

        if ($perPage !== null) {
            $agg = (clone $query)->reorder()->select([])->selectRaw("
                COUNT(*) as total_records,
                COALESCE(SUM(accounts_receivable.total_amount), 0) as total_invoice,
                COALESCE(SUM(accounts_receivable.paid_amount), 0) as total_paid,
                COALESCE(SUM(accounts_receivable.balance_amount), 0) as total_sisa
            ")->first();

            $paginator = $query->paginate($perPage)->withQueryString();
            $pageCol = $paginator->getCollection();
            $arIds = $pageCol->pluck('id')->all();
            $soIds = $pageCol->pluck('sales_order_id')->filter()->unique()->all();

            $itemsBySo = [];
            if (!empty($soIds)) {
                $soItems = DB::table('sales_order_items')
                    ->join('products', 'sales_order_items.product_id', '=', 'products.id')
                    ->whereIn('sales_order_items.sales_order_id', $soIds)
                    ->select(
                        'sales_order_items.*',
                        'products.sku',
                        'products.name as product_name',
                        'products.type as product_type'
                    )
                    ->orderBy('sales_order_items.id')
                    ->get();

                foreach ($soItems as $item) {
                    $itemsBySo[$item->sales_order_id][] = $item;
                }
            }

            $paymentsByAr = [];
            if (!empty($arIds)) {
                $allocations = DB::table('payment_allocations')
                    ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
                    ->whereIn('payment_allocations.accounts_receivable_id', $arIds)
                    ->select(
                        'payment_allocations.*',
                        'payments.doc_number as ttk_number',
                        'payments.payment_date',
                        'payments.payment_method',
                        'payments.cashier_name',
                        'payments.status as payment_status'
                    )
                    ->orderBy('payments.payment_date')
                    ->orderBy('payments.id')
                    ->get();

                foreach ($allocations as $alloc) {
                    $paymentsByAr[$alloc->accounts_receivable_id][] = $alloc;
                }
            }

            $paginator->getCollection()->transform(function ($r) use ($itemsBySo, $paymentsByAr) {
                $r->items = $itemsBySo[$r->sales_order_id] ?? [];
                $r->payments = $paymentsByAr[$r->id] ?? [];
                return $r;
            });

            return [
                'title' => 'Laporan Rekapitulasi Piutang Toko / Outlet (Account Receivable - AR)',
                'headers' => [],
                'records' => $paginator,
                'rows' => [],
                'format' => $format,
                'summary' => [
                    'total_records' => (int) ($agg->total_records ?? 0),
                    'total_amount' => (float) ($agg->total_sisa ?? 0),
                    'total_invoice' => (float) ($agg->total_invoice ?? 0),
                    'total_paid' => (float) ($agg->total_paid ?? 0),
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get();

        $arIds = $records->pluck('id')->toArray();
        $soIds = $records->pluck('sales_order_id')->filter()->unique()->toArray();

        // 1. Ambil rincian item produk dari SO terkait
        $itemsBySo = [];
        if (!empty($soIds)) {
            $soItems = DB::table('sales_order_items')
                ->join('products', 'sales_order_items.product_id', '=', 'products.id')
                ->whereIn('sales_order_items.sales_order_id', $soIds)
                ->select(
                    'sales_order_items.*',
                    'products.sku',
                    'products.name as product_name',
                    'products.type as product_type'
                )
                ->orderBy('sales_order_items.id')
                ->get();

            foreach ($soItems as $item) {
                $itemsBySo[$item->sales_order_id][] = $item;
            }
        }

        // 2. Ambil riwayat pembayaran TTK dari payment_allocations
        $paymentsByAr = [];
        if (!empty($arIds)) {
            $allocations = DB::table('payment_allocations')
                ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
                ->whereIn('payment_allocations.accounts_receivable_id', $arIds)
                ->select(
                    'payment_allocations.*',
                    'payments.doc_number as ttk_number',
                    'payments.payment_date',
                    'payments.payment_method',
                    'payments.cashier_name',
                    'payments.status as payment_status'
                )
                ->orderBy('payments.payment_date')
                ->orderBy('payments.id')
                ->get();

            foreach ($allocations as $alloc) {
                $paymentsByAr[$alloc->accounts_receivable_id][] = $alloc;
            }
        }

        $rows = [];
        $totalPiutang = 0;
        $totalTerbayar = 0;
        $totalSisa = 0;

        foreach ($records as $r) {
            $r->items = $itemsBySo[$r->sales_order_id] ?? [];
            $r->payments = $paymentsByAr[$r->id] ?? [];

            $totalPiutang += (float)$r->total_amount;
            $totalTerbayar += (float)$r->paid_amount;
            $totalSisa += (float)$r->balance_amount;
        }

        if ($format === 'detailed') {
            $headers = [
                'No. Faktur AR',
                'Ref SO',
                'Toko / Pelanggan',
                'Kode Toko',
                'Sales PJ',
                'Tgl Faktur',
                'Jatuh Tempo',
                'Total Tagihan (Rp)',
                'Terbayar (Rp)',
                'Sisa Piutang (Rp)',
                'Status AR',
                'Catatan AR',
                'SKU Item',
                'Nama Produk',
                'Tipe Produk',
                'Qty Dipesan',
                'Harga Satuan (Rp)',
                'Subtotal (Rp)',
                'Riwayat TTK & Pembayaran'
            ];

            foreach ($records as $r) {
                $paymentSummaryStr = collect($r->payments)->map(function ($p) {
                    $statusTag = ($p->payment_status === 'VOID') ? ' [VOID]' : '';
                    return "{$p->ttk_number}{$statusTag} (Rp " . number_format($p->amount, 0, ',', '.') . " - {$p->payment_method} - {$p->payment_date})";
                })->implode('; ');
                $arNotesStr = trim((string) ($r->ar_notes ?? '')) ?: '-';

                if (empty($r->items)) {
                    $rows[] = [
                        $r->doc_number,
                        $r->so_number ?? '-',
                        $r->customer_name,
                        $r->customer_code,
                        $r->sales_name ?? 'TAP Admin',
                        $r->invoice_date,
                        $r->due_date,
                        number_format($r->total_amount, 0, ',', '.'),
                        number_format($r->paid_amount, 0, ',', '.'),
                        number_format($r->balance_amount, 0, ',', '.'),
                        $r->status,
                        $arNotesStr,
                        '-', '-', '-', 0, 0, 0,
                        $paymentSummaryStr ?: 'Belum Ada Pembayaran'
                    ];
                } else {
                    foreach ($r->items as $it) {
                        $rows[] = [
                            $r->doc_number,
                            $r->so_number ?? '-',
                            $r->customer_name,
                            $r->customer_code,
                            $r->sales_name ?? 'TAP Admin',
                            $r->invoice_date,
                            $r->due_date,
                            number_format($r->total_amount, 0, ',', '.'),
                            number_format($r->paid_amount, 0, ',', '.'),
                            number_format($r->balance_amount, 0, ',', '.'),
                            $r->status,
                            $arNotesStr,
                            $it->sku,
                            $it->product_name,
                            $it->product_type,
                            $it->quantity,
                            number_format($it->unit_price, 0, ',', '.'),
                            number_format($it->subtotal, 0, ',', '.'),
                            $paymentSummaryStr ?: 'Belum Ada Pembayaran'
                        ];
                    }
                }
            }

            return [
                'title' => 'Laporan Rincian Piutang Toko / Outlet (AR) Detail per Item & Pembayaran',
                'headers' => $headers,
                'records' => $records,
                'rows' => $rows,
                'format' => 'detailed',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalSisa,
                    'total_invoice' => $totalPiutang,
                    'total_paid' => $totalTerbayar,
                ],
                'excel_summary' => ['TOTAL SISA PIUTANG OUTSTANDING', '', '', '', '', '', '', number_format($totalPiutang, 0, ',', '.'), number_format($totalTerbayar, 0, ',', '.'), number_format($totalSisa, 0, ',', '.'), '', '', '', '', '', '', '', '', ''],
            ];
        } else {
            foreach ($records as $r) {
                $rows[] = [
                    $r->doc_number,
                    $r->so_number ?? '-',
                    $r->customer_name . " ({$r->customer_code})",
                    $r->sales_name ?? 'TAP Admin',
                    $r->invoice_date,
                    $r->due_date,
                    number_format($r->total_amount, 0, ',', '.'),
                    number_format($r->paid_amount, 0, ',', '.'),
                    number_format($r->balance_amount, 0, ',', '.'),
                    $r->status,
                    trim((string) ($r->ar_notes ?? '')) ?: '-',
                ];
            }

            return [
                'title' => 'Laporan Rekapitulasi Piutang Toko / Outlet (Account Receivable - AR)',
                'headers' => ['No. Faktur AR', 'Ref SO', 'Toko / Pelanggan', 'Sales Penanggung Jawab', 'Tgl Faktur', 'Jatuh Tempo', 'Total Tagihan (Rp)', 'Terbayar (Rp)', 'Sisa Piutang (Rp)', 'Status AR', 'Catatan AR'],
                'records' => $records,
                'rows' => $rows,
                'format' => 'summary',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalSisa,
                    'total_invoice' => $totalPiutang,
                    'total_paid' => $totalTerbayar,
                ],
                'excel_summary' => ['TOTAL SISA PIUTANG OUTSTANDING', '', '', '', '', '', number_format($totalPiutang, 0, ',', '.'), number_format($totalTerbayar, 0, ',', '.'), number_format($totalSisa, 0, ',', '.'), '', ''],
            ];
        }
    }

    private function getDepositData($start, $end, $tapId = 'ALL', $format = 'summary', $areaId = '', $clusterId = '', $depositType = 'ALL', $arStatus = 'ALL', ?int $perPage = null)
    {
        $query = DB::table('deposits')
            ->join('customers', 'deposits.customer_id', '=', 'customers.id')
            ->leftJoin('sales', 'deposits.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'deposits.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('accounts_receivable', 'deposits.id', '=', 'accounts_receivable.deposit_id')
            ->where('deposits.status', 'CONFIRMED')
            ->whereBetween('deposits.deposit_date', [$start, $end])
            ->select(
                'deposits.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.phone as customer_phone',
                DB::raw('COALESCE(deposits.nomor_rs, customers.nomor_rs) as rs_display'),
                DB::raw('COALESCE(deposits.digipos_id, customers.digipos_id) as digipos_display'),
                'sales.name as sales_name',
                'taps.name as tap_name',
                'clusters.name as cluster_name',
                'accounts_receivable.id as ar_id',
                'accounts_receivable.doc_number as ar_number',
                'accounts_receivable.due_date as ar_due_date',
                DB::raw('COALESCE(accounts_receivable.total_amount, deposits.amount) as total_amount'),
                DB::raw('COALESCE(accounts_receivable.paid_amount, 0) as paid_amount'),
                DB::raw('COALESCE(accounts_receivable.balance_amount, deposits.amount) as balance_amount'),
                DB::raw("COALESCE(accounts_receivable.status, 'UNPAID') as ar_status")
            )
            ->orderBy('deposits.id', 'desc');

        $scope = TerritoryScope::for();
        TerritoryScope::applyTapScope($query, 'deposits.tap_id');
        if (!empty($scope['sales_id'])) {
            $query->where('deposits.sales_id', (int) $scope['sales_id']);
        }

        if (!empty($areaId) && $areaId !== 'ALL') {
            $query->where('clusters.area_id', $areaId);
        }
        if (!empty($clusterId) && $clusterId !== 'ALL') {
            $query->where('taps.cluster_id', $clusterId);
        }
        if (!empty($tapId) && $tapId !== 'ALL') {
            $query->where('deposits.tap_id', $tapId);
        }
        if ($depositType !== 'ALL' && in_array($depositType, ['LA', 'FINPAY'], true)) {
            $query->where('deposits.deposit_type', $depositType);
        }
        if ($arStatus === 'OUTSTANDING') {
            $query->where('accounts_receivable.balance_amount', '>', 0);
        } elseif ($arStatus === 'PAID') {
            $query->where('accounts_receivable.status', 'PAID');
        }

        if ($perPage !== null) {
            $agg = (clone $query)->reorder()->select([])->selectRaw("
                COUNT(*) as total_records,
                COALESCE(SUM(COALESCE(accounts_receivable.total_amount, deposits.amount)), 0) as total_deposit,
                COALESCE(SUM(COALESCE(accounts_receivable.paid_amount, 0)), 0) as total_paid,
                COALESCE(SUM(COALESCE(accounts_receivable.balance_amount, deposits.amount)), 0) as total_sisa,
                COALESCE(SUM(CASE WHEN deposits.deposit_type = 'LA' THEN COALESCE(accounts_receivable.total_amount, deposits.amount) ELSE 0 END), 0) as total_la,
                COALESCE(SUM(CASE WHEN deposits.deposit_type != 'LA' THEN COALESCE(accounts_receivable.total_amount, deposits.amount) ELSE 0 END), 0) as total_finpay
            ")->first();

            $paginator = $query->paginate($perPage)->withQueryString();
            $arIds = $paginator->getCollection()->pluck('ar_id')->filter()->unique()->values()->all();

            $paymentsByAr = [];
            if (!empty($arIds)) {
                $allocations = DB::table('payment_allocations')
                    ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
                    ->whereIn('payment_allocations.accounts_receivable_id', $arIds)
                    ->select(
                        'payment_allocations.*',
                        'payments.doc_number as ttk_number',
                        'payments.payment_date',
                        'payments.payment_method',
                        'payments.cashier_name',
                        'payments.status as payment_status'
                    )
                    ->orderBy('payments.payment_date')
                    ->orderBy('payments.id')
                    ->get();

                foreach ($allocations as $alloc) {
                    $paymentsByAr[$alloc->accounts_receivable_id][] = $alloc;
                }
            }

            $paginator->getCollection()->transform(function ($r) use ($paymentsByAr) {
                $r->payments = $r->ar_id ? ($paymentsByAr[$r->ar_id] ?? []) : [];
                return $r;
            });

            $totalDeposit = (float) ($agg->total_deposit ?? 0);

            return [
                'title' => 'Laporan Deposit Saldo Outlet (LA & FINPAY)',
                'headers' => [],
                'records' => $paginator,
                'rows' => [],
                'format' => $format,
                'summary' => [
                    'total_records' => (int) ($agg->total_records ?? 0),
                    'total_amount' => $totalDeposit,
                    'total_invoice' => $totalDeposit,
                    'total_paid' => (float) ($agg->total_paid ?? 0),
                    'total_outstanding' => (float) ($agg->total_sisa ?? 0),
                    'total_la' => (float) ($agg->total_la ?? 0),
                    'total_finpay' => (float) ($agg->total_finpay ?? 0),
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get();

        // Ambil riwayat pelunasan TTK dari payment_allocations
        $arIds = $records->pluck('ar_id')->filter()->unique()->values()->all();
        $paymentsByAr = [];
        if (!empty($arIds)) {
            $allocations = DB::table('payment_allocations')
                ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
                ->whereIn('payment_allocations.accounts_receivable_id', $arIds)
                ->select(
                    'payment_allocations.*',
                    'payments.doc_number as ttk_number',
                    'payments.payment_date',
                    'payments.payment_method',
                    'payments.cashier_name',
                    'payments.status as payment_status'
                )
                ->orderBy('payments.payment_date')
                ->orderBy('payments.id')
                ->get();

            foreach ($allocations as $alloc) {
                $paymentsByAr[$alloc->accounts_receivable_id][] = $alloc;
            }
        }

        $totalDeposit = 0;
        $totalPaid = 0;
        $totalSisa = 0;
        $totalLa = 0;
        $totalFinpay = 0;

        foreach ($records as $r) {
            $r->payments = $r->ar_id ? ($paymentsByAr[$r->ar_id] ?? []) : [];
            $totalDeposit += (float) $r->total_amount;
            $totalPaid += (float) $r->paid_amount;
            $totalSisa += (float) $r->balance_amount;
            if ($r->deposit_type === 'LA') {
                $totalLa += (float) $r->total_amount;
            } else {
                $totalFinpay += (float) $r->total_amount;
            }
        }

        $summaryData = [
            'total_records' => count($records),
            'total_amount' => $totalDeposit,
            'total_invoice' => $totalDeposit,
            'total_paid' => $totalPaid,
            'total_outstanding' => $totalSisa,
            'total_la' => $totalLa,
            'total_finpay' => $totalFinpay,
        ];

        $rows = [];
        if ($format === 'detailed') {
            $headers = [
                'No. Faktur AR',
                'No. Dok Deposit',
                'Tipe Deposit',
                'Toko / Outlet',
                'Kode Toko',
                'No. RS / ID Digipos',
                'Sales PJ',
                'TAP',
                'Tgl Deposit',
                'Total Deposit (Rp)',
                'Terbayar (Rp)',
                'Sisa Tagihan (Rp)',
                'Status AR',
                'No. TTK Pelunasan',
                'Tgl Bayar TTK',
                'Metode Bayar',
                'Kasir',
                'Nominal Alokasi (Rp)',
                'Status TTK',
            ];

            foreach ($records as $r) {
                $rsDigi = trim(($r->rs_display ? "RS:{$r->rs_display}" : '') . ($r->digipos_display ? " Digi:{$r->digipos_display}" : '')) ?: '-';
                $fpSub = strtoupper(trim((string) ($r->finpay_subtype ?? '')));
                if ($fpSub === '' && $r->deposit_type === 'FINPAY') {
                    $docU = strtoupper((string) ($r->doc_number ?? ''));
                    if (str_starts_with($docU, 'DFPREG/')) $fpSub = 'REG';
                    elseif (str_starts_with($docU, 'DFPST/')) $fpSub = 'ST';
                }
                $depTypeLabel = ($r->deposit_type === 'FINPAY' && $fpSub !== '') ? "FINPAY {$fpSub}" : $r->deposit_type;
                if (empty($r->payments)) {
                    $rows[] = [
                        $r->ar_number ?? '-',
                        $r->doc_number,
                        $depTypeLabel,
                        $r->customer_name,
                        $r->customer_code,
                        $rsDigi,
                        $r->sales_name ?? '-',
                        $r->tap_name ?? '-',
                        $r->deposit_date,
                        round((float) $r->total_amount),
                        round((float) $r->paid_amount),
                        round((float) $r->balance_amount),
                        $r->ar_status,
                        '-',
                        '-',
                        '-',
                        '-',
                        0,
                        'BELUM BAYAR',
                    ];
                } else {
                    foreach ($r->payments as $p) {
                        $rows[] = [
                            $r->ar_number ?? '-',
                            $r->doc_number,
                            $depTypeLabel,
                            $r->customer_name,
                            $r->customer_code,
                            $rsDigi,
                            $r->sales_name ?? '-',
                            $r->tap_name ?? '-',
                            $r->deposit_date,
                            round((float) $r->total_amount),
                            round((float) $r->paid_amount),
                            round((float) $r->balance_amount),
                            $r->ar_status,
                            $p->ttk_number,
                            $p->payment_date,
                            $p->payment_method,
                            $p->cashier_name ?? '-',
                            round((float) $p->amount),
                            $p->payment_status ?? 'COMPLETED',
                        ];
                    }
                }
            }

            return [
                'title' => 'Laporan Rincian Transaksi & Piutang Deposit (LA & FINPAY) beserta Pelunasan TTK',
                'headers' => $headers,
                'records' => $records,
                'rows' => $rows,
                'format' => 'detailed',
                'summary' => $summaryData,
                'excel_summary' => [
                    'GRAND TOTAL DEPOSIT',
                    count($records) . ' Transaksi',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    round($totalDeposit),
                    round($totalPaid),
                    round($totalSisa),
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                ],
            ];
        }

        foreach ($records as $r) {
            $rsDigi = trim(($r->rs_display ? "RS:{$r->rs_display}" : '') . ($r->digipos_display ? " Digi:{$r->digipos_display}" : '')) ?: '-';
            $fpSub = strtoupper(trim((string) ($r->finpay_subtype ?? '')));
            if ($fpSub === '' && $r->deposit_type === 'FINPAY') {
                $docU = strtoupper((string) ($r->doc_number ?? ''));
                if (str_starts_with($docU, 'DFPREG/')) $fpSub = 'REG';
                elseif (str_starts_with($docU, 'DFPST/')) $fpSub = 'ST';
            }
            $depTypeLabel = ($r->deposit_type === 'FINPAY' && $fpSub !== '') ? "FINPAY {$fpSub}" : $r->deposit_type;
            $rows[] = [
                $r->ar_number ?? '-',
                $r->doc_number,
                $depTypeLabel,
                $r->customer_name . " ({$r->customer_code})",
                $rsDigi,
                $r->sales_name ?? '-',
                $r->tap_name ?? '-',
                $r->deposit_date,
                round((float) $r->total_amount),
                round((float) $r->paid_amount),
                round((float) $r->balance_amount),
                $r->ar_status,
            ];
        }

        return [
            'title' => 'Laporan Rekapitulasi Transaksi & Piutang Deposit (LA & FINPAY)',
            'headers' => [
                'No. Faktur AR',
                'No. Dok Deposit',
                'Tipe Deposit',
                'Toko / Pelanggan',
                'No. RS / ID Digipos',
                'Sales Penanggung Jawab',
                'TAP',
                'Tgl Deposit',
                'Total Deposit (Rp)',
                'Terbayar (Rp)',
                'Sisa Tagihan (Rp)',
                'Status AR',
            ],
            'records' => $records,
            'rows' => $rows,
            'format' => 'summary',
            'summary' => $summaryData,
            'excel_summary' => [
                'GRAND TOTAL DEPOSIT',
                count($records) . ' Transaksi',
                '',
                '',
                '',
                '',
                '',
                '',
                round($totalDeposit),
                round($totalPaid),
                round($totalSisa),
                '',
            ],
        ];
    }

    private function getCashBankData($start, $end, $tapId = 'ALL', $format = 'summary', ?int $perPage = null)
    {
        $hasBbmNotes = \Illuminate\Support\Facades\Schema::hasColumn('bank_receipts', 'notes');
        $bbmNotesExpr = $hasBbmNotes
            ? "COALESCE(NULLIF(bank_receipts.notes, ''), NULLIF(payments.notes, '')) as bbm_notes"
            : "NULLIF(payments.notes, '') as bbm_notes";

        $query = DB::table('bank_receipts')
            ->join('payments', 'bank_receipts.payment_id', '=', 'payments.id')
            ->join('customers', 'payments.customer_id', '=', 'customers.id')
            ->whereBetween('bank_receipts.receipt_date', [$start, $end])
            ->select(
                'bank_receipts.*',
                'payments.doc_number as ttk_number',
                'payments.payment_method',
                'payments.cashier_name',
                'payments.notes as payment_notes',
                DB::raw($bbmNotesExpr),
                'customers.name as customer_name',
                'customers.code as customer_code'
            )
            ->orderBy('bank_receipts.id', 'desc');

        TerritoryScope::applyTapScope($query, 'customers.tap_id');
        if ($tapId !== 'ALL') $query->where('customers.tap_id', $tapId);

        if ($perPage !== null) {
            $agg = (clone $query)->reorder()->select([])->selectRaw("
                COUNT(*) as total_records,
                COALESCE(SUM(bank_receipts.amount), 0) as total_masuk
            ")->first();

            $paginator = $query->paginate($perPage)->withQueryString();
            $paymentIds = $paginator->getCollection()->pluck('payment_id')->filter()->unique()->all();

            $allocationsByPayment = [];
            if (!empty($paymentIds)) {
                $allocs = DB::table('payment_allocations')
                    ->join('accounts_receivable', 'payment_allocations.accounts_receivable_id', '=', 'accounts_receivable.id')
                    ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
                    ->whereIn('payment_allocations.payment_id', $paymentIds)
                    ->select(
                        'payment_allocations.*',
                        'accounts_receivable.doc_number as ar_number',
                        'accounts_receivable.invoice_date as ar_date',
                        'accounts_receivable.due_date as ar_due_date',
                        'accounts_receivable.total_amount as ar_total_amount',
                        'accounts_receivable.paid_amount as ar_paid_amount',
                        'accounts_receivable.balance_amount as ar_balance_amount',
                        'accounts_receivable.status as ar_status',
                        DB::raw('COALESCE(sales_orders.doc_number, accounts_receivable.ref_doc_number) as so_number')
                    )
                    ->orderBy('accounts_receivable.id')
                    ->get();

                foreach ($allocs as $al) {
                    $allocationsByPayment[$al->payment_id][] = $al;
                }
            }

            $paginator->getCollection()->transform(function ($r) use ($allocationsByPayment) {
                $r->allocations = $allocationsByPayment[$r->payment_id] ?? [];
                return $r;
            });

            return [
                'title' => 'Laporan Rekapitulasi Penerimaan Kas & Bank (TTK Multi-AR & BBM)',
                'headers' => [],
                'records' => $paginator,
                'rows' => [],
                'format' => $format,
                'summary' => [
                    'total_records' => (int) ($agg->total_records ?? 0),
                    'total_amount' => (float) ($agg->total_masuk ?? 0),
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get();

        $paymentIds = $records->pluck('payment_id')->filter()->unique()->toArray();

        // Ambil rincian alokasi AR yang dilunasi oleh TTK/BBM ini
        $allocationsByPayment = [];
        if (!empty($paymentIds)) {
            $allocs = DB::table('payment_allocations')
                ->join('accounts_receivable', 'payment_allocations.accounts_receivable_id', '=', 'accounts_receivable.id')
                ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
                ->whereIn('payment_allocations.payment_id', $paymentIds)
                ->select(
                    'payment_allocations.*',
                    'accounts_receivable.doc_number as ar_number',
                    'accounts_receivable.invoice_date as ar_date',
                    'accounts_receivable.due_date as ar_due_date',
                    'accounts_receivable.total_amount as ar_total_amount',
                    'accounts_receivable.paid_amount as ar_paid_amount',
                    'accounts_receivable.balance_amount as ar_balance_amount',
                    'accounts_receivable.status as ar_status',
                    DB::raw('COALESCE(sales_orders.doc_number, accounts_receivable.ref_doc_number) as so_number')
                )
                ->orderBy('accounts_receivable.id')
                ->get();

            foreach ($allocs as $al) {
                $allocationsByPayment[$al->payment_id][] = $al;
            }
        }

        $rows = [];
        $totalMasuk = 0;

        foreach ($records as $r) {
            $r->allocations = $allocationsByPayment[$r->payment_id] ?? [];
            $totalMasuk += (float)$r->amount;
        }

        if ($format === 'detailed') {
            $headers = [
                'No. Dokumen BBM',
                'Tipe BBM',
                'Ref TTK',
                'Tanggal Masuk',
                'Toko Pelanggan',
                'Kode Toko',
                'Kas / Bank Penerima',
                'No. Rekening',
                'Metode Bayar',
                'Kasir Penerima',
                'Nominal BBM (Rp)',
                'Catatan BBM',
                'No. Faktur AR Dilunasi',
                'Ref SO',
                'Tgl Faktur AR',
                'Total Faktur AR (Rp)',
                'Nominal Alokasi Bayar (Rp)',
                'Sisa AR Terkini (Rp)',
                'Status AR'
            ];

            foreach ($records as $r) {
                $bbmNotesStr = trim((string) ($r->bbm_notes ?? '')) ?: '-';
                if (empty($r->allocations)) {
                    $rows[] = [
                        $r->doc_number,
                        $r->receipt_type,
                        $r->ttk_number,
                        $r->receipt_date,
                        $r->customer_name,
                        $r->customer_code,
                        $r->bank_name,
                        $r->account_number ?? '-',
                        $r->payment_method,
                        $r->cashier_name,
                        number_format($r->amount, 0, ',', '.'),
                        $bbmNotesStr,
                        '-', '-', '-', 0, 0, 0, '-'
                    ];
                } else {
                    foreach ($r->allocations as $al) {
                        $rows[] = [
                            $r->doc_number,
                            $r->receipt_type,
                            $r->ttk_number,
                            $r->receipt_date,
                            $r->customer_name,
                            $r->customer_code,
                            $r->bank_name,
                            $r->account_number ?? '-',
                            $r->payment_method,
                            $r->cashier_name,
                            number_format($r->amount, 0, ',', '.'),
                            $bbmNotesStr,
                            $al->ar_number,
                            $al->so_number ?? '-',
                            $al->ar_date,
                            number_format($al->ar_total_amount, 0, ',', '.'),
                            number_format($al->amount, 0, ',', '.'),
                            number_format($al->balance_after, 0, ',', '.'),
                            $al->ar_status
                        ];
                    }
                }
            }

            return [
                'title' => 'Laporan Rincian Penerimaan Kas & Bank (BBM) Detail Alokasi Faktur AR',
                'headers' => $headers,
                'records' => $records,
                'rows' => $rows,
                'format' => 'detailed',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalMasuk,
                ],
                'excel_summary' => ['TOTAL KAS/BANK MASUK', '', '', '', '', '', '', '', '', '', number_format($totalMasuk, 0, ',', '.'), '', '', '', '', '', '', '', ''],
            ];
        } else {
            foreach ($records as $r) {
                $rows[] = [
                    $r->doc_number,
                    $r->receipt_type,
                    $r->ttk_number,
                    $r->receipt_date,
                    $r->customer_name,
                    $r->bank_name,
                    $r->account_number ?? '-',
                    $r->payment_method,
                    $r->cashier_name,
                    number_format($r->amount, 0, ',', '.'),
                    trim((string) ($r->bbm_notes ?? '')) ?: '-',
                ];
            }

            return [
                'title' => 'Laporan Rekapitulasi Penerimaan Kas & Bank (TTK Multi-AR & BBM)',
                'headers' => ['No. Dokumen BBM', 'Tipe BBM', 'Ref TTK', 'Tanggal Masuk', 'Toko Pelanggan', 'Kas / Bank Penerima', 'No. Rekening', 'Metode Bayar', 'Kasir Penerima', 'Total Nominal (Rp)', 'Catatan BBM'],
                'records' => $records,
                'rows' => $rows,
                'format' => 'summary',
                'summary' => [
                    'total_records' => count($records),
                    'total_amount' => $totalMasuk,
                ],
                'excel_summary' => ['TOTAL KAS/BANK MASUK', '', '', '', '', '', '', '', '', number_format($totalMasuk, 0, ',', '.'), ''],
            ];
        }
    }

    /**
     * Laporan Mutasi Stok Ringkas (Stok Awal | Masuk IN | Keluar OUT | Stok Akhir)
     * Dihitung akurat dari buku besar `stock_mutations` dan dikunci oleh TerritoryScope.
     */
    private function getStockData($start, $end, $tapId, $whId, ?int $perPage = null)
    {
        $query = DB::table('stock_mutations')
            ->join('warehouses', 'stock_mutations.warehouse_id', '=', 'warehouses.id')
            ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
            ->join('products', 'stock_mutations.product_id', '=', 'products.id')
            ->where('stock_mutations.date', '<=', $end)
            ->select(
                'stock_mutations.warehouse_id',
                'stock_mutations.product_id',
                'warehouses.name as warehouse_name',
                'warehouses.type as warehouse_type',
                'taps.name as tap_name',
                'products.sku as product_sku',
                'products.name as product_name',
                'products.uom',
                DB::raw("SUM(CASE WHEN stock_mutations.date < ? THEN (CASE WHEN stock_mutations.mutation_type = 'IN' THEN stock_mutations.quantity ELSE -stock_mutations.quantity END) ELSE 0 END) as opening_stock"),
                DB::raw("SUM(CASE WHEN stock_mutations.date BETWEEN ? AND ? AND stock_mutations.mutation_type = 'IN' THEN stock_mutations.quantity ELSE 0 END) as qty_in"),
                DB::raw("SUM(CASE WHEN stock_mutations.date BETWEEN ? AND ? AND stock_mutations.mutation_type = 'OUT' THEN stock_mutations.quantity ELSE 0 END) as qty_out")
            )
            ->addBinding([$start, $start, $end, $start, $end], 'select')
            ->groupBy(
                'stock_mutations.warehouse_id',
                'stock_mutations.product_id',
                'warehouses.name',
                'warehouses.type',
                'taps.name',
                'products.sku',
                'products.name',
                'products.uom'
            )
            ->orderBy('warehouses.name')
            ->orderBy('products.name');

        TerritoryScope::applyTapScope($query, 'warehouses.tap_id');
        TerritoryScope::applyWarehouseScope($query, 'stock_mutations.warehouse_id');

        if ($tapId !== 'ALL') $query->where('warehouses.tap_id', $tapId);
        if ($whId !== 'ALL') $query->where('stock_mutations.warehouse_id', $whId);

        if ($perPage !== null) {
            $agg = DB::query()
                ->fromSub((clone $query)->reorder(), 'stock_agg')
                ->selectRaw('COUNT(*) as total_records, COALESCE(SUM(opening_stock), 0) as total_opening, COALESCE(SUM(qty_in), 0) as total_in, COALESCE(SUM(qty_out), 0) as total_out')
                ->first();

            $paginator = DB::query()
                ->fromSub((clone $query)->reorder(), 'stock_page')
                ->orderBy('warehouse_name')
                ->orderBy('product_name')
                ->paginate($perPage)
                ->withQueryString();

            $paginator->getCollection()->transform(function ($r) {
                $r->opening_stock = (int) $r->opening_stock;
                $r->qty_in = (int) $r->qty_in;
                $r->qty_out = (int) $r->qty_out;
                $r->closing_stock = $r->opening_stock + $r->qty_in - $r->qty_out;
                return $r;
            });

            $totalOpening = (int) ($agg->total_opening ?? 0);
            $totalIn = (int) ($agg->total_in ?? 0);
            $totalOut = (int) ($agg->total_out ?? 0);
            $totalClosing = $totalOpening + $totalIn - $totalOut;

            return [
                'title' => 'Laporan Mutasi Stok Ringkas (Stok Awal - Masuk - Keluar - Stok Akhir)',
                'headers' => [],
                'records' => $paginator,
                'rows' => [],
                'summary' => [
                    'total_records' => (int) ($agg->total_records ?? 0),
                    'total_amount' => $totalClosing,
                    'total_opening' => $totalOpening,
                    'total_in' => $totalIn,
                    'total_out' => $totalOut,
                    'total_closing' => $totalClosing,
                ],
                'excel_summary' => [],
            ];
        }

        $records = $query->get()->map(function ($r) {
            $r->opening_stock = (int) $r->opening_stock;
            $r->qty_in = (int) $r->qty_in;
            $r->qty_out = (int) $r->qty_out;
            $r->closing_stock = $r->opening_stock + $r->qty_in - $r->qty_out;
            return $r;
        });

        $rows = [];
        $totalOpening = 0;
        $totalIn = 0;
        $totalOut = 0;
        $totalClosing = 0;

        foreach ($records as $r) {
            $totalOpening += $r->opening_stock;
            $totalIn += $r->qty_in;
            $totalOut += $r->qty_out;
            $totalClosing += $r->closing_stock;

            $rows[] = [
                $r->tap_name,
                "[{$r->warehouse_type}] {$r->warehouse_name}",
                $r->product_sku,
                $r->product_name,
                number_format($r->opening_stock, 0, ',', '.'),
                number_format($r->qty_in, 0, ',', '.'),
                number_format($r->qty_out, 0, ',', '.'),
                number_format($r->closing_stock, 0, ',', '.'),
            ];
        }

        return [
            'title' => 'Laporan Mutasi Stok Ringkas (Stok Awal - Masuk - Keluar - Stok Akhir)',
            'headers' => ['TAP', 'Gudang', 'SKU', 'Nama Produk', 'Stok Awal', 'Masuk (IN)', 'Keluar (OUT)', 'Stok Akhir'],
            'records' => $records,
            'rows' => $rows,
            'summary' => [
                'total_records' => count($records),
                'total_amount' => $totalClosing,
                'total_opening' => $totalOpening,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'total_closing' => $totalClosing,
            ],
            'excel_summary' => [
                'TOTAL STOK',
                '',
                '',
                '',
                number_format($totalOpening, 0, ',', '.'),
                number_format($totalIn, 0, ',', '.'),
                number_format($totalOut, 0, ',', '.'),
                number_format($totalClosing, 0, ',', '.'),
            ],
        ];
    }
}

