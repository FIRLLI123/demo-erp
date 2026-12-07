<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mobile_menu_headers') && !Schema::hasColumn('mobile_menu_headers', 'allowed_sales_levels')) {
            Schema::table('mobile_menu_headers', function (Blueprint $table) {
                $table->json('allowed_sales_levels')->nullable()->after('disabled_message');
            });
        }

        if (Schema::hasTable('mobile_menu_details') && !Schema::hasColumn('mobile_menu_details', 'allowed_sales_levels')) {
            Schema::table('mobile_menu_details', function (Blueprint $table) {
                $table->json('allowed_sales_levels')->nullable()->after('disabled_message');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_menu_details') && Schema::hasColumn('mobile_menu_details', 'allowed_sales_levels')) {
            Schema::table('mobile_menu_details', function (Blueprint $table) {
                $table->dropColumn('allowed_sales_levels');
            });
        }

        if (Schema::hasTable('mobile_menu_headers') && Schema::hasColumn('mobile_menu_headers', 'allowed_sales_levels')) {
            Schema::table('mobile_menu_headers', function (Blueprint $table) {
                $table->dropColumn('allowed_sales_levels');
            });
        }
    }
};
