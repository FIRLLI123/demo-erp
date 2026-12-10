<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_requests')) {
            Schema::create('customer_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_code', 40)->unique();
                $table->unsignedBigInteger('tap_id')->index();
                $table->unsignedBigInteger('sales_id')->index();

                // Profil Toko
                $table->string('name', 150);
                $table->string('nomor_rs', 30)->nullable();
                $table->boolean('is_digipos')->default(false);
                $table->string('digipos_id', 50)->nullable();

                // Identitas Pemilik & Pajak
                $table->string('customer_pic', 100);
                $table->string('phone', 25);
                $table->string('customer_ktp', 30)->nullable();
                $table->string('npwp', 30)->nullable();
                $table->string('alamat_npwp', 500)->nullable();

                // Wilayah & Alamat + Koordinat Peta
                $table->string('provinsi_name', 100);
                $table->string('kota_name', 100);
                $table->string('kecamatan_name', 100);
                $table->text('address');
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->string('notes', 500)->nullable();

                // Approval Workflow
                $table->string('status', 20)->default('PENDING')->index(); // PENDING, APPROVED, REJECTED
                $table->unsignedBigInteger('approved_customer_id')->nullable()->index();
                $table->decimal('approved_credit_limit', 15, 2)->nullable();
                $table->string('approved_hari_pjp', 20)->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->string('reviewed_by_name', 120)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('rejection_reason')->nullable();

                $table->timestamps();
            });
        }

        // Daftarkan permission khusus approval pengajuan outlet baru
        if (Schema::hasTable('permissions')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $perm = Permission::firstOrCreate([
                'name' => 'master.customers.approve',
                'guard_name' => 'web',
            ]);

            $superAdmin = Role::where('name', 'Super Admin')->where('guard_name', 'web')->first();
            if ($superAdmin && !$superAdmin->hasPermissionTo($perm)) {
                $superAdmin->givePermissionTo($perm);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_requests');
    }
};
