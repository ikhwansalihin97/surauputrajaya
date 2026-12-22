@extends('layouts.app')

@push('styles')
<style>
    .surat-rte-wrap {
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        overflow: hidden;
        background-color: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .surat-rte-wrap:focus-within {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
    }
    .surat-rte-toolbar {
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.45rem 0.65rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.25rem;
    }
    .surat-rte-btn {
        border: 1px solid transparent;
        background: transparent;
        color: #334155;
        border-radius: 0.35rem;
        min-width: 30px;
        height: 30px;
        padding: 0 0.45rem;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.12s ease;
    }
    .surat-rte-btn:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
    .surat-rte-btn.is-active {
        background-color: #dbeafe;
        border-color: #93c5fd;
        color: #1e3a8a;
    }
    .surat-rte-sep {
        width: 1px;
        height: 20px;
        background-color: #cbd5e1;
        margin: 0 0.3rem;
    }
    .surat-rte-editor {
        min-height: 230px;
        max-height: 460px;
        overflow-y: auto;
        padding: 1rem 1.15rem;
        font-family: Helvetica, Arial, sans-serif;
        font-size: 0.95rem;
        line-height: 1.55;
        color: #0f172a;
        outline: none;
    }
    .surat-rte-editor p {
        margin: 0 0 0.75rem 0;
        text-align: justify;
    }
    .surat-rte-editor p:last-child {
        margin-bottom: 0;
    }
    .surat-rte-editor ol,
    .surat-rte-editor ul {
        margin: 0 0 0.75rem 1.5rem;
        padding: 0;
    }
    .surat-rte-editor li {
        margin-bottom: 0.3rem;
        text-align: justify;
    }
</style>
@endpush

@section('content')

<div class="container py-4">

    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-building-columns me-1"></i> MODUL JAWI
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-envelope-open-text me-1"></i> TEMPLAT SURAT RASMI
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">Tetapan Surat Rasmi JAWI</h4>
            <div class="small text-white-50">
                Urus kepala surat, rujukan fail bersama, slogan kerajaan serta templat Surat Pengesahan Pendaftaran Surau &amp; Surat Pentauliahan AJK.
            </div>
        </div>
    </div>

    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.jawi.tetapan-surat.pratonton-pendaftaran') }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-file-pdf me-1"></i> Pratonton Pendaftaran
            </a>
            <a href="{{ route('admin.jawi.tetapan-surat.pratonton-pentauliahan') }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1.5">
                <i class="fa-solid fa-file-pdf me-1"></i> Pratonton Pentauliahan
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <ul class="mb-0 small ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="alert alert-light border small mb-4">
        <i class="fa-solid fa-signature me-1 text-primary"></i>
        Tandatangan pegawai ditetapkan oleh setiap pegawai di halaman <a href="{{ route('profile.edit') }}#tandatangan" class="fw-semibold">Profil Saya</a>.
        Surat rasmi akan ditandatangani secara automatik oleh Pentadbir JAWI yang meluluskan permohonan pendaftaran atau keputusan mesyuarat AGM.
    </div>

    <form action="{{ route('admin.jawi.tetapan-surat.update') }}" method="POST" enctype="multipart/form-data" id="formTetapanSurat">
        @csrf
        @method('PUT')
        <input type="hidden" name="active_tab" id="inputActiveTab" value="{{ $tabAktif }}">

        {{-- ── 1. TETAPAN UMUM (DIKONGSI SEMUA SURAT RASMI JAWI) ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom:2px solid #eff6ff;">
                <div class="fw-bold"><i class="fa-solid fa-building-columns me-2 text-primary"></i>Tetapan Umum (Dikongsi Semua Surat Rasmi JAWI)</div>
                <span class="badge bg-primary-subtle text-primary border">Kepala Surat, Ruj. Kami &amp; Slogan</span>
            </div>
            <div class="card-body p-4">
                {{-- No. Rujukan Fail & Bilangan Seterusnya (Dikongsi Bersama) --}}
                <div class="row g-3 mb-4 p-3 rounded-3 bg-light border">
                    <div class="col-md-8">
                        <label for="inputNoRujukanFail" class="form-label small fw-bold text-dark">No. Rujukan Fail (Ruj. Kami) <span class="text-danger">*</span></label>
                        <input type="text" id="inputNoRujukanFail" name="no_rujukan_fail" class="form-control" value="{{ old('no_rujukan_fail', $tetapan['surat.no_rujukan_fail']) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="inputBilSeterusnya" class="form-label small fw-bold text-dark">Bilangan Seterusnya <span class="text-danger">*</span></label>
                        <input type="number" min="1" id="inputBilSeterusnya" name="bil_seterusnya" class="form-control" value="{{ old('bil_seterusnya', $tetapan['surat.bil_seterusnya']) }}" required>
                    </div>
                    <div class="col-12">
                        <div class="small text-muted">
                            <i class="fa-solid fa-hashtag text-primary me-1"></i>
                            <strong>Ruj. Kami</strong> surat rasmi seterusnya (Surat Pengesahan Pendaftaran &amp; Surat Pentauliahan AJK):
                            <span class="badge bg-white text-primary border font-monospace js-ruj-kami-preview">{{ old('no_rujukan_fail', $tetapan['surat.no_rujukan_fail']) }} ({{ old('bil_seterusnya', $tetapan['surat.bil_seterusnya']) }})</span>
                            <span class="d-inline-block ms-1">— pembilang meningkat secara automatik bagi setiap surat baharu yang dijana.</span>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <label class="form-label small fw-bold text-dark">Kepala Surat (<em>Letterhead</em>)</label>
                        <p class="small text-muted mb-2">
                            Secara lalai, kepala surat rasmi JAWI dijana oleh sistem. Muat naik imej kepala surat (PNG/JPG, lebar penuh, maks. 4MB) untuk menggantikannya.
                        </p>
                        @if($kepalaSurat)
                            <div class="border rounded-3 p-2 mb-2 bg-light">
                                <img src="{{ Storage::url($kepalaSurat) }}" class="img-fluid" alt="Kepala surat">
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="buang_kepala_surat" value="1" id="buangKepala">
                                <label class="form-check-label small" for="buangKepala">Buang imej dan guna kepala surat lalai sistem</label>
                            </div>
                        @else
                            <div class="small mb-2"><span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Menggunakan kepala surat lalai sistem</span></div>
                        @endif
                        <input type="file" name="kepala_surat" accept="image/png,image/jpeg" class="form-control form-control-sm">
                    </div>

                    <div class="col-lg-6">
                        <label class="form-label small fw-bold text-dark">Slogan Rasmi &amp; Penutup Tandatangan</label>
                        <div class="mb-2">
                            <label class="form-label small text-muted mb-1">Slogan Baris 1</label>
                            <input type="text" name="slogan_1" class="form-control form-control-sm" value="{{ old('slogan_1', $tetapan['surat.slogan_1']) }}" placeholder="Cth: MALAYSIA MADANI">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small text-muted mb-1">Slogan Baris 2</label>
                            <input type="text" name="slogan_2" class="form-control form-control-sm" value="{{ old('slogan_2', $tetapan['surat.slogan_2']) }}" placeholder="Cth: BERKHIDMAT UNTUK NEGARA">
                        </div>
                        <div>
                            <label class="form-label small text-muted mb-1">Penutup Sebelum Tandatangan <span class="text-danger">*</span></label>
                            <input type="text" name="penutup_tandatangan" class="form-control form-control-sm" value="{{ old('penutup_tandatangan', $tetapan['surat.penutup_tandatangan']) }}" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── 2. TAB MENGIKUT JENIS SURAT RASMI ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4 overflow-hidden">
            <div class="card-header bg-light p-2 border-bottom">
                <ul class="nav nav-pills nav-fill gap-2" id="tetapanSuratTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold py-2 {{ $tabAktif === 'pendaftaran' ? 'active' : '' }}"
                                id="tab-pendaftaran-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#pane-pendaftaran"
                                data-tab-key="pendaftaran"
                                type="button"
                                role="tab">
                            <i class="fa-solid fa-file-circle-check me-2"></i>1. Surat Pengesahan Pendaftaran Surau
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold py-2 {{ $tabAktif === 'pentauliahan' ? 'active' : '' }}"
                                id="tab-pentauliahan-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#pane-pentauliahan"
                                data-tab-key="pentauliahan"
                                type="button"
                                role="tab">
                            <i class="fa-solid fa-award me-2"></i>2. Surat Pentauliahan AJK (AGM Bil. 1)
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content p-4 bg-white">

                {{-- ════════════════════════════════════════════════════════════════ --}}
                {{-- TAB 1: SURAT PENGESAHAN PENDAFTARAN SURAU (PERMOHONAN BAHARU)    --}}
                {{-- ════════════════════════════════════════════════════════════════ --}}
                <div class="tab-pane fade {{ $tabAktif === 'pendaftaran' ? 'show active' : '' }}" id="pane-pendaftaran" role="tabpanel">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Templat Surat Pengesahan Pendaftaran Surau</h6>
                            <small class="text-muted">Dijana secara automatik dan dilampirkan dalam e-mel kelulusan apabila Pentadbir JAWI meluluskan <strong>Permohonan Pendaftaran Surau Baharu</strong> di Fasa 3.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.jawi.tetapan-surat.pratonton-pendaftaran') }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                                <i class="fa-solid fa-file-pdf me-1"></i> Pratonton Contoh PDF
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" id="btnResetTemplatPendaftaran">
                                <i class="fa-solid fa-rotate-left me-1"></i> Set Semula Lalai
                            </button>
                        </div>
                    </div>

                    {{-- Info Ruj. Kami (ikut Tetapan Umum) & No. Pendaftaran --}}
                    <div class="p-3 rounded-3 bg-light border small text-muted mb-4">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        <strong>Ruj. Kami</strong> mengikut Tetapan Umum di atas:
                        <span class="badge bg-white text-primary border font-monospace js-ruj-kami-preview">{{ old('no_rujukan_fail', $tetapan['surat.no_rujukan_fail']) }} ({{ old('bil_seterusnya', $tetapan['surat.bil_seterusnya']) }})</span>
                        &nbsp;&bull;&nbsp; <strong>No. Pendaftaran Surau</strong> (<code>{NO_PENDAFTARAN}</code>) mengambil nilai <em>No. Rujukan JAWI</em> yang diisi semasa kelulusan Fasa 3.
                    </div>

                    {{-- Pemegang Tempat (Placeholder) Klik-Sisip — Tab 1 --}}
                    <div class="p-3 rounded-3 mb-4" style="background-color: #eff6ff; border: 1px solid #bfdbfe;">
                        <div class="small fw-bold text-primary mb-2">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Pemegang Tempat Dinamik (Klik untuk sisip pada kursor)
                        </div>
                        <div class="d-flex flex-wrap gap-1.5">
                            @foreach($placeholders as $tag => $huraian)
                                <button type="button"
                                        class="btn btn-sm btn-white bg-white border border-primary-subtle text-primary fw-semibold font-monospace btn-sisip-tag-pendaftaran me-1 mb-1"
                                        style="font-size: 0.74rem;"
                                        data-tag="{{ $tag }}"
                                        title="{{ $huraian }}">
                                    {{ $tag }}
                                </button>
                            @endforeach
                        </div>
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                            Halakan tetikus pada setiap tag untuk melihat maksudnya. Tag akan digantikan secara automatik dengan maklumat sebenar surau semasa surat dijana.
                        </div>
                    </div>

                    {{-- Penerima & Tajuk — Tab 1 --}}
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label for="inputPendaftaranPenerima" class="form-label small fw-semibold">Kepada (Penerima) <span class="text-danger">*</span></label>
                            <textarea id="inputPendaftaranPenerima" name="pendaftaran_penerima" rows="3" class="form-control editable-pendaftaran-field" required>{{ old('pendaftaran_penerima', $tetapan['surat_pendaftaran.penerima']) }}</textarea>
                            <div class="form-text" style="font-size: 0.73rem;">Lalai: <code>Pengerusi</code> / <code>{NAMA_SURAU}</code> / <code>{ALAMAT_SURAU}</code></div>
                        </div>
                        <div class="col-md-7">
                            <label for="inputPendaftaranTajuk" class="form-label small fw-semibold">Tajuk Surat (Huruf Besar &amp; Tebal) <span class="text-danger">*</span></label>
                            <textarea id="inputPendaftaranTajuk" name="pendaftaran_tajuk" rows="3" class="form-control editable-pendaftaran-field" required>{{ old('pendaftaran_tajuk', $tetapan['surat_pendaftaran.tajuk']) }}</textarea>
                        </div>
                    </div>

                    {{-- Kandungan / Isi Surat — Tab 1 --}}
                    @php
                        $kandunganPendaftaranAwal = \App\Services\SuratPengesahanPendaftaranService::sanitasiKandunganHtml(
                            (string) old('pendaftaran_kandungan', $tetapan['surat_pendaftaran.kandungan'])
                        );
                    @endphp
                    <div class="mb-4">
                        <label for="editorPendaftaranKandungan" class="form-label small fw-semibold">Kandungan / Isi Surat <span class="text-danger">*</span></label>
                        <div class="surat-rte-wrap" id="wrapRtePendaftaran">
                            <div class="surat-rte-toolbar" role="toolbar" aria-label="Bar alat format surat pendaftaran">
                                <button type="button" class="surat-rte-btn" data-rte-cmd="bold" title="Tebal (Ctrl+B)"><i class="fa-solid fa-bold"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="italic" title="Condong (Ctrl+I)"><i class="fa-solid fa-italic"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="underline" title="Garis Bawah (Ctrl+U)"><i class="fa-solid fa-underline"></i></button>
                                <span class="surat-rte-sep"></span>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="insertOrderedList" title="Senarai Bernombor"><i class="fa-solid fa-list-ol"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="insertUnorderedList" title="Senarai Bullet"><i class="fa-solid fa-list-ul"></i></button>
                                <span class="surat-rte-sep"></span>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="undo" title="Buat Asal (Ctrl+Z)"><i class="fa-solid fa-rotate-left"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="redo" title="Ulang Semula (Ctrl+Y)"><i class="fa-solid fa-rotate-right"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="removeFormat" title="Buang Format Teks Dipilih"><i class="fa-solid fa-eraser"></i></button>
                                <span class="ms-auto small text-muted d-none d-md-inline" style="font-size: 0.72rem;">
                                    <i class="fa-solid fa-shield-halved text-primary me-1"></i> Format terkawal PDF rasmi JAWI
                                </span>
                            </div>
                            <div id="editorPendaftaranKandungan"
                                 class="surat-rte-editor"
                                 contenteditable="true"
                                 role="textbox"
                                 aria-multiline="true"
                                 aria-label="Kandungan Surat Pengesahan Pendaftaran">{!! $kandunganPendaftaranAwal !!}</div>
                        </div>
                        <textarea id="inputPendaftaranKandungan" name="pendaftaran_kandungan" class="d-none" required>{{ $kandunganPendaftaranAwal }}</textarea>
                        <div class="form-text" style="font-size: 0.74rem;">
                            Gunakan bar alat untuk <strong>tebal</strong>, <em>condong</em>, <u>garis bawah</u> atau senarai. Teks yang ditampal daripada Word/e-mel dibersihkan secara automatik supaya fon rasmi PDF (Helvetica 11.5pt) kekal seragam.
                        </div>
                    </div>

                    {{-- Salinan Kepada (s.k.) — Tab 1 --}}
                    <div class="p-3 rounded-3 bg-light border">
                        <label class="form-label small fw-bold text-dark mb-2">Salinan Kepada (s.k.)</label>
                        <div class="d-flex flex-wrap gap-4 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="pendaftaran_sk_auto_surau" value="1" id="skAutoSurau"
                                       {{ old('pendaftaran_sk_auto_surau', $tetapan['surat_pendaftaran.sk_auto_surau']) == '1' ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="skAutoSurau">
                                    Sertakan Pengerusi Surau secara automatik
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="pendaftaran_sk_auto_masjid" value="1" id="skAutoMasjid"
                                       {{ old('pendaftaran_sk_auto_masjid', $tetapan['surat_pendaftaran.sk_auto_masjid']) == '1' ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="skAutoMasjid">
                                    Sertakan Pengerusi Masjid Kariah secara automatik
                                </label>
                            </div>
                        </div>
                        <label class="form-label small text-muted mb-1">Salinan Kepada Tambahan (Pilihan)</label>
                        <textarea name="pendaftaran_salinan_kepada" rows="4" class="form-control form-control-sm font-monospace" placeholder="Contoh:&#10;Fail Induk Pendaftaran Surau&#10;Jabatan Agama Islam Wilayah Persekutuan">{{ old('pendaftaran_salinan_kepada', $tetapan['surat_pendaftaran.salinan_kepada']) }}</textarea>
                        <div class="form-text" style="font-size: 0.72rem;">Satu penerima bagi setiap perenggan; pisahkan penerima dengan satu baris kosong.</div>
                    </div>
                </div>

                {{-- ════════════════════════════════════════════════════════════════ --}}
                {{-- TAB 2: SURAT PENTAULIAHAN AJK (AGM BIL. 1 — HALAMAN 1 BOLEH EDIT) --}}
                {{-- ════════════════════════════════════════════════════════════════ --}}
                <div class="tab-pane fade {{ $tabAktif === 'pentauliahan' ? 'show active' : '' }}" id="pane-pentauliahan" role="tabpanel">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Templat Surat Pentauliahan AJK (Mesyuarat AGM Bil. 1)</h6>
                            <small class="text-muted">Halaman 1 boleh disunting mengikut keperluan JAWI, manakala <strong>Halaman 2 (LAMPIRAN Senarai AJK)</strong> kekal dijana secara automatik daripada rekod AGM Bil. 1.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.jawi.tetapan-surat.pratonton-pentauliahan') }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                                <i class="fa-solid fa-file-pdf me-1"></i> Pratonton Contoh PDF
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" id="btnResetTemplatPentauliahan">
                                <i class="fa-solid fa-rotate-left me-1"></i> Set Semula Lalai
                            </button>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border small text-muted mb-4">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        <strong>Ruj. Kami</strong> mengikut Tetapan Umum di atas:
                        <span class="badge bg-white text-primary border font-monospace js-ruj-kami-preview">{{ old('no_rujukan_fail', $tetapan['surat.no_rujukan_fail']) }} ({{ old('bil_seterusnya', $tetapan['surat.bil_seterusnya']) }})</span>
                        &nbsp;&bull;&nbsp; <strong>LAMPIRAN Senarai AJK</strong> (Halaman 2) dijana secara automatik berserta jadual nama, No. K/P, jawatan dan tandatangan pengesahan pegawai JAWI.
                    </div>

                    {{-- Pemegang Tempat (Placeholder) Klik-Sisip — Tab 2 --}}
                    <div class="p-3 rounded-3 mb-4" style="background-color: #eff6ff; border: 1px solid #bfdbfe;">
                        <div class="small fw-bold text-primary mb-2">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Pemegang Tempat Dinamik Surat Pentauliahan (Klik untuk sisip pada kursor)
                        </div>
                        <div class="d-flex flex-wrap gap-1.5">
                            @foreach($placeholdersPentauliahan as $tag => $huraian)
                                <button type="button"
                                        class="btn btn-sm btn-white bg-white border border-primary-subtle text-primary fw-semibold font-monospace btn-sisip-tag-pentauliahan me-1 mb-1"
                                        style="font-size: 0.74rem;"
                                        data-tag="{{ $tag }}"
                                        title="{{ $huraian }}">
                                    {{ $tag }}
                                </button>
                            @endforeach
                        </div>
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                            Halakan tetikus pada setiap tag untuk melihat maksudnya. Nilai <code>{PAUTAN_GARIS_PANDUAN}</code> merujuk kepada medan Pautan Garis Panduan di bawah.
                        </div>
                    </div>

                    {{-- Penerima & Tajuk — Tab 2 --}}
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label for="inputPentauliahanPenerima" class="form-label small fw-semibold">Kepada (Penerima) <span class="text-danger">*</span></label>
                            <textarea id="inputPentauliahanPenerima" name="pentauliahan_penerima" rows="3" class="form-control editable-pentauliahan-field" required>{{ old('pentauliahan_penerima', $tetapan['surat.penerima']) }}</textarea>
                            <div class="form-text" style="font-size: 0.73rem;">Lalai: <code>Pengerusi</code> / <code>{NAMA_SURAU}</code> / <code>{ALAMAT_SURAU}</code></div>
                        </div>
                        <div class="col-md-7">
                            <label for="inputPentauliahanTajuk" class="form-label small fw-semibold">Tajuk Surat (Huruf Besar &amp; Tebal) <span class="text-danger">*</span></label>
                            <textarea id="inputPentauliahanTajuk" name="pentauliahan_tajuk" rows="3" class="form-control editable-pentauliahan-field" required>{{ old('pentauliahan_tajuk', $tetapan['surat.tajuk']) }}</textarea>
                        </div>
                    </div>

                    {{-- Kandungan / Isi Surat — Tab 2 --}}
                    @php
                        $kandunganPentauliahanAwal = \App\Services\SuratPengesahanPendaftaranService::sanitasiKandunganHtml(
                            (string) old('pentauliahan_kandungan', $tetapan['surat.kandungan'])
                        );
                    @endphp
                    <div class="mb-4">
                        <label for="editorPentauliahanKandungan" class="form-label small fw-semibold">Kandungan / Isi Surat (Halaman 1) <span class="text-danger">*</span></label>
                        <div class="surat-rte-wrap" id="wrapRtePentauliahan">
                            <div class="surat-rte-toolbar" role="toolbar" aria-label="Bar alat format surat pentauliahan">
                                <button type="button" class="surat-rte-btn" data-rte-cmd="bold" title="Tebal (Ctrl+B)"><i class="fa-solid fa-bold"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="italic" title="Condong (Ctrl+I)"><i class="fa-solid fa-italic"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="underline" title="Garis Bawah (Ctrl+U)"><i class="fa-solid fa-underline"></i></button>
                                <span class="surat-rte-sep"></span>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="insertOrderedList" title="Senarai Bernombor"><i class="fa-solid fa-list-ol"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="insertUnorderedList" title="Senarai Bullet"><i class="fa-solid fa-list-ul"></i></button>
                                <span class="surat-rte-sep"></span>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="undo" title="Buat Asal (Ctrl+Z)"><i class="fa-solid fa-rotate-left"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="redo" title="Ulang Semula (Ctrl+Y)"><i class="fa-solid fa-rotate-right"></i></button>
                                <button type="button" class="surat-rte-btn" data-rte-cmd="removeFormat" title="Buang Format Teks Dipilih"><i class="fa-solid fa-eraser"></i></button>
                                <span class="ms-auto small text-muted d-none d-md-inline" style="font-size: 0.72rem;">
                                    <i class="fa-solid fa-shield-halved text-primary me-1"></i> Format terkawal PDF rasmi JAWI
                                </span>
                            </div>
                            <div id="editorPentauliahanKandungan"
                                 class="surat-rte-editor"
                                 contenteditable="true"
                                 role="textbox"
                                 aria-multiline="true"
                                 aria-label="Kandungan Surat Pentauliahan AJK">{!! $kandunganPentauliahanAwal !!}</div>
                        </div>
                        <textarea id="inputPentauliahanKandungan" name="pentauliahan_kandungan" class="d-none" required>{{ $kandunganPentauliahanAwal }}</textarea>
                        <div class="form-text" style="font-size: 0.74rem;">
                            Gunakan bar alat untuk <strong>tebal</strong>, <em>condong</em>, <u>garis bawah</u> atau senarai. Perenggan bernombor (<code>2.</code>, <code>3.</code>, <code>4.</code>) diselaraskan secara automatik dalam cetakan PDF.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pautan Garis Panduan (<code>{PAUTAN_GARIS_PANDUAN}</code>)</label>
                        <input type="url" name="pautan_garis_panduan" class="form-control" value="{{ old('pautan_garis_panduan', $tetapan['surat.pautan_garis_panduan']) }}">
                    </div>

                    <div class="p-3 rounded-3 bg-light border">
                        <label class="form-label small fw-bold text-dark mb-1">Salinan Kepada (s.k.)</label>
                        <textarea name="salinan_kepada" rows="6" class="form-control form-control-sm font-monospace">{{ old('salinan_kepada', $tetapan['surat.salinan_kepada']) }}</textarea>
                        <div class="form-text" style="font-size: 0.72rem;">Satu penerima bagi setiap perenggan; pisahkan penerima dengan satu baris kosong. Pengerusi masjid kariah surau ditambah secara automatik.</div>
                    </div>
                </div>

            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2 mb-4">
            <a href="{{ route('admin.jawi.tetapan-surat.pratonton-pendaftaran') }}" target="_blank" class="btn btn-outline-danger fw-semibold px-3">
                <i class="fa-solid fa-eye me-1"></i> Pratonton Pendaftaran
            </a>
            <a href="{{ route('admin.jawi.tetapan-surat.pratonton-pentauliahan') }}" target="_blank" class="btn btn-outline-danger fw-semibold px-3">
                <i class="fa-solid fa-eye me-1"></i> Pratonton Pentauliahan
            </a>
            <button type="submit" class="btn btn-primary fw-bold px-4">
                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Semua Tetapan Surat
            </button>
        </div>
    </form>

    {{-- Borang tersembunyi untuk set semula templat ke lalai --}}
    <form action="{{ route('admin.jawi.tetapan-surat.reset-pendaftaran') }}" method="POST" id="formResetPendaftaran" class="d-none">
        @csrf
    </form>
    <form action="{{ route('admin.jawi.tetapan-surat.reset-pentauliahan') }}" method="POST" id="formResetPentauliahan" class="d-none">
        @csrf
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 0. Kemaskini pratonton langsung Ruj. Kami apabila No. Rujukan Fail atau Bilangan diubah
    const inputFail = document.getElementById('inputNoRujukanFail');
    const inputBil = document.getElementById('inputBilSeterusnya');
    const kemaskiniPratontonRuj = function () {
        const teks = (inputFail?.value?.trim() || '-') + ' (' + (inputBil?.value?.trim() || '1') + ')';
        document.querySelectorAll('.js-ruj-kami-preview').forEach(function (el) {
            el.textContent = teks;
        });
    };
    inputFail?.addEventListener('input', kemaskiniPratontonRuj);
    inputBil?.addEventListener('input', kemaskiniPratontonRuj);

    // 1. Kekalkan tab aktif apabila borang disimpan
    const inputActiveTab = document.getElementById('inputActiveTab');
    document.querySelectorAll('#tetapanSuratTabs button[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            if (inputActiveTab && btn.dataset.tabKey) {
                inputActiveTab.value = btn.dataset.tabKey;
            }
        });
    });

    try {
        document.execCommand('defaultParagraphSeparator', false, 'p');
    } catch (e) {}

    // 2. Fungsi boleh guna semula bagi editor teks terkawal (WYSIWYG) + sisip pemegang tempat
    const initSuratRichEditor = function (cfg) {
        const wrapEl = document.getElementById(cfg.wrapId);
        const editorEl = document.getElementById(cfg.editorId);
        const hiddenTextarea = document.getElementById(cfg.textareaId);
        if (!wrapEl || !editorEl || !hiddenTextarea) return null;

        const rteButtons = wrapEl.querySelectorAll('[data-rte-cmd]');
        let lastTarget = 'editor';
        let lastField = null;
        let savedRange = null;

        const sync = function () {
            hiddenTextarea.value = editorEl.innerHTML.trim();
        };

        const simpanJulat = function () {
            const sel = window.getSelection();
            if (sel && sel.rangeCount > 0) {
                const range = sel.getRangeAt(0);
                if (editorEl.contains(range.commonAncestorContainer)) {
                    savedRange = range.cloneRange();
                }
            }
        };

        const kemaskiniToolbar = function () {
            rteButtons.forEach(function (btn) {
                const cmd = btn.dataset.rteCmd;
                if (['bold', 'italic', 'underline', 'insertOrderedList', 'insertUnorderedList'].includes(cmd)) {
                    let aktif = false;
                    try { aktif = document.queryCommandState(cmd); } catch (e) {}
                    btn.classList.toggle('is-active', !!aktif);
                }
            });
        };

        editorEl.addEventListener('focus', function () {
            lastTarget = 'editor';
            simpanJulat();
            kemaskiniToolbar();
        });
        editorEl.addEventListener('keyup', function () {
            simpanJulat();
            kemaskiniToolbar();
            sync();
        });
        editorEl.addEventListener('mouseup', function () {
            simpanJulat();
            kemaskiniToolbar();
        });
        editorEl.addEventListener('input', function () {
            simpanJulat();
            sync();
        });
        editorEl.addEventListener('blur', function () {
            simpanJulat();
            sync();
        });

        // Tampal bersih (clean paste): buang gaya kotor MS Word / HTML luaran
        editorEl.addEventListener('paste', function (e) {
            e.preventDefault();
            const teks = (e.clipboardData || window.clipboardData).getData('text/plain') || '';
            if (!teks) return;
            const baris = teks.replace(/\r\n?/g, '\n');
            if (document.queryCommandSupported && document.queryCommandSupported('insertText')) {
                document.execCommand('insertText', false, baris);
            } else {
                const sel = window.getSelection();
                if (sel && sel.rangeCount > 0) {
                    const range = sel.getRangeAt(0);
                    range.deleteContents();
                    const nod = document.createTextNode(baris);
                    range.insertNode(nod);
                    range.setStartAfter(nod);
                    range.collapse(true);
                    sel.removeAllRanges();
                    sel.addRange(range);
                }
            }
            simpanJulat();
            sync();
        });

        rteButtons.forEach(function (btn) {
            btn.addEventListener('mousedown', function (e) {
                e.preventDefault();
            });
            btn.addEventListener('click', function () {
                editorEl.focus();
                if (savedRange && editorEl.contains(savedRange.commonAncestorContainer)) {
                    const sel = window.getSelection();
                    sel.removeAllRanges();
                    sel.addRange(savedRange);
                }
                document.execCommand(btn.dataset.rteCmd, false, null);
                simpanJulat();
                kemaskiniToolbar();
                sync();
            });
        });

        document.querySelectorAll(cfg.textFieldSelector).forEach(function (el) {
            el.addEventListener('focus', function () {
                lastTarget = 'textarea';
                lastField = el;
            });
        });

        document.querySelectorAll(cfg.chipSelector).forEach(function (btn) {
            btn.addEventListener('mousedown', function (e) {
                if (lastTarget === 'editor') e.preventDefault();
            });
            btn.addEventListener('click', function () {
                const tag = btn.dataset.tag || '';
                if (lastTarget === 'textarea' && lastField) {
                    const start = lastField.selectionStart ?? lastField.value.length;
                    const end = lastField.selectionEnd ?? lastField.value.length;
                    lastField.value = lastField.value.substring(0, start) + tag + lastField.value.substring(end);
                    lastField.focus();
                    lastField.selectionStart = lastField.selectionEnd = start + tag.length;
                    return;
                }

                editorEl.focus();
                const sel = window.getSelection();
                if (savedRange && editorEl.contains(savedRange.commonAncestorContainer)) {
                    sel.removeAllRanges();
                    sel.addRange(savedRange);
                } else {
                    const range = document.createRange();
                    range.selectNodeContents(editorEl);
                    range.collapse(false);
                    sel.removeAllRanges();
                    sel.addRange(range);
                }

                if (document.queryCommandSupported && document.queryCommandSupported('insertText')) {
                    document.execCommand('insertText', false, tag);
                } else if (sel && sel.rangeCount > 0) {
                    const range = sel.getRangeAt(0);
                    range.deleteContents();
                    const nod = document.createTextNode(tag);
                    range.insertNode(nod);
                    range.setStartAfter(nod);
                    range.collapse(true);
                    sel.removeAllRanges();
                    sel.addRange(range);
                }
                simpanJulat();
                sync();
            });
        });

        return { sync: sync, editorEl: editorEl, label: cfg.label, tabBtnId: cfg.tabBtnId };
    };

    const editors = [
        initSuratRichEditor({
            wrapId: 'wrapRtePendaftaran',
            editorId: 'editorPendaftaranKandungan',
            textareaId: 'inputPendaftaranKandungan',
            textFieldSelector: '.editable-pendaftaran-field',
            chipSelector: '.btn-sisip-tag-pendaftaran',
            label: 'Surat Pengesahan Pendaftaran Surau',
            tabBtnId: 'tab-pendaftaran-btn'
        }),
        initSuratRichEditor({
            wrapId: 'wrapRtePentauliahan',
            editorId: 'editorPentauliahanKandungan',
            textareaId: 'inputPentauliahanKandungan',
            textFieldSelector: '.editable-pentauliahan-field',
            chipSelector: '.btn-sisip-tag-pentauliahan',
            label: 'Surat Pentauliahan AJK',
            tabBtnId: 'tab-pentauliahan-btn'
        })
    ].filter(Boolean);

    const formTetapan = document.getElementById('formTetapanSurat');
    formTetapan?.addEventListener('submit', function (e) {
        for (const ed of editors) {
            ed.sync();
            if (ed.editorEl.textContent.trim() === '') {
                e.preventDefault();
                const tabBtn = document.getElementById(ed.tabBtnId);
                if (tabBtn && window.bootstrap) {
                    window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                }
                ed.editorEl.focus();
                if (window.Swal) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Kandungan Surat Kosong',
                        text: 'Sila isi Kandungan / Isi Surat bagi ' + ed.label + ' sebelum menyimpan tetapan.'
                    });
                } else {
                    alert('Sila isi Kandungan / Isi Surat bagi ' + ed.label + ' sebelum menyimpan tetapan.');
                }
                return;
            }
        }
    });

    // 3. Pengesahan set semula templat ke format lalai (Tab 1 & Tab 2)
    const bindResetButton = function (btnId, formId, namaSurat) {
        const btnReset = document.getElementById(btnId);
        const formReset = document.getElementById(formId);
        if (!btnReset || !formReset) return;
        btnReset.addEventListener('click', function () {
            if (window.Swal) {
                Swal.fire({
                    title: 'Set Semula ke Templat Lalai?',
                    text: 'Penerima, tajuk dan kandungan ' + namaSurat + ' akan dikembalikan kepada format asal. Nombor turutan surat tidak akan berubah.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#1e3a8a',
                    confirmButtonText: 'Ya, Set Semula',
                    cancelButtonText: 'Batal'
                }).then(function (res) {
                    if (res.isConfirmed) formReset.submit();
                });
            } else if (confirm('Set semula templat ' + namaSurat + ' kepada format lalai?')) {
                formReset.submit();
            }
        });
    };

    bindResetButton('btnResetTemplatPendaftaran', 'formResetPendaftaran', 'Surat Pengesahan Pendaftaran Surau');
    bindResetButton('btnResetTemplatPentauliahan', 'formResetPentauliahan', 'Surat Pentauliahan AJK');
});
</script>
@endpush

@endsection
