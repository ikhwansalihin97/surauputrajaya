<?php

namespace Tests\Unit;

use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AgmDanBakiKewanganTest extends TestCase
{
    use RefreshDatabase;

    private function buatSurau(): array
    {
        $user = User::create([
            'name'      => 'Pentadbir Surau Ujian',
            'email'     => 'pentadbir.ujian@example.test',
            'password'  => Hash::make('Rahsia123!'),
            'is_active' => true,
        ]);
        $surau = Surau::create([
            'user_id'         => $user->id,
            'nama_surau'      => 'Surau Al-Hidayah',
            'kategori_surau'  => 'Surau Komuniti',
            'alamat_surau'    => 'Presint 9, Putrajaya',
            'status_maklumat' => 'DIKEMASKINI_SEPENUHNYA',
        ]);

        return [$surau, $user];
    }

    public function test_perlu_laporan_kewangan_dan_item_pengesahan_agm(): void
    {
        [$surau, $user] = $this->buatSurau();

        $sesi1 = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => 2026,
            'tahun_tamat' => 2028,
            'created_by'  => $user->id,
        ]);

        $bil1KaliPertama = $sesi1->mesyuarat()->create([
            'bilangan'   => 1,
            'tahun'      => 2026,
            'tarikh'     => '2026-03-10',
            'masa'       => '09:00',
            'lokasi'     => 'Dewan Surau',
            'created_by' => $user->id,
        ]);

        $bil2Sesi1 = $sesi1->mesyuarat()->create([
            'bilangan'   => 2,
            'tahun'      => 2027,
            'tarikh'     => '2027-03-10',
            'masa'       => '09:00',
            'lokasi'     => 'Dewan Surau',
            'created_by' => $user->id,
        ]);

        $sesi2 = SurauAgmSesi::create([
            'surau_id'    => $surau->id,
            'tahun_mula'  => 2028,
            'tahun_tamat' => 2030,
            'created_by'  => $user->id,
        ]);

        $bil1SesiSeterusnya = $sesi2->mesyuarat()->create([
            'bilangan'   => 1,
            'tahun'      => 2028,
            'tarikh'     => '2028-03-10',
            'masa'       => '09:00',
            'lokasi'     => 'Dewan Surau',
            'created_by' => $user->id,
        ]);

        // Bil. 1 kali pertama: tiada laporan kewangan
        $this->assertFalse($bil1KaliPertama->perluLaporanKewangan());
        $this->assertSame(['minit', 'ajk', 'pentadbir'], $bil1KaliPertama->itemPengesahan());

        // Bil. 2: wajib laporan kewangan tanpa ubah AJK
        $this->assertTrue($bil2Sesi1->perluLaporanKewangan());
        $this->assertSame(['minit', 'laporan_kewangan'], $bil2Sesi1->itemPengesahan());

        // Bil. 1 sesi seterusnya: wajib laporan kewangan + AJK + pentadbir
        $this->assertTrue($bil1SesiSeterusnya->perluLaporanKewangan());
        $this->assertSame(['minit', 'laporan_kewangan', 'ajk', 'pentadbir'], $bil1SesiSeterusnya->itemPengesahan());
    }

    public function test_pengiraan_pecahan_baki_tunai_bank_dan_pindahan(): void
    {
        [$surau, $user] = $this->buatSurau();

        SurauKewanganV2Tetapan::create([
            'surau_id'        => $surau->id,
            'tahun'           => 2026,
            'bulan_mula'      => 1,
            'baki_awal_tunai' => 500.00,
            'baki_awal_bank'  => 2000.00,
        ]);

        // Pendapatan tunai RM300, perbelanjaan bank RM450, pindahan tunai ke bank RM200
        SurauKewanganV2Transaksi::create([
            'surau_id'       => $surau->id,
            'tarikh'         => '2026-01-05',
            'bulan_tahun'    => '2026-01',
            'jenis'          => 'PENDAPATAN',
            'kategori'       => 'Kutipan Jumaat',
            'kaedah_bayaran' => 'TUNAI',
            'keterangan'     => 'Kutipan minggu pertama',
            'jumlah'         => 300.00,
            'created_by'     => $user->id,
        ]);

        SurauKewanganV2Transaksi::create([
            'surau_id'       => $surau->id,
            'tarikh'         => '2026-01-12',
            'bulan_tahun'    => '2026-01',
            'jenis'          => 'PERBELANJAAN',
            'kategori'       => 'Bil Utiliti',
            'kaedah_bayaran' => 'BANK_TRANSFER',
            'keterangan'     => 'Bayaran bil elektrik',
            'jumlah'         => 450.00,
            'created_by'     => $user->id,
        ]);

        SurauKewanganV2Transaksi::create([
            'surau_id'       => $surau->id,
            'tarikh'         => '2026-01-20',
            'bulan_tahun'    => '2026-01',
            'jenis'          => 'PINDAHAN',
            'kategori'       => 'Pindahan Tunai ke Bank',
            'kaedah_bayaran' => 'TUNAI_KE_BANK',
            'keterangan'     => 'Deposit tunai ke akaun bank',
            'jumlah'         => 200.00,
            'created_by'     => $user->id,
        ]);

        $hasil = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, '2026-01', false);

        // Tunai: 500 + 300 - 200 = 600 | Bank: 2000 - 450 + 200 = 1750 | Jumlah: 2350
        $this->assertSame(2500.00, $hasil['bf_jumlah']);
        $this->assertSame(300.00, $hasil['bulan_pendapatan']);
        $this->assertSame(450.00, $hasil['bulan_perbelanjaan']);
        $this->assertSame(600.00, $hasil['akhir_tunai']);
        $this->assertSame(1750.00, $hasil['akhir_bank']);
        $this->assertSame(2350.00, $hasil['akhir_jumlah']);
    }

    public function test_sekatan_turutan_menghalang_bulan_seterusnya_sebelum_bulan_terdahulu_disahkan(): void
    {
        [$surau] = $this->buatSurau();

        SurauKewanganV2Tetapan::create([
            'surau_id'        => $surau->id,
            'tahun'           => 2026,
            'bulan_mula'      => 1,
            'baki_awal_tunai' => 0,
            'baki_awal_bank'  => 0,
        ]);

        // Bulan 01 masih MENUNGGU: Bendahari boleh hantar bulan 02 (izinkanMenunggu=true),
        // tetapi Pengerusi disekat mengesahkan bulan 02 (izinkanMenunggu=false).
        SurauKewanganV2TutupBulan::create([
            'surau_id'    => $surau->id,
            'bulan_tahun' => '2026-01',
            'status'      => 'MENUNGGU',
        ]);

        $this->assertNull(SurauKewanganV2TutupBulan::semakSekatanTurutan($surau, '2026-02', 1, true));

        $sekatanPengerusi = SurauKewanganV2TutupBulan::semakSekatanTurutan($surau, '2026-02', 1, false);
        $this->assertNotNull($sekatanPengerusi);
        $this->assertSame('2026-01', $sekatanPengerusi['bulan_sekat']);
    }
}
