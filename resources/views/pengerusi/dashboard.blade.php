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
                    <i class="fa-solid fa-user-tie fa-xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-gauge-high me-1"></i> DASHBOARD PENGERUSI SURAU
                        </span>
                        <span class="badge bg-white text-primary fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-shield-halved me-1"></i> Modul Kewangan Pintar (V2)
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50">
                        Sesi Semasa: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Direkod' }}</strong>
                        &bull; Baki Bersih Buku Semasa ({{ $tahunV2 }}): <span class="badge bg-white text-primary fw-bold ms-1">RM {{ number_format($bakiSemasaV2, 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-warning text-dark btn-sm fw-bold shadow-sm">
                    <i class="fa-solid fa-calendar-check me-1"></i> Pengesahan Bulanan
                    @if($v2AliranMenungguCount > 0)
                        <span class="badge bg-danger ms-1">{{ $v2AliranMenungguCount }}</span>
                    @endif
                </a>
                <a href="{{ route('pengerusi.penyata_v2.show', $tahunV2) }}" class="btn btn-primary btn-sm fw-bold shadow-sm">
                    <i class="fa-solid fa-file-signature me-1"></i> Pengesahan Penyata Tahunan
                    @if($v2PenyataMenunggu)
                        <span class="badge bg-danger text-white ms-1">Perlu Sah</span>
                    @endif
                </a>
                <a href="{{ route('surau.kewangan_v2.index') }}" class="btn btn-light btn-sm fw-bold shadow-sm">
                    <i class="fa-solid fa-book-bookmark text-primary me-1"></i> Lejar Kewangan V2
                </a>
                @if($penyataTahunanV2 && in_array($penyataTahunanV2->status_keseluruhan, ['DISAHKAN', 'SELESAI', 'AUDIT_SELESAI', 'MENUNGGU_PEMERIKSA']))
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunV2]) }}" target="_blank" class="btn btn-light btn-sm fw-bold shadow-sm">
                        <i class="fa-solid fa-file-pdf text-danger me-1"></i> Penyata Tahunan PDF
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 shadow-sm mb-4 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ALERT TINDAKAN MENUNGGU --}}
    @if($totalTindakanMenunggu > 0)
        <div class="alert alert-warning border-0 shadow-sm mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <i class="fa-solid fa-bell fa-lg me-2 text-warning"></i>
                <strong>Tindakan Pengesahan Diperlukan:</strong> Anda mempunyai <strong>{{ $totalTindakanMenunggu }}</strong> permohonan 
                @php
                    $teksList = [];
                    if ($v2AliranMenungguCount > 0) $teksList[] = "{$v2AliranMenungguCount} Laporan Penutupan Bulanan V2";
                    if ($v2PenyataMenunggu) $teksList[] = "1 Penyata Kewangan Tahunan {$tahunV2} (AGM Bil. 2)";
                @endphp
                ({{ implode(' &bull; ', $teksList) }}) yang sedang menunggu semakan &amp; perakuan anda.
            </div>
            <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-sm btn-primary fw-bold shadow-sm">
                <i class="fa-solid fa-arrow-right me-1"></i> Urus Pengesahan Sekarang
            </a>
        </div>
    @endif

    {{-- 4 KAD KPI UTAMA MODUL KEWANGAN V2 --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #f59e0b !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Menunggu Pengesahan</span>
                        <div class="rounded-circle p-2 bg-warning bg-opacity-10 text-warning">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 text-warning">{{ $totalTindakanMenunggu }}</h4>
                    <small class="text-muted">{{ $v2AliranMenungguCount }} bulanan &bull; {{ $v2PenyataMenunggu ? '1 Penyata AGM' : '0 Penyata AGM' }}</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Baki Bersih Buku ({{ $tahunV2 }})</span>
                        <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 {{ $bakiSemasaV2 >= 0 ? 'text-primary' : 'text-danger' }}">
                        RM {{ number_format($bakiSemasaV2, 2) }}
                    </h4>
                    <small class="text-muted">Termasuk baki 1 Jan (RM {{ number_format($bakiAwalV2, 2) }})</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Jumlah Penerimaan ({{ $tahunV2 }})</span>
                        <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-arrow-down-left"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 text-success">RM {{ number_format($totalPendapatanV2, 2) }}</h4>
                    <small class="text-muted">Kutipan tabung, infaq &amp; sumbangan</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #dc2626 !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Jumlah Perbelanjaan ({{ $tahunV2 }})</span>
                        <div class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger">
                            <i class="fa-solid fa-arrow-up-right"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-0 text-danger">RM {{ number_format($totalPerbelanjaanV2, 2) }}</h4>
                    <small class="text-muted">Utiliti, bayaran imam &amp; aktiviti</small>
                </div>
            </div>
        </div>
    </div>

    {{-- KEMAJUAN PENGESAHAN 12 BULAN (MATRIKS TAHUNAN V2) --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-calendar-days text-primary me-2"></i>Status Pengesahan Penutupan Bulanan (Tahun {{ $tahunV2 }})
                </h6>
                <small class="text-muted">Pantau status penutupan lejar tunai &amp; penyata bank bagi setiap bulan sebelum audit AGM Bil. 2.</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle fw-semibold">
                    <i class="fa-solid fa-circle-check me-1"></i>{{ $v2AliranDisahkanCount }}/12 Bulan Disahkan ({{ $peratusAgmV2 }}%)
                </span>
            </div>
        </div>
        <div class="card-body p-3 pt-0">
            <div class="row g-2 text-center">
                @foreach($bulanMatriksV2 as $bMatriks)
                    @php
                        $st = $bMatriks['status'];
                        $bgClass = 'bg-light text-secondary border';
                        $iconClass = 'fa-regular fa-circle text-muted';
                        $labelStatus = 'Belum Dihantar';

                        if ($st === 'DISAHKAN') {
                            $bgClass = 'bg-success bg-opacity-10 text-success border border-success-subtle';
                            $iconClass = 'fa-solid fa-circle-check text-success';
                            $labelStatus = 'Disahkan';
                        } elseif ($st === 'MENUNGGU') {
                            $bgClass = 'bg-warning bg-opacity-15 text-dark border border-warning';
                            $iconClass = 'fa-solid fa-clock text-warning';
                            $labelStatus = 'Menunggu Semakan';
                        } elseif ($st === 'KUIRI') {
                            $bgClass = 'bg-danger bg-opacity-10 text-danger border border-danger-subtle';
                            $iconClass = 'fa-solid fa-circle-exclamation text-danger';
                            $labelStatus = 'Ada Kuiri';
                        }
                    @endphp
                    <div class="col-6 col-md-3 col-lg-2">
                        <div class="p-2 rounded-3 {{ $bgClass }} h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="fw-bold small">{{ $bMatriks['nama'] }}</div>
                                <div class="my-1"><i class="{{ $iconClass }}"></i></div>
                            </div>
                            <div style="font-size: 0.72rem;" class="fw-semibold">{{ $labelStatus }}</div>
                            @if($st === 'MENUNGGU')
                                <a href="{{ route('pengerusi.aliran_v2.show', $bMatriks['kod']) }}" class="btn btn-warning btn-xs mt-1 fw-bold text-dark" style="font-size: 0.68rem; padding: 1px 6px;">
                                    Semak
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- DUA KAD TINDAKAN OPERASI MODUL V2 --}}
    <div class="row g-3 mb-4">
        {{-- KAD 1: PENGESAHAN LAPORAN ALIRAN BULANAN V2 --}}
        <div class="col-12 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle p-2.5 bg-success bg-opacity-10 text-success">
                                    <i class="fa-solid fa-calendar-check fa-lg"></i>
                                </div>
                                <h6 class="fw-bold mb-0 text-dark">Laporan Aliran Bulanan (V2)</h6>
                            </div>
                            @if($v2AliranMenungguCount > 0)
                                <span class="badge bg-warning text-dark fw-bold">{{ $v2AliranMenungguCount }} Menunggu Tindakan</span>
                            @else
                                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">Semua Selesai</span>
                            @endif
                        </div>
                        <p class="small text-muted mb-3">
                            Semakan bulanan transaksi lejar B/F dan penyelarasan baki buku berbanding Penyata Bank rasmi. Pengerusi memastikan tiada perbezaan baki sebelum disahkan.
                        </p>
                        <div class="d-flex gap-3 small text-secondary mb-3 p-2 bg-light rounded">
                            <div><strong class="text-success">{{ $v2AliranDisahkanCount }}</strong> Disahkan</div>
                            <div>&bull;</div>
                            <div><strong class="text-warning">{{ $v2AliranMenungguCount }}</strong> Menunggu</div>
                            <div>&bull;</div>
                            <div><strong class="text-danger">{{ $v2AliranKuiriCount }}</strong> Kuiri</div>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-outline-success btn-sm w-100 fw-semibold">
                            <i class="fa-solid fa-list-check me-1"></i> Buka Senarai Pengesahan Bulanan V2
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- KAD 2: PENYATA KEWANGAN TAHUNAN AGM BIL. 2 (V2) --}}
        <div class="col-12 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle p-2.5 bg-primary bg-opacity-10 text-primary">
                                    <i class="fa-solid fa-file-invoice-dollar fa-lg"></i>
                                </div>
                                <h6 class="fw-bold mb-0 text-dark">Penyata Kewangan Tahunan AGM Bil. 2</h6>
                            </div>
                            @if($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'DISAHKAN')
                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Disahkan Pengerusi</span>
                            @elseif($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'MENUNGGU')
                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Pengesahan</span>
                            @elseif($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'KUIRI')
                                <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                            @else
                                <span class="badge bg-secondary-subtle text-dark">Belum Dihantar Bendahari</span>
                            @endif
                        </div>
                        <p class="small text-muted mb-3">
                            Penyata penerimaan dan pembayaran setahun penuh (1 Jan – 31 Dis) untuk dibentangkan dalam AGM Bil. 2 dan diaudit oleh Pemeriksa Kira-Kira 1 &amp; 2.
                        </p>
                        <div class="p-2 bg-light rounded small mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Baki 1 Jan:</span>
                                <span class="fw-semibold">RM {{ number_format($penyataTahunanV2?->baki_awal_1jan ?? $bakiAwalV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Jumlah Penerimaan:</span>
                                <span class="text-success fw-semibold">+ RM {{ number_format($penyataTahunanV2?->total_pendapatan ?? $totalPendapatanV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Jumlah Perbelanjaan:</span>
                                <span class="text-danger fw-semibold">- RM {{ number_format($penyataTahunanV2?->total_perbelanjaan ?? $totalPerbelanjaanV2, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between pt-1 border-top">
                                <span class="fw-bold text-dark">Baki Akhir 31 Dis:</span>
                                <span class="fw-bold text-primary">RM {{ number_format($penyataTahunanV2?->baki_akhir_31dis ?? $bakiSemasaV2, 2) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <a href="{{ route('pengerusi.penyata_v2.show', $tahunV2) }}" class="btn {{ $v2PenyataMenunggu ? 'btn-primary' : 'btn-outline-primary' }} btn-sm w-100 fw-bold shadow-sm">
                            <i class="fa-solid fa-file-signature me-1"></i> 
                            @if($v2PenyataMenunggu)
                                Semak &amp; Sahkan Penyata Tahunan (Tindakan Diperlukan)
                            @elseif($penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'DISAHKAN')
                                Papar Semakan Penyata Tahunan (Telah Disahkan)
                            @else
                                Buka Pengesahan Penyata Tahunan AGM
                            @endif
                        </a>
                        <a href="{{ route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]) }}" class="btn btn-light btn-sm w-100 text-muted" style="font-size: 0.78rem;">
                            <i class="fa-solid fa-table-list me-1"></i> Papar Paparan Lejar Tahunan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TRANSAKSI TERKINI LEJAR KEWANGAN V2 --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Transaksi Terkini Lejar Buku Tunai V2
                </h6>
                <small class="text-muted">Pantau transaksi perbelanjaan dan pendapatan terkini yang direkodkan Bendahari.</small>
            </div>
            <a href="{{ route('surau.kewangan_v2.index') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                <i class="fa-solid fa-book-bookmark me-1"></i> Buka Lejar Penuh V2
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small">
                            <th class="ps-3">Tarikh</th>
                            <th>Jenis</th>
                            <th>Kategori &amp; Keterangan</th>
                            <th>No. Resit / Baucar</th>
                            <th>Kaedah</th>
                            <th class="text-end pe-3">Jumlah (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerkiniV2 as $t)
                            <tr>
                                <td class="ps-3 fw-semibold text-secondary small">
                                    {{ $t->tarikh ? $t->tarikh->format('d/m/Y') : '-' }}
                                </td>
                                <td>
                                    @if($t->jenis === 'PENDAPATAN')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                                            <i class="fa-solid fa-arrow-down-left me-1"></i>Pendapatan
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">
                                            <i class="fa-solid fa-arrow-up-right me-1"></i>Perbelanjaan
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold text-dark small">{{ $t->kategori }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">{{ $t->keterangan ?: '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border small">
                                        {{ $t->no_resit_baucar ?: '-' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-dark small">
                                        {{ $t->kaedah_bayaran ?: 'Tunai' }}
                                    </span>
                                </td>
                                <td class="text-end pe-3 fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                    {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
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

    {{-- PANDUAN TADBIR URUS PENGERUSI SURAU (V2) --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-header bg-white py-3 border-0">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-book-bookmark text-primary me-2"></i>Panduan Governans &amp; Tanggungjawab Pengesahan Pengerusi
            </h6>
        </div>
        <div class="card-body p-3 pt-0">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-primary mb-1">
                            <i class="fa-solid fa-1 me-1"></i> Semakan Lejar &amp; Bank
                        </div>
                        <div class="small text-muted">
                            Pastikan penutupan lejar tunai bulanan disahkan bersama salinan Penyata Bank rasmi bagi memastikan baki bawa ke hadapan (B/F) sentiasa seimbang.
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-primary mb-1">
                            <i class="fa-solid fa-2 me-1"></i> Perakuan Penyata Tahunan
                        </div>
                        <div class="small text-muted">
                            Setelah 12 bulan ditutup &amp; disahkan, buat semakan akhir penyata pendapatan &amp; perbelanjaan sebelum menurunkan tandatangan perakuan Pengerusi.
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-primary mb-1">
                            <i class="fa-solid fa-3 me-1"></i> Dwi-Audit AGM Bil. 2
                        </div>
                        <div class="small text-muted">
                            Penyata tahunan seterusnya akan diaudit secara bebas oleh kedua-dua Pemeriksa Kira-Kira sebelum layak dibentangkan dalam Mesyuarat Agung Tahunan (AGM).
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
