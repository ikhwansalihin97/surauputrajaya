@extends('layouts.app')

@push('styles')
<style>
    .kew-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
    }

    .kew-step-tile {
        background-color: #f8fafc;
        border: 1.5px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.8rem 0.9rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.55rem;
        transition: all 0.16s ease;
    }

    .kew-step-tile.is-active {
        background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
        border-color: #2563eb;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
    }

    .kew-step-tile.is-done {
        background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
        border-color: #86efac;
    }

    .kew-step-num {
        width: 24px;
        height: 24px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.74rem;
        font-weight: 800;
        flex-shrink: 0;
    }
</style>
@endpush

@php
    $namaBulanMs = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
        5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember',
    ];

    $tahunNow = (int) date('Y');
    $tahunSemasaInt = (int) $tahunSemasa;
    $tarikhHariIni = date('Y-m-d');
    $tarikhDipilihFormatted = \Carbon\Carbon::parse($tarikhDipilih)->locale('ms')->translatedFormat('l, d F Y');
    $bulanDipilihCarbon = \Carbon\Carbon::createFromFormat('Y-m', $bulanDipilih);
    $bulanDipilihLabel = $bulanDipilihCarbon->locale('ms')->translatedFormat('F Y');
    $bulanDipilihPendek = $bulanDipilihCarbon->locale('ms')->translatedFormat('M Y');
    $namaBulanMulaPenuh = \Carbon\Carbon::createFromFormat('Y-m', $kodBulanMula)->locale('ms')->translatedFormat('F Y');

    // Kira status pintar 4 langkah bagi membantu Bendahari tahu tindakan seterusnya
    $step1Done = $isBakiAwalDitetapkan || $isBakiAwalTerkunci || $tahunanTransaksi->isNotEmpty();
    $step2Done = !$isBulanSebelumMula && ($bulananTransaksi->isNotEmpty() || in_array($tutupBulan->status, ['MENUNGGU', 'DISAHKAN'], true));
    $adaPenyataBulanIni = !$adakahAkaunBankAktif || !empty($tutupBulan->fail_penyata_bank_path);
    $step3Done = !$isBulanSebelumMula && in_array($tutupBulan->status, ['MENUNGGU', 'DISAHKAN'], true);
    $step4Done = $penyataTahunan && $penyataTahunan->status_keseluruhan !== 'DRAF';

    if ($isBulanSebelumMula && $viewAktif === 'bulanan') {
        $langkahAktif = 0;
    } elseif (!$step1Done) {
        $langkahAktif = 1;
    } elseif (!$step2Done) {
        $langkahAktif = 2;
    } elseif (!$step3Done) {
        $langkahAktif = 3;
    } elseif (!$step4Done) {
        $langkahAktif = 4;
    } else {
        $langkahAktif = 5;
    }
