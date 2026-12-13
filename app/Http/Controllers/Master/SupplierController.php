<?php

namespace App\Http\Controllers\Master;

use App\Exports\SuppliersExport;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'type', 'status']),
            ['per_page' => $perPage]
        );

        $suppliers = Supplier::query()
            ->filter($filters)
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();

        $summary = [
            'total' => Supplier::count(),
            'import' => Supplier::where('supplier_type', 'import')->count(),
            'local' => Supplier::where('supplier_type', 'local')->count(),
            'tpb' => Supplier::where('supplier_type', 'tpb')->count(),
        ];

        return view('master.suppliers.index', compact('suppliers', 'filters', 'summary', 'allowedPerPage'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:suppliers,code'],
            'name' => ['required', 'string', 'max:150'],
            'supplier_type' => ['required', Rule::in(['import', 'local', 'tpb'])],
            'npwp_or_tax_id' => ['nullable', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'currency_code' => ['required', 'string', 'max:10'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:365'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['currency_code'] = strtoupper(trim($validated['currency_code']));
        $validated['is_active'] = $request->boolean('is_active', true);

        Supplier::create($validated);

        return redirect()
            ->route('master.suppliers.index')
            ->with('success', 'Data supplier berhasil ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('suppliers', 'code')->ignore($supplier->id)],
            'name' => ['required', 'string', 'max:150'],
            'supplier_type' => ['required', Rule::in(['import', 'local', 'tpb'])],
            'npwp_or_tax_id' => ['nullable', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'currency_code' => ['required', 'string', 'max:10'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:365'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['currency_code'] = strtoupper(trim($validated['currency_code']));
        $validated['is_active'] = $request->boolean('is_active');

        $supplier->update($validated);

        return redirect()
            ->route('master.suppliers.index')
            ->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return redirect()
            ->route('master.suppliers.index')
            ->with('success', 'Data supplier berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'type', 'status']);
        $filename = 'master-supplier-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new SuppliersExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'type', 'status']);

        $suppliers = Supplier::query()
            ->filter($filters)
            ->orderBy('code')
            ->get();

        $filename = 'master-supplier-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.suppliers.pdf', [
            'suppliers' => $suppliers,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }
}