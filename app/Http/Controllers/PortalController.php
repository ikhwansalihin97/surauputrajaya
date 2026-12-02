<?php

namespace App\Http\Controllers;

use App\Models\Masjid;
use App\Models\Surau;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function index()
    {
        return view('portal.index');
    }

    /**
     * Direktori Awam Surau Berdaftar (maklumat umum sahaja, tanpa data sensitif)
     */
    public function direktori(Request $request)
    {
        $carian = trim((string) $request->query('carian', ''));
        $masjidId = $request->query('masjid_id');
        $kategori = trim((string) $request->query('kategori', ''));

        $query = Surau::untukDirektori()
            ->select([
                'id',
                'nama_surau',
                'kategori_surau',
                'masjid_id',
                'no_rujukan_jawi',
                'no_tel_surau',
                'alamat_surau',
                'kawasan_surau',
                'kawasan_lain',
                'jenis_bangunan',
                'tahun_didirikan',
            ])
            ->with('masjid:id,nama_masjid')
            ->orderBy('nama_surau');

        if ($carian !== '') {
            $query->where(function ($q) use ($carian) {
                $q->where('nama_surau', 'like', "%{$carian}%")
                    ->orWhere('alamat_surau', 'like', "%{$carian}%")
                    ->orWhere('kawasan_surau', 'like', "%{$carian}%")
                    ->orWhere('kawasan_lain', 'like', "%{$carian}%")
                    ->orWhere('no_rujukan_jawi', 'like', "%{$carian}%");
            });
        }

        if ($masjidId) {
            $query->where('masjid_id', (int) $masjidId);
        }

        if ($kategori !== '') {
            $query->where('kategori_surau', $kategori);
        }

        $senaraiSurau = $query->paginate(12)->withQueryString();
        $senaraiMasjid = Masjid::where('is_active', true)->orderBy('nama_masjid')->get(['id', 'nama_masjid']);
        $senaraiKategori = Surau::untukDirektori()
            ->whereNotNull('kategori_surau')
            ->where('kategori_surau', '!=', '')
            ->distinct()
            ->orderBy('kategori_surau')
            ->pluck('kategori_surau');

        return view('portal.direktori', compact(
            'senaraiSurau',
            'senaraiMasjid',
            'senaraiKategori',
            'carian',
            'masjidId',
            'kategori'
        ));
    }

    /**
     * Halaman Khusus Hubungi Kami (Maklumat Pejabat JAWI, Peta, Masjid Kariah & FAQ)
     */
    public function hubungi()
    {
        $senaraiMasjid = Masjid::where('is_active', true)
            ->orderBy('nama_masjid')
            ->get(['id', 'nama_masjid', 'alamat', 'no_tel']);
        $adaDirektoriSurau = Surau::adaDataDirektori();
        $masjidDirektoriIds = $adaDirektoriSurau
            ? Surau::untukDirektori()->whereNotNull('masjid_id')->distinct()->pluck('masjid_id')->all()
            : [];

        return view('portal.hubungi', compact('senaraiMasjid', 'adaDirektoriSurau', 'masjidDirektoriIds'));
    }
}
