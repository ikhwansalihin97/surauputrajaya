<?php

namespace App\Http\Controllers\Pengerusi;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2Tetapan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengesahanPengerusiController extends Controller
{
    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();
        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }

    public function index()
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        // ── DATA MODUL KEWANGAN V2 (LEJAR PINTAR & AUDIT AGM BIL. 2) ──
        $tahunV2 = (int) date('Y');

        // 1. Tetapan Baki Awal 1 Januari
        $tetapanV2 = SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->where('tahun', $tahunV2)
            ->first();
        $bakiAwalV2 = (float) ($tetapanV2?->jumlah_baki_awal ?? 0.0);

        // 2. Ringkasan Transaksi V2 Tahun Semasa
        $transaksiV2Tahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahunV2)
            ->get();
        $totalPendapatanV2 = (float) $transaksiV2Tahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaanV2 = (float) $transaksiV2Tahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $bakiSemasaV2 = $bakiAwalV2 + ($totalPendapatanV2 - $totalPerbelanjaanV2);

        // 3. Status Penutupan Akaun Bulanan V2
        $senaraiAliranV2 = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahunV2}-%")
            ->orderByDesc('bulan_tahun')
            ->get();

        $v2AliranMenungguCount = $senaraiAliranV2->where('status', 'MENUNGGU')->count();
        $v2AliranDisahkanCount = $senaraiAliranV2->where('status', 'DISAHKAN')->count();
        $v2AliranKuiriCount = $senaraiAliranV2->where('status', 'KUIRI')->count();

        // 4. Permohonan Penyata Kewangan Tahunan AGM Bil. 2 (V2)
        $penyataTahunanV2 = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahunV2)
            ->first();

        $v2PenyataMenunggu = $penyataTahunanV2 && $penyataTahunanV2->status_pengerusi === 'MENUNGGU';

        // Jumlah Tugasan Pengesahan Pengerusi yang Menunggu
        $totalTindakanMenunggu = $v2AliranMenungguCount + ($v2PenyataMenunggu ? 1 : 0);

        // 5. Transaksi Terkini Buku Tunai V2
        $transaksiTerkiniV2 = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->latest('tarikh')
            ->latest('id')
            ->take(5)
            ->get();

        // 6. Matriks 12 Bulan V2 untuk Papan Pemantauan Pengesahan Pengerusi
        $senaraiTutupKeyed = $senaraiAliranV2->keyBy('bulan_tahun');
        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
            5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
        ];

        $bulanMatriksV2 = [];
        for ($b = 1; $b <= 12; $b++) {
            $keyBulan = sprintf('%04d-%02d', $tahunV2, $b);
            $tutup = $senaraiTutupKeyed->get($keyBulan);
            $bulanMatriksV2[] = [
                'kod' => $keyBulan,
                'nama' => $namaBulanList[$b],
                'status' => $tutup?->status ?? 'DRAF',
                'tutup' => $tutup,
            ];
        }

        $peratusAgmV2 = (int) round(($v2AliranDisahkanCount / 12) * 100);

        // 7. Senarai Tindakan Segera Pengerusi (untuk tab side panel kanan)
        $tindakanPentingPengerusi = collect();

        if ($v2PenyataMenunggu) {
            $tindakanPentingPengerusi->push([
                'kategori'     => 'PENYATA_TAHUNAN',
                'badge'        => 'Penyata Tahunan',
                'tahap'        => 'danger',
                'ikon'         => 'fa-file-signature',
                'tajuk'        => "Sahkan Penyata Kewangan Tahunan {$tahunV2}",
                'penerangan'   => "Bendahari telah menghantar Penyata Kewangan Tahunan {$tahunV2} (AGM Bil. 2) untuk pengesahan anda sebelum diserahkan kepada Pemeriksa Kira-Kira 1 & 2.",
                'pautan'       => route('pengerusi.penyata_v2.show', $tahunV2),
                'label_butang' => 'Semak & Sahkan',
            ]);
        }

        foreach ($senaraiAliranV2->where('status', 'MENUNGGU')->sortBy('bulan_tahun') as $aliranMenunggu) {
            $parts = explode('-', (string) $aliranMenunggu->bulan_tahun);
            $thnAliran = (int) ($parts[0] ?? $tahunV2);
            $blnAliran = (int) ($parts[1] ?? 1);
            $namaBulanAliran = $namaBulanList[$blnAliran] ?? ('Bulan ' . $blnAliran);

            $tindakanPentingPengerusi->push([
                'kategori'     => 'ALIRAN_BULANAN',
                'badge'        => 'Aliran Bulanan',
                'tahap'        => 'warning',
                'ikon'         => 'fa-calendar-check',
                'tajuk'        => "Sahkan Aliran Bulanan {$namaBulanAliran} {$thnAliran}",
                'penerangan'   => "Laporan penutupan lejar bulan {$namaBulanAliran} {$thnAliran} menunggu semakan transaksi dan penyelarasan penyata bank oleh Pengerusi.",
                'pautan'       => route('pengerusi.aliran_v2.show', $aliranMenunggu->bulan_tahun),
                'label_butang' => 'Semak & Sahkan',
            ]);
        }

        return view('pengerusi.dashboard', compact(
            'surau',
            'sesi',
            'tahunV2',
            'bakiAwalV2',
            'totalPendapatanV2',
            'totalPerbelanjaanV2',
            'bakiSemasaV2',
            'senaraiAliranV2',
            'v2AliranMenungguCount',
            'v2AliranDisahkanCount',
            'v2AliranKuiriCount',
            'penyataTahunanV2',
            'v2PenyataMenunggu',
            'totalTindakanMenunggu',
            'transaksiTerkiniV2',
            'bulanMatriksV2',
            'peratusAgmV2',
            'tindakanPentingPengerusi'
        ));
    }

    /**
     * Halaman Senarai Pengesahan Laporan Aliran & Transaksi Bulanan Pengerusi (Modul Kewangan V2)
     * Hanya memaparkan laporan bulanan yang dihantar oleh Bendahari dan memerlukan tindakan Pengerusi
     */
    public function pengesahanIndex(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();
        $tahun = (int) $request->input('tahun', date('Y'));

        // Senarai tahun yang mempunyai rekod kewangan V2 (untuk penapis tahun)
        $tahunDariTutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->whereNotNull('bulan_tahun')
            ->pluck('bulan_tahun')
            ->map(fn ($bt) => (int) substr($bt, 0, 4));
        $tahunDariTetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->pluck('tahun');
        $tahunDariTransaksi = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereNotNull('tarikh')
            ->selectRaw('YEAR(tarikh) as thn')
            ->pluck('thn');

        $senaraiTahun = collect([(int) date('Y'), $tahun])
            ->merge($tahunDariTutup)
            ->merge($tahunDariTetapan)
            ->merge($tahunDariTransaksi)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        // 1. Tetapan Baki Awal Tahun
        $tetapan = SurauKewanganV2Tetapan::untukSurauDanTahun($surau, $tahun);
        $bakiAwalTahun = (float) $tetapan->jumlah_baki_awal;

        // 2. Senarai Rekod Penutupan Bulanan yang dihantar Bendahari bagi Surau ini
        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
            5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
        ];

        // Format pembantu untuk memproses rekod tutup bulan
        $formatLaporan = function ($t) use ($namaBulanList, $surau) {
            $parts = explode('-', $t->bulan_tahun);
            $thn = (int) ($parts[0] ?? date('Y'));
            $bln = (int) ($parts[1] ?? 1);
            $namaBulan = ($namaBulanList[$bln] ?? 'Bulan ' . $bln) . ' ' . $thn;
            $sekatan = $t->status === 'MENUNGGU'
                ? SurauKewanganV2TutupBulan::semakSekatanTurutan($surau, $t->bulan_tahun)
                : null;

            return [
                'id' => $t->id,
                'kod' => $t->bulan_tahun,
                'nama_bulan' => $namaBulan,
                'baki_awal' => (float) $t->baki_bawa_kehadapan,
                'pendapatan' => (float) $t->jumlah_pendapatan,
                'perbelanjaan' => (float) $t->jumlah_perbelanjaan,
                'baki_buku' => (float) $t->baki_akhir_buku,
                'baki_tunai' => (float) ($t->baki_akhir_tunai ?? 0.0),
                'baki_bank' => (float) ($t->baki_akhir_bank ?? $t->baki_akhir_buku),
                'penyata_bank' => $t->baki_penyata_bank !== null ? (float) $t->baki_penyata_bank : null,
                'fail_penyata_bank_path' => $t->fail_penyata_bank_path,
                'bank_aktif' => $surau->adakahAkaunBankAktifPadaBulan($t->bulan_tahun),
                'sekatan' => $sekatan,
                'status' => $t->status,
                'tarikh_dihantar' => $t->tarikh_dihantar,
                'tarikh_disahkan' => $t->tarikh_disahkan,
                'catatan_pengerusi' => $t->catatan_pengerusi,
                'tutup' => $t,
            ];
        };

        // 3. Laporan yang MEMERLUKAN TINDAKAN PENGERUSI (Status: MENUNGGU atau KUIRI)
        // Disusun menaik (bulan paling awal di atas) selaras dengan pengesahan berurutan
        $rekodMenunggu = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->whereIn('status', ['MENUNGGU', 'KUIRI'])
            ->orderBy('bulan_tahun', 'asc')
            ->get();

        $senaraiMenunggu = $rekodMenunggu->map($formatLaporan);

        // 4. Laporan yang TELAH SELESAI DISAHKAN oleh Pengerusi bagi tahun dipilih (Sejarah / Arkib)
        $rekodSelesai = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->where('status', 'DISAHKAN')
            ->orderBy('bulan_tahun', 'desc')
            ->get();

        $senaraiSelesai = $rekodSelesai->map($formatLaporan);

        $menungguCount = $senaraiMenunggu->where('status', 'MENUNGGU')->count();
        $kuiriCount = $senaraiMenunggu->where('status', 'KUIRI')->count();
        $disahkanCount = $senaraiSelesai->count();

        // 5. Status Penyata Tahunan V2 bagi tahun dipilih
        $penyataTahunan = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        // 6. Baki Buku Tunai Semasa Lejar V2 bagi tahun dipilih
        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahun)
            ->get();
        $totalPendapatan = (float) $transaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $bakiAkhirBuku = $bakiAwalTahun + ($totalPendapatan - $totalPerbelanjaan);

        return view('pengerusi.senarai_pengesahan', compact(
            'surau',
            'sesi',
            'tahun',
            'senaraiTahun',
            'tetapan',
            'penyataTahunan',
            'senaraiMenunggu',
            'senaraiSelesai',
            'bakiAwalTahun',
            'bakiAkhirBuku',
            'menungguCount',
            'kuiriCount',
            'disahkanCount'
        ));
    }
}
