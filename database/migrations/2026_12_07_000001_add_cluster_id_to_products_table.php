<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'cluster_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedBigInteger('cluster_id')->nullable()->after('category_id');
                $table->index('cluster_id', 'products_cluster_id_idx');
                $table->foreign('cluster_id', 'products_cluster_id_fk')
                    ->references('id')
                    ->on('clusters')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'cluster_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign('products_cluster_id_fk');
                $table->dropIndex('products_cluster_id_idx');
                $table->dropColumn('cluster_id');
            });
        }
    }
};
