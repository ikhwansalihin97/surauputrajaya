<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Masjid;
use App\Models\Surau;
use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmSesi;
use App\Models\SurauCommittee;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\SurauKewanganV2Tetapan;
use App\Models\SurauKewanganV2Transaksi;
use App\Models\SurauKewanganV2TutupBulan;
use App\Services\PermohonanPdfBuilder;
use App\Services\SimpleXlsxBuilder;
use App\Services\SuratPentauliahanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Pusat Laporan Bersepadu mengikut peranan pengguna aktif
 * (Admin / JAWI, Masjid, Pentadbir Surau, Bendahari, Pengerusi, Pemeriksa Kira-Kira).
 */
class LaporanController extends Controller
{
    private const PERANAN_SAH = ['admin', 'jawi', 'masjid', 'surau', 'bendahari', 'pengerusi', 'pemeriksa'];

    public function index(Request $request)
    {
        $user = Auth::user();
        $activeRole = $this->resolveActiveRole($user);

        $bahagian = strtolower(trim((string) $request->input('bahagian', '')));

        $data = match ($activeRole) {
            'admin', 'jawi' => $this->dataAdminAtauJawi($request, $activeRole),
            'masjid'        => $this->dataMasjid($request, $user),
            'surau'         => $this->dataSurau($request, $user),
            default         => $this->dataKewanganPeranan($request, $user, $activeRole),
        };

        return view('laporan.index', array_merge([
            'activeRole'   => $activeRole,
            'bahagian'     => $bahagian,
            'tajukPeranan' => $this->labelPeranan($activeRole),
        ], $data));
    }

    /**
     * Cetak senarai laporan (A4 PDF rasmi JAWI) mengikut peranan aktif dan tapisan semasa.
     */
    public function cetakSenaraiPdf(Request $request, string $bahagian)
    {
        $user = Auth::user();
        $activeRole = $this->resolveActiveRole($user);
        $jadual = $this->binaJadualSenarai($request, $activeRole, $user, strtolower(trim($bahagian)));

        $jataPath = public_path('images/jata-negara.png');
        $jataBase64 = file_exists($jataPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($jataPath))
            : '';

        $pdf = Pdf::loadView('pdf.laporan_senarai', array_merge($jadual, [
            'jataBase64' => $jataBase64,
            'dicetakOleh' => $user->name,
        ]))->setPaper('a4', $jadual['orientasi']);

        $fileName = $jadual['nama_fail'] . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Eksport senarai laporan ke fail Excel (.xlsx) mengikut peranan aktif dan tapisan semasa.
     */
    public function eksportSenaraiExcel(Request $request, string $bahagian, SimpleXlsxBuilder $xlsx)
    {
        $user = Auth::user();
        $activeRole = $this->resolveActiveRole($user);
        $jadual = $this->binaJadualSenarai($request, $activeRole, $user, strtolower(trim($bahagian)));

        $binary = $xlsx->build($jadual);
        $fileName = $jadual['nama_fail'] . '.xlsx';

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    private function resolveActiveRole($user): string
    {
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));

        if ($activeRole === 'pentadbir sistem') {
            $activeRole = 'admin';
        } elseif ($activeRole === 'pentadbir jawi') {
            $activeRole = 'jawi';
        } elseif ($activeRole === 'pentadbir masjid') {
            $activeRole = 'masjid';
        }

        abort_unless(in_array($activeRole, self::PERANAN_SAH, true) && $user->hasRole($activeRole), 403, 'Akses tidak dibenarkan.');

        return $activeRole;
    }

    private function labelPeranan(string $activeRole): string
    {
        return match ($activeRole) {
            'admin'     => 'Pentadbir Sistem',
            'jawi'      => 'Pentadbir JAWI',
            'masjid'    => 'Pentadbir Masjid',
            'surau'     => 'Pentadbir Surau',
            'bendahari' => 'Bendahari Surau',
            'pengerusi' => 'Pengerusi Surau',
            'pemeriksa' => 'Pemeriksa Kira-Kira',
            default     => ucfirst($activeRole),
        };
    }

    private function labelStatusPermohonan(?string $status): string
    {
        return match ($status) {
            'APPROVED'      => 'Diluluskan',
            'REJECTED'      => 'Ditolak',
            'DALAM_SEMAKAN' => 'Dalam Semakan',
            default         => 'Menunggu',
        };
    }

    private function labelStatusBulan(?string $status): string
    {
        return match ($status) {
            'DISAHKAN' => 'Disahkan Pengerusi',
            'MENUNGGU' => 'Menunggu Pengesahan',
            'KUIRI'    => 'Kuiri',
            default    => 'Draf',
        };
    }

