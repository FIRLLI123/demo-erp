<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-Audit Middleware untuk semua aksi mutasi (POST/PUT/PATCH/DELETE) di grup route /master/*.
 * Hanya mencatat request yang berhasil dan belum dicatat secara manual oleh ActivityLogger::log()
 * agar tidak terjadi duplikasi log dan tidak menyentuh logic existing di MasterController.
 */
class AuditMasterMutations
{
    private const SENSITIVE_KEYS = [
        '_token',
        '_method',
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'pin',
        'token',
        'secret',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (!in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                return $response;
            }

            // Skip jika controller sudah mencatat log manual yang lebih detail
            if (ActivityLogger::hasLoggedInRequest()) {
                return $response;
            }

            // Skip jika response error (4xx / 5xx) atau ada session error / validation error
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 400) {
                return $response;
            }
            if ($request->hasSession()) {
                $session = $request->session();
                if ($session->has('error') || ($session->has('errors') && $session->get('errors')->any())) {
                    return $response;
                }
            }

            $routeName = (string) ($request->route()?->getName() ?? '');
            $action = $this->resolveActionName($routeName, $request->path());
            $severity = (str_contains($action, 'DELETE') || str_contains($action, 'VOID') || str_contains($action, 'REJECT') || str_contains($action, 'TOGGLE'))
                ? 'WARNING'
                : 'INFO';

            $successMsg = $request->hasSession() ? trim((string) $request->session()->get('success', '')) : '';
            $description = $successMsg !== ''
                ? $successMsg
                : "Menjalankan aksi {$action} pada /{$request->path()}";

            // Ekstrak kode dokumen/entitas dari pesan sukses (misal [CST-012]) atau parameter route id
            $docNumber = null;
            if ($successMsg !== '' && preg_match('/\[([^\]]{2,50})\]/', $successMsg, $m)) {
                $docNumber = trim($m[1]);
            } elseif ($request->route('id')) {
                $docNumber = 'ID#' . $request->route('id');
            } elseif ($request->filled('code')) {
                $docNumber = trim((string) $request->input('code'));
            } elseif ($request->filled('sku')) {
                $docNumber = trim((string) $request->input('sku'));
            }

            $payload = $this->sanitizePayload($request->all());

            ActivityLogger::log(
                'MASTER',
                $action,
                $description,
                $docNumber,
                $severity,
                null,
                !empty($payload) ? $payload : null
            );
        } catch (\Throwable $e) {
            // Silent fail: audit middleware tidak boleh mengganggu operasional Master
        }

        return $response;
    }

    private function resolveActionName(string $routeName, string $path): string
    {
        $slug = $routeName !== '' ? $routeName : str_replace('/', '.', trim($path, '/'));
        $slug = preg_replace('/^master\./i', '', $slug);

        $parts = array_values(array_filter(explode('.', (string) $slug)));
        if (empty($parts)) {
            return 'UPDATE_MASTER';
        }

        $last = strtolower((string) end($parts));
        $verbMap = [
            'store' => 'CREATE',
            'update' => 'UPDATE',
            'delete' => 'DELETE',
            'destroy' => 'DELETE',
            'void' => 'VOID',
            'approve' => 'APPROVE',
            'reject' => 'REJECT',
            'toggle' => 'TOGGLE',
            'toggle-status' => 'TOGGLE_STATUS',
            'import' => 'IMPORT',
            'save-mapping' => 'UPDATE_MAPPING',
            'bulk-mapping' => 'BULK_MAPPING',
        ];

        if (isset($verbMap[$last]) && count($parts) >= 2) {
            array_pop($parts);
            $entity = strtoupper(str_replace('-', '_', implode('_', $parts)));
            return $verbMap[$last] . '_' . $entity;
        }

        return strtoupper(str_replace(['-', '.'], '_', implode('_', $parts)));
    }

    private function sanitizePayload(array $input): array
    {
        $clean = [];
        foreach ($input as $key => $val) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, self::SENSITIVE_KEYS, true) || str_contains($lowerKey, 'password')) {
                continue;
            }
            if ($val instanceof UploadedFile) {
                $clean[$key] = '[FILE: ' . $val->getClientOriginalName() . ']';
            } elseif (is_array($val)) {
                $clean[$key] = count($val) > 25
                    ? ['_count' => count($val), '_sample' => array_slice($val, 0, 5)]
                    : $this->sanitizePayload($val);
            } elseif (is_string($val)) {
                $clean[$key] = mb_strlen($val) > 250 ? mb_substr($val, 0, 250) . '…' : $val;
            } elseif (is_scalar($val) || $val === null) {
                $clean[$key] = $val;
            }
        }
        return $clean;
    }
}
