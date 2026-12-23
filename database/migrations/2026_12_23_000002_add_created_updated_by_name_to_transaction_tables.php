<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar seluruh tabel Transaksi yang ditambahkan kolom created_by_name & updated_by_name (VARCHAR 255 NULL — Nama User).
     * Sengaja memakai nama kolom created_by_name & updated_by_name agar tidak bentrok dengan kolom created_by (BIGINT FK)
     * yang sudah ada pada beberapa tabel transaksi (purchase_orders, goods_receipts, stock_movements, deposits, stock_requests, dll).
     */
    private array $transactionTables = [
        // Pengadaan & Penerimaan
        'purchase_orders',
        'purchase_order_items',
        'goods_receipts',
        'goods_receipt_items',

        // Stok, Request Stok, Mutasi, Kartu Stok/Adjustment, Repack
        'stock_requests',
        'stock_request_items',
        'stock_movements',
        'stock_movement_items',
        'stock_mutations',
        'repacks',
        'repack_items',

        // Penjualan, Pengiriman, Retur, Konsinyasi, Deposit
        'sales_orders',
        'sales_order_items',
        'goods_deliveries',
        'sales_returns',
        'sales_return_items',
        'consignments',
        'consignment_items',
        'deposits',

        // Keuangan & Kas/Bank
        'accounts_receivable',
        'payments',
        'payment_allocations',
        'bank_receipts',

        // Approval & Aktivitas Lapangan
        'approvals',
        'sales_checkins',
        'customer_requests',
    ];

    public function up(): void
    {
        foreach ($this->transactionTables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $addCreated = !Schema::hasColumn($tableName, 'created_by_name');
            $addUpdated = !Schema::hasColumn($tableName, 'updated_by_name');

            if ($addCreated || $addUpdated) {
                Schema::table($tableName, function (Blueprint $table) use ($addCreated, $addUpdated) {
                    if ($addCreated) {
                        $table->string('created_by_name', 255)->nullable()->default(null);
                    }
                    if ($addUpdated) {
                        $table->string('updated_by_name', 255)->nullable()->default(null);
                    }
                });
            }

            // Auto-backfill aman untuk data existing jika tabel memiliki kolom created_by (user_id)
            if (Schema::hasColumn($tableName, 'created_by') && Schema::hasTable('users')) {
                try {
                    DB::statement("
                        UPDATE `{$tableName}` t
                        INNER JOIN `users` u ON u.id = t.created_by
                        SET t.created_by_name = COALESCE(t.created_by_name, u.name),
                            t.updated_by_name = COALESCE(t.updated_by_name, u.name)
                        WHERE t.created_by IS NOT NULL
                          AND (t.created_by_name IS NULL OR t.updated_by_name IS NULL)
                    ");
                } catch (\Throwable $e) {
                    // Abaikan jika tipe kolom created_by bukan user_id numerik
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->transactionTables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $dropCreated = Schema::hasColumn($tableName, 'created_by_name');
            $dropUpdated = Schema::hasColumn($tableName, 'updated_by_name');

            if (!$dropCreated && !$dropUpdated) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($dropCreated, $dropUpdated) {
                if ($dropUpdated) {
                    $table->dropColumn('updated_by_name');
                }
                if ($dropCreated) {
                    $table->dropColumn('created_by_name');
                }
            });
        }
    }
};
