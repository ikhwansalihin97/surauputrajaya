<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Notifikasi Pengesahan & Audit AGM Bil. 2 (Kewangan V2)</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 20px; }
        .card { background-color: #ffffff; border-radius: 8px; max-width: 620px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0; overflow: hidden; }
        .header { background: linear-gradient(135deg, #1e3a8a 0%, #16a34a 100%); color: white; padding: 24px; text-align: center; }
        .header h2 { margin: 0 0 6px 0; font-size: 20px; font-weight: 700; }
        .header p { margin: 0; opacity: 0.95; font-size: 13px; }
        .content { padding: 24px; line-height: 1.6; font-size: 14px; }
        .alert-box { background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 12px 16px; border-radius: 4px; margin: 16px 0; font-size: 13.5px; }
        .badge-step { display: inline-block; background-color: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600; margin-bottom: 4px; }
        .table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        .table td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; }
        .table td.label { color: #64748b; width: 45%; }
        .table td.val { font-weight: 600; text-align: right; }
        .role-box { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin: 12px 0; font-size: 13px; }
        .btn-wrapper { text-align: center; margin: 25px 0 15px 0; }
        .btn { display: inline-block; background-color: #16a34a; color: white !important; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 13.5px; margin: 4px; }
        .btn-pemeriksa { background-color: #2563eb; }
        .footer { background-color: #f1f5f9; padding: 16px 24px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h2>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</h2>
            <p>Notifikasi Pengesahan &amp; Audit AGM Bil. 2 (Tahun {{ $tahun }})</p>
        </div>
        <div class="content">
            <p>Assalamualaikum W.B.T. <strong>YBhg. Pengerusi Surau &amp; Pemeriksa Kira-Kira</strong>,</p>

            <p>
                Dimaklumkan bahawa Bendahari bagi <strong>{{ $surau->nama_surau }}</strong> telah melengkapkan penutupan 12 bulan lejar dan mengemukakan <strong>Penyata Kewangan Tahunan bagi Tahun {{ $tahun }}</strong> untuk tindakan semakan, pengesahan, dan pengauditan AGM Bil. 2.
            </p>

            <div class="alert-box">
                <span class="badge-step">Kesiapsiagaan AGM Bil. 2</span><br>
                <strong>Penyata Kewangan Tahunan Tahun {{ $tahun }} Sedia Diaudit</strong><br>
                <small style="color: #15803d;">Status Semasa: <strong>MENUNGGU PENGESAHAN PENGERUSI &amp; PERAKUAN AUDIT</strong></small>
            </div>

            <table class="table">
                <tr>
                    <td class="label">Baki Pembukaan (1 Jan):</td>
                    <td class="val">RM {{ number_format($penyata->baki_awal_1jan, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Jumlah Pendapatan ({{ $tahun }}):</td>
                    <td class="val" style="color: #16a34a;">+ RM {{ number_format($penyata->total_pendapatan, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Jumlah Perbelanjaan ({{ $tahun }}):</td>
                    <td class="val" style="color: #dc2626;">- RM {{ number_format($penyata->total_perbelanjaan, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Lebihan / (Kurangan) Bersih:</td>
                    <td class="val" style="color: {{ $penyata->lebihan_kurangan >= 0 ? '#16a34a' : '#dc2626' }};">
                        RM {{ number_format($penyata->lebihan_kurangan, 2) }}
                    </td>
                </tr>
                <tr style="background-color: #f8fafc;">
                    <td class="label" style="font-weight: bold; color: #1e293b;">Baki Akhir Buku (31 Dis):</td>
                    <td class="val" style="color: #2563eb; font-size: 15px;">RM {{ number_format($penyata->baki_akhir_31dis, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Status Lejar 12 Bulan:</td>
                    <td class="val" style="color: #16a34a;">12 / 12 Bulan Lengkap Disahkan</td>
                </tr>
                <tr>
                    <td class="label">Dihantar Pada:</td>
                    <td class="val">{{ $penyata->tarikh_dihantar ? $penyata->tarikh_dihantar->format('d/m/Y H:i') : date('d/m/Y H:i') }}</td>
                </tr>
            </table>

            <div class="role-box">
                <strong style="color: #1e3a8a;">Tindakan Diperlukan:</strong>
                <ol style="margin: 6px 0 0 0; padding-left: 20px;">
                    <li><strong>YBhg. Pengerusi:</strong> Sila buat semakan angka tahunan dan sahkan penyata ini secara digital.</li>
                    <li><strong>Pemeriksa Kira-Kira 1 &amp; 2:</strong> Sila jalankan semakan audit fizikal bersama Bendahari dan rekodkan perakuan lulus audit dalam sistem sebelum Mesyuarat Agung (AGM Bil. 2).</li>
                </ol>
            </div>

            <div class="btn-wrapper">
                <a href="{{ route('login') }}" class="btn">
                    Log Masuk Sistem
                </a>
            </div>

            <p style="font-size: 12.5px; color: #64748b; margin-top: 20px; text-align: center;">
                Penyata yang telah disahkan dan diperakukan akan dijana sebagai Dokumen Rasmi AGM Bil. 2 untuk dibentangkan kepada anak kariah.
            </p>
        </div>
        <div class="footer">
            E-mel ini dihantar secara automatik kepada <strong>Pengerusi Surau</strong> dan disalinkan (CC) kepada <strong>Pemeriksa Kira-Kira 1 &amp; 2</strong>.<br>
            Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya &bull; Sila jangan balas e-mel ini.
        </div>
    </div>
</body>
</html>
