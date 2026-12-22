@extends('layouts.app')

@push('styles')
<style>
    .agm-corp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .agm-corp-card-header {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.9rem 1.25rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .agm-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 1rem 1.1rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
    }

    .agm-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .agm-item-row {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }

    .agm-item-row:last-child {
        border-bottom: 0;
    }

    .agm-item-row:hover {
        background-color: #f8fafc;
    }

    .agm-item-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.6rem;
        background: #f1f5f9;
        color: #1e3a8a;
        border: 1px solid #e2e8f0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .agm-avatar-circle {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #eff6ff;
        color: #1e3a8a;
        border: 1px solid #dbeafe;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.8rem;
        flex-shrink: 0;
    }

    .agm-timeline {
        position: relative;
        padding-left: 1.5rem;
    }

    .agm-timeline::before {
        content: '';
        position: absolute;
        left: 0.42rem;
        top: 0.35rem;
        bottom: 0.35rem;
        width: 2px;
        background: #e2e8f0;
    }

    .agm-timeline-item {
        position: relative;
        padding-bottom: 1rem;
    }

    .agm-timeline-item:last-child {
        padding-bottom: 0;
    }

    .agm-timeline-dot {
        position: absolute;
        left: -1.5rem;
        top: 0.25rem;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 1px #cbd5e1;
    }

    .btn-hero-glass {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #ffffff;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: all 0.18s ease;
    }

    .btn-hero-glass:hover {
        background: rgba(255, 255, 255, 0.25);
        border-color: rgba(255, 255, 255, 0.6);
        color: #ffffff;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    .agm-corp-tabs {
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.6rem 1.25rem 0;
        gap: 0.35rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .agm-corp-tabs .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.84rem;
        padding: 0.65rem 1rem;
        border: 0;
        border-bottom: 2.5px solid transparent;
        border-radius: 0.45rem 0.45rem 0 0;
        background: transparent;
        transition: all 0.15s ease;
    }

    .agm-corp-tabs .nav-link:hover:not(.active) {
        color: #1e3a8a;
        background: rgba(30, 58, 138, 0.04);
    }

    .agm-corp-tabs .nav-link.active {
        color: #1e3a8a;
        background: #ffffff;
        border-bottom-color: #1e3a8a;
        font-weight: 700;
    }

    .agm-side-tabs {
        background: #f1f5f9;
        padding: 0.3rem;
        border-radius: 0.65rem;
        gap: 0.25rem;
    }

    .agm-side-tabs .nav-link {
        color: #475569;
        font-size: 0.78rem;
        font-weight: 700;
        border-radius: 0.5rem;
        padding: 0.48rem 0.5rem;
        border: 0;
        transition: all 0.15s ease;
    }

    .agm-side-tabs .nav-link:hover:not(.active) {
        background: #e2e8f0;
        color: #1e293b;
    }

    .agm-side-tabs .nav-link.active {
        background: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .agm-side-tabs .nav-link.active .badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.35) !important;
    }
</style>
@endpush

@section('content')

