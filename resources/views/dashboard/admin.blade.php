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
</style>

<div class="container-fluid py-3">

    {{-- ── 1. HERO BANNER PENTADBIR SISTEM ── --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 54px; height: 54px; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-server fa-xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 px-2 py-1 text-white fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.04em;">
                            <i class="fa-solid fa-shield-halved me-1"></i> PENTADBIR SISTEM
                        </span>
                        <span class="badge bg-white text-primary px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                            <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('d F Y') }}
                        </span>
                    </div>
                    <h4 class="fw-bold text-white mb-1">Selamat Datang, {{ Auth::user()->name }}</h4>
                    <div class="small" style="color: rgba(226, 232, 240, 0.9);">
                        Pusat kawalan pengguna, penyelenggaraan jadual rujukan, pemantauan log e-mel &amp; integriti sistem e-Surau JAWI Putrajaya.
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.rujukan.index') }}" class="btn btn-light fw-bold px-3 py-2 shadow-sm rounded-2 text-primary" style="font-size: 0.84rem;">
                    <i class="fa-solid fa-database me-1"></i> Jadual Rujukan
                </a>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-light fw-semibold px-3 py-2 rounded-2" style="font-size: 0.84rem;">
                    <i class="fa-solid fa-users-gear me-1"></i> Urus Pengguna
                </a>
            </div>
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

            {{-- C. KOMPOSISI PERANAN PENGGUNA & CARTA DONUT --}}
            <div class="admin-corp-card mb-4 overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-white">
                    <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">
                        <i class="fa-solid fa-id-card-clip text-primary me-2"></i>Komposisi Peranan Pengguna Sistem
                    </div>
                    <a href="{{ route('admin.rujukan.index', ['tab' => 'peranan']) }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                        Urus Peranan &rarr;
                    </a>
                </div>
                <div class="p-4">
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
                            <div style="width: 100%; max-width: 210px; height: 175px;">
                                <canvas id="chartRolesAdmin"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- D. JEJAK AUDIT AKTIVITI TERKINI --}}
            <div class="admin-corp-card overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-white">
                    <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">
                        <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Jejak Audit Aktiviti Terkini
                    </div>
                    <a href="{{ route('admin.audit-logs.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                        Semua Log ({{ number_format($totalAuditLogs ?? 0) }}) &rarr;
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-4" style="width: 165px;">Pengguna</th>
                                <th>Keterangan Aktiviti</th>
                                <th class="text-end pe-4" style="width: 125px;">Masa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentAuditLogs ?? [] as $log)
                                <tr>
                                    <td class="ps-4">
                                        <span class="fw-semibold text-dark">{{ $log->causer?->name ?? 'Sistem' }}</span>
                                    </td>
                                    <td class="text-secondary">
                                        <div class="text-truncate" style="max-width: 360px;" title="{{ $log->description }}">
                                            {{ $log->description }}
                                        </div>
                                    </td>
                                    <td class="text-end pe-4 text-muted font-monospace" style="font-size: 0.74rem;">
                                        {{ $log->created_at ? $log->created_at->diffForHumans() : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">Tiada rekod log aktiviti terkini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- ═══════════════════════════════════════════════════════════
             LAJUR KANAN STICKY (4 COL): MODUL PENTADBIRAN & PENGGUNA BAHARU
             ═══════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4">
            <div style="position: sticky; top: 82px;">

                {{-- MODUL PENTADBIRAN SISTEM (01-05) --}}
                <div class="admin-corp-card p-3 px-4 mb-4">
                    <div class="fw-bold text-dark small text-uppercase mb-3" style="letter-spacing: 0.03em;">
                        <i class="fa-solid fa-layer-group text-primary me-2"></i>Modul Pentadbiran Sistem
                    </div>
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

                {{-- PENGGUNA BARU DIDAFTARKAN --}}
                <div class="admin-corp-card overflow-hidden">
                    <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-white">
                        <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">
                            <i class="fa-solid fa-user-clock text-primary me-2"></i>Pengguna Terkini
                        </div>
                        <a href="{{ route('admin.users.index') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                            Semua &rarr;
                        </a>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($recentUsers ?? [] as $u)
                            <div class="list-group-item px-4 py-3 d-flex align-items-center justify-content-between gap-2">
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
        const ctxRoles = document.getElementById('chartRolesAdmin');
        if (ctxRoles) {
            const roleLabels = [];
            const roleCounts = [];
            @foreach($rolesWithCount ?? [] as $role)
                roleLabels.push(@json($role->name));
                roleCounts.push({{ (int) $role->users_count }});
            @endforeach

            new window.Chart(ctxRoles, {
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
            });
        }
    }
});
</script>
@endpush
