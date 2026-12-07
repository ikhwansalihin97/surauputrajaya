@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- HERO WELCOME CARD KORPORAT --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 58px; height: 58px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-scale-balanced fa-2xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1.5 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-wallet me-1"></i> PORTAL BENDAHARI SURAU
                        </span>
                        <span class="badge bg-white text-primary fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-building-columns me-1"></i> {{ $surau->nama_bank ?: 'Akaun Bank Rasmi' }}
                        </span>
                        @if(isset($tindakanPenting) && $tindakanPenting->isNotEmpty())
                            <span class="badge bg-danger text-white fw-bold animate-pulse" style="font-size:0.72rem;">
                                <i class="fa-solid fa-bell me-1"></i> {{ $tindakanPenting->count() }} TINDAKAN PERLU SELESAI
                            </span>
                        @else
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle fw-bold" style="font-size:0.72rem;">
                                <i class="fa-solid fa-circle-check me-1"></i> LEJAR TERKINI
                            </span>
                        @endif
                    </div>
                    <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50">
                        Sesi Semasa: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Direkod' }}</strong>
                        &nbsp;&bull;&nbsp; No. Akaun: <strong class="text-white font-monospace">{{ $surau->no_akaun_bank ?: '-' }}</strong>
                        @if($surau->tarikh_pembukaan_akaun)
                            &nbsp;&bull;&nbsp; Dibuka: <strong class="text-white">{{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}</strong>
                        @endif
                        &nbsp;&bull;&nbsp; Tahun Kewangan: <strong class="text-white">{{ $tahunV2 }}</strong>
                    </div>
                </div>
            </div>
            <!-- <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}" class="btn btn-warning text-dark fw-bold btn-sm px-3 py-2 shadow-sm">
                    <i class="fa-solid fa-plus-circle me-1"></i> Rekod / Buka Lejar
                </a>
                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}" class="btn btn-light fw-bold btn-sm px-3 py-2 shadow-sm text-primary">
                    <i class="fa-solid fa-file-invoice-dollar me-1"></i> Penyata AGM Bil. 2
                </a>
            </div> -->
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- SEKSYEN 1: HIGHLIGHT TINDAKAN-TINDAKAN PENTING BENDAHARI                  --}}
    {{-- ========================================================================= --}}
    @if(isset($tindakanPenting) && $tindakanPenting->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-top: 4px solid #dc2626 !important;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 2px solid #fee2e2;">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                        <i class="fa-solid fa-bell-concierge"></i>
                    </span>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Tindakan Penting Diperlukan</h6>
                        <small class="text-muted">Senarai perkara mustahak yang perlu diselesaikan segera oleh Bendahari Surau.</small>
                    </div>
                </div>
                <span class="badge bg-danger rounded-pill px-3 py-1.5 fw-bold">
                    {{ $tindakanPenting->count() }} Perkara Perlu Tindakan
                </span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @foreach($tindakanPenting as $tindakan)
                        @php
                            $borderLeftColor = match($tindakan['tahap']) {
                                'danger' => '#dc2626',
                                'warning' => '#f59e0b',
                                'primary' => '#2563eb',
                                'success' => '#16a34a',
                                default => '#0284c7',
                            };
                            $badgeClass = match($tindakan['tahap']) {
                                'danger' => 'bg-danger text-white',
                                'warning' => 'bg-warning text-dark',
                                'primary' => 'bg-primary text-white',
                                'success' => 'bg-success text-white',
                                default => 'bg-info text-white',
                            };
                            $iconBgClass = match($tindakan['tahap']) {
                                'danger' => 'bg-danger bg-opacity-10 text-danger',
                                'warning' => 'bg-warning bg-opacity-10 text-warning-emphasis',
                                'primary' => 'bg-primary bg-opacity-10 text-primary',
                                'success' => 'bg-success bg-opacity-10 text-success',
                                default => 'bg-info bg-opacity-10 text-info',
                            };
                        @endphp
                        <div class="list-group-item p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3"
                             style="border-left: 4px solid {{ $borderLeftColor }} !important;">
                            <div class="d-flex align-items-start gap-3">
                                <span class="rounded-circle {{ $iconBgClass }} d-inline-flex align-items-center justify-content-center flex-shrink-0 mt-1 mt-md-0 shadow-xs" style="width: 42px; height: 42px; font-size: 18px;">
                                    <i class="fa-solid {{ $tindakan['ikon'] }}"></i>
                                </span>
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                        <span class="badge {{ $badgeClass }} rounded-pill px-2.5 py-0.5 fw-bold" style="font-size: 0.72rem;">
                                            {{ str_replace('_', ' ', $tindakan['kategori']) }}
                                        </span>
                                        <h6 class="fw-bold mb-0 text-dark">{{ $tindakan['tajuk'] }}</h6>
                                    </div>
                                    <p class="text-muted small mb-0" style="line-height: 1.5; font-size: 0.85rem;">
                                        {{ $tindakan['penerangan'] }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex-shrink-0 ms-auto ms-md-0 mt-2 mt-md-0">
                                <a href="{{ $tindakan['pautan'] }}" class="btn btn-sm btn-{{ $tindakan['tahap'] }} fw-bold rounded-pill px-3 py-1.5 shadow-sm text-nowrap">
                                    {{ $tindakan['label_butang'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- SEKSYEN 2: KAD KPI KEWANGAN UTAMA (EXECUTIVE CARDS)                       --}}
    {{-- ========================================================================= --}}
    <div class="row g-3 mb-4">
        {{-- 1. Pendapatan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 overflow-hidden" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.03em;">Jumlah Pendapatan</span>
                        <div class="rounded-3 p-2 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-arrow-down-left fa-lg"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-1 text-success">RM {{ number_format($totalPendapatanV2, 2) }}</h4>
                    <div class="small text-muted d-flex align-items-center gap-1">
                        <i class="fa-solid fa-chart-pie opacity-75"></i> Kutipan tabung &amp; sumbangan
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Perbelanjaan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 overflow-hidden" style="border-left: 4px solid #dc2626 !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.03em;">Jumlah Perbelanjaan</span>
                        <div class="rounded-3 p-2 bg-danger bg-opacity-10 text-danger">
                            <i class="fa-solid fa-arrow-up-right fa-lg"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-1 text-danger">RM {{ number_format($totalPerbelanjaanV2, 2) }}</h4>
                    <div class="small text-muted d-flex align-items-center gap-1">
                        <i class="fa-solid fa-receipt opacity-75"></i> Utiliti &amp; pengurusan surau
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Baki Buku Tunai --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 overflow-hidden" style="border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.03em;">Baki Buku Tunai</span>
                        <div class="rounded-3 p-2 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-scale-balanced fa-lg"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-1 {{ $bakiBukuV2 >= 0 ? 'text-primary' : 'text-danger' }}">
                        RM {{ number_format($bakiBukuV2, 2) }}
                    </h4>
                    <div class="small text-muted d-flex align-items-center gap-1">
                        <i class="fa-solid fa-vault opacity-75"></i> Termasuk baki awal RM {{ number_format($bakiAwalV2, 2) }}
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Kemajuan Lejar & AGM --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 overflow-hidden" style="border-left: 4px solid #f59e0b !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.03em;">Pengesahan 12 Bulan</span>
                        <div class="rounded-3 p-2 bg-warning bg-opacity-10 text-warning-emphasis">
                            <i class="fa-solid fa-calendar-check fa-lg"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <h4 class="fw-bold mb-0 text-dark">{{ $bulanDisahkanCountV2 }}/12</h4>
                        <span class="badge bg-warning-subtle text-warning-emphasis fw-bold rounded-pill">{{ $peratusAgmV2 }}%</span>
                    </div>
                    <div class="small text-muted">
                        @if($bulanKuiriCountV2 > 0)
                            <span class="text-danger fw-bold"><i class="fa-solid fa-circle-exclamation me-0.5"></i>{{ $bulanKuiriCountV2 }} kuiri</span> &bull;
                        @endif
                        {{ $bulanMenungguCountV2 }} menunggu Pengerusi
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- SEKSYEN 3: ALUR KERJA & AUDIT AGM BIL. 2 (STEPPER & STATUS 12 BULAN)      --}}
    {{-- ========================================================================= --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 px-3 px-md-4 border-bottom">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; font-size: 17px;">
                        <i class="fa-solid fa-route"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="fw-bold text-dark mb-0">Alur Kerja Penyata Tahunan &amp; Audit AGM Bil. 2 ({{ $tahunV2 }})</h6>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-0.5" style="font-size: 11px;">
                                Tatakelola JAWI
                            </span>
                        </div>
                        <small class="text-muted">Status Semasa: 
                            @if(($penyataTahunanV2->status_keseluruhan ?? '') === 'LENGKAP_AUDIT')
                                <span class="text-success fw-bold"><i class="fa-solid fa-circle-check me-0.5"></i>Lengkap Diaudit &amp; Sedia Dibentangkan</span>
                            @elseif(($penyataTahunanV2->status_keseluruhan ?? '') === 'MENUNGGU_AUDIT')
                                <span class="text-info fw-bold"><i class="fa-solid fa-users-gear me-0.5"></i>Dalam Tindakan Pemeriksa Kira-Kira 1 &amp; 2</span>
                            @elseif(($penyataTahunanV2->status_keseluruhan ?? '') === 'MENUNGGU_PENGERUSI')
                                <span class="text-primary fw-bold"><i class="fa-solid fa-hourglass-half me-0.5"></i>Menunggu Pengesahan Pengerusi</span>
                            @elseif($bulanDisahkanCountV2 === 12)
                                <span class="text-success fw-bold"><i class="fa-solid fa-flag-checkered me-0.5"></i>12 Bulan Disahkan &bull; Sedia Dihantar</span>
                            @else
                                <span class="text-secondary fw-semibold">{{ $bulanDisahkanCountV2 }}/12 Bulan Disahkan (Baki {{ 12 - $bulanDisahkanCountV2 }} bulan)</span>
                            @endif
                        </small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}"
                        class="btn btn-outline-primary btn-sm fw-bold rounded-pill px-3">
                        <i class="fa-solid fa-chart-line me-1"></i> Buka Tab Tahunan
                    </a>
                    <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}"
                        class="btn btn-primary btn-sm fw-bold rounded-pill px-3 shadow-sm">
                        <i class="fa-solid fa-plus-circle me-1"></i> Rekod Transaksi
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body p-3 p-md-4 bg-light bg-opacity-40">
            {{-- 1. VISUAL STEPPER ROADMAP: 5 FASA AGM --}}
            <div class="row g-2 text-start mb-3">
                {{-- Fasa 1: Baki Pembukaan --}}
                <div class="col-12 col-md">
                    <div class="p-2.5 rounded-3 bg-white border h-100 shadow-2xs d-flex flex-column justify-content-between {{ ($bakiAwalV2 ?? 0) > 0 ? 'border-success-subtle' : 'border-warning-subtle' }}">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                <span class="badge rounded-circle {{ ($bakiAwalV2 ?? 0) > 0 ? 'bg-success text-white' : 'bg-warning text-dark' }} d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 22px; height: 22px; font-size: 11px;">1</span>
                                @if(($bakiAwalV2 ?? 0) > 0)
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                        <i class="fa-solid fa-check me-0.5"></i> Selesai
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                        Perlu Semak
                                    </span>
                                @endif
                            </div>
                            <div class="fw-bold text-dark small">Baki Awal 1 Jan</div>
                            <div class="text-muted" style="font-size: 11px;">
                                RM {{ number_format($bakiAwalV2 ?? 0, 2) }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Fasa 2: Penutupan & Penyata Bank 12 Bulan --}}
                <div class="col-12 col-md">
                    <div class="p-2.5 rounded-3 bg-white border h-100 shadow-2xs d-flex flex-column justify-content-between {{ ($bulanDisahkanCountV2 ?? 0) === 12 ? 'border-success-subtle' : 'border-primary-subtle' }}">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                <span class="badge rounded-circle {{ ($bulanDisahkanCountV2 ?? 0) === 12 ? 'bg-success text-white' : 'bg-primary text-white' }} d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 22px; height: 22px; font-size: 11px;">2</span>
                                <span class="badge {{ ($bulanDisahkanCountV2 ?? 0) === 12 ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                    {{ $bulanDisahkanCountV2 ?? 0 }}/12 Bulan
                                </span>
                            </div>
                            <div class="fw-bold text-dark small">Lejar 12 Bulan</div>
                            <div class="text-muted" style="font-size: 11px;">
                                Tutup &amp; Penyata Bank
                            </div>
                        </div>
                        <div class="mt-2 pt-1">
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar {{ ($bulanDisahkanCountV2 ?? 0) === 12 ? 'bg-success' : 'bg-primary' }}"
                                    role="progressbar"
                                    style="width: {{ $peratusAgmV2 ?? 0 }}%;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Fasa 3: Pengesahan Pengerusi --}}
                <div class="col-12 col-md">
                    <div class="p-2.5 rounded-3 bg-white border h-100 shadow-2xs d-flex flex-column justify-content-between {{ ($penyataTahunanV2->status_pengerusi ?? '') === 'DISAHKAN' ? 'border-success-subtle' : '' }}">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                <span class="badge rounded-circle {{ ($penyataTahunanV2->status_pengerusi ?? '') === 'DISAHKAN' ? 'bg-success text-white' : (($penyataTahunanV2->status_pengerusi ?? '') === 'MENUNGGU' ? 'bg-warning text-dark' : 'bg-secondary text-white') }} d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 22px; height: 22px; font-size: 11px;">3</span>
                                @if(($penyataTahunanV2->status_pengerusi ?? '') === 'DISAHKAN')
                                    <span class="badge bg-success rounded-pill px-2 py-0.5" style="font-size: 10px;">Disahkan</span>
                                @elseif(($penyataTahunanV2->status_pengerusi ?? '') === 'MENUNGGU')
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5" style="font-size: 10px;">Menunggu</span>
                                @elseif(($penyataTahunanV2->status_pengerusi ?? '') === 'KUIRI')
                                    <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 10px;">Kuiri</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-0.5" style="font-size: 10px;">Draf</span>
                                @endif
                            </div>
                            <div class="fw-bold text-dark small">Pengerusi</div>
                            <div class="text-muted" style="font-size: 11px;">
                                Pengesahan Penyata
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Fasa 4: Perakuan Dwi-Pemeriksa --}}
                <div class="col-12 col-md">
                    @php
                        $statusAuditCountV2 = (($penyataTahunanV2->status_pemeriksa_1 ?? '') === 'DIPERAKUKAN' ? 1 : 0) + (($penyataTahunanV2->status_pemeriksa_2 ?? '') === 'DIPERAKUKAN' ? 1 : 0);
                    @endphp
                    <div class="p-2.5 rounded-3 bg-white border h-100 shadow-2xs d-flex flex-column justify-content-between {{ $statusAuditCountV2 === 2 ? 'border-success-subtle' : '' }}">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                <span class="badge rounded-circle {{ $statusAuditCountV2 === 2 ? 'bg-success text-white' : ($statusAuditCountV2 === 1 ? 'bg-warning text-dark' : 'bg-secondary text-white') }} d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 22px; height: 22px; font-size: 11px;">4</span>
                                <span class="badge {{ $statusAuditCountV2 === 2 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                    {{ $statusAuditCountV2 }}/2 Perakuan
                                </span>
                            </div>
                            <div class="fw-bold text-dark small">Pemeriksa 1 &amp; 2</div>
                            <div class="text-muted" style="font-size: 11px;">
                                Audit Dwi-Pemeriksa
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Fasa 5: Sedia AGM Bil. 2 --}}
                <div class="col-12 col-md">
                    <div class="p-2.5 rounded-3 bg-white border h-100 shadow-2xs d-flex flex-column justify-content-between {{ ($penyataTahunanV2->status_keseluruhan ?? '') === 'LENGKAP_AUDIT' ? 'border-success bg-success bg-opacity-10' : '' }}">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                <span class="badge rounded-circle {{ ($penyataTahunanV2->status_keseluruhan ?? '') === 'LENGKAP_AUDIT' ? 'bg-success text-white' : 'bg-secondary text-white' }} d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 22px; height: 22px; font-size: 11px;">5</span>
                                @if(($penyataTahunanV2->status_keseluruhan ?? '') === 'LENGKAP_AUDIT')
                                    <span class="badge bg-success rounded-pill px-2 py-0.5" style="font-size: 10px;">Sedia</span>
                                @else
                                    <span class="badge bg-light text-muted border rounded-pill px-2 py-0.5" style="font-size: 10px;">Terkunci</span>
                                @endif
                            </div>
                            <div class="fw-bold text-dark small">Sedia AGM</div>
                            <div class="text-muted" style="font-size: 11px;">
                                Bentang Mesyuarat
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. STATUS TINDAKAN KHAS PENYATA TAHUNAN --}}
            @if(($bulanDisahkanCountV2 ?? 0) === 12 && ($penyataTahunanV2->status_keseluruhan ?? '') === 'DRAF')
                <div class="p-3.5 p-md-4 rounded-3 bg-white border border-2 border-success shadow-sm mb-3 position-relative overflow-hidden">
                    <div class="position-absolute top-0 end-0 bg-success text-white px-3 py-1 rounded-bottom-start small fw-bold" style="font-size: 11px;">
                        <i class="fa-solid fa-bell me-1"></i> TINDAKAN SEGERA DIPERLUKAN
                    </div>
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 pt-2 pt-lg-0">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm"
                                style="width: 48px; height: 48px; font-size: 22px;">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge bg-success text-white px-2.5 py-1 rounded-pill fw-bold" style="font-size: 11px;">
                                        <i class="fa-solid fa-flag-checkered me-1"></i> 12 Bulan Lengkap!
                                    </span>
                                    <h5 class="fw-bold text-success mb-0">Hantar Penyata Tahunan untuk Audit AGM Bil. 2</h5>
                                </div>
                                <p class="text-dark small mb-2" style="font-size: 13px; line-height: 1.5;">
                                    Kesemua <strong>12 bulan laporan transaksi bagi tahun {{ $tahunV2 }} telah disahkan oleh Pengerusi</strong>. 
                                    Sila hantar penyata tahunan ini kepada Pengerusi &amp; Pemeriksa Kira-Kira 1 &amp; 2 untuk perakuan audit rasmi.
                                </p>
                            </div>
                        </div>

                        <div class="flex-shrink-0 d-flex flex-column gap-2 text-lg-end">
                            <form action="{{ route('surau.kewangan_v2.penyata.hantar') }}" method="POST" id="formHantarPenyataTahunanDash">
                                @csrf
                                <input type="hidden" name="tahun" value="{{ $tahunV2 }}">
                                <button type="button"
                                        id="btnHantarPenyataTahunanDash"
                                        class="btn btn-success btn-md fw-bold px-4 py-2 rounded-pill shadow-sm text-nowrap w-100">
                                    <i class="fa-solid fa-paper-plane me-1.5"></i> Hantar untuk Audit AGM
                                </button>
                            </form>
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}"
                               class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">
                                <i class="fa-solid fa-chart-line me-1"></i> Semak Tab Tahunan Dahulu
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 3. BARISAN STATUS 12 BULAN (QUICK MATRIX) --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <span class="small fw-semibold text-secondary me-1" style="font-size: 11px;">Status 12 Bulan Lejar:</span>
                    @foreach($bulanMatriksV2 ?? [] as $bm)
                        <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bm['kod']]) }}"
                           class="btn btn-xs rounded-pill px-2.5 py-0.5 text-decoration-none fw-semibold {{ $bm['status'] === 'DISAHKAN' ? 'btn-success' : ($bm['status'] === 'MENUNGGU' ? 'btn-warning text-dark' : ($bm['status'] === 'KUIRI' ? 'btn-danger text-white' : 'btn-light border text-muted')) }}"
                           style="font-size: 11px;"
                           title="Bulan {{ $bm['nama'] }} (Status: {{ $bm['status'] }})">
                            {{ substr($bm['nama'], 0, 3) }}
                            @if($bm['status'] === 'DISAHKAN')
                                <i class="fa-solid fa-check ms-0.5" style="font-size: 9px;"></i>
                            @elseif($bm['status'] === 'MENUNGGU')
                                <i class="fa-solid fa-clock ms-0.5" style="font-size: 9px;"></i>
                            @elseif($bm['status'] === 'KUIRI')
                                <i class="fa-solid fa-triangle-exclamation ms-0.5" style="font-size: 9px;"></i>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if(isset($bulanPerluTindakanV2) && ($bulanDisahkanCountV2 ?? 0) < 12)
                    <div>
                        <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bulanPerluTindakanV2['kod']]) }}"
                           class="btn btn-warning btn-sm fw-bold px-3 py-1 rounded-pill text-dark" style="font-size: 12px;">
                            <span>Lengkapkan Bulan {{ $bulanPerluTindakanV2['nama'] }} ({{ $bulanPerluTindakanV2['status'] }})</span>
                            <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- SEKSYEN 4: SENARAI TRANSAKSI TERKINI DIREKODKAN (LEJAR V2)                --}}
    {{-- ========================================================================= --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Transaksi Lejar Terkini (Modul V2)</h6>
                    <small class="text-muted">5 rekod aliran tunai terkini yang direkodkan ke dalam lejar digital.</small>
                </div>
            </div>
            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}" class="btn btn-sm btn-outline-primary fw-semibold rounded-pill px-3">
                Lihat Semua Lejar <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small text-uppercase">
                            <th class="ps-3 py-2.5" style="font-size: 0.75rem;">Tarikh</th>
                            <th class="py-2.5" style="font-size: 0.75rem;">Jenis</th>
                            <th class="py-2.5" style="font-size: 0.75rem;">Kategori &amp; Keterangan</th>
                            <th class="text-end py-2.5" style="font-size: 0.75rem;">Jumlah (RM)</th>
                            <th class="pe-3 text-center py-2.5" style="font-size: 0.75rem;">Status Lejar Bulan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerkiniV2 as $t)
                            <tr>
                                <td class="ps-3 text-secondary small fw-semibold">
                                    {{ $t->tarikh ? $t->tarikh->format('d/m/Y') : '-' }}
                                </td>
                                <td>
                                    @if($t->jenis === 'PENDAPATAN')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle rounded-pill px-2.5 py-1">
                                            <i class="fa-solid fa-arrow-down-left me-1"></i>Pendapatan
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle rounded-pill px-2.5 py-1">
                                            <i class="fa-solid fa-arrow-up-right me-1"></i>Perbelanjaan
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold text-dark small">{{ $t->kategori }}</div>
                                    <div class="small text-muted">{{ Str::limit($t->keterangan ?: '-', 60) }}</div>
                                </td>
                                <td class="text-end fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                    {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                                </td>
                                <td class="text-center pe-3">
                                    @php
                                        $bulanTx = $t->tarikh ? $t->tarikh->format('Y-m') : null;
                                        $tutupBulanItem = $bulanTx ? ($senaraiTutupV2[$bulanTx] ?? null) : null;
                                    @endphp
                                    @if($tutupBulanItem && $tutupBulanItem->status === 'DISAHKAN')
                                        <span class="badge bg-success rounded-pill px-2.5 py-0.5"><i class="fa-solid fa-check me-1"></i>Disahkan</span>
                                    @elseif($tutupBulanItem && $tutupBulanItem->status === 'MENUNGGU')
                                        <span class="badge bg-warning text-dark rounded-pill px-2.5 py-0.5"><i class="fa-solid fa-clock me-1"></i>Menunggu</span>
                                    @elseif($tutupBulanItem && $tutupBulanItem->status === 'KUIRI')
                                        <span class="badge bg-danger rounded-pill px-2.5 py-0.5"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2.5 py-0.5">Draf</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted small">
                                    <i class="fa-regular fa-folder-open fa-2x mb-2 opacity-50 d-block"></i>
                                    Belum ada transaksi direkodkan dalam Modul Kewangan V2. Sila klik <strong>Rekod / Buka Lejar</strong> untuk merekod transaksi pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnHantar = document.getElementById('btnHantarPenyataTahunanDash');
    if (btnHantar) {
        btnHantar.addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Hantar Penyata Tahunan?',
                html: 'Adakah anda pasti mahu menghantar <strong>Penyata Kewangan Tahunan Tahun {{ $tahunV2 }}</strong> untuk semakan Pengerusi dan Pemeriksa Kira-Kira 1 & 2 (Audit AGM Bil. 2)?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Ya, Hantar Sekarang',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('formHantarPenyataTahunanDash').submit();
                }
            });
        });
    }
});
</script>
@endpush
@endsection
