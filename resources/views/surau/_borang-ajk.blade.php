{{--
    Borang senarai AJK (jawatan utama + AJK pilihan) bagi sesi AGM semasa.
    Dikongsi oleh halaman Maklumat Jawatankuasa dan langkah Keputusan Mesyuarat (Bil. 1).
    Parameter: $surau, $kembali (pilihan: URL dalaman selepas simpan), $kembaliUrl (pilihan: butang Kembali)
--}}
@php
    $wajib   = \App\Models\SurauCommittee::JAWATAN_WAJIB;
    $maksAjk = \App\Models\SurauCommittee::MAKS_AJK;
    $kosong  = ['nama' => '', 'ic_no' => '', 'alamat' => '', 'no_tel' => '', 'email' => ''];
    $medan   = array_keys($kosong);
    $senaraiKehadiran = $senaraiKehadiran ?? collect();
    $adaKehadiran = $senaraiKehadiran->isNotEmpty();
    $alamatSurauDefault = collect(preg_split('/\r\n|\r|\n/', (string) ($surau->alamat_surau ?: $surau->alamat_surat)))
        ->map(fn ($l) => trim($l, " \t,"))
        ->filter()
        ->implode(', ');

    if (old('utama')) {
        // Selepas ralat pengesahan: isi semula daripada input lama
        $utama = collect($wajib)->mapWithKeys(fn ($j, $i) => [$j => array_merge($kosong, old("utama.$i", []))])->all();
        $ajk   = array_values(old('ajk', []));
        $pemeriksa = [
            array_merge($kosong, old('pemeriksa.0', [])),
            array_merge($kosong, old('pemeriksa.1', [])),
        ];
    } else {
        // Rekod semasa: seorang bagi setiap jawatan utama, selebihnya sebagai AJK
        // Termasuk Pentadbir Surau jika belum tersenarai sebagai AJK
        $baki  = $surau->committeesForForm();
        $utama = [];
        foreach ($wajib as $jawatan) {
            $idx = $baki->search(fn ($c) => $c['jawatan'] === $jawatan);
            $utama[$jawatan] = $idx !== false ? $baki->pull($idx) : $kosong;
        }

        // Pemeriksa Kira-Kira (2 Orang)
        $pemeriksa = [];
        foreach (['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2'] as $pIdx => $pJawatan) {
            $idx = $baki->search(fn ($c) => $c['jawatan'] === $pJawatan || ($c['jawatan'] === 'Pemeriksa Kira-Kira' && !in_array($c, $pemeriksa, true)));
            $pemeriksa[$pIdx] = $idx !== false ? $baki->pull($idx) : $kosong;
        }

        $ajk = $baki->filter(fn ($c) => !in_array($c['jawatan'], ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira'], true))->values()->take($maksAjk)->all();
    }

    $ikon = [
        'Pengerusi'          => 'fa-user-tie',
        'Timbalan Pengerusi' => 'fa-user-group',
        'Setiausaha'         => 'fa-file-signature',
        'Bendahari'          => 'fa-coins',
    ];
@endphp

    <form action="{{ route('surau.jawatankuasa.update') }}" method="POST" id="formAjk" novalidate>
        @csrf
        @method('PUT')
        @if(!empty($kembali))
            <input type="hidden" name="kembali" value="{{ $kembali }}">
        @endif

        @if($adaKehadiran)
            <div class="alert alert-primary bg-primary bg-opacity-10 border border-primary-subtle rounded-3 p-3 mb-4 small d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-clipboard-user me-3 text-primary fs-4 flex-shrink-0"></i>
                    <div>
                        <strong class="text-primary">Pemilihan AJK Berdasarkan Kehadiran:</strong>
                        Hanya individu yang hadir sahaja boleh dilantik sebagai AJK. Seorang individu hanya boleh memegang satu (1) jawatan sahaja.
                    </div>
                </div>
                <span class="badge bg-primary px-3 py-2 flex-shrink-0"><i class="fa-solid fa-users me-1"></i>{{ $senaraiKehadiran->count() }} Orang Hadir</span>
            </div>
        @endif

        {{-- ── A. JAWATAN UTAMA (WAJIB) ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3" style="border-bottom:2px solid #eff6ff;">
                <div class="fw-bold"><i class="fa-solid fa-user-shield me-2 text-primary"></i>A. Jawatan Utama</div>
                <div class="small text-muted mt-1">Wajib diisi: Pengerusi, Timbalan Pengerusi, Setiausaha dan Bendahari.</div>
            </div>
            <div class="card-body p-3 p-md-4">
                @foreach($wajib as $i => $jawatan)
                    @php $row = $utama[$jawatan]; @endphp
                    <div class="border rounded-3 p-3 mb-3 ajk-row" style="border-left:4px solid #1e40af !important;">
                        <div class="mb-2">
                            <span class="badge bg-primary ajk-bil"><i class="fa-solid {{ $ikon[$jawatan] }} me-1"></i>{{ $jawatan }}</span>
                        </div>
                        @include('surau._ajk-medan', ['prefix' => "utama[$i]", 'row' => $row, 'jawatan' => $jawatan, 'senaraiKehadiran' => $senaraiKehadiran, 'alamatSurauDefault' => $alamatSurauDefault])
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ── B. AHLI JAWATANKUASA (PILIHAN, MAKS 8) ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-start gap-2" style="border-bottom:2px solid #eff6ff;">
                <div>
                    <div class="fw-bold"><i class="fa-solid fa-users me-2 text-primary"></i>B. Ahli Jawatankuasa (AJK)</div>
                    <div class="small text-muted mt-1">Pilihan. Maksimum {{ $maksAjk }} orang &mdash; <span id="kiraanAjk">{{ count($ajk) }}</span>/{{ $maksAjk }} diisi.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold flex-shrink-0" id="btnTambahAjk">
                    <i class="fa-solid fa-user-plus me-1"></i> Tambah AJK
                </button>
            </div>
            <div class="card-body p-3 p-md-4">
                <div id="senaraiAjk">
                    @foreach($ajk as $i => $row)
                        <div class="border rounded-3 p-3 mb-3 ajk-row ajk-biasa bg-light-subtle">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-secondary-subtle text-secondary-emphasis ajk-bil">AJK {{ $i + 1 }}</span>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-buang-ajk" title="Buang AJK">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                            @include('surau._ajk-medan', ['prefix' => "ajk[$i]", 'row' => array_merge($kosong, $row), 'jawatan' => 'AJK', 'senaraiKehadiran' => $senaraiKehadiran, 'alamatSurauDefault' => $alamatSurauDefault])
                        </div>
                    @endforeach
                </div>
                <div id="tiadaAjk" class="text-center text-muted small py-3 {{ count($ajk) ? 'd-none' : '' }}">
                    <i class="fa-solid fa-users-slash me-1"></i> Tiada AJK tambahan. Klik <strong>Tambah AJK</strong> untuk menambah.
                </div>
            </div>
        </div>

        {{-- ── C. PEMERIKSA KIRA-KIRA (2 ORANG) ── --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3" style="border-bottom:2px solid #eff6ff;">
                <div class="fw-bold"><i class="fa-solid fa-calculator me-2 text-primary"></i>C. Pemeriksa Kira-Kira (2 Orang)</div>
                <div class="small text-muted mt-1">Dua (2) orang Pemeriksa Kira-Kira yang dilantik dalam Mesyuarat Agung untuk memeriksa akaun dan penyata kewangan surau.</div>
            </div>
            <div class="card-body p-3 p-md-4">
                @foreach(['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2'] as $i => $jawatanPkr)
                    @php $rowPkr = $pemeriksa[$i] ?? $kosong; @endphp
                    <div class="border rounded-3 p-3 mb-3 ajk-row bg-light-subtle" style="border-left:4px solid #0284c7 !important;">
                        <div class="mb-2">
                            <span class="badge bg-info text-white ajk-bil"><i class="fa-solid fa-calculator me-1"></i>{{ $jawatanPkr }}</span>
                        </div>
                        @include('surau._ajk-medan', ['prefix' => "pemeriksa[$i]", 'row' => $rowPkr, 'required' => false, 'jawatan' => $jawatanPkr, 'senaraiKehadiran' => $senaraiKehadiran, 'alamatSurauDefault' => $alamatSurauDefault])
                    </div>
                @endforeach
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mb-4">
            @if(!empty($kembaliUrl))
                <a href="{{ $kembaliUrl }}" class="btn btn-light border fw-semibold px-4">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                </a>
            @endif
            <button type="submit" class="btn btn-primary fw-bold px-4">
                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Senarai Jawatankuasa & Pemeriksa Kira-Kira
            </button>
        </div>
    </form>

{{-- Templat baris AJK baharu --}}
<template id="templatAjk">
    <div class="border rounded-3 p-3 mb-3 ajk-row ajk-biasa bg-light-subtle">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-secondary-subtle text-secondary-emphasis ajk-bil">AJK</span>
            <button type="button" class="btn btn-sm btn-outline-danger btn-buang-ajk" title="Buang AJK">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
        @include('surau._ajk-medan', ['prefix' => 'ajk[__i__]', 'row' => $kosong, 'jawatan' => 'AJK', 'senaraiKehadiran' => $senaraiKehadiran, 'alamatSurauDefault' => $alamatSurauDefault])
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const MAKS = {{ $maksAjk }};
    const form = document.getElementById('formAjk');
    const senarai = document.getElementById('senaraiAjk');
    const btnTambah = document.getElementById('btnTambahAjk');
    const kiraan = document.getElementById('kiraanAjk');
    const tiada = document.getElementById('tiadaAjk');
    const templat = document.getElementById('templatAjk');

    // Pengurusan pilihan unik nama dari kehadiran (1 individu = 1 jawatan sahaja)
    const kemaskiniPilihanNama = () => {
        const selects = Array.from(form.querySelectorAll('.ajk-nama-select'));
        if (!selects.length) return;

        // Kumpul semua nama yang telah dipilih pada masa ini
        const namaDipilih = new Map();
        selects.forEach(s => {
            const val = (s.value || '').trim();
            if (val) {
                namaDipilih.set(val, (namaDipilih.get(val) || 0) + 1);
            }
        });

        // Tapis pilihan dalam setiap dropdown
        selects.forEach(s => {
            const currentVal = (s.value || '').trim();
            Array.from(s.options).forEach(opt => {
                const optVal = (opt.value || '').trim();
                if (!optVal) return; // Langkau placeholder

                const isSelectedElsewhere = (optVal !== currentVal) && (namaDipilih.get(optVal) || 0) > 0;
                opt.disabled = isSelectedElsewhere;
                opt.hidden = isSelectedElsewhere;
                opt.style.display = isSelectedElsewhere ? 'none' : '';
            });
        });
    };

    const selaraskanPaparanAlamat = (col, isSamaSurau, focusInput = false, alamatKhusus = null) => {
        if (!col) return;
        const input = col.querySelector('.input-alamat');
        const btn = col.querySelector('.btn-tukar-alamat');
        const nota = col.querySelector('.nota-alamat');
        const alamatSurau = input ? (input.dataset.alamatSurau || '') : '';

        if (isSamaSurau) {
            if (input) {
                input.value = alamatSurau;
                input.readOnly = alamatSurau !== '';
                input.style.backgroundColor = alamatSurau !== '' ? '#f8fafc' : '';
            }
            if (btn) {
                btn.innerHTML = '<i class="fa-solid fa-pen-to-square"></i>';
                btn.title = 'Klik untuk kemaskini alamat berbeza';
            }
            if (nota) nota.classList.remove('d-none');
        } else {
            if (input) {
                if (alamatKhusus !== null) {
                    input.value = alamatKhusus;
                }
                input.readOnly = false;
                input.style.backgroundColor = '';
                if (focusInput) input.focus();
            }
            if (btn) {
                btn.innerHTML = '<i class="fa-solid fa-rotate-left"></i>';
                btn.title = 'Reset ke alamat surau';
            }
            if (nota) nota.classList.add('d-none');
        }
    };

    // Kemaskini semua maklumat baris apabila nama dipilih/ditukar dari senarai kehadiran
    form.addEventListener('change', (e) => {
        if (e.target.matches('.ajk-nama-select')) {
            const select = e.target;
            const opt = select.options[select.selectedIndex];
            const row = select.closest('.ajk-row');
            if (row) {
                const ic = ((opt ? opt.dataset.ic : '') || '').replace(/\D+/g, '');
                const tel = ((opt ? opt.dataset.tel : '') || '').replace(/\D+/g, '');
                const email = (opt ? opt.dataset.email : '') || '';
                const alamat = ((opt ? opt.dataset.alamat : '') || '').trim();

                const icInput = row.querySelector('input[name$="[ic_no]"]');
                const telInput = row.querySelector('input[name$="[no_tel]"]');
                const emailInput = row.querySelector('input[type="email"]');
                const alamatInput = row.querySelector('.input-alamat');
                const alamatCol = alamatInput ? alamatInput.closest('.col-md-8') : null;
                const chkAlamat = alamatCol ? alamatCol.querySelector('.chk-alamat-surau') : null;

                if (icInput) icInput.value = ic;
                if (telInput) telInput.value = tel;
                if (emailInput) emailInput.value = email;

                if (alamatInput) {
                    const alamatSurau = (alamatInput.dataset.alamatSurau || '').trim();
                    const gunaAlamatSurau = alamatSurau !== '' && (alamat === '' || alamat === alamatSurau);

                    if (chkAlamat) {
                        chkAlamat.checked = gunaAlamatSurau;
                    }
                    selaraskanPaparanAlamat(alamatCol, gunaAlamatSurau, false, gunaAlamatSurau ? null : alamat);
                }
            }
            kemaskiniPilihanNama();
        }

        // Pengendalian alamat sama seperti alamat surau vs alamat berbeza
        if (e.target.matches('.chk-alamat-surau')) {
            const chk = e.target;
            const col = chk.closest('.col-md-8');
            selaraskanPaparanAlamat(col, chk.checked, !chk.checked, chk.checked ? null : '');
        }
    });

    // Butang ikon pensel / reset alamat
    form.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-tukar-alamat');
        if (!btn) return;
        const col = btn.closest('.col-md-8');
        if (!col) return;
        const chk = col.querySelector('.chk-alamat-surau');
        if (chk) {
            chk.checked = !chk.checked;
            chk.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    // Nombor semula baris AJK dan nama medan (ajk[0][nama], ajk[1][nama], ...)
    const susunSemula = () => {
        const rows = senarai.querySelectorAll('.ajk-biasa');
        rows.forEach((row, i) => {
            row.querySelector('.ajk-bil').textContent = 'AJK ' + (i + 1);
            row.querySelectorAll('[name]').forEach(el => {
                el.name = el.name.replace(/^ajk\[[^\]]*\]/, `ajk[${i}]`);
            });
            row.querySelectorAll('input[type="checkbox"]').forEach(el => {
                if (el.id && el.id.includes('_is_system_user')) {
                    el.id = `chk_ajk_${i}_is_system_user`;
                }
                if (el.classList.contains('chk-alamat-surau')) {
                    el.id = `chk_alamat_ajk_${i}`;
                }
            });
            row.querySelectorAll('label.form-check-label').forEach(el => {
                if (el.htmlFor && el.htmlFor.includes('_is_system_user')) {
                    el.htmlFor = `chk_ajk_${i}_is_system_user`;
                }
                if (el.htmlFor && el.htmlFor.includes('chk_alamat_')) {
                    el.htmlFor = `chk_alamat_ajk_${i}`;
                }
            });
        });
        kiraan.textContent = rows.length;
        tiada.classList.toggle('d-none', rows.length > 0);
        btnTambah.disabled = rows.length >= MAKS;
        btnTambah.title = rows.length >= MAKS ? `Maksimum ${MAKS} AJK` : '';
        kemaskiniPilihanNama();
    };

    // Bersihkan nilai sedia ada (cth. No. K/P lama dengan tanda '-')
    const digitsOnly = (el) => { el.value = el.value.replace(/\D+/g, ''); };
    form.querySelectorAll('[data-digits-only]').forEach(digitsOnly);
    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-digits-only]')) digitsOnly(e.target);
    });

    btnTambah.addEventListener('click', () => {
        if (senarai.querySelectorAll('.ajk-biasa').length >= MAKS) return;
        const row = templat.content.firstElementChild.cloneNode(true);
        senarai.appendChild(row);
        susunSemula();
        row.querySelector('.ajk-nama-select, input')?.focus();
    });

    senarai.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-buang-ajk');
        if (!btn) return;
        btn.closest('.ajk-biasa').remove();
        susunSemula();
    });

    // Tanda medan yang ditolak oleh pelayan (cth. utama.0.nama -> utama[0][nama])
    @json($errors->keys()).forEach(key => {
        const parts = key.split('.');
        const name = parts[0] + parts.slice(1).map(p => `[${p}]`).join('');
        form.querySelectorAll(`[name="${name}"]`).forEach(el => el.classList.add('is-invalid'));
    });

    susunSemula();
    kemaskiniPilihanNama();
});
</script>

@include('surau._validasi-borang', ['formId' => 'formAjk'])
