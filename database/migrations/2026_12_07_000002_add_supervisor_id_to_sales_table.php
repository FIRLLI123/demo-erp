<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sales', 'supervisor_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('supervisor_id')
                    ->nullable()
                    ->after('sales_level')
                    ->constrained('sales')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales', 'supervisor_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropForeign(['supervisor_id']);
                $table->dropColumn('supervisor_id');
            });
        }
    }
};
