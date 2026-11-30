<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->change();
            if (!Schema::hasColumn('payments', 'tap_id')) {
                $table->unsignedBigInteger('tap_id')->nullable()->after('ref_doc_number');
            }
            if (!Schema::hasColumn('payments', 'sales_id')) {
                $table->unsignedBigInteger('sales_id')->nullable()->after('tap_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'sales_id')) {
                $table->dropColumn('sales_id');
            }
            if (Schema::hasColumn('payments', 'tap_id')) {
                $table->dropColumn('tap_id');
            }
            $table->unsignedBigInteger('customer_id')->nullable(false)->change();
        });
    }
};
