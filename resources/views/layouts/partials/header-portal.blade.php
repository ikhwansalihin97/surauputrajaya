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

                {{-- Dropdown Mengenai Sistem (semua 3 seksyen utama portal) --}}
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-dark small fw-medium px-3"
                       href="#"
                       id="dropdownMengenai"
                       role="button"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">
                        Mengenai Sistem
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm mt-1 py-1.5" aria-labelledby="dropdownMengenai" style="min-width: 230px;">
                        <li>
                            <a class="dropdown-item small py-2 d-flex align-items-center gap-2" href="{{ route('portal') }}#modul">
                                <i class="fa-solid fa-layer-group text-primary" style="width: 16px;"></i>
                                <span>Modul &amp; Fungsi Terkini</span>
                            </a>
                        </li>
                        {{-- Disembunyikan atas permintaan pengguna
                        <li>
                            <a class="dropdown-item small py-2 d-flex align-items-center gap-2" href="{{ route('portal') }}#aliran">
                                <i class="fa-solid fa-diagram-project text-info" style="width: 16px;"></i>
                                <span>Aliran Tadbir Urus Digital</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2 d-flex align-items-center gap-2" href="{{ route('portal') }}#peranan">
                                <i class="fa-solid fa-users-gear text-success" style="width: 16px;"></i>
                                <span>Peranan Pengguna Sistem</span>
                            </a>
                        </li>
                        --}}
                    </ul>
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
<div class="modal fade" id="modalSemakanHeader" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white py-3" style="background-color: #0284c7;">
                <h6 class="modal-title mb-0 fw-bold">
                    <i class="fa-solid fa-magnifying-glass me-2 text-white"></i> Semakan Status Permohonan Surau
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            
            <form action="{{ route('permohonan.semak') }}" method="GET" id="formSemakStatusHeader">
                <div class="modal-body p-4">
                    @php
                        $semakError = session('semak_error') ?: ($errors->has('reference_no') ? $errors->first('reference_no') : null);
                    @endphp
                    @if($semakError)
                        <div class="alert alert-danger py-2 small mb-3" id="semakErrorBox">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $semakError }}
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="inputSemakRefNo" class="form-label fw-semibold small text-dark">Nombor Rujukan Permohonan</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted font-monospace"><i class="fa-solid fa-ticket"></i></span>
                            <input type="text" id="inputSemakRefNo" name="reference_no" value="{{ old('reference_no') }}" class="form-control form-control-lg font-monospace text-uppercase" placeholder="SURAU-XXXXXX" required autofocus>
                        </div>
                        <div class="form-text small mt-2">Masukkan nombor rujukan rasmi permohonan anda (Contoh: <code>SURAU-AB12CD</code>).</div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                    <button type="button" id="btnResetSemak" class="btn btn-sm btn-outline-secondary fw-semibold">
                        <i class="fa-solid fa-rotate-left me-1"></i> Reset / Padam
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary fw-semibold" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm text-white fw-bold px-4" style="background-color: #0284c7; border: none;">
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
    const errEl = document.getElementById('semakErrorBox');
    const resetBtn = document.getElementById('btnResetSemak');

    if (resetBtn && inputEl) {
        resetBtn.addEventListener('click', function () {
            inputEl.value = '';
            if (errEl) {
                errEl.classList.add('d-none');
            }
            inputEl.focus();
        });
    }

    @if(session('semak_modal_open') || session('semak_error') || $errors->has('reference_no'))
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