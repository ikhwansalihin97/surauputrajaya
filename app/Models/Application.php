<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Models\ApplicationConfirmation;

class Application extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'sumber_kewangan'          => 'array',
        'submitted_at'             => 'datetime',
        'surat_pendaftaran_tarikh' => 'date',
    ];

    /**
     * Draf kemaskini hanya dilihat oleh pentadbir surau yang menyediakannya.
     * Semua senarai, dashboard & semakan status lain tidak memaparkan DRAFT.
     * Guna Application::withDrafts() untuk menyertakannya.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('excludeDrafts', function ($query) {
            $query->where($query->getModel()->getTable() . '.status', '!=', 'DRAFT');
        });
    }

    public static function withDrafts()
    {
        return static::withoutGlobalScope('excludeDrafts');
    }

    /**
     * ============================================================
     * KEMASKINI MAKLUMAT SURAU (REVISI)
     * ============================================================
     * Permohonan BARU ialah rekod asal. Setiap kemaskini ialah permohonan
     * KEMASKINI baharu dengan parent_id = id permohonan asal, dan melalui
     * proses pengesahan yang sama. Rekod yang telah diluluskan tidak diubah.
     */
    public function isRevision(): bool
    {
        return $this->jenis === 'KEMASKINI';
    }

    public function isNewApplication(): bool
    {
        return !$this->isRevision();
    }

    /**
     * Surat Pengesahan Pendaftaran hanya tersedia bagi permohonan pendaftaran surau baharu yang telah DILULUSKAN.
     */
    public function bolehCetakSuratPendaftaran(): bool
    {
        return $this->isNewApplication() && $this->status === 'APPROVED';
    }

    public function penandatanganSuratPendaftaran()
    {
        return $this->belongsTo(User::class, 'surat_pendaftaran_ditandatangani_oleh');
    }

    /**
     * Senarai e-mel Pentadbir Masjid aktif bagi kariah masjid permohonan ini.
     */
    public function masjidAdminEmails(): array
    {
        if (empty($this->masjid_id)) {
            return [];
        }

        return User::whereHas('roles', fn ($q) => $q->where('slug', 'masjid'))
            ->whereDoesntHave('roles', fn ($q) => $q->where('slug', 'admin'))
            ->whereHas('masjids', fn ($q) => $q->where('masjids.id', $this->masjid_id))
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Senarai e-mel Pentadbir JAWI aktif.
     */
    public static function jawiAdminEmails(): array
    {
        return User::whereHas('roles', fn ($q) => $q->where('slug', 'jawi'))
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->toArray();
    }

    public function rootId(): int
    {
        return $this->parent_id ?? $this->id;
    }

    public function parent()
    {
        return $this->belongsTo(Application::class, 'parent_id');
    }

    /**
     * Semua permohonan dalam rantaian surau yang sama (asal + kemaskini), termasuk draf.
     */
    public function scopeChainOf($query, int $rootId)
    {
        return $query->where(function ($q) use ($rootId) {
            $q->where('applications.id', $rootId)->orWhere('applications.parent_id', $rootId);
        });
    }

    /**
     * Rekod rasmi semasa surau: permohonan LULUS terkini dalam rantaian.
     * Hanya satu kemaskini boleh dibuka pada satu masa, jadi id terbesar = kelulusan terkini.
     */
    public function currentApproved(): ?Application
    {
        return static::chainOf($this->rootId())
            ->where('status', 'APPROVED')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Kemaskini yang masih dibuka (DRAF / DALAM PROSES) bagi surau ini.
     */
    public function openRevision(): ?Application
    {
        return static::withDrafts()
            ->chainOf($this->rootId())
            ->where('jenis', 'KEMASKINI')
            ->whereIn('status', ['DRAFT', 'PENDING'])
            ->orderByDesc('id')
            ->first();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'reference_no',
                'nama_surau',
                'kategori_surau',
                'kariah_masjid',
                'status',
                'pemohon_nama',
                'pemohon_email',
            ])
            ->logOnlyDirty()
            ->useLogName('permohonan')
            ->setDescriptionForEvent(
                fn(string $eventName) =>
                    "Permohonan surau '{$this->nama_surau}' telah {$eventName}"
            );
    }

    /**
     * Rekod rasmi surau bagi permohonan ini (diwujudkan selepas pendaftaran diluluskan).
     */
    public function surau()
    {
        return $this->belongsTo(Surau::class);
    }

    public function committees()
    {
        return $this->hasMany(ApplicationCommittee::class);
    }

    public function documents()
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function meetingMinutes()
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('application_meeting_minutes')) {
            return $this->hasMany(ApplicationMeetingMinutes::class);
        }

        return $this->hasMany(ApplicationDocument::class)->where('jenis_dokumen', 'MINIT_MESYUARAT');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Masjid tempat surau berada dalam kariah.
     */
    public function masjid()
    {
        return $this->belongsTo(Masjid::class);
    }

    /**
     * Semua rekod pengesahan permohonan.
     */
    public function confirmations()
    {
        return $this->hasMany(
            ApplicationConfirmation::class,
            'application_id'
        );
    }

    /**
     * Rekod penghantaran e-mel.
     */
    public function emailLogs()
    {
        return $this->hasMany(EmailLog::class);
    }

    /**
     * Pengesahan terkini peringkat MASJID.
     */
    public function masjidConfirmation()
    {
        return $this->hasOne(ApplicationConfirmation::class)
            ->ofMany(['id' => 'max'], fn ($q) => $q->where('peringkat', 'MASJID'));
    }

    /**
     * Pengesahan terkini peringkat ZON.
     */
    public function zonConfirmation()
    {
        return $this->hasOne(ApplicationConfirmation::class)
            ->ofMany(['id' => 'max'], fn ($q) => $q->where('peringkat', 'ZON'));
    }

    /**
     * Pengesahan terkini peringkat JAWI.
     */
    public function jawiConfirmation()
    {
        return $this->hasOne(ApplicationConfirmation::class)
            ->ofMany(['id' => 'max'], fn ($q) => $q->where('peringkat', 'JAWI'));
    }

    /**
     * Jana pautan pembetulan bertandatangan yang sah selama 14 hari.
     */
    public static function correctionSignedUrl(int $applicationId): string
    {
        return URL::temporarySignedRoute('permohonan.pembetulan.edit', now()->addDays(14), ['id' => $applicationId]);
    }

    /**
     * Tentukan peringkat yang memulangkan permohonan untuk pembetulan ('MASJID', 'JAWI', 'ZON') atau null.
     */
    public function correctionReturnStage(): ?string
    {
        if (strtoupper((string) $this->status) !== 'REJECTED') {
            return null;
        }

        if (strtoupper((string) $this->zonConfirmation?->status) === 'REJECTED') {
            return 'ZON';
        }

        if (strtoupper((string) $this->jawiConfirmation?->status) === 'REJECTED' && !$this->zonConfirmation) {
            return 'JAWI';
        }

        if (strtoupper((string) $this->masjidConfirmation?->status) === 'REJECTED' && !$this->jawiConfirmation && !$this->zonConfirmation) {
            return 'MASJID';
        }

        return null;
    }

    /**
     * Semak sama ada permohonan dipulangkan untuk pembetulan pemohon (Masjid atau JAWI).
     */
    public function canBeCorrectedByApplicant(): bool
    {
        return $this->correctionReturnStage() !== null;
    }

    /**
     * Catatan sebab pemulangan terkini untuk paparan pemohon.
     */
    public function correctionReturnNotes(): ?string
    {
        return match ($this->correctionReturnStage()) {
            'ZON'    => $this->zonConfirmation?->catatan,
            'JAWI'   => $this->jawiConfirmation?->catatan,
            'MASJID' => $this->masjidConfirmation?->catatan,
            default  => null,
        };
    }

    /**
     * Tukarkan rekod permohonan kepada format input borang permohonan/kemaskini.
     */
    public function toFormInputArray(): array
    {
        $committees = $this->committees()->orderBy('id')->get();

        $sumber = $this->sumber_kewangan;
        if (is_string($sumber)) {
            $sumber = json_decode($sumber, true);
        }
        $sumber = array_values((array) ($sumber ?: ['']));

        $fields = collect($this->getAttributes())->only([
            'nama_surau', 'kategori_surau', 'masjid_id', 'no_tel_surau', 'alamat_surau', 'alamat_surat',
            'kawasan_surau', 'kawasan_lain', 'jarak_surau_berdekatan', 'nama_surau_berdekatan', 'taraf_tapak',
            'no_lot_geran', 'jenis_bangunan', 'tingkat_bangunan', 'tahun_didirikan', 'jumlah_perbelanjaan',
            'nama_bank', 'no_akaun_bank', 'alamat_bank', 'penama_akaun', 'penduduk_lelaki', 'penduduk_perempuan',
            'kelas_pengajian_sebulan', 'ceramah_sebulan', 'kelas_kanak_sebulan',
        ])->all();

        $applicantIndex = $committees->search(fn ($c) => $c->is_applicant);

        return $fields + [
            'belum_ada_akaun_bank' => (blank($this->nama_bank) && blank($this->no_akaun_bank)) ? '1' : null,
            'sumber_kewangan'      => $sumber,
            'ajk_nama'             => $committees->pluck('nama')->all() ?: [''],
            'ajk_ic'               => $committees->pluck('ic_no')->all(),
            'ajk_jawatan'          => $committees->pluck('jawatan')->all(),
            'ajk_alamat'           => $committees->pluck('alamat')->all(),
            'ajk_tel'              => $committees->pluck('no_tel')->all(),
            'ajk_email'            => $committees->pluck('email')->all(),
            'pemohon_index'        => $applicantIndex === false ? 0 : $applicantIndex,
        ];
    }

    public function appointment()
    {
        return $this->hasOne(
            ApplicationAppointment::class,
            'application_id'
        )->latestOfMany();
    }

    public function appointments()
    {
        return $this->hasMany(
            ApplicationAppointment::class,
            'application_id'
        )->latest();
    }

}