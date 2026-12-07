<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\ApplicationCommittee;
use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauAgmJemputan;
use App\Models\SurauAgmKehadiran;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmPengesahan;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\SurauPertukaranPentadbir;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder demo khusus bagi modul Kewangan V2, Audit Dwi-Pemeriksa, AGM & Serah Tugas 5 Jawatan Utama.
 *
 * Selamat dijalankan berulang kali (idempoten): hanya membersihkan dan menjana semula rekod demo
 * milik seeder ini (`DEMO-AGM-KEW-01`, `DEMO-AGM-KEW-02`) tanpa menjejaskan rekod DemoPermohonanSeeder.
 *
 * Cara jalankan:
 *   php artisan db:seed --class=DemoAgmKewanganSeeder
 */
class DemoAgmKewanganSeeder extends Seeder
{
    private const PASSWORD_DEMO = 'password123';

    private const DEMO_REFS = ['DEMO-AGM-KEW-01', 'DEMO-AGM-KEW-02'];

    private const DEMO_USER_EMAILS = [
        // Surau Demo 1 (Fokus Kewangan & Audit V2)
        'demo.kew.pengerusi@surau.test',
        'demo.kew.setiausaha@surau.test',
        'demo.kew.bendahari@surau.test',
        'demo.kew.pemeriksa1@surau.test',
        'demo.kew.pemeriksa2@surau.test',
        // Surau Demo 2 (Fokus AGM Seterusnya & Serah Tugas 5 Peranan)
        'demo.agm.lama.pengerusi@surau.test',
        'demo.agm.lama.su@surau.test',
        'demo.agm.lama.bendahari@surau.test',
        'demo.agm.lama.pemeriksa1@surau.test',
        'demo.agm.lama.pemeriksa2@surau.test',
        'demo.agm.baharu.pengerusi@surau.test',
        'demo.agm.baharu.su@surau.test',
        'demo.agm.baharu.bendahari@surau.test',
        'demo.agm.baharu.pemeriksa1@surau.test',
        'demo.agm.baharu.pemeriksa2@surau.test',
    ];

    public function run(): void
    {
        if (Masjid::where('is_active', true)->count() < 2) {
            $this->call(MasjidSeeder::class);
        }
        if (Role::count() < 7) {
            $this->call(RoleSeeder::class);
        }
        $jawiUser = User::whereHas('roles', fn ($q) => $q->where('slug', 'jawi'))->first();
        if (!$jawiUser) {
            $this->call(RoleAndUserSeeder::class);
            $jawiUser = User::whereHas('roles', fn ($q) => $q->where('slug', 'jawi'))->first();
        }

        $roles = Role::all()->keyBy('slug');
        $masjids = Masjid::where('is_active', true)->orderBy('id')->get();
        if ($masjids->isEmpty()) {
            $masjids = Masjid::orderBy('id')->get();
        }

        $masjidPutra = $masjids->firstWhere('nama_masjid', 'Masjid Putra') ?? $masjids->first();
        $masjidMizan = $masjids->firstWhere('nama_masjid', 'Masjid Tuanku Mizan Zainal Abidin')
            ?? $masjids->skip(1)->first()
            ?? $masjidPutra;

        DB::transaction(function () use ($roles, $masjidPutra, $masjidMizan, $jawiUser): void {
            $this->cleanupExistingDemoData();

            $this->seedSurauKewanganDemo($roles, $masjidPutra, $jawiUser);
            $this->seedSurauAgmSerahTugasDemo($roles, $masjidMizan, $jawiUser);
        });

        if ($this->command) {
            $this->command->info('DemoAgmKewanganSeeder berjaya dijana (Kata laluan semua akaun demo: ' . self::PASSWORD_DEMO . ').');
            $this->command->line('');
            $this->command->line('1) Surau Al-Munawwarah Presint 9 [DEMO-AGM-KEW-01] — Fokus Kewangan V2 & Audit:');
            $this->command->line('   - Penyata Tahunan 2025: MENUNGGU_AUDIT (Pengerusi DISAHKAN, Pemeriksa 1 & 2 MENUNGGU)');
            $this->command->line('   - Buku Tunai 2026: Jan-Feb DISAHKAN, Mac 2026 MENUNGGU pengesahan Pengerusi');
            $this->command->line('   - Akaun: demo.kew.setiausaha@surau.test | demo.kew.pengerusi@surau.test | demo.kew.bendahari@surau.test | demo.kew.pemeriksa1@surau.test | demo.kew.pemeriksa2@surau.test');
            $this->command->line('');
            $this->command->line('2) Surau Al-Ikhlas Presint 11 [DEMO-AGM-KEW-02] — Fokus AGM Sesi Baharu & Serah Tugas 5 Peranan:');
            $this->command->line('   - Sesi 1 (2024/2026) & Penyata Tahunan 2025: LENGKAP_AUDIT');
            $this->command->line('   - Sesi 2 (2026/2028) Bil. 1 (2026): DISAHKAN JAWI dengan 5 permintaan serah tugas MENUNGGU');
            $this->command->line('   - Pemegang Lama: demo.agm.lama.{su,pengerusi,bendahari,pemeriksa1,pemeriksa2}@surau.test');
            $this->command->line('   - Calon Baharu (Setuju Terima di /serah-tugas): demo.agm.baharu.{su,pengerusi,bendahari,pemeriksa1,pemeriksa2}@surau.test');
        }
    }

