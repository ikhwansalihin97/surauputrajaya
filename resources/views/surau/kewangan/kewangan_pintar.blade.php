@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- HEADER & PENUKAR VIEW (HARIAN / BULANAN / TAHUNAN) --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4 gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary px-2.5 py-1 text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Paparan Baharu</span>
                <span class="text-muted small">&bull; {{ $surau->nama_surau }}</span>
            </div>
            <h4 class="fw-bold mb-1" style="color: #0f172a;">
                <i class="fa-solid fa-chart-pie text-primary me-2"></i>Pusat Kewangan Surau
            </h4>
            <p class="text-muted small mb-0">
                Gambaran lengkap kewangan surau mengikut pecahan masa Harian, Bulanan, dan Tahunan.
            </p>
        </div>

        {{-- SWITCHER VIEW BUTTONS --}}
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <div class="btn-group p-1 bg-white border rounded-pill shadow-sm" role="group">
                <a href="{{ route('surau.kewangan_pintar.index', ['view' => 'harian', 'tarikh' => $tarikhDipilih]) }}" 
                   class="btn btn-sm rounded-pill px-3 fw-bold {{ $viewAktif === 'harian' ? 'btn-primary' : 'btn-light text-muted' }}">
                    <i class="fa-regular fa-calendar-day me-1"></i> 1. Harian
                </a>
                <a href="{{ route('surau.kewangan_pintar.index', ['view' => 'bulanan', 'bulan' => $bulanDipilih]) }}" 
                   class="btn btn-sm rounded-pill px-3 fw-bold {{ $viewAktif === 'bulanan' ? 'btn-primary' : 'btn-light text-muted' }}">
                    <i class="fa-regular fa-calendar me-1"></i> 2. Bulanan
                </a>
                <a href="{{ route('surau.kewangan_pintar.index', ['view' => 'tahunan', 'tahun' => $tahunSemasa]) }}" 
                   class="btn btn-sm rounded-pill px-3 fw-bold {{ $viewAktif === 'tahunan' ? 'btn-primary' : 'btn-light text-muted' }}">
                    <i class="fa-solid fa-chart-line me-1"></i> 3. Tahunan
                </a>
            </div>

            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahTransaksi">
                <i class="fa-solid fa-plus-circle me-1"></i> + Rekod Transaksi
            </button>
            <a href="{{ route('surau.kewangan.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Kembali ke format asal 4 Tab">
                <i class="fa-solid fa-arrow-right-arrow-left me-1"></i> View Format Asal
            </a>
        </div>
    </div>

    {{-- ALERT MESSAGES --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- 1. PAPARAN HARIAN (DAILY LEDGER VIEW)                                     --}}
    {{-- ========================================================================= --}}
    @if($viewAktif === 'harian')
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="row align-items-center g-3 mb-4">
                    <div class="col-md-6">
                        <h5 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-calendar-day text-primary me-2"></i>Buku Tunai Harian
                        </h5>
                        <div class="text-muted small">
                            Tarikh Dipilih: <strong>{{ \Carbon\Carbon::parse($tarikhDipilih)->locale('ms')->translatedFormat('l, d F Y') }}</strong>
                            @if($isHarianTerkunci)
                                <span class="badge bg-warning text-dark ms-2"><i class="fa-solid fa-lock me-1"></i>Bulan Dikunci</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-2"><i class="fa-solid fa-lock-open me-1"></i>Boleh Rekod</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <form action="{{ route('surau.kewangan_pintar.index') }}" method="GET" class="d-inline-flex gap-2">
                            <input type="hidden" name="view" value="harian">
                            <input type="date" name="tarikh" class="form-control form-control-sm" value="{{ $tarikhDipilih }}" max="{{ date('Y-m-d') }}" onchange="this.form.submit()">
                            <a href="{{ route('surau.kewangan_pintar.index', ['view' => 'harian', 'tarikh' => date('Y-m-d')]) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                                Hari Ini
                            </a>
                        </form>
                    </div>
                </div>

                {{-- 3 KAD RINGKASAN HARIAN --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card border-0 bg-success-subtle p-3 rounded-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-success fw-bold text-uppercase" style="font-size: 11px;">Kutipan Masuk Hari Ini</small>
                                    <h4 class="fw-bold text-success mb-0 mt-1">+ RM {{ number_format($harianPendapatan, 2) }}</h4>
                                </div>
                                <div class="rounded-circle bg-white text-success d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                                    <i class="fa-solid fa-arrow-down"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 bg-danger-subtle p-3 rounded-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-danger fw-bold text-uppercase" style="font-size: 11px;">Bayaran Keluar Hari Ini</small>
                                    <h4 class="fw-bold text-danger mb-0 mt-1">- RM {{ number_format($harianPerbelanjaan, 2) }}</h4>
                                </div>
                                <div class="rounded-circle bg-white text-danger d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                                    <i class="fa-solid fa-arrow-up"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 bg-primary-subtle p-3 rounded-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-primary fw-bold text-uppercase" style="font-size: 11px;">Lebihan Bersih Hari Ini</small>
                                    <h4 class="fw-bold {{ $harianBaki >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                                        RM {{ number_format($harianBaki, 2) }}
                                    </h4>
                                </div>
                                <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                                    <i class="fa-solid fa-scale-balanced"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- JADUAL TRANSAKSI HARIAN --}}
                <div class="table-responsive border rounded-3">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 50px;">#</th>
                                <th>Jenis</th>
                                <th>Kategori</th>
                                <th>Keterangan / Butiran</th>
                                <th>No. Resit/Baucar</th>
                                <th class="text-end">Jumlah (RM)</th>
                                <th class="text-center" style="width: 80px;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($harianTransaksi as $index => $t)
                                <tr>
                                    <td class="ps-3 text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        @if($t->jenis === 'PENDAPATAN')
                                            <span class="badge bg-success"><i class="fa-solid fa-arrow-down me-1"></i>Masuk</span>
                                        @else
                                            <span class="badge bg-danger"><i class="fa-solid fa-arrow-up me-1"></i>Keluar</span>
                                        @endif
                                    </td>
                                    <td><span class="fw-semibold">{{ $t->kategori }}</span></td>
                                    <td>
                                        <div>{{ $t->keterangan }}</div>
                                        @if($t->fail_resit_path)
                                            <a href="{{ asset('storage/' . $t->fail_resit_path) }}" target="_blank" class="small text-decoration-none">
                                                <i class="fa-solid fa-paperclip me-1"></i>Lampiran Resit
                                            </a>
                                        @endif
                                    </td>
                                    <td>{{ $t->no_resit_baucar ?: '-' }}</td>
                                    <td class="text-end fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                        {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                                    </td>
                                    <td class="text-center">
                                        @if(!$isHarianTerkunci && in_array($t->status_pengesahan_pengerusi, ['DRAF', 'KUIRI']))
                                            <form action="{{ route('surau.kewangan.transaksi.destroy', $t) }}" method="POST" onsubmit="return confirm('Adakah anda pasti memadam transaksi ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Padam Transaksi">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted" title="Telah dikunci"><i class="fa-solid fa-lock"></i></span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                                        Tiada rekod transaksi kewangan pada tarikh <strong>{{ \Carbon\Carbon::parse($tarikhDipilih)->format('d/m/Y') }}</strong>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- 2. PAPARAN BULANAN (MONTHLY CASH FLOW & RECONCILIATION)                    --}}
    {{-- ========================================================================= --}}
    @if($viewAktif === 'bulanan')
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
                            <div>
                                <h5 class="fw-bold mb-1 text-dark">
                                    <i class="fa-solid fa-calendar-check text-primary me-2"></i>Laporan Aliran Bulanan
                                </h5>
                                <div class="text-muted small">
                                    Bulan Dipilih: <strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $bulanDipilih)->locale('ms')->translatedFormat('F Y') }}</strong>
                                </div>
                            </div>
                            <form action="{{ route('surau.kewangan_pintar.index') }}" method="GET" class="d-inline-flex gap-2">
                                <input type="hidden" name="view" value="bulanan">
                                <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()">
                                    @php $tahunNow = (int) date('Y'); @endphp
                                    @for($m = 1; $m <= 12; $m++)
                                        @php
                                            $mCode = sprintf('%04d-%02d', $tahunNow, $m);
                                            $mName = [1=>'Januari',2=>'Februari',3=>'Mac',4=>'April',5=>'Mei',6=>'Jun',7=>'Julai',8=>'Ogos',9=>'September',10=>'Oktober',11=>'November',12=>'Disember'][$m];
                                        @endphp
                                        <option value="{{ $mCode }}" {{ $bulanDipilih === $mCode ? 'selected' : '' }}>
                                            {{ $mName }} {{ $tahunNow }}
                                        </option>
                                    @endfor
                                </select>
                            </form>
                        </div>

                        {{-- 4 KAD ALIRAN BULANAN --}}
                        <div class="row g-2 mb-4 text-center">
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-light rounded-3 border">
                                    <small class="text-muted d-block mb-1" style="font-size: 11px;">Baki Bawa Ke Hadapan</small>
                                    <strong class="text-dark">RM {{ number_format($bakiBawaKeHadapan, 2) }}</strong>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-success-subtle rounded-3 border border-success-subtle">
                                    <small class="text-success d-block mb-1" style="font-size: 11px;">Jumlah Masuk (+)</small>
                                    <strong class="text-success">RM {{ number_format($bulananPendapatan, 2) }}</strong>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-danger-subtle rounded-3 border border-danger-subtle">
                                    <small class="text-danger d-block mb-1" style="font-size: 11px;">Jumlah Keluar (-)</small>
                                    <strong class="text-danger">RM {{ number_format($bulananPerbelanjaan, 2) }}</strong>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-primary-subtle rounded-3 border border-primary-subtle">
                                    <small class="text-primary d-block mb-1" style="font-size: 11px;">Baki Akhir Buku Tunai</small>
                                    <strong class="text-primary">RM {{ number_format($bakiAkhirBulan, 2) }}</strong>
                                </div>
                            </div>
                        </div>

                        {{-- JADUAL TRANSAKSI BULAN TERPILIH --}}
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-muted text-uppercase">Senarai Transaksi Bulan {{ $bulanDipilih }}</span>
                            <a href="{{ route('surau.kewangan.aliran.pdf', $bulanDipilih) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="fa-solid fa-file-pdf me-1"></i> Cetak Laporan Aliran (PDF)
                            </a>
                        </div>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Tarikh</th>
                                        <th>Kategori</th>
                                        <th>Keterangan</th>
                                        <th class="text-end pe-3">Jumlah (RM)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($bulananTransaksi as $t)
                                        <tr>
                                            <td class="ps-3 text-nowrap">{{ $t->tarikh->format('d/m/Y') }}</td>
                                            <td><span class="badge bg-light text-dark border">{{ $t->kategori }}</span></td>
                                            <td>{{ $t->keterangan }}</td>
                                            <td class="text-end pe-3 fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                                {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                Tiada rekod transaksi pada bulan ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SIDEBAR KANAN: STATUS SEMAKAN & PENYATA BANK --}}
            <div class="col-lg-4">
                {{-- STATUS PENGESAHAN PENGERUSI --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-2">
                            <i class="fa-solid fa-stamp text-primary me-2"></i>Status Pengesahan Pengerusi
                        </h6>
                        @if($pengesahanAliran)
                            @if($pengesahanAliran->status === 'DISAHKAN')
                                <div class="alert alert-success py-2 px-3 mb-2 small">
                                    <i class="fa-solid fa-check-circle me-1"></i> <strong>DISAHKAN OLEH PENGERUSI</strong>
                                    <div class="mt-1" style="font-size: 11px;">Tarikh: {{ $pengesahanAliran->tarikh_tindakan?->format('d/m/Y H:i') }}</div>
                                </div>
                            @elseif($pengesahanAliran->status === 'MENUNGGU')
                                <div class="alert alert-warning py-2 px-3 mb-2 small">
                                    <i class="fa-solid fa-clock me-1"></i> <strong>MENUNGGU SEMAKAN PENGERUSI</strong>
                                    <div class="mt-1" style="font-size: 11px;">Telah dihantar; menanti semakan pengerusi.</div>
                                </div>
                            @elseif($pengesahanAliran->status === 'KUIRI')
                                <div class="alert alert-danger py-2 px-3 mb-2 small">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <strong>ADA KUIRI PEMBETULAN</strong>
                                    <div class="mt-1"><em>"{{ $pengesahanAliran->catatan }}"</em></div>
                                </div>
                            @endif
                        @else
                            <div class="alert alert-secondary py-2 px-3 mb-2 small text-muted">
                                <i class="fa-solid fa-pencil me-1"></i> <strong>DRAF / BELUM DIHANTAR</strong>
                            </div>
                        @endif

                        @if(!$pengesahanAliran || $pengesahanAliran->status === 'KUIRI')
                            <form action="{{ route('surau.kewangan.aliran.hantar') }}" method="POST">
                                @csrf
                                <input type="hidden" name="bulan" value="{{ $bulanDipilih }}">
                                <button type="submit" class="btn btn-warning btn-sm w-100 fw-bold shadow-sm" onclick="return confirm('Adakah anda pasti mahu menghantar transaksi bulan ini kepada Pengerusi?');">
                                    <i class="fa-solid fa-paper-plane me-1"></i> Hantar Semakan ke Pengerusi
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- PENYATA BANK BULANAN --}}
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="fa-solid fa-building-columns text-primary me-2"></i>Penyata Bank
                            </h6>
                            <button type="button" class="btn btn-xs btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalPenyataBank">
                                <i class="fa-solid fa-upload me-1"></i> Muat Naik
                            </button>
                        </div>

                        @if($penyataBankBulan)
                            <div class="bg-light p-2.5 rounded-3 border small mb-2">
                                <div><strong>{{ $penyataBankBulan->nama_bank }}</strong></div>
                                <div class="text-muted" style="font-size: 11px;">No. Akaun: {{ $penyataBankBulan->no_akaun }}</div>
                                <div class="mt-2 d-flex justify-content-between">
                                    <span class="text-muted">Baki Akhir Penyata:</span>
                                    <strong class="text-success">RM {{ number_format($penyataBankBulan->baki_penyata, 2) }}</strong>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('surau.kewangan.penyata_bank.download', $penyataBankBulan) }}" class="btn btn-outline-secondary btn-sm flex-grow-1" target="_blank">
                                    <i class="fa-solid fa-eye me-1"></i> Lihat Fail
                                </a>
                            </div>
                        @else
                            <p class="text-muted small mb-0 py-2">
                                Tiada penyata bank dimuat naik bagi bulan {{ $bulanDipilih }}.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- 3. PAPARAN TAHUNAN (ANNUAL FINANCIAL STATEMENT & AGM PACK)                --}}
    {{-- ========================================================================= --}}
    @if($viewAktif === 'tahunan')
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
                    <div>
                        <h5 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-chart-line text-primary me-2"></i>Penyata Kewangan Tahunan
                        </h5>
                        <div class="text-muted small">
                            Tahun Kewangan: <strong>{{ $tahunSemasa }}</strong> &bull; Persediaan Audit &amp; AGM Bil. 2
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('surau.kewangan.penyata.pdf_tahunan', ['tahun' => $tahunSemasa]) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="fa-solid fa-file-pdf me-1"></i> Cetak Penyata Tahunan (PDF)
                        </a>
                    </div>
                </div>

                {{-- 3 KAD RINGKASAN TAHUNAN --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card border-0 bg-success-subtle p-3 rounded-3 text-center">
                            <small class="text-success fw-bold text-uppercase" style="font-size: 11px;">Jumlah Pendapatan ({{ $tahunSemasa }})</small>
                            <h3 class="fw-bold text-success mb-0 mt-1">RM {{ number_format($tahunanPendapatan, 2) }}</h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 bg-danger-subtle p-3 rounded-3 text-center">
                            <small class="text-danger fw-bold text-uppercase" style="font-size: 11px;">Jumlah Perbelanjaan ({{ $tahunSemasa }})</small>
                            <h3 class="fw-bold text-danger mb-0 mt-1">RM {{ number_format($tahunanPerbelanjaan, 2) }}</h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 bg-primary-subtle p-3 rounded-3 text-center">
                            <small class="text-primary fw-bold text-uppercase" style="font-size: 11px;">Lebihan / (Kurangan) Bersih</small>
                            <h3 class="fw-bold {{ $tahunanLebihan >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                                RM {{ number_format($tahunanLebihan, 2) }}
                            </h3>
                        </div>
                    </div>
                </div>

                {{-- JADUAL STATUS 12 BULAN (INTEGRITY CHECKLIST) --}}
                <h6 class="fw-bold text-dark mb-2">
                    <i class="fa-solid fa-list-check me-2 text-primary"></i>Status Pengesahan 12 Bulan (Tahun {{ $tahunSemasa }})
                </h6>
                <div class="table-responsive border rounded-3 mb-4">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Bulan</th>
                                <th class="text-end">Pendapatan (RM)</th>
                                <th class="text-end">Perbelanjaan (RM)</th>
                                <th class="text-end">Baki Penyata Bank (RM)</th>
                                <th class="text-center">Status Semakan Pengerusi</th>
                                <th class="text-center">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bulanMatriks as $bm)
                                <tr>
                                    <td class="ps-3 fw-semibold">
                                        {{ $bm['nama'] }} <span class="text-muted small">({{ $bm['kod'] }})</span>
                                    </td>
                                    <td class="text-end text-success fw-bold">+ {{ number_format($bm['pendapatan'], 2) }}</td>
                                    <td class="text-end text-danger fw-bold">- {{ number_format($bm['perbelanjaan'], 2) }}</td>
                                    <td class="text-end">
                                        @if($bm['penyata_bank'])
                                            <span class="text-dark fw-bold">RM {{ number_format($bm['penyata_bank']->baki_penyata, 2) }}</span>
                                        @else
                                            <span class="text-muted small">Tiada</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($bm['status_pengesahan'] === 'DISAHKAN')
                                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Disahkan</span>
                                        @elseif($bm['status_pengesahan'] === 'MENUNGGU')
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu</span>
                                        @elseif($bm['status_pengesahan'] === 'KUIRI')
                                            <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri</span>
                                        @else
                                            <span class="badge bg-light text-muted border">Draf / Belum Hantar</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('surau.kewangan_pintar.index', ['view' => 'bulanan', 'bulan' => $bm['kod']]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="Buka Bulan Ini">
                                            <i class="fa-solid fa-folder-open"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- PECAHAN KATEGORI PENDAPATAN & PERBELANJAAN --}}
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light">
                            <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-arrow-down me-1"></i> Pecahan Pendapatan Mengikut Kategori</h6>
                            <ul class="list-group list-group-flush bg-transparent">
                                @forelse($pendapatanByKategori as $kat => $jum)
                                    <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                        <span>{{ $kat }}</span>
                                        <strong class="text-success">RM {{ number_format($jum, 2) }}</strong>
                                    </li>
                                @empty
                                    <li class="list-group-item bg-transparent text-muted px-0">Tiada rekod pendapatan.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light">
                            <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-arrow-up me-1"></i> Pecahan Perbelanjaan Mengikut Kategori</h6>
                            <ul class="list-group list-group-flush bg-transparent">
                                @forelse($perbelanjaanByKategori as $kat => $jum)
                                    <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                        <span>{{ $kat }}</span>
                                        <strong class="text-danger">RM {{ number_format($jum, 2) }}</strong>
                                    </li>
                                @empty
                                    <li class="list-group-item bg-transparent text-muted px-0">Tiada rekod perbelanjaan.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

