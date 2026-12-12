<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileVisitController extends Controller
{
    private const DAYS = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU'];

    /**
     * GET /api/mobile/visits/call-plan
     *
     * Menu Kunjungan (Call Plan / PJP):
     * - SALES : Call Plan PJP pribadi + Summary Visit & Effective Call (strict PJP hari ini)
     * - SPV   : Rekap Kunjungan Tim Sales (1 TAP) hari ini + drill-down detail per sales (?sales_id=X)
     * - BM    : Rekap Kunjungan semua Sales dalam 1 TAP + drill-down detail per sales (?sales_id=X)
     * - GM    : Rekap Kunjungan semua Sales dalam 1 Cluster + drill-down detail per sales (?sales_id=X)
     */
    public function callPlan(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if ($ctx === null) {
            return response()->json([
                'success' => false,
                'message' => 'Profil Sales tidak ditemukan pada akun ini.',
            ], 403);
        }

        $actor = $ctx['sales'];
        $salesLevel = strtoupper(trim((string) ($actor->sales_level ?? 'SALES')));
        if (!in_array($salesLevel, ['SALES', 'SPV', 'BM', 'GM'], true)) {
            $salesLevel = 'SALES';
        }

        $now = Carbon::now('Asia/Jakarta');
        $todayDate = $now->toDateString();
        $todayDay = $this->indonesianDay($now);

        $requestedSalesId = (int) $request->query('sales_id', 0);

        // Jika SALES: langsung tampilkan Call Plan miliknya sendiri
        if ($salesLevel === 'SALES') {
            return $this->buildSingleSalesCallPlanResponse(
                request: $request,
                targetSales: $actor,
                actorLevel: $salesLevel,
                mode: 'SALES',
                isReadOnly: false,
                todayDate: $todayDate,
                todayDay: $todayDay
            );
        }

        // Jika SPV / BM / GM & meminta detail sales tertentu (?sales_id=X)
        if ($requestedSalesId > 0) {
            $scopedSalesIds = $this->getScopedSalesQuery($actor, $salesLevel)->pluck('sales.id')->map(fn ($id) => (int) $id)->all();
            if (!in_array($requestedSalesId, $scopedSalesIds, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk memantau kunjungan sales tersebut.',
                ], 403);
            }

            $targetSales = DB::table('sales')
                ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
                ->where('sales.id', $requestedSalesId)
                ->select('sales.*', 'taps.name as tap_name')
                ->first();

            if (!$targetSales) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data sales tidak ditemukan.',
                ], 404);
            }

            return $this->buildSingleSalesCallPlanResponse(
                request: $request,
                targetSales: $targetSales,
                actorLevel: $salesLevel,
                mode: 'MONITOR_DETAIL',
                isReadOnly: true,
                todayDate: $todayDate,
                todayDay: $todayDay
            );
        }

        // Jika SPV / BM / GM tanpa sales_id: tampilkan Rekap Kunjungan Tim Hari Ini
        return $this->buildTeamMonitorResponse(
            request: $request,
            actor: $actor,
            salesLevel: $salesLevel,
            todayDate: $todayDate,
            todayDay: $todayDay
        );
    }

    private function buildSingleSalesCallPlanResponse(
        Request $request,
        object $targetSales,
        string $actorLevel,
        string $mode,
        bool $isReadOnly,
        string $todayDate,
        string $todayDay
    ): JsonResponse {
        $salesId = (int) $targetSales->id;
        $hasPjpTable = Schema::hasTable('customer_pjps');
        $hasRsTable = Schema::hasTable('customer_rs_numbers');
        $hasCheckinTable = Schema::hasTable('sales_checkins');
        $hasDepositTable = Schema::hasTable('deposits');

        $rawDay = strtoupper(trim((string) $request->query('day', 'TODAY')));
        $selectedDay = ($rawDay === 'TODAY' || !in_array($rawDay, self::DAYS, true)) ? $todayDay : $rawDay;
        $isToday = ($selectedDay === $todayDay);

        $statusFilter = strtoupper(trim((string) $request->query('status', 'ALL')));
        if (!in_array($statusFilter, ['ALL', 'NOT_VISITED', 'VISITED', 'EC'], true)) {
            $statusFilter = 'ALL';
        }
        if (!$isToday) {
            $statusFilter = 'ALL';
        }

        $keyword = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(10, (int) $request->query('per_page', 20)));

        // 1. Ambil seluruh PJP sales ini (hanya customer ACTIVE) untuk hitung jumlah per hari + daftar hari ini
        $dayCounts = array_fill_keys(self::DAYS, 0);
        $todayPjpCustomerIds = [];
        $selectedDayCustomerIds = [];

        if ($hasPjpTable) {
            $allPjpRows = DB::table('customer_pjps')
                ->join('customers', 'customer_pjps.customer_id', '=', 'customers.id')
                ->where('customer_pjps.sales_id', $salesId)
                ->where('customers.status', 'ACTIVE')
                ->select('customer_pjps.day', 'customer_pjps.customer_id')
                ->get();

            $seenPerDay = [];
            foreach ($allPjpRows as $row) {
                $d = strtoupper(trim((string) $row->day));
                $cid = (int) $row->customer_id;
                if (!in_array($d, self::DAYS, true)) {
                    continue;
                }
                if (isset($seenPerDay[$d][$cid])) {
                    continue;
                }
                $seenPerDay[$d][$cid] = true;
                $dayCounts[$d]++;
                if ($d === $todayDay) {
                    $todayPjpCustomerIds[] = $cid;
                }
                if ($d === $selectedDay) {
                    $selectedDayCustomerIds[] = $cid;
                }
            }
        }

        // 2. Data kunjungan (check-in/out) & transaksi (SO + Deposit) HARI INI — STRICT hanya untuk outlet PJP hari ini
        $checkinsByCustomer = [];
        $activeCheckinCustomerId = null;
        if ($hasCheckinTable && !empty($todayPjpCustomerIds)) {
            $checkinRows = DB::table('sales_checkins')
                ->where('sales_id', $salesId)
                ->whereIn('customer_id', $todayPjpCustomerIds)
                ->whereDate('checkin_at', $todayDate)
                ->orderByDesc('id')
                ->get();

            foreach ($checkinRows as $ck) {
                $cid = (int) $ck->customer_id;
                if ($ck->status === 'CHECKED_IN' && $ck->checkout_at === null) {
                    $activeCheckinCustomerId = $cid;
                }
                if (!isset($checkinsByCustomer[$cid])) {
                    $checkinsByCustomer[$cid] = $ck;
                } elseif ($ck->status === 'CHECKED_IN' && $ck->checkout_at === null) {
                    // Prioritaskan record aktif
                    $checkinsByCustomer[$cid] = $ck;
                }
            }
        }

        $ordersByCustomer = [];
        if (!empty($todayPjpCustomerIds)) {
            $orderRows = DB::table('sales_orders')
                ->where('sales_id', $salesId)
                ->whereIn('customer_id', $todayPjpCustomerIds)
                ->whereDate('order_date', $todayDate)
                ->where('status', '!=', 'CANCELLED')
                ->select(
                    'customer_id',
                    DB::raw('COUNT(*) as cnt'),
                    DB::raw('COALESCE(SUM(total_amount), 0) as total_amt')
                )
                ->groupBy('customer_id')
                ->get();

            foreach ($orderRows as $o) {
                $ordersByCustomer[(int) $o->customer_id] = [
                    'count' => (int) $o->cnt,
                    'amount' => (float) $o->total_amt,
                ];
            }
        }

        $depositsByCustomer = [];
        if ($hasDepositTable && !empty($todayPjpCustomerIds)) {
            $depositRows = DB::table('deposits')
                ->where('sales_id', $salesId)
                ->whereIn('customer_id', $todayPjpCustomerIds)
                ->whereDate('deposit_date', $todayDate)
                ->where('status', '!=', 'CANCELLED')
                ->select(
                    'customer_id',
                    DB::raw('COUNT(*) as cnt'),
                    DB::raw('COALESCE(SUM(amount), 0) as total_amt')
                )
                ->groupBy('customer_id')
                ->get();

            foreach ($depositRows as $dep) {
                $depositsByCustomer[(int) $dep->customer_id] = [
                    'count' => (int) $dep->cnt,
                    'amount' => (float) $dep->total_amt,
                ];
            }
        }

        // 3. Hitung Summary KPI STRICT PJP HARI INI
        $targetPjp = count($todayPjpCustomerIds);
        $visitedIds = [];
        $ecIds = [];
        $activeCheckinCount = 0;

        foreach ($todayPjpCustomerIds as $cid) {
            $hasCheckin = isset($checkinsByCustomer[$cid]);
            $hasOrder = isset($ordersByCustomer[$cid]) && $ordersByCustomer[$cid]['count'] > 0;
            $hasDeposit = isset($depositsByCustomer[$cid]) && $depositsByCustomer[$cid]['count'] > 0;
            $isEc = $hasOrder || $hasDeposit;

            if ($hasCheckin || $isEc) {
                $visitedIds[$cid] = true;
            }
            if ($isEc) {
                $ecIds[$cid] = true;
            }
            if ($activeCheckinCustomerId === $cid) {
                $activeCheckinCount = 1;
            }
        }

        $visitedCount = count($visitedIds);
        $notVisitedCount = max(0, $targetPjp - $visitedCount);
        $ecCount = count($ecIds);
        $visitPct = $targetPjp > 0 ? (int) round(($visitedCount / $targetPjp) * 100) : 0;
        $ecPct = $targetPjp > 0 ? (int) round(($ecCount / $targetPjp) * 100) : 0;

        // 4. Filter daftar outlet untuk hari yang dipilih (`selectedDay`)
        $filteredIds = $selectedDayCustomerIds;
        if ($isToday && $statusFilter !== 'ALL') {
            $filteredIds = array_values(array_filter($filteredIds, function (int $cid) use ($statusFilter, $visitedIds, $ecIds) {
                if ($statusFilter === 'NOT_VISITED') {
                    return !isset($visitedIds[$cid]);
                }
                if ($statusFilter === 'VISITED') {
                    return isset($visitedIds[$cid]);
                }
                if ($statusFilter === 'EC') {
                    return isset($ecIds[$cid]);
                }
                return true;
            }));
        }

        $outlets = [];
        $totalFiltered = 0;
        $lastPage = 1;

        if (!empty($filteredIds)) {
            $query = DB::table('customers')
                ->whereIn('customers.id', $filteredIds)
                ->where('customers.status', 'ACTIVE');

            if ($keyword !== '') {
                $like = '%' . $keyword . '%';
                $query->where(function ($sub) use ($like, $hasRsTable) {
                    $sub->where('customers.name', 'like', $like)
                        ->orWhere('customers.code', 'like', $like)
                        ->orWhere('customers.id_digipos', 'like', $like)
                        ->orWhere('customers.no_rs', 'like', $like)
                        ->orWhere('customers.address', 'like', $like)
                        ->orWhere('customers.kecamatan_name', 'like', $like);
                    if ($hasRsTable) {
                        $sub->orWhereExists(function ($rs) use ($like) {
                            $rs->select(DB::raw(1))
                                ->from('customer_rs_numbers')
                                ->whereColumn('customer_rs_numbers.customer_id', 'customers.id')
                                ->where('customer_rs_numbers.rs_number', 'like', $like);
                        });
                    }
                });
            }

            $allMatchedRows = $query
                ->select(
                    'customers.id',
                    'customers.code',
                    'customers.name',
                    'customers.id_digipos',
                    'customers.no_rs',
                    'customers.phone',
                    'customers.hari_pjp',
                    'customers.address',
                    'customers.kecamatan_name',
                    'customers.kelurahan_name',
                    'customers.kabupaten_name',
                    'customers.latitude',
                    'customers.longitude',
                    'customers.credit_limit',
                    'customers.current_balance'
                )
                ->orderBy('customers.name')
                ->get();

            // Urutkan prioritas saat PJP Hari Ini: Sedang Check-in -> Belum Visit -> Sudah Visit -> Selesai (EC)
            $mappedAll = $allMatchedRows->map(function ($c) use (
                $isToday,
                $selectedDay,
                $checkinsByCustomer,
                $activeCheckinCustomerId,
                $ordersByCustomer,
                $depositsByCustomer
            ) {
                $cid = (int) $c->id;
                $ck = $isToday ? ($checkinsByCustomer[$cid] ?? null) : null;
                $orderInfo = $isToday ? ($ordersByCustomer[$cid] ?? ['count' => 0, 'amount' => 0.0]) : ['count' => 0, 'amount' => 0.0];
                $depositInfo = $isToday ? ($depositsByCustomer[$cid] ?? ['count' => 0, 'amount' => 0.0]) : ['count' => 0, 'amount' => 0.0];

                $isCheckedInHere = $isToday && ($activeCheckinCustomerId === $cid);
                $isEc = $isToday && (($orderInfo['count'] > 0) || ($depositInfo['count'] > 0));
                $isVisited = $isToday && ($ck !== null || $isEc);

                if (!$isToday) {
                    $visitStatus = 'SCHEDULED';
                    $sortRank = 10;
                } elseif ($isCheckedInHere) {
                    $visitStatus = 'CHECKED_IN';
                    $sortRank = 1;
                } elseif ($isEc) {
                    $visitStatus = 'EC';
                    $sortRank = 4;
                } elseif ($isVisited) {
                    $visitStatus = 'VISITED';
                    $sortRank = 3;
                } else {
                    $visitStatus = 'NOT_VISITED';
                    $sortRank = 2;
                }

                $checkinTime = ($ck && !empty($ck->checkin_at))
                    ? Carbon::parse($ck->checkin_at)->timezone('Asia/Jakarta')->format('H:i')
                    : null;
                $checkoutTime = ($ck && !empty($ck->checkout_at))
                    ? Carbon::parse($ck->checkout_at)->timezone('Asia/Jakarta')->format('H:i')
                    : null;

                return [
                    '_sort_rank' => $sortRank,
                    'id' => $cid,
                    'code' => (string) ($c->code ?? ''),
                    'name' => (string) ($c->name ?? ''),
                    'id_digipos' => (string) ($c->id_digipos ?? ''),
                    'no_rs' => (string) ($c->no_rs ?? ''),
                    'phone' => (string) ($c->phone ?? ''),
                    'hari_pjp' => (string) ($c->hari_pjp ?: $selectedDay),
                    'address' => (string) ($c->address ?? ''),
                    'kecamatan' => (string) ($c->kecamatan_name ?? ''),
                    'kelurahan' => (string) ($c->kelurahan_name ?? ''),
                    'kabupaten' => (string) ($c->kabupaten_name ?? ''),
                    'is_pjp_today' => $isToday,
                    'is_checked_in_here' => $isCheckedInHere,
                    'latitude' => $c->latitude !== null ? (float) $c->latitude : null,
                    'longitude' => $c->longitude !== null ? (float) $c->longitude : null,
                    'credit_limit' => (float) ($c->credit_limit ?? 0),
                    'current_balance' => (float) ($c->current_balance ?? 0),
                    'visit_status' => $visitStatus,
                    'checkin_time' => $checkinTime,
                    'checkout_time' => $checkoutTime,
                    'order_count_today' => $orderInfo['count'],
                    'deposit_count_today' => $depositInfo['count'],
                    'total_sales_today' => round($orderInfo['amount'] + $depositInfo['amount'], 2),
                ];
            })->sortBy([
                ['_sort_rank', 'asc'],
                ['name', 'asc'],
            ])->values();

            $totalFiltered = $mappedAll->count();
            $lastPage = max(1, (int) ceil($totalFiltered / $perPage));
            $offset = ($page - 1) * $perPage;
            $outlets = $mappedAll->slice($offset, $perPage)->map(function ($row) {
                unset($row['_sort_rank']);
                return $row;
            })->values()->all();
        }

        $tapName = $targetSales->tap_name ?? DB::table('taps')->where('id', $targetSales->tap_id)->value('name');

        return response()->json([
            'success' => true,
            'data' => [
                'mode' => $mode,
                'is_read_only' => $isReadOnly,
                'sales_level' => $actorLevel,
                'scope_label' => $this->scopeLabelFor($actorLevel),
                'today_day' => $todayDay,
                'today_date' => $todayDate,
                'selected_day' => $selectedDay,
                'is_today' => $isToday,
                'sales_info' => [
                    'id' => $salesId,
                    'code' => (string) ($targetSales->code ?? ''),
                    'name' => (string) ($targetSales->name ?? ''),
                    'tap_name' => (string) ($tapName ?? ''),
                ],
                'summary' => [
                    'target_pjp' => $targetPjp,
                    'visited_count' => $visitedCount,
                    'not_visited_count' => $notVisitedCount,
                    'ec_count' => $ecCount,
                    'active_checkin_count' => $activeCheckinCount,
                    'visit_pct' => $visitPct,
                    'ec_pct' => $ecPct,
                ],
                'day_counts' => $dayCounts,
                'outlets' => $outlets,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $totalFiltered,
                    'has_more' => $page < $lastPage,
                ],
            ],
        ]);
    }

    private function buildTeamMonitorResponse(
        Request $request,
        object $actor,
        string $salesLevel,
        string $todayDate,
        string $todayDay
    ): JsonResponse {
        $keyword = trim((string) $request->query('q', ''));
        $hasPjpTable = Schema::hasTable('customer_pjps');
        $hasCheckinTable = Schema::hasTable('sales_checkins');
        $hasDepositTable = Schema::hasTable('deposits');

        $salesQuery = $this->getScopedSalesQuery($actor, $salesLevel);
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $salesQuery->where(function ($q) use ($like) {
                $q->where('sales.name', 'like', $like)
                    ->orWhere('sales.code', 'like', $like)
                    ->orWhere('taps.name', 'like', $like);
            });
        }

        $teamSales = $salesQuery
            ->select('sales.id', 'sales.code', 'sales.name', 'sales.tap_id', 'taps.name as tap_name')
            ->orderBy('sales.name')
            ->get();

        $salesIds = $teamSales->pluck('id')->map(fn ($id) => (int) $id)->all();

        // 1. Bulk PJP hari ini per sales_id (strict customer ACTIVE)
        $pjpBySales = [];
        if ($hasPjpTable && !empty($salesIds)) {
            $pjpRows = DB::table('customer_pjps')
                ->join('customers', 'customer_pjps.customer_id', '=', 'customers.id')
                ->whereIn('customer_pjps.sales_id', $salesIds)
                ->where('customer_pjps.day', $todayDay)
                ->where('customers.status', 'ACTIVE')
                ->select('customer_pjps.sales_id', 'customer_pjps.customer_id')
                ->get();

            foreach ($pjpRows as $r) {
                $pjpBySales[(int) $r->sales_id][(int) $r->customer_id] = true;
            }
        }

        // 2. Bulk check-ins hari ini
        $checkinsBySales = [];
        $activeOutletBySales = [];
        if ($hasCheckinTable && !empty($salesIds)) {
            $ckRows = DB::table('sales_checkins')
                ->join('customers', 'sales_checkins.customer_id', '=', 'customers.id')
                ->whereIn('sales_checkins.sales_id', $salesIds)
                ->whereDate('sales_checkins.checkin_at', $todayDate)
                ->select(
                    'sales_checkins.sales_id',
                    'sales_checkins.customer_id',
                    'sales_checkins.status',
                    'sales_checkins.checkout_at',
                    'customers.name as customer_name'
                )
                ->orderByDesc('sales_checkins.id')
                ->get();

            foreach ($ckRows as $ck) {
                $sid = (int) $ck->sales_id;
                $cid = (int) $ck->customer_id;
                $checkinsBySales[$sid][$cid] = true;
                if ($ck->status === 'CHECKED_IN' && $ck->checkout_at === null && !isset($activeOutletBySales[$sid])) {
                    $activeOutletBySales[$sid] = (string) $ck->customer_name;
                }
            }
        }

        // 3. Bulk SO hari ini
        $ecBySales = [];
        $salesTotalBySales = [];
        if (!empty($salesIds)) {
            $orderRows = DB::table('sales_orders')
                ->whereIn('sales_id', $salesIds)
                ->whereDate('order_date', $todayDate)
                ->where('status', '!=', 'CANCELLED')
                ->select('sales_id', 'customer_id', DB::raw('COALESCE(SUM(total_amount), 0) as total_amt'))
                ->groupBy('sales_id', 'customer_id')
                ->get();

            foreach ($orderRows as $o) {
                $sid = (int) $o->sales_id;
                $cid = (int) $o->customer_id;
                if (isset($pjpBySales[$sid][$cid])) {
                    $ecBySales[$sid][$cid] = true;
                    $salesTotalBySales[$sid] = ($salesTotalBySales[$sid] ?? 0.0) + (float) $o->total_amt;
                }
            }
        }

        // 4. Bulk Deposit hari ini
        if ($hasDepositTable && !empty($salesIds)) {
            $depRows = DB::table('deposits')
                ->whereIn('sales_id', $salesIds)
                ->whereDate('deposit_date', $todayDate)
                ->where('status', '!=', 'CANCELLED')
                ->select('sales_id', 'customer_id', DB::raw('COALESCE(SUM(amount), 0) as total_amt'))
                ->groupBy('sales_id', 'customer_id')
                ->get();

            foreach ($depRows as $d) {
                $sid = (int) $d->sales_id;
                $cid = (int) $d->customer_id;
                if (isset($pjpBySales[$sid][$cid])) {
                    $ecBySales[$sid][$cid] = true;
                    $salesTotalBySales[$sid] = ($salesTotalBySales[$sid] ?? 0.0) + (float) $d->total_amt;
                }
            }
        }

        $totalTarget = 0;
        $totalVisited = 0;
        $totalEc = 0;
        $salesRows = [];

        foreach ($teamSales as $s) {
            $sid = (int) $s->id;
            $pjpMap = $pjpBySales[$sid] ?? [];
            $target = count($pjpMap);

            $visited = 0;
            $ec = 0;
            foreach (array_keys($pjpMap) as $cid) {
                $hasCk = isset($checkinsBySales[$sid][$cid]);
                $hasEc = isset($ecBySales[$sid][$cid]);
                if ($hasCk || $hasEc) {
                    $visited++;
                }
                if ($hasEc) {
                    $ec++;
                }
            }

            $notVisited = max(0, $target - $visited);
            $visitPct = $target > 0 ? (int) round(($visited / $target) * 100) : 0;
            $ecPct = $target > 0 ? (int) round(($ec / $target) * 100) : 0;

            $totalTarget += $target;
            $totalVisited += $visited;
            $totalEc += $ec;

            $salesRows[] = [
                'sales_id' => $sid,
                'sales_code' => (string) ($s->code ?? ''),
                'sales_name' => (string) ($s->name ?? ''),
                'tap_name' => (string) ($s->tap_name ?? ''),
                'target_pjp' => $target,
                'visited_count' => $visited,
                'not_visited_count' => $notVisited,
                'ec_count' => $ec,
                'visit_pct' => $visitPct,
                'ec_pct' => $ecPct,
                'active_outlet_name' => $activeOutletBySales[$sid] ?? null,
                'total_sales_today' => round($salesTotalBySales[$sid] ?? 0.0, 2),
            ];
        }

        // Urutkan: yang punya target PJP hari ini dulu, lalu progress tertinggi, lalu nama
        usort($salesRows, function ($a, $b) {
            $aHas = $a['target_pjp'] > 0 ? 1 : 0;
            $bHas = $b['target_pjp'] > 0 ? 1 : 0;
            if ($aHas !== $bHas) {
                return $bHas <=> $aHas;
            }
            if ($a['visit_pct'] !== $b['visit_pct']) {
                return $b['visit_pct'] <=> $a['visit_pct'];
            }
            return strcasecmp($a['sales_name'], $b['sales_name']);
        });

        $totalNotVisited = max(0, $totalTarget - $totalVisited);
        $teamVisitPct = $totalTarget > 0 ? (int) round(($totalVisited / $totalTarget) * 100) : 0;
        $teamEcPct = $totalTarget > 0 ? (int) round(($totalEc / $totalTarget) * 100) : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'mode' => 'TEAM',
                'is_read_only' => true,
                'sales_level' => $salesLevel,
                'scope_label' => $this->scopeLabelFor($salesLevel),
                'today_day' => $todayDay,
                'today_date' => $todayDate,
                'team_summary' => [
                    'total_sales' => count($salesRows),
                    'total_target_pjp' => $totalTarget,
                    'total_visited' => $totalVisited,
                    'total_not_visited' => $totalNotVisited,
                    'total_ec' => $totalEc,
                    'visit_pct' => $teamVisitPct,
                    'ec_pct' => $teamEcPct,
                ],
                'sales_rows' => $salesRows,
            ],
        ]);
    }

    private function getScopedSalesQuery(object $actor, string $salesLevel)
    {
        $query = DB::table('sales')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->where('sales.status', 'ACTIVE')
            ->where(function ($q) {
                $q->whereNull('sales.sales_level')
                    ->orWhereRaw("UPPER(TRIM(sales.sales_level)) = 'SALES'");
            });

        if ($salesLevel === 'SPV') {
            $query->where('sales.supervisor_id', (int) $actor->id);
            if (!empty($actor->tap_id)) {
                $query->where('sales.tap_id', (int) $actor->tap_id);
            }
        } elseif ($salesLevel === 'BM') {
            $query->where('sales.tap_id', (int) ($actor->tap_id ?? 0));
        } elseif ($salesLevel === 'GM') {
            $clusterId = null;
            if (!empty($actor->tap_id)) {
                $clusterId = DB::table('taps')->where('id', (int) $actor->tap_id)->value('cluster_id');
            }
            if ($clusterId) {
                $query->where('taps.cluster_id', (int) $clusterId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }

    private function resolveSalesContext(Request $request): ?array
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return null;
        }

        $sales = DB::table('sales')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->where('sales.id', $user->sales_id)
            ->select('sales.*', 'taps.name as tap_name')
            ->first();

        if (!$sales) {
            return null;
        }

        return [
            'user' => $user,
            'sales' => $sales,
        ];
    }

    private function indonesianDay(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'SENIN',
            2 => 'SELASA',
            3 => 'RABU',
            4 => 'KAMIS',
            5 => 'JUMAT',
            6 => 'SABTU',
            7 => 'MINGGU',
            default => 'SENIN',
        };
    }

    private function scopeLabelFor(string $salesLevel): string
    {
        return match ($salesLevel) {
            'SPV' => 'Tim Sales Binaan Anda (1 TAP)',
            'BM' => 'Seluruh Sales dalam 1 TAP',
            'GM' => 'Seluruh Sales dalam 1 Cluster',
            default => 'Jadwal PJP Pribadi Anda',
        };
    }
}
