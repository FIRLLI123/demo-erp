<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel transaksi deposit (LA & FINPAY)
        if (!Schema::hasTable('deposits')) {
            Schema::create('deposits', function (Blueprint $table) {
                $table->id();
                $table->string('doc_type', 20)->default('DLA')->comment('DLA = Deposit LA, DFP = Deposit FINPAY');
                $table->string('doc_number', 50)->unique();
                $table->enum('deposit_type', ['LA', 'FINPAY'])->index();
                $table->unsignedBigInteger('tap_id')->nullable()->index();
                $table->unsignedBigInteger('sales_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->string('digipos_id', 50)->nullable();
                $table->string('nomor_rs', 30)->nullable();
                $table->date('deposit_date')->index();
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('channel', 30)->default('MOBILE_SALES');
                $table->enum('status', ['CONFIRMED', 'VOID'])->default('CONFIRMED')->index();
                $table->string('external_ref', 100)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->foreign('tap_id')->references('id')->on('taps')->nullOnDelete();
                $table->foreign('sales_id')->references('id')->on('sales')->nullOnDelete();
                $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            });
        }

        // 2. Perluas tabel accounts_receivable untuk mendukung AR FISIK & AR DEPOSIT (LA / FINPAY)
        Schema::table('accounts_receivable', function (Blueprint $table) {
            if (!Schema::hasColumn('accounts_receivable', 'ar_category')) {
                $table->enum('ar_category', ['FISIK', 'DEPOSIT'])->default('FISIK')->after('doc_type')->index();
            }
            if (!Schema::hasColumn('accounts_receivable', 'deposit_type')) {
                $table->enum('deposit_type', ['LA', 'FINPAY'])->nullable()->after('ar_category')->index();
            }
            if (!Schema::hasColumn('accounts_receivable', 'deposit_id')) {
                $table->unsignedBigInteger('deposit_id')->nullable()->after('sales_order_id')->index();
                $table->foreign('deposit_id')->references('id')->on('deposits')->nullOnDelete();
            }
            if (!Schema::hasColumn('accounts_receivable', 'tap_id')) {
                $table->unsignedBigInteger('tap_id')->nullable()->after('customer_id')->index();
            }
            if (!Schema::hasColumn('accounts_receivable', 'sales_id')) {
                $table->unsignedBigInteger('sales_id')->nullable()->after('tap_id')->index();
            }
        });

        // Ubah sales_order_id menjadi nullable dengan aman (drop FK -> modify -> re-add FK)
        $fkExists = DB::selectOne("
            SELECT CONSTRAINT_NAME
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'accounts_receivable'
              AND CONSTRAINT_NAME = 'accounts_receivable_sales_order_id_foreign'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ");
        if ($fkExists) {
            DB::statement('ALTER TABLE `accounts_receivable` DROP FOREIGN KEY `accounts_receivable_sales_order_id_foreign`');
        }
        DB::statement('ALTER TABLE `accounts_receivable` MODIFY `sales_order_id` BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE `accounts_receivable` ADD CONSTRAINT `accounts_receivable_sales_order_id_foreign` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`) ON DELETE CASCADE');

        // Backfill tap_id & sales_id pada AR FISIK eksisting dari sales_orders / customers
        DB::statement("
            UPDATE accounts_receivable ar
            LEFT JOIN sales_orders so ON ar.sales_order_id = so.id
            LEFT JOIN customers c ON ar.customer_id = c.id
            SET
                ar.tap_id = COALESCE(ar.tap_id, so.tap_id, c.tap_id),
                ar.sales_id = COALESCE(ar.sales_id, so.sales_id, c.sales_id)
            WHERE ar.tap_id IS NULL OR ar.sales_id IS NULL
        ");

        // 3. Perluas tabel payments (TTK) untuk pemisahan TTK FISIK vs TTK DEPOSIT (LA / FINPAY)
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'payment_category')) {
                $table->enum('payment_category', ['FISIK', 'DEPOSIT'])->default('FISIK')->after('doc_type')->index();
            }
            if (!Schema::hasColumn('payments', 'deposit_type')) {
                $table->enum('deposit_type', ['LA', 'FINPAY'])->nullable()->after('payment_category')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'deposit_type')) {
                $table->dropColumn('deposit_type');
            }
            if (Schema::hasColumn('payments', 'payment_category')) {
                $table->dropColumn('payment_category');
            }
        });

        Schema::table('accounts_receivable', function (Blueprint $table) {
            if (Schema::hasColumn('accounts_receivable', 'deposit_id')) {
                $table->dropForeign(['deposit_id']);
                $table->dropColumn('deposit_id');
            }
            if (Schema::hasColumn('accounts_receivable', 'sales_id')) {
                $table->dropColumn('sales_id');
            }
            if (Schema::hasColumn('accounts_receivable', 'tap_id')) {
                $table->dropColumn('tap_id');
            }
            if (Schema::hasColumn('accounts_receivable', 'deposit_type')) {
                $table->dropColumn('deposit_type');
            }
            if (Schema::hasColumn('accounts_receivable', 'ar_category')) {
                $table->dropColumn('ar_category');
            }
        });

        Schema::dropIfExists('deposits');
    }
};
