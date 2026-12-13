<?php

namespace App\Http\Controllers\Master;

use App\Exports\DepartmentsPositionsExport;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Position;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'status']),
            ['per_page' => $perPage]
        );

        $departments = Department::query()
            ->with('positions')
            ->filter($filters)
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();

        $summary = [
            'total_dept' => Department::count(),
            'active_dept' => Department::where('is_active', true)->count(),
            'total_pos' => Position::count(),
            'active_pos' => Position::where('is_active', true)->count(),
        ];

        return view('master.departments.index', compact(
            'departments',
            'filters',
            'summary',
            'allowedPerPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:120', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        Department::create($validated);

        return redirect()
            ->route('master.departments.index')
            ->with('success', 'Data departemen berhasil ditambahkan.');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');

        $department->update($validated);

        return redirect()
            ->route('master.departments.index')
            ->with('success', 'Data departemen berhasil diperbarui.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        $department->delete();

        return redirect()
            ->route('master.departments.index')
            ->with('success', 'Data departemen beserta jabatannya berhasil dihapus.');
    }

    public function storePosition(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:positions,code'],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('positions', 'name')->where(
                    fn ($query) => $query->where('department_id', $department->id)
                ),
            ],
            'level_order' => ['required', 'integer', 'min:1', 'max:99'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama jabatan tersebut sudah ada di departemen ini.',
        ]);

        $department->positions()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'level_order' => (int) $validated['level_order'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('master.departments.index')
            ->with('success', "Jabatan berhasil ditambahkan ke departemen {$department->name}.");
    }

    public function updatePosition(Request $request, Department $department, Position $position): RedirectResponse
    {
        if ($position->department_id !== $department->id) {
            abort(404);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('positions', 'code')->ignore($position->id)],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('positions', 'name')
                    ->where(fn ($query) => $query->where('department_id', $department->id))
                    ->ignore($position->id),
            ],
            'level_order' => ['required', 'integer', 'min:1', 'max:99'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama jabatan tersebut sudah ada di departemen ini.',
        ]);

        $position->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'level_order' => (int) $validated['level_order'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('master.departments.index')
            ->with('success', 'Data jabatan berhasil diperbarui.');
    }

    public function destroyPosition(Department $department, Position $position): RedirectResponse
    {
        if ($position->department_id !== $department->id) {
            abort(404);
        }

        $position->delete();

        return redirect()
            ->route('master.departments.index')
            ->with('success', 'Data jabatan berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'status']);
        $filename = 'master-departemen-jabatan-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new DepartmentsPositionsExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $departments = Department::query()
            ->with('positions')
            ->filter($filters)
            ->orderBy('code')
            ->get();

        $filename = 'master-departemen-jabatan-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.departments.pdf', [
            'departments' => $departments,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }
}