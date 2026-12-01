{{-- Jadual AJK (baca sahaja). Perlukan $ajk --}}
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0 small">
        <thead class="table-light text-muted text-uppercase">
            <tr>
                <th class="ps-3">Jawatan</th>
                <th>Nama</th>
                <th>No. K/P</th>
                <th>No. Telefon</th>
                <th>E-mel</th>
                <th>Akses Sistem</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ajk as $c)
                @php
                    $isWajib = in_array($c->jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira']);
                    $isUser = $isWajib || $c->is_system_user;
                    $peranan = match($c->jawatan) {
                        'Pengerusi' => 'Pengerusi Surau',
                        'Setiausaha' => 'Pentadbir Surau',
                        'Bendahari' => 'Bendahari Surau',
                        'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira' => 'Pemeriksa Kira-Kira 1',
                        'Pemeriksa Kira-Kira 2' => 'Pemeriksa Kira-Kira 2',
                        default => 'Pengguna Berdaftar',
                    };
                @endphp
                <tr>
                    <td class="ps-3"><span class="badge bg-light text-dark border">{{ $c->jawatan }}</span></td>
                    <td class="fw-semibold">{{ $c->nama }}</td>
                    <td class="font-monospace">{{ $c->ic_no }}</td>
                    <td>{{ $c->no_tel }}</td>
                    <td>{{ $c->email ?: '-' }}</td>
                    <td>
                        @if($isUser)
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">
                                <i class="fa-solid fa-user-check me-1"></i>{{ $peranan }}
                            </span>
                        @else
                            <span class="badge bg-light text-muted border">Bukan Pengguna</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">Tiada AJK direkodkan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
