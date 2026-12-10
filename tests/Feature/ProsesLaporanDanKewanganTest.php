<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProsesLaporanDanKewanganTest extends TestCase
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

    public function test_laporan_disekat_403_untuk_peranan_tidak_sah_dan_masjid_lain(): void
    {
        // Pengguna tanpa peranan sah -> 403 di Pusat Laporan
        $tiadaPeranan = User::create([
            'name'      => 'Tanpa Peranan',
            'email'     => 'tiada@test.my',
            'password'  => Hash::make('Rahsia123!'),
            'is_active' => true,
        ]);

        $this->actingAs($tiadaPeranan)
            ->get(route('laporan.index'))
            ->assertForbidden();

        // Pentadbir Masjid A tidak dibenarkan mencetak borang permohonan kariah Masjid B
        $masjidA = Masjid::create(['nama_masjid' => 'Masjid A', 'is_active' => true]);
        $masjidB = Masjid::create(['nama_masjid' => 'Masjid B', 'is_active' => true]);

        $adminMasjidA = $this->buatPengguna('masjid', 'Pentadbir Masjid A', 'masjid.a@test.my');
        $adminMasjidA->masjids()->attach($masjidA->id);

        $appMasjidB = Application::create([
            'reference_no'            => 'SURAU-B001',
            'jenis'                   => 'BARU',
            'status'                  => 'PENDING',
            'nama_surau'              => 'Surau Kariah B',
            'kategori_surau'          => 'Surau Komuniti',
            'masjid_id'               => $masjidB->id,
            'kariah_masjid'           => 'Masjid B',
            'alamat_surau'            => 'Presint 11',
            'alamat_surat'            => 'Presint 11',
            'kawasan_surau'           => 'Kawasan Perumahan',
            'jarak_surau_berdekatan'  => 1.5,
            'nama_surau_berdekatan'   => 'Surau X',
            'taraf_tapak'             => 'Hak Milik Kerajaan',
            'jenis_bangunan'          => 'Bangunan Tetap',
            'tingkat_bangunan'        => '1 Tingkat',
            'tahun_didirikan'         => 2020,
            'jumlah_perbelanjaan'     => 50000,
            'nama_bank'               => 'Bank Islam',
            'penduduk_lelaki'         => 100,
            'penduduk_perempuan'      => 100,
            'sumber_kewangan'         => ['Sumbangan Awam'],
            'pemohon_nama'            => 'Pemohon B',
            'pemohon_ic'              => '910101015555',
            'pemohon_email'           => 'pemohonb@test.my',
            'pemohon_tel'             => '0123334444',
            'pemohon_jawatan'         => 'Setiausaha',
        ]);

        $this->actingAs($adminMasjidA)
            ->withSession(['active_role' => 'masjid'])
            ->get(route('laporan.index'))
            ->assertOk();

        $this->actingAs($adminMasjidA)
            ->withSession(['active_role' => 'masjid'])
            ->get(route('laporan.permohonan.pdf', $appMasjidB))
            ->assertForbidden();
    }

    public function test_aliran_kewangan_v2_pengerusi_sahkan_dahulu_baru_audit_dwi_pemeriksa_dan_buka_pdf(): void
    {
        Mail::fake();
        Storage::fake('public');

        $masjid = Masjid::create(['nama_masjid' => 'Masjid Kariah', 'is_active' => true]);
        $setiausaha = $this->buatPengguna('surau', 'Setiausaha Surau', 'su.kew@test.my');
        $bendahari = $this->buatPengguna('bendahari', 'Bendahari Surau', 'ben.kew@test.my');
        $pengerusi = $this->buatPengguna('pengerusi', 'Pengerusi Surau', 'pen.kew@test.my');
        $pemeriksa1 = $this->buatPengguna('pemeriksa', 'Pemeriksa Kira-Kira 1', 'pem1.kew@test.my');
        $pemeriksa2 = $this->buatPengguna('pemeriksa', 'Pemeriksa Kira-Kira 2', 'pem2.kew@test.my');

        $surau = Surau::create([
            'user_id'         => $setiausaha->id,
            'masjid_id'       => $masjid->id,
            'nama_surau'      => 'Surau Al-Mawaddah',
            'kategori_surau'  => 'Surau Komuniti',
            'alamat_surau'    => 'Presint 16, Putrajaya',
            'nama_bank'       => 'Bank Islam',
            'no_akaun_bank'   => '1234567890',
            'status_maklumat' => 'DIKEMASKINI_SEPENUHNYA',
        ]);

        // Pautkan peranan kewangan kepada surau (activeSurau melalui surau_user)
        foreach ([
            [$bendahari->id, 'Bendahari Surau'],
            [$pengerusi->id, 'Pengerusi Surau'],
            [$pemeriksa1->id, 'Pemeriksa Kira-Kira 1'],
            [$pemeriksa2->id, 'Pemeriksa Kira-Kira 2'],
        ] as [$uid, $jawatan]) {
            DB::table('surau_user')->insert([
                'surau_id'   => $surau->id,
                'user_id'    => $uid,
                'jawatan'    => $jawatan,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Tetapkan bulan_mula = bulan semasa supaya hanya 1 bulan aktif perlu ditutup sebelum hantar Penyata Tahunan
        $tahun = (int) now()->year;
        $bulanMula = (int) now()->month;
        $bulanKod = sprintf('%04d-%02d', $tahun, $bulanMula);

        // Pastikan kesemua bulan dari bulanMula hingga 12 ditutup jika ujian berjalan bukan bulan Disember
        // Untuk ujian konsisten pada mana-mana tarikh: tetapkan bulan_mula = 12 pada tahun lepas ($tahun - 1)!
        $tahunUjian = $tahun - 1;
        $bulanUjian = sprintf('%04d-12', $tahunUjian);
        $tarikhTx = sprintf('%04d-12-10', $tahunUjian);

        SurauKewanganV2Tetapan::create([
            'surau_id'        => $surau->id,
            'tahun'           => $tahunUjian,
            'bulan_mula'      => 12,
            'baki_awal_tunai' => 100.00,
            'baki_awal_bank'  => 900.00,
            'nama_bank'       => 'Bank Islam',
            'no_akaun_bank'   => '1234567890',
        ]);

        // 5.1 Bendahari rekod transaksi ke D9
        $this->actingAs($bendahari)
            ->withSession(['active_role' => 'bendahari'])
            ->post(route('surau.kewangan_v2.transaksi.store'), [
                'tarikh'         => $tarikhTx,
                'jenis'          => 'PENDAPATAN',
                'kategori'       => 'Derma Tabung',
                'kaedah_bayaran' => 'TUNAI',
                'keterangan'     => 'Kutipan derma Disember',
                'jumlah'         => 250.00,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('surau_kewangan_v2_transaksi', [
            'surau_id'    => $surau->id,
            'bulan_tahun' => $bulanUjian,
            'jumlah'      => 250.00,
        ]);

        // 5.2 Muat naik penyata bank & hantar semakan bulanan kepada Pengerusi
        $this->actingAs($bendahari)
            ->withSession(['active_role' => 'bendahari'])
            ->post(route('surau.kewangan_v2.penyata_bank.upload'), [
                'bulan_tahun'       => $bulanUjian,
                'baki_penyata_bank' => 900.00,
                'fail_penyata'      => UploadedFile::fake()->create('penyata_dis.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->actingAs($bendahari)
            ->withSession(['active_role' => 'bendahari'])
            ->post(route('surau.kewangan_v2.aliran.hantar'), [
                'bulan_tahun' => $bulanUjian,
            ])
            ->assertRedirect();

        // Penyata Tahunan PDF disekat 403 sebelum lengkap pengesahan & audit
        $this->actingAs($bendahari)
            ->withSession(['active_role' => 'bendahari'])
            ->get(route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunUjian]))
            ->assertForbidden();

        // Kuiri aliran bulanan tanpa catatan wajib disekat validasi sebelum Pengerusi sahkan
        $this->actingAs($pengerusi)
            ->withSession(['active_role' => 'pengerusi'])
            ->post(route('pengerusi.aliran_v2.kuiri', $bulanUjian), ['catatan' => '   '])
            ->assertSessionHasErrors('catatan');

        // 5.3 Pengerusi sahkan tutup bulan
        $this->actingAs($pengerusi)
            ->withSession(['active_role' => 'pengerusi'])
            ->post(route('pengerusi.aliran_v2.sahkan', $bulanUjian), ['catatan' => 'Disemak dan teratur'])
            ->assertRedirect(route('pengerusi.pengesahan.index'));

        $this->assertDatabaseHas('surau_kewangan_v2_tutup_bulan', [
            'surau_id'    => $surau->id,
            'bulan_tahun' => $bulanUjian,
            'status'      => 'DISAHKAN',
        ]);

        // Bendahari buka paparan Penyata Tahunan (mewujudkan draf penyata) lalu hantar -> status_keseluruhan MENUNGGU_PENGERUSI
        $this->actingAs($bendahari)
            ->withSession(['active_role' => 'bendahari'])
            ->get(route('surau.kewangan_v2.tahunan.show', $tahunUjian))
            ->assertOk();

        $this->actingAs($bendahari)
            ->withSession(['active_role' => 'bendahari'])
            ->post(route('surau.kewangan_v2.penyata.hantar'), ['tahun' => $tahunUjian])
            ->assertRedirect();

        // Pemeriksa Kira-Kira disekat mengaudit selagi Pengerusi belum sahkan Penyata Tahunan
        $this->actingAs($pemeriksa1)
            ->withSession(['active_role' => 'pemeriksa'])
            ->post(route('pemeriksa.audit_v2.peraku', $tahunUjian), ['catatan' => 'Cuba awal'])
            ->assertRedirect(route('pemeriksa.audit_v2.show', $tahunUjian))
            ->assertSessionHas('error');

        // Pengerusi sahkan Penyata Tahunan -> status_keseluruhan menjadi MENUNGGU_AUDIT
        $this->actingAs($pengerusi)
            ->withSession(['active_role' => 'pengerusi'])
            ->post(route('pengerusi.penyata_v2.sahkan', $tahunUjian), ['catatan' => 'Sah Pengerusi'])
            ->assertRedirect(route('pengerusi.pengesahan.index'));

        $penyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->where('tahun', $tahunUjian)->firstOrFail();
        $this->assertSame('MENUNGGU_AUDIT', $penyata->status_keseluruhan);

        // 5.4 Audit Dwi-Pemeriksa: sediakan AJK sesi supaya perananPemeriksa dapat membezakan Pemeriksa 1 & 2
        $sesi = \App\Models\SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => $tahunUjian,
            'tahun_tamat' => $tahunUjian + 2,
            'created_by'  => $setiausaha->id,
        ]);
        \App\Models\SurauCommittee::create([
            'surau_id' => $surau->id, 'agm_sesi_id' => $sesi->id, 'nama' => 'Pemeriksa 1', 'ic_no' => '800101015001', 'no_tel' => '0123000011', 'jawatan' => 'Pemeriksa Kira-Kira 1', 'email' => 'pem1.kew@test.my',
        ]);
        \App\Models\SurauCommittee::create([
            'surau_id' => $surau->id, 'agm_sesi_id' => $sesi->id, 'nama' => 'Pemeriksa 2', 'ic_no' => '800101015002', 'no_tel' => '0123000012', 'jawatan' => 'Pemeriksa Kira-Kira 2', 'email' => 'pem2.kew@test.my',
        ]);

        // Kuiri audit tanpa catatan wajib disekat validasi sebelum Pemeriksa 1 memperaku
        $this->actingAs($pemeriksa1)
            ->withSession(['active_role' => 'pemeriksa'])
            ->post(route('pemeriksa.audit_v2.kuiri', $tahunUjian), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        // Pemeriksa 1 memperaku (1/2) -> masih belum LENGKAP_AUDIT
        $this->actingAs($pemeriksa1)
            ->withSession(['active_role' => 'pemeriksa'])
            ->post(route('pemeriksa.audit_v2.peraku', $tahunUjian), ['catatan' => 'Semakan Pemeriksa 1 OK'])
            ->assertRedirect(route('pemeriksa.audit_v2.show', $tahunUjian));

        $penyata->refresh();
        $this->assertFalse($penyata->sudahLengkapDiaudit());

        // Pemeriksa 2 memperaku (2/2) -> status menjadi LENGKAP_AUDIT
        $this->actingAs($pemeriksa2)
            ->withSession(['active_role' => 'pemeriksa'])
            ->post(route('pemeriksa.audit_v2.peraku', $tahunUjian), ['catatan' => 'Semakan Pemeriksa 2 OK'])
            ->assertRedirect(route('pemeriksa.audit_v2.show', $tahunUjian));

        $penyata->refresh();
        $this->assertTrue($penyata->sudahLengkapDiaudit());
        $this->assertSame('LENGKAP_AUDIT', $penyata->status_keseluruhan);

        // PDF Penyata Kewangan Tahunan Rasmi kini berjaya dijana (200 OK)
        $pdfResponse = $this->actingAs($bendahari)
            ->withSession(['active_role' => 'bendahari'])
            ->get(route('surau.kewangan_v2.penyata.pdf', ['tahun' => $tahunUjian]));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }
}
