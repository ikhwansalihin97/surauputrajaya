<?php

namespace App\Services;

use App\Mail\AgmDihantarUntukPengesahanMail;
use App\Mail\PengesahanAgmMail;
use App\Mail\LantikanAkaunKewanganMail;
use App\Models\EmailLog;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmPengesahan;
use App\Models\SurauCommittee;
use App\Models\SurauPertukaranPentadbir;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pengesahan JAWI bagi Keputusan Mesyuarat AGM.
 *
 * 1. Surau melengkapkan Keputusan (minit, AJK, pilihan pentadbir / laporan kewangan) dan menghantar.
 * 2. JAWI meluluskan atau menolak setiap item. Item yang ditolak dibuka semula kepada surau;
 *    item yang diluluskan kekal diluluskan dalam pusingan seterusnya.
 * 3. Apabila semua item diluluskan (DISAHKAN) dan pentadbir baharu dipilih, permintaan serah tugas
 *    barulah dihantar kepada calon. Calon masih perlu log masuk dan menerima.
 */
class PengesahanAgmService
{
    public function __construct(private PertukaranPentadbirService $pertukaran)
    {
    }

    /** Senarai perkara yang belum lengkap sebelum boleh dihantar */
    public function kekurangan(SurauAgmMesyuarat $mesyuarat, Surau $surau): array
    {
        $kurang = [];
        if ($mesyuarat->isBawaKeHadapan()) {
            if (!$mesyuarat->adaSuratPentauliahanLama()) {
                $kurang[] = 'Salinan Surat Pentauliahan AJK Sedia Ada (PDF) belum dimuat naik.';
            }
        } elseif (!$mesyuarat->minit_path) {
            $kurang[] = 'Minit mesyuarat belum dimuat naik.';
        }
        if ($mesyuarat->perluLaporanKewangan()) {
            if (!$mesyuarat->laporan_kewangan_path) {
                $kurang[] = 'Penyata kewangan tahunan belum dijana/dimuat naik.';
            }
            if (!$mesyuarat->bolehMuatNaikPenyataLuarSistem()) {
                $adaPenyataBank = \App\Models\SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
                    ->where('bulan_tahun', 'like', "{$mesyuarat->tahunKewangan()}-%")
                    ->whereNotNull('fail_penyata_bank_path')
                    ->exists();
                if (!$adaPenyataBank) {
                    $kurang[] = 'Salinan Penyata Bank rasmi belum dimuat naik oleh Bendahari.';
                }
                if (!$mesyuarat->isPenyataDisahkanPengerusi()) {
                    $kurang[] = 'Penyata kewangan tahunan belum disahkan oleh Pengerusi Surau.';
                }
                if (!$mesyuarat->isLengkapAuditDwiPemeriksa()) {
                    $kurang[] = 'Penyata kewangan tahunan belum lengkap diperakukan oleh kedua-dua Pemeriksa Kira-Kira (Perakuan 2/2 diperlukan).';
                }
            }
        }
        foreach ($mesyuarat->itemBelumDibetulkan() as $i) {
            $kurang[] = $mesyuarat->labelItemPengesahan($i) . ' yang ditolak JAWI belum dibetulkan.';
        }
        if ($mesyuarat->bilangan === 1) {
            $mesyuarat->syncPentadbirDaripadaSetiausaha();
            $ajk = $this->ajkSesi($mesyuarat);
            $adaWajib = collect(SurauCommittee::JAWATAN_WAJIB)->every(fn ($j) => $ajk->contains('jawatan', $j));
            if (!$adaWajib) {
                $kurang[] = 'Senarai AJK sesi ini belum lengkap (Pengerusi, Timbalan Pengerusi, Setiausaha dan Bendahari).';
            }
            $setiausaha = $ajk->firstWhere('jawatan', 'Setiausaha');
            if ($setiausaha && !filter_var(trim((string) $setiausaha->email), FILTER_VALIDATE_EMAIL)) {
                $kurang[] = 'E-mel Setiausaha diperlukan bagi tujuan pendaftaran dan akses Pentadbir Surau.';
            }
            $adaPemeriksa1 = $ajk->contains(fn ($c) => in_array($c->jawatan, ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira']));
            $adaPemeriksa2 = $ajk->contains(fn ($c) => $c->jawatan === 'Pemeriksa Kira-Kira 2');
            if (!$adaPemeriksa1 || !$adaPemeriksa2) {
                $kurang[] = 'Pelantikan 2 orang Pemeriksa Kira-Kira belum lengkap.';
            }
        }

        return $kurang;
    }

    /** Surau menghantar (atau menghantar semula) untuk pengesahan JAWI */
    public function hantar(SurauAgmMesyuarat $mesyuarat, Surau $surau, User $oleh): SurauAgmPengesahan
    {
        $pusingan = DB::transaction(function () use ($mesyuarat, $surau, $oleh) {
            $mesyuarat = SurauAgmMesyuarat::lockForUpdate()->findOrFail($mesyuarat->id);

            if (!$mesyuarat->bolehHantarPengesahan()) {
                throw ValidationException::withMessages(['pengesahan' => 'Keputusan mesyuarat ini telah dihantar untuk pengesahan JAWI.']);
            }
            if ($kurang = $this->kekurangan($mesyuarat, $surau)) {
                throw ValidationException::withMessages(['pengesahan' => $kurang]);
            }

            // Kemas kini salinan calon daripada baris AJK terkini (baris AJK dicipta semula setiap kali disimpan)
            if ($mesyuarat->pentadbir_pilihan === 'BAHARU') {
                $email = strtolower($mesyuarat->pentadbir_calon['email']);
                $ajk = $this->ajkSesi($mesyuarat)->first(fn ($c) => strtolower(trim((string) $c->email)) === $email);
                $mesyuarat->pentadbir_calon = self::salinanCalon($ajk);
            }

            $lama = $mesyuarat->pengesahanTerkini;
            $item = [];
            foreach ($mesyuarat->itemPengesahan() as $i) {
                $diluluskan = $lama?->status($i) === 'DILULUSKAN';

                // Jika pilihan pentadbir diubah semasa pembetulan, ia perlu dinilai semula oleh JAWI
                if ($i === 'pentadbir' && (
                    $mesyuarat->pentadbir_pilihan !== $lama?->pentadbir_pilihan ||
                    $mesyuarat->pentadbir_calon !== $lama?->pentadbir_calon
                )) {
                    $diluluskan = false;
                }

                $item["{$i}_status"]  = $diluluskan ? 'DILULUSKAN' : 'MENUNGGU';
                $item["{$i}_catatan"] = $diluluskan ? $lama->catatan($i) : null;
            }

            $pusingan = $mesyuarat->pengesahan()->create($item + [
                'pusingan'          => ($lama?->pusingan ?? 0) + 1,
                'pentadbir_pilihan' => $mesyuarat->pentadbir_pilihan,
                'pentadbir_calon'   => $mesyuarat->pentadbir_calon,
                'dihantar_oleh'     => $oleh->id,
                'dihantar_at'       => now(),
            ]);

            $mesyuarat->update(['status_pengesahan' => 'MENUNGGU', 'dihantar_pengesahan_at' => now()]);

            $this->log($surau, $oleh, $mesyuarat, $pusingan->pusingan > 1
                ? "Keputusan dihantar semula untuk pengesahan JAWI (pusingan {$pusingan->pusingan})"
                : 'Keputusan dihantar untuk pengesahan JAWI');

            return $pusingan;
        });

        // Selepas transaksi berjaya: maklumkan semua Pentadbir JAWI ada mesyuarat menunggu pengesahan
        $this->emelPengesahanJawi($mesyuarat->fresh(['sesi.surau.masjid', 'sesi.surau.user']), $pusingan);

        return $pusingan;
    }

    /**
     * JAWI memutuskan item yang menunggu. $keputusan = [item => ['status' => DILULUSKAN|DITOLAK, 'catatan' => ?string]]
     */
    public function putuskan(SurauAgmMesyuarat $mesyuarat, array $keputusan, User $jawi): SurauAgmMesyuarat
    {
        $senaraiPertukaran = [];
        $senaraiEmelLantikan = [];

        $mesyuarat = DB::transaction(function () use ($mesyuarat, $keputusan, $jawi, &$senaraiPertukaran, &$senaraiEmelLantikan) {
            $mesyuarat = SurauAgmMesyuarat::with('sesi.surau.user')->lockForUpdate()->findOrFail($mesyuarat->id);
            abort_unless($mesyuarat->status_pengesahan === 'MENUNGGU', 409, 'Keputusan mesyuarat ini tidak menunggu pengesahan.');

            $pusingan = $mesyuarat->pengesahanTerkini;
            $surau    = $mesyuarat->sesi->surau;

            foreach ($mesyuarat->itemPengesahan() as $i) {
                if ($pusingan->status($i) !== 'MENUNGGU') {
                    continue;
                }
                $pusingan->{"{$i}_status"}  = $keputusan[$i]['status'];
                $pusingan->{"{$i}_catatan"} = trim((string) ($keputusan[$i]['catatan'] ?? '')) ?: null;
            }

            // Pentadbir baharu dipilih daripada senarai AJK; tidak boleh diluluskan jika AJK ditolak
            if ($pusingan->pentadbir_pilihan === 'BAHARU' && $pusingan->ajk_status === 'DITOLAK' && $pusingan->pentadbir_status === 'DILULUSKAN') {
                throw ValidationException::withMessages([
                    'keputusan.pentadbir.status' => 'Pentadbir baharu dipilih daripada senarai AJK. Sila tolak juga Pentadbir Surau jika Senarai AJK ditolak.',
                ]);
            }

            $pusingan->disemak_oleh = $jawi->id;
            $pusingan->disemak_at   = now();
            $pusingan->save();

            $semuaLulus = collect($mesyuarat->itemPengesahan())->every(fn ($i) => $pusingan->status($i) === 'DILULUSKAN');
            $mesyuarat->update(['status_pengesahan' => $semuaLulus ? 'DISAHKAN' : 'PERLU_PEMBETULAN']);

            $ditolak = collect($mesyuarat->itemPengesahan())
                ->filter(fn ($i) => $pusingan->status($i) === 'DITOLAK')
                ->map(fn ($i) => $mesyuarat->labelItemPengesahan($i))->implode(', ');
            $this->log($surau, $jawi, $mesyuarat, $semuaLulus ? 'Keputusan disahkan oleh JAWI' : "Keputusan dikembalikan oleh JAWI untuk pembetulan ({$ditolak})");

            if ($semuaLulus) {
                // Daftarkan penama akaun bank (Pengerusi, Setiausaha, Bendahari) untuk Bil. 1 & 2
                $this->kemaskiniPenamaAkaunBank($mesyuarat, $surau);
            }

            if ($semuaLulus && $mesyuarat->bilangan === 1) {
                // Cipta rekod serah tugas & akaun lantikan dalam transaksi; e-mel ditangguhkan selepas e-mel pengesahan
                if ($pertukaranPentadbir = $this->laksanaPentadbir($mesyuarat, $surau, $pusingan, $jawi, false)) {
                    $senaraiPertukaran[] = $pertukaranPentadbir;
                }
                $hasilLantikan = $this->laksanaAkaunKewangan($mesyuarat, $surau, $jawi, false);
                $senaraiPertukaran = array_merge($senaraiPertukaran, $hasilLantikan['pertukaran']);
                $senaraiEmelLantikan = $hasilLantikan['emel'];
            }

            return $mesyuarat;
        });

        // No. rujukan & penandatangan surat pentauliahan ditetapkan semasa disahkan
        if ($mesyuarat->bolehCetakPentauliahan()) {
            app(SuratPentauliahanService::class)->pastikanMaklumat($mesyuarat->fresh());
        }

        // 1. Hantar e-mel status pengesahan AGM kepada Pentadbir Surau semasa TERLEBIH DAHULU
        $this->emelKeputusan($mesyuarat);

        // 2. Barulah hantar e-mel permintaan serah tugas (Pentadbir & Pegawai Utama) serta lantikan AJK lain
        foreach ($senaraiPertukaran as $pertukaran) {
            $this->pertukaran->emel($pertukaran, 'PERMINTAAN');
        }

        if (!empty($senaraiEmelLantikan)) {
            $this->hantarEmelLantikan($senaraiEmelLantikan);
        }

        return $mesyuarat;
    }

    /** E-mel status pengesahan kepada Pentadbir Surau semasa */
    public function emelKeputusan(SurauAgmMesyuarat $mesyuarat): bool
    {
        $mesyuarat->load(['sesi.surau.user', 'pengesahanTerkini']);
        $kepada = $mesyuarat->sesi->surau->user?->email;
        if (!filter_var($kepada, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $mail = new PengesahanAgmMail($mesyuarat, $mesyuarat->pengesahanTerkini);
        try {
            Mail::to($kepada)->send($mail);
            $status = 'SENT';
            $error  = null;
        } catch (\Throwable $e) {
            Log::error("Gagal hantar e-mel pengesahan AGM (mesyuarat {$mesyuarat->id}) kepada {$kepada}: " . $e->getMessage());
            $status = 'FAILED';
            $error  = $e->getMessage();
        }

        EmailLog::create([
            'application_id' => null,
            'mail_type'      => 'PENGESAHAN_AGM_' . $mesyuarat->status_pengesahan,
            'to_email'       => json_encode([$kepada]),
            'subject'        => $mail->envelope()->subject,
            'status'         => $status,
            'error_message'  => $error,
            'sent_at'        => $status === 'SENT' ? now() : null,
        ]);

        return $status === 'SENT';
    }

    /**
     * Serah tugas tidak berjaya selepas disahkan (ditolak / dibatalkan / tamat tempoh):
     * buka semula item Pentadbir Surau supaya surau boleh memilih semula dan menghantar semula.
     */
    public function bukaSemulaPentadbir(SurauAgmMesyuarat $mesyuarat, User $oleh, string $sebab): void
    {
        DB::transaction(function () use ($mesyuarat, $oleh, $sebab) {
            $mesyuarat = SurauAgmMesyuarat::with('sesi.surau')->lockForUpdate()->findOrFail($mesyuarat->id);
            abort_unless($mesyuarat->bilangan === 1 && $mesyuarat->status_pengesahan === 'DISAHKAN', 409);

            if ($menunggu = $mesyuarat->sesi->surau->pertukaranMenunggu()) {
                $this->pertukaran->batal($menunggu, $oleh);
            }

            $mesyuarat->pengesahanTerkini->update(['pentadbir_status' => 'DITOLAK', 'pentadbir_catatan' => $sebab]);
            $mesyuarat->update(['status_pengesahan' => 'PERLU_PEMBETULAN']);

            $this->log($mesyuarat->sesi->surau, $oleh, $mesyuarat, 'Pilihan Pentadbir Surau dibuka semula');
        });
    }

    private function laksanaPentadbir(
        SurauAgmMesyuarat $mesyuarat,
        Surau $surau,
        SurauAgmPengesahan $pusingan,
        User $jawi,
        bool $hantarEmel = true
    ): ?SurauPertukaranPentadbir {
        $menunggu = $surau->pertukaranMenunggu();

        if ($pusingan->pentadbir_pilihan === 'KEKAL') {
            if ($menunggu) {
                $this->pertukaran->batal($menunggu, $jawi);
            }

            return null;
        }

        $calon = $pusingan->pentadbir_calon ?? [];
        $ajk = new SurauCommittee([
            'nama'    => $calon['nama'] ?? '',
            'ic_no'   => $calon['ic_no'] ?? null,
            'jawatan' => $calon['jawatan'] ?? null,
            'no_tel'  => $calon['no_tel'] ?? null,
            'email'   => $calon['email'] ?? null,
        ]);

        // minta() membatalkan permintaan menunggu yang lain; e-mel dihantar jika $hantarEmel === true
        $peminta = $pusingan->penghantar ?? $jawi;

        return $this->pertukaran->minta($surau, $ajk, $peminta, $mesyuarat, $hantarEmel);
    }

    /**
     * Selaraskan lantikan 4 jawatan utama kewangan/audit (Pengerusi, Bendahari, Pemeriksa 1 & 2)
     * melalui aliran serah tugas & penerimaan (jika bertukar/pelantikan baharu),
     * serta aktifkan AJK tambahan yang ditanda sebagai pengguna sistem.
     *
     * @return array{pertukaran: array<int, SurauPertukaranPentadbir>, emel: array<int, array<string, mixed>>}
     */
    public function laksanaAkaunKewangan(
        SurauAgmMesyuarat $mesyuarat,
        Surau $surau,
        User $jawi,
        bool $hantarEmel = true
    ): array {
        $ajks = $this->ajkSesi($mesyuarat);
        $pertukaranList = [];
        $senaraiEmel = [];
        $keanggotaanAjkTambahan = [];

        $lantikan = [
            'pengerusi' => [
                'role'          => 'pengerusi',
                'ajk'           => $ajks->first(fn ($a) => $a->jawatan === 'Pengerusi'),
                'jawatan_label' => 'Pengerusi Surau',
                'jawatan_pivot' => ['Pengerusi Surau'],
            ],
            'bendahari' => [
                'role'          => 'bendahari',
                'ajk'           => $ajks->first(fn ($a) => $a->jawatan === 'Bendahari'),
                'jawatan_label' => 'Bendahari Surau',
                'jawatan_pivot' => ['Bendahari Surau'],
            ],
            'pemeriksa_1' => [
                'role'          => 'pemeriksa',
                'ajk'           => $ajks->first(fn ($a) => in_array($a->jawatan, ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira'])),
                'jawatan_label' => 'Pemeriksa Kira-Kira 1',
                'jawatan_pivot' => ['Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira'],
            ],
            'pemeriksa_2' => [
                'role'          => 'pemeriksa',
                'ajk'           => $ajks->first(fn ($a) => $a->jawatan === 'Pemeriksa Kira-Kira 2'),
                'jawatan_label' => 'Pemeriksa Kira-Kira 2',
                'jawatan_pivot' => ['Pemeriksa Kira-Kira 2'],
            ],
        ];

        foreach ($lantikan as $info) {
            $ajk = $info['ajk'];
            if (!$ajk || !filter_var($ajk->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $emailBersih = strtolower(trim((string) $ajk->email));
            $calonSediaAda = User::whereRaw('LOWER(email) = ?', [$emailBersih])->first();

            $rekodAktifSemasa = DB::table('surau_user')
                ->where('surau_id', $surau->id)
                ->whereIn('jawatan', $info['jawatan_pivot'])
                ->where('is_active', true)
                ->first();

            $samaPemegangAktif = $rekodAktifSemasa
                && $calonSediaAda
                && (int) $rekodAktifSemasa->user_id === (int) $calonSediaAda->id;

            if ($samaPemegangAktif) {
                $role = Role::where('slug', $info['role'])->first();
                if ($role && !$calonSediaAda->roles()->where('roles.id', $role->id)->exists()) {
                    $calonSediaAda->roles()->attach($role->id);
                }
                if (!$calonSediaAda->is_active) {
                    $calonSediaAda->update(['is_active' => true]);
                }

                // Pastikan tiada permintaan menunggu yang tergantung jika penyandang dikekalkan
                foreach ($surau->pertukaranPentadbir()->menunggu()->where('surau_user_jawatan', $info['jawatan_label'])->get() as $menunggu) {
                    $this->pertukaran->batal($menunggu, $jawi);
                }
                continue;
            }

            $pegawaiLama = $rekodAktifSemasa ? User::find($rekodAktifSemasa->user_id) : null;
            $pertukaranList[] = $this->pertukaran->minta(
                $surau,
                $ajk,
                $jawi,
                $mesyuarat,
                false,
                $info['role'],
                $info['jawatan_label'],
                $pegawaiLama
            );
        }

        // Pengguna berdaftar tambahan bagi AJK lain yang ditandakan is_system_user
        $ajkLain = $ajks->filter(function ($a) {
            return $a->is_system_user && !in_array($a->jawatan, ['Pengerusi', 'Setiausaha', 'Bendahari', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira']);
        });

        $surauRole = Role::where('slug', 'surau')->first();

        foreach ($ajkLain as $ajk) {
            if (!filter_var($ajk->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            [$user, $token] = $this->cariAtauCiptaUser($ajk, $ajk->jawatan);

            if ($surauRole && !$user->roles()->where('roles.id', $surauRole->id)->exists()) {
                $user->roles()->attach($surauRole->id);
            }

            DB::table('surau_user')->updateOrInsert(
                [
                    'surau_id' => $surau->id,
                    'user_id' => $user->id,
                    'jawatan' => $ajk->jawatan,
                ],
                [
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $keanggotaanAjkTambahan[] = $user->id . '|' . $ajk->jawatan;

            $senaraiEmel[] = [
                'surau'   => $surau,
                'user'    => $user,
                'jawatan' => $ajk->jawatan,
                'token'   => $token ?? $user->activation_token,
            ];
        }

        // Tarik balik akses AJK tambahan sesi terdahulu yang tidak lagi dilantik sebagai pengguna sistem.
        // 5 jawatan utama dikecualikan di sini kerana penarikan balik dibuat apabila serah tugas diterima.
        $rekodLama = DB::table('surau_user')
            ->where('surau_id', $surau->id)
            ->where('is_active', true)
            ->whereNotIn('jawatan', ['Setiausaha', 'Pentadbir Surau', 'Pengerusi Surau', 'Bendahari Surau', 'Pemeriksa Kira-Kira 1', 'Pemeriksa Kira-Kira 2', 'Pemeriksa Kira-Kira'])
            ->get(['id', 'user_id', 'jawatan'])
            ->filter(fn ($r) => !in_array($r->user_id . '|' . $r->jawatan, $keanggotaanAjkTambahan, true));

        if ($rekodLama->isNotEmpty()) {
            DB::table('surau_user')
                ->whereIn('id', $rekodLama->pluck('id')->all())
                ->update(['is_active' => false, 'updated_at' => now()]);

            $rekodIkutPengguna = $rekodLama->groupBy('user_id');
            $senaraiDitarik = [];
            foreach (User::whereIn('id', $rekodIkutPengguna->keys())->get() as $penggunaLama) {
                if ($penggunaLama->selaraskanAksesDanStatusAkaun(['surau'])) {
                    $senaraiDitarik[] = $penggunaLama->name;
                }
            }

            if (!empty($senaraiDitarik)) {
                $this->log($surau, $jawi, $mesyuarat,
                    'Akses AJK sistem sesi terdahulu ditarik balik: ' . implode(', ', $senaraiDitarik));
            }
        }

        if ($hantarEmel) {
            foreach ($pertukaranList as $pertukaran) {
                $this->pertukaran->emel($pertukaran, 'PERMINTAAN');
            }
            if (!empty($senaraiEmel)) {
                $this->hantarEmelLantikan($senaraiEmel);
            }
        }

        return [
            'pertukaran' => $pertukaranList,
            'emel'       => $senaraiEmel,
        ];
    }

    /**
     * Hantar e-mel pelantikan jawatan kewangan / akses sistem selepas e-mel pengesahan AGM dihantar.
     *
     * @param  array<int, array{surau: Surau, user: User, jawatan: string, token: ?string}>  $senaraiEmel
     */
    private function hantarEmelLantikan(array $senaraiEmel): void
    {
        foreach ($senaraiEmel as $item) {
            /** @var Surau $surau */
            $surau = $item['surau'];
            /** @var User $user */
            $user = $item['user'];
            $jawatan = $item['jawatan'];
            $token = $item['token'];

            $mail = new LantikanAkaunKewanganMail($surau, $user, $jawatan, $token);
            try {
                Mail::to($user->email)->send($mail);
                $status = 'SENT';
                $error  = null;
            } catch (\Throwable $e) {
                Log::error("Gagal hantar e-mel pelantikan {$jawatan} ({$user->email}): " . $e->getMessage());
                $status = 'FAILED';
                $error  = $e->getMessage();
            }

            EmailLog::create([
                'application_id' => null,
                'mail_type'      => 'LANTIKAN_AKAUN_KEWANGAN',
                'to_email'       => json_encode([$user->email]),
                'subject'        => $mail->envelope()->subject,
                'status'         => $status,
                'error_message'  => $error,
                'sent_at'        => $status === 'SENT' ? now() : null,
            ]);
        }
    }

    /**
     * Cari pengguna sedia ada berdasarkan e-mel atau No. K/P, atau cipta pengguna baharu.
     * Menghalang ralat Duplicate Entry apabila IC yang sama wujud di bawah e-mel berbeza.
     *
     * @return array{0: User, 1: string|null}  [$user, $activationToken]
     */
    private function cariAtauCiptaUser(SurauCommittee $ajk, string $jawatanLabel): array
    {
        $email = strtolower(trim((string) $ajk->email));
        $ic    = $ajk->ic_no;

        // Cuba cari berdasarkan e-mel dahulu, kemudian IC
        $user = User::where('email', $email)->first()
             ?? ($ic ? User::where('no_kad_pengenalan', $ic)->first() : null);

        if ($user) {
            if (!$user->is_active) {
                $user->update(['is_active' => true]);
            }
            return [$user, null];
        }

        $token = Str::random(40);
        $user  = User::create([
            'name'               => $ajk->nama,
            'email'              => $email,
            'no_kad_pengenalan'  => $ic,
            'no_telefon_bimbit'  => $ajk->no_tel,
            'jawatan'            => $jawatanLabel,
            'password'           => Hash::make(Str::random(16)),
            'is_active'          => true,
            'is_first_login'     => true,
            'activation_token'   => $token,
        ]);

        return [$user, $token];
    }

    private function ajkSesi(SurauAgmMesyuarat $mesyuarat)
    {
        return SurauCommittee::where('agm_sesi_id', $mesyuarat->agm_sesi_id)->orderBy('id')->get();
    }

    /**
     * Kemaskini medan penama_akaun di jadual suraus dengan Pengerusi, Setiausaha & Bendahari
     * daripada senarai AJK sesi mesyuarat yang baru disahkan JAWI.
     * Dipanggil untuk Mesyuarat Bil. 1 (perlantikan baharu) & Bil. 2 (pengesahan semula tempoh).
     */
    private function kemaskiniPenamaAkaunBank(SurauAgmMesyuarat $mesyuarat, Surau $surau): void
    {
        $ajks = $this->ajkSesi($mesyuarat);

        $susunan = ['Pengerusi' => 1, 'Setiausaha' => 2, 'Bendahari' => 3];

        $penama = $ajks
            ->whereIn('jawatan', array_keys($susunan))
            ->sortBy(fn ($a) => $susunan[$a->jawatan])
            ->unique('jawatan')
            ->values()
            ->map(fn ($a) => [
                'jawatan' => $a->jawatan,
                'nama'    => $a->nama,
                'ic_no'   => $a->ic_no,
                'no_tel'  => $a->no_tel,
            ])
            ->toArray();

        if (empty($penama)) {
            return;
        }

        $surau->update(['penama_akaun' => json_encode($penama)]);

        $this->log($surau, $surau->user ?? new User(['name' => 'Sistem']), $mesyuarat,
            'Penama Akaun Bank dikemaskini: ' . implode(', ', array_column($penama, 'nama'))
        );
    }

    public static function salinanCalon(SurauCommittee $ajk): array
    {
        return [
            'nama'    => $ajk->nama,
            'ic_no'   => $ajk->ic_no,
            'jawatan' => $ajk->jawatan,
            'no_tel'  => $ajk->no_tel,
            'email'   => strtolower(trim((string) $ajk->email)),
        ];
    }

    private function log(Surau $surau, User $oleh, SurauAgmMesyuarat $mesyuarat, string $mesej): void
    {
        activity()->useLog('surau')->causedBy($oleh)->performedOn($surau)
            ->log("{$mesej} bagi Mesyuarat Agung Tahunan Bil. {$mesyuarat->bilangan} ({$mesyuarat->tahun}) surau '{$surau->nama_surau}'.");
    }

    /**
     * E-mel pemakluman kepada semua Pentadbir JAWI bahawa keputusan mesyuarat AGM telah dihantar untuk pengesahan.
     */
    public function emelPengesahanJawi(SurauAgmMesyuarat $mesyuarat, SurauAgmPengesahan $pusingan): void
    {
        $mesyuarat->load(['sesi.surau.masjid', 'sesi.surau.user']);

        // Ambil semua pengguna berperanan JAWI yang aktif dan mempunyai e-mel sah
        $jawiUsers = User::whereHas('roles', fn ($q) => $q->where('slug', 'jawi'))
            ->where('is_active', true)
            ->get();

        if ($jawiUsers->isEmpty()) {
            Log::warning("Tiada Pentadbir JAWI aktif untuk terima e-mel pengesahan AGM (mesyuarat {$mesyuarat->id}).");
            return;
        }

        $mail = new AgmDihantarUntukPengesahanMail($mesyuarat, $pusingan);

        foreach ($jawiUsers as $jawiUser) {
            $kepada = $jawiUser->email;
            if (!filter_var($kepada, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                Mail::to($kepada)->send($mail);
                $status = 'SENT';
                $error  = null;
            } catch (\Throwable $e) {
                Log::error("Gagal hantar e-mel pemakluman AGM JAWI (mesyuarat {$mesyuarat->id}) kepada {$kepada}: " . $e->getMessage());
                $status = 'FAILED';
                $error  = $e->getMessage();
            }

            EmailLog::create([
                'application_id' => null,
                'mail_type'      => 'AGM_DIHANTAR_JAWI',
                'to_email'       => json_encode([$kepada]),
                'subject'        => $mail->envelope()->subject,
                'status'         => $status,
                'error_message'  => $error,
                'sent_at'        => $status === 'SENT' ? now() : null,
            ]);
        }
    }
}
