<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Sesi Mesyuarat Agung Tahunan (AGM) surau, meliputi dua tahun pelantikan (cth. 2026/2028).
 */
class SurauAgmSesi extends Model
{
    protected $table = 'surau_agm_sesi';

    protected $fillable = ['surau_id', 'tahun_mula', 'tahun_tamat', 'created_by'];

    protected static function booted(): void
    {
        static::creating(function (SurauAgmSesi $sesi) {
            if (!$sesi->tahun_tamat && $sesi->tahun_mula) {
                $sesi->tahun_tamat = $sesi->tahun_mula + 2;
            }
        });
    }

    public function surau()
    {
        return $this->belongsTo(Surau::class);
    }

    public function mesyuarat()
    {
        return $this->hasMany(SurauAgmMesyuarat::class, 'agm_sesi_id')->orderBy('bilangan');
    }

    public function committees()
    {
        return $this->hasMany(SurauCommittee::class, 'agm_sesi_id')->orderBy('id');
    }

    /** Cth. "2026/2028" */
    public function getLabelAttribute(): string
    {
        $tamat = $this->tahun_tamat ?: ($this->tahun_mula + 2);
        return $this->tahun_mula . '/' . $tamat;
    }

    /** Tahun bagi mesyuarat Bil. 1 atau Bil. 2 */
    public function tahunBagi(int $bilangan): int
    {
        return $this->tahun_mula + $bilangan - 1;
    }
}
