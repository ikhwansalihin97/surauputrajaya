@php
    $isMasuk = ($jenis === 'PENDAPATAN');
    $themeColor = $isMasuk ? 'success' : 'danger';
    $accIdPrefix = $isMasuk ? 'accIn_' : 'accOut_';
    $accordionId = $isMasuk ? 'accordionPendapatan' : 'accordionPerbelanjaan';
    $filterScope = $isMasuk ? 'pendapatan' : 'perbelanjaan';
    $sign = $isMasuk ? '+' : '-';
@endphp

<div class="mb-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
    <div>
        <h6 class="fw-bold text-dark mb-0">
            <i class="fa-solid {{ $isMasuk ? 'fa-arrow-down-left text-success' : 'fa-arrow-up-right text-danger' }} me-2"></i>{{ $tajuk }} (Tahun {{ $tahun }})
        </h6>
        <small class="text-muted">{{ $subtajuk }}</small>
    </div>
    <span class="badge bg-{{ $themeColor }} fs-6 fw-bold px-3 py-2 font-monospace shadow-sm">
        Total: RM {{ number_format($jumlahKeseluruhan, 2) }}
    </span>
</div>

@if($grouped->isNotEmpty())
    {{-- BAR PENAPIS AUDITOR --}}
    <div class="row g-2 mb-3 align-items-center bg-light p-2 rounded-3 border audit-filter-bar" data-scope="{{ $filterScope }}" data-accordion="{{ $accordionId }}">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" class="form-control audit-search" placeholder="Cari tarikh, no. resit/baucar atau keterangan...">
            </div>
        </div>
        <div class="col-6 col-md-3">
            <select class="form-select form-select-sm audit-filter-kaedah">
                <option value="">Semua Kaedah</option>
                <option value="TUNAI">Tunai Sahaja</option>
                <option value="BANK">Bank / QR / Cek</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <select class="form-select form-select-sm audit-filter-lampiran">
                <option value="">Semua Lampiran</option>
                <option value="tiada">Tiada Lampiran Sahaja</option>
                <option value="ada">Ada Lampiran Sahaja</option>
            </select>
        </div>
        <div class="col-12 col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-outline-secondary w-100 audit-reset-btn" title="Set Semula Penapis">
                <i class="fa-solid fa-rotate-left"></i>
            </button>
        </div>
    </div>

    <div class="accordion mb-4" id="{{ $accordionId }}">
        @php $idx = 0; @endphp
        @foreach($grouped as $kategori => $items)
            @php
                $idx++;
                $accItemId = $accIdPrefix . $idx;
                $subtotal = $items->sum('jumlah');
                $tiadaLampiranCount = $items->filter(fn ($t) => empty($t->fail_resit_path))->count();
            @endphp
            <div class="accordion-item border rounded-3 mb-2 shadow-none overflow-hidden audit-acc-item">
                <h2 class="accordion-header" id="heading{{ $accItemId }}">
                    <button class="accordion-button collapsed py-2 px-3 bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $accItemId }}">
                        <div class="d-flex justify-content-between align-items-center w-100 pe-3 gap-2 flex-wrap">
                            <span class="fw-bold text-dark">
                                <i class="fa-regular fa-folder-open text-{{ $themeColor }} me-2"></i> {{ $kategori }}
                                <span class="badge bg-secondary-subtle text-secondary ms-2 small">{{ $items->count() }} transaksi</span>
                                @if($tiadaLampiranCount > 0)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1 small" style="font-size: 10.5px;">
                                        {{ $tiadaLampiranCount }} tiada lampiran
                                    </span>
                                @endif
                            </span>
                            <span class="fw-bold text-{{ $themeColor }} font-monospace">
                                RM {{ number_format($subtotal, 2) }}
                            </span>
                        </div>
                    </button>
                </h2>
                <div id="collapse{{ $accItemId }}" class="accordion-collapse collapse" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                                <thead class="table-light text-secondary">
                                    <tr>
                                        <th class="ps-3" style="width: 110px;">Tarikh</th>
                                        <th style="width: 120px;">{{ $isMasuk ? 'No. Resit' : 'No. Baucar/Cek' }}</th>
                                        <th>{{ $isMasuk ? 'Keterangan Transaksi' : 'Keterangan Bayaran' }}</th>
                                        <th style="width: 140px;">Kaedah</th>
                                        <th class="text-end" style="width: 130px;">Jumlah (RM)</th>
                                        <th class="text-center pe-3" style="width: 110px;">Lampiran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $tx)
                                        @php
                                            $kaedahVal = $tx->kaedah_bayaran ?? 'TUNAI';
                                            $adaLampiran = !empty($tx->fail_resit_path);
                                            $carianTeks = strtolower(trim(
                                                ($tx->tarikh ? $tx->tarikh->format('d/m/Y') : '') . ' ' .
                                                ($tx->no_resit_baucar ?? '') . ' ' .
                                                ($tx->keterangan ?? '')
                                            ));
                                        @endphp
                                        <tr class="audit-tx-row"
                                            data-search="{{ $carianTeks }}"
                                            data-kaedah="{{ $kaedahVal }}"
                                            data-lampiran="{{ $adaLampiran ? 'ada' : 'tiada' }}">
                                            <td class="ps-3 font-monospace text-nowrap">
                                                {{ $tx->tarikh ? $tx->tarikh->format('d/m/Y') : '-' }}
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border font-monospace">{{ $tx->no_resit_baucar ?? '-' }}</span>
                                            </td>
                                            <td class="text-dark">
                                                {{ $tx->keterangan ?? '-' }}
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border font-sans-serif" style="font-size: 11px;">
                                                    {{ $kaedahVal }}
                                                </span>
                                            </td>
                                            <td class="text-end font-monospace fw-bold text-{{ $themeColor }}">
                                                {{ $sign }} {{ number_format($tx->jumlah, 2) }}
                                            </td>
                                            <td class="text-center pe-3">
                                                @if($adaLampiran)
                                                    <a href="{{ asset('storage/' . $tx->fail_resit_path) }}" target="_blank" class="btn btn-xs btn-outline-{{ $isMasuk ? 'primary' : 'danger' }} py-1 px-2" style="font-size: 11px;" title="Lihat Lampiran Resit/Baucar">
                                                        <i class="fa-solid fa-paperclip me-1"></i> Resit
                                                    </a>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 10px;">Tiada</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="text-center py-5 text-muted border rounded-3 bg-light">
        <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
        Tiada rekod transaksi {{ $isMasuk ? 'pendapatan' : 'perbelanjaan' }} bagi tahun {{ $tahun }}.
    </div>
@endif
