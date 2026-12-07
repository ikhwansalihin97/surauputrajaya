@extends('layouts.app')

@section('content')

@if(isset($surau) && $surau && (!$application || $application->status === 'APPROVED'))
    {{-- ── Surau Berdaftar (Didaftar JAWI atau Permohonan Diluluskan) ── --}}
    @php
        $surau->load('committees');
        $wajibProfil = ['alamat_surau', 'alamat_surat', 'kawasan_surau', 'taraf_tapak', 'jenis_bangunan', 'tingkat_bangunan', 'tahun_didirikan'];
        $maklumatLengkap = collect($wajibProfil)->every(fn ($f) => filled($surau->{$f}));
        $akaunBankLengkap = filled($surau->nama_bank) && filled($surau->no_akaun_bank);
        $ajkLengkap = $surau->committees->isNotEmpty();
        $sesiSemasa = $sesiSemasa ?? $surau->sesiSemasa();
        $tahunKew = $tahunKewanganV2 ?? (int) date('Y');
        $bilAktifKew = $jumlahBulanAktifV2 ?? 12;
        $bilSahKew = $jumlahBulanDisahkanV2 ?? 0;
        $bilVariansKew = $bulanBankVariansV2 ?? 0;
        $auditLengkapKew = $sudahLengkapAuditV2 ?? ($penyataTahunanV2?->sudahLengkapDiaudit() ?? false);
        $statusKew = $penyataTahunanV2?->status_keseluruhan ?? 'DRAF';
    @endphp

    @include('surau._pemilih')

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge bg-white bg-opacity-25 px-2.5 py-1 text-white fw-semibold" style="font-size:0.72rem; letter-spacing:0.04em;">
                        <i class="fa-solid fa-kaaba me-1"></i> DASHBOARD SETIAUSAHA / PENTADBIR SURAU
                    </span>
                    <span class="badge bg-white text-success px-2.5 py-1 fw-bold" style="font-size:0.72rem;">
                        <i class="fa-solid fa-circle-check me-1"></i> SURAU BERDAFTAR
                    </span>
                    @if(isset($tindakanPenting) && $tindakanPenting->isNotEmpty())
                        <span class="badge bg-danger text-white px-2.5 py-1 fw-bold animate-pulse" style="font-size:0.72rem;">
                            <i class="fa-solid fa-bell me-1"></i> {{ $tindakanPenting->count() }} TINDAKAN PERLU DISELESAIKAN
                        </span>
                    @else
                        <span class="badge bg-white bg-opacity-25 text-white px-2.5 py-1 fw-semibold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-check-double me-1"></i> TIADA TINDAKAN TERTUNGGAK
                        </span>
                    @endif
                </div>
                <h4 class="fw-bold text-white mb-1">{{ $surau->nama_surau }}</h4>
                <div class="text-white-50 small mt-1">
                    No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                    &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                    &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('surau.agm.index') }}" class="btn btn-light btn-sm fw-bold shadow-sm">
                    <i class="fa-solid fa-people-roof text-primary me-1"></i> Mesyuarat AGM
                </a>
                <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahunKew) }}" class="btn btn-light btn-sm fw-bold shadow-sm">
                    <i class="fa-solid fa-file-invoice-dollar text-success me-1"></i> Penyata Kewangan {{ $tahunKew }}
                </a>
            </div>
        </div>
    </div>

    {{-- ── KAD KPI RINGKAS PENTADBIRAN & KESEDIAAN KEWANGAN ── --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid {{ $sesiSemasa ? '#16a34a' : '#f59e0b' }} !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Sesi &amp; Jawatankuasa</span>
                        <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 text-dark">
                        {{ $sesiSemasa ? 'Sesi ' . $sesiSemasa->label : 'Tiada Sesi' }}
                    </h5>
                    <small class="text-muted">{{ $surau->committees->count() }} orang AJK direkodkan</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Status Mesyuarat AGM</span>
                        <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-people-roof"></i>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-1 mt-1" style="font-size: 0.78rem;">
                        <div>
                            <strong>Bil. 1:</strong>
                            @if($mesyuaratBil1 ?? null)
                                <span class="badge {{ $mesyuaratBil1->status_pengesahan === 'DISAHKAN' ? 'bg-success' : ($mesyuaratBil1->status_pengesahan === 'MENUNGGU' ? 'bg-warning text-dark' : ($mesyuaratBil1->status_pengesahan === 'PERLU_PEMBETULAN' ? 'bg-danger' : 'bg-secondary')) }}">
                                    {{ $mesyuaratBil1->status_pengesahan ? str_replace('_', ' ', $mesyuaratBil1->status_pengesahan) : 'DRAF' }}
                                </span>
                            @else
                                <span class="text-muted">Belum Direkod</span>
                            @endif
                        </div>
                        <div>
                            <strong>Bil. 2:</strong>
                            @if($mesyuaratBil2 ?? null)
                                <span class="badge {{ $mesyuaratBil2->status_pengesahan === 'DISAHKAN' ? 'bg-success' : ($mesyuaratBil2->status_pengesahan === 'MENUNGGU' ? 'bg-warning text-dark' : ($mesyuaratBil2->status_pengesahan === 'PERLU_PEMBETULAN' ? 'bg-danger' : 'bg-secondary')) }}">
                                    {{ $mesyuaratBil2->status_pengesahan ? str_replace('_', ' ', $mesyuaratBil2->status_pengesahan) : 'DRAF' }}
                                </span>
                            @else
                                <span class="text-muted">Belum Direkod</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid {{ $auditLengkapKew ? '#16a34a' : '#0284c7' }} !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Audit Penyata ({{ $tahunKew }})</span>
                        <div class="rounded-circle p-2 {{ $auditLengkapKew ? 'bg-success bg-opacity-10 text-success' : 'bg-info bg-opacity-10 text-info' }}">
                            <i class="fa-solid fa-file-signature"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 {{ $auditLengkapKew ? 'text-success' : 'text-primary' }}">
                        @if($auditLengkapKew)
                            Lengkap Diaudit
                        @elseif($statusKew === 'MENUNGGU_AUDIT')
                            Menunggu Audit
                        @elseif($statusKew === 'MENUNGGU_PENGERUSI')
                            Menunggu Pengerusi
                        @elseif($statusKew === 'KUIRI')
                            Ada Kuiri
                        @else
                            Dalam Penyediaan
                        @endif
                    </h5>
                    <small class="text-muted">{{ $bilSahKew }}/{{ $bilAktifKew }} bln disahkan Pengerusi</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid {{ $bilVariansKew > 0 ? '#dc2626' : '#0f766e' }} !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Baki Kewangan ({{ $tahunKew }})</span>
                        <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-0 text-dark">
                        RM {{ number_format($bakiSemasaV2 ?? 0, 2) }}
                    </h5>
                    <div class="small text-muted" style="font-size: 0.75rem;">
                        Tunai: <strong>RM {{ number_format($bakiTunaiV2 ?? 0, 2) }}</strong> &bull;
                        Bank: <strong>RM {{ number_format($bakiBankV2 ?? 0, 2) }}</strong>
                    </div>
                    <small class="{{ $bilVariansKew > 0 ? 'text-danger fw-semibold' : 'text-success' }}" style="font-size: 0.72rem;">
                        {{ $bilVariansKew > 0 ? "{$bilVariansKew} bln ada varians bank" : 'Rekod bank seimbang' }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- ── SEKSYEN TINDAKAN-TINDAKAN PENTING ── --}}
    @if(isset($tindakanPenting) && $tindakanPenting->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-top: 4px solid #dc2626 !important;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 2px solid #fee2e2;">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fa-solid fa-bell-concierge"></i>
                    </span>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Tindakan Penting Yang Perlu Diselesaikan</h6>
                        <small class="text-muted">Sila selesaikan senarai tindakan berikut untuk melancarkan urusan tatakelola dan semakan JAWI.</small>
                    </div>
                </div>
                <span class="badge bg-danger rounded-pill px-2.5 py-1 fw-bold">
                    {{ $tindakanPenting->count() }} Perkara
                </span>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    @foreach($tindakanPenting as $tindakan)
                        @php
                            $borderCol = match($tindakan['tahap']) {
                                'danger' => '#ef4444',
                                'warning' => '#f59e0b',
                                'primary' => '#3b82f6',
                                default => '#6b7280',
                            };
                            $bgCol = match($tindakan['tahap']) {
                                'danger' => '#fef2f2',
                                'warning' => '#fffbeb',
                                'primary' => '#eff6ff',
                                default => '#f9fafb',
                            };
                            $badgeClass = match($tindakan['tahap']) {
                                'danger' => 'bg-danger text-white',
                                'warning' => 'bg-warning text-dark',
                                'primary' => 'bg-primary text-white',
                                default => 'bg-secondary text-white',
                            };
                        @endphp
                        <div class="col-12">
                            <div class="p-3 rounded-3 border d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3"
                                 style="background-color: {{ $bgCol }}; border-left: 5px solid {{ $borderCol }} !important;">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0 mt-1 mt-md-0"
                                         style="width: 40px; height: 40px; background-color: {{ $borderCol }}20; color: {{ $borderCol }};">
                                        <i class="fa-solid {{ $tindakan['ikon'] }} fa-lg"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                            <span class="badge {{ $badgeClass }}" style="font-size: 10.5px;">
                                                {{ $tindakan['kategori'] }}
                                            </span>
                                            <span class="fw-bold text-dark" style="font-size: 0.95rem;">
                                                {{ $tindakan['tajuk'] }}
                                            </span>
                                        </div>
                                        <div class="text-secondary small" style="line-height: 1.5;">
                                            {{ $tindakan['penerangan'] }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-md-end flex-shrink-0">
                                    <a href="{{ $tindakan['pautan'] }}" class="btn btn-sm btn-{{ $tindakan['tahap'] }} fw-bold px-3 py-2 shadow-sm rounded-pill text-nowrap">
                                        {{ $tindakan['label_butang'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left: 4px solid #16a34a !important;">
            <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                        <i class="fa-solid fa-circle-check fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-success mb-0">Semua Tindakan Utama Selesai</h6>
                        <small class="text-muted">Tiada tindakan tertunggak pada masa ini. Profil lengkap dan urusan mesyuarat berjalan lancar.</small>
                    </div>
                </div>
                <div class="small text-muted font-monospace">
                    Status: <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">KEMASKINI</span>
                </div>
            </div>
        </div>
    @endif

    {{-- ── SEKSYEN STATUS TINDAKAN OLEH PENTADBIR JAWI ── --}}
    @if(isset($tindakanJawi) && $tindakanJawi->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-top: 4px solid #1e40af !important;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 2px solid #eff6ff;">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fa-solid fa-stamp"></i>
                    </span>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Status Tindakan Oleh Pentadbir JAWI</h6>
                        <small class="text-muted">Perkara yang sedang disemak, disahkan atau tindakan rasmi yang dikeluarkan oleh pihak JAWI.</small>
                    </div>
                </div>
                <span class="badge bg-primary rounded-pill px-2.5 py-1 fw-bold">
                    {{ $tindakanJawi->count() }} Perkara
                </span>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    @foreach($tindakanJawi as $itemJawi)
                        <div class="col-12">
                            <div class="p-3 rounded-3 border d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 bg-white"
                                 style="border-left: 5px solid {{ $itemJawi['tahap'] === 'success' ? '#16a34a' : ($itemJawi['tahap'] === 'warning' ? '#f59e0b' : '#3b82f6') }} !important;">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0 mt-1 mt-md-0"
                                         style="width: 40px; height: 40px; background-color: {{ $itemJawi['tahap'] === 'success' ? '#dcfce7' : ($itemJawi['tahap'] === 'warning' ? '#fef3c7' : '#eff6ff') }}; color: {{ $itemJawi['tahap'] === 'success' ? '#16a34a' : ($itemJawi['tahap'] === 'warning' ? '#d97706' : '#1e40af') }};">
                                        <i class="fa-solid {{ $itemJawi['ikon'] }} fa-lg"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                            <span class="badge {{ $itemJawi['badge_class'] ?? 'bg-secondary' }}" style="font-size: 10.5px;">
                                                {{ $itemJawi['status_badge'] ?? $itemJawi['kategori'] }}
                                            </span>
                                            <span class="fw-bold text-dark" style="font-size: 0.95rem;">
                                                {{ $itemJawi['tajuk'] }}
                                            </span>
                                        </div>
                                        <div class="text-secondary small" style="line-height: 1.5;">
                                            {{ $itemJawi['penerangan'] }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-md-end flex-shrink-0">
                                    <a href="{{ $itemJawi['pautan'] }}" class="btn btn-sm btn-outline-primary fw-bold px-3 py-2 shadow-sm rounded-pill text-nowrap">
                                        {{ $itemJawi['label_butang'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ── KAD STATUS PENYATA KEWANGAN & KESEDIAAN AGM BIL. 2 ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left: 4px solid {{ $auditLengkapKew ? '#16a34a' : '#2563eb' }} !important;">
        <div class="card-header bg-white py-3 border-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-circle {{ $auditLengkapKew ? 'bg-success bg-opacity-10 text-success' : 'bg-primary bg-opacity-10 text-primary' }} d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </span>
                <div>
                    <h6 class="fw-bold text-dark mb-0">Status Penyata Kewangan {{ $tahunKew }} &amp; Kesediaan AGM Bil. 2</h6>
                    <small class="text-muted">Penyata kewangan tahunan wajib disahkan Pengerusi dan diperakukan kedua-dua Pemeriksa Kira-Kira sebelum dibentangkan di AGM Bil. 2.</small>
                </div>
            </div>
            <span class="badge {{ $auditLengkapKew ? 'bg-success' : ($statusKew === 'MENUNGGU_AUDIT' ? 'bg-info text-dark' : ($statusKew === 'MENUNGGU_PENGERUSI' ? 'bg-warning text-dark' : ($statusKew === 'KUIRI' ? 'bg-danger' : 'bg-secondary'))) }} px-2.5 py-1.5">
                {{ str_replace('_', ' ', $statusKew) }}
            </span>
        </div>
        <div class="card-body p-3 pt-0">
            @php
                $stPengerusi = $penyataTahunanV2?->status_pengerusi ?? 'DRAF';
                $stP1 = $penyataTahunanV2?->status_pemeriksa_1 ?? 'DRAF';
                $stP2 = $penyataTahunanV2?->status_pemeriksa_2 ?? 'DRAF';
                $pengerusiOk = $stPengerusi === 'DISAHKAN';
                $p1Ok = in_array($stP1, ['DIPERAKUKAN', 'DISAHKAN'], true);
                $p2Ok = in_array($stP2, ['DIPERAKUKAN', 'DISAHKAN'], true);
            @endphp
            <div class="row g-2 p-3 bg-light rounded-3 mb-3 small">
                <div class="col-md-3">
                    <div class="text-muted fw-semibold">1. Penutupan Bulanan</div>
                    <div class="mt-1">
                        <span class="badge {{ $bilSahKew >= $bilAktifKew ? 'bg-success' : 'bg-primary' }}">
                            {{ $bilSahKew }}/{{ $bilAktifKew }} Bulan Disahkan
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted fw-semibold">2. Pengesahan Pengerusi</div>
                    <div class="mt-1">
                        <span class="badge {{ $pengerusiOk ? 'bg-success' : ($stPengerusi === 'MENUNGGU' ? 'bg-warning text-dark' : ($stPengerusi === 'KUIRI' ? 'bg-danger' : 'bg-secondary')) }}">
                            {{ $pengerusiOk ? 'Disahkan' : ($stPengerusi === 'MENUNGGU' ? 'Menunggu' : ($stPengerusi === 'KUIRI' ? 'Kuiri' : 'Belum Dihantar')) }}
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted fw-semibold">3. Perakuan Pemeriksa 1 &amp; 2</div>
                    <div class="mt-1 d-flex flex-wrap gap-1">
                        <span class="badge {{ $p1Ok ? 'bg-success' : ($stP1 === 'KUIRI' ? 'bg-danger' : 'bg-secondary') }}">
                            P1: {{ $p1Ok ? 'Lulus' : ($stP1 === 'KUIRI' ? 'Kuiri' : 'Belum') }}
                        </span>
                        <span class="badge {{ $p2Ok ? 'bg-success' : ($stP2 === 'KUIRI' ? 'bg-danger' : 'bg-secondary') }}">
                            P2: {{ $p2Ok ? 'Lulus' : ($stP2 === 'KUIRI' ? 'Kuiri' : 'Belum') }}
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted fw-semibold">4. Pembentangan AGM Bil. 2</div>
                    <div class="mt-1">
                        @if($auditLengkapKew)
                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Sedia Dibentangkan</span>
                        @else
                            <span class="badge bg-secondary"><i class="fa-solid fa-lock me-1"></i>Menunggu Audit</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="small">
                    @if($auditLengkapKew)
                        <span class="text-success fw-semibold">
                            <i class="fa-solid fa-circle-check me-1"></i>Penyata kewangan {{ $tahunKew }} telah lengkap diaudit dan sedia untuk dibentangkan dalam Mesyuarat AGM Bil. 2.
                        </span>
                    @elseif($pengerusiOk)
                        <span class="text-primary fw-semibold">
                            <i class="fa-solid fa-hourglass-half me-1"></i>Menunggu perakuan Pemeriksa Kira-Kira ({{ ($p1Ok ? 1 : 0) + ($p2Ok ? 1 : 0) }}/2 selesai) sebelum boleh dibentangkan &amp; dicetak rasmi.
                        </span>
                    @elseif($stPengerusi === 'MENUNGGU')
                        <span class="text-warning-emphasis fw-semibold">
                            <i class="fa-solid fa-clock me-1"></i>Menunggu pengesahan Penyata Tahunan oleh Pengerusi Surau sebelum semakan Pemeriksa Kira-Kira.
                        </span>
                    @else
                        <span class="text-muted">
                            <i class="fa-solid fa-circle-info me-1"></i>Bendahari sedang melengkapkan penutupan bulanan sebelum penyata tahunan dihantar untuk pengesahan &amp; audit.
                        </span>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    <a href="{{ route('surau.kewangan_v2.tahunan.show', $tahunKew) }}" class="btn btn-sm btn-outline-primary fw-semibold">
                        <i class="fa-solid fa-eye me-1"></i> Semak Penyata {{ $tahunKew }}
                    </a>
                    @if($auditLengkapKew)
                        <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunKew]) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                            <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF Diaudit
                        </a>
                        @if($mesyuaratBil2 ?? null)
                            <a href="{{ route('surau.agm.keputusan.index', $mesyuaratBil2) }}" class="btn btn-sm btn-success fw-bold">
                                <i class="fa-solid fa-people-roof me-1"></i> Urus AGM Bil. 2
                            </a>
                        @endif
                    @else
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold opacity-75" disabled
                                title="PDF Rasmi hanya dibuka selepas pengesahan Pengerusi serta perakuan Pemeriksa 1 &amp; 2 selesai">
                            <i class="fa-solid fa-lock me-1"></i> PDF Rasmi Terkunci
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── KAD MODUL UTAMA SURAU ── --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-4 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left:4px solid {{ $sesiSemasa ? '#16a34a' : '#d97706' }} !important;">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="fw-bold"><i class="fa-solid fa-people-roof me-2 text-primary"></i>Mesyuarat Agung Tahunan</div>
                            <span class="badge {{ $sesiSemasa ? 'bg-success' : 'bg-warning text-dark' }}">{{ $sesiSemasa ? 'SESI ' . $sesiSemasa->label : 'BELUM DIREKOD' }}</span>
                        </div>
                        <p class="small text-muted mb-3">Rekod sesi AGM (cth. 2026/2028) beserta tarikh, masa dan lokasi Mesyuarat Bil. 1 dan Bil. 2.</p>
                        @if($sesiSemasa && isset($statistikSurau['agm_perlu_tindakan_count']) && $statistikSurau['agm_perlu_tindakan_count'] > 0)
                            <div class="mb-3">
                                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle small">
                                    <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $statistikSurau['agm_perlu_tindakan_count'] }} mesyuarat perlukan tindakan
                                </span>
                            </div>
                        @endif
                    </div>
                    <div>
                        <a href="{{ route('surau.agm.index') }}" class="btn btn-sm btn-primary fw-semibold">
                            <i class="fa-solid fa-calendar-days me-1"></i> {{ $sesiSemasa ? 'Urus' : 'Rekod' }} Mesyuarat AGM
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left:4px solid {{ $maklumatLengkap ? '#16a34a' : '#d97706' }} !important;">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="fw-bold"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Maklumat Surau</div>
                            <span class="badge {{ $maklumatLengkap ? 'bg-success' : 'bg-warning text-dark' }}">{{ $maklumatLengkap ? 'LENGKAP' : 'BELUM LENGKAP' }}</span>
                        </div>
                        <p class="small text-muted mb-2">Alamat, tapak &amp; bangunan, maklumat bank, sumber kewangan, penduduk dan aktiviti surau.</p>
                        <div class="small mb-3">
                            <span class="badge {{ $akaunBankLengkap ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">
                                <i class="fa-solid fa-building-columns me-1"></i>
                                {{ $akaunBankLengkap ? $surau->nama_bank : 'Akaun Bank Belum Diisi' }}
                            </span>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('surau.maklumat.edit') }}" class="btn btn-sm btn-primary fw-semibold">
                            <i class="fa-solid fa-pen-to-square me-1"></i> {{ $maklumatLengkap ? 'Kemaskini' : 'Lengkapkan' }} Maklumat Surau
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left:4px solid {{ $ajkLengkap ? '#16a34a' : '#d97706' }} !important;">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="fw-bold"><i class="fa-solid fa-users me-2 text-primary"></i>Maklumat Jawatankuasa</div>
                            <span class="badge {{ $ajkLengkap ? 'bg-success' : 'bg-warning text-dark' }}">{{ $ajkLengkap ? $surau->committees->count() . ' AJK' : 'BELUM DIISI' }}</span>
                        </div>
                        <p class="small text-muted mb-3">Senarai Ahli Jawatankuasa surau: Pengerusi, Timbalan Pengerusi, Setiausaha, Bendahari dan AJK (sehingga 8 orang).</p>
                    </div>
                    <div>
                        @if($sesiSemasa && ($mesyuaratBil1 ?? null))
                            <a href="{{ route('surau.agm.keputusan.index', $mesyuaratBil1) }}" class="btn btn-sm btn-outline-primary fw-semibold mb-2">
                                <i class="fa-solid fa-users-gear me-1"></i> Urus AJK (AGM Bil. 1)
                            </a>
                        @endif
                        <div class="p-2 rounded-2 bg-light border small text-muted">
                            <i class="fa-solid fa-lock me-1 text-secondary"></i>
                            @if($sesiSemasa)
                                Pelantikan &amp; pengemaskinian AJK diuruskan melalui <strong>Mesyuarat AGM Bil. 1</strong>.
                            @else
                                Rekod Sesi &amp; Mesyuarat AGM Bil. 1 terlebih dahulu untuk pelantikan AJK.
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@elseif(!$application)
    {{-- ── Tiada Permohonan ── --}}
    <div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
        <div class="card border-0 shadow-sm rounded-3 text-center p-5 hover-lift" style="max-width:540px;width:100%;border-top:4px solid #d97706 !important;">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mx-auto mb-4"
                 style="width:72px;height:72px;background-color:#fffbeb;border:1px solid #fef3c7;">
                <i class="fa-solid fa-kaaba fa-2x" style="color:#d97706;"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Pendaftaran Surau Belum Ditemui</h5>
            <p class="text-muted mb-4" style="font-size:0.875rem;line-height:1.6;">
                Akaun anda belum mempunyai sebarang rekod permohonan pendaftaran surau yang dipautkan.
                Sila semak status permohonan anda atau hantar permohonan baharu.
            </p>
            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                <a href="{{ route('permohonan.form') }}"
                   class="btn fw-bold px-4 py-2 hover-lift"
                   style="background-color:#1e40af;color:#fff;border:none;border-radius:8px;">
                    <i class="fa-solid fa-plus-circle me-2"></i>Borang Permohonan Surau Baharu
                </a>
                <a href="{{ route('portal') }}" class="btn btn-outline-secondary px-3 py-2 small fw-semibold">
                    Ke Portal Awam
                </a>
            </div>
        </div>
    </div>

@else
    @include('surau._pemilih')

    {{-- ── 1. Hero Welcome Banner Surau ── --}}
    @php
        $finalStatus = $application->status ?? 'PENDING';
        [$hdrBg, $hdrColor, $hdrIcon, $hdrLabel] = match($finalStatus) {
            'APPROVED' => ['#f0fdf4', '#16a34a', 'fa-circle-check', 'LULUS BERDAFTAR'],
            'REJECTED' => ['#fef2f2', '#dc2626', 'fa-circle-xmark', 'DITOLAK'],
            default    => ['#fffbeb', '#d97706', 'fa-clock', 'DALAM PROSES'],
        };
    @endphp

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="row align-items-center position-relative">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge bg-white bg-opacity-25 px-2.5 py-1 text-white fw-semibold" style="font-size:0.72rem; letter-spacing:0.04em;">
                        <i class="fa-solid fa-kaaba me-1"></i> DASHBOARD PENTADBIR SURAU
                    </span>
                    <span class="badge bg-white text-primary px-2.5 py-1 fw-bold" style="font-size:0.72rem;">
                        <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
                    </span>
                </div>
                <h4 class="fw-bold text-white mb-1">{{ $surau?->nama_surau ?? $application->nama_surau }}</h4>
                <div class="text-white-50 small mt-1">
                    No. Rujukan: <strong class="text-white font-monospace">{{ $application->reference_no }}</strong>
                    &nbsp;&bull;&nbsp;
                    Kariah: <strong class="text-white">{{ $surau?->masjid?->nama_masjid ?? $application->masjid?->nama_masjid ?? $application->kariah_masjid ?? '-' }}</strong>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <span class="badge fw-bold px-3 py-2 shadow-sm rounded-2"
                      style="background-color:{{ $hdrBg }};color:{{ $hdrColor }};border:1px solid {{ $hdrColor }}40;font-size:0.83rem;letter-spacing:0.05em;">
                    <i class="fa-solid {{ $hdrIcon }} me-1"></i> {{ $hdrLabel }}
                </span>
            </div>
        </div>
    </div>

    {{-- ── Kemaskini Maklumat Surau ── --}}
    @if(session('kemaskini_success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('kemaskini_success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('kemaskini_error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('kemaskini_error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Kad "Kemaskini AJK & Pentadbir Surau" dibuang: maklumat surau, AJK dan pentadbir dikemaskini melalui menu Kemaskini Maklumat Surau dan modul AGM --}}

    {{-- ── 2. Status Tracker (Horizontal Stepper) ── --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3" style="border-bottom:2px solid #eff6ff;">
            <div class="fw-bold" style="font-size:0.875rem;color:#0f172a;">
                <i class="fa-solid fa-bars-progress me-2" style="color:#1e40af;"></i>Status Peringkat Permohonan Pendaftaran Surau
            </div>
        </div>
        <div class="card-body px-4 py-4">
            @php
                $masjidConf = $application->masjidConfirmation ?? $application->confirmations->where('peringkat','MASJID')->first();
                $jawiConf   = $application->jawiConfirmation   ?? $application->confirmations->where('peringkat','JAWI')->first();
                $zonConf    = $application->zonConfirmation    ?? $application->confirmations->where('peringkat','ZON')->first();

                $isMasjidOk  = in_array($masjidConf?->status, ['APPROVED','DISAHKAN']);
                $isMasjidErr = in_array($masjidConf?->status, ['REJECTED','DITOLAK']);
                $isJawiOk    = in_array($jawiConf?->status, ['APPROVED','DISAHKAN']);
                $isJawiErr   = in_array($jawiConf?->status, ['REJECTED','DITOLAK']);
                $isZonOk     = in_array($zonConf?->status, ['APPROVED','DISAHKAN']);
                $isZonErr    = in_array($zonConf?->status, ['REJECTED','DITOLAK']);

                $steps = [
                    [
                        'num'     => 1,
                        'label'   => 'Permohonan Dihantar',
                        'sub'     => $application->created_at ? $application->created_at->format('d/m/Y') : '-',
                        'done'    => true,
                        'error'   => false,
                        'badge'   => 'SELESAI',
                        'badgeBg' => '#1e40af',
                    ],
                    [
                        'num'     => 2,
                        'label'   => 'Pengesahan Masjid',
                        'sub'     => $application->masjid?->nama_masjid ?? 'Kariah Masjid',
                        'done'    => $isMasjidOk,
                        'error'   => $isMasjidErr,
                        'badge'   => $isMasjidOk ? 'DISAHKAN' : ($isMasjidErr ? 'DITOLAK' : 'DALAM SEMAKAN'),
                        'badgeBg' => $isMasjidOk ? '#16a34a' : ($isMasjidErr ? '#dc2626' : '#d97706'),
                    ],
                    [
                        'num'     => 3,
                        'label'   => 'Semakan JAWI',
                        'sub'     => 'Kelulusan Akhir',
                        'done'    => $isZonOk,
                        'error'   => $isJawiErr || $isZonErr,
                        'badge'   => $isZonOk ? 'DILULUSKAN' : (($isJawiErr || $isZonErr) ? 'DITOLAK' : 'MENUNGGU'),
                        'badgeBg' => $isZonOk ? '#16a34a' : (($isJawiErr || $isZonErr) ? '#dc2626' : '#94a3b8'),
                    ],
                ];
            @endphp

            {{-- Stepper layout --}}
            <div class="d-flex align-items-start">
                @foreach($steps as $i => $step)
                    <div class="text-center flex-fill" style="min-width:0;">
                        {{-- Circle + connector row --}}
                        <div class="d-flex align-items-center mb-2">
                            @if($i > 0)
                                <div class="flex-grow-1" style="height:3px; border-radius:2px;
                                    background-color: {{ $steps[$i-1]['error'] ? '#fecaca' : ($steps[$i-1]['done'] ? '#86efac' : '#e2e8f0') }};
                                    margin-top: -10px;">
                                </div>
                            @else
                                <div style="width:0;"></div>
                            @endif

                            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 fw-bold shadow-sm"
                                 style="width:38px;height:38px;font-size:0.85rem;
                                    background-color: {{ $step['error'] ? '#fef2f2' : ($step['done'] ? '#f0fdf4' : '#f8fafc') }};
                                    border: 2px solid {{ $step['error'] ? '#dc2626' : ($step['done'] ? '#16a34a' : '#cbd5e1') }};
                                    color: {{ $step['error'] ? '#dc2626' : ($step['done'] ? '#16a34a' : '#64748b') }};">
                                @if($step['done'])
                                    <i class="fa-solid fa-check" style="font-size:0.85rem;"></i>
                                @elseif($step['error'])
                                    <i class="fa-solid fa-xmark" style="font-size:0.85rem;"></i>
                                @else
                                    {{ $step['num'] }}
                                @endif
                            </div>

                            @if($i < count($steps) - 1)
                                <div class="flex-grow-1" style="height:3px; border-radius:2px;
                                    background-color: {{ $steps[$i]['error'] ? '#fecaca' : ($steps[$i]['done'] ? '#86efac' : '#e2e8f0') }};
                                    margin-top: -10px;">
                                </div>
                            @else
                                <div style="width:0;"></div>
                            @endif
                        </div>

                        {{-- Label --}}
                        <div class="fw-semibold text-dark mb-1" style="font-size:0.78rem; padding:0 4px;">{{ $step['label'] }}</div>
                        <div class="text-truncate" style="font-size:0.70rem;color:#94a3b8;padding:0 4px;" title="{{ $step['sub'] }}">{{ $step['sub'] }}</div>
                        <div class="mt-2">
                            <span class="badge fw-bold" style="background-color:{{ $step['badgeBg'] }};font-size:0.65rem;border-radius:5px;padding:3px 8px;letter-spacing:0.04em;">
                                {{ $step['badge'] }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── Temujanji Alert ── --}}
    @if($application->appointment)
        <div class="d-flex align-items-center gap-3 rounded-3 p-3 mb-4 shadow-sm hover-lift"
             style="background-color:#eff6ff; border:1px solid #bfdbfe; border-left:4px solid #1e40af;">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm"
                 style="width:46px;height:46px;background-color:#1e40af;">
                <i class="fa-solid fa-calendar-check" style="color:#fff;font-size:1.1rem;"></i>
            </div>
            <div class="flex-grow-1">
                <div class="fw-bold" style="font-size:0.875rem;color:#1e40af;">
                    Temujanji Pemeriksaan / Semakan Ditentukan
                </div>
                <div style="font-size:0.80rem;color:#1e3a8a;">
                    <strong>Tarikh &amp; Masa:</strong>
                    <span class="font-monospace">
                        {{ \Carbon\Carbon::parse($application->appointment->tarikh_temujanji)->format('d/m/Y') }}@if($application->appointment->masa_temujanji) ({{ \Carbon\Carbon::parse($application->appointment->masa_temujanji)->format('h:i A') }})@endif
                    </span>
                    &nbsp;&bull;&nbsp;
                    <strong>Lokasi:</strong> {{ $application->appointment->tempat ?? $application->appointment->lokasi ?? 'Surau' }}
                    @if($application->appointment->catatan)
                        &nbsp;&bull;&nbsp;
                        <strong>Catatan:</strong> {{ $application->appointment->catatan }}
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ── 3. Minit Mesyuarat Section ── --}}
    <div class="row g-3">

        {{-- Minit AGM kini dimuat naik melalui modul Mesyuarat Agung Tahunan (Keputusan Mesyuarat) --}}
        {{-- Senarai Minit --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between" style="border-bottom:2px solid #eff6ff;">
                    <div class="fw-bold" style="font-size:0.875rem;color:#0f172a;">
                        <i class="fa-solid fa-clock-rotate-left me-2" style="color:#1e40af;"></i>Sejarah Minit Mesyuarat Yang Dihantar
                    </div>
                    <span class="badge fw-semibold" style="background-color:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;font-size:0.72rem;">
                        {{ $minitList->count() }} rekod
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th class="ps-3">Tahun AGM</th>
                                    <th>Fail Minit</th>
                                    <th class="text-center">Status Semakan</th>
                                    <th class="text-end pe-3">Tarikh Hantar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($minitList as $minit)
                                    <tr>
                                        <td class="ps-3 font-monospace fw-bold" style="color:#0f172a;">{{ $minit->tahun_minit }}</td>
                                        <td>
                                            <a href="{{ asset('storage/' . $minit->fail_path) }}" target="_blank"
                                               class="btn btn-sm fw-semibold hover-lift"
                                               style="background-color:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;border-radius:6px;font-size:0.78rem;">
                                                <i class="fa-solid fa-file-pdf me-1" style="color:#dc2626;"></i>Lihat PDF
                                            </a>
                                        </td>
                                        <td class="text-center">
                                            @if($minit->status_pengesahan == 'DISAHKAN')
                                                <span class="badge-status" style="background-color:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;">
                                                    <i class="fa-solid fa-check me-1"></i>Disahkan
                                                </span>
                                            @elseif($minit->status_pengesahan == 'DITOLAK')
                                                <span class="badge-status" style="background-color:#fef2f2;color:#dc2626;border:1px solid #fecaca;" title="{{ $minit->catatan_semakan ?? '' }}">
                                                    <i class="fa-solid fa-xmark me-1"></i>Ditolak
                                                </span>
                                            @else
                                                <span class="badge-status" style="background-color:#fffbeb;color:#92400e;border:1px solid #fde68a;">
                                                    <i class="fa-solid fa-clock me-1"></i>Dalam Semakan
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 font-monospace" style="font-size:0.78rem;color:#94a3b8;">
                                            {{ $minit->created_at ? $minit->created_at->format('d/m/Y') : '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5" style="color:#94a3b8;">
                                            <i class="fa-solid fa-folder-open fa-2x mb-2 d-block"></i>
                                            Tiada rekod minit mesyuarat ditemui.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endif

@endsection
