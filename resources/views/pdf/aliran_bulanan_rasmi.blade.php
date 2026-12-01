<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Aliran Tunai Bulanan - {{ $namaBulanPenuh }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.4; margin: 0; padding: 15px; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px; }
        .header h2 { margin: 0; font-size: 16px; text-transform: uppercase; color: #0f172a; }
        .header h3 { margin: 4px 0 0 0; font-size: 13px; font-weight: normal; color: #334155; }
        .header p { margin: 3px 0 0 0; font-size: 10px; color: #64748b; }

        .meta-box { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 10px; }
        .meta-box td { padding: 4px 8px; vertical-align: top; }
        .meta-box tr.highlight { background-color: #f1f5f9; }

        .section-title { font-size: 11.5px; font-weight: bold; background-color: #e2e8f0; padding: 5px 8px; margin-top: 15px; margin-bottom: 5px; border-left: 4px solid #1e40af; }

        .fin-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10px; }
        .fin-table th, .fin-table td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        .fin-table th { background-color: #f8fafc; font-weight: bold; text-transform: uppercase; font-size: 9.5px; color: #475569; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }

        .summary-box { width: 100%; border-collapse: collapse; margin: 15px 0; border: 1.5px solid #0f172a; }
        .summary-box td { padding: 8px 12px; font-size: 11px; }

        .signoff-table { width: 100%; border-collapse: collapse; margin-top: 25px; page-break-inside: avoid; }
        .signoff-table td { width: 50%; border: 1px solid #94a3b8; padding: 10px; vertical-align: top; text-align: center; }
        .signoff-title { font-size: 9.5px; font-weight: bold; color: #475569; text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px dashed #cbd5e1; padding-bottom: 4px; }
        .badge-digital { display: inline-block; padding: 3px 6px; font-size: 8.5px; font-weight: bold; border-radius: 3px; }
        .badge-success { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-warning { background-color: #fef9c3; color: #854d0e; border: 1px solid #fde047; }

        .footer-note { font-size: 9px; color: #64748b; text-align: center; margin-top: 25px; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>

    {{-- HEADER --}}
    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <h3>LAPORAN TERPERINCI ALIRAN TUNAI BULANAN</h3>
        <p>BAGI BULAN {{ strtoupper($namaBulanPenuh) }} &bull; SESI: {{ $sesi ? $sesi->label : '-' }}</p>
    </div>

    {{-- MAKLUMAT SURAU & STATUS PENGESAHAN --}}
    <table class="meta-box">
        <tr class="highlight">
            <td width="20%"><strong>No. Rujukan JAWI</strong></td>
            <td width="30%">: {{ $surau->no_rujukan_jawi ?? 'SPS/JAWI/' . $surau->id }}</td>
            <td width="20%"><strong>Bulan / Tahun</strong></td>
            <td width="30%">: {{ $namaBulanPenuh }}</td>
        </tr>
        <tr>
            <td><strong>Kategori Surau</strong></td>
            <td>: {{ $surau->kategori_surau }}</td>
            <td><strong>Status Pengerusi</strong></td>
            <td>: 
                @if($pengesahan && $pengesahan->status === 'DISAHKAN')
                    <strong style="color: #16a34a;">DISAHKAN ({{ $pengesahan->tarikh_tindakan ? $pengesahan->tarikh_tindakan->format('d/m/Y') : '-' }})</strong>
                @elseif($pengesahan && $pengesahan->status === 'MENUNGGU')
                    <strong style="color: #d97706;">MENUNGGU PENGESAHAN PENGERUSI</strong>
                @elseif($pengesahan && $pengesahan->status === 'KUIRI')
                    <strong style="color: #dc2626;">KUIRI ({{ $pengesahan->catatan ?? 'Perlu Tindakan' }})</strong>
                @else
                    <span style="color: #64748b;">DRAF (BELUM DIHANTAR)</span>
                @endif
            </td>
        </tr>
        <tr class="highlight">
            <td><strong>Nama Bank / No. Akaun</strong></td>
            <td>: {{ $surau->nama_bank ?? '-' }} ({{ $surau->no_akaun_bank ?? '-' }})</td>
            <td><strong>Bilangan Rekod</strong></td>
            <td>: {{ $transaksiList->count() }} Transaksi</td>
        </tr>
    </table>

    {{-- 1. PENDAPATAN BULAN INI --}}
    <div class="section-title">A. PENERIMAAN / PENDAPATAN ({{ $namaBulanPenuh }})</div>
    <table class="fin-table">
        <thead>
            <tr>
                <th width="6%" class="text-center">Bil.</th>
                <th width="12%">Tarikh</th>
                <th width="22%">Kategori</th>
                <th>Keterangan / Butiran</th>
                <th width="16%">No. Resit / Ruj</th>
                <th width="14%" class="text-end">Jumlah (RM)</th>
            </tr>
        </thead>
        <tbody>
            @php $bilPendapatan = 1; @endphp
            @forelse($pendapatanList as $p)
                <tr>
                    <td class="text-center">{{ $bilPendapatan++ }}</td>
                    <td>{{ $p->tarikh ? $p->tarikh->format('d/m/Y') : '-' }}</td>
                    <td>{{ $p->kategori }}</td>
                    <td>{{ $p->keterangan }}</td>
                    <td>{{ $p->no_resit_baucar ?? '-' }}</td>
                    <td class="text-end fw-bold">{{ number_format($p->jumlah, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #94a3b8; padding: 10px;">Tiada transaksi pendapatan bagi bulan ini.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f1f5f9;" class="fw-bold">
                <td colspan="5" class="text-end">JUMLAH KESELURUHAN PENDAPATAN (A):</td>
                <td class="text-end" style="color: #16a34a;">RM {{ number_format($totalPendapatan, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- 2. PERBELANJAAN BULAN INI --}}
    <div class="section-title">B. PEMBAYARAN / PERBELANJAAN ({{ $namaBulanPenuh }})</div>
    <table class="fin-table">
        <thead>
            <tr>
                <th width="6%" class="text-center">Bil.</th>
                <th width="12%">Tarikh</th>
                <th width="22%">Kategori</th>
                <th>Keterangan / Butiran</th>
                <th width="16%">No. Baucar / Ruj</th>
                <th width="14%" class="text-end">Jumlah (RM)</th>
            </tr>
        </thead>
        <tbody>
            @php $bilPerbelanjaan = 1; @endphp
            @forelse($perbelanjaanList as $k)
                <tr>
                    <td class="text-center">{{ $bilPerbelanjaan++ }}</td>
                    <td>{{ $k->tarikh ? $k->tarikh->format('d/m/Y') : '-' }}</td>
                    <td>{{ $k->kategori }}</td>
                    <td>{{ $k->keterangan }}</td>
                    <td>{{ $k->no_resit_baucar ?? '-' }}</td>
                    <td class="text-end fw-bold">{{ number_format($k->jumlah, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #94a3b8; padding: 10px;">Tiada transaksi perbelanjaan bagi bulan ini.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f1f5f9;" class="fw-bold">
                <td colspan="5" class="text-end">JUMLAH KESELURUHAN PERBELANJAAN (B):</td>
                <td class="text-end" style="color: #dc2626;">RM {{ number_format($totalPerbelanjaan, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- RINGKASAN LEBIHAN / KURANGAN --}}
    <table class="summary-box">
        <tr style="background-color: {{ $bakiBulan >= 0 ? '#eff6ff' : '#fef2f2' }};">
            <td width="70%" class="fw-bold">
                LEBIHAN / (KURANGAN) BERSIH BAGI BULAN {{ strtoupper($namaBulanPenuh) }} (A - B):
            </td>
            <td width="30%" class="text-end fw-bold" style="font-size: 12px; color: {{ $bakiBulan >= 0 ? '#1e40af' : '#dc2626' }};">
                RM {{ number_format($bakiBulan, 2) }}
            </td>
        </tr>
    </table>

    {{-- PERAKUAN BENDAHARI & PENGESAHAN PENGERUSI --}}
    <div style="font-size: 10px; font-weight: bold; margin-top: 15px; text-transform: uppercase; color: #475569;">
        Perakuan & Pengesahan Digital:
    </div>

    <table class="signoff-table">
        <tr>
            <!-- 1. BENDAHARI -->
            <td>
                <div class="signoff-title">Disediakan Oleh (Bendahari)</div>
                <div style="height: 50px; text-align: center; vertical-align: middle;">
                    @if(!empty($tandatanganBendahari))
                        <img src="{{ $tandatanganBendahari }}" style="max-height: 46px; max-width: 140px; margin: 2px auto; display: block;">
                    @else
                        <div style="padding-top: 14px;">
                            <span class="badge-digital badge-success">✓ Disediakan Digital</span>
                        </div>
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748b; margin-top: 2px; margin-bottom: 6px;">
                    {{ $pengesahan?->created_at ? $pengesahan->created_at->format('d/m/Y H:i') : date('d/m/Y') }}
                </div>
                <div class="fw-bold" style="font-size: 10px; border-top: 1px dotted #cbd5e1; padding-top: 4px;">{{ $namaBendahari }}</div>
                <div style="font-size: 8.5px; color: #64748b;">Bendahari Surau</div>
            </td>

            <!-- 2. PENGERUSI -->
            <td>
                <div class="signoff-title">Disahkan Oleh (Pengerusi)</div>
                <div style="height: 50px; text-align: center; vertical-align: middle;">
                    @if($pengesahan && $pengesahan->status === 'DISAHKAN')
                        @if(!empty($tandatanganPengerusi))
                            <img src="{{ $tandatanganPengerusi }}" style="max-height: 46px; max-width: 140px; margin: 2px auto; display: block;">
                        @else
                            <div style="padding-top: 14px;">
                                <span class="badge-digital badge-success">✓ Disahkan Digital</span>
                            </div>
                        @endif
                    @else
                        <div style="padding-top: 14px;">
                            <span class="badge-digital badge-warning">Menunggu Pengesahan Pengerusi</span>
                        </div>
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748b; margin-top: 2px; margin-bottom: 6px;">
                    {{ $pengesahan?->tarikh_tindakan && $pengesahan->status === 'DISAHKAN' ? $pengesahan->tarikh_tindakan->format('d/m/Y H:i') : '-' }}
                </div>
                <div class="fw-bold" style="font-size: 10px; border-top: 1px dotted #cbd5e1; padding-top: 4px;">{{ $namaPengerusi }}</div>
                <div style="font-size: 8.5px; color: #64748b;">Pengerusi Surau</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Laporan ini dijana secara digital melalui Sistem Pengurusan e-Surau Jabatan Agama Islam Wilayah Persekutuan (JAWI). Cap masa dan ID pengguna direkodkan sebagai bukti tadbir urus rasmi.
    </div>

</body>
</html>