{{-- MODAL TAMBAH TRANSAKSI --}}
<div class="modal fade" id="modalTambahTransaksi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Rekod Transaksi Kewangan Baharu</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('surau.kewangan.transaksi.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Jenis Transaksi <span class="text-danger">*</span></label>
                        <select name="jenis" id="modal_jenis" class="form-select" onchange="tukarKategori(this.value)" required>
                            <option value="PENDAPATAN">Pendapatan (Duit Masuk)</option>
                            <option value="PERBELANJAAN">Perbelanjaan (Duit Keluar)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh <span class="text-danger">*</span></label>
                            <input type="date" name="tarikh" id="input_tarikh_transaksi" class="form-control" value="{{ $tarikhDipilih }}" max="{{ date('Y-m-d') }}" required>
                            <div id="ralat_tarikh_terkunci" class="text-danger small mt-1 d-none" style="font-size: 11px;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Bulan ini (<span id="teks_bulan_terkunci"></span>) sedang dalam semakan atau telah disahkan oleh Pengerusi. Sila pilih tarikh dalam bulan yang aktif.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Jumlah (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="jumlah" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori" id="modal_kategori" class="form-select" required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan / Butiran <span class="text-danger">*</span></label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Cth: Kutipan solat Jumaat minggu ke-4 / Bayaran bil elektrik TNB" required></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">No. Resit / Baucar</label>
                            <input type="text" name="no_resit_baucar" class="form-control" placeholder="Cth: RC-2026-001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Lampiran Resit/Invois</label>
                            <input type="file" name="fail_resit" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted" style="font-size: 11px;">PDF / Imej maks 5MB</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn_simpan_transaksi" class="btn btn-sm btn-primary">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL UPLOAD PENYATA BANK --}}
