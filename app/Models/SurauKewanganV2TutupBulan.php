<?php

namespace App\Models;

use Carbon\Carbon;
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
        'baki_akhir_tunai',
        'baki_akhir_bank',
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
        'baki_akhir_tunai' => 'float',
        'baki_akhir_bank' => 'float',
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

    /**
     * Kira pecahan baki Tunai di tangan dan Baki Buku Bank secara berurutan dari bulan mula
     * sehingga ke akhir bulan sasaran ($bulanTahun) dalam tahun yang sama.
     *
     * @return array{
     *     bf_tunai: float, bf_bank: float, bf_jumlah: float,
     *     bulan_pendapatan: float, bulan_perbelanjaan: float,
     *     akhir_tunai: float, akhir_bank: float, akhir_jumlah: float
     * }
     */
    public static function kiraPecahanBakiTahun(Surau $surau, string $bulanTahun, bool $gunaSnapshotDisahkan = true): array
    {
        $tahun = (int) substr($bulanTahun, 0, 4);
        $bulanAngka = (int) substr($bulanTahun, 5, 2);

        $tetapan = SurauKewanganV2Tetapan::untukSurauDanTahun($surau, $tahun);
        $bulanMula = $tetapan->bulanMulaEfektif();

        if ($bulanAngka < $bulanMula) {
            return [
                'bf_tunai' => 0.0,
                'bf_bank' => 0.0,
                'bf_jumlah' => 0.0,
                'bulan_pendapatan' => 0.0,
                'bulan_perbelanjaan' => 0.0,
                'akhir_tunai' => 0.0,
                'akhir_bank' => 0.0,
                'akhir_jumlah' => 0.0,
            ];
        }

        $tunai = (float) $tetapan->baki_awal_tunai;
        $bank = (float) $tetapan->baki_awal_bank;

        $transaksiTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereYear('tarikh', $tahun)
            ->get()
            ->groupBy('bulan_tahun');

        $tutupTahun = $gunaSnapshotDisahkan
            ? static::where('surau_id', $surau->id)
                ->where('bulan_tahun', 'like', "{$tahun}-%")
                ->get()
                ->keyBy('bulan_tahun')
            : collect();

        $bfTunai = $tunai;
        $bfBank = $bank;
        $bulanPendapatan = 0.0;
        $bulanPerbelanjaan = 0.0;

        for ($b = $bulanMula; $b <= $bulanAngka; $b++) {
            if ($b === $bulanAngka) {
                $bfTunai = $tunai;
                $bfBank = $bank;
            }

            $kod = sprintf('%04d-%02d', $tahun, $b);
            $txBulan = $transaksiTahun->get($kod, collect());
            $masuk = (float) $txBulan->where('jenis', 'PENDAPATAN')->sum('jumlah');
            $keluar = (float) $txBulan->where('jenis', 'PERBELANJAAN')->sum('jumlah');

            if ($b === $bulanAngka) {
                $bulanPendapatan = $masuk;
                $bulanPerbelanjaan = $keluar;
            }

            $tutupSnapshot = $tutupTahun->get($kod);
            if ($gunaSnapshotDisahkan && $b < $bulanAngka && $tutupSnapshot && $tutupSnapshot->status === 'DISAHKAN'
                && $tutupSnapshot->baki_akhir_tunai !== null && $tutupSnapshot->baki_akhir_bank !== null) {
                $tunai = (float) $tutupSnapshot->baki_akhir_tunai;
                $bank = (float) $tutupSnapshot->baki_akhir_bank;
                continue;
            }

            foreach ($txBulan as $tx) {
                $amt = (float) $tx->jumlah;
                $kaedah = $tx->kaedah_bayaran ?? 'TUNAI';

                if ($tx->jenis === 'PENDAPATAN') {
                    if ($kaedah === 'TUNAI') {
                        $tunai += $amt;
                    } else {
                        $bank += $amt;
                    }
                } elseif ($tx->jenis === 'PERBELANJAAN') {
                    if ($kaedah === 'TUNAI') {
                        $tunai -= $amt;
                    } else {
                        $bank -= $amt;
                    }
                } elseif ($tx->jenis === 'PINDAHAN') {
                    if ($kaedah === 'TUNAI_KE_BANK') {
                        $tunai -= $amt;
                        $bank += $amt;
                    } elseif ($kaedah === 'BANK_KE_TUNAI') {
                        $bank -= $amt;
                        $tunai += $amt;
                    }
                }
            }
        }

        return [
            'bf_tunai' => round($bfTunai, 2),
            'bf_bank' => round($bfBank, 2),
            'bf_jumlah' => round($bfTunai + $bfBank, 2),
            'bulan_pendapatan' => round($bulanPendapatan, 2),
            'bulan_perbelanjaan' => round($bulanPerbelanjaan, 2),
            'akhir_tunai' => round($tunai, 2),
            'akhir_bank' => round($bank, 2),
            'akhir_jumlah' => round($tunai + $bank, 2),
        ];
    }

    /**
     * Semak prasyarat turutan bulanan dalam tahun yang sama.
     *
     * @param  bool  $izinkanMenunggu  True untuk Bendahari menghantar apabila bulan sebelum sudah MENUNGGU/DISAHKAN;
     *                                 False untuk Pengerusi mengesahkan (wajib DISAHKAN dahulu).
     * @return array{jenis: string, bulan_sekat: string, status: string}|null
     */
    public static function semakSekatanTurutan(
        Surau $surau,
        string $bulanTahun,
        ?int $bulanMula = null,
        bool $izinkanMenunggu = false
    ): ?array {
        if (!preg_match('/^\d{4}-\d{2}$/', $bulanTahun)) {
            return null;
        }

        $tahun = (int) substr($bulanTahun, 0, 4);
        $bulanAngka = (int) substr($bulanTahun, 5, 2);

        if ($bulanMula === null) {
            $bulanMula = SurauKewanganV2Tetapan::untukSurauDanTahun($surau, $tahun)->bulanMulaEfektif();
        }

        $kodMula = sprintf('%04d-%02d', $tahun, $bulanMula);

        if ($bulanAngka < $bulanMula) {
            return [
                'jenis' => 'SEBELUM_MULA',
                'bulan_sekat' => $kodMula,
                'status' => 'SEBELUM_MULA',
            ];
        }

        if ($bulanAngka === $bulanMula) {
            return null;
        }

        $rekodTahun = static::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->get()
            ->keyBy('bulan_tahun');

        $statusDibenarkan = $izinkanMenunggu ? ['MENUNGGU', 'DISAHKAN'] : ['DISAHKAN'];

        for ($b = $bulanMula; $b < $bulanAngka; $b++) {
            $kodPrev = sprintf('%04d-%02d', $tahun, $b);
            $tutupPrev = $rekodTahun->get($kodPrev);
            $statusPrev = $tutupPrev?->status ?? 'DRAF';

            if (!in_array($statusPrev, $statusDibenarkan, true)) {
                return [
                    'jenis' => 'BELUM_SELESAI',
                    'bulan_sekat' => $kodPrev,
                    'status' => $statusPrev,
                ];
            }
        }

        return null;
    }

    /**
     * Hasilkan mesej ralat yang jelas bagi sekatan turutan bulanan.
     */
    public static function mesejSekatanTurutan(array $sekatan, string $bulanSasaran, string $konteks = 'hantar'): string
    {
        $namaSasaran = Carbon::createFromFormat('Y-m', $bulanSasaran)->locale('ms')->translatedFormat('F Y');
        $namaSekat = Carbon::createFromFormat('Y-m', $sekatan['bulan_sekat'])->locale('ms')->translatedFormat('F Y');

        if ($sekatan['jenis'] === 'SEBELUM_MULA') {
            return "Bulan {$namaSasaran} adalah sebelum Bulan Mula Kewangan yang ditetapkan ({$namaSekat}). Sila semak tetapan awal tahun atau pilih bulan bermula {$namaSekat}.";
        }

        if ($konteks === 'sahkan') {
            return match ($sekatan['status']) {
                'MENUNGGU' => "Laporan bulan {$namaSasaran} belum boleh disahkan kerana laporan bulan {$namaSekat} masih menunggu pengesahan Pengerusi Surau.",
                'KUIRI' => "Laporan bulan {$namaSasaran} belum boleh disahkan kerana laporan bulan {$namaSekat} mempunyai kuiri pembetulan yang perlu diselesaikan dan disahkan terlebih dahulu.",
                default => "Laporan bulan {$namaSasaran} belum boleh disahkan kerana laporan bulan {$namaSekat} masih berstatus draf dan belum disahkan.",
            };
        }

        return match ($sekatan['status']) {
            'MENUNGGU' => "Laporan bulan {$namaSasaran} belum boleh ditutup dan dihantar kerana laporan bulan {$namaSekat} masih menunggu pengesahan Pengerusi Surau.",
            'KUIRI' => "Laporan bulan {$namaSasaran} belum boleh ditutup dan dihantar kerana laporan bulan {$namaSekat} mempunyai kuiri pembetulan yang perlu diselesaikan dan dihantar semula terlebih dahulu.",
            default => "Laporan bulan {$namaSasaran} belum boleh ditutup dan dihantar. Sila tutup dan hantar laporan bulan {$namaSekat} terlebih dahulu.",
        };
    }

    /**
     * Apabila sesuatu bulan dikuiri Pengerusi, buka semula mana-mana bulan selepasnya
     * dalam tahun yang sama yang berstatus MENUNGGU kepada DRAF supaya Bendahari menyemak
     * semula baki bawa ke hadapan dan varians penyata bank sebelum menghantar kembali.
     */
    public static function bukaSemulaBulanBerikutnyaPadaKuiri(Surau $surau, string $bulanKuiri): int
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $bulanKuiri)) {
            return 0;
        }

        $tahun = substr($bulanKuiri, 0, 4);
        $namaBulanKuiri = Carbon::createFromFormat('Y-m', $bulanKuiri)->locale('ms')->translatedFormat('F Y');
        $notis = "Dibuka semula secara automatik kerana laporan bulan {$namaBulanKuiri} dikembalikan untuk pembetulan (Kuiri). Sila semak semula baki dan hantar kembali.";

        return static::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->where('bulan_tahun', '>', $bulanKuiri)
            ->where('status', 'MENUNGGU')
            ->update([
                'status' => 'DRAF',
                'tarikh_dihantar' => null,
                'catatan_pengerusi' => $notis,
            ]);
    }
}
