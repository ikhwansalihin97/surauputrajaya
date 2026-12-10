<?php

use App\Models\Surau;
use App\Models\SurauKewanganV2TutupBulan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE surau_kewangan_v2_transaksi MODIFY COLUMN jenis ENUM('PENDAPATAN', 'PERBELANJAAN', 'PINDAHAN') NOT NULL");
        } else {
            Schema::table('surau_kewangan_v2_transaksi', function (Blueprint $table) {
                $table->enum('jenis', ['PENDAPATAN', 'PERBELANJAAN', 'PINDAHAN'])->change();
            });
        }

        Schema::table('surau_kewangan_v2_tutup_bulan', function (Blueprint $table) {
            if (!Schema::hasColumn('surau_kewangan_v2_tutup_bulan', 'baki_akhir_tunai')) {
                $table->decimal('baki_akhir_tunai', 15, 2)->default(0.00)->after('baki_akhir_buku');
            }
            if (!Schema::hasColumn('surau_kewangan_v2_tutup_bulan', 'baki_akhir_bank')) {
                $table->decimal('baki_akhir_bank', 15, 2)->default(0.00)->after('baki_akhir_tunai');
            }
        });

        // Kira semula baki_akhir_tunai, baki_akhir_bank dan varians bank bagi semua rekod sedia ada
        $rekodTutup = SurauKewanganV2TutupBulan::orderBy('surau_id')->orderBy('bulan_tahun')->get();
        $surauCache = [];
        foreach ($rekodTutup as $tutup) {
            $surau = $surauCache[$tutup->surau_id] ??= Surau::find($tutup->surau_id);
            if (!$surau || !preg_match('/^\d{4}-\d{2}$/', (string) $tutup->bulan_tahun)) {
                continue;
            }
            $pecahan = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, $tutup->bulan_tahun, false);
            $tutup->baki_akhir_tunai = $pecahan['akhir_tunai'];
            $tutup->baki_akhir_bank = $pecahan['akhir_bank'];
            $tutup->perbezaan_rekod_bank = $tutup->baki_penyata_bank !== null
                ? round($pecahan['akhir_bank'] - (float) $tutup->baki_penyata_bank, 2)
                : 0.00;
            $tutup->save();
        }
    }

    public function down(): void
    {
        Schema::table('surau_kewangan_v2_tutup_bulan', function (Blueprint $table) {
            if (Schema::hasColumn('surau_kewangan_v2_tutup_bulan', 'baki_akhir_bank')) {
                $table->dropColumn('baki_akhir_bank');
            }
            if (Schema::hasColumn('surau_kewangan_v2_tutup_bulan', 'baki_akhir_tunai')) {
                $table->dropColumn('baki_akhir_tunai');
            }
        });

        DB::statement("DELETE FROM surau_kewangan_v2_transaksi WHERE jenis = 'PINDAHAN'");
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE surau_kewangan_v2_transaksi MODIFY COLUMN jenis ENUM('PENDAPATAN', 'PERBELANJAAN') NOT NULL");
        } else {
            Schema::table('surau_kewangan_v2_transaksi', function (Blueprint $table) {
                $table->enum('jenis', ['PENDAPATAN', 'PERBELANJAAN'])->change();
            });
        }
    }
};
