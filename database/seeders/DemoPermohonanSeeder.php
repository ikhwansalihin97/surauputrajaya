<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\ApplicationCommittee;
use App\Models\ApplicationDocument;
use App\Models\Masjid;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoPermohonanSeeder extends Seeder
{
    /**
     * Cipta 3 permohonan baharu pendaftaran surau bagi 3 kariah masjid berbeza,
     * masing-masing lengkap dengan AJK dan semua 6 dokumen sokongan PDF.
     *
     * Boleh dijalankan berulang kali: setiap larian akan menjana 3 nombor
     * rujukan baharu (SURAU-DEMO01, SURAU-DEMO02, ...) berstatus PENDING.
     */
    public function run(): void
    {
        if (Masjid::where('is_active', true)->count() < 3) {
            $this->call(MasjidSeeder::class);
        }

        $activeMasjids = Masjid::where('is_active', true)->orderBy('id')->get();
        if ($activeMasjids->isEmpty()) {
            $activeMasjids = Masjid::orderBy('id')->get();
        }

        $presets = [
            [
                'preferred_masjid'       => 'Masjid Putra',
                'nama_surau'             => 'Surau Al-Hidayah Presint 14',
                'kategori_surau'         => 'Surau Komuniti',
                'no_tel_surau'           => '0388894321',
                'alamat_surau'           => 'Jalan P14, Presint 14, 62050 Putrajaya, Wilayah Persekutuan Putrajaya',
                'alamat_surat'           => 'No. 15, Jalan P14B/3, Presint 14, 62050 Putrajaya',
                'kawasan_surau'          => 'Taman Perumahan',
                'jarak_surau_berdekatan' => 1.5,
                'nama_surau_berdekatan'  => 'Surau Al-Munawwarah Presint 14',
                'taraf_tapak'            => 'Dikhaskan',
                'no_lot_geran'           => 'PT 14088 (Rezab Surau Presint 14)',
                'jenis_bangunan'         => 'Batu',
                'tingkat_bangunan'       => 'Setingkat',
                'tahun_didirikan'        => 2024,
                'jumlah_perbelanjaan'    => 185000.00,
                'penduduk_lelaki'        => 620,
                'penduduk_perempuan'     => 580,
                'slug'                   => 'p14',
                'ajk'                    => [
                    ['nama' => 'Haji Roslan bin Abdul Rahman', 'jawatan' => 'Pengerusi',          'alamat' => 'No. 8, Jalan P14B/1, Presint 14, Putrajaya',  'is_applicant' => false],
                    ['nama' => 'Encik Hafizuddin bin Zainal',  'jawatan' => 'Setiausaha',         'alamat' => 'No. 15, Jalan P14B/3, Presint 14, Putrajaya', 'is_applicant' => true],
                    ['nama' => 'Puan Nurul Huda binti Ismail', 'jawatan' => 'Bendahari',          'alamat' => 'No. 22, Jalan P14C/2, Presint 14, Putrajaya', 'is_applicant' => false],
                    ['nama' => 'Encik Azman bin Salleh',       'jawatan' => 'Timbalan Pengerusi', 'alamat' => 'No. 4, Jalan P14A/5, Presint 14, Putrajaya',  'is_applicant' => false],
                    ['nama' => 'Encik Faizal bin Hashim',      'jawatan' => 'AJK',                'alamat' => 'No. 19, Jalan P14D/1, Presint 14, Putrajaya', 'is_applicant' => false],
                ],
            ],
            [
                'preferred_masjid'       => 'Masjid Tuanku Mizan Zainal Abidin',
                'nama_surau'             => 'Surau Ar-Rahman Presint 3',
                'kategori_surau'         => 'Surau Jumaat',
                'no_tel_surau'           => '0388872190',
                'alamat_surau'           => 'Kompleks Fasa 2, Presint 3, 62100 Putrajaya, Wilayah Persekutuan Putrajaya',
                'alamat_surat'           => 'Blok B-02-04, Kuarters Presint 3, 62100 Putrajaya',
                'kawasan_surau'          => 'Rumah Pangsa/Flat',
                'jarak_surau_berdekatan' => 2.1,
                'nama_surau_berdekatan'  => 'Surau Al-Iman Presint 4',
                'taraf_tapak'            => 'Kebenaran',
                'no_lot_geran'           => 'PT 3021 (Bangunan Gunasama Presint 3)',
                'jenis_bangunan'         => 'Batu',
                'tingkat_bangunan'       => 'Dua Tingkat',
                'tahun_didirikan'        => 2023,
                'jumlah_perbelanjaan'    => 260000.00,
                'penduduk_lelaki'        => 840,
                'penduduk_perempuan'     => 790,
                'slug'                   => 'p3',
                'ajk'                    => [
                    ['nama' => 'Dato\' Haji Kamaluddin bin Musa', 'jawatan' => 'Pengerusi',          'alamat' => 'No. 3, Jalan P3A/2, Presint 3, Putrajaya',  'is_applicant' => false],
                    ['nama' => 'Encik Syafiq Aiman bin Razak',    'jawatan' => 'Setiausaha',         'alamat' => 'Blok B-02-04, Presint 3, Putrajaya',        'is_applicant' => true],
                    ['nama' => 'Puan Zaleha binti Othman',        'jawatan' => 'Bendahari',          'alamat' => 'Blok A-05-01, Presint 3, Putrajaya',        'is_applicant' => false],
                    ['nama' => 'Encik Ridzuan bin Mahmud',        'jawatan' => 'Timbalan Pengerusi', 'alamat' => 'No. 11, Jalan P3B/1, Presint 3, Putrajaya', 'is_applicant' => false],
                    ['nama' => 'Encik Khairul Anuar bin Yusof',   'jawatan' => 'AJK',                'alamat' => 'Blok C-01-08, Presint 3, Putrajaya',        'is_applicant' => false],
                ],
            ],
            [
                'preferred_masjid'       => 'Masjid Mahmoodiah',
                'nama_surau'             => 'Surau As-Sakinah Presint 18',
                'kategori_surau'         => 'Surau Komuniti',
                'no_tel_surau'           => '0388816450',
                'alamat_surau'           => 'Jalan P18R/1, Presint 18, 62150 Putrajaya, Wilayah Persekutuan Putrajaya',
                'alamat_surat'           => 'No. 27, Jalan P18C/4, Presint 18, 62150 Putrajaya',
                'kawasan_surau'          => 'Taman Perumahan',
                'jarak_surau_berdekatan' => 1.8,
                'nama_surau_berdekatan'  => 'Surau Al-Falah Presint 18',
                'taraf_tapak'            => 'Diwakafkan',
                'no_lot_geran'           => 'LOT 18045 (Tapak Surau P18)',
                'jenis_bangunan'         => 'Campuran',
                'tingkat_bangunan'       => 'Setingkat',
                'tahun_didirikan'        => 2025,
                'jumlah_perbelanjaan'    => 145000.00,
                'penduduk_lelaki'        => 490,
                'penduduk_perempuan'     => 510,
                'slug'                   => 'p18',
                'ajk'                    => [
                    ['nama' => 'Haji Zulkifli bin Ahmad',      'jawatan' => 'Pengerusi',          'alamat' => 'No. 12, Jalan P18C/1, Presint 18, Putrajaya', 'is_applicant' => false],
                    ['nama' => 'Encik Amirul Hakim bin Halim', 'jawatan' => 'Setiausaha',         'alamat' => 'No. 27, Jalan P18C/4, Presint 18, Putrajaya', 'is_applicant' => true],
                    ['nama' => 'Puan Siti Aishah binti Karim', 'jawatan' => 'Bendahari',          'alamat' => 'No. 9, Jalan P18R/3, Presint 18, Putrajaya',  'is_applicant' => false],
                    ['nama' => 'Encik Nordin bin Kassim',      'jawatan' => 'Timbalan Pengerusi', 'alamat' => 'No. 33, Jalan P18A/2, Presint 18, Putrajaya', 'is_applicant' => false],
                    ['nama' => 'Encik Luqman bin Idris',       'jawatan' => 'AJK',                'alamat' => 'No. 6, Jalan P18D/6, Presint 18, Putrajaya',  'is_applicant' => false],
                ],
            ],
        ];

        $usedMasjidIds = [];
        $createdSummary = [];

        foreach ($presets as $idx => $preset) {
            $masjid = $activeMasjids->first(
                fn ($m) => $m->nama_masjid === $preset['preferred_masjid'] && !in_array($m->id, $usedMasjidIds, true)
            ) ?? $activeMasjids->first(
                fn ($m) => !in_array($m->id, $usedMasjidIds, true)
            ) ?? $activeMasjids->first();

            if ($masjid) {
                $usedMasjidIds[] = $masjid->id;
            }

            $application = $this->createDemoApplication($preset, $masjid, $idx);
            $createdSummary[] = $application;
        }

        if ($this->command) {
            $this->command->info('3 permohonan demo bagi 3 kariah berbeza berjaya dicipta:');
            foreach ($createdSummary as $app) {
                $this->command->line("  - [{$app->reference_no}] {$app->nama_surau} | Kariah: {$app->kariah_masjid} | Pemohon: {$app->pemohon_email} | Status: {$app->status} (6 dokumen PDF)");
            }
        }
    }

    private function createDemoApplication(array $preset, Masjid $masjid, int $presetIndex): Application
    {
        $seq = 1;
        do {
            $suffix = str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
            $refNo  = 'SURAU-DEMO' . $suffix;
            $exists = Application::withDrafts()->where('reference_no', $refNo)->exists();
            if ($exists) {
                $seq++;
            }
        } while ($exists);

        // Jika nama surau telah wujud daripada larian terdahulu, tambah penanda kitaran agar unik untuk demo.
        $existingSameNameCount = Application::withDrafts()
            ->where('nama_surau', 'like', $preset['nama_surau'] . '%')
            ->count();
        $namaSurau = $existingSameNameCount === 0
            ? $preset['nama_surau']
            : "{$preset['nama_surau']} (Demo {$seq})";

        $icPrefixBase = 75 + $presetIndex;
        $seqSuffix    = str_pad((string) $seq, 2, '0', STR_PAD_LEFT);

        $ajkList = [];
        foreach ($preset['ajk'] as $i => $ajk) {
            $roleTag = strtolower(str_replace(' ', '', $ajk['jawatan']));
            $ajkList[] = [
                'nama'         => $ajk['nama'],
                'ic_no'        => sprintf('%02d0%d14105%d%s', $icPrefixBase + $i, ($i + 2) % 9 + 1, $i + 1, $seqSuffix),
                'jawatan'      => $ajk['jawatan'],
                'alamat'       => $ajk['alamat'],
                'no_tel'       => sprintf('01%d%d890%d%s', ($i + 2), ($presetIndex + 3), $i + 1, $seqSuffix),
                'email'        => "{$roleTag}.{$preset['slug']}.demo{$seqSuffix}@surau.test",
                'is_applicant' => $ajk['is_applicant'],
            ];
        }

        $pemohon = collect($ajkList)->firstWhere('is_applicant', true) ?? $ajkList[1];

        return DB::transaction(function () use ($refNo, $namaSurau, $preset, $masjid, $ajkList, $pemohon) {
            $app = Application::create([
                'reference_no'            => $refNo,
                'jenis'                   => 'BARU',
                'nama_surau'              => $namaSurau,
                'kategori_surau'          => $preset['kategori_surau'],
                'masjid_id'               => $masjid->id,
                'kariah_masjid'           => $masjid->nama_masjid,
                'no_tel_surau'            => $preset['no_tel_surau'],
                'alamat_surau'            => $preset['alamat_surau'],
                'alamat_surat'            => $preset['alamat_surat'],
                'kawasan_surau'           => $preset['kawasan_surau'],
                'kawasan_lain'            => null,
                'jarak_surau_berdekatan'  => $preset['jarak_surau_berdekatan'],
                'nama_surau_berdekatan'   => $preset['nama_surau_berdekatan'],
                'taraf_tapak'             => $preset['taraf_tapak'],
                'no_lot_geran'            => $preset['no_lot_geran'],
                'jenis_bangunan'          => $preset['jenis_bangunan'],
                'tingkat_bangunan'        => $preset['tingkat_bangunan'],
                'tahun_didirikan'         => $preset['tahun_didirikan'],
                'jumlah_perbelanjaan'     => $preset['jumlah_perbelanjaan'],
                'nama_bank'               => null,
                'no_akaun_bank'           => null,
                'alamat_bank'             => null,
                'penama_akaun'            => null,
                'penduduk_lelaki'         => $preset['penduduk_lelaki'],
                'penduduk_perempuan'      => $preset['penduduk_perempuan'],
                'kelas_pengajian_sebulan' => 8,
                'ceramah_sebulan'         => 4,
                'kelas_kanak_sebulan'     => 12,
                'sumber_kewangan'         => [
                    'Kutipan Derma Jumaat & Harian',
                    'Sumbangan Bulanan Penduduk Kariah',
                    'Sumbangan Korporat & Majlis Agama',
                ],
                'pemohon_nama'            => $pemohon['nama'],
                'pemohon_jawatan'         => $pemohon['jawatan'],
                'pemohon_ic'              => $pemohon['ic_no'],
                'pemohon_email'           => $pemohon['email'],
                'pemohon_tel'             => $pemohon['no_tel'],
                'status'                  => 'PENDING',
                'submitted_at'            => now(),
            ]);

            foreach ($ajkList as $ajk) {
                ApplicationCommittee::create([
                    'application_id' => $app->id,
                    'nama'           => $ajk['nama'],
                    'ic_no'          => $ajk['ic_no'],
                    'jawatan'        => $ajk['jawatan'],
                    'alamat'         => $ajk['alamat'],
                    'no_tel'         => $ajk['no_tel'],
                    'email'          => $ajk['email'],
                    'is_applicant'   => $ajk['is_applicant'],
                ]);
            }

            // 1. Jana PDF Salinan Senarai AJK daripada templat rasmi sistem
            $app->load('committees');
            $senaraiAjkPath = 'dokumen_surau/senarai_ajk_' . strtolower($app->reference_no) . '.pdf';
            $senaraiAjkPdf  = Pdf::loadView('pdf.senarai_ajk', ['application' => $app]);
            Storage::disk('public')->put($senaraiAjkPath, $senaraiAjkPdf->output());

            ApplicationDocument::create([
                'application_id' => $app->id,
                'jenis_dokumen'  => 'SALINAN_SENARAI_AJK',
                'fail_path'      => $senaraiAjkPath,
                'fail_nama_asal' => 'Senarai_AJK_' . $app->reference_no . '.pdf',
            ]);

            // 2. Jana 5 dokumen sokongan PDF demo
            $refSlug    = strtolower($app->reference_no);
            $pengerusi  = $ajkList[0];
            $setiausaha = $ajkList[1];
            $bendahari  = $ajkList[2];

            $dokumenDemo = [
                [
                    'jenis'    => 'MINIT_MESYUARAT',
                    'path'     => "dokumen_surau/minit_mesyuarat_{$refSlug}.pdf",
                    'namaAsal' => "Minit_Mesyuarat_Penubuhan_{$app->reference_no}.pdf",
                    'html'     => $this->buildMinitHtml($app, $ajkList),
                ],
                [
                    'jenis'    => 'IC_PENGERUSI',
                    'path'     => "dokumen_surau/ic_pengerusi_{$refSlug}.pdf",
                    'namaAsal' => "Salinan_IC_Pengerusi_{$app->reference_no}.pdf",
                    'html'     => $this->buildIcHtml('PENGERUSI', $pengerusi, $app),
                ],
                [
                    'jenis'    => 'IC_SETIAUSAHA',
                    'path'     => "dokumen_surau/ic_setiausaha_{$refSlug}.pdf",
                    'namaAsal' => "Salinan_IC_Setiausaha_{$app->reference_no}.pdf",
                    'html'     => $this->buildIcHtml('SETIAUSAHA', $setiausaha, $app),
                ],
                [
                    'jenis'    => 'IC_BENDAHARI',
                    'path'     => "dokumen_surau/ic_bendahari_{$refSlug}.pdf",
                    'namaAsal' => "Salinan_IC_Bendahari_{$app->reference_no}.pdf",
                    'html'     => $this->buildIcHtml('BENDAHARI', $bendahari, $app),
                ],
                [
                    'jenis'    => 'PENGESAHAN_KIBLAT',
                    'path'     => "dokumen_surau/pengesahan_kiblat_{$refSlug}.pdf",
                    'namaAsal' => "Sijil_Pengesahan_Arah_Kiblat_{$app->reference_no}.pdf",
                    'html'     => $this->buildKiblatHtml($app),
                ],
            ];

            foreach ($dokumenDemo as $doc) {
                $pdf = Pdf::loadHTML($doc['html']);
                Storage::disk('public')->put($doc['path'], $pdf->output());

                ApplicationDocument::create([
                    'application_id' => $app->id,
                    'jenis_dokumen'  => $doc['jenis'],
                    'fail_path'      => $doc['path'],
                    'fail_nama_asal' => $doc['namaAsal'],
                ]);
            }

            return $app;
        });
    }

    private function buildIcHtml(string $jawatanLabel, array $ajk, Application $app): string
    {
        $nama   = e($ajk['nama']);
        $ic     = e($ajk['ic_no']);
        $alamat = e($ajk['alamat']);
        $surau  = e($app->nama_surau);
        $ref    = e($app->reference_no);

        return <<<HTML
        <!DOCTYPE html>
        <html lang="ms">
        <head>
            <meta charset="utf-8">
            <style>
                body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; padding: 24px; }
                .banner { background: #fff3cd; border: 1px solid #ffe69c; padding: 8px 12px; margin-bottom: 20px; font-size: 11px; }
                .card { border: 2px solid #0d6efd; border-radius: 8px; padding: 18px; width: 88%; margin: 0 auto; background: #f8fbff; }
                .card-title { font-weight: bold; color: #0a58ca; font-size: 14px; border-bottom: 1px solid #cfe2ff; padding-bottom: 6px; margin-bottom: 12px; }
                table { width: 100%; border-collapse: collapse; }
                td { padding: 5px 4px; vertical-align: top; }
                .lbl { width: 35%; font-weight: bold; color: #555; }
                .footer { margin-top: 24px; font-size: 10px; color: #666; text-align: center; }
            </style>
        </head>
        <body>
            <div class="banner"><strong>DOKUMEN CONTOH DEMO:</strong> Salinan Kad Pengenalan {$jawatanLabel} bagi permohonan {$ref} ({$surau}).</div>
            <div class="card">
                <div class="card-title">SALINAN KAD PENGENALAN (MYKAD) - {$jawatanLabel}</div>
                <table>
                    <tr><td class="lbl">No. Kad Pengenalan</td><td>: <strong>{$ic}</strong></td></tr>
                    <tr><td class="lbl">Nama Penuh</td><td>: {$nama}</td></tr>
                    <tr><td class="lbl">Jawatan Surau</td><td>: {$jawatanLabel}</td></tr>
                    <tr><td class="lbl">Alamat Kediaman</td><td>: {$alamat}</td></tr>
                    <tr><td class="lbl">Warganegara</td><td>: WARGANEGARA MALAYSIA</td></tr>
                </table>
            </div>
            <div class="footer">Kegunaan Rasmi Pendaftaran Surau Putrajaya - Untuk Semakan Pentadbir Masjid &amp; JAWI</div>
        </body>
        </html>
        HTML;
    }

    private function buildMinitHtml(Application $app, array $ajkList): string
    {
        $surau          = e($app->nama_surau);
        $masjid         = e($app->kariah_masjid);
        $ref            = e($app->reference_no);
        $tarikh         = now()->subDays(7)->format('d/m/Y');
        $setiausahaNama = e($ajkList[1]['nama']);

        $rows = '';
        foreach ($ajkList as $i => $ajk) {
            $bil = $i + 1;
            $rows .= '<tr><td>' . $bil . '</td><td>' . e($ajk['nama']) . '</td><td>' . e($ajk['ic_no']) . '</td><td>' . e($ajk['jawatan']) . '</td></tr>';
        }

        return <<<HTML
        <!DOCTYPE html>
        <html lang="ms">
        <head>
            <meta charset="utf-8">
            <style>
                body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; padding: 24px; line-height: 1.5; }
                h2 { text-align: center; font-size: 15px; margin-bottom: 4px; text-transform: uppercase; }
                h3 { text-align: center; font-size: 12px; color: #555; margin-top: 0; margin-bottom: 18px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #999; padding: 6px 8px; font-size: 11px; text-align: left; }
                th { background: #e9ecef; }
            </style>
        </head>
        <body>
            <h2>Minit Mesyuarat Penubuhan &amp; Pelantikan Jawatankuasa</h2>
            <h3>{$surau} (Kariah {$masjid}) | Rujukan: {$ref}</h3>
            <p><strong>Tarikh:</strong> {$tarikh} &nbsp;&nbsp; <strong>Masa:</strong> 8:30 Malam &nbsp;&nbsp; <strong>Tempat:</strong> Ruang Solat {$surau}</p>
            <p><strong>1. Ucapan Pengerusi Sementara:</strong> Mesyuarat dimulakan dengan bacaan Ummul Kitab dan penerangan mengenai keperluan pendaftaran rasmi surau di bawah seliaan Jabatan Agama Islam Wilayah Persekutuan (JAWI) Putrajaya.</p>
            <p><strong>2. Persetujuan Pendaftaran &amp; Pelantikan Jawatankuasa:</strong> Ahli kariah yang hadir sebulat suara bersetuju untuk mendaftarkan {$surau} di bawah kariah {$masjid} dan melantik jawatankuasa berikut:</p>
            <table>
                <thead><tr><th>Bil</th><th>Nama</th><th>No. K/P</th><th>Jawatan</th></tr></thead>
                <tbody>{$rows}</tbody>
            </table>
            <p style="margin-top: 14px;"><strong>3. Penutup:</strong> Mesyuarat ditangguhkan pada jam 10:00 malam dengan tasbih kaffarah.</p>
            <p style="margin-top: 28px;">Disediakan oleh:<br><strong>{$setiausahaNama}</strong><br>Setiausaha {$surau}</p>
        </body>
        </html>
        HTML;
    }

    private function buildKiblatHtml(Application $app): string
    {
        $surau  = e($app->nama_surau);
        $alamat = e($app->alamat_surau);
        $ref    = e($app->reference_no);
        $tarikh = now()->subDays(14)->format('d/m/Y');

        return <<<HTML
        <!DOCTYPE html>
        <html lang="ms">
        <head>
            <meta charset="utf-8">
            <style>
                body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; padding: 28px; line-height: 1.6; }
                .box { border: 2px solid #198754; padding: 22px; border-radius: 6px; }
                .hdr { text-align: center; border-bottom: 2px solid #198754; padding-bottom: 10px; margin-bottom: 18px; }
                .hdr h2 { margin: 0; font-size: 15px; color: #146c43; }
                .hdr p { margin: 4px 0 0; font-size: 11px; color: #555; }
                .meta { background: #f8f9fa; padding: 10px 14px; border-left: 4px solid #198754; margin: 14px 0; }
            </style>
        </head>
        <body>
            <div class="box">
                <div class="hdr">
                    <h2>PENGESAHAN PENENTUAN ARAH KIBLAT</h2>
                    <p>Jabatan Agama Islam Wilayah Persekutuan (JAWI) / Jabatan Mufti Wilayah Persekutuan</p>
                </div>
                <p>Adalah dengan ini disahkan bahawa pengukuran dan penentuan arah kiblat telah dijalankan di lokasi berikut:</p>
                <div class="meta">
                    <strong>Nama Premis:</strong> {$surau}<br>
                    <strong>Alamat:</strong> {$alamat}<br>
                    <strong>No. Rujukan Permohonan:</strong> {$ref}<br>
                    <strong>Tarikh Pengukuran:</strong> {$tarikh}<br>
                    <strong>Azimut Kiblat Disahkan:</strong> 292&deg; 35&prime; 18&Prime; (Barat Laut)
                </div>
                <p>Arah kiblat di ruang solat utama telah ditandakan dengan tepat dan diperakukan sah untuk kegunaan solat berjemaah.</p>
                <p style="margin-top: 28px;">Disahkan secara rasmi untuk tujuan demonstrasi sistem.<br><strong>Unit Falak &amp; Pengurusan Masjid</strong></p>
            </div>
        </body>
        </html>
        HTML;
    }
}
