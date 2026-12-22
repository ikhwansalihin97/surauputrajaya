@extends('layouts.app')

@push('styles')
<style>
    .usr-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
    }

    .usr-kpi-card {
        display: block;
        text-decoration: none;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        padding: 1rem 1.15rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        transition: all 0.16s ease;
        height: 100%;
    }

    .usr-kpi-card:hover {
        border-color: #93c5fd;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(30, 58, 138, 0.08);
    }

    .usr-kpi-card.is-filtered {
        border-color: #1d4ed8;
        background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
        box-shadow: 0 4px 12px rgba(29, 78, 216, 0.12);
    }

    .usr-avatar {
        width: 40px;
        height: 40px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.82rem;
        letter-spacing: 0.02em;
        flex-shrink: 0;
    }

    .usr-table thead th {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        color: #475569;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding-top: 0.8rem;
        padding-bottom: 0.8rem;
        white-space: nowrap;
    }

    .usr-table tbody td {
        padding-top: 0.8rem;
        padding-bottom: 0.8rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .usr-table tbody tr:last-child td {
        border-bottom: none;
    }

    .usr-action-btn {
        width: 31px;
        height: 31px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.5rem;
    }
</style>
@endpush

@section('content')
@php
    $adaPenapis = request()->filled('search')
        || request()->filled('role_id')
        || request()->filled('status')
        || request()->filled('two_fa')
        || request()->filled('activation');

    $inisial = function (?string $nama): string {
        $bahagian = collect(preg_split('/\s+/', trim((string) $nama)))->filter()->values();
        if ($bahagian->isEmpty()) return 'PG';
        $p1 = mb_substr($bahagian->first(), 0, 1);
        $p2 = $bahagian->count() > 1 ? mb_substr($bahagian->get(1), 0, 1) : mb_substr($bahagian->first(), 1, 1);
        return mb_strtoupper($p1 . $p2);
    };

    $gayaRole = function (?string $slug): array {
        return match (strtolower((string) $slug)) {
            'admin', 'jawi' => ['bg' => '#dbeafe', 'fg' => '#1e3a8a', 'bd' => '#93c5fd'],
            'masjid'        => ['bg' => '#dcfce7', 'fg' => '#166534', 'bd' => '#86efac'],
            'surau'         => ['bg' => '#e0f2fe', 'fg' => '#0369a1', 'bd' => '#7dd3fc'],
            'pengerusi'     => ['bg' => '#e0e7ff', 'fg' => '#3730a3', 'bd' => '#a5b4fc'],
            'bendahari'     => ['bg' => '#fef3c7', 'fg' => '#92400e', 'bd' => '#fcd34d'],
            'pemeriksa'     => ['bg' => '#f3e8ff', 'fg' => '#6b21a8', 'bd' => '#d8b4fe'],
            default         => ['bg' => '#f1f5f9', 'fg' => '#334155', 'bd' => '#cbd5e1'],
        };
    };
@endphp

<div class="container-fluid py-3 px-3 px-md-4">

    {{-- ── 1. HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-shield-halved me-1"></i> PENTADBIR SISTEM
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-users-gear me-1"></i> {{ number_format($stats['total']) }} PENGGUNA
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">Pengurusan Pengguna &amp; Peranan</h4>
            <div class="small text-white-50">
                Mengurus pendaftaran akaun pegawai, penetapan peranan sistem, keselamatan 2FA, dan status keaktifan akaun.
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
            <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button"
                    class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm btn-add-user"
                    data-bs-toggle="modal"
                    data-bs-target="#modalUser">
                <i class="fa-solid fa-user-plus me-1"></i> Daftar Pengguna Baharu
            </button>
        </div>
    </div>

    {{-- ── NOTIFIKASI ── --}}
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2. KAD KPI RINGKASAN (BOLEH DIKLIK SEBAGAI PENAPIS PANTAS) ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.users.index') }}" class="usr-kpi-card {{ !$adaPenapis ? 'is-filtered' : '' }}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem; letter-spacing:0.04em;">Jumlah Pengguna</div>
                        <div class="fs-3 fw-bold text-dark lh-1 mt-1">{{ number_format($stats['total']) }}</div>
                        <div class="text-muted mt-1" style="font-size:0.74rem;">Semua akaun berdaftar</div>
                    </div>
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#eff6ff;color:#1e40af;">
                        <i class="fa-solid fa-users fa-lg"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.users.index', ['status' => 'active']) }}" class="usr-kpi-card {{ request('status') === 'active' && !request()->filled('activation') ? 'is-filtered' : '' }}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem; letter-spacing:0.04em;">Akaun Aktif</div>
                        <div class="fs-3 fw-bold text-success lh-1 mt-1">{{ number_format($stats['active']) }}</div>
                        <div class="text-muted mt-1" style="font-size:0.74rem;">2FA aktif: <strong>{{ number_format($stats['two_fa']) }}</strong></div>
                    </div>
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#f0fdf4;color:#15803d;">
                        <i class="fa-solid fa-user-check fa-lg"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.users.index', ['activation' => 'pending']) }}" class="usr-kpi-card {{ request('activation') === 'pending' ? 'is-filtered' : '' }}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem; letter-spacing:0.04em;">Belum Diaktifkan</div>
                        <div class="fs-3 fw-bold text-warning-emphasis lh-1 mt-1">{{ number_format($stats['belum_aktif']) }}</div>
                        <div class="text-muted mt-1" style="font-size:0.74rem;">Menunggu set kata laluan</div>
                    </div>
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#fffbeb;color:#d97706;">
                        <i class="fa-solid fa-envelope-open-text fa-lg"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.users.index', ['status' => 'inactive']) }}" class="usr-kpi-card {{ request('status') === 'inactive' ? 'is-filtered' : '' }}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem; letter-spacing:0.04em;">Akaun Nyahaktif</div>
                        <div class="fs-3 fw-bold text-danger lh-1 mt-1">{{ number_format($stats['inactive']) }}</div>
                        <div class="text-muted mt-1" style="font-size:0.74rem;">Akses digantung / ditarik</div>
                    </div>
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#fef2f2;color:#dc2626;">
                        <i class="fa-solid fa-user-slash fa-lg"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- ── 3. BAR CARIAN & PENAPIS KORPORAT ── --}}
    <div class="usr-corp-card p-3 p-md-4 mb-4">
        <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2.5 align-items-end">
            @if(request()->filled('activation'))
                <input type="hidden" name="activation" value="{{ request('activation') }}">
            @endif
            <div class="col-lg-4 col-md-6">
                <label class="form-label small fw-bold text-secondary mb-1">Carian Pengguna</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text"
                           name="search"
                           class="form-control border-start-0"
                           placeholder="Nama, No. K/P, e-mel, jawatan atau telefon..."
                           value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <label class="form-label small fw-bold text-secondary mb-1">Peranan</label>
                <select name="role_id" class="form-select form-select-sm">
                    <option value="">Semua Peranan</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" {{ request('role_id') == $r->id ? 'selected' : '' }}>
                            {{ $r->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 col-sm-6">
                <label class="form-label small fw-bold text-secondary mb-1">Status Akaun</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nyahaktif</option>
                </select>
            </div>

            <div class="col-lg-2 col-sm-6">
                <label class="form-label small fw-bold text-secondary mb-1">Keselamatan 2FA</label>
                <select name="two_fa" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="enabled" {{ request('two_fa') === 'enabled' ? 'selected' : '' }}>2FA Aktif</option>
                    <option value="disabled" {{ request('two_fa') === 'disabled' ? 'selected' : '' }}>Tiada 2FA</option>
                </select>
            </div>

            <div class="col-lg-2 d-flex gap-1.5">
                <button type="submit" class="btn btn-sm btn-primary fw-bold flex-grow-1" style="background-color:#1e40af; border-color:#1e40af;">
                    <i class="fa-solid fa-filter me-1"></i> Tapis
                </button>
                @if($adaPenapis)
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light border text-secondary" title="Set Semula Penapis">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- ── 4. JADUAL DIREKTORI PENGGUNA KORPORAT ── --}}
    <div class="usr-corp-card overflow-hidden mb-4">
        <div class="px-4 py-3 bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-address-book me-2 text-primary"></i>Senarai Pengguna Berdaftar
                </h6>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ number_format($users->total()) }} rekod</span>
            </div>

            <form action="{{ route('admin.users.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0">
                @foreach(request()->except(['per_page', 'page']) as $k => $v)
                    @if(is_scalar($v))
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach
                <label class="small text-muted mb-0">Papar:</label>
                <select name="per_page" class="form-select form-select-sm font-monospace" style="width: auto;" onchange="this.form.submit()">
                    @foreach([10, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" {{ (int) request('per_page', 10) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small usr-table">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 54px;">Bil.</th>
                        <th>Maklumat Pengguna</th>
                        <th>Agensi &amp; Kariah</th>
                        <th>Peranan Sistem</th>
                        <th class="text-center">Status &amp; Keselamatan</th>
                        <th class="text-center pe-4" style="width: 155px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $u)
                        @php
                            $perananPertama = $u->roles->first();
                            $avGaya = $gayaRole($perananPertama?->slug);
                        @endphp
                        <tr class="{{ !$u->is_active ? 'bg-light-subtle opacity-75' : '' }}">
                            <td class="ps-4 font-monospace fw-semibold text-muted">{{ $users->firstItem() + $index }}</td>

                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="usr-avatar" style="background-color: {{ $avGaya['bg'] }}; color: {{ $avGaya['fg'] }}; border: 1px solid {{ $avGaya['bd'] }};">
                                        {{ $inisial($u->name) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark d-flex flex-wrap align-items-center gap-1.5">
                                            <span>{{ $u->name }}</span>
                                            @if(auth()->id() === $u->id)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.65rem;">Akaun Anda</span>
                                            @endif
                                        </div>
                                        <div class="text-muted mt-0.5 d-flex flex-wrap align-items-center gap-x-3 gap-y-0.5" style="font-size:0.75rem;">
                                            <span class="me-3"><i class="fa-regular fa-envelope me-1 text-secondary"></i>{{ $u->email }}</span>
                                            @if($u->no_kad_pengenalan)
                                                <span class="font-monospace"><i class="fa-regular fa-id-card me-1 text-secondary"></i>{{ $u->no_kad_pengenalan }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                @if($u->agency)
                                    <div class="fw-semibold text-dark">{{ $u->agency->name }}</div>
                                    @if($u->department)
                                        <div class="text-muted" style="font-size:0.74rem;">{{ $u->department->name }}</div>
                                    @endif
                                @endif
                                @if($u->masjids->isNotEmpty())
                                    <div class="{{ $u->agency ? 'mt-1' : '' }} d-flex flex-wrap gap-1">
                                        @foreach($u->masjids as $masjid)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.7rem;">
                                                <i class="fa-solid fa-mosque me-1"></i>{{ $masjid->nama_masjid }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                @if(!$u->agency && $u->masjids->isEmpty())
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @forelse($u->roles as $role)
                                        @php $rg = $gayaRole($role->slug); @endphp
                                        <span class="badge fw-semibold px-2 py-1"
                                              style="background-color: {{ $rg['bg'] }}; color: {{ $rg['fg'] }}; border: 1px solid {{ $rg['bd'] }}; font-size:0.71rem;">
                                            {{ $role->name }}
                                        </span>
                                    @empty
                                        <span class="badge bg-light text-muted border">Tiada Peranan</span>
                                    @endforelse
                                </div>
                            </td>

                            <td class="text-center">
                                @if($u->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                        <i class="fa-solid fa-circle-check me-1"></i>Aktif
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1">
                                        <i class="fa-solid fa-circle-xmark me-1"></i>Nyahaktif
                                    </span>
                                @endif

                                <div class="mt-1">
                                    @if(!empty($u->activation_token))
                                        @if($u->isActivationTokenExpired())
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-0.5" style="font-size: 0.67rem;">
                                                <i class="fa-solid fa-clock me-1"></i>Pautan Tamat Tempoh
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5" style="font-size: 0.67rem;">
                                                <i class="fa-solid fa-envelope-open-text me-1"></i>Belum Diaktifkan
                                            </span>
                                        @endif
                                    @elseif($u->google2fa_enabled)
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-0.5" style="font-size: 0.67rem;">
                                            <i class="fa-solid fa-shield-halved me-1"></i>2FA Aktif
                                        </span>
                                    @elseif($u->is_first_login)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5" style="font-size: 0.67rem;">
                                            <i class="fa-solid fa-qrcode me-1"></i>Wajib Imbas 2FA
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted border px-2 py-0.5" style="font-size: 0.67rem;">
                                            Tiada 2FA
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="text-center pe-4">
                                <div class="d-inline-flex justify-content-center gap-1">
                                    {{-- Kemaskini --}}
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary usr-action-btn btn-edit-user"
                                            data-id="{{ $u->id }}"
                                            data-name="{{ $u->name }}"
                                            data-no-kad="{{ $u->no_kad_pengenalan }}"
                                            data-email="{{ $u->email }}"
                                            data-telefon-bimbit="{{ $u->no_telefon_bimbit }}"
                                            data-telefon-pejabat="{{ $u->no_telefon_pejabat }}"
                                            data-jawatan="{{ $u->jawatan }}"
                                            data-gred="{{ $u->gred }}"
                                            data-sambungan="{{ $u->sambungan }}"
                                            data-skim="{{ $u->skim_perkhidmatan }}"
                                            data-status-perkhidmatan="{{ $u->status_perkhidmatan }}"
                                            data-agency-id="{{ $u->agency_id }}"
                                            data-department-id="{{ $u->department_id }}"
                                            data-roles='@json($u->roles->pluck("id"))'
                                            data-masjids='@json($u->masjids->pluck("id"))'
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalUser"
                                            title="Kemaskini Maklumat / Peranan">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    {{-- Hantar Semula Pautan Pengaktifan --}}
                                    @if(!empty($u->activation_token))
                                        <form action="{{ route('admin.users.resendActivation', $u->id) }}"
                                              method="POST"
                                              class="form-resend-activation m-0"
                                              data-user-name="{{ $u->name }}"
                                              data-user-email="{{ $u->email }}">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-info usr-action-btn"
                                                    title="Hantar Semula Pautan Pengaktifan Akaun (Sah 7 Hari)">
                                                <i class="fa-solid fa-paper-plane"></i>
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Reset / Aktifkan Semula 2FA --}}
                                    @if($u->google2fa_enabled || !empty($u->google2fa_secret) || $u->is_first_login)
                                        <form action="{{ route('admin.users.reset2fa', $u->id) }}"
                                              method="POST"
                                              class="form-reset-2fa m-0"
                                              data-user-name="{{ $u->name }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-warning usr-action-btn"
                                                    title="Tetapkan Semula / Nyahaktifkan Google Authenticator (2FA)">
                                                <i class="fa-solid fa-qrcode"></i>
                                            </button>
                                        </form>
                                    @elseif(empty($u->activation_token))
                                        <form action="{{ route('admin.users.enable2fa', $u->id) }}"
                                              method="POST"
                                              class="form-enable-2fa m-0"
                                              data-user-name="{{ $u->name }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-success usr-action-btn"
                                                    title="Aktifkan Semula Google Authenticator (2FA)">
                                                <i class="fa-solid fa-shield-halved"></i>
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Aktif / Nyahaktif --}}
                                    @if(auth()->id() !== $u->id)
                                        <form action="{{ route('admin.users.toggleStatus', $u->id) }}"
                                              method="POST"
                                              class="form-toggle-status m-0"
                                              data-user-name="{{ $u->name }}"
                                              data-is-active="{{ $u->is_active ? '1' : '0' }}">
                                            @csrf
                                            @method('PATCH')
                                            @if($u->is_active)
                                                <button type="submit" class="btn btn-sm btn-outline-danger usr-action-btn" title="Nyahaktifkan Akaun">
                                                    <i class="fa-solid fa-user-slash"></i>
                                                </button>
                                            @else
                                                <button type="submit" class="btn btn-sm btn-outline-success usr-action-btn" title="Aktifkan Akaun">
                                                    <i class="fa-solid fa-user-check"></i>
                                                </button>
                                            @endif
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-2" style="width:52px;height:52px;">
                                    <i class="fa-solid fa-users-slash fa-lg text-secondary"></i>
                                </div>
                                <div class="fw-semibold text-dark">Tiada rekod pengguna ditemui</div>
                                <div class="small text-muted">Cuba laraskan kata kunci carian atau tetapkan semula penapis.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 bg-white border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                Menunjukkan <strong>{{ $users->firstItem() ?? 0 }}</strong> hingga <strong>{{ $users->lastItem() ?? 0 }}</strong> daripada <strong>{{ $users->total() }}</strong> rekod pengguna
            </div>
            <div>
                {{ $users->appends(request()->query())->links() }}
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT PENGGUNA --}}
    @include('admin.users._user_modal')

</div>
@endsection

@if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'success', title: 'Berjaya!', text: @json(session('success')), confirmButtonText: 'OK', confirmButtonColor: '#1e40af' });
            }
        });
    </script>
