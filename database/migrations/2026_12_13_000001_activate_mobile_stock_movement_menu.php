<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mobile_menu_details')) {
            // 1. Aktifkan DTL_STOK_SALES_5 (Movement Stok - khusus SALES)
            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_5')
                ->update([
                    'action_type' => 'SCREEN',
                    'target_key' => 'stock_movement',
                    'allowed_sales_levels' => json_encode(['SALES']),
                    'is_active' => 1,
                    'is_enabled' => 1,
                    'updated_at' => now(),
                ]);

            // 2. Buka DTL_STOK_SALES_4 (Approval Stok) untuk SPV & SALES
            //    (SPV -> Approval Request Stok, SALES -> Approval Stok Masuk & History)
            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_4')
                ->update([
                    'allowed_sales_levels' => json_encode(['SPV', 'SALES']),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_menu_details')) {
            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_5')
                ->update([
                    'target_key' => null,
                    'updated_at' => now(),
                ]);

            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_4')
                ->update([
                    'allowed_sales_levels' => json_encode(['SPV']),
                    'updated_at' => now(),
                ]);
        }
    }
};
