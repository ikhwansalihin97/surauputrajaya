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
        'agm_sesi_id', 'bilangan', 'adalah_bawa_ke_hadapan', 'agm_bil2_selesai_sebelum_sistem',
        'tahun', 'tarikh', 'masa', 'lokasi', 'kehadiran_token', 'kehadiran_qr_aktif',
        'minit_path', 'surat_pentauliahan_lama_path', 'laporan_kewangan_path',
        'pentadbir_pilihan', 'pentadbir_calon', 'status_pengesahan', 'dihantar_pengesahan_at',
        'surat_no_rujukan', 'surat_tarikh', 'surat_ditandatangani_oleh', 'created_by',
    ];

    protected $casts = [
        'adalah_bawa_ke_hadapan'          => 'boolean',
        'agm_bil2_selesai_sebelum_sistem' => 'boolean',
        'kehadiran_qr_aktif'              => 'boolean',
        'tarikh'                          => 'date',
        'pentadbir_calon'                 => 'array',
        'dihantar_pengesahan_at'          => 'datetime',
        'surat_tarikh'                    => 'date',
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

    /** Rekod pendaftaran AJK penggal semasa bagi Surau Sedia Ada (bawa ke hadapan, bukan mesyuarat AGM) */
    public function isBawaKeHadapan(): bool
    {
        return (bool) $this->adalah_bawa_ke_hadapan;
    }

    public function adaSuratPentauliahanLama(): bool
    {
        return filled($this->surat_pentauliahan_lama_path);
    }

    public function labelItemPengesahan(string $item): string
    {
        if ($this->isBawaKeHadapan() && $item === 'minit') {
            return 'Surat Pentauliahan AJK Sedia Ada';
        }

        return SurauAgmPengesahan::ITEM_LABEL[$item] ?? $item;
    }

    public function tajukRingkas(): string
    {
        if ($this->isBawaKeHadapan()) {
            $labelSesi = $this->sesi?->label ?? ($this->tahun . '/' . ($this->tahun + 2));

            return "Pendaftaran AJK Penggal Semasa ({$labelSesi})";
        }

        return "Mesyuarat Bil. {$this->bilangan} ({$this->tahun})";
    }

    /** Surat Pentauliahan AJK janaan sistem: Mesyuarat Bil. 1 sebenar yang telah disahkan JAWI */
    public function bolehCetakPentauliahan(): bool
    {
        return $this->bilangan === 1 && !$this->isBawaKeHadapan() && $this->status_pengesahan === 'DISAHKAN';
    }

    /**
     * Tentukan sumber senarai AJK yang dirujuk bagi jemputan & kehadiran mesyuarat ini:
     * - Bil. 2: AJK sesi semasa yang telah disahkan/ditauliahkan oleh JAWI (AGM Bil. 1 DISAHKAN).
     * - Bil. 1 (sesi seterusnya): AJK sesi terdahulu yang telah disahkan oleh JAWI.
     * - Bil. 1 (kali pertama AGM): AJK Penaja daripada permohonan pendaftaran surau (atau AJK asas surau sedia ada).
     *
     * @return array{
     *     jenis: string,
     *     label: string,
     *     label_butang: string,
     *     keterangan: string,
     *     sesi_rujukan: ?string,
     *     calon: \Illuminate\Support\Collection<int, array{key: string, nama: string, jawatan: string, email: string}>
     * }
     */
    public function rujukanAjkMesyuarat(): array
    {
        $this->loadMissing(['sesi.surau.application.committees']);
        $sesi = $this->sesi;
        $surau = $sesi?->surau;

        $kumpul = function ($rekodList, string $prefix) {
            $calon = collect();
            $sudah = [];

            foreach ($rekodList as $c) {
                $namaBersih = trim((string) ($c->nama ?? ''));
                if ($namaBersih === '') {
                    continue;
                }
                $emelBersih = strtolower(trim((string) ($c->email ?? '')));
                $kunciUnik = $emelBersih !== '' ? 'e:' . $emelBersih : 'n:' . mb_strtolower($namaBersih);
                if (isset($sudah[$kunciUnik])) {
                    continue;
                }
                $sudah[$kunciUnik] = true;

                $calon->push([
                    'key'     => $prefix . '_' . $c->id,
                    'nama'    => $namaBersih,
                    'jawatan' => trim((string) ($c->jawatan ?? '')) ?: 'AJK',
                    'email'   => $emelBersih,
                ]);
            }

            return $calon->values();
        };

        if (!$sesi || !$surau) {
            return [
                'jenis'        => 'TIADA',
                'label'        => 'AJK Surau',
                'label_butang' => 'Tambah Senarai AJK',
                'keterangan'   => 'Rekod sesi atau surau tidak ditemui.',
                'sesi_rujukan' => null,
                'calon'        => collect(),
            ];
        }

        // Kes 1: Mesyuarat AGM Bil. 2 -> Wajib rujuk AJK yang telah ditauliahkan bagi sesi tersebut
        if ((int) $this->bilangan === 2) {
            $bil1Semasa = self::where('agm_sesi_id', $sesi->id)
                ->where('bilangan', 1)
                ->first();

            if (!$bil1Semasa || $bil1Semasa->status_pengesahan !== 'DISAHKAN') {
                return [
                    'jenis'        => 'BELUM_DITAULIAH',
                    'label'        => "AJK Ditauliahkan (Sesi {$sesi->label})",
                    'label_butang' => 'Tambah Senarai AJK Ditauliahkan',
                    'keterangan'   => "Mesyuarat AGM Bil. 1 bagi sesi {$sesi->label} belum disahkan oleh JAWI. Senarai AJK rasmi hanya boleh dirujuk selepas ditauliahkan.",
                    'sesi_rujukan' => $sesi->label,
                    'calon'        => collect(),
                ];
            }

            $rekod = SurauCommittee::where('agm_sesi_id', $sesi->id)
                ->orderBy('id')
                ->get();

            return [
                'jenis'        => 'DITAULIAH',
                'label'        => "AJK Ditauliahkan (Sesi {$sesi->label})",
                'label_butang' => 'Tambah Senarai AJK Ditauliahkan',
                'keterangan'   => "Senarai AJK sesi {$sesi->label} yang telah disahkan dan ditauliahkan oleh JAWI.",
                'sesi_rujukan' => $sesi->label,
                'calon'        => $kumpul($rekod, 'comm'),
            ];
        }

        // Kes 2: Mesyuarat AGM Bil. 1 (tahun/sesi seterusnya) -> Rujuk AJK sesi terdahulu yang telah disahkan JAWI
        $sesiTerdahuluDisahkan = SurauAgmSesi::where('surau_id', $surau->id)
            ->where('id', '!=', $sesi->id)
            ->where('tahun_mula', '<=', $sesi->tahun_mula)
            ->whereHas('mesyuarat', fn ($q) => $q->where('bilangan', 1)->where('status_pengesahan', 'DISAHKAN'))
            ->orderByDesc('tahun_mula')
            ->orderByDesc('id')
            ->first();

        if ($sesiTerdahuluDisahkan) {
            $rekodTerdahulu = SurauCommittee::where('agm_sesi_id', $sesiTerdahuluDisahkan->id)
                ->orderBy('id')
                ->get();

            return [
                'jenis'        => 'DITAULIAH_TERDAHULU',
                'label'        => "AJK Ditauliahkan (Sesi {$sesiTerdahuluDisahkan->label})",
                'label_butang' => 'Tambah Senarai AJK Ditauliahkan',
                'keterangan'   => "Senarai AJK sesi {$sesiTerdahuluDisahkan->label} yang telah disahkan oleh JAWI (tahun seterusnya).",
                'sesi_rujukan' => $sesiTerdahuluDisahkan->label,
                'calon'        => $kumpul($rekodTerdahulu, 'comm'),
            ];
        }

        // Kes 3: Kali pertama AGM Bil. 1 dilaksanakan -> Rujuk AJK Penaja (daripada permohonan pendaftaran surau)
        $penaja = $surau->application?->committees ?? collect();
        $prefix = 'app';
        if ($penaja->isEmpty()) {
            // Surau sedia ada yang didaftar terus oleh JAWI tanpa borang permohonan
            $penaja = $surau->semuaCommittees()
                ->where(function ($q) use ($sesi) {
                    $q->whereNull('agm_sesi_id')->orWhere('agm_sesi_id', $sesi->id);
                })
                ->orderBy('id')
                ->get();
            $prefix = 'comm';
        }

        return [
            'jenis'        => 'PENAJA',
            'label'        => 'AJK Penaja',
            'label_butang' => 'Tambah Senarai AJK Penaja',
            'keterangan'   => 'Senarai AJK Penaja bagi pelaksanaan Mesyuarat Agung Tahunan kali pertama.',
            'sesi_rujukan' => null,
            'calon'        => $kumpul($penaja, $prefix),
        ];
    }

    public function pengesahan()
    {
        return $this->hasMany(SurauAgmPengesahan::class, 'agm_mesyuarat_id')->orderByDesc('pusingan');
    }

    public function pengesahanTerkini()
    {
        return $this->hasOne(SurauAgmPengesahan::class, 'agm_mesyuarat_id')->latestOfMany('pusingan');
    }

    /**
     * Semak sama ada mesyuarat ini perlu melaporkan/membentangkan laporan kewangan.
     * - Bil. 2: sentiasa perlu.
     * - Bil. 1 kali pertama (tiada sesi terdahulu bagi surau ini): TIDAK perlu.
     * - Bil. 1 sesi/tahun berikutnya: PERLU melaporkan kewangan tahun penuh sebelumnya.
     */
    public function perluLaporanKewangan(): bool
    {
        if ($this->isBawaKeHadapan()) {
            return false;
        }

        if ((int) $this->bilangan === 2) {
            return true;
        }

        $this->loadMissing('sesi');
        $sesi = $this->sesi;
        if (!$sesi) {
            return false;
        }

        return SurauAgmSesi::where('surau_id', $sesi->surau_id)
            ->where('tahun_mula', '<', $sesi->tahun_mula)
            ->exists();
    }

    /**
     * Kelonggaran muat naik PDF Penyata Kewangan Teraudit luar sistem:
     * hanya bagi Surau Sedia Ada apabila tahun kewangan yang dibentangkan ialah tahun
     * sebelum surau mula didaftarkan ke dalam sistem.
     */
    public function bolehMuatNaikPenyataLuarSistem(): bool
    {
        if (!$this->perluLaporanKewangan()) {
            return false;
        }

        $this->loadMissing('sesi.surau');
        $surau = $this->sesi?->surau;
        if (!$surau || !$surau->isSediaAda() || !$surau->created_at) {
            return false;
        }

        return $this->tahunKewangan() < (int) $surau->created_at->year;
    }

    /**
     * Tahun kewangan yang dibentangkan dalam mesyuarat ini.
     * - Bil. 2 (tahun kedua pelantikan cth. 2027): tahun kewangan penuh sebelumnya (cth. 2026 / tahun mula sesi).
     * - Bil. 1 sesi berikutnya (cth. 2028 dalam sesi 2028/2030): tahun kewangan penuh sebelumnya (cth. 2027).
     */
    public function tahunKewangan(): int
    {
        $surauId = $this->sesi?->surau_id;
        if ((int) $this->bilangan === 2 || $this->perluLaporanKewangan()) {
            $tahunPenuhSebelum = (int) $this->bilangan === 2
                ? (int) ($this->sesi?->tahun_mula ?? ((int) $this->tahun - 1))
                : ((int) $this->tahun - 1);

            if (SurauKewanganV2PenyataTahunan::where('surau_id', $surauId)->where('tahun', $tahunPenuhSebelum)->exists()) {
                return $tahunPenuhSebelum;
            }

            if ((int) $this->bilangan === 2 && SurauKewanganV2PenyataTahunan::where('surau_id', $surauId)->where('tahun', $this->tahun)->exists()) {
                return (int) $this->tahun;
            }

            return $tahunPenuhSebelum;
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

    public function pertukaranPentadbirTerkini()
    {
        return $this->hasOne(SurauPertukaranPentadbir::class, 'agm_mesyuarat_id')
            ->where('surau_user_jawatan', 'Pentadbir Surau')
            ->latestOfMany();
    }

    /** Item yang perlu disahkan JAWI:
     * - Bil. 1 kali pertama: minit, ajk, pentadbir
     * - Bil. 1 sesi seterusnya: minit, laporan_kewangan, ajk, pentadbir
     * - Bil. 2: minit, laporan_kewangan
     */
    public function itemPengesahan(): array
    {
        $item = ['minit'];

        if ($this->perluLaporanKewangan()) {
            $item[] = 'laporan_kewangan';
        }

        if ((int) $this->bilangan === 1) {
            $item[] = 'ajk';
            $item[] = 'pentadbir';
        }

        return $item;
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
        if ($this->bilangan !== 1 || !$this->bolehUbah('pentadbir')) {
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

    /** Pastikan mesyuarat mempunyai token unik bagi pautan & Kod QR pendaftaran kehadiran awam */
    public function pastikanTokenKehadiran(): string
    {
        if (blank($this->kehadiran_token)) {
            $token = \Illuminate\Support\Str::random(40);
            $this->forceFill(['kehadiran_token' => $token])->save();
            $this->kehadiran_token = $token;
        }

        return (string) $this->kehadiran_token;
    }

    /** Semak sama ada pendaftaran kehadiran melalui Kod QR / pautan awam sedang dibuka */
    public function adalahPendaftaranQrTerbuka(): bool
    {
        return !$this->isBawaKeHadapan()
            && !$this->dikunciPengesahan()
            && (bool) ($this->kehadiran_qr_aktif ?? true);
    }

    /** Pautan borang kehadiran awam dijana secara dinamik mengikut host semasa (mesra local/Wi-Fi/produksi) */
    public function pautanKehadiranAwam(?string $baseUrl = null): string
    {
        $token = $this->pastikanTokenKehadiran();
        $path = route('agm.kehadiran.awam.show', ['token' => $token], false);
        $host = rtrim((string) ($baseUrl ?: (app()->runningInConsole() ? config('app.url') : request()->getSchemeAndHttpHost())), '/');

        return $host . $path;
    }

    /** Jana imej Kod QR SVG sebagai data URI (sedia dipaparkan pada HTML & DomPDF tanpa GD/Imagick) */
    public function janaQrSvgDataUri(int $saiz = 220, ?string $baseUrl = null): string
    {
        $renderer = new \BaconQrCode\Renderer\ImageRenderer(
            new \BaconQrCode\Renderer\RendererStyle\RendererStyle($saiz, 1),
            new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
        );
        $writer = new \BaconQrCode\Writer($renderer);
        $svg = $writer->writeString($this->pautanKehadiranAwam($baseUrl));

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /** Senarai agenda rasmi cadangan untuk Surat Panggilan Mesyuarat Umum */
    public function agendaCadangan(): array
    {
        $sesiLabel = $this->sesi?->label ?? ($this->tahun . '/' . ($this->tahun + 2));

        if ((int) $this->bilangan === 1) {
            $agenda = [
                'Ucapan Aluan Pengerusi Surau.',
                'Membentang dan mengesahkan Minit Mesyuarat Agung Tahunan yang lalu (sekiranya ada).',
            ];
            if ($this->perluLaporanKewangan()) {
                $agenda[] = 'Membentang dan meluluskan Penyata Kewangan Tahunan Teraudit Tahun ' . $this->tahunKewangan() . '.';
            }
            $agenda[] = "Pemilihan dan Pelantikan Ahli Jawatankuasa (AJK) serta dua (2) orang Pemeriksa Kira-Kira bagi Sesi {$sesiLabel}.";
            $agenda[] = 'Membahaskan usul-usul yang dikemukakan (sekiranya ada) dan hal-hal lain.';
            $agenda[] = 'Ucapan penangguhan dan bacaan doa.';

            return $agenda;
        }

        return [
            'Ucapan Aluan Pengerusi Surau.',
            'Membentang dan mengesahkan Minit Mesyuarat Agung Tahunan Bil. 1 Sesi ' . $sesiLabel . '.',
            'Membentang dan meluluskan Penyata Kewangan Tahunan Teraudit Tahun ' . $this->tahunKewangan() . '.',
            'Laporan aktiviti dan pengimarahan surau.',
            'Membahaskan usul-usul yang dikemukakan (sekiranya ada) dan hal-hal lain.',
            'Ucapan penangguhan dan bacaan doa.',
        ];
    }

    /** Teks jemputan sedia salin untuk diedarkan ke grup WhatsApp kariah / penduduk */
    public function teksJemputanWhatsapp(?string $baseUrl = null): string
    {
        $this->loadMissing('sesi.surau.masjid');
        $surau = $this->sesi?->surau;
        $namaSurau = $surau?->nama_surau ?? 'Surau';
        $sesiLabel = $this->sesi?->label ?? '';

        $baris = [
            "Assalamu'alaikum WBT & Salam Sejahtera,",
            '',
            "*NOTIS JEMPUTAN MESYUARAT AGUNG TAHUNAN (AGM) BIL. {$this->bilangan} ({$this->tahun})*",
            "*{$namaSurau}* (Sesi {$sesiLabel})",
            '',
            'Sukacita menjemput semua ahli kariah / penduduk hadir ke Mesyuarat Agung Tahunan surau seperti ketetapan berikut:',
            '',
            'Tarikh: ' . $this->tarikhMelayu(),
            'Masa: ' . $this->masaMelayu(),
            'Tempat: ' . $this->lokasi,
        ];

        if ($this->adalahPendaftaranQrTerbuka()) {
            $baris[] = '';
            $baris[] = 'Pendaftaran Kehadiran (isi sendiri):';
            $baris[] = $this->pautanKehadiranAwam($baseUrl);
        }

        $baris[] = '';
        $baris[] = 'Kehadiran tuan/puan amatlah dihargai. Sekian, terima kasih.';

        return implode("\n", $baris);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('surau')
            ->logOnly(['bilangan', 'tahun', 'tarikh', 'masa', 'lokasi', 'minit_path', 'laporan_kewangan_path', 'pentadbir_pilihan', 'status_pengesahan'])
            ->logOnlyDirty();
    }
}
