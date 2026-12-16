@extends('layouts.auth')

@section('title', 'Lupa Kata Laluan - Portal Pengurusan Surau Putrajaya (JAWI)')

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

            {{-- Kad Lupa Kata Laluan (Seragam Gaya B) --}}
            <div class="auth-card">
                <div class="auth-mini-banner">
                    <img src="{{ asset('images/banners/banner-1-portal.jpg') }}" alt="" class="auth-banner-img">
                    <div class="auth-banner-scrim"></div>
                    <div class="auth-banner-inner d-flex align-items-center gap-3">
                        <span class="auth-icon-glass">
                            <i class="fa-solid fa-envelope-open-text"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-bold text-white">Lupa Kata Laluan</h6>
                            <small style="color: rgba(226, 232, 240, 0.88); font-size: 0.76rem;">Hantar pautan tetapan semula ke e-mel</small>
                        </div>
                    </div>
                </div>

                <div class="p-4">
                    <div class="alert py-2 px-3 mb-3 rounded-3" style="background-color: #eff6ff; border: 1px solid #dbeafe;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-circle-info mt-1" style="color: #1e40af;"></i>
                            <div class="small" style="color: #1e3a8a; line-height: 1.55;">
                                Masukkan alamat e-mel akaun berdaftar anda. Sistem akan menghantar pautan tetapan semula kata laluan yang sah selama <strong>60 minit</strong>.
                            </div>
                        </div>
                    </div>

                    @if (session('status'))
                        <div class="alert alert-success py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-circle-check me-1"></i> {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 rounded-3 mb-3">
                            <ul class="mb-0 small ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('password.email') }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label for="inputResetEmail" class="form-label fw-semibold small text-dark">Alamat E-Mel Berdaftar</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email"
                                       id="inputResetEmail"
                                       name="email"
                                       value="{{ old('email') }}"
                                       class="form-control @error('email') is-invalid @enderror"
                                       placeholder="nama@surau.gov.my"
                                       required
                                       autofocus>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-auth-primary w-100 py-2 shadow-sm">
                            <i class="fa-solid fa-paper-plane me-1"></i> Hantar Pautan Tetapan Semula
                        </button>
                    </form>
                </div>
            </div>

            {{-- Pautan Kembali --}}
            <div class="d-flex justify-content-between align-items-center mt-3 px-1">
                <a href="{{ route('login') }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Log Masuk
                </a>
                <a href="{{ route('portal') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                    Halaman Utama <i class="fa-solid fa-arrow-right ms-1 fa-xs"></i>
                </a>
            </div>

        </div>
    </div>
</div>
@endsection
