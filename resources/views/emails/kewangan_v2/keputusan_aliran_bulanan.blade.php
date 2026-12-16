<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Keputusan Pengesahan Laporan Aliran Bulanan V2</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 20px; }
        .card { background-color: #ffffff; border-radius: 8px; max-width: 600px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0; overflow: hidden; }
        .header { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: white; padding: 24px; text-align: center; }
        .header h2 { margin: 0 0 6px 0; font-size: 20px; font-weight: 700; }
        .header p { margin: 0; opacity: 0.9; font-size: 13px; }
        .content { padding: 24px; line-height: 1.6; font-size: 14px; }
        .status-badge { display: inline-block; padding: 6px 14px; border-radius: 20px; font-weight: 700; font-size: 13px; text-transform: uppercase; margin-bottom: 12px; }
        .status-disahkan { background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .status-kuiri { background-color: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .catatan-box { background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 12px 16px; border-radius: 4px; margin: 16px 0; font-style: italic; color: #7f1d1d; }
        .table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13.5px; }
        .table td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; }
        .table td.label { color: #64748b; width: 45%; }
        .table td.val { font-weight: 600; text-align: right; }
        .btn-wrapper { text-align: center; margin: 25px 0 10px 0; }
        .btn { display: inline-block; background-color: #2563eb; color: white !important; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; }
        .footer { background-color: #f1f5f9; padding: 16px 24px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h2>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</h2>
            <p>Keputusan Pengesahan Laporan Aliran Bulanan V2</p>
        </div>
        <div class="content">
            <p>Assalamualaikum W.B.T. <strong>Tuan Bendahari Surau</strong>,</p>

            <p>
                Merujuk kepada Laporan Aliran Bulanan (Lejar B/F) bagi <strong>{{ $surau->nama_surau }}</strong> untuk bulan 
                <strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y') }}</strong> yang telah anda tutup dan hantar sebelum ini.
            </p>

            <p>Pihak Pengerusi Surau telah menyemak laporan tersebut dan menetapkan keputusan seperti berikut:</p>

            <div style="text-align: center; margin: 16px 0;">
                @if($status === 'DISAHKAN')
                    <span class="status-badge status-disahkan">&#10004; LAPORAN TELAH DISAHKAN</span>
                @else
                    <span class="status-badge status-kuiri">&#9888; ADA KUIRI / PERLU PEMBETULAN</span>
                @endif
            </div>

            @if($status === 'KUIRI' && !empty($catatan))
                <div class="catatan-box">
                    <strong>Catatan Kuiri daripada Pengerusi:</strong><br>
                    "{{ $catatan }}"
                </div>
                <p style="font-size: 13px; color: #b91c1c;">
                    Sila log masuk ke Modul Kewangan untuk menyemak dan membuat pembetulan transaksi/dokumen yang berkaitan sebelum menghantar semula kepada Pengerusi.
                </p>
            @elseif($status === 'DISAHKAN')
                <div style="background-color: #f0fdf4; border-left: 4px solid #22c55e; padding: 12px 16px; border-radius: 4px; margin: 16px 0; font-size: 13.5px; color: #166534;">
                    Laporan aliran tunai bagi bulan ini telah diperakui sah dan teratur oleh Pengerusi Surau.
                    @if(!empty($catatan))
                        <div style="margin-top: 6px; font-style: italic;">"{{ $catatan }}"</div>
                    @endif
                </div>
            @endif

            <table class="table">
                <tr>
                    <td class="label">Bulan Aliran:</td>
                    <td class="val">{{ \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y') }}</td>
                </tr>
                <tr>
                    <td class="label">Baki Bawa Ke Hadapan (B/F):</td>
                    <td class="val">RM {{ number_format($tutup->baki_bawa_kehadapan, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Jumlah Pendapatan (Masuk):</td>
                    <td class="val" style="color: #16a34a;">+ RM {{ number_format($tutup->jumlah_pendapatan, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Jumlah Perbelanjaan (Keluar):</td>
                    <td class="val" style="color: #dc2626;">- RM {{ number_format($tutup->jumlah_perbelanjaan, 2) }}</td>
                </tr>
                <tr style="background-color: #f8fafc;">
                    <td class="label" style="font-weight: bold;">Baki Akhir Buku Tunai:</td>
                    <td class="val" style="color: #2563eb; font-size: 14.5px;">RM {{ number_format($tutup->baki_akhir_buku, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Pegawai Pengesah:</td>
                    <td class="val">{{ $pengerusi?->name ?? 'Pengerusi Surau' }}</td>
                </tr>
                <tr>
                    <td class="label">Tarikh Tindakan:</td>
                    <td class="val">{{ now()->format('d/m/Y H:i') }}</td>
                </tr>
            </table>

            <div class="btn-wrapper">
                <a href="{{ route('login') }}" class="btn">
                    Log Masuk Sistem
                </a>
            </div>
        </div>
        <div class="footer">
            E-mel ini dijana secara automatik oleh <strong>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</strong>.<br>
            Sila jangan balas e-mel ini.
        </div>
    </div>
</body>
</html>
