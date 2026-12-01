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

        // Ringkasan Buku Tunai V2 bagi tahun dipilih
        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)
            ->where('tahun', $tahunAudit)
            ->first();
        $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? 0.0);

        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahunAudit)
            ->get();
        $totalPendapatan = (float) $transaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $bakiSemasa = $bakiAwal + ($totalPendapatan - $totalPerbelanjaan);

        // Status penutupan bulanan & fail penyata bank V2
        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahunAudit}-%")
            ->orderBy('bulan_tahun')
            ->get();
        $jumlahBulanDisahkan = $senaraiTutupBulan->where('status', 'DISAHKAN')->count();
        $penyataBankList = $senaraiTutupBulan->filter(fn ($tb) => !empty($tb->fail_penyata_bank_path))->values();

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

        return view('pemeriksa.dashboard', compact(
            'surau',
            'sesi',
            'tahunAudit',
            'senaraiPenyata',
            'penyataAktif',
            'pemeriksaNo',
            'slotSaya',
            'bakiAwal',
            'totalPendapatan',
            'totalPerbelanjaan',
            'bakiSemasa',
            'jumlahBulanDisahkan',
            'penyataBankList',
            'statusPengerusi',
            'statusPemeriksa1',
            'statusPemeriksa2',
            'statusSaya',
            'pengerusiLulus',
            'p1Lulus',
            'p2Lulus',
            'kiraanAudit',
            'korumLengkap'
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
            ->firstOrFail();

        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->where('tahun', $tahun)->first();
        $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? 0.0);
        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->whereYear('tarikh', $tahun)->get();

        $totalPendapatan = (float) $transaksiTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $transaksiTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $lebihan = $totalPendapatan - $totalPerbelanjaan;
        $bakiBuku = $bakiAwal + $lebihan;
        $bakiAkhirBuku = $bakiBuku;

        $pendapatanByKategori = $transaksiTahun->where('jenis', 'PENDAPATAN')->groupBy('kategori')->map->sum('jumlah');
        $perbelanjaanByKategori = $transaksiTahun->where('jenis', 'PERBELANJAAN')->groupBy('kategori')->map->sum('jumlah');

        // Kumpulan transaksi mengikut kategori dan disusun mengikut tarikh (Tab 2 & Tab 3)
        $transaksiPendapatanGrouped = $transaksiTahun->where('jenis', 'PENDAPATAN')
            ->sortBy('tarikh')
            ->groupBy('kategori');

        $transaksiPerbelanjaanGrouped = $transaksiTahun->where('jenis', 'PERBELANJAAN')
            ->sortBy('tarikh')
            ->groupBy('kategori');

        $senaraiTutupBulan = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->orderBy('bulan_tahun')
            ->get();

        $ajkList = $sesi ? SurauCommittee::where('agm_sesi_id', $sesi->id)->get() : collect();

        $namaBendahari = $ajkList->first(fn($c) => stripos($c->jawatan, 'bendahari') !== false)?->nama ?? 'Bendahari Surau';
        $namaPengerusi = $ajkList->first(fn($c) => stripos($c->jawatan, 'pengerusi') !== false && stripos($c->jawatan, 'timbalan') === false && stripos($c->jawatan, 'naib') === false)?->nama ?? 'Pengerusi Surau';
        $namaPemeriksa1 = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '1') || stripos($c->jawatan, 'satu') !== false))?->nama 
            ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(0)?->nama 
            ?? 'Pemeriksa Kira-Kira 1';
        $namaPemeriksa2 = $ajkList->first(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false && (str_contains($c->jawatan, '2') || stripos($c->jawatan, 'dua') !== false))?->nama 
            ?? $ajkList->filter(fn($c) => stripos($c->jawatan, 'pemeriksa') !== false || stripos($c->jawatan, 'kira-kira') !== false)->values()->get(1)?->nama 
            ?? 'Pemeriksa Kira-Kira 2';

        return view('pemeriksa.v2.semak_audit_v2', compact(
            'surau',
            'sesi',
            'tahun',
            'pemeriksaNo',
            'penyata',
            'tetapan',
            'totalPendapatan',
            'totalPerbelanjaan',
            'lebihan',
            'bakiBuku',
            'bakiAkhirBuku',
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

    public function perakukan(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $pemeriksaNo = $this->perananPemeriksa($surau, $tahun);

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->firstOrFail();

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
        $lengkapKeduaDua = false;
        if (
            ($penyata->status_pemeriksa_1 === 'DIPERAKUKAN' || $pemeriksaNo === 1) &&
            ($penyata->status_pemeriksa_2 === 'DIPERAKUKAN' || $pemeriksaNo === 2)
        ) {
            $penyata->status_keseluruhan = 'LENGKAP_AUDIT';
            $lengkapKeduaDua = true;
        }

        $penyata->save();

        // Hantar emel keputusan perakuan audit
        $this->hantarEmelKeputusanAudit($surau, $penyata, $tahun, $pemeriksaNo, 'DIPERAKUKAN', $lengkapKeduaDua, $catatan);

        return redirect()->route('pemeriksa.audit_v2.index')
            ->with('success', "Perakuan audit bagi tahun {$tahun} telah berjaya direkodkan oleh Pemeriksa Kira-Kira {$pemeriksaNo} dan e-mel notifikasi telah dihantar.");
    }

    public function kuiri(Request $request, int $tahun)
    {
        $surau = $this->activeSurau();
        $pemeriksaNo = $this->perananPemeriksa($surau, $tahun);

        $catatan = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ])['catatan'];

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->firstOrFail();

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

        return redirect()->route('pemeriksa.audit_v2.index')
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
     *    TO: Bendahari Surau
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
                // KES 3: Jika DISAHKAN dan kedua-dua pemeriksa telah sahkan -> TO: Bendahari, CC: Pengerusi & 2 Pemeriksa
                $to = $bendahariEmails;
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
