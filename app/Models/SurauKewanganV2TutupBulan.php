<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurauKewanganV2TutupBulan extends Model
{
    protected $table = 'surau_kewangan_v2_tutup_bulan';

    protected $fillable = [
        'surau_id',
        'bulan_tahun',
        'baki_bawa_kehadapan',
        'jumlah_pendapatan',
        'jumlah_perbelanjaan',
        'baki_akhir_buku',
        'nama_bank',
        'no_akaun_bank',
        'baki_penyata_bank',
        'fail_penyata_bank_path',
        'tarikh_penyata',
        'perbezaan_rekod_bank',
        'status',
        'catatan_pengerusi',
        'tarikh_dihantar',
        'tarikh_disahkan',
        'pengerusi_id',
    ];

    protected $casts = [
        'baki_bawa_kehadapan' => 'float',
        'jumlah_pendapatan' => 'float',
        'jumlah_perbelanjaan' => 'float',
        'baki_akhir_buku' => 'float',
        'baki_penyata_bank' => 'float',
        'perbezaan_rekod_bank' => 'float',
        'tarikh_penyata' => 'date',
        'tarikh_dihantar' => 'datetime',
        'tarikh_disahkan' => 'datetime',
    ];

    public function surau(): BelongsTo
    {
        return $this->belongsTo(Surau::class, 'surau_id');
    }

    public function pengerusi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengerusi_id');
    }
}
