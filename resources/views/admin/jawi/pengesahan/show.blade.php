@extends('layouts.app')

@push('styles')
<style>
    .jawi-corp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .jawi-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.9rem 1.05rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
        cursor: pointer;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }

    .jawi-kpi-card:hover {
        border-color: #bfdbfe;
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.07);
        transform: translateY(-1px);
    }

    .jawi-kpi-icon {
        width: 36px;
        height: 36px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        flex-shrink: 0;
    }

    .jawi-main-tabs {
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.55rem 1.1rem 0;
        gap: 0.25rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .jawi-main-tabs .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.82rem;
        padding: 0.6rem 0.9rem;
        border: 0;
        border-bottom: 2.5px solid transparent;
        border-radius: 0.45rem 0.45rem 0 0;
        background: transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .jawi-main-tabs .nav-link:hover:not(.active) {
        color: #1e3a8a;
        background: rgba(30, 58, 138, 0.04);
    }

    .jawi-main-tabs .nav-link.active {
        color: #1e3a8a;
        background: #ffffff;
        border-bottom-color: #1e3a8a;
        font-weight: 700;
    }

    .jawi-side-tabs {
        background: #f1f5f9;
        padding: 0.28rem;
        border-radius: 0.6rem;
        gap: 0.2rem;
    }

    .jawi-side-tabs .nav-link {
        color: #475569;
        font-size: 0.76rem;
        font-weight: 700;
        border-radius: 0.48rem;
        padding: 0.46rem 0.4rem;
        border: 0;
        transition: all 0.15s ease;
    }

    .jawi-side-tabs .nav-link:hover:not(.active) {
        background: #e2e8f0;
        color: #1e293b;
    }

    .jawi-side-tabs .nav-link.active {
        background: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .jawi-side-tabs .nav-link.active .badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
    }

    .jawi-info-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.6rem;
        padding: 0.75rem 0.9rem;
        height: 100%;
    }

    .jawi-info-label {
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }

    .jawi-info-val {
        font-size: 0.86rem;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }

    .jawi-section-title {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #1e3a8a;
        padding-bottom: 0.5rem;
        margin-bottom: 0.9rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .jawi-doc-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.65rem;
        padding: 0.85rem 1rem;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .jawi-doc-card:hover {
        border-color: #bfdbfe;
        background: #ffffff;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">
    <!-- Header Halaman Korporat -->
    @php
        $masjidHeaderConf = $application->masjidConfirmation;
        $jawiHeaderConf = $application->jawiConfirmation;
        $jawiHeaderLulus = in_array($jawiHeaderConf?->status, ['APPROVED', 'DISAHKAN'], true);
        $masjidHeaderLulus = in_array($masjidHeaderConf?->status, ['APPROVED', 'DISAHKAN'], true);
        $headerAdalahBaharu = !$application->isRevision();
    @endphp
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-building-columns me-1"></i> SEMAKAN PERMOHONAN JAWI
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    {{ $application->reference_no }}
                </span>
                @include('admin.permohonan._jenis_badge', ['application' => $application])

                {{-- STATUS KESELURUHAN --}}
                @if($application->status === 'APPROVED')
                    <span class="badge bg-success text-white fw-bold shadow-sm" style="font-size: 0.72rem;"><i class="fa-solid fa-circle-check me-1"></i> DILULUSKAN</span>
                @elseif($application->correctionReturnStage() !== null)
                    <span class="badge bg-warning text-dark fw-bold shadow-sm" style="font-size: 0.72rem;"><i class="fa-solid fa-rotate-left me-1"></i> DIPULANGKAN UNTUK PEMBETULAN</span>
                @elseif($application->status === 'REJECTED')
                    <span class="badge bg-danger text-white fw-bold shadow-sm" style="font-size: 0.72rem;"><i class="fa-solid fa-circle-xmark me-1"></i> DITOLAK</span>
                @elseif($headerAdalahBaharu && $jawiHeaderLulus && !$masjidHeaderLulus)
                    <span class="badge bg-info text-dark fw-bold" style="font-size: 0.72rem;"><i class="fa-solid fa-clock me-1"></i> MENUNGGU SOKONGAN MASJID</span>
                @else
                    <span class="badge bg-info text-dark fw-bold" style="font-size: 0.72rem;"><i class="fa-solid fa-clock me-1"></i> DALAM PROSES JAWI</span>
                @endif
            </div>

            <h4 class="fw-bold text-white mb-1">{{ $application->nama_surau ?: 'Semakan Permohonan: ' . $application->reference_no }}</h4>

            <div class="small text-white-50">
                Tarikh Hantar: <strong class="text-white">{{ $application->created_at->format('d/m/Y h:i A') }}</strong>
                &nbsp;&bull;&nbsp; Semakan JAWI:
                <strong class="text-white">
                    @if($jawiHeaderLulus) Disahkan @elseif($jawiHeaderConf?->status === 'REJECTED' && $application->status !== 'PENDING') Dipulangkan @elseif($jawiHeaderConf?->status === 'REJECTED') Dihantar Semula @else Menunggu @endif
                </strong>
                &nbsp;&bull;&nbsp; Sokongan Masjid:
                <strong class="text-white">
                    @if($masjidHeaderLulus) Disokong @elseif($masjidHeaderConf?->status === 'REJECTED' && $application->status !== 'PENDING') Dipulangkan @elseif($masjidHeaderConf?->status === 'REJECTED') Dihantar Semula @elseif($headerAdalahBaharu && !$jawiHeaderLulus) Belum Dihantar @else Menunggu @endif
                </strong>
                @if($application->appointment)
                    &nbsp;&bull;&nbsp; Temujanji Lawatan: <strong class="text-white">{{ $application->appointment->tarikh_temujanji?->format('d/m/Y') }}</strong>
                @endif
            </div>
        </div>
    </div>

    <!-- Bar Tindakan & Navigasi -->
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="{{ route('admin.jawi.pengesahan.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
            <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Kembali ke Senarai
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($application->bolehCetakSuratPendaftaran())
                <a href="{{ route('laporan.permohonan.surat-pendaftaran', $application->id) }}" target="_blank" class="btn btn-success btn-sm fw-semibold px-3 py-1.5 shadow-sm">
                    <i class="fa-solid fa-file-circle-check me-1"></i> Surat Pengesahan (PDF)
                </a>
            @endif
            <a href="{{ route('admin.jawi.pengesahan.cetak', $application->id) }}" target="_blank" class="btn btn-primary btn-sm fw-semibold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Cetak Permohonan (PDF)
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
        </div>
    @endif

    @php
        $totalPenduduk = ($application->penduduk_lelaki ?? 0) + ($application->penduduk_perempuan ?? 0);
        $bilAjkPermohonan = $application->committees->count();
        $bilDokumenPermohonan = isset($application->documents) ? $application->documents->count() : 0;
        $bilDokumenDisahkan = isset($application->documents) ? $application->documents->where('is_disahkan', true)->count() : 0;
        $adaBankPermohonan = filled($application->nama_bank) || filled($application->no_akaun_bank);
    @endphp

    {{-- ── BAR 4 KAD KPI RINGKASAN PERMOHONAN (BOLEH DIKLIK KE TAB) ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="jawi-kpi-card js-open-app-tab" data-target-tab="#app-tab-profil-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="jawi-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                        <i class="fa-solid fa-mosque"></i>
                    </span>
                    <span class="badge {{ ($application->masjid?->nama_masjid || $application->kariah_masjid) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.67rem;">
                        {{ ($application->masjid?->nama_masjid || $application->kariah_masjid) ? 'Kariah Ada' : 'Perlu Tetap' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Profil &amp; Tapak Surau</div>
                <div class="fw-bold text-dark mt-1 text-truncate" style="font-size: 0.94rem;">{{ $application->kategori_surau ?? '-' }}</div>
                <div class="text-muted text-truncate mt-0.5" style="font-size: 0.74rem;">
                    {{ $application->masjid?->nama_masjid ?? $application->kariah_masjid ?? 'Kariah belum ditetapkan' }}
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="jawi-kpi-card js-open-app-tab" data-target-tab="#app-tab-bank-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="jawi-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                        <i class="fa-solid fa-people-group"></i>
                    </span>
                    <span class="badge {{ $adaBankPermohonan ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-secondary border' }}" style="font-size: 0.67rem;">
                        {{ $adaBankPermohonan ? 'Akaun Bank Ada' : 'Belum Buka Bank' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Penduduk &amp; Kewangan</div>
                <div class="fw-bold text-dark mt-1 font-monospace" style="font-size: 0.96rem;">{{ number_format($totalPenduduk) }} Orang</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                    Lelaki {{ number_format($application->penduduk_lelaki ?? 0) }} &bull; Perempuan {{ number_format($application->penduduk_perempuan ?? 0) }}
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="jawi-kpi-card js-open-app-tab" data-target-tab="#app-tab-ajk-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="jawi-kpi-icon" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                        <i class="fa-solid fa-users"></i>
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.67rem;">
                        AJK Penaja
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Senarai Jawatankuasa</div>
                <div class="fw-bold text-dark mt-1 font-monospace" style="font-size: 0.96rem;">{{ $bilAjkPermohonan }} Orang</div>
                <div class="text-muted text-truncate mt-0.5" style="font-size: 0.74rem;">
                    Pemohon: {{ $application->pemohon_nama ?? '-' }}
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="jawi-kpi-card js-open-app-tab" data-target-tab="#app-tab-dokumen-btn">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="jawi-kpi-icon" style="background-color: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd;">
                        <i class="fa-solid fa-folder-open"></i>
                    </span>
                    <span class="badge {{ ($bilDokumenPermohonan > 0 && $bilDokumenDisahkan === $bilDokumenPermohonan) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.67rem;">
                        {{ $bilDokumenDisahkan }}/{{ $bilDokumenPermohonan }} Disahkan
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Dokumen Sokongan</div>
                <div class="fw-bold text-dark mt-1 font-monospace" style="font-size: 0.96rem;">{{ $bilDokumenPermohonan }} Fail</div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                    Minit, salinan IC &amp; akuan pemohon
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <!-- Ruang Paparan Kesemua Maklumat Permohonan (4 TAB KORPORAT) -->
        <div class="col-lg-8">
            <div class="jawi-corp-card overflow-hidden">
                <ul class="nav nav-tabs jawi-main-tabs flex-nowrap overflow-auto" id="tabMaklumatPermohonanJawi" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active d-inline-flex align-items-center gap-1.5"
                                id="app-tab-profil-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#app-tab-profil"
                                type="button"
                                role="tab"
                                aria-controls="app-tab-profil"
                                aria-selected="true">
                            <i class="fa-solid fa-mosque"></i>
                            <span>1. Profil &amp; Tapak</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-inline-flex align-items-center gap-1.5"
                                id="app-tab-bank-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#app-tab-bank"
                                type="button"
                                role="tab"
                                aria-controls="app-tab-bank"
                                aria-selected="false">
                            <i class="fa-solid fa-building-columns"></i>
                            <span>2. Bank &amp; Penduduk</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-inline-flex align-items-center gap-1.5"
                                id="app-tab-ajk-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#app-tab-ajk"
                                type="button"
                                role="tab"
                                aria-controls="app-tab-ajk"
                                aria-selected="false">
                            <i class="fa-solid fa-users"></i>
                            <span>3. Senarai AJK</span>
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.66rem;">{{ $bilAjkPermohonan }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-inline-flex align-items-center gap-1.5"
                                id="app-tab-dokumen-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#app-tab-dokumen"
                                type="button"
                                role="tab"
                                aria-controls="app-tab-dokumen"
                                aria-selected="false">
                            <i class="fa-solid fa-file-shield"></i>
                            <span>4. Dokumen &amp; Akuan</span>
                            <span class="badge rounded-pill bg-light text-secondary border font-monospace" style="font-size: 0.66rem;">{{ $bilDokumenPermohonan }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="tabMaklumatPermohonanJawiContent">

                    {{-- ══════════════════════════════════════════════════ --}}
                    {{-- TAB 1: PROFIL SURAU & MAKLUMAT TAPAK / BANGUNAN    --}}
                    {{-- ══════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade show active p-3 p-md-4" id="app-tab-profil" role="tabpanel" aria-labelledby="app-tab-profil-btn">
                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-circle-info me-1.5"></i>Maklumat Am Surau</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Nama Surau</div>
                                    <div class="jawi-info-val">{{ $application->nama_surau ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Kategori Surau</div>
                                    <div class="jawi-info-val">{{ $application->kategori_surau ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Kariah Masjid</div>
                                    <div class="jawi-info-val">
                                        @if($application->masjid?->nama_masjid || $application->kariah_masjid)
                                            {{ $application->masjid?->nama_masjid ?? $application->kariah_masjid }}
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Belum ditetapkan (ditentukan oleh JAWI)</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">No. Telefon Surau</div>
                                    <div class="jawi-info-val font-monospace">{{ $application->no_tel_surau ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Alamat Surau</div>
                                    <div class="jawi-info-val fw-normal text-secondary">{{ $application->alamat_surau ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Alamat Surat-Menyurat</div>
                                    <div class="jawi-info-val fw-normal text-secondary">{{ $application->alamat_surat ?? '-' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-building me-1.5"></i>Maklumat Tapak &amp; Struktur Bangunan</span>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Kawasan Tapak</div>
                                    <div class="jawi-info-val">
                                        {{ $application->kawasan_surau ?? '-' }}
                                        @if(($application->kawasan_surau === 'Lain-lain' || !empty($application->kawasan_lain)) && $application->kawasan_lain)
                                            <span class="text-muted fw-normal">({{ $application->kawasan_lain }})</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Taraf Tapak Bangunan</div>
                                    <div class="jawi-info-val">{{ $application->taraf_tapak ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">No. Lot / Geran Tanah</div>
                                    <div class="jawi-info-val font-monospace">{{ $application->no_lot_geran ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Surau Berdekatan &amp; Jarak</div>
                                    <div class="jawi-info-val">
                                        {{ $application->nama_surau_berdekatan ?? '-' }}
                                        @if($application->jarak_surau_berdekatan)
                                            <span class="badge bg-white text-dark border ms-1 font-monospace">{{ $application->jarak_surau_berdekatan }} KM</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Jenis Bangunan</div>
                                    <div class="jawi-info-val">{{ $application->jenis_bangunan ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Tingkat</div>
                                    <div class="jawi-info-val">{{ $application->tingkat_bangunan ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Tahun Didirikan</div>
                                    <div class="jawi-info-val font-monospace">{{ $application->tahun_didirikan ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Kos Pembinaan</div>
                                    <div class="jawi-info-val font-monospace text-success">RM {{ number_format($application->jumlah_perbelanjaan ?? 0, 2) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ══════════════════════════════════════════════════ --}}
                    {{-- TAB 2: BANK, SUMBER KEWANGAN, PENDUDUK & AKTIVITI  --}}
                    {{-- ══════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade p-3 p-md-4" id="app-tab-bank" role="tabpanel" aria-labelledby="app-tab-bank-btn">
                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-building-columns me-1.5"></i>Maklumat Akaun Bank</span>
                        </div>

                        <div class="row g-3 mb-4">
                            @if(blank($application->nama_bank) && blank($application->no_akaun_bank))
                                <div class="col-12">
                                    <div class="alert alert-warning border-warning-subtle py-2.5 px-3 mb-0 small rounded-3">
                                        <i class="fa-solid fa-circle-info me-1.5"></i>
                                        <strong>Belum Mempunyai Akaun Bank:</strong> Pembukaan akaun akan dibuat selepas pelantikan AJK dalam AGM Bil. 1 dan dilengkapkan oleh Bendahari Surau.
                                    </div>
                                </div>
                            @else
                                <div class="col-md-6">
                                    <div class="jawi-info-tile">
                                        <div class="jawi-info-label">Nama Bank</div>
                                        <div class="jawi-info-val">{{ $application->nama_bank ?? '-' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="jawi-info-tile">
                                        <div class="jawi-info-label">No. Akaun Bank</div>
                                        <div class="jawi-info-val font-monospace">{{ $application->no_akaun_bank ?? '-' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="jawi-info-tile">
                                        <div class="jawi-info-label">Alamat Cawangan Bank</div>
                                        <div class="jawi-info-val fw-normal text-secondary">{{ $application->alamat_bank ?? '-' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="jawi-info-tile">
                                        <div class="jawi-info-label">Penama Akaun Bank</div>
                                        <div class="jawi-info-val fw-normal text-secondary">{{ $application->penama_akaun ?? '-' }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-hand-holding-dollar me-1.5"></i>Sumber Kewangan Surau</span>
                        </div>

                        @php
                            $dataSumber = $application->sumber_kewangan;
                            if (is_string($dataSumber)) {
                                $decoded = json_decode($dataSumber, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $dataSumber = $decoded;
                                } else {
                                    $dataSumber = array_map('trim', explode(',', $dataSumber));
                                }
                            }
                            $sumberBersih = is_array($dataSumber) ? array_values(array_filter($dataSumber, fn ($s) => filled($s))) : [];
                        @endphp

                        <div class="table-responsive border rounded-3 mb-4">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light text-secondary text-uppercase" style="font-size: 0.72rem;">
                                    <tr>
                                        <th class="text-center py-2" style="width: 52px;">Bil.</th>
                                        <th class="py-2">Butiran Sumber Kewangan Surau</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($sumberBersih as $sumber)
                                        <tr>
                                            <td class="text-center font-monospace text-muted fw-bold">{{ $loop->iteration }}</td>
                                            <td class="text-dark fw-medium">{{ $sumber }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted py-3">
                                                <i class="fa-solid fa-circle-info me-1"></i> Tiada sumber kewangan dinyatakan.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-people-group me-1.5"></i>Statistik Penduduk Islam</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Penduduk Lelaki</div>
                                    <div class="h5 mb-0 fw-bold text-dark font-monospace">
                                        {{ number_format($application->penduduk_lelaki ?? 0) }} <span class="fs-6 fw-normal text-muted">Orang</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Penduduk Perempuan</div>
                                    <div class="h5 mb-0 fw-bold text-dark font-monospace">
                                        {{ number_format($application->penduduk_perempuan ?? 0) }} <span class="fs-6 fw-normal text-muted">Orang</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded-3 border bg-success bg-opacity-10 border-success border-opacity-25 h-100">
                                    <div class="text-success fw-bold text-uppercase" style="font-size: 0.71rem; letter-spacing: 0.03em;">Jumlah Keseluruhan</div>
                                    <div class="h5 mb-0 fw-bold text-success font-monospace mt-1">
                                        {{ number_format($totalPenduduk) }} <span class="fs-6 fw-normal">Orang</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-book-quran me-1.5"></i>Kekerapan Aktiviti &amp; Pengajian (Sebulan)</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Kelas Pengajian</div>
                                    <div class="jawi-info-val font-monospace">
                                        <span class="fs-5 text-primary">{{ $application->kelas_pengajian_sebulan ?? 0 }}</span> <span class="fw-normal text-muted small">kali / bulan</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Ceramah / Syarahan Umum</div>
                                    <div class="jawi-info-val font-monospace">
                                        <span class="fs-5 text-primary">{{ $application->ceramah_sebulan ?? 0 }}</span> <span class="fw-normal text-muted small">kali / bulan</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="jawi-info-tile">
                                    <div class="jawi-info-label">Kelas Kanak-Kanak</div>
                                    <div class="jawi-info-val font-monospace">
                                        <span class="fs-5 text-primary">{{ $application->kelas_kanak_sebulan ?? 0 }}</span> <span class="fw-normal text-muted small">kali / bulan</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ══════════════════════════════════════════════════ --}}
                    {{-- TAB 3: SENARAI AHLI JAWATANKUASA (AJK) SURAU       --}}
                    {{-- ══════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade p-3 p-md-4" id="app-tab-ajk" role="tabpanel" aria-labelledby="app-tab-ajk-btn">
                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-users me-1.5"></i>Senarai Ahli Jawatankuasa (AJK) Penaja</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">{{ $bilAjkPermohonan }} Orang</span>
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light text-secondary text-uppercase" style="font-size: 0.72rem;">
                                    <tr>
                                        <th class="ps-3 text-center py-2.5" style="width: 46px;">Bil.</th>
                                        <th class="py-2.5">Maklumat AJK &amp; Alamat</th>
                                        <th class="text-center py-2.5" style="width: 155px;">Jawatan</th>
                                        <th class="pe-3 py-2.5" style="width: 210px;">Maklumat Perhubungan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($application->committees as $index => $ajk)
                                        @php
                                            $isApplicant = $ajk->is_applicant || ($application->pemohon_ic == ($ajk->ic_no ?? $ajk->ic ?? $ajk->ajk_ic_no));
                                            $jawatanNama = $ajk->jawatan ?? $ajk->ajk_jawatan ?? 'AJK';
                                            $badgeJawatanColor = match(strtolower(trim($jawatanNama))) {
                                                'pengerusi', 'pengerusi surau' => 'bg-danger-subtle text-danger border-danger-subtle',
                                                'timbalan pengerusi', 'naib pengerusi' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                                'setiausaha', 'setiausaha surau' => 'bg-primary-subtle text-primary border-primary-subtle',
                                                'penolong setiausaha' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                                'bendahari', 'bendahari surau' => 'bg-success-subtle text-success border-success-subtle',
                                                default => 'bg-light text-secondary border'
                                            };
                                            $icAjk = $ajk->ic_no ?? $ajk->ic ?? $ajk->ajk_ic_no ?? '-';
                                            $alamatAjk = $ajk->alamat ?? $ajk->ajk_alamat ?? '-';
                                        @endphp
                                        <tr class="{{ $isApplicant ? 'bg-success bg-opacity-10' : '' }}">
                                            <td class="ps-3 text-center font-monospace text-muted fw-bold">{{ $index + 1 }}</td>
                                            <td class="py-2.5">
                                                <div class="d-flex flex-wrap align-items-center gap-1.5">
                                                    <span class="fw-bold text-dark">{{ $ajk->nama ?? $ajk->ajk_nama }}</span>
                                                    @if($isApplicant)
                                                        <span class="badge bg-success text-white px-2 py-0.5" style="font-size: 0.65rem;">
                                                            <i class="fa-solid fa-user-check me-1"></i>Pemohon Utama
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="text-muted font-monospace" style="font-size: 0.74rem;">No. KP: {{ $icAjk }}</div>
                                                <div class="text-secondary mt-1" style="font-size: 0.75rem;">
                                                    <i class="fa-solid fa-location-dot text-muted me-1"></i>{{ $alamatAjk }}
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge border {{ $badgeJawatanColor }} fw-semibold px-2 py-1" style="font-size: 0.72rem;">
                                                    {{ $jawatanNama }}
                                                </span>
                                            </td>
                                            <td class="pe-3" style="font-size: 0.78rem;">
                                                <div class="text-dark font-monospace">
                                                    <i class="fa-solid fa-phone text-muted me-1" style="width: 14px;"></i>{{ $ajk->no_tel ?? $ajk->ajk_no_tel ?? '-' }}
                                                </div>
                                                <div class="text-muted text-truncate mt-0.5" style="max-width: 195px;" title="{{ $ajk->email ?? $ajk->ajk_email ?? '-' }}">
                                                    <i class="fa-solid fa-envelope text-muted me-1" style="width: 14px;"></i>{{ $ajk->email ?? $ajk->ajk_email ?? '-' }}
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                <i class="fa-solid fa-folder-xmark me-1"></i> Tiada rekod AJK ditemui.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ══════════════════════════════════════════════════ --}}
                    {{-- TAB 4: DOKUMEN SOKONGAN & AKUAN PEMOHON            --}}
                    {{-- ══════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade p-3 p-md-4" id="app-tab-dokumen" role="tabpanel" aria-labelledby="app-tab-dokumen-btn">
                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-file-lines me-1.5"></i>Fail Dokumen Sokongan &amp; Minit Mesyuarat</span>
                            <span class="badge bg-light text-secondary border font-monospace">{{ $bilDokumenDisahkan }}/{{ $bilDokumenPermohonan }} Disahkan</span>
                        </div>

                        <div class="row g-3 mb-4">
                            @if(isset($application->documents) && $application->documents->count() > 0)
                                @foreach($application->documents as $doc)
                                    @php
                                        $jenisRaw = strtoupper($doc->jenis_dokumen ?? $doc->nama_dokumen ?? '');
                                        $labelMapping = [
                                            'MINIT_MESYUARAT'   => 'Minit Mesyuarat Penubuhan',
                                            'IC_PENGERUSI'      => 'Salinan IC Pengerusi',
                                            'IC_SETIAUSAHA'     => 'Salinan IC Setiausaha',
                                            'IC_BENDAHARI'      => 'Salinan IC Bendahari',
                                            'PENGESAHAN_KIBLAT' => 'Surat Pengesahan Arah Kiblat',
                                            'SALINAN_IC_AJK'    => 'Salinan IC AJK (Gabungan)',
                                        ];
                                        $tajukDokumen = $labelMapping[$jenisRaw] ?? ucwords(str_replace('_', ' ', strtolower($jenisRaw)));
                                        $filePath = $doc->fail_path ?? $doc->file_path;
                                        $ext = $filePath ? strtoupper(pathinfo($filePath, PATHINFO_EXTENSION)) : 'PDF/Imej';
                                    @endphp
                                    <div class="col-md-6">
                                        <div class="jawi-doc-card d-flex justify-content-between align-items-center gap-2 h-100">
                                            <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                                <div class="rounded-2 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                     style="width: 36px; height: 36px; background: {{ $doc->is_disahkan ? '#f0fdf4' : '#eff6ff' }}; color: {{ $doc->is_disahkan ? '#15803d' : '#1e3a8a' }};">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                </div>
                                                <div class="overflow-hidden">
                                                    <div class="fw-bold small text-dark text-truncate" title="{{ $tajukDokumen }}">{{ $tajukDokumen }}</div>
                                                    <div class="d-flex align-items-center gap-1 flex-wrap mt-0.5">
                                                        <span class="badge bg-white text-secondary border font-monospace" style="font-size: 0.66rem;">{{ $ext }}</span>
                                                        @if($doc->is_disahkan)
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.66rem;">
                                                                <i class="fa-solid fa-circle-check me-1"></i>Disahkan
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            @if($filePath)
                                                <a href="{{ asset('storage/' . $filePath) }}" target="_blank" class="btn btn-sm btn-outline-primary fw-semibold flex-shrink-0 px-2.5">
                                                    <i class="fa-solid fa-eye me-1"></i>Lihat
                                                </a>
                                            @else
                                                <span class="badge bg-secondary">Tiada Fail</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="col-12">
                                    <div class="p-4 border rounded-3 bg-light text-center text-muted small">
                                        <i class="fa-solid fa-folder-xmark me-1"></i> Tiada fail dokumen sokongan dimuat naik.
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="jawi-section-title">
                            <span><i class="fa-solid fa-file-signature me-1.5"></i>Akuan Pengesahan Pemohon</span>
                        </div>

                        <div class="p-3 rounded-3 border bg-success bg-opacity-10 border-success border-opacity-25">
                            <div class="d-flex align-items-start gap-2.5">
                                <i class="fa-solid fa-circle-check text-success fa-lg mt-0.5 flex-shrink-0"></i>
                                <div>
                                    <div class="fw-bold text-success small mb-1">Pengesahan Diperakukan oleh Pemohon</div>
                                    <p class="small text-secondary mb-0">
                                        Pemohon (<strong>{{ $application->pemohon_nama }}</strong>) telah mengesahkan bahawa segala maklumat yang diberikan di dalam permohonan pendaftaran ini adalah sah, benar, dan betul semasa penghantaran borang.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- =========================================================
            PANEL KAWALAN / TINDAKAN
        ========================================================= -->
        <div class="col-lg-4">

            <div class="sticky-top" style="top: 20px;">

                @php
                    $isNewApp                 = !$application->isRevision();
                    $masjidPanelConf          = $application->masjidConfirmation;
                    $isMasjidApproved         = ($masjidPanelConf?->status === 'APPROVED');
                    $isMasjidReturnedWaiting  = ($masjidPanelConf?->status === 'REJECTED' && $application->status !== 'PENDING');
                    $isMasjidResubmitted      = ($masjidPanelConf?->status === 'REJECTED' && $application->status === 'PENDING');

                    $jawiDocConf              = $application->jawiConfirmation;
                    $isJawiDocApproved        = ($jawiDocConf?->status === 'APPROVED');
                    $isJawiDocReturnedWaiting = ($jawiDocConf?->status === 'REJECTED' && $application->status !== 'PENDING');
                    $isJawiDocResubmitted     = ($jawiDocConf?->status === 'REJECTED' && $application->status === 'PENDING');
                    $isJawiDocLocked          = ($isNewApp ? false : !$isMasjidApproved) || $isJawiDocApproved || $isJawiDocReturnedWaiting;
                    $zonConf                  = $application->zonConfirmation;
                    $isZonApproved            = ($zonConf?->status === 'APPROVED');
                    $isZonReturnedWaiting     = ($zonConf?->status === 'REJECTED' && $application->status !== 'PENDING');
                    $isZonResubmitted         = ($zonConf?->status === 'REJECTED' && $application->status === 'PENDING');
                    $isZonConfirmed           = $isZonApproved || $isZonReturnedWaiting;

                    $allAppointments = $application->appointments ?? collect();
                    $appointment     = $allAppointments->first();
                    $hasAppointment  = $appointment !== null;
                    $kunciTemujanji  = !$isMasjidApproved || $isZonConfirmed || !$isJawiDocApproved;

                    // Tentukan tab aktif secara automatik mengikut fasa semasa atau ralat validasi
                    if ($errors->hasAny(['tarikh_temujanji', 'masa_temujanji', 'tempat_temujanji', 'catatan'])) {
                        $activeTab = 'lawatan';
                    } elseif ($errors->hasAny(['status', 'no_rujukan_jawi', 'catatan_zon', 'pengesahan_lawatan'])) {
                        $activeTab = 'keputusan';
                    } elseif ($errors->hasAny(['masjid_id', 'dokumen_sah', 'pengesahan_maklumat', 'catatan_jawi'])) {
                        $activeTab = 'dokumen';
                    } elseif ($isNewApp) {
                        if (!$isJawiDocApproved || !$isMasjidApproved) {
                            $activeTab = 'dokumen';
                        } elseif (!$hasAppointment && !$isZonConfirmed) {
                            $activeTab = 'lawatan';
                        } else {
                            $activeTab = 'keputusan';
                        }
                    } else {
                        if (!$isMasjidApproved || !$isJawiDocApproved) {
                            $activeTab = 'dokumen';
                        } elseif (!$hasAppointment && !$isZonConfirmed) {
                            $activeTab = 'lawatan';
                        } else {
                            $activeTab = 'keputusan';
                        }
                    }

                    $bukaBorangTemujanji = !$hasAppointment || $errors->hasAny(['tarikh_temujanji', 'masa_temujanji', 'tempat_temujanji', 'catatan']);

                    $labelDokumenPanel = [
                        'MINIT_MESYUARAT'     => 'Minit Mesyuarat Penubuhan',
                        'IC_PENGERUSI'        => 'Salinan IC Pengerusi',
                        'IC_SETIAUSAHA'       => 'Salinan IC Setiausaha',
                        'IC_BENDAHARI'        => 'Salinan IC Bendahari',
                        'PENGESAHAN_KIBLAT'   => 'Surat Pengesahan Arah Kiblat',
                        'SALINAN_IC_AJK'      => 'Salinan IC AJK (Gabungan)',
                        'SALINAN_SENARAI_AJK' => 'Senarai AJK Penaja (PDF)',
                    ];
                @endphp

                <!-- =====================================================
                    PANEL BERFASA PENTADBIR JAWI (3 TAB STEPPER KORPORAT)
                ====================================================== -->
                <div class="jawi-corp-card mb-3 overflow-hidden">
                    <div class="px-3 py-3 border-bottom bg-white d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.03em;">
                                <i class="fa-solid fa-sliders text-primary me-1.5"></i>Proses Pengesahan JAWI
                            </div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $isNewApp ? 'Semakan JAWI → Sokongan Masjid → Lawatan & Sah' : '3 fasa semakan & kelulusan permohonan' }}</div>
                        </div>
                        @if($isZonApproved)
                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">LULUS</span>
                        @elseif($isJawiDocReturnedWaiting || $isZonReturnedWaiting)
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-bold">DIPULANGKAN</span>
                        @elseif($isNewApp && !$isJawiDocApproved)
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-bold">FASA 1</span>
                        @elseif(!$isMasjidApproved)
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-bold">{{ $isMasjidReturnedWaiting ? 'DIPULANGKAN MASJID' : 'MENUNGGU MASJID' }}</span>
                        @elseif($hasAppointment)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold">FASA 3</span>
                        @elseif($isJawiDocApproved)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold">FASA 2</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-bold">FASA 1</span>
                        @endif
                    </div>

                    {{-- NAVIGASI 3 FASA --}}
                    <div class="p-2.5 border-bottom bg-white">
                        <ul class="nav nav-pills nav-fill jawi-side-tabs" id="jawiStepperTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'dokumen' ? 'active' : '' }}"
                                        id="tab-jawi-dokumen"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-jawi-dokumen"
                                        type="button"
                                        role="tab">
                                    @if(!$isNewApp && !$isMasjidApproved)
                                        <i class="fa-solid fa-lock opacity-50 me-1"></i>
                                    @elseif($isJawiDocApproved)
                                        <i class="fa-solid fa-circle-check text-success me-1"></i>
                                    @elseif($isJawiDocReturnedWaiting)
                                        <i class="fa-solid fa-rotate-left text-warning me-1"></i>
                                    @elseif($isJawiDocResubmitted)
                                        <i class="fa-solid fa-paper-plane me-1"></i>
                                    @else
                                        <span class="badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1">1</span>
                                    @endif
                                    Dokumen
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'lawatan' ? 'active' : '' }}"
                                        id="tab-jawi-lawatan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-jawi-lawatan"
                                        type="button"
                                        role="tab">
                                    @if($hasAppointment)
                                        <i class="fa-solid fa-circle-check text-success me-1"></i>
                                    @elseif((!$isJawiDocApproved || !$isMasjidApproved) && !$isZonConfirmed)
                                        <i class="fa-solid fa-lock opacity-50 me-1"></i>
                                    @else
                                        <span class="badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1">2</span>
                                    @endif
                                    Lawatan
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'keputusan' ? 'active' : '' }}"
                                        id="tab-jawi-keputusan"
                                        data-bs-toggle="tab"
                                        data-bs-target="#pane-jawi-keputusan"
                                        type="button"
                                        role="tab">
                                    @if($isZonApproved)
                                        <i class="fa-solid fa-circle-check text-success me-1"></i>
                                    @elseif($isZonReturnedWaiting)
                                        <i class="fa-solid fa-rotate-left text-warning me-1"></i>
                                    @elseif($isZonResubmitted)
                                        <i class="fa-solid fa-paper-plane me-1"></i>
                                    @elseif(!$hasAppointment && !$isZonConfirmed)
                                        <i class="fa-solid fa-lock opacity-50 me-1"></i>
                                    @else
                                        <span class="badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1">3</span>
                                    @endif
                                    Pengesahan
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content p-3" id="jawiStepperTabContent">
                        {{-- =====================================================
                            TAB 1: SEMAKAN MAKLUMAT, KARIAH MASJID & DOKUMEN SOKONGAN
                        ====================================================== --}}
                        <div class="tab-pane fade {{ $activeTab === 'dokumen' ? 'show active' : '' }}" id="pane-jawi-dokumen" role="tabpanel">
                            @if(!$isNewApp && !$isMasjidApproved)
                                <div class="alert {{ $isMasjidReturnedWaiting ? 'alert-warning border-warning' : 'alert-secondary border-0' }} small mb-3">
                                    <div class="fw-bold text-dark mb-1">
                                        <i class="fa-solid {{ $isMasjidReturnedWaiting ? 'fa-rotate-left text-warning-emphasis' : 'fa-mosque text-primary' }} me-1"></i>
                                        @if($isMasjidReturnedWaiting)
                                            Dipulangkan oleh Pentadbir Masjid
                                        @elseif($isMasjidResubmitted)
                                            Menunggu Pengesahan Semula Masjid
                                        @else
                                            Menunggu Tindakan Pentadbir Masjid Kariah
                                        @endif
                                    </div>
                                    <div class="text-secondary" style="font-size: 0.78rem;">
                                        @if($isMasjidReturnedWaiting)
                                            Permohonan ini telah dipulangkan oleh Pentadbir Masjid kepada pemohon untuk pembetulan dan sedang menunggu penghantaran semula.
                                        @elseif($isMasjidResubmitted)
                                            Pemohon telah menghantar semula pembetulan kepada Pentadbir Masjid. Semakan JAWI akan dibuka selepas Masjid menyokong permohonan ini.
                                        @else
                                            Permohonan masih berada pada peringkat <strong>Pentadbir Masjid Kariah ({{ $application->masjid?->nama_masjid ?? $application->kariah_masjid }})</strong>. Anda boleh menyemak maklumat secara <em>lihat sahaja</em>; tindakan JAWI akan dibuka selepas Masjid membuat pengesahan.
                                        @endif
                                    </div>
                                </div>

                                @if($isMasjidReturnedWaiting && !empty($masjidPanelConf?->catatan))
                                    <div class="p-2 bg-light rounded border small mb-3">
                                        <strong>Catatan Masjid:</strong>
                                        <div class="text-danger mt-0.5 fst-italic" style="white-space: pre-wrap;">"{{ $masjidPanelConf->catatan }}"</div>
                                    </div>
                                @endif

                                <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" disabled>
                                    <i class="fa-solid fa-lock me-1"></i> Tindakan JAWI Dikunci (Menunggu Masjid)
                                </button>

                            @elseif($isJawiDocApproved)
                                <div class="alert alert-success border-0 small mb-3">
                                    <div class="fw-bold mb-1">
                                        <i class="fa-solid fa-circle-check me-1"></i> Maklumat &amp; Dokumen Telah Disahkan
                                    </div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        @if($application->masjid?->nama_masjid || $application->kariah_masjid)
                                            Kariah Masjid: <strong>{{ $application->masjid?->nama_masjid ?? $application->kariah_masjid }}</strong><br>
                                        @endif
                                        Oleh: <strong>{{ $jawiDocConf?->confirmedBy?->name ?? 'Pentadbir JAWI' }}</strong><br>
                                        Pada: {{ $jawiDocConf?->confirmed_at ? \Carbon\Carbon::parse($jawiDocConf->confirmed_at)->format('d/m/Y h:i A') : '-' }}
                                    </div>
                                </div>

                                @if($application->documents->isNotEmpty())
                                    <div class="mb-3">
                                        <div class="small fw-bold text-secondary mb-1.5">Senarai Dokumen Disemak:</div>
                                        <div class="list-group list-group-flush border rounded-3 overflow-hidden small">
                                            @foreach($application->documents as $doc)
                                                @php
                                                    $jRaw = strtoupper($doc->jenis_dokumen ?? '');
                                                    $lblDoc = $labelDokumenPanel[$jRaw] ?? ucwords(str_replace('_', ' ', strtolower($jRaw)));
                                                    $fPath = $doc->fail_path ?? $doc->file_path;
                                                @endphp
                                                <div class="list-group-item py-1.5 px-2.5 d-flex justify-content-between align-items-center gap-2">
                                                    <div class="text-truncate">
                                                        <i class="fa-solid fa-circle-check text-success me-1"></i>
                                                        <span class="fw-medium text-dark">{{ $lblDoc }}</span>
                                                    </div>
                                                    @if($fPath)
                                                        <a href="{{ asset('storage/' . $fPath) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2 flex-shrink-0" style="font-size: 0.72rem;">
                                                            Lihat
                                                        </a>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if(!empty($jawiDocConf?->catatan))
                                    <div class="p-2 bg-light rounded border small mb-3">
                                        <strong>Catatan Semakan:</strong>
                                        <div class="text-secondary mt-0.5 fst-italic">"{{ $jawiDocConf->catatan }}"</div>
                                    </div>
                                @endif

                                @if($isNewApp && !$isMasjidApproved)
                                    <div class="alert alert-info border-info-subtle small mb-3">
                                        <div class="fw-bold text-dark mb-1">
                                            <i class="fa-solid fa-mosque text-primary me-1"></i> Menunggu Sokongan Pentadbir Masjid
                                        </div>
                                        <div class="text-secondary" style="font-size: 0.78rem;">
                                            Permohonan telah dihantar kepada Pentadbir Masjid <strong>{{ $application->masjid?->nama_masjid ?? $application->kariah_masjid }}</strong>. Penetapan temujanji lawatan tapak (Fasa 2) akan dibuka selepas sokongan Masjid diterima.
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" disabled>
                                        <i class="fa-solid fa-hourglass-half me-1"></i> Menunggu Sokongan Masjid
                                    </button>
                                @elseif(!$hasAppointment && !$isZonConfirmed)
                                    <button type="button" class="btn btn-primary btn-sm w-100 fw-bold js-switch-jawi-tab" data-target-tab="tab-jawi-lawatan">
                                        Terus ke Fasa 2: Lawatan Tapak <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </button>
                                @else
                                    <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" disabled>
                                        <i class="fa-solid fa-lock me-1"></i> Maklumat &amp; Dokumen Disahkan
                                    </button>
                                @endif

                            @elseif($isJawiDocReturnedWaiting)
                                <div class="alert alert-warning border-warning small mb-3">
                                    <div class="fw-bold text-dark mb-1">
                                        <i class="fa-solid fa-rotate-left text-warning-emphasis me-1"></i> Dipulangkan untuk Pembetulan (Fasa 1)
                                    </div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        Oleh: <strong>{{ $jawiDocConf?->confirmedBy?->name ?? 'Pentadbir JAWI' }}</strong><br>
                                        Pada: {{ $jawiDocConf?->confirmed_at ? \Carbon\Carbon::parse($jawiDocConf->confirmed_at)->format('d/m/Y h:i A') : '-' }}
                                    </div>
                                </div>
                                @if(!empty($jawiDocConf?->catatan))
                                    <div class="p-2 bg-light rounded border small mb-3">
                                        <strong>Catatan Pembetulan:</strong>
                                        <div class="text-danger mt-0.5 fst-italic" style="white-space: pre-wrap;">"{{ $jawiDocConf->catatan }}"</div>
                                    </div>
                                @endif
                                <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" disabled>
                                    <i class="fa-solid fa-hourglass-half me-1"></i> Menunggu Pembetulan Pemohon
                                </button>

                            @else
                                @if($isJawiDocResubmitted)
                                    <div class="alert alert-info border-0 small mb-3">
                                        <div class="fw-bold mb-1">
                                            <i class="fa-solid fa-paper-plane me-1"></i> Pembetulan Dihantar Semula oleh Pemohon
                                        </div>
                                        <div class="text-secondary" style="font-size: 0.78rem;">
                                            Pemohon telah mengemaskini permohonan dan menghantarnya semula terus kepada JAWI untuk semakan semula.
                                            @if(!empty($jawiDocConf?->catatan))
                                                <div class="mt-1 pt-1 border-top border-info-subtle fst-italic">Catatan pembetulan terdahulu: "{{ $jawiDocConf->catatan }}"</div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                                <form action="{{ route('admin.jawi.pengesahan.semakDokumen', $application->id) }}" method="POST" id="formSemakDokumen">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="keputusan" id="inputKeputusanDokumen" value="">

                                    @if($isNewApp)
                                        <div class="mb-3 p-2.5 bg-primary bg-opacity-10 border border-primary-subtle rounded-3">
                                            <label class="form-label fw-bold small text-dark mb-1" for="selectKariahMasjidJawi">
                                                <i class="fa-solid fa-mosque text-primary me-1"></i> Tetapkan Dalam Kariah Masjid <span class="text-danger">*</span>
                                            </label>
                                            <select name="masjid_id" id="selectKariahMasjidJawi" class="form-select form-select-sm @error('masjid_id') is-invalid @enderror">
                                                <option value="">-- Pilih Kariah Masjid --</option>
                                                @foreach($senaraiMasjid ?? [] as $m)
                                                    <option value="{{ $m->id }}" {{ (string) old('masjid_id', $application->masjid_id) === (string) $m->id ? 'selected' : '' }}>
                                                        {{ $m->nama_masjid }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('masjid_id')
                                                <div class="invalid-feedback small">{{ $message }}</div>
                                            @enderror
                                            <div class="form-text" style="font-size: 0.72rem;">
                                                Wajib dipilih sebelum mengesahkan; permohonan akan dihantar kepada Pentadbir Masjid yang dipilih untuk sokongan.
                                            </div>
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1.5">
                                            <span class="small fw-bold text-dark">
                                                <i class="fa-solid fa-folder-open text-primary me-1"></i> Semakan Dokumen Sokongan
                                            </span>
                                            @if($application->documents->isNotEmpty())
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="btnTandakanSemuaDokumen" style="font-size: 0.75rem;">
                                                    Tandakan Semua
                                                </button>
                                            @endif
                                        </div>

                                        @if($application->documents->isNotEmpty())
                                            <div class="border rounded-3 overflow-hidden bg-light-subtle">
                                                @foreach($application->documents as $doc)
                                                    @php
                                                        $jRaw = strtoupper($doc->jenis_dokumen ?? '');
                                                        $lblDoc = $labelDokumenPanel[$jRaw] ?? ucwords(str_replace('_', ' ', strtolower($jRaw)));
                                                        $fPath = $doc->fail_path ?? $doc->file_path;
                                                        $checkedOld = in_array((int) $doc->id, array_map('intval', (array) old('dokumen_sah', [])), true);
                                                    @endphp
                                                    <div class="p-2 px-2.5 border-bottom d-flex justify-content-between align-items-center gap-2 bg-white">
                                                        <div class="form-check m-0 d-flex align-items-center gap-2 overflow-hidden">
                                                            <input class="form-check-input flex-shrink-0 mt-0 chk-dokumen-sah"
                                                                   type="checkbox"
                                                                   name="dokumen_sah[]"
                                                                   value="{{ $doc->id }}"
                                                                   id="chkDoc-{{ $doc->id }}"
                                                                   {{ ($doc->is_disahkan || $checkedOld) ? 'checked' : '' }}>
                                                            <label class="form-check-label small text-dark text-truncate" for="chkDoc-{{ $doc->id }}" title="{{ $lblDoc }}">
                                                                {{ $lblDoc }}
                                                            </label>
                                                        </div>
                                                        @if($fPath)
                                                            <a href="{{ asset('storage/' . $fPath) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2 flex-shrink-0" style="font-size: 0.72rem;" title="Buka & Semak Fail">
                                                                <i class="fa-solid fa-eye me-1"></i>Lihat
                                                            </a>
                                                        @else
                                                            <span class="badge bg-secondary" style="font-size: 0.68rem;">Tiada Fail</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="p-2.5 bg-light rounded border small text-muted text-center">
                                                Tiada fail dokumen sokongan dimuat naik.
                                            </div>
                                        @endif
                                    </div>

                                    <div class="form-check p-2.5 bg-light rounded border mb-3">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" name="pengesahan_maklumat" id="chkPengesahanMaklumat" value="1" {{ old('pengesahan_maklumat') ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold text-dark" for="chkPengesahanMaklumat" style="font-size: 0.78rem;">
                                            Saya mengesahkan bahawa maklumat permohonan (Seksyen 1–7) dan dokumen sokongan telah disemak dan didapati lengkap.
                                        </label>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small" for="catatanSemakDokumen">Catatan Semakan (Wajib jika dipulangkan)</label>
                                        <textarea name="catatan_jawi" id="catatanSemakDokumen" class="form-control form-control-sm" rows="2" placeholder="Masukkan catatan semakan maklumat atau perkara yang perlu dibetulkan oleh pemohon...">{{ old('catatan_jawi') }}</textarea>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="button" id="btnSahkanMaklumatDokumen" class="btn btn-sm btn-success fw-bold py-2 shadow-sm">
                                            <i class="fa-solid fa-circle-check me-1"></i> Sahkan Maklumat &amp; Dokumen
                                        </button>
                                        <button type="button" id="btnTolakMaklumatDokumen" class="btn btn-sm btn-outline-warning text-dark fw-bold">
                                            <i class="fa-solid fa-rotate-left me-1"></i> Pulangkan untuk Pembetulan
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>

                        {{-- =====================================================
                            TAB 2: TEMUJANJI LAWATAN TAPAK
                        ====================================================== --}}
                        <div class="tab-pane fade {{ $activeTab === 'lawatan' ? 'show active' : '' }}" id="pane-jawi-lawatan" role="tabpanel">
                            @if(!$isJawiDocApproved && !$isZonConfirmed)
                                <div class="alert alert-warning border-0 small mb-3">
                                    <i class="fa-solid fa-lock me-1"></i>
                                    Sila sahkan <strong>Fasa 1: Dokumen{{ $isNewApp ? ' & Kariah Masjid' : '' }}</strong> terlebih dahulu.
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm w-100 fw-semibold js-switch-jawi-tab" data-target-tab="tab-jawi-dokumen">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Pergi ke Fasa 1: Dokumen
                                </button>
                            @elseif(!$isMasjidApproved)
                                <div class="alert alert-info border-0 small mb-3">
                                    <i class="fa-solid fa-mosque me-1"></i>
                                    Penetapan temujanji lawatan tapak hanya dibuka selepas <strong>Pentadbir Masjid Kariah ({{ $application->masjid?->nama_masjid ?? $application->kariah_masjid ?? 'Masjid' }})</strong> memberikan sokongan.
                                </div>
                                <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold js-switch-jawi-tab" data-target-tab="tab-jawi-dokumen">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Tab Dokumen
                                </button>
                            @else
                                @if($hasAppointment)
                                    <div class="card border-primary border-opacity-25 bg-primary bg-opacity-10 rounded-3 mb-3 p-3 shadow-sm">
                                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-primary border-opacity-25">
                                            <div class="fw-bold text-primary small">
                                                <i class="fa-solid fa-calendar-check me-1"></i> Temujanji Aktif ({{ $allAppointments->count() }} Rekod)
                                            </div>
                                            <span class="badge bg-primary">AKTIF</span>
                                        </div>
                                        <div class="row g-2 small text-dark">
                                            <div class="col-6">
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">Tarikh:</span>
                                                <strong class="text-primary">{{ $appointment->tarikh_temujanji ? $appointment->tarikh_temujanji->format('d/m/Y') : '-' }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">Masa:</span>
                                                <strong class="text-primary">{{ $appointment->masa_temujanji ? \Carbon\Carbon::parse($appointment->masa_temujanji)->format('h:i A') : '-' }}</strong>
                                            </div>
                                            <div class="col-12 mt-1">
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">Lokasi:</span>
                                                <strong><i class="fa-solid fa-location-dot me-1 text-danger"></i>{{ $appointment->tempat }}</strong>
                                            </div>
                                            @if($appointment->catatan)
                                                <div class="col-12 mt-1">
                                                    <div class="bg-white p-2 rounded border text-secondary small">{{ $appointment->catatan }}</div>
                                                </div>
                                            @endif
                                            @if($appointment->ditetapkanOleh)
                                                <div class="col-12 mt-1 text-muted" style="font-size: 0.7rem;">
                                                    Oleh: <strong>{{ $appointment->ditetapkanOleh->name }}</strong> ({{ $appointment->created_at?->format('d/m/Y h:i A') }})
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if($allAppointments->count() > 1)
                                    <div class="accordion mb-3" id="accordionSejarahTemujanji">
                                        <div class="accordion-item border rounded-3 overflow-hidden">
                                            <h2 class="accordion-header" id="headingSejarah">
                                                <button class="accordion-button collapsed py-2 px-3 bg-light text-dark fw-bold small" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSejarah">
                                                    <i class="fa-solid fa-clock-rotate-left me-2 text-secondary"></i> Sejarah Temujanji ({{ $allAppointments->count() - 1 }})
                                                </button>
                                            </h2>
                                            <div id="collapseSejarah" class="accordion-collapse collapse" data-bs-parent="#accordionSejarahTemujanji">
                                                <div class="accordion-body p-2 bg-light">
                                                    @foreach($allAppointments->skip(1) as $oldApt)
                                                        <div class="card mb-2 p-2 border-0 shadow-sm bg-white rounded-2 small">
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <strong class="text-secondary">{{ $oldApt->tarikh_temujanji?->format('d/m/Y') }}</strong>
                                                                <span class="badge bg-secondary opacity-75">REKOD LAMA</span>
                                                            </div>
                                                            <div class="text-dark" style="font-size: 0.75rem;">
                                                                {{ $oldApt->masa_temujanji ? \Carbon\Carbon::parse($oldApt->masa_temujanji)->format('h:i A') : '-' }} | {{ $oldApt->tempat }}
                                                            </div>
                                                            @if($oldApt->catatan)
                                                                <div class="text-muted mt-1 fst-italic" style="font-size: 0.72rem;">"{{ $oldApt->catatan }}"</div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if($isZonConfirmed)
                                    <div class="alert alert-secondary py-2 px-3 small rounded-3 mb-0 border-0 bg-secondary bg-opacity-10 text-secondary">
                                        <i class="fa-solid fa-lock me-1"></i> Keputusan akhir telah dibuat. Temujanji dikunci.
                                    </div>
                                @else
                                    @if($hasAppointment)
                                        <div class="d-grid gap-2 mb-2">
                                            <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-bs-toggle="collapse" data-bs-target="#collapseFormTemujanji">
                                                <i class="fa-solid fa-calendar-plus me-1"></i> Tetapkan Temujanji Baharu
                                            </button>
                                            <button type="button" class="btn btn-primary btn-sm fw-bold js-switch-jawi-tab" data-target-tab="tab-jawi-keputusan">
                                                Terus ke Fasa 3: Keputusan Akhir <i class="fa-solid fa-arrow-right ms-1"></i>
                                            </button>
                                        </div>
                                    @endif

                                    <div class="collapse {{ $bukaBorangTemujanji ? 'show' : '' }}" id="collapseFormTemujanji">
                                        <div class="border rounded-3 p-3 bg-light-subtle mt-2">
                                            @if($hasAppointment)
                                                <div class="alert alert-info py-1.5 px-2.5 small rounded-2 mb-2 border-0 bg-info bg-opacity-10 text-info" style="font-size: 0.75rem;">
                                                    <i class="fa-solid fa-circle-info me-1"></i> Borang untuk <strong>temujanji baharu</strong>. Rekod lama kekal dalam sejarah.
                                                </div>
                                            @endif
                                            <form action="{{ route('admin.jawi.pengesahan.temujanji', $application->id) }}" method="POST">
                                                @csrf
                                                <div class="row g-2 mb-2">
                                                    <div class="col-6">
                                                        <label for="tarikhTemujanji" class="form-label small fw-semibold mb-1">Tarikh</label>
                                                        <input type="date" name="tarikh_temujanji" id="tarikhTemujanji" class="form-control form-control-sm" value="{{ old('tarikh_temujanji') }}" {{ $kunciTemujanji ? 'disabled' : 'required' }}>
                                                    </div>
                                                    <div class="col-6">
                                                        <label for="masaTemujanji" class="form-label small fw-semibold mb-1">Masa</label>
                                                        <input type="time" name="masa_temujanji" id="masaTemujanji" class="form-control form-control-sm" value="{{ old('masa_temujanji') }}" {{ $kunciTemujanji ? 'disabled' : 'required' }}>
                                                    </div>
                                                </div>
                                                <div class="mb-2">
                                                    <label for="tempatTemujanji" class="form-label small fw-semibold mb-1">Tempat / Lokasi</label>
                                                    <input type="text" name="tempat_temujanji" id="tempatTemujanji" class="form-control form-control-sm" value="{{ old('tempat_temujanji', $appointment?->tempat ?? 'Pejabat JAWI / Tapak Surau') }}" placeholder="Contoh: Pejabat JAWI / Tapak Surau" {{ $kunciTemujanji ? 'disabled' : 'required' }}>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="catatanTemujanji" class="form-label small fw-semibold mb-1">Catatan / Arahan (Opsional)</label>
                                                    <textarea name="catatan" id="catatanTemujanji" class="form-control form-control-sm" rows="2" placeholder="Sila bawa dokumen sokongan berkaitan..." {{ $kunciTemujanji ? 'disabled' : '' }}>{{ old('catatan') }}</textarea>
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold shadow-sm">
                                                    <i class="fa-solid fa-calendar-plus me-1"></i> Simpan Temujanji Lawatan
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>

                        {{-- =====================================================
                            TAB 3: KEPUTUSAN AKHIR SELEPAS LAWATAN TAPAK
                        ====================================================== --}}
                        <div class="tab-pane fade {{ $activeTab === 'keputusan' ? 'show active' : '' }}" id="pane-jawi-keputusan" role="tabpanel">
                            @php
                                $keputusanAkhir = $isZonConfirmed ? $zonConf : null;
                            @endphp

                            @if($keputusanAkhir)
                                <div class="alert {{ $keputusanAkhir->status === 'APPROVED' ? 'alert-success' : 'alert-warning border-warning' }} small mb-3">
                                    <div class="fw-bold mb-1 text-dark">
                                        @if($keputusanAkhir->status === 'APPROVED')
                                            <i class="fa-solid fa-circle-check text-success me-1"></i> Permohonan Telah Diluluskan
                                        @else
                                            <i class="fa-solid fa-rotate-left text-warning-emphasis me-1"></i> Dipulangkan untuk Pembetulan (Fasa 3)
                                        @endif
                                    </div>
                                    @if($keputusanAkhir->confirmed_at)
                                        Pada {{ \Carbon\Carbon::parse($keputusanAkhir->confirmed_at)->format('d/m/Y h:i A') }}
                                    @endif
                                </div>

                                @if($keputusanAkhir->status === 'APPROVED' && $application->surau?->no_rujukan_jawi)
                                    <div class="p-2.5 bg-primary bg-opacity-10 rounded border border-primary-subtle small mb-3">
                                        <div class="text-muted" style="font-size: 0.72rem;">No. Pendaftaran / Rujukan JAWI</div>
                                        <div class="fw-bold font-monospace text-primary">{{ $application->surau->no_rujukan_jawi }}</div>
                                    </div>
                                @endif

                                @if(!empty($keputusanAkhir->catatan))
                                    <div class="p-2 bg-light rounded border small mb-3">
                                        <strong>{{ $keputusanAkhir->status === 'APPROVED' ? 'Hasil Lawatan Tapak:' : 'Catatan Pembetulan:' }}</strong>
                                        <div class="{{ $keputusanAkhir->status === 'APPROVED' ? 'text-secondary' : 'text-danger' }} mt-1 fst-italic" style="white-space: pre-wrap;">"{{ $keputusanAkhir->catatan }}"</div>
                                    </div>
                                @endif

                                <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" disabled>
                                    @if($keputusanAkhir->status === 'APPROVED')
                                        <i class="fa-solid fa-lock me-1"></i> Keputusan Telah Disimpan &amp; Dikunci
                                    @else
                                        <i class="fa-solid fa-hourglass-half me-1"></i> Menunggu Pembetulan Pemohon
                                    @endif
                                </button>

                            @elseif(!$isMasjidApproved)
                                <div class="alert alert-secondary border-0 small mb-3">
                                    <i class="fa-solid fa-lock me-1"></i>
                                    Keputusan akhir hanya boleh dibuat selepas <strong>Pentadbir Masjid Kariah</strong> dan fasa semakan JAWI diselesaikan.
                                </div>
                                <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold js-switch-jawi-tab" data-target-tab="tab-jawi-dokumen">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Tab Dokumen
                                </button>
                            @elseif(!$hasAppointment)
                                <div class="alert alert-warning border-0 small mb-3">
                                    <i class="fa-solid fa-lock me-1"></i>
                                    Sila tetapkan temujanji lawatan tapak di <strong>Fasa 2: Lawatan</strong> terlebih dahulu sebelum membuat keputusan akhir.
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm w-100 fw-semibold js-switch-jawi-tab" data-target-tab="{{ $isJawiDocApproved ? 'tab-jawi-lawatan' : 'tab-jawi-dokumen' }}">
                                    <i class="fa-solid fa-arrow-left me-1"></i> {{ $isJawiDocApproved ? 'Pergi ke Fasa 2: Lawatan' : 'Pergi ke Fasa 1: Dokumen' }}
                                </button>
                            @else
                                @if($isZonResubmitted)
                                    <div class="alert alert-info border-0 small mb-3">
                                        <div class="fw-bold mb-1">
                                            <i class="fa-solid fa-paper-plane me-1"></i> Pembetulan Dihantar Semula oleh Pemohon
                                        </div>
                                        <div class="text-secondary" style="font-size: 0.78rem;">
                                            Pemohon telah mengemaskini permohonan dan menghantarnya semula terus kepada JAWI untuk keputusan akhir.
                                            @if(!empty($zonConf?->catatan))
                                                <div class="mt-1 pt-1 border-top border-info-subtle fst-italic">Catatan pembetulan terdahulu: "{{ $zonConf->catatan }}"</div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                                <form action="{{ route('admin.jawi.pengesahan.keputusanAkhir', $application->id) }}" method="POST" id="formKeputusanAkhir">
                                    @csrf
                                    @method('PUT')

                                    <div class="form-check p-2.5 bg-light rounded border mb-3">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" name="pengesahan_lawatan" id="pengesahanLawatan" value="1" checked>
                                        <label class="form-check-label small fw-semibold text-dark" for="pengesahanLawatan" style="font-size: 0.78rem;">
                                            <i class="fa-solid fa-clipboard-check text-success me-1"></i>
                                            Lawatan tapak ke <u>{{ $application->nama_surau }}</u> telah selesai dijalankan.
                                        </label>
                                    </div>

                                    @if($isNewApp)
                                        <input type="hidden" name="status" id="selectStatusAkhir" value="APPROVED">
                                    @else
                                        <div class="mb-2.5">
                                            <label class="form-label fw-semibold small mb-1">Status Kelulusan</label>
                                            <select name="status" id="selectStatusAkhir" class="form-select form-select-sm" required>
                                                <option value="">-- Pilih Keputusan --</option>
                                                <option value="APPROVED" {{ old('status', 'APPROVED') === 'APPROVED' ? 'selected' : '' }}>LULUS / SAHKAN PERMOHONAN</option>
                                                <option value="REJECTED" {{ old('status') === 'REJECTED' ? 'selected' : '' }}>PULANGKAN UNTUK PEMBETULAN</option>
                                            </select>
                                        </div>
                                    @endif

                                    @php
                                        $perluNoRujukan = !$application->isRevision() && empty($application->surau?->no_rujukan_jawi);
                                        $nilaiCadanganJawi = old('no_rujukan_jawi', $cadanganNoRujukanJawi ?? \App\Models\Surau::cadanganNoRujukanJawi());
                                    @endphp

                                    @if($perluNoRujukan)
                                        <div class="mb-2.5" id="wrapNoRujukanJawi">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label fw-semibold small mb-0" for="inputNoRujukanJawi">
                                                    No. Rujukan JAWI <span class="text-danger">*</span>
                                                </label>
                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle" style="font-size: 0.65rem;">
                                                    Auto-Jana
                                                </span>
                                            </div>
                                            <input type="text"
                                                   name="no_rujukan_jawi"
                                                   id="inputNoRujukanJawi"
                                                   class="form-control form-control-sm font-monospace @error('no_rujukan_jawi') is-invalid @enderror"
                                                   value="{{ $nilaiCadanganJawi }}"
                                                   placeholder="Cth: JAWI/SRU/{{ date('Y') }}/0001"
                                                   required>
                                            @error('no_rujukan_jawi')
                                                <div class="invalid-feedback small">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    @elseif($application->surau?->no_rujukan_jawi)
                                        <div class="mb-2.5 p-2 bg-light rounded border small">
                                            <div class="text-muted" style="font-size: 0.72rem;">No. Pendaftaran JAWI Sedia Ada</div>
                                            <div class="fw-bold font-monospace text-dark">{{ $application->surau->no_rujukan_jawi }}</div>
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small mb-1" id="labelCatatanZonAkhir" for="catatanZonAkhir">
                                            @if($isNewApp)
                                                Hasil Lawatan Tapak <span class="text-danger">*</span>
                                            @else
                                                Laporan / Catatan Lawatan Tapak
                                            @endif
                                        </label>
                                        <textarea name="catatan_zon" id="catatanZonAkhir" class="form-control form-control-sm @error('catatan_zon') is-invalid @enderror" rows="3" placeholder="{{ $isNewApp ? 'Masukkan hasil dan dapatan lawatan tapak...' : 'Masukkan ulasan lawatan tapak atau sebab pembetulan...' }}" {{ $isNewApp ? 'required' : '' }}>{{ $isNewApp ? old('catatan_zon') : old('catatan_zon', 'Lawatan tapak telah dilaksanakan dan premis surau didapati mematuhi syarat yang ditetapkan.') }}</textarea>
                                        @error('catatan_zon')
                                            <div class="invalid-feedback small">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <details class="mb-3 small text-secondary bg-light rounded border p-2">
                                        <summary class="fw-semibold text-dark" style="cursor: pointer; font-size: 0.76rem;">
                                            <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i> Tindakan Automatik Selepas Pengesahan
                                        </summary>
                                        <ul class="ps-3 mt-1.5 mb-0" style="font-size: 0.74rem;">
                                            <li>Surau didaftarkan ke direktori bersama No. Pendaftaran JAWI.</li>
                                            <li>Pemohon didaftarkan sebagai Pentadbir Surau.</li>
                                            <li>E-mel pengesahan (CC Pentadbir Masjid) &amp; pautan pengaktifan akaun dihantar automatik.</li>
                                        </ul>
                                    </details>

                                    <button type="submit" class="btn btn-success btn-sm w-100 fw-bold py-2 shadow-sm" style="background-color:#15803d; border-color:#15803d;">
                                        <i class="fa-solid fa-check-double me-1"></i> {{ $isNewApp ? 'Sahkan Permohonan' : 'Simpan Keputusan Akhir' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                        {{-- Seksyen Sahkan Minit Mesyuarat & Semak Permohonan disembunyikan buat sementara.
                             Tukar kepada true untuk memaparkannya semula. --}}
                        @php $paparMinitDanSemakan = false; @endphp

                        @if($paparMinitDanSemakan)
                        <!-- =================================================
                            A. SAHKAN MINIT MESYUARAT
                        ================================================== -->

                        <div class="border rounded-3 mb-3 overflow-hidden">

                            <div class="bg-light px-3 py-2 border-bottom">

                                <div class="fw-bold small">

                                    <i class="fa-solid fa-file-signature text-primary me-2"></i>

                                    Sahkan Minit Mesyuarat

                                </div>

                            </div>


                            <div class="p-3">

                                @if(
                                    isset($application->meetingMinutes)
                                    && $application->meetingMinutes->count() > 0
                                )

                                    @foreach($application->meetingMinutes as $minut)

                                        @php
                                            $minutPath =
                                                $minut->fail_path
                                                ?? $minut->file_path;
                                        @endphp


                                        <div class="border rounded-3 p-3 mb-2">

                                            <!-- TAJUK -->
                                            <div class="fw-bold small text-dark mb-2">

                                                <i class="fa-solid fa-file-lines me-1 text-muted"></i>

                                                Minit Mesyuarat Penubuhan

                                                @if($minut->tahun_minit)
                                                    ({{ $minut->tahun_minit }})
                                                @endif

                                            </div>


                                            <!-- STATUS -->
                                            <div class="mb-2">

                                                <small class="text-muted d-block mb-1">
                                                    Status Pengesahan
                                                </small>

                                                @if(!empty($minut->catatan_semakan))

                                                    <div class="alert alert-light border mt-2 mb-2">

                                                        <div class="fw-bold small text-dark mb-1">
                                                            <i class="fa-solid fa-comment-dots text-primary me-1"></i>
                                                            Catatan Semakan JAWI
                                                        </div>

                                                        <div class="small text-muted">
                                                            {{ $minut->catatan_semakan }}
                                                        </div>

                                                    </div>

                                                @endif

                                                @if($minut->status_pengesahan === 'DISAHKAN')

                                                    <span class="badge bg-success">
                                                        <i class="fa-solid fa-check me-1"></i>
                                                        DISAHKAN
                                                    </span>

                                                @elseif($minut->status_pengesahan === 'DITOLAK')

                                                    <span class="badge bg-danger">
                                                        <i class="fa-solid fa-xmark me-1"></i>
                                                        DITOLAK
                                                    </span>

                                                @else

                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fa-solid fa-clock me-1"></i>
                                                        DALAM SEMAKAN
                                                    </span>

                                                @endif

                                            </div>


                                            <!-- LIHAT FAIL -->
                                            @if($minutPath)

                                                <a
                                                    href="{{ asset('storage/' . $minutPath) }}"
                                                    target="_blank"
                                                    class="btn btn-sm btn-outline-dark w-100 mb-2">

                                                    <i class="fa-solid fa-eye me-1"></i>
                                                    Lihat Fail Minit

                                                </a>

                                            @endif


                                            <!-- FORM PENGESAHAN -->
                                            <form
                                                action="{{ route(
                                                    'admin.jawi.pengesahan.sahkanMinit',
                                                    $minut->id
                                                ) }}"
                                                method="POST"
                                                id="formMinit-{{ $minut->id }}">

                                                @csrf
                                                @method('PUT')


                                                <input
                                                    type="hidden"
                                                    name="status_pengesahan"
                                                    id="statusMinitInput-{{ $minut->id }}"
                                                    value="">


                                                <input
                                                    type="hidden"
                                                    name="catatan"
                                                    id="catatanMinitInput-{{ $minut->id }}"
                                                    value="">


                                                <div class="d-grid gap-2">

                                                    @if(
                                                        strtoupper(trim($minut->status_pengesahan ?? ''))
                                                        !== 'DISAHKAN'
                                                        &&
                                                        strtoupper(trim($minut->status_pengesahan ?? ''))
                                                        !== 'DITOLAK'
                                                    )

                                                        <!-- ================================================
                                                            SAHKAN MINIT
                                                        ================================================= -->

                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-success fw-bold"
                                                            onclick="sahkanMinitWithSwal(
                                                                {{ $minut->id }},
                                                                'DISAHKAN'
                                                            )">

                                                            <i class="fa-solid fa-check me-1"></i>

                                                            Sahkan Minit

                                                        </button>


                                                        <!-- ================================================
                                                            TOLAK MINIT
                                                        ================================================= -->

                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-outline-danger fw-bold"
                                                            onclick="sahkanMinitWithSwal(
                                                                {{ $minut->id }},
                                                                'DITOLAK'
                                                            )">

                                                            <i class="fa-solid fa-xmark me-1"></i>

                                                            Tolak Minit

                                                        </button>

                                                    @endif

                                                </div>

                                            </form>

                                        </div>

                                    @endforeach

                                @else

                                    <div class="text-center text-muted small py-3">

                                        <i class="fa-solid fa-folder-xmark me-1"></i>

                                        Tiada fail minit mesyuarat.

                                    </div>

                                @endif

                            </div>

                        </div>


                        <!-- =================================================
                            B. SEMAK PERMOHONAN
                        ================================================== -->

                        <div class="border rounded-3 mb-3 overflow-hidden">

                            <div class="bg-light px-3 py-2 border-bottom">

                                <div class="fw-bold small">

                                    <i class="fa-solid fa-clipboard-check text-success me-2"></i>

                                    Semak Permohonan

                                </div>

                            </div>


                            <div class="p-3">

                                @php
                                    $jawiConfirmation = $application->jawiConfirmation;
                                    $isJawiConfirmed = in_array($jawiConfirmation?->status ?? '', ['APPROVED', 'REJECTED']);
                                @endphp

                                <form
                                    action="{{ route(
                                        'admin.jawi.pengesahan.updateStatus',
                                        $application->id
                                    ) }}"
                                    method="POST"
                                    id="formKelulusanJawi">

                                    @csrf
                                    @method('PUT')


                                    <!-- =================================================
                                        STATUS SEDIA ADA
                                    ================================================== -->

                                    <div class="mb-3">

                                        <label class="form-label small fw-semibold">
                                            Status Semasa JAWI
                                        </label>

                                        <div>

                                            @if(($jawiConfirmation?->status ?? null) === 'APPROVED')

                                                <span class="badge bg-success">

                                                    <i class="fa-solid fa-circle-check me-1"></i>

                                                    DISAHKAN (LULUS)

                                                </span>

                                            @elseif(($jawiConfirmation?->status ?? null) === 'REJECTED')

                                                <span class="badge bg-danger">

                                                    <i class="fa-solid fa-circle-xmark me-1"></i>

                                                    DITOLAK

                                                </span>

                                            @else

                                                <span class="badge bg-warning text-dark">

                                                    <i class="fa-solid fa-clock me-1"></i>

                                                    DALAM SEMAKAN

                                                </span>

                                            @endif

                                        </div>

                                        @if($jawiConfirmation?->confirmed_at)
                                            <div class="small text-muted mt-2">
                                                <i class="fa-regular fa-calendar me-1"></i> Tarikh Semakan: {{ $jawiConfirmation->confirmed_at->format('d/m/Y h:i A') }}
                                            </div>
                                        @endif

                                    </div>

                                    @if($isJawiConfirmed)
                                        <div class="alert alert-info py-2 px-3 small rounded-3 mb-3 border-0 bg-info bg-opacity-10 text-info">
                                            <i class="fa-solid fa-lock me-1"></i> Pengesahan permohonan ini telah dilengkapkan dan dikunci.
                                        </div>
                                    @endif


                                    <!-- =================================================
                                        KEPUTUSAN
                                    ================================================== -->

                                    <div class="mb-3">

                                        <label
                                            for="selectStatusJawi"
                                            class="form-label small fw-semibold">

                                            Keputusan JAWI

                                        </label>


                                        <select
                                            name="status_jawi"
                                            id="selectStatusJawi"
                                            class="form-select"
                                            {{ $isJawiConfirmed ? 'disabled' : 'required' }}>

                                            <option value="">
                                                -- Pilih Keputusan --
                                            </option>

                                            <option value="APPROVED" {{ ($jawiConfirmation?->status ?? '') === 'APPROVED' ? 'selected' : '' }}>

                                                LULUS / SAHKAN

                                            </option>

                                            <option value="REJECTED" {{ ($jawiConfirmation?->status ?? '') === 'REJECTED' ? 'selected' : '' }}>

                                                TOLAK PERMOHONAN

                                            </option>

                                        </select>

                                    </div>


                                    <!-- =================================================
                                        CATATAN
                                    ================================================== -->

                                    <div class="mb-3">

                                        <label
                                            for="catatanJawi"
                                            class="form-label small fw-semibold">

                                            Catatan / Ulasan JAWI

                                        </label>


                                        <textarea
                                            name="catatan_jawi"
                                            id="catatanJawi"
                                            class="form-control"
                                            rows="3"
                                            {{ $isJawiConfirmed ? 'disabled' : '' }}
                                            placeholder="Catatan akan diisi melalui pilihan ulasan...">{{ $jawiConfirmation?->catatan ?? '' }}</textarea>

                                    </div>


                                    <!-- =================================================
                                        SIMPAN
                                    ================================================== -->

                                    @if($isJawiConfirmed)
                                        <button
                                            type="button"
                                            class="btn btn-secondary w-100 fw-bold shadow-sm opacity-75"
                                            disabled>

                                            <i class="fa-solid fa-lock me-1"></i>

                                            Keputusan Telah Disahkan

                                        </button>
                                    @else
                                        <button
                                            type="submit"
                                            class="btn btn-success w-100 fw-bold"
                                            id="btnSimpanJawi">

                                            <i class="fa-solid fa-floppy-disk me-1"></i>

                                            Simpan Keputusan JAWI

                                        </button>
                                    @endif

                                </form>

                            </div>

                        </div>

                        @endif

                    </div>

                </div>


            </div>

        </div>

    </div>
</div>

<!-- Script Pengesahan SweetAlert2 Sebelum Simpan Keputusan -->
<script>
    document.addEventListener('DOMContentLoaded', function () {

        const formKelulusanJawi =
            document.getElementById('formKelulusanJawi');


        if (!formKelulusanJawi) {
            return;
        }


        formKelulusanJawi.addEventListener('submit', function (e) {

            e.preventDefault();


            const statusSelect =
                document.getElementById('selectStatusJawi');

            const catatanInput =
                document.getElementById('catatanJawi');


            const status =
                statusSelect.value;


            /*
            |--------------------------------------------------------------------------
            | PASTIKAN KEPUTUSAN DIPILIH
            |--------------------------------------------------------------------------
            */

            if (!status) {

                Swal.fire({
                    icon: 'warning',
                    title: 'Keputusan Belum Dipilih',
                    text: 'Sila pilih keputusan JAWI terlebih dahulu.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#198754'
                });

                return;
            }


            /*
            |--------------------------------------------------------------------------
            | CATATAN RASMI - DISAHKAN
            |--------------------------------------------------------------------------
            */

            const catatanDisahkan = [

                {
                    text: 'Permohonan lengkap dan memenuhi keperluan',
                    value: 'Permohonan telah disemak dan didapati lengkap serta memenuhi keperluan yang ditetapkan.'
                },

                {
                    text: 'Permohonan telah disemak dan disahkan',
                    value: 'Permohonan telah disemak dan disahkan di peringkat Pentadbir JAWI untuk tindakan selanjutnya.'
                },

                {
                    text: 'Disahkan untuk lawatan tapak',
                    value: 'Permohonan telah disemak dan disahkan oleh pihak JAWI untuk tindakan lawatan tapak.'
                },

                {
                    text: 'Disahkan untuk proses selanjutnya',
                    value: 'Permohonan telah disemak dan didapati teratur serta disahkan untuk melalui proses selanjutnya.'
                },

                {
                    text: 'Memenuhi keperluan yang ditetapkan',
                    value: 'Permohonan telah disemak dan didapati memenuhi keperluan serta syarat yang ditetapkan oleh pihak JAWI.'
                }

            ];


            /*
            |--------------------------------------------------------------------------
            | CATATAN RASMI - DITOLAK
            |--------------------------------------------------------------------------
            */

            const catatanDitolak = [

                {
                    text: 'Maklumat tidak lengkap',
                    value: 'Permohonan telah disemak dan didapati terdapat maklumat yang tidak lengkap. Sila semak, lengkapkan dan kemukakan permohonan semula.'
                },

                {
                    text: 'Tidak memenuhi keperluan yang ditetapkan',
                    value: 'Permohonan yang dikemukakan didapati tidak memenuhi keperluan yang ditetapkan oleh pihak JAWI. Sila buat penambahbaikan yang diperlukan sebelum mengemukakan permohonan semula.'
                },

                {
                    text: 'Dokumen / maklumat perlu diperbetulkan',
                    value: 'Hasil semakan mendapati terdapat dokumen atau maklumat yang perlu diperbetulkan. Sila buat pembetulan yang berkaitan dan kemukakan permohonan semula.'
                },

                {
                    text: 'Permohonan tidak dapat dipertimbangkan',
                    value: 'Permohonan tidak dapat dipertimbangkan pada masa ini kerana tidak memenuhi keperluan yang ditetapkan. Pemohon boleh mengemukakan permohonan baharu setelah membuat penambahbaikan yang diperlukan.'
                },

                {
                    text: 'Sila buat permohonan semula',
                    value: 'Permohonan telah ditolak di peringkat Pentadbir JAWI. Sekiranya masih berhasrat untuk mendaftarkan surau, sila buat permohonan semula dengan memastikan semua maklumat dan dokumen yang diperlukan adalah lengkap.'
                },

                {
                    text: 'Tidak memenuhi syarat pendaftaran',
                    value: 'Permohonan telah disemak dan didapati tidak memenuhi syarat pendaftaran yang ditetapkan. Pemohon boleh membuat permohonan semula setelah memenuhi keperluan yang ditetapkan.'
                }

            ];


            /*
            |--------------------------------------------------------------------------
            | TENTUKAN SENARAI CATATAN
            |--------------------------------------------------------------------------
            */

            const isDitolak =
                status === 'REJECTED';


            const catatanOptions =
                isDitolak
                    ? catatanDitolak
                    : catatanDisahkan;


            /*
            |--------------------------------------------------------------------------
            | BINA DROPDOWN
            |--------------------------------------------------------------------------
            */

            let optionsHtml = '';


            catatanOptions.forEach(function (option, index) {

                optionsHtml += `

                    <option
                        value="${option.value}"
                        ${index === 0 ? 'selected' : ''}>

                        ${option.text}

                    </option>

                `;

            });


            /*
            |--------------------------------------------------------------------------
            | PILIHAN CATATAN LAIN
            |--------------------------------------------------------------------------
            */

            optionsHtml += `

                <option value="LAIN">
                    Catatan lain
                </option>

            `;


            /*
            |--------------------------------------------------------------------------
            | SWEETALERT
            |--------------------------------------------------------------------------
            */

            Swal.fire({

                title: isDitolak
                    ? 'Tolak Permohonan'
                    : 'Sahkan Permohonan',


                html: `

                    <div class="text-start">

                        <div class="mb-3">

                            <label
                                for="swalCatatanJawi"
                                class="form-label fw-bold">

                                Catatan / Ulasan JAWI

                            </label>


                            <select
                                id="swalCatatanJawi"
                                class="form-select">

                                ${optionsHtml}

                            </select>

                        </div>


                        <div
                            id="swalCatatanJawiLainWrapper"
                            style="display:none;">

                            <label
                                for="swalCatatanJawiLain"
                                class="form-label fw-bold">

                                Catatan Lain

                            </label>


                            <textarea
                                id="swalCatatanJawiLain"
                                class="form-control"
                                rows="4"
                                maxlength="1000"
                                placeholder="Masukkan catatan / ulasan rasmi JAWI..."></textarea>


                            <div class="form-text">

                                Maksimum 1000 aksara.

                            </div>

                        </div>

                    </div>

                `,


                icon: isDitolak
                    ? 'warning'
                    : 'question',


                showCancelButton: true,


                confirmButtonText: isDitolak

                    ? '<i class="fa-solid fa-xmark me-1"></i> Ya, Tolak Permohonan'

                    : '<i class="fa-solid fa-check me-1"></i> Ya, Sahkan Permohonan',


                cancelButtonText:
                    '<i class="fa-solid fa-arrow-left me-1"></i> Batal',


                confirmButtonColor:
                    isDitolak
                        ? '#dc3545'
                        : '#198754',


                cancelButtonColor: '#6c757d',


                reverseButtons: true,


                focusConfirm: false,


                /*
                |--------------------------------------------------------------------------
                | SWEETALERT DIBUKA
                |--------------------------------------------------------------------------
                */

                didOpen: function () {

                    const select =
                        document.getElementById(
                            'swalCatatanJawi'
                        );


                    const wrapper =
                        document.getElementById(
                            'swalCatatanJawiLainWrapper'
                        );


                    const textarea =
                        document.getElementById(
                            'swalCatatanJawiLain'
                        );


                    select.addEventListener(
                        'change',
                        function () {

                            if (this.value === 'LAIN') {

                                wrapper.style.display =
                                    'block';


                                setTimeout(function () {

                                    textarea.focus();

                                }, 100);

                            } else {

                                wrapper.style.display =
                                    'none';


                                textarea.value = '';

                            }

                        }
                    );

                },


                /*
                |--------------------------------------------------------------------------
                | VALIDASI CATATAN
                |--------------------------------------------------------------------------
                */

                preConfirm: function () {

                    const select =
                        document.getElementById(
                            'swalCatatanJawi'
                        );


                    const textarea =
                        document.getElementById(
                            'swalCatatanJawiLain'
                        );


                    let catatan =
                        select.value;


                    /*
                    |--------------------------------------------------------------------------
                    | CATATAN LAIN
                    |--------------------------------------------------------------------------
                    */

                    if (catatan === 'LAIN') {

                        catatan =
                            textarea.value.trim();


                        if (!catatan) {

                            Swal.showValidationMessage(
                                'Sila masukkan catatan / ulasan JAWI.'
                            );

                            textarea.focus();

                            return false;
                        }


                        if (catatan.length > 1000) {

                            Swal.showValidationMessage(
                                'Catatan tidak boleh melebihi 1000 aksara.'
                            );

                            return false;
                        }

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | PASTIKAN CATATAN ADA
                    |--------------------------------------------------------------------------
                    */

                    if (!catatan) {

                        Swal.showValidationMessage(
                            'Sila pilih catatan / ulasan JAWI.'
                        );

                        return false;
                    }


                    return catatan;

                }

            }).then(function (result) {

                /*
                |--------------------------------------------------------------------------
                | BATAL
                |--------------------------------------------------------------------------
                */

                if (!result.isConfirmed) {
                    return;
                }


                /*
                |--------------------------------------------------------------------------
                | SIMPAN CATATAN KE TEXTAREA ASAL
                |--------------------------------------------------------------------------
                */

                catatanInput.value =
                    result.value;


                /*
                |--------------------------------------------------------------------------
                | SUBMIT FORM SEBENAR
                |--------------------------------------------------------------------------
                */

                formKelulusanJawi.submit();

            });

        });

    });

    /**
     * ============================================================
     * SAHKAN / TOLAK MINIT MESYUARAT
     * ============================================================
     */
    function sahkanMinitWithSwal(minitId, status) {
        return; // Tiada pengesahan minit mesyuarat berasingan di peringkat permohonan


        /*
        |--------------------------------------------------------------------------
        | DAPATKAN FORM
        |--------------------------------------------------------------------------
        */

        const form = document.getElementById(
            `formMinit-${minitId}`
        );

        const statusInput = document.getElementById(
            `statusMinitInput-${minitId}`
        );

        const catatanInput = document.getElementById(
            `catatanMinitInput-${minitId}`
        );


        /*
        |--------------------------------------------------------------------------
        | SEMAK ELEMEN FORM
        |--------------------------------------------------------------------------
        */

        if (!form || !statusInput || !catatanInput) {

            Swal.fire({
                icon: 'error',
                title: 'Ralat',
                text: 'Maklumat borang minit mesyuarat tidak lengkap.',
                confirmButtonText: 'Tutup'
            });

            return;
        }


        /*
        |--------------------------------------------------------------------------
        | CATATAN RASMI - DISAHKAN
        |--------------------------------------------------------------------------
        */

        const catatanDisahkan = [

            {
                text: 'Minit lengkap dan mematuhi keperluan',
                value: 'Minit mesyuarat telah disemak dan didapati lengkap serta mematuhi keperluan yang ditetapkan.'
            },

            {
                text: 'Minit telah disemak dan disahkan',
                value: 'Minit mesyuarat telah disemak dan disahkan.'
            },

            {
                text: 'Disahkan untuk tindakan selanjutnya',
                value: 'Minit mesyuarat telah disemak dan disahkan untuk tindakan selanjutnya.'
            },

            {
                text: 'Disahkan untuk rekod',
                value: 'Minit mesyuarat telah disemak dan disahkan untuk tujuan rekod serta tindakan selanjutnya.'
            },

            {
                text: 'Tiada pembetulan diperlukan',
                value: 'Minit mesyuarat telah disemak dan didapati teratur. Tiada pembetulan lanjut diperlukan dan minit adalah disahkan.'
            }

        ];


        /*
        |--------------------------------------------------------------------------
        | CATATAN RASMI - DITOLAK
        |--------------------------------------------------------------------------
        */

        const catatanDitolak = [

            {
                text: 'Minit perlu dikemaskini',
                value: 'Minit mesyuarat telah disemak dan didapati terdapat maklumat yang perlu dikemaskini sebelum dapat disahkan.'
            },

            {
                text: 'Maklumat tidak lengkap',
                value: 'Minit mesyuarat yang dikemukakan didapati tidak lengkap. Sila lengkapkan maklumat yang diperlukan dan kemukakan semula untuk semakan.'
            },

            {
                text: 'Terdapat maklumat yang perlu diperbetulkan',
                value: 'Minit mesyuarat telah disemak dan didapati terdapat maklumat yang perlu diperbetulkan. Sila buat pembetulan yang berkaitan dan kemukakan semula untuk semakan.'
            },

            {
                text: 'Tidak memenuhi keperluan yang ditetapkan',
                value: 'Minit mesyuarat yang dikemukakan didapati belum memenuhi keperluan yang ditetapkan. Sila buat pengemaskinian yang diperlukan dan kemukakan semula untuk semakan.'
            },

            {
                text: 'Sila kemaskini dan muat naik semula',
                value: 'Sila kemaskini minit mesyuarat berdasarkan perkara yang perlu diperbetulkan dan muat naik semula dokumen untuk semakan selanjutnya.'
            },

            {
                text: 'Perlu semakan dan pembetulan lanjut',
                value: 'Minit mesyuarat memerlukan semakan dan pembetulan lanjut sebelum dapat dipertimbangkan untuk pengesahan. Sila kemaskini dokumen dan kemukakan semula untuk semakan.'
            }

        ];


        /*
        |--------------------------------------------------------------------------
        | PILIH SENARAI BERDASARKAN STATUS
        |--------------------------------------------------------------------------
        */

        const catatanOptions = isDitolak
            ? catatanDitolak
            : catatanDisahkan;


        /*
        |--------------------------------------------------------------------------
        | BINA DROPDOWN
        |--------------------------------------------------------------------------
        */

        let optionsHtml = '';

        catatanOptions.forEach((option, index) => {

            optionsHtml += `
                <option
                    value="${option.value}"
                    ${index === 0 ? 'selected' : ''}>

                    ${option.text}

                </option>
            `;

        });


        /*
        |--------------------------------------------------------------------------
        | TAMBAH PILIHAN CATATAN LAIN
        |--------------------------------------------------------------------------
        */

        optionsHtml += `
            <option value="LAIN">
                Catatan lain
            </option>
        `;


        /*
        |--------------------------------------------------------------------------
        | SWEETALERT
        |--------------------------------------------------------------------------
        */

        Swal.fire({

            title: isDitolak
                ? 'Tolak Minit Mesyuarat'
                : 'Sahkan Minit Mesyuarat',

            html: `

                <div class="text-start">

                    <div class="mb-3">

                        <label
                            for="swalCatatanSelect"
                            class="form-label fw-bold">

                            Catatan Semakan

                        </label>

                        <select
                            id="swalCatatanSelect"
                            class="form-select">

                            ${optionsHtml}

                        </select>

                    </div>


                    <div
                        id="swalCatatanLainWrapper"
                        style="display: none;">

                        <label
                            for="swalCatatanLain"
                            class="form-label fw-bold">

                            Catatan Lain

                        </label>

                        <textarea
                            id="swalCatatanLain"
                            class="form-control"
                            rows="4"
                            maxlength="1000"
                            placeholder="Masukkan catatan semakan..."></textarea>

                        <div class="form-text">
                            Maksimum 1000 aksara.
                        </div>

                    </div>

                </div>

            `,

            icon: isDitolak
                ? 'warning'
                : 'question',

            showCancelButton: true,

            confirmButtonText: isDitolak
                ? '<i class="fa-solid fa-xmark me-1"></i> Ya, Tolak Minit'
                : '<i class="fa-solid fa-check me-1"></i> Ya, Sahkan Minit',

            cancelButtonText:
                '<i class="fa-solid fa-arrow-left me-1"></i> Batal',

            confirmButtonColor: isDitolak
                ? '#dc3545'
                : '#198754',

            cancelButtonColor: '#6c757d',

            reverseButtons: true,

            focusConfirm: false,


            /*
            |--------------------------------------------------------------------------
            | APABILA SWEETALERT DIBUKA
            |--------------------------------------------------------------------------
            */

            didOpen: () => {

                const select =
                    document.getElementById(
                        'swalCatatanSelect'
                    );

                const wrapper =
                    document.getElementById(
                        'swalCatatanLainWrapper'
                    );

                const textarea =
                    document.getElementById(
                        'swalCatatanLain'
                    );


                /*
                |--------------------------------------------------------------------------
                | APABILA PILIH CATATAN LAIN
                |--------------------------------------------------------------------------
                */

                select.addEventListener(
                    'change',
                    function () {

                        if (this.value === 'LAIN') {

                            wrapper.style.display = 'block';

                            setTimeout(() => {
                                textarea.focus();
                            }, 100);

                        } else {

                            wrapper.style.display = 'none';

                            textarea.value = '';

                        }

                    }
                );

            },


            /*
            |--------------------------------------------------------------------------
            | VALIDASI SEBELUM SUBMIT
            |--------------------------------------------------------------------------
            */

            preConfirm: () => {

                const select =
                    document.getElementById(
                        'swalCatatanSelect'
                    );

                const textarea =
                    document.getElementById(
                        'swalCatatanLain'
                    );


                let catatan = select.value;


                /*
                |--------------------------------------------------------------------------
                | CATATAN LAIN
                |--------------------------------------------------------------------------
                */

                if (catatan === 'LAIN') {

                    catatan = textarea.value.trim();


                    if (!catatan) {

                        Swal.showValidationMessage(
                            'Sila masukkan catatan semakan.'
                        );

                        textarea.focus();

                        return false;
                    }


                    if (catatan.length > 1000) {

                        Swal.showValidationMessage(
                            'Catatan tidak boleh melebihi 1000 aksara.'
                        );

                        return false;
                    }

                }


                /*
                |--------------------------------------------------------------------------
                | PASTIKAN CATATAN TIDAK KOSONG
                |--------------------------------------------------------------------------
                */

                if (!catatan) {

                    Swal.showValidationMessage(
                        'Sila pilih catatan semakan.'
                    );

                    return false;
                }


                return catatan;

            }

        }).then((result) => {


            /*
            |--------------------------------------------------------------------------
            | JIKA BATAL
            |--------------------------------------------------------------------------
            */

            if (!result.isConfirmed) {
                return;
            }


            /*
            |--------------------------------------------------------------------------
            | MASUKKAN DATA KE FORM
            |--------------------------------------------------------------------------
            */

            statusInput.value = status;

            catatanInput.value = result.value;


            /*
            |--------------------------------------------------------------------------
            | HANTAR FORM
            |--------------------------------------------------------------------------
            */

            form.submit();

        });

    }

    document.addEventListener('DOMContentLoaded', function () {

        @if(session('success'))

            Swal.fire({
                icon: 'success',
                title: 'Berjaya',
                text: @json(session('success')),
                confirmButtonText: 'OK',
                confirmButtonColor: '#198754'
            });

        @endif

        @if(session('error'))

            Swal.fire({
                icon: 'error',
                title: 'Perhatian',
                text: @json(session('error')),
                confirmButtonText: 'Faham',
                confirmButtonColor: '#dc3545'
            });

        @endif

    });
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tukar tab stepper melalui butang navigasi pantas
    document.querySelectorAll('.js-switch-jawi-tab').forEach((btn) => {
        btn.addEventListener('click', function () {
            const tabEl = document.getElementById(this.dataset.targetTab);
            if (tabEl && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(tabEl).show();
            } else if (tabEl) {
                tabEl.click();
            }
        });
    });

    // Tukar tab panel kiri melalui 4 kad KPI
    document.querySelectorAll('.js-open-app-tab').forEach((card) => {
        card.addEventListener('click', function () {
            const targetBtn = document.querySelector(this.dataset.targetTab);
            if (targetBtn && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(targetBtn).show();
                document.getElementById('tabMaklumatPermohonanJawi')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else if (targetBtn) {
                targetBtn.click();
            }
        });
    });

    // =========================================================================
    // SEMAKAN MAKLUMAT PERMOHONAN, KARIAH MASJID & DOKUMEN SOKONGAN (FASA 1)
    // =========================================================================
    const isNewApplicationJawi = @json(!$application->isRevision());
    const formSemakDokumen = document.getElementById('formSemakDokumen');
    if (formSemakDokumen) {
        const selectKariahMasjid = document.getElementById('selectKariahMasjidJawi');
        const btnTandakanSemua = document.getElementById('btnTandakanSemuaDokumen');
        const chkDokumenList = Array.from(document.querySelectorAll('.chk-dokumen-sah'));
        const chkPengesahanMaklumat = document.getElementById('chkPengesahanMaklumat');
        const catatanSemakDokumen = document.getElementById('catatanSemakDokumen');
        const inputKeputusanDokumen = document.getElementById('inputKeputusanDokumen');
        const btnSahkan = document.getElementById('btnSahkanMaklumatDokumen');
        const btnTolak = document.getElementById('btnTolakMaklumatDokumen');

        if (btnTandakanSemua) {
            btnTandakanSemua.addEventListener('click', function () {
                const semuaSudahDitanda = chkDokumenList.length > 0 && chkDokumenList.every((c) => c.checked);
                chkDokumenList.forEach((c) => {
                    c.checked = !semuaSudahDitanda;
                });
                btnTandakanSemua.textContent = !semuaSudahDitanda ? 'Nyah-tanda Semua' : 'Tandakan Semua';
            });
        }

        if (btnSahkan) {
            btnSahkan.addEventListener('click', function () {
                if (selectKariahMasjid && !selectKariahMasjid.value) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tetapkan Kariah Masjid',
                        text: 'Sila pilih Dalam Kariah Masjid bagi permohonan ini sebelum mengesahkan.',
                        confirmButtonColor: '#0891b2'
                    });
                    selectKariahMasjid.focus();
                    return;
                }

                const belumSemak = chkDokumenList.filter((c) => !c.checked);
                if (chkDokumenList.length > 0 && belumSemak.length > 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Dokumen Belum Lengkap Disemak',
                        text: 'Sila semak dan tandakan kesemua dokumen sokongan yang dimuat naik sebelum mengesahkan.',
                        confirmButtonColor: '#0891b2'
                    });
                    return;
                }

                if (chkPengesahanMaklumat && !chkPengesahanMaklumat.checked) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tandakan Pengesahan Maklumat',
                        text: 'Sila tandakan kotak pengesahan bahawa maklumat permohonan dan dokumen sokongan telah disemak.',
                        confirmButtonColor: '#0891b2'
                    });
                    return;
                }

                const namaMasjidDipilih = selectKariahMasjid
                    ? (selectKariahMasjid.options[selectKariahMasjid.selectedIndex]?.text || '')
                    : '';

                Swal.fire({
                    title: 'Sahkan Maklumat & Dokumen?',
                    html: isNewApplicationJawi
                        ? `Semua maklumat permohonan dan dokumen sokongan telah disemak.<br><small class="text-muted">Permohonan akan ditetapkan di bawah <strong>${namaMasjidDipilih}</strong> dan dihantar kepada Pentadbir Masjid untuk sokongan (CC: Pemohon).</small>`
                        : 'Semua maklumat permohonan dan dokumen sokongan telah disemak.<br><small class="text-muted">Selepas disahkan, penetapan temujanji lawatan tapak akan dibuka.</small>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#15803d',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: isNewApplicationJawi ? 'Ya, Sahkan & Hantar ke Masjid' : 'Ya, Sahkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        inputKeputusanDokumen.value = 'APPROVED';
                        formSemakDokumen.submit();
                    }
                });
            });
        }

        if (btnTolak) {
            btnTolak.addEventListener('click', function () {
                const catatan = catatanSemakDokumen ? catatanSemakDokumen.value.trim() : '';
                if (!catatan) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Sebab Pemulangan Diperlukan',
                        text: 'Sila nyatakan perkara yang perlu dibetulkan pada ruangan Catatan Semakan.',
                        confirmButtonColor: '#d97706'
                    });
                    catatanSemakDokumen?.focus();
                    return;
                }

                Swal.fire({
                    title: 'Pulangkan Permohonan untuk Pembetulan?',
                    html: 'Permohonan akan dipulangkan kepada pemohon berserta pautan pembetulan melalui e-mel. Selepas dibetulkan, ia akan dihantar terus semula kepada JAWI.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d97706',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Pulangkan untuk Pembetulan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        inputKeputusanDokumen.value = 'REJECTED';
                        formSemakDokumen.submit();
                    }
                });
            });
        }
    }

    // =========================================================================
    // PENGESAHAN KEPUTUSAN AKHIR (SweetAlert) & MEDAN NO. RUJUKAN JAWI
    // =========================================================================
    const formKeputusanAkhir = document.getElementById('formKeputusanAkhir');
    const selectStatusAkhir = document.getElementById('selectStatusAkhir');
    const wrapNoRujukanJawi = document.getElementById('wrapNoRujukanJawi');
    const inputNoRujukanJawi = document.getElementById('inputNoRujukanJawi');
    const catatanZonAkhir = document.getElementById('catatanZonAkhir');
    const labelCatatanZonAkhir = document.getElementById('labelCatatanZonAkhir');
    const defaultCatatanLulusZon = 'Lawatan tapak telah dilaksanakan dan premis surau didapati mematuhi syarat yang ditetapkan.';

    function selaraskanMedanNoRujukan() {
        if (isNewApplicationJawi || !selectStatusAkhir || !wrapNoRujukanJawi || !inputNoRujukanJawi) return;
        const isApprove = selectStatusAkhir.value === 'APPROVED';
        const isReject = selectStatusAkhir.value === 'REJECTED';
        wrapNoRujukanJawi.classList.toggle('d-none', !isApprove);
        if (!inputNoRujukanJawi.disabled) {
            inputNoRujukanJawi.required = isApprove;
        }
        if (catatanZonAkhir) {
            if (isReject) {
                if (catatanZonAkhir.value.trim() === defaultCatatanLulusZon) {
                    catatanZonAkhir.value = '';
                }
                catatanZonAkhir.required = true;
                if (labelCatatanZonAkhir) {
                    labelCatatanZonAkhir.innerHTML = 'Catatan Pembetulan <span class="text-danger">*</span> (Wajib jika dipulangkan)';
                }
            } else {
                if (isApprove && catatanZonAkhir.value.trim() === '') {
                    catatanZonAkhir.value = defaultCatatanLulusZon;
                }
                catatanZonAkhir.required = false;
                if (labelCatatanZonAkhir) {
                    labelCatatanZonAkhir.textContent = 'Laporan / Catatan Lawatan Tapak';
                }
            }
        }
    }

    if (selectStatusAkhir && selectStatusAkhir.tagName === 'SELECT') {
        selectStatusAkhir.addEventListener('change', selaraskanMedanNoRujukan);
        selaraskanMedanNoRujukan();
    }

    if (formKeputusanAkhir) {
        formKeputusanAkhir.addEventListener('submit', function (e) {
            e.preventDefault();
            const status = selectStatusAkhir?.value;
            const lawatan = document.getElementById('pengesahanLawatan');
            const noRujukan = inputNoRujukanJawi ? inputNoRujukanJawi.value.trim() : '';
            const catatanZon = catatanZonAkhir ? catatanZonAkhir.value.trim() : '';

            if (!status) {
                Swal.fire({ icon: 'warning', title: 'Sila pilih keputusan', confirmButtonColor: '#15803d' });
                return;
            }
            if (status === 'APPROVED' && lawatan && !lawatan.checked) {
                Swal.fire({ icon: 'warning', title: 'Sila sahkan lawatan tapak telah selesai dijalankan', confirmButtonColor: '#15803d' });
                return;
            }
            if (status === 'APPROVED' && inputNoRujukanJawi && !noRujukan) {
                Swal.fire({ icon: 'warning', title: 'Sila masukkan No. Pendaftaran / Rujukan JAWI', confirmButtonColor: '#15803d' });
                inputNoRujukanJawi.focus();
                return;
            }
            if (isNewApplicationJawi && !catatanZon) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Hasil Lawatan Tapak Diperlukan',
                    text: 'Sila masukkan hasil dan dapatan lawatan tapak sebelum mengesahkan permohonan.',
                    confirmButtonColor: '#15803d'
                });
                catatanZonAkhir?.focus();
                return;
            }
            if (status === 'REJECTED' && (!catatanZon || catatanZon === defaultCatatanLulusZon)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Catatan Pembetulan Diperlukan',
                    text: 'Sila nyatakan perkara yang perlu dibetulkan oleh pemohon.',
                    confirmButtonColor: '#d97706'
                });
                if (catatanZon === defaultCatatanLulusZon && catatanZonAkhir) {
                    catatanZonAkhir.value = '';
                }
                catatanZonAkhir?.focus();
                return;
            }

            const isApprove = status === 'APPROVED';
            const infoNoRujukan = (isApprove && noRujukan)
                ? `• No. Pendaftaran JAWI: <strong class="font-monospace text-primary">${noRujukan}</strong><br>`
                : '';

            Swal.fire({
                title: isApprove ? 'Sahkan & Luluskan Permohonan Surau?' : 'Pulangkan Permohonan untuk Pembetulan?',
                html: isApprove
                    ? 'Adakah anda pasti mahu <strong>MENGESAHKAN &amp; MELULUSKAN</strong> permohonan ini?<br><br>' +
                      '<div class="text-start p-2 bg-light rounded small text-secondary">' +
                      infoNoRujukan +
                      '• Pemohon akan didaftarkan sebagai pengguna (Pentadbir Surau).<br>' +
                      (isNewApplicationJawi
                          ? '• <strong>E-mel 1:</strong> Pengesahan &amp; hasil lawatan dihantar kepada Pemohon (CC: Pentadbir Masjid).<br>' +
                            '• <strong>E-mel 2:</strong> Pautan pengaktifan akaun dihantar kepada Pemohon.'
                          : '• <strong>E-mel 1:</strong> Kelulusan dihantar kepada pemohon &amp; CC kesemua pentadbir.<br>' +
                            '• <strong>E-mel 2:</strong> Pautan pengaktifan dihantar kepada pemohon &amp; BCC Pentadbir Sistem.') +
                      '</div>'
                    : 'Permohonan akan <strong>DIPULANGKAN UNTUK PEMBETULAN</strong> berserta pautan e-mel kepada pemohon. Selepas dibetulkan, ia akan dihantar terus semula kepada JAWI.',
                icon: isApprove ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: isApprove ? '#15803d' : '#d97706',
                cancelButtonColor: '#6c757d',
                confirmButtonText: isApprove ? 'Ya, Sahkan & Hantar E-Mel' : 'Ya, Pulangkan & Hantar E-Mel',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) formKeputusanAkhir.submit();
            });
        });
    }
});
</script>
@endsection