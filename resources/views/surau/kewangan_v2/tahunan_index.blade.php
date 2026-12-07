@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- ── 1. HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 54px; height: 54px; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.28);">
                    <i class="fa-solid fa-file-invoice-dollar fa-xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-wallet me-1"></i> MODUL KEWANGAN SURAU &bull; TADBIR URUS TAHUNAN
                        </span>
                        <span class="badge bg-white text-primary fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-building-columns me-1"></i> {{ $surau->nama_bank ?: 'Akaun Bank Surau' }}
                        </span>
                    </div>
                    <h4 class="fw-bold mb-0 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50 mt-0.5">
                        <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi' }}</strong>
                        @if($surau->no_akaun_bank)
                            &bull; No. Akaun: <strong class="text-white font-monospace">{{ $surau->no_akaun_bank }}</strong>
                        @endif
                        @if($surau->tarikh_pembukaan_akaun)
                            &bull; Dibuka: <strong class="text-white">{{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}</strong>
                        @endif
                        &bull; Papan Semakan Penyata &amp; Laporan Kewangan Mengikut Tahun Kewangan (Terkini di Atas)
                    </div>
                </div>
            </div>

            <!-- <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
                <a href="{{ route('surau.kewangan_v2.index', ['view' => 'bulanan']) }}" class="btn btn-warning btn-sm fw-bold text-dark shadow-sm">
                    <i class="fa-solid fa-book-open me-1"></i> Buku Lejar Semasa
                </a>
            </div> -->
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 2. KAD RINGKASAN EKSEKUTIF KORPORAT (KPI METRICS) ── --}}
    @php
        $tahunSemasaData = $dataTahunan->firstWhere('tahun', $tahunSemasa) ?? $dataTahunan->first();
        $totalSemuaTahun = $dataTahunan->count();
        $tahunLengkapAudit = $dataTahunan->where('status_audit', 'LENGKAP_AUDIT')->count();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Tahun Semasa</span>
                        <span class="badge bg-primary bg-opacity-10 text-primary fw-bold">{{ $tahunSemasa }}</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-0 font-monospace">RM {{ number_format($tahunSemasaData['baki_buku_akhir'] ?? 0, 2) }}</h5>
                    <small class="text-muted" style="font-size: 11px;">Baki Akhir Buku Tunai</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-success small fw-semibold text-uppercase" style="font-size: 11px;">Hasil {{ $tahunSemasa }}</span>
                        <i class="fa-solid fa-arrow-trend-up text-success"></i>
                    </div>
                    <h5 class="fw-bold text-success mb-0 font-monospace">+ RM {{ number_format($tahunSemasaData['total_pendapatan'] ?? 0, 2) }}</h5>
                    <small class="text-muted" style="font-size: 11px;">Jumlah Pendapatan</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-danger small fw-semibold text-uppercase" style="font-size: 11px;">Belanja {{ $tahunSemasa }}</span>
                        <i class="fa-solid fa-arrow-trend-down text-danger"></i>
                    </div>
                    <h5 class="fw-bold text-danger mb-0 font-monospace">- RM {{ number_format($tahunSemasaData['total_perbelanjaan'] ?? 0, 2) }}</h5>
                    <small class="text-muted" style="font-size: 11px;">Jumlah Perbelanjaan</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-info small fw-semibold text-uppercase" style="font-size: 11px;">Status Pengauditan</span>
                        <i class="fa-solid fa-clipboard-check text-info"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-0">{{ $tahunLengkapAudit }} / {{ $totalSemuaTahun }} Tahun</h5>
                    <small class="text-muted" style="font-size: 11px;">Selesai Pengauditan AGM</small>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 3. JADUAL SENARAI TAHUN KEWANGAN (KORPORAT & TERATUR) ── --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-table-list"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Senarai Tahun Kewangan</h6>
                    <small class="text-muted">Pilih <strong>Form</strong> untuk semakan interaktif (4 Tab &amp; Lampiran) atau <strong>Report (PDF)</strong> untuk dokumen cetakan rasmi.</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border px-3 py-1.5 fw-semibold small">
                    <i class="fa-solid fa-sort-down me-1 text-primary"></i> Susunan: Tahun Terkini di Atas
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light">
                    <tr class="text-secondary small text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                        <th class="ps-4 py-3" style="width: 180px;">Tahun Kewangan</th>
                        <th class="py-3" style="width: 140px;">Baki Awal (1 Jan)</th>
                        <th class="py-3 text-end" style="width: 150px;">Pendapatan (A)</th>
                        <th class="py-3 text-end" style="width: 150px;">Perbelanjaan (B)</th>
                        <th class="py-3 text-end" style="width: 160px;">Baki Akhir (31 Dis)</th>
                        <th class="py-3 text-center" style="width: 170px;">Status Tatakelola</th>
                        <th class="pe-4 py-3 text-center" style="width: 220px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($dataTahunan as $d)
                        @php
                            $isSemasa = ($d['tahun'] === $tahunSemasa);
                        @endphp
                        <tr class="{{ $isSemasa ? 'bg-primary bg-opacity-5' : '' }}">
                            {{-- Kolum 1: Tahun & Badge --}}
                            <td class="ps-4 py-3.5">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-3 {{ $isSemasa ? 'bg-primary text-white' : 'bg-light text-dark border' }} d-flex align-items-center justify-content-center fw-bold shadow-xs flex-shrink-0" style="width: 44px; height: 44px; font-size: 14px;">
                                        {{ $d['tahun'] }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark d-flex align-items-center gap-1.5 flex-wrap">
                                            <span>Tahun {{ $d['tahun'] }}</span>
                                            @if($isSemasa)
                                                <span class="badge bg-primary text-white" style="font-size: 0.62rem; letter-spacing: 0.02em;">Semasa</span>
                                            @endif
                                            @if(!empty($d['sesi_label']))
                                                <span class="badge {{ $d['is_sesi_semasa'] ? 'bg-info bg-opacity-10 text-info border border-info-subtle' : 'bg-secondary bg-opacity-10 text-secondary border border-secondary-subtle' }}" style="font-size: 0.68rem;" title="Sesi Jawatankuasa AGM yang mentadbir kewangan tahun ini">
                                                    <i class="fa-solid fa-users me-1"></i>{{ $d['sesi_label'] }}
                                                </span>
                                            @endif
                                        </div>
                                        @php $bilBulanAktif = $d['jumlah_bulan_aktif'] ?? 12; @endphp
                                        <div class="text-muted small d-flex align-items-center gap-1 flex-wrap" style="font-size: 11px;">
                                            <span><i class="fa-solid fa-receipt me-1 text-secondary"></i>{{ $d['bilangan_transaksi'] }} transaksi &bull; {{ $d['bulan_disahkan'] }}/{{ $bilBulanAktif }} bln</span>
                                            @if(!empty($d['adakah_tahun_agm2']))
                                                &bull; <span class="badge bg-warning bg-opacity-15 text-warning-emphasis border border-warning-subtle" style="font-size: 10px;">
                                                    <i class="fa-solid fa-award me-1"></i>Pelaporan AGM Bil. 2
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Kolum 2: Baki Pembukaan --}}
                            <td class="py-3 font-monospace">
                                <div class="fw-semibold text-dark">RM {{ number_format($d['baki_awal'], 2) }}</div>
                                <div class="text-muted small" style="font-size: 11px;">Baki Awal</div>
                            </td>

                            {{-- Kolum 3: Pendapatan --}}
                            <td class="py-3 text-end font-monospace">
                                <div class="fw-bold text-success">+ RM {{ number_format($d['total_pendapatan'], 2) }}</div>
                            </td>

                            {{-- Kolum 4: Perbelanjaan --}}
                            <td class="py-3 text-end font-monospace">
                                <div class="fw-bold text-danger">- RM {{ number_format($d['total_perbelanjaan'], 2) }}</div>
                            </td>

                            {{-- Kolum 5: Baki Akhir & Lebihan --}}
                            <td class="py-3 text-end font-monospace">
                                <div class="fw-bold {{ $d['baki_buku_akhir'] >= 0 ? 'text-primary' : 'text-danger' }}" style="font-size: 14px;">
                                    RM {{ number_format($d['baki_buku_akhir'], 2) }}
                                </div>
                                <div class="small {{ $d['lebihan_kurangan'] >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 11px;">
                                    Lebihan: {{ $d['lebihan_kurangan'] >= 0 ? '+' : '' }}{{ number_format($d['lebihan_kurangan'], 2) }}
                                </div>
                            </td>

                            {{-- Kolum 6: Status Audit / Tatakelola --}}
                            <td class="py-3 text-center">
                                @if($d['status_audit'] === 'LENGKAP_AUDIT')
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11px;">
                                        <i class="fa-solid fa-circle-check me-1"></i>Selesai Audit AGM
                                    </span>
                                @elseif($d['status_audit'] === 'MENUNGGU_AUDIT')
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11px;">
                                        <i class="fa-solid fa-users-gear me-1"></i>Dalam Audit (Pemeriksa)
                                    </span>
                                @elseif($d['status_audit'] === 'MENUNGGU_PENGERUSI')
                                    <span class="badge bg-warning bg-opacity-10 text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11px;">
                                        <i class="fa-solid fa-clock me-1"></i>Menunggu Pengerusi
                                    </span>
                                @elseif($d['bulan_disahkan'] >= $bilBulanAktif)
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11px;">
                                        <i class="fa-solid fa-flag-checkered me-1"></i>{{ $bilBulanAktif }} Bln Disahkan
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2.5 py-1" style="font-size: 11px;">
                                        Draf ({{ $d['bulan_disahkan'] }}/{{ $bilBulanAktif }} Bln)
                                    </span>
                                @endif
                            </td>

                            {{-- Kolum 7: Butang Tindakan Form & Report --}}
                            <td class="pe-4 py-3 text-center">
                                <div class="d-inline-flex gap-2 align-items-center justify-content-center">
                                    {{-- FORM (1 Halaman Lengkap Bertab) --}}
                                    <a href="{{ route('surau.kewangan_v2.tahunan.show', $d['tahun']) }}"
                                       class="btn btn-sm btn-primary fw-semibold px-3 py-1.5 shadow-sm rounded-2 d-inline-flex align-items-center"
                                       title="Lihat Penyata Tahun {{ $d['tahun'] }}">
                                        <i class="fa-solid fa-table-columns me-1.5"></i>
                                    </a>

                                    {{-- REPORT (Hanya dibuka selepas lengkap audit) --}}
                                    @if($d['penyata'] && $d['penyata']->sudahLengkapDiaudit())
                                        <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $d['tahun']]) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-danger fw-semibold px-3 py-1.5 shadow-sm rounded-2 d-inline-flex align-items-center"
                                           title="Cetak Penyata Tahunan">
                                            <i class="fa-solid fa-file-pdf me-1.5"></i>
                                        </a>
                                    @else
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary fw-semibold px-3 py-1.5 shadow-sm rounded-2 d-inline-flex align-items-center opacity-75"
                                                disabled
                                                title="PDF hanya boleh dicetak selepas disahkan Pengerusi dan diperakukan Pemeriksa 1 &amp; 2">
                                            <i class="fa-solid fa-lock"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-calendar-xmark fa-2x mb-2 opacity-50 d-block"></i>
                                Tiada rekod tahun kewangan ditemui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-white py-3 px-4 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <small class="text-muted">
                <i class="fa-solid fa-circle-check text-success me-1"></i>
                Format Penyata dan Laporan diselaraskan dengan Modul Kewangan Pintar &amp; Piawaian Mesyuarat Agung JAWI.
            </small>
            <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunSemasa]) }}" class="btn btn-sm btn-light border fw-semibold rounded-pill px-3">
                Paparan Lejar Penuh {{ $tahunSemasa }} <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

</div>
@endsection
