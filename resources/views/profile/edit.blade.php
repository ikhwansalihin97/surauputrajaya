@extends('layouts.app')

@section('content')
@php
    $openTandatanganTab = session()->has('tandatangan_success')
        || $errors->has('tandatangan_lukisan')
        || $errors->has('tandatangan_fail')
        || $errors->has('blok_tandatangan');
@endphp

<style>
    .profil-corp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .profil-tab-nav .nav-link {
        border: none;
        border-bottom: 2px solid transparent;
        color: #64748b;
        font-weight: 600;
        font-size: 0.84rem;
        padding: 0.8rem 0.75rem;
        background: transparent;
        transition: all 0.18s ease;
    }

    .profil-tab-nav .nav-link:hover {
        color: #1e3a8a;
    }

    .profil-tab-nav .nav-link.active {
        color: #1e3a8a;
        border-bottom-color: #1e40af;
        background-color: #f8fbff;
    }
</style>

<div class="container-fluid py-3">

    {{-- =========================================================
        HEADER KORPORAT
    ========================================================== --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 52px; height: 52px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-user-pen fa-lg"></i>
                </div>
                <div>
                    <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                        <i class="fa-solid fa-id-card me-1"></i> PROFIL PENGGUNA
                    </div>
                    <h4 class="fw-bold mb-0 text-white">Kemaskini Profil Saya</h4>
                    <small class="text-white-50">
                        Kemaskini maklumat peribadi, perkhidmatan, kata laluan dan spesimen tandatangan rasmi anda.
                    </small>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show small">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4 align-items-start">

        {{-- =========================================================
            LAJUR KIRI (8 COL): MAKLUMAT PROFIL
        ========================================================== --}}
        <div class="col-lg-8">
            <div class="profil-corp-card">
                <div class="p-4">
                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- MAKLUMAT PERIBADI --}}
                        <div class="mb-3">
                            <div class="fw-bold text-primary border-bottom pb-2 small text-uppercase" style="letter-spacing: 0.03em;">
                                <i class="fa-solid fa-user me-1"></i> Maklumat Peribadi
                            </div>
                        </div>

                        <div class="row g-3 mb-4 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">
                                    Nama Penuh <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="name"
                                       class="form-control form-control-sm @error('name') is-invalid @enderror"
                                       value="{{ old('name', $user->name) }}" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">No. Kad Pengenalan</label>
                                <input type="text" class="form-control form-control-sm bg-light"
                                       value="{{ $user->no_kad_pengenalan }}" disabled>
                            </div>

                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">E-mel / ID Log Masuk</label>
                                <input type="email" class="form-control form-control-sm bg-light"
                                       value="{{ $user->email }}" disabled>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">
                                    No. Telefon Bimbit <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="no_telefon_bimbit"
                                       class="form-control form-control-sm @error('no_telefon_bimbit') is-invalid @enderror"
                                       value="{{ old('no_telefon_bimbit', $user->no_telefon_bimbit) }}" required>
                                @error('no_telefon_bimbit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">No. Telefon Pejabat</label>
                                <input type="text" name="no_telefon_pejabat"
                                       class="form-control form-control-sm @error('no_telefon_pejabat') is-invalid @enderror"
                                       value="{{ old('no_telefon_pejabat', $user->no_telefon_pejabat) }}">
                                @error('no_telefon_pejabat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Sambungan</label>
                                <input type="text" name="sambungan"
                                       class="form-control form-control-sm @error('sambungan') is-invalid @enderror"
                                       value="{{ old('sambungan', $user->sambungan) }}">
                                @error('sambungan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        {{-- MAKLUMAT PERKHIDMATAN --}}
                        <div class="mb-3">
                            <div class="fw-bold text-primary border-bottom pb-2 small text-uppercase" style="letter-spacing: 0.03em;">
                                <i class="fa-solid fa-briefcase me-1"></i> Maklumat Perkhidmatan
                            </div>
                        </div>

                        <div class="row g-3 mb-4 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">
                                    Jawatan <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="jawatan"
                                       class="form-control form-control-sm @error('jawatan') is-invalid @enderror"
                                       value="{{ old('jawatan', $user->jawatan) }}" required>
                                @error('jawatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Gred</label>
                                <input type="text" name="gred"
                                       class="form-control form-control-sm @error('gred') is-invalid @enderror"
                                       value="{{ old('gred', $user->gred) }}">
                                @error('gred') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">Skim Perkhidmatan</label>
                                <input type="text" name="skim_perkhidmatan"
                                       class="form-control form-control-sm @error('skim_perkhidmatan') is-invalid @enderror"
                                       value="{{ old('skim_perkhidmatan', $user->skim_perkhidmatan) }}">
                                @error('skim_perkhidmatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">
                                    Status Perkhidmatan <span class="text-danger">*</span>
                                </label>
                                @php
                                    $statusPerkhidmatan = old('status_perkhidmatan', $user->status_perkhidmatan);
                                @endphp
                                <select name="status_perkhidmatan"
                                        class="form-select form-select-sm @error('status_perkhidmatan') is-invalid @enderror" required>
                                    <option value="">-- Pilih Status --</option>
                                    @foreach(['TETAP' => 'TETAP', 'KONTRAK' => 'KONTRAK', 'SAMBILAN' => 'SAMBILAN', 'LAIN_LAIN' => 'LAIN-LAIN'] as $value => $label)
                                        <option value="{{ $value }}" @selected($statusPerkhidmatan === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('status_perkhidmatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Agensi</label>
                                <input type="text" class="form-control form-control-sm bg-light"
                                       value="{{ $user->agency?->name ?? '-' }}" disabled>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Jabatan / Bahagian</label>
                                <input type="text" class="form-control form-control-sm bg-light"
                                       value="{{ $user->department?->name ?? '-' }}" disabled>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                            <small class="text-muted">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                E-mel, No. KP, agensi dan jabatan hanya boleh dikemaskini oleh pentadbir sistem.
                            </small>
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 shadow-sm" style="background-color: #1e40af; border-color: #1e40af;">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- =========================================================
            LAJUR KANAN (4 COL): RINGKASAN AKAUN + KAD BERTAB
        ========================================================== --}}
        <div class="col-lg-4">

            {{-- KAD 1 (PADAT): PERANAN SISTEM & STATUS 2FA --}}
            <div class="profil-corp-card p-3 px-4 mb-4">
                <div class="fw-bold text-dark small text-uppercase pb-2 mb-3 border-bottom" style="letter-spacing: 0.03em;">
                    <i class="fa-solid fa-user-shield text-primary me-1"></i> Ringkasan Akaun
                </div>

                <div class="mb-3">
                    <div class="text-muted mb-1" style="font-size: 0.72rem; font-weight: 600;">PERANAN SISTEM</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($user->roles as $role)
                            <span class="badge px-2 py-1" style="background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-size: 0.74rem;">
                                {{ $role->name }}
                            </span>
                        @empty
                            <span class="text-muted small">Tiada peranan ditetapkan.</span>
                        @endforelse
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between pt-2 border-top small">
                    <div>
                        <span class="text-muted me-1">2FA:</span>
                        @if($user->google2fa_enabled)
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                <i class="fa-solid fa-shield-halved me-1"></i> Aktif
                            </span>
                        @else
                            <span class="badge bg-warning bg-opacity-10 text-warning-emphasis border border-warning border-opacity-25">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Belum Aktif
                            </span>
                        @endif
                    </div>
                    <a href="{{ route('2fa.setup') }}" class="text-decoration-none fw-semibold" style="color: #0284c7; font-size: 0.78rem;">
                        Urus 2FA &rarr;
                    </a>
                </div>
            </div>

            {{-- KAD 2 (BERTAB): KATA LALUAN & TANDATANGAN SURAT --}}
            <div class="profil-corp-card overflow-hidden" id="tandatangan">
                <ul class="nav nav-tabs nav-fill profil-tab-nav border-bottom" id="profilRightTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button type="button"
                                class="nav-link {{ !$openTandatanganTab ? 'active' : '' }}"
                                id="btnTabKataLaluan"
                                data-bs-toggle="tab"
                                data-bs-target="#tabProfilKataLaluan"
                                role="tab"
                                aria-controls="tabProfilKataLaluan"
                                aria-selected="{{ !$openTandatanganTab ? 'true' : 'false' }}">
                            <i class="fa-solid fa-key me-1"></i> Kata Laluan
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button"
                                class="nav-link {{ $openTandatanganTab ? 'active' : '' }}"
                                id="btnTabTandatangan"
                                data-bs-toggle="tab"
                                data-bs-target="#tabProfilTandatangan"
                                role="tab"
                                aria-controls="tabProfilTandatangan"
                                aria-selected="{{ $openTandatanganTab ? 'true' : 'false' }}">
                            <i class="fa-solid fa-signature me-1"></i> Tandatangan
                            @if($user->tandatangan_path)
                                <i class="fa-solid fa-circle-check text-success ms-1" style="font-size: 0.72rem;" title="Tandatangan tersedia"></i>
                            @endif
                        </button>
                    </li>
                </ul>

                <div class="tab-content p-4">

                    {{-- ── TAB 1: TUKAR KATA LALUAN ── --}}
                    <div class="tab-pane fade {{ !$openTandatanganTab ? 'show active' : '' }}" id="tabProfilKataLaluan" role="tabpanel" aria-labelledby="btnTabKataLaluan">
                        @if(session('password_success'))
                            <div class="alert alert-success border-0 small py-2 mb-3">
                                <i class="fa-solid fa-circle-check me-1"></i> {{ session('password_success') }}
                            </div>
                        @endif

                        <form action="{{ route('profile.password') }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="inputCurrentPwd" class="form-label fw-semibold small">
                                    Kata Laluan Semasa <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <input type="password" id="inputCurrentPwd" name="current_password" autocomplete="current-password"
                                           class="form-control @error('current_password') is-invalid @enderror" required>
                                    <button type="button" class="btn btn-outline-secondary btn-toggle-profil-pwd" data-target="inputCurrentPwd" aria-label="Lihat kata laluan semasa">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="inputNewPwd" class="form-label fw-semibold small">
                                    Kata Laluan Baharu <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <input type="password" id="inputNewPwd" name="password" autocomplete="new-password" minlength="8"
                                           class="form-control @error('password') is-invalid @enderror" placeholder="Min. 8 aksara" required>
                                    <button type="button" class="btn btn-outline-secondary btn-toggle-profil-pwd" data-target="inputNewPwd" aria-label="Lihat kata laluan baharu">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="inputConfirmPwd" class="form-label fw-semibold small">
                                    Sahkan Kata Laluan Baharu <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <input type="password" id="inputConfirmPwd" name="password_confirmation" autocomplete="new-password" minlength="8"
                                           class="form-control" placeholder="Taip semula kata laluan" required>
                                    <button type="button" class="btn btn-outline-secondary btn-toggle-profil-pwd" data-target="inputConfirmPwd" aria-label="Lihat pengesahan kata laluan">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold w-100">
                                <i class="fa-solid fa-lock me-1"></i> Tukar Kata Laluan
                            </button>
                        </form>
                    </div>

                    {{-- ── TAB 2: TANDATANGAN SURAT ── --}}
                    <div class="tab-pane fade {{ $openTandatanganTab ? 'show active' : '' }}" id="tabProfilTandatangan" role="tabpanel" aria-labelledby="btnTabTandatangan">
                        <p class="small text-muted mb-3">
                            Digunakan pada surat yang anda luluskan atau hantar melalui sistem (cth. Surat Pentauliahan AJK).
                        </p>

                        @if(session('tandatangan_success'))
                            <div class="alert alert-success border-0 small py-2 mb-3">
                                <i class="fa-solid fa-circle-check me-1"></i> {{ session('tandatangan_success') }}
                            </div>
                        @endif
                        @if($errors->has('tandatangan_lukisan') || $errors->has('tandatangan_fail'))
                            <div class="alert alert-danger border-0 small py-2 mb-3">
                                {{ $errors->first('tandatangan_lukisan') ?: $errors->first('tandatangan_fail') }}
                            </div>
                        @endif

                        <form action="{{ route('profile.tandatangan') }}" method="POST" enctype="multipart/form-data" id="formTandatangan">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="tandatangan_lukisan" id="ttdLukisan">

                            @if($user->tandatangan_path)
                                <div class="small fw-semibold mb-1">Tandatangan semasa</div>
                                <div class="border rounded-2 p-2 mb-2 text-center bg-light">
                                    <img src="{{ route('profile.tandatangan.imej') }}?v={{ md5($user->tandatangan_path) }}" style="max-height: 64px; max-width: 100%;" alt="Tandatangan">
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="buang_tandatangan" value="1" id="buangTtd">
                                    <label class="form-check-label small" for="buangTtd">Buang tandatangan</label>
                                </div>
                            @endif

                            <ul class="nav nav-pills nav-fill small mb-2 p-1 rounded-2 bg-light border" role="tablist">
                                <li class="nav-item">
                                    <button type="button" class="nav-link active py-1 small" id="btnSubTabLukis" data-bs-toggle="tab" data-bs-target="#ttdTabLukis">
                                        <i class="fa-solid fa-pen-nib me-1"></i> Lukis
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link py-1 small" id="btnSubTabFail" data-bs-toggle="tab" data-bs-target="#ttdTabFail">
                                        <i class="fa-solid fa-upload me-1"></i> Muat Naik
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content mb-3">
                                <div class="tab-pane fade show active" id="ttdTabLukis">
                                    <canvas id="ttdKanvas" height="135" class="border rounded-2 w-100 bg-white" style="touch-action: none; cursor: crosshair;"></canvas>
                                    <div class="d-flex justify-content-between small mt-1">
                                        <span class="text-muted">Lukis tandatangan di atas</span>
                                        <a href="#" id="ttdPadam" class="text-decoration-none fw-semibold">Padam</a>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="ttdTabFail">
                                    <input type="file" name="tandatangan_fail" accept="image/png,image/jpeg" class="form-control form-control-sm">
                                    <div class="small text-muted mt-1">PNG berlatar belakang lut sinar adalah terbaik. Maks. 2MB.</div>
                                </div>
                            </div>

                            <label class="form-label fw-semibold small">Baris di bawah nama</label>
                            <textarea name="blok_tandatangan" rows="3" class="form-control form-control-sm" placeholder="{{ ($user->jawatan ? $user->jawatan . "\n" : '') . \App\Services\SuratPentauliahanService::BLOK_TANDATANGAN_LALAI }}">{{ old('blok_tandatangan', $user->blok_tandatangan) }}</textarea>
                            <div class="small text-muted mt-1 mb-3">Satu baris bagi setiap baris, cth. jawatan, &ldquo;b.p. Pengarah&rdquo;, jabatan. Kosongkan untuk guna jawatan anda.</div>

                            <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold w-100">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Tandatangan
                            </button>
                        </form>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle lihat/sembunyi kata laluan
    document.querySelectorAll('.btn-toggle-profil-pwd').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.target);
            const icon = this.querySelector('i');
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            if (icon) {
                icon.classList.toggle('fa-eye', !isHidden);
                icon.classList.toggle('fa-eye-slash', isHidden);
            }
        });
    });

    // 2. Kanvas tandatangan yang selamat di dalam tab (dilaras apabila kelihatan)
    const kanvas = document.getElementById('ttdKanvas');
    if (!kanvas) return;

    const ctx = kanvas.getContext('2d');
    let ada = false;
    let melukis = false;
    let canvasReady = false;

    const initCanvasIfVisible = () => {
        if (kanvas.clientWidth <= 0) return;
        if (canvasReady && kanvas.width === kanvas.clientWidth * 2) return;
        kanvas.width = kanvas.clientWidth * 2;
        kanvas.height = 270;
        ctx.setTransform(2, 0, 0, 2, 0, 0);
        ctx.lineWidth = 2.2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#0b1f5c';
        ada = false;
        canvasReady = true;
    };

    initCanvasIfVisible();

    const btnTabTtd = document.getElementById('btnTabTandatangan');
    const btnSubLukis = document.getElementById('btnSubTabLukis');

    if (btnTabTtd) {
        btnTabTtd.addEventListener('shown.bs.tab', initCanvasIfVisible);
    }
    if (btnSubLukis) {
        btnSubLukis.addEventListener('shown.bs.tab', initCanvasIfVisible);
    }

    // 3. Automatik buka tab Tandatangan jika URL mempunyai #tandatangan
    const openTandatanganFromHash = () => {
        if (window.location.hash === '#tandatangan' && btnTabTtd && typeof bootstrap !== 'undefined') {
            const tab = bootstrap.Tab.getOrCreateInstance(btnTabTtd);
            tab.show();
            setTimeout(initCanvasIfVisible, 50);
        }
    };
    openTandatanganFromHash();
    window.addEventListener('hashchange', openTandatanganFromHash);

    const titik = (e) => {
        const r = kanvas.getBoundingClientRect();
        return [e.clientX - r.left, e.clientY - r.top];
    };

    kanvas.addEventListener('pointerdown', (e) => {
        initCanvasIfVisible();
        melukis = true;
        kanvas.setPointerCapture(e.pointerId);
        ctx.beginPath();
        ctx.moveTo(...titik(e));
    });

    kanvas.addEventListener('pointermove', (e) => {
        if (!melukis) return;
        ctx.lineTo(...titik(e));
        ctx.stroke();
        ada = true;
    });

    ['pointerup', 'pointerleave'].forEach(ev => kanvas.addEventListener(ev, () => {
        melukis = false;
    }));

    document.getElementById('ttdPadam').addEventListener('click', (e) => {
        e.preventDefault();
        ctx.clearRect(0, 0, kanvas.width, kanvas.height);
        ada = false;
    });

    document.getElementById('formTandatangan').addEventListener('submit', () => {
        const lukisAktif = document.getElementById('ttdTabLukis').classList.contains('active');
        document.getElementById('ttdLukisan').value = (lukisAktif && ada) ? kanvas.toDataURL('image/png') : '';
    });
});
</script>
@endsection
