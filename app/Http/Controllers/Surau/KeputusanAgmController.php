<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\User;
use App\Services\PengesahanAgmService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        if ($mesyuarat->isBawaKeHadapan()) {
            return redirect()->route('surau.jawatankuasa.edit');
        }

        if (!$mesyuarat->kehadiran()->exists()) {
            return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
                ->with('error', 'Sila rekodkan kehadiran mesyuarat terlebih dahulu. Keputusan Mesyuarat dibuka selepas mesyuarat diadakan.');
        }

        $mesyuarat->load(['sesi.surau.user', 'pengesahanTerkini', 'pertukaranPentadbirTerkini.dari', 'pertukaranPentadbirTerkini.kepada', 'pertukaranPentadbir.dari', 'pertukaranPentadbir.kepada']);
        if ($mesyuarat->bilangan === 1 && $mesyuarat->bolehUbah('pentadbir')) {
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

        $ringkasanKewangan = $mesyuarat->perluLaporanKewangan()
            ? $this->ringkasanKewanganUntukKeputusan($surau, $mesyuarat->tahunKewangan())
            : null;

        $peralihanPegawai = $mesyuarat->bilangan === 1
            ? $this->peralihanPegawaiSistem($surau, $mesyuarat, $ajkSesi)
            : [];

        return view('surau.agm.keputusan', compact('surau', 'mesyuarat', 'sesiAktif', 'bolehUbahAjk', 'ajkSesi', 'kekurangan', 'senaraiKehadiran', 'ringkasanKewangan', 'peralihanPegawai'));
    }

    /** Muat naik minit (Bil. 1 & 2) dan laporan kewangan (kecuali Bil. 1 kali pertama) */
    public function dokumen(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $perluKewangan = $mesyuarat->perluLaporanKewangan();

        $request->validate([
            'fail_minit'            => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'fail_laporan_kewangan' => [$perluKewangan ? 'nullable' : 'prohibited', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'mimes'      => ':attribute mestilah fail PDF.',
            'max'        => 'Saiz :attribute tidak boleh melebihi 10MB.',
            'prohibited' => 'Laporan kewangan tidak diperlukan bagi Mesyuarat Bil. 1 kali pertama.',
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

        if (!$mesyuarat->perluLaporanKewangan()) {
            return back()->with('error', 'Laporan kewangan diaudit tidak diperlukan bagi Mesyuarat Agung Tahunan Bil. 1 kali pertama.');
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

        $bulanMula = $tetapan?->bulanMulaEfektif() ?? 1;
        $pecahanAkhirTahun = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, sprintf('%04d-12', $tahun));
        $bakiTunaiAkhirTahun = $pecahanAkhirTahun['akhir_tunai'];
        $bakiBankAkhirTahun = $pecahanAkhirTahun['akhir_bank'];
        $tbDisember = $senaraiTutupBulan->firstWhere('bulan_tahun', sprintf('%04d-12', $tahun));
        $bakiPenyataBankDisember = $tbDisember?->baki_penyata_bank;
        $variansBankDisember = $bakiPenyataBankDisember !== null
            ? round($bakiBankAkhirTahun - (float) $bakiPenyataBankDisember, 2)
            : null;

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
            'sesi',
            'mesyuarat',
            'penyata',
            'tetapan',
            'bulanMula',
            'totalPendapatan',
            'totalPerbelanjaan',
            'lebihan',
            'bakiBuku',
            'bakiTunaiAkhirTahun',
            'bakiBankAkhirTahun',
            'bakiPenyataBankDisember',
            'variansBankDisember',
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

    private function ringkasanKewanganUntukKeputusan(Surau $surau, int $tahunKewangan): array
    {
        $penyataV2 = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahunKewangan)
            ->first();

        $pengerusiLulus = $penyataV2 && $penyataV2->status_pengerusi === 'DISAHKAN';
        $p1Lulus = $penyataV2 && in_array($penyataV2->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true);
        $p2Lulus = $penyataV2 && in_array($penyataV2->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);

        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->where('tahun', $tahunKewangan)
            ->first();
        $bulanMula = $tetapan ? $tetapan->bulanMulaEfektif() : 1;
        $kodBulanMula = sprintf('%04d-%02d', $tahunKewangan, $bulanMula);

        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahunKewangan}-%")
            ->where('bulan_tahun', '>=', $kodBulanMula)
            ->get();

        $jumlahBulanWajibBank = 0;
        for ($m = $bulanMula; $m <= 12; $m++) {
            $kod = sprintf('%04d-%02d', $tahunKewangan, $m);
            if ($surau->adakahAkaunBankAktifPadaBulan($kod)) {
                $jumlahBulanWajibBank++;
            }
        }

        $bilPenyataBankAktif = $senaraiTutupBulan
            ->filter(fn ($tb) => !empty($tb->fail_penyata_bank_path) && $surau->adakahAkaunBankAktifPadaBulan($tb->bulan_tahun))
            ->count();

        $bilPenyataBankSemua = $senaraiTutupBulan
            ->filter(fn ($tb) => !empty($tb->fail_penyata_bank_path))
            ->count();

        return [
            'tahun_kewangan'          => $tahunKewangan,
            'penyata_v2'              => $penyataV2,
            'pengerusi_lulus'         => $pengerusiLulus,
            'p1_lulus'                => $p1Lulus,
            'p2_lulus'                => $p2Lulus,
            'lengkap_audit'           => $pengerusiLulus && $p1Lulus && $p2Lulus,
            'jumlah_bulan_wajib_bank' => $jumlahBulanWajibBank,
            'bil_penyata_bank'        => $jumlahBulanWajibBank > 0 ? $bilPenyataBankAktif : $bilPenyataBankSemua,
        ];
    }

    /**
     * Bina ringkasan peralihan akses bagi 5 jawatan utama sistem (Setiausaha/Pentadbir Surau,
     * Pengerusi, Bendahari, Pemeriksa Kira-Kira 1 & 2) bagi Mesyuarat Agung Bil. 1.
     */
    private function peralihanPegawaiSistem(Surau $surau, SurauAgmMesyuarat $mesyuarat, Collection $ajkSesi): array
    {
        $sesi = $mesyuarat->sesi;
        $sesiTerdahulu = $sesi
            ? SurauAgmSesi::where('surau_id', $surau->id)
                ->where('tahun_mula', '<', $sesi->tahun_mula)
                ->orderByDesc('tahun_mula')
                ->first()
            : null;

        $ajkTerdahulu = $sesiTerdahulu
            ? SurauCommittee::where('agm_sesi_id', $sesiTerdahulu->id)->orderBy('id')->get()
            : collect();

        $pentadbirSemasa = $surau->user;
        $semuaPertukaran = $mesyuarat->pertukaranPentadbir;
        $disahkan = $mesyuarat->status_pengesahan === 'DISAHKAN';
        $ubahPentadbir = $mesyuarat->bolehUbah('pentadbir');

        $samaIndividu = function (?string $namaA, ?string $emelA, ?string $namaB, ?string $emelB): bool {
            $nA = mb_strtolower(trim((string) $namaA));
            $eA = strtolower(trim((string) $emelA));
            $nB = mb_strtolower(trim((string) $namaB));
            $eB = strtolower(trim((string) $emelB));

            return ($nA !== '' && $nB !== '' && $nA === $nB)
                || ($eA !== '' && $eB !== '' && $eA === $eB);
        };

        $jawatanUtama = [
            [
                'kunci'              => 'setiausaha',
                'jawatan'            => 'Setiausaha (Pentadbir Surau)',
                'peranan'            => 'Pentadbir Surau',
                'surau_user_jawatan' => 'Pentadbir Surau',
                'match'              => ['Setiausaha'],
                'pentadbir'          => true,
            ],
            [
                'kunci'              => 'pengerusi',
                'jawatan'            => 'Pengerusi',
                'peranan'            => 'Pengesah Penyata',
                'surau_user_jawatan' => 'Pengerusi Surau',
                'match'              => ['Pengerusi'],
                'pentadbir'          => false,
            ],
            [
                'kunci'              => 'bendahari',
                'jawatan'            => 'Bendahari',
                'peranan'            => 'Pengurus Kewangan',
                'surau_user_jawatan' => 'Bendahari Surau',
                'match'              => ['Bendahari'],
                'pentadbir'          => false,
            ],
            [
                'kunci'              => 'pemeriksa_1',
                'jawatan'            => 'Pemeriksa Kira-Kira 1',
                'peranan'            => 'Juruaudit Dalam',
                'surau_user_jawatan' => 'Pemeriksa Kira-Kira 1',
                'match'              => ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira'],
                'pentadbir'          => false,
            ],
            [
                'kunci'              => 'pemeriksa_2',
                'jawatan'            => 'Pemeriksa Kira-Kira 2',
                'peranan'            => 'Juruaudit Dalam',
                'surau_user_jawatan' => 'Pemeriksa Kira-Kira 2',
                'match'              => ['Pemeriksa Kira-Kira 2'],
                'pentadbir'          => false,
            ],
        ];

        $senarai = [];

        foreach ($jawatanUtama as $spec) {
            $ajkBaru = $ajkSesi->first(fn ($c) => in_array($c->jawatan, $spec['match'], true));
            $ajkLama = $ajkTerdahulu->first(fn ($c) => in_array($c->jawatan, $spec['match'], true));
            $rekodPertukaran = $semuaPertukaran->firstWhere('surau_user_jawatan', $spec['surau_user_jawatan']);

            if ($rekodPertukaran) {
                $lamaNama = $rekodPertukaran->dari?->name ?? $ajkLama?->nama;
                $lamaEmel = $rekodPertukaran->dari?->email ?? $ajkLama?->email;
                $baharuNama = $rekodPertukaran->kepada?->name ?? $rekodPertukaran->calon_nama ?? $ajkBaru?->nama ?? '-';
                $baharuEmel = $rekodPertukaran->kepada?->email ?? $rekodPertukaran->calon_email ?? $ajkBaru?->email ?? '';
                $baharuTel = $ajkBaru?->no_tel ?? $rekodPertukaran->calon_no_tel ?? '';

                if ($rekodPertukaran->status === 'DITERIMA') {
                    $statusLabel = $rekodPertukaran->dari_user_id
                        ? 'Serah Tugas Selesai (Akses Lama Dinyahaktif)'
                        : 'Pelantikan Diterima (Akaun Aktif)';
                    $statusKelas = 'bg-success-subtle text-success border-success-subtle';
                    $statusIkon = 'fa-circle-check';
                    $nota = $rekodPertukaran->diputuskan_at
                        ? 'Diterima pada ' . $rekodPertukaran->diputuskan_at->format('d/m/Y, h:i A')
                        : null;
                } elseif ($rekodPertukaran->status === 'MENUNGGU') {
                    $statusLabel = 'Menunggu Setuju Terima';
                    $statusKelas = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                    $statusIkon = 'fa-hourglass-half';
                    $nota = trim(
                        ($rekodPertukaran->dari_user_id ? 'Pegawai lama kekal aktif sehingga diterima. ' : '')
                        . ($rekodPertukaran->tamat_at ? 'Tamat tempoh: ' . $rekodPertukaran->tamat_at->format('d/m/Y') : '')
                    ) ?: null;
                } elseif ($rekodPertukaran->status === 'DITOLAK') {
                    $statusLabel = 'Ditolak Oleh Calon';
                    $statusKelas = 'bg-danger-subtle text-danger border-danger-subtle';
                    $statusIkon = 'fa-circle-xmark';
                    $nota = $rekodPertukaran->diputuskan_at
                        ? 'Ditolak pada ' . $rekodPertukaran->diputuskan_at->format('d/m/Y, h:i A')
                        : null;
                } else {
                    $statusLabel = 'Serah Tugas (' . $rekodPertukaran->status . ')';
                    $statusKelas = 'bg-secondary-subtle text-secondary border-secondary-subtle';
                    $statusIkon = 'fa-circle-info';
                    $nota = null;
                }
            } elseif ($spec['pentadbir']) {
                $calonRekod = is_array($mesyuarat->pentadbir_calon) ? $mesyuarat->pentadbir_calon : [];
                $lamaNama = $ajkLama?->nama ?? $pentadbirSemasa?->name ?? null;
                $lamaEmel = $ajkLama?->email ?? $pentadbirSemasa?->email ?? null;
                $baharuNama = $ajkBaru?->nama ?? ($calonRekod['nama'] ?? null);
                $baharuEmel = $ajkBaru?->email ?? ($calonRekod['email'] ?? null);
                $baharuTel = $ajkBaru?->no_tel ?? ($calonRekod['no_tel'] ?? null);

                $sama = $baharuNama !== null && (
                    (!$ubahPentadbir && $mesyuarat->pentadbir_pilihan === 'KEKAL')
                    || $samaIndividu($lamaNama, $lamaEmel, $baharuNama, $baharuEmel)
                );

                if (!$baharuNama) {
                    $statusLabel = 'Belum Dilengkapkan';
                    $statusKelas = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                    $statusIkon = 'fa-triangle-exclamation';
                    $nota = 'Sila lengkapkan jawatan Setiausaha di Bahagian B.';
                } elseif ($sama) {
                    $statusLabel = $disahkan ? 'Kekal Aktif' : 'Kekal (Tiada Serah Tugas)';
                    $statusKelas = 'bg-success-subtle text-success border-success-subtle';
                    $statusIkon = 'fa-user-check';
                    $nota = null;
                } else {
                    $statusLabel = $disahkan
                        ? 'Perlu Serah Tugas'
                        : 'Serah Tugas (Selepas Disahkan JAWI)';
                    $statusKelas = 'bg-primary-subtle text-primary border-primary-subtle';
                    $statusIkon = 'fa-arrows-rotate';
                    $nota = 'Akses lama kekal sehingga calon baharu klik Setuju Terima.';
                }
            } else {
                $lamaNama = $ajkLama?->nama;
                $lamaEmel = $ajkLama?->email;
                $baharuNama = $ajkBaru?->nama;
                $baharuEmel = $ajkBaru?->email;
                $baharuTel = $ajkBaru?->no_tel;
                $sama = $ajkLama && $ajkBaru && $samaIndividu($lamaNama, $lamaEmel, $baharuNama, $baharuEmel);

                if (!$baharuNama) {
                    $statusLabel = 'Belum Dilengkapkan';
                    $statusKelas = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                    $statusIkon = 'fa-triangle-exclamation';
                    $nota = null;
                } elseif ($disahkan) {
                    if ($ajkLama && !$sama) {
                        $statusLabel = 'Bertukar Selesai (Akaun Baharu Aktif & Akses Lama Dinyahaktif)';
                        $statusKelas = 'bg-success-subtle text-success border-success-subtle';
                        $statusIkon = 'fa-circle-check';
                    } elseif ($sama) {
                        $statusLabel = 'Kekal Aktif';
                        $statusKelas = 'bg-success-subtle text-success border-success-subtle';
                        $statusIkon = 'fa-user-check';
                    } else {
                        $statusLabel = 'Akaun Diaktifkan';
                        $statusKelas = 'bg-success-subtle text-success border-success-subtle';
                        $statusIkon = 'fa-circle-check';
                    }
                    $nota = null;
                } else {
                    if ($ajkLama && !$sama) {
                        $statusLabel = 'Serah Tugas & Setuju Terima (Selepas Disahkan JAWI)';
                        $statusKelas = 'bg-primary-subtle text-primary border-primary-subtle';
                        $statusIkon = 'fa-arrows-rotate';
                        $nota = 'Akses pegawai lama kekal sementara sehingga calon baharu klik Setuju Terima.';
                    } elseif ($sama) {
                        $statusLabel = 'Kekal (Tiada Pertukaran)';
                        $statusKelas = 'bg-light text-secondary border';
                        $statusIkon = 'fa-user-check';
                        $nota = null;
                    } else {
                        $statusLabel = 'Perlu Setuju Terima (Selepas Disahkan JAWI)';
                        $statusKelas = 'bg-primary-subtle text-primary border-primary-subtle';
                        $statusIkon = 'fa-user-plus';
                        $nota = 'Calon baharu akan menerima pautan untuk Setuju Terima pelantikan.';
                    }
                }
            }

            $senarai[] = [
                'kunci'        => $spec['kunci'],
                'jawatan'      => $spec['jawatan'],
                'peranan'      => $spec['peranan'],
                'lama_nama'    => $lamaNama,
                'lama_emel'    => $lamaEmel,
                'baharu_nama'  => $baharuNama,
                'baharu_emel'  => $baharuEmel,
                'baharu_tel'   => $baharuTel,
                'status_label' => $statusLabel,
                'status_kelas' => $statusKelas,
                'status_ikon'  => $statusIkon,
                'nota'         => $nota,
            ];
        }

        $ajkTambahanSistem = $ajkSesi
            ->filter(fn ($c) => $c->is_system_user && !in_array($c->jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira'], true))
            ->values();

        return [
            'sesi_terdahulu'       => $sesiTerdahulu,
            'senarai'              => $senarai,
            'ajk_tambahan_sistem'  => $ajkTambahanSistem,
        ];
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
