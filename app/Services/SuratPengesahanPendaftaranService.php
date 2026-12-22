<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Tetapan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Penjana rasmi Surat Pengesahan Pendaftaran Surau (Permohonan Baharu Diluluskan JAWI).
 *
 * Ruj. Kami dijana atomik daripada Tetapan Surat (/admin/jawi/tetapan-surat) dan dikunci sekali
 * sahaja pada rekod permohonan bersama tarikh kelulusan serta pegawai penandatangan supaya
 * setiap cetakan semula kekal konsisten.
 */
class SuratPengesahanPendaftaranService
{
    public const PLACEHOLDERS = [
        '{NAMA_SURAU}'            => 'Nama rasmi surau',
        '{ALAMAT_SURAU}'          => 'Alamat lengkap surau (sebaris)',
        '{KARIAH_MASJID}'         => 'Nama masjid kariah yang ditetapkan JAWI',
        '{NO_PENDAFTARAN}'        => 'No. Pendaftaran / No. Rujukan JAWI (diisi di Fasa 3)',
        '{NO_RUJUKAN_PERMOHONAN}' => 'No. Rujukan permohonan (cth. SURAU-XXXXXX)',
        '{TARIKH_LULUS}'          => 'Tarikh kelulusan permohonan (Bahasa Melayu)',
        '{NAMA_PEMOHON}'          => 'Nama pemohon utama',
    ];

    public function __construct(
        private readonly SuratPentauliahanService $pentauliahanService
    ) {
    }

    /**
     * Kunci No. Rujukan Surat (Ruj. Kami), tarikh kelulusan & penandatangan sekali sahaja pada permohonan.
     */
    public function pastikanMaklumat(Application $application, ?User $pegawai = null): Application
    {
        $application->loadMissing(['zonConfirmation', 'surau']);
        $pengesahanAkhir = $application->zonConfirmation;
        $tarikhLulus = $pengesahanAkhir?->confirmed_at?->toDateString();

        $kemaskini = [];

        if (!$application->surat_pendaftaran_no_rujukan) {
            $kemaskini['surat_pendaftaran_no_rujukan'] = Tetapan::noRujukanSeterusnya();
        }

        if ($tarikhLulus && $application->surat_pendaftaran_tarikh?->toDateString() !== $tarikhLulus) {
            $kemaskini['surat_pendaftaran_tarikh'] = $tarikhLulus;
        } elseif (!$application->surat_pendaftaran_tarikh) {
            $kemaskini['surat_pendaftaran_tarikh'] = ($pengesahanAkhir?->confirmed_at ?? now())->toDateString();
        }

        if (!$application->surat_pendaftaran_ditandatangani_oleh) {
            $penandatanganId = $pegawai?->id ?? $pengesahanAkhir?->confirmed_by;
            if ($penandatanganId) {
                $kemaskini['surat_pendaftaran_ditandatangani_oleh'] = $penandatanganId;
            }
        }

        if (!empty($kemaskini)) {
            $application->update($kemaskini);
            $application->refresh();
        }

        return $application;
    }

