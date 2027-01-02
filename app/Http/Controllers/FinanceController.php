<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    /**
     * Terapkan filter hak akses wilayah & pilihan Cluster aktif pada query Piutang (AR).
     * Mendukung AR FISIK (sales_orders) maupun AR DEPOSIT (deposits / accounts_receivable.tap_id).
     */
    protected function applyArScope($query): void
    {
        $scope = TerritoryScope::for();
        if ($scope['is_full_access']) {
            return;
        }

        $tapIds = $scope['tap_ids'] ?? [];
        if (empty($tapIds)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->where(function ($q) use ($tapIds) {
            $q->whereIn('accounts_receivable.tap_id', $tapIds)
              ->orWhere(function ($sub) use ($tapIds) {
                  $sub->whereNull('accounts_receivable.tap_id')
                      ->where(function ($sub2) use ($tapIds) {
                          $sub2->whereIn('sales_orders.tap_id', $tapIds)
                               ->orWhereIn('customers.tap_id', $tapIds);
                      });
              });
        });

        if (!empty($scope['sales_id'])) {
            $salesId = (int) $scope['sales_id'];
            $query->where(function ($q) use ($salesId) {
                $q->where('accounts_receivable.sales_id', $salesId)
                  ->orWhere(function ($sub) use ($salesId) {
                      $sub->whereNull('accounts_receivable.sales_id')
                          ->where(function ($sub2) use ($salesId) {
                              $sub2->where('sales_orders.sales_id', $salesId)
                                   ->orWhere('customers.sales_id', $salesId);
                          });
                  });
            });
        }
    }

    /**
     * Terapkan filter hak akses wilayah & pilihan Cluster aktif pada query Pembayaran (TTK / BBM).
     * Membutuhkan tabel `payments`, `sales`, dan `customers` pada query.
     */
    protected function applyPaymentScope($query): void
    {
        $scope = TerritoryScope::for();
        if ($scope['is_full_access']) {
            return;
        }

        $tapIds = $scope['tap_ids'] ?? [];
        if (empty($tapIds)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->where(function ($q) use ($tapIds) {
            $q->whereIn('payments.tap_id', $tapIds)
              ->orWhere(function ($sub) use ($tapIds) {
                  $sub->whereNull('payments.tap_id')
                      ->where(function ($sub2) use ($tapIds) {
                          $sub2->whereIn('sales.tap_id', $tapIds)
                               ->orWhereIn('customers.tap_id', $tapIds);
                      });
              });
        });

        if (!empty($scope['sales_id'])) {
            $query->where('payments.sales_id', (int) $scope['sales_id']);
        }
    }

    /**
     * Cek apakah dokumen TTK berada dalam cakupan wilayah yang boleh diakses user saat ini.
     */
    protected function canAccessPayment(object $payment): bool
    {
        $scope = TerritoryScope::for();
        if ($scope['is_full_access']) {
            return true;
        }

        $tapId = $payment->tap_id ?? null;
        if (!$tapId && !empty($payment->sales_id)) {
            $tapId = DB::table('sales')->where('id', $payment->sales_id)->value('tap_id');
        }
        if (!$tapId && !empty($payment->customer_id)) {
            $tapId = DB::table('customers')->where('id', $payment->customer_id)->value('tap_id');
        }

        if (!$tapId || !TerritoryScope::canAccessTap((int) $tapId)) {
            return false;
        }

        if (!empty($scope['sales_id']) && !empty($payment->sales_id) && (int) $payment->sales_id !== (int) $scope['sales_id']) {
            return false;
        }

        return true;
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 15, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $arFilter = strtoupper(trim((string) $request->input('ar_filter', 'ALL')));
        $arSearch = trim((string) $request->input('ar_q', ''));

        $ttkFilter = strtoupper(trim((string) $request->input('ttk_filter', 'ALL')));
        $ttkSearch = trim((string) $request->input('ttk_q', ''));

        $bbmFilter = strtoupper(trim((string) $request->input('bbm_filter', 'ALL')));
        $bbmSearch = trim((string) $request->input('bbm_q', ''));

        // 1. Daftar Piutang Usaha (AR Fisik & AR Deposit) terfilter TerritoryScope + Server-Side Filter & Pagination
        $receivablesQuery = DB::table('accounts_receivable')
            ->join('customers', 'accounts_receivable.customer_id', '=', 'customers.id')
            ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('deposits', 'accounts_receivable.deposit_id', '=', 'deposits.id')
            ->leftJoin('sales', function ($join) {
                $join->on('sales.id', '=', DB::raw('COALESCE(accounts_receivable.sales_id, sales_orders.sales_id, deposits.sales_id)'));
            })
            ->select(
                'accounts_receivable.*',
                DB::raw("COALESCE(accounts_receivable.ar_category, 'FISIK') as ar_category"),
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.phone as customer_phone',
                DB::raw('COALESCE(deposits.nomor_rs, customers.nomor_rs) as customer_nomor_rs'),
                DB::raw('COALESCE(deposits.digipos_id, customers.digipos_id) as customer_digipos_id'),
                'sales.id as sales_id',
                'sales.name as sales_name',
                DB::raw('COALESCE(accounts_receivable.tap_id, sales.tap_id, customers.tap_id) as sales_tap_id'),
                DB::raw('COALESCE(sales_orders.doc_number, deposits.doc_number, accounts_receivable.ref_doc_number) as so_number'),
                DB::raw("COALESCE(sales_orders.channel, deposits.channel, 'WEB_ADMIN') as so_channel"),
                DB::raw('COALESCE(sales_orders.notes, deposits.notes) as so_notes')
            );
        $this->applyArScope($receivablesQuery);

        if ($arFilter === 'FISIK') {
            $receivablesQuery->whereRaw("COALESCE(accounts_receivable.ar_category, 'FISIK') = 'FISIK'");
        } elseif ($arFilter === 'DEPOSIT_LA') {
            $receivablesQuery->where('accounts_receivable.ar_category', 'DEPOSIT')
                ->where('accounts_receivable.deposit_type', 'LA');
        } elseif ($arFilter === 'DEPOSIT_FINPAY') {
            $receivablesQuery->where('accounts_receivable.ar_category', 'DEPOSIT')
                ->where('accounts_receivable.deposit_type', 'FINPAY');
        }

        if ($arSearch !== '') {
            $like = '%' . $arSearch . '%';
            $receivablesQuery->where(function ($q) use ($like) {
                $q->where('accounts_receivable.doc_number', 'like', $like)
                  ->orWhere('accounts_receivable.ref_doc_number', 'like', $like)
                  ->orWhere('sales_orders.doc_number', 'like', $like)
                  ->orWhere('deposits.doc_number', 'like', $like)
                  ->orWhere('customers.name', 'like', $like)
                  ->orWhere('customers.code', 'like', $like)
                  ->orWhere('sales.name', 'like', $like)
                  ->orWhere('accounts_receivable.status', 'like', $like);
            });
        }

        $receivablesRaw = $receivablesQuery
            ->orderBy('accounts_receivable.id', 'desc')
            ->paginate($perPage, ['*'], 'ar_page')
            ->withQueryString();

        // 2. Daftar Tanda Terima Kasir (TTK) terfilter TerritoryScope + Server-Side Filter & Pagination
        $paymentsQuery = DB::table('payments')
            ->leftJoin('customers', 'payments.customer_id', '=', 'customers.id')
            ->leftJoin('sales', 'payments.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'payments.tap_id', '=', 'taps.id')
            ->leftJoin('bank_receipts', function($join) {
                $join->on('payments.id', '=', 'bank_receipts.payment_id')
                     ->where('bank_receipts.status', '!=', 'VOID');
            })
            ->select(
                'payments.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'sales.name as sales_person_name',
                'taps.name as tap_name',
                'bank_receipts.doc_number as bbm_number',
                'bank_receipts.receipt_type as bbm_type',
                'bank_receipts.id as bbm_id',
                'bank_receipts.status as bbm_status'
            );
        $this->applyPaymentScope($paymentsQuery);

        if ($ttkFilter === 'FISIK') {
            $paymentsQuery->whereRaw("COALESCE(payments.payment_category, 'FISIK') = 'FISIK'");
        } elseif ($ttkFilter === 'DEPOSIT_LA') {
            $paymentsQuery->where('payments.payment_category', 'DEPOSIT')
                ->where('payments.deposit_type', 'LA');
        } elseif ($ttkFilter === 'DEPOSIT_FINPAY') {
            $paymentsQuery->where('payments.payment_category', 'DEPOSIT')
                ->where('payments.deposit_type', 'FINPAY');
        } elseif ($ttkFilter === 'CAMPURAN') {
            $paymentsQuery->where(function ($q) {
                $q->where('payments.payment_category', 'CAMPURAN')
                  ->orWhere('payments.deposit_type', 'MIXED');
            });
        }

        if ($ttkSearch !== '') {
            $like = '%' . $ttkSearch . '%';
            $paymentsQuery->where(function ($q) use ($like) {
                $q->where('payments.doc_number', 'like', $like)
                  ->orWhere('customers.name', 'like', $like)
                  ->orWhere('customers.code', 'like', $like)
                  ->orWhere('sales.name', 'like', $like)
                  ->orWhere('bank_receipts.doc_number', 'like', $like)
                  ->orWhere('payments.payment_method', 'like', $like);
            });
        }

        $paymentsRaw = $paymentsQuery
            ->orderBy('payments.id', 'desc')
            ->paginate($perPage, ['*'], 'ttk_page')
            ->withQueryString();

        // 3. Daftar Bukti Bank Masuk (BBM) terfilter TerritoryScope + Server-Side Filter & Pagination
        $hasBbmNotesCol = \Illuminate\Support\Facades\Schema::hasColumn('bank_receipts', 'notes');
        $bbmNotesSelect = $hasBbmNotesCol
            ? "COALESCE(NULLIF(bank_receipts.notes, ''), NULLIF(payments.notes, '')) as bbm_notes"
            : "NULLIF(payments.notes, '') as bbm_notes";

        $bankReceiptsQuery = DB::table('bank_receipts')
            ->leftJoin('payments', 'bank_receipts.payment_id', '=', 'payments.id')
            ->leftJoin('sales', 'payments.sales_id', '=', 'sales.id')
            ->leftJoin('customers', 'payments.customer_id', '=', 'customers.id')
            ->select(
                'bank_receipts.*',
                'payments.doc_number as ttk_number',
                DB::raw("COALESCE(payments.payment_category, 'FISIK') as payment_category"),
                'payments.deposit_type as payment_deposit_type',
                'payments.payment_method',
                'payments.cashier_name',
                'payments.notes as payment_notes',
                DB::raw($bbmNotesSelect),
                'customers.name as customer_name'
            );
        $this->applyPaymentScope($bankReceiptsQuery);

        if (in_array($bbmFilter, ['TUNAI', 'NON_TUNAI'], true)) {
            $bankReceiptsQuery->where('bank_receipts.receipt_type', $bbmFilter);
        }

        if ($bbmSearch !== '') {
            $like = '%' . $bbmSearch . '%';
            $bankReceiptsQuery->where(function ($q) use ($like) {
                $q->where('bank_receipts.doc_number', 'like', $like)
                  ->orWhere('payments.doc_number', 'like', $like)
                  ->orWhere('customers.name', 'like', $like)
                  ->orWhere('bank_receipts.bank_name', 'like', $like)
                  ->orWhere('bank_receipts.account_number', 'like', $like);
            });
        }

        $bankReceiptsRaw = $bankReceiptsQuery
            ->orderBy('bank_receipts.id', 'desc')
            ->paginate($perPage, ['*'], 'bbm_page')
            ->withQueryString();

        // 4. Daftar TTK Tunai yang Belum Disetorkan ke Bank (Pending BBM Tunai) terfilter TerritoryScope
        $pendingCashQuery = DB::table('payments')
            ->leftJoin('sales', 'payments.sales_id', '=', 'sales.id')
            ->leftJoin('customers', 'payments.customer_id', '=', 'customers.id')
            ->leftJoin('bank_receipts', function ($join) {
                $join->on('payments.id', '=', 'bank_receipts.payment_id')
                     ->where('bank_receipts.status', '!=', 'VOID');
            })
            ->where('payments.payment_method', 'CASH')
            ->where('payments.status', '!=', 'VOID')
            ->whereNull('bank_receipts.id')
            ->select(
                'payments.*',
                'customers.name as customer_name',
                'customers.code as customer_code'
            )
            ->orderBy('payments.id', 'asc');
        $this->applyPaymentScope($pendingCashQuery);
        $pendingCashTtk = $pendingCashQuery->get();

        // Ambil alokasi AR hanya untuk payment_id yang tampil di halaman aktif + pendingCashTtk (jauh lebih ringan!)
        $paymentIds = collect($paymentsRaw->items())->pluck('id')
            ->merge(collect($bankReceiptsRaw->items())->pluck('payment_id'))
            ->merge($pendingCashTtk->pluck('id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $allocationsByPayment = [];
        if (!empty($paymentIds)) {
            $allocations = DB::table('payment_allocations')
                ->join('accounts_receivable', 'payment_allocations.accounts_receivable_id', '=', 'accounts_receivable.id')
                ->leftJoin('customers', 'accounts_receivable.customer_id', '=', 'customers.id')
                ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
                ->leftJoin('deposits', 'accounts_receivable.deposit_id', '=', 'deposits.id')
                ->leftJoin('sales', function ($join) {
                    $join->on('sales.id', '=', DB::raw('COALESCE(accounts_receivable.sales_id, sales_orders.sales_id, deposits.sales_id)'));
                })
                ->whereIn('payment_allocations.payment_id', $paymentIds)
                ->select(
                    'payment_allocations.*',
                    'accounts_receivable.doc_number as ar_number',
                    DB::raw("COALESCE(accounts_receivable.ar_category, 'FISIK') as ar_category"),
                    'accounts_receivable.deposit_type as ar_deposit_type',
                    'accounts_receivable.total_amount as invoice_total',
                    'accounts_receivable.status as ar_status',
                    'customers.name as customer_name',
                    'customers.code as customer_code',
                    DB::raw('COALESCE(sales_orders.doc_number, deposits.doc_number, accounts_receivable.ref_doc_number) as so_number'),
                    DB::raw("COALESCE(sales_orders.channel, deposits.channel, 'WEB_ADMIN') as so_channel"),
                    DB::raw('COALESCE(sales_orders.notes, deposits.notes) as so_notes'),
                    'sales.name as sales_name'
                )
                ->get();

            foreach ($allocations as $alloc) {
                $allocationsByPayment[$alloc->payment_id][] = $alloc;
            }
        }

        foreach ($paymentsRaw as $payment) {
            $payment->allocations = $allocationsByPayment[$payment->id] ?? [];
            $payment->ar_count = count($payment->allocations);
            $salesNames = collect($payment->allocations)->pluck('sales_name')->filter()->unique()->values()->all();
            $payment->sales_summary = $payment->sales_person_name ?: (!empty($salesNames) ? implode(', ', $salesNames) : '-');
            if (!$payment->customer_name && !empty($payment->allocations)) {
                $custNames = collect($payment->allocations)->pluck('customer_name')->filter()->unique()->values()->all();
                $payment->customer_name = count($custNames) > 1 ? count($custNames) . ' Toko (Multi-Outlet)' : ($custNames[0] ?? '-');
            }
        }

        foreach ($bankReceiptsRaw as $bbm) {
            $bbm->allocations = $allocationsByPayment[$bbm->payment_id] ?? [];
            $bbm->ar_count = count($bbm->allocations);
            $salesNames = collect($bbm->allocations)->pluck('sales_name')->filter()->unique()->values()->all();
            $bbm->sales_summary = !empty($salesNames) ? implode(', ', $salesNames) : '-';
            if (!$bbm->customer_name && !empty($bbm->allocations)) {
                $custNames = collect($bbm->allocations)->pluck('customer_name')->filter()->unique()->values()->all();
                $bbm->customer_name = count($custNames) > 1 ? count($custNames) . ' Toko' : ($custNames[0] ?? '-');
            }
        }

        foreach ($pendingCashTtk as $pct) {
            $pct->allocations = $allocationsByPayment[$pct->id] ?? [];
            $pct->ar_count = count($pct->allocations);
            $salesNames = collect($pct->allocations)->pluck('sales_name')->filter()->unique()->values()->all();
            $pct->sales_summary = !empty($salesNames) ? implode(', ', $salesNames) : '-';
            if (!$pct->customer_name && !empty($pct->allocations)) {
                $custNames = collect($pct->allocations)->pluck('customer_name')->filter()->unique()->values()->all();
                $pct->customer_name = count($custNames) > 1 ? count($custNames) . ' Toko' : ($custNames[0] ?? '-');
            }
        }

        // 5. Daftar Master TAP yang dapat diakses user sesuai wewenang wilayah
        $accessibleTaps = TerritoryScope::applyTapScope(
            DB::table('taps')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->where('taps.status', 'ACTIVE')
                ->select('taps.id', 'taps.name', 'taps.code', 'taps.cluster_id', 'clusters.name as cluster_name')
                ->orderBy('taps.name'),
            'taps.id'
        )->get();

        // 6. Daftar Semua Sales Aktif (beserta tap_id miliknya)
        $accessibleSales = TerritoryScope::applyTapScope(
            DB::table('sales')
                ->where('sales.status', 'ACTIVE')
                ->select('sales.id', 'sales.name', 'sales.code', 'sales.tap_id')
                ->orderBy('sales.name'),
            'sales.tap_id'
        )->get();

        // 7. Daftar Seluruh Outstanding AR (Belum Lunas: FISIK & DEPOSIT) terfilter TerritoryScope
        $unpaidArQuery = DB::table('accounts_receivable')
            ->join('customers', 'accounts_receivable.customer_id', '=', 'customers.id')
            ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('deposits', 'accounts_receivable.deposit_id', '=', 'deposits.id')
            ->leftJoin('sales', function ($join) {
                $join->on('sales.id', '=', DB::raw('COALESCE(accounts_receivable.sales_id, sales_orders.sales_id, deposits.sales_id)'));
            })
            ->leftJoin('taps', function ($join) {
                $join->on('taps.id', '=', DB::raw('COALESCE(accounts_receivable.tap_id, sales.tap_id, customers.tap_id)'));
            })
            ->where('accounts_receivable.status', '!=', 'PAID')
            ->where('accounts_receivable.balance_amount', '>', 0)
            ->select(
                'accounts_receivable.*',
                DB::raw("COALESCE(accounts_receivable.ar_category, 'FISIK') as ar_category"),
                'customers.name as customer_name',
                'customers.code as customer_code',
                DB::raw('COALESCE(deposits.nomor_rs, customers.nomor_rs) as customer_nomor_rs'),
                DB::raw('COALESCE(deposits.digipos_id, customers.digipos_id) as customer_digipos_id'),
                DB::raw('COALESCE(sales_orders.doc_number, deposits.doc_number, accounts_receivable.ref_doc_number) as so_number'),
                DB::raw("COALESCE(sales_orders.channel, deposits.channel, 'WEB_ADMIN') as so_channel"),
                DB::raw('COALESCE(sales_orders.notes, deposits.notes) as so_notes'),
                'sales.id as sales_id',
                'sales.name as sales_name',
                DB::raw('COALESCE(accounts_receivable.tap_id, sales.tap_id, customers.tap_id) as sales_tap_id'),
                'taps.name as tap_name'
            )
            ->orderBy('accounts_receivable.id', 'asc');
        $this->applyArScope($unpaidArQuery);
        $unpaidReceivables = $unpaidArQuery->get();

        $customerIdsWithUnpaid = $unpaidReceivables->pluck('customer_id')->unique()->values()->all();
        $customersWithUnpaidAr = !empty($customerIdsWithUnpaid)
            ? DB::table('customers')
                ->whereIn('id', $customerIdsWithUnpaid)
                ->orderBy('name')
                ->get()
            : collect();

        // 8. Master Rekening Bank Perusahaan Aktif (untuk pilihan setor kas BBM & transfer TTK)
        $companyBanks = DB::table('company_banks')
            ->where('status', 'ACTIVE')
            ->where('account_type', 'BANK')
            ->orderBy('bank_name')
            ->get();

        return view('finance.index', [
            'receivables' => $receivablesRaw,
            'payments' => $paymentsRaw,
            'bankReceipts' => $bankReceiptsRaw,
            'pendingCashTtk' => $pendingCashTtk,
            'unpaidReceivables' => $unpaidReceivables,
            'customersWithUnpaidAr' => $customersWithUnpaidAr,
            'accessibleTaps' => $accessibleTaps,
            'accessibleSales' => $accessibleSales,
            'companyBanks' => $companyBanks,
            'perPage' => $perPage,
            'arFilter' => $arFilter,
            'arSearch' => $arSearch,
            'ttkFilter' => $ttkFilter,
            'ttkSearch' => $ttkSearch,
            'bbmFilter' => $bbmFilter,
            'bbmSearch' => $bbmSearch,
        ]);
    }

    public function storeTtk(Request $request)
    {
        $tapId = (int)$request->input('tap_id');
        $salesId = (int)$request->input('sales_id');
        $customerId = $request->input('customer_id') ? (int)$request->input('customer_id') : null;
        $paymentDate = $request->input('payment_date', date('Y-m-d'));
        $paymentMethod = $request->input('payment_method', 'CASH');

        // Validasi tanggal pembayaran TTK: backdate maksimal 7 hari & tidak boleh tanggal masa depan
        try {
            $parsedDate = \Carbon\Carbon::parse($paymentDate)->startOfDay();
            $today = \Carbon\Carbon::today();
            $minDate = $today->copy()->subDays(7);
            if ($parsedDate->lt($minDate) || $parsedDate->gt($today)) {
                return redirect()->back()->withInput()->with(
                    'error',
                    'Tanggal pembayaran TTK tidak valid! Backdate maksimal 7 hari (' . $minDate->format('d M Y') . ' s/d ' . $today->format('d M Y') . ').'
                );
            }
            $paymentDate = $parsedDate->toDateString();
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Format tanggal pembayaran TTK tidak valid!');
        }
        $cashierName = $request->input('cashier_name') ?: (auth()->user()->name ?? 'Kasir');
        $bankName = $request->input('bank_name', 'BCA Operasional TAP');
        $accountNumber = $request->input('account_number', '711-0988-234');
        $notes = $request->input('notes', 'Pelunasan Faktur Piutang via TTK');

        $allocationsInput = $request->input('allocations', []);

        if (!$tapId) {
            return redirect()->back()->with('error', 'Silakan tentukan TAP terlebih dahulu!');
        }

        if (!TerritoryScope::canAccessTap($tapId)) {
            return redirect()->back()->with('error', 'Akses ditolak: Anda tidak memiliki wewenang pada TAP ini!');
        }

        if (!$salesId) {
            return redirect()->back()->with('error', 'Silakan pilih Sales penanggung jawab terlebih dahulu!');
        }

        // Filter alokasi yang memiliki nominal bayar > 0
        $validAllocations = [];
        $totalPayAmount = 0;

        foreach ($allocationsInput as $arId => $row) {
            $payAmt = isset($row['amount']) ? (float)$row['amount'] : 0;
            if ($payAmt > 0) {
                $validAllocations[$arId] = $payAmt;
                $totalPayAmount += $payAmt;
            }
        }

        if (empty($validAllocations)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 faktur AR dan masukkan nominal pembayaran yang valid!');
        }

        DB::beginTransaction();
        try {
            // Ambil data AR terpilih dengan lock for update
            $arRecords = DB::table('accounts_receivable')
                ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
                ->leftJoin('customers', 'accounts_receivable.customer_id', '=', 'customers.id')
                ->whereIn('accounts_receivable.id', array_keys($validAllocations))
                ->select(
                    'accounts_receivable.*',
                    'sales_orders.tap_id as so_tap_id',
                    'customers.tap_id as cust_tap_id'
                )
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validasi saldo & wewenang wilayah masing-masing AR + deteksi kategori TTK otomatis (FISIK / DEPOSIT / CAMPURAN)
            $hasFisik = false;
            $depositTypesFound = [];

            foreach ($validAllocations as $arId => $payAmt) {
                if (!isset($arRecords[$arId])) {
                    throw new \Exception("Faktur AR ID #{$arId} tidak valid.");
                }

                $ar = $arRecords[$arId];
                $arTapId = $ar->tap_id ?: ($ar->so_tap_id ?: $ar->cust_tap_id);
                if ($arTapId && !TerritoryScope::canAccessTap((int) $arTapId)) {
                    throw new \Exception("Akses ditolak: Faktur [{$ar->doc_number}] berada di luar cakupan wilayah/cluster Anda.");
                }

                if ($ar->status === 'PAID' || (float)$ar->balance_amount <= 0) {
                    throw new \Exception("Faktur [{$ar->doc_number}] sudah lunas sebelumnya.");
                }

                if ($payAmt > (float)$ar->balance_amount) {
                    throw new \Exception("Nominal bayar untuk [{$ar->doc_number}] sebesar Rp " . number_format($payAmt, 0, ',', '.') . " melebihi sisa piutang (Sisa: Rp " . number_format($ar->balance_amount, 0, ',', '.') . ").");
                }

                $arCat = strtoupper((string) ($ar->ar_category ?? 'FISIK'));
                if ($arCat === 'DEPOSIT') {
                    $dt = strtoupper((string) ($ar->deposit_type ?? ''));
                    $depositTypesFound[$dt !== '' ? $dt : 'LA'] = true;
                } else {
                    $hasFisik = true;
                }
            }

            $uniqueDepTypes = array_keys($depositTypesFound);
            if ($hasFisik && !empty($uniqueDepTypes)) {
                $paymentCategory = 'CAMPURAN';
                $depositType = null;
            } elseif (!empty($uniqueDepTypes)) {
                $paymentCategory = 'DEPOSIT';
                $depositType = count($uniqueDepTypes) === 1 ? $uniqueDepTypes[0] : 'MIXED';
            } else {
                $paymentCategory = 'FISIK';
                $depositType = null;
            }

            // 1. Terbitkan Dokumen Tanda Terima Kasir (TTK)
            $ttkNum = \App\Services\DocumentNumberService::generate('TTK', 'payments', ['tap_id' => $tapId], $paymentDate);

            $primaryArId = array_key_first($validAllocations);
            $primaryAr = $arRecords[$primaryArId];
            if (!$customerId) {
                $customerId = $primaryAr->customer_id;
            }

            $paymentId = DB::table('payments')->insertGetId(\App\Services\AuditStamp::onCreateTx('payments', [
                'doc_type' => 'TTK',
                'payment_category' => $paymentCategory,
                'deposit_type' => $depositType,
                'doc_number' => $ttkNum,
                'ref_doc_type' => 'AR',
                'ref_doc_number' => count($validAllocations) === 1 ? $primaryAr->doc_number : 'MULTI-AR (' . count($validAllocations) . ' Faktur)',
                'tap_id' => $tapId,
                'sales_id' => $salesId,
                'accounts_receivable_id' => count($validAllocations) === 1 ? $primaryAr->id : null,
                'customer_id' => $customerId,
                'payment_date' => $paymentDate,
                'payment_method' => $paymentMethod,
                'amount' => $totalPayAmount,
                'cashier_name' => $cashierName,
                'notes' => $notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // 2. Terbitkan Dokumen Bukti Bank Masuk (BBM) HANYA untuk Non-Tunai
            // Jika TUNAI (CASH), BBM Tunai diterbitkan terpisah pada saat kas disetorkan ke bank
            $bbmNum = null;
            $receiptType = null;

            if ($paymentMethod !== 'CASH') {
                $bbmNum = \App\Services\DocumentNumberService::generate('BBM', 'bank_receipts', ['tap_id' => $tapId], $paymentDate);
                $receiptType = 'NON_TUNAI';

                $finalBankName = $bankName;
                $finalAccountNum = $accountNumber;

                DB::table('bank_receipts')->insert(\App\Services\AuditStamp::onCreateTx('bank_receipts', [
                    'doc_type' => 'BBM',
                    'doc_number' => $bbmNum,
                    'receipt_type' => $receiptType,
                    'ref_doc_type' => 'TTK',
                    'ref_doc_number' => $ttkNum,
                    'payment_id' => $paymentId,
                    'bank_name' => $finalBankName,
                    'account_number' => $finalAccountNum,
                    'receipt_date' => $paymentDate,
                    'amount' => $totalPayAmount,
                    'status' => 'VERIFIED',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            // 3. Simpan Alokasi Pembayaran Multi-AR dan Update Saldo AR
            $fullyPaidCount = 0;
            $partialPaidCount = 0;

            foreach ($validAllocations as $arId => $payAmt) {
                $ar = $arRecords[$arId];
                $balanceBefore = (float)$ar->balance_amount;
                $newPaid = (float)$ar->paid_amount + $payAmt;
                $newBalance = max(0, $balanceBefore - $payAmt);
                $newStatus = $newBalance <= 0 ? 'PAID' : 'PARTIAL';

                if ($newStatus === 'PAID') {
                    $fullyPaidCount++;
                } else {
                    $partialPaidCount++;
                }

                // Catat detail alokasi
                DB::table('payment_allocations')->insert(\App\Services\AuditStamp::onCreateTx('payment_allocations', [
                    'payment_id' => $paymentId,
                    'accounts_receivable_id' => $ar->id,
                    'amount' => $payAmt,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $newBalance,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));

                // Update saldo AR
                DB::table('accounts_receivable')->where('id', $ar->id)->update(\App\Services\AuditStamp::onUpdateTx('accounts_receivable', [
                    'paid_amount' => $newPaid,
                    'balance_amount' => $newBalance,
                    'status' => $newStatus,
                    'updated_at' => now(),
                ]));

                // Jika AR sudah lunas dan terhubung ke SO, periksa apakah SO bisa di-complete
                if ($newStatus === 'PAID' && $ar->sales_order_id) {
                    $hasUnpaidSibling = DB::table('accounts_receivable')
                        ->where('sales_order_id', $ar->sales_order_id)
                        ->where('status', '!=', 'PAID')
                        ->exists();

                    if (!$hasUnpaidSibling) {
                        DB::table('sales_orders')->where('id', $ar->sales_order_id)->update(\App\Services\AuditStamp::onUpdateTx('sales_orders', [
                            'status' => 'COMPLETED',
                            'updated_at' => now(),
                        ]));
                    }
                }
            }

            DB::commit();

            \App\Services\ActivityLogger::log(
                'FINANCE',
                'CREATE_TTK',
                "Menerbitkan TTK {$ttkNum} ({$paymentCategory}, {$paymentMethod}) senilai Rp " . number_format($totalPayAmount, 0, ',', '.') . " untuk " . count($validAllocations) . " faktur AR" . ($bbmNum ? " + BBM {$bbmNum}" : '') . ".",
                $ttkNum,
                'INFO',
                null,
                [
                    'kategori' => $paymentCategory . ($depositType ? " ({$depositType})" : ''),
                    'metode' => $paymentMethod,
                    'nominal' => 'Rp ' . number_format($totalPayAmount, 0, ',', '.'),
                    'jumlah_ar' => count($validAllocations),
                    'no_bbm' => $bbmNum ?: '-',
                ]
            );

            if ($paymentMethod === 'CASH') {
                $summaryMsg = "Tanda Terima Kasir Tunai [{$ttkNum}] senilai Rp " . number_format($totalPayAmount, 0, ',', '.') . " berhasil disimpan! Uang kas fisik tersimpan di brankas/kasir TAP. Silakan terbitkan Bukti Bank Masuk (BBM Tunai) pada tab BBM saat uang kas disetorkan ke bank.";
                return redirect()->route('finance.index', ['tab' => 'TTK'])->with('success', $summaryMsg);
            } else {
                $summaryMsg = "Tanda Terima Kasir [{$ttkNum}] dan Bukti Bank Masuk Non-Tunai [{$bbmNum}] senilai Rp " . number_format($totalPayAmount, 0, ',', '.') . " berhasil diterbitkan! (" . count($validAllocations) . " Faktur AR diproses: {$fullyPaidCount} Lunas, {$partialPaidCount} Partial).";
                return redirect()->route('finance.index', ['tab' => 'BBM'])->with('success', $summaryMsg);
            }

        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses pembayaran: ' . $e->getMessage());
        }
    }

    public function storeBbmTunai(Request $request)
    {
        $paymentIds = $request->input('payment_ids', []);
        if (!is_array($paymentIds) || empty($paymentIds)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 Tanda Terima Kasir (TTK Tunai) untuk disetorkan ke bank!');
        }

        $bankName = $request->input('bank_name', 'BCA Operasional TAP');
        $accountNumber = $request->input('account_number', '711-0988-234');
        $receiptDate = $request->input('receipt_date', date('Y-m-d'));
        $depositNotes = $request->input('notes', 'Setoran Kasir Tunai ke Rekening Bank');

        DB::beginTransaction();
        try {
            $payments = DB::table('payments')
                ->whereIn('id', $paymentIds)
                ->where('payment_method', 'CASH')
                ->lockForUpdate()
                ->get();

            if ($payments->isEmpty()) {
                throw new \Exception('Data TTK Tunai tidak ditemukan atau tidak valid.');
            }

            foreach ($payments as $pRow) {
                if (!$this->canAccessPayment($pRow)) {
                    throw new \Exception("Akses ditolak: TTK [{$pRow->doc_number}] berada di luar cakupan wilayah/cluster Anda.");
                }
            }

            // Periksa apakah ada TTK yang sudah dibuatkan BBM aktif sebelumnya
            $alreadyBbm = DB::table('bank_receipts')
                ->whereIn('payment_id', $payments->pluck('id'))
                ->where('status', '!=', 'VOID')
                ->pluck('payment_id')
                ->toArray();

            if (!empty($alreadyBbm)) {
                throw new \Exception('Salah satu atau lebih TTK Tunai terpilih sudah pernah diterbitkan Bukti Bank Masuk.');
            }

            $createdBbmList = [];
            $totalDepositAmount = 0;
            $hasBbmNotesCol = \Illuminate\Support\Facades\Schema::hasColumn('bank_receipts', 'notes');
            $bbmNotes = trim((string) $request->input('notes', ''));

            foreach ($payments as $payment) {
                $bbmNum = \App\Services\DocumentNumberService::generate('BBM', 'bank_receipts', ['tap_id' => $payment->tap_id], $receiptDate);

                $bbmInsert = [
                    'doc_type' => 'BBM',
                    'doc_number' => $bbmNum,
                    'receipt_type' => 'TUNAI',
                    'ref_doc_type' => 'TTK',
                    'ref_doc_number' => $payment->doc_number,
                    'payment_id' => $payment->id,
                    'bank_name' => $bankName,
                    'account_number' => $accountNumber,
                    'receipt_date' => $receiptDate,
                    'amount' => $payment->amount,
                    'status' => 'VERIFIED',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($hasBbmNotesCol) {
                    $bbmInsert['notes'] = $bbmNotes !== '' ? $bbmNotes : null;
                }

                DB::table('bank_receipts')->insert(\App\Services\AuditStamp::onCreateTx('bank_receipts', $bbmInsert));

                $createdBbmList[] = $bbmNum;
                $totalDepositAmount += (float)$payment->amount;
            }

            DB::commit();

            $bbmStr = implode(', ', $createdBbmList);

            \App\Services\ActivityLogger::log(
                'FINANCE',
                'CREATE_BBM',
                "Menerbitkan BBM Tunai [{$bbmStr}] senilai total Rp " . number_format($totalDepositAmount, 0, ',', '.') . " ke {$bankName} ({$accountNumber}).",
                $createdBbmList[0] ?? null,
                'INFO',
                null,
                [
                    'dokumen_bbm' => $bbmStr,
                    'bank' => "{$bankName} ({$accountNumber})",
                    'total_setoran' => 'Rp ' . number_format($totalDepositAmount, 0, ',', '.'),
                ]
            );

            $msg = "Setoran Kas ke Bank Berhasil! Bukti Bank Masuk Tunai [{$bbmStr}] senilai total Rp " . number_format($totalDepositAmount, 0, ',', '.') . " berhasil diterbitkan ke rekening {$bankName} ({$accountNumber}).";
            return redirect()->route('finance.index', ['tab' => 'BBM'])->with('success', $msg);

        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menerbitkan BBM Tunai: ' . $e->getMessage());
        }
    }

    public function printKwitansi($id)
    {
        $payment = DB::table('payments')
            ->join('customers', 'payments.customer_id', '=', 'customers.id')
            ->where('payments.id', $id)
            ->select(
                'payments.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.phone as customer_phone',
                'customers.address as customer_address'
            )
            ->first();

        if (!$payment) abort(404);
        if (!$this->canAccessPayment($payment)) {
            abort(403, 'Akses ditolak: Dokumen kwitansi berada di luar wilayah wewenang Anda!');
        }

        $bbm = DB::table('bank_receipts')->where('payment_id', $payment->id)->first();

        $allocations = DB::table('payment_allocations')
            ->join('accounts_receivable', 'payment_allocations.accounts_receivable_id', '=', 'accounts_receivable.id')
            ->leftJoin('sales_orders', 'accounts_receivable.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('deposits', 'accounts_receivable.deposit_id', '=', 'deposits.id')
            ->leftJoin('sales', function ($join) {
                $join->on('sales.id', '=', DB::raw('COALESCE(accounts_receivable.sales_id, sales_orders.sales_id, deposits.sales_id)'));
            })
            ->where('payment_allocations.payment_id', $payment->id)
            ->select(
                'payment_allocations.*',
                'accounts_receivable.doc_number as ar_number',
                DB::raw("COALESCE(accounts_receivable.ar_category, 'FISIK') as ar_category"),
                'accounts_receivable.deposit_type as ar_deposit_type',
                'accounts_receivable.due_date as ar_due_date',
                'accounts_receivable.total_amount as invoice_total',
                'accounts_receivable.status as ar_status',
                DB::raw('COALESCE(sales_orders.doc_number, deposits.doc_number, accounts_receivable.ref_doc_number) as so_number'),
                DB::raw("COALESCE(sales_orders.channel, deposits.channel, 'WEB_ADMIN') as so_channel"),
                'sales.name as sales_name'
            )
            ->get();

        return view('finance.print-kwitansi', compact('payment', 'bbm', 'allocations'));
    }

    /**
     * Membatalkan / Void Bukti Bank Masuk (BBM):
     * - Status BBM berubah menjadi VOID.
     * - TTK terkait kembali ke status belum disetor ke bank (belum ada BBM).
     */
    public function voidBbm(Request $request, $id)
    {
        $bbm = DB::table('bank_receipts')->where('id', $id)->first();
        if (!$bbm) {
            return redirect()->back()->with('error', 'Dokumen BBM tidak ditemukan!');
        }

        if ($bbm->payment_id) {
            $linkedPayment = DB::table('payments')->where('id', $bbm->payment_id)->first();
            if ($linkedPayment && !$this->canAccessPayment($linkedPayment)) {
                return redirect()->back()->with('error', 'Akses ditolak: Dokumen BBM berada di luar cakupan wilayah/cluster Anda!');
            }
        }

        if ($bbm->status === 'VOID') {
            return redirect()->back()->with('error', 'Dokumen BBM sudah dibatalkan (VOID) sebelumnya!');
        }

        DB::beginTransaction();
        try {
            DB::table('bank_receipts')->where('id', $id)->update(\App\Services\AuditStamp::onUpdateTx('bank_receipts', [
                'status' => 'VOID',
                'updated_at' => now(),
            ]));

            DB::commit();

            \App\Services\ActivityLogger::log(
                'FINANCE',
                'VOID_BBM',
                "Melakukan VOID Bukti Bank Masuk {$bbm->doc_number} senilai Rp " . number_format((float) $bbm->amount, 0, ',', '.') . ".",
                $bbm->doc_number,
                'CRITICAL',
                ['status' => $bbm->status],
                ['status' => 'VOID']
            );

            return redirect()->route('finance.index', ['tab' => 'BBM'])
                ->with('success', "Bukti Bank Masuk [{$bbm->doc_number}] berhasil di-VOID (Dibatalkan). TTK terkait kini dapat diproses atau di-VOID.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal membatalkan BBM: ' . $e->getMessage());
        }
    }

    /**
     * Membatalkan / Void Tanda Terima Kasir (TTK):
     * - SYARAT: Tidak boleh masih memiliki BBM aktif (BBM harus di-void terlebih dahulu).
     * - EFEK:
     *   1. Mengembalikan saldo dan status piutang AR ke kondisi semula (sebelum dibayar).
     *   2. Menghapus / menandai VOID alokasi pembayaran.
     *   3. Mengubah status TTK menjadi VOID.
     *   4. Faktur AR yang kembali UNPAID kini dapat di-VOID bersama SO/GD jika diperlukan.
     */
    public function voidTtk(Request $request, $id)
    {
        $payment = DB::table('payments')->where('id', $id)->first();
        if (!$payment) {
            return redirect()->back()->with('error', 'Dokumen TTK tidak ditemukan!');
        }

        if (!$this->canAccessPayment($payment)) {
            return redirect()->back()->with('error', 'Akses ditolak: Dokumen TTK berada di luar cakupan wilayah/cluster Anda!');
        }

        if ($payment->status === 'VOID') {
            return redirect()->back()->with('error', 'Dokumen TTK sudah dibatalkan (VOID) sebelumnya!');
        }

        // Cek apakah TTK masih terhubung ke BBM yang AKTIF (status bukan VOID)
        $activeBbm = DB::table('bank_receipts')
            ->where('payment_id', $payment->id)
            ->where('status', '!=', 'VOID')
            ->first();

        if ($activeBbm) {
            return redirect()->back()->with('error', "Gagal Void: TTK [{$payment->doc_number}] masih terhubung ke Bukti Bank Masuk aktif [{$activeBbm->doc_number}]! Silakan batalkan (VOID) BBM terlebih dahulu pada tab Bank Masuk.");
        }

        $allocations = DB::table('payment_allocations')->where('payment_id', $payment->id)->get();

        DB::beginTransaction();
        try {
            // 1. Kembalikan saldo masing-masing AR yang dialokasikan
            foreach ($allocations as $alloc) {
                $ar = DB::table('accounts_receivable')->where('id', $alloc->accounts_receivable_id)->first();
                if ($ar) {
                    $newPaid = max(0, (float)$ar->paid_amount - (float)$alloc->amount);
                    $newBalance = (float)$ar->total_amount - $newPaid;
                    $newStatus = $newPaid <= 0 ? 'UNPAID' : 'PARTIAL';

                    DB::table('accounts_receivable')->where('id', $ar->id)->update(\App\Services\AuditStamp::onUpdateTx('accounts_receivable', [
                        'paid_amount' => $newPaid,
                        'balance_amount' => $newBalance,
                        'status' => $newStatus,
                        'updated_at' => now(),
                    ]));
                }
            }

            // 2. Ubah status TTK menjadi VOID
            DB::table('payments')->where('id', $id)->update(\App\Services\AuditStamp::onUpdateTx('payments', [
                'status' => 'VOID',
                'notes' => trim(($payment->notes ? $payment->notes . ' | ' : '') . 'DIBATALKAN (VOID) pada ' . now()->format('d/m/Y H:i')),
                'updated_at' => now(),
            ]));

            DB::commit();

            \App\Services\ActivityLogger::log(
                'FINANCE',
                'VOID_TTK',
                "Melakukan VOID Tanda Terima Kasir {$payment->doc_number} senilai Rp " . number_format((float) $payment->amount, 0, ',', '.') . ".",
                $payment->doc_number,
                'CRITICAL',
                ['status' => $payment->status],
                ['status' => 'VOID']
            );

            return redirect()->route('finance.index', ['tab' => 'PAYMENTS'])
                ->with('success', "Tanda Terima Kasir [{$payment->doc_number}] berhasil di-VOID. Saldo piutang (AR) telah dikembalikan ke kondisi belum lunas.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal membatalkan TTK: ' . $e->getMessage());
        }
    }
}
