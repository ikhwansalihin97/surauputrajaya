@extends('layouts.portal')

@section('content')

<style>
    .hero-carousel-wrap {
        position: relative;
        overflow: hidden;
        background-color: #0f2754;
    }

    .custom-carousel-item {
        position: relative;
        min-height: 475px;
        background-size: cover;
        background-position: center center;
        background-repeat: no-repeat;
        overflow: hidden;
    }

    .custom-carousel-item .hero-bg-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center center;
        transform: scale(1.03);
        transition: transform 6s ease-out;
        z-index: 0;
    }

    .custom-carousel-item.active .hero-bg-img {
        transform: scale(1);
    }

    .custom-carousel-item .hero-scrim {
        position: absolute;
        inset: 0;
        z-index: 1;
    }

    .hero-scrim-1 {
        background: linear-gradient(
            95deg,
            rgba(12, 34, 74, 0.90) 0%,
            rgba(15, 52, 108, 0.72) 44%,
            rgba(15, 52, 108, 0.22) 72%,
            rgba(15, 52, 108, 0.05) 100%
        );
    }

    .hero-scrim-2 {
        background: linear-gradient(
            95deg,
            rgba(15, 23, 42, 0.88) 0%,
            rgba(23, 37, 84, 0.68) 44%,
            rgba(15, 23, 42, 0.18) 72%,
            rgba(15, 23, 42, 0.04) 100%
        );
    }

    .hero-scrim-3 {
        background: linear-gradient(
            95deg,
            rgba(6, 52, 56, 0.90) 0%,
            rgba(11, 74, 82, 0.70) 44%,
            rgba(6, 52, 56, 0.18) 72%,
            rgba(6, 52, 56, 0.04) 100%
        );
    }

    .custom-carousel-item .hero-content {
        position: relative;
        z-index: 2;
        min-height: 475px;
    }

    .hero-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.42rem 0.9rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.30);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: #ffffff;
    }

    .hero-title {
        text-shadow: 0 2px 16px rgba(0, 0, 0, 0.22);
        line-height: 1.16;
    }

    .hero-lead {
        color: rgba(241, 245, 249, 0.94);
        font-size: 1.05rem;
        line-height: 1.65;
        text-shadow: 0 1px 10px rgba(0, 0, 0, 0.2);
    }

    .hero-feature-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: rgba(241, 245, 249, 0.92);
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(6px);
        padding: 0.3rem 0.75rem;
        border-radius: 999px;
    }

    .btn-hero-glass {
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.45);
        backdrop-filter: blur(8px);
        transition: all 0.2s ease;
    }

    .btn-hero-glass:hover {
        background: rgba(255, 255, 255, 0.26);
        border-color: rgba(255, 255, 255, 0.75);
        color: #ffffff;
    }

    /* Penunjuk slaid moden berbentuk kapsul */
    #corporateCarousel .carousel-indicators {
        margin-bottom: 1.15rem;
        gap: 0.45rem;
    }

    #corporateCarousel .carousel-indicators [data-bs-target] {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        border: 0;
        background-color: rgba(255, 255, 255, 0.48);
        opacity: 1;
        transition: width 0.3s ease, background-color 0.3s ease;
    }

    #corporateCarousel .carousel-indicators .active {
        width: 30px;
        background-color: #ffffff;
    }

    /* Butang anak panah bulat lutsinar */
    #corporateCarousel .carousel-control-prev,
    #corporateCarousel .carousel-control-next {
        width: 56px;
        opacity: 0.85;
        z-index: 4;
    }

    #corporateCarousel .carousel-nav-circle {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(15, 23, 42, 0.35);
        border: 1px solid rgba(255, 255, 255, 0.32);
        backdrop-filter: blur(8px);
        color: #ffffff;
        transition: background-color 0.2s ease, transform 0.2s ease;
    }

    #corporateCarousel .carousel-control-prev:hover .carousel-nav-circle,
    #corporateCarousel .carousel-control-next:hover .carousel-nav-circle {
        background: rgba(15, 23, 42, 0.62);
        transform: scale(1.06);
    }

    .portal-hover-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .portal-hover-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08) !important;
    }

    /* ── Gaya Seksyen Modul Korporat ── */
    .modul-section-wrap {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    }

    .modul-accent-line {
        width: 48px;
        height: 3px;
        border-radius: 999px;
        background: linear-gradient(90deg, #1e3a8a 0%, #0284c7 100%);
    }

    .modul-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.9rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }

    .modul-corp-card:hover {
        transform: translateY(-4px);
        border-color: #93c5fd;
        box-shadow: 0 16px 32px rgba(30, 58, 138, 0.09);
    }

    .modul-icon-wrap {
        width: 48px;
        height: 48px;
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        transition: transform 0.2s ease;
    }

    .modul-corp-card:hover .modul-icon-wrap {
        transform: scale(1.05);
    }

    .modul-num-badge {
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: #94a3b8;
        font-variant-numeric: tabular-nums;
    }

    .modul-checklist {
        list-style: none;
        padding-left: 0;
        margin-bottom: 0;
    }

    .modul-checklist li {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        font-size: 0.82rem;
        color: #475569;
        line-height: 1.45;
    }

    .modul-checklist li + li {
        margin-top: 0.4rem;
    }

    .modul-checklist i {
        color: #0284c7;
        font-size: 0.72rem;
        margin-top: 0.28rem;
        flex-shrink: 0;
    }

    .modul-card-footer {
        border-top: 1px solid #f1f5f9;
        padding-top: 0.85rem;
        margin-top: 1.15rem;
    }

    .modul-action-link {
        font-size: 0.82rem;
        font-weight: 600;
        color: #1e40af;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        transition: gap 0.18s ease, color 0.18s ease;
    }

    .modul-action-link:hover {
        color: #0284c7;
        gap: 0.55rem;
    }

    .step-number-circle {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.9rem;
    }

    @media (max-width: 767.98px) {
        .custom-carousel-item,
        .custom-carousel-item .hero-content {
            min-height: 420px;
        }
        .hero-scrim-1 {
            background: linear-gradient(180deg, rgba(12, 34, 74, 0.82) 0%, rgba(12, 34, 74, 0.72) 100%);
        }
        .hero-scrim-2 {
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.82) 0%, rgba(23, 37, 84, 0.72) 100%);
        }
        .hero-scrim-3 {
            background: linear-gradient(180deg, rgba(6, 52, 56, 0.84) 0%, rgba(11, 74, 82, 0.74) 100%);
        }
        .custom-carousel-item h1 {
            font-size: 1.75rem;
        }
        .hero-lead {
            font-size: 0.95rem;
        }
        #corporateCarousel .carousel-control-prev,
        #corporateCarousel .carousel-control-next {
            display: none;
        }
    }
