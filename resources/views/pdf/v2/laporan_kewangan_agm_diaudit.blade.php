<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kewangan Diaudit (AGM Bil. 2) - {{ $surau->nama_surau }}</title>
    <style>
        @page {
            margin: 24px 28px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.35;
            color: #1e293b;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h2 {
            margin: 0;
            font-size: 15px;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header h3 {
            margin: 3px 0 0;
            font-size: 12px;
            color: #1e40af;
            text-transform: uppercase;
        }
        .header p {
            margin: 2px 0 0;
            font-size: 10px;
            color: #475569;
        }
        
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .kpi-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: center;
        }

        .section-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .section-table th, .section-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            font-size: 9.5px;
        }
        .section-table th {
            background-color: #f1f5f9;
            text-align: left;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 14px;
        }
        .table-data th, .table-data td {
            border: 1px solid #cbd5e1;
            padding: 4.5px 6px;
            font-size: 9px;
        }
        .table-data th {
            background-color: #f8fafc;
            font-weight: bold;
            color: #334155;
        }

        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .font-mono { font-family: 'Courier New', Courier, monospace; }

        .sig-box {
            width: 48%;
            border: 1px solid #94a3b8;
            padding: 6px 8px;
            text-align: center;
            vertical-align: top;
            background-color: #fafafa;
        }
        .sig-title {
            font-size: 9px;
            font-weight: bold;
            color: #1e3a8a;
            margin-bottom: 3px;
            text-transform: uppercase;
        }
        .sig-img-container {
            height: 44px;
            margin: 3px auto;
            display: block;
        }
        .sig-img {
            max-height: 42px;
            max-width: 145px;
        }
        .sig-line {
            border-top: 1px dotted #64748b;
            padding-top: 3px;
            margin-top: 2px;
            font-weight: bold;
            font-size: 10px;
            color: #0f172a;
        }
        .sig-meta {
            font-size: 8.5px;
            color: #64748b;
        }

        .page-break {
            page-break-before: always;
        }
        .lampiran-badge {
            display: inline-block;
            background-color: #1e40af;
            color: white;
            padding: 3px 10px;
            font-weight: bold;
            font-size: 11px;
            border-radius: 3px;
            margin-bottom: 6px;
        }
    </style>
