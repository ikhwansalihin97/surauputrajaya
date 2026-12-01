<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Mesyuarat Agung Tahunan dalam sesi: Bil. 1 (tahun mula) atau Bil. 2 (tahun tamat).
 */
class SurauAgmMesyuarat extends Model
{
    use LogsActivity;

    protected $table = 'surau_agm_mesyuarat';

    protected $fillable = [
        'agm_sesi_id', 'bilangan', 'tahun', 'tarikh', 'masa', 'lokasi', 'minit_path', 'laporan_kewangan_path',
        'pentadbir_pilihan', 'pentadbir_calon', 'status_pengesahan', 'dihantar_pengesahan_at',
        'surat_no_rujukan', 'surat_tarikh', 'surat_ditandatangani_oleh', 'created_by',
    ];

    protected $casts = [
        'tarikh'                 => 'date',
        'pentadbir_calon'        => 'array',
        'dihantar_pengesahan_at' => 'datetime',
        'surat_tarikh'           => 'date',
    ];

    /** Status keseluruhan pengesahan JAWI (null = belum dihantar) */
    public const STATUS_PENGESAHAN = [
        'MENUNGGU'         => ['Menunggu Pengesahan JAWI', 'bg-warning text-dark', 'fa-hourglass-half'],
        'PERLU_PEMBETULAN' => ['Perlu Pembetulan', 'bg-danger', 'fa-rotate-left'],
        'DISAHKAN'         => ['Disahkan JAWI', 'bg-success', 'fa-circle-check'],
    ];

    public function sesi()
    {
        return $this->belongsTo(SurauAgmSesi::class, 'agm_sesi_id');
    }

    public function jemputan()
    {
        return $this->hasMany(SurauAgmJemputan::class, 'agm_mesyuarat_id')->orderBy('id');
    }

    public function kehadiran()
    {
        return $this->hasMany(SurauAgmKehadiran::class, 'agm_mesyuarat_id')->orderBy('id');
    }

    public function penandatanganSurat()
    {
        return $this->belongsTo(User::class, 'surat_ditandatangani_oleh');
    }

    /** Surat Pentauliahan AJK boleh dicetak: Mesyuarat Bil. 1 yang telah disahkan JAWI */
    public function bolehCetakPentauliahan(): bool
    {
        return $this->bilangan === 1 && $this->status_pengesahan === 'DISAHKAN';
    }

    public function pengesahan()
    {
        return $this->hasMany(SurauAgmPengesahan::class, 'agm_mesyuarat_id')->orderByDesc('pusingan');
    }

    public function pengesahanTerkini()
    {
        return $this->hasOne(SurauAgmPengesahan::class, 'agm_mesyuarat_id')->latestOfMany('pusingan');
    }

    public function penyataBank()
    {
        return $this->hasMany(SurauAgmPenyataBank::class, 'agm_mesyuarat_id')->latest('id');
    }

    public function pengesahanKewangan()
    {
        return $this->hasMany(SurauKewanganPengesahan::class, 'agm_mesyuarat_id')->orderBy('id');
    }

    /**
     * Tahun kewangan yang dibentangkan dalam mesyuarat ini.
     * Untuk Mesyuarat Bil. 2 (diadakan pada tahun kedua pelantikan cth 2027),
     * laporan kewangan yang dibentangkan adalah bagi tahun kewangan penuh sebelumnya (cth 2026 iaitu tahun mula sesi).
     */
    public function tahunKewangan(): int
    {
        $surauId = $this->sesi?->surau_id;
        if ($this->bilangan === 2) {
            $tahunMulaSesi = (int) ($this->sesi?->tahun_mula ?? ((int) $this->tahun - 1));

            // Jika ada rekod penyata V2 bagi tahun mula sesi, gunakan tahun berkenaan
            if (SurauKewanganV2PenyataTahunan::where('surau_id', $surauId)->where('tahun', $tahunMulaSesi)->exists()) {
                return $tahunMulaSesi;
            }

            // Jika mesyuarat mempunyai rekod pada tahun mesyuarat itu sendiri
            if (SurauKewanganV2PenyataTahunan::where('surau_id', $surauId)->where('tahun', $this->tahun)->exists()) {
                return (int) $this->tahun;
            }

            return $tahunMulaSesi;
        }

        return (int) $this->tahun;
    }

