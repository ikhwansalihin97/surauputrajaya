<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    use Notifiable, LogsActivity;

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
    ];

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