<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah seluruh kolom kuantitas & saldo stok dari INT (maks ~2,14 Miliar)
     * menjadi BIGINT (maks ~9,22 Quintilion) agar produk berbasis saldo bernominal
     * miliaran/triliunan tidak terkena error MySQL 1264 Out of range.
     */
    private array $targets = [
        ['stock_balances', 'quantity', 'BIGINT NOT NULL DEFAULT 0'],
        ['stock_balances', 'reserved_quantity', 'BIGINT NOT NULL DEFAULT 0'],
        ['stock_mutations', 'quantity', 'BIGINT NOT NULL DEFAULT 0'],
        ['stock_mutations', 'balance_after', 'BIGINT NOT NULL DEFAULT 0'],
        ['stock_movement_items', 'quantity', 'BIGINT NOT NULL DEFAULT 1'],
        ['stock_request_items', 'quantity', 'BIGINT UNSIGNED NOT NULL DEFAULT 1'],
        ['purchase_order_items', 'quantity', 'BIGINT NOT NULL DEFAULT 1'],
        ['goods_receipt_items', 'quantity_received', 'BIGINT NOT NULL DEFAULT 1'],
        ['repack_items', 'quantity', 'BIGINT NOT NULL DEFAULT 1'],
        ['sales_order_items', 'quantity', 'BIGINT NOT NULL DEFAULT 1'],
        ['sales_return_items', 'quantity', 'BIGINT NOT NULL DEFAULT 1'],
        ['consignment_items', 'qty_sent', 'BIGINT NOT NULL DEFAULT 0'],
        ['consignment_items', 'qty_sold', 'BIGINT NOT NULL DEFAULT 0'],
        ['consignment_items', 'qty_returned', 'BIGINT NOT NULL DEFAULT 0'],
        ['consignment_items', 'quantity', 'BIGINT NOT NULL DEFAULT 0'],
    ];

    public function up(): void
    {
        foreach ($this->targets as [$table, $column, $definition]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` {$definition}");
            }
        }
    }

    public function down(): void
    {
        // Tidak menurunkan kembali ke INT untuk mencegah data truncation pada saldo > 2,14 Miliar.
    }
};
