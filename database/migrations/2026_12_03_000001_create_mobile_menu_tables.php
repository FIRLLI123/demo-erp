<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mobile_menu_headers')) {
            Schema::create('mobile_menu_headers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('title', 80);
                $table->string('subtitle', 180)->nullable();
                $table->string('icon_type', 20)->default('PRESET'); // PRESET | SVG_PATH | IMAGE_URL
                $table->text('icon_value');
                $table->string('action_type', 30)->default('COMING_SOON'); // SCREEN | COMING_SOON | URL
                $table->string('target_key', 255)->nullable();
                $table->string('badge_text', 25)->nullable();
                $table->integer('sort_order')->default(1)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_enabled')->default(true);
                $table->string('disabled_message', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('mobile_menu_details')) {
            Schema::create('mobile_menu_details', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('header_id')->index();
                $table->string('code', 60)->unique();
                $table->string('title', 100);
                $table->string('subtitle', 180)->nullable();
                $table->string('icon_type', 20)->default('PRESET'); // PRESET | SVG_PATH | IMAGE_URL
                $table->text('icon_value');
                $table->string('action_type', 30)->default('COMING_SOON'); // SCREEN | COMING_SOON | URL
                $table->string('target_key', 255)->nullable();
                $table->string('badge_text', 25)->nullable();
                $table->integer('sort_order')->default(1)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_enabled')->default(true);
                $table->string('disabled_message', 255)->nullable();
                $table->timestamps();

                $table->foreign('header_id')
                    ->references('id')
                    ->on('mobile_menu_headers')
                    ->onDelete('cascade');
            });
        }

        // Seed 5 menu utama awal apabila tabel masih kosong
        if (DB::table('mobile_menu_headers')->count() === 0) {
            $now = now();
            $initialHeaders = [
                [
                    'code' => 'HDR_ORDER',
                    'title' => 'Order',
                    'subtitle' => 'Transaksi pemesanan penjualan ke outlet',
                    'icon_type' => 'PRESET',
                    'icon_value' => 'cart',
                    'action_type' => 'COMING_SOON',
                    'target_key' => 'order',
                    'badge_text' => null,
                    'sort_order' => 1,
                    'is_active' => true,
                    'is_enabled' => true,
                    'disabled_message' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'HDR_STOK_SALES',
                    'title' => 'Stok Sales',
                    'subtitle' => 'Monitoring stok gudang kanvas & penerimaan barang',
                    'icon_type' => 'PRESET',
                    'icon_value' => 'package',
                    'action_type' => 'COMING_SOON',
                    'target_key' => 'stok_sales',
                    'badge_text' => null,
                    'sort_order' => 2,
                    'is_active' => true,
                    'is_enabled' => true,
                    'disabled_message' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'HDR_PNL',
                    'title' => 'PNL',
                    'subtitle' => 'Ringkasan capaian penjualan & insentif',
                    'icon_type' => 'PRESET',
                    'icon_value' => 'pnl',
                    'action_type' => 'COMING_SOON',
                    'target_key' => 'pnl',
                    'badge_text' => null,
                    'sort_order' => 3,
                    'is_active' => true,
                    'is_enabled' => true,
                    'disabled_message' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'HDR_HISTORY',
                    'title' => 'History',
                    'subtitle' => 'Riwayat transaksi Sales Order & pelunasan',
                    'icon_type' => 'PRESET',
                    'icon_value' => 'history',
                    'action_type' => 'COMING_SOON',
                    'target_key' => 'history',
                    'badge_text' => null,
                    'sort_order' => 4,
                    'is_active' => true,
                    'is_enabled' => true,
                    'disabled_message' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'HDR_OUTLET',
                    'title' => 'Outlet',
                    'subtitle' => 'Daftar toko pelanggan & jadwal kunjungan PJP',
                    'icon_type' => 'PRESET',
                    'icon_value' => 'outlet',
                    'action_type' => 'COMING_SOON',
                    'target_key' => 'outlet',
                    'badge_text' => null,
                    'sort_order' => 5,
                    'is_active' => true,
                    'is_enabled' => true,
                    'disabled_message' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ];

            DB::table('mobile_menu_headers')->insert($initialHeaders);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_menu_details');
        Schema::dropIfExists('mobile_menu_headers');
    }
};
