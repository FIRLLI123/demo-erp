<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mobile_app_releases')) {
            Schema::create('mobile_app_releases', function (Blueprint $table) {
                $table->id();
                $table->string('version_name', 40);
                $table->unsignedInteger('version_code')->index();
                $table->boolean('is_force_update')->default(true);
                $table->boolean('is_active')->default(true)->index();
                $table->text('release_notes')->nullable();
                $table->string('file_path', 255);
                $table->string('file_name', 180);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('sha256', 64)->nullable();
                $table->unsignedInteger('download_count')->default(0);
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_app_releases');
    }
};
