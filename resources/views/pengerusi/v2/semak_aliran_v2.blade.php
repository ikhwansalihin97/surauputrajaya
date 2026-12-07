@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- BREADCRUMB --}}
    <!-- <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item">
                <a href="{{ route('pengerusi.dashboard') }}" class="text-decoration-none">
                    <i class="fa-solid fa-gauge-high me-1"></i> Dashboard Pengerusi
                </a>
            </li>
            <li class="breadcrumb-item">
                <a href="{{ route('pengerusi.pengesahan.index') }}" class="text-decoration-none">
                    Pengesahan Pengerusi
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Aliran Bulanan {{ $namaBulanTahun }}</li>
        </ol>
    </nav> -->

    {{-- HERO HEADER STANDARD (SAMA DENGAN SENARAI PENGESAHAN) --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-stamp fa-xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-clipboard-check me-1"></i> MODUL PENGESAHAN V2
                        </span>
                        <span class="badge bg-white text-primary fw-bold" style="font-size:0.72rem;">
                            Semakan &amp; Perakuan Pengerusi
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1 text-white">Semakan Aliran Tunai — {{ $namaBulanTahun }}</h4>
                    <div class="small text-white-50">
                        {{ $surau->nama_surau }} &bull; Sesi: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi' }}</strong>
                        &bull; Status Semakan: 
                        @if($tutup->status === 'DISAHKAN')
                            <span class="badge bg-success ms-1"><i class="fa-solid fa-check me-1"></i>Telah Disahkan</span>
                        @elseif($tutup->status === 'MENUNGGU')
                            <span class="badge bg-warning text-dark fw-bold ms-1"><i class="fa-solid fa-clock me-1"></i>Menunggu Pengesahan Anda</span>
                        @elseif($tutup->status === 'KUIRI')
                            <span class="badge bg-danger ms-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Ada Kuiri</span>
                        @else
                            <span class="badge bg-secondary ms-1">Draf</span>
                        @endif
                    </div>
                </div>
            </div>
            <div>
                <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-light btn-sm fw-bold shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Senarai
                </a>
            </div>
        </div>
    </div>

    {{-- BARIS TINDAKAN SEBARIS KHAS (HORIZONTAL ACTION BAR) --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-2 px-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark border py-1.5 px-2.5 small">
                    <i class="fa-regular fa-calendar-check text-primary me-1"></i> Bulan: <strong>{{ $namaBulanTahun }}</strong>
                </span>
                <span class="text-muted small">
                    Tindakan Pegawai Pengesah:
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($tutup->status === 'DISAHKAN')
                    <a href="{{ route('surau.kewangan_v2.aliran.pdf', $bulan) }}" target="_blank" class="btn btn-outline-danger btn-sm px-3 py-1.5 fw-semibold shadow-sm">
                        <i class="fa-solid fa-file-pdf me-1"></i> Cetak / Papar PDF
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-1.5 fw-semibold shadow-sm opacity-75" disabled
                            title="PDF Aliran Bulanan hanya boleh dicetak selepas disahkan oleh Pengerusi Surau.">
                        <i class="fa-solid fa-lock me-1"></i> PDF Terkunci
                    </button>
                @endif
                @if($tutup->status !== 'DISAHKAN')
                    <button type="button" class="btn btn-outline-danger btn-sm px-3 py-1.5 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKuiri">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> Kemukakan Kuiri
                    </button>
                    <form action="{{ route('pengerusi.aliran_v2.sahkan', $bulan) }}" method="POST" id="formSahkanAliran" class="d-inline m-0">
                        @csrf
                        <button type="button"
                                class="btn {{ empty($sekatanTurutan) ? 'btn-success' : 'btn-secondary opacity-75' }} btn-sm px-3 py-1.5 fw-bold shadow-sm"
                                id="btnSahkanAliran"
                                data-bulan="{{ $namaBulanTahun }}"
                                {{ !empty($sekatanTurutan) ? 'disabled' : '' }}>
                            <i class="fa-solid {{ empty($sekatanTurutan) ? 'fa-check-circle' : 'fa-lock' }} me-1"></i> Sahkan Laporan Aliran Tunai
                        </button>
                    </form>
                @else
                    <span class="badge bg-success-subtle text-success py-2 px-3 fw-semibold border border-success-subtle">
                        <i class="fa-solid fa-circle-check me-1"></i> Laporan Ini Telah Disahkan Oleh Anda
                    </span>
                @endif
            </div>
        </div>
    </div>

    @if(!empty($sekatanTurutan) && $tutup->status !== 'DISAHKAN')
        <div class="alert alert-warning border-0 shadow-sm mb-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div class="small">
                <i class="fa-solid fa-circle-info me-2"></i>
                {{ \App\Models\SurauKewanganV2TutupBulan::mesejSekatanTurutan($sekatanTurutan, $bulan, 'sahkan') }}
            </div>
            <a href="{{ route('pengerusi.pengesahan.index') }}" class="btn btn-sm btn-warning fw-bold text-dark text-nowrap">
                <i class="fa-solid fa-list-check me-1"></i> Semak Senarai Pengesahan
            </a>
        </div>
    @endif

    @if($tutup->status === 'KUIRI' && filled($tutup->catatan_pengerusi))
        <div class="alert alert-danger border-0 shadow-sm mb-3 small">
            <strong><i class="fa-solid fa-triangle-exclamation me-1"></i> Kuiri Semasa:</strong> {{ $tutup->catatan_pengerusi }}
        </div>
    @endif

    {{-- KPI 4 KAD --}}
    <div class="row g-2 mb-4 text-center">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 rounded-3 bg-light">
                <small class="text-muted d-block mb-1" style="font-size: 11px;">Baki Bawa Ke Hadapan</small>
                <h5 class="fw-bold text-dark mb-0">RM {{ number_format($tutup->baki_bawa_kehadapan, 2) }}</h5>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 rounded-3 bg-success-subtle">
                <small class="text-success d-block mb-1" style="font-size: 11px;">Jumlah Masuk (+)</small>
                <h5 class="fw-bold text-success mb-0">+ RM {{ number_format($tutup->jumlah_pendapatan, 2) }}</h5>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 rounded-3 bg-danger-subtle">
                <small class="text-danger d-block mb-1" style="font-size: 11px;">Jumlah Keluar (-)</small>
                <h5 class="fw-bold text-danger mb-0">- RM {{ number_format($tutup->jumlah_perbelanjaan, 2) }}</h5>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 rounded-3 bg-primary-subtle">
                <small class="text-primary d-block mb-1" style="font-size: 11px;">Baki Akhir Buku Tunai</small>
                <h5 class="fw-bold text-primary mb-0">RM {{ number_format($tutup->baki_akhir_buku, 2) }}</h5>
            </div>
        </div>
    </div>

    {{-- SEMAKAN PENYATA BANK & PERDAMAIAN BANK --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-building-columns me-2 text-primary"></i>Semakan Penyata Bank &amp; Perdamaian Bank
            </h6>
            @if(!empty($tutup->fail_penyata_bank_path))
                <a href="{{ asset('storage/' . $tutup->fail_penyata_bank_path) }}" target="_blank" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="fa-solid fa-file-lines me-1"></i> Lihat Salinan Penyata Bank
                </a>
            @endif
        </div>
        <div class="card-body p-3">
            @if(empty($adakahAkaunBankAktif) && $tutup->baki_penyata_bank === null)
                <div class="alert alert-info border-0 mb-0 small py-2 px-3">
                    <i class="fa-solid fa-coins me-1"></i>
                    <strong>Mod Tunai Sahaja:</strong> Akaun bank surau belum dibuka pada bulan <strong>{{ $namaBulanTahun }}</strong>; muat naik penyata bank dikecualikan bagi bulan ini.
                </div>
            @elseif($tutup->baki_penyata_bank !== null)
                @php
                    $bakiBankBukuSemasa = (float) ($tutup->baki_akhir_bank ?? $tutup->baki_akhir_buku);
                    $bakiTunaiSemasa = (float) ($tutup->baki_akhir_tunai ?? 0.0);
                    $bezaBank = round($bakiBankBukuSemasa - (float) $tutup->baki_penyata_bank, 2);
                @endphp
                <div class="row g-3 align-items-center small">
                    <div class="col-md-4">
                        <div class="text-muted">Akaun Bank</div>
                        <div class="fw-bold text-dark">{{ $tutup->nama_bank ?? $surau->nama_bank ?? '-' }}</div>
                        <div class="text-muted font-monospace" style="font-size: 12px;">{{ $tutup->no_akaun_bank ?? $surau->no_akaun_bank ?? '-' }}</div>
                        @if($surau->tarikh_pembukaan_akaun)
                            <div class="text-muted" style="font-size: 11px;">Dibuka: {{ $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') }}</div>
                        @endif
                        @if($tutup->tarikh_penyata)
                            <div class="text-muted" style="font-size: 11px;">Tarikh Penyata: {{ $tutup->tarikh_penyata->format('d/m/Y') }}</div>
                        @endif
                    </div>
                    <div class="col-6 col-md-2 text-md-end">
                        <div class="text-muted">Baki Buku Bank</div>
                        <div class="fw-bold text-primary fs-6 font-monospace">RM {{ number_format($bakiBankBukuSemasa, 2) }}</div>
                        <div class="text-muted" style="font-size: 11px;">Tunai: RM {{ number_format($bakiTunaiSemasa, 2) }}</div>
                    </div>
                    <div class="col-6 col-md-3 text-md-end">
                        <div class="text-muted">Baki Penyata Bank</div>
                        <div class="fw-bold text-success fs-6 font-monospace">RM {{ number_format($tutup->baki_penyata_bank, 2) }}</div>
                    </div>
                    <div class="col-md-3 text-md-end">
                        <div class="text-muted">Varians (Buku Bank - Penyata)</div>
                        <div class="fw-bold fs-6 font-monospace {{ abs($bezaBank) < 0.01 ? 'text-success' : 'text-danger' }}">
                            RM {{ number_format($bezaBank, 2) }}
                        </div>
                        @if(abs($bezaBank) < 0.01)
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Seimbang</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Ada Perbezaan</span>
                        @endif
                    </div>
                </div>
            @else
                <div class="text-muted small">
                    <i class="fa-solid fa-circle-exclamation text-warning me-1"></i> Tiada rekod penyata bank dimuat naik bagi bulan ini.
                </div>
            @endif
        </div>
    </div>

    {{-- JADUAL TRANSAKSI BULAN INI --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list me-2 text-primary"></i>Senarai Transaksi Bagi Bulan {{ $namaBulanTahun }}</h6>
            <span class="text-muted small">{{ $transaksiList->count() }} transaksi</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="ps-3" style="width: 110px;">Tarikh</th>
                        <th style="width: 90px;">Jenis</th>
                        <th style="width: 140px;">Kategori</th>
                        <th>Keterangan</th>
                        <th style="width: 170px;">No. Resit / Lampiran</th>
                        <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                        <th class="text-end" style="width: 150px;">Baki Progresif (RM)</th>
                        <th class="text-center pe-3" style="width: 130px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $tarikhAwalBulan = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->format('d/m/Y');
                        $runningBalance = $tutup->baki_bawa_kehadapan;
                    @endphp
                    <tr class="table-warning">
                        <td class="ps-3 fw-semibold">{{ $tarikhAwalBulan }}</td>
                        <td><span class="badge bg-warning text-dark">B/F</span></td>
                        <td><span class="badge bg-light text-dark border">Baki Awal</span></td>
                        <td class="fw-semibold">Baki Bawa Ke Hadapan (Brought Forward)</td>
                        <td class="text-muted small">-</td>
                        <td class="text-end text-muted">-</td>
                        <td class="text-end fw-bold text-primary">RM {{ number_format($runningBalance, 2) }}</td>
                        <td class="text-center pe-3"><span class="badge bg-secondary-subtle text-dark border">Pembukaan</span></td>
                    </tr>

                    @forelse($transaksiList as $t)
                        @php
                            $isMasuk = $t->jenis === 'PENDAPATAN';
                            $isPindahan = $t->jenis === 'PINDAHAN';
                            if (!$isPindahan) {
                                $runningBalance = $isMasuk ? $runningBalance + $t->jumlah : $runningBalance - $t->jumlah;
                            }
                        @endphp
                        <tr>
                            <td class="ps-3 text-nowrap">{{ $t->tarikh->format('d/m/Y') }}</td>
                            <td>
                                @if($isPindahan)
                                    <span class="badge bg-info-subtle text-info-emphasis">Pindahan</span>
                                @else
                                    <span class="badge {{ $isMasuk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                        {{ $isMasuk ? 'Masuk' : 'Keluar' }}
                                    </span>
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $t->kategori }}</span></td>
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
                                        <i class="fa-solid fa-paperclip me-1"></i>Lampiran
                                    </a>
                                @endif
                            </td>
                            <td class="text-end fw-bold {{ $isPindahan ? 'text-info-emphasis' : ($isMasuk ? 'text-success' : 'text-danger') }}">
                                {{ $isPindahan ? '⇄' : ($isMasuk ? '+' : '-') }} {{ number_format($t->jumlah, 2) }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                RM {{ number_format($runningBalance, 2) }}
                            </td>
                            <td class="text-center pe-3">
                                @if($tutup->status === 'DISAHKAN')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="fa-solid fa-circle-check me-1"></i>Disahkan
                                    </span>
                                @elseif($tutup->status === 'MENUNGGU')
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                        <i class="fa-solid fa-clock me-1"></i>Menunggu
                                    </span>
                                @elseif($tutup->status === 'KUIRI')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>Kuiri
                                    </span>
                                @else
                                    <span class="badge bg-light text-secondary border px-2 py-1">
                                        <i class="fa-solid fa-pen me-1"></i>Draf
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Tiada rekod transaksi tambahan bagi bulan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold">
                        <td colspan="5" class="ps-3 py-3 text-uppercase">Baki Akhir Buku Tunai ({{ $namaBulanTahun }})</td>
                        <td class="text-end text-muted">-</td>
                        <td class="text-end text-primary fs-6">RM {{ number_format($tutup->baki_akhir_buku, 2) }}</td>
                        <td class="pe-3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

</div>

{{-- MODAL KUIRI --}}
<div class="modal fade" id="modalKuiri" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i> Kemukakan Kuiri / Catatan Pembetulan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pengerusi.aliran_v2.kuiri', $bulan) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">
                        Sila nyatakan butiran pembetulan atau dokumen sokongan yang perlu dilengkapkan semula oleh Bendahari Surau bagi laporan aliran tunai bulan <strong>{{ $namaBulanTahun }}</strong>.
                    </p>
                    <textarea name="catatan" class="form-control" rows="4" placeholder="Cth: Sila semak semula baucar bayaran bagi utiliti elektrik..." required></textarea>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger">Hantar Kuiri ke Bendahari</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- SWEETALERT2 CDN & SCRIPT --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnSahkan = document.getElementById('btnSahkanAliran');
    if (btnSahkan) {
        btnSahkan.addEventListener('click', function () {
            const form = document.getElementById('formSahkanAliran');
            const bln = this.dataset.bulan || '';
            Swal.fire({
                title: 'Pengesahan Aliran Tunai?',
                html: `Adakah anda selaku Pengerusi Surau mengesahkan Laporan Aliran Tunai bagi bulan <strong>${bln}</strong> ini?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-check-circle me-1"></i> Ya, Sahkan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    }
});
</script>

@if(session('success'))
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berjaya!',
        text: {!! json_encode(session('success')) !!},
        timer: 3500,
        confirmButtonColor: '#10b981'
    });
</script>
@endif
@if(session('error'))
<script>
    Swal.fire({
        icon: 'error',
        title: 'Ralat!',
        text: {!! json_encode(session('error')) !!},
        confirmButtonColor: '#ef4444'
    });
</script>
@endif
@endsection
