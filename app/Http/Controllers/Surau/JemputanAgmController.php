<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Mail\JemputanAgmMail;
use App\Models\EmailLog;
use App\Models\Surau;
use App\Models\SurauAgmJemputan;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauCommittee;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Jemputan Mesyuarat Agung Tahunan: senarai jemputan (nama & e-mel) dan penghantaran
 * e-mel jemputan oleh sistem, sama ada seorang demi seorang atau secara pukal.
 */
class JemputanAgmController extends Controller
{
    public function index(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $mesyuarat->load(['sesi', 'jemputan']);
        $rujukanAjk = $mesyuarat->rujukanAjkMesyuarat();
        $teksWhatsapp = $mesyuarat->teksJemputanWhatsapp();
        $pautanQr = $mesyuarat->pautanKehadiranAwam();

        return view('surau.agm.jemputan', compact('surau', 'mesyuarat', 'rujukanAjk', 'teksWhatsapp', 'pautanQr'));
    }

    /**
     * Jana Surat Panggilan Mesyuarat Agung Tahunan Umum (PDF) untuk edaran kepada penduduk / ahli kariah.
     */
    public function suratUmum(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $mesyuarat->load(['sesi.surau.masjid', 'sesi.surau.user']);
        $sesi = $mesyuarat->sesi;

        $qrTerbuka = $mesyuarat->adalahPendaftaranQrTerbuka();
        $pautanQr = $mesyuarat->pautanKehadiranAwam();
        $qrDataUri = $qrTerbuka ? $mesyuarat->janaQrSvgDataUri(180) : null;

        $penandatanganNama = $surau->user?->name ?: 'Setiausaha Surau';
        $penandatanganJawatan = 'Setiausaha (b.p. Pengerusi)';

        $pdf = Pdf::loadView('pdf.surat-panggilan-agm-umum', [
            'surau'                => $surau,
            'sesi'                 => $sesi,
            'mesyuarat'            => $mesyuarat,
            'agendaList'           => $mesyuarat->agendaCadangan(),
            'tarikhNotis'          => now()->locale('ms')->translatedFormat('j F Y'),
            'qrTerbuka'            => $qrTerbuka,
            'pautanQr'             => $pautanQr,
            'qrDataUri'            => $qrDataUri,
            'penandatanganNama'    => $penandatanganNama,
            'penandatanganJawatan' => $penandatanganJawatan,
        ])->setPaper('a4', 'portrait');

        $namaFail = 'Notis-Panggilan-AGM-Bil-' . $mesyuarat->bilangan . '-' . $mesyuarat->tahun . '-' . Str::slug($surau->nama_surau) . '.pdf';

        return $pdf->stream($namaFail);
    }

    public function store(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        // Abaikan baris yang kosong sepenuhnya
        $rows = collect($request->input('jemputan', []))
            ->filter(fn ($r) => filled($r['nama'] ?? null) || filled($r['email'] ?? null))
            ->map(fn ($r) => ['nama' => trim((string) ($r['nama'] ?? '')), 'email' => strtolower(trim((string) ($r['email'] ?? '')))])
            ->values();
        $request->merge(['jemputan' => $rows->all()]);

        $attributes = [];
        foreach ($rows as $i => $r) {
            $attributes["jemputan.$i.nama"]  = 'Nama (baris ' . ($i + 1) . ')';
            $attributes["jemputan.$i.email"] = 'E-mel (baris ' . ($i + 1) . ')';
        }

        $request->validate([
            'jemputan'         => ['required', 'array', 'min:1', 'max:100'],
            'jemputan.*.nama'  => ['required', 'string', 'max:255'],
            'jemputan.*.email' => ['required', 'email', 'max:255', 'distinct'],
        ], [
            'jemputan.required' => 'Sila isi sekurang-kurangnya seorang jemputan.',
            'jemputan.max'      => 'Maksimum 100 jemputan bagi setiap simpanan.',
            'required'          => ':attribute wajib diisi.',
            'email'             => ':attribute tidak sah.',
            'distinct'          => ':attribute berulang dalam senarai.',
            'max'               => ':attribute terlalu panjang.',
        ], $attributes);

        // E-mel yang telah ada dalam senarai jemputan mesyuarat ini
        $sedia = $mesyuarat->jemputan()->whereIn('email', $rows->pluck('email'))->pluck('email')->all();
        if ($sedia) {
            $errors = [];
            foreach ($rows as $i => $r) {
                if (in_array($r['email'], $sedia, true)) {
                    $errors["jemputan.$i.email"] = "E-mel {$r['email']} telah ada dalam senarai jemputan.";
                }
            }
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($mesyuarat, $rows) {
            foreach ($rows as $r) {
                $mesyuarat->jemputan()->create($r + ['created_by' => Auth::id()]);
            }
        });

        $this->log($surau, $mesyuarat, "{$rows->count()} jemputan ditambah");

        return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
            ->with('success', "{$rows->count()} jemputan telah ditambah ke senarai. Klik Hantar untuk menghantar e-mel jemputan.");
    }

