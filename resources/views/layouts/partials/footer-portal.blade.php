<footer id="hubungi" class="pt-5 pb-4 mt-auto" style="background-color: #f0f7fc; border-top: 1px solid #dbeafe; color: #334155; scroll-margin-top: 72px;">
    <div class="container">
        <div class="row g-4 justify-content-between">
            
            <!-- Kolum 1: Pautan Luar -->
            <div class="col-lg-3 col-md-4">
                <h6 class="fw-bold text-uppercase mb-3" style="letter-spacing: 0.5px; color: #0284c7;">
                    PAUTAN LUAR
                </h6>
                <ul class="list-unstyled mb-0" style="font-size: 0.88rem;">
                    <li class="mb-2">
                        <a href="https://www.jawi.gov.my" target="_blank" class="text-secondary text-decoration-none hover-text-primary">
                            Jabatan Agama Islam Wilayah Persekutuan
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="https://www.islam.gov.my" target="_blank" class="text-secondary text-decoration-none hover-text-primary">
                            JAKIM
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="https://www.maiwp.gov.my" target="_blank" class="text-secondary text-decoration-none hover-text-primary">
                            MAIWP
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Kolum 2: Ikuti Kami (Ikon Media Sosial) -->
            <div class="col-lg-3 col-md-4 text-md-center">
                <h6 class="fw-bold text-uppercase mb-3" style="letter-spacing: 0.5px; color: #0284c7;">
                    IKUTI KAMI
                </h6>
                <div class="d-flex justify-content-md-center gap-2">
                    <a href="#" class="btn rounded-circle text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background-color: #0284c7; border: none;">
                        <i class="fa-brands fa-facebook-f"></i>
                    </a>
                    <a href="#" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fa-brands fa-x-twitter"></i>
                    </a>
                    <a href="#" class="btn rounded-circle text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); border: none;">
                        <i class="fa-brands fa-instagram"></i>
                    </a>
                    <a href="#" class="btn btn-danger rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background-color: #ff0000; border: none;">
                        <i class="fa-brands fa-youtube"></i>
                    </a>
                </div>
            </div>

            <!-- Kolum 3: Hubungi Kami -->
            @php
                $footerBahagian = \App\Models\Tetapan::ambil('portal.nama_bahagian');
                $footerAlamat   = \App\Models\Tetapan::ambil('portal.alamat_pejabat');
                $footerTelefon  = \App\Models\Tetapan::ambil('portal.no_telefon');
                $footerEmel     = \App\Models\Tetapan::ambil('portal.emel_rasmi');
            @endphp
            <div class="col-lg-4 col-md-4">
                <h6 class="fw-bold text-uppercase mb-3" style="letter-spacing: 0.5px; color: #0284c7;">
                    HUBUNGI KAMI
                </h6>
                <div style="font-size: 0.88rem; color: #475569;">
                    <p class="fw-semibold text-dark mb-1">{{ $footerBahagian }}</p>
                    <p class="mb-2">{!! nl2br(e($footerAlamat)) !!}</p>
                    <p class="mb-1">
                        <i class="fa-solid fa-phone me-2" style="color: #0284c7;"></i>Telefon: {{ $footerTelefon }}
                    </p>
                    <p class="mb-0">
                        <i class="fa-solid fa-envelope me-2" style="color: #0284c7;"></i>E-mel: {{ $footerEmel }}
                    </p>
                </div>
            </div>

        </div>

        <hr class="my-4" style="border-color: #cbd5e1;">

        <div class="text-center text-muted" style="font-size: 0.8rem;">
            <p class="mb-1">
                Laman ini sesuai dipapar menggunakan pelayar web Microsoft Edge &amp; Google Chrome versi terkini.
            </p>
            <p class="mb-0 fw-semibold text-dark">
                Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya. {{ date('Y') }} &copy; Hak Cipta Terpelihara JAWI
            </p>
        </div>
    </div>
</footer>