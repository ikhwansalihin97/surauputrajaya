<?php

namespace Tests\Feature;

use App\Mail\PentadbirSurauSediaAdaMail;
use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProsesSurauSediaAdaTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenggunaDenganPeranan(string $slug, string $nama, string $email): User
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

    public function test_jawi_daftar_surau_sedia_ada_pentadbir_baharu_hantar_emel_pengaktifan(): void
    {
        Mail::fake();

        $jawi = $this->buatPenggunaDenganPeranan('jawi', 'Pentadbir JAWI', 'jawi@test.my');
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);

        $response = $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.surau.store'), [
                'nama_surau'       => 'Surau Al-Ikhlas',
                'kategori_surau'   => 'Surau Komuniti',
                'masjid_id'        => $masjid->id,
                'no_rujukan_jawi'  => 'JAWI/PJC/2026/001',
                'pentadbir_jenis'  => 'BAHARU',
                'pentadbir_nama'   => 'Ahmad Setiausaha',
                'pentadbir_ic'     => '900101015555',
                'pentadbir_email'  => 'ahmad.su@test.my',
                'pentadbir_tel'    => '0123456789',
                'pentadbir_jawatan'=> 'Setiausaha',
            ]);

        $response->assertRedirect(route('admin.jawi.surau.index'));

        $this->assertDatabaseHas('suraus', [
            'nama_surau'      => 'Surau Al-Ikhlas',
            'no_rujukan_jawi' => 'JAWI/PJC/2026/001',
        ]);

        $pentadbir = User::where('email', 'ahmad.su@test.my')->firstOrFail();
        $this->assertTrue((bool) $pentadbir->is_first_login);
        $this->assertNotEmpty($pentadbir->activation_token);
        $this->assertTrue($pentadbir->hasRole('surau'));

        Mail::assertSent(PentadbirSurauSediaAdaMail::class, fn ($m) => $m->hasTo('ahmad.su@test.my'));
    }

    public function test_jawi_daftar_surau_sedia_ada_pentadbir_sedia_ada_tiada_token_baharu(): void
    {
        Mail::fake();

        $jawi = $this->buatPenggunaDenganPeranan('jawi', 'Pentadbir JAWI', 'jawi2@test.my');
        $pentadbirSediaAda = $this->buatPenggunaDenganPeranan('surau', 'Pentadbir Sedia Ada', 'sediaada@test.my');
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Besi', 'is_active' => true]);

        $response = $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.surau.store'), [
                'nama_surau'        => 'Surau Al-Mizan',
                'kategori_surau'    => 'Surau Jumaat',
                'masjid_id'         => $masjid->id,
                'no_rujukan_jawi'   => 'JAWI/PJC/2026/002',
                'pentadbir_jenis'   => 'SEDIA_ADA',
                'pentadbir_user_id' => $pentadbirSediaAda->id,
                'pentadbir_jawatan' => 'Setiausaha',
            ]);

        $response->assertRedirect(route('admin.jawi.surau.index'));

        $this->assertDatabaseHas('suraus', [
            'nama_surau' => 'Surau Al-Mizan',
            'user_id'    => $pentadbirSediaAda->id,
        ]);

        $pentadbirSediaAda->refresh();
        $this->assertNull($pentadbirSediaAda->activation_token);
    }

    public function test_pengaktifan_token_tidak_sah_alih_ke_login_dan_token_sah_aktifkan_akaun(): void
    {
        // Token tidak sah -> alih ke /login dengan mesej ralat
        $this->get('/activate/token-palsu-123')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $token = Str::random(64);
        $user = User::create([
            'name'             => 'Calon Aktif',
            'email'            => 'calon@test.my',
            'password'         => Hash::make('sementara123'),
            'is_active'        => true,
            'is_first_login'   => true,
            'activation_token' => $token,
        ]);

        $this->post('/activate/' . $token, [
            'password'              => 'KataLaluan89!',
            'password_confirmation' => 'KataLaluan89!',
        ])->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertNull($user->activation_token);
        $this->assertFalse((bool) $user->is_first_login);
        $this->assertAuthenticatedAs($user);
    }

    public function test_middleware_wajibkan_pentadbir_surau_lengkapkan_profil_sebelum_akses_dashboard(): void
    {
        $user = $this->buatPenggunaDenganPeranan('surau', 'Setiausaha Baru', 'su.baru@test.my');
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Mahmoodiah', 'is_active' => true]);

        $surau = Surau::create([
            'user_id'         => $user->id,
            'masjid_id'       => $masjid->id,
            'nama_surau'      => 'Surau Presint 18',
            'kategori_surau'  => 'Surau Komuniti',
            'alamat_surau'    => '-',
            'status_maklumat' => 'BELUM_DIKEMASKINI',
        ]);

        // Belum lengkap profil -> dialih ke borang kemaskini profil surau
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('dashboard'))
            ->assertRedirect(route('surau.maklumat.edit'));

        // Lengkapkan profil penuh surau terus ke D1 (tanpa kelulusan JAWI)
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->put(route('surau.maklumat.update'), [
                'nama_surau'             => 'Surau Presint 18',
                'kategori_surau'         => 'Surau Komuniti',
                'masjid_id'              => $masjid->id,
                'no_tel_surau'           => '0388881234',
                'alamat_surau'           => 'Jalan P18, Putrajaya',
                'alamat_surat'           => 'Jalan P18, Putrajaya',
                'kawasan_surau'          => 'Kawasan Perumahan',
                'jarak_surau_berdekatan' => 1.5,
                'nama_surau_berdekatan'  => 'Surau Al-Iman',
                'taraf_tapak'            => 'Hak Milik Kerajaan',
                'jenis_bangunan'         => 'Bangunan Tetap',
                'tingkat_bangunan'       => '1 Tingkat',
                'tahun_didirikan'        => 2018,
                'jumlah_perbelanjaan'    => 150000,
                'penduduk_lelaki'        => 300,
                'penduduk_perempuan'     => 280,
            ])
            ->assertRedirect(route('surau.maklumat.edit'));

        $surau->refresh();
        $this->assertSame('DIKEMASKINI_SEPENUHNYA', $surau->status_maklumat);

        // Selepas lengkap -> boleh akses dashboard
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('dashboard'))
            ->assertOk();
    }
}
