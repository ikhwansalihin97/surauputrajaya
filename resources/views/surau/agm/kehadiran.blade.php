@extends('layouts.app')

@push('styles')
<style>
    .agm-corp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .agm-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.95rem 1.1rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }

    .agm-kpi-card.is-clickable {
        cursor: pointer;
    }

    .agm-kpi-card.is-clickable:hover {
        border-color: #bfdbfe;
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.07);
        transform: translateY(-1px);
    }

    .agm-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .agm-corp-tabs {
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.6rem 1.1rem 0;
        gap: 0.25rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .agm-corp-tabs .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.82rem;
        padding: 0.62rem 0.85rem;
        border: 0;
        border-bottom: 2.5px solid transparent;
        border-radius: 0.45rem 0.45rem 0 0;
        background: transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .agm-corp-tabs .nav-link:hover:not(.active) {
        color: #1e3a8a;
        background: rgba(30, 58, 138, 0.04);
    }

    .agm-corp-tabs .nav-link.active {
        color: #1e3a8a;
        background: #ffffff;
        border-bottom-color: #1e3a8a;
        font-weight: 700;
    }

    .agm-side-tabs {
        background: #f1f5f9;
        padding: 0.3rem;
        border-radius: 0.65rem;
        gap: 0.25rem;
    }

    .agm-side-tabs .nav-link {
        color: #475569;
        font-size: 0.77rem;
        font-weight: 700;
        border-radius: 0.5rem;
        padding: 0.48rem 0.45rem;
        border: 0;
        transition: all 0.15s ease;
    }

    .agm-side-tabs .nav-link:hover:not(.active) {
        background: #e2e8f0;
        color: #1e293b;
    }

    .agm-side-tabs .nav-link.active {
        background: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .agm-avatar-sm {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #eff6ff;
        color: #1e3a8a;
        border: 1px solid #dbeafe;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.72rem;
        flex-shrink: 0;
    }

    .meta-kv-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.48rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.81rem;
    }

    .meta-kv-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .btn-hero-glass {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #ffffff;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: all 0.18s ease;
    }

    .btn-hero-glass:hover {
        background: rgba(255, 255, 255, 0.25);
        border-color: rgba(255, 255, 255, 0.6);
        color: #ffffff;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }
</style>
@endpush

@section('content')

@php
    $sesi = $mesyuarat->sesi;
    $barisBaharu = old('kehadiran') ?: [['nama' => '', 'email' => '']];
    $jumlahHadir = $mesyuarat->kehadiran->count();
    $jumlahHadirJemputan = $mesyuarat->kehadiran->whereNotNull('agm_jemputan_id')->count();
    $bilBelumJemputan = $jemputanBelumHadir->count();
    $bilBelumAjk = $ajkPenajaBelumHadir->count();
    $bilBelumTanda = $bilBelumJemputan + $bilBelumAjk;

    $labelAjk = $rujukanAjk['label'] ?? 'AJK Penaja';
    $keteranganAjk = $rujukanAjk['keterangan'] ?? 'Pilih AJK yang hadir ke mesyuarat.';
    $jenisAjk = $rujukanAjk['jenis'] ?? 'PENAJA';

    $ralatImport = $errors->has('fail_kehadiran');
    $ralatManual = $errors->any() && !$ralatImport;
    $tabAktif = match (true) {
        $ralatImport || request('tab') === 'qr-import' => 'qr-import',
        $ralatManual || request('tab') === 'manual'    => 'manual',
        request('tab') === 'tanda'                     => 'tanda',
        default                                        => 'senarai',
    };

    $inisialNama = function (?string $nama): string {
        $bahagian = collect(preg_split('/\s+/', trim((string) $nama)))->filter()->values();
        if ($bahagian->isEmpty()) return 'HD';
        $p1 = mb_substr($bahagian->first(), 0, 1);
        $p2 = $bahagian->count() > 1 ? mb_substr($bahagian->get(1), 0, 1) : mb_substr($bahagian->first(), 1, 1);
        return mb_strtoupper($p1 . $p2);
    };
@endphp

<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">

    @include('surau._pemilih')

    {{-- ── 1. HERO BANNER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-clipboard-user me-1"></i> KEHADIRAN MESYUARAT AGUNG TAHUNAN
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    SESI {{ $sesi->label }}
                </span>
                <span class="badge {{ $qrTerbuka ? 'bg-success text-white' : 'bg-secondary text-white' }} fw-bold shadow-sm" style="font-size: 0.72rem;">
                    <i class="fa-solid {{ $qrTerbuka ? 'fa-qrcode' : 'fa-lock' }} me-1"></i>
                    {{ $qrTerbuka ? 'PENDAFTARAN QR DIBUKA' : 'PENDAFTARAN QR DITUTUP' }}
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">
                Mesyuarat AGM Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &mdash; Sesi {{ $sesi->label }}
            </h4>
            <div class="small text-white-50">
                <strong class="text-white">{{ $surau->nama_surau }}</strong>
                &nbsp;&bull;&nbsp; {{ $mesyuarat->tarikhMelayu() }}, {{ $mesyuarat->masaMelayu() }}
                &nbsp;&bull;&nbsp; {{ $mesyuarat->lokasi }}
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.agm.jemputan.index', $mesyuarat) }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Jemputan
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.agm.kehadiran.posterQr', $mesyuarat) }}" target="_blank" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-qrcode me-1"></i> Poster QR (PDF)
            </a>
            @if($jumlahHadir > 0)
                <a href="{{ route('surau.agm.keputusan.index', $mesyuarat) }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                    Keputusan <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            @endif
        </div>
    </div>

    @include('surau.agm._langkah', ['aktif' => 3])

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-circle-info me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Sila betulkan ralat berikut:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($mesyuarat->tarikh->isFuture())
        <div class="alert alert-info border-0 shadow-sm rounded-3 small mb-3">
            <i class="fa-solid fa-calendar-day me-1.5"></i>
            Mesyuarat ini belum diadakan (<strong>{{ $mesyuarat->tarikhMelayu() }}</strong>). Kehadiran boleh direkodkan semasa atau selepas mesyuarat berlangsung.
        </div>
    @endif

    {{-- ── 2. BAR 4 KAD KPI RINGKASAN KEHADIRAN ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-kehadiran" data-target-tab="#tab-senarai-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-user-check"></i>
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">Direkod</span>
                </div>
                <div class="text-muted small fw-semibold">Jumlah Kehadiran</div>
                <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $jumlahHadir }} Orang</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                    @if($mesyuarat->jemputan->isNotEmpty())
                        {{ $jumlahHadirJemputan }}/{{ $mesyuarat->jemputan->count() }} jemputan hadir
                    @else
                        Jumlah hadirin direkodkan
                    @endif
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-kehadiran" data-target-tab="#tab-tanda-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: {{ $bilBelumTanda > 0 ? '#fffbeb' : '#f0fdf4' }}; color: {{ $bilBelumTanda > 0 ? '#b45309' : '#15803d' }}; border: 1px solid {{ $bilBelumTanda > 0 ? '#fde68a' : '#bbf7d0' }};">
                        <i class="fa-solid fa-list-check"></i>
                    </span>
                    <span class="badge {{ $bilBelumTanda > 0 ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success-subtle text-success border border-success-subtle' }}" style="font-size: 0.68rem;">
                        {{ $bilBelumTanda > 0 ? 'Sedia Tanda' : 'Lengkap' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Jemputan &amp; AJK Belum Tanda</div>
                <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $bilBelumTanda }} Orang</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">{{ $bilBelumJemputan }} jemputan &bull; {{ $bilBelumAjk }} AJK</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-kehadiran" data-target-tab="#tab-qr-import-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: {{ $qrTerbuka ? '#f0fdf4' : '#f8fafc' }}; color: {{ $qrTerbuka ? '#15803d' : '#64748b' }}; border: 1px solid {{ $qrTerbuka ? '#bbf7d0' : '#e2e8f0' }};">
                        <i class="fa-solid fa-qrcode"></i>
                    </span>
                    <span class="badge {{ $qrTerbuka ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-secondary border' }}" style="font-size: 0.68rem;">
                        {{ $qrTerbuka ? 'Aktif' : 'Ditutup' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Pendaftaran Kod QR</div>
                <div class="fw-bold {{ $qrTerbuka ? 'text-success' : 'text-secondary' }} mt-1" style="font-size: 1.05rem;">
                    {{ $qrTerbuka ? 'Dibuka (Awam)' : 'Ditutup' }}
                </div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Imbas QR / Import Excel &amp; CSV</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: {{ $jumlahHadir > 0 ? '#f0fdf4' : '#fef2f2' }}; color: {{ $jumlahHadir > 0 ? '#15803d' : '#b91c1c' }}; border: 1px solid {{ $jumlahHadir > 0 ? '#bbf7d0' : '#fecaca' }};">
                        <i class="fa-solid {{ $jumlahHadir > 0 ? 'fa-circle-check' : 'fa-lock' }}"></i>
                    </span>
                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">Langkah 4</span>
                </div>
                <div class="text-muted small fw-semibold">Keputusan Mesyuarat</div>
                <div class="fw-bold {{ $jumlahHadir > 0 ? 'text-success' : 'text-danger' }} mt-1" style="font-size: 1.05rem;">
                    {{ $jumlahHadir > 0 ? 'Sedia Diteruskan' : 'Perlu Rekod Hadir' }}
                </div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                    {{ $jumlahHadir > 0 ? 'Minit & AJK boleh direkodkan' : 'Minimum 1 kehadiran diperlukan' }}
                </div>
            </div>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR 2 KOLUM DUAL-TAB KORPORAT (PANEL UTAMA KIRI 8 | SIDE PANEL KANAN 4) ── --}}
    <div class="row g-4 align-items-start">

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PANEL UTAMA KIRI (col-lg-8): 4 TAB KEHADIRAN                      --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8">
            <div class="agm-corp-card overflow-hidden">
                <ul class="nav nav-tabs agm-corp-tabs flex-nowrap overflow-auto" id="tabKehadiranUtama" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $tabAktif === 'senarai' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                id="tab-senarai-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-senarai"
                                type="button"
                                role="tab"
                                aria-controls="tab-senarai"
                                aria-selected="{{ $tabAktif === 'senarai' ? 'true' : 'false' }}">
                            <i class="fa-solid fa-clipboard-user"></i>
                            <span>Senarai Hadir</span>
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle tabular-nums" style="font-size: 0.68rem;">
                                {{ $jumlahHadir }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $tabAktif === 'tanda' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                id="tab-tanda-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-tanda"
                                type="button"
                                role="tab"
                                aria-controls="tab-tanda"
                                aria-selected="{{ $tabAktif === 'tanda' ? 'true' : 'false' }}">
                            <i class="fa-solid fa-user-check"></i>
                            <span>Tanda Jemputan / AJK</span>
                            @if($bilBelumTanda > 0)
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle tabular-nums" style="font-size: 0.68rem;">
                                    {{ $bilBelumTanda }}
                                </span>
                            @endif
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $tabAktif === 'manual' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                id="tab-manual-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-manual"
                                type="button"
                                role="tab"
                                aria-controls="tab-manual"
                                aria-selected="{{ $tabAktif === 'manual' ? 'true' : 'false' }}">
                            <i class="fa-solid fa-user-plus"></i>
                            <span>Tambah Manual</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $tabAktif === 'qr-import' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                id="tab-qr-import-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-qr-import"
                                type="button"
                                role="tab"
                                aria-controls="tab-qr-import"
                                aria-selected="{{ $tabAktif === 'qr-import' ? 'true' : 'false' }}">
                            <i class="fa-solid fa-qrcode"></i>
                            <span>QR &amp; Import Excel</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="tabKehadiranUtamaContent">

                    {{-- TAB 1: SENARAI KEHADIRAN --}}
                    <div class="tab-pane fade {{ $tabAktif === 'senarai' ? 'show active' : '' }}" id="tab-senarai" role="tabpanel" aria-labelledby="tab-senarai-btn">
                        <div class="px-3 px-md-4 py-2.5 border-bottom bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if($mesyuarat->kehadiran->isNotEmpty())
                                    <div class="input-group input-group-sm" style="width: 210px;">
                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                        <input type="text" id="carianKehadiran" class="form-control border-start-0" placeholder="Cari nama / e-mel...">
                                    </div>
                                    <select id="tapisSumberKehadiran" class="form-select form-select-sm" style="width: 140px;">
                                        <option value="">Semua Sumber</option>
                                        <option value="JEMPUTAN">Jemputan</option>
                                        <option value="MANUAL">Manual / QR</option>
                                    </select>
                                @else
                                    <span class="text-muted small">Belum ada rekod kehadiran disimpan.</span>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold btn-tukar-tab-kehadiran" data-target-tab="#tab-manual-btn">
                                    <i class="fa-solid fa-plus me-1"></i> Tambah Manual
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold btn-tukar-tab-kehadiran" data-target-tab="#tab-qr-import-btn">
                                    <i class="fa-solid fa-file-excel me-1"></i> Import / QR
                                </button>
                            </div>
                        </div>

                        @if($mesyuarat->kehadiran->isEmpty())
                            <div class="text-center text-muted py-5 px-4 small">
                                <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;">
                                    <i class="fa-solid fa-clipboard-list fa-lg text-secondary opacity-75"></i>
                                </div>
                                <div class="fw-bold text-dark mb-1">Belum Ada Kehadiran Direkodkan</div>
                                <p class="text-muted mb-3" style="max-width: 460px; margin: 0 auto;">
                                    Anda boleh menandakan kehadiran daripada senarai jemputan/AJK, menambah secara manual, membuka <strong>Kod QR</strong> untuk pendaftaran sendiri, atau mengimport fail <strong>Excel/CSV</strong>.
                                </p>
                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    @if($bilBelumTanda > 0)
                                        <button type="button" class="btn btn-primary btn-sm fw-bold px-3 btn-tukar-tab-kehadiran" data-target-tab="#tab-tanda-btn">
                                            <i class="fa-solid fa-user-check me-1"></i> Tanda Jemputan / AJK ({{ $bilBelumTanda }})
                                        </button>
                                    @endif
                                    <button type="button" class="btn btn-outline-primary btn-sm fw-semibold px-3 btn-tukar-tab-kehadiran" data-target-tab="#tab-manual-btn">
                                        <i class="fa-solid fa-user-plus me-1"></i> Tambah Manual
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-sm fw-semibold px-3 btn-tukar-tab-kehadiran" data-target-tab="#tab-qr-import-btn">
                                        <i class="fa-solid fa-qrcode me-1"></i> Kod QR &amp; Import Excel
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small" id="jadualKehadiran">
                                    <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem;">
                                        <tr>
                                            <th class="ps-3" style="width: 48px;">Bil.</th>
                                            <th>Nama &amp; E-mel Hadirin</th>
                                            <th style="width: 120px;">Sumber</th>
                                            <th class="text-end pe-3" style="width: 72px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($mesyuarat->kehadiran as $k)
                                            @php
                                                $sumberKod = $k->agm_jemputan_id ? 'JEMPUTAN' : 'MANUAL';
                                            @endphp
                                            <tr class="baris-hadirin"
                                                data-sumber="{{ $sumberKod }}"
                                                data-search="{{ mb_strtolower(($k->nama ?? '') . ' ' . ($k->email ?? '')) }}">
                                                <td class="ps-3 text-muted fw-semibold tabular-nums">{{ $loop->iteration }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2.5">
                                                        <span class="agm-avatar-sm">{{ $inisialNama($k->nama) }}</span>
                                                        <div class="min-w-0">
                                                            <div class="fw-semibold text-dark text-truncate">{{ $k->nama }}</div>
                                                            <div class="text-muted text-break" style="font-size: 0.75rem;">
                                                                {{ $k->email ?: 'Tiada alamat e-mel' }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    @if($k->agm_jemputan_id)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="fa-solid fa-envelope-open-text me-1"></i>Jemputan
                                                        </span>
                                                    @else
                                                        <span class="badge bg-light text-secondary border">
                                                            <i class="fa-solid fa-user-pen me-1"></i>Manual / QR
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-3">
                                                    <form action="{{ route('surau.agm.kehadiran.destroy', [$mesyuarat, $k]) }}" method="POST" class="form-buang-kehadiran m-0" data-nama="{{ $k->nama }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Buang"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    {{-- TAB 2: TANDA HADIR DARIPADA JEMPUTAN & AJK --}}
                    <div class="tab-pane fade {{ $tabAktif === 'tanda' ? 'show active' : '' }}" id="tab-tanda" role="tabpanel" aria-labelledby="tab-tanda-btn">
                        <div class="p-3 p-md-4 d-flex flex-column gap-4">

                            {{-- Bahagian A: Daripada Senarai Jemputan --}}
                            <div class="border rounded-3 overflow-hidden bg-white">
                                <div class="px-3 py-2.5 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="fw-bold text-dark small">
                                        <i class="fa-solid fa-envelope-open-text text-success me-1.5"></i>Daripada Senarai Jemputan
                                        <span class="badge bg-white text-secondary border ms-1 tabular-nums">{{ $bilBelumJemputan }}</span>
                                    </div>
                                    @if($jemputanBelumHadir->isNotEmpty())
                                        <button type="submit" form="formDariJemputan" class="btn btn-sm btn-success fw-bold" id="btnDariJemputan" disabled>
                                            <i class="fa-solid fa-user-check me-1"></i> Tandakan Hadir (<span id="kiraanJemputan">0</span>)
                                        </button>
                                    @endif
                                </div>
                                @if($mesyuarat->jemputan->isEmpty())
                                    <div class="p-3 small text-muted">
                                        Tiada senarai jemputan bagi mesyuarat ini. Gunakan tab <strong>Tambah Manual</strong> atau <strong>QR &amp; Import Excel</strong>.
                                    </div>
                                @elseif($jemputanBelumHadir->isEmpty())
                                    <div class="p-3 small text-success fw-semibold">
                                        <i class="fa-solid fa-circle-check me-1"></i> Semua jemputan telah direkodkan hadir.
                                    </div>
                                @else
                                    <form action="{{ route('surau.agm.kehadiran.dariJemputan', $mesyuarat) }}" method="POST" id="formDariJemputan">
                                        @csrf
                                        <div class="table-responsive" style="max-height: 300px;">
                                            <table class="table table-sm table-hover align-middle mb-0 small">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th class="ps-3" style="width: 36px;"><input type="checkbox" class="form-check-input" id="pilihSemuaJemputan" title="Pilih semua"></th>
                                                        <th>Nama &amp; E-mel</th>
                                                        <th class="text-end pe-3">Tindakan</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($jemputanBelumHadir as $j)
                                                        <tr>
                                                            <td class="ps-3"><input type="checkbox" class="form-check-input pilih-jemputan" name="jemputan_ids[]" value="{{ $j->id }}"></td>
                                                            <td>
                                                                <div class="fw-semibold text-dark">{{ $j->nama }}</div>
                                                                <div class="text-muted text-break" style="font-size: 0.72rem;">{{ $j->email }}</div>
                                                            </td>
                                                            <td class="text-end pe-3">
                                                                <button type="submit" form="hadir-{{ $j->id }}" class="btn btn-sm btn-outline-success text-nowrap fw-semibold" title="Tandakan hadir">
                                                                    <i class="fa-solid fa-user-check me-1"></i>Hadir
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </form>
                                    @foreach($jemputanBelumHadir as $j)
                                        <form action="{{ route('surau.agm.kehadiran.dariJemputan', $mesyuarat) }}" method="POST" id="hadir-{{ $j->id }}" class="d-none">
                                            @csrf
                                            <input type="hidden" name="jemputan_ids[]" value="{{ $j->id }}">
                                        </form>
                                    @endforeach
                                @endif
                            </div>

                            {{-- Bahagian B: Daripada Senarai AJK --}}
                            <div class="border rounded-3 overflow-hidden bg-white">
                                <div class="px-3 py-2.5 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-bold text-dark small">
                                            <i class="fa-solid fa-users-line text-primary me-1.5"></i>Daripada Senarai {{ $labelAjk }}
                                            <span class="badge bg-white text-secondary border ms-1 tabular-nums">{{ $bilBelumAjk }}</span>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $keteranganAjk }}</div>
                                    </div>
                                    @if($ajkPenajaBelumHadir->isNotEmpty())
                                        <button type="submit" form="formDariAjkPenaja" class="btn btn-sm btn-primary fw-bold flex-shrink-0" id="btnDariAjkPenaja" disabled>
                                            <i class="fa-solid fa-user-check me-1"></i> Tandakan Hadir (<span id="kiraanAjkPenaja">0</span>)
                                        </button>
                                    @endif
                                </div>
                                @if($jenisAjk === 'BELUM_DITAULIAH')
                                    <div class="p-3 small text-warning-emphasis bg-warning-subtle">
                                        <i class="fa-solid fa-lock me-1"></i> {{ $keteranganAjk }}
                                    </div>
                                @elseif($ajkPenajaSemua->isEmpty())
                                    <div class="p-3 small text-muted">
                                        Tiada rekod {{ $labelAjk }} ditemui untuk surau ini.
                                    </div>
                                @elseif($ajkPenajaBelumHadir->isEmpty())
                                    <div class="p-3 small text-success fw-semibold">
                                        <i class="fa-solid fa-circle-check me-1"></i> Semua {{ $labelAjk }} telah direkodkan hadir.
                                    </div>
                                @else
                                    <form action="{{ route('surau.agm.kehadiran.dariAjk', $mesyuarat) }}" method="POST" id="formDariAjkPenaja">
                                        @csrf
                                        <div class="table-responsive" style="max-height: 300px;">
                                            <table class="table table-sm table-hover align-middle mb-0 small">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th class="ps-3" style="width: 36px;"><input type="checkbox" class="form-check-input" id="pilihSemuaAjkPenaja" title="Pilih semua"></th>
                                                        <th>Nama &amp; Jawatan</th>
                                                        <th class="text-end pe-3">Tindakan</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($ajkPenajaBelumHadir as $ajk)
                                                        <tr>
                                                            <td class="ps-3"><input type="checkbox" class="form-check-input pilih-ajk-penaja" name="ajk_keys[]" value="{{ $ajk['key'] }}"></td>
                                                            <td>
                                                                <div class="fw-semibold text-dark">
                                                                    {{ $ajk['nama'] }}
                                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.68rem;">{{ $ajk['jawatan'] }}</span>
                                                                </div>
                                                                <div class="text-muted text-break" style="font-size: 0.72rem;">{{ $ajk['email'] ?: 'Tiada e-mel' }}</div>
                                                            </td>
                                                            <td class="text-end pe-3">
                                                                <button type="submit" form="hadir-ajk-{{ $ajk['key'] }}" class="btn btn-sm btn-outline-primary text-nowrap fw-semibold" title="Tandakan hadir">
                                                                    <i class="fa-solid fa-user-check me-1"></i>Hadir
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </form>
                                    @foreach($ajkPenajaBelumHadir as $ajk)
                                        <form action="{{ route('surau.agm.kehadiran.dariAjk', $mesyuarat) }}" method="POST" id="hadir-ajk-{{ $ajk['key'] }}" class="d-none">
                                            @csrf
                                            <input type="hidden" name="ajk_keys[]" value="{{ $ajk['key'] }}">
                                        </form>
                                    @endforeach
                                @endif
                            </div>

                        </div>
                    </div>

                    {{-- TAB 3: TAMBAH KEHADIRAN MANUAL --}}
                    <div class="tab-pane fade {{ $tabAktif === 'manual' ? 'show active' : '' }}" id="tab-manual" role="tabpanel" aria-labelledby="tab-manual-btn">
                        <div class="p-3 p-md-4">
                            <div class="mb-3">
                                <h6 class="fw-bold text-dark mb-0" style="font-size: 0.92rem;">
                                    <i class="fa-solid fa-user-plus text-primary me-1.5"></i>Tambah Kehadiran Secara Manual
                                </h6>
                                <div class="text-muted" style="font-size: 0.76rem;">Bagi hadirin yang hadir tanpa jemputan e-mel melalui sistem (e-mel adalah pilihan).</div>
                            </div>

                            <form action="{{ route('surau.agm.kehadiran.store', $mesyuarat) }}" method="POST" id="formTambahKehadiran" novalidate>
                                @csrf
                                <div id="barisKehadiran" class="d-flex flex-column gap-2 mb-3">
                                    @foreach($barisBaharu as $i => $row)
                                        <div class="border rounded-3 p-3 bg-white ajk-row baris-kehadiran">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ajk-bil" style="font-size: 0.7rem;">Hadirin {{ $i + 1 }}</span>
                                                <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-buang-baris text-decoration-none" title="Buang baris">
                                                    <i class="fa-solid fa-xmark me-1"></i><span class="small">Buang</span>
                                                </button>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">Nama Penuh <span class="text-danger">*</span></label>
                                                    <input type="text" name="kehadiran[{{ $i }}][nama]" value="{{ $row['nama'] ?? '' }}" maxlength="255" required
                                                           placeholder="Cth: Encik Roslan bin Ismail"
                                                           class="form-control form-control-sm @error("kehadiran.$i.nama") is-invalid @enderror">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">E-mel <span class="text-muted fw-normal">(Pilihan)</span></label>
                                                    <input type="email" name="kehadiran[{{ $i }}][email]" value="{{ $row['email'] ?? '' }}" maxlength="255"
                                                           placeholder="Kosongkan jika tiada e-mel"
                                                           class="form-control form-control-sm @error("kehadiran.$i.email") is-invalid @enderror">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold px-3" id="btnTambahBaris">
                                        <i class="fa-solid fa-plus me-1"></i> Tambah Baris Lagi
                                    </button>
                                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-4 shadow-sm">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Kehadiran
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- TAB 4: KOD QR & IMPORT EXCEL / CSV --}}
                    <div class="tab-pane fade {{ $tabAktif === 'qr-import' ? 'show active' : '' }}" id="tab-qr-import" role="tabpanel" aria-labelledby="tab-qr-import-btn">
                        <div class="p-3 p-md-4 d-flex flex-column gap-4">

                            {{-- Bahagian A: Pendaftaran Sendiri melalui Kod QR --}}
                            <div class="p-3 p-md-4 rounded-3 border bg-white" style="border-left: 4px solid {{ $qrTerbuka ? '#16a34a' : '#64748b' }} !important;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2.5 mb-3 border-bottom">
                                    <div class="fw-bold text-dark small">
                                        <i class="fa-solid fa-qrcode text-primary me-1.5"></i>Pendaftaran Sendiri (Kod QR &amp; Pautan Awam)
                                    </div>
                                    <span class="badge {{ $qrTerbuka ? 'bg-success' : 'bg-secondary' }}">
                                        <i class="fa-solid {{ $qrTerbuka ? 'fa-lock-open' : 'fa-lock' }} me-1"></i>
                                        {{ $qrTerbuka ? 'Dibuka' : 'Ditutup' }}
                                    </span>
                                </div>

                                <div class="d-flex flex-column flex-sm-row align-items-center gap-3 mb-3 small">
                                    <div class="border rounded-3 p-2 bg-white flex-shrink-0 text-center shadow-xs" style="width: 132px;">
                                        <img src="{{ $qrDataUri }}" alt="Kod QR Kehadiran AGM" class="img-fluid" style="width: 112px; height: 112px;">
                                    </div>
                                    <div class="min-w-0 flex-grow-1">
                                        <p class="text-muted mb-2" style="line-height: 1.5;">
                                            Penduduk / ahli kariah boleh imbas Kod QR atau buka pautan ini untuk merekodkan kehadiran sendiri (<strong>tanpa perlu log masuk</strong>) dan data terus masuk ke senarai kehadiran secara masa nyata.
                                        </p>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" id="inputPautanQr" class="form-control font-monospace bg-light" value="{{ $pautanQr }}" readonly>
                                            <button type="button" class="btn btn-outline-primary fw-semibold" id="btnSalinQr" title="Salin Pautan">
                                                <i class="fa-regular fa-copy me-1"></i>Salin
                                            </button>
                                        </div>
                                        <div id="statusSalinQr" class="text-success fw-semibold d-none" style="font-size: 0.74rem;">
                                            <i class="fa-solid fa-circle-check me-1"></i> Pautan pendaftaran QR telah disalin!
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ $pautanQr }}" target="_blank" class="btn btn-sm btn-primary fw-semibold">
                                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Buka Borang Awam
                                    </a>
                                    <a href="{{ route('surau.agm.kehadiran.posterQr', $mesyuarat) }}" target="_blank" class="btn btn-sm btn-outline-primary fw-semibold">
                                        <i class="fa-solid fa-file-pdf me-1"></i> Cetak Poster QR (PDF)
                                    </a>
                                    @unless($mesyuarat->dikunciPengesahan())
                                        <form action="{{ route('surau.agm.kehadiran.qrToggle', $mesyuarat) }}" method="POST" class="d-inline ms-auto m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $qrTerbuka ? 'btn-outline-danger' : 'btn-outline-success' }} fw-semibold">
                                                <i class="fa-solid {{ $qrTerbuka ? 'fa-lock' : 'fa-lock-open' }} me-1"></i>
                                                {{ $qrTerbuka ? 'Tutup Pendaftaran QR' : 'Buka Pendaftaran QR' }}
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </div>

                            {{-- Bahagian B: Muat Naik Fail Excel (.xlsx) / CSV --}}
                            <div class="p-3 p-md-4 rounded-3 border bg-white" style="border-left: 4px solid #0284c7 !important;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2.5 mb-3 border-bottom">
                                    <div class="fw-bold text-dark small">
                                        <i class="fa-solid fa-file-excel text-success me-1.5"></i>Muat Naik Fail Excel (.xlsx) / CSV
                                    </div>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">Mesra Google Form</span>
                                </div>

                                <p class="text-muted small mb-3">
                                    Import senarai kehadiran secara pukal daripada fail <strong>Excel (.xlsx)</strong> atau <strong>CSV (.csv)</strong> — menyokong templat sistem dan fail eksport <strong>Google Form / Google Sheets</strong>.
                                </p>

                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <a href="{{ route('surau.agm.kehadiran.templat', [$mesyuarat, 'xlsx']) }}" class="btn btn-sm btn-outline-success fw-semibold">
                                        <i class="fa-solid fa-download me-1"></i> Muat Turun Templat Excel (.xlsx)
                                    </a>
                                    <a href="{{ route('surau.agm.kehadiran.templat', [$mesyuarat, 'csv']) }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                                        <i class="fa-solid fa-download me-1"></i> Muat Turun Templat CSV (.csv)
                                    </a>
                                </div>

                                <form action="{{ route('surau.agm.kehadiran.import', $mesyuarat) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="fail_kehadiran" accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="form-control @error('fail_kehadiran') is-invalid @enderror" required>
                                        <button type="submit" class="btn btn-success fw-bold px-3">
                                            <i class="fa-solid fa-upload me-1"></i> Import Fail
                                        </button>
                                    </div>
                                    @error('fail_kehadiran')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text text-muted mt-1" style="font-size: 0.73rem;">
                                        Maksimum 500 baris (2MB). Rekod bertindih akan dilangkau secara automatik.
                                    </div>
                                </form>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- SIDE PANEL KANAN STICKY (col-lg-4): 3 TAB KORPORAT                --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4">
            <div class="position-sticky" style="top: 1.25rem;">
                <div class="agm-corp-card overflow-hidden">
                    <div class="p-2.5 border-bottom bg-white">
                        <ul class="nav nav-pills nav-fill agm-side-tabs" id="tabPanelKananKehadiran" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-ringkasan-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-ringkasan"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-ringkasan"
                                        aria-selected="true">
                                    <i class="fa-solid fa-compass"></i>
                                    <span>Ringkasan</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-qr-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-qr"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-qr"
                                        aria-selected="false">
                                    <i class="fa-solid fa-qrcode"></i>
                                    <span>Kod QR</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-pautan-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-pautan"
                                        aria-selected="false">
                                    <i class="fa-solid fa-link"></i>
                                    <span>Pautan</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="tabPanelKananKehadiranContent">
                        {{-- TAB KANAN 1: RINGKASAN & LANGKAH SETERUSNYA --}}
                        <div class="tab-pane fade show active p-3 small" id="side-ringkasan" role="tabpanel" aria-labelledby="side-ringkasan-btn">
                            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                <span class="fw-bold text-dark">Butiran &amp; Status</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle tabular-nums" style="font-size: 0.68rem;">
                                    {{ $jumlahHadir }} Hadir
                                </span>
                            </div>

                            <div class="mb-3">
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-regular fa-calendar me-1.5"></i>Tarikh</span>
                                    <strong class="text-dark text-end">{{ $mesyuarat->tarikhMelayu() }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-regular fa-clock me-1.5"></i>Masa</span>
                                    <strong class="text-dark tabular-nums">{{ $mesyuarat->masaMelayu() }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-solid fa-location-dot me-1.5"></i>Lokasi</span>
                                    <strong class="text-dark text-end">{{ $mesyuarat->lokasi }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-solid fa-qrcode me-1.5"></i>Status QR</span>
                                    <span class="badge {{ $qrTerbuka ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-secondary border' }}" style="font-size: 0.68rem;">
                                        {{ $qrTerbuka ? 'Dibuka' : 'Ditutup' }}
                                    </span>
                                </div>
                            </div>

                            <div class="d-grid gap-2 pt-2 border-top">
                                @if($jumlahHadir > 0)
                                    <a href="{{ route('surau.agm.keputusan.index', $mesyuarat) }}" class="btn btn-primary btn-sm fw-bold py-2 shadow-sm">
                                        Seterusnya: Keputusan Mesyuarat <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                @else
                                    <button type="button" class="btn btn-secondary btn-sm fw-bold py-2 opacity-75" disabled title="Rekod sekurang-kurangnya 1 kehadiran terlebih dahulu">
                                        <i class="fa-solid fa-lock me-1"></i> Keputusan Mesyuarat
                                    </button>
                                    <div class="text-center text-muted" style="font-size: 0.72rem;">
                                        Rekod sekurang-kurangnya 1 kehadiran untuk membuka langkah Keputusan.
                                    </div>
                                @endif
                                <a href="{{ route('surau.agm.jemputan.index', $mesyuarat) }}" class="btn btn-light border btn-sm fw-semibold py-1.5">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Jemputan
                                </a>
                            </div>
                        </div>

                        {{-- TAB KANAN 2: PAPARAN PANTAS KOD QR --}}
                        <div class="tab-pane fade p-3 small text-center" id="side-qr" role="tabpanel" aria-labelledby="side-qr-btn">
                            <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom text-start">
                                <span class="fw-bold text-dark">Imbasan QR Pantas</span>
                                <span class="badge {{ $qrTerbuka ? 'bg-success' : 'bg-secondary' }}" style="font-size: 0.68rem;">
                                    {{ $qrTerbuka ? 'Dibuka' : 'Ditutup' }}
                                </span>
                            </div>

                            <div class="border rounded-3 p-2.5 bg-white d-inline-block mb-2 shadow-xs">
                                <img src="{{ $qrDataUri }}" alt="Kod QR Kehadiran AGM" style="width: 150px; height: 150px;">
                            </div>
                            <div class="text-muted mb-3" style="font-size: 0.74rem;">
                                Imbas kod ini di meja pendaftaran supaya hadirin boleh mengisi kehadiran sendiri.
                            </div>

                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="btnSalinQrSide">
                                    <i class="fa-regular fa-copy me-1"></i> Salin Pautan QR
                                </button>
                                <a href="{{ route('surau.agm.kehadiran.posterQr', $mesyuarat) }}" target="_blank" class="btn btn-primary btn-sm fw-bold">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Cetak Poster QR (PDF)
                                </a>
                            </div>
                            <div id="statusSalinQrSide" class="text-success fw-semibold mt-2 d-none" style="font-size: 0.74rem;">
                                <i class="fa-solid fa-circle-check me-1"></i> Pautan QR telah disalin!
                            </div>
                        </div>

                        {{-- TAB KANAN 3: PAUTAN NAVIGASI AGM --}}
                        <div class="tab-pane fade small" id="side-pautan" role="tabpanel" aria-labelledby="side-pautan-btn">
                            <div class="list-group list-group-flush rounded-bottom">
                                <a href="{{ route('surau.agm.edit', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-calendar-pen text-primary me-2"></i>1. Butiran Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('surau.agm.jemputan.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-envelope-open-text text-primary me-2"></i>2. Jemputan Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                @if($jumlahHadir > 0)
                                    <a href="{{ route('surau.agm.keputusan.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-file-lines text-primary me-2"></i>4. Keputusan Mesyuarat</span>
                                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                @endif
                                <a href="{{ route('surau.agm.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-people-roof text-primary me-2"></i>Senarai Mesyuarat AGM</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('dashboard') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-gauge-high text-secondary me-2"></i>Kembali ke Dashboard</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<template id="templatBaris">
    <div class="border rounded-3 p-3 bg-white ajk-row baris-kehadiran">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ajk-bil" style="font-size: 0.7rem;">Hadirin</span>
            <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-buang-baris text-decoration-none" title="Buang baris">
                <i class="fa-solid fa-xmark me-1"></i><span class="small">Buang</span>
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label small fw-semibold mb-1">Nama Penuh <span class="text-danger">*</span></label>
                <input type="text" name="kehadiran[__i__][nama]" maxlength="255" required placeholder="Cth: Encik Roslan bin Ismail" class="form-control form-control-sm">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold mb-1">E-mel <span class="text-muted fw-normal">(Pilihan)</span></label>
                <input type="email" name="kehadiran[__i__][email]" maxlength="255" placeholder="Kosongkan jika tiada e-mel" class="form-control form-control-sm">
            </div>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ── Tukar Tab Pantas (dari Kad KPI / Butang) ──
    document.querySelectorAll('.btn-tukar-tab-kehadiran').forEach((el) => {
        el.addEventListener('click', function () {
            const targetSel = this.dataset.targetTab;
            const tabBtn = targetSel ? document.querySelector(targetSel) : null;
            if (tabBtn && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                document.getElementById('tabKehadiranUtama')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    // ── Carian & Tapis Senarai Hadir ──
    const carianEl = document.getElementById('carianKehadiran');
    const tapisSumberEl = document.getElementById('tapisSumberKehadiran');
    const tapisKehadiran = () => {
        const q = (carianEl?.value || '').trim().toLowerCase();
        const src = tapisSumberEl?.value || '';
        document.querySelectorAll('#jadualKehadiran tbody tr.baris-hadirin').forEach((tr) => {
            const matchQ = !q || (tr.dataset.search || '').includes(q);
            const matchSrc = !src || tr.dataset.sumber === src;
            tr.classList.toggle('d-none', !(matchQ && matchSrc));
        });
    };
    carianEl?.addEventListener('input', tapisKehadiran);
    tapisSumberEl?.addEventListener('change', tapisKehadiran);

    // ── Baris tambah kehadiran manual ──
    const senarai = document.getElementById('barisKehadiran');
    const templat = document.getElementById('templatBaris');
    if (senarai && templat) {
        const susun = () => {
            const rows = senarai.querySelectorAll('.baris-kehadiran');
            rows.forEach((row, i) => {
                row.querySelector('.ajk-bil').textContent = 'Hadirin ' + (i + 1);
                row.querySelectorAll('[name]').forEach(el => el.name = el.name.replace(/^kehadiran\[[^\]]*\]/, `kehadiran[${i}]`));
                row.querySelector('.btn-buang-baris').classList.toggle('invisible', rows.length === 1);
            });
        };
        document.getElementById('btnTambahBaris')?.addEventListener('click', () => {
            const row = templat.content.firstElementChild.cloneNode(true);
            senarai.appendChild(row);
            susun();
            row.querySelector('input')?.focus();
        });
        senarai.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-buang-baris');
            if (!btn || senarai.querySelectorAll('.baris-kehadiran').length === 1) return;
            btn.closest('.baris-kehadiran').remove();
            susun();
        });
        susun();
    }

    // ── Pembantu pilih semua / kiraan bagi senarai jemputan & AJK Penaja ──
    const initKumpulanPilihan = (pilihSemuaId, itemSelector, btnId, kiraanId) => {
        const kotak = [...document.querySelectorAll(itemSelector)];
        const pilihSemua = document.getElementById(pilihSemuaId);
        const btn = document.getElementById(btnId);
        const kiraanEl = document.getElementById(kiraanId);
        if (!pilihSemua || !btn || !kiraanEl) return;

        const kemaskini = () => {
            const n = kotak.filter(k => k.checked).length;
            kiraanEl.textContent = n;
            btn.disabled = n === 0;
            pilihSemua.checked = n > 0 && n === kotak.length;
            pilihSemua.indeterminate = n > 0 && n < kotak.length;
        };
        pilihSemua.addEventListener('change', () => { kotak.forEach(k => k.checked = pilihSemua.checked); kemaskini(); });
        kotak.forEach(k => k.addEventListener('change', kemaskini));
        kemaskini();
    };

    initKumpulanPilihan('pilihSemuaJemputan', '.pilih-jemputan', 'btnDariJemputan', 'kiraanJemputan');
    initKumpulanPilihan('pilihSemuaAjkPenaja', '.pilih-ajk-penaja', 'btnDariAjkPenaja', 'kiraanAjkPenaja');

    // ── Sahkan buang kehadiran ──
    const esc = (s) => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    document.querySelectorAll('.form-buang-kehadiran').forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (typeof Swal === 'undefined') { if (confirm(`Buang ${form.dataset.nama}?`)) form.submit(); return; }
            Swal.fire({
                icon: 'warning',
                title: 'Buang Kehadiran?',
                html: `<strong>${esc(form.dataset.nama)}</strong> akan dibuang daripada rekod kehadiran.`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Buang',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
                reverseButtons: true,
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    // ── Salin pautan pendaftaran QR (Tab Utama & Side Panel) ──
    const inputPautanQr = document.getElementById('inputPautanQr');
    const salinUrlQr = async (statusEl) => {
        const url = inputPautanQr?.value || '';
        if (!url) return;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(url);
            } else {
                const ta = document.createElement('textarea');
                ta.value = url;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            statusEl?.classList.remove('d-none');
            setTimeout(() => statusEl?.classList.add('d-none'), 3500);
        } catch (err) {
            alert('Gagal menyalin pautan secara automatik.');
        }
    };
    document.getElementById('btnSalinQr')?.addEventListener('click', () => salinUrlQr(document.getElementById('statusSalinQr')));
    document.getElementById('btnSalinQrSide')?.addEventListener('click', () => salinUrlQr(document.getElementById('statusSalinQrSide')));
});
</script>

@include('surau._validasi-borang', ['formId' => 'formTambahKehadiran'])

@endsection
