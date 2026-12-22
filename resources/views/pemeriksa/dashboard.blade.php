@extends('layouts.app')

@push('styles')
<style>
    .pemeriksa-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .pemeriksa-corp-card.is-clickable:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
    }

    .pemeriksa-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .pemeriksa-step-num {
        width: 30px;
        height: 30px;
        border-radius: 0.55rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.74rem;
        font-weight: 700;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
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

    .pemeriksa-quick-link {
        transition: background-color 0.15s ease;
    }

    .pemeriksa-quick-link:hover {
        background-color: #f8fafc;
    }

    .pemeriksa-side-tabs .nav-link {
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 0.55rem;
        padding: 0.5rem 0.65rem;
        transition: all 0.15s ease;
    }

    .pemeriksa-side-tabs .nav-link:hover:not(.active) {
        background-color: #e2e8f0;
        color: #1e293b;
    }

    .pemeriksa-side-tabs .nav-link.active {
        background-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .pemeriksa-side-scroll {
        max-height: 360px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .pemeriksa-side-scroll::-webkit-scrollbar {
        width: 5px;
    }

    .pemeriksa-side-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 999px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

    @include('surau._pemilih')

    @php
        $tahunPilihanList = $senaraiTahunPilihan ?? $senaraiPenyata->pluck('tahun');
        $bilAktif = $jumlahBulanAktif ?? 12;
        $bilWajibBank = $jumlahBulanWajibBank ?? $bilAktif;
        $bilVarians = $bulanBankVarians ?? 0;
        $bilTiadaResit = $jumlahTiadaResit ?? 0;
        $bilTxAudit = $jumlahTransaksiAudit ?? 0;
        $jumlahTindakanPemeriksa = isset($tindakanPentingPemeriksa) ? $tindakanPentingPemeriksa->count() : 0;
        $tabTindakanPemeriksaAktif = $jumlahTindakanPemeriksa > 0;
    @endphp

    {{-- ── 1. HERO WELCOME CARD PEMERIKSA KIRA-KIRA ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-scale-balanced me-1"></i> DASHBOARD PEMERIKSA KIRA-KIRA
                </span>
                <span class="badge bg-white text-dark fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-user-check me-1 text-primary"></i>
                    {{ $slotSaya === 'PEMERIKSA_1' ? 'PEMERIKSA KIRA-KIRA 1' : 'PEMERIKSA KIRA-KIRA 2' }}
                </span>
                @if($jumlahTindakanPemeriksa > 0)
                    <a href="#widgetTindakanPautanPemeriksa"
                       id="btnHeroTindakanPemeriksa"
                       class="badge bg-danger text-white fw-bold text-decoration-none shadow-sm"
                       style="font-size: 0.72rem; cursor: pointer;"
                       title="Klik untuk lihat senarai tindakan segera">
                        <i class="fa-solid fa-bell me-1"></i> {{ $jumlahTindakanPemeriksa }} TINDAKAN SEGERA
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
                Sesi Semasa: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Aktif' }}</strong>
                &nbsp;&bull;&nbsp; Tahun Audit: <strong class="text-white">{{ $tahunAudit }}</strong>
                &nbsp;&bull;&nbsp; Baki Buku Tunai:
                <strong class="text-white font-monospace">RM {{ number_format($bakiSemasa, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN PANTAS PEMERIKSA KIRA-KIRA ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-muted">
                <i class="fa-solid fa-bolt text-primary me-1.5"></i> Tindakan Pantas Audit
            </span>
            @if($tahunPilihanList->count() > 1)
                <form action="{{ route('pemeriksa.dashboard') }}" method="GET" class="m-0">
                    <select name="tahun" class="form-select form-select-sm fw-semibold" style="border-radius: 0.5rem;" onchange="this.form.submit()">
                        @foreach($tahunPilihanList as $thnOpt)
                            <option value="{{ $thnOpt }}" {{ (int) $thnOpt === (int) $tahunAudit ? 'selected' : '' }}>
                                Tahun Kewangan {{ $thnOpt }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Ruang Audit {{ $tahunAudit }}
            </a>
            @if($penyataAktif && $penyataAktif->sudahLengkapDiaudit())
                <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunAudit]) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1"></i> Penyata PDF
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2. BAR 4 KAD KPI PENGAUDITAN FULL-WIDTH (SENTIASA KELIHATAN DI ATAS) ── --}}
    <div class="row g-3 mb-4">
        {{-- KPI 1: Status Audit Anda --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}" class="text-decoration-none d-block h-100">
                <div class="pemeriksa-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <span class="pemeriksa-kpi-icon" style="background-color: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd;">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.72rem;"></i>
                    </div>
                    <div class="text-muted small fw-semibold">Status Audit Anda</div>
                    @if(in_array($statusSaya, ['DIPERAKUKAN', 'DISAHKAN'], true))
                        <h5 class="fw-bold text-success mb-1 mt-1">Telah Diperakukan</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Perakuan sah direkodkan</div>
                    @elseif($statusSaya === 'KUIRI')
                        <h5 class="fw-bold text-danger mb-1 mt-1">Ada Kuiri</h5>
                        <div class="text-danger" style="font-size: 0.74rem;">Menunggu pembetulan Bendahari</div>
                    @elseif($pengerusiLulus)
                        <h5 class="fw-bold mb-1 mt-1" style="color: #b45309;">Menunggu Audit</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Sedia disemak &amp; diperakukan</div>
                    @else
                        <h5 class="fw-bold text-secondary mb-1 mt-1">Belum Dibuka</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Menunggu pengesahan Pengerusi</div>
                    @endif
                </div>
            </a>
        </div>

        {{-- KPI 2: Korum Dwi-Pemeriksa --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pemeriksa-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="pemeriksa-kpi-icon" style="{{ $korumLengkap ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background-color:#fffbeb; color:#b45309; border:1px solid #fde68a;' }}">
                        <i class="fa-solid fa-users-viewfinder"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="font-size: 0.68rem; {{ $korumLengkap ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                        {{ $korumLengkap ? 'Lengkap' : 'Belum Lengkap' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Korum Dwi-Pemeriksa</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">
                    {{ $kiraanAudit }}/2 <span class="fs-6 fw-normal text-muted font-sans">Perakuan</span>
                </h4>
                <div class="text-muted" style="font-size: 0.74rem;">{{ $korumLengkap ? 'Sedia untuk AGM Bil. 2' : 'Perlu kedua-dua pemeriksa' }}</div>
            </div>
        </div>

        {{-- KPI 3: Baki Buku Tunai --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pemeriksa-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="pemeriksa-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-scale-balanced"></i>
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Baki Buku Tunai ({{ $tahunAudit }})</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 {{ $bakiSemasa >= 0 ? 'text-dark' : 'text-danger' }}">
                    RM {{ number_format($bakiSemasa, 2) }}
                </h4>
                <div class="text-muted" style="font-size: 0.74rem;">
                    Tunai: <strong class="text-dark">RM {{ number_format($bakiTunaiAkhirTahun ?? 0, 2) }}</strong> &bull;
                    Bank: <strong class="text-dark">RM {{ number_format($bakiBankAkhirTahun ?? 0, 2) }}</strong>
                </div>
            </div>
        </div>

        {{-- KPI 4: Penyata Bank & Bulanan --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pemeriksa-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="pemeriksa-kpi-icon" style="{{ $bilVarians > 0 ? 'background-color:#fef2f2; color:#dc2626; border:1px solid #fecaca;' : 'background-color:#f0fdfa; color:#0f766e; border:1px solid #ccfbf1;' }}">
                        <i class="fa-solid fa-building-columns"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="font-size: 0.68rem; {{ $bilVarians > 0 ? 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;' : 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' }}">
                        {{ $bilVarians > 0 ? "{$bilVarians} Varians" : 'Seimbang' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Penyata Bank &amp; Bulanan</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">
                    @if($bilWajibBank > 0)
                        {{ $penyataBankList->count() }}/{{ $bilWajibBank }} <span class="fs-6 fw-normal text-muted">Fail</span>
                    @else
                        <span class="fs-5 text-secondary">Mod Tunai</span>
                    @endif
                </h4>
                <div class="text-muted" style="font-size: 0.74rem;">{{ $jumlahBulanDisahkan }}/{{ $bilAktif }} bln disahkan Pengerusi</div>
            </div>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR 2 KOLUM SEIMBANG (8 + 4) ── --}}
    <div class="row g-4 align-items-start">

        {{-- KOLUM KIRI (8/12): TUGASAN PENGAUDITAN --}}
        <div class="col-xl-8 col-lg-8">

            {{-- A. TUGASAN PENGAUDITAN PENYATA TAHUNAN --}}
            @if($penyataAktif)
                <div class="pemeriksa-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-bottom: 1px solid #f1f5f9;">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="fa-solid fa-file-invoice-dollar me-2" style="color: #0f766e;"></i>Tugasan Pengauditan Penyata Tahunan {{ $tahunAudit }}
                            </h6>
                            <small class="text-muted">Semak transaksi lejar tunai, padankan penyata bank 12 bulan, dan berikan perakuan audit rasmi.</small>
                        </div>
                        <span class="badge rounded-pill px-3 py-2 fw-bold"
                              style="font-size: 0.7rem; {{ $korumLengkap ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : ($pengerusiLulus ? 'background-color:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe;' : 'background-color:#f8fafc; color:#475569; border:1px solid #e2e8f0;') }}">
                            {{ str_replace('_', ' ', $penyataAktif->status_keseluruhan ?? 'DRAF') }}
                        </span>
                    </div>

                    <div class="p-3 p-md-4">
                        {{-- A. INDIKATOR RISIKO AUDIT AWAL --}}
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                                     style="{{ $bilVarians > 0 ? 'background-color:#fef2f2; border:1px solid #fecaca;' : 'background-color:#f0fdf4; border:1px solid #bbf7d0;' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold small {{ $bilVarians > 0 ? 'text-danger' : 'text-success' }}">Varians Bank</span>
                                        <span class="badge rounded-pill {{ $bilVarians > 0 ? 'bg-danger' : 'bg-success' }}" style="font-size: 0.68rem;">
                                            {{ $bilVarians > 0 ? "{$bilVarians} Beza" : 'Seimbang' }}
                                        </span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Perbandingan Baki Buku Bank vs Penyata Bank</div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                                     style="{{ $bilTiadaResit > 0 ? 'background-color:#fffbeb; border:1px solid #fde68a;' : 'background-color:#f0fdf4; border:1px solid #bbf7d0;' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold small {{ $bilTiadaResit > 0 ? 'text-warning-emphasis' : 'text-success' }}">Lampiran Resit</span>
                                        <span class="badge rounded-pill {{ $bilTiadaResit > 0 ? 'bg-warning text-dark' : 'bg-success' }}" style="font-size: 0.68rem;">
                                            {{ $bilTiadaResit > 0 ? "{$bilTiadaResit} Tiada" : 'Lengkap' }}
                                        </span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Daripada {{ $bilTxAudit }} transaksi direkodkan</div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                                     style="{{ $jumlahBulanDisahkan >= $bilAktif ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold small text-dark">Bulanan Disahkan</span>
                                        <span class="badge rounded-pill {{ $jumlahBulanDisahkan >= $bilAktif ? 'bg-success' : 'bg-primary' }}" style="font-size: 0.68rem;">
                                            {{ $jumlahBulanDisahkan }}/{{ $bilAktif }} Bln
                                        </span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Bulan aktif tahun {{ $tahunAudit }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- B. PIPELINE 3 PERINGKAT PENGESAHAN & PERAKUAN --}}
                        <div class="row g-3 mb-4">
                            {{-- 01: Pengerusi --}}
                            <div class="col-md-4">
                                <div class="p-3 rounded-3 h-100" style="{{ $pengerusiLulus ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : ($statusPengerusi === 'KUIRI' ? 'background-color:#fef2f2; border:1px solid #fecaca;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;') }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-secondary" style="font-size: 0.68rem;">01 &bull; PENGERUSI</span>
                                        <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.68rem;"></i>
                                    </div>
                                    <div class="fw-bold text-dark small mb-2">{{ $namaPengerusi ?? 'Pengerusi Surau' }}</div>
                                    @if($pengerusiLulus)
                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Telah Disahkan</span>
                                        @if($penyataAktif->pengerusi_disahkan_at)
                                            <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $penyataAktif->pengerusi_disahkan_at->format('d/m/Y H:i') }}</div>
                                        @endif
                                    @elseif($statusPengerusi === 'MENUNGGU')
                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Pengerusi</span>
                                    @elseif($statusPengerusi === 'KUIRI')
                                        <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri Pengerusi</span>
                                    @else
                                        <span class="badge bg-secondary">Belum Dihantar</span>
                                    @endif
                                    @if(!empty($penyataAktif->catatan_pengerusi))
                                        <div class="text-muted fst-italic mt-2" style="font-size: 0.72rem;">"{{ \Illuminate\Support\Str::limit($penyataAktif->catatan_pengerusi, 75) }}"</div>
                                    @endif
                                </div>
                            </div>

                            {{-- 02: Pemeriksa 1 --}}
                            <div class="col-md-4">
                                <div class="p-3 rounded-3 h-100" style="{{ $p1Lulus ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : ($statusPemeriksa1 === 'KUIRI' ? 'background-color:#fef2f2; border:1px solid #fecaca;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;') }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-secondary" style="font-size: 0.68rem;">02 &bull; PEMERIKSA 1</span>
                                        <i class="fa-solid fa-arrow-right opacity-50 d-none d-md-inline text-secondary" style="font-size: 0.68rem;"></i>
                                    </div>
                                    <div class="fw-bold text-dark small mb-2">{{ $namaPemeriksa1 ?? 'Pemeriksa Kira-Kira 1' }}</div>
                                    @if($p1Lulus)
                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                                        @if($penyataAktif->pemeriksa_1_diperaku_at)
                                            <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $penyataAktif->pemeriksa_1_diperaku_at->format('d/m/Y H:i') }}</div>
                                        @endif
                                    @elseif($statusPemeriksa1 === 'KUIRI')
                                        <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="fa-solid fa-clock me-1"></i>Belum Diperakukan</span>
                                    @endif
                                    @if(!empty($penyataAktif->catatan_pemeriksa_1))
                                        <div class="{{ $statusPemeriksa1 === 'KUIRI' ? 'text-danger' : 'text-muted' }} fst-italic mt-2" style="font-size: 0.72rem;">"{{ \Illuminate\Support\Str::limit($penyataAktif->catatan_pemeriksa_1, 75) }}"</div>
                                    @endif
                                </div>
                            </div>

                            {{-- 03: Pemeriksa 2 --}}
                            <div class="col-md-4">
                                <div class="p-3 rounded-3 h-100" style="{{ $p2Lulus ? 'background-color:#f0fdf4; border:1px solid #bbf7d0;' : ($statusPemeriksa2 === 'KUIRI' ? 'background-color:#fef2f2; border:1px solid #fecaca;' : 'background-color:#f8fafc; border:1px solid #e2e8f0;') }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-secondary" style="font-size: 0.68rem;">03 &bull; PEMERIKSA 2</span>
                                        <i class="fa-solid {{ $p2Lulus ? 'fa-check text-success' : 'fa-clipboard-check text-muted opacity-50' }}" style="font-size: 0.68rem;"></i>
                                    </div>
                                    <div class="fw-bold text-dark small mb-2">{{ $namaPemeriksa2 ?? 'Pemeriksa Kira-Kira 2' }}</div>
                                    @if($p2Lulus)
                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                                        @if($penyataAktif->pemeriksa_2_diperaku_at)
                                            <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $penyataAktif->pemeriksa_2_diperaku_at->format('d/m/Y H:i') }}</div>
                                        @endif
                                    @elseif($statusPemeriksa2 === 'KUIRI')
                                        <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="fa-solid fa-clock me-1"></i>Belum Diperakukan</span>
                                    @endif
                                    @if(!empty($penyataAktif->catatan_pemeriksa_2))
                                        <div class="{{ $statusPemeriksa2 === 'KUIRI' ? 'text-danger' : 'text-muted' }} fst-italic mt-2" style="font-size: 0.72rem;">"{{ \Illuminate\Support\Str::limit($penyataAktif->catatan_pemeriksa_2, 75) }}"</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- C. FAIL PENYATA BANK RASMI --}}
                        @if($penyataBankList->isNotEmpty())
                            <div class="mb-4">
                                <div class="small fw-bold text-dark mb-2">
                                    Salinan Penyata Bank Rasmi Tahun {{ $tahunAudit }} ({{ $penyataBankList->count() }}/{{ $bilWajibBank }} Bulan Wajib Bank)
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($penyataBankList as $pb)
                                        @php
                                            $bakiBukuBankPb = (float) ($pb->baki_akhir_bank ?? $pb->baki_akhir_buku);
                                            $bezaPb = round(abs($bakiBukuBankPb - (float) $pb->baki_penyata_bank), 2);
                                        @endphp
                                        <a href="{{ \Illuminate\Support\Facades\Storage::url($pb->fail_penyata_bank_path) }}" target="_blank"
                                           class="badge bg-white text-dark border p-2 rounded-2 text-decoration-none d-inline-flex align-items-center gap-1">
                                            <i class="fa-solid fa-building-columns" style="color: #1e3a8a;"></i>
                                            <span>{{ \Carbon\Carbon::createFromFormat('Y-m', $pb->bulan_tahun)->locale('ms')->translatedFormat('M Y') }}</span>
                                            &bull; <span class="font-monospace">RM {{ number_format((float) $pb->baki_penyata_bank, 2) }}</span>
                                            @if($bezaPb < 0.01)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size: 0.65rem;">Seimbang</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1" style="font-size: 0.65rem;">Beza RM {{ number_format($bezaPb, 2) }}</span>
                                            @endif
                                            <i class="fa-solid fa-arrow-up-right-from-square ms-1 text-muted"></i>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- D. BAR TINDAKAN RUANG AUDIT --}}
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-top pt-3">
                            <div>
                                @if(!$pengerusiLulus)
                                    <span class="text-danger small fw-semibold">
                                        <i class="fa-solid fa-lock me-1"></i>Pengauditan hanya boleh diperakukan selepas Penyata Tahunan disahkan Pengerusi.
                                    </span>
                                @elseif($korumLengkap)
                                    <span class="text-success small fw-semibold">
                                        <i class="fa-solid fa-circle-check me-1"></i>Penyata lengkap diaudit oleh kedua-dua Pemeriksa Kira-Kira (2/2) untuk AGM Bil. 2.
                                    </span>
                                @else
                                    <span class="small fw-semibold" style="color: #1e3a8a;">
                                        <i class="fa-solid fa-circle-info me-1"></i>Penyata sedia untuk disemak dan diaudit secara teliti.
                                    </span>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}"
                                   class="btn btn-sm text-white fw-bold px-3 py-2 rounded-2 shadow-sm"
                                   style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); border: none;">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Buka Ruang Audit {{ $tahunAudit }}
                                </a>

                                @if($penyataAktif && $penyataAktif->sudahLengkapDiaudit())
                                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunAudit]) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold rounded-2 py-2">
                                        <i class="fa-solid fa-file-pdf me-1"></i> Penyata PDF
                                    </a>
                                @else
                                    <button type="button" class="btn btn-light border text-muted btn-sm fw-semibold rounded-2 py-2" disabled
                                            title="PDF Rasmi hanya dibuka selepas pengesahan Pengerusi serta perakuan Pemeriksa 1 &amp; 2 selesai">
                                        <i class="fa-solid fa-lock me-1"></i> PDF Terkunci
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="pemeriksa-corp-card p-4 p-md-5 text-center">
                    <div class="pemeriksa-kpi-icon mx-auto mb-3" style="width: 56px; height: 56px; background-color: #f8fafc; color: #64748b; border: 1px solid #e2e8f0;">
                        <i class="fa-solid fa-hourglass-half fa-lg"></i>
                    </div>
                    <h6 class="fw-bold text-dark">Penyata Kewangan Tahunan {{ $tahunAudit }} Belum Dihantar Bendahari</h6>
                    <p class="small text-muted mb-4 mx-auto" style="max-width: 520px;">
                        Bendahari masih dalam proses penutupan bulanan ({{ $jumlahBulanDisahkan }}/{{ $bilAktif }} bulan aktif telah disahkan Pengerusi).
                        @if($bilVarians > 0)
                            <span class="text-danger fw-semibold">Terdapat {{ $bilVarians }} bulan bervarians bank yang perlu diselaraskan sebelum penghantaran tahunan.</span>
                        @endif
                    </p>
                    <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-2 rounded-2">
                        <i class="fa-solid fa-eye me-1"></i> Tinjau Lejar Semasa {{ $tahunAudit }} (Baca Sahaja)
                    </a>
                </div>
            @endif
        </div>

        {{-- KOLUM KANAN (4/12 STICKY): TAB TINDAKAN & PAUTAN + RINGKASAN + 3 LANGKAH AUDIT --}}
        <div class="col-xl-4 col-lg-4">
            <div class="position-sticky d-flex flex-column gap-4" style="top: 1.25rem;">

                {{-- WIDGET 1: TAB TINDAKAN SEGERA & PAUTAN PANTAS PEMERIKSA --}}
                <div class="pemeriksa-corp-card overflow-hidden" id="widgetTindakanPautanPemeriksa" style="scroll-margin-top: 84px;">
                    <div class="p-2 bg-light border-bottom">
                        <ul class="nav nav-pills nav-fill gap-1 pemeriksa-side-tabs" id="pemeriksaSidePanelTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabTindakanPemeriksaAktif ? 'active' : '' }}"
                                        id="tab-pemeriksa-tindakan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-pemeriksa-tindakan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-pemeriksa-tindakan"
                                        aria-selected="{{ $tabTindakanPemeriksaAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bell me-1"></i> Tindakan Segera
                                    <span class="badge rounded-pill ms-1 font-monospace {{ $jumlahTindakanPemeriksa > 0 ? 'bg-danger text-white' : 'bg-secondary bg-opacity-25 text-dark' }}" style="font-size: 0.68rem;">
                                        {{ $jumlahTindakanPemeriksa }}
                                    </span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ !$tabTindakanPemeriksaAktif ? 'active' : '' }}"
                                        id="tab-pemeriksa-pautan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-pemeriksa-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-pemeriksa-pautan"
                                        aria-selected="{{ !$tabTindakanPemeriksaAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bolt me-1"></i> Pautan Pantas
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="pemeriksaSidePanelTabContent">
                        {{-- TAB 1: TINDAKAN SEGERA --}}
                        <div class="tab-pane fade {{ $tabTindakanPemeriksaAktif ? 'show active' : '' }}" id="pane-pemeriksa-tindakan" role="tabpanel" aria-labelledby="tab-pemeriksa-tindakan">
                            @if($jumlahTindakanPemeriksa > 0 && isset($tindakanPentingPemeriksa) && $tindakanPentingPemeriksa->isNotEmpty())
                                <div class="list-group list-group-flush pemeriksa-side-scroll">
                                    @foreach($tindakanPentingPemeriksa as $tindakan)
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
                                           class="list-group-item list-group-item-action pemeriksa-quick-link px-3 py-2.5 text-decoration-none"
                                           style="border-left: 4px solid {{ $accentCol }} !important;">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <span class="badge fw-bold" style="font-size: 0.64rem; {{ $pillStyle }}">
                                                    {{ $tindakan['badge'] ?? $tindakan['kategori'] }}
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
                                    <div class="fw-bold text-success small">Tiada Tindakan Audit Tertunggak</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">Tiada penyata tahunan menunggu perakuan anda atau isu risiko audit pada masa ini.</div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: PAUTAN PANTAS PEMERIKSA --}}
                        <div class="tab-pane fade {{ !$tabTindakanPemeriksaAktif ? 'show active' : '' }}" id="pane-pemeriksa-pautan" role="tabpanel" aria-labelledby="tab-pemeriksa-pautan">
                            <div class="list-group list-group-flush">
                                <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}"
                                   class="list-group-item list-group-item-action pemeriksa-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pemeriksa-step-num" style="background-color: #f0fdfa; color: #0f766e;">01</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Ruang Audit {{ $tahunAudit }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Semak lejar, resit &amp; rekod perakuan</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="{{ $korumLengkap ? 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background-color:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                                        {{ $kiraanAudit }}/2
                                    </span>
                                </a>

                                @if($penyataAktif && $penyataAktif->sudahLengkapDiaudit())
                                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunAudit]) }}" target="_blank"
                                       class="list-group-item list-group-item-action pemeriksa-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="pemeriksa-step-num" style="background-color: #f0fdf4; color: #15803d;">02</span>
                                            <div>
                                                <div class="fw-bold text-dark" style="font-size: 0.84rem;">Cetak Penyata PDF Diaudit</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Penyata rasmi lengkap audit 2/2</div>
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-file-pdf text-danger" style="font-size: 0.85rem;"></i>
                                    </a>
                                @else
                                    <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}"
                                       class="list-group-item list-group-item-action pemeriksa-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="pemeriksa-step-num" style="background-color: #f8fafc; color: #64748b;">02</span>
                                            <div>
                                                <div class="fw-bold text-dark" style="font-size: 0.84rem;">Penyata PDF Rasmi</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Dibuka selepas audit 2/2 selesai</div>
                                            </div>
                                        </div>
                                        <span class="badge bg-light text-muted border" style="font-size: 0.65rem;"><i class="fa-solid fa-lock"></i></span>
                                    </a>
                                @endif

                                <a href="{{ route('laporan.index') }}"
                                   class="list-group-item list-group-item-action pemeriksa-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pemeriksa-step-num" style="background-color: #eff6ff; color: #1e3a8a;">03</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pusat Laporan Kewangan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Cetak PDF &amp; eksport Excel aliran tunai</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>

                                <a href="{{ route('pemeriksa.audit_v2.index') }}"
                                   class="list-group-item list-group-item-action pemeriksa-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pemeriksa-step-num" style="background-color: #f0f9ff; color: #0284c7;">04</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Rekod Audit Terkini</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Terus ke penyata tahunan aktif</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- WIDGET 2: RINGKASAN KEWANGAN TAHUN AUDIT --}}
                <div class="pemeriksa-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">Ringkasan Kewangan {{ $tahunAudit }}</div>
                        <span class="badge rounded-pill font-monospace fw-semibold px-2 py-1" style="background-color: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1; font-size: 0.68rem;">
                            Diaudit
                        </span>
                    </div>
                    <div class="p-4">
                        <div class="p-3 bg-light rounded-3 border small mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Jumlah Masuk:</span>
                                <span class="text-success fw-semibold font-monospace">+ RM {{ number_format($totalPendapatan, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Jumlah Keluar:</span>
                                <span class="text-danger fw-semibold font-monospace">- RM {{ number_format($totalPerbelanjaan, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between pt-2 border-top">
                                <span class="fw-bold text-dark">Baki Buku Tunai:</span>
                                <span class="fw-bold font-monospace" style="color: #1e3a8a;">RM {{ number_format($bakiSemasa, 2) }}</span>
                            </div>
                        </div>
                        <a href="{{ route('pemeriksa.audit_v2.show', $tahunAudit) }}" class="btn btn-sm btn-outline-primary w-100 fw-semibold rounded-2 py-2">
                            <i class="fa-solid fa-folder-open me-1"></i> Semak Lejar &amp; Bukti Audit
                        </a>
                    </div>
                </div>

                {{-- WIDGET 2: 3 LANGKAH PENGAUDITAN BEBAS --}}
                <div class="pemeriksa-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between gap-2" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="fw-bold text-dark" style="font-size: 0.86rem;">
                            <i class="fa-solid fa-list-ol me-2" style="color: #0f766e;"></i>3 Langkah Audit Bebas
                        </div>
                        <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.65rem;">
                            Statut JAWI
                        </span>
                    </div>
                    <div class="list-group list-group-flush small">
                        <div class="list-group-item px-4 py-3 d-flex align-items-start gap-3">
                            <span class="pemeriksa-step-num" style="background-color: #eff6ff; color: #1e3a8a;">01</span>
                            <div>
                                <div class="fw-bold text-dark">Semak Lejar &amp; Resit</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Pastikan setiap transaksi disokong resit atau invois yang sah.</div>
                            </div>
                        </div>
                        <div class="list-group-item px-4 py-3 d-flex align-items-start gap-3">
                            <span class="pemeriksa-step-num" style="background-color: #f0fdfa; color: #0f766e;">02</span>
                            <div>
                                <div class="fw-bold text-dark">Padankan Penyata Bank</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Sahkan Baki Buku Bank sepadan dengan Penyata Bank bulanan.</div>
                            </div>
                        </div>
                        <div class="list-group-item px-4 py-3 d-flex align-items-start gap-3">
                            <span class="pemeriksa-step-num" style="background-color: #f0f9ff; color: #0284c7;">03</span>
                            <div>
                                <div class="fw-bold text-dark">Berikan Perakuan / Kuiri</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Rekod perakuan rasmi audit untuk dibentangkan di AGM Bil. 2.</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnHero = document.getElementById('btnHeroTindakanPemeriksa');
    const tabBtn = document.getElementById('tab-pemeriksa-tindakan');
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
