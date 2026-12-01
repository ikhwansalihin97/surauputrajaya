@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- 1. HEADER --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="mb-2">
                <a href="{{ route('pengerusi.pengesahan.index') }}" class="text-decoration-none small text-muted">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Senarai Pengesahan
                </a>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0" style="color: #0f172a;">
                    <i class="fa-solid fa-file-signature text-primary me-2"></i>Semakan &amp; Pengesahan Penyata Kewangan Tahunan
                </h4>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">
                    Tahun {{ $tahun }}
                </span>
            </div>
            <div class="text-muted small">
                <strong>{{ $surau->nama_surau }}</strong>
                &bull; AGM Bil. {{ $mesyuarat->bilangan }}
                &bull; Sesi: <strong>{{ $sesi->label }}</strong>
            </div>

            {{-- NOTIS STATUS SEMASA / KUIRI (JIKA ADA) --}}
            @if($pengesahanPengerusi && $pengesahanPengerusi->status === 'KUIRI')
                <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger mt-3 mb-0 small">
                    <div class="fw-bold mb-1">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> Penyata Ini Sedang Berstatus Kuiri
                    </div>
                    <div>{{ $pengesahanPengerusi->catatan ?: 'Catatan kuiri telah dihantar kepada Bendahari untuk tindakan pembetulan.' }}</div>
                </div>
            @elseif($pengesahanPengerusi && $pengesahanPengerusi->status === 'DISAHKAN')
                <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success mt-3 mb-0 small">
                    <i class="fa-solid fa-circle-check me-1"></i>
                    Penyata kewangan tahunan telah disahkan
                    @if($pengesahanPengerusi->tarikh_tindakan)
                        pada <strong>{{ $pengesahanPengerusi->tarikh_tindakan->format('d/m/Y') }}</strong>
                    @endif
                    dan dimajukan untuk semakan Pemeriksa Kira-Kira 1 &amp; 2.
                </div>
            @endif
        </div>
    </div>

    {{-- 2. RINGKASAN ANGKA UTAMA (3 KAD KPI) --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Jumlah Pendapatan</span>
                        <span class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-arrow-down-left"></i>
                        </span>
                    </div>
                    <h4 class="fw-bold mb-0 text-success">RM {{ number_format($totalPendapatan, 2) }}</h4>
                    <small class="text-muted">Keseluruhan pendapatan tahun {{ $tahun }}</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #dc2626 !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Jumlah Perbelanjaan</span>
                        <span class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger">
                            <i class="fa-solid fa-arrow-up-right"></i>
                        </span>
                    </div>
                    <h4 class="fw-bold mb-0 text-danger">RM {{ number_format($totalPerbelanjaan, 2) }}</h4>
                    <small class="text-muted">Keseluruhan perbelanjaan tahun {{ $tahun }}</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid {{ $lebihanKurangan >= 0 ? '#2563eb' : '#dc2626' }} !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Lebihan / (Kurangan) Bersih</span>
                        <span class="rounded-circle p-2 {{ $lebihanKurangan >= 0 ? 'bg-primary bg-opacity-10 text-primary' : 'bg-danger bg-opacity-10 text-danger' }}">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </span>
                    </div>
                    <h4 class="fw-bold mb-0 {{ $lebihanKurangan >= 0 ? 'text-primary' : 'text-danger' }}">
                        RM {{ number_format($lebihanKurangan, 2) }}
                    </h4>
                    <small class="text-muted">Pendapatan tolak perbelanjaan</small>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. SECTION HORIZONTAL TINDAKAN PENGERUSI --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-light">
        <div class="card-body p-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-gavel"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark small">Tindakan Pengerusi</div>
                    <div class="text-muted small" style="font-size: 0.78rem;">
                        Semak dokumen rasmi atau buat keputusan pengesahan / kuiri penyata kewangan tahunan.
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-lg-end">
                @if($mesyuarat->laporan_kewangan_path)
                    <a href="{{ route('surau.kewangan.penyata.pdf', $mesyuarat->id) }}" target="_blank"
                       class="btn btn-outline-danger btn-sm fw-semibold shadow-sm text-nowrap">
                        <i class="fa-solid fa-file-pdf me-1"></i> Pratonton PDF Rasmi
                    </a>
                @endif

                @if(!$pengesahanPengerusi || $pengesahanPengerusi->status !== 'DISAHKAN')
                    <button type="button" class="btn btn-outline-danger btn-sm fw-semibold shadow-sm text-nowrap"
                            data-bs-toggle="modal" data-bs-target="#modalKuiriPenyata">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> Kuiri Penyata
                    </button>
                    <form action="{{ route('pengerusi.penyata.sahkan', $mesyuarat->id) }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm fw-bold shadow-sm text-nowrap"
                                onclick="return confirm('Adakah anda bersetuju untuk mengesahkan Penyata Kewangan Tahunan ini dan memajukannya kepada Pemeriksa Kira-Kira 1 & 2 untuk diaudit?');">
                            <i class="fa-solid fa-check-double me-1"></i> Sahkan &amp; Majukan ke Juruaudit
                        </button>
                    </form>
                @else
                    <span class="badge bg-success px-3 py-2">
                        <i class="fa-solid fa-circle-check me-1"></i>Telah Disahkan oleh Pengerusi
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- 4. PECAHAN MENGIKUT KATEGORI (PENDAPATAN & PERBELANJAAN) --}}
    <div class="row g-4 mb-4">
        {{-- Pendapatan --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-success">
                        <i class="fa-solid fa-arrow-down-left me-2"></i>A. Pecahan Pendapatan Mengikut Kategori
                    </h6>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                        RM {{ number_format($totalPendapatan, 2) }}
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-secondary small">
                                    <th class="ps-3 py-2">Kategori Pendapatan</th>
                                    <th class="text-end pe-3 py-2" style="width: 150px;">Jumlah (RM)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pendapatanByKategori as $p)
                                    <tr>
                                        <td class="ps-3 py-2">{{ $p->kategori }}</td>
                                        <td class="text-end pe-3 py-2 fw-semibold text-success text-nowrap">
                                            {{ number_format($p->total, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center py-4 text-muted small">Tiada rekod pendapatan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if($pendapatanByKategori->isNotEmpty())
                                <tfoot class="table-light">
                                    <tr class="fw-bold small">
                                        <td class="ps-3 py-2">Jumlah Pendapatan</td>
                                        <td class="text-end pe-3 py-2 text-success text-nowrap">
                                            RM {{ number_format($totalPendapatan, 2) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Perbelanjaan --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-danger">
                        <i class="fa-solid fa-arrow-up-right me-2"></i>B. Pecahan Perbelanjaan Mengikut Kategori
                    </h6>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">
                        RM {{ number_format($totalPerbelanjaan, 2) }}
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-secondary small">
                                    <th class="ps-3 py-2">Kategori Perbelanjaan</th>
                                    <th class="text-end pe-3 py-2" style="width: 150px;">Jumlah (RM)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($perbelanjaanByKategori as $b)
                                    <tr>
                                        <td class="ps-3 py-2">{{ $b->kategori }}</td>
                                        <td class="text-end pe-3 py-2 fw-semibold text-danger text-nowrap">
                                            {{ number_format($b->total, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center py-4 text-muted small">Tiada rekod perbelanjaan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if($perbelanjaanByKategori->isNotEmpty())
                                <tfoot class="table-light">
                                    <tr class="fw-bold small">
                                        <td class="ps-3 py-2">Jumlah Perbelanjaan</td>
                                        <td class="text-end pe-3 py-2 text-danger text-nowrap">
                                            RM {{ number_format($totalPerbelanjaan, 2) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. BUKTI PENYATA BANK & STATUS AUDIT JURUAUDIT --}}
    <div class="row g-4">
        {{-- Penyata Bank Rasmi --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-building-columns text-primary me-2"></i>Penyata Bank Rasmi
                    </h6>
                </div>
                <div class="card-body p-3">
                    @if($penyataBank)
                        <div class="p-3 bg-light rounded-3 border h-100 d-flex flex-column justify-content-between gap-3">
                            <div>
                                <div class="fw-bold text-dark">{{ $penyataBank->nama_bank }}</div>
                                <div class="small text-secondary font-monospace mb-2">No. Akaun: {{ $penyataBank->no_akaun }}</div>
                                <div class="small text-muted">
                                    Baki Akhir Penyata: <strong class="text-primary">RM {{ number_format($penyataBank->baki_penyata, 2) }}</strong>
                                </div>
                                <div class="small text-muted mt-1">
                                    Tarikh Penyata: <strong>{{ $penyataBank->tarikh_penyata ? $penyataBank->tarikh_penyata->format('d/m/Y') : '-' }}</strong>
                                </div>
                            </div>
                            <div>
                                <a href="{{ route('surau.kewangan.penyata_bank.download', $penyataBank->id) }}" target="_blank"
                                   class="btn btn-sm btn-outline-primary w-100 fw-semibold">
                                    <i class="fa-solid fa-file-lines me-1"></i> Buka Salinan Penyata Bank Rasmi
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning mb-0 small">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i>Penyata bank rasmi belum dimuat naik oleh Bendahari Surau.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Status Perakuan Juruaudit Dalaman --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-users-viewfinder text-primary me-2"></i>Status Perakuan Juruaudit Dalaman (Pemeriksa Kira-Kira)
                    </h6>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3 h-100">
                        <div class="col-sm-6">
                            <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="small text-muted fw-semibold">Pemeriksa Kira-Kira 1</div>
                                    <div class="fw-bold text-dark mt-0.5">{{ $namaPemeriksa1 }}</div>
                                </div>
                                <div class="mt-3">
                                    @if($pengesahanPemeriksa1 && $pengesahanPemeriksa1->status === 'DIPERAKUKAN')
                                        <span class="badge bg-success">
                                            <i class="fa-solid fa-check me-1"></i>Diperakukan ({{ $pengesahanPemeriksa1->tarikh_tindakan?->format('d/m/Y') }})
                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark">
                                            <i class="fa-solid fa-clock me-1"></i>Menunggu Pengauditan
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="small text-muted fw-semibold">Pemeriksa Kira-Kira 2</div>
                                    <div class="fw-bold text-dark mt-0.5">{{ $namaPemeriksa2 }}</div>
                                </div>
                                <div class="mt-3">
                                    @if($pengesahanPemeriksa2 && $pengesahanPemeriksa2->status === 'DIPERAKUKAN')
                                        <span class="badge bg-success">
                                            <i class="fa-solid fa-check me-1"></i>Diperakukan ({{ $pengesahanPemeriksa2->tarikh_tindakan?->format('d/m/Y') }})
                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark">
                                            <i class="fa-solid fa-clock me-1"></i>Menunggu Pengauditan
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- MODAL KUIRI PENYATA --}}
<div class="modal fade" id="modalKuiriPenyata" tabindex="-1" aria-labelledby="modalKuiriPenyataLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold" id="modalKuiriPenyataLabel">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Kuiri Penyata Kewangan Tahunan
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('pengerusi.penyata.kuiri', $mesyuarat->id) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">
                        Sila nyatakan catatan kuiri pembetulan untuk dimaklumkan kepada Bendahari Surau.
                    </p>
                    <textarea name="catatan" class="form-control" rows="4"
                              placeholder="Cth: Sila semak semula jumlah perbelanjaan saguhati ceramah kerana terdapat perbezaan dengan rekod minit mesyuarat..."
                              required></textarea>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger">Hantar Kuiri</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection