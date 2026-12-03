<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $activeClusterName = TerritoryScope::getActiveClusterName();

        // Konteks jumlah TAP & Gudang aktif pada cakupan Cluster terpilih di navbar atas
        $activeTapCount = TerritoryScope::applyTapScope(
            DB::table('taps')->where('status', 'ACTIVE'),
            'taps.id'
        )->count();

        $activeWarehouseCount = TerritoryScope::applyWarehouseScope(
            DB::table('warehouses')->where('status', 'ACTIVE'),
            'warehouses.id'
        )->count();

        // 1. KPI: Sales Order (mengecualikan REJECTED & VOID untuk omset riil)
        $soAllScope = TerritoryScope::applyTapScope(DB::table('sales_orders'), 'sales_orders.tap_id');
        $validSoScope = (clone $soAllScope)->whereNotIn('sales_orders.status', ['REJECTED', 'VOID']);

        $totalSales = (float) (clone $validSoScope)->sum('grand_total');
        $totalSoCount = (int) (clone $validSoScope)->count();
        $pendingSO = (int) (clone $soAllScope)->where('status', 'PENDING_APPROVAL')->count();

        $startOfThisMonth = $today->copy()->startOfMonth()->toDateString();
        $endOfThisMonth = $today->copy()->endOfMonth()->toDateString();
        $startOfLastMonth = $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $endOfLastMonth = $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $salesThisMonth = (float) (clone $validSoScope)
            ->whereBetween('order_date', [$startOfThisMonth, $endOfThisMonth])
            ->sum('grand_total');
        $salesLastMonth = (float) (clone $validSoScope)
            ->whereBetween('order_date', [$startOfLastMonth, $endOfLastMonth])
            ->sum('grand_total');

        if ($salesLastMonth > 0) {
            $salesGrowthPct = round((($salesThisMonth - $salesLastMonth) / $salesLastMonth) * 100, 1);
        } elseif ($salesThisMonth > 0) {
            $salesGrowthPct = 100.0;
        } else {
            $salesGrowthPct = 0.0;
        }

        // 2. KPI: Piutang (AR) Berjalan
        $arBaseScope = TerritoryScope::applyTapScope(
            DB::table('accounts_receivable')
                ->join('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id'),
            'sales_orders.tap_id'
        );

        $unpaidArScope = (clone $arBaseScope)
            ->where('accounts_receivable.status', '!=', 'PAID')
            ->where('accounts_receivable.balance_amount', '>', 0);

        $outstandingAR = (float) (clone $unpaidArScope)->sum('accounts_receivable.balance_amount');
        $unpaidArCount = (int) (clone $unpaidArScope)->count();
        $overdueArCount = (int) (clone $unpaidArScope)
            ->whereNotNull('accounts_receivable.due_date')
            ->whereDate('accounts_receivable.due_date', '<', $today->toDateString())
            ->count();

        $totalInvoicedAr = (float) (clone $arBaseScope)->sum('accounts_receivable.total_amount');
        $totalPaidAr = (float) (clone $arBaseScope)->sum('accounts_receivable.paid_amount');
        $collectionRatePct = $totalInvoicedAr > 0
            ? round(($totalPaidAr / $totalInvoicedAr) * 100, 1)
            : 0.0;

        // 3. KPI: Posisi Stok Gudang & ICCID
        $whScopeStock = TerritoryScope::applyWarehouseScope(
            DB::table('stock_balances')
                ->join('warehouses', 'stock_balances.warehouse_id', '=', 'warehouses.id')
                ->where('warehouses.status', 'ACTIVE'),
            'stock_balances.warehouse_id'
        );
        $totalStockQty = (int) (clone $whScopeStock)->sum('stock_balances.quantity');

        $whScopeIccid = TerritoryScope::applyWarehouseScope(
            DB::table('iccid_units')
                ->join('warehouses', 'iccid_units.warehouse_id', '=', 'warehouses.id')
                ->where('warehouses.status', 'ACTIVE'),
            'iccid_units.warehouse_id'
        );
        $totalIccidAvailable = (int) (clone $whScopeIccid)->where('iccid_units.status', 'AVAILABLE')->count();
        $totalIccidSold = (int) (clone $whScopeIccid)->where('iccid_units.status', 'SOLD')->count();

        $stockByWhType = (clone $whScopeStock)
            ->select('warehouses.type', DB::raw('SUM(stock_balances.quantity) as total_qty'))
            ->groupBy('warehouses.type')
            ->pluck('total_qty', 'type')
            ->toArray();

        $mainStock = (int) ($stockByWhType['MAIN'] ?? 0);
        $invStock = (int) ($stockByWhType['INVENTORY'] ?? 0);
        $salesStock = (int) ($stockByWhType['SALES'] ?? 0);

        // 4. KPI: Kas Masuk (FP & TTK)
        $paymentsScope = TerritoryScope::applyTapScope(
            DB::table('payments')
                ->join('accounts_receivable', 'payments.accounts_receivable_id', '=', 'accounts_receivable.id')
                ->join('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id'),
            'sales_orders.tap_id'
        )->where('payments.status', '!=', 'VOID');

        $cashInTotal = (float) (clone $paymentsScope)->sum('payments.amount');
        $cashInTodayOnly = (float) (clone $paymentsScope)
            ->whereDate('payments.payment_date', $today->toDateString())
            ->sum('payments.amount');
        $paymentCount = (int) (clone $paymentsScope)->count();

        // 5. Grafik 1: Tren Penjualan Harian 7 Hari Terakhir (Mobile Sales vs Web Admin)
        $start7Days = $today->copy()->subDays(6);
        $dailyRows = (clone $validSoScope)
            ->whereBetween('sales_orders.order_date', [$start7Days->toDateString(), $today->toDateString()])
            ->select(
                DB::raw('DATE(sales_orders.order_date) as tgl'),
                'sales_orders.channel',
                DB::raw('SUM(sales_orders.grand_total) as total')
            )
            ->groupBy(DB::raw('DATE(sales_orders.order_date)'), 'sales_orders.channel')
            ->get();

        $dayNamesId = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $monthNamesId = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $velocityLabels = [];
        $velocityMobileData = [];
        $velocityWebData = [];

        for ($i = 0; $i < 7; $i++) {
            $d = $start7Days->copy()->addDays($i);
            $dateKey = $d->toDateString();
            $dayLabel = $dayNamesId[$d->dayOfWeek] . ', ' . $d->format('d') . ' ' . $monthNamesId[(int) $d->format('n')];
            $velocityLabels[] = $dayLabel;

            $mobSum = 0.0;
            $webSum = 0.0;
            foreach ($dailyRows as $row) {
                if ($row->tgl === $dateKey) {
                    if ($row->channel === 'MOBILE_SALES') {
                        $mobSum += (float) $row->total;
                    } else {
                        $webSum += (float) $row->total;
                    }
                }
            }
            $velocityMobileData[] = round($mobSum);
            $velocityWebData[] = round($webSum);
        }

        // 6. Grafik 3: Pencapaian Omset per TAP (mengikuti Cluster terpilih)
        $tapPerformance = TerritoryScope::applyTapScope(
            DB::table('taps')->where('taps.status', 'ACTIVE'),
            'taps.id'
        )
            ->leftJoin('sales_orders', function ($join) {
                $join->on('taps.id', '=', 'sales_orders.tap_id')
                    ->whereNotIn('sales_orders.status', ['REJECTED', 'VOID']);
            })
            ->select(
                'taps.id',
                'taps.name',
                DB::raw('COALESCE(SUM(sales_orders.grand_total), 0) as total_omset'),
                DB::raw('COUNT(sales_orders.id) as total_so')
            )
            ->groupBy('taps.id', 'taps.name')
            ->orderByDesc('total_omset')
            ->orderBy('taps.name')
            ->take(8)
            ->get();

        $tapChartLabels = $tapPerformance
            ->map(fn ($t) => preg_replace('/^TAP\s+/i', '', $t->name))
            ->values()
            ->all();
        $tapChartData = $tapPerformance
            ->map(fn ($t) => round((float) $t->total_omset))
            ->values()
            ->all();
        $topTap = $tapPerformance->first();

        // 7. Top Sales Force Leaderboard (mengikuti Cluster terpilih)
        $salesLeaderboard = TerritoryScope::applyTapScope(DB::table('sales'), 'sales.tap_id')
            ->where('sales.status', 'ACTIVE')
            ->join('taps', 'sales.tap_id', '=', 'taps.id')
            ->leftJoin('sales_orders', function ($join) {
                $join->on('sales.id', '=', 'sales_orders.sales_id')
                    ->whereNotIn('sales_orders.status', ['REJECTED', 'VOID']);
            })
            ->select(
                'sales.id',
                'sales.name',
                'sales.code',
                'taps.name as tap_name',
                DB::raw('COALESCE(SUM(sales_orders.grand_total), 0) as total_omset'),
                DB::raw('COUNT(sales_orders.id) as total_trx')
            )
            ->groupBy('sales.id', 'sales.name', 'sales.code', 'taps.name')
            ->orderByDesc('total_omset')
            ->orderBy('sales.name')
            ->take(5)
            ->get();

        // 8. Transaksi Terakhir & Jejak Dokumen Riil (SO -> GD -> AR -> FP/TTK)
        $recentOrders = TerritoryScope::applyTapScope(DB::table('sales_orders'), 'sales_orders.tap_id')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('sales', 'sales_orders.sales_id', '=', 'sales.id')
            ->join('taps', 'sales_orders.tap_id', '=', 'taps.id')
            ->select(
                'sales_orders.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.type as customer_type',
                'sales.name as sales_name',
                'taps.name as tap_name'
            )
            ->orderByDesc('sales_orders.created_at')
            ->orderByDesc('sales_orders.id')
            ->take(6)
            ->get();

        $recentSoIds = $recentOrders->pluck('id')->all();

        $gdBySo = !empty($recentSoIds)
            ? DB::table('goods_deliveries')
                ->whereIn('sales_order_id', $recentSoIds)
                ->orderByDesc('id')
                ->get()
                ->keyBy('sales_order_id')
            : collect();

        $arBySo = !empty($recentSoIds)
            ? DB::table('accounts_receivable')
                ->whereIn('sales_order_id', $recentSoIds)
                ->orderByDesc('id')
                ->get()
                ->keyBy('sales_order_id')
            : collect();

        $arIds = $arBySo->pluck('id')->all();
        $paymentsByAr = !empty($arIds)
            ? DB::table('payments')
                ->whereIn('accounts_receivable_id', $arIds)
                ->where('status', '!=', 'VOID')
                ->orderBy('id')
                ->get()
                ->groupBy('accounts_receivable_id')
            : collect();

        foreach ($recentOrders as $order) {
            $gd = $gdBySo->get($order->id);
            $ar = $arBySo->get($order->id);
            $pmts = $ar ? ($paymentsByAr->get($ar->id) ?? collect()) : collect();

            $order->trace_gd_number = $gd ? $gd->doc_number : null;
            $order->trace_gd_desc = $gd
                ? 'Surat Jalan diterbitkan (' . date('d M Y', strtotime($gd->delivery_date)) . ' • ' . $gd->status . ')'
                : ($order->status === 'REJECTED' || $order->status === 'VOID'
                    ? 'Tidak diproses karena SO ' . $order->status
                    : 'Menunggu persetujuan / pengiriman gudang');

            $order->trace_ar_number = $ar ? $ar->doc_number : null;
            $order->trace_ar_desc = $ar
                ? ($ar->status === 'PAID'
                    ? 'Faktur Piutang LUNAS (Rp ' . number_format((float) $ar->total_amount, 0, ',', '.') . ')'
                    : 'Sisa tagihan Rp ' . number_format((float) $ar->balance_amount, 0, ',', '.') . ' (' . $ar->status . ')')
                : 'Belum terbentuk tagihan AR';

            if ($pmts->isNotEmpty()) {
                $docList = $pmts->pluck('doc_number')->implode(', ');
                $paidSum = (float) $pmts->sum('amount');
                $methods = $pmts->pluck('payment_method')->filter()->unique()->implode('/');
                $order->trace_fp_number = $docList;
                $order->trace_fp_desc = 'Total terbayar Rp ' . number_format($paidSum, 0, ',', '.')
                    . ($methods ? " ({$methods})" : '');
            } else {
                $order->trace_fp_number = null;
                $order->trace_fp_desc = $ar
                    ? 'Menunggu pembayaran / pelunasan kasir'
                    : 'Belum ada penerimaan kas';
            }
        }

        return view('dashboard.index', compact(
            'activeClusterName',
            'activeTapCount',
            'activeWarehouseCount',
            'totalSales',
            'totalSoCount',
            'pendingSO',
            'salesGrowthPct',
            'outstandingAR',
            'unpaidArCount',
            'overdueArCount',
            'collectionRatePct',
            'totalStockQty',
            'totalIccidAvailable',
            'totalIccidSold',
            'cashInTotal',
            'cashInTodayOnly',
            'paymentCount',
            'mainStock',
            'invStock',
            'salesStock',
            'velocityLabels',
            'velocityMobileData',
            'velocityWebData',
            'tapChartLabels',
            'tapChartData',
            'topTap',
            'recentOrders',
            'salesLeaderboard'
        ));
    }
}
