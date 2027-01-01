<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Stock Adjustment — {{ $doc->doc_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 20px;
            font-size: 12px;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 28px 34px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            position: relative;
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .company-name { font-size: 16px; font-weight: 800; letter-spacing: 0.3px; }
        .company-sub { font-size: 11px; color: #475569; margin-top: 2px; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        .doc-num { font-family: Consolas, monospace; font-size: 12px; font-weight: 700; color: #334155; margin-top: 3px; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            margin-top: 4px;
        }
        .badge-posted { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-void { background: #ffe4e6; color: #9f1239; border: 1px solid #fda4af; }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 24px;
            margin-bottom: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
        }
        .meta-row { display: flex; gap: 8px; }
        .meta-label { width: 120px; color: #64748b; font-weight: 600; shrink: 0; }
        .meta-val { font-weight: 700; color: #0f172a; flex: 1; }
        .ba-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 11px 14px;
            margin-bottom: 16px;
            background: #ffffff;
        }
        .ba-title { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #475569; margin-bottom: 4px; }
        .ba-text { font-size: 12px; line-height: 1.5; color: #0f172a; white-space: pre-line; }
        .void-box {
            border: 1px solid #fda4af;
            background: #fff1f2;
            color: #9f1239;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-size: 11.5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 11.5px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
        }
        th {
            background: #1e293b;
            color: #ffffff;
            font-weight: 700;
            text-align: left;
            font-size: 10.5px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mono { font-family: Consolas, monospace; }
        .qty-in { color: #047857; font-weight: 800; }
        .qty-out { color: #be123c; font-weight: 800; }
        tfoot td {
            background: #f1f5f9;
            font-weight: 800;
        }
        .sign-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .sign-box {
            text-align: center;
        }
        .sign-role { font-weight: 700; font-size: 11.5px; color: #334155; }
        .sign-space { height: 68px; }
        .sign-line {
            border-top: 1px solid #0f172a;
            width: 75%;
            margin: 0 auto;
            padding-top: 5px;
            font-weight: 800;
            font-size: 11.5px;
        }
        .sign-sub { font-size: 10px; color: #64748b; margin-top: 2px; }
        .footer-note {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px dashed #cbd5e1;
            font-size: 10px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; border-radius: 0; padding: 10px 14px; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('inventory.adjustment') }}" class="btn">&larr; Kembali ke Stock Adjustment</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <div class="company-name">PT WAHANA PUTRA YUDHA</div>
                <div class="company-sub">Telkomsel Authorized Partner &bull; Velo Dash ERP</div>
            </div>
            <div class="doc-title">
                <h1>Berita Acara Stock Adjustment</h1>
                <div class="doc-num">{{ $doc->doc_number }}</div>
                <span class="badge {{ $doc->status === 'VOID' ? 'badge-void' : 'badge-posted' }}">
                    {{ $doc->status === 'VOID' ? 'DIBATALKAN (VOID)' : 'SAH / POSTED' }}
                </span>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-row">
                <div class="meta-label">Tanggal SA</div>
                <div class="meta-val">: {{ date('d M Y', strtotime($doc->adjustment_date)) }}</div>
            </div>
            <div class="meta-row">
                <div class="meta-label">Area Cluster / TAP</div>
                <div class="meta-val">: {{ $doc->cluster_name ?? '-' }} / {{ $doc->tap_name ?? '-' }}</div>
            </div>
            <div class="meta-row">
                <div class="meta-label">Gudang</div>
                <div class="meta-val">: {{ $doc->warehouse_name }} ({{ $doc->warehouse_type }})</div>
            </div>
            <div class="meta-row">
                <div class="meta-label">Jenis Penyesuaian</div>
                <div class="meta-val">:
                    @if($doc->adjustment_type === 'PLUS')
                        Penambahan Stok (+)
                    @elseif($doc->adjustment_type === 'MINUS')
                        Pengurangan Stok (-)
                    @else
                        Campuran (+ / -)
                    @endif
                </div>
            </div>
        </div>

        <div class="ba-box">
            <div class="ba-title">Deskripsi / Keterangan Berita Acara</div>
            <div class="ba-text">{{ $doc->description ?: '-' }}</div>
        </div>

        @if($doc->status === 'VOID')
            <div class="void-box">
                <strong>DOKUMEN INI TELAH DI-VOID</strong> oleh <strong>{{ $doc->voided_by ?: '-' }}</strong>
                pada {{ $doc->voided_at ? date('d M Y H:i', strtotime($doc->voided_at)) : '-' }}.<br>
                Alasan VOID: {{ $doc->void_reason ?: '-' }}
            </div>
        @endif

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 36px;">No</th>
                    <th style="width: 170px;">SKU</th>
                    <th>Nama Produk</th>
                    <th class="text-center" style="width: 70px;">Tipe</th>
                    <th class="text-right" style="width: 85px;">Stok Awal</th>
                    <th class="text-right" style="width: 85px;">Qty Adj</th>
                    <th class="text-right" style="width: 85px;">Saldo Akhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $i => $it)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td class="mono">{{ $it->sku }}</td>
                        <td><strong>{{ $it->product_name }}</strong></td>
                        <td class="text-center">
                            @if($it->mutation_type === 'IN')
                                <span class="qty-in">MASUK (+)</span>
                            @else
                                <span class="qty-out">KELUAR (-)</span>
                            @endif
                        </td>
                        <td class="text-right mono">{{ number_format((int) $it->balance_before, 0, ',', '.') }}</td>
                        <td class="text-right mono {{ $it->mutation_type === 'IN' ? 'qty-in' : 'qty-out' }}">
                            {{ $it->mutation_type === 'IN' ? '+' : '-' }}{{ number_format((int) $it->quantity, 0, ',', '.') }}
                        </td>
                        <td class="text-right mono"><strong>{{ number_format((int) $it->balance_after, 0, ',', '.') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right">TOTAL ({{ count($items) }} ITEM)</td>
                    <td class="text-right mono" colspan="2">
                        @if((int) $doc->total_qty_in > 0)
                            <span class="qty-in">+{{ number_format((int) $doc->total_qty_in, 0, ',', '.') }}</span>
                        @endif
                        @if((int) $doc->total_qty_in > 0 && (int) $doc->total_qty_out > 0)
                            /
                        @endif
                        @if((int) $doc->total_qty_out > 0)
                            <span class="qty-out">-{{ number_format((int) $doc->total_qty_out, 0, ',', '.') }}</span>
                        @endif
                    </td>
                </tr>
            </tfoot>
        </table>

        <p style="font-size: 11px; color: #334155; margin: 0 0 8px 0;">
            Demikian Berita Acara Penyesuaian Stok ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya.
        </p>

        <div class="sign-grid">
            <div class="sign-box">
                <div class="sign-role">Dibuat Oleh,</div>
                <div class="sign-space"></div>
                <div class="sign-line">{{ $doc->created_by ?: '_______________________' }}</div>
                <div class="sign-sub">Admin / Inventory</div>
            </div>
            <div class="sign-box">
                <div class="sign-role">Disetujui Oleh,</div>
                <div class="sign-space"></div>
                <div class="sign-line">&nbsp;</div>
                <div class="sign-sub">Nama &amp; Jabatan Penyetuju</div>
            </div>
        </div>

        <div class="footer-note">
            <span>Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</span>
            <span>Dokumen: {{ $doc->doc_number }}</span>
        </div>
    </div>
</body>
</html>
