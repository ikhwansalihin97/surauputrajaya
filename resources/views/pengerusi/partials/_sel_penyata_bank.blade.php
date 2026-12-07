@if($b['penyata_bank'] !== null)
    @php
        $bakiBankBand = (float) ($b['baki_bank'] ?? $b['baki_buku']);
        $bakiTunaiBand = (float) ($b['baki_tunai'] ?? 0.0);
        $beza = round(abs($bakiBankBand - (float) $b['penyata_bank']), 2);
    @endphp
    <div class="fw-semibold text-dark">{{ number_format($b['penyata_bank'], 2) }}</div>
    <div class="text-muted" style="font-size: 10.5px;">
        Buku Bank: {{ number_format($bakiBankBand, 2) }}@if($bakiTunaiBand != 0) &bull; Tunai: {{ number_format($bakiTunaiBand, 2) }}@endif
    </div>
    <div class="d-inline-flex align-items-center justify-content-end gap-1 mt-0.5 flex-wrap">
        @if($beza == 0)
            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle font-sans-serif" style="font-size: 0.68rem;">
                <i class="fa-solid fa-check me-1"></i>Seimbang
            </span>
        @else
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-sans-serif" style="font-size: 0.68rem;">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>Beza: RM {{ number_format($beza, 2) }}
            </span>
        @endif
        @if(!empty($b['fail_penyata_bank_path']))
            <a href="{{ asset('storage/' . $b['fail_penyata_bank_path']) }}"
               target="_blank"
               class="btn btn-xs btn-outline-primary py-0 px-1.5 font-sans-serif"
               style="font-size: 0.68rem;"
               title="Lihat Salinan Penyata Bank">
                <i class="fa-solid fa-paperclip me-0.5"></i>Fail
            </a>
        @endif
    </div>
@elseif(empty($b['bank_aktif']))
    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-sans-serif" style="font-size: 0.70rem;">
        <i class="fa-solid fa-coins me-1"></i>Tunai Sahaja
    </span>
@else
    <span class="badge bg-light text-muted border font-sans-serif" style="font-size: 0.70rem;">Belum Muat Naik</span>
@endif
