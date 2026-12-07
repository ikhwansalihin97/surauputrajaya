@extends('layouts.app')

@section('content')

@php
    $sesi  = $mesyuarat->sesi;
    $bil1  = $mesyuarat->bilangan === 1;
    $perluKewangan = $mesyuarat->perluLaporanKewangan();
    $pentadbirSemasa = $surau->user;
    $emelSemasa = strtolower((string) $pentadbirSemasa?->email);
    // E-mel AJK yang sudah mempunyai akaun dalam sistem
    $emelBerdaftar = \App\Models\User::whereIn(
        \Illuminate\Support\Facades\DB::raw('LOWER(email)'),
        $ajkSesi->pluck('email')->filter()->map(fn ($e) => strtolower(trim($e)))->values()->all()
    )->pluck('email')->map(fn ($e) => strtolower($e))->all();
    $pusingan = $mesyuarat->pengesahanTerkini;
    $calonEmel = strtolower((string) ($mesyuarat->pentadbir_calon['email'] ?? ''));
    $ubahPentadbir = $mesyuarat->bolehUbah('pentadbir');
@endphp

<div class="container py-4">

    @include('surau._pemilih')

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex align-items-center position-relative">
            <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 52px; height: 52px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                <i class="fa-solid fa-gavel fa-lg"></i>
            </div>
            <div>
                <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size:0.7rem; letter-spacing:0.05em;">
                    <i class="fa-solid fa-people-roof me-1"></i> KEPUTUSAN MESYUARAT AGUNG TAHUNAN
                </div>
                <h4 class="fw-bold mb-0 text-white">Mesyuarat Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &mdash; Sesi {{ $sesi->label }}</h4>
                <small class="text-white-50">{{ $surau->nama_surau }} &bull; {{ $mesyuarat->tarikhMelayu() }}</small>
            </div>
        </div>
    </div>

    @include('surau.agm._langkah', ['aktif' => 4])

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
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

    {{-- ── STATUS PENGESAHAN JAWI ── --}}
    @if($mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN')
        @php
            $ditolak = $mesyuarat->itemDitolak();
            $belum   = $mesyuarat->itemBelumDibetulkan();
            $selesai = empty($belum);
            $sauh    = ['minit' => '#dokumen', 'laporan_kewangan' => '#dokumen', 'ajk' => '#ajk', 'pentadbir' => '#pentadbir'];
        @endphp
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left:4px solid {{ $selesai ? '#0284c7' : '#dc2626' }} !important;">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        @if($selesai)
                            <div class="fw-bold text-info-emphasis"><i class="fa-solid fa-circle-check me-1"></i> Semua pembetulan telah dibuat</div>
                            <div class="small text-muted">Langkah terakhir: hantar semula keputusan mesyuarat supaya JAWI boleh menyemak pembetulan anda.</div>
                        @else
                            <div class="fw-bold text-danger"><i class="fa-solid fa-rotate-left me-1"></i> JAWI meminta pembetulan</div>
                            <div class="small text-muted">{{ count($belum) }} daripada {{ count($ditolak) }} item belum dibetulkan. Betulkan item di bawah, kemudian hantar semula.</div>
                        @endif
                    </div>
                    @if($selesai)
                        <a href="#hantar" class="btn btn-success fw-bold btn-sm px-3"><i class="fa-solid fa-paper-plane me-1"></i> Pergi ke Hantar Semula</a>
                    @endif
                </div>
                <ul class="list-group small">
                    @foreach($ditolak as $item)
                        @php $ok = !in_array($item, $belum, true); @endphp
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2 {{ $ok ? 'bg-light' : '' }}">
                            <div>
                                <i class="fa-solid {{ $ok ? 'fa-square-check text-success' : 'fa-square text-danger' }} me-2"></i>
                                <strong class="{{ $ok ? 'text-muted text-decoration-line-through' : '' }}">{{ \App\Models\SurauAgmPengesahan::ITEM_LABEL[$item] }}</strong>
                                @if($pusingan->catatan($item))
                                    <div class="text-muted ms-4">Catatan JAWI: {{ $pusingan->catatan($item) }}</div>
                                @endif
                            </div>
                            @if($ok)
                                <span class="badge bg-success-subtle text-success-emphasis text-nowrap">Telah dibetulkan</span>
                            @else
                                <a href="{{ $sauh[$item] }}" class="btn btn-sm btn-outline-danger fw-semibold text-nowrap">Betulkan</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @elseif($mesyuarat->status_pengesahan)
        @php [$lbl, $cls, $ikon] = $mesyuarat->labelStatusPengesahan(); @endphp
        <div class="alert {{ $mesyuarat->status_pengesahan === 'DISAHKAN' ? 'alert-success' : 'alert-warning' }} border-0 shadow-sm mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="badge {{ $cls }} me-1"><i class="fa-solid {{ $ikon }} me-1"></i>{{ $lbl }}</span>
                    <span class="small">
                        {{ $mesyuarat->status_pengesahan === 'MENUNGGU' ? 'Keputusan mesyuarat sedang disemak oleh JAWI dan tidak boleh diubah.' : 'Keputusan mesyuarat telah disahkan oleh JAWI.' }}
                    </span>
                </div>
                <a href="{{ route('surau.agm.pengesahan.index', $mesyuarat) }}" class="btn btn-sm btn-light border fw-semibold">
                    <i class="fa-solid fa-stamp me-1"></i> Status Pengesahan
                </a>
            </div>
        </div>
    @endif

    {{-- ── A. DOKUMEN MESYUARAT ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4" id="dokumen">
        <div class="card-header bg-white py-3" style="border-bottom:2px solid #eff6ff;">
            <div class="fw-bold"><i class="fa-solid fa-file-pdf me-2 text-danger"></i>A. Dokumen Mesyuarat</div>
            <div class="small text-muted mt-1">
                {{ $perluKewangan ? 'Minit Mesyuarat Agung Tahunan dan Laporan Kewangan yang Telah Diaudit.' : 'Minit Mesyuarat Agung Tahunan (kali pertama tanpa laporan kewangan).' }}
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                {{-- 1. BAHAGIAN MINIT MESYUARAT (MUAT NAIK FAIL) --}}
                <div class="{{ $perluKewangan ? 'col-md-6' : 'col-12' }}">
                    <div class="card border rounded-3 h-100 shadow-sm bg-white overflow-hidden">
                        {{-- Header Kad --}}
                        <div class="card-header bg-white py-3 px-3 border-bottom d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                    <i class="fa-solid fa-file-lines"></i>
                                </div>
                                <span class="fw-bold text-dark" style="font-size: 0.95rem;">Minit Mesyuarat</span>
                            </div>
                            @if($mesyuarat->minit_path)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                    <i class="fa-solid fa-circle-check me-1"></i>Telah Dimuat Naik
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1">
                                    <i class="fa-solid fa-circle-exclamation me-1"></i>Belum Dimuat Naik
                                </span>
                            @endif
                        </div>

                        {{-- Isi Kad --}}
                        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between gap-3">
                            <div>
                                @include('surau.agm._status-item', ['item' => 'minit'])

                                @if($mesyuarat->minit_path)
                                    <div class="p-2.5 bg-light rounded-3 border d-flex align-items-center justify-content-between mb-3">
                                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                                            <i class="fa-solid fa-file-pdf text-danger fa-xl flex-shrink-0"></i>
                                            <div class="small text-truncate">
                                                <div class="fw-semibold text-dark text-truncate">Minit Mesyuarat Agung (PDF)</div>
                                                <span class="text-muted" style="font-size: 11px;">Mesyuarat Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }})</span>
                                            </div>
                                        </div>
                                        <a href="{{ Storage::url($mesyuarat->minit_path) }}" target="_blank" class="btn btn-sm btn-outline-danger px-2.5 py-1 fw-bold text-nowrap" style="font-size: 11.5px;">
                                            <i class="fa-solid fa-eye me-1"></i> Lihat Fail
                                        </a>
                                    </div>
                                @endif

                                @if($mesyuarat->bolehUbah('minit'))
                                    <form action="{{ route('surau.agm.keputusan.dokumen', $mesyuarat) }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label small text-muted">
                                                {{ $mesyuarat->minit_path ? 'Pilih fail PDF baharu jika ingin menggantikan minit semasa (Maks 10MB):' : 'Muat naik fail PDF minit mesyuarat (Maks 10MB):' }}
                                            </label>
                                            <input type="file" name="fail_minit" accept="application/pdf" class="form-control form-control-sm @error('fail_minit') is-invalid @enderror" required>
                                            @error('fail_minit')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                                            <i class="fa-solid fa-upload me-1"></i> Muat Naik Minit Mesyuarat
                                        </button>
                                    </form>
                                @else
                                    <div class="p-2.5 rounded bg-secondary bg-opacity-10 text-muted small text-center">
                                        <i class="fa-solid fa-lock me-1"></i> Dokumen minit mesyuarat telah dikunci daripada sebarang pindaan.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. BAHAGIAN LAPORAN KEWANGAN (UNTUK BIL. 2 DAN BIL. 1 SESI SETERUSNYA) --}}
                @if($perluKewangan)
                    @php
                        $tahunKewangan = $ringkasanKewangan['tahun_kewangan'] ?? $mesyuarat->tahunKewangan();
                        $pengerusiLulus = $ringkasanKewangan['pengerusi_lulus'] ?? false;
                        $p1Lulus = $ringkasanKewangan['p1_lulus'] ?? false;
                        $p2Lulus = $ringkasanKewangan['p2_lulus'] ?? false;
                        $lengkapAudit = $ringkasanKewangan['lengkap_audit'] ?? false;
                        $jumlahBulanWajibBank = $ringkasanKewangan['jumlah_bulan_wajib_bank'] ?? 12;
                        $bilPenyataBankV2 = $ringkasanKewangan['bil_penyata_bank'] ?? 0;
                        $bolehUbahKew = $mesyuarat->bolehUbah('laporan_kewangan');
                    @endphp

                    <div class="col-md-6">
                        <div class="card border rounded-3 h-100 shadow-sm bg-white overflow-hidden">
                            {{-- Header Kad --}}
                            <div class="card-header bg-white py-3 px-3 border-bottom d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                        <i class="fa-solid fa-file-invoice-dollar"></i>
                                    </div>
                                    <span class="fw-bold text-dark" style="font-size: 0.95rem;">Laporan Kewangan Diaudit</span>
                                </div>
                                @if($mesyuarat->laporan_kewangan_path)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                        <i class="fa-solid fa-circle-check me-1"></i>Telah Dimuat Naik
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>Belum Dimuat Naik
                                    </span>
                                @endif
                            </div>

                            {{-- Isi Kad --}}
                            <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between gap-3">
                                <div>
                                    {{-- Status JAWI jika ada kuiri/kelulusan --}}
                                    @include('surau.agm._status-item', ['item' => 'laporan_kewangan'])

                                    {{-- Pratonton Fail Semasa jika ada --}}
                                    @if($mesyuarat->laporan_kewangan_path)
                                        <div class="p-2.5 bg-light rounded-3 border d-flex align-items-center justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                <i class="fa-solid fa-file-pdf text-danger fa-xl flex-shrink-0"></i>
                                                <div class="small text-truncate">
                                                    <div class="fw-semibold text-dark text-truncate">Penyata Rasmi AGM Diaudit (PDF)</div>
                                                    <span class="text-muted" style="font-size: 11px;">Tahun Kewangan {{ $tahunKewangan }}</span>
                                                </div>
                                            </div>
                                            <a href="{{ Storage::url($mesyuarat->laporan_kewangan_path) }}" target="_blank" class="btn btn-sm btn-outline-danger px-2.5 py-1 fw-bold text-nowrap" style="font-size: 11.5px;">
                                                <i class="fa-solid fa-eye me-1"></i> Lihat Fail
                                            </a>
                                        </div>
                                    @endif

                                    {{-- Petak Semakan Tadbir Urus & Status Audit --}}
                                    <div class="p-3 bg-light rounded-3 border small mb-2">
                                        <div class="d-flex justify-content-between align-items-center mb-2.5 pb-2 border-bottom">
                                            <span class="fw-bold text-primary">
                                                <i class="fa-solid fa-scale-balanced me-1"></i> Status Pengesahan &amp; Audit ({{ $tahunKewangan }})
                                            </span>
                                            <a href="{{ route('surau.kewangan_v2.index') }}" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 11.5px;">
                                                Portal Kewangan V2 <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size: 10px;"></i>
                                            </a>
                                        </div>

                                        {{-- Senarai Item Audit dalam Baris Kemas --}}
                                        <div class="d-flex flex-column gap-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-secondary">
                                                    <i class="fa-solid fa-building-columns me-1.5 text-muted" style="width: 14px;"></i>
                                                    Penyata Bank {{ $jumlahBulanWajibBank > 0 ? "({$jumlahBulanWajibBank} Bulan)" : '' }}
                                                </span>
                                                @if($jumlahBulanWajibBank > 0)
                                                    @if($bilPenyataBankV2 >= $jumlahBulanWajibBank)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="fa-solid fa-check me-1"></i> {{ $bilPenyataBankV2 }}/{{ $jumlahBulanWajibBank }} Bulan
                                                        </span>
                                                    @elseif($bilPenyataBankV2 > 0)
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                            <i class="fa-solid fa-clock me-1"></i> {{ $bilPenyataBankV2 }}/{{ $jumlahBulanWajibBank }} Bulan
                                                        </span>
                                                    @else
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                            <i class="fa-solid fa-xmark me-1"></i> Belum Dimuat Naik
                                                        </span>
                                                    @endif
                                                @elseif($bilPenyataBankV2 > 0)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                        <i class="fa-solid fa-check me-1"></i> {{ $bilPenyataBankV2 }} Fail
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                        <i class="fa-solid fa-minus me-1"></i> Tiada Akaun Bank Aktif
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-secondary">
                                                    <i class="fa-solid fa-user-tie me-1.5 text-muted" style="width: 14px;"></i> Pengesahan Pengerusi
                                                </span>
                                                @if($pengerusiLulus)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                        <i class="fa-solid fa-check me-1"></i> Disahkan
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                        <i class="fa-solid fa-clock me-1"></i> Belum Disahkan
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-secondary">
                                                    <i class="fa-solid fa-clipboard-check me-1.5 text-muted" style="width: 14px;"></i> Perakuan Pemeriksa Kira-Kira
                                                </span>
                                                @if($p1Lulus && $p2Lulus)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                        <i class="fa-solid fa-check-double me-1"></i> Lengkap (2/2)
                                                    </span>
                                                @elseif($p1Lulus || $p2Lulus)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                        <i class="fa-solid fa-hourglass-half me-1"></i> Sebahagian (1/2)
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                        <i class="fa-solid fa-xmark me-1"></i> Belum Diperakukan (0/2)
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Butang Tindakan Jana & Muat Naik --}}
                                <div>
                                    @if($bolehUbahKew)
                                        @if($lengkapAudit)
                                            <div class="d-grid">
                                                <button type="button" class="btn btn-success fw-bold py-2 shadow-sm rounded-2" onclick="sahkanJanaLaporan()">
                                                    <i class="fa-solid fa-wand-magic-sparkles me-1.5"></i> Muat Naik Laporan Kewangan yang Telah Diaudit
                                                </button>
                                            </div>
                                            <div class="text-muted text-center mt-2" style="font-size: 11px;">
                                                <i class="fa-solid fa-circle-check text-success me-1"></i> Dijana automatik dengan 4 tandatangan pegawai &amp; Lampiran 1, 2, 3.
                                            </div>
                                        @else
                                            <div class="d-grid">
                                                <button type="button" class="btn btn-secondary fw-bold py-2 disabled" title="Penyata kewangan perlu disahkan oleh Pengerusi dan kedua-dua Pemeriksa Kira-Kira terlebih dahulu">
                                                    <i class="fa-solid fa-lock me-1.5"></i> Muat Naik Laporan Kewangan Diaudit (Terkunci)
                                                </button>
                                            </div>
                                            <div class="p-2 mt-2 rounded bg-danger bg-opacity-10 border border-danger-subtle text-danger" style="font-size: 11px;">
                                                <div class="fw-semibold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Menunggu tindakan berikut:</div>
                                                <ul class="mb-0 ps-3">
                                                    @if(!$pengerusiLulus) <li>Pengesahan oleh Pengerusi Surau</li> @endif
                                                    @if(!$p1Lulus) <li>Perakuan oleh Pemeriksa Kira-Kira 1</li> @endif
                                                    @if(!$p2Lulus) <li>Perakuan oleh Pemeriksa Kira-Kira 2</li> @endif
                                                </ul>
                                            </div>
                                        @endif
                                    @else
                                        <div class="p-2.5 rounded bg-secondary bg-opacity-10 text-muted small text-center">
                                            <i class="fa-solid fa-lock me-1"></i> Laporan kewangan telah dikunci daripada sebarang pindaan.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Borang Asing di Luar Borang Dokumen untuk Mengelakkan Isu Nested Form --}}
            <form action="{{ route('surau.agm.keputusan.jana_laporan_kewangan', $mesyuarat) }}" method="POST" id="formJanaLaporanKewangan" style="display: none;">
                @csrf
            </form>
        </div>
    </div>

    @if($bil1)
        {{-- ── B. SENARAI AJK ── --}}
        <div class="d-flex align-items-center gap-2 mb-2 mt-2" id="ajk">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-sitemap me-2 text-primary"></i>B. Senarai AJK Sesi {{ $sesi->label }}</h6>
        </div>
        <p class="small text-muted mb-3">AJK yang dilantik dalam mesyuarat ini. Senarai yang sama dipaparkan di halaman Maklumat Jawatankuasa.</p>
        <div class="mb-3">@include('surau.agm._status-item', ['item' => 'ajk'])</div>

        <div class="card border-0 shadow-sm rounded-3 mb-3 bg-primary bg-opacity-10 border border-primary-subtle">
            <div class="card-body p-3">
                <div class="d-flex align-items-start gap-3">
                    <div class="text-primary fs-4 mt-1"><i class="fa-solid fa-user-gear"></i></div>
                    <div class="small">
                        <div class="fw-bold text-primary mb-1">Pendaftaran Akses Pengguna Berdaftar Sistem:</div>
                        <ul class="mb-0 ps-3 text-secondary">
                            <li><strong>Jawatan Wajib Sistem:</strong> Pengerusi, Setiausaha (Pentadbir Surau), Bendahari, dan Pemeriksa Kira-Kira 1 & 2 telah ditetapkan secara automatik sebagai pengguna sistem bagi membolehkan fungsi pentadbiran surau, rekod tunai, pengesahan digital, dan audit dwi-pemeriksa.</li>
                            <li><strong>Ahli Jawatankuasa Lain (Pilihan):</strong> Pentadbir surau boleh menanda kotak <em>"Daftar Sebagai Pengguna Berdaftar Sistem"</em> pada mana-mana AJK lain (seperti Setiausaha atau AJK) jika mereka memerlukan akses ke dalam sistem.</li>
                            <li><strong>Penjanaan &amp; Penarikan Akses Automatik:</strong> Akaun dan e-mel pengaktifan bagi AJK baharu dijana secara automatik selepas Mesyuarat Agung Bil. 1 ini disahkan oleh JAWI, manakala akses pegawai sesi terdahulu yang digantikan (Pengerusi, Setiausaha, Bendahari, Pemeriksa Kira-Kira 1 &amp; 2, serta AJK sistem) akan dinyahaktif secara automatik selepas pengesahan atau serah tugas selesai.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        @if($bolehUbahAjk)
            @include('surau._borang-ajk', [
                'kembali' => route('surau.agm.keputusan.index', $mesyuarat),
                'senaraiKehadiran' => $senaraiKehadiran,
                'mesyuarat' => $mesyuarat,
            ])
        @elseif($sesiAktif)
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white small text-muted"><i class="fa-solid fa-lock me-1"></i> Senarai AJK telah dihantar untuk pengesahan JAWI dan tidak boleh dikemaskini.</div>
                @include('surau.agm._jadual-ajk', ['ajk' => $ajkSesi])
            </div>
        @else
            <div class="alert alert-secondary border-0 shadow-sm small mb-4">
                <i class="fa-solid fa-lock me-1"></i> Sesi {{ $sesi->label }} bukan sesi semasa. Senarai AJK sesi ini tidak lagi boleh dikemaskini.
            </div>
        @endif

        {{-- ── C. PERALIHAN AKSES & SERAH TUGAS PEGAWAI SISTEM (5 JAWATAN UTAMA) ── --}}
        @php
            $pertukaran = $mesyuarat->pertukaranPentadbirTerkini;
            $setiausaha = $ajkSesi->firstWhere('jawatan', 'Setiausaha');
            $emelSetiausaha = strtolower(trim((string) ($setiausaha?->email ?? '')));
            $namaSetiausaha = strtolower(trim((string) ($setiausaha?->nama ?? '')));
            $namaSemasa = strtolower(trim((string) ($pentadbirSemasa?->name ?? '')));
            $emelSemasa = strtolower(trim((string) ($pentadbirSemasa?->email ?? '')));

            // Sama jika nama sama ATAU (e-mel sama jika kedua-duanya ada)
            $samaPentadbir = ($namaSetiausaha !== '' && $namaSetiausaha === $namaSemasa)
                          || ($emelSetiausaha !== '' && $emelSemasa !== '' && $emelSetiausaha === $emelSemasa);

            $adalahBaharu = $ubahPentadbir
                ? !$samaPentadbir
                : ($mesyuarat->pentadbir_pilihan === 'BAHARU');

            $calonRekod = is_array($mesyuarat->pentadbir_calon) ? $mesyuarat->pentadbir_calon : [];
            $calonNama = $calonRekod['nama'] ?? $setiausaha?->nama ?? '-';
            $calonEmel = $calonRekod['email'] ?? $setiausaha?->email ?? '';
            $calonTel  = $calonRekod['no_tel'] ?? $setiausaha?->no_tel ?? '';

            $senaraiPeralihan = $peralihanPegawai['senarai'] ?? [];
            $sesiTerdahulu = $peralihanPegawai['sesi_terdahulu'] ?? null;
            $ajkTambahanSistem = $peralihanPegawai['ajk_tambahan_sistem'] ?? collect();
        @endphp
        <div class="card border-0 shadow-sm rounded-3 mb-4" id="pentadbir">
            <div class="card-header bg-white py-3" style="border-bottom:2px solid #eff6ff;">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <div class="fw-bold"><i class="fa-solid fa-user-shield me-2 text-primary"></i>C. Peralihan Akses &amp; Serah Tugas Pegawai Sistem</div>
                        <div class="small text-muted mt-1">
                            Ringkasan pertukaran dan penyelarasan akses bagi kesemua <strong>5 jawatan utama sistem</strong> (Setiausaha sebagai Pentadbir Surau, Pengerusi, Bendahari, Pemeriksa Kira-Kira 1 &amp; 2).
                        </div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                        <i class="fa-solid fa-users-gear me-1"></i>5 Jawatan Utama Sistem
                    </span>
                </div>
            </div>
            <div class="card-body p-4">
                @include('surau.agm._status-item', ['item' => 'pentadbir'])

                {{-- 1. SOROTAN SERAH TUGAS PENTADBIR SURAU (SETIAUSAHA) --}}
                @if($pertukaran && $pertukaran->status === 'DITERIMA')
                    <div class="p-3 bg-success bg-opacity-10 border border-success-subtle rounded-3 mb-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="text-success fs-4 mt-0.5"><i class="fa-solid fa-circle-check"></i></div>
                            <div class="small w-100">
                                <div class="fw-bold text-success mb-1">Serah Tugas Pentadbir Surau (Setiausaha) Telah Selesai</div>
                                <div class="text-secondary">
                                    <strong>{{ $pertukaran->kepada?->name ?? $pertukaran->calon_nama }}</strong> telah menerima pelantikan daripada <strong>{{ $pertukaran->dari?->name ?? '-' }}</strong>
                                    @if($pertukaran->diputuskan_at)
                                        pada <strong>{{ $pertukaran->diputuskan_at->format('d/m/Y, h:i A') }}</strong>
                                    @endif.
                                    Akses pentadbir surau terdahulu telah dinyahaktif secara automatik.
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($pertukaran && $pertukaran->status === 'MENUNGGU')
                    <div class="p-3 bg-warning bg-opacity-10 border border-warning-subtle rounded-3 mb-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="text-warning-emphasis fs-4 mt-0.5"><i class="fa-solid fa-hourglass-half"></i></div>
                            <div class="small w-100">
                                <div class="fw-bold text-warning-emphasis mb-1">Menunggu Penerimaan Serah Tugas Pentadbir Surau (Setiausaha)</div>
                                <div class="text-secondary">
                                    Permintaan serah tugas telah dihantar kepada <strong>{{ $pertukaran->calon_nama }}</strong> ({{ $pertukaran->calon_email }})
                                    @if($pertukaran->tamat_at)
                                        dan perlu diterima sebelum <strong>{{ $pertukaran->tamat_at->format('d/m/Y') }}</strong>
                                    @endif.
                                    Pentadbir semasa (<strong>{{ $pertukaran->dari?->name ?? $pentadbirSemasa?->name ?? '-' }}</strong>) kekal mempunyai akses sehingga serah tugas diterima.
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif(!$setiausaha && !$adalahBaharu)
                    <div class="alert alert-warning border-0 small mb-4">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Maklumat Setiausaha belum direkodkan di Bahagian B. Sila lengkapkan senarai AJK terlebih dahulu.
                    </div>
                @elseif(!$adalahBaharu)
                    <div class="p-3 bg-light rounded-3 border mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-success fs-4"><i class="fa-solid fa-circle-check"></i></div>
                            <div class="small">
                                <div class="fw-bold text-success mb-1">Pentadbir Surau Semasa Dikekalkan (Setiausaha Sama)</div>
                                <div class="text-secondary">
                                    <strong>{{ $pentadbirSemasa?->name }}</strong> ({{ $pentadbirSemasa?->email }}) kekal sebagai Setiausaha &amp; Pentadbir Surau bagi sesi {{ $sesi->label }}. Tiada serah tugas diperlukan.
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="p-3 bg-primary bg-opacity-10 border border-primary-subtle rounded-3 mb-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="text-primary fs-4 mt-0.5"><i class="fa-solid fa-arrows-rotate"></i></div>
                            <div class="small w-100">
                                <div class="fw-bold text-primary mb-1">Serah Tugas Pentadbir Surau Baharu Dijadualkan</div>
                                <div class="text-secondary">
                                    Pelantikan Setiausaha baharu (<strong>{{ $calonNama }}</strong>{{ $calonEmel ? ' — ' . $calonEmel : '' }}) berbeza daripada pentadbir semasa (<strong>{{ $pentadbirSemasa?->name ?? '-' }}</strong>). Permintaan serah tugas akan dihantar selepas mesyuarat ini <strong>disahkan oleh JAWI</strong>.
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 2. JADUAL PERALIHAN AKSES KESEMUA 5 JAWATAN UTAMA --}}
                <div class="table-responsive border rounded-3">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2.5" style="min-width: 180px;">Jawatan Sistem</th>
                                <th class="py-2.5" style="min-width: 210px;">
                                    Pegawai Terdahulu
                                    @if($sesiTerdahulu)
                                        <span class="fw-normal text-muted">(Sesi {{ $sesiTerdahulu->label }})</span>
                                    @endif
                                </th>
                                <th class="py-2.5" style="min-width: 210px;">Pegawai Baharu <span class="fw-normal text-muted">(Sesi {{ $sesi->label }})</span></th>
                                <th class="pe-3 py-2.5" style="min-width: 230px;">Status Peralihan Akses</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($senaraiPeralihan as $row)
                                <tr>
                                    <td class="ps-3 py-3">
                                        <div class="fw-bold text-dark">{{ $row['jawatan'] }}</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $row['peranan'] }}</div>
                                    </td>
                                    <td class="py-3">
                                        @if(!empty($row['lama_nama']))
                                            <div class="fw-semibold text-dark">{{ $row['lama_nama'] }}</div>
                                            @if(!empty($row['lama_emel']))
                                                <div class="text-muted" style="font-size: 0.75rem;">{{ $row['lama_emel'] }}</div>
                                            @endif
                                        @else
                                            <span class="text-muted fst-italic">Tiada rekod terdahulu (Pelantikan pertama)</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        @if(!empty($row['baharu_nama']))
                                            <div class="fw-semibold text-dark">{{ $row['baharu_nama'] }}</div>
                                            @if(!empty($row['baharu_emel']) || !empty($row['baharu_tel']))
                                                <div class="text-muted" style="font-size: 0.75rem;">
                                                    {{ $row['baharu_emel'] ?: 'Tiada e-mel' }}@if(!empty($row['baharu_tel'])) &bull; {{ $row['baharu_tel'] }}@endif
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-danger fst-italic">Belum direkodkan di Bahagian B</span>
                                        @endif
                                    </td>
                                    <td class="pe-3 py-3">
                                        <span class="badge border {{ $row['status_kelas'] }} text-wrap text-start lh-sm py-1.5 px-2">
                                            <i class="fa-solid {{ $row['status_ikon'] }} me-1"></i>{{ $row['status_label'] }}
                                        </span>
                                        @if(!empty($row['nota']))
                                            <div class="text-muted mt-1" style="font-size: 0.73rem;">{{ $row['nota'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($ajkTambahanSistem->isNotEmpty())
                    <div class="mt-3 p-2.5 bg-light rounded-2 border small text-secondary">
                        <i class="fa-solid fa-user-check text-primary me-1"></i>
                        <strong>Pengguna Sistem Tambahan (AJK Pilihan):</strong>
                        {{ $ajkTambahanSistem->map(fn ($a) => $a->nama . ' (' . $a->jawatan . ')')->implode(', ') }}.
                    </div>
                @endif

                <div class="mt-3 text-muted" style="font-size: 0.78rem;">
                    <i class="fa-solid fa-circle-info me-1 text-primary"></i>
                    Bagi kesemua <strong>5 jawatan utama sistem</strong> (Setiausaha/Pentadbir Surau, Pengerusi, Bendahari, Pemeriksa Kira-Kira 1 &amp; 2) yang bertukar atau lantikan baharu, calon perlu log masuk dan klik <strong>Setuju Terima</strong> di halaman Serah Tugas selepas JAWI mengesahkan mesyuarat ini; akses penyandang terdahulu kekal sementara dan akan dinyahaktif secara automatik sebaik sahaja pelantikan diterima.
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-light border small mb-4">
            <i class="fa-solid fa-circle-info me-1 text-primary"></i>
            Senarai AJK dan Pentadbir Surau tidak dikemaskini dalam Mesyuarat Bil. 2. AJK sesi {{ $sesi->label }} kekal seperti yang dilantik dalam Mesyuarat Bil. 1.
        </div>
    @endif

    {{-- ── HANTAR UNTUK PENGESAHAN JAWI ── --}}
    @if($mesyuarat->bolehHantarPengesahan())
        <div class="card border-0 shadow-sm rounded-3 mb-4" id="hantar" style="border-left:4px solid #16a34a !important;">
            <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="small">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-paper-plane me-1 text-success"></i>
                        {{ $mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN' ? 'Hantar Semula untuk Pengesahan JAWI' : 'Hantar untuk Pengesahan JAWI' }}
                    </div>
                    <div class="text-muted">
                        @if($mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN')
                            Hanya item yang dibetulkan akan disemak semula oleh Pentadbir JAWI. Item yang telah diluluskan kekal diluluskan.
                        @else
                            @if($bil1)
                                {{ $perluKewangan ? 'Minit mesyuarat, laporan kewangan diaudit, senarai AJK dan pilihan Pentadbir Surau' : 'Minit mesyuarat, senarai AJK dan pilihan Pentadbir Surau' }}
                            @else
                                Minit mesyuarat dan laporan kewangan diaudit
                            @endif
                            akan disemak oleh Pentadbir JAWI.
                        @endif
                        Maklumat tidak boleh diubah semasa disemak.
                    </div>
                    @if($kekurangan)
                        <ul class="text-danger mb-0 mt-2 ps-3">
                            @foreach($kekurangan as $k)<li>{{ $k }}</li>@endforeach
                        </ul>
                    @endif
                </div>
                <form action="{{ route('surau.agm.pengesahan.hantar', $mesyuarat) }}" method="POST" class="form-sahkan flex-shrink-0"
                      data-tajuk="Hantar untuk Pengesahan JAWI?" data-teks="Maklumat yang dihantar tidak boleh diubah sehingga JAWI membuat keputusan.">
                    @csrf
                    <button type="submit" class="btn btn-success fw-bold px-4" {{ $kekurangan ? 'disabled' : '' }}>
                        <i class="fa-solid fa-paper-plane me-1"></i> {{ $mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN' ? 'Hantar Semula' : 'Hantar' }}
                    </button>
                </form>
            </div>
        </div>
    @endif

    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-4">
        <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="btn btn-light border fw-semibold px-4">
            <i class="fa-solid fa-arrow-left me-1"></i> Kehadiran Mesyuarat
        </a>
        <a href="{{ route('surau.agm.index') }}" class="btn btn-light border fw-semibold px-4">
            <i class="fa-solid fa-list me-1"></i> Senarai Mesyuarat AGM
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const esc = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const sahkan = (title, html, teruskan) => {
        if (typeof Swal === 'undefined') { if (confirm(title)) teruskan(); return; }
        Swal.fire({ icon: 'question', title, html, showCancelButton: true, confirmButtonText: 'Ya, Teruskan', cancelButtonText: 'Batal', confirmButtonColor: '#1e40af' })
            .then(r => { if (r.isConfirmed) teruskan(); });
    };

    document.querySelectorAll('.form-sahkan').forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            sahkan(form.dataset.tajuk, esc(form.dataset.teks), () => {
                const btn = form.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('opacity-75', 'disabled');
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menghantar...';
                }
                form.submit();
            });
        });
    });

    const formPentadbir = document.getElementById('formPentadbir');
    formPentadbir?.addEventListener('submit', (e) => {
        e.preventDefault();
        const pilihan = formPentadbir.querySelector('input[name="calon"]:checked');
        if (!pilihan) return;
        if (pilihan.value === 'KEKAL') {
            sahkan('Kekalkan Pentadbir Surau?', 'Pilihan untuk mengekalkan Pentadbir Surau semasa akan disimpan.', () => formPentadbir.submit());
        } else {
            sahkan('Pilih Pentadbir Surau Baharu?',
                `<strong>${esc(pilihan.dataset.label)}</strong> (${esc(pilihan.dataset.emel)}) akan disimpan sebagai calon Pentadbir Surau.<br>`
                + '<span class="small">Permintaan serah tugas hanya dihantar kepada calon selepas JAWI mengesahkan keputusan mesyuarat.</span><br>'
                + (pilihan.dataset.berdaftar === '1'
                    ? '<span class="small">E-mel ini sudah berdaftar. Calon hanya perlu log masuk dan menerima serah tugas.</span>'
                    : '<span class="small">Akaun baharu akan dicipta untuk calon selepas disahkan JAWI.</span>'),
                () => formPentadbir.submit());
        }
    });

    window.sahkanJanaLaporan = function() {
        if (typeof Swal === 'undefined') {
            if (confirm('Jana dan muat naik laporan kewangan diaudit (PDF)?')) {
                document.getElementById('formJanaLaporanKewangan')?.submit();
            }
            return;
        }

        Swal.fire({
            title: 'Muat Naik Laporan Kewangan Diaudit?',
            html: 'Sistem akan menjana fail PDF Laporan Kewangan Rasmi bagi tahun <strong>{{ $mesyuarat->tahunKewangan() }}</strong> lengkap dengan:<br><br>' +
                  '<ul class="text-start small text-secondary ps-4 mb-2">' +
                  '<li><strong>Muka Surat Utama:</strong> Penyata Pendapatan &amp; Perbelanjaan berserta <strong>4 Tandatangan Pegawai</strong> (Baris 1: Bendahari &amp; Pengerusi; Baris 2: Pemeriksa 1 &amp; 2).</li>' +
                  '<li><strong>Lampiran 1:</strong> Senarai terperinci pendapatan mengikut kategori.</li>' +
                  '<li><strong>Lampiran 2:</strong> Senarai terperinci perbelanjaan mengikut kategori.</li>' +
                  '<li><strong>Lampiran 3:</strong> Rekod penyata bank{{ ($ringkasanKewangan['jumlah_bulan_wajib_bank'] ?? 0) > 0 ? ' (' . $ringkasanKewangan['jumlah_bulan_wajib_bank'] . ' bulan aktif)' : '' }}.</li>' +
                  '</ul>' +
                  '<span class="small text-muted">Fail ini akan disimpan secara automatik sebagai Laporan Kewangan Mesyuarat Agung Tahunan Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) surau anda.</span>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa-solid fa-file-pdf me-1"></i> Ya, Jana &amp; Muat Naik',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Sedang Menjana PDF...',
                    html: 'Sila tunggu sebentar sementara sistem menjana dokumen PDF laporan kewangan diaudit lengkap.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                document.getElementById('formJanaLaporanKewangan')?.submit();
            }
        });
    };
});
</script>

@endsection
