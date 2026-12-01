@extends('layouts.app')

@section('content')
<div class="container py-4">

    {{-- ── 1. HERO BANNER PENTADBIR SISTEM ── --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 56px; height: 56px; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.28);">
                    <i class="fa-solid fa-server fa-2xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 px-2.5 py-1 text-white fw-semibold" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-shield-halved me-1"></i> PANEL PUSAT KAWALAN PENTADBIR SISTEM
                        </span>
                        <span class="badge bg-white text-primary px-2.5 py-1 fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
                        </span>
                        <span class="badge bg-success text-white px-2.5 py-1 fw-semibold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-circle-check me-1"></i> Status: Operasi Normal
                        </span>
                    </div>
                    <h4 class="fw-bold text-white mb-1">Selamat Datang, {{ Auth::user()->name }}</h4>
                    <div class="small text-white-50" style="font-size: 0.85rem;">
                        Pusat pemantauan integriti pengguna, keselamatan akses, rekod institusi surau &amp; jejak audit sistem e-Surau JAWI.
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.users.index') }}" class="btn btn-light fw-bold px-3 py-2 shadow-sm rounded-2 text-primary">
                    <i class="fa-solid fa-users-gear me-1.5"></i> Urus Pengguna ({{ $totalUsers ?? 0 }})
                </a>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-light fw-semibold px-3 py-2 shadow-sm rounded-2">
                    <i class="fa-solid fa-shield-cat me-1.5"></i> Jejak Audit
                </a>
            </div>
        </div>
    </div>

    {{-- ── 2. METRIK KPI UTAMA SISTEM (4 KAD EKSEKUTIF) ── --}}
    <div class="row g-3 mb-4">
        {{-- Kad 1: Pengguna Sistem --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white" style="border-left: 4px solid #1e40af !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Pengguna Berdaftar</span>
                            <h4 class="fw-bold text-dark mb-0 font-monospace mt-1">{{ $totalUsers ?? 0 }}</h4>
                        </div>
                        <div class="rounded-3 p-2 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-users fa-lg"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between small pt-1 border-top">
                        <span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>{{ $activeUsers ?? 0 }} Aktif</span>
                        <span class="text-muted">{{ $inactiveUsers ?? 0 }} Dinyahaktif</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kad 2: Surau & Institusi --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white" style="border-left: 4px solid #0284c7 !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Surau Berdaftar</span>
                            <h4 class="fw-bold text-dark mb-0 font-monospace mt-1">{{ $totalSurau ?? 0 }}</h4>
                        </div>
                        <div class="rounded-3 p-2 bg-info bg-opacity-10 text-info">
                            <i class="fa-solid fa-kaaba fa-lg"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between small pt-1 border-top">
                        <span class="text-secondary"><i class="fa-solid fa-mosque me-1"></i>{{ $totalMasjids ?? 0 }} Masjid / Kariah</span>
                        <span class="badge bg-light text-dark border">{{ $totalApplications ?? 0 }} Permohonan</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kad 3: Keselamatan & Perlindungan 2FA --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Pematuhan Keselamatan</span>
                            <h4 class="fw-bold text-success mb-0 font-monospace mt-1">{{ $usersWith2fa ?? 0 }}</h4>
                        </div>
                        <div class="rounded-3 p-2 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-shield-halved fa-lg"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between small pt-1 border-top">
                        <span class="text-muted">Akaun Ber-2FA</span>
                        <span class="text-primary fw-semibold"><i class="fa-solid fa-signature me-1"></i>{{ $usersWithTandatangan ?? 0 }} Bertandatangan</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kad 4: Jejak Audit Log Keselamatan --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white" style="border-left: 4px solid #d97706 !important;">
                <div class="card-body p-3.5">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Aktiviti Jejak Audit</span>
                            <h4 class="fw-bold text-warning-emphasis mb-0 font-monospace mt-1">{{ $totalAuditLogs ?? 0 }}</h4>
                        </div>
                        <div class="rounded-3 p-2 bg-warning bg-opacity-10 text-warning-emphasis">
                            <i class="fa-solid fa-clock-rotate-left fa-lg"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between small pt-1 border-top">
                        <span class="text-muted">Aktiviti Direkodkan</span>
                        <a href="{{ route('admin.audit-logs.index') }}" class="text-decoration-none fw-semibold small">Semak Log &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 3. SEKSYEN PINTAS TINDAKAN SISTEM (QUICK ACCESS CARDS) ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3 px-4">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <div class="fw-bold text-dark small text-uppercase letter-spacing-1">
                    <i class="fa-solid fa-bolt text-warning me-1.5"></i> Tindakan Pantas Pentadbir Sistem
                </div>
                <small class="text-muted">Pintasan modul pengurusan utama</small>
            </div>
            <div class="row g-2">
                <div class="col-6 col-md-3">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light border w-100 p-2.5 text-start rounded-3 d-flex align-items-center gap-2.5 text-decoration-none hover-lift">
                        <div class="rounded-2 p-2 bg-primary bg-opacity-10 text-primary flex-shrink-0">
                            <i class="fa-solid fa-user-plus"></i>
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13px;">Daftar &amp; Urus User</div>
                            <small class="text-muted" style="font-size: 11px;">Semak peranan akaun</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('admin.permohonan.index') }}" class="btn btn-light border w-100 p-2.5 text-start rounded-3 d-flex align-items-center gap-2.5 text-decoration-none hover-lift">
                        <div class="rounded-2 p-2 bg-info bg-opacity-10 text-info flex-shrink-0">
                            <i class="fa-solid fa-file-circle-check"></i>
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13px;">Semakan Permohonan</div>
                            <small class="text-muted" style="font-size: 11px;">{{ $applicationStatusCounts['pending'] ?? 0 }} permohonan baharu</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-light border w-100 p-2.5 text-start rounded-3 d-flex align-items-center gap-2.5 text-decoration-none hover-lift">
                        <div class="rounded-2 p-2 bg-warning bg-opacity-10 text-warning-emphasis flex-shrink-0">
                            <i class="fa-solid fa-shield-cat"></i>
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13px;">Log Audit Trail</div>
                            <small class="text-muted" style="font-size: 11px;">Pantau keselamatan</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('profile.edit') }}#tandatangan" class="btn btn-light border w-100 p-2.5 text-start rounded-3 d-flex align-items-center gap-2.5 text-decoration-none hover-lift">
                        <div class="rounded-2 p-2 bg-success bg-opacity-10 text-success flex-shrink-0">
                            <i class="fa-solid fa-signature"></i>
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13px;">Spesimen Tandatangan</div>
                            <small class="text-muted" style="font-size: 11px;">Tetapan profil digital</small>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 4. PERANAN PENGGUNA & CARTA KOMPOSISI ── --}}
    <div class="row g-3 mb-4">
        {{-- Senarai Agihan Peranan Pengguna --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.9rem; color:#0f172a;">
                        <i class="fa-solid fa-id-card-clip text-primary"></i>
                        <span>Komposisi &amp; Agihan Peranan Pengguna Sistem</span>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light border fw-semibold text-primary px-2.5 py-1" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Urus Pengguna
                    </a>
                </div>
                <div class="card-body p-3 px-4">
                    <div class="row g-2.5">
                        @forelse($rolesWithCount ?? [] as $roleItem)
                            @php
                                [$roleColor, $roleBg, $roleBorder, $roleIcon] = match($roleItem->slug) {
                                    'admin'  => ['#1e40af', '#eff6ff', '#bfdbfe', 'fa-user-shield'],
                                    'jawi'   => ['#0284c7', '#f0f9ff', '#bae6fd', 'fa-building-columns'],
                                    'masjid' => ['#0ea5e9', '#f0f9ff', '#bae6fd', 'fa-mosque'],
                                    'surau'  => ['#d97706', '#fffbeb', '#fde68a', 'fa-kaaba'],
                                    default  => ['#64748b', '#f8fafc', '#e2e8f0', 'fa-user'],
                                };
                                $rolePct = ($totalUsers > 0) ? round(($roleItem->users_count / $totalUsers) * 100) : 0;
                            @endphp
                            <div class="col-md-6 col-xl-4">
                                <div class="card border rounded-3 p-3 h-100 bg-light shadow-none" style="border-left: 3px solid {{ $roleColor }} !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                             style="width:34px;height:34px;background-color:{{ $roleBg }};border:1px solid {{ $roleBorder }};">
                                            <i class="fa-solid {{ $roleIcon }}" style="color:{{ $roleColor }};font-size:0.9rem;"></i>
                                        </div>
                                        <span class="badge rounded-pill fw-bold" style="background-color: {{ $roleBg }}; color: {{ $roleColor }}; font-size: 0.68rem; border: 1px solid {{ $roleBorder }};">
                                            {{ $rolePct }}%
                                        </span>
                                    </div>
                                    <div class="fw-bold font-monospace text-dark" style="font-size: 1.35rem; line-height: 1.1;">
                                        {{ $roleItem->users_count }}
                                    </div>
                                    <div class="text-truncate fw-semibold text-secondary mt-1 small" title="{{ $roleItem->name }}">
                                        {{ $roleItem->name }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-center py-4 text-muted small">
                                Tiada maklumat peranan ditemui.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Carta Donut Komposisi Pengguna --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.9rem; color:#0f172a;">
                        <i class="fa-solid fa-chart-pie text-info"></i>
                        <span>Carta Komposisi</span>
                    </div>
                    <span class="badge bg-light text-secondary border font-monospace" style="font-size:0.68rem;">Donut</span>
                </div>
                <div class="card-body p-3 d-flex flex-column justify-content-center align-items-center" style="min-height: 240px;">
                    <div style="width: 100%; max-width: 240px; height: 180px;">
                        <canvas id="chartRolesAdmin"></canvas>
                    </div>
                    <div class="text-center text-muted small mt-2">
                        <span class="fw-bold text-dark font-monospace">{{ $totalUsers ?? 0 }}</span> Jumlah Keseluruhan Akaun
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 5. DUA JADUAL UTAMA: LOG AUDIT KESELAMATAN & PENGGUNA TERKINI ── --}}
    <div class="row g-3 mb-4">
        {{-- Log Audit Keselamatan Terkini --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.9rem; color:#0f172a;">
                        <i class="fa-solid fa-shield-halved text-warning-emphasis"></i>
                        <span>Jejak Audit Aktiviti Terkini</span>
                    </div>
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-warning text-dark px-2.5 py-1 fw-semibold" style="font-size: 0.75rem;">
                        Log Penuh <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="ps-4" style="width: 150px;">Pelaku / Pengguna</th>
                                    <th>Keterangan Aktiviti</th>
                                    <th class="text-end pe-4" style="width: 130px;">Masa</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentAuditLogs ?? [] as $log)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-warning bg-opacity-15 text-warning-emphasis d-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 11px;">
                                                    {{ substr($log->causer?->name ?? 'S', 0, 1) }}
                                                </div>
                                                <span class="fw-semibold text-dark text-truncate" style="max-width: 110px;">{{ $log->causer?->name ?? 'Sistem' }}</span>
                                            </div>
                                        </td>
                                        <td class="text-secondary">
                                            <div class="text-truncate" style="max-width: 320px;" title="{{ $log->description }}">
                                                {{ $log->description }}
                                            </div>
                                        </td>
                                        <td class="text-end pe-4 text-muted font-monospace small">
                                            {{ $log->created_at ? $log->created_at->diffForHumans() : '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">
                                            <i class="fa-solid fa-circle-check text-success fa-2x mb-2 d-block"></i>
                                            Tiada rekod log aktiviti terkini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Pengguna Baru Didaftarkan --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.9rem; color:#0f172a;">
                        <i class="fa-solid fa-user-clock text-primary"></i>
                        <span>Pengguna Baru Didaftarkan</span>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary px-2.5 py-1 fw-semibold" style="font-size: 0.75rem;">
                        Semua Pengguna <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse($recentUsers ?? [] as $u)
                            <div class="list-group-item p-3 px-4 d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 34px; height: 34px; font-size: 13px;">
                                        {{ substr($u->name, 0, 1) }}
                                    </div>
                                    <div class="overflow-hidden">
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 13px;">{{ $u->name }}</div>
                                        <div class="text-muted small text-truncate" style="font-size: 11px;">{{ $u->email }}</div>
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="badge {{ $u->is_active ? 'bg-success bg-opacity-10 text-success border border-success-subtle' : 'bg-secondary' }}" style="font-size: 10.5px;">
                                        {{ $u->is_active ? 'Aktif' : 'Nyahaktif' }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                Tiada rekod pendaftaran pengguna terkini.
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
    if (typeof window.Chart !== 'undefined') {
        const ctxRoles = document.getElementById('chartRolesAdmin');
        if (ctxRoles) {
            const roleLabels = [];
            const roleCounts = [];
            @foreach($rolesWithCount ?? [] as $role)
                roleLabels.push('{{ addslashes($role->name) }}');
                roleCounts.push({{ (int)$role->users_count }});
            @endforeach

            new window.Chart(ctxRoles, {
                type: 'doughnut',
                data: {
                    labels: roleLabels,
                    datasets: [{
                        data: roleCounts,
                        backgroundColor: ['#1e40af', '#0284c7', '#0ea5e9', '#3b82f6', '#d97706', '#64748b'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                padding: 8,
                                font: { size: 11, family: "'Segoe UI', sans-serif" }
                            }
                        }
                    },
                    cutout: '65%'
                }
            });
        }
    }
});
</script>
@endpush
