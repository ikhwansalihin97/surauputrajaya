@extends('layouts.app')

@push('styles')
<style>
    .exec-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .exec-card-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #e2e8f0;
        background-color: #ffffff;
        border-radius: 0.75rem 0.75rem 0 0;
    }

    .exec-label {
        font-size: 0.69rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #64748b;
    }

    .exec-num {
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.015em;
    }

    /* Stepper Korporat Minimalis */
    .exec-stepper {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    @media (max-width: 767.98px) {
        .exec-stepper {
            grid-template-columns: 1fr;
        }
    }

    .exec-step-item {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        padding: 0.9rem 1.15rem;
        text-decoration: none;
        color: #0f172a;
        border-right: 1px solid #e2e8f0;
        transition: background-color 0.15s ease;
    }

    .exec-step-item:last-child {
        border-right: none;
    }

    @media (max-width: 767.98px) {
        .exec-step-item {
            border-right: none;
            border-bottom: 1px solid #e2e8f0;
        }
        .exec-step-item:last-child {
            border-bottom: none;
        }
    }

    .exec-step-item:hover {
        background-color: #f8fafc;
        color: #1e3a8a;
    }

    .exec-step-circle {
        width: 30px;
        height: 30px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    /* Jadual Lejar Korporat */
    .exec-table thead th {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #475569;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
        white-space: nowrap;
    }

    .exec-table tbody td {
        padding-top: 0.78rem;
        padding-bottom: 0.78rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.82rem;
    }

    .exec-table tbody tr:last-child td {
        border-bottom: none;
    }

    .exec-bf-row {
        background-color: #f8fafc;
    }

    .exec-recon-table td {
        padding: 0.58rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.83rem;
    }

    .exec-recon-table tr:last-child td {
        border-bottom: none;
    }

    .exec-kv-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.5rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.82rem;
    }

    .exec-kv-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .exec-check-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.55rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.8rem;
    }

    .exec-check-row:last-child {
        border-bottom: none;
    }
</style>
@endpush

@section('content')
@php
    $bakiBankBukuSemasa = (float) ($tutup->baki_akhir_bank ?? $tutup->baki_akhir_buku);
    $bakiTunaiSemasa = (float) ($tutup->baki_akhir_tunai ?? 0.0);
    $adaPenyata = $tutup->baki_penyata_bank !== null;
    $bezaBank = $adaPenyata ? round($bakiBankBukuSemasa - (float) $tutup->baki_penyata_bank, 2) : 0.0;
    $bankSeimbang = !$adakahAkaunBankAktif || ($adaPenyata && abs($bezaBank) < 0.01);
    $bankAdaVarians = $adakahAkaunBankAktif && $adaPenyata && abs($bezaBank) >= 0.01;
    $bilResit = $transaksiList->filter(fn ($t) => filled($t->fail_resit_path))->count();
    $bilMasuk = $transaksiList->where('jenis', 'PENDAPATAN')->count();
    $bilKeluar = $transaksiList->where('jenis', 'PERBELANJAAN')->count();
    $sudahSah = $tutup->status === 'DISAHKAN';

    $pecahanBulan = \App\Models\SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, $bulan);
    $bfBankBulan = (float) ($pecahanBulan['bf_bank'] ?? 0.0);
    $bfTunaiBulan = (float) ($pecahanBulan['bf_tunai'] ?? 0.0);
    $pergerakanBank = round($bakiBankBukuSemasa - $bfBankBulan, 2);
@endphp

