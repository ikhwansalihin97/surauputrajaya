<?php

namespace App\Http\Controllers\Pemeriksa;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Surau\KewanganBendahariController;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganPengesahan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AuditKewanganController extends Controller
{
    private function activeSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();
        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }

    private function tentukanSlotPemeriksa(Surau $surau, ?int $sesiId): string
    {
        $user = Auth::user();

        if ($sesiId) {
            $committee = SurauCommittee::where('agm_sesi_id', $sesiId)
                ->where(function ($q) use ($user) {
                    $q->where('email', $user->email);
                    if ($user->no_kad_pengenalan) {
                        $q->orWhere('ic_no', $user->no_kad_pengenalan);
                    }
                })
                ->first();

            if ($committee && $committee->jawatan === 'Pemeriksa Kira-Kira 2') {
                return 'PEMERIKSA_2';
            }
        }

        $pivot = DB::table('surau_user')
            ->where('surau_id', $surau->id)
            ->where('user_id', $user->id)
            ->first();

        if ($pivot && str_contains($pivot->jawatan ?? '', '2')) {
            return 'PEMERIKSA_2';
        }

        return 'PEMERIKSA_1';
    }

    public function index()
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();
        $mesyuaratBil2 = null;
        $pengesahanPenyataPengerusi = null;
        $pengesahanPemeriksa1 = null;
        $pengesahanPemeriksa2 = null;
        $slotSaya = $this->tentukanSlotPemeriksa($surau, $sesi?->id);

        $penyataBankList = collect();

        if ($sesi) {
            $mesyuaratBil2 = $sesi->mesyuarat()->where('bilangan', 2)->first();
            if ($mesyuaratBil2) {
                $penyataBankList = $mesyuaratBil2->penyataBank()->get();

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

        // Ringkasan Kewangan
        $totalPendapatan = (float) $surau->transaksiKewangan()->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $surau->transaksiKewangan()->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $bakiSemasa = $totalPendapatan - $totalPerbelanjaan;

        $perakuanSaya = $slotSaya === 'PEMERIKSA_1' ? $pengesahanPemeriksa1 : $pengesahanPemeriksa2;
        $korumLengkap = $pengesahanPemeriksa1?->status === 'DIPERAKUKAN' && $pengesahanPemeriksa2?->status === 'DIPERAKUKAN';

        return view('pemeriksa.dashboard', compact(
            'surau',
            'sesi',
            'mesyuaratBil2',
            'pengesahanPenyataPengerusi',
            'pengesahanPemeriksa1',
            'pengesahanPemeriksa2',
            'slotSaya',
            'penyataBankList',
            'totalPendapatan',
            'totalPerbelanjaan',
            'bakiSemasa',
            'perakuanSaya',
            'korumLengkap'
        ));
    }

    public function auditIndex()
    {
        $surau = $this->activeSurau();
        $sesi = $surau->sesiSemasa();
        $slotSaya = $this->tentukanSlotPemeriksa($surau, $sesi?->id);

        // Ambil semua sesi AGM surau dan cari mesyuarat Bil. 2 (tahun kewangan)
        $sesiList = $surau->agmSesi()->with('mesyuarat')->get();

        $senaraiMesyuaratAudit = collect();
        foreach ($sesiList as $s) {
            $bil2 = $s->mesyuarat->firstWhere('bilangan', 2);
            if ($bil2) {
                $bil2->load(['penyataBank']);
                $pengesahanPengerusi = SurauKewanganPengesahan::where('agm_mesyuarat_id', $bil2->id)
                    ->where('jenis_laporan', 'PENYATA_TAHUNAN')
                    ->where('peranan_pengesah', 'PENGERUSI')
                    ->first();
                $p1 = SurauKewanganPengesahan::where('agm_mesyuarat_id', $bil2->id)
                    ->where('jenis_laporan', 'PENYATA_TAHUNAN')
                    ->where('peranan_pengesah', 'PEMERIKSA_1')
                    ->first();
                $p2 = SurauKewanganPengesahan::where('agm_mesyuarat_id', $bil2->id)
                    ->where('jenis_laporan', 'PENYATA_TAHUNAN')
                    ->where('peranan_pengesah', 'PEMERIKSA_2')
                    ->first();

                $senaraiMesyuaratAudit->push([
                    'mesyuarat' => $bil2,
                    'sesi' => $s,
                    'is_semasa' => $sesi && $sesi->id === $s->id,
                    'pengesahan_pengerusi' => $pengesahanPengerusi,
                    'pemeriksa_1' => $p1,
                    'pemeriksa_2' => $p2,
                    'penyata_bank_count' => $bil2->penyataBank->count(),
                    'perakuan_saya' => $slotSaya === 'PEMERIKSA_1' ? $p1 : $p2,
                    'korum_lengkap' => $p1?->status === 'DIPERAKUKAN' && $p2?->status === 'DIPERAKUKAN',
                ]);
            }
        }

        return view('pemeriksa.senarai_audit', compact(
            'surau',
            'sesi',
            'slotSaya',
            'senaraiMesyuaratAudit'
        ));
    }

    public function auditShow(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);

        $slotSaya = $this->tentukanSlotPemeriksa($surau, $mesyuarat->agm_sesi_id);

        $bendahariCtrl = app(KewanganBendahariController::class);
        $data = $bendahariCtrl->sediakanDataPenyata($mesyuarat, $surau);

        // Dapatkan semua transaksi tahun mesyuarat
        $senaraiTransaksi = $surau->transaksiKewangan()
            ->whereYear('tarikh', $mesyuarat->tahun)
            ->orderBy('tarikh')
            ->get();

        $rekodAuditSaya = SurauKewanganPengesahan::where('agm_mesyuarat_id', $mesyuarat->id)
            ->where('jenis_laporan', 'PENYATA_TAHUNAN')
            ->where('peranan_pengesah', $slotSaya)
            ->first();

        return view('pemeriksa.audit_show', array_merge($data, compact(
            'slotSaya',
            'senaraiTransaksi',
            'rekodAuditSaya'
        )));
    }

    public function peraku(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);

        // Pastikan Pengerusi telah mengesahkan terlebih dahulu
        abort_unless($mesyuarat->isPenyataDisahkanPengerusi(), 403, 'Penyata belum disahkan oleh Pengerusi Surau.');

        $slotSaya = $this->tentukanSlotPemeriksa($surau, $mesyuarat->agm_sesi_id);

        SurauKewanganPengesahan::updateOrCreate(
            [
                'surau_id' => $surau->id,
                'agm_mesyuarat_id' => $mesyuarat->id,
                'jenis_laporan' => 'PENYATA_TAHUNAN',
                'peranan_pengesah' => $slotSaya,
            ],
            [
                'status' => 'DIPERAKUKAN',
                'user_id' => Auth::id(),
                'catatan' => $request->input('catatan'),
                'tarikh_tindakan' => now(),
            ]
        );

        // Jana semula salinan PDF rasmi dengan tandatangan digital juruaudit ini
        $bendahariCtrl = app(KewanganBendahariController::class);
        $data = $bendahariCtrl->sediakanDataPenyata($mesyuarat, $surau);
        $pdf = Pdf::loadView('pdf.penyata_kewangan_rasmi', $data)->setPaper('a4', 'portrait');

        $fileName = "kewangan/{$surau->id}/penyata_tahunan/Penyata_Kewangan_AGM_{$mesyuarat->id}_{$mesyuarat->tahun}.pdf";
        Storage::disk('public')->put($fileName, $pdf->output());
        $mesyuarat->update(['laporan_kewangan_path' => $fileName]);

        $labelSlot = $slotSaya === 'PEMERIKSA_1' ? 'Pemeriksa Kira-Kira 1' : 'Pemeriksa Kira-Kira 2';

        return redirect()->route('pemeriksa.dashboard')
            ->with('success', "Tahniah! Perakuan audit bagi {$labelSlot} telah berjaya direkodkan secara digital.");
    }

    public function kuiri(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->activeSurau();
        abort_unless((int) $mesyuarat->sesi->surau_id === (int) $surau->id, 403);

        $catatan = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ])['catatan'];

        $slotSaya = $this->tentukanSlotPemeriksa($surau, $mesyuarat->agm_sesi_id);

        SurauKewanganPengesahan::updateOrCreate(
            [
                'surau_id' => $surau->id,
                'agm_mesyuarat_id' => $mesyuarat->id,
                'jenis_laporan' => 'PENYATA_TAHUNAN',
                'peranan_pengesah' => $slotSaya,
            ],
            [
                'status' => 'KUIRI',
                'user_id' => Auth::id(),
                'catatan' => $catatan,
                'tarikh_tindakan' => now(),
            ]
        );

        return redirect()->route('pemeriksa.dashboard')
            ->with('warning', 'Kuiri audit telah dihantar kepada pihak pengurusan surau.');
    }
}
