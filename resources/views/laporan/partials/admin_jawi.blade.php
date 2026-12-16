{{-- Laporan untuk Pentadbir Sistem & Pentadbir JAWI --}}

@if(empty($bahagian) || $bahagian === 'permohonan')
{{-- Ringkasan Statistik Permohonan --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Jumlah Permohonan</div>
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
                <div class="small text-muted fw-semibold">Ditolak</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $statistikPermohonan['ditolak'] }}</div>
            </div>
        </div>
    </div>
</div>

{{-- 1. LAPORAN PERMOHONAN PENDAFTARAN SURAU --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-file-signature me-2 text-primary"></i>1. Laporan Permohonan Pendaftaran Surau</div>
            <div class="small text-muted">Tapis mengikut status permohonan, kariah masjid atau julat tarikh hantar.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'permohonan'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'permohonan'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
            @if($activeRole === 'admin')
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Audit Trail Sistem
                </a>
            @endif
        </div>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-4 p-3 bg-light rounded-3 border">
            <input type="hidden" name="bahagian" value="{{ $bahagian }}">
            <input type="hidden" name="tahun_agm" value="{{ $tahunAgm }}">
            <input type="hidden" name="status_agm" value="{{ $statusAgm }}">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status Permohonan</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="PENDING" {{ $status === 'PENDING' ? 'selected' : '' }}>Menunggu (PENDING)</option>
                    <option value="DALAM_SEMAKAN" {{ $status === 'DALAM_SEMAKAN' ? 'selected' : '' }}>Dalam Semakan</option>
                    <option value="APPROVED" {{ $status === 'APPROVED' ? 'selected' : '' }}>Diluluskan</option>
                    <option value="REJECTED" {{ $status === 'REJECTED' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Kariah Masjid</label>
                <select name="masjid_id" class="form-select form-select-sm">
                    <option value="">Semua Masjid</option>
                    @foreach($senaraiMasjid as $m)
                        <option value="{{ $m->id }}" {{ (string) $masjidId === (string) $m->id ? 'selected' : '' }}>{{ $m->nama_masjid }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tarikh Dari</label>
                <input type="date" name="tarikh_dari" value="{{ $tarikhDari }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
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
                        <th class="py-2.5">Kariah Masjid</th>
                        <th class="py-2.5">Tarikh Hantar</th>
                        <th class="py-2.5">Status</th>
                        <th class="pe-3 py-2.5 text-end">Tindakan / PDF</th>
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
                            <td>
                                <div class="fw-semibold text-dark">{{ $app->nama_surau }}</div>
                                <div class="text-muted" style="font-size:0.75rem;">Pemohon: {{ $app->pemohon_nama }}</div>
                            </td>
                            <td>{{ $app->masjid?->nama_masjid ?? $app->kariah_masjid ?? '-' }}</td>
                            <td>{{ $app->submitted_at?->format('d/m/Y') ?? $app->created_at?->format('d/m/Y') }}</td>
                            <td><span class="badge border {{ $sc }}">{{ $sl }}</span></td>
                            <td class="pe-3 text-end text-nowrap">
                                @if($app->bolehCetakSuratPendaftaran())
                                    <a href="{{ route('laporan.permohonan.surat-pendaftaran', $app) }}" target="_blank" class="btn btn-sm btn-success fw-semibold me-1">
                                        <i class="fa-solid fa-file-circle-check me-1"></i> Surat Pengesahan
                                    </a>
                                @endif
                                <a href="{{ route('laporan.permohonan.pdf', $app) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Borang PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Tiada rekod permohonan mengikut kriteria tapisan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@if(empty($bahagian) || $bahagian === 'agm')
{{-- 2. LAPORAN MESYUARAT AGM & SURAT PENTAULIAHAN AJK --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-people-roof me-2 text-primary"></i>2. Laporan Mesyuarat AGM &amp; Surat Pentauliahan AJK</div>
            <div class="small text-muted">Muat turun minit, laporan kewangan diaudit dan Surat Pentauliahan AJK bagi mesyuarat yang telah disahkan JAWI.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary border">{{ $senaraiSurau->count() }} Surau Berdaftar</span>
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'agm'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'agm'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
        </div>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-4 p-3 bg-light rounded-3 border">
            <input type="hidden" name="bahagian" value="{{ $bahagian }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="masjid_id" value="{{ $masjidId }}">
            <input type="hidden" name="tarikh_dari" value="{{ $tarikhDari }}">
            <input type="hidden" name="tarikh_hingga" value="{{ $tarikhHingga }}">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Tahun Mesyuarat</label>
                <select name="tahun_agm" class="form-select form-select-sm">
                    <option value="">Semua Tahun</option>
                    @foreach($senaraiTahunAgm as $thn)
                        <option value="{{ $thn }}" {{ (string) $tahunAgm === (string) $thn ? 'selected' : '' }}>{{ $thn }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Status Pengesahan JAWI</label>
                <select name="status_agm" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="DISAHKAN" {{ $statusAgm === 'DISAHKAN' ? 'selected' : '' }}>Disahkan JAWI</option>
                    <option value="MENUNGGU" {{ $statusAgm === 'MENUNGGU' ? 'selected' : '' }}>Menunggu JAWI</option>
                    <option value="PERLU_PEMBETULAN" {{ $statusAgm === 'PERLU_PEMBETULAN' ? 'selected' : '' }}>Perlu Pembetulan</option>
                    <option value="BELUM" {{ $statusAgm === 'BELUM' ? 'selected' : '' }}>Belum Dihantar</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold w-100"><i class="fa-solid fa-filter me-1"></i> Tapis AGM</button>
                <a href="{{ route('laporan.index', $bahagian ? ['bahagian' => $bahagian] : []) }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="ps-3 py-2.5">Surau</th>
                        <th class="py-2.5">Sesi / Mesyuarat</th>
                        <th class="py-2.5">Kehadiran</th>
                        <th class="py-2.5">Status JAWI</th>
                        <th class="pe-3 py-2.5 text-end">Dokumen &amp; Surat Tauliah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($senaraiAgm as $m)
                        @php [$lbl, $cls] = $m->labelStatusPengesahan(); @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold text-dark">{{ $m->sesi?->surau?->nama_surau ?? '-' }}</div>
                                <div class="text-muted" style="font-size:0.75rem;">{{ $m->sesi?->surau?->masjid?->nama_masjid ?? '-' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">Bil. {{ $m->bilangan }} ({{ $m->tahun }})</div>
                                <div class="text-muted" style="font-size:0.75rem;">Sesi {{ $m->sesi?->label ?? '-' }}</div>
                            </td>
                            <td>{{ $m->kehadiran_count }} orang</td>
                            <td><span class="badge {{ $cls }}">{{ $lbl }}</span></td>
                            <td class="pe-3 text-end text-nowrap">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    @if($m->minit_path)
                                        <a href="{{ Storage::url($m->minit_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-file-pdf text-danger me-1"></i> Minit</a>
                                    @endif
                                    @if($m->laporan_kewangan_path)
                                        <a href="{{ Storage::url($m->laporan_kewangan_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-file-invoice-dollar text-success me-1"></i> Kewangan</a>
                                    @endif
                                    @if($m->bolehCetakPentauliahan())
                                        <a href="{{ route('laporan.agm.surat', $m) }}" target="_blank" class="btn btn-sm btn-success fw-semibold">
                                            <i class="fa-solid fa-award me-1"></i> Surat Tauliah
                                        </a>
                                    @elseif($m->bilangan === 1)
                                        <span class="badge bg-light text-muted border py-1.5 px-2"><i class="fa-solid fa-lock me-1"></i> Tauliah Terkunci</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Tiada rekod mesyuarat AGM mengikut kriteria tapisan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
