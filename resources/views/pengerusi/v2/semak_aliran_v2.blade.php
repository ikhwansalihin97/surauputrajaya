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
                <a href="{{ route('surau.kewangan_v2.aliran.pdf', $bulan) }}" target="_blank" class="btn btn-outline-danger btn-sm px-3 py-1.5 fw-semibold shadow-sm">
                    <i class="fa-solid fa-file-pdf me-1"></i> Cetak / Papar PDF
                </a>
                @if($tutup->status !== 'DISAHKAN')
                    <button type="button" class="btn btn-outline-danger btn-sm px-3 py-1.5 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKuiri">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> Kemukakan Kuiri
                    </button>
                    <form action="{{ route('pengerusi.aliran_v2.sahkan', $bulan) }}" method="POST" id="formSahkanAliran" class="d-inline m-0">
                        @csrf
                        <button type="button" class="btn btn-success btn-sm px-3 py-1.5 fw-bold shadow-sm" id="btnSahkanAliran" data-bulan="{{ $namaBulanTahun }}">
                            <i class="fa-solid fa-check-circle me-1"></i> Sahkan Laporan Aliran Tunai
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
                            $runningBalance = $isMasuk ? $runningBalance + $t->jumlah : $runningBalance - $t->jumlah;
                        @endphp
                        <tr>
                            <td class="ps-3 text-nowrap">{{ $t->tarikh->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge {{ $isMasuk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $isMasuk ? 'Masuk' : 'Keluar' }}
                                </span>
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
                            <td class="text-end fw-bold {{ $isMasuk ? 'text-success' : 'text-danger' }}">
                                {{ $isMasuk ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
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
