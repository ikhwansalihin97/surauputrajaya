<?php

namespace App\Http\Controllers\Surau;

use App\Http\Controllers\Controller;
use App\Models\Surau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Kemaskini terus maklumat rasmi surau oleh Pentadbir Surau.
 *
 * Identiti rasmi yang ditetapkan oleh Pentadbir JAWI (Nama Surau, Kategori,
 * Kariah Masjid & No. Rujukan JAWI) dikunci secara baca sahaja dan tidak boleh
 * diubah oleh Pentadbir Surau.
 */
class MaklumatController extends Controller
{
    public function edit()
    {
        $surau = $this->ownedSurau();
        $surau->load(['committees', 'masjid', 'application']);

        return view('surau.maklumat', compact('surau'));
    }

    public function update(Request $request)
    {
        $surau = $this->ownedSurau();
        $adalahDraf = $request->input('tindakan') === 'draf';
        $adalahSediaAda = $surau->isSediaAda();

        $wajibTeras = $adalahDraf ? 'nullable' : 'required';
        $wajibSejarah = ($adalahDraf || $adalahSediaAda) ? 'nullable' : 'required';

        $data = $request->validate([
            'no_tel_surau'            => ['nullable', 'regex:/^[0-9]+$/', 'max:30'],
            'alamat_surau'            => [$wajibTeras, 'string'],
            'alamat_surat'            => [$wajibTeras, 'string'],
            'kawasan_surau'           => [$wajibTeras, 'string', 'max:255'],
            'kawasan_lain'            => ['nullable', 'required_if:kawasan_surau,Lain-lain', 'string', 'max:255'],
            'jarak_surau_berdekatan'  => [$wajibSejarah, 'numeric', 'min:0', 'max:999'],
            'nama_surau_berdekatan'   => [$wajibSejarah, 'string', 'max:255'],
            'taraf_tapak'             => [$wajibTeras, 'string', 'max:255'],
            'no_lot_geran'            => ['nullable', 'string', 'max:255'],
            'jenis_bangunan'          => [$wajibTeras, 'string', 'max:255'],
            'tingkat_bangunan'        => [$wajibTeras, 'string', 'max:255'],
            'tahun_didirikan'         => [$wajibSejarah, 'integer', 'min:1800', 'max:' . date('Y')],
            'jumlah_perbelanjaan'     => [$wajibSejarah, 'numeric', 'min:0'],
            'nama_bank'               => ['nullable', 'string', 'max:255'],
            'no_akaun_bank'           => ['nullable', 'regex:/^[0-9]+$/', 'max:30'],
            'tarikh_pembukaan_akaun'  => ['nullable', 'date', 'before_or_equal:today'],
            'alamat_bank'             => ['nullable', 'string'],
            'sumber_kewangan'         => ['nullable', 'array'],
            'sumber_kewangan.*'       => ['nullable', 'string', 'max:255'],
            'penduduk_lelaki'         => [$wajibSejarah, 'integer', 'min:0'],
            'penduduk_perempuan'      => [$wajibSejarah, 'integer', 'min:0'],
            'kelas_pengajian_sebulan' => ['nullable', 'integer', 'min:0'],
            'ceramah_sebulan'         => ['nullable', 'integer', 'min:0'],
            'kelas_kanak_sebulan'     => ['nullable', 'integer', 'min:0'],
        ], [
            'no_tel_surau.regex'                     => 'No. telefon surau hanya boleh mengandungi nombor.',
            'no_akaun_bank.regex'                    => 'No. akaun bank hanya boleh mengandungi nombor.',
            'tarikh_pembukaan_akaun.before_or_equal' => 'Tarikh akaun bank dibuka tidak boleh melebihi hari ini.',
            'kawasan_lain.required_if'               => 'Sila nyatakan butiran tapak bagi kawasan Lain-lain.',
        ]);

        if ($bulanKonflik = $surau->semakKonflikTarikhPembukaanAkaun($data['tarikh_pembukaan_akaun'] ?? null)) {
            return back()->withInput()->withErrors([
                'tarikh_pembukaan_akaun' => "Tarikh akaun bank dibuka tidak boleh ditetapkan pada bulan {$bulanKonflik} kerana terdapat transaksi bank pada bulan terdahulu.",
            ]);
        }

        $data['sumber_kewangan'] = array_values(array_filter($data['sumber_kewangan'] ?? [], fn ($v) => trim((string) $v) !== ''));
        if (($data['kawasan_surau'] ?? null) !== 'Lain-lain') {
            $data['kawasan_lain'] = null;
        }
        foreach (['kelas_pengajian_sebulan', 'ceramah_sebulan', 'kelas_kanak_sebulan'] as $field) {
            $data[$field] = (int) ($data[$field] ?? 0);
        }

        $statusLama = $surau->status_maklumat;
        $surau->fill($data);

        if ($adalahDraf) {
            if ($statusLama !== 'DIKEMASKINI_SEPENUHNYA') {
                $surau->status_maklumat = $statusLama ?: 'BELUM_LENGKAP';
            }
            $surau->save();

            return redirect()->route('surau.maklumat.edit')
                ->with('maklumat_active_tab', $request->input('active_tab', 'tab-am'))
                ->with('success', 'Draf maklumat surau telah disimpan. Sila lengkapkan medan wajib dan tekan "Simpan & Lengkapkan Profil" apabila sedia.');
        }

        if (!$surau->isDirty() && $statusLama === 'DIKEMASKINI_SEPENUHNYA') {
            return redirect()->route('surau.maklumat.edit')
                ->with('success', 'Tiada perubahan untuk disimpan.');
        }

        $surau->status_maklumat = 'DIKEMASKINI_SEPENUHNYA';
        $surau->maklumat_dikemaskini_at = now();
        $surau->save();

        if (!$adalahSediaAda && $statusLama !== 'DIKEMASKINI_SEPENUHNYA') {
            return redirect()->route('surau.maklumat.edit')
                ->with('success', 'Maklumat surau telah berjaya disahkan sepenuhnya. Anda kini boleh meneruskan ke Papan Pemuka.')
                ->with('show_dashboard_cta', true);
        }

        if ($adalahSediaAda && $statusLama !== 'DIKEMASKINI_SEPENUHNYA' && $surau->committees()->count() < 3) {
            return redirect()->route('surau.maklumat.edit')
                ->with('success', 'Maklumat surau telah berjaya dikemaskini sepenuhnya. Langkah seterusnya: sila lengkapkan senarai Ahli Jawatankuasa (AJK) sedia ada.')
                ->with('show_ajk_cta', true);
        }

        return redirect()->route('surau.maklumat.edit')
            ->with('success', 'Maklumat surau telah berjaya dikemaskini sepenuhnya.');
    }

    private function ownedSurau(): Surau
    {
        $surau = Auth::user()->activeSurau();

        abort_unless($surau, 404, 'Tiada rekod surau berdaftar di bawah akaun anda.');

        return $surau;
    }
}
