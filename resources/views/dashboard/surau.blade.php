@extends('layouts.app')

@section('content')

@if(!$application && isset($surau) && $surau)
    {{-- ── Surau Sedia Ada (didaftarkan oleh JAWI, tiada permohonan) ── --}}
    @php
        $surau->load('committees');
        $wajib = ['alamat_surau', 'alamat_surat', 'kawasan_surau', 'taraf_tapak', 'jenis_bangunan', 'tingkat_bangunan', 'tahun_didirikan', 'nama_bank', 'no_akaun_bank'];
        $maklumatLengkap = collect($wajib)->every(fn ($f) => filled($surau->{$f}));
        $ajkLengkap = $surau->committees->isNotEmpty();
        $sesiSemasa = $surau->sesiSemasa();
    @endphp

    @include('surau._pemilih')

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="position-relative">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-white bg-opacity-25 px-2.5 py-1 text-white fw-semibold" style="font-size:0.72rem; letter-spacing:0.04em;">
                    <i class="fa-solid fa-kaaba me-1"></i> DASHBOARD PENTADBIR SURAU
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
                        <p class="small text-muted mb-3">Alamat, tapak &amp; bangunan, maklumat bank, sumber kewangan, penduduk dan aktiviti surau.</p>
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
