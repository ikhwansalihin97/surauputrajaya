<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationMeetingMinutes;
use App\Models\ApplicationCommittee;
use App\Models\User;
use App\Models\Role;
use App\Models\EmailLog;
use App\Mail\PermohonanBaharuMail;
use App\Mail\PembetulanDihantarJawiMail;
use App\Mail\MinitMesyuaratDihantarSemulaMail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class PermohonanController extends Controller
{
    // Paparkan Borang Accordion & Jana Captcha Local
    public function showForm()
    {
        $num1 = rand(1, 9);
        $num2 = rand(1, 9);
        session(['captcha_answer' => $num1 + $num2]);

        return view('portal.permohonan', compact('num1', 'num2'));
    }

    // Simpan Permohonan Baru (Oleh Guest)
    public function store(Request $request)
    {
        $this->validatePermohonan($request);

        $belumAdaBank   = $request->boolean('belum_ada_akaun_bank');
        $pemohonIdx     = (int) $request->pemohon_index;

        $createdData = DB::transaction(function () use ($request, $pemohonIdx, $belumAdaBank) {
            $generatedRefNo = 'SURAU-' . strtoupper(Str::random(6));

            $app = Application::create($this->applicationAttributes($request, null, $pemohonIdx, $belumAdaBank) + [
                'reference_no' => $generatedRefNo,
                'status'       => 'PENDING',
                'submitted_at' => now(),
            ]);

            $this->syncCommitteesAndDocuments($request, $app, $pemohonIdx);

            return $app;
        });

        // Aliran permohonan baharu: dihantar terus kepada Pentadbir JAWI untuk semakan & penetapan kariah
        $this->notifyJawiNewApplication($createdData);

        return redirect()->route('portal')->with([
            'success'      => 'Permohonan pendaftaran surau anda telah berjaya dihantar kepada Pentadbir JAWI untuk semakan dan penetapan kariah masjid.',
            'reference_no' => $createdData->reference_no
        ]);
    }

    /**
     * Sahkan identiti pemohon melalui No. K/P Pemohon Utama dari halaman Semakan Status.
     */
    public function sahPembetulan(Request $request, $id)
    {
        $request->validate([
            'pemohon_ic' => ['required', 'string', 'max:20'],
        ], [
            'pemohon_ic.required' => 'Sila masukkan No. Kad Pengenalan Pemohon Utama untuk pengesahan.',
        ]);

        $application = Application::with(['masjidConfirmation', 'jawiConfirmation', 'zonConfirmation'])
            ->findOrFail($id);

        if (!$application->canBeCorrectedByApplicant()) {
            return redirect()->route('permohonan.semak')
                ->with('error', 'Permohonan ini tidak berada dalam status pemulangan pembetulan.');
        }

        $inputIc   = preg_replace('/\D/', '', (string) $request->pemohon_ic);
        $recordIc  = preg_replace('/\D/', '', (string) $application->pemohon_ic);

        if ($inputIc === '' || !hash_equals($recordIc, $inputIc)) {
            return back()->with('error', 'No. Kad Pengenalan Pemohon Utama tidak sepadan dengan rekod permohonan.');
        }

        $request->session()->put("permohonan_pembetulan_{$application->id}", true);
        $request->session()->put('permohonan_semak_verified_id', $application->id);

        return redirect()->route('permohonan.pembetulan.edit', ['id' => $application->id]);
    }

    /**
     * Paparkan skrin pengesahan No. K/P atau borang pembetulan selepas sesi disahkan.
     */
    public function editPembetulan(Request $request, $id)
    {
        $application = Application::with([
            'documents',
            'committees',
            'masjidConfirmation',
            'jawiConfirmation',
            'zonConfirmation',
            'meetingMinutes',
            'masjid',
        ])->findOrFail($id);

        if (!$this->authorizeCorrection($request, $application)) {
            abort(403, 'Pautan atau sesi pengesahan pembetulan tidak sah atau telah tamat tempoh. Sila sahkan semula melalui Semakan Status Permohonan.');
        }

        if (!$application->canBeCorrectedByApplicant()) {
            return redirect()->route('permohonan.semak')
                ->with('info', 'Permohonan ini telah dihantar semula atau tidak lagi berada dalam status pembetulan.');
        }

        if (!$this->hasVerifiedCorrectionSession($request, $application)) {
            return view('portal.sah-pembetulan', compact('application'));
        }

        if (!$request->session()->hasOldInput()) {
            $request->session()->now('_old_input', $application->toFormInputArray());
        }

        return view('portal.permohonan', [
            'correction' => $application,
            'num1'       => null,
            'num2'       => null,
        ]);
    }

    /**
     * Simpan pembetulan pemohon dan hantar semula ke peringkat semakan berkaitan.
     */
    public function updatePembetulan(Request $request, $id)
    {
        $application = Application::with(['documents', 'masjidConfirmation', 'jawiConfirmation', 'zonConfirmation'])
            ->findOrFail($id);

        if (!$this->hasVerifiedCorrectionSession($request, $application)) {
            abort(403, 'Sesi pengesahan No. Kad Pengenalan pemohon diperlukan sebelum menghantar pembetulan.');
        }

        if (!$application->canBeCorrectedByApplicant()) {
            return redirect()->route('permohonan.semak')
                ->with('info', 'Permohonan ini telah dihantar semula atau tidak lagi berada dalam status pembetulan.');
        }

        $returnStage = $application->correctionReturnStage();

        $this->validatePermohonan($request, $application);

        $belumAdaBank = $request->boolean('belum_ada_akaun_bank');
        $pemohonIdx   = (int) $request->pemohon_index;
        $masjid       = $application->masjid_id ? \App\Models\Masjid::find($application->masjid_id) : null;

        DB::transaction(function () use ($request, $application, $pemohonIdx, $masjid, $belumAdaBank) {
            $application->fill($this->applicationAttributes($request, $masjid, $pemohonIdx, $belumAdaBank) + [
                'status'       => 'PENDING',
                'submitted_at' => now(),
            ]);
            $application->save();

            $this->syncCommitteesAndDocuments($request, $application, $pemohonIdx);
        });

        $request->session()->forget("permohonan_pembetulan_{$application->id}");
        $request->session()->put('permohonan_semak_verified_id', $application->id);

        if (!$application->isRevision() || in_array($returnStage, ['JAWI', 'ZON'], true)) {
            $this->notifyJawiAdmins($application, $returnStage ?: 'JAWI');

            return redirect()->route('permohonan.semak')
                ->with('success', 'Pembetulan permohonan berjaya disimpan dan dihantar semula kepada Pentadbir JAWI untuk semakan.');
        }

        $this->notifyMasjidAdmins($application, true);

        return redirect()->route('permohonan.semak')
            ->with('success', 'Pembetulan permohonan berjaya disimpan dan dihantar semula kepada Pentadbir Masjid untuk semakan.');
    }

    private function hasVerifiedCorrectionSession(Request $request, Application $application): bool
    {
        return $request->session()->get("permohonan_pembetulan_{$application->id}") === true;
    }

    private function authorizeCorrection(Request $request, Application $application): bool
    {
        return $request->hasValidSignature()
            || $this->hasVerifiedCorrectionSession($request, $application);
    }

    private function validatePermohonan(Request $request, ?Application $existing = null): void
    {
        $ajkCount     = count((array) $request->input('ajk_nama', []));
        $belumAdaBank = $request->boolean('belum_ada_akaun_bank');

        $docRule = function (string $docKey) use ($existing): string {
            if ($existing && $existing->documents->contains('jenis_dokumen', strtoupper($docKey))) {
                return 'nullable';
            }
            return 'required';
        };

        $validator = Validator::make($request->all(), [
            'nama_surau'        => 'required|string',
            'kategori_surau'    => 'required|string',
            'nama_bank'         => $belumAdaBank ? 'nullable|string|max:255' : 'required|string|max:255',
            'no_akaun_bank'     => $belumAdaBank ? 'nullable|regex:/^[0-9]+$/|max:30' : 'required|regex:/^[0-9]+$/|max:30',
            'alamat_bank'       => $belumAdaBank ? 'nullable|string' : 'required|string',
            'penama_akaun'      => $belumAdaBank ? 'nullable|string' : 'required|string',
            'no_tel_surau'      => 'nullable|regex:/^[0-9]+$/|max:30',
            'ajk_nama'          => 'required|array|min:3',
            'ajk_nama.*'        => 'required|string|max:255',
            'ajk_ic'            => ['required', 'array', 'min:3', 'size:' . $ajkCount],
            'ajk_ic.*'          => ['required', 'regex:/^[0-9]+$/', 'max:12'],
            'ajk_jawatan'       => ['required', 'array', 'min:3', 'size:' . $ajkCount],
            'ajk_jawatan.*'     => ['required', Rule::in(['Pengerusi', 'Timbalan Pengerusi', 'Setiausaha', 'Bendahari', 'AJK'])],
            'ajk_alamat'        => ['required', 'array', 'min:3', 'size:' . $ajkCount],
            'ajk_alamat.*'      => 'required|string',
            'ajk_tel'           => ['required', 'array', 'min:3', 'size:' . $ajkCount],
            'ajk_tel.*'         => ['required', 'regex:/^[0-9]+$/', 'max:30'],
            'ajk_email'         => ['required', 'array', 'min:3', 'size:' . $ajkCount],
            'ajk_email.*'       => 'required|email|max:255',
            'pemohon_index'     => ['required', 'integer', 'min:0', 'max:' . max($ajkCount - 1, 0)],
            'minit_mesyuarat'   => $docRule('minit_mesyuarat') . '|file|mimes:pdf|max:5120',
            'ic_pengerusi'      => $docRule('ic_pengerusi') . '|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'ic_setiausaha'     => $docRule('ic_setiausaha') . '|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'ic_bendahari'      => $docRule('ic_bendahari') . '|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'pengesahan_kiblat' => $docRule('pengesahan_kiblat') . '|file|mimes:pdf|max:5120',
            'akuan_pengesahan'  => 'accepted',
        ], [
            'no_akaun_bank.regex'   => 'No. akaun bank hanya boleh mengandungi nombor.',
            'no_tel_surau.regex'    => 'No. telefon surau hanya boleh mengandungi nombor.',
            'ajk_nama.min'          => 'Maklumat Pengerusi, Setiausaha dan Bendahari wajib dilengkapkan (minimum 3 ahli jawatankuasa).',
            'ajk_nama.*.required'   => 'Nama lengkap setiap Ahli Jawatankuasa wajib diisi.',
            'ajk_ic.*.regex'        => 'No. kad pengenalan AJK hanya boleh mengandungi nombor.',
            'ajk_alamat.*.required' => 'Alamat rumah setiap Ahli Jawatankuasa wajib diisi.',
            'ajk_tel.*.regex'       => 'No. telefon AJK hanya boleh mengandungi nombor.',
            'ajk_email.*.email'     => 'Format alamat e-mel Ahli Jawatankuasa tidak sah.',
            'pemohon_index.*'       => 'Sila tandakan seorang Ahli Jawatankuasa sebagai Pemohon Utama (Pentadbir Surau).',
        ]);

        $validator->after(function ($validator) use ($request) {
            ApplicationCommittee::validateCommitteeComposition(
                $validator,
                (array) $request->input('ajk_jawatan', []),
                (array) $request->input('ajk_ic', [])
            );

            $ics    = (array) $request->input('ajk_ic', []);
            $emails = (array) $request->input('ajk_email', []);
            $namas  = (array) $request->input('ajk_nama', []);

            foreach ($ics as $idx => $icVal) {
                $ralatKonflik = \App\Models\User::semakKonflikIcEmel($icVal, $emails[$idx] ?? null);
                if ($ralatKonflik !== null) {
                    $namaLabel = trim((string) ($namas[$idx] ?? 'AJK #' . ($idx + 1)));
                    $validator->errors()->add("ajk_ic.{$idx}", "{$namaLabel}: {$ralatKonflik}");
                }
            }
        });

        $validator->validate();
    }

    private function applicationAttributes(Request $request, ?\App\Models\Masjid $masjid, int $pemohonIdx, bool $belumAdaBank): array
    {
        return [
            'nama_surau'              => $request->nama_surau,
            'kategori_surau'          => $request->kategori_surau,
            'masjid_id'               => $masjid?->id,
            'kariah_masjid'           => $masjid?->nama_masjid,
            'no_tel_surau'            => $request->no_tel_surau,
            'alamat_surau'            => $request->alamat_surau,
            'alamat_surat'            => $request->alamat_surat,
            'kawasan_surau'           => $request->kawasan_surau,
            'kawasan_lain'            => $request->kawasan_surau === 'Lain-lain' ? $request->kawasan_lain : null,
            'jarak_surau_berdekatan'  => $request->jarak_surau_berdekatan,
            'nama_surau_berdekatan'   => $request->nama_surau_berdekatan,
            'taraf_tapak'             => $request->taraf_tapak,
            'no_lot_geran'            => $request->no_lot_geran,
            'jenis_bangunan'          => $request->jenis_bangunan,
            'tingkat_bangunan'        => $request->tingkat_bangunan,
            'tahun_didirikan'         => $request->tahun_didirikan,
            'jumlah_perbelanjaan'     => $request->jumlah_perbelanjaan,
            'nama_bank'               => $belumAdaBank ? null : $request->nama_bank,
            'no_akaun_bank'           => $belumAdaBank ? null : $request->no_akaun_bank,
            'alamat_bank'             => $belumAdaBank ? null : $request->alamat_bank,
            'penama_akaun'            => $belumAdaBank ? null : $request->penama_akaun,
            'penduduk_lelaki'         => $request->penduduk_lelaki,
            'penduduk_perempuan'      => $request->penduduk_perempuan,
            'kelas_pengajian_sebulan' => $request->kelas_pengajian_sebulan ?? 0,
            'ceramah_sebulan'         => $request->ceramah_sebulan ?? 0,
            'kelas_kanak_sebulan'     => $request->kelas_kanak_sebulan ?? 0,
            'sumber_kewangan'         => json_encode(array_values(array_filter($request->sumber_kewangan ?? [], 'filled'))),
            'pemohon_nama'            => $request->ajk_nama[$pemohonIdx] ?? null,
            'pemohon_jawatan'         => $request->ajk_jawatan[$pemohonIdx] ?? null,
            'pemohon_ic'              => $request->ajk_ic[$pemohonIdx] ?? null,
            'pemohon_email'           => $request->ajk_email[$pemohonIdx] ?? null,
            'pemohon_tel'             => $request->ajk_tel[$pemohonIdx] ?? null,
        ];
    }

    private function syncCommitteesAndDocuments(Request $request, Application $app, int $pemohonIdx): void
    {
        $app->committees()->delete();

        if ($request->has('ajk_nama')) {
            foreach ($request->ajk_nama as $index => $nama) {
                ApplicationCommittee::create([
                    'application_id' => $app->id,
                    'nama'           => $nama,
                    'ic_no'          => $request->ajk_ic[$index],
                    'jawatan'        => $request->ajk_jawatan[$index],
                    'alamat'         => $request->ajk_alamat[$index],
                    'no_tel'         => $request->ajk_tel[$index],
                    'email'          => $request->ajk_email[$index],
                    'is_applicant'   => ($index === $pemohonIdx),
                ]);
            }
        }

        $app->load('committees');
        $pdf         = Pdf::loadView('pdf.senarai_ajk', ['application' => $app]);
        $pdfFileName = 'senarai_ajk_' . strtolower($app->reference_no) . '.pdf';
        $pdfPath     = 'dokumen_surau/' . $pdfFileName;

        Storage::disk('public')->put($pdfPath, $pdf->output());

        ApplicationDocument::updateOrCreate(
            [
                'application_id' => $app->id,
                'jenis_dokumen'  => 'SALINAN_SENARAI_AJK',
            ],
            [
                'fail_path'      => $pdfPath,
                'fail_nama_asal' => 'Senarai_AJK_' . $app->reference_no . '.pdf',
                'is_disahkan'    => false,
                'disahkan_oleh'  => null,
                'disahkan_at'    => null,
            ]
        );

        foreach (['ic_pengerusi', 'ic_setiausaha', 'ic_bendahari', 'pengesahan_kiblat', 'minit_mesyuarat'] as $docKey) {
            if ($request->hasFile($docKey)) {
                $path = $request->file($docKey)->store('dokumen_surau', 'public');
                ApplicationDocument::updateOrCreate(
                    [
                        'application_id' => $app->id,
                        'jenis_dokumen'  => strtoupper($docKey),
                    ],
                    [
                        'fail_path'      => $path,
                        'fail_nama_asal' => $request->file($docKey)->getClientOriginalName(),
                        'is_disahkan'    => false,
                        'disahkan_oleh'  => null,
                        'disahkan_at'    => null,
                    ]
                );
            }
        }
    }

    private function notifyMasjidAdmins(Application $createdData, bool $isResubmission = false): void
    {
        try {
            $masjidUsers = \App\Models\User::whereHas('roles', function ($query) {
                $query->where('slug', 'masjid');
            })
            ->whereDoesntHave('roles', function ($query) {
                $query->where('slug', 'admin');
            })
            ->whereHas('masjids', function ($query) use ($createdData) {
                $query->where('masjids.id', $createdData->masjid_id);
            })
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->unique()
            ->values()
            ->toArray();

            if (empty($masjidUsers)) {
                throw new \Exception(
                    'Tiada Pentadbir Masjid aktif ditemui untuk masjid ID: '
                    . $createdData->masjid_id
                );
            }

            $jawiEmails = \App\Models\User::whereHas('roles', function ($query) {
                $query->where('slug', 'jawi');
            })
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->unique()
            ->values()
            ->toArray();

            $ccEmails = $jawiEmails;

            if (
                !empty($createdData->pemohon_email) &&
                filter_var($createdData->pemohon_email, FILTER_VALIDATE_EMAIL)
            ) {
                $ccEmails[] = $createdData->pemohon_email;
            }

            $ccEmails = array_values(array_unique(array_filter($ccEmails)));

            $subject = ($isResubmission
                ? 'Permohonan Pendaftaran Surau Dihantar Semula (Pembetulan) - '
                : 'Permohonan Pendaftaran Surau Baharu - ')
                . $createdData->reference_no;

            $mailable = Mail::to($masjidUsers);
            if (!empty($ccEmails)) {
                $mailable->cc($ccEmails);
            }
            $mailable->send(new PermohonanBaharuMail($createdData, $isResubmission));

            \App\Models\EmailLog::create([
                'application_id' => $createdData->id,
                'mail_type'      => $isResubmission ? 'PERMOHONAN_HANTAR_SEMULA' : 'PERMOHONAN_BAHARU',
                'to_email'       => json_encode($masjidUsers),
                'cc_email'       => json_encode($ccEmails),
                'bcc_email'      => null,
                'subject'        => $subject,
                'status'         => 'SENT',
                'error_message'  => null,
                'sent_at'        => now(),
            ]);
        } catch (\Exception $e) {
            \App\Models\EmailLog::create([
                'application_id' => $createdData->id,
                'mail_type'      => $isResubmission ? 'PERMOHONAN_HANTAR_SEMULA' : 'PERMOHONAN_BAHARU',
                'to_email'       => json_encode($masjidUsers ?? []),
                'cc_email'       => json_encode($ccEmails ?? []),
                'bcc_email'      => null,
                'subject'        => $subject ?? ($isResubmission ? 'Pembetulan Permohonan Pendaftaran Surau' : 'Permohonan Pendaftaran Surau Baharu'),
                'status'         => 'FAILED',
                'error_message'  => $e->getMessage(),
                'sent_at'        => null,
            ]);

            \Illuminate\Support\Facades\Log::error(
                'Gagal menghantar e-mel permohonan ke Masjid: ' . $e->getMessage(),
                [
                    'application_id' => $createdData->id,
                    'reference_no'   => $createdData->reference_no,
                ]
            );
        }
    }

    /**
     * Hantar notifikasi e-mel permohonan baharu terus kepada Pentadbir JAWI (TO: Pentadbir JAWI).
     */
    private function notifyJawiNewApplication(Application $createdData): void
    {
        $jawiEmails = [];
        $subject = 'PERMOHONAN BAHARU: Permohonan Pendaftaran Surau ' . $createdData->reference_no;

        try {
            $jawiEmails = Application::jawiAdminEmails();

            if (empty($jawiEmails)) {
                throw new \Exception('Tiada Pentadbir JAWI aktif ditemui untuk menerima notifikasi permohonan baharu.');
            }

            Mail::to($jawiEmails)->send(new PermohonanBaharuMail($createdData, false));

            \App\Models\EmailLog::create([
                'application_id' => $createdData->id,
                'mail_type'      => 'PERMOHONAN_BAHARU',
                'to_email'       => json_encode($jawiEmails),
                'cc_email'       => null,
                'bcc_email'      => null,
                'subject'        => $subject,
                'status'         => 'SENT',
                'error_message'  => null,
                'sent_at'        => now(),
            ]);
        } catch (\Exception $e) {
            \App\Models\EmailLog::create([
                'application_id' => $createdData->id,
                'mail_type'      => 'PERMOHONAN_BAHARU',
                'to_email'       => json_encode($jawiEmails),
                'cc_email'       => null,
                'bcc_email'      => null,
                'subject'        => $subject,
                'status'         => 'FAILED',
                'error_message'  => $e->getMessage(),
                'sent_at'        => null,
            ]);

            \Illuminate\Support\Facades\Log::error(
                'Gagal menghantar e-mel permohonan baharu ke JAWI: ' . $e->getMessage(),
                [
                    'application_id' => $createdData->id,
                    'reference_no'   => $createdData->reference_no,
                ]
            );
        }
    }

    /**
     * Hantar notifikasi e-mel terus kepada Pentadbir JAWI apabila pemohon menghantar semula pembetulan (TO: Pentadbir JAWI).
     */
    private function notifyJawiAdmins(Application $application, string $returnStage): void
    {
        $jawiEmails = [];
        $subject = 'HANTAR SEMULA (PEMBETULAN JAWI): Permohonan ' . $application->reference_no;

        try {
            $jawiEmails = Application::jawiAdminEmails();

            if (empty($jawiEmails)) {
                throw new \Exception('Tiada Pentadbir JAWI aktif ditemui untuk menerima notifikasi pembetulan.');
            }

            Mail::to($jawiEmails)->send(new PembetulanDihantarJawiMail($application, $returnStage));

            \App\Models\EmailLog::create([
                'application_id' => $application->id,
                'mail_type'      => 'PERMOHONAN_HANTAR_SEMULA_JAWI',
                'to_email'       => json_encode($jawiEmails),
                'cc_email'       => null,
                'bcc_email'      => null,
                'subject'        => $subject,
                'status'         => 'SENT',
                'error_message'  => null,
                'sent_at'        => now(),
            ]);
        } catch (\Exception $e) {
            \App\Models\EmailLog::create([
                'application_id' => $application->id,
                'mail_type'      => 'PERMOHONAN_HANTAR_SEMULA_JAWI',
                'to_email'       => json_encode($jawiEmails),
                'cc_email'       => null,
                'bcc_email'      => null,
                'subject'        => $subject,
                'status'         => 'FAILED',
                'error_message'  => $e->getMessage(),
                'sent_at'        => null,
            ]);

            \Illuminate\Support\Facades\Log::error(
                'Gagal menghantar e-mel pembetulan semula ke JAWI: ' . $e->getMessage(),
                [
                    'application_id' => $application->id,
                    'reference_no'   => $application->reference_no,
                ]
            );
        }
    }

    /**
     * Sahkan No. Rujukan + No. K/P Penuh Pemohon Utama (via POST) sebelum memaparkan status permohonan.
     */
    public function prosesSemakStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reference_no' => ['required', 'string', 'max:50'],
            'pemohon_ic'   => ['required', 'string', 'max:20'],
        ], [
            'reference_no.required' => 'Sila masukkan nombor rujukan permohonan.',
            'pemohon_ic.required'   => 'Sila masukkan No. Kad Pengenalan Pemohon Utama.',
        ]);

        if ($validator->fails()) {
            $previous = url()->previous();
            $target = ($previous && $previous !== $request->fullUrl())
                ? redirect()->to($previous)
                : redirect()->route('portal');

            return $target
                ->withInput($request->only('reference_no'))
                ->with('semak_modal_open', true)
                ->with('semak_error', $validator->errors()->first());
        }

        $refNo   = strtoupper(trim((string) $request->reference_no));
        $inputIc = preg_replace('/\D/', '', (string) $request->pemohon_ic);

        $application = Application::with(['masjidConfirmation', 'jawiConfirmation', 'zonConfirmation'])
            ->where('reference_no', $refNo)
            ->first();

        $recordIc = preg_replace('/\D/', '', (string) ($application?->pemohon_ic ?? ''));

        if (!$application || strlen($inputIc) !== 12 || $recordIc === '' || !hash_equals($recordIc, $inputIc)) {
            $previous = url()->previous();
            $target = ($previous && $previous !== $request->fullUrl())
                ? redirect()->to($previous)
                : redirect()->route('portal');

            return $target
                ->withInput($request->only('reference_no'))
                ->with('semak_modal_open', true)
                ->with('semak_error', 'No. Rujukan Permohonan atau No. Kad Pengenalan Pemohon Utama tidak sepadan dengan rekod.');
        }

        $request->session()->put('permohonan_semak_verified_id', $application->id);

        if ($application->canBeCorrectedByApplicant()) {
            $request->session()->put("permohonan_pembetulan_{$application->id}", true);
        }

        return redirect()->route('permohonan.semak');
    }

    // Papar Status Permohonan (Hanya selepas disahkan melalui POST No. Rujukan + No. K/P penuh)
    public function semakStatus(Request $request)
    {
        $verifiedId = $request->session()->get('permohonan_semak_verified_id');

        $application = $verifiedId
            ? Application::with([
                'meetingMinutes',
                'confirmations.confirmedBy',
                'masjidConfirmation.confirmedBy',
                'jawiConfirmation.confirmedBy',
                'zonConfirmation.confirmedBy',
                'masjid',
                'appointment',
                'appointment.ditetapkanOleh',
                'appointments',
                'appointments.ditetapkanOleh',
            ])->find($verifiedId)
            : null;

        // Jika akses terus melalui URL/e-mel (tanpa sesi sah atau rujukan berbeza), wajib sahkan via POST dahulu
        $requestedRef = $request->filled('reference_no')
            ? strtoupper(trim((string) $request->reference_no))
            : null;

        if (!$application || ($requestedRef !== null && strtoupper((string) $application->reference_no) !== $requestedRef)) {
            return redirect()->route('portal')
                ->with('semak_modal_open', true)
                ->with('semak_prefill_ref', $requestedRef)
                ->with('semak_info', 'Sila masukkan No. Rujukan dan No. Kad Pengenalan Pemohon Utama untuk menyemak status permohonan.');
        }

        $confirmations = $application->confirmations ?? collect();
        $masjidConfirmation = $application->masjidConfirmation;

        if ($masjidConfirmation) {
            $masjidConfirmation->peringkat = 'MASJID';
            $confirmations->push($masjidConfirmation);
        }

        return view(
            'portal.status-permohonan',
            compact(
                'application',
                'confirmations'
            )
        );
    }


    // Upload semula minit mesyuarat yang ditolak
    public function uploadSemulaMinit(Request $request, $id)
    {
        $request->validate([
            'minit_mesyuarat' => 'required|file|mimes:pdf|max:5120',
        ]);

        $application = Application::findOrFail($id);

        if ($request->hasFile('minit_mesyuarat')) {

            // ============================================================
            // 1. SIMPAN FAIL & REKOD DOKUMEN
            // ============================================================
            $minitPath = $request->file('minit_mesyuarat')
                ->store('dokumen_surau', 'public');

            $minit = ApplicationDocument::updateOrCreate(
                [
                    'application_id' => $application->id,
                    'jenis_dokumen'  => 'MINIT_MESYUARAT',
                ],
                [
                    'fail_path'      => $minitPath,
                    'fail_nama_asal' => $request->file('minit_mesyuarat')->getClientOriginalName(),
                ]
            );


            // ============================================================
            // 3. KEMBALIKAN STATUS PERMOHONAN
            // ============================================================
            if ($application->status === 'REJECTED') {
                $application->status = 'PENDING';
                $application->save();
            }


            // ============================================================
            // 4. EMAIL PENTADBIR JAWI
            // role slug = jawi
            // ============================================================
            $pentadbirJawi = User::whereHas('roles', function ($query) {
                $query->where('slug', 'jawi');
            })
            ->whereNotNull('email')
            ->pluck('email')
            ->toArray();


            // ============================================================
            // 5. EMAIL PENTADBIR SISTEM
            // role slug = admin
            // ============================================================
            $pentadbirSistem = User::whereHas('roles', function ($query) {
                $query->where('slug', 'admin');
            })
            ->whereNotNull('email')
            ->pluck('email')
            ->toArray();


            // ============================================================
            // 6. EMAIL PEMOHON
            // ============================================================
            $emailPemohon = null;

            if ($application->user && $application->user->email) {
                $emailPemohon = $application->user->email;
            }


            // ============================================================
            // 7. HANTAR EMAIL
            // JAWI = TO
            // ADMIN + PEMOHON = CC
            // ============================================================
            if (!empty($pentadbirJawi)) {

                $mail = Mail::to($pentadbirJawi)
                    ->cc($pentadbirSistem);

                if ($emailPemohon) {
                    $mail->cc($emailPemohon);
                }

                $mail->send(
                    new MinitMesyuaratDihantarSemulaMail(
                        $application,
                        $minit
                    )
                );
            }


            // ============================================================
            // 8. MESEJ BERJAYA
            // ============================================================
            return back()->with(
                'success',
                'Fail minit mesyuarat baharu telah berjaya dimuat naik dan dihantar untuk semakan semula pihak JAWI.'
            );
        }

        return back()->with(
            'error',
            'Gagal memuat naik fail. Sila cuba lagi.'
        );
    }

    /**
     * Muat turun Surat Pengesahan Pendaftaran Surau (PDF) dari halaman Semakan Status
     * (hanya selepas pemohon lulus verifikasi No. Rujukan + No. K/P dalam sesi).
     */
    public function cetakSuratPengesahanPendaftaran(
        Request $request,
        \App\Services\SuratPengesahanPendaftaranService $surat
    ) {
        $verifiedId = (int) $request->session()->get('permohonan_semak_verified_id', 0);
        if ($verifiedId <= 0) {
            return redirect()->route('permohonan.semak')
                ->with('error', 'Sila buat semakan menggunakan No. Rujukan dan No. Kad Pengenalan pemohon terlebih dahulu.');
        }

        $application = Application::find($verifiedId);
        if (!$application || !$application->bolehCetakSuratPendaftaran()) {
            return redirect()->route('permohonan.semak')
                ->with('error', 'Surat Pengesahan Pendaftaran hanya tersedia bagi permohonan pendaftaran baharu yang telah diluluskan.');
        }

        return $surat->pdf($application)->stream($surat->namaFail($application));
    }
}