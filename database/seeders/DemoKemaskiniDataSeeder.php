<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\ApplicationAppointment;
use App\Models\ApplicationConfirmation;
use App\Models\ApplicationDocument;
use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmPengesahan;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Melengkapkan data demo sedia ada supaya konsisten, mempunyai semua fail sokongan PDF,
 * spesimen tandatangan PNG pegawai, variasi peringkat aliran kerja, AGM MENUNGGU,
 * serta contoh Surau Sedia Ada untuk pembentangan.
 *
 * Selamat dijalankan berulang kali (idempoten):
 *   php artisan db:seed --class=DemoKemaskiniDataSeeder
 */
class DemoKemaskiniDataSeeder extends Seeder
{
    public function run(): void
    {
        $jawiUser = User::whereHas('roles', fn ($q) => $q->where('slug', 'jawi'))->orderBy('id')->first();
        $masjidUser = User::whereHas('roles', fn ($q) => $q->where('slug', 'masjid'))
            ->whereDoesntHave('roles', fn ($q) => $q->where('slug', 'admin'))
            ->orderBy('id')
            ->first() ?? $jawiUser;

        $masjidPutra = Masjid::where('nama_masjid', 'like', '%Putra%')->first() ?? Masjid::orderBy('id')->first();
        $masjidMizan = Masjid::where('nama_masjid', 'like', '%Mizan%')->first() ?? Masjid::orderBy('id')->skip(1)->first() ?? $masjidPutra;
        $masjidMahmoodiah = Masjid::where('nama_masjid', 'like', '%Mahmoodiah%')->first() ?? Masjid::orderBy('id')->skip(2)->first() ?? $masjidPutra;

        DB::transaction(function () use ($jawiUser, $masjidUser, $masjidPutra, $masjidMizan, $masjidMahmoodiah) {
            // ── CADANGAN A: LENGKAPKAN PERMOHONAN #4 & #5 (APPROVED) ──
            $this->lengkapkanPermohonanDiluluskan('DEMO-AGM-KEW-01', $masjidPutra, $jawiUser, $masjidUser, 'JAWI/PJM/03/001 (01)', '2024-01-18');
            $this->lengkapkanPermohonanDiluluskan('DEMO-AGM-KEW-02', $masjidMizan, $jawiUser, $masjidUser, 'JAWI/PJM/03/001 (02)', '2024-01-22');

            // ── CADANGAN B: PELBAGAIKAN PERINGKAT PERMOHONAN #1, #2 & #3 ──
            $this->tetapkanPeringkatDemo123($masjidPutra, $masjidMizan, $jawiUser, $masjidUser);

            // ── CADANGAN D: TAMBAH AGM MENUNGGU + SURAU SEDIA ADA ──
            $this->tambahAgmMenungguSurau1($jawiUser);
            $this->tambahContohSurauSediaAda($masjidMahmoodiah, $jawiUser);

            // ── CADANGAN C: JANA SPESIMEN TANDATANGAN PNG UNTUK SEMUA PEGAWAI DEMO (TERMASUK SURAU SEDIA ADA) ──
            $this->lengkapkanTandatanganPegawai();
        });

        // Kosongkan cache PDF penyata tahunan V2 supaya dijana semula bersama tandatangan baharu
        $local = Storage::disk('local');
        foreach (['kewangan_v2/penyata_pdf', 'kewangan_v2/penyata'] as $dir) {
            if ($local->exists($dir)) {
                foreach ($local->files($dir) as $f) {
                    $local->delete($f);
                }
            }
        }

        if ($this->command) {
            $this->command->info('DemoKemaskiniDataSeeder selesai: semua dokumen sokongan, status fasa, tandatangan PNG, AGM MENUNGGU dan Surau Sedia Ada berjaya diselaraskan.');
        }
    }