@endphp

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">
    @include('surau._pemilih')

    {{-- ── 1. HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-wallet me-1"></i> MODUL KEWANGAN SURAU
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    {{ $sesi ? 'SESI ' . $sesi->label : 'TIADA SESI AKTIF' }}
                </span>
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold font-monospace" style="font-size: 0.72rem;">
                    BAKI BUKU: RM {{ number_format($bakiAkhirBuku, 2) }}
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
            </div>
            <div class="text-white-50 mt-1" style="font-size: 0.78rem;">
                Akaun Bank: <strong class="text-white">{{ $surau->nama_bank ?: 'Belum Direkod' }}</strong>@if($surau->no_akaun_bank) <span class="font-monospace text-white">({{ $surau->no_akaun_bank }})</span>@endif
                &nbsp;&bull;&nbsp; Baki Buku Tunai Semasa: <strong class="text-white font-monospace">RM {{ number_format($bakiAkhirBuku, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & AKAUN BANK SURAU ── --}}
    <div class="page-action-bar mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2 small">
            <i class="fa-solid fa-building-columns text-primary"></i>
            <span class="fw-semibold text-dark">Akaun Bank Surau:</span>
            @if(filled($surau->nama_bank) && filled($surau->no_akaun_bank))
                <span class="text-secondary">{{ $surau->nama_bank }} &bull; <strong class="font-monospace text-dark">{{ $surau->no_akaun_bank }}</strong></span>
                @if($surau->tarikh_pembukaan_akaun)
                    <span class="text-muted d-none d-md-inline">(Dibuka: {{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('j M Y') }})</span>
                @endif
            @else
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Belum Diisi</span>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button"
                    class="btn {{ blank($surau->nama_bank) || blank($surau->no_akaun_bank) ? 'btn-warning text-dark fw-bold' : 'btn-outline-primary fw-semibold' }} btn-sm px-3 py-1.5"
                    data-bs-toggle="modal"
                    data-bs-target="#modalAkaunBank"
                    title="Kemaskini Maklumat Akaun Bank Surau">
                <i class="fa-solid fa-building-columns me-1"></i>
                {{ blank($surau->nama_bank) || blank($surau->no_akaun_bank) ? 'Lengkapkan Akaun Bank' : 'Kemaskini Akaun Bank' }}
            </button>
        </div>
    </div>

    {{-- ── NOTIFIKASI ── --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(blank($surau->nama_bank) || blank($surau->no_akaun_bank))
        <div class="alert alert-warning border-0 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3" role="alert">
            <div class="small">
                <i class="fa-solid fa-building-columns me-2"></i>
                <strong>Maklumat Akaun Bank Surau Belum Direkodkan:</strong> Sila lengkapkan nama bank, nombor akaun, dan alamat cawangan selepas akaun bank dibuka melalui AGM Bil. 1.
            </div>
            <button type="button" class="btn btn-sm btn-warning fw-bold text-dark text-nowrap" data-bs-toggle="modal" data-bs-target="#modalAkaunBank">
                <i class="fa-solid fa-pen-to-square me-1"></i> Kemaskini Akaun Bank
            </button>
        </div>
    @endif

    {{-- ── BAR PANDUAN 4 LANGKAH PINTAR BENDAHARI ── --}}
    <div class="kew-corp-card p-3 mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">
                    <i class="fa-solid fa-compass me-1"></i> PANDUAN ALIRAN KERJA BENDAHARI ({{ $tahunSemasa }})
                </span>
                <span class="small text-muted d-none d-md-inline">
                    Ikuti 4 langkah mudah ini mengikut turutan untuk melengkapkan akaun bulanan &amp; penyata tahunan.
                </span>
            </div>
            <span class="badge bg-light text-dark border small">
                Bulan Mula Operasi: <strong class="text-primary">{{ $namaBulanMulaPenuh }}</strong>
            </span>
        </div>

        <div class="row g-2">
            {{-- LANGKAH 1: BAKI AWAL & BULAN MULA --}}
            <div class="col-md-6 col-xl-3">
                <div class="kew-step-tile {{ $langkahAktif === 1 ? 'is-active' : ($step1Done ? 'is-done' : '') }}">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="kew-step-num {{ $step1Done ? 'bg-success text-white' : ($langkahAktif === 1 ? 'bg-primary text-white' : 'bg-secondary-subtle text-secondary') }}">
                                    @if($step1Done)<i class="fa-solid fa-check"></i>@else 1 @endif
                                </span>
                                <span class="fw-bold small text-dark">Baki Awal &amp; Bulan Mula</span>
                            </div>
                            @if($langkahAktif === 1)
                                <span class="badge bg-primary" style="font-size:0.65rem;">Mula Di Sini</span>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size:0.74rem;">
                            @if($step1Done)
                                Mula <strong>{{ $namaBulanMulaPenuh }}</strong> &bull; RM {{ number_format($tetapanTahun->jumlah_baki_awal, 2) }}
                            @else
                                Masukkan baki bawa ke hadapan (tunai &amp; bank) sebelum merekod transaksi.
                            @endif
                        </div>
                    </div>
                    @if(!$isBakiAwalTerkunci)
                        <button type="button"
                                class="btn btn-sm {{ $langkahAktif === 1 ? 'btn-primary fw-bold' : 'btn-outline-secondary fw-semibold' }} w-100 py-1"
                                style="font-size:0.75rem;"
                                data-bs-toggle="modal"
                                data-bs-target="#modalTetapanAwal">
                            <i class="fa-solid fa-sliders me-1"></i>
                            {{ $step1Done ? 'Ubah Baki Awal' : 'Tetapkan Baki Awal' }}
                        </button>
                    @else
                        <div class="text-success fw-semibold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-lock me-1"></i>Baki awal dikunci (akaun aktif)
                        </div>
                    @endif
                </div>
            </div>

            {{-- LANGKAH 2: REKOD TRANSAKSI --}}
            <div class="col-md-6 col-xl-3">
                <div class="kew-step-tile {{ $langkahAktif === 2 ? 'is-active' : ($step2Done ? 'is-done' : '') }}">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="kew-step-num {{ $step2Done ? 'bg-success text-white' : ($langkahAktif === 2 ? 'bg-primary text-white' : 'bg-secondary-subtle text-secondary') }}">
                                    @if($step2Done)<i class="fa-solid fa-check"></i>@else 2 @endif
                                </span>
                                <span class="fw-bold small text-dark">Rekod Transaksi</span>
                            </div>
                            @if($langkahAktif === 2)
                                <span class="badge bg-primary" style="font-size:0.65rem;">Seterusnya</span>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size:0.74rem;">
                            @if($isBulanSebelumMula)
                                Bulan dipilih sebelum mula operasi ({{ $namaBulanMulaPenuh }}).
                            @elseif($bulananTransaksi->isNotEmpty())
                                <strong>{{ $bulananTransaksi->count() }} transaksi</strong> direkod bagi {{ $bulanDipilihPendek }}.
                            @else
                                Rekod kutipan masuk &amp; perbelanjaan bagi <strong>{{ $bulanDipilihPendek }}</strong>.
                            @endif
                        </div>
                    </div>
                    @if($isBulanSebelumMula)
                        <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $kodBulanMula]) }}"
                           class="btn btn-sm btn-primary fw-bold w-100 py-1" style="font-size:0.75rem;">
                            <i class="fa-solid fa-arrow-right me-1"></i> Ke {{ $namaBulanMulaPenuh }}
                        </a>
                    @elseif($tutupBulan->status !== 'DISAHKAN')
                        <button type="button"
                                class="btn btn-sm {{ $langkahAktif === 2 ? 'btn-primary fw-bold' : 'btn-outline-primary fw-semibold' }} w-100 py-1"
                                style="font-size:0.75rem;"
                                data-bs-toggle="modal"
                                data-bs-target="#modalTambahTransaksi">
                            <i class="fa-solid fa-plus-circle me-1"></i> Tambah Transaksi
                        </button>
                    @else
                        <div class="text-success fw-semibold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-circle-check me-1"></i>Bulan {{ $bulanDipilihPendek }} telah disahkan
                        </div>
                    @endif
                </div>
            </div>

            {{-- LANGKAH 3: PENYATA BANK & TUTUP BULAN --}}
            <div class="col-md-6 col-xl-3">
                <div class="kew-step-tile {{ $langkahAktif === 3 ? 'is-active' : ($step3Done ? 'is-done' : '') }}">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="kew-step-num {{ $step3Done ? 'bg-success text-white' : ($langkahAktif === 3 ? 'bg-primary text-white' : 'bg-secondary-subtle text-secondary') }}">
                                    @if($step3Done)<i class="fa-solid fa-check"></i>@else 3 @endif
                                </span>
                                <span class="fw-bold small text-dark">Penyata Bank &amp; Tutup</span>
                            </div>
                            @if($langkahAktif === 3)
                                <span class="badge bg-primary" style="font-size:0.65rem;">Seterusnya</span>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size:0.74rem;">
                            @if($isBulanSebelumMula)
                                Tidak diperlukan bagi bulan sebelum mula.
                            @elseif($tutupBulan->status === 'DISAHKAN')
                                Aliran tunai {{ $bulanDipilihPendek }} disahkan Pengerusi.
                            @elseif($tutupBulan->status === 'MENUNGGU')
                                Menunggu pengesahan Pengerusi Surau.
                            @elseif(!$adaPenyataBulanIni)
                                Muat naik PDF Penyata Bank {{ $bulanDipilihPendek }} sebelum tutup bulan.
                            @else
                                Penyata bank siap — sedia tutup &amp; hantar ke Pengerusi.
                            @endif
                        </div>
                    </div>
                    @if(!$isBulanSebelumMula && in_array($tutupBulan->status, ['DRAF', 'KUIRI'], true))
                        @if(!$adaPenyataBulanIni)
                            <button type="button"
                                    class="btn btn-sm {{ $langkahAktif === 3 ? 'btn-primary fw-bold' : 'btn-outline-primary fw-semibold' }} w-100 py-1"
                                    style="font-size:0.75rem;"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalPenyataBank">
                                <i class="fa-solid fa-upload me-1"></i> Muat Naik Penyata Bank
                            </button>
                        @elseif($viewAktif === 'bulanan')
                            <a href="#kadPengesahanBulanan"
                               class="btn btn-sm {{ $langkahAktif === 3 ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark fw-semibold' }} w-100 py-1"
                               style="font-size:0.75rem;">
                                <i class="fa-solid fa-paper-plane me-1"></i> Tutup &amp; Hantar ke Pengerusi
                            </a>
                        @else
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bulanDipilih]) }}"
                               class="btn btn-sm btn-outline-primary fw-semibold w-100 py-1" style="font-size:0.75rem;">
                                <i class="fa-regular fa-calendar me-1"></i> Buka Bulan {{ $bulanDipilihPendek }}
                            </a>
                        @endif
                    @elseif($tutupBulan->status === 'MENUNGGU')
                        <div class="text-warning-emphasis fw-semibold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-hourglass-half me-1"></i>Menunggu semakan Pengerusi
                        </div>
                    @elseif($tutupBulan->status === 'DISAHKAN')
                        <div class="text-success fw-semibold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-stamp me-1"></i>Disahkan Pengerusi
                        </div>
                    @endif
                </div>
            </div>

            {{-- LANGKAH 4: PENYATA TAHUNAN & AUDIT AGM --}}
            <div class="col-md-6 col-xl-3">
                <div class="kew-step-tile {{ $langkahAktif === 4 ? 'is-active' : ($step4Done ? 'is-done' : '') }}">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="kew-step-num {{ $step4Done ? 'bg-success text-white' : ($langkahAktif === 4 ? 'bg-primary text-white' : 'bg-secondary-subtle text-secondary') }}">
                                    @if($step4Done)<i class="fa-solid fa-check"></i>@else 4 @endif
                                </span>
                                <span class="fw-bold small text-dark">Penyata Tahunan &amp; Audit</span>
                            </div>
                            <span class="badge {{ $semuaBulanDisahkan ? 'bg-success' : 'bg-light text-dark border' }}" style="font-size:0.65rem;">
                                {{ $jumlahBulanDisahkan }}/{{ $jumlahBulanAktif }} Bln
                            </span>
                        </div>
                        <div class="text-muted" style="font-size:0.74rem;">
                            @if($penyataTahunan->sudahLengkapDiaudit())
                                Lengkap diaudit Pengerusi &amp; 2 Pemeriksa. Sedia AGM!
                            @elseif($step4Done)
                                Penyata {{ $tahunSemasa }} telah dihantar untuk semakan &amp; audit.
                            @elseif($semuaBulanDisahkan)
                                Semua bulan aktif selesai! Sedia hantar untuk audit tahunan.
                            @else
                                Lengkapkan &amp; sahkan {{ $jumlahBulanAktif }} bulan aktif dahulu sebelum hantar audit.
                            @endif
                        </div>
                    </div>
                    @if($viewAktif !== 'tahunan')
                        <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunSemasa]) }}"
                           class="btn btn-sm {{ ($semuaBulanDisahkan && !$step4Done) ? 'btn-success fw-bold' : 'btn-outline-secondary fw-semibold' }} w-100 py-1"
                           style="font-size:0.75rem;">
                            <i class="fa-solid fa-chart-line me-1"></i>
                            {{ ($semuaBulanDisahkan && !$step4Done) ? 'Hantar Penyata Tahunan' : 'Lihat Ringkasan Tahunan' }}
                        </a>
                    @elseif($penyataTahunan->sudahLengkapDiaudit())
                        <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunSemasa]) }}" target="_blank"
                           class="btn btn-sm btn-success fw-bold w-100 py-1" style="font-size:0.75rem;">
                            <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF Tahunan
                        </a>
                    @else
                        <div class="text-muted fw-semibold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-arrow-down me-1"></i>Urus pada kad Audit di bawah
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── NOTIS PINTAR BAGI BULAN SEBELUM MULA OPERASI ── --}}
    @if($viewAktif === 'bulanan' && $isBulanSebelumMula)
        <div class="alert border-0 shadow-sm rounded-3 mb-3 p-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3"
             style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%); border-left: 4px solid #d97706 !important;">
            <div class="small">
                <div class="fw-bold text-warning-emphasis mb-1">
                    <i class="fa-solid fa-calendar-xmark me-1"></i>
                    Bulan {{ $bulanDipilihLabel }} Berada Sebelum Bulan Mula Operasi ({{ $namaBulanMulaPenuh }})
                </div>
                <div class="text-dark">
                    Anda <strong>tidak perlu</strong> merekod transaksi atau menutup akaun bagi bulan ini. Teruskan pada bulan aktif <strong>{{ $namaBulanMulaPenuh }}</strong>, atau tukar Bulan Mula jika surau ingin merekod dari awal tahun.
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $kodBulanMula]) }}"
                   class="btn btn-sm btn-primary fw-bold text-nowrap">
                    <i class="fa-solid fa-arrow-right me-1"></i> Pergi ke {{ $namaBulanMulaPenuh }}
                </a>
                @if(!$isBakiAwalTerkunci)
                    <button type="button" class="btn btn-sm btn-outline-dark fw-semibold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalTetapanAwal">
                        <i class="fa-solid fa-sliders me-1"></i> Tukar Bulan Mula
                    </button>
                @endif
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- VIEW 1: HARIAN                                                        --}}
    {{-- ===================================================================== --}}
    @if($viewAktif === 'harian')
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Kutipan Masuk ({{ \Carbon\Carbon::parse($tarikhDipilih)->format('d/m') }})</div>
                            <h4 class="fw-bold text-success mb-0 mt-1">+ RM {{ number_format($harianPendapatan, 2) }}</h4>
                        </div>
                        <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fa-solid fa-arrow-down"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Bayaran Keluar ({{ \Carbon\Carbon::parse($tarikhDipilih)->format('d/m') }})</div>
                            <h4 class="fw-bold text-danger mb-0 mt-1">- RM {{ number_format($harianPerbelanjaan, 2) }}</h4>
                        </div>
                        <div class="rounded-3 bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fa-solid fa-arrow-up"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Imbangan Bersih Hari Ini</div>
                            <h4 class="fw-bold {{ $harianBaki >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                                RM {{ number_format($harianBaki, 2) }}
                            </h4>
                        </div>
                        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── BAR SEBARIS: JENIS PAPARAN TAB (KIRI) + BUTANG TINDAKAN BENDAHARI (KANAN) ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
            <div class="card-body p-2.5 px-3 d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-2">
                {{-- Kiri: Jenis Paparan & Penapis Tarikh/Bulan --}}
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <ul class="nav nav-pills gap-1 m-0">
                        <li class="nav-item">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bulanDipilih]) }}"
                               class="nav-link py-1.5 px-3 fw-semibold small {{ $viewAktif === 'bulanan' ? 'active shadow-sm' : 'text-secondary' }}">
                                <i class="fa-regular fa-calendar me-1"></i> Bulanan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunSemasa]) }}"
                               class="nav-link py-1.5 px-3 fw-semibold small {{ $viewAktif === 'tahunan' ? 'active shadow-sm' : 'text-secondary' }}">
                                <i class="fa-solid fa-chart-line me-1"></i> Tahunan
                            </a>
                        </li>
                    </ul>

                    @if($viewAktif === 'harian')
                        <form action="{{ route('surau.kewangan_v2.index') }}" method="GET" class="d-flex align-items-center gap-1 m-0">
                            <input type="hidden" name="view" value="harian">
                            <input type="date"
                                   name="tarikh"
                                   class="form-control form-control-sm"
                                   value="{{ $tarikhDipilih }}"
                                   max="{{ $tarikhHariIni }}"
                                   onchange="this.form.submit()">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'harian', 'tarikh' => $tarikhHariIni]) }}"
                               class="btn btn-sm btn-outline-secondary text-nowrap">
                                Hari Ini
                            </a>
                        </form>
                    @elseif($viewAktif === 'bulanan')
                        <form action="{{ route('surau.kewangan_v2.index') }}" method="GET" class="d-flex align-items-center gap-1 m-0">
                            <input type="hidden" name="view" value="bulanan">
                            <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 215px;">
                                @foreach($bulanMatriks as $bmOpt)
                                    @php
                                        $labelStatusOpt = match ($bmOpt['status']) {
                                            'DISAHKAN' => 'Disahkan',
                                            'MENUNGGU' => 'Menunggu',
                                            'KUIRI' => 'Kuiri',
                                            'TIDAK_BERKENAAN' => 'Sebelum Mula',
                                            default => 'Draf',
                                        };
                                    @endphp
                                    <option value="{{ $bmOpt['kod'] }}" {{ $bulanDipilih === $bmOpt['kod'] ? 'selected' : '' }}>
                                        {{ $bmOpt['nama'] }} {{ $tahunSemasaInt }} [{{ $labelStatusOpt }}]
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @elseif($viewAktif === 'tahunan')
                        <span class="badge bg-light text-dark border py-1.5 px-2.5">
                            Tahun {{ $tahunSemasa }}
                        </span>
                    @endif
                </div>

                {{-- Kanan: Semua Butang Tindakan Bendahari Sebaris --}}
                <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <button type="button"
                            class="btn btn-primary btn-sm px-2.5 py-1.5 fw-bold shadow-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#modalTambahTransaksi">
                        <i class="fa-solid fa-plus-circle me-1"></i> Tambah Transaksi
                    </button>

                    <button type="button"
                            class="btn btn-outline-dark btn-sm px-2.5 py-1.5 fw-semibold"
                            data-bs-toggle="modal"
                            data-bs-target="#modalTetapanAwal"
                            title="Tetapan Baki Pembukaan ({{ $tetapanTahun->labelTarikhPembukaan() }})">
                        <i class="fa-solid fa-sliders me-1"></i> Baki Awal
                    </button>

                    @if($adakahAkaunBankAktif && !$isBulanSebelumMula)
                        <button type="button"
                                class="btn btn-outline-primary btn-sm px-2.5 py-1.5 fw-semibold"
                                data-bs-toggle="modal"
                                data-bs-target="#modalPenyataBank">
                            <i class="fa-solid fa-building-columns me-1"></i> Penyata Bank
                        </button>
                    @endif

                    @if($viewAktif === 'bulanan')
                        @if($tutupBulan?->status === 'DISAHKAN')
                            <a href="{{ route('surau.kewangan_v2.aliran.pdf', $bulanDipilih) }}"
                               target="_blank"
                               class="btn btn-outline-danger btn-sm px-2.5 py-1.5 fw-semibold">
                                <i class="fa-solid fa-file-pdf me-1"></i> PDF Bulanan
                            </a>
                        @else
                            <button type="button"
                                    class="btn btn-outline-secondary btn-sm px-2.5 py-1.5 fw-semibold opacity-75"
                                    disabled
                                    title="PDF Bulanan hanya boleh dicetak selepas dihantar dan disahkan oleh Pengerusi">
                                <i class="fa-solid fa-lock me-1"></i> PDF Bulanan
                            </button>
                        @endif
                    @endif

                    @if($penyataTahunan && $penyataTahunan->sudahLengkapDiaudit())
                        <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunSemasa]) }}"
                           target="_blank"
                           class="btn btn-outline-secondary btn-sm px-2.5 py-1.5 fw-semibold">
                            <i class="fa-solid fa-file-pdf text-danger me-1"></i> PDF Tahunan
                        </a>
                    @else
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm px-2.5 py-1.5 fw-semibold opacity-75"
                                disabled
                                title="PDF Tahunan hanya boleh dicetak selepas disahkan Pengerusi dan diperakukan Pemeriksa Kira-Kira 1 &amp; 2">
                            <i class="fa-solid fa-lock me-1"></i> PDF Tahunan
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold mb-0 text-dark">Rekod Transaksi — {{ $tarikhDipilihFormatted }}</h6>
                @if($isHarianTerkunci)
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-lock me-1"></i>Bulan Dikunci</span>
                @else
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="fa-solid fa-lock-open me-1"></i>Sedia untuk Rekod</span>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th class="ps-3" style="width: 45px;">#</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th>Kaedah</th>
                            <th>No. Resit</th>
                            <th class="text-end">Jumlah (RM)</th>
                            <th class="text-center pe-3" style="width: 175px;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($harianTransaksi as $index => $t)
                            @php
                                $isMasuk = $t->jenis === 'PENDAPATAN';
                                $isPindahan = $t->jenis === 'PINDAHAN';
                            @endphp
                            <tr>
                                <td class="ps-3 text-muted">{{ $index + 1 }}</td>
                                <td>
                                    @if($isPindahan)
                                        <span class="badge bg-info-subtle text-info-emphasis">Pindahan</span>
                                    @else
                                        <span class="badge {{ $isMasuk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                            {{ $isMasuk ? 'Masuk' : 'Keluar' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $t->kategori }}</td>
                                <td>
                                    <div>{{ $t->keterangan }}</div>
                                    @if($t->fail_resit_path)
                                        <a href="{{ asset('storage/' . $t->fail_resit_path) }}" target="_blank" class="small text-decoration-none">
                                            <i class="fa-solid fa-paperclip me-1"></i>Lampiran Resit
                                        </a>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $t->kaedah_bayaran }}</span></td>
                                <td class="text-muted">{{ $t->no_resit_baucar ?: '-' }}</td>
                                <td class="text-end fw-bold {{ $isPindahan ? 'text-info-emphasis' : ($isMasuk ? 'text-success' : 'text-danger') }}">
                                    {{ $isPindahan ? '⇄' : ($isMasuk ? '+' : '-') }} {{ number_format($t->jumlah, 2) }}
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    @if(!$isHarianTerkunci)
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0.5 px-2 btn-edit-transaksi text-nowrap"
                                                    title="Kemaskini Transaksi"
                                                    data-id="{{ $t->id }}"
                                                    data-tarikh="{{ $t->tarikh->format('Y-m-d') }}"
                                                    data-jenis="{{ $t->jenis }}"
                                                    data-kategori="{{ $t->kategori }}"
                                                    data-kaedah="{{ $t->kaedah_bayaran }}"
                                                    data-jumlah="{{ $t->jumlah }}"
                                                    data-keterangan="{{ $t->keterangan }}"
                                                    data-no-resit="{{ $t->no_resit_baucar }}"
                                                    data-lampiran-url="{{ $t->fail_resit_path ? asset('storage/' . $t->fail_resit_path) : '' }}">
                                                <i class="fa-solid fa-pen-to-square me-1"></i>Kemaskini
                                            </button>
                                            <form action="{{ route('surau.kewangan_v2.transaksi.destroy', $t) }}" method="POST" class="d-inline form-padam-transaksi m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm btn-outline-danger py-0.5 px-2 btn-sah-padam text-nowrap" title="Padam Transaksi" data-keterangan="{{ $t->keterangan }}" data-jumlah="{{ number_format($t->jumlah, 2) }}">
                                                    <i class="fa-solid fa-trash-can me-1"></i>Padam
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="badge bg-light text-muted border" title="Akaun bulan ini telah disahkan oleh Pengerusi Surau">
                                            <i class="fa-solid fa-lock me-1"></i>Disahkan
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                                    Tiada transaksi direkodkan pada tarikh ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- VIEW 2: BULANAN                                                       --}}
    {{-- ===================================================================== --}}
    @if($viewAktif === 'bulanan')
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small fw-semibold">Baki Awal (B/F)</span>
                            <span class="badge bg-warning-subtle text-warning-emphasis">1 {{ $bulanDipilihPendek }}</span>
                        </div>
                        <h4 class="fw-bold mb-0 text-dark">RM {{ number_format($bakiBawaKeHadapan, 2) }}</h4>
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">
                            Tunai: {{ number_format($bfTunaiBulan, 2) }} &bull; Bank: {{ number_format($bfBankBulan, 2) }}
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small fw-semibold">Jumlah Masuk</span>
                            <i class="fa-solid fa-arrow-down text-success small"></i>
                        </div>
                        <h4 class="fw-bold mb-0 text-success">+ RM {{ number_format($bulananPendapatan, 2) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small fw-semibold">Jumlah Keluar</span>
                            <i class="fa-solid fa-arrow-up text-danger small"></i>
                        </div>
                        <h4 class="fw-bold mb-0 text-danger">- RM {{ number_format($bulananPerbelanjaan, 2) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100 bg-primary text-white">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold opacity-75">Baki Akhir Buku</span>
                            <span class="badge bg-white bg-opacity-25 text-white">Tunai + Bank</span>
                        </div>
                        <h4 class="fw-bold mb-0">RM {{ number_format($bakiAkhirBuku, 2) }}</h4>
                        <small class="d-block mt-1 opacity-75" style="font-size: 11px;">
                            Tunai: {{ number_format($bakiTunaiBulan, 2) }} &bull; Bank: {{ number_format($bakiBankBulan, 2) }}
                        </small>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── BAR SEBARIS: JENIS PAPARAN TAB (KIRI) + BUTANG TINDAKAN BENDAHARI (KANAN) ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
            <div class="card-body p-2.5 px-3 d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-2">
                {{-- Kiri: Jenis Paparan & Penapis Tarikh/Bulan --}}
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <ul class="nav nav-pills gap-1 m-0">
                        <li class="nav-item">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bulanDipilih]) }}"
                               class="nav-link py-1.5 px-3 fw-semibold small {{ $viewAktif === 'bulanan' ? 'active shadow-sm' : 'text-secondary' }}">
                                <i class="fa-regular fa-calendar me-1"></i> Bulanan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunSemasa]) }}"
                               class="nav-link py-1.5 px-3 fw-semibold small {{ $viewAktif === 'tahunan' ? 'active shadow-sm' : 'text-secondary' }}">
                                <i class="fa-solid fa-chart-line me-1"></i> Tahunan
                            </a>
                        </li>
                    </ul>

                    @if($viewAktif === 'harian')
                        <form action="{{ route('surau.kewangan_v2.index') }}" method="GET" class="d-flex align-items-center gap-1 m-0">
                            <input type="hidden" name="view" value="harian">
                            <input type="date"
                                   name="tarikh"
                                   class="form-control form-control-sm"
                                   value="{{ $tarikhDipilih }}"
                                   max="{{ $tarikhHariIni }}"
                                   onchange="this.form.submit()">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'harian', 'tarikh' => $tarikhHariIni]) }}"
                               class="btn btn-sm btn-outline-secondary text-nowrap">
                                Hari Ini
                            </a>
                        </form>
                    @elseif($viewAktif === 'bulanan')
                        <form action="{{ route('surau.kewangan_v2.index') }}" method="GET" class="d-flex align-items-center gap-1 m-0">
                            <input type="hidden" name="view" value="bulanan">
                            <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 215px;">
                                @foreach($bulanMatriks as $bmOpt)
                                    @php
                                        $labelStatusOpt = match ($bmOpt['status']) {
                                            'DISAHKAN' => 'Disahkan',
                                            'MENUNGGU' => 'Menunggu',
                                            'KUIRI' => 'Kuiri',
                                            'TIDAK_BERKENAAN' => 'Sebelum Mula',
                                            default => 'Draf',
                                        };
                                    @endphp
                                    <option value="{{ $bmOpt['kod'] }}" {{ $bulanDipilih === $bmOpt['kod'] ? 'selected' : '' }}>
                                        {{ $bmOpt['nama'] }} {{ $tahunSemasaInt }} [{{ $labelStatusOpt }}]
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @elseif($viewAktif === 'tahunan')
                        <span class="badge bg-light text-dark border py-1.5 px-2.5">
                            Tahun {{ $tahunSemasa }}
                        </span>
                    @endif
                </div>

                {{-- Kanan: Tindakan Utama Ringkas & Teratur (Tiada Pertindihan) --}}
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($isBulanSebelumMula)
                        <button type="button"
                                class="btn btn-secondary btn-sm px-3 py-1.5 fw-bold opacity-75"
                                disabled
                                title="Bulan ini sebelum Bulan Mula Operasi ({{ $namaBulanMulaPenuh }}). Sila pergi ke bulan aktif atau tukar Bulan Mula.">
                            <i class="fa-solid fa-lock me-1"></i> Tambah Transaksi
                        </button>
                    @elseif($tutupBulan->status === 'DISAHKAN')
                        <button type="button"
                                class="btn btn-secondary btn-sm px-3 py-1.5 fw-bold opacity-75"
                                disabled
                                title="Akaun bulan ini telah disahkan oleh Pengerusi Surau">
                            <i class="fa-solid fa-lock me-1"></i> Bulan Dikunci
                        </button>
                    @else
                        <button type="button"
                                class="btn btn-primary btn-sm px-3 py-1.5 fw-bold shadow-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalTambahTransaksi">
                            <i class="fa-solid fa-plus-circle me-1"></i> Tambah Transaksi
                        </button>
                    @endif

                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm px-2.5 py-1.5 fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-sliders me-1"></i> Tetapan
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                            <li>
                                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalTetapanAwal">
                                    <i class="fa-solid fa-wallet me-2 text-primary"></i>Baki Awal &amp; Bulan Mula ({{ $tetapanTahun->labelTarikhPembukaan() }})
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalAkaunBank">
                                    <i class="fa-solid fa-building-columns me-2 text-primary"></i>Maklumat Akaun Bank Surau
                                </button>
                            </li>
                            @if($tutupBulan?->status === 'DISAHKAN')
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger fw-semibold" href="{{ route('surau.kewangan_v2.aliran.pdf', $bulanDipilih) }}" target="_blank">
                                        <i class="fa-solid fa-file-pdf me-2"></i>Cetak PDF Bulanan ({{ $bulanDipilihPendek }})
                                    </a>
                                </li>
                            @endif
                            @if($penyataTahunan && $penyataTahunan->sudahLengkapDiaudit())
                                <li>
                                    <a class="dropdown-item text-success fw-semibold" href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunSemasa]) }}" target="_blank">
                                        <i class="fa-solid fa-file-pdf me-2"></i>Cetak PDF Tahunan ({{ $tahunSemasa }})
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        @php
            $bakiBukuBankSemasa = (float) ($tutupBulan->baki_akhir_bank ?? $bakiBankBulan);
            $adaRekodPenyataBank = $adakahAkaunBankAktif && !$isBulanSebelumMula && $tutupBulan->baki_penyata_bank !== null;
            $variansBankSemasa = $adaRekodPenyataBank
                ? round($bakiBukuBankSemasa - (float) $tutupBulan->baki_penyata_bank, 2)
                : 0.00;
            $adaVariansBank = $adaRekodPenyataBank && abs($variansBankSemasa) >= 0.01;
            $isBolehEditPenyata = !in_array($tutupBulan->status, ['DISAHKAN', 'MENUNGGU'], true);
        @endphp

        @if($adaVariansBank)
            <div class="card border-0 shadow-sm rounded-3 mb-3" style="border-left: 4px solid #dc2626 !important; background: #fff8f8;">
                <div class="card-body py-3 px-3 px-md-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="d-flex align-items-start gap-2.5">
                            <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5" style="width: 36px; height: 36px;">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h6 class="fw-bold text-danger mb-0" style="font-size: 0.92rem;">
                                        Amaran Varians Bank Dikesan:
                                        {{ $variansBankSemasa > 0 ? '+' : '-' }}RM {{ number_format(abs($variansBankSemasa), 2) }}
                                    </h6>
                                    <span class="badge bg-white text-dark border fw-normal" style="font-size: 11px;">
                                        Buku Bank: <strong>RM {{ number_format($bakiBukuBankSemasa, 2) }}</strong>
                                    </span>
                                    <span class="badge bg-white text-dark border fw-normal" style="font-size: 11px;">
                                        Penyata Bank: <strong>RM {{ number_format($tutupBulan->baki_penyata_bank, 2) }}</strong>
                                    </span>
                                </div>
                                <div class="text-secondary" style="font-size: 12.5px; line-height: 1.5;">
                                    Baki Buku Bank sistem tidak sepadan dengan Baki Penyata Bank yang dimuat naik. Sila semak dua perkara berikut sebelum menghantar kepada Pengerusi:
                                    <ul class="mb-0 mt-1 ps-3">
                                        <li>Semak <strong>Kaedah Bayaran</strong> transaksi dalam lejar di bawah (pastikan bayaran tunai direkodkan sebagai <strong>Tunai</strong>, bukan <strong>Pindahan Bank</strong>).</li>
                                        <li>Semak <strong>Baki Akhir Penyata Bank</strong> yang dimasukkan agar tepat mengikut baki penutup penyata bank bulan {{ $bulanDipilihLabel }}.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        @if($isBolehEditPenyata)
                            <div class="flex-shrink-0">
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger fw-semibold text-nowrap"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPenyataBank">
                                    <i class="fa-solid fa-pen-to-square me-1"></i> Semak Penyata Bank
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- ── SUSUN ATUR 2 PANEL KORPORAT: LEJAR TRANSAKSI (KIRI 8) + PENYATA BANK & PENGESAHAN (KANAN 4) ── --}}
        <div class="row g-3 align-items-start">
            {{-- PANEL KIRI: LEJAR TRANSAKSI BULANAN --}}
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-book-open text-primary me-2"></i>Lejar Transaksi — {{ $bulanDipilihLabel }}
                        </h6>
                        <span class="text-muted small">{{ $bulananTransaksi->count() }} transaksi</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="ps-3 text-nowrap">Tarikh</th>
                                    <th class="text-nowrap">Jenis</th>
                                    <th class="text-nowrap">Kategori</th>
                                    <th>Keterangan</th>
                                    <th class="text-nowrap">Resit</th>
                                    <th class="text-end text-nowrap">Jumlah (RM)</th>
                                    <th class="text-end text-nowrap">Baki (RM)</th>
                                    <th class="text-center text-nowrap">Status</th>
                                    <th class="text-center pe-3 text-nowrap">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $tarikhAwalBulan = $bulanDipilihCarbon->copy()->startOfMonth()->format('d/m/Y');
                                    $runningBalance = $bakiBawaKeHadapan;
                                    // Transaksi hanya terkunci apabila telah disahkan oleh Pengerusi Surau
                                    $isBulananTerkunci = ($tutupBulan->status === 'DISAHKAN');
                                    $isBulanMula = ((int) $bulanDipilihCarbon->month === (int) $bulanMula);
                                    $tahunBulanDipilih = (int) $bulanDipilihCarbon->year;
                                @endphp
                                <tr class="table-warning">
                                    <td class="ps-3 fw-semibold text-nowrap">{{ $tarikhAwalBulan }}</td>
                                    <td><span class="badge bg-warning text-dark">B/F</span></td>
                                    <td><span class="badge bg-light text-dark border">Baki Awal</span></td>
                                    <td class="fw-semibold">
                                        Baki Bawa Ke Hadapan
                                        @if($isBulanMula)
                                            <div class="text-muted fw-normal" style="font-size: 11px;">
                                                Tunai: RM {{ number_format($tetapanTahun->baki_awal_tunai, 2) }} &bull; Bank: RM {{ number_format($tetapanTahun->baki_awal_bank, 2) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-muted small">-</td>
                                    <td class="text-end text-muted">-</td>
                                    <td class="text-end fw-bold text-primary text-nowrap">RM {{ number_format($runningBalance, 2) }}</td>
                                    <td class="text-center"><span class="badge bg-secondary-subtle text-dark border">Pembukaan</span></td>
                                    <td class="text-center pe-3 text-nowrap">
                                        @if($isBulanMula)
                                            @if(empty($isBakiAwalTerkunci))
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary p-1 px-1.5"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalTetapanAwal"
                                                            title="Kemaskini Baki Awal ({{ $tetapanTahun->labelTarikhPembukaan() }})"
                                                            aria-label="Kemaskini Baki Awal">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>
                                                    <form action="{{ route('surau.kewangan_v2.tetapan.destroy', $tahunBulanDipilih) }}" method="POST" class="d-inline m-0 form-padam-baki-awal">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                                class="btn btn-sm btn-outline-danger p-1 px-1.5 btn-sah-padam-baki-awal"
                                                                title="{{ $runningBalance > 0 ? 'Padam / Kosongkan Baki Awal' : 'Baki awal sudah RM 0.00' }}"
                                                                aria-label="Padam Baki Awal"
                                                                data-tahun="{{ $tahunBulanDipilih }}"
                                                                data-jumlah="{{ number_format($runningBalance, 2) }}"
                                                                {{ $runningBalance <= 0 ? 'disabled' : '' }}>
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-muted" title="Baki awal dikunci kerana terdapat bulan dalam tahun ini telah disahkan oleh Pengerusi Surau">
                                                    <i class="fa-solid fa-lock"></i>
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>

                                @forelse($bulananTransaksi as $t)
                                    @php
                                        $isMasuk = $t->jenis === 'PENDAPATAN';
                                        $isPindahan = $t->jenis === 'PINDAHAN';
                                        if (!$isPindahan) {
                                            $runningBalance = $isMasuk ? $runningBalance + $t->jumlah : $runningBalance - $t->jumlah;
                                        }
                                    @endphp
                                    <tr>
                                        <td class="ps-3 text-nowrap">{{ $t->tarikh->format('d/m/Y') }}</td>
                                        <td>
                                            @if($isPindahan)
                                                <span class="badge bg-info-subtle text-info-emphasis">Pindahan</span>
                                            @else
                                                <span class="badge {{ $isMasuk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                                    {{ $isMasuk ? 'Masuk' : 'Keluar' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-light text-dark border">{{ $t->kategori }}</span></td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $t->keterangan }}</div>
                                            @php
                                                $labelKaedahLedger = match ($t->kaedah_bayaran) {
                                                    'TUNAI' => 'Tunai (Akaun Tunai)',
                                                    'BANK_TRANSFER' => 'Pindahan Bank (Akaun Bank)',
                                                    'QR_DUITNOW' => 'QR DuitNow (Akaun Bank)',
                                                    'CEK' => 'Cek (Akaun Bank)',
                                                    'TUNAI_KE_BANK' => 'Tunai → Bank',
                                                    'BANK_KE_TUNAI' => 'Bank → Tunai',
                                                    default => $t->kaedah_bayaran ?: '-',
                                                };
                                                $isKaedahTunai = $t->kaedah_bayaran === 'TUNAI';
                                                $isKaedahBank = in_array($t->kaedah_bayaran, ['BANK_TRANSFER', 'QR_DUITNOW', 'CEK'], true);
                                            @endphp
                                            <div class="mt-0.5">
                                                <span class="badge fw-normal {{ $isKaedahTunai ? 'bg-success-subtle text-success border border-success-subtle' : ($isKaedahBank ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-info-subtle text-info-emphasis border border-info-subtle') }}" style="font-size: 10.5px;">
                                                    <i class="fa-solid {{ $isKaedahTunai ? 'fa-wallet' : ($isKaedahBank ? 'fa-building-columns' : 'fa-right-left') }} me-1"></i>{{ $labelKaedahLedger }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="text-nowrap">
                                            @if($t->no_resit_baucar)
                                                <div class="fw-semibold text-dark small">{{ $t->no_resit_baucar }}</div>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                            @if($t->fail_resit_path)
                                                <a href="{{ asset('storage/' . $t->fail_resit_path) }}" target="_blank" class="small text-decoration-none text-primary d-inline-block mt-0.5">
                                                    <i class="fa-solid fa-paperclip me-1"></i>Lampiran
                                                </a>
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold text-nowrap {{ $isPindahan ? 'text-info-emphasis' : ($isMasuk ? 'text-success' : 'text-danger') }}">
                                            {{ $isPindahan ? '⇄' : ($isMasuk ? '+' : '-') }} {{ number_format($t->jumlah, 2) }}
                                        </td>
                                        <td class="text-end fw-bold text-dark text-nowrap">RM {{ number_format($runningBalance, 2) }}</td>
                                        <td class="text-center text-nowrap">
                                            @if($tutupBulan->status === 'DISAHKAN')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                    <i class="fa-solid fa-circle-check me-1"></i>Disahkan
                                                </span>
                                            @elseif($tutupBulan->status === 'MENUNGGU')
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                                    <i class="fa-solid fa-clock me-1"></i>Menunggu
                                                </span>
                                            @elseif($tutupBulan->status === 'KUIRI')
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>Kuiri
                                                </span>
                                            @else
                                                <span class="badge bg-light text-secondary border px-2 py-1">
                                                    <i class="fa-solid fa-pen me-1"></i>Draf
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center pe-3 text-nowrap">
                                            @if(!$isBulananTerkunci)
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary p-1 px-1.5 btn-edit-transaksi"
                                                            title="Kemaskini Transaksi"
                                                            aria-label="Kemaskini Transaksi"
                                                            data-id="{{ $t->id }}"
                                                            data-tarikh="{{ $t->tarikh->format('Y-m-d') }}"
                                                            data-jenis="{{ $t->jenis }}"
                                                            data-kategori="{{ $t->kategori }}"
                                                            data-kaedah="{{ $t->kaedah_bayaran }}"
                                                            data-jumlah="{{ $t->jumlah }}"
                                                            data-keterangan="{{ $t->keterangan }}"
                                                            data-no-resit="{{ $t->no_resit_baucar }}"
                                                            data-lampiran-url="{{ $t->fail_resit_path ? asset('storage/' . $t->fail_resit_path) : '' }}">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>
                                                    <form action="{{ route('surau.kewangan_v2.transaksi.destroy', $t) }}" method="POST" class="d-inline form-padam-transaksi m-0">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                                class="btn btn-sm btn-outline-danger p-1 px-1.5 btn-sah-padam"
                                                                title="Padam Transaksi"
                                                                aria-label="Padam Transaksi"
                                                                data-keterangan="{{ $t->keterangan }}"
                                                                data-jumlah="{{ number_format($t->jumlah, 2) }}">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-muted" title="Akaun bulan ini telah disahkan oleh Pengerusi Surau">
                                                    <i class="fa-solid fa-lock"></i>
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">Tiada transaksi pada bulan ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="table-light">
                                <tr class="fw-bold">
                                    <td colspan="6" class="ps-3 py-3 text-uppercase">Baki Akhir Buku Tunai ({{ $bulanDipilihLabel }})</td>
                                    <td class="text-end text-primary fs-6 text-nowrap">RM {{ number_format($bakiAkhirBuku, 2) }}</td>
                                    <td colspan="2" class="pe-3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- PANEL KANAN: PENYATA BANK & PENGESAHAN PENGERUSI --}}
            <div class="col-lg-4">
                <div class="d-flex flex-column gap-3 position-sticky" style="top: 1.25rem;">
                    {{-- KAD 1: PENYATA BANK --}}
                    <div class="card border-0 shadow-sm rounded-3 {{ $adaVariansBank ? 'border border-danger border-opacity-50' : '' }}">
                        <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center gap-1">
                            <div class="d-flex align-items-center gap-1.5 min-w-0">
                                <h6 class="fw-bold text-dark mb-0 text-nowrap" style="font-size: 0.88rem;">
                                    <i class="fa-solid fa-building-columns text-primary me-1.5"></i>Penyata Bank
                                </h6>
                                @if($adaRekodPenyataBank)
                                    @if($adaVariansBank)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 10px;">
                                            <i class="fa-solid fa-triangle-exclamation me-0.5"></i>Ada Varians
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px;">
                                            <i class="fa-solid fa-check me-0.5"></i>Sepadan
                                        </span>
                                    @endif
                                @endif
                            </div>
                            @if(!$isBulanSebelumMula && $adakahAkaunBankAktif)
                                @if($tutupBulan->baki_penyata_bank === null)
                                    <button type="button" class="btn btn-outline-primary btn-sm p-1 px-1.5" data-bs-toggle="modal" data-bs-target="#modalPenyataBank" title="Muat Naik Penyata Bank">
                                        <i class="fa-solid fa-upload"></i>
                                    </button>
                                @else
                                    @php
                                        $isBulanTerkunciPenyata = in_array($tutupBulan->status, ['DISAHKAN', 'MENUNGGU'], true);
                                    @endphp
                                    @if(!$isBulanTerkunciPenyata)
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="btn btn-outline-primary btn-sm p-1 px-1.5"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalPenyataBank"
                                                    title="Kemaskini Penyata Bank">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <form action="{{ route('surau.kewangan_v2.penyata_bank.destroy', $bulanDipilih) }}" method="POST" class="d-inline m-0 form-padam-penyata">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-outline-danger btn-sm p-1 px-1.5 btn-sah-padam-penyata" title="Padam Penyata Bank">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-muted small" title="Penyata bank terkunci"><i class="fa-solid fa-lock"></i></span>
                                    @endif
                                @endif
                            @endif
                        </div>
                        <div class="card-body p-2.5 px-3">
                            @if($isBulanSebelumMula)
                                <div class="bg-light p-2.5 rounded-3 border text-center text-muted" style="font-size: 12px;">
                                    <i class="fa-solid fa-calendar-xmark mb-1 d-block opacity-50"></i>
                                    Bulan ini sebelum Bulan Mula Kewangan surau.
                                </div>
                            @elseif(!$adakahAkaunBankAktif)
                                <div class="bg-info-subtle text-info-emphasis p-2.5 rounded-3 border border-info-subtle text-center" style="font-size: 12px;">
                                    <i class="fa-solid fa-coins mb-1 d-block"></i>
                                    <strong>Mod Tunai Sahaja</strong><br>
                                    Akaun bank belum dibuka pada <strong>{{ $bulanDipilihPendek }}</strong>; muat naik penyata bank dikecualikan.
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0.5 px-2" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalAkaunBank">
                                            <i class="fa-solid fa-building-columns me-1"></i>Tetapkan Akaun Bank
                                        </button>
                                    </div>
                                </div>
                            @elseif($tutupBulan->baki_penyata_bank !== null)
                                <div class="bg-light p-2.5 rounded-3 border" style="font-size: 12.5px;">
                                    <div class="d-flex justify-content-between align-items-start gap-1 pb-2 mb-2 border-bottom">
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark text-truncate">{{ $tutupBulan->nama_bank }}</div>
                                            <div class="text-muted font-monospace text-truncate" style="font-size: 11px;">{{ $tutupBulan->no_akaun_bank }}</div>
                                            @if($surau->tarikh_pembukaan_akaun)
                                                <div class="text-muted" style="font-size: 10.5px;">Dibuka: {{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}</div>
                                            @endif
                                        </div>
                                        @if($tutupBulan->fail_penyata_bank_path)
                                            <a href="{{ asset('storage/' . $tutupBulan->fail_penyata_bank_path) }}" class="btn btn-sm btn-outline-primary p-1 px-1.5 flex-shrink-0" title="Lihat Fail Penyata Bank" target="_blank">
                                                <i class="fa-solid fa-file-lines"></i>
                                            </a>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-column gap-1">
                                        <div class="d-flex justify-content-between align-items-center gap-1">
                                            <span class="text-muted">Baki Buku Bank</span>
                                            <strong class="text-dark text-nowrap">RM {{ number_format($tutupBulan->baki_akhir_bank ?? $bakiBankBulan, 2) }}</strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center gap-1">
                                            <span class="text-muted">Penyata Bank</span>
                                            <strong class="text-success text-nowrap">RM {{ number_format($tutupBulan->baki_penyata_bank, 2) }}</strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center gap-1 pt-1.5 pb-1.5 px-2 mt-1 rounded-2 {{ $adaVariansBank ? 'bg-danger bg-opacity-10 border border-danger border-opacity-25' : 'bg-success bg-opacity-10 border border-success border-opacity-25' }}">
                                            <span class="fw-semibold {{ $adaVariansBank ? 'text-danger' : 'text-success' }}">
                                                <i class="fa-solid {{ $adaVariansBank ? 'fa-triangle-exclamation' : 'fa-circle-check' }} me-1"></i>Varians (Bank)
                                            </span>
                                            <strong class="text-nowrap {{ $adaVariansBank ? 'text-danger' : 'text-success' }}">
                                                @if($adaVariansBank)
                                                    {{ $variansBankSemasa > 0 ? '+' : '-' }}RM {{ number_format(abs($variansBankSemasa), 2) }}
                                                @else
                                                    RM 0.00 (Sepadan)
                                                @endif
                                            </strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center gap-1 pt-1 border-top text-muted" style="font-size: 11px;">
                                            <span>Tunai di Tangan</span>
                                            <span class="text-nowrap fw-semibold">RM {{ number_format($tutupBulan->baki_akhir_tunai ?? $bakiTunaiBulan, 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="bg-light p-2.5 rounded-3 border text-center text-muted" style="font-size: 12px;">
                                    <i class="fa-solid fa-file-arrow-up mb-1 d-block opacity-50"></i>
                                    Penyata bank <strong>{{ $bulanDipilihPendek }}</strong> belum dimuat naik.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- KAD 2: PENGESAHAN PENGERUSI --}}
                    <div class="card border-0 shadow-sm rounded-3" id="kadPengesahanBulanan">
                        <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center gap-1">
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.88rem;">
                                <i class="fa-solid fa-stamp text-primary me-1.5"></i>Pengesahan
                            </h6>
                            <span class="badge bg-light text-muted border" style="font-size: 10.5px;">{{ $bulanDipilihPendek }}</span>
                        </div>
                        <div class="card-body p-2.5 px-3" style="font-size: 12.5px;">
                            @if($isBulanSebelumMula)
                                @php
                                    $namaBulanMulaLabel = \Carbon\Carbon::createFromFormat('Y-m', $kodBulanMula)->locale('ms')->translatedFormat('F Y');
                                @endphp
                                <div class="alert alert-secondary py-2 px-3 mb-2 small rounded-3">
                                    <strong><i class="fa-solid fa-ban me-1"></i> SEBELUM MULA OPERASI</strong>
                                    <div class="mt-1">Bulan ini tidak perlu ditutup kerana Bulan Mula Kewangan surau ialah <strong>{{ $namaBulanMulaLabel }}</strong>.</div>
                                </div>
                                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $kodBulanMula]) }}"
                                   class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                                    <i class="fa-solid fa-arrow-right me-1"></i> Pergi ke {{ $namaBulanMulaLabel }}
                                </a>
                            @else
                                @if($tutupBulan->status === 'DISAHKAN')
                                    <div class="alert alert-success py-2 px-3 mb-2 small rounded-3">
                                        <strong><i class="fa-solid fa-circle-check me-1"></i> DISAHKAN</strong>
                                        <div class="text-muted mt-1" style="font-size: 11px;">Tarikh: {{ $tutupBulan->tarikh_disahkan?->format('d/m/Y H:i') }}</div>
                                        @if($tutupBulan->catatan_pengerusi)
                                            <div class="mt-1 fst-italic">"{{ $tutupBulan->catatan_pengerusi }}"</div>
                                        @endif
                                    </div>
                                    <a href="{{ route('surau.kewangan_v2.aliran.pdf', $bulanDipilih) }}"
                                       target="_blank"
                                       class="btn btn-outline-danger btn-sm w-100 fw-semibold">
                                        <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF Aliran {{ $bulanDipilihPendek }}
                                    </a>
                                @elseif($tutupBulan->status === 'MENUNGGU')
                                    <div class="alert alert-warning py-2 px-3 mb-0 small rounded-3">
                                        <strong><i class="fa-solid fa-clock me-1"></i> MENUNGGU SEMAKAN PENGERUSI</strong>
                                        <div class="text-muted mt-1" style="font-size: 11px;">Dihantar pada: {{ $tutupBulan->tarikh_dihantar?->format('d/m/Y H:i') }}</div>
                                    </div>
                                @elseif($tutupBulan->status === 'KUIRI')
                                    <div class="alert alert-danger py-2 px-3 mb-2 small rounded-3">
                                        <strong><i class="fa-solid fa-triangle-exclamation me-1"></i> KUIRI PEMBETULAN</strong>
                                        <div class="mt-1 fst-italic">"{{ $tutupBulan->catatan_pengerusi }}"</div>
                                    </div>
                                @else
                                    @if(filled($tutupBulan->catatan_pengerusi))
                                        <div class="alert alert-warning py-2 px-3 mb-2 small rounded-3">
                                            <strong><i class="fa-solid fa-rotate-left me-1"></i> DIBUKA SEMULA</strong>
                                            <div class="mt-1">{{ $tutupBulan->catatan_pengerusi }}</div>
                                        </div>
                                    @else
                                        <p class="text-muted small mb-2">Akaun bulan ini masih berstatus draf dan sedia untuk dikemaskini sebelum dihantar kepada Pengerusi Surau.</p>
                                    @endif
                                @endif

                                @if(in_array($tutupBulan->status, ['DRAF', 'KUIRI'], true))
                                    @php
                                        $adaPenyataBank = !empty($tutupBulan->fail_penyata_bank_path);
                                        $lulusPenyata = !$adakahAkaunBankAktif || $adaPenyataBank;
                                    @endphp
                                    @if(!empty($sekatanBulanDipilih))
                                        @php
                                            $namaBulanSekat = \Carbon\Carbon::createFromFormat('Y-m', $sekatanBulanDipilih['bulan_sekat'])->locale('ms')->translatedFormat('F Y');
                                            $teksSekatan = \App\Models\SurauKewanganV2TutupBulan::mesejSekatanTurutan($sekatanBulanDipilih, $bulanDipilih, 'hantar');
                                        @endphp
                                        <button type="button"
                                                class="btn btn-secondary btn-sm w-100 fw-bold opacity-75 shadow-sm mt-2"
                                                disabled
                                                title="{{ $teksSekatan }}">
                                            <i class="fa-solid fa-lock me-1"></i> Tutup &amp; Hantar ke Pengerusi
                                        </button>
                                        <div class="alert alert-warning py-2 px-2.5 mt-2 mb-0 small" style="font-size: 11.5px;">
                                            <i class="fa-solid fa-circle-info me-1"></i>{{ $teksSekatan }}
                                            <div class="mt-2">
                                                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $sekatanBulanDipilih['bulan_sekat']]) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 fw-semibold">
                                                    <i class="fa-solid fa-arrow-left me-1"></i> Pergi ke {{ $namaBulanSekat }}
                                                </a>
                                            </div>
                                        </div>
                                    @else
                                        <form action="{{ route('surau.kewangan_v2.aliran.hantar') }}" method="POST" class="mt-2" id="formTutupBulan">
                                            @csrf
                                            <input type="hidden" name="bulan_tahun" value="{{ $bulanDipilih }}">
                                            @if($lulusPenyata)
                                                <button type="button"
                                                        class="btn btn-warning btn-sm w-100 fw-bold shadow-sm"
                                                        id="btnHantarTutupBulan"
                                                        data-bulan="{{ \Carbon\Carbon::createFromFormat('Y-m', $bulanDipilih)->locale('ms')->translatedFormat('F Y') }}"
                                                        data-ada-varians="{{ $adaVariansBank ? '1' : '0' }}"
                                                        data-varians-teks="{{ $adaVariansBank ? (($variansBankSemasa > 0 ? '+' : '-') . 'RM ' . number_format(abs($variansBankSemasa), 2)) : '' }}"
                                                        data-buku-bank="RM {{ number_format($bakiBukuBankSemasa, 2) }}"
                                                        data-penyata-bank="{{ $adaRekodPenyataBank ? 'RM ' . number_format($tutupBulan->baki_penyata_bank, 2) : '' }}">
                                                    <i class="fa-solid fa-paper-plane me-1"></i> Tutup &amp; Hantar ke Pengerusi
                                                </button>
                                                @if(!$adakahAkaunBankAktif)
                                                    <div class="text-info-emphasis small mt-1.5 text-center" style="font-size: 11px;">
                                                        <i class="fa-solid fa-coins me-1"></i>Mod Tunai Sahaja (Penyata bank dikecualikan).
                                                    </div>
                                                @endif
                                                @if(!empty($sekatanPengesahanPengerusi))
                                                    @php
                                                        $namaBulanTunggu = \Carbon\Carbon::createFromFormat('Y-m', $sekatanPengesahanPengerusi['bulan_sekat'])->locale('ms')->translatedFormat('F Y');
                                                    @endphp
                                                    <div class="text-muted small mt-1.5" style="font-size: 11px;">
                                                        <i class="fa-solid fa-circle-info text-primary me-1"></i>Bulan <strong>{{ $namaBulanTunggu }}</strong> masih menunggu pengesahan Pengerusi. Pengesahan akan dibuat mengikut turutan; jika kuiri berlaku pada bulan tersebut, bulan ini akan dibuka semula untuk semakan.
                                                    </div>
                                                @endif
                                            @else
                                                <button type="button"
                                                        class="btn btn-secondary btn-sm w-100 fw-bold opacity-75 shadow-sm"
                                                        disabled
                                                        title="Sila muat naik Salinan Penyata Bank terlebih dahulu">
                                                    <i class="fa-solid fa-ban me-1"></i> Tutup &amp; Hantar ke Pengerusi
                                                </button>
                                                <div class="text-danger small mt-1.5 text-center" style="font-size: 11px;">
                                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                                    Sila muat naik <strong>Salinan Penyata Bank</strong> bulan ini terlebih dahulu untuk membuka butang penghantaran.
                                                </div>
                                            @endif
                                        </form>
                                    @endif
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- VIEW 3: TAHUNAN                                                       --}}
    {{-- ===================================================================== --}}
    @if($viewAktif === 'tahunan')
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3">
                        <small class="text-muted fw-semibold d-block">Baki Pembukaan ({{ $tetapanTahun->labelTarikhPembukaan() }})</small>
                        <h4 class="fw-bold text-dark mb-1 mt-1">RM {{ number_format($tetapanTahun->jumlah_baki_awal, 2) }}</h4>
                        <small class="text-muted" style="font-size: 11px;">
                            Tunai: {{ number_format($tetapanTahun->baki_awal_tunai, 2) }} &bull; Bank: {{ number_format($tetapanTahun->baki_awal_bank, 2) }}
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3">
                        <small class="text-muted fw-semibold d-block">Pendapatan ({{ $tahunSemasa }})</small>
                        <h4 class="fw-bold text-success mb-0 mt-1">+ RM {{ number_format($tahunanPendapatan, 2) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3">
                        <small class="text-muted fw-semibold d-block">Perbelanjaan ({{ $tahunSemasa }})</small>
                        <h4 class="fw-bold text-danger mb-0 mt-1">- RM {{ number_format($tahunanPerbelanjaan, 2) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 h-100 bg-primary text-white">
                    <div class="card-body p-3">
                        <small class="fw-semibold d-block opacity-75">Lebihan / (Kurangan) Bersih</small>
                        <h4 class="fw-bold mb-0 mt-1">RM {{ number_format($tahunanLebihan, 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        {{-- KAD STATUS PENGESAHAN & AUDIT AGM (RINGKAS & KEMAS DI TAB TAHUNAN) --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 px-3 px-md-4 border-bottom">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="d-flex align-items-start gap-2.5">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5"
                            style="width: 36px; height: 36px;">
                            <i class="fa-solid fa-stamp"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">
                                Pengesahan &amp; Audit AGM Bil. 2 ({{ $tahunSemasa }})
                            </h6>
                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                                <span>Status Keseluruhan:</span>
                                @if($penyataTahunan->status_keseluruhan === 'LENGKAP_AUDIT')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5">
                                        <i class="fa-solid fa-circle-check me-1"></i>Lengkap Diaudit &amp; Sedia AGM
                                    </span>
                                @elseif($penyataTahunan->status_keseluruhan === 'MENUNGGU_AUDIT')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5">
                                        <i class="fa-solid fa-hourglass-half me-1"></i>Menunggu Audit Pemeriksa Kira-Kira
                                    </span>
                                @elseif($penyataTahunan->status_keseluruhan === 'MENUNGGU_PENGERUSI')
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5">
                                        <i class="fa-solid fa-clock me-1"></i>Menunggu Pengesahan Pengerusi
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5">
                                        <i class="fa-regular fa-file me-1"></i>Draf / Belum Dihantar
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="text-md-end">
                        @if(in_array($penyataTahunan->status_keseluruhan, ['DRAF'], true))
                            <form action="{{ route('surau.kewangan_v2.penyata.hantar') }}"
                                method="POST"
                                id="formHantarPenyataTahunan">
                                @csrf
                                <input type="hidden" name="tahun" value="{{ $tahunSemasa }}">
                                <button type="button"
                                        id="btnHantarPenyataTahunan"
                                        data-tahun="{{ $tahunSemasa }}"
                                        class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm rounded-pill"
                                        {{ $semuaBulanDisahkan ? '' : 'disabled' }}>
                                    <i class="fa-solid fa-paper-plane me-1"></i> Hantar untuk Audit AGM
                                </button>
                            </form>
                            @if(!$semuaBulanDisahkan)
                                <div class="text-danger mt-1.5" style="font-size: 11.5px;">
                                    <i class="fa-solid fa-circle-info me-1"></i>Semua {{ $jumlahBulanAktif }} bulan aktif perlu disahkan Pengerusi dahulu.
                                </div>
                            @endif
                        @else
                            <div class="d-flex align-items-center gap-2">
                                @if($penyataTahunan && $penyataTahunan->sudahLengkapDiaudit())
                                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunSemasa]) }}"
                                        target="_blank"
                                        class="btn btn-outline-success btn-sm fw-semibold rounded-pill px-3">
                                        <i class="fa-solid fa-file-pdf me-1"></i> PDF Rasmi
                                    </a>
                                @else
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3 opacity-75"
                                            disabled
                                            title="PDF Rasmi hanya dibuka selepas pengesahan Pengerusi serta perakuan Pemeriksa 1 &amp; 2">
                                        <i class="fa-solid fa-lock me-1"></i> PDF Rasmi Terkunci
                                    </button>
                                @endif
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                                    <i class="fa-solid fa-check-circle me-1"></i>Telah Dihantar
                                </span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card-body p-3 p-md-4 bg-light bg-opacity-50">
                <div class="row g-3 small">
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 bg-white border h-100 d-flex align-items-center justify-content-between gap-2 shadow-2xs">
                            <div class="d-flex align-items-center gap-2.5">
                                <span class="badge rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 26px; height: 26px;">1</span>
                                <div>
                                    <div class="fw-semibold text-dark">Pengerusi</div>
                                    <div class="text-muted" style="font-size: 11px;">Pengesahan penyata</div>
                                </div>
                            </div>
                            @if($penyataTahunan->status_pengerusi === 'DISAHKAN')
                                <span class="badge bg-success rounded-pill px-2.5">Disahkan</span>
                            @elseif($penyataTahunan->status_pengerusi === 'MENUNGGU')
                                <span class="badge bg-warning text-dark rounded-pill px-2.5">Menunggu</span>
                            @elseif($penyataTahunan->status_pengerusi === 'KUIRI')
                                <span class="badge bg-danger rounded-pill px-2.5">Kuiri</span>
                            @else
                                <span class="badge bg-secondary rounded-pill px-2.5">Draf</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-3 bg-white border h-100 d-flex align-items-center justify-content-between gap-2 shadow-2xs">
                            <div class="d-flex align-items-center gap-2.5">
                                <span class="badge rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 26px; height: 26px;">2</span>
                                <div>
                                    <div class="fw-semibold text-dark">Pemeriksa Kira-Kira 1</div>
                                    <div class="text-muted" style="font-size: 11px;">Perakuan audit pertama</div>
                                </div>
                            </div>
                            @if($penyataTahunan->status_pemeriksa_1 === 'DIPERAKUKAN')
                                <span class="badge bg-success rounded-pill px-2.5">Diperakukan</span>
                            @elseif($penyataTahunan->status_pemeriksa_1 === 'KUIRI')
                                <span class="badge bg-danger rounded-pill px-2.5">Kuiri</span>
                            @else
                                <span class="badge bg-secondary rounded-pill px-2.5">Menunggu</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 rounded-3 bg-white border h-100 d-flex align-items-center justify-content-between gap-2 shadow-2xs">
                            <div class="d-flex align-items-center gap-2.5">
                                <span class="badge rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 26px; height: 26px;">3</span>
                                <div>
                                    <div class="fw-semibold text-dark">Pemeriksa Kira-Kira 2</div>
                                    <div class="text-muted" style="font-size: 11px;">Perakuan audit kedua</div>
                                </div>
                            </div>
                            @if($penyataTahunan->status_pemeriksa_2 === 'DIPERAKUKAN')
                                <span class="badge bg-success rounded-pill px-2.5">Diperakukan</span>
                            @elseif($penyataTahunan->status_pemeriksa_2 === 'KUIRI')
                                <span class="badge bg-danger rounded-pill px-2.5">Kuiri</span>
                            @else
                                <span class="badge bg-secondary rounded-pill px-2.5">Menunggu</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── BAR SEBARIS: JENIS PAPARAN TAB (KIRI) + BUTANG TINDAKAN BENDAHARI (KANAN) ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
            <div class="card-body p-2.5 px-3 d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-2">
                {{-- Kiri: Jenis Paparan & Penapis Tarikh/Bulan --}}
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <ul class="nav nav-pills gap-1 m-0">
                        <li class="nav-item">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bulanDipilih]) }}"
                               class="nav-link py-1.5 px-3 fw-semibold small {{ $viewAktif === 'bulanan' ? 'active shadow-sm' : 'text-secondary' }}">
                                <i class="fa-regular fa-calendar me-1"></i> Bulanan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunSemasa]) }}"
                               class="nav-link py-1.5 px-3 fw-semibold small {{ $viewAktif === 'tahunan' ? 'active shadow-sm' : 'text-secondary' }}">
                                <i class="fa-solid fa-chart-line me-1"></i> Tahunan
                            </a>
                        </li>
                    </ul>

                    <span class="badge bg-light text-dark border py-1.5 px-2.5">
                        Tahun {{ $tahunSemasa }}
                    </span>
                </div>

                {{-- Kanan: Tindakan Ringkas Tab Tahunan --}}
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button"
                            class="btn btn-primary btn-sm px-3 py-1.5 fw-bold shadow-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#modalTambahTransaksi">
                        <i class="fa-solid fa-plus-circle me-1"></i> Tambah Transaksi
                    </button>

                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm px-2.5 py-1.5 fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-sliders me-1"></i> Tetapan
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                            <li>
                                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalTetapanAwal">
                                    <i class="fa-solid fa-wallet me-2 text-primary"></i>Baki Awal &amp; Bulan Mula ({{ $tetapanTahun->labelTarikhPembukaan() }})
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalAkaunBank">
                                    <i class="fa-solid fa-building-columns me-2 text-primary"></i>Maklumat Akaun Bank Surau
                                </button>
                            </li>
                        </ul>
                    </div>

                    @if($penyataTahunan && $penyataTahunan->sudahLengkapDiaudit())
                        <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunSemasa]) }}"
                           target="_blank"
                           class="btn btn-outline-danger btn-sm px-2.5 py-1.5 fw-semibold">
                            <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF Tahunan
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-table-list me-2 text-primary"></i>Ringkasan Bulanan &amp; Penyata Bank ({{ $tahunSemasa }})
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th class="ps-3">Bulan</th>
                            <th class="text-end">Baki Awal (RM)</th>
                            <th class="text-end">Pendapatan (RM)</th>
                            <th class="text-end">Perbelanjaan (RM)</th>
                            <th class="text-end">Baki Buku (RM)</th>
                            <th class="text-end">Penyata Bank (RM)</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="width: 70px;">Lihat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bulanMatriks as $bm)
                            <tr class="{{ !$bm['aktif'] ? 'table-light text-muted opacity-75' : '' }}">
                                <td class="ps-3 fw-semibold">{{ $bm['nama'] }}</td>
                                <td class="text-end text-muted">{{ $bm['aktif'] ? number_format($bm['baki_bawa_kehadapan'], 2) : '-' }}</td>
                                <td class="text-end text-success fw-semibold">{{ $bm['aktif'] ? '+ ' . number_format($bm['pendapatan'], 2) : '-' }}</td>
                                <td class="text-end text-danger fw-semibold">{{ $bm['aktif'] ? '- ' . number_format($bm['perbelanjaan'], 2) : '-' }}</td>
                                <td class="text-end fw-bold text-primary">{{ $bm['aktif'] ? number_format($bm['baki_akhir_buku'], 2) : '-' }}</td>
                                <td class="text-end">
                                    @if(!$bm['aktif'])
                                        <span class="text-muted">-</span>
                                    @elseif($bm['baki_penyata_bank'] !== null)
                                        <span class="fw-semibold text-dark">{{ number_format($bm['baki_penyata_bank'], 2) }}</span>
                                        @if(!empty($bm['fail_penyata_bank_path']))
                                            <i class="fa-solid fa-paperclip text-success ms-1" title="Salinan penyata telah dimuat naik"></i>
                                        @endif
                                    @elseif(!$bm['bank_aktif'])
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 11px;">
                                            <i class="fa-solid fa-coins me-1"></i>Tunai Sahaja
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 11px;">
                                            <i class="fa-solid fa-cloud-arrow-up me-1"></i>Tiada Penyata
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if(!$bm['aktif'])
                                        <span class="badge bg-light text-secondary border">Sebelum Mula</span>
                                    @elseif($bm['status'] === 'DISAHKAN')
                                        <span class="badge bg-success-subtle text-success">Disahkan</span>
                                    @elseif($bm['status'] === 'MENUNGGU')
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu</span>
                                    @elseif($bm['status'] === 'KUIRI')
                                        <span class="badge bg-danger-subtle text-danger">Kuiri</span>
                                    @else
                                        <span class="badge bg-light text-muted border">Draf</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bm['kod']]) }}"
                                       class="btn btn-sm btn-link text-primary p-0"
                                       title="Buka Bulan Ini">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold text-success mb-0"><i class="fa-solid fa-arrow-down me-1"></i> Pecahan Pendapatan</h6>
                    </div>
                    <div class="card-body py-2">
                        <ul class="list-group list-group-flush small">
                            @forelse($pendapatanByKategori as $kat => $jum)
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span>{{ $kat }}</span>
                                    <strong class="text-success">RM {{ number_format($jum, 2) }}</strong>
                                </li>
                            @empty
                                <li class="list-group-item text-muted px-0">Tiada rekod pendapatan.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold text-danger mb-0"><i class="fa-solid fa-arrow-up me-1"></i> Pecahan Perbelanjaan</h6>
                    </div>
                    <div class="card-body py-2">
                        <ul class="list-group list-group-flush small">
                            @forelse($perbelanjaanByKategori as $kat => $jum)
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span>{{ $kat }}</span>
                                    <strong class="text-danger">RM {{ number_format($jum, 2) }}</strong>
                                </li>
                            @empty
                                <li class="list-group-item text-muted px-0">Tiada rekod perbelanjaan.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- ── MODAL 0: KEMASKINI MAKLUMAT AKAUN BANK SURAU ── --}}
