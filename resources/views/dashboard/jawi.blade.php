@extends('layouts.app')

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

    {{-- ── 1. HERO HEADER KORPORAT (FULL WIDTH ATAS) ── --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="row align-items-center g-3 position-relative">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge bg-white bg-opacity-25 px-2.5 py-1 text-white fw-semibold" style="font-size:0.72rem; letter-spacing:0.04em;">
                        <i class="fa-solid fa-kaaba me-1"></i> PORTAL PENTADBIRAN JAWI
                    </span>
                    <span class="badge bg-white text-primary px-2.5 py-1 fw-bold" style="font-size:0.72rem;">
                        <i class="fa-solid fa-calendar-day me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
                    </span>
                    @if(isset($tindakanPentingJawi) && $tindakanPentingJawi->isNotEmpty())
                        <span class="badge bg-danger text-white px-2.5 py-1 fw-bold" style="font-size:0.72rem;">
                            <i class="fa-solid fa-bell me-1"></i> {{ $tindakanPentingJawi->count() }} TINDAKAN SEGERA
                        </span>
                    @else
                        <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50 px-2.5 py-1" style="font-size:0.72rem;">
                            <i class="fa-solid fa-shield-halved me-1"></i> Sesi Pentadbir Aktif
                        </span>
                    @endif
                </div>

                <h4 class="fw-bold text-white mb-1">Selamat Datang, {{ Auth::user()->name }}</h4>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem; max-width: 680px;">
                    Pusat kawalan pendaftaran surau Wilayah Persekutuan — pemantauan kelulusan kariah, verifikasi minit AGM, dan jadual lawatan tapak.
                </p>
            </div>

            <!-- <div class="col-lg-4 text-lg-end">
                <div class="d-inline-flex flex-wrap gap-2 justify-content-lg-end">
                    <a href="{{ route('admin.jawi.pengesahan.index') }}"
                       class="btn btn-light fw-bold px-3 py-2 shadow-sm rounded-2 text-primary hover-lift"
                       style="font-size:0.82rem;">
                        <i class="fa-solid fa-file-circle-check me-1"></i> Semak Pending ({{ $permohonanPending ?? 0 }})
                    </a>
                    <a href="{{ route('admin.jawi.agm.index') }}"
                       class="btn btn-warning fw-bold px-3 py-2 shadow-sm rounded-2 text-dark hover-lift"
                       style="font-size:0.82rem;">
                        <i class="fa-solid fa-stamp me-1"></i> Pengesahan AGM ({{ $totalAgmMenunggu ?? 0 }})
                    </a>
                </div>
            </div> -->
        </div>
    </div>

    {{-- ── 2. SUSUN ATUR UTAMA: RUANG KERJA TENGAH + SIDE PANEL KANAN ── --}}
    <div class="row g-4 align-items-start">

        {{-- ================================================================= --}}
        {{-- KOLUM KIRI / TENGAH: KANDUNGAN UTAMA DASHBOARD                    --}}
        {{-- ================================================================= --}}
        <div class="col-xl-9 col-lg-8">

            {{-- A. TINDAKAN PENTING PENTADBIR JAWI --}}
            @if(isset($tindakanPentingJawi) && $tindakanPentingJawi->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-top: 4px solid #dc2626 !important;">
                    <div class="card-header bg-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid #fee2e2;">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-3 bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center justify-content-center"
                                  style="width: 34px; height: 34px;">
                                <i class="fa-solid fa-bell-concierge"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Tindakan Penting Pentadbir JAWI</h6>
                                <small class="text-muted">Perkara mendesak yang memerlukan semakan atau kelulusan segera.</small>
                            </div>
                        </div>
                        <span class="badge bg-danger rounded-pill px-3 py-1.5 fw-bold">
                            {{ $tindakanPentingJawi->count() }} Menunggu
                        </span>
                    </div>

                    <div class="card-body p-3">
                        <div class="d-flex flex-column gap-2">
                            @foreach($tindakanPentingJawi as $tindakan)
                                @php
                                    $borderCol = match($tindakan['tahap']) {
                                        'danger' => '#ef4444',
                                        'warning' => '#f59e0b',
                                        'primary' => '#3b82f6',
                                        'success' => '#16a34a',
                                        default => '#6b7280',
                                    };
                                    $bgCol = match($tindakan['tahap']) {
                                        'danger' => '#fef2f2',
                                        'warning' => '#fffbeb',
                                        'primary' => '#eff6ff',
                                        'success' => '#f0fdf4',
                                        default => '#f8fafc',
                                    };
                                @endphp
                                <div class="p-3 rounded-3 border d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3"
                                     style="background-color: {{ $bgCol }}; border-left: 4px solid {{ $borderCol }} !important;">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                             style="width: 36px; height: 36px; background-color: {{ $borderCol }}18; color: {{ $borderCol }};">
                                            <i class="fa-solid {{ $tindakan['ikon'] }}"></i>
                                        </div>
                                        <div>
                                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                <span class="badge {{ $tindakan['badge_class'] ?? 'bg-secondary' }}" style="font-size: 10.5px;">
                                                    {{ $tindakan['badge'] ?? $tindakan['kategori'] }}
                                                </span>
                                                <span class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $tindakan['tajuk'] }}</span>
                                            </div>
                                            <div class="text-secondary small">{{ $tindakan['penerangan'] }}</div>
                                        </div>
                                    </div>

                                    <div class="flex-shrink-0">
                                        <a href="{{ $tindakan['pautan'] }}"
                                           class="btn btn-sm btn-{{ $tindakan['tahap'] === 'warning' ? 'warning text-dark' : $tindakan['tahap'] }} fw-bold px-3 py-1.5 shadow-sm rounded-pill text-nowrap">
                                            {{ $tindakan['label_butang'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left: 4px solid #16a34a !important;">
                    <div class="card-body p-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 38px; height: 38px;">
                                <i class="fa-solid fa-circle-check fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-success mb-0">Tiada Tindakan Tertunggak</h6>
                                <small class="text-muted">Semua permohonan, pengesahan AGM, dan temujanji lawatan telah diproses.</small>
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle font-monospace px-2.5 py-1">
                            KEMASKINI
                        </span>
                    </div>
                </div>
            @endif

            {{-- B. RINGKASAN KPI OPERASI (GRID 3x2 KEMAS DI RUANG TENGAH) --}}
            @php
                $pendingPercent = ($totalPermohonan ?? 0) > 0 ? round((($permohonanPending ?? 0) / $totalPermohonan) * 100) : 0;
                $lulusPercent   = ($totalPermohonan ?? 0) > 0 ? round((($permohonanLulus ?? 0) / $totalPermohonan) * 100) : 0;
            @endphp

            <div class="row g-3 mb-4">
                <div class="col-md-4 col-sm-6">
                    <a href="{{ route('admin.jawi.agm.index', ['status' => 'MENUNGGU']) }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 kpi-card hover-lift h-100" style="border-left:4px solid #f59e0b !important;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-start justify-content-between">
                                    <div>
                                        <div class="section-title mb-1 text-muted">Pengesahan AGM</div>
                                        <div class="fw-bold font-monospace" style="font-size:1.75rem;color:#d97706;line-height:1.1;">
                                            {{ $totalAgmMenunggu ?? 0 }}
                                        </div>
                                        <div class="mt-1 fw-semibold" style="font-size:0.72rem;color:#b45309;">Menunggu kelulusan</div>
                                    </div>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                                         style="width:40px;height:40px;background-color:#fffbeb;border:1px solid #fde68a;">
                                        <i class="fa-solid fa-stamp" style="color:#d97706;"></i>
                                    </div>
                                </div>
                                <div class="kpi-progress mt-2"><div class="kpi-progress-bar bg-warning" style="width: 100%;"></div></div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4 col-sm-6">
                    <a href="{{ route('admin.jawi.pengesahan.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 kpi-card hover-lift h-100" style="border-left:4px solid #dc2626 !important;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-start justify-content-between">
                                    <div>
                                        <div class="section-title mb-1 text-muted">Pendaftaran Pending</div>
                                        <div class="fw-bold font-monospace" style="font-size:1.75rem;color:#dc2626;line-height:1.1;">
                                            {{ $permohonanPending ?? 0 }}
                                        </div>
                                        <div class="mt-1 fw-semibold" style="font-size:0.72rem;color:#dc2626;">Perlu tindakan segera</div>
                                    </div>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                                         style="width:40px;height:40px;background-color:#fef2f2;border:1px solid #fecaca;">
                                        <i class="fa-solid fa-file-circle-check" style="color:#dc2626;"></i>
                                    </div>
                                </div>
                                <div class="kpi-progress mt-2"><div class="kpi-progress-bar bg-danger" style="width: {{ $pendingPercent }}%;"></div></div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4 col-sm-6">
                    <a href="{{ route('admin.jawi.surau.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 kpi-card hover-lift h-100" style="border-left:4px solid #1e40af !important;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-start justify-content-between">
                                    <div>
                                        <div class="section-title mb-1 text-muted">Surau Berdaftar</div>
                                        <div class="fw-bold font-monospace" style="font-size:1.75rem;color:#0f172a;line-height:1.1;">
                                            {{ $totalSurauBerdaftar ?? 0 }}
                                        </div>
                                        <div class="mt-1 text-muted" style="font-size:0.72rem;">Pangkalan data surau</div>
                                    </div>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                                         style="width:40px;height:40px;background-color:#eff6ff;border:1px solid #dbeafe;">
                                        <i class="fa-solid fa-kaaba" style="color:#1e40af;"></i>
                                    </div>
                                </div>
                                <div class="kpi-progress mt-2"><div class="kpi-progress-bar bg-primary" style="width: 100%;"></div></div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4 col-sm-6">
                    <div class="card border-0 shadow-sm rounded-3 kpi-card hover-lift h-100" style="border-left:4px solid #16a34a !important;">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <div class="section-title mb-1 text-muted">Permohonan Lulus</div>
                                    <div class="fw-bold font-monospace" style="font-size:1.75rem;color:#16a34a;line-height:1.1;">
                                        {{ $permohonanLulus ?? 0 }}
                                    </div>
                                    <div class="mt-1 fw-semibold" style="font-size:0.72rem;color:#16a34a;">Selesai ditauliah</div>
                                </div>
                                <div class="rounded-3 d-flex align-items-center justify-content-center"
                                     style="width:40px;height:40px;background-color:#f0fdf4;border:1px solid #bbf7d0;">
                                    <i class="fa-solid fa-circle-check" style="color:#16a34a;"></i>
                                </div>
                            </div>
                            <div class="kpi-progress mt-2"><div class="kpi-progress-bar bg-success" style="width: {{ $lulusPercent }}%;"></div></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 col-sm-6">
                    <a href="{{ route('admin.jawi.agm.index', ['status' => 'DISAHKAN']) }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 kpi-card hover-lift h-100" style="border-left:4px solid #0d9488 !important;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-start justify-content-between">
                                    <div>
                                        <div class="section-title mb-1 text-muted">AGM Disahkan</div>
                                        <div class="fw-bold font-monospace" style="font-size:1.75rem;color:#0d9488;line-height:1.1;">
                                            {{ $totalAgmDisahkan ?? 0 }}
                                        </div>
                                        <div class="mt-1 fw-semibold" style="font-size:0.72rem;color:#0f766e;">Tatakelola teratur</div>
                                    </div>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                                         style="width:40px;height:40px;background-color:#f0fdfa;border:1px solid #ccfbf1;">
                                        <i class="fa-solid fa-certificate" style="color:#0d9488;"></i>
                                    </div>
                                </div>
                                <div class="kpi-progress mt-2"><div class="kpi-progress-bar" style="width: 100%; background-color:#0d9488;"></div></div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4 col-sm-6">
                    <div class="card border-0 shadow-sm rounded-3 kpi-card hover-lift h-100" style="border-left:4px solid #6366f1 !important;">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <div class="section-title mb-1 text-muted">Jadual Lawatan</div>
                                    <div class="fw-bold font-monospace" style="font-size:1.75rem;color:#4f46e5;line-height:1.1;">
                                        {{ ($upcomingAppointments ?? collect())->count() }}
                                    </div>
                                    <div class="mt-1 fw-semibold" style="font-size:0.72rem;color:#6366f1;">Pemeriksaan fizikal</div>
                                </div>
                                <div class="rounded-3 d-flex align-items-center justify-content-center"
                                     style="width:40px;height:40px;background-color:#eef2ff;border:1px solid #e0e7ff;">
                                    <i class="fa-solid fa-calendar-check" style="color:#6366f1;"></i>
                                </div>
                            </div>
                            <div class="kpi-progress mt-2"><div class="kpi-progress-bar" style="width: 100%; background-color:#6366f1;"></div></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- C. SALURAN ALIRAN KERJA (4 FASA) --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 px-3 px-md-4 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #eff6ff;">
                    <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.875rem; color:#0f172a;">
                        <i class="fa-solid fa-diagram-project text-primary"></i>
                        <span>Saluran Aliran Kerja Pengesahan Permohonan Surau</span>
                    </div>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size:0.70rem;">
                        Kedudukan Fasa
                    </span>
                </div>

                <div class="card-body p-3">
                    <div class="row g-2.5">
                        <div class="col-md-3 col-6">
                            <div class="p-3 rounded-3 h-100" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-left:4px solid #64748b !important;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary" style="font-size:0.66rem;">Fasa 1</span>
                                    <i class="fa-solid fa-mosque text-secondary opacity-50"></i>
                                </div>
                                <div class="fw-bold text-dark font-monospace fs-4">{{ $workflowStages['masjid'] ?? 0 }}</div>
                                <div class="fw-semibold text-dark" style="font-size:0.78rem;">Sokongan Masjid</div>
                                <div class="text-muted" style="font-size:0.68rem;">Semakan kariah masjid</div>
                            </div>
                        </div>

                        <div class="col-md-3 col-6">
                            <div class="p-3 rounded-3 h-100" style="background-color:#eff6ff; border:1px solid #bfdbfe; border-left:4px solid #1e40af !important;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge rounded-pill bg-primary text-white" style="font-size:0.66rem;">Fasa 2 • JAWI</span>
                                    <i class="fa-solid fa-kaaba text-primary"></i>
                                </div>
                                <div class="fw-bold text-primary font-monospace fs-4">{{ $workflowStages['jawi'] ?? 0 }}</div>
                                <div class="fw-semibold text-primary" style="font-size:0.78rem;">Semakan JAWI</div>
                                <div class="text-muted" style="font-size:0.68rem;">Menanti tindakan JAWI</div>
                            </div>
                        </div>

                        <div class="col-md-3 col-6">
                            <div class="p-3 rounded-3 h-100" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-left:4px solid #0284c7 !important;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge rounded-pill bg-info bg-opacity-10 text-info" style="font-size:0.66rem;">Fasa 3</span>
                                    <i class="fa-solid fa-map-location-dot text-info"></i>
                                </div>
                                <div class="fw-bold text-dark font-monospace fs-4">{{ $workflowStages['lawatan'] ?? 0 }}</div>
                                <div class="fw-semibold text-dark" style="font-size:0.78rem;">Lawatan Tapak</div>
                                <div class="text-muted" style="font-size:0.68rem;">Pemeriksaan &amp; keputusan</div>
                            </div>
                        </div>

                        <div class="col-md-3 col-6">
                            <div class="p-3 rounded-3 h-100" style="background-color:#f0fdf4; border:1px solid #bbf7d0; border-left:4px solid #16a34a !important;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge rounded-pill bg-success text-white" style="font-size:0.66rem;">Fasa 4</span>
                                    <i class="fa-solid fa-circle-check text-success"></i>
                                </div>
                                <div class="fw-bold text-success font-monospace fs-4">{{ $workflowStages['completed'] ?? 0 }}</div>
                                <div class="fw-semibold text-success" style="font-size:0.78rem;">Selesai Lulus</div>
                                <div class="text-muted" style="font-size:0.68rem;">Didaftarkan rasmi</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- D. JADUAL PERMOHONAN TERKINI --}}
            <!-- <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 px-3 px-md-4 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #eff6ff;">
                    <div>
                        <div class="fw-bold" style="font-size:0.875rem; color:#0f172a;">
                            <i class="fa-solid fa-list-check me-2 text-primary"></i>Permohonan Terkini — Memerlukan Perhatian JAWI
                        </div>
                        <div class="text-muted small" style="font-size:0.72rem;">Senarai permohonan terkini pendaftaran surau dan dokumen berkaitan.</div>
                    </div>
                    <a href="{{ route('admin.jawi.pengesahan.index') }}"
                       class="btn btn-sm fw-semibold hover-lift"
                       style="background-color:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;font-size:0.78rem;border-radius:6px;">
                        Lihat Semua <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Surau &amp; No. Rujukan</th>
                                    <th>Kariah Masjid</th>
                                    <th>Tarikh</th>
                                    <th class="text-center">Status JAWI</th>
                                    <th class="text-center">Minit</th>
                                    <th class="text-center pe-3">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($senaraiPermohonanTerkini ?? [] as $app)
                                    @php
                                        $minit = $app->documents->where('jenis_dokumen', 'MINIT_MESYUARAT')->first()
                                            ?? $app->meetingMinutes?->sortByDesc('created_at')->first();
                                        $initial = strtoupper(substr($app->nama_surau ?? 'S', 0, 1));
                                        $jawiStatus = $app->jawiConfirmation?->status;
                                    @endphp
                                    <tr>
                                        <td class="ps-3">
                                            <div class="d-flex align-items-center gap-2.5">
                                                <div class="avatar-initial">{{ $initial }}</div>
                                                <div>
                                                    <div class="fw-bold text-dark text-truncate" style="max-width:190px; font-size:0.84rem;" title="{{ $app->nama_surau }}">
                                                        {{ $app->nama_surau }}
                                                    </div>
                                                    <span class="font-monospace text-primary fw-semibold" style="font-size:0.72rem;">{{ $app->reference_no }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="color:#475569; font-size:0.78rem;">
                                            <div class="text-truncate" style="max-width:140px;" title="{{ $app->masjid?->nama_masjid ?? $app->kariah_masjid ?? '-' }}">
                                                {{ $app->masjid?->nama_masjid ?? $app->kariah_masjid ?? '-' }}
                                            </div>
                                        </td>
                                        <td class="font-monospace" style="color:#64748b;font-size:0.75rem;">
                                            {{ $app->created_at ? $app->created_at->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="text-center">
                                            @if($jawiStatus === 'APPROVED')
                                                <span class="badge-status" style="background-color:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;">
                                                    <i class="fa-solid fa-check me-1"></i>Disahkan
                                                </span>
                                            @elseif($jawiStatus === 'REJECTED')
                                                <span class="badge-status" style="background-color:#fef2f2;color:#dc2626;border:1px solid #fecaca;">
                                                    <i class="fa-solid fa-xmark me-1"></i>Ditolak
                                                </span>
                                            @else
                                                <span class="badge-status" style="background-color:#fffbeb;color:#92400e;border:1px solid #fde68a;">
                                                    <i class="fa-solid fa-clock me-1"></i>Menunggu
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if(!$minit)
                                                <span class="badge-status" style="background-color:#f1f5f9;color:#64748b;border:1px solid #e2e8f0;font-size:0.70rem;">
                                                    Tiada Fail
                                                </span>
                                            @else
                                                <span class="badge-status" style="background-color:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;font-size:0.70rem;">
                                                    <i class="fa-solid fa-file-check me-1"></i>Ada
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center pe-3">
                                            <a href="{{ route('admin.jawi.pengesahan.show', $app->id) }}"
                                               class="btn btn-sm fw-semibold hover-lift"
                                               style="background-color:#1e40af;color:#fff;border:none;border-radius:6px;font-size:0.75rem;padding: 4px 10px;">
                                                <i class="fa-solid fa-eye me-1"></i> Semak
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5" style="color:#94a3b8;">
                                            <i class="fa-solid fa-circle-check fa-2x mb-2 d-block" style="color:#22c55e;"></i>
                                            Tiada permohonan terkini yang memerlukan tindakan semakan pada masa ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div> -->

            {{-- E. ANALISIS VISUAL (CARTA-CARTA) --}}
            <!-- <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <div class="card border-0 shadow-sm rounded-3 h-100">
                        <div class="card-header bg-white py-3 px-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #eff6ff;">
                            <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.85rem; color:#0f172a;">
                                <i class="fa-solid fa-chart-line text-primary"></i>
                                <span>Trend Permohonan Surau ({{ now()->year }})</span>
                            </div>
                            <span class="badge bg-primary text-white font-monospace" style="font-size:0.70rem;">
                                Jumlah: {{ array_sum($monthlyApplications ?? []) }}
                            </span>
                        </div>
                        <div class="card-body p-3">
                            <div style="width: 100%; height: 220px;">
                                <canvas id="chartTrendBulananJawi"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-3 h-100">
                        <div class="card-header bg-white py-3 px-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #eff6ff;">
                            <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.85rem; color:#0f172a;">
                                <i class="fa-solid fa-chart-pie text-primary"></i>
                                <span>Status Permohonan</span>
                            </div>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-center align-items-center">
                            <div style="width: 100%; max-width: 210px; height: 175px;">
                                <canvas id="chartStatusPermohonan"></canvas>
                            </div>
                            <div class="text-center text-muted small mt-2 pt-2 border-top w-100" style="font-size:0.72rem;">
                                Lulus: <strong class="text-success">{{ ($totalPermohonan ?? 0) > 0 ? round((($permohonanLulus ?? 0) / $totalPermohonan) * 100) : 0 }}%</strong>
                                &bull;
                                Tolak: <strong class="text-danger">{{ ($totalPermohonan ?? 0) > 0 ? round((($permohonanTolak ?? 0) / $totalPermohonan) * 100) : 0 }}%</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div> -->

            <!-- <div class="row g-3">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-3 h-100">
                        <div class="card-header bg-white py-3 px-3" style="border-bottom: 1px solid #eff6ff;">
                            <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.82rem; color:#0f172a;">
                                <i class="fa-solid fa-file-lines" style="color:#6366f1;"></i>
                                <span>Status Minit AGM</span>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div style="width: 100%; height: 185px;">
                                <canvas id="chartStatusMinit"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-3 h-100">
                        <div class="card-header bg-white py-3 px-3" style="border-bottom: 1px solid #eff6ff;">
                            <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.82rem; color:#0f172a;">
                                <i class="fa-solid fa-kaaba text-primary"></i>
                                <span>Kategori Surau</span>
                            </div>
                        </div>
                        <div class="card-body p-3 d-flex justify-content-center align-items-center">
                            @if(($kategoriSurauCounts ?? collect())->isNotEmpty())
                                <div style="width: 100%; max-width: 210px; height: 185px;">
                                    <canvas id="chartKategoriSurauJawi"></canvas>
                                </div>
                            @else
                                <div class="text-center py-4 text-muted small">Tiada data kategori surau.</div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-3 h-100">
                        <div class="card-header bg-white py-3 px-3" style="border-bottom: 1px solid #eff6ff;">
                            <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.82rem; color:#0f172a;">
                                <i class="fa-solid fa-map-pin" style="color:#0ea5e9;"></i>
                                <span>Taraf Tapak Tanah</span>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            @if(($tarafTapakCounts ?? collect())->isNotEmpty())
                                <div style="width: 100%; height: 185px;">
                                    <canvas id="chartTarafTapakJawi"></canvas>
                                </div>
                            @else
                                <div class="text-center py-4 text-muted small">Tiada data taraf tapak.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div> -->

        </div>

        {{-- ================================================================= --}}
        {{-- SIDE PANEL KANAN (STICKY): PAUTAN PANTAS & JADUAL LAWATAN TAPAK   --}}
        {{-- ================================================================= --}}
        <div class="col-xl-3 col-lg-4">
            <div class="position-sticky d-flex flex-column gap-3" style="top: 1.25rem;">

                {{-- WIDGET 1: PAUTAN PANTAS PENTADBIR JAWI --}}
                <div class="card border-0 shadow-sm rounded-3" style="border-top: 3px solid #1e40af !important;">
                    <div class="card-header bg-white py-3 px-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #eff6ff;">
                        <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.85rem; color:#0f172a;">
                            <i class="fa-solid fa-bolt text-warning"></i>
                            <span>Pautan Pantas JAWI</span>
                        </div>
                        <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size:0.66rem;">Akses Cepat</span>
                    </div>

                    <div class="card-body p-2.5 d-flex flex-column gap-2">
                        <a href="{{ route('admin.jawi.pengesahan.index') }}"
                           class="d-flex align-items-center justify-content-between p-2.5 rounded-3 text-decoration-none hover-lift"
                           style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:32px;height:32px;background-color:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;">
                                    <i class="fa-solid fa-file-circle-check"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:0.80rem;">Pengesahan Permohonan</div>
                                    <div style="font-size:0.68rem;color:#64748b;">Semakan pendaftaran surau</div>
                                </div>
                            </div>
                            <span class="badge bg-warning text-dark font-monospace fw-bold">{{ $permohonanPending ?? 0 }}</span>
                        </a>

                        <a href="{{ route('admin.jawi.agm.index') }}"
                           class="d-flex align-items-center justify-content-between p-2.5 rounded-3 text-decoration-none hover-lift"
                           style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:32px;height:32px;background-color:#fffbeb;color:#d97706;border:1px solid #fde68a;">
                                    <i class="fa-solid fa-stamp"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:0.80rem;">Pengesahan AGM</div>
                                    <div style="font-size:0.68rem;color:#64748b;">Keputusan mesyuarat agung</div>
                                </div>
                            </div>
                            <span class="badge bg-warning text-dark font-monospace fw-bold">{{ $totalAgmMenunggu ?? 0 }}</span>
                        </a>

                        <a href="{{ route('admin.jawi.pengesahan.index') }}"
                           class="d-flex align-items-center justify-content-between p-2.5 rounded-3 text-decoration-none hover-lift"
                           style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:32px;height:32px;background-color:#eef2ff;color:#6366f1;border:1px solid #e0e7ff;">
                                    <i class="fa-solid fa-file-lines"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:0.80rem;">Semakan Minit AGM</div>
                                    <div style="font-size:0.68rem;color:#64748b;">Dokumen statutori minit</div>
                                </div>
                            </div>
                            <span class="badge bg-primary bg-opacity-10 text-primary font-monospace fw-bold">{{ $minitPending ?? 0 }}</span>
                        </a>

                        <a href="{{ route('admin.jawi.surau.index') }}"
                           class="d-flex align-items-center justify-content-between p-2.5 rounded-3 text-decoration-none hover-lift"
                           style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:32px;height:32px;background-color:#f0fdfa;color:#0d9488;border:1px solid #ccfbf1;">
                                    <i class="fa-solid fa-kaaba"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:0.80rem;">Senarai Surau Berdaftar</div>
                                    <div style="font-size:0.68rem;color:#64748b;">Direktori surau aktif</div>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-secondary opacity-50" style="font-size:0.70rem;"></i>
                        </a>

                        <a href="{{ route('admin.jawi.tetapan-surat.edit') }}"
                           class="d-flex align-items-center justify-content-between p-2.5 rounded-3 text-decoration-none hover-lift"
                           style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:32px;height:32px;background-color:#f0f9ff;color:#0284c7;border:1px solid #bae6fd;">
                                    <i class="fa-solid fa-envelope-open-text"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:0.80rem;">Tetapan Surat Rasmi</div>
                                    <div style="font-size:0.68rem;color:#64748b;">Templat &amp; kepala surat</div>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-secondary opacity-50" style="font-size:0.70rem;"></i>
                        </a>

                        <a href="{{ route('admin.permohonan.index') }}"
                           class="d-flex align-items-center justify-content-between p-2.5 rounded-3 text-decoration-none hover-lift"
                           style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:32px;height:32px;background-color:#f1f5f9;color:#475569;border:1px solid #cbd5e1;">
                                    <i class="fa-solid fa-folder-open"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:0.80rem;">Direktori Semua Borang</div>
                                    <div style="font-size:0.68rem;color:#64748b;">Arkib &amp; rekod penuh</div>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-secondary opacity-50" style="font-size:0.70rem;"></i>
                        </a>
                    </div>
                </div>

                {{-- WIDGET 2: JADUAL LAWATAN TAPAK TERDEKAT --}}
                <div class="card border-0 shadow-sm rounded-3" style="border-top: 3px solid #0d9488 !important;">
                    <div class="card-header bg-white py-3 px-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #eff6ff;">
                        <div class="fw-bold d-flex align-items-center gap-2" style="font-size:0.85rem; color:#0f172a;">
                            <i class="fa-solid fa-calendar-check" style="color:#0d9488;"></i>
                            <span>Jadual Lawatan Tapak</span>
                        </div>
                        <span class="badge bg-teal bg-opacity-10 text-dark border font-monospace" style="font-size:0.68rem;">
                            {{ ($upcomingAppointments ?? collect())->count() }} Sesi
                        </span>
                    </div>

                    <div class="card-body p-2.5" style="max-height: 380px; overflow-y: auto;">
                        @forelse($upcomingAppointments ?? [] as $apt)
                            <div class="p-2.5 rounded-3 mb-2" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-left:3px solid #0d9488 !important;">
                                <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                    <span class="badge bg-white text-dark border font-monospace fw-bold" style="font-size:0.68rem;">
                                        <i class="fa-regular fa-calendar me-1 text-primary"></i>
                                        {{ $apt->tarikh_temujanji ? $apt->tarikh_temujanji->format('d/m/Y') : '-' }}
                                        @if($apt->masa_temujanji)
                                            • {{ $apt->masa_temujanji->format('h:i A') }}
                                        @endif
                                    </span>
                                    @if($apt->application)
                                        <a href="{{ route('admin.jawi.pengesahan.show', $apt->application->id) }}"
                                           class="btn btn-xs btn-outline-primary py-0 px-2"
                                           style="font-size:0.66rem;">
                                            Semak
                                        </a>
                                    @endif
                                </div>
                                <div class="fw-bold text-dark text-truncate" style="font-size:0.80rem;" title="{{ $apt->application?->nama_surau ?? 'Surau' }}">
                                    {{ $apt->application?->nama_surau ?? 'Surau' }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size:0.70rem;">
                                    <i class="fa-solid fa-location-dot me-1 text-secondary opacity-50"></i>
                                    {{ $apt->tempat ?? 'Tapak Surau' }}
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                <i class="fa-regular fa-calendar-xmark fa-2x mb-2 d-block opacity-40"></i>
                                Tiada lawatan tapak terdekat.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- WIDGET 3: KESELAMATAN AKAUN --}}
                <!-- <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-2.5">
                        <a href="{{ route('2fa.setup') }}"
                           class="d-flex align-items-center justify-content-between p-2 rounded-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:30px;height:30px;background-color:#fffbeb;color:#d97706;border:1px solid #fde68a;">
                                    <i class="fa-solid fa-shield-halved small"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:0.78rem;">Keselamatan Akaun (2FA)</div>
                                    <div style="font-size:0.67rem;color:#64748b;">Tetapan pengesahan dua faktor</div>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-secondary opacity-50" style="font-size:0.68rem;"></i>
                        </a>
                    </div>
                </div> -->

            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.Chart === 'undefined') {
        console.warn('Chart.js tidak dijumpai.');
        return;
    }

    const chartFont = { family: "'Segoe UI', sans-serif" };

    /* ── 1. Carta Trend Bulanan ── */
    const ctxTrend = document.getElementById('chartTrendBulananJawi');
    if (ctxTrend) {
        const monthlyValues = @json($monthlyApplications ?? array_fill(0, 12, 0));
        const monthNames = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
        const gradient = ctxTrend.getContext('2d').createLinearGradient(0, 0, 0, 220);
        gradient.addColorStop(0, 'rgba(30, 64, 175, 0.25)');
        gradient.addColorStop(1, 'rgba(30, 64, 175, 0.01)');

        new window.Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: monthNames,
                datasets: [{
                    label: 'Bilangan Permohonan',
                    data: monthlyValues,
                    borderColor: '#1e40af',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#1e40af',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { size: 12, ...chartFont },
                        bodyFont: { size: 11, ...chartFont },
                        padding: 10,
                        cornerRadius: 6,
                        callbacks: {
                            label: (ctx) => ` Permohonan: ${ctx.parsed.y} rekod`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 10, ...chartFont }, color: '#64748b' },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 10.5, ...chartFont }, color: '#475569' },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    /* ── 2. Carta Status Permohonan (Donut) ── */
    const ctxPermohonan = document.getElementById('chartStatusPermohonan');
    if (ctxPermohonan) {
        new window.Chart(ctxPermohonan, {
            type: 'doughnut',
            data: {
                labels: ['Dalam Semakan', 'Disahkan / Lulus', 'Ditolak'],
                datasets: [{
                    data: [
                        {{ (int)($permohonanPending ?? 0) }},
                        {{ (int)($permohonanLulus ?? 0) }},
                        {{ (int)($permohonanTolak ?? 0) }}
                    ],
                    backgroundColor: ['#f59e0b', '#10b981', '#ef4444'],
                    hoverBackgroundColor: ['#d97706', '#059669', '#dc2626'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, padding: 8, font: { size: 10, ...chartFont } }
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const val = ctx.raw || 0;
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? Math.round((val / total) * 100) : 0;
                                return ` ${ctx.label}: ${val} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    /* ── 3. Carta Status Minit AGM (Bar) ── */
    const ctxMinit = document.getElementById('chartStatusMinit');
    if (ctxMinit) {
        new window.Chart(ctxMinit, {
            type: 'bar',
            data: {
                labels: ['Semakan', 'Disahkan', 'Ditolak'],
                datasets: [{
                    data: [
                        {{ (int)($minitPending ?? 0) }},
                        {{ (int)($minitDisahkan ?? 0) }},
                        {{ (int)($minitDitolak ?? 0) }}
                    ],
                    backgroundColor: ['#f59e0b', '#10b981', '#ef4444'],
                    borderRadius: 6,
                    maxBarThickness: 32
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ` Bilangan fail: ${ctx.parsed.y}`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 10, ...chartFont }, color: '#64748b' },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 10, ...chartFont }, color: '#475569' },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    /* ── 4. Carta Kategori Surau (Donut) ── */
    const ctxKategori = document.getElementById('chartKategoriSurauJawi');
    if (ctxKategori) {
        const kategoriLabels = @json(($kategoriSurauCounts ?? collect())->keys()->values());
        const kategoriValues = @json(($kategoriSurauCounts ?? collect())->values()->map(fn($v) => (int)$v));

        new window.Chart(ctxKategori, {
            type: 'doughnut',
            data: {
                labels: kategoriLabels,
                datasets: [{
                    data: kategoriValues,
                    backgroundColor: ['#1e40af', '#0284c7', '#0ea5e9', '#0d9488', '#6366f1', '#f59e0b', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '56%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 9, padding: 6, font: { size: 9.5, ...chartFont } }
                    }
                }
            }
        });
    }

    /* ── 5. Carta Taraf Tapak Tanah (Horizontal Bar) ── */
    const ctxTaraf = document.getElementById('chartTarafTapakJawi');
    if (ctxTaraf) {
        const tarafLabels = @json(($tarafTapakCounts ?? collect())->keys()->values());
        const tarafValues = @json(($tarafTapakCounts ?? collect())->values()->map(fn($v) => (int)$v));

        new window.Chart(ctxTaraf, {
            type: 'bar',
            data: {
                labels: tarafLabels,
                datasets: [{
                    axis: 'y',
                    data: tarafValues,
                    backgroundColor: ['#0284c7', '#0ea5e9', '#38bdf8', '#7dd3fc', '#bae6fd'],
                    borderRadius: 4,
                    maxBarThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ` Jumlah: ${ctx.parsed.x} surau`
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 10, ...chartFont }, color: '#64748b' },
                        grid: { color: '#f1f5f9' }
                    },
                    y: {
                        ticks: { font: { size: 10, ...chartFont }, color: '#334155' },
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>
@endpush