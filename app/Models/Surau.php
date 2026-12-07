<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Rekod rasmi surau.
 *
 * Diwujudkan apabila permohonan pendaftaran (BARU) diluluskan, dan selepas itu
 * dikemaskini terus oleh Pentadbir Surau tanpa menyentuh jadual applications.
 * Jadual applications kekal sebagai salinan borang yang dihantar.
 */
class Surau extends Model
{
    use LogsActivity;

    protected $table = 'suraus';

    /** Medan profil surau yang dikongsi dengan borang permohonan */
    public const PROFILE_FIELDS = [
        'nama_surau', 'kategori_surau', 'masjid_id', 'no_tel_surau', 'alamat_surau', 'alamat_surat',
        'kawasan_surau', 'kawasan_lain', 'jarak_surau_berdekatan', 'nama_surau_berdekatan', 'taraf_tapak',
        'no_lot_geran', 'jenis_bangunan', 'tingkat_bangunan', 'tahun_didirikan', 'jumlah_perbelanjaan',
        'nama_bank', 'no_akaun_bank', 'alamat_bank', 'penama_akaun', 'sumber_kewangan',
        'penduduk_lelaki', 'penduduk_perempuan', 'kelas_pengajian_sebulan', 'ceramah_sebulan', 'kelas_kanak_sebulan',
        'status_maklumat', 'maklumat_dikemaskini_at',
    ];

    protected $fillable = [
        ...self::PROFILE_FIELDS,
        'application_id',
        'user_id',
        'no_rujukan_jawi',
        'tarikh_pembukaan_akaun',
        'created_by',
    ];

    protected $casts = [
        'sumber_kewangan' => 'array',
        'tarikh_pembukaan_akaun' => 'date',
        'maklumat_dikemaskini_at' => 'datetime',
    ];

    /**
     * Semak sama ada akaun bank rasmi surau sudah dibuka / aktif pada bulan tertentu (YYYY-MM).
     */
    public function adakahAkaunBankAktifPadaBulan(string $bulanTahun): bool
    {
        if (blank($this->nama_bank) || blank($this->no_akaun_bank)) {
            return false;
        }

        if ($this->tarikh_pembukaan_akaun !== null) {
            return $bulanTahun >= $this->tarikh_pembukaan_akaun->format('Y-m');
        }

        return true;
    }

    /**
     * Semak sama ada wujud transaksi kaedah bank sebelum bulan tarikh pembukaan akaun.
     * Mengembalikan kod bulan (YYYY-MM) jika bercanggah, atau null jika selamat.
     */
    public function semakKonflikTarikhPembukaanAkaun(?string $tarikh): ?string
    {
        if (blank($tarikh)) {
            return null;
        }

        $bulanBuka = \Carbon\Carbon::parse($tarikh)->format('Y-m');
        $adaKonflik = SurauKewanganV2Transaksi::where('surau_id', $this->id)
            ->where('bulan_tahun', '<', $bulanBuka)
            ->where('kaedah_bayaran', '!=', 'TUNAI')
            ->exists();

        return $adaKonflik ? $bulanBuka : null;
    }

    /**
     * Surau yang layak dipaparkan dalam Direktori Surau awam (telah dikemaskini sepenuhnya).
     */
    public function scopeUntukDirektori($query)
    {
        return $query->where('status_maklumat', 'DIKEMASKINI_SEPENUHNYA');
    }

