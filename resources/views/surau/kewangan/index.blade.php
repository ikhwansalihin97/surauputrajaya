@extends('layouts.app')
@section('content')
<div class="container py-4">
    @include('surau._pemilih')
    @php
        $bulanAdaRekod = ((float) $bulanPendapatan + (float) $bulanPerbelanjaan) > 0;
        $bolehTutupAkaun = $bulanDipilih !== 'semua' && $bulanAdaRekod && !$isBulanDipilihTerkunci;
    @endphp

    {{-- HERO HEADER --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 54px; height: 54px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-wallet fa-lg"></i>
                </div>
                <div>
                    <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size:0.72rem; letter-spacing:0.05em;">
                        <i class="fa-solid fa-coins me-1"></i> MODUL KEWANGAN & BUKU TUNAI
                    </div>
                    <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50">
                        Sesi Semasa: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Direkod' }}</strong>
                        &bull; Baki Bersih Semasa: <span class="badge bg-white text-primary fw-bold ms-1">RM {{ number_format($bakiSemasa, 2) }}</span>
                    </div>
                </div>
            </div>
            <!-- <div class="d-flex flex-wrap gap-2">
                @if($mesyuaratBil2 && $mesyuaratBil2->laporan_kewangan_path)
                    <a href="{{ route('surau.kewangan.penyata.pdf', $mesyuaratBil2->id) }}" target="_blank" class="btn btn-light btn-sm fw-bold shadow-sm">
                        <i class="fa-solid fa-file-pdf text-danger me-1"></i> Penyata Rasmi PDF
                    </a>
                @endif
                <button type="button" class="btn btn-warning text-dark btn-sm fw-bold shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#modalTambahTransaksi">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Transaksi
                </button>
                <button type="button" class="btn btn-light btn-sm fw-bold shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#modalTutupAkaun"
                        {{ $bolehTutupAkaun ? '' : 'disabled' }}
                        title="{{ $bolehTutupAkaun ? 'Tutup akaun bulan ' . $bulanDipilih . ' dan hantar kepada Pengerusi' : 'Pilih bulan yang mempunyai rekod dan belum dihantar' }}">
                    <i class="fa-solid fa-lock me-1"></i> Tutup Akaun &amp; Hantar
                </button>
            </div> -->
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    {{-- ALIRAN KERJA KEWANGAN (PANDUAN LANGKAH SISTEM) --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small fw-bold text-uppercase text-muted" style="letter-spacing:0.05em;">
                    <i class="fa-solid fa-diagram-project me-1 text-primary"></i> Aliran Kerja Pengurusan Kewangan Surau
                </span>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle small">
                    Kawalan 4-Peringkat JAWI
                </span>
            </div>
            <div class="row g-2 text-center small">
                <div class="col-6 col-md">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-1 me-1"></i> Buku Tunai</div>
                        <div class="text-muted" style="font-size:0.75rem;">Rekod transaksi &amp; resit harian</div>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-2 me-1"></i> Aliran Bulanan</div>
                        <div class="text-muted" style="font-size:0.75rem;">Disahkan oleh Pengerusi</div>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-3 me-1"></i> Penyata Bank</div>
                        <div class="text-muted" style="font-size:0.75rem;">Muat naik salinan bank rasmi</div>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-4 me-1"></i> Dwi-Pemeriksa</div>
                        <div class="text-muted" style="font-size:0.75rem;">Audit Bebas (2/2 Pemeriksa)</div>
                    </div>
                </div>
                <div class="col-12 col-md">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-5 me-1"></i> AGM &amp; JAWI</div>
                        <div class="text-muted" style="font-size:0.75rem;">Pembentangan &amp; Kelulusan Rasmi</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KPI RINGKASAN BUKU TUNAI --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Jumlah Pendapatan</span>
                        <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-arrow-down-left"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 text-success">RM {{ number_format($totalPendapatan, 2) }}</h4>
                    <small class="text-muted">Keseluruhan kutipan &amp; derma</small>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #dc2626 !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Jumlah Perbelanjaan</span>
                        <div class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger">
                            <i class="fa-solid fa-arrow-up-right"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 text-danger">RM {{ number_format($totalPerbelanjaan, 2) }}</h4>
                    <small class="text-muted">Keseluruhan kos &amp; utiliti</small>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Baki Bersih Semasa</span>
                        <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 {{ $bakiSemasa >= 0 ? 'text-primary' : 'text-danger' }}">
                        RM {{ number_format($bakiSemasa, 2) }}
                    </h4>
                    <small class="text-muted">Baki di tangan &amp; akaun bank</small>
                </div>
            </div>
        </div>
    </div>

    {{-- ACTION BAR KEWANGAN --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md">
                    <div class="small fw-bold text-dark">
                        <i class="fa-solid fa-bolt text-warning me-1"></i>Tindakan Kewangan
                    </div>
                    <small class="text-muted">Akses pantas untuk urusan kewangan semasa.</small>
                </div>
                <div class="col-12 col-md-auto">
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        {{-- 1. MUAT NAIK PENYATA BANK --}}
                        <button type="button"
                                class="btn btn-outline-primary btn-sm fw-semibold"
                                data-bs-toggle="modal"
                                data-bs-target="#modalPenyataBank">
                            <i class="fa-solid fa-upload me-1"></i> Muat Naik Penyata Bank
                        </button>

                        {{-- 2. TAMBAH TRANSAKSI --}}
                        <button type="button"
                                class="btn btn-outline-primary btn-sm fw-bold"
                                data-bs-toggle="modal"
                                data-bs-target="#modalTambahTransaksi">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Transaksi
                        </button>

                        {{-- 3. PENYATA RASMI PDF (AGM / PRA-AGM) --}}
                        <a href="{{ $mesyuaratBil2 ? route('surau.kewangan.penyata.pdf', $mesyuaratBil2->id) : route('surau.kewangan.penyata.pdf_tahunan', ['tahun' => $tahunSemasa]) }}"
                           target="_blank"
                           class="btn btn-outline-danger btn-sm fw-bold">
                            <i class="fa-solid fa-file-pdf me-1"></i> Penyata Rasmi PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- NAVIGASI TAB UTAMA (4 TAB) --}}
    <ul class="nav nav-pills nav-fill gap-2 p-1 bg-white rounded-3 shadow-sm mb-4 border" id="kewanganTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold py-2 {{ $tabAktif === 'penyata_bank' ? 'active' : '' }}" 
                    id="tab-penyata-bank-btn" data-bs-toggle="pill" data-bs-target="#tab-penyata-bank" type="button" role="tab">
                <i class="fa-solid fa-building-columns me-2"></i> 1. Penyata Bank Bulanan
                @if($penyataBankList->isNotEmpty())
                    <span class="badge bg-primary-subtle text-primary ms-1">{{ $penyataBankList->count() }} Fail</span>
                @endif
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold py-2 {{ $tabAktif === 'buku_tunai' ? 'active' : '' }}" 
                    id="tab-buku-tunai-btn" data-bs-toggle="pill" data-bs-target="#tab-buku-tunai" type="button" role="tab">
                <i class="fa-solid fa-book-open me-2"></i> 2. Lejar Buku Tunai
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold py-2 {{ $tabAktif === 'aliran' ? 'active' : '' }}" 
                    id="tab-aliran-btn" data-bs-toggle="pill" data-bs-target="#tab-aliran" type="button" role="tab">
                <i class="fa-solid fa-calendar-check me-2"></i> 3. Laporan Aliran Bulanan
                @php $jumlahBulan = $bulanAliranTersedia->flatten()->count(); @endphp
                @if($jumlahBulan > 0)
                    <span class="badge bg-secondary-subtle text-dark ms-1">{{ $jumlahBulan }} Bulan</span>
                @endif
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold py-2 {{ $tabAktif === 'penyata' || $tabAktif === 'agm' ? 'active' : '' }}" 
                    id="tab-penyata-btn" data-bs-toggle="pill" data-bs-target="#tab-penyata" type="button" role="tab">
                <i class="fa-solid fa-file-invoice-dollar me-2"></i> 4. Penyata Tahunan (AGM Bil. 2)
                @if($mesyuaratBil2 && $mesyuaratBil2->isLengkapAuditDwiPemeriksa())
                    <span class="badge bg-success ms-1">Lengkap 2/2</span>
                @endif
            </button>
        </li>
    </ul>

    {{-- KANDUNGAN TAB --}}
    <div class="tab-content" id="kewanganTabsContent">
        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- TAB 1: PENYATA BANK BULANAN & BAKI AKAUN                   --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        <div class="tab-pane fade {{ $tabAktif === 'penyata_bank' ? 'show active' : '' }}" id="tab-penyata-bank" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-building-columns text-primary me-2"></i>Muat Naik Penyata Bank &amp; Rekod Baki Akaun Bulanan
                        </h6>
                        <small class="text-muted">Bendahari perlu memuat naik salinan penyata rasmi bank dan merekod baki akaun pada setiap bulan. Maklumat ini dipaparkan dalam Penyata Kewangan Tahunan.</small>
                    </div>
                    <div>
                        <button type="button" class="btn btn-primary btn-sm fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalPenyataBank">
                            <i class="fa-solid fa-plus me-1"></i> Muat Naik Penyata Bank
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-secondary small">
                                    <th class="ps-4" style="width: 70px;">Bil.</th>
                                    <th>Bulan &amp; Tahun</th>
                                    <th>Nama Bank</th>
                                    <th>Nombor Akaun</th>
                                    <th class="text-center">Tarikh Penyata</th>
                                    <th class="text-end">Baki Akaun Penyata (RM)</th>
                                    <th class="text-center">Fail Penyata</th>
                                    <th class="text-center pe-4" style="width: 100px;">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($penyataBankList as $index => $pb)
                                    <tr>
                                        <td class="ps-4 text-muted small">{{ $index + 1 }}</td>
                                        <td class="fw-bold text-dark">
                                            @if($pb->bulan_tahun)
                                                <i class="fa-regular fa-calendar text-primary me-1"></i>
                                                {{ \Carbon\Carbon::createFromFormat('Y-m', $pb->bulan_tahun)->locale('ms')->translatedFormat('F Y') }}
                                            @elseif($pb->tarikh_penyata)
                                                {{ \Carbon\Carbon::parse($pb->tarikh_penyata)->locale('ms')->translatedFormat('F Y') }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $pb->nama_bank }}</td>
                                        <td class="font-monospace small">{{ $pb->no_akaun }}</td>
                                        <td class="text-center">
                                            {{ $pb->tarikh_penyata ? \Carbon\Carbon::parse($pb->tarikh_penyata)->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="text-end fw-bold text-success">
                                            RM {{ number_format($pb->baki_penyata, 2) }}
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('surau.kewangan.penyata_bank.download', $pb->id) }}" target="_blank" class="btn btn-sm btn-outline-danger py-1 px-2">
                                                <i class="fa-solid fa-file-pdf me-1"></i> Lihat Fail
                                            </a>
                                        </td>
                                        <td class="text-center pe-4">
                                            <form action="{{ route('surau.kewangan.penyata_bank.destroy', $pb->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Adakah anda pasti untuk memadam rekod penyata bank {{ $pb->nama_bank }} ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger p-1" title="Padam Penyata Bank">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-file-invoice-dollar fa-3x mb-3 text-secondary opacity-50"></i>
                                            <div class="fw-semibold">Belum ada penyata bank yang dimuat naik.</div>
                                            <small class="d-block mt-1">Sila klik butang <strong>Muat Naik Penyata Bank</strong> untuk memuat naik salinan penyata bulanan.</small>
                                            <button type="button" class="btn btn-sm btn-outline-primary mt-3" data-bs-toggle="modal" data-bs-target="#modalPenyataBank">
                                                <i class="fa-solid fa-upload me-1"></i> Muat Naik Sekarang
                                            </button>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- TAB 1: LEJAR BUKU TUNAI DIGITAL (SUSUNAN SIDEBAR KIRI)    --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        <div class="tab-pane fade {{ $tabAktif === 'buku_tunai' ? 'show active' : '' }}" id="tab-buku-tunai" role="tabpanel">
            <div class="row g-4 align-items-start">
                
                {{-- LAJUR KIRI: NAVIGASI TAB MENGIKUT BULAN --}}
                <div class="col-12 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-3 sticky-lg-top" style="top: 1.5rem; z-index: 10;">
                        <div class="card-header bg-white py-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="fa-solid fa-calendar-days text-primary me-2"></i>Bulan ({{ date('Y') }})
                                </h6>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">
                                    {{ $bulanDenganData->count() }} berdata
                                </span>
                            </div>
                            <small class="text-muted d-block" style="font-size: 0.78rem;">Pilih bulan untuk tapis lejar</small>
                        </div>
                        <div class="card-body p-2">
                            @php
                                $namaBulan = [
                                    '01' => 'Januari', '02' => 'Februari', '03' => 'Mac',
                                    '04' => 'April', '05' => 'Mei', '06' => 'Jun',
                                    '07' => 'Julai', '08' => 'Ogos', '09' => 'September',
                                    '10' => 'Oktober', '11' => 'November', '12' => 'Disember',
                                ];
                            @endphp
                            <div class="nav nav-pills flex-row flex-lg-column gap-1" role="tablist" aria-label="Bulan Buku Tunai">
                                @foreach($bulanTabBukuTunai as $bulanTab)
                                    @php $isAktif = ($bulanDipilih === $bulanTab); @endphp
                                    @if($bulanDenganData->has($bulanTab))
                                        <a href="{{ route('surau.kewangan.index', array_filter(['tab' => 'buku_tunai', 'bulan' => $bulanTab, 'jenis' => $jenisDipilih])) }}"
                                           class="nav-link d-flex align-items-center justify-content-between px-3 py-2 {{ $isAktif ? 'active fw-bold shadow-sm' : 'text-secondary hover-bg-light' }}"
                                           aria-current="{{ $isAktif ? 'page' : 'false' }}">
                                            <span>
                                                <i class="fa-regular fa-calendar me-2 {{ $isAktif ? 'text-white' : 'text-primary' }}"></i>
                                                {{ $namaBulan[substr($bulanTab, 5, 2)] }}
                                            </span>
                                            @if($isAktif)
                                                <i class="fa-solid fa-chevron-right small d-none d-lg-inline"></i>
                                            @endif
                                        </a>
                                    @else
                                        <span class="nav-link d-flex align-items-center justify-content-between px-3 py-2 text-muted opacity-50 disabled"
                                              aria-disabled="true"
                                              title="Tiada transaksi untuk bulan {{ $namaBulan[substr($bulanTab, 5, 2)] }}">
                                            <span>
                                                <i class="fa-regular fa-calendar me-2"></i>
                                                {{ $namaBulan[substr($bulanTab, 5, 2)] }}
                                            </span>
                                            <i class="fa-solid fa-lock small"></i>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- LAJUR KANAN: KAD JADUAL LEJAR TRANSAKSI --}}
                <div class="col-12 col-lg-9">
                    <div class="card border-0 shadow-sm rounded-3 mb-4">
                        <div class="card-header bg-white py-3 border-0">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                <div>
                                    <h6 class="fw-bold mb-1 text-dark">
                                        <i class="fa-solid fa-list-check text-primary me-2"></i>Senarai Transaksi Buku Tunai
                                        @if($bulanDipilih !== 'semua')
                                            <span class="badge bg-primary-subtle text-primary ms-1">
                                                {{ $namaBulan[substr($bulanDipilih, 5, 2)] ?? $bulanDipilih }} {{ substr($bulanDipilih, 0, 4) }}
                                            </span>
                                        @endif
                                    </h6>
                                    <small class="text-muted">Semua rekod penerimaan wang dan pembayaran rasmi surau.</small>
                                </div>
                                {{-- PENAPIS --}}
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <form method="GET" action="{{ route('surau.kewangan.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
                                        <input type="hidden" name="tab" value="buku_tunai">
                                        <input type="hidden" name="bulan" value="{{ $bulanDipilih }}">
                                        <div>
                                            <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="">Semua Jenis</option>
                                                <option value="PENDAPATAN" {{ $jenisDipilih === 'PENDAPATAN' ? 'selected' : '' }}>Pendapatan Sahaja</option>
                                                <option value="PERBELANJAAN" {{ $jenisDipilih === 'PERBELANJAAN' ? 'selected' : '' }}>Perbelanjaan Sahaja</option>
                                            </select>
                                        </div>
                                    </form>
                                    <!-- <button type="button" class="btn btn-primary btn-sm fw-bold shadow-sm"
                                            data-bs-toggle="modal" data-bs-target="#modalTambahTransaksi">
                                        <i class="fa-solid fa-plus me-1"></i> Tambah Transaksi
                                    </button> -->
                                    <div class="col-12 col-md-auto">
                                        <button type="button" class="btn btn-warning btn-sm fw-bold w-100"
                                                data-bs-toggle="modal" data-bs-target="#modalTutupAkaun"
                                                {{ $bolehTutupAkaun ? '' : 'disabled' }}
                                                title="{{ $bolehTutupAkaun ? 'Transaksi bulanan sedia untuk dihantar kepada Pengerusi' : 'Bulan ini belum mempunyai rekod atau telah dihantar' }}">
                                            <i class="fa-solid fa-lock me-1"></i>Transaksi Bulanan Sedia Untuk Disemak
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr class="text-secondary small">
                                            <th class="ps-3" style="width: 110px;">Tarikh</th>
                                            <th style="width: 125px;">Jenis</th>
                                            <th>Kategori &amp; Keterangan</th>
                                            <th style="width: 150px;">No. Resit / Lampiran</th>
                                            <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                                            <th style="width: 140px;">Status Pengerusi</th>
                                            <th class="text-center pe-3" style="width: 80px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($transaksiList as $t)
                                            <tr>
                                                <td class="ps-3 fw-semibold text-secondary small">
                                                    {{ $t->tarikh ? $t->tarikh->format('d/m/Y') : '-' }}
                                                </td>
                                                <td>
                                                    @if($t->jenis === 'PENDAPATAN')
                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                                                            <i class="fa-solid fa-arrow-down-left me-1"></i>Pendapatan
                                                        </span>
                                                    @else
                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">
                                                            <i class="fa-solid fa-arrow-up-right me-1"></i>Perbelanjaan
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="small text-dark">{{ $t->kategori }}</div>
                                                    <div class="small text-muted">{{ $t->keterangan }}</div>
                                                </td>
                                                <td>
                                                    @if($t->no_resit_baucar)
                                                        <div class="small text-secondary fw-semibold font-monospace">{{ $t->no_resit_baucar }}</div>
                                                    @else
                                                        <span class="text-muted small">-</span>
                                                    @endif
                                                    @if($t->fail_resit_path)
                                                        <a href="{{ asset('storage/' . $t->fail_resit_path) }}" target="_blank" class="badge bg-light text-primary border text-decoration-none mt-1">
                                                            <i class="fa-solid fa-paperclip me-1"></i>Lihat Fail
                                                        </a>
                                                    @endif
                                                </td>
                                                <td class="text-end fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                                    {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                                                </td>
                                                <td>
                                                    @if($t->status_pengesahan_pengerusi === 'DISAHKAN')
                                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Disahkan</span>
                                                    @elseif($t->status_pengesahan_pengerusi === 'MENUNGGU')
                                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu</span>
                                                    @elseif($t->status_pengesahan_pengerusi === 'KUIRI')
                                                        <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri</span>
                                                    @else
                                                        <span class="badge bg-secondary-subtle text-dark">Draf</span>
                                                    @endif
                                                </td>
                                                <td class="text-center pe-3">
                                                    @if($t->status_pengesahan_pengerusi !== 'DISAHKAN')
                                                        <form action="{{ route('surau.kewangan.transaksi.destroy', $t->id) }}" method="POST" onsubmit="return confirm('Adakah anda pasti untuk memadam transaksi ini?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Padam Transaksi">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <i class="fa-solid fa-lock text-muted" title="Telah disahkan oleh Pengerusi, tidak boleh dipadam."></i>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-5 text-muted">
                                                    <i class="fa-solid fa-receipt fa-2x mb-2 d-block text-secondary opacity-50"></i>
                                                    Tiada rekod transaksi bagi bulan atau penapis yang dipilih. Sila klik <strong>Tambah Transaksi</strong> untuk mula merekod.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @if($transaksiList->hasPages())
                            <div class="card-footer bg-white border-0 py-3">
                                {{ $transaksiList->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- TAB 2: LAPORAN ALIRAN BULANAN (PENGESAHAN PENGERUSI)      --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        <div class="tab-pane fade {{ $tabAktif === 'aliran' ? 'show active' : '' }}" id="tab-aliran" role="tabpanel">
            @if($bulanAliranTersedia->isEmpty())
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-body p-3">
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-calendar-xmark fa-2x mb-2 d-block text-secondary opacity-50"></i>
                            <div class="fw-semibold">Belum ada akaun bulanan yang ditutup untuk semakan.</div>
                            <small class="d-block mt-2">Rekod transaksi hanya akan muncul di sini selepas Bendahari menekan <strong>Transaksi Bulanan Sedia Untuk Disemak</strong> dalam tab Buku Tunai.</small>
                            <a href="{{ route('surau.kewangan.index', ['tab' => 'buku_tunai', 'bulan' => date('Y-m')]) }}" class="btn btn-sm btn-outline-primary mt-3">
                                <i class="fa-solid fa-book-open me-1"></i> Ke Buku Tunai
                            </a>
                        </div>
                    </div>
                </div>
            @else
                @php
                    // Susun tahun secara menurun supaya tahun paling terkini berada di atas sekali
                    $senaraiTahunAliran = $bulanAliranTersedia->sortKeysDesc();
                    $tahunTerkini = $senaraiTahunAliran->keys()->first();
                @endphp

                <div class="row g-4 align-items-start">
                    {{-- SIDEBAR KIRI: SENARAI TAHUN (TERKINI DI ATAS) --}}
                    <div class="col-12 col-lg-3">
                        <div class="card border-0 shadow-sm rounded-3 sticky-lg-top" style="top: 1.5rem; z-index: 10;">
                            <div class="card-header bg-white py-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h6 class="fw-bold mb-0 text-dark">
                                        <i class="fa-solid fa-calendar-days text-primary me-2"></i>Tahun Aliran
                                    </h6>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">
                                        {{ $senaraiTahunAliran->count() }}
                                    </span>
                                </div>
                                <small class="text-muted d-block" style="font-size: 0.78rem;">Tahun terkini di atas</small>
                            </div>
                            <div class="card-body p-2">
                                <div class="nav nav-pills flex-row flex-lg-column gap-1" id="aliranTahunTabs" role="tablist" aria-orientation="vertical">
                                    @foreach($senaraiTahunAliran as $tahun => $bulanList)
                                        @php
                                            $isAktifTahun = ((string) $tahun === (string) $tahunTerkini);
                                            $tabId = 'aliran-tahun-' . $tahun;
                                            $disahkanCount = $bulanList->filter(fn($b) => optional($senaraiPengesahanAliran->get($b->bulan))->status === 'DISAHKAN')->count();
                                            $totalBulanTahun = $bulanList->count();
                                        @endphp
                                        <button class="nav-link d-flex align-items-center justify-content-between px-3 py-2 text-start {{ $isAktifTahun ? 'active fw-bold shadow-sm' : 'text-secondary hover-bg-light' }}"
                                                id="{{ $tabId }}-tab"
                                                data-bs-toggle="pill"
                                                data-bs-target="#{{ $tabId }}-pane"
                                                type="button"
                                                role="tab"
                                                aria-controls="{{ $tabId }}-pane"
                                                aria-selected="{{ $isAktifTahun ? 'true' : 'false' }}">
                                            <span>
                                                <i class="fa-regular fa-calendar me-2 {{ $isAktifTahun ? 'text-white' : 'text-primary' }}"></i>
                                                Tahun {{ $tahun }}
                                            </span>
                                            <span class="badge rounded-pill {{ $isAktifTahun ? 'bg-white text-primary' : ($disahkanCount === $totalBulanTahun ? 'bg-success-subtle text-success' : 'bg-light text-secondary border') }}" style="font-size: 0.72rem;">
                                                {{ $disahkanCount }}/{{ $totalBulanTahun }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- KANDUNGAN KANAN: RINGKASAN TAHUN & JADUAL BULANAN --}}
                    <div class="col-12 col-lg-9">
                        <div class="tab-content" id="aliranTahunTabContent">
                            @foreach($senaraiTahunAliran as $tahun => $bulanList)
                                @php
                                    $isAktifTahun   = ((string) $tahun === (string) $tahunTerkini);
                                    $tabId          = 'aliran-tahun-' . $tahun;
                                    $tahunMasuk     = $bulanList->sum('total_masuk');
                                    $tahunKeluar    = $bulanList->sum('total_keluar');
                                    $tahunBaki      = $tahunMasuk - $tahunKeluar;
                                    $tahunBulanCount = $bulanList->count();
                                    $disahkanCount  = $bulanList->filter(fn($b) => optional($senaraiPengesahanAliran->get($b->bulan))->status === 'DISAHKAN')->count();
                                @endphp

                                <div class="tab-pane fade {{ $isAktifTahun ? 'show active' : '' }}"
                                    id="{{ $tabId }}-pane"
                                    role="tabpanel"
                                    aria-labelledby="{{ $tabId }}-tab">

                                    <div class="card border-0 shadow-sm rounded-3 mb-4">
                                        <div class="card-header bg-white py-3 border-bottom">
                                            {{-- BARIS ATAS: TAJUK & STATUS PENGESAHAN --}}
                                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-3">
                                                <div>
                                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                        <h6 class="fw-bold mb-0 text-dark">
                                                            <i class="fa-solid fa-calendar-check text-primary me-2"></i>Laporan Aliran Tunai Bulanan — Tahun {{ $tahun }}
                                                        </h6>
                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">
                                                            {{ $tahunBulanCount }} Bulan Direkod
                                                        </span>
                                                    </div>
                                                    <small class="text-muted">
                                                        Ringkasan aliran tunai bulanan yang dihantar oleh Bendahari untuk semakan dan pengesahan berkala Pengerusi.
                                                    </small>
                                                </div>

                                                <div class="text-nowrap">
                                                    @if($disahkanCount === $tahunBulanCount)
                                                        <span class="badge bg-success px-2.5 py-1.5">
                                                            <i class="fa-solid fa-circle-check me-1"></i>{{ $disahkanCount }}/{{ $tahunBulanCount }} Disahkan
                                                        </span>
                                                    @elseif($disahkanCount > 0)
                                                        <span class="badge bg-warning text-dark px-2.5 py-1.5">
                                                            <i class="fa-solid fa-clock me-1"></i>{{ $disahkanCount }}/{{ $tahunBulanCount }} Disahkan
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary-subtle text-dark border px-2.5 py-1.5">
                                                            Belum Disahkan
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- BARIS BAWAH: RINGKASAN KEWANGAN TAHUNAN --}}
                                            <div class="row g-2 bg-light rounded-3 p-2 border small text-nowrap">
                                                <div class="col-12 col-sm-4">
                                                    <div class="px-2 py-1">
                                                        <span class="text-muted me-1"><i class="fa-solid fa-arrow-down text-success"></i> Masuk:</span>
                                                        <strong class="text-success">RM {{ number_format($tahunMasuk, 2) }}</strong>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-sm-4">
                                                    <div class="px-2 py-1 border-sm-start">
                                                        <span class="text-muted me-1"><i class="fa-solid fa-arrow-up text-danger"></i> Keluar:</span>
                                                        <strong class="text-danger">RM {{ number_format($tahunKeluar, 2) }}</strong>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-sm-4">
                                                    <div class="px-2 py-1 border-sm-start">
                                                        <span class="text-muted me-1"><i class="fa-solid fa-scale-balanced text-primary"></i> Baki:</span>
                                                        <strong class="{{ $tahunBaki >= 0 ? 'text-primary' : 'text-danger' }}">
                                                            RM {{ number_format($tahunBaki, 2) }}
                                                        </strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-hover align-middle mb-0 text-nowrap">
                                                    <thead class="table-light">
                                                        <tr class="text-secondary small">
                                                            <th class="ps-4">Bulan</th>
                                                            <th class="text-center">Bil. Rekod</th>
                                                            <th class="text-end">Masuk (RM)</th>
                                                            <th class="text-end">Keluar (RM)</th>
                                                            <th class="text-end">Baki (RM)</th>
                                                            <th>Status Pengerusi</th>
                                                            <th class="text-end pe-3">Tindakan</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($bulanList as $b)
                                                            @php
                                                                $pengesahan = $senaraiPengesahanAliran->get($b->bulan);
                                                                $bakiBulan = (float)$b->total_masuk - (float)$b->total_keluar;
                                                            @endphp
                                                            <tr>
                                                                <td class="ps-4 fw-bold text-dark">
                                                                    <i class="fa-regular fa-calendar text-primary me-2"></i>
                                                                    {{ \Carbon\Carbon::createFromFormat('Y-m', $b->bulan)->locale('ms')->translatedFormat('F Y') }}
                                                                </td>
                                                                <td class="text-center">
                                                                    <span class="badge bg-light text-secondary border">{{ $b->total_transaksi }} rekod</span>
                                                                </td>
                                                                <td class="text-end text-success fw-bold">
                                                                    +RM {{ number_format($b->total_masuk, 2) }}
                                                                </td>
                                                                <td class="text-end text-danger fw-bold">
                                                                    -RM {{ number_format($b->total_keluar, 2) }}
                                                                </td>
                                                                <td class="text-end fw-bold {{ $bakiBulan >= 0 ? 'text-primary' : 'text-danger' }}">
                                                                    RM {{ number_format($bakiBulan, 2) }}
                                                                </td>
                                                                <td>
                                                                    @if($pengesahan && $pengesahan->status === 'DISAHKAN')
                                                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Disahkan</span>
                                                                    @elseif($pengesahan && $pengesahan->status === 'MENUNGGU')
                                                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu</span>
                                                                    @elseif($pengesahan && $pengesahan->status === 'KUIRI')
                                                                        <span class="badge bg-danger" title="{{ $pengesahan->catatan }}">
                                                                            <i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri
                                                                        </span>
                                                                        @if($pengesahan->catatan)
                                                                            <i class="fa-regular fa-comment-dots text-danger ms-1"
                                                                            title="Catatan Kuiri: {{ $pengesahan->catatan }}"
                                                                            style="cursor: help;"></i>
                                                                        @endif
                                                                    @else
                                                                        <span class="badge bg-secondary-subtle text-dark">Draf</span>
                                                                    @endif
                                                                </td>
                                                                <td class="text-end pe-3">
                                                                    <div class="d-inline-flex align-items-center gap-1">
                                                                        <a href="{{ route('surau.kewangan.index', ['tab' => 'buku_tunai', 'bulan' => $b->bulan]) }}"
                                                                        class="btn btn-sm btn-outline-secondary"
                                                                        title="Lihat Buku Tunai Bulan Ini">
                                                                            <i class="fa-solid fa-magnifying-glass"></i>
                                                                        </a>

                                                                        <a href="{{ route('surau.kewangan.aliran.pdf', $b->bulan) }}"
                                                                        target="_blank"
                                                                        class="btn btn-sm btn-outline-danger"
                                                                        title="Cetak / Papar Laporan Aliran PDF">
                                                                            <i class="fa-solid fa-file-pdf"></i>
                                                                        </a>

                                                                        @if(!$pengesahan || $pengesahan->status === 'KUIRI' || $pengesahan->status === 'DRAF')
                                                                            <form action="{{ route('surau.kewangan.aliran.hantar') }}" method="POST" class="d-inline m-0">
                                                                                @csrf
                                                                                <input type="hidden" name="bulan" value="{{ $b->bulan }}">
                                                                                <button type="submit"
                                                                                        class="btn btn-sm btn-outline-success fw-semibold"
                                                                                        onclick="return confirm('Hantar laporan aliran tunai {{ $b->bulan }} kepada Pengerusi?');">
                                                                                    <i class="fa-solid fa-paper-plane me-1"></i> Hantar
                                                                                </button>
                                                                            </form>
                                                                        @elseif($pengesahan->status === 'MENUNGGU')
                                                                            <span class="btn btn-sm btn-light border text-muted disabled">
                                                                                <i class="fa-solid fa-hourglass-half me-1"></i> Dihantar
                                                                            </span>
                                                                        @else
                                                                            <span class="btn btn-sm btn-light border text-success disabled">
                                                                                <i class="fa-solid fa-check me-1"></i> Selesai
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- TAB 4: PENYATA TAHUNAN & AUDIT AGM (BILANGAN 2)           --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        <div class="tab-pane fade {{ $tabAktif === 'penyata' || $tabAktif === 'agm' ? 'show active' : '' }}" id="tab-penyata" role="tabpanel">
            
            {{-- KAD RINGKASAN & BUTANG CETAK PDF (TERSEDIA WALAUPUN TIADA AGM 2) --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left: 4px solid #1e40af !important;">
                <div class="card-header bg-white py-3 border-0">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark">
                                <i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i>Penyata Pendapatan &amp; Perbelanjaan Tahunan (Tahun {{ $tahunSemasa }})
                            </h6>
                            <small class="text-muted">Paparan ringkasan kewangan tahunan surau dan persediaan dokumen rasmi bagi Mesyuarat Agung Tahunan (AGM Bil. 2).</small>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ $mesyuaratBil2 ? route('surau.kewangan.penyata.pdf', $mesyuaratBil2->id) : route('surau.kewangan.penyata.pdf_tahunan', ['tahun' => $tahunSemasa]) }}" 
                               target="_blank" 
                               class="btn btn-danger btn-sm shadow-sm fw-bold">
                                <i class="fa-solid fa-file-pdf me-1"></i> Cetak / Jana Penyata Rasmi PDF
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4 pt-0">
                    {{-- JADUAL RINGKASAN FORM PENYATA TAHUNAN --}}
                    <div class="row g-4">
                        {{-- 1. PENDAPATAN MENGIKUT KATEGORI --}}
                        <div class="col-12 col-lg-6">
                            <div class="border rounded-3 p-3 bg-light-subtle h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                    <h6 class="fw-bold text-success mb-0">
                                        <i class="fa-solid fa-arrow-down-left me-1"></i>A. Kategori Pendapatan ({{ $tahunSemasa }})
                                    </h6>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                                        RM {{ number_format($dataPenyataTahunan['totalPendapatan'], 2) }}
                                    </span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead>
                                            <tr class="text-muted small">
                                                <th>Kategori</th>
                                                <th class="text-end">Jumlah (RM)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($dataPenyataTahunan['pendapatanByKategori'] as $itemP)
                                                <tr>
                                                    <td>{{ $itemP->kategori }}</td>
                                                    <td class="text-end fw-semibold">{{ number_format($itemP->total, 2) }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted small py-3">Tiada rekod pendapatan direkodkan bagi tahun ini.</td>
                                                </tr>
                                            @endforelse
                                            <tr class="table-light fw-bold">
                                                <td>JUMLAH PENDAPATAN (A):</td>
                                                <td class="text-end text-success">RM {{ number_format($dataPenyataTahunan['totalPendapatan'], 2) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- 2. PERBELANJAAN MENGIKUT KATEGORI --}}
                        <div class="col-12 col-lg-6">
                            <div class="border rounded-3 p-3 bg-light-subtle h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                    <h6 class="fw-bold text-danger mb-0">
                                        <i class="fa-solid fa-arrow-up-right me-1"></i>B. Kategori Perbelanjaan ({{ $tahunSemasa }})
                                    </h6>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">
                                        RM {{ number_format($dataPenyataTahunan['totalPerbelanjaan'], 2) }}
                                    </span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead>
                                            <tr class="text-muted small">
                                                <th>Kategori</th>
                                                <th class="text-end">Jumlah (RM)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($dataPenyataTahunan['perbelanjaanByKategori'] as $itemK)
                                                <tr>
                                                    <td>{{ $itemK->kategori }}</td>
                                                    <td class="text-end fw-semibold">{{ number_format($itemK->total, 2) }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted small py-3">Tiada rekod perbelanjaan direkodkan bagi tahun ini.</td>
                                                </tr>
                                            @endforelse
                                            <tr class="table-light fw-bold">
                                                <td>JUMLAH PERBELANJAAN (B):</td>
                                                <td class="text-end text-danger">RM {{ number_format($dataPenyataTahunan['totalPerbelanjaan'], 2) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- 3. KAD IMBANGAN BERSIH & BAKI BANK --}}
                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-light d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                <div>
                                    <div class="small text-muted fw-bold text-uppercase">Lebihan / (Kurangan) Bersih Tahun {{ $tahunSemasa }} (A - B)</div>
                                    <h3 class="fw-bold mb-0 {{ $dataPenyataTahunan['lebihanKurangan'] >= 0 ? 'text-primary' : 'text-danger' }}">
                                        RM {{ number_format($dataPenyataTahunan['lebihanKurangan'], 2) }}
                                    </h3>
                                </div>
                                <div class="text-md-end">
                                    <div class="small text-muted fw-bold text-uppercase">Baki Penyata Bank Terkini</div>
                                    <h4 class="fw-bold mb-0 text-success">
                                        RM {{ number_format($dataPenyataTahunan['penyataBank']->baki_penyata ?? 0, 2) }}
                                    </h4>
                                    <small class="text-muted">
                                        {{ $dataPenyataTahunan['penyataBank'] ? $dataPenyataTahunan['penyataBank']->nama_bank . ' (' . $dataPenyataTahunan['penyataBank']->no_akaun . ')' : 'Belum dimuat naik' }}
                                    </small>
                                </div>
                            </div>
                        </div>

                        {{-- 4. MAKLUMAT BAKI PENYATA BANK BULANAN --}}
                        @if(!empty($dataPenyataTahunan['senaraiPenyataBankTahun']) && $dataPenyataTahunan['senaraiPenyataBankTahun']->isNotEmpty())
                            <div class="col-12">
                                <div class="border rounded-3 p-3 bg-white">
                                    <div class="fw-bold text-dark mb-2">
                                        <i class="fa-solid fa-list-numeric text-primary me-2"></i>Rekod Baki Penyata Bank Bulanan (Tahun {{ $tahunSemasa }})
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered align-middle mb-0">
                                            <thead class="table-light">
                                                <tr class="small text-secondary">
                                                    <th>Bulan</th>
                                                    <th>Nama Bank</th>
                                                    <th>No. Akaun</th>
                                                    <th class="text-center">Tarikh Penyata</th>
                                                    <th class="text-end">Baki Penyata (RM)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($dataPenyataTahunan['senaraiPenyataBankTahun'] as $pbItem)
                                                    <tr>
                                                        <td class="fw-semibold">
                                                            {{ \Carbon\Carbon::createFromFormat('Y-m', $pbItem->bulan_tahun)->locale('ms')->translatedFormat('F Y') }}
                                                        </td>
                                                        <td>{{ $pbItem->nama_bank }}</td>
                                                        <td class="font-monospace small">{{ $pbItem->no_akaun }}</td>
                                                        <td class="text-center">{{ $pbItem->tarikh_penyata ? $pbItem->tarikh_penyata->format('d/m/Y') : '-' }}</td>
                                                        <td class="text-end fw-bold text-success">RM {{ number_format($pbItem->baki_penyata, 2) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- BAHAGIAN AUDIT & PENGESAHAN AGM BILANGAN 2 (JIKA WUJUD) --}}
                    @if($mesyuaratBil2)
                        <div class="mt-4 pt-3 border-top">
                            <h6 class="fw-bold text-dark mb-3">
                                <i class="fa-solid fa-stamp text-primary me-2"></i>Status Pengauditan &amp; Kelulusan AGM Bil. 2
                            </h6>

                            <div class="row g-3 p-3 bg-light rounded-3 mb-3">
                                <div class="col-md-3">
                                    <div class="small fw-semibold text-muted">1. Penyata Bank Bulanan</div>
                                    <div class="mt-1">
                                        @if($penyataBankList->isNotEmpty())
                                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>{{ $penyataBankList->count() }} Fail Dimuat Naik</span>
                                        @else
                                            <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i>Wajib Dimuat Naik</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small fw-semibold text-muted">2. Pengesahan Pengerusi Surau</div>
                                    <div class="mt-1">
                                        @if($pengesahanPenyataPengerusi && $pengesahanPenyataPengerusi->status === 'DISAHKAN')
                                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Telah Disahkan</span>
                                        @elseif($pengesahanPenyataPengerusi && $pengesahanPenyataPengerusi->status === 'MENUNGGU')
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Pengerusi</span>
                                        @elseif($pengesahanPenyataPengerusi && $pengesahanPenyataPengerusi->status === 'KUIRI')
                                            <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                                        @else
                                            <span class="badge bg-secondary">Belum Dihantar</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small fw-semibold text-muted">3. Pemeriksa Kira-Kira 1</div>
                                    <div class="mt-1">
                                        @if($pengesahanPemeriksa1 && $pengesahanPemeriksa1->status === 'DIPERAKUKAN')
                                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                                        @elseif($pengesahanPemeriksa1 && $pengesahanPemeriksa1->status === 'KUIRI')
                                            <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri Audit</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Audit</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small fw-semibold text-muted">4. Pemeriksa Kira-Kira 2</div>
                                    <div class="mt-1">
                                        @if($pengesahanPemeriksa2 && $pengesahanPemeriksa2->status === 'DIPERAKUKAN')
                                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                                        @elseif($pengesahanPemeriksa2 && $pengesahanPemeriksa2->status === 'KUIRI')
                                            <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri Audit</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Audit</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pt-2">
                                <div class="small">
                                    @if($mesyuaratBil2->isLengkapAuditDwiPemeriksa())
                                        <span class="text-success fw-bold">
                                            <i class="fa-solid fa-circle-check me-1"></i>Korum Audit Lengkap (2/2 Pemeriksa). Penyata siap untuk dibentangkan dalam AGM Bil. 2 &amp; dihantar ke JAWI.
                                        </span>
                                    @elseif($pengesahanPenyataPengerusi && $pengesahanPenyataPengerusi->status === 'DISAHKAN')
                                        <span class="text-primary fw-semibold">
                                            <i class="fa-solid fa-circle-info me-1"></i>Penyata telah disahkan oleh Pengerusi. Kini dalam semakan kedua-dua Pemeriksa Kira-Kira.
                                        </span>
                                    @else
                                        <span class="text-muted">
                                            Pastikan semua rekod bulanan telah disahkan oleh Pengerusi sebelum menghantar Penyata Tahunan rasmi.
                                        </span>
                                    @endif
                                </div>
                                <form action="{{ route('surau.kewangan.penyata.hantar', $mesyuaratBil2->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm fw-bold shadow-sm" 
                                            onclick="return confirm('Adakah anda pasti untuk menjana dan menghantar Penyata Kewangan Tahunan ini kepada Pengerusi Surau untuk pengesahan?');">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Jana &amp; Hantar Penyata ke Pengerusi
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        </div>
    </div>
</div>

{{-- MODAL TAMBAH TRANSAKSI --}}
<div class="modal fade" id="modalTambahTransaksi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Rekod Transaksi Kewangan Baharu</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('surau.kewangan.transaksi.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Jenis Transaksi <span class="text-danger">*</span></label>
                        <select name="jenis" id="modal_jenis" class="form-select" onchange="tukarKategori(this.value)" required>
                            <option value="PENDAPATAN">Pendapatan (Duit Masuk)</option>
                            <option value="PERBELANJAAN">Perbelanjaan (Duit Keluar)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh <span class="text-danger">*</span></label>
                            <input type="date" name="tarikh" id="input_tarikh_transaksi" class="form-control" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required>
                            <div id="ralat_tarikh_terkunci" class="text-danger small mt-1 d-none" style="font-size: 11px;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Bulan ini (<span id="teks_bulan_terkunci"></span>) sedang dalam semakan atau telah disahkan oleh Pengerusi. Sila pilih tarikh dalam bulan yang aktif.
                            </div>
                            @if(!empty($senaraiBulanTerkunci))
                                <div class="text-muted mt-1" style="font-size: 11px;">
                                    <i class="fa-solid fa-lock text-warning me-1"></i> Bulan dikunci: 
                                    <span class="badge bg-light text-dark border">{{ implode(', ', $senaraiBulanTerkunci) }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Jumlah (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="jumlah" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori" id="modal_kategori" class="form-select" required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan / Butiran <span class="text-danger">*</span></label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Cth: Kutipan solat Jumaat minggu ke-4 / Bayaran bil elektrik TNB" required></textarea>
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

{{-- MODAL TUTUP AKAUN & HANTAR --}}
<div class="modal fade" id="modalTutupAkaun" tabindex="-1" aria-labelledby="modalTutupAkaunLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning">
                <h6 class="modal-title fw-bold" id="modalTutupAkaunLabel">
                    <i class="fa-solid fa-lock me-1"></i> Tutup Akaun Bulanan &amp; Hantar ke Pengerusi
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('surau.kewangan.aliran.hantar') }}" method="POST">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulanDipilih }}">
                <div class="modal-body">
                    <p class="mb-2">Anda akan menutup akaun bulan ini dan menghantar laporan aliran tunai kepada Pengerusi Surau.</p>
                    <div class="alert alert-warning mb-0 small">
                        <i class="fa-solid fa-calendar-check me-1"></i>
                        Bulan dipilih: <strong>{{ $bulanDipilih !== 'semua' ? \Carbon\Carbon::createFromFormat('Y-m', $bulanDipilih)->locale('ms')->translatedFormat('F Y') : 'Semua Bulan' }}</strong>
                        <br>
                        Selepas dihantar, transaksi bulan ini akan dikunci sehingga tindakan lanjut Pengerusi.
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-bold" {{ $bolehTutupAkaun ? '' : 'disabled' }}>
                        <i class="fa-solid fa-paper-plane me-1"></i> Tutup &amp; Hantar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL UPLOAD PENYATA BANK --}}
