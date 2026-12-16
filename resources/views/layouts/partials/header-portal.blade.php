<nav class="navbar navbar-expand-lg navbar-light shadow-sm py-2.5 sticky-top" style="background-color: #f0f7fc; border-bottom: 1px solid #dbeafe; z-index: 1050;">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center me-4 text-decoration-none" href="{{ route('portal') }}">
            <img src="{{ asset('images/logo-jawi.webp') }}" alt="Logo JAWI" class="me-2" style="height: 32px; width: auto;">
            <span class="fw-bold text-uppercase" style="letter-spacing: 0.5px; font-size: 0.95rem; color: #1e3a8a;">
                Portal Pengurusan Surau (JAWI)
            </span>
        </a>

        <!-- Mobile Toggle Button -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPortal">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarPortal">
            <!-- Navigasi Utama -->
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link small px-3 {{ request()->routeIs('portal') ? 'fw-bold text-primary' : 'text-dark fw-medium' }}" href="{{ route('portal') }}">
                        Utama
                    </a>
                </li>

                {{-- Pautan terus ke seksyen Modul & Fungsi Terkini --}}
                <li class="nav-item">
                    <a class="nav-link text-dark small fw-medium px-3" href="{{ route('portal') }}#modul">
                        Modul &amp; Fungsi
                    </a>
                </li>

                {{-- Dropdown Perkhidmatan Awam: disembunyikan selepas log masuk --}}
                @guest
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle small px-3 {{ request()->routeIs('permohonan.*') ? 'fw-bold text-primary' : 'text-dark fw-medium' }}"
                           href="#"
                           id="dropdownPerkhidmatan"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            Perkhidmatan
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm mt-1 py-1.5" aria-labelledby="dropdownPerkhidmatan" style="min-width: 230px;">
                            <li>
                                <a class="dropdown-item small py-2 d-flex align-items-center gap-2 {{ request()->routeIs('permohonan.form') ? 'active fw-semibold' : '' }}" href="{{ route('permohonan.form') }}">
                                    <i class="fa-solid fa-file-signature text-primary" style="width: 16px;"></i>
                                    <span>Pendaftaran Surau Baharu</span>
                                </a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item small py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalSemakanHeader">
                                    <i class="fa-solid fa-magnifying-glass text-info" style="width: 16px;"></i>
                                    <span>Semak Status Permohonan</span>
                                </button>
                            </li>
                        </ul>
                    </li>
                @endguest

                @if(\App\Models\Surau::adaDataDirektori())
                    <li class="nav-item">
                        <a class="nav-link small px-3 {{ request()->routeIs('portal.direktori') ? 'fw-bold text-primary' : 'text-dark fw-medium' }}" href="{{ route('portal.direktori') }}">
                            Direktori Surau
                        </a>
                    </li>
                @endif

                <li class="nav-item">
                    <a class="nav-link small px-3 {{ request()->routeIs('portal.hubungi') ? 'fw-bold text-primary' : 'text-dark fw-medium' }}" href="{{ route('portal.hubungi') }}">
                        Hubungi Kami
                    </a>
                </li>

                <!-- Logik Sesi Pengguna -->
                @auth
                    <li class="nav-item ms-lg-2 my-1 my-lg-0">
                        <a class="btn btn-sm px-3 py-1.5 small fw-medium rounded-2 border-0 shadow-sm text-white" href="{{ route('dashboard') }}" style="background-color: #1e40af;">
                            <i class="fa-solid fa-gauge-high me-1"></i> Dashboard Saya
                        </a>
                    </li>
                @else
                    <li class="nav-item ms-lg-2 my-1 my-lg-0">
                        <a class="btn btn-outline-primary btn-sm px-3 py-1.5 small fw-medium rounded-2" href="{{ route('login') }}">
                            <i class="fa-solid fa-right-to-bracket me-1"></i> Log Masuk
                        </a>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<!-- MODAL SEMAKAN STATUS PERMOHONAN -->
<style>
    .modal-semak-banner {
        position: relative;
        overflow: hidden;
        background-color: #0f2754;
    }

    .modal-semak-banner .modal-banner-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 45%;
        z-index: 0;
    }

    .modal-semak-banner .modal-banner-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            95deg,
            rgba(12, 34, 74, 0.92) 0%,
            rgba(15, 52, 108, 0.78) 58%,
            rgba(15, 52, 108, 0.42) 100%
        );
        z-index: 1;
    }

    .modal-semak-banner .modal-banner-inner {
        position: relative;
        z-index: 2;
    }
</style>