    private function lengkapkanPermohonanDiluluskan(
        string $refNo,
        Masjid $masjid,
        User $jawiUser,
        User $masjidUser,
        string $noRujSurat,
        string $tarikhSurat
    ): void {
        $app = Application::with(['documents', 'committees'])->where('reference_no', $refNo)->first();
        if (!$app) {
            return;
        }

        $app->update([
            'masjid_id'                            => $masjid->id,
            'kariah_masjid'                        => $masjid->nama_masjid,
            'status'                               => 'APPROVED',
            'surat_pendaftaran_no_rujukan'         => $app->surat_pendaftaran_no_rujukan ?: $noRujSurat,
            'surat_pendaftaran_tarikh'             => $app->surat_pendaftaran_tarikh ?: $tarikhSurat,
            'surat_pendaftaran_ditandatangani_oleh' => $app->surat_pendaftaran_ditandatangani_oleh ?: $jawiUser->id,
        ]);

        // 1. Pastikan 6 dokumen sokongan wujud + disahkan
        $senaraiJenis = [
            'SALINAN_SENARAI_AJK' => 'Senarai AJK Penaja Surau',
            'MINIT_MESYUARAT'     => 'Minit Mesyuarat Penubuhan Surau',
            'IC_PENGERUSI'        => 'Salinan Kad Pengenalan Pengerusi',
            'IC_SETIAUSAHA'       => 'Salinan Kad Pengenalan Setiausaha',
            'IC_BENDAHARI'        => 'Salinan Kad Pengenalan Bendahari',
            'PENGESAHAN_KIBLAT'   => 'Sijil Pengesahan Arah Kiblat',
        ];

        $slugRef = Str::slug($refNo);
        $disk = Storage::disk('public');

        foreach ($senaraiJenis as $jenis => $tajuk) {
            $path = 'dokumen_surau/' . strtolower($jenis) . '_' . $slugRef . '.pdf';
            if (!$disk->exists($path)) {
                $this->janaPdfRingkas($disk, $path, $tajuk, $app->nama_surau, "No. Rujukan Permohonan: {$app->reference_no}\nKariah Masjid: {$masjid->nama_masjid}\nStatus: Disemak dan disahkan oleh Pentadbir JAWI.");
            }

            ApplicationDocument::updateOrCreate(
                ['application_id' => $app->id, 'jenis_dokumen' => $jenis],
                [
                    'fail_path'      => $path,
                    'fail_nama_asal' => str_replace(' ', '_', $tajuk) . '_' . $refNo . '.pdf',
                    'is_disahkan'    => true,
                    'disahkan_oleh'  => $jawiUser->id,
                    'disahkan_at'    => now()->subDays(30),
                ]
            );
        }

        // 2. Lengkapkan pengesahan 3 peringkat (JAWI -> MASJID -> ZON) + Temujanji Lawatan
        ApplicationConfirmation::updateOrCreate(
            ['application_id' => $app->id, 'peringkat' => 'JAWI'],
            [
                'status'       => 'APPROVED',
                'confirmed_by' => $jawiUser->id,
                'catatan'      => 'Semua maklumat dan 6 dokumen sokongan telah disemak serta didapati lengkap. Kariah ditetapkan di bawah ' . $masjid->nama_masjid . '.',
                'confirmed_at' => now()->subDays(30),
            ]
        );

        ApplicationConfirmation::updateOrCreate(
            ['application_id' => $app->id, 'peringkat' => 'MASJID'],
            [
                'status'       => 'APPROVED',
                'confirmed_by' => $masjidUser->id,
                'catatan'      => 'Pihak pengurusan ' . $masjid->nama_masjid . ' menyokong penuh pendaftaran surau ini demi kemaslahatan penduduk setempat.',
                'confirmed_at' => now()->subDays(25),
            ]
        );

        ApplicationAppointment::updateOrCreate(
            ['application_id' => $app->id],
            [
                'tarikh_temujanji' => now()->subDays(20)->toDateString(),
                'masa_temujanji'   => '10:00',
                'tempat'           => $app->alamat_surau ?: $app->nama_surau,
                'catatan'          => 'Lawatan tapak bersama pegawai unit masjid JAWI dan wakil kariah.',
                'ditetapkan_oleh'  => $jawiUser->id,
            ]
        );

        ApplicationConfirmation::updateOrCreate(
            ['application_id' => $app->id, 'peringkat' => 'ZON'],
            [
                'status'       => 'APPROVED',
                'confirmed_by' => $jawiUser->id,
                'catatan'      => 'Lawatan tapak telah dijalankan dan premis surau memenuhi syarat pendaftaran JAWI Putrajaya.',
                'confirmed_at' => now()->subDays(18),
            ]
        );
    }