<div class="modal fade" id="modalAkaunBank" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-building-columns me-2"></i>Maklumat Akaun Bank Surau</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('surau.kewangan_v2.bank.update') }}" method="POST">
                @csrf
                <input type="hidden" name="redirect_view" value="{{ $viewAktif }}">
                <input type="hidden" name="redirect_bulan" value="{{ $bulanDipilih }}">
                <input type="hidden" name="redirect_tahun" value="{{ $tahunSemasa }}">
                <div class="modal-body p-3">
                    <p class="text-muted small mb-3">
                        Rekod rasmi akaun bank surau (biasanya dibuka oleh Bendahari selepas pelantikan AJK dalam AGM Bil. 1). Maklumat ini digunakan pada penyata bank bulanan dan profil surau.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Bank <span class="text-danger">*</span></label>
                        <input type="text" name="nama_bank" class="form-control @error('nama_bank') is-invalid @enderror" value="{{ old('nama_bank', $surau->nama_bank) }}" placeholder="Cth: Bank Islam Malaysia Berhad" required>
                        @error('nama_bank') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">No. Akaun Bank <span class="text-danger">*</span></label>
                        <input type="text" name="no_akaun_bank" inputmode="numeric" pattern="[0-9]*" maxlength="30" class="form-control font-monospace @error('no_akaun_bank') is-invalid @enderror" value="{{ old('no_akaun_bank', $surau->no_akaun_bank) }}" placeholder="Cth: 14014010088990" oninput="this.value = this.value.replace(/\D+/g, '')" required>
                        @error('no_akaun_bank') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alamat Cawangan Bank</label>
                        <textarea name="alamat_bank" rows="2" class="form-control @error('alamat_bank') is-invalid @enderror" placeholder="Cth: Cawangan Presint 2, Putrajaya">{{ old('alamat_bank', $surau->alamat_bank) }}</textarea>
                        @error('alamat_bank') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Tarikh Pembukaan Akaun Bank</label>
                        <input type="date"
                               name="tarikh_pembukaan_akaun"
                               max="{{ $tarikhHariIni }}"
                               class="form-control @error('tarikh_pembukaan_akaun') is-invalid @enderror"
                               value="{{ old('tarikh_pembukaan_akaun', $surau->tarikh_pembukaan_akaun?->format('Y-m-d')) }}">
                        @error('tarikh_pembukaan_akaun') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text" style="font-size: 11px;">
                            Penyata bank wajib dimuat naik bermula dari bulan tarikh ini. Bulan sebelum tarikh ini hanya membenarkan transaksi Tunai (penyata bank dikecualikan). Biarkan kosong jika akaun bank aktif sejak awal tahun.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Maklumat Bank</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── MODAL 1: TETAPAN BAKI AWAL TAHUNAN ── --}}
