<?php

namespace Tests\Unit;

use App\Models\Surau;
use App\Models\SurauAgmSesi;
use App\Models\SurauKewanganV2PenyataTahunan;
use Tests\TestCase;

class KewanganAuditLogicTest extends TestCase
{
    public function test_penyata_tahunan_hanya_lengkap_audit_jika_pengerusi_dan_dwi_pemeriksa_lulus(): void
    {
        $penyata = new SurauKewanganV2PenyataTahunan([
            'status_pengerusi'   => 'MENUNGGU',
            'status_pemeriksa_1' => 'MENUNGGU',
            'status_pemeriksa_2' => 'MENUNGGU',
        ]);

        $this->assertFalse($penyata->sudahLengkapDiaudit());
        $this->assertSame(
            ['Pengerusi Surau', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2'],
            $penyata->senaraiBelumSelesaiAudit()
        );

        // Hanya Pengerusi & Pemeriksa 1 selesai (1/2) -> masih belum lengkap
        $penyata->status_pengerusi = 'DISAHKAN';
        $penyata->status_pemeriksa_1 = 'DIPERAKUKAN';
        $this->assertFalse($penyata->sudahLengkapDiaudit());
        $this->assertSame(['Pemeriksa Kira-Kira 2'], $penyata->senaraiBelumSelesaiAudit());

        // Kedua-dua Pemeriksa memperakukan (2/2) -> lengkap audit
        $penyata->status_pemeriksa_2 = 'DIPERAKUKAN';
        $this->assertTrue($penyata->sudahLengkapDiaudit());
        $this->assertSame([], $penyata->senaraiBelumSelesaiAudit());
    }

    public function test_semakan_akaun_bank_aktif_mengikut_tarikh_pembukaan(): void
    {
        $surauTiadaBank = new Surau([
            'nama_bank' => null,
            'no_akaun_bank' => null,
        ]);
        $this->assertFalse($surauTiadaBank->adakahAkaunBankAktifPadaBulan('2026-05'));

        $surauAdaBank = new Surau([
            'nama_bank' => 'Bank Islam',
            'no_akaun_bank' => '1234567890',
            'tarikh_pembukaan_akaun' => '2026-04-15',
        ]);

        $this->assertFalse($surauAdaBank->adakahAkaunBankAktifPadaBulan('2026-03'));
        $this->assertTrue($surauAdaBank->adakahAkaunBankAktifPadaBulan('2026-04'));
        $this->assertTrue($surauAdaBank->adakahAkaunBankAktifPadaBulan('2026-12'));
    }

    public function test_label_dan_tahun_mesyuarat_sesi_agm(): void
    {
        $sesi = new SurauAgmSesi([
            'tahun_mula'  => 2026,
            'tahun_tamat' => 2028,
        ]);

        $this->assertSame('2026/2028', $sesi->label);
        $this->assertSame(2026, $sesi->tahunBagi(1));
        $this->assertSame(2027, $sesi->tahunBagi(2));
    }
}
