<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityLogger
{
    private static ?bool $hasTable = null;
    private static array $roleCache = [];

    public static function hasLoggedInRequest(): bool
    {
        if (!app()->bound('request')) {
            return false;
        }
        return (bool) request()->attributes->get('_activity_logged', false);
    }

    /**
     * Catat aktivitas operasional ke tabel activity_logs secara aman (anti-crash).
     *
     * @param string      $module      SALES | FINANCE | INVENTORY | PROCUREMENT | MASTER | SECURITY | AUTHENTICATION
     * @param string      $action      Kode aksi standar (misal CREATE_SALES_ORDER, STOCK_MOVEMENT, VOID_TTK)
     * @param string      $description Ringkasan aktivitas yang mudah dibaca user
     * @param string|null $docNumber   Nomor dokumen terkait (SO/..., SM/..., TTK/..., PO/..., dll)
     * @param string      $severity    INFO | WARNING | CRITICAL
     * @param array|null  $oldValues   Snapshot sebelum perubahan (opsional)
     * @param array|null  $newValues   Snapshot sesudah perubahan (opsional)
     * @param object|null $actor       User/Model pelaku (opsional, default Auth::user() / request()->user())
     */
    public static function log(
        string $module,
        string $action,
        string $description,
        ?string $docNumber = null,
        string $severity = 'INFO',
        ?array $oldValues = null,
        ?array $newValues = null,
        ?object $actor = null
    ): void {
        try {
            if (self::$hasTable === null) {
                self::$hasTable = Schema::hasTable('activity_logs');
            }
            if (!self::$hasTable) {
                return;
            }

            $req = app()->bound('request') ? request() : null;
            $user = $actor ?: (Auth::user() ?: ($req ? $req->user() : null));

            $userId = $user && isset($user->id) ? (int) $user->id : null;
            $userName = $user && !empty($user->name) ? (string) $user->name : 'System';

            $userRole = 'Staff';
            if ($user && !empty($user->role_id)) {
                $rid = (int) $user->role_id;
                if (!array_key_exists($rid, self::$roleCache)) {
                    self::$roleCache[$rid] = (string) (DB::table('roles')->where('id', $rid)->value('name') ?: 'Staff');
                }
                $userRole = self::$roleCache[$rid];
            } elseif ($user && !empty($user->role_name)) {
                $userRole = (string) $user->role_name;
            } elseif (!$user) {
                $userRole = 'System';
            }

            $sev = strtoupper(trim($severity));
            if (!in_array($sev, ['INFO', 'WARNING', 'CRITICAL'], true)) {
                $sev = 'INFO';
            }

            $ip = $req ? (string) ($req->ip() ?? '127.0.0.1') : '127.0.0.1';
            $ua = $req ? (string) ($req->userAgent() ?? 'System') : 'System';

            DB::table('activity_logs')->insert([
                'user_id' => $userId,
                'user_name' => mb_substr($userName, 0, 120),
                'user_role' => mb_substr($userRole, 0, 100),
                'module' => strtoupper(trim($module)),
                'action' => strtoupper(trim($action)),
                'severity' => $sev,
                'doc_number' => $docNumber !== null && trim($docNumber) !== '' ? mb_substr(trim($docNumber), 0, 100) : null,
                'description' => mb_substr(trim($description), 0, 1000),
                'ip_address' => mb_substr($ip, 0, 100),
                'user_agent' => mb_substr($ua, 0, 500),
                'old_values' => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                'new_values' => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($req) {
                $req->attributes->set('_activity_logged', true);
            }
        } catch (\Throwable $e) {
            // Silent fail: audit logging tidak boleh menggagalkan transaksi operasional
        }
    }
}
