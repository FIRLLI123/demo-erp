<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CustomerCreditService;
use App\Services\OrderCutoffService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class MobileOrderController extends Controller
{
    private const MIN_SEARCH_CHARS = 4;

    /**
     * Helper terpusat untuk mencatat segala aktivitas sales ke tabel `sales_activities`
     * agar otomatis tampil pada Tab Notifikasi di aplikasi mobile.
     */
    public static function logSalesActivity(array $payload): void
    {
        if (!Schema::hasTable('sales_activities')) {
            return;
        }

        $now = now();
        DB::table('sales_activities')->insert([
            'user_id' => (int) ($payload['user_id'] ?? 0),
            'sales_id' => (int) ($payload['sales_id'] ?? 0),
            'tap_id' => isset($payload['tap_id']) ? (int) $payload['tap_id'] : null,
            'customer_id' => isset($payload['customer_id']) ? (int) $payload['customer_id'] : null,
            'activity_type' => (string) ($payload['activity_type'] ?? 'GENERAL'),
            'title' => mb_substr((string) ($payload['title'] ?? 'Aktivitas Sales'), 0, 180),
            'subtitle' => isset($payload['subtitle']) ? mb_substr((string) $payload['subtitle'], 0, 255) : null,
            'badge_text' => isset($payload['badge_text']) ? mb_substr((string) $payload['badge_text'], 0, 40) : null,
            'badge_tone' => (string) ($payload['badge_tone'] ?? 'maroon'),
            'reference_type' => $payload['reference_type'] ?? null,
            'reference_id' => isset($payload['reference_id']) ? (int) $payload['reference_id'] : null,
            'meta_json' => isset($payload['meta']) ? json_encode($payload['meta'], JSON_UNESCAPED_UNICODE) : null,
            'occurred_at' => $payload['occurred_at'] ?? $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * GET /api/mobile/order/init
     * Mengambil konfigurasi dinamis pencarian/check-in + status check-in aktif (jika belum checkout).
     */
    public function initOrderFlow(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'config' => [
                    'min_search_chars' => self::MIN_SEARCH_CHARS,
                    'strict_radius' => false,
                    'max_radius_meters' => null,
                    'today_pjp_day' => $this->todayIndonesianDay(),
                ],
                'active_checkin' => $this->getActiveCheckinPayload((int) $ctx['sales']->id),
                'print_config' => \App\Services\MobileSettingService::getPrintConfig(),
            ],
        ]);
    }

    /**
     * GET /api/mobile/customers/search?q=xxxx
     * Pencarian customer minimal 4 karakter berdasarkan tap_id sales.
     * Mencari ke Nama Toko, Kode Customer, Nomor RS (utama & multi-chip), dan Digipos ID.
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $keyword = trim((string) $request->query('q', ''));
        $pjpTodayOnly = filter_var($request->query('pjp_today', false), FILTER_VALIDATE_BOOLEAN);

        $todayDay = $this->todayIndonesianDay();
        $hasPjpTable = Schema::hasTable('customer_pjps');
        $hasRsTable = Schema::hasTable('customer_rs_numbers');

        if (!$pjpTodayOnly && mb_strlen($keyword) < 2) {
            return response()->json([
                'success' => true,
                'data' => [
                    'min_search_chars' => 2,
                    'today_day' => $todayDay,
                    'mode' => 'search',
                    'customers' => [],
                    'active_checkin' => $this->getActiveCheckinPayload((int) $sales->id),
                ],
            ]);
        }

        $pjpCustomerIds = [];
        if ($hasPjpTable) {
            $pjpCustomerIds = DB::table('customer_pjps')
                ->where('sales_id', $sales->id)
                ->where('day', $todayDay)
                ->pluck('customer_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $query = DB::table('customers')
            ->where('customers.tap_id', $sales->tap_id)
            ->where('customers.status', 'ACTIVE');

        if ($pjpTodayOnly) {
            if ($hasPjpTable) {
                $query->whereIn('customers.id', !empty($pjpCustomerIds) ? $pjpCustomerIds : [0]);
            } else {
                $query->where('customers.hari_pjp', 'like', '%' . $todayDay . '%');
            }
        }

        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where(function ($q) use ($like, $hasRsTable) {
                $q->where('customers.name', 'like', $like)
                  ->orWhere('customers.code', 'like', $like)
                  ->orWhere('customers.nomor_rs', 'like', $like)
                  ->orWhere('customers.digipos_id', 'like', $like);

                if ($hasRsTable) {
                    $q->orWhereExists(function ($sub) use ($like) {
                        $sub->select(DB::raw(1))
                            ->from('customer_rs_numbers')
                            ->whereColumn('customer_rs_numbers.customer_id', 'customers.id')
                            ->where('customer_rs_numbers.status', 'ACTIVE')
                            ->where('customer_rs_numbers.rs_number', 'like', $like);
                    });
                }
            });
        }

        $rows = $query
            ->select(
                'customers.id',
                'customers.code',
                'customers.name',
                'customers.customer_pic',
                'customers.phone',
                'customers.nomor_rs',
                'customers.digipos_id',
                'customers.hari_pjp',
                'customers.address',
                'customers.kecamatan_name',
                'customers.kota_name',
                'customers.credit_limit',
                'customers.latitude',
                'customers.longitude'
            )
            ->orderBy('customers.name')
            ->limit($pjpTodayOnly ? 100 : 40)
            ->get();

        $activeCheckin = $this->getActiveCheckinPayload((int) $sales->id);
        $activeCustomerId = $activeCheckin ? (int) $activeCheckin['customer_id'] : null;

        $pjpLookup = array_flip($pjpCustomerIds);

        $mapped = $rows->map(function ($c) use ($pjpLookup, $todayDay, $activeCustomerId) {
            $cid = (int) $c->id;
            $inPjpTable = isset($pjpLookup[$cid]);
            $inHariCol = !empty($c->hari_pjp) && str_contains(strtoupper((string) $c->hari_pjp), $todayDay);
            $isPjpToday = $inPjpTable || $inHariCol;

            return [
                'id' => $cid,
                'code' => (string) ($c->code ?? '-'),
                'name' => (string) ($c->name ?? '-'),
                'owner_name' => (string) ($c->customer_pic ?? ''),
                'phone' => (string) ($c->phone ?? ''),
                'nomor_rs' => (string) ($c->nomor_rs ?? ''),
                'digipos_id' => (string) ($c->digipos_id ?? ''),
                'address' => $this->composeShortAddress($c),
                'credit_limit' => (int) round((float) ($c->credit_limit ?? 0)),
                'is_pjp_today' => $isPjpToday,
                'is_checked_in_here' => $activeCustomerId === $cid,
                'latitude' => $c->latitude !== null ? (float) $c->latitude : null,
                'longitude' => $c->longitude !== null ? (float) $c->longitude : null,
            ];
        })->sortByDesc(fn ($item) => ($item['is_checked_in_here'] ? 2 : 0) + ($item['is_pjp_today'] ? 1 : 0))
          ->values()
          ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'min_search_chars' => self::MIN_SEARCH_CHARS,
                'customers' => $mapped,
                'active_checkin' => $activeCheckin,
            ],
        ]);
    }

    /**
     * GET /api/mobile/outlets
     * Daftar Outlet berpaginasi sesuai cakupan level jabatan:
     * - SALES : semua outlet pada PJP sales tersebut (bisa filter ALL / TODAY)
     * - SPV   : semua outlet aktif dalam 1 TAP
     * - BM    : semua outlet aktif dalam 1 TAP
     * - GM    : semua outlet aktif dalam 1 Cluster
     */
    public function outletList(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $salesLevel = strtoupper(trim((string) ($sales->sales_level ?? 'SALES')));
        $todayDay = $this->todayIndonesianDay();
        $hasPjpTable = Schema::hasTable('customer_pjps');
        $hasRsTable = Schema::hasTable('customer_rs_numbers');

        $tapRow = DB::table('taps')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->where('taps.id', $sales->tap_id)
            ->select(
                'taps.id as tap_id',
                'taps.name as tap_name',
                'taps.cluster_id as cluster_id',
                'clusters.name as cluster_name'
            )
            ->first();

        $tapName = (string) ($tapRow->tap_name ?? '-');
        $clusterId = $tapRow && $tapRow->cluster_id ? (int) $tapRow->cluster_id : null;
        $clusterName = (string) ($tapRow->cluster_name ?? '-');

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(10, (int) $request->query('per_page', 20)));
        $search = trim((string) $request->query('search', ''));
        $pjpFilter = strtoupper(trim((string) $request->query('pjp_filter', 'ALL')));
        if (!in_array($pjpFilter, ['ALL', 'TODAY'], true)) {
            $pjpFilter = 'ALL';
        }

        $query = DB::table('customers')
            ->leftJoin('taps', 'customers.tap_id', '=', 'taps.id')
            ->where('customers.status', 'ACTIVE');

        // Scope berdasarkan level jabatan
        if ($salesLevel === 'SALES') {
            $query->where('customers.tap_id', $sales->tap_id);
            $scopeLabel = '1 TAP: ' . $tapName;
            $scopeSummary = 'Menampilkan seluruh outlet aktif dalam 1 TAP (' . $tapName . ').';
        } elseif ($salesLevel === 'GM' && $clusterId) {
            $query->where('taps.cluster_id', $clusterId);
            $scopeLabel = '1 Cluster: ' . $clusterName;
            $scopeSummary = 'Menampilkan seluruh outlet aktif dalam 1 Cluster (' . $clusterName . ').';
        } elseif (in_array($salesLevel, ['SPV', 'BM'], true)) {
            $query->where('customers.tap_id', $sales->tap_id);
            $scopeLabel = '1 TAP: ' . $tapName;
            $scopeSummary = 'Menampilkan seluruh outlet aktif dalam 1 TAP (' . $tapName . ').';
        } else {
            $query->where('customers.tap_id', $sales->tap_id);
            $scopeLabel = '1 TAP: ' . $tapName;
            $scopeSummary = 'Menampilkan seluruh outlet aktif dalam 1 TAP (' . $tapName . ').';
        }

        // Filter pencarian (opsional, dipicu saat user tekan Cari / Enter)
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like, $hasRsTable) {
                $q->where('customers.name', 'like', $like)
                  ->orWhere('customers.code', 'like', $like)
                  ->orWhere('customers.nomor_rs', 'like', $like)
                  ->orWhere('customers.digipos_id', 'like', $like)
                  ->orWhere('customers.customer_pic', 'like', $like);

                if ($hasRsTable) {
                    $q->orWhereExists(function ($sub) use ($like) {
                        $sub->select(DB::raw(1))
                            ->from('customer_rs_numbers')
                            ->whereColumn('customer_rs_numbers.customer_id', 'customers.id')
                            ->where('customer_rs_numbers.status', 'ACTIVE')
                            ->where('customer_rs_numbers.rs_number', 'like', $like);
                    });
                }
            });
        }

        $total = (int) (clone $query)->count('customers.id');
        $lastPage = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $rows = (clone $query)
            ->select(
                'customers.id',
                'customers.code',
                'customers.name',
                'customers.customer_pic',
                'customers.phone',
                'customers.nomor_rs',
                'customers.digipos_id',
                'customers.hari_pjp',
                'customers.address',
                'customers.kecamatan_name',
                'customers.kota_name',
                'customers.credit_limit',
                'customers.latitude',
                'customers.longitude',
                'customers.tap_id',
                'taps.name as tap_name'
            )
            ->orderBy('customers.name')
            ->orderBy('customers.id')
            ->offset($offset)
            ->limit($perPage)
            ->get();

        // Ambil hari PJP per outlet untuk page ini (khusus SALES)
        $pjpDaysByCustomer = [];
        if ($salesLevel === 'SALES' && $hasPjpTable && $rows->isNotEmpty()) {
            $ids = $rows->pluck('id')->map(fn ($v) => (int) $v)->all();
            $pjpRows = DB::table('customer_pjps')
                ->where('sales_id', (int) $sales->id)
                ->whereIn('customer_id', $ids)
                ->select('customer_id', 'day')
                ->get();
            foreach ($pjpRows as $pr) {
                $cid = (int) $pr->customer_id;
                $dayStr = strtoupper(trim((string) $pr->day));
                if ($dayStr !== '') {
                    $pjpDaysByCustomer[$cid][] = $dayStr;
                }
            }
        }

        $activeCheckin = $salesLevel === 'SALES' ? $this->getActiveCheckinPayload((int) $sales->id) : null;
        $activeCustomerId = $activeCheckin ? (int) $activeCheckin['customer_id'] : null;

        $items = $rows->map(function ($c) use ($pjpDaysByCustomer, $todayDay, $activeCustomerId) {
            $cid = (int) $c->id;
            $days = array_values(array_unique($pjpDaysByCustomer[$cid] ?? []));
            $isPjpToday = in_array($todayDay, $days, true);
            if (!$isPjpToday && !empty($c->hari_pjp)) {
                $isPjpToday = str_contains(strtoupper((string) $c->hari_pjp), $todayDay);
            }

            return [
                'id' => $cid,
                'code' => (string) ($c->code ?? '-'),
                'name' => (string) ($c->name ?? '-'),
                'owner_name' => (string) ($c->customer_pic ?? ''),
                'phone' => (string) ($c->phone ?? ''),
                'nomor_rs' => (string) ($c->nomor_rs ?? ''),
                'digipos_id' => (string) ($c->digipos_id ?? ''),
                'address' => $this->composeShortAddress($c),
                'tap_id' => (int) ($c->tap_id ?? 0),
                'tap_name' => (string) ($c->tap_name ?? '-'),
                'credit_limit' => (int) round((float) ($c->credit_limit ?? 0)),
                'pjp_days' => $days,
                'is_pjp_today' => $isPjpToday,
                'is_checked_in_here' => $activeCustomerId === $cid,
                'latitude' => $c->latitude !== null ? (float) $c->latitude : null,
                'longitude' => $c->longitude !== null ? (float) $c->longitude : null,
            ];
        })->values()->all();

        $scopeRules = [
            [
                'level' => 'SALES',
                'title' => 'Sales',
                'description' => 'Melihat seluruh outlet aktif dalam 1 TAP Anda, bisa Check-in / Order, serta mengajukan outlet baru.',
            ],
            [
                'level' => 'SPV',
                'title' => 'SPV',
                'description' => 'Melihat seluruh outlet aktif dalam 1 TAP Anda (mode lihat saja).',
            ],
            [
                'level' => 'BM',
                'title' => 'BM',
                'description' => 'Melihat seluruh outlet aktif dalam 1 TAP Anda (mode lihat saja).',
            ],
            [
                'level' => 'GM',
                'title' => 'GM',
                'description' => 'Melihat seluruh outlet aktif dalam 1 Cluster Anda (mode lihat saja).',
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => $lastPage,
                    'has_more' => $page < $lastPage,
                ],
                'scope' => [
                    'sales_level' => $salesLevel,
                    'scope_label' => $scopeLabel,
                    'scope_summary' => $scopeSummary,
                    'tap_name' => $tapName,
                    'cluster_name' => $clusterName,
                    'rules' => $scopeRules,
                ],
                'can_transact' => $salesLevel === 'SALES',
                'today_day' => $todayDay,
                'active_checkin' => $activeCheckin,
            ],
        ]);
    }

    /**
     * GET /api/mobile/customers/{id}/dashboard
     * Mengambil data lengkap Dashboard Customer: profil toko (tanpa tipe retail/grosir),
     * sisa limit kredit, ringkasan piutang (AR), tren penjualan 6 bulan, 5 SO terakhir,
     * serta status check-in aktif sales.
     */
    public function customerDashboard(Request $request, int $id): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $salesLevel = strtoupper(trim((string) ($sales->sales_level ?? 'SALES')));

        $customerQuery = DB::table('customers')
            ->leftJoin('taps', 'customers.tap_id', '=', 'taps.id')
            ->where('customers.id', $id)
            ->where('customers.status', 'ACTIVE');

        if ($salesLevel === 'GM') {
            $salesClusterId = DB::table('taps')->where('id', $sales->tap_id)->value('cluster_id');
            if ($salesClusterId) {
                $customerQuery->where('taps.cluster_id', (int) $salesClusterId);
            } else {
                $customerQuery->where('customers.tap_id', $sales->tap_id);
            }
        } else {
            $customerQuery->where('customers.tap_id', $sales->tap_id);
        }

        $customer = $customerQuery
            ->select(
                'customers.*',
                'taps.name as tap_name',
                'taps.code as tap_code'
            )
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Data outlet tidak ditemukan atau berada di luar wilayah Anda.',
            ], 404);
        }

        $todayDay = $this->todayIndonesianDay();
        $isPjpToday = false;
        if (Schema::hasTable('customer_pjps')) {
            $isPjpToday = DB::table('customer_pjps')
                ->where('sales_id', $sales->id)
                ->where('customer_id', $customer->id)
                ->where('day', $todayDay)
                ->exists();
        }
        if (!$isPjpToday && !empty($customer->hari_pjp)) {
            $isPjpToday = str_contains(strtoupper((string) $customer->hari_pjp), $todayDay);
        }

        // Ambil daftar nomor RS aktif jika tabel customer_rs_numbers tersedia
        $rsNumbers = [];
        if (Schema::hasTable('customer_rs_numbers')) {
            $rsNumbers = DB::table('customer_rs_numbers')
                ->where('customer_id', $customer->id)
                ->where('status', 'ACTIVE')
                ->orderByDesc('is_primary')
                ->pluck('rs_number')
                ->filter()
                ->values()
                ->all();
        }
        if (empty($rsNumbers) && !empty($customer->nomor_rs)) {
            $rsNumbers = [(string) $customer->nomor_rs];
        }

        // 1. Ringkasan Piutang (AR) Customer
        $todayStr = Carbon::today()->toDateString();
        $allOpenAr = DB::table('accounts_receivable')
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'PAID')
            ->where('balance_amount', '>', 0)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $unpaidArTotal = (int) round((float) $allOpenAr->sum('balance_amount'));
        $unpaidArCount = $allOpenAr->count();
        $overdueCollection = $allOpenAr->filter(function ($ar) use ($todayStr) {
            return !empty($ar->due_date) && $ar->due_date < $todayStr;
        });
        $overdueCount = $overdueCollection->count();
        $overdueTotal = (int) round((float) $overdueCollection->sum('balance_amount'));

        $creditLimit = (int) round((float) ($customer->credit_limit ?? 0));
        $remainingCredit = max(0, $creditLimit - $unpaidArTotal);

        $openInvoices = $allOpenAr->take(5)->map(function ($ar) use ($todayStr) {
            $isOverdue = !empty($ar->due_date) && $ar->due_date < $todayStr;
            return [
                'id' => (int) $ar->id,
                'doc_number' => (string) $ar->doc_number,
                'invoice_date' => $ar->invoice_date ? Carbon::parse($ar->invoice_date)->format('d M Y') : '-',
                'due_date' => $ar->due_date ? Carbon::parse($ar->due_date)->format('d M Y') : '-',
                'total_amount' => (int) round((float) $ar->total_amount),
                'paid_amount' => (int) round((float) $ar->paid_amount),
                'balance_amount' => (int) round((float) $ar->balance_amount),
                'status' => (string) $ar->status,
                'is_overdue' => $isOverdue,
            ];
        })->values()->all();

        // 2. Ringkasan Penjualan (SO) & Tren 6 Bulan Terakhir
        $validStatuses = ['APPROVED', 'DELIVERED', 'COMPLETED', 'PENDING_APPROVAL'];
        $soBase = DB::table('sales_orders')
            ->where('customer_id', $customer->id)
            ->whereIn('status', $validStatuses);

        $totalSoCount = (int) (clone $soBase)->count();
        $totalOmzet = (int) round((float) (clone $soBase)->sum('grand_total'));

        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $thisMonthOmzet = (int) round((float) (clone $soBase)
            ->where('order_date', '>=', $startOfMonth)
            ->sum('grand_total'));

        $totalPcs = (int) DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.customer_id', $customer->id)
            ->whereIn('sales_orders.status', $validStatuses)
            ->sum('sales_order_items.quantity');

        $lastSoRow = (clone $soBase)->orderByDesc('order_date')->orderByDesc('id')->first();
        $lastOrderDate = $lastSoRow && $lastSoRow->order_date
            ? Carbon::parse($lastSoRow->order_date)->format('d M Y')
            : 'Belum pernah order';

        // Grafik Penjualan 6 Bulan Terakhir
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $sixMonthsStart = Carbon::now()->startOfMonth()->subMonths(5);
        $monthlyRaw = (clone $soBase)
            ->where('order_date', '>=', $sixMonthsStart->toDateString())
            ->select(
                DB::raw("DATE_FORMAT(order_date, '%Y-%m') as ym"),
                DB::raw('SUM(grand_total) as total_omzet'),
                DB::raw('COUNT(*) as order_count')
            )
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $chartLabels = [];
        $chartValues = [];
        $chartCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $mDate = Carbon::now()->startOfMonth()->subMonths($i);
            $ymKey = $mDate->format('Y-m');
            $row = $monthlyRaw->get($ymKey);
            $chartLabels[] = $monthNames[(int) $mDate->month];
            $chartValues[] = $row ? (int) round((float) $row->total_omzet) : 0;
            $chartCounts[] = $row ? (int) $row->order_count : 0;
        }

        // 5 Riwayat Sales Order Terakhir
        $recentOrders = DB::table('sales_orders')
            ->where('customer_id', $customer->id)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function ($so) {
                $qty = (int) DB::table('sales_order_items')
                    ->where('sales_order_id', $so->id)
                    ->sum('quantity');

                return [
                    'id' => (int) $so->id,
                    'doc_number' => (string) $so->doc_number,
                    'order_date' => $so->order_date ? Carbon::parse($so->order_date)->format('d M Y') : '-',
                    'grand_total' => (int) round((float) $so->grand_total),
                    'total_qty' => $qty,
                    'status' => (string) $so->status,
                ];
            })
            ->values()
            ->all();

        // Total kunjungan check-in ke toko ini oleh sales
        $visitCount = Schema::hasTable('sales_checkins')
            ? (int) DB::table('sales_checkins')
                ->where('sales_id', $sales->id)
                ->where('customer_id', $customer->id)
                ->count()
            : 0;

        // Data Struk Gabungan Outlet HARI INI (Barang Fisik + Deposit LA/Finpay)
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $todayDateLabel = Carbon::now('Asia/Jakarta')->format('d M Y');
        $todayPhysicalOrders = DB::table('sales_orders')
            ->where('customer_id', $customer->id)
            ->whereDate('order_date', $todayStr)
            ->whereIn('status', $validStatuses)
            ->orderBy('id')
            ->get();

        $todaySoIds = $todayPhysicalOrders->pluck('id')->all();
        $todaySoDocMap = $todayPhysicalOrders->pluck('doc_number', 'id')->all();
        $todayPhysicalItems = [];
        $todayPhysicalTotal = 0;

        if (!empty($todaySoIds)) {
            $soItemsRows = DB::table('sales_order_items')
                ->join('products', 'sales_order_items.product_id', '=', 'products.id')
                ->whereIn('sales_order_items.sales_order_id', $todaySoIds)
                ->select(
                    'sales_order_items.sales_order_id',
                    'sales_order_items.product_id',
                    'sales_order_items.quantity',
                    'sales_order_items.unit_price',
                    'sales_order_items.subtotal',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom'
                )
                ->orderBy('sales_order_items.sales_order_id')
                ->orderBy('sales_order_items.id')
                ->get();

            foreach ($soItemsRows as $it) {
                $qty = (int) $it->quantity;
                $unitPrice = (int) round((float) $it->unit_price);
                $sub = (int) round((float) ($it->subtotal ?? ($qty * $unitPrice)));
                $todayPhysicalTotal += $sub;
                $todayPhysicalItems[] = [
                    'so_number' => (string) ($todaySoDocMap[$it->sales_order_id] ?? '-'),
                    'sku' => (string) ($it->sku ?? '-'),
                    'name' => (string) ($it->product_name ?? '-'),
                    'uom' => (string) ($it->uom ?: 'PCS'),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $sub,
                ];
            }
        }

        $todayDeposits = [];
        $todayDepositTotal = 0;
        $recentDeposits = [];
        if (Schema::hasTable('deposits')) {
            $todayDepRows = DB::table('deposits')
                ->where('customer_id', $customer->id)
                ->whereDate('deposit_date', $todayStr)
                ->where('status', '!=', 'VOID')
                ->orderBy('id')
                ->get();

            foreach ($todayDepRows as $dep) {
                $amt = (int) round((float) ($dep->amount ?? 0));
                $todayDepositTotal += $amt;
                $depTypeStr = strtoupper(trim((string) ($dep->deposit_type ?? 'LA')));
                $fpSub = !empty($dep->finpay_subtype) ? strtoupper(trim((string) $dep->finpay_subtype)) : null;
                if (!$fpSub && $depTypeStr === 'FINPAY') {
                    $docU = strtoupper((string) ($dep->doc_number ?? ''));
                    if (str_starts_with($docU, 'DFPREG/')) $fpSub = 'REG';
                    elseif (str_starts_with($docU, 'DFPST/')) $fpSub = 'ST';
                }
                $todayDeposits[] = [
                    'id' => (int) $dep->id,
                    'doc_number' => (string) ($dep->doc_number ?? '-'),
                    'deposit_type' => $depTypeStr,
                    'finpay_subtype' => $fpSub,
                    'deposit_type_label' => ($depTypeStr === 'FINPAY' && $fpSub) ? "FINPAY {$fpSub}" : $depTypeStr,
                    'amount' => $amt,
                    'nomor_rs' => (string) ($dep->nomor_rs ?? ''),
                    'digipos_id' => (string) ($dep->digipos_id ?? ''),
                    'time' => !empty($dep->created_at) ? Carbon::parse($dep->created_at)->timezone('Asia/Jakarta')->format('H:i') : '',
                ];
            }

            $recentDeposits = DB::table('deposits')
                ->where('customer_id', $customer->id)
                ->where('status', '!=', 'VOID')
                ->orderByDesc('deposit_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(function ($dep) {
                    $depTypeStr = strtoupper(trim((string) ($dep->deposit_type ?? 'LA')));
                    $fpSub = !empty($dep->finpay_subtype) ? strtoupper(trim((string) $dep->finpay_subtype)) : null;
                    if (!$fpSub && $depTypeStr === 'FINPAY') {
                        $docU = strtoupper((string) ($dep->doc_number ?? ''));
                        if (str_starts_with($docU, 'DFPREG/')) $fpSub = 'REG';
                        elseif (str_starts_with($docU, 'DFPST/')) $fpSub = 'ST';
                    }
                    return [
                        'id' => (int) $dep->id,
                        'doc_number' => (string) ($dep->doc_number ?? '-'),
                        'deposit_type' => $depTypeStr,
                        'finpay_subtype' => $fpSub,
                        'deposit_type_label' => ($depTypeStr === 'FINPAY' && $fpSub) ? "FINPAY {$fpSub}" : $depTypeStr,
                        'deposit_date' => !empty($dep->deposit_date) ? Carbon::parse($dep->deposit_date)->format('d M Y') : '-',
                        'deposit_date_raw' => !empty($dep->deposit_date) ? Carbon::parse($dep->deposit_date)->toDateString() : '',
                        'amount' => (int) round((float) ($dep->amount ?? 0)),
                        'nomor_rs' => (string) ($dep->nomor_rs ?? ''),
                        'digipos_id' => (string) ($dep->digipos_id ?? ''),
                        'status' => (string) ($dep->status ?? 'CONFIRMED'),
                    ];
                })
                ->values()
                ->all();
        }

        $salesTapName = (string) (DB::table('taps')->where('id', $sales->tap_id)->value('name') ?? ($customer->tap_name ?? '-'));
        $todayOutletReceipt = [
            'date_raw' => $todayStr,
            'date_label' => $todayDateLabel,
            'customer_id' => (int) $customer->id,
            'customer_name' => (string) ($customer->name ?? '-'),
            'customer_code' => (string) ($customer->code ?? '-'),
            'customer_address' => $this->composeFullAddress($customer),
            'sales_name' => (string) ($sales->name ?? '-'),
            'sales_code' => (string) ($sales->code ?? '-'),
            'tap_name' => $salesTapName,
            'physical_total' => $todayPhysicalTotal,
            'deposit_total' => $todayDepositTotal,
            'grand_total' => $todayPhysicalTotal + $todayDepositTotal,
            'has_transactions' => (!empty($todayPhysicalItems) || !empty($todayDeposits)),
            'physical_items' => $todayPhysicalItems,
            'deposits' => $todayDeposits,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => [
                    'id' => (int) $customer->id,
                    'code' => (string) ($customer->code ?? '-'),
                    'name' => (string) ($customer->name ?? '-'),
                    'owner_name' => (string) ($customer->customer_pic ?? '-'),
                    'phone' => (string) ($customer->phone ?? '-'),
                    'nomor_rs' => !empty($rsNumbers) ? implode(', ', $rsNumbers) : '-',
                    'digipos_id' => (string) ($customer->digipos_id ?: '-'),
                    'hari_pjp' => (string) ($customer->hari_pjp ?: '-'),
                    'is_pjp_today' => $isPjpToday,
                    'tap_name' => (string) ($customer->tap_name ?? '-'),
                    'address' => $this->composeFullAddress($customer),
                    'latitude' => $customer->latitude !== null ? (float) $customer->latitude : null,
                    'longitude' => $customer->longitude !== null ? (float) $customer->longitude : null,
                    'credit_limit' => $creditLimit,
                    'remaining_credit_limit' => $remainingCredit,
                    'visit_count' => $visitCount,
                ],
                'sales_summary' => [
                    'total_so_count' => $totalSoCount,
                    'total_omzet' => $totalOmzet,
                    'this_month_omzet' => $thisMonthOmzet,
                    'total_pcs' => $totalPcs,
                    'last_order_date' => $lastOrderDate,
                    'chart_labels' => $chartLabels,
                    'chart_values' => $chartValues,
                    'chart_counts' => $chartCounts,
                ],
                'ar_summary' => [
                    'unpaid_total' => $unpaidArTotal,
                    'unpaid_count' => $unpaidArCount,
                    'overdue_count' => $overdueCount,
                    'overdue_total' => $overdueTotal,
                    'open_invoices' => $openInvoices,
                ],
                'recent_orders' => $recentOrders,
                'recent_deposits' => $recentDeposits,
                'today_outlet_receipt' => $todayOutletReceipt,
                'active_checkin' => $salesLevel === 'SALES' ? $this->getActiveCheckinPayload((int) $sales->id) : null,
                'can_transact' => $salesLevel === 'SALES',
                'sales_level' => $salesLevel,
            ],
        ]);
    }

    /**
     * POST /api/mobile/checkins/check-in
     * Mencatat check-in kunjungan sales ke outlet beserta koordinat GPS real.
     * Wajib checkout dulu apabila sales masih berstatus CHECKED_IN di outlet lain.
     */
    public function checkIn(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'order_channel' => 'nullable|string|max:30',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'is_mock_location' => 'nullable|boolean',
            'device_info' => 'nullable|string|max:180',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];
        $customerId = (int) $request->input('customer_id');

        $customer = DB::table('customers')
            ->where('id', $customerId)
            ->where('tap_id', $sales->tap_id)
            ->where('status', 'ACTIVE')
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet tidak ditemukan atau di luar wilayah TAP Anda.',
            ], 404);
        }

        // Cek apakah sales masih punya check-in aktif yang belum di-checkout
        $activeCheckin = $this->getActiveCheckinPayload((int) $sales->id);
        if ($activeCheckin) {
            if ((int) $activeCheckin['customer_id'] === $customerId) {
                // Sudah check-in di toko yang sama -> langsung kembalikan sesi aktif agar lanjut ke SO
                return response()->json([
                    'success' => true,
                    'already_checked_in' => true,
                    'message' => "Melanjutkan kunjungan aktif di {$customer->name}.",
                    'data' => [
                        'checkin' => $activeCheckin,
                    ],
                ]);
            }

            // Masih ter-checkin di outlet sebelumnya -> wajib checkout terlebih dahulu!
            $prevOutletName = $activeCheckin['customer_name'] ?? 'Outlet Sebelumnya';
            return response()->json([
                'success' => false,
                'code' => 'ACTIVE_CHECKIN_EXISTS',
                'message' => "Kamu harus checkout dulu di outlet sebelumnya ({$prevOutletName}).",
                'data' => [
                    'active_checkin' => $activeCheckin,
                ],
            ], 409);
        }

        $lat = $request->input('latitude') !== null ? (float) $request->input('latitude') : null;
        $lng = $request->input('longitude') !== null ? (float) $request->input('longitude') : null;
        $acc = $request->input('accuracy') !== null ? (float) $request->input('accuracy') : null;
        $isMock = (bool) $request->boolean('is_mock_location', false);
        $channel = strtoupper(trim((string) $request->input('order_channel', 'FISIK'))) ?: 'FISIK';
        $deviceInfo = trim((string) ($request->input('device_info') ?: $request->userAgent() ?: 'Velo Force Android'));
        $notes = $request->input('notes') ? trim((string) $request->input('notes')) : null;

        // Hitung jarak ke koordinat master toko untuk keperluan tracking (tidak memblokir check-in)
        $distanceMeters = null;
        if ($lat !== null && $lng !== null && $customer->latitude !== null && $customer->longitude !== null) {
            $distanceMeters = round($this->haversineMeters(
                $lat,
                $lng,
                (float) $customer->latitude,
                (float) $customer->longitude
            ), 2);
        }

        $now = now();

        $checkinId = DB::table('sales_checkins')->insertGetId(\App\Services\AuditStamp::onCreateTx('sales_checkins', [
            'user_id' => $user->id,
            'sales_id' => $sales->id,
            'tap_id' => $sales->tap_id,
            'customer_id' => $customer->id,
            'order_channel' => mb_substr($channel, 0, 30),
            'status' => 'CHECKED_IN',
            'checkin_at' => $now,
            'checkout_at' => null,
            'checkin_lat' => $lat,
            'checkin_lng' => $lng,
            'checkin_accuracy' => $acc,
            'distance_meters' => $distanceMeters,
            'is_mock_location' => $isMock,
            'device_info' => mb_substr($deviceInfo, 0, 180),
            'notes' => $notes,
            'created_at' => $now,
            'updated_at' => $now,
        ], $user));

        $coordInfo = ($lat !== null && $lng !== null)
            ? sprintf('GPS %.5f, %.5f', $lat, $lng)
            : 'Tanpa koordinat GPS';

        self::logSalesActivity([
            'user_id' => $user->id,
            'sales_id' => $sales->id,
            'tap_id' => $sales->tap_id,
            'customer_id' => $customer->id,
            'activity_type' => 'CHECK_IN',
            'title' => "Check-in di {$customer->name}",
            'subtitle' => "Order {$channel} • {$customer->code} • {$coordInfo}",
            'badge_text' => 'Check-in',
            'badge_tone' => 'success',
            'reference_type' => 'SALES_CHECKIN',
            'reference_id' => $checkinId,
            'meta' => [
                'customer_code' => $customer->code,
                'customer_name' => $customer->name,
                'order_channel' => $channel,
                'latitude' => $lat,
                'longitude' => $lng,
                'distance_meters' => $distanceMeters,
            ],
            'occurred_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'already_checked_in' => false,
            'message' => "Check-in di {$customer->name} berhasil!",
            'data' => [
                'checkin' => $this->getActiveCheckinPayload((int) $sales->id),
            ],
        ]);
    }

    /**
     * POST /api/mobile/checkins/checkout
     * Melakukan checkout dari outlet tempat sales sedang aktif check-in.
     */
    public function checkOut(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];
        $checkinId = $request->input('checkin_id') ? (int) $request->input('checkin_id') : null;

        $query = DB::table('sales_checkins')
            ->where('sales_id', $sales->id)
            ->where('status', 'CHECKED_IN')
            ->whereNull('checkout_at');

        if ($checkinId) {
            $query->where('id', $checkinId);
        }

        $openRow = $query->orderByDesc('id')->first();
        if (!$openRow) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada sesi check-in aktif yang perlu di-checkout.',
            ], 404);
        }

        $customer = DB::table('customers')->where('id', $openRow->customer_id)->first();
        $customerName = $customer ? $customer->name : 'Outlet';
        $customerCode = $customer ? $customer->code : '-';

        $lat = $request->input('latitude') !== null ? (float) $request->input('latitude') : null;
        $lng = $request->input('longitude') !== null ? (float) $request->input('longitude') : null;
        $acc = $request->input('accuracy') !== null ? (float) $request->input('accuracy') : null;

        $now = now();
        $checkinTime = $openRow->checkin_at ? Carbon::parse($openRow->checkin_at) : $now;
        $durationMinutes = max(1, (int) round($checkinTime->diffInSeconds($now) / 60));
        $durationLabel = $durationMinutes >= 60
            ? floor($durationMinutes / 60) . ' jam ' . ($durationMinutes % 60) . ' mnt'
            : $durationMinutes . ' menit';

        DB::table('sales_checkins')
            ->where('id', $openRow->id)
            ->update(\App\Services\AuditStamp::onUpdateTx('sales_checkins', [
                'status' => 'CHECKED_OUT',
                'checkout_at' => $now,
                'checkout_lat' => $lat,
                'checkout_lng' => $lng,
                'checkout_accuracy' => $acc,
                'updated_at' => $now,
            ], $user));

        self::logSalesActivity([
            'user_id' => $user->id,
            'sales_id' => $sales->id,
            'tap_id' => $sales->tap_id,
            'customer_id' => $openRow->customer_id,
            'activity_type' => 'CHECK_OUT',
            'title' => "Checkout dari {$customerName}",
            'subtitle' => "Kunjungan selesai • {$customerCode} • Durasi {$durationLabel}",
            'badge_text' => 'Checkout',
            'badge_tone' => 'ink',
            'reference_type' => 'SALES_CHECKIN',
            'reference_id' => $openRow->id,
            'meta' => [
                'customer_code' => $customerCode,
                'customer_name' => $customerName,
                'duration_minutes' => $durationMinutes,
                'latitude' => $lat,
                'longitude' => $lng,
            ],
            'occurred_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berhasil checkout dari {$customerName}.",
            'data' => [
                'checked_out_id' => (int) $openRow->id,
                'customer_name' => $customerName,
                'active_checkin' => $this->getActiveCheckinPayload((int) $sales->id),
            ],
        ]);
    }

    /**
     * GET /api/mobile/activities?filter=today|yesterday|7days
     * Mengambil log aktivitas sales untuk Tab Notifikasi (maksimal 7 hari terakhir).
     */
    public function activities(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $filter = strtolower(trim((string) $request->query('filter', 'today')));
        if (!in_array($filter, ['today', 'yesterday', '7days'], true)) {
            $filter = 'today';
        }

        if (!Schema::hasTable('sales_activities')) {
            return response()->json([
                'success' => true,
                'data' => [
                    'filter' => $filter,
                    'counts' => ['today' => 0, 'yesterday' => 0, '7days' => 0],
                    'activities' => [],
                ],
            ]);
        }

        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();
        $yesterdayStart = Carbon::yesterday()->startOfDay();
        $yesterdayEnd = Carbon::yesterday()->endOfDay();
        $sevenDaysStart = Carbon::today()->subDays(6)->startOfDay();

        $baseSalesQuery = DB::table('sales_activities')
            ->where('sales_id', $sales->id);

        $todayCount = (int) (clone $baseSalesQuery)
            ->whereBetween('occurred_at', [$todayStart, $todayEnd])
            ->count();
        $yesterdayCount = (int) (clone $baseSalesQuery)
            ->whereBetween('occurred_at', [$yesterdayStart, $yesterdayEnd])
            ->count();
        $sevenDaysCount = (int) (clone $baseSalesQuery)
            ->whereBetween('occurred_at', [$sevenDaysStart, $todayEnd])
            ->count();

        $listQuery = clone $baseSalesQuery;
        if ($filter === 'today') {
            $listQuery->whereBetween('occurred_at', [$todayStart, $todayEnd]);
        } elseif ($filter === 'yesterday') {
            $listQuery->whereBetween('occurred_at', [$yesterdayStart, $yesterdayEnd]);
        } else {
            $listQuery->whereBetween('occurred_at', [$sevenDaysStart, $todayEnd]);
        }

        $items = $listQuery
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function ($row) use ($todayStart, $yesterdayStart) {
                $dt = Carbon::parse($row->occurred_at);
                if ($dt->gte($todayStart)) {
                    $timeLabel = 'Hari ini, ' . $dt->format('H.i');
                } elseif ($dt->gte($yesterdayStart)) {
                    $timeLabel = 'Kemarin, ' . $dt->format('H.i');
                } else {
                    $months = [
                        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
                    ];
                    $timeLabel = $dt->format('d') . ' ' . $months[(int) $dt->month] . ', ' . $dt->format('H.i');
                }

                $metaArr = !empty($row->meta_json) ? (json_decode((string) $row->meta_json, true) ?: []) : [];
                $isClickable = !empty($metaArr['clickable']);
                $targetScreen = isset($metaArr['target']) ? (string) $metaArr['target'] : null;

                return [
                    'id' => (int) $row->id,
                    'activity_type' => (string) $row->activity_type,
                    'customer_id' => $row->customer_id !== null ? (int) $row->customer_id : null,
                    'title' => (string) $row->title,
                    'subtitle' => (string) ($row->subtitle ?? ''),
                    'time_label' => $timeLabel,
                    'badge_text' => (string) ($row->badge_text ?: $row->activity_type),
                    'badge_tone' => (string) ($row->badge_tone ?: 'maroon'),
                    'reference_type' => $row->reference_type ? (string) $row->reference_type : null,
                    'reference_id' => $row->reference_id !== null ? (int) $row->reference_id : null,
                    'clickable' => $isClickable,
                    'target' => $targetScreen,
                    'occurred_at' => $dt->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        $spvPendingStockRequests = Schema::hasTable('stock_requests')
            ? (int) DB::table('stock_requests')
                ->where('supervisor_id', $sales->id)
                ->whereIn('status', ['PENDING_SPV', 'RESUBMITTED'])
                ->count()
            : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => $filter,
                'counts' => [
                    'today' => $todayCount,
                    'yesterday' => $yesterdayCount,
                    '7days' => $sevenDaysCount,
                ],
                'spv_pending_stock_requests' => $spvPendingStockRequests,
                'activities' => $items,
            ],
        ]);
    }

    /**
     * GET /api/mobile/orders/catalog?customer_id=123
     * Mengambil daftar produk yang tersedia di gudang kanvas milik sales yang login,
     * harga master wilayah (terkunci), daftar Program Event aktif (/master/programs),
     * status jam cutoff cluster, serta sisa limit kredit toko.
     */
    public function orderCatalog(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $customerId = (int) $request->query('customer_id', 0);

        $customer = DB::table('customers')
            ->where('id', $customerId)
            ->where('tap_id', $sales->tap_id)
            ->where('status', 'ACTIVE')
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Data outlet tidak valid atau berada di luar wilayah TAP Anda.',
            ], 404);
        }

        $warehouse = $this->resolveSalesWarehouse((int) $sales->id);
        if (!$warehouse) {
            return response()->json([
                'success' => false,
                'message' => 'Gudang kanvas untuk akun Sales Anda belum terdaftar atau sedang non-aktif.',
            ], 422);
        }

        $territory = $this->resolveTerritoryIds((int) $sales->tap_id);
        $cutoff = OrderCutoffService::checkByCustomerId((int) $customer->id);
        $credit = CustomerCreditService::getCreditSummary((int) $customer->id);
        $todayStr = Carbon::today()->toDateString();

        // Ambil master tipe produk aktif dari /master/products (product_categories)
        $masterCategories = Schema::hasTable('product_categories')
            ? DB::table('product_categories')
                ->where('status', 'ACTIVE')
                ->orderBy('id')
                ->get()
            : collect();

        // Ambil semua stok (> 0) dari gudang milik sales yang login (termasuk yang expired agar tampil di tab Expired)
        $stockRows = DB::table('stock_balances')
            ->join('products', 'stock_balances.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->where('stock_balances.warehouse_id', $warehouse->id)
            ->where('stock_balances.quantity', '>', 0)
            ->where('products.status', 'ACTIVE')
            ->select(
                'products.id',
                'products.sku',
                'products.name',
                'products.denom',
                'products.type as raw_type',
                'products.category_id',
                'products.uom',
                'products.expired_date',
                'products.selling_price as default_selling_price',
                'product_categories.code as category_code',
                'product_categories.name as category_name',
                'stock_balances.quantity as available_qty'
            )
            ->orderBy('products.name')
            ->get();

        $allActivePrices = Schema::hasTable('product_prices')
            ? DB::table('product_prices')->where('status', 'ACTIVE')->get()
            : collect();

        $productTypesMap = [];
        foreach ($masterCategories as $idx => $catRow) {
            $tInfo = $this->resolveDynamicProductType(
                (int) $catRow->id,
                (string) ($catRow->code ?? ''),
                (string) ($catRow->name ?? ''),
                ''
            );
            $productTypesMap[$tInfo['key']] = [
                'key' => $tInfo['key'],
                'label' => $tInfo['label'],
                'order' => $idx + 1,
            ];
        }

        $normalPriceByProduct = [];
        $productsPayload = $stockRows->map(function ($p) use ($allActivePrices, $territory, $todayStr, &$normalPriceByProduct, &$productTypesMap) {
            $pid = (int) $p->id;
            $normalPrice = $this->resolveMasterUnitPrice(
                $pid,
                (float) $p->default_selling_price,
                $allActivePrices,
                $territory
            );
            $normalPriceByProduct[$pid] = $normalPrice;

            $typeInfo = $this->resolveDynamicProductType(
                $p->category_id !== null ? (int) $p->category_id : null,
                (string) ($p->category_code ?? ''),
                (string) ($p->category_name ?? ''),
                (string) ($p->raw_type ?? '')
            );

            if (!isset($productTypesMap[$typeInfo['key']])) {
                $productTypesMap[$typeInfo['key']] = [
                    'key' => $typeInfo['key'],
                    'label' => $typeInfo['label'],
                    'order' => count($productTypesMap) + 100,
                ];
            }

            $isExpired = !empty($p->expired_date) && $p->expired_date < $todayStr;

            return [
                'id' => $pid,
                'sku' => (string) ($p->sku ?? '-'),
                'name' => (string) ($p->name ?? '-'),
                'denom' => (string) ($p->denom ?? ''),
                'uom' => (string) ($p->uom ?: 'PCS'),
                'type_key' => $typeInfo['key'],
                'type_label' => $typeInfo['label'],
                'type_order' => $productTypesMap[$typeInfo['key']]['order'] ?? $typeInfo['order'],
                'available_qty' => (int) $p->available_qty,
                'normal_price' => (int) round($normalPrice),
                'is_expired' => $isExpired,
                'expired_date' => $p->expired_date ? (string) $p->expired_date : null,
            ];
        })->sortBy([
            ['is_expired', 'asc'],
            ['type_order', 'asc'],
            ['name', 'asc'],
        ])->values()->all();

        $productTypesPayload = collect($productTypesMap)
            ->sortBy('order')
            ->values()
            ->all();

        // Ambil Program Event aktif yang sesuai wilayah sales & berlaku hari ini
        $programsPayload = $this->getApplicableProgramsPayload($territory, $todayStr, $normalPriceByProduct);

        // Ambil Master Deskripsi SO aktif sesuai cluster sales
        $soDescriptionsPayload = [];
        $clusterId = $territory['cluster_id'] ?? null;
        if (Schema::hasTable('so_descriptions') && $clusterId) {
            $soDescriptionsPayload = DB::table('so_descriptions')
                ->where('cluster_id', (int) $clusterId)
                ->where('status', 'ACTIVE')
                ->orderBy('name')
                ->get()
                ->map(fn ($d) => [
                    'id' => (int) $d->id,
                    'cluster_id' => (int) $d->cluster_id,
                    'code' => (string) ($d->code ?? ''),
                    'name' => (string) ($d->name ?? ''),
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'warehouse' => [
                    'id' => (int) $warehouse->id,
                    'code' => (string) ($warehouse->code ?? '-'),
                    'name' => (string) ($warehouse->name ?? '-'),
                ],
                'cutoff' => [
                    'is_open' => (bool) ($cutoff['is_open'] ?? true),
                    'status' => (string) ($cutoff['status'] ?? 'OPEN'),
                    'reason' => (string) ($cutoff['reason'] ?? ''),
                    'close_time' => (string) ($cutoff['close_time'] ?? '17:00'),
                ],
                'credit' => [
                    'credit_limit' => (int) round((float) ($credit['credit_limit'] ?? 0)),
                    'used_limit' => (int) round((float) ($credit['used_limit'] ?? 0)),
                    'remaining_limit' => (int) round((float) ($credit['remaining_limit'] ?? 0)),
                    'is_eligible' => (bool) ($credit['is_eligible'] ?? false),
                    'reason' => (string) ($credit['reason'] ?? ''),
                ],
                'product_types' => $productTypesPayload,
                'products' => $productsPayload,
                'programs' => $programsPayload,
                'so_descriptions' => $soDescriptionsPayload,
            ],
        ]);
    }

    /**
     * POST /api/mobile/orders/submit
     * Memvalidasi ulang seluruh syarat bisnis (jam cutoff, sesi check-in, stok gudang sales,
     * harga master/program terkunci, sisa plafon kredit toko), lalu menerbitkan rantai dokumen
     * SO -> GD -> AR secara atomik dan memotong saldo stok gudang sales.
     */
    public function submitOrder(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'checkin_id' => 'nullable|integer',
            'program_id' => 'nullable|integer',
            'so_description_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ], [
            'items.required' => 'Keranjang item SO masih kosong.',
            'items.min' => 'Pilih minimal 1 item untuk diproses.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];
        $customerId = (int) $request->input('customer_id');
        $programId = $request->input('program_id') ? (int) $request->input('program_id') : null;
        $soDescriptionId = $request->input('so_description_id') ? (int) $request->input('so_description_id') : null;
        $rawNotes = trim((string) $request->input('notes', ''));

        // Validasi WAJIB Deskripsi SO per Cluster jika master so_descriptions sudah ada
        if (Schema::hasTable('so_descriptions') && Schema::hasColumn('sales_orders', 'so_description_id')) {
            if (!$soDescriptionId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Deskripsi SO wajib dipilih sebelum mengirim pesanan.',
                ], 422);
            }
            $salesClusterId = $sales->tap_id
                ? DB::table('taps')->where('id', $sales->tap_id)->value('cluster_id')
                : null;
            $soDescRow = DB::table('so_descriptions')
                ->where('id', $soDescriptionId)
                ->where('status', 'ACTIVE')
                ->first();
            if (!$soDescRow) {
                return response()->json([
                    'success' => false,
                    'message' => 'Deskripsi SO yang dipilih tidak valid atau sudah non-aktif.',
                ], 422);
            }
            if ($salesClusterId && (int) $soDescRow->cluster_id !== (int) $salesClusterId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Deskripsi SO tidak sesuai dengan wilayah Cluster Anda.',
                ], 422);
            }
        }

        $customer = DB::table('customers')
            ->where('id', $customerId)
            ->where('tap_id', $sales->tap_id)
            ->where('status', 'ACTIVE')
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet tidak ditemukan atau berada di luar wilayah TAP Anda.',
            ], 404);
        }

        // 1. Validasi Cutoff SO Cluster
        $cutoffCheck = OrderCutoffService::checkByCustomerId($customerId);
        if (empty($cutoffCheck['is_open'])) {
            return response()->json([
                'success' => false,
                'message' => 'Pemesanan Ditolak: ' . ($cutoffCheck['reason'] ?? 'Jam operasional SO telah ditutup.'),
            ], 422);
        }

        // 2. Validasi Check-in Aktif di Toko Tersebut
        $activeCheckin = DB::table('sales_checkins')
            ->where('sales_id', $sales->id)
            ->where('customer_id', $customerId)
            ->where('status', 'CHECKED_IN')
            ->whereNull('checkout_at')
            ->orderByDesc('id')
            ->first();

        if (!$activeCheckin) {
            return response()->json([
                'success' => false,
                'message' => "Sesi check-in aktif untuk {$customer->name} tidak ditemukan. Silakan check-in terlebih dahulu.",
            ], 422);
        }

        // 3. Validasi Gudang Kanvas Milik Sales Login
        $warehouse = $this->resolveSalesWarehouse((int) $sales->id);
        if (!$warehouse) {
            return response()->json([
                'success' => false,
                'message' => 'Gudang kanvas untuk akun Sales Anda tidak ditemukan atau sedang non-aktif.',
            ], 422);
        }

        $territory = $this->resolveTerritoryIds((int) $sales->tap_id);
        $todayStr = Carbon::today()->toDateString();

        // 4. Validasi Program Event (jika dipilih)
        $selectedProgram = null;
        $programItemsByProduct = collect();
        if ($programId) {
            $selectedProgram = $this->findValidProgramById($programId, $territory, $todayStr);
            if (!$selectedProgram) {
                return response()->json([
                    'success' => false,
                    'message' => 'Program Event yang dipilih sudah tidak aktif atau tidak berlaku untuk wilayah Anda.',
                ], 422);
            }
            $programItemsByProduct = DB::table('program_items')
                ->where('program_id', $selectedProgram->id)
                ->get()
                ->keyBy('product_id');
        }

        // Gabungkan baris item dengan product_id yang sama
        $requestedQtyByProduct = [];
        foreach ((array) $request->input('items', []) as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $requestedQtyByProduct[$pid] = ($requestedQtyByProduct[$pid] ?? 0) + $qty;
            }
        }

        if (empty($requestedQtyByProduct)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada kuantitas item yang valid untuk diproses.',
            ], 422);
        }

        // Urutkan product_id ASC sebelum lockForUpdate() agar 100% bebas deadlock saat bentrok dengan Web/Mobile lain
        ksort($requestedQtyByProduct);

        $allActivePrices = Schema::hasTable('product_prices')
            ? DB::table('product_prices')->where('status', 'ACTIVE')->get()
            : collect();

        DB::beginTransaction();
        try {
            $preparedItems = [];
            $normalSubtotalTotal = 0.0;
            $grandTotal = 0.0;
            $totalQtyAll = 0;

            foreach ($requestedQtyByProduct as $productId => $qty) {
                $prod = DB::table('products')
                    ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
                    ->where('products.id', $productId)
                    ->where('products.status', 'ACTIVE')
                    ->select(
                        'products.*',
                        'product_categories.code as category_code',
                        'product_categories.name as category_name'
                    )
                    ->first();

                if (!$prod) {
                    throw new \RuntimeException("Produk ID #{$productId} sudah tidak aktif di master.");
                }

                if (!empty($prod->expired_date) && $prod->expired_date < $todayStr) {
                    throw new \RuntimeException("Produk {$prod->name} telah melewati tanggal kedaluwarsa.");
                }

                // Lock baris stok gudang sales agar bebas race-condition
                $stockRow = DB::table('stock_balances')
                    ->where('warehouse_id', $warehouse->id)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                $availableQty = $stockRow ? (int) $stockRow->quantity : 0;
                if ($availableQty < $qty) {
                    throw new \RuntimeException(
                        "Stok {$prod->name} di {$warehouse->name} tidak mencukupi (Tersedia: {$availableQty} pcs, Diminta: {$qty} pcs)."
                    );
                }

                // Hitung harga satuan resmi dari Master / Program Event (tidak bisa diedit dari client)
                $normalUnitPrice = $this->resolveMasterUnitPrice(
                    $productId,
                    (float) $prod->selling_price,
                    $allActivePrices,
                    $territory
                );

                $finalUnitPrice = $normalUnitPrice;
                $isPromoApplied = false;

                if ($selectedProgram && $programItemsByProduct->has($productId)) {
                    $progRule = $programItemsByProduct->get($productId);
                    $minQty = max(1, (int) ($progRule->min_qty ?? 1));
                    if ($qty >= $minQty) {
                        $finalUnitPrice = $this->computeProgramPrice(
                            $normalUnitPrice,
                            (string) $progRule->price_mode,
                            (float) $progRule->price_value
                        );
                        $isPromoApplied = true;
                    }
                }

                $lineNormalSubtotal = $qty * $normalUnitPrice;
                $lineSubtotal = $qty * $finalUnitPrice;

                $normalSubtotalTotal += $lineNormalSubtotal;
                $grandTotal += $lineSubtotal;
                $totalQtyAll += $qty;

                $typeInfo = $this->resolveDynamicProductType(
                    $prod->category_id !== null ? (int) $prod->category_id : null,
                    (string) ($prod->category_code ?? ''),
                    (string) ($prod->category_name ?? ''),
                    (string) ($prod->type ?? '')
                );

                $preparedItems[] = [
                    'product_id' => $productId,
                    'sku' => (string) ($prod->sku ?? '-'),
                    'name' => (string) $prod->name,
                    'uom' => (string) ($prod->uom ?: 'PCS'),
                    'type_key' => $typeInfo['key'],
                    'type_label' => $typeInfo['label'],
                    'type_order' => $typeInfo['order'],
                    'quantity' => $qty,
                    'normal_unit_price' => $normalUnitPrice,
                    'unit_price' => $finalUnitPrice,
                    'subtotal' => $lineSubtotal,
                    'is_promo' => $isPromoApplied,
                    'stock_row_id' => $stockRow->id,
                    'stock_before' => $availableQty,
                ];
            }

            // 5. Validasi Plafon / Sisa Limit Kredit Customer
            $creditValidation = CustomerCreditService::validateOrder($customerId, (float) $grandTotal);
            if (empty($creditValidation['allowed'])) {
                throw new \RuntimeException($creditValidation['message'] ?? 'Plafon kredit outlet tidak mencukupi.');
            }

            $now = now();
            $docContext = ['tap_id' => $sales->tap_id, 'warehouse_id' => $warehouse->id];

            // 6. Terbitkan Dokumen 1: Sales Order (SO)
            $soNumber = \App\Services\DocumentNumberService::generate('SO', 'sales_orders', $docContext, $todayStr);

            $promoSaving = max(0.0, $normalSubtotalTotal - $grandTotal);
            $composedNotes = $rawNotes !== ''
                ? $rawNotes
                : ('Order Fisik Mobile' . ($selectedProgram ? " [Program: {$selectedProgram->name}]" : ''));

            $soInsert = [
                'doc_type' => 'SO',
                'doc_number' => $soNumber,
                'tap_id' => $sales->tap_id,
                'warehouse_id' => $warehouse->id,
                'sales_id' => $sales->id,
                'customer_id' => $customer->id,
                'order_date' => $todayStr,
                'channel' => 'MOBILE_SALES',
                'status' => 'DELIVERED',
                'subtotal' => $normalSubtotalTotal > $grandTotal ? $normalSubtotalTotal : $grandTotal,
                'discount' => $promoSaving,
                'grand_total' => $grandTotal,
                'notes' => mb_substr($composedNotes, 0, 255),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('sales_orders', 'program_id')) {
                $soInsert['program_id'] = $selectedProgram ? $selectedProgram->id : null;
            }
            if (Schema::hasColumn('sales_orders', 'so_description_id')) {
                $soInsert['so_description_id'] = $soDescriptionId;
            }
            $soId = DB::table('sales_orders')->insertGetId(\App\Services\AuditStamp::onCreateTx('sales_orders', $soInsert, $user));

            foreach ($preparedItems as $item) {
                DB::table('sales_order_items')->insert(\App\Services\AuditStamp::onCreateTx('sales_order_items', [
                    'sales_order_id' => $soId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));
            }

            // 7. Terbitkan Dokumen 2: Good Delivery / Surat Jalan (GD)
            $gdNumber = \App\Services\DocumentNumberService::generate('GD', 'goods_deliveries', $docContext, $todayStr);

            $gdId = DB::table('goods_deliveries')->insertGetId(\App\Services\AuditStamp::onCreateTx('goods_deliveries', [
                'doc_type' => 'GD',
                'doc_number' => $gdNumber,
                'ref_doc_type' => 'SO',
                'ref_doc_number' => $soNumber,
                'sales_order_id' => $soId,
                'warehouse_id' => $warehouse->id,
                'customer_id' => $customer->id,
                'delivery_date' => $todayStr,
                'recipient_name' => $customer->name,
                'status' => 'DELIVERED',
                'notes' => "Penyerahan langsung barang kanvas ({$soNumber}) via Velo Force Mobile",
                'created_at' => $now,
                'updated_at' => $now,
            ], $user));

            // 8. Terbitkan Dokumen 3: Accounts Receivable / Faktur Piutang (AR)
            $arNumber = \App\Services\DocumentNumberService::generate('AR', 'accounts_receivable', $docContext, $todayStr);

            $dueDateStr = Carbon::today()->addDays(7)->toDateString();
            $arId = DB::table('accounts_receivable')->insertGetId(\App\Services\AuditStamp::onCreateTx('accounts_receivable', [
                'doc_type' => 'AR',
                'ar_category' => 'FISIK',
                'deposit_type' => null,
                'doc_number' => $arNumber,
                'ref_doc_type' => 'SO',
                'ref_doc_number' => $soNumber,
                'sales_order_id' => $soId,
                'deposit_id' => null,
                'customer_id' => $customer->id,
                'tap_id' => $sales->tap_id ?? $customer->tap_id ?? null,
                'sales_id' => $sales->id,
                'invoice_date' => $todayStr,
                'due_date' => $dueDateStr,
                'total_amount' => $grandTotal,
                'paid_amount' => 0,
                'balance_amount' => $grandTotal,
                'status' => 'UNPAID',
                'created_at' => $now,
                'updated_at' => $now,
            ], $user));

            // 9. Potong Saldo Stok Gudang Sales & Catat Kartu Stok (OUT)
            foreach ($preparedItems as &$item) {
                $newStock = (int) $item['stock_before'] - (int) $item['quantity'];
                if ($newStock < 0) {
                    throw new \RuntimeException("Stok {$item['name']} di {$warehouse->name} tidak mencukupi.");
                }
                $item['stock_after'] = $newStock;

                DB::table('stock_balances')
                    ->where('id', $item['stock_row_id'])
                    ->update([
                        'quantity' => $newStock,
                        'updated_at' => $now,
                    ]);

                DB::table('stock_mutations')->insert(\App\Services\AuditStamp::onCreateTx('stock_mutations', [
                    'date' => $todayStr,
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $item['product_id'],
                    'doc_type' => 'GD',
                    'doc_number' => $gdNumber,
                    'mutation_type' => 'OUT',
                    'quantity' => $item['quantity'],
                    'balance_after' => $newStock,
                    'notes' => "Penjualan Kanvas Mobile ({$soNumber}) ke {$customer->name}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));
            }
            unset($item);

            // 10. Tautkan SO ke sesi Check-in & Catat Log Aktivitas Sales (Tab Notifikasi)
            DB::table('sales_checkins')
                ->where('id', $activeCheckin->id)
                ->update(\App\Services\AuditStamp::onUpdateTx('sales_checkins', [
                    'sales_order_id' => $soId,
                    'updated_at' => $now,
                ], $user));

            $rpFormatted = 'Rp ' . number_format($grandTotal, 0, ',', '.');
            self::logSalesActivity([
                'user_id' => $user->id,
                'sales_id' => $sales->id,
                'tap_id' => $sales->tap_id,
                'customer_id' => $customer->id,
                'activity_type' => 'CREATE_SO',
                'title' => "Transaksi SO di {$customer->name}",
                'subtitle' => "{$soNumber} • {$totalQtyAll} pcs • {$rpFormatted}",
                'badge_text' => 'SO Terbit',
                'badge_tone' => 'maroon',
                'reference_type' => 'SALES_ORDER',
                'reference_id' => $soId,
                'meta' => [
                    'so_number' => $soNumber,
                    'gd_number' => $gdNumber,
                    'ar_number' => $arNumber,
                    'grand_total' => (int) round($grandTotal),
                    'total_qty' => $totalQtyAll,
                ],
                'occurred_at' => $now,
            ]);

            $updatedCredit = CustomerCreditService::getCreditSummary($customerId);

            DB::commit();

            \App\Services\ActivityLogger::log(
                'SALES',
                'CREATE_SALES_ORDER',
                "Sales Mobile membuat SO {$soNumber} (GD: {$gdNumber}, AR: {$arNumber}) untuk " . ($customer->name ?? 'Outlet') . " senilai Rp " . number_format((float) $grandTotal, 0, ',', '.') . " ({$totalQtyAll} pcs).",
                $soNumber,
                'INFO',
                null,
                [
                    'customer' => $customer->name ?? '-',
                    'no_gd' => $gdNumber,
                    'no_ar' => $arNumber,
                    'total_qty' => $totalQtyAll . ' pcs',
                    'grand_total' => 'Rp ' . number_format((float) $grandTotal, 0, ',', '.'),
                ],
                $user
            );

            $receiptItems = collect($preparedItems)
                ->sortBy([['type_order', 'asc'], ['name', 'asc']])
                ->map(fn ($it) => [
                    'product_id' => (int) $it['product_id'],
                    'sku' => $it['sku'],
                    'name' => $it['name'],
                    'type_key' => $it['type_key'],
                    'type_label' => $it['type_label'],
                    'quantity' => (int) $it['quantity'],
                    'normal_unit_price' => (int) round((float) $it['normal_unit_price']),
                    'unit_price' => (int) round((float) $it['unit_price']),
                    'subtotal' => (int) round((float) $it['subtotal']),
                    'is_promo' => (bool) $it['is_promo'],
                    'stock_after' => (int) ($it['stock_after'] ?? 0),
                ])
                ->values()
                ->all();

            $tapInfo = DB::table('taps')->where('id', $sales->tap_id)->first();
            $receiptMeta = [
                'company_name' => 'PT WAHANA PUTRA YUDHA',
                'company_subtitle' => 'Telkomsel Authorized Partner',
                'branch_label' => $tapInfo ? (string) $tapInfo->name : 'Kantor Cabang Operasional',
                'company_address' => ($tapInfo && !empty($tapInfo->address))
                    ? (string) $tapInfo->address
                    : 'bukti penyerahan barang & faktur penjualan resmi',
                'footer_note' => "Barang telah diterima dalam kondisi baik & sesuai.\nSimpan struk ini sebagai bukti transaksi sah.",
            ];

            return response()->json([
                'success' => true,
                'message' => "Transaksi berhasil! {$soNumber}, {$gdNumber}, dan {$arNumber} telah diterbitkan.",
                'data' => [
                    'so_id' => (int) $soId,
                    'gd_id' => (int) $gdId,
                    'ar_id' => (int) $arId,
                    'so_number' => $soNumber,
                    'gd_number' => $gdNumber,
                    'ar_number' => $arNumber,
                    'order_date' => Carbon::parse($todayStr)->format('d M Y'),
                    'order_time' => $now->format('H:i'),
                    'due_date' => Carbon::parse($dueDateStr)->format('d M Y'),
                    'sales_name' => (string) ($sales->name ?? '-'),
                    'sales_code' => (string) ($sales->code ?? '-'),
                    'tap_name' => $tapInfo ? (string) $tapInfo->name : '-',
                    'customer_name' => (string) $customer->name,
                    'customer_code' => (string) $customer->code,
                    'customer_address' => $this->composeShortAddress($customer),
                    'warehouse_name' => (string) $warehouse->name,
                    'program_name' => $selectedProgram ? (string) $selectedProgram->name : null,
                    'notes' => $rawNotes !== '' ? $rawNotes : null,
                    'total_items' => count($receiptItems),
                    'total_qty' => $totalQtyAll,
                    'normal_subtotal' => (int) round($normalSubtotalTotal),
                    'promo_saving' => (int) round($promoSaving),
                    'grand_total' => (int) round($grandTotal),
                    'remaining_credit_limit' => (int) round((float) ($updatedCredit['remaining_limit'] ?? 0)),
                    'receipt_meta' => $receiptMeta,
                    'print_config' => \App\Services\MobileSettingService::getPrintConfig(),
                    'items' => $receiptItems,
                ],
            ]);
        } catch (\RuntimeException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses transaksi SO: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function resolveSalesWarehouse(int $salesId): ?object
    {
        return DB::table('warehouses')
            ->where('sales_id', $salesId)
            ->where('status', 'ACTIVE')
            ->orderBy('id')
            ->first();
    }

    private function resolveTerritoryIds(int $tapId): array
    {
        $tap = DB::table('taps')->where('id', $tapId)->first();
        $clusterId = $tap && $tap->cluster_id ? (int) $tap->cluster_id : null;
        $areaId = null;
        if ($clusterId) {
            $cls = DB::table('clusters')->where('id', $clusterId)->first();
            $areaId = $cls && $cls->area_id ? (int) $cls->area_id : null;
        }
        return [
            'tap_id' => $tapId,
            'cluster_id' => $clusterId,
            'area_id' => $areaId,
        ];
    }

    private function resolveMasterUnitPrice(
        int $productId,
        float $defaultSellingPrice,
        $allActivePrices,
        array $territory
    ): float {
        $tapId = $territory['tap_id'] ?? null;
        $clusterId = $territory['cluster_id'] ?? null;
        $areaId = $territory['area_id'] ?? null;

        $override = null;
        if ($tapId) {
            $override = $allActivePrices->first(
                fn ($p) => (int) $p->product_id === $productId && (int) ($p->tap_id ?? 0) === (int) $tapId
            );
        }
        if (!$override && $clusterId) {
            $override = $allActivePrices->first(
                fn ($p) => (int) $p->product_id === $productId
                    && empty($p->tap_id)
                    && (int) ($p->cluster_id ?? 0) === (int) $clusterId
            );
        }
        if (!$override && $areaId) {
            $override = $allActivePrices->first(
                fn ($p) => (int) $p->product_id === $productId
                    && empty($p->tap_id)
                    && empty($p->cluster_id)
                    && (int) ($p->area_id ?? 0) === (int) $areaId
            );
        }

        return $override ? (float) $override->selling_price : $defaultSellingPrice;
    }

    private function computeProgramPrice(float $normalPrice, string $mode, float $val): float
    {
        $cleanMode = strtoupper(trim($mode));
        if ($cleanMode === 'FIXED') {
            return max(0.0, $val);
        }
        if ($cleanMode === 'DISCOUNT_NOMINAL') {
            return max(0.0, $normalPrice - $val);
        }
        if ($cleanMode === 'MARKUP_NOMINAL') {
            return max(0.0, $normalPrice + $val);
        }
        return $normalPrice;
    }

    private function getApplicableProgramsPayload(
        array $territory,
        string $todayStr,
        array $normalPriceByProduct
    ): array {
        if (!Schema::hasTable('programs') || !Schema::hasTable('program_items')) {
            return [];
        }

        $programs = $this->baseValidProgramsQuery($territory, $todayStr)
            ->orderBy('programs.name')
            ->get();

        if ($programs->isEmpty()) {
            return [];
        }

        $programIds = $programs->pluck('id')->all();
        $itemsByProgram = DB::table('program_items')
            ->whereIn('program_id', $programIds)
            ->get()
            ->groupBy('program_id');

        $result = [];
        foreach ($programs as $prog) {
            $pItems = $itemsByProgram->get($prog->id, collect());
            if ($pItems->isEmpty()) {
                continue;
            }

            $mappedRules = [];
            foreach ($pItems as $rule) {
                $pid = (int) $rule->product_id;
                $baseNormal = $normalPriceByProduct[$pid]
                    ?? (float) (DB::table('products')->where('id', $pid)->value('selling_price') ?? 0);
                $promoPrice = $this->computeProgramPrice(
                    (float) $baseNormal,
                    (string) $rule->price_mode,
                    (float) $rule->price_value
                );

                $mappedRules[] = [
                    'product_id' => $pid,
                    'price_mode' => (string) $rule->price_mode,
                    'price_value' => (int) round((float) $rule->price_value),
                    'promo_unit_price' => (int) round($promoPrice),
                    'min_qty' => max(1, (int) ($rule->min_qty ?? 1)),
                    'notes' => (string) ($rule->notes ?? ''),
                ];
            }

            $result[] = [
                'id' => (int) $prog->id,
                'code' => (string) $prog->code,
                'name' => (string) $prog->name,
                'description' => (string) ($prog->description ?? ''),
                'end_date' => $prog->end_date ? Carbon::parse($prog->end_date)->format('d M Y') : null,
                'items' => $mappedRules,
            ];
        }

        return $result;
    }

    private function findValidProgramById(int $programId, array $territory, string $todayStr): ?object
    {
        if (!Schema::hasTable('programs')) {
            return null;
        }
        return $this->baseValidProgramsQuery($territory, $todayStr)
            ->where('programs.id', $programId)
            ->first();
    }

    private function baseValidProgramsQuery(array $territory, string $todayStr)
    {
        $tapId = $territory['tap_id'] ?? null;
        $clusterId = $territory['cluster_id'] ?? null;
        $areaId = $territory['area_id'] ?? null;

        return DB::table('programs')
            ->where('programs.status', 'ACTIVE')
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('programs.start_date')
                  ->orWhere('programs.start_date', '<=', $todayStr);
            })
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('programs.end_date')
                  ->orWhere('programs.end_date', '>=', $todayStr);
            })
            ->where(function ($q) use ($tapId, $clusterId, $areaId) {
                // Program Nasional
                $q->where(function ($nat) {
                    $nat->whereNull('programs.area_id')
                        ->whereNull('programs.cluster_id')
                        ->whereNull('programs.tap_id');
                });
                if ($tapId) {
                    $q->orWhere('programs.tap_id', $tapId);
                }
                if ($clusterId) {
                    $q->orWhere(function ($sub) use ($clusterId) {
                        $sub->whereNull('programs.tap_id')
                            ->where('programs.cluster_id', $clusterId);
                    });
                }
                if ($areaId) {
                    $q->orWhere(function ($sub) use ($areaId) {
                        $sub->whereNull('programs.tap_id')
                            ->whereNull('programs.cluster_id')
                            ->where('programs.area_id', $areaId);
                    });
                }
            });
    }

    private function resolveDynamicProductType(?int $categoryId, string $catCode, string $catName, string $rawType): array
    {
        $cleanName = trim($catName);
        $cleanCode = strtoupper(trim($catCode));
        if ($categoryId !== null && $categoryId > 0 && ($cleanName !== '' || $cleanCode !== '')) {
            $key = $cleanCode !== ''
                ? (preg_replace('/[^A-Za-z0-9_-]+/', '_', $cleanCode) ?: ('CAT_' . $categoryId))
                : ('CAT_' . $categoryId);
            return [
                'key' => $key,
                'label' => $cleanName !== '' ? $cleanName : $cleanCode,
                'order' => $categoryId,
            ];
        }

        $fallbackLabel = trim($rawType) !== '' ? trim($rawType) : 'Lainnya';
        $fallbackKey = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $fallbackLabel)) ?: 'OTHER';
        return [
            'key' => $fallbackKey,
            'label' => $fallbackLabel,
            'order' => 900,
        ];
    }

    private function normalizeProductType(string $rawType, string $catCode, string $catName): array
    {
        $combined = strtoupper(trim($rawType . ' ' . $catCode . ' ' . $catName));
        if (str_contains($combined, 'SA') || str_contains($combined, 'PERDANA') || str_contains($combined, 'STARTER')) {
            return ['key' => 'PERDANA', 'label' => 'Perdana', 'order' => 1];
        }
        if (str_contains($combined, 'VCR') || str_contains($combined, 'VOUCHER')) {
            return ['key' => 'VOUCHER', 'label' => 'Voucher', 'order' => 2];
        }
        if (str_contains($combined, 'MDM') || str_contains($combined, 'MODEM') || str_contains($combined, 'DEVICE') || str_contains($combined, 'ORBIT')) {
            return ['key' => 'MODEM', 'label' => 'Modem', 'order' => 3];
        }
        $fallbackLabel = trim($catName) !== '' ? trim($catName) : (trim($rawType) !== '' ? trim($rawType) : 'Lainnya');
        $fallbackKey = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $fallbackLabel)) ?: 'OTHER';
        return ['key' => $fallbackKey, 'label' => $fallbackLabel, 'order' => 4];
    }

    private function resolveSalesContext(Request $request): ?array
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return null;
        }

        $sales = DB::table('sales')->where('id', $user->sales_id)->first();
        if (!$sales) {
            return null;
        }

        return [
            'user' => $user,
            'sales' => $sales,
        ];
    }

    private function salesNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Profil Sales tidak ditemukan pada akun ini.',
        ], 403);
    }

    private function getActiveCheckinPayload(int $salesId): ?array
    {
        if (!Schema::hasTable('sales_checkins')) {
            return null;
        }

        $row = DB::table('sales_checkins')
            ->join('customers', 'sales_checkins.customer_id', '=', 'customers.id')
            ->where('sales_checkins.sales_id', $salesId)
            ->where('sales_checkins.status', 'CHECKED_IN')
            ->whereNull('sales_checkins.checkout_at')
            ->select(
                'sales_checkins.*',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'customers.nomor_rs',
                'customers.digipos_id',
                'customers.address as customer_address',
                'customers.kecamatan_name',
                'customers.kota_name'
            )
            ->orderByDesc('sales_checkins.id')
            ->first();

        if (!$row) {
            return null;
        }

        $dt = $row->checkin_at ? Carbon::parse($row->checkin_at) : now();
        $isToday = $dt->isToday();
        $timeLabel = ($isToday ? 'Hari ini, ' : $dt->format('d/m ') ) . $dt->format('H.i');

        return [
            'id' => (int) $row->id,
            'customer_id' => (int) $row->customer_id,
            'customer_code' => (string) ($row->customer_code ?? '-'),
            'customer_name' => (string) ($row->customer_name ?? '-'),
            'nomor_rs' => (string) ($row->nomor_rs ?? ''),
            'digipos_id' => (string) ($row->digipos_id ?? ''),
            'customer_address' => $this->composeShortAddress((object) [
                'address' => $row->customer_address,
                'kecamatan_name' => $row->kecamatan_name,
                'kota_name' => $row->kota_name,
            ]),
            'order_channel' => (string) ($row->order_channel ?? 'FISIK'),
            'checkin_at' => $dt->toIso8601String(),
            'checkin_time_label' => $timeLabel,
            'checkin_lat' => $row->checkin_lat !== null ? (float) $row->checkin_lat : null,
            'checkin_lng' => $row->checkin_lng !== null ? (float) $row->checkin_lng : null,
            'distance_meters' => $row->distance_meters !== null ? (float) $row->distance_meters : null,
        ];
    }

    private function todayIndonesianDay(): string
    {
        $map = [
            1 => 'SENIN',
            2 => 'SELASA',
            3 => 'RABU',
            4 => 'KAMIS',
            5 => 'JUMAT',
            6 => 'SABTU',
            7 => 'MINGGU',
        ];
        return $map[(int) Carbon::now()->dayOfWeekIso] ?? 'SENIN';
    }

    private function composeShortAddress(object $c): string
    {
        $parts = array_filter([
            trim((string) ($c->address ?? '')),
            trim((string) ($c->kecamatan_name ?? '')),
            trim((string) ($c->kota_name ?? '')),
        ], fn ($v) => $v !== '' && $v !== '-');

        return !empty($parts) ? implode(', ', $parts) : 'Alamat belum dilengkapi';
    }

    private function composeFullAddress(object $c): string
    {
        $parts = array_filter([
            trim((string) ($c->address ?? '')),
            trim((string) ($c->kelurahan_name ?? '')),
            trim((string) ($c->kecamatan_name ?? '')),
            trim((string) ($c->kota_name ?? '')),
            trim((string) ($c->provinsi_name ?? '')),
        ], fn ($v) => $v !== '' && $v !== '-');

        return !empty($parts) ? implode(', ', $parts) : 'Alamat belum dilengkapi';
    }

    /**
     * GET /api/mobile/orders/history
     * Mengambil riwayat penjualan (SO aktif, tanpa VOID/CANCELLED/REJECTED) milik sales yang login.
     * Mendukung preset: today | yesterday | this_month | last_month | custom (maksimal 31 hari).
     */
    public function orderHistory(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $today = Carbon::today();
        $preset = strtolower(trim((string) $request->query('preset', 'today')));

        switch ($preset) {
            case 'yesterday':
                $start = $today->copy()->subDay();
                $end = $today->copy()->subDay();
                $periodLabel = 'Kemarin (' . $start->format('d M Y') . ')';
                break;
            case 'this_month':
                $start = $today->copy()->startOfMonth();
                $end = $today->copy();
                $periodLabel = 'Bulan Ini (' . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
                break;
            case 'last_month':
                $start = $today->copy()->subMonthNoOverflow()->startOfMonth();
                $end = $today->copy()->subMonthNoOverflow()->endOfMonth();
                $periodLabel = 'Bulan Kemarin (' . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
                break;
            case 'custom':
                $rawStart = trim((string) $request->query('start_date', ''));
                $rawEnd = trim((string) $request->query('end_date', ''));
                if ($rawStart === '' || $rawEnd === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tanggal mulai dan tanggal akhir wajib diisi untuk filter custom.',
                    ], 422);
                }
                try {
                    $start = Carbon::parse($rawStart)->startOfDay();
                    $end = Carbon::parse($rawEnd)->startOfDay();
                } catch (\Throwable $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Format tanggal tidak valid (gunakan YYYY-MM-DD).',
                    ], 422);
                }
                if ($end->lt($start)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
                    ], 422);
                }
                if ($start->diffInDays($end) > 31) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Rentang tanggal custom maksimal 1 bulan (31 hari).',
                    ], 422);
                }
                $periodLabel = $start->isSameDay($end)
                    ? $start->format('d M Y')
                    : ($start->format('d M Y') . ' - ' . $end->format('d M Y'));
                break;
            case 'today':
            default:
                $preset = 'today';
                $start = $today->copy();
                $end = $today->copy();
                $periodLabel = 'Hari Ini (' . $start->format('d M Y') . ')';
                break;
        }

        $startStr = $start->toDateString();
        $endStr = $end->toDateString();
        $excludedStatuses = ['VOID', 'CANCELLED', 'REJECTED'];

        // Master tipe produk aktif dari /master/products
        $masterCategories = Schema::hasTable('product_categories')
            ? DB::table('product_categories')->where('status', 'ACTIVE')->orderBy('id')->get()
            : collect();

        $productTypesMap = [];
        foreach ($masterCategories as $idx => $catRow) {
            $tInfo = $this->resolveDynamicProductType(
                (int) $catRow->id,
                (string) ($catRow->code ?? ''),
                (string) ($catRow->name ?? ''),
                ''
            );
            $productTypesMap[$tInfo['key']] = [
                'key' => $tInfo['key'],
                'label' => $tInfo['label'],
                'order' => $idx + 1,
            ];
        }

        $tapRow = $sales->tap_id ? DB::table('taps')->where('id', $sales->tap_id)->first() : null;
        $tapName = $tapRow ? (string) ($tapRow->name ?? '-') : '-';
        $actorClusterId = $tapRow && $tapRow->cluster_id ? (int) $tapRow->cluster_id : null;

        $actorProfile = [
            'id' => (int) $sales->id,
            'sales_level' => (string) ($sales->sales_level ?? 'SALES'),
            'tap_id' => $sales->tap_id ? (int) $sales->tap_id : null,
            'cluster_id' => $actorClusterId,
        ];
        $reqClusterId = $request->filled('cluster_id') ? (int) $request->query('cluster_id') : null;
        $reqTapId = $request->filled('tap_id') ? (int) $request->query('tap_id') : null;
        $reqSalesId = $request->filled('sales_id') ? (int) $request->query('sales_id') : null;

        $scope = \App\Services\MobileScopeService::resolveScope($actorProfile, $reqClusterId, $reqTapId, $reqSalesId);
        $scopedSalesIds = $scope['sales_ids'];

        $hasProgramTable = Schema::hasTable('program_events');
        $hasProgramCol = Schema::hasColumn('sales_orders', 'program_event_id');

        $orders = collect();
        if (!empty($scopedSalesIds)) {
            $ordersQuery = DB::table('sales_orders')
                ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
                ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
                ->leftJoin('sales as ord_sales', 'sales_orders.sales_id', '=', 'ord_sales.id')
                ->leftJoin('taps as ord_taps', 'sales_orders.tap_id', '=', 'ord_taps.id')
                ->whereIn('sales_orders.sales_id', $scopedSalesIds)
                ->whereDate('sales_orders.order_date', '>=', $startStr)
                ->whereDate('sales_orders.order_date', '<=', $endStr)
                ->whereNotIn('sales_orders.status', $excludedStatuses)
                ->select(
                    'sales_orders.id',
                    'sales_orders.doc_number',
                    'sales_orders.order_date',
                    'sales_orders.created_at',
                    'sales_orders.status',
                    'sales_orders.grand_total',
                    'sales_orders.notes',
                    'customers.id as customer_id',
                    'customers.name as customer_name',
                    'customers.code as customer_code',
                    'customers.address as customer_address',
                    'customers.kecamatan_name',
                    'customers.kota_name',
                    'warehouses.name as warehouse_name',
                    'ord_sales.name as ord_sales_name',
                    'ord_sales.code as ord_sales_code',
                    'ord_taps.name as ord_tap_name'
                );

            if ($hasProgramTable && $hasProgramCol) {
                $ordersQuery->leftJoin('program_events', 'sales_orders.program_event_id', '=', 'program_events.id')
                    ->addSelect('program_events.name as program_name');
            }

            $orders = $ordersQuery
                ->orderByDesc('sales_orders.order_date')
                ->orderByDesc('sales_orders.created_at')
                ->orderByDesc('sales_orders.id')
                ->get();
        }

        $orderIds = $orders->pluck('id')->all();

        $itemsGrouped = !empty($orderIds)
            ? DB::table('sales_order_items')
                ->join('products', 'sales_order_items.product_id', '=', 'products.id')
                ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
                ->whereIn('sales_order_items.sales_order_id', $orderIds)
                ->select(
                    'sales_order_items.sales_order_id',
                    'sales_order_items.product_id',
                    'sales_order_items.quantity',
                    'sales_order_items.unit_price',
                    'sales_order_items.subtotal',
                    'products.sku',
                    'products.name as product_name',
                    'products.uom',
                    'products.type as raw_type',
                    'products.category_id',
                    'products.selling_price as default_selling_price',
                    'product_categories.code as category_code',
                    'product_categories.name as category_name'
                )
                ->orderBy('sales_order_items.id')
                ->get()
                ->groupBy('sales_order_id')
            : collect();

        $gdBySo = (!empty($orderIds) && Schema::hasTable('good_deliveries'))
            ? DB::table('good_deliveries')
                ->whereIn('sales_order_id', $orderIds)
                ->select('id', 'sales_order_id', 'doc_number')
                ->get()
                ->keyBy('sales_order_id')
            : collect();

        $arBySo = (!empty($orderIds) && Schema::hasTable('accounts_receivable'))
            ? DB::table('accounts_receivable')
                ->whereIn('sales_order_id', $orderIds)
                ->select('id', 'sales_order_id', 'doc_number', 'due_date', 'status', 'paid_amount', 'total_amount')
                ->get()
                ->keyBy('sales_order_id')
            : collect();

        $receiptMeta = [
            'company_name' => 'PT WAHANA PUTRA YUDHA',
            'company_subtitle' => 'Telkomsel Authorized Partner',
            'branch_label' => $tapName !== '-' ? ('TAP ' . $tapName) : 'Kantor Cabang Operasional',
            'company_address' => 'Bukti Penyerahan Barang & Faktur Resmi',
            'footer_note' => "Barang telah diterima dalam kondisi baik & sesuai.\nSimpan struk ini sebagai bukti transaksi sah.",
        ];

        $totalQtyAll = 0;
        $totalAmountAll = 0;
        $ordersPayload = [];

        foreach ($orders as $ord) {
            $rawItems = $itemsGrouped->get($ord->id, collect());
            $formattedItems = [];
            $soTypeKeys = [];
            $soTotalQty = 0;
            $soNormalSubtotal = 0;

            foreach ($rawItems as $it) {
                $tInfo = $this->resolveDynamicProductType(
                    $it->category_id !== null ? (int) $it->category_id : null,
                    (string) ($it->category_code ?? ''),
                    (string) ($it->category_name ?? ''),
                    (string) ($it->raw_type ?? '')
                );
                if (!isset($productTypesMap[$tInfo['key']])) {
                    $productTypesMap[$tInfo['key']] = [
                        'key' => $tInfo['key'],
                        'label' => $tInfo['label'],
                        'order' => count($productTypesMap) + 100,
                    ];
                }

                $qty = (int) $it->quantity;
                $unitPrice = (int) round((float) $it->unit_price);
                $subtotal = (int) round((float) ($it->subtotal ?? ($qty * $unitPrice)));
                $defaultPrice = (int) round((float) ($it->default_selling_price ?? $unitPrice));
                $normalUnit = $defaultPrice > $unitPrice ? $defaultPrice : $unitPrice;
                $isPromo = $unitPrice < $normalUnit;

                $soTotalQty += $qty;
                $soNormalSubtotal += ($qty * $normalUnit);
                $soTypeKeys[$tInfo['key']] = true;

                $formattedItems[] = [
                    'product_id' => (int) $it->product_id,
                    'sku' => (string) ($it->sku ?? '-'),
                    'name' => (string) ($it->product_name ?? '-'),
                    'uom' => (string) ($it->uom ?: 'PCS'),
                    'type_key' => $tInfo['key'],
                    'type_label' => $tInfo['label'],
                    'quantity' => $qty,
                    'normal_unit_price' => $normalUnit,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'is_promo' => $isPromo,
                    'stock_after' => 0,
                ];
            }

            $grandTotal = (int) round((float) ($ord->grand_total ?? 0));
            $promoSaving = max(0, $soNormalSubtotal - $grandTotal);
            $totalQtyAll += $soTotalQty;
            $totalAmountAll += $grandTotal;

            $gd = $gdBySo->get($ord->id);
            $ar = $arBySo->get($ord->id);

            $orderDateCarbon = $ord->order_date ? Carbon::parse($ord->order_date) : $today;
            $createdCarbon = $ord->created_at ? Carbon::parse($ord->created_at) : $orderDateCarbon;
            $dueDateFormatted = ($ar && !empty($ar->due_date))
                ? Carbon::parse($ar->due_date)->format('d M Y')
                : $orderDateCarbon->format('d M Y');

            $custAddr = $this->composeShortAddress($ord);

            $receiptPayload = [
                'so_id' => (int) $ord->id,
                'gd_id' => $gd ? (int) $gd->id : 0,
                'ar_id' => $ar ? (int) $ar->id : 0,
                'so_number' => (string) ($ord->doc_number ?? '-'),
                'gd_number' => $gd ? (string) $gd->doc_number : '-',
                'ar_number' => $ar ? (string) $ar->doc_number : '-',
                'order_date' => $orderDateCarbon->format('d M Y'),
                'order_time' => $createdCarbon->format('H:i') . ' WIB',
                'due_date' => $dueDateFormatted,
                'sales_name' => (string) ($ord->ord_sales_name ?? $sales->name ?? '-'),
                'sales_code' => (string) ($ord->ord_sales_code ?? $sales->code ?? '-'),
                'tap_name' => (string) ($ord->ord_tap_name ?? $tapName),
                'customer_name' => (string) ($ord->customer_name ?? '-'),
                'customer_code' => (string) ($ord->customer_code ?? '-'),
                'customer_address' => $custAddr !== '' ? $custAddr : '-',
                'warehouse_name' => (string) ($ord->warehouse_name ?? '-'),
                'program_name' => $ord->program_name ?? null,
                'notes' => $ord->notes ?? null,
                'total_items' => count($formattedItems),
                'total_qty' => $soTotalQty,
                'normal_subtotal' => $soNormalSubtotal,
                'promo_saving' => $promoSaving,
                'grand_total' => $grandTotal,
                'remaining_credit_limit' => 0,
                'receipt_meta' => $receiptMeta,
                'items' => $formattedItems,
            ];

            $ordersPayload[] = [
                'id' => (int) $ord->id,
                'customer_id' => (int) ($ord->customer_id ?? 0),
                'doc_number' => (string) ($ord->doc_number ?? '-'),
                'order_date' => $orderDateCarbon->toDateString(),
                'order_date_label' => $orderDateCarbon->format('d M Y'),
                'order_time' => $createdCarbon->format('H:i'),
                'status' => (string) ($ord->status ?? 'APPROVED'),
                'customer_name' => (string) ($ord->customer_name ?? '-'),
                'customer_code' => (string) ($ord->customer_code ?? '-'),
                'sales_name' => (string) ($ord->ord_sales_name ?? $sales->name ?? '-'),
                'tap_name' => (string) ($ord->ord_tap_name ?? $tapName),
                'program_name' => $ord->program_name ?? null,
                'notes' => $ord->notes ?? null,
                'total_qty' => $soTotalQty,
                'grand_total' => $grandTotal,
                'type_keys' => array_keys($soTypeKeys),
                'items' => $formattedItems,
                'receipt' => $receiptPayload,
            ];
        }

        $productTypesPayload = collect($productTypesMap)
            ->sortBy('order')
            ->values()
            ->all();

        // Daftar Deposit (LA/FINPAY) pada periode ini KHUSUS untuk tampil & cetak struk per outlet
        // (TIDAK dihitung ke dalam summary total penjualan fisik di atas)
        $outletDepositsPayload = [];
        if (Schema::hasTable('deposits') && !empty($scopedSalesIds)) {
            $depRows = DB::table('deposits')
                ->join('customers', 'deposits.customer_id', '=', 'customers.id')
                ->whereIn('deposits.sales_id', $scopedSalesIds)
                ->where('deposits.status', '!=', 'VOID')
                ->whereDate('deposits.deposit_date', '>=', $startStr)
                ->whereDate('deposits.deposit_date', '<=', $endStr)
                ->select(
                    'deposits.id',
                    'deposits.customer_id',
                    'deposits.doc_number',
                    'deposits.deposit_type',
                    'deposits.deposit_date',
                    'deposits.amount',
                    'deposits.nomor_rs',
                    'deposits.digipos_id',
                    'deposits.notes',
                    'deposits.status',
                    'deposits.created_at',
                    'customers.name as customer_name',
                    'customers.code as customer_code',
                    'customers.address as customer_address',
                    'customers.kecamatan_name',
                    'customers.kota_name'
                )
                ->orderByDesc('deposits.deposit_date')
                ->orderByDesc('deposits.created_at')
                ->orderByDesc('deposits.id')
                ->get();

            foreach ($depRows as $d) {
                $depDate = !empty($d->deposit_date) ? Carbon::parse($d->deposit_date) : $today;
                $depCreated = !empty($d->created_at) ? Carbon::parse($d->created_at)->timezone('Asia/Jakarta') : $depDate;
                $addr = $this->composeShortAddress($d);
                $depTypeStr = strtoupper(trim((string) ($d->deposit_type ?? 'LA')));
                $docU = strtoupper((string) ($d->doc_number ?? ''));
                $fpSub = !empty($d->finpay_subtype) ? strtoupper(trim((string) $d->finpay_subtype)) : null;
                if (!$fpSub && $depTypeStr === 'FINPAY') {
                    if (str_starts_with($docU, 'DFPREG/')) $fpSub = 'REG';
                    elseif (str_starts_with($docU, 'DFPST/')) $fpSub = 'ST';
                }
                $outletDepositsPayload[] = [
                    'id' => (int) $d->id,
                    'customer_id' => (int) $d->customer_id,
                    'doc_number' => (string) ($d->doc_number ?? '-'),
                    'deposit_type' => $depTypeStr,
                    'finpay_subtype' => $fpSub,
                    'deposit_type_label' => ($depTypeStr === 'FINPAY' && $fpSub) ? "FINPAY {$fpSub}" : $depTypeStr,
                    'deposit_date' => $depDate->toDateString(),
                    'deposit_date_label' => $depDate->format('d M Y'),
                    'deposit_time' => $depCreated->format('H:i'),
                    'amount' => (int) round((float) ($d->amount ?? 0)),
                    'nomor_rs' => (string) ($d->nomor_rs ?? ''),
                    'digipos_id' => (string) ($d->digipos_id ?? ''),
                    'notes' => $d->notes ?? null,
                    'status' => (string) ($d->status ?? 'CONFIRMED'),
                    'customer_name' => (string) ($d->customer_name ?? '-'),
                    'customer_code' => (string) ($d->customer_code ?? '-'),
                    'customer_address' => $addr !== '' ? $addr : '-',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => [
                    'preset' => $preset,
                    'start_date' => $startStr,
                    'end_date' => $endStr,
                    'period_label' => $periodLabel,
                ],
                'summary' => [
                    'total_orders' => count($ordersPayload),
                    'total_qty' => $totalQtyAll,
                    'total_amount' => $totalAmountAll,
                ],
                'sales' => [
                    'name' => (string) ($sales->name ?? '-'),
                    'code' => (string) ($sales->code ?? '-'),
                    'tap_name' => $tapName,
                ],
                'product_types' => $productTypesPayload,
                'print_config' => \App\Services\MobileSettingService::getPrintConfig(),
                'orders' => $ordersPayload,
                'outlet_deposits' => $outletDepositsPayload,
            ],
        ]);
    }

    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
