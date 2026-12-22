@extends('layouts.app')

@section('content')

@php
    $jenis = 'BAHARU';
@endphp

<div class="container py-4">

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-building-columns me-1"></i> MODUL JAWI
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-plus me-1"></i> PENDAFTARAN MANUAL
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">Daftar Surau Sedia Ada</h4>
            <div class="small text-white-50">
                Isi maklumat asas sahaja. Pentadbir Surau akan melengkapkan maklumat surau dan AJK.
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Sila betulkan ralat berikut:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.jawi.surau.store') }}" method="POST" enctype="multipart/form-data" id="formDaftarSurau" novalidate>
        @csrf

        {{-- 1. MAKLUMAT SURAU --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                <i class="fa-solid fa-kaaba me-2 text-primary"></i>1. Maklumat Surau
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Nama Surau <span class="text-danger">*</span></label>
                        <input type="text" name="nama_surau" class="form-control @error('nama_surau') is-invalid @enderror" value="{{ old('nama_surau') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">No. Rujukan JAWI <span class="text-danger">*</span></label>
                        <input type="text" name="no_rujukan_jawi" class="form-control font-monospace @error('no_rujukan_jawi') is-invalid @enderror" value="{{ old('no_rujukan_jawi') }}" placeholder="Cth: JAWI/SRU/2015/0123" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Kategori Surau <span class="text-danger">*</span></label>
                        <select name="kategori_surau" class="form-select @error('kategori_surau') is-invalid @enderror" required>
                            <option value="">-- Sila Pilih --</option>
                            @foreach(['Surau Jumaat', 'Surau Komuniti'] as $opt)
                                <option value="{{ $opt }}" {{ old('kategori_surau') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Dalam Kariah Masjid <span class="text-danger">*</span></label>
                        <select name="masjid_id" class="form-select @error('masjid_id') is-invalid @enderror" required>
                            <option value="">-- Sila Pilih Masjid --</option>
                            @foreach($masjids as $masjid)
                                <option value="{{ $masjid->id }}" {{ (string) old('masjid_id') === (string) $masjid->id ? 'selected' : '' }}>{{ $masjid->nama_masjid }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Salinan Surat Pendaftaran Lama JAWI <span class="text-muted fw-normal">(Pilihan)</span></label>
                        <input type="file" name="surat_pendaftaran_lama" accept=".pdf,.jpg,.jpeg,.png" class="form-control form-control-sm @error('surat_pendaftaran_lama') is-invalid @enderror">
                        <div class="form-text" style="font-size: 0.74rem;">
                            Muat naik salinan PDF/imbasan surat kelulusan pendaftaran asal JAWI jika ada (maks. 5MB) untuk arkib digital surau &amp; masjid kariah.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. PENTADBIR SURAU (PENGGUNA BAHARU SAHAJA) --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                <i class="fa-solid fa-user-plus me-2 text-primary"></i>2. Pentadbir Surau (Pengguna Baharu)
            </div>
            <div class="card-body p-4">
                <p class="small text-muted mb-4">
                    Sila daftarkan maklumat Pentadbir Surau baharu. Pengguna ini akan menerima pautan pengaktifan akaun melalui e-mel untuk log masuk bagi melengkapkan profil surau dan senarai Ahli Jawatankuasa (AJK).
                </p>

                <input type="hidden" name="pentadbir_jenis" value="BAHARU">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Nama Penuh <span class="text-danger">*</span></label>
                        <input type="text" name="pentadbir_nama" class="form-control @error('pentadbir_nama') is-invalid @enderror" value="{{ old('pentadbir_nama') }}" placeholder="Cth: Ahmad bin Abdullah" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">No. Kad Pengenalan <span class="text-danger">*</span></label>
                        <input type="text" name="pentadbir_ic" inputmode="numeric" pattern="[0-9]*" maxlength="12" data-digits-only class="form-control @error('pentadbir_ic') is-invalid @enderror" value="{{ old('pentadbir_ic') }}" placeholder="12 digit tanpa tanda '-'" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">E-mel (ID Log Masuk) <span class="text-danger">*</span></label>
                        <input type="email" name="pentadbir_email" class="form-control @error('pentadbir_email') is-invalid @enderror" value="{{ old('pentadbir_email') }}" placeholder="cth: pentadbir@surau.com" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">No. Telefon Bimbit <span class="text-danger">*</span></label>
                        <input type="text" name="pentadbir_tel" inputmode="numeric" pattern="[0-9]*" data-digits-only class="form-control @error('pentadbir_tel') is-invalid @enderror" value="{{ old('pentadbir_tel') }}" placeholder="Cth: 0123456789" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Jawatan dalam AJK <span class="text-danger">*</span></label>
                        <select name="pentadbir_jawatan" class="form-select @error('pentadbir_jawatan') is-invalid @enderror" required>
                            <option value="">-- Sila Pilih Jawatan --</option>
                            @foreach(\App\Models\SurauCommittee::JAWATAN as $opt)
                                <option value="{{ $opt }}" {{ old('pentadbir_jawatan') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Pentadbir ini akan dimasukkan terus ke dalam senarai AJK surau di bawah jawatan ini.</div>
                    </div>
                </div>

                <div class="alert alert-info border-0 bg-info bg-opacity-10 rounded-3 p-3 mt-3 mb-0 d-flex align-items-center gap-2 small">
                    <i class="fa-solid fa-circle-info text-info fa-lg flex-shrink-0"></i>
                    <div>Pautan pengaktifan akaun dan penetapan kata laluan akan dihantar ke e-mel Pentadbir Surau secara automatik.</div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mb-4">
            <a href="{{ route('admin.jawi.surau.index') }}" class="btn btn-light border fw-semibold px-4">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
            <button type="submit" class="btn btn-primary fw-bold px-4">
                <i class="fa-solid fa-floppy-disk me-1"></i> Daftar Surau
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formDaftarSurau');

    // Medan nombor sahaja (cth: No Kad Pengenalan & No Telefon)
    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-digits-only]')) {
            e.target.value = e.target.value.replace(/\D+/g, '');
        }
    });
});
</script>

@endsection
