@extends('layouts.app')

@push('styles')
<style>
    .agm-corp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .agm-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.95rem 1.1rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }

    .agm-kpi-card.is-clickable {
        cursor: pointer;
    }

    .agm-kpi-card.is-clickable:hover {
        border-color: #bfdbfe;
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.07);
        transform: translateY(-1px);
    }

    .agm-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .agm-corp-tabs {
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.6rem 1.1rem 0;
        gap: 0.25rem;
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
    }

    .agm-corp-tabs .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.83rem;
        padding: 0.62rem 0.95rem;
        border: 0;
        border-bottom: 2.5px solid transparent;
        border-radius: 0.45rem 0.45rem 0 0;
        background: transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .agm-corp-tabs .nav-link:hover:not(.active) {
        color: #1e3a8a;
        background: rgba(30, 58, 138, 0.04);
    }

    .agm-corp-tabs .nav-link.active {
        color: #1e3a8a;
        background: #ffffff;
        border-bottom-color: #1e3a8a;
        font-weight: 700;
    }

    .agm-side-tabs {
        background: #f1f5f9;
        padding: 0.3rem;
        border-radius: 0.65rem;
        gap: 0.25rem;
    }

    .agm-side-tabs .nav-link {
        color: #475569;
        font-size: 0.77rem;
        font-weight: 700;
        border-radius: 0.5rem;
        padding: 0.48rem 0.45rem;
        border: 0;
        transition: all 0.15s ease;
    }

    .agm-side-tabs .nav-link:hover:not(.active) {
        background: #e2e8f0;
        color: #1e293b;
    }

    .agm-side-tabs .nav-link.active {
        background: #1e3a8a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(30, 58, 138, 0.22);
    }

    .meta-kv-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.48rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.81rem;
    }

    .meta-kv-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .check-side-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.5rem 0.65rem;
        border-radius: 0.55rem;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        font-size: 0.79rem;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .check-side-item:hover {
        border-color: #bfdbfe;
        background: #eff6ff;
    }

    .btn-hero-glass {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #ffffff;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: all 0.18s ease;
    }

    .btn-hero-glass:hover {
        background: rgba(255, 255, 255, 0.25);
        border-color: rgba(255, 255, 255, 0.6);
        color: #ffffff;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }
</style>
@endpush

@section('content')

@php
    $sesi  = $mesyuarat->sesi;
    $bil1  = $mesyuarat->bilangan === 1;
    $perluKewangan = $mesyuarat->perluLaporanKewangan();
    $pentadbirSemasa = $surau->user;
    $emelSemasa = strtolower((string) $pentadbirSemasa?->email);

    $emelBerdaftar = \App\Models\User::whereIn(
        \Illuminate\Support\Facades\DB::raw('LOWER(email)'),
        $ajkSesi->pluck('email')->filter()->map(fn ($e) => strtolower(trim($e)))->values()->all()
    )->pluck('email')->map(fn ($e) => strtolower($e))->all();

    $pusingan = $mesyuarat->pengesahanTerkini;
    $calonEmel = strtolower((string) ($mesyuarat->pentadbir_calon['email'] ?? ''));
    $ubahPentadbir = $mesyuarat->bolehUbah('pentadbir');

    $tahunKewangan = $ringkasanKewangan['tahun_kewangan'] ?? $mesyuarat->tahunKewangan();
    $pengerusiLulus = $ringkasanKewangan['pengerusi_lulus'] ?? false;
    $p1Lulus = $ringkasanKewangan['p1_lulus'] ?? false;
    $p2Lulus = $ringkasanKewangan['p2_lulus'] ?? false;
    $lengkapAudit = $ringkasanKewangan['lengkap_audit'] ?? false;
    $jumlahBulanWajibBank = $ringkasanKewangan['jumlah_bulan_wajib_bank'] ?? 12;
    $bilPenyataBankV2 = $ringkasanKewangan['bil_penyata_bank'] ?? 0;
    $bolehUbahKew = $mesyuarat->bolehUbah('laporan_kewangan');

    $minitLengkap = !empty($mesyuarat->minit_path);
    $kewanganLengkap = !$perluKewangan || !empty($mesyuarat->laporan_kewangan_path);
    $dokumenLengkap = $minitLengkap && $kewanganLengkap;
    $ajkAda = $ajkSesi->isNotEmpty();

    // Tentukan tab aktif awal (jika ada ralat borang AJK atau parameter ?tab=...)
    $adaRalatAjk = $errors->keys() && collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'committees') || str_starts_with($k, 'ajk'));
    $adaRalatKew = $errors->has('fail_laporan_kewangan');

    if ($bil1) {
        $tabAktifUtama = match (true) {
            $adaRalatAjk || request('tab') === 'ajk'       => 'ajk',
            request('tab') === 'pentadbir'                 => 'pentadbir',
            default                                        => 'dokumen',
        };
    } else {
        $tabAktifUtama = ($adaRalatKew || request('tab') === 'kewangan') ? 'kewangan' : 'minit';
    }

    $pertukaran = $mesyuarat->pertukaranPentadbirTerkini;
    $setiausaha = $ajkSesi->firstWhere('jawatan', 'Setiausaha');
    $emelSetiausaha = strtolower(trim((string) ($setiausaha?->email ?? '')));
    $namaSetiausaha = strtolower(trim((string) ($setiausaha?->nama ?? '')));
    $namaSemasa = strtolower(trim((string) ($pentadbirSemasa?->name ?? '')));
    $emelSemasaTrim = strtolower(trim((string) ($pentadbirSemasa?->email ?? '')));
    $samaPentadbir = ($namaSetiausaha !== '' && $namaSetiausaha === $namaSemasa)
                  || ($emelSetiausaha !== '' && $emelSemasaTrim !== '' && $emelSetiausaha === $emelSemasaTrim);
    $adalahBaharu = $ubahPentadbir
        ? !$samaPentadbir
        : ($mesyuarat->pentadbir_pilihan === 'BAHARU');
    $calonRekod = is_array($mesyuarat->pentadbir_calon) ? $mesyuarat->pentadbir_calon : [];
    $calonNama = $calonRekod['nama'] ?? $setiausaha?->nama ?? '-';
    $calonEmelPapar = $calonRekod['email'] ?? $setiausaha?->email ?? '';
    $senaraiPeralihan = $peralihanPegawai['senarai'] ?? [];
    $sesiTerdahulu = $peralihanPegawai['sesi_terdahulu'] ?? null;
    $ajkTambahanSistem = $peralihanPegawai['ajk_tambahan_sistem'] ?? collect();

    $statusHero = $mesyuarat->status_pengesahan
        ? $mesyuarat->labelStatusPengesahan()
        : ['Draf Keputusan', 'bg-white bg-opacity-25 text-white', 'fa-pen-to-square'];
@endphp

