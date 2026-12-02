<?php

namespace App\Http\Controllers\Jawi;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationMeetingMinutes;
use App\Models\ApplicationConfirmation;
use App\Models\ApplicationAppointment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use App\Mail\MinitMesyuaratDitolakMail;
use App\Mail\PermohonanDitolakJawiMail;
use App\Mail\TemujanjiLawatanTapakMail;
use App\Services\PermohonanPdfBuilder;
use Barryvdh\DomPDF\Facade\Pdf;


class PengesahanController extends Controller
{
    /**
     * ============================================================
     * 1. SENARAI SEMUA PERMOHONAN
     * ============================================================
     */
    public function index(Request $request)
    {
        $query = Application::with([
            'masjid',
            'masjidConfirmation',
            'jawiConfirmation',
            'zonConfirmation',
        ]);

        /*
        |--------------------------------------------------------------------------
        | CARIAN
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('nama_surau', 'like', "%{$search}%")
                    ->orWhere('pemohon_nama', 'like', "%{$search}%");

            });
        }


        /*
        |--------------------------------------------------------------------------
        | FILTER STATUS
        |--------------------------------------------------------------------------
        */

        if ($request->filled('status')) {

            $query->where('status', $request->status);

        }

        /*
        |--------------------------------------------------------------------------
        | FILTER PERINGKAT TINDAKAN (JAWI / MENUNGGU MASJID)
        |--------------------------------------------------------------------------
        */
        $peringkat = strtoupper(trim((string) $request->input('peringkat', '')));
        if ($peringkat === 'JAWI') {
            $query->whereHas('masjidConfirmation', function ($q) {
                $q->whereIn('status', ['APPROVED', 'DISAHKAN']);
            })->whereNotIn('status', ['APPROVED', 'REJECTED']);
        } elseif ($peringkat === 'MASJID') {
            $query->whereDoesntHave('masjidConfirmation', function ($q) {
                $q->whereIn('status', ['APPROVED', 'DISAHKAN']);
            })->where('status', '!=', 'APPROVED');
        }

        $kiraanPeringkat = [
            'semua'  => Application::count(),
            'jawi'   => Application::whereHas('masjidConfirmation', fn ($q) => $q->whereIn('status', ['APPROVED', 'DISAHKAN']))
                ->whereNotIn('status', ['APPROVED', 'REJECTED'])
                ->count(),
            'masjid' => Application::whereDoesntHave('masjidConfirmation', fn ($q) => $q->whereIn('status', ['APPROVED', 'DISAHKAN']))
                ->where('status', '!=', 'APPROVED')
                ->count(),
        ];


        /*
        |--------------------------------------------------------------------------
        | SENARAI
        |--------------------------------------------------------------------------
        */

        $applications = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();


        return view(
            'admin.jawi.pengesahan.index',
            compact('applications', 'kiraanPeringkat', 'peringkat')
        );
    }


    /**
     * ============================================================
     * 2. DETAIL PERMOHONAN
     * ============================================================
     */
    public function show($id)
    {
        $application = Application::with([
            'committees',
            'documents.disahkanOleh',
            'meetingMinutes',
            'masjid',
            'confirmations',
            'masjidConfirmation.confirmedBy',
            'jawiConfirmation.confirmedBy',
            'zonConfirmation.confirmedBy',
            'appointment',
            'appointment.ditetapkanOleh',
            'appointments',
            'appointments.ditetapkanOleh',
            'user',
            'surau',
        ])->findOrFail($id);

        $cadanganNoRujukanJawi = \App\Models\Surau::cadanganNoRujukanJawi();

        return view(
            'admin.jawi.pengesahan.show',
            compact('application', 'cadanganNoRujukanJawi')
        );
    }


