<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bank_receipts') && !Schema::hasColumn('bank_receipts', 'notes')) {
            Schema::table('bank_receipts', function (Blueprint $table) {
                $table->text('notes')->nullable()->after('status')->comment('Catatan / No. Slip Setoran Bank BBM');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bank_receipts') && Schema::hasColumn('bank_receipts', 'notes')) {
            Schema::table('bank_receipts', function (Blueprint $table) {
                $table->dropColumn('notes');
            });
        }
    }
};
