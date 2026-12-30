<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_requests') && !Schema::hasColumn('customer_requests', 'hari_pjp')) {
            Schema::table('customer_requests', function (Blueprint $table) {
                $table->string('hari_pjp', 20)->nullable()->after('alamat_npwp')->comment('Usulan hari kunjungan PJP dari sales');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customer_requests') && Schema::hasColumn('customer_requests', 'hari_pjp')) {
            Schema::table('customer_requests', function (Blueprint $table) {
                $table->dropColumn('hari_pjp');
            });
        }
    }
};
