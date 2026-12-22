@extends('layouts.app')

@section('content')

<div class="container py-4">

    @include('surau._pemilih')

    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-people-roof me-1"></i> MESYUARAT AGUNG TAHUNAN (AGM)
                </span>
                <span class="badge bg-white text-primary fw-bold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-calendar-days me-1"></i> {{ $sesiList->count() }} SESI DIREKOD
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                No. Rujukan JAWI: <strong class="text-white font-monospace">{{ $surau->no_rujukan_jawi ?? '-' }}</strong>
                &nbsp;&bull;&nbsp; {{ $surau->kategori_surau }}
                &nbsp;&bull;&nbsp; Kariah: <strong class="text-white">{{ $surau->masjid?->nama_masjid ?? '-' }}</strong>
            </div>
            <div class="text-white-50 mt-1" style="font-size: 0.78rem;">
                Setiap sesi meliputi tempoh pelantikan dua tahun: Bil. 1 (tahun pelantikan AJK) dan Bil. 2 (tahun kedua).
            </div>
        </div>
    </div>

    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Papan Pemuka
            </a>
            <span class="vr mx-1 d-none d-sm-inline-block text-secondary opacity-25"></span>
            <nav aria-label="breadcrumb" class="d-none d-sm-block">
                <ol class="breadcrumb mb-0" style="font-size: 0.78rem;">
                    <li class="breadcrumb-item text-muted">Pengurusan Surau</li>
                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Mesyuarat AGM</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.agm.create') }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Rekod Mesyuarat AGM
            </a>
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
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-warning border-0 shadow-sm mb-4">
            <i class="fa-solid fa-circle-info me-2"></i> {{ session('info') }}
        </div>
    @endif

    @forelse($sesiList as $sesi)
        @php $semasa = $loop->first; @endphp
        <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left:4px solid {{ $semasa ? '#1e40af' : '#94a3b8' }} !important;">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
                <div class="fw-bold">
                    <i class="fa-solid fa-calendar-check me-2 text-primary"></i>Sesi {{ $sesi->label }}
                    @if($semasa)
                        <span class="badge bg-primary ms-1">SESI SEMASA</span>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $sesi->committees_count ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ $sesi->committees_count ? $sesi->committees_count . ' AJK' : 'AJK BELUM DIISI' }}
                    </span>
                    @php
                        $bil1 = $sesi->mesyuarat->firstWhere('bilangan', 1);
                        $sesiDikunciJawi = $sesi->mesyuarat->contains(fn ($mesy) => $mesy->dikunciPengesahan());
                    @endphp
                    @if($semasa)
                        @if($bil1 && $bil1->isBawaKeHadapan())
                            <a href="{{ route('surau.jawatankuasa.edit') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                                <i class="fa-solid fa-users me-1"></i>
                                {{ $bil1->status_pengesahan === 'PERLU_PEMBETULAN' ? 'Betulkan AJK Sedia Ada' : 'Lihat AJK Semasa' }}
                            </a>
                        @elseif($bil1 && $bil1->kehadiran_count > 0)
                            <a href="{{ route('surau.agm.keputusan.index', $bil1) }}#ajk" class="btn btn-sm btn-outline-primary fw-semibold">
                                <i class="fa-solid fa-users me-1"></i> {{ $sesi->committees_count ? 'Senarai AJK (AGM Bil. 1)' : 'Lantik AJK (AGM Bil. 1)' }}
                            </a>
                        @endif
                    @else
                        <a href="{{ route('surau.jawatankuasa.edit', ['sesi' => $sesi->id]) }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                            <i class="fa-solid fa-users me-1"></i> Lihat AJK
                        </a>
                    @endif
                    @unless($sesiDikunciJawi)
                        <form action="{{ route('surau.agm.sesi.destroy', $sesi) }}" method="POST" class="form-padam-sesi d-inline" data-label="Sesi {{ $sesi->label }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold" title="Padam Sesi &amp; Bersihkan Draf Kewangan">
                                <i class="fa-solid fa-trash-can me-1"></i> Padam Sesi
                            </button>
                        </form>
                    @endunless
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                @if($semasa && $bil1 && $bil1->isBawaKeHadapan() && $bil1->status_pengesahan === 'DISAHKAN' && (int) $sesi->tahun_tamat <= now()->year)
                    <div class="alert alert-warning border-0 shadow-sm small mb-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2" style="border-left:4px solid #d97706 !important;">
                        <div>
                            <i class="fa-solid fa-triangle-exclamation me-1 text-warning-emphasis"></i>
                            <strong>Penggal {{ $sesi->label }} Tamat Tahun Ini ({{ now()->year }}):</strong>
                            Rekod AJK sedia ada telah disahkan. Sila laksanakan <strong>Mesyuarat AGM Bil. 1</strong> bagi pelantikan AJK penggal baharu (<strong>{{ now()->year }}/{{ now()->year + 2 }}</strong>).
                        </div>
                        <a href="{{ route('surau.agm.create') }}" class="btn btn-sm btn-warning fw-bold text-nowrap">
                            <i class="fa-solid fa-calendar-plus me-1"></i> Rekod AGM Bil. 1 Baharu
                        </a>
                    </div>
                @endif
                <div class="row g-3">
                    @foreach([1, 2] as $bil)
                        @php
                            $m = $sesi->mesyuarat->firstWhere('bilangan', $bil);
                            $bil2TamatLama = $bil === 2 && !$m && $bil1 && $bil1->isBawaKeHadapan() && $bil1->agm_bil2_selesai_sebelum_sistem;
                        @endphp
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 h-100 {{ ($m || $bil2TamatLama) ? '' : 'bg-light-subtle' }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    @if($m && $m->isBawaKeHadapan())
                                        <span class="badge bg-info text-dark">
                                            <i class="fa-solid fa-users-gear me-1"></i>AJK Sedia Ada (Bawa Ke Hadapan)
                                        </span>
                                    @elseif($bil2TamatLama)
                                        <span class="badge bg-secondary">
                                            Bil. 2 ({{ $sesi->tahunBagi(2) }}) &bull; Sebelum Sistem
                                        </span>
                                    @else
                                        <span class="badge {{ $m ? 'bg-success' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                            Bil. {{ $bil }} ({{ $sesi->tahunBagi($bil) }})
                                        </span>
                                    @endif
                                    @if($m && $m->dikunciPengesahan())
                                        @php [$lbl, $cls, $ikon] = $m->labelStatusPengesahan(); @endphp
                                        <div class="d-flex align-items-center gap-1.5">
                                            <a href="{{ route('surau.agm.pengesahan.index', $m) }}" class="badge {{ $cls }} text-decoration-none" title="Lihat status pengesahan JAWI">
                                                <i class="fa-solid {{ $ikon }} me-1"></i>{{ $lbl }}
                                            </a>
                                        </div>
                                    @elseif($m && $m->isBawaKeHadapan())
                                        @php [$lbl, $cls, $ikon] = $m->labelStatusPengesahan(); @endphp
                                        <span class="badge {{ $cls }}"><i class="fa-solid {{ $ikon }} me-1"></i>{{ $lbl }}</span>
                                    @elseif($m)
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('surau.agm.edit', $m) }}" class="btn btn-sm btn-outline-primary" title="Kemaskini">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <form action="{{ route('surau.agm.destroy', $m) }}" method="POST" class="form-padam-agm d-inline" data-label="Bil. {{ $bil }} ({{ $m->tahun }}) sesi {{ $sesi->label }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Padam"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                                @if($m && $m->isBawaKeHadapan())
                                    <div class="small">
                                        <div class="text-muted mb-2">
                                            Rekod penggal &amp; AJK sedia ada yang didaftarkan melalui menu <strong>Jawatankuasa Surau</strong> berpandukan Surat Pentauliahan rasmi JAWI.
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            @if($m->adaSuratPentauliahanLama())
                                                <a href="{{ route('surau.agm.surat-pentauliahan-lama', $m) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold mb-1">
                                                    <i class="fa-solid fa-file-pdf me-1"></i> Surat Pentauliahan Sedia Ada
                                                </a>
                                            @endif
                                            @if($m->status_pengesahan)
                                                <a href="{{ route('surau.agm.pengesahan.index', $m) }}" class="btn btn-sm btn-outline-success fw-semibold mb-1">
                                                    <i class="fa-solid fa-stamp me-1"></i> Pengesahan JAWI
                                                    @if($m->status_pengesahan === 'PERLU_PEMBETULAN')<i class="fa-solid fa-circle-exclamation text-danger ms-1"></i>@endif
                                                </a>
                                            @endif
                                            @if($m->status_pengesahan === 'PERLU_PEMBETULAN')
                                                <a href="{{ route('surau.jawatankuasa.edit') }}" class="btn btn-sm btn-danger fw-semibold mb-1">
                                                    <i class="fa-solid fa-pen-to-square me-1"></i> Betulkan Rekod
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @elseif($bil2TamatLama)
                                    <div class="small text-muted">
                                        <i class="fa-solid fa-circle-check text-success me-1"></i>
                                        AGM Bil. 2 bagi penggal <strong>{{ $sesi->label }}</strong> telah selesai / tamat sebelum surau menggunakan sistem ini. Mesyuarat seterusnya ialah <strong>AGM Bil. 1</strong> bagi penggal baharu.
                                    </div>
                                @elseif($m)
                                    <div class="small">
                                        <div class="mb-1"><i class="fa-regular fa-calendar me-2 text-muted"></i>{{ $m->tarikh->locale('ms')->translatedFormat('d F Y') }}</div>
                                        <div class="mb-1"><i class="fa-regular fa-clock me-2 text-muted"></i>{{ \Carbon\Carbon::parse($m->masa)->format('g:i A') }}</div>
                                        <div class="mb-2"><i class="fa-solid fa-location-dot me-2 text-muted"></i>{{ $m->lokasi }}</div>
                                        <a href="{{ route('surau.agm.jemputan.index', $m) }}" class="btn btn-sm btn-outline-success fw-semibold me-1 mb-1">
                                            <i class="fa-solid fa-envelope-open-text me-1"></i> Jemputan
                                            <span class="badge bg-success ms-1">{{ $m->jemputan_dihantar_count }}/{{ $m->jemputan_count }}</span>
                                        </a>
                                        <a href="{{ route('surau.agm.kehadiran.index', $m) }}" class="btn btn-sm btn-outline-primary fw-semibold me-1 mb-1">
                                            <i class="fa-solid fa-clipboard-user me-1"></i> Kehadiran
                                            <span class="badge bg-primary ms-1">{{ $m->kehadiran_count }}</span>
                                        </a>
                                        @if($m->kehadiran_count)
                                            <a href="{{ route('surau.agm.keputusan.index', $m) }}" class="btn btn-sm btn-outline-dark fw-semibold mb-1">
                                                <i class="fa-solid fa-gavel me-1"></i> Keputusan
                                                @if($m->minit_path)<i class="fa-solid fa-circle-check text-success ms-1" title="Minit dimuat naik"></i>@endif
                                            </a>
                                        @endif
                                        @if($m->status_pengesahan)
                                            <a href="{{ route('surau.agm.pengesahan.index', $m) }}" class="btn btn-sm btn-outline-success fw-semibold mb-1">
                                                <i class="fa-solid fa-stamp me-1"></i> Pengesahan
                                                @if($m->status_pengesahan === 'PERLU_PEMBETULAN')<i class="fa-solid fa-circle-exclamation text-danger ms-1" title="Perlu pembetulan"></i>@endif
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <div class="small text-muted mb-2">Belum direkodkan.</div>
                                    <a href="{{ route('surau.agm.create', ['sesi' => $sesi->tahun_mula, 'bilangan' => $bil]) }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                                        <i class="fa-solid fa-plus me-1"></i> Rekod Bil. {{ $bil }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-3 text-center p-5" style="border-top:4px solid #d97706 !important;">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mx-auto mb-3" style="width:64px;height:64px;background-color:#fffbeb;border:1px solid #fef3c7;">
                <i class="fa-solid fa-calendar-plus fa-xl" style="color:#d97706;"></i>
            </div>
            <h5 class="fw-bold mb-2">Tiada Rekod Mesyuarat Agung Tahunan</h5>
            @if($surau->isSediaAda())
                <p class="text-muted small mb-4 mx-auto" style="max-width:540px;">
                    Sebagai <strong>Surau Sedia Ada</strong>, jika surau anda telah mempunyai barisan AJK yang ditauliahkan oleh JAWI bagi penggal semasa, sila daftarkan AJK sedia ada terlebih dahulu di menu <strong>Jawatankuasa Surau</strong>. Jika anda ingin mengadakan AGM pelantikan baharu terus, klik <strong>Rekod Mesyuarat AGM</strong>.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('surau.jawatankuasa.edit') }}" class="btn btn-primary fw-bold px-4">
                        <i class="fa-solid fa-users-gear me-1"></i> Daftar AJK Penggal Semasa (Sedia Ada)
                    </a>
                    <a href="{{ route('surau.agm.create') }}" class="btn btn-outline-secondary fw-semibold px-4">
                        <i class="fa-solid fa-plus me-1"></i> Rekod Mesyuarat AGM Baharu
                    </a>
                </div>
            @else
                <p class="text-muted small mb-4 mx-auto" style="max-width:480px;">
                    Sila rekodkan Mesyuarat Agung Tahunan surau terlebih dahulu. Senarai Ahli Jawatankuasa (AJK)
                    hanya boleh diisi selepas sesi AGM direkodkan.
                </p>
                <div>
                    <a href="{{ route('surau.agm.create') }}" class="btn btn-primary fw-bold px-4">
                        <i class="fa-solid fa-plus me-1"></i> Rekod Mesyuarat AGM
                    </a>
                </div>
            @endif
        </div>
    @endforelse
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Padam Mesyuarat
    document.querySelectorAll('.form-padam-agm').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const label = form.dataset.label;
            const teruskan = () => form.submit();
            if (typeof Swal === 'undefined') {
                if (confirm(`Padam rekod Mesyuarat ${label}? Draf kewangan kosong yang berkaitan turut akan dibersihkan.`)) teruskan();
                return;
            }
            Swal.fire({
                icon: 'warning',
                title: 'Padam Rekod Mesyuarat?',
                html: `Rekod Mesyuarat <strong>${label}</strong> akan dipadam.<br><small class="text-muted mt-2 d-block"><i class="fa-solid fa-circle-info me-1 text-primary"></i>Jika tiada transaksi kewangan aktif, draf rekod modul kewangan yang berkaitan turut akan dibersihkan secara automatik.</small>`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Padam',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
            }).then(r => { if (r.isConfirmed) teruskan(); });
        });
    });

    // Padam Sesi Keseluruhan
    document.querySelectorAll('.form-padam-sesi').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const label = form.dataset.label;
            const teruskan = () => form.submit();
            if (typeof Swal === 'undefined') {
                if (confirm(`Padam ${label} beserta semua rekod mesyuarat, senarai AJK dan draf kewangan kosong?`)) teruskan();
                return;
            }
            Swal.fire({
                icon: 'warning',
                title: `Padam ${label}?`,
                html: `Semua rekod mesyuarat di bawah <strong>${label}</strong> dan senarai AJK sesi ini akan dipadam.<br><small class="text-danger mt-2 d-block fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Draf modul kewangan bagi tahun sesi ini turut akan dibersihkan daripada senarai tahun kewangan.</small>`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Padam Sesi',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
            }).then(r => { if (r.isConfirmed) teruskan(); });
        });
    });
});
</script>

@endsection
