@extends('layouts.app')

@push('styles')
<style>
    .jawi-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
    }

    .doc-preview-tile {
        background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.9rem 1rem;
        transition: border-color 0.15s ease;
    }

    .doc-preview-tile:hover {
        border-color: #bfdbfe;
    }

    .decision-box {
        background-color: #f8fafc;
        border-top: 1px solid #e2e8f0;
        padding: 1rem 1.25rem;
        border-radius: 0 0 0.85rem 0.85rem;
    }

    .decision-choice {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.55rem 0.95rem;
        border-radius: 0.65rem;
        border: 1.5px solid #cbd5e1;
        background-color: #ffffff;
        cursor: pointer;
        font-size: 0.85rem;
        font-weight: 700;
        transition: all 0.15s ease;
        user-select: none;
    }

    .decision-choice:hover {
        border-color: #94a3b8;
    }

    .decision-choice.choice-lulus.is-checked {
        border-color: #16a34a;
        background-color: #f0fdf4;
        color: #15803d;
        box-shadow: 0 2px 8px rgba(22, 163, 74, 0.14);
    }

    .decision-choice.choice-tolak.is-checked {
        border-color: #dc2626;
        background-color: #fef2f2;
        color: #b91c1c;
        box-shadow: 0 2px 8px rgba(220, 38, 38, 0.14);
    }

    .meta-kv-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.5rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.8rem;
    }

    .meta-kv-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .side-item-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.5rem 0.65rem;
        border-radius: 0.55rem;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        color: #334155;
        font-size: 0.8rem;
        transition: all 0.14s ease;
    }

    .side-item-row:hover {
        background-color: #eff6ff;
        border-color: #bfdbfe;
        color: #1e3a8a;
    }

    .audit-status-tile {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.65rem;
        padding: 0.75rem;
        height: 100%;
    }

    .history-timeline {
        position: relative;
        padding-left: 1.15rem;
    }

    .history-timeline::before {
        content: '';
        position: absolute;
        left: 5px;
        top: 6px;
        bottom: 6px;
        width: 2px;
        background-color: #dbeafe;
    }

    .history-node {
        position: relative;
        padding-bottom: 0.9rem;
    }

    .history-node:last-child {
        padding-bottom: 0;
    }

    .history-node::before {
        content: '';
        position: absolute;
        left: -1.15rem;
        top: 6px;
        width: 12px;
        height: 12px;
        border-radius: 999px;
        border: 2px solid #ffffff;
        background-color: #94a3b8;
        box-shadow: 0 0 0 1px #cbd5e1;
    }

    .history-node.is-latest::before {
        background-color: #1d4ed8;
        box-shadow: 0 0 0 2px #bfdbfe;
    }

    .history-round-card {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.65rem;
        padding: 0.65rem 0.75rem;
    }

    .history-node.is-latest .history-round-card {
        background-color: #ffffff;
        border-color: #bfdbfe;
    }
</style>
@endpush

@section('content')

@php
    $sesi = $mesyuarat->sesi;
    $bil1 = $mesyuarat->bilangan === 1;
    $isBawa = $mesyuarat->isBawaKeHadapan();
    [$lbl, $cls, $ikon] = $mesyuarat->labelStatusPengesahan();
    $menunggu = $mesyuarat->status_pengesahan === 'MENUNGGU';
    $badgeItem = fn (?string $st) => match ($st) {
        'DILULUSKAN' => ['Diluluskan', 'bg-success'],
        'DITOLAK'    => ['Ditolak', 'bg-danger'],
        'MENUNGGU'   => ['Menunggu Semakan', 'bg-warning text-dark'],
        default      => ['-', 'bg-secondary'],
    };
    $calon = $pusingan->pentadbir_calon ?? [];
    $senaraiItem = $mesyuarat->itemPengesahan();

    $ikonItem = [
        'minit'            => ['fa-file-pdf', '#dc2626', '#fef2f2'],
        'laporan_kewangan' => ['fa-file-invoice-dollar', '#15803d', '#f0fdf4'],
        'ajk'              => ['fa-sitemap', '#1e40af', '#eff6ff'],
        'pentadbir'        => ['fa-user-shield', '#4f46e5', '#eef2ff'],
    ];

    $itemPerluPutus = collect($senaraiItem)
        ->filter(fn ($it) => $menunggu && $pusingan->status($it) === 'MENUNGGU')
        ->values();
@endphp

