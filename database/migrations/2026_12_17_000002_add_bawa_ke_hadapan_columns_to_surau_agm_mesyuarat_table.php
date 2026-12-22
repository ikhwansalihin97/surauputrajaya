<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sokongan Pendaftaran AJK Penggal Semasa (Bawa Ke Hadapan) bagi Surau Sedia Ada:
 * - adalah_bawa_ke_hadapan           : bezakan rekod AJK bawa ke hadapan daripada mesyuarat AGM sebenar
 * - agm_bil2_selesai_sebelum_sistem  : tanda AGM Bil. 2 sesi lama telah selesai sebelum guna sistem
 * - surat_pentauliahan_lama_path     : fail PDF wajib Surat Pentauliahan AJK sedia ada daripada JAWI
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surau_agm_mesyuarat', function (Blueprint $table) {
            $table->boolean('adalah_bawa_ke_hadapan')
                ->default(false)
                ->after('bilangan');
            $table->boolean('agm_bil2_selesai_sebelum_sistem')
                ->default(false)
                ->after('adalah_bawa_ke_hadapan');
            $table->string('surat_pentauliahan_lama_path')
                ->nullable()
                ->after('minit_path');
        });
    }

    public function down(): void
    {
        Schema::table('surau_agm_mesyuarat', function (Blueprint $table) {
            $table->dropColumn([
                'adalah_bawa_ke_hadapan',
                'agm_bil2_selesai_sebelum_sistem',
                'surat_pentauliahan_lama_path',
            ]);
        });
    }
};
