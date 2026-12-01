@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- HEADER --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <div class="mb-1 d-flex gap-3 small">
                <a href="{{ route('pemeriksa.dashboard') }}" class="text-decoration-none text-muted">
                    <i class="fa-solid fa-gauge-high me-1"></i> Dashboard
                </a>
                <span class="text-muted">&bull;</span>
                <a href="{{ route('pemeriksa.audit.index') }}" class="text-decoration-none text-muted">
                    <i class="fa-solid fa-list-check me-1"></i> Senarai Pengauditan
                </a>
            </div>
            <h4 class="fw-bold mb-1" style="color: #0f172a;">
                <i class="fa-solid fa-magnifying-glass-chart text-primary me-2"></i>Ruang Pengauditan Kewangan: {{ $surau->nama_surau }}
            </h4>
            <div class="text-muted small">
                Tahun Kewangan: <strong>{{ $tahun }}</strong> &bull; Peranan Anda: 
                <span class="badge bg-info text-dark">
                    {{ $slotSaya === 'PEMERIKSA_1' ? 'Pemeriksa Kira-Kira 1' : 'Pemeriksa Kira-Kira 2' }}
                </span>
                &bull; Status Perakuan Anda: 
                @if($rekodAuditSaya && $rekodAuditSaya->status === 'DIPERAKUKAN')
                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Telah Diperakukan Lulus</span>
                @elseif($rekodAuditSaya && $rekodAuditSaya->status === 'KUIRI')
                    <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                @else
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Tindakan Anda</span>
                @endif
            </div>
        </div>

        <div class="d-flex gap-2">
            @if($mesyuarat->laporan_kewangan_path)
                <a href="{{ route('surau.kewangan.penyata.pdf', $mesyuarat->id) }}" target="_blank" class="btn btn-outline-danger btn-sm shadow-sm">
                    <i class="fa-solid fa-file-pdf me-1"></i> Buka Penyata Rasmi (PDF)
                </a>
            @endif
        </div>
    </div>

    {{-- KOTAK PENYATA BANK --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left: 4px solid #2563eb !important;">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h6 class="fw-bold text-dark mb-1">
                        <i class="fa-solid fa-building-columns text-primary me-1"></i> Maklumat & Salinan Penyata Bank Rasmi
                    </h6>
                    @if($penyataBank)
                        <div class="small text-muted">
                            Bank: <strong>{{ $penyataBank->nama_bank }}</strong> &bull;
                            No. Akaun: <strong>{{ $penyataBank->no_akaun }}</strong> &bull;
                            Baki Akhir Penyata: <strong class="text-primary fs-6">RM {{ number_format($penyataBank->baki_penyata, 2) }}</strong> &bull;
                            Tarikh Penyata: {{ $penyataBank->tarikh_penyata ? $penyataBank->tarikh_penyata->format('d/m/Y') : '-' }}
                        </div>
                    @else
                        <div class="small text-danger">Penyata bank rasmi belum dimuat naik.</div>
                    @endif
                </div>
                @if($penyataBank)
                    <div>
                        <a href="{{ route('surau.kewangan.penyata_bank.download', $penyataBank->id) }}" target="_blank" class="btn btn-sm btn-primary shadow-sm">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Lihat Dokumen Penyata Bank
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- PERAKUAN AUDIT ACTIONS BAR --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-light">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-stamp text-success me-1"></i> Perakuan Audit Bebas
                    </h6>
                    <small class="text-muted">
                        Sebagai Pemeriksa Kira-Kira, perakuan anda mengesahkan bahawa segala buku akaun, resit, dan penyata bank telah disemak dan didapati teratur.
                    </small>
                </div>
                <div class="d-flex gap-2">
                    @if(!$rekodAuditSaya || $rekodAuditSaya->status !== 'DIPERAKUKAN')
                        <button type="button" class="btn btn-outline-danger btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKuiriAudit">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> Kuiri Audit
                        </button>
                        <button type="button" class="btn btn-success btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#modalPerakuAudit">
                            <i class="fa-solid fa-certificate me-1"></i> Peraku Penyata (Lulus Audit)
                        </button>
                    @else
                        <span class="badge bg-success p-2">
                            <i class="fa-solid fa-circle-check me-1"></i> Anda telah memperakukan penyata ini pada {{ $rekodAuditSaya->tarikh_tindakan?->format('d/m/Y H:i') }}
                        </span>
                    @endif
                </div>
            </div>
            @if($rekodAuditSaya && $rekodAuditSaya->catatan)
                <div class="mt-2 pt-2 border-top small">
                    <strong>Catatan Anda:</strong> <em>"{{ $rekodAuditSaya->catatan }}"</em>
                </div>
            @endif
        </div>
    </div>

    {{-- RINGKASAN PENDAPATAN & PERBELANJAAN --}}
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold mb-0 text-success">
                        <i class="fa-solid fa-arrow-down-left me-1"></i> Pendapatan (RM {{ number_format($totalPendapatan, 2) }})
                    </h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr class="small text-secondary">
                                <th class="ps-3">Kategori</th>
                                <th class="text-end pe-3">Jumlah (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendapatanByKategori as $p)
                                <tr>
                                    <td class="ps-3">{{ $p->kategori }}</td>
                                    <td class="text-end pe-3 fw-semibold text-success">{{ number_format($p->total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold mb-0 text-danger">
                        <i class="fa-solid fa-arrow-up-right me-1"></i> Perbelanjaan (RM {{ number_format($totalPerbelanjaan, 2) }})
                    </h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr class="small text-secondary">
                                <th class="ps-3">Kategori</th>
                                <th class="text-end pe-3">Jumlah (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($perbelanjaanByKategori as $b)
                                <tr>
                                    <td class="ps-3">{{ $b->kategori }}</td>
                                    <td class="text-end pe-3 fw-semibold text-danger">{{ number_format($b->total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- SENARAI TERPERINCI TRANSAKSI & RESIT --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-receipt text-primary me-2"></i>Semakan Perincian Transaksi & Resit Sokongan (Tahun {{ $tahun }})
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
                            <th>No. Resit / Baucar</th>
                            <th class="text-end pe-3" style="width: 150px;">Jumlah (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($senaraiTransaksi as $t)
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
                                                <i class="fa-solid fa-paperclip me-1"></i>Lihat Lampiran Resit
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
                                    Tiada transaksi direkodkan bagi tahun ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- MODAL PERAKU AUDIT --}}
<div class="modal fade" id="modalPerakuAudit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-certificate me-1"></i> Perakuan Audit Digital</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pemeriksa.audit.peraku', $mesyuarat->id) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="alert alert-success bg-success bg-opacity-10 border-success-subtle mb-3 small">
                        <strong>PERAKUAN:</strong> Saya selaku <strong>{{ $slotSaya === 'PEMERIKSA_1' ? 'Pemeriksa Kira-Kira 1' : 'Pemeriksa Kira-Kira 2' }}</strong> dengan ini memperakukan bahawa saya telah meneliti dan memeriksa buku akaun, baucar, resit, serta memadankannya dengan Penyata Bank bagi <strong>{{ $surau->nama_surau }}</strong> bagi tahun berakhir {{ $tahun }}. Saya mendapati penyata ini adalah betul dan teratur.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Ulasan / Catatan Juruaudit (Pilihan)</label>
                        <textarea name="catatan" class="form-control" rows="3" placeholder="Cth: Rekod kewangan telah disemak dan didapati selaras dengan penyata bank..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success">Sahkan & Beri Perakuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL KUIRI AUDIT --}}
<div class="modal fade" id="modalKuiriAudit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-circle-exclamation me-1"></i> Kuiri Pengauditan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pemeriksa.audit.kuiri', $mesyuarat->id) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">
                        Sila nyatakan penemuan ketidaksesuaian atau dokumen yang perlu dibetulkan oleh pihak pengurusan surau:
                    </p>
                    <textarea name="catatan" class="form-control" rows="4" placeholder="Cth: Terdapat perbezaan baki antara buku tunai dan penyata bank pada bulan Ogos..." required></textarea>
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
