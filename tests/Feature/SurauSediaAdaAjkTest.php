<?php

namespace Tests\Feature;

use App\Mail\AgmDihantarUntukPengesahanMail;
use App\Mail\PengesahanAgmMail;
use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\Tetapan;
use App\Models\User;
use App\Services\PengesahanAgmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SurauSediaAdaAjkTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenggunaDenganPeranan(string $slug, string $nama, string $email, ?string $ic = null): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $nama]);

        $user = User::create([
            'name'              => $nama,
            'email'             => $email,
            'no_kad_pengenalan' => $ic,
            'password'          => Hash::make('Rahsia123!'),
            'is_active'         => true,
        ]);

        $user->roles()->attach($role->id);

        return $user;
    }

    private function buatSurauSediaAdaLengkap(User $pentadbir): Surau
    {
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);

        return Surau::create([
            'nama_surau'       => 'Surau Sedia Ada Al-Huda',
            'kategori_surau'   => 'Surau Komuniti',
            'masjid_id'        => $masjid->id,
            'no_rujukan_jawi'  => 'JAWI/PJC/2026/099',
            'user_id'          => $pentadbir->id,
            'alamat_surau'     => 'No 10, Presint 9, 62250 Putrajaya',
            'alamat_surat'     => 'No 10, Presint 9, 62250 Putrajaya',
            'kawasan_surau'    => 'Perumahan',
            'taraf_tapak'      => 'Tanah Kerajaan',
            'jenis_bangunan'   => 'Konkrit',
            'tingkat_bangunan' => 1,
            'status_maklumat'  => 'DIKEMASKINI_SEPENUHNYA',
        ]);
    }

    private function payloadAjkLengkap(User $setiausaha, int $tahunMula, array $tambahan = []): array
    {
        return array_merge([
            'tahun_mula'              => $tahunMula,
            'surat_pentauliahan_lama' => UploadedFile::fake()->create('surat-pentauliahan-lama.pdf', 120, 'application/pdf'),
            'utama' => [
                0 => [
                    'nama'   => 'Haji Ismail Pengerusi',
                    'ic_no'  => '700101015111',
                    'no_tel' => '0121111111',
                    'alamat' => 'Presint 9, Putrajaya',
                    'email'  => 'pengerusi.huda@test.my',
                ],
                1 => [
                    'nama'   => 'Encik Kamal Timbalan',
                    'ic_no'  => '750202025222',
                    'no_tel' => '0122222222',
                    'alamat' => 'Presint 9, Putrajaya',
                    'email'  => 'timbalan.huda@test.my',
                ],
                2 => [
                    'nama'   => $setiausaha->name,
                    'ic_no'  => $setiausaha->no_kad_pengenalan,
                    'no_tel' => '0123333333',
                    'alamat' => 'Presint 9, Putrajaya',
                    'email'  => $setiausaha->email,
                ],
                3 => [
                    'nama'   => 'Puan Aminah Bendahari',
                    'ic_no'  => '800404045444',
                    'no_tel' => '0124444444',
                    'alamat' => 'Presint 9, Putrajaya',
                    'email'  => 'bendahari.huda@test.my',
                ],
            ],
            'pemeriksa' => [
                0 => [
                    'nama'   => 'Encik Rashid Pemeriksa 1',
                    'ic_no'  => '820505055555',
                    'no_tel' => '0125555555',
                    'alamat' => 'Presint 9, Putrajaya',
                    'email'  => 'pemeriksa1.huda@test.my',
                ],
                1 => [
                    'nama'   => 'Puan Salma Pemeriksa 2',
                    'ic_no'  => '830606065666',
                    'no_tel' => '0126666666',
                    'alamat' => 'Presint 9, Putrajaya',
                    'email'  => 'pemeriksa2.huda@test.my',
                ],
            ],
        ], $tambahan);
    }

    public function test_surau_sedia_ada_papar_borang_ajk_semasa_dan_wajib_muat_naik_surat_pentauliahan_pdf(): void
    {
        $pentadbir = $this->buatPenggunaDenganPeranan('surau', 'Setiausaha Al-Huda', 'su.huda@test.my', '850303035333');
        $this->buatSurauSediaAdaLengkap($pentadbir);

        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.jawatankuasa.edit'))
            ->assertOk()
            ->assertSee('PENDAFTARAN AJK PENGGAL SEMASA (SURAU SEDIA ADA)')
            ->assertSee('Salinan Surat Pentauliahan AJK Sedia Ada (PDF)');

        // Hantar tanpa fail PDF -> mesti gagal validasi
        $payloadTanpaPdf = $this->payloadAjkLengkap($pentadbir, now()->year);
        unset($payloadTanpaPdf['surat_pentauliahan_lama']);

        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.jawatankuasa.sedia-ada.store'), $payloadTanpaPdf)
            ->assertSessionHasErrors('surat_pentauliahan_lama');
    }

    public function test_aliran_penuh_daftar_ajk_sedia_ada_dan_pengesahan_jawi_aktifkan_akaun_tanpa_usik_bil_surat(): void
    {
        Mail::fake();
        Storage::fake('local');

        $jawi = $this->buatPenggunaDenganPeranan('jawi', 'Pentadbir JAWI', 'jawi.ajk@test.my');
        $pentadbir = $this->buatPenggunaDenganPeranan('surau', 'Setiausaha Al-Huda', 'su.huda@test.my', '850303035333');
        $surau = $this->buatSurauSediaAdaLengkap($pentadbir);

        Role::firstOrCreate(['slug' => 'pengerusi'], ['name' => 'Pengerusi']);
        Role::firstOrCreate(['slug' => 'bendahari'], ['name' => 'Bendahari']);
        Role::firstOrCreate(['slug' => 'pemeriksa'], ['name' => 'Pemeriksa']);

        Tetapan::simpan('surat.bil_seterusnya', '15');

        $tahunKedua = now()->year - 1;
        $resp = $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.jawatankuasa.sedia-ada.store'), $this->payloadAjkLengkap($pentadbir, $tahunKedua, [
                'agm_bil2_selesai_sebelum_sistem' => 0,
            ]));

        $mesyuarat = SurauAgmMesyuarat::firstOrFail();
        $resp->assertRedirect(route('surau.agm.pengesahan.index', $mesyuarat));

        $this->assertTrue($mesyuarat->isBawaKeHadapan());
        $this->assertFalse($mesyuarat->agm_bil2_selesai_sebelum_sistem);
        $this->assertEquals('MENUNGGU', $mesyuarat->status_pengesahan);
        $this->assertTrue($mesyuarat->adaSuratPentauliahanLama());
        Storage::disk('local')->assertExists($mesyuarat->surat_pentauliahan_lama_path);

        Mail::assertSent(AgmDihantarUntukPengesahanMail::class, fn ($m) => $m->hasTo($jawi->email));

        // Pentadbir JAWI boleh buka PDF surat pentauliahan lama
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->get(route('surau.agm.surat-pentauliahan-lama', $mesyuarat))
            ->assertOk();

        // Pentadbir JAWI sahkan kesemua item (minit = surat lama, ajk, pentadbir)
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.agm.putuskan', $mesyuarat), [
                'keputusan' => [
                    'minit'     => ['status' => 'DILULUSKAN', 'catatan' => 'Surat pentauliahan sah'],
                    'ajk'       => ['status' => 'DILULUSKAN', 'catatan' => null],
                    'pentadbir' => ['status' => 'DILULUSKAN', 'catatan' => null],
                ],
            ])
            ->assertRedirect(route('admin.jawi.agm.show', $mesyuarat));

        $mesyuarat->refresh();
        $surau->refresh();

        $this->assertEquals('DISAHKAN', $mesyuarat->status_pengesahan);
        // Tidak menjana surat janaan sistem & tidak menggerakkan kaunter bil surat JAWI
        $this->assertFalse($mesyuarat->bolehCetakPentauliahan());
        $this->assertNull($mesyuarat->surat_no_rujukan);
        $this->assertEquals('15', Tetapan::ambil('surat.bil_seterusnya'));
        // Penama akaun bank dikemaskini & permintaan serah tugas 4 jawatan kewangan dicipta
        $this->assertNotEmpty($surau->penama_akaun);
        $this->assertEquals(4, $mesyuarat->pertukaranPentadbir()->count());

        Mail::assertSent(PengesahanAgmMail::class, fn ($m) => $m->hasTo($pentadbir->email));

        // Selepas disahkan, /surau/jawatankuasa kembali mod baca sahaja (bukan borang onboarding)
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.jawatankuasa.edit'))
            ->assertOk()
            ->assertSee('Rekod AJK Penggal Semasa Disahkan JAWI')
            ->assertDontSee('Hantar Rekod AJK Semasa untuk Pengesahan JAWI');

        // AGM seterusnya secara automatik membuka Bil. 2 bagi sesi tahunKedua
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.create'))
            ->assertOk()
            ->assertSee('Bil. 2');
    }

    public function test_cara_a_tahun_terakhir_automatik_selesai_sesi_lama_dan_buka_agm_bil_1_baharu(): void
    {
        Mail::fake();
        Storage::fake('local');

        $jawi = $this->buatPenggunaDenganPeranan('jawi', 'Pentadbir JAWI', 'jawi.tamat@test.my');
        $pentadbir = $this->buatPenggunaDenganPeranan('surau', 'Setiausaha Tamat', 'su.tamat@test.my', '860707075777');
        $this->buatSurauSediaAdaLengkap($pentadbir);

        $tahunTerakhirMula = now()->year - 2; // cth. 2024/2026
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.jawatankuasa.sedia-ada.store'), $this->payloadAjkLengkap($pentadbir, $tahunTerakhirMula, [
                'agm_bil2_selesai_sebelum_sistem' => 0, // pelayan mesti paksa jadi true!
            ]));

        $mesyuarat = SurauAgmMesyuarat::firstOrFail();
        $this->assertTrue($mesyuarat->agm_bil2_selesai_sebelum_sistem);

        // JAWI sahkan
        app(PengesahanAgmService::class)->putuskan($mesyuarat, [
            'minit'     => ['status' => 'DILULUSKAN'],
            'ajk'       => ['status' => 'DILULUSKAN'],
            'pentadbir' => ['status' => 'DILULUSKAN'],
        ], $jawi);

        // Sebaik disahkan, /surau/agm/rekod terus buka AGM Bil. 1 bagi penggal baharu (tahunSemasa / tahunSemasa+2)
        $sesiBaharu = now()->year . '/' . (now()->year + 2);
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.create'))
            ->assertOk()
            ->assertSee($sesiBaharu);
    }

    public function test_kelonggaran_muat_naik_penyata_luar_sistem_hanya_untuk_tahun_sebelum_surau_didaftar(): void
    {
        $pentadbir = $this->buatPenggunaDenganPeranan('surau', 'Setiausaha Kew', 'su.kew@test.my', '870808085888');
        $surau = $this->buatSurauSediaAdaLengkap($pentadbir);

        // Sesi tahun lalu (tahun_mula = tahun semasa - 1) -> Bil. 2 membentangkan tahun (tahun semasa - 1) < tahun created_at
        $sesiLama = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => now()->year - 1,
            'tahun_tamat' => now()->year + 1,
        ]);

        $agmBil2Lama = SurauAgmMesyuarat::create([
            'agm_sesi_id' => $sesiLama->id,
            'bilangan'    => 2,
            'tahun'       => now()->year,
            'tarikh'      => now()->toDateString(),
            'masa'        => '09:00:00',
            'lokasi'      => 'Dewan Surau',
            'minit_path'  => 'agm_minit/test.pdf',
            'laporan_kewangan_path' => 'agm_laporan_kewangan/teraudit-lama.pdf',
        ]);

        $this->assertTrue($agmBil2Lama->bolehMuatNaikPenyataLuarSistem());
        // PengesahanAgmService::kekurangan tidak menyekat dengan semakan audit V2 kerana PDF luar sistem telah dimuat naik
        $this->assertEmpty(app(PengesahanAgmService::class)->kekurangan($agmBil2Lama, $surau));

        // Untuk sesi tahun semasa (tahunKewangan === now()->year === created_at->year), TIDAK dibenarkan langkau V2
        $sesiSemasa = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => now()->year,
            'tahun_tamat' => now()->year + 2,
        ]);
        $agmBil2Semasa = SurauAgmMesyuarat::create([
            'agm_sesi_id' => $sesiSemasa->id,
            'bilangan'    => 2,
            'tahun'       => now()->year + 1,
            'tarikh'      => now()->addYear()->toDateString(),
            'masa'        => '09:00:00',
            'lokasi'      => 'Dewan Surau',
            'minit_path'  => 'agm_minit/test2.pdf',
            'laporan_kewangan_path' => 'agm_laporan_kewangan/test2.pdf',
        ]);

        $this->assertFalse($agmBil2Semasa->bolehMuatNaikPenyataLuarSistem());
        $this->assertNotEmpty(app(PengesahanAgmService::class)->kekurangan($agmBil2Semasa, $surau));
    }
}
