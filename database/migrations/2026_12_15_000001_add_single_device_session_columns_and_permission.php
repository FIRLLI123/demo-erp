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
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'active_web_session_id')) {
                    $table->string('active_web_session_id', 120)->nullable()->index()->after('remember_token');
                }
                if (!Schema::hasColumn('users', 'active_web_device')) {
                    $table->string('active_web_device', 120)->nullable()->after('active_web_session_id');
                }
                if (!Schema::hasColumn('users', 'active_web_login_at')) {
                    $table->timestamp('active_web_login_at')->nullable()->after('active_web_device');
                }
                if (!Schema::hasColumn('users', 'active_web_ip')) {
                    $table->string('active_web_ip', 45)->nullable()->after('active_web_login_at');
                }
            });
        }

        if (Schema::hasTable('mobile_access_tokens') && !Schema::hasColumn('mobile_access_tokens', 'device_id')) {
            Schema::table('mobile_access_tokens', function (Blueprint $table) {
                $table->string('device_id', 120)->nullable()->index()->after('device_name');
            });
        }

        // Tambah permission Spatie untuk Paksa Logout / Reset Sesi Pengguna
        if (Schema::hasTable('permissions')) {
            $perm = Permission::firstOrCreate([
                'name' => 'users.force_logout',
                'guard_name' => 'web',
            ]);

            if (Schema::hasTable('roles')) {
                $superRole = Role::where('name', 'Super User')->where('guard_name', 'web')->first();
                if ($superRole && !$superRole->hasPermissionTo($perm)) {
                    $superRole->givePermissionTo($perm);
                }
            }

            try {
                app(PermissionRegistrar::class)->forgetCachedPermissions();
            } catch (\Throwable $e) {
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['active_web_ip', 'active_web_login_at', 'active_web_device', 'active_web_session_id'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('mobile_access_tokens') && Schema::hasColumn('mobile_access_tokens', 'device_id')) {
            Schema::table('mobile_access_tokens', function (Blueprint $table) {
                $table->dropColumn('device_id');
            });
        }
    }
};
