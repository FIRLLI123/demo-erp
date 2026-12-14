<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('consignments')) {
            Schema::create('consignments', function (Blueprint $table) {
                $table->id();
                $table->string('doc_number', 50)->unique();
                $table->date('consignment_date');
                $table->dateTime('consignment_datetime');
                $table->date('expired_date');
                $table->unsignedBigInteger('sales_id');
                $table->unsignedBigInteger('warehouse_id');
                $table->unsignedBigInteger('customer_id');
                $table->unsignedBigInteger('tap_id')->nullable();
                $table->unsignedBigInteger('cluster_id')->nullable();
                $table->string('status', 25)->default('OPEN'); // OPEN | SOLD | PARTIAL_RETURNED | RETURNED
                $table->integer('total_qty')->default(0);
                $table->integer('sold_qty')->default(0);
                $table->integer('returned_qty')->default(0);
                $table->decimal('estimated_total', 15, 2)->default(0);
                $table->unsignedBigInteger('sales_order_id')->nullable()->index();
                $table->string('return_doc_number', 50)->nullable()->index();
                $table->dateTime('settled_at')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'status'], 'idx_consign_cust_status');
                $table->index(['sales_id', 'status'], 'idx_consign_sales_status');
                $table->index(['tap_id', 'status'], 'idx_consign_tap_status');
                $table->index('expired_date', 'idx_consign_expired');
            });
        }

        if (!Schema::hasTable('consignment_items')) {
            Schema::create('consignment_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('consignment_id');
                $table->unsignedBigInteger('product_id');
                $table->integer('qty_consigned')->default(0);
                $table->integer('qty_sold')->default(0);
                $table->integer('qty_returned')->default(0);
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->timestamps();

                $table->foreign('consignment_id')
                    ->references('id')
                    ->on('consignments')
                    ->onDelete('cascade');
                $table->index('product_id', 'idx_consign_item_product');
            });
        }

        if (Schema::hasTable('sales_orders')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('sales_orders', 'order_source')) {
                    $table->string('order_source', 20)->default('DIRECT')->after('channel')->index();
                }
                if (!Schema::hasColumn('sales_orders', 'consignment_id')) {
                    $table->unsignedBigInteger('consignment_id')->nullable()->after('order_source')->index();
                }
            });
        }

        if (Schema::hasTable('mobile_menu_headers')) {
            DB::table('mobile_menu_headers')
                ->where('code', 'HDR_KONSINYASI')
                ->update([
                    'action_type' => 'SCREEN',
                    'target_key' => 'consignment',
                    'is_active' => 1,
                    'is_enabled' => 1,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales_orders')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                if (Schema::hasColumn('sales_orders', 'consignment_id')) {
                    $table->dropColumn('consignment_id');
                }
                if (Schema::hasColumn('sales_orders', 'order_source')) {
                    $table->dropColumn('order_source');
                }
            });
        }

        Schema::dropIfExists('consignment_items');
        Schema::dropIfExists('consignments');
    }
};
