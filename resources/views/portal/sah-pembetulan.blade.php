@extends('layouts.portal')

@section('content')
@php
    $returnStage = $application->correctionReturnStage();
    $isJawiReturn = in_array($returnStage, ['JAWI', 'ZON'], true);
@endphp

{{-- ── HEADER BANNER PENGESAHAN IDENTITI (SERAGAM DENGAN HALAMAN UTAMA) ── --}}
@include('portal._subpage-banner', [
    'image' => 'images/banners/banner-1-portal.jpg',
    'imageAlt' => 'Pemandangan seni bina masjid dan tasik Putrajaya',
    'theme' => 'blue',
    'breadcrumb' => 'Pengesahan Identiti Pembetulan',
    'icon' => 'fa-shield-halved',
    'eyebrow' => 'Keselamatan Akses Pemohon',
    'title' => 'Pengesahan Identiti Pemohon',
    'description' => 'Langkah pengesahan keselamatan sebelum membuka borang pembetulan permohonan pendaftaran surau.',
])

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card rounded-4 overflow-hidden shadow-sm" style="border: 1px solid #e2e8f0; border-top: 4px solid #1e3a8a;">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width: 48px; height: 48px; background-color: #eff6ff; color: #1e3a8a;">
                            <i class="fa-solid fa-shield-halved fs-5"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Sahkan No. Kad Pengenalan</h5>
                            <small class="text-muted">Akses terhad kepada pemohon utama yang berdaftar</small>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-4 small">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">No. Rujukan</span>
                            <span class="badge bg-white text-primary border font-monospace fs-6">{{ $application->reference_no }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">Nama Surau</span>
                            <strong class="text-dark text-end">{{ $application->nama_surau }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Dipulangkan Oleh</span>
                            <span class="badge bg-warning text-dark">{{ $isJawiReturn ? 'Pentadbir JAWI' : 'Pentadbir Masjid' }}</span>
                        </div>
                    </div>

                    @if(session('error'))
                        <div class="alert alert-danger small border-0 rounded-3 mb-3">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger small border-0 rounded-3 mb-3">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <p class="small text-secondary mb-3" style="line-height: 1.6;">
                        Untuk melindungi maklumat permohonan daripada diakses oleh pihak tidak berkenaan, sila masukkan <strong>No. Kad Pengenalan Pemohon Utama</strong> bagi membuka borang pembetulan.
                    </p>

                    <form action="{{ route('permohonan.pembetulan.verify', $application->id) }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label for="inputPemohonIcVerify" class="form-label small fw-semibold text-dark">
                                No. Kad Pengenalan Pemohon Utama <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="inputPemohonIcVerify"
                                   name="pemohon_ic"
                                   inputmode="numeric"
                                   pattern="[0-9]*"
                                   maxlength="12"
                                   value="{{ old('pemohon_ic') }}"
                                   class="form-control form-control-lg font-monospace fw-semibold @error('pemohon_ic') is-invalid @enderror"
                                   placeholder="Contoh: 800101145555 (tanpa '-')"
                                   required
                                   autofocus>
                            <div class="form-text small text-muted">Masukkan 12 digit nombor tanpa tanda sempang (-).</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn text-white fw-bold py-2 rounded-3 shadow-sm" style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); border: none;">
                                <i class="fa-solid fa-unlock-keyhole me-1"></i> Sahkan &amp; Buka Borang Pembetulan
                            </button>
                            <a href="{{ route('permohonan.semak') }}" class="btn btn-outline-secondary btn-sm py-2 rounded-3 fw-semibold">
                                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Semakan Status
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const icInput = document.getElementById('inputPemohonIcVerify');
    if (icInput) {
        icInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D+/g, '');
        });
    }
});
</script>
@endsection
