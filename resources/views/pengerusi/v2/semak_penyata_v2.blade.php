@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- ── 1. HERO HEADER (STANDARD SEPERTI MODUL KEWANGAN V2) ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 52px; height: 52px; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.28);">
                    <i class="fa-solid fa-file-signature fa-lg"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.70rem; letter-spacing:0.05em;">
                            MODUL KEWANGAN &bull; PENYATA TAHUNAN AGM BIL. 2
                        </span>
                        @if($penyata->status_pengerusi === 'DISAHKAN')
                            <span class="badge bg-white text-success fw-bold" style="font-size:0.70rem;">
                                <i class="fa-solid fa-check-circle me-1"></i> Telah Disahkan
                            </span>
                        @elseif($penyata->status_pengerusi === 'MENUNGGU')
                            <span class="badge bg-warning text-dark fw-bold" style="font-size:0.70rem;">
                                <i class="fa-solid fa-clock me-1"></i> Menunggu Pengesahan Pengerusi
                            </span>
                        @elseif($penyata->status_pengerusi === 'KUIRI')
                            <span class="badge bg-danger text-white fw-bold" style="font-size:0.70rem;">
                                <i class="fa-solid fa-circle-exclamation me-1"></i> Ada Kuiri
                            </span>
                        @else
                            <span class="badge bg-white bg-opacity-20 text-white" style="font-size:0.70rem;">
                                Draf Bendahari
                            </span>
                        @endif
                    </div>
                    <h4 class="fw-bold mb-0 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50">
                        <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Direkod' }}</strong> &bull; Penyata Pendapatan &amp; Perbelanjaan Tahunan {{ $tahun }}
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="bg-opacity-15 border border-white border-opacity-25 rounded-3 px-3 py-2 text-white">
                    <div style="font-size: 10.5px; opacity: 0.85;">BAKI BUKU TUNAI SEMASA</div>
                    <div class="fw-bold fs-5 lh-1 mt-1">RM {{ number_format($bakiAkhirBuku, 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 2. BAR SEBARIS: TINDAKAN & PINTASAN PENGERUSI ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-2 px-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Senarai Pengesahan Bulanan
                </a> -->
                <span class="fw-bold text-dark small ms-md-2">Penyata Kewangan Tahunan {{ $tahun }}</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($penyata->sudahLengkapDiaudit())
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold">
                        <i class="fa-solid fa-file-pdf me-1"></i> Cetak / Salinan PDF Rasmi
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm shadow-sm fw-semibold opacity-75" disabled
                            title="PDF Rasmi hanya boleh dicetak selepas pengesahan Pengerusi serta perakuan Pemeriksa Kira-Kira 1 &amp; 2 selesai (Belum selesai: {{ implode(', ', $penyata->senaraiBelumSelesaiAudit()) }})">
                        <i class="fa-solid fa-lock me-1"></i> PDF Rasmi Terkunci
                    </button>
                @endif
                @if($penyata->status_pengerusi !== 'DISAHKAN')
                    <button type="button" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalKuiriPengerusi">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> Kemukakan Kuiri
                    </button>
                    <button type="button" class="btn btn-success btn-sm shadow-sm fw-bold" id="btnSahkanTop">
                        <i class="fa-solid fa-check-circle me-1"></i> Sahkan Penyata Tahunan
                    </button>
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

    {{-- KERTAS LEMBARAN PENYATA RASMI (MENYERUPAI DOKUMEN PDF DALAM BENTUK FORM) --}}
    <div class="card border-0 shadow rounded-4 mb-4" style="background-color: #ffffff;">
        <div class="card-body p-4 p-md-5">

            {{-- 1. KEPALA DOKUMEN RASMI --}}
            <div class="text-center pb-3 mb-4" style="border-bottom: 2px solid #0f172a;">
                <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 fw-bold" style="letter-spacing: 0.05em; font-size: 0.75rem;">
                        JABATAN AGAMA ISLAM WILAYAH PERSEKUTUAN (JAWI) &bull; TADBIR URUS KEWANGAN
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-uppercase text-dark" style="letter-spacing: 0.02em;">
                    {{ $surau->nama_surau }}
                </h3>
                <h5 class="fw-bold mb-1 text-secondary text-uppercase" style="font-size: 1.05rem;">
                    PENYATA PENDAPATAN DAN PERBELANJAAN TAHUNAN
                </h5>
                <p class="text-muted small mb-0">
                    Bagi Tahun Berakhir <strong>31 Disember {{ $tahun }}</strong> (Mesyuarat Agung Tahunan Bilangan 2)
                </p>
            </div>

            {{-- 2. KAD KPI RINGKASAN UTAMA (FORMAT PDF) --}}
            <div class="row g-2 mb-4 text-center">
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 11px;">Baki Awal (1 Jan)</small>
                        <h5 class="fw-bold text-dark mb-0 mt-1">RM {{ number_format($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                        <small class="text-success text-uppercase fw-semibold d-block" style="font-size: 11px;">Jumlah Pendapatan</small>
                        <h5 class="fw-bold text-success mb-0 mt-1">+ RM {{ number_format($totalPendapatan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #fef2f2; border-color: #fecaca !important;">
                        <small class="text-danger text-uppercase fw-semibold d-block" style="font-size: 11px;">Jumlah Perbelanjaan</small>
                        <h5 class="fw-bold text-danger mb-0 mt-1">- RM {{ number_format($totalPerbelanjaan, 2) }}</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border h-100" style="background-color: #eff6ff; border-color: #bfdbfe !important;">
                        <small class="text-primary text-uppercase fw-semibold d-block" style="font-size: 11px;">Lebihan / (Kurangan)</small>
                        <h5 class="fw-bold {{ $lebihan >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                            RM {{ number_format($lebihan, 2) }}
                        </h5>
                    </div>
                </div>
            </div>

            {{-- ── 3. NAV TABS HIGHLIGHT (KORPORAT, JELAS & INTERAKTIF) ── --}}
            <div class="p-2 mb-4 rounded-3 border bg-light shadow-xs">
                <div class="d-flex align-items-center justify-content-between px-2 pt-1 pb-2">
                    <span class="small fw-bold text-dark text-uppercase letter-spacing-1" style="font-size: 11.5px;">
                        <i class="fa-solid fa-layer-group text-primary me-1.5"></i> Navigasi 4 Bahagian Semakan Pengesahan Penyata &amp; Lampiran Sokongan
                    </span>
                    <span class="badge bg-white text-secondary border small">
                        Klik tab untuk beralih paparan semakan
                    </span>
                </div>
                <ul class="nav nav-pills nav-fill gap-2" id="penyataTabs" role="tablist">
                    {{-- TAB 1 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-penyata-btn" data-bs-toggle="tab" data-bs-target="#tab-penyata" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">1</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Penyata Rasmi</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">Format 2 Kolum</small>
                                </div>
                            </div>
                            <i class="fa-solid fa-file-invoice opacity-50 ms-1"></i>
                        </button>
                    </li>
                    {{-- TAB 2 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-pendapatan-btn" data-bs-toggle="tab" data-bs-target="#tab-pendapatan" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">2</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Senarai Pendapatan</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">Resit &amp; Lampiran</small>
                                </div>
                            </div>
                            <span class="badge bg-success bg-opacity-25 text-success fw-bold font-monospace" style="font-size: 11px;">
                                {{ $transaksiPendapatanGrouped->flatten(1)->count() }}
                            </span>
                        </button>
                    </li>
                    {{-- TAB 3 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-perbelanjaan-btn" data-bs-toggle="tab" data-bs-target="#tab-perbelanjaan" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">3</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Senarai Perbelanjaan</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">Baucar &amp; Lampiran</small>
                                </div>
                            </div>
                            <span class="badge bg-danger bg-opacity-25 text-danger fw-bold font-monospace" style="font-size: 11px;">
                                {{ $transaksiPerbelanjaanGrouped->flatten(1)->count() }}
                            </span>
                        </button>
                    </li>
                    {{-- TAB 4 --}}
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2.5 px-3 rounded-3 text-start border shadow-xs d-flex align-items-center justify-content-between" 
                                id="tab-penyata-bank-btn" data-bs-toggle="tab" data-bs-target="#tab-penyata-bank" type="button" role="tab">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-circle bg-info text-dark d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 11px;">4</span>
                                <div>
                                    <div class="fw-bold lh-1 text-truncate" style="font-size: 12.5px;">Penyata Bank</div>
                                    <small class="opacity-75" style="font-size: 10.5px;">12 Bulan Penutupan</small>
                                </div>
                            </div>
                            <span class="badge bg-primary bg-opacity-25 text-primary fw-bold font-monospace" style="font-size: 11px;">
                                12 Bln
                            </span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="penyataTabsContent">

                {{-- ============================================================== --}}
                {{-- TAB 1: PENYATA PENDAPATAN & PERBELANJAAN (FORMAT PDF / ASAL)   --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade show active" id="tab-penyata" role="tabpanel">
                    {{-- JADUAL DUA KOLUM: A. PENDAPATAN/PENERIMAAN & B. PERBELANJAAN/PEMBAYARAN --}}
                    <div class="row g-4 mb-4 align-items-stretch">
                        {{-- KOLUM KIRI: A. PENDAPATAN / PENERIMAAN --}}
                        <div class="col-12 col-lg-6 d-flex flex-column">
                            <div class="card border rounded-3 shadow-none flex-grow-1 overflow-hidden">
                                <div class="card-header py-2 px-3 bg-success bg-opacity-10 border-bottom border-success-subtle d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-success text-uppercase small letter-spacing-1">
                                        <i class="fa-solid fa-arrow-down-left me-1"></i> A. Pendapatan / Penerimaan
                                    </span>
                                    <span class="badge bg-success bg-opacity-25 text-success small font-monospace">RM</span>
                                </div>
                                <div class="table-responsive flex-grow-1">
                                    <table class="table table-sm table-hover mb-0 align-middle" style="font-size: 13px;">
                                        <tbody>
                                            {{-- 1. BAKI BAWA KE HADAPAN (TUNAI) --}}
                                            <tr>
                                                <td class="ps-3 py-2 text-dark">
                                                    Baki Bawa Ke Hadapan (Tunai)
                                                </td>
                                                <td class="text-end pe-3 py-2 font-monospace text-dark" style="width: 140px;">
                                                    {{ number_format((float)($tetapan?->baki_awal_tunai ?? 0.00), 2) }}
                                                </td>
                                            </tr>

                                            {{-- 2. BAKI BAWA KE HADAPAN (BANK) --}}
                                            <tr>
                                                <td class="ps-3 py-2 text-dark">
                                                    Baki Bawa Ke Hadapan (Bank)
                                                </td>
                                                <td class="text-end pe-3 py-2 font-monospace text-dark">
                                                    {{ number_format((float)($tetapan?->baki_awal_bank ?? 0.00), 2) }}
                                                </td>
                                            </tr>

                                            {{-- KATEGORI-KATEGORI PENDAPATAN --}}
                                            @forelse($pendapatanByKategori as $kat => $jum)
                                                <tr>
                                                    <td class="ps-3 py-2 text-dark">
                                                        {{ $kat }}
                                                    </td>
                                                    <td class="text-end pe-3 py-2 font-monospace text-dark">
                                                        {{ number_format($jum, 2) }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted py-3 small">Tiada rekod kategori pendapatan direkodkan.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <div class="card-footer bg-success bg-opacity-10 border-top border-success-subtle py-2 px-3">
                                    @php
                                        $bakiAwalJumlah = (float)($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan ?? 0.00);
                                        $jumlahKeseluruhanPenerimaan = $bakiAwalJumlah + $totalPendapatan;
                                    @endphp
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-success text-uppercase small">
                                            Jumlah Keseluruhan Pendapatan / Penerimaan (A)
                                        </span>
                                        <span class="fw-bold text-success font-monospace" style="font-size: 15px;">
                                            RM {{ number_format($jumlahKeseluruhanPenerimaan, 2) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- KOLUM KANAN: B. PERBELANJAAN / PEMBAYARAN --}}
                        <div class="col-12 col-lg-6 d-flex flex-column">
                            <div class="card border rounded-3 shadow-none flex-grow-1 overflow-hidden">
                                <div class="card-header py-2 px-3 bg-danger bg-opacity-10 border-bottom border-danger-subtle d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-danger text-uppercase small letter-spacing-1">
                                        <i class="fa-solid fa-arrow-up-right me-1"></i> B. Perbelanjaan / Pembayaran
                                    </span>
                                    <span class="badge bg-danger bg-opacity-25 text-danger small font-monospace">RM</span>
                                </div>
                                <div class="table-responsive flex-grow-1">
                                    <table class="table table-sm table-hover mb-0 align-middle" style="font-size: 13px;">
                                        <tbody>
                                            {{-- KATEGORI-KATEGORI PERBELANJAAN --}}
                                            @forelse($perbelanjaanByKategori as $kat => $jum)
                                                <tr>
                                                    <td class="ps-3 py-2 text-dark">
                                                        {{ $kat }}
                                                    </td>
                                                    <td class="text-end pe-3 py-2 font-monospace text-dark" style="width: 140px;">
                                                        {{ number_format($jum, 2) }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted py-3 small">Tiada rekod kategori perbelanjaan direkodkan.</td>
                                                </tr>
                                            @endforelse

                                            {{-- JUMLAH KESELURUHAN PERBELANJAAN --}}
                                            <tr class="table-light border-top">
                                                <td class="ps-3 py-2 fw-semibold text-dark text-uppercase small">
                                                    Jumlah Keseluruhan Perbelanjaan (B)
                                                </td>
                                                <td class="text-end pe-3 py-2 fw-bold text-danger font-monospace">
                                                    RM {{ number_format($totalPerbelanjaan, 2) }}
                                                </td>
                                            </tr>

                                            {{-- LEBIHAN / (KURANGAN) BERSIH --}}
                                            <tr style="background-color: {{ $lebihan >= 0 ? '#eff6ff' : '#fef2f2' }};">
                                                <td class="ps-3 py-2 fw-bold text-dark text-uppercase small">
                                                    Lebihan / (Kurangan) Bersih Sesi (A - B)
                                                </td>
                                                <td class="text-end pe-3 py-2 fw-bold {{ $lebihan >= 0 ? 'text-primary' : 'text-danger' }} font-monospace">
                                                    RM {{ number_format($lebihan, 2) }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="card-footer bg-light border-top py-2 px-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark text-uppercase small">
                                            Baki Tunai &amp; Bank Pada 31 Disember {{ $tahun }}
                                        </span>
                                        <span class="fw-bold text-primary font-monospace" style="font-size: 15px;">
                                            RM {{ number_format($bakiBuku, 2) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- KEDUDUKAN TUNAI DAN IMBANGAN PADA 31 DISEMBER --}}
                    <div class="card border rounded-3 mb-4 bg-light shadow-none">
                        <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center">
                            <span class="fw-bold text-dark text-uppercase small">
                                <i class="fa-solid fa-scale-balanced text-primary me-2"></i>Kedudukan Imbangan Tunai Pada 31 Disember {{ $tahun }}
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white mb-0 align-middle" style="font-size: 13px;">
                                    <tbody>
                                        <tr>
                                            <td class="ps-3 py-2 text-dark" style="width: 70%;">Baki Tunai &amp; Bank Pada 1 Januari {{ $tahun }}</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-dark">RM {{ number_format($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 py-2 text-success">Tambah: Jumlah Pendapatan / Penerimaan Sesi (A)</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-success fw-semibold">+ RM {{ number_format($totalPendapatan, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 py-2 text-danger">Tolak: Jumlah Perbelanjaan / Pembayaran Sesi (B)</td>
                                            <td class="text-end pe-3 py-2 font-monospace text-danger fw-semibold">- RM {{ number_format($totalPerbelanjaan, 2) }}</td>
                                        </tr>
                                        <tr style="background-color: #f0fdf4;">
                                            <td class="ps-3 py-2 fw-bold text-dark text-uppercase small">BAKI TUNAI &amp; BANK PADA 31 DISEMBER {{ $tahun }}</td>
                                            <td class="text-end pe-3 py-2 fw-bold text-primary font-monospace" style="font-size: 14.5px;">
                                                RM {{ number_format($bakiBuku, 2) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 2: SENARAI PENDAPATAN SEPANJANG TAHUN (ACCORDION KATEGORI) --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-pendapatan" role="tabpanel">
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrow-down-left text-success me-2"></i>Perincian Pendapatan Mengikut Kategori (Tahun {{ $tahun }})</h6>
                            <small class="text-muted">Klik pada kategori untuk melihat senarai transaksi mengikut tarikh serta bukti resit/lampiran.</small>
                        </div>
                        <span class="badge bg-success fs-6 fw-bold px-3 py-2 font-monospace shadow-sm">
                            Total: RM {{ number_format($totalPendapatan, 2) }}
                        </span>
                    </div>

                    @if($transaksiPendapatanGrouped->isNotEmpty())
                        <div class="accordion mb-4" id="accordionPendapatan">
                            @php $iIn = 0; @endphp
                            @foreach($transaksiPendapatanGrouped as $kategori => $items)
                                @php
                                    $iIn++;
                                    $accIdIn = 'accIn_' . $iIn;
                                    $subtotalIn = $items->sum('jumlah');
                                @endphp
                                <div class="accordion-item border rounded-3 mb-2 shadow-none overflow-hidden">
                                    <h2 class="accordion-header" id="heading{{ $accIdIn }}">
                                        <button class="accordion-button collapsed py-2 px-3 bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $accIdIn }}">
                                            <div class="d-flex justify-content-between align-items-center w-100 pe-3">
                                                <span class="fw-bold text-dark">
                                                    <i class="fa-regular fa-folder-open text-success me-2"></i> {{ $kategori }}
                                                    <span class="badge bg-secondary-subtle text-secondary ms-2 small">{{ $items->count() }} transaksi</span>
                                                </span>
                                                <span class="fw-bold text-success font-monospace">
                                                    RM {{ number_format($subtotalIn, 2) }}
                                                </span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse{{ $accIdIn }}" class="accordion-collapse collapse" data-bs-parent="#accordionPendapatan">
                                        <div class="accordion-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                                                    <thead class="table-light text-secondary">
                                                        <tr>
                                                            <th class="ps-3" style="width: 110px;">Tarikh</th>
                                                            <th style="width: 120px;">No. Resit</th>
                                                            <th>Keterangan Transaksi</th>
                                                            <th style="width: 140px;">Kaedah</th>
                                                            <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                                                            <th class="text-center pe-3" style="width: 110px;">Lampiran</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($items as $tx)
                                                            <tr>
                                                                <td class="ps-3 font-monospace text-nowrap">
                                                                    {{ $tx->tarikh ? $tx->tarikh->format('d/m/Y') : '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-light text-dark border font-monospace">{{ $tx->no_resit_baucar ?? '-' }}</span>
                                                                </td>
                                                                <td class="text-dark">
                                                                    {{ $tx->keterangan ?? '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border font-sans-serif" style="font-size: 11px;">
                                                                        {{ $tx->kaedah_bayaran ?? 'TUNAI' }}
                                                                    </span>
                                                                </td>
                                                                <td class="text-end font-monospace fw-bold text-success">
                                                                    + {{ number_format($tx->jumlah, 2) }}
                                                                </td>
                                                                <td class="text-center pe-3">
                                                                    @if($tx->fail_resit_path)
                                                                        <a href="{{ asset('storage/' . $tx->fail_resit_path) }}" target="_blank" class="btn btn-xs btn-outline-primary py-1 px-2" style="font-size: 11px;" title="Lihat Lampiran Resit">
                                                                            <i class="fa-solid fa-paperclip me-1"></i> Resit
                                                                        </a>
                                                                    @else
                                                                        <span class="text-muted small">-</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5 text-muted border rounded-3 bg-light">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Tiada rekod transaksi pendapatan bagi tahun {{ $tahun }}.
                        </div>
                    @endif
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 3: SENARAI PERBELANJAAN SEPANJANG TAHUN (ACCORDION KATEGORI)--}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-perbelanjaan" role="tabpanel">
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrow-up-right text-danger me-2"></i>Perincian Perbelanjaan Mengikut Kategori (Tahun {{ $tahun }})</h6>
                            <small class="text-muted">Klik pada kategori untuk melihat senarai pembayaran mengikut tarikh serta bukti baucar/resit lampiran.</small>
                        </div>
                        <span class="badge bg-danger fs-6 fw-bold px-3 py-2 font-monospace shadow-sm">
                            Total: RM {{ number_format($totalPerbelanjaan, 2) }}
                        </span>
                    </div>

                    @if($transaksiPerbelanjaanGrouped->isNotEmpty())
                        <div class="accordion mb-4" id="accordionPerbelanjaan">
                            @php $iOut = 0; @endphp
                            @foreach($transaksiPerbelanjaanGrouped as $kategori => $items)
                                @php
                                    $iOut++;
                                    $accIdOut = 'accOut_' . $iOut;
                                    $subtotalOut = $items->sum('jumlah');
                                @endphp
                                <div class="accordion-item border rounded-3 mb-2 shadow-none overflow-hidden">
                                    <h2 class="accordion-header" id="heading{{ $accIdOut }}">
                                        <button class="accordion-button collapsed py-2 px-3 bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $accIdOut }}">
                                            <div class="d-flex justify-content-between align-items-center w-100 pe-3">
                                                <span class="fw-bold text-dark">
                                                    <i class="fa-regular fa-folder-open text-danger me-2"></i> {{ $kategori }}
                                                    <span class="badge bg-secondary-subtle text-secondary ms-2 small">{{ $items->count() }} transaksi</span>
                                                </span>
                                                <span class="fw-bold text-danger font-monospace">
                                                    RM {{ number_format($subtotalOut, 2) }}
                                                </span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse{{ $accIdOut }}" class="accordion-collapse collapse" data-bs-parent="#accordionPerbelanjaan">
                                        <div class="accordion-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                                                    <thead class="table-light text-secondary">
                                                        <tr>
                                                            <th class="ps-3" style="width: 110px;">Tarikh</th>
                                                            <th style="width: 120px;">No. Baucar/Cek</th>
                                                            <th>Keterangan Bayaran</th>
                                                            <th style="width: 140px;">Kaedah</th>
                                                            <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                                                            <th class="text-center pe-3" style="width: 110px;">Lampiran</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($items as $tx)
                                                            <tr>
                                                                <td class="ps-3 font-monospace text-nowrap">
                                                                    {{ $tx->tarikh ? $tx->tarikh->format('d/m/Y') : '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-light text-dark border font-monospace">{{ $tx->no_resit_baucar ?? '-' }}</span>
                                                                </td>
                                                                <td class="text-dark">
                                                                    {{ $tx->keterangan ?? '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border font-sans-serif" style="font-size: 11px;">
                                                                        {{ $tx->kaedah_bayaran ?? 'TUNAI' }}
                                                                    </span>
                                                                </td>
                                                                <td class="text-end font-monospace fw-bold text-danger">
                                                                    - {{ number_format($tx->jumlah, 2) }}
                                                                </td>
                                                                <td class="text-center pe-3">
                                                                    @if($tx->fail_resit_path)
                                                                        <a href="{{ asset('storage/' . $tx->fail_resit_path) }}" target="_blank" class="btn btn-xs btn-outline-danger py-1 px-2" style="font-size: 11px;" title="Lihat Lampiran Baucar">
                                                                            <i class="fa-solid fa-paperclip me-1"></i> Resit
                                                                        </a>
                                                                    @else
                                                                        <span class="text-muted small">-</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5 text-muted border rounded-3 bg-light">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Tiada rekod transaksi perbelanjaan bagi tahun {{ $tahun }}.
                        </div>
                    @endif
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 4: PENYATA BANK (12 BULAN)                                 --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="tab-penyata-bank" role="tabpanel">
                    @php
                        $rekodBankTerkini = $senaraiTutupBulan->first(fn($t) => !empty($t->nama_bank) || !empty($t->no_akaun_bank));
                        $namaBankPaparan = $rekodBankTerkini?->nama_bank ?? $tetapan?->nama_bank ?? $surau->nama_bank ?? null;
                        $noAkaunPaparan = $rekodBankTerkini?->no_akaun_bank ?? $tetapan?->no_akaun_bank ?? $surau->no_akaun_bank ?? null;
                    @endphp

                    <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="fa-solid fa-building-columns text-primary me-2"></i>
                                Rekod Penyata Bank 
                                @if($namaBankPaparan || $noAkaunPaparan)
                                    <span class="text-primary">[{{ $namaBankPaparan ?? 'Bank' }} - {{ $noAkaunPaparan ?? '-' }}]</span>
                                @endif
                                @if($surau->tarikh_pembukaan_akaun)
                                    <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 11px;">
                                        Dibuka: {{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                                (Tahun {{ $tahun }})
                            </h6>
                            <small class="text-muted">Semakan baki penyata bank, tarikh penyata dan muat turun fail dokumen PDF yang dimuat naik oleh Bendahari.</small>
                        </div>
                    </div>

                    @php
                        $namaBulan = [1=>'Januari',2=>'Februari',3=>'Mac',4=>'April',5=>'Mei',6=>'Jun',7=>'Julai',8=>'Ogos',9=>'September',10=>'Oktober',11=>'November',12=>'Disember'];
                        $tutupByKod = $senaraiTutupBulan->keyBy('bulan_tahun');
                    @endphp

                    <div class="table-responsive border rounded-3 mb-4">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="ps-3" style="width: 50px;">Bil.</th>
                                    <th style="width: 140px;">Bulan</th>
                                    <th class="text-center" style="width: 130px;">Tarikh Penyata</th>
                                    <th class="text-end" style="width: 150px;">Baki Penyata (RM)</th>
                                    <th class="text-end" style="width: 150px;">Baki Buku (RM)</th>
                                    <th class="text-center" style="width: 140px;">Status Imbangan</th>
                                    <th class="text-center pe-3" style="width: 140px;">Dokumen Penyata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for($m = 1; $m <= 12; $m++)
                                    @php
                                        $kodBln = sprintf('%04d-%02d', $tahun, $m);
                                        $tb = $tutupByKod->get($kodBln);
                                    @endphp
                                    <tr>
                                        <td class="ps-3 text-muted">{{ $m }}</td>
                                        <td class="fw-bold text-dark">
                                            {{ $namaBulan[$m] }}
                                            <div class="text-muted fw-normal small" style="font-size: 11px;">{{ $kodBln }}</div>
                                        </td>
                                        <td class="text-center">
                                            {{ $tb?->tarikh_penyata ? $tb->tarikh_penyata->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="text-end font-monospace fw-semibold text-dark">
                                            {{ $tb && $tb->baki_penyata_bank !== null ? number_format($tb->baki_penyata_bank, 2) : '-' }}
                                        </td>
                                        <td class="text-end font-monospace text-primary fw-bold">
                                            @if($tb && $tb->baki_akhir_buku !== null)
                                                @php
                                                    $bakiBankPaparan = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                                                    $bakiTunaiPaparan = (float) ($tb->baki_akhir_tunai ?? 0.0);
                                                @endphp
                                                <div>{{ number_format($bakiBankPaparan, 2) }}</div>
                                                <div class="text-muted fw-normal" style="font-size: 10.5px;">Tunai: {{ number_format($bakiTunaiPaparan, 2) }}</div>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($tb && $tb->baki_penyata_bank !== null)
                                                @php
                                                    $bakiBankSemak = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                                                    $selisih = round(abs($bakiBankSemak - (float)$tb->baki_penyata_bank), 2);
                                                @endphp
                                                @if($selisih == 0)
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle font-sans-serif" style="font-size: 11px;">
                                                        <i class="fa-solid fa-check me-1"></i>Seimbang
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-sans-serif" style="font-size: 11px;">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>Beza: RM {{ number_format($selisih, 2) }}
                                                    </span>
                                                @endif
                                            @else
                                                <span class="badge bg-light text-muted border font-sans-serif" style="font-size: 11px;">Tiada Rekod</span>
                                            @endif
                                        </td>
                                        <td class="text-center pe-3">
                                            @if($tb && $tb->fail_penyata_bank_path)
                                                <a href="{{ asset('storage/' . $tb->fail_penyata_bank_path) }}" target="_blank" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 11.5px;">
                                                    <i class="fa-solid fa-file-pdf me-1"></i> Fail Penyata
                                                </a>
                                            @else
                                                <span class="text-muted small">Tiada Fail</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            {{-- 5. BLOK 4 TANDATANGAN & BORANG PERAKUAN PEGAWAI (DIPAPARKAN SELEPAS PEMERIKSA 1 & 2 MENGESAHKAN) --}}
            @php
                $pemeriksa1Selesai = in_array($penyata->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true);
                $pemeriksa2Selesai = in_array($penyata->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);
                $keduaPemeriksaSelesai = $pemeriksa1Selesai && $pemeriksa2Selesai;
            @endphp

            @if($keduaPemeriksaSelesai)
                <div class="mt-4 pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-3 text-uppercase text-center small">
                        PERAKUAN PEGAWAI &amp; PENGESAHAN AUDIT AGMEN SURAU
                    </h6>

                    <div class="row g-3">
                        <!-- 1. BENDAHARI SURAU -->
                        <div class="col-12 col-md-3">
                            <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                                <div>
                                    <span class="badge bg-secondary-subtle text-dark small mb-2">Disediakan Oleh:</span>
                                    <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaBendahari }}</div>
                                    <div class="small text-muted">Bendahari Surau</div>
                                </div>
                                <div class="border-top pt-2 mt-3">
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle small">
                                        <i class="fa-solid fa-check me-1"></i>Telah Disediakan
                                    </span>
                                    @if($penyata->tarikh_dihantar)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyata->tarikh_dihantar->format('d/m/Y') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 2. PENGERUSI SURAU (FOKUS UTAMA BORANG PERAKUAN) -->
                        <div class="col-12 col-md-3">
                            <div class="p-3 rounded-3 border text-center h-100 d-flex flex-column justify-content-between {{ $penyata->status_pengerusi === 'DISAHKAN' ? 'bg-success bg-opacity-10 border-success' : 'bg-warning bg-opacity-10 border-warning' }}" style="min-height: 180px;">
                                <div>
                                    <span class="badge {{ $penyata->status_pengerusi === 'DISAHKAN' ? 'bg-success' : 'bg-warning text-dark' }} small mb-2">
                                        Disahkan Oleh (Pengerusi):
                                    </span>
                                    <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPengerusi }}</div>
                                    <div class="small text-muted">Pengerusi Surau</div>
                                </div>

                                <div class="border-top pt-2 mt-3">
                                    @if($penyata->status_pengerusi === 'DISAHKAN')
                                        <div class="badge bg-success text-white py-1 px-2 mb-1">
                                            <i class="fa-solid fa-circle-check me-1"></i>PERAKUAN DISAHKAN
                                        </div>
                                        <div class="text-muted" style="font-size: 10.5px;">
                                            {{ $penyata->pengerusi_disahkan_at ? $penyata->pengerusi_disahkan_at->format('d/m/Y H:i') : ($penyata->tarikh_disahkan_pengerusi ? $penyata->tarikh_disahkan_pengerusi->format('d/m/Y H:i') : now()->format('d/m/Y')) }}
                                        </div>
                                        @if($penyata->catatan_pengerusi)
                                            <div class="small text-dark mt-1" style="font-size: 11px;"><em>"{{ $penyata->catatan_pengerusi }}"</em></div>
                                        @endif
                                    @else
                                        <span class="badge bg-warning text-dark small">
                                            <i class="fa-solid fa-clock me-1"></i>Menunggu Perakuan Anda
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 3. PEMERIKSA KIRA-KIRA 1 -->
                        <div class="col-12 col-md-3">
                            <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                                <div>
                                    <span class="badge bg-secondary-subtle text-dark small mb-2">Diperiksa Oleh (1):</span>
                                    <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPemeriksa1 }}</div>
                                    <div class="small text-muted">Pemeriksa Kira-Kira 1</div>
                                </div>
                                <div class="border-top pt-2 mt-3">
                                    <span class="badge bg-success text-white small"><i class="fa-solid fa-check me-1"></i>Audit Diperakukan</span>
                                    @if($penyata->pemeriksa_1_diperaku_at)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyata->pemeriksa_1_diperaku_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if($penyata->catatan_pemeriksa_1)
                                        <div class="small text-dark mt-1" style="font-size: 11px;"><em>"{{ $penyata->catatan_pemeriksa_1 }}"</em></div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 4. PEMERIKSA KIRA-KIRA 2 -->
                        <div class="col-12 col-md-3">
                            <div class="p-3 rounded-3 border bg-light text-center h-100 d-flex flex-column justify-content-between" style="min-height: 180px;">
                                <div>
                                    <span class="badge bg-secondary-subtle text-dark small mb-2">Diperiksa Oleh (2):</span>
                                    <div class="fw-bold text-dark mt-2" style="font-size: 13px;">{{ $namaPemeriksa2 }}</div>
                                    <div class="small text-muted">Pemeriksa Kira-Kira 2</div>
                                </div>
                                <div class="border-top pt-2 mt-3">
                                    <span class="badge bg-success text-white small"><i class="fa-solid fa-check me-1"></i>Audit Diperakukan</span>
                                    @if($penyata->pemeriksa_2_diperaku_at)
                                        <div class="text-muted" style="font-size: 10px;">{{ $penyata->pemeriksa_2_diperaku_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if($penyata->catatan_pemeriksa_2)
                                        <div class="small text-dark mt-1" style="font-size: 11px;"><em>"{{ $penyata->catatan_pemeriksa_2 }}"</em></div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="card border border-warning-subtle bg-warning bg-opacity-10 rounded-3 mt-4 mb-2 p-3 text-center">
                    <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                        <i class="fa-solid fa-lock text-warning fa-lg"></i>
                        <h6 class="fw-bold text-dark mb-0">Bahagian Perakuan Pegawai Ditutup Sementara</h6>
                    </div>
                    <p class="text-muted small mb-0" style="max-width: 600px; margin: 0 auto;">
                        Seksyen 4 Perakuan &amp; Tandatangan Pegawai ini akan dipaparkan secara rasmi selepas <strong>Pemeriksa Kira-Kira 1 &amp; 2</strong> selesai membuat semakan dan pengesahan audit.
                    </p>
                    <div class="d-flex justify-content-center gap-3 mt-2">
                        <span class="badge {{ $pemeriksa1Selesai ? 'bg-success' : 'bg-secondary' }} px-3 py-1 font-sans-serif">
                            <i class="fa-solid {{ $pemeriksa1Selesai ? 'fa-check' : 'fa-clock' }} me-1"></i> Pemeriksa Kira-Kira 1: {{ $pemeriksa1Selesai ? 'Selesai' : 'Menunggu' }}
                        </span>
                        <span class="badge {{ $pemeriksa2Selesai ? 'bg-success' : 'bg-secondary' }} px-3 py-1 font-sans-serif">
                            <i class="fa-solid {{ $pemeriksa2Selesai ? 'fa-check' : 'fa-clock' }} me-1"></i> Pemeriksa Kira-Kira 2: {{ $pemeriksa2Selesai ? 'Selesai' : 'Menunggu' }}
                        </span>
                    </div>
                </div>
            @endif

        </div>
    </div>

</div>

{{-- FORM PENGESAHAN PENGERUSI --}}
<form id="formSahkanPenyata" action="{{ route('pengerusi.penyata_v2.sahkan', $tahun) }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="catatan" id="catatanPengerusiInput" value="">
</form>

{{-- MODAL KUIRI PENGERUSI --}}
<div class="modal fade" id="modalKuiriPengerusi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i> Kemukakan Kuiri Penyata Tahunan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pengerusi.penyata_v2.kuiri', $tahun) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">
                        Sila nyatakan catatan pembetulan yang perlu disemak semula oleh Bendahari bagi Penyata Kewangan Tahun <strong>{{ $tahun }}</strong>.
                    </p>
                    <textarea name="catatan" class="form-control" rows="4" placeholder="Cth: Sila semak semula baki pembukaan tahunan atau perbezaan baki bank..." required></textarea>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Hantar Kuiri ke Bendahari
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- SWEETALERT2 SCRIPT --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const handleSahkan = function (e) {
        if (e) e.preventDefault();
        const form = document.getElementById('formSahkanPenyata');
        if (!form) {
            console.error('Borang formSahkanPenyata tidak ditemui.');
            return;
        }

        Swal.fire({
            title: 'Pengesahan Penyata Tahunan?',
            html: `Adakah anda selaku Pengerusi Surau mengesahkan <strong>Penyata Pendapatan &amp; Perbelanjaan Tahunan {{ $tahun }}</strong> ini untuk dimajukan kepada Pemeriksa Kira-Kira bagi proses pengauditan rasmi?`,
            icon: 'question',
            input: 'textarea',
            inputPlaceholder: 'Catatan pengesahan Pengerusi (pilihan)...',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fa-solid fa-check-circle me-1"></i> Ya, Sahkan Penyata',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                const catatanInput = document.getElementById('catatanPengerusiInput');
                if (catatanInput && result.value) {
                    catatanInput.value = result.value;
                }
                Swal.fire({
                    title: 'Memproses...',
                    text: 'Sila tunggu sebentar sementara pengesahan diproses dan e-mel notifikasi dihantar.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                form.submit();
            }
        });
    };

    const btnTop = document.getElementById('btnSahkanTop');
    if (btnTop) btnTop.addEventListener('click', handleSahkan);

    const btnBawah = document.getElementById('btnSahkanBawah');
    if (btnBawah) btnBawah.addEventListener('click', handleSahkan);
});
</script>
@endsection
