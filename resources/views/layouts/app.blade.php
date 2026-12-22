<!DOCTYPE html>
<html lang="ms" class="h-100">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</title>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])

    <style>
        :root {
            --corp-dark:   #0f172a;
            --corp-blue:   #1e40af;
            --corp-accent: #3b82f6;
            --corp-light:  #f8fafc;
            --sidebar-w:   240px;
            --sidebar-bg:  #f0f7fc; /* Light blue sidebar background */
        }

        body {
            background-color: var(--corp-light);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        /* ── Sidebar ── */
        #app-sidebar {
            width: var(--sidebar-w);
            min-height: calc(100vh - 54px);
            background-color: var(--sidebar-bg);
            border-right: 1px solid #dbeafe;
            flex-shrink: 0;
        }

        /* ── Content area ── */
        #app-content {
            flex: 1;
            min-width: 0;
            padding: 1.5rem;
            overflow-y: auto;
        }

        /* ── KPI card uniform height & modern hover ── */
        .kpi-card {
            min-height: 105px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .hover-lift {
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .hover-lift:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px -4px rgba(30, 64, 175, 0.12), 0 6px 12px -4px rgba(30, 64, 175, 0.06) !important;
        }

        /* ── Hero Welcome Banner (Seragam dengan Portal Awam, Mengikut Peranan) ── */
        .hero-welcome-card {
            --hero-bg-img: url('{{ asset('images/banners/banner-1-portal.jpg') }}');
            --hero-scrim: linear-gradient(
                95deg,
                rgba(12, 34, 74, 0.92) 0%,
                rgba(15, 52, 108, 0.78) 52%,
                rgba(15, 52, 108, 0.36) 82%,
                rgba(15, 52, 108, 0.16) 100%
            );
            --hero-scrim-mobile: linear-gradient(
                180deg,
                rgba(12, 34, 74, 0.88) 0%,
                rgba(15, 52, 108, 0.80) 100%
            );
            background-color: #0f2754;
            color: #ffffff;
            border-radius: 14px;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(15, 39, 84, 0.12);
        }

        .hero-welcome-card::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: var(--hero-bg-img);
            background-size: cover;
            background-position: center center;
            z-index: 0;
            pointer-events: none;
        }

        .hero-welcome-card::after {
            content: "";
            position: absolute;
            inset: 0;
            background: var(--hero-scrim);
            z-index: 1;
            pointer-events: none;
        }

        .hero-welcome-card > * {
            position: relative;
            z-index: 2;
        }

        /* Tema Peranan: Surau & Pengerusi (Gerbang & Laman Surau Putrajaya) */
        body.role-banner-surau .hero-welcome-card {
            --hero-bg-img: url('{{ asset('images/banners/banner-2-agm.jpg') }}');
            --hero-scrim: linear-gradient(
                95deg,
                rgba(15, 23, 42, 0.90) 0%,
                rgba(23, 37, 84, 0.74) 52%,
                rgba(15, 23, 42, 0.30) 82%,
                rgba(15, 23, 42, 0.12) 100%
            );
            --hero-scrim-mobile: linear-gradient(
                180deg,
                rgba(15, 23, 42, 0.86) 0%,
                rgba(23, 37, 84, 0.78) 100%
            );
        }

        /* Tema Peranan: Bendahari & Pemeriksa (Mashrabiya & Kaca Moden Putrajaya) */
        body.role-banner-kewangan .hero-welcome-card {
            --hero-bg-img: url('{{ asset('images/banners/banner-3-kewangan.jpg') }}');
            --hero-scrim: linear-gradient(
                95deg,
                rgba(6, 52, 56, 0.92) 0%,
                rgba(11, 74, 82, 0.76) 52%,
                rgba(6, 52, 56, 0.32) 82%,
                rgba(6, 52, 56, 0.14) 100%
            );
            --hero-scrim-mobile: linear-gradient(
                180deg,
                rgba(6, 52, 56, 0.88) 0%,
                rgba(11, 74, 82, 0.80) 100%
            );
        }

        .hero-shape-1,
        .hero-shape-2 {
            display: none !important;
        }

        .hero-welcome-card h3,
        .hero-welcome-card h4 {
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.22);
        }

        .hero-welcome-card .text-white-50 {
            color: rgba(241, 245, 249, 0.88) !important;
        }

        .hero-welcome-card .badge {
            padding: 0.36rem 0.75rem;
            border-radius: 999px;
            font-weight: 600;
        }

        .hero-welcome-card .badge.bg-white.bg-opacity-25 {
            background-color: rgba(255, 255, 255, 0.16) !important;
            border: 1px solid rgba(255, 255, 255, 0.28);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        @media (max-width: 767.98px) {
            .hero-welcome-card::after {
                background: var(--hero-scrim-mobile);
            }
        }

        /* ── Bar Tindakan & Navigasi Korporat Di Bawah Header ── */
        .page-action-bar {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.65rem 1rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .page-action-bar .btn {
            border-radius: 0.5rem;
            font-size: 0.81rem;
        }

        /* ── Initial Avatar ── */
        .avatar-initial {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: #eff6ff;
            color: #1e40af;
            font-weight: 700;
            font-size: 0.78rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #bfdbfe;
            flex-shrink: 0;
        }

        /* ── KPI Micro Progress Bar ── */
        .kpi-progress {
            height: 4px;
            border-radius: 2px;
            background-color: #f1f5f9;
            overflow: hidden;
            margin-top: 8px;
        }
        .kpi-progress-bar {
            height: 100%;
            border-radius: 2px;
        }

        /* ── Table tweaks ── */
        .table thead th {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            background-color: #f8fafc;
            color: #64748b;
            border-bottom: 2px solid #e2e8f0;
        }
        .table tbody tr:hover { background-color: #f0f9ff; }

        /* ── Badge status ── */
        .badge-status { font-size: 0.74rem; font-weight: 600; padding: 0.3rem 0.65rem; border-radius: 6px; }

        /* ── Section title ── */
        .section-title {
            font-size: 0.70rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 0.75rem;
        }

        /* ── Card polish ── */
        .card { border: 1px solid #e2e8f0; }
        .card-header { border-bottom: 1px solid #e2e8f0; }

        /* ── Stepper (surau tracker) ── */
        .step-connector {
            flex: 1;
            height: 3px;
            background-color: #e2e8f0;
            margin-top: -1.1rem;
        }
        .step-connector.done  { background-color: #22c55e; }
        .step-connector.error { background-color: #ef4444; }

        /* ── Navbar & Dropdown z-index layer fixes ── */
        .navbar {
            position: relative;
            z-index: 1050 !important;
        }
        .dropdown-menu {
            z-index: 1060 !important;
        }

        /* ── Sidebar nav items ── */
        .sidebar-nav-link {
            display: flex;
            align-items: center;
            padding: 0.5rem 0.85rem;
            border-radius: 8px;
            color: #334155;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
            gap: 0.65rem;
        }
        .sidebar-nav-link:hover {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .sidebar-nav-link.active {
            background-color: var(--corp-blue);
            color: #ffffff;
            font-weight: 600;
        }
        .sidebar-nav-link .nav-icon { width: 18px; text-align: center; }

        .sidebar-section-label {
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.10em;
            text-transform: uppercase;
            color: #64748b;
            padding: 0 0.85rem;
            margin-top: 1.25rem;
            margin-bottom: 0.4rem;
        }
    </style>
    @stack('styles')
</head>

@php
    $appLayoutRole = strtolower(
        session('active_role')
        ?? (auth()->check() ? auth()->user()->roles->first()?->slug : null)
        ?? 'pengguna'
    );
    $roleBannerClass = match ($appLayoutRole) {
        'surau', 'pengerusi' => 'role-banner-surau',
        'bendahari', 'pemeriksa' => 'role-banner-kewangan',
        default => 'role-banner-portal',
    };
@endphp

<body class="d-flex flex-column min-vh-100 {{ $roleBannerClass }}">

    {{-- Top Navbar --}}
    @include('layouts.partials.header-dashboard')

    {{-- Main wrapper --}}
    <div class="d-flex flex-grow-1" style="min-height: 0;">

        {{-- Sidebar --}}
        <aside id="app-sidebar">
            @include('layouts.partials.sidebar')
        </aside>

        {{-- Page content --}}
        <main id="app-content">
            @auth
                @if(!request()->routeIs('pertukaran-pentadbir.*'))
                    @php
                        $serahTugasMenungguUser = \App\Models\SurauPertukaranPentadbir::where('kepada_user_id', auth()->id())
                            ->aktif()
                            ->get();
                    @endphp
                    @if($serahTugasMenungguUser->isNotEmpty())
                        @php
                            $senaraiPerananMenunggu = $serahTugasMenungguUser->map(fn ($p) => $p->labelPerananSistem())->unique()->implode(', ');
                        @endphp
                        <div class="container pt-4 pb-0">
                            <div class="alert alert-primary border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0">
                                <span><i class="fa-solid fa-user-shield me-2"></i>Anda mempunyai permintaan serah tugas bagi jawatan <strong>{{ $senaraiPerananMenunggu }}</strong> yang menunggu persetujuan.</span>
                                <a href="{{ route('pertukaran-pentadbir.index') }}" class="btn btn-sm btn-primary fw-semibold">Lihat &amp; Setuju Terima</a>
                            </div>
                        </div>
                    @endif
                @endif
            @endauth
            @yield('content')
        </main>

    </div>

    {{-- Footer --}}
    @include('layouts.partials.footer')

    {{-- Modal Pop-up Onboarding Spesimen Tandatangan (Jika Belum Ada) --}}
    @include('layouts.partials.modal-tandatangan-onboarding')

    @stack('scripts')

</body>
</html>