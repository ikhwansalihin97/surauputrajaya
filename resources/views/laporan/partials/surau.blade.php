{{-- Laporan untuk Pentadbir Surau / Setiausaha (AGM, Tauliah AJK & Ringkasan Kewangan Surau) --}}

{{-- Penapis Sesi AGM --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="bahagian" value="{{ $bahagian }}">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Tapis Sesi AGM</label>
                <select name="sesi_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @forelse($senaraiSesi as $s)
                        <option value="{{ $s->id }}" {{ $sesiDipilih?->id === $s->id ? 'selected' : '' }}>Sesi {{ $s->label }}</option>
                    @empty
                        <option value="">Tiada Sesi AGM</option>
                    @endforelse
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Tapis Tahun Kewangan</label>
                <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($senaraiTahun as $thn)
                        <option value="{{ $thn }}" {{ (int) $tahun === (int) $thn ? 'selected' : '' }}>Tahun {{ $thn }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <a href="{{ route('laporan.index', $bahagian ? ['bahagian' => $bahagian] : []) }}" class="btn btn-sm btn-outline-secondary w-100"><i class="fa-solid fa-rotate-left me-1"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

@if(empty($bahagian) || $bahagian === 'agm')
{{-- 1. LAPORAN MESYUARAT AGM & SURAT PENTAULIAHAN --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-people-roof me-2 text-primary"></i>1. Laporan Mesyuarat Agung Tahunan (AGM) &amp; Surat Tauliah</div>
            <div class="small text-muted">Muat turun Minit Mesyuarat, Laporan Kewangan Diaudit, dan Surat Pentauliahan AJK (terkunci sehingga disahkan JAWI).</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'agm'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'agm'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-secondary">
                <tr>
                    <th class="ps-3 py-2.5">Sesi &amp; Bilangan</th>
                    <th class="py-2.5">Tarikh Mesyuarat</th>
                    <th class="py-2.5">Kehadiran</th>
                    <th class="py-2.5">Status JAWI</th>
                    <th class="pe-3 py-2.5 text-end">Dokumen &amp; Cetakan PDF</th>
                </tr>
            </thead>
            <tbody>
                @forelse($senaraiAgm as $m)
                    @php [$lbl, $cls] = $m->labelStatusPengesahan(); @endphp
                    <tr>
                        <td class="ps-3">
                            <div class="fw-bold text-dark">Bil. {{ $m->bilangan }} ({{ $m->tahun }})</div>
                            <div class="text-muted" style="font-size:0.75rem;">Sesi {{ $m->sesi?->label ?? '-' }}</div>
                        </td>
                        <td>{{ $m->tarikh?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $m->kehadiran_count }} orang</td>
                        <td><span class="badge {{ $cls }}">{{ $lbl }}</span></td>
                        <td class="pe-3 text-end text-nowrap">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                @if($m->minit_path)
                                    <a href="{{ Storage::url($m->minit_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="fa-solid fa-file-pdf text-danger me-1"></i> Minit
                                    </a>
                                @endif
                                @if($m->laporan_kewangan_path)
                                    <a href="{{ Storage::url($m->laporan_kewangan_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="fa-solid fa-file-invoice-dollar text-success me-1"></i> Laporan Kewangan
                                    </a>
                                @endif
                                @if($m->bolehCetakPentauliahan())
                                    <a href="{{ route('laporan.agm.surat', $m) }}" target="_blank" class="btn btn-sm btn-success fw-semibold">
                                        <i class="fa-solid fa-award me-1"></i> Surat Pentauliahan
                                    </a>
                                @elseif($m->bilangan === 1)
                                    <span class="badge bg-light text-muted border py-1.5 px-2"><i class="fa-solid fa-lock me-1"></i> Tauliah Terkunci</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada rekod mesyuarat AGM bagi sesi ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@if(empty($bahagian) || $bahagian === 'ajk')
{{-- 2. LAPORAN SENARAI AJK RASMI SESI DIPILIH --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-users me-2 text-primary"></i>2. Senarai Jawatankuasa (AJK) {{ $sesiDipilih ? 'Sesi ' . $sesiDipilih->label : '' }}</div>
            <div class="small text-muted">Ahli Jawatankuasa yang dilantik dan direkodkan bagi sesi dipilih.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary border">{{ $ajkSesi->count() }} Orang</span>
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'ajk'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'ajk'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-secondary">
                <tr>
                    <th class="ps-3 py-2">Nama</th>
                    <th class="py-2">Jawatan</th>
                    <th class="py-2">No. Telefon</th>
                    <th class="pe-3 py-2">E-mel</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ajkSesi as $a)
                    <tr>
                        <td class="ps-3 fw-semibold text-dark">{{ $a->nama }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $a->jawatan }}</span></td>
                        <td>{{ $a->no_tel ?: '-' }}</td>
                        <td class="pe-3">{{ $a->email ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Tiada rekod AJK bagi sesi ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@if(empty($bahagian) || $bahagian === 'kewangan')
{{-- 3. RINGKASAN & LAPORAN KEWANGAN V2 SURAU --}}
@include('laporan.partials.kewangan')
@endif
