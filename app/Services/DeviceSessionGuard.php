<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeviceSessionGuard
{
    /**
     * Pengecualian khusus: user dengan nama mengandung "IT-DEV" (case-insensitive)
     * berhak bypass seluruh permission, boleh multi-login, dan bebas akses Web/Mobile.
     */
    public static function isItDev(?object $user): bool
    {
        if (!$user) {
            return false;
        }
        $name = strtoupper(trim((string) ($user->name ?? '')));
        return $name !== '' && str_contains($name, 'IT-DEV');
    }

    /**
     * Ubah raw User-Agent menjadi nama browser & OS yang ringkas dan mudah dibaca.
     */
    public static function parseWebDevice(?string $userAgent): string
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return 'Browser Web';
        }

        $browser = 'Browser';
        if (str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/')) {
            $browser = 'Edge';
        } elseif (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera')) {
            $browser = 'Opera';
        } elseif (str_contains($ua, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/')) {
            $browser = 'Chrome';
        } elseif (str_contains($ua, 'Safari/')) {
            $browser = 'Safari';
        }

        $os = 'Desktop';
        if (str_contains($ua, 'Windows')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'Android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) {
            $os = 'iOS';
        } elseif (str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'Linux')) {
            $os = 'Linux';
        }

        return "{$browser} ({$os})";
    }

    /**
     * Format waktu login ringkas dalam Bahasa Indonesia (Asia/Jakarta), mis. "15 Des 15:02".
     */
    public static function formatSince($timestamp): string
    {
        if (empty($timestamp)) {
            return 'sebelumnya';
        }

        try {
            $dt = Carbon::parse($timestamp)->timezone('Asia/Jakarta');
            $months = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];
            $m = $months[(int) $dt->format('n')] ?? $dt->format('M');
            return $dt->format('j') . ' ' . $m . ' ' . $dt->format('H:i');
        } catch (\Throwable $e) {
            return (string) $timestamp;
        }
    }

    /**
     * Reset paksa semua sesi Web & Mobile milik user target.
     */
    public static function forceLogoutUser(int $targetUserId, ?object $actor = null, ?string $ip = null, ?string $ua = null): array
    {
        $target = DB::table('users')->where('id', $targetUserId)->first();
        if (!$target) {
            return ['found' => false, 'web_cleared' => 0, 'mobile_cleared' => 0];
        }

        $webCleared = 0;
        if (Schema::hasColumn('users', 'active_web_session_id')) {
            $hadWeb = !empty($target->active_web_session_id);
            DB::table('users')
                ->where('id', $targetUserId)
                ->update([
                    'active_web_session_id' => null,
                    'active_web_device' => null,
                    'active_web_login_at' => null,
                    'active_web_ip' => null,
                    'updated_at' => now(),
                ]);
            if ($hadWeb) {
                $webCleared++;
            }
        }

        if (Schema::hasTable('sessions')) {
            $deletedSessions = DB::table('sessions')->where('user_id', $targetUserId)->delete();
            $webCleared = max($webCleared, (int) $deletedSessions);
        }

        $mobileCleared = 0;
        if (Schema::hasTable('mobile_access_tokens')) {
            $mobileCleared = (int) DB::table('mobile_access_tokens')
                ->where('user_id', $targetUserId)
                ->delete();
        }

        try {
            if (Schema::hasTable('activity_logs')) {
                $actorName = $actor ? (string) ($actor->name ?? 'Admin') : 'System';
                $actorRole = ($actor && !empty($actor->role_id))
                    ? (DB::table('roles')->where('id', $actor->role_id)->value('name') ?? 'Admin')
                    : 'Admin';

                DB::table('activity_logs')->insert([
                    'user_id' => $actor ? (int) $actor->id : null,
                    'user_name' => $actorName,
                    'user_role' => $actorRole,
                    'action' => 'FORCE_LOGOUT',
                    'module' => 'AUTHENTICATION',
                    'doc_number' => 'RESET-USR-' . $targetUserId,
                    'severity' => 'WARNING',
                    'description' => "{$actorName} melakukan Reset Sesi / Paksa Logout untuk akun '{$target->name}' ({$target->email}) [Web: {$webCleared}, Mobile: {$mobileCleared}].",
                    'ip_address' => $ip ?? '127.0.0.1',
                    'user_agent' => mb_substr((string) ($ua ?? 'System'), 0, 255),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan reset sesi bila log bermasalah
        }

        return [
            'found' => true,
            'target_name' => (string) $target->name,
            'web_cleared' => $webCleared,
            'mobile_cleared' => $mobileCleared,
        ];
    }
}
