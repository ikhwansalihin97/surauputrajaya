<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = [
            ['name' => 'Pengerusi Surau', 'slug' => 'pengerusi', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Bendahari Surau', 'slug' => 'bendahari', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Pemeriksa Kira-Kira', 'slug' => 'pemeriksa', 'created_at' => now(), 'updated_at' => now()],
        ];

        foreach ($roles as $role) {
            if (!DB::table('roles')->where('slug', $role['slug'])->exists()) {
                DB::table('roles')->insert($role);
            }
        }
    }

    public function down(): void
    {
        DB::table('roles')->whereIn('slug', ['pengerusi', 'bendahari', 'pemeriksa'])->delete();
    }
};
