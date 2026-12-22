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
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Mesyuarat Agung Tahunan (AGM) surau.
 *
 * Setiap sesi meliputi dua tahun pelantikan (cth. 2026/2028) dengan mesyuarat Bil. 1 (2026 - pelantikan AJK)
 * dan Bil. 2 (2027 - laporan kewangan). Sesi diwujudkan secara automatik apabila mesyuarat pertamanya direkodkan.
 * Tahun berikutnya (2028) akan menjadi Bil. 1 bagi sesi baharu (2028/2030) yang memerlukan pelantikan semula AJK.
 * Senarai AJK hanya boleh diisi selepas surau mempunyai sekurang-kurangnya satu sesi.
 */
class AgmController extends Controller
{
    public function index()
    {
        $surau = $this->activeSurau();
        $sesiList = $surau->agmSesi()
            ->with(['mesyuarat' => fn ($q) => $q->withCount(['jemputan', 'kehadiran', 'jemputan as jemputan_dihantar_count' => fn ($j) => $j->where('status_hantar', 'SENT')])])
            ->withCount('committees')
            ->get();

        return view('surau.agm.index', compact('surau', 'sesiList'));
    }

    public function create(Request $request)
    {
        $surau = $this->activeSurau();

        // Jika rekod AJK bawa ke hadapan sedang menunggu / perlu pembetulan JAWI, selesaikan dahulu
        $sesiSemasa = $surau->sesiSemasa();
        $bil1Semasa = $sesiSemasa
            ? SurauAgmMesyuarat::where('agm_sesi_id', $sesiSemasa->id)->where('bilangan', 1)->first()
            : null;
        if ($bil1Semasa && $bil1Semasa->isBawaKeHadapan() && $bil1Semasa->status_pengesahan !== 'DISAHKAN') {
            return redirect()->route('surau.agm.index')
                ->with('info', 'Pendaftaran AJK penggal semasa sedang dalam proses pengesahan JAWI. Sila tunggu pengesahan selesai sebelum merekod Mesyuarat AGM seterusnya.');
        }

        $sesiSedia = $this->sesiSedia($surau);
        $keputusanTahun = $this->tentukanTahunMulaTerhad($sesiSedia);
        $tahunMula = $keputusanTahun['tahun_mula'];
        $sekatMasaHadapan = $keputusanTahun['sekat_hadapan'];
        $direkodSesi = $sesiSedia[$tahunMula] ?? [];

        $bilanganDiminta = (int) $request->query('bilangan', 1);
        $bilangan = in_array($bilanganDiminta, [1, 2], true) && !in_array($bilanganDiminta, $direkodSesi, true)
            ? $bilanganDiminta
            : (in_array(1, $direkodSesi, true) ? 2 : 1);

        $mesyuarat = new SurauAgmMesyuarat([
            'bilangan' => $bilangan,
        ]);

        $bil1PerluKewangan = collect(array_keys($sesiSedia))->contains(fn ($thn) => (int) $thn < (int) $tahunMula);

        return view('surau.agm.form', compact('surau', 'mesyuarat', 'tahunMula', 'sesiSedia', 'sekatMasaHadapan', 'bil1PerluKewangan'));
    }

