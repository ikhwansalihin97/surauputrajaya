<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suraus', function (Blueprint $table) {
            if (!Schema::hasColumn('suraus', 'surat_pendaftaran_lama_path')) {
                $table->string('surat_pendaftaran_lama_path')->nullable()->after('no_rujukan_jawi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('suraus', function (Blueprint $table) {
            if (Schema::hasColumn('suraus', 'surat_pendaftaran_lama_path')) {
                $table->dropColumn('surat_pendaftaran_lama_path');
            }
        });
    }
};
