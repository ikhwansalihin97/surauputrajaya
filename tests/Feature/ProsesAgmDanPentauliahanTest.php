<?php

namespace Tests\Feature;

use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauCommittee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProsesAgmDanPentauliahanTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $slug, string $nama, string $email): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $nama]);

        $user = User::create([
            'name'      => $nama,
            'email'     => $email,
            'password'  => Hash::make('Rahsia123!'),
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_aliran_agm_bil1_keputusan_disekat_tanpa_kehadiran_dan_sah_buka_surat_tauliah(): void
    {
        Mail::fake();
        Storage::fake('public');

        $jawi = $this->buatPengguna('jawi', 'Pentadbir JAWI', 'jawi.agm@test.my');
        $pentadbir = $this->buatPengguna('surau', 'Setiausaha Surau', 'su.agm@test.my');
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Tuanku Mizan', 'is_active' => true]);

        $surau = Surau::create([
            'user_id'         => $pentadbir->id,
            'masjid_id'       => $masjid->id,
            'nama_surau'      => 'Surau Al-Falah',
            'kategori_surau'  => 'Surau Komuniti',
            'alamat_surau'    => 'Presint 8, Putrajaya',
            'status_maklumat' => 'DIKEMASKINI_SEPENUHNYA',
        ]);

        $tahun = now()->year;

        // 3.1 Daftar Mesyuarat AGM Bil. 1
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.store'), [
                'bilangan' => 1,
                'tarikh'   => "{$tahun}-02-15",
                'masa'     => '09:00',
                'lokasi'   => 'Dewan Solat Utama',
            ])
            ->assertRedirect();

        $mesyuarat = SurauAgmMesyuarat::firstOrFail();
        $this->assertSame(1, (int) $mesyuarat->bilangan);

        // Sekatan: tidak boleh buka Keputusan (3.3) sebelum kehadiran direkodkan (3.2)
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.agm.keputusan.index', $mesyuarat))
            ->assertRedirect(route('surau.agm.kehadiran.index', $mesyuarat));

        // 3.2 Rekod kehadiran mesyuarat
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.kehadiran.store', $mesyuarat), [
                'kehadiran' => [
                    ['nama' => 'Ali bin Abu', 'email' => 'ali@test.my'],
                ],
            ])
            ->assertRedirect(route('surau.agm.kehadiran.index', $mesyuarat));

        // Bil. 1 kali pertama melarang muat naik laporan kewangan
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.keputusan.dokumen', $mesyuarat), [
                'fail_laporan_kewangan' => UploadedFile::fake()->create('kewangan.pdf', 50, 'application/pdf'),
            ])
            ->assertSessionHasErrors('fail_laporan_kewangan');

        // 3.3 Muat naik Minit Mesyuarat PDF
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.keputusan.dokumen', $mesyuarat), [
                'fail_minit' => UploadedFile::fake()->create('minit_agm.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect(route('surau.agm.keputusan.index', $mesyuarat));

        // Lengkapkan AJK wajib sesi AGM (4 jawatan wajib + 2 Pemeriksa) & kekalkan pentadbir
        foreach ([
            ['jawatan' => 'Pengerusi', 'nama' => 'Haji Salleh', 'ic_no' => '700101015001', 'no_tel' => '0123000001', 'email' => 'pengerusi.agm@test.my'],
            ['jawatan' => 'Timbalan Pengerusi', 'nama' => 'Haji Karim', 'ic_no' => '710101015002', 'no_tel' => '0123000002', 'email' => 'timb.agm@test.my'],
            ['jawatan' => 'Setiausaha', 'nama' => 'Setiausaha Surau', 'ic_no' => '720101015003', 'no_tel' => '0123000003', 'email' => 'su.agm@test.my'],
            ['jawatan' => 'Bendahari', 'nama' => 'Haji Mansor', 'ic_no' => '730101015004', 'no_tel' => '0123000004', 'email' => 'bendahari.agm@test.my'],
            ['jawatan' => 'Pemeriksa Kira-Kira 1', 'nama' => 'Encik Razak', 'ic_no' => '740101015005', 'no_tel' => '0123000005', 'email' => 'p1.agm@test.my'],
            ['jawatan' => 'Pemeriksa Kira-Kira 2', 'nama' => 'Encik Hafiz', 'ic_no' => '750101015006', 'no_tel' => '0123000006', 'email' => 'p2.kew@test.my'],
        ] as $ajk) {
            SurauCommittee::create([
                'surau_id'    => $surau->id,
                'agm_sesi_id' => $mesyuarat->agm_sesi_id,
                'nama'        => $ajk['nama'],
                'ic_no'       => $ajk['ic_no'],
                'no_tel'      => $ajk['no_tel'],
                'jawatan'     => $ajk['jawatan'],
                'email'       => $ajk['email'],
            ]);
        }

        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.keputusan.pentadbir', $mesyuarat), ['calon' => 'KEKAL'])
            ->assertRedirect();

        // Hantar ke JAWI untuk pengesahan
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.pengesahan.hantar', $mesyuarat))
            ->assertRedirect(route('surau.agm.pengesahan.index', $mesyuarat));

        $mesyuarat->refresh();
        $this->assertSame('MENUNGGU', $mesyuarat->status_pengesahan);

        // Sebelum disahkan JAWI -> cetak Surat Pentauliahan disekat (403)
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->get(route('laporan.agm.surat', $mesyuarat))
            ->assertForbidden();

        // 3.4 JAWI menolak item Minit -> status PERLU_PEMBETULAN
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.agm.putuskan', $mesyuarat), [
                'keputusan' => [
                    'minit'     => ['status' => 'DITOLAK', 'catatan' => 'Sila tandatangan minit'],
                    'ajk'       => ['status' => 'DILULUSKAN', 'catatan' => null],
                    'pentadbir' => ['status' => 'DILULUSKAN', 'catatan' => null],
                ],
            ])
            ->assertRedirect();

        $mesyuarat->refresh();
        $this->assertSame('PERLU_PEMBETULAN', $mesyuarat->status_pengesahan);

        // Surau betulkan minit & hantar semula (item ajk & pentadbir kekal DILULUSKAN)
        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.keputusan.dokumen', $mesyuarat), [
                'fail_minit' => UploadedFile::fake()->create('minit_sah.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->actingAs($pentadbir)
            ->withSession(['active_role' => 'surau'])
            ->post(route('surau.agm.pengesahan.hantar', $mesyuarat))
            ->assertRedirect();

        // JAWI luluskan minit -> keseluruhan menjadi DISAHKAN & no. surat tauliah dijana
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.agm.putuskan', $mesyuarat), [
                'keputusan' => [
                    'minit' => ['status' => 'DILULUSKAN', 'catatan' => null],
                ],
            ])
            ->assertRedirect();

        $mesyuarat->refresh();
        $this->assertSame('DISAHKAN', $mesyuarat->status_pengesahan);
        $this->assertNotEmpty($mesyuarat->surat_no_rujukan);
        $this->assertTrue($mesyuarat->bolehCetakPentauliahan());
    }
}
