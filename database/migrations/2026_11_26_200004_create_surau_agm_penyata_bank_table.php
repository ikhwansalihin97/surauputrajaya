<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('surau_agm_penyata_bank')) {
            Schema::create('surau_agm_penyata_bank', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agm_mesyuarat_id')->constrained('surau_agm_mesyuarat')->cascadeOnDelete();
                $table->string('nama_bank', 100);
                $table->string('no_akaun', 100);
                $table->decimal('baki_penyata', 12, 2)->default(0.00);
                $table->date('tarikh_penyata')->nullable();
                $table->string('fail_penyata_path');
                $table->foreignId('dimuatnaik_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surau_agm_penyata_bank');
    }
};
