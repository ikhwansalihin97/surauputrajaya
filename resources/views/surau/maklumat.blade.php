@extends('layouts.app')

@push('styles')
<style>
    .maklumat-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
    }

    .maklumat-tabs {
        gap: 0.4rem;
    }

    .maklumat-tabs .nav-link {
        color: #475569;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.65rem;
        padding: 0.65rem 0.8rem;
        font-size: 0.82rem;
        font-weight: 700;
        transition: all 0.16s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        white-space: nowrap;
    }

    .maklumat-tabs .nav-link:hover:not(.active) {
        background-color: #eff6ff;
        border-color: #bfdbfe;
        color: #1e3a8a;
    }

    .maklumat-tabs .nav-link.active {
        background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
        border-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.22);
    }

    .maklumat-tabs .nav-link.active .tab-status-icon {
        color: #ffffff !important;
    }

    .maklumat-tabs .nav-link.has-tab-error:not(.active) {
        border-color: #fca5a5;
        background-color: #fef2f2;
        color: #b91c1c;
    }

    .side-step-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.5rem 0.65rem;
        border-radius: 0.5rem;
        font-size: 0.8rem;
        color: #334155;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.14s ease;
    }

    .side-step-link:hover {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #1e3a8a;
    }

    .side-step-link.is-current {
        background-color: #eff6ff;
        border-color: #bfdbfe;
        color: #1e3a8a;
        font-weight: 700;
    }

    .chip-sumber {
        font-size: 0.74rem;
        border-radius: 999px;
        transition: all 0.14s ease;
    }

    .chip-sumber:hover {
        background-color: #1e40af;
        border-color: #1e40af;
        color: #ffffff;
    }

    .stat-live-box {
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        border: 1px solid #dbeafe;
        border-radius: 0.75rem;
    }

    .identiti-tile {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.6rem;
        padding: 0.65rem 0.85rem;
        height: 100%;
    }

    .maklumat-side-tabs {
        background: #f1f5f9;
        padding: 0.3rem;
        border-radius: 0.65rem;
        gap: 0.25rem;
    }

    .maklumat-side-tabs .nav-link {
        color: #475569;
        font-size: 0.78rem;
        font-weight: 700;
        border-radius: 0.5rem;
        padding: 0.48rem 0.55rem;
        border: 0;
        transition: all 0.15s ease;
    }

    .maklumat-side-tabs .nav-link:hover:not(.active) {
        background: #e2e8f0;
        color: #1e293b;
    }

    .maklumat-side-tabs .nav-link.active {
        background: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .maklumat-side-tabs .nav-link.active .badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.35) !important;
    }

    .maklumat-action-bar {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.65rem 1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .maklumat-action-bar .btn {
        border-radius: 0.5rem;
        font-size: 0.81rem;
    }
</style>
@endpush

@section('content')

@php
    $val = fn ($field) => old($field, $surau->{$field});
    $sel = fn ($field, $option) => (string) $val($field) === (string) $option ? 'selected' : '';
    $sumberList = old('sumber_kewangan', $surau->sumber_kewangan ?: ['']);
    $sumberList = count($sumberList) ? $sumberList : [''];

    $adalahSediaAda = $surau->isSediaAda();
    $profilLengkap = $surau->status_maklumat === 'DIKEMASKINI_SEPENUHNYA';
    $bilAjk = $surau->committees->count();
    $bankLengkap = filled($surau->nama_bank) && filled($surau->no_akaun_bank);

    $alamatSurauVal = trim((string) $val('alamat_surau'));
    $alamatSuratVal = trim((string) $val('alamat_surat'));
    $alamatSama = $alamatSurauVal !== '' && $alamatSurauVal !== '-' && $alamatSurauVal === $alamatSuratVal;

    // Penama Akaun Bank
    $penamaJson = $surau->penama_akaun ? json_decode($surau->penama_akaun, true) : null;
    $penamaAkaun = $surau->penamaAkaunSemasa();
    $gunaJson    = !empty($penamaJson) && is_array($penamaJson);

    // Tentukan tab aktif awal jika terdapat ralat pelayan
    $tabRalat = [
        'tab-am'       => ['no_tel_surau', 'alamat_surau', 'alamat_surat'],
        'tab-tapak'    => ['kawasan_surau', 'kawasan_lain', 'jarak_surau_berdekatan', 'nama_surau_berdekatan', 'taraf_tapak', 'no_lot_geran', 'jenis_bangunan', 'tingkat_bangunan', 'tahun_didirikan', 'jumlah_perbelanjaan'],
        'tab-bank'     => ['nama_bank', 'no_akaun_bank', 'tarikh_pembukaan_akaun', 'alamat_bank', 'sumber_kewangan'],
        'tab-penduduk' => ['penduduk_lelaki', 'penduduk_perempuan', 'kelas_pengajian_sebulan', 'ceramah_sebulan', 'kelas_kanak_sebulan'],
    ];
    $tabAktifAwal = in_array(session('maklumat_active_tab'), array_keys($tabRalat), true)
        ? session('maklumat_active_tab')
        : 'tab-am';
    if ($errors->any()) {
        $errorKeys = $errors->keys();
        foreach ($tabRalat as $tabId => $medanList) {
            foreach ($errorKeys as $ek) {
                $baseKey = explode('.', $ek)[0];
                if (in_array($baseKey, $medanList, true)) {
                    $tabAktifAwal = $tabId;
                    break 2;
                }
            }
        }
    }
@endphp

<div class="container-fluid py-3 px-3 px-md-4">

    @include('surau._pemilih')

    {{-- ── HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-mosque me-1"></i> MAKLUMAT SURAU
                </span>
                @if($adalahSediaAda)
                    <span class="badge bg-info text-dark fw-semibold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-database me-1"></i> SURAU SEDIA ADA (BERDAFTAR JAWI)
                    </span>
                @endif
                @if($profilLengkap)
                    <span class="badge bg-success text-white fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> MAKLUMAT DIKEMASKINI SEPENUHNYA
                    </span>
                @elseif(!$adalahSediaAda)
                    <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-clipboard-check me-1"></i> SEMAKAN KALI PERTAMA (PERMOHONAN LULUS)
                    </span>
                @else
                    <span class="badge bg-warning text-dark fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-clock me-1"></i> MAKLUMAT BELUM DIKEMASKINI SEPENUHNYA
                    </span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
            </div>
            <div class="text-white-50 mt-1" style="font-size: 0.78rem;">
                @if($surau->maklumat_dikemaskini_at)
                    Dikemaskini terakhir: <strong class="text-white">{{ $surau->maklumat_dikemaskini_at->format('d/m/Y H:i') }}</strong>
                @else
                    Perubahan disimpan terus sebagai rekod rasmi surau dan direkodkan dalam log aktiviti.
                @endif
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI DI BAWAH HEADER ── --}}
    <div class="maklumat-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
            </a>
            <span class="vr mx-1 d-none d-sm-inline-block text-secondary opacity-25"></span>
            <nav aria-label="breadcrumb" class="d-none d-sm-block">
                <ol class="breadcrumb mb-0" style="font-size: 0.78rem;">
                    <li class="breadcrumb-item text-muted">Pengurusan Surau</li>
                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Maklumat Surau</li>
                </ol>
            </nav>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($surau->adaSuratPendaftaranLama())
                <a href="{{ route('surau.surat-pendaftaran-lama', $surau) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1.5"></i> Surat Pendaftaran JAWI
                </a>
            @elseif($surau->application?->bolehCetakSuratPendaftaran())
                <a href="{{ route('laporan.permohonan.surat-pendaftaran', $surau->application) }}" target="_blank" class="btn btn-outline-success btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-circle-check me-1.5"></i> Surat Pengesahan (PDF)
                </a>
            @endif
        </div>
    </div>

    {{-- ── NOTIFIKASI / BANNER KONTEKS ── --}}
    @if(!$profilLengkap && !$adalahSediaAda)
        <div class="alert border-0 shadow-sm rounded-3 mb-4 d-flex align-items-start gap-3 p-3 p-md-4" style="background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%); border-left: 4px solid #1e40af !important;">
            <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
            <div>
                <div class="fw-bold text-primary mb-1">Semakan &amp; Pengesahan Kali Pertama (Permohonan Pendaftaran Diluluskan)</div>
                <div class="small text-dark">
                    Tahniah! Semua maklumat daripada permohonan pendaftaran surau anda
                    @if($surau->application?->reference_no)
                        (<span class="font-monospace fw-semibold">{{ $surau->application->reference_no }}</span>)
                    @endif
                    telah dipindahkan secara automatik ke rekod rasmi surau. Sila semak ketepatan maklumat pada setiap tab di bawah dan klik <strong>Sahkan Maklumat Surau</strong> di panel kanan untuk meneruskan ke Papan Pemuka.
                </div>
            </div>
        </div>
    @endif

    @if($adalahSediaAda && (!$profilLengkap || $bilAjk < 3 || !$bankLengkap))
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%); border-left: 4px solid #1e40af !important;">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="fw-bold text-primary small text-uppercase" style="letter-spacing: 0.04em;">
                        <i class="fa-solid fa-list-check me-1"></i> Panduan Pelengkapan Profil Surau Sedia Ada
                    </div>
                    <span class="badge bg-white text-primary border small">Medan sejarah lama bersifat pilihan</span>
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div class="p-2 rounded-3 bg-white border h-100 d-flex align-items-start gap-2">
                            <span class="badge rounded-pill {{ $profilLengkap ? 'bg-success' : 'bg-primary' }} mt-0.5">
                                @if($profilLengkap)<i class="fa-solid fa-check"></i>@else 1 @endif
                            </span>
                            <div class="small">
                                <div class="fw-bold text-dark">Maklumat Asas Surau</div>
                                <div class="text-muted" style="font-size: 0.73rem;">{{ $profilLengkap ? 'Telah lengkap dikemaskini.' : 'Lengkapkan Tab 1 & Tab 2 (boleh Simpan Draf dahulu).' }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 rounded-3 bg-white border h-100 d-flex align-items-start gap-2">
                            <span class="badge rounded-pill {{ $bilAjk >= 3 ? 'bg-success' : 'bg-secondary' }} mt-0.5">
                                @if($bilAjk >= 3)<i class="fa-solid fa-check"></i>@else 2 @endif
                            </span>
                            <div class="small">
                                <div class="fw-bold text-dark">Senarai AJK Sedia Ada ({{ $bilAjk }} orang)</div>
                                <div class="text-muted" style="font-size: 0.73rem;">
                                    @if($profilLengkap)
                                        <a href="{{ route('surau.jawatankuasa.edit') }}" class="fw-semibold text-decoration-none">Kemaskini Maklumat Jawatankuasa <i class="fa-solid fa-arrow-right fa-xs"></i></a>
                                    @else
                                        Lengkapkan Pengerusi, Setiausaha &amp; Bendahari selepas profil disimpan.
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 rounded-3 bg-white border h-100 d-flex align-items-start gap-2">
                            <span class="badge rounded-pill {{ $bankLengkap ? 'bg-success' : 'bg-secondary' }} mt-0.5">
                                @if($bankLengkap)<i class="fa-solid fa-check"></i>@else 3 @endif
                            </span>
                            <div class="small">
                                <div class="fw-bold text-dark">Maklumat Akaun Bank</div>
                                <div class="text-muted" style="font-size: 0.73rem;">{{ $bankLengkap ? 'Akaun bank telah direkodkan.' : 'Pilihan — boleh diisi di Tab 3 atau oleh Bendahari.' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-info me-2"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div>
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                @if(session('show_ajk_cta'))
                    <a href="{{ route('surau.jawatankuasa.edit') }}" class="btn btn-sm btn-success fw-bold">
                        <i class="fa-solid fa-users me-1"></i> Lengkapkan Senarai AJK <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                @endif
                @if(session('show_dashboard_cta') || session('show_ajk_cta'))
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-success fw-semibold bg-white">
                        <i class="fa-solid fa-gauge-high me-1"></i> Ke Papan Pemuka
                    </a>
                @endif
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Sila betulkan ralat berikut:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ── SUSUN ATUR SERAGAM: KIRI (4 TAB BORANG) + KANAN (SIDE PANEL TINDAKAN STICKY) ── --}}
    <form action="{{ route('surau.maklumat.update') }}" method="POST" id="formMaklumatSurau" novalidate>
        @csrf
        @method('PUT')
        <input type="hidden" name="tindakan" id="inputTindakanMaklumat" value="lengkap">
        <input type="hidden" name="active_tab" id="inputActiveTabMaklumat" value="{{ $tabAktifAwal }}">

        <div class="row g-4 align-items-start">

            {{-- ════════════════════════════════════════════════════════════════ --}}
            {{-- KOLUM KIRI / UTAMA: 4 TAB BORANG MAKLUMAT SURAU                 --}}
            {{-- ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-8 col-xl-9">
                <div class="maklumat-card overflow-hidden">

                    {{-- Bar 4 Tab --}}
                    <div class="p-3 bg-white border-bottom">
                        <ul class="nav nav-pills nav-fill maklumat-tabs" id="maklumatSurauTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabAktifAwal === 'tab-am' ? 'active' : '' }}"
                                        id="btn-tab-am"
                                        data-bs-toggle="tab"
                                        data-bs-target="#tab-am"
                                        type="button" role="tab">
                                    <i class="fa-solid fa-circle-info"></i>
                                    <span>1. Maklumat Am</span>
                                    <i class="fa-regular fa-circle tab-status-icon ms-1" id="icon-tab-am"></i>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabAktifAwal === 'tab-tapak' ? 'active' : '' }}"
                                        id="btn-tab-tapak"
                                        data-bs-toggle="tab"
                                        data-bs-target="#tab-tapak"
                                        type="button" role="tab">
                                    <i class="fa-solid fa-building"></i>
                                    <span>2. Tapak &amp; Bangunan</span>
                                    <i class="fa-regular fa-circle tab-status-icon ms-1" id="icon-tab-tapak"></i>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabAktifAwal === 'tab-bank' ? 'active' : '' }}"
                                        id="btn-tab-bank"
                                        data-bs-toggle="tab"
                                        data-bs-target="#tab-bank"
                                        type="button" role="tab">
                                    <i class="fa-solid fa-building-columns"></i>
                                    <span>3. Bank &amp; Kewangan</span>
                                    <i class="fa-regular fa-circle tab-status-icon ms-1" id="icon-tab-bank"></i>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabAktifAwal === 'tab-penduduk' ? 'active' : '' }}"
                                        id="btn-tab-penduduk"
                                        data-bs-toggle="tab"
                                        data-bs-target="#tab-penduduk"
                                        type="button" role="tab">
                                    <i class="fa-solid fa-people-group"></i>
                                    <span>4. Penduduk &amp; Aktiviti</span>
                                    <i class="fa-regular fa-circle tab-status-icon ms-1" id="icon-tab-penduduk"></i>
                                </button>
                            </li>
                        </ul>
                    </div>

                    {{-- Kandungan 4 Tab --}}
                    <div class="tab-content p-4" id="maklumatSurauTabsContent">

                        {{-- ════════════════════════════════════════════ --}}
                        {{-- TAB 1: MAKLUMAT AM (IDENTITI JAWI + ALAMAT)  --}}
                        {{-- ════════════════════════════════════════════ --}}
                        <div class="tab-pane fade {{ $tabAktifAwal === 'tab-am' ? 'show active' : '' }}" id="tab-am" role="tabpanel" data-tab-label="1. Maklumat Am">
                            <div class="pb-3 mb-4 border-bottom">
                                <h6 class="fw-bold text-dark mb-1">1. Maklumat Am, Identiti Rasmi &amp; Alamat Surau</h6>
                                <small class="text-muted">Identiti rasmi surau ditetapkan oleh JAWI. Sila pastikan nombor telefon dan alamat surau adalah tepat.</small>
                            </div>

                            {{-- Identiti Rasmi JAWI (Baca Sahaja dalam Tab 1) --}}
                            <div class="p-3 rounded-3 bg-light border mb-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <span class="small fw-bold text-primary">
                                        <i class="fa-solid fa-shield-halved me-1"></i> Identiti Rasmi Surau
                                    </span>
                                    <span class="badge bg-white text-secondary border" style="font-size: 0.7rem;">
                                        <i class="fa-solid fa-lock me-1"></i> Ditetapkan oleh Pentadbir JAWI
                                    </span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <div class="identiti-tile">
                                            <div class="text-muted" style="font-size: 0.68rem;">NAMA SURAU</div>
                                            <div class="fw-bold text-dark small">{{ $surau->nama_surau }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="identiti-tile">
                                            <div class="text-muted" style="font-size: 0.68rem;">NO. PENDAFTARAN / NO. RUJUKAN JAWI</div>
                                            <div class="fw-bold font-monospace text-primary small">{{ $surau->no_rujukan_jawi ?: 'Belum Ditetapkan' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="identiti-tile">
                                            <div class="text-muted" style="font-size: 0.68rem;">KATEGORI SURAU</div>
                                            <div class="fw-semibold text-dark small">{{ $surau->kategori_surau ?: '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="identiti-tile">
                                            <div class="text-muted" style="font-size: 0.68rem;">KARIAH MASJID</div>
                                            <div class="fw-semibold text-dark small">{{ $surau->masjid?->nama_masjid ?? 'Belum Ditetapkan' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Maklumat Perhubungan & Alamat (Boleh Disunting) --}}
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">No. Telefon Surau <span class="text-muted fw-normal">(Pilihan)</span></label>
                                    <input type="text" name="no_tel_surau" inputmode="numeric" pattern="[0-9]*" data-digits-only class="form-control" value="{{ $val('no_tel_surau') }}" placeholder="Nombor sahaja, cth: 0388881234">
                                </div>
                                <div class="col-md-6 d-none d-md-block"></div>

                                <div class="col-md-6">
                                    <label for="inputAlamatSurau" class="form-label fw-semibold small">Alamat Surau <span class="text-danger">*</span></label>
                                    <textarea name="alamat_surau" id="inputAlamatSurau" class="form-control" rows="4" placeholder="Cth: No. 12, Jalan P9B, Presint 9, 62250 Putrajaya" required>{{ $val('alamat_surau') }}</textarea>
                                    <div class="form-text" style="font-size: 0.72rem;">Asingkan bahagian alamat dengan koma (,) atau baris baharu supaya kemas pada cetakan surat rasmi.</div>
                                </div>

                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                                        <label for="inputAlamatSurat" class="form-label fw-semibold small mb-0">Alamat Surat Menyurat <span class="text-danger">*</span></label>
                                        <div class="form-check form-check-inline mb-0 me-0">
                                            <input class="form-check-input" type="checkbox" id="chkAlamatSama" {{ $alamatSama ? 'checked' : '' }}>
                                            <label class="form-check-label small text-primary fw-semibold" for="chkAlamatSama" style="font-size: 0.74rem; cursor: pointer;">
                                                Sama seperti Alamat Surau
                                            </label>
                                        </div>
                                    </div>
                                    <textarea name="alamat_surat" id="inputAlamatSurat" class="form-control {{ $alamatSama ? 'bg-light' : '' }}" rows="4" required>{{ $val('alamat_surat') }}</textarea>
                                    <div id="infoAlamatSama" class="form-text text-primary {{ $alamatSama ? '' : 'd-none' }}" style="font-size: 0.72rem;">
                                        <i class="fa-solid fa-link me-1"></i> Disegerakkan secara automatik dengan Alamat Surau.
                                    </div>
                                    <div id="amaranAlamatKosong" class="form-text text-warning-emphasis fw-semibold d-none" style="font-size: 0.73rem;">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Alamat Surau masih kosong — sila taip di kotak sebelah kiri dahulu, ia akan terus disalin ke sini secara automatik.
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end pt-4 mt-4 border-top">
                                <button type="button" class="btn btn-primary btn-sm fw-semibold px-3 js-nav-tab" data-target-tab="btn-tab-tapak">
                                    Seterusnya: Tapak &amp; Bangunan <i class="fa-solid fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>

                        {{-- ════════════════════════════════════════════ --}}
                        {{-- TAB 2: TAPAK & BANGUNAN                      --}}
                        {{-- ════════════════════════════════════════════ --}}
                        <div class="tab-pane fade {{ $tabAktifAwal === 'tab-tapak' ? 'show active' : '' }}" id="tab-tapak" role="tabpanel" data-tab-label="2. Tapak & Bangunan">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1">2. Maklumat Tapak &amp; Struktur Bangunan</h6>
                                    <small class="text-muted">Butiran kawasan tapak, pemilikan dan struktur fizikal bangunan surau.</small>
                                </div>
                                @if($adalahSediaAda)
                                    <span class="badge bg-info-subtle text-info-emphasis border small">Medan sejarah lama bersifat pilihan</span>
                                @endif
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Kawasan Tapak <span class="text-danger">*</span></label>
                                    <select name="kawasan_surau" id="kawasan_surau" class="form-select" required>
                                        <option value="">-- Sila Pilih --</option>
                                        @foreach(['Taman Perumahan' => 'Taman Perumahan', 'Perkampungan Tetap' => 'Perkampungan Tetap', 'Setinggan' => 'Setinggan', 'Rumah Pangsa/Flat' => 'Rumah Pangsa / Flat', 'Lain-lain' => 'Lain-lain'] as $opt => $label)
                                            <option value="{{ $opt }}" {{ $sel('kawasan_surau', $opt) }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-8 {{ $val('kawasan_surau') === 'Lain-lain' ? '' : 'd-none' }}" id="divKawasanLain">
                                    <label class="form-label fw-semibold small text-danger">Info Tapak (Nyatakan Butiran Tempat) <span class="text-danger">*</span></label>
                                    <input type="text" name="kawasan_lain" id="inputKawasanLain" class="form-control" value="{{ $val('kawasan_lain') }}" {{ $val('kawasan_surau') === 'Lain-lain' ? 'required' : '' }}>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Taraf Tapak Bangunan <span class="text-danger">*</span></label>
                                    <select name="taraf_tapak" class="form-select" required>
                                        <option value="">-- Sila Pilih --</option>
                                        @foreach(['Diwakafkan', 'Dikhaskan', 'Kebenaran'] as $opt)
                                            <option value="{{ $opt }}" {{ $sel('taraf_tapak', $opt) }}>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Jenis Bangunan <span class="text-danger">*</span></label>
                                    <select name="jenis_bangunan" class="form-select" required>
                                        <option value="">-- Sila Pilih --</option>
                                        @foreach(['Batu', 'Kayu', 'Campuran'] as $opt)
                                            <option value="{{ $opt }}" {{ $sel('jenis_bangunan', $opt) }}>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Tingkat Bangunan <span class="text-danger">*</span></label>
                                    <select name="tingkat_bangunan" class="form-select" required>
                                        <option value="">-- Sila Pilih --</option>
                                        @foreach(['Setingkat', 'Dua Tingkat'] as $opt)
                                            <option value="{{ $opt }}" {{ $sel('tingkat_bangunan', $opt) }}>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">No. Lot / Geran Tanah <span class="text-muted fw-normal">(Pilihan)</span></label>
                                    <input type="text" name="no_lot_geran" class="form-control" value="{{ $val('no_lot_geran') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">
                                        Tahun Didirikan
                                        @if(!$adalahSediaAda)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(Pilihan)</span>@endif
                                    </label>
                                    <input type="number" name="tahun_didirikan" min="1800" max="{{ date('Y') }}" class="form-control" value="{{ $val('tahun_didirikan') }}" placeholder="{{ $adalahSediaAda ? 'Kosongkan jika tiada rekod' : '' }}" {{ $adalahSediaAda ? '' : 'required' }}>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">
                                        Perbelanjaan Pembinaan (RM)
                                        @if(!$adalahSediaAda)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(Pilihan)</span>@endif
                                    </label>
                                    <input type="number" step="0.01" min="0" name="jumlah_perbelanjaan" class="form-control" value="{{ $val('jumlah_perbelanjaan') }}" placeholder="{{ $adalahSediaAda ? 'Kosongkan jika dibina pemaju' : '' }}" {{ $adalahSediaAda ? '' : 'required' }}>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        Nama Surau Berdekatan
                                        @if(!$adalahSediaAda)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(Pilihan)</span>@endif
                                    </label>
                                    <input type="text" name="nama_surau_berdekatan" class="form-control" value="{{ $val('nama_surau_berdekatan') }}" {{ $adalahSediaAda ? '' : 'required' }}>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        Jarak Surau Berdekatan (KM)
                                        @if(!$adalahSediaAda)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(Pilihan)</span>@endif
                                    </label>
                                    <input type="number" step="0.1" min="0" name="jarak_surau_berdekatan" class="form-control" value="{{ $val('jarak_surau_berdekatan') }}" {{ $adalahSediaAda ? '' : 'required' }}>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between pt-4 mt-4 border-top">
                                <button type="button" class="btn btn-light border btn-sm fw-semibold px-3 js-nav-tab" data-target-tab="btn-tab-am">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Sebelumnya
                                </button>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold px-3 js-nav-tab" data-target-tab="btn-tab-bank">
                                    Seterusnya: Bank &amp; Kewangan <i class="fa-solid fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>

                        {{-- ════════════════════════════════════════════ --}}
                        {{-- TAB 3: BANK & SUMBER KEWANGAN                --}}
                        {{-- ════════════════════════════════════════════ --}}
                        <div class="tab-pane fade {{ $tabAktifAwal === 'tab-bank' ? 'show active' : '' }}" id="tab-bank" role="tabpanel" data-tab-label="3. Bank & Kewangan">
                            <div class="pb-3 mb-4 border-bottom">
                                <h6 class="fw-bold text-dark mb-1">3. Maklumat Bank &amp; Sumber Kewangan</h6>
                                <small class="text-muted">Jika akaun bank belum dibuka (menunggu AGM Bil. 1), medan bank boleh dikosongkan dan dilengkapkan oleh Bendahari di Modul Kewangan.</small>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nama Bank</label>
                                    <input type="text" name="nama_bank" list="senaraiBankMalaysia" class="form-control" value="{{ $val('nama_bank') }}" placeholder="Pilih atau taip nama bank...">
                                    <datalist id="senaraiBankMalaysia">
                                        <option value="Bank Islam Malaysia Berhad">
                                        <option value="Maybank Islamic">
                                        <option value="CIMB Islamic Bank">
                                        <option value="Bank Muamalat Malaysia Berhad">
                                        <option value="Bank Rakyat">
                                        <option value="RHB Islamic Bank">
                                        <option value="Agrobank">
                                        <option value="Affin Islamic Bank">
                                        <option value="Bank Simpanan Nasional (BSN)">
                                        <option value="Public Islamic Bank">
                                        <option value="Hong Leong Islamic Bank">
                                        <option value="AmBank Islamic">
                                    </datalist>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">No. Akaun Bank</label>
                                    <input type="text" name="no_akaun_bank" inputmode="numeric" pattern="[0-9]*" data-digits-only maxlength="30" class="form-control font-monospace" value="{{ $val('no_akaun_bank') }}" placeholder="Nombor sahaja">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Tarikh Akaun Bank Dibuka</label>
                                    <input type="date" name="tarikh_pembukaan_akaun" max="{{ date('Y-m-d') }}" class="form-control @error('tarikh_pembukaan_akaun') is-invalid @enderror" value="{{ old('tarikh_pembukaan_akaun', $surau->tarikh_pembukaan_akaun?->format('Y-m-d')) }}">
                                    @error('tarikh_pembukaan_akaun') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text" style="font-size: 11px;">Digunakan oleh Modul Kewangan untuk menentukan mula wajib muat naik penyata bank.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Alamat Cawangan Bank</label>
                                    <textarea name="alamat_bank" class="form-control" rows="2">{{ $val('alamat_bank') }}</textarea>
                                </div>

                                {{-- Penama Akaun Bank --}}
                                <div class="col-12">
                                    <div class="border rounded-3 p-3 bg-light">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <div class="fw-semibold small text-dark">
                                                <i class="fa-solid fa-users me-1 text-primary"></i> Penama Akaun Bank
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                @if($gunaJson)
                                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> DIDAFTARKAN JAWI</span>
                                                @elseif($penamaAkaun->count() === 3)
                                                    <span class="badge bg-primary"><i class="fa-solid fa-users me-1"></i> DARI MAKLUMAT AJK</span>
                                                @else
                                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> BELUM LENGKAP ({{ $penamaAkaun->count() }}/3)</span>
                                                @endif
                                                @if($profilLengkap && !$gunaJson && $penamaAkaun->count() < 3)
                                                    <a href="{{ route('surau.jawatankuasa.edit') }}" class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                        Urus Senarai AJK <i class="fa-solid fa-arrow-right ms-1"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                        <p class="small text-muted mb-2" style="font-size: 0.76rem;">
                                            @if($gunaJson)
                                                Penama didaftarkan secara automatik apabila JAWI mengesahkan keputusan Mesyuarat Agung Tahunan.
                                            @else
                                                Penama didaftarkan secara automatik apabila JAWI mengesahkan keputusan Mesyuarat Agung Tahunan. Paparan sementara berdasarkan Maklumat Jawatankuasa.
                                            @endif
                                        </p>
                                        @if($gunaJson)
                                            <div class="row g-2">
                                                @foreach($penamaJson as $item)
                                                    <div class="col-md-4">
                                                        <div class="bg-white border border-success-subtle rounded-2 p-2 h-100">
                                                            <div class="text-muted small text-uppercase fw-semibold mb-1">{{ $item['jawatan'] }}</div>
                                                            <div class="fw-semibold small">{{ $item['nama'] }}</div>
                                                            @if(!empty($item['ic_no']))
                                                                <div class="text-muted" style="font-size: 0.74rem;"><i class="fa-solid fa-id-card me-1"></i>{{ $item['ic_no'] }}</div>
                                                            @endif
                                                            @if(!empty($item['no_tel']))
                                                                <div class="text-muted" style="font-size: 0.74rem;"><i class="fa-solid fa-phone me-1"></i>{{ $item['no_tel'] }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @elseif($penamaAkaun->isNotEmpty())
                                            <div class="row g-2">
                                                @foreach($penamaAkaun as $penama)
                                                    <div class="col-md-4">
                                                        <div class="bg-white border rounded-2 p-2 h-100">
                                                            <div class="text-muted small text-uppercase fw-semibold mb-1">{{ $penama->jawatan }}</div>
                                                            <div class="fw-semibold small">{{ $penama->nama }}</div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-muted small">
                                                <i class="fa-solid fa-circle-info me-1"></i>
                                                Sila lengkapkan maklumat Pengerusi, Setiausaha dan Bendahari di menu Maklumat Jawatankuasa.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Sumber Kewangan + Cip Tambah Pantas --}}
                                <div class="col-12">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 mt-1">
                                        <label class="form-label fw-semibold small mb-0">Sumber Kewangan Surau</label>
                                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="btnTambahSumber">
                                            <i class="fa-solid fa-plus me-1"></i> Tambah Baris
                                        </button>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1.5 mb-2">
                                        <span class="text-muted me-1" style="font-size: 0.72rem;">Tambah pantas:</span>
                                        @foreach(['Derma Jumaat', 'Tabung Surau', 'Yuran Ahli', 'Sumbangan Korporat', 'Bantuan MAIWP / JAWI'] as $cadanganSumber)
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 chip-sumber js-chip-sumber me-1 mb-1" data-sumber="{{ $cadanganSumber }}">
                                                + {{ $cadanganSumber }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <div id="senaraiSumber">
                                        @foreach($sumberList as $sumber)
                                            <div class="input-group input-group-sm mb-2 sumber-row">
                                                <input type="text" name="sumber_kewangan[]" class="form-control" value="{{ $sumber }}" placeholder="Cth: Derma Jumaat / Yuran Ahli / Sumbangan Korporat">
                                                <button type="button" class="btn btn-outline-danger btn-buang-sumber" title="Buang"><i class="fa-solid fa-trash"></i></button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between pt-4 mt-4 border-top">
                                <button type="button" class="btn btn-light border btn-sm fw-semibold px-3 js-nav-tab" data-target-tab="btn-tab-tapak">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Sebelumnya
                                </button>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold px-3 js-nav-tab" data-target-tab="btn-tab-penduduk">
                                    Seterusnya: Penduduk &amp; Aktiviti <i class="fa-solid fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>

                        {{-- ════════════════════════════════════════════ --}}
                        {{-- TAB 4: PENDUDUK & AKTIVITI SURAU             --}}
                        {{-- ════════════════════════════════════════════ --}}
                        <div class="tab-pane fade {{ $tabAktifAwal === 'tab-penduduk' ? 'show active' : '' }}" id="tab-penduduk" role="tabpanel" data-tab-label="4. Penduduk & Aktiviti">
                            <div class="pb-3 mb-4 border-bottom">
                                <h6 class="fw-bold text-dark mb-1">4. Anggaran Penduduk &amp; Aktiviti Surau</h6>
                                <small class="text-muted">Anggaran penduduk Islam sekitar kariah dan kekerapan pengimarahan bulanan surau.</small>
                            </div>

                            {{-- Ringkasan Kiraan Langsung --}}
                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <div class="stat-live-box p-3 d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="text-muted fw-semibold" style="font-size: 0.72rem;">JUMLAH PENDUDUK ISLAM</div>
                                            <div class="fs-4 fw-bold font-monospace text-primary" id="liveJumlahPenduduk">0</div>
                                        </div>
                                        <i class="fa-solid fa-users fa-xl text-primary opacity-25"></i>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="stat-live-box p-3 d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="text-muted fw-semibold" style="font-size: 0.72rem;">JUMLAH AKTIVITI / SEBULAN</div>
                                            <div class="fs-4 fw-bold font-monospace text-primary" id="liveJumlahAktiviti">0</div>
                                        </div>
                                        <i class="fa-solid fa-calendar-days fa-xl text-primary opacity-25"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        Jumlah Penduduk Islam Lelaki
                                        @if(!$adalahSediaAda)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(Pilihan)</span>@endif
                                    </label>
                                    <input type="number" min="0" name="penduduk_lelaki" id="inputPendudukLelaki" class="form-control js-live-penduduk" value="{{ $val('penduduk_lelaki') }}" {{ $adalahSediaAda ? '' : 'required' }}>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        Jumlah Penduduk Islam Perempuan
                                        @if(!$adalahSediaAda)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(Pilihan)</span>@endif
                                    </label>
                                    <input type="number" min="0" name="penduduk_perempuan" id="inputPendudukPerempuan" class="form-control js-live-penduduk" value="{{ $val('penduduk_perempuan') }}" {{ $adalahSediaAda ? '' : 'required' }}>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Kelas Pengajian (Sebulan)</label>
                                    <input type="number" min="0" name="kelas_pengajian_sebulan" class="form-control js-live-aktiviti" value="{{ $val('kelas_pengajian_sebulan') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Ceramah / Syarahan Umum (Sebulan)</label>
                                    <input type="number" min="0" name="ceramah_sebulan" class="form-control js-live-aktiviti" value="{{ $val('ceramah_sebulan') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Kelas Didikan Kanak-Kanak (Sebulan)</label>
                                    <input type="number" min="0" name="kelas_kanak_sebulan" class="form-control js-live-aktiviti" value="{{ $val('kelas_kanak_sebulan') }}">
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 mt-4 border-top">
                                <button type="button" class="btn btn-light border btn-sm fw-semibold px-3 js-nav-tab" data-target-tab="btn-tab-bank">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Sebelumnya
                                </button>
                                <div class="d-flex flex-wrap gap-2">
                                    @if(!$profilLengkap && $adalahSediaAda)
                                        <button type="submit" formnovalidate class="btn btn-outline-primary btn-sm fw-semibold px-3 js-btn-simpan-draf">
                                            <i class="fa-solid fa-file-pen me-1"></i> Simpan Draf
                                        </button>
                                    @endif
                                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-4 js-btn-simpan-lengkap">
                                        <i class="fa-solid {{ !$profilLengkap && !$adalahSediaAda ? 'fa-circle-check' : 'fa-floppy-disk' }} me-1"></i>
                                        @if($profilLengkap)
                                            Simpan Maklumat Surau
                                        @elseif(!$adalahSediaAda)
                                            Sahkan Maklumat Surau
                                        @else
                                            Simpan &amp; Lengkapkan Profil
                                        @endif
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- ════════════════════════════════════════════════════════════════ --}}
            {{-- SIDE PANEL KANAN STICKY BERTAB: TINDAKAN & PAUTAN PANTAS        --}}
            {{-- ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-4 col-xl-3">
                <div class="position-sticky" style="top: 1.25rem;">
                    <div class="maklumat-card overflow-hidden">
                        <div class="p-2.5 border-bottom bg-white">
                            <ul class="nav nav-pills nav-fill maklumat-side-tabs" id="tabPanelKananMaklumat" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                            id="side-maklumat-tindakan-btn"
                                            data-bs-toggle="tab"
                                            data-bs-target="#side-maklumat-tindakan"
                                            type="button"
                                            role="tab"
                                            aria-controls="side-maklumat-tindakan"
                                            aria-selected="true">
                                        <i class="fa-solid fa-bolt"></i>
                                        <span>Tindakan</span>
                                        <span class="badge rounded-pill bg-white text-primary border font-monospace fw-bold" id="badgePeratusLengkap" style="font-size: 0.65rem; padding: 0.18rem 0.42rem;">0%</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                            id="side-maklumat-pautan-btn"
                                            data-bs-toggle="tab"
                                            data-bs-target="#side-maklumat-pautan"
                                            type="button"
                                            role="tab"
                                            aria-controls="side-maklumat-pautan"
                                            aria-selected="false">
                                        <i class="fa-solid fa-compass"></i>
                                        <span>Pautan</span>
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="tab-content" id="tabPanelKananMaklumatContent">
                            {{-- TAB KANAN 1: TINDAKAN SIMPAN & KEMAJUAN PROFIL --}}
                            <div class="tab-pane fade show active p-3" id="side-maklumat-tindakan" role="tabpanel" aria-labelledby="side-maklumat-tindakan-btn">
                                <div class="d-flex align-items-center justify-content-between mb-1.5 small">
                                    <span class="fw-semibold text-muted" style="font-size: 0.76rem;">Kemajuan Profil</span>
                                    <span class="text-muted" style="font-size: 0.72rem;">4 Bahagian</span>
                                </div>
                                <div class="progress mb-3" style="height: 8px; border-radius: 999px;">
                                    <div class="progress-bar bg-primary" id="barPeratusLengkap" role="progressbar" style="width: 0%; transition: width 0.25s ease;"></div>
                                </div>

                                {{-- Senarai Lompat Pantas 4 Tab --}}
                                <div class="d-flex flex-column gap-1 mb-3">
                                    <a class="side-step-link {{ $tabAktifAwal === 'tab-am' ? 'is-current' : '' }} js-nav-tab" data-target-tab="btn-tab-am" data-side-tab="tab-am">
                                        <span><i class="fa-solid fa-circle-info me-2 text-primary opacity-75"></i>1. Maklumat Am</span>
                                        <i class="fa-regular fa-circle" id="side-icon-tab-am"></i>
                                    </a>
                                    <a class="side-step-link {{ $tabAktifAwal === 'tab-tapak' ? 'is-current' : '' }} js-nav-tab" data-target-tab="btn-tab-tapak" data-side-tab="tab-tapak">
                                        <span><i class="fa-solid fa-building me-2 text-primary opacity-75"></i>2. Tapak &amp; Bangunan</span>
                                        <i class="fa-regular fa-circle" id="side-icon-tab-tapak"></i>
                                    </a>
                                    <a class="side-step-link {{ $tabAktifAwal === 'tab-bank' ? 'is-current' : '' }} js-nav-tab" data-target-tab="btn-tab-bank" data-side-tab="tab-bank">
                                        <span><i class="fa-solid fa-building-columns me-2 text-primary opacity-75"></i>3. Bank &amp; Kewangan</span>
                                        <i class="fa-regular fa-circle" id="side-icon-tab-bank"></i>
                                    </a>
                                    <a class="side-step-link {{ $tabAktifAwal === 'tab-penduduk' ? 'is-current' : '' }} js-nav-tab" data-target-tab="btn-tab-penduduk" data-side-tab="tab-penduduk">
                                        <span><i class="fa-solid fa-people-group me-2 text-primary opacity-75"></i>4. Penduduk &amp; Aktiviti</span>
                                        <i class="fa-regular fa-circle" id="side-icon-tab-penduduk"></i>
                                    </a>
                                </div>

                                <div class="d-grid gap-2 pt-2 border-top">
                                    <button type="submit" class="btn btn-primary fw-bold js-btn-simpan-lengkap">
                                        <i class="fa-solid {{ !$profilLengkap && !$adalahSediaAda ? 'fa-circle-check' : 'fa-floppy-disk' }} me-1"></i>
                                        @if($profilLengkap)
                                            Simpan Maklumat Surau
                                        @elseif(!$adalahSediaAda)
                                            Sahkan Maklumat Surau
                                        @else
                                            Simpan &amp; Lengkapkan Profil
                                        @endif
                                    </button>

                                    @if(!$profilLengkap && $adalahSediaAda)
                                        <button type="submit" formnovalidate class="btn btn-outline-primary btn-sm fw-semibold js-btn-simpan-draf">
                                            <i class="fa-solid fa-file-pen me-1"></i> Simpan Draf Dahulu
                                        </button>
                                    @endif
                                </div>

                                <div id="notisBelumSimpan" class="alert alert-warning py-1.5 px-2.5 mt-3 mb-0 small d-none" style="font-size: 0.73rem;">
                                    <i class="fa-solid fa-pen-to-square me-1"></i> Terdapat perubahan belum disimpan.
                                </div>
                            </div>

                            {{-- TAB KANAN 2: PAUTAN PANTAS SURAU --}}
                            <div class="tab-pane fade small" id="side-maklumat-pautan" role="tabpanel" aria-labelledby="side-maklumat-pautan-btn">
                                <div class="list-group list-group-flush rounded-bottom">
                                    @if($profilLengkap)
                                        <a href="{{ route('surau.jawatankuasa.edit') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                            <span><i class="fa-solid fa-users text-primary me-2"></i> Maklumat Jawatankuasa</span>
                                            <span class="badge bg-primary-subtle text-primary border">{{ $bilAjk }} AJK</span>
                                        </a>
                                    @else
                                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3 text-muted">
                                            <span><i class="fa-solid fa-users me-2"></i> Maklumat Jawatankuasa</span>
                                            <span class="badge bg-light text-secondary border">{{ $bilAjk }} AJK</span>
                                        </div>
                                    @endif

                                    @if($surau->adaSuratPendaftaranLama())
                                        <a href="{{ route('surau.surat-pendaftaran-lama', $surau) }}" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                            <span><i class="fa-solid fa-file-pdf text-danger me-2"></i> Surat Pendaftaran JAWI</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square text-muted fa-xs"></i>
                                        </a>
                                    @elseif($surau->application?->bolehCetakSuratPendaftaran())
                                        <a href="{{ route('laporan.permohonan.surat-pendaftaran', $surau->application) }}" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                            <span><i class="fa-solid fa-file-circle-check text-success me-2"></i> Surat Pengesahan (PDF)</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square text-muted fa-xs"></i>
                                        </a>
                                    @endif

                                    @if($profilLengkap)
                                        <a href="{{ route('surau.agm.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                            <span><i class="fa-solid fa-people-roof text-primary me-2"></i> Mesyuarat AGM</span>
                                            <i class="fa-solid fa-chevron-right text-muted fa-xs"></i>
                                        </a>
                                        <a href="{{ route('surau.kewangan_v2.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                            <span><i class="fa-solid fa-coins text-primary me-2"></i> Pusat Kewangan Surau</span>
                                            <i class="fa-solid fa-chevron-right text-muted fa-xs"></i>
                                        </a>
                                    @endif

                                    <a href="{{ route('dashboard') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-gauge-high text-secondary me-2"></i> Papan Pemuka Surau</span>
                                        <i class="fa-solid fa-chevron-right text-muted fa-xs"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

@push('scripts')
<script>
(function () {
    const initHalamanMaklumatSurau = function () {
        const form = document.getElementById('formMaklumatSurau');
        if (!form) return;

        const inputTindakan = document.getElementById('inputTindakanMaklumat');
        const inputActiveTab = document.getElementById('inputActiveTabMaklumat');
        const notisBelumSimpan = document.getElementById('notisBelumSimpan');
        let adaPerubahan = false;
        let sedangHantar = false;

        // Helper tukar tab (guna Bootstrap 5 jika tersedia, dengan sandaran DOM terus agar 100% berfungsi)
        const selarasSideTab = function (paneId) {
            if (inputActiveTab) inputActiveTab.value = paneId;
            document.querySelectorAll('.side-step-link').forEach(link => {
                link.classList.toggle('is-current', link.dataset.sideTab === paneId);
            });
        };

        const bukaTab = function (tabBtnId) {
            const targetBtn = document.getElementById(tabBtnId);
            if (!targetBtn) return;
            const targetPaneSelector = targetBtn.getAttribute('data-bs-target');
            const targetPane = targetPaneSelector ? document.querySelector(targetPaneSelector) : null;

            if (window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(targetBtn).show();
            } else {
                document.querySelectorAll('#maklumatSurauTabs .nav-link').forEach(b => {
                    b.classList.remove('active');
                    b.setAttribute('aria-selected', 'false');
                });
                document.querySelectorAll('#maklumatSurauTabsContent > .tab-pane').forEach(p => {
                    p.classList.remove('show', 'active');
                });
                targetBtn.classList.add('active');
                targetBtn.setAttribute('aria-selected', 'true');
                if (targetPane) targetPane.classList.add('show', 'active');
            }

            if (targetPane) {
                selarasSideTab(targetPane.id);
            }
            document.getElementById('maklumatSurauTabs')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };

        // 1. Mod Simpan (Draf vs Lengkap/Sahkan)
        document.querySelectorAll('.js-btn-simpan-draf').forEach(btn => {
            btn.addEventListener('click', () => { if (inputTindakan) inputTindakan.value = 'draf'; });
        });
        document.querySelectorAll('.js-btn-simpan-lengkap').forEach(btn => {
            btn.addEventListener('click', () => { if (inputTindakan) inputTindakan.value = 'lengkap'; });
        });

        // 2. Navigasi antara Tab + selaraskan sorotan pada panel kanan
        document.querySelectorAll('.js-nav-tab').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                bukaTab(btn.dataset.targetTab);
            });
        });

        document.querySelectorAll('#maklumatSurauTabs button[data-bs-toggle="tab"]').forEach(btn => {
            btn.addEventListener('shown.bs.tab', () => {
                const targetId = (btn.getAttribute('data-bs-target') || '').replace('#', '');
                selarasSideTab(targetId);
            });
        });

        // 3. Kotak pilihan "Sama seperti Alamat Surau" (salin serta-merta + segerak langsung + amaran jelas jika kosong)
        const alamatSurau = document.getElementById('inputAlamatSurau');
        const alamatSurat = document.getElementById('inputAlamatSurat');
        const chkSama = document.getElementById('chkAlamatSama');
        const infoAlamatSama = document.getElementById('infoAlamatSama');
        const amaranAlamatKosong = document.getElementById('amaranAlamatKosong');

        const selarasAlamat = function (fokusJikaKosong = false) {
            if (!chkSama || !alamatSurau || !alamatSurat) return;
            const ditanda = chkSama.checked;
            const adaAlamatSurau = alamatSurau.value.trim() !== '';

            alamatSurat.classList.toggle('bg-light', ditanda);

            if (!ditanda) {
                infoAlamatSama?.classList.add('d-none');
                amaranAlamatKosong?.classList.add('d-none');
                return;
            }

            if (adaAlamatSurau) {
                alamatSurat.value = alamatSurau.value;
                alamatSurat.classList.remove('is-invalid');
                infoAlamatSama?.classList.remove('d-none');
                amaranAlamatKosong?.classList.add('d-none');
            } else {
                infoAlamatSama?.classList.add('d-none');
                amaranAlamatKosong?.classList.remove('d-none');
                if (fokusJikaKosong) {
                    alamatSurau.focus();
                }
            }
        };

        if (chkSama) {
            chkSama.addEventListener('change', function () {
                selarasAlamat(true);
                tandakanBerubah();
                kemaskiniKemajuanTab();
            });
        }
        if (alamatSurau) {
            alamatSurau.addEventListener('input', function () {
                if (chkSama && chkSama.checked) {
                    selarasAlamat(false);
                }
            });
        }
        if (alamatSurat) {
            alamatSurat.addEventListener('input', function () {
                if (chkSama && alamatSurau && alamatSurat.value !== alamatSurau.value) {
                    chkSama.checked = false;
                    alamatSurat.classList.remove('bg-light');
                    infoAlamatSama?.classList.add('d-none');
                    amaranAlamatKosong?.classList.add('d-none');
                }
            });
        }

        // 4. Kawasan Lain-lain
        const kawasan = document.getElementById('kawasan_surau');
        const divLain = document.getElementById('divKawasanLain');
        const inputKawasanLain = document.getElementById('inputKawasanLain');
        kawasan?.addEventListener('change', () => {
            const isLain = kawasan.value === 'Lain-lain';
            divLain?.classList.toggle('d-none', !isLain);
            if (inputKawasanLain) inputKawasanLain.required = isLain;
            kemaskiniKemajuanTab();
        });

        // 5. Medan nombor sahaja
        form.querySelectorAll('[data-digits-only]').forEach(el => { el.value = el.value.replace(/\D+/g, ''); });
        form.addEventListener('input', (e) => {
            if (e.target.matches('[data-digits-only]')) {
                e.target.value = e.target.value.replace(/\D+/g, '');
            }
        });

        // 6. Sumber kewangan dinamik + cip tambah pantas
        const senarai = document.getElementById('senaraiSumber');
        const tambahBarisSumber = (nilai = '') => {
            if (!senarai) return;
            const rows = senarai.querySelectorAll('.sumber-row input');
            if (nilai) {
                for (const inp of rows) {
                    if (inp.value.trim().toLowerCase() === nilai.toLowerCase()) {
                        inp.focus();
                        return;
                    }
                }
                for (const inp of rows) {
                    if (inp.value.trim() === '') {
                        inp.value = nilai;
                        tandakanBerubah();
                        kemaskiniKemajuanTab();
                        return;
                    }
                }
            }
            const row = senarai.querySelector('.sumber-row').cloneNode(true);
            const inp = row.querySelector('input');
            inp.value = nilai;
            senarai.appendChild(row);
            if (!nilai) inp.focus();
            tandakanBerubah();
            kemaskiniKemajuanTab();
        };

        document.getElementById('btnTambahSumber')?.addEventListener('click', () => tambahBarisSumber(''));
        document.querySelectorAll('.js-chip-sumber').forEach(chip => {
            chip.addEventListener('click', () => tambahBarisSumber(chip.dataset.sumber || ''));
        });
        senarai?.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-buang-sumber');
            if (!btn) return;
            const rows = senarai.querySelectorAll('.sumber-row');
            if (rows.length > 1) {
                btn.closest('.sumber-row').remove();
            } else {
                rows[0].querySelector('input').value = '';
            }
            tandakanBerubah();
            kemaskiniKemajuanTab();
        });

        // 7. Kiraan langsung Penduduk & Aktiviti (Tab 4)
        const livePenduduk = document.getElementById('liveJumlahPenduduk');
        const liveAktiviti = document.getElementById('liveJumlahAktiviti');
        const kemaskiniKiraanLangsung = () => {
            let jPend = 0;
            form.querySelectorAll('.js-live-penduduk').forEach(el => { jPend += Math.max(0, parseInt(el.value || '0', 10) || 0); });
            let jAkt = 0;
            form.querySelectorAll('.js-live-aktiviti').forEach(el => { jAkt += Math.max(0, parseInt(el.value || '0', 10) || 0); });
            if (livePenduduk) livePenduduk.textContent = jPend.toLocaleString('ms-MY');
            if (liveAktiviti) liveAktiviti.textContent = jAkt.toLocaleString('ms-MY');
        };
        form.querySelectorAll('.js-live-penduduk, .js-live-aktiviti').forEach(el => el.addEventListener('input', kemaskiniKiraanLangsung));
        kemaskiniKiraanLangsung();

        // 8. Pengiraan Peratus Kelengkapan & Status Ikon Setiap Tab + Panel Kanan
        const tabIds = ['tab-am', 'tab-tapak', 'tab-bank', 'tab-penduduk'];
        const isFieldVisuallyEnabled = (el) => {
            if (el.disabled) return false;
            if (el.closest('.d-none')) return false;
            return true;
        };

        const kemaskiniKemajuanTab = () => {
            let jumlahWajib = 0;
            let diisiWajib = 0;

            tabIds.forEach(tabId => {
                const pane = document.getElementById(tabId);
                const icon = document.getElementById('icon-' + tabId);
                const sideIcon = document.getElementById('side-icon-' + tabId);
                if (!pane) return;

                const reqFields = [...pane.querySelectorAll('input[required], select[required], textarea[required]')].filter(isFieldVisuallyEnabled);
                let tabLengkap = true;

                if (reqFields.length > 0) {
                    reqFields.forEach(el => {
                        jumlahWajib++;
                        const valStr = String(el.value || '').trim();
                        if (valStr !== '') diisiWajib++;
                        else tabLengkap = false;
                    });
                } else {
                    const anyFilled = [...pane.querySelectorAll('input:not([type="checkbox"]), select, textarea')]
                        .filter(isFieldVisuallyEnabled)
                        .some(el => {
                            const v = String(el.value || '').trim();
                            return v !== '' && v !== '0';
                        });
                    tabLengkap = anyFilled;
                }

                if (icon) {
                    icon.className = tabLengkap
                        ? 'fa-solid fa-circle-check text-success tab-status-icon ms-1'
                        : 'fa-regular fa-circle text-muted opacity-50 tab-status-icon ms-1';
                }
                if (sideIcon) {
                    sideIcon.className = tabLengkap
                        ? 'fa-solid fa-circle-check text-success'
                        : 'fa-regular fa-circle text-muted opacity-50';
                }
            });

            const peratus = jumlahWajib > 0 ? Math.round((diisiWajib / jumlahWajib) * 100) : 100;
            const badge = document.getElementById('badgePeratusLengkap');
            const bar = document.getElementById('barPeratusLengkap');
            if (badge) badge.textContent = peratus + '%';
            if (bar) {
                bar.style.width = peratus + '%';
                bar.classList.toggle('bg-success', peratus === 100);
                bar.classList.toggle('bg-primary', peratus < 100);
            }
        };

        // 9. Penandaan ralat pelayan pada medan & tab
        const serverErrorKeys = {!! json_encode($errors->keys()) !!};
        serverErrorKeys.forEach(key => {
            const name = key.includes('.') ? key.split('.')[0] + '[]' : key;
            form.querySelectorAll(`[name="${name}"]`).forEach(el => {
                el.classList.add('is-invalid');
                const pane = el.closest('.tab-pane');
                if (pane) document.getElementById('btn-' + pane.id)?.classList.add('has-tab-error');
            });
        });

        // 10. Amaran perubahan belum disimpan
        const tandakanBerubah = () => {
            if (!adaPerubahan) {
                adaPerubahan = true;
                notisBelumSimpan?.classList.remove('d-none');
            }
        };
        form.addEventListener('input', (e) => {
            if (e.target.classList.contains('is-invalid') && e.target.checkValidity()) {
                e.target.classList.remove('is-invalid');
            }
            tandakanBerubah();
            kemaskiniKemajuanTab();
        });
        form.addEventListener('change', (e) => {
            if (e.target.classList.contains('is-invalid') && e.target.checkValidity()) {
                e.target.classList.remove('is-invalid');
            }
            tandakanBerubah();
            kemaskiniKemajuanTab();
        });

        window.addEventListener('beforeunload', (e) => {
            if (adaPerubahan && !sedangHantar) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        kemaskiniKemajuanTab();

        // 11. Validasi merentas semua 4 tab + auto-lompat ke tab pertama yang bermasalah
        const escapeHtml = (s) => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const labelFor = (el) => {
            const group = el.closest('[class*="col-"]') || el.parentElement;
            const label = group?.querySelector('label');
            return (label?.textContent || el.name || 'Medan').replace(/\*/g, '').replace(/\(Pilihan\)/gi, '').trim();
        };
        const reasonFor = (el) => {
            const v = el.validity;
            if (v.valueMissing) return 'wajib diisi';
            if (v.rangeUnderflow) return `mestilah sekurang-kurangnya ${el.min}`;
            if (v.rangeOverflow) return `tidak boleh melebihi ${el.max}`;
            if (v.patternMismatch) return 'format tidak sah';
            return el.validationMessage || 'tidak sah';
        };

        form.addEventListener('submit', function (e) {
            const submitter = e.submitter || form.querySelector('.js-btn-simpan-lengkap');
            const abaikanValidasi = (inputTindakan?.value === 'draf') || (submitter && submitter.hasAttribute('formnovalidate'));

            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            document.querySelectorAll('#maklumatSurauTabs .nav-link').forEach(b => b.classList.remove('has-tab-error'));

            const invalid = abaikanValidasi
                ? []
                : [...form.querySelectorAll('input, select, textarea')]
                    .filter(el => isFieldVisuallyEnabled(el) && !el.checkValidity());

            if (invalid.length === 0) {
                sedangHantar = true;
                if (submitter) {
                    submitter.disabled = true;
                    submitter.classList.add('opacity-75', 'disabled');
                    submitter.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';
                }
                return;
            }

            e.preventDefault();
            invalid.forEach(el => {
                el.classList.add('is-invalid');
                const pane = el.closest('.tab-pane');
                if (pane) document.getElementById('btn-' + pane.id)?.classList.add('has-tab-error');
            });

            const firstInvalid = invalid[0];
            const firstPane = firstInvalid.closest('.tab-pane');
            const fokusPertama = () => {
                if (firstPane) bukaTab('btn-' + firstPane.id);
                setTimeout(() => {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus({ preventScroll: true });
                }, 220);
            };

            const items = invalid.slice(0, 10).map(el => {
                const pane = el.closest('.tab-pane');
                const tabTag = pane?.dataset?.tabLabel ? `<span class="text-muted">[${escapeHtml(pane.dataset.tabLabel)}]</span> ` : '';
                return `<li>${tabTag}<strong>${escapeHtml(labelFor(el))}</strong> ${escapeHtml(reasonFor(el))}</li>`;
            }).join('');

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Borang Belum Lengkap',
                    html: `<div class="text-start small">Sila lengkapkan ${invalid.length} medan berikut:<ul class="mt-2 mb-0 ps-3">${items}</ul></div>`,
                    confirmButtonText: 'Semak Medan',
                    confirmButtonColor: '#1e40af',
                }).then(fokusPertama);
            } else {
                alert('Sila lengkapkan medan yang ditanda merah.');
                fokusPertama();
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHalamanMaklumatSurau);
    } else {
        initHalamanMaklumatSurau();
    }
})();
</script>
@endpush

@endsection