    /**
     * Semak sama ada terdapat sekurang-kurangnya satu surau untuk dipaparkan dalam Direktori.
     */
    public static function adaDataDirektori(): bool
    {
        return static::untukDirektori()->exists();
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function masjid()
    {
        return $this->belongsTo(Masjid::class);
    }

    /**
     * AJK semasa: AJK bagi sesi AGM terkini (atau AJK tanpa sesi jika tiada sesi lagi).
     */
    public function committees()
    {
        return $this->hasMany(SurauCommittee::class)
            ->whereRaw('surau_committees.agm_sesi_id <=> (
                select s.id from surau_agm_sesi s
                where s.surau_id = surau_committees.surau_id
                order by s.tahun_mula desc limit 1
            )')
            ->orderBy('id');
    }

    /**
     * Penama akaun bank semasa berdasarkan AJK sesi AGM terkini.
     * Sumber rasmi ialah rekod AJK, bukan medan penama_akaun lama di suraus.
     */
    public function penamaAkaunSemasa()
    {
        $susunan = [
            'Pengerusi' => 1,
            'Setiausaha' => 2,
            'Bendahari' => 3,
        ];

        return $this->committees
            ->whereIn('jawatan', array_keys($susunan))
            ->sortBy(fn ($committee) => $susunan[$committee->jawatan])
            ->unique('jawatan')
            ->values();
    }

    /** Semua AJK termasuk sesi terdahulu */
    public function semuaCommittees()
    {
        return $this->hasMany(SurauCommittee::class)->orderBy('id');
    }

    public function agmSesi()
    {
        return $this->hasMany(SurauAgmSesi::class)->orderByDesc('tahun_mula');
    }

    public function pertukaranPentadbir()
    {
        return $this->hasMany(SurauPertukaranPentadbir::class)->latest('id');
    }

    /** Permintaan serah tugas yang masih menunggu bagi jawatan tertentu (lalai: Pentadbir Surau) */
    public function pertukaranMenunggu(?string $jawatan = 'Pentadbir Surau'): ?SurauPertukaranPentadbir
    {
        return $this->pertukaranPentadbir()
            ->menunggu()
            ->when($jawatan !== null, fn ($q) => $q->where('surau_user_jawatan', $jawatan))
            ->with('kepada')
            ->first();
    }

    public function sesiSemasa(): ?SurauAgmSesi
    {
        return $this->agmSesi()->first();
    }

    /**
     * Dapatkan Sesi AGM yang mentadbir tahun kewangan tertentu.
     * Logik:
     * 1. Padanan terus jika terdapat Mesyuarat AGM Bil. 2 yang membentangkan tahun kewangan ini ($mesyuarat->tahunKewangan() === $tahun).
     * 2. Padanan berasaskan julat sesi: Jika $tahun >= tahun_mula dan < tahun_tamat (cth: Sesi 2020/2022 mentadbir kewangan 2020 & 2021).
     * 3. Jika tepat tahun tamat bagi sesi terakhir dan belum ada sesi baru dibuka.
     * 4. Fallback kepada sesiSemasa() jika tiada padanan sesi lampau.
     */
    public function sesiBagiTahun(int $tahun): ?SurauAgmSesi
    {
        // 1. Semak padanan mesyuarat AGM Bil. 2 yang membentangkan tahun ini
        $sesiAgm2 = $this->agmSesi()
            ->with('mesyuarat')
            ->get()
            ->first(function ($s) use ($tahun) {
                $m2 = $s->mesyuarat->firstWhere('bilangan', 2);
                return $m2 && $m2->tahunKewangan() === $tahun;
            });

        if ($sesiAgm2) {
            return $sesiAgm2;
        }

        // 2. Semak julat tahun sesi (Sesi cth 2020/2022 merangkumi 2020 dan 2021)
        $sesiList = $this->agmSesi()->get();

        $sesiPadan = $sesiList->first(function ($s) use ($tahun) {
            $tamat = $s->tahun_tamat ?: ($s->tahun_mula + 2);
            return $tahun >= $s->tahun_mula && $tahun < $tamat;
        });

        if ($sesiPadan) {
            return $sesiPadan;
        }

        // 3. Jika tahun adalah tepat tahun_tamat bagi sesi terakhir
        $sesiTamat = $sesiList->first(function ($s) use ($tahun) {
            $tamat = $s->tahun_tamat ?: ($s->tahun_mula + 2);
            return $tahun <= $tamat && $tahun >= $s->tahun_mula;
        });

        if ($sesiTamat) {
            return $sesiTamat;
        }

        // 4. Fallback kepada sesi semasa
        return $this->sesiSemasa();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'surau_user')
            ->withPivot('jawatan', 'is_active')
            ->withTimestamps();
    }

    public function transaksiKewangan()
    {
        return $this->hasMany(SurauKewanganTransaksi::class)->orderByDesc('tarikh')->orderByDesc('id');
    }

    public function penyataBank()
    {
        return $this->hasMany(SurauAgmPenyataBank::class)->orderByDesc('bulan_tahun')->orderByDesc('id');
    }

    public function pengesahanKewangan()
    {
        return $this->hasMany(SurauKewanganPengesahan::class)->orderByDesc('id');
    }

