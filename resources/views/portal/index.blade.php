@extends('layouts.portal')

@section('content')

<style>
    .custom-carousel-item {
        min-height: 430px;
    }

    .portal-hover-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .portal-hover-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08) !important;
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

    @media (max-width: 768px) {
        .custom-carousel-item {
            min-height: 360px;
        }
        .custom-carousel-item h1 {
            font-size: 1.65rem;
        }
        .custom-carousel-item p {
            font-size: 0.95rem;
        }
    }
</style>

{{-- ── 1. HERO BANNER CAROUSEL ── --}}
<div id="corporateCarousel" class="carousel slide shadow-sm" data-bs-ride="carousel">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#corporateCarousel" data-bs-slide-to="0" class="active"></button>
        <button type="button" data-bs-target="#corporateCarousel" data-bs-slide-to="1"></button>
        <button type="button" data-bs-target="#corporateCarousel" data-bs-slide-to="2"></button>
    </div>

    <div class="carousel-inner">
        {{-- Slaid 1: Pengenalan & Akses Utama --}}
        <div class="carousel-item active custom-carousel-item text-white text-center px-3 py-5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%);">
            <div class="h-100 d-flex flex-column justify-content-center align-items-center py-3">
                <div class="container" style="max-width: 820px;">
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1.5 mb-3 fw-semibold" style="font-size: 0.78rem; letter-spacing: 0.05em;">
                        <i class="fa-solid fa-kaaba me-1"></i> JABATAN AGAMA ISLAM WILAYAH PERSEKUTUAN (JAWI)
                    </span>
                    <h1 class="display-5 fw-bold mb-3">Portal Pengurusan Surau Putrajaya</h1>
                    <p class="lead mb-4" style="color: #e0f2fe;">
                        Platform digital bersepadu bagi Pendaftaran Surau Baharu, Pengurusan Mesyuarat Agung Tahunan (AGM), Pentauliahan AJK, dan Tadbir Urus Kewangan Surau.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2" style="color: #1e40af;">
                                <i class="fa-solid fa-gauge-high me-1"></i> Ke Dashboard Saya
                            </a>
                        @else
                            <a href="{{ route('permohonan.form') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2" style="color: #1e40af;">
                                <i class="fa-solid fa-file-signature me-1"></i> Pendaftaran Surau Baharu
                            </a>
                            <button type="button" class="btn btn-outline-light btn-lg fw-semibold px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalSemakanHeader">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> Semak Status
                            </button>
                            <a href="{{ route('login') }}" class="btn btn-warning btn-lg shadow fw-bold px-4 py-2 text-dark">
                                <i class="fa-solid fa-right-to-bracket me-1"></i> Log Masuk
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        {{-- Slaid 2: Mesyuarat AGM & Pentauliahan AJK --}}
        <div class="carousel-item custom-carousel-item text-white text-center px-3 py-5" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 100%);">
            <div class="h-100 d-flex flex-column justify-content-center align-items-center py-3">
                <div class="container" style="max-width: 820px;">
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1.5 mb-3 fw-semibold" style="font-size: 0.78rem; letter-spacing: 0.05em;">
                        <i class="fa-solid fa-people-roof me-1"></i> MODUL AGM &amp; PENTAULIAHAN DIGITAL
                    </span>
                    <h1 class="display-5 fw-bold mb-3">Pengurusan Mesyuarat Agung Tahunan (AGM)</h1>
                    <p class="lead mb-4" style="color: #e0f2fe;">
                        Rekod sesi 2 tahun, jemputan e-mel, pendaftaran kehadiran digital, pelantikan AJK sah, pengesahan JAWI, serta janaan Surat Pentauliahan &amp; serah tugas Pentadbir secara automatik.
                    </p>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2" style="color: #1e40af;">
                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> {{ auth()->check() ? 'Buka Dashboard' : 'Akses Modul AGM' }}
                    </a>
                </div>
            </div>
        </div>

        {{-- Slaid 3: Kewangan Pintar, Pengesahan & Audit Dwi-Pemeriksa --}}
        <div class="carousel-item custom-carousel-item text-white text-center px-3 py-5" style="background: linear-gradient(135deg, #064e3b 0%, #0284c7 100%);">
            <div class="h-100 d-flex flex-column justify-content-center align-items-center py-3">
                <div class="container" style="max-width: 820px;">
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1.5 mb-3 fw-semibold" style="font-size: 0.78rem; letter-spacing: 0.05em;">
                        <i class="fa-solid fa-shield-halved me-1"></i> KEWANGAN PINTAR  &amp; PENGAUDITAN DWI-PEMERIKSA
                    </span>
                    <h1 class="display-5 fw-bold mb-3">Tadbir Urus Kewangan Telus &amp; Diaudit</h1>
                    <p class="lead mb-4" style="color: #e0f2fe;">
                        Lejar tunai harian &amp; bulanan, padanan penyata bank 12 bulan, pengesahan Pengerusi, audit Dwi-Pemeriksa Kira-Kira, tandatangan digital.
                    </p>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-light btn-lg shadow fw-bold px-4 py-2" style="color: #065f46;">
                        <i class="fa-solid fa-wallet me-1"></i> {{ auth()->check() ? 'Buka Dashboard' : 'Log Masuk Akaun Pegawai' }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <button class="carousel-control-prev" type="button" data-bs-target="#corporateCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#corporateCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>

{{-- ── 2. MODUL & FUNGSI TERKINI SISTEM ── --}}
<div id="modul" class="container py-5" style="scroll-margin-top: 72px;">
    <div class="text-center mb-5">
        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1.5 mb-2 fw-semibold">
            <i class="fa-solid fa-layer-group me-1"></i> KEUPAYAAN PLATFORM
        </span>
        <h2 class="fw-bold text-dark mb-2">Modul &amp; Fungsi Terkini Sistem</h2>
        <p class="text-muted mx-auto mb-0" style="max-width: 660px;">
            Direka khusus untuk menyokong keseluruhan kitaran tadbir urus surau di bawah seliaan Jabatan Agama Islam Wilayah Persekutuan (JAWI).
        </p>
    </div>

    <div class="row g-4">
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 portal-hover-card" style="border-top: 4px solid #1e40af !important;">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #eff6ff; color: #1e40af;">
                        <i class="fa-solid fa-file-signature fa-xl"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Pendaftaran Surau Baharu</h5>
                    <p class="text-muted small mb-0">
                        Permohonan pendaftaran surau dalam talian lengkap dengan fungsi simpan draf, muat naik dokumen sokongan, semakan kariah Masjid, temujanji lawatan tapak dan semakan status menggunakan nombor rujukan.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 portal-hover-card" style="border-top: 4px solid #0284c7 !important;">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #f0f9ff; color: #0284c7;">
                        <i class="fa-solid fa-people-roof fa-xl"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Mesyuarat Agung Tahunan (AGM)</h5>
                    <p class="text-muted small mb-0">
                        Pengurusan penuh Sesi AGM 2 tahun (Bil. 1 &amp; Bil. 2): penghantaran jemputan e-mel, pendaftaran kehadiran ahli kariah, pelantikan AJK berpandukan kehadiran, muat naik minit dan semakan pengesahan JAWI.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 portal-hover-card" style="border-top: 4px solid #0ea5e9 !important;">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #f0f9ff; color: #0ea5e9;">
                        <i class="fa-solid fa-award fa-xl"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Surat Pentauliahan &amp; Serah Tugas</h5>
                    <p class="text-muted small mb-0">
                        Pengeluaran Surat Pentauliahan AJK secara digital selepas pengesahan AGM Bil. 1 oleh JAWI, berserta aliran serah tugas Pentadbir Surau dan penciptaan akaun pegawai kewangan secara automatik.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 portal-hover-card" style="border-top: 4px solid #16a34a !important;">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #f0fdf4; color: #16a34a;">
                        <i class="fa-solid fa-wallet fa-xl"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Kewangan Pintar &amp; Lejar Tunai</h5>
                    <p class="text-muted small mb-0">
                        Rekod transaksi tunai &amp; bank harian/bulanan, tetapan baki pembukaan 1 Januari, muat naik penyata bank bulanan dengan kiraan varians automatik, serta janaan laporan PDF bulanan dan tahunan.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 portal-hover-card" style="border-top: 4px solid #d97706 !important;">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #fffbeb; color: #d97706;">
                        <i class="fa-solid fa-clipboard-check fa-xl"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Pengesahan Pengerusi &amp; Pengauditan Dwi-Pemeriksa</h5>
                    <p class="text-muted small mb-0">
                        Pengesahan aliran tunai bulanan &amp; penyata tahunan oleh Pengerusi Surau, disusuli pengauditan bebas oleh 2 Pemeriksa Kira-Kira lengkap dengan tandatangan digital untuk Laporan Kewangan Diaudit AGM Bil. 2.
                    </p>
                </div>
            </div>
        </div>

        <!-- <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 portal-hover-card" style="border-top: 4px solid #6366f1 !important;">
                <div class="card-body p-4">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #eef2ff; color: #6366f1;">
                        <i class="fa-solid fa-shield-halved fa-xl"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Keselamatan 2FA &amp; Jejak Audit</h5>
                    <p class="text-muted small mb-0">
                        Dilindungi Pengesahan Dua Faktor (Google Authenticator 2FA), penyimpanan tandatangan digital pegawai yang selamat, notifikasi e-mel automatik pada setiap peringkat, dan rekod <em>Audit Trail</em> berpusat.
                    </p>
                </div>
            </div>
        </div> -->
    </div>
</div>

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
