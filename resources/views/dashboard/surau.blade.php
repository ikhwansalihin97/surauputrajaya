@extends('layouts.app')

@push('styles')
<style>
    .surau-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .surau-corp-card.is-clickable:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
    }

    .surau-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .surau-action-row {
        transition: background-color 0.15s ease;
    }

    .surau-action-row:hover {
        background-color: #f8fafc;
    }

    .surau-step-num {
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

    .surau-phase-box {
        border-radius: 0.75rem;
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .btn-hero-glass-dash {
        background: rgba(255, 255, 255, 0.15);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: background-color 0.18s ease, border-color 0.18s ease;
    }

    .btn-hero-glass-dash:hover {
        background: rgba(255, 255, 255, 0.26);
        border-color: rgba(255, 255, 255, 0.6);
        color: #ffffff;
    }

    .surau-side-tabs .nav-link {
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 0.55rem;
        padding: 0.5rem 0.65rem;
        transition: all 0.15s ease;
    }

    .surau-side-tabs .nav-link:hover:not(.active) {
        background-color: #e2e8f0;
        color: #1e293b;
    }

    .surau-side-tabs .nav-link.active {
        background-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .surau-side-scroll {
        max-height: 360px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .surau-side-scroll::-webkit-scrollbar {
        width: 5px;
    }

    .surau-side-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 999px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

@if(isset($surau) && $surau && (!$application || $application->status === 'APPROVED'))
    {{-- ── SURAU BERDAFTAR (DIDAFTAR JAWI ATAU PERMOHONAN DILULUSKAN) ── --}}
    @php
        $surau->load('committees');
        $wajibProfil = ['alamat_surau', 'alamat_surat', 'kawasan_surau', 'taraf_tapak', 'jenis_bangunan', 'tingkat_bangunan'];
        if (!$surau->isSediaAda()) {
            $wajibProfil[] = 'tahun_didirikan';
        }
        $maklumatLengkap = $surau->status_maklumat === 'DIKEMASKINI_SEPENUHNYA'
            || collect($wajibProfil)->every(fn ($f) => filled($surau->{$f}));
        $akaunBankLengkap = filled($surau->nama_bank) && filled($surau->no_akaun_bank);
        $ajkLengkap = $surau->committees->isNotEmpty();
        $sesiSemasa = $sesiSemasa ?? $surau->sesiSemasa();
        $tahunKew = $tahunKewanganV2 ?? (int) date('Y');
        $bilAktifKew = $jumlahBulanAktifV2 ?? 12;
        $bilSahKew = $jumlahBulanDisahkanV2 ?? 0;
        $bilVariansKew = $bulanBankVariansV2 ?? 0;
        $auditLengkapKew = $sudahLengkapAuditV2 ?? ($penyataTahunanV2?->sudahLengkapDiaudit() ?? false);
        $statusKew = $penyataTahunanV2?->status_keseluruhan ?? 'DRAF';

        $stPengerusi = $penyataTahunanV2?->status_pengerusi ?? 'DRAF';
        $stP1 = $penyataTahunanV2?->status_pemeriksa_1 ?? 'DRAF';
        $stP2 = $penyataTahunanV2?->status_pemeriksa_2 ?? 'DRAF';
        $pengerusiOk = $stPengerusi === 'DISAHKAN';
        $p1Ok = in_array($stP1, ['DIPERAKUKAN', 'DISAHKAN'], true);
        $p2Ok = in_array($stP2, ['DIPERAKUKAN', 'DISAHKAN'], true);
        $bilPemeriksaOk = ($p1Ok ? 1 : 0) + ($p2Ok ? 1 : 0);

        $jumlahTindakanSurau = isset($tindakanPenting) ? $tindakanPenting->count() : 0;
        $tabTindakanSurauAktif = $jumlahTindakanSurau > 0;
    @endphp

    @include('surau._pemilih')

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 1. HERO WELCOME BANNER PENTADBIR SURAU ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-kaaba me-1"></i> DASHBOARD SETIAUSAHA / PENTADBIR SURAU
                </span>
                <span class="badge bg-white text-success fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-circle-check me-1"></i> SURAU BERDAFTAR
                </span>
                @if($jumlahTindakanSurau > 0)
                    <a href="#widgetTindakanPautanSurau"
                       id="btnHeroTindakanSurau"
                       class="badge bg-danger text-white fw-bold text-decoration-none shadow-sm"
                       style="font-size: 0.72rem; cursor: pointer;"
                       title="Klik untuk lihat senarai tindakan segera">
                        <i class="fa-solid fa-bell me-1"></i> {{ $jumlahTindakanSurau }} TINDAKAN SEGERA
                    </a>
                @else
                    <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50 fw-semibold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> Tiada Tindakan Tertunggak
                    </span>
                @endif
            </div>
            <h4 class="fw-bold text-white mb-1">{{ $surau->nama_surau }}</h4>
            <div class="text-white-50 small">
                No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
            </div>
            <div class="text-white-50 mt-1" style="font-size: 0.78rem;">
                Sesi Semasa: <strong class="text-white">{{ $sesiSemasa ? 'Sesi ' . $sesiSemasa->label : 'Tiada Sesi Aktif' }}</strong>
                &nbsp;&bull;&nbsp; Tahun Kewangan: <strong class="text-white">{{ $tahunKew }}</strong>
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN PANTAS PENTADBIR SURAU ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="small fw-semibold text-muted">
            <i class="fa-solid fa-bolt text-primary me-1.5"></i> Tindakan Pantas Pentadbir Surau
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($application && $application->bolehCetakSuratPendaftaran())
                <a href="{{ route('laporan.permohonan.surat-pendaftaran', $application->id) }}" target="_blank" class="btn btn-outline-success btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-circle-check me-1"></i> Surat Pengesahan
                </a>
            @elseif($surau->adaSuratPendaftaranLama())
                <a href="{{ route('surau.surat-pendaftaran-lama', $surau->id) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1"></i> Surat Pendaftaran JAWI
                </a>
            @endif
            <a href="{{ route('surau.agm.index') }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-people-roof me-1"></i> Mesyuarat AGM
            </a>
            <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahunKew) }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Penyata Kewangan {{ $tahunKew }}
            </a>
        </div>
    </div>

    {{-- ── 2. BAR 4 KAD KPI FULL-WIDTH (SENTIASA KELIHATAN DI ATAS) ── --}}
    <div class="row g-3 mb-4">
        {{-- KPI 1: Sesi & Jawatankuasa --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('surau.agm.index') }}" class="text-decoration-none d-block h-100">
                <div class="surau-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <span class="surau-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                            <i class="fa-solid fa-users"></i>
                        </span>
                        <span class="badge rounded-pill fw-semibold"
                              style="{{ $ajkLengkap ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;' }} font-size: 0.7rem;">
                            {{ $surau->committees->count() }} AJK Direkod
                        </span>
                    </div>
                    <div class="text-muted small fw-semibold">Sesi &amp; Jawatankuasa</div>
                    <h5 class="fw-bold text-dark mb-1 mt-1">
                        {{ $sesiSemasa ? 'Sesi ' . $sesiSemasa->label : 'Tiada Sesi Aktif' }}
                    </h5>
                    <div class="text-muted" style="font-size: 0.74rem;">
                        {{ $sesiSemasa ? 'Pelantikan AJK melalui AGM Bil. 1' : 'Rekod sesi AGM baharu di modul AGM' }}
                    </div>
                </div>
            </a>
        </div>

        {{-- KPI 2: Status Mesyuarat AGM --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('surau.agm.index') }}" class="text-decoration-none d-block h-100">
                <div class="surau-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <span class="surau-kpi-icon" style="background-color: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd;">
                            <i class="fa-solid fa-people-roof"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.72rem;"></i>
                    </div>
                    <div class="text-muted small fw-semibold mb-2">Status Mesyuarat AGM</div>
                    <div class="d-flex flex-wrap gap-2">
                        @php
                            $b1Status = $mesyuaratBil1?->status_pengesahan;
                            $b1Style = match($b1Status) {
                                'DISAHKAN' => 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;',
                                'MENUNGGU' => 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;',
                                'PERLU_PEMBETULAN' => 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;',
                                default => 'background-color:#f8fafc; color:#475569; border:1px solid #e2e8f0;',
                            };
                            $b2Status = $mesyuaratBil2?->status_pengesahan;
                            $b2Style = match($b2Status) {
                                'DISAHKAN' => 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;',
                                'MENUNGGU' => 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;',
                                'PERLU_PEMBETULAN' => 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;',
                                default => 'background-color:#f8fafc; color:#475569; border:1px solid #e2e8f0;',
                            };
                        @endphp
                        <span class="badge fw-semibold px-2 py-1" style="font-size: 0.72rem; {{ $b1Style }}">
                            Bil. 1: {{ ($mesyuaratBil1 ?? null) ? ($b1Status ? str_replace('_', ' ', $b1Status) : 'DRAF') : 'Belum Direkod' }}
                        </span>
                        <span class="badge fw-semibold px-2 py-1" style="font-size: 0.72rem; {{ $b2Style }}">
                            Bil. 2: {{ ($mesyuaratBil2 ?? null) ? ($b2Status ? str_replace('_', ' ', $b2Status) : 'DRAF') : 'Belum Direkod' }}
                        </span>
                    </div>
                </div>
            </a>
        </div>

        {{-- KPI 3: Audit Penyata Tahunan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahunKew) }}" class="text-decoration-none d-block h-100">
                <div class="surau-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <span class="surau-kpi-icon" style="{{ $auditLengkapKew ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background-color:#f0fdfa; color:#0f766e; border:1px solid #ccfbf1;' }}">
                            <i class="fa-solid fa-file-signature"></i>
                        </span>
                        <span class="badge rounded-pill font-monospace fw-semibold bg-light text-secondary border" style="font-size: 0.7rem;">
                            {{ $bilSahKew }}/{{ $bilAktifKew }} Bln
                        </span>
                    </div>
                    <div class="text-muted small fw-semibold">Audit Penyata ({{ $tahunKew }})</div>
                    <h5 class="fw-bold mb-1 mt-1 {{ $auditLengkapKew ? 'text-success' : ($statusKew === 'KUIRI' ? 'text-danger' : 'text-dark') }}">
                        @if($auditLengkapKew)
                            Lengkap Diaudit
                        @elseif($statusKew === 'MENUNGGU_AUDIT')
                            Menunggu Audit
                        @elseif($statusKew === 'MENUNGGU_PENGERUSI')
                            Menunggu Pengerusi
                        @elseif($statusKew === 'KUIRI')
                            Ada Kuiri
                        @else
                            Dalam Penyediaan
                        @endif
                    </h5>
                    <div class="text-muted" style="font-size: 0.74rem;">{{ $bilSahKew }}/{{ $bilAktifKew }} bulan disahkan Pengerusi</div>
                </div>
            </a>
        </div>

        {{-- KPI 4: Baki Kewangan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahunKew) }}" class="text-decoration-none d-block h-100">
                <div class="surau-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <span class="surau-kpi-icon" style="background-color: #f0fdf4; color: #0f766e; border: 1px solid #ccfbf1;">
                            <i class="fa-solid fa-wallet"></i>
                        </span>
                        @if($bilVariansKew > 0)
                            <span class="badge rounded-pill fw-semibold" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 0.7rem;">
                                {{ $bilVariansKew }} Varians
                            </span>
                        @else
                            <span class="badge rounded-pill fw-semibold" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.7rem;">
                                Seimbang
                            </span>
                        @endif
                    </div>
                    <div class="text-muted small fw-semibold">Baki Kewangan ({{ $tahunKew }})</div>
                    <h5 class="fw-bold font-monospace text-dark mb-1 mt-1">
                        RM {{ number_format($bakiSemasaV2 ?? 0, 2) }}
                    </h5>
                    <div class="text-muted" style="font-size: 0.74rem;">
                        Tunai: <strong class="text-dark">RM {{ number_format($bakiTunaiV2 ?? 0, 2) }}</strong> &bull;
                        Bank: <strong class="text-dark">RM {{ number_format($bakiBankV2 ?? 0, 2) }}</strong>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR 2 KOLUM SEIMBANG (8 + 4) ── --}}
    <div class="row g-4 align-items-start">

        {{-- ================================================================= --}}
        {{-- KOLUM KIRI / UTAMA                                                --}}
        {{-- ================================================================= --}}
        <div class="col-xl-8 col-lg-8">

            {{-- A. PIPELINE 4 LANGKAH: KESEDIAAN PENYATA KEWANGAN & AGM BIL. 2 --}}
            <div class="surau-corp-card overflow-hidden mb-4">
                <div class="bg-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-bottom: 1px solid #f1f5f9;">
                    <div>
                        <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 0.9rem;">
                            <i class="fa-solid fa-file-invoice-dollar" style="color: #1e3a8a;"></i>
                            <span>Kesediaan Penyata Kewangan {{ $tahunKew }} &amp; AGM Bil. 2</span>
                        </div>
                        <small class="text-muted">Penyata tahunan wajib disahkan Pengerusi &amp; diperakukan 2 Pemeriksa sebelum dibentangkan di AGM Bil. 2.</small>
                    </div>
                    @php
                        $kewBadgeStyle = $auditLengkapKew
                            ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;'
                            : ($statusKew === 'MENUNGGU_AUDIT'
                                ? 'background-color:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe;'
                                : ($statusKew === 'MENUNGGU_PENGERUSI'
                                    ? 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;'
                                    : ($statusKew === 'KUIRI'
                                        ? 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;'
                                        : 'background-color:#f8fafc; color:#475569; border:1px solid #e2e8f0;')));
                    @endphp
                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="font-size: 0.7rem; {{ $kewBadgeStyle }}">
                        {{ str_replace('_', ' ', $statusKew) }}
                    </span>
                </div>

                <div class="p-3 p-md-4">
                    <div class="row g-3 mb-4">
                        {{-- Langkah 01 --}}
                        <div class="col-md-3 col-6">
                            @php $step1Done = $bilSahKew >= $bilAktifKew && $bilAktifKew > 0; @endphp
                            <div class="surau-phase-box p-3 h-100" style="{{ $step1Done ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : 'background-color:#eff6ff; border:1px solid #bfdbfe;' }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold {{ $step1Done ? 'text-success' : 'text-primary' }}" style="font-size: 0.7rem;">01</span>
                                    <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline {{ $step1Done ? 'text-success' : 'text-primary' }}" style="font-size: 0.7rem;"></i>
                                </div>
                                <div class="fw-bold text-dark" style="font-size: 0.78rem;">Penutupan Bulanan</div>
                                <div class="fw-semibold mt-1 {{ $step1Done ? 'text-success' : 'text-primary' }}" style="font-size: 0.74rem;">
                                    {{ $bilSahKew }}/{{ $bilAktifKew }} Disahkan
                                </div>
                            </div>
                        </div>

                        {{-- Langkah 02 --}}
                        <div class="col-md-3 col-6">
                            <div class="surau-phase-box p-3 h-100" style="{{ $pengerusiOk ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : ($stPengerusi === 'MENUNGGU' ? 'background-color:#fffbeb; border:1px solid #fde68a;' : ($stPengerusi === 'KUIRI' ? 'background-color:#fef2f2; border:1px solid #fecaca;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;')) }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold {{ $pengerusiOk ? 'text-success' : ($stPengerusi === 'KUIRI' ? 'text-danger' : 'text-secondary') }}" style="font-size: 0.7rem;">02</span>
                                    <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.7rem;"></i>
                                </div>
                                <div class="fw-bold text-dark" style="font-size: 0.78rem;">Pengesahan Pengerusi</div>
                                <div class="fw-semibold mt-1 {{ $pengerusiOk ? 'text-success' : ($stPengerusi === 'KUIRI' ? 'text-danger' : ($stPengerusi === 'MENUNGGU' ? 'text-warning-emphasis' : 'text-muted')) }}" style="font-size: 0.74rem;">
                                    {{ $pengerusiOk ? 'Disahkan' : ($stPengerusi === 'MENUNGGU' ? 'Menunggu' : ($stPengerusi === 'KUIRI' ? 'Kuiri' : 'Belum Dihantar')) }}
                                </div>
                            </div>
                        </div>

                        {{-- Langkah 03 --}}
                        <div class="col-md-3 col-6">
                            <div class="surau-phase-box p-3 h-100" style="{{ ($p1Ok && $p2Ok) ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : ($pengerusiOk ? 'background-color:#eff6ff; border:1px solid #93c5fd;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;') }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold {{ ($p1Ok && $p2Ok) ? 'text-success' : ($pengerusiOk ? 'text-primary' : 'text-secondary') }}" style="font-size: 0.7rem;">03</span>
                                    <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.7rem;"></i>
                                </div>
                                <div class="fw-bold text-dark" style="font-size: 0.78rem;">Pemeriksa 1 &amp; 2</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <span class="badge" style="font-size: 0.66rem; {{ $p1Ok ? 'background-color:#dcfce7; color:#15803d;' : ($stP1 === 'KUIRI' ? 'background-color:#fee2e2; color:#b91c1c;' : 'background-color:#e2e8f0; color:#475569;') }}">
                                        P1: {{ $p1Ok ? 'Lulus' : ($stP1 === 'KUIRI' ? 'Kuiri' : 'Belum') }}
                                    </span>
                                    <span class="badge" style="font-size: 0.66rem; {{ $p2Ok ? 'background-color:#dcfce7; color:#15803d;' : ($stP2 === 'KUIRI' ? 'background-color:#fee2e2; color:#b91c1c;' : 'background-color:#e2e8f0; color:#475569;') }}">
                                        P2: {{ $p2Ok ? 'Lulus' : ($stP2 === 'KUIRI' ? 'Kuiri' : 'Belum') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Langkah 04 --}}
                        <div class="col-md-3 col-6">
                            <div class="surau-phase-box p-3 h-100" style="{{ $auditLengkapKew ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;' }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold {{ $auditLengkapKew ? 'text-success' : 'text-secondary' }}" style="font-size: 0.7rem;">04</span>
                                    <i class="fa-solid {{ $auditLengkapKew ? 'fa-check text-success' : 'fa-lock text-muted opacity-50' }}" style="font-size: 0.7rem;"></i>
                                </div>
                                <div class="fw-bold text-dark" style="font-size: 0.78rem;">AGM Bil. 2</div>
                                <div class="fw-semibold mt-1 {{ $auditLengkapKew ? 'text-success' : 'text-muted' }}" style="font-size: 0.74rem;">
                                    {{ $auditLengkapKew ? 'Sedia Dibentangkan' : 'Menunggu Audit' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Bar Status & Butang Tindakan Bawah Pipeline --}}
                    <div class="pt-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="small">
                            @if($auditLengkapKew)
                                <span class="text-success fw-semibold">
                                    <i class="fa-solid fa-circle-check me-1"></i>Penyata kewangan {{ $tahunKew }} lengkap diaudit dan sedia untuk dibentangkan dalam Mesyuarat AGM Bil. 2.
                                </span>
                            @elseif($pengerusiOk)
                                <span class="fw-semibold" style="color: #1e3a8a;">
                                    <i class="fa-solid fa-hourglass-half me-1"></i>Menunggu perakuan Pemeriksa Kira-Kira ({{ $bilPemeriksaOk }}/2 selesai) sebelum PDF rasmi dibuka.
                                </span>
                            @elseif($stPengerusi === 'MENUNGGU')
                                <span class="text-warning-emphasis fw-semibold">
                                    <i class="fa-solid fa-clock me-1"></i>Menunggu pengesahan Penyata Tahunan oleh Pengerusi Surau sebelum semakan Pemeriksa Kira-Kira.
                                </span>
                            @else
                                <span class="text-muted">
                                    <i class="fa-solid fa-circle-info me-1"></i>Bendahari sedang melengkapkan penutupan bulanan sebelum penyata tahunan dihantar untuk pengesahan &amp; audit.
                                </span>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                            <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahunKew) }}" class="btn btn-sm btn-outline-primary fw-semibold rounded-2">
                                <i class="fa-solid fa-eye me-1"></i> Semak Penyata {{ $tahunKew }}
                            </a>
                            @if($auditLengkapKew)
                                <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunKew]) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold rounded-2">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF Diaudit
                                </a>
                                @if($mesyuaratBil2 ?? null)
                                    <a href="{{ route('surau.agm.keputusan.index', $mesyuaratBil2) }}" class="btn btn-sm text-white fw-bold rounded-2 shadow-sm" style="background-color: #1e3a8a; border-color: #1e3a8a;">
                                        <i class="fa-solid fa-people-roof me-1"></i> Urus AGM Bil. 2
                                    </a>
                                @endif
                            @else
                                <button type="button" class="btn btn-sm btn-light border text-muted fw-semibold rounded-2" disabled
                                        title="PDF Rasmi hanya dibuka selepas pengesahan Pengerusi serta perakuan Pemeriksa 1 &amp; 2 selesai">
                                    <i class="fa-solid fa-lock me-1"></i> PDF Rasmi Terkunci
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- B. STATUS TINDAKAN OLEH PENTADBIR JAWI --}}
            <div class="surau-corp-card overflow-hidden">
                <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                            <i class="fa-solid fa-stamp me-2" style="color: #1e3a8a;"></i>Status Semakan &amp; Pengesahan JAWI
                        </div>
                        <small class="text-muted" style="font-size: 0.74rem;">Rekod semakan keputusan AGM, surat pentauliahan dan status terkini daripada JAWI.</small>
                    </div>
                    <span class="badge rounded-pill font-monospace fw-bold px-3 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.72rem;">
                        {{ isset($tindakanJawi) ? $tindakanJawi->count() : 0 }} Rekod
                    </span>
                </div>

                <div class="p-3 p-md-4">
                    @if(isset($tindakanJawi) && $tindakanJawi->isNotEmpty())
                        <div class="d-flex flex-column gap-2">
                            @foreach($tindakanJawi as $itemJawi)
                                @php
                                    $jawiBorder = $itemJawi['tahap'] === 'success' ? '#16a34a' : ($itemJawi['tahap'] === 'warning' ? '#d97706' : '#1e40af');
                                    $jawiBadgeStyle = $itemJawi['tahap'] === 'success'
                                        ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;'
                                        : ($itemJawi['tahap'] === 'warning'
                                            ? 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;'
                                            : 'background-color:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe;');
                                @endphp
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid {{ $jawiBorder }} !important;">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1 flex-wrap">
                                        <span class="badge fw-bold" style="font-size: 0.68rem; {{ $jawiBadgeStyle }}">
                                            {{ $itemJawi['status_badge'] ?? $itemJawi['kategori'] }}
                                        </span>
                                        <a href="{{ $itemJawi['pautan'] }}" class="text-decoration-none fw-semibold" style="font-size: 0.76rem; color: #1e40af;">
                                            {{ $itemJawi['label_butang'] }} <i class="fa-solid fa-arrow-right fa-xs ms-1"></i>
                                        </a>
                                    </div>
                                    <div class="fw-bold text-dark" style="font-size: 0.85rem;">{{ $itemJawi['tajuk'] }}</div>
                                    <div class="text-muted mt-1" style="font-size: 0.76rem; line-height: 1.45;">{{ $itemJawi['penerangan'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4 text-muted small">
                            <i class="fa-solid fa-stamp fa-2x mb-2 d-block opacity-25"></i>
                            Tiada semakan aktif oleh pihak JAWI buat masa ini.
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- ================================================================= --}}
        {{-- SIDE PANEL KANAN (STICKY): TAB TINDAKAN SEGERA & PAUTAN PANTAS    --}}
        {{-- ================================================================= --}}
        <div class="col-xl-4 col-lg-4">
            <div class="position-sticky d-flex flex-column gap-4" style="top: 1.25rem;">

                {{-- WIDGET 1: TAB TINDAKAN SEGERA & PAUTAN PANTAS SURAU --}}
                <div class="surau-corp-card overflow-hidden" id="widgetTindakanPautanSurau" style="scroll-margin-top: 84px;">
                    <div class="p-2 bg-light border-bottom">
                        <ul class="nav nav-pills nav-fill gap-1 surau-side-tabs" id="surauSidePanelTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabTindakanSurauAktif ? 'active' : '' }}"
                                        id="tab-surau-tindakan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-surau-tindakan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-surau-tindakan"
                                        aria-selected="{{ $tabTindakanSurauAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bell me-1"></i> Tindakan Segera
                                    <span class="badge rounded-pill ms-1 font-monospace {{ $jumlahTindakanSurau > 0 ? 'bg-danger text-white' : 'bg-secondary bg-opacity-25 text-dark' }}" style="font-size: 0.68rem;">
                                        {{ $jumlahTindakanSurau }}
                                    </span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ !$tabTindakanSurauAktif ? 'active' : '' }}"
                                        id="tab-surau-pautan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-surau-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-surau-pautan"
                                        aria-selected="{{ !$tabTindakanSurauAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bolt me-1"></i> Pautan Pantas
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="surauSidePanelTabContent">
                        {{-- TAB 1: TINDAKAN SEGERA --}}
                        <div class="tab-pane fade {{ $tabTindakanSurauAktif ? 'show active' : '' }}" id="pane-surau-tindakan" role="tabpanel" aria-labelledby="tab-surau-tindakan">
                            @if($jumlahTindakanSurau > 0)
                                <div class="list-group list-group-flush surau-side-scroll">
                                    @foreach($tindakanPenting as $tindakan)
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
                                           class="list-group-item list-group-item-action surau-action-row px-3 py-2.5 text-decoration-none"
                                           style="border-left: 4px solid {{ $accentCol }} !important;">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <span class="badge fw-bold" style="font-size: 0.64rem; {{ $pillStyle }}">
                                                    {{ str_replace('_', ' ', $tindakan['kategori']) }}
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
                                    <div class="fw-bold text-success small">Semua Tindakan Utama Selesai</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">Tiada tindakan tertunggak pada masa ini. Profil lengkap dan urusan mesyuarat berjalan lancar.</div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: PAUTAN PANTAS SURAU --}}
                        <div class="tab-pane fade {{ !$tabTindakanSurauAktif ? 'show active' : '' }}" id="pane-surau-pautan" role="tabpanel" aria-labelledby="tab-surau-pautan">
                            <div class="list-group list-group-flush">
                                {{-- 01: Mesyuarat AGM --}}
                                <a href="{{ route('surau.agm.index') }}"
                                   class="list-group-item list-group-item-action surau-action-row px-4 py-3 d-flex align-items-start justify-content-between gap-2">
                                    <div class="d-flex align-items-start gap-3">
                                        <span class="surau-step-num mt-1" style="background-color: #eff6ff; color: #1e3a8a;">01</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Mesyuarat Agung Tahunan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Rekod sesi, jemputan, kehadiran &amp; minit</div>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <span class="badge rounded-pill fw-semibold" style="font-size: 0.66rem; {{ $sesiSemasa ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                                                    {{ $sesiSemasa ? 'Sesi ' . $sesiSemasa->label : 'Belum Direkod' }}
                                                </span>
                                                @if($sesiSemasa && isset($statistikSurau['agm_perlu_tindakan_count']) && $statistikSurau['agm_perlu_tindakan_count'] > 0)
                                                    <span class="badge rounded-pill fw-semibold" style="font-size: 0.66rem; background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                                                        {{ $statistikSurau['agm_perlu_tindakan_count'] }} Perlu Tindakan
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50 mt-2" style="font-size: 0.72rem;"></i>
                                </a>

                                {{-- 02: Maklumat & Profil Surau --}}
                                <a href="{{ route('surau.maklumat.edit') }}"
                                   class="list-group-item list-group-item-action surau-action-row px-4 py-3 d-flex align-items-start justify-content-between gap-2">
                                    <div class="d-flex align-items-start gap-3">
                                        <span class="surau-step-num mt-1" style="background-color: #f0fdfa; color: #0f766e;">02</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Maklumat &amp; Profil Surau</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Alamat, bangunan, akaun bank &amp; aktiviti</div>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <span class="badge rounded-pill fw-semibold" style="font-size: 0.66rem; {{ $maklumatLengkap ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                                                    {{ $maklumatLengkap ? 'Lengkap' : 'Belum Lengkap' }}
                                                </span>
                                                <span class="badge rounded-pill fw-medium" style="font-size: 0.66rem; {{ $akaunBankLengkap ? 'background-color:#f8fafc; color:#475569; border:1px solid #e2e8f0;' : 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                                                    <i class="fa-solid fa-building-columns me-1"></i>{{ $akaunBankLengkap ? $surau->nama_bank : 'Bank Belum Diisi' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50 mt-2" style="font-size: 0.72rem;"></i>
                                </a>

                                {{-- 03: Maklumat Jawatankuasa --}}
                                @php
                                    $ajkRoute = ($sesiSemasa && ($mesyuaratBil1 ?? null))
                                        ? route('surau.agm.keputusan.index', $mesyuaratBil1)
                                        : route('surau.agm.index');
                                @endphp
                                <a href="{{ $ajkRoute }}"
                                   class="list-group-item list-group-item-action surau-action-row px-4 py-3 d-flex align-items-start justify-content-between gap-2">
                                    <div class="d-flex align-items-start gap-3">
                                        <span class="surau-step-num mt-1" style="background-color: #f0f9ff; color: #0284c7;">03</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Maklumat Jawatankuasa</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                {{ $sesiSemasa ? 'Pelantikan & kemaskini melalui AGM Bil. 1' : 'Rekod Sesi & AGM Bil. 1 dahulu' }}
                                            </div>
                                            <div class="mt-1">
                                                <span class="badge rounded-pill fw-semibold" style="font-size: 0.66rem; {{ $ajkLengkap ? 'background-color:#eff6ff; color:#1e3a8a; border:1px solid #dbeafe;' : 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                                                    {{ $ajkLengkap ? $surau->committees->count() . ' Orang AJK' : 'Belum Diisi' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50 mt-2" style="font-size: 0.72rem;"></i>
                                </a>

                                {{-- 04: Pusat Laporan --}}
                                <a href="{{ route('laporan.index') }}"
                                   class="list-group-item list-group-item-action surau-action-row px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="surau-step-num" style="background-color: #f0fdf4; color: #15803d;">04</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pusat Laporan Surau</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Cetak PDF &amp; eksport Excel AGM, AJK &amp; kewangan</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>