    private function tetapkanPeringkatDemo123(
        Masjid $masjidPutra,
        Masjid $masjidMizan,
        User $jawiUser,
        User $masjidUser
    ): void {
        // #1 SURAU-DEMO01: Kekalkan Fasa 1 (PENDING, belum ada kariah, 6/6 dokumen belum disahkan)
        if ($app1 = Application::where('reference_no', 'SURAU-DEMO01')->first()) {
            $app1->update([
                'status'        => 'PENDING',
                'masjid_id'     => null,
                'kariah_masjid' => null,
            ]);
            ApplicationConfirmation::where('application_id', $app1->id)->delete();
            ApplicationAppointment::where('application_id', $app1->id)->delete();
            ApplicationDocument::where('application_id', $app1->id)->update([
                'is_disahkan'   => false,
                'disahkan_oleh' => null,
                'disahkan_at'   => null,
            ]);
        }

        // #2 SURAU-DEMO02: Selesai Fasa 1 JAWI -> Menunggu Sokongan Masjid Putra
        if ($app2 = Application::where('reference_no', 'SURAU-DEMO02')->first()) {
            $app2->update([
                'status'        => 'PENDING',
                'masjid_id'     => $masjidPutra->id,
                'kariah_masjid' => $masjidPutra->nama_masjid,
            ]);
            ApplicationDocument::where('application_id', $app2->id)->update([
                'is_disahkan'   => true,
                'disahkan_oleh' => $jawiUser->id,
                'disahkan_at'   => now()->subDays(3),
            ]);
            ApplicationConfirmation::where('application_id', $app2->id)
                ->whereIn('peringkat', ['MASJID', 'ZON'])->delete();
            ApplicationAppointment::where('application_id', $app2->id)->delete();

            ApplicationConfirmation::updateOrCreate(
                ['application_id' => $app2->id, 'peringkat' => 'JAWI'],
                [
                    'status'       => 'APPROVED',
                    'confirmed_by' => $jawiUser->id,
                    'catatan'      => 'Dokumen sokongan dan butiran permohonan lengkap. Kariah ditetapkan di bawah ' . $masjidPutra->nama_masjid . ' untuk sokongan Pentadbir Masjid.',
                    'confirmed_at' => now()->subDays(3),
                ]
            );
        }

        // #3 SURAU-DEMO03: Selesai Fasa 1 JAWI + Fasa 2 Masjid + Temujanji Lawatan -> Sedia Kelulusan Akhir Fasa 3
        if ($app3 = Application::where('reference_no', 'SURAU-DEMO03')->first()) {
            $app3->update([
                'status'        => 'PENDING',
                'masjid_id'     => $masjidMizan->id,
                'kariah_masjid' => $masjidMizan->nama_masjid,
            ]);
            ApplicationDocument::where('application_id', $app3->id)->update([
                'is_disahkan'   => true,
                'disahkan_oleh' => $jawiUser->id,
                'disahkan_at'   => now()->subDays(7),
            ]);
            ApplicationConfirmation::where('application_id', $app3->id)
                ->where('peringkat', 'ZON')->delete();

            ApplicationConfirmation::updateOrCreate(
                ['application_id' => $app3->id, 'peringkat' => 'JAWI'],
                [
                    'status'       => 'APPROVED',
                    'confirmed_by' => $jawiUser->id,
                    'catatan'      => 'Semua 6 dokumen sokongan telah disemak dan disahkan lengkap. Dimajukan ke ' . $masjidMizan->nama_masjid . '.',
                    'confirmed_at' => now()->subDays(7),
                ]
            );

            ApplicationConfirmation::updateOrCreate(
                ['application_id' => $app3->id, 'peringkat' => 'MASJID'],
                [
                    'status'       => 'APPROVED',
                    'confirmed_by' => $masjidUser->id,
                    'catatan'      => 'Disokong oleh ' . $masjidMizan->nama_masjid . '. Kedudukan surau strategik dan memberi manfaat kepada komuniti Presint 18.',
                    'confirmed_at' => now()->subDays(5),
                ]
            );

            ApplicationAppointment::updateOrCreate(
                ['application_id' => $app3->id],
                [
                    'tarikh_temujanji' => now()->subDays(2)->toDateString(),
                    'masa_temujanji'   => '09:30',
                    'tempat'           => $app3->alamat_surau ?: $app3->nama_surau,
                    'catatan'          => 'Lawatan verifikasi tapak dan kemudahan surau bersama Pengerusi & Setiausaha penaja.',
                    'ditetapkan_oleh'  => $jawiUser->id,
                ]
            );
        }
    }

