@extends('layouts.app')

@push('styles')
<style>
    .pengerusi-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .pengerusi-corp-card.is-clickable:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
    }

    .pengerusi-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .pengerusi-step-num {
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

    .pengerusi-quick-link {
        transition: background-color 0.15s ease;
    }

    .pengerusi-quick-link:hover {
        background-color: #f8fafc;
    }

    .pengerusi-side-tabs .nav-link {
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 0.55rem;
        padding: 0.5rem 0.65rem;
        transition: all 0.15s ease;
    }

    .pengerusi-side-tabs .nav-link:hover:not(.active) {
        background-color: #e2e8f0;
        color: #1e293b;
    }

    .pengerusi-side-tabs .nav-link.active {
        background-color: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .pengerusi-side-scroll {
        max-height: 360px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .pengerusi-side-scroll::-webkit-scrollbar {
        width: 5px;
    }

    .pengerusi-side-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 999px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

    @include('surau._pemilih')

    @php
        $jumlahTindakanPengerusi = isset($tindakanPentingPengerusi) ? $tindakanPentingPengerusi->count() : (int) $totalTindakanMenunggu;
        $tabTindakanPengerusiAktif = $jumlahTindakanPengerusi > 0;
    @endphp

    {{-- ── 1. HERO WELCOME CARD PENGERUSI ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-user-tie me-1"></i> DASHBOARD PENGERUSI SURAU
                </span>
                <span class="badge bg-white text-success fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-circle-check me-1"></i> SURAU BERDAFTAR
                </span>
                @if($jumlahTindakanPengerusi > 0)
                    <a href="#widgetTindakanPautanPengerusi"
                       id="btnHeroTindakanPengerusi"
                       class="badge bg-danger text-white fw-bold text-decoration-none shadow-sm"
                       style="font-size: 0.72rem; cursor: pointer;"
                       title="Klik untuk lihat senarai tindakan segera">
                        <i class="fa-solid fa-bell me-1"></i> {{ $jumlahTindakanPengerusi }} TINDAKAN SEGERA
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
                &nbsp;&bull;&nbsp; Tahun Kewangan: <strong class="text-white">{{ $tahunV2 }}</strong>
                &nbsp;&bull;&nbsp; Baki Bersih Buku:
                <strong class="text-white font-monospace">RM {{ number_format($bakiSemasaV2, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN PANTAS PENGERUSI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="small fw-semibold text-muted">
            <i class="fa-solid fa-bolt text-primary me-1.5"></i> Tindakan Pantas Pengerusi
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-calendar-check me-1"></i> Pengesahan Bulanan
                @if($v2AliranMenungguCount > 0)
                    <span class="badge bg-danger ms-1">{{ $v2AliranMenungguCount }}</span>
                @endif
            </a>
            <a href="{{ route('pengerusi.penyata_v2.show', $tahunV2) }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-file-signature me-1"></i> Penyata Tahunan
                @if($v2PenyataMenunggu)
                    <span class="badge bg-danger text-white ms-1">Perlu Sah</span>
                @endif
            </a>
            @if($penyataTahunanV2 && $penyataTahunanV2->sudahLengkapDiaudit())
                <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunV2]) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1"></i> PDF Diaudit
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2. BAR 4 KAD KPI FULL-WIDTH (SENTIASA KELIHATAN DI ATAS) ── --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pengerusi.pengesahan.index') }}" class="text-decoration-none d-block h-100">
                <div class="pengerusi-corp-card is-clickable p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <span class="pengerusi-kpi-icon" style="background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                            <i class="fa-solid fa-clock"></i>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-muted opacity-50" style="font-size: 0.72rem;"></i>
                    </div>
                    <div class="text-muted small fw-semibold">Menunggu Pengesahan</div>
                    <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">{{ $totalTindakanMenunggu }}</h4>
                    <div class="text-muted" style="font-size: 0.74rem;">{{ $v2AliranMenungguCount }} bulanan &bull; {{ $v2PenyataMenunggu ? '1 Penyata AGM' : '0 Penyata AGM' }}</div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pengerusi-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="pengerusi-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-scale-balanced"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; font-size: 0.68rem;">
                        Baki Bersih
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Baki Bersih Buku ({{ $tahunV2 }})</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 {{ $bakiSemasaV2 >= 0 ? 'text-dark' : 'text-danger' }}">
                    RM {{ number_format($bakiSemasaV2, 2) }}
                </h4>
                <div class="text-muted" style="font-size: 0.74rem;">Termasuk baki 1 Jan (RM {{ number_format($bakiAwalV2, 2) }})</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pengerusi-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="pengerusi-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                        <i class="fa-solid fa-arrow-down-left"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.68rem;">
                        Masuk
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Jumlah Penerimaan ({{ $tahunV2 }})</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">RM {{ number_format($totalPendapatanV2, 2) }}</h4>
                <div class="text-muted" style="font-size: 0.74rem;">Kutipan tabung, infaq &amp; sumbangan</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pengerusi-corp-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <span class="pengerusi-kpi-icon" style="background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca;">
                        <i class="fa-solid fa-arrow-up-right"></i>
                    </span>
                    <span class="badge rounded-pill fw-semibold" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 0.68rem;">
                        Keluar
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Jumlah Perbelanjaan ({{ $tahunV2 }})</div>
                <h4 class="fw-bold font-monospace mb-1 mt-1 text-dark">RM {{ number_format($totalPerbelanjaanV2, 2) }}</h4>
                <div class="text-muted" style="font-size: 0.74rem;">Utiliti, bayaran imam &amp; aktiviti</div>
            </div>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR 2 KOLUM SEIMBANG (8 + 4) ── --}}
    <div class="row g-4 align-items-start">

        {{-- KOLUM KIRI (8/12): MATRIKS 12 BULAN + TRANSAKSI TERKINI --}}
        <div class="col-xl-8 col-lg-8">

            {{-- A. MATRIKS STATUS PENGESAHAN 12 BULAN --}}
            <div class="pengerusi-corp-card overflow-hidden mb-4">
                <div class="bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1px solid #f1f5f9;">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-calendar-days me-2" style="color: #1e3a8a;"></i>Status Pengesahan Penutupan Bulanan ({{ $tahunV2 }})
                        </h6>
                        <small class="text-muted">Pantau penutupan lejar tunai &amp; penyata bank setiap bulan sebelum audit AGM Bil. 2.</small>
                    </div>
                    <span class="badge rounded-pill fw-semibold px-3 py-1" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.72rem;">
                        {{ $v2AliranDisahkanCount }}/12 Disahkan ({{ $peratusAgmV2 }}%)
                    </span>
                </div>
                <div class="p-3 p-md-4">
                    <div class="row g-2 text-center">
                        @foreach($bulanMatriksV2 as $bMatriks)
                            @php
                                $st = $bMatriks['status'];
                                $boxStyle = 'background-color:#f8fafc; border:1px solid #e2e8f0; color:#64748b;';
                                $iconClass = 'fa-regular fa-circle text-muted';
                                $labelStatus = 'Belum Dihantar';

                                if ($st === 'DISAHKAN') {
                                    $boxStyle = 'background-color:#f0fdf4; border:1px solid #bbf7d0; color:#15803d;';
                                    $iconClass = 'fa-solid fa-circle-check text-success';
                                    $labelStatus = 'Disahkan';
                                } elseif ($st === 'MENUNGGU') {
                                    $boxStyle = 'background-color:#fffbeb; border:1px solid #fde68a; color:#92400e;';
                                    $iconClass = 'fa-solid fa-clock text-warning';
                                    $labelStatus = 'Menunggu';
                                } elseif ($st === 'KUIRI') {
                                    $boxStyle = 'background-color:#fef2f2; border:1px solid #fecaca; color:#b91c1c;';
                                    $iconClass = 'fa-solid fa-circle-exclamation text-danger';
                                    $labelStatus = 'Ada Kuiri';
                                }
                            @endphp
                            <div class="col-6 col-sm-4 col-md-3 col-xl-2">
                                <div class="p-2 rounded-3 h-100 d-flex flex-column justify-content-between" style="{{ $boxStyle }}">
                                    <div>
                                        <div class="fw-bold small text-dark">{{ $bMatriks['nama'] }}</div>
                                        <div class="my-1"><i class="{{ $iconClass }}"></i></div>
                                    </div>
                                    <div style="font-size: 0.7rem;" class="fw-semibold">{{ $labelStatus }}</div>
                                    @if($st === 'MENUNGGU')
                                        <a href="{{ route('pengerusi.aliran_v2.show', $bMatriks['kod']) }}"
                                           class="btn btn-sm mt-2 fw-bold text-white rounded-2 py-0 px-2"
                                           style="background-color: #1e3a8a; border: none; font-size: 0.68rem;">
                                            Semak
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- B. TRANSAKSI TERKINI LEJAR KEWANGAN V2 --}}
            <div class="pengerusi-corp-card overflow-hidden">
                <div class="bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom: 1px solid #f1f5f9;">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-clock-rotate-left me-2" style="color: #1e3a8a;"></i>Transaksi Terkini Lejar Buku Tunai V2
                        </h6>
                        <small class="text-muted">Pantau transaksi perbelanjaan dan pendapatan terkini yang direkodkan Bendahari.</small>
                    </div>
                    <a href="{{ route('surau.kewangan_v2.index') }}" class="btn btn-sm btn-outline-primary fw-semibold rounded-2 px-3">
                        <i class="fa-solid fa-book-bookmark me-1"></i> Lejar Penuh
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4 py-2">Tarikh</th>
                                <th class="py-2">Jenis</th>
                                <th class="py-2">Kategori &amp; Keterangan</th>
                                <th class="py-2">No. Resit</th>
                                <th class="py-2">Kaedah</th>
                                <th class="text-end pe-4 py-2">Jumlah (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transaksiTerkiniV2 as $t)
                                <tr>
                                    <td class="ps-4 fw-semibold text-secondary small font-monospace">
                                        {{ $t->tarikh ? $t->tarikh->format('d/m/Y') : '-' }}
                                    </td>
                                    <td>
                                        @if($t->jenis === 'PENDAPATAN')
                                            <span class="badge rounded-pill px-2 py-1" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                                                <i class="fa-solid fa-arrow-down-left me-1"></i>Pendapatan
                                            </span>
                                        @else
                                            <span class="badge rounded-pill px-2 py-1" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                                                <i class="fa-solid fa-arrow-up-right me-1"></i>Perbelanjaan
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark small">{{ $t->kategori }}</div>
                                        <div class="text-muted" style="font-size: 0.76rem;">{{ $t->keterangan ?: '-' }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.72rem;">
                                            {{ $t->no_resit_baucar ?: '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">
                                            {{ $t->kaedah_bayaran ?: 'Tunai' }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-4 font-monospace fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                        {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted small">
                                        <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                                        Tiada transaksi lejar V2 direkodkan lagi bagi sesi ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- KOLUM KANAN (4/12 STICKY): TAB TINDAKAN & PAUTAN + PENYATA + PANDUAN --}}
        <div class="col-xl-4 col-lg-4">
            <div class="position-sticky d-flex flex-column gap-4" style="top: 1.25rem;">

                {{-- WIDGET 1: TAB TINDAKAN SEGERA & PAUTAN PANTAS PENGERUSI --}}
                <div class="pengerusi-corp-card overflow-hidden" id="widgetTindakanPautanPengerusi" style="scroll-margin-top: 84px;">
                    <div class="p-2 bg-light border-bottom">
                        <ul class="nav nav-pills nav-fill gap-1 pengerusi-side-tabs" id="pengerusiSidePanelTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabTindakanPengerusiAktif ? 'active' : '' }}"
                                        id="tab-pengerusi-tindakan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-pengerusi-tindakan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-pengerusi-tindakan"
                                        aria-selected="{{ $tabTindakanPengerusiAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bell me-1"></i> Tindakan Segera
                                    <span class="badge rounded-pill ms-1 font-monospace {{ $jumlahTindakanPengerusi > 0 ? 'bg-danger text-white' : 'bg-secondary bg-opacity-25 text-dark' }}" style="font-size: 0.68rem;">
                                        {{ $jumlahTindakanPengerusi }}
                                    </span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ !$tabTindakanPengerusiAktif ? 'active' : '' }}"
                                        id="tab-pengerusi-pautan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-pengerusi-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="pane-pengerusi-pautan"
                                        aria-selected="{{ !$tabTindakanPengerusiAktif ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-bolt me-1"></i> Pautan Pantas
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="pengerusiSidePanelTabContent">
                        {{-- TAB 1: TINDAKAN SEGERA --}}
                        <div class="tab-pane fade {{ $tabTindakanPengerusiAktif ? 'show active' : '' }}" id="pane-pengerusi-tindakan" role="tabpanel" aria-labelledby="tab-pengerusi-tindakan">
                            @if($jumlahTindakanPengerusi > 0 && isset($tindakanPentingPengerusi) && $tindakanPentingPengerusi->isNotEmpty())
                                <div class="list-group list-group-flush pengerusi-side-scroll">
                                    @foreach($tindakanPentingPengerusi as $tindakan)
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
                                           class="list-group-item list-group-item-action pengerusi-quick-link px-3 py-2.5 text-decoration-none"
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
                                    <div class="fw-bold text-success small">Tiada Pengesahan Tertunggak</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">Semua laporan aliran bulanan dan penyata tahunan yang dihantar telah disemak.</div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: PAUTAN PANTAS PENGERUSI --}}
                        <div class="tab-pane fade {{ !$tabTindakanPengerusiAktif ? 'show active' : '' }}" id="pane-pengerusi-pautan" role="tabpanel" aria-labelledby="tab-pengerusi-pautan">
                            <div class="list-group list-group-flush">
                                <a href="{{ route('pengerusi.pengesahan.index') }}"
                                   class="list-group-item list-group-item-action pengerusi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pengerusi-step-num" style="background-color: #fffbeb; color: #b45309;">01</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pengesahan Bulanan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Semak penutupan lejar &amp; penyata bank</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill font-monospace fw-bold px-2 py-1" style="{{ $v2AliranMenungguCount > 0 ? 'background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca;' : 'background-color:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' }}">
                                        {{ $v2AliranMenungguCount }}
                                    </span>
                                </a>

                                <a href="{{ route('pengerusi.penyata_v2.show', $tahunV2) }}"
                                   class="list-group-item list-group-item-action pengerusi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pengerusi-step-num" style="background-color: #eff6ff; color: #1e3a8a;">02</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Penyata Tahunan {{ $tahunV2 }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Perakuan penyata untuk audit AGM Bil. 2</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>

                                <a href="{{ route('surau.kewangan_v2.index') }}"
                                   class="list-group-item list-group-item-action pengerusi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pengerusi-step-num" style="background-color: #f0fdfa; color: #0f766e;">03</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Lejar Buku Tunai V2</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Pantau rekod transaksi kewangan surau</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>

                                <a href="{{ route('laporan.index') }}"
                                   class="list-group-item list-group-item-action pengerusi-quick-link px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="pengerusi-step-num" style="background-color: #f0f9ff; color: #0284c7;">04</span>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem;">Pusat Laporan Kewangan</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Cetak PDF &amp; eksport Excel aliran tunai</div>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- WIDGET 2: PENYATA KEWANGAN TAHUNAN AGM BIL. 2 --}}
                <div class="pengerusi-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4 d-flex align-items-center justify-content-between gap-2" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">Penyata Tahunan {{ $tahunV2 }}</div>
                        @if($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'DISAHKAN')
                            <span class="badge rounded-pill px-2 py-1" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.68rem;">Disahkan</span>
                        @elseif($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'MENUNGGU')
                            <span class="badge rounded-pill px-2 py-1" style="background-color: #fffbeb; color: #92400e; border: 1px solid #fde68a; font-size: 0.68rem;">Menunggu</span>
                        @elseif($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'KUIRI')
                            <span class="badge rounded-pill px-2 py-1" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 0.68rem;">Kuiri</span>
                        @else
                            <span class="badge rounded-pill px-2 py-1 bg-light text-secondary border" style="font-size: 0.68rem;">Belum Dihantar</span>
                        @endif
                    </div>
                    <div class="p-4">
                        <div class="p-3 bg-light rounded-3 border small mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Baki 1 Jan:</span>
                                <span class="fw-semibold font-monospace">RM {{ number_format($penyataTahunanV2?->baki_awal_1jan ?? $bakiAwalV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Penerimaan:</span>
                                <span class="text-success fw-semibold font-monospace">+ RM {{ number_format($penyataTahunanV2?->total_pendapatan ?? $totalPendapatanV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Perbelanjaan:</span>
                                <span class="text-danger fw-semibold font-monospace">- RM {{ number_format($penyataTahunanV2?->total_perbelanjaan ?? $totalPerbelanjaanV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between pt-2 border-top">
                                <span class="fw-bold text-dark">Baki Akhir:</span>
                                <span class="fw-bold font-monospace" style="color: #1e3a8a;">RM {{ number_format($penyataTahunanV2?->baki_akhir_31dis ?? $bakiSemasaV2, 2) }}</span>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="{{ route('pengerusi.penyata_v2.show', $tahunV2) }}"
                               class="btn btn-sm fw-bold py-2 rounded-2 {{ $v2PenyataMenunggu ? 'text-white shadow-sm' : 'btn-outline-primary' }}"
                               @if($v2PenyataMenunggu) style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); border: none;" @endif>
                                <i class="fa-solid fa-file-signature me-1"></i>
                                @if($v2PenyataMenunggu)
                                    Semak &amp; Sahkan Penyata Tahunan
                                @elseif($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'DISAHKAN')
                                    Papar Semakan Penyata (Disahkan)
                                @else
                                    Buka Pengesahan Penyata AGM
                                @endif
                            </a>
                            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}"
                               class="btn btn-light border btn-sm text-secondary fw-semibold rounded-2">
                                <i class="fa-solid fa-table-list me-1"></i> Paparan Lejar Tahunan
                            </a>
                        </div>
                    </div>
                </div>

                {{-- WIDGET 3: PANDUAN GOVERNANS RINGKAS (01 - 03) --}}
                <div class="pengerusi-corp-card overflow-hidden">
                    <div class="bg-white py-3 px-4" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="fw-bold text-dark" style="font-size: 0.86rem;">
                            <i class="fa-solid fa-book-bookmark me-2" style="color: #1e3a8a;"></i>Panduan Governans Pengerusi
                        </div>
                    </div>
                    <div class="list-group list-group-flush small">
                        <div class="list-group-item px-4 py-3 d-flex align-items-start gap-3">
                            <span class="pengerusi-step-num" style="background-color: #eff6ff; color: #1e3a8a;">01</span>
                            <div>
                                <div class="fw-bold text-dark">Semakan Lejar &amp; Bank</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Pastikan lejar bulanan sepadan dengan Penyata Bank rasmi sebelum disahkan.</div>
                            </div>
                        </div>
                        <div class="list-group-item px-4 py-3 d-flex align-items-start gap-3">
                            <span class="pengerusi-step-num" style="background-color: #f0fdfa; color: #0f766e;">02</span>
                            <div>
                                <div class="fw-bold text-dark">Perakuan Penyata Tahunan</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Sahkan penyata tahunan selepas 12 bulan ditutup untuk proses audit.</div>
                            </div>
                        </div>
                        <div class="list-group-item px-4 py-3 d-flex align-items-start gap-3">
                            <span class="pengerusi-step-num" style="background-color: #f0f9ff; color: #0284c7;">03</span>
                            <div>
                                <div class="fw-bold text-dark">Dwi-Audit AGM Bil. 2</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Diaudit bebas oleh 2 Pemeriksa Kira-Kira sebelum dibentang di AGM.</div>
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
    const btnHero = document.getElementById('btnHeroTindakanPengerusi');
    const tabBtn = document.getElementById('tab-pengerusi-tindakan');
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
