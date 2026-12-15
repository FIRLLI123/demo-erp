<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_devices')) {
            Schema::create('user_devices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->string('platform', 20)->default('WEB')->index(); // WEB | MOBILE
                $table->string('device_id', 120)->nullable()->index();
                $table->string('device_brand', 80)->nullable();
                $table->string('device_model', 120)->nullable();
                $table->string('device_name', 150)->nullable();
                $table->string('os_name', 60)->nullable();
                $table->string('os_version', 80)->nullable();
                $table->string('app_version', 40)->nullable()->index();
                $table->string('app_build', 30)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_devices');
    }
};
