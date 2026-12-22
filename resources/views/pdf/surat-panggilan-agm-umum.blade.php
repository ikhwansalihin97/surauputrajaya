<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<title>Notis Panggilan Mesyuarat Agung Tahunan - {{ $surau->nama_surau }}</title>
<style>
    @page { margin: 18mm 20mm 18mm 20mm; }
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 10.2pt;
        line-height: 1.5;
        color: #111827;
        margin: 0;
        padding: 0;
    }
    .header-box {
        border-bottom: 2.5px solid #1e3a8a;
        padding-bottom: 10px;
        margin-bottom: 14px;
        text-align: center;
    }
    .surau-name {
        font-size: 14pt;
        font-weight: bold;
        color: #1e3a8a;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin: 0 0 3px 0;
    }
    .surau-meta {
        font-size: 8.8pt;
        color: #475569;
        margin: 0;
    }
    .notice-banner {
        background-color: #eff6ff;
        border: 1px solid #bfdbfe;
        border-left: 4px solid #1e3a8a;
        padding: 9px 12px;
        margin: 12px 0 14px 0;
        text-align: center;
    }
    .notice-title {
        font-size: 11.2pt;
        font-weight: bold;
        color: #1e3a8a;
        text-transform: uppercase;
        margin: 0;
    }
    .notice-sub {
        font-size: 9pt;
        color: #334155;
        margin: 2px 0 0 0;
    }
    .meta-table {
        width: 100%;
        border-collapse: collapse;
        margin: 10px 0 14px 0;
        border: 1px solid #cbd5e1;
    }
    .meta-table td {
        padding: 7px 10px;
        border: 1px solid #cbd5e1;
        vertical-align: top;
        font-size: 9.8pt;
    }
    .meta-label {
        width: 26%;
        background-color: #f8fafc;
        font-weight: bold;
        color: #1e3a8a;
    }
    .agenda-box {
        margin: 12px 0 14px 0;
    }
    .agenda-title {
        font-weight: bold;
        color: #1e3a8a;
        margin-bottom: 5px;
        font-size: 10pt;
        text-transform: uppercase;
    }
    .agenda-list {
        margin: 0;
        padding-left: 20px;
    }
    .agenda-list li {
        margin-bottom: 4px;
    }
    .qr-section {
        width: 100%;
        border-collapse: collapse;
        margin: 14px 0 16px 0;
        border: 1px solid #bfdbfe;
        background-color: #f8fafc;
    }
    .qr-section td {
        padding: 10px 12px;
        vertical-align: middle;
    }
    .qr-img {
        width: 110px;
        height: 110px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        padding: 4px;
    }
    .sign-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 16px;
    }
    .sign-table td {
        vertical-align: top;
    }
    .footer-note {
        margin-top: 14px;
        padding-top: 6px;
        border-top: 1px solid #e2e8f0;
        font-size: 7.8pt;
        color: #64748b;
        text-align: center;
    }
