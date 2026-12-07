<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmPenyataBank;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganPengesahan;
use App\Models\SurauKewanganTransaksi;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KewanganBendahariController extends Controller
{
    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();
        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }

    public function index(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();
        $tabAktif = str_replace('-', '_', $request->get('tab', 'penyata_bank'));

        // Bersihkan URL lama yang masih menghantar parameter bulan kosong.
        if ($request->has('bulan') && $request->get('bulan') === '') {
            $query = $request->query();
            unset($query['bulan']);

            return redirect()->route('surau.kewangan.index', $query);
        }

        // Buku Tunai dibuka pada bulan semasa secara lalai; tab Aliran melihat semua bulan.
        $bulanDipilih = $request->get('bulan');
        if ($bulanDipilih === null) {
            $bulanDipilih = $tabAktif === 'buku_tunai' ? date('Y-m') : 'semua';
        }
        if (empty($bulanDipilih) || $bulanDipilih === '') {
            $bulanDipilih = $tabAktif === 'buku_tunai' ? date('Y-m') : 'semua';
        }
        $jenisDipilih = $request->get('jenis');

        // Tab Buku Tunai: sentiasa sediakan Januari hingga Disember tahun semasa.
        $tahunSemasa = date('Y');

        // Pastikan parameter bulan bagi Buku Tunai adalah terhad kepada tahun semasa sahaja
        if ($tabAktif === 'buku_tunai' && $bulanDipilih && $bulanDipilih !== 'semua') {
            if (!str_starts_with($bulanDipilih, $tahunSemasa . '-')) {
                $bulanDipilih = date('Y-m');
            }
        }

        $query = $surau->transaksiKewangan();

        if ($tabAktif === 'buku_tunai') {
            // Tab Buku Tunai terhad kepada tahun semasa sahaja
            $query->whereYear('tarikh', $tahunSemasa);
            if ($bulanDipilih && $bulanDipilih !== 'semua') {
                $query->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulanDipilih]);
            }
        } else {
            if ($bulanDipilih && $bulanDipilih !== 'semua') {
                $query->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulanDipilih]);
            }
        }

        if ($jenisDipilih && in_array($jenisDipilih, ['PENDAPATAN', 'PERBELANJAAN'])) {
            $query->where('jenis', $jenisDipilih);
        }

        $transaksiList = $query->paginate(20)->withQueryString();

        // Ringkasan Keseluruhan Surau (Buku Tunai: Tahun Semasa)
        $totalPendapatan = (float) $surau->transaksiKewangan()
            ->when($tabAktif === 'buku_tunai', fn ($q) => $q->whereYear('tarikh', $tahunSemasa))
            ->where('jenis', 'PENDAPATAN')
            ->sum('jumlah');
        $totalPerbelanjaan = (float) $surau->transaksiKewangan()
            ->when($tabAktif === 'buku_tunai', fn ($q) => $q->whereYear('tarikh', $tahunSemasa))
            ->where('jenis', 'PERBELANJAAN')
            ->sum('jumlah');
        $bakiSemasa = $totalPendapatan - $totalPerbelanjaan;

        // Ringkasan Bulan Dipilih
        $bulanPendapatan = (float) $surau->transaksiKewangan()
            ->where('jenis', 'PENDAPATAN')
            ->when($bulanDipilih && $bulanDipilih !== 'semua', fn ($q) => $q->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulanDipilih]))
            ->sum('jumlah');

        $bulanPerbelanjaan = (float) $surau->transaksiKewangan()
            ->where('jenis', 'PERBELANJAAN')
            ->when($bulanDipilih && $bulanDipilih !== 'semua', fn ($q) => $q->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulanDipilih]))
            ->sum('jumlah');

        // Status Pengesahan Aliran Tunai Bulan Dipilih
        $pengesahanAliran = null;
        $isBulanDipilihTerkunci = false;
        if ($bulanDipilih && $bulanDipilih !== 'semua') {
            $pengesahanAliran = SurauKewanganPengesahan::where('surau_id', $surau->id)
                ->where('jenis_laporan', 'ALIRAN_TUNAI')
                ->where('bulan_tahun', $bulanDipilih)
                ->where('peranan_pengesah', 'PENGERUSI')
                ->first();

            $isBulanDipilihTerkunci = $pengesahanAliran && in_array($pengesahanAliran->status, ['DISAHKAN', 'MENUNGGU']);
        }

        // Senarai Penyata Bank Bulanan
        $penyataBankList = SurauAgmPenyataBank::where('surau_id', $surau->id)
            ->orWhere(function ($q) use ($surau) {
                $q->whereNull('surau_id')
                  ->whereHas('mesyuarat.sesi', fn ($sq) => $sq->where('surau_id', $surau->id));
            })
            ->orderByDesc('bulan_tahun')
            ->orderByDesc('tarikh_penyata')
            ->get();

        // Data Penyata Tahunan & AGM Bilangan 2
        $mesyuaratBil2 = null;
        $pengesahanPenyataPengerusi = null;
        $pengesahanPemeriksa1 = null;
        $pengesahanPemeriksa2 = null;

        if ($sesi) {
            $mesyuaratBil2 = $sesi->mesyuarat()->where('bilangan', 2)->first();
            if ($mesyuaratBil2) {
                $pengesahanPenyataPengerusi = SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuaratBil2->id)
                    ->where('jenis_laporan', 'PENYATA_TAHUNAN')
                    ->where('peranan_pengesah', 'PENGERUSI')
                    ->first();

                $pengesahanPemeriksa1 = SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuaratBil2->id)
                    ->where('jenis_laporan', 'PENYATA_TAHUNAN')
                    ->where('peranan_pengesah', 'PEMERIKSA_1')
                    ->first();

                $pengesahanPemeriksa2 = SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuaratBil2->id)
                    ->where('jenis_laporan', 'PENYATA_TAHUNAN')
                    ->where('peranan_pengesah', 'PEMERIKSA_2')
                    ->first();
            }
        }

        // Senarai Bulan Tersedia dari Transaksi untuk Tab Aliran Bulanan (dikumpul mengikut tahun sehingga tarikh hari ini)
        $bulanTersedia = SurauKewanganTransaksi::where('surau_id', $surau->id)
            ->where('tarikh', '<=', now()->toDateString())
            ->selectRaw("DATE_FORMAT(tarikh, '%Y-%m') as bulan,
                         SUM(CASE WHEN jenis = 'PENDAPATAN' THEN jumlah ELSE 0 END) as total_masuk,
                         SUM(CASE WHEN jenis = 'PERBELANJAAN' THEN jumlah ELSE 0 END) as total_keluar,
                         COUNT(*) as total_transaksi")
            ->groupBy('bulan')
            ->orderByDesc('bulan')
            ->get()
            ->groupBy(fn ($b) => substr($b->bulan, 0, 4)); // kumpul mengikut tahun (kunci = '2026', '2025', dll.)

        // Tab Buku Tunai: sentiasa sediakan Januari hingga Disember tahun semasa.
        $bulanTabBukuTunai = collect(range(1, 12))
            ->map(fn ($bulan) => sprintf('%04d-%02d', $tahunSemasa, $bulan));
        $bulanDenganData = $bulanTersedia
            ->flatten()
            ->pluck('bulan')
            ->filter(fn ($bulan) => str_starts_with($bulan, $tahunSemasa . '-'))
            ->flip();

        // Senarai Semua Pengesahan Aliran Bulanan Pengerusi
        $senaraiPengesahanAliran = SurauKewanganPengesahan::where('surau_id', $surau->id)
            ->where('jenis_laporan', 'ALIRAN_TUNAI')
            ->where('peranan_pengesah', 'PENGERUSI')
            ->get()
            ->keyBy('bulan_tahun');

        // Tab Aliran hanya memaparkan bulan yang telah ditutup/dihantar oleh Bendahari.
        $bulanDihantar = $senaraiPengesahanAliran
            ->filter(fn ($pengesahan) => in_array($pengesahan->status, ['MENUNGGU', 'DISAHKAN', 'KUIRI'], true))
            ->keys();

        $bulanAliranTersedia = $bulanTersedia
            ->map(fn ($bulanList) => $bulanList->filter(fn ($bulan) => $bulanDihantar->contains($bulan->bulan)))
            ->filter(fn ($bulanList) => $bulanList->isNotEmpty());

        // Data Penyata Kewangan Tahunan (Paparan Form/Ringkasan)
        $dataPenyataTahunan = $this->sediakanDataPenyataTahunanRingkas($surau, (int) $tahunSemasa);

        // Senarai bulan yang telah ditutup/dikunci (sedang disemak atau telah disahkan)
        $senaraiBulanTerkunci = $senaraiPengesahanAliran
            ->filter(fn ($p) => in_array($p->status, ['MENUNGGU', 'DISAHKAN'], true))
            ->keys()
            ->values()
            ->all();

        return view('surau.kewangan.index', compact(
            'surau',
            'sesi',
            'transaksiList',
            'bulanDipilih',
            'jenisDipilih',
            'totalPendapatan',
            'totalPerbelanjaan',
            'bakiSemasa',
            'bulanPendapatan',
            'bulanPerbelanjaan',
            'pengesahanAliran',
            'mesyuaratBil2',
            'penyataBankList',
            'pengesahanPenyataPengerusi',
            'pengesahanPemeriksa1',
            'pengesahanPemeriksa2',
            'tabAktif',
            'bulanTersedia',
            'bulanTabBukuTunai',
            'bulanDenganData',
            'senaraiPengesahanAliran',
            'bulanAliranTersedia',
            'isBulanDipilihTerkunci',
            'dataPenyataTahunan',
            'tahunSemasa',
            'senaraiBulanTerkunci'
        ));
    }

    public function storeTransaksi(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        $data = $request->validate([
            'tarikh' => ['required', 'date', 'before_or_equal:today'],
            'jenis' => ['required', 'in:PENDAPATAN,PERBELANJAAN'],
            'kategori' => ['required', 'string', 'max:100'],
            'keterangan' => ['required', 'string', 'max:500'],
            'jumlah' => ['required', 'numeric', 'min:0.01'],
            'no_resit_baucar' => ['nullable', 'string', 'max:100'],
            'fail_resit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'tarikh.before_or_equal' => 'Tarikh transaksi tidak boleh melebihi tarikh hari ini (' . date('d/m/Y') . ').',
        ]);

        // ---- NEW: Prevent adding transactions to locked months ----
        $bulanTransaksi = \Carbon\Carbon::parse($data['tarikh'])->format('Y-m');
        $locked = SurauKewanganPengesahan::where('surau_id', $surau->id)
            ->where('jenis_laporan', 'ALIRAN_TUNAI')
            ->where('bulan_tahun', $bulanTransaksi)
            ->whereIn('status', ['DISAHKAN', 'MENUNGGU'])
            ->exists();
        if ($locked) {
            return redirect()->route('surau.kewangan.index', ['tab' => 'buku_tunai'])
                ->with('error', "Bulan $bulanTransaksi telah dihantar atau disahkan; tidak boleh tambah transaksi.");
        }
        // ----------------------------------------------------------

        $resitPath = null;
        if ($request->hasFile('fail_resit')) {
            $resitPath = $request->file('fail_resit')->store("kewangan/{$surau->id}/resit", 'public');
        }

        SurauKewanganTransaksi::create([
            'surau_id' => $surau->id,
            'agm_sesi_id' => $sesi?->id,
            'tarikh' => $data['tarikh'],
            'jenis' => $data['jenis'],
            'kategori' => $data['kategori'],
            'keterangan' => $data['keterangan'],
            'jumlah' => $data['jumlah'],
            'no_resit_baucar' => $data['no_resit_baucar'] ?? null,
            'fail_resit_path' => $resitPath,
            'status_pengesahan_pengerusi' => 'DRAF',
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('surau.kewangan.index', ['tab' => 'buku_tunai'])->with('success', 'Transaksi kewangan berjaya direkodkan.');
    }

        public function destroyTransaksi(SurauKewanganTransaksi $transaksi)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $transaksi->surau_id === (int) $surau->id, 403, 'Akses tidak dibenarkan.');

        // Prevent deletion if the transaction has been submitted or approved
        if (in_array($transaksi->status_pengesahan_pengerusi, ['DISAHKAN', 'MENUNGGU'])) {
            return redirect()->route('surau.kewangan.index', ['tab' => 'buku_tunai'])
                ->with('error', 'Transaksi yang telah dihantar atau disahkan tidak boleh dipadam.');
        }

        // Delete any attached receipt file
        if ($transaksi->fail_resit_path && Storage::disk('public')->exists($transaksi->fail_resit_path)) {
            Storage::disk('public')->delete($transaksi->fail_resit_path);
        }

        $transaksi->delete();

        return redirect()->route('surau.kewangan.index', ['tab' => 'buku_tunai'])
            ->with('success', 'Transaksi berjaya dipadam.');
    }


    public function uploadPenyataBank(Request $request)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        $data = $request->validate([
            'agm_mesyuarat_id' => ['nullable', 'exists:surau_agm_mesyuarat,id'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'no_akaun' => ['required', 'string', 'max:100'],
            'bulan_tahun' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'baki_penyata' => ['required', 'numeric'],
            'tarikh_penyata' => ['nullable', 'date'],
            'fail_penyata' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $mesyuaratId = $data['agm_mesyuarat_id'] ?? null;
        if (!$mesyuaratId && $sesi) {
            $mesyuaratBil2 = $sesi->mesyuarat()->where('bilangan', 2)->first();
            $mesyuaratId = $mesyuaratBil2?->id;
        }

        $path = $request->file('fail_penyata')->store("kewangan/{$surau->id}/penyata_bank", 'public');

        SurauAgmPenyataBank::updateOrCreate(
            [
                'surau_id' => $surau->id,
                'bulan_tahun' => $data['bulan_tahun'],
            ],
            [
                'agm_mesyuarat_id' => $mesyuaratId,
                'nama_bank' => $data['nama_bank'],
                'no_akaun' => $data['no_akaun'],
                'baki_penyata' => $data['baki_penyata'],
                'tarikh_penyata' => $data['tarikh_penyata'] ?? null,
                'fail_penyata_path' => $path,
                'dimuatnaik_oleh' => Auth::id(),
            ]
        );

        return redirect()->route('surau.kewangan.index', ['tab' => 'penyata_bank'])
            ->with('success', "Salinan Penyata Bank bagi bulan {$data['bulan_tahun']} berjaya dimuat naik.");
    }

    public function muatTurunPenyataBank(SurauAgmPenyataBank $penyataBank)
    {
        $surau = $this->activeSurau();
        $surauId = $penyataBank->surau_id ?? $penyataBank->mesyuarat?->sesi?->surau_id;
        abort_unless((int) $surauId === (int) $surau->id, 403);

        if (!$penyataBank->fail_penyata_path || !Storage::disk('public')->exists($penyataBank->fail_penyata_path)) {
            return redirect()->back()->with('error', 'Fail penyata bank tidak dijumpai dalam storan pelayan.');
        }

        return response()->file(storage_path('app/public/' . $penyataBank->fail_penyata_path));
    }

    public function destroyPenyataBank(SurauAgmPenyataBank $penyataBank)
    {
        $surau = $this->activeSurau();
        $surauId = $penyataBank->surau_id ?? $penyataBank->mesyuarat?->sesi?->surau_id;
        abort_unless((int) $surauId === (int) $surau->id, 403);

        if ($penyataBank->fail_penyata_path && Storage::disk('public')->exists($penyataBank->fail_penyata_path)) {
            Storage::disk('public')->delete($penyataBank->fail_penyata_path);
        }

        $penyataBank->delete();

        return redirect()->route('surau.kewangan.index', ['tab' => 'penyata_bank'])->with('success', 'Rekod penyata bank berjaya dipadam.');
    }

    public function hantarAliranTunai(Request $request)
    {
        $surau = $this->activeSurau();
        $bulan = $request->validate([
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ])['bulan'];

        if ($bulan > date('Y-m')) {
            return redirect()->route('surau.kewangan.index', ['tab' => 'aliran'])
                ->with('error', 'Laporan aliran tunai bagi bulan masa hadapan (' . $bulan . ') belum boleh dihantar kerana tarikh belum tiba.');
        }

        // Kemaskini status transaksi bulan ini kepada MENUNGGU
        $surau->transaksiKewangan()
            ->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulan])
            ->whereIn('status_pengesahan_pengerusi', ['DRAF', 'KUIRI'])
            ->update(['status_pengesahan_pengerusi' => 'MENUNGGU']);

        SurauKewanganPengesahan::updateOrCreate(
            [
                'surau_id' => $surau->id,
                'jenis_laporan' => 'ALIRAN_TUNAI',
                'bulan_tahun' => $bulan,
                'peranan_pengesah' => 'PENGERUSI',
            ],
            [
                'status' => 'MENUNGGU',
                'catatan' => null,
                'tarikh_tindakan' => now(),
            ]
        );

        return redirect()->route('surau.kewangan.index', ['tab' => 'aliran'])->with('success', "Laporan Aliran Tunai bagi bulan {$bulan} telah dihantar kepada Pengerusi Surau untuk pengesahan.");
    }

    public function hantarPenyataTahunan(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);

        // Semak bahawa semua laporan aliran tunai bulanan bagi tahun mesyuarat telah disahkan oleh Pengerusi
        $tahunMesyuarat = $mesyuarat->tahun;
        $senaraiBulanTahun = SurauKewanganTransaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahunMesyuarat)
            ->selectRaw("DISTINCT DATE_FORMAT(tarikh, '%Y-%m') as bulan")
            ->pluck('bulan');

        if ($senaraiBulanTahun->isEmpty()) {
            return redirect()->route('surau.kewangan.index', ['tab' => 'agm'])
                ->with('error', "Tiada sebarang rekod transaksi kewangan bagi tahun {$tahunMesyuarat}.");
        }

        $bulanBelumDisahkan = [];
        foreach ($senaraiBulanTahun as $bln) {
            $sah = SurauKewanganPengesahan::where('surau_id', $surau->id)
                ->where('jenis_laporan', 'ALIRAN_TUNAI')
                ->where('bulan_tahun', $bln)
                ->where('peranan_pengesah', 'PENGERUSI')
                ->where('status', 'DISAHKAN')
                ->exists();

            if (!$sah) {
                $bulanBelumDisahkan[] = $bln;
            }
        }

        if (!empty($bulanBelumDisahkan)) {
            $senaraiLabel = implode(', ', $bulanBelumDisahkan);
            return redirect()->route('surau.kewangan.index', ['tab' => 'agm'])
                ->with('error', "Penyata Kewangan Tahunan belum boleh dihantar. Terdapat bulan yang belum disahkan oleh Pengerusi Surau: {$senaraiLabel}. Sila pastikan semua transaksi bulanan telah disemak dan disahkan terlebih dahulu.");
        }

        // Pastikan penyata bank telah dimuat naik
        if (!$mesyuarat->penyataBank()->exists()) {
            return redirect()->route('surau.kewangan.index', ['tab' => 'agm'])->with('error', 'Sila muat naik sekurang-kurangnya satu salinan Penyata Bank rasmi sebelum menghantar Penyata Kewangan Tahunan.');
        }

        // Jana salinan PDF penyata tahunan secara automatik
        $pdfPath = $this->janaDanSimpanPdfPenyata($mesyuarat, $surau);
        $mesyuarat->update(['laporan_kewangan_path' => $pdfPath]);

        // Cipta atau reset rekod pengesahan Pengerusi
        SurauKewanganPengesahan::updateOrCreate(
            [
                'surau_id' => $surau->id,
                'agm_mesyuarat_id' => $mesyuarat->id,
                'jenis_laporan' => 'PENYATA_TAHUNAN',
                'peranan_pengesah' => 'PENGERUSI',
            ],
            [
                'status' => 'MENUNGGU',
                'catatan' => null,
                'tarikh_tindakan' => now(),
            ]
        );

        // Tetapkan entri menunggu untuk Pemeriksa Kira-Kira 1 & 2
        foreach (['PEMERIKSA_1', 'PEMERIKSA_2'] as $peranan) {
            SurauKewanganPengesahan::updateOrCreate(
                [
                    'surau_id' => $surau->id,
                    'agm_mesyuarat_id' => $mesyuarat->id,
                    'jenis_laporan' => 'PENYATA_TAHUNAN',
                    'peranan_pengesah' => $peranan,
                ],
                [
                    'status' => 'MENUNGGU',
                    'catatan' => null,
                    'tarikh_tindakan' => null,
                ]
            );
        }

        return redirect()->route('surau.kewangan.index', ['tab' => 'agm'])->with('success', 'Penyata Kewangan Tahunan telah berjaya dijana dan dikemukakan kepada Pengerusi Surau untuk semakan dan pengesahan.');
    }

    public function cetakPenyataTahunan(Request $request, ?SurauAgmMesyuarat $mesyuarat = null)
    {
        $surau = $this->activeSurau();
        $tahun = (int) $request->get('tahun', date('Y'));

        if ($mesyuarat && $mesyuarat->exists) {
            abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);
            $tahun = (int) $mesyuarat->tahun;
        } else {
            $sesi = $surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa();
            if ($sesi) {
                $mesyuarat = SurauAgmMesyuarat::where('agm_sesi_id', $sesi->id)
                    ->where('bilangan', 2)
                    ->where('tahun', $tahun)
                    ->first();
            }
        }

        $belum = [];
        $sahPengerusi = $mesyuarat ? SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PENGERUSI')
            ->where('status', 'DISAHKAN')
            ->exists() : false;
        $sahP1 = $mesyuarat ? SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PEMERIKSA_1')
            ->whereIn('status', ['DIPERAKUKAN', 'DISAHKAN'])
            ->exists() : false;
        $sahP2 = $mesyuarat ? SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PEMERIKSA_2')
            ->whereIn('status', ['DIPERAKUKAN', 'DISAHKAN'])
            ->exists() : false;

        if (!$sahPengerusi) {
            $belum[] = 'Pengerusi Surau';
        }
        if (!$sahP1) {
            $belum[] = 'Pemeriksa Kira-Kira 1';
        }
        if (!$sahP2) {
            $belum[] = 'Pemeriksa Kira-Kira 2';
        }

        if (!empty($belum)) {
            abort(403, "Penyata Kewangan Tahunan {$tahun} belum boleh dicetak. Semua proses pengesahan dan perakuan audit mesti diselesaikan terlebih dahulu (Belum selesai: " . implode(', ', $belum) . ").");
        }

        $data = $this->sediakanDataPenyata($mesyuarat, $surau, $tahun);
        $pdf = Pdf::loadView('pdf.penyata_kewangan_rasmi', $data)->setPaper('a4', 'portrait');

        return $pdf->stream("Penyata_Kewangan_{$surau->nama_surau}_{$tahun}.pdf");
    }

    public function cetakAliranBulananPdf(string $bulan)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        $pengesahan = SurauKewanganPengesahan::where('surau_id', $surau->id)
            ->where('jenis_laporan', 'ALIRAN_TUNAI')
            ->where('bulan_tahun', $bulan)
            ->where('peranan_pengesah', 'PENGERUSI')
            ->first();

        if (!$pengesahan || $pengesahan->status !== 'DISAHKAN') {
            abort(403, "Laporan Aliran Tunai bulan {$bulan} belum boleh dicetak. Ia hanya boleh dicetak selepas dihantar oleh Bendahari dan disahkan oleh Pengerusi Surau.");
        }

        $transaksiList = $surau->transaksiKewangan()
            ->whereRaw("DATE_FORMAT(tarikh, '%Y-%m') = ?", [$bulan])
            ->orderBy('tarikh')
            ->get();

        $pendapatanList = $transaksiList->where('jenis', 'PENDAPATAN')->values();
        $perbelanjaanList = $transaksiList->where('jenis', 'PERBELANJAAN')->values();

        $totalPendapatan = (float) $pendapatanList->sum('jumlah');
        $totalPerbelanjaan = (float) $perbelanjaanList->sum('jumlah');
        $bakiBulan = $totalPendapatan - $totalPerbelanjaan;

        $ajkList = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();

        // 1. Bendahari
        $ajkBendahari = $ajkList->firstWhere('jawatan', 'Bendahari');
        $userBendahari = $ajkBendahari ? User::where(function ($q) use ($ajkBendahari) {
            $q->where('email', $ajkBendahari->email);
            if ($ajkBendahari->ic_no) {
                $q->orWhere('no_kad_pengenalan', $ajkBendahari->ic_no);
            }
        })->first() : null;
        if (!$userBendahari && Auth::check() && Auth::user()->hasRole('bendahari')) {
            $userBendahari = Auth::user();
        }
        $namaBendahari = $ajkBendahari?->nama ?? ($userBendahari?->name ?? 'Bendahari Surau');
        $tandatanganBendahari = $this->ambilImejTandatangan($userBendahari?->tandatangan_path);

        // 2. Pengerusi
        $ajkPengerusi = $ajkList->firstWhere('jawatan', 'Pengerusi');
        $userPengerusi = $ajkPengerusi ? User::where(function ($q) use ($ajkPengerusi) {
            $q->where('email', $ajkPengerusi->email);
            if ($ajkPengerusi->ic_no) {
                $q->orWhere('no_kad_pengenalan', $ajkPengerusi->ic_no);
            }
        })->first() : null;
        if (!$userPengerusi && $pengesahan?->user_id) {
            $userPengerusi = User::find($pengesahan->user_id);
        }
        $namaPengerusi = $ajkPengerusi?->nama ?? ($userPengerusi?->name ?? 'Pengerusi Surau');
        $tandatanganPengerusi = ($pengesahan && $pengesahan->status === 'DISAHKAN')
            ? $this->ambilImejTandatangan($userPengerusi?->tandatangan_path)
            : null;

        $namaBulanPenuh = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y');

        $data = compact(
            'surau',
            'sesi',
            'bulan',
            'namaBulanPenuh',
            'pengesahan',
            'transaksiList',
            'pendapatanList',
            'perbelanjaanList',
            'totalPendapatan',
            'totalPerbelanjaan',
            'bakiBulan',
            'namaBendahari',
            'namaPengerusi',
            'tandatanganBendahari',
            'tandatanganPengerusi'
        );

        $pdf = Pdf::loadView('pdf.aliran_bulanan_rasmi', $data)->setPaper('a4', 'portrait');

        return $pdf->stream("Laporan_Aliran_Tunai_{$surau->nama_surau}_{$bulan}.pdf");
    }

    private function janaDanSimpanPdfPenyata(SurauAgmMesyuarat $mesyuarat, Surau $surau): string
    {
        $data = $this->sediakanDataPenyata($mesyuarat, $surau, $mesyuarat->tahun);
        $pdf = Pdf::loadView('pdf.penyata_kewangan_rasmi', $data)->setPaper('a4', 'portrait');

        $fileName = "kewangan/{$surau->id}/penyata_tahunan/Penyata_Kewangan_AGM_{$mesyuarat->id}_{$mesyuarat->tahun}.pdf";
        Storage::disk('public')->put($fileName, $pdf->output());

        return $fileName;
    }

    public function sediakanDataPenyata(?SurauAgmMesyuarat $mesyuarat, Surau $surau, ?int $tahun = null): array
    {
        $sesi = $mesyuarat?->sesi ?? $surau->sesiSemasa();
        $tahun = $tahun ?? ($mesyuarat?->tahun ?? (int) date('Y'));

        $pendapatanByKategori = SurauKewanganTransaksi::where('surau_id', $surau->id)
            ->where('jenis', 'PENDAPATAN')
            ->whereYear('tarikh', $tahun)
            ->select('kategori', DB::raw('SUM(jumlah) as total'))
            ->groupBy('kategori')
            ->get();

        $perbelanjaanByKategori = SurauKewanganTransaksi::where('surau_id', $surau->id)
            ->where('jenis', 'PERBELANJAAN')
            ->whereYear('tarikh', $tahun)
            ->select('kategori', DB::raw('SUM(jumlah) as total'))
            ->groupBy('kategori')
            ->get();

        $totalPendapatan = (float) $pendapatanByKategori->sum('total');
        $totalPerbelanjaan = (float) $perbelanjaanByKategori->sum('total');
        $lebihanKurangan = $totalPendapatan - $totalPerbelanjaan;

        // Senarai Penyata Bank Bulanan bagi Tahun Tersebut
        $senaraiPenyataBankTahun = SurauAgmPenyataBank::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', $tahun . '-%')
            ->orderBy('bulan_tahun')
            ->get();

        $penyataBank = $mesyuarat?->penyataBank()->first() 
            ?? $senaraiPenyataBankTahun->last() 
            ?? SurauAgmPenyataBank::where('surau_id', $surau->id)->latest('tarikh_penyata')->first();

        // 4 Tandatangan / Perakuan
        $ajkList = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();

        // 1. Bendahari
        $ajkBendahari = $ajkList->firstWhere('jawatan', 'Bendahari');
        $userBendahari = $ajkBendahari ? User::where(function ($q) use ($ajkBendahari) {
            $q->where('email', $ajkBendahari->email);
            if ($ajkBendahari->ic_no) {
                $q->orWhere('no_kad_pengenalan', $ajkBendahari->ic_no);
            }
        })->first() : null;
        if (!$userBendahari && Auth::check() && Auth::user()->hasRole('bendahari')) {
            $userBendahari = Auth::user();
        }
        $namaBendahari = $ajkBendahari?->nama ?? ($userBendahari?->name ?? 'Bendahari Surau');
        $tandatanganBendahari = $this->ambilImejTandatangan($userBendahari?->tandatangan_path);

        // 2. Pengerusi
        $pengesahanPengerusi = $mesyuarat ? SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PENGERUSI')
            ->first() : null;

        $ajkPengerusi = $ajkList->firstWhere('jawatan', 'Pengerusi');
        $userPengerusi = $ajkPengerusi ? User::where(function ($q) use ($ajkPengerusi) {
            $q->where('email', $ajkPengerusi->email);
            if ($ajkPengerusi->ic_no) {
                $q->orWhere('no_kad_pengenalan', $ajkPengerusi->ic_no);
            }
        })->first() : null;
        if (!$userPengerusi && $pengesahanPengerusi?->user_id) {
            $userPengerusi = User::find($pengesahanPengerusi->user_id);
        }
        $namaPengerusi = $ajkPengerusi?->nama ?? ($userPengerusi?->name ?? 'Pengerusi Surau');
        $tandatanganPengerusi = ($pengesahanPengerusi && $pengesahanPengerusi->status === 'DISAHKAN')
            ? $this->ambilImejTandatangan($userPengerusi?->tandatangan_path)
            : null;

        // 3. Pemeriksa Kira-Kira 1
        $pengesahanPemeriksa1 = $mesyuarat ? SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PEMERIKSA_1')
            ->first() : null;

        $ajkP1 = $ajkList->first(fn ($a) => in_array($a->jawatan, ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira']));
        $userPemeriksa1 = $ajkP1 ? User::where(function ($q) use ($ajkP1) {
            $q->where('email', $ajkP1->email);
            if ($ajkP1->ic_no) {
                $q->orWhere('no_kad_pengenalan', $ajkP1->ic_no);
            }
        })->first() : null;
        if (!$userPemeriksa1 && $pengesahanPemeriksa1?->user_id) {
            $userPemeriksa1 = User::find($pengesahanPemeriksa1->user_id);
        }
        $namaPemeriksa1 = $ajkP1?->nama ?? ($userPemeriksa1?->name ?? 'Pemeriksa Kira-Kira 1');
        $tandatanganPemeriksa1 = ($pengesahanPemeriksa1 && $pengesahanPemeriksa1->status === 'DIPERAKUKAN')
            ? $this->ambilImejTandatangan($userPemeriksa1?->tandatangan_path)
            : null;

        // 4. Pemeriksa Kira-Kira 2
        $pengesahanPemeriksa2 = $mesyuarat ? SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', 'PEMERIKSA_2')
            ->first() : null;

        $ajkP2 = $ajkList->firstWhere('jawatan', 'Pemeriksa Kira-Kira 2');
        $userPemeriksa2 = $ajkP2 ? User::where(function ($q) use ($ajkP2) {
            $q->where('email', $ajkP2->email);
            if ($ajkP2->ic_no) {
                $q->orWhere('no_kad_pengenalan', $ajkP2->ic_no);
            }
        })->first() : null;
        if (!$userPemeriksa2 && $pengesahanPemeriksa2?->user_id) {
            $userPemeriksa2 = User::find($pengesahanPemeriksa2->user_id);
        }
        $namaPemeriksa2 = $ajkP2?->nama ?? ($userPemeriksa2?->name ?? 'Pemeriksa Kira-Kira 2');
        $tandatanganPemeriksa2 = ($pengesahanPemeriksa2 && $pengesahanPemeriksa2->status === 'DIPERAKUKAN')
            ? $this->ambilImejTandatangan($userPemeriksa2?->tandatangan_path)
            : null;

        return compact(
            'surau',
            'sesi',
            'mesyuarat',
            'tahun',
            'pendapatanByKategori',
            'perbelanjaanByKategori',
            'totalPendapatan',
            'totalPerbelanjaan',
            'lebihanKurangan',
            'penyataBank',
            'senaraiPenyataBankTahun',
            'namaBendahari',
            'namaPengerusi',
            'namaPemeriksa1',
            'namaPemeriksa2',
            'pengesahanPengerusi',
            'pengesahanPemeriksa1',
            'pengesahanPemeriksa2',
            'tandatanganBendahari',
            'tandatanganPengerusi',
            'tandatanganPemeriksa1',
            'tandatanganPemeriksa2'
        );
    }

    public function sediakanDataPenyataTahunanRingkas(Surau $surau, int $tahun): array
    {
        return $this->sediakanDataPenyata(null, $surau, $tahun);
    }

    /**
     * Dapatkan imej tandatangan pengguna sebagai data URI (base64) untuk DomPDF
     */
    private function ambilImejTandatangan(?string $laluan): ?string
    {
        if (!$laluan) {
            return null;
        }

        if (!Storage::disk('local')->exists($laluan)) {
            return null;
        }

        $penuh = Storage::disk('local')->path($laluan);
        if (!is_file($penuh)) {
            return null;
        }

        $mime = mime_content_type($penuh) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($penuh));
    }
}
