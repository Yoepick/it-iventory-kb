<?php

namespace App\Http\Controllers\Master;

use App\Exports\WarehousesExport;
use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\Warehouse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'zone', 'status']),
            ['per_page' => $perPage]
        );

        $warehouses = Warehouse::query()
            ->with(['picKaryawan.department', 'picKaryawan.position'])
            ->filter($filters)
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();

        $picCandidates = Karyawan::query()
            ->where('status', 1)
            ->with(['department', 'position'])
            ->orderBy('nama')
            ->get(['id', 'nik', 'nama', 'jabatan', 'department_id', 'position_id']);

        $summary = [
            'total' => Warehouse::count(),
            'raw_material' => Warehouse::where('zone_type', 'raw_material')->count(),
            'wip_fg' => Warehouse::whereIn('zone_type', ['wip_sfg', 'finished_good'])->count(),
            'scrap_hold' => Warehouse::whereIn('zone_type', ['scrap', 'bonded_hold', 'non_production'])->count(),
        ];

        return view('master.warehouses.index', compact(
            'warehouses',
            'picCandidates',
            'filters',
            'summary',
            'allowedPerPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:warehouses,code'],
            'name' => ['required', 'string', 'max:150'],
            'zone_type' => ['required', Rule::in(['raw_material', 'wip_sfg', 'finished_good', 'non_production', 'scrap', 'bonded_hold'])],
            'location_detail' => ['nullable', 'string', 'max:180'],
            'capacity_info' => ['nullable', 'string', 'max:100'],
            'pic_karyawan_id' => ['nullable', 'integer', Rule::exists('karyawan', 'id')],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $picKaryawanId = ! empty($validated['pic_karyawan_id']) ? (int) $validated['pic_karyawan_id'] : null;
        $picName = trim((string) ($validated['pic_name'] ?? ''));

        if ($picKaryawanId !== null && $picName === '') {
            $picName = (string) (Karyawan::whereKey($picKaryawanId)->value('nama') ?? '');
        }

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['pic_karyawan_id'] = $picKaryawanId;
        $validated['pic_name'] = $picName !== '' ? $picName : null;
        $validated['is_active'] = $request->boolean('is_active', true);

        Warehouse::create($validated);

        return redirect()
            ->route('master.warehouses.index')
            ->with('success', 'Data gudang / zona berhasil ditambahkan.');
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('warehouses', 'code')->ignore($warehouse->id)],
            'name' => ['required', 'string', 'max:150'],
            'zone_type' => ['required', Rule::in(['raw_material', 'wip_sfg', 'finished_good', 'non_production', 'scrap', 'bonded_hold'])],
            'location_detail' => ['nullable', 'string', 'max:180'],
            'capacity_info' => ['nullable', 'string', 'max:100'],
            'pic_karyawan_id' => ['nullable', 'integer', Rule::exists('karyawan', 'id')],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $picKaryawanId = ! empty($validated['pic_karyawan_id']) ? (int) $validated['pic_karyawan_id'] : null;
        $picName = trim((string) ($validated['pic_name'] ?? ''));

        if ($picKaryawanId !== null && $picName === '') {
            $picName = (string) (Karyawan::whereKey($picKaryawanId)->value('nama') ?? '');
        }

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['pic_karyawan_id'] = $picKaryawanId;
        $validated['pic_name'] = $picName !== '' ? $picName : null;
        $validated['is_active'] = $request->boolean('is_active');

        $warehouse->update($validated);

        return redirect()
            ->route('master.warehouses.index')
            ->with('success', 'Data gudang / zona berhasil diperbarui.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $warehouse->delete();

        return redirect()
            ->route('master.warehouses.index')
            ->with('success', 'Data gudang / zona berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'zone', 'status']);
        $filename = 'master-gudang-zona-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new WarehousesExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'zone', 'status']);

        $warehouses = Warehouse::query()
            ->with(['picKaryawan.department', 'picKaryawan.position'])
            ->filter($filters)
            ->orderBy('code')
            ->get();

        $filename = 'master-gudang-zona-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.warehouses.pdf', [
            'warehouses' => $warehouses,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }
}