    /**
     * Tentukan tahun mula sesi AGM secara automatik dan selamat (Pilihan A):
     * 1. Utamakan sesi sedia ada yang belum lengkap (Bil. 1 atau Bil. 2 masih belum direkodkan).
     * 2. Jika belum ada sesi langsung, guna tahun semasa.
     * 3. Jika semua sesi sedia ada telah penuh, guna sesi berikutnya (tahun_akhir + 2 atau tahun semasa),
     *    dan sekat sekiranya tahun mula sesi baharu belum tiba (> tahun semasa).
     *
     * @return array{tahun_mula: int, sekat_hadapan: bool, sebab: string}
     */
    private function tentukanTahunMulaTerhad(array $sesiSedia): array
    {
        $tahunSemasa = now()->year;

        $belumLengkap = collect($sesiSedia)
            ->filter(fn ($bil) => count($bil) < 2)
            ->keys()
            ->sortDesc()
            ->first();

        if ($belumLengkap !== null) {
            return [
                'tahun_mula'    => (int) $belumLengkap,
                'sekat_hadapan' => false,
                'sebab'         => 'sesi_aktif',
            ];
        }

        if (empty($sesiSedia)) {
            return [
                'tahun_mula'    => $tahunSemasa,
                'sekat_hadapan' => false,
                'sebab'         => 'tahun_semasa',
            ];
        }

        $tahunAkhir = (int) collect(array_keys($sesiSedia))->max();
        $tahunSeterusnya = max($tahunAkhir + 2, $tahunSemasa);

        return [
            'tahun_mula'    => $tahunSeterusnya,
            'sekat_hadapan' => $tahunSeterusnya > $tahunSemasa,
            'sebab'         => $tahunSeterusnya > $tahunSemasa ? 'belum_tiba' : 'sesi_seterusnya',
        ];
    }

    /** [tahun_mula => [bilangan yang telah direkodkan]] bagi semua sesi surau */
    private function sesiSedia(Surau $surau): array
    {
        return $surau->agmSesi()
            ->with('mesyuarat:id,agm_sesi_id,bilangan,adalah_bawa_ke_hadapan,agm_bil2_selesai_sebelum_sistem')
            ->get()
            ->mapWithKeys(function ($s) {
                $bilangan = $s->mesyuarat->pluck('bilangan')->map(fn ($b) => (int) $b)->all();
                $bil1 = $s->mesyuarat->firstWhere('bilangan', 1);
                // Jika Bil. 1 ialah rekod bawa ke hadapan dan AGM Bil. 2 telah selesai sebelum guna sistem
                // (atau tahun tamat sesi telah tiba), anggap sesi lama lengkap supaya terus ke sesi baharu.
                if ($bil1 && $bil1->isBawaKeHadapan() && $bil1->agm_bil2_selesai_sebelum_sistem && !in_array(2, $bilangan, true)) {
                    $bilangan[] = 2;
                }

                return [$s->tahun_mula => $bilangan];
            })
            ->all();
    }

    public function store(Request $request)
    {
        $surau = $this->activeSurau();

        $sesiSemasa = $surau->sesiSemasa();
        $bil1Semasa = $sesiSemasa
            ? SurauAgmMesyuarat::where('agm_sesi_id', $sesiSemasa->id)->where('bilangan', 1)->first()
            : null;
        if ($bil1Semasa && $bil1Semasa->isBawaKeHadapan() && $bil1Semasa->status_pengesahan !== 'DISAHKAN') {
            return redirect()->route('surau.agm.index')
                ->with('info', 'Pendaftaran AJK penggal semasa sedang dalam proses pengesahan JAWI. Sila tunggu pengesahan selesai sebelum merekod Mesyuarat AGM seterusnya.');
        }

        $keputusanTahun = $this->tentukanTahunMulaTerhad($this->sesiSedia($surau));

        if ($keputusanTahun['sekat_hadapan']) {
            $mulaHadapan = $keputusanTahun['tahun_mula'];
            return back()
                ->withInput()
                ->with('error', "Rekod baharu bagi sesi {$mulaHadapan}/" . ($mulaHadapan + 2) . " hanya boleh dibuat bermula tahun {$mulaHadapan}.");
        }

        // Kunci tahun_mula di pelayan mengikut tahun semasa / sesi aktif
        $request->merge(['tahun_mula' => $keputusanTahun['tahun_mula']]);

        $data  = $this->validateMesyuarat($request, $surau);

        $mesyuarat = DB::transaction(function () use ($surau, $data) {
            $adaSesi = $surau->agmSesi()->exists();

            $sesi = SurauAgmSesi::firstOrCreate(
                ['surau_id' => $surau->id, 'tahun_mula' => $data['tahun_mula']],
                ['tahun_tamat' => $data['tahun_mula'] + 2, 'created_by' => Auth::id()]
            );

            // Sesi pertama: AJK sedia ada (sebelum AGM direkodkan) menjadi AJK sesi ini
            if (!$adaSesi) {
                SurauCommittee::where('surau_id', $surau->id)->whereNull('agm_sesi_id')
                    ->update(['agm_sesi_id' => $sesi->id]);
            }

            return $sesi->mesyuarat()->create([
                'bilangan'   => $data['bilangan'],
                'tahun'      => $sesi->tahunBagi($data['bilangan']),
                'tarikh'     => $data['tarikh'],
                'masa'       => $data['masa'],
                'lokasi'     => $data['lokasi'],
                'created_by' => Auth::id(),
            ]);
        });

        $this->log($surau, "Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) sesi {$mesyuarat->sesi->label} direkodkan.");

        // Langkah seterusnya: jemputan mesyuarat
        return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
            ->with('success', "Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) bagi sesi {$mesyuarat->sesi->label} telah direkodkan. Sila tambah dan hantar jemputan mesyuarat.");
    }

