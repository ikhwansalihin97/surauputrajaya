<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Pembina fail Excel (.xlsx) asli berformat OpenXML (SpreadsheetML) tanpa kebergantungan luaran.
 */
class SimpleXlsxBuilder
{
    /**
     * Jana kandungan binari .xlsx daripada data laporan berstruktur.
     *
     * @param  array{
     *     sheet_name?: string,
     *     tajuk: string,
     *     subtajuk?: string,
     *     tapisan?: array<int, string>,
     *     dijana_pada?: string,
     *     kolum: array<int, array{label: string, align?: string, format?: string}>,
     *     baris: array<int, array<int, mixed>>,
     *     jumlah_baris?: array<int, mixed>|null
     * }  $data
     */
    public function build(array $data): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Sambungan PHP ZipArchive diperlukan untuk menjana fail Excel (.xlsx).');
        }

        $sheetName = $this->sanitizeSheetName($data['sheet_name'] ?? 'Laporan');
        $kolum = $data['kolum'] ?? [];
        $baris = $data['baris'] ?? [];
        $jumlahBaris = $data['jumlah_baris'] ?? null;
        $colCount = max(1, count($kolum));

        $sheetXml = $this->buildWorksheetXml($data, $kolum, $baris, $jumlahBaris, $colCount);

        $tmpFile = tempnam(sys_get_temp_dir(), 'sis_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal mencipta fail sementara bagi eksport Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Gagal membuka arkib XLSX sementara.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca kandungan fail XLSX yang dijana.');
        }

        return $binary;
    }

    private function buildWorksheetXml(array $data, array $kolum, array $baris, ?array $jumlahBaris, int $colCount): string
    {
        $lastColLetter = $this->columnLetter($colCount);
        $rowsXml = [];
        $merges = [];
        $widths = array_fill(0, $colCount, 12);
        $rowIndex = 1;

        // Baris 1: Tajuk Agensi
        $rowsXml[] = $this->makeMergedBannerRow($rowIndex, 'JABATAN AGAMA ISLAM WILAYAH PERSEKUTUAN (JAWI) — PUTRAJAYA', 1, 22);
        $merges[] = "A{$rowIndex}:{$lastColLetter}{$rowIndex}";
        $rowIndex++;

        // Baris 2: Tajuk Laporan
        $rowsXml[] = $this->makeMergedBannerRow($rowIndex, (string) ($data['tajuk'] ?? 'Laporan Sistem'), 1, 20);
        $merges[] = "A{$rowIndex}:{$lastColLetter}{$rowIndex}";
        $rowIndex++;

        // Baris 3: Subtajuk / Skop Peranan
        if (!empty($data['subtajuk'])) {
            $rowsXml[] = $this->makeMergedBannerRow($rowIndex, (string) $data['subtajuk'], 2, 18);
            $merges[] = "A{$rowIndex}:{$lastColLetter}{$rowIndex}";
            $rowIndex++;
        }

        // Baris 4: Kriteria Tapisan
        $tapisan = $data['tapisan'] ?? [];
        $tapisanText = 'Kriteria Tapisan: ' . (empty($tapisan) ? 'Semua Rekod' : implode(' | ', $tapisan));
        $rowsXml[] = $this->makeMergedBannerRow($rowIndex, $tapisanText, 2, 18);
        $merges[] = "A{$rowIndex}:{$lastColLetter}{$rowIndex}";
        $rowIndex++;

        // Baris 5: Tarikh Cetakan & Jumlah Rekod
        $dijana = (string) ($data['dijana_pada'] ?? now()->format('d/m/Y H:i'));
        $metaText = 'Tarikh Dijana: ' . $dijana . '   |   Jumlah Rekod: ' . count($baris);
        $rowsXml[] = $this->makeMergedBannerRow($rowIndex, $metaText, 2, 18);
        $merges[] = "A{$rowIndex}:{$lastColLetter}{$rowIndex}";
        $rowIndex++;

        // Baris kosong pemisah
        $rowIndex++;

        // Baris Header Jadual
        $headerCells = [];
        foreach ($kolum as $idx => $col) {
            $label = (string) ($col['label'] ?? '');
            $ref = $this->columnLetter($idx + 1) . $rowIndex;
            $headerCells[] = $this->inlineStringCell($ref, $label, 3);
            $widths[$idx] = max($widths[$idx], min(44, mb_strlen($label) + 4));
        }
        $rowsXml[] = '<row r="' . $rowIndex . '" ht="24" customHeight="1">' . implode('', $headerCells) . '</row>';
        $rowIndex++;

        // Baris Data
        if (empty($baris)) {
            $rowsXml[] = '<row r="' . $rowIndex . '" ht="20" customHeight="1">'
                . $this->inlineStringCell("A{$rowIndex}", 'Tiada rekod ditemui mengikut kriteria tapisan.', 4)
                . '</row>';
            $merges[] = "A{$rowIndex}:{$lastColLetter}{$rowIndex}";
            $rowIndex++;
        } else {
            foreach ($baris as $row) {
                $cells = [];
                foreach ($kolum as $idx => $col) {
                    $val = $row[$idx] ?? '';
                    $align = $col['align'] ?? 'left';
                    $format = $col['format'] ?? 'text';
                    $ref = $this->columnLetter($idx + 1) . $rowIndex;

                    if ($format === 'currency' && is_numeric($val)) {
                        $cells[] = $this->numericCell($ref, (float) $val, 6);
                        $widths[$idx] = max($widths[$idx], min(44, strlen(number_format((float) $val, 2)) + 4));
                    } elseif ($format === 'int' && is_numeric($val)) {
                        $cells[] = $this->numericCell($ref, (int) $val, 7);
                        $widths[$idx] = max($widths[$idx], min(44, strlen((string) $val) + 4));
                    } else {
                        $str = (string) $val;
                        $style = $align === 'center' ? 5 : 4;
                        $cells[] = $this->inlineStringCell($ref, $str, $style);
                        $widths[$idx] = max($widths[$idx], min(46, mb_strlen($str) + 4));
                    }
                }
                $rowsXml[] = '<row r="' . $rowIndex . '">' . implode('', $cells) . '</row>';
                $rowIndex++;
            }
        }

        // Baris Jumlah (Pilihan, cth. Aliran Tunai Bulanan)
        if (!empty($jumlahBaris)) {
            $cells = [];
            foreach ($kolum as $idx => $col) {
                $val = $jumlahBaris[$idx] ?? '';
                $format = $col['format'] ?? 'text';
                $ref = $this->columnLetter($idx + 1) . $rowIndex;

                if ($format === 'currency' && is_numeric($val)) {
                    $cells[] = $this->numericCell($ref, (float) $val, 9);
                    $widths[$idx] = max($widths[$idx], min(44, strlen(number_format((float) $val, 2)) + 4));
                } else {
                    $str = (string) $val;
                    $cells[] = $this->inlineStringCell($ref, $str, 8);
                    $widths[$idx] = max($widths[$idx], min(46, mb_strlen($str) + 4));
                }
            }
            $rowsXml[] = '<row r="' . $rowIndex . '" ht="21" customHeight="1">' . implode('', $cells) . '</row>';
        }

        $colsXml = '<cols>';
        foreach ($widths as $idx => $w) {
            $colNum = $idx + 1;
            $width = max(8, min(48, $w));
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $mergeXml = '';
        if (!empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $m) {
                $mergeXml .= '<mergeCell ref="' . $m . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . '<sheetData>' . implode('', $rowsXml) . '</sheetData>'
            . $mergeXml
            . '<pageSetup orientation="landscape" paperSize="9"/>'
            . '</worksheet>';
    }

    private function makeMergedBannerRow(int $rowIndex, string $text, int $style, int $height): string
    {
        return '<row r="' . $rowIndex . '" ht="' . $height . '" customHeight="1">'
            . $this->inlineStringCell("A{$rowIndex}", $text, $style)
            . '</row>';
    }

    private function inlineStringCell(string $ref, string $value, int $style): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        $escaped = htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
    }

    private function numericCell(string $ref, int|float $value, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $name) ?? 'Laporan';
        $clean = trim($clean);
        if ($clean === '') {
            $clean = 'Laporan';
        }

        return mb_substr($clean, 0, 31);
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        $escaped = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $escaped . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'
            . '<font><sz val="9"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="10">'
            // 0: default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: title banner
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 2: metadata banner
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 3: table header
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 4: data left
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 5: data center
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 6: data currency right
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 7: data int right
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 8: total label
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 9: total currency
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}
