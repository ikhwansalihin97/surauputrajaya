@extends('layouts.portal')

@section('content')

<style>
    .hubungi-corp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.9rem;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }

    .hubungi-icon-box {
        width: 32px;
        height: 32px;
        border-radius: 0.55rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .hubungi-nav-tabs {
        border-bottom: 0;
        gap: 0.25rem;
    }

    .hubungi-nav-tabs .nav-link {
        border: 0;
        border-bottom: 2px solid transparent;
        border-radius: 0.5rem 0.5rem 0 0;
        color: #64748b;
        font-weight: 700;
        font-size: 0.86rem;
        padding: 0.75rem 1rem;
        transition: color 0.16s ease, background-color 0.16s ease, border-color 0.16s ease;
    }

    .hubungi-nav-tabs .nav-link:hover {
        color: #1e3a8a;
        background-color: #f8fafc;
    }

    .hubungi-nav-tabs .nav-link.active {
        color: #1e3a8a;
        background-color: #f8fafc;
        border-bottom-color: #1e3a8a;
    }

    .hubungi-masjid-item {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
    }

    .hubungi-masjid-item:hover {
        border-color: #93c5fd;
        box-shadow: 0 8px 20px rgba(30, 58, 138, 0.07);
        transform: translateY(-2px);
    }

    #faqPortalAccordion .accordion-button:not(.collapsed) {
        background-color: #f8fafc;
        color: #1e3a8a;
        box-shadow: none;
    }

    #faqPortalAccordion .accordion-button:focus {
        box-shadow: none;
    }
</style>

{{-- ── HEADER BANNER HUBUNGI KAMI (SERAGAM DENGAN HALAMAN UTAMA) ── --}}
@include('portal._subpage-banner', [
    'image' => 'images/banners/banner-3-kewangan.jpg',
    'imageAlt' => 'Seni bina moden mashrabiya dan kaca Islamik Putrajaya',
    'theme' => 'teal',
    'breadcrumb' => 'Hubungi Kami',
    'icon' => 'fa-headset',
    'eyebrow' => 'Khidmat Pelanggan & Rujukan',
    'title' => 'Hubungi Kami',
    'description' => 'Maklumat perhubungan rasmi Bahagian Pengurusan Surau (JAWI Cawangan Putrajaya), panduan soalan lazim, serta rujukan Masjid Kariah Putrajaya.',
])

