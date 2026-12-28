<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DocumentNumberService;
use App\Services\MobileSettingService;
use App\Services\OrderCutoffService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class MobileDepositController extends Controller
{
    /**
     * GET /api/mobile/deposits/init?customer_id=123
     * Mengambil info customer, status jam close cutoff cluster, dan konfigurasi print thermal.
     */
    public function initDeposit(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $customerId = (int) $request->query('customer_id', 0);

        $customer = DB::table('customers')
            ->where('id', $customerId)
            ->where('status', 'ACTIVE')
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet / Customer tidak ditemukan atau tidak aktif.',
            ], 404);
        }

        if ($sales->tap_id && $customer->tap_id && (int) $customer->tap_id !== (int) $sales->tap_id) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet ini berada di luar wilayah TAP Anda.',
            ], 403);
        }

        $cutoff = OrderCutoffService::checkByCustomerId($customerId);
        $tapInfo = $sales->tap_id ? DB::table('taps')->where('id', $sales->tap_id)->first() : null;

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => [
                    'id' => (int) $customer->id,
                    'code' => (string) ($customer->code ?? '-'),
                    'name' => (string) ($customer->name ?? '-'),
                    'nomor_rs' => $customer->nomor_rs ? (string) $customer->nomor_rs : null,
                    'digipos_id' => $customer->digipos_id ? (string) $customer->digipos_id : null,
                    'address' => $this->composeShortAddress($customer),
                ],
                'sales' => [
                    'id' => (int) $sales->id,
                    'code' => (string) ($sales->code ?? '-'),
                    'name' => (string) ($sales->name ?? '-'),
                    'tap_name' => $tapInfo ? (string) ($tapInfo->name ?? '-') : '-',
                ],
                'cutoff' => [
                    'is_open' => (bool) ($cutoff['is_open'] ?? true),
                    'status' => (string) ($cutoff['status'] ?? 'OPEN'),
                    'reason' => (string) ($cutoff['reason'] ?? 'Pemesanan dibuka'),
                    'close_time' => (string) ($cutoff['close_time'] ?? '17:00'),
                ],
                'deposit_types' => [
                    [
                        'key' => 'LA',
                        'label' => 'Deposit LinkAja (LA)',
                        'prefix' => 'DLA',
                        'subtitle' => 'Top-up saldo LinkAja outlet / RS / Digipos',
                    ],
                    [
                        'key' => 'FINPAY',
                        'label' => 'Deposit FINPAY',
                        'prefix' => 'DFP',
                        'subtitle' => 'Top-up saldo FINPAY outlet / RS / Digipos',
                    ],
                ],
                'print_config' => MobileSettingService::getPrintConfig(),
            ],
        ]);
    }

    /**
     * POST /api/mobile/deposits/submit
     * Input transaksi Deposit (LA / FINPAY) oleh Sales Mobile:
     * - Cek Jam Close Cutoff Cluster (sama seperti SO Fisik)
     * - TIDAK cek plafon kredit outlet
     * - Terbitkan dokumen Deposit (DLA/... atau DFP/...) + Faktur AR Deposit (AR/...)
     */
    public function submitDeposit(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $user = $ctx['user'];
        $sales = $ctx['sales'];

        $isCombinedInput = $request->has('la_amount') || $request->has('finpay_amount');

        if ($isCombinedInput) {
            $validator = Validator::make($request->all(), [
                'customer_id' => 'required|integer|min:1',
                'la_amount' => 'nullable|numeric|min:0|max:999999999999',
                'finpay_amount' => 'nullable|numeric|min:0|max:999999999999',
                'notes' => 'nullable|string|max:255',
                'external_ref' => 'nullable|string|max:100',
                'checkin_id' => 'nullable|integer',
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'customer_id' => 'required|integer|min:1',
                'deposit_type' => 'required|string|in:LA,FINPAY',
                'amount' => 'required|numeric|min:1000|max:999999999999',
                'notes' => 'nullable|string|max:255',
                'external_ref' => 'nullable|string|max:100',
                'checkin_id' => 'nullable|integer',
            ], [
                'deposit_type.required' => 'Tipe Deposit (LA atau FINPAY) wajib dipilih terlebih dahulu.',
                'deposit_type.in' => 'Tipe Deposit harus LA atau FINPAY.',
                'amount.required' => 'Nominal deposit wajib diisi.',
                'amount.min' => 'Nominal deposit minimal Rp 1.000.',
            ]);
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $customerId = (int) $request->input('customer_id');
        $rawNotes = trim((string) $request->input('notes', ''));
        $externalRef = trim((string) $request->input('external_ref', ''));

        $jobs = [];
        if ($isCombinedInput) {
            $laAmt = round((float) ($request->input('la_amount') ?? 0), 2);
            $fpAmt = round((float) ($request->input('finpay_amount') ?? 0), 2);
            if ($laAmt > 0 && $laAmt < 1000) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nominal Deposit LA minimal Rp 1.000 (atau kosongkan jika tidak order LA).',
                ], 422);
            }
            if ($fpAmt > 0 && $fpAmt < 1000) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nominal Deposit FINPAY minimal Rp 1.000 (atau kosongkan jika tidak order FINPAY).',
                ], 422);
            }
            if ($laAmt >= 1000) {
                $jobs[] = ['type' => 'LA', 'amount' => $laAmt];
            }
            if ($fpAmt >= 1000) {
                $jobs[] = ['type' => 'FINPAY', 'amount' => $fpAmt];
            }
            if (empty($jobs)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Isi minimal satu nominal Deposit (LA atau FINPAY), minimal Rp 1.000.',
                ], 422);
            }
        } else {
            $jobs[] = [
                'type' => strtoupper(trim((string) $request->input('deposit_type'))),
                'amount' => round((float) $request->input('amount'), 2),
            ];
        }

        $customer = DB::table('customers')
            ->where('id', $customerId)
            ->where('status', 'ACTIVE')
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet / Customer tidak ditemukan atau tidak aktif.',
            ], 404);
        }

        if ($sales->tap_id && $customer->tap_id && (int) $customer->tap_id !== (int) $sales->tap_id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Outlet berada di luar wilayah TAP Anda.',
            ], 403);
        }

        // Validasi Jam Close Cutoff Cluster (berlaku untuk Deposit sama seperti SO Fisik)
        $cutoff = OrderCutoffService::checkByCustomerId($customerId);
        if (empty($cutoff['is_open'])) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi Deposit Ditolak: ' . ($cutoff['reason'] ?? 'Jam order cluster telah ditutup.'),
                'cutoff' => $cutoff,
            ], 422);
        }

        $tapId = (int) ($sales->tap_id ?: $customer->tap_id);
        $tapInfo = $tapId ? DB::table('taps')->where('id', $tapId)->first() : null;
        $todayStr = Carbon::today()->toDateString();
        $dueDateStr = Carbon::today()->addDays(7)->toDateString();
        $now = now();

        $receiptMeta = [
            'company_name' => 'PT WAHANA PUTRA YUDHA',
            'company_subtitle' => 'Telkomsel Authorized Partner',
            'branch_label' => $tapInfo ? (string) $tapInfo->name : 'Kantor Cabang Operasional',
            'company_address' => ($tapInfo && !empty($tapInfo->address))
                ? (string) $tapInfo->address
                : 'Bukti Transaksi Deposit Saldo Resmi',
            'footer_note' => "Transaksi deposit telah tercatat di sistem.\nSimpan struk ini sebagai bukti transaksi sah.",
        ];
        $printConfig = MobileSettingService::getPrintConfig();
        $shortAddr = $this->composeShortAddress($customer);

        DB::beginTransaction();
        try {
            $docContext = ['tap_id' => $tapId];
            $createdResults = [];
            $combinedDepositLines = [];
            $totalCombinedAmount = 0;

            foreach ($jobs as $job) {
                $depositType = $job['type'];
                $amount = $job['amount'];
                $docPrefix = $depositType === 'FINPAY' ? 'DFP' : 'DLA';
                $composedNotes = $rawNotes !== '' ? $rawNotes : "Order Deposit {$depositType} via Velo Force Mobile";

                // 1. Terbitkan Dokumen Deposit terpisah (DLA atau DFP)
                $depositNumber = DocumentNumberService::generate(
                    $docPrefix,
                    'deposits',
                    $docContext,
                    $todayStr,
                    ['deposit_type' => $depositType]
                );

                $depositId = DB::table('deposits')->insertGetId(\App\Services\AuditStamp::onCreateTx('deposits', [
                    'doc_type' => $docPrefix,
                    'doc_number' => $depositNumber,
                    'deposit_type' => $depositType,
                    'tap_id' => $tapId ?: null,
                    'sales_id' => $sales->id,
                    'customer_id' => $customer->id,
                    'digipos_id' => $customer->digipos_id,
                    'nomor_rs' => $customer->nomor_rs,
                    'deposit_date' => $todayStr,
                    'amount' => $amount,
                    'channel' => 'MOBILE_SALES',
                    'status' => 'CONFIRMED',
                    'external_ref' => $externalRef !== '' ? $externalRef : null,
                    'notes' => mb_substr($composedNotes, 0, 255),
                    'created_by' => $user->id ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));

                // 2. Terbitkan Faktur Piutang AR Deposit terpisah (DEPLA/... untuk LA, DEPFP/... untuk FINPAY)
                $arPrefix = $depositType === 'FINPAY' ? 'DEPFP' : 'DEPLA';
                $arNumber = DocumentNumberService::generate($arPrefix, 'accounts_receivable', $docContext, $todayStr);

                $arId = DB::table('accounts_receivable')->insertGetId(\App\Services\AuditStamp::onCreateTx('accounts_receivable', [
                    'doc_type' => $arPrefix,
                    'ar_category' => 'DEPOSIT',
                    'deposit_type' => $depositType,
                    'doc_number' => $arNumber,
                    'ref_doc_type' => 'DEPOSIT',
                    'ref_doc_number' => $depositNumber,
                    'sales_order_id' => null,
                    'deposit_id' => $depositId,
                    'customer_id' => $customer->id,
                    'tap_id' => $tapId ?: null,
                    'sales_id' => $sales->id,
                    'invoice_date' => $todayStr,
                    'due_date' => $dueDateStr,
                    'total_amount' => $amount,
                    'paid_amount' => 0,
                    'balance_amount' => $amount,
                    'status' => 'UNPAID',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $user));

                // 3. Catat ke Log Aktivitas Sales
                MobileOrderController::logSalesActivity([
                    'user_id' => (int) ($user->id ?? 0),
                    'sales_id' => (int) $sales->id,
                    'tap_id' => $tapId ?: null,
                    'customer_id' => (int) $customer->id,
                    'activity_type' => 'DEPOSIT_ORDER',
                    'title' => "Deposit {$depositType} • {$customer->name}",
                    'subtitle' => "{$depositNumber} • Rp " . number_format($amount, 0, ',', '.'),
                    'badge_text' => "DEP {$depositType}",
                    'badge_tone' => $depositType === 'FINPAY' ? 'violet' : 'sky',
                    'reference_type' => 'DEPOSIT',
                    'reference_id' => (int) $depositId,
                    'meta' => [
                        'deposit_number' => $depositNumber,
                        'ar_number' => $arNumber,
                        'deposit_type' => $depositType,
                        'amount' => (int) round($amount),
                    ],
                    'occurred_at' => $now,
                ]);

                $intAmount = (int) round($amount);
                $totalCombinedAmount += $intAmount;

                $createdResults[] = [
                    'deposit_id' => (int) $depositId,
                    'ar_id' => (int) $arId,
                    'deposit_number' => $depositNumber,
                    'ar_number' => $arNumber,
                    'deposit_type' => $depositType,
                    'deposit_date' => Carbon::parse($todayStr)->format('d M Y'),
                    'deposit_time' => $now->format('H:i') . ' WIB',
                    'due_date' => Carbon::parse($dueDateStr)->format('d M Y'),
                    'sales_name' => (string) ($sales->name ?? '-'),
                    'sales_code' => (string) ($sales->code ?? '-'),
                    'tap_name' => $tapInfo ? (string) $tapInfo->name : '-',
                    'customer_id' => (int) $customer->id,
                    'customer_name' => (string) $customer->name,
                    'customer_code' => (string) $customer->code,
                    'customer_nomor_rs' => $customer->nomor_rs ? (string) $customer->nomor_rs : null,
                    'customer_digipos_id' => $customer->digipos_id ? (string) $customer->digipos_id : null,
                    'customer_address' => $shortAddr,
                    'amount' => $intAmount,
                    'ar_status' => 'UNPAID',
                    'notes' => $rawNotes !== '' ? $rawNotes : null,
                    'external_ref' => $externalRef !== '' ? $externalRef : null,
                    'receipt_meta' => $receiptMeta,
                    'print_config' => $printConfig,
                ];

                $combinedDepositLines[] = [
                    'id' => (int) $depositId,
                    'doc_number' => $depositNumber,
                    'deposit_type' => $depositType,
                    'amount' => $intAmount,
                    'nomor_rs' => (string) ($customer->nomor_rs ?? ''),
                    'digipos_id' => (string) ($customer->digipos_id ?? ''),
                    'time' => $now->format('H:i'),
                ];
            }

            DB::commit();

            $depDocs = collect($createdResults)->pluck('doc_number')->filter()->implode(', ');
            \App\Services\ActivityLogger::log(
                'FINANCE',
                'CREATE_DEPOSIT',
                "Sales Mobile mencatat Deposit [{$depDocs}] untuk {$customer->name} senilai total Rp " . number_format((float) $totalCombinedAmount, 0, ',', '.') . ".",
                $createdResults[0]['doc_number'] ?? null,
                'INFO',
                null,
                [
                    'customer' => $customer->name,
                    'dokumen' => $depDocs,
                    'total_nominal' => 'Rp ' . number_format((float) $totalCombinedAmount, 0, ',', '.'),
                ],
                $user
            );

            $first = $createdResults[0];
            $first['deposits'] = $createdResults;
            $first['combined_receipt'] = [
                'date_raw' => $todayStr,
                'date_label' => Carbon::parse($todayStr)->format('d M Y'),
                'customer_id' => (int) $customer->id,
                'customer_name' => (string) $customer->name,
                'customer_code' => (string) $customer->code,
                'customer_address' => $shortAddr,
                'sales_name' => (string) ($sales->name ?? '-'),
                'sales_code' => (string) ($sales->code ?? '-'),
                'tap_name' => $tapInfo ? (string) $tapInfo->name : '-',
                'physical_total' => 0,
                'deposit_total' => $totalCombinedAmount,
                'grand_total' => $totalCombinedAmount,
                'has_transactions' => true,
                'physical_items' => [],
                'deposits' => $combinedDepositLines,
            ];

            $summaryDocs = implode(' & ', array_column($createdResults, 'deposit_number'));
            $msg = count($createdResults) > 1
                ? "2 Transaksi Deposit (LA & FINPAY) berhasil diterbitkan: {$summaryDocs}."
                : "Transaksi Deposit {$first['deposit_type']} berhasil! {$first['deposit_number']} & {$first['ar_number']} telah diterbitkan.";

            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $first,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses transaksi Deposit: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/mobile/deposits/history
     * Riwayat transaksi Deposit sales (mendukung preset today/7d/30d/custom maks 31 hari & filter tipe LA/FINPAY).
     */
    public function depositHistory(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return $this->salesNotFoundResponse();
        }

        $sales = $ctx['sales'];
        $today = Carbon::today();
        $preset = strtolower(trim((string) $request->query('preset', 'today')));
        $depositTypeFilter = strtoupper(trim((string) $request->query('deposit_type', 'ALL')));

        if ($preset === 'yesterday') {
            $start = $today->copy()->subDay();
            $end = $today->copy()->subDay();
            $periodLabel = 'Kemarin (' . $start->format('d M Y') . ')';
        } elseif ($preset === 'this_month') {
            $start = $today->copy()->startOfMonth();
            $end = $today->copy();
            $periodLabel = 'Bulan Ini (' . $start->format('d M') . ' – ' . $end->format('d M Y') . ')';
        } elseif ($preset === 'last_month') {
            $start = $today->copy()->subMonthNoOverflow()->startOfMonth();
            $end = $today->copy()->subMonthNoOverflow()->endOfMonth();
            $periodLabel = 'Bulan Lalu (' . $start->format('M Y') . ')';
        } elseif ($preset === '7d') {
            $start = $today->copy()->subDays(6);
            $end = $today->copy();
            $periodLabel = '7 Hari Terakhir';
        } elseif ($preset === '30d') {
            $start = $today->copy()->subDays(29);
            $end = $today->copy();
            $periodLabel = '30 Hari Terakhir';
        } elseif ($preset === 'custom') {
            $rawStart = trim((string) $request->query('start_date', ''));
            $rawEnd = trim((string) $request->query('end_date', ''));
            try {
                $start = $rawStart !== '' ? Carbon::parse($rawStart)->startOfDay() : $today->copy();
                $end = $rawEnd !== '' ? Carbon::parse($rawEnd)->startOfDay() : $start->copy();
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format rentang tanggal tidak valid.',
                ], 422);
            }
            if ($end->lt($start)) {
                [$start, $end] = [$end, $start];
            }
            if ($start->diffInDays($end) > 30) {
                return response()->json([
                    'success' => false,
                    'message' => 'Rentang tanggal riwayat deposit maksimal 31 hari.',
                ], 422);
            }
            $periodLabel = $start->isSameDay($end)
                ? $start->format('d M Y')
                : ($start->format('d M Y') . ' – ' . $end->format('d M Y'));
        } else {
            $preset = 'today';
            $start = $today->copy();
            $end = $today->copy();
            $periodLabel = 'Hari Ini (' . $today->format('d M Y') . ')';
        }

        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $tapRow = $sales->tap_id ? DB::table('taps')->where('id', $sales->tap_id)->first() : null;
        $tapName = $tapRow ? (string) ($tapRow->name ?? '-') : '-';

        $query = DB::table('deposits')
            ->join('customers', 'deposits.customer_id', '=', 'customers.id')
            ->leftJoin('accounts_receivable', 'deposits.id', '=', 'accounts_receivable.deposit_id')
            ->where('deposits.sales_id', $sales->id)
            ->where('deposits.status', '!=', 'VOID')
            ->whereDate('deposits.deposit_date', '>=', $startStr)
            ->whereDate('deposits.deposit_date', '<=', $endStr)
            ->select(
                'deposits.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.address as customer_address',
                'customers.kecamatan_name',
                'customers.kota_name',
                'customers.nomor_rs as cust_nomor_rs',
                'customers.digipos_id as cust_digipos_id',
                'accounts_receivable.id as ar_id',
                'accounts_receivable.doc_number as ar_number',
                'accounts_receivable.due_date as ar_due_date',
                'accounts_receivable.status as ar_status',
                'accounts_receivable.paid_amount as ar_paid_amount',
                'accounts_receivable.balance_amount as ar_balance_amount'
            )
            ->orderByDesc('deposits.deposit_date')
            ->orderByDesc('deposits.created_at')
            ->orderByDesc('deposits.id');

        if (in_array($depositTypeFilter, ['LA', 'FINPAY'], true)) {
            $query->where('deposits.deposit_type', $depositTypeFilter);
        }

        $rows = $query->get();

        $receiptMeta = [
            'company_name' => 'PT WAHANA PUTRA YUDHA',
            'company_subtitle' => 'Telkomsel Authorized Partner',
            'branch_label' => $tapName !== '-' ? ('TAP ' . $tapName) : 'Kantor Cabang Operasional',
            'company_address' => 'Bukti Transaksi Deposit Saldo Resmi',
            'footer_note' => "Transaksi deposit telah tercatat di sistem.\nSimpan struk ini sebagai bukti transaksi sah.",
        ];

        $printConfig = MobileSettingService::getPrintConfig();

        $totalAmount = 0;
        $totalLa = 0;
        $totalFinpay = 0;
        $countLa = 0;
        $countFinpay = 0;
        $depositsPayload = [];

        foreach ($rows as $row) {
            $amt = (int) round((float) ($row->amount ?? 0));
            $totalAmount += $amt;
            if ($row->deposit_type === 'FINPAY') {
                $totalFinpay += $amt;
                $countFinpay++;
            } else {
                $totalLa += $amt;
                $countLa++;
            }

            $depDate = $row->deposit_date ? Carbon::parse($row->deposit_date) : $today;
            $createdAt = $row->created_at ? Carbon::parse($row->created_at) : $depDate;
            $dueDateLabel = !empty($row->ar_due_date)
                ? Carbon::parse($row->ar_due_date)->format('d M Y')
                : $depDate->format('d M Y');

            $rsNo = $row->nomor_rs ?: $row->cust_nomor_rs;
            $digiId = $row->digipos_id ?: $row->cust_digipos_id;
            $addr = $this->composeShortAddress($row);

            $receipt = [
                'deposit_id' => (int) $row->id,
                'ar_id' => (int) ($row->ar_id ?? 0),
                'deposit_number' => (string) $row->doc_number,
                'ar_number' => (string) ($row->ar_number ?? '-'),
                'deposit_type' => (string) $row->deposit_type,
                'deposit_date' => $depDate->format('d M Y'),
                'deposit_time' => $createdAt->format('H:i') . ' WIB',
                'due_date' => $dueDateLabel,
                'sales_name' => (string) ($sales->name ?? '-'),
                'sales_code' => (string) ($sales->code ?? '-'),
                'tap_name' => $tapName,
                'customer_id' => (int) $row->customer_id,
                'customer_name' => (string) ($row->customer_name ?? '-'),
                'customer_code' => (string) ($row->customer_code ?? '-'),
                'customer_nomor_rs' => $rsNo ? (string) $rsNo : null,
                'customer_digipos_id' => $digiId ? (string) $digiId : null,
                'customer_address' => $addr !== '' ? $addr : '-',
                'amount' => $amt,
                'ar_status' => (string) ($row->ar_status ?? 'UNPAID'),
                'notes' => $row->notes ? (string) $row->notes : null,
                'external_ref' => $row->external_ref ? (string) $row->external_ref : null,
                'receipt_meta' => $receiptMeta,
                'print_config' => $printConfig,
            ];

            $depositsPayload[] = [
                'id' => (int) $row->id,
                'doc_number' => (string) $row->doc_number,
                'ar_number' => (string) ($row->ar_number ?? '-'),
                'deposit_type' => (string) $row->deposit_type,
                'deposit_date' => $depDate->toDateString(),
                'deposit_date_label' => $depDate->format('d M Y'),
                'deposit_time' => $createdAt->format('H:i'),
                'status' => (string) ($row->status ?? 'CONFIRMED'),
                'ar_status' => (string) ($row->ar_status ?? 'UNPAID'),
                'customer_name' => (string) ($row->customer_name ?? '-'),
                'customer_code' => (string) ($row->customer_code ?? '-'),
                'customer_nomor_rs' => $rsNo ? (string) $rsNo : null,
                'customer_digipos_id' => $digiId ? (string) $digiId : null,
                'amount' => $amt,
                'notes' => $row->notes ? (string) $row->notes : null,
                'receipt' => $receipt,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => [
                    'preset' => $preset,
                    'start_date' => $startStr,
                    'end_date' => $endStr,
                    'period_label' => $periodLabel,
                    'deposit_type' => $depositTypeFilter,
                ],
                'summary' => [
                    'total_deposits' => count($depositsPayload),
                    'total_amount' => $totalAmount,
                    'total_la' => $totalLa,
                    'count_la' => $countLa,
                    'total_finpay' => $totalFinpay,
                    'count_finpay' => $countFinpay,
                ],
                'sales' => [
                    'name' => (string) ($sales->name ?? '-'),
                    'code' => (string) ($sales->code ?? '-'),
                    'tap_name' => $tapName,
                ],
                'print_config' => $printConfig,
                'deposits' => $depositsPayload,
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

    private function composeShortAddress(object $row): string
    {
        $parts = [];
        $addr = trim((string) ($row->customer_address ?? $row->address ?? ''));
        if ($addr !== '') {
            $parts[] = $addr;
        }
        $kec = trim((string) ($row->kecamatan_name ?? ''));
        if ($kec !== '') {
            $parts[] = $kec;
        }
        $kota = trim((string) ($row->kota_name ?? ''));
        if ($kota !== '') {
            $parts[] = $kota;
        }
        return implode(', ', $parts);
    }
}
