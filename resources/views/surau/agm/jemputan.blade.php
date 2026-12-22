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
        padding: 0.6rem 1.25rem 0;
        gap: 0.35rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .agm-corp-tabs .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.84rem;
        padding: 0.65rem 1rem;
        border: 0;
        border-bottom: 2.5px solid transparent;
        border-radius: 0.45rem 0.45rem 0 0;
        background: transparent;
        transition: all 0.15s ease;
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
        font-size: 0.78rem;
        font-weight: 700;
        border-radius: 0.5rem;
        padding: 0.48rem 0.5rem;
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
        padding: 0.5rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.81rem;
    }

    .meta-kv-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .wa-preview-box {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 0.65rem;
        font-family: inherit;
        font-size: 0.8rem;
        line-height: 1.55;
        color: #1e293b;
        white-space: pre-wrap;
        max-height: 240px;
        overflow-y: auto;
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
    $barisBaharu = old('jemputan') ?: [['nama' => '', 'email' => '']];
    $jumlahJemputan = $mesyuarat->jemputan->count();
    $jumlahDihantar = $mesyuarat->jemputan->where('status_hantar', 'SENT')->count();
    $jumlahGagal = $mesyuarat->jemputan->where('status_hantar', 'FAILED')->count();
    $jumlahBelum = $jumlahJemputan - $jumlahDihantar;
    $tabAktifTambah = $errors->any() || request('tab') === 'tambah';
    $tabAktifUmum = !$tabAktifTambah && request('tab') === 'umum';
    $tabAktifSenarai = !$tabAktifTambah && !$tabAktifUmum;

    $inisialNama = function (?string $nama): string {
        $bahagian = collect(preg_split('/\s+/', trim((string) $nama)))->filter()->values();
        if ($bahagian->isEmpty()) return 'JM';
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
                    <i class="fa-solid fa-envelope-open-text me-1"></i> JEMPUTAN MESYUARAT AGUNG TAHUNAN
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    SESI {{ $sesi->label }}
                </span>
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-circle-info me-1"></i> LANGKAH PILIHAN
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">
                Mesyuarat AGM Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &mdash; Sesi {{ $sesi->label }}
            </h4>
            <div class="small text-white-50">
                <strong class="text-white">{{ $surau->nama_surau }}</strong>
                &nbsp;&bull;&nbsp; {{ $mesyuarat->tarikh->locale('ms')->translatedFormat('l, d F Y') }}
                &nbsp;&bull;&nbsp; {{ \Carbon\Carbon::parse($mesyuarat->masa)->format('g:i A') }}
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.agm.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-list me-1.5 text-muted"></i> Senarai AGM
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.agm.jemputan.suratUmum', $mesyuarat) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-file-pdf me-1"></i> Notis Umum (PDF)
            </a>
            <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                Kehadiran <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    @include('surau.agm._langkah', ['aktif' => 2])

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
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

    {{-- ── 2. BAR 4 KAD KPI RINGKASAN JEMPUTAN ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-jemputan" data-target-tab="#tab-senarai-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-users"></i>
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">Senarai</span>
                </div>
                <div class="text-muted small fw-semibold">Jumlah Jemputan</div>
                <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $jumlahJemputan }} Orang</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Direkodkan dalam sistem</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-jemputan" data-target-tab="#tab-senarai-btn" data-filter-status="SENT">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                        <i class="fa-solid fa-paper-plane"></i>
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">Dihantar</span>
                </div>
                <div class="text-muted small fw-semibold">E-mel Dihantar</div>
                <div class="fw-bold text-success mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $jumlahDihantar }} Orang</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Jemputan berjaya dihantar</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-jemputan" data-target-tab="#tab-senarai-btn" data-filter-status="PENDING">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: {{ $jumlahBelum > 0 ? '#fffbeb' : '#f8fafc' }}; color: {{ $jumlahBelum > 0 ? '#b45309' : '#64748b' }}; border: 1px solid {{ $jumlahBelum > 0 ? '#fde68a' : '#e2e8f0' }};">
                        <i class="fa-solid fa-clock"></i>
                    </span>
                    @if($jumlahGagal > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.68rem;">{{ $jumlahGagal }} Gagal</span>
                    @else
                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">Baki</span>
                    @endif
                </div>
                <div class="text-muted small fw-semibold">Belum Dihantar</div>
                <div class="fw-bold {{ $jumlahBelum > 0 ? 'text-warning-emphasis' : 'text-dark' }} mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $jumlahBelum }} Orang</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Sedia untuk hantaran pukal</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-jemputan" data-target-tab="#tab-umum-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                        <i class="fa-solid fa-bullhorn"></i>
                    </span>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">Tanpa E-mel</span>
                </div>
                <div class="text-muted small fw-semibold">Edaran Umum Kariah</div>
                <div class="fw-bold text-dark mt-1" style="font-size: 1.05rem;">PDF &amp; WhatsApp</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Notis papan kenyataan &amp; grup WA</div>
            </div>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR 2 KOLUM DUAL-TAB KORPORAT (PANEL UTAMA KIRI 8 | SIDE PANEL KANAN 4) ── --}}
    <div class="row g-4 align-items-start">

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PANEL UTAMA KIRI (col-lg-8): 3 TAB PENGURUSAN JEMPUTAN            --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8">
            <div class="agm-corp-card overflow-hidden">
                <ul class="nav nav-tabs agm-corp-tabs" id="tabJemputanUtama" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $tabAktifSenarai ? 'active' : '' }} d-inline-flex align-items-center gap-2"
                                id="tab-senarai-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-senarai"
                                type="button"
                                role="tab"
                                aria-controls="tab-senarai"
                                aria-selected="{{ $tabAktifSenarai ? 'true' : 'false' }}">
                            <i class="fa-solid fa-users"></i>
                            <span>Senarai Jemputan</span>
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle tabular-nums" style="font-size: 0.68rem;">
                                {{ $jumlahJemputan }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $tabAktifTambah ? 'active' : '' }} d-inline-flex align-items-center gap-2"
                                id="tab-tambah-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-tambah"
                                type="button"
                                role="tab"
                                aria-controls="tab-tambah"
                                aria-selected="{{ $tabAktifTambah ? 'true' : 'false' }}">
                            <i class="fa-solid fa-user-plus"></i>
                            <span>Tambah &amp; Import</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $tabAktifUmum ? 'active' : '' }} d-inline-flex align-items-center gap-2"
                                id="tab-umum-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-umum"
                                type="button"
                                role="tab"
                                aria-controls="tab-umum"
                                aria-selected="{{ $tabAktifUmum ? 'true' : 'false' }}">
                            <i class="fa-solid fa-bullhorn"></i>
                            <span>Edaran Umum</span>
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.66rem;">
                                PDF &amp; WA
                            </span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="tabJemputanUtamaContent">

                    {{-- TAB 1: SENARAI JEMPUTAN E-MEL --}}
                    <div class="tab-pane fade {{ $tabAktifSenarai ? 'show active' : '' }}" id="tab-senarai" role="tabpanel" aria-labelledby="tab-senarai-btn">
                        <div class="px-3 px-md-4 py-2.5 border-bottom bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if($mesyuarat->jemputan->isNotEmpty())
                                    <div class="input-group input-group-sm" style="width: 210px;">
                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                        <input type="text" id="carianJemputan" class="form-control border-start-0" placeholder="Cari nama / e-mel...">
                                    </div>
                                    <select id="tapisStatusJemputan" class="form-select form-select-sm" style="width: 145px;">
                                        <option value="">Semua Status</option>
                                        <option value="SENT">Telah Dihantar</option>
                                        <option value="PENDING">Belum Dihantar</option>
                                        <option value="FAILED">Gagal</option>
                                    </select>
                                @else
                                    <span class="text-muted small">Tiada penerima jemputan e-mel direkodkan buat masa ini.</span>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                @if($mesyuarat->jemputan->isNotEmpty())
                                    <button type="submit" form="formHantar" class="btn btn-sm btn-success fw-bold shadow-sm" id="btnHantarPukal" disabled>
                                        <i class="fa-solid fa-paper-plane me-1"></i> Hantar Dipilih (<span id="kiraanDipilih">0</span>)
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold btn-tukar-tab-jemputan" data-target-tab="#tab-tambah-btn">
                                    <i class="fa-solid fa-plus me-1"></i> Tambah
                                </button>
                            </div>
                        </div>

                        @if($mesyuarat->jemputan->isEmpty())
                            <div class="text-center text-muted py-5 px-4 small">
                                <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;">
                                    <i class="fa-solid fa-user-group fa-lg text-secondary opacity-75"></i>
                                </div>
                                <div class="fw-bold text-dark mb-1">Belum Ada Senarai Jemputan E-mel</div>
                                <p class="text-muted mb-3" style="max-width: 440px; margin: 0 auto;">
                                    Anda boleh mengimport senarai AJK / Pegawai JAWI atau menambah nama secara manual di tab <strong>Tambah &amp; Import</strong>, atau gunakan <strong>Edaran Umum (PDF &amp; WhatsApp)</strong> tanpa e-mel.
                                </p>
                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-bold px-3 btn-tukar-tab-jemputan" data-target-tab="#tab-tambah-btn">
                                        <i class="fa-solid fa-user-plus me-1"></i> Tambah / Import Jemputan
                                    </button>
                                    <button type="button" class="btn btn-outline-info btn-sm fw-semibold px-3 btn-tukar-tab-jemputan" data-target-tab="#tab-umum-btn">
                                        <i class="fa-solid fa-bullhorn me-1"></i> Edaran Umum (PDF &amp; WA)
                                    </button>
                                </div>
                            </div>
                        @else
                            <form action="{{ route('surau.agm.jemputan.hantarPukal', $mesyuarat) }}" method="POST" id="formHantar">
                                @csrf
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 small" id="jadualJemputan">
                                        <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem;">
                                            <tr>
                                                <th class="ps-3" style="width: 38px;">
                                                    <input type="checkbox" class="form-check-input" id="pilihSemua" title="Pilih semua">
                                                </th>
                                                <th>Penerima</th>
                                                <th>Status E-mel</th>
                                                <th class="text-end pe-3">Tindakan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($mesyuarat->jemputan as $j)
                                                @php
                                                    $statusKod = $j->status_hantar === 'SENT'
                                                        ? 'SENT'
                                                        : ($j->status_hantar === 'FAILED' ? 'FAILED' : 'PENDING');
                                                @endphp
                                                <tr class="baris-penerima"
                                                    data-status="{{ $statusKod }}"
                                                    data-search="{{ mb_strtolower(($j->nama ?? '') . ' ' . ($j->email ?? '')) }}">
                                                    <td class="ps-3">
                                                        <input type="checkbox" class="form-check-input pilih-jemputan" name="ids[]" value="{{ $j->id }}">
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2.5">
                                                            <span class="agm-avatar-sm">{{ $inisialNama($j->nama) }}</span>
                                                            <div class="min-w-0">
                                                                <div class="fw-semibold text-dark text-truncate">{{ $j->nama }}</div>
                                                                <div class="text-muted text-break" style="font-size: 0.76rem;">
                                                                    <i class="fa-regular fa-envelope me-1 opacity-75"></i>{{ $j->email }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        @if($j->status_hantar === 'SENT')
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                                <i class="fa-solid fa-check me-1"></i>Dihantar
                                                            </span>
                                                            <div class="text-muted tabular-nums mt-0.5" style="font-size: 0.71rem;">
                                                                {{ $j->dihantar_at?->format('d/m/Y g:i A') }}@if($j->bilangan_hantar > 1) &bull; {{ $j->bilangan_hantar }} kali @endif
                                                            </div>
                                                        @elseif($j->status_hantar === 'FAILED')
                                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                                <i class="fa-solid fa-xmark me-1"></i>Gagal
                                                            </span>
                                                        @else
                                                            <span class="badge bg-light text-secondary border">
                                                                <i class="fa-regular fa-clock me-1"></i>Belum Dihantar
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="text-end pe-3 text-nowrap">
                                                        <button type="submit" class="btn btn-sm {{ $j->status_hantar === 'SENT' ? 'btn-outline-success' : 'btn-success' }} fw-semibold btn-hantar-satu"
                                                                formaction="{{ route('surau.agm.jemputan.hantar', [$mesyuarat, $j]) }}"
                                                                data-nama="{{ $j->nama }}" data-email="{{ $j->email }}" data-semula="{{ $j->status_hantar === 'SENT' ? 1 : 0 }}">
                                                            <i class="fa-solid fa-paper-plane me-1"></i>{{ $j->status_hantar === 'SENT' ? 'Hantar Semula' : 'Hantar' }}
                                                        </button>
                                                        <button type="submit" form="padam-{{ $j->id }}" class="btn btn-sm btn-outline-danger btn-buang-jemputan" data-nama="{{ $j->nama }}" title="Buang">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </form>

                            @foreach($mesyuarat->jemputan as $j)
                                <form action="{{ route('surau.agm.jemputan.destroy', [$mesyuarat, $j]) }}" method="POST" id="padam-{{ $j->id }}" class="d-none">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endforeach
                        @endif
                    </div>

                    {{-- TAB 2: TAMBAH MANUAL & IMPORT PANTAS --}}
                    <div class="tab-pane fade {{ $tabAktifTambah ? 'show active' : '' }}" id="tab-tambah" role="tabpanel" aria-labelledby="tab-tambah-btn">
                        <div class="p-3 p-md-4">
                            {{-- Bahagian A: Import Pantas (1 Klik) --}}
                            <div class="p-3 rounded-3 border bg-light bg-opacity-75 mb-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2.5">
                                    <div class="fw-bold text-dark small">
                                        <i class="fa-solid fa-bolt text-warning me-1.5"></i>Import Pantas ke Senarai Jemputan
                                    </div>
                                    <span class="text-muted" style="font-size: 0.72rem;">Nama &amp; e-mel dimasukkan automatik tanpa taip manual</span>
                                </div>

                                <div class="row g-2">
                                    <div class="col-md-6">
                                        @if(($rujukanAjk['jenis'] ?? null) === 'BELUM_DITAULIAH')
                                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold text-start d-flex justify-content-between align-items-center py-2 opacity-75" disabled
                                                    title="{{ $rujukanAjk['keterangan'] }}">
                                                <span><i class="fa-solid fa-lock me-2"></i>{{ $rujukanAjk['label_butang'] }}</span>
                                                <span class="badge bg-warning text-dark" style="font-size: 0.68rem;">Tunggu Sah Bil. 1</span>
                                            </button>
                                        @elseif(isset($rujukanAjk) && $rujukanAjk['calon']->isNotEmpty())
                                            <form action="{{ route('surau.agm.jemputan.importAjk', $mesyuarat) }}" method="POST" id="formImportAjk" class="m-0">
                                                @csrf
                                                <button type="button" class="btn btn-outline-primary btn-sm w-100 fw-semibold text-start d-flex justify-content-between align-items-center py-2 bg-white" id="btnImportAjk">
                                                    <span><i class="fa-solid fa-users-gear me-2"></i>{{ $rujukanAjk['label_butang'] }}</span>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                                                        {{ $rujukanAjk['sesi_rujukan'] ? 'Sesi ' . $rujukanAjk['sesi_rujukan'] : 'Penaja' }}
                                                    </span>
                                                </button>
                                            </form>
                                        @else
                                            <div class="small text-muted border rounded-2 px-3 py-2 bg-white">
                                                <i class="fa-solid fa-circle-info me-1"></i>Tiada senarai AJK rujukan untuk diimport.
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        <form action="{{ route('surau.agm.jemputan.importJawi', $mesyuarat) }}" method="POST" id="formImportJawi" class="m-0">
                                            @csrf
                                            <button type="button" class="btn btn-outline-success btn-sm w-100 fw-semibold text-start d-flex justify-content-between align-items-center py-2 bg-white" id="btnImportJawi">
                                                <span><i class="fa-solid fa-building-user me-2"></i>Tambah Pentadbir JAWI</span>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">JAWI</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            {{-- Bahagian B: Borang Tambah Jemputan Manual --}}
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0" style="font-size: 0.9rem;">
                                        <i class="fa-solid fa-user-plus text-primary me-1.5"></i>Tambah Jemputan Manual
                                    </h6>
                                    <div class="text-muted" style="font-size: 0.76rem;">Masukkan nama dan alamat e-mel jemputan baharu (boleh tambah beberapa baris serentak).</div>
                                </div>
                            </div>

                            <form action="{{ route('surau.agm.jemputan.store', $mesyuarat) }}" method="POST" id="formTambahJemputan" novalidate>
                                @csrf
                                <div id="barisJemputan" class="d-flex flex-column gap-2 mb-3">
                                    @foreach($barisBaharu as $i => $row)
                                        <div class="border rounded-3 p-3 bg-white ajk-row baris-jemputan">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ajk-bil" style="font-size: 0.7rem;">Jemputan {{ $i + 1 }}</span>
                                                <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-buang-baris text-decoration-none" title="Buang baris">
                                                    <i class="fa-solid fa-xmark me-1"></i><span class="small">Buang</span>
                                                </button>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">Nama Penuh <span class="text-danger">*</span></label>
                                                    <input type="text" name="jemputan[{{ $i }}][nama]" value="{{ $row['nama'] ?? '' }}" maxlength="255" required
                                                           placeholder="Cth: Haji Ahmad bin Ali"
                                                           class="form-control form-control-sm @error("jemputan.$i.nama") is-invalid @enderror">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">Alamat E-mel <span class="text-danger">*</span></label>
                                                    <input type="email" name="jemputan[{{ $i }}][email]" value="{{ $row['email'] ?? '' }}" maxlength="255" required
                                                           placeholder="Cth: ahmad@contoh.my"
                                                           class="form-control form-control-sm @error("jemputan.$i.email") is-invalid @enderror">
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
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan ke Senarai Jemputan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- TAB 3: EDARAN UMUM PENDUDUK / KARIAH (PDF & WHATSAPP) --}}
                    <div class="tab-pane fade {{ $tabAktifUmum ? 'show active' : '' }}" id="tab-umum" role="tabpanel" aria-labelledby="tab-umum-btn">
                        <div class="p-3 p-md-4">
                            <div class="row g-3">
                                {{-- Kad A: Surat Panggilan Umum PDF --}}
                                <div class="col-md-5">
                                    <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between" style="background: #f8fafc;">
                                        <div>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-2" style="font-size: 0.68rem;">
                                                <i class="fa-solid fa-print me-1"></i> CETAKAN FIZIKAL
                                            </span>
                                            <h6 class="fw-bold text-dark mb-1.5" style="font-size: 0.92rem;">Surat Panggilan Mesyuarat Umum (PDF)</h6>
                                            <p class="text-muted small mb-3" style="line-height: 1.55;">
                                                Dokumen notis panggilan rasmi tanpa nama individu — siap dengan <strong>agenda mesyuarat</strong> serta <strong>Kod QR Kehadiran</strong> untuk ditampal di papan kenyataan surau atau diedarkan kepada ahli kariah.
                                            </p>
                                        </div>
                                        <div class="d-grid">
                                            <a href="{{ route('surau.agm.jemputan.suratUmum', $mesyuarat) }}" target="_blank" class="btn btn-primary btn-sm fw-bold py-2 shadow-sm">
                                                <i class="fa-solid fa-file-pdf me-1.5"></i> Cetak Surat Panggilan Umum (PDF)
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                {{-- Kad B: Teks Hebahan WhatsApp --}}
                                <div class="col-md-7">
                                    <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between bg-white">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">
                                                    <i class="fa-brands fa-whatsapp me-1"></i> HEBAHAN GRUP PENDUDUK
                                                </span>
                                                <button type="button" class="btn btn-success btn-sm fw-bold px-3" id="btnSalinTeksWa">
                                                    <i class="fa-brands fa-whatsapp me-1"></i> Salin Teks WhatsApp
                                                </button>
                                            </div>
                                            <div id="statusSalinWa" class="alert alert-success py-1.5 px-2.5 small mb-2 d-none" style="font-size: 0.76rem;">
                                                <i class="fa-solid fa-circle-check me-1"></i> Teks jemputan WhatsApp telah disalin! Sedia ditampal ke grup penduduk.
                                            </div>
                                            <div class="wa-preview-box p-3">{{ $teksWhatsapp }}</div>
                                            <textarea id="teksJemputanWa" class="d-none">{{ $teksWhatsapp }}</textarea>
                                        </div>
                                    </div>
                                </div>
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
                        <ul class="nav nav-pills nav-fill agm-side-tabs" id="tabPanelKananJemputan" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-mesyuarat-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-mesyuarat"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-mesyuarat"
                                        aria-selected="true">
                                    <i class="fa-solid fa-calendar-check"></i>
                                    <span>Mesyuarat</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-pantas-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-pantas"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-pantas"
                                        aria-selected="false">
                                    <i class="fa-solid fa-bolt"></i>
                                    <span>Pantas</span>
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

                    <div class="tab-content" id="tabPanelKananJemputanContent">
                        {{-- TAB KANAN 1: BUTIRAN MESYUARAT & LANGKAH SETERUSNYA --}}
                        <div class="tab-pane fade show active p-3 small" id="side-mesyuarat" role="tabpanel" aria-labelledby="side-mesyuarat-btn">
                            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                <span class="fw-bold text-dark">Butiran Mesyuarat</span>
                                <a href="{{ route('surau.agm.edit', $mesyuarat) }}" class="btn btn-xs btn-outline-primary py-0.5 px-2 fw-semibold" style="font-size: 0.72rem;" title="Kemaskini butiran">
                                    <i class="fa-solid fa-pen me-1"></i>Ubah
                                </a>
                            </div>

                            <div class="mb-3">
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-regular fa-calendar me-1.5"></i>Tarikh</span>
                                    <strong class="text-dark text-end">{{ $mesyuarat->tarikh->locale('ms')->translatedFormat('l, d F Y') }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-regular fa-clock me-1.5"></i>Masa</span>
                                    <strong class="text-dark tabular-nums">{{ \Carbon\Carbon::parse($mesyuarat->masa)->format('g:i A') }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-solid fa-location-dot me-1.5"></i>Lokasi</span>
                                    <strong class="text-dark text-end">{{ $mesyuarat->lokasi }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted"><i class="fa-solid fa-layer-group me-1.5"></i>Sesi</span>
                                    <span class="badge bg-light text-dark border font-monospace">Sesi {{ $sesi->label }}</span>
                                </div>
                            </div>

                            <div class="p-2.5 rounded-3 border bg-light mb-3" style="font-size: 0.76rem; line-height: 1.45;">
                                <i class="fa-solid fa-circle-info text-primary me-1"></i>
                                Langkah jemputan e-mel adalah <strong>pilihan</strong>. Anda boleh edar notis PDF/WhatsApp atau terus ke <strong>Kehadiran Mesyuarat</strong>.
                            </div>

                            <div class="d-grid gap-2">
                                <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="btn btn-primary btn-sm fw-bold py-2 shadow-sm">
                                    Seterusnya: Kehadiran Mesyuarat <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                                <a href="{{ route('surau.agm.jemputan.suratUmum', $mesyuarat) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold py-1.5">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Cetak Notis Umum (PDF)
                                </a>
                            </div>
                        </div>

                        {{-- TAB KANAN 2: TINDAKAN PANTAS --}}
                        <div class="tab-pane fade p-3 small" id="side-pantas" role="tabpanel" aria-labelledby="side-pantas-btn">
                            <div class="fw-bold text-dark pb-2 mb-2.5 border-bottom">Tindakan Pantas Jemputan</div>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold text-start py-2 btn-tukar-tab-jemputan" data-target-tab="#tab-tambah-btn">
                                    <i class="fa-solid fa-user-plus me-2"></i> Tambah / Import Senarai Jemputan
                                </button>
                                <button type="button" class="btn btn-outline-success btn-sm fw-semibold text-start py-2" id="btnSalinTeksWaSide">
                                    <i class="fa-brands fa-whatsapp me-2"></i> Salin Teks Hebahan WhatsApp
                                </button>
                                <a href="{{ route('surau.agm.jemputan.suratUmum', $mesyuarat) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold text-start py-2">
                                    <i class="fa-solid fa-file-pdf me-2"></i> Cetak Notis Panggilan Umum (PDF)
                                </a>
                            </div>
                            <div id="statusSalinWaSide" class="text-success fw-semibold mt-2 d-none" style="font-size: 0.75rem;">
                                <i class="fa-solid fa-circle-check me-1"></i> Teks WhatsApp telah disalin!
                            </div>
                        </div>

                        {{-- TAB KANAN 3: PAUTAN NAVIGASI AGM --}}
                        <div class="tab-pane fade small" id="side-pautan" role="tabpanel" aria-labelledby="side-pautan-btn">
                            <div class="list-group list-group-flush rounded-bottom">
                                <a href="{{ route('surau.agm.edit', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-calendar-pen text-primary me-2"></i>1. Butiran Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-clipboard-user text-primary me-2"></i>3. Kehadiran Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('surau.agm.keputusan.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-file-lines text-primary me-2"></i>4. Keputusan Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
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
    <div class="border rounded-3 p-3 bg-white ajk-row baris-jemputan">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ajk-bil" style="font-size: 0.7rem;">Jemputan</span>
            <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-buang-baris text-decoration-none" title="Buang baris">
                <i class="fa-solid fa-xmark me-1"></i><span class="small">Buang</span>
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label small fw-semibold mb-1">Nama Penuh <span class="text-danger">*</span></label>
                <input type="text" name="jemputan[__i__][nama]" maxlength="255" required placeholder="Cth: Haji Ahmad bin Ali" class="form-control form-control-sm">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold mb-1">Alamat E-mel <span class="text-danger">*</span></label>
                <input type="email" name="jemputan[__i__][email]" maxlength="255" required placeholder="Cth: ahmad@contoh.my" class="form-control form-control-sm">
            </div>
        </div>
    </div>
</template>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ── Tukar Tab Pantas (dari Kad KPI / Butang) ──
    const tapisStatusEl = document.getElementById('tapisStatusJemputan');
    const carianEl = document.getElementById('carianJemputan');

    const tapisJadualJemputan = () => {
        const q = (carianEl?.value || '').trim().toLowerCase();
        const st = tapisStatusEl?.value || '';
        document.querySelectorAll('#jadualJemputan tbody tr.baris-penerima').forEach((tr) => {
            const matchQ = !q || (tr.dataset.search || '').includes(q);
            const matchSt = !st || tr.dataset.status === st;
            tr.classList.toggle('d-none', !(matchQ && matchSt));
        });
    };
    carianEl?.addEventListener('input', tapisJadualJemputan);
    tapisStatusEl?.addEventListener('change', tapisJadualJemputan);

    document.querySelectorAll('.btn-tukar-tab-jemputan').forEach((el) => {
        el.addEventListener('click', function () {
            const targetSel = this.dataset.targetTab;
            const tabBtn = targetSel ? document.querySelector(targetSel) : null;
            if (tabBtn && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                document.getElementById('tabJemputanUtama')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            if (this.dataset.filterStatus !== undefined && tapisStatusEl) {
                tapisStatusEl.value = this.dataset.filterStatus;
                tapisJadualJemputan();
            }
        });
    });

    // ── Salin Teks Jemputan WhatsApp (sentiasa aktif walaupun senarai e-mel kosong) ──
    const teksWa = document.getElementById('teksJemputanWa');
    const salinTeksWhatsapp = async (statusEl) => {
        const kandungan = teksWa?.value || '';
        if (!kandungan) return;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(kandungan);
            } else {
                const ta = document.createElement('textarea');
                ta.value = kandungan;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            statusEl?.classList.remove('d-none');
            setTimeout(() => statusEl?.classList.add('d-none'), 4000);
        } catch (err) {
            alert('Gagal menyalin teks secara automatik.');
        }
    };
    document.getElementById('btnSalinTeksWa')?.addEventListener('click', () => salinTeksWhatsapp(document.getElementById('statusSalinWa')));
    document.getElementById('btnSalinTeksWaSide')?.addEventListener('click', () => salinTeksWhatsapp(document.getElementById('statusSalinWaSide')));

    // ── Baris tambah jemputan ──
    const senarai = document.getElementById('barisJemputan');
    const templat = document.getElementById('templatBaris');
    if (senarai && templat) {
        const susun = () => {
            const rows = senarai.querySelectorAll('.baris-jemputan');
            rows.forEach((row, i) => {
                row.querySelector('.ajk-bil').textContent = 'Jemputan ' + (i + 1);
                row.querySelectorAll('[name]').forEach(el => el.name = el.name.replace(/^jemputan\[[^\]]*\]/, `jemputan[${i}]`));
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
            if (!btn || senarai.querySelectorAll('.baris-jemputan').length === 1) return;
            btn.closest('.baris-jemputan').remove();
            susun();
        });
        susun();
    }

    // ── Butang Import AJK Rujukan (SweetAlert2) ──
    const btnImportAjk = document.getElementById('btnImportAjk');
    if (btnImportAjk) {
        btnImportAjk.addEventListener('click', function () {
            Swal.fire({
                title: @json(($rujukanAjk['label_butang'] ?? 'Tambah Senarai AJK') . '?'),
                html: 'Adakah anda ingin memasukkan semua senarai <strong>{{ e($rujukanAjk['label'] ?? 'AJK Sesi') }}</strong> ke dalam senarai jemputan secara automatik?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-users-gear me-1"></i> Ya, Tambah AJK',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: 'Memproses...', text: 'Sila tunggu sebentar', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                    document.getElementById('formImportAjk').submit();
                }
            });
        });
    }

    // ── Butang Import Pegawai JAWI (SweetAlert2) ──
    const btnImportJawi = document.getElementById('btnImportJawi');
    if (btnImportJawi) {
        btnImportJawi.addEventListener('click', function () {
            Swal.fire({
                title: 'Tambah Pegawai JAWI?',
                html: 'Adakah anda ingin memasukkan akaun <strong>Pegawai JAWI</strong> ke dalam senarai jemputan mesyuarat ini?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-building-user me-1"></i> Ya, Tambah Pegawai JAWI',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: 'Memproses...', text: 'Sila tunggu sebentar', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                    document.getElementById('formImportJawi').submit();
                }
            });
        });
    }

    // ── Notifikasi Alert Dialog SweetAlert2 daripada Session ──
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berjaya!',
            text: {!! json_encode(session('success')) !!},
            timer: 3500,
            showConfirmButton: false
        });
    @endif

    @if(session('warning'))
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian',
            text: {!! json_encode(session('warning')) !!},
            confirmButtonColor: '#f59e0b',
            confirmButtonText: 'Faham'
        });
    @endif

    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Ralat!',
            text: {!! json_encode(session('error')) !!},
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Tutup'
        });
    @endif

    // ── Pilihan & penghantaran pukal / individu ──
    const formHantar = document.getElementById('formHantar');
    if (!formHantar) return;

    const kotak = [...document.querySelectorAll('.pilih-jemputan')];
    const pilihSemua = document.getElementById('pilihSemua');
    const btnPukal = document.getElementById('btnHantarPukal');
    const kiraan = document.getElementById('kiraanDipilih');
    const kemaskiniPilihan = () => {
        const n = kotak.filter(k => k.checked).length;
        kiraan.textContent = n;
        btnPukal.disabled = n === 0;
        pilihSemua.checked = n > 0 && n === kotak.length;
        pilihSemua.indeterminate = n > 0 && n < kotak.length;
    };
    pilihSemua?.addEventListener('change', () => {
        kotak.forEach(k => {
            if (!k.closest('tr')?.classList.contains('d-none')) {
                k.checked = pilihSemua.checked;
            }
        });
        kemaskiniPilihan();
    });
    kotak.forEach(k => k.addEventListener('change', kemaskiniPilihan));
    kemaskiniPilihan();

    const sahkan = (opts, teruskan) => {
        if (typeof Swal === 'undefined') { if (confirm(opts.text)) teruskan(); return; }
        Swal.fire({
            icon: opts.icon || 'question',
            title: opts.title,
            html: opts.html,
            showCancelButton: true,
            confirmButtonText: opts.confirm,
            cancelButtonText: 'Batal',
            confirmButtonColor: opts.color || '#16a34a',
            reverseButtons: true,
        }).then(r => {
            if (!r.isConfirmed) return;
            Swal.fire({ title: 'Menghantar...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            teruskan();
        });
    };
    const esc = (s) => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    formHantar.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = e.submitter;
        if (btn && btn.classList.contains('btn-hantar-satu')) {
            const semula = btn.dataset.semula === '1';
            sahkan({
                title: semula ? 'Hantar Semula Jemputan?' : 'Hantar Jemputan?',
                html: `E-mel jemputan akan dihantar kepada <strong>${esc(btn.dataset.nama)}</strong><br><span class="small">${esc(btn.dataset.email)}</span>`,
                text: `Hantar jemputan kepada ${btn.dataset.email}?`,
                confirm: 'Ya, Hantar',
            }, () => { formHantar.action = btn.formAction; HTMLFormElement.prototype.submit.call(formHantar); });
            return;
        }
        const dipilih = kotak.filter(k => k.checked).length;
        if (!dipilih) return;
        sahkan({
            title: 'Hantar Jemputan Pukal?',
            html: `E-mel jemputan akan dihantar kepada <strong>${dipilih} orang</strong> yang dipilih.`,
            text: `Hantar jemputan kepada ${dipilih} orang?`,
            confirm: 'Ya, Hantar Semua',
        }, () => HTMLFormElement.prototype.submit.call(formHantar));
    });

    document.querySelectorAll('.btn-buang-jemputan').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const form = document.getElementById(btn.getAttribute('form'));
            if (typeof Swal === 'undefined') { if (confirm(`Buang ${btn.dataset.nama}?`)) form.submit(); return; }
            Swal.fire({
                icon: 'warning',
                title: 'Buang Jemputan?',
                html: `<strong>${esc(btn.dataset.nama)}</strong> akan dibuang daripada senarai jemputan.`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Buang',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
                reverseButtons: true,
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });
});
</script>

@include('surau._validasi-borang', ['formId' => 'formTambahJemputan'])

@endsection