    /**
     * ============================================================
     * CETAK BORANG PERMOHONAN (PDF A4)
     * ============================================================
     */
    public function cetakPermohonan($id)
    {
        $application = Application::with([
            'committees',
            'documents',
            'meetingMinutes',
            'masjid',
            'confirmations',
            'masjidConfirmation.confirmedBy',
            'jawiConfirmation.confirmedBy',
            'zonConfirmation.confirmedBy',
            'appointment',
            'user',
            'surau',
        ])->findOrFail($id);

        $jataPath = public_path('images/jata-negara.png');
        $jataBase64 = '';
        if (file_exists($jataPath)) {
            $jataBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($jataPath));
        }

        // Tandatangan pegawai yang membuat keputusan pada setiap peringkat (disimpan secara peribadi di Profil)
        $tandatanganPegawai = function ($pengesahan): ?string {
            $pegawai = $pengesahan?->confirmedBy;
            $disk = \Illuminate\Support\Facades\Storage::disk('local');
            if (!$pengesahan?->confirmed_at || !$pegawai?->tandatangan_path || !$disk->exists($pegawai->tandatangan_path)) {
                return null;
            }
            $laluan = $disk->path($pegawai->tandatangan_path);

            return 'data:' . (mime_content_type($laluan) ?: 'image/png') . ';base64,' . base64_encode(file_get_contents($laluan));
        };
        $tandatanganMasjid = $tandatanganPegawai($application->masjidConfirmation);
        $tandatanganZon    = $tandatanganPegawai($application->zonConfirmation);
        $tandatanganJawi   = $tandatanganPegawai($application->jawiConfirmation);

        $pdfContent = app(PermohonanPdfBuilder::class)->build(
            $application,
            $jataBase64,
            $tandatanganMasjid,
            $tandatanganZon,
            $tandatanganJawi
        );

        $fileName = 'Borang_Permohonan_' . str_replace('/', '_', $application->reference_no) . '.pdf';

        return response($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }


