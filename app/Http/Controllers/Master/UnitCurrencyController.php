<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class UnitCurrencyController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $activeTab = in_array($request->input('tab'), ['units', 'currencies'], true)
            ? $request->input('tab')
            : 'units';

        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'per_page' => $perPage,
            'tab' => $activeTab,
        ];

        $units = Unit::query()
            ->filter($filters)
            ->orderBy('code')
            ->paginate($perPage, ['*'], 'unit_page')
            ->withQueryString();

        $currencies = Currency::query()
            ->filter($filters)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->paginate($perPage, ['*'], 'currency_page')
            ->withQueryString();

        $summary = [
            'total_units' => Unit::count(),
            'active_units' => Unit::where('is_active', true)->count(),
            'total_currencies' => Currency::count(),
            'base_currency' => Currency::where('is_base', true)->value('code') ?? 'IDR',
        ];

        return view('master.units-currencies.index', compact(
            'units',
            'currencies',
            'filters',
            'summary',
            'allowedPerPage',
            'activeTab'
        ));
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:units,code'],
            'name' => ['required', 'string', 'max:100'],
            'factor_to_base' => ['required', 'numeric', 'min:0.000001'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active', true);

        Unit::create($validated);

        return redirect()
            ->route('master.units-currencies.index', ['tab' => 'units'])
            ->with('success', 'Data satuan berhasil ditambahkan.');
    }

    public function updateUnit(Request $request, Unit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('units', 'code')->ignore($unit->id)],
            'name' => ['required', 'string', 'max:100'],
            'factor_to_base' => ['required', 'numeric', 'min:0.000001'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active');

        $unit->update($validated);

        return redirect()
            ->route('master.units-currencies.index', ['tab' => 'units'])
            ->with('success', 'Data satuan berhasil diperbarui.');
    }

    public function destroyUnit(Unit $unit): RedirectResponse
    {
        $unit->delete();

        return redirect()
            ->route('master.units-currencies.index', ['tab' => 'units'])
            ->with('success', 'Data satuan berhasil dihapus.');
    }

    public function storeCurrency(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:currencies,code'],
            'name' => ['required', 'string', 'max:100'],
            'symbol' => ['required', 'string', 'max:15'],
            'exchange_rate_to_idr' => ['required', 'numeric', 'min:0.0001'],
            'is_base' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_base'] = $request->boolean('is_base');
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($validated['is_base']) {
            Currency::where('is_base', true)->update(['is_base' => false]);
            $validated['exchange_rate_to_idr'] = 1;
        }

        Currency::create($validated);

        return redirect()
            ->route('master.units-currencies.index', ['tab' => 'currencies'])
            ->with('success', 'Data mata uang berhasil ditambahkan.');
    }

    public function updateCurrency(Request $request, Currency $currency): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('currencies', 'code')->ignore($currency->id)],
            'name' => ['required', 'string', 'max:100'],
            'symbol' => ['required', 'string', 'max:15'],
            'exchange_rate_to_idr' => ['required', 'numeric', 'min:0.0001'],
            'is_base' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_base'] = $request->boolean('is_base');
        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['is_base']) {
            Currency::where('id', '!=', $currency->id)->update(['is_base' => false]);
            $validated['exchange_rate_to_idr'] = 1;
        }

        $currency->update($validated);

        return redirect()
            ->route('master.units-currencies.index', ['tab' => 'currencies'])
            ->with('success', 'Data mata uang berhasil diperbarui.');
    }

    public function destroyCurrency(Currency $currency): RedirectResponse
    {
        if ($currency->is_base) {
            return redirect()
                ->route('master.units-currencies.index', ['tab' => 'currencies'])
                ->with('error', 'Mata uang dasar (Base Currency) tidak boleh dihapus.');
        }

        $currency->delete();

        return redirect()
            ->route('master.units-currencies.index', ['tab' => 'currencies'])
            ->with('success', 'Data mata uang berhasil dihapus.');
    }

    public function exportUnitsExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'status']);
        $rows = Unit::query()->filter($filters)->orderBy('code')->get();

        $export = new class($rows) implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize {
            public function __construct(private readonly Collection $rows) {}

            public function collection(): Collection
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return ['Kode Satuan', 'Nama Satuan', 'Faktor Konversi', 'Status'];
            }

            /** @param Unit $row */
            public function map($row): array
            {
                return [
                    $row->code,
                    $row->name,
                    (float) $row->factor_to_base,
                    $row->is_active ? 'Aktif' : 'Nonaktif',
                ];
            }
        };

        return Excel::download($export, 'master-satuan-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function exportUnitsPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);
        $rows = Unit::query()->filter($filters)->orderBy('code')->get();

        $pdf = Pdf::loadView('master.units-currencies.pdf', [
            'mode' => 'units',
            'rows' => $rows,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('master-satuan-' . now()->format('Ymd-His') . '.pdf');
    }

    public function exportCurrenciesExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'status']);
        $rows = Currency::query()->filter($filters)->orderByDesc('is_base')->orderBy('code')->get();

        $export = new class($rows) implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize {
            public function __construct(private readonly Collection $rows) {}

            public function collection(): Collection
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return ['Kode Mata Uang', 'Nama Mata Uang', 'Simbol', 'Kurs ke IDR', 'Base', 'Status'];
            }

            /** @param Currency $row */
            public function map($row): array
            {
                return [
                    $row->code,
                    $row->name,
                    $row->symbol,
                    (float) $row->exchange_rate_to_idr,
                    $row->is_base ? 'Ya' : 'Tidak',
                    $row->is_active ? 'Aktif' : 'Nonaktif',
                ];
            }
        };

        return Excel::download($export, 'master-mata-uang-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function exportCurrenciesPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);
        $rows = Currency::query()->filter($filters)->orderByDesc('is_base')->orderBy('code')->get();

        $pdf = Pdf::loadView('master.units-currencies.pdf', [
            'mode' => 'currencies',
            'rows' => $rows,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('master-mata-uang-' . now()->format('Ymd-His') . '.pdf');
    }
}