<?php

namespace App\Http\Middleware;

use App\Services\DeviceSessionGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleWebSession
{
    /**
     * Memastikan sesi Web user masih valid di database (belum di-Reset Sesi oleh Admin)
     * dan akun khusus mobile (sales_id != null) tidak aktif di Web (kecuali IT-DEV).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (!$user || DeviceSessionGuard::isItDev($user)) {
            return $next($request);
        }

        if (!Schema::hasColumn('users', 'active_web_session_id')) {
            return $next($request);
        }

        $row = DB::table('users')
            ->where('id', $user->id)
            ->select('is_active', 'sales_id', 'active_web_session_id')
            ->first();

        $currentSessionId = $request->session()->getId();
        $invalidReason = null;

        if (!$row || !$row->is_active) {
            $invalidReason = 'Akun Anda berstatus non-aktif.';
        } elseif (!is_null($row->sales_id)) {
            $invalidReason = 'Akun ini khusus aplikasi Mobile (Velo Force).';
        } elseif (empty($row->active_web_session_id) || $row->active_web_session_id !== $currentSessionId) {
            $invalidReason = 'Sesi Anda telah direset oleh Admin atau tidak lagi valid. Silakan login kembali.';
        }

        if ($invalidReason !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $invalidReason,
                    'redirect' => route('login'),
                ], 401);
            }

            return redirect()->route('login')->withErrors(['email' => $invalidReason]);
        }

        return $next($request);
    }
}
