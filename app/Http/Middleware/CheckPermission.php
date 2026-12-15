<?php

namespace App\Http\Middleware;

use App\Services\DeviceSessionGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Memastikan pengguna yang login memiliki minimal salah satu permission yang diminta.
     * Contoh penggunaan di route: ->middleware('perm:master.create|master.edit')
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Hanya IT-DEV dan role Super User yang bypass. (has_full_access = cakupan wilayah, bukan hak akses)
        if (DeviceSessionGuard::isItDev($user) || $user->hasRole('Super User')) {
            return $next($request);
        }

        $allowedList = array_filter(array_map('trim', explode('|', $permissions)));
        foreach ($allowedList as $perm) {
            if ($user->can($perm)) {
                return $next($request);
            }
        }

        $readablePerms = implode(' / ', $allowedList);
        $message = "Akses ditolak: Role Anda tidak memiliki izin [{$readablePerms}].";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        if ($request->isMethod('GET')) {
            abort(403, $message);
        }

        return redirect()->back()->with('error', $message);
    }
}
