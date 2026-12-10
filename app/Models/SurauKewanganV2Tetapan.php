<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurauKewanganV2Tetapan extends Model
{
    protected $table = 'surau_kewangan_v2_tetapan';

    protected $fillable = [
        'surau_id',
        'tahun',
        'bulan_mula',
        'baki_awal_tunai',
        'baki_awal_bank',
        'nama_bank',
        'no_akaun_bank',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan_mula' => 'integer',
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

    /**
     * Bulan mula operasi kewangan yang sah bagi tahun ini (1..12).
     */
    public function bulanMulaEfektif(): int
    {
        return max(1, min(12, (int) ($this->bulan_mula ?? 1)));
    }

    public function kodBulanMula(): string
    {
        return sprintf('%04d-%02d', (int) $this->tahun, $this->bulanMulaEfektif());
    }

    public function labelTarikhPembukaan(): string
    {
        return Carbon::create((int) $this->tahun, $this->bulanMulaEfektif(), 1)
            ->locale('ms')
            ->translatedFormat('j M Y');
    }

    /**
     * Dapatkan atau cipta tetapan tahunan dengan nilai lalai bulan_mula pintar:
     * bagi tahun pendaftaran surau yang belum mempunyai transaksi terdahulu,
     * bulan mula lalai ialah bulan kelulusan pendaftaran surau tersebut.
     */
    public static function untukSurauDanTahun(Surau $surau, int $tahun): self
    {
        $sediaAda = static::where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        if ($sediaAda) {
            return $sediaAda;
        }

        $bulanMulaDefault = 1;
        if ($surau->created_at && (int) $surau->created_at->year === $tahun) {
            $bulanKelulusan = (int) $surau->created_at->month;
            $tarikhTerawal = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
                ->whereYear('tarikh', $tahun)
                ->min('tarikh');
            $bulanTxTerawal = $tarikhTerawal ? Carbon::parse($tarikhTerawal)->month : null;

            $bulanMulaDefault = $bulanTxTerawal
                ? min($bulanKelulusan, (int) $bulanTxTerawal)
                : $bulanKelulusan;
        }

        return static::firstOrCreate(
            ['surau_id' => $surau->id, 'tahun' => $tahun],
            [
                'bulan_mula' => $bulanMulaDefault,
                'baki_awal_tunai' => 0.00,
                'baki_awal_bank' => 0.00,
                'nama_bank' => $surau->nama_bank,
                'no_akaun_bank' => $surau->no_akaun_bank,
            ]
        );
    }
}
