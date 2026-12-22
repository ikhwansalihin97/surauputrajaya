@extends('layouts.app')

@push('styles')
<style>
    .masjid-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .masjid-corp-card.is-clickable:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
    }

    .masjid-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.88rem;
    }

    .masjid-quick-link {
        transition: background-color 0.15s ease;
    }

    .masjid-quick-link:hover {
        background-color: #f8fafc;
    }

    .masjid-step-num {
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

    .masjid-side-tabs .nav-link {
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 0.55rem;
        padding: 0.5rem 0.65rem;
        transition: all 0.15s ease;
    }

    .masjid-side-tabs .nav-link:hover:not(.active) {
        background-color: #e2e8f0;
        color: #1e293b;
    }

    .masjid-side-tabs .nav-link.active {
        background-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .masjid-side-scroll {
        max-height: 340px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .masjid-side-scroll::-webkit-scrollbar {
        width: 5px;
    }

    .masjid-side-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 999px;
    }

    .masjid-side-action-item {
        transition: background-color 0.15s ease;
    }

    .masjid-side-action-item:hover {
        background-color: #f8fafc;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

    @php
        $jumlahTindakan = isset($tindakanPentingMasjid) ? $tindakanPentingMasjid->count() : 0;
        $kadarPengesahan = ($jumlahPermohonan ?? 0) > 0 ? round((($telahDisahkan ?? 0) / $jumlahPermohonan) * 100) : 0;
        $tabTindakanAktif = $jumlahTindakan > 0;
    @endphp

    {{-- ── 1. HERO WELCOME BANNER PENTADBIR MASJID (FULL WIDTH ATAS) ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-mosque me-1"></i> PORTAL PENTADBIR MASJID
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
                </span>
                @if($jumlahTindakan > 0)
                    <a href="#widgetTindakanPautanMasjid"
                       id="btnHeroTindakanMasjid"
                       class="badge bg-danger text-white fw-bold text-decoration-none shadow-sm"
                       style="font-size: 0.72rem; cursor: pointer;"
                       title="Klik untuk lihat senarai tindakan segera">
                        <i class="fa-solid fa-bell me-1"></i> {{ $jumlahTindakan }} TINDAKAN SEGERA
                    </a>
                @else
                    <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> Tiada Tindakan Tertunggak
                    </span>
                @endif
            </div>
            <h4 class="fw-bold text-white mb-1">Selamat Datang, {{ Auth::user()->name }}</h4>
            <p class="mb-0 text-white-50" style="font-size: 0.86rem; max-width: 680px;">
                Memantau, menyemak &amp; menyokong permohonan pendaftaran surau di bawah seliaan
                <strong class="text-white">{{ $jumlahMasjid }} kariah masjid</strong> yang diuruskan oleh anda.
            </p>
        </div>
    </div>

    {{-- ── BAR TINDAKAN PANTAS PENTADBIR MASJID ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="small fw-semibold text-muted">
            <i class="fa-solid fa-bolt text-primary me-1.5"></i> Tindakan Pantas Kariah Masjid
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.masjid.pengesahan.index', ['status' => $menungguPengesahan > 0 ? 'BELUM_DISAHKAN' : '']) }}"
               class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-file-signature me-1.5"></i> Semak Tindakan Kariah ({{ $menungguPengesahan ?? 0 }})
            </a>
        </div>
    </div>

    @if($masjids->isEmpty())
        {{-- Amaran Tiada Masjid --}}
        <div class="masjid-corp-card mb-4 overflow-hidden" style="border-left: 4px solid #d97706 !important;">
            <div class="p-4 d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 48px; height: 48px; background-color: #fffbeb; border: 1px solid #fde68a;">
                    <i class="fa-solid fa-triangle-exclamation" style="color: #d97706; font-size: 1.2rem;"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark mb-1">Akaun Belum Dipautkan Kepada Kariah Masjid</div>
                    <div class="text-muted small">
                        Akaun anda belum mempunyai sebarang Kariah Masjid yang aktif. Sila hubungi Pentadbir Sistem untuk menetapkan akses masjid anda.
                    </div>
                </div>
            </div>
        </div>
    @else

    {{-- ── 2. BAR KPI OPERASI FULL-WIDTH (3 KAD SEBARIS DI ATAS — SENTIASA KELIHATAN) ── --}}
    <div class="row g-3 mb-4">
        {{-- KPI 1: Jumlah Permohonan --}}
        <div class="col-md-4 col-sm-6">
            <a href="{{ route('admin.masjid.pengesahan.index') }}" class="text-decoration-none d-block h-100">
                <div class="masjid-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="masjid-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                            <i class="fa-solid fa-file-invoice"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.68rem;"></i>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $jumlahPermohonan ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Jumlah Permohonan</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Semua kariah seliaan</div>
                </div>
            </a>
        </div>

        {{-- KPI 2: Menunggu Sokongan --}}
        <div class="col-md-4 col-sm-6">
            <a href="{{ route('admin.masjid.pengesahan.index', ['status' => 'BELUM_DISAHKAN']) }}" class="text-decoration-none d-block h-100">
                <div class="masjid-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="masjid-kpi-icon" style="background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                            <i class="fa-solid fa-clock"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.68rem;"></i>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $menungguPengesahan ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Menunggu Sokongan</div>
                    <div style="font-size: 0.7rem; color: #b45309;">Perlu tindakan segera</div>
                </div>
            </a>
        </div>

        {{-- KPI 3: Telah Disokong --}}
        <div class="col-md-4 col-sm-12">
            <a href="{{ route('admin.masjid.pengesahan.index', ['status' => 'DISAHKAN']) }}" class="text-decoration-none d-block h-100">
                <div class="masjid-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="masjid-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                            <i class="fa-solid fa-circle-check"></i>
                        </span>
                        <span class="badge rounded-pill fw-semibold" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.68rem;">
                            {{ $kadarPengesahan }}%
                        </span>
                    </div>
                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.55rem; line-height: 1.1;">
                        {{ $telahDisahkan ?? 0 }}
                    </div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">Telah Disokong</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Dihantar ke JAWI</div>
                </div>
            </a>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR UTAMA: RUANG KERJA KIRI + SIDE PANEL KANAN ── --}}
    <div class="row g-4 align-items-start">

        {{-- ================================================================= --}}
        {{-- KOLUM KIRI / UTAMA                                                --}}
        {{-- ================================================================= --}}
        <div class="col-xl-8 col-lg-8">

            {{-- A. 2 CARTA EKSEKUTIF LAPANG (TREND PERMOHONAN + STATUS PENGESAHAN) --}}
            <div class="row g-3 mb-4">
                {{-- Carta 1: Trend Permohonan Kariah Bulanan --}}
                <div class="col-md-7">
                    <div class="masjid-corp-card h-100 overflow-hidden">
                        <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                            <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.88rem;">
                                <i class="fa-solid fa-chart-column" style="color: #1e3a8a;"></i>
                                <span>Trend Permohonan Kariah ({{ now()->year }})</span>
                            </div>
                            <span class="badge rounded-pill font-monospace fw-bold px-3 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.7rem;">
                                {{ $jumlahPermohonan ?? 0 }} Rekod
                            </span>
                        </div>
                        <div class="p-3 p-md-4">
                            <div style="width: 100%; height: 220px;">
                                <canvas id="chartTrendMasjid"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Carta 2: Status Pengesahan (Donut) --}}
                <div class="col-md-5">
                    <div class="masjid-corp-card h-100 overflow-hidden d-flex flex-column">
                        <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                            <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.88rem;">
                                <i class="fa-solid fa-chart-pie" style="color: #0f766e;"></i>
                                <span>Status Sokongan</span>
                            </div>
                            <span class="small fw-bold text-success" style="font-size: 0.74rem;">{{ $kadarPengesahan }}% Disokong</span>
                        </div>
                        <div class="p-3 p-md-4 flex-grow-1 d-flex flex-column justify-content-center align-items-center">
                            @if(($jumlahPermohonan ?? 0) > 0)
                                <div style="width: 100%; max-width: 220px; height: 220px;">
                                    <canvas id="chartStatusMasjid"></canvas>
                                </div>
                            @else
                                <div class="text-center py-4 text-muted small">
                                    <i class="fa-solid fa-chart-pie fa-2x mb-2 d-block opacity-25"></i>
                                    Belum ada rekod permohonan untuk dipaparkan.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- B. PERMOHONAN TERKINI KARIAH --}}
            <div class="masjid-corp-card overflow-hidden">
                <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-bottom: 1px solid #f1f5f9;">
                    <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.9rem;">
                        <i class="fa-solid fa-clock-rotate-left" style="color: #1e3a8a;"></i>
                        <span>Permohonan Terkini Kariah</span>
                    </div>
                    <a href="{{ route('admin.masjid.pengesahan.index') }}" class="text-decoration-none fw-semibold small" style="color: #1e40af; font-size: 0.78rem;">
                        Lihat Semua <i class="fa-solid fa-arrow-right fa-xs ms-1"></i>
                    </a>
                </div>

                @if(($permohonanTerkini ?? collect())->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.84rem;">
                            <thead class="bg-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="ps-4">Permohonan</th>
                                    <th>Kariah</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-4">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($permohonanTerkini->take(6) as $appItem)
                                    @php
                                        $mStatus = $appItem->masjidConfirmation?->status;
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $appItem->nama_surau }}</div>
                                            <div class="small text-muted font-monospace">
                                                {{ $appItem->reference_no }} &bull; {{ $appItem->created_at?->format('d/m/Y') }}
                                            </div>
                                        </td>
                                        <td class="small text-secondary">
                                            {{ $appItem->masjid?->nama_masjid ?? $appItem->kariah_masjid ?? '-' }}
                                        </td>
                                        <td class="text-center">
                                            @if($appItem->status === 'APPROVED')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Lulus JAWI</span>
                                            @elseif(in_array($mStatus, ['APPROVED', 'DISAHKAN'], true))
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Disokong</span>
                                            @elseif(in_array($mStatus, ['REJECTED', 'DITOLAK'], true) && $appItem->status !== 'PENDING')
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Dipulangkan</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Menunggu</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="{{ route('admin.masjid.pengesahan.show', $appItem->id) }}"
                                               class="btn btn-sm btn-outline-primary py-1 px-2.5 fw-semibold" style="font-size: 0.75rem;">
                                                Semak <i class="fa-solid fa-arrow-right fa-xs ms-1"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 text-center text-muted small">
                        <i class="fa-solid fa-inbox fa-2x mb-2 d-block opacity-25"></i>
                        Tiada permohonan diterima bagi kariah seliaan anda buat masa ini.
                    </div>
                @endif
            </div>

        </div>

        {{-- ================================================================= --}}
        {{-- SIDE PANEL KANAN (STICKY): TAB TINDAKAN & PAUTAN + KARIAH SELIAAN --}}
        {{-- ================================================================= --}}
        <div class="col-xl-4 col-lg-4">
            <div class="position-sticky d-flex flex-column gap-4" style="top: 1.25rem;">

                {{-- WIDGET 1: TAB TINDAKAN SEGERA & PAUTAN PANTAS MASJID --}}
                <div class="masjid-corp-card overflow-hidden" id="widgetTindakanPautanMasjid" style="scroll-margin-top: 84px;">
                    <div class="p-2 bg-light border-bottom">
                        <ul class="nav nav-pills nav-fill gap-1 masjid-side-tabs" id="masjidSidePanelTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabTindakanAktif ? 'active' : '' }}"
                                        id="tab-masjid-tindakan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-masjid-tindakan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-masjid-tindakan"
                                        aria-selected="{{ $tabTindakanAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bell me-1"></i> Tindakan Segera
                                    <span class="badge rounded-pill ms-1 font-monospace {{ $jumlahTindakan > 0 ? 'bg-danger text-white' : 'bg-secondary bg-opacity-25 text-dark' }}" style="font-size: 0.68rem;">
                                        {{ $jumlahTindakan }}
                                    </span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ !$tabTindakanAktif ? 'active' : '' }}"
                                        id="tab-masjid-pautan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-masjid-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-masjid-pautan"
                                        aria-selected="{{ !$tabTindakanAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bolt me-1"></i> Pautan Pantas
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="masjidSidePanelTabContent">
                        {{-- TAB 1: TINDAKAN SEGERA --}}
                        <div class="tab-pane fade {{ $tabTindakanAktif ? 'show active' : '' }}" id="pane-masjid-tindakan" role="tabpanel" aria-labelledby="tab-masjid-tindakan">
                            @if($jumlahTindakan > 0)
                                <div class="list-group list-group-flush masjid-side-scroll">
                                    @foreach($tindakanPentingMasjid as $tindakan)
                                        @php
                                            $accentCol = match($tindakan['tahap']) {
                                                'danger'  => '#dc2626',
                                                'warning' => '#d97706',
                                                'primary' => '#1e40af',
                                                default   => '#0284c7',
                                            };
                                            $pillStyle = match($tindakan['tahap']) {
                                                'danger'  => 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;',
                                                'warning' => 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;',
                                                'primary' => 'background-color:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe;',
                                                default   => 'background-color:#f0f9ff; color:#0369a1; border:1px solid #bae6fd;',
                                            };
                                        @endphp
                                        <a href="{{ $tindakan['pautan'] }}"
                                           class="list-group-item list-group-item-action masjid-side-action-item px-3 py-2.5 text-decoration-none"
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
                                    <div class="text-muted" style="font-size: 0.74rem;">Semua permohonan surau di bawah kariah masjid anda telah disemak.</div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: PAUTAN PANTAS MASJID --}}
                        <div class="tab-pane fade {{ !$tabTindakanAktif ? 'show active' : '' }}" id="pane-masjid-pautan" role="tabpanel" aria-labelledby="tab-masjid-pautan">
                            <div class="list-group list-group-flush">
                                <a href="{{ route('admin.masjid.pengesahan.index', ['status' => 'BELUM_DISAHKAN']) }}"
                                   class="list-group-item list-group-item-action masjid-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="masjid-step-num" style="background-color: #fef2f2; color: #dc2626;">01</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Menunggu Sokongan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Permohonan perlu sokongan kariah</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                                        {{ $menungguPengesahan ?? 0 }}
                                    </span>
                                </a>

                                <a href="{{ route('admin.masjid.pengesahan.index', ['status' => 'DISAHKAN']) }}"
                                   class="list-group-item list-group-item-action masjid-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="masjid-step-num" style="background-color: #f0fdf4; color: #15803d;">02</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Telah Disokong</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Senarai disokong ke JAWI</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                                        {{ $telahDisahkan ?? 0 }}
                                    </span>
                                </a>

                                <a href="{{ route('admin.masjid.pengesahan.index') }}"
                                   class="list-group-item list-group-item-action masjid-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="masjid-step-num" style="background-color: #eff6ff; color: #1e3a8a;">03</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Semua Permohonan Kariah</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Rekod keseluruhan kariah seliaan</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                                        {{ $jumlahPermohonan ?? 0 }}
                                    </span>
                                </a>

                                <a href="{{ route('laporan.index') }}"
                                   class="list-group-item list-group-item-action masjid-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="masjid-step-num" style="background-color: #f0f9ff; color: #0284c7;">04</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pusat Laporan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Cetakan &amp; laporan kariah</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- WIDGET 2: KARIAH MASJID SELIAAN ANDA --}}
                <div class="masjid-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="fw-bold d-flex align-items-center gap-2 text-dark" style="font-size: 0.88rem;">
                            <i class="fa-solid fa-mosque" style="color: #1e3a8a;"></i>
                            <span>Kariah Masjid Seliaan</span>
                        </div>
                        <span class="badge rounded-pill font-monospace fw-bold px-3 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.7rem;">
                            {{ $jumlahMasjid }} Kariah
                        </span>
                    </div>

                    <div class="list-group list-group-flush">
                        @foreach($masjids as $masjid)
                            <div class="list-group-item px-4 py-3 d-flex align-items-start justify-content-between gap-2">
                                <div class="d-flex align-items-start gap-3 overflow-hidden">
                                    <span class="masjid-kpi-icon mt-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                                        <i class="fa-solid fa-mosque"></i>
                                    </span>
                                    <div class="overflow-hidden">
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 0.86rem;" title="{{ $masjid->nama_masjid }}">
                                            {{ $masjid->nama_masjid }}
                                        </div>
                                        @if($masjid->alamat)
                                            <div class="text-muted small mt-1" style="font-size: 0.73rem; line-height: 1.45;">
                                                <i class="fa-solid fa-location-dot me-1 text-secondary opacity-75"></i>{{ $masjid->alamat }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <span class="badge rounded-pill fw-semibold flex-shrink-0" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.68rem;">
                                    Aktif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>
        </div>

    </div>

    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    /* ── Klik lencana TINDAKAN SEGERA di hero -> buka tab Tindakan Segera ── */
    const btnHeroTindakan = document.getElementById('btnHeroTindakanMasjid');
    const tabTindakanBtn = document.getElementById('tab-masjid-tindakan');
    if (btnHeroTindakan && tabTindakanBtn) {
        btnHeroTindakan.addEventListener('click', function () {
            if (window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(tabTindakanBtn).show();
            } else {
                tabTindakanBtn.click();
            }
        });
    }

    if (typeof window.Chart === 'undefined') return;

    const chartFont = { family: "'Segoe UI', system-ui, sans-serif" };

    /* ── Carta 1: Trend Permohonan Kariah Bulanan (Bar) ── */
    const ctxTrend = document.getElementById('chartTrendMasjid');
    if (ctxTrend) {
        const monthNames = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
        const monthlyData = new Array(12).fill(0);
        @foreach(range(1, 12) as $m)
            monthlyData[{{ $m - 1 }}] = {{ ($monthlyApplications ?? collect())->get($m, 0) }};
        @endforeach

        const curMonth = new Date().getMonth();

        new window.Chart(ctxTrend, {
            type: 'bar',
            data: {
                labels: monthNames,
                datasets: [{
                    label: 'Permohonan',
                    data: monthlyData,
                    backgroundColor: monthlyData.map((_, i) => i === curMonth ? '#1e3a8a' : 'rgba(2, 132, 199, 0.30)'),
                    hoverBackgroundColor: '#1e3a8a',
                    borderColor: monthlyData.map((_, i) => i === curMonth ? '#1e3a8a' : 'rgba(2, 132, 199, 0.65)'),
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => ` Permohonan: ${ctx.parsed.y} rekod`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10.5, ...chartFont }, color: '#475569' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            stepSize: 1,
                            font: { size: 10.5, ...chartFont },
                            color: '#64748b',
                            callback: (v) => Number.isInteger(v) ? v : ''
                        }
                    }
                }
            }
        });
    }

    /* ── Carta 2: Status Sokongan (Donut) ── */
    const ctxMasjid = document.getElementById('chartStatusMasjid');
    if (ctxMasjid) {
        new window.Chart(ctxMasjid, {
            type: 'doughnut',
            data: {
                labels: ['Disokong', 'Menunggu'],
                datasets: [{
                    data: [{{ (int)($telahDisahkan ?? 0) }}, {{ (int)($menungguPengesahan ?? 0) }}],
                    backgroundColor: ['#0f766e', '#f59e0b'],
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