    /**
     * Masukkan senarai AJK rujukan mesyuarat (AJK Ditauliahkan JAWI atau AJK Penaja kali pertama)
     * ke dalam senarai jemputan secara automatik.
     */
    public function importAjk(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        $sesi = $mesyuarat->sesi;
        if (!$sesi) {
            return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
                ->with('error', 'Sesi mesyuarat tidak ditemui.');
        }

        $rujukanAjk = $mesyuarat->rujukanAjkMesyuarat();
        if ($rujukanAjk['jenis'] === 'BELUM_DITAULIAH') {
            return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
                ->with('error', $rujukanAjk['keterangan']);
        }

        $ajkList = $rujukanAjk['calon']
            ->filter(fn ($c) => !empty($c['email']) && filter_var($c['email'], FILTER_VALIDATE_EMAIL))
            ->values();

        if ($ajkList->isEmpty()) {
            return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
                ->with('error', "Tiada rekod {$rujukanAjk['label']} berserta e-mel sah dijumpai.");
        }

        $emelSedia = $mesyuarat->jemputan()->pluck('email')->map(fn ($e) => strtolower(trim($e)))->all();
        $ditambah = 0;

        DB::transaction(function () use ($mesyuarat, $ajkList, $emelSedia, &$ditambah) {
            foreach ($ajkList as $ajk) {
                $email = strtolower(trim($ajk['email']));
                if (in_array($email, $emelSedia, true)) {
                    continue;
                }

                $mesyuarat->jemputan()->create([
                    'nama' => trim($ajk['nama']),
                    'email' => $email,
                    'created_by' => Auth::id(),
                ]);
                $emelSedia[] = $email;
                $ditambah++;
            }
        });

        $this->log($surau, $mesyuarat, "{$ditambah} {$rujukanAjk['label']} ditambah ke senarai jemputan");

        if ($ditambah === 0) {
            return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
                ->with('warning', "Semua {$rujukanAjk['label']} telah pun berada dalam senarai jemputan.");
        }

        return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
            ->with('success', "{$ditambah} orang {$rujukanAjk['label']} telah berjaya dimasukkan ke dalam senarai jemputan.");
    }

    /**
     * Masukkan Pegawai JAWI ke dalam senarai jemputan secara automatik
     */
    public function importJawi(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        $jawiUsers = User::whereHas('roles', fn ($q) => $q->where('slug', 'jawi'))
            ->where('is_active', true)
            ->get();

        if ($jawiUsers->isEmpty()) {
            return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
                ->with('error', 'Tiada akaun Pegawai JAWI aktif dijumpai dalam sistem.');
        }

        $emelSedia = $mesyuarat->jemputan()->pluck('email')->map(fn($e) => strtolower(trim($e)))->all();
        $ditambah = 0;

        DB::transaction(function () use ($mesyuarat, $jawiUsers, $emelSedia, &$ditambah) {
            foreach ($jawiUsers as $user) {
                $email = strtolower(trim($user->email));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                if (in_array($email, $emelSedia, true)) {
                    continue;
                }

                $mesyuarat->jemputan()->create([
                    'nama' => trim($user->name) . ' (Pegawai JAWI)',
                    'email' => $email,
                    'created_by' => Auth::id(),
                ]);
                $emelSedia[] = $email;
                $ditambah++;
            }
        });

        $this->log($surau, $mesyuarat, "{$ditambah} Pegawai JAWI ditambah ke senarai jemputan");

        if ($ditambah === 0) {
            return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
                ->with('warning', 'Semua Pegawai JAWI telah pun berada dalam senarai jemputan.');
        }

        return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
            ->with('success', "{$ditambah} orang Pegawai JAWI telah berjaya dimasukkan ke dalam senarai jemputan.");
    }

