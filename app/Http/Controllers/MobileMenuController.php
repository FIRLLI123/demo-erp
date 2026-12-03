<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileMenuController extends Controller
{
    /**
     * Katalog ikon preset vektor 24x24 (stroke 1.8).
     * Karena resolved_svg_path ikut dikirim lewat API ke Flutter, penambahan preset baru di sini
     * langsung tampil di aplikasi mobile lama TANPA perlu update APK.
     */
    public static function presetIcons(): array
    {
        return [
            'cart' => [
                'label' => 'Keranjang Order',
                'path' => 'M3,4 H5 L7.5,15 H18 L20.5,7 H6 M9,19 h0.1 M17,19 h0.1',
            ],
            'package' => [
                'label' => 'Paket / Stok Barang',
                'path' => 'M4,8 L12,4 L20,8 V16 L12,20 L4,16 Z M4,8 L12,12 L20,8 M12,12 V20',
            ],
            'pnl' => [
                'label' => 'Grafik PNL / Tren',
                'path' => 'M4,5 V19 H20 M7,14 L11,10 L14,13 L19,7 M16,7 H19 V10',
            ],
            'history' => [
                'label' => 'Riwayat / Jam Putar',
                'path' => 'M5,8 C6.5,5.5 9,4 12,4 C16.4,4 20,7.6 20,12 S16.4,20 12,20 C8,20 4.8,17 4.1,13.5 M5,4 V8 H9 M12,8 V12 L15,14',
            ],
            'outlet' => [
                'label' => 'Toko / Outlet',
                'path' => 'M4,9 L5.5,4 H18.5 L20,9 M4,9 C4,10.6 5.3,12 7,12 C8.7,12 10,10.6 10,9 C10,10.6 11.3,12 13,12 C14.7,12 16,10.6 16,9 C16,10.6 17.3,12 19,12 C19.4,12 19.7,11.9 20,11.7 M5,12 V20 H19 V12 M10,20 V15 H14 V20',
            ],
            'perdana' => [
                'label' => 'Kartu SIM / Perdana',
                'path' => 'M6,3 H14 L18,7 V21 H6 Z M9,12 H15 V18 H9 Z',
            ],
            'voucher' => [
                'label' => 'Voucher / Kupon',
                'path' => 'M3,7 H21 V10 C18.5,10 18.5,14 21,14 V17 H3 V14 C5.5,14 5.5,10 3,10 Z M14,9 V15',
            ],
            'orbit' => [
                'label' => 'Modem / Orbit',
                'path' => 'M5,14 H19 V20 H5 Z M8,14 V6 M16,14 V6 M8,17 h0.1',
            ],
            'receipt' => [
                'label' => 'Nota / Faktur',
                'path' => 'M5,3 H19 V21 L16,19 L14,21 L12,19 L10,21 L8,19 L5,21 Z M9,8 H15 M9,12 H15',
            ],
            'wallet' => [
                'label' => 'Dompet / Setoran',
                'path' => 'M4,7 H19 C20.1,7 21,7.9 21,9 V18 C21,19.1 20.1,20 19,20 H5 C3.9,20 3,19.1 3,18 V7 C3,5.3 4.3,4 6,4 H18 M17,13.5 h0.1',
            ],
            'truck' => [
                'label' => 'Pengiriman / Mutasi SM',
                'path' => 'M3,6 H14 V16 H3 Z M14,9 H18 L21,12 V16 H14 Z M7,18 a2,2 0 1 1 0,0.01 M17,18 a2,2 0 1 1 0,0.01',
            ],
            'qr_code' => [
                'label' => 'Scan Barcode / ICCID',
                'path' => 'M4,4 H9 V9 H4 Z M15,4 H20 V9 H15 Z M4,15 H9 V20 H4 Z M15,15 H17 V17 H15 Z M18,18 H20 V20 H18 Z M15,20 H17 M20,15 V17',
            ],
            'map_pin' => [
                'label' => 'Lokasi / Kunjungan PJP',
                'path' => 'M12,21 C12,21 19,15.2 19,10 C19,6.1 15.9,3 12,3 S5,6.1 5,10 C5,15.2 12,21 12,21 Z M12,7.5 a2.5,2.5 0 1 1 0,5 a2.5,2.5 0 1 1 0,-5 Z',
            ],
            'users' => [
                'label' => 'Pelanggan / Tim',
                'path' => 'M9,5 a3.5,3.5 0 1 1 0,7 a3.5,3.5 0 1 1 0,-7 Z M3,19 C3,16 5.7,14.5 9,14.5 S15,16 15,19 M16,6 a3,3 0 0 1 0,6 M17,14.8 C19.3,15.3 21,16.7 21,19',
            ],
            'tag' => [
                'label' => 'Harga / Promo',
                'path' => 'M3,12 V4 H11 L20,13 L13,20 Z M7.5,7.5 h0.1',
            ],
            'calendar' => [
                'label' => 'Jadwal / Kalender',
                'path' => 'M4,6 H20 V20 H4 Z M8,3 V7 M16,3 V7 M4,10 H20',
            ],
            'refresh' => [
                'label' => 'Retur / Tukar Barang',
                'path' => 'M20,11 C19.5,6.8 16,4 12,4 C8.5,4 5.5,6.2 4.4,9.5 M4,5 V9.5 H8.5 M4,13 C4.5,17.2 8,20 12,20 C15.5,20 18.5,17.8 19.6,14.5 M20,19 V14.5 H15.5',
            ],
            'check_circle' => [
                'label' => 'Persetujuan / Verifikasi',
                'path' => 'M12,3 a9,9 0 1 1 0,18 a9,9 0 1 1 0,-18 Z M8.5,12.5 L11,15 L16,9.5',
            ],
            'file_text' => [
                'label' => 'Laporan / Dokumen',
                'path' => 'M6,3 H14 L19,8 V21 H6 Z M14,3 V8 H19 M9,13 H15 M9,17 H13',
            ],
            'sparkles' => [
                'label' => 'Program / Insentif',
                'path' => 'M12,3 L14,8.5 L19.5,10.5 L14,12.5 L12,18 L10,12.5 L4.5,10.5 L10,8.5 Z M19,16 L19.8,18.2 L22,19 L19.8,19.8 L19,22 L18.2,19.8 L16,19 L18.2,18.2 Z',
            ],
        ];
    }

    /**
     * Payload JSON menu aktif (Header + Detail aktif) untuk dikonsumsi API Mobile Flutter.
     */
    public static function getActiveMenusPayload(): array
    {
        if (!Schema::hasTable('mobile_menu_headers')) {
            return [];
        }

        $presets = static::presetIcons();

        $headers = DB::table('mobile_menu_headers')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($headers->isEmpty()) {
            return [];
        }

        $headerIds = $headers->pluck('id')->all();

        $detailsGrouped = Schema::hasTable('mobile_menu_details')
            ? DB::table('mobile_menu_details')
                ->whereIn('header_id', $headerIds)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('header_id')
            : collect();

        $resolveSvgPath = function (string $iconType, string $iconValue) use ($presets): ?string {
            if ($iconType === 'SVG_PATH') {
                return trim($iconValue);
            }
            if ($iconType === 'PRESET') {
                $key = strtolower(trim($iconValue));
                return $presets[$key]['path'] ?? $presets['package']['path'];
            }
            return null;
        };

        $payload = [];
        foreach ($headers as $hdr) {
            $iconType = strtoupper(trim((string) $hdr->icon_type));
            $iconValue = trim((string) $hdr->icon_value);

            $detailItems = [];
            foreach ($detailsGrouped->get($hdr->id, collect()) as $dtl) {
                $dIconType = strtoupper(trim((string) $dtl->icon_type));
                $dIconValue = trim((string) $dtl->icon_value);

                $detailItems[] = [
                    'id' => (int) $dtl->id,
                    'header_id' => (int) $dtl->header_id,
                    'code' => (string) $dtl->code,
                    'title' => (string) $dtl->title,
                    'subtitle' => $dtl->subtitle ? (string) $dtl->subtitle : null,
                    'icon_type' => $dIconType,
                    'icon_value' => $dIconValue,
                    'resolved_svg_path' => $resolveSvgPath($dIconType, $dIconValue),
                    'action_type' => strtoupper(trim((string) $dtl->action_type)),
                    'target_key' => $dtl->target_key ? (string) $dtl->target_key : null,
                    'badge_text' => $dtl->badge_text ? (string) $dtl->badge_text : null,
                    'sort_order' => (int) $dtl->sort_order,
                    'is_enabled' => (bool) $dtl->is_enabled,
                    'disabled_message' => $dtl->disabled_message ? (string) $dtl->disabled_message : null,
                ];
            }

            $payload[] = [
                'id' => (int) $hdr->id,
                'code' => (string) $hdr->code,
                'title' => (string) $hdr->title,
                'subtitle' => $hdr->subtitle ? (string) $hdr->subtitle : null,
                'icon_type' => $iconType,
                'icon_value' => $iconValue,
                'resolved_svg_path' => $resolveSvgPath($iconType, $iconValue),
                'action_type' => strtoupper(trim((string) $hdr->action_type)),
                'target_key' => $hdr->target_key ? (string) $hdr->target_key : null,
                'badge_text' => $hdr->badge_text ? (string) $hdr->badge_text : null,
                'sort_order' => (int) $hdr->sort_order,
                'is_enabled' => (bool) $hdr->is_enabled,
                'disabled_message' => $hdr->disabled_message ? (string) $hdr->disabled_message : null,
                'has_details' => !empty($detailItems),
                'details' => $detailItems,
            ];
        }

        return $payload;
    }

    /**
     * Halaman Web Admin: Pengaturan Menu Aplikasi Mobile (Header & Detail).
     */
    public function index()
    {
        $headers = DB::table('mobile_menu_headers')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $detailsByHeader = DB::table('mobile_menu_details')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('header_id');

        $presetIcons = static::presetIcons();

        foreach ($headers as $hdr) {
            $hdr->details = $detailsByHeader->get($hdr->id, collect())->values();
        }

        return view('master.mobile_menus', compact('headers', 'presetIcons'));
    }

    public function storeHeader(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:60|unique:mobile_menu_headers,code',
            'title' => 'required|string|max:80',
            'subtitle' => 'nullable|string|max:180',
            'icon_type' => 'required|in:PRESET,SVG_PATH,IMAGE_URL',
            'icon_value' => 'required|string|max:4000',
            'action_type' => 'required|in:SCREEN,COMING_SOON,URL',
            'target_key' => 'nullable|string|max:255',
            'badge_text' => 'nullable|string|max:25',
            'sort_order' => 'required|integer|min:1|max:999',
            'disabled_message' => 'nullable|string|max:255',
        ]);

        DB::table('mobile_menu_headers')->insert([
            'code' => strtoupper(trim($validated['code'])),
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ? trim($validated['subtitle']) : null,
            'icon_type' => $validated['icon_type'],
            'icon_value' => trim($validated['icon_value']),
            'action_type' => $validated['action_type'],
            'target_key' => $validated['target_key'] ? trim($validated['target_key']) : null,
            'badge_text' => $validated['badge_text'] ? trim($validated['badge_text']) : null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
            'is_enabled' => $request->boolean('is_enabled'),
            'disabled_message' => $validated['disabled_message'] ? trim($validated['disabled_message']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('master.mobile-menus.index')
            ->with('success', "Header menu '{$validated['title']}' berhasil ditambahkan.");
    }

    public function updateHeader(Request $request, $id)
    {
        $validated = $request->validate([
            'code' => "required|string|max:60|unique:mobile_menu_headers,code,{$id}",
            'title' => 'required|string|max:80',
            'subtitle' => 'nullable|string|max:180',
            'icon_type' => 'required|in:PRESET,SVG_PATH,IMAGE_URL',
            'icon_value' => 'required|string|max:4000',
            'action_type' => 'required|in:SCREEN,COMING_SOON,URL',
            'target_key' => 'nullable|string|max:255',
            'badge_text' => 'nullable|string|max:25',
            'sort_order' => 'required|integer|min:1|max:999',
            'disabled_message' => 'nullable|string|max:255',
        ]);

        DB::table('mobile_menu_headers')->where('id', $id)->update([
            'code' => strtoupper(trim($validated['code'])),
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ? trim($validated['subtitle']) : null,
            'icon_type' => $validated['icon_type'],
            'icon_value' => trim($validated['icon_value']),
            'action_type' => $validated['action_type'],
            'target_key' => $validated['target_key'] ? trim($validated['target_key']) : null,
            'badge_text' => $validated['badge_text'] ? trim($validated['badge_text']) : null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
            'is_enabled' => $request->boolean('is_enabled'),
            'disabled_message' => $validated['disabled_message'] ? trim($validated['disabled_message']) : null,
            'updated_at' => now(),
        ]);

        return redirect()->route('master.mobile-menus.index')
            ->with('success', "Header menu '{$validated['title']}' berhasil diperbarui.");
    }

    public function toggleHeaderActive($id)
    {
        $hdr = DB::table('mobile_menu_headers')->where('id', $id)->first();
        if (!$hdr) {
            return redirect()->route('master.mobile-menus.index')->with('error', 'Header menu tidak ditemukan.');
        }

        $next = !$hdr->is_active;
        DB::table('mobile_menu_headers')->where('id', $id)->update([
            'is_active' => $next,
            'updated_at' => now(),
        ]);

        $statusLabel = $next ? 'ditampilkan (Aktif)' : 'disembunyikan (Nonaktif)';
        return redirect()->route('master.mobile-menus.index')
            ->with('success', "Menu '{$hdr->title}' sekarang {$statusLabel} di aplikasi mobile.");
    }

    public function deleteHeader($id)
    {
        $hdr = DB::table('mobile_menu_headers')->where('id', $id)->first();
        if ($hdr) {
            DB::table('mobile_menu_details')->where('header_id', $id)->delete();
            DB::table('mobile_menu_headers')->where('id', $id)->delete();
        }

        return redirect()->route('master.mobile-menus.index')
            ->with('success', 'Header menu beserta sub-menu detailnya berhasil dihapus.');
    }

    public function storeDetail(Request $request)
    {
        $validated = $request->validate([
            'header_id' => 'required|exists:mobile_menu_headers,id',
            'code' => 'required|string|max:60|unique:mobile_menu_details,code',
            'title' => 'required|string|max:100',
            'subtitle' => 'nullable|string|max:180',
            'icon_type' => 'required|in:PRESET,SVG_PATH,IMAGE_URL',
            'icon_value' => 'required|string|max:4000',
            'action_type' => 'required|in:SCREEN,COMING_SOON,URL',
            'target_key' => 'nullable|string|max:255',
            'badge_text' => 'nullable|string|max:25',
            'sort_order' => 'required|integer|min:1|max:999',
            'disabled_message' => 'nullable|string|max:255',
        ]);

        DB::table('mobile_menu_details')->insert([
            'header_id' => (int) $validated['header_id'],
            'code' => strtoupper(trim($validated['code'])),
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ? trim($validated['subtitle']) : null,
            'icon_type' => $validated['icon_type'],
            'icon_value' => trim($validated['icon_value']),
            'action_type' => $validated['action_type'],
            'target_key' => $validated['target_key'] ? trim($validated['target_key']) : null,
            'badge_text' => $validated['badge_text'] ? trim($validated['badge_text']) : null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
            'is_enabled' => $request->boolean('is_enabled'),
            'disabled_message' => $validated['disabled_message'] ? trim($validated['disabled_message']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('master.mobile-menus.index')
            ->with('success', "Detail sub-menu '{$validated['title']}' berhasil ditambahkan.");
    }

    public function updateDetail(Request $request, $id)
    {
        $validated = $request->validate([
            'header_id' => 'required|exists:mobile_menu_headers,id',
            'code' => "required|string|max:60|unique:mobile_menu_details,code,{$id}",
            'title' => 'required|string|max:100',
            'subtitle' => 'nullable|string|max:180',
            'icon_type' => 'required|in:PRESET,SVG_PATH,IMAGE_URL',
            'icon_value' => 'required|string|max:4000',
            'action_type' => 'required|in:SCREEN,COMING_SOON,URL',
            'target_key' => 'nullable|string|max:255',
            'badge_text' => 'nullable|string|max:25',
            'sort_order' => 'required|integer|min:1|max:999',
            'disabled_message' => 'nullable|string|max:255',
        ]);

        DB::table('mobile_menu_details')->where('id', $id)->update([
            'header_id' => (int) $validated['header_id'],
            'code' => strtoupper(trim($validated['code'])),
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ? trim($validated['subtitle']) : null,
            'icon_type' => $validated['icon_type'],
            'icon_value' => trim($validated['icon_value']),
            'action_type' => $validated['action_type'],
            'target_key' => $validated['target_key'] ? trim($validated['target_key']) : null,
            'badge_text' => $validated['badge_text'] ? trim($validated['badge_text']) : null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
            'is_enabled' => $request->boolean('is_enabled'),
            'disabled_message' => $validated['disabled_message'] ? trim($validated['disabled_message']) : null,
            'updated_at' => now(),
        ]);

        return redirect()->route('master.mobile-menus.index')
            ->with('success', "Detail sub-menu '{$validated['title']}' berhasil diperbarui.");
    }

    public function toggleDetailActive($id)
    {
        $dtl = DB::table('mobile_menu_details')->where('id', $id)->first();
        if (!$dtl) {
            return redirect()->route('master.mobile-menus.index')->with('error', 'Detail menu tidak ditemukan.');
        }

        $next = !$dtl->is_active;
        DB::table('mobile_menu_details')->where('id', $id)->update([
            'is_active' => $next,
            'updated_at' => now(),
        ]);

        $statusLabel = $next ? 'ditampilkan (Aktif)' : 'disembunyikan (Nonaktif)';
        return redirect()->route('master.mobile-menus.index')
            ->with('success', "Sub-menu '{$dtl->title}' sekarang {$statusLabel}.");
    }

    public function deleteDetail($id)
    {
        DB::table('mobile_menu_details')->where('id', $id)->delete();

        return redirect()->route('master.mobile-menus.index')
            ->with('success', 'Detail sub-menu berhasil dihapus.');
    }
}
