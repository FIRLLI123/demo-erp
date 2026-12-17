<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AppReleaseController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MobileTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawToken = $this->extractToken($request);

        if (!$rawToken) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        $tokenId = null;
        $plainSecret = $rawToken;

        if (str_contains($rawToken, '|')) {
            [$idPart, $secretPart] = explode('|', $rawToken, 2);
            if (ctype_digit($idPart) && $secretPart !== '') {
                $tokenId = (int) $idPart;
                $plainSecret = $secretPart;
            }
        }

        $tokenHash = hash('sha256', $plainSecret);

        $query = DB::table('mobile_access_tokens')->where('token_hash', $tokenHash);
        if ($tokenId !== null) {
            $query->where('id', $tokenId);
        }

        $tokenRecord = $query->first();

        if (!$tokenRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi berakhir karena akun login di perangkat lain.',
            ], 401);
        }

        if ($tokenRecord->expires_at && now()->greaterThan($tokenRecord->expires_at)) {
            DB::table('mobile_access_tokens')->where('id', $tokenRecord->id)->delete();

            return response()->json([
                'success' => false,
                'message' => 'Sesi login telah kedaluwarsa. Silakan login kembali.',
            ], 401);
        }

        $user = DB::table('users')->where('id', $tokenRecord->user_id)->first();

        if (!$user || !$user->is_active || is_null($user->sales_id)) {
            DB::table('mobile_access_tokens')->where('id', $tokenRecord->id)->delete();

            return response()->json([
                'success' => false,
                'message' => 'Akun tidak aktif atau tidak lagi terhubung ke data Sales.',
            ], 401);
        }

        DB::table('mobile_access_tokens')
            ->where('id', $tokenRecord->id)
            ->update([
                'last_used_at' => now(),
                'updated_at' => now(),
            ]);

        $request->attributes->set('mobile_user', $user);
        $request->attributes->set('mobile_token_id', $tokenRecord->id);

        // Global Force Update Check (HTTP 426) untuk semua endpoint transaksi saat jam kerja
        if (!$request->is('api/mobile/logout')) {
            $clientBuild = (int) $request->header('X-App-Build', 0);
            if ($clientBuild > 0) {
                $activeRelease = AppReleaseController::getCachedActiveRelease();
                if (
                    $activeRelease
                    && !empty($activeRelease['is_force_update'])
                    && $clientBuild < (int) $activeRelease['version_code']
                ) {
                    return response()->json([
                        'success' => false,
                        'code' => 'FORCE_UPDATE_REQUIRED',
                        'message' => "Versi aplikasi Anda sudah usang. Wajib perbarui ke Velo Force v{$activeRelease['version_name']} untuk melanjutkan.",
                        'data' => $activeRelease,
                    ], 426);
                }
            }
        }

        return $next($request);
    }

    private function extractToken(Request $request): ?string
    {
        $bearer = $request->bearerToken();
        if (is_string($bearer) && trim($bearer) !== '') {
            return trim($bearer);
        }

        $fallbackHeader = $request->header('X-Mobile-Token');
        if (is_string($fallbackHeader) && trim($fallbackHeader) !== '') {
            return trim($fallbackHeader);
        }

        return null;
    }
}