<div class="modal fade" id="modalTetapanAwal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-sliders me-1"></i> Baki Pembukaan &amp; Bulan Mula ({{ $tahunSemasa }})</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('surau.kewangan_v2.tetapan.store') }}" method="POST">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahunSemasa }}">
                <input type="hidden" name="redirect_view" value="{{ $viewAktif }}">
                <input type="hidden" name="redirect_bulan" value="{{ $bulanDipilih }}">
                <div class="modal-body p-3">
                    @if(!empty($isBakiAwalTerkunci))
                        <div class="alert alert-warning small py-2 px-3 mb-3">
                            <i class="fa-solid fa-lock me-1"></i>
                            Tetapan awal tahun <strong>{{ $tahunSemasa }}</strong> dikunci kerana terdapat akaun bulanan yang telah disahkan oleh Pengerusi Surau.
                        </div>
                    @endif
                    <p class="text-muted small mb-3">
                        Tetapkan bulan mula rekod kewangan surau bagi tahun {{ $tahunSemasa }} serta baki pembukaan tunai di tangan dan bank pada awal bulan mula tersebut.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Bulan Mula Kewangan ({{ $tahunSemasa }}) <span class="text-danger">*</span></label>
                        <select name="bulan_mula" class="form-select" {{ !empty($isBakiAwalTerkunci) ? 'disabled' : 'required' }}>
                            @foreach($namaBulanMs as $blnNum => $blnNama)
                                <option value="{{ $blnNum }}" {{ (int) $bulanMula === (int) $blnNum ? 'selected' : '' }}>
                                    {{ $blnNama }} {{ $tahunSemasa }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text" style="font-size: 11px;">
                            @if($surau->created_at && (int) $surau->created_at->year === (int) $tahunSemasa)
                                Lalai bagi surau baharu ialah bulan kelulusan pendaftaran ({{ $surau->created_at->locale('ms')->translatedFormat('F Y') }}), namun boleh ditukar kepada Januari jika merekodkan akaun penuh setahun.
                            @else
                                Bulan sebelum Bulan Mula tidak perlu ditutup dan dikecualikan daripada turutan bulanan.
                            @endif
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Baki Awal Tunai (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="baki_awal_tunai" class="form-control" value="{{ $tetapanTahun->baki_awal_tunai }}" {{ !empty($isBakiAwalTerkunci) ? 'disabled' : 'required' }}>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Baki Awal Bank (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="baki_awal_bank" class="form-control" value="{{ $tetapanTahun->baki_awal_bank }}" {{ !empty($isBakiAwalTerkunci) ? 'disabled' : 'required' }}>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Bank</label>
                        <input type="text" name="nama_bank" class="form-control" value="{{ $tetapanTahun->nama_bank }}" {{ !empty($isBakiAwalTerkunci) ? 'disabled' : '' }}>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">No. Akaun Bank</label>
                        <input type="text" name="no_akaun_bank" class="form-control" value="{{ $tetapanTahun->no_akaun_bank }}" {{ !empty($isBakiAwalTerkunci) ? 'disabled' : '' }}>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    @if(empty($isBakiAwalTerkunci))
                        <button type="submit" class="btn btn-sm btn-dark">Simpan Baki Awal</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── MODAL 2: TAMBAH TRANSAKSI ── --}}
<div class="modal fade" id="modalTambahTransaksi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Rekod Transaksi Kewangan Baharu</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('surau.kewangan_v2.transaksi.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="redirect_view" value="{{ $viewAktif }}">
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Jenis Transaksi <span class="text-danger">*</span></label>
                        <select name="jenis" id="modal_jenis" class="form-select" onchange="tukarKategori(this.value)" required>
                            <option value="PENDAPATAN">Pendapatan (Duit Masuk)</option>
                            <option value="PERBELANJAAN">Perbelanjaan (Duit Keluar)</option>
                            <option value="PINDAHAN">Pindahan Dalaman (Tunai &harr; Bank)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh <span class="text-danger">*</span></label>
                            <input type="date" name="tarikh" id="input_tarikh_transaksi" class="form-control" value="{{ $tarikhDipilih }}" max="{{ $tarikhHariIni }}" required>
                            <div id="ralat_tarikh_terkunci" class="text-danger small mt-1 d-none" style="font-size: 11px;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> <span id="teks_bulan_terkunci"></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Jumlah (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="jumlah" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kategori <span class="text-danger">*</span></label>
                            <select name="kategori" id="modal_kategori" class="form-select" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kaedah Bayaran <span class="text-danger">*</span></label>
                            <select name="kaedah_bayaran" id="modal_kaedah_bayaran" class="form-select" required>
                                <option value="" disabled selected>-- Pilih Kaedah Bayaran --</option>
                                <option value="TUNAI">Tunai (Akaun Tunai di Tangan)</option>
                                <option value="BANK_TRANSFER">Pindahan Bank (Akaun Bank)</option>
                                <option value="QR_DUITNOW">QR DuitNow (Akaun Bank)</option>
                                <option value="CEK">Cek (Akaun Bank)</option>
                            </select>
                            <div id="nota_kesan_kaedah" class="small mt-1 d-none" style="font-size: 11px;"></div>
                            <div id="notis_kaedah_tunai" class="text-info-emphasis small mt-1 d-none" style="font-size: 11px;">
                                <i class="fa-solid fa-coins me-1"></i> Akaun bank belum dibuka pada bulan ini — mod Tunai sahaja.
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan / Butiran <span class="text-danger">*</span></label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Cth: Kutipan solat Jumaat / Bayaran bil elektrik TNB" required></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">No. Resit / Baucar</label>
                            <input type="text" name="no_resit_baucar" class="form-control" placeholder="Cth: RC-2026-001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Lampiran Resit/Invois</label>
                            <input type="file" name="fail_resit" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted" style="font-size: 11px;">PDF / Imej maks 5MB</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn_simpan_transaksi" class="btn btn-sm btn-primary">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── MODAL 3: MUAT NAIK PENYATA BANK ── --}}
