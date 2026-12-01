<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurauKewanganV2Tetapan extends Model
{
    protected $table = 'surau_kewangan_v2_tetapan';

    protected $fillable = [
        'surau_id',
        'tahun',
        'baki_awal_tunai',
        'baki_awal_bank',
        'nama_bank',
        'no_akaun_bank',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'baki_awal_tunai' => 'float',
        'baki_awal_bank' => 'float',
    ];

    public function surau(): BelongsTo
    {
        return $this->belongsTo(Surau::class, 'surau_id');
    }

    public function getJumlahBakiAwalAttribute(): float
    {
        return (float) ($this->baki_awal_tunai + $this->baki_awal_bank);
    }
}
