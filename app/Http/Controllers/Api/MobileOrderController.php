<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        if (mb_strlen($keyword) < self::MIN_SEARCH_CHARS) {
            return response()->json([
                'success' => true,
                'data' => [
                    'min_search_chars' => self::MIN_SEARCH_CHARS,
                    'customers' => [],
                    'active_checkin' => $this->getActiveCheckinPayload((int) $sales->id),
                ],
            ]);
        }

        $todayDay = $this->todayIndonesianDay();
        $hasPjpTable = Schema::hasTable('customer_pjps');
        $hasRsTable = Schema::hasTable('customer_rs_numbers');

        $pjpCustomerIds = [];
        if ($hasPjpTable) {
            $pjpCustomerIds = DB::table('customer_pjps')
                ->where('sales_id', $sales->id)
                ->where('day', $todayDay)
                ->pluck('customer_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $like = '%' . $keyword . '%';

        $rows = DB::table('customers')
            ->where('customers.tap_id', $sales->tap_id)
            ->where('customers.status', 'ACTIVE')
            ->where(function ($q) use ($like, $hasRsTable) {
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
            })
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
            ->limit(35)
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

        $customer = DB::table('customers')
            ->leftJoin('taps', 'customers.tap_id', '=', 'taps.id')
            ->where('customers.id', $id)
            ->where('customers.tap_id', $sales->tap_id)
            ->where('customers.status', 'ACTIVE')
            ->select(
                'customers.*',
                'taps.name as tap_name',
                'taps.code as tap_code'
            )
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Data outlet tidak ditemukan atau berada di luar wilayah TAP Anda.',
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
                'active_checkin' => $this->getActiveCheckinPayload((int) $sales->id),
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
        $deviceInfo = trim((string) ($request->input('device_info') ?: $request->userAgent() ?: 'WAHANA POS Android'));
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

        $checkinId = DB::table('sales_checkins')->insertGetId([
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
        ]);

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
            ->update([
                'status' => 'CHECKED_OUT',
                'checkout_at' => $now,
                'checkout_lat' => $lat,
                'checkout_lng' => $lng,
                'checkout_accuracy' => $acc,
                'updated_at' => $now,
            ]);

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

                return [
                    'id' => (int) $row->id,
                    'activity_type' => (string) $row->activity_type,
                    'customer_id' => $row->customer_id !== null ? (int) $row->customer_id : null,
                    'title' => (string) $row->title,
                    'subtitle' => (string) ($row->subtitle ?? ''),
                    'time_label' => $timeLabel,
                    'badge_text' => (string) ($row->badge_text ?: $row->activity_type),
                    'badge_tone' => (string) ($row->badge_tone ?: 'maroon'),
                    'occurred_at' => $dt->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => $filter,
                'counts' => [
                    'today' => $todayCount,
                    'yesterday' => $yesterdayCount,
                    '7days' => $sevenDaysCount,
                ],
                'activities' => $items,
            ],
        ]);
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
