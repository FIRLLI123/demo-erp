<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileReceivableController extends Controller
{
    /**
     * GET /api/mobile/receivables
     *
     * Menampilkan daftar Piutang Belum Lunas (Outstanding AR) dikelompokkan per Outlet (Opsi A):
     * - SALES : hanya AR dari transaksi sales_id dirinya sendiri
     * - SPV   : AR tim sales binaannya (1 TAP), bisa filter per sales
     * - BM    : AR seluruh sales dalam 1 TAP, bisa filter per SPV / Sales
     * - GM    : AR seluruh sales lintas TAP dalam 1 Cluster, bisa filter TAP -> SPV -> Sales
     */
    public function index(Request $request): JsonResponse
    {
        $ctx = $this->resolveContext($request);
        if ($ctx === null) {
            return response()->json([
                'success' => false,
                'message' => 'Profil Sales tidak ditemukan pada akun ini.',
            ], 403);
        }

        $actor = $ctx['sales'];
        $level = $ctx['level'];
        $clusterId = $ctx['cluster_id'];
        $todayDate = Carbon::now('Asia/Jakarta')->toDateString();

        $allowedSalesIds = $this->resolveAllowedSalesIds(
            request: $request,
            actor: $actor,
            level: $level,
            clusterId: $clusterId
        );

        $category = strtoupper(trim((string) $request->query('category', 'ALL')));
        if (!in_array($category, ['ALL', 'FISIK', 'DEPOSIT_LA', 'DEPOSIT_FINPAY'], true)) {
            $category = 'ALL';
        }
        $overdueOnly = filter_var($request->query('overdue_only', false), FILTER_VALIDATE_BOOLEAN);
        $keyword = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(10, (int) $request->query('per_page', 20)));

        if (empty($allowedSalesIds)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'sales_level' => $level,
                    'scope_label' => $this->scopeLabelFor($level),
                    'summary' => [
                        'total_outstanding' => 0.0,
                        'total_outlets' => 0,
                        'total_invoices' => 0,
                        'overdue_invoices' => 0,
                        'overdue_amount' => 0.0,
                    ],
                    'outlets' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => $perPage,
                        'total' => 0,
                        'has_more' => false,
                    ],
                ],
            ]);
        }

        $query = DB::table('accounts_receivable as ar')
            ->join('customers', 'ar.customer_id', '=', 'customers.id')
            ->leftJoin('sales', 'ar.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'ar.tap_id', '=', 'taps.id')
            ->whereIn('ar.sales_id', $allowedSalesIds)
            ->where('ar.balance_amount', '>', 0)
            ->whereIn('ar.status', ['UNPAID', 'PARTIAL']);

        if ($category === 'FISIK') {
            $query->where(function ($q) {
                $q->whereNull('ar.ar_category')
                    ->orWhereRaw("UPPER(TRIM(ar.ar_category)) = 'FISIK'");
            });
        } elseif ($category === 'DEPOSIT_LA') {
            $query->whereRaw("UPPER(TRIM(ar.ar_category)) = 'DEPOSIT'")
                ->whereRaw("UPPER(TRIM(ar.deposit_type)) = 'LA'");
        } elseif ($category === 'DEPOSIT_FINPAY') {
            $query->whereRaw("UPPER(TRIM(ar.ar_category)) = 'DEPOSIT'")
                ->whereRaw("UPPER(TRIM(ar.deposit_type)) = 'FINPAY'");
        }

        if ($overdueOnly) {
            $query->whereNotNull('ar.due_date')
                ->where('ar.due_date', '<', $todayDate);
        }

        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('customers.name', 'like', $like)
                    ->orWhere('customers.code', 'like', $like)
                    ->orWhere('customers.digipos_id', 'like', $like)
                    ->orWhere('customers.nomor_rs', 'like', $like)
                    ->orWhere('ar.doc_number', 'like', $like)
                    ->orWhere('ar.ref_doc_number', 'like', $like)
                    ->orWhere('sales.name', 'like', $like);
            });
        }

        $rows = $query
            ->select(
                'ar.id',
                'ar.doc_type',
                'ar.ar_category',
                'ar.deposit_type',
                'ar.doc_number',
                'ar.ref_doc_number',
                'ar.customer_id',
                'ar.sales_id',
                'ar.invoice_date',
                'ar.due_date',
                'ar.total_amount',
                'ar.paid_amount',
                'ar.balance_amount',
                'ar.status',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'customers.digipos_id',
                'customers.phone as customer_phone',
                'customers.address as customer_address',
                'customers.kecamatan_name',
                'customers.kota_name',
                'sales.name as sales_name',
                'taps.name as tap_name'
            )
            ->orderBy('ar.due_date', 'asc')
            ->orderBy('ar.invoice_date', 'asc')
            ->orderBy('ar.id', 'asc')
            ->get();

        // Agregasi per Outlet + Global Summary
        $byOutlet = [];
        $totalOutstanding = 0.0;
        $totalInvoices = 0;
        $overdueInvoices = 0;
        $overdueAmount = 0.0;

        foreach ($rows as $r) {
            $cid = (int) $r->customer_id;
            $balance = (float) ($r->balance_amount ?? 0);
            $totalAmt = (float) ($r->total_amount ?? 0);
            $paidAmt = (float) ($r->paid_amount ?? 0);
            $dueDate = !empty($r->due_date) ? (string) $r->due_date : null;
            $isOverdue = $dueDate !== null && $dueDate < $todayDate;

            $arCat = strtoupper(trim((string) ($r->ar_category ?? 'FISIK')));
            $depType = strtoupper(trim((string) ($r->deposit_type ?? '')));
            $refDocUpper = strtoupper(trim((string) ($r->ref_doc_number ?? '')));
            $fpSub = strtoupper(trim((string) ($r->finpay_subtype ?? '')));
            if ($fpSub === '' && $depType === 'FINPAY') {
                if (str_starts_with($refDocUpper, 'DFPREG/')) {
                    $fpSub = 'REG';
                } elseif (str_starts_with($refDocUpper, 'DFPST/')) {
                    $fpSub = 'ST';
                }
            }
            if ($arCat === 'DEPOSIT') {
                $catKey = $depType === 'FINPAY' ? 'DEPOSIT_FINPAY' : 'DEPOSIT_LA';
                $catLabel = $depType === 'FINPAY'
                    ? ($fpSub !== '' ? "Deposit Finpay {$fpSub}" : 'Deposit Finpay')
                    : 'Deposit LA';
            } else {
                $catKey = 'FISIK';
                $catLabel = 'Fisik';
            }

            $totalOutstanding += $balance;
            $totalInvoices++;
            if ($isOverdue) {
                $overdueInvoices++;
                $overdueAmount += $balance;
            }

            if (!isset($byOutlet[$cid])) {
                $byOutlet[$cid] = [
                    'customer_id' => $cid,
                    'customer_code' => (string) ($r->customer_code ?? ''),
                    'customer_name' => (string) ($r->customer_name ?? ''),
                    'digipos_id' => (string) ($r->digipos_id ?? ''),
                    'phone' => (string) ($r->customer_phone ?? ''),
                    'address' => (string) ($r->customer_address ?? ''),
                    'kecamatan' => (string) ($r->kecamatan_name ?? ''),
                    'kota' => (string) ($r->kota_name ?? ''),
                    'tap_name' => (string) ($r->tap_name ?? ''),
                    'total_outstanding' => 0.0,
                    'invoice_count' => 0,
                    'overdue_count' => 0,
                    'nearest_due_date' => $dueDate,
                    'categories' => [],
                    'invoices' => [],
                ];
            }

            $byOutlet[$cid]['total_outstanding'] += $balance;
            $byOutlet[$cid]['invoice_count']++;
            if ($isOverdue) {
                $byOutlet[$cid]['overdue_count']++;
            }
            if ($dueDate !== null && ($byOutlet[$cid]['nearest_due_date'] === null || $dueDate < $byOutlet[$cid]['nearest_due_date'])) {
                $byOutlet[$cid]['nearest_due_date'] = $dueDate;
            }
            $byOutlet[$cid]['categories'][$catKey] = $catLabel;

            $byOutlet[$cid]['invoices'][] = [
                'id' => (int) $r->id,
                'doc_number' => (string) ($r->doc_number ?? ''),
                'ref_doc_number' => (string) ($r->ref_doc_number ?? ''),
                'category_key' => $catKey,
                'category_label' => $catLabel,
                'invoice_date' => (string) ($r->invoice_date ?? ''),
                'due_date' => $dueDate,
                'is_overdue' => $isOverdue,
                'total_amount' => round($totalAmt, 2),
                'paid_amount' => round($paidAmt, 2),
                'balance_amount' => round($balance, 2),
                'status' => strtoupper((string) ($r->status ?? 'UNPAID')),
                'sales_name' => (string) ($r->sales_name ?? ''),
            ];
        }

        // Rapikan list outlet: urutkan yang punya overdue dulu, lalu sisa piutang terbesar
        $outletList = array_values(array_map(function ($o) {
            $o['total_outstanding'] = round($o['total_outstanding'], 2);
            $o['categories'] = array_values($o['categories']);
            return $o;
        }, $byOutlet));

        usort($outletList, function ($a, $b) {
            $aOver = $a['overdue_count'] > 0 ? 1 : 0;
            $bOver = $b['overdue_count'] > 0 ? 1 : 0;
            if ($aOver !== $bOver) {
                return $bOver <=> $aOver;
            }
            if ($a['total_outstanding'] !== $b['total_outstanding']) {
                return $b['total_outstanding'] <=> $a['total_outstanding'];
            }
            return strcasecmp($a['customer_name'], $b['customer_name']);
        });

        $totalOutlets = count($outletList);
        $lastPage = max(1, (int) ceil($totalOutlets / $perPage));
        $offset = ($page - 1) * $perPage;
        $pagedOutlets = array_slice($outletList, $offset, $perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_level' => $level,
                'scope_label' => $this->scopeLabelFor($level),
                'summary' => [
                    'total_outstanding' => round($totalOutstanding, 2),
                    'total_outlets' => $totalOutlets,
                    'total_invoices' => $totalInvoices,
                    'overdue_invoices' => $overdueInvoices,
                    'overdue_amount' => round($overdueAmount, 2),
                ],
                'outlets' => $pagedOutlets,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $totalOutlets,
                    'has_more' => $page < $lastPage,
                ],
            ],
        ]);
    }

    private function resolveAllowedSalesIds(
        Request $request,
        object $actor,
        string $level,
        int $clusterId
    ): array {
        $filterTapId = (int) $request->query('tap_id', 0);
        $filterSpvId = (int) $request->query('spv_id', 0);
        $filterSalesId = (int) $request->query('sales_id', 0);

        if ($level === 'SALES') {
            return [(int) $actor->id];
        }

        if ($level === 'SPV') {
            $teamIds = DB::table('sales')
                ->where('status', 'ACTIVE')
                ->where('supervisor_id', (int) $actor->id)
                ->when(!empty($actor->tap_id), fn ($q) => $q->where('tap_id', (int) $actor->tap_id))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($filterSalesId > 0) {
                return in_array($filterSalesId, $teamIds, true) ? [$filterSalesId] : [];
            }
            return $teamIds;
        }

        $allowedTapIds = [];
        if ($level === 'BM') {
            if (!empty($actor->tap_id)) {
                $allowedTapIds = [(int) $actor->tap_id];
            }
        } elseif ($level === 'GM' && $clusterId > 0) {
            $allowedTapIds = DB::table('taps')
                ->where('cluster_id', $clusterId)
                ->where('status', 'ACTIVE')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if (empty($allowedTapIds)) {
            return [];
        }

        if ($level === 'GM' && $filterTapId > 0) {
            if (!in_array($filterTapId, $allowedTapIds, true)) {
                return [];
            }
            $allowedTapIds = [$filterTapId];
        }

        $q = DB::table('sales')
            ->where('status', 'ACTIVE')
            ->whereIn('tap_id', $allowedTapIds);

        if ($filterSalesId > 0) {
            $q->where('id', $filterSalesId);
        } elseif ($filterSpvId > 0) {
            $q->where('supervisor_id', $filterSpvId);
        }

        return $q->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function resolveContext(Request $request): ?array
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return null;
        }

        $sales = DB::table('sales')
            ->leftJoin('taps', 'sales.tap_id', '=', 'taps.id')
            ->where('sales.id', $user->sales_id)
            ->select('sales.*', 'taps.name as tap_name', 'taps.cluster_id as tap_cluster_id')
            ->first();

        if (!$sales) {
            return null;
        }

        $level = strtoupper(trim((string) ($sales->sales_level ?? 'SALES')));
        if (!in_array($level, ['SALES', 'SPV', 'BM', 'GM'], true)) {
            $level = 'SALES';
        }

        return [
            'user' => $user,
            'sales' => $sales,
            'level' => $level,
            'cluster_id' => (int) ($sales->tap_cluster_id ?? 0),
        ];
    }

    private function scopeLabelFor(string $level): string
    {
        return match ($level) {
            'SPV' => 'Piutang Tim Sales Binaan (1 TAP)',
            'BM' => 'Piutang Seluruh Sales (1 TAP)',
            'GM' => 'Piutang Seluruh Sales (1 Cluster)',
            default => 'Piutang Transaksi Anda',
        };
    }
}
