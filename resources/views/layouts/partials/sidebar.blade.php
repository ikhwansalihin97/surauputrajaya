@php
    $activeRole = strtolower(
        session('active_role')
        ?? auth()->user()->roles->first()?->slug
        ?? ''
    );

    $isAdmin      = in_array($activeRole, ['admin', 'pentadbir sistem']);
    $isJawi       = in_array($activeRole, ['jawi', 'pentadbir jawi']);
    $isMasjid     = in_array($activeRole, ['masjid', 'pentadbir masjid']);
    $isSurau      = $activeRole === 'surau' || ($activeRole === '' && auth()->user()->hasRole('surau'));
    $isBendahari  = $activeRole === 'bendahari' || ($activeRole === '' && auth()->user()->hasRole('bendahari'));
    $isPengerusi  = $activeRole === 'pengerusi' || ($activeRole === '' && auth()->user()->hasRole('pengerusi'));
    $isPemeriksa  = $activeRole === 'pemeriksa' || ($activeRole === '' && auth()->user()->hasRole('pemeriksa'));
    $isAdminOrJawi = $isAdmin || $isJawi;

    $activeSurau = null;
    $surauProfileLocked = false;
    if ($isSurau) {
        $activeSurau = auth()->user()->activeSurau();
        $surauProfileLocked = $activeSurau
            && $activeSurau->status_maklumat !== 'DIKEMASKINI_SEPENUHNYA';
    }

    $pendingCount = 0;
    if ($isAdminOrJawi) {
        $pendingCount = \App\Models\Application::whereIn('status', ['PENDING', 'DALAM_SEMAKAN'])->count();
    }

    // Helper: is current route active?
    $isRoute = fn($pattern) => request()->routeIs($pattern);
@endphp

