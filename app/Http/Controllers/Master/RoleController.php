<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Karyawan;
use App\Models\Position;
use App\Models\Role;
use App\Models\RoleDepartmentPosition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status']);

        $roles = Role::query()
            ->with([
                'permissions',
                'departmentPositions.department',
                'departmentPositions.position',
                'karyawan' => function ($q) {
                    $q->with(['department', 'position'])
                        ->orderBy('nama');
                },
            ])
            ->withCount(['karyawan', 'departmentPositions'])
            ->filter($filters)
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        $departments = Department::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $positionColumns = ['id', 'code', 'name'];
        if (Schema::hasColumn('positions', 'department_id')) {
            $positionColumns[] = 'department_id';
        }
        if (Schema::hasColumn('positions', 'level')) {
            $positionColumns[] = 'level';
        }

        $positions = Position::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get($positionColumns);

        $menuCatalog = Role::menuCatalog();
        $levelCatalog = Role::levelCatalog();

        return view('master.roles.index', compact(
            'roles',
            'departments',
            'positions',
            'menuCatalog',
            'levelCatalog',
            'filters'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRoleRequest($request);

        DB::transaction(function () use ($validated, $request) {
            $role = Role::create([
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $this->syncPermissions($role, $request->input('permissions', []));
            $this->syncDepartmentPositions($role, $request->input('mappings', []));

            if ($request->boolean('sync_employees')) {
                $this->applyRoleToMatchingEmployees($role);
            }
        });

        return redirect()
            ->route('master.roles.index')
            ->with('success', 'Role, hak akses menu, dan tautan departemen/jabatan berhasil disimpan.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $this->validateRoleRequest($request, $role->id);

        DB::transaction(function () use ($validated, $request, $role) {
            $role->update([
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $this->syncPermissions($role, $request->input('permissions', []));
            $this->syncDepartmentPositions($role, $request->input('mappings', []));

            if ($request->boolean('sync_employees')) {
                $this->applyRoleToMatchingEmployees($role);
            }
        });

        return redirect()
            ->route('master.roles.index')
            ->with('success', "Role {$role->name} berhasil diperbarui.");
    }

    public function syncMappings(Request $request, Role $role): RedirectResponse
    {
        $request->validate([
            'mappings' => ['nullable', 'array'],
            'mappings.*.department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'mappings.*.position_id' => ['nullable', 'integer', Rule::exists('positions', 'id')],
            'mappings.*.hierarchy_level' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $affectedEmployees = 0;

        DB::transaction(function () use ($request, $role, &$affectedEmployees) {
            $this->syncDepartmentPositions($role, $request->input('mappings', []));

            if ($request->boolean('sync_employees')) {
                $affectedEmployees = $this->applyRoleToMatchingEmployees($role);
            }
        });

        $msg = "Tautan departemen & jabatan untuk role {$role->name} berhasil disimpan.";
        if ($request->boolean('sync_employees')) {
            $msg .= " {$affectedEmployees} karyawan aktif otomatis diperbarui rolenya.";
        }

        return redirect()
            ->route('master.roles.index')
            ->with('success', $msg);
    }

    public function detachEmployee(Role $role, Karyawan $karyawan): RedirectResponse
    {
        if ((int) $karyawan->role_id !== (int) $role->id) {
            return back()->with('error', "Karyawan {$karyawan->nama} tidak tertaut pada role {$role->name}.");
        }

        $karyawan->update(['role_id' => null]);

        return back()->with('success', "Tautan role {$role->name} pada karyawan {$karyawan->nama} berhasil dilepas.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->karyawan()->exists()) {
            return redirect()
                ->route('master.roles.index')
                ->with('error', "Role {$role->name} masih digunakan oleh karyawan aktif sehingga tidak dapat dihapus.");
        }

        $role->delete();

        return redirect()
            ->route('master.roles.index')
            ->with('success', 'Role berhasil dihapus.');
    }

    private function validateRoleRequest(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = Rule::unique('roles', 'code');
        if ($ignoreId) {
            $uniqueRule = $uniqueRule->ignore($ignoreId);
        }

        return $request->validate([
            'code' => ['required', 'string', 'max:40', $uniqueRule],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'mappings' => ['nullable', 'array'],
            'mappings.*.department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'mappings.*.position_id' => ['nullable', 'integer', Rule::exists('positions', 'id')],
            'mappings.*.hierarchy_level' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);
    }

    /** @param array<string, array<string, mixed>> $permissionsInput */
    private function syncPermissions(Role $role, array $permissionsInput): void
    {
        $role->permissions()->delete();

        foreach (array_keys(Role::menuCatalog()) as $menuKey) {
            $row = $permissionsInput[$menuKey] ?? [];

            $canView = ! empty($row['can_view']);
            $canCreate = ! empty($row['can_create']);
            $canUpdate = ! empty($row['can_update']);
            $canDelete = ! empty($row['can_delete']);
            $canApproveL1 = ! empty($row['can_approve_l1']);
            $canApproveL2 = ! empty($row['can_approve_l2']);
            $canLock = ! empty($row['can_lock']);

            if ($canCreate || $canUpdate || $canDelete || $canApproveL1 || $canApproveL2 || $canLock) {
                $canView = true;
            }

            if ($canView) {
                $role->permissions()->create([
                    'menu_key' => $menuKey,
                    'can_view' => true,
                    'can_create' => $canCreate,
                    'can_update' => $canUpdate,
                    'can_delete' => $canDelete,
                    'can_approve_l1' => $canApproveL1,
                    'can_approve_l2' => $canApproveL2,
                    'can_lock' => $canLock,
                ]);
            }
        }
    }

    /** @param array<int, array<string, mixed>> $mappingsInput */
    private function syncDepartmentPositions(Role $role, array $mappingsInput): void
    {
        $role->departmentPositions()->delete();

        $seen = [];
        foreach ($mappingsInput as $row) {
            $deptId = isset($row['department_id']) && $row['department_id'] !== '' ? (int) $row['department_id'] : null;
            $posId = isset($row['position_id']) && $row['position_id'] !== '' ? (int) $row['position_id'] : null;
            $level = isset($row['hierarchy_level']) && $row['hierarchy_level'] !== '' ? (int) $row['hierarchy_level'] : null;

            if ($deptId === null && $posId === null && $level === null) {
                continue;
            }

            $key = ($deptId ?? 'all') . '-' . ($posId ?? 'all') . '-' . ($level ?? 'all');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            RoleDepartmentPosition::create([
                'role_id' => $role->id,
                'department_id' => $deptId,
                'position_id' => $posId,
                'hierarchy_level' => $level,
                'is_active' => true,
            ]);
        }
    }

    private function applyRoleToMatchingEmployees(Role $role): int
    {
        $mappings = $role->departmentPositions()->where('is_active', true)->get();
        if ($mappings->isEmpty()) {
            return 0;
        }

        $hasDeptCol = Schema::hasColumn('karyawan', 'department_id');
        $hasPosCol = Schema::hasColumn('karyawan', 'position_id');
        $hasPosLevelCol = Schema::hasColumn('positions', 'level');

        if (! $hasDeptCol && ! $hasPosCol) {
            return 0;
        }

        $updatedCount = 0;

        foreach ($mappings as $map) {
            $query = Karyawan::query()->where('status_aktif', 1);

            if ($map->department_id !== null && $hasDeptCol) {
                $query->where('department_id', $map->department_id);
            }

            if ($map->position_id !== null && $hasPosCol) {
                $query->where('position_id', $map->position_id);
            }

            if ($map->hierarchy_level !== null && $hasPosCol && $hasPosLevelCol) {
                $query->whereHas('position', function ($q) use ($map) {
                    $q->where('level', $map->hierarchy_level);
                });
            }

            $updatedCount += $query->update(['role_id' => $role->id]);
        }

        return $updatedCount;
    }
}