    /**
     * Maklumat Pentadbir Surau dalam bentuk baris AJK (belum disimpan).
     * Jawatan diambil daripada akaun pengguna; jika bukan jawatan AJK yang sah, dianggap 'AJK'.
     */
    public function pentadbirSebagaiAjk(?string $jawatan = null): ?array
    {
        $user = $this->user;
        if (!$user) {
            return null;
        }

        $jawatan = $jawatan ?: $user->jawatan;

        return [
            'nama'    => $user->name,
            'ic_no'   => preg_replace('/\D+/', '', (string) $user->no_kad_pengenalan),
            'jawatan' => in_array($jawatan, SurauCommittee::JAWATAN, true) ? $jawatan : 'AJK',
            'alamat'  => null,
            'no_tel'  => preg_replace('/\D+/', '', (string) ($user->no_telefon_bimbit ?: $user->no_telefon_pejabat)),
            'email'   => $user->email,
        ];
    }

    /**
     * Senarai AJK untuk dipaparkan dalam borang. Jika Pentadbir Surau belum tersenarai
     * (cth. surau sedia ada yang didaftarkan oleh JAWI), maklumatnya dimasukkan secara automatik.
     */
    public function committeesForForm(): \Illuminate\Support\Collection
    {
        $rows = $this->committees->map->only(['nama', 'ic_no', 'jawatan', 'alamat', 'no_tel', 'email', 'is_system_user']);

        // Sesi baharu yang belum diisi: mulakan dengan AJK sesi terdahulu
        if ($rows->isEmpty()) {
            $semasa = $this->sesiSemasa();
            $terdahulu = $this->semuaCommittees()
                ->when($semasa, fn ($q) => $q->where(fn ($w) => $w->whereNull('agm_sesi_id')->orWhere('agm_sesi_id', '!=', $semasa->id)))
                ->get()
                ->groupBy(fn ($c) => (int) $c->agm_sesi_id)
                ->sortKeysDesc()
                ->first();
            if ($terdahulu) {
                $rows = $terdahulu->map->only(['nama', 'ic_no', 'jawatan', 'alamat', 'no_tel', 'email', 'is_system_user']);
            }
        }

        $pentadbir = $this->pentadbirSebagaiAjk();
        if ($pentadbir) {
            $ic = $pentadbir['ic_no'];
            $sudahAda = $rows->contains(fn ($c) => $ic !== '' && preg_replace('/\D+/', '', (string) $c['ic_no']) === $ic);
            if (!$sudahAda) {
                $rows->push($pentadbir);
            }
        }

        return $rows->values();
    }

    /**
     * Surau sedia ada: didaftarkan terus oleh Pentadbir JAWI, tanpa permohonan.
     */
    public function isSediaAda(): bool
    {
        return $this->application_id === null;
    }

    /**
     * Gantikan senarai AJK surau dengan AJK daripada permohonan yang diluluskan.
     */
    public function syncCommitteesFrom(Application $application): void
    {
        $this->committees()->delete();

        foreach ($application->committees()->orderBy('id')->get() as $c) {
            $this->committees()->create($c->only(['nama', 'ic_no', 'jawatan', 'alamat', 'no_tel', 'email']));
        }
    }

    /**
     * Medan profil daripada permohonan, dengan sumber_kewangan dinormalkan
     * (rekod lama mungkin menyimpannya sebagai JSON berganda).
     */
    public static function profileFrom(Application $application, ?array $only = null): array
    {
        $data = collect($application->only($only ?? self::PROFILE_FIELDS));

        if ($data->has('sumber_kewangan')) {
            $sumber = $data['sumber_kewangan'];
            while (is_string($sumber) && ($decoded = json_decode($sumber, true)) !== null) {
                $sumber = $decoded;
            }
            $data['sumber_kewangan'] = array_values(array_filter((array) $sumber));
        }

        foreach (['kelas_pengajian_sebulan', 'ceramah_sebulan', 'kelas_kanak_sebulan'] as $numField) {
            if ($data->has($numField) && $data[$numField] === null) {
                $data[$numField] = 0;
            }
        }

        // Medan khusus jadual suraus yang tiada pada applications tidak patut dihantar sebagai null
        foreach (['status_maklumat', 'maklumat_dikemaskini_at'] as $surauOnlyField) {
            if ($data->has($surauOnlyField) && $data[$surauOnlyField] === null) {
                $data->forget($surauOnlyField);
            }
        }

        return $data->all();
    }

