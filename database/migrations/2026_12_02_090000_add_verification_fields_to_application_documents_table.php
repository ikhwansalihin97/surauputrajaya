<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_documents', function (Blueprint $table) {
            $table->boolean('is_disahkan')->default(false)->after('fail_nama_asal');
            $table->foreignId('disahkan_oleh')->nullable()->after('is_disahkan')->constrained('users')->nullOnDelete();
            $table->timestamp('disahkan_at')->nullable()->after('disahkan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('application_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disahkan_oleh');
            $table->dropColumn(['is_disahkan', 'disahkan_at']);
        });
    }
};
