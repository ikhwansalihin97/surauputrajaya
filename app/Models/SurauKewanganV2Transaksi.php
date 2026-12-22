<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurauKewanganV2Transaksi extends Model
{
    protected $table = 'surau_kewangan_v2_transaksi';

    protected $fillable = [
        'surau_id',
        'tarikh',
        'bulan_tahun',
        'jenis',
        'kategori',
        'kaedah_bayaran',
        'keterangan',
        'jumlah',
        'no_resit_baucar',
        'fail_resit_path',
        'created_by',
    ];

    protected $casts = [
        'tarikh' => 'date',
        'jumlah' => 'float',
    ];

    public const KATEGORI_PENDAPATAN = [
        'Kutipan Tabung Jumaat',
        'Kutipan Tabung Harian',
        'Sumbangan / Infaq Awam',
        'Sumbangan Korporat / Syarikat',
        'Sumbangan Khas (Ihya Ramadan/Qurban)',
        'Sewaan Premis / Dewan',
        'Geran / Bantuan JAWI',
        'Hibah / Faedah Akaun Bank',
        'Lain-Lain Pendapatan',
    ];

    public const KATEGORI_PERBELANJAAN = [
        'Elaun Imam & Bilal',
        'Saguhati Penceramah / Kuliah',
        'Bil Utiliti (Elektrik TNB)',
        'Bil Utiliti (Air Syabas/Air Selangor)',
        'Bil Internet / Telefon',
        'Penyelenggaraan & Pembaikan Bangunan',
        'Pembersihan & Kawalan Makhluk Perosak',
        'Program Pengimarahan & Jamuan',
        'Bantuan Kebajikan Kariah',
        'Alat Tulis & Pentadbiran',
        'Caj Perkhidmatan Bank',
        'Lain-Lain Perbelanjaan',
    ];

    public const KATEGORI_PINDAHAN = [
        'Deposit Tunai ke Akaun Bank',
        'Pengeluaran Tunai dari Akaun Bank',
    ];

    public const KAEDAH_BIASA = [
        'TUNAI' => 'Tunai (Akaun Tunai di Tangan)',
        'BANK_TRANSFER' => 'Pindahan Bank (Akaun Bank)',
        'QR_DUITNOW' => 'QR DuitNow (Akaun Bank)',
        'CEK' => 'Cek (Akaun Bank)',
    ];

    public const KAEDAH_PINDAHAN = [
        'TUNAI_KE_BANK' => 'Tunai → Akaun Bank (Bank-In)',
        'BANK_KE_TUNAI' => 'Akaun Bank → Tunai (Pengeluaran)',
    ];

    public function surau(): BelongsTo
    {
        return $this->belongsTo(Surau::class, 'surau_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