@elseif(!$application)
    {{-- ── TIADA PERMOHONAN ── --}}
    <div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
        <div class="surau-corp-card text-center p-5" style="max-width: 540px; width: 100%; border-top: 4px solid #1e3a8a;">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 mx-auto mb-4"
                 style="width: 64px; height: 64px; background-color: #eff6ff; border: 1px solid #dbeafe;">
                <i class="fa-solid fa-kaaba fa-2x" style="color: #1e3a8a;"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Pendaftaran Surau Belum Ditemui</h5>
            <p class="text-muted mb-4" style="font-size: 0.875rem; line-height: 1.6;">
                Akaun anda belum mempunyai sebarang rekod permohonan pendaftaran surau yang dipautkan.
                Sila semak status permohonan anda atau hantar permohonan baharu.
            </p>
            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                <a href="{{ route('permohonan.form') }}"
                   class="btn fw-bold px-4 py-2 rounded-3 text-white shadow-sm"
                   style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); border: none;">
                    <i class="fa-solid fa-plus-circle me-2"></i>Borang Permohonan Surau Baharu
                </a>
                <a href="{{ route('portal') }}" class="btn btn-outline-secondary px-3 py-2 small fw-semibold rounded-3">
                    Ke Portal Awam
                </a>
            </div>
        </div>
    </div>

