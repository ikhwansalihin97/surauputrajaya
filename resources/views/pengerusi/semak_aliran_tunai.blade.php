@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- HEADER --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <div class="mb-1">
                <a href="{{ route('pengerusi.pengesahan.index') }}" class="text-decoration-none small text-muted">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Senarai Pengesahan
                </a>
            </div>
            <h4 class="fw-bold mb-1" style="color: #0f172a;">
                <i class="fa-solid fa-list-check text-primary me-2"></i>Semakan Laporan Aliran Tunai (Bulan: {{ $namaBulanTahun ?? \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y') }})
            </h4>
            <div class="text-muted small">
                {{ $surau->nama_surau }} &bull; Status Semakan: 
                @if($pengesahan->status === 'DISAHKAN')
                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Telah Disahkan</span>
                @elseif($pengesahan->status === 'MENUNGGU')
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Pengesahan Anda</span>
                @elseif($pengesahan->status === 'KUIRI')
                    <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                @endif
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('surau.kewangan.aliran.pdf', $bulan) }}" target="_blank" class="btn btn-outline-primary btn-sm shadow-sm">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak / Papar PDF
            </a>
            @if($pengesahan->status !== 'DISAHKAN')
                <button type="button" class="btn btn-outline-danger btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKuiri">
                    <i class="fa-solid fa-circle-exclamation me-1"></i> Kemukakan Kuiri
                </button>
                <form action="{{ route('pengerusi.aliran.sahkan', $bulan) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm shadow-sm" onclick="return confirm('Adakah anda mengesahkan laporan aliran tunai bagi bulan {{ $namaBulanTahun ?? \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y') }} ini?');">
                        <i class="fa-solid fa-check-circle me-1"></i> Sahkan Laporan Aliran Tunai
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- KPI RINGKASAN BULAN --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white">
                <small class="text-muted fw-semibold">Jumlah Pendapatan Bulan Ini</small>
                <h4 class="fw-bold text-success mb-0 mt-1">RM {{ number_format($totalPendapatan, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white">
                <small class="text-muted fw-semibold">Jumlah Perbelanjaan Bulan Ini</small>
                <h4 class="fw-bold text-danger mb-0 mt-1">RM {{ number_format($totalPerbelanjaan, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white">
                <small class="text-muted fw-semibold">Lebihan / (Kurangan) Bulan Ini</small>
                <h4 class="fw-bold {{ $bakiBulan >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                    RM {{ number_format($bakiBulan, 2) }}
                </h4>
            </div>
        </div>
    </div>

    {{-- SENARAI TRANSAKSI --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-receipt text-primary me-2"></i>Senarai Transaksi Masuk & Keluar ({{ $transaksiList->count() }} Transaksi)
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small">
                            <th class="ps-3" style="width: 120px;">Tarikh</th>
                            <th style="width: 130px;">Jenis</th>
                            <th>Kategori & Keterangan</th>
                            <th>No. Resit / Lampiran</th>
                            <th class="text-end pe-3" style="width: 150px;">Jumlah (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiList as $t)
                            <tr>
                                <td class="ps-3 fw-semibold text-secondary">
                                    {{ $t->tarikh ? $t->tarikh->format('d/m/Y') : '-' }}
                                </td>
                                <td>
                                    @if($t->jenis === 'PENDAPATAN')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                                            Pendapatan
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">
                                            Perbelanjaan
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $t->kategori }}</div>
                                    <div class="small text-muted">{{ $t->keterangan }}</div>
                                </td>
                                <td>
                                    @if($t->no_resit_baucar)
                                        <span class="small font-monospace">{{ $t->no_resit_baucar }}</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                    @if($t->fail_resit_path)
                                        <div class="mt-1">
                                            <a href="{{ asset('storage/' . $t->fail_resit_path) }}" target="_blank" class="small text-decoration-none">
                                                <i class="fa-solid fa-paperclip me-1"></i>Lihat Fail Resit
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end pe-3 fw-bold {{ $t->jenis === 'PENDAPATAN' ? 'text-success' : 'text-danger' }}">
                                    {{ $t->jenis === 'PENDAPATAN' ? '+' : '-' }} {{ number_format($t->jumlah, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    Tiada rekod transaksi bagi bulan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
            <form action="{{ route('pengerusi.aliran.kuiri', $bulan) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">
                        Sila nyatakan butiran pembetulan atau dokumen sokongan yang perlu dilengkapkan semula oleh Bendahari Surau bagi laporan aliran tunai bulan <strong>{{ $namaBulanTahun ?? \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y') }}</strong>.
                    </p>
                    <textarea name="catatan" class="form-control" rows="4" placeholder="Cth: Sila semak semula baucar bayaran bagi utiliti elektrik kerana lampiran resit tidak jelas..." required></textarea>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger">Hantar Kuiri ke Bendahari</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
