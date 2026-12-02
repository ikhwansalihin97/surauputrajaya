@extends('layouts.portal')

@section('content')

{{-- ── HEADER BANNER HUBUNGI KAMI ── --}}
<div class="py-5 text-white shadow-sm" style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%);">
    <div class="container">
        <span class="badge bg-white bg-opacity-25 text-white px-3 py-1.5 mb-2 fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.05em;">
            <i class="fa-solid fa-headset me-1"></i> KHIDMAT PELANGGAN &amp; RUJUKAN
        </span>
        <h2 class="fw-bold mb-1">Hubungi Kami</h2>
        <p class="mb-0 small" style="color: #e0f2fe;">
            Maklumat perhubungan rasmi Bahagian Pengurusan Surau (JAWI), senarai Masjid Kariah Putrajaya, serta panduan soalan lazim sistem.
        </p>
    </div>
</div>

<div class="container py-5">

    {{-- ── 1. MAKLUMAT PEJABAT JAWI & PETA LOKASI ── --}}
    <div class="row g-4 mb-5">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="border-top: 4px solid #1e40af !important;">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #eff6ff; color: #1e40af;">
                                <i class="fa-solid fa-building-columns fa-lg"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Bahagian Pengurusan Surau</h5>
                                <small class="text-muted">Jabatan Agama Islam Wilayah Persekutuan (JAWI)</small>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-3 small text-secondary mt-3">
                            <div class="d-flex align-items-start gap-3">
                                <i class="fa-solid fa-location-dot text-primary mt-1" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold text-dark">Alamat Pejabat</div>
                                    <div>
                                        Jabatan Agama Islam Wilayah Persekutuan (JAWI),<br>
                                        Cawangan Putrajaya, Kompleks Islam Putrajaya,<br>
                                        No. 23, Jalan Tunku Abdul Rahman, Presint 3,<br>
                                        62100 Putrajaya, Wilayah Persekutuan.
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <i class="fa-solid fa-phone text-success mt-1" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold text-dark">Telefon Rasmi</div>
                                    <div>03-2274 9333</div>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <i class="fa-solid fa-envelope text-info mt-1" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold text-dark">E-mel Rasmi</div>
                                    <div><a href="mailto:admin@surau.gov.my" class="text-decoration-none">admin@surau.gov.my</a></div>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <i class="fa-regular fa-clock text-warning mt-1" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold text-dark">Waktu Operasi Kaunter &amp; Pejabat</div>
                                    <div>Isnin – Khamis: 8:00 pagi – 5:00 petang</div>
                                    <div>Jumaat: 8:00 pagi – 12:15 tengah hari &amp; 2:45 – 5:00 petang</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Sabtu, Ahad &amp; Cuti Umum: Tutup</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 mt-4 border-top d-flex flex-wrap gap-2">
                        <a href="https://www.jawi.gov.my" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary fw-semibold">
                            <i class="fa-solid fa-globe me-1"></i> Portal Rasmi JAWI
                        </a>
                        <a href="https://www.google.com/maps/search/?api=1&query=Kompleks+Islam+Putrajaya+Presint+3" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary fw-semibold">
                            <i class="fa-solid fa-map-location-dot me-1"></i> Arah Google Maps
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100 overflow-hidden">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-map-pin text-danger me-2"></i>Lokasi Pejabat JAWI Cawangan Putrajaya
                    </h6>
                    <span class="badge bg-light text-secondary border">Presint 3, Putrajaya</span>
                </div>
                <div class="card-body p-0" style="min-height: 360px;">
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

    {{-- ── 2. SENARAI HUBUNGAN MASJID KARIAH PUTRAJAYA ── --}}
    <div class="mb-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-3 gap-2">
            <div>
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 mb-1 fw-semibold">
                    <i class="fa-solid fa-mosque me-1"></i> KARIAH PUTRAJAYA
                </span>
                <h4 class="fw-bold text-dark mb-0">Senarai Masjid Kariah</h4>
                <p class="text-muted small mb-0">Rujukan semakan peringkat kariah masjid bagi pendaftaran dan urusan surau di Putrajaya.</p>
            </div>
            @if($adaDirektoriSurau ?? false)
                <a href="{{ route('portal.direktori') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="fa-solid fa-book-atlas me-1"></i> Lihat Direktori Surau
                </a>
            @endif
        </div>

        <div class="row g-3">
            @forelse($senaraiMasjid as $m)
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-3 h-100" style="border-left: 4px solid #0284c7 !important;">
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div>
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="fa-solid fa-mosque text-primary me-1.5"></i>{{ $m->nama_masjid }}
                                </h6>
                                @if($m->alamat)
                                    <div class="small text-muted mb-1.5 d-flex align-items-start gap-2">
                                        <i class="fa-solid fa-location-dot text-danger mt-1 flex-shrink-0" style="width: 13px;"></i>
                                        <span>{{ $m->alamat }}</span>
                                    </div>
                                @endif
                                @if($m->no_tel)
                                    <div class="small text-muted mb-2 d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-phone text-success flex-shrink-0" style="width: 13px;"></i>
                                        <span>{{ $m->no_tel }}</span>
                                    </div>
                                @endif
                            </div>
                            <div class="pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                                @if(in_array($m->id, $masjidDirektoriIds ?? [], true))
                                    <a href="{{ route('portal.direktori', ['masjid_id' => $m->id]) }}" class="btn btn-sm btn-link p-0 text-decoration-none fw-semibold small">
                                        Lihat Surau Kariah <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                @else
                                    <span class="small text-muted">Tiada surau aktif dalam direktori</span>
                                @endif
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($m->nama_masjid . ' Putrajaya') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-map-location-dot me-1"></i>Peta
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-light border text-muted small mb-0">Tiada rekod masjid kariah buat masa ini.</div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── 3. SOALAN LAZIM (FAQ) ── --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-circle-question text-primary me-2"></i>Soalan Lazim (FAQ)
            </h5>
            <small class="text-muted">Panduan pantas penggunaan Portal Pengurusan Surau (JAWI).</small>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="accordion accordion-flush" id="faqPortalAccordion">
                <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                            1. Bagaimanakah cara untuk menghantar pendaftaran surau baharu?
                        </button>
                    </h2>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqPortalAccordion">
                        <div class="accordion-body small text-secondary">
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
                        <div class="accordion-body small text-secondary">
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
                        <div class="accordion-body small text-secondary">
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
                        <div class="accordion-body small text-secondary">
                            Bendahari merekod transaksi tunai/bank dan memuat naik penyata bank bulanan melalui <strong>Modul Kewangan Pintar</strong>. Setiap penutupan bulanan dan penyata tahunan disahkan secara digital oleh <strong>Pengerusi Surau</strong>, kemudian diaudit oleh kedua-dua <strong>Pemeriksa Kira-Kira (1 &amp; 2)</strong> sebelum dijana sebagai Laporan Kewangan Diaudit (PDF) untuk AGM Bil. 2.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border rounded-3 overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                            5. Saya terlupa kata laluan atau menghadapi isu Pengesahan Dua Faktor (2FA). Apa perlu dilakukan?
                        </button>
                    </h2>
                    <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqPortalAccordion">
                        <div class="accordion-body small text-secondary">
                            Untuk menetapkan semula kata laluan, gunakan pautan <em>Lupa Kata Laluan</em> di halaman Log Masuk. Bagi isu tetapan semula Google Authenticator (2FA) atau pertukaran akses akaun Pentadbir Surau, sila hubungi Bahagian Pengurusan Surau JAWI melalui telefon <strong>03-2274 9333</strong> atau e-mel <a href="mailto:admin@surau.gov.my">admin@surau.gov.my</a>.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

@endsection