</style>

{{-- ── 1. HERO BANNER CAROUSEL ── --}}
<div id="corporateCarousel" class="carousel slide carousel-fade hero-carousel-wrap shadow-sm" data-bs-ride="carousel" data-bs-interval="6500">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#corporateCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slaid 1: Portal Pengurusan Surau Putrajaya"></button>
        <button type="button" data-bs-target="#corporateCarousel" data-bs-slide-to="1" aria-label="Slaid 2: Pengurusan Mesyuarat Agung Tahunan"></button>
        <button type="button" data-bs-target="#corporateCarousel" data-bs-slide-to="2" aria-label="Slaid 3: Tadbir Urus Kewangan Telus dan Diaudit"></button>
    </div>

    <div class="carousel-inner">
        {{-- Slaid 1: Pengenalan & Akses Utama --}}
        <div class="carousel-item active custom-carousel-item text-white">
            <img src="{{ asset('images/banners/banner-1-portal.jpg') }}"
                 alt="Pemandangan seni bina masjid dan tasik Putrajaya"
                 class="hero-bg-img">
            <div class="hero-scrim hero-scrim-1"></div>

            <div class="container hero-content d-flex align-items-center py-5">
                <div class="px-2 px-md-4" style="max-width: 650px;">
                    <span class="hero-eyebrow mb-3">
                        <i class="fa-solid fa-kaaba"></i> Jabatan Agama Islam Wilayah Persekutuan (JAWI)
                    </span>
                    <h1 class="display-5 fw-bold hero-title mb-3">Portal Pengurusan Surau Putrajaya</h1>
                    <p class="hero-lead mb-0">
                        Platform digital bersepadu bagi Pendaftaran Surau Baharu, Pengurusan Mesyuarat Agung Tahunan (AGM), Pentauliahan AJK, dan Tadbir Urus Kewangan Surau di Wilayah Persekutuan Putrajaya.
                    </p>
                    {{-- Butang CTA Slaid 1 (Disembunyikan)
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2 rounded-3" style="color: #1e40af;">
                                <i class="fa-solid fa-gauge-high me-1"></i> Ke Dashboard Saya
                            </a>
                            @if(\App\Models\Surau::adaDataDirektori())
                                <a href="{{ route('portal.direktori') }}" class="btn btn-hero-glass btn-lg fw-semibold px-4 py-2 rounded-3">
                                    <i class="fa-solid fa-book-atlas me-1"></i> Direktori Surau
                                </a>
                            @endif
                        @else
                            <a href="{{ route('permohonan.form') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2 rounded-3" style="color: #1e40af;">
                                <i class="fa-solid fa-file-signature me-1"></i> Pendaftaran Surau Baharu
                            </a>
                            <button type="button" class="btn btn-hero-glass btn-lg fw-semibold px-4 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#modalSemakanHeader">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> Semak Status
                            </button>
                            <a href="{{ route('login') }}" class="btn btn-warning btn-lg shadow fw-bold px-4 py-2 rounded-3 text-dark">
                                <i class="fa-solid fa-right-to-bracket me-1"></i> Log Masuk
                            </a>
                        @endauth
                    </div>
                    --}}
                </div>
            </div>
        </div>

        {{-- Slaid 2: Mesyuarat AGM & Pentauliahan AJK --}}
        <div class="carousel-item custom-carousel-item text-white">
            <img src="{{ asset('images/banners/banner-2-agm.jpg') }}"
                 alt="Seni bina gerbang dan laman surau Putrajaya"
                 class="hero-bg-img">
            <div class="hero-scrim hero-scrim-2"></div>

            <div class="container hero-content d-flex align-items-center py-5">
                <div class="px-2 px-md-4" style="max-width: 650px;">
                    <span class="hero-eyebrow mb-3">
                        <i class="fa-solid fa-people-roof"></i> Modul AGM &amp; Pentauliahan Digital
                    </span>
                    <h1 class="display-5 fw-bold hero-title mb-3">Pengurusan Mesyuarat Agung Tahunan (AGM)</h1>
                    <p class="hero-lead mb-3">
                        Rekod sesi 2 tahun, jemputan e-mel, pendaftaran kehadiran digital, pelantikan AJK sah, pengesahan JAWI, serta janaan Surat Pentauliahan &amp; serah tugas Pentadbir secara automatik.
                    </p>
                    <div class="d-flex flex-wrap gap-2 mb-0">
                        <span class="hero-feature-pill"><i class="fa-solid fa-check text-info"></i> Sesi 2 Tahun</span>
                        <span class="hero-feature-pill"><i class="fa-solid fa-check text-info"></i> Kehadiran &amp; AJK Sah</span>
                        <span class="hero-feature-pill"><i class="fa-solid fa-check text-info"></i> Surat Pentauliahan PDF</span>
                    </div>
                    {{-- Butang CTA Slaid 2 (Disembunyikan)
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2 rounded-3 mt-4" style="color: #1e40af;">
                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> {{ auth()->check() ? 'Buka Dashboard' : 'Akses Modul AGM' }}
                    </a>
                    --}}
                </div>
            </div>
        </div>

        {{-- Slaid 3: Kewangan Pintar, Pengesahan & Audit Dwi-Pemeriksa --}}
        <div class="carousel-item custom-carousel-item text-white">
            <img src="{{ asset('images/banners/banner-3-kewangan.jpg') }}"
                 alt="Seni bina moden mashrabiya dan kaca Islamik Putrajaya"
                 class="hero-bg-img">
            <div class="hero-scrim hero-scrim-3"></div>

            <div class="container hero-content d-flex align-items-center py-5">
                <div class="px-2 px-md-4" style="max-width: 650px;">
                    <span class="hero-eyebrow mb-3">
                        <i class="fa-solid fa-shield-halved"></i> Kewangan Pintar &amp; Pengauditan Dwi-Pemeriksa
                    </span>
                    <h1 class="display-5 fw-bold hero-title mb-3">Tadbir Urus Kewangan Telus &amp; Diaudit</h1>
                    <p class="hero-lead mb-3">
                        Lejar tunai harian &amp; bulanan, padanan penyata bank 12 bulan, pengesahan Pengerusi, audit Dwi-Pemeriksa Kira-Kira serta tandatangan digital rasmi.
                    </p>
                    <div class="d-flex flex-wrap gap-2 mb-0">
                        <span class="hero-feature-pill"><i class="fa-solid fa-check" style="color: #5eead4;"></i> Lejar Tunai &amp; Bank</span>
                        <span class="hero-feature-pill"><i class="fa-solid fa-check" style="color: #5eead4;"></i> Pengesahan Pengerusi</span>
                        <span class="hero-feature-pill"><i class="fa-solid fa-check" style="color: #5eead4;"></i> Audit Dwi-Pemeriksa</span>
                    </div>
                    {{-- Butang CTA Slaid 3 (Disembunyikan)
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2 rounded-3 mt-4" style="color: #065f46;">
                        <i class="fa-solid fa-wallet me-1"></i> {{ auth()->check() ? 'Buka Dashboard' : 'Log Masuk Akaun Pegawai' }}
                    </a>
                    --}}
                </div>
            </div>
        </div>
    </div>

    <button class="carousel-control-prev" type="button" data-bs-target="#corporateCarousel" data-bs-slide="prev" aria-label="Slaid sebelum">
        <span class="carousel-nav-circle">
            <i class="fa-solid fa-chevron-left"></i>
        </span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#corporateCarousel" data-bs-slide="next" aria-label="Slaid seterusnya">
        <span class="carousel-nav-circle">
            <i class="fa-solid fa-chevron-right"></i>
        </span>
    </button>