<div class="modal fade" id="modalPenyataBank" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-building-columns me-1"></i> Muat Naik Penyata Bank Bulanan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('surau.kewangan_v2.penyata_bank.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Bulan &amp; Tahun Penyata <span class="text-danger">*</span></label>
                        <select name="bulan_tahun" class="form-select" required>
                            @for($b = 1; $b <= 12; $b++)
                                @php $bStr = sprintf('%04d-%02d', $tahunSemasaInt, $b); @endphp
                                <option value="{{ $bStr }}" {{ $bulanDipilih === $bStr ? 'selected' : '' }}>
                                    {{ $namaBulanMs[$b] }} {{ $tahunSemasaInt }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nama Bank (Profil Surau)</label>
                            <input type="text" name="nama_bank" class="form-control bg-light" value="{{ $surau->nama_bank ?: 'Tiada Rekod' }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nombor Akaun Bank (Profil Surau)</label>
                            <input type="text" name="no_akaun_bank" class="form-control bg-light" value="{{ $surau->no_akaun_bank ?: 'Tiada Rekod' }}" readonly>
                        </div>
                        @if(blank($surau->nama_bank) || blank($surau->no_akaun_bank))
                            <div class="col-12">
                                <small class="text-warning-emphasis">
                                    Akaun bank belum direkodkan.
                                    <a href="#" class="fw-bold text-primary" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#modalAkaunBank">Kemaskini Akaun Bank dahulu</a>.
                                </small>
                            </div>
                        @endif
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Baki Penyata Akhir (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="baki_penyata_bank" class="form-control" value="{{ $tutupBulan->baki_penyata_bank ?? '' }}" placeholder="0.00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh Penyata</label>
                            <input type="date" name="tarikh_penyata" class="form-control" value="{{ $tutupBulan->tarikh_penyata ? $tutupBulan->tarikh_penyata->format('Y-m-d') : '' }}" max="{{ $tarikhHariIni }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">
                            Fail Salinan Penyata Bank (PDF / Scan) 
                            <span class="text-danger">*</span>
                        </label>
                        <input type="file" name="fail_penyata" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        @if($tutupBulan->fail_penyata_bank_path)
                            <div class="small text-muted mt-1" style="font-size: 11px;">
                                Fail semasa: <a href="{{ asset('storage/' . $tutupBulan->fail_penyata_bank_path) }}" target="_blank">Lihat fail sedia ada</a>. Muat naik fail untuk menggantikannya.
                            </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Muat Naik Penyata</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── MODAL 4: KEMASKINI (EDIT) TRANSAKSI ── --}}
