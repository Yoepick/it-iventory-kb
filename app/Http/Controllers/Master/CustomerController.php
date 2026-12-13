<?php

namespace App\Http\Controllers\Master;

use App\Exports\CustomersExport;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'type', 'status']);

        $customers = Customer::query()
            ->filter($filters)
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        $summary = [
            'total' => Customer::count(),
            'export' => Customer::where('customer_type', 'export')->count(),
            'tlddp' => Customer::where('customer_type', 'tlddp')->count(),
            'tpb' => Customer::where('customer_type', 'tpb')->count(),
        ];

        return view('master.customers.index', compact('customers', 'filters', 'summary'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:customers,code'],
            'name' => ['required', 'string', 'max:150'],
            'customer_type' => ['required', Rule::in(['export', 'tlddp', 'tpb'])],
            'npwp_or_tax_id' => ['nullable', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'currency_code' => ['required', 'string', 'max:10'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['currency_code'] = strtoupper(trim($validated['currency_code']));
        $validated['is_active'] = $request->boolean('is_active', true);

        Customer::create($validated);

        return redirect()
            ->route('master.customers.index')
            ->with('success', 'Data pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('customers', 'code')->ignore($customer->id)],
            'name' => ['required', 'string', 'max:150'],
            'customer_type' => ['required', Rule::in(['export', 'tlddp', 'tpb'])],
            'npwp_or_tax_id' => ['nullable', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'currency_code' => ['required', 'string', 'max:10'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['currency_code'] = strtoupper(trim($validated['currency_code']));
        $validated['is_active'] = $request->boolean('is_active');

        $customer->update($validated);

        return redirect()
            ->route('master.customers.index')
            ->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()
            ->route('master.customers.index')
            ->with('success', 'Data pelanggan berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'type', 'status']);
        $filename = 'master-pelanggan-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new CustomersExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'type', 'status']);

        $customers = Customer::query()
            ->filter($filters)
            ->orderBy('code')
            ->get();

        $filename = 'master-pelanggan-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.customers.pdf', [
            'customers' => $customers,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        // stream() mengirim header Content-Disposition: inline agar terbuka langsung di browser
        return $pdf->stream($filename);
    }
}