@extends('layouts.auth')

@section('title', 'Log Masuk - Portal Pengurusan Surau Putrajaya (JAWI)')

@section('content')
<div class="container py-3">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">

            {{-- Logo JAWI & Tajuk Sistem --}}
            <div class="text-center mb-4">
                <a href="{{ route('portal') }}" class="text-decoration-none d-inline-block">
                    <img src="{{ asset('images/logo-jawi.webp') }}" alt="Logo JAWI" class="img-fluid mb-2" style="max-height: 82px; width: auto;">
                    <h6 class="fw-bold mt-2 mb-1 text-uppercase" style="color: #1e3a8a; line-height: 1.35; letter-spacing: 0.02em;">
                        Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya
                    </h6>
                </a>
                <p class="text-muted small mb-0">Jabatan Agama Islam Wilayah Persekutuan (JAWI)</p>
            </div>

            {{-- Kad Log Masuk (Gaya B: 1 Kad Tengah + Mini-Banner Putrajaya) --}}
            <div class="auth-card">
                <div class="auth-mini-banner">
                    <img src="{{ asset('images/banners/banner-1-portal.jpg') }}" alt="" class="auth-banner-img">
                    <div class="auth-banner-scrim"></div>
                    <div class="auth-banner-inner d-flex align-items-center gap-3">
                        <span class="auth-icon-glass">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-bold text-white">Log Masuk Akaun</h6>
                            <small style="color: rgba(226, 232, 240, 0.88); font-size: 0.76rem;">Akses Pegawai &amp; Pentadbir Surau</small>
                        </div>
                    </div>
                </div>

                <div class="p-4">
                    @if ($errors->any())
                        <div class="alert alert-danger py-2 rounded-3 mb-3">
                            <ul class="mb-0 small ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="alert alert-success py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-circle-check me-1"></i> {{ session('status') }}
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="alert alert-info py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-circle-info me-1"></i> {{ session('info') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    <form action="{{ route('login.post') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="inputLoginEmail" class="form-label fw-semibold small text-dark">Alamat E-Mel</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email"
                                       id="inputLoginEmail"
                                       name="email"
                                       value="{{ old('email') }}"
                                       class="form-control @error('email') is-invalid @enderror"
                                       placeholder="nama@surau.gov.my"
                                       required
                                       autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="inputLoginPassword" class="form-label fw-semibold small text-dark mb-0">Kata Laluan</label>
                                <a href="{{ route('password.request') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7; font-size: 0.78rem;">
                                    Lupa Kata Laluan?
                                </a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-key"></i></span>
                                <input type="password"
                                       id="inputLoginPassword"
                                       name="password"
                                       class="form-control"
                                       placeholder="••••••••"
                                       required>
                                <button type="button"
                                        class="btn btn-outline-secondary border-start-0"
                                        style="border-color: #dee2e6;"
                                        data-toggle-password="inputLoginPassword"
                                        aria-label="Lihat atau sembunyi kata laluan">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-auth-primary w-100 py-2 shadow-sm">
                            <i class="fa-solid fa-right-to-bracket me-1"></i> Log Masuk
                        </button>

                        <div class="text-center mt-3 pt-2 border-top">
                            <a href="{{ route('account.activate.resend.form') }}" class="text-decoration-none small fw-semibold text-muted">
                                <i class="fa-solid fa-envelope-open-text me-1"></i> Pautan pengaktifan akaun tamat tempoh? <span style="color: #0284c7;">Mohon semula</span>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Pautan Kembali Ke Portal --}}
            <div class="d-flex justify-content-between align-items-center mt-3 px-1">
                <a href="{{ route('portal') }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Portal
                </a>
                <a href="{{ route('permohonan.form') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                    Daftar Surau Baharu <i class="fa-solid fa-arrow-right ms-1 fa-xs"></i>
                </a>
            </div>

        </div>
    </div>
</div>
@endsection
