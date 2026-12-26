<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MasterExportController extends Controller
{
    /**
     * GET /master/export/{entity}
     * Export Excel (.xlsx) terpadu untuk seluruh 10 menu Master Data dengan menghormati filter aktif & TerritoryScope.
     */
    public function export(Request $request, string $entity)
    {
        return match (strtolower($entity)) {
            'organization' => $this->exportOrganization($request),
            'products' => $this->exportProducts($request),
            'programs' => $this->exportPrograms($request),
            'sales' => $this->exportSales($request),
            'customers' => $this->exportCustomers($request),
            'pjp' => $this->exportPjp($request),
            'banks' => $this->exportBanks($request),
            'vendors' => $this->exportVendors($request),
            'cutoffs' => $this->exportCutoffs($request),
            'so_descriptions' => $this->exportSoDescriptions($request),
            'users' => $this->exportUsers($request),
            default => abort(404, 'Jenis export master tidak dikenali.'),
        };
    }

    private function exportOrganization(Request $request)
    {
        $tab = strtolower(trim((string) $request->input('tab', 'warehouses')));
        $q = trim((string) $request->input('q', ''));
        $type = strtoupper(trim((string) $request->input('type', 'ALL')));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        if ($tab === 'areas') {
            $query = DB::table('areas')->orderBy('name');
            if ($status !== '' && $status !== 'ALL') {
                $query->where('status', $status);
            }
            if ($q !== '') {
                $like = "%{$q}%";
                $query->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like));
            }
            $rows = $query->get()->values()->map(fn ($r, $i) => [
                $i + 1, $r->code ?? '-', $r->name ?? '-', $r->status ?? 'ACTIVE',
            ])->all();

            return $this->streamStyledXlsx(
                'MASTER DATA AREA',
                $this->buildFilterSubtitle(['Tab: Area', $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
                ['No', 'Kode Area', 'Nama Area', 'Status'],
                $rows,
                'Master_Area_' . now()->format('Ymd_Hi') . '.xlsx'
            );
        }

        if ($tab === 'clusters') {
            $query = DB::table('clusters')
                ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
                ->select('clusters.*', 'areas.name as area_name')
                ->orderBy('clusters.name');
            $scope = TerritoryScope::for();
            if (!$scope['is_full_access'] && !empty($scope['cluster_ids'])) {
                $query->whereIn('clusters.id', $scope['cluster_ids']);
            }
            if ($status !== '' && $status !== 'ALL') {
                $query->where('clusters.status', $status);
            }
            if ($q !== '') {
                $like = "%{$q}%";
                $query->where(fn ($w) => $w->where('clusters.code', 'like', $like)->orWhere('clusters.name', 'like', $like)->orWhere('areas.name', 'like', $like));
            }
            $rows = $query->get()->values()->map(fn ($r, $i) => [
                $i + 1, $r->code ?? '-', $r->name ?? '-', $r->doc_code ?? '-', $r->area_name ?? '-', $r->status ?? 'ACTIVE',
            ])->all();

            return $this->streamStyledXlsx(
                'MASTER DATA CLUSTER',
                $this->buildFilterSubtitle(['Tab: Cluster', $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
                ['No', 'Kode Cluster', 'Nama Cluster', 'Kode Dokumen', 'Area', 'Status'],
                $rows,
                'Master_Cluster_' . now()->format('Ymd_Hi') . '.xlsx'
            );
        }

        if ($tab === 'taps') {
            $query = TerritoryScope::applyTapScope(
                DB::table('taps')
                    ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
                    ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
                    ->select('taps.*', 'clusters.name as cluster_name', 'areas.name as area_name'),
                'taps.id'
            )->orderBy('taps.name');
            if ($status !== '' && $status !== 'ALL') {
                $query->where('taps.status', $status);
            }
            if ($q !== '') {
                $like = "%{$q}%";
                $query->where(fn ($w) => $w->where('taps.code', 'like', $like)->orWhere('taps.name', 'like', $like)->orWhere('clusters.name', 'like', $like)->orWhere('taps.address', 'like', $like));
            }
            $rows = $query->get()->values()->map(fn ($r, $i) => [
                $i + 1, $r->code ?? '-', $r->name ?? '-', $r->cluster_name ?? '-', $r->area_name ?? '-', $r->address ?? '-', $r->status ?? 'ACTIVE',
            ])->all();

            return $this->streamStyledXlsx(
                'MASTER DATA TAP',
                $this->buildFilterSubtitle(['Tab: TAP', $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
                ['No', 'Kode TAP', 'Nama TAP', 'Cluster', 'Area', 'Alamat', 'Status'],
                $rows,
                'Master_TAP_' . now()->format('Ymd_Hi') . '.xlsx'
            );
        }

        // Default: Warehouses
        $query = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')
                ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
                ->leftJoin('sales', 'warehouses.sales_id', '=', 'sales.id')
                ->select('warehouses.*', 'taps.name as tap_name', 'clusters.name as cluster_name', 'areas.name as area_name', 'sales.name as sales_name'),
            'warehouses.id'
        )->orderBy('warehouses.type')->orderBy('warehouses.name');

        if ($type !== '' && $type !== 'ALL') {
            $query->where('warehouses.type', $type);
        }
        if ($status !== '' && $status !== 'ALL') {
            $query->where('warehouses.status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('warehouses.code', 'like', $like)
                ->orWhere('warehouses.name', 'like', $like)
                ->orWhere('taps.name', 'like', $like)
                ->orWhere('sales.name', 'like', $like));
        }

        $rows = $query->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->code ?? '-',
            $r->name ?? '-',
            $r->type ?? '-',
            $r->tap_name ?? '-',
            $r->cluster_name ?? '-',
            $r->sales_name ?: ($r->address ?? '-'),
            $r->status ?? 'ACTIVE',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER DATA GUDANG (WAREHOUSES)',
            $this->buildFilterSubtitle(['Tab: Gudang', $type !== 'ALL' ? "Tipe: {$type}" : null, $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Kode Gudang', 'Nama Gudang', 'Tipe', 'TAP Induk', 'Cluster', 'Sales Kanvas / Alamat', 'Status'],
            $rows,
            'Master_Gudang_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }

    private function exportProducts(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $category = trim((string) $request->input('category', 'ALL'));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        $hasClusterCol = Schema::hasColumn('products', 'cluster_id');
        $scope = TerritoryScope::for();

        $query = DB::table('products')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id');
        if ($hasClusterCol) {
            $query->leftJoin('clusters', 'products.cluster_id', '=', 'clusters.id');
            if (!$scope['is_full_access'] && !empty($scope['cluster_ids'])) {
                $query->where(fn ($w) => $w->whereIn('products.cluster_id', $scope['cluster_ids'])->orWhereNull('products.cluster_id'));
            } elseif (!empty($scope['active_cluster_id'])) {
                $cid = (int) $scope['active_cluster_id'];
                $query->where(fn ($w) => $w->where('products.cluster_id', $cid)->orWhereNull('products.cluster_id'));
            }
        }

        if ($category !== '' && $category !== 'ALL') {
            if (is_numeric($category)) {
                $query->where('products.category_id', (int) $category);
            } else {
                $query->where(fn ($w) => $w->where('products.type', $category)->orWhere('product_categories.name', $category));
            }
        }
        if ($status !== '' && $status !== 'ALL') {
            $query->where('products.status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('products.sku', 'like', $like)
                ->orWhere('products.name', 'like', $like)
                ->orWhere('product_categories.name', 'like', $like));
        }

        $selects = [
            'products.*',
            'product_categories.name as category_name',
        ];
        if ($hasClusterCol) {
            $selects[] = 'clusters.name as cluster_name';
        }

        $rows = $query->select($selects)->orderBy('products.name')->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->sku ?? '-',
            $r->name ?? '-',
            $r->category_name ?: ($r->type ?? '-'),
            $r->uom ?? 'PCS',
            (float) ($r->cost_price ?? 0),
            (float) ($r->selling_price ?? 0),
            $r->cluster_name ?? 'Global',
            $r->expired_date ?? '-',
            $r->status ?? 'ACTIVE',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER DATA PRODUK',
            $this->buildFilterSubtitle([$category !== 'ALL' ? "Kategori: {$category}" : null, $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'SKU', 'Nama Produk', 'Kategori', 'Satuan', 'Harga Modal (Rp)', 'Harga Jual (Rp)', 'Cluster', 'Expired Date', 'Status'],
            $rows,
            'Master_Produk_' . now()->format('Ymd_Hi') . '.xlsx',
            [6, 7]
        );
    }

    private function exportPrograms(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        $query = DB::table('programs')
            ->leftJoin('clusters', 'programs.cluster_id', '=', 'clusters.id')
            ->select('programs.*', 'clusters.name as cluster_name')
            ->orderByDesc('programs.id');

        $scope = TerritoryScope::for();
        if (Schema::hasColumn('programs', 'cluster_id')) {
            if (!$scope['is_full_access'] && !empty($scope['cluster_ids'])) {
                $query->where(fn ($w) => $w->whereIn('programs.cluster_id', $scope['cluster_ids'])->orWhereNull('programs.cluster_id'));
            } elseif (!empty($scope['active_cluster_id'])) {
                $cid = (int) $scope['active_cluster_id'];
                $query->where(fn ($w) => $w->where('programs.cluster_id', $cid)->orWhereNull('programs.cluster_id'));
            }
        }
        if ($status !== '' && $status !== 'ALL') {
            $query->where('programs.status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('programs.code', 'like', $like)->orWhere('programs.name', 'like', $like)->orWhere('programs.description', 'like', $like));
        }

        $programs = $query->get();
        $itemCounts = Schema::hasTable('program_items')
            ? DB::table('program_items')->select('program_id', DB::raw('COUNT(*) as cnt'))->groupBy('program_id')->pluck('cnt', 'program_id')
            : collect();

        $rows = $programs->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->code ?? '-',
            $r->name ?? '-',
            $r->cluster_name ?? 'Global',
            $r->start_date ?? '-',
            $r->end_date ?? '-',
            (int) ($itemCounts[$r->id] ?? 0),
            $r->description ?? '-',
            $r->status ?? 'ACTIVE',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER PROGRAM EVENT',
            $this->buildFilterSubtitle([$status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Kode Program', 'Nama Program', 'Cluster', 'Tanggal Mulai', 'Tanggal Selesai', 'Jumlah Item', 'Keterangan', 'Status'],
            $rows,
            'Master_Program_Event_' . now()->format('Ymd_Hi') . '.xlsx',
            [7]
        );
    }

    private function exportSales(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $tapId = trim((string) $request->input('tap_id', 'ALL'));
        $level = strtoupper(trim((string) $request->input('level', 'ALL')));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        $query = TerritoryScope::applyTapScope(
            DB::table('sales')
                ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->leftJoin('sales as spv', 'sales.supervisor_id', '=', 'spv.id')
                ->select('sales.*', 'taps.name as tap_name', 'clusters.name as cluster_name', 'spv.name as spv_name'),
            'sales.tap_id'
        )->orderBy('sales.name');

        if ($tapId !== '' && $tapId !== 'ALL' && is_numeric($tapId)) {
            $query->where('sales.tap_id', (int) $tapId);
        }
        if ($level !== '' && $level !== 'ALL') {
            $query->where('sales.sales_level', $level);
        }
        if ($status !== '' && $status !== 'ALL') {
            $query->where('sales.status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('sales.code', 'like', $like)
                ->orWhere('sales.name', 'like', $like)
                ->orWhere('sales.phone', 'like', $like)
                ->orWhere('sales.email', 'like', $like)
                ->orWhere('taps.name', 'like', $like));
        }

        $rows = $query->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->code ?? '-',
            $r->name ?? '-',
            $r->sales_level ?? 'SALES',
            $r->sales_type ?? '-',
            $r->tap_name ?? '-',
            $r->cluster_name ?? '-',
            $r->spv_name ?? '-',
            $r->phone ?? '-',
            $r->email ?? '-',
            $r->status ?? 'ACTIVE',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER DATA TIM SALES',
            $this->buildFilterSubtitle([$tapId !== 'ALL' ? "TAP ID: {$tapId}" : null, $level !== 'ALL' ? "Level: {$level}" : null, $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Kode Sales', 'Nama Sales', 'Level', 'Tipe Sales', 'TAP', 'Cluster', 'Supervisor (SPV)', 'Telepon', 'Email', 'Status'],
            $rows,
            'Master_Sales_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }

    private function exportCustomers(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $tapId = trim((string) $request->input('tap_id', 'ALL'));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        $query = TerritoryScope::applyTapScope(
            DB::table('customers')
                ->leftJoin('taps', 'customers.tap_id', '=', 'taps.id')
                ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->leftJoin('sales', 'customers.sales_id', '=', 'sales.id')
                ->select('customers.*', 'taps.name as tap_name', 'clusters.name as cluster_name', 'sales.name as sales_name'),
            'customers.tap_id'
        )->orderBy('customers.name');

        if ($tapId !== '' && $tapId !== 'ALL' && is_numeric($tapId)) {
            $query->where('customers.tap_id', (int) $tapId);
        }
        if ($status !== '' && $status !== 'ALL') {
            $query->where('customers.status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('customers.code', 'like', $like)
                ->orWhere('customers.name', 'like', $like)
                ->orWhere('customers.nomor_rs', 'like', $like)
                ->orWhere('customers.digipos_id', 'like', $like)
                ->orWhere('customers.owner_name', 'like', $like)
                ->orWhere('customers.phone', 'like', $like)
                ->orWhere('taps.name', 'like', $like));
        }

        $rows = $query->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->code ?? '-',
            $r->name ?? '-',
            $r->nomor_rs ?? '-',
            $r->digipos_id ?? '-',
            $r->owner_name ?? '-',
            $r->phone ?? '-',
            $r->tap_name ?? '-',
            $r->cluster_name ?? '-',
            $r->sales_name ?? '-',
            (float) ($r->credit_limit ?? 0),
            $r->address ?? '-',
            $r->status ?? 'ACTIVE',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER DATA OUTLET / CUSTOMER',
            $this->buildFilterSubtitle([$tapId !== 'ALL' ? "TAP ID: {$tapId}" : null, $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Kode Outlet', 'Nama Outlet', 'No. RS', 'Digipos ID', 'Pemilik / PIC', 'Telepon', 'TAP', 'Cluster', 'Sales', 'Limit Kredit (Rp)', 'Alamat', 'Status'],
            $rows,
            'Master_Outlet_' . now()->format('Ymd_Hi') . '.xlsx',
            [11]
        );
    }

    private function exportPjp(Request $request)
    {
        $salesId = trim((string) $request->input('sales_id', 'ALL'));
        $day = strtoupper(trim((string) $request->input('day', 'ALL')));
        $tapId = trim((string) $request->input('tap_id', 'ALL'));
        $search = trim((string) $request->input('search', $request->input('q', '')));

        $query = DB::table('customer_pjps')
            ->join('sales', 'customer_pjps.sales_id', '=', 'sales.id')
            ->join('customers', 'customer_pjps.customer_id', '=', 'customers.id')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->select(
                'customer_pjps.*',
                'sales.code as sales_code',
                'sales.name as sales_name',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'customers.nomor_rs',
                'taps.name as tap_name',
                'clusters.name as cluster_name'
            );

        TerritoryScope::applyTapScope($query, 'sales.tap_id');

        if ($salesId !== '' && $salesId !== 'ALL' && is_numeric($salesId)) {
            $query->where('customer_pjps.sales_id', (int) $salesId);
        }
        if ($day !== '' && $day !== 'ALL') {
            $query->where('customer_pjps.day', $day);
        }
        if ($tapId !== '' && $tapId !== 'ALL' && is_numeric($tapId)) {
            $query->where('sales.tap_id', (int) $tapId);
        }
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(fn ($w) => $w->where('customers.name', 'like', $like)
                ->orWhere('customers.code', 'like', $like)
                ->orWhere('sales.name', 'like', $like)
                ->orWhere('sales.code', 'like', $like)
                ->orWhere('customer_pjps.notes', 'like', $like));
        }

        $rows = $query->orderBy('sales.name')->orderBy('customer_pjps.day')->orderBy('customers.name')->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->sales_code ?? '-',
            $r->sales_name ?? '-',
            $r->customer_code ?? '-',
            $r->customer_name ?? '-',
            $r->nomor_rs ?? '-',
            $r->day ?? '-',
            $r->tap_name ?? '-',
            $r->cluster_name ?? '-',
            $r->notes ?? '-',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER RENCANA KUNJUNGAN SALES (PJP)',
            $this->buildFilterSubtitle([$salesId !== 'ALL' ? "Sales ID: {$salesId}" : null, $day !== 'ALL' ? "Hari: {$day}" : null, $tapId !== 'ALL' ? "TAP ID: {$tapId}" : null, $search !== '' ? "Cari: {$search}" : null]),
            ['No', 'Kode Sales', 'Nama Sales', 'Kode Outlet', 'Nama Outlet', 'No. RS', 'Hari Kunjungan', 'TAP', 'Cluster', 'Catatan'],
            $rows,
            'Master_PJP_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }

    private function exportBanks(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        $query = DB::table('company_banks')->orderBy('bank_name');
        if ($status !== '' && $status !== 'ALL') {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('bank_name', 'like', $like)->orWhere('account_number', 'like', $like)->orWhere('account_holder', 'like', $like));
        }

        $rows = $query->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->bank_name ?? '-',
            $r->account_number ?? '-',
            $r->account_holder ?? '-',
            $r->account_type ?? 'BANK',
            $r->branch ?? '-',
            $r->status ?? 'ACTIVE',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER REKENING BANK PERUSAHAAN',
            $this->buildFilterSubtitle([$status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Nama Bank', 'No. Rekening', 'Atas Nama', 'Tipe Akun', 'Cabang', 'Status'],
            $rows,
            'Master_Rekening_Bank_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }

    private function exportVendors(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        $query = DB::table('vendors')->orderBy('name');
        if ($status !== '' && $status !== 'ALL') {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('contact_person', 'like', $like));
        }

        $rows = $query->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->code ?? '-',
            $r->name ?? '-',
            $r->contact_person ?? '-',
            $r->phone ?? '-',
            $r->email ?? '-',
            $r->address ?? '-',
            $r->status ?? 'ACTIVE',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER DATA VENDOR / PRINCIPAL',
            $this->buildFilterSubtitle([$status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Kode Vendor', 'Nama Vendor', 'PIC / Kontak', 'Telepon', 'Email', 'Alamat', 'Status'],
            $rows,
            'Master_Vendor_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }

    private function exportCutoffs(Request $request)
    {
        $q = trim((string) $request->input('q', ''));

        $query = DB::table('clusters')
            ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
            ->leftJoin('cluster_so_cutoffs', 'clusters.id', '=', 'cluster_so_cutoffs.cluster_id')
            ->select(
                'clusters.code as cluster_code',
                'clusters.name as cluster_name',
                'areas.name as area_name',
                'cluster_so_cutoffs.close_time',
                'cluster_so_cutoffs.is_force_closed',
                'cluster_so_cutoffs.is_active',
                'cluster_so_cutoffs.notes'
            )
            ->orderBy('clusters.name');

        $scope = TerritoryScope::for();
        if (!$scope['is_full_access'] && !empty($scope['cluster_ids'])) {
            $query->whereIn('clusters.id', $scope['cluster_ids']);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('clusters.name', 'like', $like)->orWhere('clusters.code', 'like', $like)->orWhere('areas.name', 'like', $like));
        }

        $rows = $query->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->cluster_code ?? '-',
            $r->cluster_name ?? '-',
            $r->area_name ?? '-',
            $r->close_time ? substr((string) $r->close_time, 0, 5) . ' WIB' : '17:00 WIB',
            !empty($r->is_force_closed) ? 'DITUTUP PAKSA' : 'NORMAL',
            ($r->is_active ?? 1) ? 'AKTIF' : 'NONAKTIF',
            $r->notes ?? '-',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER JAM CLOSE SO (CUTOFF CLUSTER)',
            $this->buildFilterSubtitle([$q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Kode Cluster', 'Nama Cluster', 'Area', 'Jam Cutoff SO', 'Force Close', 'Status', 'Catatan'],
            $rows,
            'Master_Cutoff_SO_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }

    private function exportUsers(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $roleId = trim((string) $request->input('role_id', 'ALL'));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));

        $query = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->leftJoin('sales', 'users.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'users.tap_id', '=', 'taps.id')
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.is_active',
                'users.has_full_access',
                'roles.name as role_name',
                'sales.code as sales_code',
                'sales.name as sales_name',
                'taps.name as tap_name',
                'users.created_at'
            )
            ->orderBy('users.name');

        if ($roleId !== '' && $roleId !== 'ALL' && is_numeric($roleId)) {
            $query->where('users.role_id', (int) $roleId);
        }
        if ($status === 'ACTIVE') {
            $query->where('users.is_active', 1);
        } elseif ($status === 'INACTIVE') {
            $query->where('users.is_active', 0);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('users.name', 'like', $like)
                ->orWhere('users.email', 'like', $like)
                ->orWhere('roles.name', 'like', $like)
                ->orWhere('sales.name', 'like', $like));
        }

        $rows = $query->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->name ?? '-',
            $r->email ?? '-',
            $r->role_name ?? '-',
            $r->sales_name ? "{$r->sales_name} [{$r->sales_code}]" : '-',
            $r->tap_name ?? '-',
            !empty($r->has_full_access) ? 'FULL ACCESS' : 'SCOPED',
            !empty($r->is_active) ? 'ACTIVE' : 'INACTIVE',
            $r->created_at ? date('d/m/Y H:i', strtotime($r->created_at)) : '-',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER PENGGUNA / AKUN SISTEM',
            $this->buildFilterSubtitle([$roleId !== 'ALL' ? "Role ID: {$roleId}" : null, $status !== 'ALL' ? "Status: {$status}" : null, $q !== '' ? "Cari: {$q}" : null]),
            ['No', 'Nama Lengkap', 'Email / Login', 'Role', 'Terhubung ke Sales', 'TAP Default', 'Cakupan Wilayah', 'Status', 'Dibuat'],
            $rows,
            'Master_Pengguna_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }

    private function buildFilterSubtitle(array $parts): string
    {
        $clean = array_values(array_filter($parts, fn ($v) => $v !== null && trim((string) $v) !== ''));
        $filterStr = !empty($clean) ? implode(' | ', $clean) : 'Semua Data';
        return 'Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB   •   Filter: ' . $filterStr;
    }

    /**
     * Helper terpadu untuk menghasilkan file Excel (.xlsx) bergaya seragam & rapi.
     */
    private function streamStyledXlsx(
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        string $filename,
        array $numericColIndexes = []
    ) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Master');

        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', $title . ' — PT WAHANA PUTRA YUDHA');
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('0F172A');

        $sheet->setCellValue('A2', $subtitle . '   •   Total: ' . count($rows) . ' baris');
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9.5)->getColor()->setRGB('475569');

        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(23);

        $rowNum = 5;
        foreach ($rows as $idx => $row) {
            $sheet->fromArray($row, null, "A{$rowNum}");
            if ($idx % 2 === 1) {
                $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }
            $rowNum++;
        }

        if ($rowNum > 5) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("A5:{$lastCol}{$lastDataRow}")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setRGB('E2E8F0');
            $sheet->getStyle("A5:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            foreach ($numericColIndexes as $colIdx) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->getStyle("{$colLetter}5:{$colLetter}{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("{$colLetter}5:{$colLetter}{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
        }

        for ($c = 1; $c <= $colCount; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }
        $sheet->freezePane('A5');

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function exportSoDescriptions(Request $request)
    {
        $clusterId = trim((string) $request->input('cluster_id', 'ALL'));
        $status = strtoupper(trim((string) $request->input('status', 'ALL')));
        $q = trim((string) $request->input('q', ''));

        $query = DB::table('so_descriptions')
            ->join('clusters', 'so_descriptions.cluster_id', '=', 'clusters.id')
            ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
            ->select(
                'so_descriptions.*',
                'clusters.name as cluster_name',
                'areas.name as area_name'
            );

        TerritoryScope::applyClusterScope($query, 'so_descriptions.cluster_id');

        if ($clusterId !== '' && $clusterId !== 'ALL' && is_numeric($clusterId)) {
            $query->where('so_descriptions.cluster_id', (int) $clusterId);
        }
        if (in_array($status, ['ACTIVE', 'INACTIVE'], true)) {
            $query->where('so_descriptions.status', $status);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->where('so_descriptions.name', 'like', $like)
                ->orWhere('so_descriptions.code', 'like', $like)
                ->orWhere('clusters.name', 'like', $like));
        }

        $rows = $query->orderBy('clusters.name')->orderBy('so_descriptions.name')->get()->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->code ?? '-',
            $r->name ?? '-',
            $r->cluster_name ?? '-',
            $r->area_name ?? '-',
            $r->status ?? 'ACTIVE',
            $r->created_by ?? '-',
            $r->updated_by ?? '-',
        ])->all();

        return $this->streamStyledXlsx(
            'MASTER DESKRIPSI SALES ORDER (SO)',
            $this->buildFilterSubtitle([
                $clusterId !== 'ALL' ? "Cluster ID: {$clusterId}" : null,
                $status !== 'ALL' ? "Status: {$status}" : null,
                $q !== '' ? "Cari: {$q}" : null,
            ]),
            ['No', 'Kode', 'Deskripsi SO', 'Cluster', 'Area', 'Status', 'Dibuat Oleh', 'Diubah Oleh'],
            $rows,
            'Master_Deskripsi_SO_' . now()->format('Ymd_Hi') . '.xlsx'
        );
    }
}
