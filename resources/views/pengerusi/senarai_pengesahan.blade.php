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
                    <i class="fa-solid fa-stamp fa-lg"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.70rem; letter-spacing:0.05em;">
                            MODUL KEWANGAN &bull; PENGESAHAN PENGERUSI
                        </span>
                        @if($menungguCount > 0)
                            <span class="badge bg-warning text-dark fw-bold" style="font-size:0.70rem;">
                                <i class="fa-solid fa-bell me-1"></i> {{ $menungguCount }} Menunggu Pengesahan
                            </span>
                        @else
                            <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.70rem;">
                                <i class="fa-solid fa-check me-1"></i> Tiada Tindakan Tertunggak
                            </span>
                        @endif
                        @if($kuiriCount > 0)
                            <span class="badge bg-danger text-white fw-bold" style="font-size:0.70rem;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $kuiriCount }} Dalam Kuiri
                            </span>
                        @endif
                    </div>
                    <h4 class="fw-bold mb-0 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50">
                        <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi Direkod' }}</strong> &bull; Tugasan Pengesahan Laporan Aliran Bulanan
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="border border-white border-opacity-25 rounded-3 px-3 py-2 text-white" style="background: rgba(255, 255, 255, 0.15);">
                    <div style="font-size: 10.5px; opacity: 0.85;">BAKI BUKU TUNAI ({{ $tahun }})</div>
                    <div class="fw-bold fs-5 lh-1 mt-1">RM {{ number_format($bakiAkhirBuku, 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 2. BAR SEBARIS: PENAPIS TAHUN, STATUS PENYATA TAHUNAN & PINTASAN PENGERUSI ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-2 px-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-bold text-dark small"><i class="fa-solid fa-inbox text-primary me-1"></i> Peti Masuk Pengesahan Transaksi</span>
                @if(isset($senaraiTahun) && $senaraiTahun->count() > 1)
                    <form action="{{ route('pengerusi.pengesahan.index') }}" method="GET" class="d-inline-flex align-items-center gap-1 m-0">
                        <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach($senaraiTahun as $thnOpt)
                                <option value="{{ $thnOpt }}" {{ (int) $tahun === (int) $thnOpt ? 'selected' : '' }}>Tahun {{ $thnOpt }}</option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <span class="badge bg-light text-dark border">Tahun {{ $tahun }}</span>
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('pengerusi.dashboard') }}" class="btn btn-light btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-gauge-high me-1"></i> Dashboard Pengerusi
                </a>
                <a href="{{ route('pengerusi.penyata_v2.show', $tahun) }}" class="btn {{ ($penyataTahunan?->status_pengerusi ?? 'DRAF') === 'MENUNGGU' ? 'btn-warning text-dark fw-bold' : 'btn-outline-primary fw-semibold' }} btn-sm shadow-sm">
                    <i class="fa-solid fa-file-signature me-1"></i> Pengesahan Penyata Tahunan ({{ $tahun }})
                    @if(($penyataTahunan?->status_pengerusi ?? 'DRAF') === 'MENUNGGU')
                        <span class="badge bg-dark text-white ms-1" style="font-size: 10px;">Menunggu</span>
                    @elseif(($penyataTahunan?->status_pengerusi ?? 'DRAF') === 'DISAHKAN')
                        <span class="badge bg-success text-white ms-1" style="font-size: 10px;">Disahkan</span>
                    @endif
                </a>
                @if($penyataTahunan && $penyataTahunan->sudahLengkapDiaudit())
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold shadow-sm">
                        <i class="fa-solid fa-file-pdf me-1"></i> PDF Tahunan
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold shadow-sm opacity-75" disabled
                            title="PDF Tahunan hanya boleh dicetak selepas disahkan Pengerusi serta diperakukan Pemeriksa Kira-Kira 1 &amp; 2">
                        <i class="fa-solid fa-lock me-1"></i> PDF Tahunan Terkunci
                    </button>
                @endif
                @if(Auth::user()->hasAnyRole(['surau', 'bendahari']))
                    <a href="{{ route('surau.kewangan_v2.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold shadow-sm">
                        <i class="fa-solid fa-book-bookmark me-1"></i> Lejar Kewangan V2
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-3 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning border-0 shadow-sm mb-3 alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── 3. NAV TABS: MENUNGGU TINDAKAN vs SEJARAH DISAHKAN ── --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <ul class="nav nav-pills card-header-pills" id="pengesahanTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold position-relative px-3 py-2" id="tab-menunggu" data-bs-toggle="pill" data-bs-target="#content-menunggu" type="button" role="tab">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Memerlukan Pengesahan Pengerusi
                        @if($menungguCount > 0)
                            <span class="badge bg-danger ms-1">{{ $menungguCount }}</span>
                        @endif
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold px-3 py-2 text-secondary" id="tab-selesai" data-bs-toggle="pill" data-bs-target="#content-selesai" type="button" role="tab">
                        <i class="fa-solid fa-circle-check me-1 text-success"></i> Sejarah Telah Disahkan ({{ $disahkanCount }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-3 pt-0">
            <div class="tab-content" id="pengesahanTabsContent">

                {{-- ============================================================== --}}
                {{-- TAB 1: SENARAI YANG MEMERLUKAN TINDAKAN PENGERUSI (UTAMA)     --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade show active" id="content-menunggu" role="tabpanel">
                    @if($senaraiMenunggu->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px; width: 100%;">
                                <thead class="table-light text-secondary">
                                    <tr>
                                        <th class="ps-3" style="width: 160px;">Bulan</th>
                                        <th class="text-end" style="width: 130px;">Baki Awal (RM)</th>
                                        <th class="text-end" style="width: 140px;">Pendapatan (RM)</th>
                                        <th class="text-end" style="width: 140px;">Perbelanjaan (RM)</th>
                                        <th class="text-end" style="width: 140px;">Baki Buku (RM)</th>
                                        <th class="text-end" style="width: 160px;">Penyata Bank (RM)</th>
                                        <th class="text-center" style="width: 160px;">Status</th>
                                        <th class="text-center pe-3" style="width: 140px;">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($senaraiMenunggu as $b)
                                        @php
                                            $isKuiri = $b['status'] === 'KUIRI';
                                            $adaSekatan = !empty($b['sekatan']);
                                            $rowClass = $isKuiri
                                                ? 'table-danger'
                                                : ($adaSekatan ? '' : 'table-warning');
                                        @endphp
                                        <tr class="{{ $rowClass }}">
                                            {{-- 1. BULAN --}}
                                            <td class="ps-3 fw-bold text-dark text-nowrap">
                                                <i class="fa-regular fa-calendar-check text-primary me-1"></i>
                                                {{ $b['nama_bulan'] }}
                                                @if($b['tarikh_dihantar'])
                                                    <div class="text-muted fw-normal" style="font-size: 11px;">
                                                        Dihantar: {{ $b['tarikh_dihantar']->format('d/m/Y') }}
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- 2. BAKI AWAL (RM) --}}
                                            <td class="text-end text-muted font-monospace">
                                                {{ number_format($b['baki_awal'], 2) }}
                                            </td>

                                            {{-- 3. PENDAPATAN (RM) --}}
                                            <td class="text-end text-success fw-semibold font-monospace">
                                                + {{ number_format($b['pendapatan'], 2) }}
                                            </td>

                                            {{-- 4. PERBELANJAAN (RM) --}}
                                            <td class="text-end text-danger fw-semibold font-monospace">
                                                - {{ number_format($b['perbelanjaan'], 2) }}
                                            </td>

                                            {{-- 5. BAKI BUKU (RM) --}}
                                            <td class="text-end fw-bold text-primary font-monospace">
                                                {{ number_format($b['baki_buku'], 2) }}
                                            </td>

                                            {{-- 6. PENYATA BANK (RM) --}}
                                            <td class="text-end font-monospace">
                                                @include('pengerusi.partials._sel_penyata_bank', ['b' => $b])
                                            </td>

                                            {{-- 7. STATUS --}}
                                            <td class="text-center">
                                                @if($b['status'] === 'MENUNGGU')
                                                    @if($adaSekatan)
                                                        @php
                                                            $namaSekatRingkas = \Carbon\Carbon::createFromFormat('Y-m', $b['sekatan']['bulan_sekat'])->locale('ms')->translatedFormat('M Y');
                                                        @endphp
                                                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1" style="font-size: 0.72rem;" title="Sahkan {{ $namaSekatRingkas }} terlebih dahulu">
                                                            <i class="fa-solid fa-lock me-1"></i>Tunggu {{ $namaSekatRingkas }}
                                                        </span>
                                                    @else
                                                        <span class="badge bg-warning text-dark px-2 py-1 fw-bold shadow-sm" style="font-size: 0.75rem;">
                                                            <i class="fa-solid fa-clock me-1"></i>Menunggu Pengesahan
                                                        </span>
                                                    @endif
                                                @elseif($isKuiri)
                                                    <span class="badge bg-danger px-2 py-1" style="font-size: 0.75rem;">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>Dalam Kuiri
                                                    </span>
                                                    @if(!empty($b['catatan_pengerusi']))
                                                        <div class="text-danger small mt-1 text-truncate" style="font-size: 11px; max-width: 170px;" title="{{ $b['catatan_pengerusi'] }}">
                                                            "{{ $b['catatan_pengerusi'] }}"
                                                        </div>
                                                    @endif
                                                @endif
                                            </td>

                                            {{-- 8. TINDAKAN --}}
                                            <td class="text-center pe-3">
                                                @if($isKuiri)
                                                    <a href="{{ route('pengerusi.aliran_v2.show', $b['kod']) }}" class="btn btn-sm btn-outline-danger fw-semibold">
                                                        <i class="fa-solid fa-eye me-1"></i> Lihat Kuiri
                                                    </a>
                                                @elseif($adaSekatan)
                                                    <a href="{{ route('pengerusi.aliran_v2.show', $b['kod']) }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                                                        <i class="fa-solid fa-eye me-1"></i> Semak Sahaja
                                                    </a>
                                                @else
                                                    <a href="{{ route('pengerusi.aliran_v2.show', $b['kod']) }}" class="btn btn-sm btn-primary fw-bold shadow-sm">
                                                        <i class="fa-solid fa-stamp me-1"></i> Semak &amp; Sahkan
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        {{-- PAPARAN KEKOSONGAN JIKA TIADA REKOD MENUNGGU --}}
                        <div class="text-center py-5 my-3">
                            <div class="mb-3">
                                <div class="d-inline-flex p-3 rounded-circle bg-success bg-opacity-10 text-success">
                                    <i class="fa-regular fa-circle-check fa-3x"></i>
                                </div>
                            </div>
                            <h5 class="fw-bold text-dark mb-1">Tiada Laporan Yang Memerlukan Pengesahan Pengerusi</h5>
                            <p class="text-muted small mb-3" style="max-width: 520px; margin: 0 auto;">
                                Tiada permohonan pengesahan transaksi bulanan yang sedang menanti tindakan anda buat masa ini. Laporan bulanan akan dipaparkan di sini secara automatik sebaik sahaja Bendahari mengemukakan penutupan akaun bulanan.
                            </p>
                            @if($disahkanCount > 0)
                                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" onclick="document.getElementById('tab-selesai').click();">
                                    <i class="fa-solid fa-list-check me-1"></i> Lihat Sejarah Laporan Telah Disahkan ({{ $disahkanCount }})
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- ============================================================== --}}
                {{-- TAB 2: SEJARAH LAPORAN YANG TELAH DISAHKAN (ARKIB/SEMAKAN)    --}}
                {{-- ============================================================== --}}
                <div class="tab-pane fade" id="content-selesai" role="tabpanel">
                    @if($senaraiSelesai->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px; width: 100%;">
                                <thead class="table-light text-secondary">
                                    <tr>
                                        <th class="ps-3" style="width: 160px;">Bulan</th>
                                        <th class="text-end" style="width: 130px;">Baki Awal (RM)</th>
                                        <th class="text-end" style="width: 140px;">Pendapatan (RM)</th>
                                        <th class="text-end" style="width: 140px;">Perbelanjaan (RM)</th>
                                        <th class="text-end" style="width: 140px;">Baki Buku (RM)</th>
                                        <th class="text-end" style="width: 160px;">Penyata Bank (RM)</th>
                                        <th class="text-center" style="width: 160px;">Status</th>
                                        <th class="text-center pe-3" style="width: 140px;">Lihat / Cetak</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($senaraiSelesai as $b)
                                        <tr>
                                            {{-- 1. BULAN --}}
                                            <td class="ps-3 fw-bold text-dark text-nowrap">
                                                <i class="fa-regular fa-calendar-check text-primary me-1"></i>
                                                {{ $b['nama_bulan'] }}
                                                @if($b['tarikh_disahkan'])
                                                    <div class="text-muted fw-normal" style="font-size: 11px;">
                                                        Disahkan: {{ $b['tarikh_disahkan']->format('d/m/Y') }}
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- 2. BAKI AWAL (RM) --}}
                                            <td class="text-end text-muted font-monospace">
                                                {{ number_format($b['baki_awal'], 2) }}
                                            </td>

                                            {{-- 3. PENDAPATAN (RM) --}}
                                            <td class="text-end text-success fw-semibold font-monospace">
                                                + {{ number_format($b['pendapatan'], 2) }}
                                            </td>

                                            {{-- 4. PERBELANJAAN (RM) --}}
                                            <td class="text-end text-danger fw-semibold font-monospace">
                                                - {{ number_format($b['perbelanjaan'], 2) }}
                                            </td>

                                            {{-- 5. BAKI BUKU (RM) --}}
                                            <td class="text-end fw-bold text-primary font-monospace">
                                                {{ number_format($b['baki_buku'], 2) }}
                                            </td>

                                            {{-- 6. PENYATA BANK (RM) --}}
                                            <td class="text-end font-monospace">
                                                @include('pengerusi.partials._sel_penyata_bank', ['b' => $b])
                                            </td>

                                            {{-- 7. STATUS --}}
                                            <td class="text-center">
                                                <span class="badge bg-success px-2 py-1" style="font-size: 0.75rem;">
                                                    <i class="fa-solid fa-circle-check me-1"></i>Disahkan
                                                </span>
                                            </td>

                                            {{-- 8. LIHAT / CETAK --}}
                                            <td class="text-center pe-3">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <a href="{{ route('pengerusi.aliran_v2.show', $b['kod']) }}" class="btn btn-sm btn-outline-primary fw-semibold" title="Lihat Perincian Transaksi">
                                                        <i class="fa-solid fa-eye me-1"></i> Lihat
                                                    </a>
                                                    <a href="{{ route('surau.kewangan_v2.aliran.pdf', $b['kod']) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak PDF Aliran">
                                                        <i class="fa-solid fa-file-pdf text-danger"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Tiada rekod laporan yang telah disahkan lagi.
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>

</div>
@endsection
