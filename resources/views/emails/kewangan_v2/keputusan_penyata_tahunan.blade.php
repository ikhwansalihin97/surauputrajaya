<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Keputusan Pengesahan Penyata Kewangan Tahunan (V2)</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 20px; }
        .card { background-color: #ffffff; border-radius: 8px; max-width: 620px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0; overflow: hidden; }
        .header { background: linear-gradient(135deg, #1e3a8a 0%, #16a34a 100%); color: white; padding: 24px; text-align: center; }
        .header h2 { margin: 0 0 6px 0; font-size: 20px; font-weight: 700; }
        .header p { margin: 0; opacity: 0.95; font-size: 13px; }
        .content { padding: 24px; line-height: 1.6; font-size: 14px; }
        
        .status-badge { display: inline-block; padding: 6px 14px; border-radius: 20px; font-weight: 700; font-size: 13px; text-transform: uppercase; margin-bottom: 12px; }
        .status-disahkan { background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .status-kuiri { background-color: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        
        .alert-box { border-left: 4px solid; padding: 12px 16px; border-radius: 4px; margin: 16px 0; font-size: 13.5px; }
        .alert-success { background-color: #f0fdf4; border-color: #16a34a; color: #166534; }
        .alert-danger { background-color: #fef2f2; border-color: #ef4444; color: #7f1d1d; }
        
        .badge-step { display: inline-block; background-color: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600; margin-bottom: 4px; }
        
        .table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13.5px; }
        .table td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; }
        .table td.label { color: #64748b; width: 45%; }
        .table td.val { font-weight: 600; text-align: right; }
        
        .catatan-box { background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 12px 16px; border-radius: 4px; margin: 16px 0; font-style: italic; color: #7f1d1d; }
        .role-box { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin: 16px 0; font-size: 13px; }
        
        .btn-wrapper { text-align: center; margin: 25px 0 15px 0; }
        .btn { display: inline-block; background-color: #16a34a; color: white !important; padding: 12px 26px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 13.5px; margin: 4px; }
        .btn-pemeriksa { background-color: #2563eb; }
        
        .footer { background-color: #f1f5f9; padding: 16px 24px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h2>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</h2>
            <p>Keputusan Pengesahan Penyata Tahunan &bull; AGM Bil. 2 (Tahun {{ $tahun }})</p>
        </div>
        <div class="content">
            <p>Assalamualaikum W.B.T.,</p>

            @if($status === 'DISAHKAN')
                <p>
                    Dimaklumkan bahawa <strong>Penyata Pendapatan &amp; Perbelanjaan Tahunan bagi Tahun {{ $tahun }}</strong> untuk <strong>{{ $namaSurau }}</strong> telah <strong>DISAHKAN OLEH PENGERUSI SURAU</strong>.
                </p>

                <div style="text-align: center; margin: 16px 0;">
                    <span class="status-badge status-disahkan">&#10004; TELAH DISAHKAN OLEH PENGERUSI</span>
                </div>

                <div class="alert-box alert-success">
                    <span class="badge-step">Peringkat Seterusnya: Audit Rasmi</span><br>
                    <strong>Tindakan Pemeriksa Kira-Kira 1 &amp; 2:</strong><br>
                    Penyata kewangan ini kini sedia untuk disemak dan diperakukan oleh kedua-dua Pemeriksa Kira-Kira bagi keperluan Mesyuarat Agung Tahunan (AGM Bil. 2).
                </div>
            @else
                <p>
                    Dimaklumkan bahawa <strong>Penyata Kewangan Tahunan Tahun {{ $tahun }}</strong> bagi <strong>{{ $namaSurau }}</strong> telah disemak oleh Pengerusi Surau dan terdapat <strong>KUIRI / PEMBETULAN</strong> yang memerlukan tindakan lanjut pihak Bendahari sebelum boleh diluluskan untuk pengauditan.
                </p>

                <div style="text-align: center; margin: 16px 0;">
                    <span class="status-badge status-kuiri">&#9888; ADA KUIRI / PERLU PEMBETULAN</span>
                </div>

                <div class="alert-box alert-danger">
                    <strong>Tindakan Diperlukan (Bendahari):</strong><br>
                    Sila teliti catatan kuiri di bawah, buat pelarasan yang diperlukan di lejar V2, dan kemukakan semula untuk pengesahan Pengerusi.
                </div>
            @endif

            @if(!empty($catatan))
                <div class="catatan-box">
                    <strong>Catatan daripada Pengerusi Surau:</strong><br>
                    "{{ $catatan }}"
                </div>
            @endif

            <table class="table">
                <tr>
                    <td class="label">Nama Surau:</td>
                    <td class="val">{{ $namaSurau }}</td>
                </tr>
                <tr>
                    <td class="label">Tahun Kewangan:</td>
                    <td class="val">Tahun {{ $tahun }} (AGM Bil. 2)</td>
                </tr>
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
                    <td class="label">Disahkan Oleh (Pengerusi):</td>
                    <td class="val">{{ $pengerusi ? $pengerusi->name : 'Pengerusi Surau' }}</td>
                </tr>
                <tr>
                    <td class="label">Tarikh Keputusan:</td>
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
            Dokumen dan notifikasi ini dijana secara automatik oleh Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya.<br>
            Sebarang pertanyaan sila hubungi pentadbiran surau atau pegawai penyelaras JAWI.
        </div>
    </div>
</body>
</html>
