@php
    /**
     * Bar Aliran Proses 4 Peringkat + Panduan 3 Langkah (Boleh Buka/Tutup)
     * Digunakan secara seragam pada halaman Penyata Tahunan Pengerusi & Pemeriksa Kira-Kira.
     *
     * Pemboleh ubah diterima:
     * - $perananPanduan: 'pengerusi' | 'pemeriksa'
     * - $penyata: SurauKewanganV2PenyataTahunan
     * - $tahun: int
     * - $pemeriksaNo: int|null (untuk pemeriksa)
     * - $bolehTindakan: bool (sama ada pengguna boleh membuat keputusan sekarang)
     * - $bilBulanVarians: int
     */
    $perananPanduan = $perananPanduan ?? 'pengerusi';
    $bolehTindakan = (bool) ($bolehTindakan ?? false);
    $bilBulanVarians = (int) ($bilBulanVarians ?? 0);
    $pemeriksaNo = $pemeriksaNo ?? null;

    $p1Ok = in_array($penyata->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true);
    $p2Ok = in_array($penyata->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);
    $p1Kuiri = $penyata->status_pemeriksa_1 === 'KUIRI';
    $p2Kuiri = $penyata->status_pemeriksa_2 === 'KUIRI';
    $bilAuditSelesai = ($p1Ok ? 1 : 0) + ($p2Ok ? 1 : 0);

    $step1Selesai = $penyata->status_keseluruhan !== 'DRAF' || $penyata->tarikh_dihantar !== null;
    $step2Selesai = $penyata->status_pengerusi === 'DISAHKAN';
    $step2Kuiri = $penyata->status_pengerusi === 'KUIRI';
    $step3Selesai = $p1Ok && $p2Ok;
    $step3Kuiri = $p1Kuiri || $p2Kuiri;
    $step4Selesai = $penyata->sudahLengkapDiaudit();

    $step2Aktif = !$step2Selesai && !$step2Kuiri && $step1Selesai;
    $step3Aktif = $step2Selesai && !$step3Selesai && !$step3Kuiri;

    $collapseId = 'panduanLangkah_' . $perananPanduan . '_' . $tahun;
    $bukaLalai = $bolehTindakan;

    $langkahSenarai = $perananPanduan === 'pengerusi'
        ? [
            [
                'no' => 1,
                'ikon' => 'fa-scale-balanced',
                'tajuk' => 'Semak Ringkasan & Imbangan Bank',
                'huraian' => 'Pastikan jumlah Pendapatan, Perbelanjaan, dan status Imbangan Bank (Seimbang RM 0.00) di bawah adalah tepat.',
            ],
            [
                'no' => 2,
                'ikon' => 'fa-folder-open',
                'tajuk' => 'Teliti Bukti & Penyata Bank (Tab 2–4)',
                'huraian' => 'Buka Tab 2, 3 & 4 untuk menyemak senarai resit/baucar dan salinan Penyata Bank bulanan jika perlu.',
            ],
            [
                'no' => 3,
                'ikon' => 'fa-file-signature',
                'tajuk' => 'Sahkan atau Kemukakan Kuiri',
                'huraian' => 'Klik Sahkan Penyata jika teratur (dihantar automatik ke Pemeriksa Kira-Kira 1 & 2), atau Kuiri untuk dibetulkan Bendahari.',
            ],
        ]
        : [
            [
                'no' => 1,
                'ikon' => 'fa-magnifying-glass-chart',
                'tajuk' => 'Semak Ringkasan & Pengecualian Audit',
                'huraian' => 'Teliti baki akhir tahun, status Imbangan Bank (Seimbang RM 0.00), serta bilangan transaksi tanpa lampiran resit.',
            ],
            [
                'no' => 2,
                'ikon' => 'fa-file-invoice',
                'tajuk' => 'Semak Resit & Penyata Bank (Tab 2–4)',
                'huraian' => 'Gunakan penapis di Tab 2 & 3 untuk menyemak baucar/resit, serta semak fail Penyata Bank 12 bulan di Tab 4.',
            ],
            [
                'no' => 3,
                'ikon' => 'fa-clipboard-check',
                'tajuk' => 'Perakukan Lulus Audit atau Kuiri',
                'huraian' => 'Klik Perakukan Lulus Audit jika teratur (kedua-dua Pemeriksa 1 & 2 perlu memperakukan sebelum PDF rasmi AGM dibuka), atau Kuiri Audit.',
            ],
        ];
@endphp

