<?php

namespace App\Http\Controllers;

use App\Services\TerritoryScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepositController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', date('Y-m-01'));
        $endDate = $request->input('end_date', date('Y-m-d'));
        $depositType = $request->input('deposit_type', 'ALL'); // ALL | LA | FINPAY
        $arStatus = $request->input('ar_status', 'ALL'); // ALL | OUTSTANDING | PAID
        $statusFilter = $request->input('status', 'ALL'); // ALL | CONFIRMED | VOID
        $tapId = $request->input('tap_id', '');
        $salesId = $request->input('sales_id', '');
        $search = trim((string) $request->input('search', ''));

        $scope = TerritoryScope::for();

        // Master TAP & Sales sesuai hak akses wilayah user
        $accessibleTaps = TerritoryScope::applyTapScope(
            DB::table('taps')
                ->join('clusters', 'taps.cluster_id', '=', 'clusters.id')
                ->where('taps.status', 'ACTIVE')
                ->select('taps.id', 'taps.name', 'taps.code', 'taps.cluster_id', 'clusters.name as cluster_name')
                ->orderBy('taps.name'),
            'taps.id'
        )->get();

        $accessibleSalesQuery = DB::table('sales')
            ->where('sales.status', 'ACTIVE')
            ->select('sales.id', 'sales.name', 'sales.code', 'sales.tap_id')
            ->orderBy('sales.name');
        TerritoryScope::applyTapScope($accessibleSalesQuery, 'sales.tap_id');
        if (!empty($scope['sales_id'])) {
            $accessibleSalesQuery->where('sales.id', (int) $scope['sales_id']);
        }
        $accessibleSales = $accessibleSalesQuery->get();

        // Base query transaksi deposit
        $baseQuery = DB::table('deposits')
            ->join('customers', 'deposits.customer_id', '=', 'customers.id')
            ->leftJoin('sales', 'deposits.sales_id', '=', 'sales.id')
            ->leftJoin('taps', 'deposits.tap_id', '=', 'taps.id')
            ->leftJoin('clusters', 'taps.cluster_id', '=', 'clusters.id')
            ->leftJoin('accounts_receivable', 'deposits.id', '=', 'accounts_receivable.deposit_id')
            ->whereBetween('deposits.deposit_date', [$startDate, $endDate]);

        // Terapkan TerritoryScope
        TerritoryScope::applyTapScope($baseQuery, 'deposits.tap_id');
        if (!empty($scope['sales_id'])) {
            $baseQuery->where('deposits.sales_id', (int) $scope['sales_id']);
        }

        if ($depositType !== 'ALL' && in_array($depositType, ['LA', 'FINPAY'], true)) {
            $baseQuery->where('deposits.deposit_type', $depositType);
        }

        if ($statusFilter !== 'ALL' && in_array($statusFilter, ['CONFIRMED', 'VOID'], true)) {
            $baseQuery->where('deposits.status', $statusFilter);
        }

        if ($arStatus === 'OUTSTANDING') {
            $baseQuery->where('deposits.status', 'CONFIRMED')
                      ->where('accounts_receivable.balance_amount', '>', 0);
        } elseif ($arStatus === 'PAID') {
            $baseQuery->where('deposits.status', 'CONFIRMED')
                      ->where('accounts_receivable.status', 'PAID');
        }

        if (!empty($tapId)) {
            $baseQuery->where('deposits.tap_id', (int) $tapId);
        }

        if (!empty($salesId)) {
            $baseQuery->where('deposits.sales_id', (int) $salesId);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $baseQuery->where(function ($q) use ($like) {
                $q->where('deposits.doc_number', 'like', $like)
                  ->orWhere('accounts_receivable.doc_number', 'like', $like)
                  ->orWhere('customers.name', 'like', $like)
                  ->orWhere('customers.code', 'like', $like)
                  ->orWhere('deposits.nomor_rs', 'like', $like)
                  ->orWhere('deposits.digipos_id', 'like', $like)
                  ->orWhere('customers.nomor_rs', 'like', $like)
                  ->orWhere('customers.digipos_id', 'like', $like)
                  ->orWhere('sales.name', 'like', $like);
            });
        }

        // Hitung ringkasan KPI (khusus dokumen CONFIRMED agar angka keuangan akurat)
        $summaryRow = (clone $baseQuery)
            ->where('deposits.status', 'CONFIRMED')
            ->selectRaw("
                COUNT(*) as total_confirmed,
                COALESCE(SUM(CASE WHEN deposits.deposit_type = 'LA' THEN deposits.amount ELSE 0 END), 0) as total_la,
                COALESCE(SUM(CASE WHEN deposits.deposit_type = 'LA' THEN 1 ELSE 0 END), 0) as count_la,
                COALESCE(SUM(CASE WHEN deposits.deposit_type = 'FINPAY' THEN deposits.amount ELSE 0 END), 0) as total_finpay,
                COALESCE(SUM(CASE WHEN deposits.deposit_type = 'FINPAY' THEN 1 ELSE 0 END), 0) as count_finpay,
                COALESCE(SUM(deposits.amount), 0) as total_deposit,
                COALESCE(SUM(accounts_receivable.paid_amount), 0) as total_paid,
                COALESCE(SUM(accounts_receivable.balance_amount), 0) as total_outstanding
            ")
            ->first();

        $summary = [
            'total_confirmed' => (int) ($summaryRow->total_confirmed ?? 0),
            'total_la' => (float) ($summaryRow->total_la ?? 0),
            'count_la' => (int) ($summaryRow->count_la ?? 0),
            'total_finpay' => (float) ($summaryRow->total_finpay ?? 0),
            'count_finpay' => (int) ($summaryRow->count_finpay ?? 0),
            'total_deposit' => (float) ($summaryRow->total_deposit ?? 0),
            'total_paid' => (float) ($summaryRow->total_paid ?? 0),
            'total_outstanding' => (float) ($summaryRow->total_outstanding ?? 0),
        ];

        $deposits = (clone $baseQuery)
            ->select(
                'deposits.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.phone as customer_phone',
                'customers.nomor_rs as customer_nomor_rs',
                'customers.digipos_id as customer_digipos_id',
                'sales.name as sales_name',
                'sales.code as sales_code',
                'taps.name as tap_name',
                'clusters.name as cluster_name',
                'accounts_receivable.id as ar_id',
                'accounts_receivable.doc_number as ar_number',
                'accounts_receivable.total_amount as ar_total_amount',
                'accounts_receivable.paid_amount as ar_paid_amount',
                'accounts_receivable.balance_amount as ar_balance_amount',
                'accounts_receivable.status as ar_status',
                'accounts_receivable.due_date as ar_due_date'
            )
            ->orderBy('deposits.id', 'desc')
            ->paginate(25)
            ->withQueryString();

        // Ambil riwayat pelunasan TTK untuk baris yang tampil di halaman ini
        $arIds = collect($deposits->items())->pluck('ar_id')->filter()->unique()->values()->all();
        $paymentsByAr = [];
        if (!empty($arIds)) {
            $allocations = DB::table('payment_allocations')
                ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
                ->whereIn('payment_allocations.accounts_receivable_id', $arIds)
                ->select(
                    'payment_allocations.*',
                    'payments.doc_number as ttk_number',
                    'payments.payment_date',
                    'payments.payment_method',
                    'payments.cashier_name',
                    'payments.status as payment_status'
                )
                ->orderBy('payments.payment_date')
                ->orderBy('payments.id')
                ->get();

            foreach ($allocations as $al) {
                $paymentsByAr[$al->accounts_receivable_id][] = $al;
            }
        }

        return view('sales.deposits', [
            'deposits' => $deposits,
            'paymentsByAr' => $paymentsByAr,
            'summary' => $summary,
            'accessibleTaps' => $accessibleTaps,
            'accessibleSales' => $accessibleSales,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'depositType' => $depositType,
            'arStatus' => $arStatus,
            'statusFilter' => $statusFilter,
            'tapId' => $tapId,
            'salesId' => $salesId,
            'search' => $search,
        ]);
    }

    /**
     * Void / Batalkan Transaksi Deposit (LA / FINPAY):
     * Hanya diizinkan apabila AR terkait belum memiliki pembayaran aktif (TTK).
     */
    public function void(Request $request, $id)
    {
        $deposit = DB::table('deposits')->where('id', $id)->first();
        if (!$deposit) {
            return redirect()->back()->with('error', 'Dokumen Deposit tidak ditemukan!');
        }

        if ($deposit->tap_id && !TerritoryScope::canAccessTap((int) $deposit->tap_id)) {
            return redirect()->back()->with('error', 'Akses ditolak: Dokumen Deposit berada di luar wilayah wewenang Anda!');
        }

        if ($deposit->status === 'VOID') {
            return redirect()->back()->with('error', 'Dokumen Deposit sudah berstatus VOID sebelumnya!');
        }

        $ar = DB::table('accounts_receivable')->where('deposit_id', $deposit->id)->first();
        if ($ar) {
            if ($ar->status === 'PAID' || $ar->status === 'PARTIAL' || (float) $ar->paid_amount > 0) {
                return redirect()->back()->with('error', "Deposit [{$deposit->doc_number}] tidak dapat di-VOID karena Faktur Piutang ({$ar->doc_number}) sudah memiliki pembayaran!");
            }

            $hasActivePayment = DB::table('payment_allocations')
                ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
                ->where('payment_allocations.accounts_receivable_id', $ar->id)
                ->where('payments.status', '!=', 'VOID')
                ->exists();

            if ($hasActivePayment) {
                return redirect()->back()->with('error', "Deposit [{$deposit->doc_number}] tidak dapat di-VOID karena Faktur Piutang ({$ar->doc_number}) masih terhubung ke TTK aktif!");
            }
        }

        DB::beginTransaction();
        try {
            if ($ar) {
                DB::table('accounts_receivable')->where('id', $ar->id)->delete();
            }

            $voidNote = 'DIBATALKAN (VOID) oleh ' . (auth()->user()->name ?? 'Admin') . ' pada ' . now()->format('d/m/Y H:i');
            DB::table('deposits')->where('id', $deposit->id)->update(\App\Services\AuditStamp::onUpdateTx('deposits', [
                'status' => 'VOID',
                'notes' => trim(($deposit->notes ? $deposit->notes . ' | ' : '') . $voidNote),
                'updated_by' => auth()->id(),
                'updated_at' => now(),
            ]));

            DB::commit();

            \App\Services\ActivityLogger::log(
                'FINANCE',
                'VOID_DEPOSIT',
                "Melakukan VOID Deposit {$deposit->doc_number} ({$deposit->deposit_type}) senilai Rp " . number_format((float) $deposit->amount, 0, ',', '.') . ".",
                $deposit->doc_number,
                'CRITICAL',
                ['status' => $deposit->status],
                ['status' => 'VOID']
            );

            return redirect()->back()->with('success', "Transaksi Deposit [{$deposit->doc_number}] berhasil di-VOID dan Faktur AR belum lunas terkait telah dibatalkan.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal membatalkan Deposit: ' . $e->getMessage());
        }
    }
}