@endif

@if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Ralat!', text: @json(session('error')), confirmButtonText: 'OK', confirmButtonColor: '#dc2626' });
            }
        });
    </script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const esc = (s) => (s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.querySelectorAll('.form-reset-2fa').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const userName = form.getAttribute('data-user-name') || 'pengguna ini';
            if (typeof Swal === 'undefined') {
                if (confirm('Tetapkan semula Google Authenticator (2FA) bagi ' + userName + '?')) form.submit();
                return;
            }
            Swal.fire({
                icon: 'warning',
                title: 'Tetapkan Semula 2FA?',
                html: 'Pengesahan Google Authenticator (2FA) bagi <strong>' + esc(userName) + '</strong> akan dinyahaktifkan dan kunci rahsia sedia ada akan dipadam.<br><small class="text-muted">Anda boleh mengaktifkan semula 2FA pada bila-bila masa melalui butang Aktifkan 2FA.</small>',
                showCancelButton: true,
                confirmButtonColor: '#d97706',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Reset 2FA',
                cancelButtonText: 'Batal'
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    document.querySelectorAll('.form-enable-2fa').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const userName = form.getAttribute('data-user-name') || 'pengguna ini';
            if (typeof Swal === 'undefined') {
                if (confirm('Aktifkan semula Google Authenticator (2FA) bagi ' + userName + '?')) form.submit();
                return;
            }
            Swal.fire({
                icon: 'question',
                title: 'Aktifkan Semula 2FA?',
                html: 'Akaun <strong>' + esc(userName) + '</strong> akan diwajibkan menggunakan Google Authenticator (2FA).<br><small class="text-muted">Pada log masuk seterusnya, pengguna akan dibawa terus ke skrin imbasan Kod QR 2FA sebelum boleh mengakses sistem.</small>',
                showCancelButton: true,
                confirmButtonColor: '#15803d',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Aktifkan 2FA',
                cancelButtonText: 'Batal'
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    document.querySelectorAll('.form-resend-activation').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const userName = form.dataset.userName || 'pengguna ini';
            const userEmail = form.dataset.userEmail || '';
            if (typeof Swal === 'undefined') {
                if (confirm(`Hantar semula pautan pengaktifan baharu kepada ${userName} (${userEmail})?`)) form.submit();
                return;
            }
            Swal.fire({
                icon: 'question',
                title: 'Hantar Semula Pautan Pengaktifan?',
                html: `Pautan pengaktifan baharu (sah 7 hari) akan dihantar ke e-mel <strong>${esc(userEmail)}</strong> bagi <strong>${esc(userName)}</strong>.`,
                showCancelButton: true,
                confirmButtonColor: '#0284c7',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hantar',
                cancelButtonText: 'Batal'
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    document.querySelectorAll('.form-toggle-status').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const userName = form.dataset.userName || 'pengguna ini';
            const isActive = form.dataset.isActive === '1';
            if (typeof Swal === 'undefined') {
                if (confirm(`Ubah status akaun ${userName}?`)) form.submit();
                return;
            }
            Swal.fire({
                icon: 'warning',
                title: isActive ? 'Nyahaktifkan Akaun?' : 'Aktifkan Semula Akaun?',
                html: isActive
                    ? `Akses log masuk bagi <strong>${esc(userName)}</strong> akan digantung serta-merta.`
                    : `Akaun <strong>${esc(userName)}</strong> akan diaktifkan semula untuk log masuk.`,
                showCancelButton: true,
                confirmButtonColor: isActive ? '#dc2626' : '#16a34a',
                cancelButtonColor: '#64748b',
                confirmButtonText: isActive ? 'Ya, Nyahaktifkan' : 'Ya, Aktifkan',
                cancelButtonText: 'Batal'
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });
});
</script>