</div>

{{-- ── 2. MODUL & FUNGSI TERKINI SISTEM (6 KAD KORPORAT 3x2) ── --}}
<section id="modul" class="modul-section-wrap py-5" style="scroll-margin-top: 72px;">
    <div class="container py-2">
        {{-- Kepala Seksyen Gaya Editorial Korporat --}}
        <div class="row align-items-end justify-content-between mb-5 g-3">
            <div class="col-lg-6">
                <div class="text-uppercase fw-bold small mb-2" style="letter-spacing: 0.09em; color: #0284c7; font-size: 0.75rem;">
                    <i class="fa-solid fa-layer-group me-1"></i> Keupayaan Platform
                </div>
                <h2 class="fw-bold text-dark mb-2">Modul &amp; Fungsi Terkini Sistem</h2>
                <div class="modul-accent-line"></div>
            </div>
            <div class="col-lg-5">
                <p class="text-muted small mb-0" style="line-height: 1.65;">
                    Enam modul utama yang direka khusus untuk menyokong keseluruhan kitaran tadbir urus surau secara digital di bawah seliaan Jabatan Agama Islam Wilayah Persekutuan (JAWI).
                </p>
            </div>
        </div>

        <div class="row g-4">
            {{-- 01: Pendaftaran Surau Baharu --}}
            <div class="col-md-6 col-lg-4">
                <div class="modul-corp-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="modul-icon-wrap" style="background-color: #eff6ff; color: #1e3a8a;">
                                <i class="fa-solid fa-file-signature"></i>
                            </div>
                            <span class="modul-num-badge">01</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" style="font-size: 1.05rem;">Pendaftaran Surau Baharu</h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6;">
                            Permohonan pendaftaran surau secara dalam talian dengan aliran semakan berperingkat yang telus.
                        </p>
                        <ul class="modul-checklist">
                            <li><i class="fa-solid fa-check"></i><span>Simpan draf &amp; muat naik dokumen sokongan</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Semakan Kariah Masjid &amp; temujanji lawatan tapak</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Semakan status pantas guna nombor rujukan</span></li>
                        </ul>
                    </div>
                    <div class="modul-card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted fw-medium">Perkhidmatan Awam</span>
                        @guest
                            <a href="{{ route('permohonan.form') }}" class="modul-action-link">
                                Mohon Sekarang <i class="fa-solid fa-arrow-right fa-xs"></i>
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="modul-action-link">
                                Ke Dashboard <i class="fa-solid fa-arrow-right fa-xs"></i>
                            </a>
                        @endguest
                    </div>
                </div>
            </div>

            {{-- 02: Mesyuarat Agung Tahunan (AGM) --}}
            <div class="col-md-6 col-lg-4">
                <div class="modul-corp-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="modul-icon-wrap" style="background-color: #f0f9ff; color: #0369a1;">
                                <i class="fa-solid fa-people-roof"></i>
                            </div>
                            <span class="modul-num-badge">02</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" style="font-size: 1.05rem;">Mesyuarat Agung Tahunan (AGM)</h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6;">
                            Pengurusan menyeluruh Sesi AGM 2 tahun (Bil. 1 &amp; Bil. 2) mengikut tatacara rasmi JAWI.
                        </p>
                        <ul class="modul-checklist">
                            <li><i class="fa-solid fa-check"></i><span>Jemputan e-mel &amp; pendaftaran kehadiran kariah</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Pelantikan AJK sah berpandukan rekod kehadiran</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Muat naik minit &amp; pengesahan oleh JAWI</span></li>
                        </ul>
                    </div>
                    <div class="modul-card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted fw-medium">Pentadbir Surau</span>
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="modul-action-link">
                            {{ auth()->check() ? 'Buka Modul' : 'Log Masuk' }} <i class="fa-solid fa-arrow-right fa-xs"></i>
                        </a>
                    </div>
                </div>
            </div>

            {{-- 03: Surat Pentauliahan & Serah Tugas --}}
            <div class="col-md-6 col-lg-4">
                <div class="modul-corp-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="modul-icon-wrap" style="background-color: #eff6ff; color: #1d4ed8;">
                                <i class="fa-solid fa-award"></i>
                            </div>
                            <span class="modul-num-badge">03</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" style="font-size: 1.05rem;">Surat Pentauliahan &amp; Serah Tugas</h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6;">
                            Pengeluaran dokumen pentauliahan rasmi dan peralihan pentadbiran surau secara sistematik.
                        </p>
                        <ul class="modul-checklist">
                            <li><i class="fa-solid fa-check"></i><span>Janaan Surat Pentauliahan AJK secara digital</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Aliran serah tugas Pentadbir Surau teratur</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Penciptaan automatik akaun pegawai kewangan</span></li>
                        </ul>
                    </div>
                    <div class="modul-card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted fw-medium">Pengesahan JAWI</span>
                        <span class="small fw-semibold" style="color: #0369a1;">
                            <i class="fa-solid fa-certificate me-1"></i> Dokumen Rasmi
                        </span>
                    </div>
                </div>
            </div>

            {{-- 04: Kewangan Pintar & Lejar Tunai --}}
            <div class="col-md-6 col-lg-4">
                <div class="modul-corp-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="modul-icon-wrap" style="background-color: #f0fdfa; color: #0f766e;">
                                <i class="fa-solid fa-wallet"></i>
                            </div>
                            <span class="modul-num-badge">04</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" style="font-size: 1.05rem;">Kewangan Pintar &amp; Lejar Tunai</h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6;">
                            Rekod perakaunan surau yang teratur bagi memastikan kawalan tunai dan bank sentiasa tepat.
                        </p>
                        <ul class="modul-checklist">
                            <li><i class="fa-solid fa-check"></i><span>Lejar transaksi tunai &amp; bank harian/bulanan</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Padanan penyata bank 12 bulan &amp; kiraan varians</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Janaan laporan aliran tunai &amp; penyata PDF</span></li>
                        </ul>
                    </div>
                    <div class="modul-card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted fw-medium">Bendahari Surau</span>
                        <span class="small fw-semibold" style="color: #0f766e;">
                            <i class="fa-solid fa-file-invoice-dollar me-1"></i> Penyata PDF
                        </span>
                    </div>
                </div>
            </div>

            {{-- 05: Pengesahan Pengerusi & Audit Dwi-Pemeriksa --}}
            <div class="col-md-6 col-lg-4">
                <div class="modul-corp-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="modul-icon-wrap" style="background-color: #f1f5f9; color: #1e3a8a;">
                                <i class="fa-solid fa-clipboard-check"></i>
                            </div>
                            <span class="modul-num-badge">05</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" style="font-size: 1.05rem;">Pengesahan &amp; Audit Dwi-Pemeriksa</h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6;">
                            Semakan berlapis oleh Pengerusi dan dua Pemeriksa Kira-Kira bebas bagi ketelusan kewangan.
                        </p>
                        <ul class="modul-checklist">
                            <li><i class="fa-solid fa-check"></i><span>Pengesahan aliran tunai bulanan oleh Pengerusi</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Pengauditan bebas oleh 2 Pemeriksa Kira-Kira</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Tandatangan digital Laporan Kewangan AGM Bil. 2</span></li>
                        </ul>
                    </div>
                    <div class="modul-card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted fw-medium">Pengerusi &amp; Pemeriksa</span>
                        <span class="small fw-semibold" style="color: #1e3a8a;">
                            <i class="fa-solid fa-shield-halved me-1"></i> Diaudit Digital
                        </span>
                    </div>
                </div>
            </div>

            {{-- 06: Direktori Surau Berdaftar Putrajaya --}}
            <div class="col-md-6 col-lg-4">
                <div class="modul-corp-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="modul-icon-wrap" style="background-color: #f0f9ff; color: #0284c7;">
                                <i class="fa-solid fa-book-atlas"></i>
                            </div>
                            <span class="modul-num-badge">06</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" style="font-size: 1.05rem;">Direktori Surau Berdaftar</h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6;">
                            Rujukan awam senarai Surau Jumaat dan Surau Komuniti berdaftar di seluruh Putrajaya.
                        </p>
                        <ul class="modul-checklist">
                            <li><i class="fa-solid fa-check"></i><span>Carian pantas mengikut nama surau &amp; kawasan</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Tapisan mengikut kariah masjid &amp; kategori</span></li>
                            <li><i class="fa-solid fa-check"></i><span>Maklumat hubungan &amp; pautan arah Google Maps</span></li>
                        </ul>
                    </div>
                    <div class="modul-card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted fw-medium">Rujukan Komuniti</span>
                        @if(\App\Models\Surau::adaDataDirektori())
                            <a href="{{ route('portal.direktori') }}" class="modul-action-link">
                                Lihat Direktori <i class="fa-solid fa-arrow-right fa-xs"></i>
                            </a>
                        @else
                            <a href="{{ route('portal.hubungi') }}" class="modul-action-link">
                                Senarai Kariah <i class="fa-solid fa-arrow-right fa-xs"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── 3. ALIRAN TADBIR URUS DIGITAL (Disembunyikan) ──
