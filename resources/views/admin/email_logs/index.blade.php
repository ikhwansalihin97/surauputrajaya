@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- HERO BANNER KORPORAT --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 52px; height: 52px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-envelope-open-text fa-xl"></i>
                </div>
                <div>
                    <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                        <i class="fa-solid fa-shield-halved me-1"></i> PENTADBIR SISTEM · PEMANTAUAN KOMUNIKASI
                    </div>
                    <h4 class="fw-bold mb-0 text-white">Log Penghantaran E-Mel Sistem</h4>
                    <small class="text-white-50">
                        Pantau status penghantaran notifikasi e-mel automatik dan kesan sebarang ralat SMTP.
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- RINGKASAN KPI --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border shadow-sm rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Jumlah Rekod E-Mel</div>
                        <div class="h4 fw-bold text-dark font-monospace mb-0 mt-1">{{ number_format($summary['total']) }}</div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #eff6ff; color: #1e40af;">
                        <i class="fa-solid fa-envelopes-bulk fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border shadow-sm rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Berjaya Dihantar (SENT)</div>
                        <div class="h4 fw-bold text-success font-monospace mb-0 mt-1">{{ number_format($summary['sent']) }}</div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #f0fdf4; color: #16a34a;">
                        <i class="fa-solid fa-circle-check fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border shadow-sm rounded-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Gagal Dihantar (FAILED)</div>
                        <div class="h4 fw-bold {{ $summary['failed'] > 0 ? 'text-danger' : 'text-secondary' }} font-monospace mb-0 mt-1">{{ number_format($summary['failed']) }}</div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fef2f2; color: #dc2626;">
                        <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- PENAPIS --}}
    <div class="card border shadow-sm rounded-3 mb-4 bg-white" style="border-color: #e2e8f0 !important;">
        <div class="card-body p-3 bg-light rounded-3">
            <form action="{{ route('admin.email-logs.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted mb-1">Carian</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari e-mel penerima, tajuk atau ralat...">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted mb-1">Jenis E-Mel</label>
                    <select name="mail_type" class="form-select form-select-sm">
                        <option value="">-- Semua Jenis --</option>
                        @foreach($mailTypes as $mt)
                            <option value="{{ $mt }}" {{ request('mail_type') === $mt ? 'selected' : '' }}>{{ $mt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- Semua --</option>
                        <option value="SENT" {{ request('status') === 'SENT' ? 'selected' : '' }}>SENT</option>
                        <option value="FAILED" {{ request('status') === 'FAILED' ? 'selected' : '' }}>FAILED</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold text-muted mb-1">Paparan</label>
                    <select name="per_page" class="form-select form-select-sm font-monospace" onchange="this.form.submit()">
                        @foreach([15, 30, 50, 100] as $pp)
                            <option value="{{ $pp }}" {{ (int) request('per_page', 15) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold" style="background-color: #1e40af; border-color: #1e40af;">
                        <i class="fa-solid fa-filter me-1"></i> Tapis
                    </button>
                    <a href="{{ route('admin.email-logs.index') }}" class="btn btn-sm btn-outline-secondary w-100">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- JADUAL LOG E-MEL --}}
    <div class="card border shadow-sm rounded-3 bg-white" style="border-color: #e2e8f0 !important;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="bg-light text-secondary text-uppercase">
                        <tr>
                            <th class="ps-3" style="width: 50px;">Bil.</th>
                            <th style="width: 155px;">Tarikh / Masa</th>
                            <th>Jenis &amp; Tajuk E-Mel</th>
                            <th>Penerima</th>
                            <th class="text-center" style="width: 110px;">Status</th>
                            <th class="text-center pe-3" style="width: 90px;">Butiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $idx => $log)
                            @php
                                $toDecoded = json_decode((string) $log->to_email, true);
                                $toList = is_array($toDecoded) ? implode(', ', $toDecoded) : (string) $log->to_email;

                                $ccDecoded = json_decode((string) $log->cc_email, true);
                                $ccList = is_array($ccDecoded) ? implode(', ', $ccDecoded) : (string) ($log->cc_email ?? '');
                            @endphp
                            <tr>
                                <td class="ps-3 font-monospace text-secondary fw-bold">{{ $logs->firstItem() + $idx }}</td>
                                <td class="font-monospace text-muted">
                                    {{ ($log->sent_at ?? $log->created_at)?->format('d/m/Y') }}
                                    <div style="font-size: 0.72rem;">{{ ($log->sent_at ?? $log->created_at)?->format('H:i:s') }}</div>
                                </td>
                                <td>
                                    <span class="badge fw-semibold mb-1" style="background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-size: 0.68rem;">
                                        {{ $log->mail_type }}
                                    </span>
                                    <div class="fw-semibold text-dark">{{ $log->subject }}</div>
                                    @if($log->application)
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            Rujukan: <code>{{ $log->application->reference_no }}</code> ({{ $log->application->nama_surau }})
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-dark font-monospace" style="font-size: 0.78rem; word-break: break-word;">{{ $toList ?: '—' }}</div>
                                    @if($ccList)
                                        <div class="text-muted" style="font-size: 0.72rem;">CC: {{ $ccList }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($log->status === 'SENT')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                            <i class="fa-solid fa-check me-1"></i> SENT
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                            <i class="fa-solid fa-xmark me-1"></i> FAILED
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center pe-3">
                                    <button type="button"
                                            class="btn btn-sm {{ $log->status === 'FAILED' ? 'btn-outline-danger' : 'btn-outline-secondary' }} btn-view-email-log"
                                            data-type="{{ $log->mail_type }}"
                                            data-subject="{{ $log->subject }}"
                                            data-to="{{ $toList }}"
                                            data-cc="{{ $ccList }}"
                                            data-status="{{ $log->status }}"
                                            data-date="{{ ($log->sent_at ?? $log->created_at)?->format('d/m/Y H:i:s') }}"
                                            data-error="{{ $log->error_message }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEmailDetail"
                                            title="Lihat Butiran Log">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="fa-solid fa-envelope-open fa-2x mb-2 d-block text-secondary"></i>
                                    Tiada rekod log penghantaran e-mel ditemui.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <div class="small text-muted font-monospace">
                Menunjukkan <strong>{{ $logs->firstItem() ?? 0 }}</strong> hingga <strong>{{ $logs->lastItem() ?? 0 }}</strong> daripada <strong>{{ $logs->total() }}</strong> rekod
            </div>
            <div>
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>

{{-- MODAL BUTIRAN LOG E-MEL --}}
<div class="modal fade" id="modalEmailDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow rounded-3 overflow-hidden">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e3a8a, #0284c7);">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-envelope-open-text me-2"></i>Butiran Log E-Mel</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small">
                <table class="table table-bordered table-sm mb-3">
                    <tr>
                        <th class="bg-light text-secondary" style="width: 28%;">Jenis E-Mel</th>
                        <td id="detailEmailType" class="fw-bold font-monospace"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Status</th>
                        <td id="detailEmailStatus" class="fw-bold"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Tarikh / Masa</th>
                        <td id="detailEmailDate" class="font-monospace"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Subjek</th>
                        <td id="detailEmailSubject" class="fw-semibold"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Penerima (To)</th>
                        <td id="detailEmailTo" class="font-monospace" style="word-break: break-all;"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Salinan (CC)</th>
                        <td id="detailEmailCc" class="font-monospace" style="word-break: break-all;"></td>
                    </tr>
                </table>

                <div id="detailErrorWrapper" class="d-none">
                    <div class="fw-bold text-danger mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Mesej Ralat Penghantaran:</div>
                    <pre id="detailEmailError" class="p-3 rounded-3 bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 mb-0" style="white-space: pre-wrap; font-size: 0.78rem;"></pre>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-view-email-log').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('detailEmailType').textContent = this.dataset.type || '—';
            document.getElementById('detailEmailStatus').textContent = this.dataset.status || '—';
            document.getElementById('detailEmailDate').textContent = this.dataset.date || '—';
            document.getElementById('detailEmailSubject').textContent = this.dataset.subject || '—';
            document.getElementById('detailEmailTo').textContent = this.dataset.to || '—';
            document.getElementById('detailEmailCc').textContent = this.dataset.cc || '—';

            const errWrap = document.getElementById('detailErrorWrapper');
            const errPre = document.getElementById('detailEmailError');
            if (this.dataset.error) {
                errWrap.classList.remove('d-none');
                errPre.textContent = this.dataset.error;
            } else {
                errWrap.classList.add('d-none');
                errPre.textContent = '';
            }
        });
    });
});
</script>
@endsection
