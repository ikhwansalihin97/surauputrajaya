@extends('layouts.app')

@push('styles')
<style>
    .agm-corp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .agm-corp-card-header {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.9rem 1.25rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .agm-bil-option {
        display: block;
        border: 1.5px solid #cbd5e1;
        border-radius: 0.7rem;
        padding: 1rem 1.1rem;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.16s ease;
        height: 100%;
    }

    .agm-bil-option:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }

    .btn-check:checked + .agm-bil-option {
        border-color: #1e3a8a;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.10);
    }

    .btn-check:disabled + .agm-bil-option {
        background: #f8fafc;
        border-color: #e2e8f0;
        opacity: 0.72;
        cursor: not-allowed;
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

    .agm-guide-list {
        position: relative;
        padding-left: 1.5rem;
    }

    .agm-guide-list::before {
        content: '';
        position: absolute;
        left: 0.48rem;
        top: 0.4rem;
        bottom: 0.4rem;
        width: 2px;
        background: #e2e8f0;
    }

    .agm-guide-step {
        position: relative;
        padding-bottom: 0.85rem;
    }

    .agm-guide-step:last-child {
        padding-bottom: 0;
    }

    .agm-guide-num {
        position: absolute;
        left: -1.5rem;
        top: 0.05rem;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        font-size: 0.65rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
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
    $edit             = $mesyuarat->exists;
    $tahunMula        = (int) $tahunMula;
    $direkodSesi      = $sesiSedia[$tahunMula] ?? [];
    $bilangan         = (int) old('bilangan', $mesyuarat->bilangan ?: (in_array(1, $direkodSesi, true) ? 2 : 1));
    $sekatMasaHadapan = !$edit && !empty($sekatMasaHadapan);
    $sesiLabelSemasa  = $edit ? $mesyuarat->sesi->label : ($tahunMula . '/' . ($tahunMula + 2));
@endphp

<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">

    @include('surau._pemilih')

    {{-- ── 1. HERO BANNER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-people-roof me-1"></i> MESYUARAT AGUNG TAHUNAN (AGM)
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    SESI {{ $sesiLabelSemasa }}
                </span>
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem;">
                    <i class="fa-solid {{ $edit ? 'fa-pen-to-square' : 'fa-calendar-plus' }} me-1"></i>
                    {{ $edit ? 'KEMASKINI BUTIRAN' : 'LANGKAH 1: REKOD BAHARU' }}
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">
                {{ $edit ? "Kemaskini Mesyuarat AGM Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun})" : 'Rekod Mesyuarat AGM Baharu' }}
            </h4>
            <div class="small text-white-50">
                <strong class="text-white">{{ $surau->nama_surau }}</strong>
                @if($surau->no_rujukan_jawi)
                    &nbsp;&bull;&nbsp; No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi }}</strong>
                @endif
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.agm.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Senarai Mesyuarat AGM
            </a>
        </div>
        @if($edit)
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('surau.agm.jemputan.index', $mesyuarat) }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                    Jemputan <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        @endif
    </div>

    @if($edit)
        @include('surau.agm._langkah', ['aktif' => 1])
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($sekatMasaHadapan)
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-3" style="border-left: 4px solid #d97706 !important;">
            <div class="fw-bold mb-1"><i class="fa-solid fa-calendar-xmark me-2"></i>Sesi {{ $tahunMula }}/{{ $tahunMula + 2 }} Belum Bermula</div>
            <div class="small">Sesi AGM terdahulu telah lengkap (Bil. 1 &amp; Bil. 2). Rekod mesyuarat bagi sesi baharu <strong>{{ $tahunMula }}/{{ $tahunMula + 2 }}</strong> hanya boleh dibuat bermula tahun <strong>{{ $tahunMula }}</strong>.</div>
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

    {{-- ── 2. SUSUN ATUR 2 KOLUM KORPORAT (PANEL UTAMA KIRI 8 | SIDE PANEL KANAN 4 STICKY) ── --}}
    <form action="{{ $edit ? route('surau.agm.update', $mesyuarat) : route('surau.agm.store') }}" method="POST" id="formAgm" novalidate>
        @csrf
        @if($edit) @method('PUT') @endif

        <div class="row g-4 align-items-start">

            {{-- ══════════════════════════════════════════════════════════════════ --}}
            {{-- PANEL UTAMA KIRI (col-lg-8): BORANG REKOD MESYUARAT               --}}
            {{-- ══════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-8 d-flex flex-column gap-4">

                {{-- KAD 1: SESI & BILANGAN MESYUARAT --}}
                <div class="agm-corp-card">
                    <div class="agm-corp-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.94rem;">
                                <i class="fa-solid fa-calendar-days text-primary me-2"></i>1. Sesi &amp; Bilangan Mesyuarat
                            </h6>
                            <div class="text-muted" style="font-size: 0.76rem;">
                                Sesi pelantikan 2 tahun ditetapkan secara automatik bagi menjaga turutan pelantikan AJK dan laporan kewangan.
                            </div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.72rem;">
                            Sesi {{ $sesiLabelSemasa }}
                        </span>
                    </div>

                    <div class="p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Tahun Pelantikan <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-secondary"><i class="fa-solid fa-lock"></i></span>
                                    <input type="text" class="form-control bg-light fw-bold text-dark" value="{{ $tahunMula }} (Sesi {{ $tahunMula }}/{{ $tahunMula + 2 }})" disabled>
                                </div>
                                <input type="hidden" name="tahun_mula" id="tahunMula" value="{{ $tahunMula }}" data-direkod="{{ $edit ? '' : implode(',', $direkodSesi) }}">
                                <div class="form-text" style="font-size: 0.74rem;">
                                    @if($edit)
                                        Tahun pelantikan sesi tidak boleh diubah selepas direkodkan.
                                    @elseif(!empty($direkodSesi))
                                        Ditetapkan automatik kepada sesi aktif yang masih belum lengkap.
                                    @else
                                        Ditetapkan automatik kepada tahun semasa bagi memastikan pelantikan AJK &amp; tahun kewangan tepat.
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Maklumat Sesi (Dikira Automatik)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-primary"><i class="fa-solid fa-calendar-check"></i></span>
                                    <input type="text" id="paparanSesi" class="form-control bg-light fw-bold text-primary font-monospace"
                                           value="{{ $sesiLabelSemasa }}" readonly>
                                </div>
                                <div class="form-text" style="font-size: 0.74rem;">Tempoh pelantikan 2 tahun: <span id="labelTempoh">{{ $tahunMula }} hingga {{ $tahunMula + 2 }}</span>.</div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label fw-semibold small mb-2">Bilangan Mesyuarat <span class="text-danger">*</span></label>
                            @if($edit)
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-secondary"><i class="fa-solid fa-lock"></i></span>
                                    <input type="text" class="form-control bg-light fw-bold text-dark" value="Mesyuarat Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }})" disabled>
                                </div>
                                <input type="hidden" id="bilanganTetap" value="{{ $bilangan }}">
                            @else
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <input type="radio" class="btn-check" name="bilangan" id="bil1" value="1" {{ $bilangan === 1 ? 'checked' : '' }} required>
                                        <label class="agm-bil-option" for="bil1">
                                            <div class="d-flex justify-content-between align-items-center mb-1.5">
                                                <span class="fw-bold text-dark" style="font-size: 0.95rem;">
                                                    <i class="fa-solid fa-users-gear text-primary me-1.5"></i>Bil. 1 (<span class="tahun-bil tabular-nums" data-bil="1">{{ $tahunMula }}</span>)
                                                </span>
                                                <span class="bil-direkod badge bg-success-subtle text-success border border-success-subtle d-none" data-bil="1" style="font-size: 0.68rem;">
                                                    <i class="fa-solid fa-check me-1"></i>Direkodkan
                                                </span>
                                            </div>
                                            @if(!empty($bil1PerluKewangan))
                                                <div class="small text-muted" style="line-height: 1.45;">
                                                    Tahun Pertama Sesi Baharu: Pelantikan semula AJK &amp; Pentadbir serta pembentangan <strong>Minit &amp; Laporan Kewangan</strong> tahun {{ $tahunMula - 1 }}.
                                                </div>
                                            @else
                                                <div class="small text-muted" style="line-height: 1.45;">
                                                    Tahun Pertama (Kali Pertama): Pelantikan AJK &amp; Pentadbir baharu bagi sesi <span class="sesi-bil-label">{{ $tahunMula }}/{{ $tahunMula + 2 }}</span> <strong>(laporan kewangan tidak perlu dilaporkan)</strong>.
                                                </div>
                                            @endif
                                        </label>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="radio" class="btn-check" name="bilangan" id="bil2" value="2" {{ $bilangan === 2 ? 'checked' : '' }} required>
                                        <label class="agm-bil-option" for="bil2">
                                            <div class="d-flex justify-content-between align-items-center mb-1.5">
                                                <span class="fw-bold text-dark" style="font-size: 0.95rem;">
                                                    <i class="fa-solid fa-file-invoice-dollar text-primary me-1.5"></i>Bil. 2 (<span class="tahun-bil tabular-nums" data-bil="2">{{ $tahunMula + 1 }}</span>)
                                                </span>
                                                <span class="bil-direkod badge bg-success-subtle text-success border border-success-subtle d-none" data-bil="2" style="font-size: 0.68rem;">
                                                    <i class="fa-solid fa-check me-1"></i>Direkodkan
                                                </span>
                                            </div>
                                            <div class="small text-muted" style="line-height: 1.45;">
                                                Tahun Kedua: Pembentangan <strong>Minit &amp; Laporan Kewangan</strong> tahun {{ $tahunMula }} (tiada pemilihan AJK baharu).
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                @error('bilangan')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                                <div class="p-2.5 px-3 mt-3 rounded-3 border bg-light small d-flex align-items-start gap-2 text-secondary" style="font-size: 0.78rem;">
                                    <i class="fa-solid fa-circle-info text-primary mt-0.5"></i>
                                    <span>
                                        Tahun <strong class="text-dark" id="tahunSeterusnya">{{ $tahunMula + 2 }}</strong> akan menjadi <strong>Bil. 1</strong> bagi sesi baharu (<strong class="text-dark" id="sesiSeterusnya">{{ $tahunMula + 2 }}/{{ $tahunMula + 4 }}</strong>) yang melibatkan pelantikan semula AJK <strong>serta pembentangan laporan kewangan</strong> tahun {{ $tahunMula + 1 }}.
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- KAD 2: BUTIRAN TARIKH, MASA & LOKASI --}}
                <div class="agm-corp-card">
                    <div class="agm-corp-card-header">
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.94rem;">
                            <i class="fa-solid fa-location-dot text-primary me-2"></i>2. Tarikh, Masa &amp; Lokasi Mesyuarat
                        </h6>
                        <div class="text-muted" style="font-size: 0.76rem;">
                            Maklumat ini akan dipaparkan secara automatik pada e-mel jemputan, surat panggilan umum dan poster Kod QR kehadiran.
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="tarikh" class="form-label fw-semibold small">Tarikh Mesyuarat <span class="text-danger">*</span></label>
                                <input type="date" name="tarikh" id="tarikh" class="form-control @error('tarikh') is-invalid @enderror"
                                       value="{{ old('tarikh', $mesyuarat->tarikh?->format('Y-m-d')) }}" required>
                                <div class="form-text" style="font-size: 0.74rem;">Mesti berada dalam tahun <strong id="tahunTarikh">{{ $tahunMula + $bilangan - 1 }}</strong>.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="masa" class="form-label fw-semibold small">Masa Mula <span class="text-danger">*</span></label>
                                <input type="time" name="masa" id="masa" class="form-control @error('masa') is-invalid @enderror"
                                       value="{{ old('masa', $mesyuarat->masa ? substr($mesyuarat->masa, 0, 5) : '') }}" required>
                                <div class="form-text" style="font-size: 0.74rem;">Contoh: 09:00 AM atau 08:30 PM.</div>
                            </div>
                            <div class="col-12">
                                <label for="lokasi" class="form-label fw-semibold small">Lokasi Mesyuarat <span class="text-danger">*</span></label>
                                <input type="text" name="lokasi" id="lokasi" maxlength="255" class="form-control @error('lokasi') is-invalid @enderror"
                                       value="{{ old('lokasi', $mesyuarat->lokasi) }}" placeholder="Cth: Dewan Solat Utama / Bilik Mesyuarat Surau" required>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 mt-4 border-top">
                            <a href="{{ route('surau.agm.index') }}" class="btn btn-light border btn-sm fw-semibold px-3">
                                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Senarai
                            </a>
                            <button type="submit" class="btn btn-primary btn-sm fw-bold px-4 py-2 shadow-sm" {{ $sekatMasaHadapan ? 'disabled' : '' }}>
                                <i class="fa-solid fa-floppy-disk me-1.5"></i> {{ $edit ? 'Simpan Perubahan' : 'Rekod Mesyuarat & Teruskan' }}
                            </button>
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
                            <ul class="nav nav-pills nav-fill agm-side-tabs" id="tabPanelKananFormAgm" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                            id="side-ringkasan-btn"
                                            data-bs-toggle="tab"
                                            data-bs-target="#side-ringkasan"
                                            type="button"
                                            role="tab"
                                            aria-controls="side-ringkasan"
                                            aria-selected="true">
                                        <i class="fa-solid fa-clipboard-list"></i>
                                        <span>Ringkasan</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                            id="side-panduan-btn"
                                            data-bs-toggle="tab"
                                            data-bs-target="#side-panduan"
                                            type="button"
                                            role="tab"
                                            aria-controls="side-panduan"
                                            aria-selected="false">
                                        <i class="fa-solid fa-route"></i>
                                        <span>Aliran</span>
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

                        <div class="tab-content" id="tabPanelKananFormAgmContent">
                            {{-- TAB KANAN 1: PRATONTON RINGKASAN & TINDAKAN SIMPAN --}}
                            <div class="tab-pane fade show active p-3 small" id="side-ringkasan" role="tabpanel" aria-labelledby="side-ringkasan-btn">
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                    <span class="fw-bold text-dark">Ringkasan Mesyuarat</span>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" id="sideSesiBadge" style="font-size: 0.68rem;">
                                        Sesi {{ $sesiLabelSemasa }}
                                    </span>
                                </div>

                                <div class="mb-3">
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Bilangan</span>
                                        <strong class="text-dark" id="sideBilanganTeks">Bil. {{ $bilangan }} ({{ $tahunMula + $bilangan - 1 }})</strong>
                                    </div>
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Skop Utama</span>
                                        <span class="badge bg-light text-dark border text-wrap text-end" id="sideSkopTeks" style="font-size: 0.7rem;">
                                            {{ $bilangan === 2 ? 'Minit & Laporan Kewangan' : (!empty($bil1PerluKewangan) ? 'Pelantikan AJK & Kewangan' : 'Pelantikan AJK & Minit') }}
                                        </span>
                                    </div>
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Tarikh</span>
                                        <strong class="text-dark tabular-nums" id="sideTarikhTeks">
                                            {{ old('tarikh', $mesyuarat->tarikh?->format('Y-m-d')) ?: 'Belum diisi' }}
                                        </strong>
                                    </div>
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Masa</span>
                                        <strong class="text-dark tabular-nums" id="sideMasaTeks">
                                            {{ old('masa', $mesyuarat->masa ? substr($mesyuarat->masa, 0, 5) : '') ?: 'Belum diisi' }}
                                        </strong>
                                    </div>
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Lokasi</span>
                                        <strong class="text-dark text-end text-break" id="sideLokasiTeks">
                                            {{ old('lokasi', $mesyuarat->lokasi) ?: 'Belum diisi' }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 pt-2 border-top">
                                    <button type="submit" class="btn btn-primary btn-sm fw-bold py-2 shadow-sm" {{ $sekatMasaHadapan ? 'disabled' : '' }}>
                                        <i class="fa-solid fa-floppy-disk me-1"></i> {{ $edit ? 'Simpan Perubahan' : 'Rekod Mesyuarat' }}
                                    </button>
                                    <a href="{{ route('surau.agm.index') }}" class="btn btn-light border btn-sm fw-semibold py-1.5">
                                        <i class="fa-solid fa-arrow-left me-1"></i> Senarai Mesyuarat AGM
                                    </a>
                                </div>
                            </div>

                            {{-- TAB KANAN 2: PANDUAN ALIRAN 5 LANGKAH AGM --}}
                            <div class="tab-pane fade p-3 small" id="side-panduan" role="tabpanel" aria-labelledby="side-panduan-btn">
                                <div class="fw-bold text-dark pb-2 mb-3 border-bottom">Aliran 5 Langkah Modul AGM</div>
                                <div class="agm-guide-list">
                                    <div class="agm-guide-step">
                                        <span class="agm-guide-num bg-primary text-white">1</span>
                                        <div class="fw-bold text-primary">Butiran Mesyuarat (Sekarang)</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Tetapkan sesi, bilangan, tarikh, masa dan lokasi AGM.</div>
                                    </div>
                                    <div class="agm-guide-step">
                                        <span class="agm-guide-num bg-light text-secondary border">2</span>
                                        <div class="fw-semibold text-dark">Jemputan &amp; Notis Umum</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Hantar jemputan e-mel atau cetak Notis Umum PDF &amp; teks WhatsApp.</div>
                                    </div>
                                    <div class="agm-guide-step">
                                        <span class="agm-guide-num bg-light text-secondary border">3</span>
                                        <div class="fw-semibold text-dark">Kehadiran Mesyuarat</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Rekod kehadiran secara manual, tanda AJK, Kod QR atau import Excel/CSV.</div>
                                    </div>
                                    <div class="agm-guide-step">
                                        <span class="agm-guide-num bg-light text-secondary border">4</span>
                                        <div class="fw-semibold text-dark">Keputusan, Minit &amp; AJK</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Muat naik minit, rekod pelantikan AJK (Bil. 1) atau laporan kewangan (Bil. 2).</div>
                                    </div>
                                    <div class="agm-guide-step">
                                        <span class="agm-guide-num bg-light text-secondary border">5</span>
                                        <div class="fw-semibold text-dark">Pengesahan JAWI</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Hantar ke JAWI untuk kelulusan dan cetakan Surat Pentauliahan rasmi.</div>
                                    </div>
                                </div>
                            </div>

                            {{-- TAB KANAN 3: PAUTAN PANTAS --}}
                            <div class="tab-pane fade small" id="side-pautan" role="tabpanel" aria-labelledby="side-pautan-btn">
                                <div class="list-group list-group-flush rounded-bottom">
                                    <a href="{{ route('surau.agm.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-people-roof text-primary me-2"></i>Senarai Mesyuarat AGM</span>
                                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                    @if($edit)
                                        <a href="{{ route('surau.agm.jemputan.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                            <span><i class="fa-solid fa-envelope-open-text text-primary me-2"></i>2. Jemputan Mesyuarat</span>
                                            <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                        </a>
                                        <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                            <span><i class="fa-solid fa-clipboard-user text-primary me-2"></i>3. Kehadiran Mesyuarat</span>
                                            <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('surau.jawatankuasa.edit') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-users text-primary me-2"></i>Maklumat Jawatankuasa</span>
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
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tahunMula = document.getElementById('tahunMula');
    const tarikh = document.getElementById('tarikh');
    const masa = document.getElementById('masa');
    const lokasi = document.getElementById('lokasi');
    const tahunTarikh = document.getElementById('tahunTarikh');
    const bil1PerluKewangan = @json(!empty($bil1PerluKewangan));

    const sideSesiBadge = document.getElementById('sideSesiBadge');
    const sideBilanganTeks = document.getElementById('sideBilanganTeks');
    const sideSkopTeks = document.getElementById('sideSkopTeks');
    const sideTarikhTeks = document.getElementById('sideTarikhTeks');
    const sideMasaTeks = document.getElementById('sideMasaTeks');
    const sideLokasiTeks = document.getElementById('sideLokasiTeks');

    const formatTarikhRingkas = (val) => {
        if (!val) return 'Belum diisi';
        const parts = val.split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : val;
    };

    const formatMasaRingkas = (val) => {
        if (!val) return 'Belum diisi';
        const [hStr, mStr] = val.split(':');
        const h = parseInt(hStr, 10);
        if (isNaN(h)) return val;
        const suffix = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 || 12;
        return `${h12}:${mStr} ${suffix}`;
    };

    const kemaskiniPratonton = () => {
        if (sideTarikhTeks) sideTarikhTeks.textContent = formatTarikhRingkas(tarikh?.value || '');
        if (sideMasaTeks) sideMasaTeks.textContent = formatMasaRingkas(masa?.value || '');
        if (sideLokasiTeks) sideLokasiTeks.textContent = (lokasi?.value || '').trim() || 'Belum diisi';
    };

    // Tahun mesyuarat: Bil. 1 = tahun mula, Bil. 2 = tahun kedua. Hadkan pilihan tarikh kepada tahun itu.
    const kemaskiniBilangan = (pilihSemula = false) => {
        if (!tahunMula) return;
        const opt = tahunMula.options ? tahunMula.options[tahunMula.selectedIndex] : null;
        const rawDirekod = opt ? (opt.dataset.direkod || '') : (tahunMula.dataset.direkod || '');
        const direkod = rawDirekod.split(',').filter(Boolean);
        const radios = [...document.querySelectorAll('input[name="bilangan"]')];
        if (radios.length === 0) return;
        radios.forEach(r => {
            const ada = direkod.includes(r.value);
            r.disabled = ada;
            if (ada) r.checked = false;
            document.querySelector(`.bil-direkod[data-bil="${r.value}"]`)?.classList.toggle('d-none', !ada);
        });
        if (pilihSemula || !radios.some(r => r.checked)) {
            const pertama = radios.find(r => !r.disabled);
            if (pertama) pertama.checked = true;
        }
    };

    const kemaskiniTahun = (pilihSemula = false) => {
        kemaskiniBilangan(pilihSemula);
        const mula = parseInt(tahunMula.value, 10);
        const bilEl = document.querySelector('input[name="bilangan"]:checked') || document.getElementById('bilanganTetap');
        const bil = parseInt(bilEl?.value || '1', 10);
        const tahun = mula + bil - 1;

        const sesiLabel = `${mula}/${mula + 2}`;
        const paparanSesi = document.getElementById('paparanSesi');
        if (paparanSesi) paparanSesi.value = sesiLabel;

        const labelTempoh = document.getElementById('labelTempoh');
        if (labelTempoh) labelTempoh.textContent = `${mula} hingga ${mula + 2}`;

        document.querySelectorAll('.sesi-bil-label').forEach(el => el.textContent = sesiLabel);

        const tahunSeterusnya = document.getElementById('tahunSeterusnya');
        if (tahunSeterusnya) tahunSeterusnya.textContent = mula + 2;

        const sesiSeterusnya = document.getElementById('sesiSeterusnya');
        if (sesiSeterusnya) sesiSeterusnya.textContent = `${mula + 2}/${mula + 4}`;

        document.querySelectorAll('.tahun-bil').forEach(el => el.textContent = mula + parseInt(el.dataset.bil, 10) - 1);
        if (tahunTarikh) tahunTarikh.textContent = tahun;
        if (tarikh) {
            tarikh.min = `${tahun}-01-01`;
            tarikh.max = `${tahun}-12-31`;
        }

        if (sideSesiBadge) sideSesiBadge.textContent = `Sesi ${sesiLabel}`;
        if (sideBilanganTeks) sideBilanganTeks.textContent = `Bil. ${bil} (${tahun})`;
        if (sideSkopTeks) {
            sideSkopTeks.textContent = bil === 2
                ? 'Minit & Laporan Kewangan'
                : (bil1PerluKewangan ? 'Pelantikan AJK & Kewangan' : 'Pelantikan AJK & Minit');
        }
        kemaskiniPratonton();
    };

    tahunMula?.addEventListener('change', () => kemaskiniTahun(true));
    document.querySelectorAll('input[name="bilangan"]').forEach(r => r.addEventListener('change', () => kemaskiniTahun()));
    tarikh?.addEventListener('input', kemaskiniPratonton);
    tarikh?.addEventListener('change', kemaskiniPratonton);
    masa?.addEventListener('input', kemaskiniPratonton);
    masa?.addEventListener('change', kemaskiniPratonton);
    lokasi?.addEventListener('input', kemaskiniPratonton);

    kemaskiniTahun();
});
</script>

@include('surau._validasi-borang', ['formId' => 'formAgm'])

@endsection
