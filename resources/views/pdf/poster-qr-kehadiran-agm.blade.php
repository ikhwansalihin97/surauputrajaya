<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<title>Poster QR Kehadiran AGM - {{ $surau->nama_surau }}</title>
<style>
    @page { margin: 16mm 18mm; }
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        color: #0f172a;
        margin: 0;
        padding: 0;
        text-align: center;
    }
    .frame {
        border: 3px solid #1e3a8a;
        border-radius: 10px;
        padding: 22px 24px;
    }
    .top-pill {
        display: inline-block;
        background-color: #1e3a8a;
        color: #ffffff;
        font-size: 9.5pt;
        font-weight: bold;
        letter-spacing: 1px;
        padding: 5px 16px;
        border-radius: 20px;
        text-transform: uppercase;
        margin-bottom: 10px;
    }
    .title {
        font-size: 19pt;
        font-weight: bold;
        color: #1e3a8a;
        text-transform: uppercase;
        margin: 4px 0 4px 0;
    }
    .subtitle {
        font-size: 12pt;
        font-weight: bold;
        color: #0369a1;
        margin: 0 0 14px 0;
    }
    .info-box {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 14px;
        margin: 0 auto 18px auto;
        font-size: 10.5pt;
        line-height: 1.55;
    }
    .qr-wrap {
        display: inline-block;
        padding: 14px;
        border: 2px solid #1d4ed8;
        border-radius: 12px;
        background: #ffffff;
        margin-bottom: 14px;
    }
    .qr-wrap img {
        width: 260px;
        height: 260px;
        display: block;
    }
    .scan-cta {
        font-size: 14pt;
        font-weight: bold;
        color: #1e3a8a;
        margin: 6px 0 10px 0;
        text-transform: uppercase;
    }
    .steps-table {
        width: 100%;
        border-collapse: collapse;
        margin: 12px 0 14px 0;
    }
    .steps-table td {
        width: 33.33%;
        padding: 8px 6px;
        vertical-align: top;
        font-size: 9.2pt;
        color: #334155;
    }
    .step-num {
        display: inline-block;
        width: 24px;
        height: 24px;
        line-height: 24px;
        border-radius: 50%;
        background-color: #1e3a8a;
        color: #ffffff;
        font-weight: bold;
        font-size: 10pt;
        margin-bottom: 5px;
    }
    .url-box {
        background-color: #eff6ff;
        border: 1px dashed #93c5fd;
        border-radius: 6px;
        padding: 7px 10px;
        font-family: monospace;
        font-size: 8.5pt;
        color: #1e40af;
        word-break: break-all;
        margin-top: 6px;
    }
    .footer {
        margin-top: 14px;
        font-size: 8pt;
        color: #64748b;
    }
</style>
</head>
<body>

<div class="frame">
    <div class="top-pill">Pendaftaran Kehadiran Mesyuarat Agung Tahunan</div>
    <div class="title">{{ $surau->nama_surau }}</div>
    <div class="subtitle">AGM Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &bull; Sesi {{ $mesyuarat->sesi->label }}</div>

    <div class="info-box">
        <strong>Tarikh:</strong> {{ $mesyuarat->tarikhMelayu() }} &nbsp;&bull;&nbsp;
        <strong>Masa:</strong> {{ $mesyuarat->masaMelayu() }}<br>
        <strong>Tempat:</strong> {{ $mesyuarat->lokasi }}
    </div>

    <div class="qr-wrap">
        <img src="{{ $qrDataUri }}" alt="Kod QR Kehadiran">
    </div>

    <div class="scan-cta">Imbas Kod QR Ini Untuk Merekod Kehadiran</div>

    <table class="steps-table">
        <tr>
            <td>
                <div class="step-num">1</div><br>
                Buka <strong>Kamera / Pengimbas QR</strong> pada telefon pintar anda.
            </td>
            <td>
                <div class="step-num">2</div><br>
                Halakan ke Kod QR dan buka pautan (<strong>tidak perlu log masuk</strong>).
            </td>
            <td>
                <div class="step-num">3</div><br>
                Isi <strong>Nama Penuh</strong> (e-mel pilihan) dan tekan <strong>Sahkan Kehadiran</strong>.
            </td>
        </tr>
    </table>

    <div class="url-box">{{ $pautanQr }}</div>

    <div class="footer">
        Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya
    </div>
</div>

</body>
</html>
