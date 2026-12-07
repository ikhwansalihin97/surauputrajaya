<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Laporan Aliran Bulanan (V2) - {{ $surau->nama_surau }}</title>
    <style>
        @page { margin: 25px 30px; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; line-height: 1.4; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px; }
        .header h2 { margin: 0; font-size: 16px; color: #0f172a; text-transform: uppercase; }
        .header p { margin: 2px 0 0; font-size: 11px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 8px; text-align: center; }
        .tx-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .tx-table th, .tx-table td { border: 1px solid #cbd5e1; padding: 6px 8px; font-size: 10px; }
        .tx-table th { background-color: #f1f5f9; text-align: left; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .text-success { color: #16a34a; }
        .text-danger { color: #dc2626; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <p>LAPORAN ALIRAN TUNAI BULANAN (SISTEM PINTAR V2)</p>
        <p>Bagi Bulan: <strong>{{ $namaBulanPenuh }} ({{ $bulan }})</strong></p>
    </div>

    <table class="kpi-table">
        <tr>
            <td style="background-color: #f8fafc;">
                <small style="color: #64748b; display: block;">1. Baki Bawa Ke Hadapan</small>
                <strong style="font-size: 13px;">RM {{ number_format($bakiBF, 2) }}</strong>
            </td>
            <td style="background-color: #f0fdf4;">
                <small style="color: #16a34a; display: block;">2. Jumlah Pendapatan (+)</small>
                <strong style="font-size: 13px; color: #16a34a;">+ RM {{ number_format($totalMasuk, 2) }}</strong>
            </td>
            <td style="background-color: #fef2f2;">
                <small style="color: #dc2626; display: block;">3. Jumlah Perbelanjaan (-)</small>
                <strong style="font-size: 13px; color: #dc2626;">- RM {{ number_format($totalKeluar, 2) }}</strong>
            </td>
            <td style="background-color: #eff6ff;">
                <small style="color: #2563eb; display: block;">4. Baki Akhir Buku Tunai</small>
                <strong style="font-size: 13px; color: #1d4ed8;">RM {{ number_format($bakiAkhir, 2) }}</strong>
            </td>
        </tr>
    </table>

    <table class="tx-table">
        <thead>
            <tr>
                <th style="width: 25px;">#</th>
                <th style="width: 65px;">Tarikh</th>
                <th style="width: 45px;">Jenis</th>
                <th style="width: 130px;">Kategori</th>
                <th>Keterangan / Butiran</th>
                <th style="width: 75px;" class="text-end">Jumlah (RM)</th>
                <th style="width: 80px;" class="text-end">Baki (RM)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $runningPdf = $bakiBF;
                $tarikhAwal = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->format('d/m/Y');
            @endphp
            {{-- BARIS BAKI BAWA KE HADAPAN --}}
            <tr style="background-color: #fef9c3; font-weight: bold;">
                <td>-</td>
                <td>{{ $tarikhAwal }}</td>
                <td>B/F</td>
                <td>Baki Pembukaan</td>
                <td>BAKI BAWA KE HADAPAN (BROUGHT FORWARD)</td>
                <td class="text-end" style="color: #64748b;">-</td>
                <td class="text-end" style="color: #1d4ed8;">RM {{ number_format($runningPdf, 2) }}</td>
            </tr>
            @forelse($transaksiList as $i => $t)
                @php
                    $isMasuk = $t->jenis === 'PENDAPATAN';
                    $isPindahan = $t->jenis === 'PINDAHAN';
                    if ($isMasuk) {
                        $runningPdf += $t->jumlah;
                    } elseif (!$isPindahan) {
                        $runningPdf -= $t->jumlah;
                    }
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $t->tarikh->format('d/m/Y') }}</td>
                    <td>{{ $isPindahan ? 'Pindahan' : ($isMasuk ? 'Masuk' : 'Keluar') }}</td>
                    <td>{{ $t->kategori }}</td>
                    <td>{{ $t->keterangan }}</td>
                    <td class="text-end fw-bold {{ $isPindahan ? '' : ($isMasuk ? 'text-success' : 'text-danger') }}">
                        {{ $isPindahan ? '⇄' : ($isMasuk ? '+' : '-') }} {{ number_format($t->jumlah, 2) }}
                    </td>
                    <td class="text-end fw-bold">
                        RM {{ number_format($runningPdf, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #94a3b8; padding: 20px;">
                        Tiada sebarang rekod transaksi tambahan bagi bulan ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="5">BAKI AKHIR BUKU TUNAI PADA AKHIR BULAN:</td>
                <td class="text-end" style="color: #64748b;">-</td>
                <td class="text-end" style="color: #1d4ed8;">RM {{ number_format($bakiAkhir, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if($tutup && $tutup->baki_penyata_bank !== null)
        <table style="width: 100%; border: 1px solid #cbd5e1; border-collapse: collapse; margin-top: 10px; font-size: 10px;">
            <tr style="background-color: #f8fafc;">
                <th colspan="2" style="padding: 6px 8px; text-align: left; border-bottom: 1px solid #cbd5e1;">Penyata Bank &amp; Perdamaian Bank Akhir Bulan</th>
            </tr>
            <tr>
                <td style="padding: 5px 8px; border-right: 1px solid #cbd5e1; width: 60%;">
                    Nama Bank: <strong>{{ $tutup->nama_bank }}</strong> | No. Akaun: <strong>{{ $tutup->no_akaun_bank }}</strong>
                    @if($surau->tarikh_pembukaan_akaun)
                        | Tarikh Buka Akaun: <strong>{{ $surau->tarikh_pembukaan_akaun->format('d/m/Y') }}</strong>
                    @endif
                </td>
                <td style="padding: 5px 8px;">
                    Baki Buku Bank: <strong>RM {{ number_format($tutup->baki_akhir_bank ?? 0, 2) }}</strong> |
                    Baki Penyata Bank: <strong>RM {{ number_format($tutup->baki_penyata_bank, 2) }}</strong><br>
                    Tunai di Tangan: <strong>RM {{ number_format($tutup->baki_akhir_tunai ?? 0, 2) }}</strong> |
                    Varians Bank: <strong style="color: {{ abs($tutup->perbezaan_rekod_bank) < 0.01 ? '#16a34a' : '#dc2626' }};">RM {{ number_format($tutup->perbezaan_rekod_bank, 2) }}</strong>
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
