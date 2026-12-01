<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('surau_kewangan_transaksi')) {
            Schema::create('surau_kewangan_transaksi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
                $table->foreignId('agm_sesi_id')->nullable()->constrained('surau_agm_sesi')->nullOnDelete();
                $table->date('tarikh');
                $table->string('jenis', 30); // PENDAPATAN, PERBELANJAAN
                $table->string('kategori', 100);
                $table->text('keterangan');
                $table->decimal('jumlah', 12, 2);
                $table->string('no_resit_baucar', 100)->nullable();
                $table->string('fail_resit_path')->nullable();
                $table->string('status_pengesahan_pengerusi', 30)->default('DRAF'); // DRAF, MENUNGGU, DISAHKAN, KUIRI
                $table->text('catatan_kuiri')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['surau_id', 'tarikh']);
                $table->index(['surau_id', 'jenis']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surau_kewangan_transaksi');
    }
};
