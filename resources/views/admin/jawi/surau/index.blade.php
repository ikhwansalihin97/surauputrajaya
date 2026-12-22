@extends('layouts.app')

@section('content')

<div class="container py-4">

    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-building-columns me-1"></i> MODUL JAWI
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-kaaba me-1"></i> DIREKTORI SURAU
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">Senarai Surau Berdaftar</h4>
            <div class="small text-white-50">
                Surau yang diluluskan melalui permohonan dan surau sedia ada yang didaftarkan oleh JAWI.
            </div>
        </div>
    </div>

    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.jawi.surau.create') }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Daftar Surau Sedia Ada
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.jawi.surau.index') }}" class="row g-2">
                @if(!empty($statusProfil))
                    <input type="hidden" name="status_profil" value="{{ $statusProfil }}">
                @endif
                <div class="col-md-8">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass text-primary"></i></span>
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari nama surau atau no. rujukan JAWI...">
                    </div>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button class="btn btn-primary fw-semibold flex-grow-1">Cari</button>
                    @if($search || !empty($statusProfil))
                        <a href="{{ route('admin.jawi.surau.index') }}" class="btn btn-light border">Set Semula</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- TAPISAN PANTAS STATUS PELENGKAPAN SURAU --}}
    @php
        $statusSemasa = $statusProfil ?? '';
        $qAsas = request()->except(['status_profil', 'page']);
    @endphp
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('admin.jawi.surau.index', $qAsas) }}"
           class="btn btn-sm {{ $statusSemasa === '' ? 'btn-primary fw-bold shadow-sm' : 'btn-outline-secondary bg-white' }}">
            Semua Surau
            <span class="badge {{ $statusSemasa === '' ? 'bg-white text-primary' : 'bg-secondary text-white' }} ms-1">{{ $kiraanStatus['semua'] ?? $suraus->total() }}</span>
        </a>
        <a href="{{ route('admin.jawi.surau.index', array_merge($qAsas, ['status_profil' => 'BELUM_AKTIF'])) }}"
           class="btn btn-sm {{ $statusSemasa === 'BELUM_AKTIF' ? 'btn-warning text-dark fw-bold shadow-sm' : 'btn-outline-secondary bg-white' }}">
            <i class="fa-solid fa-user-clock me-1"></i> Belum Aktif Akaun
            <span class="badge {{ $statusSemasa === 'BELUM_AKTIF' ? 'bg-dark text-warning' : 'bg-warning text-dark' }} ms-1">{{ $kiraanStatus['belum_aktif'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.jawi.surau.index', array_merge($qAsas, ['status_profil' => 'BELUM_LENGKAP'])) }}"
           class="btn btn-sm {{ $statusSemasa === 'BELUM_LENGKAP' ? 'btn-danger fw-bold shadow-sm' : 'btn-outline-secondary bg-white' }}">
            <i class="fa-solid fa-clipboard-list me-1"></i> Belum Lengkap Profil
            <span class="badge {{ $statusSemasa === 'BELUM_LENGKAP' ? 'bg-white text-danger' : 'bg-danger text-white' }} ms-1">{{ $kiraanStatus['belum_lengkap'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.jawi.surau.index', array_merge($qAsas, ['status_profil' => 'LENGKAP'])) }}"
           class="btn btn-sm {{ $statusSemasa === 'LENGKAP' ? 'btn-success fw-bold shadow-sm' : 'btn-outline-success bg-white' }}">
            <i class="fa-solid fa-circle-check me-1"></i> Profil Lengkap
            <span class="badge {{ $statusSemasa === 'LENGKAP' ? 'bg-white text-success' : 'bg-success text-white' }} ms-1">{{ $kiraanStatus['lengkap'] ?? 0 }}</span>
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th class="ps-3">Surau</th>
                        <th>Kariah Masjid</th>
                        <th>Pentadbir Surau</th>
                        <th class="text-center">AJK</th>
                        <th class="text-center">Status Profil</th>
                        <th class="text-center">Sumber</th>
                        <th class="text-end pe-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suraus as $surau)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $surau->nama_surau }}</div>
                                <div class="small text-muted">
                                    {{ $surau->kategori_surau }}
                                    @if($surau->no_rujukan_jawi)
                                        &bull; <span class="font-monospace">{{ $surau->no_rujukan_jawi }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="small">{{ $surau->masjid?->nama_masjid ?? '-' }}</td>
                            <td class="small">
                                {{ $surau->user?->name ?? '-' }}
                                @if($surau->user && $surau->user->activation_token)
                                    <span class="badge bg-warning text-dark ms-1">Belum Aktif</span>
                                @endif
                                @if($surau->pertukaran_menunggu_count)
                                    <div><span class="badge bg-info-subtle text-info-emphasis mt-1" title="Pentadbir baharu belum menerima serah tugas">
                                        <i class="fa-solid fa-hourglass-half me-1"></i>Pertukaran pentadbir menunggu penerimaan
                                    </span></div>
                                @endif
                            </td>
                            <td class="text-center small">{{ $surau->committees_count }}</td>
                            <td class="text-center">
                                @if($surau->status_maklumat === 'DIKEMASKINI_SEPENUHNYA')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="fa-solid fa-circle-check me-1"></i>Lengkap
                                    </span>
                                @elseif(!$surau->isSediaAda())
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <i class="fa-solid fa-clipboard-check me-1"></i>Menunggu Semakan
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="fa-solid fa-clock me-1"></i>Belum Lengkap
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($surau->isSediaAda())
                                    <span class="badge bg-info-subtle text-info-emphasis border">Sedia Ada</span>
                                @else
                                    <span class="badge bg-success-subtle text-success-emphasis border">Permohonan</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('admin.jawi.surau.show', $surau) }}" class="btn btn-sm btn-outline-primary fw-semibold">
                                    <i class="fa-solid fa-eye me-1"></i> Maklumat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="fa-solid fa-kaaba fa-2x mb-2 opacity-50 d-block"></i>
                                Tiada surau ditemui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($suraus->hasPages())
            <div class="card-footer bg-white">{{ $suraus->links() }}</div>
        @endif
    </div>
</div>

@endsection
