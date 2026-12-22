<?php

namespace App\Services;

use App\Models\SurauAgmMesyuarat;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca fail Excel (.xlsx) & CSV bagi import kehadiran AGM (termasuk eksport Google Form)
 * serta penjana templat muat turun.
 */
class AgmKehadiranImportService
{
    public const MAKS_BARIS = 500;

    public function __construct(private SimpleXlsxBuilder $xlsxBuilder)
    {
    }

    /**
     * Baca fail .xlsx atau .csv dan pulangkan senarai kehadiran yang telah dinormalisasi.
     *
     * @return array{
     *     rekod: array<int, array{nama: string, email: ?string}>,
     *     dilangkau_kosong: int,
     *     emel_tidak_sah: int
     * }
     */
    public function bacaFail(string $laluanFail, string $sambungan): array
    {
        $ext = strtolower(trim($sambungan));

        $matriks = match ($ext) {
            'csv', 'txt' => $this->bacaCsv($laluanFail),
            'xlsx'       => $this->bacaXlsx($laluanFail),
            default      => throw new RuntimeException('Format fail tidak disokong. Sila muat naik fail Excel (.xlsx) atau CSV (.csv).'),
        };

        return $this->ekstrakRekod($matriks);
    }

    /** Jana templat Excel (.xlsx) sedia isi untuk kehadiran AGM */
    public function janaTemplatXlsx(SurauAgmMesyuarat $mesyuarat): string
    {
        $mesyuarat->loadMissing('sesi.surau');
        $namaSurau = $mesyuarat->sesi?->surau?->nama_surau ?? 'Surau';

        return $this->xlsxBuilder->build([
            'sheet_name' => 'Kehadiran AGM',
            'tajuk'      => "TEMPLAT KEHADIRAN AGM BIL. {$mesyuarat->bilangan} ({$mesyuarat->tahun})",
            'subtajuk'   => $namaSurau . ' — Sesi ' . ($mesyuarat->sesi?->label ?? ''),
            'tapisan'    => ['Isi Nama Penuh (wajib) dan E-mel (pilihan). Padam baris contoh sebelum muat naik jika perlu.'],
            'kolum'      => [
                ['label' => 'Nama Penuh', 'align' => 'left'],
                ['label' => 'E-mel (Pilihan)', 'align' => 'left'],
            ],
            'baris'      => [
                ['Haji Ahmad bin Ali', 'ahmad.ali@contoh.my'],
                ['Puan Siti Aminah binti Hassan', ''],
            ],
        ]);
    }

    /** Jana templat CSV UTF-8 BOM sedia isi untuk kehadiran AGM */
    public function janaTemplatCsv(): string
    {
        $baris = [
            ['Nama Penuh', 'E-mel (Pilihan)'],
            ['Haji Ahmad bin Ali', 'ahmad.ali@contoh.my'],
            ['Puan Siti Aminah binti Hassan', ''],
        ];

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($baris as $row) {
            fputcsv($out, $row);
        }
        rewind($out);
        $csv = stream_get_contents($out) ?: '';
        fclose($out);

        return $csv;
    }

    /** @return array<int, array<int, string>> */
    private function bacaCsv(string $laluanFail): array
    {
        $handle = @fopen($laluanFail, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka fail CSV yang dimuat naik.');
        }

        // Kesan pemisah (koma atau koma bertitik) daripada baris pertama
        $barisPertama = fgets($handle);
        rewind($handle);
        $pemisah = ($barisPertama !== false && substr_count($barisPertama, ';') > substr_count($barisPertama, ',')) ? ';' : ',';

        $rows = [];
        $barisKe = 0;
        while (($data = fgetcsv($handle, 0, $pemisah)) !== false) {
            $barisKe++;
            if ($barisKe === 1 && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $data);
            if (count($rows) > self::MAKS_BARIS + 50) {
                break;
            }
        }
        fclose($handle);

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private function bacaXlsx(string $laluanFail): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Sambungan PHP ZipArchive diperlukan untuk membaca fail Excel (.xlsx).');
        }

        $zip = new ZipArchive();
        if ($zip->open($laluanFail) !== true) {
            throw new RuntimeException('Fail Excel (.xlsx) rosak atau tidak dapat dibaca.');
        }

