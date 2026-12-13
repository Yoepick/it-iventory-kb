<?php

namespace App\Http\Controllers\Master;

use App\Exports\SemiFinishedGoodsExport;
use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\SemiFinishedGood;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class SemiFinishedGoodController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'stage', 'status']),
            ['per_page' => $perPage]
        );

        $items = SemiFinishedGood::query()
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
            'total' => SemiFinishedGood::count(),
            'cutting' => SemiFinishedGood::where('process_stage', 'cutting')->count(),
            'stitching' => SemiFinishedGood::where('process_stage', 'stitching')->count(),
            'molding_assy' => SemiFinishedGood::whereIn('process_stage', ['molding', 'sub_assy'])->count(),
        ];

        return view('master.semi-finished.index', compact(
            'items',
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
            'sku' => ['required', 'string', 'max:40', 'unique:semi_finished_goods,sku'],
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'process_stage' => ['required', Rule::in(['cutting', 'stitching', 'molding', 'sub_assy'])],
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

        SemiFinishedGood::create($validated);

        return redirect()
            ->route('master.semi-finished.index')
            ->with('success', 'Data barang setengah jadi berhasil ditambahkan.');
    }

    public function update(Request $request, SemiFinishedGood $semiFinished): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:40', Rule::unique('semi_finished_goods', 'sku')->ignore($semiFinished->id)],
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'process_stage' => ['required', Rule::in(['cutting', 'stitching', 'molding', 'sub_assy'])],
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

        $semiFinished->update($validated);

        return redirect()
            ->route('master.semi-finished.index')
            ->with('success', 'Data barang setengah jadi berhasil diperbarui.');
    }

    public function destroy(SemiFinishedGood $semiFinished): RedirectResponse
    {
        $semiFinished->delete();

        return redirect()
            ->route('master.semi-finished.index')
            ->with('success', 'Data barang setengah jadi berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'stage', 'status']);
        $filename = 'master-barang-setengah-jadi-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new SemiFinishedGoodsExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'stage', 'status']);

        $items = SemiFinishedGood::query()
            ->filter($filters)
            ->orderBy('sku')
            ->get();

        $filename = 'master-barang-setengah-jadi-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.semi-finished.pdf', [
            'items' => $items,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }
}