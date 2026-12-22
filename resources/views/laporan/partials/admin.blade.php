{{-- Laporan Khusus untuk Pentadbir Sistem (Pengguna & 2FA, Penghantaran E-Mel, Jejak Audit) --}}

{{-- ══════════════════════════════════════════════════════════════════ --}}
{{-- 1. LAPORAN PENGGUNA SISTEM & PEMATUHAN KESELAMATAN 2FA             --}}
{{-- ══════════════════════════════════════════════════════════════════ --}}
@if(empty($bahagian) || $bahagian === 'pengguna')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Jumlah Pengguna</div>
                <div class="fs-4 fw-bold text-primary mt-1 font-monospace">{{ number_format($statistikPengguna['jumlah']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Akaun Aktif</div>
                <div class="fs-4 fw-bold text-success mt-1 font-monospace">{{ number_format($statistikPengguna['aktif']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">2FA Aktif</div>
                <div class="fs-4 fw-bold text-info-emphasis mt-1 font-monospace">{{ number_format($statistikPengguna['dengan_2fa']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Belum Aktif 2FA</div>
                <div class="fs-4 fw-bold text-warning-emphasis mt-1 font-monospace">{{ number_format($statistikPengguna['tanpa_2fa']) }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom: 2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-users-gear me-2 text-primary"></i>1. Laporan Pengguna Sistem &amp; Pematuhan Keselamatan 2FA</div>
            <div class="small text-muted">Tapis mengikut peranan sistem, status keaktifan akaun dan status Google Authenticator (2FA).</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'pengguna'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'pengguna'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                <i class="fa-solid fa-sliders me-1"></i> Urus Pengguna
            </a>
        </div>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-4 p-3 bg-light rounded-3 border">
            <input type="hidden" name="bahagian" value="{{ $bahagian }}">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Peranan Sistem</label>
                <select name="role_id" class="form-select form-select-sm">
                    <option value="">Semua Peranan</option>
                    @foreach($senaraiPeranan as $r)
                        <option value="{{ $r->id }}" {{ (string) $roleId === (string) $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status Akaun</label>
                <select name="status_akaun" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $statusAkaun === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $statusAkaun === 'inactive' ? 'selected' : '' }}>Nyahaktif</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status 2FA</label>
                <select name="status_2fa" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="enabled" {{ $status2fa === 'enabled' ? 'selected' : '' }}>2FA Aktif</option>
                    <option value="wajib" {{ $status2fa === 'wajib' ? 'selected' : '' }}>Wajib Imbas 2FA</option>
                    <option value="disabled" {{ $status2fa === 'disabled' ? 'selected' : '' }}>Tiada 2FA</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold w-100"><i class="fa-solid fa-filter me-1"></i> Tapis</button>
                <a href="{{ route('laporan.index', $bahagian ? ['bahagian' => $bahagian] : []) }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="ps-3 py-2.5" style="width: 48px;">Bil.</th>
                        <th class="py-2.5">Pengguna</th>
                        <th class="py-2.5">Peranan Sistem</th>
                        <th class="py-2.5 text-center">Status Akaun</th>
                        <th class="py-2.5 text-center">Keselamatan 2FA</th>
                        <th class="py-2.5 text-center">Tandatangan</th>
                        <th class="pe-3 py-2.5 text-end">Tarikh Daftar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($senaraiPengguna as $idx => $u)
                        <tr>
                            <td class="ps-3 font-monospace text-muted">{{ $idx + 1 }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $u->name }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $u->email }}</div>
                            </td>
                            <td>
                                @forelse($u->roles as $role)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1 mb-1" style="font-size: 0.68rem;">{{ $role->name }}</span>
                                @empty
                                    <span class="text-muted">-</span>
                                @endforelse
                            </td>
                            <td class="text-center">
                                @if($u->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border">Nyahaktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($u->google2fa_enabled)
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="fa-solid fa-shield-halved me-1"></i>2FA Aktif</span>
                                @elseif($u->is_first_login)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="fa-solid fa-qrcode me-1"></i>Wajib Imbas 2FA</span>
                                @else
                                    <span class="badge bg-light text-muted border">Tiada 2FA</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if(!empty($u->tandatangan_path))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Ada</span>
                                @else
                                    <span class="text-muted">Tiada</span>
                                @endif
                            </td>
                            <td class="pe-3 text-end font-monospace text-muted">{{ $u->created_at?->format('d/m/Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Tiada rekod pengguna ditemui berdasarkan tapisan dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════════════════ --}}
{{-- 2. LAPORAN PENGHANTARAN E-MEL & NOTIFIKASI SISTEM                  --}}
{{-- ══════════════════════════════════════════════════════════════════ --}}
@if(empty($bahagian) || $bahagian === 'emel')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Jumlah Rekod E-Mel</div>
                <div class="fs-4 fw-bold text-primary mt-1 font-monospace">{{ number_format($statistikEmel['jumlah']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Berjaya (SENT)</div>
                <div class="fs-4 fw-bold text-success mt-1 font-monospace">{{ number_format($statistikEmel['berjaya']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Gagal (FAILED)</div>
                <div class="fs-4 fw-bold text-danger mt-1 font-monospace">{{ number_format($statistikEmel['gagal']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Kadar Kejayaan</div>
                <div class="fs-4 fw-bold text-info-emphasis mt-1 font-monospace">{{ $statistikEmel['kadar_berjaya'] }}%</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom: 2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-envelope-open-text me-2 text-primary"></i>2. Laporan Penghantaran E-Mel &amp; Notifikasi Sistem</div>
            <div class="small text-muted">Pantau sejarah penghantaran e-mel automatik sistem serta kesan ralat SMTP (sehingga 300 rekod terkini).</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'emel'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'emel'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
        </div>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-4 p-3 bg-light rounded-3 border">
            <input type="hidden" name="bahagian" value="{{ $bahagian }}">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status Penghantaran</label>
                <select name="status_emel" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="SENT" {{ $statusEmel === 'SENT' ? 'selected' : '' }}>Berjaya (SENT)</option>
                    <option value="FAILED" {{ $statusEmel === 'FAILED' ? 'selected' : '' }}>Gagal (FAILED)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Jenis E-Mel</label>
                <select name="jenis_emel" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    @foreach($senaraiJenisEmel as $j)
                        <option value="{{ $j }}" {{ $jenisEmel === $j ? 'selected' : '' }}>{{ $j }}</option>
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

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="ps-3 py-2.5" style="width: 48px;">Bil.</th>
                        <th class="py-2.5" style="width: 145px;">Tarikh / Masa</th>
                        <th class="py-2.5">Penerima</th>
                        <th class="py-2.5">Jenis &amp; Subjek</th>
                        <th class="pe-3 py-2.5 text-center" style="width: 100px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($senaraiEmel as $idx => $e)
                        @php
                            $decodedTo = json_decode((string) $e->to_email, true);
                            $penerima = is_array($decodedTo) ? implode(', ', $decodedTo) : ((string) $e->to_email ?: '-');
                        @endphp
                        <tr>
                            <td class="ps-3 font-monospace text-muted">{{ $idx + 1 }}</td>
                            <td class="font-monospace text-muted">
                                {{ ($e->sent_at ?? $e->created_at)?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="font-monospace" style="font-size: 0.78rem; word-break: break-word;">{{ $penerima }}</td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1" style="font-size: 0.66rem;">{{ $e->mail_type ?? '-' }}</span>
                                <div class="fw-semibold text-dark">{{ $e->subject ?? '-' }}</div>
                                @if($e->status === 'FAILED' && filled($e->error_message))
                                    <div class="text-danger mt-0.5" style="font-size: 0.72rem;">{{ \Illuminate\Support\Str::limit($e->error_message, 120) }}</div>
                                @endif
                            </td>
                            <td class="pe-3 text-center">
                                @if($e->status === 'SENT')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">SENT</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">FAILED</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Tiada rekod penghantaran e-mel ditemui berdasarkan tapisan dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════════════════ --}}
{{-- 3. LAPORAN JEJAK AUDIT & KESELAMATAN SISTEM                        --}}
{{-- ══════════════════════════════════════════════════════════════════ --}}
@if(empty($bahagian) || $bahagian === 'audit')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Rekod Dipaparkan</div>
                <div class="fs-4 fw-bold text-primary mt-1 font-monospace">{{ number_format($statistikAudit['jumlah']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Kawalan Keselamatan</div>
                <div class="fs-4 fw-bold text-danger mt-1 font-monospace">{{ number_format($statistikAudit['keselamatan']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Tukar Peranan</div>
                <div class="fs-4 fw-bold text-info-emphasis mt-1 font-monospace">{{ number_format($statistikAudit['tukar_peranan']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-3">
                <div class="small text-muted fw-semibold">Aktiviti Lain</div>
                <div class="fs-4 fw-bold text-secondary mt-1 font-monospace">{{ number_format($statistikAudit['lain']) }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom: 2px solid #eff6ff;">
        <div>
            <div class="fw-bold"><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>3. Laporan Jejak Audit &amp; Keselamatan Sistem</div>
            <div class="small text-muted">Cetak atau eksport rekod aktiviti keselamatan, log masuk dan perubahan data pengguna (sehingga 500 rekod terkini).</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('laporan.senarai.pdf', array_merge(['bahagian' => 'audit'], request()->except('bahagian'))) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.senarai.excel', array_merge(['bahagian' => 'audit'], request()->except('bahagian'))) }}" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="fa-solid fa-file-excel me-1"></i> Eksport Excel
            </a>
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Modul Audit Penuh
            </a>
        </div>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-4 p-3 bg-light rounded-3 border">
            <input type="hidden" name="bahagian" value="{{ $bahagian }}">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Kategori Log</label>
                <select name="log_name" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($senaraiKategoriLog as $kat)
                        <option value="{{ $kat }}" {{ $logName === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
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

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="ps-3 py-2.5" style="width: 48px;">Bil.</th>
                        <th class="py-2.5" style="width: 155px;">Tarikh / Masa</th>
                        <th class="py-2.5" style="width: 185px;">Pengguna</th>
                        <th class="py-2.5" style="width: 165px;">Kategori Log</th>
                        <th class="pe-3 py-2.5">Keterangan Aktiviti</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($senaraiAudit as $idx => $log)
                        <tr>
                            <td class="ps-3 font-monospace text-muted">{{ $idx + 1 }}</td>
                            <td class="font-monospace text-muted">{{ $log->created_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                            <td class="fw-semibold text-dark">{{ $log->causer?->name ?? 'Sistem' }}</td>
                            <td>
                                <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.7rem;">{{ $log->log_name ?? 'default' }}</span>
                            </td>
                            <td class="pe-3 text-secondary">{{ $log->description ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Tiada rekod jejak audit ditemui berdasarkan tapisan dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
