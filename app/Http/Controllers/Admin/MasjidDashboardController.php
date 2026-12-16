<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Support\Facades\Auth;

class MasjidDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | DAPATKAN SEMUA MASJID YANG DIURUSKAN OLEH PENTADBIR
        |--------------------------------------------------------------------------
        */

        $masjids = $user->masjids()
            ->where('is_active', true)
            ->get();

        if ($masjids->isEmpty()) {
            $jumlahMasjid = 0;
            $jumlahPermohonan = 0;
            $menungguPengesahan = 0;
            $telahDisahkan = 0;
            $ditolak = 0;
            $permohonanTerkini = collect();
            $tindakanPentingMasjid = collect();
            $ringkasanTindakanMasjid = [];
            $kategoriSurauCounts = collect();
            $monthlyApplications = collect();

            return view('dashboard.masjid', compact(
                'masjids',
                'jumlahMasjid',
                'jumlahPermohonan',
                'menungguPengesahan',
                'telahDisahkan',
                'ditolak',
                'permohonanTerkini',
                'tindakanPentingMasjid',
                'ringkasanTindakanMasjid',
                'kategoriSurauCounts',
                'monthlyApplications'
            ));
        }

        /*
        |--------------------------------------------------------------------------
        | ID SEMUA MASJID YANG DIJAGA OLEH PENTADBIR
        |--------------------------------------------------------------------------
        */

        $masjidIds = $masjids->pluck('id');

        /*
        |--------------------------------------------------------------------------
        | PERMOHONAN DI BAWAH SEMUA KARIAH MASJID
        |--------------------------------------------------------------------------
        */

        $applications = Application::whereIn(
            'masjid_id',
            $masjidIds
        )->where(function ($q) {
            // Permohonan Baharu: hanya masuk ke senarai Masjid selepas disahkan Fasa 1 oleh JAWI
            $q->where(function ($baru) {
                $baru->where(function ($j) {
                    $j->whereNull('jenis')->orWhere('jenis', '!=', 'KEMASKINI');
                })->whereHas('jawiConfirmation', function ($c) {
                    $c->whereIn('status', ['APPROVED', 'DISAHKAN']);
                });
            })
            // Permohonan Kemaskini: kekal dipaparkan seperti aliran sedia ada
            ->orWhere('jenis', 'KEMASKINI');
        });

        /*
        |--------------------------------------------------------------------------
        | STATISTIK
        |--------------------------------------------------------------------------
        */

        // Jumlah semua permohonan daripada semua kariah
        $jumlahPermohonan = (clone $applications)->count();

        // Permohonan menunggu tindakan Pentadbir Masjid (termasuk yang dihantar semula selepas pembetulan)
        $permohonanPerluTindakan = (clone $applications)
            ->with(['masjid', 'masjidConfirmation'])
            ->where('status', 'PENDING')
            ->whereDoesntHave('masjidConfirmation', function ($query) {
                $query->whereIn('status', ['APPROVED', 'DISAHKAN']);
            })
            ->latest()
            ->get();

        $menungguPengesahan = $permohonanPerluTindakan->count();

        // Bina senarai Tindakan Penting yang berubah secara dinamik mengikut tindakan yang telah diambil
        $tindakanPentingMasjid = collect();

        foreach ($permohonanPerluTindakan as $appPerlu) {
            $namaMasjid = $appPerlu->masjid?->nama_masjid ?? $appPerlu->kariah_masjid ?? 'Kariah Masjid';
            $isDihantarSemula = in_array(strtoupper((string) $appPerlu->masjidConfirmation?->status), ['REJECTED', 'DITOLAK'], true);
            $tarikhHantar = ($appPerlu->submitted_at ?? $appPerlu->created_at)?->format('d/m/Y h:i A') ?? '-';

            if ($isDihantarSemula) {
                $tindakanPentingMasjid->push([
                    'kategori'     => 'DIHANTAR_SEMULA',
                    'tahap'        => 'primary',
                    'ikon'         => 'fa-paper-plane',
                    'tajuk'        => 'Semak Pembetulan Dihantar Semula: ' . $appPerlu->nama_surau,
                    'penerangan'   => 'Permohonan ' . $appPerlu->reference_no . ' (' . $namaMasjid . ') telah dibetulkan dan dihantar semula oleh pemohon pada ' . $tarikhHantar . '. Sila semak dan sokong atau pulangkan semula jika masih tidak lengkap.',
                    'badge'        => 'Dihantar Semula',
                    'badge_class'  => 'bg-primary text-white',
                    'pautan'       => route('admin.masjid.pengesahan.show', $appPerlu->id),
                    'label_butang' => 'Semak Semula',
                ]);
            } elseif ($appPerlu->isRevision()) {
                $tindakanPentingMasjid->push([
                    'kategori'     => 'KEMASKINI_SURAU',
                    'tahap'        => 'warning',
                    'ikon'         => 'fa-pen-to-square',
                    'tajuk'        => 'Semak Permohonan Kemaskini: ' . $appPerlu->nama_surau,
                    'penerangan'   => 'Permohonan kemaskini maklumat surau ' . $appPerlu->reference_no . ' (' . $namaMasjid . ') dihantar pada ' . $tarikhHantar . ' dan menunggu sokongan Pentadbir Masjid.',
                    'badge'        => 'Kemaskini Surau',
                    'badge_class'  => 'bg-warning text-dark',
                    'pautan'       => route('admin.masjid.pengesahan.show', $appPerlu->id),
                    'label_butang' => 'Semak & Sokong',
                ]);
            } else {
                $tindakanPentingMasjid->push([
                    'kategori'     => 'PERMOHONAN_BAHARU',
                    'tahap'        => 'danger',
                    'ikon'         => 'fa-file-signature',
                    'tajuk'        => 'Semak & Sahkan Permohonan Baharu: ' . $appPerlu->nama_surau,
                    'penerangan'   => 'Permohonan pendaftaran surau baharu ' . $appPerlu->reference_no . ' (' . $namaMasjid . ') dihantar pada ' . $tarikhHantar . ' dan memerlukan sokongan atau semakan Pentadbir Masjid.',
                    'badge'        => 'Perlu Tindakan',
                    'badge_class'  => 'bg-danger text-white',
                    'pautan'       => route('admin.masjid.pengesahan.show', $appPerlu->id),
                    'label_butang' => 'Semak & Sokong',
                ]);
            }
        }

        // Susun supaya kes dihantar semula & kes baharu berada di atas
        $tindakanPentingMasjid = $tindakanPentingMasjid->sortBy(fn ($item) => match ($item['kategori']) {
            'DIHANTAR_SEMULA'   => 0,
            'PERMOHONAN_BAHARU' => 1,
            default             => 2,
        })->values();

        // Ringkasan mengikut kategori untuk panel kanan yang padat walaupun permohonan banyak
        $ringkasanTindakanMasjid = [
            [
                'kategori' => 'DIHANTAR_SEMULA',
                'label'    => 'Pembetulan Dihantar Semula',
                'jumlah'   => $tindakanPentingMasjid->where('kategori', 'DIHANTAR_SEMULA')->count(),
                'ikon'     => 'fa-paper-plane',
                'badge'    => 'bg-primary text-white',
                'warna'    => '#2563eb',
                'pautan'   => route('admin.masjid.pengesahan.index', ['status' => 'BELUM_DISAHKAN']),
            ],
            [
                'kategori' => 'PERMOHONAN_BAHARU',
                'label'    => 'Permohonan Baharu',
                'jumlah'   => $tindakanPentingMasjid->where('kategori', 'PERMOHONAN_BAHARU')->count(),
                'ikon'     => 'fa-file-signature',
                'badge'    => 'bg-danger text-white',
                'warna'    => '#dc2626',
                'pautan'   => route('admin.masjid.pengesahan.index', ['status' => 'BELUM_DISAHKAN']),
            ],
            [
                'kategori' => 'KEMASKINI_SURAU',
                'label'    => 'Kemaskini Maklumat Surau',
                'jumlah'   => $tindakanPentingMasjid->where('kategori', 'KEMASKINI_SURAU')->count(),
                'ikon'     => 'fa-pen-to-square',
                'badge'    => 'bg-warning text-dark',
                'warna'    => '#d97706',
                'pautan'   => route('admin.masjid.pengesahan.index', ['status' => 'BELUM_DISAHKAN']),
            ],
        ];

        // Telah disahkan
        $telahDisahkan = (clone $applications)
            ->whereHas('masjidConfirmation', function ($query) {
                $query->whereIn('status', ['APPROVED', 'DISAHKAN']);
            })
            ->count();

        // Dipulangkan untuk pembetulan (sedang menunggu pemohon hantar semula)
        $ditolak = (clone $applications)
            ->where('status', 'REJECTED')
            ->whereHas('masjidConfirmation', function ($query) {
                $query->whereIn('status', ['REJECTED', 'DITOLAK']);
            })
            ->count();

        /*
        |--------------------------------------------------------------------------
        | PERMOHONAN TERKINI
        |--------------------------------------------------------------------------
        */

        $permohonanTerkini = (clone $applications)
            ->with([
                'masjidConfirmation',
                'confirmations',
                'masjid',
            ])
            ->latest()
            ->take(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | PECAHAN KATEGORI SURAU
        |--------------------------------------------------------------------------
        */

        $kategoriSurauCounts = (clone $applications)
            ->selectRaw("COALESCE(NULLIF(kategori_surau, ''), 'Lain-lain') as kategori, COUNT(*) as total")
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        /*
        |--------------------------------------------------------------------------
        | TREND PERMOHONAN BULANAN TAHUN SEMASA
        |--------------------------------------------------------------------------
        */

        $monthlyApplications = (clone $applications)
            ->whereYear('created_at', now()->year)
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->groupByRaw('MONTH(created_at)')
            ->orderByRaw('MONTH(created_at)')
            ->pluck('total', 'month');

        /*
        |--------------------------------------------------------------------------
        | JUMLAH KARIAH / MASJID
        |--------------------------------------------------------------------------
        */

        $jumlahMasjid = $masjids->count();

        /*
        |--------------------------------------------------------------------------
        | RETURN DASHBOARD
        |--------------------------------------------------------------------------
        */

        return view('dashboard.masjid', compact(
            'masjids',
            'jumlahMasjid',
            'jumlahPermohonan',
            'menungguPengesahan',
            'telahDisahkan',
            'ditolak',
            'permohonanTerkini',
            'tindakanPentingMasjid',
            'ringkasanTindakanMasjid',
            'kategoriSurauCounts',
            'monthlyApplications'
        ));
    }
}