    /**
     * Bina struktur jadual seragam bagi cetakan PDF & eksport Excel mengikut peranan dan bahagian laporan.
     */
    private function binaJadualSenarai(Request $request, string $activeRole, $user, string $bahagian): array
    {
        $tarikhFail = now()->format('Ymd_His');
        $dijanaPada = now()->format('d/m/Y H:i');

        if (in_array($activeRole, ['admin', 'jawi'], true)) {
            $data = $this->dataAdminAtauJawi($request, $activeRole);

            if ($bahagian === 'permohonan') {
                $tapisan = [];
                if ($data['status'] !== '') {
                    $tapisan[] = 'Status: ' . $this->labelStatusPermohonan($data['status']);
                }
                if (!empty($data['masjidId'])) {
                    $namaMasjid = $data['senaraiMasjid']->firstWhere('id', (int) $data['masjidId'])?->nama_masjid ?? ('ID #' . $data['masjidId']);
                    $tapisan[] = 'Kariah Masjid: ' . $namaMasjid;
                }
                if (!empty($data['tarikhDari'])) {
                    $tapisan[] = 'Tarikh Dari: ' . \Carbon\Carbon::parse($data['tarikhDari'])->format('d/m/Y');
                }
                if (!empty($data['tarikhHingga'])) {
                    $tapisan[] = 'Tarikh Hingga: ' . \Carbon\Carbon::parse($data['tarikhHingga'])->format('d/m/Y');
                }

                $baris = [];
                foreach ($data['senaraiPermohonan']->values() as $i => $app) {
                    $baris[] = [
                        $i + 1,
                        $app->reference_no ?? '-',
                        $app->nama_surau ?? '-',
                        $app->pemohon_nama ?? '-',
                        $app->masjid?->nama_masjid ?? $app->kariah_masjid ?? 'Belum Ditetapkan',
                        $app->submitted_at?->format('d/m/Y') ?? $app->created_at?->format('d/m/Y') ?? '-',
                        $this->labelStatusPermohonan($app->status),
                    ];
                }

                return [
                    'sheet_name'  => 'Permohonan Surau',
                    'tajuk'       => 'LAPORAN PERMOHONAN PENDAFTARAN SURAU',
                    'subtajuk'    => 'Peranan: ' . $this->labelPeranan($activeRole),
                    'nama_fail'   => 'Laporan_Permohonan_Surau_' . $tarikhFail,
                    'orientasi'   => 'landscape',
                    'dijana_pada' => $dijanaPada,
                    'tapisan'     => $tapisan,
                    'ringkasan'   => [
                        ['label' => 'Jumlah Permohonan', 'nilai' => (string) $data['statistikPermohonan']['jumlah']],
                        ['label' => 'Diluluskan', 'nilai' => (string) $data['statistikPermohonan']['dilulus']],
                        ['label' => 'Menunggu / Semakan', 'nilai' => (string) $data['statistikPermohonan']['menunggu']],
                        ['label' => 'Ditolak', 'nilai' => (string) $data['statistikPermohonan']['ditolak']],
                    ],
                    'kolum'       => [
                        ['label' => 'Bil.', 'align' => 'center', 'format' => 'int', 'width' => '5%'],
                        ['label' => 'No. Rujukan', 'align' => 'left', 'format' => 'text', 'width' => '14%'],
                        ['label' => 'Nama Surau', 'align' => 'left', 'format' => 'text', 'width' => '23%'],
                        ['label' => 'Nama Pemohon', 'align' => 'left', 'format' => 'text', 'width' => '18%'],
                        ['label' => 'Kariah Masjid', 'align' => 'left', 'format' => 'text', 'width' => '19%'],
                        ['label' => 'Tarikh Hantar', 'align' => 'center', 'format' => 'text', 'width' => '10%'],
                        ['label' => 'Status', 'align' => 'center', 'format' => 'text', 'width' => '11%'],
                    ],
                    'baris'       => $baris,
                    'jumlah_baris' => null,
                ];
            }

            if ($bahagian === 'agm') {
                $tapisan = [];
                if (!empty($data['tahunAgm'])) {
                    $tapisan[] = 'Tahun Mesyuarat: ' . $data['tahunAgm'];
                }
                if ($data['statusAgm'] !== '') {
                    $tapisan[] = 'Status Pengesahan JAWI: ' . match ($data['statusAgm']) {
                        'DISAHKAN'         => 'Disahkan JAWI',
                        'MENUNGGU'         => 'Menunggu JAWI',
                        'PERLU_PEMBETULAN' => 'Perlu Pembetulan',
                        'BELUM'            => 'Belum Dihantar',
                        default            => $data['statusAgm'],
                    };
                }

                $baris = [];
                $disahkanCount = 0;
                foreach ($data['senaraiAgm']->values() as $i => $m) {
                    [$lblStatus] = $m->labelStatusPengesahan();
                    if ($m->status_pengesahan === 'DISAHKAN') {
                        $disahkanCount++;
                    }
                    $baris[] = [
                        $i + 1,
                        $m->sesi?->surau?->nama_surau ?? '-',
                        $m->sesi?->surau?->masjid?->nama_masjid ?? '-',
                        $m->sesi?->label ?? '-',
                        'Bil. ' . $m->bilangan . ' (' . $m->tahun . ')',
                        $m->tarikh?->format('d/m/Y') ?? '-',
                        (int) $m->kehadiran_count,
                        $lblStatus,
                    ];
                }

                return [
                    'sheet_name'  => 'Mesyuarat AGM',
                    'tajuk'       => 'LAPORAN MESYUARAT AGUNG TAHUNAN (AGM) & PENTAULIAHAN AJK',
                    'subtajuk'    => 'Peranan: ' . $this->labelPeranan($activeRole),
                    'nama_fail'   => 'Laporan_Mesyuarat_AGM_' . $tarikhFail,
                    'orientasi'   => 'landscape',
                    'dijana_pada' => $dijanaPada,
                    'tapisan'     => $tapisan,
                    'ringkasan'   => [
                        ['label' => 'Jumlah Mesyuarat AGM', 'nilai' => (string) $data['senaraiAgm']->count()],
                        ['label' => 'Disahkan JAWI', 'nilai' => (string) $disahkanCount],
                        ['label' => 'Belum / Menunggu', 'nilai' => (string) ($data['senaraiAgm']->count() - $disahkanCount)],
                        ['label' => 'Surau Berdaftar', 'nilai' => (string) $data['senaraiSurau']->count()],
                    ],
                    'kolum'       => [
                        ['label' => 'Bil.', 'align' => 'center', 'format' => 'int', 'width' => '5%'],
                        ['label' => 'Nama Surau', 'align' => 'left', 'format' => 'text', 'width' => '22%'],
                        ['label' => 'Kariah Masjid', 'align' => 'left', 'format' => 'text', 'width' => '18%'],
                        ['label' => 'Sesi AGM', 'align' => 'center', 'format' => 'text', 'width' => '11%'],
                        ['label' => 'Mesyuarat', 'align' => 'center', 'format' => 'text', 'width' => '12%'],
                        ['label' => 'Tarikh', 'align' => 'center', 'format' => 'text', 'width' => '10%'],
                        ['label' => 'Kehadiran', 'align' => 'right', 'format' => 'int', 'width' => '9%'],
                        ['label' => 'Status JAWI', 'align' => 'center', 'format' => 'text', 'width' => '13%'],
                    ],
                    'baris'       => $baris,
                    'jumlah_baris' => null,
                ];
            }

            abort(404, 'Bahagian laporan tidak ditemui.');
        }

        if ($activeRole === 'masjid') {
            $data = $this->dataMasjid($request, $user);
            $namaMasjids = $data['masjids']->pluck('nama_masjid')->implode(', ') ?: '-';

            if ($bahagian === 'permohonan') {
                $tapisan = [];
                if ($data['status'] !== '') {
                    $tapisan[] = 'Status: ' . $this->labelStatusPermohonan($data['status']);
                }
                if (!empty($data['tarikhDari'])) {
                    $tapisan[] = 'Tarikh Dari: ' . \Carbon\Carbon::parse($data['tarikhDari'])->format('d/m/Y');
                }
                if (!empty($data['tarikhHingga'])) {
                    $tapisan[] = 'Tarikh Hingga: ' . \Carbon\Carbon::parse($data['tarikhHingga'])->format('d/m/Y');
                }

                $baris = [];
                foreach ($data['senaraiPermohonan']->values() as $i => $app) {
                    $baris[] = [
                        $i + 1,
                        $app->reference_no ?? '-',
                        $app->nama_surau ?? '-',
                        $app->pemohon_nama ?? '-',
                        $app->masjid?->nama_masjid ?? '-',
                        $app->submitted_at?->format('d/m/Y') ?? $app->created_at?->format('d/m/Y') ?? '-',
                        $this->labelStatusPermohonan($app->status),
                    ];
                }

                return [
                    'sheet_name'  => 'Permohonan Kariah',
                    'tajuk'       => 'LAPORAN PERMOHONAN SURAU DALAM KARIAH',
                    'subtajuk'    => 'Pentadbir Masjid — ' . $namaMasjids,
                    'nama_fail'   => 'Laporan_Permohonan_Kariah_' . $tarikhFail,
                    'orientasi'   => 'landscape',
                    'dijana_pada' => $dijanaPada,
                    'tapisan'     => $tapisan,
                    'ringkasan'   => [
                        ['label' => 'Permohonan Kariah', 'nilai' => (string) $data['statistikPermohonan']['jumlah']],
                        ['label' => 'Diluluskan', 'nilai' => (string) $data['statistikPermohonan']['dilulus']],
                        ['label' => 'Menunggu / Semakan', 'nilai' => (string) $data['statistikPermohonan']['menunggu']],
                        ['label' => 'Surau Aktif Kariah', 'nilai' => (string) $data['senaraiSurau']->count()],
                    ],
                    'kolum'       => [
                        ['label' => 'Bil.', 'align' => 'center', 'format' => 'int', 'width' => '5%'],
                        ['label' => 'No. Rujukan', 'align' => 'left', 'format' => 'text', 'width' => '14%'],
                        ['label' => 'Nama Surau', 'align' => 'left', 'format' => 'text', 'width' => '23%'],
                        ['label' => 'Nama Pemohon', 'align' => 'left', 'format' => 'text', 'width' => '18%'],
                        ['label' => 'Masjid Kariah', 'align' => 'left', 'format' => 'text', 'width' => '19%'],
                        ['label' => 'Tarikh Hantar', 'align' => 'center', 'format' => 'text', 'width' => '10%'],
                        ['label' => 'Status', 'align' => 'center', 'format' => 'text', 'width' => '11%'],
                    ],
                    'baris'       => $baris,
                    'jumlah_baris' => null,
                ];
            }

            if ($bahagian === 'surau') {
                $baris = [];
                $lengkap = 0;
                foreach ($data['senaraiSurau']->values() as $i => $s) {
                    $isLengkap = $s->status_maklumat === 'DIKEMASKINI_SEPENUHNYA';
                    if ($isLengkap) {
                        $lengkap++;
                    }
                    $baris[] = [
                        $i + 1,
                        $s->nama_surau ?? '-',
                        $s->masjid?->nama_masjid ?? '-',
                        $s->no_rujukan_jawi ?? '-',
                        $s->user?->name ?? '-',
                        $isLengkap ? 'Lengkap' : 'Belum Lengkap',
                    ];
                }

                return [
                    'sheet_name'  => 'Senarai Surau Kariah',
                    'tajuk'       => 'SENARAI SURAU BERDAFTAR DI BAWAH KARIAH',
                    'subtajuk'    => 'Pentadbir Masjid — ' . $namaMasjids,
                    'nama_fail'   => 'Senarai_Surau_Kariah_' . $tarikhFail,
                    'orientasi'   => 'landscape',
                    'dijana_pada' => $dijanaPada,
                    'tapisan'     => ['Kariah: ' . $namaMasjids],
                    'ringkasan'   => [
                        ['label' => 'Jumlah Surau Berdaftar', 'nilai' => (string) $data['senaraiSurau']->count()],
                        ['label' => 'Profil Lengkap', 'nilai' => (string) $lengkap],
                        ['label' => 'Belum Lengkap', 'nilai' => (string) ($data['senaraiSurau']->count() - $lengkap)],
                    ],
                    'kolum'       => [
                        ['label' => 'Bil.', 'align' => 'center', 'format' => 'int', 'width' => '6%'],
                        ['label' => 'Nama Surau', 'align' => 'left', 'format' => 'text', 'width' => '26%'],
                        ['label' => 'Masjid Kariah', 'align' => 'left', 'format' => 'text', 'width' => '22%'],
                        ['label' => 'No. Rujukan JAWI', 'align' => 'left', 'format' => 'text', 'width' => '16%'],
                        ['label' => 'Pentadbir Semasa', 'align' => 'left', 'format' => 'text', 'width' => '18%'],
                        ['label' => 'Status Profil', 'align' => 'center', 'format' => 'text', 'width' => '12%'],
                    ],
                    'baris'       => $baris,
                    'jumlah_baris' => null,
                ];
            }

            abort(403, 'Peranan Pentadbir Masjid tidak dibenarkan mengakses bahagian laporan ini.');
        }

        if ($activeRole === 'surau') {
            $data = $this->dataSurau($request, $user);
            abort_unless(!empty($data['surau']), 403, 'Akaun surau aktif tidak ditemui.');
            $surau = $data['surau'];

            if ($bahagian === 'agm') {
                $tapisan = [];
                if ($request->filled('sesi_id') && $data['sesiDipilih']) {
                    $tapisan[] = 'Sesi AGM: ' . $data['sesiDipilih']->label;
                }

                $baris = [];
                foreach ($data['senaraiAgm']->values() as $i => $m) {
                    [$lblStatus] = $m->labelStatusPengesahan();
                    $baris[] = [
                        $i + 1,
                        $m->sesi?->label ?? '-',
                        'Bil. ' . $m->bilangan . ' (' . $m->tahun . ')',
                        $m->tarikh?->format('d/m/Y') ?? '-',
                        (int) $m->kehadiran_count,
                        $lblStatus,
                    ];
                }

                return [
                    'sheet_name'  => 'Laporan AGM',
                    'tajuk'       => 'LAPORAN MESYUARAT AGUNG TAHUNAN (AGM)',
                    'subtajuk'    => 'Surau: ' . $surau->nama_surau . ' (' . $this->labelPeranan($activeRole) . ')',
                    'nama_fail'   => 'Laporan_AGM_Surau_' . $tarikhFail,
                    'orientasi'   => 'portrait',
                    'dijana_pada' => $dijanaPada,
                    'tapisan'     => $tapisan,
                    'ringkasan'   => [
                        ['label' => 'Jumlah Rekod AGM', 'nilai' => (string) $data['senaraiAgm']->count()],
                        ['label' => 'Sesi Dipilih', 'nilai' => $data['sesiDipilih']?->label ?? '-'],
                    ],
                    'kolum'       => [
                        ['label' => 'Bil.', 'align' => 'center', 'format' => 'int', 'width' => '7%'],
                        ['label' => 'Sesi AGM', 'align' => 'center', 'format' => 'text', 'width' => '17%'],
                        ['label' => 'Mesyuarat', 'align' => 'left', 'format' => 'text', 'width' => '22%'],
                        ['label' => 'Tarikh Mesyuarat', 'align' => 'center', 'format' => 'text', 'width' => '17%'],
                        ['label' => 'Kehadiran', 'align' => 'right', 'format' => 'int', 'width' => '14%'],
                        ['label' => 'Status JAWI', 'align' => 'center', 'format' => 'text', 'width' => '23%'],
                    ],
                    'baris'       => $baris,
                    'jumlah_baris' => null,
                ];
            }

            if ($bahagian === 'ajk') {
                $sesiLabel = $data['sesiDipilih']?->label ?? 'Tiada Sesi';
                $baris = [];
                foreach ($data['ajkSesi']->values() as $i => $a) {
                    $baris[] = [
                        $i + 1,
                        $a->nama ?? '-',
                        $a->jawatan ?? '-',
                        $a->no_tel ?: '-',
                        $a->email ?: '-',
                    ];
                }

                return [
                    'sheet_name'  => 'Senarai AJK',
                    'tajuk'       => 'SENARAI AHLI JAWATANKUASA (AJK) SURAU',
                    'subtajuk'    => 'Surau: ' . $surau->nama_surau . ' — Sesi ' . $sesiLabel,
                    'nama_fail'   => 'Senarai_AJK_Surau_' . $tarikhFail,
                    'orientasi'   => 'portrait',
                    'dijana_pada' => $dijanaPada,
                    'tapisan'     => ['Sesi AGM: ' . $sesiLabel],
                    'ringkasan'   => [
                        ['label' => 'Sesi AGM', 'nilai' => $sesiLabel],
                        ['label' => 'Jumlah Ahli Jawatankuasa', 'nilai' => (string) $data['ajkSesi']->count() . ' orang'],
                    ],
                    'kolum'       => [
                        ['label' => 'Bil.', 'align' => 'center', 'format' => 'int', 'width' => '7%'],
                        ['label' => 'Nama Penuh', 'align' => 'left', 'format' => 'text', 'width' => '30%'],
                        ['label' => 'Jawatan', 'align' => 'left', 'format' => 'text', 'width' => '22%'],
                        ['label' => 'No. Telefon', 'align' => 'left', 'format' => 'text', 'width' => '16%'],
                        ['label' => 'E-mel', 'align' => 'left', 'format' => 'text', 'width' => '25%'],
                    ],
                    'baris'       => $baris,
                    'jumlah_baris' => null,
                ];
            }

            if (in_array($bahagian, ['bulanan', 'kewangan'], true)) {
                return $this->binaJadualKewanganBulanan($data, $surau, $activeRole, $tarikhFail, $dijanaPada);
            }

            abort(403, 'Peranan Pentadbir Surau tidak dibenarkan mengakses bahagian laporan ini.');
        }

        // Peranan Kewangan: bendahari, pengerusi, pemeriksa
        if (in_array($bahagian, ['bulanan', 'kewangan'], true)) {
            $data = $this->dataKewanganPeranan($request, $user, $activeRole);
            abort_unless(!empty($data['surau']), 403, 'Akaun surau aktif tidak ditemui.');

            return $this->binaJadualKewanganBulanan($data, $data['surau'], $activeRole, $tarikhFail, $dijanaPada);
        }

        abort(403, 'Peranan anda tidak dibenarkan mengakses bahagian laporan ini.');
    }

