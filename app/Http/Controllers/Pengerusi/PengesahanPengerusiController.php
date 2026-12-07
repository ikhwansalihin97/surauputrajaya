<?php

namespace App\Http\Controllers\Pengerusi;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganPengesahan;
use App\Models\SurauKewanganTransaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\User;
use App\Mail\KeputusanAliranBulananMail;
use App\Http\Controllers\Surau\KewanganBendahariController;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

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
            'peratusAgmV2'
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

    public function showAliranTunai(string $bulan)
    {
        $surau = $this->activeSurau();

        $pengesahan = SurauKewanganPengesahan::where('surau_id', $surau->id)
            ->where('jenis_laporan', 'ALIRAN_TUNAI')
            ->where('bulan_tahun', $bulan)
            ->where('peranan_pengesah', 'PENGERUSI')
            ->firstOrFail();

        $transaksiList = $surau->transaksiKewangan()
            ->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulan])
            ->orderBy('tarikh')
            ->get();

        $totalPendapatan = (float) $transaksiList->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiList->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $bakiBulan = $totalPendapatan - $totalPerbelanjaan;

        $namaBulanTahun = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y');

        return view('pengerusi.semak_aliran_tunai', compact(
            'surau',
            'bulan',
            'namaBulanTahun',
            'pengesahan',
            'transaksiList',
            'totalPendapatan',
            'totalPerbelanjaan',
            'bakiBulan'
        ));
    }

    public function requestReopen(string $bulan)
    {
        $surau = $this->activeSurau();

        // Find the existing pengesahan record for the month with status DISAHKAN
        $pengesahan = SurauKewanganPengesahan::where('surau_id', $surau->id)
            ->where('jenis_laporan', 'ALIRAN_TUNAI')
            ->where('bulan_tahun', $bulan)
            ->where('peranan_pengesah', 'PENGERUSI')
            ->first();

        if (!$pengesahan || $pengesahan->status !== 'DISAHKAN') {
            return redirect()->route('pengerusi.pengesahan.index')
                ->with('error', 'Laporan aliran tunai bulan ini tidak berada dalam status DISAHKAN; tidak boleh dibuka semula.');
        }

        // Reopen: set status to KUIRI and clear action date
        $pengesahan->update([
            'status' => 'KUIRI',
            'catatan' => $pengesahan->catatan, // keep existing note if any
            'tarikh_tindakan' => now(),
        ]);

        // Unlock related transactions
        $surau->transaksiKewangan()
            ->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulan])
            ->update([
                'status_pengesahan_pengerusi' => 'KUIRI',
                'catatan_kuiri' => null,
            ]);

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('success', "Laporan aliran tunai bagi bulan {$bulan} telah dibuka semula (KUIRI) dan boleh diedit semula oleh Bendahari.");
    }

    public function sahkanAliranTunai(Request $request, string $bulan)
    {
        $surau = $this->activeSurau();

        $pengesahan = SurauKewanganPengesahan::where('surau_id', $surau->id)
            ->where('jenis_laporan', 'ALIRAN_TUNAI')
            ->where('bulan_tahun', $bulan)
            ->where('peranan_pengesah', 'PENGERUSI')
            ->firstOrFail();

        $pengesahan->update([
            'status' => 'DISAHKAN',
            'user_id' => Auth::id(),
            'catatan' => $request->input('catatan'),
            'tarikh_tindakan' => now(),
        ]);

        $surau->transaksiKewangan()
            ->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulan])
            ->update([
                'status_pengesahan_pengerusi' => 'DISAHKAN',
                'catatan_kuiri' => null,
            ]);

        // Hantar emel notifikasi keputusan (DISAHKAN) kepada Bendahari
        $this->hantarEmelKeputusanBendahari($surau, $pengesahan, $bulan, 'DISAHKAN', $request->input('catatan'));

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('success', "Laporan Aliran Tunai bagi bulan {$bulan} telah berjaya disahkan oleh Pengerusi.");
    }

    public function kuiriAliranTunai(Request $request, string $bulan)
    {
        $surau = $this->activeSurau();
        $catatan = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ])['catatan'];

        $pengesahan = SurauKewanganPengesahan::where('surau_id', $surau->id)
            ->where('jenis_laporan', 'ALIRAN_TUNAI')
            ->where('bulan_tahun', $bulan)
            ->where('peranan_pengesah', 'PENGERUSI')
            ->firstOrFail();

        $pengesahan->update([
            'status' => 'KUIRI',
            'user_id' => Auth::id(),
            'catatan' => $catatan,
            'tarikh_tindakan' => now(),
        ]);

        $surau->transaksiKewangan()
            ->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulan])
            ->update([
                'status_pengesahan_pengerusi' => 'KUIRI',
                'catatan_kuiri' => $catatan,
            ]);

        // Hantar emel notifikasi keputusan (KUIRI) kepada Bendahari
        $this->hantarEmelKeputusanBendahari($surau, $pengesahan, $bulan, 'KUIRI', $catatan);

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('warning', "Kuiri telah dikembalikan kepada Bendahari untuk pembetulan bagi bulan {$bulan}.");
    }

    public function showPenyataTahunan(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);

        $bendahariCtrl = app(KewanganBendahariController::class);
        $data = $bendahariCtrl->sediakanDataPenyata($mesyuarat, $surau);

        return view('pengerusi.semak_penyata_tahunan', $data);
    }

    public function sahkanPenyataTahunan(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);

        $pengesahan = SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PENGERUSI')
            ->firstOrFail();

        $pengesahan->update([
            'status' => 'DISAHKAN',
            'user_id' => Auth::id(),
            'catatan' => $request->input('catatan'),
            'tarikh_tindakan' => now(),
        ]);

        // Jana semula fail PDF Penyata Kewangan rasmi dengan cop pengesahan Pengerusi
        $bendahariCtrl = app(KewanganBendahariController::class);
        $data = $bendahariCtrl->sediakanDataPenyata($mesyuarat, $surau);
        $pdf = Pdf::loadView('pdf.penyata_kewangan_rasmi', $data)->setPaper('a4', 'portrait');

        $fileName = "kewangan/{$surau->id}/penyata_tahunan/Penyata_Kewangan_AGM_{$mesyuarat->id}_{$mesyuarat->tahun}.pdf";
        Storage::disk('public')->put($fileName, $pdf->output());
        $mesyuarat->update(['laporan_kewangan_path' => $fileName]);

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('success', 'Penyata Kewangan Tahunan telah berjaya disahkan dan dimajukan kepada Pemeriksa Kira-Kira 1 & 2 untuk pengauditan.');
    }

    public function kuiriPenyataTahunan(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);

        $catatan = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ])['catatan'];

        $pengesahan = SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PENGERUSI')
            ->firstOrFail();

        $pengesahan->update([
            'status' => 'KUIRI',
            'user_id' => Auth::id(),
            'catatan' => $catatan,
            'tarikh_tindakan' => now(),
        ]);

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('warning', 'Kuiri Penyata Kewangan Tahunan telah dikembalikan kepada Bendahari Surau.');
    }

    /**
     * Hantar e-mel notifikasi keputusan pengesahan aliran bulanan kepada Bendahari Surau.
     */
    private function hantarEmelKeputusanBendahari(
        Surau $surau,
        SurauKewanganPengesahan $pengesahan,
        string $bulan,
        string $status,
        ?string $catatan = null
    ): void {
        try {
            $sesi = $surau->sesiSemasa();
            $ajkBendahari = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->where('jawatan', 'Bendahari')->first() : null;

            $emails = collect();

            // 1. Emel daripada jadual AJK Bendahari
            if ($ajkBendahari && !empty($ajkBendahari->email)) {
                $emails->push(trim($ajkBendahari->email));
            }

            // 2. Emel daripada pengguna yang memegang peranan bendahari bagi surau ini
            $usersBendahari = $surau->users()
                ->where(function ($q) {
                    $q->where('surau_user.jawatan', 'Bendahari')
                        ->orWhereHas('roles', fn ($rq) => $rq->where('name', 'bendahari'));
                })
                ->pluck('email');

            foreach ($usersBendahari as $email) {
                if (!empty($email)) {
                    $emails->push(trim($email));
                }
            }

            // 3. Jika tiada rekod khusus, semak pentadbir surau / pemohon berdaftar
            if ($emails->isEmpty() && $surau->createdBy?->email) {
                $emails->push(trim($surau->createdBy->email));
            }

            $senaraiEmelUnik = $emails->unique()->filter()->values();

            if ($senaraiEmelUnik->isEmpty()) {
                Log::warning("Tiada emel Bendahari dijumpai bagi Surau {$surau->nama_surau} (ID: {$surau->id}) untuk penghantaran keputusan aliran {$bulan}.");
                return;
            }

            $mailable = new KeputusanAliranBulananMail(
                surau: $surau,
                pengesahan: $pengesahan,
                bulan: $bulan,
                status: $status,
                catatan: $catatan,
                pengerusi: Auth::user()
            );

            Mail::to($senaraiEmelUnik->all())->send($mailable);
            Log::info("Emel keputusan aliran bulanan ({$status}) bagi bulan {$bulan} telah dihantar ke: " . $senaraiEmelUnik->implode(', '));
        } catch (\Throwable $e) {
            Log::error("Ralat ketika menghantar emel keputusan aliran bulanan ({$bulan}) ke Bendahari: " . $e->getMessage());
        }
    }
}
