<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            1 => ['slug' => 'admin',     'name' => 'Pentadbir Sistem'],
            2 => ['slug' => 'jawi',      'name' => 'Pentadbir JAWI'],
            3 => ['slug' => 'masjid',    'name' => 'Pentadbir Masjid'],
            4 => ['slug' => 'surau',     'name' => 'Pentadbir Surau'],
            5 => ['slug' => 'pengerusi', 'name' => 'Pengerusi Surau'],
            6 => ['slug' => 'bendahari', 'name' => 'Bendahari Surau'],
            7 => ['slug' => 'pemeriksa', 'name' => 'Pemeriksa Kira-Kira'],
        ];

        foreach ($roles as $role) {
            $record = Role::firstOrCreate(
                ['slug' => $role['slug']],
                ['name' => $role['name']]
            );

            if ($record->name !== $role['name']) {
                $record->update(['name' => $role['name']]);
            }
        }

        $this->reorderRoles($roles);
    }

    /**
     * Tetapkan ID role secara deterministik tanpa memutuskan role_user.
     */
    private function reorderRoles(array $definitions): void
    {
        DB::transaction(function () use ($definitions): void {
            $allRoles = Role::query()->orderBy('id')->get();
            $roleSlugsById = $allRoles->pluck('slug', 'id');
            $pivotRows = DB::table('role_user')
                ->get(['user_id', 'role_id', 'created_at', 'updated_at']);

            // Simpan hubungan pengguna berdasarkan slug sebelum menukar ID.
            $userRoles = $pivotRows->map(function (object $pivot) use ($roleSlugsById): ?array {
                $slug = $roleSlugsById->get($pivot->role_id);

                if (!$slug) {
                    return null;
                }

                return [
                    'user_id' => $pivot->user_id,
                    'slug' => $slug,
                    'created_at' => $pivot->created_at,
                    'updated_at' => $pivot->updated_at,
                ];
            })->filter()->values();

            // Kosongkan pivot seketika supaya primary key role boleh disusun semula.
            DB::table('role_user')->delete();

            $temporaryBase = max(
                (int) ($allRoles->max('id') ?? 0),
                count($allRoles),
                max(array_keys($definitions)),
            ) + 1000;

            $temporaryIds = [];
            foreach ($allRoles as $index => $role) {
                $temporaryId = $temporaryBase + $index;
                DB::table('roles')->where('id', $role->id)->update(['id' => $temporaryId]);
                $temporaryIds[$role->slug] = $temporaryId;
            }

            $assignedIds = [];
            foreach ($definitions as $id => $definition) {
                DB::table('roles')
                    ->where('id', $temporaryIds[$definition['slug']])
                    ->update(['id' => $id]);

                $assignedIds[$definition['slug']] = $id;
            }

            // Role tambahan yang bukan dalam senarai rasmi diletakkan selepas ID 7.
            $nextId = max(array_keys($definitions)) + 1;
            foreach ($allRoles as $role) {
                if (isset($assignedIds[$role->slug])) {
                    continue;
                }

                DB::table('roles')
                    ->where('id', $temporaryIds[$role->slug])
                    ->update(['id' => $nextId]);

                $assignedIds[$role->slug] = $nextId++;
            }

            foreach ($userRoles as $userRole) {
                DB::table('role_user')->insert([
                    'user_id' => $userRole['user_id'],
                    'role_id' => $assignedIds[$userRole['slug']],
                    'created_at' => $userRole['created_at'],
                    'updated_at' => $userRole['updated_at'],
                ]);
            }
        });
    }
}