    /**
     * ============================================================
     * 3. SAHKAN / TOLAK MINIT MESYUARAT
     * ============================================================
     */
    public function sahkanMinit(Request $request, $minitId)
    {
        $request->validate([
            'status_pengesahan' => 'required|in:DISAHKAN,DITOLAK',
            'catatan'           => 'required|string',
        ]);


        /*
        |--------------------------------------------------------------------------
        | DAPATKAN MINIT
        |--------------------------------------------------------------------------
        */

        $minit = ApplicationMeetingMinutes::findOrFail($minitId);


        /*
        |--------------------------------------------------------------------------
        | DAPATKAN PERMOHONAN
        |--------------------------------------------------------------------------
        */

        $application = $minit->application;


        /*
        |--------------------------------------------------------------------------
        | CATATAN
        |--------------------------------------------------------------------------
        |
        | Catatan ini datang terus daripada pilihan Pentadbir JAWI
        | melalui SweetAlert.
        |
        */

        $catatan = trim($request->catatan);


        /*
        |--------------------------------------------------------------------------
        | KEMASKINI STATUS MINIT
        |--------------------------------------------------------------------------
        */

        $minit->status_pengesahan = $request->status_pengesahan;
        $minit->catatan_semakan   = $catatan;
        $minit->tarikh_disahkan   = now();

        $minit->save();


        /*
        |--------------------------------------------------------------------------
        | HANTAR EMAIL JIKA MINIT DITOLAK
        |--------------------------------------------------------------------------
        |
        | TO  : Pemohon
        | CC  : Pentadbir Sistem
        |
        */

        if (
            $request->status_pengesahan === 'DITOLAK'
            && $application
            && !empty($application->pemohon_email)
        ) {

            /*
            |--------------------------------------------------------------------------
            | EMAIL PEMOHON
            |--------------------------------------------------------------------------
            */

            $pemohonEmail = null;

            if (
                filter_var(
                    $application->pemohon_email,
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                $pemohonEmail = $application->pemohon_email;
            }


            /*
            |--------------------------------------------------------------------------
            | DAPATKAN EMAIL PENTADBIR SISTEM
            |--------------------------------------------------------------------------
            */

            $adminEmails = User::whereHas('roles', function ($query) {

                $query->where('slug', 'admin');

            })
                ->where('is_active', true)
                ->whereNotNull('email')
                ->pluck('email')
                ->filter(function ($email) {

                    return filter_var(
                        $email,
                        FILTER_VALIDATE_EMAIL
                    );

                })
                ->unique()
                ->values()
                ->toArray();


            /*
            |--------------------------------------------------------------------------
            | ELAKKAN EMAIL PEMOHON DARIPADA CC
            |--------------------------------------------------------------------------
            */

            $adminEmails = array_values(
                array_filter(
                    $adminEmails,
                    function ($email) use ($pemohonEmail) {

                        return strtolower($email)
                            !== strtolower($pemohonEmail);

                    }
                )
            );

            // dd([
            //     'pemohon' => $pemohonEmail,
            //     'admin_cc' => $adminEmails,
            // ]);


            /*
            |--------------------------------------------------------------------------
            | HANTAR EMAIL
            |--------------------------------------------------------------------------
            */

            if ($pemohonEmail) {

                Mail::to($pemohonEmail)
                    ->cc($adminEmails)
                    ->send(
                        new MinitMesyuaratDitolakMail(
                            $application,
                            $minit,
                            $catatan
                        )
                    );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | MESEJ
        |--------------------------------------------------------------------------
        */

        if ($request->status_pengesahan === 'DITOLAK') {

            $mesej =
                'Status minit mesyuarat ditukar kepada DITOLAK. '
                . 'E-mel pemakluman telah dihantar kepada pemohon '
                . 'dan CC kepada Pentadbir Sistem.';

        } else {

            $mesej =
                'Status minit mesyuarat telah dikemaskini kepada DISAHKAN.';
        }


        return back()->with('success', $mesej);
    }


    /**
     * ============================================================
     * SEMAKAN & PENGESAHAN MAKLUMAT PERMOHONAN + DOKUMEN SOKONGAN
     * ============================================================
     */
    public function semakDokumen(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || !$user->hasAnyRole(['jawi', 'admin', 'pentadbir jawi', 'pentadbir sistem'])) {
            abort(403, 'Anda tidak mempunyai peranan sebagai Pentadbir JAWI.');
        }

        $application = Application::with(['documents', 'masjidConfirmation', 'jawiConfirmation', 'zonConfirmation'])->findOrFail($id);

        if ($application->masjidConfirmation?->status !== 'APPROVED') {
            return back()->with('error', 'Semakan JAWI hanya boleh dilakukan selepas Pentadbir Masjid Kariah mengesahkan dan menyokong permohonan ini.');
        }

        if (
            $application->zonConfirmation?->status === 'APPROVED'
            || ($application->zonConfirmation?->status === 'REJECTED' && $application->status !== 'PENDING')
        ) {
            return back()->with('error', 'Keputusan akhir bagi permohonan ini telah dibuat dan dikunci.');
        }

        if ($application->jawiConfirmation?->status === 'APPROVED') {
            return back()->with('error', 'Semakan maklumat & dokumen bagi permohonan ini telah disahkan dan dikunci.');
        }

        if ($application->jawiConfirmation?->status === 'REJECTED' && $application->status !== 'PENDING') {
            return back()->with('error', 'Permohonan ini telah dipulangkan kepada pemohon untuk pembetulan dan sedang menunggu penghantaran semula.');
        }

        $data = $request->validate([
            'keputusan'           => ['required', 'in:APPROVED,REJECTED'],
            'catatan_jawi'        => ['required_if:keputusan,REJECTED', 'nullable', 'string', 'max:1000'],
            'dokumen_sah'         => ['nullable', 'array'],
            'dokumen_sah.*'       => ['integer'],
            'pengesahan_maklumat' => ['required_if:keputusan,APPROVED', 'accepted_if:keputusan,APPROVED'],
        ], [
            'keputusan.required'           => 'Sila pilih keputusan semakan.',
            'catatan_jawi.required_if'     => 'Sila nyatakan sebab / catatan penolakan permohonan.',
            'pengesahan_maklumat.*'        => 'Sila tandakan pengesahan bahawa maklumat permohonan dan dokumen sokongan telah disemak.',
        ]);

        $dokumenIds = $application->documents->pluck('id')->map(fn ($v) => (int) $v)->all();
        $dipilihIds = collect($data['dokumen_sah'] ?? [])->map(fn ($v) => (int) $v)->intersect($dokumenIds)->values()->all();

        if ($data['keputusan'] === 'APPROVED' && !empty($dokumenIds) && count($dipilihIds) < count($dokumenIds)) {
            return back()
                ->withInput()
                ->with('error', 'Sila semak dan tandakan kesemua dokumen sokongan yang dimuat naik sebelum mengesahkan.');
        }

        // Simpan status semakan bagi setiap dokumen sokongan
        foreach ($application->documents as $doc) {
            $sah = in_array((int) $doc->id, $dipilihIds, true);
            $doc->update([
                'is_disahkan'   => $sah,
                'disahkan_oleh' => $sah ? Auth::id() : null,
                'disahkan_at'   => $sah ? now() : null,
            ]);
        }

        $catatan = trim((string) ($data['catatan_jawi'] ?? ''));

        ApplicationConfirmation::updateOrCreate(
            ['application_id' => $application->id, 'peringkat' => 'JAWI'],
            [
                'status'       => $data['keputusan'],
                'confirmed_by' => Auth::id(),
                'catatan'      => $catatan,
                'confirmed_at' => now(),
            ]
        );

        if ($data['keputusan'] === 'APPROVED') {
            $application->update(['status' => 'PENDING']);

            return back()->with('success', 'Maklumat permohonan dan dokumen sokongan berjaya disahkan. Anda kini boleh menetapkan temujanji lawatan tapak.');
        }

        $application->update(['status' => 'REJECTED']);

        $adminEmails = User::whereHas('roles', fn ($q) => $q->where('slug', 'admin'))
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->toArray();

        $pemohonEmail = (!empty($application->pemohon_email) && filter_var($application->pemohon_email, FILTER_VALIDATE_EMAIL))
            ? $application->pemohon_email
            : null;

        $pembetulanUrl = Application::correctionSignedUrl($application->id);
        $application->load(['confirmations', 'jawiConfirmation', 'masjid']);

        try {
            if ($pemohonEmail) {
                $mail = Mail::to($pemohonEmail);
                if (!empty($adminEmails)) {
                    $mail->cc($adminEmails);
                }
                $mail->send(new PermohonanDitolakJawiMail($application, $pembetulanUrl));
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal hantar email JAWI Tolak: ' . $e->getMessage());
        }

        return back()->with('success', 'Permohonan telah dipulangkan kepada pemohon untuk pembetulan (Fasa 1) dan dimaklumkan melalui e-mel.');
    }

    /**
     * ============================================================
     * SAHKAN / TOLAK PERMOHONAN DI PERINGKAT JAWI
     * ============================================================
     */
    public function sahkan(Request $request, $id)
    {
        $status = $request->input('status_jawi') ?? $request->input('status');

        if (!in_array($status, ['APPROVED', 'REJECTED'])) {
            return back()->with('error', 'Sila pilih keputusan JAWI terlebih dahulu (LULUS / SAHKAN atau TOLAK PERMOHONAN).');
        }

        $user = Auth::user();

        if (!$user) {
            abort(403, 'Anda perlu log masuk untuk membuat pengesahan.');
        }

        if (!$user->hasAnyRole(['jawi', 'admin', 'pentadbir jawi', 'pentadbir sistem'])) {
            abort(403, 'Anda tidak mempunyai peranan sebagai Pentadbir JAWI.');
        }

        $application = Application::findOrFail($id);

        $confirmation = ApplicationConfirmation::where('application_id', $application->id)
            ->where('peringkat', 'JAWI')
            ->first();

        if (!$confirmation) {
            $confirmation = new ApplicationConfirmation([
                'application_id' => $application->id,
                'peringkat'      => 'JAWI',
            ]);
        }

        $confirmation->status       = $status;
        $confirmation->confirmed_by = Auth::id();
        $confirmation->catatan      = $request->catatan_jawi;
        $confirmation->confirmed_at = now();
        $confirmation->save();

        if ($status === 'APPROVED') {
            $application->update(['status' => 'PENDING']);
        } else {
            $application->update(['status' => 'REJECTED']);
        }

        /*
        |--------------------------------------------------------------------------
        | EMAIL PENTADBIR SISTEM & PEMOHON & ZON
        |--------------------------------------------------------------------------
        */
        $adminEmails = User::whereHas('roles', function ($query) {
            $query->where('slug', 'admin');
        })
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->filter(fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()->values()->toArray();

        $pemohonEmail = (!empty($application->pemohon_email) && filter_var($application->pemohon_email, FILTER_VALIDATE_EMAIL))
            ? $application->pemohon_email : null;

        if ($status === 'APPROVED') {
            // Langkah seterusnya: temujanji lawatan tapak & keputusan akhir oleh Pentadbir JAWI.
            $mesej = 'Permohonan telah disahkan di peringkat JAWI. Sila tetapkan temujanji lawatan tapak dan buat keputusan akhir selepas lawatan.';
        } else {
            $subject = 'Permohonan Ditolak di Peringkat JAWI - ' . $application->reference_no;
            try {
                if ($pemohonEmail) {
                    $mail = Mail::to($pemohonEmail);
                    if (!empty($adminEmails)) { $mail->cc($adminEmails); }
                    $mail->send(new PermohonanDitolakJawiMail($application));
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Gagal hantar email JAWI Tolak: ' . $e->getMessage());
            }

            $mesej = 'Permohonan telah ditolak di peringkat JAWI. E-mel pemakluman telah dihantar kepada pemohon dan CC kepada Pentadbir Sistem.';
        }

        return back()->with('success', $mesej);
    }


    /**
     * ============================================================
     * 4. KEPUTUSAN PENTADBIR JAWI
     * ============================================================
     */
    public function updateStatus(Request $request, $id)
    {
        $status = $request->input('status_jawi') ?? $request->input('status');

        if (!in_array($status, ['APPROVED', 'REJECTED'])) {
            return back()->with(
                'error',
                'Sila pilih keputusan JAWI terlebih dahulu (LULUS / SAHKAN atau TOLAK PERMOHONAN).'
            );
        }

        $application = Application::with([
            'meetingMinutes',
            'jawiConfirmation',
        ])->findOrFail($id);





        /*
        |--------------------------------------------------------------------------
        | KEMASKINI PENGESAHAN JAWI
        |--------------------------------------------------------------------------
        */

        $confirmation = $application->jawiConfirmation;

        if ($confirmation && in_array($confirmation->status, ['APPROVED', 'REJECTED'])) {
            return back()->with(
                'error',
                'Permohonan ini telah disahkan dan dikunci. Keputusan tidak boleh diubah semula.'
            );
        }

        if (!$confirmation) {
            $confirmation = $application->confirmations()->create([
                'peringkat' => 'JAWI',
            ]);
        }

        $confirmation->status = $status;
        $confirmation->catatan = $request->catatan_jawi;
        $confirmation->confirmed_at = now();

        if (auth()->check()) {
            $confirmation->confirmed_by = auth()->id();
        }

        $confirmation->save();


        /*
        |--------------------------------------------------------------------------
        | KEMASKINI STATUS UTAMA APPLICATION
        |--------------------------------------------------------------------------
        */

        if ($status === 'REJECTED') {
            $application->status = 'REJECTED';
        } elseif ($status === 'APPROVED') {
            $application->status = 'PENDING';
        }

        $application->save();


        return redirect()
            ->route('admin.jawi.pengesahan.show', $application->id)
            ->with(
                'success',
                'Keputusan Pentadbir JAWI berjaya disimpan.'
            );
    }


    /**
     * ============================================================
     * 5. UPLOAD MINIT MESYUARAT
     * ============================================================
     */
    public function uploadMinit(Request $request)
    {
        $request->validate([
            'application_id' => 'required|exists:applications,id',
            'fail_minit'     => 'required|file|mimes:pdf|max:5000',
        ]);


        if ($request->hasFile('fail_minit')) {

            $path = $request
                ->file('fail_minit')
                ->store('dokumen_surau', 'public');


            \App\Models\ApplicationDocument::updateOrCreate(
                [
                    'application_id' => $request->application_id,
                    'jenis_dokumen'  => 'MINIT_MESYUARAT',
                ],
                [
                    'fail_path'      => $path,
                    'fail_nama_asal' => $request->file('fail_minit')->getClientOriginalName(),
                ]
            );
        }


        return back()->with(
            'success',
            'Minit mesyuarat berjaya dimuat naik.'
        );
    }


    /**
     * ============================================================
     * 5B. KEPUTUSAN AKHIR SELEPAS LAWATAN TAPAK (oleh Pentadbir JAWI)
     * ============================================================
     *
     * Menggantikan peranan Pentadbir Zon: selepas lawatan tapak,
     * Pentadbir JAWI terus meluluskan / menolak permohonan.
     *
     * - Rekod pengesahan peringkat JAWI disimpan bersama keputusan.
     * - Minit mesyuarat yang masih dalam semakan disahkan sekali
     *   (langkah Sahkan Minit tidak lagi dipaparkan kepada JAWI).
     * - Tindakan kelulusan (daftar pengguna, e-mel) dilaksanakan oleh
     *   AdminPermohonanController::updateStatus supaya logik kekal satu.
     */
    public function keputusanAkhir(Request $request, $id)
    {
        $application = Application::with(['appointments', 'meetingMinutes', 'jawiConfirmation', 'zonConfirmation', 'surau'])->findOrFail($id);

        if ($application->jawiConfirmation?->status !== 'APPROVED') {
            return back()->with('error', 'Sila semak dan sahkan Maklumat Permohonan & Dokumen Sokongan terlebih dahulu.');
        }

        $perluNoRujukan = !$application->isRevision() && empty($application->surau?->no_rujukan_jawi);

        $rules = [
            'status'             => 'required|in:APPROVED,REJECTED',
            'catatan_zon'        => ['required_if:status,REJECTED', 'nullable', 'string', 'max:2000'],
            'pengesahan_lawatan' => 'required_if:status,APPROVED|accepted_if:status,APPROVED',
        ];

        if ($request->input('status') === 'APPROVED' && $perluNoRujukan) {
            $rules['no_rujukan_jawi'] = ['required', 'string', 'max:100', 'unique:suraus,no_rujukan_jawi'];
        } else {
            $rules['no_rujukan_jawi'] = ['nullable', 'string', 'max:100'];
        }

        $request->validate($rules, [
            'catatan_zon.required_if'  => 'Sila nyatakan sebab / perkara yang perlu dibetulkan sebelum memulangkan permohonan.',
            'pengesahan_lawatan.*'     => 'Sila sahkan bahawa lawatan tapak telah selesai dijalankan.',
            'no_rujukan_jawi.required' => 'No. pendaftaran / rujukan JAWI wajib diisi bagi kelulusan pendaftaran surau baharu.',
            'no_rujukan_jawi.unique'   => 'No. pendaftaran / rujukan JAWI ini telah digunakan oleh surau lain.',
        ]);

        if ($application->zonConfirmation?->status === 'APPROVED') {
            return back()->with('error', 'Keputusan akhir bagi permohonan ini telah diluluskan dan dikunci.');
        }

        if ($application->zonConfirmation?->status === 'REJECTED' && $application->status !== 'PENDING') {
            return back()->with('error', 'Permohonan ini telah dipulangkan kepada pemohon untuk pembetulan dan sedang menunggu penghantaran semula.');
        }

        if ($application->appointments->isEmpty()) {
            return back()->with('error', 'Sila tetapkan temujanji lawatan tapak terlebih dahulu.');
        }

        // Logik kelulusan sedia ada (rekod ZON, status permohonan, daftar pengguna, e-mel)
        app(\App\Http\Controllers\AdminPermohonanController::class)->updateStatus($request, $id);

        // Mesej kejayaan / ralat telah di-flash; kekal di halaman JAWI
        return redirect()->route('admin.jawi.pengesahan.show', $id);
    }


    /**
     * ============================================================
     * 6. TETAPKAN / KEMASKINI TEMUJANJI LAWATAN TAPAK
     * ============================================================
     */
    public function tetapkanTemujanji(Request $request, $id)
    {
        $request->validate([
            'tarikh_temujanji' => 'required|date',
            'masa_temujanji'   => 'required',
            'tempat_temujanji' => 'required|string|max:255',
            'catatan'          => 'nullable|string|max:1000',
        ]);

        $application = Application::with(['jawiConfirmation', 'zonConfirmation', 'appointment'])->findOrFail($id);

        if ($application->jawiConfirmation?->status !== 'APPROVED') {
            return back()->with(
                'error',
                'Sila semak dan sahkan Maklumat Permohonan & Dokumen Sokongan terlebih dahulu sebelum menetapkan temujanji lawatan tapak.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | SEMAKAN PENGESAHAN ZON
        |--------------------------------------------------------------------------
        | Selagi keputusan akhir belum dibuat (APPROVED / REJECTED),
        | pentadbir JAWI boleh menetapkan/kemaskini temujanji baru.
        |
        */
        $zonConfirmation = $application->zonConfirmation;
        if (
            $zonConfirmation
            && (
                $zonConfirmation->status === 'APPROVED'
                || ($zonConfirmation->status === 'REJECTED' && $application->status !== 'PENDING')
            )
        ) {
            return back()->with(
                'error',
                'Temujanji tidak boleh diubah buat masa ini kerana keputusan akhir telah dibuat atau sedang menunggu pembetulan pemohon.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN TEMUJANJI BAHARU (REKOD BAHARU)
        |--------------------------------------------------------------------------
        */
        $appointment = ApplicationAppointment::create([
            'application_id'   => $application->id,
            'tarikh_temujanji' => $request->tarikh_temujanji,
            'masa_temujanji'   => $request->masa_temujanji,
            'tempat'           => $request->tempat_temujanji,
            'catatan'          => $request->catatan,
            'ditetapkan_oleh'  => Auth::id(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | HANTAR EMAIL PEMAKLUMAN TEMUJANJI
        |--------------------------------------------------------------------------
        | TO : Pemohon
        | CC : Pentadbir Sistem & Pentadbir JAWI
        |
        */
        $pemohonEmail = (!empty($application->pemohon_email) && filter_var($application->pemohon_email, FILTER_VALIDATE_EMAIL))
            ? $application->pemohon_email : null;

        $toEmails = $pemohonEmail ? [$pemohonEmail] : [];

        $adminEmails = User::whereHas('roles', function ($q) {
            $q->where('slug', 'admin');
        })
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()->values()->toArray();

        $jawiEmails = User::whereHas('roles', function ($q) {
            $q->where('slug', 'jawi');
        })
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()->values()->toArray();

        if (Auth::check() && filter_var(Auth::user()->email, FILTER_VALIDATE_EMAIL)) {
            $jawiEmails[] = Auth::user()->email;
        }

        $ccEmails = array_values(array_diff(array_unique(array_filter(array_merge(
            $adminEmails,
            $jawiEmails
        ))), $toEmails));

        try {
            if (!empty($toEmails)) {
                $mail = Mail::to($toEmails);
                if (!empty($ccEmails)) {
                    $mail->cc($ccEmails);
                }
                $mail->send(new TemujanjiLawatanTapakMail($application, $appointment));
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal hantar email Temujanji: ' . $e->getMessage());
        }

        return back()->with(
            'success',
            'Temujanji lawatan tapak telah berjaya ditetapkan! E-mel pemakluman telah dihantar kepada Pemohon, Pentadbir Sistem, dan Pentadbir JAWI.'
        );
    }
}