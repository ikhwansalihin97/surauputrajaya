@extends('layouts.app')

@push('styles')
<style>
    .ajk-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .ajk-kpi-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.95rem 1.1rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }

    .ajk-kpi-card.is-clickable {
        cursor: pointer;
    }

    .ajk-kpi-card.is-clickable:hover {
        border-color: #bfdbfe;
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.07);
        transform: translateY(-1px);
    }

    .ajk-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .exec-member-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.7rem;
        padding: 1rem 1.1rem;
        height: 100%;
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .exec-member-card:hover {
        border-color: #bfdbfe;
        box-shadow: 0 4px 14px rgba(30, 58, 138, 0.06);
    }

    .exec-avatar {
        width: 42px;
        height: 42px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.88rem;
        letter-spacing: 0.02em;
        flex-shrink: 0;
    }

    .ajk-corp-tabs {
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.6rem 1.25rem 0;
        gap: 0.35rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .ajk-corp-tabs .nav-link {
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

    .ajk-corp-tabs .nav-link:hover:not(.active) {
        color: #1e3a8a;
        background: rgba(30, 58, 138, 0.04);
    }

    .ajk-corp-tabs .nav-link.active {
        color: #1e3a8a;
        background: #ffffff;
        border-bottom-color: #1e3a8a;
        font-weight: 700;
    }

    .ajk-side-tabs {
        background: #f1f5f9;
        padding: 0.3rem;
        border-radius: 0.65rem;
        gap: 0.25rem;
    }

    .ajk-side-tabs .nav-link {
        color: #475569;
        font-size: 0.78rem;
        font-weight: 700;
        border-radius: 0.5rem;
        padding: 0.48rem 0.5rem;
        border: 0;
        transition: all 0.15s ease;
    }

    .ajk-side-tabs .nav-link:hover:not(.active) {
        background: #e2e8f0;
        color: #1e293b;
    }

    .ajk-side-tabs .nav-link.active {
        background: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .ajk-side-tabs .nav-link.active .badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.35) !important;
    }

    .meta-kv-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.5rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.82rem;
    }

    .meta-kv-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .sesi-side-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.55rem 0.75rem;
        border-radius: 0.55rem;
        font-size: 0.82rem;
        text-decoration: none;
        color: #334155;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        transition: all 0.14s ease;
    }

    .sesi-side-item:hover:not(.active) {
        background-color: #eff6ff;
        border-color: #bfdbfe;
        color: #1e3a8a;
    }

    .sesi-side-item.active {
        background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
        border-color: #1e3a8a;
        color: #ffffff;
        font-weight: 700;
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
</style>
@endpush

@section('content')

@php
    $sesiAktif = $sesiDilihat ?? $sesi;
    $adalahSemasa = $sesiDilihat && $sesiDilihat->id === $sesi->id;
    $statusDisahkan = $adalahSemasa && ($bil1?->status_pengesahan === 'DISAHKAN');
    $statusMenunggu = $adalahSemasa && ($bil1?->status_pengesahan === 'MENUNGGU');
    $adalahBawaKeHadapan = (bool) ($bil1?->isBawaKeHadapan());

    // Pecahkan AJK kepada 3 lapisan organisasi korporat
    $semuaAjk = $sesiDilihat ? $sesiDilihat->committees : collect();
    $urutanUtama = ['Pengerusi', 'Timbalan Pengerusi', 'Setiausaha', 'Bendahari'];
    $senaraiUtama = collect($urutanUtama)
        ->map(fn ($j) => $semuaAjk->firstWhere('jawatan', $j))
        ->filter();
    $senaraiPemeriksa = $semuaAjk->filter(fn ($c) => in_array($c->jawatan, ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira'], true))->values();
    $senaraiAjkBiasa = $semuaAjk->reject(fn ($c) => in_array($c->jawatan, array_merge($urutanUtama, ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira']), true))->values();

    $inisial = function (?string $nama): string {
        $bahagian = collect(preg_split('/\s+/', trim((string) $nama)))->filter()->values();
        if ($bahagian->isEmpty()) return 'AJ';
        $pertama = mb_substr($bahagian->first(), 0, 1);
        $kedua = $bahagian->count() > 1 ? mb_substr($bahagian->get(1), 0, 1) : mb_substr($bahagian->first(), 1, 1);
        return mb_strtoupper($pertama . $kedua);
    };

    $gayaJawatan = [
        'Pengerusi'          => ['bg' => '#dbeafe', 'fg' => '#1e3a8a', 'border' => '#1e40af', 'peranan' => 'Pengerusi Surau'],
        'Timbalan Pengerusi' => ['bg' => '#e0e7ff', 'fg' => '#3730a3', 'border' => '#4f46e5', 'peranan' => null],
        'Setiausaha'         => ['bg' => '#dcfce7', 'fg' => '#166534', 'border' => '#15803d', 'peranan' => 'Pentadbir Surau'],
        'Bendahari'          => ['bg' => '#fef3c7', 'fg' => '#92400e', 'border' => '#d97706', 'peranan' => 'Bendahari Surau'],
    ];
@endphp

<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">

    @include('surau._pemilih')

    {{-- ── 1. HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-sitemap me-1"></i> MAKLUMAT JAWATANKUASA SURAU
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    SESI {{ $sesiAktif->label }}
                </span>
                @if($statusDisahkan)
                    <span class="badge bg-success text-white fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> DISAHKAN JAWI
                    </span>
                @elseif($statusMenunggu)
                    <span class="badge bg-warning text-dark fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-hourglass-half me-1"></i> MENUNGGU PENGESAHAN JAWI
                    </span>
                @elseif($sesiDilihat)
                    <span class="badge bg-light text-dark fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> REKOD SEJARAH
                    </span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                @if($surau->no_rujukan_jawi)
                    No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi }}</strong> &nbsp;&bull;&nbsp;
                @endif
                @if($statusDisahkan)
                    Senarai AJK rasmi penggal {{ $sesiAktif->label }} (Baca Sahaja).
                @elseif($statusMenunggu)
                    Senarai AJK sedang dalam semakan pengesahan JAWI (Dikunci Sementara).
                @elseif($sesiDilihat)
                    Paparan rekod sejarah barisan AJK sesi {{ $sesiAktif->label }} (Baca Sahaja).
                @else
                    Perubahan disimpan terus dan direkodkan dalam log aktiviti.
                @endif
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
            </a>
            <span class="vr mx-1 d-none d-sm-inline-block text-secondary opacity-25"></span>
            <nav aria-label="breadcrumb" class="d-none d-sm-block">
                <ol class="breadcrumb mb-0" style="font-size: 0.78rem;">
                    <li class="breadcrumb-item text-muted">Pengurusan Surau</li>
                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Maklumat Jawatankuasa</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($statusDisahkan && $bil1?->bolehCetakPentauliahan())
                <a href="{{ route('surau.agm.pengesahan.surat', $bil1) }}" target="_blank" class="btn btn-success btn-sm fw-bold px-3 py-1.5 shadow-sm">
                    <i class="fa-solid fa-file-pdf me-1"></i> Cetak Surat Pentauliahan
                </a>
            @elseif($adalahSemasa && $bil1?->adaSuratPentauliahanLama())
                <a href="{{ route('surau.agm.surat-pentauliahan-lama', $bil1) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1"></i> Surat Pentauliahan Sedia Ada
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Sila betulkan ralat berikut:</div>
            <ul class="mb-0 small ps-3">
                @foreach(collect($errors->all())->unique() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($sesiDilihat)

        {{-- ── 2. BAR 4 KAD KPI RINGKASAN ORGANISASI ── --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="ajk-kpi-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="ajk-kpi-icon" style="background-color: #f8fafc; color: #0f172a; border: 1px solid #e2e8f0;">
                            <i class="fa-solid fa-users"></i>
                        </span>
                        <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.68rem;">
                            Sesi {{ $sesiDilihat->label }}
                        </span>
                    </div>
                    <div class="text-muted small fw-semibold">Jumlah Keseluruhan</div>
                    <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $semuaAjk->count() }} Orang</div>
                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Keseluruhan barisan jawatankuasa</div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="ajk-kpi-card is-clickable btn-tukar-tab-ajk" data-target-tab="#tab-utama-btn">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="ajk-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">Tab 1</span>
                    </div>
                    <div class="text-muted small fw-semibold">Kepimpinan Utama</div>
                    <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $senaraiUtama->count() }} Orang</div>
                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Pengerusi, Timb., SU &amp; Bendahari</div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="ajk-kpi-card is-clickable btn-tukar-tab-ajk" data-target-tab="#tab-pemeriksa-btn">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="ajk-kpi-icon" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                            <i class="fa-solid fa-calculator"></i>
                        </span>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">Tab 2</span>
                    </div>
                    <div class="text-muted small fw-semibold">Pemeriksa Kira-Kira</div>
                    <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $senaraiPemeriksa->count() }} Orang</div>
                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Juruaudit dalaman kewangan</div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="ajk-kpi-card is-clickable btn-tukar-tab-ajk" data-target-tab="#tab-ajk-biasa-btn">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="ajk-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                            <i class="fa-solid fa-people-group"></i>
                        </span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">Tab 3</span>
                    </div>
                    <div class="text-muted small fw-semibold">Ahli Jawatankuasa</div>
                    <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1.05rem;">{{ $senaraiAjkBiasa->count() }} Orang</div>
                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Anggota jawatankuasa tambahan</div>
                </div>
            </div>
        </div>

        {{-- ── 3. SUSUN ATUR 2 KOLUM DUAL-TAB KORPORAT ── --}}
        <div class="row g-4 align-items-start">

            {{-- ════════════════════════════════════════════════════════════════
                 LAJUR KIRI (col-lg-8): KAD BERTAB DIREKTORI ORGANISASI
                 ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-8">
                <div class="ajk-corp-card overflow-hidden">
                    <ul class="nav nav-tabs ajk-corp-tabs" id="tabDirektoriAjk" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active d-inline-flex align-items-center gap-2"
                                    id="tab-utama-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-utama"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-utama"
                                    aria-selected="true">
                                <i class="fa-solid fa-user-shield"></i>
                                <span>Kepimpinan Utama</span>
                                <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle tabular-nums" style="font-size: 0.68rem;">
                                    {{ $senaraiUtama->count() }}
                                </span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link d-inline-flex align-items-center gap-2"
                                    id="tab-pemeriksa-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-pemeriksa"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-pemeriksa"
                                    aria-selected="false">
                                <i class="fa-solid fa-calculator"></i>
                                <span>Pemeriksa Kira-Kira</span>
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle tabular-nums" style="font-size: 0.68rem;">
                                    {{ $senaraiPemeriksa->count() }}
                                </span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link d-inline-flex align-items-center gap-2"
                                    id="tab-ajk-biasa-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-ajk-biasa"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-ajk-biasa"
                                    aria-selected="false">
                                <i class="fa-solid fa-users"></i>
                                <span>Ahli Jawatankuasa</span>
                                <span class="badge rounded-pill bg-light text-secondary border tabular-nums" style="font-size: 0.68rem;">
                                    {{ $senaraiAjkBiasa->count() }}
                                </span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- TAB 1: KEPIMPINAN UTAMA --}}
                        <div class="tab-pane fade show active" id="tab-utama" role="tabpanel" aria-labelledby="tab-utama-btn">
                            <div class="px-4 py-2.5 border-bottom bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="text-muted" style="font-size: 0.76rem;">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>Pengerusi, Timbalan Pengerusi, Setiausaha dan Bendahari Sesi {{ $sesiDilihat->label }}.
                                </span>
                                <span class="badge bg-white text-dark border tabular-nums" style="font-size: 0.7rem;">{{ $senaraiUtama->count() }} Orang</span>
                            </div>

                            <div class="p-3 p-md-4">
                                @if($senaraiUtama->isNotEmpty())
                                    <div class="row g-3">
                                        @foreach($senaraiUtama as $c)
                                            @php $st = $gayaJawatan[$c->jawatan] ?? ['bg' => '#e2e8f0', 'fg' => '#334155', 'border' => '#64748b', 'peranan' => null]; @endphp
                                            <div class="col-md-6">
                                                <div class="exec-member-card" style="border-top: 3px solid {{ $st['border'] }};">
                                                    <div class="d-flex align-items-start gap-3">
                                                        <div class="exec-avatar" style="background-color: {{ $st['bg'] }}; color: {{ $st['fg'] }};">
                                                            {{ $inisial($c->nama) }}
                                                        </div>
                                                        <div class="min-w-0 flex-grow-1">
                                                            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                                                <span class="badge" style="background-color: {{ $st['bg'] }}; color: {{ $st['fg'] }}; font-size:0.7rem;">{{ $c->jawatan }}</span>
                                                                @if($st['peranan'])
                                                                    <span class="badge bg-light text-secondary border" style="font-size:0.65rem;">
                                                                        <i class="fa-solid fa-key me-1 text-primary"></i>{{ $st['peranan'] }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <div class="fw-bold text-dark text-truncate" title="{{ $c->nama }}">{{ $c->nama }}</div>
                                                            <div class="small text-muted mt-2 d-flex flex-column gap-1" style="font-size:0.78rem;">
                                                                <div><i class="fa-regular fa-id-card me-2 text-secondary" style="width:14px;"></i><span class="font-monospace">{{ $c->ic_no }}</span></div>
                                                                <div><i class="fa-solid fa-phone me-2 text-secondary" style="width:14px;"></i>{{ $c->no_tel }}</div>
                                                                <div class="text-truncate" title="{{ $c->email ?: '-' }}"><i class="fa-regular fa-envelope me-2 text-secondary" style="width:14px;"></i>{{ $c->email ?: '-' }}</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center text-muted small py-4">Tiada rekod jawatan utama bagi sesi ini.</div>
                                @endif
                            </div>
                        </div>

                        {{-- TAB 2: PEMERIKSA KIRA-KIRA --}}
                        <div class="tab-pane fade" id="tab-pemeriksa" role="tabpanel" aria-labelledby="tab-pemeriksa-btn">
                            <div class="px-4 py-2.5 border-bottom bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="text-muted" style="font-size: 0.76rem;">
                                    <i class="fa-solid fa-circle-info text-info me-1"></i>Bertanggungjawab menyemak dan memperakukan penyata kewangan tahunan surau.
                                </span>
                                <span class="badge bg-white text-dark border tabular-nums" style="font-size: 0.7rem;">{{ $senaraiPemeriksa->count() }} Orang</span>
                            </div>

                            <div class="p-3 p-md-4">
                                @if($senaraiPemeriksa->isNotEmpty())
                                    <div class="row g-3">
                                        @foreach($senaraiPemeriksa as $c)
                                            <div class="col-md-6">
                                                <div class="exec-member-card" style="border-top: 3px solid #0284c7;">
                                                    <div class="d-flex align-items-start gap-3">
                                                        <div class="exec-avatar" style="background-color: #e0f2fe; color: #0369a1;">
                                                            {{ $inisial($c->nama) }}
                                                        </div>
                                                        <div class="min-w-0 flex-grow-1">
                                                            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:0.7rem;">{{ $c->jawatan }}</span>
                                                                <span class="badge bg-light text-secondary border" style="font-size:0.65rem;">
                                                                    <i class="fa-solid fa-magnifying-glass-chart me-1 text-info"></i>Akaun Audit
                                                                </span>
                                                            </div>
                                                            <div class="fw-bold text-dark text-truncate" title="{{ $c->nama }}">{{ $c->nama }}</div>
                                                            <div class="small text-muted mt-2 d-flex flex-column gap-1" style="font-size:0.78rem;">
                                                                <div><i class="fa-regular fa-id-card me-2 text-secondary" style="width:14px;"></i><span class="font-monospace">{{ $c->ic_no }}</span></div>
                                                                <div><i class="fa-solid fa-phone me-2 text-secondary" style="width:14px;"></i>{{ $c->no_tel }}</div>
                                                                <div class="text-truncate" title="{{ $c->email ?: '-' }}"><i class="fa-regular fa-envelope me-2 text-secondary" style="width:14px;"></i>{{ $c->email ?: '-' }}</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center text-muted small py-4">Tiada Pemeriksa Kira-Kira direkodkan bagi sesi ini.</div>
                                @endif
                            </div>
                        </div>

                        {{-- TAB 3: AHLI JAWATANKUASA (AJK) --}}
                        <div class="tab-pane fade" id="tab-ajk-biasa" role="tabpanel" aria-labelledby="tab-ajk-biasa-btn">
                            <div class="px-4 py-2.5 border-bottom bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="text-muted" style="font-size: 0.76rem;">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>Anggota jawatankuasa tambahan yang dilantik bagi Sesi {{ $sesiDilihat->label }}.
                                </span>
                                <span class="badge bg-white text-dark border tabular-nums" style="font-size: 0.7rem;">{{ $senaraiAjkBiasa->count() }} Orang</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light text-muted text-uppercase" style="font-size:0.72rem;">
                                        <tr>
                                            <th class="ps-4" style="width:52px;">Bil.</th>
                                            <th>Nama &amp; Jawatan</th>
                                            <th>No. K/P</th>
                                            <th>No. Telefon</th>
                                            <th class="pe-4">E-mel</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($senaraiAjkBiasa as $idx => $c)
                                            <tr>
                                                <td class="ps-4 text-muted fw-semibold tabular-nums">{{ $idx + 1 }}</td>
                                                <td>
                                                    <div class="fw-semibold text-dark">{{ $c->nama }}</div>
                                                    <div class="text-muted" style="font-size:0.73rem;">{{ $c->jawatan }}</div>
                                                </td>
                                                <td class="font-monospace">{{ $c->ic_no }}</td>
                                                <td>{{ $c->no_tel }}</td>
                                                <td class="pe-4">{{ $c->email ?: '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">
                                                    Tiada ahli jawatankuasa tambahan direkodkan bagi sesi ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ════════════════════════════════════════════════════════════════
                 LAJUR KANAN (col-lg-4, STICKY BERTAB): STATUS, SEJARAH & PAUTAN
                 ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-4">
                <div class="d-flex flex-column gap-3 position-sticky" style="top: 1.25rem;">

                    {{-- AMARAN CARA A: PENGGAL TAMAT TAHUN INI (SENTIASA KELIHATAN JIKA BERKENAAN) --}}
                    @if($statusDisahkan && $adalahBawaKeHadapan && (int) $sesiDilihat->tahun_tamat <= now()->year)
                        <div class="ajk-corp-card p-3 border-warning" style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%); border-left: 4px solid #d97706 !important;">
                            <div class="d-flex align-items-center gap-2 mb-1.5">
                                <span class="badge bg-warning text-dark" style="font-size: 0.68rem;">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>Tindakan Segera
                                </span>
                            </div>
                            <div class="fw-bold text-dark small mb-1">Tempoh Penggal {{ $sesiDilihat->label }} Tamat Tahun Ini ({{ now()->year }})</div>
                            <p class="small text-muted mb-2.5" style="font-size: 0.78rem;">
                                Sila laksanakan <strong>Mesyuarat AGM Bil. 1</strong> bagi pelantikan AJK penggal baharu (<strong>{{ now()->year }}/{{ now()->year + 2 }}</strong>).
                            </p>
                            <div class="d-grid">
                                <a href="{{ route('surau.agm.create') }}" class="btn btn-warning btn-sm fw-bold">
                                    <i class="fa-solid fa-calendar-plus me-1"></i> Rekod AGM Bil. 1 Baharu
                                </a>
                            </div>
                        </div>
                    @endif

                    {{-- KAD BERTAB PANEL KANAN --}}
                    <div class="ajk-corp-card overflow-hidden">
                        <div class="p-2.5 border-bottom bg-white">
                            <ul class="nav nav-pills nav-fill ajk-side-tabs" id="tabPanelKananAjk" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                            id="side-status-btn"
                                            data-bs-toggle="tab"
                                            data-bs-target="#side-status"
                                            type="button"
                                            role="tab"
                                            aria-controls="side-status"
                                            aria-selected="true">
                                        <i class="fa-solid fa-stamp"></i>
                                        <span>Status</span>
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
                                            {{ $sesiList->count() }}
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
                            {{-- TAB KANAN 1: STATUS REKOD RASMI & DOKUMEN --}}
                            <div class="tab-pane fade show active p-3 small" id="side-status" role="tabpanel" aria-labelledby="side-status-btn">
                                @if($statusDisahkan)
                                    <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success-subtle mb-3">
                                        <div class="fw-bold text-success mb-1">
                                            <i class="fa-solid fa-circle-check me-1"></i>
                                            {{ $adalahBawaKeHadapan ? 'Rekod AJK Penggal Semasa Disahkan JAWI' : 'Senarai AJK Rasmi Ditauliahkan JAWI' }}
                                        </div>
                                        <div class="text-secondary" style="font-size:0.78rem; line-height: 1.45;">
                                            {{ $adalahBawaKeHadapan
                                                ? "Barisan AJK sesi {$sesiDilihat->label} disahkan berdasarkan Surat Pentauliahan sedia ada dan dikunci untuk rekod rasmi."
                                                : "Pelantikan AJK sesi {$sesiDilihat->label} telah disahkan oleh JAWI dan dikunci untuk rekod rasmi." }}
                                        </div>
                                    </div>
                                @elseif($statusMenunggu)
                                    <div class="p-3 rounded-3 bg-warning bg-opacity-10 border border-warning-subtle mb-3">
                                        <div class="fw-bold text-warning-emphasis mb-1">
                                            <i class="fa-solid fa-hourglass-half me-1"></i> Menunggu Pengesahan JAWI
                                        </div>
                                        <div class="text-secondary" style="font-size:0.78rem; line-height: 1.45;">
                                            Senarai AJK sesi {{ $sesiDilihat->label }} sedang disemak oleh Pentadbir JAWI dan dikunci sementara waktu.
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 rounded-3 bg-info bg-opacity-10 border border-info-subtle mb-3">
                                        <div class="fw-bold text-info-emphasis mb-1">
                                            <i class="fa-solid fa-lock me-1"></i> Arkib Sesi Terdahulu
                                        </div>
                                        <div class="text-secondary" style="font-size:0.78rem; line-height: 1.45;">
                                            Paparan rekod sejarah AJK sesi {{ $sesiDilihat->label }} untuk tujuan rujukan sahaja.
                                        </div>
                                    </div>
                                @endif

                                <div class="mb-3">
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Tempoh Penggal</span>
                                        <span class="fw-bold font-monospace text-dark">{{ $sesiDilihat->label }}</span>
                                    </div>
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Jumlah Anggota</span>
                                        <span class="fw-bold text-dark tabular-nums">{{ $semuaAjk->count() }} Orang</span>
                                    </div>
                                    @if($adalahSemasa && $bil1)
                                        <div class="meta-kv-row">
                                            <span class="text-muted">Sumber Rekod</span>
                                            <span class="fw-semibold text-dark">{{ $adalahBawaKeHadapan ? 'AJK Sedia Ada' : 'Mesyuarat AGM Bil. 1' }}</span>
                                        </div>
                                        @if($bil1->surat_no_rujukan)
                                            <div class="meta-kv-row">
                                                <span class="text-muted">Ruj. Surat JAWI</span>
                                                <span class="fw-semibold font-monospace text-dark">{{ $bil1->surat_no_rujukan }}</span>
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                <div class="d-grid gap-2">
                                    @if($statusDisahkan && $bil1?->bolehCetakPentauliahan())
                                        <a href="{{ route('surau.agm.pengesahan.surat', $bil1) }}" target="_blank" class="btn btn-success btn-sm fw-bold py-2 shadow-sm">
                                            <i class="fa-solid fa-file-pdf me-1"></i> Cetak Surat Pentauliahan
                                        </a>
                                    @elseif($adalahSemasa && $bil1?->adaSuratPentauliahanLama())
                                        <a href="{{ route('surau.agm.surat-pentauliahan-lama', $bil1) }}" target="_blank" class="btn btn-outline-success btn-sm fw-bold py-2">
                                            <i class="fa-solid fa-file-pdf me-1"></i> Lihat Surat Pentauliahan Sedia Ada
                                        </a>
                                    @endif

                                    @if($adalahSemasa && $bil1)
                                        <a href="{{ $adalahBawaKeHadapan ? route('surau.agm.pengesahan.index', $bil1) : route('surau.agm.keputusan.index', $bil1) }}" class="btn btn-outline-primary btn-sm fw-semibold py-2">
                                            <i class="fa-solid {{ $adalahBawaKeHadapan ? 'fa-stamp' : 'fa-people-roof' }} me-1"></i>
                                            {{ $adalahBawaKeHadapan ? 'Lihat Status Pengesahan JAWI' : 'Lihat Keputusan AGM Bil. 1' }}
                                        </a>
                                    @elseif(!$adalahSemasa)
                                        <a href="{{ route('surau.jawatankuasa.edit') }}" class="btn btn-primary btn-sm fw-semibold py-2">
                                            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Sesi Semasa
                                        </a>
                                    @endif
                                </div>
                            </div>

                            {{-- TAB KANAN 2: SEJARAH PENGGAL AJK --}}
                            <div class="tab-pane fade p-3 small" id="side-sejarah" role="tabpanel" aria-labelledby="side-sejarah-btn">
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-2.5 border-bottom">
                                    <span class="fw-bold text-dark">Senarai Penggal Sesi AJK</span>
                                    <span class="badge bg-light text-secondary border tabular-nums" style="font-size: 0.68rem;">
                                        {{ $sesiList->count() }} Sesi
                                    </span>
                                </div>

                                <div class="d-flex flex-column gap-1.5">
                                    @forelse($sesiList as $s)
                                        @php $aktif = $sesiDilihat->id === $s->id; @endphp
                                        <a href="{{ $s->id === $sesi->id ? route('surau.jawatankuasa.edit') : route('surau.jawatankuasa.edit', ['sesi' => $s->id]) }}"
                                           class="sesi-side-item {{ $aktif ? 'active' : '' }}">
                                            <span class="font-monospace">Sesi {{ $s->label }}</span>
                                            @if($s->id === $sesi->id)
                                                <span class="badge {{ $aktif ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' }}" style="font-size:0.65rem;">Semasa</span>
                                            @else
                                                <i class="fa-solid fa-chevron-right small opacity-50"></i>
                                            @endif
                                        </a>
                                    @empty
                                        <div class="text-center text-muted py-3">Tiada rekod sesi penggal lain.</div>
                                    @endforelse
                                </div>
                            </div>

                            {{-- TAB KANAN 3: PAUTAN PANTAS --}}
                            <div class="tab-pane fade small" id="side-pautan" role="tabpanel" aria-labelledby="side-pautan-btn">
                                <div class="list-group list-group-flush rounded-bottom">
                                    <a href="{{ route('surau.maklumat.edit') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-kaaba text-primary me-2"></i>Maklumat Profil Surau</span>
                                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                    <a href="{{ route('surau.agm.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-people-roof text-primary me-2"></i>Mesyuarat Agung Tahunan (AGM)</span>
                                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                    <a href="{{ route('surau.kewangan_v2.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-coins text-primary me-2"></i>Pusat Kewangan Surau</span>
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

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.btn-tukar-tab-ajk').forEach((card) => {
                card.addEventListener('click', function () {
                    const targetSel = this.dataset.targetTab;
                    const tabBtn = targetSel ? document.querySelector(targetSel) : null;
                    if (tabBtn && window.bootstrap) {
                        bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                        document.getElementById('tabDirektoriAjk')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            });
        });
        </script>
    @else
        @include('surau._borang-ajk', [
            'kembaliUrl' => route('dashboard'),
            'senaraiKehadiran' => $senaraiKehadiran,
            'mesyuarat' => $bil1,
        ])
    @endif
</div>

@endsection
