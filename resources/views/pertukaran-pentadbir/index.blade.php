@extends('layouts.app')

@section('content')
@php
    $statusLabel = [
        'DITERIMA'   => ['Diterima', 'bg-success'],
        'DITOLAK'    => ['Ditolak', 'bg-danger'],
        'DIBATALKAN' => ['Dibatalkan', 'bg-secondary'],
        'MENUNGGU'   => ['Tamat Tempoh', 'bg-warning text-dark'],
    ];
@endphp
<div class="container py-4" style="max-width: 900px;">

    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-user-shield me-1"></i> PERALIHAN AKSES SISTEM
                </span>
                @if($menunggu->isNotEmpty())
                    <span class="badge bg-warning text-dark fw-bold shadow-sm" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-bell me-1"></i> {{ $menunggu->count() }} MENUNGGU PENGESAHAN
                    </span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-white">Serah Tugas &amp; Pelantikan Jawatan Surau</h4>
            <div class="small text-white-50">
                Terima atau tolak pelantikan peranan sistem dalam Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya.
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @forelse($menunggu as $p)
        @php $peranan = $p->labelPerananSistem(); @endphp
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <p class="mb-0">
                        Anda telah dilantik sebagai <strong>{{ $peranan }}</strong> bagi surau berikut{{ $p->dari ? ', menggantikan ' . $p->dari->name : '' }}:
                    </p>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $peranan }}</span>
                </div>
                <table class="table table-sm small mb-3">
                    <tr><td class="text-muted" style="width:35%;">Nama Surau</td><td class="fw-semibold">{{ $p->surau->nama_surau }}</td></tr>
                    <tr><td class="text-muted">Kariah Masjid</td><td>{{ $p->surau->masjid?->nama_masjid ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Peranan Sistem</td><td class="fw-semibold text-primary">{{ $peranan }}</td></tr>
                    <tr><td class="text-muted">Jawatan AJK</td><td>{{ $p->calon_jawatan ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Tanggungjawab Utama</td><td>{{ $p->tanggungjawabSistem() }}</td></tr>
                    <tr><td class="text-muted">Sah Sehingga</td><td>{{ $p->tamat_at?->locale('ms')->translatedFormat('j F Y, g:i A') ?? '-' }}</td></tr>
                </table>
                <p class="small text-muted mb-4">
                    @if($p->dari)
                        Selepas menekan <strong>Setuju Terima</strong>, peranan <strong>{{ $peranan }}</strong> akan diaktifkan untuk anda dan akses penyandang terdahulu (<strong>{{ $p->dari->name }}</strong>) bagi jawatan ini akan dinyahaktif secara automatik.
                    @else
                        Selepas menekan <strong>Setuju Terima</strong>, peranan dan akses <strong>{{ $peranan }}</strong> bagi surau ini akan diaktifkan untuk akaun anda.
                    @endif
                </p>
                <div class="d-flex flex-wrap gap-2 justify-content-end">
                    <form action="{{ route('pertukaran-pentadbir.tolak', $p) }}" method="POST" class="form-sahkan"
                          data-tajuk="Tolak Pelantikan?" data-teks="Anda akan menolak pelantikan sebagai {{ $peranan }} bagi {{ $p->surau->nama_surau }}." data-butang="Ya, Tolak" data-warna="#dc2626">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger fw-semibold px-4">Tolak</button>
                    </form>
                    <form action="{{ route('pertukaran-pentadbir.terima', $p) }}" method="POST" class="form-sahkan"
                          data-tajuk="Setuju Terima Serah Tugas?" data-teks="Anda bersetuju menerima tanggungjawab sebagai {{ $peranan }} bagi {{ $p->surau->nama_surau }}." data-butang="Ya, Setuju Terima" data-warna="#16a34a">
                        @csrf
                        <button type="submit" class="btn btn-success fw-bold px-4"><i class="fa-solid fa-check me-1"></i> Setuju Terima</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 text-center text-muted">
                <i class="fa-solid fa-inbox fa-2x mb-2 opacity-50"></i>
                <div>Tiada permintaan serah tugas yang menunggu tindakan anda.</div>
                @unless($adaPeranan)
                    <form action="{{ route('logout') }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Log Keluar</button>
                    </form>
                @endunless
            </div>
        </div>
    @endforelse

    @if($terdahulu->isNotEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold small">Rekod Terdahulu</div>
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">Surau</th><th>Peranan</th><th>Status</th><th>Tarikh</th></tr></thead>
                    <tbody>
                        @foreach($terdahulu as $p)
                            @php [$label, $kelas] = $statusLabel[$p->status] ?? [$p->status, 'bg-secondary']; @endphp
                            <tr>
                                <td class="ps-3">{{ $p->surau?->nama_surau ?? '-' }}</td>
                                <td>{{ $p->labelPerananSistem() }}</td>
                                <td><span class="badge {{ $kelas }}">{{ $label }}</span></td>
                                <td>{{ ($p->diputuskan_at ?? $p->tamat_at)?->format('d/m/Y g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.form-sahkan').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.disahkan) return;
            e.preventDefault();
            Swal.fire({
                title: form.dataset.tajuk,
                text: form.dataset.teks,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: form.dataset.butang,
                cancelButtonText: 'Batal',
                confirmButtonColor: form.dataset.warna,
            }).then(function (r) {
                if (r.isConfirmed) { form.dataset.disahkan = '1'; form.submit(); }
            });
        });
    });
</script>
@endpush
