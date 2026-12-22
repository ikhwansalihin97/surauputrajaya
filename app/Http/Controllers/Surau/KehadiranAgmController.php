<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use App\Models\SurauAgmKehadiran;
use App\Models\SurauAgmMesyuarat;
use App\Services\AgmKehadiranImportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Rekod kehadiran Mesyuarat Agung Tahunan.
 * Kehadiran boleh ditambah secara manual (nama & e-mel) atau terus daripada senarai jemputan.
 */
class KehadiranAgmController extends Controller
{
    public function index(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $mesyuarat->load(['sesi', 'jemputan', 'kehadiran']);

        // Jemputan yang belum direkodkan hadir (dipadankan melalui pautan jemputan atau e-mel)
        $hadirJemputanIds = $mesyuarat->kehadiran->pluck('agm_jemputan_id')->filter()->all();
        $hadirEmel = $mesyuarat->kehadiran->pluck('email')->filter()->map(fn ($e) => strtolower($e))->all();
        $jemputanBelumHadir = $mesyuarat->jemputan
            ->reject(fn ($j) => in_array($j->id, $hadirJemputanIds) || in_array(strtolower($j->email), $hadirEmel, true))
            ->values();

        $rujukanAjk = $mesyuarat->rujukanAjkMesyuarat();
        $ajkPenajaSemua = $rujukanAjk['calon'];
        $ajkPenajaBelumHadir = $this->tapisCalonBelumHadir($ajkPenajaSemua, $mesyuarat);

        $qrTerbuka = $mesyuarat->adalahPendaftaranQrTerbuka();
        $pautanQr = $mesyuarat->pautanKehadiranAwam();
        $qrDataUri = $mesyuarat->janaQrSvgDataUri(180);

        return view('surau.agm.kehadiran', compact(
            'surau',
            'mesyuarat',
            'jemputanBelumHadir',
            'rujukanAjk',
            'ajkPenajaSemua',
            'ajkPenajaBelumHadir',
            'qrTerbuka',
            'pautanQr',
            'qrDataUri'
        ));
    }

    /** Buka atau tutup pendaftaran kehadiran melalui Kod QR / pautan awam */
    public function toggleQr(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        if ($mesyuarat->dikunciPengesahan()) {
            return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
                ->with('error', 'Pendaftaran kehadiran QR tidak boleh dibuka kerana mesyuarat ini telah dikunci untuk pengesahan JAWI.');
        }

        $mesyuarat->pastikanTokenKehadiran();
        $statusBaharu = !(bool) ($mesyuarat->kehadiran_qr_aktif ?? true);
        $mesyuarat->update(['kehadiran_qr_aktif' => $statusBaharu]);

        $this->log($surau, $mesyuarat, $statusBaharu ? 'Pendaftaran kehadiran QR dibuka' : 'Pendaftaran kehadiran QR ditutup');

        return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
            ->with('success', $statusBaharu
                ? 'Pendaftaran kehadiran melalui Kod QR / pautan awam kini DIBUKA.'
                : 'Pendaftaran kehadiran melalui Kod QR / pautan awam telah DITUTUP.');
    }

    /** Jana Poster Kod QR Kehadiran (PDF A4) sedia cetak untuk pintu surau / papan kenyataan */
    public function posterQr(SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $mesyuarat->load('sesi.surau');

        $pautanQr = $mesyuarat->pautanKehadiranAwam();
        $qrDataUri = $mesyuarat->janaQrSvgDataUri(300);

        $pdf = Pdf::loadView('pdf.poster-qr-kehadiran-agm', [
            'surau'     => $surau,
            'mesyuarat' => $mesyuarat,
            'pautanQr'  => $pautanQr,
            'qrDataUri' => $qrDataUri,
        ])->setPaper('a4', 'portrait');

        $namaFail = 'Poster-QR-Kehadiran-AGM-Bil-' . $mesyuarat->bilangan . '-' . $mesyuarat->tahun . '-' . Str::slug($surau->nama_surau) . '.pdf';

        return $pdf->stream($namaFail);
    }

