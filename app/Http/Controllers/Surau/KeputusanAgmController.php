<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\User;
use App\Services\PengesahanAgmService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Keputusan Mesyuarat AGM (selepas kehadiran direkodkan).
 *
 * Bil. 1: minit mesyuarat, senarai AJK sesi dan pilihan Pentadbir Surau.
 * Bil. 2: minit mesyuarat dan laporan kewangan. AJK tidak dikemaskini.
 *
 * Pilihan pentadbir hanya disimpan di sini. Serah tugas dimulakan selepas JAWI
 * mengesahkan keputusan (Langkah 5, lihat PengesahanAgmService).
 */
class KeputusanAgmController extends Controller
{
    public function __construct(private PengesahanAgmService $pengesahan)
    {
    }

    public function index(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        if (!$mesyuarat->kehadiran()->exists()) {
            return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
                ->with('error', 'Sila rekodkan kehadiran mesyuarat terlebih dahulu. Keputusan Mesyuarat dibuka selepas mesyuarat diadakan.');
        }

        $mesyuarat->load(['sesi.surau.user', 'pengesahanTerkini']);
        if ($mesyuarat->bilangan === 1) {
            $mesyuarat->syncPentadbirDaripadaSetiausaha();
        }
        $sesiSemasa = $surau->sesiSemasa();
        $sesiAktif = $sesiSemasa?->id === $mesyuarat->agm_sesi_id;
        $bolehUbahAjk = $mesyuarat->bilangan === 1 && $sesiAktif && $mesyuarat->bolehUbah('ajk');
        $surau->load(['committees', 'user']);
        $ajkSesi = SurauCommittee::where('agm_sesi_id', $mesyuarat->agm_sesi_id)->orderBy('id')->get();
        $kekurangan = $mesyuarat->bolehHantarPengesahan() ? $this->pengesahan->kekurangan($mesyuarat, $surau) : [];
        $senaraiKehadiran = $mesyuarat->kehadiran()->orderBy('nama')->get();

        // Padankan profil setiap hadirin dengan rekod AJK terdahulu/semasa atau pengguna sistem
        $ajkSemua = $surau->semuaCommittees()->orderByDesc('agm_sesi_id')->orderByDesc('id')->get();
        $emelKehadiran = $senaraiKehadiran->pluck('email')
            ->filter()
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->unique()
            ->values();
        $penggunaPadan = $emelKehadiran->isNotEmpty()
            ? User::whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $emelKehadiran)->get()->keyBy(fn ($u) => strtolower(trim((string) $u->email)))
            : collect();

        $senaraiKehadiran->each(function ($k) use ($ajkSemua, $penggunaPadan) {
            $emel = strtolower(trim((string) ($k->email ?? '')));
            $nama = mb_strtolower(trim((string) ($k->nama ?? '')));

            $padanAjk = ($emel !== '' ? $ajkSemua->first(fn ($c) => strtolower(trim((string) $c->email)) === $emel) : null)
                ?? ($nama !== '' ? $ajkSemua->first(fn ($c) => mb_strtolower(trim((string) $c->nama)) === $nama) : null);
            $padanUser = $emel !== '' ? $penggunaPadan->get($emel) : null;

            $k->profil_ic = preg_replace('/\D+/', '', (string) ($padanAjk?->ic_no ?? $padanUser?->no_kad_pengenalan ?? ''));
            $k->profil_tel = preg_replace('/\D+/', '', (string) ($padanAjk?->no_tel ?? $padanUser?->no_telefon_bimbit ?? $padanUser?->no_telefon_pejabat ?? ''));
            $k->profil_alamat = trim((string) ($padanAjk?->alamat ?? ''));
            $k->profil_email = trim((string) ($k->email ?: ($padanAjk?->email ?? $padanUser?->email ?? '')));
        });

