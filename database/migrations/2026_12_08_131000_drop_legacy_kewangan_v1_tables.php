<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buang jadual Modul Kewangan V1 yang telah digantikan sepenuhnya oleh Modul Kewangan V2.
     */
    public function up(): void
    {
        Schema::dropIfExists('surau_kewangan_pengesahan');
        Schema::dropIfExists('surau_agm_penyata_bank');
        Schema::dropIfExists('surau_kewangan_transaksi');
    }

    public function down(): void
    {
        if (!Schema::hasTable('surau_kewangan_transaksi')) {
            Schema::create('surau_kewangan_transaksi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
                $table->date('tarikh');
                $table->enum('jenis', ['PENDAPATAN', 'PERBELANJAAN']);
                $table->string('kategori', 100);
                $table->string('keterangan', 255);
                $table->decimal('jumlah', 12, 2);
                $table->string('no_resit', 100)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['surau_id', 'tarikh']);
                $table->index(['surau_id', 'jenis']);
            });
        }

        if (!Schema::hasTable('surau_agm_penyata_bank')) {
            Schema::create('surau_agm_penyata_bank', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surau_id')->nullable()->constrained('suraus')->cascadeOnDelete();
                $table->foreignId('agm_mesyuarat_id')->nullable()->constrained('surau_agm_mesyuarat')->cascadeOnDelete();
                $table->string('bulan_tahun', 7)->nullable();
                $table->string('nama_bank', 150);
                $table->string('no_akaun', 100)->nullable();
                $table->decimal('baki_akhir', 12, 2)->default(0);
                $table->date('tarikh_penyata')->nullable();
                $table->string('fail_path', 255);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('surau_kewangan_pengesahan')) {
            Schema::create('surau_kewangan_pengesahan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
                $table->foreignId('agm_mesyuarat_id')->nullable()->constrained('surau_agm_mesyuarat')->cascadeOnDelete();
                $table->enum('jenis_laporan', ['ALIRAN_TUNAI', 'PENYATA_TAHUNAN']);
                $table->string('bulan_tahun', 7)->nullable();
                $table->enum('peranan_pengesah', ['PENGERUSI', 'PEMERIKSA_1', 'PEMERIKSA_2']);
                $table->enum('status', ['MENUNGGU', 'DISAHKAN', 'DIPERAKUKAN', 'DITOLAK', 'KUIRI'])->default('MENUNGGU');
                $table->text('catatan')->nullable();
                $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('disahkan_at')->nullable();
                $table->timestamps();
            });
        }
    }
};