    private function cleanupExistingDemoData(): void
    {
        $demoApps = Application::withDrafts()->whereIn('reference_no', self::DEMO_REFS)->get();
        $demoSuraus = Surau::whereIn('no_rujukan_jawi', ['JAWI/DEMO-KEW/01', 'JAWI/DEMO-AGM/02'])
            ->orWhereIn('application_id', $demoApps->pluck('id')->all())
            ->get();

        foreach ($demoSuraus as $surau) {
            $mesyuaratIds = SurauAgmMesyuarat::whereIn(
                'agm_sesi_id',
                SurauAgmSesi::where('surau_id', $surau->id)->pluck('id')
            )->pluck('id');

            SurauPertukaranPentadbir::where('surau_id', $surau->id)->delete();
            if ($mesyuaratIds->isNotEmpty()) {
                SurauAgmPengesahan::whereIn('agm_mesyuarat_id', $mesyuaratIds)->delete();
                SurauAgmKehadiran::whereIn('agm_mesyuarat_id', $mesyuaratIds)->delete();
                SurauAgmJemputan::whereIn('agm_mesyuarat_id', $mesyuaratIds)->delete();
                SurauAgmMesyuarat::whereIn('id', $mesyuaratIds)->delete();
            }
            SurauCommittee::where('surau_id', $surau->id)->delete();
            SurauAgmSesi::where('surau_id', $surau->id)->delete();
            SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->delete();
            SurauKewanganV2TutupBulan::where('surau_id', $surau->id)->delete();
            SurauKewanganV2Transaksi::where('surau_id', $surau->id)->delete();
            SurauKewanganV2Tetapan::where('surau_id', $surau->id)->delete();
            DB::table('surau_user')->where('surau_id', $surau->id)->delete();
            $surau->delete();
        }

        foreach ($demoApps as $app) {
            ApplicationCommittee::where('application_id', $app->id)->delete();
            $app->delete();
        }

        $demoUsers = User::whereIn('email', self::DEMO_USER_EMAILS)->get();
        foreach ($demoUsers as $u) {
            DB::table('surau_user')->where('user_id', $u->id)->delete();
            $u->roles()->detach();
            $u->delete();
        }
    }

