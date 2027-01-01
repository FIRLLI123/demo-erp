<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_adjustments')) {
            Schema::create('stock_adjustments', function (Blueprint $table) {
                $table->id();
                $table->string('doc_type', 20)->default('ADJ');
                $table->string('doc_number', 60)->unique();
                $table->date('adjustment_date')->index();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->string('adjustment_type', 20)->default('PLUS')->comment('PLUS | MINUS | MIXED');
                $table->text('description')->nullable()->comment('Catatan / isi Berita Acara SA');
                $table->unsignedInteger('total_items')->default(0);
                $table->bigInteger('total_qty_in')->default(0);
                $table->bigInteger('total_qty_out')->default(0);
                $table->string('status', 20)->default('POSTED')->index()->comment('POSTED | VOID');
                $table->text('void_reason')->nullable();
                $table->string('voided_by', 150)->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->string('created_by', 150)->nullable();
                $table->string('updated_by', 150)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('stock_adjustment_items')) {
            Schema::create('stock_adjustment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('mutation_type', 10)->comment('IN | OUT');
                $table->bigInteger('quantity');
                $table->bigInteger('balance_before')->default(0);
                $table->bigInteger('balance_after')->default(0);
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->index(['warehouse_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
    }
};
