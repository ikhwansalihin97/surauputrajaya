<?php

use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauCommittee;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Surau::all() as $surau) {
            $bil1Terkini = SurauAgmMesyuarat::whereHas('sesi', fn ($q) => $q->where('surau_id', $surau->id))
                ->where('bilangan', 1)
                ->where('status_pengesahan', 'DISAHKAN')
                ->orderByDesc('tahun')
                ->orderByDesc('id')
                ->first();

            if (!$bil1Terkini) {
                continue;
            }

            $ajks = SurauCommittee::where('agm_sesi_id', $bil1Terkini->agm_sesi_id)->get();
            $pasanganAktif = [];

            $petaJawatan = [
                'Pengerusi Surau'     => $ajks->first(fn ($a) => $a->jawatan === 'Pengerusi'),
                'Bendahari Surau'     => $ajks->first(fn ($a) => $a->jawatan === 'Bendahari'),
                'Pemeriksa Kira-Kira 1' => $ajks->first(fn ($a) => in_array($a->jawatan, ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira'])),
                'Pemeriksa Kira-Kira 2' => $ajks->first(fn ($a) => $a->jawatan === 'Pemeriksa Kira-Kira 2'),
            ];

            foreach ($petaJawatan as $label => $ajk) {
                if (!$ajk || !filter_var($ajk->email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                $email = strtolower(trim((string) $ajk->email));
                $u = User::where('email', $email)->first()
                    ?? ($ajk->ic_no ? User::where('no_kad_pengenalan', $ajk->ic_no)->first() : null);
                if ($u) {
                    $pasanganAktif[] = $u->id . '|' . $label;
                }
            }

            foreach ($ajks->filter(fn ($a) => $a->is_system_user && !in_array($a->jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira'])) as $ajk) {
                $email = strtolower(trim((string) $ajk->email));
                $u = $email !== '' ? User::where('email', $email)->first() : null;
                if ($u) {
                    $pasanganAktif[] = $u->id . '|' . $ajk->jawatan;
                }
            }

            $rekodLama = DB::table('surau_user')
                ->where('surau_id', $surau->id)
                ->where('is_active', true)
                ->whereNotIn('jawatan', ['Setiausaha', 'Pentadbir Surau'])
                ->get(['id', 'user_id', 'jawatan'])
                ->filter(fn ($r) => !in_array($r->user_id . '|' . $r->jawatan, $pasanganAktif, true));

            if ($rekodLama->isNotEmpty()) {
                DB::table('surau_user')
                    ->whereIn('id', $rekodLama->pluck('id')->all())
                    ->update(['is_active' => false, 'updated_at' => now()]);

                foreach (User::whereIn('id', $rekodLama->pluck('user_id')->unique())->get() as $uLama) {
                    $uLama->selaraskanAksesDanStatusAkaun();
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak memulihkan akses lama yang telah digantikan
    }
};
