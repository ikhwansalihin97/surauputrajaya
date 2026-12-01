<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suraus', function (Blueprint $table) {
            $table->string('status_maklumat', 40)
                ->default('BELUM_LENGKAP')
                ->after('kelas_kanak_sebulan');
            $table->timestamp('maklumat_dikemaskini_at')
                ->nullable()
                ->after('status_maklumat');
        });
    }

    public function down(): void
    {
        Schema::table('suraus', function (Blueprint $table) {
            $table->dropColumn(['status_maklumat', 'maklumat_dikemaskini_at']);
        });
    }
};
