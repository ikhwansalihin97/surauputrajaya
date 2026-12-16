@extends('layouts.auth')

@section('title', 'Pengaktifan Akaun - Portal Pengurusan Surau Putrajaya (JAWI)')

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

            {{-- Kad Pengaktifan Akaun (Seragam Gaya B) --}}
            <div class="auth-card">
                <div class="auth-mini-banner">
                    <img src="{{ asset('images/banners/banner-1-portal.jpg') }}" alt="" class="auth-banner-img">
                    <div class="auth-banner-scrim"></div>
                    <div class="auth-banner-inner d-flex align-items-center gap-3">
                        <span class="auth-icon-glass">
                            <i class="fa-solid fa-key"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-bold text-white">Pengaktifan Akaun Baharu</h6>
                            <small style="color: rgba(226, 232, 240, 0.88); font-size: 0.76rem;">Tetapkan kata laluan rasmi anda</small>
                        </div>
                    </div>
                </div>

                <div class="p-4">

                    {{-- Salam aluan --}}
                    <div class="alert py-2 px-3 mb-3 rounded-3" style="background-color: #eff6ff; border: 1px solid #dbeafe;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-circle-info mt-1" style="color: #1e40af;"></i>
                            <div class="small" style="color: #1e3a8a; line-height: 1.55;">
                                Assalamu'alaikum, <strong>{{ $user->name }}</strong>.<br>
                                Sila sahkan identiti anda dan tetapkan kata laluan baharu untuk mengaktifkan akaun.
                                @if($user->activation_token_expires_at)
                                    <div class="mt-1 text-muted" style="font-size: 0.72rem;">
                                        <i class="fa-regular fa-clock me-1"></i>Pautan sah sehingga <strong>{{ $user->activation_token_expires_at->translatedFormat('j F Y, g:i A') }}</strong>.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Flash errors --}}
                    @if ($errors->any())
                        <div class="alert alert-danger py-2 rounded-3 mb-3">
                            <ul class="mb-0 small ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Borang --}}
                    <form action="{{ route('account.activate.set', $token) }}" method="POST">
                        @csrf

                        @if($requiresIc ?? false)
                            <div class="mb-3">
                                <label for="inputActivateIc" class="form-label fw-semibold small text-dark">
                                    No. Kad Pengenalan <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="fa-solid fa-id-card"></i>
                                    </span>
                                    <input
                                        type="text"
                                        id="inputActivateIc"
                                        name="no_kad_pengenalan"
                                        value="{{ old('no_kad_pengenalan') }}"
                                        inputmode="numeric"
                                        maxlength="12"
                                        pattern="[0-9]{12}"
                                        class="form-control font-monospace @error('no_kad_pengenalan') is-invalid @enderror"
                                        placeholder="Contoh: 850101145678 (12 digit)"
                                        required
                                        autofocus
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 12);"
                                    >
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.74rem;">
                                    Masukkan 12 digit No. Kad Pengenalan tanpa tanda sengkang (-) untuk pengesahan keselamatan.
                                </div>
                            </div>
                        @else
                            <div class="mb-3">
                                <label for="inputActivateEmail" class="form-label fw-semibold small text-dark">
                                    Alamat E-mel Berdaftar <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="fa-solid fa-envelope"></i>
                                    </span>
                                    <input
                                        type="email"
                                        id="inputActivateEmail"
                                        name="email"
                                        value="{{ old('email') }}"
                                        class="form-control @error('email') is-invalid @enderror"
                                        placeholder="Masukkan alamat e-mel akaun anda"
                                        required
                                        autofocus
                                    >
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.74rem;">
                                    Taip alamat e-mel berdaftar anda untuk mengesahkan pemilikan akaun.
                                </div>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="inputActivatePassword" class="form-label fw-semibold small text-dark">Kata Laluan Baharu</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input
                                    type="password"
                                    id="inputActivatePassword"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    placeholder="Sekurang-kurangnya 8 aksara"
                                    required
                                >
                                <button type="button"
                                        class="btn btn-outline-secondary border-start-0"
                                        style="border-color: #dee2e6;"
                                        data-toggle-password="inputActivatePassword"
                                        aria-label="Lihat atau sembunyi kata laluan baharu">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.75rem;">
                                Kata laluan mestilah sekurang-kurangnya 8 aksara.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="inputActivatePasswordConfirm" class="form-label fw-semibold small text-dark">Sahkan Kata Laluan</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="fa-solid fa-lock-open"></i>
                                </span>
                                <input
                                    type="password"
                                    id="inputActivatePasswordConfirm"
                                    name="password_confirmation"
                                    class="form-control"
                                    placeholder="Taip semula kata laluan"
                                    required
                                >
                                <button type="button"
                                        class="btn btn-outline-secondary border-start-0"
                                        style="border-color: #dee2e6;"
                                        data-toggle-password="inputActivatePasswordConfirm"
                                        aria-label="Lihat atau sembunyi pengesahan kata laluan">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-auth-primary w-100 py-2 shadow-sm">
                            <i class="fa-solid fa-right-to-bracket me-2"></i>Aktifkan Akaun &amp; Log Masuk
                        </button>
                    </form>

                </div>
            </div>

            {{-- Pautan Kembali --}}
            <div class="text-center mt-3">
                <a href="{{ route('portal') }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Portal
                </a>
            </div>

        </div>
    </div>
</div>
@endsection
