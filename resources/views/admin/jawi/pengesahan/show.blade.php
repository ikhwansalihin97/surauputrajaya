@extends('layouts.app')

@section('content')
<div class="container py-4">
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-file-invoice me-2 text-success"></i> Semakan Permohonan: {{ $application->reference_no }} @include('admin.permohonan._jenis_badge', ['application' => $application])
            </h4>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-secondary font-monospace"><i class="fa-solid fa-calendar-days me-1"></i> Tarikh Hantar: {{ $application->created_at->format('d/m/Y h:i A') }}</span>

                @php
                    $masjidHeaderConf = $application->masjidConfirmation;
                    $jawiHeaderConf = $application->jawiConfirmation;
                    $jawiHeaderLulus = in_array($jawiHeaderConf?->status, ['APPROVED', 'DISAHKAN'], true);
                    $masjidHeaderLulus = in_array($masjidHeaderConf?->status, ['APPROVED', 'DISAHKAN'], true);
                    $headerAdalahBaharu = !$application->isRevision();
                @endphp

                {{-- 1. SEMAKAN JAWI --}}
                @if($jawiHeaderLulus)
                    <span class="badge bg-success"><i class="fa-solid fa-building-columns me-1"></i> SEMAKAN JAWI: DISAHKAN</span>
                @elseif($jawiHeaderConf?->status === 'REJECTED' && $application->status !== 'PENDING')
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-building-columns me-1"></i> SEMAKAN JAWI: DIPULANGKAN</span>
                @elseif($jawiHeaderConf?->status === 'REJECTED')
                    <span class="badge bg-primary"><i class="fa-solid fa-building-columns me-1"></i> SEMAKAN JAWI: DIHANTAR SEMULA</span>
                @else
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-building-columns me-1"></i> SEMAKAN JAWI: MENUNGGU</span>
                @endif

                {{-- 2. SOKONGAN MASJID --}}
                @if($masjidHeaderLulus)
                    <span class="badge bg-success"><i class="fa-solid fa-mosque me-1"></i> SOKONGAN MASJID: DISOKONG</span>
                @elseif($masjidHeaderConf?->status === 'REJECTED' && $application->status !== 'PENDING')
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-mosque me-1"></i> SOKONGAN MASJID: DIPULANGKAN</span>
                @elseif($masjidHeaderConf?->status === 'REJECTED')
                    <span class="badge bg-primary"><i class="fa-solid fa-mosque me-1"></i> SOKONGAN MASJID: DIHANTAR SEMULA</span>
                @elseif($headerAdalahBaharu && !$jawiHeaderLulus)
                    <span class="badge bg-light text-secondary border"><i class="fa-solid fa-mosque me-1"></i> SOKONGAN MASJID: BELUM DIHANTAR</span>
                @else
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-mosque me-1"></i> SOKONGAN MASJID: MENUNGGU</span>
                @endif

                {{-- 3. TEMUJANJI LAWATAN TAPAK --}}
                @if($application->appointment)
                    <span class="badge bg-primary text-white"><i class="fa-solid fa-calendar-check me-1"></i> TEMUJANJI: {{ $application->appointment->tarikh_temujanji?->format('d/m/Y') }}</span>
                @endif

                {{-- 4. STATUS KESELURUHAN --}}
                @if($application->status === 'APPROVED')
                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> KESELURUHAN: DILULUSKAN</span>
                @elseif($application->correctionReturnStage() !== null)
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-rotate-left me-1"></i> KESELURUHAN: DIPULANGKAN UNTUK PEMBETULAN</span>
                @elseif($application->status === 'REJECTED')
                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i> KESELURUHAN: DITOLAK</span>
                @elseif($headerAdalahBaharu && $jawiHeaderLulus && !$masjidHeaderLulus)
                    <span class="badge bg-info text-dark"><i class="fa-solid fa-clock me-1"></i> MENUNGGU SOKONGAN MASJID</span>
                @else
                    <span class="badge bg-info text-dark"><i class="fa-solid fa-clock me-1"></i> DALAM PROSES JAWI</span>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($application->bolehCetakSuratPendaftaran())
                <a href="{{ route('laporan.permohonan.surat-pendaftaran', $application->id) }}" target="_blank" class="btn btn-success btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-file-circle-check me-1"></i> Surat Pengesahan (PDF)
                </a>
            @endif
            <a href="{{ route('admin.jawi.pengesahan.cetak', $application->id) }}" target="_blank" class="btn btn-primary btn-sm fw-medium shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Cetak Permohonan (PDF)
            </a>
            <a href="{{ route('admin.jawi.pengesahan.index') }}" class="btn btn-outline-secondary btn-sm fw-medium">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Senarai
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

    <div class="row g-4">
        <!-- Ruang Paparan Kesemua Maklumat Permohonan -->
        <div class="col-lg-8">

            <!-- Seksyen 1: Maklumat Am Surau -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    1. Maklumat Surau
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><strong>Nama Surau:</strong> <div class="text-secondary">{{ $application->nama_surau ?? '-' }}</div></div>
                        <div class="col-md-6"><strong>Kategori Surau:</strong> <div class="text-secondary">{{ $application->kategori_surau ?? '-' }}</div></div>
                        <div class="col-md-6">
                            <strong>Kariah Masjid:</strong>
                            <div class="text-secondary">
                                @if($application->masjid?->nama_masjid || $application->kariah_masjid)
                                    {{ $application->masjid?->nama_masjid ?? $application->kariah_masjid }}
                                @else
                                    <span class="badge bg-warning text-dark">Belum ditetapkan (ditentukan oleh JAWI)</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6"><strong>No. Telefon Surau:</strong> <div class="text-secondary">{{ $application->no_tel_surau ?? '-' }}</div></div>
                        <div class="col-md-6"><strong>Alamat Surau:</strong> <div class="text-secondary">{{ $application->alamat_surau ?? '-' }}</div></div>
                        <div class="col-md-6"><strong>Alamat Surat-Menyurat:</strong> <div class="text-secondary">{{ $application->alamat_surat ?? '-' }}</div></div>
                    </div>
                </div>
            </div>

            <!-- Seksyen 2: Maklumat Tapak & Struktur Bangunan -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    2. Maklumat Tapak & Struktur Bangunan
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <!-- Kawasan Tapak & Butiran -->
                        <div class="col-md-6">
                            <strong>Kawasan Tapak:</strong> 
                            <div class="text-secondary">
                                {{ $application->kawasan_surau ?? '-' }}
                                @if(($application->kawasan_surau === 'Lain-lain' || !empty($application->kawasan_lain)) && $application->kawasan_lain)
                                    <span class="text-muted">({{ $application->kawasan_lain }})</span>
                                @endif
                            </div>
                        </div>

                        <!-- Taraf Tapak -->
                        <div class="col-md-6">
                            <strong>Taraf Tapak Bangunan:</strong> 
                            <div class="text-secondary">{{ $application->taraf_tapak ?? '-' }}</div>
                        </div>

                        <!-- No Lot / Geran Tanah -->
                        <div class="col-md-6">
                            <strong>No. Lot / Geran Tanah:</strong> 
                            <div class="text-secondary font-monospace fw-bold">{{ $application->no_lot_geran ?? '-' }}</div>
                        </div>

                        <!-- Surau Berdekatan & Jarak -->
                        <div class="col-md-6">
                            <strong>Surau Berdekatan (Jarak):</strong> 
                            <div class="text-secondary">
                                {{ $application->nama_surau_berdekatan ?? '-' }} 
                                @if($application->jarak_surau_berdekatan)
                                    <span class="badge bg-light text-dark border ms-1">{{ $application->jarak_surau_berdekatan }} KM</span>
                                @endif
                            </div>
                        </div>

                        <hr class="my-2 text-muted opacity-25">

                        <!-- Jenis Bangunan -->
                        <div class="col-md-3">
                            <strong>Jenis Bangunan:</strong> 
                            <div class="text-secondary">{{ $application->jenis_bangunan ?? '-' }}</div>
                        </div>

                        <!-- Tingkat Bangunan -->
                        <div class="col-md-3">
                            <strong>Tingkat Bangunan:</strong> 
                            <div class="text-secondary">{{ $application->tingkat_bangunan ?? '-' }}</div>
                        </div>

                        <!-- Tahun Didirikan -->
                        <div class="col-md-3">
                            <strong>Tahun Didirikan:</strong> 
                            <div class="text-secondary font-monospace">{{ $application->tahun_didirikan ?? '-' }}</div>
                        </div>

                        <!-- Perbelanjaan Pembinaan -->
                        <div class="col-md-3">
                            <strong>Kos Pembinaan:</strong> 
                            <div class="text-secondary font-monospace fw-bold text-success">
                                RM {{ number_format($application->jumlah_perbelanjaan ?? 0, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Seksyen 3: Kemudahan & Kelengkapan -->
            <!-- <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    <i class="fa-solid fa-faucet-drip me-2 text-success"></i> 3. Kemudahan & Kelengkapan
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><strong>Tempat Wuduk:</strong> <div class="text-secondary">{{ $application->kemudahan_wuduk ? 'Ada' : 'Tiada' }}</div></div>
                        <div class="col-md-4"><strong>Bilik Tandas:</strong> <div class="text-secondary">{{ $application->kemudahan_tandas ? 'Ada' : 'Tiada' }}</div></div>
                        <div class="col-md-4"><strong>Pembesar Suara (PA System):</strong> <div class="text-secondary">{{ $application->kemudahan_pa_system ? 'Ada' : 'Tiada' }}</div></div>
                        <div class="col-md-4"><strong>Pendingin Hawa / Kipas:</strong> <div class="text-secondary">{{ $application->kemudahan_pendingin_hawa ? 'Ada' : 'Tiada' }}</div></div>
                        <div class="col-md-4"><strong>Kawasan Tempat Letak Kereta:</strong> <div class="text-secondary">{{ $application->kemudahan_parkir ? 'Ada' : 'Tiada' }}</div></div>
                        <div class="col-md-4"><strong>Bilik Pengurusan / Stor:</strong> <div class="text-secondary">{{ $application->kemudahan_stor ? 'Ada' : 'Tiada' }}</div></div>
                    </div>
                </div>
            </div> -->

            <!-- Seksyen 3: Maklumat Bank & Sumber Kewangan -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    3. Maklumat Bank & Sumber Kewangan
                </div>
                <div class="card-body">
                    
                    <!-- Sub-Seksyen A: Maklumat Bank -->
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="fa-solid fa-building-columns me-1 text-success"></i> Maklumat Bank
                    </h6>
                    
                    <div class="row g-3 mb-4">
                        @if(blank($application->nama_bank) && blank($application->no_akaun_bank))
                            <div class="col-12">
                                <div class="alert alert-warning py-2 px-3 mb-0 small">
                                    <i class="fa-solid fa-circle-info me-1"></i>
                                    <strong>Belum Mempunyai Akaun Bank:</strong> Pembukaan akaun akan dibuat selepas pelantikan AJK dalam AGM Bil. 1 dan dilengkapkan oleh Bendahari Surau.
                                </div>
                            </div>
                        @else
                            <div class="col-md-6">
                                <strong>Nama Bank:</strong>
                                <div class="text-secondary fw-semibold">{{ $application->nama_bank ?? '-' }}</div>
                            </div>
                            
                            <div class="col-md-6">
                                <strong>No. Akaun Bank:</strong>
                                <div class="text-secondary font-monospace fw-bold">{{ $application->no_akaun_bank ?? '-' }}</div>
                            </div>

                            <div class="col-md-6">
                                <strong>Alamat Cawangan Bank:</strong>
                                <div class="text-secondary">{{ $application->alamat_bank ?? '-' }}</div>
                            </div>

                            <div class="col-md-6">
                                <strong>Penama Akaun Bank:</strong>
                                <div class="text-secondary">{{ $application->penama_akaun ?? '-' }}</div>
                            </div>
                        @endif
                    </div>

                    <!-- Sub-Seksyen B: Maklumat Sumber Kewangan Surau -->
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="fa-solid fa-hand-holding-dollar me-1 text-success"></i> Maklumat Sumber Kewangan
                    </h6>
                    
                    <div class="mt-3">
                        @php
                            // 1. Dapatkan data sumber kewangan
                            $dataSumber = $application->sumber_kewangan;

                            // 2. Jika data adalah string JSON, tukarkan kepada Array PHP
                            if (is_string($dataSumber)) {
                                $decoded = json_decode($dataSumber, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $dataSumber = $decoded;
                                } else {
                                    $dataSumber = array_map('trim', explode(',', $dataSumber));
                                }
                            }
                        @endphp

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="bg-light text-secondary small text-uppercase">
                                    <tr>
                                        <th class="text-center" style="width: 50px;">Bil.</th>
                                        <th>Butiran Sumber Kewangan Surau</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(is_array($dataSumber) && count($dataSumber) > 0)
                                        @foreach($dataSumber as $index => $sumber)
                                            @if(!empty($sumber))
                                                <tr>
                                                    <td class="text-center font-monospace text-muted fw-bold">{{ $loop->iteration }}</td>
                                                    <td class="text-secondary fw-medium">{{ $sumber }}</td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="2" class="text-center text-muted py-3">
                                                <i class="fa-solid fa-circle-info me-1"></i> Tiada sumber kewangan dinyatakan.
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Seksyen 4: Maklumat Penduduk & Aktiviti Surau -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    4. Maklumat Penduduk & Aktiviti Surau
                </div>
                <div class="card-body">
                    
                    <!-- Sub-Seksyen A: Statistik Penduduk Islam -->
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="fa-solid fa-people-group me-1 text-success"></i> Statisik Penduduk Islam
                    </h6>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <div class="text-muted small fw-semibold mb-1">Lelaki</div>
                                <div class="h5 mb-0 fw-bold text-dark font-monospace">
                                    {{ number_format($application->penduduk_lelaki ?? 0) }} <span class="fs-6 fw-normal text-muted">Orang</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <div class="text-muted small fw-semibold mb-1">Perempuan</div>
                                <div class="h5 mb-0 fw-bold text-dark font-monospace">
                                    {{ number_format($application->penduduk_perempuan ?? 0) }} <span class="fs-6 fw-normal text-muted">Orang</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-success bg-opacity-10 border-success border-opacity-25">
                                <div class="text-success small fw-bold mb-1">Jumlah Keseluruhan</div>
                                <div class="h5 mb-0 fw-bold text-success font-monospace">
                                    @php
                                        $totalPenduduk = ($application->penduduk_lelaki ?? 0) + ($application->penduduk_perempuan ?? 0);
                                    @endphp
                                    {{ number_format($totalPenduduk) }} <span class="fs-6 fw-normal text-success">Orang</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sub-Seksyen B: Kekerapan Aktiviti Surau (Sebulan) -->
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="fa-solid fa-book-quran me-1 text-success"></i> Kekerapan Aktiviti & Pengajian (Sebulan)
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <strong>Kelas Pengajian:</strong>
                            <div class="text-secondary mt-1">
                                <span class="badge bg-light text-dark border font-monospace fs-6">
                                    {{ $application->kelas_pengajian_sebulan ?? 0 }}
                                </span> kali sebulan
                            </div>
                        </div>

                        <div class="col-md-4">
                            <strong>Ceramah / Syarahan Umum:</strong>
                            <div class="text-secondary mt-1">
                                <span class="badge bg-light text-dark border font-monospace fs-6">
                                    {{ $application->ceramah_sebulan ?? 0 }}
                                </span> kali sebulan
                            </div>
                        </div>

                        <div class="col-md-4">
                            <strong>Kelas Didikan Kanak-Kanak:</strong>
                            <div class="text-secondary mt-1">
                                <span class="badge bg-light text-dark border font-monospace fs-6">
                                    {{ $application->kelas_kanak_sebulan ?? 0 }}
                                </span> kali sebulan
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Seksyen 5: Ahli Jawatankuasa (Jadual Bertingkat UI Baharu) -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    5. Senarai Ahli Jawatankuasa (AJK) Surau
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 small">
                            <thead class="bg-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="ps-3 text-center" style="width: 40px;">Bil.</th>
                                    <th>Maklumat Peribadi</th>
                                    <th class="text-center">Jawatan</th>
                                    <th>Maklumat Untuk Dihubungi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($application->committees as $index => $ajk)
                                    @php
                                        $isApplicant = $ajk->is_applicant || ($application->pemohon_ic == ($ajk->ic_no ?? $ajk->ic ?? $ajk->ajk_ic_no));
                                        
                                        // Dapatkan teks jawatan & tetapkan warna badge secara dinamik
                                        $jawatanNama = $ajk->jawatan ?? $ajk->ajk_jawatan ?? 'AJK';
                                        $badgeJawatanColor = match(strtolower(trim($jawatanNama))) {
                                            'pengerusi', 'pengerusi surau' => 'bg-danger text-danger border-danger',
                                            'timbalan pengerusi', 'naib pengerusi' => 'bg-warning text-dark border-warning',
                                            'setiausaha', 'setiausaha surau' => 'bg-primary text-primary border-primary',
                                            'penolong setiausaha' => 'bg-info text-info border-info',
                                            'bendahari', 'bendahari surau' => 'bg-success text-success border-success',
                                            default => 'bg-secondary text-secondary border-secondary'
                                        };
                                    @endphp
                                    
                                    <!-- Baris Maklumat Utama -->
                                    <tr class="{{ $isApplicant ? 'bg-success bg-opacity-10' : '' }} border-bottom-0">
                                        <td class="ps-3 text-center font-monospace text-muted fw-bold" rowspan="2">{{ $index + 1 }}</td>
                                        
                                        <!-- Kolum 1: Maklumat Peribadi (Nama, IC, Status Pemohon Utama) -->
                                        <td>
                                            <div class="text-muted font-monospace">
                                                <span>Nama: {{ $ajk->nama ?? $ajk->ajk_nama }}</span>
                                            </div>
                                            <div class="text-muted font-monospace">
                                                No. KP: {{ $ajk->ic_no ?? $ajk->ic ?? $ajk->ajk_ic_no ?? '-' }}
                                            </div>
                                            @if($isApplicant)
                                                <span class="badge bg-success px-2 py-0.5" style="font-size: 0.7rem;">
                                                    <i class="fa-solid fa-user-check me-1"></i> Pemohon Utama
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Kolum 2: Jawatan -->
                                        <td class="font-monospace text-dark text-center">
                                            <span class="badge bg-opacity-10 border border-opacity-25 font-monospace {{ $badgeJawatanColor }} ">
                                                {{ $jawatanNama }}
                                            </span>
                                        </td>

                                        <!-- Kolum 3: No. Tel -->
                                        <td class="font-monospace text-dark">
                                            No. Tel: {{ $ajk->no_tel ?? $ajk->ajk_no_tel ?? '-' }}<br>
                                            E-Mel: {{ $ajk->email ?? $ajk->ajk_email ?? '-' }}
                                        </td>
                                    </tr>

                                    <!-- Baris Sub-Row Khusus Alamat Rumah -->
                                    <tr class="{{ $isApplicant ? 'bg-success bg-opacity-10' : 'bg-light bg-opacity-50' }}">
                                        <td colspan="4" class="py-2 text-secondary border-top-0">
                                            <small class="fw-semibold text-dark"> Alamat Rumah:</small>
                                            <span class="text-dark">{{ $ajk->alamat ?? $ajk->ajk_alamat ?? '-' }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <i class="fa-solid fa-folder-xmark me-1"></i> Tiada rekod AJK ditemui.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- =========================================================
                SEKsyen 6: DOKUMEN SOKONGAN & MINIT MESYUARAT
            ========================================================= -->

            <div class="card border-0 shadow-sm rounded-3 mb-4">

                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    6. Dokumen Sokongan & Minit Mesyuarat
                </div>

                <div class="card-body">

                    <!-- DOKUMEN SOKONGAN -->
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="fa-solid fa-file-lines me-1 text-success"></i>
                        Fail Dokumen Sokongan
                    </h6>

                    <div class="row g-3 mb-4">

                        @if(isset($application->documents)
                            && $application->documents->count() > 0)

                            @foreach($application->documents as $doc)

                                @php
                                    $jenisRaw = strtoupper(
                                        $doc->jenis_dokumen
                                        ?? $doc->nama_dokumen
                                        ?? ''
                                    );

                                    $labelMapping = [
                                        'MINIT_MESYUARAT'   => 'Minit Mesyuarat Penubuhan',
                                        'IC_PENGERUSI'      => 'Salinan IC Pengerusi',
                                        'IC_SETIAUSAHA'     => 'Salinan IC Setiausaha',
                                        'IC_BENDAHARI'      => 'Salinan IC Bendahari',
                                        'PENGESAHAN_KIBLAT' => 'Surat Pengesahan Arah Kiblat',
                                        'SALINAN_IC_AJK'    => 'Salinan IC AJK (Gabungan)',
                                    ];

                                    $tajukDokumen =
                                        $labelMapping[$jenisRaw]
                                        ?? ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                strtolower($jenisRaw)
                                            )
                                        );

                                    $filePath =
                                        $doc->fail_path
                                        ?? $doc->file_path;

                                    $ext = $filePath
                                        ? strtoupper(
                                            pathinfo(
                                                $filePath,
                                                PATHINFO_EXTENSION
                                            )
                                        )
                                        : 'PDF/Imej';
                                @endphp

                                <div class="col-md-6">

                                    <div class="p-3 border rounded bg-light
                                                d-flex justify-content-between
                                                align-items-center">

                                        <div class="overflow-hidden me-2">

                                            <div class="fw-bold small text-dark text-truncate">
                                                {{ $tajukDokumen }}
                                            </div>

                                            <div class="text-muted small d-flex align-items-center gap-1 flex-wrap mt-0.5">
                                                Format:
                                                <span class="badge bg-light text-dark border font-monospace">
                                                    {{ $ext }}
                                                </span>
                                                @if($doc->is_disahkan)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                        <i class="fa-solid fa-circle-check me-1"></i>Disahkan
                                                    </span>
                                                @endif
                                            </div>

                                        </div>


                                        @if($filePath)

                                            <a
                                                href="{{ asset('storage/' . $filePath) }}"
                                                target="_blank"
                                                class="btn btn-sm btn-outline-success flex-shrink-0">

                                                <i class="fa-solid fa-eye me-1"></i>
                                                Lihat Fail

                                            </a>

                                        @else

                                            <span class="badge bg-secondary">
                                                Tiada Fail
                                            </span>

                                        @endif

                                    </div>

                                </div>

                            @endforeach

                        @else

                            <div class="col-12">

                                <div class="p-3 border rounded bg-light
                                            text-center text-muted small">

                                    <i class="fa-solid fa-folder-xmark me-1"></i>

                                    Tiada fail dokumen sokongan dimuat naik.

                                </div>

                            </div>

                        @endif

                    </div>


                </div>

            </div>

            <!-- Seksyen 7: Akuan Pengesahan Pemohon -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header text-white fw-bold py-2.5" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                    7. Akuan Pengesahan Pemohon
                </div>
                <div class="card-body">
                    <div class="alert alert-success bg-success bg-opacity-10 border border-success border-opacity-25 mb-0 p-3">
                        <div class="d-flex align-items-start">
                            <i class="fa-solid fa-circle-check text-success fa-lg me-3 mt-1"></i>
                            <div>
                                <h6 class="fw-bold text-success mb-1">Pengesahan Diperakukan oleh Pemohon</h6>
                                <p class="small text-secondary mb-0">
                                    Pemohon (<strong>{{ $application->pemohon_nama }}</strong>) telah mengesahkan bahawa segala maklumat yang diberikan di dalam permohonan pendaftaran ini adalah sah, benar, dan betul semasa penghantaran borang.
                                </p>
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
                    PANEL BERFASA PENTADBIR JAWI (3 TAB STEPPER)
                ====================================================== -->
                <div class="card border-0 shadow-sm rounded-3 mb-3 overflow-hidden">
                    <div class="card-header text-white py-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);">
                        <div>
                            <div class="fw-bold">
                                <i class="fa-solid fa-sliders me-2"></i>Proses Pengesahan JAWI
                            </div>
                            <small class="opacity-75">{{ $isNewApp ? 'Semakan JAWI → Sokongan Masjid → Lawatan & Pengesahan' : '3 fasa semakan & kelulusan permohonan' }}</small>
                        </div>
                        @if($isZonApproved)
                            <span class="badge bg-success border border-white border-opacity-50 fw-bold">LULUS</span>
                        @elseif($isJawiDocReturnedWaiting || $isZonReturnedWaiting)
                            <span class="badge bg-warning text-dark fw-bold">DIPULANGKAN</span>
                        @elseif($isNewApp && !$isJawiDocApproved)
                            <span class="badge bg-warning text-dark fw-bold">FASA 1</span>
                        @elseif(!$isMasjidApproved)
                            <span class="badge bg-info text-dark fw-bold">{{ $isMasjidReturnedWaiting ? 'DIPULANGKAN MASJID' : 'MENUNGGU MASJID' }}</span>
                        @elseif($hasAppointment)
                            <span class="badge bg-light text-primary fw-bold">FASA 3</span>
                        @elseif($isJawiDocApproved)
                            <span class="badge bg-light text-primary fw-bold">FASA 2</span>
                        @else
                            <span class="badge bg-warning text-dark fw-bold">FASA 1</span>
                        @endif
                    </div>

                    {{-- NAVIGASI 3 FASA --}}
                    <div class="bg-light border-bottom p-2">
                        <ul class="nav nav-pills nav-fill gap-1" id="jawiStepperTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-2 px-2 small fw-semibold {{ $activeTab === 'dokumen' ? 'active' : '' }}"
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
                                        <i class="fa-solid fa-paper-plane text-primary me-1"></i>
                                    @else
                                        <span class="badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1">1</span>
                                    @endif
                                    Dokumen
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-2 px-2 small fw-semibold {{ $activeTab === 'lawatan' ? 'active' : '' }}"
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
                                <button class="nav-link py-2 px-2 small fw-semibold {{ $activeTab === 'keputusan' ? 'active' : '' }}"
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
                                        <i class="fa-solid fa-paper-plane text-primary me-1"></i>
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