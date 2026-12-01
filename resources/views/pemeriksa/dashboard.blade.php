@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- HERO WELCOME CARD --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-clipboard-check fa-xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-scale-balanced me-1"></i> DASHBOARD PEMERIKSA KIRA-KIRA
                        </span>
                        <span class="badge bg-white text-dark fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-user-check me-1 text-primary"></i>
                            {{ $slotSaya === 'PEMERIKSA_1' ? 'Pemeriksa Kira-Kira 1' : 'Pemeriksa Kira-Kira 2' }}
                        </span>
                        <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size:0.72rem;">
                            Tahun {{ $tahunAudit }}
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50">
                        Sesi: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Direkod' }}</strong>
                        &bull; Baki Buku Tunai ({{ $tahunAudit }}): <span class="badge bg-white text-primary fw-bold ms-1">RM {{ number_format($bakiSemasa, 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($senaraiPenyata->count() > 1)
                    <form action="{{ route('pemeriksa.dashboard') }}" method="GET" class="m-0">
                        <select name="tahun" class="form-select form-select-sm fw-semibold shadow-sm" onchange="this.form.submit()">
                            @foreach($senaraiPenyata as $p)
                                <option value="{{ $p->tahun }}" {{ (int) $p->tahun === (int) $tahunAudit ? 'selected' : '' }}>
                                    Tahun Kewangan {{ $p->tahun }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
                @if($penyataAktif)
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunAudit]) }}" target="_blank" class="btn btn-light btn-sm fw-bold shadow-sm">
                        <i class="fa-solid fa-file-pdf text-danger me-1"></i> Penyata Rasmi PDF
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- KAD KPI PENGAUDITAN (V2) --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #0284c7 !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Status Audit Anda</span>
                        <div class="rounded-circle p-2 bg-info bg-opacity-10 text-info">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                    </div>
                    <div class="mt-1">
                        @if(in_array($statusSaya, ['DIPERAKUKAN', 'DISAHKAN'], true))
                            <h5 class="fw-bold text-success mb-0"><i class="fa-solid fa-circle-check me-1"></i>Telah Diperakukan</h5>
                            <small class="text-muted">Perakuan sah direkodkan</small>
                        @elseif($statusSaya === 'KUIRI')
                            <h5 class="fw-bold text-danger mb-0"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</h5>
                            <small class="text-danger">Menunggu pembetulan Bendahari</small>
                        @elseif($pengerusiLulus)
                            <h5 class="fw-bold text-warning mb-0"><i class="fa-solid fa-clock me-1"></i>Menunggu Audit Anda</h5>
                            <small class="text-muted">Sedia untuk disemak &amp; diperakukan</small>
                        @else
                            <h5 class="fw-bold text-secondary mb-0"><i class="fa-solid fa-hourglass-half me-1"></i>Belum Dibuka</h5>
                            <small class="text-muted">Menunggu pengesahan Pengerusi</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid {{ $korumLengkap ? '#16a34a' : '#f59e0b' }} !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Korum Dwi-Pemeriksa</span>
                        <div class="rounded-circle p-2 bg-warning bg-opacity-10 text-warning">
                            <i class="fa-solid fa-users-viewfinder"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 {{ $korumLengkap ? 'text-success' : 'text-dark' }}">
                        {{ $kiraanAudit }}/2 <span class="fs-6 fw-normal text-muted">Diperakukan</span>
                    </h4>
                    <small class="text-muted">{{ $korumLengkap ? 'Korum lengkap untuk AGM Bil. 2' : 'Perlu kedua-dua pemeriksa' }}</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Baki Buku Tunai ({{ $tahunAudit }})</span>
                        <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 {{ $bakiSemasa >= 0 ? 'text-primary' : 'text-danger' }}">
                        RM {{ number_format($bakiSemasa, 2) }}
                    </h4>
                    <small class="text-muted">Masuk: RM {{ number_format($totalPendapatan, 2) }} &bull; Keluar: RM {{ number_format($totalPerbelanjaan, 2) }}</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Penyata Bank &amp; Bulanan</span>
                        <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 text-success">{{ $penyataBankList->count() }}/12 <span class="fs-6 fw-normal text-muted">Fail</span></h4>
                    <small class="text-muted">{{ $jumlahBulanDisahkan }}/12 bulan disahkan Pengerusi</small>
                </div>
            </div>
        </div>
    </div>

    {{-- PANDUAN PENGAUDITAN BEBAS --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small fw-bold text-uppercase text-muted" style="letter-spacing:0.05em;">
                    <i class="fa-solid fa-list-ol me-1 text-primary"></i> 3 Langkah Pengauditan Bebas Pemeriksa Kira-Kira
                </span>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle small">
                    Statut Peraturan Kewangan JAWI
                </span>
            </div>
            <div class="row g-2 text-center small">
                <div class="col-md-4">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-magnifying-glass me-1"></i> 1. Semak Lejar &amp; Resit</div>
                        <div class="text-muted" style="font-size:0.75rem;">Pastikan setiap transaksi disokong resit/invois sah</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-building-columns me-1"></i> 2. Padankan Penyata Bank</div>
                        <div class="text-muted" style="font-size:0.75rem;">Sahkan baki buku tunai sepadan dengan baki akaun bank 12 bulan</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-2 rounded bg-light border">
                        <div class="text-primary fw-bold"><i class="fa-solid fa-stamp me-1"></i> 3. Berikan Perakuan / Kuiri</div>
                        <div class="text-muted" style="font-size:0.75rem;">Rekod perakuan rasmi audit untuk dibentangkan di AGM Bil. 2</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KAD TUGASAN PENGAUDITAN PENYATA TAHUNAN (MODUL KEWANGAN V2) --}}
    @if($penyataAktif)
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left: 4px solid #0284c7 !important;">
            <div class="card-header bg-white py-3 border-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded p-2 bg-info bg-opacity-10 text-info">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Tugasan Pengauditan Penyata Kewangan Tahunan {{ $tahunAudit }}</h6>
                            <small class="text-muted">Semak transaksi lejar tunai, padankan dengan penyata bank 12 bulan, dan berikan perakuan audit rasmi untuk AGM Bil. 2.</small>
                        </div>
                    </div>
                    <span class="badge {{ $korumLengkap ? 'bg-success' : ($pengerusiLulus ? 'bg-primary' : 'bg-secondary') }} px-2.5 py-1.5">
                        {{ str_replace('_', ' ', $penyataAktif->status_keseluruhan ?? 'DRAF') }}
                    </span>
                </div>
            </div>
            <div class="card-body p-3 pt-0">
                {{-- STATUS TRACKER 3-KOTAK --}}
                <div class="row g-3 p-3 bg-light rounded-3 mb-3">
                    <div class="col-md-4">
                        <div class="small fw-semibold text-muted">1. Pengesahan Pengerusi Surau</div>
                        <div class="mt-1">
                            @if($pengerusiLulus)
                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Telah Disahkan Pengerusi</span>
                            @elseif($statusPengerusi === 'MENUNGGU')
                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Semakan Pengerusi</span>
                            @elseif($statusPengerusi === 'KUIRI')
                                <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri Pengerusi</span>
                            @else
                                <span class="badge bg-secondary"><i class="fa-solid fa-pen me-1"></i>Belum Dihantar (Draf)</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="small fw-semibold text-muted">2. Perakuan Pemeriksa Kira-Kira 1</div>
                        <div class="mt-1">
                            @if($p1Lulus)
                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                            @elseif($statusPemeriksa1 === 'KUIRI')
                                <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                            @else
                                <span class="badge bg-secondary"><i class="fa-solid fa-clock me-1"></i>Belum Diperakukan</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="small fw-semibold text-muted">3. Perakuan Pemeriksa Kira-Kira 2</div>
                        <div class="mt-1">
                            @if($p2Lulus)
                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                            @elseif($statusPemeriksa2 === 'KUIRI')
                                <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                            @else
                                <span class="badge bg-secondary"><i class="fa-solid fa-clock me-1"></i>Belum Diperakukan</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- FAIL PENYATA BANK BULANAN (V2) --}}
                @if($penyataBankList->isNotEmpty())
                    <div class="mb-3">
                        <div class="small fw-bold text-secondary mb-2">Fail Salinan Penyata Bank Rasmi Tahun {{ $tahunAudit }} ({{ $penyataBankList->count() }}/12 Bulan):</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($penyataBankList as $pb)
                                <a href="{{ \Illuminate\Support\Facades\Storage::url($pb->fail_penyata_bank_path) }}" target="_blank" class="badge bg-white text-dark border p-2 text-decoration-none shadow-sm">
                                    <i class="fa-solid fa-building-columns text-primary me-1"></i>
                                    {{ \Carbon\Carbon::createFromFormat('Y-m', $pb->bulan_tahun)->locale('ms')->translatedFormat('M Y') }}
                                    &bull; RM {{ number_format((float) $pb->baki_penyata_bank, 2) }}
                                    <i class="fa-solid fa-arrow-up-right-from-square ms-1 text-muted"></i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- BUTANG TINDAKAN MASUK KE RUANG AUDIT V2 --}}
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-top pt-3">
                    <div>
                        @if(!$pengerusiLulus)
                            <span class="text-danger small fw-bold">
                                <i class="fa-solid fa-lock me-1"></i>Pengauditan hanya boleh diperakukan selepas Penyata Tahunan disahkan oleh Pengerusi Surau.
                            </span>
                        @elseif($korumLengkap)
                            <span class="text-success small fw-bold">
                                <i class="fa-solid fa-circle-check me-1"></i>Penyata telah lengkap diaudit oleh kedua-dua Pemeriksa Kira-Kira (2/2) dan sedia untuk AGM Bil. 2.
                            </span>
                        @else
                            <span class="text-primary small fw-semibold">
                                <i class="fa-solid fa-circle-info me-1"></i>Penyata sedia untuk disemak dan diaudit secara teliti.
                            </span>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}" class="btn btn-primary btn-sm fw-bold shadow-sm">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Buka Ruang Audit {{ $tahunAudit }}
                        </a>

                        <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunAudit]) }}" target="_blank" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold">
                            <i class="fa-solid fa-file-pdf me-1"></i> Penyata PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-3 p-5 text-center text-muted">
            <i class="fa-solid fa-file-circle-xmark fa-3x mb-3 text-secondary opacity-50"></i>
            <h6 class="fw-bold text-dark">Tiada Penyata Kewangan Tahunan Untuk Diaudit</h6>
            <p class="small text-muted mb-0">Bendahari surau belum merekodkan atau menghantar Penyata Kewangan Tahunan bagi tahun {{ $tahunAudit }}.</p>
        </div>
    @endif

</div>
@endsection
