@extends('layouts.app')

@section('content')
<div class="container py-4">

    {{-- Header --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 52px; height: 52px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-file-chart-column fa-lg"></i>
                </div>
                <div>
                    <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size:0.7rem; letter-spacing:0.05em;">
                        <i class="fa-solid fa-print me-1"></i> PUSAT LAPORAN &amp; CETAKAN
                    </div>
                    <h4 class="fw-bold mb-0 text-white">Laporan Sistem &mdash; {{ $tajukPeranan }}</h4>
                    <small class="text-white-50">
                        Jana, tapis dan muat turun laporan rasmi serta dokumen PDF mengikut skop peranan anda.
                    </small>
                </div>
            </div>
            @if(!empty($surau))
                <span class="badge bg-white text-primary px-3 py-2 shadow-sm">
                    <i class="fa-solid fa-mosque me-1"></i> {{ $surau->nama_surau }}
                </span>
            @endif
        </div>
    </div>

    @if(in_array($activeRole, ['surau', 'bendahari', 'pengerusi', 'pemeriksa'], true) && empty($surau))
        <div class="alert alert-warning border-0 shadow-sm">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> Tiada rekod surau aktif dipautkan kepada akaun anda buat masa ini.
        </div>
    @elseif(in_array($activeRole, ['admin', 'jawi'], true))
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