    /** Import maklumat kehadiran secara pukal daripada fail Excel (.xlsx) atau CSV (termasuk eksport Google Form) */
    public function importFail(Request $request, SurauAgmMesyuarat $mesyuarat, AgmKehadiranImportService $importer)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        $request->validate([
            'fail_kehadiran' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:2048'],
        ], [
            'fail_kehadiran.required' => 'Sila pilih fail Excel (.xlsx) atau CSV (.csv) untuk dimuat naik.',
            'fail_kehadiran.mimes'    => 'Format fail mestilah Excel (.xlsx) atau CSV (.csv) sahaja.',
            'fail_kehadiran.max'      => 'Saiz fail tidak boleh melebihi 2MB.',
        ]);

        $fail = $request->file('fail_kehadiran');
        $ext = strtolower((string) $fail->getClientOriginalExtension());

        try {
            $hasil = $importer->bacaFail($fail->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
                ->with('error', $e->getMessage());
        }

        if (empty($hasil['rekod'])) {
            return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
                ->with('error', 'Tiada baris nama hadirin yang sah ditemui dalam fail yang dimuat naik.');
        }

        $mesyuarat->load(['kehadiran', 'jemputan']);
        $emelSedia = $mesyuarat->kehadiran->pluck('email')
            ->filter()
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->all();
        $namaSedia = $mesyuarat->kehadiran->pluck('nama')
            ->filter()
            ->map(fn ($n) => mb_strtolower(trim((string) $n)))
            ->all();
        $jemputanByEmel = $mesyuarat->jemputan->keyBy(fn ($j) => strtolower(trim((string) $j->email)));

        $ditambah = 0;
        $dilangkauDuplikasi = 0;

        DB::transaction(function () use ($mesyuarat, $hasil, &$emelSedia, &$namaSedia, $jemputanByEmel, &$ditambah, &$dilangkauDuplikasi) {
            foreach ($hasil['rekod'] as $row) {
                $nama = $row['nama'];
                $namaLower = mb_strtolower($nama);
                $emel = $row['email'];

                if ($emel !== null && in_array($emel, $emelSedia, true)) {
                    $dilangkauDuplikasi++;
                    continue;
                }
                if ($emel === null && in_array($namaLower, $namaSedia, true)) {
                    $dilangkauDuplikasi++;
                    continue;
                }

                $mesyuarat->kehadiran()->create([
                    'agm_jemputan_id' => $emel ? ($jemputanByEmel->get($emel)?->id) : null,
                    'nama'            => $nama,
                    'email'           => $emel,
                    'created_by'      => Auth::id(),
                ]);

                if ($emel !== null) {
                    $emelSedia[] = $emel;
                }
                $namaSedia[] = $namaLower;
                $ditambah++;
            }
        });

        $this->log($surau, $mesyuarat, "{$ditambah} kehadiran diimport daripada fail " . strtoupper($ext));

        $nota = [];
        if ($dilangkauDuplikasi > 0) {
            $nota[] = "{$dilangkauDuplikasi} bertindih/sedia ada dilangkau";
        }
        if ($hasil['dilangkau_kosong'] > 0) {
            $nota[] = "{$hasil['dilangkau_kosong']} baris tanpa nama dilangkau";
        }
        if ($hasil['emel_tidak_sah'] > 0) {
            $nota[] = "{$hasil['emel_tidak_sah']} format e-mel tidak sah dikosongkan";
        }
        $tambahan = !empty($nota) ? ' (' . implode('; ', $nota) . ').' : '.';

        return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)->with(
            $ditambah > 0 ? 'success' : 'error',
            $ditambah > 0
                ? "{$ditambah} rekod kehadiran berjaya diimport{$tambahan}"
                : "Tiada rekod baharu ditambah{$tambahan}"
        );
    }

    /** Muat turun templat Excel (.xlsx) atau CSV bagi import kehadiran AGM */
    public function muatTurunTemplat(SurauAgmMesyuarat $mesyuarat, string $format, AgmKehadiranImportService $importer)
    {
        $this->authorizeMesyuarat($mesyuarat);
        $prefix = "Templat-Kehadiran-AGM-Bil-{$mesyuarat->bilangan}-{$mesyuarat->tahun}";

        if ($format === 'csv') {
            return response($importer->janaTemplatCsv(), 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$prefix}.csv\"",
            ]);
        }

        return response($importer->janaTemplatXlsx($mesyuarat), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$prefix}.xlsx\"",
        ]);
    }

    /** Tambah kehadiran secara manual */
    public function store(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        $rows = collect($request->input('kehadiran', []))
            ->filter(fn ($r) => filled($r['nama'] ?? null) || filled($r['email'] ?? null))
            ->map(fn ($r) => [
                'nama'  => trim((string) ($r['nama'] ?? '')),
                'email' => filled($r['email'] ?? null) ? strtolower(trim((string) $r['email'])) : null,
            ])
            ->values();
        $request->merge(['kehadiran' => $rows->all()]);

        $attributes = [];
        foreach ($rows as $i => $r) {
            $attributes["kehadiran.$i.nama"]  = 'Nama (baris ' . ($i + 1) . ')';
            $attributes["kehadiran.$i.email"] = 'E-mel (baris ' . ($i + 1) . ')';
        }

        $request->validate([
            'kehadiran'         => ['required', 'array', 'min:1', 'max:200'],
            'kehadiran.*.nama'  => ['required', 'string', 'max:255'],
            'kehadiran.*.email' => ['nullable', 'email', 'max:255', 'distinct'],
        ], [
            'kehadiran.required' => 'Sila isi sekurang-kurangnya seorang yang hadir.',
            'kehadiran.max'      => 'Maksimum 200 orang bagi setiap simpanan.',
            'required'           => ':attribute wajib diisi.',
            'email'              => ':attribute tidak sah.',
            'distinct'           => ':attribute berulang dalam senarai.',
            'max'                => ':attribute terlalu panjang.',
        ], $attributes);

        $emel = $rows->pluck('email')->filter();
        $sedia = $emel->isEmpty() ? [] : $mesyuarat->kehadiran()->whereIn('email', $emel)->pluck('email')->all();
        if ($sedia) {
            $errors = [];
            foreach ($rows as $i => $r) {
                if ($r['email'] && in_array($r['email'], $sedia, true)) {
                    $errors["kehadiran.$i.email"] = "{$r['email']} telah direkodkan hadir.";
                }
            }
            throw ValidationException::withMessages($errors);
        }

        // Pautkan kepada jemputan jika e-mel sepadan
        $jemputan = $mesyuarat->jemputan()->whereIn('email', $emel)->pluck('id', 'email');

        DB::transaction(function () use ($mesyuarat, $rows, $jemputan) {
            foreach ($rows as $r) {
                $mesyuarat->kehadiran()->create($r + [
                    'agm_jemputan_id' => $r['email'] ? ($jemputan[$r['email']] ?? null) : null,
                    'created_by'      => Auth::id(),
                ]);
            }
        });

        $this->log($surau, $mesyuarat, "{$rows->count()} kehadiran direkodkan");

        return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
            ->with('success', "{$rows->count()} orang telah direkodkan hadir.");
    }

    /** Tambah kehadiran terus daripada senarai jemputan */
    public function storeDariJemputan(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);

        $request->validate(['jemputan_ids' => ['required', 'array', 'min:1'], 'jemputan_ids.*' => ['integer']], [
            'jemputan_ids.required' => 'Sila pilih sekurang-kurangnya seorang jemputan.',
        ]);

        $sediaJemputan = $mesyuarat->kehadiran()->whereNotNull('agm_jemputan_id')->pluck('agm_jemputan_id')->all();
        $sediaEmel = $mesyuarat->kehadiran()->whereNotNull('email')->pluck('email')->map(fn ($e) => strtolower($e))->all();

        $senarai = $mesyuarat->jemputan()->whereIn('id', $request->input('jemputan_ids'))->get()
            ->reject(fn ($j) => in_array($j->id, $sediaJemputan) || in_array(strtolower($j->email), $sediaEmel, true));

        DB::transaction(function () use ($mesyuarat, $senarai) {
            foreach ($senarai as $j) {
                $mesyuarat->kehadiran()->create([
                    'agm_jemputan_id' => $j->id,
                    'nama'            => $j->nama,
                    'email'           => strtolower($j->email),
                    'created_by'      => Auth::id(),
                ]);
            }
        });

        $this->log($surau, $mesyuarat, "{$senarai->count()} kehadiran direkodkan daripada senarai jemputan");

        return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)->with(
            $senarai->isEmpty() ? 'error' : 'success',
            $senarai->isEmpty() ? 'Jemputan yang dipilih telah direkodkan hadir.' : "{$senarai->count()} jemputan telah direkodkan hadir."
        );
    }

    /** Tambah kehadiran daripada senarai AJK rujukan mesyuarat (AJK Ditauliahkan atau AJK Penaja) */
    public function storeDariAjk(Request $request, SurauAgmMesyuarat $mesyuarat)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        $rujukanAjk = $mesyuarat->rujukanAjkMesyuarat();
        $labelAjk = $rujukanAjk['label'];

        $request->validate([
            'ajk_keys'   => ['required', 'array', 'min:1'],
            'ajk_keys.*' => ['string'],
        ], [
            'ajk_keys.required' => "Sila pilih sekurang-kurangnya seorang {$labelAjk}.",
        ]);

        if ($rujukanAjk['jenis'] === 'BELUM_DITAULIAH') {
            return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
                ->with('error', $rujukanAjk['keterangan']);
        }

        $mesyuarat->load(['kehadiran', 'jemputan']);
        $dipilih = collect($request->input('ajk_keys', []))->map(fn ($v) => (string) $v)->all();

        $belumHadir = $this->tapisCalonBelumHadir($rujukanAjk['calon'], $mesyuarat)
            ->filter(fn ($c) => in_array($c['key'], $dipilih, true))
            ->values();

        $jemputanByEmel = $mesyuarat->jemputan->keyBy(fn ($j) => strtolower(trim((string) $j->email)));
        $emelBatch = [];
        $ditambah = 0;

        DB::transaction(function () use ($mesyuarat, $belumHadir, $jemputanByEmel, &$emelBatch, &$ditambah) {
            foreach ($belumHadir as $calon) {
                $emel = $calon['email'] !== '' ? strtolower($calon['email']) : null;
                if ($emel !== null) {
                    if (in_array($emel, $emelBatch, true)) {
                        continue;
                    }
                    $emelBatch[] = $emel;
                }

                $mesyuarat->kehadiran()->create([
                    'agm_jemputan_id' => $emel ? ($jemputanByEmel->get($emel)?->id) : null,
                    'nama'            => $calon['nama'],
                    'email'           => $emel,
                    'created_by'      => Auth::id(),
                ]);
                $ditambah++;
            }
        });

        $this->log($surau, $mesyuarat, "{$ditambah} {$labelAjk} direkodkan hadir");

        return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)->with(
            $ditambah === 0 ? 'error' : 'success',
            $ditambah === 0 ? "{$labelAjk} yang dipilih telah pun direkodkan hadir." : "{$ditambah} orang {$labelAjk} telah direkodkan hadir."
        );
    }

    private function tapisCalonBelumHadir(\Illuminate\Support\Collection $calon, SurauAgmMesyuarat $mesyuarat): \Illuminate\Support\Collection
    {
        $hadirEmel = $mesyuarat->kehadiran->pluck('email')
            ->filter()
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->all();
        $hadirNama = $mesyuarat->kehadiran->pluck('nama')
            ->filter()
            ->map(fn ($n) => mb_strtolower(trim((string) $n)))
            ->all();

        return $calon->reject(function ($c) use ($hadirEmel, $hadirNama) {
            if ($c['email'] !== '' && in_array($c['email'], $hadirEmel, true)) {
                return true;
            }
            return in_array(mb_strtolower($c['nama']), $hadirNama, true);
        })->values();
    }

    public function destroy(SurauAgmMesyuarat $mesyuarat, SurauAgmKehadiran $kehadiran)
    {
        $surau = $this->authorizeMesyuarat($mesyuarat);
        abort_if((int) $kehadiran->agm_mesyuarat_id !== (int) $mesyuarat->id, 404);

        $kehadiran->delete();
        $this->log($surau, $mesyuarat, "Kehadiran {$kehadiran->nama} dibuang");

        return redirect()->route('surau.agm.kehadiran.index', $mesyuarat)
            ->with('success', "{$kehadiran->nama} telah dibuang daripada rekod kehadiran.");
    }

    private function authorizeMesyuarat(SurauAgmMesyuarat $mesyuarat): Surau
    {
        $surau = Auth::user()->activeSurau();

        abort_unless($surau && (int) $mesyuarat->sesi?->surau_id === (int) $surau->id, 403, 'Rekod mesyuarat ini bukan milik surau anda.');

        return $surau;
    }

    private function log(Surau $surau, SurauAgmMesyuarat $mesyuarat, string $message): void
    {
        activity()->useLog('surau')->causedBy(Auth::user())->performedOn($surau)
            ->log("{$message} bagi Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) surau '{$surau->nama_surau}'.");
    }
}
