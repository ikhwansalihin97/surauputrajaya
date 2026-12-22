@extends('layouts.app')

@section('content')

@php
    $gunaJson = !empty($penamaJson) && is_array($penamaJson);
@endphp

<div class="container py-4">

    {{-- HERO CARD --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-building-columns me-1"></i> PROFIL SURAU BERDAFTAR
                </span>
                @if($surau->no_rujukan_jawi)
                    <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                        {{ $surau->no_rujukan_jawi }}
                    </span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                {{ $surau->kategori_surau }}
                @if($surau->masjid)
                    &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid->nama_masjid }}</strong>
                @endif
            </div>
        </div>
    </div>

    {{-- BAR TINDAKAN & NAVIGASI --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.jawi.surau.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Kembali ke Senarai
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($surau->adaSuratPendaftaranLama())
                <a href="{{ route('surau.surat-pendaftaran-lama', $surau) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-pdf me-1"></i> Surat Pendaftaran Lama
                </a>
            @elseif($surau->application?->bolehCetakSuratPendaftaran())
                <a href="{{ route('laporan.permohonan.surat-pendaftaran', $surau->application) }}" target="_blank" class="btn btn-outline-success btn-sm fw-semibold px-3 py-1.5">
                    <i class="fa-solid fa-file-circle-check me-1"></i> Surat Pengesahan (PDF)
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <ul class="mb-0 small ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- STATUS MAKLUMAT & SUMBER PENDAFTARAN --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3">
                <div class="small text-muted mb-1 text-uppercase fw-semibold">Status Maklumat Profil</div>
                <div class="d-flex align-items-center">
                    @if($surau->status_maklumat === 'DIKEMASKINI_SEPENUHNYA')
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle fs-6 py-2 px-3">
                            <i class="fa-solid fa-circle-check me-1"></i> Dikemaskini Sepenuhnya
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-6 py-2 px-3">
                            <i class="fa-solid fa-clock me-1"></i> Belum Dikemaskini Sepenuhnya
                        </span>
                    @endif
                </div>
                @if($surau->maklumat_dikemaskini_at)
                    <div class="small text-muted mt-2">
                        <i class="fa-regular fa-clock me-1"></i> Terakhir dikemaskini: {{ $surau->maklumat_dikemaskini_at->format('d/m/Y H:i') }}
                    </div>
                @endif
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3">
                <div class="small text-muted mb-1 text-uppercase fw-semibold">Saluran Pendaftaran</div>
                <div class="d-flex align-items-center">
                    @if($surau->isSediaAda())
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fs-6 py-2 px-3">
                            <i class="fa-solid fa-database me-1"></i> Surau Sedia Ada (JAWI)
                        </span>
                    @else
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fs-6 py-2 px-3">
                            <i class="fa-solid fa-file-signature me-1"></i> Permohonan Baharu
                        </span>
                    @endif
                </div>
                <div class="small text-muted mt-2">
                    Didaftarkan pada: {{ $surau->created_at ? $surau->created_at->format('d/m/Y') : '-' }}
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3">
                <div class="small text-muted mb-1 text-uppercase fw-semibold">Pentadbir Surau Semasa</div>
                <div class="fw-bold fs-6 text-dark">{{ $surau->user?->name ?? 'Belum Ditugaskan' }}</div>
                <div class="small text-muted">
                    @if($surau->user)
                        <i class="fa-solid fa-envelope me-1"></i> {{ $surau->user->email }}
                        @if($surau->user->phone_number)
                            &bull; <i class="fa-solid fa-phone me-1"></i> {{ $surau->user->phone_number }}
                        @endif
                        @if($surau->user->activation_token)
                            <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                                <span class="badge bg-warning text-dark">Akaun Belum Aktif</span>
                                <form action="{{ route('admin.jawi.surau.hantar-peringatan', $surau) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Hantar Semula Pengaktifan
                                    </button>
                                </form>
                            </div>
                        @elseif($surau->status_maklumat !== 'DIKEMASKINI_SEPENUHNYA')
                            <div class="mt-2">
                                <form action="{{ route('admin.jawi.surau.hantar-peringatan', $surau) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-outline-warning text-dark py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                        <i class="fa-solid fa-bell me-1"></i> Hantar Peringatan Profil
                                    </button>
                                </form>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- MAKLUMAT TERPERINCI MENGGUNAKAN KAD/SEKSYEN --}}
    <div class="row g-4">
        
        {{-- KOLUM KIRI: PROFIL, TAPAK & BANGUNAN, BANK --}}
        <div class="col-lg-7">
            
            {{-- 1. MAKLUMAT ASAS & ALAMAT --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
                    <div class="fw-bold"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Maklumat Asas &amp; Alamat</div>
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" data-bs-toggle="collapse" data-bs-target="#collapseKemaskiniIdentitiJawi">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Kemaskini Identiti Rasmi / Surat Lama
                    </button>
                </div>
                <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="collapseKemaskiniIdentitiJawi">
                    <div class="p-4 bg-light border-bottom">
                        <form action="{{ route('admin.jawi.surau.update-identiti', $surau) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <div class="small fw-bold text-primary mb-3">
                                <i class="fa-solid fa-lock-open me-1"></i> Kawalan Identiti Rasmi Surau (Khusus Pentadbir JAWI)
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nama Surau <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_surau" class="form-control form-control-sm" value="{{ old('nama_surau', $surau->nama_surau) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">No. Rujukan JAWI <span class="text-danger">*</span></label>
                                    <input type="text" name="no_rujukan_jawi" class="form-control form-control-sm font-monospace" value="{{ old('no_rujukan_jawi', $surau->no_rujukan_jawi) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Kategori Surau <span class="text-danger">*</span></label>
                                    <select name="kategori_surau" class="form-select form-select-sm" required>
                                        @foreach(['Surau Jumaat', 'Surau Komuniti'] as $opt)
                                            <option value="{{ $opt }}" {{ old('kategori_surau', $surau->kategori_surau) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Kariah Masjid <span class="text-danger">*</span></label>
                                    <select name="masjid_id" class="form-select form-select-sm" required>
                                        @foreach($masjids as $m)
                                            <option value="{{ $m->id }}" {{ (string) old('masjid_id', $surau->masjid_id) === (string) $m->id ? 'selected' : '' }}>{{ $m->nama_masjid }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Salinan Surat Pendaftaran Lama JAWI (PDF/JPG/PNG, maks. 5MB)</label>
                                    @if($surau->adaSuratPendaftaranLama())
                                        <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                                            <a href="{{ route('surau.surat-pendaftaran-lama', $surau) }}" target="_blank" class="btn btn-sm btn-outline-success fw-semibold">
                                                <i class="fa-solid fa-file-pdf me-1"></i> Lihat Fail Semasa
                                            </a>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="checkbox" name="buang_surat_lama" value="1" id="buangSuratLama">
                                                <label class="form-check-label small text-danger" for="buangSuratLama">Buang salinan semasa</label>
                                            </div>
                                        </div>
                                    @endif
                                    <input type="file" name="surat_pendaftaran_lama" accept=".pdf,.jpg,.jpeg,.png" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Identiti Rasmi
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="small text-muted">Nama Surau</div>
                            <div class="fw-semibold">{{ $surau->nama_surau }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Kategori Surau</div>
                            <div class="fw-semibold">{{ $surau->kategori_surau }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">No. Rujukan JAWI</div>
                            <div class="fw-semibold font-monospace">{{ $surau->no_rujukan_jawi ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Kariah Masjid</div>
                            <div class="fw-semibold">{{ $surau->masjid?->nama_masjid ?? '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">No. Telefon Surau</div>
                            <div class="fw-semibold">{{ $surau->no_tel_surau ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Surau Berdekatan</div>
                            <div class="fw-semibold">
                                {{ $surau->nama_surau_berdekatan ?: '-' }}
                                @if($surau->jarak_surau_berdekatan)
                                    <span class="text-muted small">({{ $surau->jarak_surau_berdekatan }} KM)</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted">Alamat Surau</div>
                            <div class="fw-normal bg-light p-2 rounded-2 mt-1">{{ $surau->alamat_surau ?: '-' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted">Alamat Surat-Menyurat</div>
                            <div class="fw-normal bg-light p-2 rounded-2 mt-1">{{ $surau->alamat_surat ?: '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. TAPAK & BANGUNAN --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                    <i class="fa-solid fa-building me-2 text-primary"></i>Maklumat Tapak &amp; Bangunan
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="small text-muted">Kawasan Surau</div>
                            <div class="fw-semibold">
                                {{ $surau->kawasan_surau ?: '-' }}
                                @if($surau->kawasan_lain)
                                    <span class="text-muted small">({{ $surau->kawasan_lain }})</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Taraf Tapak Bangunan</div>
                            <div class="fw-semibold">{{ $surau->taraf_tapak ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">No. Lot / Geran Tanah</div>
                            <div class="fw-semibold">{{ $surau->no_lot_geran ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Jenis Bangunan</div>
                            <div class="fw-semibold">{{ $surau->jenis_bangunan ?: '-' }} ({{ $surau->tingkat_bangunan ?: '-' }})</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Tahun Didirikan</div>
                            <div class="fw-semibold">{{ $surau->tahun_didirikan ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Kos Perbelanjaan Pembinaan</div>
                            <div class="fw-semibold">
                                @if($surau->jumlah_perbelanjaan)
                                    RM {{ number_format($surau->jumlah_perbelanjaan, 2) }}
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. BANK & KEWANGAN --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                    <i class="fa-solid fa-building-columns me-2 text-primary"></i>Akaun Bank &amp; Sumber Kewangan
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <div class="small text-muted">Nama Bank</div>
                            <div class="fw-semibold text-primary">{{ $surau->nama_bank ?: '-' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">No. Akaun Bank</div>
                            <div class="fw-semibold font-monospace">{{ $surau->no_akaun_bank ?: '-' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">Tarikh Akaun Bank Dibuka</div>
                            <div class="fw-semibold">
                                {{ $surau->tarikh_pembukaan_akaun ? $surau->tarikh_pembukaan_akaun->locale('ms')->translatedFormat('d M Y') : '-' }}
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted">Alamat Cawangan Bank</div>
                            <div class="fw-normal">{{ $surau->alamat_bank ?: '-' }}</div>
                        </div>
                    </div>

                    <div class="border rounded-3 p-3 bg-light-subtle mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="fw-semibold small">
                                <i class="fa-solid fa-signature me-1 text-primary"></i> Penama Akaun Bank Surau
                            </div>
                            @if($gunaJson)
                                <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> DISAHKAN JAWI</span>
                            @elseif($penamaAkaun->count() === 3)
                                <span class="badge bg-primary"><i class="fa-solid fa-users me-1"></i> DARI REKOD AJK</span>
                            @else
                                <span class="badge bg-secondary">BELUM LENGKAP</span>
                            @endif
                        </div>

                        @if($gunaJson)
                            <div class="row g-2">
                                @foreach($penamaJson as $item)
                                    <div class="col-md-4">
                                        <div class="bg-white border rounded-2 p-2 h-100">
                                            <div class="text-muted small text-uppercase fw-semibold">{{ $item['jawatan'] ?? '-' }}</div>
                                            <div class="fw-bold small">{{ $item['nama'] ?? '-' }}</div>
                                            @if(!empty($item['ic_no']))
                                                <div class="text-muted" style="font-size:0.75rem;"><i class="fa-solid fa-id-card me-1"></i>{{ $item['ic_no'] }}</div>
                                            @endif
                                            @if(!empty($item['no_tel']))
                                                <div class="text-muted" style="font-size:0.75rem;"><i class="fa-solid fa-phone me-1"></i>{{ $item['no_tel'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @elseif($penamaAkaun->isNotEmpty())
                            <div class="row g-2">
                                @foreach($penamaAkaun as $penama)
                                    <div class="col-md-4">
                                        <div class="bg-white border rounded-2 p-2 h-100">
                                            <div class="text-muted small text-uppercase fw-semibold">{{ $penama->jawatan }}</div>
                                            <div class="fw-bold small">{{ $penama->nama }}</div>
                                            @if($penama->no_kad_pengenalan)
                                                <div class="text-muted" style="font-size:0.75rem;"><i class="fa-solid fa-id-card me-1"></i>{{ $penama->no_kad_pengenalan }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-muted small">Tiada maklumat penama akaun direkodkan.</div>
                        @endif
                    </div>

                    <div class="small text-muted mb-1">Sumber Kewangan Surau:</div>
                    @if(!empty($surau->sumber_kewangan) && is_array($surau->sumber_kewangan))
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($surau->sumber_kewangan as $sumber)
                                @if(trim($sumber))
                                    <span class="badge bg-light text-dark border"><i class="fa-solid fa-coins text-warning me-1"></i>{{ $sumber }}</span>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div class="small text-muted">-</div>
                    @endif
                </div>
            </div>

            {{-- 4. PENDUDUK & AKTIVITI --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                    <i class="fa-solid fa-people-group me-2 text-primary"></i>Penduduk &amp; Aktiviti Pengimarahan
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="small text-muted">Anggaran Penduduk Islam Lelaki</div>
                            <div class="fw-semibold">{{ $surau->penduduk_lelaki ? number_format($surau->penduduk_lelaki) . ' orang' : '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Anggaran Penduduk Islam Perempuan</div>
                            <div class="fw-semibold">{{ $surau->penduduk_perempuan ? number_format($surau->penduduk_perempuan) . ' orang' : '-' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">Kelas Pengajian / Sebulan</div>
                            <div class="fw-semibold">{{ $surau->kelas_pengajian_sebulan !== null ? $surau->kelas_pengajian_sebulan . ' kali' : '-' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">Ceramah / Syarahan Sebulan</div>
                            <div class="fw-semibold">{{ $surau->ceramah_sebulan !== null ? $surau->ceramah_sebulan . ' kali' : '-' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">Kelas Kanak-kanak / Sebulan</div>
                            <div class="fw-semibold">{{ $surau->kelas_kanak_sebulan !== null ? $surau->kelas_kanak_sebulan . ' kali' : '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- KOLUM KANAN: AJK SEMASA & REKOD MESYUARAT AGM --}}
        <div class="col-lg-5">
            
            {{-- SENARAI AJK SEMASA --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom:2px solid #eff6ff;">
                    <div class="fw-bold">
                        <i class="fa-solid fa-users me-2 text-primary"></i>Senarai AJK Semasa
                    </div>
                    @if($sesiSemasa)
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                            Sesi {{ $sesiSemasa->label }}
                        </span>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($surau->committees->isNotEmpty())
                        <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                                <thead class="table-light text-muted small">
                                    <tr>
                                        <th class="ps-3">Jawatan</th>
                                        <th>Nama AJK</th>
                                        <th class="pe-3 text-end">No. Telefon</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($surau->committees as $ajk)
                                        <tr>
                                            <td class="ps-3">
                                                <span class="badge bg-light text-dark border">{{ $ajk->jawatan }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $ajk->nama }}</div>
                                                @if($ajk->no_kad_pengenalan)
                                                    <div class="text-muted" style="font-size:0.75rem;">
                                                        <i class="fa-solid fa-id-card me-1 opacity-50"></i>{{ $ajk->no_kad_pengenalan }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="pe-3 text-end small text-muted">
                                                {{ $ajk->no_telefon ?: '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-4 text-center text-muted">
                            <i class="fa-solid fa-user-slash fa-2x mb-2 opacity-50 d-block"></i>
                            Tiada rekod AJK semasa ditemui.
                        </div>
                    @endif
                </div>
            </div>

            {{-- REKOD MESYUARAT AGUNG TAHUNAN (AGM) --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                    <i class="fa-solid fa-handshake me-2 text-primary"></i>Rekod Mesyuarat Agung Tahunan (AGM)
                </div>
                <div class="card-body p-3">
                    @if($surau->agmSesi->isNotEmpty())
                        @foreach($surau->agmSesi as $sesi)
                            <div class="border rounded-3 p-3 mb-3 bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="fw-bold text-dark">
                                        <i class="fa-regular fa-calendar-check me-1 text-primary"></i> Sesi {{ $sesi->label }}
                                    </div>
                                    <span class="badge bg-white text-muted border">
                                        {{ $sesi->mesyuarat->count() }} Mesyuarat
                                    </span>
                                </div>
                                <div class="list-group list-group-flush">
                                    @forelse($sesi->mesyuarat as $m)
                                        @php
                                            [$lblSt, $clsSt] = $m->labelStatusPengesahan();
                                        @endphp
                                        <div class="list-group-item bg-transparent px-0 py-2 d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="fw-semibold small">
                                                    Mesyuarat Bil. {{ $m->bilangan }} ({{ $m->tahun }})
                                                </div>
                                                <div class="text-muted" style="font-size:0.75rem;">
                                                    Tarikh: {{ $m->tarikh ? \Carbon\Carbon::parse($m->tarikh)->format('d/m/Y') : '-' }}
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge {{ $clsSt }}" style="font-size:0.7rem;">
                                                    {{ $lblSt }}
                                                </span>
                                                <a href="{{ route('admin.jawi.agm.show', $m) }}" class="btn btn-xs btn-outline-secondary py-1 px-2" title="Semak Pengesahan AGM">
                                                    <i class="fa-solid fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="small text-muted py-1">Tiada rekod mesyuarat dalam sesi ini.</div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center text-muted py-3">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 opacity-50 d-block"></i>
                            Tiada rekod sesi AGM didaftarkan lagi.
                        </div>
                    @endif
                </div>
            </div>

            {{-- SEJARAH PERTUKARAN PENTADBIR --}}
            @if($surau->pertukaranPentadbir->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3 fw-bold" style="border-bottom:2px solid #eff6ff;">
                        <i class="fa-solid fa-right-left me-2 text-primary"></i>Sejarah Pertukaran Pentadbir
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-unstyled mb-0">
                            @foreach($surau->pertukaranPentadbir->take(5) as $pt)
                                <li class="border-bottom pb-2 mb-2 last-border-0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge {{ $pt->status === 'SELESAI' ? 'bg-success' : ($pt->status === 'MENUNGGU' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                            {{ $pt->status }}
                                        </span>
                                        <small class="text-muted">{{ $pt->created_at->format('d/m/Y') }}</small>
                                    </div>
                                    <div class="small mt-1">
                                        Kepada: <strong>{{ $pt->kepada?->name ?? $pt->emel_baharu }}</strong>
                                    </div>
                                    @if($pt->catatan)
                                        <div class="text-muted" style="font-size:0.75rem;">{{ $pt->catatan }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

        </div>

    </div>

</div>

@endsection
