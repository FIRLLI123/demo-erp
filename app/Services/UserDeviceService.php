<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserDeviceService
{
    /**
     * Rekam / perbarui informasi device Web saat login.
     * Aturan: 1 user = 1 baris (last device). Jika seluruh info device sama persis, skip write DB.
     */
    public static function recordWebLogin(int $userId, Request $request): void
    {
        if ($userId <= 0 || !Schema::hasTable('user_devices')) {
            return;
        }

        $ua = trim((string) ($request->userAgent() ?? ''));
        $parsed = self::parseWebUserAgent($ua);
        $ip = trim((string) ($request->ip() ?? '127.0.0.1'));

        self::upsertIfChanged($userId, [
            'platform' => 'WEB',
            'device_id' => null,
            'device_brand' => $parsed['browser'],
            'device_model' => $parsed['device_type'],
            'device_name' => $parsed['browser'] . ' (' . $parsed['os_name'] . ')',
            'os_name' => $parsed['os_name'],
            'os_version' => $parsed['os_version'],
            'app_version' => null,
            'app_build' => null,
            'ip_address' => mb_substr($ip, 0, 45),
            'user_agent' => mb_substr($ua, 0, 255),
        ], true);
    }

    /**
     * Rekam / perbarui informasi device Mobile (Velo Force) saat Login atau Auto-Sync ringan.
     * Aturan: 1 user = 1 baris (last device). Jika info device & versi APK sama persis, skip write DB (0 query tulis).
     */
    public static function recordMobileDevice(int $userId, array $payload, ?string $ip = null, ?string $ua = null, bool $isLogin = false): void
    {
        if ($userId <= 0 || !Schema::hasTable('user_devices')) {
            return;
        }

        $deviceId = self::clean($payload['device_id'] ?? null, 120);
        $brand = self::clean($payload['device_brand'] ?? null, 80);
        $model = self::clean($payload['device_model'] ?? null, 120);
        $name = self::clean($payload['device_name'] ?? null, 150);
        $osName = self::clean($payload['os_name'] ?? null, 60) ?: 'Android';
        $osVersion = self::clean($payload['os_version'] ?? null, 80);
        $appVersion = self::clean($payload['app_version'] ?? null, 40);
        $appBuild = self::clean($payload['app_build'] ?? null, 30);

        if ($name === null) {
            $combined = trim(($brand ?? '') . ' ' . ($model ?? ''));
            $name = $combined !== '' ? $combined : 'Velo Force Android';
        } else {
            $name = (string) preg_replace('/wahana\s*pos(?:\s*flutter)?/i', 'Velo Force', $name);
        }

        self::upsertIfChanged($userId, [
            'platform' => 'MOBILE',
            'device_id' => $deviceId,
            'device_brand' => $brand,
            'device_model' => $model,
            'device_name' => $name,
            'os_name' => $osName,
            'os_version' => $osVersion,
            'app_version' => $appVersion,
            'app_build' => $appBuild,
            'ip_address' => self::clean($ip, 45),
            'user_agent' => self::clean($ua, 255),
        ], $isLogin);
    }

    /**
     * Ambil payload device mobile dari header ringan Auto-Sync pada request /api/mobile/me.
     * Mengembalikan null jika request tidak membawa header device/versi APK.
     */
    public static function extractMobileHeaders(Request $request): ?array
    {
        $appVersion = trim((string) $request->header('X-App-Version', ''));
        $deviceId = trim((string) $request->header('X-Device-Id', ''));
        $deviceName = trim((string) $request->header('X-Device-Name', ''));
        if ($appVersion === '' && $deviceId === '' && $deviceName === '') {
            return null;
        }

        return [
            'device_id' => $deviceId,
            'device_brand' => trim((string) $request->header('X-Device-Brand', '')),
            'device_model' => trim((string) $request->header('X-Device-Model', '')),
            'device_name' => $deviceName,
            'os_name' => trim((string) $request->header('X-Os-Name', 'Android')),
            'os_version' => trim((string) $request->header('X-Os-Version', '')),
            'app_version' => $appVersion,
            'app_build' => trim((string) $request->header('X-App-Build', '')),
        ];
    }

    private static function upsertIfChanged(int $userId, array $data, bool $isLogin): void
    {
        try {
            $existing = DB::table('user_devices')->where('user_id', $userId)->first();
            $now = now();

            if ($existing) {
                $compareFields = [
                    'platform',
                    'device_id',
                    'device_brand',
                    'device_model',
                    'device_name',
                    'os_name',
                    'os_version',
                    'app_version',
                    'app_build',
                ];
                $changed = false;
                foreach ($compareFields as $f) {
                    $oldVal = (string) ($existing->{$f} ?? '');
                    $newVal = (string) ($data[$f] ?? '');
                    if ($oldVal !== $newVal) {
                        $changed = true;
                        break;
                    }
                }

                // Jika informasi device & versi APK sudah ada dan sama persis -> skip write DB!
                if (!$changed) {
                    return;
                }

                $update = array_merge($data, [
                    'synced_at' => $now,
                    'updated_at' => $now,
                ]);
                if ($isLogin) {
                    $update['last_login_at'] = $now;
                }

                DB::table('user_devices')->where('user_id', $userId)->update($update);
                return;
            }

            DB::table('user_devices')->insert(array_merge($data, [
                'user_id' => $userId,
                'last_login_at' => $now,
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        } catch (\Throwable $e) {
            // Jangan gagalkan login/API bila pencatatan device terkendala
        }
    }

    private static function parseWebUserAgent(string $ua): array
    {
        $browser = 'Browser';
        if (preg_match('/Edg\/([\d.]+)/', $ua, $m)) {
            $browser = 'Edge ' . explode('.', $m[1])[0];
        } elseif (preg_match('/OPR\/([\d.]+)/', $ua, $m)) {
            $browser = 'Opera ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Firefox\/([\d.]+)/', $ua, $m)) {
            $browser = 'Firefox ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Chrome\/([\d.]+)/', $ua, $m)) {
            $browser = 'Chrome ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Version\/([\d.]+).*Safari/', $ua, $m)) {
            $browser = 'Safari ' . explode('.', $m[1])[0];
        }

        $osName = 'Desktop OS';
        $osVersion = '-';
        if (preg_match('/Windows NT ([\d.]+)/', $ua, $m)) {
            $osName = 'Windows';
            $osVersion = match ($m[1]) {
                '10.0' => 'Windows 10/11',
                '6.3' => 'Windows 8.1',
                '6.2' => 'Windows 8',
                '6.1' => 'Windows 7',
                default => 'Windows NT ' . $m[1],
            };
        } elseif (preg_match('/Android ([\d.]+)/', $ua, $m)) {
            $osName = 'Android';
            $osVersion = 'Android ' . $m[1];
        } elseif (preg_match('/(?:iPhone|iPad).*OS ([\d_]+)/', $ua, $m)) {
            $osName = 'iOS';
            $osVersion = 'iOS ' . str_replace('_', '.', $m[1]);
        } elseif (preg_match('/Mac OS X ([\d_]+)/', $ua, $m)) {
            $osName = 'macOS';
            $osVersion = 'macOS ' . str_replace('_', '.', $m[1]);
        } elseif (str_contains($ua, 'Linux')) {
            $osName = 'Linux';
            $osVersion = 'Linux';
        }

        $deviceType = (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone'))
            ? 'Mobile Browser'
            : 'Desktop Browser';

        return [
            'browser' => $browser,
            'os_name' => $osName,
            'os_version' => $osVersion,
            'device_type' => $deviceType,
        ];
    }

    private static function clean($val, int $maxLen): ?string
    {
        $s = trim((string) ($val ?? ''));
        return $s === '' ? null : mb_substr($s, 0, $maxLen);
    }
}