    private function lengkapkanTandatanganPegawai(): void
    {
        $local = Storage::disk('local');
        $users = User::with('roles')
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', ['jawi', 'masjid', 'pengerusi', 'bendahari', 'pemeriksa', 'surau']))
            ->get();

        foreach ($users as $u) {
            $perluJana = blank($u->tandatangan_path) || !$local->exists($u->tandatangan_path);
            $blok = $u->blok_tandatangan;

            if (blank($blok)) {
                $rolePertama = $u->roles->first()?->name ?? 'Pegawai Surau';
                $blok = $rolePertama . "\nWilayah Persekutuan Putrajaya";
            }

            if ($perluJana) {
                $path = 'tandatangan/demo_sig_user_' . $u->id . '.png';
                $pngBinary = $this->binaImejTandatanganPng($u->name, $u->id);
                $local->put($path, $pngBinary);
                $u->update([
                    'tandatangan_path' => $path,
                    'blok_tandatangan' => $blok,
                ]);
            } elseif (blank($u->blok_tandatangan)) {
                $u->update(['blok_tandatangan' => $blok]);
            }
        }
    }

    private function tambahAgmMenungguSurau1(User $jawiUser): void
    {
        $surau1 = Surau::where('no_rujukan_jawi', 'JAWI/DEMO-KEW/01')->first();
        if (!$surau1) {
            return;
        }

        $sesi = SurauAgmSesi::where('surau_id', $surau1->id)
            ->where('tahun_mula', 2024)
            ->first();
        if (!$sesi) {
            return;
        }

        $pub = Storage::disk('public');
        $minitPath = 'agm/demo_minit_surau1_bil2_2025.pdf';
        $kewPath = 'agm/demo_kewangan_surau1_bil2_2025.pdf';

        if (!$pub->exists($minitPath)) {
            $this->janaPdfRingkas($pub, $minitPath, 'MINIT MESYUARAT AGUNG TAHUNAN BIL. 2 (2025)', $surau1->nama_surau, "Sesi Penggal: {$sesi->label}\nTarikh: 15 Februari 2026\nLokasi: Dewan Solat Utama {$surau1->nama_surau}\nStatus: Dihantar untuk pengesahan Pentadbir JAWI.");
        }
        if (!$pub->exists($kewPath)) {
            $this->janaPdfRingkas($pub, $kewPath, 'LAPORAN KEWANGAN DIAUDIT TAHUN 2025', $surau1->nama_surau, "Sesi Penggal: {$sesi->label}\nTahun Kewangan: 2025\nDisahkan oleh Pengerusi dan diperakukan oleh Pemeriksa Kira-Kira 1 & 2.");
        }

        $suId = $surau1->user_id ?: $jawiUser->id;

        $mesy = SurauAgmMesyuarat::updateOrCreate(
            ['agm_sesi_id' => $sesi->id, 'bilangan' => 2],
            [
                'tahun'                  => 2025,
                'tarikh'                 => '2026-02-15',
                'masa'                   => '09:00',
                'lokasi'                 => 'Dewan Solat Utama ' . $surau1->nama_surau,
                'minit_path'             => $minitPath,
                'laporan_kewangan_path'  => $kewPath,
                'status_pengesahan'      => 'MENUNGGU',
                'dihantar_pengesahan_at' => now()->subDays(2),
                'created_by'             => $suId,
            ]
        );

        SurauAgmPengesahan::updateOrCreate(
            ['agm_mesyuarat_id' => $mesy->id, 'pusingan' => 1],
            [
                'minit_status'            => 'MENUNGGU',
                'laporan_kewangan_status' => 'MENUNGGU',
                'ajk_status'              => null,
                'pentadbir_status'        => null,
                'dihantar_oleh'           => $suId,
                'dihantar_at'             => now()->subDays(2),
            ]
        );
    }

