<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suraus', function (Blueprint $table) {
            if (!Schema::hasColumn('suraus', 'tarikh_pembukaan_akaun')) {
                $table->date('tarikh_pembukaan_akaun')->nullable()->after('no_akaun_bank');
            }
        });

        Schema::table('surau_kewangan_v2_tetapan', function (Blueprint $table) {
            if (!Schema::hasColumn('surau_kewangan_v2_tetapan', 'bulan_mula')) {
                $table->unsignedTinyInteger('bulan_mula')->nullable()->after('tahun');
            }
        });

        // Kekalkan Januari (1) bagi rekod tetapan sedia ada sebelum medan ini ditambah
        DB::table('surau_kewangan_v2_tetapan')
            ->whereNull('bulan_mula')
            ->update(['bulan_mula' => 1]);
    }

    public function down(): void
    {
        Schema::table('surau_kewangan_v2_tetapan', function (Blueprint $table) {
            if (Schema::hasColumn('surau_kewangan_v2_tetapan', 'bulan_mula')) {
                $table->dropColumn('bulan_mula');
            }
        });

        Schema::table('suraus', function (Blueprint $table) {
            if (Schema::hasColumn('suraus', 'tarikh_pembukaan_akaun')) {
                $table->dropColumn('tarikh_pembukaan_akaun');
            }
        });
    }
};
