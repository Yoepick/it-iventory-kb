<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ProductionLine;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductionLineController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAction('view');

        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'status' => trim((string) $request->input('status', '')),
        ];

        $lines = ProductionLine::query()
            ->with(['department', 'warehouse'])
            ->filter($filters)
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        $departments = Schema::hasTable('departments')
            ? Department::query()->orderBy('name')->get(['id', 'code', 'name'])
            : collect();

        $warehouses = Schema::hasTable('warehouses')
            ? Warehouse::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name'])
            : collect();

        $permissions = $this->resolvePermissions();

        return view('master.production-lines.index', compact(
            'lines',
            'departments',
            'warehouses',
            'filters',
            'permissions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAction('create');

        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('production_lines', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'process_type' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer'],
            'warehouse_id' => ['nullable', 'integer'],
            'daily_capacity' => ['nullable', 'numeric', 'min:0'],
            'capacity_unit' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        ProductionLine::create([
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'process_type' => $this->nullableTrim($validated['process_type'] ?? null),
            'department_id' => $validated['department_id'] ?? null,
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'daily_capacity' => $validated['daily_capacity'] ?? null,
            'capacity_unit' => $this->nullableTrim(strtoupper((string) ($validated['capacity_unit'] ?? ''))),
            'is_active' => $request->boolean('is_active', true),
            'notes' => $this->nullableTrim($validated['notes'] ?? null),
        ]);

        return redirect()->route('master.production-lines.index')
            ->with('success', "Master Lini / Area Produksi {$validated['code']} berhasil ditambahkan.");
    }

    public function update(Request $request, ProductionLine $productionLine): RedirectResponse
    {
        $this->authorizeAction('update');

        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('production_lines', 'code')->ignore($productionLine->id)],
            'name' => ['required', 'string', 'max:100'],
            'process_type' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer'],
            'warehouse_id' => ['nullable', 'integer'],
            'daily_capacity' => ['nullable', 'numeric', 'min:0'],
            'capacity_unit' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $productionLine->update([
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'process_type' => $this->nullableTrim($validated['process_type'] ?? null),
            'department_id' => $validated['department_id'] ?? null,
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'daily_capacity' => $validated['daily_capacity'] ?? null,
            'capacity_unit' => $this->nullableTrim(strtoupper((string) ($validated['capacity_unit'] ?? ''))),
            'is_active' => $request->boolean('is_active'),
            'notes' => $this->nullableTrim($validated['notes'] ?? null),
        ]);

        return redirect()->route('master.production-lines.index')
            ->with('success', "Master Lini / Area Produksi {$productionLine->code} berhasil diperbarui.");
    }

    public function destroy(ProductionLine $productionLine): RedirectResponse
    {
        $this->authorizeAction('delete');

        if ($productionLine->workOrders()->exists()) {
            return back()->with('error', "Lini {$productionLine->code} sudah dipakai di SPK. Nonaktifkan statusnya saja.");
        }

        $code = $productionLine->code;
        $productionLine->delete();

        return redirect()->route('master.production-lines.index')
            ->with('success', "Master Lini / Area Produksi {$code} berhasil dihapus.");
    }

    private function resolvePermissions(): array
    {
        $user = Auth::user();
        if (! $user || ! method_exists($user, 'hasMenuAccess')) {
            return ['view' => true, 'create' => true, 'update' => true, 'delete' => true];
        }
        return [
            'view' => $user->hasMenuAccess('production_lines', 'view'),
            'create' => $user->hasMenuAccess('production_lines', 'create'),
            'update' => $user->hasMenuAccess('production_lines', 'update'),
            'delete' => $user->hasMenuAccess('production_lines', 'delete'),
        ];
    }

    private function authorizeAction(string $action): void
    {
        $perms = $this->resolvePermissions();
        if (empty($perms[$action])) {
            abort(403, 'Anda tidak memiliki hak akses untuk tindakan ini.');
        }
    }

    private function nullableTrim(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $t = trim($val);
        return $t === '' ? null : $t;
    }
}