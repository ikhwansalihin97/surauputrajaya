<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Rasmi Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

    {{-- Guna Header Portal --}}
    @include('layouts.partials.header-portal')

    {{-- Sepanduk Pengumuman Rasmi Portal (diuruskan melalui /admin/tetapan) --}}
    @php
        $portalPengumumanAktif = \App\Models\Tetapan::ambil('portal.pengumuman_aktif', '0') === '1';
        $portalPengumumanTeks  = trim((string) \App\Models\Tetapan::ambil('portal.pengumuman_teks', ''));
    @endphp
    @if($portalPengumumanAktif && $portalPengumumanTeks !== '')
        <div class="py-2 border-bottom" style="background-color: #fffbeb; border-color: #fde68a !important;">
            <div class="container d-flex align-items-center gap-2 small" style="color: #92400e;">
                <span class="badge rounded-pill px-2 py-1 flex-shrink-0 fw-bold" style="background-color: #d97706; color: #ffffff; font-size: 0.68rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-bullhorn me-1"></i> MAKLUMAN
                </span>
                <span class="fw-semibold">{{ $portalPengumumanTeks }}</span>
            </div>
        </div>
    @endif

    <main class="flex-shrink-0">
        @yield('content')
    </main>

    @include('layouts.partials.footer-portal')

    @if(session('success') && session('reference_no'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    title: 'Permohonan Berjaya Dihantar!',
                    html: `
                        <p class="mb-2">{{ session('success') }}</p>
                        <div class="alert alert-success border-success bg-success bg-opacity-10 py-2 my-3">
                            <span class="d-block small text-muted">Nombor Rujukan Permohonan Anda:</span>
                            <strong class="fs-4 text-success font-monospace" id="refNoText">{{ session('reference_no') }}</strong>
                        </div>
                        <small class="text-danger">*Sila simpan nombor rujukan ini untuk semakan status permohonan.</small>
                    `,
                    icon: 'success',
                    confirmButtonText: '<i class="fa-solid fa-copy me-1"></i> Salin Nombor Rujukan & Tutup',
                    confirmButtonColor: '#198754',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        navigator.clipboard.writeText("{{ session('reference_no') }}");
                    }
                });
            });
        </script>
    @endif

</body>
</html>