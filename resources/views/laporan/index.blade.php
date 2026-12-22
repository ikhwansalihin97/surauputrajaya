@extends('layouts.app')

@section('content')
@php
    $labelBahagian = match ($bahagian) {
        'pengguna'   => 'Laporan Pengguna & Keselamatan 2FA',
        'emel'       => 'Laporan Penghantaran E-Mel',
        'audit'      => 'Laporan Jejak Audit Sistem',
        'permohonan' => 'Laporan Permohonan',
        'agm'        => 'Laporan Mesyuarat AGM',
        'surau'      => 'Senarai Surau Berdaftar',
        'kewangan'   => 'Laporan Kewangan Surau',
        'bulanan'    => 'Aliran Tunai Bulanan',
        'tahunan'    => 'Penyata Kewangan Tahunan',
        'ajk'        => 'Senarai Jawatankuasa (AJK)',
        default      => 'Semua Laporan',
    };
    $adalahPerananSurau = in_array($activeRole, ['surau', 'bendahari', 'pengerusi', 'pemeriksa'], true);
@endphp

<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">

    @if($adalahPerananSurau)
        @include('surau._pemilih')
    @endif

    {{-- ── HERO HEADER KORPORAT (SELARAS SEMUA MODUL) ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-print me-1"></i> PUSAT LAPORAN &amp; CETAKAN
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-user-shield me-1"></i> {{ strtoupper($tajukPeranan) }}
                </span>
                @if(!empty($bahagian))
                    <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem;">
                        {{ strtoupper($labelBahagian) }}
                    </span>
                @endif
            </div>

            @if(!empty($surau))
                <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
                <div class="small text-white-50">
                    No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                    &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                    &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
                </div>
            @else
                <h4 class="fw-bold mb-1 text-white">Laporan Sistem &mdash; {{ $tajukPeranan }}</h4>
                <div class="small text-white-50">
                    Jana, tapis dan muat turun laporan rasmi serta dokumen PDF mengikut skop peranan anda.
                </div>
            @endif
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI DI BAWAH HEADER ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
            </a>
            <span class="vr mx-1 d-none d-sm-inline-block text-secondary opacity-25"></span>
            <nav aria-label="breadcrumb" class="d-none d-sm-block">
                <ol class="breadcrumb mb-0" style="font-size: 0.78rem;">
                    <li class="breadcrumb-item text-muted">Pusat Laporan</li>
                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $labelBahagian }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-light text-secondary border fw-semibold px-2.5 py-1.5" style="font-size: 0.75rem;">
                <i class="fa-regular fa-calendar me-1 text-primary"></i> {{ now()->translatedFormat('d F Y') }}
            </span>
        </div>
    </div>

    @if($adalahPerananSurau && empty($surau))
        <div class="alert alert-warning border-0 shadow-sm">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> Tiada rekod surau aktif dipautkan kepada akaun anda buat masa ini.
        </div>
    @elseif($activeRole === 'admin')
        @include('laporan.partials.admin')
    @elseif($activeRole === 'jawi')
        @include('laporan.partials.admin_jawi')
    @elseif($activeRole === 'masjid')
        @include('laporan.partials.masjid')
    @elseif($activeRole === 'surau')
        @include('laporan.partials.surau')
    @else
        @include('laporan.partials.kewangan')
    @endif

</div>
@endsection
