<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConsignmentWebController extends Controller
{
    public function index(Request $request)
    {
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        if (!Schema::hasTable('consignments')) {
            return view('sales.consignments', [
                'consignments' => collect(),
                'salesList' => collect(),
                'summary' => [
                    'open_count' => 0,
                    'expired_count' => 0,
                    'open_qty' => 0,
                    'open_estimated_total' => 0,
                    'sold_qty' => 0,
                    'returned_qty' => 0,
                ],
                'headerTitle' => 'Konsinyasi (Titip Barang)',
                'badge' => 'KN / RK',
            ]);
        }

        $rows = TerritoryScope::applyTapScope(DB::table('consignments'), 'consignments.tap_id')
            ->join('customers', 'consignments.customer_id', '=', 'customers.id')
            ->join('sales', 'consignments.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'consignments.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('warehouses', 'consignments.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('sales_orders', 'consignments.sales_order_id', '=', 'sales_orders.id')
            ->select(
                'consignments.*',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'customers.nomor_rs as customer_nomor_rs',
                'sales.name as sales_name',
                'sales.code as sales_code',
                'taps.name as tap_name',
                'clusters.name as cluster_name',
                'warehouses.name as warehouse_name',
                'sales_orders.doc_number as so_number',
                'sales_orders.grand_total as so_grand_total'
            )
            ->orderByRaw("CASE WHEN consignments.status = 'OPEN' THEN 0 ELSE 1 END")
            ->orderByDesc('consignments.id')
            ->get();

        $ids = $rows->pluck('id')->all();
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

        $openCount = 0;
        $expiredCount = 0;
        $openQty = 0;
        $openEstimatedTotal = 0.0;
        $soldQty = 0;
        $returnedQty = 0;

        $consignments = $rows->map(function ($r) use (
            $itemsByConsign,
            $todayStr,
            &$openCount,
            &$expiredCount,
            &$openQty,
            &$openEstimatedTotal,
            &$soldQty,
            &$returnedQty
        ) {
            $isOpen = $r->status === 'OPEN';
            $isExpired = $isOpen && !empty($r->expired_date) && $r->expired_date < $todayStr;

            if ($isOpen) {
                $openCount++;
                $openQty += (int) $r->total_qty;
                $openEstimatedTotal += (float) $r->estimated_total;
                if ($isExpired) {
                    $expiredCount++;
                }
            }
            $soldQty += (int) ($r->sold_qty ?? 0);
            $returnedQty += (int) ($r->returned_qty ?? 0);

            $dt = $r->consignment_datetime ? Carbon::parse($r->consignment_datetime) : Carbon::parse($r->consignment_date);
            $exp = Carbon::parse($r->expired_date);
            $settled = $r->settled_at ? Carbon::parse($r->settled_at) : null;

            return [
                'id' => (int) $r->id,
                'doc_number' => (string) $r->doc_number,
                'consignment_date' => (string) $r->consignment_date,
                'consignment_datetime_label' => $dt->format('d M Y, H:i'),
                'expired_date' => (string) $r->expired_date,
                'expired_date_label' => $exp->format('d M Y'),
                'is_expired' => $isExpired,
                'status' => (string) $r->status,
                'customer_code' => (string) ($r->customer_code ?? '-'),
                'customer_name' => (string) ($r->customer_name ?? '-'),
                'customer_nomor_rs' => $r->customer_nomor_rs ? (string) $r->customer_nomor_rs : null,
                'sales_id' => (int) $r->sales_id,
                'sales_name' => (string) ($r->sales_name ?? '-'),
                'sales_code' => (string) ($r->sales_code ?? '-'),
                'tap_name' => (string) ($r->tap_name ?? '-'),
                'cluster_name' => (string) ($r->cluster_name ?? '-'),
                'warehouse_name' => (string) ($r->warehouse_name ?? '-'),
                'total_qty' => (int) ($r->total_qty ?? 0),
                'sold_qty' => (int) ($r->sold_qty ?? 0),
                'returned_qty' => (int) ($r->returned_qty ?? 0),
                'estimated_total' => (int) round((float) ($r->estimated_total ?? 0)),
                'so_number' => $r->so_number ? (string) $r->so_number : null,
                'so_grand_total' => $r->so_grand_total !== null ? (int) round((float) $r->so_grand_total) : null,
                'return_doc_number' => $r->return_doc_number ? (string) $r->return_doc_number : null,
                'settled_at_label' => $settled ? $settled->format('d M Y, H:i') : null,
                'notes' => $r->notes ? (string) $r->notes : null,
                'photo_url' => !empty($r->photo_path) ? asset($r->photo_path) : null,
                'items' => $itemsByConsign->get($r->id, collect())->map(fn ($it) => [
                    'sku' => (string) ($it->sku ?? '-'),
                    'product_name' => (string) ($it->product_name ?? '-'),
                    'uom' => (string) ($it->uom ?: 'pcs'),
                    'qty_consigned' => (int) $it->qty_consigned,
                    'qty_sold' => (int) ($it->qty_sold ?? 0),
                    'qty_returned' => (int) ($it->qty_returned ?? 0),
                    'unit_price' => (int) round((float) ($it->unit_price ?? 0)),
                ])->values()->all(),
            ];
        })->values();

        $salesList = $consignments
            ->map(fn ($c) => ['id' => $c['sales_id'], 'name' => $c['sales_name']])
            ->unique('id')
            ->sortBy('name')
            ->values();

        return view('sales.consignments', [
            'consignments' => $consignments,
            'salesList' => $salesList,
            'summary' => [
                'open_count' => $openCount,
                'expired_count' => $expiredCount,
                'open_qty' => $openQty,
                'open_estimated_total' => (int) round($openEstimatedTotal),
                'sold_qty' => $soldQty,
                'returned_qty' => $returnedQty,
            ],
            'headerTitle' => 'Konsinyasi (Titip Barang)',
            'badge' => 'KN / RK',
        ]);
    }
}