<div class="modal fade" id="modalEditTransaksi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-1"></i> Kemaskini Transaksi Kewangan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEditTransaksi" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Jenis Transaksi <span class="text-danger">*</span></label>
                        <select name="jenis" id="edit_modal_jenis" class="form-select" onchange="tukarKategoriEdit(this.value)" required>
                            <option value="PENDAPATAN">Pendapatan (Duit Masuk)</option>
                            <option value="PERBELANJAAN">Perbelanjaan (Duit Keluar)</option>
                            <option value="PINDAHAN">Pindahan Dalaman (Tunai &harr; Bank)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh <span class="text-danger">*</span></label>
                            <input type="date" name="tarikh" id="edit_input_tarikh" class="form-control" max="{{ $tarikhHariIni }}" required>
                            <div id="ralat_edit_tarikh_terkunci" class="text-danger small mt-1 d-none" style="font-size: 11px;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> <span id="teks_edit_bulan_terkunci"></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Jumlah (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="jumlah" id="edit_jumlah" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kategori <span class="text-danger">*</span></label>
                            <select name="kategori" id="edit_modal_kategori" class="form-select" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kaedah Bayaran <span class="text-danger">*</span></label>
                            <select name="kaedah_bayaran" id="edit_kaedah_bayaran" class="form-select" required>
                                <option value="TUNAI">Tunai (Akaun Tunai di Tangan)</option>
                                <option value="BANK_TRANSFER">Pindahan Bank (Akaun Bank)</option>
                                <option value="QR_DUITNOW">QR DuitNow (Akaun Bank)</option>
                                <option value="CEK">Cek (Akaun Bank)</option>
                            </select>
                            <div id="nota_edit_kesan_kaedah" class="small mt-1 d-none" style="font-size: 11px;"></div>
                            <div id="notis_edit_kaedah_tunai" class="text-info-emphasis small mt-1 d-none" style="font-size: 11px;">
                                <i class="fa-solid fa-coins me-1"></i> Akaun bank belum dibuka pada bulan ini — mod Tunai sahaja.
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan / Butiran <span class="text-danger">*</span></label>
                        <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">No. Resit / Baucar</label>
                            <input type="text" name="no_resit_baucar" id="edit_no_resit" class="form-control" placeholder="Cth: RC-2026-001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Lampiran Baharu (Pilihan)</label>
                            <input type="file" name="fail_resit" id="edit_fail_resit" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted d-block" style="font-size: 11px;">Muat naik jika ingin gantikan lampiran</small>
                            <a id="edit_lampiran_sedia_ada" href="#" target="_blank" class="small text-decoration-none text-primary d-none mt-1">
                                <i class="fa-solid fa-paperclip me-1"></i>Lihat Lampiran Sedia Ada
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn_simpan_edit_transaksi" class="btn btn-sm btn-warning fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const kategoriPendapatan = @json(\App\Models\SurauKewanganV2Transaksi::KATEGORI_PENDAPATAN);
const kategoriPerbelanjaan = @json(\App\Models\SurauKewanganV2Transaksi::KATEGORI_PERBELANJAAN);
const kategoriPindahan = @json(\App\Models\SurauKewanganV2Transaksi::KATEGORI_PINDAHAN);
const kaedahBiasa = @json(\App\Models\SurauKewanganV2Transaksi::KAEDAH_BIASA);
const kaedahPindahan = @json(\App\Models\SurauKewanganV2Transaksi::KAEDAH_PINDAHAN);
const senaraiBulanTerkunci = @json($senaraiBulanTerkunci ?? []);
const tahunSemasaStr = @json((string) $tahunSemasa);
const kodBulanMulaTahun = @json($kodBulanMula);
const adaAkaunBankSurau = @json($adaAkaunBank ?? false);
const tarikhPembukaanAkaunKod = @json($tarikhPembukaanAkaunKod);

