<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\User;
use App\Mail\KeputusanAliranBulananMail;
use App\Mail\NotifikasiAuditTahunanV2Mail;
use App\Mail\NotifikasiTutupBulanV2Mail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class KewanganPintarController extends Controller
{
    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();
        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }

    /**
     * Dapatkan Baki Pembukaan Tahun bagi surau (atau bina lalai jika tiada)
     */
    private function dapatkanTetapan(Surau $surau, int $tahun): SurauKewanganV2Tetapan
    {
        return SurauKewanganV2Tetapan::firstOrCreate(
            ['surau_id' => $surau->id, 'tahun' => $tahun],
            [
                'baki_awal_tunai' => 0.00,
                'baki_awal_bank' => 0.00,
                'nama_bank' => $surau->nama_bank,
                'no_akaun_bank' => $surau->no_akaun_bank,
            ]
        );
    }

    /**
     * Kira Baki Bawa Ke Hadapan bagi bulan tertentu
     */
    public function kiraBakiBawaKeHadapan(Surau $surau, string $bulanTahun): float
    {
        $tahun = (int) substr($bulanTahun, 0, 4);
        $bulanAngka = (int) substr($bulanTahun, 5, 2);

        $tetapan = $this->dapatkanTetapan($surau, $tahun);
        $bakiTerkumpul = (float) $tetapan->jumlah_baki_awal;

        if ($bulanAngka === 1) {
            return $bakiTerkumpul;
        }

        // Semak rekod penutupan bulan-bulan sebelumnya dalam tahun yang sama
        for ($b = 1; $b < $bulanAngka; $b++) {
            $prevBulanStr = sprintf('%04d-%02d', $tahun, $b);
            $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                ->where('bulan_tahun', $prevBulanStr)
                ->first();

            if ($tutup && $tutup->status === 'DISAHKAN') {
                $bakiTerkumpul = (float) $tutup->baki_akhir_buku;
            } else {
                // Kiraan langsung dari transaksi jika belum disahkan
                $masuk = (float) SurauKewanganV2Transaksi::where('surau_id', $surau->id)
                    ->where('bulan_tahun', $prevBulanStr)
                    ->where('jenis', 'PENDAPATAN')
                    ->sum('jumlah');
                $keluar = (float) SurauKewanganV2Transaksi::where('surau_id', $surau->id)
                    ->where('bulan_tahun', $prevBulanStr)
                    ->where('jenis', 'PERBELANJAAN')
                    ->sum('jumlah');
                $bakiTerkumpul += ($masuk - $keluar);
            }
        }

        return $bakiTerkumpul;
    }

    /**
     * Halaman Utama Pusat Kewangan V2 (Harian / Bulanan / Tahunan)
     */
    public function index(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();
        $viewAktif = $request->get('view', 'bulanan'); // harian, bulanan, tahunan

        $bulanDipilih = $request->get('bulan', date('Y-m'));
        $tarikhDipilih = $request->get('tarikh', date('Y-m-d'));
        $tahunDefault = ($viewAktif === 'bulanan' && preg_match('/^\d{4}-\d{2}$/', $bulanDipilih))
            ? (int) substr($bulanDipilih, 0, 4)
            : (int) date('Y');
        $tahunSemasa = (int) $request->get('tahun', $tahunDefault);

        $tetapanTahun = $this->dapatkanTetapan($surau, $tahunSemasa);

        // -------------------------------------------------------------
        // 1. DATA PAPARAN HARIAN
        // -------------------------------------------------------------
        $harianTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereDate('tarikh', $tarikhDipilih)
            ->orderByDesc('id')
            ->get();
        $harianPendapatan = (float) $harianTransaksi->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $harianPerbelanjaan = (float) $harianTransaksi->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $harianBaki = $harianPendapatan - $harianPerbelanjaan;

        // Semak status bulan bagi tarikh harian (hanya terkunci apabila telah disahkan Pengerusi Surau)
        $bulanTarikhHarian = Carbon::parse($tarikhDipilih)->format('Y-m');
        $tutupHarian = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulanTarikhHarian)
            ->first();
        $isHarianTerkunci = $tutupHarian && $tutupHarian->status === 'DISAHKAN';

        // -------------------------------------------------------------
        // 2. DATA PAPARAN BULANAN
        // -------------------------------------------------------------
        $bulananTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulanDipilih)
            ->orderBy('tarikh', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $bulananPendapatan = (float) $bulananTransaksi->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $bulananPerbelanjaan = (float) $bulananTransaksi->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $bulananLebihan = $bulananPendapatan - $bulananPerbelanjaan;

        $bakiBawaKeHadapan = $this->kiraBakiBawaKeHadapan($surau, $bulanDipilih);
        $bakiAkhirBuku = $bakiBawaKeHadapan + $bulananLebihan;

        $tutupBulan = SurauKewanganV2TutupBulan::firstOrCreate(
            ['surau_id' => $surau->id, 'bulan_tahun' => $bulanDipilih],
            [
                'baki_bawa_kehadapan' => $bakiBawaKeHadapan,
                'jumlah_pendapatan' => $bulananPendapatan,
                'jumlah_perbelanjaan' => $bulananPerbelanjaan,
                'baki_akhir_buku' => $bakiAkhirBuku,
                'status' => 'DRAF',
            ]
        );

        // Kemaskini baki automatik selagi bulan belum disahkan oleh Pengerusi Surau
        if ($tutupBulan->status !== 'DISAHKAN') {
            $tutupBulan->update([
                'baki_bawa_kehadapan' => $bakiBawaKeHadapan,
                'jumlah_pendapatan' => $bulananPendapatan,
                'jumlah_perbelanjaan' => $bulananPerbelanjaan,
                'baki_akhir_buku' => $bakiAkhirBuku,
                'perbezaan_rekod_bank' => $tutupBulan->baki_penyata_bank !== null 
                    ? ($bakiAkhirBuku - (float) $tutupBulan->baki_penyata_bank) 
                    : 0.00,
            ]);
        }

        // -------------------------------------------------------------
        // 3. DATA PAPARAN TAHUNAN
        // -------------------------------------------------------------
        $tahunanTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahunSemasa)
            ->get();
        $tahunanPendapatan = (float) $tahunanTransaksi->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $tahunanPerbelanjaan = (float) $tahunanTransaksi->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $tahunanLebihan = $tahunanPendapatan - $tahunanPerbelanjaan;

        $pendapatanByKategori = $tahunanTransaksi->where('jenis', 'PENDAPATAN')->groupBy('kategori')->map->sum('jumlah');
        $perbelanjaanByKategori = $tahunanTransaksi->where('jenis', 'PERBELANJAAN')->groupBy('kategori')->map->sum('jumlah');

        $senaraiTutupTahun = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahunSemasa}-%")
            ->get()
            ->keyBy('bulan_tahun');

        $bulanMatriks = [];
        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
            5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
        ];

        for ($b = 1; $b <= 12; $b++) {
            $keyBulan = sprintf('%04d-%02d', $tahunSemasa, $b);
            $txBulan = $tahunanTransaksi->filter(fn ($t) => $t->bulan_tahun === $keyBulan);
            $tutup = $senaraiTutupTahun->get($keyBulan);

            $bulanMatriks[] = [
                'kod' => $keyBulan,
                'nama' => $namaBulanList[$b],
                'pendapatan' => (float) $txBulan->where('jenis', 'PENDAPATAN')->sum('jumlah'),
                'perbelanjaan' => (float) $txBulan->where('jenis', 'PERBELANJAAN')->sum('jumlah'),
                'baki_bawa_kehadapan' => $tutup ? $tutup->baki_bawa_kehadapan : 0.00,
                'baki_akhir_buku' => $tutup ? $tutup->baki_akhir_buku : 0.00,
                'baki_penyata_bank' => $tutup?->baki_penyata_bank,
                'fail_penyata_bank_path' => $tutup?->fail_penyata_bank_path,
                'status' => $tutup?->status ?? 'DRAF',
                'catatan_pengerusi' => $tutup?->catatan_pengerusi,
            ];
        }

        // Senarai Bulan yang terkunci (telah DISAHKAN oleh Pengerusi Surau) untuk modal datepicker
        $senaraiBulanTerkunci = $senaraiTutupTahun
            ->filter(fn ($t) => $t->status === 'DISAHKAN')
            ->keys()
            ->values()
            ->all();

        // Rekod Pengesahan Penyata Tahunan & Audit V2
        $penyataTahunan = SurauKewanganV2PenyataTahunan::firstOrCreate(
            ['surau_id' => $surau->id, 'tahun' => $tahunSemasa],
            [
                'baki_awal_1jan' => $tetapanTahun->jumlah_baki_awal,
                'total_pendapatan' => $tahunanPendapatan,
                'total_perbelanjaan' => $tahunanPerbelanjaan,
                'lebihan_kurangan' => $tahunanLebihan,
                'baki_akhir_31dis' => ($tetapanTahun->jumlah_baki_awal + $tahunanLebihan),
                'status_keseluruhan' => 'DRAF',
            ]
        );

        if ($penyataTahunan->status_keseluruhan === 'DRAF') {
            $penyataTahunan->update([
                'baki_awal_1jan' => $tetapanTahun->jumlah_baki_awal,
                'total_pendapatan' => $tahunanPendapatan,
                'total_perbelanjaan' => $tahunanPerbelanjaan,
                'lebihan_kurangan' => $tahunanLebihan,
                'baki_akhir_31dis' => ($tetapanTahun->jumlah_baki_awal + $tahunanLebihan),
            ]);
        }

        // Semak adakah semua 12 bulan telah disahkan pengerusi
        $semuaBulanDisahkan = count($bulanMatriks) === 12 && collect($bulanMatriks)->every(fn ($bm) => $bm['status'] === 'DISAHKAN');

        // Statistik Prasyarat & Penjejak Langkah AGM Tahunan
        $bulanKoleksi = collect($bulanMatriks);
        $jumlahBulanDisahkan = $bulanKoleksi->where('status', 'DISAHKAN')->count();
        $jumlahBulanMenunggu = $bulanKoleksi->where('status', 'MENUNGGU')->count();
        $jumlahBulanKuiri = $bulanKoleksi->where('status', 'KUIRI')->count();
        $jumlahBulanDraf = $bulanKoleksi->where('status', 'DRAF')->count();
        $peratusSelesaiBulan = (int) round(($jumlahBulanDisahkan / 12) * 100);

        $bulanPerluTindakan = $bulanKoleksi->firstWhere('status', 'KUIRI')
            ?? $bulanKoleksi->firstWhere('status', 'DRAF')
            ?? $bulanKoleksi->firstWhere('status', 'MENUNGGU');

        $isBakiAwalDitetapkan = ($tetapanTahun->jumlah_baki_awal > 0) || ($tetapanTahun->baki_awal_tunai > 0 || $tetapanTahun->baki_awal_bank > 0);
        $tutupJanuariTahun = $senaraiTutupTahun->get(sprintf('%04d-01', $tahunSemasa));
        $isBakiAwalTerkunci = $tutupJanuariTahun && $tutupJanuariTahun->status === 'DISAHKAN';

        return view('surau.kewangan_v2.index', compact(
            'surau',
            'sesi',
            'viewAktif',
            'tahunSemasa',
            'bulanDipilih',
            'tarikhDipilih',
            'tetapanTahun',
            'harianTransaksi',
            'harianPendapatan',
            'harianPerbelanjaan',
            'harianBaki',
            'isHarianTerkunci',
            'bulananTransaksi',
            'bulananPendapatan',
            'bulananPerbelanjaan',
            'bulananLebihan',
            'bakiBawaKeHadapan',
            'bakiAkhirBuku',
            'tutupBulan',
            'tahunanTransaksi',
            'tahunanPendapatan',
            'tahunanPerbelanjaan',
            'tahunanLebihan',
            'pendapatanByKategori',
            'perbelanjaanByKategori',
            'bulanMatriks',
            'senaraiBulanTerkunci',
            'penyataTahunan',
            'semuaBulanDisahkan',
            'jumlahBulanDisahkan',
            'jumlahBulanMenunggu',
            'jumlahBulanKuiri',
            'jumlahBulanDraf',
            'peratusSelesaiBulan',
            'bulanPerluTindakan',
            'isBakiAwalDitetapkan',
            'isBakiAwalTerkunci'
        ));
    }

    /**
     * Senarai Tahun Kewangan Surau (Terkini di atas)
     * Memberi pilihan kepada Bendahari untuk melihat maklumat kewangan
     * melalui Form (Lejar & Penyata Tahunan) atau Report (PDF).
     */
    public function senaraiTahunan()
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        // 1. Dapatkan semua tahun unik yang mempunyai rekod kewangan atau sesi AGM
        $tahunDariTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereNotNull('tarikh')
            ->selectRaw('YEAR(tarikh) as thn')
            ->pluck('thn');

        $tahunDariTetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->pluck('tahun');

        $tahunDariPenyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->pluck('tahun');

        $tahunDariTutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->whereNotNull('bulan_tahun')
            ->get()
            ->map(fn ($tb) => (int) substr($tb->bulan_tahun, 0, 4));

        // Sertakan juga tahun yang diliputi oleh setiap Sesi AGM surau
        $tahunDariSesi = \App\Models\SurauAgmSesi::where('surau_id', $surau->id)
            ->with('mesyuarat')
            ->get()
            ->flatMap(function ($s) {
                $years = [];
                if ($s->tahun_mula) {
                    $years[] = (int) $s->tahun_mula;
                    $years[] = (int) $s->tahun_mula + 1; // Tahun operasi kewangan penuh dibentang AGM Bil. 2
                }
                foreach ($s->mesyuarat as $m) {
                    $years[] = (int) $m->tahunKewangan();
                }
                return $years;
            });

        // Gabungkan dan pastikan sekurang-kurangnya tahun semasa wujud
        $tahunSemasa = (int) date('Y');
        $senaraiTahun = collect([$tahunSemasa])
            ->merge($tahunDariTransaksi)
            ->merge($tahunDariTetapan)
            ->merge($tahunDariPenyata)
            ->merge($tahunDariTutup)
            ->merge($tahunDariSesi)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        // 2. Kumpulkan statistik & ringkasan kewangan bagi setiap tahun
        $dataTahunan = $senaraiTahun->map(function ($tahun) use ($surau, $sesi) {
            $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->where('tahun', $tahun)->first();
            $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? 0.0);

            $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
                ->whereYear('tarikh', $tahun)
                ->get();

            $totalPendapatan = (float) $transaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
            $totalPerbelanjaan = (float) $transaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
            $lebihanKurangan = $totalPendapatan - $totalPerbelanjaan;
            $bakiBukuAkhir = $bakiAwal + $lebihanKurangan;
            $bilanganTransaksi = $transaksiTahun->count();

            // Status 12 bulan tutup
            $senaraiTutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                ->where('bulan_tahun', 'like', "{$tahun}-%")
                ->get();

            $bulanDisahkan = $senaraiTutup->where('status', 'DISAHKAN')->count();
            $bulanMenunggu = $senaraiTutup->where('status', 'MENUNGGU')->count();
            $bulanKuiri = $senaraiTutup->where('status', 'KUIRI')->count();

            // Penyata Tahunan & Audit
            $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->where('tahun', $tahun)->first();
            $statusAudit = $penyata?->status_keseluruhan ?? 'DRAF';

            // Padanan Sesi AGM bagi tahun ini
            $sesiTahun = $surau->sesiBagiTahun($tahun);
            $mesyuaratAgm2 = $sesiTahun?->mesyuarat()->where('bilangan', 2)->first();
            $adakahTahunAgm2 = ($mesyuaratAgm2 && $mesyuaratAgm2->tahunKewangan() === $tahun);

            return [
                'tahun' => $tahun,
                'baki_awal' => $bakiAwal,
                'total_pendapatan' => $totalPendapatan,
                'total_perbelanjaan' => $totalPerbelanjaan,
                'lebihan_kurangan' => $lebihanKurangan,
                'baki_buku_akhir' => $bakiBukuAkhir,
                'bilangan_transaksi' => $bilanganTransaksi,
                'bulan_disahkan' => $bulanDisahkan,
                'bulan_menunggu' => $bulanMenunggu,
                'bulan_kuiri' => $bulanKuiri,
                'penyata' => $penyata,
                'status_audit' => $statusAudit,
                'status_pengerusi' => $penyata?->status_pengerusi ?? 'DRAF',
                'status_pemeriksa_1' => $penyata?->status_pemeriksa_1 ?? 'DRAF',
                'status_pemeriksa_2' => $penyata?->status_pemeriksa_2 ?? 'DRAF',
                'sesi' => $sesiTahun,
                'sesi_label' => $sesiTahun ? 'Sesi ' . $sesiTahun->label : null,
                'is_sesi_semasa' => $sesiTahun && $sesi && ($sesiTahun->id === $sesi->id),
                'mesyuarat_agm2' => $mesyuaratAgm2,
                'adakah_tahun_agm2' => $adakahTahunAgm2,
            ];
        });

        return view('surau.kewangan_v2.tahunan_index', compact('surau', 'sesi', 'dataTahunan', 'tahunSemasa'));
    }

    /**
     * Paparan Borang Maklumat Kewangan Tahunan Khusus (Dedicated Annual Form)
     * Memaparkan maklumat lengkap tahun yang dipilih:
     * - Kad Ringkasan Kewangan Eksekutif (Baki Awal, Pendapatan, Perbelanjaan, Baki Akhir)
     * - Borang Pengesahan & Audit Penyata AGM Bil. 2 (Pengerusi, Pemeriksa 1 & 2)
     * - Jadual Matriks 12 Bulan Penutupan & Penyata Bank bagi tahun tersebut
     * - Pecahan Kategori Pendapatan & Perbelanjaan
     */
    public function showTahunan(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa();

        $bulanPilihan = $request->get('bulan'); // cth '2026-03' atau null (semua bulan)
        $jenisPilihan = $request->get('jenis'); // 'PENDAPATAN', 'PERBELANJAAN' atau null
        $kategoriPilihan = $request->get('kategori');
        $carian = trim((string) $request->get('carian'));
        $tabAktif = $request->get('tab', 'penyata'); // 'penyata' atau 'lejar' atau 'kategori'

        $tetapanTahun = $this->dapatkanTetapan($surau, $tahun);
        $bakiAwalTahun = (float) $tetapanTahun->jumlah_baki_awal;

        $tahunanTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahun)
            ->orderBy('tarikh', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $tahunanPendapatan = (float) $tahunanTransaksi->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $tahunanPerbelanjaan = (float) $tahunanTransaksi->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $tahunanLebihan = $tahunanPendapatan - $tahunanPerbelanjaan;
        $bakiAkhirTahun = $bakiAwalTahun + $tahunanLebihan;

        $pendapatanByKategori = $tahunanTransaksi->where('jenis', 'PENDAPATAN')->groupBy('kategori')->map->sum('jumlah');
        $perbelanjaanByKategori = $tahunanTransaksi->where('jenis', 'PERBELANJAAN')->groupBy('kategori')->map->sum('jumlah');

        $senaraiTutupTahun = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->get()
            ->keyBy('bulan_tahun');

        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
            5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
        ];

        $bulanMatriks = [];
        for ($b = 1; $b <= 12; $b++) {
            $keyBulan = sprintf('%04d-%02d', $tahun, $b);
            $txBulan = $tahunanTransaksi->filter(fn ($t) => $t->bulan_tahun === $keyBulan);
            $tutup = $senaraiTutupTahun->get($keyBulan);

            $bulanMatriks[] = [
                'kod' => $keyBulan,
                'nama' => $namaBulanList[$b],
                'pendapatan' => (float) $txBulan->where('jenis', 'PENDAPATAN')->sum('jumlah'),
                'perbelanjaan' => (float) $txBulan->where('jenis', 'PERBELANJAAN')->sum('jumlah'),
                'baki_bawa_kehadapan' => $tutup ? $tutup->baki_bawa_kehadapan : 0.00,
                'baki_akhir_buku' => $tutup ? $tutup->baki_akhir_buku : 0.00,
                'baki_penyata_bank' => $tutup?->baki_penyata_bank,
                'fail_penyata_bank_path' => $tutup?->fail_penyata_bank_path,
                'status' => $tutup?->status ?? 'DRAF',
                'catatan_pengerusi' => $tutup?->catatan_pengerusi,
            ];
        }

        $bulanKoleksi = collect($bulanMatriks);
        $jumlahBulanDisahkan = $bulanKoleksi->where('status', 'DISAHKAN')->count();
        $jumlahBulanMenunggu = $bulanKoleksi->where('status', 'MENUNGGU')->count();
        $jumlahBulanKuiri = $bulanKoleksi->where('status', 'KUIRI')->count();
        $semuaBulanDisahkan = ($jumlahBulanDisahkan === 12);

        $penyataTahunan = SurauKewanganV2PenyataTahunan::firstOrCreate(
            ['surau_id' => $surau->id, 'tahun' => $tahun],
            [
                'baki_awal_1jan' => $bakiAwalTahun,
                'total_pendapatan' => $tahunanPendapatan,
                'total_perbelanjaan' => $tahunanPerbelanjaan,
                'lebihan_kurangan' => $tahunanLebihan,
                'baki_akhir_31dis' => $bakiAkhirTahun,
                'status_keseluruhan' => 'DRAF',
            ]
        );

        if ($penyataTahunan->status_keseluruhan === 'DRAF') {
            $penyataTahunan->update([
                'baki_awal_1jan' => $bakiAwalTahun,
                'total_pendapatan' => $tahunanPendapatan,
                'total_perbelanjaan' => $tahunanPerbelanjaan,
                'lebihan_kurangan' => $tahunanLebihan,
                'baki_akhir_31dis' => $bakiAkhirTahun,
            ]);
        }

        // Tapis transaksi lejar mengikut parameter jika ada
        $filteredTransaksi = $tahunanTransaksi;
        if ($bulanPilihan) {
            $filteredTransaksi = $filteredTransaksi->where('bulan_tahun', $bulanPilihan);
        }
        if ($jenisPilihan) {
            $filteredTransaksi = $filteredTransaksi->where('jenis', $jenisPilihan);
        }
        if ($kategoriPilihan) {
            $filteredTransaksi = $filteredTransaksi->where('kategori', $kategoriPilihan);
        }
        if ($carian) {
            $filteredTransaksi = $filteredTransaksi->filter(function ($t) use ($carian) {
                return str_contains(strtolower($t->keterangan ?? ''), strtolower($carian))
                    || str_contains(strtolower($t->no_resit_baucar ?? ''), strtolower($carian))
                    || str_contains(strtolower($t->kategori ?? ''), strtolower($carian));
            });
        }

        // Kumpulan transaksi mengikut kategori untuk Tab Pendapatan & Tab Perbelanjaan (seperti view audit)
        $transaksiPendapatanGrouped = $tahunanTransaksi
            ->where('jenis', 'PENDAPATAN')
            ->groupBy('kategori');

        $transaksiPerbelanjaanGrouped = $tahunanTransaksi
            ->where('jenis', 'PERBELANJAAN')
            ->groupBy('kategori');

        // Kategori-kategori sedia ada untuk filter
        $senaraiKategori = $tahunanTransaksi->pluck('kategori')->filter()->unique()->values();

        // Dapatkan senarai semua tahun untuk dropdown pemilihan tahun
        $tahunDariTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->selectRaw('YEAR(tarikh) as thn')->pluck('thn');
        $tahunDariTetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->pluck('tahun');
        $tahunDariSesi = \App\Models\SurauAgmSesi::where('surau_id', $surau->id)->get()->flatMap(fn ($s) => [(int) $s->tahun_mula, (int) $s->tahun_mula + 1]);
        $senaraiTahunLain = collect([(int) date('Y'), $tahun])
            ->merge($tahunDariTransaksi)
            ->merge($tahunDariTetapan)
            ->merge($tahunDariSesi)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        // Dapatkan nama pegawai (Bendahari, Pengerusi, Pemeriksa 1 & 2)
        $ajkList = $sesi ? \App\Models\SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();
        $namaBendahari = $ajkList->first(fn($c) => stripos($c->jawatan, 'bendahari') !== false)?->nama ?? 'Bendahari Surau';
        $namaPengerusi = $ajkList->first(fn($c) => stripos($c->jawatan, 'pengerusi') !== false && stripos($c->jawatan, 'timbalan') === false && stripos($c->jawatan, 'naib') === false)?->nama ?? 'Pengerusi Surau';
        $namaPemeriksa1 = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '1') || stripos($c->jawatan, 'satu') !== false))?->nama 
            ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(0)?->nama 
            ?? 'Pemeriksa Kira-Kira 1';
        $namaPemeriksa2 = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '2') || stripos($c->jawatan, 'dua') !== false))?->nama 
            ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(1)?->nama 
            ?? 'Pemeriksa Kira-Kira 2';

        return view('surau.kewangan_v2.tahunan_show', compact(
            'surau',
            'sesi',
            'tahun',
            'tetapanTahun',
            'bakiAwalTahun',
            'tahunanTransaksi',
            'filteredTransaksi',
            'transaksiPendapatanGrouped',
            'transaksiPerbelanjaanGrouped',
            'tahunanPendapatan',
            'tahunanPerbelanjaan',
            'tahunanLebihan',
            'bakiAkhirTahun',
            'pendapatanByKategori',
            'perbelanjaanByKategori',
            'bulanMatriks',
            'penyataTahunan',
            'semuaBulanDisahkan',
            'jumlahBulanDisahkan',
            'jumlahBulanMenunggu',
            'jumlahBulanKuiri',
            'senaraiTutupTahun',
            'senaraiKategori',
            'senaraiTahunLain',
            'bulanPilihan',
            'jenisPilihan',
            'kategoriPilihan',
            'carian',
            'tabAktif',
            'namaBendahari',
            'namaPengerusi',
            'namaPemeriksa1',
            'namaPemeriksa2'
        ));
    }

    /**
     * Paparan Borang Buku Lejar Transaksi Tahunan Khusus
     * Memaparkan keseluruhan senarai transaksi tahun tersebut dengan penapis bulan / jenis / carian,
     * pengiraan baki progresif tahunan (dari 1 Jan hingga 31 Dis),
     * serta butang cetak PDF & eksport.
     */
    public function lejarTahunan(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        $bulanPilihan = $request->get('bulan'); // cth '2026-03' atau null (semua bulan)
        $jenisPilihan = $request->get('jenis'); // 'PENDAPATAN', 'PERBELANJAAN' atau null
        $kategoriPilihan = $request->get('kategori');
        $carian = trim((string) $request->get('carian'));

        $tetapanTahun = $this->dapatkanTetapan($surau, $tahun);
        $bakiAwalTahun = (float) $tetapanTahun->jumlah_baki_awal;

        // Ambil semua transaksi bagi tahun tersebut disusun mengikut kronologi tarikh
        $queryTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahun)
            ->orderBy('tarikh', 'asc')
            ->orderBy('id', 'asc');

        if ($bulanPilihan) {
            $queryTransaksi->where('bulan_tahun', $bulanPilihan);
        }
        if ($jenisPilihan) {
            $queryTransaksi->where('jenis', $jenisPilihan);
        }
        if ($kategoriPilihan) {
            $queryTransaksi->where('kategori', $kategoriPilihan);
        }
        if ($carian) {
            $queryTransaksi->where(function ($q) use ($carian) {
                $q->where('keterangan', 'like', "%{$carian}%")
                  ->orWhere('no_resit_baucar', 'like', "%{$carian}%")
                  ->orWhere('kategori', 'like', "%{$carian}%");
            });
        }

        $senaraiTransaksi = $queryTransaksi->get();

        // Kiraan jumlah bagi tahun tersebut
        $semuaTransaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahun)
            ->get();
        $totalPendapatan = (float) $semuaTransaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $semuaTransaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $bakiAkhirTahun = $bakiAwalTahun + ($totalPendapatan - $totalPerbelanjaan);

        // Rekod penutupan bulan-bulan dalam tahun tersebut untuk semakan status lejar
        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->get()
            ->keyBy('bulan_tahun');

        $senaraiBulanTerkunci = $senaraiTutupBulan
            ->filter(fn ($t) => $t->status === 'DISAHKAN')
            ->keys()
            ->values()
            ->all();

        // Kategori-kategori sedia ada dalam tahun tersebut untuk filter
        $senaraiKategori = $semuaTransaksiTahun->pluck('kategori')->filter()->unique()->values();

        // Dapatkan senarai semua tahun untuk dropdown tukar tahun
        $tahunDariTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->selectRaw('YEAR(tarikh) as thn')->pluck('thn');
        $tahunDariTetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->pluck('tahun');
        $senaraiTahunLain = collect([(int) date('Y'), $tahun])
            ->merge($tahunDariTransaksi)
            ->merge($tahunDariTetapan)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        return view('surau.kewangan_v2.tahunan_lejar', compact(
            'surau',
            'sesi',
            'tahun',
            'tetapanTahun',
            'bakiAwalTahun',
            'senaraiTransaksi',
            'totalPendapatan',
            'totalPerbelanjaan',
            'bakiAkhirTahun',
            'senaraiTutupBulan',
            'senaraiBulanTerkunci',
            'senaraiKategori',
            'senaraiTahunLain',
            'bulanPilihan',
            'jenisPilihan',
            'kategoriPilihan',
            'carian'
        ));
    }

    /**
     * Simpan Tetapan Baki Pembukaan Tahunan V2
     */
    public function simpanTetapan(Request $request)
    {
        $surau = $this->activeSurau();
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2035'],
            'baki_awal_tunai' => ['required', 'numeric', 'min:0'],
            'baki_awal_bank' => ['required', 'numeric', 'min:0'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_akaun_bank' => ['nullable', 'string', 'max:50'],
        ]);

        $kodJanuari = sprintf('%04d-01', (int) $data['tahun']);
        $tutupJan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $kodJanuari)
            ->first();

        if ($tutupJan && $tutupJan->status === 'DISAHKAN') {
            return back()->with('error', "Baki awal tahun {$data['tahun']} tidak boleh dikemaskini kerana akaun bulan Januari ({$kodJanuari}) telah disahkan oleh Pengerusi Surau.");
        }

        SurauKewanganV2Tetapan::updateOrCreate(
            ['surau_id' => $surau->id, 'tahun' => $data['tahun']],
            $data
        );

        $this->selaraskanTutupBulan($surau, $kodJanuari);

        $redirectView = $request->input('redirect_view', 'tahunan');
        if ($redirectView === 'bulanan') {
            $bulanKembali = $request->input('redirect_bulan', $kodJanuari);
            return redirect()->route('surau.kewangan_v2.index', [
                'view' => 'bulanan',
                'bulan' => $bulanKembali,
            ])->with('success', 'Baki awal pembukaan (1 Jan ' . $data['tahun'] . ') berjaya dikemaskini.');
        }

        return redirect()->route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $data['tahun']])
            ->with('success', 'Baki pembukaan tahunan berjaya dikemaskini.');
    }

    /**
     * Kemaskini maklumat akaun bank rasmi surau (oleh Bendahari / Pentadbir Surau selepas AGM Bil. 1).
     */
    public function updateAkaunBank(Request $request)
    {
        $surau = $this->activeSurau();

        $data = $request->validate([
            'nama_bank'     => ['required', 'string', 'max:255'],
            'no_akaun_bank' => ['required', 'regex:/^[0-9]+$/', 'max:30'],
            'alamat_bank'   => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_bank.required'     => 'Nama bank wajib diisi.',
            'no_akaun_bank.required' => 'No. akaun bank wajib diisi.',
            'no_akaun_bank.regex'    => 'No. akaun bank hanya boleh mengandungi nombor.',
        ]);

        $surau->nama_bank     = trim($data['nama_bank']);
        $surau->no_akaun_bank = trim($data['no_akaun_bank']);
        if (array_key_exists('alamat_bank', $data) && trim((string) $data['alamat_bank']) !== '') {
            $surau->alamat_bank = trim((string) $data['alamat_bank']);
        }
        $surau->save();

        SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->where(function ($q) {
                $q->whereNull('nama_bank')->orWhere('nama_bank', '')
                  ->orWhereNull('no_akaun_bank')->orWhere('no_akaun_bank', '');
            })
            ->update([
                'nama_bank'     => $surau->nama_bank,
                'no_akaun_bank' => $surau->no_akaun_bank,
            ]);

        activity()
            ->useLog('kewangan')
            ->causedBy(Auth::user())
            ->performedOn($surau)
            ->log("Maklumat akaun bank '{$surau->nama_surau}' telah dikemaskini ({$surau->nama_bank} - {$surau->no_akaun_bank}).");

        $redirectView = $request->input('redirect_view', 'bulanan');
        $redirectParams = ['view' => $redirectView];
        if ($redirectView === 'bulanan' && $request->filled('redirect_bulan')) {
            $redirectParams['bulan'] = $request->input('redirect_bulan');
        } elseif ($redirectView === 'tahunan') {
            $redirectParams['tahun'] = $request->input('redirect_tahun', date('Y'));
        }

        return redirect()->route('surau.kewangan_v2.index', $redirectParams)
            ->with('success', "Maklumat akaun bank surau ({$surau->nama_bank} - {$surau->no_akaun_bank}) berjaya dikemaskini.");
    }

    /**
     * Padam / Tetapkan Semula Baki Awal (1 Januari) kepada RM 0.00
     * Hanya dibenarkan selagi bulan Januari belum disahkan oleh Pengerusi Surau.
     */
    public function padamTetapan(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $kodJanuari = sprintf('%04d-01', $tahun);

        $tutupJan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $kodJanuari)
            ->first();

        if ($tutupJan && $tutupJan->status === 'DISAHKAN') {
            return back()->with('error', "Baki awal tahun {$tahun} tidak boleh dipadam kerana akaun bulan Januari ({$kodJanuari}) telah disahkan oleh Pengerusi Surau.");
        }

        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        if ($tetapan) {
            $tetapan->update([
                'baki_awal_tunai' => 0.00,
                'baki_awal_bank' => 0.00,
            ]);
        }

        $this->selaraskanTutupBulan($surau, $kodJanuari);

        return redirect()->route('surau.kewangan_v2.index', [
            'view' => 'bulanan',
            'bulan' => $kodJanuari,
        ])->with('success', "Baki awal pembukaan (1 Jan {$tahun}) telah dipadam (ditetapkan semula kepada RM 0.00).");
    }

    /**
     * Selaraskan semula ringkasan tutup bulan (baki, jumlah pendapatan & perbelanjaan)
     * bagi bulan yang diubah serta bulan-bulan berikutnya dalam tahun sama yang belum disahkan.
     */
    private function selaraskanTutupBulan(Surau $surau, string $bulanTahun): void
    {
        $tahun = (int) substr($bulanTahun, 0, 4);
        $bulanMula = (int) substr($bulanTahun, 5, 2);

        for ($b = $bulanMula; $b <= 12; $b++) {
            $kodBulan = sprintf('%04d-%02d', $tahun, $b);
            $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                ->where('bulan_tahun', $kodBulan)
                ->first();

            if (!$tutup || $tutup->status === 'DISAHKAN') {
                continue;
            }

            $bakiBF = $this->kiraBakiBawaKeHadapan($surau, $kodBulan);
            $pendapatan = (float) SurauKewanganV2Transaksi::where('surau_id', $surau->id)
                ->where('bulan_tahun', $kodBulan)
                ->where('jenis', 'PENDAPATAN')
                ->sum('jumlah');
            $perbelanjaan = (float) SurauKewanganV2Transaksi::where('surau_id', $surau->id)
                ->where('bulan_tahun', $kodBulan)
                ->where('jenis', 'PERBELANJAAN')
                ->sum('jumlah');
            $bakiAkhir = $bakiBF + $pendapatan - $perbelanjaan;

            $tutup->update([
                'baki_bawa_kehadapan' => $bakiBF,
                'jumlah_pendapatan' => $pendapatan,
                'jumlah_perbelanjaan' => $perbelanjaan,
                'baki_akhir_buku' => $bakiAkhir,
                'perbezaan_rekod_bank' => $tutup->baki_penyata_bank !== null
                    ? ($bakiAkhir - (float) $tutup->baki_penyata_bank)
                    : 0.00,
            ]);
        }
    }

    /**
     * Tambah Transaksi Baharu V2
     */
    public function storeTransaksi(Request $request)
    {
        $surau = $this->activeSurau();

        $data = $request->validate([
            'tarikh' => ['required', 'date', 'before_or_equal:today'],
            'jenis' => ['required', 'in:PENDAPATAN,PERBELANJAAN'],
            'kategori' => ['required', 'string', 'max:100'],
            'kaedah_bayaran' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['required', 'string', 'max:500'],
            'jumlah' => ['required', 'numeric', 'min:0.01'],
            'no_resit_baucar' => ['nullable', 'string', 'max:100'],
            'fail_resit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $bulanTahun = Carbon::parse($data['tarikh'])->format('Y-m');

        // Sekatan: Hanya dikunci apabila bulan telah disahkan oleh Pengerusi Surau
        $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulanTahun)
            ->first();

        if ($tutup && $tutup->status === 'DISAHKAN') {
            return back()->with('error', "Transaksi tidak boleh direkodkan kerana bulan {$bulanTahun} telah disahkan oleh Pengerusi Surau.");
        }

        $resitPath = null;
        if ($request->hasFile('fail_resit')) {
            $resitPath = $request->file('fail_resit')->store("kewangan_v2/{$surau->id}/resit", 'public');
        }

        SurauKewanganV2Transaksi::create([
            'surau_id' => $surau->id,
            'tarikh' => $data['tarikh'],
            'bulan_tahun' => $bulanTahun,
            'jenis' => $data['jenis'],
            'kategori' => $data['kategori'],
            'kaedah_bayaran' => $data['kaedah_bayaran'] ?? 'BANK_TRANSFER',
            'keterangan' => $data['keterangan'],
            'jumlah' => $data['jumlah'],
            'no_resit_baucar' => $data['no_resit_baucar'] ?? null,
            'fail_resit_path' => $resitPath,
            'created_by' => Auth::id(),
        ]);

        $this->selaraskanTutupBulan($surau, $bulanTahun);

        $redirectView = $request->input('redirect_view', 'bulanan');
        if ($redirectView === 'harian') {
            return redirect()->route('surau.kewangan_v2.index', [
                'view' => 'harian',
                'tarikh' => $data['tarikh'],
            ])->with('success', 'Transaksi kewangan berjaya direkodkan.');
        }

        return redirect()->route('surau.kewangan_v2.index', [
            'view' => 'bulanan',
            'bulan' => $bulanTahun,
        ])->with('success', 'Transaksi kewangan berjaya direkodkan.');
    }

    /**
     * Kemaskini Transaksi V2
     */
    public function updateTransaksi(Request $request, SurauKewanganV2Transaksi $transaksi)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $transaksi->surau_id === (int) $surau->id, 403);

        $data = $request->validate([
            'tarikh' => ['required', 'date', 'before_or_equal:today'],
            'jenis' => ['required', 'in:PENDAPATAN,PERBELANJAAN'],
            'kategori' => ['required', 'string', 'max:100'],
            'kaedah_bayaran' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['required', 'string', 'max:500'],
            'jumlah' => ['required', 'numeric', 'min:0.01'],
            'no_resit_baucar' => ['nullable', 'string', 'max:100'],
            'fail_resit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $bulanTahunAsal = $transaksi->bulan_tahun;
        $bulanTahunBaharu = Carbon::parse($data['tarikh'])->format('Y-m');

        // Sekatan: Hanya dikunci apabila bulan asal atau bulan baharu telah disahkan oleh Pengerusi Surau
        $tutupAsal = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulanTahunAsal)
            ->first();

        if ($tutupAsal && $tutupAsal->status === 'DISAHKAN') {
            return back()->with('error', "Transaksi tidak boleh dikemaskini kerana bulan {$bulanTahunAsal} telah disahkan oleh Pengerusi Surau.");
        }

        if ($bulanTahunBaharu !== $bulanTahunAsal) {
            $tutupBaharu = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                ->where('bulan_tahun', $bulanTahunBaharu)
                ->first();
            if ($tutupBaharu && $tutupBaharu->status === 'DISAHKAN') {
                return back()->with('error', "Transaksi tidak boleh dipindahkan ke bulan {$bulanTahunBaharu} kerana bulan tersebut telah disahkan oleh Pengerusi Surau.");
            }
        }

        if ($request->hasFile('fail_resit')) {
            if ($transaksi->fail_resit_path && Storage::disk('public')->exists($transaksi->fail_resit_path)) {
                Storage::disk('public')->delete($transaksi->fail_resit_path);
            }
            $transaksi->fail_resit_path = $request->file('fail_resit')->store("kewangan_v2/{$surau->id}/resit", 'public');
        }

        $transaksi->tarikh = $data['tarikh'];
        $transaksi->bulan_tahun = $bulanTahunBaharu;
        $transaksi->jenis = $data['jenis'];
        $transaksi->kategori = $data['kategori'];
        $transaksi->kaedah_bayaran = $data['kaedah_bayaran'] ?? 'BANK_TRANSFER';
        $transaksi->keterangan = $data['keterangan'];
        $transaksi->jumlah = $data['jumlah'];
        $transaksi->no_resit_baucar = $data['no_resit_baucar'] ?? null;
        $transaksi->save();

        $this->selaraskanTutupBulan($surau, $bulanTahunAsal);
        if ($bulanTahunBaharu !== $bulanTahunAsal) {
            $this->selaraskanTutupBulan($surau, $bulanTahunBaharu);
        }

        return back()->with('success', 'Transaksi berjaya dikemaskini.');
    }

    /**
     * Padam Transaksi V2
     */
    public function destroyTransaksi(SurauKewanganV2Transaksi $transaksi)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $transaksi->surau_id === (int) $surau->id, 403);

        $bulanTahun = $transaksi->bulan_tahun;
        $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulanTahun)
            ->first();

        if ($tutup && $tutup->status === 'DISAHKAN') {
            return back()->with('error', 'Transaksi dalam bulan yang telah disahkan oleh Pengerusi Surau tidak boleh dipadam.');
        }

        if ($transaksi->fail_resit_path && Storage::disk('public')->exists($transaksi->fail_resit_path)) {
            Storage::disk('public')->delete($transaksi->fail_resit_path);
        }

        $transaksi->delete();

        $this->selaraskanTutupBulan($surau, $bulanTahun);

        return back()->with('success', 'Transaksi berjaya dipadam.');
    }

    /**
     * Muat Naik Penyata Bank Bulanan V2
     */
    public function uploadPenyataBank(Request $request)
    {
        $surau = $this->activeSurau();

        $data = $request->validate([
            'bulan_tahun' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_akaun_bank' => ['nullable', 'string', 'max:50'],
            'baki_penyata_bank' => ['required', 'numeric'],
            'tarikh_penyata' => ['nullable', 'date'],
            'fail_penyata' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $failPath = $request->file('fail_penyata')->store("kewangan_v2/{$surau->id}/penyata_bank", 'public');

        $tutup = SurauKewanganV2TutupBulan::firstOrNew([
            'surau_id' => $surau->id,
            'bulan_tahun' => $data['bulan_tahun'],
        ]);

        // Sentiasa rujuk kepada maklumat bank daripada profil surau (table suraus)
        $tutup->nama_bank = $surau->nama_bank ?: ($data['nama_bank'] ?? 'Bank Islam');
        $tutup->no_akaun_bank = $surau->no_akaun_bank ?: ($data['no_akaun_bank'] ?? '-');
        $tutup->baki_penyata_bank = $data['baki_penyata_bank'];
        $tutup->tarikh_penyata = $data['tarikh_penyata'] ?? null;
        $tutup->fail_penyata_bank_path = $failPath;
        $tutup->perbezaan_rekod_bank = $tutup->baki_akhir_buku - (float) $data['baki_penyata_bank'];
        $tutup->save();

        return redirect()->route('surau.kewangan_v2.index', [
            'view' => 'bulanan',
            'bulan' => $data['bulan_tahun']
        ])->with('success', 'Salinan Penyata Bank berjaya dimuat naik / dikemaskini.');
    }

    /**
     * Padam Penyata Bank Bulanan V2
     */
    public function deletePenyataBank(string $bulan)
    {
        $surau = $this->activeSurau();

        $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->first();

        if (!$tutup || !$tutup->fail_penyata_bank_path) {
            return back()->with('error', 'Tiada rekod penyata bank untuk dipadam.');
        }

        if (in_array($tutup->status, ['DISAHKAN', 'MENUNGGU'], true)) {
            return back()->with('error', 'Penyata bank tidak boleh dipadam kerana akaun bulan ini telah dikunci atau dihantar untuk pengesahan.');
        }

        if ($tutup->fail_penyata_bank_path && Storage::disk('public')->exists($tutup->fail_penyata_bank_path)) {
            Storage::disk('public')->delete($tutup->fail_penyata_bank_path);
        }

        $tutup->baki_penyata_bank = null;
        $tutup->tarikh_penyata = null;
        $tutup->fail_penyata_bank_path = null;
        $tutup->perbezaan_rekod_bank = 0.00;
        $tutup->save();

        return redirect()->route('surau.kewangan_v2.index', [
            'view' => 'bulanan',
            'bulan' => $bulan
        ])->with('success', 'Rekod penyata bank berjaya dipadam.');
    }

    /**
     * Tutup Akaun Bulanan & Hantar ke Pengerusi V2
     */
    public function hantarSemakanBulanan(Request $request)
    {
        $surau = $this->activeSurau();
        $bulan = $request->validate([
            'bulan_tahun' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ])['bulan_tahun'];

        // if ($bulan > date('Y-m')) {
        //     return back()->with('error', 'Laporan bagi bulan masa hadapan belum boleh dihantar.');
        // } tutup sekejap

        // Semakan Wajib: Salinan Penyata Bank mesti dimuat naik terlebih dahulu
        $tutupSemasa = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->first();

        if (!$tutupSemasa || empty($tutupSemasa->fail_penyata_bank_path)) {
            return back()->with('error', 'Sila muat naik Salinan Penyata Bank bagi bulan ini terlebih dahulu sebelum menutup akaun dan menghantar kepada Pengerusi.');
        }

        $bakiBF = $this->kiraBakiBawaKeHadapan($surau, $bulan);
        $pendapatan = (float) SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->where('jenis', 'PENDAPATAN')
            ->sum('jumlah');
        $perbelanjaan = (float) SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->where('jenis', 'PERBELANJAAN')
            ->sum('jumlah');
        $bakiAkhir = $bakiBF + $pendapatan - $perbelanjaan;

        $tutup = SurauKewanganV2TutupBulan::firstOrNew([
            'surau_id' => $surau->id,
            'bulan_tahun' => $bulan,
        ]);

        $tutup->baki_bawa_kehadapan = $bakiBF;
        $tutup->jumlah_pendapatan = $pendapatan;
        $tutup->jumlah_perbelanjaan = $perbelanjaan;
        $tutup->baki_akhir_buku = $bakiAkhir;
        $tutup->status = 'MENUNGGU';
        $tutup->tarikh_dihantar = now();
        $tutup->save();

        // Hantar emel pemberitahuan kepada Pengerusi Surau
        $this->hantarEmelNotifikasiPengerusi($surau, $tutup, $bulan);

        $namaBulanTeks = Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y');

        return redirect()->route('surau.kewangan_v2.index', [
            'view' => 'bulanan',
            'bulan' => $bulan
        ])->with('success', "Laporan aliran tunai bagi bulan {$namaBulanTeks} telah ditutup dan dihantar kepada Pengerusi berserta notifikasi e-mel.");
    }

    /**
     * Pembantu hantar emel notifikasi ke Pengerusi bila akaun ditutup
     */
    private function hantarEmelNotifikasiPengerusi(Surau $surau, SurauKewanganV2TutupBulan $tutup, string $bulan): void
    {
        try {
            $emails = collect();

            // 1. Semak AJK berjawatan Pengerusi dalam SurauCommittee
            $pengerusiComms = SurauCommittee::where('surau_id', $surau->id)
                ->where('jawatan', 'like', '%pengerusi%')
                ->where('jawatan', 'not like', '%timbalan%')
                ->where('jawatan', 'not like', '%naib%')
                ->get();

            foreach ($pengerusiComms as $c) {
                if (!empty($c->email)) {
                    $emails->push(trim($c->email));
                }
                if ($c->user_id && ($u = User::find($c->user_id))) {
                    if (!empty($u->email)) {
                        $emails->push(trim($u->email));
                    }
                }
            }

            // 2. Semak pengguna yang mempunyai peranan pengerusi dalam sistem
            if ($emails->isEmpty()) {
                $pengerusiUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'pengerusi'))->get();
                foreach ($pengerusiUsers as $pu) {
                    if ($pu->activeSurau()?->id === $surau->id && !empty($pu->email)) {
                        $emails->push(trim($pu->email));
                    }
                }
            }

            // 3. Fallback: pentadbir / pemohon surau jika tiada emel khusus
            if ($emails->isEmpty() && $surau->createdBy?->email) {
                $emails->push(trim($surau->createdBy->email));
            }

            $senaraiEmelUnik = $emails->unique()->filter()->values();

            if ($senaraiEmelUnik->isEmpty()) {
                Log::warning("Tiada e-mel Pengerusi dijumpai untuk Surau {$surau->nama_surau} (ID: {$surau->id}) bagi penutupan bulan {$bulan}.");
                return;
            }

            $mailable = new NotifikasiTutupBulanV2Mail(
                surau: $surau,
                tutup: $tutup,
                bulan: $bulan,
                bendahari: Auth::user()
            );

            Mail::to($senaraiEmelUnik->all())->send($mailable);
            Log::info("Emel notifikasi tutup bulan V2 ({$bulan}) berjaya dihantar ke Pengerusi: " . $senaraiEmelUnik->implode(', '));
        } catch (\Throwable $e) {
            Log::error("Ralat ketika menghantar emel notifikasi tutup bulan V2 ({$bulan}) ke Pengerusi: " . $e->getMessage());
        }
    }

    /**
     * Cetak Laporan Aliran Bulanan V2 (PDF)
     */
    public function cetakAliranPdf(string $bulan)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->first();

        $transaksiList = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->orderBy('tarikh')
            ->get();

        $pendapatanList = $transaksiList->where('jenis', 'PENDAPATAN')->values();
        $perbelanjaanList = $transaksiList->where('jenis', 'PERBELANJAAN')->values();

        $bakiBF = $tutup ? $tutup->baki_bawa_kehadapan : $this->kiraBakiBawaKeHadapan($surau, $bulan);
        $totalMasuk = (float) $pendapatanList->sum('jumlah');
        $totalKeluar = (float) $perbelanjaanList->sum('jumlah');
        $bakiAkhir = $bakiBF + $totalMasuk - $totalKeluar;

        $namaBulanPenuh = Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y');

        $data = compact(
            'surau',
            'sesi',
            'bulan',
            'namaBulanPenuh',
            'tutup',
            'transaksiList',
            'pendapatanList',
            'perbelanjaanList',
            'bakiBF',
            'totalMasuk',
            'totalKeluar',
            'bakiAkhir'
        );

        $pdf = Pdf::loadView('pdf.v2.aliran_bulanan_v2', $data)->setPaper('a4', 'portrait');

        return $pdf->stream("Laporan_Aliran_{$surau->nama_surau}_{$bulan}.pdf");
    }

    /**
     * Cetak Penyata Tahunan V2 (PDF)
     * Menggunakan template rasmi lengkap dengan:
     * - Penyata Utama & Kedudukan Imbangan 31 Disember
     * - 4 Tandatangan Pegawai (Bendahari, Pengerusi, Pemeriksa 1 & 2)
     * - Lampiran 1: Perincian Senarai Pendapatan
     * - Lampiran 2: Perincian Senarai Perbelanjaan
     * - Lampiran 3: Rekod Penyata Bank 12 Bulan
     * Serta menyimpan fail ke surau_agm_mesyuarat.laporan_kewangan_path jika berkaitan.
     */
    public function cetakPenyataTahunanPdf(Request $request)
    {
        $surau = $this->activeSurau();
        $tahun = (int) ($request->get('tahun') ?: date('Y'));
        $forceRegenerate = $request->boolean('regenerate');

        $sesi = $surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa();
        
        // Cari rekod mesyuarat AGM berkaitan (cth Bil. 2 bagi tahun tersebut)
        $mesyuarat = null;
        if ($sesi) {
            $mesyuarat = \App\Models\SurauAgmMesyuarat::where('agm_sesi_id', $sesi->id)
                ->get()
                ->first(fn ($m) => $m->tahunKewangan() === $tahun || (int) $m->tahun === $tahun)
                ?? \App\Models\SurauAgmMesyuarat::where('agm_sesi_id', $sesi->id)
                ->where('bilangan', 2)
                ->first();
        }

        // Jika tidak dipaksa jana semula dan fail laporan kewangan sudah wujud dalam storage, terus stream/muat turun fail tersebut
        if (!$forceRegenerate && $mesyuarat && $mesyuarat->laporan_kewangan_path && Storage::disk('public')->exists($mesyuarat->laporan_kewangan_path)) {
            return response()->file(Storage::disk('public')->path($mesyuarat->laporan_kewangan_path), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="Laporan_Kewangan_AGM_' . $surau->nama_surau . '_' . $tahun . '.pdf"',
            ]);
        }

        // Sediakan data lengkap untuk penjanaan PDF penuh dengan Lampiran 1, 2 & 3
        $tetapan = $this->dapatkanTetapan($surau, $tahun);
        $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? 0.0);

        $penyata = SurauKewanganV2PenyataTahunan::firstOrCreate(
            ['surau_id' => $surau->id, 'tahun' => $tahun],
            [
                'baki_awal_1jan' => $bakiAwal,
                'status_keseluruhan' => 'DRAF',
            ]
        );

        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahun)
            ->get();

        $totalPendapatan = (float) $transaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $lebihan = $totalPendapatan - $totalPerbelanjaan;
        $bakiBuku = $bakiAwal + $lebihan;

        $pendapatanByKategori = $transaksiTahun->where('jenis', 'PENDAPATAN')->groupBy('kategori')->map->sum('jumlah');
        $perbelanjaanByKategori = $transaksiTahun->where('jenis', 'PERBELANJAAN')->groupBy('kategori')->map->sum('jumlah');

        $transaksiPendapatanGrouped = $transaksiTahun->where('jenis', 'PENDAPATAN')->sortBy('tarikh')->groupBy('kategori');
        $transaksiPerbelanjaanGrouped = $transaksiTahun->where('jenis', 'PERBELANJAAN')->sortBy('tarikh')->groupBy('kategori');

        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->orderBy('bulan_tahun')
            ->get();

        $rekodBankTerkini = $senaraiTutupBulan->first(fn($t) => !empty($t->nama_bank) || !empty($t->no_akaun_bank));
        $namaBankPaparan = $rekodBankTerkini?->nama_bank ?? $tetapan?->nama_bank ?? $surau->nama_bank ?? null;
        $noAkaunPaparan = $rekodBankTerkini?->no_akaun_bank ?? $tetapan?->no_akaun_bank ?? $surau->no_akaun_bank ?? null;

        $ajkList = $sesi ? \App\Models\SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();

        // Fungsi pembantu tandatangan base64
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

        // 1. Bendahari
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

        // 2. Pengerusi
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

        // 3. Pemeriksa 1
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

        // 4. Pemeriksa 2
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

        // Jana PDF lengkap menggunakan template laporan kewangan AGM diaudit (ada Lampiran 1, 2 & 3)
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

        // Simpan fail ke table surau_agm_mesyuarat field laporan_kewangan_path jika mesyuarat wujud
        if ($mesyuarat) {
            try {
                $namaFail = 'agm_laporan_kewangan/Laporan_Kewangan_AGM_' . $mesyuarat->id . '_' . $tahun . '_' . time() . '.pdf';
                if ($mesyuarat->laporan_kewangan_path && Storage::disk('public')->exists($mesyuarat->laporan_kewangan_path)) {
                    Storage::disk('public')->delete($mesyuarat->laporan_kewangan_path);
                }
                Storage::disk('public')->put($namaFail, $pdf->output());
                $mesyuarat->laporan_kewangan_path = $namaFail;
                $mesyuarat->save();
            } catch (\Throwable $e) {
                // Jangan sekat stream jika gagal simpan fail arkib
            }
        }

        return $pdf->stream("Laporan_Kewangan_{$surau->nama_surau}_{$tahun}.pdf");
    }

    /**
     * Hantar Penyata Tahunan kepada Pengerusi & Pemeriksa Kira-Kira V2
     */
    public function hantarPenyataTahunan(Request $request)
    {
        $surau = $this->activeSurau();
        $tahun = (int) $request->validate(['tahun' => 'required|integer'])['tahun'];

        // Semak status penutupan 12 bulan
        $senaraiTutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->where('status', 'DISAHKAN')
            ->count();

        if ($senaraiTutup < 12) {
            return back()->with('error', "Penyata tahunan belum boleh dihantar kerana hanya {$senaraiTutup}/12 bulan yang telah disahkan oleh Pengerusi.");
        }

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->where('tahun', $tahun)->firstOrFail();
        $penyata->update([
            'status_pengerusi' => 'MENUNGGU',
            'status_pemeriksa_1' => 'MENUNGGU',
            'status_pemeriksa_2' => 'MENUNGGU',
            'status_keseluruhan' => 'MENUNGGU_PENGERUSI',
            'tarikh_dihantar' => now(),
        ]);

        // Hantar emel pemberitahuan kepada Pengerusi (To) dan Pemeriksa Kira-Kira 1 & 2 (CC)
        $this->hantarEmelNotifikasiAuditTahunan($surau, $penyata, $tahun);

        return back()->with('success', "Penyata Kewangan Tahunan {$tahun} telah berjaya dihantar untuk Pengesahan Pengerusi & Audit Dwi-Pemeriksa berserta notifikasi e-mel.");
    }

    /**
     * Pembantu hantar emel notifikasi Audit Tahunan AGM Bil. 2
     * Penerima Utama (To): Pengerusi Surau
     * Salinan Karbon (CC): Pemeriksa Kira-Kira 1 & Pemeriksa Kira-Kira 2
     */
    private function hantarEmelNotifikasiAuditTahunan(Surau $surau, SurauKewanganV2PenyataTahunan $penyata, int $tahun): void
    {
        try {
            $sesi = $surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa();

            // 1. Dapatkan e-mel Pengerusi (Penerima Utama - To)
            $pengerusiEmails = collect();

            $pengerusiComms = SurauCommittee::where('surau_id', $surau->id)
                ->when($sesi, fn ($q) => $q->where('agm_sesi_id', $sesi->id))
                ->where('jawatan', 'like', '%pengerusi%')
                ->where('jawatan', 'not like', '%timbalan%')
                ->where('jawatan', 'not like', '%naib%')
                ->get();

            if ($pengerusiComms->isEmpty()) {
                $pengerusiComms = SurauCommittee::where('surau_id', $surau->id)
                    ->where('jawatan', 'like', '%pengerusi%')
                    ->where('jawatan', 'not like', '%timbalan%')
                    ->where('jawatan', 'not like', '%naib%')
                    ->get();
            }

            foreach ($pengerusiComms as $c) {
                if (!empty($c->email)) {
                    $pengerusiEmails->push(trim($c->email));
                }
                if ($c->user_id && ($u = User::find($c->user_id))) {
                    if (!empty($u->email)) {
                        $pengerusiEmails->push(trim($u->email));
                    }
                }
            }

            if ($pengerusiEmails->isEmpty()) {
                $pengerusiUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'pengerusi'))
                    ->orWhere('role', 'pengerusi')
                    ->get();
                foreach ($pengerusiUsers as $pu) {
                    if ($pu->activeSurau()?->id === $surau->id && !empty($pu->email)) {
                        $pengerusiEmails->push(trim($pu->email));
                    }
                }
            }

            if ($pengerusiEmails->isEmpty() && $surau->createdBy?->email) {
                $pengerusiEmails->push(trim($surau->createdBy->email));
            }

            $senaraiPengerusi = $pengerusiEmails->unique()->filter()->values();

            // 2. Dapatkan e-mel Pemeriksa Kira-Kira 1 & 2 (Salinan - CC)
            $pemeriksaEmails = collect();

            $pemeriksaComms = SurauCommittee::where('surau_id', $surau->id)
                ->when($sesi, fn ($q) => $q->where('agm_sesi_id', $sesi->id))
                ->where(function ($q) {
                    $q->where('jawatan', 'like', '%pemeriksa%')
                      ->orWhere('jawatan', 'like', '%kira-kira%')
                      ->orWhere('jawatan', 'like', '%juruaudit%');
                })
                ->get();

            if ($pemeriksaComms->isEmpty()) {
                $pemeriksaComms = SurauCommittee::where('surau_id', $surau->id)
                    ->where(function ($q) {
                        $q->where('jawatan', 'like', '%pemeriksa%')
                          ->orWhere('jawatan', 'like', '%kira-kira%')
                          ->orWhere('jawatan', 'like', '%juruaudit%');
                    })
                    ->get();
            }

            foreach ($pemeriksaComms as $pc) {
                if (!empty($pc->email)) {
                    $pemeriksaEmails->push(trim($pc->email));
                }
                if ($pc->user_id && ($u = User::find($pc->user_id))) {
                    if (!empty($u->email)) {
                        $pemeriksaEmails->push(trim($u->email));
                    }
                }
            }

            if ($pemeriksaEmails->isEmpty()) {
                $pemeriksaUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'pemeriksa'))
                    ->orWhere('role', 'pemeriksa')
                    ->get();
                foreach ($pemeriksaUsers as $pu) {
                    if ($pu->activeSurau()?->id === $surau->id && !empty($pu->email)) {
                        $pemeriksaEmails->push(trim($pu->email));
                    }
                }
            }

            $senaraiPemeriksa = $pemeriksaEmails->unique()->filter()->values();

            if ($senaraiPengerusi->isEmpty() && $senaraiPemeriksa->isEmpty()) {
                Log::warning("Tiada e-mel Pengerusi atau Pemeriksa dijumpai untuk Surau {$surau->nama_surau} bagi Penyata Tahunan {$tahun}.");
                return;
            }

            $mailable = new NotifikasiAuditTahunanV2Mail(
                surau: $surau,
                penyata: $penyata,
                tahun: $tahun,
                bendahari: Auth::user()
            );

            if ($senaraiPengerusi->isNotEmpty()) {
                $mail = Mail::to($senaraiPengerusi->all());
                if ($senaraiPemeriksa->isNotEmpty()) {
                    $mail->cc($senaraiPemeriksa->all());
                }
                $mail->send($mailable);
            } else {
                Mail::to($senaraiPemeriksa->all())->send($mailable);
            }
        } catch (\Throwable $e) {
            Log::error("Gagal menghantar e-mel notifikasi audit tahunan V2: " . $e->getMessage(), [
                'surau_id' => $surau->id,
                'tahun' => $tahun,
            ]);
        }
    }
}