</head>
<body>

    {{-- ============================================================== --}}
    {{-- MUKA SURAT 1 (PAGE UTAMA): TAB 1 PENYATA DENGAN 4 TANDATANGAN  --}}
    {{-- ============================================================== --}}
    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <h3>Penyata Pendapatan &amp; Perbelanjaan Tahunan (Diaudit)</h3>
        <p>Bagi Tahun Berakhir 31 Disember <strong>{{ $tahun }}</strong> @if(isset($sesi) && $sesi) &bull; Pentadbiran Jawatankuasa Sesi {{ $sesi->label }} @endif &bull; Mesyuarat Agung Tahunan (AGM) Bil. 2</p>
    </div>

    @php
        $bulanMulaPdf = $bulanMula ?? ($tetapan?->bulanMulaEfektif() ?? 1);
        $labelTarikhMulaPdf = $tetapan?->labelTarikhPembukaan() ?? ('1 Januari ' . $tahun);
        if (!isset($bakiTunaiAkhirTahun) || !isset($bakiBankAkhirTahun)) {
            $pecahanFallback = \App\Models\SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, sprintf('%04d-12', $tahun));
            $bakiTunaiAkhirTahun = $pecahanFallback['akhir_tunai'];
            $bakiBankAkhirTahun = $pecahanFallback['akhir_bank'];
        }
        $tutupByKodGlobal = $senaraiTutupBulan->keyBy('bulan_tahun');
        $tbDisemberPdf = $tutupByKodGlobal->get(sprintf('%04d-12', $tahun));
        $bakiPenyataDisPdf = $bakiPenyataBankDisember ?? $tbDisemberPdf?->baki_penyata_bank;
        $variansDisPdf = isset($variansBankDisember)
            ? $variansBankDisember
            : ($bakiPenyataDisPdf !== null ? round((float) $bakiBankAkhirTahun - (float) $bakiPenyataDisPdf, 2) : null);
        $adaVariansDisPdf = ($variansDisPdf !== null && abs($variansDisPdf) >= 0.01);
    @endphp

    {{-- RINGKASAN KPI --}}
    <table class="kpi-table">
        <tr>
            <td style="background-color: #f8fafc; width: 25%;">
                <small style="color: #64748b; display: block; font-size: 8.5px;">Baki Awal ({{ $labelTarikhMulaPdf }})</small>
                <strong style="font-size: 11.5px;">RM {{ number_format($penyata->baki_awal_1jan ?? $tetapan?->jumlah_baki_awal ?? 0, 2) }}</strong>
            </td>
            <td style="background-color: #f0fdf4; width: 25%;">
                <small style="color: #16a34a; display: block; font-size: 8.5px;">Jumlah Pendapatan</small>
                <strong style="font-size: 11.5px; color: #16a34a;">+ RM {{ number_format($totalPendapatan, 2) }}</strong>
            </td>
            <td style="background-color: #fef2f2; width: 25%;">
                <small style="color: #dc2626; display: block; font-size: 8.5px;">Jumlah Perbelanjaan</small>
                <strong style="font-size: 11.5px; color: #dc2626;">- RM {{ number_format($totalPerbelanjaan, 2) }}</strong>
            </td>
            <td style="background-color: #eff6ff; width: 25%;">
                <small style="color: #2563eb; display: block; font-size: 8.5px;">Lebihan / (Kurangan) Sesi</small>
                <strong style="font-size: 11.5px; color: #1d4ed8;">RM {{ number_format($lebihan, 2) }}</strong>
            </td>
        </tr>
    </table>

    {{-- JADUAL DUA KOLUM PENDAPATAN & PERBELANJAAN --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
        <tr style="vertical-align: top;">
            {{-- KOLUM KIRI: A. PENDAPATAN --}}
            <td style="width: 49%; padding-right: 1%;">
                <table class="section-table">
                    <thead>
                        <tr>
                            <th colspan="2" style="background-color: #dcfce7; color: #166534; font-size: 9.5px;">
                                A. PENDAPATAN / PENERIMAAN
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>1. Baki Bawa Ke Hadapan (Tunai)</strong></td>
                            <td class="text-end fw-bold font-mono">RM {{ number_format((float)($tetapan?->baki_awal_tunai ?? 0.0), 2) }}</td>
                        </tr>
                        <tr>
                            <td><strong>2. Baki Bawa Ke Hadapan (Bank)</strong></td>
                            <td class="text-end fw-bold font-mono">RM {{ number_format((float)($tetapan?->baki_awal_bank ?? 0.0), 2) }}</td>
                        </tr>
                        <tr style="background-color: #f0fdf4;">
                            <td colspan="2" style="font-weight: bold; color: #166534; font-size: 8.5px;">3. Pendapatan Mengikut Kategori (Lampiran 1)</td>
                        </tr>
                        @forelse($pendapatanByKategori as $kat => $jum)
                            <tr>
                                <td style="padding-left: 10px;">&bull; {{ $kat }}</td>
                                <td class="text-end font-mono">RM {{ number_format($jum, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="color: #94a3b8; text-align: center;">Tiada rekod</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        @php
                            $bakiAwalJumlahPdf = (float)($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan ?? 0.0);
                            $jumlahKeseluruhanPenerimaanPdf = $bakiAwalJumlahPdf + $totalPendapatan;
                        @endphp
                        <tr style="background-color: #f1f5f9; font-weight: bold;">
                            <td style="font-size: 9px;">JUMLAH KESELURUHAN PENERIMAAN (A)</td>
                            <td class="text-end font-mono" style="font-size: 9.5px;">RM {{ number_format($jumlahKeseluruhanPenerimaanPdf, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>

            {{-- KOLUM KANAN: B. PERBELANJAAN --}}
            <td style="width: 49%; padding-left: 1%;">
                <table class="section-table">
                    <thead>
                        <tr>
                            <th colspan="2" style="background-color: #fee2e2; color: #991b1b; font-size: 9.5px;">
                                B. PERBELANJAAN / PEMBAYARAN
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background-color: #fef2f2;">
                            <td colspan="2" style="font-weight: bold; color: #991b1b; font-size: 8.5px;">1. Perbelanjaan Mengikut Kategori (Lampiran 2)</td>
                        </tr>
                        @forelse($perbelanjaanByKategori as $kat => $jum)
                            <tr>
                                <td style="padding-left: 10px;">&bull; {{ $kat }}</td>
                                <td class="text-end font-mono">RM {{ number_format($jum, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="color: #94a3b8; text-align: center;">Tiada rekod</td></tr>
                        @endforelse
                        <tr style="background-color: #fff1f2; font-weight: bold;">
                            <td style="font-size: 9px;">2. JUMLAH PERBELANJAAN (B)</td>
                            <td class="text-end font-mono text-danger" style="font-size: 9.5px;">RM {{ number_format($totalPerbelanjaan, 2) }}</td>
                        </tr>
                        <tr style="background-color: {{ $lebihan >= 0 ? '#eff6ff' : '#fef2f2' }}; font-weight: bold;">
                            <td style="font-size: 9px;">3. LEBIHAN / (KURANGAN) BERSIH</td>
                            <td class="text-end font-mono {{ $lebihan >= 0 ? 'text-primary' : 'text-danger' }}">RM {{ number_format($lebihan, 2) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        @php
                            $bakiBukuAkhir = $bakiBuku ?? (($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan ?? 0.0) + ($totalPendapatan - $totalPerbelanjaan));
                        @endphp
                        <tr style="background-color: #f1f5f9; font-weight: bold;">
                            <td style="font-size: 9px;">BAKI PADA 31 DISEMBER {{ $tahun }}</td>
                            <td class="text-end font-mono" style="font-size: 9.5px;">RM {{ number_format($bakiBukuAkhir, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>
        </tr>
    </table>

    {{-- KEDUDUKAN IMBANGAN TUNAI PADA 31 DISEMBER --}}
    <table class="section-table" style="margin-bottom: 10px;">
        <thead>
            <tr style="background-color: #f8fafc;">
                <th colspan="2" style="font-size: 9.5px; color: #1e3a8a;">
                    KEDUDUKAN IMBANGAN TUNAI &amp; PERDAMAIAN BANK PADA 31 DISEMBER {{ $tahun }}
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="width: 70%;">Baki Tunai &amp; Bank Pada {{ $labelTarikhMulaPdf }}</td>
                <td class="text-end font-mono">RM {{ number_format($penyata->baki_awal_1jan ?? $tetapan?->jumlah_baki_awal ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td style="color: #16a34a;">Tambah: Jumlah Pendapatan / Penerimaan Sesi (A)</td>
                <td class="text-end font-mono" style="color: #16a34a;">+ RM {{ number_format($totalPendapatan, 2) }}</td>
            </tr>
            <tr>
                <td style="color: #dc2626;">Tolak: Jumlah Perbelanjaan / Pembayaran Sesi (B)</td>
                <td class="text-end font-mono" style="color: #dc2626;">- RM {{ number_format($totalPerbelanjaan, 2) }}</td>
            </tr>
            <tr style="background-color: #f0fdf4; font-weight: bold;">
                <td style="text-transform: uppercase;">BAKI AKHIR TUNAI &amp; BANK PADA 31 DISEMBER {{ $tahun }}</td>
                <td class="text-end font-mono" style="font-size: 10px; color: #1e3a8a;">RM {{ number_format($bakiBukuAkhir, 2) }}</td>
            </tr>
            <tr>
                <td style="padding-left: 14px; color: #475569; font-size: 9px;">&bull; Pecahan Tunai di Tangan (31 Disember {{ $tahun }})</td>
                <td class="text-end font-mono" style="font-size: 9px;">RM {{ number_format((float) $bakiTunaiAkhirTahun, 2) }}</td>
            </tr>
            <tr>
                <td style="padding-left: 14px; color: #475569; font-size: 9px;">&bull; Pecahan Baki Buku Bank (31 Disember {{ $tahun }})</td>
                <td class="text-end font-mono" style="font-size: 9px;">RM {{ number_format((float) $bakiBankAkhirTahun, 2) }}</td>
            </tr>
            <tr>
                <td style="padding-left: 14px; color: #475569; font-size: 9px;">&bull; Baki Penyata Bank Penutup (31 Disember {{ $tahun }})</td>
                <td class="text-end font-mono" style="font-size: 9px;">
                    {{ $bakiPenyataDisPdf !== null ? 'RM ' . number_format((float) $bakiPenyataDisPdf, 2) : 'Belum Dimuat Naik' }}
                </td>
            </tr>
            <tr style="background-color: {{ $variansDisPdf === null ? '#fffbeb' : ($adaVariansDisPdf ? '#fef2f2' : '#f0fdf4') }}; font-weight: bold;">
                <td style="padding-left: 14px; font-size: 9px; color: {{ $variansDisPdf === null ? '#92400e' : ($adaVariansDisPdf ? '#dc2626' : '#166534') }};">
                    &bull; Varians Penutup Bank (Buku Bank - Penyata Bank)
                </td>
                <td class="text-end font-mono" style="font-size: 9px; color: {{ $variansDisPdf === null ? '#92400e' : ($adaVariansDisPdf ? '#dc2626' : '#166534') }};">
                    @if($variansDisPdf === null)
                        [ Belum Disemak ]
                    @elseif(!$adaVariansDisPdf)
                        RM 0.00 [ Seimbang ]
                    @else
                        {{ $variansDisPdf > 0 ? '+' : '-' }}RM {{ number_format(abs($variansDisPdf), 2) }} [ Tidak Seimbang ]
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    {{-- ============================================================== --}}
    {{-- BLOK 4 TANDATANGAN (2 BARIS X 2 KOLUM)                        --}}
    {{-- ============================================================== --}}
    <div style="margin-top: 8px;">
        <div style="font-size: 9.5px; font-weight: bold; text-align: center; color: #334155; text-transform: uppercase; margin-bottom: 8px; letter-spacing: 0.5px;">
            PERAKUAN PEGAWAI SURAU &amp; PENGESAHAN AUDIT JURUAUDIT
        </div>

        <table style="width: 100%; border-collapse: collapse;">
            {{-- BARIS 1: BENDAHARI (KIRI) & PENGERUSI (KANAN) --}}
            <tr>
                {{-- 1. DISEDIAKAN OLEH: BENDAHARI --}}
                <td class="sig-box">
                    <div class="sig-title">DISEDIAKAN OLEH (BENDAHARI SURAU):</div>
                    <div class="sig-img-container">
                        @if($tandatanganBendahari)
                            <img src="{{ $tandatanganBendahari }}" class="sig-img" alt="Tandatangan Bendahari">
                        @else
                            <div style="height: 38px;"></div>
                        @endif
                    </div>
                    <div class="sig-line">{{ $namaBendahari }}</div>
                    <div class="sig-meta">Bendahari Surau</div>
                    <div class="sig-meta">Tarikh: {{ $tarikhBendahari }}</div>
                </td>

                <td style="width: 4%;"></td>

                {{-- 2. DISAHKAN OLEH: PENGERUSI --}}
                <td class="sig-box">
                    <div class="sig-title">DISAHKAN OLEH (PENGERUSI SURAU):</div>
                    <div class="sig-img-container">
                        @if($tandatanganPengerusi)
                            <img src="{{ $tandatanganPengerusi }}" class="sig-img" alt="Tandatangan Pengerusi">
                        @else
                            <div style="height: 38px;"></div>
                        @endif
                    </div>
                    <div class="sig-line">{{ $namaPengerusi }}</div>
                    <div class="sig-meta">Pengerusi Surau</div>
                    <div class="sig-meta">Tarikh: {{ $tarikhPengerusi }}</div>
                </td>
            </tr>

            <tr><td colspan="3" style="height: 10px;"></td></tr>

            {{-- BARIS 2: PEMERIKSA 1 (KIRI) & PEMERIKSA 2 (KANAN) --}}
            <tr>
                {{-- 3. DIPERIKSA OLEH: PEMERIKSA 1 --}}
                <td class="sig-box">
                    <div class="sig-title">DIPERIKSA &amp; DIAUDIT OLEH:</div>
                    <div class="sig-img-container">
                        @if($tandatanganPemeriksa1)
                            <img src="{{ $tandatanganPemeriksa1 }}" class="sig-img" alt="Tandatangan Pemeriksa 1">
                        @else
                            <div style="height: 38px;"></div>
                        @endif
                    </div>
                    <div class="sig-line">{{ $namaPemeriksa1 }}</div>
                    <div class="sig-meta">Pemeriksa Kira-Kira 1</div>
                    <div class="sig-meta">Tarikh: {{ $tarikhPemeriksa1 }}</div>
                </td>

                <td style="width: 4%;"></td>

                {{-- 4. DIPERIKSA OLEH: PEMERIKSA 2 --}}
                <td class="sig-box">
                    <div class="sig-title">DIPERIKSA &amp; DIAUDIT OLEH:</div>
                    <div class="sig-img-container">
                        @if($tandatanganPemeriksa2)
                            <img src="{{ $tandatanganPemeriksa2 }}" class="sig-img" alt="Tandatangan Pemeriksa 2">
                        @else
                            <div style="height: 38px;"></div>
                        @endif
                    </div>
                    <div class="sig-line">{{ $namaPemeriksa2 }}</div>
                    <div class="sig-meta">Pemeriksa Kira-Kira 2</div>
                    <div class="sig-meta">Tarikh: {{ $tarikhPemeriksa2 }}</div>
                </td>
            </tr>
        </table>
    </div>


    {{-- ============================================================== --}}
    {{-- MUKA SURAT 2: LAMPIRAN 1 (SENARAI PENDAPATAN SEPANJANG TAHUN)  --}}
    {{-- ============================================================== --}}
    <div class="page-break"></div>

    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <span class="lampiran-badge">LAMPIRAN 1</span>
        <h3>Senarai Terperinci Pendapatan Sepanjang Tahun {{ $tahun }}</h3>
        <p>Bagi Mesyuarat Agung Tahunan (AGM) Bil. 2 &bull; Jumlah Keseluruhan: <strong>RM {{ number_format($totalPendapatan, 2) }}</strong></p>
    </div>

    @if($transaksiPendapatanGrouped->isNotEmpty())
        @php $bilIn = 0; @endphp
        @foreach($transaksiPendapatanGrouped as $kategori => $items)
            @php $subtotalIn = $items->sum('jumlah'); @endphp
            <div style="margin-top: 10px; margin-bottom: 4px; font-size: 10px; font-weight: bold; color: #166534; background-color: #dcfce7; padding: 4px 8px; border: 1px solid #bbf7d0;">
                <span style="float: right;" class="font-mono">Subtotal: RM {{ number_format($subtotalIn, 2) }}</span>
                <span>Kategori: {{ $kategori }} ({{ $items->count() }} transaksi)</span>
            </div>
            <table class="table-data" style="margin-top: 0;">
                <thead>
                    <tr>
                        <th style="width: 30px;" class="text-center">Bil</th>
                        <th style="width: 75px;" class="text-center">Tarikh</th>
                        <th style="width: 85px;">No. Resit</th>
                        <th>Keterangan Transaksi</th>
                        <th style="width: 80px;" class="text-center">Kaedah</th>
                        <th style="width: 100px;" class="text-end">Jumlah (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $tx)
                        @php $bilIn++; @endphp
                        <tr>
                            <td class="text-center">{{ $bilIn }}</td>
                            <td class="text-center font-mono">{{ $tx->tarikh ? $tx->tarikh->format('d/m/Y') : '-' }}</td>
                            <td class="font-mono">{{ $tx->no_resit_baucar ?? '-' }}</td>
                            <td>{{ $tx->keterangan ?? '-' }}</td>
                            <td class="text-center">{{ $tx->kaedah_bayaran ?? 'TUNAI' }}</td>
                            <td class="text-end font-mono fw-bold" style="color: #166534;">+ {{ number_format($tx->jumlah, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <div style="text-align: right; font-size: 11px; font-weight: bold; padding: 6px 10px; background-color: #f1f5f9; border: 1px solid #cbd5e1; margin-top: 10px;">
            JUMLAH KESELURUHAN PENDAPATAN (LAMPIRAN 1): <span class="font-mono" style="color: #166534;">RM {{ number_format($totalPendapatan, 2) }}</span>
        </div>
    @else
        <div style="text-align: center; padding: 30px; color: #94a3b8; border: 1px solid #cbd5e1; margin-top: 20px;">
            Tiada rekod transaksi pendapatan bagi tahun {{ $tahun }}.
        </div>
    @endif


    {{-- ============================================================== --}}
    {{-- MUKA SURAT 3: LAMPIRAN 2 (SENARAI PERBELANJAAN SEPANJANG TAHUN)--}}
    {{-- ============================================================== --}}
    <div class="page-break"></div>

    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <span class="lampiran-badge" style="background-color: #dc2626;">LAMPIRAN 2</span>
        <h3>Senarai Terperinci Perbelanjaan Sepanjang Tahun {{ $tahun }}</h3>
        <p>Bagi Mesyuarat Agung Tahunan (AGM) Bil. 2 &bull; Jumlah Keseluruhan: <strong>RM {{ number_format($totalPerbelanjaan, 2) }}</strong></p>
    </div>

    @if($transaksiPerbelanjaanGrouped->isNotEmpty())
        @php $bilOut = 0; @endphp
        @foreach($transaksiPerbelanjaanGrouped as $kategori => $items)
            @php $subtotalOut = $items->sum('jumlah'); @endphp
            <div style="margin-top: 10px; margin-bottom: 4px; font-size: 10px; font-weight: bold; color: #991b1b; background-color: #fee2e2; padding: 4px 8px; border: 1px solid #fecaca;">
                <span style="float: right;" class="font-mono">Subtotal: RM {{ number_format($subtotalOut, 2) }}</span>
                <span>Kategori: {{ $kategori }} ({{ $items->count() }} transaksi)</span>
            </div>
            <table class="table-data" style="margin-top: 0;">
                <thead>
                    <tr>
                        <th style="width: 30px;" class="text-center">Bil</th>
                        <th style="width: 75px;" class="text-center">Tarikh</th>
                        <th style="width: 85px;">No. Baucar/Cek</th>
                        <th>Keterangan Pembayaran</th>
                        <th style="width: 80px;" class="text-center">Kaedah</th>
                        <th style="width: 100px;" class="text-end">Jumlah (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $tx)
                        @php $bilOut++; @endphp
                        <tr>
                            <td class="text-center">{{ $bilOut }}</td>
                            <td class="text-center font-mono">{{ $tx->tarikh ? $tx->tarikh->format('d/m/Y') : '-' }}</td>
                            <td class="font-mono">{{ $tx->no_resit_baucar ?? '-' }}</td>
                            <td>{{ $tx->keterangan ?? '-' }}</td>
                            <td class="text-center">{{ $tx->kaedah_bayaran ?? 'TUNAI' }}</td>
                            <td class="text-end font-mono fw-bold text-danger">- {{ number_format($tx->jumlah, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <div style="text-align: right; font-size: 11px; font-weight: bold; padding: 6px 10px; background-color: #f1f5f9; border: 1px solid #cbd5e1; margin-top: 10px;">
            JUMLAH KESELURUHAN PERBELANJAAN (LAMPIRAN 2): <span class="font-mono text-danger">RM {{ number_format($totalPerbelanjaan, 2) }}</span>
        </div>
    @else
        <div style="text-align: center; padding: 30px; color: #94a3b8; border: 1px solid #cbd5e1; margin-top: 20px;">
            Tiada rekod transaksi perbelanjaan bagi tahun {{ $tahun }}.
        </div>
    @endif


    {{-- ============================================================== --}}
    {{-- MUKA SURAT 4: LAMPIRAN 3 (PENYATA BANK 12 BULAN)               --}}
    {{-- ============================================================== --}}
    <div class="page-break"></div>

    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <span class="lampiran-badge" style="background-color: #0d9488;">LAMPIRAN 3</span>
        <h3>Rekod Penyata Bank (12 Bulan) Bagi Tahun {{ $tahun }}</h3>
        <p>
            Akaun Bank: <strong>{{ $namaBankPaparan ?? 'Akaun Bank Surau' }}</strong> &bull; 
            No. Akaun: <strong>{{ $noAkaunPaparan ?? '-' }}</strong>
            @if($surau->tarikh_pembukaan_akaun)
                &bull; Tarikh Akaun Dibuka: <strong>{{ $surau->tarikh_pembukaan_akaun->format('d/m/Y') }}</strong>
            @endif
        </p>
    </div>

    @php
        $namaBulan = [1=>'Januari',2=>'Februari',3=>'Mac',4=>'April',5=>'Mei',6=>'Jun',7=>'Julai',8=>'Ogos',9=>'September',10=>'Oktober',11=>'November',12=>'Disember'];
        $tutupByKod = $senaraiTutupBulan->keyBy('bulan_tahun');
        $bilBulanVariansPdf = 0;
        $bilBulanBelumPenyataPdf = 0;
    @endphp

    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">Bil</th>
                <th style="width: 105px;">Bulan / Tahun</th>
                <th style="width: 85px;" class="text-center">Tarikh Penyata</th>
                <th style="width: 115px;" class="text-end">Baki Penyata Bank (RM)</th>
                <th style="width: 115px;" class="text-end">Baki Buku Bank (RM)</th>
                <th style="width: 95px;" class="text-end">Varians (RM)</th>
                <th style="width: 110px;" class="text-center">Status Imbangan</th>
            </tr>
        </thead>
        <tbody>
            @for($m = 1; $m <= 12; $m++)
                @php
                    $kodBln = sprintf('%04d-%02d', $tahun, $m);
                    $tb = $tutupByKod->get($kodBln);
                    $isAktifBln = ($m >= $bulanMulaPdf);
                    $isBankAktifBln = $surau->adakahAkaunBankAktifPadaBulan($kodBln);
                    $bakiBank = ($isAktifBln && $tb && $tb->baki_penyata_bank !== null) ? (float) $tb->baki_penyata_bank : null;
                    $bakiBukuM = ($isAktifBln && $tb && $tb->baki_akhir_buku !== null) ? (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku) : null;
                    $variansM = ($bakiBank !== null && $bakiBukuM !== null) ? round($bakiBukuM - $bakiBank, 2) : null;
                    if ($isAktifBln) {
                        if ($variansM !== null && abs($variansM) >= 0.01) {
                            $bilBulanVariansPdf++;
                        } elseif ($bakiBank === null && $isBankAktifBln) {
                            $bilBulanBelumPenyataPdf++;
                        }
                    }
                @endphp
                <tr style="{{ !$isAktifBln ? 'background-color: #f8fafc; color: #94a3b8;' : '' }}">
                    <td class="text-center">{{ $m }}</td>
                    <td class="fw-bold">{{ $namaBulan[$m] }} {{ $tahun }}</td>
                    <td class="text-center font-mono">{{ $isAktifBln && $tb?->tarikh_penyata ? $tb->tarikh_penyata->format('d/m/Y') : '-' }}</td>
                    <td class="text-end font-mono">{{ $bakiBank !== null ? number_format($bakiBank, 2) : '-' }}</td>
                    <td class="text-end font-mono fw-bold" style="color: {{ $isAktifBln ? '#1e40af' : '#94a3b8' }};">{{ $bakiBukuM !== null ? number_format($bakiBukuM, 2) : '-' }}</td>
                    <td class="text-end font-mono {{ $variansM !== null && abs($variansM) >= 0.01 ? 'fw-bold' : '' }}" style="color: {{ $variansM !== null && abs($variansM) >= 0.01 ? '#dc2626' : ($variansM !== null ? '#166534' : '#94a3b8') }};">
                        @if($variansM !== null)
                            {{ abs($variansM) < 0.01 ? '0.00' : (($variansM > 0 ? '+' : '-') . number_format(abs($variansM), 2)) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center">
                        @if(!$isAktifBln)
                            <span style="color: #64748b;">Sebelum Mula</span>
                        @elseif($variansM !== null)
                            @if(abs($variansM) < 0.01)
                                <span style="color: #166534; font-weight: bold;">[ Seimbang ]</span>
                            @else
                                <span style="color: #dc2626; font-weight: bold;">[ Tidak Seimbang ]</span>
                            @endif
                        @elseif(!$isBankAktifBln)
                            <span style="color: #0369a1;">[ Tunai Sahaja ]</span>
                        @else
                            <span style="color: #92400e;">[ Belum Dimuat Naik ]</span>
                        @endif
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table class="section-table" style="margin-top: 8px;">
        <tbody>
            <tr style="background-color: {{ $bilBulanVariansPdf > 0 ? '#fef2f2' : ($bilBulanBelumPenyataPdf > 0 ? '#fffbeb' : '#f0fdf4') }};">
                <td style="width: 55%; font-weight: bold; color: #1e293b;">
                    RINGKASAN IMBANGAN BANK TAHUNAN ({{ strtoupper($namaBulan[$bulanMulaPdf]) }} - DISEMBER {{ $tahun }}, {{ 13 - $bulanMulaPdf }} BULAN AKTIF)
                </td>
                <td class="text-end fw-bold" style="color: {{ $bilBulanVariansPdf > 0 ? '#dc2626' : ($bilBulanBelumPenyataPdf > 0 ? '#92400e' : '#166534') }};">
                    @if($bilBulanVariansPdf > 0)
                        [ TERDAPAT VARIANS PADA {{ $bilBulanVariansPdf }} BULAN ]
                    @elseif($bilBulanBelumPenyataPdf > 0)
                        [ {{ $bilBulanBelumPenyataPdf }} BULAN BELUM MUAT NAIK PENYATA BANK ]
                    @else
                        [ SEIMBANG SEPENUHNYA (RM 0.00) ]
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <div style="font-size: 8.5px; color: #64748b; text-align: center; margin-top: 24px; border-top: 1px dotted #cbd5e1; padding-top: 8px;">
        Dokumen rasmi ini dijana secara automatik oleh Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya (Modul Kewangan &amp; Tadbir Urus AGM).
    </div>

</body>
</html>
