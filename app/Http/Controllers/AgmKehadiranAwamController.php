<?php

namespace App\Http\Controllers;

use App\Models\SurauAgmMesyuarat;
use Illuminate\Http\Request;

/**
 * Borang pendaftaran kehadiran awam Mesyuarat Agung Tahunan (AGM) melalui Kod QR / pautan unik.
 * Tidak memerlukan log masuk; dikawal oleh suis Buka/Tutup Pentadbir Surau.
 */
class AgmKehadiranAwamController extends Controller
{
    public function show(string $token)
    {
        $mesyuarat = SurauAgmMesyuarat::with(['sesi.surau.masjid'])
            ->where('kehadiran_token', $token)
            ->firstOrFail();

        $surau = $mesyuarat->sesi->surau;
        $terbuka = $mesyuarat->adalahPendaftaranQrTerbuka();

        return view('public.agm-kehadiran', compact('mesyuarat', 'surau', 'terbuka', 'token'));
    }

    public function store(Request $request, string $token)
    {
        $mesyuarat = SurauAgmMesyuarat::with(['sesi.surau'])
            ->where('kehadiran_token', $token)
            ->firstOrFail();

        if (!$mesyuarat->adalahPendaftaranQrTerbuka()) {
            return redirect()->route('agm.kehadiran.awam.show', ['token' => $token])
                ->with('error', 'Maaf, pendaftaran kehadiran bagi mesyuarat ini telah ditutup.');
        }

        $data = $request->validate([
            'nama'  => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ], [
            'nama.required' => 'Sila masukkan nama penuh anda.',
            'nama.min'      => 'Nama penuh terlalu pendek.',
            'email.email'   => 'Format alamat e-mel tidak sah. Biarkan kosong jika tiada e-mel.',
        ]);

        $namaBersih = preg_replace('/\s+/', ' ', trim($data['nama']));
        $emelBersih = filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null;

        // Elak pendaftaran berganda (berdasarkan e-mel jika diisi, atau padanan nama tepat)
        if ($emelBersih !== null) {
            $sudahAda = $mesyuarat->kehadiran()
                ->whereRaw('LOWER(email) = ?', [$emelBersih])
                ->exists();
            if ($sudahAda) {
                return redirect()->route('agm.kehadiran.awam.show', ['token' => $token])
                    ->with('already_registered', $namaBersih);
            }
        } else {
            $namaLower = mb_strtolower($namaBersih);
            $sudahAda = $mesyuarat->kehadiran()
                ->pluck('nama')
                ->contains(fn ($n) => mb_strtolower(trim((string) $n)) === $namaLower);
            if ($sudahAda) {
                return redirect()->route('agm.kehadiran.awam.show', ['token' => $token])
                    ->with('already_registered', $namaBersih);
            }
        }

        // Pautkan automatik dengan rekod jemputan jika e-mel sepadan
        $jemputanId = null;
        if ($emelBersih !== null) {
            $jemputanId = $mesyuarat->jemputan()
                ->whereRaw('LOWER(email) = ?', [$emelBersih])
                ->value('id');
        }

        $mesyuarat->kehadiran()->create([
            'agm_jemputan_id' => $jemputanId,
            'nama'            => $namaBersih,
            'email'           => $emelBersih,
            'created_by'      => null,
        ]);

        $surau = $mesyuarat->sesi->surau;
        activity()->useLog('surau')->performedOn($surau)
            ->log("Kehadiran awam (QR) direkodkan: {$namaBersih} bagi Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) surau '{$surau->nama_surau}'.");

        return redirect()->route('agm.kehadiran.awam.show', ['token' => $token])
            ->with('registered_name', $namaBersih)
            ->with('registered_time', now()->format('d/m/Y g:i A'));
    }
}