    /**
     * Jana PDF rasmi Surat Pengesahan Pendaftaran bagi permohonan baharu yang telah diluluskan.
     */
    public function pdf(Application $application, ?User $pegawai = null)
    {
        abort_unless(
            $application->bolehCetakSuratPendaftaran(),
            404,
            'Surat Pengesahan Pendaftaran hanya tersedia bagi permohonan pendaftaran baharu yang telah diluluskan oleh JAWI.'
        );

        $application = $this->pastikanMaklumat($application, $pegawai)
            ->load(['masjid', 'surau.masjid', 'zonConfirmation', 'penandatanganSuratPendaftaran']);

        $tarikhSurat = $application->zonConfirmation?->confirmed_at?->copy()
            ?? $application->surat_pendaftaran_tarikh?->copy()
            ?? now();

        $surau = $application->surau;
        $namaSurau = $surau?->nama_surau ?: $application->nama_surau;
        $alamatMentah = (string) ($surau?->alamat_surau ?: $application->alamat_surau ?: $application->alamat_surat);
        $alamatBaris = self::formatAlamatTigaBaris($alamatMentah);
        $alamatSebaris = implode(', ', $alamatBaris);

        $kariahMasjid = $surau?->masjid?->nama_masjid
            ?? $application->masjid?->nama_masjid
            ?? $application->kariah_masjid
            ?? '-';

        $noPendaftaran = trim((string) ($surau?->no_rujukan_jawi ?: $application->reference_no));
        $penandatangan = $application->penandatanganSuratPendaftaran ?? $pegawai;

        $nilai = [
            '{NAMA_SURAU}'            => $namaSurau,
            '{ALAMAT_SURAU}'          => $alamatSebaris ?: '-',
            '{KARIAH_MASJID}'         => $kariahMasjid,
            '{NO_PENDAFTARAN}'        => $noPendaftaran,
            '{NO_RUJUKAN_PERMOHONAN}' => (string) $application->reference_no,
            '{TARIKH_LULUS}'          => $tarikhSurat->copy()->locale('ms')->translatedFormat('j F Y'),
            '{NAMA_PEMOHON}'          => (string) ($application->pemohon_nama ?: '-'),
        ];

        $data = $this->binaDataView(
            rujKami: (string) $application->surat_pendaftaran_no_rujukan,
            tarikhSurat: $tarikhSurat,
            nilaiPlaceholder: $nilai,
            penandatangan: $penandatangan,
            namaSurau: $namaSurau,
            alamatSurauBaris: $alamatBaris,
            namaMasjid: $surau?->masjid?->nama_masjid ?? $application->masjid?->nama_masjid,
            alamatMasjid: (string) ($surau?->masjid?->alamat ?? $application->masjid?->alamat ?? ''),
            adalahPratonton: false
        );

        return $this->janaPdf($data, (string) $application->surat_pendaftaran_no_rujukan);
    }

    /**
     * Jana PDF pratonton contoh terus daripada Tetapan Surat tanpa menaikkan nombor turutan.
     */
    public function pdfPratonton(?User $pegawai = null)
    {
        $tarikhSurat = now();
        $fail = trim((string) Tetapan::ambil('surat.no_rujukan_fail'));
        $bil = max(1, (int) Tetapan::ambil('surat.bil_seterusnya', '1'));
        $rujKamiContoh = "{$fail} ({$bil})";

        $namaSurau = 'Surau Al-Ikhlas Presint 9';
        $alamatBaris = self::formatAlamatTigaBaris('No. 12, Jalan P9B, Presint 9, 62250 Putrajaya');
        $alamatSebaris = implode(', ', $alamatBaris);

        $nilai = [
            '{NAMA_SURAU}'            => $namaSurau,
            '{ALAMAT_SURAU}'          => $alamatSebaris,
            '{KARIAH_MASJID}'         => 'Masjid Putra, Putrajaya',
            '{NO_PENDAFTARAN}'        => 'JAWI.P/SURAU/2026/001',
            '{NO_RUJUKAN_PERMOHONAN}' => 'SURAU-CONTOH',
            '{TARIKH_LULUS}'          => $tarikhSurat->copy()->locale('ms')->translatedFormat('j F Y'),
            '{NAMA_PEMOHON}'          => 'Ahmad bin Abdullah',
        ];

        $data = $this->binaDataView(
            rujKami: $rujKamiContoh,
            tarikhSurat: $tarikhSurat,
            nilaiPlaceholder: $nilai,
            penandatangan: $pegawai,
            namaSurau: $namaSurau,
            alamatSurauBaris: $alamatBaris,
            namaMasjid: 'Masjid Putra',
            alamatMasjid: "Persiaran Persekutuan, Presint 1\n62502 Putrajaya",
            adalahPratonton: true
        );

        return $this->janaPdf($data, $rujKamiContoh);
    }

