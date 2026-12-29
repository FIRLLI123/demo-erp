<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MobileMenuController;
use App\Services\DeviceSessionGuard;
use App\Services\UserDeviceService;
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
            'device_id' => 'nullable|string|max:120',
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
        $rawDeviceName = trim((string) ($request->input('device_name') ?: $request->userAgent() ?: 'Velo Force Android'));
        $deviceName = (string) preg_replace('/wahana\s*pos(?:\s*flutter)?/i', 'Velo Force', $rawDeviceName);
        $deviceId = trim((string) $request->input('device_id', ''));
        $forceLogin = $request->boolean('force_login');
        $isItDev = DeviceSessionGuard::isItDev($user);
        $hasDeviceIdCol = Schema::hasColumn('mobile_access_tokens', 'device_id');

        // Strict 1-User-1-Device Mobile Lock dengan konfirmasi "Keluarkan & Masuk" (kecuali IT-DEV)
        // Login ulang dari HP yang SAMA PERSIS (device_id identik) atau force_login=true menimpa token lama.
        $lockResult = DB::transaction(function () use ($user, $isItDev, $hasDeviceIdCol, $deviceId, $deviceName, $tokenHash, $forceLogin) {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

            if (!$isItDev) {
                $existingTokens = DB::table('mobile_access_tokens')
                    ->where('user_id', $user->id)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                    })
                    ->orderByDesc('id')
                    ->get();

                if ($existingTokens->isNotEmpty()) {
                    $latest = $existingTokens->first();
                    $existingDeviceId = $hasDeviceIdCol ? trim((string) ($latest->device_id ?? '')) : '';
                    $isSameDevice = $deviceId !== '' && $existingDeviceId !== ''
                        && strcasecmp($deviceId, $existingDeviceId) === 0;

                    if (!$isSameDevice && !$forceLogin) {
                        $rawActive = trim((string) ($latest->device_name ?: 'Perangkat lain'));
                        $activeDevice = (string) preg_replace('/wahana\s*pos(?:\s*flutter)?/i', 'Velo Force', $rawActive);
                        $since = DeviceSessionGuard::formatSince($latest->created_at ?? $latest->last_used_at);
                        return [
                            'blocked' => true,
                            'active_device' => $activeDevice,
                            'active_since' => $since,
                            'message' => "Akun ini sedang login di {$activeDevice} ({$since}). Keluarkan perangkat lama untuk masuk di perangkat ini?",
                        ];
                    }

                    // HP sama persis atau user memilih "Keluarkan & Masuk": hapus token lama agar HP lama otomatis logout
                    DB::table('mobile_access_tokens')
                        ->where('user_id', $user->id)
                        ->delete();
                }
            }

            $insertData = [
                'user_id' => $user->id,
                'sales_id' => $user->sales_id,
                'token_hash' => $tokenHash,
                'device_name' => mb_substr($deviceName, 0, 120),
                'last_used_at' => now(),
                'expires_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if ($hasDeviceIdCol) {
                $insertData['device_id'] = $deviceId !== '' ? mb_substr($deviceId, 0, 120) : null;
            }

            $tokenId = DB::table('mobile_access_tokens')->insertGetId($insertData);

            return [
                'blocked' => false,
                'token_id' => $tokenId,
            ];
        });

        if (!empty($lockResult['blocked'])) {
            return response()->json([
                'success' => false,
                'code' => 'DEVICE_LOCKED',
                'can_force_login' => true,
                'active_device' => $lockResult['active_device'] ?? 'Perangkat lain',
                'active_since' => $lockResult['active_since'] ?? '',
                'field' => 'email',
                'message' => $lockResult['message'],
            ], 423);
        }

        $tokenId = (int) $lockResult['token_id'];
        $fullToken = $tokenId . '|' . $plainSecret;

        // Rekam info device lengkap + versi APK (1 user = 1 baris; skip DB write bila sama persis)
        UserDeviceService::recordMobileDevice(
            (int) $user->id,
            [
                'device_id' => $deviceId,
                'device_brand' => $request->input('device_brand'),
                'device_model' => $request->input('device_model'),
                'device_name' => $deviceName,
                'os_name' => $request->input('os_name', 'Android'),
                'os_version' => $request->input('os_version'),
                'app_version' => $request->input('app_version'),
                'app_build' => $request->input('app_build'),
            ],
            $request->ip(),
            $request->userAgent(),
            true
        );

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
                    'description' => "Sales '{$salesProfile['name']}' ({$salesProfile['code']}) login via Velo Force Mobile.",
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
                'menus' => MobileMenuController::getActiveMenusPayload($salesProfile['sales_level'] ?? null),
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

        // Auto-Sync ringan: hanya proses jika header device/versi APK dikirim & berbeda dari DB
        $hdrDevice = UserDeviceService::extractMobileHeaders($request);
        if ($hdrDevice !== null) {
            UserDeviceService::recordMobileDevice(
                (int) $user->id,
                $hdrDevice,
                $request->ip(),
                $request->userAgent(),
                false
            );
        }

        $reqClusterId = $request->filled('cluster_id') ? (int) $request->query('cluster_id') : null;
        $reqTapId = $request->filled('tap_id') ? (int) $request->query('tap_id') : null;
        $reqSalesId = $request->filled('sales_id') ? (int) $request->query('sales_id') : null;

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
                'menus' => MobileMenuController::getActiveMenusPayload($salesProfile['sales_level'] ?? null),
                'dashboard' => $this->buildDashboardSummary($salesProfile, $reqClusterId, $reqTapId, $reqSalesId),
            ],
        ]);
    }

    /**
     * GET /api/mobile/scope-filters
     * Mengembalikan daftar Cluster, TAP, dan Sales yang boleh dipilih untuk filter Dashboard & Riwayat Penjualan.
     */
    public function scopeFilters(Request $request): JsonResponse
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
            'data' => \App\Services\MobileScopeService::getFilterOptions($salesProfile),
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
                    'description' => "Pengguna '{$freshUser->name}' memperbarui password melalui Velo Force Mobile.",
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
     * Mengembalikan daftar menu dinamis Beranda (Header + Detail aktif) sesuai sales_level user.
     */
    public function menus(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak terdaftar sebagai Sales (sales_id kosong).',
            ], 403);
        }

        $salesLevel = DB::table('sales')
            ->where('id', $user->sales_id)
            ->value('sales_level');

        return response()->json([
            'success' => true,
            'data' => [
                'menus' => MobileMenuController::getActiveMenusPayload($salesLevel ? (string) $salesLevel : null),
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

    /**
     * Ringkasan data real-time untuk layar Dashboard Mobile (Velo Force).
     * Mendukung scope level: SALES (pribadi), SPV/BM (1 Cluster, filter TAP/Sales), GM (Semua Cluster/TAP/Sales).
     */
    private function buildDashboardSummary(
        array $salesProfile,
        ?int $reqClusterId = null,
        ?int $reqTapId = null,
        ?int $reqSalesId = null
    ): array {
        $salesId = (int) ($salesProfile['id'] ?? 0);
        $scope = \App\Services\MobileScopeService::resolveScope($salesProfile, $reqClusterId, $reqTapId, $reqSalesId);
        $scopedSalesIds = $scope['sales_ids'];

        $warehouseId = $salesProfile['warehouse_id'] ? (int) $salesProfile['warehouse_id'] : null;
        $today = now();
        $todayStr = $today->toDateString();
        $start7d = $today->copy()->subDays(6)->toDateString();
        $excludedStatuses = ['VOID', 'REJECTED', 'CANCELLED'];

        // 1. Penjualan hari ini (nominal & total pcs) sesuai scope
        $todayOrderIds = empty($scopedSalesIds)
            ? []
            : DB::table('sales_orders')
                ->whereIn('sales_id', $scopedSalesIds)
                ->whereDate('order_date', $todayStr)
                ->whereNotIn('status', $excludedStatuses)
                ->pluck('id')
                ->all();

        $salesTodayAmount = empty($todayOrderIds)
            ? 0
            : (int) round((float) DB::table('sales_orders')
                ->whereIn('id', $todayOrderIds)
                ->sum('grand_total'));

        $salesTodayQty = empty($todayOrderIds)
            ? 0
            : (int) DB::table('sales_order_items')
                ->whereIn('sales_order_id', $todayOrderIds)
                ->sum('quantity');

        // 2. Grafik 7 hari (6 hari sebelumnya s/d hari ini) — agregasi di PHP agar aman di MySQL ONLY_FULL_GROUP_BY
        $orders7d = empty($scopedSalesIds)
            ? collect()
            : DB::table('sales_orders')
                ->whereIn('sales_id', $scopedSalesIds)
                ->whereDate('order_date', '>=', $start7d)
                ->whereDate('order_date', '<=', $todayStr)
                ->whereNotIn('status', $excludedStatuses)
                ->select('order_date', 'grand_total')
                ->get();

        $totalsByDate = [];
        foreach ($orders7d as $ord) {
            $dtKey = substr((string) ($ord->order_date ?? ''), 0, 10);
            if ($dtKey !== '') {
                $totalsByDate[$dtKey] = ($totalsByDate[$dtKey] ?? 0.0) + (float) ($ord->grand_total ?? 0);
            }
        }

        $dayNamesId = [
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
            7 => 'Min',
        ];
        $sales7d = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $dStr = $d->toDateString();
            $sales7d[] = [
                'date' => $dStr,
                'label' => $dayNamesId[(int) $d->format('N')] ?? $d->format('D'),
                'amount' => (int) round((float) ($totalsByDate[$dStr] ?? 0)),
            ];
        }

        // 3. Stok menipis (<= 5 pcs) di gudang sales, dikelompokkan per kategori/tipe
        $lowStockThreshold = 5;
        $lowStock = [];
        if ($warehouseId && Schema::hasTable('stock_balances')) {
            $stockRows = DB::table('stock_balances')
                ->join('products', 'stock_balances.product_id', '=', 'products.id')
                ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
                ->where('stock_balances.warehouse_id', $warehouseId)
                ->where('products.status', 'ACTIVE')
                ->select(
                    'product_categories.name as category_name',
                    'products.type as product_type',
                    'stock_balances.quantity'
                )
                ->get();

            $totalsByType = [];
            foreach ($stockRows as $row) {
                $cat = trim((string) ($row->category_name ?? ''));
                $typ = trim((string) ($row->product_type ?? ''));
                $label = $cat !== '' ? $cat : ($typ !== '' ? $typ : 'Produk');
                $totalsByType[$label] = ($totalsByType[$label] ?? 0) + (int) ($row->quantity ?? 0);
            }

            asort($totalsByType);
            foreach ($totalsByType as $typeLabel => $totalQty) {
                if ($totalQty <= $lowStockThreshold) {
                    $lowStock[] = [
                        'type' => $typeLabel,
                        'qty' => max(0, (int) $totalQty),
                        'min' => $lowStockThreshold,
                    ];
                }
            }
        }

        // 4. Maksimal 5 transaksi penjualan terbaru hari ini sesuai scope
        $recentOrders = empty($scopedSalesIds)
            ? collect()
            : DB::table('sales_orders')
                ->leftJoin('sales', 'sales_orders.sales_id', '=', 'sales.id')
                ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
                ->whereIn('sales_orders.sales_id', $scopedSalesIds)
                ->whereDate('sales_orders.order_date', $todayStr)
                ->whereNotIn('sales_orders.status', $excludedStatuses)
                ->select(
                    'sales_orders.*',
                    'sales.name as sales_name',
                    'customers.name as customer_name'
                )
                ->orderByDesc('sales_orders.created_at')
                ->orderByDesc('sales_orders.id')
                ->limit(5)
                ->get();

        $recentTransactions = [];
        foreach ($recentOrders as $order) {
            $items = DB::table('sales_order_items')
                ->join('products', 'sales_order_items.product_id', '=', 'products.id')
                ->where('sales_order_items.sales_order_id', $order->id)
                ->select('products.name', 'sales_order_items.quantity')
                ->orderBy('sales_order_items.id')
                ->get();

            $firstItemName = $items->isNotEmpty()
                ? (string) $items->first()->name
                : (string) ($order->doc_number ?? 'Sales Order');
            $firstQty = $items->isNotEmpty() ? (int) $items->first()->quantity : 1;
            $extraCount = max(0, $items->count() - 1);

            $paymentMethod = 'Tunai';
            if (Schema::hasTable('accounts_receivable')) {
                $ar = DB::table('accounts_receivable')
                    ->where('sales_order_id', $order->id)
                    ->select('status', 'paid_amount', 'total_amount')
                    ->first();
                if ($ar && strtoupper((string) $ar->status) === 'UNPAID' && (float) ($ar->paid_amount ?? 0) <= 0) {
                    $paymentMethod = 'Kredit';
                }
            }

            $ts = $order->created_at ? \Carbon\Carbon::parse($order->created_at) : $today;
            $recentTransactions[] = [
                'id' => (int) $order->id,
                'doc_number' => (string) ($order->doc_number ?? ''),
                'first_item' => $firstItemName,
                'extra_count' => $extraCount,
                'qty' => $firstQty,
                'payment_method' => $paymentMethod,
                'time' => $ts->format('H.i'),
                'amount' => (int) round((float) ($order->grand_total ?? 0)),
                'sales_name' => (string) ($order->sales_name ?? ''),
                'customer_name' => (string) ($order->customer_name ?? ''),
            ];
        }

        // 5. Jumlah notifikasi / aktivitas hari ini untuk lencana tab Notifikasi
        $unreadNotifCount = 0;
        if (Schema::hasTable('sales_activities')) {
            $unreadNotifCount = (int) DB::table('sales_activities')
                ->where('sales_id', $salesId)
                ->whereDate('occurred_at', $todayStr)
                ->count();
        }

        // 6. Target Kunjungan Hari Ini (Strict PJP Hari Ini sesuai level jabatan)
        $visitProgress = $this->computeDailyVisitProgress($salesId, $salesProfile, $today, $todayStr);

        // 7. Daftar Program Event Aktif sesuai wilayah (TAP / Cluster / Area / Nasional) untuk Banner Bergerak
        $activePrograms = $this->getActiveProgramsForBanner($salesId, $todayStr);

        // 8. Rincian Penjualan Hari Ini (Fisik, Deposit LA, Deposit Finpay & Perbandingan Kemarin) untuk 3D Flip Card
        $todayBreakdown = $this->computeTodaySalesBreakdown($scopedSalesIds, $today, $todayStr, $excludedStatuses);

        return [
            'company_name' => 'PT Wahana Putra Yudha',
            'sales_name' => (string) ($salesProfile['name'] ?? '-'),
            'sales_code' => (string) ($salesProfile['code'] ?? '-'),
            'cluster_name' => (string) ($salesProfile['cluster_name'] ?? '-'),
            'sales_today_amount' => $salesTodayAmount,
            'sales_today_qty' => $salesTodayQty,
            'sales_7d' => $sales7d,
            'daily_target_amount' => 1500000,
            'visit_target_pjp' => $visitProgress['target_pjp'],
            'visit_visited_count' => $visitProgress['visited_count'],
            'visit_ec_count' => $visitProgress['ec_count'],
            'visit_remaining_count' => $visitProgress['remaining_count'],
            'visit_percent' => $visitProgress['visit_percent'],
            'visit_day_label' => $visitProgress['day_label'],
            'visit_is_team' => $visitProgress['is_team'],
            'today_fisik_amount' => $todayBreakdown['fisik_amount'],
            'today_fisik_count' => $todayBreakdown['fisik_count'],
            'today_fisik_outlet_count' => $todayBreakdown['fisik_outlet_count'],
            'today_deposit_la_amount' => 0,
            'today_deposit_la_count' => 0,
            'today_deposit_finpay_amount' => 0,
            'today_deposit_finpay_count' => 0,
            'yesterday_total_amount' => $todayBreakdown['yesterday_total_amount'],
            'active_programs' => $activePrograms,
            'low_stock' => $lowStock,
            'recent_transactions' => $recentTransactions,
            'unread_notif_count' => $unreadNotifCount,
        ];
    }

    /**
     * Menghitung progres Kunjungan PJP Hari Ini secara real-time untuk Diagram Lingkaran Dashboard:
     * - SALES : PJP pribadi hari ini
     * - SPV   : PJP tim sales binaan (1 TAP)
     * - BM    : PJP seluruh sales (1 TAP)
     * - GM    : PJP seluruh sales (1 Cluster)
     */
    private function computeDailyVisitProgress(int $salesId, array $salesProfile, \Carbon\Carbon $today, string $todayStr): array
    {
        $dayMap = [
            1 => 'SENIN',
            2 => 'SELASA',
            3 => 'RABU',
            4 => 'KAMIS',
            5 => 'JUMAT',
            6 => 'SABTU',
            7 => 'MINGGU',
        ];
        $todayDay = $dayMap[$today->dayOfWeekIso] ?? 'SENIN';

        $level = strtoupper(trim((string) ($salesProfile['sales_level'] ?? 'SALES')));
        if (!in_array($level, ['SALES', 'SPV', 'BM', 'GM'], true)) {
            $level = 'SALES';
        }
        $isTeam = $level !== 'SALES';

        $default = [
            'target_pjp' => 0,
            'visited_count' => 0,
            'ec_count' => 0,
            'remaining_count' => 0,
            'visit_percent' => 0,
            'day_label' => $todayDay,
            'is_team' => $isTeam,
        ];

        if (!Schema::hasTable('customer_pjps')) {
            return $default;
        }

        // Tentukan daftar sales_id dalam cakupan
        $scopedSalesIds = [];
        if ($level === 'SALES') {
            $scopedSalesIds = [$salesId];
        } else {
            $actor = DB::table('sales')
                ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                ->where('sales.id', $salesId)
                ->select('sales.id', 'sales.tap_id', 'taps.cluster_id')
                ->first();

            if (!$actor) {
                return $default;
            }

            $q = DB::table('sales')
                ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                ->where('sales.status', 'ACTIVE')
                ->where(function ($sub) {
                    $sub->whereNull('sales.sales_level')
                        ->orWhereRaw("UPPER(TRIM(sales.sales_level)) = 'SALES'");
                });

            if ($level === 'SPV') {
                $q->where('sales.supervisor_id', $salesId);
                if (!empty($actor->tap_id)) {
                    $q->where('sales.tap_id', (int) $actor->tap_id);
                }
            } elseif ($level === 'BM') {
                $q->where('sales.tap_id', (int) ($actor->tap_id ?? 0));
            } elseif ($level === 'GM') {
                if (!empty($actor->cluster_id)) {
                    $q->where('taps.cluster_id', (int) $actor->cluster_id);
                } else {
                    $q->whereRaw('1 = 0');
                }
            }

            $scopedSalesIds = $q->pluck('sales.id')->map(fn ($id) => (int) $id)->all();
        }

        if (empty($scopedSalesIds)) {
            return $default;
        }

        // 1. PJP Hari Ini (strict customer ACTIVE)
        $pjpRows = DB::table('customer_pjps')
            ->join('customers', 'customer_pjps.customer_id', '=', 'customers.id')
            ->whereIn('customer_pjps.sales_id', $scopedSalesIds)
            ->where('customer_pjps.day', $todayDay)
            ->where('customers.status', 'ACTIVE')
            ->select('customer_pjps.sales_id', 'customer_pjps.customer_id')
            ->get();

        $pjpPairs = [];
        foreach ($pjpRows as $r) {
            $pjpPairs[(int) $r->sales_id . ':' . (int) $r->customer_id] = true;
        }

        $targetPjp = count($pjpPairs);
        if ($targetPjp === 0) {
            return $default;
        }

        // 2. Check-ins hari ini
        $visitedPairs = [];
        if (Schema::hasTable('sales_checkins')) {
            $ckRows = DB::table('sales_checkins')
                ->whereIn('sales_id', $scopedSalesIds)
                ->whereDate('checkin_at', $todayStr)
                ->select('sales_id', 'customer_id')
                ->get();

            foreach ($ckRows as $ck) {
                $k = (int) $ck->sales_id . ':' . (int) $ck->customer_id;
                if (isset($pjpPairs[$k])) {
                    $visitedPairs[$k] = true;
                }
            }
        }

        // 3. Kunjungan Efektif (SO Fisik atau Deposit hari ini pada outlet PJP hari ini)
        $ecPairs = [];
        $soRows = DB::table('sales_orders')
            ->whereIn('sales_id', $scopedSalesIds)
            ->whereDate('order_date', $todayStr)
            ->where('status', '!=', 'CANCELLED')
            ->select('sales_id', 'customer_id')
            ->get();

        foreach ($soRows as $o) {
            $k = (int) $o->sales_id . ':' . (int) $o->customer_id;
            if (isset($pjpPairs[$k])) {
                $ecPairs[$k] = true;
                $visitedPairs[$k] = true;
            }
        }

        if (Schema::hasTable('deposits')) {
            $depRows = DB::table('deposits')
                ->whereIn('sales_id', $scopedSalesIds)
                ->whereDate('deposit_date', $todayStr)
                ->where('status', '!=', 'CANCELLED')
                ->select('sales_id', 'customer_id')
                ->get();

            foreach ($depRows as $d) {
                $k = (int) $d->sales_id . ':' . (int) $d->customer_id;
                if (isset($pjpPairs[$k])) {
                    $ecPairs[$k] = true;
                    $visitedPairs[$k] = true;
                }
            }
        }

        $visitedCount = count($visitedPairs);
        $ecCount = count($ecPairs);
        $remainingCount = max(0, $targetPjp - $visitedCount);
        $visitPercent = (int) round(($visitedCount / $targetPjp) * 100);

        return [
            'target_pjp' => $targetPjp,
            'visited_count' => $visitedCount,
            'ec_count' => $ecCount,
            'remaining_count' => $remainingCount,
            'visit_percent' => $visitPercent,
            'day_label' => $todayDay,
            'is_team' => $isTeam,
        ];
    }

    /**
     * Mengambil daftar Program Event aktif yang berlaku untuk wilayah sales (TAP / Cluster / Area / Nasional)
     * agar muncul pada Banner Bergerak di Dashboard Mobile.
     */
    private function getActiveProgramsForBanner(int $salesId, string $todayStr): array
    {
        if (!Schema::hasTable('programs')) {
            return [];
        }

        $salesLoc = DB::table('sales')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->where('sales.id', $salesId)
            ->select('sales.tap_id', 'taps.cluster_id', 'clusters.area_id')
            ->first();

        $tapId = $salesLoc && $salesLoc->tap_id ? (int) $salesLoc->tap_id : null;
        $clusterId = $salesLoc && $salesLoc->cluster_id ? (int) $salesLoc->cluster_id : null;
        $areaId = $salesLoc && $salesLoc->area_id ? (int) $salesLoc->area_id : null;

        $programs = DB::table('programs')
            ->where('status', 'ACTIVE')
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $todayStr);
            })
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $todayStr);
            })
            ->where(function ($q) use ($tapId, $clusterId, $areaId) {
                // Program Nasional
                $q->where(function ($nat) {
                    $nat->whereNull('area_id')->whereNull('cluster_id')->whereNull('tap_id');
                });
                if ($areaId) {
                    $q->orWhere(function ($ar) use ($areaId) {
                        $ar->where('area_id', $areaId)->whereNull('cluster_id')->whereNull('tap_id');
                    });
                }
                if ($clusterId) {
                    $q->orWhere(function ($cl) use ($clusterId) {
                        $cl->where('cluster_id', $clusterId)->whereNull('tap_id');
                    });
                }
                if ($tapId) {
                    $q->orWhere('tap_id', $tapId);
                }
            })
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        if ($programs->isEmpty()) {
            return [];
        }

        $programIds = $programs->pluck('id')->all();
        $itemsByProgram = [];
        if (Schema::hasTable('program_items')) {
            $pItems = DB::table('program_items')
                ->join('products', 'program_items.product_id', '=', 'products.id')
                ->whereIn('program_items.program_id', $programIds)
                ->select('program_items.program_id', 'products.name as product_name')
                ->orderBy('program_items.id')
                ->get();

            foreach ($pItems as $pi) {
                $itemsByProgram[(int) $pi->program_id][] = (string) $pi->product_name;
            }
        }

        return $programs->map(function ($p) use ($itemsByProgram) {
            $pid = (int) $p->id;
            $names = $itemsByProgram[$pid] ?? [];
            $preview = count($names) > 2
                ? implode(', ', array_slice($names, 0, 2)) . ' +' . (count($names) - 2) . ' item'
                : implode(', ', $names);

            return [
                'id' => $pid,
                'code' => (string) ($p->code ?? ''),
                'name' => (string) ($p->name ?? ''),
                'description' => (string) ($p->description ?? ''),
                'end_date' => !empty($p->end_date) ? (string) $p->end_date : null,
                'items_count' => count($names),
                'item_names_preview' => $preview,
            ];
        })->values()->all();
    }

    /**
     * Menghitung rincian penjualan fisik hari ini (Jumlah SO, Outlet Belanja, Omzet) & total kemarin
     * untuk sisi belakang 3D Flip Card pada Dashboard Mobile (murni SO Fisik, tanpa Deposit).
     */
    private function computeTodaySalesBreakdown(array $scopedSalesIds, \Carbon\Carbon $today, string $todayStr, array $excludedStatuses): array
    {
        if (empty($scopedSalesIds)) {
            return [
                'fisik_amount' => 0,
                'fisik_count' => 0,
                'fisik_outlet_count' => 0,
                'yesterday_total_amount' => 0,
            ];
        }

        $yesterdayStr = $today->copy()->subDay()->toDateString();

        $fisikToday = DB::table('sales_orders')
            ->whereIn('sales_id', $scopedSalesIds)
            ->whereDate('order_date', $todayStr)
            ->whereNotIn('status', $excludedStatuses)
            ->selectRaw('COUNT(*) as cnt, COUNT(DISTINCT customer_id) as outlet_cnt, COALESCE(SUM(grand_total), 0) as amt')
            ->first();

        $fisikYesterday = (float) DB::table('sales_orders')
            ->whereIn('sales_id', $scopedSalesIds)
            ->whereDate('order_date', $yesterdayStr)
            ->whereNotIn('status', $excludedStatuses)
            ->sum('grand_total');

        return [
            'fisik_amount' => (int) round((float) ($fisikToday->amt ?? 0)),
            'fisik_count' => (int) ($fisikToday->cnt ?? 0),
            'fisik_outlet_count' => (int) ($fisikToday->outlet_cnt ?? 0),
            'yesterday_total_amount' => (int) round($fisikYesterday),
        ];
    }
}
