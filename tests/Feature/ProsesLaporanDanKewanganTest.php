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

    public function test_semua_peranan_boleh_cetak_pdf_dan_eksport_excel_senarai_laporan_serta_kawalan_akses(): void
    {
        $masjidA = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);
        $masjidB = Masjid::create(['nama_masjid' => 'Masjid Tuanku Mizan', 'is_active' => true]);

        $jawi = $this->buatPengguna('jawi', 'Pentadbir JAWI', 'jawi.lap@test.my');
        $adminMasjidA = $this->buatPengguna('masjid', 'Pentadbir Masjid Putra', 'masjid.lap@test.my');
        $adminMasjidA->masjids()->attach($masjidA->id);

        $setiausaha = $this->buatPengguna('surau', 'Setiausaha Surau', 'su.lap@test.my');
        $bendahari = $this->buatPengguna('bendahari', 'Bendahari Surau', 'ben.lap@test.my');
        $pengerusi = $this->buatPengguna('pengerusi', 'Pengerusi Surau', 'pen.lap@test.my');
        $pemeriksa = $this->buatPengguna('pemeriksa', 'Pemeriksa Kira-Kira', 'pem.lap@test.my');

        $surauA = Surau::create([
            'user_id'         => $setiausaha->id,
            'masjid_id'       => $masjidA->id,
            'nama_surau'      => 'Surau Al-Falah Presint 8',
            'kategori_surau'  => 'Surau Komuniti',
            'alamat_surau'    => 'Presint 8, Putrajaya',
            'no_rujukan_jawi' => 'JAWI/P/001',
            'status_maklumat' => 'DIKEMASKINI_SEPENUHNYA',
        ]);

        foreach ([$bendahari, $pengerusi, $pemeriksa] as $u) {
            DB::table('surau_user')->insert([
                'surau_id'   => $surauA->id,
                'user_id'    => $u->id,
                'jawatan'    => $u->name,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Permohonan untuk Kariah A dan Kariah B
        Application::create([
            'reference_no'           => 'SURAU-LAP-A1',
            'jenis'                  => 'BARU',
            'status'                 => 'APPROVED',
            'nama_surau'             => 'Surau Al-Falah Presint 8',
            'kategori_surau'         => 'Surau Komuniti',
            'masjid_id'              => $masjidA->id,
            'kariah_masjid'          => $masjidA->nama_masjid,
            'alamat_surau'           => 'Presint 8',
            'alamat_surat'           => 'Presint 8',
            'kawasan_surau'          => 'Kawasan Perumahan',
            'jarak_surau_berdekatan' => 1.0,
            'nama_surau_berdekatan'  => 'Surau Lama',
            'taraf_tapak'            => 'Hak Milik Kerajaan',
            'jenis_bangunan'         => 'Bangunan Tetap',
            'tingkat_bangunan'       => '1 Tingkat',
            'tahun_didirikan'        => 2022,
            'jumlah_perbelanjaan'    => 10000,
            'nama_bank'              => 'Bank Islam',
            'penduduk_lelaki'        => 120,
            'penduduk_perempuan'     => 110,
            'sumber_kewangan'        => ['Sumbangan Awam'],
            'pemohon_nama'           => 'Ahmad Kariah A',
            'pemohon_ic'             => '880101015555',
            'pemohon_email'          => 'ahmad@test.my',
            'pemohon_tel'            => '0123456789',
            'pemohon_jawatan'        => 'Setiausaha',
            'submitted_at'           => now(),
        ]);

        Application::create([
            'reference_no'           => 'SURAU-LAP-B1',
            'jenis'                  => 'BARU',
            'status'                 => 'PENDING',
            'nama_surau'             => 'Surau Rahsia Kariah B',
            'kategori_surau'         => 'Surau Komuniti',
            'masjid_id'              => $masjidB->id,
            'kariah_masjid'          => $masjidB->nama_masjid,
            'alamat_surau'           => 'Presint 3',
            'alamat_surat'           => 'Presint 3',
            'kawasan_surau'          => 'Kawasan Perumahan',
            'jarak_surau_berdekatan' => 2.0,
            'nama_surau_berdekatan'  => 'Surau Lain',
            'taraf_tapak'            => 'Hak Milik Kerajaan',
            'jenis_bangunan'         => 'Bangunan Tetap',
            'tingkat_bangunan'       => '1 Tingkat',
            'tahun_didirikan'        => 2023,
            'jumlah_perbelanjaan'    => 20000,
            'nama_bank'              => 'Bank Islam',
            'penduduk_lelaki'        => 80,
            'penduduk_perempuan'     => 90,
            'sumber_kewangan'        => ['Sumbangan Awam'],
            'pemohon_nama'           => 'Bakar Kariah B',
            'pemohon_ic'             => '890101015555',
            'pemohon_email'          => 'bakar@test.my',
            'pemohon_tel'            => '0129998888',
            'pemohon_jawatan'        => 'Setiausaha',
            'submitted_at'           => now(),
        ]);

        $sesi = \App\Models\SurauAgmSesi::create([
            'surau_id'    => $surauA->id,
            'tahun_mula'  => 2025,
            'tahun_tamat' => 2027,
            'created_by'  => $setiausaha->id,
        ]);

        \App\Models\SurauAgmMesyuarat::create([
            'agm_sesi_id'       => $sesi->id,
            'bilangan'          => 1,
            'tahun'             => 2025,
            'tarikh'            => '2025-03-15',
            'masa'              => '09:00',
            'lokasi'            => 'Dewan Solat Utama',
            'status_pengesahan' => 'DISAHKAN',
        ]);

        \App\Models\SurauCommittee::create([
            'surau_id'    => $surauA->id,
            'agm_sesi_id' => $sesi->id,
            'nama'        => 'Haji Ismail',
            'ic_no'       => '750101015001',
            'no_tel'      => '0191112222',
            'jawatan'     => 'Pengerusi',
            'email'       => 'ismail@test.my',
        ]);

        SurauKewanganV2Tetapan::create([
            'surau_id'        => $surauA->id,
            'tahun'           => 2025,
            'bulan_mula'      => 11,
            'baki_awal_tunai' => 200.00,
            'baki_awal_bank'  => 1500.00,
            'nama_bank'       => 'Bank Islam',
            'no_akaun_bank'   => '9876543210',
        ]);

        $semakPdf = function (User $user, string $role, string $bahagian, array $query = []): void {
            $res = $this->actingAs($user)
                ->withSession(['active_role' => $role])
                ->get(route('laporan.senarai.pdf', array_merge(['bahagian' => $bahagian], $query)));

            $res->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF-', (string) $res->getContent());
        };

        $semakExcel = function (User $user, string $role, string $bahagian, array $query = []): string {
            $res = $this->actingAs($user)
                ->withSession(['active_role' => $role])
                ->get(route('laporan.senarai.excel', array_merge(['bahagian' => $bahagian], $query)));

            $res->assertOk();
            $this->assertStringContainsString(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                (string) $res->headers->get('content-type')
            );

            $binary = (string) $res->getContent();
            $this->assertStringStartsWith('PK', $binary);

            $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
            file_put_contents($tmp, $binary);
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($tmp) === true);
            $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            @unlink($tmp);

            $this->assertNotEmpty($sheetXml);

            return $sheetXml;
        };

        // 1. JAWI: permohonan (dengan tapisan) & agm
        $semakPdf($jawi, 'jawi', 'permohonan', ['status' => 'APPROVED']);
        $xmlJawiPermohonan = $semakExcel($jawi, 'jawi', 'permohonan', ['status' => 'APPROVED']);
        $this->assertStringContainsString('SURAU-LAP-A1', $xmlJawiPermohonan);
        $this->assertStringNotContainsString('SURAU-LAP-B1', $xmlJawiPermohonan);

        $semakPdf($jawi, 'jawi', 'agm', ['tahun_agm' => 2025]);
        $xmlJawiAgm = $semakExcel($jawi, 'jawi', 'agm', ['tahun_agm' => 2025]);
        $this->assertStringContainsString('Surau Al-Falah Presint 8', $xmlJawiAgm);

        // 2. Pentadbir Masjid: permohonan & surau (hanya kariah sendiri) + sekatan 403 bahagian lain
        $semakPdf($adminMasjidA, 'masjid', 'permohonan');
        $xmlMasjidPermohonan = $semakExcel($adminMasjidA, 'masjid', 'permohonan');
        $this->assertStringContainsString('SURAU-LAP-A1', $xmlMasjidPermohonan);
        $this->assertStringNotContainsString('SURAU-LAP-B1', $xmlMasjidPermohonan);

        $semakPdf($adminMasjidA, 'masjid', 'surau');
        $xmlMasjidSurau = $semakExcel($adminMasjidA, 'masjid', 'surau');
        $this->assertStringContainsString('Surau Al-Falah Presint 8', $xmlMasjidSurau);

        $this->actingAs($adminMasjidA)->withSession(['active_role' => 'masjid'])
            ->get(route('laporan.senarai.pdf', ['bahagian' => 'agm']))->assertForbidden();
        $this->actingAs($adminMasjidA)->withSession(['active_role' => 'masjid'])
            ->get(route('laporan.senarai.excel', ['bahagian' => 'bulanan']))->assertForbidden();

        // 3. Pentadbir Surau: agm, ajk, bulanan + sekatan 403 permohonan
        $semakPdf($setiausaha, 'surau', 'agm', ['sesi_id' => $sesi->id]);
        $semakExcel($setiausaha, 'surau', 'agm', ['sesi_id' => $sesi->id]);

        $semakPdf($setiausaha, 'surau', 'ajk', ['sesi_id' => $sesi->id]);
        $xmlAjk = $semakExcel($setiausaha, 'surau', 'ajk', ['sesi_id' => $sesi->id]);
        $this->assertStringContainsString('Haji Ismail', $xmlAjk);

        $semakPdf($setiausaha, 'surau', 'bulanan', ['tahun' => 2025]);
        $semakExcel($setiausaha, 'surau', 'bulanan', ['tahun' => 2025]);

        $this->actingAs($setiausaha)->withSession(['active_role' => 'surau'])
            ->get(route('laporan.senarai.pdf', ['bahagian' => 'permohonan']))->assertForbidden();

        // 4. Bendahari, Pengerusi & Pemeriksa Kira-Kira: bulanan + sekatan 403
        foreach ([[$bendahari, 'bendahari'], [$pengerusi, 'pengerusi'], [$pemeriksa, 'pemeriksa']] as [$user, $role]) {
            $semakPdf($user, $role, 'bulanan', ['tahun' => 2025]);
            $xmlBulanan = $semakExcel($user, $role, 'bulanan', ['tahun' => 2025]);
            $this->assertStringContainsString('November 2025', $xmlBulanan);

            $this->actingAs($user)->withSession(['active_role' => $role])
                ->get(route('laporan.senarai.pdf', ['bahagian' => 'permohonan']))->assertForbidden();
        }
    }

    public function test_dashboard_setiausaha_bendahari_pengerusi_dan_pemeriksa_memaparkan_tab_side_panel(): void
    {
        $masjid = Masjid::create(['nama_masjid' => 'Masjid Putra', 'is_active' => true]);
        $setiausaha = $this->buatPengguna('surau', 'Setiausaha Surau', 'su.dash@test.my');
        $bendahari = $this->buatPengguna('bendahari', 'Bendahari Surau', 'ben.dash@test.my');
        $pengerusi = $this->buatPengguna('pengerusi', 'Pengerusi Surau', 'pen.dash@test.my');
        $pemeriksa1 = $this->buatPengguna('pemeriksa', 'Pemeriksa Kira-Kira 1', 'pem1.dash@test.my');
        $pemeriksa2 = $this->buatPengguna('pemeriksa', 'Pemeriksa Kira-Kira 2', 'pem2.dash@test.my');

        $surau = Surau::create([
            'user_id'          => $setiausaha->id,
            'masjid_id'        => $masjid->id,
            'nama_surau'       => 'Surau Al-Ikhlas Presint 9',
            'kategori_surau'   => 'Surau Komuniti',
            'alamat_surau'     => 'Presint 9, Putrajaya',
            'alamat_surat'     => 'Presint 9, Putrajaya',
            'kawasan_surau'    => 'Kawasan Perumahan',
            'taraf_tapak'      => 'Hak Milik Kerajaan',
            'jenis_bangunan'   => 'Bangunan Tetap',
            'tingkat_bangunan' => '1 Tingkat',
            'tahun_didirikan'  => 2020,
            'nama_bank'        => 'Bank Islam',
            'no_akaun_bank'    => '1200001234',
            'status_maklumat'  => 'DIKEMASKINI_SEPENUHNYA',
        ]);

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

        $tahun = (int) date('Y');
        $sesi = \App\Models\SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => $tahun,
            'tahun_tamat' => $tahun + 2,
            'created_by'  => $setiausaha->id,
        ]);

        \App\Models\SurauCommittee::create([
            'surau_id' => $surau->id, 'agm_sesi_id' => $sesi->id, 'nama' => 'Pemeriksa 1', 'ic_no' => '800101015001', 'no_tel' => '0123000011', 'jawatan' => 'Pemeriksa Kira-Kira 1', 'email' => 'pem1.dash@test.my',
        ]);
        \App\Models\SurauCommittee::create([
            'surau_id' => $surau->id, 'agm_sesi_id' => $sesi->id, 'nama' => 'Pemeriksa 2', 'ic_no' => '800101015002', 'no_tel' => '0123000012', 'jawatan' => 'Pemeriksa Kira-Kira 2', 'email' => 'pem2.dash@test.my',
        ]);

        SurauKewanganV2PenyataTahunan::create([
            'surau_id'           => $surau->id,
            'tahun'              => $tahun,
            'baki_awal_1jan'     => 1000.00,
            'total_pendapatan'   => 500.00,
            'total_perbelanjaan' => 200.00,
            'lebihan_kurangan'   => 300.00,
            'baki_akhir_31dis'   => 1300.00,
            'status_pengerusi'   => 'DISAHKAN',
            'status_pemeriksa_1' => 'MENUNGGU',
            'status_pemeriksa_2' => 'MENUNGGU',
            'status_keseluruhan' => 'MENUNGGU_AUDIT',
        ]);

        // 1. Setiausaha / Pentadbir Surau
        $this->actingAs($setiausaha)->withSession(['active_role' => 'surau'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('widgetTindakanPautanSurau', false)
            ->assertSee('Tindakan Segera')
            ->assertSee('Pautan Pantas');

        // 2. Bendahari Surau
        $this->actingAs($bendahari)->withSession(['active_role' => 'bendahari'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('widgetTindakanPautanBendahari', false)
            ->assertSee('Tindakan Segera')
            ->assertSee('Pautan Pantas');

        // 3. Pengerusi Surau
        $this->actingAs($pengerusi)->withSession(['active_role' => 'pengerusi'])
            ->get(route('pengerusi.dashboard'))
            ->assertOk()
            ->assertSee('widgetTindakanPautanPengerusi', false)
            ->assertSee('Tindakan Segera')
            ->assertSee('Pautan Pantas');

        // 4. Pemeriksa Kira-Kira 1 & 2
        foreach ([$pemeriksa1, $pemeriksa2] as $pem) {
            $this->actingAs($pem)->withSession(['active_role' => 'pemeriksa'])
                ->get(route('pemeriksa.dashboard'))
                ->assertOk()
                ->assertSee('widgetTindakanPautanPemeriksa', false)
                ->assertSee('Tindakan Segera')
                ->assertSee('Pautan Pantas')
                ->assertSee('TINDAKAN SEGERA');
        }
    }
}
