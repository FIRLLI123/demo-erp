<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mobile_menu_details')) {
            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_3')
                ->update([
                    'action_type' => 'SCREEN',
                    'target_key' => 'stock_balance',
                    'is_active' => 1,
                    'is_enabled' => 1,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_menu_details')) {
            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_3')
                ->update([
                    'action_type' => 'COMING_SOON',
                    'target_key' => null,
                    'updated_at' => now(),
                ]);
        }
    }
};
