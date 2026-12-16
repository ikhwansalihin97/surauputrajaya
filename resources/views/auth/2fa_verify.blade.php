@extends('layouts.auth')

@section('title', 'Pengesahan 2FA - Portal Pengurusan Surau Putrajaya (JAWI)')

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

            {{-- Kad Pengesahan 2FA (Seragam Gaya B) --}}
            <div class="auth-card">
                <div class="auth-mini-banner">
                    <img src="{{ asset('images/banners/banner-1-portal.jpg') }}" alt="" class="auth-banner-img">
                    <div class="auth-banner-scrim"></div>
                    <div class="auth-banner-inner d-flex align-items-center gap-3">
                        <span class="auth-icon-glass">
                            <i class="fa-solid fa-shield-halved"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-bold text-white">Pengesahan Dua Faktor (2FA)</h6>
                            <small style="color: rgba(226, 232, 240, 0.88); font-size: 0.76rem;">Google Authenticator &bull; Kod 6 Digit</small>
                        </div>
                    </div>
                </div>

                <div class="p-4 text-center">
                    <p class="text-muted small mb-3" style="line-height: 1.6;">
                        Sila buka aplikasi <strong class="text-dark">Google Authenticator</strong> di telefon bimbit anda dan masukkan 6-digit kod keselamatan semasa.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('2fa.verify') }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <input type="text"
                                   name="one_time_password"
                                   inputmode="numeric"
                                   autocomplete="one-time-code"
                                   class="form-control form-control-lg text-center fw-bold font-monospace auth-otp-input rounded-3"
                                   placeholder="000000"
                                   maxlength="6"
                                   required
                                   autofocus>
                        </div>
                        <button type="submit" class="btn btn-auth-primary w-100 py-2 shadow-sm">
                            <i class="fa-solid fa-check-double me-1"></i> Sahkan Kod 2FA
                        </button>
                    </form>
                </div>
            </div>

            <div class="text-center mt-3">
                <a href="{{ route('portal') }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Portal
                </a>
            </div>

        </div>
    </div>
</div>
@endsection