    public function edit(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        $this->authorizeMesyuarat($surau, $mesyuarat);
        $tahunMula = $mesyuarat->sesi->tahun_mula;
        $sesiSedia = $this->sesiSedia($surau);
        $bil1PerluKewangan = $mesyuarat->perluLaporanKewangan();

        return view('surau.agm.form', compact('surau', 'mesyuarat', 'tahunMula', 'sesiSedia', 'bil1PerluKewangan'));
    }

    public function update(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        $this->authorizeMesyuarat($surau, $mesyuarat);
        if ($mesyuarat->dikunciPengesahan()) {
            return redirect()->route('surau.agm.index')
                ->with('error', 'Mesyuarat ini telah dihantar untuk pengesahan JAWI dan tidak boleh dikemaskini.');
        }

        // Sesi & bilangan tidak boleh diubah selepas direkodkan
        $request->merge([
            'tahun_mula' => $mesyuarat->sesi->tahun_mula,
            'bilangan'   => $mesyuarat->bilangan,
        ]);
        $data = $this->validateMesyuarat($request, $surau, $mesyuarat);

        $mesyuarat->update([
            'tarikh' => $data['tarikh'],
            'masa'   => $data['masa'],
            'lokasi' => $data['lokasi'],
        ]);

        $this->log($surau, "Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) sesi {$mesyuarat->sesi->label} dikemaskini.");

        return redirect()->route('surau.agm.index')
            ->with('success', "Mesyuarat Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) telah dikemaskini.");
    }

