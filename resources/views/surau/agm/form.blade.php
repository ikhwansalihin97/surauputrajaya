@extends('layouts.app')

@section('content')

@php
    $edit             = $mesyuarat->exists;
    $tahunMula        = (int) $tahunMula;
    $direkodSesi      = $sesiSedia[$tahunMula] ?? [];
    $bilangan         = (int) old('bilangan', $mesyuarat->bilangan ?: (in_array(1, $direkodSesi, true) ? 2 : 1));
    $sekatMasaHadapan = !$edit && !empty($sekatMasaHadapan);
@endphp

<div class="container py-4">

    @include('surau._pemilih')

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="hero-shape-1"></div>
        <div class="hero-shape-2"></div>
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 52px; height: 52px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-calendar-plus fa-lg"></i>
                </div>
                <div>
                    <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size:0.7rem; letter-spacing:0.05em;">
                        <i class="fa-solid fa-people-roof me-1"></i> MESYUARAT AGUNG TAHUNAN (AGM)
                    </div>
                    <h4 class="fw-bold mb-0 text-white">
                        {{ $edit ? "Kemaskini Mesyuarat Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun})" : 'Rekod Mesyuarat AGM' }}
                    </h4>
                    <small class="text-white-50">{{ $surau->nama_surau }}</small>
                </div>
            </div>
            <a href="{{ route('surau.agm.index') }}" class="btn btn-light fw-bold flex-shrink-0">
                <i class="fa-solid fa-arrow-left me-1"></i> Senarai Mesyuarat AGM
            </a>
        </div>
    </div>

    @if($edit)
        @include('surau.agm._langkah', ['aktif' => 1])
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif

    @if($sekatMasaHadapan)
        <div class="alert alert-warning border-warning shadow-sm mb-4">
            <div class="fw-bold mb-1"><i class="fa-solid fa-calendar-xmark me-2"></i>Sesi {{ $tahunMula }}/{{ $tahunMula + 2 }} Belum Bermula</div>
            <div class="small">Sesi AGM terdahulu telah lengkap (Bil. 1 &amp; Bil. 2). Rekod mesyuarat bagi sesi baharu <strong>{{ $tahunMula }}/{{ $tahunMula + 2 }}</strong> hanya boleh dibuat bermula tahun <strong>{{ $tahunMula }}</strong>.</div>
        </div>
    @endif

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

    <form action="{{ $edit ? route('surau.agm.update', $mesyuarat) : route('surau.agm.store') }}" method="POST" id="formAgm" novalidate>
        @csrf
        @if($edit) @method('PUT') @endif

        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                <i class="fa-solid fa-calendar-days me-2 text-primary"></i>Sesi &amp; Bilangan Mesyuarat
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tahun Pelantikan <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="fa-solid fa-lock"></i></span>
                            <input type="text" class="form-control bg-light fw-bold text-dark" value="{{ $tahunMula }} (Sesi {{ $tahunMula }}/{{ $tahunMula + 2 }})" disabled>
                        </div>
                        <input type="hidden" name="tahun_mula" id="tahunMula" value="{{ $tahunMula }}" data-direkod="{{ $edit ? '' : implode(',', $direkodSesi) }}">
                        <div class="form-text">
                            @if($edit)
                                Tahun pelantikan sesi tidak boleh diubah selepas direkodkan.
                            @elseif(!empty($direkodSesi))
                                Ditetapkan automatik kepada sesi aktif yang masih belum lengkap.
                            @else
                                Ditetapkan automatik kepada tahun semasa bagi memastikan pelantikan AJK &amp; tahun kewangan tepat.
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Maklumat Sesi (Dikira Automatik)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-primary"><i class="fa-solid fa-calendar-check"></i></span>
                            <input type="text" id="paparanSesi" class="form-control bg-light fw-bold text-primary"
                                   value="{{ $edit ? $mesyuarat->sesi->label : ($tahunMula . '/' . ($tahunMula + 2)) }}" readonly>
                        </div>
                        <div class="form-text">Tempoh pelantikan 2 tahun: <span id="labelTempoh">{{ $tahunMula }} hingga {{ $tahunMula + 2 }}</span>.</div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Bilangan Mesyuarat <span class="text-danger">*</span></label>
                        @if($edit)
                            <input type="text" class="form-control" value="Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }})" disabled>
                            <input type="hidden" id="bilanganTetap" value="{{ $bilangan }}">
                        @else
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <input type="radio" class="btn-check" name="bilangan" id="bil1" value="1" {{ $bilangan === 1 ? 'checked' : '' }} required>
                                    <label class="btn btn-outline-primary text-start w-100 p-3 h-100" for="bil1">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold fs-6">Bil. 1 (<span class="tahun-bil" data-bil="1">{{ $tahunMula }}</span>)</span>
                                            <span class="bil-direkod badge bg-success d-none" data-bil="1"><i class="fa-solid fa-check me-1"></i>Direkodkan</span>
                                        </div>
                                        @if(!empty($bil1PerluKewangan))
                                            <div class="small text-muted">Tahun Pertama Sesi Baharu: Pelantikan semula AJK &amp; Pentadbir serta pembentangan <strong>Minit &amp; Laporan Kewangan</strong> tahun {{ $tahunMula - 1 }}.</div>
                                        @else
                                            <div class="small text-muted">Tahun Pertama (Kali Pertama): Pelantikan AJK &amp; Pentadbir baharu bagi sesi <span class="sesi-bil-label">{{ $tahunMula }}/{{ $tahunMula + 2 }}</span> <strong>(laporan kewangan tidak perlu dilaporkan)</strong>.</div>
                                        @endif
                                    </label>
                                </div>
                                <div class="col-md-6">
                                    <input type="radio" class="btn-check" name="bilangan" id="bil2" value="2" {{ $bilangan === 2 ? 'checked' : '' }} required>
                                    <label class="btn btn-outline-primary text-start w-100 p-3 h-100" for="bil2">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold fs-6">Bil. 2 (<span class="tahun-bil" data-bil="2">{{ $tahunMula + 1 }}</span>)</span>
                                            <span class="bil-direkod badge bg-success d-none" data-bil="2"><i class="fa-solid fa-check me-1"></i>Direkodkan</span>
                                        </div>
                                        <div class="small text-muted">Tahun Kedua: Pembentangan Minit &amp; Laporan Kewangan tahun {{ $tahunMula }} (tiada pemilihan AJK).</div>
                                    </label>
                                </div>
                            </div>
                            @error('bilangan')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                            <div class="alert alert-info border-0 rounded-2 p-2 mt-2 mb-0 small d-flex align-items-center">
                                <i class="fa-solid fa-circle-info me-2 text-info fs-6"></i>
                                <span>Tahun <strong id="tahunSeterusnya">{{ $tahunMula + 2 }}</strong> akan menjadi <strong>Bil. 1</strong> bagi sesi baharu (<strong id="sesiSeterusnya">{{ $tahunMula + 2 }}/{{ $tahunMula + 4 }}</strong>) yang melibatkan pelantikan semula AJK <strong>serta pembentangan laporan kewangan</strong> tahun {{ $tahunMula + 1 }}.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                <i class="fa-solid fa-location-dot me-2 text-primary"></i>Butiran Mesyuarat
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tarikh <span class="text-danger">*</span></label>
                        <input type="date" name="tarikh" id="tarikh" class="form-control @error('tarikh') is-invalid @enderror"
                               value="{{ old('tarikh', $mesyuarat->tarikh?->format('Y-m-d')) }}" required>
                        <div class="form-text">Mesti dalam tahun <span id="tahunTarikh">{{ $tahunMula + $bilangan - 1 }}</span>.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Masa <span class="text-danger">*</span></label>
                        <input type="time" name="masa" class="form-control @error('masa') is-invalid @enderror"
                               value="{{ old('masa', $mesyuarat->masa ? substr($mesyuarat->masa, 0, 5) : '') }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Lokasi <span class="text-danger">*</span></label>
                        <input type="text" name="lokasi" maxlength="255" class="form-control @error('lokasi') is-invalid @enderror"
                               value="{{ old('lokasi', $mesyuarat->lokasi) }}" placeholder="Cth: Dewan Surau" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mb-4">
            <a href="{{ route('surau.agm.index') }}" class="btn btn-light border fw-semibold px-4">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
            <button type="submit" class="btn btn-primary fw-bold px-4" {{ $sekatMasaHadapan ? 'disabled' : '' }}>
                <i class="fa-solid fa-floppy-disk me-1"></i> {{ $edit ? 'Simpan Perubahan' : 'Rekod Mesyuarat' }}
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tahunMula = document.getElementById('tahunMula');
    const tarikh = document.getElementById('tarikh');
    const tahunTarikh = document.getElementById('tahunTarikh');

    // Tahun mesyuarat: Bil. 1 = tahun mula, Bil. 2 = tahun tamat. Hadkan pilihan tarikh kepada tahun itu.
    // Bilangan yang telah direkodkan bagi sesi terpilih tidak boleh dipilih semula
    const kemaskiniBilangan = (pilihSemula = false) => {
        if (!tahunMula) return;
        const opt = tahunMula.options ? tahunMula.options[tahunMula.selectedIndex] : null;
        const rawDirekod = opt ? (opt.dataset.direkod || '') : (tahunMula.dataset.direkod || '');
        const direkod = rawDirekod.split(',').filter(Boolean);
        const radios = [...document.querySelectorAll('input[name="bilangan"]')];
        if (radios.length === 0) return;
        radios.forEach(r => {
            const ada = direkod.includes(r.value);
            r.disabled = ada;
            if (ada) r.checked = false;
            document.querySelector(`.bil-direkod[data-bil="${r.value}"]`)?.classList.toggle('d-none', !ada);
        });
        // Tukar sesi: pilih bilangan pertama yang belum direkodkan (sesi baharu bermula dengan Bil. 1)
        if (pilihSemula || !radios.some(r => r.checked)) {
            const pertama = radios.find(r => !r.disabled);
            if (pertama) pertama.checked = true;
        }
    };

    const kemaskiniTahun = (pilihSemula = false) => {
        kemaskiniBilangan(pilihSemula);
        const mula = parseInt(tahunMula.value, 10);
        const bilEl = document.querySelector('input[name="bilangan"]:checked') || document.getElementById('bilanganTetap');
        const bil = parseInt(bilEl?.value || '1', 10);
        const tahun = mula + bil - 1;

        // Kemaskini paparan sesi automatik (cth: 2026/2028)
        const sesiLabel = `${mula}/${mula + 2}`;
        const paparanSesi = document.getElementById('paparanSesi');
        if (paparanSesi) paparanSesi.value = sesiLabel;

        const labelTempoh = document.getElementById('labelTempoh');
        if (labelTempoh) labelTempoh.textContent = `${mula} hingga ${mula + 2}`;

        document.querySelectorAll('.sesi-bil-label').forEach(el => el.textContent = sesiLabel);

        const tahunSeterusnya = document.getElementById('tahunSeterusnya');
        if (tahunSeterusnya) tahunSeterusnya.textContent = mula + 2;

        const sesiSeterusnya = document.getElementById('sesiSeterusnya');
        if (sesiSeterusnya) sesiSeterusnya.textContent = `${mula + 2}/${mula + 4}`;

        document.querySelectorAll('.tahun-bil').forEach(el => el.textContent = mula + parseInt(el.dataset.bil, 10) - 1);
        tahunTarikh.textContent = tahun;
        tarikh.min = `${tahun}-01-01`;
        tarikh.max = `${tahun}-12-31`;
    };

    tahunMula.addEventListener('change', () => kemaskiniTahun(true));
    document.querySelectorAll('input[name="bilangan"]').forEach(r => r.addEventListener('change', () => kemaskiniTahun()));
    kemaskiniTahun();
});
</script>

@include('surau._validasi-borang', ['formId' => 'formAgm'])

@endsection
