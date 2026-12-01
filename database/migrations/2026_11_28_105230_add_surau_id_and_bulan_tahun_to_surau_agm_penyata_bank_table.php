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
        Schema::table('surau_agm_penyata_bank', function (Blueprint $table) {
            $table->foreignId('surau_id')->nullable()->after('id')->constrained('suraus')->cascadeOnDelete();
            $table->string('bulan_tahun', 7)->nullable()->after('no_akaun'); // Cth: '2026-01'
            $table->unsignedBigInteger('agm_mesyuarat_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surau_agm_penyata_bank', function (Blueprint $table) {
            $table->dropForeign(['surau_id']);
            $table->dropColumn(['surau_id', 'bulan_tahun']);
        });
    }
};