<div id="aliran" class="py-5 bg-white border-top border-bottom" style="scroll-margin-top: 72px;">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge bg-info bg-opacity-10 text-info px-3 py-1.5 mb-2 fw-semibold">
                <i class="fa-solid fa-diagram-project me-1"></i> KITARAN PENGURUSAN
            </span>
            <h3 class="fw-bold text-dark mb-2">Aliran Tadbir Urus Surau Secara Digital</h3>
            <p class="text-muted small mx-auto mb-0" style="max-width: 600px;">
                Setiap langkah dari pendaftaran sehingga pembentangan penyata kewangan diaudit direkodkan secara bersepadu dan telus.
            </p>
        </div>

        <div class="row g-3 text-center">
            <div class="col-md-6 col-lg-3">
                <div class="p-4 rounded-3 bg-light border h-100">
                    <div class="step-number-circle bg-primary text-white mb-3 shadow-sm">1</div>
                    <h6 class="fw-bold text-dark">Pendaftaran &amp; Semakan</h6>
                    <p class="text-muted small mb-0">Pemohon menghantar pendaftaran surau baharu untuk semakan kariah Masjid dan kelulusan JAWI.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-4 rounded-3 bg-light border h-100">
                    <div class="step-number-circle bg-info text-white mb-3 shadow-sm">2</div>
                    <h6 class="fw-bold text-dark">AGM Bil. 1 &amp; Pentauliahan</h6>
                    <p class="text-muted small mb-0">Surau mengadakan AGM Bil. 1, melantik AJK, mendapat pengesahan JAWI serta Surat Pentauliahan rasmi.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-4 rounded-3 bg-light border h-100">
                    <div class="step-number-circle bg-success text-white mb-3 shadow-sm">3</div>
                    <h6 class="fw-bold text-dark">Lejar &amp; Pengesahan Bulanan</h6>
                    <p class="text-muted small mb-0">Bendahari merekod lejar tunai &amp; penyata bank bulanan untuk semakan dan pengesahan Pengerusi Surau.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-4 rounded-3 bg-light border h-100">
                    <div class="step-number-circle bg-warning text-dark mb-3 shadow-sm">4</div>
                    <h6 class="fw-bold text-dark">Pengauditan Dwi-Pemeriksa &amp; Mesyuarat AGM</h6>
                    <p class="text-muted small mb-0">Pemeriksa Kira-Kira 1 &amp; 2 mengaudit penyata tahunan untuk dijana sebagai Laporan Kewangan Rasmi AGM.</p>
                </div>
            </div>
        </div>
    </div>