</style>
</head>
<body>

    <div class="header-box">
        <div class="surau-name">{{ $surau->nama_surau }}</div>
        @if($surau->alamat_surau)
            <div class="surau-meta">{{ preg_replace('/\r\n|\r|\n/', ', ', trim($surau->alamat_surau)) }}</div>
        @endif
        <div class="surau-meta">
            @if($surau->masjid?->nama_masjid)
                Kariah {{ $surau->masjid->nama_masjid }}
            @endif
            @if($surau->no_rujukan_jawi)
                &bull; No. Pendaftaran JAWI: {{ $surau->no_rujukan_jawi }}
            @endif
            @if($surau->no_tel_surau)
                &bull; Tel: {{ $surau->no_tel_surau }}
            @endif
        </div>
    </div>

    <table style="width:100%; margin-bottom:10px; font-size:9.3pt;">
        <tr>
            <td style="width:60%;">
                <strong>Kepada:</strong><br>
                Semua Ahli Kariah / Penduduk,<br>
                {{ $surau->nama_surau }}
            </td>
            <td style="width:40%; text-align:right; vertical-align:top;">
                <strong>Tarikh Notis:</strong> {{ $tarikhNotis }}
            </td>
        </tr>
    </table>

    <div class="notice-banner">
        <div class="notice-title">
            NOTIS PANGGILAN MESYUARAT AGUNG TAHUNAN BIL. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }})
        </div>
        <div class="notice-sub">
            Sesi Pelantikan {{ $sesi->label }} &bull; {{ $surau->nama_surau }}
        </div>
    </div>

    <p style="margin: 0 0 8px 0;"><em>Assalamu'alaikum Warahmatullahi Wabarakatuh</em> dan Salam Sejahtera,</p>

    <p style="margin: 0 0 8px 0; text-align: justify;">
        Tuan/Puan, dengan segala hormatnya dimaklumkan bahawa pihak Jawatankuasa <strong>{{ $surau->nama_surau }}</strong>
        akan mengadakan <strong>Mesyuarat Agung Tahunan Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }})</strong>
        bagi Sesi <strong>{{ $sesi->label }}</strong>. Sehubungan itu, semua ahli kariah / penduduk dijemput hadir
        mengikut ketetapan berikut:
    </p>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Tarikh &amp; Hari</td>
            <td><strong>{{ $mesyuarat->tarikhMelayu() }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Masa</td>
            <td><strong>{{ $mesyuarat->masaMelayu() }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Tempat / Lokasi</td>
            <td><strong>{{ $mesyuarat->lokasi }}</strong></td>
        </tr>
    </table>

    <div class="agenda-box">
        <div class="agenda-title">Agenda Mesyuarat:</div>
        <ol class="agenda-list">
            @foreach($agendaList as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ol>
    </div>

    @if($qrTerbuka && !empty($qrDataUri))
        <table class="qr-section">
            <tr>
                <td style="width:126px; text-align:center;">
                    <img src="{{ $qrDataUri }}" alt="Kod QR Kehadiran" class="qr-img">
                </td>
                <td>
                    <div style="font-weight:bold; color:#1e3a8a; font-size:9.8pt; margin-bottom:4px;">
                        PENDAFTARAN KEHADIRAN (IMBAS KOD QR)
                    </div>
                    <div style="font-size:8.8pt; color:#334155; margin-bottom:5px;">
                        Ahli kariah / penduduk boleh mengimbas Kod QR di sebelah menggunakan telefon pintar semasa
                        pendaftaran atau melayari pautan berikut untuk merekodkan kehadiran secara terus (tidak perlu log masuk):
                    </div>
                    <div style="font-family:monospace; font-size:8pt; color:#1d4ed8; word-break:break-all;">
                        {{ $pautanQr }}
                    </div>
                </td>
            </tr>
        </table>
    @endif

    <p style="margin: 0 0 10px 0; text-align: justify;">
        Kehadiran dan kerjasama tuan/puan dalam menjayakan mesyuarat ini amatlah dihargai dan didahului dengan ucapan ribuan terima kasih.
    </p>

    <table class="sign-table">
        <tr>
            <td style="width:55%;">
                <p style="margin: 0 0 28px 0;">Sekian, <em>wassalamu'alaikum warahmatullahi wabarakatuh.</em></p>
                <div style="font-weight:bold;">Yang menjalankan amanah,</div>
                <div style="height:28px;"></div>
                <div style="font-weight:bold; text-transform:uppercase;">{{ $penandatanganNama }}</div>
                <div style="font-size:9pt; color:#475569;">{{ $penandatanganJawatan }}</div>
                <div style="font-size:9pt; color:#475569;">{{ $surau->nama_surau }}</div>
            </td>
            <td style="width:45%;"></td>
        </tr>
    </table>

    <div class="footer-note">
        Notis ini dijana secara rasmi melalui Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya.
    </div>

</body>
</html>
