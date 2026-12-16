<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>{{ $tajuk }}</title>
    <style>
        @page {
            margin: 14mm 12mm 16mm 12mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 8px;
        }
        .logo-cell {
            width: 62px;
            text-align: left;
        }
        .logo-cell img {
            width: 52px;
            height: auto;
        }
        .agency-name {
            font-size: 11px;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: 0.3px;
        }
        .agency-sub {
            font-size: 8.5px;
            color: #475569;
            margin-top: 2px;
        }
        .report-title-box {
            background-color: #eff6ff;
            border-left: 4px solid #1e3a8a;
            padding: 7px 10px;
            margin-bottom: 9px;
        }
        .report-title {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
        }
        .report-subtitle {
            font-size: 8.5px;
            color: #334155;
            margin-top: 2px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.2px;
            color: #334155;
        }
        .meta-table td {
            padding: 3px 6px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .meta-label {
            font-weight: bold;
            color: #1e293b;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5px 0;
            margin: 0 -5px 10px -5px;
        }
        .kpi-card {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 6px 8px;
            text-align: center;
        }
        .kpi-label {
            font-size: 7.5px;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .kpi-val {
            font-size: 11px;
            font-weight: bold;
            color: #1e3a8a;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            font-size: 8.5px;
            padding: 6px 6px;
            border: 1px solid #1e3a8a;
            text-align: left;
        }
        table.data-table td {
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            font-size: 8.5px;
        }
        table.data-table tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        table.data-table tr.total-row td {
            background-color: #eff6ff !important;
            font-weight: bold;
            color: #0f172a;
            border-top: 1.5px solid #1e3a8a;
        }
        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .empty-cell {
            text-align: center;
            color: #64748b;
            padding: 16px !important;
            font-style: italic;
        }
        .footer-note {
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            font-size: 7.5px;
            color: #64748b;
        }
        .page-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            font-size: 7.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="page-footer">
        Sistem Informasi Surau Putrajaya (JAWI) — Dicetak pada {{ $dijana_pada }}
    </div>

    <table class="header-table">
        <tr>
            @if(!empty($jataBase64))
                <td class="logo-cell">
                    <img src="{{ $jataBase64 }}" alt="Jata Negara">
                </td>
            @endif
            <td>
                <div class="agency-name">JABATAN AGAMA ISLAM WILAYAH PERSEKUTUAN (JAWI)</div>
                <div class="agency-sub">Cawangan Putrajaya — Sistem Informasi Surau Putrajaya (SIS-Putrajaya)</div>
            </td>
        </tr>
    </table>

    <div class="report-title-box">
        <div class="report-title">{{ $tajuk }}</div>
        @if(!empty($subtajuk))
            <div class="report-subtitle">{{ $subtajuk }}</div>
        @endif
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 56%;">
                <span class="meta-label">Kriteria Tapisan:</span>
                {{ !empty($tapisan) ? implode(' | ', $tapisan) : 'Semua Rekod' }}
            </td>
            <td style="width: 24%;">
                <span class="meta-label">Tarikh Cetakan:</span> {{ $dijana_pada }}
            </td>
            <td style="width: 20%;">
                <span class="meta-label">Jumlah Rekod:</span> {{ count($baris) }}
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <span class="meta-label">Dicetak Oleh:</span> {{ $dicetakOleh ?? '-' }}
            </td>
        </tr>
    </table>

    @if(!empty($ringkasan))
        <table class="kpi-table">
            <tr>
                @foreach($ringkasan as $kpi)
                    <td class="kpi-card" style="width: {{ round(100 / count($ringkasan), 2) }}%;">
                        <div class="kpi-label">{{ $kpi['label'] }}</div>
                        <div class="kpi-val">{{ $kpi['nilai'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                @foreach($kolum as $col)
                    @php
                        $alignClass = match ($col['align'] ?? 'left') {
                            'center' => 'text-center',
                            'right'  => 'text-right',
                            default  => 'text-left',
                        };
                    @endphp
                    <th class="{{ $alignClass }}" @if(!empty($col['width'])) style="width: {{ $col['width'] }};" @endif>
                        {{ $col['label'] }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($baris as $row)
                <tr>
                    @foreach($kolum as $idx => $col)
                        @php
                            $val = $row[$idx] ?? '';
                            $format = $col['format'] ?? 'text';
                            $alignClass = match ($col['align'] ?? 'left') {
                                'center' => 'text-center',
                                'right'  => 'text-right',
                                default  => 'text-left',
                            };
                            if ($format === 'currency' && is_numeric($val)) {
                                $paparan = number_format((float) $val, 2);
                            } elseif ($format === 'int' && is_numeric($val)) {
                                $paparan = number_format((int) $val);
                            } else {
                                $paparan = (string) $val;
                            }
                        @endphp
                        <td class="{{ $alignClass }}">{{ $paparan }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($kolum) }}" class="empty-cell">
                        Tiada rekod ditemui mengikut kriteria tapisan yang dipilih.
                    </td>
                </tr>
            @endforelse

            @if(!empty($jumlah_baris) && !empty($baris))
                <tr class="total-row">
                    @foreach($kolum as $idx => $col)
                        @php
                            $val = $jumlah_baris[$idx] ?? '';
                            $format = $col['format'] ?? 'text';
                            $alignClass = match ($col['align'] ?? 'left') {
                                'center' => 'text-center',
                                'right'  => 'text-right',
                                default  => 'text-left',
                            };
                            if ($format === 'currency' && is_numeric($val)) {
                                $paparan = number_format((float) $val, 2);
                            } else {
                                $paparan = (string) $val;
                            }
                        @endphp
                        <td class="{{ $alignClass }}">{{ $paparan }}</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer-note">
        Laporan ini dijana secara automatik oleh Sistem Informasi Surau Putrajaya (JAWI). Maklumat yang dipaparkan adalah berdasarkan rekod semasa sistem mengikut kriteria tapisan di atas.
    </div>
</body>
</html>