<div class="modal fade" id="modalSemakanHeader" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header modal-semak-banner border-0 text-white py-3 px-4">
                <img src="{{ asset('images/banners/banner-1-portal.jpg') }}" alt="" class="modal-banner-img">
                <div class="modal-banner-scrim"></div>
                <div class="modal-banner-inner d-flex align-items-center justify-content-between w-100 gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                              style="width: 38px; height: 38px; background: rgba(255, 255, 255, 0.18); border: 1px solid rgba(255, 255, 255, 0.32); backdrop-filter: blur(6px);">
                            <i class="fa-solid fa-magnifying-glass text-white"></i>
                        </span>
                        <div>
                            <h6 class="modal-title mb-0 fw-bold text-white">Semakan Status Permohonan Surau</h6>
                            <small style="color: rgba(226, 232, 240, 0.85); font-size: 0.74rem;">Portal Pengurusan Surau JAWI Putrajaya</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>

            <form action="{{ route('permohonan.semak.submit') }}" method="POST" id="formSemakStatusHeader">
                @csrf
                <div class="modal-body p-4">
                    @php
                        $semakError = session('semak_error')
                            ?: ($errors->has('reference_no') ? $errors->first('reference_no') : ($errors->has('pemohon_ic') ? $errors->first('pemohon_ic') : null));
                        $semakInfo = session('semak_info');
                        $prefillRef = old('reference_no', session('semak_prefill_ref'));
                    @endphp
                    @if($semakError)
                        <div class="alert alert-danger py-2 small mb-3 rounded-3" id="semakErrorBox">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $semakError }}
                        </div>
                    @elseif($semakInfo)
                        <div class="alert alert-info py-2 small mb-3 rounded-3" id="semakInfoBox">
                            <i class="fa-solid fa-shield-halved me-1"></i> {{ $semakInfo }}
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="inputSemakRefNo" class="form-label fw-semibold small text-dark">
                            Nombor Rujukan Permohonan <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary font-monospace border-end-0"><i class="fa-solid fa-ticket"></i></span>
                            <input type="text"
                                   id="inputSemakRefNo"
                                   name="reference_no"
                                   value="{{ $prefillRef }}"
                                   class="form-control font-monospace text-uppercase border-start-0 ps-1"
                                   placeholder="SURAU-XXXXXX"
                                   autocomplete="off"
                                   required
                                   autofocus>
                        </div>
                        <div class="form-text small">Contoh: <code>SURAU-AB12CD</code></div>
                    </div>

                    <div class="mb-1">
                        <label for="inputSemakPemohonIc" class="form-label fw-semibold small text-dark">
                            No. Kad Pengenalan Pemohon Utama <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary font-monospace border-end-0"><i class="fa-solid fa-id-card"></i></span>
                            <input type="text"
                                   id="inputSemakPemohonIc"
                                   name="pemohon_ic"
                                   inputmode="numeric"
                                   pattern="[0-9]{12}"
                                   maxlength="12"
                                   class="form-control font-monospace border-start-0 ps-1"
                                   placeholder="Contoh: 800101145555 (tanpa '-')"
                                   autocomplete="off"
                                   required>
                        </div>
                        <div class="form-text small">Masukkan 12 digit No. K/P Pemohon Utama tanpa tanda sempang (-).</div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3 px-4 border-top d-flex justify-content-between">
                    <button type="button" id="btnResetSemak" class="btn btn-sm btn-outline-secondary fw-semibold rounded-2">
                        <i class="fa-solid fa-rotate-left me-1"></i> Reset
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-light border fw-semibold rounded-2" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm text-white fw-bold px-4 rounded-2 shadow-sm" style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); border: none;">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Semak Status
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalSemakanHeader');
    if (!modalEl) return;

    const inputEl = document.getElementById('inputSemakRefNo');
    const icEl = document.getElementById('inputSemakPemohonIc');
    const errEl = document.getElementById('semakErrorBox');
    const infoEl = document.getElementById('semakInfoBox');
    const resetBtn = document.getElementById('btnResetSemak');

    if (icEl) {
        icEl.addEventListener('input', function () {
            this.value = this.value.replace(/\D+/g, '').slice(0, 12);
        });
    }

    if (resetBtn && inputEl) {
        resetBtn.addEventListener('click', function () {
            inputEl.value = '';
            if (icEl) icEl.value = '';
            if (errEl) errEl.classList.add('d-none');
            if (infoEl) infoEl.classList.add('d-none');
            inputEl.focus();
        });
    }

    @if(session('semak_modal_open') || session('semak_error') || session('semak_info') || $errors->hasAny(['reference_no', 'pemohon_ic']))
        const bukaModalSemakan = function () {
            if (window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                return true;
            }
            return false;
        };
        if (!bukaModalSemakan()) {
            window.addEventListener('load', bukaModalSemakan, { once: true });
        }
    @endif
});
</script>