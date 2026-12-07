<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mobile_menu_headers')) {
            DB::table('mobile_menu_headers')
                ->where('code', 'HDR_HISTORY')
                ->update([
                    'action_type' => 'SCREEN',
                    'target_key' => 'sales_history',
                    'is_active' => 1,
                    'is_enabled' => 1,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