    private function tambahContohSurauSediaAda(Masjid $masjid, User $jawiUser): void
    {
        $roleSurau = Role::where('slug', 'surau')->first();
        if (!$roleSurau) {
            return;
        }

        $suSediaAda = User::updateOrCreate(
            ['email' => 'demo.sediaada.su@surau.test'],
            [
                'name'                => 'Encik Zamri bin Abdullah',
                'no_kad_pengenalan'   => '780412145521',
                'no_telefon_bimbit'   => '0193456788',
                'jawatan'             => 'Setiausaha Surau',
                'status_perkhidmatan' => 'LAIN_LAIN',
                'password'            => Hash::make('password123'),
                'is_active'           => true,
                'is_first_login'      => false,
                'google2fa_enabled'   => false,
                'activation_token'    => null,
            ]
        );
        $suSediaAda->roles()->syncWithoutDetaching([$roleSurau->id]);

        $local = Storage::disk('local');
        $suratDaftarLamaPath = 'surat-pendaftaran-lama/demo_surau_alfalah_p8.pdf';
        if (!$local->exists($suratDaftarLamaPath)) {
            $this->janaPdfRingkas($local, $suratDaftarLamaPath, 'SURAT PENGESAHAN PENDAFTARAN SURAU (REKOD LAMA)', 'Surau Al-Falah Presint 8', "No. Pendaftaran Rasmi JAWI: JAWI/SRU/2018/0088\nKariah: {$masjid->nama_masjid}\nKategori: Surau Jumaat\nCatatan: Salinan surat pendaftaran asal surau sedia ada.");
        }

        $surau = Surau::updateOrCreate(
            ['no_rujukan_jawi' => 'JAWI/SRU/2018/0088'],
            [
                'application_id'              => null,
                'user_id'                     => $suSediaAda->id,
                'created_by'                  => $jawiUser->id,
                'masjid_id'                   => $masjid->id,
                'nama_surau'                  => 'Surau Al-Falah Presint 8',
                'kategori_surau'              => 'Surau Jumaat',
                'no_tel_surau'                => '0388887654',
                'alamat_surau'                => 'Jalan P8C/2, Presint 8, 62250 Putrajaya, Wilayah Persekutuan Putrajaya',
                'alamat_surat'                => 'Jalan P8C/2, Presint 8, 62250 Putrajaya, Wilayah Persekutuan Putrajaya',
                'kawasan_surau'               => 'Taman Perumahan',
                'jarak_surau_berdekatan'      => 1.9,
                'nama_surau_berdekatan'       => 'Surau Al-Mizan Presint 8',
                'taraf_tapak'                 => 'Dikhaskan',
                'no_lot_geran'                => 'LOT 8012 (Tapak Surau Presint 8)',
                'jenis_bangunan'              => 'Batu',
                'tingkat_bangunan'            => 'Dua Tingkat',
                'tahun_didirikan'             => 2017,
                'jumlah_perbelanjaan'         => 420000.00,
                'nama_bank'                   => 'Bank Islam Malaysia Berhad',
                'no_akaun_bank'               => '16018010099887',
                'tarikh_pembukaan_akaun'      => '2018-04-10',
                'alamat_bank'                 => 'Cawangan Presint 8, Putrajaya',
                'penduduk_lelaki'             => 920,
                'penduduk_perempuan'          => 880,
                'kelas_pengajian_sebulan'     => 16,
                'ceramah_sebulan'             => 4,
                'kelas_kanak_sebulan'         => 12,
                'sumber_kewangan'             => ['Kutipan Tabung Jumaat', 'Sumbangan Penduduk Kariah'],
                'surat_pendaftaran_lama_path' => $suratDaftarLamaPath,
                'status_maklumat'             => 'DIKEMASKINI_SEPENUHNYA',
                'maklumat_dikemaskini_at'     => now()->subDays(4),
            ]
        );

        // Sesi 2025/2027 Bawa Ke Hadapan (MENUNGGU pengesahan JAWI)
        $sesi = SurauAgmSesi::updateOrCreate(
            ['surau_id' => $surau->id, 'tahun_mula' => 2025],
            ['tahun_tamat' => 2027, 'created_by' => $suSediaAda->id]
        );

        $suratTauliahLamaPath = 'surat-pentauliahan-lama/demo_tauliah_alfalah_2025_2027.pdf';
        if (!$local->exists($suratTauliahLamaPath)) {
            $this->janaPdfRingkas($local, $suratTauliahLamaPath, 'SURAT PENTAULIAHAN AJK SURAU SEDIA ADA', $surau->nama_surau, "No. Pendaftaran JAWI: {$surau->no_rujukan_jawi}\nTempoh Penggal: 2025/2027\nSalinan surat pentauliahan rasmi JAWI yang dimuat naik bagi tujuan verifikasi AJK penggal semasa.");
        }

        $mesy = SurauAgmMesyuarat::updateOrCreate(
            ['agm_sesi_id' => $sesi->id, 'bilangan' => 1],
            [
                'adalah_bawa_ke_hadapan'       => true,
                'agm_bil2_selesai_sebelum_sistem' => false,
                'tahun'                        => 2025,
                'tarikh'                       => '2025-02-10',
                'masa'                         => '09:00',
                'lokasi'                       => 'Rekod AJK Sedia Ada (Bawa Ke Hadapan)',
                'surat_pentauliahan_lama_path' => $suratTauliahLamaPath,
                'pentadbir_pilihan'            => 'KEKAL',
                'status_pengesahan'            => 'MENUNGGU',
                'dihantar_pengesahan_at'       => now()->subDay(),
                'created_by'                   => $suSediaAda->id,
            ]
        );

        // 7 AJK penggal semasa
        if (SurauCommittee::where('agm_sesi_id', $sesi->id)->count() === 0) {
            $ajkList = [
                ['Haji Ismail bin Yusof',          '680511145101', 'Pengerusi',            '0123344551', 'demo.sediaada.pengerusi@surau.test',  true],
                ['Encik Zamri bin Abdullah',       '780412145521', 'Setiausaha',           '0193456788', 'demo.sediaada.su@surau.test',         true],
                ['Puan Hamidah binti Mansor',      '740822145332', 'Bendahari',            '0137788992', 'demo.sediaada.bendahari@surau.test',  true],
                ['Encik Shahrul Nizam bin Kassim', '810315145411', 'Pemeriksa Kira-Kira 1','0172233445', 'demo.sediaada.pemeriksa1@surau.test', true],
                ['Puan Rozita binti Ahmad',        '820719145622', 'Pemeriksa Kira-Kira 2','0169988774', 'demo.sediaada.pemeriksa2@surau.test', true],
                ['Haji Rahman bin Latiff',         '660901145809', 'Timbalan Pengerusi',   '0126677883', null,                                  false],
                ['Encik Firdaus bin Azhar',        '850120145713', 'AJK',                  '0145566779', null,                                  false],
            ];
            foreach ($ajkList as [$nama, $ic, $jawatan, $tel, $emel, $sys]) {
                SurauCommittee::create([
                    'surau_id'       => $surau->id,
                    'agm_sesi_id'    => $sesi->id,
                    'nama'           => $nama,
                    'ic_no'          => $ic,
                    'jawatan'        => $jawatan,
                    'alamat'         => 'Presint 8, 62250 Putrajaya',
                    'no_tel'         => $tel,
                    'email'          => $emel,
                    'is_system_user' => $sys,
                ]);
            }
        }

        SurauAgmPengesahan::updateOrCreate(
            ['agm_mesyuarat_id' => $mesy->id, 'pusingan' => 1],
            [
                'ajk_status'        => 'MENUNGGU',
                'pentadbir_status'  => 'MENUNGGU',
                'pentadbir_pilihan' => 'KEKAL',
                'dihantar_oleh'     => $suSediaAda->id,
                'dihantar_at'       => now()->subDay(),
            ]
        );
    }

