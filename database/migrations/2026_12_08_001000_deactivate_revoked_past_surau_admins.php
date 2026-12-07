<?php

use App\Models\Application;
use App\Models\SurauPertukaranPentadbir;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $bekasIds = SurauPertukaranPentadbir::where('status', 'DITERIMA')
            ->whereNotNull('dari_user_id')
            ->pluck('dari_user_id')
            ->unique();

        foreach ($bekasIds as $userId) {
            $user = User::find($userId);
            if (!$user) {
                continue;
            }

            $adaPermohonanAktif = Application::withDrafts()
                ->where('user_id', $user->id)
                ->whereNotIn('status', ['APPROVED', 'REJECTED'])
                ->exists();

            $adaSerahTugasMenunggu = SurauPertukaranPentadbir::where('kepada_user_id', $user->id)
                ->aktif()
                ->exists();

            if (!$adaPermohonanAktif && !$adaSerahTugasMenunggu && $user->roles()->doesntExist() && $user->suraus()->doesntExist()) {
                $user->update(['is_active' => false]);

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak perlu memulihkan akses akaun yang telah menyerahkan tugas
    }
};
