<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('surau_kewangan_pengesahan');

        Schema::create('surau_kewangan_pengesahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
            $table->foreignId('agm_mesyuarat_id')->nullable()->constrained('surau_agm_mesyuarat')->cascadeOnDelete();
            $table->string('jenis_laporan', 30); // ALIRAN_TUNAI, PENYATA_TAHUNAN
            $table->string('bulan_tahun', 7)->nullable(); // YYYY-MM
            $table->string('peranan_pengesah', 30); // PENGERUSI, PEMERIKSA_1, PEMERIKSA_2
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('MENUNGGU'); // MENUNGGU, DISAHKAN, DIPERAKUKAN, KUIRI
            $table->text('catatan')->nullable();
            $table->dateTime('tarikh_tindakan')->nullable();
            $table->timestamps();

            $table->index(['surau_id', 'jenis_laporan'], 'skp_surau_laporan_idx');
            $table->index(['agm_mesyuarat_id', 'peranan_pengesah'], 'skp_mesyuarat_peranan_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surau_kewangan_pengesahan');
    }
};
