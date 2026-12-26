<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments')) {
            if (Schema::hasColumn('payments', 'payment_category')) {
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_category` VARCHAR(20) NOT NULL DEFAULT 'FISIK'");
            }
            if (Schema::hasColumn('payments', 'deposit_type')) {
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `deposit_type` VARCHAR(20) NULL DEFAULT NULL");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments')) {
            // Kembalikan data CAMPURAN/MIXED ke nilai enum lama sebelum revert agar tidak error truncation
            DB::table('payments')
                ->whereNotIn('payment_category', ['FISIK', 'DEPOSIT'])
                ->update(['payment_category' => 'FISIK', 'deposit_type' => null]);

            DB::table('payments')
                ->whereNotNull('deposit_type')
                ->whereNotIn('deposit_type', ['LA', 'FINPAY'])
                ->update(['deposit_type' => null]);

            if (Schema::hasColumn('payments', 'payment_category')) {
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_category` ENUM('FISIK', 'DEPOSIT') NOT NULL DEFAULT 'FISIK'");
            }
            if (Schema::hasColumn('payments', 'deposit_type')) {
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `deposit_type` ENUM('LA', 'FINPAY') NULL DEFAULT NULL");
            }
        }
    }
};