    /** Semak sama ada Pengerusi telah sahkan penyata tahunan (Modul Kewangan V2) */
    public function isPenyataDisahkanPengerusi(): bool
    {
        $v2 = SurauKewanganV2PenyataTahunan::where('surau_id', $this->sesi?->surau_id)
            ->where('tahun', $this->tahunKewangan())
            ->first();

        return $v2 !== null && $v2->status_pengerusi === 'DISAHKAN';
    }

    /** Semak status perakuan dwi-pemeriksa (wajib 2/2, Modul Kewangan V2) */
    public function isLengkapAuditDwiPemeriksa(): bool
    {
        $v2 = SurauKewanganV2PenyataTahunan::where('surau_id', $this->sesi?->surau_id)
            ->where('tahun', $this->tahunKewangan())
            ->first();

        return $v2 !== null
            && in_array($v2->status_pemeriksa_1, ['DIPERAKUKAN', 'DISAHKAN'], true)
            && in_array($v2->status_pemeriksa_2, ['DIPERAKUKAN', 'DISAHKAN'], true);
    }

    public function pertukaranPentadbir()
    {
        return $this->hasMany(SurauPertukaranPentadbir::class, 'agm_mesyuarat_id')->latest('id');
    }

    /** Item yang perlu disahkan JAWI: Bil. 1 = minit, AJK, pentadbir; Bil. 2 = minit, laporan kewangan */
    public function itemPengesahan(): array
    {
        return $this->bilangan === 1 ? ['minit', 'ajk', 'pentadbir'] : ['minit', 'laporan_kewangan'];
    }

    /** Item masih boleh diubah oleh surau: belum dihantar, atau ditolak JAWI dalam pusingan terkini */
    public function bolehUbah(string $item): bool
    {
        return match ($this->status_pengesahan) {
            null               => true,
            'PERLU_PEMBETULAN' => $this->itemBolehUbahSemasaPembetulan($item),
            default            => false,
        };
    }

    /**
     * Semasa PERLU_PEMBETULAN, item yang ditolak boleh diubah.
     * Khusus bagi Pentadbir Surau: Calon dipilih daripada senarai AJK,
     * maka jika Senarai AJK ditolak/perlu dibetulkan, pilihan Pentadbir turut dibenarkan diselaraskan semula.
     */
    public function itemBolehUbahSemasaPembetulan(string $item): bool
    {
        if ($this->pengesahanTerkini?->status($item) === 'DITOLAK') {
            return true;
        }

        if ($item === 'pentadbir' && $this->pengesahanTerkini?->status('ajk') === 'DITOLAK') {
            return true;
        }

        return false;
    }

    /** Item yang ditolak JAWI dalam pusingan terkini (semasa PERLU_PEMBETULAN) */
    public function itemDitolak(): array
    {
        if ($this->status_pengesahan !== 'PERLU_PEMBETULAN' || !$this->pengesahanTerkini) {
            return [];
        }

        return array_values(array_filter($this->itemPengesahan(), fn ($i) => $this->pengesahanTerkini->status($i) === 'DITOLAK'));
    }

    /** Item ditolak yang belum dibetulkan */
    public function itemBelumDibetulkan(): array
    {
        return array_values(array_filter($this->itemDitolak(), fn ($i) => !$this->pengesahanTerkini->telahDibetulkan($i)));
    }

    /** Tandakan item ditolak sebagai telah dibetulkan selepas surau mengemaskininya */
    public function tandaDibetulkan(string $item): void
    {
        $p = $this->pengesahanTerkini;
        if (!in_array($item, $this->itemDitolak(), true) || $p->telahDibetulkan($item)) {
            return;
        }
        $p->update(['dibetulkan' => array_values(array_unique([...($p->dibetulkan ?? []), $item]))]);
    }

