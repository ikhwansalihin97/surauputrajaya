@extends('layouts.app')

@php
    $namaBulanMs = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
        5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember',
    ];
    $tarikhHariIni = date('Y-m-d');
@endphp

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- HERO BANNER LEJAR TAHUNAN --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 58px; height: 58px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-book-bookmark fa-2xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1.5 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-book-open me-1"></i> BUKU LEJAR TRANSAKSI TAHUNAN
                        </span>
                        <span class="badge bg-white text-primary fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-calendar me-1"></i> TAHUN {{ $tahun }}
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
                    <div class="small text-white-50">
                        Rekod Penuh Aliran Tunai &amp; Bank Tahun <strong>{{ $tahun }}</strong>
                        &nbsp;&bull;&nbsp; Sesi: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi' }}</strong>
                        &nbsp;&bull;&nbsp; No. Akaun: <strong class="text-white font-monospace">{{ $surau->no_akaun_bank ?: '-' }}</strong>
                        @if($surau->tarikh_pembukaan_akaun)
                            &nbsp;&bull;&nbsp; Dibuka: <strong class="text-white">{{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}</strong>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                {{-- Pemilih Tukar Tahun --}}
                <div class="dropdown">
                    <button class="btn btn-light btn-sm fw-semibold dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-regular fa-calendar-days me-1 text-primary"></i> Tukar Tahun ({{ $tahun }})
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        @foreach($senaraiTahunLain as $thn)
                            <li>
                                <a class="dropdown-item py-1.5 {{ (int) $thn === (int) $tahun ? 'active fw-bold' : '' }}" href="{{ route('surau.kewangan_v2.tahunan.lejar', $thn) }}">
                                    Tahun {{ $thn }} @if((int) $thn === (int) date('Y')) <span class="badge bg-primary text-white ms-1" style="font-size:0.65rem;">Semasa</span> @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Butang Ke Borang Tahunan --}}
                <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahun) }}" class="btn btn-outline-light btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-file-invoice-dollar me-1"></i> Borang AGM {{ $tahun }}
                </a>

                {{-- Butang Ke Senarai Tahun --}}
                <a href="{{ route('surau.kewangan_v2.tahunan.index') }}" class="btn btn-outline-light btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Senarai Tahun
                </a>
            </div>
        </div>
    </div>

    {{-- KAD RINGKASAN BAKI BUKU LEJAR TAHUN {{ $tahun }} --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #64748b !important;">
                <div class="card-body p-3">
                    <small class="text-muted fw-semibold text-uppercase d-block mb-1" style="font-size: 0.72rem;">Baki Awal Pembukaan</small>
                    <h4 class="fw-bold text-dark mb-1">RM {{ number_format($bakiAwalTahun, 2) }}</h4>
                    <div class="text-muted small" style="font-size: 11px;">1 Januari {{ $tahun }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body p-3">
                    <small class="text-muted fw-semibold text-uppercase d-block mb-1" style="font-size: 0.72rem;">Jumlah Pendapatan (Masuk)</small>
                    <h4 class="fw-bold text-success mb-1">+ RM {{ number_format($totalPendapatan, 2) }}</h4>
                    <div class="text-muted small" style="font-size: 11px;">Kutipan Sepanjang {{ $tahun }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #dc2626 !important;">
                <div class="card-body p-3">
                    <small class="text-muted fw-semibold text-uppercase d-block mb-1" style="font-size: 0.72rem;">Jumlah Perbelanjaan (Keluar)</small>
                    <h4 class="fw-bold text-danger mb-1">- RM {{ number_format($totalPerbelanjaan, 2) }}</h4>
                    <div class="text-muted small" style="font-size: 11px;">Bayaran Sepanjang {{ $tahun }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-primary text-white">
                <div class="card-body p-3">
                    <small class="fw-semibold text-uppercase d-block mb-1 opacity-75" style="font-size: 0.72rem;">Baki Akhir Buku Tunai</small>
                    <h4 class="fw-bold mb-1">RM {{ number_format($bakiAkhirTahun, 2) }}</h4>
                    <div class="small opacity-75" style="font-size: 11px;">31 Disember {{ $tahun }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- BAR PENAPIS & CARIAN TRANSAKSI LEJAR TAHUN {{ $tahun }} --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3">
            <form action="{{ route('surau.kewangan_v2.tahunan.lejar', $tahun) }}" method="GET" class="row g-2 align-items-center">
                {{-- Penapis Bulan --}}
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Pilih Bulan</label>
                    <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua 12 Bulan ({{ $tahun }}) --</option>
                        @for($m = 1; $m <= 12; $m++)
                            @php $kodBln = sprintf('%04d-%02d', $tahun, $m); @endphp
                            <option value="{{ $kodBln }}" {{ $bulanPilihan === $kodBln ? 'selected' : '' }}>
                                {{ $namaBulanMs[$m] }} {{ $tahun }}
                            </option>
                        @endfor
                    </select>
                </div>

                {{-- Penapis Jenis --}}
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Jenis Aliran</label>
                    <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Jenis</option>
                        <option value="PENDAPATAN" {{ $jenisPilihan === 'PENDAPATAN' ? 'selected' : '' }}>Pendapatan (+)</option>
                        <option value="PERBELANJAAN" {{ $jenisPilihan === 'PERBELANJAAN' ? 'selected' : '' }}>Perbelanjaan (-)</option>
                    </select>
                </div>

                {{-- Penapis Kategori --}}
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Kategori</label>
                    <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach($senaraiKategori as $kat)
                            <option value="{{ $kat }}" {{ $kategoriPilihan === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Carian Keterangan / No Resit --}}
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Carian Keterangan / Resit</label>
                    <div class="input-group input-group-sm">
                        <input type="text" name="carian" value="{{ $carian }}" class="form-control" placeholder="Cari keterangan / no resit...">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                </div>

                {{-- Reset Filter --}}
                <div class="col-md-1 d-flex align-items-end">
                    @if($bulanPilihan || $jenisPilihan || $kategoriPilihan || $carian)
                        <a href="{{ route('surau.kewangan_v2.tahunan.lejar', $tahun) }}" class="btn btn-sm btn-light border text-danger w-100" title="Set Semula Penapis">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- JADUAL BUKU LEJAR TRANSAKSI TAHUN {{ $tahun }} --}}
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                    <i class="fa-solid fa-list-ol"></i>
                </span>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        Buku Lejar Transaksi Kewangan — Tahun {{ $tahun }}
                        @if($bulanPilihan)
                            <span class="text-primary fw-normal">({{ \Carbon\Carbon::createFromFormat('Y-m', $bulanPilihan)->locale('ms')->translatedFormat('F Y') }})</span>
                        @endif
                    </h6>
                    <small class="text-muted">{{ $senaraiTransaksi->count() }} rekod transaksi dipaparkan.</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($penyataTahunan && $penyataTahunan->sudahLengkapDiaudit())
                    <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                        <i class="fa-solid fa-file-pdf me-1"></i> Penyata AGM {{ $tahun }}
                    </a>
                @else
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold opacity-75" disabled
                            title="PDF Penyata AGM {{ $tahun }} hanya boleh dicetak selepas pengesahan Pengerusi serta perakuan Pemeriksa 1 &amp; 2 selesai">
                        <i class="fa-solid fa-lock me-1"></i> Penyata AGM Terkunci
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light text-secondary">
                    <tr class="text-uppercase" style="font-size: 0.75rem;">
                        <th class="ps-3" style="width: 110px;">Tarikh</th>
                        <th style="width: 90px;">Jenis</th>
                        <th style="width: 150px;">Kategori</th>
                        <th>Keterangan Transaksi</th>
                        <th style="width: 160px;">No. Resit / Lampiran</th>
                        <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                        <th class="text-end" style="width: 150px;">Baki Progresif (RM)</th>
                        <th class="text-center" style="width: 120px;">Status Lejar Bulan</th>
                        <th class="text-center pe-3" style="width: 175px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $runningBalance = $bakiAwalTahun;
                    @endphp
                    {{-- Baris Baki Pembukaan 1 Jan --}}
                    @if(!$bulanPilihan && !$jenisPilihan && !$kategoriPilihan && !$carian)
                        <tr class="table-warning">
                            <td class="ps-3 fw-semibold">01/01/{{ $tahun }}</td>
                            <td><span class="badge bg-warning text-dark">B/F</span></td>
                            <td><span class="badge bg-light text-dark border">Baki Awal</span></td>
                            <td class="fw-semibold">Baki Pembukaan 1 Januari {{ $tahun }} (Tunai &amp; Bank)</td>
                            <td class="text-muted small">-</td>
                            <td class="text-end text-muted">-</td>
                            <td class="text-end fw-bold text-primary">RM {{ number_format($runningBalance, 2) }}</td>
                            <td class="text-center"><span class="badge bg-secondary-subtle text-dark border">Pembukaan</span></td>
                            <td class="text-center pe-3 text-muted small">-</td>
                        </tr>
                    @endif

                    @forelse($senaraiTransaksi as $t)
                        @php
                            $isMasuk = ($t->jenis === 'PENDAPATAN');
                            $isPindahan = ($t->jenis === 'PINDAHAN');
                            if (!$isPindahan) {
                                $runningBalance = $isMasuk ? $runningBalance + $t->jumlah : $runningBalance - $t->jumlah;
                            }
                            $bulanTx = $t->tarikh ? $t->tarikh->format('Y-m') : null;
                            $tutupBulanItem = $bulanTx ? ($senaraiTutupBulan[$bulanTx] ?? null) : null;
                            $isTxTerkunci = ($tutupBulanItem && $tutupBulanItem->status === 'DISAHKAN');
                        @endphp
                        <tr>
                            <td class="ps-3 text-nowrap fw-semibold text-secondary">
                                {{ $t->tarikh ? $t->tarikh->format('d/m/Y') : '-' }}
                            </td>
                            <td>
                                @if($isPindahan)
                                    <span class="badge bg-info bg-opacity-10 text-info-emphasis border border-info-subtle rounded-pill px-2.5 py-1">
                                        <i class="fa-solid fa-right-left me-1"></i>Pindahan
                                    </span>
                                @elseif($isMasuk)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle rounded-pill px-2.5 py-1">
                                        <i class="fa-solid fa-arrow-down-left me-1"></i>Masuk
                                    </span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle rounded-pill px-2.5 py-1">
                                        <i class="fa-solid fa-arrow-up-right me-1"></i>Keluar
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $t->kategori }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $t->keterangan }}</div>
                                <div class="text-muted small" style="font-size: 11px;">Kaedah: {{ $t->kaedah_bayaran }}</div>
                            </td>
                            <td>
                                @if($t->no_resit_baucar)
                                    <div class="fw-semibold text-dark small">{{ $t->no_resit_baucar }}</div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                                @if($t->fail_resit_path)
                                    <a href="{{ asset('storage/' . $t->fail_resit_path) }}" target="_blank" class="small text-decoration-none text-primary d-inline-block mt-0.5">
                                        <i class="fa-solid fa-paperclip me-1"></i>Lampiran Resit
                                    </a>
                                @endif
                            </td>
                            <td class="text-end fw-bold {{ $isPindahan ? 'text-info-emphasis' : ($isMasuk ? 'text-success' : 'text-danger') }}">
                                {{ $isPindahan ? '⇄' : ($isMasuk ? '+' : '-') }} {{ number_format($t->jumlah, 2) }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                RM {{ number_format($runningBalance, 2) }}
                            </td>
                            <td class="text-center">
                                @if($tutupBulanItem && $tutupBulanItem->status === 'DISAHKAN')
                                    <span class="badge bg-success rounded-pill px-2 py-0.5" title="Disahkan oleh Pengerusi">
                                        <i class="fa-solid fa-check me-1"></i>Disahkan
                                    </span>
                                @elseif($tutupBulanItem && $tutupBulanItem->status === 'MENUNGGU')
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5" title="Menunggu pengesahan Pengerusi">
                                        <i class="fa-solid fa-clock me-1"></i>Menunggu
                                    </span>
                                @elseif($tutupBulanItem && $tutupBulanItem->status === 'KUIRI')
                                    <span class="badge bg-danger rounded-pill px-2 py-0.5" title="Kuiri oleh Pengerusi">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>Kuiri
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-0.5">Draf</span>
                                @endif
                            </td>
                            <td class="text-center pe-3 text-nowrap">
                                @if(!$isTxTerkunci)
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary py-0.5 px-2 btn-edit-transaksi text-nowrap"
                                                title="Kemaskini Transaksi"
                                                data-id="{{ $t->id }}"
                                                data-tarikh="{{ $t->tarikh ? $t->tarikh->format('Y-m-d') : '' }}"
                                                data-jenis="{{ $t->jenis }}"
                                                data-kategori="{{ $t->kategori }}"
                                                data-kaedah="{{ $t->kaedah_bayaran }}"
                                                data-jumlah="{{ $t->jumlah }}"
                                                data-keterangan="{{ $t->keterangan }}"
                                                data-no-resit="{{ $t->no_resit_baucar }}"
                                                data-lampiran-url="{{ $t->fail_resit_path ? asset('storage/' . $t->fail_resit_path) : '' }}">
                                            <i class="fa-solid fa-pen-to-square me-1"></i>Kemaskini
                                        </button>
                                        <form action="{{ route('surau.kewangan_v2.transaksi.destroy', $t) }}" method="POST" class="d-inline form-padam-transaksi m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0.5 px-2 btn-sah-padam text-nowrap" title="Padam Transaksi" data-keterangan="{{ $t->keterangan }}" data-jumlah="{{ number_format($t->jumlah, 2) }}">
                                                <i class="fa-solid fa-trash-can me-1"></i>Padam
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="badge bg-light text-muted border" title="Akaun bulan ini telah disahkan oleh Pengerusi Surau">
                                        <i class="fa-solid fa-lock me-1"></i>Disahkan
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                                Tiada transaksi kewangan ditemui bagi padanan pilihan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($senaraiTransaksi->isNotEmpty())
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="5" class="ps-3 py-3 text-uppercase">Baki Akhir Lejar (Tahun {{ $tahun }})</td>
                            <td class="text-end text-primary fs-6" colspan="2">RM {{ number_format($runningBalance, 2) }}</td>
                            <td colspan="2" class="pe-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

</div>

{{-- ── MODAL KEMASKINI TRANSAKSI ── --}}
<div class="modal fade" id="modalEditTransaksi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-1"></i> Kemaskini Transaksi Kewangan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEditTransaksi" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Jenis Transaksi <span class="text-danger">*</span></label>
                        <select name="jenis" id="edit_modal_jenis" class="form-select" onchange="tukarKategoriEdit(this.value)" required>
                            <option value="PENDAPATAN">Pendapatan (Duit Masuk)</option>
                            <option value="PERBELANJAAN">Perbelanjaan (Duit Keluar)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tarikh <span class="text-danger">*</span></label>
                            <input type="date" name="tarikh" id="edit_input_tarikh" class="form-control" max="{{ $tarikhHariIni }}" required>
                            <div id="ralat_edit_tarikh_terkunci" class="text-danger small mt-1 d-none" style="font-size: 11px;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Bulan ini (<span id="teks_edit_bulan_terkunci"></span>) telah disahkan oleh Pengerusi Surau.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Jumlah (RM) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="jumlah" id="edit_jumlah" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kategori <span class="text-danger">*</span></label>
                            <select name="kategori" id="edit_modal_kategori" class="form-select" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kaedah Bayaran</label>
                            <select name="kaedah_bayaran" id="edit_kaedah_bayaran" class="form-select">
                                <option value="BANK_TRANSFER">Pindahan Bank</option>
                                <option value="TUNAI">Tunai</option>
                                <option value="QR_DUITNOW">QR DuitNow</option>
                                <option value="CEK">Cek</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan / Butiran <span class="text-danger">*</span></label>
                        <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">No. Resit / Baucar</label>
                            <input type="text" name="no_resit_baucar" id="edit_no_resit" class="form-control" placeholder="Cth: RC-2026-001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Lampiran Baharu (Pilihan)</label>
                            <input type="file" name="fail_resit" id="edit_fail_resit" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted d-block" style="font-size: 11px;">Muat naik jika ingin gantikan lampiran</small>
                            <a id="edit_lampiran_sedia_ada" href="#" target="_blank" class="small text-decoration-none text-primary d-none mt-1">
                                <i class="fa-solid fa-paperclip me-1"></i>Lihat Lampiran Sedia Ada
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn_simpan_edit_transaksi" class="btn btn-sm btn-warning fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const kategoriPendapatan = @json(\App\Models\SurauKewanganV2Transaksi::KATEGORI_PENDAPATAN);
const kategoriPerbelanjaan = @json(\App\Models\SurauKewanganV2Transaksi::KATEGORI_PERBELANJAAN);
const senaraiBulanTerkunci = @json($senaraiBulanTerkunci ?? []);

function semakTarikhEditTerkunci() {
    const inputTarikh = document.getElementById('edit_input_tarikh');
    const ralatDiv = document.getElementById('ralat_edit_tarikh_terkunci');
    const teksBulan = document.getElementById('teks_edit_bulan_terkunci');
    const btnSimpan = document.getElementById('btn_simpan_edit_transaksi');

    if (!inputTarikh) return;
    const val = inputTarikh.value;
    if (!val) {
        ralatDiv?.classList.add('d-none');
        if (btnSimpan) btnSimpan.disabled = false;
        inputTarikh.classList.remove('is-invalid');
        return;
    }

    const bulanDipilih = val.substring(0, 7);
    const terkunci = senaraiBulanTerkunci.includes(bulanDipilih);

    if (teksBulan) teksBulan.textContent = bulanDipilih;
    ralatDiv?.classList.toggle('d-none', !terkunci);
    if (btnSimpan) btnSimpan.disabled = terkunci;
    inputTarikh.classList.toggle('is-invalid', terkunci);
}

function tukarKategoriEdit(jenis, nilaiTerpilih = null) {
    const select = document.getElementById('edit_modal_kategori');
    if (!select) return;

    const senarai = jenis === 'PENDAPATAN' ? kategoriPendapatan : kategoriPerbelanjaan;
    select.innerHTML = '';

    let ditemui = false;
    senarai.forEach((k) => {
        const opt = document.createElement('option');
        opt.value = k;
        opt.textContent = k;
        if (nilaiTerpilih && k === nilaiTerpilih) {
            opt.selected = true;
            ditemui = true;
        }
        select.appendChild(opt);
    });

    if (nilaiTerpilih && !ditemui) {
        const opt = document.createElement('option');
        opt.value = nilaiTerpilih;
        opt.textContent = nilaiTerpilih;
        opt.selected = true;
        select.appendChild(opt);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const editInputTarikh = document.getElementById('edit_input_tarikh');
    if (editInputTarikh) {
        editInputTarikh.addEventListener('change', semakTarikhEditTerkunci);
        editInputTarikh.addEventListener('input', semakTarikhEditTerkunci);
    }

    const modalEditEl = document.getElementById('modalEditTransaksi');
    const modalEditBs = modalEditEl ? new bootstrap.Modal(modalEditEl) : null;
    const formEdit = document.getElementById('formEditTransaksi');

    document.querySelectorAll('.btn-edit-transaksi').forEach((btn) => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const tarikh = this.dataset.tarikh;
            const jenis = this.dataset.jenis;
            const kategori = this.dataset.kategori;
            const kaedah = this.dataset.kaedah;
            const jumlah = this.dataset.jumlah;
            const keterangan = this.dataset.keterangan;
            const noResit = this.dataset.noResit || '';
            const lampiranUrl = this.dataset.lampiranUrl || '';

            if (formEdit) {
                formEdit.action = `/surau/kewangan-v2/transaksi/${id}`;
            }

            document.getElementById('edit_modal_jenis').value = jenis;
            tukarKategoriEdit(jenis, kategori);

            document.getElementById('edit_input_tarikh').value = tarikh;
            document.getElementById('edit_jumlah').value = jumlah;
            document.getElementById('edit_kaedah_bayaran').value = kaedah || 'BANK_TRANSFER';
            document.getElementById('edit_keterangan').value = keterangan;
            document.getElementById('edit_no_resit').value = noResit;

            const fileInput = document.getElementById('edit_fail_resit');
            if (fileInput) fileInput.value = '';

            const pautanLampiran = document.getElementById('edit_lampiran_sedia_ada');
            if (pautanLampiran) {
                if (lampiranUrl) {
                    pautanLampiran.href = lampiranUrl;
                    pautanLampiran.classList.remove('d-none');
                    pautanLampiran.classList.add('d-inline-block');
                } else {
                    pautanLampiran.href = '#';
                    pautanLampiran.classList.add('d-none');
                    pautanLampiran.classList.remove('d-inline-block');
                }
            }

            semakTarikhEditTerkunci();
            modalEditBs?.show();
        });
    });

    document.querySelectorAll('.btn-sah-padam').forEach((btn) => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            const ket = this.dataset.keterangan || 'transaksi ini';
            const jumlah = this.dataset.jumlah || '0.00';

            if (typeof Swal === 'undefined') {
                if (confirm(`Padam rekod ${ket} (RM ${jumlah})?`)) form.submit();
                return;
            }

            Swal.fire({
                title: 'Padam Transaksi?',
                html: `Adakah anda pasti mahu memadam rekod: <br><strong class="text-danger">${ket} (RM ${jumlah})</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Ya, Padam',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
});
</script>
@endsection