<div class="d-flex flex-column h-100 py-3 px-2"
     style="color:#475569;"
     @if($surauProfileLocked) data-surau-profile-locked="true" @endif>

    @if($surauProfileLocked)
        <style>
            [data-surau-profile-locked] nav a:not([data-profile-allowed]) {
                opacity: 0.45;
                cursor: not-allowed;
                pointer-events: none;
                filter: grayscale(0.35);
            }
        </style>
    @endif

    {{-- ── Nav items ── --}}
    <nav class="flex-grow-1" style="overflow-y:auto;"
         @if($surauProfileLocked)
             aria-label="Lengkapkan maklumat surau untuk membuka menu"
             onclick="if (!event.target.closest('a[data-profile-allowed]')) { event.preventDefault(); }"
         @endif>
        <ul class="nav flex-column gap-1 list-unstyled m-0 p-0">

            {{-- Dashboard --}}
            @php
                $dashRoute = $isMasjid ? 'admin.masjid.dashboard' : 'dashboard';
                $dashActive = $isMasjid
                    ? $isRoute('admin.masjid.dashboard')
                    : ($isRoute('dashboard') || $isRoute('pemeriksa.dashboard') || $isRoute('pengerusi.dashboard'));
            @endphp
            <li>
                <a href="{{ route($dashRoute) }}"
                   class="sidebar-nav-link {{ $dashActive ? 'active' : '' }}">
                    <i class="fa-solid fa-gauge-high nav-icon"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            {{-- ── PENTADBIR SISTEM ── --}}
            @if($isAdmin)
                @php
                    $failedEmailCount = \App\Models\EmailLog::where('status', 'FAILED')->count();
                @endphp
                <li class="sidebar-section-label mt-3">Pentadbiran Sistem</li>
                <li>
                    <a href="{{ route('admin.users.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.users.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-users nav-icon"></i>
                        <span>Pengurusan Pengguna</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.rujukan.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.rujukan.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-database nav-icon"></i>
                        <span>Jadual Rujukan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.tetapan.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.tetapan.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-sliders nav-icon"></i>
                        <span>Tetapan Portal</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.email-logs.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.email-logs.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-envelope-open-text nav-icon"></i>
                        <span class="flex-grow-1">Log E-Mel</span>
                        @if($failedEmailCount > 0)
                            <span class="badge bg-danger text-white ms-auto">{{ $failedEmailCount }}</span>
                        @endif
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.kesihatan.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.kesihatan.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-heart-pulse nav-icon"></i>
                        <span>Kesihatan Sistem</span>
                    </a>
                </li>
            @endif

            {{-- ── PENTADBIR MASJID ── --}}
            @if($isMasjid)
                <li class="sidebar-section-label mt-3">Pengurusan Masjid</li>
                <li>
                    <a href="{{ route('admin.masjid.pengesahan.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.masjid.pengesahan.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-mosque nav-icon"></i>
                        <span>Pengesahan Kariah</span>
                    </a>
                </li>
            @endif

            {{-- ── PENTADBIR JAWI ── --}}
            @if($isJawi)
                <li class="sidebar-section-label mt-3">Pengurusan JAWI</li>
                <li>
                    <a href="{{ route('admin.jawi.pengesahan.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.jawi.pengesahan.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-file-circle-check nav-icon"></i>
                        <span>Pengesahan Permohonan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.jawi.surau.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.jawi.surau.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-kaaba nav-icon"></i>
                        <span>Senarai Surau</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.jawi.tetapan-surat.edit') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.jawi.tetapan-surat.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-envelope-open-text nav-icon"></i>
                        <span>Tetapan Surat</span>
                    </a>
                </li>
                <li>
                    @php $agmMenunggu = \App\Models\SurauAgmMesyuarat::where('status_pengesahan', 'MENUNGGU')->count(); @endphp
                    <a href="{{ route('admin.jawi.agm.index') }}"
                       class="sidebar-nav-link {{ $isRoute('admin.jawi.agm.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-stamp nav-icon"></i>
                        <span>Pengesahan AGM</span>
                        @if($agmMenunggu)
                            <span class="badge bg-warning text-dark ms-auto">{{ $agmMenunggu }}</span>
                        @endif
                    </a>
                </li>
            @endif

            {{-- ── PENTADBIR SURAU ── --}}
            @if($isSurau)
                <li class="sidebar-section-label mt-3">Pentadbir Surau</li>

                @if(\App\Models\SurauPertukaranPentadbir::where('kepada_user_id', auth()->id())->aktif()->exists()
                    || request()->routeIs('pertukaran-pentadbir.*'))
                    <li>
                        <a href="{{ route('pertukaran-pentadbir.index') }}"
                           class="sidebar-nav-link {{ $isRoute('pertukaran-pentadbir.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-user-shield nav-icon"></i>
                            <span>Serah Tugas Pentadbir</span>
                        </a>
                    </li>
                @endif

                <li>
                    <a href="{{ route('surau.maklumat.edit') }}"
                       data-profile-allowed="true"
                       class="sidebar-nav-link {{ $isRoute('surau.maklumat.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-pen-to-square nav-icon"></i>
                        <span>Kemaskini Maklumat Surau</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('surau.agm.index') }}"
                       class="sidebar-nav-link {{ $isRoute('surau.agm.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-people-roof nav-icon"></i>
                        <span>Mesyuarat Agung Tahunan</span>
                    </a>
                </li>
                @php
                    $sidebarSurau = auth()->user()->activeSurau();
                    $sidebarSesi = $sidebarSurau?->sesiSemasa();
                    $sidebarBil1 = $sidebarSesi?->mesyuarat()->where('bilangan', 1)->first();
                    $ajkMenuDibuka = ($sidebarBil1 && in_array($sidebarBil1->status_pengesahan, ['DISAHKAN', 'MENUNGGU'], true))
                        || ($sidebarSurau && $sidebarSurau->agmSesi()->count() > 1);
                @endphp
                <li>
                    @if($ajkMenuDibuka)
                        <a href="{{ route('surau.jawatankuasa.edit') }}"
                           class="sidebar-nav-link {{ $isRoute('surau.jawatankuasa.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-users nav-icon"></i>
                            <span class="flex-grow-1">Maklumat Jawatankuasa</span>
                            @if($sidebarBil1?->status_pengesahan === 'DISAHKAN')
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle ms-auto" style="font-size: 0.65rem;">Rasmi</span>
                            @endif
                        </a>
                    @else
                        <span class="sidebar-nav-link text-muted opacity-50" style="cursor: not-allowed;" title="Pelantikan &amp; pengemaskinian AJK diuruskan melalui Mesyuarat AGM Bil. 1 sehingga disahkan JAWI">
                            <i class="fa-solid fa-users nav-icon"></i>
                            <span class="flex-grow-1">Maklumat Jawatankuasa</span>
                            <i class="fa-solid fa-lock ms-auto small text-muted" title="Melalui AGM Bil. 1"></i>
                        </span>
                    @endif
                </li>
            @endif

            {{-- ── BENDAHARI ── --}}
            @if($isBendahari)
                <li class="sidebar-section-label mt-3">Kewangan Surau</li>
                <li>
                    <a href="{{ route('surau.kewangan_v2.index') }}"
                       class="sidebar-nav-link {{ ($isRoute('surau.kewangan_v2.index') && request()->routeIs('surau.kewangan_v2.index')) ? 'active' : '' }}">
                        <i class="fa-solid fa-chart-pie nav-icon text-primary"></i>
                        <span class="flex-grow-1">Pengurusan Kewangan</span>
                        <span class="badge bg-primary text-white ms-auto" style="font-size: 0.65rem;">Lejar</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('surau.kewangan_v2.tahunan.index') }}"
                       class="sidebar-nav-link {{ $isRoute('surau.kewangan_v2.tahunan.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-calendar-days nav-icon text-success"></i>
                        <span class="flex-grow-1">Kewangan Tahunan</span>
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle ms-auto" style="font-size: 0.65rem;">Tahunan</span>
                    </a>
                </li>
            @endif

            {{-- ── PENGERUSI ── --}}
            @if($isPengerusi)
                <li class="sidebar-section-label mt-3">Pengurusan Pengerusi</li>
                @php
                    $pengerusiSurau = auth()->user()->activeSurau();
                    $pengerusiV2Menunggu = 0;
                    $pengerusiV2PenyataMenunggu = 0;
                    if ($pengerusiSurau) {
                        $pengerusiV2Menunggu = \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $pengerusiSurau->id)
                            ->where('status', 'MENUNGGU')
                            ->count();

                        $pengerusiV2PenyataMenunggu = \App\Models\SurauKewanganV2PenyataTahunan::where('surau_id', $pengerusiSurau->id)
                            ->where('status_pengerusi', 'MENUNGGU')
                            ->count();
                    }
                @endphp
                <li>
                    <a href="{{ route('pengerusi.pengesahan.index') }}"
                       class="sidebar-nav-link {{ ($isRoute('pengerusi.pengesahan.*') || $isRoute('pengerusi.aliran_v2.*')) ? 'active' : '' }}">
                        <i class="fa-solid fa-calendar-check nav-icon"></i>
                        <span class="flex-grow-1">Pengesahan Bulanan</span>
                        @if($pengerusiV2Menunggu > 0)
                            <span class="badge bg-warning text-dark ms-auto">{{ $pengerusiV2Menunggu }}</span>
                        @endif
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengerusi.penyata_v2.show', (int) date('Y')) }}"
                       class="sidebar-nav-link {{ $isRoute('pengerusi.penyata_v2.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-file-signature nav-icon"></i>
                        <span class="flex-grow-1">Pengesahan Penyata Tahunan</span>
                        @if($pengerusiV2PenyataMenunggu > 0)
                            <span class="badge bg-danger text-white ms-auto">Perlu Sah</span>
                        @endif
                    </a>
                </li>
            @endif

            {{-- ── PEMERIKSA KIRA-KIRA ── --}}
            @if($isPemeriksa)
                <li class="sidebar-section-label mt-3">Semakan Audit</li>
                <li>
                    <a href="{{ route('pemeriksa.audit_v2.index') }}"
                       class="sidebar-nav-link {{ $isRoute('pemeriksa.audit_v2.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-clipboard-list nav-icon text-primary"></i>
                        <span class="flex-grow-1">Audit Penyata</span>
                    </a>
                </li>
            @endif

            @if($isAdmin || $isJawi || $isMasjid || $isSurau || $isBendahari || $isPengerusi || $isPemeriksa)
                @php
                    $laporanAktif = $isRoute('laporan.*');
                    $bahagianAktif = strtolower((string) request('bahagian', ''));
                    $subLaporan = match (true) {
                        $isAdmin || $isJawi => [
                            ['label' => 'Permohonan Surau', 'bahagian' => 'permohonan', 'ikon' => 'fa-file-signature'],
                            ['label' => 'AGM & Tauliah AJK', 'bahagian' => 'agm', 'ikon' => 'fa-people-roof'],
                        ],
                        $isMasjid => [
                            ['label' => 'Permohonan Kariah', 'bahagian' => 'permohonan', 'ikon' => 'fa-file-signature'],
                            ['label' => 'Senarai Surau Kariah', 'bahagian' => 'surau', 'ikon' => 'fa-mosque'],
                        ],
                        $isSurau => [
                            ['label' => 'Mesyuarat AGM', 'bahagian' => 'agm', 'ikon' => 'fa-people-roof'],
                            ['label' => 'Senarai AJK Rasmi', 'bahagian' => 'ajk', 'ikon' => 'fa-users'],
                            ['label' => 'Kewangan Surau', 'bahagian' => 'kewangan', 'ikon' => 'fa-coins'],
                        ],
                        default => [
                            ['label' => 'Penyata Tahunan', 'bahagian' => 'tahunan', 'ikon' => 'fa-file-invoice-dollar'],
                            ['label' => 'Aliran Bulanan', 'bahagian' => 'bulanan', 'ikon' => 'fa-calendar-check'],
                        ],
                    };
                @endphp
                <li class="sidebar-section-label mt-3">Laporan &amp; Cetakan</li>
                <li>
                    <a href="#menuLaporan"
                       data-bs-toggle="collapse"
                       role="button"
                       aria-expanded="{{ $laporanAktif ? 'true' : 'false' }}"
                       aria-controls="menuLaporan"
                       class="sidebar-nav-link {{ $laporanAktif ? 'active' : '' }}">
                        <i class="fa-solid fa-file-lines nav-icon {{ $laporanAktif ? '' : 'text-info' }}"></i>
                        <span class="flex-grow-1">Laporan</span>
                        <i class="fa-solid fa-chevron-down small ms-auto" style="font-size: 0.7rem;"></i>
                    </a>
                    <div class="collapse {{ $laporanAktif ? 'show' : '' }}" id="menuLaporan">
                        <ul class="nav flex-column gap-1 list-unstyled ps-3 mt-1 mb-0">
                            @foreach($subLaporan as $sub)
                                @php $subAktif = $laporanAktif && $bahagianAktif === $sub['bahagian']; @endphp
                                <li>
                                    <a href="{{ route('laporan.index', ['bahagian' => $sub['bahagian']]) }}"
                                       class="sidebar-nav-link py-1.5 {{ $subAktif ? 'fw-bold text-primary bg-white shadow-sm' : '' }}"
                                       style="font-size: 0.82rem;">
                                        <i class="fa-solid {{ $sub['ikon'] }} nav-icon" style="font-size: 0.78rem;"></i>
                                        <span>{{ $sub['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                            {{-- Sub-menu Semua Laporan (Disembunyikan)
                            <li>
                                <a href="{{ route('laporan.index') }}"
                                   class="sidebar-nav-link py-1.5 {{ $laporanAktif && $bahagianAktif === '' ? 'fw-bold text-primary bg-white shadow-sm' : '' }}"
                                   style="font-size: 0.82rem;">
                                    <i class="fa-solid fa-layer-group nav-icon" style="font-size: 0.78rem;"></i>
                                    <span>Semua Laporan</span>
                                </a>
                            </li>
                            --}}
                        </ul>
                    </div>
                </li>
            @endif

            <li class="sidebar-section-label mt-3">Keselamatan</li>

            @if($isAdmin)
                <li>
                    <a href="{{ route('admin.audit-logs.index') }}"
                       class="sidebar-nav-link {{ ($isRoute('admin.audit-logs.*') || $isRoute('admin.audit.*')) ? 'active' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left nav-icon"></i>
                        <span>Audit Trail</span>
                    </a>
                </li>
            @endif

            <li>
                <a href="{{ route('2fa.setup') }}"
                   data-profile-allowed="true"
                   class="sidebar-nav-link {{ $isRoute('2fa.setup') ? 'active' : '' }}">
                    <i class="fa-solid fa-shield-halved nav-icon" style="color:{{ $isRoute('2fa.setup') ? '#fff' : '#f59e0b' }};"></i>
                    <span class="flex-grow-1">Tetapan 2FA</span>
                    <span class="ms-auto" style="font-size:0.55rem;">
                        <i class="fa-solid fa-circle {{ auth()->user()->google2fa_enabled ? 'text-success' : 'text-warning' }}"></i>
                    </span>
                </a>
            </li>

        </ul>
    </nav>
</div>