@php
    $sesi = $mesyuarat->sesi;
    $bil1 = $mesyuarat->bilangan === 1;
    $pusingan = $mesyuarat->pengesahan->first();
    [$lbl, $cls, $ikon] = $mesyuarat->labelStatusPengesahan();

    $itemSenarai = $mesyuarat->itemPengesahan();
    $jumlahItem = count($itemSenarai);
    $jumlahLulus = collect($itemSenarai)->filter(fn ($it) => $pusingan?->status($it) === 'DILULUSKAN')->count();
    $jumlahTolak = collect($itemSenarai)->filter(fn ($it) => $pusingan?->status($it) === 'DITOLAK')->count();
    $peratusLulus = $jumlahItem > 0 ? (int) round(($jumlahLulus / $jumlahItem) * 100) : 0;

    $senaraiPertukaran = $semuaPertukaran ?? collect();
    $bilPegawaiSelesai = $senaraiPertukaran->where('status', 'DITERIMA')->count();
    $bilPegawaiMenunggu = $senaraiPertukaran->where('status', 'MENUNGGU')->count();
    $bilAjkSesi = \App\Models\SurauCommittee::where('agm_sesi_id', $mesyuarat->agm_sesi_id)->count();

    $badgeItem = fn (?string $st) => match ($st) {
        'DILULUSKAN' => ['Diluluskan', 'bg-success-subtle text-success border border-success-subtle', 'fa-circle-check'],
        'DITOLAK'    => ['Perlu Pembetulan', 'bg-danger-subtle text-danger border border-danger-subtle', 'fa-circle-xmark'],
        'MENUNGGU'   => ['Menunggu Semakan', 'bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'fa-clock'],
        default      => ['-', 'bg-light text-secondary border', 'fa-minus'],
    };

    $statusAccent = match ($mesyuarat->status_pengesahan) {
        'DISAHKAN'         => ['color' => '#15803d', 'bg' => '#f0fdf4', 'border' => '#bbf7d0', 'pill' => 'bg-success text-white'],
        'PERLU_PEMBETULAN' => ['color' => '#b91c1c', 'bg' => '#fef2f2', 'border' => '#fecaca', 'pill' => 'bg-danger text-white'],
        default            => ['color' => '#b45309', 'bg' => '#fffbeb', 'border' => '#fde68a', 'pill' => 'bg-warning text-dark'],
    };

    $belumDibetulkan = $mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN'
        ? $mesyuarat->itemBelumDibetulkan()
        : [];
    $urlBetul = $mesyuarat->isBawaKeHadapan()
        ? route('surau.jawatankuasa.edit')
        : route('surau.agm.keputusan.index', $mesyuarat);
@endphp

<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">

    @include('surau._pemilih')

    {{-- ── 1. HERO BANNER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid {{ $mesyuarat->isBawaKeHadapan() ? 'fa-users-gear' : 'fa-stamp' }} me-1"></i>
                    {{ $mesyuarat->isBawaKeHadapan() ? 'PENGESAHAN AJK PENGGAL SEMASA (SURAU SEDIA ADA)' : 'STATUS PENGESAHAN JAWI' }}
                </span>
                <span class="badge {{ $statusAccent['pill'] }} fw-bold shadow-sm" style="font-size: 0.72rem;">
                    <i class="fa-solid {{ $ikon }} me-1"></i> {{ strtoupper($lbl) }}
                </span>
                @if($pusingan && $pusingan->pusingan > 1)
                    <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem;">
                        Pusingan {{ $pusingan->pusingan }}
                    </span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">
                @if($mesyuarat->isBawaKeHadapan())
                    Pendaftaran AJK Penggal Semasa &mdash; Sesi {{ $sesi->label }}
                @else
                    Mesyuarat AGM Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &mdash; Sesi {{ $sesi->label }}
                @endif
            </h4>
            <div class="small text-white-50">
                <strong class="text-white">{{ $surau->nama_surau }}</strong>
                @if($surau->no_rujukan_jawi)
                    &nbsp;&bull;&nbsp; No. Rujukan: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi }}</strong>
                @endif
                @unless($mesyuarat->isBawaKeHadapan())
                    &nbsp;&bull;&nbsp; Tarikh Mesyuarat: <strong class="text-white">{{ $mesyuarat->tarikhMelayu() }}</strong>
                @endunless
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($mesyuarat->isBawaKeHadapan())
                <a href="{{ route('surau.jawatankuasa.edit') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                    <i class="fa-solid fa-users me-1.5 text-muted"></i> Jawatankuasa Surau
                </a>
            @else
                <a href="{{ route('surau.agm.keputusan.index', $mesyuarat) }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                    <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Keputusan Mesyuarat
                </a>
            @endif
            <a href="{{ route('surau.agm.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-list me-1.5 text-muted"></i> Senarai AGM
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($mesyuarat->bolehCetakPentauliahan())
                <a href="{{ route('surau.agm.pengesahan.surat', $mesyuarat) }}" target="_blank" class="btn btn-success btn-sm fw-bold px-3 py-1.5 shadow-sm">
                    <i class="fa-solid fa-print me-1"></i> Cetak Surat Pentauliahan
                </a>
            @elseif($mesyuarat->isBawaKeHadapan() && $mesyuarat->status_pengesahan === 'DISAHKAN' && $mesyuarat->adaSuratPentauliahanLama())
                <a href="{{ route('surau.agm.surat-pentauliahan-lama', $mesyuarat) }}" target="_blank" class="btn btn-success btn-sm fw-bold px-3 py-1.5 shadow-sm">
                    <i class="fa-solid fa-file-pdf me-1"></i> Lihat Surat Pentauliahan
                </a>
            @endif
        </div>
    </div>

    @unless($mesyuarat->isBawaKeHadapan())
        @include('surau.agm._langkah', ['aktif' => 5])
    @endunless

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2. BAR 4 KAD RINGKASAN EKSEKUTIF ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: {{ $statusAccent['bg'] }}; color: {{ $statusAccent['color'] }}; border: 1px solid {{ $statusAccent['border'] }};">
                        <i class="fa-solid {{ $ikon }}"></i>
                    </span>
                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                        Pusingan {{ $pusingan?->pusingan ?? 1 }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Status Pengesahan</div>
                <div class="fw-bold mt-1" style="font-size: 1rem; color: {{ $statusAccent['color'] }};">{{ $lbl }}</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                    {{ $pusingan?->disemak_at ? 'Disemak ' . $pusingan->disemak_at->format('d/m/Y') : 'Dalam giliran semakan JAWI' }}
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-list-check"></i>
                    </span>
                    <span class="badge rounded-pill tabular-nums {{ $jumlahLulus === $jumlahItem && $jumlahItem > 0 ? 'bg-success-subtle text-success border border-success-subtle' : ($jumlahTolak > 0 ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-light text-secondary border') }}" style="font-size: 0.68rem;">
                        {{ $peratusLulus }}%
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Kemajuan Semakan Item</div>
                <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1rem;">
                    {{ $jumlahLulus }} / {{ $jumlahItem }} Item Diluluskan
                </div>
                <div class="progress mt-2" style="height: 5px; background-color: #e2e8f0;">
                    <div class="progress-bar {{ $jumlahTolak > 0 ? 'bg-danger' : 'bg-success' }}" role="progressbar" style="width: {{ $peratusLulus }}%;"></div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: #f8fafc; color: #334155; border: 1px solid #e2e8f0;">
                        <i class="fa-regular fa-paper-plane"></i>
                    </span>
                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                        Sesi {{ $sesi->label }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Tarikh Penghantaran</div>
                <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1rem;">
                    {{ $pusingan?->dihantar_at?->format('d/m/Y') ?? '-' }}
                </div>
                <div class="text-muted text-truncate mt-0.5" style="font-size: 0.74rem;" title="{{ $pusingan?->penghantar?->name ?? '-' }}">
                    Oleh: {{ $pusingan?->penghantar?->name ?? '-' }}
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="agm-kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                        <i class="fa-solid {{ $bil1 ? 'fa-user-shield' : 'fa-file-circle-check' }}"></i>
                    </span>
                    @if($bil1 && $senaraiPertukaran->isNotEmpty())
                        <span class="badge {{ $bilPegawaiMenunggu > 0 ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success-subtle text-success border border-success-subtle' }}" style="font-size: 0.68rem;">
                            {{ $bilPegawaiMenunggu > 0 ? $bilPegawaiMenunggu . ' Menunggu' : 'Selesai' }}
                        </span>
                    @else
                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                            {{ $bil1 ? $bilAjkSesi . ' AJK' : 'Bil. ' . $mesyuarat->bilangan }}
                        </span>
                    @endif
                </div>
                <div class="text-muted small fw-semibold">{{ $bil1 ? 'Pegawai Sistem & AJK' : 'Pegawai Penyemak JAWI' }}</div>
                <div class="fw-bold text-dark mt-1 text-truncate" style="font-size: 1rem;">
                    @if($bil1)
                        @if($senaraiPertukaran->isNotEmpty())
                            {{ $bilPegawaiSelesai }} / {{ $senaraiPertukaran->count() }} Setuju Terima
                        @elseif($mesyuarat->status_pengesahan === 'DISAHKAN')
                            Pentadbir Dikekalkan
                        @else
                            {{ $bilAjkSesi }} Ahli Jawatankuasa
                        @endif
                    @else
                        {{ $pusingan?->penyemak?->name ?? 'Menunggu JAWI' }}
                    @endif
                </div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                    @if($bil1)
                        {{ $mesyuarat->status_pengesahan === 'DISAHKAN' ? 'Pelantikan sesi ' . $sesi->label . ' aktif' : 'Serah tugas dibuka selepas disahkan' }}
                    @else
                        {{ $pusingan?->disemak_at ? $pusingan->disemak_at->format('d/m/Y g:i A') : 'Belum disemak' }}
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR 2 KOLUM KORPORAT (KIRI 8: BUTIRAN | KANAN 4: KEPUTUSAN & SEJARAH STICKY) ── --}}
    <div class="row g-4 align-items-start">

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PANEL KIRI (8 KOLUM): SURAT, SEMAKAN ITEM & SERAH TUGAS           --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8 d-flex flex-column gap-4">

            {{-- A. KAD SURAT PENTAULIAHAN AJK (JIKA LAYAK) --}}
            @if($mesyuarat->bolehCetakPentauliahan())
                <div class="agm-corp-card overflow-hidden" style="border-left: 4px solid #15803d !important;">
                    <div class="p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d;">
                                <i class="fa-solid fa-file-signature fa-lg"></i>
                            </div>
                            <div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle mb-1" style="font-size: 0.68rem;">
                                    <i class="fa-solid fa-award me-1"></i> DOKUMEN RASMI JAWI
                                </span>
                                <h6 class="fw-bold text-dark mb-1">Surat Pentauliahan Anggota Jawatankuasa</h6>
                                <p class="text-muted small mb-0">
                                    Surat pelantikan rasmi AJK bagi <strong>Sesi {{ $sesi->label }}</strong> daripada JAWI beserta lampiran senarai penuh AJK.
                                </p>
                                @if($mesyuarat->surat_no_rujukan)
                                    <div class="mt-2 d-flex flex-wrap gap-2 small">
                                        <span class="badge bg-light text-dark border font-monospace">Ruj.: {{ $mesyuarat->surat_no_rujukan }}</span>
                                        @if($mesyuarat->surat_tarikh)
                                            <span class="badge bg-light text-secondary border">Tarikh: {{ $mesyuarat->surat_tarikh->format('d/m/Y') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('surau.agm.pengesahan.surat', $mesyuarat) }}" target="_blank" class="btn btn-success fw-bold px-4 py-2 flex-shrink-0 shadow-sm">
                            <i class="fa-solid fa-print me-1.5"></i> Cetak Surat Pentauliahan
                        </a>
                    </div>
                </div>
            @elseif($mesyuarat->isBawaKeHadapan() && $mesyuarat->status_pengesahan === 'DISAHKAN' && (int) $sesi->tahun_tamat <= now()->year)
                <div class="agm-corp-card overflow-hidden" style="border-left: 4px solid #d97706 !important; background-color: #fffbeb;">
                    <div class="p-3 p-md-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div class="small">
                            <div class="fw-bold text-warning-emphasis mb-1">
                                <i class="fa-solid fa-triangle-exclamation me-1.5"></i> Tempoh Penggal {{ $sesi->label }} Tamat Tahun Ini ({{ now()->year }})
                            </div>
                            <span class="text-secondary">
                                Sila adakan <strong>Mesyuarat AGM Bil. 1</strong> bagi pelantikan AJK penggal baharu (<strong>{{ now()->year }}/{{ now()->year + 2 }}</strong>) mengikut aliran penuh AGM.
                            </span>
                        </div>
                        <a href="{{ route('surau.agm.create') }}" class="btn btn-warning fw-bold text-nowrap px-3 flex-shrink-0">
                            <i class="fa-solid fa-calendar-plus me-1"></i> Rekod AGM Bil. 1 Baharu
                        </a>
                    </div>
                </div>
            @endif

            {{-- B. TAB KORPORAT: STATUS SEMAKAN ITEM & SERAH TUGAS PEGAWAI SISTEM --}}
            @php
                $adaTabSerahTugas = $bil1 && ($mesyuarat->status_pengesahan === 'DISAHKAN' || $senaraiPertukaran->isNotEmpty());
                $tabAktifSerah = $adaTabSerahTugas && request('tab') === 'serah-tugas';
            @endphp
            <div class="agm-corp-card overflow-hidden">
                @if($adaTabSerahTugas)
                    <ul class="nav nav-tabs agm-corp-tabs" id="tabPengesahanSurau" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ !$tabAktifSerah ? 'active' : '' }} d-inline-flex align-items-center gap-2"
                                    id="tab-semakan-item-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-semakan-item"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-semakan-item"
                                    aria-selected="{{ !$tabAktifSerah ? 'true' : 'false' }}">
                                <i class="fa-solid fa-clipboard-check"></i>
                                <span>Status Semakan Item</span>
                                <span class="badge rounded-pill tabular-nums {{ $jumlahLulus === $jumlahItem && $jumlahItem > 0 ? 'bg-success-subtle text-success border border-success-subtle' : ($jumlahTolak > 0 ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-light text-secondary border') }}" style="font-size: 0.68rem;">
                                    {{ $jumlahLulus }}/{{ $jumlahItem }}
                                </span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $tabAktifSerah ? 'active' : '' }} d-inline-flex align-items-center gap-2"
                                    id="tab-serah-tugas-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-serah-tugas"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-serah-tugas"
                                    aria-selected="{{ $tabAktifSerah ? 'true' : 'false' }}">
                                <i class="fa-solid fa-user-shield"></i>
                                <span>Serah Tugas &amp; Pegawai Sistem</span>
                                @if($senaraiPertukaran->isNotEmpty())
                                    <span class="badge rounded-pill tabular-nums {{ $bilPegawaiMenunggu > 0 ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success-subtle text-success border border-success-subtle' }}" style="font-size: 0.68rem;">
                                        {{ $bilPegawaiMenunggu > 0 ? $bilPegawaiMenunggu . ' Menunggu' : $bilPegawaiSelesai . '/' . $senaraiPertukaran->count() . ' Selesai' }}
                                    </span>
                                @else
                                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">
                                        Dikekalkan
                                    </span>
                                @endif
                            </button>
                        </li>
                    </ul>
                @else
                    <div class="agm-corp-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.94rem;">
                                <i class="fa-solid fa-clipboard-check text-primary me-2"></i>Status Semakan Item oleh Pentadbir JAWI
                            </h6>
                            <div class="text-muted" style="font-size: 0.76rem;">
                                Setiap komponen dokumen dan rekod yang dihantar disemak secara berasingan oleh JAWI.
                            </div>
                        </div>
                        <span class="badge bg-light text-dark border tabular-nums" style="font-size: 0.72rem;">
                            {{ $jumlahLulus }}/{{ $jumlahItem }} Diluluskan
                        </span>
                    </div>
                @endif

                <div class="tab-content">
                    {{-- TAB 1: STATUS SEMAKAN ITEM --}}
                    <div class="tab-pane fade {{ !$tabAktifSerah ? 'show active' : '' }}" id="tab-semakan-item" role="tabpanel" aria-labelledby="tab-semakan-item-btn">
                        @if($adaTabSerahTugas)
                            <div class="px-4 py-2.5 border-bottom bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="text-muted" style="font-size: 0.76rem;">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>Setiap komponen dokumen dan rekod yang dihantar disemak secara berasingan oleh Pentadbir JAWI.
                                </span>
                                <span class="badge bg-white text-dark border tabular-nums" style="font-size: 0.7rem;">
                                    {{ $jumlahLulus }}/{{ $jumlahItem }} Diluluskan
                                </span>
                            </div>
                        @endif

                        <div>
                            @foreach($itemSenarai as $item)
                                @php
                                    $dibetulkan = $mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN' && $pusingan->telahDibetulkan($item);
                                    [$bl, $bc, $bi] = $dibetulkan
                                        ? ['Dibetulkan — Belum Dihantar', 'bg-info-subtle text-info-emphasis border border-info-subtle', 'fa-pen-to-square']
                                        : $badgeItem($pusingan->status($item));
                                    $catatan = $pusingan->catatan($item);
                                    $ikonItem = [
                                        'minit'            => 'fa-file-lines',
                                        'laporan_kewangan' => 'fa-file-invoice-dollar',
                                        'ajk'              => 'fa-sitemap',
                                        'pentadbir'        => 'fa-user-shield',
                                    ][$item] ?? 'fa-file';
                                @endphp
                                <div class="agm-item-row">
                                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-2.5">
                                        <div class="d-flex align-items-start gap-3">
                                            <span class="agm-item-icon">
                                                <i class="fa-solid {{ $ikonItem }}"></i>
                                            </span>
                                            <div>
                                                <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                                                    {{ $mesyuarat->labelItemPengesahan($item) }}
                                                </div>
                                                <div class="small text-muted mt-1">
                                                    @switch($item)
                                                        @case('minit')
                                                            @if($mesyuarat->isBawaKeHadapan() && $mesyuarat->adaSuratPentauliahanLama())
                                                                <a href="{{ route('surau.agm.surat-pentauliahan-lama', $mesyuarat) }}" target="_blank" class="btn btn-sm btn-outline-danger py-0.5 px-2.5 fw-semibold" style="font-size: 0.76rem;">
                                                                    <i class="fa-solid fa-file-pdf me-1"></i>Lihat Surat Pentauliahan Sedia Ada (PDF)
                                                                </a>
                                                            @elseif($mesyuarat->minit_path)
                                                                <a href="{{ Storage::url($mesyuarat->minit_path) }}" target="_blank" class="btn btn-sm btn-outline-danger py-0.5 px-2.5 fw-semibold" style="font-size: 0.76rem;">
                                                                    <i class="fa-solid fa-file-pdf me-1"></i>Lihat Minit Mesyuarat (PDF)
                                                                </a>
                                                            @else
                                                                <span>Tiada fail dilampirkan</span>
                                                            @endif
                                                            @break
                                                        @case('laporan_kewangan')
                                                            @if($mesyuarat->laporan_kewangan_path)
                                                                <a href="{{ Storage::url($mesyuarat->laporan_kewangan_path) }}" target="_blank" class="btn btn-sm btn-outline-danger py-0.5 px-2.5 fw-semibold" style="font-size: 0.76rem;">
                                                                    <i class="fa-solid fa-file-pdf me-1"></i>Lihat Laporan Kewangan (PDF)
                                                                </a>
                                                            @else
                                                                <span>Tiada fail dilampirkan</span>
                                                            @endif
                                                            @break
                                                        @case('ajk')
                                                            <span class="badge bg-light text-dark border fw-semibold me-1">{{ $bilAjkSesi }} orang AJK</span>
                                                            <span>Direkodkan bagi Sesi {{ $sesi->label }}</span>
                                                            @break
                                                        @case('pentadbir')
                                                            @if($pusingan->pentadbir_pilihan === 'KEKAL')
                                                                <i class="fa-solid fa-user-check text-success me-1"></i>
                                                                Kekalkan pentadbir semasa: <strong class="text-dark">{{ $surau->user?->name ?? 'Pentadbir semasa' }}</strong>
                                                            @else
                                                                <i class="fa-solid fa-user-plus text-primary me-1"></i>
                                                                Calon baharu: <strong class="text-dark">{{ $pusingan->pentadbir_calon['nama'] ?? '-' }}</strong>
                                                                @if(!empty($pusingan->pentadbir_calon['jawatan']))
                                                                    ({{ $pusingan->pentadbir_calon['jawatan'] }})
                                                                @endif
                                                            @endif
                                                            @break
                                                    @endswitch
                                                </div>
                                            </div>
                                        </div>

                                        <span class="badge {{ $bc }} px-2.5 py-1.5 flex-shrink-0 align-self-start" style="font-size: 0.73rem;">
                                            <i class="fa-solid {{ $bi }} me-1"></i>{{ $bl }}
                                        </span>
                                    </div>

                                    @if($catatan)
                                        <div class="mt-2.5 ms-sm-5 ps-sm-2">
                                            <div class="small p-2.5 rounded-3 border {{ $pusingan->status($item) === 'DITOLAK' && !$dibetulkan ? 'bg-danger-subtle border-danger-subtle text-danger-emphasis' : 'bg-light border-secondary-subtle text-secondary' }}" style="font-size: 0.8rem;">
                                                <i class="fa-solid fa-comment-dots me-1.5"></i><strong>Catatan Pentadbir JAWI:</strong> {{ $catatan }}
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- TAB 2: SERAH TUGAS & PELANTIKAN PEGAWAI SISTEM --}}
                    @if($adaTabSerahTugas)
                        <div class="tab-pane fade {{ $tabAktifSerah ? 'show active' : '' }}" id="tab-serah-tugas" role="tabpanel" aria-labelledby="tab-serah-tugas-btn">
                            <div class="px-4 py-2.5 border-bottom bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="text-muted" style="font-size: 0.76rem;">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>Permintaan serah tugas dihantar kepada pegawai baharu selepas JAWI mengesahkan keputusan. Pemegang jawatan semasa kekal mempunyai akses sehingga calon menekan <strong>Setuju Terima</strong>.
                                </span>
                                @if($senaraiPertukaran->isNotEmpty())
                                    <span class="badge bg-white text-dark border tabular-nums" style="font-size: 0.7rem;">
                                        {{ $bilPegawaiSelesai }}/{{ $senaraiPertukaran->count() }} Selesai
                                    </span>
                                @endif
                            </div>

                            <div class="p-3 p-md-4 small">
                                @if($mesyuarat->status_pengesahan === 'DISAHKAN' && $pusingan->pentadbir_pilihan === 'KEKAL' && $senaraiPertukaran->isEmpty())
                                    <div class="d-flex align-items-center gap-2.5 p-3 rounded-3 border" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                                        <i class="fa-solid fa-circle-check text-success fa-lg"></i>
                                        <div>
                                            <div class="fw-bold text-dark">Tiada Pertukaran Pegawai Sistem</div>
                                            <div class="text-muted">Pentadbir Surau semasa (<strong>{{ $surau->user?->name }}</strong>) dikekalkan bagi Sesi {{ $sesi->label }}.</div>
                                        </div>
                                    </div>
                                @elseif($senaraiPertukaran->isNotEmpty())
                                    <div class="d-flex flex-column gap-3">
                                        @foreach($senaraiPertukaran as $itemPertukaran)
                                            @php
                                                $tamat = $itemPertukaran->status === 'MENUNGGU' && $itemPertukaran->telahTamat();
                                                [$pl, $pc, $pi] = match (true) {
                                                    $tamat                                  => ['Tamat Tempoh', 'bg-danger-subtle text-danger border border-danger-subtle', 'fa-hourglass-end'],
                                                    $itemPertukaran->status === 'MENUNGGU'  => ['Menunggu Setuju Terima', 'bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'fa-clock'],
                                                    $itemPertukaran->status === 'DITERIMA'  => ['Setuju Terima Selesai', 'bg-success-subtle text-success border border-success-subtle', 'fa-circle-check'],
                                                    $itemPertukaran->status === 'DITOLAK'   => ['Ditolak oleh Calon', 'bg-danger-subtle text-danger border border-danger-subtle', 'fa-circle-xmark'],
                                                    default                                 => ['Dibatalkan', 'bg-light text-secondary border', 'fa-ban'],
                                                };
                                                $singkatan = collect(explode(' ', trim((string) $itemPertukaran->calon_nama)))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                                    ->implode('') ?: 'AJ';
                                            @endphp
                                            <div class="p-3 rounded-3 border bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3" style="border-color: #e2e8f0 !important;">
                                                <div class="d-flex align-items-start gap-3 min-w-0">
                                                    <span class="agm-avatar-circle">{{ $singkatan }}</span>
                                                    <div class="min-w-0">
                                                        <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">
                                                                {{ $itemPertukaran->labelPerananSistem() }}
                                                            </span>
                                                            <span class="badge {{ $pc }}" style="font-size: 0.7rem;">
                                                                <i class="fa-solid {{ $pi }} me-1"></i>{{ $pl }}
                                                            </span>
                                                        </div>
                                                        <div class="fw-bold text-dark">
                                                            {{ $itemPertukaran->calon_nama }}
                                                            @if($itemPertukaran->calon_jawatan)
                                                                <span class="fw-normal text-muted">({{ $itemPertukaran->calon_jawatan }})</span>
                                                            @endif
                                                        </div>
                                                        <div class="text-muted mt-0.5" style="font-size: 0.78rem;">
                                                            <i class="fa-regular fa-envelope me-1"></i>{{ $itemPertukaran->calon_email }}
                                                            @if($itemPertukaran->dari)
                                                                &nbsp;&bull;&nbsp; Menggantikan <strong class="text-dark">{{ $itemPertukaran->dari->name }}</strong>
                                                            @endif
                                                        </div>

                                                        @if($itemPertukaran->status === 'MENUNGGU')
                                                            <div class="mt-1.5 text-muted" style="font-size: 0.76rem;">
                                                                @if(!$itemPertukaran->kepada)
                                                                    <span class="text-danger fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Akaun calon tidak ditemui</span>
                                                                @elseif(!$itemPertukaran->akaunDiaktifkan())
                                                                    <i class="fa-solid fa-envelope-open-text text-primary me-1"></i>Akaun baharu &mdash; menunggu calon mengaktifkan akaun &amp; setuju terima
                                                                @else
                                                                    <i class="fa-solid fa-user-check text-primary me-1"></i>Akaun berdaftar &mdash; menunggu calon log masuk dan klik Setuju Terima
                                                                @endif
                                                            </div>
                                                            <div class="text-muted mt-0.5" style="font-size: 0.75rem;">
                                                                Dihantar {{ $itemPertukaran->updated_at->format('d/m/Y g:i A') }} &bull;
                                                                @if($tamat)
                                                                    <span class="text-danger fw-semibold">Permintaan telah tamat tempoh</span>
                                                                @else
                                                                    Sah sehingga {{ $itemPertukaran->tamat_at?->format('d/m/Y g:i A') }}
                                                                @endif
                                                            </div>
                                                        @elseif($itemPertukaran->diputuskan_at)
                                                            <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                                                <i class="fa-regular fa-clock me-1"></i>{{ $pl }} pada {{ $itemPertukaran->diputuskan_at->format('d/m/Y g:i A') }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                                    @if($itemPertukaran->status === 'MENUNGGU')
                                                        <form action="{{ route('surau.agm.pengesahan.hantarSemulaSerahTugas', $mesyuarat) }}" method="POST" class="m-0">
                                                            @csrf
                                                            <input type="hidden" name="pertukaran_id" value="{{ $itemPertukaran->id }}">
                                                            <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">
                                                                <i class="fa-solid fa-paper-plane me-1"></i> Hantar Semula E-mel
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if($itemPertukaran->adakahPentadbirSurau() && $bolehPilihSemula)
                                                        <form action="{{ route('surau.agm.pengesahan.pilihSemula', $mesyuarat) }}" method="POST" class="form-sahkan m-0"
                                                              data-tajuk="Pilih Semula Pentadbir Surau?"
                                                              data-teks="{{ $itemPertukaran->status === 'MENUNGGU' ? 'Permintaan serah tugas kepada ' . $itemPertukaran->calon_nama . ' akan dibatalkan. ' : '' }}Anda perlu memilih Pentadbir Surau semula dan menghantar untuk pengesahan JAWI.">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                                                                <i class="fa-solid fa-rotate-left me-1"></i> {{ $itemPertukaran->status === 'MENUNGGU' ? 'Batal & Pilih Semula' : 'Pilih Semula' }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif($bolehPilihSemula)
                                    <div class="d-flex justify-content-between align-items-center gap-2 p-3 rounded-3 border bg-light">
                                        <span class="text-muted">Tiada permintaan serah tugas ditemui.</span>
                                        <form action="{{ route('surau.agm.pengesahan.pilihSemula', $mesyuarat) }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                                                <i class="fa-solid fa-rotate-left me-1"></i> Pilih Semula
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PANEL KANAN (4 KOLUM STICKY BERTAB): TINDAKAN, SEJARAH & PAUTAN   --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4">
            <div class="position-sticky" style="top: 1.25rem;">
                <div class="agm-corp-card overflow-hidden">
                    <div class="p-2.5 border-bottom bg-white">
                        <ul class="nav nav-pills nav-fill agm-side-tabs" id="tabPanelKananPengesahan" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-tindakan-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-tindakan"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-tindakan"
                                        aria-selected="true">
                                    <i class="fa-solid fa-compass"></i>
                                    <span>Tindakan</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-sejarah-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-sejarah"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-sejarah"
                                        aria-selected="false">
                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                    <span>Sejarah</span>
                                    <span class="badge rounded-pill bg-white text-secondary border tabular-nums" style="font-size: 0.65rem; padding: 0.18rem 0.42rem;">
                                        {{ $mesyuarat->pengesahan->count() }}
                                    </span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-pautan-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-pautan"
                                        aria-selected="false">
                                    <i class="fa-solid fa-link"></i>
                                    <span>Pautan</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content">
                        {{-- TAB KANAN 1: RINGKASAN STATUS & TINDAKAN SETERUSNYA --}}
                        <div class="tab-pane fade show active p-3 small" id="side-tindakan" role="tabpanel" aria-labelledby="side-tindakan-btn">
                            <div class="d-flex justify-content-between align-items-center pb-2.5 mb-2.5 border-bottom">
                                <span class="fw-bold text-dark">Status Semasa</span>
                                <span class="badge {{ $statusAccent['pill'] }}" style="font-size: 0.68rem;">{{ $lbl }}</span>
                            </div>

                            <div class="d-flex flex-column gap-2 pb-3 mb-3 border-bottom">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="text-muted">Dihantar Oleh</span>
                                    <strong class="text-dark text-end">{{ $pusingan?->penghantar?->name ?? '-' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="text-muted">Tarikh Hantar</span>
                                    <span class="text-dark tabular-nums">{{ $pusingan?->dihantar_at?->format('d/m/Y g:i A') ?? '-' }}</span>
                                </div>
                                @if($pusingan?->disemak_at)
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="text-muted">Disemak Oleh</span>
                                        <strong class="text-dark text-end">{{ $pusingan->penyemak?->name ?? 'Pentadbir JAWI' }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="text-muted">Tarikh Semak</span>
                                        <span class="text-dark tabular-nums">{{ $pusingan->disemak_at->format('d/m/Y g:i A') }}</span>
                                    </div>
                                @endif
                            </div>

                            @if($mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN')
                                <div class="p-3 rounded-3 border mb-3" style="background-color: #fef2f2; border-color: #fecaca !important;">
                                    <div class="fw-bold text-danger mb-1">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>Tindakan Pembetulan Diperlukan
                                    </div>
                                    <div class="text-secondary" style="font-size: 0.78rem; line-height: 1.45;">
                                        Sila semak catatan JAWI pada item yang ditolak di sebelah kiri, buat pembetulan dan hantar semula untuk semakan.
                                    </div>
                                </div>

                                @if($belumDibetulkan || $mesyuarat->isBawaKeHadapan())
                                    <a href="{{ $urlBetul }}" class="btn btn-danger fw-bold w-100 py-2 shadow-sm">
                                        <i class="fa-solid fa-pen-to-square me-1.5"></i> Betulkan &amp; Hantar Semula
                                    </a>
                                    @if($belumDibetulkan)
                                        <div class="text-center text-muted mt-1.5" style="font-size: 0.74rem;">
                                            {{ count($belumDibetulkan) }} item masih perlu dibetulkan
                                        </div>
                                    @endif
                                @else
                                    <a href="{{ route('surau.agm.keputusan.index', $mesyuarat) }}#hantar" class="btn btn-success fw-bold w-100 py-2 shadow-sm">
                                        <i class="fa-solid fa-paper-plane me-1.5"></i> Hantar Semula ke JAWI
                                    </a>
                                    <div class="text-center text-success fw-semibold mt-1.5" style="font-size: 0.74rem;">
                                        <i class="fa-solid fa-check me-1"></i>Semua pembetulan telah dibuat
                                    </div>
                                @endif
                            @elseif($mesyuarat->status_pengesahan === 'DISAHKAN')
                                <div class="p-3 rounded-3 border" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                                    <div class="fw-bold text-success mb-1">
                                        <i class="fa-solid fa-circle-check me-1"></i>Pengesahan JAWI Selesai
                                    </div>
                                    <div class="text-secondary" style="font-size: 0.78rem; line-height: 1.45;">
                                        @if($mesyuarat->bolehCetakPentauliahan())
                                            Keputusan mesyuarat telah diluluskan. Anda boleh mencetak <strong>Surat Pentauliahan AJK</strong> rasmi pada bila-bila masa.
                                        @elseif($mesyuarat->isBawaKeHadapan())
                                            Rekod AJK penggal semasa telah disahkan oleh JAWI. Semua pegawai sistem boleh mengakses modul kewangan dan AGM.
                                        @else
                                            Keputusan mesyuarat dan laporan kewangan telah disahkan sepenuhnya oleh Pentadbir JAWI.
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="p-3 rounded-3 border" style="background-color: #fffbeb; border-color: #fde68a !important;">
                                    <div class="fw-bold text-warning-emphasis mb-1">
                                        <i class="fa-solid fa-clock me-1"></i>Menunggu Semakan Pentadbir JAWI
                                    </div>
                                    <div class="text-secondary" style="font-size: 0.78rem; line-height: 1.45;">
                                        Penghantaran anda telah diterima. Notifikasi e-mel akan dihantar secara automatik sebaik sahaja JAWI melengkapkan semakan.
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB KANAN 2: SEJARAH PUSINGAN PENGESAHAN --}}
                        <div class="tab-pane fade p-3 small" id="side-sejarah" role="tabpanel" aria-labelledby="side-sejarah-btn">
                            <div class="d-flex justify-content-between align-items-center pb-2.5 mb-3 border-bottom">
                                <span class="fw-bold text-dark">Sejarah Pusingan Pengesahan</span>
                                <span class="badge bg-light text-secondary border tabular-nums" style="font-size: 0.68rem;">
                                    {{ $mesyuarat->pengesahan->count() }} Pusingan
                                </span>
                            </div>

                            @if($mesyuarat->pengesahan->isNotEmpty())
                                <div class="agm-timeline">
                                    @foreach($mesyuarat->pengesahan as $p)
                                        @php
                                            $adaTolakP = collect($itemSenarai)->contains(fn ($it) => $p->status($it) === 'DITOLAK');
                                            $semuaLulusP = collect($itemSenarai)->every(fn ($it) => $p->status($it) === 'DILULUSKAN');
                                            $dotColor = $semuaLulusP ? '#16a34a' : ($adaTolakP ? '#dc2626' : '#d97706');
                                        @endphp
                                        <div class="agm-timeline-item">
                                            <span class="agm-timeline-dot" style="background-color: {{ $dotColor }};"></span>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="fw-bold text-dark">Pusingan {{ $p->pusingan }}</span>
                                                <span class="text-muted tabular-nums" style="font-size: 0.72rem;">
                                                    {{ $p->dihantar_at?->format('d/m/Y g:i A') }}
                                                </span>
                                            </div>
                                            <div class="d-flex flex-wrap gap-1 mb-1.5">
                                                @foreach($itemSenarai as $item)
                                                    @php [$blP, $bcP] = $badgeItem($p->status($item)); @endphp
                                                    <span class="badge {{ $bcP }}" style="font-size: 0.66rem;" @if($p->catatan($item)) title="{{ $p->catatan($item) }}" @endif>
                                                        {{ \Illuminate\Support\Str::limit($mesyuarat->labelItemPengesahan($item), 18) }}: {{ $blP }}
                                                    </span>
                                                @endforeach
                                            </div>
                                            @if($p->disemak_at)
                                                <div class="text-muted" style="font-size: 0.72rem;">
                                                    <i class="fa-solid fa-user-check me-1"></i>Disemak {{ $p->disemak_at->format('d/m/Y g:i A') }}
                                                    @if($p->penyemak?->name) &bull; {{ $p->penyemak->name }} @endif
                                                </div>
                                            @else
                                                <div class="text-warning-emphasis" style="font-size: 0.72rem;">
                                                    <i class="fa-regular fa-clock me-1"></i>Belum disemak JAWI
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center text-muted py-3">Tiada rekod pusingan pengesahan.</div>
                            @endif
                        </div>

                        {{-- TAB KANAN 3: PAUTAN PANTAS --}}
                        <div class="tab-pane fade small" id="side-pautan" role="tabpanel" aria-labelledby="side-pautan-btn">
                            <div class="list-group list-group-flush rounded-bottom">
                                @if($mesyuarat->isBawaKeHadapan())
                                    <a href="{{ route('surau.jawatankuasa.edit') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-users text-primary me-2"></i>Maklumat Jawatankuasa Surau</span>
                                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                @else
                                    <a href="{{ route('surau.agm.keputusan.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-file-lines text-primary me-2"></i>Keputusan Mesyuarat AGM</span>
                                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                @endif
                                <a href="{{ route('surau.agm.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-people-roof text-primary me-2"></i>Senarai Mesyuarat AGM</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('dashboard') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-gauge-high text-primary me-2"></i>Kembali ke Dashboard</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.form-sahkan').forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (typeof Swal === 'undefined') { if (confirm(form.dataset.tajuk)) form.submit(); return; }
            Swal.fire({
                icon: 'question',
                title: form.dataset.tajuk,
                text: form.dataset.teks,
                showCancelButton: true,
                confirmButtonText: 'Ya, Teruskan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1e40af',
                reverseButtons: true
            }).then(r => {
                if (r.isConfirmed) form.submit();
            });
        });
    });
});
</script>

@endsection
