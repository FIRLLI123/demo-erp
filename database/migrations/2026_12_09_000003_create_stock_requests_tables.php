<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_requests')) {
            Schema::create('stock_requests', function (Blueprint $table) {
                $table->id();
                $table->string('doc_type', 20)->default('SRQ');
                $table->string('doc_number', 50)->unique();
                $table->unsignedBigInteger('tap_id')->nullable()->index();
                $table->unsignedBigInteger('sales_id')->index();
                $table->unsignedBigInteger('supervisor_id')->nullable()->index();
                $table->unsignedBigInteger('destination_warehouse_id')->nullable()->index();
                $table->unsignedBigInteger('source_warehouse_id')->nullable()->index();
                $table->date('request_date')->index();
                $table->enum('status', [
                    'PENDING_SPV',
                    'RESUBMITTED',
                    'APPROVED_SPV',
                    'REJECTED_SPV',
                    'REJECTED_ADMIN',
                    'SENT',
                    'CANCELLED',
                ])->default('PENDING_SPV')->index();
                $table->unsignedInteger('resubmit_count')->default(0);
                $table->text('notes')->nullable();

                // Audit Approval / Penolakan SPV
                $table->unsignedBigInteger('spv_action_by')->nullable();
                $table->string('spv_action_by_name', 120)->nullable();
                $table->timestamp('spv_action_at')->nullable();
                $table->text('spv_notes')->nullable();

                // Audit Pengiriman / Penolakan Admin Web Inventory
                $table->unsignedBigInteger('stock_movement_id')->nullable()->index();
                $table->unsignedBigInteger('admin_action_by')->nullable();
                $table->string('admin_action_by_name', 120)->nullable();
                $table->timestamp('admin_action_at')->nullable();
                $table->text('admin_notes')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('tap_id')->references('id')->on('taps')->nullOnDelete();
                $table->foreign('sales_id')->references('id')->on('sales')->cascadeOnDelete();
                $table->foreign('supervisor_id')->references('id')->on('sales')->nullOnDelete();
                $table->foreign('destination_warehouse_id')->references('id')->on('warehouses')->nullOnDelete();
                $table->foreign('source_warehouse_id')->references('id')->on('warehouses')->nullOnDelete();
                $table->foreign('stock_movement_id')->references('id')->on('stock_movements')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('stock_request_items')) {
            Schema::create('stock_request_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('stock_request_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedInteger('quantity');
                $table->timestamps();

                $table->foreign('stock_request_id')->references('id')->on('stock_requests')->cascadeOnDelete();
                $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            });
        }

        // Aktifkan menu mobile Request Stok (Sales) & Approval Stok (SPV) secara otomatis
        if (Schema::hasTable('mobile_menu_details')) {
            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_1')
                ->update([
                    'action_type' => 'SCREEN',
                    'target_key' => 'stock_request',
                    'is_active' => 1,
                    'is_enabled' => 1,
                    'updated_at' => now(),
                ]);

            DB::table('mobile_menu_details')
                ->where('code', 'DTL_STOK_SALES_4')
                ->update([
                    'action_type' => 'SCREEN',
                    'target_key' => 'stock_request_approval',
                    'is_active' => 1,
                    'is_enabled' => 1,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_request_items');
        Schema::dropIfExists('stock_requests');
    }
};
