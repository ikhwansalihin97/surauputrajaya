<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationMeetingMinutes;
use App\Models\ApplicationAppointment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    /**
     * Dashboard utama berdasarkan role aktif pengguna.
     */
    public function index()
    {
        $user = auth()->user();

        if ($user && !$user->is_active) {
            auth()->logout();
            if (request()->hasSession()) {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Akaun anda telah dinyahaktifkan atau akses anda telah ditarik balik.',
            ]);
        }

        // Serah tugas Pentadbir Surau yang menunggu: bawa calon ke halaman terima/tolak
        // (sentiasa jika tiada peranan; sekali bagi setiap sesi log masuk jika sudah ada peranan)
        $adaSerahTugas = \App\Models\SurauPertukaranPentadbir::where('kepada_user_id', $user->id)->aktif()->exists();
        if ($adaSerahTugas && ($user->roles->isEmpty() || !session('serah_tugas_dimaklum'))) {
            return redirect()->route('pertukaran-pentadbir.index');
        }

        /*
        |--------------------------------------------------------------------------
        | Dapatkan Role Aktif
        |--------------------------------------------------------------------------
        */

        $defaultRole = $user->roles->first()?->slug ?? 'surau';
        $activeRole = session('active_role', $defaultRole);

        // Peranan aktif yang tidak lagi dimiliki (cth. peranan Pentadbir Zon yang telah dibuang)
        if (!$user->roles->contains('slug', $activeRole)) {
            $activeRole = $defaultRole;
            session(['active_role' => $activeRole]);
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard Mengikut Role
        |--------------------------------------------------------------------------
        */

        switch ($activeRole) {

            
            /*
            |--------------------------------------------------------------------------
            | ADMIN SISTEM
            |--------------------------------------------------------------------------
            */

            case 'admin':

                $totalUsers = \App\Models\User::count();
                $activeUsers = \App\Models\User::where('is_active', true)->count();
                $inactiveUsers = $totalUsers - $activeUsers;

                // Pengguna dengan 2FA aktif & tandatangan
                $usersWith2fa = \App\Models\User::where('google2fa_enabled', true)->count();
                $usersWithout2fa = \App\Models\User::where('is_active', true)->where('google2fa_enabled', false)->count();
                $usersWithTandatangan = \App\Models\User::whereNotNull('tandatangan_path')->count();

                $totalSurau = \App\Models\Surau::count();
                $totalMasjids = \App\Models\Masjid::count();
                $totalAgencies = \App\Models\Agency::count();
                $totalDepartments = \App\Models\Department::count();
                $totalApplications = Application::count();
                $failedEmailsCount = \App\Models\EmailLog::where('status', 'FAILED')->count();

                $totalAuditLogs = class_exists(\Spatie\Activitylog\Models\Activity::class)
                    ? \Spatie\Activitylog\Models\Activity::count()
                    : 0;

                $rolesWithCount = \App\Models\Role::withCount('users')->get();

                // Ringkasan Status Permohonan Penubuhan / Pengurusan
                $applicationStatusCounts = [
                    'pending' => Application::where('status', 'PENDING')->count(),
                    'approved' => Application::whereIn('status', ['APPROVED', 'PENDING_ZON'])->count(),
                    'rejected' => Application::where('status', 'REJECTED')->count(),
                ];

                // Statistik Modul Kewangan & AGM Pentadbiran
                $tahunSemasa = (int) date('Y');
                $totalPenyataTahunan = \App\Models\SurauKewanganV2PenyataTahunan::where('tahun', $tahunSemasa)->count();
                $penyataLulusAudit = \App\Models\SurauKewanganV2PenyataTahunan::where('tahun', $tahunSemasa)
                    ->where('status_keseluruhan', 'LULUS_AUDIT')
                    ->count();
                $penyataMenungguAudit = \App\Models\SurauKewanganV2PenyataTahunan::where('tahun', $tahunSemasa)
                    ->whereIn('status_keseluruhan', ['MENUNGGU_AUDIT', 'MENUNGGU_PENGERUSI'])
                    ->count();

                $monthlyApplications = Application::selectRaw('MONTH(created_at) as month, COUNT(*) as total')
                    ->whereYear('created_at', now()->year)
                    ->groupByRaw('MONTH(created_at)')
                    ->orderByRaw('MONTH(created_at)')
                    ->pluck('total', 'month');

                $monthlyApplicationsSeries = [];
                for ($m = 1; $m <= 12; $m++) {
                    $monthlyApplicationsSeries[] = (int) ($monthlyApplications[$m] ?? 0);
                }

                // Statistik Penghantaran E-Mel Bulanan (Tahun Semasa)
                $emailMonthlyRaw = \App\Models\EmailLog::selectRaw("MONTH(created_at) as month, status, COUNT(*) as total")
                    ->whereYear('created_at', $tahunSemasa)
                    ->groupByRaw('MONTH(created_at), status')
                    ->get();

                $emailMonthlySent = array_fill(0, 12, 0);
                $emailMonthlyFailed = array_fill(0, 12, 0);
                foreach ($emailMonthlyRaw as $row) {
                    $idx = ((int) $row->month) - 1;
                    if ($idx >= 0 && $idx < 12) {
                        if (strtoupper((string) $row->status) === 'FAILED') {
                            $emailMonthlyFailed[$idx] += (int) $row->total;
                        } else {
                            $emailMonthlySent[$idx] += (int) $row->total;
                        }
                    }
                }
                $sentEmailsYear = array_sum($emailMonthlySent);
                $failedEmailsYear = array_sum($emailMonthlyFailed);
                $totalEmailsYear = $sentEmailsYear + $failedEmailsYear;

                // Statistik Pematuhan 2FA Mengikut Peranan (Pengguna Aktif)
                $roleSecurityStats = \App\Models\Role::withCount([
                    'users as active_with_2fa_count' => fn ($q) => $q->where('is_active', true)->where('google2fa_enabled', true),
                    'users as active_without_2fa_count' => fn ($q) => $q->where('is_active', true)->where('google2fa_enabled', false),
                ])->get();

                $recentApplications = Application::with('masjid')
                    ->latest()
                    ->take(5)
                    ->get();

                $recentAuditLogs = class_exists(\Spatie\Activitylog\Models\Activity::class)
                    ? \Spatie\Activitylog\Models\Activity::with('causer')
                        ->latest()
                        ->take(7)
                        ->get()
                    : collect();

                // 5 Pengguna yang Baru Didaftarkan
                $recentUsers = \App\Models\User::with('roles')
                    ->latest()
                    ->take(5)
                    ->get();

                return view(
                    'dashboard.admin',
                    compact(
                        'totalUsers',
                        'activeUsers',
                        'inactiveUsers',
                        'usersWith2fa',
                        'usersWithout2fa',
                        'usersWithTandatangan',
                        'totalSurau',
                        'totalMasjids',
                        'totalAgencies',
                        'totalDepartments',
                        'totalApplications',
                        'failedEmailsCount',
                        'totalAuditLogs',
                        'rolesWithCount',
                        'recentApplications',
                        'recentAuditLogs',
                        'recentUsers',
                        'applicationStatusCounts',
                        'monthlyApplications',
                        'monthlyApplicationsSeries',
                        'emailMonthlySent',
                        'emailMonthlyFailed',
                        'sentEmailsYear',
                        'failedEmailsYear',
                        'totalEmailsYear',
                        'roleSecurityStats',
                        'tahunSemasa',
                        'totalPenyataTahunan',
                        'penyataLulusAudit',
                        'penyataMenungguAudit'
                    )
                );


            /*
            |--------------------------------------------------------------------------
            | ADMIN JAWI
            |--------------------------------------------------------------------------
            */

            case 'jawi':

                $totalPermohonan = Application::count();

                $permohonanPending = Application::where(
                    'status',
                    'PENDING'
                )->count();

                $permohonanLulus = Application::whereIn(
                    'status',
                    ['APPROVED', 'PENDING_ZON']
                )->count();

                $permohonanTolak = Application::where(
                    'status',
                    'REJECTED'
                )->count();


                /*
                |--------------------------------------------------------------------------
                | Statistik Minit Mesyuarat (AGM)
                |--------------------------------------------------------------------------
                */

                $minitPending = 0;
                $minitDisahkan = 0;
                $minitDitolak = 0;
                $totalMinit = 0;

                if (\Illuminate\Support\Facades\Schema::hasTable('application_meeting_minutes')) {
                    $minitPending = ApplicationMeetingMinutes::where(
                        'status_pengesahan',
                        'DALAM_SEMAKAN'
                    )->count();

                    $minitDisahkan = ApplicationMeetingMinutes::where(
                        'status_pengesahan',
                        'DISAHKAN'
                    )->count();

                    $minitDitolak = ApplicationMeetingMinutes::where(
                        'status_pengesahan',
                        'DITOLAK'
                    )->count();

                    $totalMinit = ApplicationMeetingMinutes::count();
                }


                /*
                |--------------------------------------------------------------------------
                | Statistik Temujanji Lawatan Tapak
                |--------------------------------------------------------------------------
                */

                $totalAppointments = ApplicationAppointment::count();

                $upcomingAppointments = ApplicationAppointment::with([
                    'application',
                    'ditetapkanOleh'
                ])
                    ->whereHas('application', function ($q) {
                        $q->whereNotIn('status', ['APPROVED', 'REJECTED']);
                    })
                    ->whereDate('tarikh_temujanji', '>=', now()->toDateString())
                    ->orderBy('tarikh_temujanji')
                    ->orderBy('masa_temujanji')
                    ->take(5)
                    ->get();


                /*
                |--------------------------------------------------------------------------
                | Carta 1: Trend Permohonan Bulanan Tahun Semasa (12 Bulan)
                |--------------------------------------------------------------------------
                */

                $monthlyApplicationsRaw = Application::selectRaw(
                    'MONTH(created_at) as month, COUNT(*) as total'
                )
                    ->whereYear('created_at', now()->year)
                    ->groupByRaw('MONTH(created_at)')
                    ->orderByRaw('MONTH(created_at)')
                    ->pluck('total', 'month')
                    ->toArray();

                $monthlyApplications = [];
                for ($m = 1; $m <= 12; $m++) {
                    $monthlyApplications[] = $monthlyApplicationsRaw[$m] ?? 0;
                }


                /*
                |--------------------------------------------------------------------------
                | Carta 2: Pecahan Mengikut Kategori Surau
                |--------------------------------------------------------------------------
                */

                $kategoriSurauCounts = Application::selectRaw(
                    'COALESCE(NULLIF(kategori_surau, ""), "Tidak Dinyatakan") as kategori, COUNT(*) as total'
                )
                    ->groupBy('kategori')
                    ->orderByDesc('total')
                    ->pluck('total', 'kategori');


                /*
                |--------------------------------------------------------------------------
                | Carta 3: Taraf Tapak Tanah Surau
                |--------------------------------------------------------------------------
                */

                $tarafTapakCounts = Application::selectRaw(
                    'COALESCE(NULLIF(taraf_tapak, ""), "Lain-lain") as taraf, COUNT(*) as total'
                )
                    ->groupBy('taraf')
                    ->orderByDesc('total')
                    ->pluck('total', 'taraf');


                /*
                |--------------------------------------------------------------------------
                | Carta 4: Saluran Peringkat Aliran Kerja (Workflow Pipeline)
                |--------------------------------------------------------------------------
                | Aliran Permohonan Baharu:
                | Fasa 1: Semakan JAWI (Dokumen & Kariah) -> Fasa 2: Sokongan Masjid -> Fasa 3: Lawatan & Pengesahan JAWI -> Fasa 4: Selesai Lulus
                */

                // Fasa 1: Menunggu semakan awal JAWI (Permohonan Baharu belum disahkan JAWI Fasa 1)
                $stageJawi = Application::where(function ($j) {
                    $j->whereNull('jenis')->orWhere('jenis', '!=', 'KEMASKINI');
                })
                    ->whereDoesntHave('confirmations', function ($q) {
                        $q->where('peringkat', 'JAWI')->where('status', 'APPROVED');
                    })
                    ->whereNotIn('status', ['REJECTED', 'APPROVED'])
                    ->count();

                // Fasa 2: Menunggu sokongan Pentadbir Masjid
                // (Permohonan Baharu sudah disahkan JAWI Fasa 1 tetapi belum disokong Masjid, atau Kemaskini belum disokong Masjid)
                $stageMasjid = Application::whereNotIn('status', ['REJECTED', 'APPROVED'])
                    ->whereDoesntHave('confirmations', function ($q) {
                        $q->where('peringkat', 'MASJID')->where('status', 'APPROVED');
                    })
                    ->where(function ($sub) {
                        $sub->where('jenis', 'KEMASKINI')
                            ->orWhereHas('confirmations', function ($q) {
                                $q->where('peringkat', 'JAWI')->where('status', 'APPROVED');
                            });
                    })
                    ->count();

                // Fasa 3: Sudah disokong Masjid, menunggu temujanji / hasil lawatan & pengesahan akhir JAWI
                $stageLawatan = Application::whereHas('confirmations', function ($q) {
                    $q->where('peringkat', 'MASJID')->where('status', 'APPROVED');
                })
                    ->whereNotIn('status', ['REJECTED', 'APPROVED'])
                    ->count();

                $stageCompleted = Application::where('status', 'APPROVED')->count();

                $workflowStages = [
                    'jawi'      => $stageJawi,
                    'masjid'    => $stageMasjid,
                    'lawatan'   => $stageLawatan,
                    'completed' => $stageCompleted,
                ];


                /*
                |--------------------------------------------------------------------------
                | Permohonan Terkini
                |--------------------------------------------------------------------------
                */

                $senaraiPermohonanTerkini = Application::with([
                    'meetingMinutes',
                    'masjidConfirmation',
                    'jawiConfirmation',
                    'zonConfirmation',
                    'masjid',
                    'appointment'
                ])
                    ->latest()
                    ->take(8)
                    ->get();

                /*
                |--------------------------------------------------------------------------
                | SENARAI TINDAKAN PENTING PENTADBIR JAWI
                |--------------------------------------------------------------------------
                */
                $tindakanPentingJawi = collect();

                // 1. Pengesahan Mesyuarat Agung Tahunan (AGM) Surau yang Menunggu Kelulusan JAWI
                $agmMenungguList = \App\Models\SurauAgmMesyuarat::with(['sesi.surau'])
                    ->where('status_pengesahan', 'MENUNGGU')
                    ->orderBy('dihantar_pengesahan_at')
                    ->get();

                foreach ($agmMenungguList as $agm) {
                    $namaSurau = $agm->sesi?->surau?->nama_surau ?? 'Surau';
                    $labelMesyuarat = $agm->isBawaKeHadapan()
                        ? 'Pendaftaran AJK Penggal Semasa (Sesi ' . ($agm->sesi?->label ?? '-') . ')'
                        : 'Mesyuarat Bil. ' . $agm->bilangan . ' (' . $agm->tahun . ')';
                    $tarikhHantar = $agm->dihantar_pengesahan_at ? $agm->dihantar_pengesahan_at->format('d/m/Y h:i A') : '-';

                    $tindakanPentingJawi->push([
                        'kategori' => 'PENGESAHAN_AGM',
                        'tahap' => 'warning',
                        'ikon' => $agm->isBawaKeHadapan() ? 'fa-users-gear' : 'fa-stamp',
                        'tajuk' => ($agm->isBawaKeHadapan() ? 'Pengesahan AJK Sedia Ada: ' : 'Pengesahan Keputusan AGM: ') . $namaSurau,
                        'penerangan' => $agm->isBawaKeHadapan()
                            ? $namaSurau . ' (Surau Sedia Ada) telah menghantar ' . $labelMesyuarat . ' beserta Salinan Surat Pentauliahan pada ' . $tarikhHantar . ' untuk pengesahan JAWI.'
                            : $namaSurau . ' telah menghantar keputusan ' . $labelMesyuarat . ' pada ' . $tarikhHantar . '. Semakan minit, senarai AJK / laporan kewangan diaudit diperlukan untuk kelulusan JAWI.',
                        'badge' => 'Menunggu Pengesahan',
                        'badge_class' => 'bg-warning text-dark',
                        'pautan' => route('admin.jawi.agm.show', $agm),
                        'label_butang' => $agm->isBawaKeHadapan() ? 'Semak AJK Sedia Ada' : 'Semak Keputusan AGM',
                    ]);
                }

                // 2. Permohonan Pendaftaran Surau Menunggu Tindakan JAWI
                //    - Permohonan Baharu: menunggu semakan awal (Fasa 1) ATAU sudah disokong Masjid (Fasa 2 & 3)
                //    - Permohonan Kemaskini: sudah disokong Masjid
                $permohonanMenungguJawi = Application::with(['masjid', 'appointment', 'masjidConfirmation', 'jawiConfirmation', 'zonConfirmation'])
                    ->whereNotIn('status', ['REJECTED', 'APPROVED'])
                    ->where(function ($sub) {
                        $sub->where(function ($baru) {
                            $baru->where(function ($j) {
                                $j->whereNull('jenis')->orWhere('jenis', '!=', 'KEMASKINI');
                            })->where(function ($stage) {
                                $stage->whereDoesntHave('confirmations', fn ($q) => $q->where('peringkat', 'JAWI')->where('status', 'APPROVED'))
                                    ->orWhereHas('confirmations', fn ($q) => $q->where('peringkat', 'MASJID')->where('status', 'APPROVED'));
                            });
                        })->orWhere(function ($rev) {
                            $rev->where('jenis', 'KEMASKINI')
                                ->whereHas('confirmations', fn ($q) => $q->where('peringkat', 'MASJID')->where('status', 'APPROVED'));
                        });
                    })
                    ->get();

                foreach ($permohonanMenungguJawi as $appJawi) {
                    $adaTemujanji = $appJawi->appointment !== null;
                    $jawiFasa1Lulus = $appJawi->jawiConfirmation?->status === 'APPROVED';
                    $masjidLulus = $appJawi->masjidConfirmation?->status === 'APPROVED';
                    $dihantarSemulaFasa1 = $appJawi->jawiConfirmation?->status === 'REJECTED';
                    $dihantarSemulaFasa3 = $appJawi->zonConfirmation?->status === 'REJECTED';

                    if ($dihantarSemulaFasa1) {
                        $tindakanPentingJawi->push([
                            'kategori' => 'PEMBETULAN_JAWI_FASA1',
                            'tahap' => 'primary',
                            'ikon' => 'fa-paper-plane',
                            'tajuk' => 'Semak Pembetulan Fasa 1: ' . $appJawi->nama_surau,
                            'penerangan' => 'Pemohon telah mengemaskini permohonan (No. Ruj: ' . $appJawi->reference_no . ') dan menghantarnya semula terus kepada JAWI untuk semakan maklumat, penetapan kariah & dokumen.',
                            'badge' => 'Dihantar Semula',
                            'badge_class' => 'bg-primary text-white',
                            'pautan' => route('admin.jawi.pengesahan.show', $appJawi->id),
                            'label_butang' => 'Semak Pembetulan',
                        ]);
                    } elseif (!$jawiFasa1Lulus) {
                        $tindakanPentingJawi->push([
                            'kategori' => 'SEMAKAN_AWAL_JAWI',
                            'tahap' => 'danger',
                            'ikon' => 'fa-file-signature',
                            'tajuk' => 'Semak Permohonan & Tetapkan Kariah: ' . $appJawi->nama_surau,
                            'penerangan' => 'Permohonan pendaftaran surau baharu (No. Ruj: ' . $appJawi->reference_no . ') telah diterima. Sila semak maklumat, dokumen sokongan dan tetapkan Kariah Masjid.',
                            'badge' => 'Semakan Awal JAWI',
                            'badge_class' => 'bg-danger text-white',
                            'pautan' => route('admin.jawi.pengesahan.show', $appJawi->id),
                            'label_butang' => 'Semak & Tetapkan Kariah',
                        ]);
                    } elseif ($dihantarSemulaFasa3 && $adaTemujanji) {
                        $tindakanPentingJawi->push([
                            'kategori' => 'PEMBETULAN_JAWI_FASA3',
                            'tahap' => 'primary',
                            'ikon' => 'fa-paper-plane',
                            'tajuk' => 'Semak Pembetulan Keputusan Akhir: ' . $appJawi->nama_surau,
                            'penerangan' => 'Pemohon telah mengemaskini permohonan (No. Ruj: ' . $appJawi->reference_no . ') selepas pemulangan Fasa 3 dan menghantarnya semula terus kepada JAWI.',
                            'badge' => 'Dihantar Semula',
                            'badge_class' => 'bg-primary text-white',
                            'pautan' => route('admin.jawi.pengesahan.show', $appJawi->id),
                            'label_butang' => 'Buat Keputusan Semula',
                        ]);
                    } elseif ($masjidLulus && !$adaTemujanji) {
                        $tindakanPentingJawi->push([
                            'kategori' => 'TEMUJANJI_LAWATAN',
                            'tahap' => 'danger',
                            'ikon' => 'fa-calendar-plus',
                            'tajuk' => 'Tetapkan Temujanji Lawatan Tapak: ' . $appJawi->nama_surau,
                            'penerangan' => 'Permohonan pendaftaran (No. Ruj: ' . $appJawi->reference_no . ') telah disokong oleh Pentadbir Masjid dan kini menunggu penetapan tarikh temujanji lawatan tapak oleh JAWI.',
                            'badge' => 'Perlu Tetapkan Temujanji',
                            'badge_class' => 'bg-danger text-white',
                            'pautan' => route('admin.jawi.pengesahan.show', $appJawi->id),
                            'label_butang' => 'Tetapkan Temujanji',
                        ]);
                    } elseif ($masjidLulus && $adaTemujanji) {
                        $tindakanPentingJawi->push([
                            'kategori' => 'KEPUTUSAN_PENDAFTARAN',
                            'tahap' => 'primary',
                            'ikon' => 'fa-file-circle-check',
                            'tajuk' => 'Hasil Lawatan & Pengesahan: ' . $appJawi->nama_surau,
                            'penerangan' => 'Temujanji lawatan tapak dijadualkan pada ' . ($appJawi->appointment->tarikh_temujanji ? \Carbon\Carbon::parse($appJawi->appointment->tarikh_temujanji)->format('d/m/Y') : '-') . '. Masukkan hasil lawatan dan sahkan permohonan pendaftaran.',
                            'badge' => 'Hasil Lawatan & Pengesahan',
                            'badge_class' => 'bg-primary text-white',
                            'pautan' => route('admin.jawi.pengesahan.show', $appJawi->id),
                            'label_butang' => 'Masukkan Hasil & Sahkan',
                        ]);
                    }
                }

                // 3. Minit Mesyuarat Pendaftaran (Lama/Statutori) Menunggu Semakan
                if (\Illuminate\Support\Facades\Schema::hasTable('application_meeting_minutes')) {
                    $minitMenungguList = ApplicationMeetingMinutes::with(['application'])
                        ->where('status_pengesahan', 'DALAM_SEMAKAN')
                        ->get();

                    foreach ($minitMenungguList as $minitStatutori) {
                        $tindakanPentingJawi->push([
                            'kategori' => 'MINIT_PENDAFTARAN',
                            'tahap' => 'info',
                            'ikon' => 'fa-file-pdf',
                            'tajuk' => 'Semakan Minit Mesyuarat: ' . ($minitStatutori->application?->nama_surau ?? 'Surau'),
                            'penerangan' => 'Dokumen fail minit mesyuarat tahun ' . $minitStatutori->tahun_minit . ' telah dimuat naik dan menunggu verifikasi pengesahan JAWI.',
                            'badge' => 'Semakan Minit',
                            'badge_class' => 'bg-info text-white',
                            'pautan' => route('admin.jawi.pengesahan.index'),
                            'label_butang' => 'Semak Minit',
                        ]);
                    }
                }

                // 4. Temujanji Hari Ini (hanya bagi permohonan yang belum diputuskan)
                $temujanjiHariIni = ApplicationAppointment::with(['application'])
                    ->whereHas('application', function ($q) {
                        $q->whereNotIn('status', ['APPROVED', 'REJECTED']);
                    })
                    ->whereDate('tarikh_temujanji', now()->toDateString())
                    ->get();

                foreach ($temujanjiHariIni as $tAppt) {
                    $tindakanPentingJawi->push([
                        'kategori' => 'LAWATAN_HARI_INI',
                        'tahap' => 'success',
                        'ikon' => 'fa-calendar-check',
                        'tajuk' => 'Lawatan Tapak Hari Ini: ' . ($tAppt->application?->nama_surau ?? 'Surau'),
                        'penerangan' => 'Temujanji lawatan tapak dijadualkan hari ini pada jam ' . ($tAppt->masa_temujanji ? \Carbon\Carbon::parse($tAppt->masa_temujanji)->format('h:i A') : 'N/A') . ' bertempat di ' . ($tAppt->tempat ?? 'Surau') . '.',
                        'badge' => 'Jadual Hari Ini',
                        'badge_class' => 'bg-success text-white',
                        'pautan' => route('admin.jawi.pengesahan.show', $tAppt->application_id),
                        'label_butang' => 'Lihat Butiran',
                    ]);
                }


                $permohonanPerluTindakanJawiCount = $permohonanMenungguJawi->count();
                $totalSurauBerdaftar = \App\Models\Surau::count();
                $totalAgmMenunggu = \App\Models\SurauAgmMesyuarat::where('status_pengesahan', 'MENUNGGU')->count();
                $totalAgmDisahkan = \App\Models\SurauAgmMesyuarat::where('status_pengesahan', 'DISAHKAN')->count();

                return view(
                    'dashboard.jawi',
                    compact(
                        'totalPermohonan',
                        'permohonanPending',
                        'permohonanPerluTindakanJawiCount',
                        'permohonanLulus',
                        'permohonanTolak',
                        'minitPending',
                        'minitDisahkan',
                        'minitDitolak',
                        'totalMinit',
                        'totalAppointments',
                        'upcomingAppointments',
                        'monthlyApplications',
                        'kategoriSurauCounts',
                        'tarafTapakCounts',
                        'workflowStages',
                        'senaraiPermohonanTerkini',
                        'tindakanPentingJawi',
                        'totalSurauBerdaftar',
                        'totalAgmMenunggu',
                        'totalAgmDisahkan'
                    )
                );


            /*
            |--------------------------------------------------------------------------
            | PENTADBIR MASJID
            |--------------------------------------------------------------------------
            |
            | Dashboard Masjid mempunyai controller sendiri:
            | MasjidDashboardController
            |
            */

            case 'masjid':

                return redirect()->route(
                    'admin.masjid.dashboard'
                );


            /*
            |--------------------------------------------------------------------------
            | PENTADBIR SURAU
            |--------------------------------------------------------------------------
            */

            case 'surau':
                // Semak peranan aktif dari session
                $activeRole = session('active_role');

                if ($activeRole === 'admin') {
                    // ------------------------------------------------------------------
                    // LOGIK UTAMA UNTUK ADMIN: Ambil SEMUA permohonan yang DAH LULUS
                    // ------------------------------------------------------------------
                    $applications = Application::with([
                        'confirmations', 'masjidConfirmation', 'zonConfirmation',
                        'jawiConfirmation', 'meetingMinutes', 'masjid', 'appointment'
                    ])
                    ->where('status', 'LULUS') // Tukar 'LULUS' mengikut nama status sebenar dalam DB
                    ->latest()
                    ->get();

                    $application = null;
                    $minitList = collect();

                    return view('dashboard.surau', compact('applications', 'application', 'minitList'));

                } else {
                    // ------------------------------------------------------------------
                    // LOGIK ASAL UNTUK USER SURAU: Ambil 1 permohonan milik mereka sahaja
                    // Utamakan rekod rasmi (LULUS terkini) yang ditadbir oleh pengguna ini,
                    // supaya permohonan kemaskini yang belum lulus tidak menggantikannya.
                    // ------------------------------------------------------------------
                    $relations = [
                        'confirmations', 'masjidConfirmation', 'zonConfirmation',
                        'jawiConfirmation', 'meetingMinutes', 'masjid', 'appointment'
                    ];

                    // Surau yang sedang dipilih (pengguna boleh mentadbir beberapa surau)
                    $surau = $user->activeSurau();

                    if ($surau) {
                        // Surau sedia ada (didaftar oleh JAWI) tidak mempunyai permohonan
                        $application = $surau->application_id
                            ? Application::find($surau->application_id)?->currentApproved()?->load($relations)
                            : null;
                    } else {
                        $application = Application::where('user_id', $user->id)
                            ->where('status', 'APPROVED')
                            ->orderByDesc('id')
                            ->get()
                            ->map(fn ($app) => $app->currentApproved())
                            ->first(fn ($current) => $current && (int) $current->user_id === (int) $user->id)
                            ?->load($relations);
                    }

                    if (!$application && !$surau) {
                        $application = Application::with($relations)
                            ->where('user_id', $user->id)
                            ->where('jenis', 'BARU')
                            ->first();
                    }

                    // Padankan mengikut e-mel atau IC pemohon jika belum dipautkan user_id
                    if (!$application && !$surau) {
                        $application = Application::with([
                            'confirmations', 'masjidConfirmation', 'zonConfirmation',
                            'jawiConfirmation', 'meetingMinutes', 'masjid', 'appointment'
                        ])
                        ->where('jenis', 'BARU')
                        ->where(function ($q) use ($user) {
                            if ($user->email) {
                                $q->where('pemohon_email', $user->email);
                            }
                            if ($user->no_kad_pengenalan) {
                                $q->orWhere('pemohon_ic', $user->no_kad_pengenalan);
                            }
                        })
                        ->first();

                        if ($application && !$application->user_id) {
                            $application->user_id = $user->id;
                            $application->save();
                        }
                    }

                    $applications = collect(); // Kosong untuk user biasa
                    $minitList = $application
                        ? $application->meetingMinutes->sortByDesc('created_at')
                        : collect();

                    // Kemaskini maklumat terkini selepas rekod rasmi (DRAF / DALAM PROSES / DITOLAK)
                    $revision = ($application && $application->status === 'APPROVED')
                        ? Application::withDrafts()
                            ->chainOf($application->rootId())
                            ->where('jenis', 'KEMASKINI')
                            ->where('id', '>', $application->id)
                            ->orderByDesc('id')
                            ->first()
                        : null;

                    /*
                    |--------------------------------------------------------------------------
                    | SENARAI TINDAKAN PENTING PENTADBIR SURAU & TINDAKAN OLEH JAWI
                    |--------------------------------------------------------------------------
                    */
                    $tindakanPenting = collect();
                    $tindakanJawi = collect();
                    $statistikSurau = [
                        'maklumat_lengkap' => false,
                        'ajk_count' => 0,
                        'sesi_label' => null,
                        'agm_menunggu_count' => 0,
                        'agm_perlu_tindakan_count' => 0,
                        'agm_disahkan_count' => 0,
                    ];

                    $sesiSemasa = null;
                    $mesyuaratBil1 = null;
                    $mesyuaratBil2 = null;
                    $tahunKewanganV2 = (int) date('Y');
                    $penyataTahunanV2 = null;
                    $sudahLengkapAuditV2 = false;
                    $jumlahBulanAktifV2 = 12;
                    $jumlahBulanDisahkanV2 = 0;
                    $jumlahBulanMenungguV2 = 0;
                    $jumlahBulanKuiriV2 = 0;
                    $bulanBankVariansV2 = 0;
                    $bakiSemasaV2 = 0.0;
                    $bakiTunaiV2 = 0.0;
                    $bakiBankV2 = 0.0;

                    if ($surau) {
                        $wajib = ['alamat_surau', 'alamat_surat', 'kawasan_surau', 'taraf_tapak', 'jenis_bangunan', 'tingkat_bangunan'];
                        if (!$surau->isSediaAda()) {
                            $wajib[] = 'tahun_didirikan';
                        }
                        $maklumatLengkap = $surau->status_maklumat === 'DIKEMASKINI_SEPENUHNYA'
                            || collect($wajib)->every(fn ($f) => filled($surau->{$f}));
                        $statistikSurau['maklumat_lengkap'] = $maklumatLengkap;

                        // 1. Tindakan Surau: Lengkapkan Profil / Maklumat Surau
                        if (!$maklumatLengkap) {
                            $tindakanPenting->push([
                                'kategori' => 'PROFIL',
                                'tahap' => 'danger',
                                'ikon' => 'fa-pen-to-square',
                                'tajuk' => 'Lengkapkan Maklumat Profil Surau',
                                'penerangan' => 'Maklumat profil asas seperti alamat, taraf tapak atau tahun didirikan masih belum lengkap.',
                                'pautan' => route('surau.maklumat.edit'),
                                'label_butang' => 'Lengkapkan Maklumat',
                            ]);
                        }

                        // 2. Tindakan Surau: Serah Tugas Pegawai Sistem yang Belum Diterima / Diproses
                        $serahTugasMenunggu = \App\Models\SurauPertukaranPentadbir::where('surau_id', $surau->id)
                            ->with('kepada')
                            ->aktif()
                            ->get();
                        if ($serahTugasMenunggu->isNotEmpty()) {
                            $untukSaya = $serahTugasMenunggu->contains(fn ($st) => (int) $st->kepada_user_id === (int) $user->id);
                            $ringkasanCalon = $serahTugasMenunggu
                                ->map(fn ($st) => $st->labelPerananSistem() . ' (' . ($st->kepada?->name ?? $st->calon_nama) . ')')
                                ->implode(', ');
                            $mesyuaratTerkini = $surau->sesiSemasa()?->mesyuarat()->where('bilangan', 1)->first();

                            $tindakanPenting->push([
                                'kategori' => 'TADBIR',
                                'tahap' => 'warning',
                                'ikon' => 'fa-user-shield',
                                'tajuk' => $untukSaya ? 'Serah Tugas Jawatan Menunggu Penerimaan Anda' : 'Proses Serah Tugas Pegawai Sedang Berjalan',
                                'penerangan' => $untukSaya
                                    ? 'Anda telah dinamakan bagi jawatan sistem surau. Sila buat pengesahan setuju terima tugas.'
                                    : 'Permintaan serah tugas masih menunggu penerimaan: ' . $ringkasanCalon . '.',
                                'pautan' => $untukSaya
                                    ? route('pertukaran-pentadbir.index')
                                    : ($mesyuaratTerkini && $mesyuaratTerkini->status_pengesahan ? route('surau.agm.pengesahan.index', $mesyuaratTerkini) : route('surau.agm.index')),
                                'label_butang' => $untukSaya ? 'Semak & Setuju Terima' : 'Semak Status AGM',
                            ]);
                        }

                        // 3. Modul AGM (Sesi & Mesyuarat)
                        $sesiSemasa = $surau->sesiSemasa();
                        $statistikSurau['sesi_label'] = $sesiSemasa?->label;

                        if (!$sesiSemasa) {
                            if ($surau->isSediaAda()) {
                                $tindakanPenting->push([
                                    'kategori' => 'AJK',
                                    'tahap' => 'warning',
                                    'ikon' => 'fa-users-gear',
                                    'tajuk' => 'Daftar AJK Penggal Semasa (Surau Sedia Ada)',
                                    'penerangan' => 'Rekodkan senarai AJK semasa beserta Salinan Surat Pentauliahan JAWI bagi mengaktifkan akaun Pengerusi, Bendahari dan Pemeriksa Kira-Kira untuk Modul Kewangan.',
                                    'pautan' => route('surau.jawatankuasa.edit'),
                                    'label_butang' => 'Daftar AJK Semasa',
                                ]);
                            } else {
                                $tindakanPenting->push([
                                    'kategori' => 'AGM',
                                    'tahap' => 'warning',
                                    'ikon' => 'fa-calendar-plus',
                                    'tajuk' => 'Rekod Sesi & Mesyuarat Agung Tahunan (AGM)',
                                    'penerangan' => 'Sesi AGM terkini belum didaftarkan. Sila daftarkan sesi baharu (cth: 2026/2028) dan tarikh mesyuarat.',
                                    'pautan' => route('surau.agm.create'),
                                    'label_butang' => 'Rekod Sesi AGM',
                                ]);
                            }
                        } else {
                            $sesiSemasa->load(['mesyuarat.pengesahanTerkini']);
                            $mesyuaratBil1 = $sesiSemasa->mesyuarat->firstWhere('bilangan', 1);
                            $mesyuaratBil2 = $sesiSemasa->mesyuarat->firstWhere('bilangan', 2);
                            $ajkCount = \App\Models\SurauCommittee::where('agm_sesi_id', $sesiSemasa->id)->count();
                            $statistikSurau['ajk_count'] = $ajkCount;

                            // Semak AJK Sesi
                            if ($ajkCount === 0) {
                                $tindakanPenting->push([
                                    'kategori' => 'AJK',
                                    'tahap' => 'danger',
                                    'ikon' => 'fa-users',
                                    'tajuk' => 'Pelantikan AJK Melalui AGM Bil. 1',
                                    'penerangan' => 'Sesi AGM ' . $sesiSemasa->label . ' telah didaftarkan. Sila rekodkan barisan AJK yang dilantik melalui Mesyuarat AGM Bil. 1 (Langkah Keputusan Mesyuarat).',
                                    'pautan' => route('surau.agm.index'),
                                    'label_butang' => 'Ke Mesyuarat AGM',
                                ]);
                            }

                            $pengesahanAgmService = app(\App\Services\PengesahanAgmService::class);

                            foreach ($sesiSemasa->mesyuarat as $mesyuarat) {
                                $isBawa = $mesyuarat->isBawaKeHadapan();
                                $labelMesyuarat = $isBawa
                                    ? 'Rekod AJK Sedia Ada (Sesi ' . $sesiSemasa->label . ')'
                                    : 'Mesyuarat AGM Bil. ' . $mesyuarat->bilangan . ' (' . $mesyuarat->tahun . ')';

                                // A. Perlu Pembetulan oleh Surau (JAWI telah kembalikan kuiri)
                                if ($mesyuarat->status_pengesahan === 'PERLU_PEMBETULAN') {
                                    $statistikSurau['agm_perlu_tindakan_count']++;
                                    $itemDitolak = $mesyuarat->itemBelumDibetulkan();
                                    $itemLabels = array_map(fn($it) => $mesyuarat->labelItemPengesahan($it), $itemDitolak);
                                    $teksItem = !empty($itemLabels) ? implode(', ', $itemLabels) : 'dokumen berkaitan';

                                    $tindakanPenting->push([
                                        'kategori' => 'AGM_KUIRI',
                                        'tahap' => 'danger',
                                        'ikon' => 'fa-rotate-left',
                                        'tajuk' => 'Pembetulan Diperlukan: ' . $labelMesyuarat,
                                        'penerangan' => 'JAWI telah memulangkan ' . ($isBawa ? 'rekod AJK sedia ada' : 'keputusan mesyuarat') . ' untuk pembetulan (' . $teksItem . '). Sila kemaskini dan hantar semula untuk pengesahan.',
                                        'pautan' => $isBawa ? route('surau.jawatankuasa.edit') : route('surau.agm.keputusan.index', $mesyuarat),
                                        'label_butang' => 'Buat Pembetulan',
                                    ]);
                                }
                                // B. Belum Dihantar untuk Pengesahan JAWI
                                elseif ($mesyuarat->status_pengesahan === null) {
                                    $kekurangan = $pengesahanAgmService->kekurangan($mesyuarat, $surau);
                                    if (empty($kekurangan)) {
                                        // Dokumen lengkap dan bersedia dihantar!
                                        $statistikSurau['agm_perlu_tindakan_count']++;
                                        $tindakanPenting->push([
                                            'kategori' => 'AGM_HANTAR',
                                            'tahap' => 'primary',
                                            'ikon' => 'fa-paper-plane',
                                            'tajuk' => 'Sedia Dihantar: ' . $labelMesyuarat,
                                            'penerangan' => 'Semua dokumen dan maklumat bagi ' . $labelMesyuarat . ' telah lengkap. Sila hantar untuk semakan & pengesahan rasmi JAWI.',
                                            'pautan' => $isBawa ? route('surau.jawatankuasa.edit') : route('surau.agm.pengesahan.index', $mesyuarat),
                                            'label_butang' => 'Hantar Pengesahan JAWI',
                                        ]);
                                    } else {
                                        // Masih ada kekurangan untuk dilengkapkan
                                        $statistikSurau['agm_perlu_tindakan_count']++;
                                        $ringkasanKurang = Str::limit(implode('; ', $kekurangan), 120);
                                        $tindakanPenting->push([
                                            'kategori' => 'AGM_LENGKAPKAN',
                                            'tahap' => 'warning',
                                            'ikon' => 'fa-clipboard-list',
                                            'tajuk' => 'Lengkapkan Keputusan: ' . $labelMesyuarat,
                                            'penerangan' => 'Terdapat ' . count($kekurangan) . ' item belum lengkap sebelum boleh dihantar ke JAWI: ' . $ringkasanKurang,
                                            'pautan' => $isBawa ? route('surau.jawatankuasa.edit') : route('surau.agm.keputusan.index', $mesyuarat),
                                            'label_butang' => 'Lengkapkan Dokumen',
                                        ]);
                                    }
                                }
                                // C. TINDAKAN OLEH JAWI: Sedang Menunggu Pengesahan JAWI
                                elseif ($mesyuarat->status_pengesahan === 'MENUNGGU') {
                                    $statistikSurau['agm_menunggu_count']++;
                                    $tindakanJawi->push([
                                        'kategori' => 'SEMAKAN_AGM',
                                        'tahap' => 'warning',
                                        'ikon' => 'fa-hourglass-half',
                                        'tajuk' => 'Pengesahan ' . $labelMesyuarat,
                                        'penerangan' => 'Surau telah menghantar ' . ($isBawa ? 'rekod AJK penggal semasa beserta surat pentauliahan' : 'keputusan mesyuarat') . ' pada ' . ($mesyuarat->dihantar_pengesahan_at?->format('d/m/Y h:i A') ?? '-') . '. Menunggu tindakan semakan & pengesahan Pentadbir JAWI.',
                                        'status_badge' => 'Menunggu Tindakan JAWI',
                                        'badge_class' => 'bg-warning text-dark',
                                        'pautan' => route('surau.agm.pengesahan.index', $mesyuarat),
                                        'label_butang' => 'Lihat Status Semakan',
                                    ]);
                                }
                                // D. Telah Disahkan JAWI (Cth. Surat Pentauliahan JAWI bagi Bil. 1)
                                elseif ($mesyuarat->status_pengesahan === 'DISAHKAN') {
                                    $statistikSurau['agm_disahkan_count']++;
                                    if ($mesyuarat->bilangan === 1) {
                                        if ($isBawa) {
                                            $tindakanJawi->push([
                                                'kategori' => 'PENTAULIAHAN',
                                                'tahap' => 'success',
                                                'ikon' => 'fa-stamp',
                                                'tajuk' => 'AJK Sedia Ada Disahkan JAWI (' . $sesiSemasa->label . ')',
                                                'penerangan' => 'JAWI telah mengesahkan senarai AJK penggal semasa berdasarkan Surat Pentauliahan sedia ada.',
                                                'status_badge' => 'Telah Disahkan JAWI',
                                                'badge_class' => 'bg-success text-white',
                                                'pautan' => $mesyuarat->adaSuratPentauliahanLama()
                                                    ? route('surau.agm.surat-pentauliahan-lama', $mesyuarat)
                                                    : route('surau.jawatankuasa.edit'),
                                                'label_butang' => 'Lihat Surat Pentauliahan',
                                            ]);

                                            // Cara A: jika penggal bawa ke hadapan tamat tahun ini, gesa AGM Bil. 1 baharu
                                            if ((int) $sesiSemasa->tahun_tamat <= now()->year) {
                                                $tahunBaharu = now()->year;
                                                $tindakanPenting->push([
                                                    'kategori' => 'AGM',
                                                    'tahap' => 'warning',
                                                    'ikon' => 'fa-calendar-plus',
                                                    'tajuk' => 'Penggal ' . $sesiSemasa->label . ' Tamat Tahun Ini — Adakan AGM Bil. 1',
                                                    'penerangan' => 'Tempoh lantikan AJK sedia ada tamat pada tahun ' . $tahunBaharu . '. Sila rekod dan laksanakan Mesyuarat AGM Bil. 1 bagi penggal baharu (' . $tahunBaharu . '/' . ($tahunBaharu + 2) . ').',
                                                    'pautan' => route('surau.agm.create'),
                                                    'label_butang' => 'Rekod AGM Bil. 1 Baharu',
                                                ]);
                                            }
                                        } else {
                                            $tindakanJawi->push([
                                                'kategori' => 'PENTAULIAHAN',
                                                'tahap' => 'success',
                                                'ikon' => 'fa-stamp',
                                                'tajuk' => 'Surat Pentauliahan AJK ' . $labelMesyuarat,
                                                'penerangan' => 'JAWI telah meluluskan & mengesahkan pelantikan AJK. Surat pentauliahan rasmi telah dikeluarkan oleh JAWI' . ($mesyuarat->surat_no_rujukan ? ' (No: ' . $mesyuarat->surat_no_rujukan . ')' : '') . '.',
                                                'status_badge' => 'Telah Disahkan JAWI',
                                                'badge_class' => 'bg-success text-white',
                                                'pautan' => route('surau.agm.pengesahan.surat', $mesyuarat),
                                                'label_butang' => 'Cetak Surat Pentauliahan',
                                            ]);
                                        }
                                    }
                                }
                            }
                        }

                        // Semak permohonan kemaskini pendaftaran / status JAWI
                        if ($application && in_array($application->status, ['SUBMITTED', 'PENDING', 'DALAM PROSES'])) {
                            $tindakanJawi->push([
                                'kategori' => 'PENDAFTARAN',
                                'tahap' => 'info',
                                'ikon' => 'fa-file-shield',
                                'tajuk' => 'Semakan Permohonan Pendaftaran Surau',
                                'penerangan' => 'Permohonan pendaftaran surau (No. Ruj: ' . $application->reference_no . ') sedang dalam proses semakan dan pengesahan peringkat JAWI.',
                                'status_badge' => 'Dalam Proses JAWI',
                                'badge_class' => 'bg-info text-white',
                                'pautan' => '#tracker',
                                'label_butang' => 'Semak Status',
                            ]);
                        }

                        // 4. Ringkasan Status Kewangan V2 & Kesediaan Pembentangan AGM
                        $mesyuaratKewangan = $mesyuaratBil2
                            ?? ($mesyuaratBil1 && $mesyuaratBil1->perluLaporanKewangan() ? $mesyuaratBil1 : null);
                        $tahunKewanganV2 = (int) ($mesyuaratKewangan?->tahunKewangan() ?: date('Y'));
                        $tetapanV2 = \App\Models\SurauKewanganV2Tetapan::where('surau_id', $surau->id)
                            ->where('tahun', $tahunKewanganV2)
                            ->first();
                        $bulanMulaV2 = $tetapanV2 ? $tetapanV2->bulanMulaEfektif() : 1;
                        $kodBulanMulaV2 = sprintf('%04d-%02d', $tahunKewanganV2, $bulanMulaV2);
                        $jumlahBulanAktifV2 = 13 - $bulanMulaV2;

                        $tutupBulanV2 = \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                            ->where('bulan_tahun', 'like', "{$tahunKewanganV2}-%")
                            ->where('bulan_tahun', '>=', $kodBulanMulaV2)
                            ->get();

                        $jumlahBulanDisahkanV2 = $tutupBulanV2->where('status', 'DISAHKAN')->count();
                        $jumlahBulanMenungguV2 = $tutupBulanV2->where('status', 'MENUNGGU')->count();
                        $jumlahBulanKuiriV2 = $tutupBulanV2->where('status', 'KUIRI')->count();
                        $bulanBankVariansV2 = $tutupBulanV2->filter(function ($tb) {
                            if ($tb->baki_penyata_bank === null) {
                                return false;
                            }
                            $bakiBank = (float) ($tb->baki_akhir_bank ?? $tb->baki_akhir_buku);
                            return abs($bakiBank - (float) $tb->baki_penyata_bank) >= 0.01;
                        })->count();

                        $pecahanV2 = \App\Models\SurauKewanganV2TutupBulan::kiraPecahanBakiTahun(
                            $surau,
                            sprintf('%04d-12', $tahunKewanganV2)
                        );
                        $bakiTunaiV2 = $pecahanV2['akhir_tunai'];
                        $bakiBankV2 = $pecahanV2['akhir_bank'];
                        $bakiSemasaV2 = $pecahanV2['akhir_jumlah'];

                        $penyataTahunanV2 = \App\Models\SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)
                            ->where('tahun', $tahunKewanganV2)
                            ->first();
                        $sudahLengkapAuditV2 = $penyataTahunanV2?->sudahLengkapDiaudit() ?? false;

                        if ($sudahLengkapAuditV2 && $mesyuaratKewangan && in_array($mesyuaratKewangan->status_pengesahan, [null, 'PERLU_PEMBETULAN'], true)) {
                            $labelMesyKew = 'AGM Bil. ' . $mesyuaratKewangan->bilangan;
                            $tindakanPenting->push([
                                'kategori' => 'AGM_KEWANGAN',
                                'tahap' => 'primary',
                                'ikon' => 'fa-file-invoice-dollar',
                                'tajuk' => "Penyata Kewangan {$tahunKewanganV2} Lengkap Diaudit — Sedia Untuk {$labelMesyKew}",
                                'penerangan' => "Kedua-dua Pemeriksa Kira-Kira telah memperakukan penyata kewangan tahunan. Sila muat naik / jana Laporan Kewangan Diaudit di Keputusan Mesyuarat {$labelMesyKew} untuk pembentangan dan pengesahan JAWI.",
                                'pautan' => route('surau.agm.keputusan.index', $mesyuaratKewangan),
                                'label_butang' => "Urus {$labelMesyKew}",
                            ]);
                        }
                    }

                    return view('dashboard.surau', compact(
                        'application', 'applications', 'minitList', 'revision', 'surau',
                        'tindakanPenting', 'tindakanJawi', 'statistikSurau',
                        'sesiSemasa', 'mesyuaratBil1', 'mesyuaratBil2',
                        'tahunKewanganV2', 'penyataTahunanV2', 'sudahLengkapAuditV2',
                        'jumlahBulanAktifV2', 'jumlahBulanDisahkanV2', 'jumlahBulanMenungguV2',
                        'jumlahBulanKuiriV2', 'bulanBankVariansV2',
                        'bakiSemasaV2', 'bakiTunaiV2', 'bakiBankV2'
                    ));
                };


            /*
            |--------------------------------------------------------------------------
            | ROLE TIDAK DIKENALI
            |--------------------------------------------------------------------------
            */

            case 'bendahari':
                $surau = $user->activeSurau();
                abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');
                $sesi = $surau->sesiSemasa();

                // Data Modul Kewangan V2 (KPI & Alur Kerja AGM Bil. 2)
                $tahunV2 = (int) date('Y');
                $tetapanV2 = \App\Models\SurauKewanganV2Tetapan::where('surau_id', $surau->id)->where('tahun', $tahunV2)->first();
                $bakiAwalV2 = (float) ($tetapanV2?->jumlah_baki_awal ?? 0.0);

                $transaksiV2Tahun = \App\Models\SurauKewanganV2Transaksi::where('surau_id', $surau->id)->whereYear('tarikh', $tahunV2)->get();
                $totalPendapatanV2 = (float) $transaksiV2Tahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
                $totalPerbelanjaanV2 = (float) $transaksiV2Tahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
                $bakiBukuV2 = $bakiAwalV2 + ($totalPendapatanV2 - $totalPerbelanjaanV2);

                $transaksiTerkiniV2 = \App\Models\SurauKewanganV2Transaksi::where('surau_id', $surau->id)
                    ->latest('tarikh')
                    ->latest('id')
                    ->take(5)
                    ->get();

                $senaraiTutupV2 = \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                    ->where('bulan_tahun', 'like', "{$tahunV2}-%")
                    ->get()
                    ->keyBy('bulan_tahun');

                $namaBulanList = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
                    5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
                ];

                $bulanMatriksV2 = [];
                for ($b = 1; $b <= 12; $b++) {
                    $keyBulan = sprintf('%04d-%02d', $tahunV2, $b);
                    $tutup = $senaraiTutupV2->get($keyBulan);
                    $bulanMatriksV2[] = [
                        'kod' => $keyBulan,
                        'nama' => $namaBulanList[$b],
                        'status' => $tutup?->status ?? 'DRAF',
                    ];
                }

                $bulanKoleksiV2 = collect($bulanMatriksV2);
                $bulanDisahkanCountV2 = $bulanKoleksiV2->where('status', 'DISAHKAN')->count();
                $bulanKuiriCountV2 = $bulanKoleksiV2->where('status', 'KUIRI')->count();
                $bulanMenungguCountV2 = $bulanKoleksiV2->where('status', 'MENUNGGU')->count();
                $peratusAgmV2 = (int) round(($bulanDisahkanCountV2 / 12) * 100);

                $bulanPerluTindakanV2 = $bulanKoleksiV2->firstWhere('status', 'KUIRI')
                    ?? $bulanKoleksiV2->firstWhere('status', 'DRAF')
                    ?? $bulanKoleksiV2->firstWhere('status', 'MENUNGGU');

                $penyataTahunanV2 = \App\Models\SurauKewanganV2PenyataTahunan::firstOrCreate(
                    ['surau_id' => $surau->id, 'tahun' => $tahunV2],
                    [
                        'baki_awal_1jan' => $bakiAwalV2,
                        'total_pendapatan' => $totalPendapatanV2,
                        'total_perbelanjaan' => $totalPerbelanjaanV2,
                        'lebihan_kurangan' => ($totalPendapatanV2 - $totalPerbelanjaanV2),
                        'baki_akhir_31dis' => $bakiBukuV2,
                        'status_keseluruhan' => 'DRAF',
                    ]
                );

                // Bina senarai Tindakan Penting yang perlu diselesaikan oleh Bendahari
                $tindakanPenting = collect();

                // 0. Semak maklumat akaun bank rasmi surau (biasanya dibuka selepas AGM Bil. 1)
                if (blank($surau->nama_bank) || blank($surau->no_akaun_bank)) {
                    $tindakanPenting->push([
                        'kategori' => 'AKAUN_BANK',
                        'tahap' => 'danger',
                        'ikon' => 'fa-building-columns',
                        'tajuk' => 'Lengkapkan Maklumat Akaun Bank Surau',
                        'penerangan' => 'Maklumat akaun bank rasmi surau masih belum direkodkan. Sila masukkan nama bank, nombor akaun dan alamat cawangan selepas akaun dibuka melalui AGM Bil. 1.',
                        'pautan' => route('surau.kewangan_v2.index', ['view' => 'bulanan', 'modal' => 'akaun-bank']),
                        'label_butang' => 'Kemaskini Akaun Bank',
                    ]);
                }

                // 1. Semak baki awal 1 Jan
                if ($bakiAwalV2 <= 0 && $tetapanV2 === null) {
                    $tindakanPenting->push([
                        'kategori' => 'BAKI_AWAL',
                        'tahap' => 'warning',
                        'ikon' => 'fa-calculator',
                        'tajuk' => 'Tetapkan Baki Pembukaan 1 Januari ' . $tahunV2,
                        'penerangan' => 'Baki awal akaun bank surau pada 1 Januari belum disahkan atau masih sifar. Sila sahkan baki awal pembukaan lejar.',
                        'pautan' => route('surau.kewangan_v2.index', ['view' => 'bulanan']),
                        'label_butang' => 'Semak Baki Awal',
                    ]);
                }

                // 2. Bulan yang menerima kuiri daripada Pengerusi (Kritikal!)
                $bulanKuiriList = $bulanKoleksiV2->where('status', 'KUIRI');
                foreach ($bulanKuiriList as $bKuiri) {
                    $tutupObj = $senaraiTutupV2->get($bKuiri['kod']);
                    $notaKuiri = $tutupObj?->catatan_pengerusi ? ': "' . Str::limit($tutupObj->catatan_pengerusi, 70) . '"' : '';
                    $tindakanPenting->push([
                        'kategori' => 'KUIRI_BULANAN',
                        'tahap' => 'danger',
                        'ikon' => 'fa-triangle-exclamation',
                        'tajuk' => 'Kuiri Pengerusi: Aliran Bulanan ' . $bKuiri['nama'] . ' ' . $tahunV2,
                        'penerangan' => 'Laporan aliran bulanan ' . $bKuiri['nama'] . ' telah dipulangkan oleh Pengerusi untuk pembetulan' . $notaKuiri . '. Sila kemaskini lejar dan hantar semula.',
                        'pautan' => route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bKuiri['kod']]),
                        'label_butang' => 'Betulkan Bulan ' . $bKuiri['nama'],
                    ]);
                }

                // 3. Kuiri Penyata Tahunan daripada Pengerusi atau Pemeriksa
                if ($penyataTahunanV2->status_pengerusi === 'KUIRI') {
                    $tindakanPenting->push([
                        'kategori' => 'KUIRI_TAHUNAN',
                        'tahap' => 'danger',
                        'ikon' => 'fa-circle-exclamation',
                        'tajuk' => 'Kuiri Pengerusi: Penyata Tahunan ' . $tahunV2,
                        'penerangan' => 'Pengerusi telah memulangkan Penyata Tahunan dengan kuiri: ' . ($penyataTahunanV2->catatan_pengerusi ?? 'Sila semak semula angka penyata.') . '.',
                        'pautan' => route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]),
                        'label_butang' => 'Semak Kuiri Penyata',
                    ]);
                }
                if ($penyataTahunanV2->status_pemeriksa_1 === 'KUIRI' || $penyataTahunanV2->status_pemeriksa_2 === 'KUIRI') {
                    $tindakanPenting->push([
                        'kategori' => 'KUIRI_AUDIT',
                        'tahap' => 'danger',
                        'ikon' => 'fa-clipboard-question',
                        'tajuk' => 'Kuiri Pemeriksa Kira-Kira: Audit Penyata ' . $tahunV2,
                        'penerangan' => 'Pemeriksa Kira-Kira telah merekodkan kuiri atau teguran audit pada Penyata Tahunan. Sila teliti catatan dan kemaskini dokumen kewangan berkaitan.',
                        'pautan' => route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]),
                        'label_butang' => 'Semak Kuiri Audit',
                    ]);
                }

                // 4. Kesediaan Hantar Penyata Tahunan (Apabila 12 bulan telah disahkan & status masih DRAF)
                if ($bulanDisahkanCountV2 === 12 && $penyataTahunanV2->status_keseluruhan === 'DRAF') {
                    $tindakanPenting->push([
                        'kategori' => 'HANTAR_TAHUNAN',
                        'tahap' => 'success',
                        'ikon' => 'fa-paper-plane',
                        'tajuk' => 'Hantar Penyata Tahunan ' . $tahunV2 . ' untuk Audit AGM Bil. 2',
                        'penerangan' => 'Semua 12 bulan transaksi lejar telah disahkan oleh Pengerusi. Sila hantar Penyata Tahunan sekarang untuk semakan Pengerusi dan pelaksanaan audit dwi-pemeriksa.',
                        'pautan' => route('surau.kewangan_v2.index', ['view' => 'tahunan', 'tahun' => $tahunV2]),
                        'label_butang' => 'Buka Tab Penyata Tahunan',
                    ]);
                }

                // 5. Bulan yang belum ditutup / belum dimuat naik penyata bank (DRAF yang mempunyai transaksi atau bulan tertunggak)
                $bulanDrafList = $bulanKoleksiV2->where('status', 'DRAF');
                $bulanSemasaInt = (int) date('n');
                $bulanPerluTutup = $bulanDrafList->filter(function ($item) use ($tahunV2, $bulanSemasaInt) {
                    $bNum = (int) substr($item['kod'], 5, 2);
                    // Jika tahun semasa, hanya ingatkan bulan lepas atau bulan semasa
                    return $tahunV2 < (int) date('Y') || $bNum <= $bulanSemasaInt;
                });

                if ($bulanPerluTutup->isNotEmpty()) {
                    $bulanPertama = $bulanPerluTutup->first();
                    $tindakanPenting->push([
                        'kategori' => 'TUTUP_BULAN',
                        'tahap' => 'primary',
                        'ikon' => 'fa-lock',
                        'tajuk' => 'Lengkapkan & Tutup Lejar Bulan ' . $bulanPertama['nama'] . ' ' . $tahunV2,
                        'penerangan' => 'Bulan ' . $bulanPertama['nama'] . ' masih berstatus DRAF. Sila pastikan semua transaksi direkod, muat naik penyata bank rasmi, dan lakukan penutupan bulan untuk pengesahan Pengerusi.',
                        'pautan' => route('surau.kewangan_v2.index', ['view' => 'bulanan', 'bulan' => $bulanPertama['kod']]),
                        'label_butang' => 'Tutup Lejar ' . $bulanPertama['nama'],
                    ]);
                }

                // 6. Penyata Tahunan Menunggu Audit (Langkah Bendahari membantu Pemeriksa)
                if ($penyataTahunanV2->status_keseluruhan === 'MENUNGGU_AUDIT') {
                    $statusAuditCount = (($penyataTahunanV2->status_pemeriksa_1 === 'DIPERAKUKAN') ? 1 : 0) + (($penyataTahunanV2->status_pemeriksa_2 === 'DIPERAKUKAN') ? 1 : 0);
                    $tindakanPenting->push([
                        'kategori' => 'SEDIA_DOKUMEN_AUDIT',
                        'tahap' => 'info',
                        'ikon' => 'fa-file-invoice',
                        'tajuk' => 'Sediakan Dokumen Sokongan Fizikal bagi Pemeriksa Kira-Kira',
                        'penerangan' => 'Pengerusi telah mengesahkan penyata tahunan. Status perakuan audit semasa: ' . $statusAuditCount . '/2 Pemeriksa. Sila serahkan fail lejar, resit dan baucar kepada Pemeriksa 1 & 2 untuk semakan fizikal.',
                        'pautan' => route('surau.kewangan_v2.tahunan.show', $tahunV2),
                        'label_butang' => 'Lihat Penyata & Lampiran',
                    ]);
                }

                return view('dashboard.bendahari', compact(
                    'surau',
                    'sesi',
                    'tahunV2',
                    'bakiAwalV2',
                    'totalPendapatanV2',
                    'totalPerbelanjaanV2',
                    'bakiBukuV2',
                    'transaksiTerkiniV2',
                    'bulanDisahkanCountV2',
                    'bulanKuiriCountV2',
                    'bulanMenungguCountV2',
                    'peratusAgmV2',
                    'bulanMatriksV2',
                    'bulanPerluTindakanV2',
                    'penyataTahunanV2',
                    'tindakanPenting'
                ));

            case 'pengerusi':
                return redirect()->route('pengerusi.dashboard');

            case 'pemeriksa':
                return redirect()->route('pemeriksa.dashboard');

            default:

                abort(
                    403,
                    'Peranan pengguna tidak dikenali.'
                );
        }
    }


    /**
     * Muat Naik Minit Mesyuarat Tahunan (AGM)
     *
     * Fungsi ini untuk Pentadbir Surau.
     */
    public function uploadMinit(Request $request)
    {
        $request->validate([
            'application_id' => [
                'required',
                'exists:applications,id',
            ],

            'tahun_minit' => [
                'required',
                'numeric',
                'digits:4',
            ],

            'fail_minit' => [
                'required',
                'file',
                'mimes:pdf',
                'max:5000',
            ],
        ]);


        /*
        |--------------------------------------------------------------------------
        | Simpan Fail
        |--------------------------------------------------------------------------
        */

        $path = $request
            ->file('fail_minit')
            ->store(
                'minit_mesyuarat',
                'public'
            );


        /*
        |--------------------------------------------------------------------------
        | Simpan Rekod Minit
        |--------------------------------------------------------------------------
        */

        ApplicationMeetingMinutes::create([
            'application_id' => $request->application_id,

            'tahun_minit' => $request->tahun_minit,

            'fail_path' => $path,

            'status_pengesahan' => 'DALAM_SEMAKAN',

            'uploaded_by' => auth()->id(),
        ]);


        /*
        |--------------------------------------------------------------------------
        | Kembali
        |--------------------------------------------------------------------------
        */

        return back()->with(
            'success',
            'Minit Mesyuarat Agung bagi tahun '
            . $request->tahun_minit
            . ' berjaya dihantar untuk semakan JAWI.'
        );
    }
}