<?php

namespace Tests\Feature;

use App\Mail\PermohonanBaharuMail;
use App\Models\Application;
use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProsesPermohonanBaharuTest extends TestCase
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

    public function test_aliran_permohonan_surau_baharu_hingga_kelulusan_akhir_jawi(): void
    {
        Mail::fake();
        Storage::fake('public');

        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);
        $adminMasjid = $this->buatPengguna('masjid', 'Pentadbir Masjid', 'masjid.p1@test.my');
        $adminMasjid->masjids()->attach($masjid->id);

        $jawi = $this->buatPengguna('jawi', 'Pentadbir JAWI', 'jawi.p1@test.my');

        // 1.1 Tetamu hantar permohonan pendaftaran surau baharu
        $response = $this->post(route('permohonan.store'), [
            'nama_surau'             => 'Surau Al-Qalam',
            'kategori_surau'         => 'Surau Komuniti',
            'masjid_id'              => $masjid->id,
            'no_tel_surau'           => '0388887777',
            'alamat_surau'           => 'Presint 15, Putrajaya',
            'alamat_surat'           => 'Presint 15, Putrajaya',
            'kawasan_surau'          => 'Kawasan Perumahan',
            'jarak_surau_berdekatan' => 2.0,
            'nama_surau_berdekatan'  => 'Surau Al-Hikmah',
            'taraf_tapak'            => 'Hak Milik Kerajaan',
            'jenis_bangunan'         => 'Bangunan Tetap',
            'tingkat_bangunan'       => '1 Tingkat',
            'tahun_didirikan'        => 2024,
            'jumlah_perbelanjaan'    => 120000,
            'belum_ada_akaun_bank'   => 1,
            'penduduk_lelaki'        => 250,
            'penduduk_perempuan'     => 240,
            'sumber_kewangan'        => ['Sumbangan Awam'],
            'ajk_nama'               => ['Encik Pengerusi', 'Encik Setiausaha', 'Encik Bendahari'],
            'ajk_ic'                 => ['800101015001', '820202025002', '840303035003'],
            'ajk_jawatan'            => ['Pengerusi', 'Setiausaha', 'Bendahari'],
            'ajk_alamat'             => ['Presint 15A', 'Presint 15B', 'Presint 15C'],
            'ajk_tel'                => ['0121111111', '0122222222', '0123333333'],
            'ajk_email'              => ['pengerusi@test.my', 'pemohon.p1@test.my', 'bendahari@test.my'],
            'pemohon_index'          => 1,
            'minit_mesyuarat'        => UploadedFile::fake()->create('minit.pdf', 50, 'application/pdf'),
            'ic_pengerusi'           => UploadedFile::fake()->create('ic1.pdf', 50, 'application/pdf'),
            'ic_setiausaha'          => UploadedFile::fake()->create('ic2.pdf', 50, 'application/pdf'),
            'ic_bendahari'           => UploadedFile::fake()->create('ic3.pdf', 50, 'application/pdf'),
            'pengesahan_kiblat'      => UploadedFile::fake()->create('kiblat.pdf', 50, 'application/pdf'),
            'akuan_pengesahan'       => '1',
        ]);

        $response->assertRedirect(route('portal'))->assertSessionHas('reference_no');

        $app = Application::where('nama_surau', 'Surau Al-Qalam')->firstOrFail();
        $this->assertSame('PENDING', $app->status);
        $this->assertSame('pemohon.p1@test.my', $app->pemohon_email);
        $this->assertCount(3, $app->committees);
        $this->assertCount(6, $app->documents);
        $this->assertTrue($app->documents->contains('jenis_dokumen', 'SALINAN_SENARAI_AJK'));

        Mail::assertSent(PermohonanBaharuMail::class);

        // Semakan status awam: nombor rujukan palsu kekal buka modal & papar ralat, manakala sah berjaya
        $this->from(route('portal'))
            ->get(route('permohonan.semak', ['reference_no' => 'SURAU-999999']))
            ->assertRedirect(route('portal'))
            ->assertSessionHas('semak_modal_open', true)
            ->assertSessionHas('semak_error');

        $this->get(route('permohonan.semak', ['reference_no' => $app->reference_no]))->assertOk();

        // 1.2 Pentadbir Masjid mengesahkan permohonan
        $this->actingAs($adminMasjid)
            ->withSession(['active_role' => 'masjid'])
            ->post(route('admin.masjid.pengesahan.sahkan', $app->id), ['catatan_masjid' => 'Disokong kariah'])
            ->assertRedirect();

        $app->refresh();
        $this->assertSame('APPROVED', $app->masjidConfirmation?->status);

        // 1.3 Pentadbir JAWI mengesahkan semakan dokumen, menetapkan temujanji & keputusan akhir
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.pengesahan.sahkan', $app->id), [
                'status_jawi'  => 'APPROVED',
                'catatan_jawi' => 'Dokumen lengkap',
            ])
            ->assertRedirect();

        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.pengesahan.temujanji', $app->id), [
                'tarikh_temujanji' => now()->addDays(3)->toDateString(),
                'masa_temujanji'   => '10:00',
                'tempat_temujanji' => 'Tapak Surau Presint 15',
            ])
            ->assertRedirect();

        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.pengesahan.keputusanAkhir', $app->id), [
                'status'             => 'APPROVED',
                'pengesahan_lawatan' => '1',
                'no_rujukan_jawi'    => 'JAWI/PJC/2026/099',
            ])
            ->assertRedirect(route('admin.jawi.pengesahan.show', $app->id));

        $app->refresh();
        $this->assertSame('APPROVED', $app->status);

        // Wujud rekod rasmi Surau (D1) & akaun Pentadbir Surau baharu + token pengaktifan (D4)
        $surau = Surau::where('application_id', $app->id)->firstOrFail();
        $this->assertSame('JAWI/PJC/2026/099', $surau->no_rujukan_jawi);

        $pentadbirBaru = User::where('email', 'pemohon.p1@test.my')->firstOrFail();
        $this->assertTrue($pentadbirBaru->hasRole('surau'));
        $this->assertNotEmpty($pentadbirBaru->activation_token);
    }
}
