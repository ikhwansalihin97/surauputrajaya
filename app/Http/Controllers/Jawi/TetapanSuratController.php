<?php

namespace App\Http\Controllers\Jawi;

use App\Http\Controllers\Controller;
use App\Models\Tetapan;
use App\Services\SuratPengesahanPendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Tetapan surat rasmi JAWI:
 * - Tetapan Umum (Kepala Surat, No. Rujukan Fail & Bilangan Seterusnya, Slogan Kerajaan & Penutup Tandatangan)
 * - Tab 1: Surat Pengesahan Pendaftaran Surau (boleh sunting isi + pemegang tempat + pratonton PDF)
 * - Tab 2: Surat Pentauliahan AJK (format statutori AGM Bil. 1)
 */
class TetapanSuratController extends Controller
{
    private const KUNCI = [
        'surat.no_rujukan_fail',
        'surat.bil_seterusnya',
        'surat.slogan_1',
        'surat.slogan_2',
        'surat.penutup_tandatangan',
        'surat.pautan_garis_panduan',
        'surat.salinan_kepada',
        'surat_pendaftaran.penerima',
        'surat_pendaftaran.tajuk',
        'surat_pendaftaran.kandungan',
        'surat_pendaftaran.salinan_kepada',
        'surat_pendaftaran.sk_auto_surau',
        'surat_pendaftaran.sk_auto_masjid',
    ];

    public function edit(Request $request)
    {
        $tetapan = collect(self::KUNCI)->mapWithKeys(fn ($k) => [$k => Tetapan::ambil($k)])->all();
        $kepalaSurat = Tetapan::ambil('surat.kepala_surat_path');
        $placeholders = SuratPengesahanPendaftaranService::PLACEHOLDERS;
        $tabAktif = in_array($request->query('tab'), ['pendaftaran', 'pentauliahan'], true)
            ? $request->query('tab')
            : session('tetapan_surat_tab', 'pendaftaran');

        return view('admin.jawi.tetapan-surat', compact('tetapan', 'kepalaSurat', 'placeholders', 'tabAktif'));
    }

