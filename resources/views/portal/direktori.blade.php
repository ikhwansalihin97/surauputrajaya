@extends('layouts.portal')

@section('content')

{{-- ── HEADER BANNER DIREKTORI SURAU ── --}}
<div class="py-5 text-white shadow-sm" style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%);">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <span class="badge bg-white bg-opacity-25 text-white px-3 py-1.5 mb-2 fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                    <i class="fa-solid fa-book-atlas me-1"></i> DIREKTORI AWAM JAWI
                </span>
                <h2 class="fw-bold mb-1">Direktori Surau Berdaftar</h2>
                <p class="mb-0 small" style="color: #e0f2fe;">
                    Semak senarai surau berdaftar mengikut kariah masjid dan kategori di bawah seliaan Jabatan Agama Islam Wilayah Persekutuan (JAWI).
                </p>
            </div>
            @guest
                <div class="flex-shrink-0">
                    <a href="{{ route('permohonan.form') }}" class="btn btn-light fw-bold px-3 py-2 shadow-sm" style="color: #1e40af;">
                        <i class="fa-solid fa-file-signature me-1"></i> Pendaftaran Surau Baharu
                    </a>
                </div>
            @endguest
        </div>
    </div>
</div>

{{-- ── PENAPIS & SENARAI SURAU ── --}}
<div class="container py-4 py-md-5">
    {{-- Kotak Carian & Penapis --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('portal.direktori') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-secondary mb-1">Carian Surau / Lokasi</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text"
                               name="carian"
                               class="form-control"
                               value="{{ $carian }}"
                               placeholder="Nama surau, alamat atau kawasan...">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kariah Masjid</label>
                    <select name="masjid_id" class="form-select">
                        <option value="">Semua Kariah Masjid</option>
                        @foreach($senaraiMasjid as $m)
                            <option value="{{ $m->id }}" {{ (string) $masjidId === (string) $m->id ? 'selected' : '' }}>
                                {{ $m->nama_masjid }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kategori</label>
                    <select name="kategori" class="form-select">
                        <option value="">Semua Kategori</option>
                        @foreach($senaraiKategori as $kat)
                            <option value="{{ $kat }}" {{ $kategori === $kat ? 'selected' : '' }}>
                                {{ $kat }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary fw-semibold flex-grow-1">
                        <i class="fa-solid fa-filter me-1"></i> Tapis
                    </button>
                    @if($carian !== '' || $masjidId || $kategori !== '')
                        <a href="{{ route('portal.direktori') }}" class="btn btn-outline-secondary" title="Set Semula">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Maklumat Jumlah Padanan --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div class="small text-muted">
            Memaparkan <strong class="text-dark">{{ $senaraiSurau->count() }}</strong> daripada <strong class="text-dark">{{ $senaraiSurau->total() }}</strong> surau berdaftar
            @if($carian !== '' || $masjidId || $kategori !== '')
                <span class="badge bg-primary bg-opacity-10 text-primary ms-1">Ditapis</span>
            @endif
        </div>
    </div>

    {{-- Grid Kad Surau --}}
    @if($senaraiSurau->isNotEmpty())
        <div class="row g-4">
            @foreach($senaraiSurau as $s)
                @php
                    $kawasanTeks = $s->kawasan_surau === 'Lain-lain' && filled($s->kawasan_lain)
                        ? $s->kawasan_lain
                        : $s->kawasan_surau;
                    $queryPeta = trim($s->nama_surau . ' ' . ($s->alamat_surau ?? '') . ' Putrajaya');
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-3 h-100" style="border-top: 4px solid #1e40af !important;">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">
                                        {{ $s->kategori_surau ?: 'Surau Berdaftar' }}
                                    </span>
                                    <!-- @if($s->no_rujukan_jawi)
                                        <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.7rem;">
                                            {{ $s->no_rujukan_jawi }}
                                        </span>
                                    @endif -->
                                </div>

                                <h5 class="fw-bold text-dark mb-2">{{ $s->nama_surau }}</h5>

                                <div class="d-flex flex-column gap-1.5 small text-muted mb-3">
                                    <div>
                                        <i class="fa-solid fa-mosque text-primary me-2" style="width: 14px;"></i>
                                        <span class="fw-semibold text-dark">{{ $s->masjid?->nama_masjid ?? 'Kariah Belum Ditetapkan' }}</span>
                                    </div>
                                    @if($s->alamat_surau)
                                        <div class="d-flex align-items-start">
                                            <i class="fa-solid fa-location-dot text-danger me-2 mt-1 flex-shrink-0" style="width: 14px;"></i>
                                            <span>{{ $s->alamat_surau }}</span>
                                        </div>
                                    @endif
                                    @if($kawasanTeks)
                                        <div>
                                            <i class="fa-solid fa-map-pin text-info me-2" style="width: 14px;"></i>
                                            Kawasan: {{ $kawasanTeks }}
                                        </div>
                                    @endif
                                    @if($s->no_tel_surau)
                                        <div>
                                            <i class="fa-solid fa-phone text-success me-2" style="width: 14px;"></i>
                                            {{ $s->no_tel_surau }}
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="pt-2.5 border-top d-flex justify-content-between align-items-center gap-2">
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <!-- @if($s->jenis_bangunan)
                                        <i class="fa-solid fa-building me-1"></i>{{ $s->jenis_bangunan }} &bull; 
                                    @endif -->
                                    @if($s->tahun_didirikan)
                                        <i class="fa-solid fa-building me-1"></i> Beroperasi dari {{ $s->tahun_didirikan }}
                                    @endif
                                </div>
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($queryPeta) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-sm btn-outline-primary py-0.5 px-2.5 fw-semibold text-nowrap"
                                   style="font-size: 0.78rem;">
                                    <i class="fa-solid fa-map-location-dot me-1"></i> Peta
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($senaraiSurau->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $senaraiSurau->links() }}
            </div>
        @endif
    @else
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body py-5 text-center text-muted">
                <i class="fa-solid fa-kaaba fa-3x mb-3 opacity-25"></i>
                <h6 class="fw-bold text-dark mb-1">Tiada Surau Ditemui</h6>
                @if($carian === '' && !$masjidId && $kategori === '')
                    <p class="small mb-3">Tiada rekod surau berdaftar yang telah selesai dikemaskini oleh Pentadbir Surau buat masa ini.</p>
                @else
                    <p class="small mb-3">Tiada rekod surau berdaftar yang sepadan dengan kriteria carian anda.</p>
                    <a href="{{ route('portal.direktori') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                        <i class="fa-solid fa-rotate-left me-1"></i> Papar Semua Surau
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>

@endsection
