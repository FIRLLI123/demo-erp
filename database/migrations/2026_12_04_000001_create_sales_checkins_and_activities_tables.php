<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Check-in & Check-out Kunjungan Sales ke Outlet (Tracking Perjalanan)
        if (!Schema::hasTable('sales_checkins')) {
            Schema::create('sales_checkins', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('sales_id')->index();
                $table->unsignedBigInteger('tap_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->string('order_channel', 30)->default('FISIK');
                $table->string('status', 30)->default('CHECKED_IN')->index(); // CHECKED_IN | CHECKED_OUT
                $table->timestamp('checkin_at')->nullable()->index();
                $table->timestamp('checkout_at')->nullable()->index();
                $table->decimal('checkin_lat', 11, 8)->nullable();
                $table->decimal('checkin_lng', 11, 8)->nullable();
                $table->decimal('checkin_accuracy', 10, 2)->nullable();
                $table->decimal('checkout_lat', 11, 8)->nullable();
                $table->decimal('checkout_lng', 11, 8)->nullable();
                $table->decimal('checkout_accuracy', 10, 2)->nullable();
                $table->decimal('distance_meters', 10, 2)->nullable();
                $table->boolean('is_mock_location')->default(false);
                $table->string('device_info', 180)->nullable();
                $table->string('notes', 255)->nullable();
                $table->unsignedBigInteger('sales_order_id')->nullable()->index();
                $table->timestamps();

                $table->index(['sales_id', 'status']);
                $table->index(['sales_id', 'customer_id', 'status']);
            });
        }

        // 2. Tabel Log Aktivitas Sales (Ditampilkan pada Tab Notifikasi Aplikasi Mobile)
        if (!Schema::hasTable('sales_activities')) {
            Schema::create('sales_activities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('sales_id')->index();
                $table->unsignedBigInteger('tap_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->string('activity_type', 40)->index(); // CHECK_IN | CHECK_OUT | CREATE_SO | dll
                $table->string('title', 180);
                $table->string('subtitle', 255)->nullable();
                $table->string('badge_text', 40)->nullable();
                $table->string('badge_tone', 20)->default('maroon'); // success | maroon | ink | amber
                $table->string('reference_type', 40)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->text('meta_json')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();

                $table->index(['sales_id', 'occurred_at']);
            });
        }

        // 3. Sinkronkan sub-menu Fisik & Deposit di mobile_menu_details secara idempoten
        if (Schema::hasTable('mobile_menu_headers') && Schema::hasTable('mobile_menu_details')) {
            // Jika di server sudah ada detail bernama "Fisik" / "Order Fisik", pastikan mengarah ke SCREEN order_fisik
            $existingFisikRows = DB::table('mobile_menu_details')
                ->whereRaw("LOWER(TRIM(title)) IN ('fisik', 'order fisik', 'penjualan fisik')")
                ->get();

            foreach ($existingFisikRows as $row) {
                if (empty($row->target_key) || strtoupper((string) $row->action_type) === 'COMING_SOON') {
                    DB::table('mobile_menu_details')
                        ->where('id', $row->id)
                        ->update([
                            'action_type' => 'SCREEN',
                            'target_key' => $row->target_key ?: 'order_fisik',
                            'updated_at' => now(),
                        ]);
                }
            }

            // Jika Header Order belum memiliki sub-menu sama sekali (mis. di local dev), seed Fisik & Deposit
            $orderHeader = DB::table('mobile_menu_headers')
                ->where('code', 'HDR_ORDER')
                ->orWhereRaw("LOWER(TRIM(title)) IN ('order', 'buat order')")
                ->orderBy('id')
                ->first();

            if ($orderHeader) {
                $detailCount = DB::table('mobile_menu_details')
                    ->where('header_id', $orderHeader->id)
                    ->count();

                if ($detailCount === 0) {
                    $now = now();
                    DB::table('mobile_menu_details')->insert([
                        [
                            'header_id' => $orderHeader->id,
                            'code' => 'DTL_ORDER_FISIK',
                            'title' => 'Fisik',
                            'subtitle' => 'Order perdana & voucher fisik ke outlet',
                            'icon_type' => 'PRESET',
                            'icon_value' => 'package',
                            'action_type' => 'SCREEN',
                            'target_key' => 'order_fisik',
                            'badge_text' => null,
                            'sort_order' => 1,
                            'is_active' => true,
                            'is_enabled' => true,
                            'disabled_message' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                        [
                            'header_id' => $orderHeader->id,
                            'code' => 'DTL_ORDER_DEPOSIT',
                            'title' => 'Deposit',
                            'subtitle' => 'Pengisian saldo deposit / NGRS Digipos',
                            'icon_type' => 'PRESET',
                            'icon_value' => 'wallet',
                            'action_type' => 'COMING_SOON',
                            'target_key' => 'order_deposit',
                            'badge_text' => null,
                            'sort_order' => 2,
                            'is_active' => true,
                            'is_enabled' => true,
                            'disabled_message' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_activities');
        Schema::dropIfExists('sales_checkins');
    }
};
