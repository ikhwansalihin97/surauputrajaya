@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

    {{-- HERO BANNER KORPORAT --}}
    <div class="hero-welcome-card p-4 mb-4 shadow-sm">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 position-relative">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                     style="width: 52px; height: 52px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3);">
                    <i class="fa-solid fa-database fa-xl"></i>
                </div>
                <div>
                    <div class="badge bg-white bg-opacity-25 text-white mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                        <i class="fa-solid fa-shield-halved me-1"></i> PENTADBIR SISTEM · DATA INDUK
                    </div>
                    <h4 class="fw-bold mb-0 text-white">Penyelenggaraan Jadual Rujukan</h4>
                    <small class="text-white-50">
                        Urus rekod rujukan utama sistem: Masjid / Kariah, Agensi, Bahagian / Jabatan, dan Peranan Sistem.
                    </small>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if($tab === 'masjid')
                    <button type="button" class="btn btn-light fw-bold px-3 py-2 shadow-sm rounded-2 text-primary btn-add-masjid"
                            data-bs-toggle="modal" data-bs-target="#modalMasjid" style="font-size: 0.83rem;">
                        <i class="fa-solid fa-plus me-1"></i> Tambah Masjid / Kariah
                    </button>
                @elseif($tab === 'agensi')
                    <button type="button" class="btn btn-light fw-bold px-3 py-2 shadow-sm rounded-2 text-primary btn-add-agensi"
                            data-bs-toggle="modal" data-bs-target="#modalAgensi" style="font-size: 0.83rem;">
                        <i class="fa-solid fa-plus me-1"></i> Tambah Agensi
                    </button>
                @elseif($tab === 'jabatan')
                    <button type="button" class="btn btn-light fw-bold px-3 py-2 shadow-sm rounded-2 text-primary btn-add-jabatan"
                            data-bs-toggle="modal" data-bs-target="#modalJabatan" style="font-size: 0.83rem;">
                        <i class="fa-solid fa-plus me-1"></i> Tambah Bahagian / Jabatan
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-3 alert-dismissible fade show small">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-3 alert-dismissible fade show small">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3 small">
            <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Sila semak maklumat yang dimasukkan:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- KAD UTAMA BERTAB --}}
    <div class="card border shadow-sm rounded-3 bg-white" style="border-color: #e2e8f0 !important;">
        <div class="card-header bg-white px-3 pt-3 pb-0 border-bottom">
            <ul class="nav nav-tabs border-bottom-0 gap-1" role="tablist">
                <li class="nav-item">
                    <a href="{{ route('admin.rujukan.index', ['tab' => 'masjid']) }}"
                       class="nav-link fw-semibold small px-3 py-2 {{ $tab === 'masjid' ? 'active text-primary border-bottom-0' : 'text-secondary' }}">
                        <i class="fa-solid fa-mosque me-1"></i> Masjid / Kariah
                        <span class="badge rounded-pill ms-1 {{ $tab === 'masjid' ? 'bg-primary text-white' : 'bg-light text-secondary border' }}">{{ $counts['masjid'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.rujukan.index', ['tab' => 'agensi']) }}"
                       class="nav-link fw-semibold small px-3 py-2 {{ $tab === 'agensi' ? 'active text-primary border-bottom-0' : 'text-secondary' }}">
                        <i class="fa-solid fa-building-columns me-1"></i> Agensi
                        <span class="badge rounded-pill ms-1 {{ $tab === 'agensi' ? 'bg-primary text-white' : 'bg-light text-secondary border' }}">{{ $counts['agensi'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.rujukan.index', ['tab' => 'jabatan']) }}"
                       class="nav-link fw-semibold small px-3 py-2 {{ $tab === 'jabatan' ? 'active text-primary border-bottom-0' : 'text-secondary' }}">
                        <i class="fa-solid fa-sitemap me-1"></i> Bahagian / Jabatan
                        <span class="badge rounded-pill ms-1 {{ $tab === 'jabatan' ? 'bg-primary text-white' : 'bg-light text-secondary border' }}">{{ $counts['jabatan'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.rujukan.index', ['tab' => 'peranan']) }}"
                       class="nav-link fw-semibold small px-3 py-2 {{ $tab === 'peranan' ? 'active text-primary border-bottom-0' : 'text-secondary' }}">
                        <i class="fa-solid fa-user-shield me-1"></i> Peranan Sistem
                        <span class="badge rounded-pill ms-1 {{ $tab === 'peranan' ? 'bg-primary text-white' : 'bg-light text-secondary border' }}">{{ $counts['peranan'] }}</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body p-3 p-md-4">

            {{-- BAR CARIAN & TAPIS (Untuk Masjid, Agensi, Jabatan) --}}
            @if($tab !== 'peranan')
                <form action="{{ route('admin.rujukan.index') }}" method="GET" class="row g-2 align-items-end mb-3 p-3 rounded-3 bg-light border">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="{{ $tab === 'jabatan' ? 'col-md-4' : 'col-md-6' }}">
                        <label class="form-label small fw-bold text-muted mb-1">Carian</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" name="search" value="{{ $search }}" class="form-control"
                                   placeholder="{{ $tab === 'masjid' ? 'Cari nama masjid, alamat atau telefon...' : 'Cari kod, nama atau keterangan...' }}">
                        </div>
                    </div>

                    @if($tab === 'jabatan')
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted mb-1">Agensi Induk</label>
                            <select name="agency_id" class="form-select form-select-sm">
                                <option value="">-- Semua Agensi --</option>
                                @foreach($allAgencies as $ag)
                                    <option value="{{ $ag->id }}" {{ (string) $agencyFilter === (string) $ag->id ? 'selected' : '' }}>
                                        {{ $ag->code }} — {{ $ag->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">-- Semua Status --</option>
                            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>AKTIF</option>
                            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>NYAHAKTIF</option>
                        </select>
                    </div>

                    <div class="{{ $tab === 'jabatan' ? 'col-md-2' : 'col-md-3' }} d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold" style="background-color: #1e40af; border-color: #1e40af;">
                            <i class="fa-solid fa-filter me-1"></i> Tapis
                        </button>
                        <a href="{{ route('admin.rujukan.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-secondary w-100">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    </div>
                </form>
            @endif

            {{-- ===========================================================
                 TAB 1: MASJID / KARIAH
                 =========================================================== --}}
            @if($tab === 'masjid')
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary text-uppercase">
                            <tr>
                                <th class="ps-3" style="width: 50px;">Bil.</th>
                                <th>Nama Masjid / Kariah</th>
                                <th>Alamat &amp; Telefon</th>
                                <th class="text-center">Rekod Berkait</th>
                                <th class="text-center" style="width: 110px;">Status</th>
                                <th class="text-center pe-3" style="width: 120px;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($masjids as $idx => $m)
                                <tr class="{{ !$m->is_active ? 'bg-light text-muted' : '' }}">
                                    <td class="ps-3 font-monospace fw-bold text-secondary">{{ $idx + 1 }}</td>
                                    <td class="fw-semibold text-dark">{{ $m->nama_masjid }}</td>
                                    <td>
                                        <div class="text-secondary">{{ $m->alamat ?: '—' }}</div>
                                        @if($m->no_tel)
                                            <div class="text-muted mt-1"><i class="fa-solid fa-phone fa-xs me-1"></i>{{ $m->no_tel }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border me-1">{{ $m->suraus_count }} Surau</span>
                                        <span class="badge bg-light text-secondary border me-1">{{ $m->applications_count }} Permohonan</span>
                                        <span class="badge bg-light text-primary border">{{ $m->users_count }} Pegawai</span>
                                    </td>
                                    <td class="text-center">
                                        @if($m->is_active)
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">AKTIF</span>
                                        @else
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">NYAHAKTIF</span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-3">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-edit-masjid"
                                                    data-action="{{ route('admin.rujukan.masjid.update', $m) }}"
                                                    data-nama="{{ $m->nama_masjid }}"
                                                    data-alamat="{{ $m->alamat }}"
                                                    data-tel="{{ $m->no_tel }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalMasjid"
                                                    title="Kemaskini Masjid">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <form action="{{ route('admin.rujukan.masjid.toggle', $m) }}" method="POST"
                                                  onsubmit="return confirm('Adakah anda pasti mahu menukar status Masjid ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="btn btn-sm {{ $m->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                        title="{{ $m->is_active ? 'Nyahaktifkan' : 'Aktifkan' }}">
                                                    <i class="fa-solid {{ $m->is_active ? 'fa-ban' : 'fa-circle-check' }}"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Tiada rekod Masjid / Kariah ditemui.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            {{-- ===========================================================
                 TAB 2: AGENSI
                 =========================================================== --}}
            @elseif($tab === 'agensi')
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary text-uppercase">
                            <tr>
                                <th class="ps-3" style="width: 50px;">Bil.</th>
                                <th style="width: 120px;">Kod</th>
                                <th>Nama Agensi &amp; Keterangan</th>
                                <th class="text-center">Rekod Berkait</th>
                                <th class="text-center" style="width: 110px;">Status</th>
                                <th class="text-center pe-3" style="width: 120px;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($agencies as $idx => $a)
                                <tr class="{{ !$a->is_active ? 'bg-light text-muted' : '' }}">
                                    <td class="ps-3 font-monospace fw-bold text-secondary">{{ $idx + 1 }}</td>
                                    <td>
                                        <span class="badge font-monospace fw-bold" style="background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;">
                                            {{ $a->code }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $a->name }}</div>
                                        @if($a->description)
                                            <div class="text-muted">{{ $a->description }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border me-1">{{ $a->departments_count }} Bahagian</span>
                                        <span class="badge bg-light text-primary border">{{ $a->users_count }} Pengguna</span>
                                    </td>
                                    <td class="text-center">
                                        @if($a->is_active)
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">AKTIF</span>
                                        @else
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">NYAHAKTIF</span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-3">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-edit-agensi"
                                                    data-action="{{ route('admin.rujukan.agensi.update', $a) }}"
                                                    data-code="{{ $a->code }}"
                                                    data-name="{{ $a->name }}"
                                                    data-description="{{ $a->description }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalAgensi"
                                                    title="Kemaskini Agensi">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <form action="{{ route('admin.rujukan.agensi.toggle', $a) }}" method="POST"
                                                  onsubmit="return confirm('Adakah anda pasti mahu menukar status Agensi ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="btn btn-sm {{ $a->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                        title="{{ $a->is_active ? 'Nyahaktifkan' : 'Aktifkan' }}">
                                                    <i class="fa-solid {{ $a->is_active ? 'fa-ban' : 'fa-circle-check' }}"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Tiada rekod Agensi ditemui.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            {{-- ===========================================================
                 TAB 3: BAHAGIAN / JABATAN
                 =========================================================== --}}
            @elseif($tab === 'jabatan')
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary text-uppercase">
                            <tr>
                                <th class="ps-3" style="width: 50px;">Bil.</th>
                                <th>Agensi Induk</th>
                                <th style="width: 110px;">Kod</th>
                                <th>Nama Bahagian / Jabatan</th>
                                <th class="text-center">Pengguna</th>
                                <th class="text-center" style="width: 110px;">Status</th>
                                <th class="text-center pe-3" style="width: 120px;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($departments as $idx => $d)
                                <tr class="{{ !$d->is_active ? 'bg-light text-muted' : '' }}">
                                    <td class="ps-3 font-monospace fw-bold text-secondary">{{ $idx + 1 }}</td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $d->agency?->name ?? '—' }}</span>
                                        @if($d->agency?->code)
                                            <div class="text-muted font-monospace" style="font-size: 0.72rem;">{{ $d->agency->code }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge font-monospace fw-bold" style="background-color: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd;">
                                            {{ $d->code }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $d->name }}</div>
                                        @if($d->description)
                                            <div class="text-muted">{{ $d->description }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-primary border">{{ $d->users_count }} Pengguna</span>
                                    </td>
                                    <td class="text-center">
                                        @if($d->is_active)
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">AKTIF</span>
                                        @else
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">NYAHAKTIF</span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-3">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-edit-jabatan"
                                                    data-action="{{ route('admin.rujukan.jabatan.update', $d) }}"
                                                    data-agency-id="{{ $d->agency_id }}"
                                                    data-code="{{ $d->code }}"
                                                    data-name="{{ $d->name }}"
                                                    data-description="{{ $d->description }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalJabatan"
                                                    title="Kemaskini Bahagian">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <form action="{{ route('admin.rujukan.jabatan.toggle', $d) }}" method="POST"
                                                  onsubmit="return confirm('Adakah anda pasti mahu menukar status Bahagian ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="btn btn-sm {{ $d->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                        title="{{ $d->is_active ? 'Nyahaktifkan' : 'Aktifkan' }}">
                                                    <i class="fa-solid {{ $d->is_active ? 'fa-ban' : 'fa-circle-check' }}"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Tiada rekod Bahagian / Jabatan ditemui.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            {{-- ===========================================================
                 TAB 4: PERANAN SISTEM (SLUGS DILINDUNGI)
                 =========================================================== --}}
            @else
                <div class="alert py-2 px-3 mb-3 small rounded-3" style="background-color: #eff6ff; border: 1px solid #dbeafe; color: #1e3a8a;">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Kunci kod (<code>slug</code>) peranan sistem dikunci bagi menjamin keselamatan kawalan akses (RBAC). Anda boleh mengemaskini <strong>nama paparan</strong> sahaja.
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary text-uppercase">
                            <tr>
                                <th class="ps-3" style="width: 50px;">Bil.</th>
                                <th style="width: 160px;">Kod Peranan (Slug)</th>
                                <th>Nama Paparan Peranan</th>
                                <th class="text-center" style="width: 140px;">Pengguna Aktif</th>
                                <th class="text-center pe-3" style="width: 110px;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $idx => $r)
                                <tr>
                                    <td class="ps-3 font-monospace fw-bold text-secondary">{{ $idx + 1 }}</td>
                                    <td>
                                        <code class="px-2 py-1 rounded bg-light border text-primary fw-bold">{{ $r->slug }}</code>
                                    </td>
                                    <td class="fw-semibold text-dark">{{ $r->name }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-primary border px-2 py-1">{{ $r->users_count }} Pengguna</span>
                                    </td>
                                    <td class="text-center pe-3">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary btn-edit-peranan"
                                                data-action="{{ route('admin.rujukan.peranan.update', $r) }}"
                                                data-slug="{{ $r->slug }}"
                                                data-name="{{ $r->name }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalPeranan"
                                                title="Kemaskini Nama Paparan">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Tiada rekod Peranan ditemui.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 1: MASJID / KARIAH
     ===================================================================== --}}
<div class="modal fade" id="modalMasjid" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3 overflow-hidden">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e3a8a, #0284c7);">
                <h6 class="modal-title fw-bold" id="modalMasjidTitle"><i class="fa-solid fa-mosque me-2"></i>Tambah Masjid / Kariah</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formMasjid" action="{{ route('admin.rujukan.masjid.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_method" id="masjidMethod" value="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Masjid / Kariah <span class="text-danger">*</span></label>
                        <input type="text" name="nama_masjid" id="inputMasjidNama" class="form-control form-control-sm" required placeholder="Contoh: Masjid Putra, Presint 1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="alamat" id="inputMasjidAlamat" rows="3" class="form-control form-control-sm" placeholder="Alamat rasmi masjid..."></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">No. Telefon Pejabat</label>
                        <input type="text" name="no_tel" id="inputMasjidTel" class="form-control form-control-sm" placeholder="Contoh: 03-8888 5678">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3" style="background-color: #1e40af; border-color: #1e40af;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 2: AGENSI
     ===================================================================== --}}
<div class="modal fade" id="modalAgensi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3 overflow-hidden">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e3a8a, #0284c7);">
                <h6 class="modal-title fw-bold" id="modalAgensiTitle"><i class="fa-solid fa-building-columns me-2"></i>Tambah Agensi</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAgensi" action="{{ route('admin.rujukan.agensi.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_method" id="agensiMethod" value="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kod Agensi <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="inputAgensiCode" class="form-control form-control-sm text-uppercase font-monospace" required placeholder="Contoh: JAWI">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Agensi <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="inputAgensiName" class="form-control form-control-sm" required placeholder="Contoh: Jabatan Agama Islam Wilayah Persekutuan">
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <textarea name="description" id="inputAgensiDesc" rows="2" class="form-control form-control-sm" placeholder="Keterangan ringkas (pilihan)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3" style="background-color: #1e40af; border-color: #1e40af;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 3: BAHAGIAN / JABATAN
     ===================================================================== --}}
<div class="modal fade" id="modalJabatan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3 overflow-hidden">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e3a8a, #0284c7);">
                <h6 class="modal-title fw-bold" id="modalJabatanTitle"><i class="fa-solid fa-sitemap me-2"></i>Tambah Bahagian / Jabatan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formJabatan" action="{{ route('admin.rujukan.jabatan.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_method" id="jabatanMethod" value="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Agensi Induk <span class="text-danger">*</span></label>
                        <select name="agency_id" id="inputJabatanAgency" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Agensi --</option>
                            @foreach($allAgencies as $ag)
                                <option value="{{ $ag->id }}">{{ $ag->code }} — {{ $ag->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kod Bahagian <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="inputJabatanCode" class="form-control form-control-sm text-uppercase font-monospace" required placeholder="Contoh: BPM">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Bahagian / Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="inputJabatanName" class="form-control form-control-sm" required placeholder="Contoh: Bahagian Pengurusan Masjid">
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <textarea name="description" id="inputJabatanDesc" rows="2" class="form-control form-control-sm" placeholder="Keterangan ringkas (pilihan)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3" style="background-color: #1e40af; border-color: #1e40af;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 4: PERANAN SISTEM
     ===================================================================== --}}
<div class="modal fade" id="modalPeranan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3 overflow-hidden">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e3a8a, #0284c7);">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-user-shield me-2"></i>Kemaskini Nama Peranan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formPeranan" action="#" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kod Peranan (Slug)</label>
                        <input type="text" id="inputPerananSlug" class="form-control form-control-sm font-monospace bg-light" readonly>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Nama Paparan Peranan <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="inputPerananName" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3" style="background-color: #1e40af; border-color: #1e40af;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Kemaskini
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Masjid Modal
    document.querySelectorAll('.btn-add-masjid').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalMasjidTitle').innerHTML = '<i class="fa-solid fa-mosque me-2"></i>Tambah Masjid / Kariah';
            document.getElementById('formMasjid').action = @json(route('admin.rujukan.masjid.store'));
            document.getElementById('masjidMethod').value = 'POST';
            document.getElementById('inputMasjidNama').value = '';
            document.getElementById('inputMasjidAlamat').value = '';
            document.getElementById('inputMasjidTel').value = '';
        });
    });
    document.querySelectorAll('.btn-edit-masjid').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalMasjidTitle').innerHTML = '<i class="fa-solid fa-mosque me-2"></i>Kemaskini Masjid / Kariah';
            document.getElementById('formMasjid').action = this.dataset.action;
            document.getElementById('masjidMethod').value = 'PUT';
            document.getElementById('inputMasjidNama').value = this.dataset.nama || '';
            document.getElementById('inputMasjidAlamat').value = this.dataset.alamat || '';
            document.getElementById('inputMasjidTel').value = this.dataset.tel || '';
        });
    });

    // Agensi Modal
    document.querySelectorAll('.btn-add-agensi').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalAgensiTitle').innerHTML = '<i class="fa-solid fa-building-columns me-2"></i>Tambah Agensi';
            document.getElementById('formAgensi').action = @json(route('admin.rujukan.agensi.store'));
            document.getElementById('agensiMethod').value = 'POST';
            document.getElementById('inputAgensiCode').value = '';
            document.getElementById('inputAgensiName').value = '';
            document.getElementById('inputAgensiDesc').value = '';
        });
    });
    document.querySelectorAll('.btn-edit-agensi').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalAgensiTitle').innerHTML = '<i class="fa-solid fa-building-columns me-2"></i>Kemaskini Agensi';
            document.getElementById('formAgensi').action = this.dataset.action;
            document.getElementById('agensiMethod').value = 'PUT';
            document.getElementById('inputAgensiCode').value = this.dataset.code || '';
            document.getElementById('inputAgensiName').value = this.dataset.name || '';
            document.getElementById('inputAgensiDesc').value = this.dataset.description || '';
        });
    });

    // Jabatan Modal
    document.querySelectorAll('.btn-add-jabatan').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalJabatanTitle').innerHTML = '<i class="fa-solid fa-sitemap me-2"></i>Tambah Bahagian / Jabatan';
            document.getElementById('formJabatan').action = @json(route('admin.rujukan.jabatan.store'));
            document.getElementById('jabatanMethod').value = 'POST';
            document.getElementById('inputJabatanAgency').value = '';
            document.getElementById('inputJabatanCode').value = '';
            document.getElementById('inputJabatanName').value = '';
            document.getElementById('inputJabatanDesc').value = '';
        });
    });
    document.querySelectorAll('.btn-edit-jabatan').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalJabatanTitle').innerHTML = '<i class="fa-solid fa-sitemap me-2"></i>Kemaskini Bahagian / Jabatan';
            document.getElementById('formJabatan').action = this.dataset.action;
            document.getElementById('jabatanMethod').value = 'PUT';
            document.getElementById('inputJabatanAgency').value = this.dataset.agencyId || '';
            document.getElementById('inputJabatanCode').value = this.dataset.code || '';
            document.getElementById('inputJabatanName').value = this.dataset.name || '';
            document.getElementById('inputJabatanDesc').value = this.dataset.description || '';
        });
    });

    // Peranan Modal
    document.querySelectorAll('.btn-edit-peranan').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('formPeranan').action = this.dataset.action;
            document.getElementById('inputPerananSlug').value = this.dataset.slug || '';
            document.getElementById('inputPerananName').value = this.dataset.name || '';
        });
    });
});
</script>
@endsection
