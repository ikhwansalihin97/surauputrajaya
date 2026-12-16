<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Senarai Ahli Jawatankuasa (AJK) surau, dikemaskini terus oleh Pentadbir Surau.
 * Juga mengendalikan pertukaran surau aktif bagi pengguna yang mentadbir beberapa surau.
 */
class JawatankuasaController extends Controller
{
    public function edit(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi  = $this->sesiSemasaAtauLencong($surau);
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
