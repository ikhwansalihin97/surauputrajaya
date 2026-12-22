<?php

namespace App\Http\Controllers\Pemeriksa;

use App\Http\Controllers\Controller;
use App\Mail\KeputusanAuditPenyataTahunanV2Mail;
use App\Models\Surau;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuditKewanganV2Controller extends Controller
{
    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();
        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }

    /**
     * Tentukan sama ada pengguna semasa adalah Pemeriksa Kira-Kira 1 atau 2 bagi tahun/sesi berkenaan
     */
    private function perananPemeriksa(Surau $surau, ?int $tahun = null): ?int
    {
        $user = Auth::user();
        $sesi = $tahun ? ($surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa()) : $surau->sesiSemasa();
        if (!$sesi) return 1;

        $ajk1 = SurauCommittee::where('agm_sesi_id', $sesi->id)
            ->where('jawatan', 'Pemeriksa Kira-Kira 1')
            ->first();
        if ($ajk1 && ($ajk1->email === $user->email || ($ajk1->ic_no && $ajk1->ic_no === $user->no_kad_pengenalan))) {
            return 1;
        }

        $ajk2 = SurauCommittee::where('agm_sesi_id', $sesi->id)
            ->where('jawatan', 'Pemeriksa Kira-Kira 2')
            ->first();
        if ($ajk2 && ($ajk2->email === $user->email || ($ajk2->ic_no && $ajk2->ic_no === $user->no_kad_pengenalan))) {
            return 2;
        }

        // Lalai berdasarkan nama jawatan pivot atau id jika sama
        return 1;
    }

    /**
     * Dashboard Utama Pemeriksa Kira-Kira (100% Modul Kewangan V2)
     */
    public function dashboard(Request $request)
    {
        $surau = $this->activeSurau();

        // Senarai semua penyata tahunan V2 surau ini (terkini di atas)
        $senaraiPenyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->orderByDesc('tahun')
            ->get();

        $tahunDefault = $senaraiPenyata->first()?->tahun ?? (int) date('Y');
        $tahunAudit = (int) $request->get('tahun', $tahunDefault);

        $penyataAktif = $senaraiPenyata->firstWhere('tahun', $tahunAudit);
        $sesi = $surau->sesiBagiTahun($tahunAudit) ?? $surau->sesiSemasa();
        $pemeriksaNo = $this->perananPemeriksa($surau, $tahunAudit) ?? 1;
        $slotSaya = $pemeriksaNo === 2 ? 'PEMERIKSA_2' : 'PEMERIKSA_1';

        // Ringkasan Buku Tunai & Pecahan Tunai/Bank V2 bagi tahun dipilih
        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->where('tahun', $tahunAudit)
            ->first();
        $bulanMula = $tetapan ? $tetapan->bulanMulaEfektif() : 1;
        $kodBulanMula = sprintf('%04d-%02d', $tahunAudit, $bulanMula);
        $jumlahBulanAktif = 13 - $bulanMula;
        $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? 0.0);

        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahunAudit)
            ->get();
        $transaksiPendapatan = $transaksiTahun->where('jenis', 'PENDAPATAN');
        $transaksiPerbelanjaan = $transaksiTahun->where('jenis', 'PERBELANJAAN');
        $totalPendapatan = (float) $transaksiPendapatan->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiPerbelanjaan->sum('jumlah');
        $bakiSemasa = $bakiAwal + ($totalPendapatan - $totalPerbelanjaan);

        $pecahanAkhirTahun = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, sprintf('%04d-12', $tahunAudit));
        $bakiTunaiAkhirTahun = $pecahanAkhirTahun['akhir_tunai'];
        $bakiBankAkhirTahun = $pecahanAkhirTahun['akhir_bank'];

        // Status penutupan bulanan, wajib bank & fail penyata bank V2 (mengikut bulan aktif)
        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahunAudit}-%")
            ->where('bulan_tahun', '>=', $kodBulanMula)
            ->orderBy('bulan_tahun')
            ->get();

        $tutupByKod = $senaraiTutupBulan->keyBy('bulan_tahun');
        $jumlahBulanDisahkan = 0;
        $jumlahBulanWajibBank = 0;
        $bulanBankVarians = 0;

        for ($m = $bulanMula; $m <= 12; $m++) {
            $kod = sprintf('%04d-%02d', $tahunAudit, $m);
            $tb = $tutupByKod->get($kod);
            if ($tb && $tb->status === 'DISAHKAN') {
                $jumlahBulanDisahkan++;
            }
            if ($surau->adakahAkaunBankAktifPadaBulan($kod)) {
                $jumlahBulanWajibBank++;
                if ($tb && $tb->baki_penyata_bank !== null) {
                    $bakiBankBulanIni = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                    if (abs($bakiBankBulanIni - (float) $tb->baki_penyata_bank) >= 0.01) {
                        $bulanBankVarians++;
                    }
                }
            }
        }

        $penyataBankList = $senaraiTutupBulan
            ->filter(fn ($tb) => !empty($tb->fail_penyata_bank_path) && $surau->adakahAkaunBankAktifPadaBulan($tb->bulan_tahun))
            ->values();

        // Indikator risiko audit awal (resit hilang & varians bank)
        $jumlahTransaksiAudit = $transaksiPendapatan->count() + $transaksiPerbelanjaan->count();
        $jumlahTiadaResit = $transaksiPendapatan->filter(fn ($t) => empty($t->fail_resit_path))->count()
            + $transaksiPerbelanjaan->filter(fn ($t) => empty($t->fail_resit_path))->count();

        // Senarai tahun pilihan termasuk tahun semasa jika belum ada rekod penyata
        $tahunSemasa = (int) date('Y');
        $senaraiTahunPilihan = $senaraiPenyata->pluck('tahun')
            ->push($tahunSemasa)
            ->push($tahunAudit)
            ->unique()
            ->sortDesc()
            ->values();

        $namaPegawai = $this->ambilNamaPegawaiUtama($sesi);
        $namaPengerusi = $penyataAktif?->pengerusi?->name ?? $namaPegawai['pengerusi'];
        $namaPemeriksa1 = $penyataAktif?->pemeriksa1?->name ?? $namaPegawai['pemeriksa_1'];
        $namaPemeriksa2 = $penyataAktif?->pemeriksa2?->name ?? $namaPegawai['pemeriksa_2'];

        // Status Pengesahan Pengerusi & Dwi-Pemeriksa V2
        $statusPengerusi = $penyataAktif?->status_pengerusi ?? 'DRAF';
        $statusPemeriksa1 = $penyataAktif?->status_pemeriksa_1 ?? 'DRAF';
        $statusPemeriksa2 = $penyataAktif?->status_pemeriksa_2 ?? 'DRAF';
        $statusSaya = $pemeriksaNo === 2 ? $statusPemeriksa2 : $statusPemeriksa1;

        $pengerusiLulus = ($statusPengerusi === 'DISAHKAN');
        $p1Lulus = in_array($statusPemeriksa1, ['DIPERAKUKAN', 'DISAHKAN'], true);
        $p2Lulus = in_array($statusPemeriksa2, ['DIPERAKUKAN', 'DISAHKAN'], true);
        $kiraanAudit = ($p1Lulus ? 1 : 0) + ($p2Lulus ? 1 : 0);
        $korumLengkap = ($p1Lulus && $p2Lulus);

        // Senarai Tindakan Segera Pemeriksa Kira-Kira (untuk tab side panel kanan)
        $tindakanPentingPemeriksa = collect();
        $labelSlotSaya = $slotSaya === 'PEMERIKSA_2' ? 'Pemeriksa Kira-Kira 2' : 'Pemeriksa Kira-Kira 1';

        foreach ($senaraiPenyata as $pItem) {
            if ($pItem->status_pengerusi !== 'DISAHKAN') {
                continue;
            }
            $slotPemeriksaItem = $this->perananPemeriksa($surau, (int) $pItem->tahun) ?? $pemeriksaNo;
            $statusSlotItem = $slotPemeriksaItem === 2 ? $pItem->status_pemeriksa_2 : $pItem->status_pemeriksa_1;

            if (in_array($statusSlotItem, ['DIPERAKUKAN', 'DISAHKAN'], true)) {
                continue;
            }

            if ($statusSlotItem === 'KUIRI') {
                $tindakanPentingPemeriksa->push([
                    'kategori'     => 'KUIRI_AUDIT',
                    'badge'        => 'Kuiri Aktif',
                    'tahap'        => 'warning',
                    'ikon'         => 'fa-clipboard-question',
                    'tajuk'        => "Pantau Kuiri Audit Penyata {$pItem->tahun}",
                    'penerangan'   => "Anda telah merekodkan kuiri audit bagi Penyata Kewangan Tahunan {$pItem->tahun}. Menunggu maklum balas dan pembetulan Bendahari.",
                    'pautan'       => route('pemeriksa.audit_v2.show', $pItem->tahun),
                    'label_butang' => 'Semak Kuiri',
                ]);
            } else {
                $tindakanPentingPemeriksa->push([
                    'kategori'     => 'PERAKUAN_AUDIT',
                    'badge'        => 'Menunggu Perakuan',
                    'tahap'        => 'danger',
                    'ikon'         => 'fa-scale-balanced',
                    'tajuk'        => "Audit & Perakukan Penyata Tahunan {$pItem->tahun}",
                    'penerangan'   => "Penyata Kewangan Tahunan {$pItem->tahun} telah disahkan Pengerusi dan sedia untuk semakan serta perakuan {$labelSlotSaya}.",
                    'pautan'       => route('pemeriksa.audit_v2.show', $pItem->tahun),
                    'label_butang' => 'Buka Ruang Audit',
                ]);
            }
        }

        if ($bulanBankVarians > 0 && !$korumLengkap) {
            $tindakanPentingPemeriksa->push([
                'kategori'     => 'VARIANS_BANK',
                'badge'        => 'Risiko Bank',
                'tahap'        => 'danger',
                'ikon'         => 'fa-building-columns',
                'tajuk'        => "Semak {$bulanBankVarians} Bulan Bervarians Bank ({$tahunAudit})",
                'penerangan'   => "Terdapat perbezaan baki buku bank berbanding penyata bank rasmi bagi {$bulanBankVarians} bulan dalam tahun {$tahunAudit}.",
                'pautan'       => route('pemeriksa.audit_v2.show', $tahunAudit),
                'label_butang' => 'Semak Varians',
            ]);
        }

        if ($jumlahTiadaResit > 0 && $pengerusiLulus && !$korumLengkap) {
            $tindakanPentingPemeriksa->push([
                'kategori'     => 'TIADA_RESIT',
                'badge'        => 'Lampiran Resit',
                'tahap'        => 'warning',
                'ikon'         => 'fa-receipt',
                'tajuk'        => "Semak {$jumlahTiadaResit} Transaksi Tanpa Resit ({$tahunAudit})",
                'penerangan'   => "Daripada {$jumlahTransaksiAudit} transaksi tahun {$tahunAudit}, sebanyak {$jumlahTiadaResit} rekod tidak mempunyai lampiran resit digital.",
                'pautan'       => route('pemeriksa.audit_v2.show', $tahunAudit),
                'label_butang' => 'Semak Transaksi',
            ]);
        }

        return view('pemeriksa.dashboard', compact(
            'surau',
            'sesi',
            'tahunAudit',
            'senaraiPenyata',
            'senaraiTahunPilihan',
            'penyataAktif',
            'pemeriksaNo',
            'slotSaya',
            'bulanMula',
            'jumlahBulanAktif',
            'jumlahBulanWajibBank',
            'bakiAwal',
            'totalPendapatan',
            'totalPerbelanjaan',
            'bakiSemasa',
            'bakiTunaiAkhirTahun',
            'bakiBankAkhirTahun',
            'jumlahBulanDisahkan',
            'bulanBankVarians',
            'jumlahTransaksiAudit',
            'jumlahTiadaResit',
            'penyataBankList',
            'namaPengerusi',
            'namaPemeriksa1',
            'namaPemeriksa2',
            'statusPengerusi',
            'statusPemeriksa1',
            'statusPemeriksa2',
            'statusSaya',
            'pengerusiLulus',
            'p1Lulus',
            'p2Lulus',
            'kiraanAudit',
            'korumLengkap',
            'tindakanPentingPemeriksa'
        ));
    }

    public function index()
    {
        $surau = $this->activeSurau();
        $tahun = (int) date('Y');

        // Jika ada rekod terkini atau lalai tahun semasa, bawa terus ke paparan penyata tahunan yang lengkap
        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        if (!$penyata) {
            $penyataTerakhir = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
                ->orderByDesc('tahun')
                ->first();
            if ($penyataTerakhir) {
                return redirect()->route('pemeriksa.audit_v2.show', $penyataTerakhir->tahun);
            }

            return redirect()->route('pemeriksa.dashboard')
                ->with('warning', 'Belum ada Penyata Kewangan Tahunan (V2) yang direkodkan untuk diaudit pada masa ini.');
        }

        return redirect()->route('pemeriksa.audit_v2.show', $tahun);
    }

    public function show(int $tahun)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa();
        $pemeriksaNo = $this->perananPemeriksa($surau, $tahun);

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        if (!$penyata) {
            return redirect()->route('pemeriksa.dashboard')
                ->with('warning', "Belum ada rekod Penyata Kewangan Tahunan bagi tahun {$tahun} untuk diaudit pada masa ini.");
        }

        $tetapan = SurauKewanganV2Tetapan::untukSurauDanTahun($surau, $tahun);
        $bulanMula = $tetapan->bulanMulaEfektif();
        $jumlahBulanAktif = 13 - $bulanMula;
        $bakiAwal = (float) $tetapan->jumlah_baki_awal;
        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->whereYear('tarikh', $tahun)->get();

        $totalPendapatan = (float) $transaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $lebihan = $totalPendapatan - $totalPerbelanjaan;
        $bakiBuku = $bakiAwal + $lebihan;
        $bakiAkhirBuku = $bakiBuku;

        $pendapatanByKategori = $transaksiTahun->where('jenis', 'PENDAPATAN')->groupBy('kategori')->map->sum('jumlah');
        $perbelanjaanByKategori = $transaksiTahun->where('jenis', 'PERBELANJAAN')->groupBy('kategori')->map->sum('jumlah');

        // Kumpulan transaksi mengikut kategori dan disusun mengikut tarikh (Tab 2 & Tab 3)
        $transaksiPendapatan = $transaksiTahun->where('jenis', 'PENDAPATAN');
        $transaksiPerbelanjaan = $transaksiTahun->where('jenis', 'PERBELANJAAN');

        $transaksiPendapatanGrouped = $transaksiPendapatan->sortBy('tarikh')->groupBy('kategori');
        $transaksiPerbelanjaanGrouped = $transaksiPerbelanjaan->sortBy('tarikh')->groupBy('kategori');

        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->orderBy('bulan_tahun')
            ->get();

        $pecahanAkhirTahun = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, sprintf('%04d-12', $tahun));
        $bakiTunaiAkhirTahun = $pecahanAkhirTahun['akhir_tunai'];
        $bakiBankAkhirTahun = $pecahanAkhirTahun['akhir_bank'];

        $namaBulanMs = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
            5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember',
        ];
        $tutupByKod = $senaraiTutupBulan->keyBy('bulan_tahun');
        $bulanDisahkanAktif = 0;
        $bulanBankVarians = 0;
        $bulanBankTiadaPenyata = 0;
        $senaraiBulanVarians = [];
        for ($m = $bulanMula; $m <= 12; $m++) {
            $kod = sprintf('%04d-%02d', $tahun, $m);
            $tb = $tutupByKod->get($kod);
            $bankAktifBln = $surau->adakahAkaunBankAktifPadaBulan($kod);

            if ($tb && $tb->status === 'DISAHKAN') {
                $bulanDisahkanAktif++;
            }
            if ($tb && $tb->baki_penyata_bank !== null) {
                $bakiBankBulanIni = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                $variansBln = round($bakiBankBulanIni - (float) $tb->baki_penyata_bank, 2);
                if (abs($variansBln) >= 0.01) {
                    $bulanBankVarians++;
                    $senaraiBulanVarians[] = [
                        'kod' => $kod,
                        'nama' => $namaBulanMs[$m] . ' ' . $tahun,
                        'buku_bank' => $bakiBankBulanIni,
                        'penyata_bank' => (float) $tb->baki_penyata_bank,
                        'varians' => $variansBln,
                    ];
                }
            } elseif ($bankAktifBln) {
                $bulanBankTiadaPenyata++;
            }
        }

        $tbDisember = $tutupByKod->get(sprintf('%04d-12', $tahun));
        $bakiPenyataBankDisember = $tbDisember?->baki_penyata_bank;
        $variansBankDisember = $bakiPenyataBankDisember !== null
            ? round($bakiBankAkhirTahun - (float) $bakiPenyataBankDisember, 2)
            : null;

        $statistikAudit = [
            'bulan_aktif_disahkan' => $bulanDisahkanAktif,
            'jumlah_bulan_aktif' => $jumlahBulanAktif,
            'bulan_bank_varians' => $bulanBankVarians,
            'bulan_bank_tiada_penyata' => $bulanBankTiadaPenyata,
            'senarai_bulan_varians' => $senaraiBulanVarians,
            'pendapatan_jumlah' => $transaksiPendapatan->count(),
            'pendapatan_tiada_lampiran' => $transaksiPendapatan->filter(fn ($t) => empty($t->fail_resit_path))->count(),
            'perbelanjaan_jumlah' => $transaksiPerbelanjaan->count(),
            'perbelanjaan_tiada_lampiran' => $transaksiPerbelanjaan->filter(fn ($t) => empty($t->fail_resit_path))->count(),
        ];

        $senaraiTahun = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->push($tahun)
            ->unique()
            ->sortDesc()
            ->values();

        $bolehTindakanAudit = ($penyata->status_pengerusi === 'DISAHKAN' && $penyata->status_keseluruhan !== 'LENGKAP_AUDIT');

        $namaPegawai = $this->ambilNamaPegawaiUtama($sesi);
        $namaBendahari = $namaPegawai['bendahari'];
        $namaPengerusi = $namaPegawai['pengerusi'];
        $namaPemeriksa1 = $namaPegawai['pemeriksa_1'];
        $namaPemeriksa2 = $namaPegawai['pemeriksa_2'];

        return view('pemeriksa.v2.semak_audit_v2', compact(
            'surau',
            'sesi',
            'tahun',
            'pemeriksaNo',
            'penyata',
            'tetapan',
            'bulanMula',
            'jumlahBulanAktif',
            'senaraiTahun',
            'bolehTindakanAudit',
            'statistikAudit',
            'totalPendapatan',
            'totalPerbelanjaan',
            'lebihan',
            'bakiBuku',
            'bakiAkhirBuku',
            'bakiTunaiAkhirTahun',
            'bakiBankAkhirTahun',
            'bakiPenyataBankDisember',
            'variansBankDisember',
            'pendapatanByKategori',
            'perbelanjaanByKategori',
            'transaksiPendapatanGrouped',
            'transaksiPerbelanjaanGrouped',
            'senaraiTutupBulan',
            'namaBendahari',
            'namaPengerusi',
            'namaPemeriksa1',
            'namaPemeriksa2'
        ));
    }

    /**
     * Dapatkan nama pegawai utama (Bendahari, Pengerusi, Pemeriksa 1 & 2) bagi sesuatu sesi AGM.
     */
    private function ambilNamaPegawaiUtama(?\App\Models\SurauAgmSesi $sesi): array
    {
        $ajkList = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();
        $senaraiPemeriksa = $ajkList->filter(
            fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false
        )->values();

        return [
            'bendahari' => $ajkList->first(fn ($c) => stripos($c->jawatan, 'bendahari') !== false)?->nama ?? 'Bendahari Surau',
            'pengerusi' => $ajkList->first(
                fn ($c) => stripos($c->jawatan, 'pengerusi') !== false && stripos($c->jawatan, 'timbalan') === false && stripos($c->jawatan, 'naib') === false
            )?->nama ?? 'Pengerusi Surau',
            'pemeriksa_1' => $ajkList->first(
                fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '1') || stripos($c->jawatan, 'satu') !== false)
            )?->nama ?? $senaraiPemeriksa->get(0)?->nama ?? 'Pemeriksa Kira-Kira 1',
            'pemeriksa_2' => $ajkList->first(
                fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '2') || stripos($c->jawatan, 'dua') !== false)
            )?->nama ?? $senaraiPemeriksa->get(1)?->nama ?? 'Pemeriksa Kira-Kira 2',
        ];
    }

    /**
     * Semak sama ada penyata tahunan layak menerima tindakan audit (wajib disahkan Pengerusi dahulu).
     */
    private function semakKelayakanTindakanAudit(SurauKewanganV2PenyataTahunan $penyata, int $tahun): ?string
    {
        if ($penyata->status_pengerusi !== 'DISAHKAN') {
            return "Tindakan audit belum dibuka. Penyata Kewangan Tahunan {$tahun} mesti dihantar oleh Bendahari dan disahkan oleh Pengerusi Surau terlebih dahulu.";
        }

        if ($penyata->status_keseluruhan === 'LENGKAP_AUDIT') {
            return "Penyata Kewangan Tahunan {$tahun} telah lengkap diaudit dan dimuktamadkan.";
        }

        return null;
    }

    public function perakukan(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $pemeriksaNo = $this->perananPemeriksa($surau, $tahun);

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->firstOrFail();

        if ($ralat = $this->semakKelayakanTindakanAudit($penyata, $tahun)) {
            return redirect()->route('pemeriksa.audit_v2.show', $tahun)->with('error', $ralat);
        }

        $catatan = $request->input('catatan');

        if ($pemeriksaNo === 1) {
            $penyata->status_pemeriksa_1 = 'DIPERAKUKAN';
            $penyata->catatan_pemeriksa_1 = $catatan;
            $penyata->pemeriksa_1_diperaku_at = now();
            $penyata->pemeriksa_1_id = Auth::id();
        } else {
            $penyata->status_pemeriksa_2 = 'DIPERAKUKAN';
            $penyata->catatan_pemeriksa_2 = $catatan;
            $penyata->pemeriksa_2_diperaku_at = now();
            $penyata->pemeriksa_2_id = Auth::id();
        }

        // Semak sama ada kedua-dua pemeriksa telah perakukan
        $lengkapKeduaDua = ($penyata->status_pemeriksa_1 === 'DIPERAKUKAN' && $penyata->status_pemeriksa_2 === 'DIPERAKUKAN');
        if ($lengkapKeduaDua) {
            $penyata->status_keseluruhan = 'LENGKAP_AUDIT';
        }

        $penyata->save();

        // Hantar emel keputusan perakuan audit
        $this->hantarEmelKeputusanAudit($surau, $penyata, $tahun, $pemeriksaNo, 'DIPERAKUKAN', $lengkapKeduaDua, $catatan);

        $mesejBerjaya = $lengkapKeduaDua
            ? "Perakuan audit bagi tahun {$tahun} telah lengkap (2/2) dan e-mel makluman sedia untuk dibentangkan dalam Mesyuarat AGM Bil. 2 telah dihantar kepada Bendahari, Setiausaha, Pengerusi & Pemeriksa Kira-Kira."
            : "Perakuan audit bagi tahun {$tahun} telah berjaya direkodkan oleh Pemeriksa Kira-Kira {$pemeriksaNo} dan e-mel notifikasi telah dihantar.";

        return redirect()->route('pemeriksa.audit_v2.show', $tahun)
            ->with('success', $mesejBerjaya);
    }

    public function kuiri(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $pemeriksaNo = $this->perananPemeriksa($surau, $tahun);

        $catatan = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Sila nyatakan catatan sebab kuiri sebelum menghantar.',
            'catatan.max'      => 'Catatan kuiri tidak boleh melebihi 1,000 aksara.',
        ])['catatan'];

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->firstOrFail();

        if ($ralat = $this->semakKelayakanTindakanAudit($penyata, $tahun)) {
            return redirect()->route('pemeriksa.audit_v2.show', $tahun)->with('error', $ralat);
        }

        if ($pemeriksaNo === 1) {
            $penyata->status_pemeriksa_1 = 'KUIRI';
            $penyata->catatan_pemeriksa_1 = $catatan;
            $penyata->pemeriksa_1_diperaku_at = now();
            $penyata->pemeriksa_1_id = Auth::id();
        } else {
            $penyata->status_pemeriksa_2 = 'KUIRI';
            $penyata->catatan_pemeriksa_2 = $catatan;
            $penyata->pemeriksa_2_diperaku_at = now();
            $penyata->pemeriksa_2_id = Auth::id();
        }

        $penyata->status_keseluruhan = 'MENUNGGU_AUDIT';
        $penyata->save();

        // Hantar emel KUIRI: TO Bendahari, CC Pengerusi & 2 Pemeriksa
        $this->hantarEmelKeputusanAudit($surau, $penyata, $tahun, $pemeriksaNo, 'KUIRI', false, $catatan);

        return redirect()->route('pemeriksa.audit_v2.show', $tahun)
            ->with('warning', "Kuiri audit telah dihantar kepada Bendahari (cc: Pengerusi & Pemeriksa Kira-Kira) bagi tahun {$tahun}.");
    }

    /**
     * Logik Penghantaran E-mel Audit Kewangan:
     * 1. Jika KUIRI:
     *    TO: Bendahari Surau
     *    CC: Pengerusi & 2 Pemeriksa Kira-Kira
     * 
     * 2. Jika DISAHKAN dan salah seorang pemeriksa belum sahkan (lengkapKeduaDua = false):
     *    TO: Rakan Pemeriksa Kira-Kira yang belum sahkan (1 atau 2)
     *    CC: Bendahari & Pengerusi
     * 
     * 3. Jika DISAHKAN dan kedua-dua pemeriksa telah sahkan (lengkapKeduaDua = true):
     *    TO: Bendahari Surau & Setiausaha Surau (makluman sedia dibentang di AGM Bil. 2)
     *    CC: Pengerusi & 2 Pemeriksa Kira-Kira
     */
    private function hantarEmelKeputusanAudit(
        Surau $surau,
        SurauKewanganV2PenyataTahunan $penyata,
        int $tahun,
        int $pemeriksaNo,
        string $status,
        bool $lengkapKeduaDua,
        ?string $catatan = null
    ): void {
        try {
            $sesi = $surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa();
            $ajkList = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();

            // 1. Dapatkan Emel Bendahari
            $bendahariEmails = collect();
            $bendahariComms = $ajkList->filter(fn ($c) => stripos($c->jawatan, 'bendahari') !== false);
            foreach ($bendahariComms as $c) {
                if (!empty($c->email)) $bendahariEmails->push(trim($c->email));
                if ($c->user_id && ($u = User::find($c->user_id))) {
                    if (!empty($u->email)) $bendahariEmails->push(trim($u->email));
                }
            }
            if ($bendahariEmails->isEmpty()) {
                $bendahariUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'bendahari'))->get();
                foreach ($bendahariUsers as $bu) {
                    if ($bu->activeSurau()?->id === $surau->id && !empty($bu->email)) {
                        $bendahariEmails->push(trim($bu->email));
                    }
                }
            }
            if ($bendahariEmails->isEmpty() && $surau->createdBy?->email) {
                $bendahariEmails->push(trim($surau->createdBy->email));
            }
            $bendahariEmails = $bendahariEmails->unique()->filter()->values();

            // 2. Dapatkan Emel Pengerusi
            $pengerusiEmails = collect();
            $pengerusiComms = $ajkList->filter(fn ($c) => stripos($c->jawatan, 'pengerusi') !== false && stripos($c->jawatan, 'timbalan') === false && stripos($c->jawatan, 'naib') === false);
            foreach ($pengerusiComms as $c) {
                if (!empty($c->email)) $pengerusiEmails->push(trim($c->email));
                if ($c->user_id && ($u = User::find($c->user_id))) {
                    if (!empty($u->email)) $pengerusiEmails->push(trim($u->email));
                }
            }
            if ($pengerusiEmails->isEmpty()) {
                $pengerusiUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'pengerusi'))->get();
                foreach ($pengerusiUsers as $pu) {
                    if ($pu->activeSurau()?->id === $surau->id && !empty($pu->email)) {
                        $pengerusiEmails->push(trim($pu->email));
                    }
                }
            }
            $pengerusiEmails = $pengerusiEmails->unique()->filter()->values();

            // 3. Dapatkan Emel Pemeriksa Kira-Kira 1
            $p1Emails = collect();
            $p1Comm = $ajkList->first(fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '1') || stripos($c->jawatan, 'satu') !== false))
                ?? $ajkList->filter(fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(0);
            if ($p1Comm && !empty($p1Comm->email)) $p1Emails->push(trim($p1Comm->email));
            if ($p1Comm?->user_id && ($u1 = User::find($p1Comm->user_id)) && !empty($u1->email)) {
                $p1Emails->push(trim($u1->email));
            }
            $p1Emails = $p1Emails->unique()->filter()->values();

            // 4. Dapatkan Emel Pemeriksa Kira-Kira 2
            $p2Emails = collect();
            $p2Comm = $ajkList->first(fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '2') || stripos($c->jawatan, 'dua') !== false))
                ?? $ajkList->filter(fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(1);
            if ($p2Comm && !empty($p2Comm->email)) $p2Emails->push(trim($p2Comm->email));
            if ($p2Comm?->user_id && ($u2 = User::find($p2Comm->user_id)) && !empty($u2->email)) {
                $p2Emails->push(trim($u2->email));
            }
            $p2Emails = $p2Emails->unique()->filter()->values();

            // Semua pemeriksa
            $semuaPemeriksaEmails = $p1Emails->merge($p2Emails)->unique()->filter()->values();

            // 5. Dapatkan Emel Setiausaha Surau (pentadbir urusan AGM Bil. 2)
            $setiausahaEmails = collect();
            $setiausahaComms = $ajkList->filter(
                fn ($c) => stripos($c->jawatan, 'setiausaha') !== false && stripos($c->jawatan, 'penolong') === false
            );
            foreach ($setiausahaComms as $c) {
                if (!empty($c->email)) {
                    $setiausahaEmails->push(trim($c->email));
                }
                if ($c->user_id && ($u = User::find($c->user_id)) && !empty($u->email)) {
                    $setiausahaEmails->push(trim($u->email));
                }
            }
            if ($setiausahaEmails->isEmpty()) {
                $setiausahaUsers = User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['setiausaha', 'surau'])->orWhereIn('name', ['setiausaha', 'surau']))->get();
                foreach ($setiausahaUsers as $su) {
                    if ($su->activeSurau()?->id === $surau->id && !empty($su->email)) {
                        $setiausahaEmails->push(trim($su->email));
                    }
                }
            }
            if ($setiausahaEmails->isEmpty() && $surau->user?->email) {
                $setiausahaEmails->push(trim($surau->user->email));
            }
            $setiausahaEmails = $setiausahaEmails->unique()->filter()->values();

            $mailable = new KeputusanAuditPenyataTahunanV2Mail(
                surau: $surau,
                penyata: $penyata,
                tahun: $tahun,
                pemeriksaNo: $pemeriksaNo,
                status: $status,
                lengkapKeduaDua: $lengkapKeduaDua,
                catatan: $catatan,
                pemeriksaUser: Auth::user()
            );

            // Logik Penerima Mengikut Permintaan Pengguna:
            if ($status === 'KUIRI') {
                // KES 1: Jika KUIRI -> TO: Bendahari, CC: Pengerusi & 2 Pemeriksa
                $to = $bendahariEmails;
                $cc = $pengerusiEmails->merge($semuaPemeriksaEmails)->unique()->reject(fn ($e) => $to->contains($e))->values();

                if ($to->isNotEmpty()) {
                    $m = Mail::to($to->all());
                    if ($cc->isNotEmpty()) $m->cc($cc->all());
                    $m->send($mailable);
                    Log::info("Emel KUIRI AUDIT Tahun {$tahun} dihantar TO: " . $to->implode(', ') . " | CC: " . $cc->implode(', '));
                }
            } elseif (!$lengkapKeduaDua) {
                // KES 2: Jika DISAHKAN dan pemeriksa satu lagi belum sahkan -> TO: Pemeriksa Kira-Kira tersebut, CC: Bendahari & Pengerusi
                $rakanPemeriksaEmails = ($pemeriksaNo === 1) ? $p2Emails : $p1Emails;
                $to = $rakanPemeriksaEmails->isNotEmpty() ? $rakanPemeriksaEmails : $bendahariEmails;
                $cc = $bendahariEmails->merge($pengerusiEmails)->unique()->reject(fn ($e) => $to->contains($e))->values();

                if ($to->isNotEmpty()) {
                    $m = Mail::to($to->all());
                    if ($cc->isNotEmpty()) $m->cc($cc->all());
                    $m->send($mailable);
                    Log::info("Emel PERAKUAN SEBAHAGIAN AUDIT (Pemeriksa {$pemeriksaNo}) Tahun {$tahun} dihantar TO: " . $to->implode(', ') . " | CC: " . $cc->implode(', '));
                }
            } else {
                // KES 3: Jika DISAHKAN dan kedua-dua pemeriksa telah sahkan -> TO: Bendahari & Setiausaha, CC: Pengerusi & 2 Pemeriksa
                $to = $bendahariEmails->merge($setiausahaEmails)->unique()->filter()->values();
                $cc = $pengerusiEmails->merge($semuaPemeriksaEmails)->unique()->reject(fn ($e) => $to->contains($e))->values();

                if ($to->isNotEmpty()) {
                    $m = Mail::to($to->all());
                    if ($cc->isNotEmpty()) $m->cc($cc->all());
                    $m->send($mailable);
                    Log::info("Emel AUDIT LENGKAP Tahun {$tahun} dihantar TO: " . $to->implode(', ') . " | CC: " . $cc->implode(', '));
                }
            }
        } catch (\Throwable $e) {
            Log::error("Ralat ketika menghantar emel keputusan audit V2 ({$tahun}) Surau {$surau->nama_surau}: " . $e->getMessage());
        }
    }
}
