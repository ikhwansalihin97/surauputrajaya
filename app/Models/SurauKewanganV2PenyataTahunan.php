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

    /**
     * Semak sama ada penyata tahunan telah melepasi kesemua proses (Pengerusi + Pemeriksa 1 + Pemeriksa 2).
     */
    public function sudahLengkapDiaudit(): bool
    {
        return $this->status_pengerusi === 'DISAHKAN'
            && in_array($this->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true)
            && in_array($this->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);
    }

    /**
     * Senarai pihak yang masih belum melengkapkan pengesahan / perakuan audit.
     */
    public function senaraiBelumSelesaiAudit(): array
    {
        $belum = [];

        if ($this->status_pengerusi !== 'DISAHKAN') {
            $belum[] = 'Pengerusi Surau';
        }
        if (!in_array($this->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true)) {
            $belum[] = 'Pemeriksa Kira-Kira 1';
        }
        if (!in_array($this->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true)) {
            $belum[] = 'Pemeriksa Kira-Kira 2';
        }

        return $belum;
    }
}
