{{-- Laporan Kewangan V2 untuk Bendahari, Pengerusi, Pemeriksa & Setiausaha --}}

@if($activeRole !== 'surau')
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="bahagian" value="{{ $bahagian }}">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold mb-1">Tahun Kewangan</label>
                    <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach($senaraiTahun as $thn)
                            <option value="{{ $thn }}" {{ (int) $tahun === (int) $thn ? 'selected' : '' }}>Tahun {{ $thn }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold mb-1">Status Penutupan Bulanan</label>
                    <select name="status_bulan" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="DISAHKAN" {{ $statusBulanTapis === 'DISAHKAN' ? 'selected' : '' }}>Disahkan Pengerusi</option>
                        <option value="MENUNGGU" {{ $statusBulanTapis === 'MENUNGGU' ? 'selected' : '' }}>Menunggu Pengesahan</option>
                        <option value="KUIRI" {{ $statusBulanTapis === 'KUIRI' ? 'selected' : '' }}>Kuiri</option>
                        <option value="DRAF" {{ $statusBulanTapis === 'DRAF' ? 'selected' : '' }}>Draf / Belum Ditutup</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('laporan.index', $bahagian ? ['bahagian' => $bahagian] : []) }}" class="btn btn-sm btn-outline-secondary w-100"><i class="fa-solid fa-rotate-left me-1"></i> Reset</a>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Ringkasan Kedudukan Kewangan Tahunan --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Pendapatan ({{ $tahun }})</div>
                <div class="fs-5 fw-bold text-success mt-1">RM {{ number_format($totalPendapatan, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Perbelanjaan ({{ $tahun }})</div>
                <div class="fs-5 fw-bold text-danger mt-1">RM {{ number_format($totalPerbelanjaan, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Baki Tunai di Tangan</div>
                <div class="fs-5 fw-bold text-primary mt-1">RM {{ number_format($bakiAkhirTunai, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Baki Akaun Bank</div>
                <div class="fs-5 fw-bold text-info-emphasis mt-1">RM {{ number_format($bakiAkhirBank, 2) }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Kad Penyata Kewangan Tahunan --}}
@if(empty($bahagian) || in_array($bahagian, ['tahunan', 'kewangan'], true))
@php $bolehCetakTahunan = $penyataTahunan && $penyataTahunan->sudahLengkapDiaudit(); @endphp
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-file-invoice-dollar me-2 text-success"></i>Laporan Penyata Kewangan Tahunan {{ $tahun }}</div>
            <div class="small text-muted">Penyata rasmi PDF hanya boleh dicetak selepas disahkan Pengerusi dan diperakukan oleh Pemeriksa Kira-Kira 1 &amp; 2 (2/2).</div>
        </div>
        @if($bolehCetakTahunan)
            <a href="{{ route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahun]) }}" target="_blank" class="btn btn-sm btn-success fw-bold px-3">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak Penyata Tahunan PDF
            </a>
        @else
            <span class="badge bg-secondary-subtle text-secondary border py-2 px-3">
                <i class="fa-solid fa-lock me-1"></i> Cetakan Terkunci (Belum Lengkap Audit 2/2)
            </span>
        @endif
    </div>
    <div class="card-body p-4 small">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 border">
                    <div class="text-muted mb-1">Pengesahan Pengerusi</div>
                    <div class="fw-bold">{{ $penyataTahunan?->status_pengerusi ?? 'BELUM DIHANTAR' }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 border">
                    <div class="text-muted mb-1">Perakuan Pemeriksa 1</div>
                    <div class="fw-bold">{{ $penyataTahunan?->status_pemeriksa_1 ?? 'MENUNGGU' }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 border">
                    <div class="text-muted mb-1">Perakuan Pemeriksa 2</div>
                    <div class="fw-bold">{{ $penyataTahunan?->status_pemeriksa_2 ?? 'MENUNGGU' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if(empty($bahagian) || in_array($bahagian, ['bulanan', 'kewangan'], true))
{{-- Senarai Laporan Aliran Tunai Bulanan --}}
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom:2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-calendar-check me-2 text-primary"></i>Laporan Aliran Tunai Bulanan ({{ $tahun }})</div>
            <div class="small text-muted">Laporan Aliran Bulanan PDF hanya boleh dicetak bagi bulan yang telah disahkan oleh Pengerusi Surau.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'bulanan'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'bulanan'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-secondary">
                <tr>
                    <th class="ps-3 py-2.5">Bulan</th>
                    <th class="py-2.5 text-end">Pendapatan (RM)</th>
                    <th class="py-2.5 text-end">Perbelanjaan (RM)</th>
                    <th class="py-2.5 text-center">Status</th>
                    <th class="pe-3 py-2.5 text-end">Dokumen / PDF</th>
                </tr>
            </thead>
            <tbody>
                @forelse($senaraiBulan as $b)
                    @php
                        [$bl, $bc] = match ($b['status']) {
                            'DISAHKAN' => ['Disahkan', 'bg-success-subtle text-success border-success-subtle'],
                            'MENUNGGU' => ['Menunggu Pengerusi', 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
                            'KUIRI'    => ['Kuiri', 'bg-danger-subtle text-danger border-danger-subtle'],
                            default    => ['Draf', 'bg-secondary-subtle text-secondary border-secondary-subtle'],
                        };
                    @endphp
                    <tr>
                        <td class="ps-3 fw-semibold text-dark">{{ $b['nama'] }}</td>
                        <td class="text-end">{{ number_format($b['pendapatan'], 2) }}</td>
                        <td class="text-end">{{ number_format($b['perbelanjaan'], 2) }}</td>
                        <td class="text-center"><span class="badge border {{ $bc }}">{{ $bl }}</span></td>
                        <td class="pe-3 text-end text-nowrap">
                            @if(!empty($b['penyata_bank']))
                                <a href="{{ Storage::url($b['penyata_bank']) }}" target="_blank" class="btn btn-sm btn-outline-secondary me-1">
                                    <i class="fa-solid fa-building-columns me-1"></i> Penyata Bank
                                </a>
                            @endif
                            @if($b['status'] === 'DISAHKAN')
                                <a href="{{ route('surau.kewangan_v2.aliran.pdf', ['bulan' => $b['kod']]) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Aliran PDF
                                </a>
                            @else
                                <span class="badge bg-light text-muted border py-1.5 px-2"><i class="fa-solid fa-lock me-1"></i> Terkunci</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Tiada rekod bulanan ditemui mengikut kriteria tapisan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
