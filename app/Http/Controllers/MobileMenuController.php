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
                'label' => 'Order (Keranjang)',
                'path' => 'M3,4 H5 L7.5,15 H18 L20.5,7 H6 M9,19 h0.1 M17,19 h0.1',
                'tile_start' => '#8A1538',
                'tile_end' => '#E0527A',
                'tile_svg' => '<path stroke="#FFFFFF" stroke-opacity="0.78" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" fill="none" d="M5,8h5l4.5,21h22"/><path fill="#FFE9A8" d="M25.6,5H31.4A2.6,2.6 0 0 1 34,7.6V13.4A2.6,2.6 0 0 1 31.4,16H25.6A2.6,2.6 0 0 1 23,13.4V7.6A2.6,2.6 0 0 1 25.6,5Z"/><path fill="#FFFFFF" d="M12,15h29l-4,14H15.5z"/><path stroke="#000000" stroke-opacity="0.20" stroke-width="2.2" stroke-linecap="round" fill="none" d="M22,17.5l0.8,9M29,17.5v9M36,17.5l-0.8,9"/><path fill="#FFFFFF" fill-opacity="0.78" d="M15.4,37.5a3.6,3.6 0 1 0 7.2,0a3.6,3.6 0 1 0 -7.2,0Z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M30.4,37.5a3.6,3.6 0 1 0 7.2,0a3.6,3.6 0 1 0 -7.2,0Z"/>',
            ],
            'package' => [
                'label' => 'Stok Sales (Kotak)',
                'path' => 'M4,8 L12,4 L20,8 V16 L12,20 L4,16 Z M4,8 L12,12 L20,8 M12,12 V20',
                'tile_start' => '#E58A00',
                'tile_end' => '#FFC24D',
                'tile_svg' => '<path fill="#FFFFFF" fill-opacity="0.42" d="M24,6l18,8l-18,8l-18,-8z"/><path fill="#FFFFFF" d="M6,14l18,8v20L6,34z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M42,14L24,22v20l18,-8z"/><path fill="#FFE9A8" d="M17.5,9.2l18,8l-5.5,2.6l-18,-8z"/>',
            ],
            'pnl' => [
                'label' => 'PNL (Grafik Tren)',
                'path' => 'M4,5 V19 H20 M7,14 L11,10 L14,13 L19,7 M16,7 H19 V10',
                'tile_start' => '#139A83',
                'tile_end' => '#55D6AE',
                'tile_svg' => '<path fill="#FFFFFF" fill-opacity="0.42" d="M9.5,28H13.5A2.5,2.5 0 0 1 16,30.5V38.5A2.5,2.5 0 0 1 13.5,41H9.5A2.5,2.5 0 0 1 7,38.5V30.5A2.5,2.5 0 0 1 9.5,28Z"/><path fill="#FFFFFF" d="M22,20H26A2.5,2.5 0 0 1 28.5,22.5V38.5A2.5,2.5 0 0 1 26,41H22A2.5,2.5 0 0 1 19.5,38.5V22.5A2.5,2.5 0 0 1 22,20Z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M34.5,11H38.5A2.5,2.5 0 0 1 41,13.5V38.5A2.5,2.5 0 0 1 38.5,41H34.5A2.5,2.5 0 0 1 32,38.5V13.5A2.5,2.5 0 0 1 34.5,11Z"/><path stroke="#FFE9A8" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" fill="none" d="M6,21l12,-8l8,5l15,-12"/><path stroke="#FFE9A8" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" fill="none" d="M33,6h9v9"/>',
            ],
            'history' => [
                'label' => 'Riwayat Penjualan',
                'path' => 'M5,8 C6.5,5.5 9,4 12,4 C16.4,4 20,7.6 20,12 S16.4,20 12,20 C8,20 4.8,17 4.1,13.5 M5,4 V8 H9 M12,8 V12 L15,14',
                'tile_start' => '#6B3FA0',
                'tile_end' => '#B07CE0',
                'tile_svg' => '<path fill="#FFFFFF" fill-opacity="0.42" d="M13.5,27a13.5,13.5 0 1 0 27,0a13.5,13.5 0 1 0 -27,0Z"/><path stroke="#FFFFFF" stroke-width="4" stroke-linecap="round" fill="none" d="M10,27A17,17 0 1 0 15,15"/><path fill="#FFE9A8" d="M8,20.5l1.5,-10.5l10,5z"/><path stroke="#FFFFFF" stroke-opacity="0.78" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" fill="none" d="M27,19v9l6,4"/>',
            ],
            'outlet' => [
                'label' => 'Daftar Outlet (Toko)',
                'path' => 'M4,9 L5.5,4 H18.5 L20,9 M4,9 C4,10.6 5.3,12 7,12 C8.7,12 10,10.6 10,9 C10,10.6 11.3,12 13,12 C14.7,12 16,10.6 16,9 C16,10.6 17.3,12 19,12 C19.4,12 19.7,11.9 20,11.7 M5,12 V20 H19 V12 M10,20 V15 H14 V20',
                'tile_start' => '#C2185B',
                'tile_end' => '#F06A91',
                'tile_svg' => '<path fill="#FFFFFF" fill-opacity="0.42" d="M11.5,21H36.5A2.5,2.5 0 0 1 39,23.5V38.5A2.5,2.5 0 0 1 36.5,41H11.5A2.5,2.5 0 0 1 9,38.5V23.5A2.5,2.5 0 0 1 11.5,21Z"/><path fill="#FFFFFF" d="M6,11h9L13.5,21H3z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M15,11h9L24,21H13.5z"/><path fill="#FFFFFF" d="M24,11h9L34.5,21H24z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M33,11h9L45,21H34.5z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M22,28H27A2,2 0 0 1 29,30V39A2,2 0 0 1 27,41H22A2,2 0 0 1 20,39V30A2,2 0 0 1 22,28Z"/><path fill="#FFE9A8" d="M13.2,26H16.3A1.2,1.2 0 0 1 17.5,27.2V30.8A1.2,1.2 0 0 1 16.3,32H13.2A1.2,1.2 0 0 1 12,30.8V27.2A1.2,1.2 0 0 1 13.2,26Z"/><path fill="#FFE9A8" d="M32.7,26H35.8A1.2,1.2 0 0 1 37,27.2V30.8A1.2,1.2 0 0 1 35.8,32H32.7A1.2,1.2 0 0 1 31.5,30.8V27.2A1.2,1.2 0 0 1 32.7,26Z"/>',
            ],
            'consignment' => [
                'label' => 'Konsinyasi (3 Kotak)',
                'path' => 'M4,14 H11 V20 H4 Z M13,14 H20 V20 H13 Z M8.5,5 H15.5 V11 H8.5 Z',
                'tile_start' => '#2563C9',
                'tile_end' => '#6EA2F5',
                'tile_svg' => '<path fill="#FFFFFF" d="M8,27H19A3,3 0 0 1 22,30V39A3,3 0 0 1 19,42H8A3,3 0 0 1 5,39V30A3,3 0 0 1 8,27Z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M29,27H40A3,3 0 0 1 43,30V39A3,3 0 0 1 40,42H29A3,3 0 0 1 26,39V30A3,3 0 0 1 29,27Z"/><path fill="#FFFFFF" fill-opacity="0.42" d="M18.5,9H29.5A3,3 0 0 1 32.5,12V21A3,3 0 0 1 29.5,24H18.5A3,3 0 0 1 15.5,21V12A3,3 0 0 1 18.5,9Z"/><path stroke="#FFE9A8" stroke-width="2.6" stroke-linecap="round" fill="none" d="M9,33h8M30,33h8M19.5,15h9"/>',
            ],
            'truck' => [
                'label' => 'Kunjungan (Truk)',
                'path' => 'M3,6 H14 V16 H3 Z M14,9 H18 L21,12 V16 H14 Z M7,18 a2,2 0 1 1 0,0.01 M17,18 a2,2 0 1 1 0,0.01',
                'tile_start' => '#0E8F9B',
                'tile_end' => '#4FD0D8',
                'tile_svg' => '<path fill="#FFFFFF" d="M6.5,13H25.5A3.5,3.5 0 0 1 29,16.5V30.5A3.5,3.5 0 0 1 25.5,34H6.5A3.5,3.5 0 0 1 3,30.5V16.5A3.5,3.5 0 0 1 6.5,13Z"/><path fill="#FFFFFF" fill-opacity="0.78" d="M29,20h8.5l7,8.5V34H29z"/><path fill="#FFFFFF" fill-opacity="0.42" d="M32,22.5h4.6l4.2,5.2H32z"/><path stroke="#FFE9A8" stroke-width="3" stroke-linecap="round" fill="none" d="M8,20h15"/><path fill="#FFFFFF" fill-opacity="0.92" d="M8.4,37a4.6,4.6 0 1 0 9.2,0a4.6,4.6 0 1 0 -9.2,0Z"/><path fill="#FFFFFF" fill-opacity="0.92" d="M31.4,37a4.6,4.6 0 1 0 9.2,0a4.6,4.6 0 1 0 -9.2,0Z"/><path fill="#000000" fill-opacity="0.20" d="M11.2,37a1.8,1.8 0 1 0 3.6,0a1.8,1.8 0 1 0 -3.6,0Z"/><path fill="#000000" fill-opacity="0.20" d="M34.2,37a1.8,1.8 0 1 0 3.6,0a1.8,1.8 0 1 0 -3.6,0Z"/>',
            ],
            'mutation' => [
                'label' => 'Mutasi Stok (Dua Panah)',
                'path' => 'M4,9 H18 M14,5 L18,9 L14,13 M20,15 H6 M10,11 L6,15 L10,19',
                'tile_start' => '#D9541E',
                'tile_end' => '#FF9A5C',
                'tile_svg' => '<path stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" fill="none" d="M7,16h25"/><path fill="#FFFFFF" d="M30,7l12,9l-12,9z"/><path stroke="#FFE9A8" stroke-width="5" stroke-linecap="round" fill="none" d="M41,32H16"/><path fill="#FFE9A8" d="M18,23l-12,9l12,9z"/>',
            ],
            'perdana' => [
                'label' => 'Kartu SIM / Perdana',
                'path' => 'M6,3 H14 L18,7 V21 H6 Z M9,12 H15 V18 H9 Z',
                'tile_start' => '#E58A00',
                'tile_end' => '#FFC24D',
            ],
            'voucher' => [
                'label' => 'Voucher / Kupon',
                'path' => 'M3,7 H21 V10 C18.5,10 18.5,14 21,14 V17 H3 V14 C5.5,14 5.5,10 3,10 Z M14,9 V15',
                'tile_start' => '#D97706',
                'tile_end' => '#FBBF24',
            ],
            'orbit' => [
                'label' => 'Modem / Orbit',
                'path' => 'M5,14 H19 V20 H5 Z M8,14 V6 M16,14 V6 M8,17 h0.1',
                'tile_start' => '#1D4ED8',
                'tile_end' => '#60A5FA',
            ],
            'receipt' => [
                'label' => 'Nota / Faktur',
                'path' => 'M5,3 H19 V21 L16,19 L14,21 L12,19 L10,21 L8,19 L5,21 Z M9,8 H15 M9,12 H15',
                'tile_start' => '#8A1538',
                'tile_end' => '#E0527A',
            ],
            'wallet' => [
                'label' => 'Dompet / Setoran',
                'path' => 'M4,7 H19 C20.1,7 21,7.9 21,9 V18 C21,19.1 20.1,20 19,20 H5 C3.9,20 3,19.1 3,18 V7 C3,5.3 4.3,4 6,4 H18 M17,13.5 h0.1',
                'tile_start' => '#0F766E',
                'tile_end' => '#34D399',
            ],
            'qr_code' => [
                'label' => 'Scan Barcode / ICCID',
                'path' => 'M4,4 H9 V9 H4 Z M15,4 H20 V9 H15 Z M4,15 H9 V20 H4 Z M15,15 H17 V17 H15 Z M18,18 H20 V20 H18 Z M15,20 H17 M20,15 V17',
                'tile_start' => '#475569',
                'tile_end' => '#94A3B8',
            ],
            'map_pin' => [
                'label' => 'Lokasi / Kunjungan PJP',
                'path' => 'M12,21 C12,21 19,15.2 19,10 C19,6.1 15.9,3 12,3 S5,6.1 5,10 C5,15.2 12,21 12,21 Z M12,7.5 a2.5,2.5 0 1 1 0,5 a2.5,2.5 0 1 1 0,-5 Z',
                'tile_start' => '#0E8F9B',
                'tile_end' => '#4FD0D8',
            ],
            'users' => [
                'label' => 'Pelanggan / Tim',
                'path' => 'M9,5 a3.5,3.5 0 1 1 0,7 a3.5,3.5 0 1 1 0,-7 Z M3,19 C3,16 5.7,14.5 9,14.5 S15,16 15,19 M16,6 a3,3 0 0 1 0,6 M17,14.8 C19.3,15.3 21,16.7 21,19',
                'tile_start' => '#6D28D9',
                'tile_end' => '#A78BFA',
            ],
            'tag' => [
                'label' => 'Harga / Promo',
                'path' => 'M3,12 V4 H11 L20,13 L13,20 Z M7.5,7.5 h0.1',
                'tile_start' => '#BE185D',
                'tile_end' => '#F472B6',
            ],
            'calendar' => [
                'label' => 'Jadwal / Kalender',
                'path' => 'M4,6 H20 V20 H4 Z M8,3 V7 M16,3 V7 M4,10 H20',
                'tile_start' => '#2563C9',
                'tile_end' => '#6EA2F5',
            ],
            'refresh' => [
                'label' => 'Retur / Tukar Barang',
                'path' => 'M20,11 C19.5,6.8 16,4 12,4 C8.5,4 5.5,6.2 4.4,9.5 M4,5 V9.5 H8.5 M4,13 C4.5,17.2 8,20 12,20 C15.5,20 18.5,17.8 19.6,14.5 M20,19 V14.5 H15.5',
                'tile_start' => '#D9541E',
                'tile_end' => '#FF9A5C',
            ],
            'check_circle' => [
                'label' => 'Persetujuan / Verifikasi',
                'path' => 'M12,3 a9,9 0 1 1 0,18 a9,9 0 1 1 0,-18 Z M8.5,12.5 L11,15 L16,9.5',
                'tile_start' => '#139A83',
                'tile_end' => '#55D6AE',
            ],
            'file_text' => [
                'label' => 'Laporan / Dokumen',
                'path' => 'M6,3 H14 L19,8 V21 H6 Z M14,3 V8 H19 M9,13 H15 M9,17 H13',
                'tile_start' => '#6B3FA0',
                'tile_end' => '#B07CE0',
            ],
            'sparkles' => [
                'label' => 'Program / Insentif',
                'path' => 'M12,3 L14,8.5 L19.5,10.5 L14,12.5 L12,18 L10,12.5 L4.5,10.5 L10,8.5 Z M19,16 L19.8,18.2 L22,19 L19.8,19.8 L19,22 L18.2,19.8 L16,19 L18.2,18.2 Z',
                'tile_start' => '#C2185B',
                'tile_end' => '#F06A91',
            ],
        ];
    }

    /**
     * Normalisasi kolom JSON `allowed_sales_levels` menjadi array huruf besar unik.
     * Array kosong berarti terbuka untuk semua level sales.
     */
    public static function parseAllowedLevels($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }
        return collect($raw)
            ->map(fn ($v) => strtoupper(trim((string) $v)))
            ->filter(fn ($v) => $v !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function encodeAllowedLevels(Request $request): ?string
    {
        $levels = static::parseAllowedLevels($request->input('allowed_sales_levels', []));
        if (empty($levels)) {
            return null;
        }
        return json_encode($levels, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Payload JSON menu aktif (Header + Detail aktif) untuk dikonsumsi API Mobile Flutter.
     * Jika $salesLevel diberikan (misal SALES, SPV, BM, GM), menu header/detail yang tidak
     * mencakup level tersebut otomatis disembunyikan.
     */
    public static function getActiveMenusPayload(?string $salesLevel = null): array
    {
        if (!Schema::hasTable('mobile_menu_headers')) {
            return [];
        }

        $normalizedLevel = $salesLevel !== null ? strtoupper(trim($salesLevel)) : null;
        if ($normalizedLevel === '' || $normalizedLevel === '-') {
            $normalizedLevel = null;
        }

        $isAllowedForLevel = function ($rawAllowed) use ($normalizedLevel): bool {
            if ($normalizedLevel === null) {
                return true;
            }
            $allowed = static::parseAllowedLevels($rawAllowed);
            if (empty($allowed)) {
                return true;
            }
            return in_array($normalizedLevel, $allowed, true);
        };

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
            if (!$isAllowedForLevel($hdr->allowed_sales_levels ?? null)) {
                continue;
            }

            $iconType = strtoupper(trim((string) $hdr->icon_type));
            $iconValue = trim((string) $hdr->icon_value);

            $rawDetails = $detailsGrouped->get($hdr->id, collect());
            $detailItems = [];
            foreach ($rawDetails as $dtl) {
                if (!$isAllowedForLevel($dtl->allowed_sales_levels ?? null)) {
                    continue;
                }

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

            // Jika header punya sub-menu aktif tapi tidak ada satu pun yang cocok dengan level user, sembunyikan header
            if ($rawDetails->isNotEmpty() && empty($detailItems)) {
                continue;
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
        $salesLevels = Schema::hasTable('sales_levels')
            ? DB::table('sales_levels')->where('status', 'ACTIVE')->orderBy('id')->get()
            : collect();

        foreach ($headers as $hdr) {
            $hdr->allowed_levels = static::parseAllowedLevels($hdr->allowed_sales_levels ?? null);
            $hdr->details = $detailsByHeader->get($hdr->id, collect())->map(function ($dtl) {
                $dtl->allowed_levels = static::parseAllowedLevels($dtl->allowed_sales_levels ?? null);
                return $dtl;
            })->values();
        }

        return view('master.mobile_menus', compact('headers', 'presetIcons', 'salesLevels'));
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
            'allowed_sales_levels' => 'nullable|array',
            'allowed_sales_levels.*' => 'string|max:30',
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
            'allowed_sales_levels' => $this->encodeAllowedLevels($request),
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
            'allowed_sales_levels' => 'nullable|array',
            'allowed_sales_levels.*' => 'string|max:30',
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
            'allowed_sales_levels' => $this->encodeAllowedLevels($request),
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
            'allowed_sales_levels' => 'nullable|array',
            'allowed_sales_levels.*' => 'string|max:30',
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
            'allowed_sales_levels' => $this->encodeAllowedLevels($request),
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
            'allowed_sales_levels' => 'nullable|array',
            'allowed_sales_levels.*' => 'string|max:30',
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
            'allowed_sales_levels' => $this->encodeAllowedLevels($request),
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
