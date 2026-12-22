@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- ── 1. HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-clipboard-check me-1"></i> PENGAUDITAN PEMERIKSA KIRA-KIRA {{ $pemeriksaNo }} ({{ $tahun }})
                </span>
                @php
                    $statusSaya = $pemeriksaNo === 1 ? $penyata->status_pemeriksa_1 : $penyata->status_pemeriksa_2;
                @endphp
                @if($statusSaya === 'DIPERAKUKAN')
                    <span class="badge bg-white text-success fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> TELAH ANDA PERAKUKAN
                    </span>
                @elseif($statusSaya === 'KUIRI')
                    <span class="badge bg-danger text-white fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> ADA KUIRI AUDIT ANDA
                    </span>
                @else
                    <span class="badge bg-warning text-dark fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-clock me-1"></i> MENUNGGU SEMAKAN &amp; PERAKUAN ANDA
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
                &nbsp;&bull;&nbsp; Baki Buku Tunai Semasa: <strong class="text-white font-monospace">RM {{ number_format($bakiAkhirBuku, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- ── 2. BAR SEBARIS: TINDAKAN & PINTASAN PEMERIKSA KIRA-KIRA ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
        <div class="card-body p-2 px-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('pemeriksa.dashboard') }}" class="btn btn-light btn-sm fw-semibold border">
                    <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
                </a>
                @if(isset($senaraiTahun) && $senaraiTahun->count() > 1)
                    <div class="dropdown">
                        <button class="btn btn-light border btn-sm dropdown-toggle fw-semibold" type="button" data-bs-toggle="dropdown">
                            <i class="fa-regular fa-calendar me-1 text-primary"></i> Tahun: <strong>{{ $tahun }}</strong>
                        </button>
                        <ul class="dropdown-menu shadow border-0">
                            @foreach($senaraiTahun as $thnOpt)
                                <li>
                                    <a class="dropdown-item {{ (int) $thnOpt === (int) $tahun ? 'active fw-bold' : '' }}"
                                       href="{{ route('pemeriksa.audit_v2.show', $thnOpt) }}">
                                        Tahun {{ $thnOpt }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <span class="fw-bold text-dark small ms-md-1">
                    <i class="fa-solid fa-user-shield text-primary me-1"></i> Anda Bertindak Sebagai: <strong>Pemeriksa Kira-Kira {{ $pemeriksaNo }}</strong>
                </span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($penyata->sudahLengkapDiaudit())
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold">
                        <i class="fa-solid fa-file-pdf me-1"></i> Cetak / Salinan PDF Rasmi
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm shadow-sm fw-semibold opacity-75" disabled
                            title="PDF Rasmi hanya boleh dicetak selepas pengesahan Pengerusi serta perakuan Pemeriksa Kira-Kira 1 &amp; 2 selesai (Belum selesai: {{ implode(', ', $penyata->senaraiBelumSelesaiAudit()) }})">
                        <i class="fa-solid fa-lock me-1"></i> PDF Rasmi Terkunci
                    </button>
                @endif
                @if(!empty($bolehTindakanAudit) && $statusSaya !== 'DIPERAKUKAN')
                    <button type="button" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalKuiriAudit">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> Kemukakan Kuiri Audit
                    </button>
                    <button type="button" class="btn btn-success btn-sm shadow-sm fw-bold" id="btnPerakuTop">
                        <i class="fa-solid fa-signature me-1"></i> Perakukan Lulus Audit (Pemeriksa {{ $pemeriksaNo }})
                    </button>
                @elseif($statusSaya === 'DIPERAKUKAN')
                    <span class="badge bg-success py-2 px-3 fw-bold"><i class="fa-solid fa-check-circle me-1"></i>Audit Selesai Diperakukan</span>
                @else
                    <button type="button" class="btn btn-secondary btn-sm opacity-75 shadow-sm fw-semibold" disabled title="Menunggu pengesahan Pengerusi Surau terlebih dahulu">
                        <i class="fa-solid fa-lock me-1"></i> Menunggu Pengesahan Pengerusi
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if($penyata->status_pengerusi !== 'DISAHKAN')
        <div class="alert alert-warning border-0 shadow-sm mb-3 small">
            <i class="fa-solid fa-hourglass-half me-2"></i>
            <strong>Mod Semakan Sahaja (Read-Only):</strong> Penyata Kewangan Tahunan <strong>{{ $tahun }}</strong> masih berstatus
            <strong>{{ $penyata->status_keseluruhan === 'MENUNGGU_PENGERUSI' ? 'Menunggu Pengesahan Pengerusi' : ($penyata->status_pengerusi === 'KUIRI' ? 'Kuiri Pengerusi' : 'Draf Bendahari') }}</strong>.
            Tindakan perakuan atau kuiri oleh Pemeriksa Kira-Kira hanya dibuka selepas Pengerusi Surau mengesahkan Penyata Tahunan ini.
        </div>
    @endif

    @if($penyata->status_pemeriksa_1 === 'KUIRI' || $penyata->status_pemeriksa_2 === 'KUIRI')
        <div class="alert alert-danger border-0 shadow-sm mb-3 small">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Catatan Kuiri Audit Semasa</div>
            @if($penyata->status_pemeriksa_1 === 'KUIRI' && filled($penyata->catatan_pemeriksa_1))
                <div><strong>Pemeriksa Kira-Kira 1:</strong> "{{ $penyata->catatan_pemeriksa_1 }}"</div>
            @endif
            @if($penyata->status_pemeriksa_2 === 'KUIRI' && filled($penyata->catatan_pemeriksa_2))
                <div><strong>Pemeriksa Kira-Kira 2:</strong> "{{ $penyata->catatan_pemeriksa_2 }}"</div>
            @endif
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2B. BAR ALIRAN PROSES 4 PERINGKAT & PANDUAN 3 LANGKAH PEMERIKSA KIRA-KIRA ── --}}
    @include('layouts.partials.panduan-penyata-tahunan', [
        'perananPanduan' => 'pemeriksa',
        'penyata' => $penyata,
        'tahun' => $tahun,
        'pemeriksaNo' => $pemeriksaNo,
        'bolehTindakan' => !empty($bolehTindakanAudit) && $statusSaya !== 'DIPERAKUKAN',
        'bilBulanVarians' => (int) ($statistikAudit['bulan_bank_varians'] ?? 0),
    ])

    {{-- KERTAS LEMBARAN PENYATA RASMI (MENYERUPAI DOKUMEN PDF DALAM BENTUK FORM) --}}
    <div class="card border-0 shadow rounded-4 mb-4" style="background-color: #ffffff;">
        <div class="card-body p-4 p-md-5">

            {{-- 1. KEPALA DOKUMEN RASMI --}}
            <div class="text-center pb-3 mb-4" style="border-bottom: 2px solid #0f172a;">
                <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 fw-bold" style="letter-spacing: 0.05em; font-size: 0.75rem;">
                        JABATAN AGAMA ISLAM WILAYAH PERSEKUTUAN (JAWI) &bull; PENGAUDITAN KEWANGAN SURAU
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-uppercase text-dark" style="letter-spacing: 0.02em;">
                    {{ $surau->nama_surau }}
                </h3>
                <h5 class="fw-bold mb-1 text-secondary text-uppercase" style="font-size: 1.05rem;">
                    PENYATA PENDAPATAN DAN PERBELANJAAN TAHUNAN
                </h5>
                <p class="text-muted small mb-0">
                    Bagi Tahun Berakhir <strong>31 Disember {{ $tahun }}</strong> (Mesyuarat Agung Tahunan Bilangan 2)
                </p>
            </div>

            {{-- 2. KAD KPI RINGKASAN UTAMA (FORMAT PDF) --}}
            <div class="row g-2 mb-4 text-center">
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 11px;">Baki Awal ({{ $tetapan?->labelTarikhPembukaan() ?? '1 Jan ' . $tahun }})</small>
                        <h5 class="fw-bold text-dark mb-0 mt-1">RM {{ number_format($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                        <small class="text-success text-uppercase fw-semibold d-block" style="font-size: 11px;">Jumlah Pendapatan</small>
                        <h5 class="fw-bold text-success mb-0 mt-1">+ RM {{ number_format($totalPendapatan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #fef2f2; border-color: #fecaca !important;">
                        <small class="text-danger text-uppercase fw-semibold d-block" style="font-size: 11px;">Jumlah Perbelanjaan</small>
                        <h5 class="fw-bold text-danger mb-0 mt-1">- RM {{ number_format($totalPerbelanjaan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #eff6ff; border-color: #bfdbfe !important;">
                        <small class="text-primary text-uppercase fw-semibold d-block" style="font-size: 11px;">Lebihan / (Kurangan)</small>
                        <h5 class="fw-bold {{ $lebihan >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                            RM {{ number_format($lebihan, 2) }}
                        </h5>
                    </div>
                </div>
            </div>

            {{-- RINGKASAN SEMAKAN & KESEIMBANGAN AUDIT --}}
            @if(!empty($statistikAudit))
                @php
                    $bilVariansAudit = (int) ($statistikAudit['bulan_bank_varians'] ?? 0);
                    $bilTiadaPenyataAudit = (int) ($statistikAudit['bulan_bank_tiada_penyata'] ?? 0);
                    $senaraiVariansAudit = $statistikAudit['senarai_bulan_varians'] ?? [];
                    $adaVariansDisAudit = ($variansBankDisember !== null && abs($variansBankDisember) >= 0.01);
                @endphp
                <div class="rounded-3 border mb-4 overflow-hidden small" style="border-color: {{ $bilVariansAudit > 0 ? '#fecaca' : ($bilTiadaPenyataAudit > 0 ? '#fde68a' : '#bbf7d0') }} !important; background-color: {{ $bilVariansAudit > 0 ? '#fff9f9' : ($bilTiadaPenyataAudit > 0 ? '#fffdf5' : '#f8fdf9') }};">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 border-bottom" style="background-color: rgba(255,255,255,0.75);">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <span>
                                <i class="fa-regular fa-calendar-check text-primary me-1"></i>
                                Pengesahan Bulanan: <strong>{{ $statistikAudit['bulan_aktif_disahkan'] }}/{{ $statistikAudit['jumlah_bulan_aktif'] }} bln</strong>
                            </span>
                            <span>
                                <i class="fa-solid fa-receipt text-success me-1"></i>
                                Pendapatan tanpa lampiran:
                                <strong class="{{ $statistikAudit['pendapatan_tiada_lampiran'] > 0 ? 'text-warning-emphasis' : 'text-success' }}">
                                    {{ $statistikAudit['pendapatan_tiada_lampiran'] }}/{{ $statistikAudit['pendapatan_jumlah'] }}
                                </strong>
                            </span>
                            <span>
                                <i class="fa-solid fa-file-invoice text-danger me-1"></i>
                                Perbelanjaan tanpa lampiran:
                                <strong class="{{ $statistikAudit['perbelanjaan_tiada_lampiran'] > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $statistikAudit['perbelanjaan_tiada_lampiran'] }}/{{ $statistikAudit['perbelanjaan_jumlah'] }}
                                </strong>
                            </span>
                            <span>
                                <i class="fa-solid fa-building-columns text-primary me-1"></i>
                                Imbangan Bank:
                                @if($bilVariansAudit > 0)
                                    <span class="badge bg-danger text-white" style="font-size: 10.5px;">Tidak Seimbang ({{ $bilVariansAudit }} bln)</span>
                                @elseif($bilTiadaPenyataAudit > 0)
                                    <span class="badge bg-warning text-dark" style="font-size: 10.5px;">Belum Lengkap ({{ $bilTiadaPenyataAudit }} bln)</span>
                                @else
                                    <span class="badge bg-success text-white" style="font-size: 10.5px;"><i class="fa-solid fa-check me-1"></i>Seimbang (RM 0.00)</span>
                                @endif
                            </span>
                        </div>
                        <span class="text-muted" style="font-size: 11px;">Ringkasan Pengecualian &amp; Imbangan Audit</span>
                    </div>
                    @if(!empty($senaraiVariansAudit))
                        <div class="px-3 py-2 d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-semibold text-danger" style="font-size: 11.5px;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>Bulan Ada Varians:
                            </span>
                            @foreach($senaraiVariansAudit as $bv)
                                <span class="badge bg-white text-dark border border-danger-subtle fw-normal py-1 px-2" style="font-size: 11px;">
                                    <strong>{{ $bv['nama'] }}</strong>:
                                    Buku RM {{ number_format($bv['buku_bank'], 2) }} vs Penyata RM {{ number_format($bv['penyata_bank'], 2) }}
                                    (<strong class="text-danger">{{ $bv['varians'] > 0 ? '+' : '-' }}RM {{ number_format(abs($bv['varians']), 2) }}</strong>)
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- ── 3. NAV TABS HIGHLIGHT (KORPORAT, JELAS & INTERAKTIF) ── --}}
            <div class="p-2 mb-4 rounded-3 border bg-light shadow-xs">
                <div class="d-flex align-items-center justify-content-between px-2 pt-1 pb-2">
                    <span class="small fw-bold text-dark text-uppercase letter-spacing-1" style="font-size: 11.5px;">
                        <i class="fa-solid fa-layer-group text-primary me-1.5"></i> Navigasi 4 Bahagian Semakan Audit &amp; Lampiran Sokongan
                    </span>
                    <span class="badge bg-white text-secondary border small">
                        Klik tab untuk beralih paparan semakan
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
                                {{ $transaksiPendapatanGrouped->flatten(1)->count() }}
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
                                {{ $transaksiPerbelanjaanGrouped->flatten(1)->count() }}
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
                                    <small class="opacity-75" style="font-size: 10.5px;">{{ $jumlahBulanAktif }} Bulan Aktif</small>
                                </div>
                            </div>
                            <span class="badge bg-primary bg-opacity-25 text-primary fw-bold font-monospace" style="font-size: 11px;">
                                {{ $jumlahBulanAktif }} Bln
                            </span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="penyataTabsContent">

                {{-- ============================================================== --}}
                {{-- TAB 1: PENYATA PENDAPATAN & PERBELANJAAN (FORMAT PDF / ASAL)   --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade show active" id="tab-penyata" role="tabpanel">
                    {{-- JADUAL DUA KOLUM: A. PENDAPATAN/PENERIMAAN & B. PERBELANJAAN/PEMBAYARAN --}}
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
                                            {{-- 1. BAKI BAWA KE HADAPAN (TUNAI) --}}
                                            <tr>
                                                <td class="ps-3 py-2 text-dark">
                                                    Baki Bawa Ke Hadapan (Tunai)
                                                </td>
                                                <td class="text-end pe-3 py-2 font-monospace text-dark" style="width: 140px;">
                                                    {{ number_format((float)($tetapan?->baki_awal_tunai ?? 0.00), 2) }}
                                                </td>
                                            </tr>

                                            {{-- 2. BAKI BAWA KE HADAPAN (BANK) --}}
                                            <tr>
                                                <td class="ps-3 py-2 text-dark">
                                                    Baki Bawa Ke Hadapan (Bank)
                                                </td>
                                                <td class="text-end pe-3 py-2 font-monospace text-dark">
                                                    {{ number_format((float)($tetapan?->baki_awal_bank ?? 0.00), 2) }}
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
                                        $bakiAwalJumlah = (float)($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan ?? 0.00);
                                        $jumlahKeseluruhanPenerimaan = $bakiAwalJumlah + $totalPendapatan;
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
                                                    RM {{ number_format($totalPerbelanjaan, 2) }}
                                                </td>
                                            </tr>

                                            {{-- LEBIHAN / (KURANGAN) BERSIH --}}
                                            <tr style="background-color: {{ $lebihan >= 0 ? '#eff6ff' : '#fef2f2' }};">
                                                <td class="ps-3 py-2 fw-bold text-dark text-uppercase small">
                                                    Lebihan / (Kurangan) Bersih Sesi (A - B)
                                                </td>
                                                <td class="text-end pe-3 py-2 fw-bold {{ $lebihan >= 0 ? 'text-primary' : 'text-danger' }} font-monospace">
                                                    RM {{ number_format($lebihan, 2) }}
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
                                            RM {{ number_format($bakiBuku, 2) }}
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
                                            <td class="ps-3 py-2 text-dark" style="width: 70%;">Baki Tunai &amp; Bank Pada 1 Januari {{ $tahun }}</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-dark">RM {{ number_format($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 py-2 text-success">Tambah: Jumlah Pendapatan / Penerimaan Sesi (A)</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-success fw-semibold">+ RM {{ number_format($totalPendapatan, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 py-2 text-danger">Tolak: Jumlah Perbelanjaan / Pembayaran Sesi (B)</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-danger fw-semibold">- RM {{ number_format($totalPerbelanjaan, 2) }}</td>
                                        </tr>
                                        <tr style="background-color: #f0fdf4;">
                                            <td class="ps-3 py-2 fw-bold text-dark text-uppercase small">BAKI TUNAI &amp; BANK PADA 31 DISEMBER {{ $tahun }}</td>
                                            <td class="text-end pe-3 py-2 fw-bold text-primary font-monospace" style="font-size: 14.5px;">
                                                RM {{ number_format($bakiBuku, 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="ps-4 py-1 text-muted small">↳ Pecahan Tunai di Tangan (31 Disember {{ $tahun }})</td>
                                            <td class="text-end pe-3 py-1 font-monospace text-dark small">RM {{ number_format($bakiTunaiAkhirTahun ?? 0, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-4 py-1 text-muted small">↳ Pecahan Baki Di Bank / Buku Bank (31 Disember {{ $tahun }})</td>
                                            <td class="text-end pe-3 py-1 font-monospace text-dark small">RM {{ number_format($bakiBankAkhirTahun ?? 0, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-4 py-1 text-muted small">↳ Baki Penyata Bank Penutup (31 Disember {{ $tahun }})</td>
                                            <td class="text-end pe-3 py-1 font-monospace small {{ $bakiPenyataBankDisember !== null ? 'text-dark fw-semibold' : 'text-muted' }}">
                                                {{ $bakiPenyataBankDisember !== null ? 'RM ' . number_format($bakiPenyataBankDisember, 2) : 'Belum Dimuat Naik' }}
                                            </td>
                                        </tr>
                                        @php
                                            $adaVariansDisAuditRow = ($variansBankDisember !== null && abs($variansBankDisember) >= 0.01);
                                        @endphp
                                        <tr style="background-color: {{ $variansBankDisember === null ? '#fffbeb' : ($adaVariansDisAuditRow ? '#fef2f2' : '#f0fdf4') }};">
                                            <td class="ps-4 py-2 fw-semibold small {{ $variansBankDisember === null ? 'text-warning-emphasis' : ($adaVariansDisAuditRow ? 'text-danger' : 'text-success') }}">
                                                ↳ Status Varians Penutup Bank (Buku Bank &minus; Penyata Bank)
                                            </td>
                                            <td class="text-end pe-3 py-2 font-monospace fw-bold small {{ $variansBankDisember === null ? 'text-warning-emphasis' : ($adaVariansDisAuditRow ? 'text-danger' : 'text-success') }}">
                                                @if($variansBankDisember === null)
                                                    Belum Disemak
                                                @elseif(!$adaVariansDisAuditRow)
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
                    @include('pemeriksa.v2._tab_kategori_transaksi', [
                        'jenis' => 'PENDAPATAN',
                        'tajuk' => 'Perincian Pendapatan Mengikut Kategori',
                        'subtajuk' => 'Klik pada kategori atau gunakan penapis untuk menyemak transaksi serta bukti resit/lampiran.',
                        'tahun' => $tahun,
                        'jumlahKeseluruhan' => $totalPendapatan,
                        'grouped' => $transaksiPendapatanGrouped,
                    ])
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 3: SENARAI PERBELANJAAN SEPANJANG TAHUN (ACCORDION KATEGORI)--}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-perbelanjaan" role="tabpanel">
                    @include('pemeriksa.v2._tab_kategori_transaksi', [
                        'jenis' => 'PERBELANJAAN',
                        'tajuk' => 'Perincian Perbelanjaan Mengikut Kategori',
                        'subtajuk' => 'Klik pada kategori atau gunakan penapis untuk menyemak pembayaran serta bukti baucar/resit lampiran.',
                        'tahun' => $tahun,
                        'jumlahKeseluruhan' => $totalPerbelanjaan,
                        'grouped' => $transaksiPerbelanjaanGrouped,
                    ])
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 4: PENYATA BANK & PENGESAHAN BULANAN                       --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-penyata-bank" role="tabpanel">
                    @php
                        $rekodBankTerkini = $senaraiTutupBulan->first(fn($t) => !empty($t->nama_bank) || !empty($t->no_akaun_bank));
                        $namaBankPaparan = $rekodBankTerkini?->nama_bank ?? $tetapan?->nama_bank ?? $surau->nama_bank ?? null;
                        $noAkaunPaparan = $rekodBankTerkini?->no_akaun_bank ?? $tetapan?->no_akaun_bank ?? $surau->no_akaun_bank ?? null;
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
                            <small class="text-muted">Semakan status pengesahan bulanan Pengerusi, baki penyata bank, tarikh penyata dan muat turun fail dokumen PDF yang dimuat naik oleh Bendahari.</small>
                        </div>
                    </div>

                    @php
                        $namaBulan = [1=>'Januari',2=>'Februari',3=>'Mac',4=>'April',5=>'Mei',6=>'Jun',7=>'Julai',8=>'Ogos',9=>'September',10=>'Oktober',11=>'November',12=>'Disember'];
                        $tutupByKod = $senaraiTutupBulan->keyBy('bulan_tahun');
                    @endphp

                    <div class="table-responsive border rounded-3 mb-4">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="ps-3" style="width: 50px;">Bil.</th>
                                    <th style="width: 135px;">Bulan</th>
                                    <th class="text-center" style="width: 115px;">Status Bulan</th>
                                    <th style="width: 190px;">Nama Bank / No. Akaun</th>
                                    <th class="text-center" style="width: 115px;">Tarikh Penyata</th>
                                    <th class="text-end" style="width: 135px;">Baki Penyata (RM)</th>
                                    <th class="text-end" style="width: 135px;">Baki Buku (RM)</th>
                                    <th class="text-center" style="width: 135px;">Status Imbangan</th>
                                    <th class="text-center pe-3" style="width: 130px;">Dokumen Penyata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for($m = 1; $m <= 12; $m++)
                                    @php
                                        $kodBln = sprintf('%04d-%02d', $tahun, $m);
                                        $tb = $tutupByKod->get($kodBln);
                                        $isAktifBln = ($m >= ($bulanMula ?? 1));
                                        $isBankAktifBln = $surau->adakahAkaunBankAktifPadaBulan($kodBln);
                                    @endphp
                                    <tr class="{{ !$isAktifBln ? 'table-light text-muted opacity-75' : '' }}">
                                        <td class="ps-3 text-muted">{{ $m }}</td>
                                        <td class="fw-bold text-dark">
                                            {{ $namaBulan[$m] }}
                                            <div class="text-muted fw-normal small" style="font-size: 11px;">{{ $kodBln }}</div>
                                        </td>
                                        <td class="text-center">
                                            @if(!$isAktifBln)
                                                <span class="badge bg-light text-secondary border" style="font-size: 10.5px;">Sebelum Mula</span>
                                            @elseif($tb?->status === 'DISAHKAN')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10.5px;">Disahkan</span>
                                            @elseif($tb?->status === 'MENUNGGU')
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 10.5px;">Menunggu</span>
                                            @elseif($tb?->status === 'KUIRI')
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 10.5px;">Kuiri</span>
                                            @else
                                                <span class="badge bg-light text-muted border" style="font-size: 10.5px;">Draf</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(!$isAktifBln)
                                                <span class="text-muted">-</span>
                                            @elseif(!$isBankAktifBln && (!$tb || !$tb->nama_bank))
                                                <span class="text-muted small">Mod Tunai Sahaja</span>
                                            @elseif($tb && $tb->nama_bank)
                                                <div class="fw-semibold text-dark">{{ $tb->nama_bank }}</div>
                                                <div class="text-muted font-monospace small" style="font-size: 11px;">{{ $tb->no_akaun_bank ?? '-' }}</div>
                                            @elseif($tetapan?->nama_bank)
                                                <div class="text-dark">{{ $tetapan->nama_bank }}</div>
                                                <div class="text-muted font-monospace small" style="font-size: 11px;">{{ $tetapan->no_akaun_bank ?? '-' }}</div>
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
                                                <span class="text-muted">-</span>
                                            @elseif($tb && $tb->baki_penyata_bank !== null)
                                                @php
                                                    $bakiBankSemak = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                                                    $selisih = round(abs($bakiBankSemak - (float)$tb->baki_penyata_bank), 2);
                                                @endphp
                                                @if($selisih == 0)
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle font-sans-serif" style="font-size: 11px;">
                                                        <i class="fa-solid fa-check me-1"></i>Seimbang
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-sans-serif" style="font-size: 11px;">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>Beza: RM {{ number_format($selisih, 2) }}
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
                                                <span class="text-muted">-</span>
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

            {{-- 4B. KAD KEPUTUSAN AUDIT PEMERIKSA KIRA-KIRA (DI BAHAGIAN BAWAH SELEPAS SEMAKAN) --}}
            @if(!empty($bolehTindakanAudit) && $statusSaya !== 'DIPERAKUKAN')
                @php
                    $bilVariansBawahAudit = (int) ($statistikAudit['bulan_bank_varians'] ?? 0);
                @endphp
                <div class="card border rounded-3 mt-4 mb-2 overflow-hidden shadow-xs" style="border-color: #cbd5e1 !important; background-color: #f8fafc;">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                            <div style="max-width: 680px;">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-primary text-white" style="font-size: 10.5px;">LANGKAH 3</span>
                                    <h6 class="fw-bold text-dark mb-0">Keputusan Audit Pemeriksa Kira-Kira {{ $pemeriksaNo }}</h6>
                                </div>
                                <p class="text-muted small mb-1.5" style="line-height: 1.55;">
                                    <strong>Apa berlaku selepas anda memperakukan?</strong> Perakuan anda akan direkodkan sebagai <strong>Pemeriksa Kira-Kira {{ $pemeriksaNo }}</strong>.
                                    Sebaik sahaja kedua-dua <strong>Pemeriksa Kira-Kira 1 &amp; 2</strong> selesai memperakukan, status penyata akan dimuktamadkan dan
                                    <strong>Salinan PDF Rasmi AGM Bil. 2</strong> akan dibuka untuk cetakan.
                                </p>
                                @if($bilVariansBawahAudit > 0)
                                    <div class="small text-danger fw-semibold">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                        Perhatian: Terdapat {{ $bilVariansBawahAudit }} bulan dengan varians bank. Sila semak Tab 4 atau kemukakan kuiri audit jika ada ketidakpatuhan.
                                    </div>
                                @else
                                    <div class="small text-success fw-semibold">
                                        <i class="fa-solid fa-circle-check me-1"></i>
                                        Semua rekod penyata bank yang dimuat naik adalah seimbang (RM 0.00).
                                    </div>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                <button type="button" class="btn btn-outline-danger fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#modalKuiriAudit">
                                    <i class="fa-solid fa-circle-exclamation me-1.5"></i>Kemukakan Kuiri Audit
                                </button>
                                <button type="button" class="btn btn-success fw-bold px-3 shadow-sm" id="btnPerakuBawah">
                                    <i class="fa-solid fa-signature me-1.5"></i>Perakukan Lulus Audit (Pemeriksa {{ $pemeriksaNo }})
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 5. BLOK 4 TANDATANGAN & BORANG PERAKUAN PEGAWAI (DIPAPARKAN SELEPAS PEMERIKSA 1 & 2 MENGESAHKAN) --}}
            @php
                $pemeriksa1Selesai = in_array($penyata->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true);
                $pemeriksa2Selesai = in_array($penyata->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);
                $keduaPemeriksaSelesai = $pemeriksa1Selesai && $pemeriksa2Selesai;
            @endphp

            @if($keduaPemeriksaSelesai)
                <div class="mt-4 pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-3 text-uppercase text-center small">
                        PERAKUAN PEGAWAI &amp; PENGESAHAN AUDIT AGM SURAU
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
                                    @if($penyata->tarikh_dihantar)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyata->tarikh_dihantar->format('d/m/Y') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 2. PENGERUSI SURAU -->
                        <div class="col-12 col-md-3">
                            <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                                <div>
                                    <span class="badge bg-secondary-subtle text-dark small mb-2">
                                        Disahkan Oleh (Pengerusi):
                                    </span>
                                    <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPengerusi }}</div>
                                    <div class="small text-muted">Pengerusi Surau</div>
                                </div>
                                <div class="border-top pt-2 mt-3">
                                    @if($penyata->status_pengerusi === 'DISAHKAN')
                                        <div class="badge bg-success text-white py-1 px-2 mb-1">
                                            <i class="fa-solid fa-circle-check me-1"></i>PERAKUAN DISAHKAN
                                        </div>
                                        <div class="text-muted" style="font-size: 10.5px;">
                                            {{ $penyata->pengerusi_disahkan_at ? $penyata->pengerusi_disahkan_at->format('d/m/Y H:i') : now()->format('d/m/Y') }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 3. PEMERIKSA KIRA-KIRA 1 -->
                        <div class="col-12 col-md-3">
                            <div class="p-3 rounded-3 border text-center h-100 d-flex flex-column justify-content-between {{ $pemeriksaNo === 1 ? 'border-primary shadow-sm bg-primary bg-opacity-10' : 'bg-light' }}" style="min-height: 180px;">
                                <div>
                                    <span class="badge {{ $pemeriksaNo === 1 ? 'bg-primary' : 'bg-secondary-subtle text-dark' }} small mb-2">
                                        Diperiksa Oleh (1) @if($pemeriksaNo === 1) (Anda) @endif:
                                    </span>
                                    <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPemeriksa1 }}</div>
                                    <div class="small text-muted">Pemeriksa Kira-Kira 1</div>
                                </div>
                                <div class="border-top pt-2 mt-3">
                                    <span class="badge bg-success text-white small"><i class="fa-solid fa-check me-1"></i>Audit Diperakukan</span>
                                    @if($penyata->pemeriksa_1_diperaku_at)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyata->pemeriksa_1_diperaku_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 4. PEMERIKSA KIRA-KIRA 2 -->
                        <div class="col-12 col-md-3">
                            <div class="p-3 rounded-3 border text-center h-100 d-flex flex-column justify-content-between {{ $pemeriksaNo === 2 ? 'border-primary shadow-sm bg-primary bg-opacity-10' : 'bg-light' }}" style="min-height: 180px;">
                                <div>
                                    <span class="badge {{ $pemeriksaNo === 2 ? 'bg-primary' : 'bg-secondary-subtle text-dark' }} small mb-2">
                                        Diperiksa Oleh (2) @if($pemeriksaNo === 2) (Anda) @endif:
                                    </span>
                                    <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPemeriksa2 }}</div>
                                    <div class="small text-muted">Pemeriksa Kira-Kira 2</div>
                                </div>
                                <div class="border-top pt-2 mt-3">
                                    <span class="badge bg-success text-white small"><i class="fa-solid fa-check me-1"></i>Audit Diperakukan</span>
                                    @if($penyata->pemeriksa_2_diperaku_at)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyata->pemeriksa_2_diperaku_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="card border border-warning-subtle bg-warning bg-opacity-10 rounded-3 mt-4 mb-2 p-3 text-center">
                    <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                        <i class="fa-solid fa-lock text-warning fa-lg"></i>
                        <h6 class="fw-bold text-dark mb-0">Bahagian Perakuan Rasmi Menunggu Kelulusan Kedua-Dua Pemeriksa Kira-Kira</h6>
                    </div>
                    <p class="text-muted small mb-0" style="max-width: 600px; margin: 0 auto;">
                        Seksyen 4 Perakuan &amp; Tandatangan Pegawai ini akan dimuktamadkan secara rasmi sebaik sahaja <strong>Pemeriksa Kira-Kira 1 &amp; 2</strong> selesai membuat semakan dan perakuan audit.
                    </p>
                    <div class="d-flex justify-content-center gap-3 mt-2">
                        <span class="badge {{ $pemeriksa1Selesai ? 'bg-success' : 'bg-secondary' }} px-3 py-1 font-sans-serif">
                            <i class="fa-solid {{ $pemeriksa1Selesai ? 'fa-check' : 'fa-clock' }} me-1"></i> Pemeriksa Kira-Kira 1: {{ $pemeriksa1Selesai ? 'Selesai' : 'Menunggu' }}
                        </span>
                        <span class="badge {{ $pemeriksa2Selesai ? 'bg-success' : 'bg-secondary' }} px-3 py-1 font-sans-serif">
                            <i class="fa-solid {{ $pemeriksa2Selesai ? 'fa-check' : 'fa-clock' }} me-1"></i> Pemeriksa Kira-Kira 2: {{ $pemeriksa2Selesai ? 'Selesai' : 'Menunggu' }}
                        </span>
                    </div>
                </div>
            @endif

        </div>
    </div>

</div>

{{-- FORM PERAKUAN AUDIT PEMERIKSA KIRA-KIRA --}}
<form id="formPerakuAudit" action="{{ route('pemeriksa.audit_v2.peraku', $tahun) }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="catatan" id="catatanAuditInput" value="">
</form>

{{-- MODAL KUIRI AUDIT --}}
@include('layouts.partials.modal-kuiri-kewangan', [
    'modalId' => 'modalKuiriAudit',
    'title' => 'Kemukakan Kuiri / Catatan Audit',
    'action' => route('pemeriksa.audit_v2.kuiri', $tahun),
    'description' => 'Sila nyatakan catatan ketidakpatuhan atau dokumen sokongan yang perlu diperjelaskan oleh Bendahari/Pengerusi Surau bagi Tahun <strong>' . e($tahun) . '</strong>.',
    'placeholder' => 'Cth: Sila sertakan baucar bayaran bagi transaksi bertarikh...',
    'submitLabel' => 'Hantar Kuiri Audit',
])

{{-- SWEETALERT2 SCRIPT --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bilBulanVariansAudit = {{ (int) ($statistikAudit['bulan_bank_varians'] ?? 0) }};

    const handlePeraku = function (e) {
        if (e) e.preventDefault();
        const form = document.getElementById('formPerakuAudit');
        if (!form) return;

        const amaranVariansHtml = bilBulanVariansAudit > 0
            ? `<div class="alert alert-danger text-start small py-2 px-3 mt-2 mb-2" style="font-size: 12.5px;">
                    <strong><i class="fa-solid fa-triangle-exclamation me-1"></i>Amaran: ${bilBulanVariansAudit} bulan mempunyai varians bank.</strong><br>
                    Pastikan perbezaan tersebut telah disemak pada Tab 4 sebelum meluluskan perakuan audit.
               </div>`
            : '';

        Swal.fire({
            title: bilBulanVariansAudit > 0 ? 'Ada Varians Bank — Tetap Perakukan?' : 'Perakuan Audit Penyata?',
            html: `Adakah anda selaku <strong>Pemeriksa Kira-Kira {{ $pemeriksaNo }}</strong> telah menyemak dan mengesahkan Penyata Pendapatan &amp; Perbelanjaan Tahunan {{ $tahun }} ini teratur, lengkap dan disokong oleh dokumen kewangan yang sah?${amaranVariansHtml}`,
            icon: bilBulanVariansAudit > 0 ? 'warning' : 'question',
            input: 'textarea',
            inputPlaceholder: 'Catatan perakuan audit (pilihan)...',
            showCancelButton: true,
            confirmButtonColor: bilBulanVariansAudit > 0 ? '#dc2626' : '#10b981',
            cancelButtonColor: '#6c757d',
            confirmButtonText: bilBulanVariansAudit > 0
                ? '<i class="fa-solid fa-signature me-1"></i> Tetap Perakukan Lulus'
                : '<i class="fa-solid fa-signature me-1"></i> Ya, Perakukan Lulus',
            cancelButtonText: 'Semak Semula',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                const catatanInput = document.getElementById('catatanAuditInput');
                if (catatanInput && result.value) {
                    catatanInput.value = result.value;
                }
                Swal.fire({
                    title: 'Memproses...',
                    text: 'Sila tunggu sebentar sementara perakuan audit direkodkan.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                form.submit();
            }
        });
    };

    const btnPerakuTop = document.getElementById('btnPerakuTop');
    if (btnPerakuTop) btnPerakuTop.addEventListener('click', handlePeraku);

    const btnPerakuBawah = document.getElementById('btnPerakuBawah');
    if (btnPerakuBawah) btnPerakuBawah.addEventListener('click', handlePeraku);

    // ── PENAPIS AUDITOR TAB 2 & TAB 3 ──
    document.querySelectorAll('.audit-filter-bar').forEach((bar) => {
        const accordion = document.getElementById(bar.dataset.accordion);
        if (!accordion) return;

        const inputSearch = bar.querySelector('.audit-search');
        const selKaedah = bar.querySelector('.audit-filter-kaedah');
        const selLampiran = bar.querySelector('.audit-filter-lampiran');
        const btnReset = bar.querySelector('.audit-reset-btn');

        const tapisJadualAudit = () => {
            const q = (inputSearch?.value || '').trim().toLowerCase();
            const kaedah = selKaedah?.value || '';
            const lampiran = selLampiran?.value || '';
            const sedangTapis = q !== '' || kaedah !== '' || lampiran !== '';

            accordion.querySelectorAll('.audit-acc-item').forEach((item) => {
                let padanCount = 0;
                item.querySelectorAll('.audit-tx-row').forEach((row) => {
                    const txt = row.dataset.search || '';
                    const rowKaedah = row.dataset.kaedah || 'TUNAI';
                    const rowLampiran = row.dataset.lampiran || 'tiada';

                    const okSearch = q === '' || txt.includes(q);
                    const okKaedah = kaedah === '' || (kaedah === 'TUNAI' ? rowKaedah === 'TUNAI' : rowKaedah !== 'TUNAI');
                    const okLampiran = lampiran === '' || rowLampiran === lampiran;
                    const match = okSearch && okKaedah && okLampiran;

                    row.classList.toggle('d-none', !match);
                    if (match) padanCount++;
                });

                item.classList.toggle('d-none', sedangTapis && padanCount === 0);
                const collapseEl = item.querySelector('.accordion-collapse');
                if (collapseEl && sedangTapis && padanCount > 0) {
                    collapseEl.classList.add('show');
                }
            });
        };

        inputSearch?.addEventListener('input', tapisJadualAudit);
        selKaedah?.addEventListener('change', tapisJadualAudit);
        selLampiran?.addEventListener('change', tapisJadualAudit);
        btnReset?.addEventListener('click', () => {
            if (inputSearch) inputSearch.value = '';
            if (selKaedah) selKaedah.value = '';
            if (selLampiran) selLampiran.value = '';
            tapisJadualAudit();
        });
    });
});
</script>

@if(session('success'))
<script>
    Swal.fire({ icon: 'success', title: 'Berjaya!', text: {!! json_encode(session('success')) !!}, timer: 3500, confirmButtonColor: '#10b981' });
</script>
@endif
@if(session('error'))
<script>
    Swal.fire({ icon: 'error', title: 'Sekatan Audit', text: {!! json_encode(session('error')) !!}, confirmButtonColor: '#ef4444' });
</script>
@endif
@endsection
