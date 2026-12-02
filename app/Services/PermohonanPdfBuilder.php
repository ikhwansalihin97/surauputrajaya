<?php

namespace App\Services;

use App\Models\Application;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class PermohonanPdfBuilder
{
    private const LABEL_DOKUMEN = [
        'MINIT_MESYUARAT'     => 'Minit Mesyuarat Penubuhan',
        'SALINAN_SENARAI_AJK' => 'Senarai Ahli Jawatankuasa (AJK)',
        'IC_PENGERUSI'        => 'Salinan IC Pengerusi',
        'IC_SETIAUSAHA'       => 'Salinan IC Setiausaha',
        'IC_BENDAHARI'        => 'Salinan IC Bendahari',
        'PENGESAHAN_KIBLAT'   => 'Surat Pengesahan Arah Kiblat',
        'SALINAN_IC_AJK'      => 'Salinan IC AJK (Gabungan)',
    ];

    private const URUTAN_DOKUMEN = [
        'MINIT_MESYUARAT'     => 1,
        'SALINAN_SENARAI_AJK' => 2,
        'IC_PENGERUSI'        => 3,
        'IC_SETIAUSAHA'       => 4,
        'IC_BENDAHARI'        => 5,
        'PENGESAHAN_KIBLAT'   => 6,
        'SALINAN_IC_AJK'      => 7,
    ];

    /**
     * Bina PDF lengkap borang permohonan berserta semua lampiran Seksyen 6 (Dokumen Sokongan & Minit Mesyuarat).
     */
    public function build(
        Application $application,
        string $jataBase64,
        ?string $tandatanganMasjid,
        ?string $tandatanganZon,
        ?string $tandatanganJawi
    ): string {
        $mainPdfBytes = Pdf::loadView(
            'pdf.borang_permohonan',
            compact('application', 'jataBase64', 'tandatanganMasjid', 'tandatanganZon', 'tandatanganJawi')
        )
            ->setPaper('a4', 'portrait')
            ->output();

        $lampiranList = $this->collectAttachments($application);
        if (empty($lampiranList)) {
            return $mainPdfBytes;
        }

        $fpdi = new Fpdi();
        $fpdi->SetAutoPageBreak(false);
        $fpdi->SetTitle('Borang Permohonan - ' . $application->reference_no);

        $this->appendPdfFromString($fpdi, $mainPdfBytes);

        foreach ($lampiranList as $item) {
            $fullPath = $this->resolveExistingPath($item['path']);

            if (!$fullPath) {
                $notaPdf = $this->renderAttachmentNotePdf(
                    $application,
                    $item['tajuk'],
                    $item['nama_fail'],
                    nota: 'Fail lampiran tidak ditemui dalam storan pelayan.'
                );
                $this->appendPdfFromString($fpdi, $notaPdf);
                continue;
            }

            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $mime = match ($ext) {
                    'png'   => 'image/png',
                    'gif'   => 'image/gif',
                    'webp'  => 'image/webp',
                    default => 'image/jpeg',
                };
                $imgBase64 = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
                $imgPdf = $this->renderAttachmentNotePdf($application, $item['tajuk'], $item['nama_fail'], imageDataUri: $imgBase64);
                $this->appendPdfFromString($fpdi, $imgPdf);
                continue;
            }

            if ($ext === 'pdf') {
                try {
                    $this->appendPdfFromFile($fpdi, $fullPath);
                } catch (\Throwable $e) {
                    Log::warning('Lampiran PDF tidak dapat digabungkan secara terus: ' . $e->getMessage(), [
                        'application_id' => $application->id,
                        'path'           => $item['path'],
                    ]);
                    $notaPdf = $this->renderAttachmentNotePdf(
                        $application,
                        $item['tajuk'],
                        $item['nama_fail'],
                        nota: 'Format fail PDF ini menggunakan pemampatan atau sekatan yang tidak disokong untuk penggabungan automatik. Sila lihat atau muat turun fail asal dari portal pengesahan.'
                    );
                    $this->appendPdfFromString($fpdi, $notaPdf);
                }
                continue;
            }

            $notaPdf = $this->renderAttachmentNotePdf(
                $application,
                $item['tajuk'],
                $item['nama_fail'],
                nota: 'Format fail (' . strtoupper($ext ?: 'tidak diketahui') . ') tidak disokong untuk paparan terus dalam PDF.'
            );
            $this->appendPdfFromString($fpdi, $notaPdf);
        }

        return $fpdi->Output('S');
    }

    /**
     * Kumpulkan semua fail dokumen sokongan dan minit mesyuarat tanpa pertindihan laluan fail.
     *
     * @return array<int, array{tajuk: string, path: string, nama_fail: string}>
     */
    private function collectAttachments(Application $application): array
    {
        $items = [];
        $seenPaths = [];

        $docs = ($application->documents ?? collect())->sortBy(function ($doc) {
            $jenis = strtoupper((string) ($doc->jenis_dokumen ?? $doc->nama_dokumen ?? ''));
            return self::URUTAN_DOKUMEN[$jenis] ?? 99;
        });

        foreach ($docs as $doc) {
            $relPath = trim((string) ($doc->fail_path ?? $doc->file_path ?? ''));
            if ($relPath === '' || isset($seenPaths[$relPath])) {
                continue;
            }

            $jenisRaw = strtoupper((string) ($doc->jenis_dokumen ?? $doc->nama_dokumen ?? ''));
            $tajuk = self::LABEL_DOKUMEN[$jenisRaw]
                ?? ucwords(str_replace('_', ' ', strtolower($jenisRaw))) ?: 'Dokumen Sokongan';

            $seenPaths[$relPath] = true;
            $items[] = [
                'tajuk'     => $tajuk,
                'path'      => $relPath,
                'nama_fail' => (string) ($doc->fail_nama_asal ?: basename($relPath)),
            ];
        }

        foreach ($application->meetingMinutes ?? collect() as $minit) {
            $relPath = trim((string) ($minit->fail_path ?? $minit->file_path ?? ''));
            if ($relPath === '' || isset($seenPaths[$relPath])) {
                continue;
            }

            $seenPaths[$relPath] = true;
            $tahun = $minit->tahun_minit ? ' (' . $minit->tahun_minit . ')' : '';
            $items[] = [
                'tajuk'     => 'Minit Mesyuarat' . $tahun,
                'path'      => $relPath,
                'nama_fail' => basename($relPath),
            ];
        }

        return $items;
    }

    private function resolveExistingPath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($clean)) {
                return Storage::disk($disk)->path($clean);
            }
        }

        return is_file($relativePath) ? $relativePath : null;
    }

    private function appendPdfFromString(Fpdi $fpdi, string $pdfBytes): void
    {
        $pageCount = $fpdi->setSourceFile(StreamReader::createByString($pdfBytes));
        $this->importPages($fpdi, $pageCount);
    }

    private function appendPdfFromFile(Fpdi $fpdi, string $filePath): void
    {
        $pageCount = $fpdi->setSourceFile($filePath);
        $this->importPages($fpdi, $pageCount);
    }

    private function importPages(Fpdi $fpdi, int $pageCount): void
    {
        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $tplId = $fpdi->importPage($pageNo);
            $size = $fpdi->getTemplateSize($tplId);
            $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $fpdi->useTemplate($tplId);
        }
    }

    private function renderAttachmentNotePdf(
        Application $application,
        string $tajuk,
        string $namaFail,
        ?string $imageDataUri = null,
        ?string $nota = null
    ): string {
        return Pdf::loadView('pdf.lampiran_dokumen', [
            'application'  => $application,
            'tajuk'        => $tajuk,
            'namaFail'     => $namaFail,
            'imageDataUri' => $imageDataUri,
            'nota'         => $nota,
        ])->setPaper('a4', 'portrait')->output();
    }
}
