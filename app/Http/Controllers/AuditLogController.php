<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLogController extends Controller
{
    /**
     * Tampilkan Audit Trail & Log Aktivitas Sistem.
     */
    public function index(Request $request)
    {
        // Pastikan ada data awal jika tabel masih kosong
        $this->ensureInitialLogs();

        $module = $request->get('module', 'ALL');       // 'ALL' | 'SALES' | 'INVENTORY' | 'FINANCE' | 'PROCUREMENT' | 'MASTER' | 'SECURITY'
        $severity = $request->get('severity', 'ALL');   // 'ALL' | 'INFO' | 'WARNING' | 'CRITICAL'
        $selectedUser = trim((string) $request->get('user', 'ALL'));
        $search = trim((string) $request->get('q', ''));
        $dateFilter = $request->get('date', 'ALL');     // 'ALL' | 'TODAY' | 'WEEK' | 'MONTH' | 'CUSTOM'
        $dateFrom = trim((string) $request->get('date_from', ''));
        $dateTo = trim((string) $request->get('date_to', ''));
        $perPage = (int) $request->get('per_page', 25);
        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $dateFilter = 'CUSTOM';
        }

        $hasUserDevices = Schema::hasTable('user_devices');

        $query = DB::table('activity_logs');
        if ($hasUserDevices) {
            $query->leftJoin('user_devices', 'activity_logs.user_id', '=', 'user_devices.user_id')
                ->select(
                    'activity_logs.*',
                    'user_devices.platform as ud_platform',
                    'user_devices.device_id as ud_device_id',
                    'user_devices.device_brand as ud_device_brand',
                    'user_devices.device_model as ud_device_model',
                    'user_devices.device_name as ud_device_name',
                    'user_devices.os_name as ud_os_name',
                    'user_devices.os_version as ud_os_version',
                    'user_devices.ip_address as ud_ip_address'
                );
        }

        if ($module !== 'ALL') {
            $query->where('activity_logs.module', $module);
        }

        if ($severity !== 'ALL') {
            $query->where('activity_logs.severity', $severity);
        }

        if ($selectedUser !== '' && $selectedUser !== 'ALL') {
            $query->where('activity_logs.user_name', $selectedUser);
        }

        if ($dateFilter === 'TODAY') {
            $query->whereDate('activity_logs.created_at', now()->toDateString());
        } elseif ($dateFilter === 'WEEK') {
            $query->where('activity_logs.created_at', '>=', now()->subDays(6)->startOfDay());
        } elseif ($dateFilter === 'MONTH') {
            $query->whereBetween('activity_logs.created_at', [
                now()->startOfMonth()->toDateTimeString(),
                now()->endOfMonth()->toDateTimeString(),
            ]);
        } elseif ($dateFilter === 'CUSTOM') {
            if ($dateFrom !== '') {
                $query->where('activity_logs.created_at', '>=', $dateFrom . ' 00:00:00');
            }
            if ($dateTo !== '') {
                $query->where('activity_logs.created_at', '<=', $dateTo . ' 23:59:59');
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search, $hasUserDevices) {
                $q->where('activity_logs.user_name', 'like', "%{$search}%")
                  ->orWhere('activity_logs.doc_number', 'like', "%{$search}%")
                  ->orWhere('activity_logs.description', 'like', "%{$search}%")
                  ->orWhere('activity_logs.ip_address', 'like', "%{$search}%")
                  ->orWhere('activity_logs.user_agent', 'like', "%{$search}%")
                  ->orWhere('activity_logs.action', 'like', "%{$search}%");
                if ($hasUserDevices) {
                    $q->orWhere('user_devices.device_id', 'like', "%{$search}%")
                      ->orWhere('user_devices.device_brand', 'like', "%{$search}%")
                      ->orWhere('user_devices.device_model', 'like', "%{$search}%")
                      ->orWhere('user_devices.device_name', 'like', "%{$search}%");
                }
            });
        }

        $logs = $query->orderByDesc('activity_logs.created_at')->paginate($perPage)->withQueryString();

        // Daftar user unik untuk Filter Pilih User (searchable)
        $userOptions = DB::table('activity_logs')
            ->select('user_name', DB::raw('MAX(user_role) as user_role'))
            ->whereNotNull('user_name')
            ->where('user_name', '!=', '')
            ->groupBy('user_name')
            ->orderBy('user_name')
            ->get();

        // Perkaya setiap baris log dengan ringkasan Perangkat (Brand/Model/Browser), IP, Device ID, & Label Aksi Ramah Pengguna
        $logs->getCollection()->transform(function ($log) {
            $uaInfo = $this->parseUserAgent((string) ($log->user_agent ?? ''));

            $udPlatform = strtoupper((string) ($log->ud_platform ?? ''));
            $isMobile = $udPlatform === 'MOBILE' || $uaInfo['is_mobile'];

            // Label perangkat (Brand / Model untuk Mobile, atau Browser + OS untuk PC/Web)
            $brandModel = trim(implode(' ', array_filter([
                trim((string) ($log->ud_device_brand ?? '')),
                trim((string) ($log->ud_device_model ?? '')),
            ])));

            if ($isMobile && $brandModel !== '') {
                $osPart = trim((string) ($log->ud_os_name ?? '') . ' ' . (string) ($log->ud_os_version ?? ''));
                $deviceLabel = $brandModel . ($osPart !== '' ? " ({$osPart})" : '');
            } elseif (!empty($uaInfo['label'])) {
                $deviceLabel = $uaInfo['label'];
            } elseif (!empty($log->ud_device_name)) {
                $deviceLabel = (string) $log->ud_device_name;
            } elseif ($brandModel !== '') {
                $deviceLabel = $brandModel;
            } else {
                $deviceLabel = trim((string) ($log->user_agent ?? '')) ?: 'Perangkat Tidak Dikenal';
            }

            $ts = \Carbon\Carbon::parse($log->created_at);
            $log->resolved_platform = $isMobile ? 'MOBILE' : 'WEB';
            $log->resolved_device_label = $deviceLabel;
            $log->resolved_ip = trim((string) ($log->ip_address ?? '')) ?: (trim((string) ($log->ud_ip_address ?? '')) ?: '-');
            $log->resolved_device_id = trim((string) ($log->ud_device_id ?? '')) ?: '-';
            $log->resolved_action_label = $this->formatActionLabel((string) ($log->action ?? ''));
            $log->formatted_date = $ts->format('d M Y');
            $log->formatted_time = $ts->format('H:i');
            $log->formatted_datetime = $ts->format('d M Y • H:i:s');

            return $log;
        });

        // Metrik KPI Ringkas
        $kpi = [
            'total_today' => DB::table('activity_logs')->whereDate('created_at', now()->toDateString())->count(),
            'critical_count' => DB::table('activity_logs')->where('severity', 'CRITICAL')->count(),
            'financial_stock' => DB::table('activity_logs')->whereIn('module', ['FINANCE', 'INVENTORY', 'SALES'])->count(),
            'active_users' => DB::table('activity_logs')->distinct('user_name')->count('user_name'),
        ];

        return view('reports.audit', [
            'headerTitle' => 'Audit Trail & Log Aktivitas',
            'badge' => 'Audit',
            'logs' => $logs,
            'kpi' => $kpi,
            'userOptions' => $userOptions,
            'currentModule' => $module,
            'currentSeverity' => $severity,
            'currentUser' => $selectedUser,
            'currentDate' => $dateFilter,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'perPage' => $perPage,
            'search' => $search,
        ]);
    }

    /**
     * Terjemahkan kode aksi mentah (SNAKE_CASE) menjadi label bahasa Indonesia yang mudah dibaca saat crosscheck.
     */
    private function formatActionLabel(string $action): string
    {
        $key = strtoupper(trim($action));
        if ($key === '') {
            return 'Aktivitas';
        }

        $exactMap = [
            'LOGIN' => 'Login',
            'USER_LOGIN' => 'Login',
            'MOBILE_LOGIN' => 'Login Mobile',
            'LOGOUT' => 'Logout',
            'USER_LOGOUT' => 'Logout',
            'LOGIN_FAILED' => 'Login Gagal',
            'CREATE_SALES_ORDER' => 'Buat SO',
            'APPROVE_SALES_ORDER' => 'Approve SO',
            'REJECT_SALES_ORDER' => 'Tolak SO',
            'VOID_SALES_ORDER' => 'Void SO',
            'VOID_SO' => 'Void SO',
            'DELIVER_SALES_ORDER' => 'Kirim Barang (GD)',
            'CREATE_TTK' => 'Buat TTK',
            'VOID_TTK' => 'Void TTK',
            'CREATE_BBM' => 'Buat BBM',
            'VOID_BBM' => 'Void BBM',
            'APPROVE_CREDIT_LIMIT' => 'Approve Plafon',
            'REJECT_CREDIT_LIMIT' => 'Tolak Plafon',
            'REQUEST_CREDIT_LIMIT' => 'Ajukan Plafon',
            'PROCESS_GOODS_RECEIPT' => 'Terima Barang (GR)',
            'CREATE_PO' => 'Buat PO',
            'APPROVE_PO' => 'Approve PO',
            'VOID_PO' => 'Void PO',
            'STOCK_MOVEMENT' => 'Mutasi Stok',
            'CREATE_STOCK_MOVEMENT' => 'Buat Mutasi Stok',
            'APPROVE_STOCK_MOVEMENT' => 'Approve Mutasi',
            'STOCK_ADJUSTMENT' => 'Penyesuaian Stok',
            'STOCK_REQUEST' => 'Request Stok',
            'APPROVE_STOCK_REQUEST' => 'Approve Request Stok',
            'CREATE_DEPOSIT' => 'Buat Deposit',
            'VOID_DEPOSIT' => 'Void Deposit',
        ];

        if (isset($exactMap[$key])) {
            return $exactMap[$key];
        }

        // Fallback: ubah SNAKE_CASE jadi Title Case yang bersih
        $clean = str_replace(['_', '-'], ' ', strtolower($key));
        return ucwords(trim($clean));
    }

    /**
     * Ekstrak info Browser & OS yang ramah dibaca dari string User-Agent (PC / Mobile).
     */
    private function parseUserAgent(string $ua): array
    {
        $uaTrim = trim($ua);
        if ($uaTrim === '') {
            return ['is_mobile' => false, 'label' => ''];
        }

        // Jika sudah berbentuk label rapi (misal "Chrome 122.0 / Windows 11 Desktop" atau "Mobile App Android...")
        if (!str_contains($uaTrim, 'Mozilla/') && !str_contains($uaTrim, 'Dart/')) {
            $isMob = stripos($uaTrim, 'Android') !== false || stripos($uaTrim, 'Mobile') !== false || stripos($uaTrim, 'iPhone') !== false;
            return ['is_mobile' => $isMob, 'label' => mb_substr($uaTrim, 0, 80)];
        }

        if (str_contains($uaTrim, 'Dart/')) {
            return ['is_mobile' => true, 'label' => 'Velo Force Mobile App'];
        }

        // Deteksi Browser
        $browser = 'Browser';
        if (preg_match('/Edg\/([\d.]+)/i', $uaTrim, $m)) {
            $browser = 'Edge ' . explode('.', $m[1])[0];
        } elseif (preg_match('/OPR\/([\d.]+)/i', $uaTrim, $m)) {
            $browser = 'Opera ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Chrome\/([\d.]+)/i', $uaTrim, $m)) {
            $browser = 'Chrome ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Firefox\/([\d.]+)/i', $uaTrim, $m)) {
            $browser = 'Firefox ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Version\/([\d.]+).*Safari/i', $uaTrim, $m)) {
            $browser = 'Safari ' . explode('.', $m[1])[0];
        }

        // Deteksi OS / Perangkat
        $os = 'Desktop PC';
        $isMobile = false;
        if (preg_match('/Android\s*([\d.]+)?/i', $uaTrim, $m)) {
            $os = 'Android' . (!empty($m[1]) ? ' ' . $m[1] : '');
            $isMobile = true;
        } elseif (stripos($uaTrim, 'iPhone') !== false) {
            $os = 'iPhone (iOS)';
            $isMobile = true;
        } elseif (stripos($uaTrim, 'iPad') !== false) {
            $os = 'iPad (iPadOS)';
            $isMobile = true;
        } elseif (stripos($uaTrim, 'Windows NT 10.0') !== false) {
            $os = 'Windows 10/11 PC';
        } elseif (stripos($uaTrim, 'Windows NT 6.3') !== false) {
            $os = 'Windows 8.1 PC';
        } elseif (stripos($uaTrim, 'Windows') !== false) {
            $os = 'Windows PC';
        } elseif (stripos($uaTrim, 'Macintosh') !== false || stripos($uaTrim, 'Mac OS X') !== false) {
            $os = 'macOS';
        } elseif (stripos($uaTrim, 'Linux') !== false) {
            $os = 'Linux PC';
        }

        return [
            'is_mobile' => $isMobile,
            'label' => "{$browser} • {$os}",
        ];
    }

    /**
     * Pastikan log awal tersedia untuk demonstrasi kepada klien.
     */
    private function ensureInitialLogs(): void
    {
        if (DB::table('activity_logs')->count() > 0) {
            return;
        }

        $now = now();

        $logs = [
            [
                'user_id' => 1,
                'user_name' => 'Admin Operasional',
                'user_role' => 'Finance & Commercial Head',
                'module' => 'FINANCE',
                'action' => 'APPROVE_CREDIT_LIMIT',
                'severity' => 'CRITICAL',
                'doc_number' => 'REQ/CR/202611/0001',
                'description' => 'Menyetujui kenaikan plafon kredit Toko Berkah Cellindo dari Rp 5.000.000 menjadi Rp 20.000.000.',
                'ip_address' => '192.168.1.10 (LAN Kantor Pusat)',
                'user_agent' => 'Chrome 122.0 / Windows 11 Desktop',
                'old_values' => json_encode([
                    'toko' => 'Toko Berkah Cellindo',
                    'credit_limit_lama' => 'Rp 5.000.000',
                    'status_plafon' => 'NORMAL',
                ]),
                'new_values' => json_encode([
                    'toko' => 'Toko Berkah Cellindo',
                    'credit_limit_baru' => 'Rp 20.000.000',
                    'otorisator' => 'Admin Operasional (Finance Head)',
                    'alasan' => 'Track record pembayaran tepat waktu 3 bulan & pembukaan cabang baru',
                ]),
                'created_at' => $now->copy()->subMinutes(12),
                'updated_at' => $now->copy()->subMinutes(12),
            ],
            [
                'user_id' => 2,
                'user_name' => 'Rian Hidayat',
                'user_role' => 'Sales Force Canvas',
                'module' => 'SALES',
                'action' => 'CREATE_SALES_ORDER',
                'severity' => 'INFO',
                'doc_number' => 'SO/202611/0009',
                'description' => 'Menerbitkan Sales Order tunai senilai Rp 25.000 di Toko Berkah Cellindo melalui aplikasi mobile lapangan.',
                'ip_address' => '182.253.11.45 (Telkomsel 4G)',
                'user_agent' => 'Mobile App Android v2.4 (Xiaomi POCO X5)',
                'old_values' => null,
                'new_values' => json_encode([
                    'customer' => 'Toko Berkah Cellindo',
                    'total_amount' => 'Rp 25.000',
                    'payment_method' => 'CASH',
                    'gps_lat_long' => '-6.175392, 106.632145',
                ]),
                'created_at' => $now->copy()->subMinutes(45),
                'updated_at' => $now->copy()->subMinutes(45),
            ],
            [
                'user_id' => 1,
                'user_name' => 'Admin Operasional',
                'user_role' => 'Finance & Commercial Head',
                'module' => 'FINANCE',
                'action' => 'APPROVE_SALES_ORDER',
                'severity' => 'CRITICAL',
                'doc_number' => 'SO/202611/0002',
                'description' => 'Otorisasi transaksi Sales Order grosir tempo 14 hari senilai Rp 6.400.000 untuk Mitra Reload Grosir.',
                'ip_address' => '192.168.1.10 (LAN Kantor Pusat)',
                'user_agent' => 'Chrome 122.0 / Windows 11 Desktop',
                'old_values' => json_encode(['status' => 'PENDING_APPROVAL']),
                'new_values' => json_encode(['status' => 'APPROVED', 'tenor' => '14 Hari', 'limit_check' => 'PASSED']),
                'created_at' => $now->copy()->subHours(2),
                'updated_at' => $now->copy()->subHours(2),
            ],
            [
                'user_id' => 4,
                'user_name' => 'Hendro Prasetyo',
                'user_role' => 'Warehouse Supervisor',
                'module' => 'PROCUREMENT',
                'action' => 'PROCESS_GOODS_RECEIPT',
                'severity' => 'INFO',
                'doc_number' => 'GR/202611/0001',
                'description' => 'Penerimaan fisik 5.000 pcs Serial ICCID Perdana Telkomsel dari PT Telekomunikasi Selular ke Gudang Utama TAP Tangerang.',
                'ip_address' => '192.168.1.25 (PC Gudang)',
                'user_agent' => 'Chrome 121.0 / Windows 10',
                'old_values' => json_encode(['status_po' => 'ORDERED']),
                'new_values' => json_encode([
                    'status_po' => 'RECEIVED',
                    'total_iccid_scanned' => 5000,
                    'range_serial' => '8962012400000000001 s/d 8962012400000005000',
                ]),
                'created_at' => $now->copy()->subHours(3),
                'updated_at' => $now->copy()->subHours(3),
            ],
            [
                'user_id' => 4,
                'user_name' => 'Hendro Prasetyo',
                'user_role' => 'Warehouse Supervisor',
                'module' => 'INVENTORY',
                'action' => 'STOCK_MOVEMENT',
                'severity' => 'INFO',
                'doc_number' => 'SM/202611/0003',
                'description' => 'Transfer 1.000 pcs Voucher Fisik 3GB dari Gudang Utama ke Gudang Mobil Van Sales (Rian Hidayat).',
                'ip_address' => '192.168.1.25 (PC Gudang)',
                'user_agent' => 'Chrome 121.0 / Windows 10',
                'old_values' => json_encode(['gudang_asal_stok' => 8500]),
                'new_values' => json_encode(['transfer_qty' => 1000, 'gudang_tujuan' => 'Van Rian Hidayat']),
                'created_at' => $now->copy()->subHours(4),
                'updated_at' => $now->copy()->subHours(4),
            ],
            [
                'user_id' => 1,
                'user_name' => 'Admin Operasional',
                'user_role' => 'Finance & Commercial Head',
                'module' => 'FINANCE',
                'action' => 'REJECT_CREDIT_LIMIT',
                'severity' => 'WARNING',
                'doc_number' => 'REQ/CR/202611/0000',
                'description' => 'Menolak permohonan kenaikan limit kredit toko Mitra Reload Grosir (Permintaan: Rp 50.000.000) karena melampaui limit rasio risiko piutang.',
                'ip_address' => '192.168.1.10 (LAN Kantor Pusat)',
                'user_agent' => 'Chrome 122.0 / Windows 11 Desktop',
                'old_values' => json_encode(['status' => 'PENDING', 'diminta' => 'Rp 50.000.000']),
                'new_values' => json_encode(['status' => 'REJECTED', 'alasan' => 'Rasio perputaran piutang maksimum toko adalah Rp 30.000.000']),
                'created_at' => $now->copy()->subHours(6),
                'updated_at' => $now->copy()->subHours(6),
            ],
            [
                'user_id' => 3,
                'user_name' => 'Budi Santoso',
                'user_role' => 'Supervisor Sales Force',
                'module' => 'SALES',
                'action' => 'PRINT_NOTA',
                'severity' => 'INFO',
                'doc_number' => 'SO/202611/0001',
                'description' => 'Mencetak ulang rangkap nota penjualan resmi untuk verifikasi tanda terima toko.',
                'ip_address' => '192.168.1.18 (Laptop Supervisor)',
                'user_agent' => 'Edge 122.0 / Windows 11',
                'old_values' => null,
                'new_values' => json_encode(['cetak_ke' => 2, 'alasan' => 'Arsip Faktur Pajak Outlet']),
                'created_at' => $now->copy()->subHours(7),
                'updated_at' => $now->copy()->subHours(7),
            ],
            [
                'user_id' => 5,
                'user_name' => 'Siti Aminah',
                'user_role' => 'Kasir & Finance AR',
                'module' => 'FINANCE',
                'action' => 'STORE_BBM_TUNAI',
                'severity' => 'INFO',
                'doc_number' => 'BBM/202611/0001',
                'description' => 'Menerbitkan Bukti Bank Masuk (BBM) pelunasan piutang tunai dari Toko Sentral Phone Plaza senilai Rp 2.500.000.',
                'ip_address' => '192.168.1.12 (PC Kasir)',
                'user_agent' => 'Chrome 122.0 / Windows 10',
                'old_values' => json_encode(['sisa_piutang_lama' => 'Rp 4.500.000']),
                'new_values' => json_encode(['jumlah_setor' => 'Rp 2.500.000', 'sisa_piutang_baru' => 'Rp 2.000.000', 'metode' => 'KAS TUNAI']),
                'created_at' => $now->copy()->subHours(8),
                'updated_at' => $now->copy()->subHours(8),
            ],
            [
                'user_id' => 6,
                'user_name' => 'Dimas Pratama',
                'user_role' => 'Direct Sales Executive',
                'module' => 'SECURITY',
                'action' => 'USER_LOGIN',
                'severity' => 'INFO',
                'doc_number' => null,
                'description' => 'Autentikasi login berhasil ke aplikasi mobile sales canvas.',
                'ip_address' => '182.253.14.88 (Telkomsel Selular)',
                'user_agent' => 'Mobile App Android v2.4 (Samsung Galaxy A54)',
                'old_values' => null,
                'new_values' => json_encode(['status' => 'SUCCESS', 'device_id' => 'IMEI-8631240599182']),
                'created_at' => $now->copy()->subHours(9),
                'updated_at' => $now->copy()->subHours(9),
            ],
            [
                'user_id' => null,
                'user_name' => 'Tamu / Anonim',
                'user_role' => 'Unauthenticated',
                'module' => 'SECURITY',
                'action' => 'LOGIN_FAILED',
                'severity' => 'WARNING',
                'doc_number' => null,
                'description' => 'Gagal autentikasi 2x berturut-turut pada akun "kasir_serpong" (Kata sandi tidak sesuai).',
                'ip_address' => '192.168.1.155 (Subnet Wi-Fi Kantor)',
                'user_agent' => 'Firefox 123.0 / Linux',
                'old_values' => null,
                'new_values' => json_encode(['username_target' => 'kasir_serpong', 'failure_reason' => 'Invalid credentials']),
                'created_at' => $now->copy()->subHours(10),
                'updated_at' => $now->copy()->subHours(10),
            ],
            [
                'user_id' => 1,
                'user_name' => 'Admin Operasional',
                'user_role' => 'Master Data Controller',
                'module' => 'MASTER',
                'action' => 'UPDATE_CUSTOMER',
                'severity' => 'INFO',
                'doc_number' => 'CST-001',
                'description' => 'Memperbarui data PIC kontak & koordinat GPS Toko Berkah Cellindo.',
                'ip_address' => '192.168.1.10 (LAN Kantor Pusat)',
                'user_agent' => 'Chrome 122.0 / Windows 11 Desktop',
                'old_values' => json_encode(['phone' => '081298765430', 'pic' => 'Ahmad']),
                'new_values' => json_encode(['phone' => '081298765432', 'pic' => 'Haji Ahmad Fauzi']),
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'user_id' => 1,
                'user_name' => 'Admin Operasional',
                'user_role' => 'Finance & Commercial Head',
                'module' => 'SECURITY',
                'action' => 'EXPORT_EXCEL',
                'severity' => 'INFO',
                'doc_number' => 'EXP/XLS/202611/001',
                'description' => 'Mengunduh rekapitulasi data omset, inventory, dan piutang periode berjalan ke format Excel (.xlsx).',
                'ip_address' => '192.168.1.10 (LAN Kantor Pusat)',
                'user_agent' => 'Chrome 122.0 / Windows 11 Desktop',
                'old_values' => null,
                'new_values' => json_encode(['export_type' => 'FULL_MONTHLY_REPORT', 'total_rows' => 450]),
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDays(2),
            ],
        ];

        DB::table('activity_logs')->insert($logs);
    }
}
