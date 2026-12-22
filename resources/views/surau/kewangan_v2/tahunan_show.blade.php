@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- ── 1. HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-file-invoice-dollar me-1"></i> PENYATA KEWANGAN TAHUNAN {{ $tahun }}
                </span>
                @if($penyataTahunan->status_keseluruhan === 'LULUS_AUDIT')
                    <span class="badge bg-white text-success fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> AUDIT SELESAI DIPERAKUKAN
                    </span>
                @elseif($penyataTahunan->status_keseluruhan === 'MENUNGGU_AUDIT')
                    <span class="badge bg-info text-white fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-user-check me-1"></i> DALAM SEMAKAN PEMERIKSA KIRA-KIRA
                    </span>
                @elseif($penyataTahunan->status_keseluruhan === 'MENUNGGU_PENGERUSI')
                    <span class="badge bg-warning text-dark fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-clock me-1"></i> MENUNGGU PENGESAHAN PENGERUSI
                    </span>
                @else
                    <span class="badge bg-secondary text-white fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-pen-to-square me-1"></i> DRAF BENDAHARI
                    </span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
            </div>
            <div class="text-white-50 mt-1" style="font-size: 0.78rem;">
                Sesi Semasa: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Direkod' }}</strong>
                &nbsp;&bull;&nbsp; Baki 31 Disember {{ $tahun }}: <strong class="text-white font-monospace">RM {{ number_format($bakiAkhirTahun, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- ── 2. BAR TINDAKAN SEBARIS BENDAHARI ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-2 px-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('surau.kewangan_v2.tahunan.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Senarai Tahun
                </a>

                {{-- Dropdown Tukar Tahun Pantas --}}
                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle fw-semibold" type="button" data-bs-toggle="dropdown">
                        <i class="fa-regular fa-calendar me-1 text-primary"></i> Tahun: <strong>{{ $tahun }}</strong>
                    </button>
                    <ul class="dropdown-menu shadow border-0">
                        @foreach($senaraiTahunLain as $thnOpt)
                            @php
                                $sOpt = $surau->sesiBagiTahun($thnOpt);
                            @endphp
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center {{ $thnOpt == $tahun ? 'active fw-bold' : '' }}" 
                                   href="{{ route('surau.kewangan_v2.tahunan.show', $thnOpt) }}">
                                    <span>Tahun {{ $thnOpt }}</span>
                                    @if($sOpt)
                                        <small class="opacity-75 ms-2 font-monospace" style="font-size: 11px;">[{{ $sOpt->label }}]</small>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <span class="vr d-none d-md-inline-block mx-1"></span>

                <span class="small text-muted d-none d-lg-inline">
                    <i class="fa-solid fa-eye text-primary me-1"></i> Mod Semakan Penuh Bendahari (Read-Only dengan Lampiran)
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                {{-- Pautan Cetak PDF Rasmi (Hanya dibuka selepas audit lengkap) --}}
                @if($penyataTahunan->sudahLengkapDiaudit())
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold">
                        <i class="fa-solid fa-file-pdf me-1"></i> Cetak Report (PDF)
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm shadow-sm fw-semibold opacity-75" disabled
                            title="Cetak Report PDF hanya dibuka selepas pengesahan Pengerusi serta perakuan Pemeriksa Kira-Kira 1 &amp; 2 selesai (Belum selesai: {{ implode(', ', $penyataTahunan->senaraiBelumSelesaiAudit()) }})">
                        <i class="fa-solid fa-lock me-1"></i> PDF Terkunci
                    </button>
                @endif
                {{-- REMARK DULU: Pilihan Jana Semula (Dinyahaktifkan buat sementara) --}}
                {{--
                <div class="btn-group">
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold">
                        <i class="fa-solid fa-file-pdf me-1"></i> Cetak Report (PDF)
                    </a>
                    <button type="button" class="btn btn-outline-danger btn-sm dropdown-toggle dropdown-toggle-split px-1.5" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="visually-hidden">Pilihan</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size: 12.5px;">
                        <li>
                            <a class="dropdown-item py-1.5" href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank">
                                <i class="fa-solid fa-eye text-primary me-2"></i> Papar Fail Sedia Ada
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-1.5" href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun, 'regenerate' => 1]) }}" target="_blank">
                                <i class="fa-solid fa-arrows-rotate text-success me-2"></i> Jana Semula PDF (Kemas Kini Lampiran 1, 2 & 3)
                            </a>
                        </li>
                    </ul>
                </div>
                --}}

                {{-- Butang Hantar Untuk Pengesahan & Audit (Jika layak) --}}
                @if(in_array($penyataTahunan->status_keseluruhan, ['DRAF', 'KUIRI'], true))
                    @if($semuaBulanDisahkan)
                        <form action="{{ route('surau.kewangan_v2.penyata.hantar') }}" method="POST" class="d-inline" id="formHantarPenyata">
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <button type="submit" class="btn btn-success btn-sm shadow-sm fw-bold">
                                <i class="fa-solid fa-paper-plane me-1"></i> Hantar Pengesahan &amp; Audit AGM
                            </button>
                        </form>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border py-2 px-2 small" title="Semua {{ $jumlahBulanAktif ?? 12 }} bulan aktif mesti disahkan oleh Pengerusi terlebih dahulu">
                            <i class="fa-solid fa-lock me-1"></i> {{ $jumlahBulanDisahkan }}/{{ $jumlahBulanAktif ?? 12 }} Bulan Disahkan
                        </span>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 3. KERTAS LEMBARAN UTAMA (MENYERUPAI VIEW PEMERIKSA KIRA-KIRA) ── --}}
    <div class="card border-0 shadow rounded-4 mb-4" style="background-color: #ffffff;">
        <div class="card-body p-4 p-md-5">

            {{-- KEPALA DOKUMEN RASMI --}}
            <div class="text-center pb-3 mb-4" style="border-bottom: 2px solid #0f172a;">
                <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 fw-bold" style="letter-spacing: 0.05em; font-size: 0.75rem;">
                        JABATAN AGAMA ISLAM WILAYAH PERSEKUTUAN (JAWI) &bull; MAKLUMAT KEWANGAN TAHUNAN SURAU
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-uppercase text-dark" style="letter-spacing: 0.02em;">
                    {{ $surau->nama_surau }}
                </h3>
                <h5 class="fw-bold mb-1 text-secondary text-uppercase" style="font-size: 1.05rem;">
                    PENYATA PENDAPATAN DAN PERBELANJAAN TAHUNAN
                </h5>
                <p class="text-muted small mb-0">
                    Bagi Tahun Berakhir <strong>31 Disember {{ $tahun }}</strong>
                    @if($sesi)
                        &bull; Pentadbiran Jawatankuasa <strong>Sesi {{ $sesi->label }}</strong>
                    @endif
                    (Mesyuarat Agung Tahunan Bilangan 2)
                </p>
            </div>

            {{-- KAD KPI RINGKASAN UTAMA --}}
            @php
                $labelTarikhMulaShow = $tetapanTahun?->labelTarikhPembukaan() ?? ('1 Jan ' . $tahun);
                $bilBulanVariansShow = (int) ($bulanBankVarians ?? 0);
                $bilBulanTiadaPenyataShow = (int) ($bulanBankTiadaPenyata ?? 0);
                $senaraiBulanVariansShow = $senaraiBulanVarians ?? [];
                $semuaSeimbangShow = ($bilBulanVariansShow === 0 && $bilBulanTiadaPenyataShow === 0);
                $adaVariansDisShow = ($variansBankDisember !== null && abs($variansBankDisember) >= 0.01);
            @endphp
            <div class="row g-2 mb-3 text-center">
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 11px;">Baki Awal ({{ $labelTarikhMulaShow }})</small>
                        <h5 class="fw-bold text-dark mb-0 mt-1">RM {{ number_format($bakiAwalTahun, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                        <small class="text-success text-uppercase fw-semibold d-block" style="font-size: 11px;">Jumlah Pendapatan</small>
                        <h5 class="fw-bold text-success mb-0 mt-1">+ RM {{ number_format($tahunanPendapatan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #fef2f2; border-color: #fecaca !important;">
                        <small class="text-danger text-uppercase fw-semibold d-block" style="font-size: 11px;">Jumlah Perbelanjaan</small>
                        <h5 class="fw-bold text-danger mb-0 mt-1">- RM {{ number_format($tahunanPerbelanjaan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #eff6ff; border-color: #bfdbfe !important;">
                        <small class="text-primary text-uppercase fw-semibold d-block" style="font-size: 11px;">Lebihan / (Kurangan)</small>
                        <h5 class="fw-bold {{ $tahunanLebihan >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                            RM {{ number_format($tahunanLebihan, 2) }}
                        </h5>
                    </div>
                </div>
            </div>

            {{-- PANEL RINGKASAN IMBANGAN & VARIANS BANK TAHUNAN --}}
            <div class="rounded-3 border mb-4 overflow-hidden" style="border-color: {{ $bilBulanVariansShow > 0 ? '#fecaca' : ($semuaSeimbangShow ? '#bbf7d0' : '#fde68a') }} !important; background-color: {{ $bilBulanVariansShow > 0 ? '#fff9f9' : ($semuaSeimbangShow ? '#f8fdf9' : '#fffdf5') }};">
                <div class="px-3 py-2.5 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: rgba(255,255,255,0.75);">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="fw-bold text-dark text-uppercase" style="font-size: 11.5px; letter-spacing: 0.04em;">
                            <i class="fa-solid fa-scale-balanced text-primary me-1"></i> Ringkasan Imbangan &amp; Varians Bank ({{ $tahun }})
                        </span>
                        @if($bilBulanVariansShow > 0)
                            <span class="badge bg-danger text-white" style="font-size: 11px;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>Tidak Seimbang ({{ $bilBulanVariansShow }} Bulan Ada Varians)
                            </span>
                        @elseif($bilBulanTiadaPenyataShow > 0)
                            <span class="badge bg-warning text-dark" style="font-size: 11px;">
                                <i class="fa-solid fa-clock me-1"></i>Penyata Bank Belum Lengkap ({{ $bilBulanTiadaPenyataShow }} Bulan)
                            </span>
                        @else
                            <span class="badge bg-success text-white" style="font-size: 11px;">
                                <i class="fa-solid fa-circle-check me-1"></i>Seimbang Sepenuhnya (RM 0.00)
                            </span>
                        @endif
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary py-0.5 px-2.5 fw-semibold btn-buka-tab-bank" style="font-size: 11.5px;">
                        <i class="fa-solid fa-building-columns me-1"></i>Lihat Pecahan 12 Bulan
                    </button>
                </div>

                <div class="p-3">
                    <div class="row g-3 align-items-center" style="font-size: 12.5px;">
                        <div class="col-12 col-md-4">
                            <div class="bg-white rounded-3 border p-2.5 h-100">
                                <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size: 10.5px;">Kedudukan Penutup (31 Dis {{ $tahun }})</div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Baki Buku Bank:</span>
                                    <strong class="font-monospace text-dark">RM {{ number_format($bakiBankAkhirTahun, 2) }}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Penyata Bank Dis:</span>
                                    <strong class="font-monospace {{ $bakiPenyataBankDisember !== null ? 'text-dark' : 'text-muted' }}">
                                        {{ $bakiPenyataBankDisember !== null ? 'RM ' . number_format($bakiPenyataBankDisember, 2) : 'Belum Dimuat Naik' }}
                                    </strong>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-1 mt-1">
                                    <span class="text-muted">Tunai di Tangan:</span>
                                    <span class="font-monospace fw-semibold text-dark">RM {{ number_format($bakiTunaiAkhirTahun, 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="bg-white rounded-3 border p-2.5 h-100 d-flex flex-column justify-content-between">
                                <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size: 10.5px;">Varians Bank Penutup (31 Dis)</div>
                                @if($variansBankDisember === null)
                                    <div class="fw-bold text-warning-emphasis fs-6">Belum Disemak</div>
                                    <div class="text-muted" style="font-size: 11px;">Penyata bank bulan Disember belum dimuat naik.</div>
                                @elseif(!$adaVariansDisShow)
                                    <div class="fw-bold text-success fs-6 font-monospace">
                                        <i class="fa-solid fa-circle-check me-1"></i>RM 0.00 (Seimbang)
                                    </div>
                                    <div class="text-muted" style="font-size: 11px;">Baki Buku Bank sepadan 100% dengan Penyata Bank Disember.</div>
                                @else
                                    <div class="fw-bold text-danger fs-6 font-monospace">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $variansBankDisember > 0 ? '+' : '-' }}RM {{ number_format(abs($variansBankDisember), 2) }}
                                    </div>
                                    <div class="text-danger" style="font-size: 11px;">Baki Buku Bank berbeza dengan Penyata Bank Disember — sila semak kaedah bayaran atau penyata bank.</div>
                                @endif
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="bg-white rounded-3 border p-2.5 h-100">
                                <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size: 10.5px;">Status Penutupan Bulanan</div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Bulan Aktif Disahkan:</span>
                                    <strong class="{{ $semuaBulanDisahkan ? 'text-success' : 'text-warning-emphasis' }}">
                                        {{ $jumlahBulanDisahkan }}/{{ $jumlahBulanAktif ?? 12 }} bln
                                    </strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Menunggu Pengesahan:</span>
                                    <strong class="text-dark">{{ $jumlahBulanMenunggu ?? 0 }} bln</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Bulan Berstatus Kuiri:</span>
                                    <strong class="{{ ($jumlahBulanKuiri ?? 0) > 0 ? 'text-danger' : 'text-success' }}">{{ $jumlahBulanKuiri ?? 0 }} bln</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(!empty($senaraiBulanVariansShow))
                        <div class="mt-2.5 pt-2.5 border-top border-danger-subtle">
                            <div class="fw-semibold text-danger mb-1" style="font-size: 12px;">
                                <i class="fa-solid fa-circle-info me-1"></i>Perincian Bulan Mempunyai Varians Bank:
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($senaraiBulanVariansShow as $bv)
                                    <span class="badge bg-white text-dark border border-danger-subtle fw-normal py-1.5 px-2.5" style="font-size: 11.5px;">
                                        <strong>{{ $bv['nama'] }}</strong>:
                                        Buku RM {{ number_format($bv['buku_bank'], 2) }} vs Penyata RM {{ number_format($bv['penyata_bank'], 2) }}
                                        (<strong class="text-danger">{{ $bv['varians'] > 0 ? '+' : '-' }}RM {{ number_format(abs($bv['varians']), 2) }}</strong>)
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ── 4. NAV TABS HIGHLIGHT (KORPORAT, JELAS & INTERAKTIF) ── --}}
            <div class="p-2 mb-4 rounded-3 border bg-light shadow-xs">
                <div class="d-flex align-items-center justify-content-between px-2 pt-1 pb-2">
                    <span class="small fw-bold text-dark text-uppercase letter-spacing-1" style="font-size: 11.5px;">
                        <i class="fa-solid fa-layer-group text-primary me-1.5"></i> Navigasi 4 Bahagian Penyata &amp; Lampiran Sokongan
                    </span>
                    <span class="badge bg-white text-secondary border small">
                        Klik tab untuk beralih paparan
                    </span>
                </div>
                <ul class="nav nav-pills nav-fill gap-2" id="penyataTabs" role="tablist">
                    {{-- TAB 1 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-penyata-btn" data-bs-toggle="tab" data-bs-target="#tab-penyata" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">1</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Penyata Rasmi</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">Format 2 Kolum</small>
                                </div>
                            </div>
                            <i class="fa-solid fa-file-invoice opacity-50 ms-1"></i>
                        </button>
                    </li>
                    {{-- TAB 2 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-pendapatan-btn" data-bs-toggle="tab" data-bs-target="#tab-pendapatan" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">2</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Senarai Pendapatan</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">Resit &amp; Lampiran</small>
                                </div>
                            </div>
                            <span class="badge bg-success bg-opacity-25 text-success fw-bold font-monospace" style="font-size: 11px;">
                                {{ $tahunanTransaksi->where('jenis', 'PENDAPATAN')->count() }}
                            </span>
                        </button>
                    </li>
                    {{-- TAB 3 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-perbelanjaan-btn" data-bs-toggle="tab" data-bs-target="#tab-perbelanjaan" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">3</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Senarai Perbelanjaan</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">Baucar &amp; Lampiran</small>
                                </div>
                            </div>
                            <span class="badge bg-danger bg-opacity-25 text-danger fw-bold font-monospace" style="font-size: 11px;">
                                {{ $tahunanTransaksi->where('jenis', 'PERBELANJAAN')->count() }}
                            </span>
                        </button>
                    </li>
                    {{-- TAB 4 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-penyata-bank-btn" data-bs-toggle="tab" data-bs-target="#tab-penyata-bank" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-info text-dark d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">4</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Penyata Bank</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">12 Bulan Penutupan</small>
                                </div>
                            </div>
                            @if($bilBulanVariansShow > 0)
                                <span class="badge bg-danger text-white fw-bold" style="font-size: 10.5px;">
                                    {{ $bilBulanVariansShow }} Varians
                                </span>
                            @elseif($bilBulanTiadaPenyataShow > 0)
                                <span class="badge bg-warning text-dark fw-bold" style="font-size: 10.5px;">
                                    {{ $bilBulanTiadaPenyataShow }} Belum
                                </span>
                            @else
                                <span class="badge bg-success bg-opacity-25 text-success fw-bold" style="font-size: 10.5px;">
                                    Seimbang
                                </span>
                            @endif
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="penyataTabsContent">

                {{-- ============================================================== --}}
                {{-- TAB 1: PENYATA PENDAPATAN & PERBELANJAAN (FORMAT PDF / DUA KOLUM)--}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade show active" id="tab-penyata" role="tabpanel">
                    <div class="row g-4 mb-4 align-items-stretch">
                        {{-- KOLUM KIRI: A. PENDAPATAN / PENERIMAAN --}}
                        <div class="col-12 col-lg-6 d-flex flex-column">
                            <div class="card border rounded-3 shadow-none flex-grow-1 overflow-hidden">
                                <div class="card-header py-2 px-3 bg-success bg-opacity-10 border-bottom border-success-subtle d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-success text-uppercase small letter-spacing-1">
                                        <i class="fa-solid fa-arrow-down-left me-1"></i> A. Pendapatan / Penerimaan
                                    </span>
                                    <span class="badge bg-success bg-opacity-25 text-success small font-monospace">RM</span>
                                </div>
                                <div class="table-responsive flex-grow-1">
                                    <table class="table table-sm table-hover mb-0 align-middle" style="font-size: 13px;">
                                        <tbody>
                                            {{-- BAKI BAWA KE HADAPAN (TUNAI) --}}
                                            <tr>
                                                <td class="ps-3 py-2 text-dark">
                                                    Baki Bawa Ke Hadapan (Tunai)
                                                </td>
                                                <td class="text-end pe-3 py-2 font-monospace text-dark" style="width: 140px;">
                                                    {{ number_format((float)($tetapanTahun?->baki_awal_tunai ?? 0.00), 2) }}
                                                </td>
                                            </tr>

                                            {{-- BAKI BAWA KE HADAPAN (BANK) --}}
                                            <tr>
                                                <td class="ps-3 py-2 text-dark">
                                                    Baki Bawa Ke Hadapan (Bank)
                                                </td>
                                                <td class="text-end pe-3 py-2 font-monospace text-dark">
                                                    {{ number_format((float)($tetapanTahun?->baki_awal_bank ?? 0.00), 2) }}
                                                </td>
                                            </tr>

                                            {{-- KATEGORI-KATEGORI PENDAPATAN --}}
                                            @forelse($pendapatanByKategori as $kat => $jum)
                                                <tr>
                                                    <td class="ps-3 py-2 text-dark">
                                                        {{ $kat }}
                                                    </td>
                                                    <td class="text-end pe-3 py-2 font-monospace text-dark">
                                                        {{ number_format($jum, 2) }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted py-3 small">Tiada rekod kategori pendapatan direkodkan.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <div class="card-footer bg-success bg-opacity-10 border-top border-success-subtle py-2 px-3">
                                    @php
                                        $jumlahKeseluruhanPenerimaan = $bakiAwalTahun + $tahunanPendapatan;
                                    @endphp
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-success text-uppercase small">
                                            Jumlah Keseluruhan Pendapatan / Penerimaan (A)
                                        </span>
                                        <span class="fw-bold text-success font-monospace" style="font-size: 15px;">
                                            RM {{ number_format($jumlahKeseluruhanPenerimaan, 2) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- KOLUM KANAN: B. PERBELANJAAN / PEMBAYARAN --}}
                        <div class="col-12 col-lg-6 d-flex flex-column">
                            <div class="card border rounded-3 shadow-none flex-grow-1 overflow-hidden">
                                <div class="card-header py-2 px-3 bg-danger bg-opacity-10 border-bottom border-danger-subtle d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-danger text-uppercase small letter-spacing-1">
                                        <i class="fa-solid fa-arrow-up-right me-1"></i> B. Perbelanjaan / Pembayaran
                                    </span>
                                    <span class="badge bg-danger bg-opacity-25 text-danger small font-monospace">RM</span>
                                </div>
                                <div class="table-responsive flex-grow-1">
                                    <table class="table table-sm table-hover mb-0 align-middle" style="font-size: 13px;">
                                        <tbody>
                                            {{-- KATEGORI-KATEGORI PERBELANJAAN --}}
                                            @forelse($perbelanjaanByKategori as $kat => $jum)
                                                <tr>
                                                    <td class="ps-3 py-2 text-dark">
                                                        {{ $kat }}
                                                    </td>
                                                    <td class="text-end pe-3 py-2 font-monospace text-dark" style="width: 140px;">
                                                        {{ number_format($jum, 2) }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted py-3 small">Tiada rekod kategori perbelanjaan direkodkan.</td>
                                                </tr>
                                            @endforelse

                                            {{-- JUMLAH KESELURUHAN PERBELANJAAN --}}
                                            <tr class="table-light border-top">
                                                <td class="ps-3 py-2 fw-semibold text-dark text-uppercase small">
                                                    Jumlah Keseluruhan Perbelanjaan (B)
                                                </td>
                                                <td class="text-end pe-3 py-2 fw-bold text-danger font-monospace">
                                                    RM {{ number_format($tahunanPerbelanjaan, 2) }}
                                                </td>
                                            </tr>

                                            {{-- LEBIHAN / (KURANGAN) BERSIH --}}
                                            <tr style="background-color: {{ $tahunanLebihan >= 0 ? '#eff6ff' : '#fef2f2' }};">
                                                <td class="ps-3 py-2 fw-bold text-dark text-uppercase small">
                                                    Lebihan / (Kurangan) Bersih Sesi (A - B)
                                                </td>
                                                <td class="text-end pe-3 py-2 fw-bold {{ $tahunanLebihan >= 0 ? 'text-primary' : 'text-danger' }} font-monospace">
                                                    RM {{ number_format($tahunanLebihan, 2) }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="card-footer bg-light border-top py-2 px-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark text-uppercase small">
                                            Baki Tunai &amp; Bank Pada 31 Disember {{ $tahun }}
                                        </span>
                                        <span class="fw-bold text-primary font-monospace" style="font-size: 15px;">
                                            RM {{ number_format($bakiAkhirTahun, 2) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- KEDUDUKAN TUNAI DAN IMBANGAN PADA 31 DISEMBER --}}
                    <div class="card border rounded-3 mb-4 bg-light shadow-none">
                        <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center">
                            <span class="fw-bold text-dark text-uppercase small">
                                <i class="fa-solid fa-scale-balanced text-primary me-2"></i>Kedudukan Imbangan Tunai Pada 31 Disember {{ $tahun }}
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white mb-0 align-middle" style="font-size: 13px;">
                                    <tbody>
                                        <tr>
                                            <td class="ps-3 py-2 text-dark" style="width: 70%;">Baki Tunai &amp; Bank Pada {{ $labelTarikhMulaShow }}</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-dark">RM {{ number_format($bakiAwalTahun, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 py-2 text-success">Tambah: Jumlah Pendapatan / Penerimaan Sesi (A)</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-success fw-semibold">+ RM {{ number_format($tahunanPendapatan, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 py-2 text-danger">Tolak: Jumlah Perbelanjaan / Pembayaran Sesi (B)</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-danger fw-semibold">- RM {{ number_format($tahunanPerbelanjaan, 2) }}</td>
                                        </tr>
                                        <tr style="background-color: #f0fdf4;">
                                            <td class="ps-3 py-2 fw-bold text-dark text-uppercase small">BAKI TUNAI &amp; BANK PADA 31 DISEMBER {{ $tahun }}</td>
                                            <td class="text-end pe-3 py-2 fw-bold text-primary font-monospace" style="font-size: 14.5px;">
                                                RM {{ number_format($bakiAkhirTahun, 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="ps-4 py-1.5 text-muted small">↳ Pecahan Tunai di Tangan (31 Disember {{ $tahun }})</td>
                                            <td class="text-end pe-3 py-1.5 font-monospace text-dark small">RM {{ number_format($bakiTunaiAkhirTahun, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-4 py-1.5 text-muted small">↳ Pecahan Baki Buku Bank (31 Disember {{ $tahun }})</td>
                                            <td class="text-end pe-3 py-1.5 font-monospace text-dark small">RM {{ number_format($bakiBankAkhirTahun, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-4 py-1.5 text-muted small">↳ Baki Penyata Bank Penutup (31 Disember {{ $tahun }})</td>
                                            <td class="text-end pe-3 py-1.5 font-monospace small {{ $bakiPenyataBankDisember !== null ? 'text-dark fw-semibold' : 'text-muted' }}">
                                                {{ $bakiPenyataBankDisember !== null ? 'RM ' . number_format($bakiPenyataBankDisember, 2) : 'Belum Dimuat Naik' }}
                                            </td>
                                        </tr>
                                        <tr style="background-color: {{ $variansBankDisember === null ? '#fffbeb' : ($adaVariansDisShow ? '#fef2f2' : '#f0fdf4') }};">
                                            <td class="ps-4 py-2 fw-semibold small {{ $variansBankDisember === null ? 'text-warning-emphasis' : ($adaVariansDisShow ? 'text-danger' : 'text-success') }}">
                                                ↳ Status Varians Penutup Bank (Buku Bank &minus; Penyata Bank)
                                            </td>
                                            <td class="text-end pe-3 py-2 font-monospace fw-bold small {{ $variansBankDisember === null ? 'text-warning-emphasis' : ($adaVariansDisShow ? 'text-danger' : 'text-success') }}">
                                                @if($variansBankDisember === null)
                                                    Belum Disemak
                                                @elseif(!$adaVariansDisShow)
                                                    <i class="fa-solid fa-circle-check me-1"></i>RM 0.00 (Seimbang)
                                                @else
                                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $variansBankDisember > 0 ? '+' : '-' }}RM {{ number_format(abs($variansBankDisember), 2) }} (Tidak Seimbang)
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 2: SENARAI PENDAPATAN SEPANJANG TAHUN (ACCORDION KATEGORI) --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-pendapatan" role="tabpanel">
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrow-down-left text-success me-2"></i>Perincian Pendapatan Mengikut Kategori (Tahun {{ $tahun }})</h6>
                            <small class="text-muted">Klik pada kategori untuk melihat senarai transaksi mengikut tarikh serta bukti resit/lampiran yang dimuat naik.</small>
                        </div>
                        <span class="badge bg-success fs-6 fw-bold px-3 py-2 font-monospace shadow-sm">
                            Total: RM {{ number_format($tahunanPendapatan, 2) }}
                        </span>
                    </div>

                    @if($transaksiPendapatanGrouped->isNotEmpty())
                        <div class="accordion mb-4" id="accordionPendapatan">
                            @php $iIn = 0; @endphp
                            @foreach($transaksiPendapatanGrouped as $kategori => $items)
                                @php
                                    $iIn++;
                                    $accIdIn = 'accIn_' . $iIn;
                                    $subtotalIn = $items->sum('jumlah');
                                @endphp
                                <div class="accordion-item border rounded-3 mb-2 shadow-none overflow-hidden">
                                    <h2 class="accordion-header" id="heading{{ $accIdIn }}">
                                        <button class="accordion-button collapsed py-2 px-3 bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $accIdIn }}">
                                            <div class="d-flex justify-content-between align-items-center w-100 pe-3">
                                                <span class="fw-bold text-dark">
                                                    <i class="fa-regular fa-folder-open text-success me-2"></i> {{ $kategori ?: 'Lain-Lain Pendapatan' }}
                                                    <span class="badge bg-secondary-subtle text-secondary ms-2 small">{{ $items->count() }} transaksi</span>
                                                </span>
                                                <span class="fw-bold text-success font-monospace">
                                                    RM {{ number_format($subtotalIn, 2) }}
                                                </span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse{{ $accIdIn }}" class="accordion-collapse collapse" data-bs-parent="#accordionPendapatan">
                                        <div class="accordion-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                                                    <thead class="table-light text-secondary">
                                                        <tr>
                                                            <th class="ps-3" style="width: 110px;">Tarikh</th>
                                                            <th style="width: 130px;">No. Resit</th>
                                                            <th>Keterangan Transaksi</th>
                                                            <th style="width: 130px;">Kaedah</th>
                                                            <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                                                            <th class="text-center pe-3" style="width: 110px;">Lampiran</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($items as $tx)
                                                            <tr>
                                                                <td class="ps-3 font-monospace text-nowrap">
                                                                    {{ $tx->tarikh ? $tx->tarikh->format('d/m/Y') : '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-light text-dark border font-monospace">{{ $tx->no_resit_baucar ?? '-' }}</span>
                                                                </td>
                                                                <td class="text-dark">
                                                                    {{ $tx->keterangan ?? '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border font-sans-serif" style="font-size: 11px;">
                                                                        {{ $tx->kaedah_bayaran ?? 'TUNAI' }}
                                                                    </span>
                                                                </td>
                                                                <td class="text-end font-monospace fw-bold text-success">
                                                                    + {{ number_format($tx->jumlah, 2) }}
                                                                </td>
                                                                <td class="text-center pe-3">
                                                                    @if($tx->fail_resit_path)
                                                                        <a href="{{ asset('storage/' . $tx->fail_resit_path) }}" target="_blank" class="btn btn-xs btn-outline-primary py-1 px-2" style="font-size: 11px;" title="Lihat Lampiran Resit">
                                                                            <i class="fa-solid fa-paperclip me-1"></i> Resit
                                                                        </a>
                                                                    @else
                                                                        <span class="text-muted small">-</span>
                                                                    @endif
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
                    @else
                        <div class="text-center py-5 text-muted border rounded-3 bg-light">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Tiada rekod transaksi pendapatan bagi tahun {{ $tahun }}.
                        </div>
                    @endif
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 3: SENARAI PERBELANJAAN SEPANJANG TAHUN (ACCORDION KATEGORI)--}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-perbelanjaan" role="tabpanel">
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrow-up-right text-danger me-2"></i>Perincian Perbelanjaan Mengikut Kategori (Tahun {{ $tahun }})</h6>
                            <small class="text-muted">Klik pada kategori untuk melihat senarai pembayaran mengikut tarikh serta bukti baucar/resit lampiran.</small>
                        </div>
                        <span class="badge bg-danger fs-6 fw-bold px-3 py-2 font-monospace shadow-sm">
                            Total: RM {{ number_format($tahunanPerbelanjaan, 2) }}
                        </span>
                    </div>

                    @if($transaksiPerbelanjaanGrouped->isNotEmpty())
                        <div class="accordion mb-4" id="accordionPerbelanjaan">
                            @php $iOut = 0; @endphp
                            @foreach($transaksiPerbelanjaanGrouped as $kategori => $items)
                                @php
                                    $iOut++;
                                    $accIdOut = 'accOut_' . $iOut;
                                    $subtotalOut = $items->sum('jumlah');
                                @endphp
                                <div class="accordion-item border rounded-3 mb-2 shadow-none overflow-hidden">
                                    <h2 class="accordion-header" id="heading{{ $accIdOut }}">
                                        <button class="accordion-button collapsed py-2 px-3 bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $accIdOut }}">
                                            <div class="d-flex justify-content-between align-items-center w-100 pe-3">
                                                <span class="fw-bold text-dark">
                                                    <i class="fa-regular fa-folder-open text-danger me-2"></i> {{ $kategori ?: 'Lain-Lain Perbelanjaan' }}
                                                    <span class="badge bg-secondary-subtle text-secondary ms-2 small">{{ $items->count() }} transaksi</span>
                                                </span>
                                                <span class="fw-bold text-danger font-monospace">
                                                    RM {{ number_format($subtotalOut, 2) }}
                                                </span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse{{ $accIdOut }}" class="accordion-collapse collapse" data-bs-parent="#accordionPerbelanjaan">
                                        <div class="accordion-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                                                    <thead class="table-light text-secondary">
                                                        <tr>
                                                            <th class="ps-3" style="width: 110px;">Tarikh</th>
                                                            <th style="width: 130px;">No. Baucar/Cek</th>
                                                            <th>Keterangan Bayaran</th>
                                                            <th style="width: 130px;">Kaedah</th>
                                                            <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                                                            <th class="text-center pe-3" style="width: 110px;">Lampiran</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($items as $tx)
                                                            <tr>
                                                                <td class="ps-3 font-monospace text-nowrap">
                                                                    {{ $tx->tarikh ? $tx->tarikh->format('d/m/Y') : '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-light text-dark border font-monospace">{{ $tx->no_resit_baucar ?? '-' }}</span>
                                                                </td>
                                                                <td class="text-dark">
                                                                    {{ $tx->keterangan ?? '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border font-sans-serif" style="font-size: 11px;">
                                                                        {{ $tx->kaedah_bayaran ?? 'TUNAI' }}
                                                                    </span>
                                                                </td>
                                                                <td class="text-end font-monospace fw-bold text-danger">
                                                                    - {{ number_format($tx->jumlah, 2) }}
                                                                </td>
                                                                <td class="text-center pe-3">
                                                                    @if($tx->fail_resit_path)
                                                                        <a href="{{ asset('storage/' . $tx->fail_resit_path) }}" target="_blank" class="btn btn-xs btn-outline-danger py-1 px-2" style="font-size: 11px;" title="Lihat Lampiran Baucar">
                                                                            <i class="fa-solid fa-paperclip me-1"></i> Resit
                                                                        </a>
                                                                    @else
                                                                        <span class="text-muted small">-</span>
                                                                    @endif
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
                    @else
                        <div class="text-center py-5 text-muted border rounded-3 bg-light">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Tiada rekod transaksi perbelanjaan bagi tahun {{ $tahun }}.
                        </div>
                    @endif
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 4: PENYATA BANK (12 BULAN)                                 --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-penyata-bank" role="tabpanel">
                    @php
                        $rekodBankTerkini = $senaraiTutupTahun->first(fn($t) => !empty($t->nama_bank) || !empty($t->no_akaun_bank));
                        $namaBankPaparan = $rekodBankTerkini?->nama_bank ?? $tetapanTahun?->nama_bank ?? $surau->nama_bank ?? null;
                        $noAkaunPaparan = $rekodBankTerkini?->no_akaun_bank ?? $tetapanTahun?->no_akaun_bank ?? $surau->no_akaun_bank ?? null;
                    @endphp

                    <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="fa-solid fa-building-columns text-primary me-2"></i>
                                Rekod Penyata Bank 
                                @if($namaBankPaparan || $noAkaunPaparan)
                                    <span class="text-primary">[{{ $namaBankPaparan ?? 'Bank' }} - {{ $noAkaunPaparan ?? '-' }}]</span>
                                @endif
                                @if($surau->tarikh_pembukaan_akaun)
                                    <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 11px;">
                                        Dibuka: {{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                                (Tahun {{ $tahun }})
                            </h6>
                            <small class="text-muted">Semakan baki penyata bank, tarikh penyata dan fail dokumen PDF yang telah dimuat naik bagi setiap bulan penutupan.</small>
                        </div>
                    </div>

                    @php
                        $namaBulan = [1=>'Januari',2=>'Februari',3=>'Mac',4=>'April',5=>'Mei',6=>'Jun',7=>'Julai',8=>'Ogos',9=>'September',10=>'Oktober',11=>'November',12=>'Disember'];
                    @endphp

                    <div class="table-responsive border rounded-3 mb-4">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="ps-3" style="width: 50px;">Bil.</th>
                                    <th style="width: 140px;">Bulan</th>
                                    <th style="width: 200px;">Nama Bank / No. Akaun</th>
                                    <th class="text-center" style="width: 130px;">Tarikh Penyata</th>
                                    <th class="text-end" style="width: 150px;">Baki Penyata (RM)</th>
                                    <th class="text-end" style="width: 150px;">Baki Buku (RM)</th>
                                    <th class="text-center" style="width: 140px;">Status Imbangan</th>
                                    <th class="text-center pe-3" style="width: 140px;">Dokumen Penyata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for($m = 1; $m <= 12; $m++)
                                    @php
                                        $kodBln = sprintf('%04d-%02d', $tahun, $m);
                                        $tb = $senaraiTutupTahun->get($kodBln);
                                        $isAktifBln = ($m >= ($bulanMula ?? 1));
                                        $isBankAktifBln = $surau->adakahAkaunBankAktifPadaBulan($kodBln);
                                    @endphp
                                    <tr class="{{ !$isAktifBln ? 'table-light text-muted opacity-75' : '' }}">
                                        <td class="ps-3 text-muted">{{ $m }}</td>
                                        <td class="fw-bold {{ $isAktifBln ? 'text-dark' : 'text-muted' }}">
                                            {{ $namaBulan[$m] }}
                                            <div class="text-muted fw-normal small" style="font-size: 11px;">{{ $kodBln }}</div>
                                        </td>
                                        <td>
                                            @if(!$isAktifBln)
                                                <span class="badge bg-light text-secondary border" style="font-size: 10.5px;">Sebelum Mula</span>
                                            @elseif(!$isBankAktifBln && (!$tb || !$tb->nama_bank))
                                                <span class="text-muted small">Mod Tunai Sahaja</span>
                                            @elseif($tb && $tb->nama_bank)
                                                <div class="fw-semibold text-dark">{{ $tb->nama_bank }}</div>
                                                <div class="text-muted font-monospace small" style="font-size: 11px;">{{ $tb->no_akaun_bank ?? '-' }}</div>
                                            @elseif($tetapanTahun?->nama_bank)
                                                <div class="text-dark">{{ $tetapanTahun->nama_bank }}</div>
                                                <div class="text-muted font-monospace small" style="font-size: 11px;">{{ $tetapanTahun->no_akaun_bank ?? '-' }}</div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            {{ $isAktifBln && $tb?->tarikh_penyata ? $tb->tarikh_penyata->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="text-end font-monospace fw-semibold text-dark">
                                            {{ $isAktifBln && $tb && $tb->baki_penyata_bank !== null ? number_format($tb->baki_penyata_bank, 2) : '-' }}
                                        </td>
                                        <td class="text-end font-monospace text-primary fw-bold">
                                            @if($isAktifBln && $tb && $tb->baki_akhir_buku !== null)
                                                @php
                                                    $bakiBankPaparan = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                                                    $bakiTunaiPaparan = (float) ($tb->baki_akhir_tunai ?? 0.0);
                                                @endphp
                                                <div>{{ number_format($bakiBankPaparan, 2) }}</div>
                                                <div class="text-muted fw-normal" style="font-size: 10.5px;">Tunai: {{ number_format($bakiTunaiPaparan, 2) }}</div>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if(!$isAktifBln)
                                                <span class="text-muted small">-</span>
                                            @elseif($tb && $tb->baki_penyata_bank !== null)
                                                @php
                                                    $bakiBankSemak = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                                                    $variansSigned = round($bakiBankSemak - (float) $tb->baki_penyata_bank, 2);
                                                @endphp
                                                @if(abs($variansSigned) < 0.01)
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle font-sans-serif" style="font-size: 11px;">
                                                        <i class="fa-solid fa-check me-1"></i>Seimbang (RM 0.00)
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-sans-serif" style="font-size: 11px;">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $variansSigned > 0 ? '+' : '-' }}RM {{ number_format(abs($variansSigned), 2) }}
                                                    </span>
                                                @endif
                                            @elseif(!$isBankAktifBln)
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-sans-serif" style="font-size: 11px;">
                                                    <i class="fa-solid fa-coins me-1"></i>Tunai Sahaja
                                                </span>
                                            @else
                                                <span class="badge bg-light text-muted border font-sans-serif" style="font-size: 11px;">Tiada Rekod</span>
                                            @endif
                                        </td>
                                        <td class="text-center pe-3">
                                            @if(!$isAktifBln)
                                                <span class="text-muted small">-</span>
                                            @elseif($tb && $tb->fail_penyata_bank_path)
                                                <a href="{{ asset('storage/' . $tb->fail_penyata_bank_path) }}" target="_blank" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 11.5px;">
                                                    <i class="fa-solid fa-file-pdf me-1"></i> Fail Penyata
                                                </a>
                                            @elseif(!$isBankAktifBln)
                                                <span class="text-muted small">Dikecualikan</span>
                                            @else
                                                <span class="text-muted small">Tiada Fail</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            {{-- ── 5. SEKSYEN 4 TANDATANGAN & PENGESAHAN PEGAWAI ── --}}
            @php
                $pemeriksa1Selesai = in_array($penyataTahunan->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true);
                $pemeriksa2Selesai = in_array($penyataTahunan->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);
                $keduaPemeriksaSelesai = $pemeriksa1Selesai && $pemeriksa2Selesai;
            @endphp

            <div class="mt-4 pt-3 border-top">
                <h6 class="fw-bold text-dark mb-3 text-uppercase text-center small">
                    STATUS PENGESAHAN &amp; PERAKUAN PEGAWAI (MESYUARAT AGUNG TAHUNAN BIL. 2)
                </h6>

                <div class="row g-3">
                    <!-- 1. BENDAHARI SURAU -->
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                            <div>
                                <span class="badge bg-secondary-subtle text-dark small mb-2">Disediakan Oleh:</span>
                                <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaBendahari }}</div>
                                <div class="small text-muted">Bendahari Surau</div>
                            </div>
                            <div class="border-top pt-2 mt-3">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle small">
                                    <i class="fa-solid fa-check me-1"></i>Telah Disediakan
                                </span>
                                @if($penyataTahunan->tarikh_dihantar)
                                    <div class="text-muted" style="font-size: 10px;">{{ $penyataTahunan->tarikh_dihantar->format('d/m/Y') }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- 2. PENGERUSI SURAU -->
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                            <div>
                                <span class="badge bg-secondary-subtle text-dark small mb-2">
                                    Disahkan Oleh:
                                </span>
                                <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPengerusi }}</div>
                                <div class="small text-muted">Pengerusi Surau</div>
                            </div>
                            <div class="border-top pt-2 mt-3">
                                @if($penyataTahunan->status_pengerusi === 'DISAHKAN')
                                    <div class="badge bg-success text-white py-1 px-2 mb-1">
                                        <i class="fa-solid fa-circle-check me-1"></i>PERAKUAN DISAHKAN
                                    </div>
                                    <div class="text-muted" style="font-size: 10.5px;">
                                        {{ $penyataTahunan->pengerusi_disahkan_at ? $penyataTahunan->pengerusi_disahkan_at->format('d/m/Y H:i') : '' }}
                                    </div>
                                @elseif($penyataTahunan->status_pengerusi === 'KUIRI')
                                    <div class="badge bg-danger text-white py-1 px-2 mb-1">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>KUIRI PENGERUSI
                                    </div>
                                @else
                                    <span class="badge bg-secondary text-white small">Menunggu Pengesahan</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- 3. PEMERIKSA KIRA-KIRA 1 -->
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                            <div>
                                <span class="badge bg-secondary-subtle text-dark small mb-2">
                                    Diperiksa Oleh (1):
                                </span>
                                <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPemeriksa1 }}</div>
                                <div class="small text-muted">Pemeriksa Kira-Kira 1</div>
                            </div>
                            <div class="border-top pt-2 mt-3">
                                @if($pemeriksa1Selesai)
                                    <span class="badge bg-success text-white small"><i class="fa-solid fa-check me-1"></i>Audit Diperakukan</span>
                                    @if($penyataTahunan->pemeriksa_1_diperaku_at)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyataTahunan->pemeriksa_1_diperaku_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                @elseif($penyataTahunan->status_pemeriksa_1 === 'KUIRI')
                                    <span class="badge bg-danger text-white small"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri Audit</span>
                                @else
                                    <span class="badge bg-secondary text-white small">Menunggu Semakan</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- 4. PEMERIKSA KIRA-KIRA 2 -->
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                            <div>
                                <span class="badge bg-secondary-subtle text-dark small mb-2">
                                    Diperiksa Oleh (2):
                                </span>
                                <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPemeriksa2 }}</div>
                                <div class="small text-muted">Pemeriksa Kira-Kira 2</div>
                            </div>
                            <div class="border-top pt-2 mt-3">
                                @if($pemeriksa2Selesai)
                                    <span class="badge bg-success text-white small"><i class="fa-solid fa-check me-1"></i>Audit Diperakukan</span>
                                    @if($penyataTahunan->pemeriksa_2_diperaku_at)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyataTahunan->pemeriksa_2_diperaku_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                @elseif($penyataTahunan->status_pemeriksa_2 === 'KUIRI')
                                    <span class="badge bg-danger text-white small"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri Audit</span>
                                @else
                                    <span class="badge bg-secondary text-white small">Menunggu Semakan</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-buka-tab-bank').forEach((btn) => {
        btn.addEventListener('click', function () {
            const tabBtn = document.getElementById('tab-penyata-bank-btn');
            if (tabBtn && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                document.getElementById('penyataTabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});
</script>
@endsection
