<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar seluruh tabel Master Data yang ditambahkan kolom created_by & updated_by (VARCHAR 255 NULL — Nama User).
     * Seluruh kolom nullable & dicek Schema::hasColumn agar 100% aman di server preprod/production.
     */
    private array $masterTables = [
        'areas',
        'clusters',
        'taps',
        'warehouses',
        'products',
        'product_categories',
        'product_prices',
        'programs',
        'program_items',
        'sales',
        'sales_types',
        'sales_levels',
        'customers',
        'customer_rs_numbers',
        'customer_pjps',
        'company_banks',
        'vendors',
        'price_profiles',
        'cluster_so_cutoffs',
        'users',
    ];

    public function up(): void
    {
        foreach ($this->masterTables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $addCreated = !Schema::hasColumn($tableName, 'created_by');
            $addUpdated = !Schema::hasColumn($tableName, 'updated_by');

            if (!$addCreated && !$addUpdated) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($addCreated, $addUpdated) {
                if ($addCreated) {
                    $table->string('created_by', 255)->nullable()->default(null);
                }
                if ($addUpdated) {
                    $table->string('updated_by', 255)->nullable()->default(null);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->masterTables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $dropCreated = Schema::hasColumn($tableName, 'created_by');
            $dropUpdated = Schema::hasColumn($tableName, 'updated_by');

            if (!$dropCreated && !$dropUpdated) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($dropCreated, $dropUpdated) {
                if ($dropUpdated) {
                    $table->dropColumn('updated_by');
                }
                if ($dropCreated) {
                    $table->dropColumn('created_by');
                }
            });
        }
    }
};
