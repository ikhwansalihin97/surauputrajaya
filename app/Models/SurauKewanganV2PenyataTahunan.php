<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurauKewanganV2PenyataTahunan extends Model
{
    protected $table = 'surau_kewangan_v2_penyata_tahunan';

    protected $fillable = [
        'surau_id',
        'tahun',
        'baki_awal_1jan',
        'total_pendapatan',
        'total_perbelanjaan',
        'lebihan_kurangan',
        'baki_akhir_31dis',
        'status_pengerusi',
        'catatan_pengerusi',
        'pengerusi_disahkan_at',
        'pengerusi_id',
        'status_pemeriksa_1',
        'catatan_pemeriksa_1',
        'pemeriksa_1_diperaku_at',
        'pemeriksa_1_id',
        'status_pemeriksa_2',
        'catatan_pemeriksa_2',
        'pemeriksa_2_diperaku_at',
        'pemeriksa_2_id',
        'status_keseluruhan',
        'tarikh_dihantar',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'baki_awal_1jan' => 'float',
        'total_pendapatan' => 'float',
        'total_perbelanjaan' => 'float',
        'lebihan_kurangan' => 'float',
        'baki_akhir_31dis' => 'float',
        'pengerusi_disahkan_at' => 'datetime',
        'pemeriksa_1_diperaku_at' => 'datetime',
        'pemeriksa_2_diperaku_at' => 'datetime',
        'tarikh_dihantar' => 'datetime',
    ];

    public function surau(): BelongsTo
    {
        return $this->belongsTo(Surau::class, 'surau_id');
    }

    public function pengerusi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengerusi_id');
    }

    public function pemeriksa1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemeriksa_1_id');
    }

    public function pemeriksa2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemeriksa_2_id');
    }
}
