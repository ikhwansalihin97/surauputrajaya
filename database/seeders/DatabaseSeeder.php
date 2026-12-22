<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AgencySeeder::class,
            RoleSeeder::class,
            RoleAndUserSeeder::class,
            MasjidSeeder::class,
            DemoPermohonanSeeder::class,
            DemoAgmKewanganSeeder::class,
            DemoKemaskiniDataSeeder::class,
        ]);
    }
}
