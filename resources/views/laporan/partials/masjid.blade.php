{{-- Laporan untuk Pentadbir Masjid (Skop Kariah Masjid Sendiri) --}}

@if(empty($bahagian) || $bahagian === 'permohonan')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Permohonan Kariah</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ $statistikPermohonan['jumlah'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Diluluskan</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $statistikPermohonan['dilulus'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Menunggu / Semakan</div>
                <div class="fs-4 fw-bold text-warning-emphasis mt-1">{{ $statistikPermohonan['menunggu'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Surau Aktif Kariah</div>
                <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ $senaraiSurau->count() }}</div>
            </div>
        </div>
    </div>
</div>

{{-- 1. LAPORAN PERMOHONAN KARIAH --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-mosque me-2 text-primary"></i>1. Laporan Permohonan Surau dalam Kariah</div>
            <div class="small text-muted">Rekod permohonan pendaftaran surau di bawah seliaan masjid anda.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'permohonan'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'permohonan'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
        </div>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-4 p-3 bg-light rounded-3 border">
            <input type="hidden" name="bahagian" value="{{ $bahagian }}">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Status Permohonan</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="PENDING" {{ $status === 'PENDING' ? 'selected' : '' }}>Menunggu</option>
                    <option value="DALAM_SEMAKAN" {{ $status === 'DALAM_SEMAKAN' ? 'selected' : '' }}>Dalam Semakan</option>
                    <option value="APPROVED" {{ $status === 'APPROVED' ? 'selected' : '' }}>Diluluskan</option>
                    <option value="REJECTED" {{ $status === 'REJECTED' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Tarikh Dari</label>
                <input type="date" name="tarikh_dari" value="{{ $tarikhDari }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Tarikh Hingga</label>
                <input type="date" name="tarikh_hingga" value="{{ $tarikhHingga }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold w-100"><i class="fa-solid fa-filter me-1"></i> Tapis</button>
                <a href="{{ route('laporan.index', $bahagian ? ['bahagian' => $bahagian] : []) }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="ps-3 py-2.5">No. Rujukan</th>
                        <th class="py-2.5">Nama Surau</th>
                        <th class="py-2.5">Masjid Kariah</th>
                        <th class="py-2.5">Tarikh Hantar</th>
                        <th class="py-2.5">Status</th>
                        <th class="pe-3 py-2.5 text-end">Borang PDF</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($senaraiPermohonan as $app)
                        @php
                            [$sl, $sc] = match (true) {
                                $app->status === 'APPROVED' => ['Diluluskan', 'bg-success-subtle text-success border-success-subtle'],
                                $app->status === 'REJECTED' && $app->correctionReturnStage() !== null => ['Dipulangkan', 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
                                $app->status === 'REJECTED' => ['Ditolak', 'bg-danger-subtle text-danger border-danger-subtle'],
                                $app->status === 'DALAM_SEMAKAN' => ['Dalam Semakan', 'bg-info-subtle text-info-emphasis border-info-subtle'],
                                default => ['Menunggu', 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 fw-mono fw-semibold">{{ $app->reference_no }}</td>
                            <td class="fw-semibold text-dark">{{ $app->nama_surau }}</td>
                            <td>{{ $app->masjid?->nama_masjid ?? '-' }}</td>
                            <td>{{ $app->submitted_at?->format('d/m/Y') ?? $app->created_at?->format('d/m/Y') }}</td>
                            <td><span class="badge border {{ $sc }}">{{ $sl }}</span></td>
                            <td class="pe-3 text-end text-nowrap">
                                <a href="{{ route('admin.masjid.pengesahan.show', $app->id) }}" class="btn btn-sm btn-outline-primary me-1">Semak</a>
                                @if($app->bolehCetakSuratPendaftaran())
                                    <a href="{{ route('laporan.permohonan.surat-pendaftaran', $app) }}" target="_blank" class="btn btn-sm btn-success fw-semibold me-1">
                                        <i class="fa-solid fa-file-circle-check me-1"></i> Surat Sah
                                    </a>
                                @endif
                                <a href="{{ route('laporan.permohonan.pdf', $app) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                                    <i class="fa-solid fa-file-pdf me-1"></i> PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Tiada permohonan ditemui bagi kariah masjid anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@if(empty($bahagian) || $bahagian === 'surau')
{{-- 2. SENARAI SURAU BERDAFTAR DALAM KARIAH --}}
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div class="fw-bold"><i class="fa-solid fa-list-check me-2 text-primary"></i>2. Senarai Surau Berdaftar di Bawah Kariah</div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'surau'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'surau'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-secondary">
                <tr>
                    <th class="ps-3 py-2.5">Nama Surau</th>
                    <th class="py-2.5">No. Rujukan JAWI</th>
                    <th class="py-2.5">Pentadbir Semasa</th>
                    <th class="pe-3 py-2.5">Status Profil</th>
                </tr>
            </thead>
            <tbody>
                @forelse($senaraiSurau as $s)
                    <tr>
                        <td class="ps-3 fw-semibold text-dark">{{ $s->nama_surau }}</td>
                        <td class="fw-mono">{{ $s->no_rujukan_jawi ?? '-' }}</td>
                        <td>{{ $s->user?->name ?? '-' }}</td>
                        <td class="pe-3">
                            <span class="badge {{ $s->status_maklumat === 'DIKEMASKINI_SEPENUHNYA' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">
                                {{ $s->status_maklumat === 'DIKEMASKINI_SEPENUHNYA' ? 'Lengkap' : 'Belum Lengkap' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada surau berdaftar dalam kariah anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
