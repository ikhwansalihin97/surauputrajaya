@extends('layouts.app')

@push('styles')
<style>
    .ajk-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
    }

    .ajk-tabs {
        gap: 0.4rem;
    }

    .ajk-tabs .nav-link {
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

    .ajk-tabs .nav-link:hover:not(.active) {
        background-color: #eff6ff;
        border-color: #bfdbfe;
        color: #1e3a8a;
    }

    .ajk-tabs .nav-link.active {
        background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
        border-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.22);
    }

    .ajk-tabs .nav-link.active .tab-badge-count {
        background-color: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        border-color: transparent !important;
    }

    .ajk-tabs .nav-link.has-tab-error:not(.active) {
        border-color: #fca5a5;
        background-color: #fef2f2;
        color: #b91c1c;
    }

    .penggal-option-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 0.75rem;
        background-color: #f8fafc;
        transition: all 0.16s ease;
        cursor: pointer;
    }

    .penggal-option-card:hover {
        border-color: #93c5fd;
        background-color: #f0f7ff;
    }

    .penggal-option-card.is-selected {
        border-color: #1d4ed8;
        background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
        box-shadow: 0 4px 12px rgba(29, 78, 216, 0.12);
    }

    .upload-dropzone {
        border: 1.5px dashed #93c5fd;
        border-radius: 0.75rem;
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        transition: all 0.16s ease;
    }

    .upload-dropzone:hover {
        border-color: #1d4ed8;
        background-color: #eff6ff;
    }

    .upload-dropzone.has-file {
        border-style: solid;
        border-color: #86efac;
        background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
    }

    .member-corp-box {
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        background-color: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .member-corp-box:focus-within {
        border-color: #93c5fd;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.08);
    }

    .side-check-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.55rem 0.7rem;
        border-radius: 0.55rem;
        font-size: 0.81rem;
        color: #334155;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.14s ease;
    }

    .side-check-link:hover {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #1e3a8a;
    }

    .side-check-link.is-current {
        background-color: #eff6ff;
        border-color: #bfdbfe;
        color: #1e3a8a;
        font-weight: 700;
    }

    .akaun-preview-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.45rem 0.6rem;
        border-radius: 0.5rem;
        background-color: #f8fafc;
        border: 1px solid #f1f5f9;
        font-size: 0.78rem;
    }
</style>
@endpush

@section('content')

