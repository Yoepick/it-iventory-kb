<?php

namespace App\Http\Controllers\Master;

use App\Exports\FinishedGoodsExport;
use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\FinishedGood;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class FinishedGoodController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'destination', 'status']),
            ['per_page' => $perPage]
        );

        $items = FinishedGood::query()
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
            'total' => FinishedGood::count(),
            'export' => FinishedGood::where('destination_type', 'export')->count(),
            'tlddp' => FinishedGood::where('destination_type', 'tlddp')->count(),
            'tpb' => FinishedGood::where('destination_type', 'tpb')->count(),
        ];

        return view('master.finished-goods.index', compact(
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
            'sku' => ['required', 'string', 'max:40', 'unique:finished_goods,sku'],
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'destination_type' => ['required', Rule::in(['export', 'tlddp', 'tpb'])],
            'unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'valuation_method' => ['required', Rule::in(['FIFO', 'FEFO', 'AVG'])],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'safety_stock' => ['required', 'numeric', 'min:0'],
            'standard_price' => ['required', 'numeric', 'min:0'],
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

        FinishedGood::create($validated);

        return redirect()
            ->route('master.finished-goods.index')
            ->with('success', 'Data barang jadi berhasil ditambahkan.');
    }

    public function update(Request $request, FinishedGood $finishedGood): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:40', Rule::unique('finished_goods', 'sku')->ignore($finishedGood->id)],
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'destination_type' => ['required', Rule::in(['export', 'tlddp', 'tpb'])],
            'unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'valuation_method' => ['required', Rule::in(['FIFO', 'FEFO', 'AVG'])],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'safety_stock' => ['required', 'numeric', 'min:0'],
            'standard_price' => ['required', 'numeric', 'min:0'],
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

        $finishedGood->update($validated);

        return redirect()
            ->route('master.finished-goods.index')
            ->with('success', 'Data barang jadi berhasil diperbarui.');
    }

    public function destroy(FinishedGood $finishedGood): RedirectResponse
    {
        $finishedGood->delete();

        return redirect()
            ->route('master.finished-goods.index')
            ->with('success', 'Data barang jadi berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'destination', 'status']);
        $filename = 'master-barang-jadi-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new FinishedGoodsExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'destination', 'status']);

        $items = FinishedGood::query()
            ->filter($filters)
            ->orderBy('sku')
            ->get();

        $filename = 'master-barang-jadi-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.finished-goods.pdf', [
            'items' => $items,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }
}