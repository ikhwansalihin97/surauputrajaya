<?php

namespace App\Http\Controllers\Pengerusi;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\User;
use App\Mail\KeputusanAliranBulananV2Mail;
use App\Mail\KeputusanPenyataTahunanV2Mail;
use App\Mail\NotifikasiAuditTahunanV2Mail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PengesahanPengerusiV2Controller extends Controller
{
    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();
        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }

    public function showAliran(string $bulan)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();

        $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->firstOrFail();

        $transaksiList = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->orderBy('tarikh')
            ->orderBy('id')
            ->get();

        // Selaraskan baki terkini selagi bulan belum disahkan oleh Pengerusi
        if ($tutup->status !== 'DISAHKAN') {
            $pecahan = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, $bulan);

            $tutup->update([
                'baki_bawa_kehadapan' => $pecahan['bf_jumlah'],
                'jumlah_pendapatan' => $pecahan['bulan_pendapatan'],
                'jumlah_perbelanjaan' => $pecahan['bulan_perbelanjaan'],
                'baki_akhir_buku' => $pecahan['akhir_jumlah'],
                'baki_akhir_tunai' => $pecahan['akhir_tunai'],
                'baki_akhir_bank' => $pecahan['akhir_bank'],
                'perbezaan_rekod_bank' => $tutup->baki_penyata_bank !== null
                    ? round($pecahan['akhir_bank'] - (float) $tutup->baki_penyata_bank, 2)
                    : 0.00,
            ]);
        }

        $namaBulanTahun = Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y');
        $sekatanTurutan = SurauKewanganV2TutupBulan::semakSekatanTurutan($surau, $bulan);
        $adakahAkaunBankAktif = $surau->adakahAkaunBankAktifPadaBulan($bulan);

        return view('pengerusi.v2.semak_aliran_v2', compact(
            'surau',
            'sesi',
            'bulan',
            'namaBulanTahun',
            'tutup',
            'transaksiList',
            'sekatanTurutan',
            'adakahAkaunBankAktif'
        ));
    }

    public function sahkanAliran(Request $request, string $bulan)
    {
        $surau = $this->activeSurau();
        $catatan = $request->input('catatan');

        if ($sekatan = SurauKewanganV2TutupBulan::semakSekatanTurutan($surau, $bulan)) {
            return back()->with('error', SurauKewanganV2TutupBulan::mesejSekatanTurutan($sekatan, $bulan, 'sahkan'));
        }

        $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->firstOrFail();

        // Kunci angka terkini daripada transaksi sebenar sebelum disahkan
        $pecahan = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, $bulan);

        $tutup->update([
            'baki_bawa_kehadapan' => $pecahan['bf_jumlah'],
            'jumlah_pendapatan' => $pecahan['bulan_pendapatan'],
            'jumlah_perbelanjaan' => $pecahan['bulan_perbelanjaan'],
            'baki_akhir_buku' => $pecahan['akhir_jumlah'],
            'baki_akhir_tunai' => $pecahan['akhir_tunai'],
            'baki_akhir_bank' => $pecahan['akhir_bank'],
            'perbezaan_rekod_bank' => $tutup->baki_penyata_bank !== null
                ? round($pecahan['akhir_bank'] - (float) $tutup->baki_penyata_bank, 2)
                : 0.00,
            'status' => 'DISAHKAN',
            'pengerusi_id' => Auth::id(),
            'catatan_pengerusi' => $catatan,
            'tarikh_disahkan' => now(),
        ]);

        // Hantar emel keputusan DISAHKAN kepada Bendahari
        $this->hantarEmelKeputusanBendahari($surau, $tutup, $bulan, 'DISAHKAN', $catatan);

        $namaBulanTeks = Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y');

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('success', "Laporan Aliran Tunai V2 bagi bulan {$namaBulanTeks} telah berjaya disahkan dan e-mel notifikasi telah dihantar ke Bendahari.");
    }

    public function kuiriAliran(Request $request, string $bulan)
    {
        $surau = $this->activeSurau();
        $catatan = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Sila nyatakan catatan sebab kuiri sebelum menghantar.',
            'catatan.max'      => 'Catatan kuiri tidak boleh melebihi 1,000 aksara.',
        ])['catatan'];

        $tutup = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', $bulan)
            ->firstOrFail();

        $tutup->update([
            'status' => 'KUIRI',
            'pengerusi_id' => Auth::id(),
            'catatan_pengerusi' => $catatan,
            'tarikh_disahkan' => now(),
        ]);

        // Cara 2: Buka semula bulan-bulan berikutnya yang berstatus MENUNGGU kepada DRAF
        // supaya Bendahari menyemak semula baki bawa ke hadapan dan varians bank.
        $bilDibukaSemula = SurauKewanganV2TutupBulan::bukaSemulaBulanBerikutnyaPadaKuiri($surau, $bulan);

        // Hantar emel keputusan KUIRI kepada Bendahari
        $this->hantarEmelKeputusanBendahari($surau, $tutup, $bulan, 'KUIRI', $catatan);

        $namaBulanTeks = Carbon::createFromFormat('Y-m', $bulan)->locale('ms')->translatedFormat('F Y');
        $mesej = "Kuiri telah dikembalikan kepada Bendahari bagi bulan {$namaBulanTeks} berserta notifikasi e-mel.";
        if ($bilDibukaSemula > 0) {
            $mesej .= " ({$bilDibukaSemula} laporan bulan berikutnya yang masih Menunggu turut dibuka semula ke Draf untuk semakan semula baki.)";
        }

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('warning', $mesej);
    }

    /**
     * Hantar e-mel notifikasi keputusan kepada Bendahari Surau
     */
    private function hantarEmelKeputusanBendahari(Surau $surau, SurauKewanganV2TutupBulan $tutup, string $bulan, string $status, ?string $catatan = null): void
    {
        try {
            $emails = collect();

            // 1. Semak AJK berjawatan Bendahari dalam SurauCommittee
            $bendahariComms = SurauCommittee::where('surau_id', $surau->id)
                ->where('jawatan', 'like', '%bendahari%')
                ->get();

            foreach ($bendahariComms as $c) {
                if (!empty($c->email)) {
                    $emails->push(trim($c->email));
                }
                if ($c->user_id && ($u = User::find($c->user_id))) {
                    if (!empty($u->email)) {
                        $emails->push(trim($u->email));
                    }
                }
            }

            // 2. Semak pengguna yang mempunyai peranan bendahari
            if ($emails->isEmpty()) {
                $bendahariUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'bendahari'))->get();
                foreach ($bendahariUsers as $bu) {
                    if ($bu->activeSurau()?->id === $surau->id && !empty($bu->email)) {
                        $emails->push(trim($bu->email));
                    }
                }
            }

            // 3. Fallback: pentadbir / pemohon surau
            if ($emails->isEmpty() && $surau->createdBy?->email) {
                $emails->push(trim($surau->createdBy->email));
            }

            $senaraiEmelUnik = $emails->unique()->filter()->values();

            if ($senaraiEmelUnik->isEmpty()) {
                Log::warning("Tiada e-mel Bendahari dijumpai untuk Surau {$surau->nama_surau} (ID: {$surau->id}) bagi keputusan bulan {$bulan}.");
                return;
            }

            $mailable = new KeputusanAliranBulananV2Mail(
                surau: $surau,
                tutup: $tutup,
                bulan: $bulan,
                status: $status,
                catatan: $catatan,
                pengerusi: Auth::user()
            );

            Mail::to($senaraiEmelUnik->all())->send($mailable);
            Log::info("Emel keputusan aliran bulanan V2 ({$status}) bagi bulan {$bulan} telah dihantar ke Bendahari: " . $senaraiEmelUnik->implode(', '));
        } catch (\Throwable $e) {
            Log::error("Ralat ketika menghantar emel keputusan aliran bulanan V2 ({$bulan}) ke Bendahari: " . $e->getMessage());
        }
    }

    public function showPenyata(int $tahun)
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiBagiTahun($tahun) ?? $surau->sesiSemasa();
        $tetapan = SurauKewanganV2Tetapan::untukSurauDanTahun($surau, $tahun);
        $bulanMula = $tetapan->bulanMulaEfektif();
        $jumlahBulanAktif = 13 - $bulanMula;
        $bakiAwal = (float) ($tetapan->jumlah_baki_awal ?? 0.0);
        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->whereYear('tarikh', $tahun)->get();

        $transaksiPendapatan = $transaksiTahun->where('jenis', 'PENDAPATAN');
        $transaksiPerbelanjaan = $transaksiTahun->where('jenis', 'PERBELANJAAN');

        $totalPendapatan = (float) $transaksiPendapatan->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiPerbelanjaan->sum('jumlah');
        $lebihan = $totalPendapatan - $totalPerbelanjaan;
        $bakiBuku = $bakiAwal + $lebihan;

        // Jika belum ada rekod penyata, cipta rekod draf awal supaya Pengerusi sentiasa boleh semak
        $penyata = SurauKewanganV2PenyataTahunan::firstOrCreate(
            ['surau_id' => $surau->id, 'tahun' => $tahun],
            [
                'baki_awal_1jan' => $bakiAwal,
                'total_pendapatan' => $totalPendapatan,
                'total_perbelanjaan' => $totalPerbelanjaan,
                'lebihan_kurangan' => $lebihan,
                'baki_akhir_31dis' => $bakiBuku,
                'status_keseluruhan' => 'DRAF',
            ]
        );

        // Kemaskini nombor terkini jika masih dalam draf atau belum disahkan
        if ($penyata->status_pengerusi !== 'DISAHKAN') {
            $penyata->update([
                'baki_awal_1jan' => $bakiAwal,
                'total_pendapatan' => $totalPendapatan,
                'total_perbelanjaan' => $totalPerbelanjaan,
                'lebihan_kurangan' => $lebihan,
                'baki_akhir_31dis' => $bakiBuku,
            ]);
        }

        $pendapatanByKategori = $transaksiPendapatan->groupBy('kategori')->map->sum('jumlah');
        $perbelanjaanByKategori = $transaksiPerbelanjaan->groupBy('kategori')->map->sum('jumlah');

        // Kumpulan transaksi mengikut kategori dan disusun mengikut tarikh (Tab 2 & Tab 3)
        $transaksiPendapatanGrouped = $transaksiPendapatan
            ->sortBy('tarikh')
            ->groupBy('kategori');

        $transaksiPerbelanjaanGrouped = $transaksiPerbelanjaan
            ->sortBy('tarikh')
            ->groupBy('kategori');

        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->orderBy('bulan_tahun')
            ->get();

        // Pecahan baki akhir tahun (Tunai vs Bank) & semakan keseimbangan/varians bulanan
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

        $statistikSemakan = [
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

        $ajkList = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();

        $namaBendahari = $ajkList->first(fn($c) => stripos($c->jawatan, 'bendahari') !== false)?->nama ?? 'Bendahari Surau';
        $namaPengerusi = $ajkList->first(fn($c) => stripos($c->jawatan, 'pengerusi') !== false && stripos($c->jawatan, 'timbalan') === false && stripos($c->jawatan, 'naib') === false)?->nama ?? (Auth::user()->name ?? 'Pengerusi Surau');
        $namaPemeriksa1 = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '1') || stripos($c->jawatan, 'satu') !== false))?->nama 
            ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(0)?->nama 
            ?? 'Pemeriksa Kira-Kira 1';
        $namaPemeriksa2 = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '2') || stripos($c->jawatan, 'dua') !== false))?->nama 
            ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(1)?->nama 
            ?? 'Pemeriksa Kira-Kira 2';

        $bakiAkhirBuku = $bakiBuku;

        return view('pengerusi.v2.semak_penyata_v2', compact(
            'surau',
            'sesi',
            'tahun',
            'penyata',
            'tetapan',
            'bulanMula',
            'jumlahBulanAktif',
            'statistikSemakan',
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

    public function sahkanPenyata(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $catatan = $request->input('catatan');
        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->where('tahun', $tahun)->firstOrFail();

        $penyata->update([
            'status_pengerusi' => 'DISAHKAN',
            'pengerusi_id' => Auth::id(),
            'catatan_pengerusi' => $catatan,
            'pengerusi_disahkan_at' => now(),
            'status_keseluruhan' => 'MENUNGGU_AUDIT',
        ]);

        // Hantar notifikasi emel: TO: Pemeriksa Kira-Kira 1 & 2, CC: Bendahari
        $this->hantarEmelKeputusanPenyataTahunan($surau, $penyata, $tahun, 'DISAHKAN', $catatan);

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('success', "Penyata Kewangan Tahunan {$tahun} telah berjaya disahkan oleh Pengerusi dan e-mel notifikasi telah dimajukan kepada Pemeriksa Kira-Kira (cc: Bendahari).");
    }

    public function kuiriPenyata(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $catatan = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Sila nyatakan catatan sebab kuiri sebelum menghantar.',
            'catatan.max'      => 'Catatan kuiri tidak boleh melebihi 1,000 aksara.',
        ])['catatan'];

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->where('tahun', $tahun)->firstOrFail();

        $penyata->update([
            'status_pengerusi' => 'KUIRI',
            'pengerusi_id' => Auth::id(),
            'catatan_pengerusi' => $catatan,
            'pengerusi_disahkan_at' => now(),
            'status_keseluruhan' => 'DRAF',
        ]);

        // Hantar notifikasi emel: TO: Bendahari Surau
        $this->hantarEmelKeputusanPenyataTahunan($surau, $penyata, $tahun, 'KUIRI', $catatan);

        return redirect()->route('pengerusi.pengesahan.index')
            ->with('warning', "Kuiri Penyata Kewangan Tahunan {$tahun} telah dikembalikan kepada Bendahari berserta notifikasi e-mel.");
    }

    /**
     * Hantar e-mel keputusan Penyata Tahunan Pengerusi:
     * - Jika KUIRI: TO: Bendahari Surau
     * - Jika DISAHKAN: TO: Pemeriksa Kira-Kira 1 & 2, CC: Bendahari Surau
     */
    private function hantarEmelKeputusanPenyataTahunan(Surau $surau, SurauKewanganV2PenyataTahunan $penyata, int $tahun, string $status, ?string $catatan = null): void
    {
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

            // 2. Dapatkan Emel Pemeriksa Kira-Kira 1 & 2
            $pemeriksaEmails = collect();
            $pemeriksaComms = $ajkList->filter(fn ($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false);
            foreach ($pemeriksaComms as $c) {
                if (!empty($c->email)) $pemeriksaEmails->push(trim($c->email));
                if ($c->user_id && ($u = User::find($c->user_id))) {
                    if (!empty($u->email)) $pemeriksaEmails->push(trim($u->email));
                }
            }
            if ($pemeriksaEmails->isEmpty()) {
                $pemeriksaUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'pemeriksa'))->get();
                foreach ($pemeriksaUsers as $pu) {
                    if ($pu->activeSurau()?->id === $surau->id && !empty($pu->email)) {
                        $pemeriksaEmails->push(trim($pu->email));
                    }
                }
            }
            $pemeriksaEmails = $pemeriksaEmails->unique()->filter()->values();

            $mailable = new KeputusanPenyataTahunanV2Mail(
                surau: $surau,
                penyata: $penyata,
                tahun: $tahun,
                status: $status,
                catatan: $catatan,
                pengerusi: Auth::user()
            );

            if ($status === 'KUIRI') {
                // JIKA KUIRI: TO Bendahari Sahaja
                if ($bendahariEmails->isNotEmpty()) {
                    Mail::to($bendahariEmails->all())->send($mailable);
                    Log::info("Emel KUIRI Penyata Tahunan {$tahun} telah dihantar kepada Bendahari: " . $bendahariEmails->implode(', '));
                } else {
                    Log::warning("Tiada emel Bendahari dijumpai untuk menghantar kuiri Penyata Tahunan {$tahun} Surau {$surau->nama_surau}.");
                }
            } else {
                // JIKA DISAHKAN: TO Pemeriksa Kira-Kira, CC Bendahari
                $toRecipients = $pemeriksaEmails->isNotEmpty() ? $pemeriksaEmails : $bendahariEmails;
                $ccRecipients = ($pemeriksaEmails->isNotEmpty() && $bendahariEmails->isNotEmpty()) ? $bendahariEmails : collect();

                if ($toRecipients->isNotEmpty()) {
                    $mail = Mail::to($toRecipients->all());
                    if ($ccRecipients->isNotEmpty()) {
                        $mail->cc($ccRecipients->all());
                    }
                    $mail->send($mailable);
                    Log::info("Emel DISAHKAN Penyata Tahunan {$tahun} dihantar ke TO: " . $toRecipients->implode(', ') . " | CC: " . $ccRecipients->implode(', '));
                } else {
                    Log::warning("Tiada penerima emel dijumpai bagi pengesahan Penyata Tahunan {$tahun} Surau {$surau->nama_surau}.");
                }
            }
        } catch (\Throwable $e) {
            Log::error("Ralat ketika menghantar emel keputusan Penyata Tahunan V2 ({$tahun}) Surau {$surau->nama_surau}: " . $e->getMessage());
        }
    }
}
