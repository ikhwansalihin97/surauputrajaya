@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- ── HERO HEADER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-clipboard-check me-1"></i> PENGAUDITAN KEWANGAN SURAU
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-scale-balanced me-1"></i> PEMERIKSA KIRA-KIRA
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
            </div>
            <div class="text-white-50 mt-1" style="font-size: 0.78rem;">
                Pemeriksaan bebas berekod oleh Pemeriksa Kira-Kira 1 &amp; 2 bagi penyediaan Laporan Tahunan AGM.
            </div>
        </div>
    </div>

    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="{{ route('pemeriksa.dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
            <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list me-2 text-primary"></i>Senarai Penyata Kewangan Tahunan Untuk Diaudit</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Tahun Kewangan</th>
                        <th class="text-end">Jumlah Pendapatan (RM)</th>
                        <th class="text-end">Jumlah Perbelanjaan (RM)</th>
                        <th class="text-end">Lebihan / Kurangan (RM)</th>
                        <th class="text-center">Status Pengerusi</th>
                        <th class="text-center">Pemeriksa 1</th>
                        <th class="text-center">Pemeriksa 2</th>
                        <th class="text-center">Status Keseluruhan</th>
                        <th class="text-center" style="width: 120px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($senaraiPenyata as $p)
                        <tr>
                            <td class="ps-3 fw-bold text-dark">
                                Tahun {{ $p->tahun }}
                            </td>
                            <td class="text-end text-success fw-bold">+ {{ number_format($p->total_pendapatan, 2) }}</td>
                            <td class="text-end text-danger fw-bold">- {{ number_format($p->total_perbelanjaan, 2) }}</td>
                            <td class="text-end fw-bold text-primary">{{ number_format($p->lebihan_kurangan, 2) }}</td>
                            <td class="text-center">
                                @if($p->status_pengerusi === 'DISAHKAN')
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Disahkan</span>
                                @elseif($p->status_pengerusi === 'MENUNGGU')
                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                @elseif($p->status_pengerusi === 'KUIRI')
                                    <span class="badge bg-danger">Kuiri</span>
                                @else
                                    <span class="badge bg-light text-muted border">Draf</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($p->status_pemeriksa_1 === 'DIPERAKUKAN')
                                    <span class="badge bg-success" title="{{ $p->pemeriksa_1_diperaku_at?->format('d/m/Y H:i') }}">✓ Diperakukan</span>
                                @elseif($p->status_pemeriksa_1 === 'KUIRI')
                                    <span class="badge bg-danger">Kuiri</span>
                                @else
                                    <span class="badge bg-light text-muted border">Menunggu</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($p->status_pemeriksa_2 === 'DIPERAKUKAN')
                                    <span class="badge bg-success" title="{{ $p->pemeriksa_2_diperaku_at?->format('d/m/Y H:i') }}">✓ Diperakukan</span>
                                @elseif($p->status_pemeriksa_2 === 'KUIRI')
                                    <span class="badge bg-danger">Kuiri</span>
                                @else
                                    <span class="badge bg-light text-muted border">Menunggu</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($p->status_keseluruhan === 'LENGKAP_AUDIT')
                                    <span class="badge bg-success py-1.5 px-2.5"><i class="fa-solid fa-circle-check me-1"></i>Lengkap Diaudit</span>
                                @elseif($p->status_keseluruhan === 'MENUNGGU_AUDIT')
                                    <span class="badge bg-primary py-1.5 px-2.5"><i class="fa-solid fa-hourglass-half me-1"></i>Sedia Diaudit</span>
                                @else
                                    <span class="badge bg-secondary py-1.5 px-2.5">{{ $p->status_keseluruhan }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('pemeriksa.audit_v2.show', $p->tahun) }}" class="btn btn-sm btn-primary">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Semak &amp; Audit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                                Tiada rekod Penyata Kewangan Tahunan V2 yang dikemukakan untuk audit setakat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- SWEETALERT2 CDN & FLASH NOTIFICATIONS --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
@if(session('warning'))
<script>
    Swal.fire({
        icon: 'warning',
        title: 'Perhatian!',
        text: {!! json_encode(session('warning')) !!},
        confirmButtonColor: '#f59e0b'
    });
</script>
@endif
@endsection