        $sharedStrings = [];
        $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlStr !== false) {
            $sharedXml = @simplexml_load_string($sharedXmlStr);
            if ($sharedXml instanceof SimpleXMLElement) {
                $sharedXml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($sharedXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $gabung = '';
                        foreach ($si->r as $run) {
                            $gabung .= (string) $run->t;
                        }
                        $sharedStrings[] = $gabung;
                    }
                }
            }
        }

        // Cari helaian pertama (sheet1.xml)
        $sheetXmlStr = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXmlStr === false) {
            throw new RuntimeException('Helaian data utama dalam fail Excel (.xlsx) tidak ditemui.');
        }

        $sheetXml = @simplexml_load_string($sheetXmlStr);
        if (!$sheetXml instanceof SimpleXMLElement || !isset($sheetXml->sheetData)) {
            throw new RuntimeException('Struktur data dalam fail Excel (.xlsx) tidak sah.');
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $rowNode) {
            $baris = [];
            $maksIndeks = -1;
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $indeks = $this->hurufKeIndeks($ref);
                if ($indeks < 0) {
                    continue;
                }
                $jenis = (string) $cell['t'];
                $nilai = '';
                if ($jenis === 's') {
                    $siIdx = (int) ((string) $cell->v);
                    $nilai = $sharedStrings[$siIdx] ?? '';
                } elseif ($jenis === 'inlineStr') {
                    $nilai = (string) ($cell->is->t ?? '');
                } else {
                    $nilai = (string) ($cell->v ?? '');
                }

                $baris[$indeks] = trim($nilai);
                $maksIndeks = max($maksIndeks, $indeks);
            }

            if ($maksIndeks >= 0) {
                $selaras = [];
                for ($i = 0; $i <= $maksIndeks; $i++) {
                    $selaras[] = $baris[$i] ?? '';
                }
                $rows[] = $selaras;
            }

            if (count($rows) > self::MAKS_BARIS + 50) {
                break;
            }
        }

        return $rows;
    }

    /**
     * Kesan baris pengepala (termasuk templat sistem & eksport Google Form) dan ekstrak nama + e-mel.
     *
     * @param  array<int, array<int, string>>  $matriks
     */
    private function ekstrakRekod(array $matriks): array
    {
        $indeksHeader = null;
        $kolNama = null;
        $kolEmel = null;

        // Imbas sehingga 15 baris terawal untuk mencari pengepala lajur (menyokong tajuk banner templat & Google Form)
        $hadImbas = min(count($matriks), 15);
        for ($r = 0; $r < $hadImbas; $r++) {
            $row = $matriks[$r];
            $calonNama = null;
            $calonEmel = null;

            foreach ($row as $c => $sel) {
                $teks = mb_strtolower(trim($sel));
                if ($teks === '' || mb_strlen($teks) > 45 || str_contains($teks, 'kriteria tapisan') || str_contains($teks, 'tarikh dijana')) {
                    continue;
                }
                if ($calonNama === null && preg_match('/\b(nama|name|peserta|hadirin)\b/u', $teks) && !str_contains($teks, 'surau') && !str_contains($teks, 'templat')) {
                    $calonNama = $c;
                } elseif ($calonEmel === null && preg_match('/(e-?mel|email)/u', $teks)) {
                    $calonEmel = $c;
                }
            }

            if ($calonNama !== null) {
                $indeksHeader = $r;
                $kolNama = $calonNama;
                $kolEmel = $calonEmel;
                break;
            }
        }

        $mulaBaris = $indeksHeader !== null ? ($indeksHeader + 1) : 0;
        $kolNama ??= 0;
        if ($indeksHeader === null && $kolEmel === null) {
            $kolEmel = 1;
        }

        $rekod = [];
        $dilangkauKosong = 0;
        $emelTidakSah = 0;

        for ($r = $mulaBaris; $r < count($matriks); $r++) {
            $row = $matriks[$r];
            $namaMentah = trim((string) ($row[$kolNama] ?? ''));
            $emelMentah = $kolEmel !== null ? trim((string) ($row[$kolEmel] ?? '')) : '';

            if ($namaMentah === '' && $emelMentah === '') {
                continue;
            }
            if ($namaMentah === '') {
                $dilangkauKosong++;
                continue;
            }

            $nama = preg_replace('/\s+/', ' ', $namaMentah);
            $emel = null;
            if ($emelMentah !== '' && !in_array(mb_strtolower($emelMentah), ['-', 'tiada', 'n/a', 'nil', 'none'], true)) {
                $calonEmel = strtolower($emelMentah);
                if (filter_var($calonEmel, FILTER_VALIDATE_EMAIL)) {
                    $emel = $calonEmel;
                } else {
                    $emelTidakSah++;
                }
            }

            $rekod[] = [
                'nama'  => mb_substr($nama, 0, 255),
                'email' => $emel ? mb_substr($emel, 0, 255) : null,
            ];

            if (count($rekod) >= self::MAKS_BARIS) {
                break;
            }
        }

        return [
            'rekod'            => $rekod,
            'dilangkau_kosong' => $dilangkauKosong,
            'emel_tidak_sah'   => $emelTidakSah,
        ];
    }

    private function hurufKeIndeks(string $cellRef): int
    {
        if (!preg_match('/^([A-Z]+)/i', $cellRef, $m)) {
            return -1;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }
}