@else
    @include('surau._pemilih')

    {{-- ── 1. HERO WELCOME BANNER SURAU (PERMOHONAN DALAM PROSES) ── --}}
    @php
        $finalStatus = $application->status ?? 'PENDING';
        [$hdrBg, $hdrColor, $hdrIcon, $hdrLabel] = match($finalStatus) {
            'APPROVED' => ['#f0fdf4', '#16a34a', 'fa-circle-check', 'LULUS BERDAFTAR'],
            'REJECTED' => ['#fef2f2', '#dc2626', 'fa-circle-xmark', 'DITOLAK'],
            default    => ['#fffbeb', '#d97706', 'fa-clock', 'DALAM PROSES'],
        };
    @endphp

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="row align-items-center g-3 position-relative">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                        <i class="fa-solid fa-kaaba me-1"></i> DASHBOARD PENTADBIR SURAU
                    </span>
                    <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
                    </span>
                </div>
                <h4 class="fw-bold text-white mb-1">{{ $surau?->nama_surau ?? $application->nama_surau }}</h4>
                <div class="text-white-50 small mt-1">
                    No. Rujukan: <strong class="text-white font-monospace">{{ $application->reference_no }}</strong>
                    &nbsp;&bull;&nbsp;
                    Kariah: <strong class="text-white">{{ $surau?->masjid?->nama_masjid ?? $application->masjid?->nama_masjid ?? $application->kariah_masjid ?? '-' }}</strong>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end">
                <span class="badge fw-bold px-3 py-2 shadow-sm rounded-3"
                      style="background-color: {{ $hdrBg }}; color: {{ $hdrColor }}; border: 1px solid {{ $hdrColor }}40; font-size: 0.82rem; letter-spacing: 0.05em;">
                    <i class="fa-solid {{ $hdrIcon }} me-1"></i> {{ $hdrLabel }}
                </span>
            </div>
        </div>
    </div>

    @if(session('kemaskini_success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('kemaskini_success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('kemaskini_error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('kemaskini_error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2. STATUS TRACKER (HORIZONTAL STEPPER) ── --}}
    <div class="surau-corp-card overflow-hidden mb-4">
        <div class="bg-white py-3 px-4" style="border-bottom: 1px solid #f1f5f9;">
            <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                <i class="fa-solid fa-bars-progress me-2" style="color: #1e3a8a;"></i>Status Peringkat Permohonan Pendaftaran Surau
            </div>
        </div>
        <div class="px-4 py-4">
            @php
                $masjidConf = $application->masjidConfirmation ?? $application->confirmations->where('peringkat', 'MASJID')->first();
                $jawiConf   = $application->jawiConfirmation   ?? $application->confirmations->where('peringkat', 'JAWI')->first();
                $zonConf    = $application->zonConfirmation    ?? $application->confirmations->where('peringkat', 'ZON')->first();

                $isMasjidOk  = in_array($masjidConf?->status, ['APPROVED', 'DISAHKAN']);
                $isMasjidErr = in_array($masjidConf?->status, ['REJECTED', 'DITOLAK']);
                $isJawiOk    = in_array($jawiConf?->status, ['APPROVED', 'DISAHKAN']);
                $isJawiErr   = in_array($jawiConf?->status, ['REJECTED', 'DITOLAK']);
                $isZonOk     = in_array($zonConf?->status, ['APPROVED', 'DISAHKAN']);
                $isZonErr    = in_array($zonConf?->status, ['REJECTED', 'DITOLAK']);

                $steps = [
                    [
                        'num'     => 1,
                        'label'   => 'Permohonan Dihantar',
                        'sub'     => $application->created_at ? $application->created_at->format('d/m/Y') : '-',
                        'done'    => true,
                        'error'   => false,
                        'badge'   => 'SELESAI',
                        'badgeBg' => '#1e40af',
                    ],
                    [
                        'num'     => 2,
                        'label'   => 'Pengesahan Masjid',
                        'sub'     => $application->masjid?->nama_masjid ?? 'Kariah Masjid',
                        'done'    => $isMasjidOk,
                        'error'   => $isMasjidErr,
                        'badge'   => $isMasjidOk ? 'DISAHKAN' : ($isMasjidErr ? 'DITOLAK' : 'DALAM SEMAKAN'),
                        'badgeBg' => $isMasjidOk ? '#16a34a' : ($isMasjidErr ? '#dc2626' : '#d97706'),
                    ],
                    [
                        'num'     => 3,
                        'label'   => 'Semakan JAWI',
                        'sub'     => 'Kelulusan Akhir',
                        'done'    => $isZonOk,
                        'error'   => $isJawiErr || $isZonErr,
                        'badge'   => $isZonOk ? 'DILULUSKAN' : (($isJawiErr || $isZonErr) ? 'DITOLAK' : 'MENUNGGU'),
                        'badgeBg' => $isZonOk ? '#16a34a' : (($isJawiErr || $isZonErr) ? '#dc2626' : '#94a3b8'),
                    ],
                ];
            @endphp

            <div class="d-flex align-items-start">
                @foreach($steps as $i => $step)
                    <div class="text-center flex-fill" style="min-width: 0;">
                        <div class="d-flex align-items-center mb-2">
                            @if($i > 0)
                                <div class="flex-grow-1" style="height: 3px; border-radius: 2px;
                                    background-color: {{ $steps[$i-1]['error'] ? '#fecaca' : ($steps[$i-1]['done'] ? '#86efac' : '#e2e8f0') }};
                                    margin-top: -10px;">
                                </div>
                            @else
                                <div style="width: 0;"></div>
                            @endif

                            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 fw-bold shadow-sm"
                                 style="width: 38px; height: 38px; font-size: 0.85rem;
                                    background-color: {{ $step['error'] ? '#fef2f2' : ($step['done'] ? '#f0fdf4' : '#f8fafc') }};
                                    border: 2px solid {{ $step['error'] ? '#dc2626' : ($step['done'] ? '#16a34a' : '#cbd5e1') }};
                                    color: {{ $step['error'] ? '#dc2626' : ($step['done'] ? '#16a34a' : '#64748b') }};">
                                @if($step['done'])
                                    <i class="fa-solid fa-check" style="font-size: 0.85rem;"></i>
                                @elseif($step['error'])
                                    <i class="fa-solid fa-xmark" style="font-size: 0.85rem;"></i>
                                @else
                                    {{ $step['num'] }}
                                @endif
                            </div>

                            @if($i < count($steps) - 1)
                                <div class="flex-grow-1" style="height: 3px; border-radius: 2px;
                                    background-color: {{ $steps[$i]['error'] ? '#fecaca' : ($steps[$i]['done'] ? '#86efac' : '#e2e8f0') }};
                                    margin-top: -10px;">
                                </div>
                            @else
                                <div style="width: 0;"></div>
                            @endif
                        </div>

                        <div class="fw-semibold text-dark mb-1" style="font-size: 0.78rem; padding: 0 4px;">{{ $step['label'] }}</div>
                        <div class="text-truncate" style="font-size: 0.70rem; color: #94a3b8; padding: 0 4px;" title="{{ $step['sub'] }}">{{ $step['sub'] }}</div>
                        <div class="mt-2">
                            <span class="badge fw-bold" style="background-color: {{ $step['badgeBg'] }}; font-size: 0.65rem; border-radius: 5px; padding: 3px 8px; letter-spacing: 0.04em;">
                                {{ $step['badge'] }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── TEMUJANJI ALERT ── --}}
    @if($application->appointment)
        <div class="surau-corp-card p-3 mb-4 d-flex align-items-center gap-3"
             style="background-color: #eff6ff; border-color: #bfdbfe; border-left: 4px solid #1e3a8a !important;">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width: 44px; height: 44px; background-color: #1e3a8a;">
                <i class="fa-solid fa-calendar-check text-white"></i>
            </div>
            <div class="flex-grow-1">
                <div class="fw-bold" style="font-size: 0.88rem; color: #1e3a8a;">
                    Temujanji Pemeriksaan / Semakan Ditentukan
                </div>
                <div style="font-size: 0.80rem; color: #1e3a8a;">
                    <strong>Tarikh &amp; Masa:</strong>
                    <span class="font-monospace">
                        {{ \Carbon\Carbon::parse($application->appointment->tarikh_temujanji)->format('d/m/Y') }}@if($application->appointment->masa_temujanji) ({{ \Carbon\Carbon::parse($application->appointment->masa_temujanji)->format('h:i A') }})@endif
                    </span>
                    &nbsp;&bull;&nbsp;
                    <strong>Lokasi:</strong> {{ $application->appointment->tempat ?? $application->appointment->lokasi ?? 'Surau' }}
                    @if($application->appointment->catatan)
                        &nbsp;&bull;&nbsp;
                        <strong>Catatan:</strong> {{ $application->appointment->catatan }}
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ── 3. SEJARAH MINIT MESYUARAT ── --}}
    <div class="surau-corp-card overflow-hidden">
        <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
            <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                <i class="fa-solid fa-clock-rotate-left me-2" style="color: #1e3a8a;"></i>Sejarah Minit Mesyuarat Yang Dihantar
            </div>
            <span class="badge rounded-pill fw-semibold px-3 py-1" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.72rem;">
                {{ $minitList->count() }} rekod
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Tahun AGM</th>
                        <th>Fail Minit</th>
                        <th class="text-center">Status Semakan</th>
                        <th class="text-end pe-4">Tarikh Hantar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($minitList as $minit)
                        <tr>
                            <td class="ps-4 font-monospace fw-bold text-dark">{{ $minit->tahun_minit }}</td>
                            <td>
                                <a href="{{ asset('storage/' . $minit->fail_path) }}" target="_blank"
                                   class="btn btn-sm btn-outline-primary fw-semibold rounded-2" style="font-size: 0.78rem;">
                                    <i class="fa-solid fa-file-pdf me-1 text-danger"></i>Lihat PDF
                                </a>
                            </td>
                            <td class="text-center">
                                @if($minit->status_pengesahan == 'DISAHKAN')
                                    <span class="badge-status" style="background-color: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0;">
                                        <i class="fa-solid fa-check me-1"></i>Disahkan
                                    </span>
                                @elseif($minit->status_pengesahan == 'DITOLAK')
                                    <span class="badge-status" style="background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca;" title="{{ $minit->catatan_semakan ?? '' }}">
                                        <i class="fa-solid fa-xmark me-1"></i>Ditolak
                                    </span>
                                @else
                                    <span class="badge-status" style="background-color: #fffbeb; color: #92400e; border: 1px solid #fde68a;">
                                        <i class="fa-solid fa-clock me-1"></i>Dalam Semakan
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-4 font-monospace text-muted" style="font-size: 0.78rem;">
                                {{ $minit->created_at ? $minit->created_at->format('d/m/Y') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                                Tiada rekod minit mesyuarat ditemui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnHero = document.getElementById('btnHeroTindakanSurau');
    const tabBtn = document.getElementById('tab-surau-tindakan');
    if (btnHero && tabBtn) {
        btnHero.addEventListener('click', function () {
            if (window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            } else {
                tabBtn.click();
            }
        });
    }
});
</script>
@endpush
@endsection
