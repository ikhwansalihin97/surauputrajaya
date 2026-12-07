<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surau_pertukaran_pentadbir', function (Blueprint $table) {
            $table->string('role_slug', 40)->default('surau')->after('agm_mesyuarat_id');
            $table->string('surau_user_jawatan', 80)->default('Pentadbir Surau')->after('role_slug');
            $table->index(['surau_id', 'surau_user_jawatan', 'status'], 'idx_pertukaran_surau_jawatan_status');
        });
    }

    public function down(): void
    {
        Schema::table('surau_pertukaran_pentadbir', function (Blueprint $table) {
            $table->dropIndex('idx_pertukaran_surau_jawatan_status');
            $table->dropColumn(['role_slug', 'surau_user_jawatan']);
        });
    }
};