{{-- ── BAR ALIRAN PROSES 4 PERINGKAT PENYATA TAHUNAN ── --}}
<div class="card border-0 shadow-sm rounded-3 mb-3 bg-white overflow-hidden">
    <div class="card-body py-2.5 px-3 px-md-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <span class="text-uppercase fw-bold text-secondary" style="font-size: 11px; letter-spacing: 0.05em;">
                <i class="fa-solid fa-route text-primary me-1.5"></i>Aliran Kelulusan Penyata Kewangan Tahunan {{ $tahun }}
            </span>
            <button type="button"
                    class="btn btn-sm btn-link text-decoration-none p-0 fw-semibold small text-primary"
                    data-bs-toggle="collapse"
                    data-bs-target="#{{ $collapseId }}"
                    aria-expanded="{{ $bukaLalai ? 'true' : 'false' }}"
                    aria-controls="{{ $collapseId }}">
                <i class="fa-solid fa-circle-question me-1"></i>Panduan 3 Langkah {{ $perananPanduan === 'pengerusi' ? 'Pengerusi' : 'Pemeriksa Kira-Kira' }}
                <i class="fa-solid fa-chevron-down ms-1" style="font-size: 10px;"></i>
            </button>
        </div>

        <div class="row g-2 align-items-stretch" style="font-size: 12px;">
            {{-- Peringkat 1: Bendahari --}}
            <div class="col-6 col-lg-3">
                <div class="h-100 rounded-3 border px-2.5 py-2 d-flex align-items-center gap-2 {{ $step1Selesai ? 'bg-success bg-opacity-10 border-success-subtle' : 'bg-light' }}">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold {{ $step1Selesai ? 'bg-success text-white' : 'bg-secondary text-white' }}" style="width: 24px; height: 24px; font-size: 11px;">
                        @if($step1Selesai) <i class="fa-solid fa-check"></i> @else 1 @endif
                    </span>
                    <div class="min-w-0">
                        <div class="fw-bold text-dark lh-sm text-truncate">1. Bendahari</div>
                        <div class="text-muted text-truncate" style="font-size: 11px;">
                            {{ $step1Selesai ? 'Disediakan & Dihantar' : 'Draf Bendahari' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Peringkat 2: Pengerusi --}}
            <div class="col-6 col-lg-3">
                @php
                    $clsS2 = $step2Selesai
                        ? 'bg-success bg-opacity-10 border-success-subtle'
                        : ($step2Kuiri
                            ? 'bg-danger bg-opacity-10 border-danger-subtle'
                            : ($step2Aktif || $perananPanduan === 'pengerusi' ? 'bg-primary bg-opacity-10 border-primary' : 'bg-light'));
                    $dotS2 = $step2Selesai ? 'bg-success text-white' : ($step2Kuiri ? 'bg-danger text-white' : ($step2Aktif || $perananPanduan === 'pengerusi' ? 'bg-primary text-white' : 'bg-secondary text-white'));
                @endphp
                <div class="h-100 rounded-3 border px-2.5 py-2 d-flex align-items-center gap-2 {{ $clsS2 }}">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold {{ $dotS2 }}" style="width: 24px; height: 24px; font-size: 11px;">
                        @if($step2Selesai) <i class="fa-solid fa-check"></i> @elseif($step2Kuiri) <i class="fa-solid fa-exclamation"></i> @else 2 @endif
                    </span>
                    <div class="min-w-0">
                        <div class="fw-bold text-dark lh-sm text-truncate">
                            2. Pengerusi
                            @if($perananPanduan === 'pengerusi' && !$step2Selesai)
                                <span class="badge bg-primary text-white ms-1" style="font-size: 9.5px;">Anda</span>
                            @endif
                        </div>
                        <div class="text-truncate {{ $step2Kuiri ? 'text-danger fw-semibold' : ($step2Selesai ? 'text-success' : 'text-muted') }}" style="font-size: 11px;">
                            {{ $step2Selesai ? 'Telah Disahkan' : ($step2Kuiri ? 'Dikembalikan (Kuiri)' : ($perananPanduan === 'pengerusi' ? 'Tindakan Anda Sekarang' : 'Menunggu Pengerusi')) }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Peringkat 3: Pemeriksa Kira-Kira 1 & 2 --}}
            <div class="col-6 col-lg-3">
                @php
                    $clsS3 = $step3Selesai
                        ? 'bg-success bg-opacity-10 border-success-subtle'
                        : ($step3Kuiri
                            ? 'bg-danger bg-opacity-10 border-danger-subtle'
                            : ($step3Aktif ? 'bg-primary bg-opacity-10 border-primary' : 'bg-light'));
                    $dotS3 = $step3Selesai ? 'bg-success text-white' : ($step3Kuiri ? 'bg-danger text-white' : ($step3Aktif ? 'bg-primary text-white' : 'bg-secondary text-white'));
                @endphp
                <div class="h-100 rounded-3 border px-2.5 py-2 d-flex align-items-center gap-2 {{ $clsS3 }}">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold {{ $dotS3 }}" style="width: 24px; height: 24px; font-size: 11px;">
                        @if($step3Selesai) <i class="fa-solid fa-check"></i> @elseif($step3Kuiri) <i class="fa-solid fa-exclamation"></i> @else 3 @endif
                    </span>
                    <div class="min-w-0">
                        <div class="fw-bold text-dark lh-sm text-truncate">
                            3. Pemeriksa 1 &amp; 2
                            @if($perananPanduan === 'pemeriksa' && $bolehTindakan)
                                <span class="badge bg-primary text-white ms-1" style="font-size: 9.5px;">Anda</span>
                            @endif
                        </div>
                        <div class="text-truncate {{ $step3Kuiri ? 'text-danger fw-semibold' : ($step3Selesai ? 'text-success' : 'text-muted') }}" style="font-size: 11px;">
                            @if($step3Selesai)
                                Lengkap Audit (2/2)
                            @elseif($step3Kuiri)
                                Kuiri Audit
                            @elseif($step3Aktif)
                                {{ $perananPanduan === 'pemeriksa' && $bolehTindakan ? "Tindakan Anda ({$bilAuditSelesai}/2)" : "Dalam Audit ({$bilAuditSelesai}/2)" }}
                            @else
                                Menunggu Pengerusi
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Peringkat 4: PDF Rasmi AGM Bil. 2 --}}
            <div class="col-6 col-lg-3">
                <div class="h-100 rounded-3 border px-2.5 py-2 d-flex align-items-center gap-2 {{ $step4Selesai ? 'bg-success bg-opacity-10 border-success-subtle' : 'bg-light' }}">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold {{ $step4Selesai ? 'bg-success text-white' : 'bg-secondary text-white' }}" style="width: 24px; height: 24px; font-size: 11px;">
                        @if($step4Selesai) <i class="fa-solid fa-check"></i> @else 4 @endif
                    </span>
                    <div class="min-w-0">
                        <div class="fw-bold text-dark lh-sm text-truncate">4. PDF Rasmi AGM</div>
                        <div class="text-truncate {{ $step4Selesai ? 'text-success fw-semibold' : 'text-muted' }}" style="font-size: 11px;">
                            {{ $step4Selesai ? 'Sedia untuk AGM Bil. 2' : 'Dibuka Selepas Audit' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── PANDUAN RINGKAS 3 LANGKAH (BOLEH BUKA / TUTUP) ── --}}
    <div class="collapse {{ $bukaLalai ? 'show' : '' }}" id="{{ $collapseId }}">
        <div class="border-top px-3 px-md-4 py-3" style="background-color: #f8fafc;">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
                <div class="fw-bold text-dark" style="font-size: 12.5px;">
                    <i class="fa-solid fa-compass text-primary me-1.5"></i>
                    Panduan Ringkas: Apa Yang Perlu Dilakukan Oleh {{ $perananPanduan === 'pengerusi' ? 'Pengerusi Surau' : 'Pemeriksa Kira-Kira ' . $pemeriksaNo }}?
                </div>
                <span class="text-muted" style="font-size: 11px;">
                    @if($perananPanduan === 'pengerusi')
                        Semakan tahunan sebelum pengauditan Pemeriksa Kira-Kira 1 &amp; 2
                    @else
                        Pengauditan bebas sebelum dibentangkan dalam AGM Bil. 2
                    @endif
                </span>
            </div>

            <div class="row g-2.5">
                @foreach($langkahSenarai as $item)
                    <div class="col-12 col-md-4">
                        <div class="bg-white border rounded-3 p-2.5 h-100 d-flex align-items-start gap-2.5">
                            <span class="rounded-2 bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold" style="width: 30px; height: 30px; font-size: 12.5px;">
                                {{ $item['no'] }}
                            </span>
                            <div>
                                <div class="fw-bold text-dark mb-0.5" style="font-size: 12.5px;">
                                    {{ $item['tajuk'] }}
                                </div>
                                <div class="text-muted" style="font-size: 11.5px; line-height: 1.45;">
                                    {{ $item['huraian'] }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
