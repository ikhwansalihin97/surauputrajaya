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
        // Token tidak sah -> alih ke halaman mohon semula pautan pengaktifan dengan mesej ralat
        $this->get('/activate/token-palsu-123')
            ->assertRedirect(route('account.activate.resend.form'))
            ->assertSessionHas('error');

        // 1. Akaun tanpa No. K/P -> perlu sahkan alamat e-mel berdaftar
        $token = Str::random(64);
        $user = User::create([
            'name'             => 'Calon Aktif',
            'email'            => 'calon@test.my',
            'password'         => Hash::make('sementara123'),
            'is_active'        => true,
            'is_first_login'   => true,
            'activation_token' => $token,
        ]);

        // E-mel salah ditolak
        $this->post('/activate/' . $token, [
            'email'                 => 'salah@test.my',
            'password'              => 'KataLaluan89!',
            'password_confirmation' => 'KataLaluan89!',
        ])->assertSessionHasErrors('email');

        // E-mel sepadan -> berjaya aktifkan akaun & bersihkan token + tempoh sah
        $this->post('/activate/' . $token, [
            'email'                 => 'calon@test.my',
            'password'              => 'KataLaluan89!',
            'password_confirmation' => 'KataLaluan89!',
        ])->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertNull($user->activation_token);
        $this->assertNull($user->activation_token_expires_at);
        $this->assertFalse((bool) $user->is_first_login);
        $this->assertAuthenticatedAs($user);
    }

    public function test_pengaktifan_sahkan_ic_tamat_tempoh_7_hari_serta_hantar_semula_layan_diri_dan_admin(): void
    {
        Mail::fake();

        $tokenLama = Str::random(64);
        $calon = User::create([
            'name'                        => 'Setiausaha Baharu',
            'no_kad_pengenalan'           => '850101145678',
            'email'                       => 'su.aktif@test.my',
            'password'                    => Hash::make('sementara123'),
            'is_active'                   => true,
            'is_first_login'              => true,
            'activation_token'            => $tokenLama,
            'activation_token_expires_at' => now()->subDay(),
        ]);

        // 1. Token tamat tempoh -> alih ke borang mohon semula dengan amaran
        $this->get('/activate/' . $tokenLama)
            ->assertRedirect(route('account.activate.resend.form'))
            ->assertSessionHas('warning');

        // 2. Layan diri dengan No. K/P salah -> mesej generik (anti-enumeration) & tiada e-mel dihantar
        $this->post(route('account.activate.resend.send'), [
            'email'             => 'su.aktif@test.my',
            'no_kad_pengenalan' => '999999999999',
        ])->assertRedirect(route('account.activate.resend.form'))
            ->assertSessionHas('status');

        Mail::assertNotSent(\App\Mail\HantarSemulaPengaktifanMail::class);

        // 3. Layan diri dengan E-mel + No. K/P sepadan -> token baharu 7 hari & e-mel dihantar
        $this->post(route('account.activate.resend.send'), [
            'email'             => 'su.aktif@test.my',
            'no_kad_pengenalan' => '850101145678',
        ])->assertRedirect(route('account.activate.resend.form'))
            ->assertSessionHas('status');

        Mail::assertSent(\App\Mail\HantarSemulaPengaktifanMail::class, 1);

        $calon->refresh();
        $this->assertNotSame($tokenLama, $calon->activation_token);
        $this->assertFalse($calon->isActivationTokenExpired());

        // 4. Admin Sistem juga boleh hantar semula pautan pengaktifan daripada /admin/users
        $admin = $this->buatPenggunaDenganPeranan('admin', 'Pentadbir Sistem', 'admin.aktif@test.my');
        $tokenSebelumAdmin = $calon->activation_token;

        $this->actingAs($admin)
            ->withSession(['active_role' => 'admin'])
            ->post(route('admin.users.resendActivation', $calon->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(\App\Mail\HantarSemulaPengaktifanMail::class, 2);

        $calon->refresh();
        $tokenSah = $calon->activation_token;
        $this->assertNotSame($tokenSebelumAdmin, $tokenSah);
        $this->assertFalse($calon->isActivationTokenExpired());

        // Log keluar admin, uji pengaktifan oleh calon dengan IC salah dahulu kemudian IC betul
        auth()->logout();

        $this->get('/activate/' . $tokenSah)
            ->assertOk()
            ->assertSee('No. Kad Pengenalan');

        $this->post('/activate/' . $tokenSah, [
            'no_kad_pengenalan'     => '850101149999',
            'password'              => 'RahsiaBaharu99!',
            'password_confirmation' => 'RahsiaBaharu99!',
        ])->assertSessionHasErrors('no_kad_pengenalan');

        $this->post('/activate/' . $tokenSah, [
            'no_kad_pengenalan'     => '850101145678',
            'password'              => 'RahsiaBaharu99!',
            'password_confirmation' => 'RahsiaBaharu99!',
        ])->assertRedirect(route('dashboard'));

        $calon->refresh();
        $this->assertNull($calon->activation_token);
        $this->assertNull($calon->activation_token_expires_at);
        $this->assertAuthenticatedAs($calon);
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

        // Halaman maklumat surau memaparkan Kariah Masjid secara baca-sahaja tanpa dropdown ubah suai
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('surau.maklumat.edit'))
            ->assertOk()
            ->assertSee($masjid->nama_masjid)
            ->assertDontSee('name="masjid_id"', false);

        $masjidLain = Masjid::create(['nama_masjid' => 'Masjid Lain Putrajaya', 'is_active' => true]);

        // Lengkapkan profil penuh surau terus ke D1 (cubaan tukar masjid_id mesti diabaikan)
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->put(route('surau.maklumat.update'), [
                'nama_surau'             => 'Surau Presint 18',
                'kategori_surau'         => 'Surau Komuniti',
                'masjid_id'              => $masjidLain->id,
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
        $this->assertSame($masjid->id, (int) $surau->masjid_id);

        // Selepas lengkap -> boleh akses dashboard
        $this->actingAs($user)
            ->withSession(['active_role' => 'surau'])
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_semakan_pertindihan_no_kp_dan_emel_sekat_sebelum_simpan_ajk(): void
    {
        $su = $this->buatPenggunaDenganPeranan('surau', 'Setiausaha Surau', 'su.konflik@test.my');
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);

        $surau = Surau::create([
            'user_id'          => $su->id,
            'masjid_id'        => $masjid->id,
            'nama_surau'       => 'Surau Al-Qamar',
            'kategori_surau'   => 'Surau Komuniti',
            'alamat_surau'     => 'Presint 5',
            'alamat_surat'     => 'Presint 5',
            'kawasan_surau'    => 'Kawasan Perumahan',
            'taraf_tapak'      => 'Hak Milik Kerajaan',
            'jenis_bangunan'   => 'Bangunan Tetap',
            'tingkat_bangunan' => '1 Tingkat',
            'tahun_didirikan'  => 2021,
            'status_maklumat'  => 'DIKEMASKINI_SEPENUHNYA',
        ]);

        \App\Models\SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => 2026,
            'tahun_tamat' => 2028,
            'created_by'  => $su->id,
        ]);

        // Pengguna sedia ada dalam DB dengan IC 777777777777 & e-mel asal@test.my
        User::create([
            'name'              => 'Pengguna Sedia Ada',
            'no_kad_pengenalan' => '777777777777',
            'email'             => 'asal@test.my',
            'password'          => Hash::make('Rahsia123!'),
            'is_active'         => true,
        ]);

        $payload = function (string $icPengerusi, string $emelPengerusi): array {
            return [
                'utama' => [
                    ['nama' => 'Pengerusi Uji', 'ic_no' => $icPengerusi, 'no_tel' => '0123000001', 'email' => $emelPengerusi],
                    ['nama' => 'Timbalan Uji', 'ic_no' => '820101145002', 'no_tel' => '0123000002', 'email' => 'timb.uji@test.my'],
                    ['nama' => 'Setiausaha Uji', 'ic_no' => '830101145003', 'no_tel' => '0123000003', 'email' => 'su.konflik@test.my'],
                    ['nama' => 'Bendahari Uji', 'ic_no' => '840101145004', 'no_tel' => '0123000004', 'email' => 'ben.uji@test.my'],
                ],
            ];
        };

        // 1. IC sedia ada (777777777777) dengan e-mel berbeza -> DISEKAT sebelum simpan
        $this->actingAs($su)->withSession(['active_role' => 'surau'])
            ->put(route('surau.jawatankuasa.update'), $payload('777777777777', 'pengerusi.lain@test.my'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('surau_committees', ['email' => 'pengerusi.lain@test.my']);

        // 2. E-mel sedia ada (asal@test.my) dengan IC berbeza -> DISEKAT sebelum simpan
        $this->actingAs($su)->withSession(['active_role' => 'surau'])
            ->put(route('surau.jawatankuasa.update'), $payload('810101145999', 'asal@test.my'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('surau_committees', ['ic_no' => '810101145999']);

        // 3. IC + E-mel sepadan dengan akaun sedia ada (individu yang sama) -> DIBENARKAN
        $this->actingAs($su)->withSession(['active_role' => 'surau'])
            ->put(route('surau.jawatankuasa.update'), $payload('777777777777', 'asal@test.my'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('surau_committees', [
            'surau_id' => $surau->id,
            'ic_no'    => '777777777777',
            'email'    => 'asal@test.my',
        ]);
    }

    public function test_surau_sedia_ada_simpan_draf_medan_sejarah_pilihan_kunci_identiti_dan_surat_lama(): void
    {
        Mail::fake();
        \Illuminate\Support\Facades\Storage::fake('local');

        $jawi = $this->buatPenggunaDenganPeranan('jawi', 'Pegawai JAWI Surau', 'jawi.legacy@test.my');
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);
        $masjidLain = Masjid::create(['nama_masjid' => 'Masjid Tuanku Mizan', 'is_active' => true]);

        $adminMasjid = $this->buatPenggunaDenganPeranan('masjid', 'Pentadbir Masjid Putra', 'masjid.legacy@test.my');
        $adminMasjid->masjids()->attach($masjid->id);
        $adminMasjidLain = $this->buatPenggunaDenganPeranan('masjid', 'Pentadbir Masjid Lain', 'masjid.lain.legacy@test.my');
        $adminMasjidLain->masjids()->attach($masjidLain->id);

        // 1. JAWI daftar surau sedia ada bersama muat naik salinan surat pendaftaran lama (PDF)
        $failLama = \Illuminate\Http\UploadedFile::fake()->create('surat-lama-jawi.pdf', 120, 'application/pdf');
        $this->actingAs($jawi)->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.surau.store'), [
                'nama_surau'             => 'Surau A Sedia Ada',
                'kategori_surau'         => 'Surau Komuniti',
                'masjid_id'              => $masjid->id,
                'no_rujukan_jawi'        => 'JAWI/SRU/2012/001',
                'surat_pendaftaran_lama' => $failLama,
                'pentadbir_jenis'        => 'BAHARU',
                'pentadbir_nama'         => 'Encik Pentadbir A',
                'pentadbir_ic'           => '800505145678',
                'pentadbir_email'        => 'pentadbir.a@test.my',
                'pentadbir_tel'          => '0123334444',
                'pentadbir_jawatan'      => 'Setiausaha',
            ])
            ->assertRedirect(route('admin.jawi.surau.index'));

        $surau = Surau::where('no_rujukan_jawi', 'JAWI/SRU/2012/001')->firstOrFail();
        $pentadbirA = User::where('email', 'pentadbir.a@test.my')->firstOrFail();
        $this->assertTrue($surau->adaSuratPendaftaranLama());

        // 2. JAWI boleh kemaskini identiti rasmi (cth. tukar kategori ke Surau Jumaat)
        $this->actingAs($jawi)->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.surau.update-identiti', $surau), [
                'nama_surau'      => 'Surau A Rasmi',
                'kategori_surau'  => 'Surau Jumaat',
                'masjid_id'       => $masjid->id,
                'no_rujukan_jawi' => 'JAWI/SRU/2012/001-A',
            ])
            ->assertRedirect(route('admin.jawi.surau.show', $surau));

        $surau->refresh();
        $this->assertSame('Surau A Rasmi', $surau->nama_surau);
        $this->assertSame('Surau Jumaat', $surau->kategori_surau);
        $this->assertSame('JAWI/SRU/2012/001-A', $surau->no_rujukan_jawi);

        // 3. Pentadbir Surau A boleh Simpan Draf dengan alamat sahaja (status kekal BELUM_DIKEMASKINI)
        $this->actingAs($pentadbirA)->withSession(['active_role' => 'surau'])
            ->put(route('surau.maklumat.update'), [
                'tindakan'     => 'draf',
                'alamat_surau' => 'Jalan P9, Presint 9, Putrajaya',
            ])
            ->assertRedirect(route('surau.maklumat.edit'))
            ->assertSessionHas('success');

        $surau->refresh();
        $this->assertSame('Jalan P9, Presint 9, Putrajaya', $surau->alamat_surau);
        $this->assertNotSame('DIKEMASKINI_SEPENUHNYA', $surau->status_maklumat);

        // 4. Pentadbir Surau A boleh Simpan & Lengkapkan Profil TANPA medan sejarah lama
        //    dan sebarang cubaan ubah Nama/Kategori/Kariah/No. Rujukan JAWI mesti diabaikan
        $this->actingAs($pentadbirA)->withSession(['active_role' => 'surau'])
            ->put(route('surau.maklumat.update'), [
                'tindakan'         => 'lengkap',
                'nama_surau'       => 'Cuba Tukar Nama',
                'kategori_surau'   => 'Surau Komuniti',
                'masjid_id'        => $masjidLain->id,
                'no_rujukan_jawi'  => 'PALSU-999',
                'alamat_surau'     => 'Jalan P9, Presint 9, 62250 Putrajaya',
                'alamat_surat'     => 'Jalan P9, Presint 9, 62250 Putrajaya',
                'kawasan_surau'    => 'Taman Perumahan',
                'taraf_tapak'      => 'Dikhaskan',
                'jenis_bangunan'   => 'Batu',
                'tingkat_bangunan' => 'Setingkat',
            ])
            ->assertRedirect(route('surau.maklumat.edit'))
            ->assertSessionHas('success');

        $surau->refresh();
        $this->assertSame('DIKEMASKINI_SEPENUHNYA', $surau->status_maklumat);
        $this->assertSame('Surau A Rasmi', $surau->nama_surau);
        $this->assertSame('Surau Jumaat', $surau->kategori_surau);
        $this->assertSame($masjid->id, (int) $surau->masjid_id);
        $this->assertSame('JAWI/SRU/2012/001-A', $surau->no_rujukan_jawi);

        // 5. Akses muat turun surat pendaftaran lama: JAWI (200), Surau sendiri (200), Masjid Kariah (200), Masjid Lain (403)
        $this->actingAs($jawi)->withSession(['active_role' => 'jawi'])
            ->get(route('surau.surat-pendaftaran-lama', $surau))
            ->assertOk();

        $this->actingAs($pentadbirA)->withSession(['active_role' => 'surau'])
            ->get(route('surau.surat-pendaftaran-lama', $surau))
            ->assertOk();

        $this->actingAs($adminMasjid)->withSession(['active_role' => 'masjid'])
            ->get(route('surau.surat-pendaftaran-lama', $surau))
            ->assertOk();

        $this->actingAs($adminMasjidLain)->withSession(['active_role' => 'masjid'])
            ->get(route('surau.surat-pendaftaran-lama', $surau))
            ->assertForbidden();

        // 6. Tapisan status pelengkapan di /admin/jawi/surau & hantar peringatan/pengaktifan semula
        $this->actingAs($jawi)->withSession(['active_role' => 'jawi'])
            ->get(route('admin.jawi.surau.index', ['status_profil' => 'LENGKAP']))
            ->assertOk()
            ->assertSee('Surau A Rasmi');

        // Kes A: Akaun belum aktif -> hantar semula pautan pengaktifan baharu
        $tokenLama = $pentadbirA->activation_token;
        $this->actingAs($jawi)->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.surau.hantar-peringatan', $surau))
            ->assertRedirect(route('admin.jawi.surau.show', $surau))
            ->assertSessionHas('success');

        $pentadbirA->refresh();
        $this->assertNotSame($tokenLama, $pentadbirA->activation_token);
        Mail::assertSent(PentadbirSurauSediaAdaMail::class);

        // Kes B: Akaun aktif tetapi profil belum lengkap -> hantar e-mel peringatan profil
        $pentadbirA->update(['activation_token' => null, 'is_first_login' => false]);
        $surau->update(['status_maklumat' => 'BELUM_DIKEMASKINI']);

        $this->actingAs($jawi)->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.surau.hantar-peringatan', $surau))
            ->assertRedirect(route('admin.jawi.surau.show', $surau))
            ->assertSessionHas('success');

        Mail::assertSent(\App\Mail\PeringatanLengkapProfilSurauMail::class, function ($mail) {
            return $mail->hasTo('pentadbir.a@test.my');
        });
    }
}
