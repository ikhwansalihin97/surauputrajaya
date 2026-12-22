<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Kehadiran AGM &mdash; {{ $surau->nama_surau }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(160deg, #eff6ff 0%, #f8fafc 55%, #f0fdf4 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1e293b;
        }
        .qr-shell {
            max-width: 520px;
            margin: 0 auto;
        }
        .qr-hero {
            background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%);
            color: #ffffff;
            border-radius: 1rem 1rem 0 0;
        }
        .qr-card {
            border: 1px solid #dbeafe;
            border-radius: 1rem;
            box-shadow: 0 12px 30px rgba(30, 58, 138, 0.08);
            overflow: hidden;
            background: #ffffff;
        }
        .form-control-lg {
            font-size: 1.05rem;
            padding: 0.78rem 1rem;
            border-radius: 0.7rem;
        }
        .btn-daftar {
            padding: 0.85rem 1.25rem;
            font-size: 1.05rem;
            border-radius: 0.75rem;
            background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
            border: none;
        }
        .btn-daftar:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
        }
    </style>
</head>
<body class="py-4 px-3">

<div class="qr-shell">
    <div class="qr-card">
        {{-- HEADER --}}
        <div class="qr-hero p-4 text-center">
            <div class="badge bg-white bg-opacity-25 text-white px-3 py-1 mb-2" style="font-size:0.72rem; letter-spacing:0.06em;">
                <i class="fa-solid fa-mosque me-1"></i> PENDAFTARAN KEHADIRAN AGM
            </div>
            <h4 class="fw-bold mb-1">{{ $surau->nama_surau }}</h4>
            <div class="small text-white-50">
                Mesyuarat Agung Tahunan Bil. {{ $mesyuarat->bilangan }} ({{ $mesyuarat->tahun }}) &bull; Sesi {{ $mesyuarat->sesi->label }}
            </div>
        </div>

        <div class="p-4">
            {{-- MAKLUMAT RINGKAS MESYUARAT --}}
            <div class="bg-light border rounded-3 p-3 mb-4 small">
                <div class="d-flex align-items-center mb-1.5">
                    <i class="fa-regular fa-calendar text-primary me-2" style="width:18px;"></i>
                    <strong>{{ $mesyuarat->tarikhMelayu() }}</strong>
                </div>
                <div class="d-flex align-items-center mb-1.5">
                    <i class="fa-regular fa-clock text-primary me-2" style="width:18px;"></i>
                    <span>{{ $mesyuarat->masaMelayu() }}</span>
                </div>
                <div class="d-flex align-items-start">
                    <i class="fa-solid fa-location-dot text-primary me-2 mt-1" style="width:18px;"></i>
                    <span>{{ $mesyuarat->lokasi }}</span>
                </div>
            </div>

            {{-- KEJAYAAN PENDAFTARAN --}}
            @if(session('registered_name'))
                <div class="text-center py-3">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width:72px;height:72px;">
                        <i class="fa-solid fa-circle-check fa-3x"></i>
                    </div>
                    <h5 class="fw-bold text-success mb-2">Kehadiran Berjaya Direkodkan!</h5>
                    <p class="mb-1">Terima kasih, <strong class="text-dark">{{ session('registered_name') }}</strong>.</p>
                    <p class="small text-muted mb-4">
                        Kehadiran anda telah direkodkan secara terus ke dalam sistem pada {{ session('registered_time') }}.
                    </p>
                    <a href="{{ route('agm.kehadiran.awam.show', ['token' => $token]) }}" class="btn btn-outline-primary fw-semibold px-4 rounded-3">
                        <i class="fa-solid fa-user-plus me-1"></i> Daftar Ahli Keluarga / Hadirin Lain
                    </a>
                </div>
            @elseif(session('already_registered'))
                <div class="alert alert-info border-0 rounded-3 p-3 mb-4 text-center">
                    <i class="fa-solid fa-circle-check fa-2x text-info mb-2 d-block"></i>
                    <div class="fw-bold mb-1">Kehadiran Telah Direkodkan Sebelum Ini</div>
                    <div class="small">Rekod kehadiran bagi <strong>{{ session('already_registered') }}</strong> sudah wujud dalam senarai kehadiran mesyuarat ini.</div>
                </div>
                <div class="d-grid">
                    <a href="{{ route('agm.kehadiran.awam.show', ['token' => $token]) }}" class="btn btn-outline-primary fw-semibold rounded-3">
                        <i class="fa-solid fa-rotate-left me-1"></i> Daftar Nama Lain
                    </a>
                </div>
            @elseif(!$terbuka)
                <div class="text-center py-4">
                    <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary d-inline-flex align-items-center justify-content-center mb-3" style="width:68px;height:68px;">
                        <i class="fa-solid fa-lock fa-2x"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Pendaftaran Kehadiran Ditutup</h5>
                    <p class="small text-muted mb-0">
                        Maaf, pendaftaran kehadiran melalui Kod QR bagi mesyuarat ini tidak lagi dibuka. Sila hubungi Setiausaha Surau sekiranya memerlukan bantuan.
                    </p>
                </div>
            @else
                @if(session('error'))
                    <div class="alert alert-danger border-0 small mb-3">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
                    </div>
                @endif

                <form action="{{ route('agm.kehadiran.awam.store', ['token' => $token]) }}" method="POST" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="inputNama" class="form-label fw-bold">
                            Nama Penuh <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="nama"
                               id="inputNama"
                               value="{{ old('nama') }}"
                               class="form-control form-control-lg @error('nama') is-invalid @enderror"
                               placeholder="Contoh: Haji Ahmad bin Ali"
                               autocomplete="name"
                               required
                               autofocus>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Sila masukkan nama penuh seperti dalam Kad Pengenalan.</div>
                    </div>

                    <div class="mb-4">
                        <label for="inputEmail" class="form-label fw-bold">
                            Alamat E-mel <span class="text-muted fw-normal">(Pilihan)</span>
                        </label>
                        <input type="email"
                               name="email"
                               id="inputEmail"
                               value="{{ old('email') }}"
                               class="form-control form-control-lg @error('email') is-invalid @enderror"
                               placeholder="Biarkan kosong jika tiada e-mel"
                               autocomplete="email">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-daftar fw-bold shadow-sm">
                            <i class="fa-solid fa-check-to-slot me-2"></i> Sahkan Kehadiran Saya
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="text-center text-muted mt-3" style="font-size:0.75rem;">
        Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya
    </div>
</div>

</body>
</html>
