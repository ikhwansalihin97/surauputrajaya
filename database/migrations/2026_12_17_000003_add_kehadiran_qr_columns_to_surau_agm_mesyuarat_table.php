<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah token unik & suis kawalan bagi pendaftaran kehadiran AGM melalui Kod QR / pautan awam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surau_agm_mesyuarat', function (Blueprint $table) {
            $table->string('kehadiran_token', 64)
                ->nullable()
                ->unique()
                ->after('lokasi');
            $table->boolean('kehadiran_qr_aktif')
                ->default(true)
                ->after('kehadiran_token');
        });
    }

    public function down(): void
    {
        Schema::table('surau_agm_mesyuarat', function (Blueprint $table) {
            $table->dropUnique(['kehadiran_token']);
            $table->dropColumn(['kehadiran_token', 'kehadiran_qr_aktif']);
        });
    }
};
