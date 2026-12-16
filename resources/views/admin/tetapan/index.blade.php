@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- HERO BANNER KORPORAT --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 52px; height: 52px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-sliders fa-xl"></i>
                </div>
                <div>
                    <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                        <i class="fa-solid fa-shield-halved me-1"></i> PENTADBIR SISTEM · KONFIGURASI
                    </div>
                    <h4 class="fw-bold mb-0 text-white">Tetapan Portal &amp; Hubungan Rasmi</h4>
                    <small class="text-white-50">
                        Kemas kini maklumat perhubungan rasmi JAWI Putrajaya dan pengumuman awam di portal tanpa menyunting kod.
                    </small>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-3 alert-dismissible fade show small">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3 small">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.tetapan.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">
            {{-- LAJUR KIRI: HUBUNGAN RASMI --}}
            <div class="col-lg-7">
                <div class="card border shadow-sm rounded-3 bg-white h-100" style="border-color: #e2e8f0 !important;">
                    <div class="card-header bg-white py-3 px-4 border-bottom">
                        <div class="fw-bold text-dark small text-uppercase">
                            <i class="fa-solid fa-address-book text-primary me-2"></i>Maklumat Hubungan Rasmi Portal
                        </div>
                        <small class="text-muted">Dipaparkan pada halaman Hubungi Kami dan bahagian pengaki (footer) portal awam.</small>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">Nama Bahagian / Unit <span class="text-danger">*</span></label>
                            <input type="text" name="nama_bahagian" value="{{ old('nama_bahagian', $tetapan['nama_bahagian']) }}" class="form-control form-control-sm" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">Alamat Pejabat Rasmi <span class="text-danger">*</span></label>
                            <textarea name="alamat_pejabat" rows="3" class="form-control form-control-sm" required>{{ old('alamat_pejabat', $tetapan['alamat_pejabat']) }}</textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-dark">No. Telefon Pejabat <span class="text-danger">*</span></label>
                                <input type="text" name="no_telefon" value="{{ old('no_telefon', $tetapan['no_telefon']) }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-dark">E-Mel Rasmi Bantuan <span class="text-danger">*</span></label>
                                <input type="email" name="emel_rasmi" value="{{ old('emel_rasmi', $tetapan['emel_rasmi']) }}" class="form-control form-control-sm" required>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label small fw-semibold text-dark">Waktu Operasi Kaunter / Talian <span class="text-danger">*</span></label>
                            <input type="text" name="waktu_operasi" value="{{ old('waktu_operasi', $tetapan['waktu_operasi']) }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                </div>
            </div>

            {{-- LAJUR KANAN: PENGUMUMAN PORTAL --}}
            <div class="col-lg-5">
                <div class="card border shadow-sm rounded-3 bg-white h-100" style="border-color: #e2e8f0 !important;">
                    <div class="card-header bg-white py-3 px-4 border-bottom">
                        <div class="fw-bold text-dark small text-uppercase">
                            <i class="fa-solid fa-bullhorn text-primary me-2"></i>Pengumuman Sepanduk Portal
                        </div>
                        <small class="text-muted">Paparkan notis penting (cth. penyelenggaraan berjadual atau tarikh tutup AGM) di halaman utama.</small>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="form-check form-switch mb-3 p-3 rounded-3 bg-light border ps-5">
                                <input class="form-check-input" type="checkbox" role="switch" id="switchPengumuman"
                                       name="pengumuman_aktif" value="1"
                                       {{ old('pengumuman_aktif', $tetapan['pengumuman_aktif']) == '1' ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold small text-dark" for="switchPengumuman">
                                    Aktifkan Sepanduk Pengumuman di Halaman Utama
                                </label>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-dark">Teks Pengumuman</label>
                                <textarea name="pengumuman_teks" id="inputPengumumanTeks" rows="3" class="form-control form-control-sm"
                                          placeholder="Contoh: Makluman: Tarikh akhir penghantaran laporan Mesyuarat AGM tahun semasa adalah pada 31 Mac.">{{ old('pengumuman_teks', $tetapan['pengumuman_teks']) }}</textarea>
                                <div class="form-text text-muted" style="font-size: 0.74rem;">
                                    Dipaparkan sebagai jalur kuning lembut tepat di bawah bar navigasi semua halaman portal awam apabila diaktifkan. Maksimum 500 aksara.
                                </div>
                            </div>

                            {{-- Pratonton Langsung Sepanduk --}}
                            <div class="mb-3">
                                <div class="small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">PRATONTON PAPARAN DI PORTAL:</div>
                                <div id="previewPengumumanBox" class="p-2 px-3 rounded-3 border d-flex align-items-center gap-2 small"
                                     style="background-color: #fffbeb; border-color: #fde68a !important; color: #92400e;">
                                    <span class="badge rounded-pill px-2 py-1 flex-shrink-0 fw-bold" style="background-color: #d97706; color: #ffffff; font-size: 0.66rem;">
                                        <i class="fa-solid fa-bullhorn me-1"></i> MAKLUMAN
                                    </span>
                                    <span id="previewPengumumanText" class="fw-semibold">
                                        {{ old('pengumuman_teks', $tetapan['pengumuman_teks']) ?: 'Teks pengumuman anda akan dipaparkan di sini...' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                            <a href="{{ route('portal') }}" target="_blank" class="btn btn-sm btn-outline-secondary fw-semibold">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Lihat Portal
                            </a>
                            <button type="submit" class="btn btn-primary fw-semibold px-4 shadow-sm" style="background-color: #1e40af; border-color: #1e40af;">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Semua Tetapan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('inputPengumumanTeks');
    const preview = document.getElementById('previewPengumumanText');
    if (input && preview) {
        input.addEventListener('input', function () {
            const val = this.value.trim();
            preview.textContent = val || 'Teks pengumuman anda akan dipaparkan di sini...';
        });
    }
});
</script>
@endsection
