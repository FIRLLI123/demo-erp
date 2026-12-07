<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ProfileController extends Controller
{
    /**
     * Halaman Profil Akun, Cakupan Wilayah, Role & Tanda Tangan Digital, serta Ganti Password.
     */
    public function show()
    {
        $user = Auth::user();
        $userRow = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->where('users.id', $user->id)
            ->select(
                'users.*',
                'roles.name as role_name',
                'roles.slug as role_slug'
            )
            ->first();

        $baseScope = TerritoryScope::getBaseScope($user);
        $isSuperUser = $user->hasRole('Super User');

        $allowedAreas = !empty($baseScope['area_ids'])
            ? DB::table('areas')->whereIn('id', $baseScope['area_ids'])->orderBy('name')->get()
            : collect();

        $allowedClusters = !empty($baseScope['cluster_ids'])
            ? DB::table('clusters')
                ->join('areas', 'clusters.area_id', '=', 'areas.id')
                ->whereIn('clusters.id', $baseScope['cluster_ids'])
                ->select('clusters.*', 'areas.name as area_name')
                ->orderBy('areas.name')
                ->orderBy('clusters.name')
                ->get()
            : collect();

        $allowedTaps = !empty($baseScope['tap_ids'])
            ? DB::table('taps')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->whereIn('taps.id', $baseScope['tap_ids'])
                ->select('taps.*', 'clusters.name as cluster_name')
                ->orderBy('clusters.name')
                ->orderBy('taps.name')
                ->get()
            : collect();

        $allowedWarehouses = !empty($baseScope['warehouse_ids'])
            ? DB::table('warehouses')
                ->leftJoin('taps', 'warehouses.tap_id', '=', 'taps.id')
                ->whereIn('warehouses.id', $baseScope['warehouse_ids'])
                ->select('warehouses.*', 'taps.name as tap_name')
                ->orderBy('warehouses.type')
                ->orderBy('warehouses.name')
                ->get()
            : collect();

        $permissions = $isSuperUser
            ? collect(['Akses Penuh Seluruh Modul (Super User)'])
            : $user->getAllPermissions()->pluck('name')->sort()->values();

        $salesInfo = null;
        if (!empty($userRow->sales_id)) {
            $salesInfo = DB::table('sales')
                ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                ->where('sales.id', $userRow->sales_id)
                ->select('sales.*', 'taps.name as tap_name')
                ->first();
        }

        $recentActivities = Schema::hasTable('activity_logs')
            ? DB::table('activity_logs')
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
            : collect();

        $signatureUrl = null;
        if (!empty($userRow->signature)) {
            $sig = trim((string) $userRow->signature);
            $signatureUrl = str_starts_with($sig, 'http')
                ? $sig
                : asset(ltrim($sig, '/'));
        }

        return view('profile.show', compact(
            'user',
            'userRow',
            'baseScope',
            'isSuperUser',
            'allowedAreas',
            'allowedClusters',
            'allowedTaps',
            'allowedWarehouses',
            'permissions',
            'salesInfo',
            'recentActivities',
            'signatureUrl'
        ));
    }

    /**
     * Proses Ubah Password User yang Sedang Login.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = Auth::user();
        $freshUser = DB::table('users')->where('id', $user->id)->first();

        if (!$freshUser || !Hash::check($request->input('current_password'), $freshUser->password)) {
            return redirect()
                ->to(route('profile.show') . '#ganti-password')
                ->withErrors(['current_password' => 'Password lama yang Anda masukkan tidak sesuai.']);
        }

        if ($request->input('current_password') === $request->input('new_password')) {
            return redirect()
                ->to(route('profile.show') . '#ganti-password')
                ->withErrors(['new_password' => 'Password baru tidak boleh sama dengan password lama.']);
        }

        DB::table('users')
            ->where('id', $user->id)
            ->update([
                'password' => Hash::make($request->input('new_password')),
                'updated_at' => now(),
            ]);

        if (Schema::hasTable('activity_logs')) {
            try {
                $roleName = $freshUser->role_id
                    ? (DB::table('roles')->where('id', $freshUser->role_id)->value('name') ?? 'Staff')
                    : 'Staff';

                DB::table('activity_logs')->insert([
                    'user_id' => $freshUser->id,
                    'user_name' => $freshUser->name,
                    'user_role' => $roleName,
                    'action' => 'CHANGE_PASSWORD',
                    'module' => 'AUTHENTICATION',
                    'doc_number' => 'WEB-PWD-' . $freshUser->id,
                    'severity' => 'INFO',
                    'description' => "Pengguna '{$freshUser->name}' memperbarui kata sandi melalui halaman Profil Web.",
                    'ip_address' => $request->ip() ?? '127.0.0.1',
                    'user_agent' => mb_substr((string) ($request->userAgent() ?? 'Web'), 0, 255),
                    'created_at' => now(),
                ]);
            } catch (\Throwable $e) {
                // Abaikan jika audit log bermasalah
            }
        }

        return redirect()
            ->to(route('profile.show') . '#ganti-password')
            ->with('success', 'Password Anda berhasil diperbarui. Gunakan password baru pada login berikutnya.');
    }
}
