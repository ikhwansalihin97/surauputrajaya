<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('application_meeting_minutes') && Schema::hasTable('application_documents')) {
            $minutes = DB::table('application_meeting_minutes')->get();

            foreach ($minutes as $minute) {
                $exists = DB::table('application_documents')
                    ->where('application_id', $minute->application_id)
                    ->where('jenis_dokumen', 'MINIT_MESYUARAT')
                    ->where('fail_path', $minute->fail_path)
                    ->exists();

                if (!$exists) {
                    DB::table('application_documents')->insert([
                        'application_id' => $minute->application_id,
                        'jenis_dokumen'  => 'MINIT_MESYUARAT',
                        'fail_path'      => $minute->fail_path,
                        'fail_nama_asal' => basename($minute->fail_path),
                        'created_at'     => $minute->created_at ?? now(),
                        'updated_at'     => $minute->updated_at ?? now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pengekalan data sedia ada
    }
};
