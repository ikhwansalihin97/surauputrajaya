<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use App\Services\PengesahanAgmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Senarai Ahli Jawatankuasa (AJK) surau, dikemaskini terus oleh Pentadbir Surau.
 * Juga mengendalikan pendaftaran AJK penggal semasa (bawa ke hadapan) bagi Surau Sedia Ada
 * serta pertukaran surau aktif bagi pengguna yang mentadbir beberapa surau.
 */
class JawatankuasaController extends Controller
{
    public function edit(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi  = $surau->sesiSemasa();
        $bil1  = $sesi ? SurauAgmMesyuarat::where('agm_sesi_id', $sesi->id)->where('bilangan', 1)->first() : null;

        // Pilihan 3 (Surau Sedia Ada): borang pendaftaran AJK penggal semasa hanya dipaparkan sekali
        // (sebelum sesi pertama wujud, atau semasa pembetulan jika dipulangkan oleh JAWI).
        $modSediaAda = $surau->isSediaAda() && !$request->filled('sesi') && (
            !$sesi
            || ($bil1 && $bil1->isBawaKeHadapan() && $bil1->bolehHantarPengesahan())
        );

        if ($modSediaAda) {
            $tahunSemasa = now()->year;
            $pilihanPenggal = $this->pilihanPenggalSediaAda($tahunSemasa);
            $bil1?->load('pengesahanTerkini');
            $surau->load('committees');

            return view('surau.jawatankuasa-sedia-ada', compact(
                'surau',
                'sesi',
                'bil1',
                'tahunSemasa',
                'pilihanPenggal'
            ));
        }

        $sesi = $this->sesiSemasaAtauLencong($surau);
        if (!$sesi instanceof SurauAgmSesi) {
            return $sesi;
        }

        $bil1 = SurauAgmMesyuarat::where('agm_sesi_id', $sesi->id)->where('bilangan', 1)->first();

        // Sejarah: AJK sesi terdahulu (baca sahaja)
        if ($request->filled('sesi') && (int) $request->query('sesi') !== $sesi->id) {
            $surau->load('committees');
            $sesiList    = $surau->agmSesi()->get();
            $sesiDilihat = $surau->agmSesi()->with('committees')->findOrFail((int) $request->query('sesi'));
            $senaraiKehadiran = collect();

            return view('surau.jawatankuasa', compact('surau', 'sesi', 'sesiList', 'sesiDilihat', 'senaraiKehadiran', 'bil1'));
        }

        // Jika AGM Bil. 1 telah disahkan JAWI atau sedang menunggu semakan JAWI,
        // paparkan senarai AJK rasmi sesi semasa dalam mod baca sahaja beserta pautan surat pentauliahan.
        if ($bil1 && in_array($bil1->status_pengesahan, ['DISAHKAN', 'MENUNGGU'], true)) {
            $surau->load('committees');
            $sesiList    = $surau->agmSesi()->get();
            $sesiDilihat = $sesi->load('committees');
            $senaraiKehadiran = collect();

            return view('surau.jawatankuasa', compact('surau', 'sesi', 'sesiList', 'sesiDilihat', 'senaraiKehadiran', 'bil1'));
        }

        // Pelantikan dan pengemaskinian AJK sesi semasa (draf / kuiri) mesti melalui Mesyuarat AGM Bil. 1
        if ($bil1 && $bil1->kehadiran()->exists()) {
            return redirect()->route('surau.agm.keputusan.index', $bil1)
                ->with('info', 'Pelantikan dan pengemaskinian senarai AJK hendaklah diuruskan melalui Mesyuarat AGM Bil. 1 (Langkah Keputusan Mesyuarat).');
        }

        return redirect()->route('surau.agm.index')
            ->with('info', 'Pelantikan dan pengemaskinian senarai AJK hendaklah diuruskan melalui Mesyuarat AGM Bil. 1 (selepas kehadiran mesyuarat direkodkan).');
    }

