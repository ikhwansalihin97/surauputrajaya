<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Notifikasi Pengesahan Kewangan Surau V2</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 20px; }
        .card { background-color: #ffffff; border-radius: 8px; max-width: 600px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0; overflow: hidden; }
        .header { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: white; padding: 24px; text-align: center; }
        .header h2 { margin: 0 0 6px 0; font-size: 20px; font-weight: 700; }
        .header p { margin: 0; opacity: 0.9; font-size: 13px; }
        .content { padding: 24px; line-height: 1.6; font-size: 14px; }
        .alert-box { background-color: #fef3c7; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 4px; margin: 16px 0; font-size: 13.5px; }
        .table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        .table td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; }
        .table td.label { color: #64748b; width: 45%; }
        .table td.val { font-weight: 600; text-align: right; }
        .btn-wrapper { text-align: center; margin: 25px 0 10px 0; }
        .btn { display: inline-block; background-color: #16a34a; color: white !important; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; }
        .footer { background-color: #f1f5f9; padding: 16px 24px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h2>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</h2>
            <p>Pemberitahuan Tindakan Pengesahan Pengerusi Surau</p>
        </div>
        <div class="content">
            <p>Assalamualaikum W.B.T. <strong>YBhg. Pengerusi Surau</strong>,</p>

            <p>
                Dimaklumkan bahawa Bendahari bagi <strong>{{ $surau->nama_surau }}</strong> telah <strong>menutup akaun bulanan</strong> dan mengemukakan laporan aliran tunai untuk semakan dan pengesahan rasmi anda.
            </p>

            <div class="alert-box">
                <strong>Maklumat Penutupan Akaun Bulan:</strong> {{ \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y') }}
                <br>
                <small style="color: #92400e;">Status Semasa: <strong>MENUNGGU PENGESAHAN PENGERUSI</strong></small>
            </div>

            <table class="table">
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
                    <td class="label" style="font-weight: bold; color: #1e293b;">Baki Akhir Buku Tunai:</td>
                    <td class="val" style="color: #2563eb; font-size: 15px;">RM {{ number_format($tutup->baki_akhir_buku, 2) }}</td>
                </tr>
                @if($tutup->baki_penyata_bank !== null)
                <tr>
                    <td class="label">Baki Penyata Bank:</td>
                    <td class="val">RM {{ number_format($tutup->baki_penyata_bank, 2) }} ({{ $tutup->nama_bank }})</td>
                </tr>
                @endif
                <tr>
                    <td class="label">Dihantar Pada:</td>
                    <td class="val">{{ $tutup->tarikh_dihantar ? $tutup->tarikh_dihantar->format('d/m/Y H:i') : date('d/m/Y H:i') }}</td>
                </tr>
            </table>

            <p>
                Sila log masuk ke dalam sistem untuk menyemak butiran lejar transaksi, memeriksa penyata bank, serta membuat tindakan pengesahan:
            </p>

            <div class="btn-wrapper">
                <a href="{{ route('login') }}" class="btn">
                    Log Masuk Sistem
                </a>
            </div>

            <p style="font-size: 12.5px; color: #64748b; margin-top: 20px;">
                Jika terdapat pembetulan transaksi, anda boleh mengemukakan kuiri secara terus melalui sistem untuk tindakan pembetulan oleh Bendahari.
            </p>
        </div>
        <div class="footer">
            E-mel ini dijana secara automatik oleh <strong>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</strong>.<br>
            Sila jangan balas e-mel ini.
        </div>
    </div>
</body>
</html>
