<?php

namespace App\Http\Controllers;

use App\Services\DeviceSessionGuard;
use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserDeviceController extends Controller
{
    /**
     * GET /reports/devices
     * Monitoring Informasi Device Terakhir (Web & Mobile Velo Force) untuk seluruh user.
     */
    public function index(Request $request)
    {
        $authUser = Auth::user();
        $scope = TerritoryScope::getUserScope($authUser);
        $isItDev = DeviceSessionGuard::isItDev($authUser);

        $platformFilter = strtoupper(trim((string) $request->query('platform', 'ALL')));
        if (!in_array($platformFilter, ['ALL', 'MOBILE', 'WEB'], true)) {
            $platformFilter = 'ALL';
        }
        $apkFilter = trim((string) $request->query('app_version', ''));
        $search = trim((string) $request->query('q', ''));

        $rows = collect();
        if (Schema::hasTable('user_devices')) {
            $query = DB::table('user_devices')
                ->join('users', 'user_devices.user_id', '=', 'users.id')
                ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
                ->leftJoin('sales', 'users.sales_id', '=', 'sales.id')
                ->leftJoin('taps as sales_taps', 'sales.tap_id', '=', 'sales_taps.id')
                ->leftJoin('clusters as sales_clusters', 'sales_taps.cluster_id', '=', 'sales_clusters.id')
                ->leftJoin('taps as user_taps', 'users.tap_id', '=', 'user_taps.id')
                ->leftJoin('clusters as user_clusters', 'user_taps.cluster_id', '=', 'user_clusters.id')
                ->select(
                    'user_devices.*',
                    'users.name as user_name',
                    'users.email as user_email',
                    'users.is_active as user_is_active',
                    'users.sales_id as user_sales_id',
                    'users.tap_id as user_tap_id',
                    'roles.name as role_name',
                    'roles.slug as role_slug',
                    'sales.code as sales_code',
                    'sales.sales_level as sales_level',
                    'sales.tap_id as sales_tap_id',
                    'sales_taps.name as sales_tap_name',
                    'sales_taps.cluster_id as sales_cluster_id',
                    'sales_clusters.name as sales_cluster_name',
                    'user_taps.name as user_tap_name',
                    'user_taps.cluster_id as user_cluster_id',
                    'user_clusters.name as user_cluster_name'
                )
                ->orderByDesc('user_devices.synced_at')
                ->orderByDesc('user_devices.updated_at');

            $allRows = $query->get();

            // Terapkan hak akses wilayah untuk non-IT-DEV & non-full-access
            if (!$isItDev && !$scope['is_full_access']) {
                $allowedTapIds = array_map('intval', $scope['tap_ids'] ?? []);
                $allowedClusterIds = array_map('intval', $scope['cluster_ids'] ?? []);
                $userIds = $allRows->pluck('user_id')->unique()->all();

                $mappedByUser = !empty($userIds) && Schema::hasTable('user_has_areas_clusters_taps_warehouses')
                    ? DB::table('user_has_areas_clusters_taps_warehouses')
                        ->whereIn('user_id', $userIds)
                        ->select('user_id', 'tap_id', 'cluster_id')
                        ->get()
                        ->groupBy('user_id')
                    : collect();

                $allRows = $allRows->filter(function ($r) use ($authUser, $allowedTapIds, $allowedClusterIds, $mappedByUser) {
                    if ($authUser && (int) $r->user_id === (int) $authUser->id) {
                        return true;
                    }
                    $tIds = array_filter([(int) ($r->sales_tap_id ?? 0), (int) ($r->user_tap_id ?? 0)]);
                    $cIds = array_filter([(int) ($r->sales_cluster_id ?? 0), (int) ($r->user_cluster_id ?? 0)]);
                    foreach ($mappedByUser->get($r->user_id, collect()) as $m) {
                        if (!empty($m->tap_id)) $tIds[] = (int) $m->tap_id;
                        if (!empty($m->cluster_id)) $cIds[] = (int) $m->cluster_id;
                    }
                    if (!empty($allowedTapIds) && !empty(array_intersect($tIds, $allowedTapIds))) {
                        return true;
                    }
                    if (!empty($allowedClusterIds) && !empty(array_intersect($cIds, $allowedClusterIds))) {
                        return true;
                    }
                    return false;
                })->values();
            }

            $rows = $allRows;
        }

        // Statistik ringkas (dari data dalam scope wilayah)
        $stats = [
            'total' => $rows->count(),
            'mobile' => $rows->where('platform', 'MOBILE')->count(),
            'web' => $rows->where('platform', 'WEB')->count(),
            'apk_versions' => $rows->where('platform', 'MOBILE')
                ->pluck('app_version')
                ->filter(fn ($v) => trim((string) $v) !== '')
                ->countBy()
                ->sortDesc()
                ->all(),
        ];

        $apkVersionOptions = array_keys($stats['apk_versions']);

        // Filter tampilan
        $filtered = $rows;
        if ($platformFilter !== 'ALL') {
            $filtered = $filtered->where('platform', $platformFilter);
        }
        if ($apkFilter !== '') {
            $filtered = $filtered->filter(fn ($r) => (string) ($r->app_version ?? '') === $apkFilter);
        }
        if ($search !== '') {
            $q = mb_strtolower($search);
            $filtered = $filtered->filter(function ($r) use ($q) {
                $hay = mb_strtolower(implode(' ', [
                    $r->user_name ?? '',
                    $r->user_email ?? '',
                    $r->role_name ?? '',
                    $r->sales_code ?? '',
                    $r->device_brand ?? '',
                    $r->device_model ?? '',
                    $r->device_name ?? '',
                    $r->os_version ?? '',
                    $r->app_version ?? '',
                    $r->device_id ?? '',
                    $r->ip_address ?? '',
                    $r->sales_tap_name ?? '',
                    $r->user_tap_name ?? '',
                ]));
                return str_contains($hay, $q);
            });
        }

        return view('reports.devices', [
            'devices' => $filtered->values(),
            'stats' => $stats,
            'apkVersionOptions' => $apkVersionOptions,
            'platformFilter' => $platformFilter,
            'apkFilter' => $apkFilter,
            'search' => $search,
        ]);
    }
}
