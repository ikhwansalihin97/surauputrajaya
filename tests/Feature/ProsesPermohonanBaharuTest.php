<?php

namespace Tests\Feature;

use App\Mail\PembetulanDihantarJawiMail;
use App\Mail\PengaktifanAkaunPemohonMail;
use App\Mail\PermohonanBaharuMail;
use App\Mail\PermohonanDisahkanJawiMail;
use App\Mail\PermohonanDisahkanMasjidMail;
use App\Mail\PermohonanDisahkanZonMail;
use App\Mail\PermohonanDitolakJawiMail;
use App\Mail\TemujanjiLawatanTapakMail;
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

    private function payloadPermohonanAsas(bool $sertakanDokumen = true): array
    {
        $data = [
            'nama_surau'             => 'Surau Al-Qalam',
            'kategori_surau'         => 'Surau Komuniti',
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
            'akuan_pengesahan'       => '1',
        ];

        if ($sertakanDokumen) {
            $data += [
                'minit_mesyuarat'   => UploadedFile::fake()->create('minit.pdf', 50, 'application/pdf'),
                'ic_pengerusi'      => UploadedFile::fake()->create('ic1.pdf', 50, 'application/pdf'),
                'ic_setiausaha'     => UploadedFile::fake()->create('ic2.pdf', 50, 'application/pdf'),
                'ic_bendahari'      => UploadedFile::fake()->create('ic3.pdf', 50, 'application/pdf'),
                'pengesahan_kiblat' => UploadedFile::fake()->create('kiblat.pdf', 50, 'application/pdf'),
            ];
        }

        return $data;
    }

    public function test_aliran_permohonan_surau_baharu_hingga_kelulusan_akhir_jawi(): void
    {
        Mail::fake();
        Storage::fake('public');

        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);
        $masjidLain = Masjid::create(['nama_masjid' => 'Masjid Tuanku Mizan', 'is_active' => true]);

        $adminMasjid = $this->buatPengguna('masjid', 'Pentadbir Masjid Putra', 'masjid.p1@test.my');
        $adminMasjid->masjids()->attach($masjid->id);

        $adminMasjidLain = $this->buatPengguna('masjid', 'Pentadbir Masjid Lain', 'masjid.lain@test.my');
        $adminMasjidLain->masjids()->attach($masjidLain->id);

        $jawi = $this->buatPengguna('jawi', 'Pentadbir JAWI', 'jawi.p1@test.my');

        // 1. Pemohon isi borang TANPA memilih Dalam Kariah Masjid -> dihantar kepada Pentadbir JAWI (TO: JAWI)
        $response = $this->post(route('permohonan.store'), $this->payloadPermohonanAsas());

        $response->assertRedirect(route('portal'))->assertSessionHas('reference_no');

        $app = Application::where('nama_surau', 'Surau Al-Qalam')->firstOrFail();
        $this->assertSame('PENDING', $app->status);
        $this->assertNull($app->masjid_id);
        $this->assertNull($app->kariah_masjid);
        $this->assertSame('pemohon.p1@test.my', $app->pemohon_email);
        $this->assertCount(3, $app->committees);
        $this->assertCount(6, $app->documents);
        $this->assertTrue($app->documents->contains('jenis_dokumen', 'SALINAN_SENARAI_AJK'));

        Mail::assertSent(PermohonanBaharuMail::class, function ($mail) {
            return $mail->hasTo('jawi.p1@test.my')
                && !$mail->hasTo('masjid.p1@test.my');
        });

        // Semakan status awam: akses terus GET (tanpa pengesahan POST) mesti dihalang & buka modal semakan
        $this->get(route('permohonan.semak', ['reference_no' => $app->reference_no]))
            ->assertRedirect(route('portal'))
            ->assertSessionHas('semak_modal_open', true);

        // Semakan via POST dengan rujukan palsu atau No. K/P salah -> ditolak dengan mesej ralat generik
        $this->from(route('portal'))
            ->post(route('permohonan.semak.submit'), [
                'reference_no' => 'SURAU-999999',
                'pemohon_ic'   => '820202025002',
            ])
            ->assertRedirect(route('portal'))
            ->assertSessionHas('semak_modal_open', true)
            ->assertSessionHas('semak_error');

        $this->from(route('portal'))
            ->post(route('permohonan.semak.submit'), [
                'reference_no' => $app->reference_no,
                'pemohon_ic'   => '999999999999',
            ])
            ->assertRedirect(route('portal'))
            ->assertSessionHas('semak_modal_open', true)
            ->assertSessionHas('semak_error');

        // Semakan via POST dengan No. Rujukan + No. K/P penuh yang sah -> redirect ke GET /permohonan/semak (200 OK)
        $this->from(route('portal'))
            ->post(route('permohonan.semak.submit'), [
                'reference_no' => $app->reference_no,
                'pemohon_ic'   => '820202025002',
            ])
            ->assertRedirect(route('permohonan.semak'));

        $this->get(route('permohonan.semak'))
            ->assertOk()
            ->assertSee('Surau Al-Qalam');

        // 2a. Pentadbir JAWI pulangkan permohonan untuk pembetulan (TO: Pemohon)
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.pengesahan.semakDokumen', $app->id), [
                'keputusan'    => 'REJECTED',
                'catatan_jawi' => 'Sila kemaskini alamat surau dengan lebih terperinci.',
            ])
            ->assertRedirect();

        $app->refresh();
        $this->assertSame('REJECTED', $app->status);
        $this->assertSame('JAWI', $app->correctionReturnStage());

        Mail::assertSent(PermohonanDitolakJawiMail::class, function ($mail) {
            return $mail->hasTo('pemohon.p1@test.my');
        });

        // 2b. Pemohon sahkan IC & hantar semula pembetulan (TO: Pentadbir JAWI)
        $this->post(route('permohonan.pembetulan.verify', $app->id), [
            'pemohon_ic' => '820202025002',
        ])->assertRedirect(route('permohonan.pembetulan.edit', ['id' => $app->id]));

        $payloadBetul = $this->payloadPermohonanAsas(false);
        $payloadBetul['alamat_surau'] = 'No. 15, Presint 15, Putrajaya';

        $this->post(route('permohonan.pembetulan.update', $app->id), $payloadBetul)
            ->assertRedirect(route('permohonan.semak'));

        $app->refresh();
        $this->assertSame('PENDING', $app->status);
        $this->assertSame('No. 15, Presint 15, Putrajaya', $app->alamat_surau);

        Mail::assertSent(PembetulanDihantarJawiMail::class, function ($mail) {
            return $mail->hasTo('jawi.p1@test.my');
        });

        // 3. Pentadbir JAWI semak dokumen & wajib tetapkan Kariah Masjid sebelum mengesahkan
        $dokumenIds = $app->documents()->pluck('id')->all();

        // Gagal jika masjid_id tidak dipilih
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.pengesahan.semakDokumen', $app->id), [
                'keputusan'           => 'APPROVED',
                'dokumen_sah'         => $dokumenIds,
                'pengesahan_maklumat' => '1',
            ])
            ->assertSessionHasErrors('masjid_id');

        // Berjaya apabila Kariah Masjid ditetapkan -> e-mel TO: Pentadbir Masjid, CC: Pemohon
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.pengesahan.semakDokumen', $app->id), [
                'keputusan'           => 'APPROVED',
                'masjid_id'           => $masjid->id,
                'dokumen_sah'         => $dokumenIds,
                'pengesahan_maklumat' => '1',
                'catatan_jawi'        => 'Dokumen lengkap dan kariah ditetapkan.',
            ])
            ->assertRedirect();

        $app->refresh();
        $this->assertSame($masjid->id, $app->masjid_id);
        $this->assertSame('Masjid Putra', $app->kariah_masjid);
        $this->assertSame('APPROVED', $app->jawiConfirmation?->status);

        Mail::assertSent(PermohonanDisahkanJawiMail::class, function ($mail) {
            return $mail->hasTo('masjid.p1@test.my')
                && $mail->hasCc('pemohon.p1@test.my')
                && !$mail->hasTo('masjid.lain@test.my');
        });

        // JAWI tidak boleh tetapkan temujanji sebelum Pentadbir Masjid menyokong
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.pengesahan.temujanji', $app->id), [
                'tarikh_temujanji' => now()->addDays(3)->toDateString(),
                'masa_temujanji'   => '10:00',
                'tempat_temujanji' => 'Tapak Surau Presint 15',
            ])
            ->assertSessionHas('error');

        $this->assertCount(0, $app->appointments()->get());

        // 4. Pentadbir Masjid TIDAK boleh menolak permohonan baharu (sokong sahaja)
        $this->actingAs($adminMasjid)
            ->withSession(['active_role' => 'masjid'])
            ->post(route('admin.masjid.pengesahan.tolak', $app->id), [
                'catatan_masjid' => 'Cuba tolak',
            ])
            ->assertRedirect(route('admin.masjid.pengesahan.show', $app->id))
            ->assertSessionHas('error');

        $app->refresh();
        $this->assertSame('PENDING', $app->status);
        $this->assertNull($app->masjidConfirmation);

        // Pentadbir Masjid menyokong -> dihantar semula kepada Pentadbir JAWI (TO: JAWI, CC: Pemohon)
        $this->actingAs($adminMasjid)
            ->withSession(['active_role' => 'masjid'])
            ->post(route('admin.masjid.pengesahan.sahkan', $app->id), [
                'catatan_masjid' => 'Disokong penuh oleh pihak kariah.',
            ])
            ->assertRedirect();

        $app->refresh();
        $this->assertSame('APPROVED', $app->masjidConfirmation?->status);

        Mail::assertSent(PermohonanDisahkanMasjidMail::class, function ($mail) {
            return $mail->hasTo('jawi.p1@test.my')
                && $mail->hasCc('pemohon.p1@test.my');
        });

        // 5. Pentadbir JAWI set temujanji lawatan tapak & boleh set semula (TO: Pemohon, CC: Pentadbir Masjid)
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.pengesahan.temujanji', $app->id), [
                'tarikh_temujanji' => now()->addDays(3)->toDateString(),
                'masa_temujanji'   => '10:00',
                'tempat_temujanji' => 'Tapak Surau Presint 15',
            ])
            ->assertRedirect();

        // Set semula temujanji baharu
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->post(route('admin.jawi.pengesahan.temujanji', $app->id), [
                'tarikh_temujanji' => now()->addDays(5)->toDateString(),
                'masa_temujanji'   => '14:30',
                'tempat_temujanji' => 'Tapak Surau Presint 15 (Jadual Semula)',
            ])
            ->assertRedirect();

        $this->assertCount(2, $app->appointments()->get());

        Mail::assertSent(TemujanjiLawatanTapakMail::class, 2);
        Mail::assertSent(TemujanjiLawatanTapakMail::class, function ($mail) {
            return $mail->hasTo('pemohon.p1@test.my')
                && $mail->hasCc('masjid.p1@test.my')
                && !$mail->hasCc('masjid.lain@test.my');
        });

        // 6. Selepas lawatan tapak: hanya pengesahan dibenarkan & hasil lawatan wajib diisi
        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.pengesahan.keputusanAkhir', $app->id), [
                'status'      => 'REJECTED',
                'catatan_zon' => 'Cuba pulangkan di fasa akhir',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.pengesahan.keputusanAkhir', $app->id), [
                'status'             => 'APPROVED',
                'pengesahan_lawatan' => '1',
                'no_rujukan_jawi'    => 'JAWI/PJC/2026/099',
                'catatan_zon'        => '',
            ])
            ->assertSessionHasErrors('catatan_zon');

        $this->actingAs($jawi)
            ->withSession(['active_role' => 'jawi'])
            ->put(route('admin.jawi.pengesahan.keputusanAkhir', $app->id), [
                'status'             => 'APPROVED',
                'pengesahan_lawatan' => '1',
                'no_rujukan_jawi'    => 'JAWI/PJC/2026/099',
                'catatan_zon'        => 'Premis surau bersih, ruang solat dan kemudahan wuduk lengkap serta mematuhi garis panduan JAWI.',
            ])
            ->assertRedirect(route('admin.jawi.pengesahan.show', $app->id));

        $app->refresh();
        $this->assertSame('APPROVED', $app->status);
        $this->assertSame(
            'Premis surau bersih, ruang solat dan kemudahan wuduk lengkap serta mematuhi garis panduan JAWI.',
            $app->zonConfirmation?->catatan
        );

        // E-mel pengesahan: TO Pemohon, CC Pentadbir Masjid kariah berkaitan sahaja
        Mail::assertSent(PermohonanDisahkanZonMail::class, function ($mail) {
            return $mail->hasTo('pemohon.p1@test.my')
                && $mail->hasCc('masjid.p1@test.my')
                && !$mail->hasCc('masjid.lain@test.my');
        });

        // E-mel pengaktifan akaun: TO Pemohon
        Mail::assertSent(PengaktifanAkaunPemohonMail::class, function ($mail) {
            return $mail->hasTo('pemohon.p1@test.my');
        });

        // Wujud rekod rasmi Surau & akaun Pentadbir Surau baharu + token pengaktifan
        $surau = Surau::where('application_id', $app->id)->firstOrFail();
        $this->assertSame('JAWI/PJC/2026/099', $surau->no_rujukan_jawi);
        $this->assertSame($masjid->id, $surau->masjid_id);

        $pentadbirBaru = User::where('email', 'pemohon.p1@test.my')->firstOrFail();
        $this->assertTrue($pentadbirBaru->hasRole('surau'));
        $this->assertNotEmpty($pentadbirBaru->activation_token);
    }

    public function test_demo_permohonan_seeder_selaras_aliran_baharu(): void
    {
        Storage::fake('public');

        $this->seed(\Database\Seeders\DemoPermohonanSeeder::class);

        $apps = Application::orderBy('id')->get();
        $this->assertCount(3, $apps);

        foreach ($apps as $app) {
            $this->assertSame('PENDING', $app->status);
            $this->assertNull($app->masjid_id);
            $this->assertNull($app->kariah_masjid);
            $this->assertSame(12, strlen((string) $app->pemohon_ic));
            $this->assertCount(6, $app->documents);
        }

        // Boleh disemak terus melalui POST Semakan Status menggunakan No. Rujukan + No. K/P penuh
        $first = $apps->first();
        $this->post(route('permohonan.semak.submit'), [
            'reference_no' => $first->reference_no,
            'pemohon_ic'   => $first->pemohon_ic,
        ])->assertRedirect(route('permohonan.semak'));

        $this->get(route('permohonan.semak'))
            ->assertOk()
            ->assertSee($first->nama_surau);
    }
}