    private function janaPdfRingkas($disk, string $path, string $tajuk, string $namaSurau, string $isi): void
    {
        $isiHtml = nl2br(e($isi));
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            body { font-family: Helvetica, Arial, sans-serif; color: #1e293b; font-size: 12px; line-height: 1.6; padding: 24px; }
            .hdr { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 18px; }
            .hdr h2 { margin: 0 0 4px 0; color: #1e3a8a; font-size: 15px; }
            .box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 14px; border-radius: 4px; }
            .ft { margin-top: 32px; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
        </style></head><body>
            <div class="hdr">
                <h2>' . e($tajuk) . '</h2>
                <div><strong>' . e($namaSurau) . '</strong> &mdash; JAWI Putrajaya</div>
            </div>
            <div class="box">' . $isiHtml . '</div>
            <div class="ft">Dokumen contoh rasmi untuk tujuan demonstrasi Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya.</div>
        </body></html>';

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        $disk->put($path, $pdf->output());
    }

    /**
     * Bina imej tandatangan PNG (latar telus, dakwat biru gelap korporat) menggunakan PHP GD.
     */
    private function binaImejTandatanganPng(string $nama, int $seed): string
    {
        $w = 320;
        $h = 100;
        $img = imagecreatetruecolor($w, $h);
        imagesavealpha($img, true);
        imagealphablending($img, false);
        $transparent = imagecolorallocatealpha($img, 255, 255, 255, 127);
        imagefill($img, 0, 0, $transparent);
        imagealphablending($img, true);

        $ink = imagecolorallocate($img, 18, 42, 96);
        $inkSoft = imagecolorallocatealpha($img, 18, 42, 96, 40);
        imagesetthickness($img, 3);

        // Lukis lengkung tandatangan bergaya berdasarkan seed pengguna
        $prevX = 34;
        $prevY = 62;
        $waves = 5 + ($seed % 3);
        for ($i = 1; $i <= 70; $i++) {
            $t = $i / 70;
            $x = (int) (34 + $t * 230 + sin($t * M_PI * $waves + $seed) * 6);
            $y = (int) (54 + sin($t * M_PI * $waves + ($seed * 1.3)) * (16 - $t * 7) - cos($t * M_PI * 2) * 5);
            imageline($img, $prevX, $prevY, $x, $y, $ink);
            $prevX = $x;
            $prevY = $y;
        }

        // Garisan bawah kemas (flourish)
        imagesetthickness($img, 2);
        imageline($img, 42, 76, 265, 70 + ($seed % 6), $inkSoft);

        // Inisial ringkas halus di hujung
        $inisial = strtoupper(substr(preg_replace('/^(Haji|Hajah|Puan|Encik|Dato\'|Tuan|Ustaz|Imam)\s+/i', '', trim($nama)), 0, 2));
        imagestring($img, 3, 272, 66, $inisial, $inkSoft);

        ob_start();
        imagepng($img);
        $data = ob_get_clean();
        imagedestroy($img);

        return (string) $data;
    }
}
