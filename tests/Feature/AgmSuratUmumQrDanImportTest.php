<?php

namespace Tests\Feature;

use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\User;
use App\Services\AgmKehadiranImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AgmSuratUmumQrDanImportTest extends TestCase
{
    use RefreshDatabase;

    private function buatPentadbirDanMesyuarat(): array
    {
        $role = Role::firstOrCreate(['slug' => 'surau'], ['name' => 'Pentadbir Surau']);
        $user = User::create([
            'name'      => 'Setiausaha Surau Uji',
            'email'     => 'su.qr@test.my',
            'password'  => Hash::make('Rahsia123!'),
            'is_active' => true,
        ]);
        $user->roles()->attach($role->id);

        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);
        $surau = Surau::create([
            'nama_surau'       => 'Surau Al-Qalam',
            'kategori_surau'   => 'Surau Komuniti',
            'masjid_id'        => $masjid->id,
            'no_rujukan_jawi'  => 'JAWI/PJC/2026/055',
            'user_id'          => $user->id,
            'alamat_surau'     => 'Presint 11, Putrajaya',
            'status_maklumat'  => 'DIKEMASKINI_SEPENUHNYA',
        ]);

        $sesi = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => now()->year,
            'tahun_tamat' => now()->year + 2,
            'created_by'  => $user->id,
        ]);

        $mesyuarat = SurauAgmMesyuarat::create([
            'agm_sesi_id' => $sesi->id,
            'bilangan'    => 1,
            'tahun'       => now()->year,
            'tarikh'      => now()->addDays(7)->toDateString(),
            'masa'        => '09:00:00',
            'lokasi'      => 'Dewan Solat Utama Surau Al-Qalam',
            'created_by'  => $user->id,
        ]);

        return [$user, $surau, $mesyuarat];
    }

    public function test_surat_panggilan_umum_pdf_dan_poster_qr_berjaya_dijana(): void
    {
        [$user, $surau, $mesyuarat] = $this->buatPentadbirDanMesyuarat();

        // Halaman jemputan memaparkan kad edaran umum sambil mengekalkan fungsi lama
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.jemputan.index', $mesyuarat))
            ->assertOk()
            ->assertSee('Cetak Surat Panggilan Umum (PDF)')
            ->assertSee('Salin Teks Jemputan WhatsApp')
            ->assertSee('Tambah Jemputan Manual');

        // PDF Surat Panggilan Umum
        $respSurat = $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.jemputan.suratUmum', $mesyuarat));

        $respSurat->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respSurat->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $respSurat->getContent());

        // PDF Poster QR Kehadiran
        $respPoster = $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.kehadiran.posterQr', $mesyuarat));

        $respPoster->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respPoster->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $respPoster->getContent());
    }

    public function test_pendaftaran_kehadiran_awam_qr_tanpa_login_dan_suis_buka_tutup(): void
    {
        [$user, $surau, $mesyuarat] = $this->buatPentadbirDanMesyuarat();
        $token = $mesyuarat->pastikanTokenKehadiran();

        // Penduduk (tanpa login) buka borang QR dan daftar tanpa e-mel
        $this->get(route('agm.kehadiran.awam.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Surau Al-Qalam')
            ->assertSee('Sahkan Kehadiran Saya');

        $this->post(route('agm.kehadiran.awam.store', ['token' => $token]), [
            'nama'  => 'Haji Sulaiman bin Osman',
            'email' => '',
        ])->assertRedirect(route('agm.kehadiran.awam.show', ['token' => $token]))
          ->assertSessionHas('registered_name', 'Haji Sulaiman bin Osman');

        $this->assertDatabaseHas('surau_agm_kehadiran', [
            'agm_mesyuarat_id' => $mesyuarat->id,
            'nama'             => 'Haji Sulaiman bin Osman',
            'email'            => null,
        ]);

        // Daftar nama sama sekali lagi -> tidak cipta duplikasi
        $this->post(route('agm.kehadiran.awam.store', ['token' => $token]), [
            'nama'  => 'haji sulaiman bin osman',
            'email' => '',
        ])->assertRedirect(route('agm.kehadiran.awam.show', ['token' => $token]))
          ->assertSessionHas('already_registered');

        $this->assertEquals(1, $mesyuarat->kehadiran()->count());

        // Setiausaha tutup pendaftaran QR
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.kehadiran.qrToggle', $mesyuarat))
            ->assertRedirect(route('surau.agm.kehadiran.index', $mesyuarat));

        $mesyuarat->refresh();
        $this->assertFalse($mesyuarat->adalahPendaftaranQrTerbuka());

        // Percubaan daftar selepas ditutup ditolak
        $this->post(route('agm.kehadiran.awam.store', ['token' => $token]), [
            'nama' => 'Encik Lewat',
        ])->assertRedirect(route('agm.kehadiran.awam.show', ['token' => $token]))
          ->assertSessionHas('error');

        $this->assertDatabaseMissing('surau_agm_kehadiran', [
            'agm_mesyuarat_id' => $mesyuarat->id,
            'nama'             => 'Encik Lewat',
        ]);
    }

    public function test_import_kehadiran_csv_format_google_form_dan_excel_xlsx_templat(): void
    {
        [$user, $surau, $mesyuarat] = $this->buatPentadbirDanMesyuarat();

        // 1. Muat turun templat XLSX & CSV berjaya
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.kehadiran.templat', [$mesyuarat, 'xlsx']))
            ->assertOk();

        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.kehadiran.templat', [$mesyuarat, 'csv']))
            ->assertOk();

        // 2. Import CSV format eksport Google Form (ada lajur Timestamp, Nama Penuh, E-mel)
        $csvContent = "Timestamp,Nama Penuh,Alamat E-mel\n"
            . "2026-12-17 08:30:00,Encik Farid bin Karim,farid@test.my\n"
            . "2026-12-17 08:32:00,Puan Mariam binti Musa,tiada\n"
            . "2026-12-17 08:33:00,Encik Farid bin Karim,farid@test.my\n";

        $csvFile = UploadedFile::fake()->createWithContent('google-form.csv', $csvContent);

        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.kehadiran.import', $mesyuarat), [
                'fail_kehadiran' => $csvFile,
            ])
            ->assertRedirect(route('surau.agm.kehadiran.index', $mesyuarat))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('surau_agm_kehadiran', [
            'agm_mesyuarat_id' => $mesyuarat->id,
            'nama'             => 'Encik Farid bin Karim',
            'email'            => 'farid@test.my',
        ]);
        $this->assertDatabaseHas('surau_agm_kehadiran', [
            'agm_mesyuarat_id' => $mesyuarat->id,
            'nama'             => 'Puan Mariam binti Musa',
            'email'            => null,
        ]);
        $this->assertEquals(2, $mesyuarat->kehadiran()->count());

        // 3. Import fail Excel (.xlsx) dijana daripada templat sistem
        $xlsxBinary = app(AgmKehadiranImportService::class)->janaTemplatXlsx($mesyuarat);
        $xlsxFile = UploadedFile::fake()->createWithContent('kehadiran.xlsx', $xlsxBinary);

        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.kehadiran.import', $mesyuarat), [
                'fail_kehadiran' => $xlsxFile,
            ])
            ->assertRedirect(route('surau.agm.kehadiran.index', $mesyuarat))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('surau_agm_kehadiran', [
            'agm_mesyuarat_id' => $mesyuarat->id,
            'nama'             => 'Haji Ahmad bin Ali',
            'email'            => 'ahmad.ali@contoh.my',
        ]);
        $this->assertDatabaseHas('surau_agm_kehadiran', [
            'agm_mesyuarat_id' => $mesyuarat->id,
            'nama'             => 'Puan Siti Aminah binti Hassan',
            'email'            => null,
        ]);
        $this->assertEquals(4, $mesyuarat->kehadiran()->count());
    }
}