    public function destroy(SurauAgmMesyuarat $mesyuarat, SurauAgmJemputan $jemputan)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat, $jemputan);
        $jemputan->delete();

        $this->log($surau, $mesyuarat, "Jemputan {$jemputan->nama} ({$jemputan->email}) dibuang");

        return redirect()->route('surau.agm.jemputan.index', $mesyuarat)
            ->with('success', "{$jemputan->nama} telah dibuang daripada senarai jemputan.");
    }

    /** Hantar e-mel jemputan kepada seorang */
    public function hantar(SurauAgmMesyuarat $mesyuarat, SurauAgmJemputan $jemputan)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat, $jemputan);

        $berjaya = $this->hantarEmel($mesyuarat, $jemputan);
        $this->log($surau, $mesyuarat, "E-mel jemputan kepada {$jemputan->email} " . ($berjaya ? 'dihantar' : 'gagal dihantar'));

        return redirect()->route('surau.agm.jemputan.index', $mesyuarat)->with(
            $berjaya ? 'success' : 'error',
            $berjaya ? "E-mel jemputan telah dihantar kepada {$jemputan->nama} ({$jemputan->email})."
                     : "E-mel jemputan kepada {$jemputan->email} gagal dihantar. Sila cuba lagi."
        );
    }

    /** Hantar e-mel jemputan secara pukal kepada jemputan yang dipilih */
    public function hantarPukal(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], [
            'ids.required' => 'Sila pilih sekurang-kurangnya seorang jemputan untuk dihantar.',
        ]);

        $senarai = $mesyuarat->jemputan()->whereIn('id', $request->input('ids'))->get();
        if ($senarai->isEmpty()) {
            return back()->withErrors(['ids' => 'Jemputan yang dipilih tidak ditemui.']);
        }

        $gagal = $senarai->reject(fn ($j) => $this->hantarEmel($mesyuarat, $j));
        $berjaya = $senarai->count() - $gagal->count();

        $this->log($surau, $mesyuarat, "E-mel jemputan pukal: {$berjaya} dihantar, {$gagal->count()} gagal");

        $redirect = redirect()->route('surau.agm.jemputan.index', $mesyuarat);
        if ($berjaya) {
            $redirect->with('success', "E-mel jemputan telah dihantar kepada {$berjaya} orang.");
        }
        if ($gagal->isNotEmpty()) {
            $redirect->with('error', 'E-mel gagal dihantar kepada: ' . $gagal->pluck('email')->implode(', ') . '. Sila cuba lagi.');
        }

        return $redirect;
    }

    private function hantarEmel(SurauAgmMesyuarat $mesyuarat, SurauAgmJemputan $jemputan): bool
    {
        $mail = new JemputanAgmMail($mesyuarat, $jemputan, Auth::user());
        $subject = $mail->envelope()->subject;

        try {
            Mail::to($jemputan->email)->send($mail);
            $status = 'SENT';
            $error  = null;
        } catch (\Throwable $e) {
            Log::error("Gagal hantar jemputan AGM kepada {$jemputan->email}: " . $e->getMessage());
            $status = 'FAILED';
            $error  = $e->getMessage();
        }

        EmailLog::create([
            'application_id' => null,
            'mail_type'      => 'JEMPUTAN_AGM',
            'to_email'       => json_encode([$jemputan->email]),
            'subject'        => $subject,
            'status'         => $status,
            'error_message'  => $error,
            'sent_at'        => $status === 'SENT' ? now() : null,
        ]);

        $jemputan->update($status === 'SENT'
            ? ['status_hantar' => 'SENT', 'dihantar_at' => now(), 'bilangan_hantar' => $jemputan->bilangan_hantar + 1]
            : ['status_hantar' => 'FAILED']);

        return $status === 'SENT';
    }

    /** Mesyuarat (dan jemputan) mesti milik surau aktif pengguna */
    private function authorizeMesyuarat(SurauAgmMesyuarat $mesyuarat, ?SurauAgmJemputan $jemputan = null): Surau
    {
        $surau = Auth::user()->activeSurau();

        abort_unless($surau && (int) $mesyuarat->sesi?->surau_id === (int) $surau->id, 403, 'Rekod mesyuarat ini bukan milik surau anda.');
        abort_if($jemputan && (int) $jemputan->agm_mesyuarat_id !== (int) $mesyuarat->id, 404);

        return $surau;
    }

    private function log(Surau $surau, SurauAgmMesyuarat $mesyuarat, string $message): void
    {
        activity()->useLog('surau')->causedBy(Auth::user())->performedOn($surau)
            ->log("{$message} bagi Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) surau '{$surau->nama_surau}'.");
    }
}
