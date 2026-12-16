@extends('layouts.auth')

@section('title', 'Mohon Semula Pautan Pengaktifan - Portal Pengurusan Surau Putrajaya (JAWI)')

@section('content')
<div class="container py-3">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">

            {{-- Logo & Tajuk --}}
            <div class="text-center mb-4">
                <a href="{{ route('portal') }}" class="text-decoration-none d-inline-block">
                    <img src="{{ asset('images/logo-jawi.webp') }}" alt="Logo JAWI" class="img-fluid mb-2" style="max-height: 82px; width: auto;">
                    <h6 class="fw-bold mt-2 mb-1 text-uppercase" style="color: #1e3a8a; line-height: 1.35; letter-spacing: 0.02em;">
                        Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya
                    </h6>
                </a>
                <p class="text-muted small mb-0">Jabatan Agama Islam Wilayah Persekutuan (JAWI)</p>
            </div>

            {{-- Kad Mohon Semula Pengaktifan --}}
            <div class="auth-card">
                <div class="auth-mini-banner">
                    <img src="{{ asset('images/banners/banner-1-portal.jpg') }}" alt="" class="auth-banner-img">
                    <div class="auth-banner-scrim"></div>
                    <div class="auth-banner-inner d-flex align-items-center gap-3">
                        <span class="auth-icon-glass">
                            <i class="fa-solid fa-envelope-open-text"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-bold text-white">Mohon Pautan Pengaktifan Baharu</h6>
                            <small style="color: rgba(226, 232, 240, 0.88); font-size: 0.76rem;">Untuk akaun baharu atau pautan tamat tempoh</small>
                        </div>
                    </div>
                </div>

                <div class="p-4">

                    @if (session('status'))
                        <div class="alert alert-success py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-circle-check me-1"></i> {{ session('status') }}
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="alert alert-warning py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-clock me-1"></i> {{ session('warning') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger py-2 small rounded-3 mb-3">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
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

                    <p class="small text-muted mb-3" style="line-height: 1.55;">
                        Masukkan alamat e-mel dan No. Kad Pengenalan yang didaftarkan. Sistem akan menjana pautan pengaktifan baharu yang sah selama <strong>7 hari</strong> dan menghantarnya ke e-mel anda.
                    </p>

                    <form action="{{ route('account.activate.resend.send') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="inputResendEmail" class="form-label fw-semibold small text-dark">
                                Alamat E-mel Berdaftar <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="fa-solid fa-envelope"></i>
                                </span>
                                <input
                                    type="email"
                                    id="inputResendEmail"
                                    name="email"
                                    value="{{ old('email') }}"
                                    class="form-control @error('email') is-invalid @enderror"
                                    placeholder="nama@contoh.com"
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="inputResendIc" class="form-label fw-semibold small text-dark">
                                No. Kad Pengenalan <span class="text-muted fw-normal">(jika didaftarkan)</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="fa-solid fa-id-card"></i>
                                </span>
                                <input
                                    type="text"
                                    id="inputResendIc"
                                    name="no_kad_pengenalan"
                                    value="{{ old('no_kad_pengenalan') }}"
                                    inputmode="numeric"
                                    maxlength="12"
                                    class="form-control font-monospace @error('no_kad_pengenalan') is-invalid @enderror"
                                    placeholder="12 digit tanpa sengkang (-)"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 12);"
                                >
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.74rem;">
                                Wajib diisi bagi akaun Pentadbir Surau, Bendahari, Pengerusi &amp; Pemeriksa Kira-Kira.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-auth-primary w-100 py-2 shadow-sm">
                            <i class="fa-solid fa-paper-plane me-2"></i>Hantar Semula Pautan Pengaktifan
                        </button>
                    </form>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 px-1">
                <a href="{{ route('login') }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Log Masuk
                </a>
                <a href="{{ route('portal') }}" class="text-decoration-none small fw-semibold" style="color: #0284c7;">
                    Portal Awam
                </a>
            </div>

        </div>
    </div>
</div>
@endsection
