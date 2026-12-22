<?php

namespace App\Http\Controllers\Jawi;

use App\Http\Controllers\Controller;
use App\Mail\PentadbirSurauSediaAdaMail;
use App\Mail\PeringatanLengkapProfilSurauMail;
use App\Models\EmailLog;
use App\Models\Masjid;
use App\Models\Role;
use App\Models\Surau;
use App\Models\SurauCommittee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Pendaftaran surau sedia ada oleh Pentadbir JAWI.
 *
 * Hanya maklumat asas (nama, kategori, kariah, no. rujukan JAWI) dan
 * Pentadbir Surau diisi di sini. Pentadbir Surau kemudiannya melengkapkan
 * maklumat surau dan senarai AJK sendiri.
 */
class SurauController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $statusProfil = strtoupper(trim((string) $request->query('status_profil', '')));

        $scopeBelumAktif = fn ($q) => $q->whereHas('user', fn ($u) => $u->whereNotNull('activation_token')->where('activation_token', '!=', ''));
        $scopeBelumLengkap = fn ($q) => $q->where(function ($sub) {
            $sub->whereNull('status_maklumat')->orWhere('status_maklumat', '!=', 'DIKEMASKINI_SEPENUHNYA');
        });
        $scopeLengkap = fn ($q) => $q->where('status_maklumat', 'DIKEMASKINI_SEPENUHNYA');

        $query = Surau::with(['masjid', 'user'])
            ->withCount(['committees', 'pertukaranPentadbir as pertukaran_menunggu_count' => fn ($q) => $q->where('status', 'MENUNGGU')])
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('nama_surau', 'like', "%{$search}%")
                    ->orWhere('no_rujukan_jawi', 'like', "%{$search}%");
            }));

        if ($statusProfil === 'BELUM_AKTIF') {
            $scopeBelumAktif($query);
        } elseif ($statusProfil === 'BELUM_LENGKAP') {
            $scopeBelumLengkap($query);
        } elseif ($statusProfil === 'LENGKAP') {
            $scopeLengkap($query);
        } else {
            $statusProfil = '';
        }

        $kiraanStatus = [
            'semua'         => Surau::count(),
            'belum_aktif'   => Surau::where($scopeBelumAktif)->count(),
            'belum_lengkap' => Surau::where($scopeBelumLengkap)->count(),
            'lengkap'       => Surau::where($scopeLengkap)->count(),
        ];

        $suraus = $query
            ->orderBy('nama_surau')
            ->paginate(20)
            ->withQueryString();

        return view('admin.jawi.surau.index', compact('suraus', 'search', 'statusProfil', 'kiraanStatus'));
    }

    public function create()
    {
        $masjids = Masjid::where('is_active', true)->orderBy('nama_masjid')->get();

        $users = User::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'no_kad_pengenalan']);

        return view('admin.jawi.surau.create', compact('masjids', 'users'));
    }

    public function show(Surau $surau)
    {
        $surau->load([
            'masjid',
            'user',
            'committees',
            'agmSesi.mesyuarat',
            'pertukaranPentadbir.kepada',
            'application',
        ]);

        $sesiSemasa = $surau->sesiSemasa();
        $penamaAkaun = $surau->penamaAkaunSemasa();
        $penamaJson = $surau->penama_akaun ? json_decode($surau->penama_akaun, true) : null;
        $masjids = Masjid::where('is_active', true)->orderBy('nama_masjid')->get();

        return view('admin.jawi.surau.show', compact('surau', 'sesiSemasa', 'penamaAkaun', 'penamaJson', 'masjids'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_surau'             => ['required', 'string', 'max:255'],
            'kategori_surau'         => ['required', Rule::in(['Surau Jumaat', 'Surau Komuniti'])],
            'masjid_id'              => ['required', 'exists:masjids,id'],
            'no_rujukan_jawi'        => ['required', 'string', 'max:100', 'unique:suraus,no_rujukan_jawi'],
            'surat_pendaftaran_lama' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],

            'pentadbir_jenis'   => ['required', Rule::in(['SEDIA_ADA', 'BAHARU'])],
            'pentadbir_user_id' => ['required_if:pentadbir_jenis,SEDIA_ADA', 'nullable', 'exists:users,id'],

            'pentadbir_nama'    => ['required_if:pentadbir_jenis,BAHARU', 'nullable', 'string', 'max:255'],
            'pentadbir_ic'      => ['required_if:pentadbir_jenis,BAHARU', 'nullable', 'regex:/^[0-9]{12}$/', 'unique:users,no_kad_pengenalan'],
            'pentadbir_email'   => ['required_if:pentadbir_jenis,BAHARU', 'nullable', 'email', 'max:255', 'unique:users,email'],
            'pentadbir_tel'     => ['required_if:pentadbir_jenis,BAHARU', 'nullable', 'regex:/^[0-9]+$/', 'max:30'],
            'pentadbir_jawatan' => ['required', Rule::in(SurauCommittee::JAWATAN)],
        ], [
            'no_rujukan_jawi.unique'        => 'No. rujukan JAWI ini telah digunakan oleh surau lain.',
            'surat_pendaftaran_lama.mimes'  => 'Salinan surat pendaftaran lama mestilah dalam format PDF, JPG atau PNG.',
            'surat_pendaftaran_lama.max'    => 'Saiz fail salinan surat pendaftaran lama tidak boleh melebihi 5MB.',
            'pentadbir_user_id.required_if' => 'Sila pilih pengguna sedia ada sebagai Pentadbir Surau.',
            'pentadbir_nama.required_if'    => 'Nama Pentadbir Surau wajib diisi.',
            'pentadbir_ic.required_if'      => 'No. kad pengenalan Pentadbir Surau wajib diisi.',
            'pentadbir_ic.regex'            => 'No. kad pengenalan mestilah 12 digit nombor.',
            'pentadbir_ic.unique'           => 'No. kad pengenalan ini telah berdaftar. Sila pilih "Pengguna Sedia Ada".',
            'pentadbir_email.required_if'   => 'E-mel Pentadbir Surau wajib diisi.',
            'pentadbir_email.unique'        => 'E-mel ini telah berdaftar. Sila pilih "Pengguna Sedia Ada".',
            'pentadbir_tel.required_if'     => 'No. telefon Pentadbir Surau wajib diisi.',
            'pentadbir_tel.regex'           => 'No. telefon hanya boleh mengandungi nombor.',
            'pentadbir_jawatan.required'    => 'Sila pilih jawatan Pentadbir Surau dalam AJK.',
            'pentadbir_jawatan.in'          => 'Jawatan Pentadbir Surau tidak sah.',
        ]);

        $isNewUser = $data['pentadbir_jenis'] === 'BAHARU';

        // Rekod lama mungkin menyimpan No. K/P dengan tanda '-'
        if ($isNewUser && User::whereRaw("REPLACE(no_kad_pengenalan, '-', '') = ?", [$data['pentadbir_ic']])->exists()) {
            return back()->withInput()->withErrors([
                'pentadbir_ic' => 'No. kad pengenalan ini telah berdaftar. Sila pilih "Pengguna Sedia Ada".',
            ]);
        }

        $activationToken = $isNewUser ? Str::random(64) : null;
        $suratLamaPath = $request->hasFile('surat_pendaftaran_lama')
            ? $request->file('surat_pendaftaran_lama')->store('surat-pendaftaran-lama', 'local')
            : null;

        [$surau, $user] = DB::transaction(function () use ($data, $isNewUser, $activationToken, $suratLamaPath) {
            if ($isNewUser) {
                $user = User::create([
                    'name'                => $data['pentadbir_nama'],
                    'no_kad_pengenalan'   => $data['pentadbir_ic'],
                    'email'               => $data['pentadbir_email'],
                    'no_telefon_bimbit'   => $data['pentadbir_tel'],
                    'jawatan'             => $data['pentadbir_jawatan'] ?: 'Pentadbir Surau',
                    'status_perkhidmatan' => 'LAIN_LAIN',
                    'password'            => Hash::make(Str::random(40)),
                    'is_active'           => true,
                    'is_first_login'      => true,
                    'activation_token'    => $activationToken,
                ]);
            } else {
                $user = User::findOrFail($data['pentadbir_user_id']);
            }

            $surauRole = Role::firstOrCreate(['slug' => 'surau'], ['name' => 'Pentadbir Surau']);
            $user->roles()->syncWithoutDetaching([$surauRole->id]);

            $surau = Surau::create([
                'nama_surau'                  => $data['nama_surau'],
                'kategori_surau'              => $data['kategori_surau'],
                'masjid_id'                   => $data['masjid_id'],
                'no_rujukan_jawi'             => $data['no_rujukan_jawi'],
                'surat_pendaftaran_lama_path' => $suratLamaPath,
                'user_id'                     => $user->id,
                'created_by'                  => Auth::id(),
            ]);

            // Pentadbir Surau turut disenaraikan sebagai AJK mengikut jawatan yang dipilih
            $surau->committees()->create($surau->pentadbirSebagaiAjk($data['pentadbir_jawatan']));

            return [$surau, $user];
        });

        activity()
            ->useLog('surau')
            ->causedBy(Auth::user())
            ->performedOn($surau)
            ->log("Surau sedia ada '{$surau->nama_surau}' ({$surau->no_rujukan_jawi}) didaftarkan dengan Pentadbir Surau '{$user->name}'.");

        $this->notifyPentadbir($surau->load('masjid'), $user, $activationToken);

        $mesej = $isNewUser
            ? "Surau '{$surau->nama_surau}' berjaya didaftarkan. Pautan pengaktifan akaun telah dihantar kepada {$user->email}."
            : "Surau '{$surau->nama_surau}' berjaya didaftarkan dan ditambah kepada akaun {$user->name}.";

        return redirect()->route('admin.jawi.surau.index')->with('success', $mesej);
    }

    /**
     * Kemaskini identiti rasmi surau (Nama, Kategori, Kariah, No. Rujukan JAWI) & salinan surat pendaftaran lama oleh JAWI.
     */
    public function updateIdentiti(Request $request, Surau $surau)
    {
        $data = $request->validate([
            'nama_surau'             => ['required', 'string', 'max:255'],
            'kategori_surau'         => ['required', Rule::in(['Surau Jumaat', 'Surau Komuniti'])],
            'masjid_id'              => ['required', 'exists:masjids,id'],
            'no_rujukan_jawi'        => ['required', 'string', 'max:100', Rule::unique('suraus', 'no_rujukan_jawi')->ignore($surau->id)],
            'surat_pendaftaran_lama' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'buang_surat_lama'       => ['nullable', 'boolean'],
        ], [
            'no_rujukan_jawi.unique'       => 'No. rujukan JAWI ini telah digunakan oleh surau lain.',
            'surat_pendaftaran_lama.mimes' => 'Salinan surat pendaftaran lama mestilah dalam format PDF, JPG atau PNG.',
            'surat_pendaftaran_lama.max'   => 'Saiz fail salinan surat pendaftaran lama tidak boleh melebihi 5MB.',
        ]);

        $surau->nama_surau = trim($data['nama_surau']);
        $surau->kategori_surau = $data['kategori_surau'];
        $surau->masjid_id = $data['masjid_id'];
        $surau->no_rujukan_jawi = trim($data['no_rujukan_jawi']);

        if ($request->hasFile('surat_pendaftaran_lama') || $request->boolean('buang_surat_lama')) {
            if ($surau->surat_pendaftaran_lama_path && Storage::disk('local')->exists($surau->surat_pendaftaran_lama_path)) {
                Storage::disk('local')->delete($surau->surat_pendaftaran_lama_path);
            }
            $surau->surat_pendaftaran_lama_path = $request->hasFile('surat_pendaftaran_lama')
                ? $request->file('surat_pendaftaran_lama')->store('surat-pendaftaran-lama', 'local')
                : null;
        }

        $surau->save();

        activity()
            ->useLog('surau')
            ->causedBy(Auth::user())
            ->performedOn($surau)
            ->log("Identiti rasmi surau '{$surau->nama_surau}' ({$surau->no_rujukan_jawi}) dikemaskini oleh Pentadbir JAWI.");

        return redirect()
            ->route('admin.jawi.surau.show', $surau)
            ->with('success', 'Identiti rasmi surau & rekod surat pendaftaran telah berjaya dikemaskini.');
    }

    /**
     * Muat turun / papar salinan surat pendaftaran lama JAWI (terkawal mengikut peranan).
     */
    public function muatTurunSuratLama(Surau $surau)
    {
        $user = Auth::user();
        $activeRole = strtolower((string) (session('active_role') ?? $user->roles->first()?->slug ?? ''));

        $dibenarkan = false;
        if (in_array($activeRole, ['admin', 'jawi'], true) || $user->hasRole('admin') || $user->hasRole('jawi')) {
            $dibenarkan = true;
        } elseif ($activeRole === 'masjid' || $user->hasRole('masjid')) {
            $masjidIds = $user->masjids()->pluck('masjids.id')->all();
            $dibenarkan = in_array((int) $surau->masjid_id, array_map('intval', $masjidIds), true);
        } else {
            $surauAktif = $user->activeSurau();
            $dibenarkan = $surauAktif && (int) $surauAktif->id === (int) $surau->id;
        }

        abort_unless($dibenarkan, 403, 'Anda tidak dibenarkan mengakses dokumen pendaftaran surau ini.');
        abort_unless(
            $surau->adaSuratPendaftaranLama() && Storage::disk('local')->exists($surau->surat_pendaftaran_lama_path),
            404,
            'Salinan surat pendaftaran lama belum dimuat naik bagi surau ini.'
        );

        $laluanPenuh = Storage::disk('local')->path($surau->surat_pendaftaran_lama_path);
        $ext = pathinfo($laluanPenuh, PATHINFO_EXTENSION) ?: 'pdf';
        $namaFail = 'Surat-Pendaftaran-JAWI-' . Str::slug($surau->nama_surau ?: 'surau') . '.' . $ext;

        return response()->file($laluanPenuh, [
            'Content-Disposition' => 'inline; filename="' . $namaFail . '"',
        ]);
    }

    /**
     * Hantar semula pautan pengaktifan (jika akaun belum aktif) atau e-mel peringatan
     * pelengkapan/pengesahan profil kepada Pentadbir Surau semasa.
     */
    public function hantarPeringatan(Surau $surau)
    {
        $surau->load(['user', 'masjid']);
        $user = $surau->user;

        if (!$user || !filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return redirect()
                ->route('admin.jawi.surau.show', $surau)
                ->with('error', 'Pentadbir Surau tidak mempunyai alamat e-mel yang sah.');
        }

        // Kes A: Akaun Pentadbir Surau belum diaktifkan -> jana token baharu (sah 7 hari) & hantar pautan pengaktifan
        if (filled($user->activation_token)) {
            $tokenBaharu = Str::random(64);
            $user->activation_token = $tokenBaharu;
            $user->is_first_login = true;
            $user->save();

            $this->notifyPentadbir($surau, $user, $tokenBaharu);

            activity()
                ->useLog('surau')
                ->causedBy(Auth::user())
                ->performedOn($surau)
                ->log("Pautan pengaktifan akaun Pentadbir Surau dihantar semula kepada {$user->email}.");

            return redirect()
                ->route('admin.jawi.surau.show', $surau)
                ->with('success', "Pautan pengaktifan akaun baharu (sah 7 hari) telah dihantar semula kepada {$user->email}.");
        }

        // Kes B: Akaun sudah aktif tetapi profil surau belum dikemaskini/disahkan sepenuhnya
        if ($surau->status_maklumat === 'DIKEMASKINI_SEPENUHNYA') {
            return redirect()
                ->route('admin.jawi.surau.show', $surau)
                ->with('success', 'Akaun Pentadbir Surau telah aktif dan profil surau sudah lengkap sepenuhnya.');
        }

        $mail = new PeringatanLengkapProfilSurauMail($surau, $user, route('surau.maklumat.edit'));
        $subject = $mail->envelope()->subject;

        try {
            Mail::to($user->email)->send($mail);
            $status = 'SENT';
            $error = null;
        } catch (\Throwable $e) {
            Log::error('Gagal hantar e-mel peringatan profil surau: ' . $e->getMessage());
            $status = 'FAILED';
            $error = $e->getMessage();
        }

        EmailLog::create([
            'application_id' => $surau->application_id,
            'mail_type'      => 'PERINGATAN_PROFIL_SURAU',
            'to_email'       => json_encode([$user->email]),
            'subject'        => $subject,
            'status'         => $status,
            'error_message'  => $error,
            'sent_at'        => $status === 'SENT' ? now() : null,
        ]);

        activity()
            ->useLog('surau')
            ->causedBy(Auth::user())
            ->performedOn($surau)
            ->log("E-mel peringatan pelengkapan profil surau dihantar kepada {$user->email}.");

        return redirect()
            ->route('admin.jawi.surau.show', $surau)
            ->with('success', "E-mel peringatan pelengkapan profil surau telah dihantar kepada {$user->email}.");
    }

    private function notifyPentadbir(Surau $surau, User $user, ?string $activationToken): void
    {
        if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $activationUrl = $activationToken ? url('/activate/' . $activationToken) : null;
        $mail = new PentadbirSurauSediaAdaMail($surau, $user, $activationUrl);
        $subject = $mail->envelope()->subject;

        try {
            Mail::to($user->email)->send($mail);
            $status = 'SENT';
            $error  = null;
        } catch (\Throwable $e) {
            Log::error('Gagal hantar e-mel Pentadbir Surau sedia ada: ' . $e->getMessage());
            $status = 'FAILED';
            $error  = $e->getMessage();
        }

        EmailLog::create([
            'application_id' => null,
            'mail_type'      => $activationToken ? 'PENGAKTIFAN_AKAUN' : 'PENTADBIR_SURAU_SEDIA_ADA',
            'to_email'       => json_encode([$user->email]),
            'subject'        => $subject,
            'status'         => $status,
            'error_message'  => $error,
            'sent_at'        => $status === 'SENT' ? now() : null,
        ]);
    }
}
