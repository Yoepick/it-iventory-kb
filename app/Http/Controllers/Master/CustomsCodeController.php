<?php

namespace App\Http\Controllers\Master;

use App\Exports\CustomsCodesExport;
use App\Http\Controllers\Controller;
use App\Models\CustomsCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class CustomsCodeController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'category', 'status']),
            ['per_page' => $perPage]
        );

        $codes = CustomsCode::query()
            ->filter($filters)
            ->orderBy('category')
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();

        $summary = [
            'total' => CustomsCode::count(),
            'hs_code' => CustomsCode::where('category', 'hs_code')->count(),
            'bc_doc' => CustomsCode::where('category', 'bc_doc')->count(),
            'active' => CustomsCode::where('is_active', true)->count(),
        ];

        return view('master.customs-codes.index', compact(
            'codes',
            'filters',
            'summary',
            'allowedPerPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(['hs_code', 'bc_doc'])],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customs_codes', 'code')->where(
                    fn ($query) => $query->where('category', $request->input('category'))
                ),
            ],
            'name' => ['required', 'string', 'max:180'],
            'direction' => ['required', Rule::in(['inbound', 'outbound', 'both', 'none'])],
            'tariff_note' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode tersebut sudah terdaftar pada kategori yang sama.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        if ($validated['category'] === 'hs_code') {
            $validated['direction'] = 'none';
        }
        $validated['is_active'] = $request->boolean('is_active', true);

        CustomsCode::create($validated);

        return redirect()
            ->route('master.customs-codes.index')
            ->with('success', 'Data HS Code / Jenis BC berhasil ditambahkan.');
    }

    public function update(Request $request, CustomsCode $customsCode): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(['hs_code', 'bc_doc'])],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customs_codes', 'code')
                    ->where(fn ($query) => $query->where('category', $request->input('category')))
                    ->ignore($customsCode->id),
            ],
            'name' => ['required', 'string', 'max:180'],
            'direction' => ['required', Rule::in(['inbound', 'outbound', 'both', 'none'])],
            'tariff_note' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode tersebut sudah terdaftar pada kategori yang sama.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        if ($validated['category'] === 'hs_code') {
            $validated['direction'] = 'none';
        }
        $validated['is_active'] = $request->boolean('is_active');

        $customsCode->update($validated);

        return redirect()
            ->route('master.customs-codes.index')
            ->with('success', 'Data HS Code / Jenis BC berhasil diperbarui.');
    }

    public function destroy(CustomsCode $customsCode): RedirectResponse
    {
        $customsCode->delete();

        return redirect()
            ->route('master.customs-codes.index')
            ->with('success', 'Data HS Code / Jenis BC berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'category', 'status']);
        $filename = 'master-hs-code-jenis-bc-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new CustomsCodesExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'category', 'status']);

        $codes = CustomsCode::query()
            ->filter($filters)
            ->orderBy('category')
            ->orderBy('code')
            ->get();

        $filename = 'master-hs-code-jenis-bc-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.customs-codes.pdf', [
            'codes' => $codes,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }
}