<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SurauKewanganTransaksi extends Model
{
    use LogsActivity;

    protected $table = 'surau_kewangan_transaksi';

    protected $fillable = [
        'surau_id',
        'agm_sesi_id',
        'tarikh',
        'jenis',
        'kategori',
        'keterangan',
        'jumlah',
        'no_resit_baucar',
        'fail_resit_path',
        'status_pengesahan_pengerusi',
        'catatan_kuiri',
        'created_by',
    ];

    protected $casts = [
        'tarikh' => 'date',
        'jumlah' => 'decimal:2',
    ];

    public const JENIS = [
        'PENDAPATAN' => 'Pendapatan (Duit Masuk)',
        'PERBELANJAAN' => 'Perbelanjaan (Duit Keluar)',
    ];

    public const KATEGORI_PENDAPATAN = [
        'Tabung Jumaat',
        'Tabung Harian',
        'Sumbangan Korporat / NGO',
        'Sumbangan Individu',
        'Sewa Premis / Dewan',
        'Faedah / Hibah Bank',
        'Lain-lain Pendapatan',
    ];

    public const KATEGORI_PERBELANJAAN = [
        'Utiliti (Elektrik / Air / Internet)',
        'Elaun / Saguhati Penceramah & Imam',
        'Program / Aktiviti Ihya Ramadhan / Majlis',
        'Penyelenggaraan Bangunan & Fasiliti',
        'Peralatan & Kelengkapan Surau',
        'Kebersihan & Pelupusan Sampah',
        'Caj Bank & Pentadbiran',
        'Lain-lain Perbelanjaan',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('kewangan_surau');
    }

    public function surau()
    {
        return $this->belongsTo(Surau::class);
    }

    public function sesi()
    {
        return $this->belongsTo(SurauAgmSesi::class, 'agm_sesi_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
