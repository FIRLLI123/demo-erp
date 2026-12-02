<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Sinkronisasi kolom wilayah pada tabel approvals, status PENDING/REJECTED pada stock_movements,
     * status IN_TRANSIT pada iccid_units, serta permission approval SO & SM.
     */
    public function up(): void
    {
        // 1. Tambahkan kolom tap_id & warehouse_id pada tabel approvals (jika belum ada)
        if (Schema::hasTable('approvals')) {
            Schema::table('approvals', function (Blueprint $table) {
                if (!Schema::hasColumn('approvals', 'tap_id')) {
                    $table->unsignedBigInteger('tap_id')->nullable()->after('reference_id');
                }
                if (!Schema::hasColumn('approvals', 'warehouse_id')) {
                    $table->unsignedBigInteger('warehouse_id')->nullable()->after('tap_id');
                }
            });
        }

        // 2. Perluas ENUM status pada tabel stock_movements agar mendukung alur approval (PENDING, REJECTED, VOID)
        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'status')) {
            DB::statement("ALTER TABLE `stock_movements` MODIFY COLUMN `status` ENUM('DRAFT', 'PENDING', 'COMPLETED', 'REJECTED', 'VOID') NOT NULL DEFAULT 'PENDING'");
        }

        // 3. Perluas ENUM status pada tabel iccid_units agar mendukung status IN_TRANSIT saat SM menunggu approval
        if (Schema::hasTable('iccid_units') && Schema::hasColumn('iccid_units', 'status')) {
            DB::statement("ALTER TABLE `iccid_units` MODIFY COLUMN `status` ENUM('AVAILABLE', 'RESERVED', 'SOLD', 'RETURNED', 'IN_TRANSIT') NOT NULL DEFAULT 'AVAILABLE'");
        }

        // 4. Pastikan permission so.approve & stock_movement.approve terdaftar otomatis tanpa perlu db:seed manual
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            $soApprove = Permission::firstOrCreate(['name' => 'so.approve', 'guard_name' => 'web']);
            $smApprove = Permission::firstOrCreate(['name' => 'stock_movement.approve', 'guard_name' => 'web']);
            $manageApprovals = Permission::firstOrCreate(['name' => 'approvals.manage', 'guard_name' => 'web']);

            $roleMap = [
                'Super User' => [$soApprove, $smApprove, $manageApprovals],
                'Manager support' => [$soApprove, $smApprove, $manageApprovals],
                'SPV' => [$soApprove, $smApprove, $manageApprovals],
                'Inventory' => [$smApprove, $manageApprovals],
                'Finance' => [$soApprove, $manageApprovals],
            ];

            foreach ($roleMap as $roleName => $perms) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if ($role) {
                    $role->givePermissionTo($perms);
                }
            }

            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('approvals')) {
            Schema::table('approvals', function (Blueprint $table) {
                if (Schema::hasColumn('approvals', 'warehouse_id')) {
                    $table->dropColumn('warehouse_id');
                }
                if (Schema::hasColumn('approvals', 'tap_id')) {
                    $table->dropColumn('tap_id');
                }
            });
        }

        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'status')) {
            DB::table('stock_movements')->whereIn('status', ['PENDING', 'REJECTED', 'VOID'])->update(['status' => 'DRAFT']);
            DB::statement("ALTER TABLE `stock_movements` MODIFY COLUMN `status` ENUM('DRAFT', 'COMPLETED') NOT NULL DEFAULT 'COMPLETED'");
        }

        if (Schema::hasTable('iccid_units') && Schema::hasColumn('iccid_units', 'status')) {
            DB::table('iccid_units')->where('status', 'IN_TRANSIT')->update(['status' => 'AVAILABLE']);
            DB::statement("ALTER TABLE `iccid_units` MODIFY COLUMN `status` ENUM('AVAILABLE', 'RESERVED', 'SOLD', 'RETURNED') NOT NULL DEFAULT 'AVAILABLE'");
        }
    }
};