    /**
     * Surau Demo 1: Fokus aliran Kewangan V2 (Buku Tunai, Penutupan Bulanan Pengerusi, Audit Dwi-Pemeriksa).
     */
    private function seedSurauKewanganDemo($roles, Masjid $masjid, ?User $jawiUser): void
    {
        $ahli = [
            'pengerusi' => ['nama' => 'Haji Bakar bin Sulaiman',     'email' => 'demo.kew.pengerusi@surau.test',  'ic' => '720411145501', 'tel' => '0129011001', 'jawatan' => 'Pengerusi',           'role' => 'pengerusi', 'pivot' => 'Pengerusi Surau'],
            'setiausaha'=> ['nama' => 'Encik Firdaus bin Mansor',     'email' => 'demo.kew.setiausaha@surau.test', 'ic' => '830619145502', 'tel' => '0129011002', 'jawatan' => 'Setiausaha',          'role' => 'surau',     'pivot' => 'Setiausaha'],
            'bendahari' => ['nama' => 'Puan Farah Nadia binti Aziz',  'email' => 'demo.kew.bendahari@surau.test',  'ic' => '860822145503', 'tel' => '0129011003', 'jawatan' => 'Bendahari',           'role' => 'bendahari', 'pivot' => 'Bendahari Surau'],
            'pemeriksa1'=> ['nama' => 'Encik Hakim bin Ramli',        'email' => 'demo.kew.pemeriksa1@surau.test', 'ic' => '790215145504', 'tel' => '0129011004', 'jawatan' => 'Pemeriksa Kira-Kira 1','role' => 'pemeriksa', 'pivot' => 'Pemeriksa Kira-Kira 1'],
            'pemeriksa2'=> ['nama' => 'Puan Salma binti Hashim',      'email' => 'demo.kew.pemeriksa2@surau.test', 'ic' => '811103145505', 'tel' => '0129011005', 'jawatan' => 'Pemeriksa Kira-Kira 2','role' => 'pemeriksa', 'pivot' => 'Pemeriksa Kira-Kira 2'],
        ];

        $users = [];
        foreach ($ahli as $k => $info) {
            $users[$k] = $this->ciptaUser($info['nama'], $info['email'], $info['ic'], $info['tel'], $info['jawatan'], $roles[$info['role']]->id);
        }

        [$app, $surau] = $this->ciptaPermohonanDanSurau([
            'reference_no'           => 'DEMO-AGM-KEW-01',
            'no_rujukan_jawi'        => 'JAWI/DEMO-KEW/01',
            'nama_surau'             => 'Surau Al-Munawwarah Presint 9',
            'kategori_surau'         => 'Surau Komuniti',
            'alamat_surau'           => 'Jalan P9B, Presint 9, 62250 Putrajaya, Wilayah Persekutuan Putrajaya',
            'alamat_surat'           => 'No. 14, Jalan P9B/2, Presint 9, 62250 Putrajaya',
            'no_tel_surau'           => '0388819001',
            'nama_bank'              => 'Bank Islam Malaysia Berhad',
            'no_akaun_bank'          => '16012010099881',
            'tarikh_pembukaan_akaun' => '2025-01-01',
        ], $masjid, $users['setiausaha'], $ahli, $jawiUser);

        foreach ($ahli as $k => $info) {
            $this->pautSurauUser($surau->id, $users[$k]->id, $info['pivot'], true);
        }

        // Sesi 1 (2024/2026) Bil. 1 DISAHKAN JAWI
        $sesi1 = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => 2024,
            'tahun_tamat' => 2026,
            'created_by'  => $users['setiausaha']->id,
        ]);

        $this->ciptaAjkSesi($surau, $sesi1, $ahli, 'Encik Azhar bin Saad', 'Puan Munirah binti Yusof');

        $minitPath = $this->janaPdf('agm_minit/demo_kew_01_bil1_2024.pdf', 'Minit Mesyuarat Agung Bil. 1 (2024)', $surau->nama_surau, 'Agenda: Pelantikan AJK Sesi 2024/2026 dan pembentangan perancangan pengimarahan surau.');
        $m1 = SurauAgmMesyuarat::create([
            'agm_sesi_id'               => $sesi1->id,
            'bilangan'                  => 1,
            'tahun'                     => 2024,
            'tarikh'                    => '2024-03-02',
            'masa'                      => '09:00:00',
            'lokasi'                    => 'Dewan Solat Utama, ' . $surau->nama_surau,
            'minit_path'                => $minitPath,
            'pentadbir_pilihan'         => 'KEKAL',
            'status_pengesahan'         => 'DISAHKAN',
            'dihantar_pengesahan_at'    => '2024-03-05 10:00:00',
            'surat_no_rujukan'          => 'JAWI.K.100-7/3 Jld.10 (101)',
            'surat_tarikh'              => '2024-03-15',
            'surat_ditandatangani_oleh' => $jawiUser?->id,
            'created_by'                => $users['setiausaha']->id,
        ]);
        $this->ciptaKehadiranDanPengesahan($m1, $ahli, $users['setiausaha'], $jawiUser, false, '2024-03-15 11:00:00');

        // Kewangan V2 Tahun 2025: 12 bulan DISAHKAN + Penyata Tahunan MENUNGGU_AUDIT (untuk Pemeriksa 1 & 2)
        $ringkasan2025 = $this->seedKewanganSetahun(
            $surau,
            2025,
            1500.00,
            8500.00,
            range(1, 12),
            range(1, 12),
            [],
            $users['bendahari'],
            $users['pengerusi'],
            'demo_kew01'
        );

        SurauKewanganV2PenyataTahunan::create([
            'surau_id'              => $surau->id,
            'tahun'                 => 2025,
            'baki_awal_1jan'        => 10000.00,
            'total_pendapatan'      => $ringkasan2025['pendapatan'],
            'total_perbelanjaan'    => $ringkasan2025['perbelanjaan'],
            'lebihan_kurangan'      => round($ringkasan2025['pendapatan'] - $ringkasan2025['perbelanjaan'], 2),
            'baki_akhir_31dis'      => $ringkasan2025['akhir_jumlah'],
            'status_pengerusi'      => 'DISAHKAN',
            'pengerusi_disahkan_at' => Carbon::create(2026, 1, 15, 10, 30),
            'pengerusi_id'          => $users['pengerusi']->id,
            'status_pemeriksa_1'    => 'MENUNGGU',
            'status_pemeriksa_2'    => 'MENUNGGU',
            'status_keseluruhan'    => 'MENUNGGU_AUDIT',
            'tarikh_dihantar'       => Carbon::create(2026, 1, 12, 9, 0),
        ]);

        // Kewangan V2 Tahun 2026: Jan-Feb DISAHKAN, Mac MENUNGGU pengesahan bulanan Pengerusi
        $this->seedKewanganSetahun(
            $surau,
            2026,
            $ringkasan2025['akhir_tunai'],
            $ringkasan2025['akhir_bank'],
            [1, 2, 3],
            [1, 2],
            [3],
            $users['bendahari'],
            $users['pengerusi'],
            'demo_kew01'
        );
    }

    /**
     * Surau Demo 2: Fokus AGM Sesi Baharu (2026/2028) & Setuju Terima Serah Tugas 5 Peranan.
     */
    private function seedSurauAgmSerahTugasDemo($roles, Masjid $masjid, ?User $jawiUser): void
    {
        $lama = [
            'pengerusi' => ['nama' => 'Tuan Hj. Razak bin Ali',       'email' => 'demo.agm.lama.pengerusi@surau.test',  'ic' => '700512145601', 'tel' => '0137012001', 'jawatan' => 'Pengerusi',            'role' => 'pengerusi', 'pivot' => 'Pengerusi Surau'],
            'setiausaha'=> ['nama' => 'Encik Irfan bin Yusuf',        'email' => 'demo.agm.lama.su@surau.test',         'ic' => '810820145602', 'tel' => '0137012002', 'jawatan' => 'Setiausaha',           'role' => 'surau',     'pivot' => 'Setiausaha'],
            'bendahari' => ['nama' => 'Puan Maznah binti Omar',       'email' => 'demo.agm.lama.bendahari@surau.test',  'ic' => '780914145603', 'tel' => '0137012003', 'jawatan' => 'Bendahari',            'role' => 'bendahari', 'pivot' => 'Bendahari Surau'],
            'pemeriksa1'=> ['nama' => 'Encik Faizul bin Karim',       'email' => 'demo.agm.lama.pemeriksa1@surau.test', 'ic' => '750108145604', 'tel' => '0137012004', 'jawatan' => 'Pemeriksa Kira-Kira 1', 'role' => 'pemeriksa', 'pivot' => 'Pemeriksa Kira-Kira 1'],
            'pemeriksa2'=> ['nama' => 'Puan Norazlina binti Isa',     'email' => 'demo.agm.lama.pemeriksa2@surau.test', 'ic' => '790327145605', 'tel' => '0137012005', 'jawatan' => 'Pemeriksa Kira-Kira 2', 'role' => 'pemeriksa', 'pivot' => 'Pemeriksa Kira-Kira 2'],
        ];

        $baharu = [
            'pengerusi' => ['nama' => 'Ustaz Khairul Anuar bin Hamid', 'email' => 'demo.agm.baharu.pengerusi@surau.test',  'ic' => '820410145701', 'tel' => '0197013001', 'jawatan' => 'Pengerusi',            'role' => 'pengerusi', 'pivot' => 'Pengerusi Surau'],
            'setiausaha'=> ['nama' => 'Encik Danial Hakim bin Rosli',  'email' => 'demo.agm.baharu.su@surau.test',         'ic' => '880622145702', 'tel' => '0197013002', 'jawatan' => 'Setiausaha',           'role' => 'surau',     'pivot' => 'Pentadbir Surau'],
            'bendahari' => ['nama' => 'Puan Ainul Mardhiah binti Zaki','email' => 'demo.agm.baharu.bendahari@surau.test',  'ic' => '900118145703', 'tel' => '0197013003', 'jawatan' => 'Bendahari',            'role' => 'bendahari', 'pivot' => 'Bendahari Surau'],
            'pemeriksa1'=> ['nama' => 'Encik Syahmi bin Nazri',        'email' => 'demo.agm.baharu.pemeriksa1@surau.test', 'ic' => '870905145704', 'tel' => '0197013004', 'jawatan' => 'Pemeriksa Kira-Kira 1', 'role' => 'pemeriksa', 'pivot' => 'Pemeriksa Kira-Kira 1'],
            'pemeriksa2'=> ['nama' => 'Puan Hidayah binti Latif',      'email' => 'demo.agm.baharu.pemeriksa2@surau.test', 'ic' => '891211145705', 'tel' => '0197013005', 'jawatan' => 'Pemeriksa Kira-Kira 2', 'role' => 'pemeriksa', 'pivot' => 'Pemeriksa Kira-Kira 2'],
        ];

        $userLama = [];
        foreach ($lama as $k => $info) {
            $userLama[$k] = $this->ciptaUser($info['nama'], $info['email'], $info['ic'], $info['tel'], $info['jawatan'], $roles[$info['role']]->id);
        }

        // Calon baharu dicipta aktif tanpa peranan lagi (terus dibawa ke /serah-tugas apabila log masuk)
        $userBaharu = [];
        foreach ($baharu as $k => $info) {
            $userBaharu[$k] = $this->ciptaUser($info['nama'], $info['email'], $info['ic'], $info['tel'], $info['jawatan'], null);
        }

        [$app, $surau] = $this->ciptaPermohonanDanSurau([
            'reference_no'           => 'DEMO-AGM-KEW-02',
            'no_rujukan_jawi'        => 'JAWI/DEMO-AGM/02',
            'nama_surau'             => 'Surau Al-Ikhlas Presint 11',
            'kategori_surau'         => 'Surau Jumaat',
            'alamat_surau'           => 'Jalan P11C, Presint 11, 62300 Putrajaya, Wilayah Persekutuan Putrajaya',
            'alamat_surat'           => 'No. 8, Jalan P11C/4, Presint 11, 62300 Putrajaya',
            'no_tel_surau'           => '0388811102',
            'nama_bank'              => 'Maybank Islamic',
            'no_akaun_bank'          => '566010998821',
            'tarikh_pembukaan_akaun' => '2025-01-01',
        ], $masjid, $userLama['setiausaha'], $lama, $jawiUser);

        foreach ($lama as $k => $info) {
            $this->pautSurauUser($surau->id, $userLama[$k]->id, $info['pivot'], true);
        }

        // Sesi 1 (2024/2026): Bil. 1 & Bil. 2 selesai disahkan JAWI
        $sesi1 = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => 2024,
            'tahun_tamat' => 2026,
            'created_by'  => $userLama['setiausaha']->id,
        ]);
        $this->ciptaAjkSesi($surau, $sesi1, $lama, 'Encik Khalid bin Hamid', 'Puan Aminah binti Daud');

        $m1Sesi1 = SurauAgmMesyuarat::create([
            'agm_sesi_id'               => $sesi1->id,
            'bilangan'                  => 1,
            'tahun'                     => 2024,
            'tarikh'                    => '2024-02-18',
            'masa'                      => '09:00:00',
            'lokasi'                    => 'Dewan Utama, ' . $surau->nama_surau,
            'minit_path'                => $this->janaPdf('agm_minit/demo_agm_02_sesi1_bil1.pdf', 'Minit AGM Bil. 1 (2024)', $surau->nama_surau, 'Pelantikan AJK Sesi 2024/2026.'),
            'pentadbir_pilihan'         => 'KEKAL',
            'status_pengesahan'         => 'DISAHKAN',
            'dihantar_pengesahan_at'    => '2024-02-20 10:00:00',
            'surat_no_rujukan'          => 'JAWI.K.100-7/3 Jld.10 (201)',
            'surat_tarikh'              => '2024-02-28',
            'surat_ditandatangani_oleh' => $jawiUser?->id,
            'created_by'                => $userLama['setiausaha']->id,
        ]);
        $this->ciptaKehadiranDanPengesahan($m1Sesi1, $lama, $userLama['setiausaha'], $jawiUser, false, '2024-02-28 11:00:00');

        $m2Sesi1 = SurauAgmMesyuarat::create([
            'agm_sesi_id'            => $sesi1->id,
            'bilangan'               => 2,
            'tahun'                  => 2025,
            'tarikh'                 => '2025-03-16',
            'masa'                   => '09:30:00',
            'lokasi'                 => 'Dewan Utama, ' . $surau->nama_surau,
            'minit_path'             => $this->janaPdf('agm_minit/demo_agm_02_sesi1_bil2.pdf', 'Minit AGM Bil. 2 (2025)', $surau->nama_surau, 'Pembentangan Laporan Aktiviti & Kewangan Tahun 2024.'),
            'laporan_kewangan_path'  => $this->janaPdf('agm_laporan_kewangan/demo_agm_02_kew_2024.pdf', 'Laporan Kewangan Diaudit 2024', $surau->nama_surau, 'Penyata kewangan tahun 2024 telah disahkan Pengerusi dan diperakukan Pemeriksa 1 & 2.'),
            'status_pengesahan'      => 'DISAHKAN',
            'dihantar_pengesahan_at' => '2025-03-18 10:00:00',
            'created_by'             => $userLama['setiausaha']->id,
        ]);
        $this->ciptaKehadiranDanPengesahan($m2Sesi1, $lama, $userLama['setiausaha'], $jawiUser, true, '2025-03-25 14:00:00');

        // Kewangan V2 Tahun 2025 bagi Surau Demo 2: Lengkap Diaudit (LENGKAP_AUDIT) untuk pembentangan AGM Bil. 1 (2026)
        $ringkasan2025 = $this->seedKewanganSetahun(
            $surau,
            2025,
            900.00,
            6100.00,
            range(1, 12),
            range(1, 12),
            [],
            $userLama['bendahari'],
            $userLama['pengerusi'],
            'demo_agm02'
        );

        SurauKewanganV2PenyataTahunan::create([
            'surau_id'                => $surau->id,
            'tahun'                   => 2025,
            'baki_awal_1jan'          => 7000.00,
            'total_pendapatan'        => $ringkasan2025['pendapatan'],
            'total_perbelanjaan'      => $ringkasan2025['perbelanjaan'],
            'lebihan_kurangan'        => round($ringkasan2025['pendapatan'] - $ringkasan2025['perbelanjaan'], 2),
            'baki_akhir_31dis'        => $ringkasan2025['akhir_jumlah'],
            'status_pengerusi'        => 'DISAHKAN',
            'pengerusi_disahkan_at'   => Carbon::create(2026, 1, 14, 10, 0),
            'pengerusi_id'            => $userLama['pengerusi']->id,
            'status_pemeriksa_1'      => 'DIPERAKUKAN',
            'pemeriksa_1_diperaku_at' => Carbon::create(2026, 1, 18, 11, 0),
            'pemeriksa_1_id'          => $userLama['pemeriksa1']->id,
            'status_pemeriksa_2'      => 'DIPERAKUKAN',
            'pemeriksa_2_diperaku_at' => Carbon::create(2026, 1, 19, 15, 0),
            'pemeriksa_2_id'          => $userLama['pemeriksa2']->id,
            'status_keseluruhan'      => 'LENGKAP_AUDIT',
            'tarikh_dihantar'         => Carbon::create(2026, 1, 10, 9, 0),
        ]);

        // Sesi 2 (2026/2028) Bil. 1 (2026): DISAHKAN JAWI + 5 Serah Tugas MENUNGGU untuk demo Setuju Terima
        $sesi2 = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => 2026,
            'tahun_tamat' => 2028,
            'created_by'  => $userLama['setiausaha']->id,
        ]);
        $this->ciptaAjkSesi($surau, $sesi2, $baharu, 'Encik Muaz bin Salleh', 'Puan Zulaikha binti Zain');

        $calonSu = [
            'nama'    => $baharu['setiausaha']['nama'],
            'ic_no'   => $baharu['setiausaha']['ic'],
            'jawatan' => 'Setiausaha',
            'no_tel'  => $baharu['setiausaha']['tel'],
            'email'   => $baharu['setiausaha']['email'],
        ];

        $m1Sesi2 = SurauAgmMesyuarat::create([
            'agm_sesi_id'               => $sesi2->id,
            'bilangan'                  => 1,
            'tahun'                     => 2026,
            'tarikh'                    => '2026-03-08',
            'masa'                      => '09:00:00',
            'lokasi'                    => 'Dewan Utama, ' . $surau->nama_surau,
            'minit_path'                => $this->janaPdf('agm_minit/demo_agm_02_sesi2_bil1.pdf', 'Minit AGM Bil. 1 (2026) - Sesi 2026/2028', $surau->nama_surau, 'Pembentangan Laporan Kewangan 2025 & Pelantikan Jawatankuasa Baharu Sesi 2026/2028.'),
            'laporan_kewangan_path'     => $this->janaPdf('agm_laporan_kewangan/demo_agm_02_kew_2025.pdf', 'Laporan Kewangan Diaudit 2025', $surau->nama_surau, 'Jumlah Pendapatan: RM ' . number_format($ringkasan2025['pendapatan'], 2) . ' | Jumlah Perbelanjaan: RM ' . number_format($ringkasan2025['perbelanjaan'], 2) . ' | Baki 31 Dis 2025: RM ' . number_format($ringkasan2025['akhir_jumlah'], 2)),
            'pentadbir_pilihan'         => 'BAHARU',
            'pentadbir_calon'           => $calonSu,
            'status_pengesahan'         => 'DISAHKAN',
            'dihantar_pengesahan_at'    => '2026-03-10 10:00:00',
            'surat_no_rujukan'          => 'JAWI.K.100-7/3 Jld.12 (202)',
            'surat_tarikh'              => '2026-03-15',
            'surat_ditandatangani_oleh' => $jawiUser?->id,
            'created_by'                => $userLama['setiausaha']->id,
        ]);
        $this->ciptaKehadiranDanPengesahan($m1Sesi2, $baharu, $userLama['setiausaha'], $jawiUser, true, '2026-03-15 11:30:00', 'BAHARU', $calonSu);

        // Cipta 5 rekod Serah Tugas MENUNGGU untuk demo Setuju Terima di /serah-tugas
        foreach ($baharu as $k => $info) {
            SurauPertukaranPentadbir::create([
                'surau_id'           => $surau->id,
                'agm_mesyuarat_id'   => $m1Sesi2->id,
                'role_slug'          => $info['role'],
                'surau_user_jawatan' => $info['pivot'],
                'dari_user_id'       => $userLama[$k]->id,
                'kepada_user_id'     => $userBaharu[$k]->id,
                'akaun_baharu'       => true,
                'calon_nama'         => $info['nama'],
                'calon_ic'           => $info['ic'],
                'calon_email'        => $info['email'],
                'calon_no_tel'       => $info['tel'],
                'calon_jawatan'      => $info['jawatan'],
                'status'             => 'MENUNGGU',
                'tamat_at'           => now()->addDays(SurauPertukaranPentadbir::TEMPOH_HARI),
                'diminta_oleh'       => $jawiUser?->id ?? $userLama['setiausaha']->id,
            ]);
        }
    }

    private function ciptaUser(string $nama, string $email, string $ic, string $tel, string $jawatan, ?int $roleId): User
    {
        $user = User::create([
            'name'                => $nama,
            'email'               => $email,
            'no_kad_pengenalan'   => $ic,
            'no_telefon_bimbit'   => $tel,
            'jawatan'             => $jawatan,
            'status_perkhidmatan' => 'LAIN_LAIN',
            'password'            => Hash::make(self::PASSWORD_DEMO),
            'is_active'           => true,
            'is_first_login'      => false,
            'activation_token'    => null,
        ]);

        if ($roleId) {
            $user->roles()->syncWithoutDetaching([$roleId]);
        }

        return $user;
    }

    private function pautSurauUser(int $surauId, int $userId, string $jawatan, bool $isActive): void
    {
        DB::table('surau_user')->updateOrInsert(
            ['surau_id' => $surauId, 'user_id' => $userId, 'jawatan' => $jawatan],
            ['is_active' => $isActive, 'created_at' => now(), 'updated_at' => now()]
        );
    }

    private function ciptaPermohonanDanSurau(array $data, Masjid $masjid, User $pentadbir, array $ahli, ?User $jawiUser): array
    {
        $app = Application::create([
            'reference_no'            => $data['reference_no'],
            'jenis'                   => 'BARU',
            'nama_surau'              => $data['nama_surau'],
            'kategori_surau'          => $data['kategori_surau'],
            'masjid_id'               => $masjid->id,
            'kariah_masjid'           => $masjid->nama_masjid,
            'no_tel_surau'            => $data['no_tel_surau'],
            'alamat_surau'            => $data['alamat_surau'],
            'alamat_surat'            => $data['alamat_surat'],
            'kawasan_surau'           => 'Taman Perumahan',
            'jarak_surau_berdekatan'  => 1.5,
            'nama_surau_berdekatan'   => 'Surau Berhampiran',
            'taraf_tapak'             => 'Dikhaskan',
            'no_lot_geran'            => 'PT DEMO 1001',
            'jenis_bangunan'          => 'Batu',
            'tingkat_bangunan'        => 'Setingkat',
            'tahun_didirikan'         => 2022,
            'jumlah_perbelanjaan'     => 180000.00,
            'nama_bank'               => $data['nama_bank'],
            'no_akaun_bank'           => $data['no_akaun_bank'],
            'penduduk_lelaki'         => 550,
            'penduduk_perempuan'      => 520,
            'kelas_pengajian_sebulan' => 8,
            'ceramah_sebulan'         => 4,
            'kelas_kanak_sebulan'     => 10,
            'sumber_kewangan'         => ['Kutipan Derma Jumaat & Harian', 'Sumbangan Penduduk Kariah'],
            'pemohon_nama'            => $ahli['setiausaha']['nama'],
            'pemohon_jawatan'         => 'Setiausaha',
            'pemohon_ic'              => $ahli['setiausaha']['ic'],
            'pemohon_email'           => $ahli['setiausaha']['email'],
            'pemohon_tel'             => $ahli['setiausaha']['tel'],
            'status'                  => 'APPROVED',
            'submitted_at'            => '2024-01-10 09:00:00',
            'user_id'                 => $pentadbir->id,
        ]);

        foreach (['pengerusi', 'setiausaha', 'bendahari'] as $k) {
            ApplicationCommittee::create([
                'application_id' => $app->id,
                'nama'           => $ahli[$k]['nama'],
                'ic_no'          => $ahli[$k]['ic'],
                'jawatan'        => $ahli[$k]['jawatan'],
                'alamat'         => $data['alamat_surau'],
                'no_tel'         => $ahli[$k]['tel'],
                'email'          => $ahli[$k]['email'],
                'is_applicant'   => $k === 'setiausaha',
            ]);
        }

        $penama = json_encode([
            ['jawatan' => 'Pengerusi',  'nama' => $ahli['pengerusi']['nama'],  'ic_no' => $ahli['pengerusi']['ic'],  'no_tel' => $ahli['pengerusi']['tel']],
            ['jawatan' => 'Setiausaha', 'nama' => $ahli['setiausaha']['nama'], 'ic_no' => $ahli['setiausaha']['ic'], 'no_tel' => $ahli['setiausaha']['tel']],
            ['jawatan' => 'Bendahari',  'nama' => $ahli['bendahari']['nama'],  'ic_no' => $ahli['bendahari']['ic'],  'no_tel' => $ahli['bendahari']['tel']],
        ]);

        $surau = Surau::create([
            'application_id'          => $app->id,
            'user_id'                 => $pentadbir->id,
            'masjid_id'               => $masjid->id,
            'no_rujukan_jawi'         => $data['no_rujukan_jawi'],
            'nama_surau'              => $data['nama_surau'],
            'kategori_surau'          => $data['kategori_surau'],
            'no_tel_surau'            => $data['no_tel_surau'],
            'alamat_surau'            => $data['alamat_surau'],
            'alamat_surat'            => $data['alamat_surat'],
            'kawasan_surau'           => 'Taman Perumahan',
            'jarak_surau_berdekatan'  => 1.5,
            'nama_surau_berdekatan'   => 'Surau Berhampiran',
            'taraf_tapak'             => 'Dikhaskan',
            'no_lot_geran'            => 'PT DEMO 1001',
            'jenis_bangunan'          => 'Batu',
            'tingkat_bangunan'        => 'Setingkat',
            'tahun_didirikan'         => 2022,
            'jumlah_perbelanjaan'     => 180000.00,
            'nama_bank'               => $data['nama_bank'],
            'no_akaun_bank'           => $data['no_akaun_bank'],
            'alamat_bank'             => 'Putrajaya',
            'penama_akaun'            => $penama,
            'tarikh_pembukaan_akaun'  => $data['tarikh_pembukaan_akaun'],
            'sumber_kewangan'         => ['Kutipan Derma Jumaat & Harian', 'Sumbangan Penduduk Kariah'],
            'penduduk_lelaki'         => 550,
            'penduduk_perempuan'      => 520,
            'kelas_pengajian_sebulan' => 8,
            'ceramah_sebulan'         => 4,
            'kelas_kanak_sebulan'     => 10,
            'status_maklumat'         => 'DIKEMASKINI_SEPENUHNYA',
            'maklumat_dikemaskini_at' => now(),
            'created_by'              => $jawiUser?->id ?? $pentadbir->id,
        ]);

        return [$app, $surau];
    }

    private function ciptaAjkSesi(Surau $surau, SurauAgmSesi $sesi, array $ahli, string $namaTimbalan, string $namaAjk): void
    {
        foreach (['pengerusi', 'setiausaha', 'bendahari', 'pemeriksa1', 'pemeriksa2'] as $k) {
            SurauCommittee::create([
                'surau_id'       => $surau->id,
                'agm_sesi_id'    => $sesi->id,
                'nama'           => $ahli[$k]['nama'],
                'ic_no'          => $ahli[$k]['ic'],
                'jawatan'        => $ahli[$k]['jawatan'],
                'alamat'         => $surau->alamat_surau,
                'no_tel'         => $ahli[$k]['tel'],
                'email'          => $ahli[$k]['email'],
                'is_system_user' => true,
            ]);
        }

        SurauCommittee::create([
            'surau_id'       => $surau->id,
            'agm_sesi_id'    => $sesi->id,
            'nama'           => $namaTimbalan,
            'ic_no'          => '840505145598',
            'jawatan'        => 'Timbalan Pengerusi',
            'alamat'         => $surau->alamat_surau,
            'no_tel'         => '0165550098',
            'email'          => 'timbalan.' . $sesi->id . '@surau.test',
            'is_system_user' => false,
        ]);

        SurauCommittee::create([
            'surau_id'       => $surau->id,
            'agm_sesi_id'    => $sesi->id,
            'nama'           => $namaAjk,
            'ic_no'          => '880707145599',
            'jawatan'        => 'AJK',
            'alamat'         => $surau->alamat_surau,
            'no_tel'         => '0165550099',
            'email'          => 'ajk.' . $sesi->id . '@surau.test',
            'is_system_user' => false,
        ]);
    }

    private function ciptaKehadiranDanPengesahan(
        SurauAgmMesyuarat $mesyuarat,
        array $ahli,
        User $penghantar,
        ?User $penyemak,
        bool $perluKewangan,
        string $disemakAt,
        string $pentadbirPilihan = 'KEKAL',
        ?array $pentadbirCalon = null
    ): void {
        foreach ($ahli as $info) {
            SurauAgmKehadiran::create([
                'agm_mesyuarat_id' => $mesyuarat->id,
                'nama'             => $info['nama'],
                'email'            => $info['email'],
                'created_by'       => $penghantar->id,
            ]);
        }

        SurauAgmPengesahan::create([
            'agm_mesyuarat_id'        => $mesyuarat->id,
            'pusingan'                => 1,
            'minit_status'            => 'DILULUSKAN',
            'laporan_kewangan_status' => $perluKewangan ? 'DILULUSKAN' : null,
            'ajk_status'              => $mesyuarat->bilangan === 1 ? 'DILULUSKAN' : null,
            'pentadbir_status'        => $mesyuarat->bilangan === 1 ? 'DILULUSKAN' : null,
            'pentadbir_pilihan'       => $mesyuarat->bilangan === 1 ? $pentadbirPilihan : null,
            'pentadbir_calon'         => $mesyuarat->bilangan === 1 ? $pentadbirCalon : null,
            'dihantar_oleh'           => $penghantar->id,
            'dihantar_at'             => $mesyuarat->dihantar_pengesahan_at ?? now(),
            'disemak_oleh'            => $penyemak?->id,
            'disemak_at'              => $disemakAt,
        ]);
    }

    /**
     * Jana tetapan tahunan, transaksi bulanan realistik berserta resit PDF,
     * dan rekod penutupan bulanan dengan penyata bank PDF yang tepat mengikut baki sebenar.
     */
    private function seedKewanganSetahun(
        Surau $surau,
        int $tahun,
        float $bakiAwalTunai,
        float $bakiAwalBank,
        array $bulanTransaksi,
        array $bulanDisahkan,
        array $bulanMenunggu,
        User $bendahari,
        User $pengerusi,
        string $prefix
    ): array {
        SurauKewanganV2Tetapan::create([
            'surau_id'        => $surau->id,
            'tahun'           => $tahun,
            'bulan_mula'      => 1,
            'baki_awal_tunai' => $bakiAwalTunai,
            'baki_awal_bank'  => $bakiAwalBank,
            'nama_bank'       => $surau->nama_bank,
            'no_akaun_bank'   => $surau->no_akaun_bank,
        ]);

        $resitPdf = $this->janaPdf("kewangan_v2_resit/{$prefix}_resit_{$tahun}.pdf", "Contoh Resit / Baucar Bayaran ({$tahun})", $surau->nama_surau, 'Dokumen sokongan resit rasmi bagi transaksi buku tunai surau.');
        $totalPendapatan = 0.0;
        $totalPerbelanjaan = 0.0;

        foreach ($bulanTransaksi as $b) {
            $kod = sprintf('%04d-%02d', $tahun, $b);
            $tabungJumaat = 950.00 + (($b % 4) * 150.00);
            $infaqBank = 1200.00 + (($b % 3) * 250.00);
            $elaunImam = 600.00;
            $utilitiBank = 320.00 + (($b % 3) * 45.00);
            $depositBank = 400.00;

            $rows = [
                [
                    'tarikh' => sprintf('%04d-%02d-05', $tahun, $b),
                    'jenis' => 'PENDAPATAN',
                    'kategori' => 'Kutipan Tabung Jumaat',
                    'kaedah_bayaran' => 'TUNAI',
                    'keterangan' => "Kutipan Tabung Jumaat Minggu 1 ({$kod})",
                    'jumlah' => $tabungJumaat,
                    'no_resit_baucar' => sprintf('RES-%d%02d-01', $tahun, $b),
                ],
                [
                    'tarikh' => sprintf('%04d-%02d-10', $tahun, $b),
                    'jenis' => 'PENDAPATAN',
                    'kategori' => 'Sumbangan / Infaq Awam',
                    'kaedah_bayaran' => 'BANK',
                    'keterangan' => "Sumbangan Infaq Kariah Melalui Pemindahan Bank ({$kod})",
                    'jumlah' => $infaqBank,
                    'no_resit_baucar' => sprintf('RES-%d%02d-02', $tahun, $b),
                ],
                [
                    'tarikh' => sprintf('%04d-%02d-15', $tahun, $b),
                    'jenis' => 'PINDAHAN',
                    'kategori' => 'Deposit Tunai ke Akaun Bank',
                    'kaedah_bayaran' => 'TUNAI_KE_BANK',
                    'keterangan' => "Deposit tunai kutipan ke akaun bank surau ({$kod})",
                    'jumlah' => $depositBank,
                    'no_resit_baucar' => sprintf('DEP-%d%02d-01', $tahun, $b),
                ],
                [
                    'tarikh' => sprintf('%04d-%02d-20', $tahun, $b),
                    'jenis' => 'PERBELANJAAN',
                    'kategori' => 'Elaun Imam & Bilal',
                    'kaedah_bayaran' => 'TUNAI',
                    'keterangan' => "Elaun bertugas Imam dan Bilal ({$kod})",
                    'jumlah' => $elaunImam,
                    'no_resit_baucar' => sprintf('BVC-%d%02d-01', $tahun, $b),
                ],
                [
                    'tarikh' => sprintf('%04d-%02d-25', $tahun, $b),
                    'jenis' => 'PERBELANJAAN',
                    'kategori' => 'Bil Utiliti (Elektrik TNB)',
                    'kaedah_bayaran' => 'BANK',
                    'keterangan' => "Bayaran bil elektrik surau ({$kod})",
                    'jumlah' => $utilitiBank,
                    'no_resit_baucar' => sprintf('BVC-%d%02d-02', $tahun, $b),
                ],
            ];

            foreach ($rows as $row) {
                SurauKewanganV2Transaksi::create([
                    'surau_id'        => $surau->id,
                    'tarikh'          => $row['tarikh'],
                    'bulan_tahun'     => $kod,
                    'jenis'           => $row['jenis'],
                    'kategori'        => $row['kategori'],
                    'kaedah_bayaran'  => $row['kaedah_bayaran'],
                    'keterangan'      => $row['keterangan'],
                    'jumlah'          => $row['jumlah'],
                    'no_resit_baucar' => $row['no_resit_baucar'],
                    'fail_resit_path' => $resitPdf,
                    'created_by'      => $bendahari->id,
                ]);
            }

            $totalPendapatan += $tabungJumaat + $infaqBank;
            $totalPerbelanjaan += $elaunImam + $utilitiBank;
        }

        $penyataBankPdf = $this->janaPdf("kewangan_v2_penyata_bank/{$prefix}_penyata_bank_{$tahun}.pdf", "Salinan Penyata Bank Rasmi ({$tahun})", $surau->nama_surau, "No. Akaun: {$surau->no_akaun_bank} ({$surau->nama_bank}).");

        $pecahanAkhir = ['akhir_tunai' => $bakiAwalTunai, 'akhir_bank' => $bakiAwalBank, 'akhir_jumlah' => $bakiAwalTunai + $bakiAwalBank];
        foreach (array_unique(array_merge($bulanDisahkan, $bulanMenunggu)) as $b) {
            $kod = sprintf('%04d-%02d', $tahun, $b);
            $pecahan = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, $kod, false);
            $disahkan = in_array($b, $bulanDisahkan, true);
            $tarikhAkhirBulan = Carbon::create($tahun, $b, 1)->endOfMonth();

            SurauKewanganV2TutupBulan::create([
                'surau_id'               => $surau->id,
                'bulan_tahun'            => $kod,
                'baki_bawa_kehadapan'    => $pecahan['bf_jumlah'],
                'jumlah_pendapatan'      => $pecahan['bulan_pendapatan'],
                'jumlah_perbelanjaan'    => $pecahan['bulan_perbelanjaan'],
                'baki_akhir_buku'        => $pecahan['akhir_jumlah'],
                'baki_akhir_tunai'       => $pecahan['akhir_tunai'],
                'baki_akhir_bank'        => $pecahan['akhir_bank'],
                'nama_bank'              => $surau->nama_bank,
                'no_akaun_bank'          => $surau->no_akaun_bank,
                'baki_penyata_bank'      => $pecahan['akhir_bank'],
                'fail_penyata_bank_path' => $penyataBankPdf,
                'tarikh_penyata'         => $tarikhAkhirBulan->toDateString(),
                'perbezaan_rekod_bank'   => 0.00,
                'status'                 => $disahkan ? 'DISAHKAN' : 'MENUNGGU',
                'tarikh_dihantar'        => $tarikhAkhirBulan->copy()->addDays(3),
                'tarikh_disahkan'        => $disahkan ? $tarikhAkhirBulan->copy()->addDays(5) : null,
                'pengerusi_id'           => $disahkan ? $pengerusi->id : null,
            ]);

            $pecahanAkhir = $pecahan;
        }

        return [
            'pendapatan'   => round($totalPendapatan, 2),
            'perbelanjaan' => round($totalPerbelanjaan, 2),
            'akhir_tunai'  => $pecahanAkhir['akhir_tunai'],
            'akhir_bank'   => $pecahanAkhir['akhir_bank'],
            'akhir_jumlah' => $pecahanAkhir['akhir_jumlah'],
        ];
    }

    private function janaPdf(string $path, string $tajuk, string $namaSurau, string $isi): string
    {
        $tajukEsc = e($tajuk);
        $surauEsc = e($namaSurau);
        $isiEsc = e($isi);

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="ms">
        <head>
            <meta charset="utf-8">
            <style>
                body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; padding: 28px; }
                .header { border-bottom: 2px solid #1e40af; padding-bottom: 10px; margin-bottom: 18px; }
                .title { font-size: 16px; font-weight: bold; color: #1e3a8a; }
                .sub { font-size: 11px; color: #475569; margin-top: 4px; }
                .box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 14px; line-height: 1.6; }
                .note { margin-top: 24px; font-size: 10px; color: #64748b; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="title">{$tajukEsc}</div>
                <div class="sub">{$surauEsc} &bull; Sistem Pengurusan e-Surau JAWI</div>
            </div>
            <div class="box">{$isiEsc}</div>
            <div class="note">Dokumen contoh dijana automatik oleh DemoAgmKewanganSeeder untuk tujuan demonstrasi sistem.</div>
        </body>
        </html>
        HTML;

        $pdf = Pdf::loadHTML($html);
        Storage::disk('public')->put($path, $pdf->output());

        return $path;
    }
}
