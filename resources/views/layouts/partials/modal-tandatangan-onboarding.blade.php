{{-- 
    MODAL ONBOARDING SPESIMEN TANDATANGAN DIGITAL
    Ditampilkan secara automatik jika pengguna belum mempunyai tandatangan_path
    dan bukan sedang berada di halaman profil.
--}}
@auth
@php
    $userAuth = auth()->user();
    $tiadaTandatangan = empty($userAuth->tandatangan_path);
    $bukanHalamanProfil = !request()->routeIs('profile.*');
@endphp

@if($tiadaTandatangan && $bukanHalamanProfil)
<div class="modal fade" id="modalOnboardingTandatangan" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalOnboardingTandatanganLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            
            {{-- Modal Header --}}
            <div class="modal-header bg-primary text-white p-3 px-4 border-0">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-circle bg-white bg-opacity-20 d-flex align-items-center justify-content-center p-2 text-white" style="width: 40px; height: 40px;">
                        <i class="fa-solid fa-signature fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-white mb-0" id="modalOnboardingTandatanganLabel">
                            Tetapan Spesimen Tandatangan Digital Rasmi
                        </h6>
                        <small class="text-white-50" style="font-size: 11px;">
                            Diperlukan untuk perakuan Penyata Kewangan AGM, Laporan Audit &amp; Surat Pentauliahan JAWI
                        </small>
                    </div>
                </div>
            </div>

            {{-- Modal Body Form --}}
            <form action="{{ route('profile.tandatangan') }}" method="POST" enctype="multipart/form-data" id="formModalTandatangan">
                @csrf
                @method('PUT')
                <input type="hidden" name="tandatangan_lukisan" id="modalTtdLukisan">
                <input type="hidden" name="redirect_url" value="{{ url()->current() }}">

                <div class="modal-body p-4 bg-light">
                    {{-- Alert Peringatan Mesra --}}
                    <div class="alert alert-warning border-0 shadow-xs rounded-3 p-3 mb-3 d-flex align-items-start gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-warning-emphasis fa-lg mt-1 flex-shrink-0"></i>
                        <div class="small text-dark">
                            <strong>Assalamualaikum &amp; Salam Sejahtera, {{ $userAuth->name }}.</strong><br>
                            Sistem mengesan akaun anda belum mempunyai spesimen tandatangan rasmi. Sila turunkan atau muat naik tandatangan digital anda sekali ini sahaja agar dokumen perakuan kewangan dan surat rasmi dapat dijana dengan sah dan teratur.
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3 p-3 bg-white mb-3">
                        <ul class="nav nav-pills nav-fill small mb-3 p-1 bg-light rounded-2 border" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link active py-2 fw-semibold" data-bs-toggle="pill" data-bs-target="#modalTtdTabLukis">
                                    <i class="fa-solid fa-pen-nib me-1.5"></i> Kaedah 1: Lukis Pada Skrin
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link py-2 fw-semibold" data-bs-toggle="pill" data-bs-target="#modalTtdTabFail">
                                    <i class="fa-solid fa-cloud-arrow-up me-1.5"></i> Kaedah 2: Muat Naik Fail Imej
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            {{-- Tab Lukis Kanvas --}}
                            <div class="tab-pane fade show active" id="modalTtdTabLukis">
                                <div class="position-relative">
                                    <canvas id="modalTtdKanvas" height="150" class="border border-2 rounded-3 w-100 bg-white" style="touch-action:none; cursor:crosshair; border-color: #cbd5e1 !important;"></canvas>
                                    <div class="position-absolute bottom-0 end-0 p-2">
                                        <button type="button" id="modalTtdPadam" class="btn btn-xs btn-outline-secondary py-1 px-2.5 shadow-xs" style="font-size: 11px;">
                                            <i class="fa-solid fa-rotate-left me-1"></i> Padam Semula
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-1.5" style="font-size: 11px;">
                                    <i class="fa-solid fa-hand-pointer me-1 text-primary"></i>
                                    Gunakan tetikus (mouse) atau jari/stylus (skrin sentuh/telefon pintar) untuk melukis tandatangan dalam kotak putih di atas.
                                </small>
                            </div>

                            {{-- Tab Muat Naik Fail --}}
                            <div class="tab-pane fade" id="modalTtdTabFail">
                                <div class="p-3 border border-dashed rounded-3 text-center bg-light">
                                    <i class="fa-regular fa-image fa-2x text-muted mb-2"></i>
                                    <input type="file" name="tandatangan_fail" id="modalTtdFailInput" accept="image/png,image/jpeg" class="form-control form-control-sm mx-auto" style="max-width: 380px;">
                                    <small class="text-muted d-block mt-2" style="font-size: 11px;">
                                        Format disyorkan: <strong>PNG dengan latar lut sinar (transparent)</strong> atau JPG jelas. Saiz maks: 2MB.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Baris Di Bawah Nama --}}
                    <div class="mb-0">
                        <label class="form-label fw-bold small text-dark mb-1">
                            Baris Jawatan Di Bawah Nama (Pilihan)
                        </label>
                        <input type="text" name="blok_tandatangan" class="form-control form-control-sm" 
                               value="{{ old('blok_tandatangan', $userAuth->blok_tandatangan ?: $userAuth->jawatan) }}" 
                               placeholder="Cth: Bendahari Surau / Pengerusi Surau">
                        <small class="text-muted" style="font-size: 10.5px;">
                            Teks jawatan ini akan dicetak di bawah nama anda dalam surat dan dokumen rasmi.
                        </small>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="modal-footer bg-white p-3 px-4 border-top d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-sm btn-link text-secondary text-decoration-none" data-bs-dismiss="modal">
                        <i class="fa-solid fa-clock me-1"></i> Nanti Dahulu (Ingatkan Kemudian)
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-4 py-2 shadow-sm rounded-2" id="btnSimpanModalTtd">
                        <i class="fa-solid fa-floppy-disk me-1.5"></i> Simpan Tandatangan &amp; Teruskan
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalOnboardingTandatangan');
    if (!modalEl) return;

    // Buka modal secara automatik
    const bsModal = new bootstrap.Modal(modalEl, {
        backdrop: 'static',
        keyboard: false
    });
    bsModal.show();

    // Inisialisasi Kanvas Lukisan
    const kanvas = document.getElementById('modalTtdKanvas');
    if (!kanvas) return;

    const ctx = kanvas.getContext('2d');
    let adaLukisan = false, sedangMelukis = false;

    const sesuaikanSaiz = () => {
        const rect = kanvas.getBoundingClientRect();
        kanvas.width = rect.width * 2;
        kanvas.height = 300;
        ctx.scale(2, 2);
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#0b1f5c'; // Warna dakwat biru gelap rasmi
        adaLukisan = false;
    };

    // Panggil saiz selepas modal selesai dibuka sepenuhnya agar lebar tepat
    modalEl.addEventListener('shown.bs.modal', function () {
        sesuaikanSaiz();
    });

    const dapatkanTitik = (e) => {
        const r = kanvas.getBoundingClientRect();
        return [e.clientX - r.left, e.clientY - r.top];
    };

    kanvas.addEventListener('pointerdown', (e) => {
        sedangMelukis = true;
        kanvas.setPointerCapture(e.pointerId);
        ctx.beginPath();
        ctx.moveTo(...dapatkanTitik(e));
    });

    kanvas.addEventListener('pointermove', (e) => {
        if (!sedangMelukis) return;
        ctx.lineTo(...dapatkanTitik(e));
        ctx.stroke();
        adaLukisan = true;
    });

    ['pointerup', 'pointerleave', 'pointercancel'].forEach(ev => {
        kanvas.addEventListener(ev, () => {
            sedangMelukis = false;
        });
    });

    // Butang Padam Kanvas
    const btnPadam = document.getElementById('modalTtdPadam');
    if (btnPadam) {
        btnPadam.addEventListener('click', (e) => {
            e.preventDefault();
            ctx.clearRect(0, 0, kanvas.width, kanvas.height);
            adaLukisan = false;
        });
    }

    // Tangani Submit Form
    const form = document.getElementById('formModalTandatangan');
    if (form) {
        form.addEventListener('submit', function (e) {
            const lukisAktif = document.getElementById('modalTtdTabLukis').classList.contains('active');
            const fileInput = document.getElementById('modalTtdFailInput');
            const adaFail = fileInput && fileInput.files && fileInput.files.length > 0;

            if (lukisAktif && adaLukisan) {
                document.getElementById('modalTtdLukisan').value = kanvas.toDataURL('image/png');
            } else if (!adaFail && !adaLukisan) {
                e.preventDefault();
                alert('Sila lukis tandatangan anda atau muat naik fail imej terlebih dahulu sebelum menyimpan.');
                return false;
            }
        });
    }
});
</script>
@endif
@endauth