    public function update(Request $request)
    {
        $tabAktif = in_array($request->input('active_tab'), ['pendaftaran', 'pentauliahan'], true)
            ? $request->input('active_tab')
            : 'pendaftaran';

        $data = $request->validate([
            // Tetapan Umum (dikongsi semua surat rasmi)
            'no_rujukan_fail'              => ['required', 'string', 'max:100'],
            'bil_seterusnya'               => ['required', 'integer', 'min:1', 'max:999999'],
            'slogan_1'                     => ['nullable', 'string', 'max:120'],
            'slogan_2'                     => ['nullable', 'string', 'max:120'],
            'penutup_tandatangan'          => ['required', 'string', 'max:120'],
            'kepala_surat'                 => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:4096'],
            'buang_kepala_surat'           => ['nullable', 'boolean'],
            // Tab 1: Surat Pengesahan Pendaftaran Surau
            'pendaftaran_penerima'         => ['required', 'string', 'max:500'],
            'pendaftaran_tajuk'            => ['required', 'string', 'max:300'],
            'pendaftaran_kandungan'        => ['required', 'string', 'max:5000'],
            'pendaftaran_salinan_kepada'   => ['nullable', 'string', 'max:3000'],
            'pendaftaran_sk_auto_surau'    => ['nullable', 'boolean'],
            'pendaftaran_sk_auto_masjid'   => ['nullable', 'boolean'],
            // Tab 2: Surat Pentauliahan AJK
            'pautan_garis_panduan'         => ['nullable', 'url', 'max:255'],
            'salinan_kepada'               => ['nullable', 'string', 'max:3000'],
        ], [], [
            'no_rujukan_fail'              => 'No. rujukan fail (Ruj. Kami)',
            'bil_seterusnya'               => 'Bilangan seterusnya',
            'slogan_1'                     => 'Slogan baris 1',
            'slogan_2'                     => 'Slogan baris 2',
            'penutup_tandatangan'          => 'Penutup tandatangan',
            'kepala_surat'                 => 'Kepala surat',
            'pendaftaran_penerima'         => 'Penerima surat (Pendaftaran)',
            'pendaftaran_tajuk'            => 'Tajuk surat (Pendaftaran)',
            'pendaftaran_kandungan'        => 'Kandungan surat (Pendaftaran)',
            'pendaftaran_salinan_kepada'   => 'Salinan kepada tambahan (Pendaftaran)',
            'pautan_garis_panduan'         => 'Pautan garis panduan',
            'salinan_kepada'               => 'Salinan kepada (Pentauliahan)',
        ]);

        // Simpan Tetapan Umum (dikongsi bersama semua surat rasmi)
        Tetapan::simpan('surat.no_rujukan_fail', trim($data['no_rujukan_fail']));
        Tetapan::simpan('surat.bil_seterusnya', (string) $data['bil_seterusnya']);
        Tetapan::simpan('surat.slogan_1', trim((string) ($data['slogan_1'] ?? '')));
        Tetapan::simpan('surat.slogan_2', trim((string) ($data['slogan_2'] ?? '')));
        Tetapan::simpan('surat.penutup_tandatangan', trim($data['penutup_tandatangan']));

        // Simpan Tab 1: Surat Pengesahan Pendaftaran Surau
        Tetapan::simpan('surat_pendaftaran.penerima', trim($data['pendaftaran_penerima']));
        Tetapan::simpan('surat_pendaftaran.tajuk', trim($data['pendaftaran_tajuk']));
        Tetapan::simpan('surat_pendaftaran.kandungan', trim($data['pendaftaran_kandungan']));
        Tetapan::simpan('surat_pendaftaran.salinan_kepada', trim((string) ($data['pendaftaran_salinan_kepada'] ?? '')));
        Tetapan::simpan('surat_pendaftaran.sk_auto_surau', $request->boolean('pendaftaran_sk_auto_surau') ? '1' : '0');
        Tetapan::simpan('surat_pendaftaran.sk_auto_masjid', $request->boolean('pendaftaran_sk_auto_masjid') ? '1' : '0');

        // Simpan Tab 2: Surat Pentauliahan AJK
        Tetapan::simpan('surat.pautan_garis_panduan', $data['pautan_garis_panduan'] ?? '');
        Tetapan::simpan('surat.salinan_kepada', trim((string) ($data['salinan_kepada'] ?? '')));

        $lama = Tetapan::ambil('surat.kepala_surat_path');
        if ($request->hasFile('kepala_surat') || $request->boolean('buang_kepala_surat')) {
            if ($lama) {
                Storage::disk('public')->delete($lama);
            }
            Tetapan::simpan('surat.kepala_surat_path', $request->hasFile('kepala_surat')
                ? $request->file('kepala_surat')->store('tetapan', 'public')
                : null);
        }

        activity()->useLog('jawi')->causedBy(Auth::user())->log('Tetapan surat rasmi JAWI (Pendaftaran Surau & Pentauliahan AJK) dikemaskini.');

        return redirect()
            ->route('admin.jawi.tetapan-surat.edit', ['tab' => $tabAktif])
            ->with('tetapan_surat_tab', $tabAktif)
            ->with('success', 'Tetapan surat rasmi JAWI telah berjaya disimpan.');
    }

    /**
     * Jana pratonton contoh PDF Surat Pengesahan Pendaftaran Surau (tanpa mengubah nombor turutan).
     */
    public function pratontonPendaftaran(SuratPengesahanPendaftaranService $surat)
    {
        return $surat->pdfPratonton(Auth::user())->stream('Pratonton-Surat-Pengesahan-Pendaftaran.pdf');
    }

    /**
     * Tetapkan semula kandungan Surat Pengesahan Pendaftaran ke templat lalai (bilangan turutan dikekalkan).
     */
    public function resetPendaftaran()
    {
        foreach ([
            'surat_pendaftaran.penerima',
            'surat_pendaftaran.tajuk',
            'surat_pendaftaran.kandungan',
            'surat_pendaftaran.salinan_kepada',
            'surat_pendaftaran.sk_auto_surau',
            'surat_pendaftaran.sk_auto_masjid',
        ] as $kunci) {
            Tetapan::simpan($kunci, Tetapan::LALAI[$kunci]);
        }

        activity()->useLog('jawi')->causedBy(Auth::user())->log('Templat Surat Pengesahan Pendaftaran Surau ditetapkan semula ke format lalai.');

        return redirect()
            ->route('admin.jawi.tetapan-surat.edit', ['tab' => 'pendaftaran'])
            ->with('success', 'Templat Surat Pengesahan Pendaftaran Surau telah ditetapkan semula kepada format lalai (nombor turutan dikekalkan).');
    }
}