function kemaskiniNotaKaedah(selectKaedahId, notaId) {
    const selectKaedah = document.getElementById(selectKaedahId);
    const notaEl = document.getElementById(notaId);
    if (!selectKaedah || !notaEl) return;

    const val = selectKaedah.value;
    if (!val) {
        notaEl.innerHTML = '';
        notaEl.className = 'small mt-1 d-none';
        return;
    }

    if (val === 'TUNAI') {
        notaEl.className = 'small mt-1 text-success';
        notaEl.innerHTML = '<i class="fa-solid fa-wallet me-1"></i>Melibatkan <strong>Akaun Tunai di Tangan</strong> (baki bank tidak berubah).';
    } else if (val === 'TUNAI_KE_BANK') {
        notaEl.className = 'small mt-1 text-primary';
        notaEl.innerHTML = '<i class="fa-solid fa-right-left me-1"></i>Tunai berkurang, <strong>Akaun Bank</strong> bertambah.';
    } else if (val === 'BANK_KE_TUNAI') {
        notaEl.className = 'small mt-1 text-primary';
        notaEl.innerHTML = '<i class="fa-solid fa-right-left me-1"></i><strong>Akaun Bank</strong> berkurang, Tunai bertambah.';
    } else {
        notaEl.className = 'small mt-1 text-primary';
        notaEl.innerHTML = '<i class="fa-solid fa-building-columns me-1"></i>Melibatkan <strong>Akaun Bank</strong> (perlu sepadan dengan Penyata Bank).';
    }
}

function isiPilihanKaedah(selectKaedah, jenis, nilaiTerpilih = null, sertakanPlaceholder = false) {
    if (!selectKaedah) return;
    const peta = jenis === 'PINDAHAN' ? kaedahPindahan : kaedahBiasa;
    const current = nilaiTerpilih !== null ? nilaiTerpilih : selectKaedah.value;
    const adaDalamPeta = current && Object.prototype.hasOwnProperty.call(peta, current);
    selectKaedah.innerHTML = '';

    if (sertakanPlaceholder && jenis !== 'PINDAHAN') {
        const optPlaceholder = document.createElement('option');
        optPlaceholder.value = '';
        optPlaceholder.textContent = '-- Pilih Kaedah Bayaran --';
        optPlaceholder.disabled = true;
        if (!adaDalamPeta) {
            optPlaceholder.selected = true;
        }
        selectKaedah.appendChild(optPlaceholder);
    }

    Object.entries(peta).forEach(([val, label]) => {
        const opt = document.createElement('option');
        opt.value = val;
        opt.textContent = label;
        if (adaDalamPeta && val === current) {
            opt.selected = true;
        }
        selectKaedah.appendChild(opt);
    });
}

