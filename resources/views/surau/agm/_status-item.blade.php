{{-- Status pengesahan JAWI bagi satu item. Perlukan $mesyuarat dan $item --}}
@php
    $p = $mesyuarat->status_pengesahan ? $mesyuarat->pengesahanTerkini : null;
    $st = $p?->status($item);
    $catatan = $p?->catatan($item);
    $pembetulan = $mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN';
    $dibetulkan = $pembetulan && $p?->telahDibetulkan($item);
    [$lbl, $cls, $ikon] = match (true) {
        $dibetulkan                => ['Telah dibetulkan — sedia untuk dihantar semula', 'bg-info-subtle text-info-emphasis', 'fa-circle-check'],
        $st === 'DITOLAK'          => [$pembetulan ? 'Ditolak JAWI — perlu dibetulkan' : 'Ditolak', 'bg-danger-subtle text-danger-emphasis', 'fa-circle-xmark'],
        $st === 'DILULUSKAN'       => ['Diluluskan JAWI', 'bg-success-subtle text-success-emphasis', 'fa-circle-check'],
        $st === 'MENUNGGU'         => ['Menunggu pengesahan JAWI', 'bg-warning-subtle text-warning-emphasis', 'fa-hourglass-half'],
        default                    => [null, null, null],
    };
@endphp
@if($lbl)
    <div class="small mb-1">
        <span class="badge {{ $cls }}"><i class="fa-solid {{ $ikon }} me-1"></i>{{ $lbl }}</span>
        @if($item === 'pentadbir' && $mesyuarat->pentadbir_pilihan === 'BAHARU')
            <span class="badge bg-primary-subtle text-primary ms-1">
                <i class="fa-solid fa-arrows-rotate me-1"></i>Serah tugas kepada Setiausaha baharu
            </span>
        @elseif($item === 'pentadbir' && $mesyuarat->pentadbir_pilihan === 'KEKAL')
            <span class="badge bg-success-subtle text-success ms-1">
                <i class="fa-solid fa-user-check me-1"></i>Kekal Setiausaha semasa
            </span>
        @endif
        @if($catatan)
            <div class="mt-1 p-2 rounded-2 {{ $st === 'DITOLAK' && !$dibetulkan ? 'bg-danger-subtle text-danger-emphasis' : 'bg-light text-muted' }}">
                <i class="fa-solid fa-comment-dots me-1"></i><strong>{{ $dibetulkan ? 'Catatan JAWI (telah diambil tindakan):' : 'Catatan JAWI:' }}</strong> {{ $catatan }}
            </div>
        @endif
    </div>
@endif