    public function update(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi  = $this->sesiSemasaAtauLencong($surau);
        if (!$sesi instanceof SurauAgmSesi) {
            return $sesi;
        }

        // Senarai AJK sesi dikunci semasa menunggu / selepas disahkan JAWI (Keputusan Mesyuarat Bil. 1)
        $bil1 = SurauAgmMesyuarat::where('agm_sesi_id', $sesi->id)->where('bilangan', 1)->first();
        if ($bil1 && !$bil1->bolehUbah('ajk')) {
            return back()->with('error', $bil1->status_pengesahan === 'DISAHKAN'
                ? "Senarai AJK sesi {$sesi->label} telah disahkan oleh JAWI dan tidak boleh dikemaskini."
                : "Senarai AJK sesi {$sesi->label} sedang menunggu pengesahan JAWI dan tidak boleh dikemaskini.");
        }

        $wajib   = SurauCommittee::JAWATAN_WAJIB;
        $maksAjk = SurauCommittee::MAKS_AJK;

        $ahli = [
            'nama'   => ['required', 'string', 'max:255'],
            'ic_no'  => ['required', 'digits:12'],
            'no_tel' => ['required', 'regex:/^[0-9]+$/', 'max:30'],
            'alamat' => ['nullable', 'string'],
            'email'  => ['nullable', 'email', 'max:255'],
        ];

        $rules = [
            'utama'     => ['required', 'array', 'size:' . count($wajib)],
            'ajk'       => ['nullable', 'array', 'max:' . $maksAjk],
            'pemeriksa' => ['nullable', 'array', 'max:2'],
        ];
        foreach ($ahli as $field => $rule) {
            $rules["utama.*.$field"] = $rule;
            $rules["ajk.*.$field"]   = $rule;
        }
        // Setiap jawatan utama mesti ada (seorang bagi setiap jawatan)
        foreach (array_keys($wajib) as $i) {
            $rules["utama.$i"]      = ['required', 'array'];
            $rules["utama.$i.nama"] = $ahli['nama'];
        }

        // Validasi Pemeriksa Kira-Kira (jika diisi, pastikan nama, ic_no dan no_tel lengkap)
        if ($request->has('pemeriksa')) {
            foreach ($request->input('pemeriksa', []) as $i => $row) {
                if (!empty(trim($row['nama'] ?? '')) || !empty(trim($row['ic_no'] ?? '')) || !empty(trim($row['no_tel'] ?? ''))) {
                    $rules["pemeriksa.$i.nama"]   = ['required', 'string', 'max:255'];
                    $rules["pemeriksa.$i.ic_no"]  = ['required', 'digits:12'];
                    $rules["pemeriksa.$i.no_tel"] = ['required', 'regex:/^[0-9]+$/', 'max:30'];
                    $rules["pemeriksa.$i.alamat"] = ['nullable', 'string'];
                    $rules["pemeriksa.$i.email"]  = ['nullable', 'email', 'max:255'];
                }
            }
        }

        // Nama medan yang mudah difahami dalam mesej ralat (cth. "Nama Penuh Pengerusi")
        $label = ['nama' => 'Nama Penuh', 'ic_no' => 'No. K/P', 'no_tel' => 'No. Telefon', 'alamat' => 'Alamat', 'email' => 'E-mel'];
        $attributes = [];
        foreach ($wajib as $i => $jawatan) {
            $attributes["utama.$i"] = "Maklumat $jawatan";
            foreach ($label as $field => $text) {
                $attributes["utama.$i.$field"] = "$text $jawatan";
            }
        }
        foreach (array_keys((array) $request->input('ajk', [])) as $n => $i) {
            foreach ($label as $field => $text) {
                $attributes["ajk.$i.$field"] = "$text AJK " . ($n + 1);
            }
        }
        foreach ([0 => 'Pemeriksa Kira-Kira 1', 1 => 'Pemeriksa Kira-Kira 2'] as $i => $jawatanPkr) {
            $attributes["pemeriksa.$i"] = "Maklumat $jawatanPkr";
            foreach ($label as $field => $text) {
                $attributes["pemeriksa.$i.$field"] = "$text $jawatanPkr";
            }
        }

        $request->validate($rules, [
            'utama.required' => 'Maklumat Pengerusi, Timbalan Pengerusi, Setiausaha dan Bendahari wajib diisi.',
            'utama.size'     => 'Maklumat Pengerusi, Timbalan Pengerusi, Setiausaha dan Bendahari wajib diisi.',
            'ajk.max'        => "Maksimum {$maksAjk} Ahli Jawatankuasa sahaja dibenarkan.",
            'digits'         => ':attribute mestilah tepat 12 digit nombor sahaja.',
            'required'       => ':attribute wajib diisi.',
            'regex'          => ':attribute hanya boleh mengandungi nombor.',
            'email'          => ':attribute tidak sah.',
            'max'            => ':attribute terlalu panjang.',
        ], $attributes);

        $alamatSurauDefault = collect(preg_split('/\r\n|\r|\n/', (string) ($surau->alamat_surau ?: $surau->alamat_surat)))
            ->map(fn ($l) => trim($l, " \t,"))
            ->filter()
            ->implode(', ');

        $pick = fn (array $row, string $jawatan) => [
            'nama'           => trim($row['nama']),
            'ic_no'          => $row['ic_no'],
            'jawatan'        => $jawatan,
            'alamat'         => filled($row['alamat'] ?? null) ? trim($row['alamat']) : ($alamatSurauDefault ?: null),
            'no_tel'         => $row['no_tel'],
            'email'          => $row['email'] ?? null,
            'is_system_user' => !empty($row['is_system_user']) || in_array($jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira']),
        ];

        $pemeriksaRows = collect($request->input('pemeriksa', []))
            ->filter(fn ($row) => !empty(trim($row['nama'] ?? '')))
            ->map(fn ($row, $i) => $pick($row, (int) $i === 1 ? 'Pemeriksa Kira-Kira 2' : 'Pemeriksa Kira-Kira 1'));

        $rows = collect($wajib)
            ->map(fn ($jawatan, $i) => $pick($request->input("utama.$i"), $jawatan))
            ->concat(collect($request->input('ajk', []))->values()->map(fn ($row) => $pick($row, 'AJK')))
            ->concat($pemeriksaRows);

        // Semakan: Seorang individu hanya boleh memegang satu jawatan sahaja
        $senaraiNama = $rows->pluck('nama')->map(fn ($n) => trim($n))->filter();
        $duplikasiNama = $senaraiNama->duplicates()->unique();
        if ($duplikasiNama->isNotEmpty()) {
            return back()->withInput()->with('error', 'Seorang individu hanya boleh memegang satu (1) jawatan sahaja. Nama berulang: ' . $duplikasiNama->implode(', ') . '.');
        }

        $senaraiIc = $rows->pluck('ic_no')->map(fn ($ic) => trim($ic))->filter();
        $duplikasiIc = $senaraiIc->duplicates()->unique();
        if ($duplikasiIc->isNotEmpty()) {
            return back()->withInput()->with('error', 'No. K/P (' . $duplikasiIc->implode(', ') . ') didaftarkan untuk lebih daripada satu jawatan. Sila pastikan setiap AJK adalah individu yang berbeza.');
        }

        $senaraiEmel = $rows->pluck('email')->map(fn ($e) => strtolower(trim((string) $e)))->filter();
        $duplikasiEmel = $senaraiEmel->duplicates()->unique();
        if ($duplikasiEmel->isNotEmpty()) {
            return back()->withInput()->with('error', 'Alamat e-mel (' . $duplikasiEmel->implode(', ') . ') didaftarkan untuk lebih daripada satu jawatan. Sila pastikan setiap AJK menggunakan e-mel tersendiri.');
        }

        // Semakan: Elakkan pertindihan No. K/P <-> E-mel dengan akaun pengguna sedia ada dalam pangkalan data
        foreach ($rows as $row) {
            $ralatKonflik = \App\Models\User::semakKonflikIcEmel($row['ic_no'] ?? null, $row['email'] ?? null);
            if ($ralatKonflik !== null) {
                return back()->withInput()->with('error', "{$row['jawatan']} ({$row['nama']}): {$ralatKonflik}");
            }
        }

        // Semakan: Hanya yang hadir ke mesyuarat Bil. 1 boleh dilantik sebagai AJK
        if ($bil1 && $bil1->kehadiran()->exists()) {
            $kehadiranNama = $bil1->kehadiran()->pluck('nama')->map(fn ($n) => mb_strtolower(trim($n)))->all();
            $tidakHadir = $rows->reject(fn ($r) => in_array(mb_strtolower(trim($r['nama'])), $kehadiranNama, true))->pluck('nama')->filter();
            if ($tidakHadir->isNotEmpty()) {
                return back()->withInput()->with('error', 'Hanya individu yang hadir ke Mesyuarat Agung Tahunan sahaja boleh dilantik sebagai AJK. Nama tidak tersenarai dalam kehadiran: ' . $tidakHadir->implode(', ') . '.');
            }
        }

        // Hanya AJK sesi semasa diganti; AJK sesi terdahulu dikekalkan sebagai sejarah
        DB::transaction(function () use ($surau, $sesi, $rows) {
            SurauCommittee::where('surau_id', $surau->id)->where('agm_sesi_id', $sesi->id)->delete();
            foreach ($rows as $row) {
                $surau->semuaCommittees()->create($row + ['agm_sesi_id' => $sesi->id]);
            }
        });

        $bil1?->tandaDibetulkan('ajk');
        $bil1?->syncPentadbirDaripadaSetiausaha();

        activity()
            ->useLog('surau')
            ->causedBy(Auth::user())
            ->performedOn($surau)
            ->withProperties(['ajk' => $rows->map(fn ($r) => $r['nama'] . ' (' . $r['jawatan'] . ')')->all()])
            ->log("Senarai AJK surau '{$surau->nama_surau}' sesi {$sesi->label} telah dikemaskini ({$rows->count()} orang).");

        // Kembali ke halaman asal (cth. Keputusan Mesyuarat) jika ia laluan AGM dalaman
        $kembali = (string) $request->input('kembali', '');
        $bil1 = SurauAgmMesyuarat::where('agm_sesi_id', $sesi->id)->where('bilangan', 1)->first();
        $fallback = $bil1 ? route('surau.agm.keputusan.index', $bil1) : route('surau.agm.index');
        $sasaran = str_starts_with($kembali, url('/surau/agm/')) ? $kembali : $fallback;

        return redirect()->to($sasaran)
            ->with('success', "Senarai Ahli Jawatankuasa sesi {$sesi->label} telah berjaya dikemaskini.");
    }

    /**
     * Pendaftaran AJK Penggal Semasa (Bawa Ke Hadapan) bagi Surau Sedia Ada (Pilihan 3 + Cara A).
     * Mewujudkan rekod SurauAgmSesi + SurauAgmMesyuarat Bil. 1 (bawa ke hadapan) dan menghantarnya
     * terus ke aliran pengesahan JAWI sedia ada supaya akaun kewangan diaktifkan selepas disahkan.
     */
    public function storeSediaAda(Request $request, PengesahanAgmService $pengesahan)
    {
        $surau = $this->activeSurau();
        abort_unless($surau->isSediaAda(), 403, 'Ciri pendaftaran AJK penggal semasa hanya untuk surau sedia ada.');

        $sesiSedia = $surau->sesiSemasa();
        $bil1Sedia = $sesiSedia
            ? SurauAgmMesyuarat::where('agm_sesi_id', $sesiSedia->id)->where('bilangan', 1)->first()
            : null;

        if ($sesiSedia && !($bil1Sedia && $bil1Sedia->isBawaKeHadapan() && $bil1Sedia->bolehHantarPengesahan())) {
            return redirect()->route('surau.jawatankuasa.edit')
                ->with('info', 'Rekod penggal AJK semasa telah didaftarkan. Pelantikan AJK baharu hendaklah melalui Mesyuarat Agung Tahunan (AGM).');
        }

        $tahunSemasa = now()->year;
        $pilihanPenggal = $this->pilihanPenggalSediaAda($tahunSemasa);
        $wajib   = SurauCommittee::JAWATAN_WAJIB;
        $maksAjk = SurauCommittee::MAKS_AJK;

        $bil1Sedia?->load('pengesahanTerkini');
        $pdfDitolak = $bil1Sedia && $bil1Sedia->status_pengesahan === 'PERLU_PEMBETULAN'
            && $bil1Sedia->pengesahanTerkini?->status('minit') === 'DITOLAK';
        $wajibPdf = !$bil1Sedia || !$bil1Sedia->adaSuratPentauliahanLama() || $pdfDitolak;

        $ahli = [
            'nama'   => ['required', 'string', 'max:255'],
            'ic_no'  => ['required', 'digits:12'],
            'no_tel' => ['required', 'regex:/^[0-9]+$/', 'max:30'],
            'alamat' => ['nullable', 'string'],
            'email'  => ['nullable', 'email', 'max:255'],
        ];

        $rules = [
            'tahun_mula'                      => ['required', 'integer', Rule::in(array_keys($pilihanPenggal))],
            'agm_bil2_selesai_sebelum_sistem' => ['nullable', 'boolean'],
            'surat_pentauliahan_lama'         => [$wajibPdf ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'utama'                           => ['required', 'array', 'size:' . count($wajib)],
            'ajk'                             => ['nullable', 'array', 'max:' . $maksAjk],
            'pemeriksa'                       => ['required', 'array', 'size:2'],
        ];

        foreach ($ahli as $field => $rule) {
            $rules["utama.*.$field"]     = $rule;
            $rules["ajk.*.$field"]       = $rule;
            $rules["pemeriksa.*.$field"] = $rule;
        }

        // E-mel wajib untuk jawatan utama berakaun sistem (Pengerusi, Setiausaha, Bendahari) & kedua-dua Pemeriksa Kira-Kira
        foreach ($wajib as $i => $jawatan) {
            $rules["utama.$i"]      = ['required', 'array'];
            $rules["utama.$i.nama"] = $ahli['nama'];
            if (in_array($jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari'], true)) {
                $rules["utama.$i.email"] = ['required', 'email', 'max:255'];
            }
        }
        foreach ([0, 1] as $i) {
            $rules["pemeriksa.$i"]       = ['required', 'array'];
            $rules["pemeriksa.$i.email"] = ['required', 'email', 'max:255'];
        }

        $label = ['nama' => 'Nama Penuh', 'ic_no' => 'No. K/P', 'no_tel' => 'No. Telefon', 'alamat' => 'Alamat', 'email' => 'E-mel'];
        $attributes = [
            'tahun_mula'              => 'Tempoh Penggal Semasa',
            'surat_pentauliahan_lama' => 'Salinan Surat Pentauliahan AJK Sedia Ada (PDF)',
        ];
        foreach ($wajib as $i => $jawatan) {
            $attributes["utama.$i"] = "Maklumat $jawatan";
            foreach ($label as $field => $text) {
                $attributes["utama.$i.$field"] = "$text $jawatan";
            }
        }
        foreach (array_keys((array) $request->input('ajk', [])) as $n => $i) {
            foreach ($label as $field => $text) {
                $attributes["ajk.$i.$field"] = "$text AJK " . ($n + 1);
            }
        }
        foreach ([0 => 'Pemeriksa Kira-Kira 1', 1 => 'Pemeriksa Kira-Kira 2'] as $i => $jawatanPkr) {
            $attributes["pemeriksa.$i"] = "Maklumat $jawatanPkr";
            foreach ($label as $field => $text) {
                $attributes["pemeriksa.$i.$field"] = "$text $jawatanPkr";
            }
        }

        $validated = $request->validate($rules, [
            'tahun_mula.required'              => 'Sila pilih Tempoh Penggal AJK Semasa.',
            'tahun_mula.in'                    => 'Tempoh penggal yang dipilih tidak sah.',
            'surat_pentauliahan_lama.required' => 'Salinan Surat Pentauliahan AJK Sedia Ada (PDF) wajib dimuat naik.',
            'surat_pentauliahan_lama.mimes'    => 'Salinan Surat Pentauliahan AJK mestilah fail PDF sahaja.',
            'surat_pentauliahan_lama.max'      => 'Saiz fail Surat Pentauliahan tidak boleh melebihi 10MB.',
            'utama.required'                   => 'Maklumat Pengerusi, Timbalan Pengerusi, Setiausaha dan Bendahari wajib diisi.',
            'utama.size'                       => 'Maklumat Pengerusi, Timbalan Pengerusi, Setiausaha dan Bendahari wajib diisi.',
            'pemeriksa.required'               => 'Maklumat kedua-dua Pemeriksa Kira-Kira wajib diisi.',
            'pemeriksa.size'                   => 'Maklumat kedua-dua Pemeriksa Kira-Kira wajib diisi.',
            'ajk.max'                          => "Maksimum {$maksAjk} Ahli Jawatankuasa sahaja dibenarkan.",
            'digits'                           => ':attribute mestilah tepat 12 digit nombor sahaja.',
            'required'                         => ':attribute wajib diisi.',
            'regex'                            => ':attribute hanya boleh mengandungi nombor.',
            'email'                            => ':attribute tidak sah.',
            'max'                              => ':attribute terlalu panjang.',
        ], $attributes);

        $alamatSurauDefault = collect(preg_split('/\r\n|\r|\n/', (string) ($surau->alamat_surau ?: $surau->alamat_surat)))
            ->map(fn ($l) => trim($l, " \t,"))
            ->filter()
            ->implode(', ');

        $pick = fn (array $row, string $jawatan) => [
            'nama'           => trim($row['nama']),
            'ic_no'          => $row['ic_no'],
            'jawatan'        => $jawatan,
            'alamat'         => filled($row['alamat'] ?? null) ? trim($row['alamat']) : ($alamatSurauDefault ?: null),
            'no_tel'         => $row['no_tel'],
            'email'          => filled($row['email'] ?? null) ? strtolower(trim($row['email'])) : null,
            'is_system_user' => !empty($row['is_system_user']) || in_array($jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira']),
        ];

        $pemeriksaRows = collect($request->input('pemeriksa', []))
            ->map(fn ($row, $i) => $pick($row, (int) $i === 1 ? 'Pemeriksa Kira-Kira 2' : 'Pemeriksa Kira-Kira 1'));

        $rows = collect($wajib)
            ->map(fn ($jawatan, $i) => $pick($request->input("utama.$i"), $jawatan))
            ->concat(collect($request->input('ajk', []))->values()->map(fn ($row) => $pick($row, 'AJK')))
            ->concat($pemeriksaRows);

        // Semakan duplikasi individu (nama, No. K/P, e-mel)
        $duplikasiNama = $rows->pluck('nama')->map(fn ($n) => trim($n))->filter()->duplicates()->unique();
        if ($duplikasiNama->isNotEmpty()) {
            return back()->withInput()->with('error', 'Seorang individu hanya boleh memegang satu (1) jawatan sahaja. Nama berulang: ' . $duplikasiNama->implode(', ') . '.');
        }

        $duplikasiIc = $rows->pluck('ic_no')->map(fn ($ic) => trim($ic))->filter()->duplicates()->unique();
        if ($duplikasiIc->isNotEmpty()) {
            return back()->withInput()->with('error', 'No. K/P (' . $duplikasiIc->implode(', ') . ') didaftarkan untuk lebih daripada satu jawatan. Sila pastikan setiap AJK adalah individu yang berbeza.');
        }

        $duplikasiEmel = $rows->pluck('email')->map(fn ($e) => strtolower(trim((string) $e)))->filter()->duplicates()->unique();
        if ($duplikasiEmel->isNotEmpty()) {
            return back()->withInput()->with('error', 'Alamat e-mel (' . $duplikasiEmel->implode(', ') . ') didaftarkan untuk lebih daripada satu jawatan. Sila pastikan setiap AJK menggunakan e-mel tersendiri.');
        }

        foreach ($rows as $row) {
            $ralatKonflik = \App\Models\User::semakKonflikIcEmel($row['ic_no'] ?? null, $row['email'] ?? null);
            if ($ralatKonflik !== null) {
                return back()->withInput()->with('error', "{$row['jawatan']} ({$row['nama']}): {$ralatKonflik}");
            }
        }

        $tahunMula = (int) $validated['tahun_mula'];
        $jenisPenggal = $pilihanPenggal[$tahunMula]['jenis'];
        // Cara A:
        // - Tahun pertama (cth. 2026/2028) -> Bil. 2 belum dibuat (false)
        // - Tahun kedua   (cth. 2025/2027) -> ikut pilihan checkbox pengguna
        // - Tahun terakhir (cth. 2024/2026) -> automatik true supaya selepas disahkan terus ke AGM Bil. 1 baharu
        $bil2Selesai = match ($jenisPenggal) {
            'tahun_terakhir' => true,
            'tahun_kedua'    => (bool) $request->boolean('agm_bil2_selesai_sebelum_sistem'),
            default          => false,
        };

        $suratPath = $bil1Sedia?->surat_pentauliahan_lama_path;
        $adaFailBaharu = $request->hasFile('surat_pentauliahan_lama');
        if ($adaFailBaharu) {
            $failLama = $suratPath;
            $suratPath = $request->file('surat_pentauliahan_lama')->store('surat-pentauliahan-lama', 'local');
            if ($failLama && Storage::disk('local')->exists($failLama)) {
                Storage::disk('local')->delete($failLama);
            }
        }

        $mesyuarat = DB::transaction(function () use ($surau, $sesiSedia, $bil1Sedia, $tahunMula, $bil2Selesai, $suratPath, $adaFailBaharu, $rows) {
            if ($sesiSedia && $bil1Sedia) {
                $sesiSedia->update([
                    'tahun_mula'  => $tahunMula,
                    'tahun_tamat' => $tahunMula + 2,
                ]);
                $bil1Sedia->update([
                    'tahun'                           => $tahunMula,
                    'agm_bil2_selesai_sebelum_sistem' => $bil2Selesai,
                    'surat_pentauliahan_lama_path'    => $suratPath,
                ]);
                $sesi = $sesiSedia;
                $mesyuarat = $bil1Sedia;
            } else {
                $sesi = SurauAgmSesi::create([
                    'surau_id'    => $surau->id,
                    'tahun_mula'  => $tahunMula,
                    'tahun_tamat' => $tahunMula + 2,
                    'created_by'  => Auth::id(),
                ]);

                $mesyuarat = SurauAgmMesyuarat::create([
                    'agm_sesi_id'                     => $sesi->id,
                    'bilangan'                        => 1,
                    'adalah_bawa_ke_hadapan'          => true,
                    'agm_bil2_selesai_sebelum_sistem' => $bil2Selesai,
                    'tahun'                           => $tahunMula,
                    'tarikh'                          => now()->toDateString(),
                    'masa'                            => '00:00:00',
                    'lokasi'                          => 'Rekod AJK Sedia Ada (Bawa Ke Hadapan)',
                    'surat_pentauliahan_lama_path'    => $suratPath,
                    'created_by'                      => Auth::id(),
                ]);
            }

            SurauCommittee::where('surau_id', $surau->id)->where('agm_sesi_id', $sesi->id)->delete();
            foreach ($rows as $row) {
                $surau->semuaCommittees()->create($row + ['agm_sesi_id' => $sesi->id]);
            }

            if ($adaFailBaharu) {
                $mesyuarat->tandaDibetulkan('minit');
            }
            $mesyuarat->tandaDibetulkan('ajk');
            $mesyuarat->syncPentadbirDaripadaSetiausaha();

            return $mesyuarat;
        });

        $pusingan = $pengesahan->hantar($mesyuarat->fresh(), $surau, Auth::user());

        activity()
            ->useLog('surau')
            ->causedBy(Auth::user())
            ->performedOn($surau)
            ->withProperties([
                'sesi'            => $mesyuarat->sesi->label,
                'jenis_penggal'   => $jenisPenggal,
                'bil2_selesai'    => $bil2Selesai,
                'bilangan_ajk'    => $rows->count(),
            ])
            ->log("Pendaftaran AJK penggal semasa ({$mesyuarat->sesi->label}) bagi surau sedia ada '{$surau->nama_surau}' dihantar untuk pengesahan JAWI.");

        $mesej = $pusingan->pusingan > 1
            ? "Pembetulan rekod AJK penggal semasa ({$mesyuarat->sesi->label}) telah dihantar semula untuk pengesahan JAWI."
            : "Rekod AJK penggal semasa ({$mesyuarat->sesi->label}) beserta Salinan Surat Pentauliahan telah dihantar untuk pengesahan JAWI.";

        return redirect()->route('surau.agm.pengesahan.index', $mesyuarat)->with('success', $mesej);
    }

    /**
     * Muat turun / papar Salinan Surat Pentauliahan AJK Sedia Ada (PDF) secara terkawal mengikut peranan.
     */
    public function muatTurunSuratPentauliahanLama(SurauAgmMesyuarat $mesyuarat)
    {
        $mesyuarat->loadMissing('sesi.surau');
        $surau = $mesyuarat->sesi?->surau;
        abort_unless($surau && $mesyuarat->adaSuratPentauliahanLama(), 404, 'Salinan surat pentauliahan sedia ada tidak ditemui.');

        $user = Auth::user();
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));
        $dibenarkan = false;

        if (in_array($activeRole, ['admin', 'jawi'], true) || $user->hasRole('admin') || $user->hasRole('jawi')) {
            $dibenarkan = true;
        } elseif ($activeRole === 'masjid' || $user->hasRole('masjid')) {
            $masjidIds = $user->masjids()->pluck('masjids.id')->all();
            $dibenarkan = in_array((int) $surau->masjid_id, array_map('intval', $masjidIds), true);
        } else {
            $dibenarkan = (int) $surau->user_id === (int) $user->id
                || (int) ($user->activeSurau()?->id ?? 0) === (int) $surau->id
                || DB::table('surau_user')->where('surau_id', $surau->id)->where('user_id', $user->id)->where('is_active', true)->exists();
        }

        abort_unless($dibenarkan, 403, 'Anda tidak dibenarkan mengakses dokumen ini.');

        $path = $mesyuarat->surat_pentauliahan_lama_path;
        abort_unless(Storage::disk('local')->exists($path), 404, 'Fail surat pentauliahan tidak dijumpai di pelayan.');

        $namaFail = 'Surat-Pentauliahan-AJK-' . Str::slug($surau->nama_surau) . '-' . str_replace('/', '-', $mesyuarat->sesi->label) . '.pdf';

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $namaFail . '"',
        ]);
    }

