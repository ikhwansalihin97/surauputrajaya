<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('activation_token_expires_at')->nullable()->after('activation_token');
        });

        // Tetapkan tempoh sah 7 hari bagi akaun sedia ada yang masih menunggu pengaktifan
        DB::table('users')
            ->whereNotNull('activation_token')
            ->whereNull('activation_token_expires_at')
            ->update(['activation_token_expires_at' => now()->addDays(7)]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('activation_token_expires_at');
        });
    }
};
