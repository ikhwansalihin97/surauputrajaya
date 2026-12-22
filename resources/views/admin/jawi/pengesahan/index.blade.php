@extends('layouts.app')

@push('styles')
<style>
    .jawi-list-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .jawi-filter-kpi {
        display: block;
        text-decoration: none;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 1rem 1.15rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
        transition: all 0.16s ease;
    }

    .jawi-filter-kpi:hover {
        border-color: #93c5fd;
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.07);
        transform: translateY(-1px);
    }

    .jawi-filter-kpi.is-active {
        border-color: #1e3a8a;
        background: #f8fbff;
        box-shadow: 0 0 0 2px rgba(30, 58, 138, 0.12);
    }

    .jawi-kpi-badge-icon {
        width: 40px;
        height: 40px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .jawi-table th {
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
        white-space: nowrap;
    }

    .jawi-table td {
        padding-top: 0.85rem;
        padding-bottom: 0.85rem;
        border-color: #f1f5f9;
        vertical-align: middle;
    }

    .jawi-status-pill {
        font-size: 0.69rem;
        font-weight: 700;
        padding: 0.34rem 0.58rem;
        border-radius: 0.45rem;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
@php
    $peringkatSemasa = $peringkat ?? '';
    $queryAsas = request()->except(['peringkat', 'page']);
    $adaTapisanAktif = filled(request('search')) || filled(request('status')) || $peringkatSemasa !== '';
    $labelPeringkat = match ($peringkatSemasa) {
        'JAWI'   => 'Perlu Tindakan JAWI',
        'MASJID' => 'Menunggu Sokongan Masjid',
        default  => 'Semua Permohonan',
    };
@endphp

<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">

    {{-- ── 1. HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-kaaba me-1"></i> MODUL JAWI
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-file-circle-check me-1"></i> SEMAKAN &amp; PENGESAHAN
                </span>
                @if(($kiraanPeringkat['jawi'] ?? 0) > 0)
                    <span class="badge bg-warning text-dark fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-bell me-1"></i> {{ $kiraanPeringkat['jawi'] }} PERLU TINDAKAN JAWI
                    </span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">Pengesahan &amp; Semakan Permohonan JAWI</h4>
            <div class="small text-white-50">
                Senarai keseluruhan permohonan pendaftaran surau Wilayah Persekutuan Putrajaya (Aliran Semakan JAWI &rarr; Sokongan Masjid &rarr; Lawatan &amp; Kelulusan).
            </div>
        </div>
    </div>

    {{-- ── 2. BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
            </a>
            <span class="vr mx-1 d-none d-sm-inline-block text-secondary opacity-25"></span>
            <nav aria-label="breadcrumb" class="d-none d-sm-block">
                <ol class="breadcrumb mb-0" style="font-size: 0.78rem;">
                    <li class="breadcrumb-item text-muted">Modul JAWI</li>
                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Pengesahan Permohonan</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.index', ['bahagian' => 'permohonan']) }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-file-lines me-1"></i> Laporan Permohonan
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show small">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 3. BAR 3 KAD KPI PENAPIS PERINGKAT (BOLEH DIKLIK) ── --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route('admin.jawi.pengesahan.index', $queryAsas) }}"
               class="jawi-filter-kpi {{ $peringkatSemasa === '' ? 'is-active' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.04em;">Semua Permohonan</div>
                        <div class="fs-3 fw-bold text-dark font-monospace lh-1 mt-1.5">{{ number_format($kiraanPeringkat['semua'] ?? $applications->total()) }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.75rem;">Keseluruhan rekod permohonan surau</div>
                    </div>
                    <span class="jawi-kpi-badge-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                </div>
            </a>
        </div>

        <div class="col-md-4">
            <a href="{{ route('admin.jawi.pengesahan.index', array_merge($queryAsas, ['peringkat' => 'JAWI'])) }}"
               class="jawi-filter-kpi {{ $peringkatSemasa === 'JAWI' ? 'is-active' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.04em;">Perlu Tindakan JAWI</div>
                        <div class="fs-3 fw-bold text-success font-monospace lh-1 mt-1.5">{{ number_format($kiraanPeringkat['jawi'] ?? 0) }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.75rem;">Semakan dokumen, lawatan &amp; kelulusan</div>
                    </div>
                    <span class="jawi-kpi-badge-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </span>
                </div>
            </a>
        </div>

        <div class="col-md-4">
            <a href="{{ route('admin.jawi.pengesahan.index', array_merge($queryAsas, ['peringkat' => 'MASJID'])) }}"
               class="jawi-filter-kpi {{ $peringkatSemasa === 'MASJID' ? 'is-active' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.04em;">Menunggu Masjid</div>
                        <div class="fs-3 fw-bold text-warning-emphasis font-monospace lh-1 mt-1.5">{{ number_format($kiraanPeringkat['masjid'] ?? 0) }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.75rem;">Dalam semakan kariah (lihat sahaja)</div>
                    </div>
                    <span class="jawi-kpi-badge-icon" style="background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                        <i class="fa-solid fa-mosque"></i>
                    </span>
                </div>
            </a>
        </div>
    </div>

    {{-- ── 4. KAD UTAMA SENARAI PERMOHONAN & PENAPIS BERSEPADU ── --}}
    <div class="jawi-list-card overflow-hidden">
        {{-- Kepala Kad Putih Korporat --}}
        <div class="px-4 py-3 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-list-check text-primary"></i>
                <span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">{{ $labelPeringkat }}</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.72rem;">
                    {{ number_format($applications->total()) }} Rekod
                </span>
            </div>
            @if($adaTapisanAktif)
                <a href="{{ route('admin.jawi.pengesahan.index') }}" class="btn btn-sm btn-light border text-secondary fw-semibold py-1 px-2.5" style="font-size: 0.76rem;">
                    <i class="fa-solid fa-rotate-left me-1"></i> Set Semula Tapisan
                </a>
            @endif
        </div>

        {{-- Bar Carian & Tapisan Bersepadu --}}
        <div class="px-4 py-3 border-bottom" style="background-color: #f8fafc;">
            <form method="GET" action="{{ route('admin.jawi.pengesahan.index') }}" class="row g-2 align-items-end">
                @if(!empty($peringkatSemasa))
                    <input type="hidden" name="peringkat" value="{{ $peringkatSemasa }}">
                @endif

                <div class="col-lg-6 col-md-6">
                    <label class="form-label small fw-bold text-secondary mb-1">Carian Pantas</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text"
                               name="search"
                               class="form-control border-start-0 ps-0"
                               placeholder="Cari no. rujukan, nama surau atau nama pemohon..."
                               value="{{ request('search') }}">
                    </div>
                </div>

                <div class="col-lg-3 col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Status Permohonan</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>Menunggu</option>
                        <option value="DALAM_SEMAKAN" {{ request('status') === 'DALAM_SEMAKAN' ? 'selected' : '' }}>Dalam Semakan</option>
                        <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>Diluluskan</option>
                        <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>Dipulangkan / Ditolak</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold flex-fill" style="background-color:#1e3a8a; border-color:#1e3a8a;">
                        <i class="fa-solid fa-filter me-1"></i> Tapis Senarai
                    </button>
                    <a href="{{ route('admin.jawi.pengesahan.index') }}" class="btn btn-light border btn-sm text-secondary" title="Set Semula">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>

        {{-- Jadual Permohonan Korporat --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small jawi-table">
                <thead>
                    <tr>
                        <th class="ps-4 text-center" style="width: 52px;">Bil.</th>
                        <th>Maklumat Permohonan</th>
                        <th>Kariah Masjid</th>
                        <th class="text-center">Status Keseluruhan</th>
                        <th class="text-center">1. Semakan JAWI</th>
                        <th class="text-center">2. Sokongan Masjid</th>
                        <th class="text-center">3. Lawatan &amp; Sah</th>
                        <th class="pe-4 text-center" style="width: 110px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $index => $application)
                        @php
                            $jawiStatus = $application->jawiConfirmation?->status ?? null;
                            $masjidStatus = $application->masjidConfirmation?->status ?? null;
                            $zonStatus = $application->zonConfirmation?->status ?? null;
                            $jawiSudahSemak = in_array($jawiStatus, ['APPROVED', 'DISAHKAN'], true);
                            $masjidSudahSokong = in_array($masjidStatus, ['APPROVED', 'DISAHKAN'], true);
                            $zonSudahLulus = in_array($zonStatus, ['APPROVED', 'DISAHKAN'], true) || $application->status === 'APPROVED';
                            $adalahBaharu = !$application->isRevision();
                            $perluTindakanJawi = $adalahBaharu
                                ? (!$jawiSudahSemak || $masjidSudahSokong)
                                : $masjidSudahSokong;
                        @endphp
                        <tr>
                            <td class="ps-4 text-center font-monospace text-muted fw-semibold">
                                {{ $applications->firstItem() + $index }}
                            </td>

                            <td>
                                <div class="fw-bold text-dark">{{ $application->nama_surau ?? '-' }}</div>
                                <div class="d-flex flex-wrap align-items-center gap-1.5 mt-0.5">
                                    <span class="font-monospace text-primary fw-semibold" style="font-size: 0.74rem;">{{ $application->reference_no }}</span>
                                    @include('admin.permohonan._jenis_badge', ['application' => $application])
                                </div>
                                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                                    <i class="fa-regular fa-user me-1"></i>{{ $application->pemohon_nama ?? '-' }}
                                </div>
                            </td>

                            <td>
                                @if($application->kariah_masjid || $application->masjid?->nama_masjid)
                                    <div class="fw-medium text-dark">{{ $application->masjid?->nama_masjid ?? $application->kariah_masjid }}</div>
                                @else
                                    <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        Belum Ditetapkan
                                    </span>
                                @endif
                            </td>

                            {{-- STATUS PERMOHONAN --}}
                            <td class="text-center">
                                @switch($application->status)
                                    @case('APPROVED')
                                        <span class="badge jawi-status-pill bg-success-subtle text-success border border-success-subtle">
                                            <i class="fa-solid fa-circle-check me-1"></i>DILULUSKAN
                                        </span>
                                        @break

                                    @case('REJECTED')
                                        @if($application->correctionReturnStage() !== null)
                                            <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                <i class="fa-solid fa-rotate-left me-1"></i>DIPULANGKAN
                                            </span>
                                        @else
                                            <span class="badge jawi-status-pill bg-danger-subtle text-danger border border-danger-subtle">
                                                <i class="fa-solid fa-circle-xmark me-1"></i>DITOLAK
                                            </span>
                                        @endif
                                        @break

                                    @case('DALAM_SEMAKAN')
                                        <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <i class="fa-solid fa-clock me-1"></i>DALAM SEMAKAN
                                        </span>
                                        @break

                                    @default
                                        <span class="badge jawi-status-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                            <i class="fa-solid fa-clock me-1"></i>MENUNGGU
                                        </span>
                                @endswitch
                            </td>

                            {{-- FASA 1: SEMAKAN JAWI --}}
                            <td class="text-center">
                                @if($jawiSudahSemak)
                                    <span class="badge jawi-status-pill bg-success-subtle text-success border border-success-subtle">
                                        <i class="fa-solid fa-check me-1"></i>DISAHKAN
                                    </span>
                                @elseif($jawiStatus === 'REJECTED' || $jawiStatus === 'DITOLAK')
                                    @if($application->status === 'PENDING')
                                        <span class="badge jawi-status-pill bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="fa-solid fa-paper-plane me-1"></i>DIHANTAR SEMULA
                                        </span>
                                    @else
                                        <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <i class="fa-solid fa-rotate-left me-1"></i>DIPULANGKAN
                                        </span>
                                    @endif
                                @elseif($adalahBaharu || $masjidSudahSokong)
                                    <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="fa-solid fa-clock me-1"></i>MENUNGGU
                                    </span>
                                @else
                                    <span class="badge jawi-status-pill bg-light text-secondary border">BELUM</span>
                                @endif
                            </td>

                            {{-- FASA 2: SOKONGAN MASJID --}}
                            <td class="text-center">
                                @if($masjidSudahSokong)
                                    <span class="badge jawi-status-pill bg-success-subtle text-success border border-success-subtle">
                                        <i class="fa-solid fa-check me-1"></i>DISOKONG
                                    </span>
                                @elseif($masjidStatus === 'REJECTED' || $masjidStatus === 'DITOLAK')
                                    @if($application->status === 'PENDING')
                                        <span class="badge jawi-status-pill bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="fa-solid fa-paper-plane me-1"></i>DIHANTAR SEMULA
                                        </span>
                                    @else
                                        <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <i class="fa-solid fa-rotate-left me-1"></i>DIPULANGKAN
                                        </span>
                                    @endif
                                @elseif($adalahBaharu && !$jawiSudahSemak)
                                    <span class="badge jawi-status-pill bg-light text-secondary border">MENUNGGU JAWI</span>
                                @else
                                    <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="fa-solid fa-clock me-1"></i>MENUNGGU
                                    </span>
                                @endif
                            </td>

                            {{-- FASA 3: LAWATAN & PENGESAHAN AKHIR JAWI --}}
                            <td class="text-center">
                                @if($zonSudahLulus)
                                    <span class="badge jawi-status-pill bg-success-subtle text-success border border-success-subtle">
                                        <i class="fa-solid fa-check me-1"></i>DILULUSKAN
                                    </span>
                                @elseif($zonStatus === 'REJECTED' || $zonStatus === 'DITOLAK')
                                    @if($application->status === 'PENDING')
                                        <span class="badge jawi-status-pill bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="fa-solid fa-paper-plane me-1"></i>DIHANTAR SEMULA
                                        </span>
                                    @else
                                        <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <i class="fa-solid fa-rotate-left me-1"></i>DIPULANGKAN
                                        </span>
                                    @endif
                                @elseif($application->appointment)
                                    <span class="badge jawi-status-pill bg-primary-subtle text-primary border border-primary-subtle font-monospace">
                                        <i class="fa-solid fa-calendar-check me-1"></i>{{ $application->appointment->tarikh_temujanji?->format('d/m/Y') ?? 'DIJADUALKAN' }}
                                    </span>
                                @elseif($jawiSudahSemak && $masjidSudahSokong)
                                    <span class="badge jawi-status-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="fa-solid fa-clock me-1"></i>MENUNGGU
                                    </span>
                                @else
                                    <span class="badge jawi-status-pill bg-light text-secondary border">BELUM</span>
                                @endif
                            </td>

                            {{-- TINDAKAN --}}
                            <td class="pe-4 text-center text-nowrap">
                                @if($perluTindakanJawi)
                                    <a href="{{ route('admin.jawi.pengesahan.show', $application->id) }}"
                                       class="btn btn-sm btn-primary fw-semibold px-2.5 py-1 shadow-sm"
                                       style="background-color:#1e3a8a; border-color:#1e3a8a; font-size: 0.77rem;">
                                        <i class="fa-solid fa-clipboard-check me-1"></i> Semak
                                    </a>
                                @else
                                    <a href="{{ route('admin.jawi.pengesahan.show', $application->id) }}"
                                       class="btn btn-sm btn-light border text-secondary fw-semibold px-2.5 py-1"
                                       style="font-size: 0.77rem;"
                                       title="Menunggu sokongan Pentadbir Masjid Kariah">
                                        <i class="fa-solid fa-eye me-1"></i> Lihat
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                    <i class="fa-solid fa-folder-open fa-lg text-secondary"></i>
                                </div>
                                <div class="fw-semibold text-dark">Tiada permohonan ditemui</div>
                                <div class="small text-muted">Cuba laraskan kata kunci carian atau tetapkan semula penapis.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pengaki Rekod & Penomboran Halaman --}}
        <div class="px-4 py-3 bg-white border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                Menunjukkan <strong>{{ $applications->firstItem() ?? 0 }}</strong> hingga <strong>{{ $applications->lastItem() ?? 0 }}</strong> daripada <strong>{{ number_format($applications->total()) }}</strong> permohonan
            </div>
            @if($applications->hasPages())
                <div>
                    {{ $applications->links() }}
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