    /**
     * Kemaskini rekod surau selepas permohonan diluluskan.
     *
     * - BARU      : wujudkan rekod surau daripada borang.
     * - KEMASKINI : hanya medan yang diubah dalam borang kemaskini (berbanding rekod
     *               lulus sebelumnya) disalin, supaya kemaskini terus oleh Pentadbir
     *               Surau tidak ditindih dengan nilai lama.
     */
    /**
     * Jana cadangan automatik No. Pendaftaran / Rujukan JAWI yang belum digunakan.
     * Format: JAWI/SRU/{TAHUN}/{4-DIGIT}, cth. JAWI/SRU/2026/0001
     */
    public static function cadanganNoRujukanJawi(?int $tahun = null): string
    {
        $tahun = $tahun ?? (int) date('Y');
        $prefix = "JAWI/SRU/{$tahun}/";

        $sediaAda = static::where('no_rujukan_jawi', 'like', $prefix . '%')
            ->pluck('no_rujukan_jawi');

        $maks = 0;
        foreach ($sediaAda as $kod) {
            if (preg_match('/(\d+)$/', (string) $kod, $m)) {
                $maks = max($maks, (int) $m[1]);
            }
        }

        $bil = $maks + 1;
        do {
            $cadangan = sprintf('%s%04d', $prefix, $bil);
            $bil++;
        } while (static::where('no_rujukan_jawi', $cadangan)->exists());

        return $cadangan;
    }

    /**
     * Wujudkan atau kemaskini rekod rasmi surau daripada permohonan yang baru diluluskan.
     *
     * @param  Application      $application      Permohonan yang diluluskan (BARU atau KEMASKINI)
     * @param  Application|null $previousApproved Bagi KEMASKINI: hanya medan yang benar-benar diubah
     *                                            berbanding permohonan lulus sebelumnya disalin, supaya
     *                                            kemaskini terus oleh Pentadbir Surau tidak ditindih.
     * @param  string|null      $noRujukanJawi    No. pendaftaran/rujukan rasmi JAWI bagi surau baharu.
     */
    public static function syncFromApprovedApplication(Application $application, ?Application $previousApproved = null, ?string $noRujukanJawi = null): self
    {
        $root = $application->isRevision() ? ($application->parent ?? $application) : $application;

        $surau = $application->surau
            ?? $root->surau
            ?? static::where('application_id', $root->id)->first();

        $noRujukanBersih = trim((string) $noRujukanJawi);

        if (!$surau) {
            $surau = static::create(static::profileFrom($application) + [
                'application_id'  => $root->id,
                'user_id'         => $application->user_id,
                'no_rujukan_jawi' => $noRujukanBersih !== '' ? $noRujukanBersih : static::cadanganNoRujukanJawi(),
                'created_by'      => auth()->id(),
            ]);
            $surau->syncCommitteesFrom($application);
        } else {
            $changed = static::profileFrom($application);

            if ($previousApproved) {
                $before  = static::profileFrom($previousApproved);
                $changed = array_filter(
                    $changed,
                    fn ($value, $field) => $value != ($before[$field] ?? null),
                    ARRAY_FILTER_USE_BOTH
                );
            }

            $surau->fill($changed);
            $surau->user_id = $application->user_id ?? $surau->user_id;
            if ($noRujukanBersih !== '' && empty($surau->no_rujukan_jawi)) {
                $surau->no_rujukan_jawi = $noRujukanBersih;
            }
            $surau->save();

            // Kemaskini yang diluluskan membawa senarai AJK yang disemak
            if ($application->isRevision()) {
                $surau->syncCommitteesFrom($application);
            }
        }

        Application::withDrafts()
            ->chainOf($root->id)
            ->whereNull('surau_id')
            ->update(['surau_id' => $surau->id]);

        return $surau;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([...self::PROFILE_FIELDS, 'user_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('surau')
            ->setDescriptionForEvent(
                fn (string $eventName) => "Maklumat surau '{$this->nama_surau}' telah {$eventName}"
            );
    }
}
