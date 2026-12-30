<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class MobileOutletRequestController extends Controller
{
    private function resolveSalesContext(Request $request): ?array
    {
        $user = $request->attributes->get('mobile_user');
        if (!$user || empty($user->sales_id)) {
            return null;
        }

        $sales = DB::table('sales')
            ->where('id', (int) $user->sales_id)
            ->where('status', 'ACTIVE')
            ->first();

        if (!$sales) {
            return null;
        }

        return [
            'user' => $user,
            'sales' => $sales,
            'sales_level' => strtoupper(trim((string) ($sales->sales_level ?? 'SALES'))),
        ];
    }

    private function forbiddenNonSalesResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Fitur pengajuan outlet baru khusus untuk personel berlevel SALES.',
        ], 403);
    }

    /**
     * GET /api/mobile/outlet-requests/provinces
     */
    public function provinces(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Data sales tidak ditemukan.'], 404);
        }

        $provinces = Schema::hasTable('master_provinsi')
            ? DB::table('master_provinsi')->select('id', 'name')->orderBy('name')->get()
            : collect();

        $tapName = (string) (DB::table('taps')->where('id', $ctx['sales']->tap_id)->value('name') ?? '-');

        return response()->json([
            'success' => true,
            'data' => [
                'tap_name' => $tapName,
                'sales_name' => (string) $ctx['sales']->name,
                'provinces' => $provinces,
            ],
        ]);
    }

    /**
     * GET /api/mobile/outlet-requests/cities?provinsi_id=X
     */
    public function cities(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Data sales tidak ditemukan.'], 404);
        }

        $provinsiId = (int) $request->query('provinsi_id', 0);
        if ($provinsiId <= 0 || !Schema::hasTable('master_kota_kab')) {
            return response()->json(['success' => true, 'data' => ['cities' => []]]);
        }

        $cities = DB::table('master_kota_kab')
            ->where('provinsi_id', $provinsiId)
            ->select('id', 'provinsi_id', 'name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'cities' => $cities,
            ],
        ]);
    }

    /**
     * GET /api/mobile/outlet-requests/districts?kota_kab_id=X
     */
    public function districts(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Data sales tidak ditemukan.'], 404);
        }

        $kotaId = (int) $request->query('kota_kab_id', 0);
        if ($kotaId <= 0 || !Schema::hasTable('master_kecamatan')) {
            return response()->json(['success' => true, 'data' => ['districts' => []]]);
        }

        $districts = DB::table('master_kecamatan')
            ->where('kota_kab_id', $kotaId)
            ->select('id', 'kota_kab_id', 'name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'districts' => $districts,
            ],
        ]);
    }

    /**
     * GET /api/mobile/outlet-requests/my
     * Daftar pengajuan outlet baru milik sales yang login.
     */
    public function myRequests(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Data sales tidak ditemukan.'], 404);
        }

        if ($ctx['sales_level'] !== 'SALES') {
            return $this->forbiddenNonSalesResponse();
        }

        $sales = $ctx['sales'];
        $rows = DB::table('customer_requests')
            ->leftJoin('customers', 'customer_requests.approved_customer_id', '=', 'customers.id')
            ->where('customer_requests.sales_id', (int) $sales->id)
            ->select(
                'customer_requests.*',
                'customers.code as approved_customer_code'
            )
            ->orderByDesc('customer_requests.id')
            ->limit(100)
            ->get();

        $counts = [
            'pending' => $rows->where('status', 'PENDING')->count(),
            'approved' => $rows->where('status', 'APPROVED')->count(),
            'rejected' => $rows->where('status', 'REJECTED')->count(),
        ];

        $items = $rows->map(function ($r) {
            return [
                'id' => (int) $r->id,
                'request_code' => (string) $r->request_code,
                'name' => (string) $r->name,
                'nomor_rs' => (string) ($r->nomor_rs ?? ''),
                'is_digipos' => (bool) $r->is_digipos,
                'digipos_id' => (string) ($r->digipos_id ?? ''),
                'customer_pic' => (string) $r->customer_pic,
                'phone' => (string) $r->phone,
                'customer_ktp' => (string) ($r->customer_ktp ?? ''),
                'npwp' => (string) ($r->npwp ?? ''),
                'alamat_npwp' => (string) ($r->alamat_npwp ?? ''),
                'hari_pjp' => (string) ($r->hari_pjp ?? ''),
                'provinsi_name' => (string) $r->provinsi_name,
                'kota_name' => (string) $r->kota_name,
                'kecamatan_name' => (string) $r->kecamatan_name,
                'address' => (string) $r->address,
                'latitude' => (float) $r->latitude,
                'longitude' => (float) $r->longitude,
                'notes' => (string) ($r->notes ?? ''),
                'status' => (string) $r->status,
                'approved_customer_id' => $r->approved_customer_id ? (int) $r->approved_customer_id : null,
                'approved_customer_code' => (string) ($r->approved_customer_code ?? ''),
                'approved_hari_pjp' => (string) ($r->approved_hari_pjp ?? ''),
                'reviewed_by_name' => (string) ($r->reviewed_by_name ?? ''),
                'reviewed_at_label' => $r->reviewed_at
                    ? Carbon::parse($r->reviewed_at)->format('d M Y, H:i')
                    : null,
                'rejection_reason' => (string) ($r->rejection_reason ?? ''),
                'created_at_label' => $r->created_at
                    ? Carbon::parse($r->created_at)->format('d M Y, H:i')
                    : '-',
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'counts' => $counts,
                'requests' => $items,
            ],
        ]);
    }

    /**
     * POST /api/mobile/outlet-requests/submit
     * Pengajuan outlet baru oleh SALES (status awal PENDING, menunggu approval Web).
     */
    public function submit(Request $request): JsonResponse
    {
        $ctx = $this->resolveSalesContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Data sales tidak ditemukan.'], 404);
        }

        if ($ctx['sales_level'] !== 'SALES') {
            return $this->forbiddenNonSalesResponse();
        }

        $isDigipos = filter_var($request->input('is_digipos', false), FILTER_VALIDATE_BOOLEAN);

        $rawHariPjp = strtoupper(trim((string) $request->input('hari_pjp', '')));
        $inputData = $request->all();
        $inputData['hari_pjp'] = $rawHariPjp !== '' ? $rawHariPjp : null;

        $validator = Validator::make($inputData, [
            'name' => 'required|string|max:150',
            'nomor_rs' => 'nullable|string|max:30',
            'digipos_id' => $isDigipos ? 'required|string|max:50' : 'nullable|string|max:50',
            'customer_pic' => 'required|string|max:100',
            'phone' => 'required|string|max:25',
            'customer_ktp' => 'nullable|string|max:30',
            'npwp' => 'nullable|string|max:30',
            'alamat_npwp' => 'nullable|string|max:500',
            'hari_pjp' => 'nullable|in:SENIN,SELASA,RABU,KAMIS,JUMAT,SABTU,MINGGU',
            'provinsi_name' => 'required|string|max:100',
            'kota_name' => 'required|string|max:100',
            'kecamatan_name' => 'required|string|max:100',
            'address' => 'required|string|max:1000',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'notes' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Nama outlet wajib diisi.',
            'digipos_id.required' => 'ID DigiPOS wajib diisi jika Outlet DigiPOS dicentang.',
            'customer_pic.required' => 'Nama Pemilik (Sesuai KTP) wajib diisi.',
            'phone.required' => 'Nomor HP / WA wajib diisi.',
            'provinsi_name.required' => 'Provinsi wajib dipilih.',
            'kota_name.required' => 'Kota / Kabupaten wajib dipilih.',
            'kecamatan_name.required' => 'Kecamatan wajib dipilih.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'latitude.required' => 'Titik lokasi peta (Latitude) wajib ditentukan.',
            'longitude.required' => 'Titik lokasi peta (Longitude) wajib ditentukan.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $sales = $ctx['sales'];
        $user = $ctx['user'];
        $name = trim((string) $request->input('name'));
        $digiposId = $isDigipos ? trim((string) $request->input('digipos_id')) : null;
        $nomorRs = trim((string) $request->input('nomor_rs', '')) ?: null;

        // Validasi unik ID DigiPOS terhadap outlet AKTIF terdaftar & pengajuan PENDING
        if ($isDigipos && $digiposId !== null && $digiposId !== '') {
            $dupCust = DB::table('customers')
                ->where('status', 'ACTIVE')
                ->whereRaw('LOWER(TRIM(digipos_id)) = ?', [mb_strtolower($digiposId)])
                ->first();
            if ($dupCust) {
                return response()->json([
                    'success' => false,
                    'message' => "ID DigiPOS [{$digiposId}] sudah terdaftar pada outlet aktif [{$dupCust->code}] {$dupCust->name}.",
                ], 422);
            }

            $dupReq = DB::table('customer_requests')
                ->where('status', 'PENDING')
                ->whereRaw('LOWER(TRIM(digipos_id)) = ?', [mb_strtolower($digiposId)])
                ->first();
            if ($dupReq) {
                return response()->json([
                    'success' => false,
                    'message' => "ID DigiPOS [{$digiposId}] sudah diajukan sebelumnya ({$dupReq->request_code} - {$dupReq->name}) dan sedang menunggu persetujuan.",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $clusterDocCode = DocumentNumberService::resolveClusterDocCode(null, (int) $sales->tap_id);
            $basePrefix = 'ORQ/' . $clusterDocCode . '/' . date('Ymd') . '/';
            $lastCode = DB::table('customer_requests')
                ->where('request_code', 'like', $basePrefix . '%')
                ->lockForUpdate()
                ->orderByDesc('request_code')
                ->value('request_code');

            $nextSeq = 1;
            if ($lastCode) {
                $parts = explode('/', (string) $lastCode);
                $tail = (int) end($parts);
                $nextSeq = max(1, $tail + 1);
            }
            $requestCode = $basePrefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);

            $insertPayload = [
                'request_code' => $requestCode,
                'tap_id' => (int) $sales->tap_id,
                'sales_id' => (int) $sales->id,
                'name' => $name,
                'nomor_rs' => $nomorRs,
                'is_digipos' => $isDigipos,
                'digipos_id' => $digiposId,
                'customer_pic' => trim((string) $request->input('customer_pic')),
                'phone' => trim((string) $request->input('phone')),
                'customer_ktp' => trim((string) $request->input('customer_ktp', '')) ?: null,
                'npwp' => trim((string) $request->input('npwp', '')) ?: null,
                'alamat_npwp' => trim((string) $request->input('alamat_npwp', '')) ?: null,
                'provinsi_name' => trim((string) $request->input('provinsi_name')),
                'kota_name' => trim((string) $request->input('kota_name')),
                'kecamatan_name' => trim((string) $request->input('kecamatan_name')),
                'address' => trim((string) $request->input('address')),
                'latitude' => round((float) $request->input('latitude'), 7),
                'longitude' => round((float) $request->input('longitude'), 7),
                'notes' => trim((string) $request->input('notes', '')) ?: null,
                'status' => 'PENDING',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('customer_requests', 'hari_pjp')) {
                $insertPayload['hari_pjp'] = $rawHariPjp !== '' ? $rawHariPjp : null;
            }
            $reqId = DB::table('customer_requests')->insertGetId(\App\Services\AuditStamp::onCreateTx('customer_requests', $insertPayload, $user));

            if (Schema::hasTable('sales_activities')) {
                DB::table('sales_activities')->insert([
                    'user_id' => (int) $ctx['user']->id,
                    'sales_id' => (int) $sales->id,
                    'customer_id' => null,
                    'activity_type' => 'OUTLET_REQUEST',
                    'title' => "Pengajuan Outlet Baru: {$name}",
                    'subtitle' => "{$requestCode} • Menunggu persetujuan admin web.",
                    'badge_text' => 'PENDING',
                    'badge_tone' => 'amber',
                    'reference_type' => 'customer_requests',
                    'reference_id' => $reqId,
                    'meta_json' => json_encode(['clickable' => false]),
                    'occurred_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Pengajuan outlet [{$requestCode}] {$name} berhasil dikirim dan menunggu persetujuan admin.",
                'data' => [
                    'id' => $reqId,
                    'request_code' => $requestCode,
                    'status' => 'PENDING',
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim pengajuan outlet: ' . $e->getMessage(),
            ], 500);
        }
    }
}
