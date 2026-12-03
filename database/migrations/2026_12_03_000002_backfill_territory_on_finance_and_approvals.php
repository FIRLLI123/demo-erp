<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Backfill tap_id & sales_id pada tabel payments (TTK / FP lama)
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'tap_id')) {
            $nullPayments = DB::table('payments')
                ->where(function ($q) {
                    $q->whereNull('tap_id')->orWhereNull('sales_id');
                })
                ->get();

            foreach ($nullPayments as $pay) {
                $tapId = $pay->tap_id;
                $salesId = $pay->sales_id;

                // Cek dari accounts_receivable_id -> sales_orders
                if ((!$tapId || !$salesId) && $pay->accounts_receivable_id) {
                    $arSo = DB::table('accounts_receivable')
                        ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
                        ->leftJoin('customers', 'accounts_receivable.customer_id', '=', 'customers.id')
                        ->where('accounts_receivable.id', $pay->accounts_receivable_id)
                        ->select(
                            'sales_orders.tap_id as so_tap_id',
                            'sales_orders.sales_id as so_sales_id',
                            'customers.tap_id as cust_tap_id',
                            'customers.sales_id as cust_sales_id'
                        )
                        ->first();

                    if ($arSo) {
                        $tapId = $tapId ?: ($arSo->so_tap_id ?: $arSo->cust_tap_id);
                        $salesId = $salesId ?: ($arSo->so_sales_id ?: $arSo->cust_sales_id);
                    }
                }

                // Cek dari payment_allocations -> accounts_receivable -> sales_orders
                if ((!$tapId || !$salesId) && Schema::hasTable('payment_allocations')) {
                    $allocSo = DB::table('payment_allocations')
                        ->join('accounts_receivable', 'payment_allocations.accounts_receivable_id', '=', 'accounts_receivable.id')
                        ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
                        ->leftJoin('customers', 'accounts_receivable.customer_id', '=', 'customers.id')
                        ->where('payment_allocations.payment_id', $pay->id)
                        ->select(
                            'sales_orders.tap_id as so_tap_id',
                            'sales_orders.sales_id as so_sales_id',
                            'customers.tap_id as cust_tap_id',
                            'customers.sales_id as cust_sales_id'
                        )
                        ->first();

                    if ($allocSo) {
                        $tapId = $tapId ?: ($allocSo->so_tap_id ?: $allocSo->cust_tap_id);
                        $salesId = $salesId ?: ($allocSo->so_sales_id ?: $allocSo->cust_sales_id);
                    }
                }

                // Cek dari sales_id jika sudah ada
                if (!$tapId && $salesId) {
                    $tapId = DB::table('sales')->where('id', $salesId)->value('tap_id');
                }

                // Cek dari customer_id
                if ((!$tapId || !$salesId) && $pay->customer_id) {
                    $cust = DB::table('customers')->where('id', $pay->customer_id)->select('tap_id', 'sales_id')->first();
                    if ($cust) {
                        $tapId = $tapId ?: $cust->tap_id;
                        $salesId = $salesId ?: $cust->sales_id;
                    }
                }

                $updates = [];
                if ($tapId && !$pay->tap_id) {
                    $updates['tap_id'] = $tapId;
                }
                if ($salesId && !$pay->sales_id) {
                    $updates['sales_id'] = $salesId;
                }
                if (!empty($updates)) {
                    DB::table('payments')->where('id', $pay->id)->update($updates);
                }
            }
        }

        // 2. Backfill tap_id & warehouse_id pada tabel approvals
        if (Schema::hasTable('approvals') && Schema::hasColumn('approvals', 'tap_id')) {
            $defaultTapId = DB::table('taps')->where('status', 'ACTIVE')->orderBy('id')->value('id')
                ?? DB::table('taps')->orderBy('id')->value('id');

            $nullApprovals = DB::table('approvals')->whereNull('tap_id')->get();
            foreach ($nullApprovals as $appRow) {
                $tapId = null;
                $whId = $appRow->warehouse_id;

                if ($appRow->approval_type === 'SALES_ORDER' && $appRow->reference_id) {
                    $so = DB::table('sales_orders')->where('id', $appRow->reference_id)->select('tap_id', 'warehouse_id')->first();
                    if ($so) {
                        $tapId = $so->tap_id;
                        $whId = $whId ?: $so->warehouse_id;
                    }
                } elseif ($appRow->approval_type === 'STOCK_MOVEMENT' && $appRow->reference_id) {
                    $sm = DB::table('stock_movements')->where('id', $appRow->reference_id)->first();
                    if ($sm) {
                        $whId = $whId ?: $sm->destination_warehouse_id;
                        $tapId = DB::table('warehouses')->where('id', $whId)->value('tap_id');
                    }
                } elseif ($appRow->approval_type === 'CREDIT_LIMIT' && $appRow->reference_id) {
                    $tapId = DB::table('customers')->where('id', $appRow->reference_id)->value('tap_id');
                } elseif ($appRow->approval_type === 'PURCHASE_ORDER' && $appRow->reference_id) {
                    $tapId = DB::table('purchase_orders')->where('id', $appRow->reference_id)->value('tap_id');
                }

                // Jika masih null (misal demo PO tanpa reference_id), kaitkan ke TAP aktif pertama
                $tapId = $tapId ?: $defaultTapId;

                if ($tapId || $whId) {
                    DB::table('approvals')->where('id', $appRow->id)->update([
                        'tap_id' => $tapId,
                        'warehouse_id' => $whId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Backfill data wilayah bersifat non-destruktif; tidak perlu dikosongkan kembali.
    }
};
