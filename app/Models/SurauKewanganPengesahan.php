<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SurauKewanganPengesahan extends Model
{
    use LogsActivity;

    protected $table = 'surau_kewangan_pengesahan';

    protected $fillable = [
        'surau_id',
        'agm_mesyuarat_id',
        'jenis_laporan',
        'bulan_tahun',
        'peranan_pengesah',
        'user_id',
        'status',
        'catatan',
        'tarikh_tindakan',
    ];

    protected $casts = [
        'tarikh_tindakan' => 'datetime',
    ];

    public const PERANAN = [
        'PENGERUSI' => 'Pengerusi Surau',
        'PEMERIKSA_1' => 'Pemeriksa Kira-Kira 1',
        'PEMERIKSA_2' => 'Pemeriksa Kira-Kira 2',
    ];

    public const STATUS = [
        'MENUNGGU' => ['Menunggu Tindakan', 'bg-warning text-dark', 'fa-clock'],
        'DISAHKAN' => ['Disahkan Pengerusi', 'bg-primary text-white', 'fa-check'],
        'DIPERAKUKAN' => ['Diperakukan Pemeriksa', 'bg-success text-white', 'fa-badge-check'],
        'KUIRI' => ['Ada Kuiri / Pembetulan', 'bg-danger text-white', 'fa-circle-exclamation'],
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

    public function mesyuarat()
    {
        return $this->belongsTo(SurauAgmMesyuarat::class, 'agm_mesyuarat_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