<div class="modal fade" id="modalPenyataBank" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-building-columns me-1"></i> Muat Naik Penyata Bank Bulanan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('surau.kewangan.penyata_bank.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Bulan &amp; Tahun Penyata <span class="text-danger">*</span></label>
                        <select name="bulan_tahun" class="form-select" required>
                            @php
                                $tahunSemasaInt = (int) $tahunSemasa;
                                $senaraiBulanNama = [
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
                                    5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
                                ];
                            @endphp
                            @for($b = 1; $b <= 12; $b++)
                                @php
                                    $bStr = sprintf('%04d-%02d', $tahunSemasaInt, $b);
                                @endphp
                                <option value="{{ $bStr }}" {{ $bulanDipilih === $bStr ? 'selected' : '' }}>
                                    {{ $senaraiBulanNama[$b] }} {{ $tahunSemasaInt }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Bank <span class="text-danger">*</span></label>
                        <input type="text" name="nama_bank" class="form-control" value="{{ $surau->nama_bank }}" placeholder="Cth: Bank Islam Malaysia Berhad / Maybank" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombor Akaun Bank <span class="text-danger">*</span></label>
                        <input type="text" name="no_akaun" class="form-control" value="{{ $surau->no_akaun_bank }}" placeholder="Cth: 16018010012345" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Baki Penyata Akhir (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="baki_penyata" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh Penyata</label>
                            <input type="date" name="tarikh_penyata" class="form-control" max="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fail Salinan Penyata Bank (PDF / Scan) <span class="text-danger">*</span></label>
                        <input type="file" name="fail_penyata" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Muat Naik Penyata</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const kategoriPendapatan = @json(\App\Models\SurauKewanganTransaksi::KATEGORI_PENDAPATAN);
const kategoriPerbelanjaan = @json(\App\Models\SurauKewanganTransaksi::KATEGORI_PERBELANJAAN);
const senaraiBulanTerkunci = @json($senaraiBulanTerkunci ?? []);

function semakTarikhTerkunci() {
    const inputTarikh = document.getElementById('input_tarikh_transaksi');
    const ralatDiv = document.getElementById('ralat_tarikh_terkunci');
    const teksBulan = document.getElementById('teks_bulan_terkunci');
    const btnSimpan = document.getElementById('btn_simpan_transaksi');
    if (!inputTarikh) return;

    const val = inputTarikh.value;
    if (!val) {
        if (ralatDiv) ralatDiv.classList.add('d-none');
        if (btnSimpan) btnSimpan.disabled = false;
        inputTarikh.classList.remove('is-invalid');
        return;
    }

    const bulanDipilih = val.substring(0, 7);
    if (senaraiBulanTerkunci.includes(bulanDipilih)) {
        if (teksBulan) teksBulan.textContent = bulanDipilih;
        if (ralatDiv) ralatDiv.classList.remove('d-none');
        if (btnSimpan) btnSimpan.disabled = true;
        inputTarikh.classList.add('is-invalid');
    } else {
        if (ralatDiv) ralatDiv.classList.add('d-none');
        if (btnSimpan) btnSimpan.disabled = false;
        inputTarikh.classList.remove('is-invalid');
    }
}

function tukarKategori(jenis) {
    const select = document.getElementById('modal_kategori');
    if (!select) return;
    select.innerHTML = '';
    const senarai = jenis === 'PENDAPATAN' ? kategoriPendapatan : kategoriPerbelanjaan;
    senarai.forEach(k => {
        const opt = document.createElement('option');
        opt.value = k;
        opt.textContent = k;
        select.appendChild(opt);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const elJenis = document.getElementById('modal_jenis');
    if (elJenis) {
        tukarKategori(elJenis.value);
    }

    const inputTarikh = document.getElementById('input_tarikh_transaksi');
    if (inputTarikh) {
        inputTarikh.addEventListener('change', semakTarikhTerkunci);
        inputTarikh.addEventListener('input', semakTarikhTerkunci);
        semakTarikhTerkunci();
    }
});
</script>
@endsection
