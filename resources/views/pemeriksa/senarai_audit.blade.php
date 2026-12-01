@extends('layouts.app')

@section('content')
<div class="container py-4">

    @include('surau._pemilih')

    {{-- HERO HEADER --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-clipboard-check fa-xl"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-white bg-opacity-25 text-white" style="font-size:0.72rem; letter-spacing:0.04em;">
                            <i class="fa-solid fa-magnifying-glass-chart me-1"></i> MODUL PENGAUDITAN BEBAS
                        </span>
                        <span class="badge bg-white text-dark fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-user-check me-1 text-primary"></i>
                            {{ $slotSaya === 'PEMERIKSA_1' ? 'Pemeriksa Kira-Kira 1' : 'Pemeriksa Kira-Kira 2' }}
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1 text-white">Pengauditan Penyata Kewangan AGM</h4>
                    <div class="small text-white-50">
                        {{ $surau->nama_surau }} &bull; Sesi Semasa: <strong class="text-white">{{ $sesi ? 'Sesi ' . $sesi->label : 'Tiada Sesi' }}</strong>
                    </div>
                </div>
            </div>
            <a href="{{ route('pemeriksa.dashboard') }}" class="btn btn-light btn-sm fw-bold shadow-sm">
                <i class="fa-solid fa-gauge-high me-1"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- PANDUAN RINGKAS TADBIR URUS PENGAUDITAN --}}
    <div class="alert alert-info border-0 shadow-sm mb-4 d-flex align-items-start gap-3">
        <i class="fa-solid fa-circle-info fa-lg mt-1 text-primary"></i>
        <div class="small">
            <strong>Tanggungjawab Pemeriksa Kira-Kira:</strong>
            Penyata Kewangan Tahunan yang disediakan oleh Bendahari hanya boleh diaudit selepas disahkan oleh <strong>Pengerusi Surau</strong>.
            Bagi memenuhi peruntukan peraturan kewangan JAWI, perakuan sah daripada <strong>kedua-dua Pemeriksa Kira-Kira (Korum 2/2)</strong> diperlukan sebelum penyata boleh dibentangkan dalam Mesyuarat Agung Tahunan Bil. 2 dan disahkan oleh JAWI.
        </div>
    </div>

    {{-- SENARAI TUGASAN PENGAUDITAN --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-list-check text-primary me-2"></i>Senarai Penyata Kewangan Tahunan AGM (Bil. 2)
                </h6>
                <small class="text-muted">Penyata kewangan bagi setiap sesi dua tahun surau.</small>
            </div>
        </div>

        <div class="card-body p-3 pt-0">
            @forelse($senaraiMesyuaratAudit as $item)
                @php
                    $m = $item['mesyuarat'];
                    $s = $item['sesi'];
                    $pengerusiDisahkan = $item['pengesahan_pengerusi'] && $item['pengesahan_pengerusi']->status === 'DISAHKAN';
                    $perakuanSaya = $item['perakuan_saya'];
                @endphp
                <div class="border rounded-3 p-3 mb-3 bg-white shadow-sm" style="border-left: 4px solid {{ $item['korum_lengkap'] ? '#16a34a' : ($pengerusiDisahkan ? '#0284c7' : '#94a3b8') }} !important;">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 border-bottom mb-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <span class="badge bg-primary">Sesi {{ $s->label }}</span>
                                <span class="badge bg-info text-white">Mesyuarat Bil. 2 (Tahun {{ $m->tahun }})</span>
                                @if($item['is_semasa'])
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">SESI SEMASA</span>
                                @endif
                            </div>
                            <h5 class="fw-bold text-dark mb-0">Penyata Pendapatan &amp; Perbelanjaan Tahun {{ $m->tahun }}</h5>
                        </div>

                        <div class="d-flex gap-2">
                            @if($pengerusiDisahkan)
                                <a href="{{ route('pemeriksa.audit.show', $m->id) }}" class="btn btn-primary btn-sm fw-bold shadow-sm">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Buka Ruang Audit
                                </a>
                            @else
                                <button type="button" class="btn btn-light btn-sm text-muted border" disabled title="Penyata belum disahkan oleh Pengerusi">
                                    <i class="fa-solid fa-lock me-1"></i> Menunggu Pengerusi
                                </button>
                            @endif

                            @if($m->laporan_kewangan_path)
                                <a href="{{ route('surau.kewangan.penyata.pdf', $m->id) }}" target="_blank" class="btn btn-outline-danger btn-sm shadow-sm fw-semibold">
                                    <i class="fa-solid fa-file-pdf me-1"></i> PDF
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- STATUS TRACKER 4 KOTAK --}}
                    <div class="row g-2 p-2 bg-light rounded-3 mb-3">
                        <div class="col-md-3">
                            <div class="small fw-semibold text-muted">1. Salinan Penyata Bank Rasmi</div>
                            <div class="mt-1">
                                @if($item['penyata_bank_count'] > 0)
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>{{ $item['penyata_bank_count'] }} Fail Bank</span>
                                @else
                                    <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i>Belum Dimuat Naik</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="small fw-semibold text-muted">2. Pengesahan Pengerusi Surau</div>
                            <div class="mt-1">
                                @if($pengerusiDisahkan)
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Telah Disahkan</span>
                                @elseif($item['pengesahan_pengerusi'] && $item['pengesahan_pengerusi']->status === 'MENUNGGU')
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Pengerusi</span>
                                @elseif($item['pengesahan_pengerusi'] && $item['pengesahan_pengerusi']->status === 'KUIRI')
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                                @else
                                    <span class="badge bg-secondary">Belum Dihantar</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="small fw-semibold text-muted">3. Pemeriksa Kira-Kira 1</div>
                            <div class="mt-1">
                                @if($item['pemeriksa_1'] && $item['pemeriksa_1']->status === 'DIPERAKUKAN')
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                                @elseif($item['pemeriksa_1'] && $item['pemeriksa_1']->status === 'KUIRI')
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Tindakan</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="small fw-semibold text-muted">4. Pemeriksa Kira-Kira 2</div>
                            <div class="mt-1">
                                @if($item['pemeriksa_2'] && $item['pemeriksa_2']->status === 'DIPERAKUKAN')
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Diperakukan Lulus</span>
                                @elseif($item['pemeriksa_2'] && $item['pemeriksa_2']->status === 'KUIRI')
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Ada Kuiri</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Menunggu Tindakan</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- STATUS PERAKUAN ANDA --}}
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 small">
                        <div>
                            Status Tindakan Anda: 
                            @if($perakuanSaya && $perakuanSaya->status === 'DIPERAKUKAN')
                                <strong class="text-success"><i class="fa-solid fa-check-circle me-1"></i>Anda telah memperakukan penyata ini.</strong>
                            @elseif($perakuanSaya && $perakuanSaya->status === 'KUIRI')
                                <strong class="text-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Anda telah mengemukakan kuiri: "{{ $perakuanSaya->catatan }}"</strong>
                            @else
                                <strong class="text-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Belum diperakukan oleh anda. Sila klik 'Buka Ruang Audit' untuk menyemak.</strong>
                            @endif
                        </div>

                        <div>
                            Korum Audit: 
                            @if($item['korum_lengkap'])
                                <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>2/2 Lengkap (Sedia ke AGM &amp; JAWI)</span>
                            @else
                                <span class="badge bg-secondary">
                                    {{ ($item['pemeriksa_1']?->status === 'DIPERAKUKAN' ? 1 : 0) + ($item['pemeriksa_2']?->status === 'DIPERAKUKAN' ? 1 : 0) }}/2 Diperakukan
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-calendar-xmark fa-3x mb-3 text-secondary opacity-50"></i>
                    <h6 class="fw-bold text-dark">Tiada Penyata Kewangan AGM Bil. 2 Direkodkan</h6>
                    <p class="small text-muted mb-0">Mesyuarat AGM Bil. 2 (tahun kedua sesi) belum direkodkan oleh pihak pengurusan surau.</p>
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