    /**
     * 3 pilihan penggal semasa yang sah bagi pendaftaran AJK Surau Sedia Ada (Cara A).
     *
     * @return array<int, array{label: string, jenis: string}>
     */
    private function pilihanPenggalSediaAda(int $tahunSemasa): array
    {
        return [
            $tahunSemasa     => ['label' => "{$tahunSemasa}/" . ($tahunSemasa + 2), 'jenis' => 'tahun_pertama'],
            $tahunSemasa - 1 => ['label' => ($tahunSemasa - 1) . '/' . ($tahunSemasa + 1), 'jenis' => 'tahun_kedua'],
            $tahunSemasa - 2 => ['label' => ($tahunSemasa - 2) . '/' . $tahunSemasa, 'jenis' => 'tahun_terakhir'],
        ];
    }

    /**
     * Tukar surau aktif bagi pengguna yang mentadbir lebih daripada satu surau.
     */
    public function pilih(Request $request, Surau $surau)
    {
        abort_unless((int) $surau->user_id === (int) Auth::id(), 403, 'Anda bukan Pentadbir Surau bagi surau ini.');

        session(['active_surau_id' => $surau->id]);

        return redirect()->back(fallback: route('dashboard'))
            ->with('success', "Surau aktif ditukar kepada '{$surau->nama_surau}'.");
    }

    /**
     * AJK hanya boleh diisi selepas sesi AGM direkodkan. Pulangkan sesi semasa,
     * atau lencongan ke halaman AGM jika tiada sesi.
     */
    private function sesiSemasaAtauLencong(Surau $surau)
    {
        return $surau->sesiSemasa()
            ?? redirect()->route('surau.agm.index')
                ->with('info', 'Sila rekodkan Mesyuarat Agung Tahunan (AGM) terlebih dahulu sebelum mengisi senarai Ahli Jawatankuasa.');
    }

    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();

        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }
}
