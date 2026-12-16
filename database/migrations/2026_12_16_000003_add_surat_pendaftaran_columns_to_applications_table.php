<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('surat_pendaftaran_no_rujukan', 120)->nullable()->after('submitted_at');
            $table->date('surat_pendaftaran_tarikh')->nullable()->after('surat_pendaftaran_no_rujukan');
            $table->foreignId('surat_pendaftaran_ditandatangani_oleh')
                ->nullable()
                ->after('surat_pendaftaran_tarikh')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('surat_pendaftaran_ditandatangani_oleh');
            $table->dropColumn([
                'surat_pendaftaran_no_rujukan',
                'surat_pendaftaran_tarikh',
            ]);
        });
    }
};