<div class="container-fluid py-3 px-3 px-md-4" style="max-width: 1320px;">

    @include('surau._pemilih')

    {{-- ── 1. HERO BANNER KORPORAT ── --}}
    <div class="hero-welcome-card p-4 mb-3 shadow-sm">
        <div class="position-relative">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-gavel me-1"></i> KEPUTUSAN MESYUARAT AGUNG TAHUNAN
                </span>
                <span class="badge bg-white text-primary fw-bold font-monospace" style="font-size: 0.72rem;">
                    SESI {{ $sesi->label }}
                </span>
                <span class="badge {{ $statusHero[1] }} fw-bold shadow-sm" style="font-size: 0.72rem;">
                    <i class="fa-solid {{ $statusHero[2] }} me-1"></i> {{ strtoupper($statusHero[0]) }}
                </span>
            </div>
            <h4 class="fw-bold mb-1 text-white">
                Mesyuarat AGM Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &mdash; Sesi {{ $sesi->label }}
            </h4>
            <div class="small text-white-50">
                <strong class="text-white">{{ $surau->nama_surau }}</strong>
                &nbsp;&bull;&nbsp; {{ $mesyuarat->tarikhMelayu() }}
                @if($perluKewangan)
                    &nbsp;&bull;&nbsp; Tahun Kewangan: <strong class="text-white">{{ $tahunKewangan }}</strong>
                @endif
            </div>
        </div>
    </div>

    {{-- ── BAR TINDAKAN & NAVIGASI ── --}}
    <div class="page-action-bar mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-arrow-left me-1.5 text-muted"></i> Kehadiran
            </a>
            <a href="{{ route('surau.agm.index') }}" class="btn btn-light border btn-sm fw-semibold text-dark px-3 py-1.5">
                <i class="fa-solid fa-list me-1.5 text-muted"></i> Senarai AGM
            </a>
        </div>
        @if($mesyuarat->status_pengesahan)
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('surau.agm.pengesahan.index', $mesyuarat) }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                    <i class="fa-solid fa-stamp me-1"></i> Status Pengesahan
                </a>
            </div>
        @endif
    </div>

    @include('surau.agm._langkah', ['aktif' => 4])

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3 alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Sila betulkan ralat berikut:</div>
            <ul class="mb-0 small ps-3">
                @foreach(collect($errors->all())->unique() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ── NOTIS KHAS: PERLU PEMBETULAN DARIPADA JAWI ── --}}
    @if($mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN')
        @php
            $ditolak = $mesyuarat->itemDitolak();
            $belum   = $mesyuarat->itemBelumDibetulkan();
            $selesai = empty($belum);
            $tabSasaran = $bil1
                ? ['minit' => '#tab-dokumen-btn', 'laporan_kewangan' => '#tab-dokumen-btn', 'ajk' => '#tab-ajk-btn', 'pentadbir' => '#tab-pentadbir-btn']
                : ['minit' => '#tab-minit-btn', 'laporan_kewangan' => '#tab-kewangan-btn'];
        @endphp
        <div class="agm-corp-card mb-4 overflow-hidden" style="border-left: 4px solid {{ $selesai ? '#0284c7' : '#dc2626' }} !important;">
            <div class="p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        @if($selesai)
                            <div class="fw-bold text-info-emphasis"><i class="fa-solid fa-circle-check me-1"></i> Semua pembetulan telah dibuat</div>
                            <div class="small text-muted">Langkah terakhir: tekan <strong>Hantar Semula</strong> di panel kanan supaya JAWI boleh menyemak pembetulan anda.</div>
                        @else
                            <div class="fw-bold text-danger"><i class="fa-solid fa-rotate-left me-1"></i> Pentadbir JAWI Meminta Pembetulan</div>
                            <div class="small text-muted">{{ count($belum) }} daripada {{ count($ditolak) }} item belum dibetulkan. Klik butang <strong>Betulkan</strong> untuk terus ke tab berkaitan.</div>
                        @endif
                    </div>
                </div>
                <ul class="list-group small">
                    @foreach($ditolak as $item)
                        @php $ok = !in_array($item, $belum, true); @endphp
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2 {{ $ok ? 'bg-light' : '' }}">
                            <div>
                                <i class="fa-solid {{ $ok ? 'fa-square-check text-success' : 'fa-square text-danger' }} me-2"></i>
                                <strong class="{{ $ok ? 'text-muted text-decoration-line-through' : '' }}">{{ \App\Models\SurauAgmPengesahan::ITEM_LABEL[$item] }}</strong>
                                @if($pusingan?->catatan($item))
                                    <div class="text-muted ms-4">Catatan JAWI: {{ $pusingan->catatan($item) }}</div>
                                @endif
                            </div>
                            @if($ok)
                                <span class="badge bg-success-subtle text-success border border-success-subtle text-nowrap">Telah dibetulkan</span>
                            @else
                                <button type="button" class="btn btn-sm btn-outline-danger fw-semibold text-nowrap btn-tukar-tab-keputusan" data-target-tab="{{ $tabSasaran[$item] ?? '#tab-dokumen-btn' }}">
                                    Betulkan
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @elseif($mesyuarat->status_pengesahan)
        @php [$lbl, $cls, $ikon] = $mesyuarat->labelStatusPengesahan(); @endphp
        <div class="alert {{ $mesyuarat->status_pengesahan === 'DISAHKAN' ? 'alert-success' : 'alert-warning' }} border-0 shadow-sm rounded-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="badge {{ $cls }} me-1"><i class="fa-solid {{ $ikon }} me-1"></i>{{ $lbl }}</span>
                    <span class="small">
                        {{ $mesyuarat->status_pengesahan === 'MENUNGGU' ? 'Keputusan mesyuarat sedang disemak oleh JAWI dan tidak boleh diubah.' : 'Keputusan mesyuarat telah disahkan oleh JAWI.' }}
                    </span>
                </div>
                <a href="{{ route('surau.agm.pengesahan.index', $mesyuarat) }}" class="btn btn-sm btn-light border fw-semibold">
                    <i class="fa-solid fa-stamp me-1"></i> Lihat Status Pengesahan
                </a>
            </div>
        </div>
    @endif

    {{-- ── 2. BAR KAD KPI RINGKASAN KELENGKAPAN (BOLEH DIKLIK) ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-{{ $bil1 ? 3 : 4 }}">
            <div class="agm-kpi-card is-clickable btn-tukar-tab-keputusan" data-target-tab="{{ $bil1 ? '#tab-dokumen-btn' : '#tab-minit-btn' }}">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: {{ $minitLengkap ? '#f0fdf4' : '#fffbeb' }}; color: {{ $minitLengkap ? '#15803d' : '#b45309' }}; border: 1px solid {{ $minitLengkap ? '#bbf7d0' : '#fde68a' }};">
                        <i class="fa-solid fa-file-lines"></i>
                    </span>
                    <span class="badge {{ $minitLengkap ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.68rem;">
                        {{ $minitLengkap ? 'Lengkap' : 'Wajib' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Minit Mesyuarat</div>
                <div class="fw-bold {{ $minitLengkap ? 'text-success' : 'text-warning-emphasis' }} mt-1" style="font-size: 1rem;">
                    {{ $minitLengkap ? 'Telah Dimuat Naik' : 'Belum Dimuat Naik' }}
                </div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Salinan PDF minit AGM Bil. {{ $mesyuarat->bilangan }}</div>
            </div>
        </div>

        @if($perluKewangan && !$bil1)
            <div class="col-6 col-xl-4">
                <div class="agm-kpi-card is-clickable btn-tukar-tab-keputusan" data-target-tab="#tab-kewangan-btn">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="agm-kpi-icon" style="background-color: {{ $kewanganLengkap ? '#f0fdf4' : '#fffbeb' }}; color: {{ $kewanganLengkap ? '#15803d' : '#b45309' }}; border: 1px solid {{ $kewanganLengkap ? '#bbf7d0' : '#fde68a' }};">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </span>
                        <span class="badge {{ $kewanganLengkap ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.68rem;">
                            {{ $kewanganLengkap ? 'Lengkap' : ($lengkapAudit ? 'Sedia Dijana' : 'Menunggu Audit') }}
                        </span>
                    </div>
                    <div class="text-muted small fw-semibold">Laporan Kewangan ({{ $tahunKewangan }})</div>
                    <div class="fw-bold {{ $kewanganLengkap ? 'text-success' : 'text-warning-emphasis' }} mt-1" style="font-size: 1rem;">
                        {{ $kewanganLengkap ? 'Telah Dimuat Naik' : ($lengkapAudit ? 'Sedia Dijana PDF' : 'Belum Lengkap Audit') }}
                    </div>
                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Penyata diaudit Pengerusi &amp; Pemeriksa</div>
                </div>
            </div>
        @endif

        @if($bil1)
            <div class="col-6 col-xl-3">
                <div class="agm-kpi-card is-clickable btn-tukar-tab-keputusan" data-target-tab="#tab-ajk-btn">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="agm-kpi-icon" style="background-color: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe;">
                            <i class="fa-solid fa-sitemap"></i>
                        </span>
                        <span class="badge {{ $ajkAda ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.68rem;">
                            Sesi {{ $sesi->label }}
                        </span>
                    </div>
                    <div class="text-muted small fw-semibold">Senarai AJK Dilantik</div>
                    <div class="fw-bold text-dark mt-1 tabular-nums" style="font-size: 1rem;">{{ $ajkSesi->count() }} Orang</div>
                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">{{ $perluKewangan ? ($kewanganLengkap ? 'Laporan kewangan lengkap' : 'Laporan kewangan belum lengkap') : 'Pelantikan penggal 2 tahun' }}</div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="agm-kpi-card is-clickable btn-tukar-tab-keputusan" data-target-tab="#tab-pentadbir-btn">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="agm-kpi-icon" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">5 Jawatan</span>
                    </div>
                    <div class="text-muted small fw-semibold">Peralihan Pegawai Sistem</div>
                    <div class="fw-bold text-dark mt-1 text-truncate" style="font-size: 1rem;">
                        {{ !$adalahBaharu ? 'Pentadbir Dikekalkan' : 'Serah Tugas Baharu' }}
                    </div>
                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Setiausaha, Pengerusi, Bendahari, Pemeriksa</div>
                </div>
            </div>
        @endif

        <div class="col-6 col-xl-{{ $bil1 ? 3 : 4 }}">
            <div class="agm-kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="agm-kpi-icon" style="background-color: {{ empty($kekurangan) ? '#f0fdf4' : '#fef2f2' }}; color: {{ empty($kekurangan) ? '#15803d' : '#b91c1c' }}; border: 1px solid {{ empty($kekurangan) ? '#bbf7d0' : '#fecaca' }};">
                        <i class="fa-solid {{ empty($kekurangan) ? 'fa-paper-plane' : 'fa-list-check' }}"></i>
                    </span>
                    <span class="badge {{ empty($kekurangan) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }}" style="font-size: 0.68rem;">
                        {{ empty($kekurangan) ? 'Sedia' : count($kekurangan) . ' Belum' }}
                    </span>
                </div>
                <div class="text-muted small fw-semibold">Pengesahan JAWI</div>
                <div class="fw-bold {{ empty($kekurangan) ? 'text-success' : 'text-danger' }} mt-1" style="font-size: 1rem;">
                    @if($mesyuarat->status_pengesahan && $mesyuarat->status_pengesahan !== 'PERLU_PEMBETULAN')
                        {{ $statusHero[0] }}
                    @elseif(empty($kekurangan))
                        Sedia Dihantar
                    @else
                        Belum Lengkap
                    @endif
                </div>
                <div class="text-muted mt-0.5" style="font-size: 0.74rem;">Semak &amp; hantar di panel kanan</div>
            </div>
        </div>
    </div>

    {{-- ── 3. SUSUN ATUR 2 KOLUM DUAL-TAB KORPORAT (PANEL UTAMA KIRI 8 | SIDE PANEL KANAN 4 STICKY) ── --}}
    <div class="row g-4 align-items-start">

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PANEL UTAMA KIRI (col-lg-8): TAB KEPUTUSAN MESYUARAT              --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8">
            <div class="agm-corp-card overflow-hidden">
                <ul class="nav nav-tabs agm-corp-tabs flex-nowrap overflow-auto" id="tabKeputusanUtama" role="tablist">
                    @if($bil1)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $tabAktifUtama === 'dokumen' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                    id="tab-dokumen-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-dokumen"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-dokumen"
                                    aria-selected="{{ $tabAktifUtama === 'dokumen' ? 'true' : 'false' }}">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>A. Dokumen Mesyuarat</span>
                                <span class="badge rounded-pill {{ $dokumenLengkap ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.66rem;">
                                    {{ $dokumenLengkap ? 'Lengkap' : 'Perlu Isi' }}
                                </span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $tabAktifUtama === 'ajk' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                    id="tab-ajk-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-ajk"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-ajk"
                                    aria-selected="{{ $tabAktifUtama === 'ajk' ? 'true' : 'false' }}">
                                <i class="fa-solid fa-sitemap"></i>
                                <span>B. Senarai AJK</span>
                                <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle tabular-nums" style="font-size: 0.66rem;">
                                    {{ $ajkSesi->count() }}
                                </span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $tabAktifUtama === 'pentadbir' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                    id="tab-pentadbir-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-pentadbir"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-pentadbir"
                                    aria-selected="{{ $tabAktifUtama === 'pentadbir' ? 'true' : 'false' }}">
                                <i class="fa-solid fa-user-shield"></i>
                                <span>C. Peralihan Akses</span>
                                <span class="badge rounded-pill bg-light text-secondary border" style="font-size: 0.66rem;">5 Jawatan</span>
                            </button>
                        </li>
                    @else
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $tabAktifUtama === 'minit' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                    id="tab-minit-btn"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tab-minit"
                                    type="button"
                                    role="tab"
                                    aria-controls="tab-minit"
                                    aria-selected="{{ $tabAktifUtama === 'minit' ? 'true' : 'false' }}">
                                <i class="fa-solid fa-file-lines"></i>
                                <span>1. Minit Mesyuarat</span>
                                <span class="badge rounded-pill {{ $minitLengkap ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.66rem;">
                                    {{ $minitLengkap ? 'Lengkap' : 'Wajib' }}
                                </span>
                            </button>
                        </li>
                        @if($perluKewangan)
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $tabAktifUtama === 'kewangan' ? 'active' : '' }} d-inline-flex align-items-center gap-1.5"
                                        id="tab-kewangan-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#tab-kewangan"
                                        type="button"
                                        role="tab"
                                        aria-controls="tab-kewangan"
                                        aria-selected="{{ $tabAktifUtama === 'kewangan' ? 'true' : 'false' }}">
                                    <i class="fa-solid fa-file-invoice-dollar"></i>
                                    <span>2. Laporan Kewangan Diaudit</span>
                                    <span class="badge rounded-pill {{ $kewanganLengkap ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.66rem;">
                                        {{ $kewanganLengkap ? 'Lengkap' : 'Wajib' }}
                                    </span>
                                </button>
                            </li>
                        @endif
                    @endif
                </ul>

                <div class="tab-content" id="tabKeputusanUtamaContent">

                    {{-- ══════════════════════════════════════════════════════ --}}
                    {{-- KANDUNGAN DOKUMEN: BIL. 1 (1 TAB) ATAU BIL. 2 (2 TAB)  --}}
                    {{-- ══════════════════════════════════════════════════════ --}}
                    @if($bil1)
                        <div class="tab-pane fade {{ $tabAktifUtama === 'dokumen' ? 'show active' : '' }} p-3 p-md-4" id="tab-dokumen" role="tabpanel" aria-labelledby="tab-dokumen-btn">
                            <div class="d-flex flex-column gap-4" id="dokumen">
                    @else
                        <div class="tab-pane fade {{ $tabAktifUtama === 'minit' ? 'show active' : '' }} p-3 p-md-4" id="tab-minit" role="tabpanel" aria-labelledby="tab-minit-btn">
                            <div id="dokumen">
                    @endif

                                {{-- 1. BAHAGIAN MINIT MESYUARAT --}}
                                <div class="border rounded-3 bg-white overflow-hidden">
                                    <div class="px-3 py-2.5 bg-light border-bottom d-flex justify-content-between align-items-center gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                                <i class="fa-solid fa-file-lines"></i>
                                            </div>
                                            <span class="fw-bold text-dark" style="font-size: 0.92rem;">Minit Mesyuarat Agung Tahunan (PDF)</span>
                                        </div>
                                        @if($mesyuarat->minit_path)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                                <i class="fa-solid fa-circle-check me-1"></i>Telah Dimuat Naik
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1">
                                                <i class="fa-solid fa-circle-exclamation me-1"></i>Belum Dimuat Naik
                                            </span>
                                        @endif
                                    </div>

                                    <div class="p-3 p-md-4">
                                        @include('surau.agm._status-item', ['item' => 'minit'])

                                        @if($mesyuarat->minit_path)
                                            <div class="p-2.5 bg-light rounded-3 border d-flex align-items-center justify-content-between mb-3">
                                                <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                                    <i class="fa-solid fa-file-pdf text-danger fa-xl flex-shrink-0"></i>
                                                    <div class="small text-truncate">
                                                        <div class="fw-semibold text-dark text-truncate">Minit Mesyuarat Agung (PDF)</div>
                                                        <span class="text-muted" style="font-size: 11px;">Mesyuarat Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }})</span>
                                                    </div>
                                                </div>
                                                <a href="{{ Storage::url($mesyuarat->minit_path) }}" target="_blank" class="btn btn-sm btn-outline-danger px-2.5 py-1 fw-bold text-nowrap" style="font-size: 11.5px;">
                                                    <i class="fa-solid fa-eye me-1"></i> Lihat Fail
                                                </a>
                                            </div>
                                        @endif

                                        @if($mesyuarat->bolehUbah('minit'))
                                            <form action="{{ route('surau.agm.keputusan.dokumen', $mesyuarat) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                <div class="mb-3">
                                                    <label class="form-label small text-muted fw-semibold">
                                                        {{ $mesyuarat->minit_path ? 'Pilih fail PDF baharu jika ingin menggantikan minit semasa (Maks 10MB):' : 'Muat naik fail PDF minit mesyuarat (Maks 10MB):' }}
                                                    </label>
                                                    <input type="file" name="fail_minit" accept="application/pdf" class="form-control form-control-sm @error('fail_minit') is-invalid @enderror" required>
                                                    @error('fail_minit')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                                                    <i class="fa-solid fa-upload me-1"></i> Muat Naik Minit Mesyuarat
                                                </button>
                                            </form>
                                        @else
                                            <div class="p-2.5 rounded bg-secondary bg-opacity-10 text-muted small text-center">
                                                <i class="fa-solid fa-lock me-1"></i> Dokumen minit mesyuarat telah dikunci daripada sebarang pindaan.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                    @if(!$bil1)
                                <div class="mt-3 p-3 rounded-3 border bg-light small text-secondary">
                                    <i class="fa-solid fa-circle-info text-primary me-1.5"></i>
                                    Senarai AJK dan Pentadbir Surau tidak dikemaskini dalam Mesyuarat Bil. 2. AJK sesi <strong>{{ $sesi->label }}</strong> kekal seperti yang dilantik dalam Mesyuarat Bil. 1.
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- 2. BAHAGIAN LAPORAN KEWANGAN DIAUDIT --}}
                    @if($perluKewangan)
                        @if(!$bil1)
                            <div class="tab-pane fade {{ $tabAktifUtama === 'kewangan' ? 'show active' : '' }} p-3 p-md-4" id="tab-kewangan" role="tabpanel" aria-labelledby="tab-kewangan-btn">
                        @endif

                                <div class="border rounded-3 bg-white overflow-hidden">
                                    <div class="px-3 py-2.5 bg-light border-bottom d-flex justify-content-between align-items-center gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                                <i class="fa-solid fa-file-invoice-dollar"></i>
                                            </div>
                                            <span class="fw-bold text-dark" style="font-size: 0.92rem;">Laporan Kewangan Diaudit (Tahun {{ $tahunKewangan }})</span>
                                        </div>
                                        @if($mesyuarat->laporan_kewangan_path)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                                <i class="fa-solid fa-circle-check me-1"></i>Telah Dimuat Naik
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1">
                                                <i class="fa-solid fa-circle-exclamation me-1"></i>Belum Dimuat Naik
                                            </span>
                                        @endif
                                    </div>

                                    <div class="p-3 p-md-4 d-flex flex-column gap-3">
                                        @include('surau.agm._status-item', ['item' => 'laporan_kewangan'])

                                        @if($mesyuarat->laporan_kewangan_path)
                                            <div class="p-2.5 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                                    <i class="fa-solid fa-file-pdf text-danger fa-xl flex-shrink-0"></i>
                                                    <div class="small text-truncate">
                                                        <div class="fw-semibold text-dark text-truncate">Penyata Rasmi AGM Diaudit (PDF)</div>
                                                        <span class="text-muted" style="font-size: 11px;">Tahun Kewangan {{ $tahunKewangan }}</span>
                                                    </div>
                                                </div>
                                                <a href="{{ Storage::url($mesyuarat->laporan_kewangan_path) }}" target="_blank" class="btn btn-sm btn-outline-danger px-2.5 py-1 fw-bold text-nowrap" style="font-size: 11.5px;">
                                                    <i class="fa-solid fa-eye me-1"></i> Lihat Fail
                                                </a>
                                            </div>
                                        @endif

                                        {{-- Semakan Tadbir Urus & Status Audit --}}
                                        <div class="p-3 bg-light rounded-3 border small">
                                            <div class="d-flex justify-content-between align-items-center mb-2.5 pb-2 border-bottom">
                                                <span class="fw-bold text-primary">
                                                    <i class="fa-solid fa-scale-balanced me-1"></i> Status Pengesahan &amp; Audit ({{ $tahunKewangan }})
                                                </span>
                                                <a href="{{ route('surau.kewangan_v2.index') }}" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 11.5px;">
                                                    Portal Kewangan V2 <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size: 10px;"></i>
                                                </a>
                                            </div>

                                            <div class="d-flex flex-column gap-2">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-secondary">
                                                        <i class="fa-solid fa-building-columns me-1.5 text-muted" style="width: 14px;"></i>
                                                        Penyata Bank {{ $jumlahBulanWajibBank > 0 ? "({$jumlahBulanWajibBank} Bulan)" : '' }}
                                                    </span>
                                                    @if($jumlahBulanWajibBank > 0)
                                                        @if($bilPenyataBankV2 >= $jumlahBulanWajibBank)
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                                <i class="fa-solid fa-check me-1"></i> {{ $bilPenyataBankV2 }}/{{ $jumlahBulanWajibBank }} Bulan
                                                            </span>
                                                        @elseif($bilPenyataBankV2 > 0)
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                                <i class="fa-solid fa-clock me-1"></i> {{ $bilPenyataBankV2 }}/{{ $jumlahBulanWajibBank }} Bulan
                                                            </span>
                                                        @else
                                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                                <i class="fa-solid fa-xmark me-1"></i> Belum Dimuat Naik
                                                            </span>
                                                        @endif
                                                    @elseif($bilPenyataBankV2 > 0)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="fa-solid fa-check me-1"></i> {{ $bilPenyataBankV2 }} Fail
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                            <i class="fa-solid fa-minus me-1"></i> Tiada Akaun Bank Aktif
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-secondary">
                                                        <i class="fa-solid fa-user-tie me-1.5 text-muted" style="width: 14px;"></i> Pengesahan Pengerusi
                                                    </span>
                                                    @if($pengerusiLulus)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="fa-solid fa-check me-1"></i> Disahkan
                                                        </span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                            <i class="fa-solid fa-clock me-1"></i> Belum Disahkan
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-secondary">
                                                        <i class="fa-solid fa-clipboard-check me-1.5 text-muted" style="width: 14px;"></i> Perakuan Pemeriksa Kira-Kira
                                                    </span>
                                                    @if($p1Lulus && $p2Lulus)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="fa-solid fa-check-double me-1"></i> Lengkap (2/2)
                                                        </span>
                                                    @elseif($p1Lulus || $p2Lulus)
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                            <i class="fa-solid fa-hourglass-half me-1"></i> Sebahagian (1/2)
                                                        </span>
                                                    @else
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                            <i class="fa-solid fa-xmark me-1"></i> Belum Diperakukan (0/2)
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Butang Tindakan Jana / Muat Naik --}}
                                        <div>
                                            @if($bolehUbahKew)
                                                @if($mesyuarat->bolehMuatNaikPenyataLuarSistem() && !$lengkapAudit)
                                                    <div class="alert alert-info bg-info bg-opacity-10 border border-info-subtle rounded-3 p-2.5 mb-3 small">
                                                        <div class="fw-bold text-info-emphasis mb-1">
                                                            <i class="fa-solid fa-circle-info me-1"></i> Penyata Kewangan Tahun {{ $tahunKewangan }} (Sebelum Mula Guna Sistem)
                                                        </div>
                                                        <div class="text-secondary" style="font-size: 11.5px;">
                                                            Memandangkan tahun kewangan <strong>{{ $tahunKewangan }}</strong> berlaku sebelum surau ini didaftarkan ke dalam sistem ({{ $surau->created_at?->year }}), anda dibenarkan memuat naik terus salinan <strong>PDF Penyata Kewangan Teraudit</strong> yang telah disahkan di luar sistem.
                                                        </div>
                                                    </div>
                                                    <form action="{{ route('surau.agm.keputusan.dokumen', $mesyuarat) }}" method="POST" enctype="multipart/form-data">
                                                        @csrf
                                                        <div class="mb-2">
                                                            <label class="form-label small text-muted fw-semibold">
                                                                {{ $mesyuarat->laporan_kewangan_path ? 'Gantikan fail PDF Penyata Kewangan Teraudit (Maks 10MB):' : 'Muat naik PDF Penyata Kewangan Teraudit ' . $tahunKewangan . ' (Maks 10MB):' }}
                                                            </label>
                                                            <input type="file" name="fail_laporan_kewangan" accept="application/pdf" class="form-control form-control-sm @error('fail_laporan_kewangan') is-invalid @enderror" required>
                                                            @error('fail_laporan_kewangan')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                                                            <i class="fa-solid fa-upload me-1"></i> Muat Naik Penyata Kewangan Teraudit (PDF)
                                                        </button>
                                                    </form>
                                                @elseif($lengkapAudit)
                                                    <div class="d-grid">
                                                        <button type="button" class="btn btn-success fw-bold py-2 shadow-sm rounded-2" onclick="sahkanJanaLaporan()">
                                                            <i class="fa-solid fa-wand-magic-sparkles me-1.5"></i> Muat Naik Laporan Kewangan yang Telah Diaudit
                                                        </button>
                                                    </div>
                                                    <div class="text-muted text-center mt-2" style="font-size: 11.5px;">
                                                        <i class="fa-solid fa-circle-check text-success me-1"></i> Dijana automatik dengan 4 tandatangan pegawai &amp; Lampiran 1, 2, 3.
                                                    </div>
                                                @else
                                                    <div class="d-grid">
                                                        <button type="button" class="btn btn-secondary fw-bold py-2 disabled" title="Penyata kewangan perlu disahkan oleh Pengerusi dan kedua-dua Pemeriksa Kira-Kira terlebih dahulu">
                                                            <i class="fa-solid fa-lock me-1.5"></i> Muat Naik Laporan Kewangan Diaudit (Terkunci)
                                                        </button>
                                                    </div>
                                                    <div class="p-2.5 mt-2 rounded bg-danger bg-opacity-10 border border-danger-subtle text-danger" style="font-size: 11.5px;">
                                                        <div class="fw-semibold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Menunggu tindakan berikut:</div>
                                                        <ul class="mb-0 ps-3">
                                                            @if(!$pengerusiLulus) <li>Pengesahan oleh Pengerusi Surau</li> @endif
                                                            @if(!$p1Lulus) <li>Perakuan oleh Pemeriksa Kira-Kira 1</li> @endif
                                                            @if(!$p2Lulus) <li>Perakuan oleh Pemeriksa Kira-Kira 2</li> @endif
                                                        </ul>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="p-2.5 rounded bg-secondary bg-opacity-10 text-muted small text-center">
                                                    <i class="fa-solid fa-lock me-1"></i> Laporan kewangan telah dikunci daripada sebarang pindaan.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                        @if(!$bil1)
                            </div>
                        @endif
                    @endif

                    @if($bil1)
                            </div>
                        </div>

                        {{-- ══════════════════════════════════════════════════ --}}
                        {{-- TAB B (BIL. 1): SENARAI AJK SESI                   --}}
                        {{-- ══════════════════════════════════════════════════ --}}
                        <div class="tab-pane fade {{ $tabAktifUtama === 'ajk' ? 'show active' : '' }} p-3 p-md-4" id="tab-ajk" role="tabpanel" aria-labelledby="tab-ajk-btn">
                            <div id="ajk">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.94rem;">
                                            <i class="fa-solid fa-sitemap text-primary me-1.5"></i>Senarai AJK Sesi {{ $sesi->label }}
                                        </h6>
                                        <div class="text-muted" style="font-size: 0.76rem;">AJK yang dilantik dalam mesyuarat ini akan dipaparkan di halaman Maklumat Jawatankuasa.</div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0.5 px-2.5 fw-semibold" style="font-size: 0.75rem;" data-bs-toggle="collapse" data-bs-target="#infoAksesAjkSistem">
                                        <i class="fa-solid fa-circle-info me-1"></i>Info Akses Sistem
                                    </button>
                                </div>

                                <div class="mb-3">@include('surau.agm._status-item', ['item' => 'ajk'])</div>

                                <div class="collapse mb-3" id="infoAksesAjkSistem">
                                    <div class="p-3 rounded-3 bg-primary bg-opacity-10 border border-primary-subtle small">
                                        <div class="fw-bold text-primary mb-1"><i class="fa-solid fa-user-gear me-1"></i>Pendaftaran Akses Pengguna Berdaftar Sistem:</div>
                                        <ul class="mb-0 ps-3 text-secondary" style="font-size: 0.78rem; line-height: 1.5;">
                                            <li><strong>Jawatan Wajib Sistem:</strong> Pengerusi, Setiausaha (Pentadbir Surau), Bendahari, dan Pemeriksa Kira-Kira 1 &amp; 2 ditetapkan secara automatik sebagai pengguna sistem.</li>
                                            <li><strong>Ahli Jawatankuasa Lain (Pilihan):</strong> Tandakan kotak <em>"Daftar Sebagai Pengguna Berdaftar Sistem"</em> pada mana-mana AJK lain jika perlu akses sistem.</li>
                                            <li><strong>Penjanaan &amp; Penarikan Akses Automatik:</strong> Akaun baharu dijana selepas disahkan JAWI, manakala akses pegawai terdahulu yang digantikan akan dinyahaktif secara automatik selepas serah tugas selesai.</li>
                                        </ul>
                                    </div>
                                </div>

                                @if($bolehUbahAjk)
                                    @include('surau._borang-ajk', [
                                        'kembali' => route('surau.agm.keputusan.index', $mesyuarat),
                                        'senaraiKehadiran' => $senaraiKehadiran,
                                        'mesyuarat' => $mesyuarat,
                                    ])
                                @elseif($sesiAktif)
                                    <div class="border rounded-3 overflow-hidden bg-white">
                                        <div class="px-3 py-2.5 bg-light border-bottom small text-muted">
                                            <i class="fa-solid fa-lock me-1"></i> Senarai AJK telah dihantar untuk pengesahan JAWI dan tidak boleh dikemaskini.
                                        </div>
                                        @include('surau.agm._jadual-ajk', ['ajk' => $ajkSesi])
                                    </div>
                                @else
                                    <div class="alert alert-secondary border-0 small mb-0">
                                        <i class="fa-solid fa-lock me-1"></i> Sesi {{ $sesi->label }} bukan sesi semasa. Senarai AJK sesi ini tidak lagi boleh dikemaskini.
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- ══════════════════════════════════════════════════ --}}
                        {{-- TAB C (BIL. 1): PERALIHAN AKSES & SERAH TUGAS      --}}
                        {{-- ══════════════════════════════════════════════════ --}}
                        <div class="tab-pane fade {{ $tabAktifUtama === 'pentadbir' ? 'show active' : '' }} p-3 p-md-4" id="tab-pentadbir" role="tabpanel" aria-labelledby="tab-pentadbir-btn">
                            <div id="pentadbir">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.94rem;">
                                            <i class="fa-solid fa-user-shield text-primary me-1.5"></i>Peralihan Akses &amp; Serah Tugas Pegawai Sistem
                                        </h6>
                                        <div class="text-muted" style="font-size: 0.76rem;">
                                            Ringkasan pertukaran akses bagi kesemua <strong>5 jawatan utama sistem</strong> (Setiausaha, Pengerusi, Bendahari, Pemeriksa 1 &amp; 2).
                                        </div>
                                    </div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">5 Jawatan Utama</span>
                                </div>

                                @include('surau.agm._status-item', ['item' => 'pentadbir'])

                                {{-- Sorotan Serah Tugas Pentadbir Surau (Setiausaha) --}}
                                @if($pertukaran && $pertukaran->status === 'DITERIMA')
                                    <div class="p-3 bg-success bg-opacity-10 border border-success-subtle rounded-3 mb-3 small">
                                        <div class="d-flex align-items-start gap-2.5">
                                            <i class="fa-solid fa-circle-check text-success fa-lg mt-0.5"></i>
                                            <div>
                                                <div class="fw-bold text-success mb-0.5">Serah Tugas Pentadbir Surau (Setiausaha) Telah Selesai</div>
                                                <div class="text-secondary">
                                                    <strong>{{ $pertukaran->kepada?->name ?? $pertukaran->calon_nama }}</strong> telah menerima pelantikan daripada <strong>{{ $pertukaran->dari?->name ?? '-' }}</strong>
                                                    @if($pertukaran->diputuskan_at) pada <strong>{{ $pertukaran->diputuskan_at->format('d/m/Y, h:i A') }}</strong>@endif.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif($pertukaran && $pertukaran->status === 'MENUNGGU')
                                    <div class="p-3 bg-warning bg-opacity-10 border border-warning-subtle rounded-3 mb-3 small">
                                        <div class="d-flex align-items-start gap-2.5">
                                            <i class="fa-solid fa-hourglass-half text-warning-emphasis fa-lg mt-0.5"></i>
                                            <div>
                                                <div class="fw-bold text-warning-emphasis mb-0.5">Menunggu Penerimaan Serah Tugas Pentadbir Surau</div>
                                                <div class="text-secondary">
                                                    Permintaan telah dihantar kepada <strong>{{ $pertukaran->calon_nama }}</strong> ({{ $pertukaran->calon_email }})
                                                    @if($pertukaran->tamat_at) sebelum <strong>{{ $pertukaran->tamat_at->format('d/m/Y') }}</strong>@endif.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif(!$setiausaha && !$adalahBaharu)
                                    <div class="alert alert-warning border-0 small mb-3">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Maklumat Setiausaha belum direkodkan di Tab B (Senarai AJK).
                                    </div>
                                @elseif(!$adalahBaharu)
                                    <div class="p-3 bg-light rounded-3 border mb-3 small">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <i class="fa-solid fa-circle-check text-success fa-lg"></i>
                                            <div>
                                                <div class="fw-bold text-success mb-0.5">Pentadbir Surau Semasa Dikekalkan (Setiausaha Sama)</div>
                                                <div class="text-secondary"><strong>{{ $pentadbirSemasa?->name }}</strong> ({{ $pentadbirSemasa?->email }}) kekal bagi sesi {{ $sesi->label }}. Tiada serah tugas diperlukan.</div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 bg-primary bg-opacity-10 border border-primary-subtle rounded-3 mb-3 small">
                                        <div class="d-flex align-items-start gap-2.5">
                                            <i class="fa-solid fa-arrows-rotate text-primary fa-lg mt-0.5"></i>
                                            <div>
                                                <div class="fw-bold text-primary mb-0.5">Serah Tugas Pentadbir Surau Baharu Dijadualkan</div>
                                                <div class="text-secondary">
                                                    Pelantikan Setiausaha baharu (<strong>{{ $calonNama }}</strong>{{ $calonEmelPapar ? ' — ' . $calonEmelPapar : '' }}) berbeza daripada pentadbir semasa (<strong>{{ $pentadbirSemasa?->name ?? '-' }}</strong>). Permintaan serah tugas dihantar selepas <strong>disahkan JAWI</strong>.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- Jadual Peralihan 5 Jawatan Utama --}}
                                <div class="table-responsive border rounded-3">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light text-secondary">
                                            <tr>
                                                <th class="ps-3 py-2.5">Jawatan Sistem</th>
                                                <th class="py-2.5">Pegawai Terdahulu</th>
                                                <th class="py-2.5">Pegawai Baharu ({{ $sesi->label }})</th>
                                                <th class="pe-3 py-2.5">Status Peralihan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($senaraiPeralihan as $row)
                                                <tr>
                                                    <td class="ps-3 py-2.5">
                                                        <div class="fw-bold text-dark">{{ $row['jawatan'] }}</div>
                                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $row['peranan'] }}</div>
                                                    </td>
                                                    <td class="py-2.5">
                                                        @if(!empty($row['lama_nama']))
                                                            <div class="fw-semibold text-dark">{{ $row['lama_nama'] }}</div>
                                                            @if(!empty($row['lama_emel']))
                                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $row['lama_emel'] }}</div>
                                                            @endif
                                                        @else
                                                            <span class="text-muted fst-italic" style="font-size: 0.74rem;">Pelantikan pertama</span>
                                                        @endif
                                                    </td>
                                                    <td class="py-2.5">
                                                        @if(!empty($row['baharu_nama']))
                                                            <div class="fw-semibold text-dark">{{ $row['baharu_nama'] }}</div>
                                                            @if(!empty($row['baharu_emel']) || !empty($row['baharu_tel']))
                                                                <div class="text-muted" style="font-size: 0.72rem;">
                                                                    {{ $row['baharu_emel'] ?: 'Tiada e-mel' }}@if(!empty($row['baharu_tel'])) &bull; {{ $row['baharu_tel'] }}@endif
                                                                </div>
                                                            @endif
                                                        @else
                                                            <span class="text-danger fst-italic" style="font-size: 0.74rem;">Belum direkod di Tab B</span>
                                                        @endif
                                                    </td>
                                                    <td class="pe-3 py-2.5">
                                                        <span class="badge border {{ $row['status_kelas'] }} text-wrap text-start lh-sm py-1 px-2" style="font-size: 0.7rem;">
                                                            <i class="fa-solid {{ $row['status_ikon'] }} me-1"></i>{{ $row['status_label'] }}
                                                        </span>
                                                        @if(!empty($row['nota']))
                                                            <div class="text-muted mt-1" style="font-size: 0.71rem;">{{ $row['nota'] }}</div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @if($ajkTambahanSistem->isNotEmpty())
                                    <div class="mt-3 p-2.5 bg-light rounded-2 border small text-secondary">
                                        <i class="fa-solid fa-user-check text-primary me-1"></i>
                                        <strong>Pengguna Sistem Tambahan (AJK Pilihan):</strong>
                                        {{ $ajkTambahanSistem->map(fn ($a) => $a->nama . ' (' . $a->jawatan . ')')->implode(', ') }}.
                                    </div>
                                @endif

                                <div class="mt-3 text-muted" style="font-size: 0.76rem; line-height: 1.5;">
                                    <i class="fa-solid fa-circle-info me-1 text-primary"></i>
                                    Calon baharu bagi 5 jawatan utama sistem perlu log masuk dan klik <strong>Setuju Terima</strong> di halaman Serah Tugas selepas disahkan JAWI; akses penyandang terdahulu akan dinyahaktif secara automatik selepas diterima.
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>

            {{-- Borang Asing di Luar Borang Dokumen untuk Mengelakkan Isu Nested Form --}}
            <form action="{{ route('surau.agm.keputusan.jana_laporan_kewangan', $mesyuarat) }}" method="POST" id="formJanaLaporanKewangan" style="display: none;">
                @csrf
            </form>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- SIDE PANEL KANAN STICKY (col-lg-4): 3 TAB KORPORAT                --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4" id="hantar">
            <div class="position-sticky" style="top: 1.25rem;">
                <div class="agm-corp-card overflow-hidden">
                    <div class="p-2.5 border-bottom bg-white">
                        <ul class="nav nav-pills nav-fill agm-side-tabs" id="tabPanelKananKeputusan" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-hantar-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-hantar"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-hantar"
                                        aria-selected="true">
                                    <i class="fa-solid fa-paper-plane"></i>
                                    <span>Hantar</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-mesyuarat-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-mesyuarat"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-mesyuarat"
                                        aria-selected="false">
                                    <i class="fa-solid fa-calendar-check"></i>
                                    <span>Info</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link d-inline-flex align-items-center justify-content-center gap-1.5 w-100"
                                        id="side-pautan-btn"
                                        data-bs-toggle="tab"
                                        data-bs-target="#side-pautan"
                                        type="button"
                                        role="tab"
                                        aria-controls="side-pautan"
                                        aria-selected="false">
                                    <i class="fa-solid fa-link"></i>
                                    <span>Pautan</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="tabPanelKananKeputusanContent">
                        {{-- TAB KANAN 1: SEMAKAN & HANTAR PENGESAHAN JAWI --}}
                        <div class="tab-pane fade show active p-3 small" id="side-hantar" role="tabpanel" aria-labelledby="side-hantar-btn">
                            <div class="d-flex justify-content-between align-items-center pb-2 mb-2.5 border-bottom">
                                <span class="fw-bold text-dark">Senarai Semak Pengesahan</span>
                                <span class="badge {{ empty($kekurangan) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size: 0.68rem;">
                                    {{ empty($kekurangan) ? 'Lengkap' : count($kekurangan) . ' Belum' }}
                                </span>
                            </div>

                            <div class="d-flex flex-column gap-1.5 mb-3">
                                <div class="check-side-item btn-tukar-tab-keputusan" data-target-tab="{{ $bil1 ? '#tab-dokumen-btn' : '#tab-minit-btn' }}">
                                    <span><i class="fa-solid fa-file-lines text-primary me-1.5"></i>Minit Mesyuarat (PDF)</span>
                                    <i class="fa-solid {{ $minitLengkap ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-warning' }}"></i>
                                </div>

                                @if($perluKewangan)
                                    <div class="check-side-item btn-tukar-tab-keputusan" data-target-tab="{{ $bil1 ? '#tab-dokumen-btn' : '#tab-kewangan-btn' }}">
                                        <span><i class="fa-solid fa-file-invoice-dollar text-success me-1.5"></i>Laporan Kewangan ({{ $tahunKewangan }})</span>
                                        <i class="fa-solid {{ $kewanganLengkap ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-warning' }}"></i>
                                    </div>
                                @endif

                                @if($bil1)
                                    <div class="check-side-item btn-tukar-tab-keputusan" data-target-tab="#tab-ajk-btn">
                                        <span><i class="fa-solid fa-sitemap text-primary me-1.5"></i>Senarai AJK ({{ $ajkSesi->count() }})</span>
                                        <i class="fa-solid {{ $ajkAda ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-warning' }}"></i>
                                    </div>
                                    <div class="check-side-item btn-tukar-tab-keputusan" data-target-tab="#tab-pentadbir-btn">
                                        <span><i class="fa-solid fa-user-shield text-primary me-1.5"></i>Peralihan 5 Pegawai</span>
                                        <i class="fa-solid {{ $setiausaha ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-warning' }}"></i>
                                    </div>
                                @endif
                            </div>

                            @if($mesyuarat->bolehHantarPengesahan())
                                @if($kekurangan)
                                    <div class="p-2.5 rounded-3 border bg-danger bg-opacity-10 border-danger-subtle text-danger mb-3" style="font-size: 0.76rem;">
                                        <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Perlu Dilengkapkan:</div>
                                        <ul class="mb-0 ps-3">
                                            @foreach($kekurangan as $k)<li>{{ $k }}</li>@endforeach
                                        </ul>
                                    </div>
                                @else
                                    <div class="p-2.5 rounded-3 border bg-success bg-opacity-10 border-success-subtle text-secondary mb-3" style="font-size: 0.76rem; line-height: 1.45;">
                                        <div class="fw-bold text-success mb-0.5"><i class="fa-solid fa-circle-check me-1"></i>Sedia untuk Dihantar</div>
                                        @if($mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN')
                                            Hanya item yang dibetulkan akan disemak semula oleh JAWI.
                                        @else
                                            Maklumat tidak boleh diubah semasa dalam semakan Pentadbir JAWI.
                                        @endif
                                    </div>
                                @endif

                                <form action="{{ route('surau.agm.pengesahan.hantar', $mesyuarat) }}" method="POST" class="form-sahkan d-grid"
                                      data-tajuk="Hantar untuk Pengesahan JAWI?" data-teks="Maklumat yang dihantar tidak boleh diubah sehingga JAWI membuat keputusan.">
                                    @csrf
                                    <button type="submit" class="btn btn-success fw-bold py-2 shadow-sm" {{ $kekurangan ? 'disabled' : '' }}>
                                        <i class="fa-solid fa-paper-plane me-1.5"></i>
                                        {{ $mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN' ? 'Hantar Semula ke JAWI' : 'Hantar untuk Pengesahan JAWI' }}
                                    </button>
                                </form>
                            @elseif($mesyuarat->status_pengesahan)
                                <div class="d-grid">
                                    <a href="{{ route('surau.agm.pengesahan.index', $mesyuarat) }}" class="btn btn-primary btn-sm fw-bold py-2 shadow-sm">
                                        <i class="fa-solid fa-stamp me-1"></i> Lihat Status Pengesahan JAWI
                                    </a>
                                </div>
                            @endif
                        </div>

                        {{-- TAB KANAN 2: INFO MESYUARAT --}}
                        <div class="tab-pane fade p-3 small" id="side-mesyuarat" role="tabpanel" aria-labelledby="side-mesyuarat-btn">
                            <div class="fw-bold text-dark pb-2 mb-2 border-bottom">Maklumat Mesyuarat</div>
                            <div class="mb-3">
                                <div class="meta-kv-row">
                                    <span class="text-muted">Sesi Penggal</span>
                                    <strong class="font-monospace text-dark">{{ $sesi->label }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted">Bilangan</span>
                                    <strong class="text-dark">Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }})</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted">Tarikh</span>
                                    <strong class="text-dark text-end">{{ $mesyuarat->tarikhMelayu() }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted">Masa</span>
                                    <strong class="text-dark tabular-nums">{{ $mesyuarat->masaMelayu() }}</strong>
                                </div>
                                <div class="meta-kv-row">
                                    <span class="text-muted">Lokasi</span>
                                    <strong class="text-dark text-end">{{ $mesyuarat->lokasi }}</strong>
                                </div>
                                @if($perluKewangan)
                                    <div class="meta-kv-row">
                                        <span class="text-muted">Tahun Kewangan</span>
                                        <strong class="text-primary tabular-nums">{{ $tahunKewangan }}</strong>
                                    </div>
                                @endif
                            </div>
                            <div class="d-grid">
                                <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="btn btn-light border btn-sm fw-semibold">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Kehadiran
                                </a>
                            </div>
                        </div>

                        {{-- TAB KANAN 3: PAUTAN NAVIGASI AGM --}}
                        <div class="tab-pane fade small" id="side-pautan" role="tabpanel" aria-labelledby="side-pautan-btn">
                            <div class="list-group list-group-flush rounded-bottom">
                                <a href="{{ route('surau.agm.edit', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-calendar-pen text-primary me-2"></i>1. Butiran Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('surau.agm.jemputan.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-envelope-open-text text-primary me-2"></i>2. Jemputan Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('surau.agm.kehadiran.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-clipboard-user text-primary me-2"></i>3. Kehadiran Mesyuarat</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                @if($mesyuarat->status_pengesahan)
                                    <a href="{{ route('surau.agm.pengesahan.index', $mesyuarat) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                        <span><i class="fa-solid fa-stamp text-primary me-2"></i>5. Status Pengesahan JAWI</span>
                                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                @endif
                                <a href="{{ route('surau.agm.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-people-roof text-primary me-2"></i>Senarai Mesyuarat AGM</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                                <a href="{{ route('dashboard') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5 px-3">
                                    <span><i class="fa-solid fa-gauge-high text-secondary me-2"></i>Kembali ke Dashboard</span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const esc = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    // ── Tukar Tab Pantas (dari Kad KPI / Senarai Semak / Notis Kuiri) ──
    const aktifkanTab = (selector) => {
        const tabBtn = selector ? document.querySelector(selector) : null;
        if (tabBtn && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            document.getElementById('tabKeputusanUtama')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    document.querySelectorAll('.btn-tukar-tab-keputusan').forEach((el) => {
        el.addEventListener('click', function () {
            aktifkanTab(this.dataset.targetTab);
        });
    });

    // Sokong hash URL (#ajk, #pentadbir, #dokumen, #hantar)
    const hash = window.location.hash;
    if (hash === '#ajk') aktifkanTab('#tab-ajk-btn');
    else if (hash === '#pentadbir') aktifkanTab('#tab-pentadbir-btn');
    else if (hash === '#dokumen') aktifkanTab('{{ $bil1 ? '#tab-dokumen-btn' : '#tab-minit-btn' }}');

    const sahkan = (title, html, teruskan) => {
        if (typeof Swal === 'undefined') { if (confirm(title)) teruskan(); return; }
        Swal.fire({
            icon: 'question',
            title,
            html,
            showCancelButton: true,
            confirmButtonText: 'Ya, Teruskan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#1e40af',
            reverseButtons: true
        }).then(r => { if (r.isConfirmed) teruskan(); });
    };

    document.querySelectorAll('.form-sahkan').forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            sahkan(form.dataset.tajuk, esc(form.dataset.teks), () => {
                const btn = form.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('opacity-75', 'disabled');
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menghantar...';
                }
                form.submit();
            });
        });
    });

    const formPentadbir = document.getElementById('formPentadbir');
    formPentadbir?.addEventListener('submit', (e) => {
        e.preventDefault();
        const pilihan = formPentadbir.querySelector('input[name="calon"]:checked');
        if (!pilihan) return;
        if (pilihan.value === 'KEKAL') {
            sahkan('Kekalkan Pentadbir Surau?', 'Pilihan untuk mengekalkan Pentadbir Surau semasa akan disimpan.', () => formPentadbir.submit());
        } else {
            sahkan('Pilih Pentadbir Surau Baharu?',
                `<strong>${esc(pilihan.dataset.label)}</strong> (${esc(pilihan.dataset.emel)}) akan disimpan sebagai calon Pentadbir Surau.<br>`
                + '<span class="small">Permintaan serah tugas hanya dihantar kepada calon selepas JAWI mengesahkan keputusan mesyuarat.</span><br>'
                + (pilihan.dataset.berdaftar === '1'
                    ? '<span class="small">E-mel ini sudah berdaftar. Calon hanya perlu log masuk dan menerima serah tugas.</span>'
                    : '<span class="small">Akaun baharu akan dicipta untuk calon selepas disahkan JAWI.</span>'),
                () => formPentadbir.submit());
        }
    });

    window.sahkanJanaLaporan = function() {
        if (typeof Swal === 'undefined') {
            if (confirm('Jana dan muat naik laporan kewangan diaudit (PDF)?')) {
                document.getElementById('formJanaLaporanKewangan')?.submit();
            }
            return;
        }

        Swal.fire({
            title: 'Muat Naik Laporan Kewangan Diaudit?',
            html: 'Sistem akan menjana fail PDF Laporan Kewangan Rasmi bagi tahun <strong>{{ $mesyuarat->tahunKewangan() }}</strong> lengkap dengan:<br><br>' +
                  '<ul class="text-start small text-secondary ps-4 mb-2">' +
                  '<li><strong>Muka Surat Utama:</strong> Penyata Pendapatan &amp; Perbelanjaan berserta <strong>4 Tandatangan Pegawai</strong> (Baris 1: Bendahari &amp; Pengerusi; Baris 2: Pemeriksa 1 &amp; 2).</li>' +
                  '<li><strong>Lampiran 1:</strong> Senarai terperinci pendapatan mengikut kategori.</li>' +
                  '<li><strong>Lampiran 2:</strong> Senarai terperinci perbelanjaan mengikut kategori.</li>' +
                  '<li><strong>Lampiran 3:</strong> Rekod penyata bank{{ ($ringkasanKewangan['jumlah_bulan_wajib_bank'] ?? 0) > 0 ? ' (' . $ringkasanKewangan['jumlah_bulan_wajib_bank'] . ' bulan aktif)' : '' }}.</li>' +
                  '</ul>' +
                  '<span class="small text-muted">Fail ini akan disimpan secara automatik sebagai Laporan Kewangan Mesyuarat Agung Tahunan Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) surau anda.</span>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa-solid fa-file-pdf me-1"></i> Ya, Jana &amp; Muat Naik',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Sedang Menjana PDF...',
                    html: 'Sila tunggu sebentar sementara sistem menjana dokumen PDF laporan kewangan diaudit lengkap.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                document.getElementById('formJanaLaporanKewangan')?.submit();
            }
        });
    };
});
</script>

@endsection
