@extends('layouts.app')

@push('styles')
<style>
    .jawi-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .jawi-corp-card.is-clickable:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
    }

    .jawi-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.88rem;
    }

    .jawi-quick-link {
        transition: background-color 0.15s ease;
    }

    .jawi-quick-link:hover {
        background-color: #f8fafc;
    }

    .jawi-step-num {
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

    .jawi-phase-box {
        border-radius: 0.75rem;
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .jawi-phase-box:hover {
        border-color: #93c5fd !important;
        box-shadow: 0 6px 16px rgba(30, 58, 138, 0.06);
    }

    .jawi-side-tabs .nav-link {
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 0.55rem;
        padding: 0.5rem 0.65rem;
        transition: all 0.15s ease;
    }

    .jawi-side-tabs .nav-link:hover:not(.active) {
        background-color: #e2e8f0;
        color: #1e293b;
    }

    .jawi-side-tabs .nav-link.active {
        background-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .jawi-side-scroll {
        max-height: 340px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .jawi-side-scroll::-webkit-scrollbar {
        width: 5px;
    }

    .jawi-side-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 999px;
    }

    .jawi-side-action-item {
        transition: background-color 0.15s ease;
    }

    .jawi-side-action-item:hover {
        background-color: #f8fafc;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

    {{-- ── 1. HERO HEADER KORPORAT (FULL WIDTH ATAS) ── --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="row align-items-center g-3 position-relative">
            <div class="col-lg-9">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                        <i class="fa-solid fa-kaaba me-1"></i> PORTAL PENTADBIRAN JAWI
                    </span>
                    <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
                    </span>
                    @if(isset($tindakanPentingJawi) && $tindakanPentingJawi->isNotEmpty())
                        <a href="#widgetTindakanPautanJawi"
                           id="btnHeroTindakanSegera"
                           class="badge bg-danger text-white fw-bold text-decoration-none shadow-sm"
                           style="font-size: 0.72rem; cursor: pointer;"
                           title="Klik untuk lihat senarai tindakan segera">
                            <i class="fa-solid fa-bell me-1"></i> {{ $tindakanPentingJawi->count() }} TINDAKAN SEGERA
                        </a>
                    @else
                        <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50" style="font-size: 0.72rem;">
                            <i class="fa-solid fa-shield-halved me-1"></i> Sesi Pentadbir Aktif
                        </span>
                    @endif
                </div>

                <h4 class="fw-bold text-white mb-1">Selamat Datang, {{ Auth::user()->name }}</h4>
                <p class="mb-0 text-white-50" style="font-size: 0.86rem; max-width: 680px;">
                    Pusat kawalan pendaftaran surau Wilayah Persekutuan Putrajaya — pemantauan kelulusan kariah, verifikasi minit AGM, dan jadual lawatan tapak.
                </p>
            </div>
        </div>
    </div>

    {{-- ── 2. BAR KPI OPERASI FULL-WIDTH (6 KAD SEBARIS DI ATAS — SENTIASA KELIHATAN) ── --}}
    @php
        $lulusPercent = ($totalPermohonan ?? 0) > 0 ? round((($permohonanLulus ?? 0) / $totalPermohonan) * 100) : 0;
    @endphp

    <div class="row g-3 mb-4">
        {{-- KPI 1: Pengesahan AGM --}}
        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('admin.jawi.agm.index', ['status' => 'MENUNGGU']) }}" class="text-decoration-none d-block h-100">
                <div class="jawi-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="jawi-kpi-icon" style="background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                            <i class="fa-solid fa-stamp"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.68rem;"></i>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $totalAgmMenunggu ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Pengesahan AGM</div>
                    <div style="font-size: 0.7rem; color: #b45309;">Menunggu kelulusan</div>
                </div>
            </a>
        </div>

        {{-- KPI 2: Perlu Tindakan JAWI --}}
        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('admin.jawi.pengesahan.index', ['peringkat' => 'JAWI']) }}" class="text-decoration-none d-block h-100">
                <div class="jawi-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="jawi-kpi-icon" style="background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca;">
                            <i class="fa-solid fa-file-circle-check"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.68rem;"></i>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $permohonanPerluTindakanJawiCount ?? $permohonanPending ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Permohonan JAWI</div>
                    <div style="font-size: 0.7rem; color: #dc2626;">Perlu tindakan JAWI</div>
                </div>
            </a>
        </div>

        {{-- KPI 3: Surau Berdaftar --}}
        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('admin.jawi.surau.index') }}" class="text-decoration-none d-block h-100">
                <div class="jawi-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="jawi-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                            <i class="fa-solid fa-kaaba"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.68rem;"></i>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $totalSurauBerdaftar ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Surau Berdaftar</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Rekod aktif Putrajaya</div>
                </div>
            </a>
        </div>

        {{-- KPI 4: Permohonan Lulus --}}
        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('admin.jawi.pengesahan.index', ['status' => 'APPROVED']) }}" class="text-decoration-none d-block h-100">
                <div class="jawi-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="jawi-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                            <i class="fa-solid fa-circle-check"></i>
                        </span>
                        <span class="badge rounded-pill fw-semibold" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.68rem;">
                            {{ $lulusPercent }}%
                        </span>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $permohonanLulus ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Permohonan Lulus</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Selesai didaftarkan</div>
                </div>
            </a>
        </div>

        {{-- KPI 5: AGM Disahkan --}}
        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('admin.jawi.agm.index', ['status' => 'DISAHKAN']) }}" class="text-decoration-none d-block h-100">
                <div class="jawi-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="jawi-kpi-icon" style="background-color: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1;">
                            <i class="fa-solid fa-certificate"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.68rem;"></i>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $totalAgmDisahkan ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">AGM Disahkan</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Tatakelola teratur</div>
                </div>
            </a>
        </div>

        {{-- KPI 6: Jadual Lawatan --}}
        <div class="col-xl-2 col-md-4 col-6">
            <div class="jawi-corp-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="jawi-kpi-icon" style="background-color: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd;">
                        <i class="fa-solid fa-calendar-check"></i>
                    </span>
                </div>
                <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                    {{ ($upcomingAppointments ?? collect())->count() }}
                </div>
                <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Jadual Lawatan</div>
                <div class="text-muted" style="font-size: 0.7rem;">Pemeriksaan fizikal</div>
            </div>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR UTAMA: RUANG KERJA KIRI + SIDE PANEL KANAN ── --}}
    <div class="row g-4 align-items-start">

        {{-- ================================================================= --}}
        {{-- KOLUM KIRI / UTAMA                                                --}}
        {{-- ================================================================= --}}
        <div class="col-xl-8 col-lg-8">

            {{-- A. SALURAN ALIRAN KERJA (PIPELINE 4 FASA BERSAMBUNG — BOLEH KLIK) --}}
            <div class="jawi-corp-card overflow-hidden mb-4">
                <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                    <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.9rem;">
                        <i class="fa-solid fa-diagram-project" style="color: #1e3a8a;"></i>
                        <span>Saluran Aliran Kerja Pengesahan Permohonan</span>
                    </div>
                    <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.7rem;">
                        Kedudukan Fasa
                    </span>
                </div>

                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-3 col-6">
                            <a href="{{ route('admin.jawi.pengesahan.index', ['peringkat' => 'JAWI']) }}" class="text-decoration-none d-block h-100">
                                <div class="jawi-phase-box p-3 h-100" style="background-color: #eff6ff; border: 1px solid #93c5fd;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold" style="font-size: 0.68rem; letter-spacing: 0.06em; color: #1e40af;">FASA 01 &bull; JAWI</span>
                                        <i class="fa-solid fa-arrow-right d-none d-md-inline" style="font-size: 0.7rem; color: #3b82f6;"></i>
                                    </div>
                                    <div class="fw-bold font-monospace fs-4 lh-1 mb-1" style="color: #1e3a8a;">{{ $workflowStages['jawi'] ?? 0 }}</div>
                                    <div class="fw-bold" style="font-size: 0.8rem; color: #1e3a8a;">Semakan JAWI</div>
                                    <div style="font-size: 0.7rem; color: #2563eb;">Dokumen &amp; kariah</div>
                                </div>
                            </a>
                        </div>

                        <div class="col-md-3 col-6">
                            <a href="{{ route('admin.jawi.pengesahan.index', ['peringkat' => 'MASJID']) }}" class="text-decoration-none d-block h-100">
                                <div class="jawi-phase-box p-3 h-100" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold text-secondary" style="font-size: 0.68rem; letter-spacing: 0.06em;">FASA 02</span>
                                        <i class="fa-solid fa-arrow-right text-muted opacity-50 d-none d-md-inline" style="font-size: 0.7rem;"></i>
                                    </div>
                                    <div class="fw-bold text-dark font-monospace fs-4 lh-1 mb-1">{{ $workflowStages['masjid'] ?? 0 }}</div>
                                    <div class="fw-bold text-dark" style="font-size: 0.8rem;">Sokongan Masjid</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Menunggu kariah</div>
                                </div>
                            </a>
                        </div>

                        <div class="col-md-3 col-6">
                            <a href="{{ route('admin.jawi.pengesahan.index', ['peringkat' => 'JAWI']) }}" class="text-decoration-none d-block h-100">
                                <div class="jawi-phase-box p-3 h-100" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold" style="font-size: 0.68rem; letter-spacing: 0.06em; color: #0284c7;">FASA 03 &bull; JAWI</span>
                                        <i class="fa-solid fa-arrow-right text-muted opacity-50 d-none d-md-inline" style="font-size: 0.7rem;"></i>
                                    </div>
                                    <div class="fw-bold text-dark font-monospace fs-4 lh-1 mb-1">{{ $workflowStages['lawatan'] ?? 0 }}</div>
                                    <div class="fw-bold text-dark" style="font-size: 0.8rem;">Lawatan &amp; Pengesahan</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Temujanji &amp; hasil</div>
                                </div>
                            </a>
                        </div>

                        <div class="col-md-3 col-6">
                            <a href="{{ route('admin.jawi.pengesahan.index', ['status' => 'APPROVED']) }}" class="text-decoration-none d-block h-100">
                                <div class="jawi-phase-box p-3 h-100" style="background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold text-success" style="font-size: 0.68rem; letter-spacing: 0.06em;">FASA 04</span>
                                        <i class="fa-solid fa-check text-success" style="font-size: 0.72rem;"></i>
                                    </div>
                                    <div class="fw-bold text-success font-monospace fs-4 lh-1 mb-1">{{ $workflowStages['completed'] ?? 0 }}</div>
                                    <div class="fw-bold text-success" style="font-size: 0.8rem;">Selesai Lulus</div>
                                    <div class="text-success opacity-75" style="font-size: 0.7rem;">Berdaftar rasmi</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- D. 2 CARTA EKSEKUTIF (TREND PERMOHONAN + PECAHAN KATEGORI SURAU) --}}
            <div class="row g-3">
                <div class="col-md-7">
                    <div class="jawi-corp-card h-100 overflow-hidden">
                        <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                            <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.88rem;">
                                <i class="fa-solid fa-chart-line" style="color: #1e3a8a;"></i>
                                <span>Trend Permohonan Surau ({{ now()->year }})</span>
                            </div>
                            <span class="badge rounded-pill font-monospace fw-bold px-3 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.7rem;">
                                {{ array_sum($monthlyApplications ?? []) }} Rekod
                            </span>
                        </div>
                        <div class="p-3 p-md-4">
                            <div style="width: 100%; height: 220px;">
                                <canvas id="chartTrendBulananJawi"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="jawi-corp-card h-100 overflow-hidden d-flex flex-column">
                        <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                            <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.88rem;">
                                <i class="fa-solid fa-chart-pie" style="color: #0f766e;"></i>
                                <span>Pecahan Kategori Surau</span>
                            </div>
                        </div>
                        <div class="p-3 p-md-4 flex-grow-1 d-flex flex-column justify-content-center align-items-center">
                            @if(($kategoriSurauCounts ?? collect())->isNotEmpty())
                                <div style="width: 100%; max-width: 220px; height: 220px;">
                                    <canvas id="chartKategoriSurauJawi"></canvas>
                                </div>
                            @else
                                <div class="text-center py-4 text-muted small">
                                    <i class="fa-solid fa-chart-pie fa-2x mb-2 d-block opacity-25"></i>
                                    Tiada data kategori surau buat masa ini.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- ================================================================= --}}
        {{-- SIDE PANEL KANAN (STICKY): PAUTAN PANTAS & JADUAL LAWATAN TAPAK   --}}
        {{-- ================================================================= --}}
        <div class="col-xl-4 col-lg-4">
            <div class="position-sticky d-flex flex-column gap-4" style="top: 1.25rem;">

                {{-- WIDGET 1: TAB TINDAKAN SEGERA & PAUTAN PANTAS JAWI --}}
                @php
                    $tindakanCount = isset($tindakanPentingJawi) ? $tindakanPentingJawi->count() : 0;
                    $tabTindakanAktif = $tindakanCount > 0;
                @endphp
                <div class="jawi-corp-card overflow-hidden" id="widgetTindakanPautanJawi" style="scroll-margin-top: 84px;">
                    <div class="p-2 bg-light border-bottom">
                        <ul class="nav nav-pills nav-fill gap-1 jawi-side-tabs" id="jawiSidePanelTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabTindakanAktif ? 'active' : '' }}"
                                        id="tab-jawi-tindakan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-jawi-tindakan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-jawi-tindakan"
                                        aria-selected="{{ $tabTindakanAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bell me-1"></i> Tindakan Segera
                                    <span class="badge rounded-pill ms-1 font-monospace {{ $tindakanCount > 0 ? 'bg-danger text-white' : 'bg-secondary bg-opacity-25 text-dark' }}" style="font-size: 0.68rem;">
                                        {{ $tindakanCount }}
                                    </span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ !$tabTindakanAktif ? 'active' : '' }}"
                                        id="tab-jawi-pautan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-jawi-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-jawi-pautan"
                                        aria-selected="{{ !$tabTindakanAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bolt me-1"></i> Pautan Pantas
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="jawiSidePanelTabContent">
                        {{-- TAB 1: TINDAKAN SEGERA --}}
                        <div class="tab-pane fade {{ $tabTindakanAktif ? 'show active' : '' }}" id="pane-jawi-tindakan" role="tabpanel" aria-labelledby="tab-jawi-tindakan">
                            @if($tindakanCount > 0)
                                <div class="list-group list-group-flush jawi-side-scroll">
                                    @foreach($tindakanPentingJawi as $tindakan)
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
                                           class="list-group-item list-group-item-action jawi-side-action-item px-3 py-2.5 text-decoration-none"
                                           style="border-left: 4px solid {{ $accentCol }} !important;">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <span class="badge fw-bold" style="font-size: 0.64rem; {{ $pillStyle }}">
                                                    {{ $tindakan['badge'] ?? $tindakan['kategori'] }}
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
                                    <div class="text-muted" style="font-size: 0.74rem;">Semua permohonan dan pengesahan AGM telah diproses.</div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: PAUTAN PANTAS JAWI --}}
                        <div class="tab-pane fade {{ !$tabTindakanAktif ? 'show active' : '' }}" id="pane-jawi-pautan" role="tabpanel" aria-labelledby="tab-jawi-pautan">
                            <div class="list-group list-group-flush">
                                <a href="{{ route('admin.jawi.pengesahan.index', ['peringkat' => 'JAWI']) }}"
                                   class="list-group-item list-group-item-action jawi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="jawi-step-num" style="background-color: #eff6ff; color: #1e3a8a;">01</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pengesahan Permohonan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Perlu tindakan JAWI</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                                        {{ $permohonanPerluTindakanJawiCount ?? $permohonanPending ?? 0 }}
                                    </span>
                                </a>

                                <a href="{{ route('admin.jawi.agm.index', ['status' => 'MENUNGGU']) }}"
                                   class="list-group-item list-group-item-action jawi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="jawi-step-num" style="background-color: #fffbeb; color: #b45309;">02</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pengesahan AGM</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Keputusan mesyuarat agung</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="background-color: #fffbeb; color: #92400e; border: 1px solid #fde68a;">
                                        {{ $totalAgmMenunggu ?? 0 }}
                                    </span>
                                </a>

                                <a href="{{ route('admin.jawi.surau.index') }}"
                                   class="list-group-item list-group-item-action jawi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="jawi-step-num" style="background-color: #f0fdfa; color: #0f766e;">03</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Senarai Surau Berdaftar</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Direktori &amp; daftar surau sedia ada</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>

                                <a href="{{ route('admin.jawi.tetapan-surat.edit') }}"
                                   class="list-group-item list-group-item-action jawi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="jawi-step-num" style="background-color: #f0f9ff; color: #0284c7;">04</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Tetapan Surat Rasmi</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Kepala surat &amp; no. rujukan fail</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- WIDGET 2: JADUAL LAWATAN TAPAK TERDEKAT --}}
                <div class="jawi-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.88rem;">
                            <i class="fa-solid fa-calendar-check" style="color: #0f766e;"></i>
                            <span>Jadual Lawatan Tapak</span>
                        </div>
                        <span class="badge rounded-pill font-monospace fw-bold px-3 py-1" style="background-color: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1; font-size: 0.7rem;">
                            {{ ($upcomingAppointments ?? collect())->count() }} Sesi
                        </span>
                    </div>

                    <div class="p-3" style="max-height: 390px; overflow-y: auto;">
                        @forelse($upcomingAppointments ?? [] as $apt)
                            <div class="p-3 rounded-3 mb-2" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #0f766e !important;">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="badge bg-white text-dark border font-monospace fw-bold px-2 py-1" style="font-size: 0.7rem;">
                                        <i class="fa-regular fa-calendar me-1 text-primary"></i>
                                        {{ $apt->tarikh_temujanji ? $apt->tarikh_temujanji->format('d/m/Y') : '-' }}
                                        @if($apt->masa_temujanji)
                                            &bull; {{ $apt->masa_temujanji->format('h:i A') }}
                                        @endif
                                    </span>
                                    @if($apt->application)
                                        <a href="{{ route('admin.jawi.pengesahan.show', $apt->application->id) }}"
                                           class="text-decoration-none fw-semibold small" style="color: #1e40af; font-size: 0.76rem;">
                                            Semak <i class="fa-solid fa-arrow-right fa-xs ms-1"></i>
                                        </a>
                                    @endif
                                </div>
                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.84rem;" title="{{ $apt->application?->nama_surau ?? 'Surau' }}">
                                    {{ $apt->application?->nama_surau ?? 'Surau' }}
                                </div>
                                <div class="text-muted text-truncate mt-1" style="font-size: 0.74rem;">
                                    <i class="fa-solid fa-location-dot me-1 text-secondary opacity-75"></i>
                                    {{ $apt->tempat ?? 'Tapak Surau' }}
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                <i class="fa-regular fa-calendar-xmark fa-2x mb-2 d-block opacity-50"></i>
                                Tiada lawatan tapak terdekat.
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    /* ── Klik lencana TINDAKAN SEGERA di hero -> buka tab Tindakan Segera ── */
    const btnHeroTindakan = document.getElementById('btnHeroTindakanSegera');
    const tabTindakanBtn = document.getElementById('tab-jawi-tindakan');
    if (btnHeroTindakan && tabTindakanBtn) {
        btnHeroTindakan.addEventListener('click', function () {
            if (window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(tabTindakanBtn).show();
            } else {
                tabTindakanBtn.click();
            }
        });
    }

    if (typeof window.Chart === 'undefined') {
        console.warn('Chart.js tidak dijumpai.');
        return;
    }

    const chartFont = { family: "'Segoe UI', system-ui, sans-serif" };

    /* ── 1. Carta Trend Permohonan Bulanan ── */
    const ctxTrend = document.getElementById('chartTrendBulananJawi');
    if (ctxTrend) {
        const monthlyValues = @json($monthlyApplications ?? array_fill(0, 12, 0));
        const monthNames = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
        const gradient = ctxTrend.getContext('2d').createLinearGradient(0, 0, 0, 220);
        gradient.addColorStop(0, 'rgba(30, 58, 138, 0.22)');
        gradient.addColorStop(1, 'rgba(30, 58, 138, 0.01)');

        new window.Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: monthNames,
                datasets: [{
                    label: 'Bilangan Permohonan',
                    data: monthlyValues,
                    borderColor: '#1e3a8a',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#1e3a8a',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { size: 12, ...chartFont },
                        bodyFont: { size: 11, ...chartFont },
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => ` Permohonan: ${ctx.parsed.y} rekod`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 10.5, ...chartFont }, color: '#64748b' },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 10.5, ...chartFont }, color: '#475569' },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    /* ── 2. Carta Pecahan Kategori Surau (Donut) ── */
    const ctxKategori = document.getElementById('chartKategoriSurauJawi');
    if (ctxKategori) {
        const kategoriLabels = @json(($kategoriSurauCounts ?? collect())->keys()->values());
        const kategoriValues = @json(($kategoriSurauCounts ?? collect())->values()->map(fn($v) => (int)$v));

        new window.Chart(ctxKategori, {
            type: 'doughnut',
            data: {
                labels: kategoriLabels,
                datasets: [{
                    data: kategoriValues,
                    backgroundColor: ['#1e3a8a', '#0f766e', '#0284c7', '#64748b', '#d97706'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, padding: 12, font: { size: 11, ...chartFont }, color: '#334155' }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => {
                                const val = ctx.raw || 0;
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? Math.round((val / total) * 100) : 0;
                                return ` ${ctx.label}: ${val} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
