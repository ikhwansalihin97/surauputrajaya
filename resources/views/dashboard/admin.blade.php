@extends('layouts.app')

@section('content')
<style>
    .admin-corp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .admin-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        transition: border-color 0.2s ease, transform 0.2s ease;
    }

    .admin-kpi-card:hover {
        border-color: #93c5fd;
        transform: translateY(-2px);
    }

    .admin-module-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 0.9rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        text-decoration: none;
        color: #0f172a;
        transition: all 0.18s ease;
    }

    .admin-module-link:hover {
        border-color: #93c5fd;
        background: #f8fbff;
        color: #1e3a8a;
        transform: translateX(2px);
    }

    .admin-module-num {
        font-size: 0.72rem;
        font-weight: 700;
        color: #1e40af;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 8px;
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }

    .admin-side-tabs {
        background: #f1f5f9;
        padding: 0.3rem;
        border-radius: 0.65rem;
        gap: 0.25rem;
    }

    .admin-side-tabs .nav-link {
        color: #475569;
        font-size: 0.78rem;
        font-weight: 700;
        border-radius: 0.5rem;
        padding: 0.5rem 0.6rem;
        border: 0;
        transition: all 0.15s ease;
    }

    .admin-side-tabs .nav-link:hover:not(.active) {
        background-color: #e2e8f0;
        color: #1e293b;
    }

    .admin-side-tabs .nav-link.active {
        background-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .admin-side-tabs .nav-link.active .badge {
        background-color: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.35) !important;
    }

    .admin-side-scroll {
        max-height: 410px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .admin-main-tabs {
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.55rem 1.25rem 0;
        gap: 0.25rem;
    }

    .admin-main-tabs .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.81rem;
        padding: 0.55rem 0.9rem;
        border: 0;
        border-bottom: 2.5px solid transparent;
        border-radius: 0.45rem 0.45rem 0 0;
        background: transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .admin-main-tabs .nav-link:hover:not(.active) {
        color: #1e3a8a;
        background: rgba(30, 58, 138, 0.04);
    }

    .admin-main-tabs .nav-link.active {
        color: #1e3a8a;
        background: #ffffff;
        border-bottom-color: #1e3a8a;
        font-weight: 700;
    }
</style>

<div class="container-fluid py-3">

    {{-- ── 1. HERO BANNER PENTADBIR SISTEM ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-shield-halved me-1"></i> PORTAL PENTADBIR SISTEM
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
                </span>
                @if((($failedEmailsCount ?? 0) > 0) || (($usersWithout2fa ?? 0) > 0))
                    <span class="badge bg-warning text-dark fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-bell me-1"></i> PERHATIAN OPERASI
                    </span>
                @else
                    <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50 fw-semibold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> Sistem Sihat
                    </span>
                @endif
            </div>
            <h4 class="fw-bold text-white mb-1">Selamat Datang, {{ Auth::user()->name }}</h4>
            <div class="small text-white-50">
                Pusat kawalan pengguna, penyelenggaraan jadual rujukan, pemantauan log e-mel &amp; integriti sistem e-Surau JAWI Putrajaya.
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN PANTAS ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="small fw-semibold text-muted">
            <i class="fa-solid fa-bolt text-primary me-1.5"></i> Tindakan Pantas Pentadbir Sistem
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.rujukan.index') }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-database me-1"></i> Jadual Rujukan
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-users-gear me-1"></i> Urus Pengguna
            </a>
        </div>
    </div>

    {{-- ── 2. SUSUN ATUR 2 LAJUR EKSEKUTIF (8 + 4) ── --}}
    <div class="row g-4 align-items-start">

        {{-- ═══════════════════════════════════════════════════════════
             LAJUR KIRI (8 COL): PERHATIAN, KPI, PERANAN & JEJAK AUDIT
             ═══════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8">

            {{-- A. PERHATIAN & STATUS OPERASI SISTEM --}}
            @php
                $hasAlerts = ($failedEmailsCount ?? 0) > 0 || ($usersWithout2fa ?? 0) > 0;
            @endphp
            <div class="admin-corp-card p-3 px-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">
                        <i class="fa-solid {{ $hasAlerts ? 'fa-bell text-warning' : 'fa-circle-check text-success' }} me-2"></i>
                        Status Operasi &amp; Perhatian Pentadbir
                    </div>
                    <a href="{{ route('admin.kesihatan.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                        Kesihatan Sistem &rarr;
                    </a>
                </div>

                @if($hasAlerts)
                    <div class="d-flex flex-column gap-2">
                        @if(($failedEmailsCount ?? 0) > 0)
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 p-2 px-3 rounded-3" style="background: #fef2f2; border: 1px solid #fecaca;">
                                <div class="small" style="color: #991b1b;">
                                    <i class="fa-solid fa-envelope-circle-check me-2"></i>
                                    Terdapat <strong>{{ $failedEmailsCount }}</strong> rekod penghantaran e-mel berstatus <strong>FAILED</strong> yang perlu disemak.
                                </div>
                                <a href="{{ route('admin.email-logs.index', ['status' => 'FAILED']) }}" class="btn btn-sm btn-danger fw-semibold px-3 flex-shrink-0">
                                    Semak Log E-Mel
                                </a>
                            </div>
                        @endif

                        @if(($usersWithout2fa ?? 0) > 0)
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 p-2 px-3 rounded-3" style="background: #fffbeb; border: 1px solid #fde68a;">
                                <div class="small" style="color: #92400e;">
                                    <i class="fa-solid fa-shield-halved me-2"></i>
                                    <strong>{{ $usersWithout2fa }}</strong> akaun pengguna aktif masih belum mengaktifkan Google Authenticator (2FA).
                                </div>
                                <a href="{{ route('admin.users.index', ['status' => 'active', 'two_fa' => 'disabled']) }}" class="btn btn-sm btn-outline-warning text-dark fw-semibold px-3 flex-shrink-0">
                                    Lihat Senarai
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="p-2 px-3 rounded-3 small d-flex align-items-center gap-2" style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534;">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Semua perkhidmatan beroperasi normal. Tiada e-mel gagal dan semua akaun aktif mematuhi 2FA.</span>
                    </div>
                @endif
            </div>

            {{-- B. 4 KAD KPI EKSEKUTIF BERSIH --}}
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="admin-kpi-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted fw-semibold text-uppercase" style="font-size: 0.7rem;">Pengguna</span>
                            <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #eff6ff; color: #1e40af;">
                                <i class="fa-solid fa-users fa-sm"></i>
                            </span>
                        </div>
                        <div class="h4 fw-bold text-dark font-monospace mb-1">{{ $totalUsers ?? 0 }}</div>
                        <div class="small text-muted" style="font-size: 0.74rem;">
                            <span class="text-success fw-semibold">{{ $activeUsers ?? 0 }} Aktif</span> · {{ $inactiveUsers ?? 0 }} Nyahaktif
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="admin-kpi-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted fw-semibold text-uppercase" style="font-size: 0.7rem;">Surau &amp; Kariah</span>
                            <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #f0f9ff; color: #0284c7;">
                                <i class="fa-solid fa-mosque fa-sm"></i>
                            </span>
                        </div>
                        <div class="h4 fw-bold text-dark font-monospace mb-1">{{ $totalSurau ?? 0 }}</div>
                        <div class="small text-muted" style="font-size: 0.74rem;">
                            {{ $totalMasjids ?? 0 }} Masjid · {{ $totalApplications ?? 0 }} Permohonan
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="admin-kpi-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted fw-semibold text-uppercase" style="font-size: 0.7rem;">Pematuhan 2FA</span>
                            <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #f0fdf4; color: #16a34a;">
                                <i class="fa-solid fa-shield-halved fa-sm"></i>
                            </span>
                        </div>
                        <div class="h4 fw-bold text-success font-monospace mb-1">{{ $usersWith2fa ?? 0 }}</div>
                        <div class="small text-muted" style="font-size: 0.74rem;">
                            {{ $usersWithTandatangan ?? 0 }} Bertandatangan Digital
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="admin-kpi-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted fw-semibold text-uppercase" style="font-size: 0.7rem;">Data Rujukan</span>
                            <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;">
                                <i class="fa-solid fa-database fa-sm"></i>
                            </span>
                        </div>
                        <div class="h4 fw-bold text-dark font-monospace mb-1">{{ ($totalMasjids ?? 0) + ($totalAgencies ?? 0) + ($totalDepartments ?? 0) }}</div>
                        <div class="small text-muted" style="font-size: 0.74rem;">
                            {{ $totalAgencies ?? 0 }} Agensi · {{ $totalDepartments ?? 0 }} Bahagian
                        </div>
                    </div>
                </div>
            </div>

            {{-- C. STATISTIK & ANALITIK SISTEM (4 TAB BERSEPADU) --}}
            @php
                $kadarBerjayaEmel = ($totalEmailsYear ?? 0) > 0
                    ? round((($sentEmailsYear ?? 0) / $totalEmailsYear) * 100, 1)
                    : 100;
                $kadar2faAktif = ($activeUsers ?? 0) > 0
                    ? round((($usersWith2fa ?? 0) / $activeUsers) * 100, 1)
                    : 0;
            @endphp
            <div class="admin-corp-card overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white">
                    <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">
                        <i class="fa-solid fa-chart-column text-primary me-2"></i>Statistik &amp; Analitik Sistem ({{ $tahunSemasa ?? date('Y') }})
                    </div>
                    <a href="{{ route('laporan.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                        Pusat Laporan &rarr;
                    </a>
                </div>

                <ul class="nav nav-tabs admin-main-tabs flex-nowrap overflow-auto" id="tabStatistikAdmin" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active d-inline-flex align-items-center gap-1.5"
                                id="stat-peranan-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#stat-peranan"
                                type="button"
                                role="tab"
                                aria-controls="stat-peranan"
                                aria-selected="true">
                            <i class="fa-solid fa-id-card-clip"></i>
                            <span>Komposisi Peranan</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-inline-flex align-items-center gap-1.5"
                                id="stat-emel-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#stat-emel"
                                type="button"
                                role="tab"
                                aria-controls="stat-emel"
                                aria-selected="false">
                            <i class="fa-solid fa-envelope-open-text"></i>
                            <span>Penghantaran E-Mel</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-inline-flex align-items-center gap-1.5"
                                id="stat-2fa-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#stat-2fa"
                                type="button"
                                role="tab"
                                aria-controls="stat-2fa"
                                aria-selected="false">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Pematuhan 2FA</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-inline-flex align-items-center gap-1.5"
                                id="stat-permohonan-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#stat-permohonan"
                                type="button"
                                role="tab"
                                aria-controls="stat-permohonan"
                                aria-selected="false">
                            <i class="fa-solid fa-chart-line"></i>
                            <span>Trend Permohonan</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content p-4" id="tabStatistikAdminContent">
                    {{-- TAB 1: KOMPOSISI PERANAN PENGGUNA & CARTA DONUT --}}
                    <div class="tab-pane fade show active" id="stat-peranan" role="tabpanel" aria-labelledby="stat-peranan-btn">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex flex-wrap gap-2 small">
                                <span class="badge bg-light text-dark border px-2.5 py-1.5 font-monospace">
                                    Jumlah Pengguna: <strong>{{ number_format($totalUsers ?? 0) }}</strong>
                                </span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 font-monospace">
                                    Peranan Sistem: <strong>{{ count($rolesWithCount ?? []) }}</strong>
                                </span>
                            </div>
                            <a href="{{ route('admin.rujukan.index', ['tab' => 'peranan']) }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                                Urus Peranan &rarr;
                            </a>
                        </div>
                        <div class="row g-4 align-items-center">
                            <div class="col-md-7">
                                <div class="row g-2">
                                    @forelse($rolesWithCount ?? [] as $roleItem)
                                        @php
                                            $rolePct = ($totalUsers > 0) ? round(($roleItem->users_count / $totalUsers) * 100) : 0;
                                        @endphp
                                        <div class="col-6">
                                            <div class="p-2 px-3 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                                <div class="overflow-hidden pe-2">
                                                    <div class="fw-semibold text-dark small text-truncate" title="{{ $roleItem->name }}">{{ $roleItem->name }}</div>
                                                    <div class="text-muted" style="font-size: 0.7rem;">{{ $rolePct }}% pengguna</div>
                                                </div>
                                                <span class="fw-bold font-monospace text-primary fs-6">{{ $roleItem->users_count }}</span>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-12 text-muted small">Tiada rekod peranan.</div>
                                    @endforelse
                                </div>
                            </div>
                            <div class="col-md-5 d-flex flex-column align-items-center justify-content-center">
                                <div style="width: 100%; max-width: 220px; height: 210px;">
                                    <canvas id="chartRolesAdmin"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: GRAF PENGHANTARAN E-MEL BULANAN --}}
                    <div class="tab-pane fade" id="stat-emel" role="tabpanel" aria-labelledby="stat-emel-btn">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex flex-wrap gap-2 small">
                                <span class="badge bg-light text-dark border px-2.5 py-1.5 font-monospace">
                                    Jumlah: <strong>{{ number_format($totalEmailsYear ?? 0) }}</strong>
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 font-monospace">
                                    Berjaya: <strong>{{ number_format($sentEmailsYear ?? 0) }}</strong> ({{ $kadarBerjayaEmel }}%)
                                </span>
                                <span class="badge {{ ($failedEmailsYear ?? 0) > 0 ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-light text-muted' }} border px-2.5 py-1.5 font-monospace">
                                    Gagal: <strong>{{ number_format($failedEmailsYear ?? 0) }}</strong>
                                </span>
                            </div>
                            <a href="{{ route('admin.email-logs.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                                Lihat Log E-Mel &rarr;
                            </a>
                        </div>
                        <div style="height: 240px;">
                            <canvas id="chartEmailMonthlyAdmin"></canvas>
                        </div>
                    </div>

                    {{-- TAB 3: GRAF PEMATUHAN 2FA MENGIKUT PERANAN --}}
                    <div class="tab-pane fade" id="stat-2fa" role="tabpanel" aria-labelledby="stat-2fa-btn">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex flex-wrap gap-2 small">
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 font-monospace">
                                    2FA Aktif: <strong>{{ number_format($usersWith2fa ?? 0) }}</strong> ({{ $kadar2faAktif }}%)
                                </span>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1.5 font-monospace">
                                    Belum Aktif 2FA: <strong>{{ number_format($usersWithout2fa ?? 0) }}</strong>
                                </span>
                            </div>
                            <a href="{{ route('admin.users.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                                Urus Pengguna &rarr;
                            </a>
                        </div>
                        <div style="height: 240px;">
                            <canvas id="chart2faByRoleAdmin"></canvas>
                        </div>
                    </div>

                    {{-- TAB 4: GRAF TREND PERMOHONAN PENDAFTARAN SURAU BULANAN --}}
                    <div class="tab-pane fade" id="stat-permohonan" role="tabpanel" aria-labelledby="stat-permohonan-btn">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex flex-wrap gap-2 small">
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1.5 font-monospace">
                                    Menunggu: <strong>{{ $applicationStatusCounts['pending'] ?? 0 }}</strong>
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 font-monospace">
                                    Diluluskan: <strong>{{ $applicationStatusCounts['approved'] ?? 0 }}</strong>
                                </span>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1.5 font-monospace">
                                    Ditolak: <strong>{{ $applicationStatusCounts['rejected'] ?? 0 }}</strong>
                                </span>
                            </div>
                            <a href="{{ route('admin.permohonan.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                                Senarai Permohonan &rarr;
                            </a>
                        </div>
                        <div style="height: 240px;">
                            <canvas id="chartApplicationsMonthlyAdmin"></canvas>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- ═══════════════════════════════════════════════════════════
             LAJUR KANAN STICKY (4 COL): PANEL BERTAB (MODUL & PENGGUNA)
             ═══════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4">
            <div style="position: sticky; top: 82px;">
                <div class="admin-corp-card overflow-hidden">
                    <div class="p-2.5 border-bottom bg-white">
                        <ul class="nav nav-pills nav-fill admin-side-tabs" id="tabPanelKananAdmin" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-admin-modul-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-admin-modul"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-admin-modul"
                                        aria-selected="true">
                                    <i class="fa-solid fa-layer-group"></i>
                                    <span>Modul Sistem</span>
                                    @if(($failedEmailsCount ?? 0) > 0)
                                        <span class="badge rounded-pill bg-danger text-white" style="font-size: 0.65rem;">{{ $failedEmailsCount }}</span>
                                    @endif
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-admin-pengguna-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-admin-pengguna"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-admin-pengguna"
                                        aria-selected="false">
                                    <i class="fa-solid fa-user-clock"></i>
                                    <span>Pengguna Terkini</span>
                                    <span class="badge rounded-pill bg-light text-secondary border" style="font-size: 0.65rem;">{{ count($recentUsers ?? []) }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="tabPanelKananAdminContent">
                        {{-- TAB KANAN 1: MODUL PENTADBIRAN SISTEM (01-05) --}}
                        <div class="tab-pane fade show active p-3" id="side-admin-modul" role="tabpanel" aria-labelledby="side-admin-modul-btn">
                            <div class="d-flex flex-column gap-2">
                                <a href="{{ route('admin.users.index') }}" class="admin-module-link">
                                    <span class="admin-module-num">01</span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-bold small">Pengurusan Pengguna</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.74rem;">Akaun, peranan, status &amp; reset 2FA</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right fa-xs text-muted"></i>
                                </a>

                                <a href="{{ route('admin.rujukan.index') }}" class="admin-module-link">
                                    <span class="admin-module-num">02</span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-bold small">Jadual Rujukan (Lookup)</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.74rem;">Masjid, Agensi, Bahagian &amp; Peranan</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right fa-xs text-muted"></i>
                                </a>

                                <a href="{{ route('admin.email-logs.index') }}" class="admin-module-link">
                                    <span class="admin-module-num">03</span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-bold small d-flex align-items-center gap-2">
                                            <span>Log Penghantaran E-Mel</span>
                                            @if(($failedEmailsCount ?? 0) > 0)
                                                <span class="badge bg-danger rounded-pill" style="font-size: 0.65rem;">{{ $failedEmailsCount }}</span>
                                            @endif
                                        </div>
                                        <div class="text-muted text-truncate" style="font-size: 0.74rem;">Semak status &amp; ralat e-mel SMTP</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right fa-xs text-muted"></i>
                                </a>

                                <a href="{{ route('admin.tetapan.index') }}" class="admin-module-link">
                                    <span class="admin-module-num">04</span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-bold small">Tetapan Portal &amp; Hubungan</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.74rem;">Alamat rasmi, telefon &amp; pengumuman</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right fa-xs text-muted"></i>
                                </a>

                                <a href="{{ route('admin.kesihatan.index') }}" class="admin-module-link">
                                    <span class="admin-module-num">05</span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-bold small">Kesihatan &amp; Cache Sistem</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.74rem;">Status DB, pelayan &amp; bersihkan cache</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right fa-xs text-muted"></i>
                                </a>
                            </div>
                        </div>

                        {{-- TAB KANAN 2: PENGGUNA BARU DIDAFTARKAN --}}
                        <div class="tab-pane fade" id="side-admin-pengguna" role="tabpanel" aria-labelledby="side-admin-pengguna-btn">
                            <div class="list-group list-group-flush admin-side-scroll">
                                @forelse($recentUsers ?? [] as $u)
                                    <div class="list-group-item px-3 py-2.5 d-flex align-items-center justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                                 style="width: 32px; height: 32px; font-size: 0.78rem;">
                                                {{ strtoupper(substr($u->name, 0, 1)) }}
                                            </div>
                                            <div class="overflow-hidden">
                                                <div class="fw-semibold text-dark small text-truncate">{{ $u->name }}</div>
                                                <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $u->email }}</div>
                                            </div>
                                        </div>
                                        <span class="badge flex-shrink-0 {{ $u->is_active ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-secondary bg-opacity-10 text-secondary border' }}" style="font-size: 0.68rem;">
                                            {{ $u->is_active ? 'Aktif' : 'Nyahaktif' }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-muted small">Tiada rekod pengguna terkini.</div>
                                @endforelse
                            </div>
                            <div class="px-3 py-2.5 border-top bg-light text-center">
                                <a href="{{ route('admin.users.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                                    Lihat Semua Pengguna &rarr;
                                </a>
                            </div>
                        </div>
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
    if (typeof window.Chart !== 'undefined') {
        const bulanLabels = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
        const adminCharts = [];

        const ctxRoles = document.getElementById('chartRolesAdmin');
        if (ctxRoles) {
            const roleLabels = [];
            const roleCounts = [];
            @foreach($rolesWithCount ?? [] as $role)
                roleLabels.push(@json($role->name));
                roleCounts.push({{ (int) $role->users_count }});
            @endforeach

            adminCharts.push(new window.Chart(ctxRoles, {
                type: 'doughnut',
                data: {
                    labels: roleLabels,
                    datasets: [{
                        data: roleCounts,
                        backgroundColor: ['#1e3a8a', '#0284c7', '#0ea5e9', '#14b8a6', '#d97706', '#6366f1', '#64748b'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    cutout: '66%'
                }
            }));
        }

        // 1. Carta Penghantaran E-Mel Bulanan (Berjaya vs Gagal)
        const ctxEmail = document.getElementById('chartEmailMonthlyAdmin');
        if (ctxEmail) {
            adminCharts.push(new window.Chart(ctxEmail, {
                type: 'bar',
                data: {
                    labels: bulanLabels,
                    datasets: [
                        {
                            label: 'Berjaya (SENT)',
                            data: @json($emailMonthlySent ?? array_fill(0, 12, 0)),
                            backgroundColor: '#1e3a8a',
                            borderRadius: 5,
                            maxBarThickness: 22
                        },
                        {
                            label: 'Gagal (FAILED)',
                            data: @json($emailMonthlyFailed ?? array_fill(0, 12, 0)),
                            backgroundColor: '#dc2626',
                            borderRadius: 5,
                            maxBarThickness: 22
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }
                    }
                }
            }));
        }

        // 2. Carta Pematuhan 2FA Mengikut Peranan (Pengguna Aktif)
        const ctx2fa = document.getElementById('chart2faByRoleAdmin');
        if (ctx2fa) {
            adminCharts.push(new window.Chart(ctx2fa, {
                type: 'bar',
                data: {
                    labels: @json(($roleSecurityStats ?? collect())->pluck('name')->values()),
                    datasets: [
                        {
                            label: '2FA Aktif',
                            data: @json(($roleSecurityStats ?? collect())->pluck('active_with_2fa_count')->map(fn ($v) => (int) $v)->values()),
                            backgroundColor: '#16a34a',
                            borderRadius: 4,
                            maxBarThickness: 26
                        },
                        {
                            label: 'Belum Aktif 2FA',
                            data: @json(($roleSecurityStats ?? collect())->pluck('active_without_2fa_count')->map(fn ($v) => (int) $v)->values()),
                            backgroundColor: '#f59e0b',
                            borderRadius: 4,
                            maxBarThickness: 26
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { font: { size: 10.5 } } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }
                    }
                }
            }));
        }

        // 3. Carta Trend Permohonan Pendaftaran Surau Bulanan
        const ctxApps = document.getElementById('chartApplicationsMonthlyAdmin');
        if (ctxApps) {
            adminCharts.push(new window.Chart(ctxApps, {
                type: 'line',
                data: {
                    labels: bulanLabels,
                    datasets: [{
                        label: 'Permohonan Diterima',
                        data: @json($monthlyApplicationsSeries ?? array_fill(0, 12, 0)),
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(2, 132, 199, 0.14)',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#1e3a8a',
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.32
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }
                    }
                }
            }));
        }

        // Pastikan carta laras semula saiz apabila pengguna menukar tab
        document.querySelectorAll('#tabStatistikAdmin button[data-bs-toggle="tab"]').forEach((tabBtn) => {
            tabBtn.addEventListener('shown.bs.tab', () => {
                adminCharts.forEach((c) => c.resize());
            });
        });
    }
});
</script>
@endpush