<div class="modal fade" id="modalPenyataBank" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-building-columns me-1"></i> Muat Naik Penyata Bank Bulanan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('surau.kewangan.penyata_bank.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($mesyuaratBil2)
                    <input type="hidden" name="agm_mesyuarat_id" value="{{ $mesyuaratBil2->id }}">
                @endif
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Bulan &amp; Tahun Penyata <span class="text-danger">*</span></label>
                        <select name="bulan_tahun" class="form-select" required>
                            @php
                                $tahunSemasaInt = (int) ($tahunDipilih ?? date('Y'));
                                $senaraiBulanNama = [
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
                                    5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
                                ];
                                $defaultBulanPilih = ($bulanDipilih !== 'semua' && $bulanDipilih) ? $bulanDipilih : date('Y-m');
                            @endphp
                            @for($b = 1; $b <= 12; $b++)
                                @php
                                    $bStr = sprintf('%04d-%02d', $tahunSemasaInt, $b);
                                @endphp
                                <option value="{{ $bStr }}" {{ $defaultBulanPilih === $bStr ? 'selected' : '' }}>
                                    {{ $senaraiBulanNama[$b] }} {{ $tahunSemasaInt }}
                                </option>
                            @endfor
                        </select>
                        <small class="text-muted" style="font-size: 11px;">Pilih bulan dan tahun bagi penyata bank berkenaan.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Bank <span class="text-danger">*</span></label>
                        <input type="text" name="nama_bank" class="form-control" value="{{ $surau->nama_bank }}" placeholder="Cth: Bank Islam Malaysia Berhad / Maybank" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombor Akaun Bank <span class="text-danger">*</span></label>
                        <input type="text" name="no_akaun" class="form-control" value="{{ $surau->no_akaun_bank }}" placeholder="Cth: 16018010012345" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Baki Penyata Akhir (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="baki_penyata" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh Penyata</label>
                            <input type="date" name="tarikh_penyata" class="form-control" max="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fail Salinan Penyata Bank (PDF / Scan) <span class="text-danger">*</span></label>
                        <input type="file" name="fail_penyata" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small class="text-muted" style="font-size: 11px;">Wajib muat naik salinan penyata rasmi bank (Maks 10MB) untuk semakan Pemeriksa Kira-Kira.</small>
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

<style>
    .hover-bg-light:hover {
        background-color: #f8f9fa;
        color: #0d6efd !important;
    }
</style>

<script>
const kategoriPendapatan = @json(\App\Models\SurauKewanganTransaksi::KATEGORI_PENDAPATAN);
const kategoriPerbelanjaan = @json(\App\Models\SurauKewanganTransaksi::KATEGORI_PERBELANJAAN);
const senaraiBulanTerkunci = @json($senaraiBulanTerkunci ?? []);

function semakTarikhTerkunci() {
    const inputTarikh = document.getElementById('input_tarikh_transaksi');
    const ralatDiv = document.getElementById('ralat_tarikh_terkunci');
    const teksBulan = document.getElementById('teks_bulan_terkunci');
    const btnSimpan = document.getElementById('btn_simpan_transaksi');
    if (!inputTarikh) return;

    const val = inputTarikh.value;
    if (!val) {
        if (ralatDiv) ralatDiv.classList.add('d-none');
        if (btnSimpan) btnSimpan.disabled = false;
        inputTarikh.classList.remove('is-invalid');
        return;
    }

    const bulanDipilih = val.substring(0, 7); // Format: YYYY-MM
    if (senaraiBulanTerkunci.includes(bulanDipilih)) {
        if (teksBulan) teksBulan.textContent = bulanDipilih;
        if (ralatDiv) ralatDiv.classList.remove('d-none');
        if (btnSimpan) btnSimpan.disabled = true;
        inputTarikh.classList.add('is-invalid');
    } else {
        if (ralatDiv) ralatDiv.classList.add('d-none');
        if (btnSimpan) btnSimpan.disabled = false;
        inputTarikh.classList.remove('is-invalid');
    }
}

function tukarKategori(jenis) {
    const select = document.getElementById('modal_kategori');
    if (!select) return;
    select.innerHTML = '';
    const senarai = jenis === 'PENDAPATAN' ? kategoriPendapatan : kategoriPerbelanjaan;
    senarai.forEach(k => {
        const opt = document.createElement('option');
        opt.value = k;
        opt.textContent = k;
        select.appendChild(opt);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const elJenis = document.getElementById('modal_jenis');
    if (elJenis) {
        tukarKategori(elJenis.value);
    }

    const inputTarikh = document.getElementById('input_tarikh_transaksi');
    if (inputTarikh) {
        inputTarikh.addEventListener('change', semakTarikhTerkunci);
        inputTarikh.addEventListener('input', semakTarikhTerkunci);
        semakTarikhTerkunci();
    }

    const tabButtons = document.querySelectorAll('#kewanganTabs button[data-bs-toggle="pill"]');
    tabButtons.forEach(btn => {
        btn.addEventListener('shown.bs.tab', function(e) {
            const targetId = e.target.getAttribute('data-bs-target').replace('#tab-', '');
            const url = new URL(window.location);
            url.searchParams.set('tab', targetId);
            window.history.replaceState({}, '', url);
        });
    });
});
</script>
@endsection
