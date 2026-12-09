<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mobile_app_settings')) {
            Schema::create('mobile_app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('setting_key', 80)->unique();
                $table->string('setting_value', 255)->default('0');
                $table->string('label', 150);
                $table->string('description', 255)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            [
                'setting_key' => 'print_so_fisik_enabled',
                'setting_value' => '1',
                'label' => 'Print Struk Thermal SO Fisik',
                'description' => 'Aktifkan atau nonaktifkan tombol cetak & reprint struk thermal untuk transaksi SO Fisik di APK Mobile.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'setting_key' => 'print_deposit_enabled',
                'setting_value' => '0',
                'label' => 'Print Struk Thermal Deposit (LA & FINPAY)',
                'description' => 'Aktifkan atau nonaktifkan tombol cetak & reprint struk thermal untuk transaksi Deposit di APK Mobile.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($defaults as $row) {
            if (!DB::table('mobile_app_settings')->where('setting_key', $row['setting_key'])->exists()) {
                DB::table('mobile_app_settings')->insert($row);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_app_settings');
    }
};
