@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- HERO BANNER KORPORAT --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-shield-halved me-1"></i> PENTADBIR SISTEM &bull; DIAGNOSTIK
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-heart-pulse me-1"></i> STATUS PELAYAN
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">Kesihatan &amp; Penyelenggaraan Sistem</h4>
            <div class="small text-white-50">
                Semak status teknikal pangkalan data, persekitaran pelayan, baris gilir e-mel, dan utiliti pembersihan cache.
            </div>
        </div>
    </div>

    {{-- BAR TINDAKAN & NAVIGASI --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
            <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
        </a>
        <form action="{{ route('admin.kesihatan.clearCache') }}" method="POST" class="m-0"
              onsubmit="return confirm('Bersihkan cache aplikasi dan templat paparan sekarang?')">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-broom me-1"></i> Bersihkan Cache Sistem
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-3 alert-dismissible fade show small">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- 4 KAD STATUS CEPAT --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <div class="card-body p-3">
                    <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Pangkalan Data</div>
                    <div class="mt-2">
                        @if($info['db_connected'])
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                <i class="fa-solid fa-circle-check me-1"></i> DISAMBUNG
                            </span>
                        @else
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                <i class="fa-solid fa-circle-xmark me-1"></i> TERPUTUS
                            </span>
                        @endif
                    </div>
                    <div class="text-muted small mt-2 font-monospace">{{ $info['db_driver'] }} · {{ $info['db_name'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <div class="card-body p-3">
                    <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">E-Mel Gagal (Log)</div>
                    <div class="h4 fw-bold font-monospace mb-0 mt-1 {{ $info['failed_emails'] > 0 ? 'text-danger' : 'text-success' }}">
                        {{ number_format($info['failed_emails']) }}
                    </div>
                    <div class="mt-1">
                        <a href="{{ route('admin.email-logs.index', ['status' => 'FAILED']) }}" class="text-decoration-none small fw-semibold">
                            Semak Log E-Mel &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <div class="card-body p-3">
                    <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Baris Gilir (Jobs)</div>
                    <div class="h4 fw-bold font-monospace mb-0 mt-1 text-dark">{{ number_format($info['pending_jobs']) }}</div>
                    <div class="text-muted small mt-1">
                        Gagal: <strong class="{{ $info['failed_jobs'] > 0 ? 'text-danger' : 'text-success' }}">{{ $info['failed_jobs'] }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <div class="card-body p-3">
                    <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Saiz Fail Log Pelayan</div>
                    <div class="h4 fw-bold font-monospace mb-0 mt-1 text-dark">{{ $info['log_size'] }}</div>
                    <div class="text-muted small mt-1">Sesi Aktif: <strong>{{ number_format($info['active_sessions']) }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    {{-- MAKLUMAT PERSEKITARAN TERPERINCI --}}
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border shadow-sm rounded-3 bg-white h-100" style="border-color: #e2e8f0 !important;">
                <div class="card-header bg-white py-3 px-4 border-bottom fw-bold text-dark small text-uppercase">
                    <i class="fa-solid fa-server text-primary me-2"></i>Maklumat Pelayan &amp; Rangka Kerja
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm align-middle mb-0 small">
                        <tbody>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light" style="width: 45%;">Versi PHP</th>
                                <td class="ps-3 font-monospace fw-semibold">{{ $info['php_version'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Versi Laravel</th>
                                <td class="ps-3 font-monospace fw-semibold">{{ $info['laravel_version'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Persekitaran (APP_ENV)</th>
                                <td class="ps-3"><span class="badge bg-light text-dark border font-monospace">{{ strtoupper($info['app_env']) }}</span></td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Mod Debug (APP_DEBUG)</th>
                                <td class="ps-3">
                                    @if($info['app_debug'])
                                        <span class="badge bg-warning text-dark">AKTIF (Pembangunan)</span>
                                    @else
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">DIMATIKAN (Selamat)</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Zon Masa</th>
                                <td class="ps-3 font-monospace">{{ $info['app_timezone'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Pautan Storan Awam</th>
                                <td class="ps-3">
                                    @if($info['storage_link'])
                                        <span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i> Tersedia (public/storage)</span>
                                    @else
                                        <span class="text-danger fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i> Tiada symlink public/storage</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border shadow-sm rounded-3 bg-white h-100" style="border-color: #e2e8f0 !important;">
                <div class="card-header bg-white py-3 px-4 border-bottom fw-bold text-dark small text-uppercase">
                    <i class="fa-solid fa-gear text-primary me-2"></i>Pemacu E-Mel, Cache &amp; Sesi
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm align-middle mb-0 small">
                        <tbody>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light" style="width: 45%;">Pemacu E-Mel (Mailer)</th>
                                <td class="ps-3 font-monospace fw-semibold">{{ $info['mail_mailer'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Hos SMTP</th>
                                <td class="ps-3 font-monospace">{{ $info['mail_host'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">E-Mel Penghantar Rasmi</th>
                                <td class="ps-3 font-monospace">{{ $info['mail_from'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Pemacu Cache</th>
                                <td class="ps-3 font-monospace">{{ $info['cache_driver'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Pemacu Sesi</th>
                                <td class="ps-3 font-monospace">{{ $info['session_driver'] }}</td>
                            </tr>
                            <tr>
                                <th class="ps-4 py-2 text-secondary bg-light">Pemacu Queue</th>
                                <td class="ps-3 font-monospace">{{ $info['queue_driver'] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