    public function destroy(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        $this->authorizeMesyuarat($surau, $mesyuarat);

        $sesi  = $mesyuarat->sesi;
        $label = "Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) sesi {$sesi->label}";

        if ($mesyuarat->dikunciPengesahan()) {
            $sebab = $mesyuarat->status_pengesahan === 'DISAHKAN'
                ? 'telah disahkan oleh JAWI'
                : 'sedang menunggu pengesahan JAWI';
            return redirect()->route('surau.agm.index')
                ->with('error', "Mesyuarat {$label} tidak boleh dipadam kerana {$sebab}.");
        }

        // Tentukan tahun-tahun kewangan yang terlibat dalam sesi ini (cth: 2020, 2021)
        $tahunMula = (int) $sesi->tahun_mula;
        $tahunTamat = (int) ($sesi->tahun_tamat ?: $tahunMula + 2);
        $senaraiTahunSesi = range($tahunMula, $tahunTamat - 1);

        // 1. Semak sama ada terdapat transaksi kewangan aktif bagi tahun-tahun berkenaan
        $bilanganTransaksi = \App\Models\SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereIn(DB::raw('YEAR(tarikh)'), $senaraiTahunSesi)
            ->count();

        $bilanganTutupAktif = \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where(function ($q) use ($senaraiTahunSesi) {
                foreach ($senaraiTahunSesi as $thn) {
                    $q->orWhere('bulan_tahun', 'like', "{$thn}-%");
                }
            })
            ->whereIn('status', ['DISAHKAN', 'MENUNGGU'])
            ->count();

        if ($bilanganTransaksi > 0 || $bilanganTutupAktif > 0) {
            $tahunTeks = implode(', ', $senaraiTahunSesi);
            return redirect()->route('surau.agm.index')
                ->with('error', "Mesyuarat {$label} tidak boleh dipadam kerana terdapat {$bilanganTransaksi} rekod transaksi kewangan / penutupan akaun bagi tahun ({$tahunTeks}). Sila padam transaksi kewangan terlebih dahulu jika ingin membatalkan sesi ini.");
        }

        // 2. Padam dokumen mesyuarat jika wujud
        if ($mesyuarat->minit_path) {
            Storage::disk('public')->delete($mesyuarat->minit_path);
        }
        if ($mesyuarat->laporan_kewangan_path) {
            Storage::disk('public')->delete($mesyuarat->laporan_kewangan_path);
        }

        // 3. Padam rekod mesyuarat
        $mesyuarat->delete();

        // 4. Jika sesi tiada lagi mesyuarat lain: bersihkan sesi dan rekod kewangan draf kosong yang berkaitan
        $sesiDipadam = false;
        if (!$sesi->mesyuarat()->exists()) {
            // Bersihkan akaun pengguna AJK yang dijana khusus untuk sesi ini
            $this->bersihkanAkaunPenggunaAjk($sesi);

            $sesi->committees()->delete();
            $sesi->delete();
            $sesiDipadam = true;

            // Bersihkan draf penyata tahunan, tetapan baki awal, dan tutup bulan draf bagi tahun sesi ini
            \App\Models\SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
                ->whereIn('tahun', $senaraiTahunSesi)
                ->where('status_keseluruhan', 'DRAF')
                ->delete();

            \App\Models\SurauKewanganV2Tetapan::where('surau_id', $surau->id)
                ->whereIn('tahun', $senaraiTahunSesi)
                ->delete();

            \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                ->where(function ($q) use ($senaraiTahunSesi) {
                    foreach ($senaraiTahunSesi as $thn) {
                        $q->orWhere('bulan_tahun', 'like', "{$thn}-%");
                    }
                })
                ->where('status', 'DRAF')
                ->delete();
        }

        $this->log($surau, "Mesyuarat Agung Tahunan {$label} dipadam berserta pembersihan rekod kewangan draf kosong.");

        $mesej = "Mesyuarat {$label} telah berjaya dipadam.";
        if ($sesiDipadam) {
            $tahunTeks = implode(', ', $senaraiTahunSesi);
            $mesej .= " Sesi {$sesi->label} dan draf kewangan kosong bagi tahun ({$tahunTeks}) telah dibersihkan sepenuhnya daripada sistem.";
        }

        return redirect()->route('surau.agm.index')->with('success', $mesej);
    }

