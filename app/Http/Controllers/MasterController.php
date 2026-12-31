<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\AuditStamp;
use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MasterController extends Controller
{
    public function organization()
    {
        // Ambil data sesuai cakupan wilayah & gudang user (user_has_areas_clusters_taps_warehouses)
        $areas = TerritoryScope::applyAreaScope(
            DB::table('areas')->orderBy('id'),
            'areas.id'
        )->get();

        $clusters = TerritoryScope::applyClusterScope(
            DB::table('clusters')
                ->join('areas', 'clusters.area_id', '=', 'areas.id')
                ->select('clusters.*', 'areas.name as area_name', 'areas.code as area_code')
                ->orderBy('clusters.id'),
            'clusters.id'
        )->get();

        $taps = TerritoryScope::applyTapScope(
            DB::table('taps')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->join('areas', 'clusters.area_id', '=', 'areas.id')
                ->select(
                    'taps.*',
                    'clusters.name as cluster_name',
                    'clusters.code as cluster_code',
                    'clusters.area_id',
                    'areas.name as area_name',
                    'areas.code as area_code'
                )
                ->orderBy('taps.id'),
            'taps.id'
        )->get();

        $warehouses = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')
                ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->join('areas', 'clusters.area_id', '=', 'areas.id')
                ->leftJoin('sales', 'warehouses.sales_id', '=', 'sales.id')
                ->select(
                    'warehouses.*',
                    'taps.name as tap_name',
                    'taps.code as tap_code',
                    'taps.cluster_id',
                    'clusters.name as cluster_name',
                    'clusters.code as cluster_code',
                    'clusters.area_id',
                    'areas.name as area_name',
                    'areas.code as area_code',
                    'sales.name as sales_name',
                    'sales.code as sales_code'
                )
                ->orderBy('warehouses.id'),
            'warehouses.id'
        )->get();

        $salesList = TerritoryScope::applyTapScope(
            DB::table('sales')->where('status', 'ACTIVE')->orderBy('name'),
            'sales.tap_id'
        )->get()->unique('id')->values();

        return view('master.organization', compact('areas', 'clusters', 'taps', 'warehouses', 'salesList'));
    }

    public function updateClusterDocCode(Request $request, $id)
    {
        $request->validate([
            'doc_code' => 'required|string|max:10',
        ]);

        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) $request->input('doc_code'))));
        if ($clean === '') {
            return redirect()->route('master.organization', ['tab' => 'clusters'])
                ->with('error', 'Kode dokumen cluster wajib diisi huruf/angka (contoh: BGR).');
        }

        $cluster = DB::table('clusters')->where('id', $id)->first();
        if (!$cluster) {
            return redirect()->route('master.organization', ['tab' => 'clusters'])
                ->with('error', 'Cluster tidak ditemukan.');
        }

        DB::table('clusters')->where('id', $id)->update(AuditStamp::onUpdate('clusters', [
            'doc_code' => substr($clean, 0, 10),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.organization', ['tab' => 'clusters'])
            ->with('success', "Kode dokumen [{$cluster->name}] diperbarui menjadi {$clean}.");
    }

    public function storeWarehouse(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:warehouses,code',
            'name' => 'required|string|max:150',
            'type' => 'required|in:MAIN,INVENTORY,SALES',
            'tap_id' => 'required|exists:taps,id',
            'sales_id' => 'nullable|required_if:type,SALES|exists:sales,id',
            'address' => 'nullable|string|max:500',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        if (!TerritoryScope::canAccessTap((int) $request->tap_id)) {
            return redirect()->route('master.organization', ['tab' => 'warehouses'])
                ->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk TAP tersebut.');
        }

        DB::table('warehouses')->insert(AuditStamp::onCreate('warehouses', [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'type' => $request->type,
            'tap_id' => $request->tap_id,
            'sales_id' => $request->type === 'SALES' ? $request->sales_id : null,
            'address' => $request->address ? trim($request->address) : null,
            'status' => $request->status ?? 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.organization', ['tab' => 'warehouses'])
            ->with('success', 'Gudang baru ' . $request->name . ' (' . strtoupper(trim($request->code)) . ') berhasil ditambahkan!');
    }

    public function updateWarehouse(Request $request, $id)
    {
        $warehouse = DB::table('warehouses')->where('id', $id)->first();
        if (!$warehouse) {
            return redirect()->route('master.organization', ['tab' => 'warehouses'])
                ->with('error', 'Gudang tidak ditemukan!');
        }

        if (!TerritoryScope::canAccessWarehouse((int) $id)) {
            return redirect()->route('master.organization', ['tab' => 'warehouses'])
                ->with('error', 'Akses ditolak: Gudang ini di luar cakupan wilayah Anda.');
        }

        $request->validate([
            'code' => 'required|string|max:50|unique:warehouses,code,' . $id,
            'name' => 'required|string|max:150',
            'type' => 'required|in:MAIN,INVENTORY,SALES',
            'tap_id' => 'required|exists:taps,id',
            'sales_id' => 'nullable|required_if:type,SALES|exists:sales,id',
            'address' => 'nullable|string|max:500',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        if (!TerritoryScope::canAccessTap((int) $request->tap_id)) {
            return redirect()->route('master.organization', ['tab' => 'warehouses'])
                ->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi untuk TAP tujuan.');
        }

        DB::table('warehouses')->where('id', $id)->update(AuditStamp::onUpdate('warehouses', [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'type' => $request->type,
            'tap_id' => $request->tap_id,
            'sales_id' => $request->type === 'SALES' ? $request->sales_id : null,
            'address' => $request->address ? trim($request->address) : null,
            'status' => $request->status,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.organization', ['tab' => 'warehouses'])
            ->with('success', 'Data gudang ' . $request->name . ' berhasil diperbarui!');
    }

    public function products(Request $request)
    {
        $iccidEnabled = (bool) config('erp.enable_iccid', false);
        $scope = TerritoryScope::for();
        $hasClusterCol = \Illuminate\Support\Facades\Schema::hasColumn('products', 'cluster_id');

        $filterType = trim((string) $request->query('type', ''));
        $filterCluster = trim((string) $request->query('cluster_id', ''));
        $filterConsignment = (string) $request->query('consignment', 'ALL');
        $filterTracking = (string) $request->query('tracking', 'ALL');
        $search = trim((string) $request->query('search', ''));
        $perPageRaw = (int) $request->query('per_page', 15);
        $perPage = in_array($perPageRaw, [10, 15, 25, 50, 100], true) ? $perPageRaw : 15;

        $baseProductScope = function ($q) use ($hasClusterCol, $scope) {
            if ($hasClusterCol && !$scope['is_full_access']) {
                $q->where(function ($sub) use ($scope) {
                    $sub->whereNull('products.cluster_id');
                    if (!empty($scope['cluster_ids'])) {
                        $sub->orWhereIn('products.cluster_id', $scope['cluster_ids']);
                    }
                });
            }
        };

        $totalProductsCount = DB::table('products')->where($baseProductScope)->count();

        $productQuery = DB::table('products')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->where($baseProductScope);

        if ($hasClusterCol) {
            $productQuery->leftJoin('clusters', 'products.cluster_id', '=', 'clusters.id')
                ->select(
                    'products.*',
                    'product_categories.name as category_name',
                    'product_categories.code as category_code',
                    'clusters.name as cluster_name'
                );
        } else {
            $productQuery->select(
                'products.*',
                'product_categories.name as category_name',
                'product_categories.code as category_code',
                DB::raw('NULL as cluster_name')
            );
        }

        if ($filterType !== '') {
            $productQuery->where(function ($q) use ($filterType) {
                $q->where('product_categories.code', $filterType)
                    ->orWhere('products.type', $filterType);
            });
        }

        if ($hasClusterCol && $filterCluster !== '') {
            if ($filterCluster === 'GLOBAL') {
                $productQuery->whereNull('products.cluster_id');
            } else {
                $productQuery->where('products.cluster_id', (int) $filterCluster);
            }
        }

        if ($filterConsignment === '1' || $filterConsignment === '0') {
            $productQuery->where('products.is_consignment', (int) $filterConsignment);
        }

        if ($iccidEnabled && in_array($filterTracking, ['QUANTITY', 'ICCID'], true)) {
            $productQuery->where('products.tracking_method', $filterTracking);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $productQuery->where(function ($q) use ($like, $hasClusterCol) {
                $q->where('products.name', 'like', $like)
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhere('products.item_code_telkomsel', 'like', $like)
                    ->orWhere('products.denom', 'like', $like)
                    ->orWhere('product_categories.name', 'like', $like);
                if ($hasClusterCol) {
                    $q->orWhere('clusters.name', 'like', $like);
                }
            });
        }

        $products = $productQuery
            ->orderBy('products.id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        // Daftar ringan produk aktif untuk dropdown modal Harga Wilayah (Tab 3)
        $priceModalProducts = DB::table('products')
            ->where('products.status', 'ACTIVE')
            ->where($baseProductScope)
            ->select('products.id', 'products.sku', 'products.name')
            ->orderBy('products.name')
            ->get();

        $productTypes = DB::table('product_categories')
            ->leftJoin('products', 'product_categories.id', '=', 'products.category_id')
            ->select(
                'product_categories.*',
                DB::raw('count(products.id) as products_count')
            )
            ->groupBy(
                'product_categories.id',
                'product_categories.name',
                'product_categories.code',
                'product_categories.description',
                'product_categories.status',
                'product_categories.created_at',
                'product_categories.updated_at'
            )
            ->orderBy('product_categories.name')
            ->get();

        $priceQuery = DB::table('product_prices')
            ->join('products', 'product_prices.product_id', '=', 'products.id')
            ->leftJoin('areas', 'product_prices.area_id', '=', 'areas.id')
            ->leftJoin('clusters', 'product_prices.cluster_id', '=', 'clusters.id')
            ->leftJoin('taps', 'product_prices.tap_id', '=', 'taps.id')
            ->select(
                'product_prices.*',
                'products.sku as product_sku',
                'products.name as product_name',
                'products.cost_price as default_cost_price',
                'products.selling_price as default_selling_price',
                'areas.name as area_name',
                'clusters.name as cluster_name',
                'clusters.area_id as cluster_area_id',
                'taps.name as tap_name',
                'taps.cluster_id as tap_cluster_id'
            );

        if (!$scope['is_full_access']) {
            $priceQuery->where(function ($q) use ($scope) {
                $hasAny = false;
                if (!empty($scope['tap_ids'])) {
                    $q->orWhereIn('product_prices.tap_id', $scope['tap_ids']);
                    $hasAny = true;
                }
                if (!empty($scope['cluster_ids'])) {
                    $q->orWhere(function ($sub) use ($scope) {
                        $sub->whereNull('product_prices.tap_id')
                            ->whereIn('product_prices.cluster_id', $scope['cluster_ids']);
                    });
                    $hasAny = true;
                }
                if (!empty($scope['area_ids'])) {
                    $q->orWhere(function ($sub) use ($scope) {
                        $sub->whereNull('product_prices.tap_id')
                            ->whereNull('product_prices.cluster_id')
                            ->whereIn('product_prices.area_id', $scope['area_ids']);
                    });
                    $hasAny = true;
                }
                if (!$hasAny) {
                    $q->whereRaw('1 = 0');
                }
            });
        }

        $productPrices = $priceQuery->orderBy('product_prices.id', 'desc')->get();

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

        return view('master.products', compact(
            'products',
            'totalProductsCount',
            'priceModalProducts',
            'productTypes',
            'productPrices',
            'areas',
            'clusters',
            'taps',
            'iccidEnabled',
            'filterType',
            'filterCluster',
            'filterConsignment',
            'filterTracking',
            'search',
            'perPage'
        ));
    }

    public function storeProduct(Request $request)
    {
        $iccidEnabled = (bool) config('erp.enable_iccid', false);

        $request->validate([
            'sku' => 'required|string|max:60|unique:products,sku',
            'item_code_telkomsel' => 'nullable|string|max:100',
            'name' => 'required|string|max:180',
            'category_id' => 'nullable|exists:product_categories,id',
            'cluster_id' => 'nullable|exists:clusters,id',
            'type' => 'nullable|string|max:50',
            'denom' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:1000',
            'tracking_method' => 'nullable|in:ICCID,QUANTITY',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'special_price' => 'nullable|numeric|min:0',
            'uom' => 'required|string|max:20',
            'min_stock' => 'nullable|integer|min:0',
            'tax_alias' => 'nullable|string|max:150',
            'activation_date' => 'nullable|date',
            'expired_date' => 'nullable|date',
        ]);

        // Ambil kode tipe dari product_categories jika category_id dipilih
        $typeCode = $request->type ?: 'SA';
        if ($request->filled('category_id')) {
            $cat = DB::table('product_categories')->where('id', $request->category_id)->first();
            if ($cat) {
                $typeCode = $cat->code;
            }
        }

        // Kunci ICCID sesuai feature flag .env (ERP_ENABLE_ICCID)
        $trackingMethod = $iccidEnabled
            ? ($request->input('tracking_method', 'QUANTITY') ?: 'QUANTITY')
            : 'QUANTITY';

        if ($request->filled('cluster_id') && !TerritoryScope::canAccessCluster((int) $request->cluster_id)) {
            return redirect()->route('master.products')->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk Cluster tersebut.');
        }

        $insertData = [
            'category_id' => $request->category_id,
            'sku' => strtoupper(trim($request->sku)),
            'item_code_telkomsel' => $request->item_code_telkomsel,
            'name' => trim($request->name),
            'type' => $typeCode,
            'denom' => $request->denom,
            'description' => $request->description,
            'tracking_method' => $trackingMethod,
            'cost_price' => $request->cost_price,
            'selling_price' => $request->selling_price,
            'special_price' => $request->special_price ?? 0,
            'uom' => strtoupper(trim($request->uom)),
            'is_consignment' => $request->boolean('is_consignment'),
            'is_virtual' => $request->boolean('is_virtual'),
            'is_ppn' => $request->has('is_ppn') ? $request->boolean('is_ppn') : null,
            'tax_alias' => $request->tax_alias,
            'min_stock' => $request->min_stock ?? 0,
            'activation_date' => $request->activation_date ?: null,
            'expired_date' => $request->expired_date ?: null,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'cluster_id')) {
            $insertData['cluster_id'] = $request->filled('cluster_id') ? (int) $request->cluster_id : null;
        }
        DB::table('products')->insert(AuditStamp::onCreate('products', $insertData));

        return redirect()->route('master.products')->with('success', "Produk [{$request->sku}] {$request->name} berhasil ditambahkan.");
    }

    public function updateProduct(Request $request, $id)
    {
        $iccidEnabled = (bool) config('erp.enable_iccid', false);

        $request->validate([
            'sku' => "required|string|max:60|unique:products,sku,{$id}",
            'item_code_telkomsel' => 'nullable|string|max:100',
            'name' => 'required|string|max:180',
            'category_id' => 'nullable|exists:product_categories,id',
            'cluster_id' => 'nullable|exists:clusters,id',
            'type' => 'nullable|string|max:50',
            'denom' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:1000',
            'tracking_method' => 'nullable|in:ICCID,QUANTITY',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'special_price' => 'nullable|numeric|min:0',
            'uom' => 'required|string|max:20',
            'min_stock' => 'nullable|integer|min:0',
            'tax_alias' => 'nullable|string|max:150',
            'activation_date' => 'nullable|date',
            'expired_date' => 'nullable|date',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        $typeCode = $request->type ?: 'SA';
        if ($request->filled('category_id')) {
            $cat = DB::table('product_categories')->where('id', $request->category_id)->first();
            if ($cat) {
                $typeCode = $cat->code;
            }
        }

        $updateData = [
            'category_id' => $request->category_id,
            'sku' => strtoupper(trim($request->sku)),
            'item_code_telkomsel' => $request->item_code_telkomsel,
            'name' => trim($request->name),
            'type' => $typeCode,
            'denom' => $request->denom,
            'description' => $request->description,
            'cost_price' => $request->cost_price,
            'selling_price' => $request->selling_price,
            'special_price' => $request->special_price ?? 0,
            'uom' => strtoupper(trim($request->uom)),
            'is_consignment' => $request->boolean('is_consignment'),
            'is_virtual' => $request->boolean('is_virtual'),
            'is_ppn' => $request->has('is_ppn') ? $request->boolean('is_ppn') : null,
            'tax_alias' => $request->tax_alias,
            'min_stock' => $request->min_stock ?? 0,
            'activation_date' => $request->activation_date ?: null,
            'expired_date' => $request->expired_date ?: null,
            'status' => $request->status,
            'updated_at' => now(),
        ];

        if ($request->filled('cluster_id') && !TerritoryScope::canAccessCluster((int) $request->cluster_id)) {
            return redirect()->route('master.products')->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk Cluster tersebut.');
        }

        // Kunci ICCID jika feature flag OFF
        $updateData['tracking_method'] = $iccidEnabled
            ? ($request->input('tracking_method', 'QUANTITY') ?: 'QUANTITY')
            : 'QUANTITY';

        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'cluster_id')) {
            $updateData['cluster_id'] = $request->filled('cluster_id') ? (int) $request->cluster_id : null;
        }

        DB::table('products')->where('id', $id)->update(AuditStamp::onUpdate('products', $updateData));

        return redirect()->route('master.products')->with('success', "Produk [{$request->sku}] {$request->name} berhasil diperbarui.");
    }

    public function storeProductType(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:30|unique:product_categories,code',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
        ]);

        DB::table('product_categories')->insert(AuditStamp::onCreate('product_categories', [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'description' => $request->description,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.products', ['tab' => 'types'])->with('success', "Tipe Produk [{$request->code}] {$request->name} berhasil ditambahkan.");
    }

    public function updateProductType(Request $request, $id)
    {
        $request->validate([
            'code' => "required|string|max:30|unique:product_categories,code,{$id}",
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        DB::table('product_categories')->where('id', $id)->update(AuditStamp::onUpdate('product_categories', [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'description' => $request->description,
            'status' => $request->status,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.products', ['tab' => 'types'])->with('success', "Tipe Produk [{$request->code}] berhasil diperbarui.");
    }

    public function storeProductPrice(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'area_id' => 'nullable|exists:areas,id',
            'cluster_id' => 'nullable|exists:clusters,id',
            'tap_id' => 'nullable|exists:taps,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'special_price' => 'nullable|numeric|min:0',
        ]);

        if (!$request->filled('area_id') && !$request->filled('cluster_id') && !$request->filled('tap_id')) {
            return redirect()->route('master.products', ['tab' => 'prices'])->with('error', 'Pilih minimal satu wilayah (Area, Cluster, atau TAP).');
        }

        $areaId = $request->area_id ?: null;
        $clusterId = $request->cluster_id ?: null;
        $tapId = $request->tap_id ?: null;

        // Auto-lengkapi parent wilayah agar konsisten
        if ($tapId && !$clusterId) {
            $tap = DB::table('taps')->where('id', $tapId)->first();
            if ($tap) $clusterId = $tap->cluster_id;
        }
        if ($clusterId && !$areaId) {
            $cls = DB::table('clusters')->where('id', $clusterId)->first();
            if ($cls) $areaId = $cls->area_id;
        }

        if (!TerritoryScope::canAccessTerritory($areaId ? (int) $areaId : null, $clusterId ? (int) $clusterId : null, $tapId ? (int) $tapId : null)) {
            return redirect()->route('master.products', ['tab' => 'prices'])->with('error', 'Akses ditolak: Wilayah yang dipilih di luar otorisasi Anda.');
        }

        DB::table('product_prices')->insert(AuditStamp::onCreate('product_prices', [
            'product_id' => $request->product_id,
            'area_id' => $areaId,
            'cluster_id' => $clusterId,
            'tap_id' => $tapId,
            'cost_price' => $request->cost_price,
            'selling_price' => $request->selling_price,
            'special_price' => $request->special_price ?? 0,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.products', ['tab' => 'prices'])->with('success', 'Setting harga wilayah berhasil ditambahkan.');
    }

    public function updateProductPrice(Request $request, $id)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'area_id' => 'nullable|exists:areas,id',
            'cluster_id' => 'nullable|exists:clusters,id',
            'tap_id' => 'nullable|exists:taps,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'special_price' => 'nullable|numeric|min:0',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        $areaId = $request->area_id ?: null;
        $clusterId = $request->cluster_id ?: null;
        $tapId = $request->tap_id ?: null;

        if ($tapId && !$clusterId) {
            $tap = DB::table('taps')->where('id', $tapId)->first();
            if ($tap) $clusterId = $tap->cluster_id;
        }
        if ($clusterId && !$areaId) {
            $cls = DB::table('clusters')->where('id', $clusterId)->first();
            if ($cls) $areaId = $cls->area_id;
        }

        if (!TerritoryScope::canAccessTerritory($areaId ? (int) $areaId : null, $clusterId ? (int) $clusterId : null, $tapId ? (int) $tapId : null)) {
            return redirect()->route('master.products', ['tab' => 'prices'])->with('error', 'Akses ditolak: Wilayah yang dipilih di luar otorisasi Anda.');
        }

        DB::table('product_prices')->where('id', $id)->update(AuditStamp::onUpdate('product_prices', [
            'product_id' => $request->product_id,
            'area_id' => $areaId,
            'cluster_id' => $clusterId,
            'tap_id' => $tapId,
            'cost_price' => $request->cost_price,
            'selling_price' => $request->selling_price,
            'special_price' => $request->special_price ?? 0,
            'status' => $request->status,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.products', ['tab' => 'prices'])->with('success', 'Setting harga wilayah berhasil diperbarui.');
    }

    public function deleteProductPrice($id)
    {
        $price = DB::table('product_prices')->where('id', $id)->first();
        if ($price && !TerritoryScope::canAccessTerritory(
            $price->area_id ? (int) $price->area_id : null,
            $price->cluster_id ? (int) $price->cluster_id : null,
            $price->tap_id ? (int) $price->tap_id : null
        )) {
            return redirect()->route('master.products', ['tab' => 'prices'])->with('error', 'Akses ditolak: Setting harga ini berada di luar wilayah Anda.');
        }

        DB::table('product_prices')->where('id', $id)->delete();
        return redirect()->route('master.products', ['tab' => 'prices'])->with('success', 'Setting harga wilayah berhasil dihapus.');
    }

    /**
     * Master Program Harga (Menu Terpisah - 2 Tab: Daftar Program & Setting Harga Item Program)
     */
    public function programs()
    {
        $scope = TerritoryScope::for();

        $programQuery = DB::table('programs')
            ->leftJoin('areas', 'programs.area_id', '=', 'areas.id')
            ->leftJoin('clusters', 'programs.cluster_id', '=', 'clusters.id')
            ->leftJoin('taps', 'programs.tap_id', '=', 'taps.id')
            ->leftJoin('program_items', 'programs.id', '=', 'program_items.program_id')
            ->select(
                'programs.*',
                'areas.name as area_name',
                'clusters.name as cluster_name',
                'taps.name as tap_name',
                DB::raw('count(program_items.id) as items_count')
            );

        // User non-full-access: lihat program Nasional (tanpa wilayah) + program di wilayahnya sendiri
        if (!$scope['is_full_access']) {
            $programQuery->where(function ($q) use ($scope) {
                $q->where(function ($nat) {
                    $nat->whereNull('programs.area_id')
                        ->whereNull('programs.cluster_id')
                        ->whereNull('programs.tap_id');
                });
                if (!empty($scope['tap_ids'])) {
                    $q->orWhereIn('programs.tap_id', $scope['tap_ids']);
                }
                if (!empty($scope['cluster_ids'])) {
                    $q->orWhere(function ($sub) use ($scope) {
                        $sub->whereNull('programs.tap_id')
                            ->whereIn('programs.cluster_id', $scope['cluster_ids']);
                    });
                }
                if (!empty($scope['area_ids'])) {
                    $q->orWhere(function ($sub) use ($scope) {
                        $sub->whereNull('programs.tap_id')
                            ->whereNull('programs.cluster_id')
                            ->whereIn('programs.area_id', $scope['area_ids']);
                    });
                }
            });
        }

        $programs = $programQuery
            ->groupBy(
                'programs.id',
                'programs.code',
                'programs.name',
                'programs.area_id',
                'programs.cluster_id',
                'programs.tap_id',
                'programs.start_date',
                'programs.end_date',
                'programs.description',
                'programs.status',
                'programs.created_at',
                'programs.updated_at',
                'areas.name',
                'clusters.name',
                'taps.name'
            )
            ->orderBy('programs.id', 'desc')
            ->get();

        $visibleProgramIds = $programs->pluck('id')->all();

        $programItems = !empty($visibleProgramIds)
            ? DB::table('program_items')
                ->join('programs', 'program_items.program_id', '=', 'programs.id')
                ->join('products', 'program_items.product_id', '=', 'products.id')
                ->whereIn('program_items.program_id', $visibleProgramIds)
                ->select(
                    'program_items.*',
                    'programs.code as program_code',
                    'programs.name as program_name',
                    'programs.cluster_id as program_cluster_id',
                    'programs.tap_id as program_tap_id',
                    'programs.area_id as program_area_id',
                    'products.sku as product_sku',
                    'products.name as product_name',
                    'products.selling_price as default_selling_price',
                    'products.cost_price as default_cost_price'
                )
                ->orderBy('program_items.id', 'desc')
                ->get()
            : collect([]);

        // Hitung harga normal efektif sesuai wilayah program untuk perbandingan langsung di UI
        $allClusterPrices = DB::table('product_prices')->where('status', 'ACTIVE')->get();
        foreach ($programItems as $item) {
            $normalPrice = (float) $item->default_selling_price;
            $override = null;
            if ($item->program_tap_id) {
                $override = $allClusterPrices->first(fn($p) => $p->product_id == $item->product_id && $p->tap_id == $item->program_tap_id);
            }
            if (!$override && $item->program_cluster_id) {
                $override = $allClusterPrices->first(fn($p) => $p->product_id == $item->product_id && $p->cluster_id == $item->program_cluster_id && !$p->tap_id);
            }
            if (!$override && $item->program_area_id) {
                $override = $allClusterPrices->first(fn($p) => $p->product_id == $item->product_id && $p->area_id == $item->program_area_id && !$p->cluster_id && !$p->tap_id);
            }
            if ($override) {
                $normalPrice = (float) $override->selling_price;
            }
            $item->normal_selling_price = $normalPrice;

            if ($item->price_mode === 'FIXED') {
                $item->final_price = (float) $item->price_value;
            } elseif ($item->price_mode === 'DISCOUNT_NOMINAL') {
                $item->final_price = max(0, $normalPrice - (float) $item->price_value);
            } else {
                $item->final_price = $normalPrice + (float) $item->price_value;
            }
            $item->price_diff = $item->final_price - $normalPrice;
        }

        $productQuery = DB::table('products')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->where('products.status', 'ACTIVE')
            ->select(
                'products.id',
                'products.sku',
                'products.name',
                'products.type',
                'products.selling_price',
                'product_categories.code as category_code',
                'product_categories.name as category_name'
            );
        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'cluster_id') && !$scope['is_full_access']) {
            $productQuery->where(function ($q) use ($scope) {
                $q->whereNull('products.cluster_id');
                if (!empty($scope['cluster_ids'])) {
                    $q->orWhereIn('products.cluster_id', $scope['cluster_ids']);
                }
            });
        }
        $products = $productQuery->orderBy('products.name')->get();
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

        return view('master.programs', compact('programs', 'programItems', 'products', 'areas', 'clusters', 'taps'));
    }

    public function storeProgram(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:30|unique:programs,code',
            'name' => 'required|string|max:150',
            'area_id' => 'nullable|exists:areas,id',
            'cluster_id' => 'nullable|exists:clusters,id',
            'tap_id' => 'nullable|exists:taps,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:1000',
        ]);

        $areaId = $request->area_id ?: null;
        $clusterId = $request->cluster_id ?: null;
        $tapId = $request->tap_id ?: null;

        if ($tapId && !$clusterId) {
            $tap = DB::table('taps')->where('id', $tapId)->first();
            if ($tap) $clusterId = $tap->cluster_id;
        }
        if ($clusterId && !$areaId) {
            $cls = DB::table('clusters')->where('id', $clusterId)->first();
            if ($cls) $areaId = $cls->area_id;
        }

        $scope = TerritoryScope::for();
        if (!$scope['is_full_access']) {
            if (!$areaId && !$clusterId && !$tapId) {
                return redirect()->route('master.programs')->with('error', 'Hanya Super Admin / Full Access yang dapat membuat program Nasional. Silakan pilih wilayah Anda.');
            }
            if (!TerritoryScope::canAccessTerritory($areaId ? (int) $areaId : null, $clusterId ? (int) $clusterId : null, $tapId ? (int) $tapId : null)) {
                return redirect()->route('master.programs')->with('error', 'Akses ditolak: Wilayah program di luar cakupan otorisasi Anda.');
            }
        }

        DB::table('programs')->insert(AuditStamp::onCreate('programs', [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'area_id' => $areaId,
            'cluster_id' => $clusterId,
            'tap_id' => $tapId,
            'start_date' => $request->start_date ?: null,
            'end_date' => $request->end_date ?: null,
            'description' => $request->description,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.programs')->with('success', "Program [{$request->code}] {$request->name} berhasil ditambahkan.");
    }

    public function updateProgram(Request $request, $id)
    {
        $request->validate([
            'code' => "required|string|max:30|unique:programs,code,{$id}",
            'name' => 'required|string|max:150',
            'area_id' => 'nullable|exists:areas,id',
            'cluster_id' => 'nullable|exists:clusters,id',
            'tap_id' => 'nullable|exists:taps,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        $areaId = $request->area_id ?: null;
        $clusterId = $request->cluster_id ?: null;
        $tapId = $request->tap_id ?: null;

        if ($tapId && !$clusterId) {
            $tap = DB::table('taps')->where('id', $tapId)->first();
            if ($tap) $clusterId = $tap->cluster_id;
        }
        if ($clusterId && !$areaId) {
            $cls = DB::table('clusters')->where('id', $clusterId)->first();
            if ($cls) $areaId = $cls->area_id;
        }

        $scope = TerritoryScope::for();
        if (!$scope['is_full_access']) {
            if (!$areaId && !$clusterId && !$tapId) {
                return redirect()->route('master.programs')->with('error', 'Hanya Super Admin / Full Access yang dapat mengubah program Nasional.');
            }
            if (!TerritoryScope::canAccessTerritory($areaId ? (int) $areaId : null, $clusterId ? (int) $clusterId : null, $tapId ? (int) $tapId : null)) {
                return redirect()->route('master.programs')->with('error', 'Akses ditolak: Wilayah program di luar cakupan otorisasi Anda.');
            }
        }

        DB::table('programs')->where('id', $id)->update(AuditStamp::onUpdate('programs', [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'area_id' => $areaId,
            'cluster_id' => $clusterId,
            'tap_id' => $tapId,
            'start_date' => $request->start_date ?: null,
            'end_date' => $request->end_date ?: null,
            'description' => $request->description,
            'status' => $request->status,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.programs')->with('success', "Program [{$request->code}] berhasil diperbarui.");
    }

    public function storeProgramItem(Request $request)
    {
        $request->validate([
            'program_id' => 'required|exists:programs,id',
            'product_id' => 'required|exists:products,id',
            'price_mode' => 'required|in:FIXED,DISCOUNT_NOMINAL,MARKUP_NOMINAL',
            'price_value' => 'required|numeric|min:0',
            'min_qty' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        $exists = DB::table('program_items')
            ->where('program_id', $request->program_id)
            ->where('product_id', $request->product_id)
            ->exists();

        if ($exists) {
            return redirect()->route('master.programs', ['tab' => 'items', 'program_id' => $request->program_id])
                ->with('error', 'Produk tersebut sudah terdaftar di program ini. Silakan edit baris yang sudah ada.');
        }

        DB::table('program_items')->insert(AuditStamp::onCreate('program_items', [
            'program_id' => $request->program_id,
            'product_id' => $request->product_id,
            'price_mode' => $request->price_mode,
            'price_value' => $request->price_value,
            'min_qty' => $request->min_qty ?? 1,
            'notes' => $request->notes,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.programs', ['tab' => 'items', 'program_id' => $request->program_id])
            ->with('success', 'Item harga program berhasil ditambahkan.');
    }

    public function updateProgramItem(Request $request, $id)
    {
        $request->validate([
            'program_id' => 'required|exists:programs,id',
            'product_id' => 'required|exists:products,id',
            'price_mode' => 'required|in:FIXED,DISCOUNT_NOMINAL,MARKUP_NOMINAL',
            'price_value' => 'required|numeric|min:0',
            'min_qty' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::table('program_items')->where('id', $id)->update(AuditStamp::onUpdate('program_items', [
            'product_id' => $request->product_id,
            'price_mode' => $request->price_mode,
            'price_value' => $request->price_value,
            'min_qty' => $request->min_qty ?? 1,
            'notes' => $request->notes,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.programs', ['tab' => 'items', 'program_id' => $request->program_id])
            ->with('success', 'Item harga program berhasil diperbarui.');
    }

    public function deleteProgramItem(Request $request, $id)
    {
        $item = DB::table('program_items')->where('id', $id)->first();
        $programId = $item ? $item->program_id : $request->input('program_id');
        DB::table('program_items')->where('id', $id)->delete();

        return redirect()->route('master.programs', ['tab' => 'items', 'program_id' => $programId])
            ->with('success', 'Item harga program berhasil dihapus.');
    }

    public function warehouses()
    {
        $warehouses = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')
                ->join('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->leftJoin('sales', 'warehouses.sales_id', '=', 'sales.id')
                ->select('warehouses.*', 'taps.name as tap_name', 'sales.name as sales_name'),
            'warehouses.id'
        )->get();

        return view('master.warehouses', compact('warehouses'));
    }

    /**
     * Master Tim Sales Kanvaser (PT Wahana Putra Yudha)
     */
    public function sales()
    {
        $salesList = TerritoryScope::applyTapScope(
            DB::table('sales')
                ->join('taps', 'sales.tap_id', '=', 'taps.id')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->join('areas', 'clusters.area_id', '=', 'areas.id')
                ->leftJoin('sales as spv', 'sales.supervisor_id', '=', 'spv.id')
                ->leftJoin('warehouses', function ($join) {
                    $join->on('sales.id', '=', 'warehouses.sales_id')
                         ->where('warehouses.type', '=', 'SALES');
                })
                ->select(
                    'sales.*',
                    'taps.name as tap_name',
                    'taps.code as tap_code',
                    'taps.cluster_id',
                    'clusters.name as cluster_name',
                    'clusters.area_id',
                    'areas.name as area_name',
                    'spv.name as supervisor_name',
                    'spv.code as supervisor_code',
                    'warehouses.name as warehouse_name',
                    'warehouses.id as warehouse_id'
                )
                ->orderBy('sales.id'),
            'sales.tap_id'
        )->get()->unique('id')->values();

        // Hitung total order yang ditangani masing-masing sales
        $soCounts = DB::table('sales_orders')
            ->select('sales_id', DB::raw('count(*) as total_orders'), DB::raw('sum(grand_total) as total_sales_amount'))
            ->groupBy('sales_id')
            ->get()
            ->keyBy('sales_id');

        // Hitung jumlah sales binaan per SPV
        $subordinateCounts = $salesList
            ->where('sales_level', 'SALES')
            ->whereNotNull('supervisor_id')
            ->groupBy('supervisor_id')
            ->map(fn ($grp) => $grp->count());

        foreach ($salesList as $s) {
            $s->total_orders = $soCounts[$s->id]->total_orders ?? 0;
            $s->total_sales_amount = $soCounts[$s->id]->total_sales_amount ?? 0;
            $s->subordinate_count = $subordinateCounts[$s->id] ?? 0;
        }

        // Daftar SPV aktif sesuai cakupan wilayah user untuk dropdown & modal Kelola Tim
        $spvList = $salesList
            ->filter(fn ($s) => strtoupper((string) $s->sales_level) === 'SPV' && $s->status === 'ACTIVE')
            ->sortBy('name')
            ->values();

        $areas = TerritoryScope::applyAreaScope(
            DB::table('areas')->orderBy('id'),
            'areas.id'
        )->get();
        $clusters = TerritoryScope::applyClusterScope(
            DB::table('clusters')->orderBy('name'),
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
        $salesTypes = DB::table('sales_types')->orderBy('id')->get();
        $salesLevels = DB::table('sales_levels')->orderBy('id')->get();

        return view('master.sales', compact('salesList', 'spvList', 'areas', 'clusters', 'taps', 'salesTypes', 'salesLevels'));
    }

    public function storeSalesType(Request $request)
    {
        $request->validate([
            'type_name' => 'required|string|max:50|unique:sales_types,type_name',
            'type_desc' => 'nullable|string|max:150',
        ]);

        DB::table('sales_types')->insert(AuditStamp::onCreate('sales_types', [
            'type_name' => trim($request->type_name),
            'type_desc' => $request->type_desc ? trim($request->type_desc) : null,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.sales-team', ['tab' => 'types'])
            ->with('success', 'Tipe sales baru "' . $request->type_name . '" berhasil ditambahkan!');
    }

    public function updateSalesType(Request $request, $id)
    {
        $request->validate([
            'type_name' => 'required|string|max:50|unique:sales_types,type_name,' . $id,
            'type_desc' => 'nullable|string|max:150',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        DB::table('sales_types')->where('id', $id)->update(AuditStamp::onUpdate('sales_types', [
            'type_name' => trim($request->type_name),
            'type_desc' => $request->type_desc ? trim($request->type_desc) : null,
            'status' => $request->status,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.sales-team', ['tab' => 'types'])
            ->with('success', 'Tipe sales "' . $request->type_name . '" berhasil diperbarui!');
    }

    public function deleteSalesType($id)
    {
        $type = DB::table('sales_types')->where('id', $id)->first();
        if ($type) {
            $inUse = DB::table('sales')->where('sales_type', $type->type_name)->count();
            if ($inUse > 0) {
                return redirect()->route('master.sales-team', ['tab' => 'types'])
                    ->with('error', 'Tipe sales "' . $type->type_name . '" tidak dapat dihapus karena sedang digunakan oleh ' . $inUse . ' sales force.');
            }
            DB::table('sales_types')->where('id', $id)->delete();
        }

        return redirect()->route('master.sales-team', ['tab' => 'types'])
            ->with('success', 'Tipe sales berhasil dihapus!');
    }

    public function storeSalesLevel(Request $request)
    {
        $request->validate([
            'level_name' => 'required|string|max:30|unique:sales_levels,level_name',
            'level_desc' => 'nullable|string|max:100',
        ]);

        DB::table('sales_levels')->insert(AuditStamp::onCreate('sales_levels', [
            'level_name' => strtoupper(trim($request->level_name)),
            'level_desc' => $request->level_desc ? strtoupper(trim($request->level_desc)) : null,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.sales-team', ['tab' => 'levels'])
            ->with('success', 'Level sales baru "' . strtoupper(trim($request->level_name)) . '" berhasil ditambahkan!');
    }

    public function updateSalesLevel(Request $request, $id)
    {
        $request->validate([
            'level_name' => 'required|string|max:30|unique:sales_levels,level_name,' . $id,
            'level_desc' => 'nullable|string|max:100',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        DB::table('sales_levels')->where('id', $id)->update(AuditStamp::onUpdate('sales_levels', [
            'level_name' => strtoupper(trim($request->level_name)),
            'level_desc' => $request->level_desc ? strtoupper(trim($request->level_desc)) : null,
            'status' => $request->status,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.sales-team', ['tab' => 'levels'])
            ->with('success', 'Level sales "' . strtoupper(trim($request->level_name)) . '" berhasil diperbarui!');
    }

    public function deleteSalesLevel($id)
    {
        $level = DB::table('sales_levels')->where('id', $id)->first();
        if ($level) {
            $inUse = DB::table('sales')->where('sales_level', $level->level_name)->count();
            if ($inUse > 0) {
                return redirect()->route('master.sales-team', ['tab' => 'levels'])
                    ->with('error', 'Level sales "' . $level->level_name . '" tidak dapat dihapus karena sedang digunakan oleh ' . $inUse . ' sales force.');
            }
            DB::table('sales_levels')->where('id', $id)->delete();
        }

        return redirect()->route('master.sales-team', ['tab' => 'levels'])
            ->with('success', 'Level sales berhasil dihapus!');
    }

    public function storeSales(Request $request)
    {
        $request->validate([
            'code' => 'nullable|string|max:50|unique:sales,code',
            'name' => 'required|string|max:100',
            'tap_id' => 'required|exists:taps,id',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string|max:255',
            'sales_limit' => 'nullable|numeric|min:0',
            'sales_type' => 'nullable|string|max:50',
            'sales_level' => 'nullable|string|max:30',
            'supervisor_id' => 'nullable|exists:sales,id',
            'bakulku_phone' => 'nullable|string|max:20',
            'ngrs_type' => 'nullable|string|max:30',
        ], [
            'code.unique' => 'Kode Sales tersebut sudah digunakan oleh sales lain!',
        ]);

        if (!TerritoryScope::canAccessTap((int) $request->tap_id)) {
            return redirect()->route('master.sales-team')->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk TAP tersebut.');
        }

        $salesLevel = strtoupper(trim((string) ($request->sales_level ?? 'SALES')));
        $supervisorId = null;
        if ($salesLevel === 'SALES' && $request->filled('supervisor_id')) {
            $spvRow = DB::table('sales')
                ->where('id', (int) $request->supervisor_id)
                ->where('sales_level', 'SPV')
                ->where('tap_id', (int) $request->tap_id)
                ->first();
            if (!$spvRow) {
                return redirect()->route('master.sales-team')->with('error', 'SPV yang dipilih harus berlevel SPV dan berada di TAP yang sama dengan Sales.');
            }
            $supervisorId = (int) $spvRow->id;
        }

        $customCode = trim((string) $request->input('code', ''));
        if ($customCode !== '') {
            $salesCode = $customCode;
        } else {
            $existingCodes = DB::table('sales')
                ->where('code', 'like', 'SLS-%')
                ->pluck('code');
            $maxNum = 0;
            foreach ($existingCodes as $code) {
                if (preg_match('/^SLS-(\d+)$/i', trim((string) $code), $m)) {
                    $maxNum = max($maxNum, (int) $m[1]);
                }
            }
            $nextNum = $maxNum + 1;
            $salesCode = 'SLS-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            while (DB::table('sales')->where('code', $salesCode)->exists()) {
                $nextNum++;
                $salesCode = 'SLS-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            }
        }
        $limit = $request->sales_limit ?? 20000000;

        DB::beginTransaction();
        try {
            $salesId = DB::table('sales')->insertGetId(AuditStamp::onCreate('sales', [
                'tap_id' => $request->tap_id,
                'code' => $salesCode,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone ?? '0812' . rand(10000000, 99999999),
                'address' => $request->address,
                'sales_limit' => $limit,
                'sisa_limit' => $limit,
                'sales_type' => $request->sales_type ?? 'CANVASSER',
                'sales_level' => $salesLevel,
                'supervisor_id' => $supervisorId,
                'bakulku_phone' => $request->bakulku_phone,
                'ngrs_type' => $request->ngrs_type ?? 'Digipos',
                'hadir' => $request->has('hadir') ? (bool)$request->hadir : true,
                'status' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // Buat otomatis Gudang Kanvas Sales Motor untuk sales ini (pastikan kode unik)
            $whNum = $salesId;
            $whCode = 'WHS-' . str_pad($whNum, 2, '0', STR_PAD_LEFT);
            while (DB::table('warehouses')->where('code', $whCode)->exists()) {
                $whNum++;
                $whCode = 'WHS-' . str_pad($whNum, 2, '0', STR_PAD_LEFT);
            }
            DB::table('warehouses')->insert(AuditStamp::onCreate('warehouses', [
                'tap_id' => $request->tap_id,
                'sales_id' => $salesId,
                'code' => $whCode,
                'name' => "Gudang Kanvas Sales - {$request->name}",
                'type' => 'SALES',
                'status' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            DB::commit();
            return redirect()->route('master.sales-team')->with('success', "Sales [{$salesCode}] {$request->name} berhasil didaftarkan dan Gudang Kanvas Motor otomatis dibentuk.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mendaftarkan sales: ' . $e->getMessage());
        }
    }

    public function updateSales(Request $request, $id)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:sales,code,' . $id,
            'name' => 'required|string|max:100',
            'tap_id' => 'required|exists:taps,id',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string|max:255',
            'sales_limit' => 'nullable|numeric|min:0',
            'sales_type' => 'nullable|string|max:50',
            'sales_level' => 'nullable|string|max:30',
            'supervisor_id' => 'nullable|exists:sales,id',
            'bakulku_phone' => 'nullable|string|max:20',
            'ngrs_type' => 'nullable|string|max:30',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ], [
            'code.unique' => 'Kode Sales tersebut sudah digunakan oleh sales lain!',
        ]);

        if (!TerritoryScope::canAccessTap((int) $request->tap_id)) {
            return redirect()->route('master.sales-team')->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk TAP tersebut.');
        }

        $salesLevel = strtoupper(trim((string) ($request->sales_level ?? 'SALES')));
        $supervisorId = null;
        if ($salesLevel === 'SALES' && $request->filled('supervisor_id') && (int) $request->supervisor_id !== (int) $id) {
            $spvRow = DB::table('sales')
                ->where('id', (int) $request->supervisor_id)
                ->where('sales_level', 'SPV')
                ->where('tap_id', (int) $request->tap_id)
                ->first();
            if (!$spvRow) {
                return redirect()->route('master.sales-team')->with('error', 'SPV yang dipilih harus berlevel SPV dan berada di TAP yang sama dengan Sales.');
            }
            $supervisorId = (int) $spvRow->id;
        }

        $updateData = [
            'code' => trim((string) $request->input('code')),
            'name' => $request->name,
            'tap_id' => $request->tap_id,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'sales_type' => $request->sales_type ?? 'CANVASSER',
            'sales_level' => $salesLevel,
            'supervisor_id' => $supervisorId,
            'bakulku_phone' => $request->bakulku_phone,
            'ngrs_type' => $request->ngrs_type ?? 'Digipos',
            'hadir' => $request->has('hadir') ? (bool)$request->hadir : true,
            'status' => $request->status,
            'updated_at' => now(),
        ];

        $current = DB::table('sales')->where('id', $id)->first();
        if ($request->filled('sales_limit')) {
            $updateData['sales_limit'] = $request->sales_limit;
            if ($current && $current->sisa_limit > $request->sales_limit) {
                $updateData['sisa_limit'] = $request->sales_limit;
            }
        }

        DB::table('sales')->where('id', $id)->update(AuditStamp::onUpdate('sales', $updateData));

        // Jika sebelumnya SPV dan diubah ke level lain ATAU dipindahkan ke TAP lain, lepas relasi supervisor_id bawahannya
        if ($current && strtoupper((string) $current->sales_level) === 'SPV' && ($salesLevel !== 'SPV' || (int) $current->tap_id !== (int) $request->tap_id)) {
            DB::table('sales')->where('supervisor_id', $id)->update(AuditStamp::onUpdate('sales', [
                'supervisor_id' => null,
                'updated_at' => now(),
            ]));
        }

        return redirect()->route('master.sales-team')->with('success', "Data Sales [{$request->name}] berhasil diperbarui.");
    }

    /**
     * Bulk assign / unassign anggota tim SALES untuk seorang SPV
     */
    public function assignSpvTeam(Request $request, $id)
    {
        $returnTab = in_array($request->input('return_tab'), ['sales', 'mapping', 'types', 'levels'], true)
            ? $request->input('return_tab')
            : 'mapping';

        $spv = DB::table('sales')->where('id', $id)->first();
        if (!$spv || strtoupper((string) $spv->sales_level) !== 'SPV') {
            return redirect()->route('master.sales-team', ['tab' => $returnTab])->with('error', 'Personel yang dipilih bukan berlevel SPV.');
        }

        if (!TerritoryScope::canAccessTap((int) $spv->tap_id)) {
            return redirect()->route('master.sales-team', ['tab' => $returnTab])->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk SPV tersebut.');
        }

        $request->validate([
            'sales_ids' => 'nullable|array',
            'sales_ids.*' => 'integer|exists:sales,id',
        ]);

        $selectedIds = collect($request->input('sales_ids', []))
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0 && $v !== (int) $id)
            ->unique()
            ->values()
            ->all();

        $spvTapId = (int) $spv->tap_id;

        DB::beginTransaction();
        try {
            // 1. Bersihkan sales lintas-TAP yang mungkin masih tertaut ke SPV ini
            DB::table('sales')
                ->where('sales_level', 'SALES')
                ->where('supervisor_id', (int) $id)
                ->where('tap_id', '!=', $spvTapId)
                ->update(AuditStamp::onUpdate('sales', [
                    'supervisor_id' => null,
                    'updated_at' => now(),
                ]));

            // 2. Lepas sales 1-TAP yang sebelumnya dipegang SPV ini tetapi tidak dicentang lagi
            $unassignQuery = TerritoryScope::applyTapScope(
                DB::table('sales')
                    ->where('sales_level', 'SALES')
                    ->where('tap_id', $spvTapId)
                    ->where('supervisor_id', (int) $id),
                'sales.tap_id'
            );
            if (!empty($selectedIds)) {
                $unassignQuery->whereNotIn('id', $selectedIds);
            }
            $unassignQuery->update(AuditStamp::onUpdate('sales', [
                'supervisor_id' => null,
                'updated_at' => now(),
            ]));

            // 3. Assign sales yang dicentang ke SPV ini (WAJIB level SALES & 1 TAP dengan SPV)
            $assignedCount = 0;
            if (!empty($selectedIds)) {
                TerritoryScope::applyTapScope(
                    DB::table('sales')
                        ->where('sales_level', 'SALES')
                        ->where('tap_id', $spvTapId)
                        ->whereIn('id', $selectedIds),
                    'sales.tap_id'
                )->update(AuditStamp::onUpdate('sales', [
                    'supervisor_id' => (int) $id,
                    'updated_at' => now(),
                ]));

                $assignedCount = TerritoryScope::applyTapScope(
                    DB::table('sales')
                        ->where('sales_level', 'SALES')
                        ->where('tap_id', $spvTapId)
                        ->where('supervisor_id', (int) $id),
                    'sales.tap_id'
                )->count();
            }

            DB::commit();
            return redirect()->route('master.sales-team', ['tab' => $returnTab])->with('success', "Tim SPV [{$spv->name}] berhasil diperbarui ({$assignedCount} sales binaan di TAP yang sama).");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('master.sales-team', ['tab' => $returnTab])->with('error', 'Gagal memperbarui tim SPV: ' . $e->getMessage());
        }
    }

    /**
     * POST /master/sales-team/bulk-mapping
     * Simpan massal perubahan Drag & Drop Mapping Tim SPV (Simpan Manual).
     */
    public function bulkSaveSpvMapping(Request $request)
    {
        $rawChanges = $request->input('changes_json');
        $changes = is_string($rawChanges) ? json_decode($rawChanges, true) : $request->input('changes', []);

        if (!is_array($changes) || empty($changes)) {
            return redirect()->route('master.sales-team', ['tab' => 'mapping'])
                ->with('error', 'Tidak ada perubahan mapping SPV yang dikirim.');
        }

        $salesIds = collect($changes)
            ->pluck('sales_id')
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();

        $spvIds = collect($changes)
            ->pluck('supervisor_id')
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();

        $salesMap = DB::table('sales')->whereIn('id', $salesIds)->get()->keyBy('id');
        $spvMap = !empty($spvIds)
            ? DB::table('sales')->whereIn('id', $spvIds)->get()->keyBy('id')
            : collect();

        DB::beginTransaction();
        try {
            $updatedCount = 0;

            foreach ($changes as $item) {
                $sid = (int) ($item['sales_id'] ?? 0);
                $rawSpvId = $item['supervisor_id'] ?? null;
                $spvId = ($rawSpvId === null || $rawSpvId === '') ? null : (int) $rawSpvId;

                $salesRow = $salesMap->get($sid);
                if (!$salesRow || strtoupper(trim((string) $salesRow->sales_level)) !== 'SALES') {
                    continue;
                }
                if (!TerritoryScope::canAccessTap((int) $salesRow->tap_id)) {
                    throw new \RuntimeException("Akses ditolak untuk wilayah TAP sales [{$salesRow->name}].");
                }

                if ($spvId !== null) {
                    $spvRow = $spvMap->get($spvId);
                    if (!$spvRow || strtoupper(trim((string) $spvRow->sales_level)) !== 'SPV') {
                        throw new \RuntimeException("Target SPV untuk sales [{$salesRow->name}] tidak valid.");
                    }
                    if ((int) $spvRow->tap_id !== (int) $salesRow->tap_id) {
                        throw new \RuntimeException("Sales [{$salesRow->name}] dan SPV [{$spvRow->name}] harus berada dalam 1 TAP yang sama.");
                    }
                }

                DB::table('sales')
                    ->where('id', $sid)
                    ->update(AuditStamp::onUpdate('sales', [
                        'supervisor_id' => $spvId,
                        'updated_at' => now(),
                    ]));
                $updatedCount++;
            }

            DB::commit();
            return redirect()->route('master.sales-team', ['tab' => 'mapping'])
                ->with('success', "Berhasil menyimpan {$updatedCount} perubahan mapping Tim SPV.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('master.sales-team', ['tab' => 'mapping'])
                ->with('error', 'Gagal menyimpan mapping SPV: ' . $e->getMessage());
        }
    }

    /**
     * Master Pelanggan / Toko Outlet (PT Wahana Putra Yudha)
     */
    public function customers(Request $request)
    {
        $query = DB::table('customers')
            ->leftJoin('taps', 'customers.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('areas', 'clusters.area_id', '=', 'areas.id')
            ->leftJoin('sales', 'customers.sales_id', '=', 'sales.id')
            ->select(
                'customers.*',
                'taps.name as tap_name',
                'clusters.id as cluster_id',
                'clusters.name as cluster_name',
                'areas.id as area_id',
                'areas.name as area_name',
                'sales.name as sales_name',
                'sales.code as sales_code'
            );

        // Batasi data customer sesuai cakupan wilayah user
        TerritoryScope::applyTapScope($query, 'customers.tap_id');

        if ($request->filled('area_id')) {
            $query->where('clusters.area_id', $request->area_id);
        }
        if ($request->filled('cluster_id')) {
            $query->where('taps.cluster_id', $request->cluster_id);
        }
        if ($request->filled('tap_id')) {
            $query->where('customers.tap_id', $request->tap_id);
        }
        if ($request->filled('type') && $request->type !== 'ALL') {
            $query->where('customers.type', $request->type);
        }
        if ($request->filled('search')) {
            $q = trim($request->search);
            $query->where(function ($sub) use ($q) {
                $sub->where('customers.name', 'like', "%{$q}%")
                    ->orWhere('customers.code', 'like', "%{$q}%")
                    ->orWhere('customers.digipos_id', 'like', "%{$q}%")
                    ->orWhere('customers.nomor_rs', 'like', "%{$q}%")
                    ->orWhere('customers.phone', 'like', "%{$q}%")
                    ->orWhere('customers.customer_pic', 'like', "%{$q}%")
                    ->orWhere('customers.address', 'like', "%{$q}%")
                    ->orWhere('sales.name', 'like', "%{$q}%")
                    ->orWhere('taps.name', 'like', "%{$q}%")
                    ->orWhereExists(function ($rsSub) use ($q) {
                        $rsSub->select(DB::raw(1))
                            ->from('customer_rs_numbers')
                            ->whereColumn('customer_rs_numbers.customer_id', 'customers.id')
                            ->where('customer_rs_numbers.rs_number', 'like', "%{$q}%");
                    });
            });
        }

        $perPage = in_array((int) $request->input('per_page'), [10, 15, 25, 50, 100]) ? (int) $request->input('per_page') : 10;
        $customers = $query->orderBy('customers.id')->paginate($perPage)->withQueryString();

        $customerIds = $customers->pluck('id')->all();

        // Hitung outstanding piutang + SO aktif (PENDING_APPROVAL/APPROVED) hanya untuk customer di halaman aktif
        $outstandingAr = !empty($customerIds)
            ? DB::table('accounts_receivable')
                ->whereIn('customer_id', $customerIds)
                ->where('status', '!=', 'PAID')
                ->where('balance_amount', '>', 0)
                ->select('customer_id', DB::raw('sum(balance_amount) as total_unpaid'), DB::raw('count(*) as unpaid_count'))
                ->groupBy('customer_id')
                ->get()
                ->keyBy('customer_id')
            : collect();

        $activeSoByCustomer = !empty($customerIds)
            ? DB::table('sales_orders')
                ->whereIn('customer_id', $customerIds)
                ->whereIn('status', ['PENDING_APPROVAL', 'APPROVED'])
                ->select('customer_id', DB::raw('sum(grand_total) as total_active_so'))
                ->groupBy('customer_id')
                ->pluck('total_active_so', 'customer_id')
            : collect();

        // Ambil nomor RS hanya untuk customer di halaman aktif
        $allRs = !empty($customerIds)
            ? DB::table('customer_rs_numbers')
                ->whereIn('customer_id', $customerIds)
                ->orderBy('is_primary', 'desc')
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('customer_id')
            : collect();

        foreach ($customers as $c) {
            $c->unpaid_ar_amount = (float) ($outstandingAr[$c->id]->total_unpaid ?? 0);
            $c->unpaid_ar_count = (int) ($outstandingAr[$c->id]->unpaid_count ?? 0);
            $c->active_so_amount = (float) ($activeSoByCustomer[$c->id] ?? 0);
            $c->used_limit = $c->unpaid_ar_amount + $c->active_so_amount;
            $c->remaining_limit = max(0, (float) ($c->credit_limit ?? 0) - $c->used_limit);

            $c->rs_list = $allRs[$c->id] ?? collect([]);
            $primaryRs = $c->rs_list->firstWhere('is_primary', 1);
            $c->primary_rs_number = $primaryRs ? $primaryRs->rs_number : ($c->nomor_rs ?? '-');
            $c->primary_rs_name = $primaryRs ? $primaryRs->rs_name : 'RS Utama';
            $c->total_rs_count = $c->rs_list->count();
        }

        $areas = TerritoryScope::applyAreaScope(
            DB::table('areas')->where('status', 'ACTIVE')->select('id', 'code', 'name')->orderBy('name'),
            'areas.id'
        )->get();
        $clusters = TerritoryScope::applyClusterScope(
            DB::table('clusters')->where('status', 'ACTIVE')->select('id', 'area_id', 'code', 'name')->orderBy('name'),
            'clusters.id'
        )->get();
        $taps = TerritoryScope::applyTapScope(
            DB::table('taps')->where('status', 'ACTIVE')->select('id', 'cluster_id', 'code', 'name')->orderBy('name'),
            'taps.id'
        )->get();
        $salesList = TerritoryScope::applyTapScope(
            DB::table('sales')->where('status', 'ACTIVE')->select('id', 'code', 'name')->orderBy('name'),
            'sales.tap_id'
        )->get()->unique('id')->values();

        // Data Master Wilayah Indonesia (Tabel master_provinsi, master_kota_kab, master_kecamatan)
        $masterProvinsi = DB::table('master_provinsi')->select('id', 'name')->orderBy('name')->get();
        $masterKotaKab = DB::table('master_kota_kab')->select('id', 'provinsi_id', 'name')->orderBy('name')->get();
        $masterKecamatan = DB::table('master_kecamatan')->select('id', 'kota_kab_id', 'name')->orderBy('name')->get();

        // Pengajuan Outlet Baru dari Mobile (customer_requests)
        $customerRequests = collect();
        $pendingRequestsCount = 0;
        if (Schema::hasTable('customer_requests')) {
            $reqQuery = DB::table('customer_requests')
                ->leftJoin('taps', 'customer_requests.tap_id', '=', 'taps.id')
                ->leftJoin('sales', 'customer_requests.sales_id', '=', 'sales.id')
                ->leftJoin('customers', 'customer_requests.approved_customer_id', '=', 'customers.id')
                ->select(
                    'customer_requests.*',
                    'taps.name as tap_name',
                    'sales.code as sales_code',
                    'sales.name as sales_name',
                    'customers.code as approved_customer_code'
                );

            TerritoryScope::applyTapScope($reqQuery, 'customer_requests.tap_id');

            $customerRequests = $reqQuery
                ->orderByRaw("CASE WHEN customer_requests.status = 'PENDING' THEN 0 WHEN customer_requests.status = 'REJECTED' THEN 1 ELSE 2 END")
                ->orderByDesc('customer_requests.id')
                ->limit(250)
                ->get();

            $pendingRequestsCount = $customerRequests->where('status', 'PENDING')->count();
        }

        return view('master.customers', compact(
            'customers', 'areas', 'clusters', 'taps', 'salesList', 'perPage',
            'masterProvinsi', 'masterKotaKab', 'masterKecamatan',
            'customerRequests', 'pendingRequestsCount'
        ));
    }

    /**
     * Ambil list nomor RS untuk 1 customer (AJAX)
     */
    public function getRsNumbers($customerId)
    {
        $customer = DB::table('customers')->where('id', $customerId)->first();
        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Outlet tidak ditemukan.'], 404);
        }

        $rsNumbers = DB::table('customer_rs_numbers')
            ->where('customer_id', $customerId)
            ->orderBy('is_primary', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'customer' => $customer,
            'rs_numbers' => $rsNumbers,
        ]);
    }

    /**
     * Tambah Nomor RS / Chip Mkios baru ke Customer
     */
    public function storeRsNumber(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'rs_number' => 'required|string|max:30',
            'rs_name' => 'nullable|string|max:100',
            'chip_type' => 'nullable|string|max:30',
            'is_primary' => 'nullable|boolean',
            'notes' => 'nullable|string|max:255',
        ]);

        $customerId = $request->customer_id;
        $isPrimary = $request->boolean('is_primary');

        // Jika nomor pertama untuk customer ini, otomatis jadikan primary
        $existingCount = DB::table('customer_rs_numbers')->where('customer_id', $customerId)->count();
        if ($existingCount === 0) {
            $isPrimary = true;
        }

        if ($isPrimary) {
            // Unset primary nomor lain milik customer ini
            DB::table('customer_rs_numbers')->where('customer_id', $customerId)->update(AuditStamp::onUpdate('customer_rs_numbers', ['is_primary' => false]));
            // Sinkron ke customers.nomor_rs
            DB::table('customers')->where('id', $customerId)->update(AuditStamp::onUpdate('customers', ['nomor_rs' => $request->rs_number, 'updated_at' => now()]));
        }

        $id = DB::table('customer_rs_numbers')->insertGetId(AuditStamp::onCreate('customer_rs_numbers', [
            'customer_id' => $customerId,
            'rs_number' => $request->rs_number,
            'rs_name' => $request->rs_name ?: 'Chip RS #' . ($existingCount + 1),
            'chip_type' => $request->chip_type ?: 'ALL',
            'is_primary' => $isPrimary,
            'status' => 'ACTIVE',
            'notes' => $request->notes,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $rsItem = DB::table('customer_rs_numbers')->where('id', $id)->first();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Nomor RS {$request->rs_number} berhasil ditambahkan!",
                'item' => $rsItem,
            ]);
        }

        return redirect()->back()->with('success', "Nomor RS {$request->rs_number} berhasil ditambahkan!");
    }

    /**
     * Update Nomor RS
     */
    public function updateRsNumber(Request $request, $id)
    {
        $request->validate([
            'rs_number' => 'required|string|max:30',
            'rs_name' => 'nullable|string|max:100',
            'chip_type' => 'nullable|string|max:30',
            'status' => 'required|in:ACTIVE,INACTIVE',
            'notes' => 'nullable|string|max:255',
        ]);

        $rsItem = DB::table('customer_rs_numbers')->where('id', $id)->first();
        if (!$rsItem) {
            return response()->json(['success' => false, 'message' => 'Data chip RS tidak ditemukan.'], 404);
        }

        DB::table('customer_rs_numbers')->where('id', $id)->update(AuditStamp::onUpdate('customer_rs_numbers', [
            'rs_number' => $request->rs_number,
            'rs_name' => $request->rs_name,
            'chip_type' => $request->chip_type ?: 'ALL',
            'status' => $request->status,
            'notes' => $request->notes,
            'updated_at' => now(),
        ]));

        if ($rsItem->is_primary) {
            DB::table('customers')->where('id', $rsItem->customer_id)->update(AuditStamp::onUpdate('customers', ['nomor_rs' => $request->rs_number, 'updated_at' => now()]));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Nomor RS {$request->rs_number} berhasil diperbarui!",
            ]);
        }

        return redirect()->back()->with('success', "Nomor RS {$request->rs_number} berhasil diperbarui!");
    }

    /**
     * Set Nomor RS sebagai Nomor RS Utama (Primary)
     */
    public function setPrimaryRsNumber($id)
    {
        $rsItem = DB::table('customer_rs_numbers')->where('id', $id)->first();
        if (!$rsItem) {
            return response()->json(['success' => false, 'message' => 'Data chip RS tidak ditemukan.'], 404);
        }

        // Reset semua nomor RS milik customer ini
        DB::table('customer_rs_numbers')->where('customer_id', $rsItem->customer_id)->update(AuditStamp::onUpdate('customer_rs_numbers', ['is_primary' => false]));
        // Set item ini jadi primary
        DB::table('customer_rs_numbers')->where('id', $id)->update(AuditStamp::onUpdate('customer_rs_numbers', ['is_primary' => true, 'updated_at' => now()]));
        // Sinkron ke customers.nomor_rs
        DB::table('customers')->where('id', $rsItem->customer_id)->update(AuditStamp::onUpdate('customers', ['nomor_rs' => $rsItem->rs_number, 'updated_at' => now()]));

        return response()->json([
            'success' => true,
            'message' => "Nomor RS {$rsItem->rs_number} berhasil dijadikan sebagai Nomor RS Utama toko!",
        ]);
    }

    /**
     * Hapus Nomor RS
     */
    public function deleteRsNumber($id)
    {
        $rsItem = DB::table('customer_rs_numbers')->where('id', $id)->first();
        if (!$rsItem) {
            return response()->json(['success' => false, 'message' => 'Data chip RS tidak ditemukan.'], 404);
        }

        $customerId = $rsItem->customer_id;
        $totalCount = DB::table('customer_rs_numbers')->where('customer_id', $customerId)->count();

        if ($totalCount <= 1) {
            return response()->json(['success' => false, 'message' => 'Gagal menghapus! Outlet minimal harus memiliki 1 nomor RS terdaftar.'], 422);
        }

        $wasPrimary = $rsItem->is_primary;
        DB::table('customer_rs_numbers')->where('id', $id)->delete();

        // Jika yang dihapus adalah primary, jadikan nomor berikutnya sebagai primary
        if ($wasPrimary) {
            $nextRs = DB::table('customer_rs_numbers')->where('customer_id', $customerId)->first();
            if ($nextRs) {
                DB::table('customer_rs_numbers')->where('id', $nextRs->id)->update(AuditStamp::onUpdate('customer_rs_numbers', ['is_primary' => true]));
                DB::table('customers')->where('id', $customerId)->update(AuditStamp::onUpdate('customers', ['nomor_rs' => $nextRs->rs_number]));
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Nomor RS berhasil dihapus dari outlet.",
        ]);
    }

    public function storeCustomer(Request $request)
    {
        $isDsEndUser = $request->boolean('is_ds_end_user');

        $request->validate([
            'name' => 'required|string|max:140',
            'tap_id' => 'required|exists:taps,id',
            'sales_id' => 'nullable|exists:sales,id',
            'type' => 'nullable|in:RETAIL,GROSIR',
            'is_ds_end_user' => 'nullable',
            'is_digipos' => 'nullable',
            'digipos_id' => ($isDsEndUser ? 'required' : 'nullable') . '|string|max:50',
            'is_consignment' => 'nullable',
            'nomor_rs' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:20',
            'customer_pic' => 'nullable|string|max:100',
            'customer_ktp' => 'nullable|string|max:30',
            'npwp' => 'nullable|string|max:30',
            'alamat_npwp' => 'nullable|string|max:500',
            'hari_pjp' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'kelurahan_name' => 'nullable|string|max:100',
            'kecamatan_name' => 'nullable|string|max:100',
            'kota_name' => 'nullable|string|max:100',
            'provinsi_name' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'credit_limit' => 'nullable|numeric|min:0',
        ], [
            'digipos_id.required' => 'ID DigiPOS wajib diisi untuk Outlet DS (END-USER).',
        ]);

        if (!TerritoryScope::canAccessTap((int) $request->tap_id)) {
            return redirect()->route('master.customers')->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk TAP tersebut.');
        }

        // Format nama: jika Outlet DS (End-User), pastikan selalu diawali "END-USER "
        $finalName = trim((string) $request->input('name', ''));
        if ($isDsEndUser) {
            if (!preg_match('/^END[\s\-]*USER\b/i', $finalName)) {
                $finalName = 'END-USER ' . $finalName;
            }
        }

        // Generate kode customer unik (hindari 500 Duplicate entry pada customers_code_unique)
        $nextId = ((int) DB::table('customers')->max('id')) + 1;
        $customerCode = 'CST-' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
        while (DB::table('customers')->where('code', $customerCode)->exists()) {
            $nextId++;
            $customerCode = 'CST-' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
        }

        $isDigipos = $isDsEndUser ? true : $request->boolean('is_digipos');
        $isConsignment = $request->has('is_consignment') ? $request->boolean('is_consignment') : true;
        $rawDigipos = trim((string) $request->input('digipos_id', ''));
        if ($isDigipos && $rawDigipos !== '') {
            $dupCust = DB::table('customers')
                ->where('status', 'ACTIVE')
                ->whereRaw('LOWER(TRIM(digipos_id)) = ?', [mb_strtolower($rawDigipos)])
                ->first();
            if ($dupCust) {
                return redirect()->back()->withInput()->with(
                    'error',
                    "ID DigiPOS [{$rawDigipos}] sudah terdaftar pada outlet aktif [{$dupCust->code}] {$dupCust->name}!"
                );
            }
            $digiposId = $rawDigipos;
        } elseif ($isDigipos) {
            do {
                $digiposId = 'DGP-' . rand(100000, 999999);
            } while (DB::table('customers')->where('digipos_id', $digiposId)->exists());
        } else {
            $digiposId = null;
        }

        try {
            DB::table('customers')->insert(AuditStamp::onCreate('customers', [
                'tap_id' => $request->tap_id,
                'sales_id' => $request->sales_id,
                'code' => $customerCode,
                'is_digipos' => $isDigipos,
                'digipos_id' => $digiposId,
                'is_consignment' => $isConsignment,
                'nomor_rs' => $isDsEndUser
                    ? ($request->filled('nomor_rs') ? trim((string) $request->nomor_rs) : null)
                    : ($request->nomor_rs ?? ($request->phone ?? '0812' . rand(10000000, 99999999))),
                'name' => $finalName,
                'type' => $request->type ?: 'RETAIL',
                'phone' => $isDsEndUser
                    ? ($request->filled('phone') ? trim((string) $request->phone) : null)
                    : ($request->phone ?? '0812' . rand(10000000, 99999999)),
                'customer_pic' => $isDsEndUser ? null : $request->customer_pic,
                'customer_ktp' => $isDsEndUser ? null : $request->customer_ktp,
                'npwp' => $isDsEndUser ? null : ($request->npwp ? trim($request->npwp) : null),
                'alamat_npwp' => $isDsEndUser ? null : ($request->alamat_npwp ? trim($request->alamat_npwp) : null),
                'hari_pjp' => $isDsEndUser ? null : $request->hari_pjp,
                'address' => $isDsEndUser
                    ? ($request->filled('address') ? trim((string) $request->address) : null)
                    : ($request->address ?? 'Area Operasional TAP'),
                'latitude' => $isDsEndUser ? null : $request->latitude,
                'longitude' => $isDsEndUser ? null : $request->longitude,
                'kelurahan_name' => $isDsEndUser ? null : $request->kelurahan_name,
                'kecamatan_name' => $isDsEndUser ? null : $request->kecamatan_name,
                'kota_name' => $isDsEndUser ? null : $request->kota_name,
                'provinsi_name' => $isDsEndUser ? null : $request->provinsi_name,
                'credit_limit' => $request->filled('credit_limit')
                    ? (float) $request->credit_limit
                    : ($isDsEndUser ? 0 : 10000000),
                'status' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            ActivityLogger::log(
                'MASTER',
                'CREATE_CUSTOMER',
                "Menambahkan " . ($isDsEndUser ? 'Outlet DS (End-User)' : 'Outlet') . " [{$customerCode}] {$finalName}",
                $customerCode,
                'INFO',
                null,
                ['code' => $customerCode, 'name' => $finalName, 'digipos_id' => $digiposId, 'is_ds_end_user' => $isDsEndUser]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('storeCustomer failed', [
                'message' => $e->getMessage(),
                'code' => $customerCode,
                'name' => $finalName,
            ]);
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan outlet: ' . $e->getMessage());
        }

        return redirect()->route('master.customers')->with('success', "Outlet / Toko [{$customerCode}] {$finalName} berhasil ditambahkan ke database.");
    }

    /**
     * Approve pengajuan outlet baru dari sales mobile -> otomatis masuk ke master customers
     */
    public function approveCustomerRequest(Request $request, $id)
    {
        $request->validate([
            'credit_limit' => 'nullable|numeric|min:0',
            'hari_pjp' => 'nullable|in:SENIN,SELASA,RABU,KAMIS,JUMAT,SABTU,MINGGU',
        ]);

        $reqRow = DB::table('customer_requests')->where('id', (int) $id)->first();
        if (!$reqRow) {
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('error', 'Data pengajuan outlet tidak ditemukan.');
        }

        if (!TerritoryScope::canAccessTap((int) $reqRow->tap_id)) {
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('error', 'Akses ditolak: Pengajuan outlet ini berada di luar wilayah TAP Anda.');
        }

        if ($reqRow->status !== 'PENDING') {
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('error', "Pengajuan [{$reqRow->request_code}] sudah diproses sebelumnya ({$reqRow->status}).");
        }

        $reqDigipos = $reqRow->is_digipos ? trim((string) ($reqRow->digipos_id ?? '')) : '';
        if ($reqDigipos !== '') {
            $dupCust = DB::table('customers')
                ->where('status', 'ACTIVE')
                ->whereRaw('LOWER(TRIM(digipos_id)) = ?', [mb_strtolower($reqDigipos)])
                ->first();
            if ($dupCust) {
                return redirect()->route('master.customers', ['tab' => 'requests'])
                    ->with('error', "Gagal menyetujui: ID DigiPOS [{$reqDigipos}] sudah terdaftar pada outlet aktif [{$dupCust->code}] {$dupCust->name}!");
            }
        }

        $creditLimit = $request->filled('credit_limit') ? (float) $request->input('credit_limit') : 10000000;
        $hariPjp = $request->filled('hari_pjp') ? strtoupper(trim((string) $request->input('hari_pjp'))) : null;
        $reviewer = auth()->user();

        DB::beginTransaction();
        try {
            $nextNum = ((int) DB::table('customers')->max('id')) + 1;
            $customerCode = 'CST-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            while (DB::table('customers')->where('code', $customerCode)->exists()) {
                $nextNum++;
                $customerCode = 'CST-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            }

            $customerId = DB::table('customers')->insertGetId(AuditStamp::onCreate('customers', [
                'tap_id' => (int) $reqRow->tap_id,
                'sales_id' => (int) $reqRow->sales_id,
                'code' => $customerCode,
                'is_digipos' => (bool) $reqRow->is_digipos,
                'digipos_id' => $reqRow->is_digipos ? $reqRow->digipos_id : null,
                'is_consignment' => true,
                'nomor_rs' => $reqRow->nomor_rs ?: $reqRow->phone,
                'name' => $reqRow->name,
                'type' => 'RETAIL',
                'phone' => $reqRow->phone,
                'customer_pic' => $reqRow->customer_pic,
                'customer_ktp' => $reqRow->customer_ktp,
                'npwp' => $reqRow->npwp,
                'alamat_npwp' => $reqRow->alamat_npwp,
                'hari_pjp' => $hariPjp,
                'address' => $reqRow->address,
                'latitude' => $reqRow->latitude,
                'longitude' => $reqRow->longitude,
                'kecamatan_name' => $reqRow->kecamatan_name,
                'kota_name' => $reqRow->kota_name,
                'provinsi_name' => $reqRow->provinsi_name,
                'credit_limit' => $creditLimit,
                'status' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // Jika nomor RS diisi, masukkan juga ke customer_rs_numbers sebagai RS utama
            if (!empty($reqRow->nomor_rs) && Schema::hasTable('customer_rs_numbers')) {
                DB::table('customer_rs_numbers')->insert(AuditStamp::onCreate('customer_rs_numbers', [
                    'customer_id' => $customerId,
                    'rs_number' => $reqRow->nomor_rs,
                    'rs_name' => 'RS Utama',
                    'chip_type' => 'ALL',
                    'is_primary' => true,
                    'status' => 'ACTIVE',
                    'notes' => 'Dari pengajuan mobile ' . $reqRow->request_code,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            // Jika admin mengisi hari PJP saat approve, langsung daftarkan ke customer_pjps
            if ($hariPjp && Schema::hasTable('customer_pjps')) {
                $existsPjp = DB::table('customer_pjps')
                    ->where('sales_id', (int) $reqRow->sales_id)
                    ->where('customer_id', $customerId)
                    ->where('day', $hariPjp)
                    ->exists();
                if (!$existsPjp) {
                    DB::table('customer_pjps')->insert(AuditStamp::onCreate('customer_pjps', [
                        'sales_id' => (int) $reqRow->sales_id,
                        'customer_id' => $customerId,
                        'day' => $hariPjp,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }

            DB::table('customer_requests')->where('id', (int) $id)->update(AuditStamp::onUpdateTx('customer_requests', [
                'status' => 'APPROVED',
                'approved_customer_id' => $customerId,
                'approved_credit_limit' => $creditLimit,
                'approved_hari_pjp' => $hariPjp,
                'reviewed_by' => $reviewer?->id,
                'reviewed_by_name' => $reviewer?->name ?? 'Admin',
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]));

            if (Schema::hasTable('sales_activities')) {
                $salesUserId = (int) (DB::table('users')->where('sales_id', (int) $reqRow->sales_id)->value('id') ?? ($reviewer?->id ?? 1));
                $pjpText = $hariPjp ? " • Jadwal PJP: {$hariPjp}" : ' • Jadwal PJP menyusul';
                DB::table('sales_activities')->insert([
                    'user_id' => $salesUserId,
                    'sales_id' => (int) $reqRow->sales_id,
                    'customer_id' => $customerId,
                    'activity_type' => 'OUTLET_REQUEST_APPROVED',
                    'title' => "Outlet Disetujui: {$reqRow->name}",
                    'subtitle' => "Kode resmi {$customerCode} oleh " . ($reviewer?->name ?? 'Admin') . $pjpText,
                    'badge_text' => 'DISETUJUI',
                    'badge_tone' => 'emerald',
                    'reference_type' => 'customer_requests',
                    'reference_id' => (int) $id,
                    'meta_json' => json_encode(['clickable' => false]),
                    'occurred_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('success', "Pengajuan [{$reqRow->request_code}] disetujui! Outlet [{$customerCode}] {$reqRow->name} kini aktif di Master Customers.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('error', 'Gagal menyetujui pengajuan outlet: ' . $e->getMessage());
        }
    }

    /**
     * Tolak pengajuan outlet baru dari sales mobile dengan catatan alasan
     */
    public function rejectCustomerRequest(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $reqRow = DB::table('customer_requests')->where('id', (int) $id)->first();
        if (!$reqRow) {
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('error', 'Data pengajuan outlet tidak ditemukan.');
        }

        if (!TerritoryScope::canAccessTap((int) $reqRow->tap_id)) {
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('error', 'Akses ditolak: Pengajuan outlet ini berada di luar wilayah TAP Anda.');
        }

        if ($reqRow->status !== 'PENDING') {
            return redirect()->route('master.customers', ['tab' => 'requests'])
                ->with('error', "Pengajuan [{$reqRow->request_code}] sudah diproses sebelumnya ({$reqRow->status}).");
        }

        $reason = trim((string) $request->input('rejection_reason'));
        $reviewer = auth()->user();

        DB::table('customer_requests')->where('id', (int) $id)->update(AuditStamp::onUpdateTx('customer_requests', [
            'status' => 'REJECTED',
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewer?->id,
            'reviewed_by_name' => $reviewer?->name ?? 'Admin',
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]));

        if (Schema::hasTable('sales_activities')) {
            $salesUserId = (int) (DB::table('users')->where('sales_id', (int) $reqRow->sales_id)->value('id') ?? ($reviewer?->id ?? 1));
            DB::table('sales_activities')->insert([
                'user_id' => $salesUserId,
                'sales_id' => (int) $reqRow->sales_id,
                'customer_id' => null,
                'activity_type' => 'OUTLET_REQUEST_REJECTED',
                'title' => "Pengajuan Outlet Ditolak: {$reqRow->name}",
                'subtitle' => "Alasan: {$reason}",
                'badge_text' => 'DITOLAK',
                'badge_tone' => 'rose',
                'reference_type' => 'customer_requests',
                'reference_id' => (int) $id,
                'meta_json' => json_encode(['clickable' => false]),
                'occurred_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('master.customers', ['tab' => 'requests'])
            ->with('success', "Pengajuan [{$reqRow->request_code}] {$reqRow->name} telah ditolak.");
    }

    public function updateCustomer(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'tap_id' => 'required|exists:taps,id',
            'sales_id' => 'nullable|exists:sales,id',
            'type' => 'nullable|in:RETAIL,GROSIR',
            'is_digipos' => 'nullable',
            'digipos_id' => 'nullable|string|max:50',
            'is_consignment' => 'nullable',
            'nomor_rs' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:20',
            'customer_pic' => 'nullable|string|max:100',
            'customer_ktp' => 'nullable|string|max:30',
            'npwp' => 'nullable|string|max:30',
            'alamat_npwp' => 'nullable|string|max:500',
            'hari_pjp' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'kelurahan_name' => 'nullable|string|max:100',
            'kecamatan_name' => 'nullable|string|max:100',
            'kota_name' => 'nullable|string|max:100',
            'provinsi_name' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        if (!TerritoryScope::canAccessTap((int) $request->tap_id)) {
            return redirect()->route('master.customers')->with('error', 'Akses ditolak: Anda tidak memiliki otorisasi wilayah untuk TAP tersebut.');
        }

        $isDigipos = $request->boolean('is_digipos');
        $isConsignment = $request->has('is_consignment') ? $request->boolean('is_consignment') : true;
        $rawDigipos = trim((string) $request->input('digipos_id', ''));
        $digiposId = ($isDigipos && $rawDigipos !== '') ? $rawDigipos : null;

        if ($digiposId !== null && strtoupper((string) $request->status) === 'ACTIVE') {
            $dupCust = DB::table('customers')
                ->where('id', '!=', (int) $id)
                ->where('status', 'ACTIVE')
                ->whereRaw('LOWER(TRIM(digipos_id)) = ?', [mb_strtolower($digiposId)])
                ->first();
            if ($dupCust) {
                return redirect()->back()->withInput()->with(
                    'error',
                    "ID DigiPOS [{$digiposId}] sudah digunakan oleh outlet aktif lain: [{$dupCust->code}] {$dupCust->name}!"
                );
            }
        }

        DB::table('customers')->where('id', $id)->update(AuditStamp::onUpdate('customers', [
            'name' => $request->name,
            'tap_id' => $request->tap_id,
            'sales_id' => $request->sales_id,
            'type' => $request->type,
            'is_digipos' => $isDigipos,
            'digipos_id' => $digiposId,
            'is_consignment' => $isConsignment,
            'nomor_rs' => $request->nomor_rs,
            'phone' => $request->phone,
            'customer_pic' => $request->customer_pic,
            'customer_ktp' => $request->customer_ktp,
            'npwp' => $request->npwp ? trim($request->npwp) : null,
            'alamat_npwp' => $request->alamat_npwp ? trim($request->alamat_npwp) : null,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'kelurahan_name' => $request->kelurahan_name,
            'kecamatan_name' => $request->kecamatan_name,
            'kota_name' => $request->kota_name,
            'provinsi_name' => $request->provinsi_name,
            'credit_limit' => $request->credit_limit !== null ? (float) $request->credit_limit : 0,
            'status' => $request->status,
            'updated_at' => now(),
        ]));

        return redirect()->route('master.customers')->with('success', "Data Outlet / Toko [{$request->name}] berhasil diperbarui.");
    }

    public function users(Request $request)
    {
        $scope = TerritoryScope::for();
        $authUserId = (int) auth()->id();

        $usersRaw = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->leftJoin('sales', 'users.sales_id', '=', 'sales.id')
            ->leftJoin('taps as sales_taps', 'sales.tap_id', '=', 'sales_taps.id')
            ->leftJoin('clusters as sales_clusters', 'sales_taps.cluster_id', '=', 'sales_clusters.id')
            ->select(
                'users.*',
                'roles.name as role_name',
                'roles.slug as role_slug',
                'sales.code as sales_code',
                'sales.name as sales_name',
                'sales.phone as sales_phone',
                'sales.tap_id as sales_tap_id',
                'sales_taps.name as sales_tap',
                'sales_taps.cluster_id as sales_cluster_id',
                'sales_clusters.area_id as sales_area_id'
            )
            ->orderBy('users.id')
            ->get();

        $userIds = $usersRaw->pluck('id')->toArray();

        // Lookup hierarki wilayah untuk normalisasi efektif Area/Cluster/TAP tiap user
        $tapClusterMap = DB::table('taps')->pluck('cluster_id', 'id');
        $clusterAreaMap = DB::table('clusters')->pluck('area_id', 'id');
        $tapsByCluster = DB::table('taps')->select('id', 'cluster_id')->get()->groupBy('cluster_id');
        $clustersByArea = DB::table('clusters')->select('id', 'area_id')->get()->groupBy('area_id');

        // Ambil mapping dari tabel tunggal user_has_areas_clusters_taps_warehouses
        $allMappings = DB::table('user_has_areas_clusters_taps_warehouses')
            ->whereIn('user_id', $userIds)
            ->get()
            ->groupBy('user_id');

        // Ambil sesi mobile aktif per user untuk status & tombol Reset Sesi
        $activeMobileTokens = Schema::hasTable('mobile_access_tokens')
            ? DB::table('mobile_access_tokens')
                ->whereIn('user_id', $userIds)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->orderByDesc('id')
                ->get()
                ->groupBy('user_id')
            : collect();

        $users = $usersRaw->map(function ($u) use ($allMappings, $activeMobileTokens, $tapClusterMap, $clusterAreaMap, $tapsByCluster, $clustersByArea) {
            $userMaps = $allMappings->get($u->id, collect([]));
            $u->mapped_area_ids = $userMaps->pluck('area_id')->filter()->unique()->values()->map('intval')->toArray();
            $u->mapped_cluster_ids = $userMaps->pluck('cluster_id')->filter()->unique()->values()->map('intval')->toArray();
            $u->mapped_tap_ids = $userMaps->pluck('tap_id')->filter()->unique()->values()->map('intval')->toArray();

            // TAP yang mode auto all warehouses (+sales baru)
            $u->auto_tap_ids = $userMaps->where('is_all_warehouses', 1)->pluck('tap_id')->filter()->unique()->values()->map('intval')->toArray();

            // Gudang spesifik yang dicentang manual
            $u->mapped_warehouse_ids = $userMaps->where('is_all_warehouses', 0)->pluck('warehouse_id')->filter()->unique()->values()->map('intval')->toArray();

            // Hitung cakupan wilayah efektif (gabungan mapping eksplisit + TAP sales)
            $effTapIds = $u->mapped_tap_ids;
            $effClusterIds = $u->mapped_cluster_ids;
            $effAreaIds = $u->mapped_area_ids;

            if ($u->sales_tap_id) {
                $effTapIds[] = (int) $u->sales_tap_id;
            }
            if ($u->sales_cluster_id) {
                $effClusterIds[] = (int) $u->sales_cluster_id;
            }
            if ($u->sales_area_id) {
                $effAreaIds[] = (int) $u->sales_area_id;
            }

            // Jika ada mapping level cluster tanpa tap_id -> turunkan ke TAP-nya
            $clusterOnlyIds = $userMaps->whereNull('tap_id')->pluck('cluster_id')->filter()->unique()->map('intval')->all();
            foreach ($clusterOnlyIds as $cid) {
                foreach ($tapsByCluster->get($cid, collect([])) as $t) {
                    $effTapIds[] = (int) $t->id;
                }
            }

            // Jika ada mapping level area tanpa cluster_id & tap_id -> turunkan ke Cluster & TAP-nya
            $areaOnlyIds = $userMaps->whereNull('tap_id')->whereNull('cluster_id')->pluck('area_id')->filter()->unique()->map('intval')->all();
            foreach ($areaOnlyIds as $aid) {
                foreach ($clustersByArea->get($aid, collect([])) as $c) {
                    $effClusterIds[] = (int) $c->id;
                    foreach ($tapsByCluster->get($c->id, collect([])) as $t) {
                        $effTapIds[] = (int) $t->id;
                    }
                }
            }

            // Naikkan parent cluster & area dari TAP efektif
            foreach ($effTapIds as $tid) {
                $cid = $tapClusterMap->get($tid);
                if ($cid) {
                    $effClusterIds[] = (int) $cid;
                }
            }
            foreach ($effClusterIds as $cid) {
                $aid = $clusterAreaMap->get($cid);
                if ($aid) {
                    $effAreaIds[] = (int) $aid;
                }
            }

            $u->effective_tap_ids = array_values(array_unique(array_map('intval', $effTapIds)));
            $u->effective_cluster_ids = array_values(array_unique(array_map('intval', $effClusterIds)));
            $u->effective_area_ids = array_values(array_unique(array_map('intval', $effAreaIds)));
            $u->is_full_access_user = (bool) $u->has_full_access || in_array($u->role_slug, ['it_dev', 'super_admin'], true);

            $u->taps_count = count($u->effective_tap_ids);
            $u->warehouses_count = count($u->mapped_warehouse_ids);

            // Info sesi aktif Web / Mobile (untuk monitoring & tombol Paksa Logout)
            $u->is_it_dev_account = \App\Services\DeviceSessionGuard::isItDev($u);
            $mobTok = $activeMobileTokens->get($u->id)?->first();
            $hasWeb = !empty($u->active_web_session_id ?? null);
            $u->has_active_session = $hasWeb || ($mobTok !== null);
            if ($mobTok) {
                $u->active_session_platform = 'MOBILE';
                $u->active_session_device = (string) ($mobTok->device_name ?: 'Android');
                $u->active_session_since = \App\Services\DeviceSessionGuard::formatSince($mobTok->created_at ?? $mobTok->last_used_at);
            } elseif ($hasWeb) {
                $u->active_session_platform = 'WEB';
                $u->active_session_device = (string) ($u->active_web_device ?: 'Browser Web');
                $u->active_session_since = \App\Services\DeviceSessionGuard::formatSince($u->active_web_login_at ?? null);
            } else {
                $u->active_session_platform = null;
                $u->active_session_device = null;
                $u->active_session_since = null;
            }
            return $u;
        });

        // Batasi daftar user sesuai hak akses wilayah user yang login (termasuk active cluster di navbar)
        if (!$scope['is_full_access']) {
            $scopeTapIds = $scope['tap_ids'] ?? [];
            $scopeClusterIds = $scope['cluster_ids'] ?? [];
            $scopeAreaIds = $scope['area_ids'] ?? [];

            $users = $users->filter(function ($u) use ($authUserId, $scopeTapIds, $scopeClusterIds, $scopeAreaIds) {
                if ((int) $u->id === $authUserId) {
                    return true;
                }
                if ($u->is_full_access_user) {
                    return false;
                }
                if (!empty($u->effective_tap_ids)) {
                    return count(array_intersect($u->effective_tap_ids, $scopeTapIds)) > 0;
                }
                if (!empty($u->effective_cluster_ids)) {
                    return count(array_intersect($u->effective_cluster_ids, $scopeClusterIds)) > 0;
                }
                if (!empty($u->effective_area_ids)) {
                    return count(array_intersect($u->effective_area_ids, $scopeAreaIds)) > 0;
                }
                return false;
            })->values();
        }

        $roles = DB::table('roles')->orderBy('id')->get();
        $salesList = TerritoryScope::applyTapScope(
            DB::table('sales')->where('status', 'ACTIVE')->select('id', 'code', 'name', 'tap_id')->orderBy('name'),
            'sales.tap_id'
        )->get()->unique('id')->values();

        // Data filter wilayah sesuai hak akses user
        $areas = TerritoryScope::applyAreaScope(
            DB::table('areas')->where('status', 'ACTIVE')->select('id', 'code', 'name')->orderBy('name'),
            'areas.id'
        )->get();
        $clustersList = TerritoryScope::applyClusterScope(
            DB::table('clusters')->where('status', 'ACTIVE')->select('id', 'area_id', 'code', 'name')->orderBy('name'),
            'clusters.id'
        )->get();
        $tapsList = TerritoryScope::applyTapScope(
            DB::table('taps')->where('status', 'ACTIVE')->select('id', 'cluster_id', 'code', 'name')->orderBy('name'),
            'taps.id'
        )->get();

        // Buat struktur pohon wilayah: Area -> Cluster -> TAP -> Warehouses (sesuai hak akses wilayah)
        $clusters = $clustersList->groupBy('area_id');
        $taps = $tapsList->groupBy('cluster_id');
        $warehouses = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')
                ->leftJoin('sales', 'warehouses.sales_id', '=', 'sales.id')
                ->select('warehouses.*', 'sales.name as sales_person_name')
                ->where('warehouses.status', 'ACTIVE')
                ->orderBy('warehouses.type')
                ->orderBy('warehouses.name'),
            'warehouses.id'
        )->get()->groupBy('tap_id');

        $territoryTree = $areas->map(function ($area) use ($clusters, $taps, $warehouses) {
            $areaClusters = $clusters->get($area->id, collect([]))->map(function ($cluster) use ($taps, $warehouses) {
                $clusterTaps = $taps->get($cluster->id, collect([]))->map(function ($tap) use ($warehouses) {
                    $tapWhs = $warehouses->get($tap->id, collect([]))->values();
                    return [
                        'id' => (int)$tap->id,
                        'name' => $tap->name,
                        'code' => $tap->code,
                        'warehouses' => $tapWhs,
                    ];
                })->values();

                return [
                    'id' => (int)$cluster->id,
                    'name' => $cluster->name,
                    'code' => $cluster->code,
                    'taps' => $clusterTaps,
                ];
            })->values();

            return [
                'id' => (int)$area->id,
                'name' => $area->name,
                'code' => $area->code,
                'clusters' => $areaClusters,
            ];
        })->values();

        return view('master.users', [
            'users' => $users,
            'roles' => $roles,
            'salesList' => $salesList,
            'territoryTree' => $territoryTree,
            'areas' => $areas,
            'clusters' => $clustersList,
            'taps' => $tapsList,
        ]);
    }

    /**
     * Paksa Logout / Reset Sesi Aktif User (Web & Mobile)
     * Memerlukan permission users.force_logout (atau user IT-DEV / Super User).
     */
    public function forceLogoutUser(Request $request, $id)
    {
        $res = \App\Services\DeviceSessionGuard::forceLogoutUser(
            (int) $id,
            \Illuminate\Support\Facades\Auth::user(),
            $request->ip(),
            $request->userAgent()
        );

        if (empty($res['found'])) {
            return redirect()->back()->with('error', 'Akun pengguna tidak ditemukan.');
        }

        return redirect()->back()->with(
            'success',
            "Sesi aktif untuk akun '{$res['target_name']}' berhasil direset (Paksa Logout). User kini dapat login kembali."
        );
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email|max:150',
            'password' => 'required|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'phone' => 'nullable|string|max:20',
            'sales_id' => 'nullable|exists:sales,id',
            'signature_file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $signaturePath = $this->handleSignatureUpload($request);

        $userId = DB::table('users')->insertGetId(AuditStamp::onCreate('users', [
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role_id' => $request->role_id,
            'sales_id' => $request->sales_id,
            'phone' => $request->phone,
            'signature' => $signaturePath,
            'has_full_access' => 0,
            'is_ho_readonly' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        if ($request->sales_id) {
            DB::table('sales')->where('id', $request->sales_id)->update(AuditStamp::onUpdate('sales', [
                'user_id' => $userId,
                'updated_at' => now()
            ]));
        }

        // Sinkronisasi Spatie Role
        $createdUser = \App\Models\User::find($userId);
        $roleModel = \Spatie\Permission\Models\Role::find($request->role_id);
        if ($createdUser && $roleModel) {
            $createdUser->syncRoles([$roleModel->name]);
        }

        return redirect()->route('master.users')->with('success', "Akun pengguna [{$request->name}] berhasil dibuat. Silakan atur wilayah akses melalui tombol Mapping.");
    }

    public function updateUser(Request $request, $id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        if (!$user) {
            return redirect()->route('master.users')->with('error', 'Pengguna tidak ditemukan.');
        }

        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:150|unique:users,email,' . $id,
            'role_id' => 'required|exists:roles,id',
            'phone' => 'nullable|string|max:20',
            'sales_id' => 'nullable|exists:sales,id',
            'is_active' => 'required|in:0,1',
            'password' => 'nullable|string|min:6',
            'signature_file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $signaturePath = $this->handleSignatureUpload($request, $user->signature);

        $updateData = [
            'name' => $request->name,
            'email' => $request->email,
            'role_id' => $request->role_id,
            'sales_id' => $request->sales_id,
            'phone' => $request->phone,
            'signature' => $signaturePath,
            'is_active' => $request->is_active,
            'updated_at' => now(),
        ];

        if ($request->filled('password')) {
            $updateData['password'] = bcrypt($request->password);
        }

        DB::table('users')->where('id', $id)->update(AuditStamp::onUpdate('users', $updateData));

        if ($request->sales_id) {
            DB::table('sales')->where('id', $request->sales_id)->update(AuditStamp::onUpdate('sales', [
                'user_id' => $id,
                'updated_at' => now()
            ]));
        }

        // Sinkronisasi Spatie Role
        $updatedUser = \App\Models\User::find($id);
        $roleModel = \Spatie\Permission\Models\Role::find($request->role_id);
        if ($updatedUser && $roleModel) {
            $updatedUser->syncRoles([$roleModel->name]);
        }

        return redirect()->route('master.users')->with('success', "Data profil akun [{$request->name}] berhasil diperbarui.");
    }

    /**
     * Helper untuk upload file tanda tangan atau simpan base64 canvas
     */
    private function handleSignatureUpload(Request $request, $existingSignature = null)
    {
        $deleteSignatureFile = function (?string $relPath): void {
            if (!$relPath) {
                return;
            }
            $candidates = [
                public_path($relPath),
                storage_path('app/public/signatures/' . basename($relPath)),
            ];
            foreach ($candidates as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        };

        // 1. Opsi Hapus Tanda Tangan
        if ($request->input('signature_remove') == '1') {
            $deleteSignatureFile($existingSignature);
            return null;
        }

        $hasFile = $request->hasFile('signature_file');
        $hasCanvas = $request->filled('signature_canvas') && str_starts_with((string) $request->signature_canvas, 'data:image');

        // Jika tidak ada upload / canvas tanda tangan, langsung kembalikan nilai lama tanpa mkdir()
        if (!$hasFile && !$hasCanvas) {
            return $existingSignature;
        }

        // Pilih direktori yang benar-benar writable: prioritaskan public/uploads/signatures,
        // fallback ke storage/app/public/signatures (agar aman di server Linux ketika public/ read-only)
        $publicDir = public_path('uploads/signatures');
        $usePublic = (is_dir($publicDir) || @mkdir($publicDir, 0755, true)) && is_writable($publicDir);

        if ($usePublic) {
            $directory = $publicDir;
            $urlPrefix = 'uploads/signatures/';
        } else {
            $storageDir = storage_path('app/public/signatures');
            if (!is_dir($storageDir)) {
                @mkdir($storageDir, 0775, true);
            }
            $directory = $storageDir;
            $urlPrefix = 'user-signatures/';
        }

        // 2. Opsi Upload Berkas Gambar (PNG, JPG)
        if ($hasFile) {
            $file = $request->file('signature_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'sign_' . time() . '_' . uniqid() . '.' . $ext;
            $file->move($directory, $filename);

            $deleteSignatureFile($existingSignature);

            return $urlPrefix . $filename;
        }

        // 3. Opsi Goresan Canvas (Base64 PNG)
        if ($hasCanvas) {
            $dataUri = (string) $request->signature_canvas;
            $encodedData = substr($dataUri, strpos($dataUri, ',') + 1);
            $decodedData = base64_decode($encodedData);
            if ($decodedData) {
                $filename = 'sign_' . time() . '_' . uniqid() . '.png';
                file_put_contents($directory . DIRECTORY_SEPARATOR . $filename, $decodedData);

                $deleteSignatureFile($existingSignature);

                return $urlPrefix . $filename;
            }
        }

        return $existingSignature;
    }

    /**
     * Halaman Dedicated: Otorisasi Wilayah & Gudang Pengguna
     */
    public function userMapping($id)
    {
        $user = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->select('users.*', 'roles.name as role_name', 'roles.slug as role_slug')
            ->where('users.id', $id)
            ->first();

        if (!$user) {
            return redirect()->route('master.users')->with('error', 'Pengguna tidak ditemukan!');
        }

        $userMappings = DB::table('user_has_areas_clusters_taps_warehouses')
            ->where('user_id', $id)
            ->get();

        $mappedAreaIds = $userMappings->pluck('area_id')->filter()->unique()->values()->map('intval')->toArray();
        $mappedClusterIds = $userMappings->pluck('cluster_id')->filter()->unique()->values()->map('intval')->toArray();
        $mappedTapIds = $userMappings->pluck('tap_id')->filter()->unique()->values()->map('intval')->toArray();
        $autoTapIds = $userMappings->where('is_all_warehouses', 1)->pluck('tap_id')->filter()->unique()->values()->map('intval')->toArray();
        $customWhIds = $userMappings->where('is_all_warehouses', 0)->pluck('warehouse_id')->filter()->unique()->values()->map('intval')->toArray();

        // Buat struktur pohon wilayah sesuai hak akses wilayah user login: Area -> Cluster -> TAP -> Warehouses
        $areas = TerritoryScope::applyAreaScope(
            DB::table('areas')->where('status', 'ACTIVE')->orderBy('name'),
            'areas.id'
        )->get();
        $clusters = TerritoryScope::applyClusterScope(
            DB::table('clusters')->where('status', 'ACTIVE')->orderBy('name'),
            'clusters.id'
        )->get()->groupBy('area_id');
        $taps = TerritoryScope::applyTapScope(
            DB::table('taps')->where('status', 'ACTIVE')->orderBy('name'),
            'taps.id'
        )->get()->groupBy('cluster_id');
        $warehouses = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')
                ->leftJoin('sales', 'warehouses.sales_id', '=', 'sales.id')
                ->select('warehouses.*', 'sales.name as sales_person_name')
                ->where('warehouses.status', 'ACTIVE')
                ->orderBy('warehouses.type')
                ->orderBy('warehouses.name'),
            'warehouses.id'
        )->get()->groupBy('tap_id');

        $territoryTree = $areas->map(function ($area) use ($clusters, $taps, $warehouses) {
            $areaClusters = $clusters->get($area->id, collect([]))->map(function ($cluster) use ($taps, $warehouses) {
                $clusterTaps = $taps->get($cluster->id, collect([]))->map(function ($tap) use ($warehouses) {
                    $tapWhs = $warehouses->get($tap->id, collect([]))->values();
                    return [
                        'id' => (int)$tap->id,
                        'name' => $tap->name,
                        'code' => $tap->code,
                        'warehouses' => $tapWhs,
                    ];
                })->values();

                return [
                    'id' => (int)$cluster->id,
                    'name' => $cluster->name,
                    'code' => $cluster->code,
                    'taps' => $clusterTaps,
                ];
            })->values();

            return [
                'id' => (int)$area->id,
                'name' => $area->name,
                'code' => $area->code,
                'clusters' => $areaClusters,
            ];
        })->values();

        return view('master.user-mapping', compact(
            'user',
            'territoryTree',
            'mappedAreaIds',
            'mappedClusterIds',
            'mappedTapIds',
            'autoTapIds',
            'customWhIds'
        ));
    }

    /**
     * Otorisasi Wilayah & Gudang Transaksi (Pohon Cascading Tree)
     */
    public function saveUserMapping(Request $request, $id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        if (!$user) {
            return redirect()->route('master.users')->with('error', 'Data pengguna tidak ditemukan!');
        }

        $hasFullAccess = $request->input('has_full_access') == '1';
        $isHo = $request->input('is_ho_readonly') == '1';

        // 1. Update status akun pengguna
        DB::table('users')->where('id', $id)->update(AuditStamp::onUpdate('users', [
            'has_full_access' => $hasFullAccess ? 1 : 0,
            'is_ho_readonly' => $isHo ? 1 : 0,
            'updated_at' => now(),
        ]));

        // 2. Bersihkan riwayat mapping lama di tabel tunggal
        DB::table('user_has_areas_clusters_taps_warehouses')->where('user_id', $id)->delete();

        // 3. Jika bukan akses penuh, simpan pohon wilayah terpilih
        if (!$hasFullAccess) {
            $selectedTaps = array_filter(array_map('intval', $request->input('selected_taps', [])));
            $autoTapIds = array_filter(array_map('intval', $request->input('auto_taps', [])));
            $customWhs = array_filter(array_map('intval', $request->input('custom_warehouses', [])));

            $allTaps = DB::table('taps')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->select('taps.id as tap_id', 'taps.cluster_id', 'clusters.area_id')
                ->get()
                ->keyBy('tap_id');

            $recordsToInsert = [];

            foreach ($selectedTaps as $tId) {
                if (!isset($allTaps[$tId])) continue;
                $tapInfo = $allTaps[$tId];

                // Cek apakah TAP ini memilih mode auto all warehouses (+sales baru)
                $isAutoAll = in_array($tId, $autoTapIds);

                if ($isAutoAll) {
                    $recordsToInsert[] = [
                        'user_id' => $id,
                        'area_id' => $tapInfo->area_id,
                        'cluster_id' => $tapInfo->cluster_id,
                        'tap_id' => $tId,
                        'warehouse_id' => null,
                        'is_all_warehouses' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                } else {
                    // Ambil gudang spesifik yang dicentang di TAP ini
                    $tapWhs = DB::table('warehouses')->where('tap_id', $tId)->pluck('id')->toArray();
                    $checkedWhs = array_intersect($tapWhs, $customWhs);

                    if (!empty($checkedWhs)) {
                        foreach ($checkedWhs as $whId) {
                            $recordsToInsert[] = [
                                'user_id' => $id,
                                'area_id' => $tapInfo->area_id,
                                'cluster_id' => $tapInfo->cluster_id,
                                'tap_id' => $tId,
                                'warehouse_id' => $whId,
                                'is_all_warehouses' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    } else {
                        // Jika 0 gudang dicentang (misal TAP monitoring)
                        $recordsToInsert[] = [
                            'user_id' => $id,
                            'area_id' => $tapInfo->area_id,
                            'cluster_id' => $tapInfo->cluster_id,
                            'tap_id' => $tId,
                            'warehouse_id' => null,
                            'is_all_warehouses' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }

            if (!empty($recordsToInsert)) {
                DB::table('user_has_areas_clusters_taps_warehouses')->insert($recordsToInsert);
            }
        }

        $statusMsg = $hasFullAccess 
            ? "Hak akses akun [{$user->name}] diatur ke: Akses Penuh (Semua Wilayah & Gudang)."
            : ($isHo 
                ? "Akun [{$user->name}] dikonfigurasi sebagai Mode Monitoring (Read-Only: hanya melihat laporan wilayah)."
                : "Hak akses wilayah dan gudang untuk akun [{$user->name}] berhasil diperbarui.");

        return redirect()->route('master.users.mapping', $id)->with('success', $statusMsg);
    }

    // ========================================================
    // MASTER TAMBAHAN 1: REKENING BANK & KAS PT
    // ========================================================
    public function banks(Request $request)
    {
        if (DB::table('company_banks')->count() === 0) {
            DB::table('company_banks')->insert([
                [
                    'bank_name' => 'Bank Central Asia (BCA)',
                    'account_number' => '8830-192-831',
                    'account_holder' => 'PT WAHANA PUTRA YUDHA',
                    'branch_name' => 'KCU Tangerang Kisamaun',
                    'account_type' => 'BANK',
                    'balance' => 450000000,
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'bank_name' => 'Bank Mandiri',
                    'account_number' => '155-00-9823101-2',
                    'account_holder' => 'PT WAHANA PUTRA YUDHA',
                    'branch_name' => 'KC Bintaro Sektor 7',
                    'account_type' => 'BANK',
                    'balance' => 280000000,
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'bank_name' => 'Bank Syariah Indonesia (BSI)',
                    'account_number' => '712-093-8491',
                    'account_holder' => 'PT WAHANA PUTRA YUDHA',
                    'branch_name' => 'KC BSD City Serpong',
                    'account_type' => 'BANK',
                    'balance' => 125000000,
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'bank_name' => 'Kas Operasional Kasir',
                    'account_number' => 'KAS-TGR-01',
                    'account_holder' => 'Bendahara Kasir TAP Tangerang',
                    'branch_name' => 'Kantor TAP Tangerang',
                    'account_type' => 'CASH',
                    'balance' => 15450000,
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'bank_name' => 'Kas Operasional Kasir',
                    'account_number' => 'KAS-SRP-02',
                    'account_holder' => 'Bendahara Kasir TAP Serpong',
                    'branch_name' => 'Kantor TAP Serpong',
                    'account_type' => 'CASH',
                    'balance' => 8750000,
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $banks = DB::table('company_banks')->orderBy('account_type')->orderBy('bank_name')->get();

        $kpi = [
            'total_accounts' => $banks->count(),
            'total_balance' => $banks->where('status', 'ACTIVE')->sum('balance'),
            'bank_count' => $banks->where('account_type', 'BANK')->count(),
            'cash_count' => $banks->where('account_type', 'CASH')->count(),
        ];

        return view('master.banks', compact('banks', 'kpi'));
    }

    public function storeBank(Request $request)
    {
        $request->validate([
            'bank_name' => 'required|string|max:60',
            'account_number' => 'nullable|string|max:50',
            'account_holder' => 'required|string|max:100',
            'branch_name' => 'nullable|string|max:100',
            'account_type' => 'required|in:BANK,CASH',
            'balance' => 'required|numeric|min:0',
        ]);

        DB::table('company_banks')->insert(AuditStamp::onCreate('company_banks', [
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number ?: 'KAS-' . strtoupper(substr(uniqid(), -4)),
            'account_holder' => $request->account_holder,
            'branch_name' => $request->branch_name,
            'account_type' => $request->account_type,
            'balance' => $request->balance,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.banks')->with('success', "Rekening [{$request->bank_name} - {$request->account_holder}] berhasil ditambahkan.");
    }

    // ========================================================
    // MASTER TAMBAHAN 2: VENDOR & PRINCIPAL
    // ========================================================
    public function vendors(Request $request)
    {
        if (DB::table('vendors')->count() === 0) {
            DB::table('vendors')->insert([
                [
                    'code' => 'VDR-001',
                    'name' => 'PT Telekomunikasi Selular (Telkomsel)',
                    'category' => 'PRINCIPAL_TELCO',
                    'contact_person' => 'Bpk. Arya Wibowo (Account Manager)',
                    'phone' => '021-5240123',
                    'email' => 'corporate.sales@telkomsel.co.id',
                    'address' => 'Telkom Landmark Tower, Jl. Gatot Subroto No. 52, Jakarta Selatan',
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code' => 'VDR-002',
                    'name' => 'CV Mandiri Perkasa Printing',
                    'category' => 'PRINTING_VOUCHER',
                    'contact_person' => 'Bpk. Bambang Sutrisno',
                    'phone' => '0812-8899-2211',
                    'email' => 'sales@mandiriprinting.com',
                    'address' => 'Kawasan Industri Manis Blok C No. 4, Jatiuwung, Tangerang',
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code' => 'VDR-003',
                    'name' => 'PT Graha Media Distribusi',
                    'category' => 'MERCHANDISE_POSM',
                    'contact_person' => 'Ibu Ratna Dewi',
                    'phone' => '021-5830911',
                    'email' => 'cs@grahamedia.co.id',
                    'address' => 'Ruko ITC BSD Sektor 7 No. 12, Serpong, Tangerang Selatan',
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code' => 'VDR-004',
                    'name' => 'PT Logistik Nusantara Express',
                    'category' => 'LOGISTIK_ARMADA',
                    'contact_person' => 'Bpk. Dedi Kurniawan',
                    'phone' => '0811-9022-3344',
                    'email' => 'ops@logistiknusantara.co.id',
                    'address' => 'Jl. Daan Mogot Km. 19 No. 88, Batuceper, Tangerang',
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $vendors = DB::table('vendors')->orderBy('code')->get();

        $kpi = [
            'total_vendors' => $vendors->count(),
            'active_vendors' => $vendors->where('status', 'ACTIVE')->count(),
            'principal_count' => $vendors->where('category', 'PRINCIPAL_TELCO')->count(),
            'supplies_count' => $vendors->whereIn('category', ['PRINTING_VOUCHER', 'MERCHANDISE_POSM', 'LOGISTIK_ARMADA'])->count(),
        ];

        return view('master.vendors', compact('vendors', 'kpi'));
    }

    public function storeVendor(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'category' => 'required|string|max:60',
            'contact_person' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
        ]);

        $nextNum = DB::table('vendors')->count() + 1;
        $code = 'VDR-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        DB::table('vendors')->insert(AuditStamp::onCreate('vendors', [
            'code' => $code,
            'name' => $request->name,
            'category' => $request->category,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.vendors')->with('success', "Vendor [{$code} - {$request->name}] berhasil didaftarkan.");
    }

    // ========================================================
    // MASTER TAMBAHAN 3: SKEMA HARGA (PRICE PROFILE)
    // ========================================================
    public function priceProfiles(Request $request)
    {
        if (DB::table('price_profiles')->count() === 0) {
            DB::table('price_profiles')->insert([
                [
                    'code' => 'PRC-RS',
                    'name' => 'Tier Retail Outlet (RS)',
                    'segment' => 'RS',
                    'discount_percentage' => 0.00,
                    'min_order_qty' => 1,
                    'description' => 'Skema harga normal untuk konter pulsa retail umum / outlet sell-through.',
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code' => 'PRC-BOS',
                    'name' => 'Tier Grosir / Bakul (BOS)',
                    'segment' => 'BOS',
                    'discount_percentage' => 2.50,
                    'min_order_qty' => 50,
                    'description' => 'Skema harga khusus pembelian grosir partai (Bakul Kuota) dengan volume order tinggi.',
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code' => 'PRC-SD',
                    'name' => 'Tier Sub-Distributor (SD)',
                    'segment' => 'SD',
                    'discount_percentage' => 4.50,
                    'min_order_qty' => 250,
                    'description' => 'Skema harga distributor cabang sub-wilayah dengan komitmen buffer stok wilayah cluster.',
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $profiles = DB::table('price_profiles')->orderBy('code')->get();

        $kpi = [
            'total_profiles' => $profiles->count(),
            'active_profiles' => $profiles->where('status', 'ACTIVE')->count(),
            'rs_count' => DB::table('customers')->where('status', 'ACTIVE')->count(),
        ];

        return view('master.price_profiles', compact('profiles', 'kpi'));
    }

    public function storePriceProfile(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:30|unique:price_profiles,code',
            'name' => 'required|string|max:100',
            'segment' => 'required|in:RS,BOS,SD',
            'discount_percentage' => 'required|numeric|min:0|max:100',
            'min_order_qty' => 'required|integer|min:1',
            'description' => 'nullable|string',
        ]);

        DB::table('price_profiles')->insert(AuditStamp::onCreate('price_profiles', [
            'code' => strtoupper($request->code),
            'name' => $request->name,
            'segment' => $request->segment,
            'discount_percentage' => $request->discount_percentage,
            'min_order_qty' => $request->min_order_qty,
            'description' => $request->description,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return redirect()->route('master.price-profiles')->with('success', "Skema harga [{$request->code} - {$request->name}] berhasil ditambahkan.");
    }

    // ========================================================
    // MASTER TAMBAHAN 4, 5, 6: PREVIEWS & SEGMENTS
    // ========================================================
    public function customerSegments()
    {
        return view('master.customer_segments');
    }

    public function territories()
    {
        return view('master.territories');
    }

    public function approvalRules()
    {
        return view('master.approval_rules');
    }

    /**
     * Universal Switch Toggle Status (ACTIVE <-> INACTIVE) untuk Semua Data Master
     */
    public function toggleStatus(Request $request)
    {
        $request->validate([
            'entity' => 'required|string|in:customers,sales,products,product_categories,product_prices,programs,warehouses,banks,vendors,taps,price_profiles,users,customer_rs,sales_types,sales_levels',
            'id' => 'required|integer',
        ]);

        $entity = $request->entity;
        $id = $request->id;

        $mapping = [
            'customers' => ['table' => 'customers', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Toko / Outlet'],
            'sales' => ['table' => 'sales', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Salesman'],
            'products' => ['table' => 'products', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Produk'],
            'product_categories' => ['table' => 'product_categories', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Tipe Produk'],
            'product_prices' => ['table' => 'product_prices', 'name_col' => 'id', 'status_col' => 'status', 'label' => 'Harga Wilayah'],
            'programs' => ['table' => 'programs', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Program Harga'],
            'warehouses' => ['table' => 'warehouses', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Gudang'],
            'banks' => ['table' => 'company_banks', 'name_col' => 'bank_name', 'status_col' => 'status', 'label' => 'Rekening Bank'],
            'vendors' => ['table' => 'vendors', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Vendor'],
            'taps' => ['table' => 'taps', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Kantor Cabang TAP'],
            'price_profiles' => ['table' => 'price_profiles', 'name_col' => 'name', 'status_col' => 'status', 'label' => 'Skema Harga'],
            'users' => ['table' => 'users', 'name_col' => 'name', 'status_col' => 'is_active', 'label' => 'Pengguna', 'is_boolean' => true],
            'customer_rs' => ['table' => 'customer_rs_numbers', 'name_col' => 'rs_number', 'status_col' => 'status', 'label' => 'Nomor Chip RS'],
            'sales_types' => ['table' => 'sales_types', 'name_col' => 'type_name', 'status_col' => 'status', 'label' => 'Tipe Sales'],
            'sales_levels' => ['table' => 'sales_levels', 'name_col' => 'level_name', 'status_col' => 'status', 'label' => 'Level Sales'],
        ];

        $config = $mapping[$entity];
        $item = DB::table($config['table'])->where('id', $id)->first();

        if (!$item) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
            }
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }

        $isBoolean = $config['is_boolean'] ?? false;
        $statusCol = $config['status_col'];
        $nameCol = $config['name_col'];
        $itemName = $item->$nameCol ?? "ID #{$id}";

        if ($isBoolean) {
            $newVal = $item->$statusCol ? 0 : 1;
            $newStatusText = $newVal ? 'ACTIVE' : 'INACTIVE';
            $isActive = (bool) $newVal;
        } else {
            $currentVal = strtoupper($item->$statusCol ?? 'ACTIVE');
            $newVal = ($currentVal === 'ACTIVE') ? 'INACTIVE' : 'ACTIVE';
            $newStatusText = $newVal;
            $isActive = ($newVal === 'ACTIVE');
        }

        DB::table($config['table'])->where('id', $id)->update(AuditStamp::onUpdate($config['table'], [
            $statusCol => $newVal,
            'updated_at' => now(),
        ]));

        // Catat jejak audit log jika tabel activity_logs ada
        if (\Illuminate\Support\Facades\Schema::hasTable('activity_logs')) {
            DB::table('activity_logs')->insert([
                'user_id' => 1,
                'user_name' => 'Administrator ERP',
                'user_role' => 'Super Admin',
                'action' => 'TOGGLE_STATUS_' . strtoupper($entity),
                'module' => 'MASTER',
                'doc_number' => "MST-{$id}",
                'severity' => $isActive ? 'INFO' : 'WARNING',
                'description' => "Mengubah status {$config['label']} '{$itemName}' menjadi " . ($isActive ? 'AKTIF (ACTIVE/00)' : 'NON-AKTIF (INACTIVE/99)'),
                'ip_address' => $request->ip() ?? '127.0.0.1',
                'user_agent' => $request->userAgent() ?? 'System',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $statusLabel = $isActive ? 'AKTIF' : 'NON-AKTIF';
        $message = "Status {$config['label']} '{$itemName}' berhasil diubah menjadi {$statusLabel}!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_active' => $isActive,
                'status' => $newStatusText,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Master Rencana Kunjungan (PJP)
     */
    public function pjp(Request $request)
    {
        $salesList = TerritoryScope::applyTapScope(
            DB::table('sales')->where('status', 'ACTIVE'),
            'sales.tap_id'
        )->orderBy('name')->get();

        $taps = TerritoryScope::applyTapScope(
            DB::table('taps')->where('status', 'ACTIVE'),
            'taps.id'
        )->orderBy('name')->get();

        $days = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU'];

        $query = DB::table('customer_pjps')
            ->join('sales', 'customer_pjps.sales_id', '=', 'sales.id')
            ->join('customers', 'customer_pjps.customer_id', '=', 'customers.id')
            ->leftJoin('taps', 'customers.tap_id', '=', 'taps.id')
            ->select(
                'customer_pjps.*',
                'sales.code as sales_code',
                'sales.name as sales_name',
                'sales.phone as sales_phone',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'customers.address as customer_address',
                'customers.customer_pic',
                'customers.digipos_id',
                'customers.type as customer_type',
                'taps.name as tap_name'
            );

        TerritoryScope::applyTapScope($query, 'customers.tap_id');

        if ($request->filled('sales_id') && $request->sales_id !== 'ALL') {
            $query->where('customer_pjps.sales_id', $request->sales_id);
        }

        if ($request->filled('day') && $request->day !== 'ALL') {
            $query->where('customer_pjps.day', strtoupper($request->day));
        }

        if ($request->filled('tap_id') && $request->tap_id !== 'ALL') {
            $query->where('customers.tap_id', $request->tap_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('customers.name', 'like', "%{$s}%")
                    ->orWhere('customers.code', 'like', "%{$s}%")
                    ->orWhere('customers.digipos_id', 'like', "%{$s}%")
                    ->orWhere('sales.name', 'like', "%{$s}%")
                    ->orWhere('sales.code', 'like', "%{$s}%");
            });
        }

        $perPage = (int) $request->input('per_page', 25);
        $pjps = $query->orderBy('sales.name')
            ->orderByRaw("FIELD(customer_pjps.day, 'SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU')")
            ->orderBy('customer_pjps.sequence')
            ->paginate($perPage)
            ->withQueryString();

        $scopedStatsBase = TerritoryScope::applyTapScope(
            DB::table('customer_pjps')
                ->join('customers', 'customer_pjps.customer_id', '=', 'customers.id'),
            'customers.tap_id'
        );

        $totalSchedules = (clone $scopedStatsBase)->count();
        $totalCoveredOutlets = (clone $scopedStatsBase)->distinct('customer_pjps.customer_id')->count('customer_pjps.customer_id');
        $totalActiveSales = (clone $scopedStatsBase)->distinct('customer_pjps.sales_id')->count('customer_pjps.sales_id');

        $customersList = TerritoryScope::applyTapScope(
            DB::table('customers')
                ->select('id', 'code', 'name', 'address')
                ->where('status', 'ACTIVE'),
            'customers.tap_id'
        )->orderBy('name')->get();

        return view('master.pjp', compact(
            'pjps',
            'salesList',
            'taps',
            'days',
            'customersList',
            'totalSchedules',
            'totalCoveredOutlets',
            'totalActiveSales',
            'perPage'
        ));
    }

    /**
     * Sinkronisasi kolom legacy customers.hari_pjp dari tabel sumber kebenaran customer_pjps
     * agar data di tabel customers dan customer_pjps selalu 100% konsisten.
     */
    private function syncCustomerHariPjp(array $customerIds): void
    {
        if (!Schema::hasTable('customer_pjps') || !Schema::hasColumn('customers', 'hari_pjp')) {
            return;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $customerIds), fn ($v) => $v > 0)));
        if (empty($ids)) {
            return;
        }

        $dayOrder = ['SENIN' => 1, 'SELASA' => 2, 'RABU' => 3, 'KAMIS' => 4, 'JUMAT' => 5, 'SABTU' => 6, 'MINGGU' => 7];

        $rows = DB::table('customer_pjps')
            ->whereIn('customer_id', $ids)
            ->select('customer_id', 'day')
            ->get()
            ->groupBy('customer_id');

        foreach ($ids as $cid) {
            $days = isset($rows[$cid])
                ? $rows[$cid]->pluck('day')->map(fn ($d) => strtoupper(trim((string) $d)))->filter()->unique()->values()->all()
                : [];

            usort($days, fn ($a, $b) => ($dayOrder[$a] ?? 99) <=> ($dayOrder[$b] ?? 99));

            if (empty($days)) {
                $summary = null;
            } else {
                $joined = implode(',', $days);
                // Kolom customers.hari_pjp bertipe VARCHAR(20); jika gabungan hari > 20 char, gunakan hari pertama agar aman
                $summary = mb_strlen($joined) <= 20 ? $joined : $days[0];
            }

            DB::table('customers')->where('id', $cid)->update(['hari_pjp' => $summary]);
        }
    }

    public function storePjp(Request $request)
    {
        $request->validate([
            'sales_id' => 'required|exists:sales,id',
            'customer_id' => 'required|exists:customers,id',
            'day' => 'required|in:SENIN,SELASA,RABU,KAMIS,JUMAT,SABTU,MINGGU',
            'notes' => 'nullable|string|max:255',
        ]);

        $custTapId = DB::table('customers')->where('id', (int) $request->customer_id)->value('tap_id');
        $salesTapId = DB::table('sales')->where('id', (int) $request->sales_id)->value('tap_id');
        if (($custTapId && !TerritoryScope::canAccessTap((int) $custTapId)) || ($salesTapId && !TerritoryScope::canAccessTap((int) $salesTapId))) {
            return redirect()->back()->with('error', 'Akses ditolak: Customer atau Sales berada di luar wilayah wewenang Anda.');
        }

        $exists = DB::table('customer_pjps')
            ->where('sales_id', $request->sales_id)
            ->where('customer_id', $request->customer_id)
            ->where('day', $request->day)
            ->first();

        if ($exists) {
            return redirect()->back()->with('error', 'Toko ini sudah terdaftar pada jadwal hari tersebut untuk sales terpilih.');
        }

        DB::table('customer_pjps')->insert(AuditStamp::onCreate('customer_pjps', [
            'sales_id' => $request->sales_id,
            'customer_id' => $request->customer_id,
            'day' => $request->day,
            'sequence' => 1,
            'notes' => $request->notes ? trim($request->notes) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->syncCustomerHariPjp([(int) $request->customer_id]);

        return redirect()->back()->with('success', 'Jadwal kunjungan baru berhasil ditambahkan.');
    }

    public function updatePjp(Request $request, $id)
    {
        $request->validate([
            'sales_id' => 'nullable|exists:sales,id',
            'customer_id' => 'nullable|exists:customers,id',
            'day' => 'required|in:SENIN,SELASA,RABU,KAMIS,JUMAT,SABTU,MINGGU',
            'notes' => 'nullable|string|max:255',
        ]);

        $updateData = [
            'day' => $request->day,
            'notes' => $request->notes ? trim($request->notes) : null,
            'updated_at' => now(),
        ];

        if ($request->filled('sales_id')) {
            $updateData['sales_id'] = (int)$request->sales_id;
        }

        if ($request->filled('customer_id')) {
            $updateData['customer_id'] = (int)$request->customer_id;
        }

        // Cek duplikasi jadwal
        $current = DB::table('customer_pjps')->where('id', $id)->first();
        if (!$current) {
            return redirect()->back()->with('error', 'Jadwal PJP tidak ditemukan.');
        }

        $checkSalesId = $updateData['sales_id'] ?? $current->sales_id;
        $checkCustId = $updateData['customer_id'] ?? $current->customer_id;
        $checkDay = $updateData['day'];

        $custTapId = DB::table('customers')->where('id', (int) $checkCustId)->value('tap_id');
        $salesTapId = DB::table('sales')->where('id', (int) $checkSalesId)->value('tap_id');
        if (($custTapId && !TerritoryScope::canAccessTap((int) $custTapId)) || ($salesTapId && !TerritoryScope::canAccessTap((int) $salesTapId))) {
            return redirect()->back()->with('error', 'Akses ditolak: Jadwal PJP berada di luar wilayah wewenang Anda.');
        }

        $exists = DB::table('customer_pjps')
            ->where('id', '!=', $id)
            ->where('sales_id', $checkSalesId)
            ->where('customer_id', $checkCustId)
            ->where('day', $checkDay)
            ->first();

        if ($exists) {
            return redirect()->back()->with('error', 'Jadwal untuk Sales, Outlet, dan Hari tersebut sudah ada!');
        }

        DB::table('customer_pjps')->where('id', $id)->update(AuditStamp::onUpdate('customer_pjps', $updateData));
        $this->syncCustomerHariPjp([(int) $current->customer_id, (int) $checkCustId]);

        return redirect()->back()->with('success', 'Jadwal kunjungan PJP berhasil diperbarui.');
    }

    public function deletePjp($id)
    {
        $row = DB::table('customer_pjps')
            ->join('customers', 'customer_pjps.customer_id', '=', 'customers.id')
            ->where('customer_pjps.id', (int) $id)
            ->select('customer_pjps.id', 'customer_pjps.customer_id', 'customers.tap_id')
            ->first();

        if ($row && $row->tap_id && !TerritoryScope::canAccessTap((int) $row->tap_id)) {
            return redirect()->back()->with('error', 'Akses ditolak: Jadwal PJP berada di luar wilayah wewenang Anda.');
        }

        DB::table('customer_pjps')->where('id', $id)->delete();
        if ($row && !empty($row->customer_id)) {
            $this->syncCustomerHariPjp([(int) $row->customer_id]);
        }

        return redirect()->back()->with('success', 'Jadwal kunjungan berhasil dihapus.');
    }

    public function downloadPjpTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template PJP');

        // Ambil data Master Sales & Outlet aktif sesuai Cluster user yang mendownload
        $masterSales = TerritoryScope::applyClusterScope(
            DB::table('sales')
                ->join('taps', 'sales.tap_id', '=', 'taps.id')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->where('sales.status', 'ACTIVE')
                ->select(
                    'sales.code',
                    'sales.name',
                    'sales.sales_level',
                    'sales.sales_type',
                    'taps.name as tap_name',
                    'clusters.name as cluster_name'
                )
                ->orderBy('clusters.name')
                ->orderBy('taps.name')
                ->orderBy('sales.name'),
            'taps.cluster_id'
        )->get();

        $masterOutlets = TerritoryScope::applyClusterScope(
            DB::table('customers')
                ->join('taps', 'customers.tap_id', '=', 'taps.id')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->where('customers.status', 'ACTIVE')
                ->select(
                    'customers.code',
                    'customers.name',
                    'taps.name as tap_name',
                    'clusters.name as cluster_name',
                    'customers.address'
                )
                ->orderBy('clusters.name')
                ->orderBy('taps.name')
                ->orderBy('customers.name'),
            'taps.cluster_id'
        )->get();

        // Style Header Standar
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F172A']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ]
        ];

        // ============================================================
        // SHEET 1: TEMPLATE PJP
        // ============================================================
        $headers = [
            'KODE_SALES',
            'NAMA_SALES',
            'KODE_OUTLET',
            'NAMA_OUTLET',
            'HARI_KUNJUNGAN',
            'CATATAN'
        ];

        $col = 1;
        foreach ($headers as $h) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $sheet->setCellValue("{$colLetter}1", $h);
            $col++;
        }
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(25);

        // Contoh Data (diambil dari cluster user yang download)
        $sampleSales = $masterSales->take(2)->values();
        $sampleCustomers = $masterOutlets->take(4)->values();
        $rowNum = 2;

        if ($sampleSales->count() > 0 && $sampleCustomers->count() > 0) {
            $days = ['SENIN', 'SELASA', 'RABU', 'KAMIS'];
            $s1 = $sampleSales[0];
            $seq = 0;
            foreach ($sampleCustomers->take(3) as $c) {
                $sheet->setCellValue("A{$rowNum}", $s1->code);
                $sheet->setCellValue("B{$rowNum}", $s1->name);
                $sheet->setCellValue("C{$rowNum}", $c->code);
                $sheet->setCellValue("D{$rowNum}", $c->name);
                $sheet->setCellValue("E{$rowNum}", $days[$seq] ?? 'SENIN');
                $sheet->setCellValue("F{$rowNum}", 'Rute reguler');
                $seq++;
                $rowNum++;
            }

            if ($sampleSales->count() > 1 && $sampleCustomers->count() > 3) {
                $s2 = $sampleSales[1];
                $c4 = $sampleCustomers[3];
                $sheet->setCellValue("A{$rowNum}", $s2->code);
                $sheet->setCellValue("B{$rowNum}", $s2->name);
                $sheet->setCellValue("C{$rowNum}", $c4->code);
                $sheet->setCellValue("D{$rowNum}", $c4->name);
                $sheet->setCellValue("E{$rowNum}", 'JUMAT');
                $sheet->setCellValue("F{$rowNum}", 'Kunjungan akhir pekan');
                $rowNum++;
            }
        } else {
            $sheet->setCellValue("A2", 'SLS-001');
            $sheet->setCellValue("B2", 'Rian Hidayat');
            $sheet->setCellValue("C2", 'CST-001');
            $sheet->setCellValue("D2", 'Berkah Cell');
            $sheet->setCellValue("E2", 'SENIN');
            $sheet->setCellValue("F2", 'Contoh Jadwal');
        }

        foreach (range(1, 6) as $c) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // ============================================================
        // SHEET 2: DAFTAR SALES (SESUAI CLUSTER USER)
        // ============================================================
        $salesSheet = $spreadsheet->createSheet();
        $salesSheet->setTitle('Daftar Sales');
        $salesHeaders = ['KODE_SALES', 'NAMA_SALES', 'LEVEL', 'TIPE_SALES', 'TAP', 'CLUSTER'];
        foreach ($salesHeaders as $idx => $h) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $salesSheet->setCellValue("{$colLetter}1", $h);
        }
        $salesHeaderStyle = $headerStyle;
        $salesHeaderStyle['fill']['startColor']['rgb'] = '1E3A8A';
        $salesSheet->getStyle('A1:F1')->applyFromArray($salesHeaderStyle);
        $salesSheet->getRowDimension(1)->setRowHeight(24);
        $salesSheet->freezePane('A2');

        $r = 2;
        foreach ($masterSales as $ms) {
            $salesSheet->setCellValueExplicit("A{$r}", (string) $ms->code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $salesSheet->setCellValue("B{$r}", (string) $ms->name);
            $salesSheet->setCellValue("C{$r}", (string) ($ms->sales_level ?? 'SALES'));
            $salesSheet->setCellValue("D{$r}", (string) ($ms->sales_type ?? '-'));
            $salesSheet->setCellValue("E{$r}", (string) ($ms->tap_name ?? '-'));
            $salesSheet->setCellValue("F{$r}", (string) ($ms->cluster_name ?? '-'));
            $r++;
        }
        foreach (range(1, 6) as $c) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $salesSheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // ============================================================
        // SHEET 3: DAFTAR OUTLET (SESUAI CLUSTER USER)
        // ============================================================
        $outletSheet = $spreadsheet->createSheet();
        $outletSheet->setTitle('Daftar Outlet');
        $outletHeaders = ['KODE_OUTLET', 'NAMA_OUTLET', 'TAP', 'CLUSTER', 'ALAMAT'];
        foreach ($outletHeaders as $idx => $h) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $outletSheet->setCellValue("{$colLetter}1", $h);
        }
        $outletHeaderStyle = $headerStyle;
        $outletHeaderStyle['fill']['startColor']['rgb'] = '065F46';
        $outletSheet->getStyle('A1:E1')->applyFromArray($outletHeaderStyle);
        $outletSheet->getRowDimension(1)->setRowHeight(24);
        $outletSheet->freezePane('A2');

        $r = 2;
        foreach ($masterOutlets as $mo) {
            $outletSheet->setCellValueExplicit("A{$r}", (string) $mo->code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $outletSheet->setCellValue("B{$r}", (string) $mo->name);
            $outletSheet->setCellValue("C{$r}", (string) ($mo->tap_name ?? '-'));
            $outletSheet->setCellValue("D{$r}", (string) ($mo->cluster_name ?? '-'));
            $outletSheet->setCellValue("E{$r}", (string) ($mo->address ?? '-'));
            $r++;
        }
        foreach (range(1, 5) as $c) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $outletSheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // Pastikan Sheet 1 (Template PJP) aktif saat file dibuka
        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_Mapping_PJP.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function previewPjpUpload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'txt', 'xlsx'])) {
            return response()->json([
                'success' => false,
                'message' => 'Format file harus berupa .xlsx atau .csv',
            ], 422);
        }

        $rawRows = $this->parsePjpFile($file->getRealPath(), $ext);
        if (empty($rawRows) || count($rawRows) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'File kosong atau tidak memiliki baris data setelah header.',
            ], 422);
        }

        // Drop header
        array_shift($rawRows);

        $salesList = DB::table('sales')->select('id', 'code', 'name')->get()->keyBy(function ($item) {
            return strtoupper(trim($item->code));
        });
        $customersList = DB::table('customers')->select('id', 'code', 'name')->get()->keyBy(function ($item) {
            return strtoupper(trim($item->code));
        });

        $validDays = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU'];
        $parsedRows = [];
        $affectedSales = [];
        $validCount = 0;
        $invalidCount = 0;

        foreach ($rawRows as $idx => $cols) {
            if (empty(array_filter($cols, 'strlen'))) {
                continue;
            }

            $salesCode = strtoupper(trim($cols[0] ?? ''));
            $salesNameInput = trim($cols[1] ?? '');
            $customerCode = strtoupper(trim($cols[2] ?? ''));
            $customerNameInput = trim($cols[3] ?? '');
            $day = strtoupper(trim($cols[4] ?? ''));
            $notes = trim($cols[5] ?? '');
            if (!empty($cols[6])) {
                $notes = trim($cols[6]);
            }

            $errors = [];

            $salesObj = $salesList->get($salesCode);
            if (!$salesObj) {
                $errors[] = "Sales [{$salesCode}] tidak ditemukan";
            }

            $customerObj = $customersList->get($customerCode);
            if (!$customerObj) {
                $errors[] = "Outlet [{$customerCode}] tidak ditemukan";
            }

            if (!in_array($day, $validDays)) {
                $errors[] = "Hari '{$day}' tidak valid";
            }

            $isValid = empty($errors);
            if ($isValid) {
                $validCount++;
                if (!isset($affectedSales[$salesObj->id])) {
                    $affectedSales[$salesObj->id] = [
                        'id' => $salesObj->id,
                        'code' => $salesObj->code,
                        'name' => $salesObj->name,
                        'total_outlets' => 0,
                    ];
                }
                $affectedSales[$salesObj->id]['total_outlets']++;
            } else {
                $invalidCount++;
            }

            $parsedRows[] = [
                'row_num' => $idx + 2,
                'sales_id' => $salesObj ? $salesObj->id : null,
                'sales_code' => $salesCode,
                'sales_name' => $salesObj ? $salesObj->name : ($salesNameInput ?: '-'),
                'customer_id' => $customerObj ? $customerObj->id : null,
                'customer_code' => $customerCode,
                'customer_name' => $customerObj ? $customerObj->name : ($customerNameInput ?: '-'),
                'day' => $day,
                'sequence' => $idx + 1,
                'notes' => $notes,
                'is_valid' => $isValid,
                'error_msg' => implode(', ', $errors),
            ];
        }

        $previewToken = 'pjp_import_' . uniqid();
        session()->put($previewToken, [
            'affected_sales_ids' => array_keys($affectedSales),
            'valid_rows' => array_values(array_filter($parsedRows, function ($r) { return $r['is_valid']; })),
            'total_valid' => $validCount,
        ]);

        return response()->json([
            'success' => true,
            'preview_token' => $previewToken,
            'total_rows' => count($parsedRows),
            'valid_count' => $validCount,
            'invalid_count' => $invalidCount,
            'affected_sales' => array_values($affectedSales),
            'rows' => $parsedRows,
        ]);
    }

    public function confirmPjpUpload(Request $request)
    {
        $request->validate([
            'preview_token' => 'required|string',
        ]);

        $cached = session()->get($request->preview_token);
        if (!$cached || empty($cached['valid_rows'])) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pratinjau kedaluwarsa atau tidak ada data valid. Silakan upload ulang.',
            ], 422);
        }

        $affectedSalesIds = $cached['affected_sales_ids'];
        $validRows = $cached['valid_rows'];

        DB::beginTransaction();
        try {
            $oldCustomerIds = DB::table('customer_pjps')
                ->whereIn('sales_id', $affectedSalesIds)
                ->pluck('customer_id')
                ->all();

            // HANYA hapus jadwal lama milik sales yang ada di file Excel ini
            DB::table('customer_pjps')
                ->whereIn('sales_id', $affectedSalesIds)
                ->delete();

            $insertBatch = [];
            $newCustomerIds = [];
            $now = now();
            foreach ($validRows as $row) {
                $newCustomerIds[] = (int) $row['customer_id'];
                $insertBatch[] = AuditStamp::onCreate('customer_pjps', [
                    'sales_id' => $row['sales_id'],
                    'customer_id' => $row['customer_id'],
                    'day' => $row['day'],
                    'sequence' => $row['sequence'] ?? 1,
                    'notes' => $row['notes'] ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (array_chunk($insertBatch, 200) as $chunk) {
                DB::table('customer_pjps')->insert($chunk);
            }

            $this->syncCustomerHariPjp(array_merge($oldCustomerIds, $newCustomerIds));

            DB::commit();
            session()->forget($request->preview_token);

            $salesCount = count($affectedSalesIds);
            $rowCount = count($insertBatch);

            return response()->json([
                'success' => true,
                'message' => "Berhasil memperbarui jadwal PJP untuk {$salesCount} sales dengan total {$rowCount} kunjungan toko.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan ke database: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function parsePjpFile($filePath, $extension)
    {
        $rows = [];
        $extension = strtolower($extension);

        if (in_array($extension, ['csv', 'txt'])) {
            $handle = fopen($filePath, 'r');
            if (!$handle) return [];
            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = (strpos($firstLine, ';') !== false && strpos($firstLine, ',') === false) ? ';' : ',';

            while (($data = fgetcsv($handle, 2000, $delimiter)) !== false) {
                $rows[] = array_map(function ($val) {
                    return trim($val ?? '');
                }, $data);
            }
            fclose($handle);
            return $rows;
        }

        if ($extension === 'xlsx' || $extension === 'xls') {
            try {
                // Gunakan ZipArchive native untuk membaca file .xlsx secara langsung tanpa terhalang izin file Windows
                $zip = new \ZipArchive();
                if ($zip->open($filePath) === true) {
                    $sharedStrings = [];
                    $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
                    if ($sharedStringsXml !== false) {
                        $xmlStrings = simplexml_load_string($sharedStringsXml);
                        if ($xmlStrings) {
                            foreach ($xmlStrings->si as $si) {
                                if (isset($si->t)) {
                                    $sharedStrings[] = (string)$si->t;
                                } elseif (isset($si->r)) {
                                    $tCombined = '';
                                    foreach ($si->r as $rPart) {
                                        $tCombined .= (string)$rPart->t;
                                    }
                                    $sharedStrings[] = $tCombined;
                                } else {
                                    $sharedStrings[] = '';
                                }
                            }
                        }
                    }

                    // Ambil worksheet pertama (biasanya sheet1.xml)
                    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
                    if ($sheetXml !== false) {
                        $xmlSheet = simplexml_load_string($sheetXml);
                        if ($xmlSheet && isset($xmlSheet->sheetData)) {
                            foreach ($xmlSheet->sheetData->row as $row) {
                                $currentRow = [];
                                $colIndex = 0;
                                foreach ($row->c as $cell) {
                                    $coord = (string)$cell['r'];
                                    preg_match('/^([A-Z]+)(\d+)$/', $coord, $matches);
                                    $colLetters = $matches[1] ?? 'A';

                                    $targetCol = 0;
                                    $len = strlen($colLetters);
                                    for ($i = 0; $i < $len; $i++) {
                                        $targetCol = $targetCol * 26 + (ord($colLetters[$i]) - 64);
                                    }
                                    $targetIndex = $targetCol - 1;

                                    while ($colIndex < $targetIndex) {
                                        $currentRow[] = '';
                                        $colIndex++;
                                    }

                                    $type = (string)$cell['t'];
                                    $val = isset($cell->v) ? (string)$cell->v : '';

                                    if ($type === 's') {
                                        $strIdx = (int)$val;
                                        $val = $sharedStrings[$strIdx] ?? '';
                                    } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                                        $val = (string)$cell->is->t;
                                    }

                                    $currentRow[] = trim((string)$val);
                                    $colIndex++;
                                }
                                if (!empty($currentRow)) {
                                    $rows[] = $currentRow;
                                }
                            }
                        }
                    }
                    $zip->close();

                    if (!empty($rows)) {
                        return $rows;
                    }
                }
            } catch (\Throwable $e) {
                \Log::error('ZipArchive error parsing Excel PJP file: ' . $e->getMessage());
            }

            // Fallback ke PhpSpreadsheet jika format xls legacy atau zip reader tidak menghasilkan baris
            try {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                $sheetData = $worksheet->toArray(null, true, true, false);

                foreach ($sheetData as $row) {
                    if (is_array($row)) {
                        $rows[] = array_map(function ($v) {
                            return trim((string)($v ?? ''));
                        }, $row);
                    }
                }
                return $rows;
            } catch (\Throwable $e) {
                \Log::error('PhpSpreadsheet fallback error: ' . $e->getMessage());
                return $rows;
            }
        }

        return [];
    }

    /**
     * Download Template Excel (2 Sheet) untuk Upload Item & Harga Program Event:
     * - Sheet 1 ("Format Upload"): format isian SKU, Mode Harga, Nilai Harga, Min Qty, Catatan
     * - Sheet 2 ("Master Item Cluster"): daftar master produk aktif sesuai hak akses cluster user
     */
    public function downloadProgramItemsTemplate(Request $request)
    {
        $scope = TerritoryScope::for();
        $programId = $request->query('program_id');
        $program = $programId ? DB::table('programs')->where('id', (int) $programId)->first() : null;
        $hasClusterCol = \Illuminate\Support\Facades\Schema::hasColumn('products', 'cluster_id');

        $productQuery = DB::table('products')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->where('products.status', 'ACTIVE');

        if ($hasClusterCol) {
            $productQuery->leftJoin('clusters', 'products.cluster_id', '=', 'clusters.id')
                ->select(
                    'products.sku',
                    'products.name',
                    'products.type',
                    'products.selling_price',
                    'products.uom',
                    'product_categories.name as category_name',
                    'clusters.name as cluster_name'
                );

            if (!$scope['is_full_access']) {
                $productQuery->where(function ($q) use ($scope) {
                    $q->whereNull('products.cluster_id');
                    if (!empty($scope['cluster_ids'])) {
                        $q->orWhereIn('products.cluster_id', $scope['cluster_ids']);
                    }
                });
            }

            if ($program && !empty($program->cluster_id)) {
                $productQuery->where(function ($q) use ($program) {
                    $q->whereNull('products.cluster_id')
                        ->orWhere('products.cluster_id', $program->cluster_id);
                });
            }
        } else {
            $productQuery->select(
                'products.sku',
                'products.name',
                'products.type',
                'products.selling_price',
                'products.uom',
                'product_categories.name as category_name',
                DB::raw('NULL as cluster_name')
            );
        }

        $masterProducts = $productQuery->orderBy('products.name')->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // ===== SHEET 1: FORMAT UPLOAD =====
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Format Upload');

        $headers1 = ['SKU_PRODUK', 'MODE_HARGA', 'NILAI_HARGA', 'MIN_QTY', 'CATATAN'];
        foreach ($headers1 as $idx => $label) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet1->setCellValue($col . '1', $label);
            $sheet1->getStyle($col . '1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '8A1538']],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet1->getRowDimension(1)->setRowHeight(26);

        $sampleProduct = $masterProducts->first();
        $sampleSku = $sampleProduct ? $sampleProduct->sku : 'SA-CONTOH-01';
        $samplePrice = $sampleProduct ? max(0, (int) round((float) $sampleProduct->selling_price - 1000)) : 25000;
        $sheet1->setCellValue('A2', $sampleSku);
        $sheet1->setCellValue('B2', 'FIXED');
        $sheet1->setCellValue('C2', $samplePrice);
        $sheet1->setCellValue('D2', 1);
        $sheet1->setCellValue('E2', 'Contoh baris (hapus atau ganti dengan SKU dari Sheet 2)');
        $sheet1->getStyle('A2:E2')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFF7ED');

        // ===== SHEET 2: MASTER ITEM BERDASARKAN CLUSTER USER =====
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Master Item Cluster');

        $headers2 = ['SKU_PRODUK', 'NAMA_PRODUK', 'KATEGORI', 'CLUSTER', 'HARGA_NORMAL', 'UOM'];
        foreach ($headers2 as $idx => $label) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet2->setCellValue($col . '1', $label);
            $sheet2->getStyle($col . '1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet2->getRowDimension(1)->setRowHeight(26);

        $rowNum = 2;
        foreach ($masterProducts as $mp) {
            $sheet2->setCellValue('A' . $rowNum, $mp->sku);
            $sheet2->setCellValue('B' . $rowNum, $mp->name);
            $sheet2->setCellValue('C' . $rowNum, $mp->category_name ?: $mp->type);
            $sheet2->setCellValue('D' . $rowNum, $mp->cluster_name ?: 'Global (Semua Cluster)');
            $sheet2->setCellValue('E' . $rowNum, (float) $mp->selling_price);
            $sheet2->setCellValue('F' . $rowNum, $mp->uom);
            $rowNum++;
        }

        $spreadsheet->setActiveSheetIndex(0);
        $fileName = 'Template_Item_Program_' . ($program ? preg_replace('/[^A-Za-z0-9_-]/', '_', $program->code) . '_' : '') . date('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Preview & Validasi Upload Excel Item Program Event (membaca Sheet 1).
     */
    public function previewProgramItemsUpload(Request $request)
    {
        $request->validate([
            'program_id' => 'required|exists:programs,id',
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ]);

        $programId = (int) $request->input('program_id');
        $program = DB::table('programs')->where('id', $programId)->first();
        if (!$program) {
            return response()->json(['success' => false, 'message' => 'Program tidak ditemukan.'], 404);
        }

        $scope = TerritoryScope::for();
        $hasClusterCol = \Illuminate\Support\Facades\Schema::hasColumn('products', 'cluster_id');

        $productQuery = DB::table('products')->where('status', 'ACTIVE');
        if ($hasClusterCol && !$scope['is_full_access']) {
            $productQuery->where(function ($q) use ($scope) {
                $q->whereNull('cluster_id');
                if (!empty($scope['cluster_ids'])) {
                    $q->orWhereIn('cluster_id', $scope['cluster_ids']);
                }
            });
        }
        $allowedProducts = $productQuery->get()->keyBy(fn ($p) => strtoupper(trim((string) $p->sku)));

        $existingItems = DB::table('program_items')
            ->where('program_id', $programId)
            ->pluck('id', 'product_id')
            ->all();

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $rawRows = [];

        try {
            if (in_array($ext, ['xlsx', 'xls'], true)) {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file->getRealPath());
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($file->getRealPath());
                $sheet = $spreadsheet->getSheet(0);
                foreach ($sheet->toArray(null, true, true, false) as $row) {
                    $rawRows[] = array_map(fn ($v) => trim((string) ($v ?? '')), is_array($row) ? $row : []);
                }
            } else {
                $rawRows = $this->parseSpreadsheetFile($file->getRealPath(), $ext);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage(),
            ], 422);
        }

        $validRows = [];
        $invalidRows = [];
        $seenSkus = [];
        $willInsert = 0;
        $willUpdate = 0;

        foreach ($rawRows as $idx => $cols) {
            $rowNumber = $idx + 1;
            $sku = strtoupper(trim((string) ($cols[0] ?? '')));
            if ($rowNumber === 1 && in_array($sku, ['SKU_PRODUK', 'SKU', 'KODE_PRODUK'], true)) {
                continue;
            }
            if ($sku === '' && trim((string) ($cols[2] ?? '')) === '') {
                continue;
            }

            $modeRaw = strtoupper(trim((string) ($cols[1] ?? 'FIXED')));
            if ($modeRaw === '') $modeRaw = 'FIXED';
            $priceRaw = preg_replace('/[^0-9.]/', '', (string) ($cols[2] ?? ''));
            $minQtyRaw = trim((string) ($cols[3] ?? '1'));
            $notes = trim((string) ($cols[4] ?? ''));

            $errors = [];
            if ($sku === '') {
                $errors[] = 'SKU kosong';
            } elseif (!isset($allowedProducts[$sku])) {
                $errors[] = 'SKU tidak ditemukan atau di luar cluster Anda';
            }
            if (!in_array($modeRaw, ['FIXED', 'DISCOUNT_NOMINAL', 'MARKUP_NOMINAL'], true)) {
                $errors[] = "Mode harga '{$modeRaw}' tidak valid (pakai FIXED / DISCOUNT_NOMINAL / MARKUP_NOMINAL)";
            }
            if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) {
                $errors[] = 'Nilai harga harus angka >= 0';
            }
            $minQty = ($minQtyRaw === '' ? 1 : (int) $minQtyRaw);
            if ($minQty < 1) {
                $errors[] = 'Min Qty minimal 1';
            }
            if ($sku !== '' && isset($seenSkus[$sku])) {
                $errors[] = 'SKU duplikat di dalam file upload';
            }

            if (!empty($errors)) {
                $invalidRows[] = [
                    'row' => $rowNumber,
                    'sku' => $sku,
                    'price_mode' => $modeRaw,
                    'price_value' => $priceRaw,
                    'min_qty' => $minQtyRaw,
                    'reason' => implode('; ', $errors),
                ];
                continue;
            }

            $seenSkus[$sku] = true;
            $prod = $allowedProducts[$sku];
            $isUpdate = isset($existingItems[$prod->id]);
            if ($isUpdate) $willUpdate++; else $willInsert++;

            $validRows[] = [
                'row' => $rowNumber,
                'product_id' => (int) $prod->id,
                'sku' => $prod->sku,
                'product_name' => $prod->name,
                'normal_price' => (float) $prod->selling_price,
                'price_mode' => $modeRaw,
                'price_value' => (float) $priceRaw,
                'min_qty' => $minQty,
                'notes' => mb_substr($notes, 0, 255),
                'action' => $isUpdate ? 'UPDATE' : 'INSERT',
            ];
        }

        return response()->json([
            'success' => true,
            'program_id' => $programId,
            'program_name' => $program->name,
            'total_rows' => count($validRows) + count($invalidRows),
            'valid_count' => count($validRows),
            'invalid_count' => count($invalidRows),
            'will_insert' => $willInsert,
            'will_update' => $willUpdate,
            'valid_rows' => $validRows,
            'invalid_rows' => $invalidRows,
        ]);
    }

    /**
     * Konfirmasi Simpan Massal Item Program Event (Upsert).
     */
    public function confirmProgramItemsUpload(Request $request)
    {
        $request->validate([
            'program_id' => 'required|exists:programs,id',
            'rows' => 'required|array|min:1',
            'rows.*.product_id' => 'required|exists:products,id',
            'rows.*.price_mode' => 'required|in:FIXED,DISCOUNT_NOMINAL,MARKUP_NOMINAL',
            'rows.*.price_value' => 'required|numeric|min:0',
            'rows.*.min_qty' => 'nullable|integer|min:1',
            'rows.*.notes' => 'nullable|string|max:255',
        ]);

        $programId = (int) $request->input('program_id');
        $rows = $request->input('rows', []);
        $inserted = 0;
        $updated = 0;

        DB::transaction(function () use ($programId, $rows, &$inserted, &$updated) {
            foreach ($rows as $r) {
                $productId = (int) $r['product_id'];
                $existing = DB::table('program_items')
                    ->where('program_id', $programId)
                    ->where('product_id', $productId)
                    ->first();

                $payload = [
                    'price_mode' => $r['price_mode'],
                    'price_value' => (float) $r['price_value'],
                    'min_qty' => max(1, (int) ($r['min_qty'] ?? 1)),
                    'notes' => $r['notes'] ?? null,
                    'updated_at' => now(),
                ];

                if ($existing) {
                    DB::table('program_items')->where('id', $existing->id)->update(AuditStamp::onUpdate('program_items', $payload));
                    $updated++;
                } else {
                    $payload['program_id'] = $programId;
                    $payload['product_id'] = $productId;
                    $payload['created_at'] = now();
                    DB::table('program_items')->insert(AuditStamp::onCreate('program_items', $payload));
                    $inserted++;
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Berhasil menyimpan {$inserted} item baru & memperbarui {$updated} item pada program event.",
            'redirect_url' => route('master.programs', ['tab' => 'items', 'program_id' => $programId]),
        ]);
    }
}
