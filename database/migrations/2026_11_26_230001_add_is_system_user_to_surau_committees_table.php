<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('surau_committees', 'is_system_user')) {
            Schema::table('surau_committees', function (Blueprint $table) {
                $table->boolean('is_system_user')->default(false)->after('email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('surau_committees', 'is_system_user')) {
            Schema::table('surau_committees', function (Blueprint $table) {
                $table->dropColumn('is_system_user');
            });
        }
    }
};