<div class="container-fluid py-3 px-3 px-md-4">

    @include('surau._pemilih')

    {{-- ── 1. HEADER EKSEKUTIF ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-file-signature me-1"></i> SEMAKAN &amp; PERAKUAN PENGERUSI
                </span>
                @if($sudahSah)
                    <span class="badge bg-success text-white fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> DISAHKAN
                    </span>
                @elseif($tutup->status === 'MENUNGGU')
                    <span class="badge bg-warning text-dark fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-clock me-1"></i> MENUNGGU PENGESAHAN
                    </span>
                @elseif($tutup->status === 'KUIRI')
                    <span class="badge bg-danger text-white fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> KUIRI
                    </span>
                @else
                    <span class="badge bg-secondary text-white fw-bold" style="font-size: 0.72rem;">DRAF</span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">Laporan Aliran Tunai Bulanan &mdash; {{ $namaBulanTahun }}</h4>
            <div class="small text-white-50">
                <strong class="text-white">{{ $surau->nama_surau }}</strong>
                &nbsp;&bull;&nbsp; Sesi: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi' }}</strong>
                @if($tutup->tarikh_dihantar)
                    &nbsp;&bull;&nbsp; Dihantar: <strong class="text-white">{{ $tutup->tarikh_dihantar->format('d/m/Y g:i A') }}</strong>
                @endif
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Senarai Pengesahan
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($sudahSah)
                <a href="{{ route('surau.kewangan_v2.aliran.pdf', $bulan) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF Rasmi
                </a>
            @endif
        </div>
    </div>

    {{-- ── NOTIS SEKATAN TURUTAN / KUIRI ── --}}
    @if(!empty($sekatanTurutan) && !$sudahSah)
        <div class="alert alert-warning border shadow-sm rounded-3 mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div class="small">
                <i class="fa-solid fa-circle-info me-2"></i>
                {{ \App\Models\SurauKewanganV2TutupBulan::mesejSekatanTurutan($sekatanTurutan, $bulan, 'sahkan') }}
            </div>
            <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-sm btn-warning fw-bold text-dark text-nowrap">
                Semak Senarai Pengesahan
            </a>
        </div>
    @endif

    @if($tutup->status === 'KUIRI' && filled($tutup->catatan_pengerusi))
        <div class="alert alert-danger border shadow-sm rounded-3 mb-4 small">
            <strong><i class="fa-solid fa-triangle-exclamation me-1"></i> Catatan Kuiri Semasa:</strong> {{ $tutup->catatan_pengerusi }}
        </div>
    @endif

    {{-- ── 2. STEPPER KORPORAT 3 LANGKAH (BERSIH & MINIMALIS) ── --}}
    @unless($sudahSah)
        <div class="exec-stepper mb-4">
            <a href="#semak-bank" class="exec-step-item">
                <span class="exec-step-circle {{ $bankSeimbang ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                    @if($bankSeimbang)<i class="fa-solid fa-check"></i>@else 1 @endif
                </span>
                <div class="min-w-0">
                    <div class="exec-label">Langkah 1</div>
                    <div class="fw-bold small text-dark">Perdamaian Bank</div>
                    <div class="text-truncate {{ $bankAdaVarians ? 'text-danger fw-semibold' : 'text-muted' }}" style="font-size:0.74rem;">
                        @if(!$adakahAkaunBankAktif)
                            Mod Tunai Sahaja
                        @elseif($bankSeimbang)
                            Seimbang (RM 0.00)
                        @elseif($bankAdaVarians)
                            Varians RM {{ number_format($bezaBank, 2) }} dikesan
                        @else
                            Penyata belum dimuat naik
                        @endif
                    </div>
                </div>
            </a>

            <a href="#semak-transaksi" class="exec-step-item">
                <span class="exec-step-circle bg-light text-primary border">2</span>
                <div class="min-w-0">
                    <div class="exec-label">Langkah 2</div>
                    <div class="fw-bold small text-dark">Semakan Lejar &amp; Resit</div>
                    <div class="text-muted text-truncate" style="font-size:0.74rem;">
                        {{ $transaksiList->count() }} transaksi &bull; {{ $bilResit }} lampiran resit
                    </div>
                </div>
            </a>

            <a href="#panel-keputusan" class="exec-step-item" style="background-color:#f8fafc;">
                <span class="exec-step-circle text-white" style="background-color:#1e3a8a;">3</span>
                <div class="min-w-0">
                    <div class="exec-label text-primary">Langkah 3</div>
                    <div class="fw-bold small text-dark">Perakuan Pengerusi</div>
                    <div class="text-muted text-truncate" style="font-size:0.74rem;">
                        Sahkan laporan atau kemukakan kuiri
                    </div>
                </div>
            </a>
        </div>
    @endunless

    <div class="row g-4 align-items-start">

        {{-- ════════════════════════════════════════════════════════════════
             LAJUR KIRI (col-lg-8): RINGKASAN, PERDAMAIAN BANK & LEJAR
             ════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8">

            {{-- 4 KAD KPI KORPORAT --}}
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="exec-card p-3 h-100">
                        <div class="exec-label mb-1">Baki Awal (B/F)</div>
                        <div class="fs-5 fw-bold text-dark exec-num">RM {{ number_format($tutup->baki_bawa_kehadapan, 2) }}</div>
                        <div class="text-muted mt-1" style="font-size:0.71rem;">Tunai + Bank</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="exec-card p-3 h-100">
                        <div class="exec-label mb-1">Jumlah Terimaan</div>
                        <div class="fs-5 fw-bold text-success exec-num">+ RM {{ number_format($tutup->jumlah_pendapatan, 2) }}</div>
                        <div class="text-muted mt-1" style="font-size:0.71rem;">{{ $bilMasuk }} rekod masuk</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="exec-card p-3 h-100">
                        <div class="exec-label mb-1">Jumlah Bayaran</div>
                        <div class="fs-5 fw-bold text-danger exec-num">- RM {{ number_format($tutup->jumlah_perbelanjaan, 2) }}</div>
                        <div class="text-muted mt-1" style="font-size:0.71rem;">{{ $bilKeluar }} rekod keluar</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="exec-card p-3 h-100 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); border-color:#0f172a;">
                        <div class="exec-label text-white-50 mb-1">Baki Akhir Buku</div>
                        <div class="fs-5 fw-bold exec-num">RM {{ number_format($tutup->baki_akhir_buku, 2) }}</div>
                        <div class="text-white-50 mt-1" style="font-size:0.71rem;">Setakat akhir {{ $namaBulanTahun }}</div>
                    </div>
                </div>
            </div>

            {{-- SEKSYEN 1: PENYATA PERDAMAIAN BANK --}}
            <div class="exec-card mb-4 overflow-hidden" id="semak-bank">
                <div class="exec-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="exec-label mb-0.5">Seksyen 1</div>
                        <h6 class="fw-bold mb-0 text-dark">Penyata Perdamaian Bank</h6>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if($adaPenyata)
                            @if(abs($bezaBank) < 0.01)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5">
                                    <i class="fa-solid fa-circle-check me-1"></i>Seimbang
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1.5">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>Varians RM {{ number_format($bezaBank, 2) }}
                                </span>
                            @endif
                        @endif
                        @if(!empty($tutup->fail_penyata_bank_path))
                            <a href="{{ asset('storage/' . $tutup->fail_penyata_bank_path) }}" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold px-3">
                                <i class="fa-solid fa-file-pdf text-danger me-1"></i> Lihat Penyata Bank
                            </a>
                        @endif
                    </div>
                </div>

                <div class="p-4">
                    @if(empty($adakahAkaunBankAktif) && !$adaPenyata)
                        <div class="p-3 rounded-3 bg-light border small text-secondary">
                            <i class="fa-solid fa-coins me-1 text-primary"></i>
                            <strong>Mod Tunai Sahaja:</strong> Akaun bank surau belum dibuka pada bulan <strong>{{ $namaBulanTahun }}</strong>; muat naik penyata bank dikecualikan.
                        </div>
                    @elseif($adaPenyata)
                        <div class="row g-4 align-items-start">
                            <div class="col-md-5">
                                <div class="p-3 rounded-3 bg-light border h-100 small">
                                    <div class="exec-label mb-2">Maklumat Akaun Bank</div>
                                    <div class="fw-bold text-dark">{{ $tutup->nama_bank ?? $surau->nama_bank ?? '-' }}</div>
                                    <div class="text-muted font-monospace mt-0.5">{{ $tutup->no_akaun_bank ?? $surau->no_akaun_bank ?? '-' }}</div>
                                    @if($tutup->tarikh_penyata)
                                        <div class="text-muted mt-2 pt-2 border-top" style="font-size:0.75rem;">
                                            Tarikh Penyata: <strong class="text-dark">{{ $tutup->tarikh_penyata->format('d/m/Y') }}</strong>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-7">
                                <table class="table table-sm mb-0 exec-recon-table">
                                    <tbody>
                                        <tr>
                                            <td class="text-muted ps-0">Baki Awal Bank (1 {{ $namaBulanTahun }})</td>
                                            <td class="text-end pe-0 exec-num fw-semibold text-dark">RM {{ number_format($bfBankBulan, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted ps-0">Pergerakan Bersih Transaksi Bank Bulan Ini</td>
                                            <td class="text-end pe-0 exec-num fw-semibold {{ $pergerakanBank >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $pergerakanBank >= 0 ? '+' : '-' }} RM {{ number_format(abs($pergerakanBank), 2) }}
                                            </td>
                                        </tr>
                                        <tr class="bg-light">
                                            <td class="fw-bold text-dark">Baki Buku Bank (Rekod Sistem)</td>
                                            <td class="text-end exec-num fw-bold text-dark">RM {{ number_format($bakiBankBukuSemasa, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-dark ps-0">Baki Penyata Bank Rasmi (Dimasukkan Bendahari)</td>
                                            <td class="text-end pe-0 exec-num fw-bold text-primary">RM {{ number_format($tutup->baki_penyata_bank, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold ps-0 {{ abs($bezaBank) < 0.01 ? 'text-success' : 'text-danger' }}">Perbezaan / Varians (Buku Bank &minus; Penyata)</td>
                                            <td class="text-end pe-0 exec-num fw-bold fs-6 {{ abs($bezaBank) < 0.01 ? 'text-success' : 'text-danger' }}">
                                                RM {{ number_format($bezaBank, 2) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @if($bankAdaVarians)
                            <div class="mt-3 p-3 rounded-3 border border-danger-subtle bg-danger bg-opacity-10 small text-dark">
                                <div class="fw-bold text-danger mb-1">
                                    <i class="fa-solid fa-circle-info me-1"></i>Nota Semakan Varians (RM {{ number_format(abs($bezaBank), 2) }})
                                </div>
                                Baki Buku Bank sistem (<strong>RM {{ number_format($bakiBankBukuSemasa, 2) }}</strong>) berbeza sebanyak <strong>RM {{ number_format(abs($bezaBank), 2) }}</strong> berbanding Baki Penyata Bank (<strong>RM {{ number_format($tutup->baki_penyata_bank, 2) }}</strong>). Sila pastikan transaksi berkaedah <em>Bank/Pindahan</em> telah benar-benar dijelaskan dalam penyata bank atau semak baki akhir penyata bank sebelum mengesahkan.
                            </div>
                        @endif
                    @else
                        <div class="p-3 rounded-3 bg-light border small text-secondary">
                            <i class="fa-solid fa-circle-exclamation text-warning me-1"></i>
                            Tiada rekod penyata bank dimuat naik oleh Bendahari bagi bulan ini.
                        </div>
                    @endif
                </div>
            </div>

            {{-- SEKSYEN 2: LEJAR TRANSAKSI BULANAN --}}
            <div class="exec-card overflow-hidden mb-4" id="semak-transaksi">
                <div class="exec-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="exec-label mb-0.5">Seksyen 2</div>
                        <h6 class="fw-bold mb-0 text-dark">Lejar Transaksi &amp; Lampiran Resit ({{ $namaBulanTahun }})</h6>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Tapis transaksi">
                        <button type="button" class="btn btn-dark btn-tapis-tx" data-filter="SEMUA">Semua ({{ $transaksiList->count() }})</button>
                        <button type="button" class="btn btn-outline-secondary btn-tapis-tx" data-filter="PENDAPATAN">Masuk ({{ $bilMasuk }})</button>
                        <button type="button" class="btn btn-outline-secondary btn-tapis-tx" data-filter="PERBELANJAAN">Keluar ({{ $bilKeluar }})</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 exec-table">
                        <thead>
                            <tr>
                                <th class="ps-4">Tarikh</th>
                                <th>Jenis</th>
                                <th>Butiran &amp; Kaedah</th>
                                <th>Resit / Bukti</th>
                                <th class="text-end">Jumlah (RM)</th>
                                <th class="text-end pe-4">Baki (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $tarikhAwalBulan = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->format('d/m/Y');
                                $runningBalance = $tutup->baki_bawa_kehadapan;
                            @endphp
                            <tr class="exec-bf-row">
                                <td class="ps-4 fw-semibold text-nowrap text-muted">{{ $tarikhAwalBulan }}</td>
                                <td><span class="badge bg-dark text-white">B/F</span></td>
                                <td>
                                    <div class="fw-semibold text-dark">Baki Bawa Ke Hadapan</div>
                                    <div class="text-muted" style="font-size:0.72rem;">Tunai: RM {{ number_format($bfTunaiBulan, 2) }} &bull; Bank: RM {{ number_format($bfBankBulan, 2) }}</div>
                                </td>
                                <td class="text-muted">-</td>
                                <td class="text-end text-muted">-</td>
                                <td class="text-end pe-4 fw-bold text-dark exec-num text-nowrap">RM {{ number_format($runningBalance, 2) }}</td>
                            </tr>

                            @forelse($transaksiList as $t)
                                @php
                                    $isMasuk = $t->jenis === 'PENDAPATAN';
                                    $isPindahan = $t->jenis === 'PINDAHAN';
                                    if (!$isPindahan) {
                                        $runningBalance = $isMasuk ? $runningBalance + $t->jumlah : $runningBalance - $t->jumlah;
                                    }
                                @endphp
                                <tr class="tx-row" data-jenis="{{ $t->jenis }}">
                                    <td class="ps-4 text-nowrap text-muted">{{ $t->tarikh->format('d/m/Y') }}</td>
                                    <td>
                                        @if($isPindahan)
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Pindahan</span>
                                        @else
                                            <span class="badge {{ $isMasuk ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }}">
                                                {{ $isMasuk ? 'Masuk' : 'Keluar' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $t->keterangan }}</div>
                                        <div class="text-muted" style="font-size:0.72rem;">
                                            {{ $t->kategori }} &bull; <span class="fw-semibold">{{ str_replace('_', ' ', $t->kaedah_bayaran) }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if($t->no_resit_baucar)
                                            <div class="fw-semibold text-dark font-monospace" style="font-size:0.75rem;">{{ $t->no_resit_baucar }}</div>
                                        @endif
                                        @if($t->fail_resit_path)
                                            <a href="{{ asset('storage/' . $t->fail_resit_path) }}" target="_blank" class="text-decoration-none fw-semibold text-primary" style="font-size:0.74rem;">
                                                <i class="fa-solid fa-paperclip me-1"></i>Lihat Lampiran
                                            </a>
                                        @elseif(!$t->no_resit_baucar)
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold exec-num text-nowrap {{ $isPindahan ? 'text-info-emphasis' : ($isMasuk ? 'text-success' : 'text-danger') }}">
                                        {{ $isPindahan ? '⇄' : ($isMasuk ? '+' : '-') }} {{ number_format($t->jumlah, 2) }}
                                    </td>
                                    <td class="text-end pe-4 fw-bold text-dark exec-num text-nowrap">
                                        RM {{ number_format($runningBalance, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        Tiada rekod transaksi tambahan bagi bulan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold" style="background-color:#f8fafc;">
                                <td colspan="5" class="ps-4 py-3 text-uppercase small text-secondary">Baki Akhir Buku Tunai ({{ $namaBulanTahun }})</td>
                                <td class="text-end pe-4 text-dark fs-6 exec-num text-nowrap">RM {{ number_format($tutup->baki_akhir_buku, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        </div>

        {{-- ════════════════════════════════════════════════════════════════
             LAJUR KANAN (col-lg-4, STICKY): BORANG PERAKUAN PENGERUSI
             ════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4">
            <div class="position-sticky" style="top: 1.25rem;">

                {{-- KAD 1: PERAKUAN PENGERUSI --}}
                <div class="exec-card overflow-hidden mb-3" id="panel-keputusan">
                    <div class="exec-card-header d-flex align-items-center justify-content-between">
                        <div>
                            <div class="exec-label mb-0.5">Seksyen 3</div>
                            <h6 class="fw-bold mb-0 text-dark">Perakuan Pengerusi</h6>
                        </div>
                        <span class="badge {{ $sudahSah ? 'bg-success' : 'bg-light text-dark border' }}">
                            {{ $sudahSah ? 'Selesai' : $namaBulanTahun }}
                        </span>
                    </div>

                    <div class="p-4">
                        @if($sudahSah)
                            <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success-subtle small mb-3">
                                <div class="fw-bold text-success mb-1">
                                    <i class="fa-solid fa-circle-check me-1"></i> Telah Disahkan Oleh Anda
                                </div>
                                <div class="text-muted" style="font-size:0.78rem;">
                                    Tarikh Pengesahan: <strong class="text-dark">{{ $tutup->tarikh_disahkan?->format('d/m/Y g:i A') ?? '-' }}</strong>
                                </div>
                                @if($tutup->catatan_pengerusi)
                                    <div class="mt-2 pt-2 border-top border-success-subtle text-dark fst-italic" style="font-size:0.78rem;">
                                        "{{ $tutup->catatan_pengerusi }}"
                                    </div>
                                @endif
                            </div>

                            <div class="d-grid gap-2">
                                <a href="{{ route('surau.kewangan_v2.aliran.pdf', $bulan) }}" target="_blank" class="btn btn-dark btn-sm fw-bold py-2">
                                    <i class="fa-solid fa-file-pdf text-danger me-1"></i> Cetak PDF Aliran Rasmi
                                </a>
                                <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-light border btn-sm fw-semibold py-2">
                                    Kembali ke Senarai Pengesahan
                                </a>
                            </div>
                        @else
                            {{-- Ringkasan Semakan Automatik --}}
                            <div class="mb-3">
                                <div class="exec-check-row">
                                    <span class="text-muted">Perdamaian Bank</span>
                                    @if(!$adakahAkaunBankAktif)
                                        <span class="fw-semibold text-dark">Mod Tunai</span>
                                    @elseif($bankSeimbang)
                                        <span class="fw-bold text-success"><i class="fa-solid fa-check me-1"></i>Seimbang</span>
                                    @elseif($bankAdaVarians)
                                        <span class="fw-bold text-danger">Varians RM {{ number_format($bezaBank, 2) }}</span>
                                    @else
                                        <span class="fw-semibold text-warning-emphasis">Tiada Penyata</span>
                                    @endif
                                </div>
                                <div class="exec-check-row">
                                    <span class="text-muted">Transaksi &amp; Resit</span>
                                    <span class="fw-semibold text-dark">{{ $transaksiList->count() }} rekod ({{ $bilResit }} resit)</span>
                                </div>
                                <div class="exec-check-row">
                                    <span class="text-muted">Turutan Bulan</span>
                                    @if(empty($sekatanTurutan))
                                        <span class="fw-bold text-success"><i class="fa-solid fa-check me-1"></i>Teratur</span>
                                    @else
                                        <span class="fw-semibold text-warning-emphasis">Menunggu Bulan Lalu</span>
                                    @endif
                                </div>
                            </div>

                            <form action="{{ route('pengerusi.aliran_v2.sahkan', $bulan) }}" method="POST" id="formSahkanAliran">
                                @csrf
                                <div class="mb-3">
                                    <label for="catatanPengesahan" class="exec-label d-block mb-1">
                                        Catatan Pengesahan <span class="fw-normal text-lowercase">(pilihan)</span>
                                    </label>
                                    <textarea name="catatan"
                                              id="catatanPengesahan"
                                              rows="2"
                                              class="form-control form-control-sm"
                                              placeholder="Cth: Disemak dan didapati teratur."></textarea>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="button"
                                            class="btn {{ empty($sekatanTurutan) ? 'btn-success' : 'btn-secondary opacity-75' }} fw-bold py-2.5 rounded-3"
                                            id="btnSahkanAliran"
                                            data-bulan="{{ $namaBulanTahun }}"
                                            {{ !empty($sekatanTurutan) ? 'disabled' : '' }}>
                                        <i class="fa-solid {{ empty($sekatanTurutan) ? 'fa-circle-check' : 'fa-lock' }} me-1"></i>
                                        Sahkan Laporan Aliran Tunai
                                    </button>

                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm fw-semibold py-2 rounded-3"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalKuiri">
                                        <i class="fa-solid fa-rotate-left me-1"></i>
                                        Kemukakan Kuiri ke Bendahari
                                    </button>
                                </div>
                            </form>

                            <div class="text-muted text-center mt-2.5" style="font-size:0.72rem;">
                                Notifikasi keputusan akan dihantar ke e-mel Bendahari secara automatik.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- KAD 2: PECAHAN BAKI TUNAI & BANK --}}
                <div class="exec-card p-3 p-md-4">
                    <div class="exec-label mb-2">Pecahan Baki Akhir ({{ $namaBulanTahun }})</div>
                    <div class="exec-kv-row">
                        <span class="text-muted">Tunai di Tangan</span>
                        <strong class="exec-num text-dark">RM {{ number_format($bakiTunaiSemasa, 2) }}</strong>
                    </div>
                    <div class="exec-kv-row">
                        <span class="text-muted">Baki Akaun Bank</span>
                        <strong class="exec-num text-dark">RM {{ number_format($bakiBankBukuSemasa, 2) }}</strong>
                    </div>
                    <div class="exec-kv-row pt-2">
                        <span class="fw-bold text-dark">Jumlah Baki Buku</span>
                        <strong class="exec-num text-primary fs-6">RM {{ number_format($tutup->baki_akhir_buku, 2) }}</strong>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>

{{-- MODAL KUIRI --}}
@include('layouts.partials.modal-kuiri-kewangan', [
    'modalId' => 'modalKuiri',
    'title' => 'Kemukakan Kuiri / Catatan Pembetulan',
    'action' => route('pengerusi.aliran_v2.kuiri', $bulan),
    'description' => 'Sila nyatakan butiran pembetulan atau dokumen sokongan yang perlu dilengkapkan semula oleh Bendahari Surau bagi laporan aliran tunai bulan <strong>' . e($namaBulanTahun) . '</strong>.',
    'placeholder' => 'Cth: Sila semak semula perbezaan baki penyata bank dan kaedah bayaran transaksi...',
    'submitLabel' => 'Hantar Kuiri ke Bendahari',
])

{{-- SWEETALERT2 CDN & SCRIPT --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnSahkan = document.getElementById('btnSahkanAliran');
    if (btnSahkan) {
        btnSahkan.addEventListener('click', function () {
            const form = document.getElementById('formSahkanAliran');
            const bln = this.dataset.bulan || '';
            Swal.fire({
                title: 'Pengesahan Aliran Tunai?',
                html: `Adakah anda selaku Pengerusi Surau mengesahkan Laporan Aliran Tunai bagi bulan <strong>${bln}</strong> ini?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#15803d',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fa-solid fa-check-circle me-1"></i> Ya, Sahkan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    }

    // Penapis pantas jenis transaksi (Semua / Masuk / Keluar)
    const btnsTapis = document.querySelectorAll('.btn-tapis-tx');
    const rowsTx = document.querySelectorAll('.tx-row');
    btnsTapis.forEach(btn => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.filter;
            btnsTapis.forEach(b => {
                const aktif = b === btn;
                b.classList.toggle('btn-dark', aktif);
                b.classList.toggle('btn-outline-secondary', !aktif);
            });
            rowsTx.forEach(tr => {
                tr.classList.toggle('d-none', filter !== 'SEMUA' && tr.dataset.jenis !== filter);
            });
        });
    });
});
</script>

@if(session('success'))
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berjaya!',
        text: {!! json_encode(session('success')) !!},
        timer: 3500,
        confirmButtonColor: '#15803d'
    });
</script>
@endif
@if(session('error'))
<script>
    Swal.fire({
        icon: 'error',
        title: 'Ralat!',
        text: {!! json_encode(session('error')) !!},
        confirmButtonColor: '#dc2626'
    });
</script>
@endif
@endsection
