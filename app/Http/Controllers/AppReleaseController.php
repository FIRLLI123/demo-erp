<?php

namespace App\Http\Controllers;

use App\Services\DeviceSessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AppReleaseController extends Controller
{
    public const CACHE_KEY = 'mobile_active_app_release';
    public const DEFAULT_SERVER_APK_DIR = '/home/update-apk';

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Direktori target penyimpanan file APK.
     * Prioritas: env APK_STORAGE_PATH (default /home/update-apk di server Linux),
     * fallback ke storage/app/public/apk jika tidak tersedia/tidak writable (misal di lokal Windows).
     */
    public static function resolveApkStorageDir(): array
    {
        $configured = rtrim((string) env('APK_STORAGE_PATH', self::DEFAULT_SERVER_APK_DIR), '/\\');

        if ($configured !== '' && (is_dir($configured) || @mkdir($configured, 0775, true)) && is_writable($configured)) {
            return [
                'dir' => $configured,
                'is_primary' => true,
                'configured' => $configured,
            ];
        }

        $fallback = storage_path('app/public/apk');
        if (!is_dir($fallback)) {
            @mkdir($fallback, 0775, true);
        }

        return [
            'dir' => $fallback,
            'is_primary' => false,
            'configured' => $configured,
        ];
    }

    /**
     * Resolusi path absolut file APK (mendukung /home/update-apk/... maupun fallback storage/app/public/apk/...).
     */
    public static function resolveApkFilePath(?string $storedPath, ?string $fileName = null): ?string
    {
        $candidates = [];
        $stored = trim((string) $storedPath);
        if ($stored !== '') {
            $candidates[] = $stored;
            $candidates[] = storage_path('app/public/' . ltrim($stored, '/\\'));
        }
        $name = trim((string) ($fileName ?: ($stored !== '' ? basename($stored) : '')));
        if ($name !== '') {
            $configured = rtrim((string) env('APK_STORAGE_PATH', self::DEFAULT_SERVER_APK_DIR), '/\\');
            if ($configured !== '') {
                $candidates[] = $configured . DIRECTORY_SEPARATOR . $name;
            }
            $candidates[] = storage_path('app/public/apk/' . $name);
        }

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    /**
     * Ambil rilis APK aktif terbaru (di-cache 60 detik; otomatis di-clear saat IT-DEV ubah rilis).
     */
    public static function getCachedActiveRelease(): ?array
    {
        return Cache::remember(self::CACHE_KEY, 60, function () {
            if (!Schema::hasTable('mobile_app_releases')) {
                return null;
            }

            $release = DB::table('mobile_app_releases')
                ->where('is_active', 1)
                ->orderByDesc('version_code')
                ->orderByDesc('id')
                ->first();

            if (!$release) {
                return null;
            }

            $fullPath = self::resolveApkFilePath($release->file_path ?? null, $release->file_name ?? null);
            if (!$fullPath) {
                return null;
            }

            return [
                'id' => (int) $release->id,
                'version_name' => (string) $release->version_name,
                'version_code' => (int) $release->version_code,
                'is_force_update' => (bool) $release->is_force_update,
                'release_notes' => (string) ($release->release_notes ?? ''),
                'file_name' => (string) $release->file_name,
                'file_size' => (int) $release->file_size,
                'sha256' => (string) ($release->sha256 ?? ''),
                'download_url' => url('/api/mobile/app-version/download/' . $release->id),
                'released_at' => (string) ($release->created_at ?? ''),
            ];
        });
    }

    private function guardItDev(): void
    {
        abort_unless(DeviceSessionGuard::isItDev(Auth::user()), 403, 'Akses khusus IT-DEV.');
    }

    /**
     * GET /admin/app-releases
     * Halaman Manajemen Rilis & Update Paksa APK Velo Force (Khusus IT-DEV).
     */
    public function index()
    {
        $this->guardItDev();

        $releases = Schema::hasTable('mobile_app_releases')
            ? DB::table('mobile_app_releases')
                ->leftJoin('users', 'mobile_app_releases.uploaded_by', '=', 'users.id')
                ->select('mobile_app_releases.*', 'users.name as uploader_name')
                ->orderByDesc('mobile_app_releases.version_code')
                ->orderByDesc('mobile_app_releases.id')
                ->get()
            : collect();

        $activeRelease = $releases->firstWhere('is_active', 1);

        // Ringkasan sebaran versi APK aktif dari tabel user_devices (bila tersedia)
        $deviceVersionCounts = collect();
        if (Schema::hasTable('user_devices')) {
            $deviceVersionCounts = DB::table('user_devices')
                ->where('platform', 'MOBILE')
                ->select('app_version', 'app_build', DB::raw('COUNT(*) as total'))
                ->groupBy('app_version', 'app_build')
                ->orderByDesc('total')
                ->get();
        }

        $storageInfo = self::resolveApkStorageDir();

        return view('admin.app-releases', [
            'releases' => $releases,
            'activeRelease' => $activeRelease,
            'deviceVersionCounts' => $deviceVersionCounts,
            'uploadMaxSize' => ini_get('upload_max_filesize') ?: '-',
            'postMaxSize' => ini_get('post_max_size') ?: '-',
            'apkStorageDir' => $storageInfo['dir'],
            'apkStoragePrimary' => $storageInfo['is_primary'],
            'apkStorageConfigured' => $storageInfo['configured'],
        ]);
    }

    /**
     * POST /admin/app-releases
     * Upload file APK baru (Khusus IT-DEV).
     */
    public function store(Request $request)
    {
        $this->guardItDev();

        if (!Schema::hasTable('mobile_app_releases')) {
            return redirect()->back()->with('error', 'Tabel mobile_app_releases belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        }

        $request->validate([
            'version_name' => 'required|string|max:40',
            'version_code' => 'required|integer|min:1|max:999999',
            'release_notes' => 'nullable|string|max:2000',
            'apk_file' => 'required|file|max:153600', // maks 150 MB
        ], [
            'apk_file.required' => 'File APK wajib dipilih.',
            'apk_file.max' => 'Ukuran file APK maksimal 150 MB.',
        ]);

        $file = $request->file('apk_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext !== 'apk') {
            return redirect()->back()->withInput()->with('error', 'File harus berformat .apk.');
        }

        $versionName = trim((string) $request->input('version_name'));
        $versionCode = (int) $request->input('version_code');
        $isForce = $request->boolean('is_force_update');
        $setActive = $request->boolean('is_active', true);

        $storageInfo = self::resolveApkStorageDir();
        $dir = $storageInfo['dir'];

        $safeVersion = preg_replace('/[^A-Za-z0-9._-]/', '_', $versionName);
        $storedName = "velo-force-v{$safeVersion}-b{$versionCode}-" . date('YmdHis') . '.apk';
        $file->move($dir, $storedName);

        $fullPath = $dir . DIRECTORY_SEPARATOR . $storedName;
        $storedDbPath = $storageInfo['is_primary']
            ? $fullPath
            : ('apk/' . $storedName);
        $fileSize = is_file($fullPath) ? (int) filesize($fullPath) : 0;
        $sha256 = is_file($fullPath) ? hash_file('sha256', $fullPath) : null;

        DB::transaction(function () use ($versionName, $versionCode, $isForce, $setActive, $request, $storedName, $storedDbPath, $fileSize, $sha256) {
            if ($setActive) {
                DB::table('mobile_app_releases')->update(['is_active' => 0]);
            }

            DB::table('mobile_app_releases')->insert([
                'version_name' => $versionName,
                'version_code' => $versionCode,
                'is_force_update' => $isForce ? 1 : 0,
                'is_active' => $setActive ? 1 : 0,
                'release_notes' => trim((string) $request->input('release_notes', '')) ?: null,
                'file_path' => $storedDbPath,
                'file_name' => $storedName,
                'file_size' => $fileSize,
                'sha256' => $sha256,
                'download_count' => 0,
                'uploaded_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        self::clearCache();

        return redirect()->route('admin.app-releases.index')
            ->with('success', "Rilis Velo Force v{$versionName} (Build {$versionCode}) berhasil diupload" . ($setActive ? ' dan langsung aktif.' : '.'));
    }

    /**
     * POST /admin/app-releases/{id}/activate
     * Jadikan rilis ini sebagai versi aktif terbaru.
     */
    public function activate($id)
    {
        $this->guardItDev();

        $row = DB::table('mobile_app_releases')->where('id', (int) $id)->first();
        if (!$row) {
            return redirect()->back()->with('error', 'Data rilis APK tidak ditemukan.');
        }

        DB::transaction(function () use ($id) {
            DB::table('mobile_app_releases')->update(['is_active' => 0]);
            DB::table('mobile_app_releases')->where('id', (int) $id)->update([
                'is_active' => 1,
                'updated_at' => now(),
            ]);
        });

        self::clearCache();

        return redirect()->route('admin.app-releases.index')
            ->with('success', "Velo Force v{$row->version_name} (Build {$row->version_code}) kini menjadi versi aktif.");
    }

    /**
     * POST /admin/app-releases/{id}/toggle-force
     * Ubah mode Wajib Update (Force) <-> Opsional.
     */
    public function toggleForce($id)
    {
        $this->guardItDev();

        $row = DB::table('mobile_app_releases')->where('id', (int) $id)->first();
        if (!$row) {
            return redirect()->back()->with('error', 'Data rilis APK tidak ditemukan.');
        }

        $next = $row->is_force_update ? 0 : 1;
        DB::table('mobile_app_releases')->where('id', (int) $id)->update([
            'is_force_update' => $next,
            'updated_at' => now(),
        ]);

        self::clearCache();

        $label = $next ? 'WAJIB UPDATE (Paksa)' : 'Opsional';
        return redirect()->route('admin.app-releases.index')
            ->with('success', "Mode update v{$row->version_name} diubah menjadi {$label}.");
    }

    /**
     * POST /admin/app-releases/{id}/delete
     * Hapus rilis APK beserta file fisiknya.
     */
    public function destroy($id)
    {
        $this->guardItDev();

        $row = DB::table('mobile_app_releases')->where('id', (int) $id)->first();
        if (!$row) {
            return redirect()->back()->with('error', 'Data rilis APK tidak ditemukan.');
        }

        $fullPath = self::resolveApkFilePath($row->file_path ?? null, $row->file_name ?? null);
        if ($fullPath && is_file($fullPath)) {
            @unlink($fullPath);
        }

        DB::table('mobile_app_releases')->where('id', (int) $id)->delete();

        self::clearCache();

        return redirect()->route('admin.app-releases.index')
            ->with('success', "Rilis v{$row->version_name} (Build {$row->version_code}) berhasil dihapus.");
    }

    /**
     * GET /api/mobile/app-version (PUBLIC)
     * Dicek oleh Velo Force saat Splash Screen & Dashboard untuk deteksi Force Update.
     */
    public function latestVersion(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => self::getCachedActiveRelease(),
        ]);
    }

    /**
     * GET /api/mobile/app-version/download/{id} (PUBLIC)
     * Stream file .apk resmi dengan Content-Length agar progress bar 0-100% di HP akurat.
     */
    public function download($id)
    {
        if (!Schema::hasTable('mobile_app_releases')) {
            abort(404);
        }

        $release = DB::table('mobile_app_releases')->where('id', (int) $id)->first();
        if (!$release) {
            abort(404, 'Rilis APK tidak ditemukan.');
        }

        $fullPath = self::resolveApkFilePath($release->file_path ?? null, $release->file_name ?? null);
        if (!$fullPath || !is_file($fullPath)) {
            abort(404, 'File APK tidak ditemukan di server.');
        }

        DB::table('mobile_app_releases')
            ->where('id', (int) $id)
            ->increment('download_count');

        return response()->download($fullPath, $release->file_name, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
