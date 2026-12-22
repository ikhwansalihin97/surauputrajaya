@extends('layouts.app')

@push('styles')
<style>
    .bendahari-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .bendahari-corp-card.is-clickable:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
    }

    .bendahari-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .bendahari-action-row {
        transition: background-color 0.15s ease;
    }

    .bendahari-action-row:hover {
        background-color: #f8fafc;
    }

    .btn-hero-glass-dash {
        background: rgba(255, 255, 255, 0.15);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: background-color 0.18s ease, border-color 0.18s ease;
    }

    .btn-hero-glass-dash:hover {
        background: rgba(255, 255, 255, 0.26);
        border-color: rgba(255, 255, 255, 0.6);
        color: #ffffff;
    }

    .bendahari-step-num {
        width: 32px;
        height: 32px;
        border-radius: 0.55rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.74rem;
        font-weight: 700;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }

    .bendahari-side-tabs .nav-link {
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 0.55rem;
        padding: 0.5rem 0.65rem;
        transition: all 0.15s ease;
    }

    .bendahari-side-tabs .nav-link:hover:not(.active) {
        background-color: #e2e8f0;
        color: #1e293b;
    }

    .bendahari-side-tabs .nav-link.active {
        background-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .bendahari-side-scroll {
        max-height: 360px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .bendahari-side-scroll::-webkit-scrollbar {
        width: 5px;
    }

    .bendahari-side-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 999px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

    @include('surau._pemilih')

    @php
        $jumlahTindakanBendahari = isset($tindakanPenting) ? $tindakanPenting->count() : 0;
        $tabTindakanBendahariAktif = $jumlahTindakanBendahari > 0;
        $statusAuditCountV2 = (($penyataTahunanV2->status_pemeriksa_1 ?? '') === 'DIPERAKUKAN' ? 1 : 0)
            + (($penyataTahunanV2->status_pemeriksa_2 ?? '') === 'DIPERAKUKAN' ? 1 : 0);
        $statusTahunan = $penyataTahunanV2->status_keseluruhan ?? 'DRAF';
        $statusPengerusiTahunan = $penyataTahunanV2->status_pengerusi ?? 'DRAF';
    @endphp

    {{-- ── 1. HERO WELCOME CARD BENDAHARI ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-wallet me-1"></i> DASHBOARD BENDAHARI SURAU
                </span>
                <span class="badge bg-white text-success fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-circle-check me-1"></i> SURAU BERDAFTAR
                </span>
                @if($jumlahTindakanBendahari > 0)
                    <a href="#widgetTindakanPautanBendahari"
                       id="btnHeroTindakanBendahari"
                       class="badge bg-danger text-white fw-bold text-decoration-none shadow-sm"
                       style="font-size: 0.72rem; cursor: pointer;"
                       title="Klik untuk lihat senarai tindakan segera">
                        <i class="fa-solid fa-bell me-1"></i> {{ $jumlahTindakanBendahari }} TINDAKAN SEGERA
                    </a>
                @else
                    <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50 fw-semibold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> Tiada Tindakan Tertunggak
                    </span>
                @endif
            </div>
            <h4 class="fw-bold text-white mb-1">{{ $surau->nama_surau }}</h4>
            <div class="text-white-50 small">
                No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
            </div>
            <div class="text-white-50 mt-1" style="font-size: 0.78rem;">
                Sesi Semasa: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Aktif' }}</strong>
                &nbsp;&bull;&nbsp; Akaun Bank: <strong class="text-white">{{ $surau->nama_bank ?: 'Belum Direkod' }}</strong>@if($surau->no_akaun_bank) <span class="font-monospace text-white">({{ $surau->no_akaun_bank }})</span>@endif
                @if($surau->tarikh_pembukaan_akaun)
                    &nbsp;&bull;&nbsp; Dibuka: <strong class="text-white">{{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}</strong>
                @endif
                &nbsp;&bull;&nbsp; Tahun Kewangan: <strong class="text-white">{{ $tahunV2 }}</strong>
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN PANTAS BENDAHARI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="small fw-semibold text-muted">
            <i class="fa-solid fa-bolt text-success me-1.5"></i> Tindakan Pantas Bendahari
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}" class="btn btn-success btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-plus-circle me-1"></i> Rekod Transaksi
            </a>
            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Penyata Tahunan {{ $tahunV2 }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2. BAR 4 KAD KPI KEWANGAN FULL-WIDTH (SENTIASA KELIHATAN DI ATAS) ── --}}
    <div class="row g-3 mb-4">
        {{-- KPI 1: Pendapatan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bendahari-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="bendahari-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                        <i class="fa-solid fa-arrow-down-left"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.68rem;">
                        Masuk
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Jumlah Pendapatan ({{ $tahunV2 }})</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">RM {{ number_format($totalPendapatanV2, 2) }}</h4>
                <div class="text-muted" style="font-size: 0.74rem;">Kutipan tabung &amp; sumbangan</div>
            </div>
        </div>

        {{-- KPI 2: Perbelanjaan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bendahari-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="bendahari-kpi-icon" style="background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca;">
                        <i class="fa-solid fa-arrow-up-right"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 0.68rem;">
                        Keluar
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Jumlah Perbelanjaan ({{ $tahunV2 }})</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">RM {{ number_format($totalPerbelanjaanV2, 2) }}</h4>
                <div class="text-muted" style="font-size: 0.74rem;">Utiliti &amp; pengurusan surau</div>
            </div>
        </div>

        {{-- KPI 3: Baki Buku Tunai --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bendahari-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="bendahari-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-scale-balanced"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.68rem;">
                        Baki Bersih
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Baki Buku Tunai</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 {{ $bakiBukuV2 >= 0 ? 'text-dark' : 'text-danger' }}">
                    RM {{ number_format($bakiBukuV2, 2) }}
                </h4>
                <div class="text-muted" style="font-size: 0.74rem;">Termasuk baki awal RM {{ number_format($bakiAwalV2, 2) }}</div>
            </div>
        </div>

        {{-- KPI 4: Kemajuan 12 Bulan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}" class="text-decoration-none d-block h-100">
                <div class="bendahari-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <span class="bendahari-kpi-icon" style="background-color: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1;">
                            <i class="fa-solid fa-calendar-check"></i>
                        </span>
                        <span class="badge rounded-pill font-monospace fw-bold" style="background-color: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1; font-size: 0.7rem;">
                            {{ $peratusAgmV2 }}%
                        </span>
                    </div>
                    <div class="text-muted small fw-semibold">Pengesahan 12 Bulan</div>
                    <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">{{ $bulanDisahkanCountV2 }}/12</h4>
                    <div class="text-muted" style="font-size: 0.74rem;">
                        @if($bulanKuiriCountV2 > 0)
                            <span class="text-danger fw-bold">{{ $bulanKuiriCountV2 }} kuiri</span> &bull;
                        @endif
                        {{ $bulanMenungguCountV2 }} menunggu Pengerusi
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR UTAMA: RUANG KERJA KIRI (8) + SIDE PANEL KANAN (4) ── --}}
    <div class="row g-4 align-items-start">

        {{-- KOLUM KIRI (8/12): ALUR KERJA PENYATA + TRANSAKSI LEJAR TERKINI --}}
        <div class="col-xl-8 col-lg-8">

            {{-- A. ALUR KERJA PENYATA TAHUNAN & AUDIT AGM BIL. 2 (5 FASA + MATRIKS 12 BULAN) --}}
            <div class="bendahari-corp-card overflow-hidden mb-4">
        <div class="bg-white py-3 px-4" style="border-bottom: 1px solid #f1f5f9;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="fa-solid fa-route me-2" style="color: #1e3a8a;"></i>Alur Kerja Penyata Tahunan &amp; Audit AGM Bil. 2 ({{ $tahunV2 }})
                        </h6>
                        <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.68rem;">
                            Tatakelola JAWI
                        </span>
                    </div>
                    <small class="text-muted">
                        Status Semasa:
                        @if($statusTahunan === 'LENGKAP_AUDIT')
                            <span class="text-success fw-bold">Lengkap Diaudit &amp; Sedia Dibentangkan</span>
                        @elseif($statusTahunan === 'MENUNGGU_AUDIT')
                            <span class="fw-bold" style="color: #0284c7;">Dalam Tindakan Pemeriksa Kira-Kira 1 &amp; 2</span>
                        @elseif($statusTahunan === 'MENUNGGU_PENGERUSI')
                            <span class="fw-bold" style="color: #1e3a8a;">Menunggu Pengesahan Pengerusi</span>
                        @elseif($bulanDisahkanCountV2 === 12)
                            <span class="text-success fw-bold">12 Bulan Disahkan &bull; Sedia Dihantar</span>
                        @else
                            <span class="text-dark fw-semibold">{{ $bulanDisahkanCountV2 }}/12 Bulan Disahkan (Baki {{ 12 - $bulanDisahkanCountV2 }} bulan)</span>
                        @endif
                    </small>
                </div>

                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}"
                       class="btn btn-outline-primary btn-sm fw-semibold rounded-2 px-3">
                        <i class="fa-solid fa-chart-line me-1"></i> Tab Tahunan
                    </a>
                    <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}"
                       class="btn btn-sm text-white fw-semibold rounded-2 px-3 shadow-sm"
                       style="background-color: #1e3a8a; border-color: #1e3a8a;">
                        <i class="fa-solid fa-plus-circle me-1"></i> Rekod Transaksi
                    </a>
                </div>
            </div>
        </div>

        <div class="p-3 p-md-4">
            {{-- 5 FASA PIPELINE AGM --}}
            <div class="row g-3 mb-4">
                {{-- Fasa 01 --}}
                <div class="col-6 col-md">
                    @php $f1Ok = ($bakiAwalV2 ?? 0) > 0; @endphp
                    <div class="p-3 rounded-3 h-100" style="{{ $f1Ok ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : 'background-color:#fffbeb; border:1px solid #fde68a;' }}">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold {{ $f1Ok ? 'text-success' : 'text-warning-emphasis' }}" style="font-size: 0.7rem;">01</span>
                            <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.68rem;"></i>
                        </div>
                        <div class="fw-bold text-dark small">Baki Awal 1 Jan</div>
                        <div class="font-monospace fw-semibold mt-1 {{ $f1Ok ? 'text-success' : 'text-warning-emphasis' }}" style="font-size: 0.74rem;">
                            RM {{ number_format($bakiAwalV2 ?? 0, 2) }}
                        </div>
                    </div>
                </div>

                {{-- Fasa 02 --}}
                <div class="col-6 col-md">
                    @php $f2Ok = ($bulanDisahkanCountV2 ?? 0) === 12; @endphp
                    <div class="p-3 rounded-3 h-100" style="{{ $f2Ok ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : 'background-color:#eff6ff; border:1px solid #bfdbfe;' }}">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold {{ $f2Ok ? 'text-success' : 'text-primary' }}" style="font-size: 0.7rem;">02</span>
                            <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.68rem;"></i>
                        </div>
                        <div class="fw-bold text-dark small">Lejar 12 Bulan</div>
                        <div class="fw-semibold mt-1 {{ $f2Ok ? 'text-success' : 'text-primary' }}" style="font-size: 0.74rem;">
                            {{ $bulanDisahkanCountV2 ?? 0 }}/12 Bulan
                        </div>
                    </div>
                </div>

                {{-- Fasa 03 --}}
                <div class="col-6 col-md">
                    @php $f3Ok = $statusPengerusiTahunan === 'DISAHKAN'; @endphp
                    <div class="p-3 rounded-3 h-100" style="{{ $f3Ok ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : ($statusPengerusiTahunan === 'MENUNGGU' ? 'background-color:#fffbeb; border:1px solid #fde68a;' : ($statusPengerusiTahunan === 'KUIRI' ? 'background-color:#fef2f2; border:1px solid #fecaca;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;')) }}">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold {{ $f3Ok ? 'text-success' : 'text-secondary' }}" style="font-size: 0.7rem;">03</span>
                            <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.68rem;"></i>
                        </div>
                        <div class="fw-bold text-dark small">Pengerusi</div>
                        <div class="fw-semibold mt-1 {{ $f3Ok ? 'text-success' : ($statusPengerusiTahunan === 'KUIRI' ? 'text-danger' : ($statusPengerusiTahunan === 'MENUNGGU' ? 'text-warning-emphasis' : 'text-muted')) }}" style="font-size: 0.74rem;">
                            {{ $f3Ok ? 'Disahkan' : ($statusPengerusiTahunan === 'MENUNGGU' ? 'Menunggu' : ($statusPengerusiTahunan === 'KUIRI' ? 'Kuiri' : 'Draf')) }}
                        </div>
                    </div>
                </div>

                {{-- Fasa 04 --}}
                <div class="col-6 col-md">
                    <div class="p-3 rounded-3 h-100" style="{{ $statusAuditCountV2 === 2 ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : ($statusAuditCountV2 === 1 ? 'background-color:#eff6ff; border:1px solid #bfdbfe;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;') }}">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold {{ $statusAuditCountV2 === 2 ? 'text-success' : 'text-secondary' }}" style="font-size: 0.7rem;">04</span>
                            <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.68rem;"></i>
                        </div>
                        <div class="fw-bold text-dark small">Pemeriksa 1 &amp; 2</div>
                        <div class="fw-semibold mt-1 {{ $statusAuditCountV2 === 2 ? 'text-success' : 'text-muted' }}" style="font-size: 0.74rem;">
                            {{ $statusAuditCountV2 }}/2 Perakuan
                        </div>
                    </div>
                </div>

                {{-- Fasa 05 --}}
                <div class="col-12 col-md">
                    @php $f5Ok = $statusTahunan === 'LENGKAP_AUDIT'; @endphp
                    <div class="p-3 rounded-3 h-100" style="{{ $f5Ok ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;' }}">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold {{ $f5Ok ? 'text-success' : 'text-secondary' }}" style="font-size: 0.7rem;">05</span>
                            <i class="fa-solid {{ $f5Ok ? 'fa-check text-success' : 'fa-lock text-muted opacity-50' }}" style="font-size: 0.68rem;"></i>
                        </div>
                        <div class="fw-bold text-dark small">Sedia AGM Bil. 2</div>
                        <div class="fw-semibold mt-1 {{ $f5Ok ? 'text-success' : 'text-muted' }}" style="font-size: 0.74rem;">
                            {{ $f5Ok ? 'Sedia Dibentang' : 'Terkunci' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- STATUS TINDAKAN KHAS: 12 BULAN LENGKAP -> HANTAR PENYATA TAHUNAN --}}
            @if(($bulanDisahkanCountV2 ?? 0) === 12 && $statusTahunan === 'DRAF')
                <div class="p-4 rounded-3 mb-4" style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a !important;">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="badge bg-success text-white rounded-pill px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-flag-checkered me-1"></i> 12 Bulan Lengkap
                                </span>
                                <h6 class="fw-bold text-success mb-0">Hantar Penyata Tahunan untuk Audit AGM Bil. 2</h6>
                            </div>
                            <p class="text-dark small mb-0" style="line-height: 1.55;">
                                Kesemua <strong>12 bulan laporan transaksi tahun {{ $tahunV2 }} telah disahkan oleh Pengerusi</strong>.
                                Sila hantar penyata tahunan ini untuk pengesahan Pengerusi &amp; perakuan Pemeriksa Kira-Kira 1 &amp; 2.
                            </p>
                        </div>

                        <div class="flex-shrink-0 d-flex flex-wrap gap-2">
                            <form action="{{ route('surau.kewangan_v2.penyata.hantar') }}" method="POST" id="formHantarPenyataTahunanDash" class="m-0">
                                @csrf
                                <input type="hidden" name="tahun" value="{{ $tahunV2 }}">
                                <button type="button"
                                        id="btnHantarPenyataTahunanDash"
                                        class="btn btn-success btn-sm fw-bold px-4 py-2 rounded-2 shadow-sm text-nowrap">
                                    <i class="fa-solid fa-paper-plane me-1"></i> Hantar untuk Audit AGM
                                </button>
                            </form>
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}"
                               class="btn btn-outline-secondary btn-sm fw-semibold rounded-2 px-3 py-2 bg-white">
                                Semak Tab Tahunan
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            {{-- BARISAN MATRIKS 12 BULAN --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-3 border-top">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-semibold text-secondary me-1" style="font-size: 0.75rem;">Status 12 Bulan:</span>
                    @foreach($bulanMatriksV2 ?? [] as $bm)
                        @php
                            $bmStyle = match($bm['status']) {
                                'DISAHKAN' => 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;',
                                'MENUNGGU' => 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;',
                                'KUIRI'    => 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;',
                                default    => 'background-color:#f8fafc; color:#64748b; border:1px solid #e2e8f0;',
                            };
                        @endphp
                        <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bm['kod']]) }}"
                           class="badge rounded-pill px-2 py-1 text-decoration-none fw-semibold"
                           style="font-size: 0.72rem; {{ $bmStyle }}"
                           title="Bulan {{ $bm['nama'] }} (Status: {{ $bm['status'] }})">
                            {{ substr($bm['nama'], 0, 3) }}
                            @if($bm['status'] === 'DISAHKAN')
                                <i class="fa-solid fa-check ms-1" style="font-size: 0.62rem;"></i>
                            @elseif($bm['status'] === 'MENUNGGU')
                                <i class="fa-solid fa-clock ms-1" style="font-size: 0.62rem;"></i>
                            @elseif($bm['status'] === 'KUIRI')
                                <i class="fa-solid fa-triangle-exclamation ms-1" style="font-size: 0.62rem;"></i>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if(isset($bulanPerluTindakanV2) && ($bulanDisahkanCountV2 ?? 0) < 12)
                    <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bulanPerluTindakanV2['kod']]) }}"
                       class="btn btn-sm btn-outline-primary fw-semibold px-3 py-1 rounded-2">
                        Lengkapkan {{ $bulanPerluTindakanV2['nama'] }} ({{ $bulanPerluTindakanV2['status'] }})
                        <i class="fa-solid fa-arrow-right ms-1 fa-xs"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ── 5. TRANSAKSI LEJAR TERKINI (MODUL V2) ── --}}
    <div class="bendahari-corp-card overflow-hidden mb-4">
        <div class="bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1px solid #f1f5f9;">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-clock-rotate-left me-2" style="color: #1e3a8a;"></i>Transaksi Lejar Terkini (Modul V2)
                </h6>
                <small class="text-muted">5 rekod aliran tunai terkini yang direkodkan ke dalam lejar digital.</small>
            </div>
            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}" class="btn btn-sm btn-outline-primary fw-semibold rounded-2 px-3">
                Lihat Semua Lejar <i class="fa-solid fa-arrow-right ms-1 fa-xs"></i>
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4 py-2">Tarikh</th>
                        <th class="py-2">Jenis</th>
                        <th class="py-2">Kategori &amp; Keterangan</th>
                        <th class="text-end py-2">Jumlah (RM)</th>
                        <th class="pe-4 text-center py-2">Status Lejar Bulan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksiTerkiniV2 as $t)
                        <tr>
                            <td class="ps-4 text-secondary small fw-semibold font-monospace">
                                {{ $t->tarikh ? $t->tarikh->format('d/m/Y') : '-' }}
                            </td>
                            <td>
                                @if($t->jenis === 'PENDAPATAN')
                                    <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                                        <i class="fa-solid fa-arrow-down-left me-1"></i>Pendapatan
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                                        <i class="fa-solid fa-arrow-up-right me-1"></i>Perbelanjaan
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark small">{{ $t->kategori }}</div>
                                <div class="small text-muted">{{ Str::limit($t->keterangan ?: '-', 60) }}</div>
                            </td>
                            <td class="text-end font-monospace fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                            </td>
                            <td class="text-center pe-4">
                                @php
                                    $bulanTx = $t->tarikh ? $t->tarikh->format('Y-m') : null;
                                    $tutupBulanItem = $bulanTx ? ($senaraiTutupV2[$bulanTx] ?? null) : null;
                                @endphp
                                @if($tutupBulanItem && $tutupBulanItem->status === 'DISAHKAN')
                                    <span class="badge rounded-pill px-2 py-1" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                                        <i class="fa-solid fa-check me-1"></i>Disahkan
                                    </span>
                                @elseif($tutupBulanItem && $tutupBulanItem->status === 'MENUNGGU')
                                    <span class="badge rounded-pill px-2 py-1" style="background-color: #fffbeb; color: #92400e; border: 1px solid #fde68a;">
                                        <i class="fa-solid fa-clock me-1"></i>Menunggu
                                    </span>
                                @elseif($tutupBulanItem && $tutupBulanItem->status === 'KUIRI')
                                    <span class="badge rounded-pill px-2 py-1" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2 py-1 bg-light text-secondary border">Draf</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted small">
                                <i class="fa-regular fa-folder-open fa-2x mb-2 opacity-50 d-block"></i>
                                Belum ada transaksi direkodkan dalam Modul Kewangan V2. Sila klik <strong>Rekod Transaksi</strong> untuk bermula.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

        </div>{{-- /KOLUM KIRI --}}

        {{-- ================================================================= --}}
        {{-- SIDE PANEL KANAN (STICKY): TAB TINDAKAN & PAUTAN + RINGKASAN      --}}
        {{-- ================================================================= --}}
        <div class="col-xl-4 col-lg-4">
            <div class="position-sticky d-flex flex-column gap-4" style="top: 1.25rem;">

                {{-- WIDGET 1: TAB TINDAKAN SEGERA & PAUTAN PANTAS BENDAHARI --}}
                <div class="bendahari-corp-card overflow-hidden" id="widgetTindakanPautanBendahari" style="scroll-margin-top: 84px;">
                    <div class="p-2 bg-light border-bottom">
                        <ul class="nav nav-pills nav-fill gap-1 bendahari-side-tabs" id="bendahariSidePanelTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabTindakanBendahariAktif ? 'active' : '' }}"
                                        id="tab-bendahari-tindakan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-bendahari-tindakan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-bendahari-tindakan"
                                        aria-selected="{{ $tabTindakanBendahariAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bell me-1"></i> Tindakan Segera
                                    <span class="badge rounded-pill ms-1 font-monospace {{ $jumlahTindakanBendahari > 0 ? 'bg-danger text-white' : 'bg-secondary bg-opacity-25 text-dark' }}" style="font-size: 0.68rem;">
                                        {{ $jumlahTindakanBendahari }}
                                    </span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ !$tabTindakanBendahariAktif ? 'active' : '' }}"
                                        id="tab-bendahari-pautan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-bendahari-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-bendahari-pautan"
                                        aria-selected="{{ !$tabTindakanBendahariAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bolt me-1"></i> Pautan Pantas
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="bendahariSidePanelTabContent">
                        {{-- TAB 1: TINDAKAN SEGERA --}}
                        <div class="tab-pane fade {{ $tabTindakanBendahariAktif ? 'show active' : '' }}" id="pane-bendahari-tindakan" role="tabpanel" aria-labelledby="tab-bendahari-tindakan">
                            @if($jumlahTindakanBendahari > 0)
                                <div class="list-group list-group-flush bendahari-side-scroll">
                                    @foreach($tindakanPenting as $tindakan)
                                        @php
                                            $accentCol = match($tindakan['tahap']) {
                                                'danger'  => '#dc2626',
                                                'warning' => '#d97706',
                                                'primary' => '#1e40af',
                                                'success' => '#16a34a',
                                                default   => '#0284c7',
                                            };
                                            $pillStyle = match($tindakan['tahap']) {
                                                'danger'  => 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;',
                                                'warning' => 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;',
                                                'primary' => 'background-color:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe;',
                                                'success' => 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;',
                                                default   => 'background-color:#f0f9ff; color:#0369a1; border:1px solid #bae6fd;',
                                            };
                                        @endphp
                                        <a href="{{ $tindakan['pautan'] }}"
                                           class="list-group-item list-group-item-action bendahari-action-row px-3 py-2.5 text-decoration-none"
                                           style="border-left: 4px solid {{ $accentCol }} !important;">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <span class="badge fw-bold" style="font-size: 0.64rem; {{ $pillStyle }}">
                                                    {{ str_replace('_', ' ', $tindakan['kategori']) }}
                                                </span>
                                                <span class="fw-semibold text-nowrap" style="font-size: 0.72rem; color: #1e40af;">
                                                    {{ $tindakan['label_butang'] }} <i class="fa-solid fa-arrow-right fa-xs ms-0.5"></i>
                                                </span>
                                            </div>
                                            <div class="fw-bold text-dark" style="font-size: 0.82rem; line-height: 1.3;">
                                                {{ $tindakan['tajuk'] }}
                                            </div>
                                            <div class="text-muted mt-0.5" style="font-size: 0.73rem; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                {{ $tindakan['penerangan'] }}
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-4 text-center">
                                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-2" style="width: 42px; height: 42px;">
                                        <i class="fa-solid fa-circle-check fa-lg"></i>
                                    </div>
                                    <div class="fw-bold text-success small">Tiada Tindakan Tertunggak</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">Semua transaksi, penutupan bulanan dan urusan lejar anda berada dalam keadaan teratur.</div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: PAUTAN PANTAS BENDAHARI --}}
                        <div class="tab-pane fade {{ !$tabTindakanBendahariAktif ? 'show active' : '' }}" id="pane-bendahari-pautan" role="tabpanel" aria-labelledby="tab-bendahari-pautan">
                            <div class="list-group list-group-flush">
                                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}"
                                   class="list-group-item list-group-item-action bendahari-action-row px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="bendahari-step-num" style="background-color: #eff6ff; color: #1e3a8a;">01</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Lejar &amp; Penutupan Bulanan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Rekod transaksi &amp; muat naik penyata bank</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                                        {{ $bulanDisahkanCountV2 }}/12
                                    </span>
                                </a>

                                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}"
                                   class="list-group-item list-group-item-action bendahari-action-row px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="bendahari-step-num" style="background-color: #f0fdfa; color: #0f766e;">02</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Penyata Tahunan {{ $tahunV2 }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Hantar penyata &amp; pantau audit AGM Bil. 2</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>

                                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan', 'modal' => 'akaun-bank']) }}"
                                   class="list-group-item list-group-item-action bendahari-action-row px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="bendahari-step-num" style="background-color: #f0f9ff; color: #0284c7;">03</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Akaun Bank Rasmi Surau</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $surau->nama_bank ?: 'Kemaskini maklumat bank surau' }}</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>

                                <a href="{{ route('laporan.index') }}"
                                   class="list-group-item list-group-item-action bendahari-action-row px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="bendahari-step-num" style="background-color: #f0fdf4; color: #15803d;">04</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pusat Laporan Kewangan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Cetak PDF &amp; eksport Excel aliran tunai</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- WIDGET 2: RINGKASAN KEDUDUKAN PENYATA TAHUNAN --}}
                <div class="bendahari-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between gap-2" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">Ringkasan Penyata {{ $tahunV2 }}</div>
                        <span class="badge rounded-pill font-monospace fw-semibold px-2 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.68rem;">
                            Audit {{ $statusAuditCountV2 }}/2
                        </span>
                    </div>
                    <div class="p-4">
                        <div class="p-3 bg-light rounded-3 border small mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Baki Awal 1 Jan:</span>
                                <span class="fw-semibold font-monospace">RM {{ number_format($bakiAwalV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Pendapatan:</span>
                                <span class="text-success fw-semibold font-monospace">+ RM {{ number_format($totalPendapatanV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Perbelanjaan:</span>
                                <span class="text-danger fw-semibold font-monospace">- RM {{ number_format($totalPerbelanjaanV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between pt-2 border-top">
                                <span class="fw-bold text-dark">Baki Buku Tunai:</span>
                                <span class="fw-bold font-monospace" style="color: #1e3a8a;">RM {{ number_format($bakiBukuV2, 2) }}</span>
                            </div>
                        </div>
                        <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahunV2) }}" class="btn btn-sm btn-outline-primary w-100 fw-semibold rounded-2 py-2">
                            <i class="fa-solid fa-file-invoice-dollar me-1"></i> Papar Penyata Tahunan {{ $tahunV2 }}
                        </a>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnHeroTindakan = document.getElementById('btnHeroTindakanBendahari');
    const tabTindakanBtn = document.getElementById('tab-bendahari-tindakan');
    if (btnHeroTindakan && tabTindakanBtn) {
        btnHeroTindakan.addEventListener('click', function () {
            if (window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(tabTindakanBtn).show();
            } else {
                tabTindakanBtn.click();
            }
        });
    }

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
