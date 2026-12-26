<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('so_descriptions')) {
            Schema::create('so_descriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('cluster_id')->index();
                $table->string('code', 40)->unique();
                $table->string('name', 150);
                $table->string('status', 20)->default('ACTIVE')->index();
                $table->string('created_by', 255)->nullable();
                $table->string('updated_by', 255)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('sales_orders') && !Schema::hasColumn('sales_orders', 'so_description_id')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->unsignedBigInteger('so_description_id')->nullable()->after('program_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales_orders') && Schema::hasColumn('sales_orders', 'so_description_id')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->dropColumn('so_description_id');
            });
        }

        Schema::dropIfExists('so_descriptions');
    }
};
