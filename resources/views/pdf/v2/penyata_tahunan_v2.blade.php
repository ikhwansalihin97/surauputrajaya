<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Penyata Kewangan Tahunan (V2) - {{ $surau->nama_surau }}</title>
    <style>
        @page { margin: 25px 30px; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; line-height: 1.4; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px; }
        .header h2 { margin: 0; font-size: 16px; color: #0f172a; text-transform: uppercase; }
        .header p { margin: 2px 0 0; font-size: 11px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 8px; text-align: center; }
        .section-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .section-table th, .section-table td { border: 1px solid #cbd5e1; padding: 5px 8px; font-size: 10px; }
        .section-table th { background-color: #f1f5f9; text-align: left; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <p>PENYATA PENDAPATAN DAN PERBELANJAAN TAHUNAN</p>
        <p>Bagi Tahun Berakhir 31 Disember <strong>{{ $tahun }}</strong></p>
    </div>

    <table class="kpi-table">
        <tr>
            <td style="background-color: #f8fafc; width: 25%;">
                <small style="color: #64748b; display: block;">Baki Awal (1 Jan)</small>
                <strong style="font-size: 13px;">RM {{ number_format($tetapan->jumlah_baki_awal, 2) }}</strong>
            </td>
            <td style="background-color: #f0fdf4; width: 25%;">
                <small style="color: #16a34a; display: block;">Jumlah Pendapatan</small>
                <strong style="font-size: 13px; color: #16a34a;">+ RM {{ number_format($totalPendapatan, 2) }}</strong>
            </td>
            <td style="background-color: #fef2f2; width: 25%;">
                <small style="color: #dc2626; display: block;">Jumlah Perbelanjaan</small>
                <strong style="font-size: 13px; color: #dc2626;">- RM {{ number_format($totalPerbelanjaan, 2) }}</strong>
            </td>
            <td style="background-color: #eff6ff; width: 25%;">
                <small style="color: #2563eb; display: block;">Lebihan / (Kurangan)</small>
                <strong style="font-size: 13px; color: #1d4ed8;">RM {{ number_format($lebihan, 2) }}</strong>
            </td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px;">
        <tr style="vertical-align: top;">
            <td style="width: 49%; padding-right: 1%;">
                <table class="section-table">
                    <thead>
                        <tr>
                            <th colspan="2" style="background-color: #dcfce7; color: #166534;">A. PENDAPATAN / PENERIMAAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>1. Baki Bawa Ke Hadapan (Tunai)</strong></td>
                            <td class="text-end fw-bold">RM {{ number_format((float)($tetapan?->baki_awal_tunai ?? 0.0), 2) }}</td>
                        </tr>
                        <tr>
                            <td><strong>2. Baki Bawa Ke Hadapan (Bank)</strong></td>
                            <td class="text-end fw-bold">RM {{ number_format((float)($tetapan?->baki_awal_bank ?? 0.0), 2) }}</td>
                        </tr>
                        <tr style="background-color: #f0fdf4;">
                            <td colspan="2" style="font-weight: bold; color: #166534; font-size: 9.5px;">3. Pendapatan Mengikut Kategori</td>
                        </tr>
                        @forelse($pendapatanByKategori as $kat => $jum)
                            <tr>
                                <td style="padding-left: 14px;">&bull; {{ $kat }}</td>
                                <td class="text-end">RM {{ number_format($jum, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="color: #94a3b8; text-align: center;">Tiada rekod</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        @php
                            $bakiAwalJumlahPdf = (float)($tetapan?->jumlah_baki_awal ?? 0.0);
                            $jumlahKeseluruhanPenerimaanPdf = $bakiAwalJumlahPdf + $totalPendapatan;
                        @endphp
                        <tr style="background-color: #f1f5f9; font-weight: bold;">
                            <td>4. JUMLAH KESELURUHAN PENDAPATAN / PENERIMAAN (A)</td>
                            <td class="text-end">RM {{ number_format($jumlahKeseluruhanPenerimaanPdf, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>
            <td style="width: 49%; padding-left: 1%;">
                <table class="section-table">
                    <thead>
                        <tr>
                            <th colspan="2" style="background-color: #fee2e2; color: #991b1b;">B. PERBELANJAAN / PEMBAYARAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background-color: #fef2f2;">
                            <td colspan="2" style="font-weight: bold; color: #991b1b; font-size: 9.5px;">1. Perbelanjaan Mengikut Kategori</td>
                        </tr>
                        @forelse($perbelanjaanByKategori as $kat => $jum)
                            <tr>
                                <td style="padding-left: 14px;">&bull; {{ $kat }}</td>
                                <td class="text-end">RM {{ number_format($jum, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="color: #94a3b8; text-align: center;">Tiada rekod</td></tr>
                        @endforelse
                        <tr style="background-color: #fff1f2; font-weight: bold;">
                            <td>2. JUMLAH KESELURUHAN PERBELANJAAN (B)</td>
                            <td class="text-end">RM {{ number_format($totalPerbelanjaan, 2) }}</td>
                        </tr>
                        <tr style="background-color: {{ $lebihan >= 0 ? '#eff6ff' : '#fef2f2' }}; font-weight: bold;">
                            <td>3. LEBIHAN / (KURANGAN) BERSIH</td>
                            <td class="text-end">RM {{ number_format($lebihan, 2) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        @php
                            $bakiBukuAkhir = $bakiBuku ?? (($tetapan?->jumlah_baki_awal ?? 0.0) + ($totalPendapatan - $totalPerbelanjaan));
                        @endphp
                        <tr style="background-color: #f1f5f9; font-weight: bold;">
                            <td>BAKI TUNAI &amp; BANK PADA 31 DISEMBER {{ $tahun }}</td>
                            <td class="text-end">RM {{ number_format($bakiBukuAkhir, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>
        </tr>
    </table>

    {{-- BLOK 4 TANDATANGAN PENGESAHAN & PERAKUAN AUDIT --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 25px; page-break-inside: avoid;">
        <tr>
            <!-- 1. BENDAHARI -->
            <td style="width: 25%; text-align: center; padding: 6px; border: 1px solid #cbd5e1; font-size: 9px; vertical-align: top;">
                <div style="font-weight: bold; color: #475569; margin-bottom: 35px;">Disediakan Oleh:</div>
                <div style="font-weight: bold; border-top: 1px dotted #94a3b8; padding-top: 4px;">{{ $namaBendahari ?? 'Bendahari Surau' }}</div>
                <div style="color: #64748b; font-size: 8px;">Bendahari Surau</div>
            </td>
            <!-- 2. PENGERUSI -->
            <td style="width: 25%; text-align: center; padding: 6px; border: 1px solid #cbd5e1; font-size: 9px; vertical-align: top;">
                <div style="font-weight: bold; color: #475569; margin-bottom: 35px;">Disahkan Oleh:</div>
                <div style="font-weight: bold; border-top: 1px dotted #94a3b8; padding-top: 4px;">{{ $namaPengerusi ?? 'Pengerusi Surau' }}</div>
                <div style="color: #64748b; font-size: 8px;">Pengerusi Surau</div>
            </td>
            <!-- 3. PEMERIKSA KIRA-KIRA 1 -->
            <td style="width: 25%; text-align: center; padding: 6px; border: 1px solid #cbd5e1; font-size: 9px; vertical-align: top;">
                <div style="font-weight: bold; color: #475569; margin-bottom: 35px;">Diperiksa Oleh:</div>
                <div style="font-weight: bold; border-top: 1px dotted #94a3b8; padding-top: 4px;">{{ $namaPemeriksa1 ?? 'Pemeriksa Kira-Kira 1' }}</div>
                <div style="color: #64748b; font-size: 8px;">Pemeriksa Kira-Kira 1</div>
            </td>
            <!-- 4. PEMERIKSA KIRA-KIRA 2 -->
            <td style="width: 25%; text-align: center; padding: 6px; border: 1px solid #cbd5e1; font-size: 9px; vertical-align: top;">
                <div style="font-weight: bold; color: #475569; margin-bottom: 35px;">Diperiksa Oleh:</div>
                <div style="font-weight: bold; border-top: 1px dotted #94a3b8; padding-top: 4px;">{{ $namaPemeriksa2 ?? 'Pemeriksa Kira-Kira 2' }}</div>
                <div style="color: #64748b; font-size: 8px;">Pemeriksa Kira-Kira 2</div>
            </td>
        </tr>
    </table>

    <div style="font-size: 9px; color: #64748b; text-align: center; margin-top: 20px; border-top: 1px dotted #cbd5e1; padding-top: 8px;">
        Dokumen dijana secara digital melalui Sistem Pengurusan e-Surau JAWI (Modul Kewangan).
    </div>
</body>
</html>