    private function janaPdf(array $data, string $rujKami)
    {
        $pdf = Pdf::loadView('pdf.surat-pengesahan-pendaftaran', $data)->setPaper('a4');

        // No. rujukan di penjuru kanan atas bagi halaman ke-2 dan seterusnya (seragam dengan Surat Pentauliahan AJK)
        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_script(function ($halaman, $jumlah, $canvas, $fontMetrics) use ($rujKami) {
            if ($halaman > 1) {
                $font = $fontMetrics->getFont('Helvetica');
                $lebar = $fontMetrics->getTextWidth($rujKami, $font, 10);
                $canvas->text($canvas->get_width() - 60 - $lebar, 34, $rujKami, $font, 10.5, [0, 0, 0]);
            }
        });

        return $pdf;
    }

    public function namaFail(Application $application): string
    {
        $bahagian = 'Surat-Pengesahan-Pendaftaran-' . ($application->surau?->nama_surau ?: $application->nama_surau) . '-' . $application->reference_no;

        return trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $bahagian), '-') . '.pdf';
    }

    private function binaDataView(
        string $rujKami,
        Carbon $tarikhSurat,
        array $nilaiPlaceholder,
        ?User $penandatangan,
        string $namaSurau,
        array $alamatSurauBaris,
        ?string $namaMasjid,
        string $alamatMasjid,
        bool $adalahPratonton
    ): array {
        $penerimaMentah = trim((string) Tetapan::ambil('surat_pendaftaran.penerima'));
        $tajukMentah = trim((string) Tetapan::ambil('surat_pendaftaran.tajuk'));
        $kandunganMentah = trim((string) Tetapan::ambil('surat_pendaftaran.kandungan'));

        // Bagi blok penerima, {ALAMAT_SURAU} dipaparkan mengikut baris alamat asal supaya kemas seperti Surat Pentauliahan AJK
        $nilaiPenerima = $nilaiPlaceholder;
        if (!empty($alamatSurauBaris)) {
            $nilaiPenerima['{ALAMAT_SURAU}'] = implode("\n", $alamatSurauBaris);
        }

        $penerimaBaris = collect(preg_split('/\r\n|\r|\n/', strtr($penerimaMentah, $nilaiPenerima)))
            ->map(fn ($l) => trim($l))
            ->filter()
            ->values()
            ->all();

        $tajukSurat = mb_strtoupper(strtr($tajukMentah, $nilaiPlaceholder));
        $kandunganHtml = $this->renderKandunganHtml($kandunganMentah, $nilaiPlaceholder);
        $salinan = $this->binaSalinanKepada($namaSurau, $alamatSurauBaris, $namaMasjid, $alamatMasjid);

        return [
            'rujKami'         => $rujKami,
            'tarikhMasihi'    => $tarikhSurat->copy()->locale('ms')->translatedFormat('j F Y'),
            'tarikhHijri'     => $this->pentauliahanService->tarikhHijri($tarikhSurat),
            'penerimaBaris'   => $penerimaBaris,
            'tajukSurat'      => $tajukSurat,
            'kandunganHtml'   => $kandunganHtml,
            'salinan'         => $salinan,
            'slogan1'         => trim((string) Tetapan::ambil('surat.slogan_1')),
            'slogan2'         => trim((string) Tetapan::ambil('surat.slogan_2')),
            'penutupTtd'      => trim((string) Tetapan::ambil('surat.penutup_tandatangan')),
            'kepalaSurat'     => $this->gambar(Tetapan::ambil('surat.kepala_surat_path'), 'public'),
            'jata'            => $this->gambar(public_path('images/jata-negara.png')),
            'logo'            => $this->gambar(public_path('images/surat/logo-jawi.png')),
            'tulisanJawi'     => $this->gambar(public_path('images/surat/tulisan-jawi.png')),
            'penandatangan'   => $penandatangan,
            'tandatangan'     => $this->gambar($penandatangan?->tandatangan_path, 'local'),
            'blok'            => $this->pentauliahanService->blokTandatangan($penandatangan),
            'adalahPratonton' => $adalahPratonton,
        ];
    }

    /**
     * Sanitasi HTML daripada editor teks terkawal (hanya benarkan tag format surat rasmi selamat
     * tanpa sebarang atribut/gaya luaran supaya selamat dan tidak merosakkan susun atur DomPDF).
     */
    public static function sanitasiKandunganHtml(string $mentah): string
    {
        $teks = trim($mentah);
        if ($teks === '') {
            return '';
        }

        // Keserasian data teks biasa (tanpa tag HTML): tukar kepada perenggan <p> bersih
        if (!preg_match('/<\s*\/?\s*(p|div|br|strong|b|em|i|u|ol|ul|li|span|script|style)\b/i', $teks)) {
            $perenggan = collect(preg_split('/\R\s*\R/', $teks) ?: [])
                ->map(function ($blok) {
                    $b = trim((string) $blok);
                    if ($b === '') {
                        return null;
                    }
                    $html = nl2br(e($b), false);
                    $html = str_replace('{NO_PENDAFTARAN}', '<strong>{NO_PENDAFTARAN}</strong>', $html);

                    return '<p>' . $html . '</p>';
                })
                ->filter()
                ->implode('');

            return $perenggan;
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="__root__">' . $teks . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__root__');
        if (!$root) {
            return '';
        }

        $hasil = '';
        $penimbalSebaris = '';

        $flushSebaris = function () use (&$hasil, &$penimbalSebaris) {
            $bersih = trim($penimbalSebaris);
            if ($bersih !== '' && trim(strip_tags($bersih)) !== '') {
                $hasil .= '<p>' . $bersih . '</p>';
            }
            $penimbalSebaris = '';
        };

        foreach ($root->childNodes as $anak) {
            $nama = strtolower($anak->nodeName);
            if (in_array($nama, ['p', 'div', 'ol', 'ul'], true)) {
                $flushSebaris();
                $hasil .= self::bersihNodHtml($anak);
            } else {
                $penimbalSebaris .= self::bersihNodHtml($anak);
            }
        }
        $flushSebaris();

        return trim($hasil);
    }

    private static function bersihNodHtml(\DOMNode $nod): string
    {
        if ($nod->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars($nod->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        if ($nod->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($nod->nodeName);

        // Buang terus nod berbahaya atau tidak dibenarkan dalam surat rasmi
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form', 'input', 'button', 'textarea', 'select', 'img', 'link', 'meta'], true)) {
            return '';
        }

        if ($tag === 'br') {
            return '<br>';
        }

        $dalam = '';
        foreach ($nod->childNodes as $anak) {
            $dalam .= self::bersihNodHtml($anak);
        }

        // Normalisasi tag setara
        $peta = [
            'b'   => 'strong',
            'i'   => 'em',
            'div' => 'p',
        ];
        $tagAkhir = $peta[$tag] ?? $tag;

        if (in_array($tagAkhir, ['p', 'li'], true)) {
            $teksSahaja = trim(str_replace("\xC2\xA0", ' ', strip_tags($dalam)));
            if ($teksSahaja === '') {
                return '';
            }

            return "<{$tagAkhir}>{$dalam}</{$tagAkhir}>";
        }

        if (in_array($tagAkhir, ['ol', 'ul'], true)) {
            if (trim($dalam) === '') {
                return '';
            }

            return "<{$tagAkhir}>{$dalam}</{$tagAkhir}>";
        }

        if (in_array($tagAkhir, ['strong', 'em', 'u'], true)) {
            if ($dalam === '') {
                return '';
            }

            return "<{$tagAkhir}>{$dalam}</{$tagAkhir}>";
        }

        // Tag lain (cth. span, font, h1-h6 dari MS Word): buang pembungkus tetapi kekalkan teks bersih di dalam
        return $dalam;
    }

    private function renderKandunganHtml(string $kandunganMentah, array $nilaiPlaceholder): string
    {
        $htmlBersih = self::sanitasiKandunganHtml($kandunganMentah);

        $nilaiEscaped = [];
        foreach ($nilaiPlaceholder as $kunci => $val) {
            $nilaiEscaped[$kunci] = e($val);
        }

        $html = strtr($htmlBersih, $nilaiEscaped);

        // Selaraskan jarak nombor perenggan ("2.    ...") seperti Surat Pentauliahan AJK
        return (string) preg_replace(
            '/<p>\s*(<(?:strong|em|u)>)?(\d+\.)\s+/i',
            '<p>$1$2&nbsp;&nbsp;&nbsp;&nbsp;',
            $html
        );
    }

    private function binaSalinanKepada(string $namaSurau, array $alamatSurauBaris, ?string $namaMasjid, string $alamatMasjid): array
    {
        $blok = [];

        $tambahan = trim((string) Tetapan::ambil('surat_pendaftaran.salinan_kepada', ''));
        if ($tambahan !== '') {
            $blokTambahan = collect(preg_split('/\R\s*\R/', $tambahan))
                ->map(fn ($b) => array_values(array_filter(array_map('trim', preg_split('/\R/', $b)))))
                ->filter()
                ->values()
                ->all();
            $blok = array_merge($blok, $blokTambahan);
        }

        if (Tetapan::ambil('surat_pendaftaran.sk_auto_surau', '0') === '1') {
            $blok[] = array_merge(['Pengerusi', $namaSurau], $alamatSurauBaris);
        }

        if (Tetapan::ambil('surat_pendaftaran.sk_auto_masjid', '1') === '1' && filled($namaMasjid)) {
            $alamatM = self::formatAlamatTigaBaris($alamatMasjid);
            $blok[] = array_merge(['Pengerusi', $namaMasjid], $alamatM);
        }

        return $blok;
    }

    /**
     * Pecahkan alamat kepada maksimum 3 baris yang kemas mengikut koma (,) atau baris baharu,
     * sambil mengekalkan poskod & bandar/negeri bersama di baris terakhir.
     *
     * @return list<string>
     */
    public static function formatAlamatTigaBaris(?string $alamatMentah): array
    {
        $mentah = trim((string) $alamatMentah);
        if ($mentah === '') {
            return [];
        }

        $barisAsal = array_values(array_filter(array_map(
            fn ($l) => trim($l, " \t,"),
            preg_split('/\r\n|\r|\n/', $mentah) ?: []
        )));

        if (count($barisAsal) === 0) {
            return [];
        }

        // Jika pengguna sudah menaip beberapa baris (Enter), hormati susunan hingga 3 baris
        if (count($barisAsal) > 1) {
            if (count($barisAsal) <= 3) {
                return $barisAsal;
            }

            $barisAkhir = array_pop($barisAsal);
            $separuh = (int) ceil(count($barisAsal) / 2);

            return [
                implode(', ', array_slice($barisAsal, 0, $separuh)),
                implode(', ', array_slice($barisAsal, $separuh)),
                $barisAkhir,
            ];
        }

        // Alamat satu baris: pecahkan secara pintar berdasarkan koma (,) ke maksimum 3 baris
        $segmen = array_values(array_filter(array_map(
            fn ($s) => trim($s, " \t"),
            explode(',', $barisAsal[0])
        )));

        if (count($segmen) <= 3) {
            return $segmen;
        }

        // Cari segmen yang mengandungi poskod Malaysia 5 digit untuk dijadikan permulaan baris terakhir
        $idxPoskod = null;
        foreach ($segmen as $i => $s) {
            if ($i > 0 && preg_match('/\b\d{5}\b/', $s)) {
                $idxPoskod = $i;
                break;
            }
        }

        if ($idxPoskod !== null) {
            $baris3 = implode(', ', array_slice($segmen, $idxPoskod));
            $awal = array_slice($segmen, 0, $idxPoskod);
        } else {
            $baris3 = array_pop($segmen);
            $awal = $segmen;
        }

        if (count($awal) === 1) {
            return [$awal[0], $baris3];
        }

        if (count($awal) === 2) {
            return [$awal[0], $awal[1], $baris3];
        }

        $separuh = (int) ceil(count($awal) / 2);

        return [
            implode(', ', array_slice($awal, 0, $separuh)),
            implode(', ', array_slice($awal, $separuh)),
            $baris3,
        ];
    }

    private function gambar(?string $laluan, ?string $disk = null): ?string
    {
        if (!$laluan) {
            return null;
        }

        if ($disk) {
            if (!Storage::disk($disk)->exists($laluan)) {
                return null;
            }
            $penuh = Storage::disk($disk)->path($laluan);
        } else {
            if (!file_exists($laluan)) {
                return null;
            }
            $penuh = $laluan;
        }

        $mime = mime_content_type($penuh) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($penuh));
    }
}
