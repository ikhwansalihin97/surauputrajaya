<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Agency;
use App\Models\Department;
use App\Models\Masjid;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * ============================================================
     * SENARAI PENGGUNA
     * ============================================================
     */
    public function index(Request $request)
    {
        $query = User::with([
            'roles',
            'agency',
            'department',
            'masjids',
        ]);

        // ========================================================
        // 1. CARIAN
        // ========================================================

        if ($request->filled('search')) {

            $search = trim($request->search);

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere(
                        'no_kad_pengenalan',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere('jawatan', 'like', "%{$search}%")
                    ->orWhere('gred', 'like', "%{$search}%")
                    ->orWhere(
                        'skim_perkhidmatan',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'no_telefon_pejabat',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'no_telefon_bimbit',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        // ========================================================
        // 2. FILTER ROLE
        // ========================================================

        if ($request->filled('role_id')) {

            $query->whereHas('roles', function ($q) use ($request) {

                $q->where('roles.id', $request->role_id);

            });
        }

        // ========================================================
        // 3. FILTER AGENSI
        // ========================================================

        if ($request->filled('agency_id')) {

            $query->where(
                'agency_id',
                $request->agency_id
            );
        }

        // ========================================================
        // 4. FILTER JABATAN
        // ========================================================

        if ($request->filled('department_id')) {

            $query->where(
                'department_id',
                $request->department_id
            );
        }

        // ========================================================
        // 5. FILTER STATUS
        // ========================================================

        if ($request->filled('status')) {

            if ($request->status === 'active') {

                $query->where('is_active', true);

            } elseif ($request->status === 'inactive') {

                $query->where('is_active', false);
            }
        }

        // ========================================================
        // 5B. FILTER STATUS 2FA
        // ========================================================

        if ($request->filled('two_fa')) {

            if ($request->two_fa === 'enabled') {

                $query->where('google2fa_enabled', true);

            } elseif ($request->two_fa === 'disabled') {

                $query->where('google2fa_enabled', false);
            }
        }

        // ========================================================
        // 5C. FILTER PENGAKTIFAN AKAUN
        // ========================================================

        if ($request->input('activation') === 'pending') {
            $query->whereNotNull('activation_token')->where('activation_token', '!=', '');
        }

        // ========================================================
        // 6. PER PAGE
        // ========================================================

        $perPage = (int) $request->input('per_page', 10);

        if (! in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $users = $query
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        // Statistik ringkas KPI pengurusan pengguna
        $stats = [
            'total'       => User::count(),
            'active'      => User::where('is_active', true)->count(),
            'inactive'    => User::where('is_active', false)->count(),
            'belum_aktif' => User::whereNotNull('activation_token')->where('activation_token', '!=', '')->count(),
            'two_fa'      => User::where('google2fa_enabled', true)->count(),
        ];

        // ========================================================
        // DATA UNTUK FILTER / MODAL
        // ========================================================

        $roles = Role::orderBy('name')->get();

        $agencies = Agency::where('is_active', true)
            ->with([
                'departments' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('name');
                }
            ])
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        $masjids = Masjid::where('is_active', true)
            ->orderBy('nama_masjid')
            ->get();

        return view(
            'admin.users.index',
            compact(
                'users',
                'stats',
                'roles',
                'agencies',
                'departments',
                'masjids'
            )
        );
    }


    /**
     * ============================================================
     * SIMPAN PENGGUNA BAHARU
     * ============================================================
     */
    public function store(Request $request)
    {
        $validated = $request->validate([

            // ----------------------------------------------------
            // MAKLUMAT PERIBADI
            // ----------------------------------------------------

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'no_kad_pengenalan' => [
                'required',
                'string',
                'max:20',
                'unique:users,no_kad_pengenalan',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'no_telefon_bimbit' => [
                'required',
                'string',
                'max:30',
            ],

            'no_telefon_pejabat' => [
                'nullable',
                'string',
                'max:30',
            ],

            // ----------------------------------------------------
            // PERKHIDMATAN
            // ----------------------------------------------------

            'jawatan' => [
                'required',
                'string',
                'max:255',
            ],

            'gred' => [
                'nullable',
                'string',
                'max:50',
            ],

            'skim_perkhidmatan' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status_perkhidmatan' => [
                'required',
                Rule::in([
                    'TETAP',
                    'KONTRAK',
                    'SAMBILAN',
                    'LAIN_LAIN',
                ]),
            ],

            'sambungan' => [
                'nullable',
                'string',
                'max:20',
            ],

            // ----------------------------------------------------
            // ORGANISASI
            // ----------------------------------------------------

            'agency_id' => [
                'nullable',
                'exists:agencies,id',
            ],

            'department_id' => [
                'nullable',
                'exists:departments,id',
            ],

            // ----------------------------------------------------
            // AKAUN
            // ----------------------------------------------------

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            // ----------------------------------------------------
            // ROLE
            // ----------------------------------------------------

            'roles' => [
                'required',
                'array',
                'min:1',
            ],

            'roles.*' => [
                'integer',
                'exists:roles,id',
            ],

            // ----------------------------------------------------
            // MASJID
            // ----------------------------------------------------

            'masjids' => [
                'nullable',
                'array',
            ],

            'masjids.*' => [
                'integer',
                'exists:masjids,id',
            ],
        ]);


        // ========================================================
        // SEMAK ROLE PENTADBIR MASJID
        // ========================================================

        $pentadbirMasjidRoleId = Role::where(
            'slug',
            'masjid'
        )->value('id');

        $isPentadbirMasjid = $pentadbirMasjidRoleId
            && in_array(
                $pentadbirMasjidRoleId,
                $validated['roles']
            );


        // ========================================================
        // CIPTA USER
        // ========================================================

        $user = User::create([

            'name' =>
                $validated['name'],

            'no_kad_pengenalan' =>
                $validated['no_kad_pengenalan'],

            'email' =>
                $validated['email'],

            'no_telefon_bimbit' =>
                $validated['no_telefon_bimbit'],

            'no_telefon_pejabat' =>
                $validated['no_telefon_pejabat'] ?? null,

            'jawatan' =>
                $validated['jawatan'],

            'gred' =>
                $validated['gred'] ?? null,

            'skim_perkhidmatan' =>
                $validated['skim_perkhidmatan'] ?? null,

            'status_perkhidmatan' =>
                $validated['status_perkhidmatan'],

            'sambungan' =>
                $validated['sambungan'] ?? null,

            'agency_id' =>
                $validated['agency_id'] ?? null,

            'department_id' =>
                $validated['department_id'] ?? null,

            'password' =>
                $validated['password'],

            'is_active' => true,
        ]);


        // ========================================================
        // ROLE
        // ========================================================

        $user->roles()->sync(
            $validated['roles']
        );


        // ========================================================
        // MASJID / KARIAH
        // HANYA UNTUK PENTADBIR MASJID
        // ========================================================

        if ($isPentadbirMasjid) {

            $user->masjids()->sync(
                $validated['masjids'] ?? []
            );

        } else {

            $user->masjids()->sync([]);
        }


        return back()->with(
            'success',
            'Pengguna baharu berjaya didaftarkan.'
        );
    }


    /**
     * ============================================================
     * KEMASKINI PENGGUNA
     * ============================================================
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'no_kad_pengenalan' => [
                'required',
                'string',
                'max:20',
                Rule::unique(
                    'users',
                    'no_kad_pengenalan'
                )->ignore($user->id),
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique(
                    'users',
                    'email'
                )->ignore($user->id),
            ],

            'no_telefon_bimbit' => [
                'required',
                'string',
                'max:30',
            ],

            'no_telefon_pejabat' => [
                'nullable',
                'string',
                'max:30',
            ],

            'jawatan' => [
                'required',
                'string',
                'max:255',
            ],

            'gred' => [
                'nullable',
                'string',
                'max:50',
            ],

            'skim_perkhidmatan' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status_perkhidmatan' => [
                'required',
                Rule::in([
                    'TETAP',
                    'KONTRAK',
                    'SAMBILAN',
                    'LAIN_LAIN',
                ]),
            ],

            'sambungan' => [
                'nullable',
                'string',
                'max:20',
            ],

            'agency_id' => [
                'nullable',
                'exists:agencies,id',
            ],

            'department_id' => [
                'nullable',
                'exists:departments,id',
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],

            'roles' => [
                'required',
                'array',
                'min:1',
            ],

            'roles.*' => [
                'integer',
                'exists:roles,id',
            ],

            'masjids' => [
                'nullable',
                'array',
            ],

            'masjids.*' => [
                'integer',
                'exists:masjids,id',
            ],
        ]);


        // ========================================================
        // SEMAK ROLE PENTADBIR MASJID
        // ========================================================

        $pentadbirMasjidRoleId = Role::where(
            'slug',
            'masjid'
        )->value('id');

        $isPentadbirMasjid =
            $pentadbirMasjidRoleId !== null
            && in_array(
                (int) $pentadbirMasjidRoleId,
                array_map(
                    'intval',
                    $validated['roles']
                ),
                true
            );


        // ========================================================
        // UPDATE USER
        // ========================================================

        $user->fill([
            'name' => $validated['name'],

            'no_kad_pengenalan' =>
                $validated['no_kad_pengenalan'],

            'email' =>
                $validated['email'],

            'no_telefon_bimbit' =>
                $validated['no_telefon_bimbit'],

            'no_telefon_pejabat' =>
                $validated['no_telefon_pejabat'] ?? null,

            'jawatan' =>
                $validated['jawatan'],

            'gred' =>
                $validated['gred'] ?? null,

            'skim_perkhidmatan' =>
                $validated['skim_perkhidmatan'] ?? null,

            'status_perkhidmatan' =>
                $validated['status_perkhidmatan'],

            'sambungan' =>
                $validated['sambungan'] ?? null,

            'agency_id' =>
                $validated['agency_id'] ?? null,

            'department_id' =>
                $validated['department_id'] ?? null,
        ]);


        // ========================================================
        // PASSWORD
        // ========================================================

        if (!empty($validated['password'])) {
            $user->password = $validated['password'];
        }


        // ========================================================
        // SIMPAN
        // ========================================================

        $user->save();


        // ========================================================
        // ROLE
        // ========================================================

        $user->roles()->sync(
            $validated['roles']
        );


        // ========================================================
        // MASJID
        // ========================================================

        if ($isPentadbirMasjid) {

            $user->masjids()->sync(
                $validated['masjids'] ?? []
            );

        } else {

            $user->masjids()->sync([]);
        }


        // ========================================================
        // SELESAI
        // ========================================================

        return back()->with(
            'success',
            'Maklumat pengguna berjaya dikemaskini.'
        );
    }

    /**
     * ============================================================
     * AKTIF / NYAHAKTIF AKAUN PENGGUNA
     * ============================================================
     */
    public function toggleStatus(Request $request, User $user)
    {
        if ($request->user()->id === $user->id) {
            return back()->with(
                'error',
                'Anda tidak dibenarkan menyahaktifkan akaun anda sendiri.'
            );
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $label = $user->is_active ? 'diaktifkan' : 'dinyahaktifkan';

        activity()
            ->useLog('kawalan_keselamatan')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'target_user_id' => $user->id,
                'target_email'   => $user->email,
                'is_active'      => $user->is_active,
                'ip_address'     => $request->ip(),
            ])
            ->log("Pentadbir Sistem '{$request->user()->name}' telah menukar status akaun '{$user->name}' ({$user->email}) kepada " . strtoupper($label) . '.');

        return back()->with(
            'success',
            "Akaun pengguna '{$user->name}' berjaya {$label}."
        );
    }

    /**
     * ============================================================
     * TETAPAN SEMULA GOOGLE AUTHENTICATOR (2FA)
     * ============================================================
     */
    public function reset2fa(Request $request, User $user)
    {
        if (!$user->google2fa_enabled && empty($user->google2fa_secret) && !$user->is_first_login) {
            return back()->with(
                'error',
                "Pengguna '{$user->name}' belum mengaktifkan Google Authenticator (2FA)."
            );
        }

        $user->google2fa_enabled = false;
        $user->google2fa_secret = null;
        $user->is_first_login = false;
        $user->save();

        activity()
            ->useLog('kawalan_keselamatan')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'target_user_id' => $user->id,
                'target_email'   => $user->email,
                'ip_address'     => $request->ip(),
            ])
            ->log("Pentadbir Sistem '{$request->user()->name}' telah menetapkan semula Google Authenticator (2FA) bagi akaun '{$user->name}' ({$user->email}).");

        return back()->with(
            'success',
            "Google Authenticator (2FA) bagi {$user->name} berjaya ditetapkan semula. Anda boleh mengaktifkan semula 2FA pada bila-bila masa."
        );
    }

    /**
     * ============================================================
     * AKTIFKAN SEMULA / WAJIBKAN GOOGLE AUTHENTICATOR (2FA)
     * ============================================================
     */
    public function enable2fa(Request $request, User $user)
    {
        if ($user->google2fa_enabled) {
            return back()->with(
                'error',
                "Google Authenticator (2FA) bagi '{$user->name}' telah pun aktif."
            );
        }

        if ($user->is_first_login) {
            return back()->with(
                'error',
                "Akaun '{$user->name}' telah ditetapkan untuk wajib mengimbas Kod QR 2FA pada log masuk seterusnya."
            );
        }

        $user->google2fa_enabled = false;
        $user->is_first_login = true;
        $user->save();

        activity()
            ->useLog('kawalan_keselamatan')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'target_user_id' => $user->id,
                'target_email'   => $user->email,
                'ip_address'     => $request->ip(),
            ])
            ->log("Pentadbir Sistem '{$request->user()->name}' telah mengaktifkan semula kewajipan Google Authenticator (2FA) bagi akaun '{$user->name}' ({$user->email}).");

        return back()->with(
            'success',
            "Fungsi Google Authenticator (2FA) bagi {$user->name} telah diaktifkan semula. Pada log masuk seterusnya, pengguna wajib mengimbas Kod QR 2FA sebelum mengakses sistem."
        );
    }

    /**
     * ============================================================
     * HANTAR SEMULA PAUTAN PENGAKTIFAN AKAUN (SAH 7 HARI)
     * ============================================================
     */
    public function resendActivation(Request $request, User $user)
    {
        if (empty($user->activation_token)) {
            return back()->with(
                'error',
                "Akaun pengguna '{$user->name}' telah pun diaktifkan sebelum ini."
            );
        }

        $tokenBaharu = $user->issueActivationToken();
        $activationUrl = route('account.activate', ['token' => $tokenBaharu]);
        $mailable = new \App\Mail\HantarSemulaPengaktifanMail($user, $activationUrl);
        $subjek = $mailable->envelope()->subject;

        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send($mailable);

            \App\Models\EmailLog::create([
                'recipient_email' => $user->email,
                'subject'         => $subjek,
                'mail_type'       => 'PENGAKTIFAN_AKAUN_SEMULA',
                'status'          => 'SENT',
                'sent_at'         => now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal menghantar semula e-mel pengaktifan (Admin): ' . $e->getMessage());

            \App\Models\EmailLog::create([
                'recipient_email' => $user->email,
                'subject'         => $subjek,
                'mail_type'       => 'PENGAKTIFAN_AKAUN_SEMULA',
                'status'          => 'FAILED',
                'error_message'   => $e->getMessage(),
                'sent_at'         => now(),
            ]);

            return back()->with(
                'error',
                "Pautan pengaktifan baharu dijana tetapi e-mel gagal dihantar kepada {$user->email}."
            );
        }

        activity()
            ->useLog('kawalan_keselamatan')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'target_user_id' => $user->id,
                'target_email'   => $user->email,
                'ip_address'     => $request->ip(),
            ])
            ->log("Pentadbir Sistem '{$request->user()->name}' telah menghantar semula pautan pengaktifan akaun (sah 7 hari) kepada '{$user->name}' ({$user->email}).");

        return back()->with(
            'success',
            "Pautan pengaktifan baharu (sah 7 hari) telah berjaya dihantar semula kepada {$user->name} ({$user->email})."
        );
    }
}