<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('deposits') && !Schema::hasColumn('deposits', 'finpay_subtype')) {
            Schema::table('deposits', function (Blueprint $table) {
                $table->string('finpay_subtype', 10)->nullable()->after('deposit_type')->index()
                    ->comment('Sub-tipe Deposit Finpay: REG atau ST (NULL untuk LA atau Finpay lama)');
            });
        }

        if (Schema::hasTable('accounts_receivable') && !Schema::hasColumn('accounts_receivable', 'finpay_subtype')) {
            Schema::table('accounts_receivable', function (Blueprint $table) {
                $table->string('finpay_subtype', 10)->nullable()->after('deposit_type')->index()
                    ->comment('Sub-tipe Deposit Finpay: REG atau ST (NULL untuk FISIK, LA, atau Finpay lama)');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('accounts_receivable') && Schema::hasColumn('accounts_receivable', 'finpay_subtype')) {
            Schema::table('accounts_receivable', function (Blueprint $table) {
                $table->dropColumn('finpay_subtype');
            });
        }

        if (Schema::hasTable('deposits') && Schema::hasColumn('deposits', 'finpay_subtype')) {
            Schema::table('deposits', function (Blueprint $table) {
                $table->dropColumn('finpay_subtype');
            });
        }
    }
};
