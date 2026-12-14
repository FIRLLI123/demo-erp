<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('consignments') && !Schema::hasColumn('consignments', 'photo_path')) {
            Schema::table('consignments', function (Blueprint $table) {
                $table->string('photo_path', 255)->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('consignments') && Schema::hasColumn('consignments', 'photo_path')) {
            Schema::table('consignments', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};