        return view('surau.agm.keputusan', compact('surau', 'mesyuarat', 'sesiAktif', 'bolehUbahAjk', 'ajkSesi', 'kekurangan', 'senaraiKehadiran'));
    }

    /** Muat naik minit (Bil. 1 & 2) dan laporan kewangan (Bil. 2) */
    public function dokumen(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $bil2  = $mesyuarat->bilangan === 2;

        $request->validate([
            'fail_minit'            => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'fail_laporan_kewangan' => [$bil2 ? 'nullable' : 'prohibited', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'mimes'      => ':attribute mestilah fail PDF.',
            'max'        => 'Saiz :attribute tidak boleh melebihi 10MB.',
            'prohibited' => 'Laporan kewangan hanya bagi Mesyuarat Bil. 2.',
        ], [
            'fail_minit'            => 'Minit mesyuarat',
            'fail_laporan_kewangan' => 'Laporan kewangan',
        ]);

        if (!$request->hasFile('fail_minit') && !$request->hasFile('fail_laporan_kewangan')) {
            return back()->withErrors(['fail_minit' => 'Sila pilih fail untuk dimuat naik.']);
        }

        foreach (['fail_minit' => 'minit', 'fail_laporan_kewangan' => 'laporan_kewangan'] as $input => $item) {
            if ($request->hasFile($input) && !$mesyuarat->bolehUbah($item)) {
                return back()->withErrors([$input => 'Dokumen ini telah dihantar untuk pengesahan JAWI dan tidak boleh diganti.']);
            }
        }

        $dikemaskini = [];
        foreach (['fail_minit' => ['minit_path', 'agm_minit', 'Minit mesyuarat'], 'fail_laporan_kewangan' => ['laporan_kewangan_path', 'agm_laporan_kewangan', 'Laporan kewangan']] as $input => [$kolum, $folder, $label]) {
            if ($request->hasFile($input)) {
                if ($mesyuarat->{$kolum}) {
                    Storage::disk('public')->delete($mesyuarat->{$kolum});
                }
                $mesyuarat->{$kolum} = $request->file($input)->store($folder, 'public');
                $dikemaskini[] = $label;
            }
        }
        $mesyuarat->save();
        foreach (['fail_minit' => 'minit', 'fail_laporan_kewangan' => 'laporan_kewangan'] as $input => $item) {
            if ($request->hasFile($input)) {
                $mesyuarat->tandaDibetulkan($item);
            }
        }

        $senarai = implode(' dan ', $dikemaskini);
        $this->log($surau, $mesyuarat, "{$senarai} dimuat naik");

        return redirect()->route('surau.agm.keputusan.index', $mesyuarat)->with('success', "{$senarai} telah dimuat naik.");
    }

    /** Bil. 1: kekalkan pentadbir semasa atau minta serah tugas kepada ahli AJK */
    public function pentadbir(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        abort_unless($mesyuarat->bilangan === 1, 403, 'Pemilihan Pentadbir Surau hanya bagi Mesyuarat Bil. 1.');

        if (!$mesyuarat->bolehUbah('pentadbir')) {
            return back()->withErrors(['calon' => 'Pilihan Pentadbir Surau telah dihantar untuk pengesahan JAWI dan tidak boleh diubah.']);
        }

        $request->validate(['calon' => ['required']], ['calon.required' => 'Sila pilih Pentadbir Surau.']);

        if ($request->input('calon') === 'KEKAL') {
            $mesyuarat->update(['pentadbir_pilihan' => 'KEKAL', 'pentadbir_calon' => null]);
            $mesyuarat->tandaDibetulkan('pentadbir');
            $this->log($surau, $mesyuarat, 'Pilihan Pentadbir Surau disimpan (kekal pentadbir semasa)');

            return redirect()->route('surau.agm.keputusan.index', $mesyuarat)
                ->with('success', 'Pilihan disimpan: Pentadbir Surau semasa dikekalkan. Hantar keputusan untuk pengesahan JAWI.');
        }

        // Calon mesti ahli AJK sesi mesyuarat ini
        $ajk = SurauCommittee::where('surau_id', $surau->id)->where('agm_sesi_id', $mesyuarat->agm_sesi_id)
            ->whereKey((int) $request->input('calon'))->first();
        abort_unless($ajk instanceof SurauCommittee, 422, 'Calon tidak ditemui dalam senarai AJK.');

        $emelCalon = strtolower(trim((string) $ajk->email));
        if (!filter_var($emelCalon, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['calon' => "E-mel {$ajk->nama} diperlukan untuk serah tugas Pentadbir Surau. Sila kemaskini senarai AJK terlebih dahulu."]);
        }
        if ($emelCalon === strtolower((string) $surau->user?->email)) {
            return back()->withErrors(['calon' => "{$ajk->nama} ialah Pentadbir Surau semasa. Pilih \"Kekalkan pentadbir semasa\"."]);
        }

        $mesyuarat->update(['pentadbir_pilihan' => 'BAHARU', 'pentadbir_calon' => PengesahanAgmService::salinanCalon($ajk)]);
        $mesyuarat->tandaDibetulkan('pentadbir');
        $this->log($surau, $mesyuarat, "Pilihan Pentadbir Surau disimpan ({$ajk->nama}, {$ajk->jawatan})");

        return redirect()->route('surau.agm.keputusan.index', $mesyuarat)->with('success',
            "Pilihan disimpan: {$ajk->nama} sebagai Pentadbir Surau baharu. Serah tugas akan dihantar kepada calon selepas disahkan oleh JAWI.");
    }

    /**
     * Jana Laporan Kewangan Diaudit (PDF) secara automatik daripada Modul Kewangan V2:
     * - Muka surat 1 (Tab 1): Penyata Pendapatan & Perbelanjaan dengan 4 tandatangan
     *   (Baris 1: Bendahari & Pengerusi; Baris 2: Pemeriksa 1 & 2)
     * - Lampiran 1 (Tab 2): Senarai Pendapatan Sepanjang Tahun mengikut kategori
     * - Lampiran 2 (Tab 3): Senarai Perbelanjaan Sepanjang Tahun mengikut kategori
     * - Lampiran 3 (Tab 4): Rekod Penyata Bank 12 Bulan
     * Disimpan ke dalam table surau_agm_mesyuarat field laporan_kewangan_path.
     */
    public function janaLaporanKewangan(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $tahun = (int) $mesyuarat->tahunKewangan();

        if ($mesyuarat->bilangan !== 2) {
            return back()->with('error', 'Laporan kewangan diaudit hanya terpakai untuk Mesyuarat Agung Tahunan Bil. 2.');
        }

        if (!$mesyuarat->bolehUbah('laporan_kewangan')) {
            return back()->with('error', 'Dokumen laporan kewangan ini telah dihantar untuk pengesahan JAWI dan tidak boleh diubah.');
        }

        // Semak rekod Penyata Kewangan V2
        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        if (!$penyata) {
            return back()->with('error', "Rekod Penyata Kewangan bagi tahun {$tahun} tidak ditemui di Modul Kewangan.");
        }

        $pengerusiSelesai = $penyata->status_pengerusi === 'DISAHKAN';
        $pemeriksa1Selesai = in_array($penyata->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true);
        $pemeriksa2Selesai = in_array($penyata->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);

        if (!$pengerusiSelesai || !$pemeriksa1Selesai || !$pemeriksa2Selesai) {
            $belum = [];
            if (!$pengerusiSelesai) $belum[] = 'Pengerusi Surau';
            if (!$pemeriksa1Selesai) $belum[] = 'Pemeriksa Kira-Kira 1';
            if (!$pemeriksa2Selesai) $belum[] = 'Pemeriksa Kira-Kira 2';

            return back()->with('error', "Penyata Kewangan tahun {$tahun} belum lengkap diaudit. Sila pastikan perakuan selesai bagi: " . implode(', ', $belum) . ".");
        }

        // Kumpul data kewangan sesi
        $sesi = $mesyuarat->sesi;
        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->where('tahun', $tahun)->first();
        $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? $penyata->baki_awal_1jan ?? 0.0);

        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->whereYear('tarikh', $tahun)->get();
        $totalPendapatan = (float) $transaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $lebihan = $totalPendapatan - $totalPerbelanjaan;
        $bakiBuku = $bakiAwal + $lebihan;

        $pendapatanByKategori = $transaksiTahun->where('jenis', 'PENDAPATAN')->groupBy('kategori')->map->sum('jumlah');
        $perbelanjaanByKategori = $transaksiTahun->where('jenis', 'PERBELANJAAN')->groupBy('kategori')->map->sum('jumlah');

        // Transaksi dikelompokkan mengikut kategori dan disusun mengikut tarikh
        $transaksiPendapatanGrouped = $transaksiTahun->where('jenis', 'PENDAPATAN')->sortBy('tarikh')->groupBy('kategori');
        $transaksiPerbelanjaanGrouped = $transaksiTahun->where('jenis', 'PERBELANJAAN')->sortBy('tarikh')->groupBy('kategori');

        // Rekod tutup bulan 12 bulan
        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->orderBy('bulan_tahun')
            ->get();

        $rekodBankTerkini = $senaraiTutupBulan->first(fn($t) => !empty($t->nama_bank) || !empty($t->no_akaun_bank));
        $namaBankPaparan = $rekodBankTerkini?->nama_bank ?? $tetapan?->nama_bank ?? $surau->nama_bank ?? null;
        $noAkaunPaparan = $rekodBankTerkini?->no_akaun_bank ?? $tetapan?->no_akaun_bank ?? $surau->no_akaun_bank ?? null;

        // Senarai AJK bagi sesi mesyuarat
        $ajkList = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();

        // Fungsi pembantu mengambil imej tandatangan base64 dari profil pengguna
        $diskLocal = Storage::disk('local');
        $ambilTandatangan = function (?User $user) use ($diskLocal): ?string {
            if (!$user || empty($user->tandatangan_path)) return null;
            if (!$diskLocal->exists($user->tandatangan_path)) return null;
            try {
                $path = $diskLocal->path($user->tandatangan_path);
                $mime = mime_content_type($path) ?: 'image/png';
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            } catch (\Throwable $e) {
                return null;
            }
        };

        // 1. Pegawai: Bendahari Surau
        $bendahariComm = $ajkList->first(fn($c) => stripos($c->jawatan, 'bendahari') !== false);
        $userBendahari = null;
        if ($bendahariComm?->user_id) {
            $userBendahari = User::find($bendahariComm->user_id);
        } elseif ($bendahariComm?->email) {
            $userBendahari = User::where('email', $bendahariComm->email)->first();
        }
        if (!$userBendahari) {
            $userBendahari = User::whereHas('roles', fn($q) => $q->where('slug', 'bendahari'))->first();
        }
        $namaBendahari = $userBendahari?->name ?? $bendahariComm?->nama ?? 'Bendahari Surau';
        $tandatanganBendahari = $ambilTandatangan($userBendahari);
        $tarikhBendahari = $penyata->tarikh_dihantar ? $penyata->tarikh_dihantar->format('d/m/Y') : now()->format('d/m/Y');

        // 2. Pegawai: Pengerusi Surau
        $userPengerusi = $penyata->pengerusi_id ? User::find($penyata->pengerusi_id) : null;
        if (!$userPengerusi) {
            $pengerusiComm = $ajkList->first(fn($c) => stripos($c->jawatan, 'pengerusi') !== false && stripos($c->jawatan, 'timbalan') === false && stripos($c->jawatan, 'naib') === false);
            if ($pengerusiComm?->user_id) {
                $userPengerusi = User::find($pengerusiComm->user_id);
            } elseif ($pengerusiComm?->email) {
                $userPengerusi = User::where('email', $pengerusiComm->email)->first();
            }
        }
        if (!$userPengerusi) {
            $userPengerusi = User::whereHas('roles', fn($q) => $q->where('slug', 'pengerusi'))->first();
        }
        $namaPengerusi = $userPengerusi?->name ?? $penyata->pengerusi?->name ?? 'Pengerusi Surau';
        $tandatanganPengerusi = $ambilTandatangan($userPengerusi);
        $tarikhPengerusi = $penyata->pengerusi_disahkan_at ? $penyata->pengerusi_disahkan_at->format('d/m/Y') : now()->format('d/m/Y');

        // 3. Pegawai: Pemeriksa Kira-Kira 1
        $userP1 = $penyata->pemeriksa_1_id ? User::find($penyata->pemeriksa_1_id) : null;
        if (!$userP1) {
            $p1Comm = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '1') || stripos($c->jawatan, 'satu') !== false))
                ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(0);
            if ($p1Comm?->user_id) {
                $userP1 = User::find($p1Comm->user_id);
            } elseif ($p1Comm?->email) {
                $userP1 = User::where('email', $p1Comm->email)->first();
            }
        }
        $namaPemeriksa1 = $userP1?->name ?? $penyata->pemeriksa1?->name ?? 'Pemeriksa Kira-Kira 1';
        $tandatanganPemeriksa1 = $ambilTandatangan($userP1);
        $tarikhPemeriksa1 = $penyata->pemeriksa_1_diperaku_at ? $penyata->pemeriksa_1_diperaku_at->format('d/m/Y') : now()->format('d/m/Y');

        // 4. Pegawai: Pemeriksa Kira-Kira 2
        $userP2 = $penyata->pemeriksa_2_id ? User::find($penyata->pemeriksa_2_id) : null;
        if (!$userP2) {
            $p2Comm = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '2') || stripos($c->jawatan, 'dua') !== false))
                ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(1);
            if ($p2Comm?->user_id) {
                $userP2 = User::find($p2Comm->user_id);
            } elseif ($p2Comm?->email) {
                $userP2 = User::where('email', $p2Comm->email)->first();
            }
        }
        $namaPemeriksa2 = $userP2?->name ?? $penyata->pemeriksa2?->name ?? 'Pemeriksa Kira-Kira 2';
        $tandatanganPemeriksa2 = $ambilTandatangan($userP2);
        $tarikhPemeriksa2 = $penyata->pemeriksa_2_diperaku_at ? $penyata->pemeriksa_2_diperaku_at->format('d/m/Y') : now()->format('d/m/Y');

        // Jana PDF melalui Barryvdh\DomPDF
        $pdf = Pdf::loadView('pdf.v2.laporan_kewangan_agm_diaudit', compact(
            'surau',
            'tahun',
            'mesyuarat',
            'penyata',
            'tetapan',
            'totalPendapatan',
            'totalPerbelanjaan',
            'lebihan',
            'bakiBuku',
            'pendapatanByKategori',
            'perbelanjaanByKategori',
            'transaksiPendapatanGrouped',
            'transaksiPerbelanjaanGrouped',
            'senaraiTutupBulan',
            'rekodBankTerkini',
            'namaBankPaparan',
            'noAkaunPaparan',
            'namaBendahari',
            'tandatanganBendahari',
            'tarikhBendahari',
            'namaPengerusi',
            'tandatanganPengerusi',
            'tarikhPengerusi',
            'namaPemeriksa1',
            'tandatanganPemeriksa1',
            'tarikhPemeriksa1',
            'namaPemeriksa2',
            'tandatanganPemeriksa2',
            'tarikhPemeriksa2'
        ))->setPaper('a4', 'portrait');

        // Simpan fail PDF ke storan public agm_laporan_kewangan
        $namaFail = 'agm_laporan_kewangan/Laporan_Kewangan_AGM_' . $mesyuarat->id . '_' . $tahun . '_' . time() . '.pdf';
        if ($mesyuarat->laporan_kewangan_path && Storage::disk('public')->exists($mesyuarat->laporan_kewangan_path)) {
            Storage::disk('public')->delete($mesyuarat->laporan_kewangan_path);
        }
        Storage::disk('public')->put($namaFail, $pdf->output());

        // Kemaskini surau_agm_mesyuarat.laporan_kewangan_path
        $mesyuarat->laporan_kewangan_path = $namaFail;
        $mesyuarat->save();
        $mesyuarat->tandaDibetulkan('laporan_kewangan');

        $this->log($surau, $mesyuarat, 'Laporan Kewangan Diaudit (PDF) dijana secara automatik dengan 4 tandatangan dan lampiran 1-3');

        return redirect()->route('surau.agm.keputusan.index', $mesyuarat)
            ->with('success', "Laporan Kewangan Diaudit bagi tahun {$tahun} lengkap dengan 4 tandatangan dan Lampiran 1, 2 & 3 telah berjaya dimuat naik secara automatik.");
    }

    private function authorizeMesyuarat(SurauAgmMesyuarat $mesyuarat): Surau
    {
        $surau = Auth::user()->activeSurau();

        abort_unless($surau && (int) $mesyuarat->sesi?->surau_id === (int) $surau->id, 403, 'Rekod mesyuarat ini bukan milik surau anda.');

        return $surau;
    }

    private function log(Surau $surau, SurauAgmMesyuarat $mesyuarat, string $message): void
    {
        activity()->useLog('surau')->causedBy(Auth::user())->performedOn($surau)
            ->log("{$message} bagi Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) surau '{$surau->nama_surau}'.");
    }
}
