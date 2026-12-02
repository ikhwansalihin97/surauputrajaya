@extends('layouts.portal')

@section('content')
@php
    $returnStage = $application->correctionReturnStage();
    $isJawiReturn = in_array($returnStage, ['JAWI', 'ZON'], true);
@endphp

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                <div class="card-header text-white p-4 text-center" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    <div class="mb-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-25" style="width: 52px; height: 52px;">
                            <i class="fa-solid fa-shield-halved fs-4 text-white"></i>
                        </span>
                    </div>
                    <h5 class="fw-bold mb-1">Pengesahan Identiti Pemohon</h5>
                    <p class="text-white-50 small mb-0">Langkah keselamatan sebelum mengakses borang pembetulan</p>
                </div>

                <div class="card-body p-4">
                    <div class="p-3 bg-light rounded-3 border mb-3 small">
                        <div class="d-flex justify-content-between align-items-center mb-1.5">
                            <span class="text-muted">No. Rujukan</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fs-6">{{ $application->reference_no }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1.5">
                            <span class="text-muted">Nama Surau</span>
                            <strong class="text-dark text-end">{{ $application->nama_surau }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Dipulangkan Oleh</span>
                            <span class="badge bg-warning text-dark">{{ $isJawiReturn ? 'Pentadbir JAWI' : 'Pentadbir Masjid' }}</span>
                        </div>
                    </div>

                    @if(session('error'))
                        <div class="alert alert-danger small border-0 mb-3">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger small border-0 mb-3">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <p class="small text-secondary mb-3">
                        Untuk melindungi maklumat permohonan daripada diakses oleh pihak tidak berkenaan, sila masukkan <strong>No. Kad Pengenalan Pemohon Utama</strong> bagi membuka borang pembetulan.
                    </p>

                    <form action="{{ route('permohonan.pembetulan.verify', $application->id) }}" method="POST">
                        @csrf
                        <div class="mb-3">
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
                                   class="form-control font-monospace fw-semibold @error('pemohon_ic') is-invalid @enderror"
                                   placeholder="Contoh: 800101145555 (tanpa '-')"
                                   required
                                   autofocus>
                            <div class="form-text small text-muted">Masukkan 12 digit nombor tanpa tanda sempang (-).</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-warning text-dark fw-bold py-2 shadow-sm">
                                <i class="fa-solid fa-unlock-keyhole me-1"></i> Sahkan &amp; Buka Borang Pembetulan
                            </button>
                            <a href="{{ route('permohonan.semak', ['reference_no' => $application->reference_no]) }}" class="btn btn-outline-secondary btn-sm py-2">
                                <i class="fa-solid fa-arrow-left me-1"></i> Pergi ke Semakan Status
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
