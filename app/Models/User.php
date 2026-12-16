<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    use Notifiable, LogsActivity;

    public const ACTIVATION_TOKEN_TTL_DAYS = 7;

    protected $fillable = [
        'tandatangan_path',
        'blok_tandatangan',
        'name',
        'no_kad_pengenalan',
        'jawatan',
        'gred',
        'skim_perkhidmatan',
        'status_perkhidmatan',
        'no_telefon_pejabat',
        'sambungan',
        'no_telefon_bimbit',
        'agency_id',
        'department_id',
        'email',
        'password',
        'google2fa_secret',
        'google2fa_enabled',
        'is_active',
        'last_login_at',
        'is_first_login',
        'activation_token',
        'activation_token_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
    ];

    protected $casts = [
        'password' => 'hashed',
        'is_active' => 'boolean',
        'google2fa_enabled' => 'boolean',
        'last_login_at' => 'datetime',
        'activation_token_expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->isDirty('activation_token')) {
                if (filled($user->activation_token)) {
                    if (!$user->isDirty('activation_token_expires_at') || $user->activation_token_expires_at === null) {
                        $user->activation_token_expires_at = now()->addDays(self::ACTIVATION_TOKEN_TTL_DAYS);
                    }
                } else {
                    $user->activation_token_expires_at = null;
                }
            }
        });
    }

    /**
     * Jana semula token pengaktifan baharu dengan tempoh sah 7 hari.
     */
    public function issueActivationToken(): string
    {
        $token = Str::random(64);
        $this->activation_token = $token;
        $this->activation_token_expires_at = now()->addDays(self::ACTIVATION_TOKEN_TTL_DAYS);
        $this->save();

        return $token;
    }

    /**
     * Semak sama ada pautan pengaktifan akaun telah tamat tempoh.
     */
    public function isActivationTokenExpired(): bool
    {
        return $this->activation_token_expires_at !== null
            && $this->activation_token_expires_at->isPast();
    }

    /**
     * Semak sama ada pengaktifan akaun perlu disahkan menggunakan No. Kad Pengenalan (12 digit).
     */
    public function requiresIcForActivation(): bool
    {
        $digits = preg_replace('/\D/', '', (string) $this->no_kad_pengenalan);

        return strlen($digits) === 12;
    }

    /**
     * Semak pertindihan pasangan No. Kad Pengenalan dan E-mel terhadap rekod pengguna sedia ada.
     * - Dibenarkan jika No. K/P & E-mel belum wujud, atau kedua-duanya milik akaun yang sama.
     * - Disekat jika No. K/P sudah didaftarkan dengan e-mel lain, atau e-mel sudah didaftarkan dengan No. K/P lain.
     */
    public static function semakKonflikIcEmel(?string $ic, ?string $email, ?int $abaikanUserId = null): ?string
    {
        $icDigits = preg_replace('/\D+/', '', (string) $ic);
        $emailNorm = strtolower(trim((string) $email));

        if (strlen($icDigits) === 12) {
            $userByIc = self::query()
                ->when($abaikanUserId, fn ($q) => $q->where('id', '!=', $abaikanUserId))
                ->whereRaw("REPLACE(COALESCE(no_kad_pengenalan, ''), '-', '') = ?", [$icDigits])
                ->first();

            if ($userByIc && $emailNorm !== '' && strtolower(trim((string) $userByIc->email)) !== $emailNorm) {
                return "No. Kad Pengenalan ({$icDigits}) telah didaftarkan di bawah alamat e-mel lain dalam sistem. Sila semak semula No. K/P atau gunakan alamat e-mel berdaftar yang sama jika ini adalah individu yang sama.";
            }
        }

        if ($emailNorm !== '') {
            $userByEmail = self::query()
                ->when($abaikanUserId, fn ($q) => $q->where('id', '!=', $abaikanUserId))
                ->whereRaw('LOWER(email) = ?', [$emailNorm])
                ->first();

            if ($userByEmail && strlen($icDigits) === 12) {
                $existingIc = preg_replace('/\D+/', '', (string) $userByEmail->no_kad_pengenalan);
                if (strlen($existingIc) === 12 && $existingIc !== $icDigits) {
                    return "Alamat e-mel ({$emailNorm}) telah didaftarkan dengan No. Kad Pengenalan lain dalam sistem. Sila semak semula e-mel atau No. K/P yang dimasukkan.";
                }
            }
        }

        return null;
    }

    /**
     * ============================================================
     * SPATIE ACTIVITY LOG
     * ============================================================
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name',
                'no_kad_pengenalan',
                'jawatan',
                'gred',
                'skim_perkhidmatan',
                'status_perkhidmatan',
                'no_telefon_pejabat',
                'sambungan',
                'no_telefon_bimbit',
                'agency_id',
                'department_id',
                'email',
                'is_active',
                'google2fa_enabled',
            ])
            ->logOnlyDirty()
            ->useLogName('pengurusan_pengguna')
            ->setDescriptionForEvent(
                fn (string $eventName) =>
                    "Akaun pengguna '{$this->name}' ({$this->email}) telah {$eventName}"
            );
    }

    /**
     * ============================================================
     * AGENSI
     * ============================================================
     */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(
            Agency::class,
            'agency_id'
        );
    }

    /**
     * ============================================================
     * JABATAN
     * ============================================================
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(
            Department::class,
            'department_id'
        );
    }

    /**
     * ============================================================
     * ROLE
     * ============================================================
     */
    /**
     * Surau yang ditadbir oleh pengguna ini (seorang pengguna boleh mentadbir beberapa surau).
     */
    public function suraus()
    {
        return $this->hasMany(Surau::class)->orderBy('nama_surau');
    }

    public function surauAnggota(): BelongsToMany
    {
        return $this->belongsToMany(Surau::class, 'surau_user')
            ->withPivot('jawatan', 'is_active')
            ->wherePivot('is_active', true)
            ->withTimestamps();
    }

    /**
     * Surau yang sedang dipilih (sesi 'active_surau_id'), atau surau pertama jika tiada pilihan.
     */
    public function activeSurau(): ?Surau
    {
        $suraus = $this->suraus()->with('masjid')->get();

        if ($suraus->isEmpty()) {
            $suraus = $this->surauAnggota()->with('masjid')->get();
        }

        return $suraus->firstWhere('id', (int) session('active_surau_id'))
            ?? $suraus->first();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_user'
        )
        ->using(RoleUser::class)
        ->withTimestamps();
    }

    /**
     * ============================================================
     * MASJID / KARIAH
     * ============================================================
     */
    public function masjids(): BelongsToMany
    {
        return $this->belongsToMany(
            Masjid::class,
            'masjid_user'
        )
        ->using(MasjidUser::class)
        ->withTimestamps();
    }

    /**
     * ============================================================
     * SEMAK ROLE
     * ============================================================
     */
    public function hasRole($roleSlug): bool
    {
        return $this->roles()
            ->where('slug', $roleSlug)
            ->exists();
    }

    public function hasAnyRole(array $roleSlugs): bool
    {
        return $this->roles()
            ->whereIn('slug', $roleSlugs)
            ->exists();
    }

    /**
     * Selaraskan peranan surau ('surau', 'pengerusi', 'bendahari', 'pemeriksa') dan status aktif akaun.
     * Hanya peranan dalam $perananDisemak yang tidak lagi mempunyai keanggotaan aktif pada mana-mana surau akan ditarik balik.
     * Jika tiada lagi sebarang peranan aktif dalam sistem, akaun akan dinyahaktifkan dan sesinya dipadam.
     */
    public function selaraskanAksesDanStatusAkaun(array $perananDisemak = ['surau', 'pengerusi', 'bendahari', 'pemeriksa']): bool
    {
        $adaPermohonanAktif = Application::withDrafts()
            ->where('user_id', $this->id)
            ->whereNotIn('status', ['APPROVED', 'REJECTED'])
            ->exists();

        $adaSerahTugasMenunggu = SurauPertukaranPentadbir::where('kepada_user_id', $this->id)
            ->aktif()
            ->exists();

        $jawatanKewangan = [
            'Pengerusi Surau',
            'Bendahari Surau',
            'Pemeriksa Kira-Kira 1',
            'Pemeriksa Kira-Kira 2',
            'Pemeriksa Kira-Kira',
        ];

        $kelayakanPeranan = [
            'pengerusi' => $this->surauAnggota()->wherePivot('jawatan', 'Pengerusi Surau')->exists(),
            'bendahari' => $this->surauAnggota()->wherePivot('jawatan', 'Bendahari Surau')->exists(),
            'pemeriksa' => $this->surauAnggota()->wherePivotIn('jawatan', [
                'Pemeriksa Kira-Kira 1',
                'Pemeriksa Kira-Kira 2',
                'Pemeriksa Kira-Kira',
            ])->exists(),
            'surau' => $this->suraus()->exists()
                || $adaPermohonanAktif
                || $this->surauAnggota()->wherePivotNotIn('jawatan', $jawatanKewangan)->exists(),
        ];

        $perananDitarik = false;
        foreach ($perananDisemak as $slug) {
            if (!array_key_exists($slug, $kelayakanPeranan)) {
                continue;
            }
            if (!$kelayakanPeranan[$slug]) {
                $roleId = Role::where('slug', $slug)->value('id');
                if ($roleId && $this->roles()->where('roles.id', $roleId)->exists()) {
                    $this->roles()->detach($roleId);
                    $perananDitarik = true;
                }
            }
        }

        if (!$adaPermohonanAktif && !$adaSerahTugasMenunggu && $this->roles()->doesntExist() && $this->suraus()->doesntExist()) {
            if ($this->is_active) {
                $this->update(['is_active' => false]);
            }
            if (config('session.driver') === 'database' && \Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $this->id)->delete();
            }
            return true;
        }

        return $perananDitarik;
    }
}