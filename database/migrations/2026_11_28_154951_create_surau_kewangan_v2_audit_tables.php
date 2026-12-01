<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 4. Jadual Pengesahan Penyata Tahunan & Audit Dwi-Pemeriksa V2
        Schema::create('surau_kewangan_v2_penyata_tahunan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->decimal('baki_awal_1jan', 15, 2)->default(0.00);
            $table->decimal('total_pendapatan', 15, 2)->default(0.00);
            $table->decimal('total_perbelanjaan', 15, 2)->default(0.00);
            $table->decimal('lebihan_kurangan', 15, 2)->default(0.00);
            $table->decimal('baki_akhir_31dis', 15, 2)->default(0.00);

            // Pengesahan Pengerusi
            $table->enum('status_pengerusi', ['DRAF', 'MENUNGGU', 'KUIRI', 'DISAHKAN'])->default('DRAF');
            $table->text('catatan_pengerusi')->nullable();
            $table->timestamp('pengerusi_disahkan_at')->nullable();
            $table->foreignId('pengerusi_id')->nullable()->constrained('users')->nullOnDelete();

            // Pengauditan Pemeriksa Kira-Kira 1
            $table->enum('status_pemeriksa_1', ['BELUM_SEMAK', 'MENUNGGU', 'KUIRI', 'DIPERAKUKAN'])->default('BELUM_SEMAK');
            $table->text('catatan_pemeriksa_1')->nullable();
            $table->timestamp('pemeriksa_1_diperaku_at')->nullable();
            $table->foreignId('pemeriksa_1_id')->nullable()->constrained('users')->nullOnDelete();

            // Pengauditan Pemeriksa Kira-Kira 2
            $table->enum('status_pemeriksa_2', ['BELUM_SEMAK', 'MENUNGGU', 'KUIRI', 'DIPERAKUKAN'])->default('BELUM_SEMAK');
            $table->text('catatan_pemeriksa_2')->nullable();
            $table->timestamp('pemeriksa_2_diperaku_at')->nullable();
            $table->foreignId('pemeriksa_2_id')->nullable()->constrained('users')->nullOnDelete();

            // Status Keseluruhan
            $table->enum('status_keseluruhan', ['DRAF', 'MENUNGGU_PENGERUSI', 'MENUNGGU_AUDIT', 'LENGKAP_AUDIT'])->default('DRAF');
            $table->timestamp('tarikh_dihantar')->nullable();
            $table->timestamps();

            $table->unique(['surau_id', 'tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surau_kewangan_v2_penyata_tahunan');
    }
};