    /**
     * Selaraskan Pentadbir Surau secara automatik berdasarkan Setiausaha yang dilantik.
     * Jika nama atau e-mel Setiausaha sama dengan Pentadbir Semasa -> KEKAL (tiada serah tugas).
     * Jika berbeza -> BAHARU (serah tugas kepada Setiausaha baharu).
     */
    public function syncPentadbirDaripadaSetiausaha(): void
    {
        if ($this->bilangan !== 1) {
            return;
        }

        $surau = $this->sesi?->surau;
        if (!$surau) {
            return;
        }

        $setiausaha = SurauCommittee::where('agm_sesi_id', $this->agm_sesi_id)
            ->where('jawatan', 'Setiausaha')
            ->first();

        if (!$setiausaha) {
            return;
        }

        $pentadbirSemasa = $surau->user;
        $emelSetiausaha = strtolower(trim((string) $setiausaha->email));
        $emelSemasa     = strtolower(trim((string) ($pentadbirSemasa?->email ?? '')));
        $namaSetiausaha = strtolower(trim((string) $setiausaha->nama));
        $namaSemasa     = strtolower(trim((string) ($pentadbirSemasa?->name ?? '')));

        // Sama jika e-mel sama ATAU nama sama (jika salah satu e-mel tiada)
        $sama = ($emelSetiausaha !== '' && $emelSetiausaha === $emelSemasa)
             || ($namaSetiausaha !== '' && $namaSetiausaha === $namaSemasa);

        if ($sama) {
            if ($this->pentadbir_pilihan !== 'KEKAL' || $this->pentadbir_calon !== null) {
                $this->update([
                    'pentadbir_pilihan' => 'KEKAL',
                    'pentadbir_calon'   => null,
                ]);
            }
        } else {
            $calonData = [
                'nama'    => $setiausaha->nama,
                'ic_no'   => $setiausaha->ic_no,
                'jawatan' => 'Setiausaha',
                'no_tel'  => $setiausaha->no_tel,
                'email'   => $emelSetiausaha,
            ];
            if ($this->pentadbir_pilihan !== 'BAHARU' || $this->pentadbir_calon !== $calonData) {
                $this->update([
                    'pentadbir_pilihan' => 'BAHARU',
                    'pentadbir_calon'   => $calonData,
                ]);
            }
        }

        $this->tandaDibetulkan('pentadbir');
    }

    /** Butiran mesyuarat dikunci semasa menunggu / selepas disahkan JAWI */
    public function dikunciPengesahan(): bool
    {
        return in_array($this->status_pengesahan, ['MENUNGGU', 'DISAHKAN'], true);
    }

    /** Boleh dihantar (atau dihantar semula) untuk pengesahan JAWI */
    public function bolehHantarPengesahan(): bool
    {
        return in_array($this->status_pengesahan, [null, 'PERLU_PEMBETULAN'], true);
    }

    public function labelStatusPengesahan(): array
    {
        return self::STATUS_PENGESAHAN[$this->status_pengesahan] ?? ['Belum Dihantar', 'bg-secondary', 'fa-paper-plane'];
    }

    /** Cth. "21 Ogos 2026 (Jumaat)" */
    public function tarikhMelayu(?\Carbon\Carbon $tarikh = null): string
    {
        $t = ($tarikh ?? $this->tarikh)->copy()->locale('ms');

        return $t->translatedFormat('j F Y') . ' (' . $t->translatedFormat('l') . ')';
    }

    /** Cth. "9.00 pagi", "2.30 petang", "8.30 malam" */
    public function masaMelayu(): string
    {
        $t = \Carbon\Carbon::parse($this->masa);
        $jam = (int) $t->format('G');
        $waktu = match (true) {
            $jam < 12 => 'pagi',
            $jam < 14 => 'tengah hari',
            $jam < 19 => 'petang',
            default   => 'malam',
        };

        return $t->format('g.i') . ' ' . $waktu;
    }

    /** Tarikh akhir pengesahan kehadiran: 2 hari sebelum mesyuarat (null jika telah berlalu) */
    public function tarikhAkhirPengesahan(): ?\Carbon\Carbon
    {
        $akhir = $this->tarikh->copy()->subDays(2)->setTime(12, 0);

        return $akhir->isFuture() ? $akhir : null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('surau')
            ->logOnly(['bilangan', 'tahun', 'tarikh', 'masa', 'lokasi', 'minit_path', 'laporan_kewangan_path', 'pentadbir_pilihan', 'status_pengesahan'])
            ->logOnlyDirty();
    }
}
