<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Lampiran: {{ $tajuk }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header-box {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .label-lampiran {
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #1e3a8a;
            font-weight: bold;
        }
        .tajuk {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            margin: 3px 0 4px 0;
        }
        .meta {
            font-size: 8.5pt;
            color: #475569;
        }
        .image-wrap {
            text-align: center;
            border: 1px solid #cbd5e1;
            padding: 8px;
            background: #f8fafc;
        }
        .image-wrap img {
            max-width: 100%;
            max-height: 225mm;
        }
        .nota-box {
            border: 1px solid #f59e0b;
            background: #fffbeb;
            padding: 16px;
            border-radius: 4px;
            margin-top: 20px;
            font-size: 10pt;
            color: #78350f;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <div class="label-lampiran">Lampiran Dokumen Sokongan Permohonan Surau</div>
        <div class="tajuk">{{ $tajuk }}</div>
        <div class="meta">
            No. Rujukan: <strong>{{ $application->reference_no }}</strong> |
            Nama Surau: <strong>{{ $application->nama_surau }}</strong> |
            Fail: {{ $namaFail }}
        </div>
    </div>

    @if(!empty($imageDataUri))
        <div class="image-wrap">
            <img src="{{ $imageDataUri }}" alt="{{ $tajuk }}">
        </div>
    @elseif(!empty($nota))
        <div class="nota-box">
            <strong>Nota Lampiran:</strong><br>
            {{ $nota }}
        </div>
    @endif
</body>
</html>