    private function binaJadualKewanganBulanan(array $data, Surau $surau, string $activeRole, string $tarikhFail, string $dijanaPada): array
    {
        $tahun = $data['tahun'];
        $tapisan = ['Tahun Kewangan: ' . $tahun];
        if (!empty($data['statusBulanTapis'])) {
            $tapisan[] = 'Status Penutupan: ' . $this->labelStatusBulan($data['statusBulanTapis']);
        }

        $baris = [];
        $sumPendapatan = 0.0;
        $sumPerbelanjaan = 0.0;

        foreach ($data['senaraiBulan']->values() as $i => $b) {
            $pendapatan = round((float) $b['pendapatan'], 2);
            $perbelanjaan = round((float) $b['perbelanjaan'], 2);
            $sumPendapatan += $pendapatan;
            $sumPerbelanjaan += $perbelanjaan;

            $baris[] = [
                $i + 1,
                $b['nama'],
                $pendapatan,
                $perbelanjaan,
                $this->labelStatusBulan($b['status']),
            ];
        }

        return [
            'sheet_name'  => 'Aliran Tunai ' . $tahun,
            'tajuk'       => 'LAPORAN ALIRAN TUNAI BULANAN (' . $tahun . ')',
            'subtajuk'    => 'Surau: ' . $surau->nama_surau . ' (' . $this->labelPeranan($activeRole) . ')',
            'nama_fail'   => 'Laporan_Aliran_Tunai_' . $tahun . '_' . $tarikhFail,
            'orientasi'   => 'portrait',
            'dijana_pada' => $dijanaPada,
            'tapisan'     => $tapisan,
            'ringkasan'   => [
                ['label' => 'Pendapatan (' . $tahun . ')', 'nilai' => 'RM ' . number_format((float) $data['totalPendapatan'], 2)],
                ['label' => 'Perbelanjaan (' . $tahun . ')', 'nilai' => 'RM ' . number_format((float) $data['totalPerbelanjaan'], 2)],
                ['label' => 'Baki Tunai di Tangan', 'nilai' => 'RM ' . number_format((float) $data['bakiAkhirTunai'], 2)],
                ['label' => 'Baki Akaun Bank', 'nilai' => 'RM ' . number_format((float) $data['bakiAkhirBank'], 2)],
            ],
            'kolum'       => [
                ['label' => 'Bil.', 'align' => 'center', 'format' => 'int', 'width' => '8%'],
                ['label' => 'Bulan', 'align' => 'left', 'format' => 'text', 'width' => '26%'],
                ['label' => 'Pendapatan (RM)', 'align' => 'right', 'format' => 'currency', 'width' => '22%'],
                ['label' => 'Perbelanjaan (RM)', 'align' => 'right', 'format' => 'currency', 'width' => '22%'],
                ['label' => 'Status Penutupan', 'align' => 'center', 'format' => 'text', 'width' => '22%'],
            ],
            'baris'        => $baris,
            'jumlah_baris' => [
                '',
                'JUMLAH KESELURUHAN',
                round($sumPendapatan, 2),
                round($sumPerbelanjaan, 2),
                '',
            ],
        ];
    }

