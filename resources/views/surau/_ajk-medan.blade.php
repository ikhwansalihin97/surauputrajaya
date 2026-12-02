@php
    $wajibMedan = $required ?? true;
    $jw = $jawatan ?? ($row['jawatan'] ?? 'AJK');
    $isWajibUser = in_array($jw, ['Pengerusi', 'Setiausaha', 'Bendahari', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira']);
    $perananSistem = match($jw) {
        'Pengerusi' => 'Pengerusi Surau',
        'Setiausaha' => 'Pentadbir Surau',
        'Bendahari' => 'Bendahari Surau',
        'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira' => 'Pemeriksa Kira-Kira 1',
        'Pemeriksa Kira-Kira 2' => 'Pemeriksa Kira-Kira 2',
        default => null,
    };
    $isUserChecked = $isWajibUser || !empty($row['is_system_user']);
    $checkboxId = 'chk_' . str_replace(['[', ']'], ['_', ''], $prefix);
    $checkboxAlamatId = 'chk_alamat_' . str_replace(['[', ']'], ['_', ''], $prefix);
    $senaraiKehadiran = $senaraiKehadiran ?? collect();
    $adaKehadiran = $senaraiKehadiran->isNotEmpty();
    $namaSemasa = trim((string) ($row['nama'] ?? ''));
    $alamatSurauDefault = $alamatSurauDefault ?? '';

    // Alamat: default kepada alamat surau jika belum diisi
    $alamatSemasa = trim((string) ($row['alamat'] ?? ''));
    $isAlamatSamaSurau = empty($alamatSemasa) || (!empty($alamatSurauDefault) && $alamatSemasa === $alamatSurauDefault);
    $nilaiAlamat = empty($alamatSemasa) ? $alamatSurauDefault : $alamatSemasa;
@endphp
<div class="row g-2">
    <div class="col-md-5">
        <label class="form-label small fw-semibold mb-1">
            Nama Penuh @if($wajibMedan)<span class="text-danger">*</span>@endif
            @if($adaKehadiran)
                <span class="text-primary fw-normal" style="font-size:0.75rem;">(Senarai Kehadiran)</span>
            @endif
        </label>
        @if($adaKehadiran)
            <select name="{{ $prefix }}[nama]" class="form-select form-select-sm ajk-nama-select" {{ $wajibMedan ? 'required' : '' }}>
                <option value="" data-ic="" data-tel="" data-alamat="" data-email="">-- Pilih Nama dari Senarai Kehadiran --</option>
                @if($namaSemasa && !$senaraiKehadiran->contains('nama', $namaSemasa))
                    <option value="{{ $namaSemasa }}"
                            selected
                            data-ic="{{ preg_replace('/\D+/', '', (string) ($row['ic_no'] ?? '')) }}"
                            data-tel="{{ preg_replace('/\D+/', '', (string) ($row['no_tel'] ?? '')) }}"
                            data-alamat="{{ $nilaiAlamat }}"
                            data-email="{{ $row['email'] ?? '' }}">{{ $namaSemasa }} (Sedia Ada)</option>
                @endif
                @foreach($senaraiKehadiran as $k)
                    @php
                        $samaSemasa = ($namaSemasa === $k->nama);
                        $optIc = ($k->profil_ic ?? '') !== '' ? $k->profil_ic : ($samaSemasa ? preg_replace('/\D+/', '', (string) ($row['ic_no'] ?? '')) : '');
                        $optTel = ($k->profil_tel ?? '') !== '' ? $k->profil_tel : ($samaSemasa ? preg_replace('/\D+/', '', (string) ($row['no_tel'] ?? '')) : '');
                        $optAlamat = ($k->profil_alamat ?? '') !== '' ? $k->profil_alamat : ($samaSemasa ? $nilaiAlamat : '');
                        $optEmail = ($k->profil_email ?? $k->email ?? '') !== '' ? ($k->profil_email ?? $k->email) : ($samaSemasa ? ($row['email'] ?? '') : '');
                    @endphp
                    <option value="{{ $k->nama }}"
                            data-ic="{{ $optIc }}"
                            data-tel="{{ $optTel }}"
                            data-alamat="{{ $optAlamat }}"
                            data-email="{{ $optEmail }}"
                            {{ $samaSemasa ? 'selected' : '' }}>
                        {{ $k->nama }}{{ $k->email ? ' (' . $k->email . ')' : '' }}
                    </option>
                @endforeach
            </select>
        @else
            <input type="text" name="{{ $prefix }}[nama]" class="form-control form-control-sm" value="{{ $row['nama'] }}" {{ $wajibMedan ? 'required' : '' }}>
        @endif
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold mb-1">No. K/P @if($wajibMedan)<span class="text-danger">*</span>@endif</label>
        <input type="text" name="{{ $prefix }}[ic_no]" inputmode="numeric" pattern="[0-9]{12}" minlength="12" maxlength="12" data-digits-only class="form-control form-control-sm" value="{{ $row['ic_no'] }}" {{ $wajibMedan ? 'required' : '' }}>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold mb-1">No. Telefon @if($wajibMedan)<span class="text-danger">*</span>@endif</label>
        <input type="text" name="{{ $prefix }}[no_tel]" inputmode="numeric" pattern="[0-9]*" data-digits-only class="form-control form-control-sm" value="{{ $row['no_tel'] }}" {{ $wajibMedan ? 'required' : '' }}>
    </div>
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label small fw-semibold mb-0">Alamat</label>
            @if(!empty($alamatSurauDefault))
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input chk-alamat-surau" type="checkbox" id="{{ $checkboxAlamatId }}" {{ $isAlamatSamaSurau ? 'checked' : '' }} style="cursor:pointer;">
                    <label class="form-check-label text-muted small" for="{{ $checkboxAlamatId }}" style="font-size:0.75rem; cursor:pointer;">
                        <i class="fa-solid fa-mosque me-1 text-primary"></i>Sama alamat surau
                    </label>
                </div>
            @endif
        </div>
        <div class="input-group input-group-sm">
            <input type="text" name="{{ $prefix }}[alamat]" class="form-control form-control-sm input-alamat"
                   value="{{ $nilaiAlamat }}"
                   data-alamat-surau="{{ $alamatSurauDefault }}"
                   placeholder="Alamat AJK"
                   {{ $isAlamatSamaSurau && !empty($alamatSurauDefault) ? 'readonly' : '' }}
                   style="{{ $isAlamatSamaSurau && !empty($alamatSurauDefault) ? 'background-color:#f8fafc;' : '' }}">
            @if(!empty($alamatSurauDefault))
                <button type="button" class="btn btn-outline-secondary btn-tukar-alamat" title="{{ $isAlamatSamaSurau ? 'Klik untuk kemaskini alamat berbeza' : 'Reset ke alamat surau' }}">
                    <i class="fa-solid {{ $isAlamatSamaSurau ? 'fa-pen-to-square' : 'fa-rotate-left' }}"></i>
                </button>
            @endif
        </div>
        @if(!empty($alamatSurauDefault))
            <div class="form-text mt-1 text-muted nota-alamat {{ $isAlamatSamaSurau ? '' : 'd-none' }}" style="font-size:0.72rem;">
                <i class="fa-solid fa-circle-check me-1 text-success"></i>Menggunakan alamat rasmi surau. Nyah-tanda kotak atau klik ikon untuk kemaskini jika alamat berbeza.
            </div>
        @endif
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold mb-1">E-mel</label>
        <input type="email" name="{{ $prefix }}[email]" class="form-control form-control-sm" value="{{ $row['email'] }}">
    </div>
    <div class="col-12 mt-2 pt-2 border-top">
        <div class="form-check form-check-inline small">
            @if($isWajibUser)
                <input class="form-check-input" type="checkbox" id="{{ $checkboxId }}" checked disabled>
                <input type="hidden" name="{{ $prefix }}[is_system_user]" value="1">
                <label class="form-check-label fw-bold text-primary" for="{{ $checkboxId }}">
                    <i class="fa-solid fa-user-check me-1"></i>
                    Daftar Sebagai Pengguna Berdaftar Sistem &mdash; 
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle ms-1">
                        Peranan: {{ $perananSistem }}
                    </span>
                    <span class="text-danger fw-normal ms-1">(Wajib: {{ $jw === 'Setiausaha' ? 'Pentadbir Surau' : 'Kelulusan & pengauditan kewangan' }})</span>
                </label>
            @else
                <input class="form-check-input" type="checkbox" name="{{ $prefix }}[is_system_user]" value="1" id="{{ $checkboxId }}" {{ $isUserChecked ? 'checked' : '' }}>
                <label class="form-check-label text-secondary fw-semibold" for="{{ $checkboxId }}">
                    <i class="fa-solid fa-user-plus me-1"></i>
                    Daftar Sebagai Pengguna Berdaftar Sistem (Pilihan)
                </label>
            @endif
        </div>
    </div>
</div>
