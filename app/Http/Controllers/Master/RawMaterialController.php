<?php

namespace App\Http\Controllers\Master;

use App\Exports\RawMaterialsExport;
use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\RawMaterial;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class RawMaterialController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'origin', 'status']),
            ['per_page' => $perPage]
        );

        $materials = RawMaterial::query()
            ->filter($filters)
            ->orderBy('sku')
            ->paginate($perPage)
            ->withQueryString();

        $units = Unit::query()
            ->active()
            ->get();

        $currencies = Currency::query()
            ->active()
            ->get();

        $summary = [
            'total' => RawMaterial::count(),
            'import' => RawMaterial::where('origin_type', 'import')->count(),
            'local' => RawMaterial::where('origin_type', 'local')->count(),
            'tpb' => RawMaterial::where('origin_type', 'tpb')->count(),
        ];

        return view('master.raw-materials.index', compact(
            'materials',
            'units',
            'currencies',
            'filters',
            'summary',
            'allowedPerPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:40', 'unique:raw_materials,sku'],
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'origin_type' => ['required', Rule::in(['import', 'local', 'tpb'])],
            'unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'valuation_method' => ['required', Rule::in(['FIFO', 'FEFO', 'AVG'])],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'safety_stock' => ['required', 'numeric', 'min:0'],
            'standard_cost' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['required', 'string', 'max:10', Rule::exists('currencies', 'code')],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'unit.exists' => 'Satuan yang dipilih belum terdaftar di Master Satuan.',
            'currency_code.exists' => 'Mata uang yang dipilih belum terdaftar di Master Currency.',
        ]);

        $validated['sku'] = strtoupper(trim($validated['sku']));
        $validated['unit'] = strtoupper(trim($validated['unit']));
        $validated['currency_code'] = strtoupper(trim($validated['currency_code']));
        $validated['is_active'] = $request->boolean('is_active', true);

        RawMaterial::create($validated);

        return redirect()
            ->route('master.raw-materials.index')
            ->with('success', 'Data bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, RawMaterial $rawMaterial): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:40', Rule::unique('raw_materials', 'sku')->ignore($rawMaterial->id)],
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'origin_type' => ['required', Rule::in(['import', 'local', 'tpb'])],
            'unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'valuation_method' => ['required', Rule::in(['FIFO', 'FEFO', 'AVG'])],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'safety_stock' => ['required', 'numeric', 'min:0'],
            'standard_cost' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['required', 'string', 'max:10', Rule::exists('currencies', 'code')],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'unit.exists' => 'Satuan yang dipilih belum terdaftar di Master Satuan.',
            'currency_code.exists' => 'Mata uang yang dipilih belum terdaftar di Master Currency.',
        ]);

        $validated['sku'] = strtoupper(trim($validated['sku']));
        $validated['unit'] = strtoupper(trim($validated['unit']));
        $validated['currency_code'] = strtoupper(trim($validated['currency_code']));
        $validated['is_active'] = $request->boolean('is_active');

        $rawMaterial->update($validated);

        return redirect()
            ->route('master.raw-materials.index')
            ->with('success', 'Data bahan baku berhasil diperbarui.');
    }

    public function destroy(RawMaterial $rawMaterial): RedirectResponse
    {
        $rawMaterial->delete();

        return redirect()
            ->route('master.raw-materials.index')
            ->with('success', 'Data bahan baku berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'origin', 'status']);
        $filename = 'master-bahan-baku-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new RawMaterialsExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'origin', 'status']);

        $materials = RawMaterial::query()
            ->filter($filters)
            ->orderBy('sku')
            ->get();

        $filename = 'master-bahan-baku-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.raw-materials.pdf', [
            'materials' => $materials,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }
}