<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Masjid;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Services\PermohonanPdfBuilder;
use App\Services\SuratPentauliahanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Pusat Laporan Bersepadu mengikut peranan pengguna aktif
 * (Admin / JAWI, Masjid, Pentadbir Surau, Bendahari, Pengerusi, Pemeriksa Kira-Kira).
 */
class LaporanController extends Controller
{
    private const PERANAN_SAH = ['admin', 'jawi', 'masjid', 'surau', 'bendahari', 'pengerusi', 'pemeriksa'];

    public function index(Request $request)
    {
        $user = Auth::user();
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));

        if ($activeRole === 'pentadbir sistem') {
            $activeRole = 'admin';
        } elseif ($activeRole === 'pentadbir jawi') {
            $activeRole = 'jawi';
        } elseif ($activeRole === 'pentadbir masjid') {
            $activeRole = 'masjid';
        }

        abort_unless(in_array($activeRole, self::PERANAN_SAH, true) && $user->hasRole($activeRole), 403, 'Akses tidak dibenarkan.');

        $bahagian = strtolower(trim((string) $request->input('bahagian', '')));

        $data = match ($activeRole) {
            'admin', 'jawi' => $this->dataAdminAtauJawi($request, $activeRole),
            'masjid'        => $this->dataMasjid($request, $user),
            'surau'         => $this->dataSurau($request, $user),
            default         => $this->dataKewanganPeranan($request, $user, $activeRole),
        };

        return view('laporan.index', array_merge([
            'activeRole' => $activeRole,
            'bahagian'   => $bahagian,
            'tajukPeranan' => match ($activeRole) {
                'admin'     => 'Pentadbir Sistem',
                'jawi'      => 'Pentadbir JAWI',
                'masjid'    => 'Pentadbir Masjid',
                'surau'     => 'Pentadbir Surau',
                'bendahari' => 'Bendahari Surau',
                'pengerusi' => 'Pengerusi Surau',
                'pemeriksa' => 'Pemeriksa Kira-Kira',
            },
        ], $data));
    }

    /**
     * Cetak PDF Borang Permohonan bagi Admin, JAWI, atau Masjid (terhad kepada kariah masjid sendiri).
     */
    public function cetakPermohonan(Application $application)
    {
        $user = Auth::user();
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));

        if (in_array($activeRole, ['admin', 'jawi', 'pentadbir sistem', 'pentadbir jawi'], true)) {
            abort_unless($user->hasRole('admin') || $user->hasRole('jawi'), 403);
        } elseif (in_array($activeRole, ['masjid', 'pentadbir masjid'], true) && $user->hasRole('masjid')) {
            $masjidIds = $user->masjids()->pluck('masjids.id');
            abort_unless($masjidIds->contains((int) $application->masjid_id), 403, 'Permohonan ini bukan dalam kariah masjid anda.');
        } else {
            abort(403, 'Anda tidak dibenarkan mencetak borang permohonan ini.');
        }

        $application->load([
            'committees',
            'documents',
            'masjid',
            'confirmations',
            'masjidConfirmation.confirmedBy',
            'jawiConfirmation.confirmedBy',
            'zonConfirmation.confirmedBy',
            'appointment',
            'user',
            'surau',
        ]);

        $jataPath = public_path('images/jata-negara.png');
        $jataBase64 = file_exists($jataPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($jataPath))
            : '';

        $tandatanganPegawai = function ($pengesahan): ?string {
            $pegawai = $pengesahan?->confirmedBy;
            $disk = Storage::disk('local');
            if (!$pengesahan?->confirmed_at || !$pegawai?->tandatangan_path || !$disk->exists($pegawai->tandatangan_path)) {
                return null;
            }
            $laluan = $disk->path($pegawai->tandatangan_path);

            return 'data:' . (mime_content_type($laluan) ?: 'image/png') . ';base64,' . base64_encode(file_get_contents($laluan));
        };

        $pdfContent = app(PermohonanPdfBuilder::class)->build(
            $application,
            $jataBase64,
            $tandatanganPegawai($application->masjidConfirmation),
            $tandatanganPegawai($application->zonConfirmation),
            $tandatanganPegawai($application->jawiConfirmation)
        );

        $fileName = 'Borang_Permohonan_' . str_replace('/', '_', $application->reference_no) . '.pdf';

        return response($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Cetak Surat Pentauliahan AJK (terkawal: hanya selepas AGM Bil. 1 DISAHKAN JAWI).
     */
    public function cetakSuratTauliah(SurauAgmMesyuarat $mesyuarat, SuratPentauliahanService $surat)
    {
        $user = Auth::user();
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));

        if (in_array($activeRole, ['admin', 'jawi', 'pentadbir sistem', 'pentadbir jawi'], true)) {
            abort_unless($user->hasRole('admin') || $user->hasRole('jawi'), 403);
        } elseif ($activeRole === 'surau' && $user->hasRole('surau')) {
            $surau = $user->activeSurau();
            abort_unless($surau && (int) $mesyuarat->sesi?->surau_id === (int) $surau->id, 403);
        } else {
            abort(403, 'Anda tidak dibenarkan mencetak Surat Pentauliahan ini.');
        }

        abort_unless($mesyuarat->bolehCetakPentauliahan(), 403, 'Surat Pentauliahan hanya boleh dicetak selepas Mesyuarat Agung Bil. 1 disahkan JAWI.');

        return $surat->pdf($mesyuarat)->stream($surat->namaFail($mesyuarat));
    }

    private function dataAdminAtauJawi(Request $request, string $activeRole): array
    {
        $status = (string) $request->input('status', '');
        $masjidId = $request->input('masjid_id');
        $tarikhDari = $request->input('tarikh_dari');
        $tarikhHingga = $request->input('tarikh_hingga');
        $tahunAgm = $request->input('tahun_agm');
        $statusAgm = (string) $request->input('status_agm', '');

        $permohonanQuery = Application::with(['masjid', 'surau'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when(!empty($masjidId), fn ($q) => $q->where('masjid_id', (int) $masjidId))
            ->when(!empty($tarikhDari), fn ($q) => $q->whereDate('submitted_at', '>=', $tarikhDari))
            ->when(!empty($tarikhHingga), fn ($q) => $q->whereDate('submitted_at', '<=', $tarikhHingga))
            ->latest('submitted_at')
            ->latest('id');

        $senaraiPermohonan = $permohonanQuery->get();

        $agmQuery = SurauAgmMesyuarat::with(['sesi.surau.masjid'])
            ->withCount('kehadiran')
            ->when(!empty($tahunAgm), fn ($q) => $q->where('tahun', (int) $tahunAgm))
            ->when($statusAgm !== '', fn ($q) => $statusAgm === 'BELUM'
                ? $q->whereNull('status_pengesahan')
                : $q->where('status_pengesahan', $statusAgm))
            ->latest('tahun')
            ->latest('id');

        $senaraiAgm = $agmQuery->get();

        $senaraiSurau = Surau::with(['masjid', 'user'])
            ->withCount('agmSesi')
            ->orderBy('nama_surau')
            ->get();

        $senaraiMasjid = Masjid::where('is_active', true)->orderBy('nama_masjid')->get();
        $senaraiTahunAgm = SurauAgmMesyuarat::distinct()->orderByDesc('tahun')->pluck('tahun');

        $statistikPermohonan = [
            'jumlah'    => $senaraiPermohonan->count(),
            'dilulus'   => $senaraiPermohonan->where('status', 'APPROVED')->count(),
            'menunggu'  => $senaraiPermohonan->whereIn('status', ['PENDING', 'DALAM_SEMAKAN'])->count(),
            'ditolak'   => $senaraiPermohonan->where('status', 'REJECTED')->count(),
        ];

        return compact(
            'status',
            'masjidId',
            'tarikhDari',
            'tarikhHingga',
            'tahunAgm',
            'statusAgm',
            'senaraiPermohonan',
            'senaraiAgm',
            'senaraiSurau',
            'senaraiMasjid',
            'senaraiTahunAgm',
            'statistikPermohonan'
        );
    }

    private function dataMasjid(Request $request, $user): array
    {
        $masjids = $user->masjids()->orderBy('nama_masjid')->get();
        $masjidIds = $masjids->pluck('id');

        $status = (string) $request->input('status', '');
        $tarikhDari = $request->input('tarikh_dari');
        $tarikhHingga = $request->input('tarikh_hingga');

        $senaraiPermohonan = Application::with(['masjid', 'surau'])
            ->whereIn('masjid_id', $masjidIds)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when(!empty($tarikhDari), fn ($q) => $q->whereDate('submitted_at', '>=', $tarikhDari))
            ->when(!empty($tarikhHingga), fn ($q) => $q->whereDate('submitted_at', '<=', $tarikhHingga))
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $senaraiSurau = Surau::with(['masjid', 'user'])
            ->whereIn('masjid_id', $masjidIds)
            ->orderBy('nama_surau')
            ->get();

        $statistikPermohonan = [
            'jumlah'    => $senaraiPermohonan->count(),
            'dilulus'   => $senaraiPermohonan->where('status', 'APPROVED')->count(),
            'menunggu'  => $senaraiPermohonan->whereIn('status', ['PENDING', 'DALAM_SEMAKAN'])->count(),
            'ditolak'   => $senaraiPermohonan->where('status', 'REJECTED')->count(),
        ];

        return compact(
            'masjids',
            'status',
            'tarikhDari',
            'tarikhHingga',
            'senaraiPermohonan',
            'senaraiSurau',
            'statistikPermohonan'
        );
    }

    private function dataSurau(Request $request, $user): array
    {
        $surau = $user->activeSurau();
        if (!$surau) {
            return ['surau' => null];
        }

        $senaraiSesi = SurauAgmSesi::where('surau_id', $surau->id)
            ->orderByDesc('tahun_mula')
            ->get();

        $sesiDipilihId = (int) $request->input('sesi_id', $senaraiSesi->first()?->id ?? 0);
        $sesiDipilih = $senaraiSesi->firstWhere('id', $sesiDipilihId) ?? $senaraiSesi->first();

        $senaraiAgm = SurauAgmMesyuarat::with(['sesi'])
            ->withCount('kehadiran')
            ->whereIn('agm_sesi_id', $senaraiSesi->pluck('id'))
            ->when($sesiDipilihId > 0 && $request->filled('sesi_id'), fn ($q) => $q->where('agm_sesi_id', $sesiDipilihId))
            ->orderByDesc('tahun')
            ->orderByDesc('bilangan')
            ->get();

        $ajkSesi = $sesiDipilih
            ? SurauCommittee::where('agm_sesi_id', $sesiDipilih->id)->orderBy('id')->get()
            : collect();

        $kewangan = $this->ringkasanKewanganSurau($surau, $request);

        return array_merge([
            'surau'        => $surau,
            'senaraiSesi'  => $senaraiSesi,
            'sesiDipilih'  => $sesiDipilih,
            'senaraiAgm'   => $senaraiAgm,
            'ajkSesi'      => $ajkSesi,
        ], $kewangan);
    }

    private function dataKewanganPeranan(Request $request, $user, string $activeRole): array
    {
        $surau = $user->activeSurau();
        if (!$surau) {
            return ['surau' => null];
        }

        return array_merge(
            ['surau' => $surau],
            $this->ringkasanKewanganSurau($surau, $request)
        );
    }

    private function ringkasanKewanganSurau(Surau $surau, Request $request): array
    {
        $tahunDariTetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->pluck('tahun');
        $tahunDariPenyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->pluck('tahun');
        $tahunDariTx = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereNotNull('tarikh')
            ->selectRaw('YEAR(tarikh) as thn')
            ->pluck('thn');

        $senaraiTahun = collect([(int) date('Y')])
            ->merge($tahunDariTetapan)
            ->merge($tahunDariPenyata)
            ->merge($tahunDariTx)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $tahun = (int) $request->input('tahun', $senaraiTahun->first() ?? date('Y'));
        $statusBulanTapis = (string) $request->input('status_bulan', '');

        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->where('tahun', $tahun)->first();
        $bulanMula = $tetapan ? $tetapan->bulanMulaEfektif() : 1;
        $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? 0.0);

        $txTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->whereYear('tarikh', $tahun)->get();
        $totalPendapatan = (float) $txTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $txTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $pecahanAkhir = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, sprintf('%04d-12', $tahun));

        $penyataTahunan = SurauKewanganV2PenyataTahunan::with(['pengerusi', 'pemeriksa1', 'pemeriksa2'])
            ->where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        $tutupBulanByKod = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->get()
            ->keyBy('bulan_tahun');

        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
            5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember',
        ];

        $senaraiBulan = collect();
        for ($m = $bulanMula; $m <= 12; $m++) {
            $kod = sprintf('%04d-%02d', $tahun, $m);
            $tutup = $tutupBulanByKod->get($kod);
            $statusBulan = $tutup?->status ?? 'DRAF';

            if ($statusBulanTapis !== '' && $statusBulan !== $statusBulanTapis) {
                continue;
            }

            $senaraiBulan->push([
                'kod'             => $kod,
                'nama'            => $namaBulanList[$m] . ' ' . $tahun,
                'status'          => $statusBulan,
                'pendapatan'      => (float) ($tutup?->jumlah_pendapatan ?? $txTahun->where('bulan_tahun', $kod)->where('jenis', 'PENDAPATAN')->sum('jumlah')),
                'perbelanjaan'    => (float) ($tutup?->jumlah_perbelanjaan ?? $txTahun->where('bulan_tahun', $kod)->where('jenis', 'PERBELANJAAN')->sum('jumlah')),
                'baki_tunai'      => $tutup?->baki_akhir_tunai,
                'baki_bank'       => $tutup?->baki_akhir_bank,
                'penyata_bank'    => $tutup?->fail_penyata_bank_path,
                'tutup'           => $tutup,
            ]);
        }

        return [
            'tahun'                => $tahun,
            'senaraiTahun'         => $senaraiTahun,
            'statusBulanTapis'     => $statusBulanTapis,
            'bakiAwal'             => $bakiAwal,
            'totalPendapatan'      => $totalPendapatan,
            'totalPerbelanjaan'    => $totalPerbelanjaan,
            'bakiAkhirTunai'       => $pecahanAkhir['akhir_tunai'],
            'bakiAkhirBank'        => $pecahanAkhir['akhir_bank'],
            'bakiAkhirJumlah'      => $pecahanAkhir['akhir_jumlah'],
            'penyataTahunan'       => $penyataTahunan,
            'senaraiBulan'         => $senaraiBulan,
        ];
    }
}