<div class="container py-5">
    @php
        $hubungiBahagian = \App\Models\Tetapan::ambil('portal.nama_bahagian');
        $hubungiAlamat   = \App\Models\Tetapan::ambil('portal.alamat_pejabat');
        $hubungiTelefon  = \App\Models\Tetapan::ambil('portal.no_telefon');
        $hubungiEmel     = \App\Models\Tetapan::ambil('portal.emel_rasmi');
        $hubungiWaktu    = \App\Models\Tetapan::ambil('portal.waktu_operasi');
        $hubungiTelHref  = preg_replace('/[^0-9+]/', '', (string) $hubungiTelefon);
    @endphp

    {{-- ── 1. MAKLUMAT PEJABAT JAWI & PETA LOKASI ── --}}
    <div class="row g-4 mb-5">
        <div class="col-lg-5">
            <div class="hubungi-corp-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                            <i class="fa-solid fa-building-columns fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0" style="font-size: 1.05rem;">{{ $hubungiBahagian }}</h5>
                            <small class="text-muted">JAWI Cawangan Putrajaya</small>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-3 small text-secondary">
                        <div class="d-flex align-items-start gap-3">
                            <span class="hubungi-icon-box mt-1" style="background-color: #eff6ff; color: #1e3a8a;">
                                <i class="fa-solid fa-location-dot fa-sm"></i>
                            </span>
                            <div>
                                <div class="fw-bold text-dark mb-1">Alamat Pejabat</div>
                                <div style="line-height: 1.55;">{!! nl2br(e($hubungiAlamat)) !!}</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3">
                            <span class="hubungi-icon-box mt-1" style="background-color: #f0fdf4; color: #15803d;">
                                <i class="fa-solid fa-phone fa-sm"></i>
                            </span>
                            <div>
                                <div class="fw-bold text-dark mb-1">Telefon Rasmi</div>
                                <div><a href="tel:{{ $hubungiTelHref }}" class="text-decoration-none text-secondary fw-medium">{{ $hubungiTelefon }}</a></div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3">
                            <span class="hubungi-icon-box mt-1" style="background-color: #f0f9ff; color: #0284c7;">
                                <i class="fa-solid fa-envelope fa-sm"></i>
                            </span>
                            <div>
                                <div class="fw-bold text-dark mb-1">E-mel Rasmi</div>
                                <div><a href="mailto:{{ $hubungiEmel }}" class="text-decoration-none fw-semibold" style="color: #0284c7;">{{ $hubungiEmel }}</a></div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3">
                            <span class="hubungi-icon-box mt-1" style="background-color: #fffbeb; color: #b45309;">
                                <i class="fa-regular fa-clock fa-sm"></i>
                            </span>
                            <div>
                                <div class="fw-bold text-dark mb-1">Waktu Operasi Kaunter &amp; Pejabat</div>
                                <div>{{ $hubungiWaktu }}</div>
                                <div class="text-muted mt-1" style="font-size: 0.78rem;">Sabtu, Ahad &amp; Cuti Umum: Tutup</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 mt-4 border-top d-flex flex-wrap gap-2">
                    <a href="https://www.jawi.gov.my" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary fw-semibold rounded-2 px-3">
                        <i class="fa-solid fa-globe me-1"></i> Portal Rasmi JAWI
                    </a>
                    <a href="https://www.google.com/maps/search/?api=1&query=Kompleks+Islam+Putrajaya+Presint+3" target="_blank" rel="noopener noreferrer"
                       class="btn btn-sm text-white fw-semibold rounded-2 px-3 shadow-sm"
                       style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); border: none;">
                        <i class="fa-solid fa-map-location-dot me-1"></i> Arah Google Maps
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="hubungi-corp-card h-100 overflow-hidden d-flex flex-column">
                <div class="bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-map-pin text-danger me-2"></i>Lokasi Pejabat JAWI Cawangan Putrajaya
                    </h6>
                    <span class="badge rounded-pill bg-light text-secondary border px-3 py-1">Presint 3, Putrajaya</span>
                </div>
                <div class="flex-grow-1" style="min-height: 360px;">
                    <iframe
                        title="Peta Lokasi Kompleks Islam Putrajaya"
                        src="https://maps.google.com/maps?q=Kompleks%20Islam%20Putrajaya%20Presint%203&t=&z=15&ie=UTF8&iwloc=&output=embed"
                        width="100%"
                        height="100%"
                        style="border: 0; min-height: 360px; display: block;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 2. KAD BERTAB KORPORAT: SOALAN LAZIM (FAQ) & SENARAI MASJID KARIAH ── --}}
    <div class="hubungi-corp-card overflow-hidden">
        <div class="bg-white border-bottom px-3 px-md-4 pt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <ul class="nav nav-tabs hubungi-nav-tabs" id="hubungiInfoTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active d-inline-flex align-items-center gap-2"
                            id="tab-faq-btn"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-faq-pane"
                            type="button"
                            role="tab"
                            aria-controls="tab-faq-pane"
                            aria-selected="true">
                        <i class="fa-solid fa-circle-question"></i>
                        <span>Soalan Lazim (FAQ)</span>
                        <span class="badge rounded-pill" style="background-color: #eff6ff; color: #1e3a8a; font-size: 0.7rem;">5</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link d-inline-flex align-items-center gap-2"
                            id="tab-masjid-btn"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-masjid-pane"
                            type="button"
                            role="tab"
                            aria-controls="tab-masjid-pane"
                            aria-selected="false">
                        <i class="fa-solid fa-mosque"></i>
                        <span>Senarai Masjid Kariah</span>
                        <span class="badge rounded-pill bg-light text-secondary border" style="font-size: 0.7rem;">{{ $senaraiMasjid->count() }}</span>
                    </button>
                </li>
            </ul>

            @if($adaDirektoriSurau ?? false)
                <div class="pb-2">
                    <a href="{{ route('portal.direktori') }}" class="btn btn-sm btn-outline-primary fw-semibold rounded-2">
                        <i class="fa-solid fa-book-atlas me-1"></i> Lihat Direktori Surau
                    </a>
                </div>
            @endif
        </div>

        <div class="tab-content p-3 p-md-4" id="hubungiInfoTabContent">

            {{-- TAB 1: SOALAN LAZIM (FAQ) --}}
            <div class="tab-pane fade show active" id="tab-faq-pane" role="tabpanel" aria-labelledby="tab-faq-btn">
                <div class="accordion accordion-flush" id="faqPortalAccordion" style="scroll-margin-top: 90px;">
                    <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                1. Bagaimanakah cara untuk menghantar pendaftaran surau baharu?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqPortalAccordion">
                            <div class="accordion-body small text-secondary" style="line-height: 1.65;">
                                Klik menu <strong>Perkhidmatan &rarr; Pendaftaran Surau Baharu</strong> di bahagian atas portal. Lengkapkan maklumat surau, jawatankuasa penaja dan dokumen sokongan (anda boleh simpan sebagai draf sebelum menghantar). Setelah dihantar, simpan <strong>Nombor Rujukan</strong> yang dijana untuk semakan status.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                2. Bagaimanakah cara menyemak status permohonan pendaftaran surau?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqPortalAccordion">
                            <div class="accordion-body small text-secondary" style="line-height: 1.65;">
                                Pilih menu <strong>Perkhidmatan &rarr; Semak Status Permohonan</strong> dan masukkan Nombor Rujukan rasmi anda (contoh: <code>SURAU-XXXXXX</code>). Sistem akan memaparkan status semasa semakan Masjid Kariah, temujanji lawatan tapak dan kelulusan JAWI.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                3. Bagaimanakah pelantikan AJK baharu dan Surat Pentauliahan diuruskan?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqPortalAccordion">
                            <div class="accordion-body small text-secondary" style="line-height: 1.65;">
                                Semua pelantikan AJK surau hendaklah dibuat melalui <strong>Modul Mesyuarat Agung Tahunan (AGM Bil. 1)</strong> oleh Pentadbir Surau (Setiausaha). Setelah kehadiran direkodkan, senarai AJK dilantik daripada kalangan yang hadir dan dihantar bersama minit mesyuarat untuk pengesahan JAWI. Selepas disahkan, Surat Pentauliahan dan akaun pegawai kewangan akan dijana secara automatik.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                4. Bagaimanakah aliran pengurusan kewangan dan audit bagi AGM Bil. 2?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqPortalAccordion">
                            <div class="accordion-body small text-secondary" style="line-height: 1.65;">
                                Bendahari merekod transaksi tunai/bank dan memuat naik penyata bank bulanan melalui <strong>Modul Kewangan Pintar</strong>. Setiap penutupan bulanan dan penyata tahunan disahkan secara digital oleh <strong>Pengerusi Surau</strong>, kemudian diaudit oleh kedua-dua <strong>Pemeriksa Kira-Kira (1 &amp; 2)</strong> sebelum dijana sebagai Laporan Kewangan Diaudit (PDF) untuk AGM Bil. 2.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-3 overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                5. Saya terlupa kata laluan, menghadapi isu 2FA, atau ingin menukar Pentadbir Surau. Apa perlu dilakukan?
                            </button>
                        </h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqPortalAccordion">
                            <div class="accordion-body small text-secondary" style="line-height: 1.7;">
                                <ul class="mb-0 ps-3">
                                    <li class="mb-1">
                                        <strong>Lupa Kata Laluan:</strong> Klik pautan <a href="{{ route('password.request') }}" class="fw-semibold text-decoration-none">Lupa Kata Laluan?</a> di halaman Log Masuk untuk menerima pautan tetapan semula kata laluan ke alamat e-mel berdaftar anda.
                                    </li>
                                    <li class="mb-1">
                                        <strong>Tetapan Semula Google Authenticator (2FA):</strong> Jika anda menukar atau kehilangan peranti telefon, sila hubungi <strong>Pentadbir Sistem / {{ $hubungiBahagian }}</strong> melalui telefon <strong>{{ $hubungiTelefon }}</strong> atau e-mel <a href="mailto:{{ $hubungiEmel }}" class="fw-semibold text-decoration-none">{{ $hubungiEmel }}</a> untuk penetapan semula 2FA.
                                    </li>
                                    <li>
                                        <strong>Pertukaran Pentadbir Surau:</strong> Dilaksanakan secara digital melalui aliran <strong>Serah Tugas Pentadbir</strong> selepas pengesahan keputusan Mesyuarat AGM di dalam sistem (hubungi Pentadbir Sistem / JAWI hanya jika berlaku kes luar jangka seperti akaun lama tidak dapat diakses).
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: SENARAI MASJID KARIAH PUTRAJAYA --}}
            <div class="tab-pane fade" id="tab-masjid-pane" role="tabpanel" aria-labelledby="tab-masjid-btn">
                <p class="text-muted small mb-3">
                    Rujukan perhubungan peringkat Kariah Masjid bagi semakan pendaftaran dan urusan pentadbiran surau di Putrajaya.
                </p>

                <div class="row g-3">
                    @forelse($senaraiMasjid as $m)
                        <div class="col-md-6 col-lg-4">
                            <div class="hubungi-masjid-item p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6 class="fw-bold text-dark mb-2">
                                        <i class="fa-solid fa-mosque me-2" style="color: #1e3a8a;"></i>{{ $m->nama_masjid }}
                                    </h6>
                                    @if($m->alamat)
                                        <div class="small text-muted mb-2 d-flex align-items-start gap-2">
                                            <i class="fa-solid fa-location-dot text-danger mt-1 flex-shrink-0" style="width: 14px;"></i>
                                            <span>{{ $m->alamat }}</span>
                                        </div>
                                    @endif
                                    @if($m->no_tel)
                                        <div class="small text-muted mb-2 d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-phone text-success flex-shrink-0" style="width: 14px;"></i>
                                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $m->no_tel) }}" class="text-decoration-none text-muted">{{ $m->no_tel }}</a>
                                        </div>
                                    @endif
                                </div>

                                <div class="pt-2 mt-2 border-top d-flex justify-content-between align-items-center gap-2">
                                    @if(in_array($m->id, $masjidDirektoriIds ?? [], true))
                                        <a href="{{ route('portal.direktori', ['masjid_id' => $m->id]) }}" class="text-decoration-none fw-semibold small" style="color: #1e40af;">
                                            Lihat Surau Kariah <i class="fa-solid fa-arrow-right ms-1 fa-xs"></i>
                                        </a>
                                    @else
                                        <span class="small text-muted">Tiada surau aktif dalam direktori</span>
                                    @endif
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($m->nama_masjid . ' Putrajaya') }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="btn btn-sm btn-outline-secondary bg-white py-0 px-2 rounded-2"
                                       style="font-size: 0.75rem;">
                                        <i class="fa-solid fa-map-location-dot me-1"></i>Peta
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-light border text-muted small mb-0 rounded-3">Tiada rekod masjid kariah buat masa ini.</div>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

</div>

@endsection