    /**
     * Padam Keseluruhan Sesi AGM beserta rekod mesyuarat, AJK dan bersihkan rekod kewangan kosong
     */
    public function destroySesi(SurauAgmSesi $sesi)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $sesi->surau_id === (int) $surau->id, 403, 'Sesi ini bukan milik surau anda.');

        if ($sesi->mesyuarat()->whereIn('status_pengesahan', ['DISAHKAN', 'MENUNGGU'])->exists()) {
            return redirect()->route('surau.agm.index')
                ->with('error', "Sesi {$sesi->label} tidak boleh dipadam kerana mengandungi rekod mesyuarat yang telah disahkan atau sedang menunggu pengesahan JAWI.");
        }

        // Tentukan tahun-tahun kewangan yang terlibat dalam sesi ini (cth: 2020, 2021)
        $tahunMula = (int) $sesi->tahun_mula;
        $tahunTamat = (int) ($sesi->tahun_tamat ?: $tahunMula + 2);
        $senaraiTahunSesi = range($tahunMula, $tahunTamat - 1);

        // 1. Semak sama ada terdapat transaksi kewangan sebenar bagi tahun-tahun berkenaan
        $bilanganTransaksi = \App\Models\SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereIn(DB::raw('YEAR(tarikh)'), $senaraiTahunSesi)
            ->count();

        $bilanganTutupAktif = \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where(function ($q) use ($senaraiTahunSesi) {
                foreach ($senaraiTahunSesi as $thn) {
                    $q->orWhere('bulan_tahun', 'like', "{$thn}-%");
                }
            })
            ->whereIn('status', ['DISAHKAN', 'MENUNGGU'])
            ->count();

        if ($bilanganTransaksi > 0 || $bilanganTutupAktif > 0) {
            $tahunTeks = implode(', ', $senaraiTahunSesi);
            return redirect()->route('surau.agm.index')
                ->with('error', "Sesi {$sesi->label} tidak boleh dipadam kerana terdapat {$bilanganTransaksi} rekod transaksi kewangan / penutupan akaun bagi tahun ({$tahunTeks}). Sila padam transaksi kewangan terlebih dahulu jika ingin membatalkan sesi ini.");
        }

        // 2. Padam dokumen bagi semua mesyuarat di bawah sesi ini
        foreach ($sesi->mesyuarat as $m) {
            if ($m->minit_path) Storage::disk('public')->delete($m->minit_path);
            if ($m->laporan_kewangan_path) Storage::disk('public')->delete($m->laporan_kewangan_path);
            $m->delete();
        }

        // 3. Bersihkan akaun pengguna AJK yang dijana khusus untuk sesi ini
        $this->bersihkanAkaunPenggunaAjk($sesi);

        // 4. Bersihkan AJK yang diwujudkan khusus untuk sesi ini
        $sesi->committees()->delete();

        // 5. Padam rekod sesi
        $label = $sesi->label;
        $sesi->delete();

        // 6. Bersihkan draf penyata tahunan, tetapan baki awal, dan tutup bulan draf bagi tahun sesi ini
        \App\Models\SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->whereIn('tahun', $senaraiTahunSesi)
            ->where('status_keseluruhan', 'DRAF')
            ->delete();

        \App\Models\SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->whereIn('tahun', $senaraiTahunSesi)
            ->delete();

        \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where(function ($q) use ($senaraiTahunSesi) {
                foreach ($senaraiTahunSesi as $thn) {
                    $q->orWhere('bulan_tahun', 'like', "{$thn}-%");
                }
            })
            ->where('status', 'DRAF')
            ->delete();

        $this->log($surau, "Sesi AGM {$label} dipadam berserta pembersihan rekod kewangan draf kosong.");

        $tahunTeks = implode(', ', $senaraiTahunSesi);
        return redirect()->route('surau.agm.index')
            ->with('success', "Sesi {$label} berserta draf kewangan kosong bagi tahun ({$tahunTeks}) telah berjaya dibersihkan sepenuhnya daripada sistem.");
    }

    private function validateMesyuarat(Request $request, Surau $surau, ?SurauAgmMesyuarat $mesyuarat = null): array
    {
        $maksTahun = now()->year;

        $data = $request->validate([
            'tahun_mula' => ['required', 'integer', 'min:2000', "max:{$maksTahun}"],
            'bilangan'   => ['required', Rule::in([1, 2])],
            'tarikh'     => ['required', 'date'],
            'masa'       => ['required', 'date_format:H:i'],
            'lokasi'     => ['required', 'string', 'max:255'],
        ], [
            'required'          => ':attribute wajib diisi.',
            'integer'           => ':attribute tidak sah.',
            'tahun_mula.min'    => 'Sesi tidak sah.',
            'tahun_mula.max'    => "Sesi tidak boleh melebihi {$maksTahun}/" . ($maksTahun + 2) . '.',
            'in'                => ':attribute tidak sah.',
            'date'              => ':attribute tidak sah.',
            'date_format'       => ':attribute tidak sah (format JJ:MM).',
            'lokasi.max'        => 'Lokasi terlalu panjang.',
        ], [
            'tahun_mula' => 'Tahun Pelantikan',
            'bilangan'   => 'Bilangan mesyuarat',
            'tarikh'     => 'Tarikh mesyuarat',
            'masa'       => 'Masa mesyuarat',
            'lokasi'     => 'Lokasi mesyuarat',
        ]);

        $data['bilangan'] = (int) $data['bilangan'];
        $mula  = (int) $data['tahun_mula'];
        $tahun = $mula + $data['bilangan'] - 1;
        $label = $mula . '/' . ($mula + 2);
        $errors = [];

        // Tarikh mesti dalam tahun mesyuarat (Bil. 1 = tahun pertama, Bil. 2 = tahun kedua)
        if ((int) date('Y', strtotime($data['tarikh'])) !== $tahun) {
            $errors['tarikh'] = "Tarikh Mesyuarat Bil. {$data['bilangan']} sesi {$label} mestilah dalam tahun {$tahun}.";
        }

        if (!$mesyuarat) {
            // Sesi tidak boleh bertindih dengan sesi lain (cth. 2026/2028 dan 2027/2029)
            $bertindih = $surau->agmSesi()
                ->where('tahun_mula', '!=', $mula)
                ->whereBetween('tahun_mula', [$mula - 1, $mula + 1])
                ->first();
            if ($bertindih) {
                $errors['tahun_mula'] = "Sesi {$label} bertindih dengan sesi {$bertindih->label} yang telah direkodkan.";
            }

            $sedia = $surau->agmSesi()->where('tahun_mula', $mula)->first();
            if ($sedia && $sedia->mesyuarat()->where('bilangan', $data['bilangan'])->exists()) {
                $errors['bilangan'] = "Mesyuarat Bil. {$data['bilangan']} bagi sesi {$label} telah direkodkan. Sila kemaskini rekod tersebut.";
            }
        }

        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return $data;
    }

    private function authorizeMesyuarat(Surau $surau, SurauAgmMesyuarat $mesyuarat): void
    {
        abort_unless((int) $mesyuarat->sesi?->surau_id === (int) $surau->id, 403, 'Rekod mesyuarat ini bukan milik surau anda.');
    }

    private function log(Surau $surau, string $message): void
    {
        activity()->useLog('surau')->causedBy(Auth::user())->performedOn($surau)->log("{$message} Surau: '{$surau->nama_surau}'.");
    }

    /**
     * Bersihkan akaun pengguna khusus AJK sesi yang tidak memegang peranan pentadbir utama
     */
    private function bersihkanAkaunPenggunaAjk(SurauAgmSesi $sesi): void
    {
        $emails = $sesi->committees()
            ->whereNotNull('email')
            ->pluck('email')
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->unique()
            ->filter();

        foreach ($emails as $email) {
            $user = \App\Models\User::where('email', $email)->first();
            if (!$user) continue;

            // Jangan padam jika pengguna mempunyai peranan pentadbiran sistem/jawi/masjid/pentadbir surau
            if ($user->hasRole(['admin', 'jawi', 'masjid', 'surau'])) {
                continue;
            }

            // Jangan padam jika pengguna mentadbir mana-mana surau
            if (method_exists($user, 'surau') && $user->surau()->count() > 0) {
                continue;
            }

            // Bersihkan peranan dan padam pengguna khusus ini
            $user->roles()->detach();
            $user->delete();
        }
    }

    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();

        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }
}