@php
    $wajib   = \App\Models\SurauCommittee::JAWATAN_WAJIB;
    $maksAjk = \App\Models\SurauCommittee::MAKS_AJK;
    $kosong  = ['nama' => '', 'ic_no' => '', 'alamat' => '', 'no_tel' => '', 'email' => ''];
    $alamatSurauDefault = collect(preg_split('/\r\n|\r|\n/', (string) ($surau->alamat_surau ?: $surau->alamat_surat)))
        ->map(fn ($l) => trim($l, " \t,"))
        ->filter()
        ->implode(', ');

    if (old('utama')) {
        $utama = collect($wajib)->mapWithKeys(fn ($j, $i) => [$j => array_merge($kosong, old("utama.$i", []))])->all();
        $ajk   = array_values(old('ajk', []));
        $pemeriksa = [
            array_merge($kosong, old('pemeriksa.0', [])),
            array_merge($kosong, old('pemeriksa.1', [])),
        ];
    } else {
        $baki  = $surau->committeesForForm();
        $utama = [];
        foreach ($wajib as $jawatan) {
            $idx = $baki->search(fn ($c) => $c['jawatan'] === $jawatan);
            $utama[$jawatan] = $idx !== false ? $baki->pull($idx) : $kosong;
        }
        $pemeriksa = [];
        foreach (['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2'] as $pIdx => $pJawatan) {
            $idx = $baki->search(fn ($c) => $c['jawatan'] === $pJawatan || ($c['jawatan'] === 'Pemeriksa Kira-Kira' && !in_array($c, $pemeriksa, true)));
            $pemeriksa[$pIdx] = $idx !== false ? $baki->pull($idx) : $kosong;
        }
        $ajk = $baki->filter(fn ($c) => !in_array($c['jawatan'], ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira'], true))->values()->take($maksAjk)->all();
    }

    $ikon = [
        'Pengerusi'          => 'fa-user-tie',
        'Timbalan Pengerusi' => 'fa-user-group',
        'Setiausaha'         => 'fa-file-signature',
        'Bendahari'          => 'fa-coins',
    ];

    $tahunDipilih = (int) old('tahun_mula', $sesi?->tahun_mula ?? $tahunSemasa);
    if (!array_key_exists($tahunDipilih, $pilihanPenggal)) {
        $tahunDipilih = $tahunSemasa;
    }
    $bil2SelesaiLama = (bool) old('agm_bil2_selesai_sebelum_sistem', $bil1?->agm_bil2_selesai_sebelum_sistem ?? false);

    $pusingan = $bil1?->pengesahanTerkini;
    $isPembetulan = $bil1 && $bil1->status_pengesahan === 'PERLU_PEMBETULAN';
    $pdfDitolak = $isPembetulan && $pusingan?->status('minit') === 'DITOLAK';
    $wajibPdf = !$bil1 || !$bil1->adaSuratPentauliahanLama() || $pdfDitolak;
    $adaPdfSediaAda = $bil1 && $bil1->adaSuratPentauliahanLama() && !$pdfDitolak;

    // Kesan tab pertama yang mempunyai ralat validasi
    $errorKeys = collect($errors->keys());
    $tabRalat = [
        'tab-penggal'    => $errorKeys->contains(fn ($k) => in_array($k, ['tahun_mula', 'surat_pentauliahan_lama', 'agm_bil2_selesai_sebelum_sistem'], true)),
        'tab-utama'      => $errorKeys->contains(fn ($k) => str_starts_with($k, 'utama')),
        'tab-ajk'        => $errorKeys->contains(fn ($k) => str_starts_with($k, 'ajk')),
        'tab-pemeriksa'  => $errorKeys->contains(fn ($k) => str_starts_with($k, 'pemeriksa')),
    ];
    $tabAwal = collect($tabRalat)->search(true) ?: 'tab-penggal';
@endphp

<div class="container-fluid py-3 px-3 px-md-4">

    @include('surau._pemilih')

    {{-- ── HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-users-gear me-1"></i> PENDAFTARAN AJK PENGGAL SEMASA (SURAU SEDIA ADA)
                </span>
                @if($isPembetulan)
                    <span class="badge bg-danger text-white fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-rotate-left me-1"></i> PERLU PEMBETULAN JAWI
                    </span>
                @else
                    <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-layer-group me-1"></i> PENYEDIAAN SEKALI SAHAJA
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
                Rekodkan barisan AJK bertauliah semasa bagi mengaktifkan akses sistem &amp; Modul Kewangan.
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
                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Pendaftaran AJK Penggal Semasa</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- ── NOTIFIKASI / RALAT ── --}}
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
    @if(session('info'))
        <div class="alert alert-info border-0 shadow-sm mb-3">
            <i class="fa-solid fa-circle-info me-2"></i> {{ session('info') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Sila betulkan ralat berikut sebelum menghantar:</div>
            <ul class="mb-0 small ps-3">
                @foreach(collect($errors->all())->unique() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($isPembetulan && $pusingan)
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4" style="border-left:4px solid #dc2626 !important;">
            <div class="fw-bold mb-1">
                <i class="fa-solid fa-rotate-left me-2"></i>Rekod AJK Sedia Ada Dipulangkan oleh JAWI untuk Pembetulan
            </div>
            <ul class="mb-0 small ps-3">
                @foreach($bil1->itemDitolak() as $it)
                    <li class="mb-1">
                        <strong>{{ $bil1->labelItemPengesahan($it) }}:</strong>
                        {{ $pusingan->catatan($it) ?: 'Sila semak dan kemaskini maklumat ini.' }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('surau.jawatankuasa.sedia-ada.store') }}" method="POST" enctype="multipart/form-data" id="formAjkSediaAda" novalidate>
        @csrf

        <div class="row g-4 align-items-start">

            {{-- ════════════════════════════════════════════════════════════════
                 LAJUR KIRI (col-lg-8): 4 TAB KORPORAT
                 ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-8">
                <div class="ajk-corp-card p-3 p-md-4">

                    {{-- BAR TAB 4 LANGKAH --}}
                    <ul class="nav nav-pills nav-fill ajk-tabs mb-4" id="ajkSediaAdaTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button type="button" class="nav-link {{ $tabAwal === 'tab-penggal' ? 'active' : '' }} {{ $tabRalat['tab-penggal'] ? 'has-tab-error' : '' }}" data-tab-target="tab-penggal">
                                <i class="fa-solid fa-calendar-check"></i>
                                <span>1. Penggal &amp; Surat</span>
                                <i class="fa-solid fa-circle-check small tab-done-icon d-none text-success" data-done-for="tab-penggal"></i>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button type="button" class="nav-link {{ $tabAwal === 'tab-utama' ? 'active' : '' }} {{ $tabRalat['tab-utama'] ? 'has-tab-error' : '' }}" data-tab-target="tab-utama">
                                <i class="fa-solid fa-user-shield"></i>
                                <span>2. Jawatan Utama</span>
                                <span class="badge bg-light text-dark border tab-badge-count" id="badgeUtamaTab">0/4</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button type="button" class="nav-link {{ $tabAwal === 'tab-ajk' ? 'active' : '' }} {{ $tabRalat['tab-ajk'] ? 'has-tab-error' : '' }}" data-tab-target="tab-ajk">
                                <i class="fa-solid fa-users"></i>
                                <span>3. AJK Tambahan</span>
                                <span class="badge bg-light text-dark border tab-badge-count" id="badgeAjkTab">{{ count($ajk) }}/{{ $maksAjk }}</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button type="button" class="nav-link {{ $tabAwal === 'tab-pemeriksa' ? 'active' : '' }} {{ $tabRalat['tab-pemeriksa'] ? 'has-tab-error' : '' }}" data-tab-target="tab-pemeriksa">
                                <i class="fa-solid fa-calculator"></i>
                                <span>4. Pemeriksa</span>
                                <span class="badge bg-light text-dark border tab-badge-count" id="badgePemeriksaTab">0/2</span>
                            </button>
                        </li>
                    </ul>

                    {{-- ── TAB 1: PENGGAL SEMASA & SURAT PENTAULIAHAN PDF ── --}}
                    <div class="ajk-tab-pane {{ $tabAwal === 'tab-penggal' ? '' : 'd-none' }}" id="tab-penggal">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="fa-solid fa-calendar-check me-2 text-primary"></i>Tempoh Penggal AJK Semasa &amp; Dokumen Rasmi
                                </h6>
                                <div class="small text-muted mt-1">Pilih tempoh penggal yang tercatat pada Surat Pentauliahan JAWI sedia ada dan muat naik salinan PDF.</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-dark mb-2">
                                Tempoh Penggal Semasa <span class="text-danger">*</span>
                            </label>
                            <div class="row g-3">
                                @foreach($pilihanPenggal as $thn => $info)
                                    @php
                                        $dipilih = $tahunDipilih === (int) $thn;
                                        $subLabel = match ($info['jenis']) {
                                            'tahun_pertama'  => 'Tahun Pertama',
                                            'tahun_kedua'    => 'Tahun Kedua',
                                            'tahun_terakhir' => 'Tahun Terakhir',
                                        };
                                        $badgeWarna = match ($info['jenis']) {
                                            'tahun_pertama'  => 'bg-success-subtle text-success border-success-subtle',
                                            'tahun_kedua'    => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                            'tahun_terakhir' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                        };
                                    @endphp
                                    <div class="col-md-4">
                                        <label class="penggal-option-card d-block h-100 p-3 {{ $dipilih ? 'is-selected' : '' }}" data-jenis="{{ $info['jenis'] }}">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <input class="form-check-input m-0 radio-penggal"
                                                       type="radio"
                                                       name="tahun_mula"
                                                       value="{{ $thn }}"
                                                       data-jenis="{{ $info['jenis'] }}"
                                                       data-label="{{ $info['label'] }}"
                                                       {{ $dipilih ? 'checked' : '' }}
                                                       required>
                                                <span class="badge border {{ $badgeWarna }}" style="font-size:0.68rem;">{{ $subLabel }}</span>
                                            </div>
                                            <div class="fw-bold fs-4 text-dark font-monospace">{{ $info['label'] }}</div>
                                            <div class="text-muted" style="font-size:0.74rem;">Tempoh 2 tahun lantikan</div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('tahun_mula')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror

                            {{-- Amaran Dinamik Cara A --}}
                            <div id="alertTahunPertama" class="alert alert-success bg-success bg-opacity-10 border border-success-subtle rounded-3 p-3 mt-3 mb-0 small d-none">
                                <i class="fa-solid fa-circle-check text-success me-2"></i>
                                <strong>Penggal Baharu Aktif ({{ $tahunSemasa }}/{{ $tahunSemasa + 2 }}):</strong>
                                Selepas disahkan oleh JAWI, barisan AJK ini akan diaktifkan dan mesyuarat seterusnya yang perlu direkodkan ialah <strong>AGM Bil. 2 ({{ $tahunSemasa + 1 }})</strong>.
                            </div>

                            <div id="alertTahunKedua" class="alert alert-info bg-info bg-opacity-10 border border-info-subtle rounded-3 p-3 mt-3 mb-0 small d-none">
                                <div class="mb-2">
                                    <i class="fa-solid fa-circle-info text-info-emphasis me-2"></i>
                                    <strong>Tahun Kedua Penggal ({{ $tahunSemasa - 1 }}/{{ $tahunSemasa + 1 }}):</strong>
                                    Sila sahkan status Mesyuarat AGM Bil. 2 bagi penggal ini supaya sistem menetapkan langkah AGM seterusnya dengan tepat:
                                </div>
                                <div class="form-check bg-white rounded-2 p-2.5 ps-4 border">
                                    <input class="form-check-input" type="checkbox" name="agm_bil2_selesai_sebelum_sistem" id="chkBil2Selesai" value="1" {{ $bil2SelesaiLama ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold text-dark" for="chkBil2Selesai" style="cursor:pointer;">
                                        AGM Bil. 2 bagi penggal {{ $tahunSemasa - 1 }}/{{ $tahunSemasa + 1 }} telah pun selesai diadakan sebelum menggunakan sistem
                                    </label>
                                    <div class="text-muted mt-1" style="font-size:0.75rem;">
                                        Jika <strong>tidak ditanda</strong>, sistem akan membuka laluan <strong>AGM Bil. 2 ({{ $tahunSemasa }})</strong>.
                                        Jika <strong>ditanda</strong>, penggal ini dianggap selesai dan sistem bersedia untuk <strong>AGM Bil. 1 penggal baharu ({{ $tahunSemasa + 1 }}/{{ $tahunSemasa + 3 }})</strong>.
                                    </div>
                                </div>
                            </div>

                            <div id="alertTahunTerakhir" class="alert alert-warning border border-warning rounded-3 p-3 mt-3 mb-0 small d-none" style="border-left:4px solid #d97706 !important;">
                                <div class="fw-bold text-warning-emphasis mb-1">
                                    <i class="fa-solid fa-triangle-exclamation me-2"></i>Perhatian: Tahun {{ $tahunSemasa }} ialah Tahun Terakhir Penggal {{ $tahunSemasa - 2 }}/{{ $tahunSemasa }}!
                                </div>
                                <ul class="mb-0 ps-3 text-dark">
                                    <li>Jika AJK bagi penggal baharu (<strong>{{ $tahunSemasa }}/{{ $tahunSemasa + 2 }}</strong>) telah pun dilantik dan mempunyai surat pentauliahan baharu, sila pilih penggal <strong>{{ $tahunSemasa }}/{{ $tahunSemasa + 2 }}</strong> di atas.</li>
                                    <li>Jika tempoh AJK ini memang tamat pada tahun <strong>{{ $tahunSemasa }}</strong> dan AGM pelantikan baharu belum diadakan, anda boleh teruskan pendaftaran ini bagi mengaktifkan akses kewangan terlebih dahulu — <strong>selepas disahkan JAWI, sistem akan terus memaparkan peringatan dan membuka laluan untuk mengadakan AGM Bil. 1 penggal baharu ({{ $tahunSemasa }}/{{ $tahunSemasa + 2 }})</strong>.</li>
                                </ul>
                            </div>
                        </div>

                        {{-- Zon Muat Naik PDF --}}
                        <div>
                            <label class="form-label small fw-bold text-dark mb-2">
                                Salinan Surat Pentauliahan AJK Sedia Ada (PDF)
                                @if($wajibPdf)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(Pilihan jika tidak bertukar)</span>@endif
                            </label>

                            @if($bil1 && $bil1->adaSuratPentauliahanLama())
                                <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-3 overflow-hidden">
                                        <div class="rounded-2 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width:40px;height:40px;">
                                            <i class="fa-solid fa-file-pdf fa-lg"></i>
                                        </div>
                                        <div class="small text-truncate">
                                            <div class="fw-bold text-dark text-truncate">Salinan Surat Pentauliahan Dimuat Naik</div>
                                            <span class="text-muted" style="font-size:0.74rem;">Sesi {{ $sesi?->label }} &bull; Tersimpan selamat di pelayan</span>
                                        </div>
                                    </div>
                                    <a href="{{ route('surau.agm.surat-pentauliahan-lama', $bil1) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold text-nowrap">
                                        <i class="fa-solid fa-eye me-1"></i> Lihat PDF
                                    </a>
                                </div>
                            @endif

                            <div class="upload-dropzone p-3 p-md-4 {{ $adaPdfSediaAda ? 'has-file' : '' }}" id="pdfDropzone">
                                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                                            <i class="fa-solid fa-cloud-arrow-up fa-lg"></i>
                                        </div>
                                        <div class="small">
                                            <div class="fw-bold text-dark" id="pdfStatusTitle">
                                                {{ $adaPdfSediaAda ? 'Muat naik fail baharu jika ingin menggantikan salinan semasa' : 'Pilih Fail PDF Surat Pentauliahan JAWI' }}
                                            </div>
                                            <div class="text-muted" style="font-size:0.76rem;" id="pdfStatusSubtitle">
                                                Format <strong>PDF</strong> sahaja &bull; Maksimum <strong>10MB</strong> &bull; Disemak oleh Pentadbir JAWI
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <label for="inputSuratPentauliahan" class="btn btn-sm btn-primary fw-semibold px-3 mb-0" style="cursor:pointer;">
                                            <i class="fa-solid fa-folder-open me-1"></i> Pilih Fail PDF
                                        </label>
                                    </div>
                                </div>
                                <input type="file"
                                       name="surat_pentauliahan_lama"
                                       id="inputSuratPentauliahan"
                                       accept="application/pdf"
                                       class="form-control form-control-sm mt-3 @error('surat_pentauliahan_lama') is-invalid @enderror"
                                       {{ $wajibPdf ? 'required' : '' }}>
                                @error('surat_pentauliahan_lama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end pt-4 mt-4 border-top">
                            <button type="button" class="btn btn-primary btn-sm fw-bold px-4 py-2 btn-nav-tab" data-go-tab="tab-utama">
                                Seterusnya: Jawatan Utama <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>

                    {{-- ── TAB 2: JAWATAN UTAMA (4 WAJIB) ── --}}
                    <div class="ajk-tab-pane {{ $tabAwal === 'tab-utama' ? '' : 'd-none' }}" id="tab-utama">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="fa-solid fa-user-shield me-2 text-primary"></i>Jawatan Utama (4 Orang — Wajib)
                                </h6>
                                <div class="small text-muted mt-1">E-mel wajib diisi bagi <strong>Pengerusi, Setiausaha dan Bendahari</strong> untuk pengaktifan akaun sistem.</div>
                            </div>
                        </div>

                        @foreach($wajib as $i => $jawatan)
                            @php $row = $utama[$jawatan]; @endphp
                            <div class="member-corp-box p-3 mb-3 ajk-row" data-role-group="utama" data-role-index="{{ $i }}" data-role-name="{{ $jawatan }}" style="border-left:4px solid #1e40af !important;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary px-2.5 py-1.5"><i class="fa-solid {{ $ikon[$jawatan] }} me-1"></i>{{ $jawatan }}</span>
                                        @if(in_array($jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari'], true))
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:0.68rem;">Akaun Sistem (E-mel Wajib)</span>
                                        @endif
                                    </div>
                                    <span class="badge bg-light text-muted border role-status-pill" style="font-size:0.7rem;">Belum Lengkap</span>
                                </div>
                                @include('surau._ajk-medan', [
                                    'prefix' => "utama[$i]",
                                    'row' => $row,
                                    'jawatan' => $jawatan,
                                    'senaraiKehadiran' => collect(),
                                    'alamatSurauDefault' => $alamatSurauDefault,
                                ])
                            </div>
                        @endforeach

                        <div class="d-flex justify-content-between pt-3 mt-3 border-top">
                            <button type="button" class="btn btn-light border btn-sm fw-semibold px-3 py-2 btn-nav-tab" data-go-tab="tab-penggal">
                                <i class="fa-solid fa-arrow-left me-1"></i> Sebelumnya
                            </button>
                            <button type="button" class="btn btn-primary btn-sm fw-bold px-4 py-2 btn-nav-tab" data-go-tab="tab-ajk">
                                Seterusnya: AJK Tambahan <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>

                    {{-- ── TAB 3: AHLI JAWATANKUASA TAMBAHAN (PILIHAN, MAKS 8) ── --}}
                    <div class="ajk-tab-pane {{ $tabAwal === 'tab-ajk' ? '' : 'd-none' }}" id="tab-ajk">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="fa-solid fa-users me-2 text-primary"></i>Ahli Jawatankuasa Tambahan (Pilihan)
                                </h6>
                                <div class="small text-muted mt-1">Maksimum {{ $maksAjk }} orang &mdash; <strong id="kiraanAjk">{{ count($ajk) }}</strong>/{{ $maksAjk }} diisi.</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary fw-bold px-3" id="btnTambahAjk">
                                <i class="fa-solid fa-user-plus me-1"></i> Tambah AJK
                            </button>
                        </div>

                        <div id="senaraiAjk">
                            @foreach($ajk as $i => $row)
                                <div class="member-corp-box p-3 mb-3 ajk-row ajk-biasa bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis ajk-bil px-2.5 py-1.5">AJK {{ $i + 1 }}</span>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-buang-ajk" title="Buang AJK">
                                            <i class="fa-solid fa-trash me-1"></i> Buang
                                        </button>
                                    </div>
                                    @include('surau._ajk-medan', [
                                        'prefix' => "ajk[$i]",
                                        'row' => array_merge($kosong, $row),
                                        'jawatan' => 'AJK',
                                        'senaraiKehadiran' => collect(),
                                        'alamatSurauDefault' => $alamatSurauDefault,
                                    ])
                                </div>
                            @endforeach
                        </div>

                        <div id="tiadaAjk" class="text-center py-5 rounded-3 border border-dashed bg-light-subtle {{ count($ajk) ? 'd-none' : '' }}">
                            <div class="rounded-circle bg-white border d-inline-flex align-items-center justify-content-center mb-2 text-muted" style="width:48px;height:48px;">
                                <i class="fa-solid fa-users-slash"></i>
                            </div>
                            <div class="fw-semibold text-dark small mb-1">Tiada AJK Tambahan Direkodkan</div>
                            <div class="text-muted small mb-3">Bahagian ini adalah pilihan. Anda boleh klik butang di bawah untuk menambah AJK biasa (maksimum {{ $maksAjk }} orang).</div>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btnTambahAjkKosong">
                                <i class="fa-solid fa-user-plus me-1"></i> Tambah AJK Pertama
                            </button>
                        </div>

                        <div class="d-flex justify-content-between pt-4 mt-4 border-top">
                            <button type="button" class="btn btn-light border btn-sm fw-semibold px-3 py-2 btn-nav-tab" data-go-tab="tab-utama">
                                <i class="fa-solid fa-arrow-left me-1"></i> Sebelumnya
                            </button>
                            <button type="button" class="btn btn-primary btn-sm fw-bold px-4 py-2 btn-nav-tab" data-go-tab="tab-pemeriksa">
                                Seterusnya: Pemeriksa Kira-Kira <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>

                    {{-- ── TAB 4: PEMERIKSA KIRA-KIRA (2 WAJIB) ── --}}
                    <div class="ajk-tab-pane {{ $tabAwal === 'tab-pemeriksa' ? '' : 'd-none' }}" id="tab-pemeriksa">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="fa-solid fa-calculator me-2 text-primary"></i>Pemeriksa Kira-Kira (2 Orang — Wajib)
                                </h6>
                                <div class="small text-muted mt-1">Wajib melantik dua (2) orang juruaudit dalaman beserta alamat e-mel yang sah bagi audit dwi-pemeriksa Modul Kewangan.</div>
                            </div>
                        </div>

                        @foreach(['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2'] as $i => $jawatanPkr)
                            @php $rowPkr = $pemeriksa[$i] ?? $kosong; @endphp
                            <div class="member-corp-box p-3 mb-3 ajk-row bg-light-subtle" data-role-group="pemeriksa" data-role-index="{{ $i }}" data-role-name="{{ $jawatanPkr }}" style="border-left:4px solid #0284c7 !important;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-info text-white px-2.5 py-1.5"><i class="fa-solid fa-calculator me-1"></i>{{ $jawatanPkr }}</span>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:0.68rem;">Akaun Audit (E-mel Wajib)</span>
                                    </div>
                                    <span class="badge bg-light text-muted border role-status-pill" style="font-size:0.7rem;">Belum Lengkap</span>
                                </div>
                                @include('surau._ajk-medan', [
                                    'prefix' => "pemeriksa[$i]",
                                    'row' => $rowPkr,
                                    'required' => true,
                                    'jawatan' => $jawatanPkr,
                                    'senaraiKehadiran' => collect(),
                                    'alamatSurauDefault' => $alamatSurauDefault,
                                ])
                            </div>
                        @endforeach

                        <div class="d-flex flex-wrap justify-content-between gap-2 pt-3 mt-3 border-top">
                            <button type="button" class="btn btn-light border btn-sm fw-semibold px-3 py-2 btn-nav-tab" data-go-tab="tab-ajk">
                                <i class="fa-solid fa-arrow-left me-1"></i> Sebelumnya
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm fw-bold px-4 py-2 shadow-sm">
                                <i class="fa-solid fa-paper-plane me-1"></i>
                                {{ $isPembetulan ? 'Hantar Semula ke JAWI' : 'Hantar untuk Pengesahan JAWI' }}
                            </button>
                        </div>
                    </div>

                </div>
            </div>

            {{-- ════════════════════════════════════════════════════════════════
                 LAJUR KANAN (col-lg-4, STICKY): PUSAT KAWALAN & KESEDIAAN
                 ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-4">
                <div class="position-sticky" style="top: 1.25rem;">

                    {{-- KAD 1: KESEDIAAN PENGHANTARAN & TINDAKAN --}}
                    <div class="ajk-corp-card p-3 p-md-4 mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-dark small text-uppercase" style="letter-spacing:0.04em;">
                                <i class="fa-solid fa-list-check me-1 text-primary"></i> Kesediaan Penghantaran
                            </span>
                            <span class="badge bg-primary-subtle text-primary fw-bold" id="peratusSiapBadge">0%</span>
                        </div>
                        <div class="progress mb-3" style="height: 7px; border-radius: 999px;">
                            <div class="progress-bar bg-primary" id="barKesediaan" role="progressbar" style="width: 0%; transition: width 0.25s ease;"></div>
                        </div>

                        <div class="d-flex flex-column gap-1 mb-3">
                            <div class="side-check-link {{ $tabAwal === 'tab-penggal' ? 'is-current' : '' }}" data-go-tab="tab-penggal">
                                <span><i class="fa-regular fa-circle me-2 text-muted" id="icoCheckPenggal"></i>1. Penggal &amp; Surat PDF</span>
                                <span class="badge bg-light text-muted border" id="statCheckPenggal">Belum</span>
                            </div>
                            <div class="side-check-link {{ $tabAwal === 'tab-utama' ? 'is-current' : '' }}" data-go-tab="tab-utama">
                                <span><i class="fa-regular fa-circle me-2 text-muted" id="icoCheckUtama"></i>2. Jawatan Utama</span>
                                <span class="badge bg-light text-muted border" id="statCheckUtama">0/4</span>
                            </div>
                            <div class="side-check-link {{ $tabAwal === 'tab-ajk' ? 'is-current' : '' }}" data-go-tab="tab-ajk">
                                <span><i class="fa-solid fa-circle-info me-2 text-secondary"></i>3. AJK Tambahan</span>
                                <span class="badge bg-light text-secondary border" id="statCheckAjk">{{ count($ajk) }}/{{ $maksAjk }}</span>
                            </div>
                            <div class="side-check-link {{ $tabAwal === 'tab-pemeriksa' ? 'is-current' : '' }}" data-go-tab="tab-pemeriksa">
                                <span><i class="fa-regular fa-circle me-2 text-muted" id="icoCheckPemeriksa"></i>4. Pemeriksa Kira-Kira</span>
                                <span class="badge bg-light text-muted border" id="statCheckPemeriksa">0/2</span>
                            </div>
                        </div>

                        <div class="d-grid gap-2 pt-2 border-top">
                            <button type="submit" class="btn btn-primary fw-bold py-2.5 shadow-sm rounded-3">
                                <i class="fa-solid fa-paper-plane me-1"></i>
                                {{ $isPembetulan ? 'Hantar Semula Rekod AJK ke JAWI' : 'Hantar Rekod AJK Semasa untuk Pengesahan JAWI' }}
                            </button>
                            <div class="text-muted text-center" style="font-size:0.73rem;">
                                <i class="fa-solid fa-shield-halved me-1 text-primary"></i>
                                Disemak oleh Pentadbir JAWI sebelum akaun kewangan diaktifkan.
                            </div>
                        </div>
                    </div>

                    {{-- KAD 2: PRATONTON 5 AKAUN SISTEM --}}
                    <div class="ajk-corp-card p-3 p-md-4 mb-3">
                        <div class="fw-bold text-dark small text-uppercase mb-2" style="letter-spacing:0.04em;">
                            <i class="fa-solid fa-user-check me-1 text-primary"></i> 5 Akaun Sistem Diaktifkan
                        </div>
                        <div class="text-muted mb-3" style="font-size:0.75rem;">
                            Akaun log masuk bagi 5 peranan utama ini akan diselaraskan secara automatik sebaik JAWI mengesahkan rekod.
                        </div>
                        <div class="d-flex flex-column gap-1.5" id="senaraiPratontonAkaun">
                            <div class="akaun-preview-row" data-preview-role="utama-0">
                                <div class="text-truncate"><strong class="text-dark">Pengerusi</strong><div class="text-muted text-truncate preview-email" style="font-size:0.71rem;">Belum diisi</div></div>
                                <span class="badge bg-light text-muted border preview-pill">Kosong</span>
                            </div>
                            <div class="akaun-preview-row" data-preview-role="utama-2">
                                <div class="text-truncate"><strong class="text-dark">Setiausaha</strong><div class="text-muted text-truncate preview-email" style="font-size:0.71rem;">Belum diisi</div></div>
                                <span class="badge bg-light text-muted border preview-pill">Kosong</span>
                            </div>
                            <div class="akaun-preview-row" data-preview-role="utama-3">
                                <div class="text-truncate"><strong class="text-dark">Bendahari</strong><div class="text-muted text-truncate preview-email" style="font-size:0.71rem;">Belum diisi</div></div>
                                <span class="badge bg-light text-muted border preview-pill">Kosong</span>
                            </div>
                            <div class="akaun-preview-row" data-preview-role="pemeriksa-0">
                                <div class="text-truncate"><strong class="text-dark">Pemeriksa 1</strong><div class="text-muted text-truncate preview-email" style="font-size:0.71rem;">Belum diisi</div></div>
                                <span class="badge bg-light text-muted border preview-pill">Kosong</span>
                            </div>
                            <div class="akaun-preview-row" data-preview-role="pemeriksa-1">
                                <div class="text-truncate"><strong class="text-dark">Pemeriksa 2</strong><div class="text-muted text-truncate preview-email" style="font-size:0.71rem;">Belum diisi</div></div>
                                <span class="badge bg-light text-muted border preview-pill">Kosong</span>
                            </div>
                        </div>
                    </div>

                    {{-- KAD 3: PAUTAN PANTAS --}}
                    <div class="ajk-corp-card p-3">
                        <div class="fw-bold text-dark small text-uppercase mb-2" style="letter-spacing:0.04em;">
                            <i class="fa-solid fa-compass me-1 text-primary"></i> Pautan Pantas
                        </div>
                        <div class="d-grid gap-1.5">
                            <a href="{{ route('surau.maklumat.edit') }}" class="btn btn-sm btn-light border text-start fw-semibold">
                                <i class="fa-solid fa-kaaba me-2 text-primary"></i> Maklumat Profil Surau
                            </a>
                            <a href="{{ route('surau.agm.index') }}" class="btn btn-sm btn-light border text-start fw-semibold">
                                <i class="fa-solid fa-people-roof me-2 text-primary"></i> Mesyuarat Agung Tahunan (AGM)
                            </a>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </form>
</div>

<template id="templatAjk">
    <div class="member-corp-box p-3 mb-3 ajk-row ajk-biasa bg-light-subtle">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
            <span class="badge bg-secondary-subtle text-secondary-emphasis ajk-bil px-2.5 py-1.5">AJK</span>
            <button type="button" class="btn btn-sm btn-outline-danger btn-buang-ajk" title="Buang AJK">
                <i class="fa-solid fa-trash me-1"></i> Buang
            </button>
        </div>
        @include('surau._ajk-medan', [
            'prefix' => 'ajk[__i__]',
            'row' => $kosong,
            'jawatan' => 'AJK',
            'senaraiKehadiran' => collect(),
            'alamatSurauDefault' => $alamatSurauDefault,
        ])
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const MAKS = {{ $maksAjk }};
    const ADA_PDF_SEDIA = {{ $adaPdfSediaAda ? 'true' : 'false' }};
    const form = document.getElementById('formAjkSediaAda');
    const senarai = document.getElementById('senaraiAjk');
    const btnTambah = document.getElementById('btnTambahAjk');
    const btnTambahKosong = document.getElementById('btnTambahAjkKosong');
    const kiraan = document.getElementById('kiraanAjk');
    const tiada = document.getElementById('tiadaAjk');
    const templat = document.getElementById('templatAjk');
    const inputPdf = document.getElementById('inputSuratPentauliahan');
    const pdfDropzone = document.getElementById('pdfDropzone');
    const pdfStatusTitle = document.getElementById('pdfStatusTitle');
    const pdfStatusSubtitle = document.getElementById('pdfStatusSubtitle');

    const alertPertama = document.getElementById('alertTahunPertama');
    const alertKedua = document.getElementById('alertTahunKedua');
    const alertTerakhir = document.getElementById('alertTahunTerakhir');

    // ── PENUKARAN TAB PANTAS ──
    const bukaTab = (tabId) => {
        document.querySelectorAll('.ajk-tab-pane').forEach(p => p.classList.toggle('d-none', p.id !== tabId));
        document.querySelectorAll('#ajkSediaAdaTabs .nav-link').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tabTarget === tabId);
        });
        document.querySelectorAll('.side-check-link[data-go-tab]').forEach(el => {
            el.classList.toggle('is-current', el.dataset.goTab === tabId);
        });
        window.scrollTo({ top: Math.max(0, document.getElementById('ajkSediaAdaTabs').getBoundingClientRect().top + window.scrollY - 90), behavior: 'smooth' });
    };

    document.querySelectorAll('#ajkSediaAdaTabs .nav-link').forEach(btn => {
        btn.addEventListener('click', () => bukaTab(btn.dataset.tabTarget));
    });
    document.querySelectorAll('[data-go-tab]').forEach(el => {
        el.addEventListener('click', () => bukaTab(el.dataset.goTab));
    });

    // ── PENGGAL & AMARAN CARA A ──
    const kemaskiniPenggalAlert = () => {
        const dipilih = form.querySelector('.radio-penggal:checked');
        const jenis = dipilih ? dipilih.dataset.jenis : 'tahun_pertama';

        form.querySelectorAll('.penggal-option-card').forEach(card => {
            const aktif = card.querySelector('.radio-penggal')?.checked;
            card.classList.toggle('is-selected', !!aktif);
        });

        alertPertama?.classList.toggle('d-none', jenis !== 'tahun_pertama');
        alertKedua?.classList.toggle('d-none', jenis !== 'tahun_kedua');
        alertTerakhir?.classList.toggle('d-none', jenis !== 'tahun_terakhir');
    };

    form.querySelectorAll('.radio-penggal').forEach(r => r.addEventListener('change', () => {
        kemaskiniPenggalAlert();
        kemaskiniKesediaan();
    }));
    kemaskiniPenggalAlert();

    // ── DROPZONE PDF ──
    inputPdf?.addEventListener('change', () => {
        const file = inputPdf.files && inputPdf.files[0];
        if (file) {
            const saizMb = (file.size / (1024 * 1024)).toFixed(2);
            pdfDropzone?.classList.add('has-file');
            if (pdfStatusTitle) pdfStatusTitle.innerHTML = `<i class="fa-solid fa-file-pdf text-danger me-1"></i>${file.name}`;
            if (pdfStatusSubtitle) pdfStatusSubtitle.textContent = `Saiz fail: ${saizMb} MB — Sedia untuk dimuat naik.`;
        } else {
            pdfDropzone?.classList.toggle('has-file', ADA_PDF_SEDIA);
        }
        kemaskiniKesediaan();
    });

    // ── TANDA E-MEL WAJIB BAGI 5 PERANAN SISTEM ──
    ['utama[0][email]', 'utama[2][email]', 'utama[3][email]', 'pemeriksa[0][email]', 'pemeriksa[1][email]'].forEach(name => {
        const inp = form.querySelector(`input[name="${name}"]`);
        if (inp) {
            inp.required = true;
            const lbl = inp.closest('.col-md-4')?.querySelector('label');
            if (lbl && !lbl.querySelector('.text-danger')) {
                lbl.insertAdjacentHTML('beforeend', ' <span class="text-danger">*</span>');
            }
        }
    });

    // ── SEMAKAN KESEDIAAN LANGSUNG (LIVE CHECKLIST & PRATONTON 5 AKAUN) ──
    const isEmailSah = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((v || '').trim());

    const semakKadAnggota = (box, wajibEmel) => {
        const nama = (box.querySelector('input[name$="[nama]"]')?.value || '').trim();
        const ic   = (box.querySelector('input[name$="[ic_no]"]')?.value || '').trim();
        const tel  = (box.querySelector('input[name$="[no_tel]"]')?.value || '').trim();
        const emel = (box.querySelector('input[name$="[email]"]')?.value || '').trim();

        const lengkap = nama.length > 0 && /^\d{12}$/.test(ic) && tel.length > 0 && (!wajibEmel || isEmailSah(emel));
        const pill = box.querySelector('.role-status-pill');
        if (pill) {
            pill.className = lengkap
                ? 'badge bg-success-subtle text-success border border-success-subtle role-status-pill'
                : 'badge bg-light text-muted border role-status-pill';
            pill.innerHTML = lengkap ? '<i class="fa-solid fa-check me-1"></i>Lengkap' : 'Belum Lengkap';
        }
        return { lengkap, nama, emel };
    };

    const kemaskiniKesediaan = () => {
        const penggalAda = !!form.querySelector('.radio-penggal:checked');
        const pdfAda = ADA_PDF_SEDIA || !!(inputPdf && inputPdf.files && inputPdf.files.length > 0);
        const step1Ok = penggalAda && pdfAda;

        let utamaSiap = 0;
        form.querySelectorAll('[data-role-group="utama"]').forEach(box => {
            const idx = Number(box.dataset.roleIndex);
            const wajibEmel = [0, 2, 3].includes(idx);
            const res = semakKadAnggota(box, wajibEmel);
            if (res.lengkap) utamaSiap++;

            if (wajibEmel) {
                const row = document.querySelector(`[data-preview-role="utama-${idx}"]`);
                if (row) {
                    const emEl = row.querySelector('.preview-email');
                    const plEl = row.querySelector('.preview-pill');
                    if (emEl) emEl.textContent = res.emel || (res.nama ? `${res.nama} (tiada e-mel)` : 'Belum diisi');
                    if (plEl) {
                        plEl.className = res.lengkap ? 'badge bg-success-subtle text-success border border-success-subtle preview-pill' : 'badge bg-light text-muted border preview-pill';
                        plEl.textContent = res.lengkap ? 'Sedia' : 'Belum';
                    }
                }
            }
        });

        let pemeriksaSiap = 0;
        form.querySelectorAll('[data-role-group="pemeriksa"]').forEach(box => {
            const idx = Number(box.dataset.roleIndex);
            const res = semakKadAnggota(box, true);
            if (res.lengkap) pemeriksaSiap++;

            const row = document.querySelector(`[data-preview-role="pemeriksa-${idx}"]`);
            if (row) {
                const emEl = row.querySelector('.preview-email');
                const plEl = row.querySelector('.preview-pill');
                if (emEl) emEl.textContent = res.emel || (res.nama ? `${res.nama} (tiada e-mel)` : 'Belum diisi');
                if (plEl) {
                    plEl.className = res.lengkap ? 'badge bg-success-subtle text-success border border-success-subtle preview-pill' : 'badge bg-light text-muted border preview-pill';
                    plEl.textContent = res.lengkap ? 'Sedia' : 'Belum';
                }
            }
        });

        // Kemaskini lencana tab & panel kanan
        document.getElementById('badgeUtamaTab').textContent = `${utamaSiap}/4`;
        document.getElementById('badgePemeriksaTab').textContent = `${pemeriksaSiap}/2`;
        document.querySelector('[data-done-for="tab-penggal"]')?.classList.toggle('d-none', !step1Ok);

        const setStat = (icoId, statId, ok, text) => {
            const ico = document.getElementById(icoId);
            const stat = document.getElementById(statId);
            if (ico) ico.className = ok ? 'fa-solid fa-circle-check me-2 text-success' : 'fa-regular fa-circle me-2 text-muted';
            if (stat) {
                stat.className = ok ? 'badge bg-success-subtle text-success border border-success-subtle' : 'badge bg-light text-muted border';
                stat.textContent = text;
            }
        };

        setStat('icoCheckPenggal', 'statCheckPenggal', step1Ok, step1Ok ? 'Lengkap' : (pdfAda ? 'Pilih Penggal' : 'Perlu PDF'));
        setStat('icoCheckUtama', 'statCheckUtama', utamaSiap === 4, `${utamaSiap}/4`);
        setStat('icoCheckPemeriksa', 'statCheckPemeriksa', pemeriksaSiap === 2, `${pemeriksaSiap}/2`);

        // Kiraan peratus keseluruhan (1 + 4 + 2 = 7 unit wajib)
        const skor = (step1Ok ? 1 : 0) + utamaSiap + pemeriksaSiap;
        const peratus = Math.round((skor / 7) * 100);
        const bar = document.getElementById('barKesediaan');
        const pBadge = document.getElementById('peratusSiapBadge');
        if (bar) {
            bar.style.width = `${peratus}%`;
            bar.classList.toggle('bg-success', peratus === 100);
            bar.classList.toggle('bg-primary', peratus < 100);
        }
        if (pBadge) {
            pBadge.textContent = `${peratus}%`;
            pBadge.className = peratus === 100
                ? 'badge bg-success-subtle text-success fw-bold'
                : 'badge bg-primary-subtle text-primary fw-bold';
        }
    };

    // ── PENGURUSAN ALAMAT & AJK TAMBAHAN ──
    const selaraskanPaparanAlamat = (col, isSamaSurau, focusInput = false, alamatKhusus = null) => {
        if (!col) return;
        const input = col.querySelector('.input-alamat');
        const btn = col.querySelector('.btn-tukar-alamat');
        const nota = col.querySelector('.nota-alamat');
        const alamatSurau = input ? (input.dataset.alamatSurau || '') : '';

        if (isSamaSurau) {
            if (input) {
                input.value = alamatSurau;
                input.readOnly = alamatSurau !== '';
                input.style.backgroundColor = alamatSurau !== '' ? '#f8fafc' : '';
            }
            if (btn) {
                btn.innerHTML = '<i class="fa-solid fa-pen-to-square"></i>';
                btn.title = 'Klik untuk kemaskini alamat berbeza';
            }
            if (nota) nota.classList.remove('d-none');
        } else {
            if (input) {
                if (alamatKhusus !== null) input.value = alamatKhusus;
                input.readOnly = false;
                input.style.backgroundColor = '';
                if (focusInput) input.focus();
            }
            if (btn) {
                btn.innerHTML = '<i class="fa-solid fa-rotate-left"></i>';
                btn.title = 'Reset ke alamat surau';
            }
            if (nota) nota.classList.add('d-none');
        }
    };

    form.addEventListener('change', (e) => {
        if (e.target.matches('.chk-alamat-surau')) {
            const col = e.target.closest('.col-md-8');
            selaraskanPaparanAlamat(col, e.target.checked, !e.target.checked, e.target.checked ? null : '');
        }
        kemaskiniKesediaan();
    });

    form.addEventListener('click', (e) => {
        const btnTukar = e.target.closest('.btn-tukar-alamat');
        if (btnTukar) {
            const col = btnTukar.closest('.col-md-8');
            const chk = col?.querySelector('.chk-alamat-surau');
            if (chk) {
                chk.checked = !chk.checked;
                selaraskanPaparanAlamat(col, chk.checked, !chk.checked, chk.checked ? null : '');
            }
            return;
        }
        const btnBuang = e.target.closest('.btn-buang-ajk');
        if (btnBuang) {
            btnBuang.closest('.ajk-biasa')?.remove();
            susunSemula();
        }
    });

    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-digits-only]')) {
            e.target.value = e.target.value.replace(/\D+/g, '');
        }
        kemaskiniKesediaan();
    });

    let indeks = senarai.querySelectorAll('.ajk-biasa').length;

    const susunSemula = () => {
        const baris = senarai.querySelectorAll('.ajk-biasa');
        baris.forEach((el, i) => {
            const badge = el.querySelector('.ajk-bil');
            if (badge) badge.textContent = `AJK ${i + 1}`;
        });
        if (kiraan) kiraan.textContent = baris.length;
        const bTab = document.getElementById('badgeAjkTab');
        const bSide = document.getElementById('statCheckAjk');
        if (bTab) bTab.textContent = `${baris.length}/${MAKS}`;
        if (bSide) bSide.textContent = `${baris.length}/${MAKS}`;
        tiada?.classList.toggle('d-none', baris.length > 0);
        if (btnTambah) btnTambah.disabled = baris.length >= MAKS;
    };

    const tambahBarisAjk = () => {
        if (senarai.querySelectorAll('.ajk-biasa').length >= MAKS) return;
        const html = templat.innerHTML.replaceAll('__i__', String(indeks++));
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        senarai.appendChild(wrap.firstElementChild);
        susunSemula();
    };

    btnTambah?.addEventListener('click', tambahBarisAjk);
    btnTambahKosong?.addEventListener('click', tambahBarisAjk);

    susunSemula();
    kemaskiniKesediaan();

    // ── PENGESAHAN PENGHANTARAN ──
    form.addEventListener('submit', (e) => {
        if (typeof Swal === 'undefined' || form.dataset.sah) return;
        const dipilih = form.querySelector('.radio-penggal:checked');
        const labelPenggal = dipilih ? dipilih.dataset.label : '';
        const jenis = dipilih ? dipilih.dataset.jenis : '';

        e.preventDefault();
        const notaTambahan = jenis === 'tahun_terakhir'
            ? `<div class="mt-2 p-2 rounded bg-warning-subtle text-warning-emphasis small text-start"><i class="fa-solid fa-triangle-exclamation me-1"></i><strong>Peringatan:</strong> Tahun {{ $tahunSemasa }} ialah tahun terakhir penggal ${labelPenggal}. Selepas JAWI mengesahkan rekod ini, sila segera adakan AGM Bil. 1 bagi penggal baharu {{ $tahunSemasa }}/{{ $tahunSemasa + 2 }}.</div>`
            : '';

        Swal.fire({
            icon: 'question',
            title: 'Hantar Rekod AJK Penggal Semasa ke JAWI?',
            html: `Rekod AJK bagi penggal <strong>${labelPenggal}</strong> beserta Salinan Surat Pentauliahan akan dihantar kepada Pentadbir JAWI untuk semakan dan pengesahan.${notaTambahan}`,
            showCancelButton: true,
            confirmButtonText: 'Ya, Hantar ke JAWI',
            cancelButtonText: 'Semak Semula',
            confirmButtonColor: '#1e40af',
        }).then(r => {
            if (r.isConfirmed) {
                form.dataset.sah = '1';
                form.submit();
            }
        });
    });
});
</script>

@endsection
