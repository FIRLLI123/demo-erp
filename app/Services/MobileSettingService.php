<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileSettingService
{
    public const KEY_PRINT_FISIK = 'print_so_fisik_enabled';
    public const KEY_PRINT_DEPOSIT = 'print_deposit_enabled';

    public static function getBool(string $key, bool $default = false): bool
    {
        if (!Schema::hasTable('mobile_app_settings')) {
            return $default;
        }

        $val = DB::table('mobile_app_settings')
            ->where('setting_key', $key)
            ->value('setting_value');

        if ($val === null) {
            return $default;
        }

        return in_array(strtolower(trim((string) $val)), ['1', 'true', 'yes', 'on'], true);
    }

    public static function setBool(string $key, bool $value, ?int $userId = null): void
    {
        if (!Schema::hasTable('mobile_app_settings')) {
            return;
        }

        $now = now();
        $exists = DB::table('mobile_app_settings')->where('setting_key', $key)->exists();

        if ($exists) {
            DB::table('mobile_app_settings')
                ->where('setting_key', $key)
                ->update([
                    'setting_value' => $value ? '1' : '0',
                    'updated_by' => $userId,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('mobile_app_settings')->insert([
                'setting_key' => $key,
                'setting_value' => $value ? '1' : '0',
                'label' => $key,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Konfigurasi print thermal yang dikirim ke APK Mobile.
     */
    public static function getPrintConfig(): array
    {
        return [
            'fisik_enabled' => self::getBool(self::KEY_PRINT_FISIK, true),
            'deposit_enabled' => self::getBool(self::KEY_PRINT_DEPOSIT, false),
        ];
    }
}
