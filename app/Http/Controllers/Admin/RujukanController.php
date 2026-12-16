<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Department;
use App\Models\Masjid;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RujukanController extends Controller
{
    /**
     * Hab Penyelenggaraan Jadual Rujukan (Masjid, Agensi, Jabatan, Peranan).
     */
    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['masjid', 'agensi', 'jabatan', 'peranan'], true)
            ? $request->query('tab')
            : 'masjid';

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');
        $agencyFilter = $request->query('agency_id', '');

        // Ringkasan jumlah untuk badge tab & kad statistik
        $counts = [
            'masjid'        => Masjid::count(),
            'masjid_aktif'  => Masjid::where('is_active', true)->count(),
            'agensi'        => Agency::count(),
            'agensi_aktif'  => Agency::where('is_active', true)->count(),
            'jabatan'       => Department::count(),
            'jabatan_aktif' => Department::where('is_active', true)->count(),
            'peranan'       => Role::count(),
        ];

        // 1. Senarai Masjid / Kariah
        $masjidQuery = Masjid::withCount(['suraus', 'applications', 'users']);
        if ($tab === 'masjid') {
            if ($search !== '') {
                $masjidQuery->where(function ($q) use ($search) {
                    $q->where('nama_masjid', 'like', "%{$search}%")
                      ->orWhere('alamat', 'like', "%{$search}%")
                      ->orWhere('no_tel', 'like', "%{$search}%");
                });
            }
            if ($status === 'active') {
                $masjidQuery->where('is_active', true);
            } elseif ($status === 'inactive') {
                $masjidQuery->where('is_active', false);
            }
        }
        $masjids = $masjidQuery->orderBy('nama_masjid')->get();

        // 2. Senarai Agensi
        $agensiQuery = Agency::withCount(['departments', 'users']);
        if ($tab === 'agensi') {
            if ($search !== '') {
                $agensiQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }
            if ($status === 'active') {
                $agensiQuery->where('is_active', true);
            } elseif ($status === 'inactive') {
                $agensiQuery->where('is_active', false);
            }
        }
        $agencies = $agensiQuery->orderBy('name')->get();

        // Dropdown semua agensi (untuk borang & filter jabatan)
        $allAgencies = Agency::orderBy('name')->get();

        // 3. Senarai Bahagian / Jabatan
        $jabatanQuery = Department::with('agency')->withCount('users');
        if ($tab === 'jabatan') {
            if ($search !== '') {
                $jabatanQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }
            if ($agencyFilter !== '') {
                $jabatanQuery->where('agency_id', $agencyFilter);
            }
            if ($status === 'active') {
                $jabatanQuery->where('is_active', true);
            } elseif ($status === 'inactive') {
                $jabatanQuery->where('is_active', false);
            }
        }
        $departments = $jabatanQuery->orderBy('agency_id')->orderBy('name')->get();

        // 4. Senarai Peranan Sistem
        $roles = Role::withCount('users')->orderBy('id')->get();

        return view('admin.rujukan.index', compact(
            'tab',
            'search',
            'status',
            'agencyFilter',
            'counts',
            'masjids',
            'agencies',
            'allAgencies',
            'departments',
            'roles'
        ));
    }

    // =========================================================================
    // 1. MASJID / KARIAH
    // =========================================================================

    public function storeMasjid(Request $request)
    {
        $validated = $request->validate([
            'nama_masjid' => ['required', 'string', 'max:255', 'unique:masjids,nama_masjid'],
            'alamat'      => ['nullable', 'string', 'max:1000'],
            'no_tel'      => ['nullable', 'string', 'max:50'],
        ], [
            'nama_masjid.required' => 'Nama masjid wajib diisi.',
            'nama_masjid.unique'   => 'Nama masjid ini telah wujud dalam sistem.',
        ]);

        $masjid = Masjid::create([
            'nama_masjid' => trim($validated['nama_masjid']),
            'alamat'      => $validated['alamat'] ? trim($validated['alamat']) : null,
            'no_tel'      => $validated['no_tel'] ? trim($validated['no_tel']) : null,
            'is_active'   => true,
        ]);

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($masjid)
            ->log("Pentadbir Sistem menambah rekod rujukan Masjid/Kariah baharu: '{$masjid->nama_masjid}'.");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'masjid'])
            ->with('success', "Masjid '{$masjid->nama_masjid}' berjaya ditambah.");
    }

    public function updateMasjid(Request $request, Masjid $masjid)
    {
        $validated = $request->validate([
            'nama_masjid' => ['required', 'string', 'max:255', Rule::unique('masjids', 'nama_masjid')->ignore($masjid->id)],
            'alamat'      => ['nullable', 'string', 'max:1000'],
            'no_tel'      => ['nullable', 'string', 'max:50'],
        ], [
            'nama_masjid.required' => 'Nama masjid wajib diisi.',
            'nama_masjid.unique'   => 'Nama masjid ini telah wujud dalam sistem.',
        ]);

        $masjid->update([
            'nama_masjid' => trim($validated['nama_masjid']),
            'alamat'      => $validated['alamat'] ? trim($validated['alamat']) : null,
            'no_tel'      => $validated['no_tel'] ? trim($validated['no_tel']) : null,
        ]);

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($masjid)
            ->log("Pentadbir Sistem mengemaskini rekod rujukan Masjid/Kariah: '{$masjid->nama_masjid}'.");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'masjid'])
            ->with('success', "Maklumat '{$masjid->nama_masjid}' berjaya dikemaskini.");
    }

    public function toggleMasjid(Request $request, Masjid $masjid)
    {
        $masjid->is_active = !$masjid->is_active;
        $masjid->save();

        $label = $masjid->is_active ? 'diaktifkan' : 'dinyahaktifkan';

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($masjid)
            ->log("Rekod rujukan Masjid/Kariah '{$masjid->nama_masjid}' telah {$label}.");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'masjid'])
            ->with('success', "Masjid '{$masjid->nama_masjid}' berjaya {$label}.");
    }

    // =========================================================================
    // 2. AGENSI
    // =========================================================================

    public function storeAgensi(Request $request)
    {
        $validated = $request->validate([
            'code'        => ['required', 'string', 'max:50', 'unique:agencies,code'],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'code.required' => 'Kod agensi wajib diisi.',
            'code.unique'   => 'Kod agensi ini telah digunakan.',
            'name.required' => 'Nama agensi wajib diisi.',
        ]);

        $agency = Agency::create([
            'code'        => strtoupper(trim($validated['code'])),
            'name'        => trim($validated['name']),
            'description' => $validated['description'] ? trim($validated['description']) : null,
            'is_active'   => true,
        ]);

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($agency)
            ->log("Pentadbir Sistem menambah rekod rujukan Agensi baharu: '{$agency->name}' ({$agency->code}).");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'agensi'])
            ->with('success', "Agensi '{$agency->name}' berjaya ditambah.");
    }

    public function updateAgensi(Request $request, Agency $agency)
    {
        $validated = $request->validate([
            'code'        => ['required', 'string', 'max:50', Rule::unique('agencies', 'code')->ignore($agency->id)],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'code.required' => 'Kod agensi wajib diisi.',
            'code.unique'   => 'Kod agensi ini telah digunakan.',
            'name.required' => 'Nama agensi wajib diisi.',
        ]);

        $agency->update([
            'code'        => strtoupper(trim($validated['code'])),
            'name'        => trim($validated['name']),
            'description' => $validated['description'] ? trim($validated['description']) : null,
        ]);

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($agency)
            ->log("Pentadbir Sistem mengemaskini rekod rujukan Agensi: '{$agency->name}' ({$agency->code}).");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'agensi'])
            ->with('success', "Maklumat Agensi '{$agency->name}' berjaya dikemaskini.");
    }

    public function toggleAgensi(Request $request, Agency $agency)
    {
        $agency->is_active = !$agency->is_active;
        $agency->save();

        $label = $agency->is_active ? 'diaktifkan' : 'dinyahaktifkan';

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($agency)
            ->log("Rekod rujukan Agensi '{$agency->name}' ({$agency->code}) telah {$label}.");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'agensi'])
            ->with('success', "Agensi '{$agency->name}' berjaya {$label}.");
    }

    // =========================================================================
    // 3. BAHAGIAN / JABATAN
    // =========================================================================

    public function storeJabatan(Request $request)
    {
        $validated = $request->validate([
            'agency_id'   => ['required', 'integer', 'exists:agencies,id'],
            'code'        => [
                'required',
                'string',
                'max:50',
                Rule::unique('departments', 'code')->where(fn ($q) => $q->where('agency_id', $request->input('agency_id'))),
            ],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'agency_id.required' => 'Agensi induk wajib dipilih.',
            'code.required'      => 'Kod bahagian wajib diisi.',
            'code.unique'        => 'Kod bahagian ini telah digunakan di bawah agensi yang dipilih.',
            'name.required'      => 'Nama bahagian/jabatan wajib diisi.',
        ]);

        $department = Department::create([
            'agency_id'   => $validated['agency_id'],
            'code'        => strtoupper(trim($validated['code'])),
            'name'        => trim($validated['name']),
            'description' => $validated['description'] ? trim($validated['description']) : null,
            'is_active'   => true,
        ]);

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($department)
            ->log("Pentadbir Sistem menambah rekod rujukan Bahagian/Jabatan baharu: '{$department->name}' ({$department->code}).");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'jabatan'])
            ->with('success', "Bahagian '{$department->name}' berjaya ditambah.");
    }

    public function updateJabatan(Request $request, Department $department)
    {
        $validated = $request->validate([
            'agency_id'   => ['required', 'integer', 'exists:agencies,id'],
            'code'        => [
                'required',
                'string',
                'max:50',
                Rule::unique('departments', 'code')
                    ->where(fn ($q) => $q->where('agency_id', $request->input('agency_id')))
                    ->ignore($department->id),
            ],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'agency_id.required' => 'Agensi induk wajib dipilih.',
            'code.required'      => 'Kod bahagian wajib diisi.',
            'code.unique'        => 'Kod bahagian ini telah digunakan di bawah agensi yang dipilih.',
            'name.required'      => 'Nama bahagian/jabatan wajib diisi.',
        ]);

        $department->update([
            'agency_id'   => $validated['agency_id'],
            'code'        => strtoupper(trim($validated['code'])),
            'name'        => trim($validated['name']),
            'description' => $validated['description'] ? trim($validated['description']) : null,
        ]);

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($department)
            ->log("Pentadbir Sistem mengemaskini rekod rujukan Bahagian/Jabatan: '{$department->name}' ({$department->code}).");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'jabatan'])
            ->with('success', "Maklumat Bahagian '{$department->name}' berjaya dikemaskini.");
    }

    public function toggleJabatan(Request $request, Department $department)
    {
        $department->is_active = !$department->is_active;
        $department->save();

        $label = $department->is_active ? 'diaktifkan' : 'dinyahaktifkan';

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($department)
            ->log("Rekod rujukan Bahagian/Jabatan '{$department->name}' ({$department->code}) telah {$label}.");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'jabatan'])
            ->with('success', "Bahagian '{$department->name}' berjaya {$label}.");
    }

    // =========================================================================
    // 4. PERANAN SISTEM (NAMA PAPARAN SAHAJA — SLUG DILINDUNGI)
    // =========================================================================

    public function updatePeranan(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('roles', 'name')->ignore($role->id)],
        ], [
            'name.required' => 'Nama paparan peranan wajib diisi.',
            'name.unique'   => 'Nama peranan ini telah digunakan.',
        ]);

        $oldName = $role->name;
        $role->name = trim($validated['name']);
        $role->save();

        activity()
            ->useLog('jadual_rujukan')
            ->causedBy($request->user())
            ->performedOn($role)
            ->log("Pentadbir Sistem mengemaskini nama paparan peranan ({$role->slug}): '{$oldName}' -> '{$role->name}'.");

        return redirect()
            ->route('admin.rujukan.index', ['tab' => 'peranan'])
            ->with('success', "Nama paparan peranan '{$role->name}' berjaya dikemaskini.");
    }
}