    /**
     * Cetak PDF Borang Permohonan bagi Admin, JAWI, atau Masjid (terhad kepada kariah masjid sendiri).
     */
    public function cetakPermohonan(Application $application)
    {
        $user = Auth::user();
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));

        if (in_array($activeRole, ['admin', 'jawi', 'pentadbir sistem', 'pentadbir jawi'], true)) {
            abort_unless($user->hasRole('admin') || $user->hasRole('jawi'), 403);
        } elseif (in_array($activeRole, ['masjid', 'pentadbir masjid'], true) && $user->hasRole('masjid')) {
            $masjidIds = $user->masjids()->pluck('masjids.id');
            abort_unless($masjidIds->contains((int) $application->masjid_id), 403, 'Permohonan ini bukan dalam kariah masjid anda.');
        } else {
            abort(403, 'Anda tidak dibenarkan mencetak borang permohonan ini.');
        }

        $application->load([
            'committees',
            'documents',
            'masjid',
            'confirmations',
            'masjidConfirmation.confirmedBy',
            'jawiConfirmation.confirmedBy',
            'zonConfirmation.confirmedBy',
            'appointment',
            'user',
            'surau',
        ]);

        $jataPath = public_path('images/jata-negara.png');
        $jataBase64 = file_exists($jataPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($jataPath))
            : '';

        $tandatanganPegawai = function ($pengesahan): ?string {
            $pegawai = $pengesahan?->confirmedBy;
            $disk = Storage::disk('local');
            if (!$pengesahan?->confirmed_at || !$pegawai?->tandatangan_path || !$disk->exists($pegawai->tandatangan_path)) {
                return null;
            }
            $laluan = $disk->path($pegawai->tandatangan_path);

            return 'data:' . (mime_content_type($laluan) ?: 'image/png') . ';base64,' . base64_encode(file_get_contents($laluan));
        };

        $pdfContent = app(PermohonanPdfBuilder::class)->build(
            $application,
            $jataBase64,
            $tandatanganPegawai($application->masjidConfirmation),
            $tandatanganPegawai($application->zonConfirmation),
            $tandatanganPegawai($application->jawiConfirmation)
        );

        $fileName = 'Borang_Permohonan_' . str_replace('/', '_', $application->reference_no) . '.pdf';

        return response($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Cetak Surat Pentauliahan AJK (terkawal: hanya selepas AGM Bil. 1 DISAHKAN JAWI).
     */
    public function cetakSuratTauliah(SurauAgmMesyuarat $mesyuarat, SuratPentauliahanService $surat)
    {
        $user = Auth::user();
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));

        if (in_array($activeRole, ['admin', 'jawi', 'pentadbir sistem', 'pentadbir jawi'], true)) {
            abort_unless($user->hasRole('admin') || $user->hasRole('jawi'), 403);
        } elseif ($activeRole === 'surau' && $user->hasRole('surau')) {
            $surau = $user->activeSurau();
            abort_unless($surau && (int) $mesyuarat->sesi?->surau_id === (int) $surau->id, 403);
        } else {
            abort(403, 'Anda tidak dibenarkan mencetak Surat Pentauliahan ini.');
        }

        abort_unless($mesyuarat->bolehCetakPentauliahan(), 403, 'Surat Pentauliahan hanya boleh dicetak selepas Mesyuarat Agung Bil. 1 disahkan JAWI.');

        return $surat->pdf($mesyuarat)->stream($surat->namaFail($mesyuarat));
    }

    /**
     * Cetak Surat Pengesahan Pendaftaran Surau (terkawal: permohonan pendaftaran baharu yang telah DILULUSKAN).
     */
    public function cetakSuratPengesahanPendaftaran(
        Application $application,
        \App\Services\SuratPengesahanPendaftaranService $surat
    ) {
        $user = Auth::user();
        $activeRole = $this->resolveActiveRole($user);

        if (in_array($activeRole, ['admin', 'jawi'], true)) {
            abort_unless($user->hasRole('admin') || $user->hasRole('jawi'), 403);
        } elseif ($activeRole === 'masjid') {
            $masjidIds = $user->masjids()->pluck('masjids.id');
            abort_unless($masjidIds->contains((int) $application->masjid_id), 403, 'Permohonan ini bukan dalam kariah masjid anda.');
        } elseif ($activeRole === 'surau') {
            $surau = $user->activeSurau();
            $milikSurau = ($surau && (int) $surau->application_id === (int) $application->id)
                || ((int) $application->user_id === (int) $user->id);
            abort_unless($milikSurau, 403, 'Anda tidak dibenarkan mencetak surat pengesahan pendaftaran ini.');
        } else {
            abort(403, 'Anda tidak dibenarkan mencetak Surat Pengesahan Pendaftaran ini.');
        }

        abort_unless(
            $application->bolehCetakSuratPendaftaran(),
            403,
            'Surat Pengesahan Pendaftaran hanya tersedia bagi permohonan pendaftaran surau baharu yang telah diluluskan.'
        );

        return $surat->pdf($application)->stream($surat->namaFail($application));
    }

    private function dataAdminAtauJawi(Request $request, string $activeRole): array
    {
        $status = (string) $request->input('status', '');
        $masjidId = $request->input('masjid_id');
        $tarikhDari = $request->input('tarikh_dari');
        $tarikhHingga = $request->input('tarikh_hingga');
        $tahunAgm = $request->input('tahun_agm');
        $statusAgm = (string) $request->input('status_agm', '');

        $permohonanQuery = Application::with(['masjid', 'surau'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when(!empty($masjidId), fn ($q) => $q->where('masjid_id', (int) $masjidId))
            ->when(!empty($tarikhDari), fn ($q) => $q->whereDate('submitted_at', '>=', $tarikhDari))
            ->when(!empty($tarikhHingga), fn ($q) => $q->whereDate('submitted_at', '<=', $tarikhHingga))
            ->latest('submitted_at')
            ->latest('id');

        $senaraiPermohonan = $permohonanQuery->get();

        $agmQuery = SurauAgmMesyuarat::with(['sesi.surau.masjid'])
            ->withCount('kehadiran')
            ->when(!empty($tahunAgm), fn ($q) => $q->where('tahun', (int) $tahunAgm))
            ->when($statusAgm !== '', fn ($q) => $statusAgm === 'BELUM'
                ? $q->whereNull('status_pengesahan')
                : $q->where('status_pengesahan', $statusAgm))
            ->latest('tahun')
            ->latest('id');

        $senaraiAgm = $agmQuery->get();

        $senaraiSurau = Surau::with(['masjid', 'user'])
            ->withCount('agmSesi')
            ->orderBy('nama_surau')
            ->get();

        $senaraiMasjid = Masjid::where('is_active', true)->orderBy('nama_masjid')->get();
        $senaraiTahunAgm = SurauAgmMesyuarat::distinct()->orderByDesc('tahun')->pluck('tahun');

        $statistikPermohonan = [
            'jumlah'    => $senaraiPermohonan->count(),
            'dilulus'   => $senaraiPermohonan->where('status', 'APPROVED')->count(),
            'menunggu'  => $senaraiPermohonan->whereIn('status', ['PENDING', 'DALAM_SEMAKAN'])->count(),
            'ditolak'   => $senaraiPermohonan->where('status', 'REJECTED')->count(),
        ];

        return compact(
            'status',
            'masjidId',
            'tarikhDari',
            'tarikhHingga',
            'tahunAgm',
            'statusAgm',
            'senaraiPermohonan',
            'senaraiAgm',
            'senaraiSurau',
            'senaraiMasjid',
            'senaraiTahunAgm',
            'statistikPermohonan'
        );
    }

    private function dataMasjid(Request $request, $user): array
    {
        $masjids = $user->masjids()->orderBy('nama_masjid')->get();
        $masjidIds = $masjids->pluck('id');

        $status = (string) $request->input('status', '');
        $tarikhDari = $request->input('tarikh_dari');
        $tarikhHingga = $request->input('tarikh_hingga');

        $senaraiPermohonan = Application::with(['masjid', 'surau'])
            ->whereIn('masjid_id', $masjidIds)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when(!empty($tarikhDari), fn ($q) => $q->whereDate('submitted_at', '>=', $tarikhDari))
            ->when(!empty($tarikhHingga), fn ($q) => $q->whereDate('submitted_at', '<=', $tarikhHingga))
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $senaraiSurau = Surau::with(['masjid', 'user'])
            ->whereIn('masjid_id', $masjidIds)
            ->orderBy('nama_surau')
            ->get();

        $statistikPermohonan = [
            'jumlah'    => $senaraiPermohonan->count(),
            'dilulus'   => $senaraiPermohonan->where('status', 'APPROVED')->count(),
            'menunggu'  => $senaraiPermohonan->whereIn('status', ['PENDING', 'DALAM_SEMAKAN'])->count(),
            'ditolak'   => $senaraiPermohonan->where('status', 'REJECTED')->count(),
        ];

        return compact(
            'masjids',
            'status',
            'tarikhDari',
            'tarikhHingga',
            'senaraiPermohonan',
            'senaraiSurau',
            'statistikPermohonan'
        );
    }

    private function dataSurau(Request $request, $user): array
    {
        $surau = $user->activeSurau();
        if (!$surau) {
            return ['surau' => null];
        }

        $senaraiSesi = SurauAgmSesi::where('surau_id', $surau->id)
            ->orderByDesc('tahun_mula')
            ->get();

        $sesiDipilihId = (int) $request->input('sesi_id', $senaraiSesi->first()?->id ?? 0);
        $sesiDipilih = $senaraiSesi->firstWhere('id', $sesiDipilihId) ?? $senaraiSesi->first();

        $senaraiAgm = SurauAgmMesyuarat::with(['sesi'])
            ->withCount('kehadiran')
            ->whereIn('agm_sesi_id', $senaraiSesi->pluck('id'))
            ->when($sesiDipilihId > 0 && $request->filled('sesi_id'), fn ($q) => $q->where('agm_sesi_id', $sesiDipilihId))
            ->orderByDesc('tahun')
            ->orderByDesc('bilangan')
            ->get();

        $ajkSesi = $sesiDipilih
            ? SurauCommittee::where('agm_sesi_id', $sesiDipilih->id)->orderBy('id')->get()
            : collect();

        $kewangan = $this->ringkasanKewanganSurau($surau, $request);

        return array_merge([
            'surau'        => $surau,
            'senaraiSesi'  => $senaraiSesi,
            'sesiDipilih'  => $sesiDipilih,
            'senaraiAgm'   => $senaraiAgm,
            'ajkSesi'      => $ajkSesi,
        ], $kewangan);
    }

    private function dataKewanganPeranan(Request $request, $user, string $activeRole): array
    {
        $surau = $user->activeSurau();
        if (!$surau) {
            return ['surau' => null];
        }

        return array_merge(
            ['surau' => $surau],
            $this->ringkasanKewanganSurau($surau, $request)
        );
    }

    private function ringkasanKewanganSurau(Surau $surau, Request $request): array
    {
        $tahunDariTetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->pluck('tahun');
        $tahunDariPenyata = SurauKewanganV2PenyataTahunan::where('surau_id', $surau->id)->pluck('tahun');
        $tahunExpr = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', tarikh) AS INTEGER) as thn"
            : 'YEAR(tarikh) as thn';

        $tahunDariTx = SurauKewanganV2Transaksi::where('surau_id', $surau->id)
            ->whereNotNull('tarikh')
            ->selectRaw($tahunExpr)
            ->distinct()
            ->pluck('thn');

        $senaraiTahun = collect([(int) date('Y')])
            ->merge($tahunDariTetapan)
            ->merge($tahunDariPenyata)
            ->merge($tahunDariTx)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $tahun = (int) $request->input('tahun', $senaraiTahun->first() ?? date('Y'));
        $statusBulanTapis = (string) $request->input('status_bulan', '');

        $tetapan = SurauKewanganV2Tetapan::where('surau_id', $surau->id)->where('tahun', $tahun)->first();
        $bulanMula = $tetapan ? $tetapan->bulanMulaEfektif() : 1;
        $bakiAwal = (float) ($tetapan?->jumlah_baki_awal ?? 0.0);

        $txTahun = SurauKewanganV2Transaksi::where('surau_id', $surau->id)->whereYear('tarikh', $tahun)->get();
        $totalPendapatan = (float) $txTahun->where('jenis', 'PENDAPATAN')->sum('jumlah');
        $totalPerbelanjaan = (float) $txTahun->where('jenis', 'PERBELANJAAN')->sum('jumlah');
        $pecahanAkhir = SurauKewanganV2TutupBulan::kiraPecahanBakiTahun($surau, sprintf('%04d-12', $tahun));

        $penyataTahunan = SurauKewanganV2PenyataTahunan::with(['pengerusi', 'pemeriksa1', 'pemeriksa2'])
            ->where('surau_id', $surau->id)
            ->where('tahun', $tahun)
            ->first();

        $tutupBulanByKod = SurauKewanganV2TutupBulan::where('surau_id', $surau->id)
            ->where('bulan_tahun', 'like', "{$tahun}-%")
            ->get()
            ->keyBy('bulan_tahun');

        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
            5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember',
        ];

        $senaraiBulan = collect();
        for ($m = $bulanMula; $m <= 12; $m++) {
            $kod = sprintf('%04d-%02d', $tahun, $m);
            $tutup = $tutupBulanByKod->get($kod);
            $statusBulan = $tutup?->status ?? 'DRAF';

            if ($statusBulanTapis !== '' && $statusBulan !== $statusBulanTapis) {
                continue;
            }

            $senaraiBulan->push([
                'kod'             => $kod,
                'nama'            => $namaBulanList[$m] . ' ' . $tahun,
                'status'          => $statusBulan,
                'pendapatan'      => (float) ($tutup?->jumlah_pendapatan ?? $txTahun->where('bulan_tahun', $kod)->where('jenis', 'PENDAPATAN')->sum('jumlah')),
                'perbelanjaan'    => (float) ($tutup?->jumlah_perbelanjaan ?? $txTahun->where('bulan_tahun', $kod)->where('jenis', 'PERBELANJAAN')->sum('jumlah')),
                'baki_tunai'      => $tutup?->baki_akhir_tunai,
                'baki_bank'       => $tutup?->baki_akhir_bank,
                'penyata_bank'    => $tutup?->fail_penyata_bank_path,
                'tutup'           => $tutup,
            ]);
        }

        return [
            'tahun'                => $tahun,
            'senaraiTahun'         => $senaraiTahun,
            'statusBulanTapis'     => $statusBulanTapis,
            'bakiAwal'             => $bakiAwal,
            'totalPendapatan'      => $totalPendapatan,
            'totalPerbelanjaan'    => $totalPerbelanjaan,
            'bakiAkhirTunai'       => $pecahanAkhir['akhir_tunai'],
            'bakiAkhirBank'        => $pecahanAkhir['akhir_bank'],
            'bakiAkhirJumlah'      => $pecahanAkhir['akhir_jumlah'],
            'penyataTahunan'       => $penyataTahunan,
            'senaraiBulan'         => $senaraiBulan,
        ];
    }
}