<div class="container-fluid py-3 px-3 px-md-4">

    {{-- ── HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-building-columns me-1"></i>
                    {{ $isBawa ? 'PENGESAHAN AJK PENGGAL SEMASA (SURAU SEDIA ADA)' : 'PENGESAHAN KEPUTUSAN AGM' }}
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    SESI {{ $sesi->label }}
                </span>
                <span class="badge {{ $cls }} fw-bold shadow-sm" style="font-size: 0.72rem;">
                    <i class="fa-solid {{ $ikon }} me-1"></i>{{ strtoupper($lbl) }}
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                @if($surau->no_rujukan_jawi)
                    No. Ruj. JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi }}</strong> &nbsp;&bull;&nbsp;
                @endif
                @if($isBawa)
                    Pendaftaran AJK Sedia Ada (Bawa Ke Hadapan) &nbsp;&bull;&nbsp; Pusingan {{ $pusingan->pusingan }}
                @else
                    Mesyuarat Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &nbsp;&bull;&nbsp; {{ $mesyuarat->tarikhMelayu() }}
                @endif
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.jawi.agm.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Senarai Pengesahan AGM
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($mesyuarat->bolehCetakPentauliahan())
                <a href="{{ route('admin.jawi.agm.surat', $mesyuarat) }}" target="_blank" class="btn btn-success btn-sm fw-bold px-3 py-1.5 shadow-sm">
                    <i class="fa-solid fa-file-signature me-1"></i> Surat Pentauliahan
                </a>
            @elseif($mesyuarat->adaSuratPentauliahanLama())
                <a href="{{ route('surau.agm.surat-pentauliahan-lama', $mesyuarat) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1"></i> Surat Pentauliahan Sedia Ada
                </a>
            @endif
        </div>
    </div>

    {{-- ── NOTIFIKASI / RALAT ── --}}
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Sila betulkan ralat berikut:</div>
            <ul class="mb-0 small ps-3">
                @foreach(collect($errors->all())->unique() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.jawi.agm.putuskan', $mesyuarat) }}" method="POST" id="formKeputusan">
        @csrf

        <div class="row g-4 align-items-start">

            {{-- ════════════════════════════════════════════════════════════════
                 LAJUR KIRI (col-lg-8): ITEM SEMAKAN & KEPUTUSAN JAWI
                 ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-8">

                @foreach($senaraiItem as $no => $item)
                    @php
                        $st = $pusingan->status($item);
                        [$bl, $bc] = $badgeItem($st);
                        $boleh = $menunggu && $st === 'MENUNGGU';
                        $pilih = old("keputusan.$item.status");
                        [$icFa, $icColor, $icBg] = $ikonItem[$item] ?? ['fa-file', '#1e40af', '#eff6ff'];
                    @endphp

                    <div class="jawi-corp-card mb-4 overflow-hidden" id="item-{{ $item }}" style="border-left: 4px solid {{ $icColor }} !important;">
                        {{-- HEADER KAD ITEM --}}
                        <div class="px-4 py-3 bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:34px;height:34px;background:{{ $icBg }};color:{{ $icColor }};">
                                    <i class="fa-solid {{ $icFa }}"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">{{ chr(65 + $no) }}. {{ $mesyuarat->labelItemPengesahan($item) }}</div>
                                    <div class="text-muted" style="font-size:0.74rem;">
                                        @switch($item)
                                            @case('minit')
                                                {{ $isBawa ? 'Semakan dokumen surat pentauliahan rasmi JAWI sedia ada.' : 'Semakan dokumen minit mesyuarat yang dimuat naik oleh surau.' }}
                                                @break
                                            @case('laporan_kewangan')
                                                Semakan penyata kewangan tahunan, penyata bank &amp; status perakuan audit.
                                                @break
                                            @case('ajk')
                                                Senarai penuh {{ $ajk->count() }} orang anggota jawatankuasa sesi {{ $sesi->label }}.
                                                @break
                                            @case('pentadbir')
                                                Pengesahan Pentadbir Surau (Setiausaha) bagi penggal {{ $sesi->label }}.
                                                @break
                                        @endswitch
                                    </div>
                                </div>
                            </div>
                            <span class="badge {{ $bc }} px-2.5 py-1.5">{{ $bl }}</span>
                        </div>

                        {{-- KANDUNGAN ITEM --}}
                        <div class="p-4">
                            @switch($item)
                                @case('minit')
                                    @if($isBawa)
                                        @if($mesyuarat->adaSuratPentauliahanLama())
                                            <div class="doc-preview-tile d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rounded-2 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                                                        <i class="fa-solid fa-file-pdf fa-xl"></i>
                                                    </div>
                                                    <div class="small">
                                                        <div class="fw-bold text-dark">Salinan Surat Pentauliahan AJK Sedia Ada (PDF)</div>
                                                        <div class="text-muted" style="font-size:0.76rem;">
                                                            Sila pastikan tempoh penggal (<strong>{{ $sesi->label }}</strong>) dan senarai AJK sepadan dengan surat rasmi JAWI ini.
                                                        </div>
                                                    </div>
                                                </div>
                                                <a href="{{ route('surau.agm.surat-pentauliahan-lama', $mesyuarat) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-bold text-nowrap px-3">
                                                    <i class="fa-solid fa-eye me-1"></i> Buka PDF
                                                </a>
                                            </div>
                                        @else
                                            <div class="text-muted small">Tiada fail surat pentauliahan sedia ada.</div>
                                        @endif
                                    @else
                                        @php $path = $mesyuarat->minit_path; @endphp
                                        @if($path)
                                            <div class="doc-preview-tile d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rounded-2 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                                                        <i class="fa-solid fa-file-pdf fa-xl"></i>
                                                    </div>
                                                    <div class="small">
                                                        <div class="fw-bold text-dark">Minit Mesyuarat Agung Tahunan (PDF)</div>
                                                        <div class="text-muted" style="font-size:0.76rem;">Mesyuarat Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &bull; Sesi {{ $sesi->label }}</div>
                                                    </div>
                                                </div>
                                                <a href="{{ Storage::url($path) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-bold text-nowrap px-3">
                                                    <i class="fa-solid fa-eye me-1"></i> Buka PDF
                                                </a>
                                            </div>
                                        @else
                                            <span class="text-muted small">Tiada fail.</span>
                                        @endif
                                    @endif
                                    @break

                                @case('laporan_kewangan')
                                    @php
                                        $path = $mesyuarat->laporan_kewangan_path;
                                        $tahunKewangan = $mesyuarat->tahunKewangan();

                                        $penyataV2 = \App\Models\SurauKewanganV2PenyataTahunan::with(['pengerusi', 'pemeriksa1', 'pemeriksa2'])
                                            ->where('surau_id', $surau->id)
                                            ->where('tahun', $tahunKewangan)
                                            ->first();

                                        $pbV2List = \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                                            ->where('bulan_tahun', 'like', "{$tahunKewangan}-%")
                                            ->whereNotNull('fail_penyata_bank_path')
                                            ->orderBy('bulan_tahun')
                                            ->get(['bulan_tahun', 'nama_bank', 'no_akaun_bank', 'baki_penyata_bank', 'fail_penyata_bank_path']);
                                    @endphp

                                    <div class="doc-preview-tile d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-2 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                                                <i class="fa-solid fa-file-invoice-dollar fa-xl"></i>
                                            </div>
                                            <div class="small">
                                                <div class="fw-bold text-dark">Penyata Kewangan Tahunan Rasmi (PDF)</div>
                                                <div class="text-muted" style="font-size:0.76rem;">Tahun Kewangan {{ $tahunKewangan }}</div>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2">
                                            @if($path)
                                                <a href="{{ Storage::url($path) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-bold text-nowrap">
                                                    <i class="fa-solid fa-file-pdf me-1"></i> Buka Penyata
                                                </a>
                                            @endif
                                            @if($pbV2List->isNotEmpty())
                                                <div class="dropdown d-inline-block">
                                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle fw-semibold" type="button" data-bs-toggle="dropdown">
                                                        <i class="fa-solid fa-building-columns me-1"></i> Penyata Bank ({{ $pbV2List->count() }})
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="max-height: 250px; overflow-y: auto;">
                                                        @foreach($pbV2List as $pbV2)
                                                            <li>
                                                                <a class="dropdown-item small" href="{{ Storage::url($pbV2->fail_penyata_bank_path) }}" target="_blank">
                                                                    <i class="fa-solid fa-file-invoice me-1 text-primary"></i>
                                                                    {{ \Carbon\Carbon::createFromFormat('Y-m', $pbV2->bulan_tahun)->locale('ms')->translatedFormat('F Y') }} - {{ strtoupper($pbV2->nama_bank ?? 'Bank') }} (RM {{ number_format($pbV2->baki_penyata_bank, 2) }})
                                                                </a>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    @if($mesyuarat->bolehMuatNaikPenyataLuarSistem() && !$penyataV2)
                                        <div class="alert alert-info bg-info bg-opacity-10 border border-info-subtle rounded-3 p-3 small mb-0">
                                            <i class="fa-solid fa-circle-info me-1 text-info-emphasis"></i>
                                            <strong>Penyata Kewangan Teraudit Luar Sistem (Tahun {{ $tahunKewangan }}):</strong>
                                            Surau sedia ada ini mula didaftarkan ke dalam sistem pada tahun {{ $surau->created_at?->year }}, maka penyata tahun {{ $tahunKewangan }} dimuat naik sebagai salinan PDF teraudit luar sistem.
                                        </div>
                                    @else
                                        <div class="row g-2 small">
                                            <div class="col-md-4">
                                                <div class="audit-status-tile">
                                                    <div class="text-muted mb-1" style="font-size:0.74rem;">Pengesahan Pengerusi</div>
                                                    @if($penyataV2 && $penyataV2->status_pengerusi === 'DISAHKAN')
                                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Disahkan</span>
                                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                            {{ $penyataV2->pengerusi?->name ?? 'Pengerusi' }}<br>
                                                            <i class="fa-regular fa-clock me-1"></i>{{ $penyataV2->pengerusi_disahkan_at?->format('d/m/Y h:i A') }}
                                                        </div>
                                                    @else
                                                        <span class="badge bg-warning text-dark">Belum Disahkan</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="audit-status-tile">
                                                    <div class="text-muted mb-1" style="font-size:0.74rem;">Pemeriksa Kira-Kira 1</div>
                                                    @if($penyataV2 && in_array($penyataV2->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN']))
                                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan</span>
                                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                            {{ $penyataV2->pemeriksa1?->name ?? 'Pemeriksa 1' }}<br>
                                                            <i class="fa-regular fa-clock me-1"></i>{{ $penyataV2->pemeriksa_1_diperaku_at?->format('d/m/Y h:i A') }}
                                                        </div>
                                                    @else
                                                        <span class="badge bg-warning text-dark">Belum Diperakukan</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="audit-status-tile">
                                                    <div class="text-muted mb-1" style="font-size:0.74rem;">Pemeriksa Kira-Kira 2</div>
                                                    @if($penyataV2 && in_array($penyataV2->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN']))
                                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan</span>
                                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                            {{ $penyataV2->pemeriksa2?->name ?? 'Pemeriksa 2' }}<br>
                                                            <i class="fa-regular fa-clock me-1"></i>{{ $penyataV2->pemeriksa_2_diperaku_at?->format('d/m/Y h:i A') }}
                                                        </div>
                                                    @else
                                                        <span class="badge bg-warning text-dark">Belum Diperakukan</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                    @break

                                @case('ajk')
                                    <div class="border rounded-3 overflow-hidden">
                                        @include('surau.agm._jadual-ajk', ['ajk' => $ajk])
                                    </div>
                                    @break

                                @case('pentadbir')
                                    @if($pusingan->pentadbir_pilihan === 'KEKAL')
                                        <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success-subtle small d-flex align-items-center gap-3">
                                            <div class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;">
                                                <i class="fa-solid fa-user-check"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-success">Kekalkan Pentadbir Surau Semasa</div>
                                                <div class="text-dark"><strong>{{ $surau->user?->name }}</strong> &bull; <span class="text-muted">{{ $surau->user?->email }}</span></div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="row g-3 small align-items-stretch">
                                            <div class="col-md-6">
                                                <div class="audit-status-tile">
                                                    <div class="text-muted text-uppercase fw-bold mb-1" style="font-size:0.7rem;">Pentadbir Semasa</div>
                                                    <div class="fw-bold text-dark">{{ $surau->user?->name ?? '-' }}</div>
                                                    <div class="text-muted">{{ $surau->user?->email }}</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="audit-status-tile" style="background-color:#eff6ff;border-color:#bfdbfe;">
                                                    <div class="text-primary text-uppercase fw-bold mb-1" style="font-size:0.7rem;">Calon Pentadbir Baharu</div>
                                                    <div class="fw-bold text-dark">
                                                        {{ $calon['nama'] ?? '-' }}
                                                        <span class="badge bg-white text-primary border border-primary-subtle ms-1">{{ $calon['jawatan'] ?? '' }}</span>
                                                    </div>
                                                    <div class="text-muted">{{ $calon['email'] ?? '' }} &bull; {{ $calon['no_tel'] ?? '' }} &bull; K/P {{ $calon['ic_no'] ?? '' }}</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="small text-muted mt-2">
                                            <i class="fa-solid fa-circle-info me-1 text-primary"></i> Jika semua item diluluskan, permintaan serah tugas akan dihantar kepada calon untuk pengesahan penerimaan.
                                        </div>
                                        @if($pertukaran && $mesyuarat->status_pengesahan === 'DISAHKAN')
                                            <div class="small mt-2">
                                                <span class="text-muted">Status serah tugas:</span>
                                                <span class="badge bg-light text-dark border ms-1">{{ $pertukaran->status === 'MENUNGGU' && $pertukaran->telahTamat() ? 'TAMAT TEMPOH' : $pertukaran->status }}</span>
                                            </div>
                                        @endif
                                    @endif
                                    @break
                            @endswitch

                            @if(!$boleh && $pusingan->catatan($item))
                                <div class="small mt-3 p-3 rounded-3 bg-light border">
                                    <i class="fa-solid fa-comment-dots me-1 text-primary"></i><strong>Catatan JAWI:</strong> {{ $pusingan->catatan($item) }}
                                </div>
                            @endif
                            @if($menunggu && $st === 'DILULUSKAN')
                                <div class="small text-success mt-3">
                                    <i class="fa-solid fa-lock me-1"></i> Item ini telah diluluskan dalam pusingan terdahulu dan dikunci.
                                </div>
                            @endif
                        </div>

                        {{-- BAHAGIAN KEPUTUSAN (JIKA MENUNGGU SEMAKAN) --}}
                        @if($boleh)
                            <div class="decision-box" data-decision-item="{{ $item }}">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <span class="small fw-bold text-dark text-uppercase" style="letter-spacing:0.04em;">
                                        Keputusan Semakan JAWI
                                    </span>
                                    <div class="d-flex flex-wrap gap-2">
                                        <label class="decision-choice choice-lulus {{ $pilih === 'DILULUSKAN' ? 'is-checked' : '' }}" for="lulus-{{ $item }}">
                                            <input class="form-check-input m-0 radio-keputusan" type="radio" name="keputusan[{{ $item }}][status]" id="lulus-{{ $item }}" value="DILULUSKAN" data-item="{{ $item }}" {{ $pilih === 'DILULUSKAN' ? 'checked' : '' }}>
                                            <i class="fa-solid fa-circle-check text-success"></i> Lulus
                                        </label>
                                        <label class="decision-choice choice-tolak {{ $pilih === 'DITOLAK' ? 'is-checked' : '' }}" for="tolak-{{ $item }}">
                                            <input class="form-check-input m-0 radio-keputusan" type="radio" name="keputusan[{{ $item }}][status]" id="tolak-{{ $item }}" value="DITOLAK" data-item="{{ $item }}" {{ $pilih === 'DITOLAK' ? 'checked' : '' }}>
                                            <i class="fa-solid fa-circle-xmark text-danger"></i> Tolak
                                        </label>
                                    </div>
                                </div>
                                <textarea name="keputusan[{{ $item }}][catatan]"
                                          rows="2"
                                          data-catatan-for="{{ $item }}"
                                          class="form-control form-control-sm @error("keputusan.$item.catatan") is-invalid @enderror"
                                          placeholder="Catatan semakan (pilihan jika lulus, wajib diisi jika ditolak)">{{ old("keputusan.$item.catatan") }}</textarea>
                                @error("keputusan.$item.catatan")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                    </div>
                @endforeach

            </div>

            {{-- ════════════════════════════════════════════════════════════════
                 LAJUR KANAN (col-lg-4, STICKY): PANEL KEPUTUSAN & RINGKASAN
                 ════════════════════════════════════════════════════════════════ --}}
            <div class="col-lg-4">
                <div class="position-sticky" style="top: 1.25rem;">

                    {{-- KAD 1: PANEL KEPUTUSAN PENGESAHAN JAWI --}}
                    <div class="jawi-corp-card p-3 p-md-4 mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-dark small text-uppercase" style="letter-spacing:0.04em;">
                                <i class="fa-solid fa-clipboard-check me-1 text-primary"></i>
                                {{ $menunggu ? 'Ringkasan Keputusan' : 'Status Pengesahan' }}
                            </span>
                            @if($menunggu)
                                <span class="badge bg-primary-subtle text-primary fw-bold" id="kiraanPutusBadge">0/{{ $itemPerluPutus->count() }}</span>
                            @else
                                <span class="badge {{ $cls }}">{{ $lbl }}</span>
                            @endif
                        </div>

                        @if($menunggu)
                            <div class="text-muted mb-3" style="font-size:0.76rem;">
                                Semak setiap item di sebelah kiri dan pilih <strong>Lulus</strong> atau <strong>Tolak</strong> sebelum menyimpan keputusan.
                            </div>
                        @endif

                        <div class="d-flex flex-column gap-1.5 mb-3">
                            @foreach($senaraiItem as $no => $item)
                                @php
                                    $st = $pusingan->status($item);
                                    [$bl, $bc] = $badgeItem($st);
                                @endphp
                                <a href="#item-{{ $item }}" class="side-item-row" data-side-item="{{ $item }}">
                                    <span class="fw-semibold text-truncate">{{ chr(65 + $no) }}. {{ $mesyuarat->labelItemPengesahan($item) }}</span>
                                    <span class="badge {{ $bc }} flex-shrink-0" data-side-badge="{{ $item }}">{{ $bl }}</span>
                                </a>
                            @endforeach
                        </div>

                        @if($menunggu)
                            <div class="d-grid gap-2 pt-2 border-top">
                                @if($itemPerluPutus->count() > 1)
                                    <button type="button" class="btn btn-outline-success btn-sm fw-semibold" id="btnLulusSemua">
                                        <i class="fa-solid fa-check-double me-1"></i> Tandakan Semua Lulus
                                    </button>
                                @endif
                                <button type="submit" class="btn btn-primary fw-bold py-2.5 shadow-sm rounded-3">
                                    <i class="fa-solid fa-stamp me-1"></i> Simpan Keputusan Pengesahan
                                </button>
                                <div class="text-muted text-center" style="font-size:0.73rem;">
                                    <i class="fa-solid fa-envelope me-1 text-primary"></i>
                                    E-mel keputusan akan dihantar automatik kepada Pentadbir Surau.
                                </div>
                            </div>
                        @elseif($mesyuarat->bolehCetakPentauliahan())
                            <div class="d-grid pt-2 border-top">
                                <a href="{{ route('admin.jawi.agm.surat', $mesyuarat) }}" target="_blank" class="btn btn-success btn-sm fw-bold py-2 shadow-sm">
                                    <i class="fa-solid fa-file-signature me-1"></i> Cetak Surat Pentauliahan
                                </a>
                            </div>
                        @elseif($mesyuarat->adaSuratPentauliahanLama())
                            <div class="d-grid pt-2 border-top">
                                <a href="{{ route('surau.agm.surat-pentauliahan-lama', $mesyuarat) }}" target="_blank" class="btn btn-outline-success btn-sm fw-bold py-2">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Lihat Surat Pentauliahan Sedia Ada
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- KAD 2: MAKLUMAT SURAU & PENGHANTARAN --}}
                    <div class="jawi-corp-card p-3 p-md-4 mb-3">
                        <div class="fw-bold text-dark small text-uppercase mb-2" style="letter-spacing:0.04em;">
                            <i class="fa-solid fa-circle-info me-1 text-primary"></i> Maklumat Rekod
                        </div>

                        <div class="mb-3">
                            <div class="meta-kv-row">
                                <span class="text-muted">Kariah Masjid</span>
                                <span class="fw-semibold text-dark text-end">{{ $surau->masjid?->nama_masjid ?? '-' }}</span>
                            </div>
                            <div class="meta-kv-row">
                                <span class="text-muted">Tempoh Penggal</span>
                                <span class="fw-bold font-monospace text-dark">{{ $sesi->label }}</span>
                            </div>
                            @if($isBawa)
                                <div class="meta-kv-row">
                                    <span class="text-muted">Jenis Rekod</span>
                                    <span class="text-end">
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">AJK Sedia Ada</span>
                                        @if((int) $sesi->tahun_tamat <= now()->year)
                                            <span class="badge bg-warning text-dark mt-1 d-inline-block">Tahun Terakhir</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted">AGM Bil. 2 Penggal Ini</span>
                                    <span class="fw-semibold text-dark text-end">{{ $mesyuarat->agm_bil2_selesai_sebelum_sistem ? 'Selesai sebelum sistem' : 'Belum diadakan' }}</span>
                                </div>
                            @else
                                <div class="meta-kv-row">
                                    <span class="text-muted">Tarikh &amp; Masa</span>
                                    <span class="fw-semibold text-dark text-end">{{ $mesyuarat->tarikhMelayu() }}<br><span class="text-muted fw-normal">{{ $mesyuarat->masaMelayu() }}</span></span>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted">Lokasi</span>
                                    <span class="fw-semibold text-dark text-end">{{ $mesyuarat->lokasi }}</span>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted">Kehadiran</span>
                                    <span class="fw-bold text-dark">{{ $mesyuarat->kehadiran->count() }} orang</span>
                                </div>
                            @endif
                            <div class="meta-kv-row">
                                <span class="text-muted">Pentadbir Surau</span>
                                <span class="text-end">
                                    <div class="fw-semibold text-dark">{{ $surau->user?->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size:0.73rem;">{{ $surau->user?->email }}</div>
                                </span>
                            </div>
                            <div class="meta-kv-row">
                                <span class="text-muted">Dihantar</span>
                                <span class="text-end">
                                    <div class="fw-semibold text-dark">{{ $pusingan->dihantar_at?->format('d/m/Y g:i A') }}</div>
                                    <div class="text-muted" style="font-size:0.73rem;">{{ $pusingan->penghantar?->name ?? '-' }} &bull; Pusingan #{{ $pusingan->pusingan }}</div>
                                </span>
                            </div>
                        </div>

                        <div class="d-grid gap-1.5">
                            <a href="{{ route('admin.jawi.surau.show', $surau) }}" class="btn btn-sm btn-light border text-start fw-semibold">
                                <i class="fa-solid fa-mosque me-2 text-primary"></i> Lihat Profil Penuh Surau
                            </a>
                            <a href="{{ route('admin.jawi.agm.index') }}" class="btn btn-sm btn-light border text-start fw-semibold">
                                <i class="fa-solid fa-list me-2 text-primary"></i> Semua Pengesahan AGM
                            </a>
                        </div>
                    </div>

                    {{-- KAD 3: SEJARAH PUSINGAN PENGESAHAN (GARIS MASA RINGKAS) --}}
                    @if($mesyuarat->pengesahan->count() > 1)
                        <div class="jawi-corp-card p-3 p-md-4 mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="fw-bold text-dark small text-uppercase" style="letter-spacing:0.04em;">
                                    <i class="fa-solid fa-clock-rotate-left me-1 text-primary"></i> Sejarah Pusingan
                                </span>
                                <span class="badge bg-light text-dark border">{{ $mesyuarat->pengesahan->count() }} Pusingan</span>
                            </div>

                            <div class="history-timeline" style="max-height: 430px; overflow-y: auto; padding-right: 2px;">
                                @foreach($mesyuarat->pengesahan as $p)
                                    @php
                                        $terkiniP = $loop->first;
                                        $collapseId = 'pusingan-hist-' . $p->id;
                                        $terbukaAwal = $loop->index < 2;
                                    @endphp
                                    <div class="history-node {{ $terkiniP ? 'is-latest' : '' }}">
                                        <div class="history-round-card">
                                            <div class="d-flex align-items-center justify-content-between gap-2"
                                                 style="cursor:pointer;"
                                                 data-bs-toggle="collapse"
                                                 data-bs-target="#{{ $collapseId }}"
                                                 aria-expanded="{{ $terbukaAwal ? 'true' : 'false' }}">
                                                <div>
                                                    <span class="badge {{ $terkiniP ? 'bg-primary' : 'bg-secondary-subtle text-secondary-emphasis' }} me-1">
                                                        Pusingan #{{ $p->pusingan }}
                                                    </span>
                                                    @if($terkiniP)
                                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:0.64rem;">Terkini</span>
                                                    @endif
                                                </div>
                                                <div class="text-muted text-end" style="font-size:0.71rem;">
                                                    {{ $p->dihantar_at?->format('d/m/Y g:i A') }}
                                                    <i class="fa-solid fa-chevron-down ms-1 opacity-50"></i>
                                                </div>
                                            </div>

                                            <div class="collapse {{ $terbukaAwal ? 'show' : '' }} mt-2 pt-2 border-top" id="{{ $collapseId }}">
                                                <div class="d-flex flex-column gap-1.5">
                                                    @foreach($senaraiItem as $item)
                                                        @php
                                                            $stP = $p->status($item);
                                                            [$blP, $bcP] = match ($stP) {
                                                                'DILULUSKAN' => ['Lulus', 'bg-success'],
                                                                'DITOLAK'    => ['Tolak', 'bg-danger'],
                                                                'MENUNGGU'   => ['Menunggu', 'bg-warning text-dark'],
                                                                default      => ['-', 'bg-secondary'],
                                                            };
                                                            $catP = $p->catatan($item);
                                                        @endphp
                                                        <div style="font-size:0.76rem;">
                                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                                <span class="text-dark fw-semibold text-truncate">{{ $mesyuarat->labelItemPengesahan($item) }}</span>
                                                                <span class="badge {{ $bcP }} flex-shrink-0" style="font-size:0.66rem;">{{ $blP }}</span>
                                                            </div>
                                                            @if($catP)
                                                                <div class="mt-1 px-2 py-1 rounded bg-white border text-muted" style="font-size:0.72rem; border-left:2px solid {{ $stP === 'DITOLAK' ? '#dc2626' : '#94a3b8' }} !important;">
                                                                    {{ $catP }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <div class="mt-2 pt-2 border-top text-muted" style="font-size:0.71rem;">
                                                    @if($p->disemak_at)
                                                        <i class="fa-solid fa-user-check me-1 text-primary"></i>
                                                        Disemak oleh <strong>{{ $p->penyemak?->name ?? 'Pentadbir JAWI' }}</strong> &bull; {{ $p->disemak_at->format('d/m/Y g:i A') }}
                                                    @else
                                                        <i class="fa-regular fa-hourglass-half me-1"></i> Menunggu semakan Pentadbir JAWI
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                </div>
            </div>

        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formKeputusan');
    const radios = [...document.querySelectorAll('.radio-keputusan')];
    const jumlahPerlu = {{ $itemPerluPutus->count() }};
    const badgeKiraan = document.getElementById('kiraanPutusBadge');
    const btnLulusSemua = document.getElementById('btnLulusSemua');

    const kemaskiniPaparanKeputusan = () => {
        const dipilihMap = new Map();

        document.querySelectorAll('[data-decision-item]').forEach(box => {
            const item = box.dataset.decisionItem;
            const checked = box.querySelector('.radio-keputusan:checked');
            const val = checked ? checked.value : null;
            if (val) dipilihMap.set(item, val);

            box.querySelector('.choice-lulus')?.classList.toggle('is-checked', val === 'DILULUSKAN');
            box.querySelector('.choice-tolak')?.classList.toggle('is-checked', val === 'DITOLAK');

            const ta = box.querySelector(`textarea[data-catatan-for="${item}"]`);
            if (ta) {
                ta.classList.toggle('border-danger', val === 'DITOLAK');
                ta.placeholder = val === 'DITOLAK'
                    ? 'Sila nyatakan sebab penolakan / perkara yang perlu dibetulkan oleh surau (WAJIB)...'
                    : 'Catatan semakan (pilihan jika lulus, wajib diisi jika ditolak)';
            }

            const sideBadge = document.querySelector(`[data-side-badge="${item}"]`);
            if (sideBadge) {
                if (val === 'DILULUSKAN') {
                    sideBadge.className = 'badge bg-success flex-shrink-0';
                    sideBadge.textContent = 'Lulus';
                } else if (val === 'DITOLAK') {
                    sideBadge.className = 'badge bg-danger flex-shrink-0';
                    sideBadge.textContent = 'Tolak';
                } else {
                    sideBadge.className = 'badge bg-warning text-dark flex-shrink-0';
                    sideBadge.textContent = 'Menunggu Semakan';
                }
            }
        });

        if (badgeKiraan) {
            const n = dipilihMap.size;
            badgeKiraan.textContent = `${n}/${jumlahPerlu}`;
            badgeKiraan.className = n === jumlahPerlu && jumlahPerlu > 0
                ? 'badge bg-success-subtle text-success fw-bold'
                : 'badge bg-primary-subtle text-primary fw-bold';
        }
    };

    radios.forEach(r => r.addEventListener('change', kemaskiniPaparanKeputusan));
    kemaskiniPaparanKeputusan();

    btnLulusSemua?.addEventListener('click', () => {
        document.querySelectorAll('.choice-lulus .radio-keputusan').forEach(r => { r.checked = true; });
        kemaskiniPaparanKeputusan();
    });

    form?.addEventListener('submit', (e) => {
        if (typeof Swal === 'undefined' || form.dataset.sah) return;
        e.preventDefault();
        Swal.fire({
            icon: 'question',
            title: 'Simpan Keputusan Pengesahan?',
            text: 'E-mel status pengesahan akan dihantar kepada Pentadbir Surau semasa. Item yang ditolak perlu dibetulkan oleh surau.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Simpan Keputusan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#1e40af',
        }).then(r => {
            if (r.isConfirmed) {
                form.dataset.sah = 1;
                form.submit();
            }
        });
    });
});
</script>

@endsection
