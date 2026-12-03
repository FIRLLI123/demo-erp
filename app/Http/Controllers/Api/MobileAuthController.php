<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MobileMenuController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class MobileAuthController extends Controller
{
    /**
     * POST /api/mobile/login
     * Login mobile menggunakan tabel users (wajib is_active = 1 dan sales_id != null).
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:120',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($validator->fails()) {
            $firstField = array_key_first($validator->errors()->messages()) ?: 'email';

            return response()->json([
                'success' => false,
                'field' => $firstField,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');

        $user = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'success' => false,
                'field' => 'password',
                'message' => 'Email atau password tidak sesuai.',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'field' => 'email',
                'message' => 'Akun pengguna ini sedang non-aktif.',
            ], 403);
        }

        if (is_null($user->sales_id)) {
            return response()->json([
                'success' => false,
                'field' => 'email',
                'message' => 'Akun ini tidak terdaftar sebagai Sales (sales_id kosong).',
            ], 403);
        }

        $salesProfile = $this->resolveSalesProfile($user);

        if (!$salesProfile) {
            return response()->json([
                'success' => false,
                'field' => 'email',
                'message' => 'Data Master Sales untuk akun ini tidak ditemukan.',
            ], 403);
        }

        $plainSecret = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainSecret);
        $deviceName = trim((string) ($request->input('device_name') ?: $request->userAgent() ?: 'WAHANA POS Android'));

        $tokenId = DB::table('mobile_access_tokens')->insertGetId([
            'user_id' => $user->id,
            'sales_id' => $user->sales_id,
            'token_hash' => $tokenHash,
            'device_name' => mb_substr($deviceName, 0, 120),
            'last_used_at' => now(),
            'expires_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fullToken = $tokenId . '|' . $plainSecret;

        // Catat Audit Log bila tabel activity_logs tersedia
        try {
            if (Schema::hasTable('activity_logs')) {
                $roleName = $user->role_id
                    ? (DB::table('roles')->where('id', $user->role_id)->value('name') ?? 'Sales')
                    : 'Sales';

                DB::table('activity_logs')->insert([
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_role' => $roleName,
                    'action' => 'LOGIN_MOBILE',
                    'module' => 'MOBILE_AUTH',
                    'doc_number' => 'MOB-TOKEN-' . $tokenId,
                    'severity' => 'INFO',
                    'description' => "Sales '{$salesProfile['name']}' ({$salesProfile['code']}) login via WAHANA POS Mobile.",
                    'ip_address' => $request->ip() ?? '127.0.0.1',
                    'user_agent' => mb_substr((string) ($request->userAgent() ?? 'Android'), 0, 255),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan login apabila pencatatan audit log terkendala
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $fullToken,
                'user' => [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'phone' => (string) ($user->phone ?? ''),
                    'sales_id' => (int) $user->sales_id,
                ],
                'sales' => $salesProfile,
                'menus' => MobileMenuController::getActiveMenusPayload(),
            ],
        ]);
    }

    /**
     * GET /api/mobile/me & GET /api/mobile/dashboard
     * Mengembalikan profil user & identitas Sales terbaru untuk Dashboard Mobile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $salesProfile = $this->resolveSalesProfile($user);

        if (!$salesProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Data Master Sales tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'phone' => (string) ($user->phone ?? ''),
                    'sales_id' => (int) $user->sales_id,
                ],
                'sales' => $salesProfile,
                'menus' => MobileMenuController::getActiveMenusPayload(),
            ],
        ]);
    }

    /**
     * POST /api/mobile/change-password
     * Mengubah password user setelah memverifikasi password lama & konfirmasi password baru.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6',
            'new_password_confirmation' => 'required|string|same:new_password',
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password_confirmation.required' => 'Ulangi password baru wajib diisi.',
            'new_password_confirmation.same' => 'Konfirmasi password baru tidak sama.',
        ]);

        if ($validator->fails()) {
            $firstField = array_key_first($validator->errors()->messages()) ?: 'current_password';

            return response()->json([
                'success' => false,
                'field' => $firstField,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = $request->attributes->get('mobile_user');
        $currentPassword = (string) $request->input('current_password');
        $newPassword = (string) $request->input('new_password');

        // Ambil hash password paling mutakhir dari database
        $freshUser = DB::table('users')->where('id', $user->id)->first();
        if (!$freshUser || !Hash::check($currentPassword, $freshUser->password)) {
            return response()->json([
                'success' => false,
                'field' => 'current_password',
                'message' => 'Password lama yang Anda masukkan tidak sesuai.',
            ], 422);
        }

        if ($currentPassword === $newPassword) {
            return response()->json([
                'success' => false,
                'field' => 'new_password',
                'message' => 'Password baru tidak boleh sama dengan password lama.',
            ], 422);
        }

        DB::table('users')
            ->where('id', $freshUser->id)
            ->update([
                'password' => Hash::make($newPassword),
                'updated_at' => now(),
            ]);

        // Cabut sesi perangkat lain milik user ini, pertahankan token perangkat saat ini
        $currentTokenId = $request->attributes->get('mobile_token_id');
        if ($currentTokenId) {
            DB::table('mobile_access_tokens')
                ->where('user_id', $freshUser->id)
                ->where('id', '!=', $currentTokenId)
                ->delete();
        }

        try {
            if (Schema::hasTable('activity_logs')) {
                $roleName = $freshUser->role_id
                    ? (DB::table('roles')->where('id', $freshUser->role_id)->value('name') ?? 'Sales')
                    : 'Sales';

                DB::table('activity_logs')->insert([
                    'user_id' => $freshUser->id,
                    'user_name' => $freshUser->name,
                    'user_role' => $roleName,
                    'action' => 'CHANGE_PASSWORD_MOBILE',
                    'module' => 'MOBILE_AUTH',
                    'doc_number' => 'MOB-PWD-' . $freshUser->id,
                    'severity' => 'INFO',
                    'description' => "Pengguna '{$freshUser->name}' memperbarui password melalui WAHANA POS Mobile.",
                    'ip_address' => $request->ip() ?? '127.0.0.1',
                    'user_agent' => mb_substr((string) ($request->userAgent() ?? 'Android'), 0, 255),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Abaikan error log agar perubahan password tetap sukses
        }

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui.',
        ]);
    }

    /**
     * GET /api/mobile/menus
     * Mengembalikan daftar menu dinamis Beranda (Header + Detail aktif).
     */
    public function menus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'menus' => MobileMenuController::getActiveMenusPayload(),
            ],
        ]);
    }

    /**
     * POST /api/mobile/logout
     * Menghapus token sesi mobile yang sedang aktif.
     */
    public function logout(Request $request): JsonResponse
    {
        $tokenId = $request->attributes->get('mobile_token_id');
        if ($tokenId) {
            DB::table('mobile_access_tokens')->where('id', $tokenId)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar.',
        ]);
    }

    private function resolveSalesProfile(object $user): ?array
    {
        $sales = DB::table('sales')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->select(
                'sales.id',
                'sales.code',
                'sales.name',
                'sales.email',
                'sales.phone',
                'sales.bakulku_phone',
                'sales.ngrs_type',
                'sales.sales_limit',
                'sales.sisa_limit',
                'sales.tap_id',
                'sales.sales_type',
                'sales.sales_level',
                'sales.status',
                'taps.code as tap_code',
                'taps.name as tap_name',
                'clusters.id as cluster_id',
                'clusters.code as cluster_code',
                'clusters.name as cluster_name'
            )
            ->where('sales.id', $user->sales_id)
            ->first();

        if (!$sales) {
            return null;
        }

        $clusterId = $sales->cluster_id;
        $clusterCode = $sales->cluster_code;
        $clusterName = $sales->cluster_name;

        if (!$clusterName && !empty($user->cluster_id)) {
            $userCluster = DB::table('clusters')->where('id', $user->cluster_id)->first();
            if ($userCluster) {
                $clusterId = $userCluster->id;
                $clusterCode = $userCluster->code ?? null;
                $clusterName = $userCluster->name;
            }
        }

        $warehouse = DB::table('warehouses')
            ->where('sales_id', $sales->id)
            ->orderByRaw("CASE WHEN status = 'ACTIVE' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->select('id', 'code', 'name', 'status')
            ->first();

        $effectivePhone = trim((string) ($user->phone ?? ''));
        if ($effectivePhone === '') {
            $effectivePhone = trim((string) ($sales->phone ?? ''));
        }

        return [
            'id' => (int) $sales->id,
            'code' => (string) ($sales->code ?? '-'),
            'name' => (string) ($sales->name ?? $user->name),
            'email' => (string) ($user->email ?: ($sales->email ?? '-')),
            'phone' => $effectivePhone !== '' ? $effectivePhone : '-',
            'bakulku_phone' => trim((string) ($sales->bakulku_phone ?? '')) !== ''
                ? trim((string) $sales->bakulku_phone)
                : '-',
            'ngrs_type' => trim((string) ($sales->ngrs_type ?? '')) !== ''
                ? trim((string) $sales->ngrs_type)
                : '-',
            'sales_type' => trim((string) ($sales->sales_type ?? '')) !== ''
                ? trim((string) $sales->sales_type)
                : '-',
            'sales_level' => trim((string) ($sales->sales_level ?? '')) !== ''
                ? trim((string) $sales->sales_level)
                : '-',
            'sales_limit' => (int) round((float) ($sales->sales_limit ?? 0)),
            'sisa_limit' => (int) round((float) ($sales->sisa_limit ?? 0)),
            'status' => (string) ($sales->status ?? 'ACTIVE'),
            'tap_id' => $sales->tap_id ? (int) $sales->tap_id : null,
            'tap_code' => (string) ($sales->tap_code ?? ''),
            'tap_name' => (string) ($sales->tap_name ?? '-'),
            'cluster_id' => $clusterId ? (int) $clusterId : null,
            'cluster_code' => (string) ($clusterCode ?? ''),
            'cluster_name' => (string) ($clusterName ?? '-'),
            'warehouse_id' => $warehouse ? (int) $warehouse->id : null,
            'warehouse_code' => $warehouse ? (string) ($warehouse->code ?? '') : '',
            'warehouse_name' => $warehouse ? (string) ($warehouse->name ?? '-') : '-',
        ];
    }
}
