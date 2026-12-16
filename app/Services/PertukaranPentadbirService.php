<?php

namespace App\Services;

use App\Mail\PertukaranPentadbirMail;
use App\Models\Application;
use App\Models\EmailLog;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauCommittee;
use App\Models\SurauPertukaranPentadbir;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Serah tugas & penerimaan pelantikan jawatan sistem surau
 * (Pentadbir Surau / Setiausaha, Pengerusi, Bendahari, Pemeriksa Kira-Kira 1 & 2).
 *
 * 1. Calon dipadankan melalui e-mel (atau akaun baharu dicipta tanpa peranan + pautan pengaktifan).
 * 2. Pemegang jawatan semasa kekal mempunyai akses sementara sepanjang permintaan menunggu.
 * 3. Calon log masuk dan klik Setuju Terima -> peranan diaktifkan untuk calon; akses penyandang lama bagi jawatan itu ditarik balik.
 */
class PertukaranPentadbirService
{
    /** Cipta permintaan serah tugas / pelantikan bagi jawatan sistem tertentu */
    public function minta(
        Surau $surau,
        SurauCommittee $ajk,
        User $peminta,
        ?SurauAgmMesyuarat $mesyuarat = null,
        bool $hantarEmel = true,
        string $roleSlug = 'surau',
        string $surauUserJawatan = 'Pentadbir Surau',
        ?User $dariUser = null
    ): SurauPertukaranPentadbir {
        $email = strtolower(trim((string) $ajk->email));
        $adalahPentadbir = $roleSlug === 'surau' && $surauUserJawatan === 'Pentadbir Surau';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'calon' => "E-mel {$ajk->nama} diperlukan untuk serah tugas {$surauUserJawatan}. Sila kemaskini senarai AJK terlebih dahulu.",
            ]);
        }

        if ($adalahPentadbir) {
            $dariUser ??= $surau->user;
            if ($surau->user && strtolower($surau->user->email) === $email) {
                throw ValidationException::withMessages([
                    'calon' => "{$ajk->nama} ialah Pentadbir Surau semasa.",
                ]);
            }
        }

        $pertukaran = DB::transaction(function () use ($surau, $ajk, $peminta, $mesyuarat, $email, $roleSlug, $surauUserJawatan, $dariUser) {
            // Hanya satu permintaan menunggu bagi setiap jawatan pada sesuatu surau
            $menungguLama = $surau->pertukaranPentadbir()
                ->menunggu()
                ->where('surau_user_jawatan', $surauUserJawatan)
                ->get();

            foreach ($menungguLama as $lama) {
                $this->tamatkan($lama, 'DIBATALKAN');
            }

            $akaun  = User::whereRaw('LOWER(email) = ?', [$email])->first();
            $baharu = !$akaun;
            if ($akaun) {
                $ralatKonflik = User::semakKonflikIcEmel($ajk->ic_no, $email);
                if ($ralatKonflik !== null) {
                    throw ValidationException::withMessages(['calon' => $ralatKonflik]);
                }
                if (!$akaun->is_active) {
                    $akaun->update(['is_active' => true]);
                }
                if (blank($akaun->no_kad_pengenalan)) {
                    $icCalon = preg_replace('/\D+/', '', (string) $ajk->ic_no);
                    if (strlen($icCalon) === 12 && !User::whereRaw("REPLACE(COALESCE(no_kad_pengenalan, ''), '-', '') = ?", [$icCalon])->exists()) {
                        $akaun->update(['no_kad_pengenalan' => $icCalon]);
                    }
                }
            }
            $akaun ??= $this->ciptaAkaun($ajk, $email, $surauUserJawatan);

            $pertukaran = SurauPertukaranPentadbir::create([
                'surau_id'           => $surau->id,
                'agm_mesyuarat_id'   => $mesyuarat?->id,
                'role_slug'          => $roleSlug,
                'surau_user_jawatan' => $surauUserJawatan,
                'dari_user_id'       => $dariUser?->id,
                'kepada_user_id'     => $akaun->id,
                'akaun_baharu'       => $baharu,
                'calon_nama'         => $ajk->nama,
                'calon_ic'           => preg_replace('/\D+/', '', (string) $ajk->ic_no) ?: null,
                'calon_email'        => $akaun->email,
                'calon_no_tel'       => preg_replace('/\D+/', '', (string) $ajk->no_tel) ?: null,
                'calon_jawatan'      => $ajk->jawatan ?: $surauUserJawatan,
                'status'             => 'MENUNGGU',
                'tamat_at'           => now()->addDays(SurauPertukaranPentadbir::TEMPOH_HARI),
                'diminta_oleh'       => $peminta->id,
            ]);

            $this->log($surau, $peminta, "Permintaan serah tugas {$surauUserJawatan} kepada {$ajk->nama} ({$ajk->jawatan})"
                . ($baharu ? ' dihantar; akaun baharu dicipta.' : ' dihantar.'));

            return $pertukaran;
        });

        if ($hantarEmel) {
            $this->emel($pertukaran, 'PERMINTAAN');
        }

        return $pertukaran;
    }

    /** Hantar semula e-mel permintaan dan lanjutkan tempoh */
    public function hantarSemula(SurauPertukaranPentadbir $pertukaran): void
    {
        $pertukaran->update(['tamat_at' => now()->addDays(SurauPertukaranPentadbir::TEMPOH_HARI)]);
        $this->emel($pertukaran, 'PERMINTAAN');
    }

    public function batal(SurauPertukaranPentadbir $pertukaran, User $oleh): void
    {
        DB::transaction(fn () => $this->tamatkan($pertukaran, 'DIBATALKAN'));
        $this->log($pertukaran->surau, $oleh, "Permintaan serah tugas Pentadbir Surau kepada {$pertukaran->calon_nama} dibatalkan.");
    }

    /**
     * Calon (pengguna log masuk) menerima serah tugas / pelantikan jawatan.
     */
    public function terima(SurauPertukaranPentadbir $pertukaran, User $calon): void
    {
        DB::transaction(function () use ($pertukaran, $calon) {
            $pertukaran = SurauPertukaranPentadbir::lockForUpdate()->findOrFail($pertukaran->id);
            abort_unless($pertukaran->kepada_user_id === $calon->id, 403);
            abort_unless($pertukaran->status === 'MENUNGGU' && !$pertukaran->telahTamat(), 410, 'Permintaan serah tugas ini tidak lagi sah.');

            $surau = Surau::lockForUpdate()->findOrFail($pertukaran->surau_id);
            $roleSlug = $pertukaran->role_slug ?: 'surau';
            $jawatanSistem = $pertukaran->surau_user_jawatan ?: 'Pentadbir Surau';
            $adalahPentadbir = $pertukaran->adakahPentadbirSurau();

            $namaPerananDefault = match ($roleSlug) {
                'pengerusi' => 'Pengerusi Surau',
                'bendahari' => 'Bendahari Surau',
                'pemeriksa' => 'Pemeriksa Kira-Kira',
                default     => 'Pentadbir Surau',
            };

            $peranan = Role::firstOrCreate(['slug' => $roleSlug], ['name' => $namaPerananDefault]);
            $calon->roles()->syncWithoutDetaching([$peranan->id]);
            if (!$calon->is_active) {
                $calon->update(['is_active' => true]);
            }

            $jawatanRekod = $adalahPentadbir ? 'Setiausaha' : $jawatanSistem;
            DB::table('surau_user')->updateOrInsert(
                [
                    'surau_id' => $surau->id,
                    'user_id'  => $calon->id,
                    'jawatan'  => $jawatanRekod,
                ],
                [
                    'is_active'  => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $notaTarikAkses = '';
            $penggunaLamaIds = collect();

            if ($adalahPentadbir) {
                $lama = $surau->user;
                $surau->update(['user_id' => $calon->id]);

                $sasaranIds = collect([$lama?->id, $pertukaran->dari_user_id])
                    ->filter(fn ($id) => $id && (int) $id !== (int) $calon->id)
                    ->unique();

                if ($sasaranIds->isNotEmpty()) {
                    DB::table('surau_user')
                        ->where('surau_id', $surau->id)
                        ->whereIn('user_id', $sasaranIds->all())
                        ->whereIn('jawatan', ['Setiausaha', 'Pentadbir Surau'])
                        ->update(['is_active' => false, 'updated_at' => now()]);
                    $penggunaLamaIds = $sasaranIds;
                }
            } else {
                $padananJawatan = $jawatanSistem === 'Pemeriksa Kira-Kira 1'
                    ? ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira']
                    : [$jawatanSistem];

                $rekodAktifLama = DB::table('surau_user')
                    ->where('surau_id', $surau->id)
                    ->whereIn('jawatan', $padananJawatan)
                    ->where('is_active', true)
                    ->where('user_id', '!=', $calon->id)
                    ->get(['id', 'user_id']);

                if ($rekodAktifLama->isNotEmpty()) {
                    DB::table('surau_user')
                        ->whereIn('id', $rekodAktifLama->pluck('id')->all())
                        ->update(['is_active' => false, 'updated_at' => now()]);
                    $penggunaLamaIds = $rekodAktifLama->pluck('user_id')->unique();
                }

                if ($pertukaran->dari_user_id && (int) $pertukaran->dari_user_id !== (int) $calon->id) {
                    $penggunaLamaIds = $penggunaLamaIds->push($pertukaran->dari_user_id)->unique();
                }
            }

            if ($penggunaLamaIds->isNotEmpty()) {
                $dinonaktif = false;
                $ditarik = false;
                foreach (User::whereIn('id', $penggunaLamaIds->all())->get() as $penggunaLama) {
                    if ($penggunaLama->selaraskanAksesDanStatusAkaun([$roleSlug])) {
                        $ditarik = true;
                    }
                    if (!$penggunaLama->fresh()->is_active) {
                        $dinonaktif = true;
                    }
                }

                if ($dinonaktif) {
                    $notaTarikAkses = ' Akses dan akaun pengguna lama telah dinyahaktifkan.';
                } elseif ($ditarik) {
                    $notaTarikAkses = " Akses {$pertukaran->labelPerananSistem()} pengguna lama ditarik balik.";
                }
            }

            $pertukaran->update(['status' => 'DITERIMA', 'diputuskan_at' => now()]);

            $lamaNama = $pertukaran->dari?->name;
            $this->log($surau, $calon, "Serah tugas {$pertukaran->labelPerananSistem()} diterima oleh {$calon->name}"
                . ($lamaNama ? " (menggantikan {$lamaNama})" : '') . '.' . $notaTarikAkses);
        });

        if ($pertukaran->fresh()->dari) {
            $this->emel($pertukaran->fresh(), 'DITERIMA');
        }
    }

    /** Calon (pengguna log masuk) menolak serah tugas */
    public function tolak(SurauPertukaranPentadbir $pertukaran, User $calon): void
    {
        abort_unless($pertukaran->kepada_user_id === $calon->id, 403);
        abort_unless($pertukaran->status === 'MENUNGGU', 410, 'Permintaan serah tugas ini tidak lagi sah.');

        $pertukaran->update(['status' => 'DITOLAK', 'diputuskan_at' => now()]);
        $this->log($pertukaran->surau, $calon, "Serah tugas {$pertukaran->labelPerananSistem()} ditolak oleh {$calon->name}.");
        if ($pertukaran->dari) {
            $this->emel($pertukaran, 'DITOLAK');
        }
    }

    /** PERMINTAAN -> calon; DITERIMA / DITOLAK -> pentadbir lama */
    public function emel(SurauPertukaranPentadbir $pertukaran, string $jenis): bool
    {
        $pertukaran->loadMissing(['surau.masjid', 'dari', 'kepada']);
        $kepada = $jenis === 'PERMINTAAN' ? $pertukaran->calon_email : $pertukaran->dari?->email;
        if (!filter_var($kepada, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $mail = new PertukaranPentadbirMail($pertukaran, $jenis);
        try {
            Mail::to($kepada)->send($mail);
            $status = 'SENT';
            $error  = null;
        } catch (\Throwable $e) {
            Log::error("Gagal hantar e-mel serah tugas pentadbir ({$jenis}) kepada {$kepada}: " . $e->getMessage());
            $status = 'FAILED';
            $error  = $e->getMessage();
        }

        EmailLog::create([
            'application_id' => null,
            'mail_type'      => 'PERTUKARAN_PENTADBIR_' . $jenis,
            'to_email'       => json_encode([$kepada]),
            'subject'        => $mail->envelope()->subject,
            'status'         => $status,
            'error_message'  => $error,
            'sent_at'        => $status === 'SENT' ? now() : null,
        ]);

        return $status === 'SENT';
    }

    /** Akaun baharu (tanpa peranan) untuk calon yang belum berdaftar; diaktifkan melalui pautan e-mel */
    private function ciptaAkaun(SurauCommittee $ajk, string $email, ?string $jawatanFallback = null): User
    {
        $ralatKonflik = User::semakKonflikIcEmel($ajk->ic_no, $email);
        if ($ralatKonflik !== null) {
            throw ValidationException::withMessages(['calon' => $ralatKonflik]);
        }

        $ic = preg_replace('/\D+/', '', (string) $ajk->ic_no);
        $icBolehGuna = strlen($ic) === 12
            && !User::whereRaw("REPLACE(COALESCE(no_kad_pengenalan, ''), '-', '') = ?", [$ic])->exists();

        return User::create([
            'name'                => $ajk->nama,
            'no_kad_pengenalan'   => $icBolehGuna ? $ic : null,
            'email'               => $email,
            'no_telefon_bimbit'   => preg_replace('/\D+/', '', (string) $ajk->no_tel) ?: null,
            'jawatan'             => $ajk->jawatan ?: $jawatanFallback,
            'status_perkhidmatan' => 'LAIN_LAIN',
            'password'            => Hash::make(Str::random(40)),
            'is_active'           => true,
            'is_first_login'      => true,
            'activation_token'    => Str::random(64),
        ]);
    }

    /**
     * Tamatkan permintaan menunggu. Akaun yang dicipta khusus untuk permintaan ini dan belum
     * diaktifkan / tiada peranan dipadam supaya tiada akaun tergantung.
     */
    private function tamatkan(SurauPertukaranPentadbir $pertukaran, string $status): void
    {
        $pertukaran->update(['status' => $status, 'diputuskan_at' => now()]);

        // Akaun mungkin dicipta oleh permintaan surau lain (calon yang sama dipilih oleh beberapa surau)
        $akaun = $pertukaran->kepada;
        if (!$akaun || empty($akaun->activation_token)
            || !SurauPertukaranPentadbir::where('kepada_user_id', $akaun->id)->where('akaun_baharu', true)->exists()) {
            return;
        }

        $masihDiguna = $akaun->roles()->exists()
            || $akaun->suraus()->exists()
            || Application::withDrafts()->where('user_id', $akaun->id)->exists()
            || SurauPertukaranPentadbir::where('kepada_user_id', $akaun->id)->menunggu()->exists();

        if (!$masihDiguna) {
            $akaun->delete();
        }
    }

    private function log(Surau $surau, ?User $oleh, string $mesej): void
    {
        $log = activity()->useLog('surau')->performedOn($surau);
        if ($oleh) {
            $log->causedBy($oleh);
        }
        $log->log("{$mesej} Surau: '{$surau->nama_surau}'.");
    }
}