function semakKelayakanTarikhModal(opts) {
    const inputTarikh = document.getElementById(opts.inputId);
    const ralatDiv = document.getElementById(opts.ralatId);
    const teksBulan = document.getElementById(opts.teksId);
    const btnSimpan = document.getElementById(opts.btnId);
    const selectJenis = document.getElementById(opts.jenisId);
    const selectKaedah = document.getElementById(opts.kaedahId);
    const notisTunai = document.getElementById(opts.notisTunaiId);

    if (!inputTarikh) return;

    const val = inputTarikh.value;
    if (!val) {
        ralatDiv?.classList.add('d-none');
        if (btnSimpan) btnSimpan.disabled = false;
        inputTarikh.classList.remove('is-invalid');
        return;
    }

    const bulanDipilih = val.substring(0, 7);
    const tahunTarikh = val.substring(0, 4);
    const terkunci = senaraiBulanTerkunci.includes(bulanDipilih);
    const sebelumMula = (tahunTarikh === tahunSemasaStr && bulanDipilih < kodBulanMulaTahun);
    const bankAktif = adaAkaunBankSurau && (!tarikhPembukaanAkaunKod || bulanDipilih >= tarikhPembukaanAkaunKod);
    const jenisDipilih = selectJenis ? selectJenis.value : 'PENDAPATAN';

    let mesejRalat = '';
    if (terkunci) {
        mesejRalat = `Bulan ini (${bulanDipilih}) telah disahkan oleh Pengerusi Surau.`;
    } else if (sebelumMula) {
        mesejRalat = `Bulan ${bulanDipilih} adalah sebelum Bulan Mula Kewangan (${kodBulanMulaTahun}).`;
    } else if (jenisDipilih === 'PINDAHAN' && !bankAktif) {
        mesejRalat = `Pindahan Tunai ↔ Bank tidak dibenarkan kerana akaun bank belum dibuka pada bulan ${bulanDipilih}.`;
    }

    if (teksBulan) teksBulan.textContent = mesejRalat;
    ralatDiv?.classList.toggle('d-none', mesejRalat === '');
    if (btnSimpan) btnSimpan.disabled = (mesejRalat !== '');
    inputTarikh.classList.toggle('is-invalid', mesejRalat !== '');

    if (selectKaedah) {
        if (jenisDipilih === 'PINDAHAN') {
            notisTunai?.classList.add('d-none');
        } else {
            Array.from(selectKaedah.options).forEach((opt) => {
                if (opt.value === '') {
                    opt.disabled = true;
                } else if (opt.value !== 'TUNAI') {
                    opt.disabled = !bankAktif;
                }
            });
            if (!bankAktif && selectKaedah.value !== 'TUNAI') {
                selectKaedah.value = 'TUNAI';
            }
            notisTunai?.classList.toggle('d-none', bankAktif);
        }
        if (opts.notaKaedahId) {
            kemaskiniNotaKaedah(opts.kaedahId, opts.notaKaedahId);
        }
    }
}

function semakTarikhTerkunci() {
    semakKelayakanTarikhModal({
        inputId: 'input_tarikh_transaksi',
        ralatId: 'ralat_tarikh_terkunci',
        teksId: 'teks_bulan_terkunci',
        btnId: 'btn_simpan_transaksi',
        jenisId: 'modal_jenis',
        kaedahId: 'modal_kaedah_bayaran',
        notisTunaiId: 'notis_kaedah_tunai',
        notaKaedahId: 'nota_kesan_kaedah',
    });
}

function kemaskiniKategoriDanKaedah(selectKatId, selectKaedahId, jenis, nilaiKategori = null, nilaiKaedah = null, sertakanPlaceholder = false) {
    const select = document.getElementById(selectKatId);
    const selectKaedah = document.getElementById(selectKaedahId);
    if (!select) return;

    const senarai = jenis === 'PENDAPATAN'
        ? kategoriPendapatan
        : (jenis === 'PINDAHAN' ? kategoriPindahan : kategoriPerbelanjaan);

    select.innerHTML = '';
    let ditemui = false;
    senarai.forEach((k) => {
        const opt = document.createElement('option');
        opt.value = k;
        opt.textContent = k;
        if (nilaiKategori && k === nilaiKategori) {
            opt.selected = true;
            ditemui = true;
        }
        select.appendChild(opt);
    });

    if (nilaiKategori && !ditemui) {
        const opt = document.createElement('option');
        opt.value = nilaiKategori;
        opt.textContent = nilaiKategori;
        opt.selected = true;
        select.appendChild(opt);
    }

    isiPilihanKaedah(selectKaedah, jenis, nilaiKaedah, sertakanPlaceholder);
}

function tukarKategori(jenis) {
    kemaskiniKategoriDanKaedah('modal_kategori', 'modal_kaedah_bayaran', jenis, null, null, true);
    semakTarikhTerkunci();
}

function semakTarikhEditTerkunci() {
    semakKelayakanTarikhModal({
        inputId: 'edit_input_tarikh',
        ralatId: 'ralat_edit_tarikh_terkunci',
        teksId: 'teks_edit_bulan_terkunci',
        btnId: 'btn_simpan_edit_transaksi',
        jenisId: 'edit_modal_jenis',
        kaedahId: 'edit_kaedah_bayaran',
        notisTunaiId: 'notis_edit_kaedah_tunai',
        notaKaedahId: 'nota_edit_kesan_kaedah',
    });
}

function tukarKategoriEdit(jenis, nilaiTerpilih = null, kaedahTerpilih = null) {
    kemaskiniKategoriDanKaedah('edit_modal_kategori', 'edit_kaedah_bayaran', jenis, nilaiTerpilih, kaedahTerpilih, false);
    semakTarikhEditTerkunci();
}

document.addEventListener('DOMContentLoaded', () => {
    const elJenis = document.getElementById('modal_jenis');
    const inputTarikh = document.getElementById('input_tarikh_transaksi');
    const editInputTarikh = document.getElementById('edit_input_tarikh');
    const selectKaedahTambah = document.getElementById('modal_kaedah_bayaran');
    const selectKaedahEdit = document.getElementById('edit_kaedah_bayaran');
    const modalTambahEl = document.getElementById('modalTambahTransaksi');

    if (elJenis) tukarKategori(elJenis.value);

    if (selectKaedahTambah) {
        selectKaedahTambah.addEventListener('change', () => kemaskiniNotaKaedah('modal_kaedah_bayaran', 'nota_kesan_kaedah'));
    }

    if (selectKaedahEdit) {
        selectKaedahEdit.addEventListener('change', () => kemaskiniNotaKaedah('edit_kaedah_bayaran', 'nota_edit_kesan_kaedah'));
    }

    if (modalTambahEl) {
        modalTambahEl.addEventListener('show.bs.modal', () => {
            if (elJenis) {
                kemaskiniKategoriDanKaedah('modal_kategori', 'modal_kaedah_bayaran', elJenis.value, null, '', true);
                semakTarikhTerkunci();
            }
        });
    }

    if (inputTarikh) {
        inputTarikh.addEventListener('change', semakTarikhTerkunci);
        inputTarikh.addEventListener('input', semakTarikhTerkunci);
        semakTarikhTerkunci();
    }

    if (editInputTarikh) {
        editInputTarikh.addEventListener('change', semakTarikhEditTerkunci);
        editInputTarikh.addEventListener('input', semakTarikhEditTerkunci);
    }

    // ── MODAL EDIT TRANSAKSI ──
    const modalEditEl = document.getElementById('modalEditTransaksi');
    const modalEditBs = modalEditEl ? new bootstrap.Modal(modalEditEl) : null;
    const formEdit = document.getElementById('formEditTransaksi');

    document.querySelectorAll('.btn-edit-transaksi').forEach((btn) => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const tarikh = this.dataset.tarikh;
            const jenis = this.dataset.jenis;
            const kategori = this.dataset.kategori;
            const kaedah = this.dataset.kaedah;
            const jumlah = this.dataset.jumlah;
            const keterangan = this.dataset.keterangan;
            const noResit = this.dataset.noResit || '';
            const lampiranUrl = this.dataset.lampiranUrl || '';

            if (formEdit) {
                formEdit.action = `/surau/kewangan-v2/transaksi/${id}`;
            }

            document.getElementById('edit_modal_jenis').value = jenis;
            document.getElementById('edit_input_tarikh').value = tarikh;
            tukarKategoriEdit(jenis, kategori, kaedah || (jenis === 'PINDAHAN' ? 'TUNAI_KE_BANK' : 'TUNAI'));
            document.getElementById('edit_jumlah').value = jumlah;
            document.getElementById('edit_keterangan').value = keterangan;
            document.getElementById('edit_no_resit').value = noResit;

            const fileInput = document.getElementById('edit_fail_resit');
            if (fileInput) fileInput.value = '';

            const pautanLampiran = document.getElementById('edit_lampiran_sedia_ada');
            if (pautanLampiran) {
                if (lampiranUrl) {
                    pautanLampiran.href = lampiranUrl;
                    pautanLampiran.classList.remove('d-none');
                    pautanLampiran.classList.add('d-inline-block');
                } else {
                    pautanLampiran.href = '#';
                    pautanLampiran.classList.add('d-none');
                    pautanLampiran.classList.remove('d-inline-block');
                }
            }

            semakTarikhEditTerkunci();
            modalEditBs?.show();
        });
    });

    // ── SWEETALERT2: PENGESAHAN PADAM TRANSAKSI ──
    document.querySelectorAll('.btn-sah-padam').forEach((btn) => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            const ket = this.dataset.keterangan || 'transaksi ini';
            const jumlah = this.dataset.jumlah || '0.00';

            Swal.fire({
                title: 'Padam Transaksi?',
                html: `Adakah anda pasti mahu memadam rekod: <br><strong class="text-danger">${ket} (RM ${jumlah})</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Ya, Padam',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    // ── SWEETALERT2: PENGESAHAN PADAM BAKI AWAL (1 JANUARI) ──
    document.querySelectorAll('.btn-sah-padam-baki-awal').forEach((btn) => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            const tahun = this.dataset.tahun || '';
            const jumlah = this.dataset.jumlah || '0.00';

            Swal.fire({
                title: 'Padam Baki Awal?',
                html: `Adakah anda pasti mahu memadam <strong>Baki Awal 1 Jan ${tahun} (RM ${jumlah})</strong>?<br><small class="text-muted">Baki awal tunai dan bank akan ditetapkan semula kepada RM 0.00 dan baki buku akan dikira semula secara automatik.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Ya, Padam',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    // ── SWEETALERT2: PENGESAHAN PADAM PENYATA BANK ──
    document.querySelectorAll('.btn-sah-padam-penyata').forEach((btn) => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');

            Swal.fire({
                title: 'Padam Penyata Bank?',
                html: 'Adakah anda pasti mahu memadam rekod dan fail penyata bank bagi bulan ini?<br><small class="text-muted">Tindakan ini akan mengosongkan baki penyata bank dan memadam fail salinan.</small>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Ya, Padam Penyata',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    // ── SWEETALERT2: TUTUP BULAN & HANTAR KE PENGERUSI ──
    const btnHantarTutupBulan = document.getElementById('btnHantarTutupBulan');
    if (btnHantarTutupBulan) {
        btnHantarTutupBulan.addEventListener('click', function (e) {
            e.preventDefault();
            const form = document.getElementById('formTutupBulan');
            const bulanNama = this.dataset.bulan || 'bulan ini';
            const adaVarians = this.dataset.adaVarians === '1';
            const variansTeks = this.dataset.variansTeks || '';
            const bukuBank = this.dataset.bukuBank || '';
            const penyataBank = this.dataset.penyataBank || '';

            const amaranVariansHtml = adaVarians
                ? `<div class="alert alert-danger text-start small py-2 px-3 mt-2 mb-2" style="font-size: 12.5px;">
                        <strong><i class="fa-solid fa-triangle-exclamation me-1"></i>Amaran Varians Bank (${variansTeks})</strong><br>
                        Baki Buku Bank (<strong>${bukuBank}</strong>) tidak sepadan dengan Penyata Bank (<strong>${penyataBank}</strong>).
                        Sila semak <strong>Kaedah Bayaran</strong> transaksi atau baki akhir penyata bank sebelum menghantar.
                   </div>`
                : '';

            Swal.fire({
                title: adaVarians ? 'Ada Varians Bank — Tetap Hantar?' : 'Tutup Akaun & Hantar?',
                html: `Akaun bagi bulan <strong>${bulanNama}</strong> akan dikunci untuk semakan dan pengesahan Pengerusi Surau.${amaranVariansHtml}<small class="text-muted">Sebarang pertambahan/pindaan transaksi bulan ini tidak dibenarkan sehingga disemak.</small>`,
                icon: adaVarians ? 'warning' : 'question',
                showCancelButton: true,
                confirmButtonColor: adaVarians ? '#dc2626' : '#f59e0b',
                cancelButtonColor: '#6c757d',
                confirmButtonText: adaVarians
                    ? '<i class="fa-solid fa-paper-plane me-1"></i> Tetap Hantar ke Pengerusi'
                    : '<i class="fa-solid fa-paper-plane me-1"></i> Ya, Tutup & Hantar',
                cancelButtonText: 'Semak Semula',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    }

    // ── SWEETALERT2: HANTAR PENYATA TAHUNAN UNTUK AUDIT ──
    const btnHantarPenyataTahunan = document.getElementById('btnHantarPenyataTahunan');
    if (btnHantarPenyataTahunan) {
        btnHantarPenyataTahunan.addEventListener('click', function (e) {
            e.preventDefault();
            const form = document.getElementById('formHantarPenyataTahunan');
            const tahun = this.dataset.tahun || '';

            Swal.fire({
                title: 'Hantar Penyata Tahunan?',
                html: `Adakah anda pasti mahu menghantar <strong>Penyata Kewangan Tahunan Tahun ${tahun}</strong> untuk semakan Pengerusi dan Pemeriksa Kira-Kira (Audit AGM)?`,
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Ya, Hantar Sekarang',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    }
});
</script>

@if(request('modal') === 'akaun-bank' || $errors->has('nama_bank') || $errors->has('no_akaun_bank') || $errors->has('alamat_bank') || $errors->has('tarikh_pembukaan_akaun'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalAkaunBank');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
});
</script>
@endif

{{-- SWEETALERT2 CDN --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- SWEETALERT2 FLASH NOTIFICATIONS (SUCCESS / ERROR) --}}
@if(session('success'))
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berjaya!',
        text: {!! json_encode(session('success')) !!},
        timer: 3500,
        showConfirmButton: true,
        confirmButtonColor: '#10b981'
    });
</script>
@endif

@if(session('error'))
<script>
    Swal.fire({
        icon: 'error',
        title: 'Ralat!',
        text: {!! json_encode(session('error')) !!},
        confirmButtonColor: '#ef4444'
    });
</script>
@endif
@endsection