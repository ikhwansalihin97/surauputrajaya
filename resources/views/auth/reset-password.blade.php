@extends('layouts.auth')

@section('title', 'Tetapkan Semula Kata Laluan - Portal Pengurusan Surau Putrajaya (JAWI)')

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

            {{-- Kad Tetapan Semula Kata Laluan (Seragam Gaya B) --}}
            <div class="auth-card">
                <div class="auth-mini-banner">
                    <img src="{{ asset('images/banners/banner-1-portal.jpg') }}" alt="" class="auth-banner-img">
                    <div class="auth-banner-scrim"></div>
                    <div class="auth-banner-inner d-flex align-items-center gap-3">
                        <span class="auth-icon-glass">
                            <i class="fa-solid fa-key"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-bold text-white">Tetapkan Semula Kata Laluan</h6>
                            <small style="color: rgba(226, 232, 240, 0.88); font-size: 0.76rem;">Cipta kata laluan baharu yang selamat</small>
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

                    <form action="{{ route('password.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">

                        <div class="mb-3">
                            <label for="inputResetFormEmail" class="form-label fw-semibold small text-dark">Alamat E-Mel</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email"
                                       id="inputResetFormEmail"
                                       name="email"
                                       value="{{ old('email', $email) }}"
                                       class="form-control @error('email') is-invalid @enderror"
                                       placeholder="nama@surau.gov.my"
                                       required
                                       {{ $email ? 'readonly' : 'autofocus' }}>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="inputNewPassword" class="form-label fw-semibold small text-dark">Kata Laluan Baharu</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-lock"></i></span>
                                <input type="password"
                                       id="inputNewPassword"
                                       name="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       placeholder="Sekurang-kurangnya 8 aksara"
                                       required
                                       {{ $email ? 'autofocus' : '' }}>
                                <button type="button"
                                        class="btn btn-outline-secondary border-start-0"
                                        style="border-color: #dee2e6;"
                                        data-toggle-password="inputNewPassword"
                                        aria-label="Lihat atau sembunyi kata laluan baharu">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.75rem;">
                                Kata laluan mestilah sekurang-kurangnya 8 aksara.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="inputNewPasswordConfirm" class="form-label fw-semibold small text-dark">Sahkan Kata Laluan Baharu</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-lock-open"></i></span>
                                <input type="password"
                                       id="inputNewPasswordConfirm"
                                       name="password_confirmation"
                                       class="form-control"
                                       placeholder="Taip semula kata laluan baharu"
                                       required>
                                <button type="button"
                                        class="btn btn-outline-secondary border-start-0"
                                        style="border-color: #dee2e6;"
                                        data-toggle-password="inputNewPasswordConfirm"
                                        aria-label="Lihat atau sembunyi pengesahan kata laluan">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-auth-primary w-100 py-2 shadow-sm">
                            <i class="fa-solid fa-circle-check me-1"></i> Simpan Kata Laluan Baharu
                        </button>
                    </form>
                </div>
            </div>

            {{-- Pautan Kembali --}}
            <div class="text-center mt-3">
                <a href="{{ route('login') }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Log Masuk
                </a>
            </div>

        </div>
    </div>
</div>
@endsection
