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
        // 1. Tetapan & Baki Pembukaan Tahunan Surau V2
        Schema::create('surau_kewangan_v2_tetapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->decimal('baki_awal_tunai', 15, 2)->default(0.00);
            $table->decimal('baki_awal_bank', 15, 2)->default(0.00);
            $table->string('nama_bank', 100)->nullable();
            $table->string('no_akaun_bank', 50)->nullable();
            $table->timestamps();

            $table->unique(['surau_id', 'tahun']);
        });

        // 2. Transaksi Harian Pendapatan & Perbelanjaan V2
        Schema::create('surau_kewangan_v2_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
            $table->date('tarikh');
            $table->string('bulan_tahun', 7); // Format: YYYY-MM
            $table->enum('jenis', ['PENDAPATAN', 'PERBELANJAAN']);
            $table->string('kategori', 100);
            $table->string('kaedah_bayaran', 50)->default('BANK_TRANSFER');
            $table->string('keterangan', 500);
            $table->decimal('jumlah', 15, 2);
            $table->string('no_resit_baucar', 100)->nullable();
            $table->string('fail_resit_path', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['surau_id', 'bulan_tahun']);
            $table->index(['surau_id', 'tarikh']);
        });

        // 3. Rekod Penutupan Akaun Bulanan & Pengesahan Pengerusi V2
        Schema::create('surau_kewangan_v2_tutup_bulan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
            $table->string('bulan_tahun', 7); // Format: YYYY-MM
            $table->decimal('baki_bawa_kehadapan', 15, 2)->default(0.00);
            $table->decimal('jumlah_pendapatan', 15, 2)->default(0.00);
            $table->decimal('jumlah_perbelanjaan', 15, 2)->default(0.00);
            $table->decimal('baki_akhir_buku', 15, 2)->default(0.00);

            // Penyata Bank Rasmi
            $table->string('nama_bank', 100)->nullable();
            $table->string('no_akaun_bank', 50)->nullable();
            $table->decimal('baki_penyata_bank', 15, 2)->nullable();
            $table->string('fail_penyata_bank_path', 255)->nullable();
            $table->date('tarikh_penyata')->nullable();
            $table->decimal('perbezaan_rekod_bank', 15, 2)->default(0.00);

            // Status Pengesahan Pengerusi
            $table->enum('status', ['DRAF', 'MENUNGGU', 'KUIRI', 'DISAHKAN'])->default('DRAF');
            $table->text('catatan_pengerusi')->nullable();
            $table->timestamp('tarikh_dihantar')->nullable();
            $table->timestamp('tarikh_disahkan')->nullable();
            $table->foreignId('pengerusi_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['surau_id', 'bulan_tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surau_kewangan_v2_tutup_bulan');
        Schema::dropIfExists('surau_kewangan_v2_transaksi');
        Schema::dropIfExists('surau_kewangan_v2_tetapan');
    }
};
