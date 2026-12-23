<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuditStamp
{
    /** @var array<string, bool> */
    private static array $colCache = [];

    /**
     * Ambil nama user yang sedang melakukan aksi (Web Auth atau Mobile API), maksimal 255 karakter.
     */
    public static function actorName(?object $explicitUser = null): string
    {
        $user = $explicitUser;

        if (!$user) {
            try {
                $user = Auth::user();
            } catch (\Throwable) {
                $user = null;
            }
        }

        if (!$user && app()->bound('request')) {
            try {
                $req = request();
                if ($req && $req->attributes) {
                    $user = $req->attributes->get('mobile_user');
                }
            } catch (\Throwable) {
                $user = null;
            }
        }

        $name = '';
        if ($user) {
            $name = trim((string) ($user->name ?? $user->email ?? ''));
        }

        if ($name === '') {
            $name = 'SYSTEM';
        }

        return mb_substr($name, 0, 255);
    }

    /**
     * Cek keberadaan kolom (di-cache di memori request agar cepat & anti-crash sebelum migrate).
     */
    public static function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!array_key_exists($key, self::$colCache)) {
            try {
                self::$colCache[$key] = Schema::hasTable($table) && Schema::hasColumn($table, $column);
            } catch (\Throwable) {
                self::$colCache[$key] = false;
            }
        }
        return self::$colCache[$key];
    }

    /**
     * Tambahkan created_by & updated_by (nama user) secara aman saat INSERT data Master.
     * Hanya menyisipkan kolom jika kolom benar-benar ada di database.
     */
    public static function onCreate(string $table, array $data = [], ?object $user = null): array
    {
        $actor = self::actorName($user);

        if (!array_key_exists('created_by', $data) && self::hasColumn($table, 'created_by')) {
            $data['created_by'] = $actor;
        }
        if (!array_key_exists('updated_by', $data) && self::hasColumn($table, 'updated_by')) {
            $data['updated_by'] = $actor;
        }

        return $data;
    }

    /**
     * Tambahkan updated_by (nama user) secara aman saat UPDATE data Master.
     * Hanya menyisipkan kolom jika kolom benar-benar ada di database.
     */
    public static function onUpdate(string $table, array $data = [], ?object $user = null): array
    {
        $actor = self::actorName($user);

        if (!array_key_exists('updated_by', $data) && self::hasColumn($table, 'updated_by')) {
            $data['updated_by'] = $actor;
        }

        return $data;
    }

    /**
     * Tambahkan created_by_name & updated_by_name (nama user) secara aman saat INSERT data Transaksi.
     * Sengaja HANYA menyentuh kolom *_name agar 100% aman dan tidak pernah bentrok dengan
     * kolom created_by (BIGINT FK user_id) yang sudah ada pada tabel transaksi, baik sebelum maupun sesudah migrate.
     */
    public static function onCreateTx(string $table, array $data = [], ?object $user = null): array
    {
        $actor = self::actorName($user);

        if (!array_key_exists('created_by_name', $data) && self::hasColumn($table, 'created_by_name')) {
            $data['created_by_name'] = $actor;
        }
        if (!array_key_exists('updated_by_name', $data) && self::hasColumn($table, 'updated_by_name')) {
            $data['updated_by_name'] = $actor;
        }

        return $data;
    }

    /**
     * Tambahkan updated_by_name (nama user) secara aman saat UPDATE data Transaksi.
     */
    public static function onUpdateTx(string $table, array $data = [], ?object $user = null): array
    {
        $actor = self::actorName($user);

        if (!array_key_exists('updated_by_name', $data) && self::hasColumn($table, 'updated_by_name')) {
            $data['updated_by_name'] = $actor;
        }

        return $data;
    }
}
