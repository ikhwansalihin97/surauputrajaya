<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SurauAgmPenyataBank extends Model
{
    use LogsActivity;

    protected $table = 'surau_agm_penyata_bank';

    protected $fillable = [
        'surau_id',
        'agm_mesyuarat_id',
        'nama_bank',
        'no_akaun',
        'bulan_tahun',
        'baki_penyata',
        'tarikh_penyata',
        'fail_penyata_path',
        'dimuatnaik_oleh',
    ];

    protected $casts = [
        'baki_penyata' => 'decimal:2',
        'tarikh_penyata' => 'date',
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
        return $this->belongsTo(Surau::class, 'surau_id');
    }

    public function mesyuarat()
    {
        return $this->belongsTo(SurauAgmMesyuarat::class, 'agm_mesyuarat_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'dimuatnaik_oleh');
    }
}