</div>
--}}

{{-- ── 4. EKOSISTEM PERANAN PENGGUNA (Disembunyikan) ──
<div id="peranan" class="container py-5" style="scroll-margin-top: 72px;">
    <div class="text-center mb-4">
        <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-1.5 mb-2 fw-semibold">
            <i class="fa-solid fa-users-gear me-1"></i> AKSES BERPERANAN
        </span>
        <h3 class="fw-bold text-dark mb-2">Peranan Pengguna Dalam Sistem</h3>
        <p class="text-muted small mx-auto mb-0" style="max-width: 620px;">
            Setiap peringkat jawatankuasa dan pentadbir dilengkapi papan pemuka (<em>dashboard</em>) khusus mengikut bidang kuasa masing-masing.
        </p>
    </div>

    <div class="row g-3 justify-content-center">
        @php
            $perananList = [
                ['ikon' => 'fa-building-columns', 'warna' => '#1e40af', 'bg' => '#eff6ff', 'tajuk' => 'Pentadbir JAWI', 'desc' => 'Kelulusan pendaftaran surau, pengesahan keputusan AGM Bil. 1 & 2, dan pengeluaran surat pentauliahan.'],
                ['ikon' => 'fa-mosque', 'warna' => '#0284c7', 'bg' => '#f0f9ff', 'tajuk' => 'Pentadbir Masjid', 'desc' => 'Semakan dan sokongan permohonan pendaftaran surau baharu di bawah kawasan kariah masjid.'],
                ['ikon' => 'fa-kaaba', 'warna' => '#0ea5e9', 'bg' => '#f0f9ff', 'tajuk' => 'Pentadbir Surau (Setiausaha)', 'desc' => 'Pengurusan profil surau, mesyuarat AGM, jemputan, kehadiran, pelantikan AJK dan penghantaran ke JAWI.'],
                ['ikon' => 'fa-coins', 'warna' => '#16a34a', 'bg' => '#f0fdf4', 'tajuk' => 'Bendahari Surau', 'desc' => 'Pengurusan lejar tunai harian/bulanan, baki awal 1 Jan, penyata bank dan penyediaan penyata tahunan.'],
                ['ikon' => 'fa-stamp', 'warna' => '#d97706', 'bg' => '#fffbeb', 'tajuk' => 'Pengerusi Surau', 'desc' => 'Semakan, pengesahan digital atau kuiri ke atas laporan aliran tunai bulanan serta penyata tahunan.'],
                ['ikon' => 'fa-magnifying-glass-chart', 'warna' => '#7c3aed', 'bg' => '#f5f3ff', 'tajuk' => 'Pemeriksa Kira-Kira (1 & 2)', 'desc' => 'Pengauditan bebas dwi-pemeriksa ke atas penyata tahunan & penyata bank 12 bulan untuk AGM Bil. 2.'],
                ['ikon' => 'fa-user-gear', 'warna' => '#475569', 'bg' => '#f1f5f9', 'tajuk' => 'Pentadbir Sistem', 'desc' => 'Pengurusan akaun pengguna, peranan akses, tetapan keselamatan 2FA, log e-mel dan Audit Trail.'],
            ];
        @endphp

        @foreach($perananList as $p)
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm rounded-3 portal-hover-card">
                    <div class="card-body p-3 text-center">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2.5" style="width: 52px; height: 52px; background-color: {{ $p['bg'] }}; color: {{ $p['warna'] }};">
                            <i class="fa-solid {{ $p['ikon'] }} fa-lg"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">{{ $p['tajuk'] }}</h6>
                        <p class="text-muted small mb-0" style="font-size: 0.8rem;">{{ $p['desc'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
--}}

{{-- ── 6. KOTAK TINDAKAN PANTAS ── --}}
<div class="container pb-4">
    <!-- <div class="card border-0 shadow-sm rounded-4 mt-5 overflow-hidden" style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%);">
        <div class="card-body p-4 p-md-5 text-white d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div>
                <h4 class="fw-bold mb-1">Ingin Mendaftarkan Surau Baharu atau Menyemak Permohonan?</h4>
                <p class="mb-0 small" style="color: #e0f2fe;">
                    Kemukakan pendaftaran surau baharu secara dalam talian atau semak status permohonan sedia ada menggunakan nombor rujukan rasmi anda.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                @guest
                    <a href="{{ route('permohonan.form') }}" class="btn btn-light fw-bold px-4 py-2 shadow-sm" style="color: #1e40af;">
                        <i class="fa-solid fa-file-signature me-1"></i> Pendaftaran Surau Baharu
                    </a>
                    <button type="button" class="btn btn-outline-light fw-semibold px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalSemakanHeader">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Semak Status
                    </button>
                @else
                    <a href="{{ route('dashboard') }}" class="btn btn-light fw-bold px-4 py-2 shadow-sm" style="color: #1e40af;">
                        <i class="fa-solid fa-gauge-high me-1"></i> Ke Dashboard Saya
                    </a>
                @endguest
            </div>
        </div>
    </div> -->
</div>

@endsection
