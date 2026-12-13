<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\NonProductionItem;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NonProductionItemController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 15;
        }

        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'category' => trim((string) $request->input('category', '')),
            'status' => trim((string) $request->input('status', '')),
            'per_page' => $perPage,
        ];

        $items = NonProductionItem::query()
            ->with('warehouse')
            ->filter($filters)
            ->orderBy('category')
            ->orderBy('sku')
            ->paginate($perPage)
            ->withQueryString();

        $categories = NonProductionItem::categories();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $units = Unit::query()->active()->get(['code', 'name']);
        $currencies = Currency::query()->active()->get(['code', 'name', 'symbol']);

        $summary = [
            'total_items' => NonProductionItem::count(),
            'active_items' => NonProductionItem::where('is_active', true)->count(),
            'electrical_items' => NonProductionItem::whereIn('category', ['Kelistrikan', 'Penerangan'])->count(),
        ];

        return view('master.non-production-items.index', compact(
            'items',
            'categories',
            'warehouses',
            'units',
            'currencies',
            'filters',
            'allowedPerPage',
            'summary'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItemRequest($request);

        NonProductionItem::create([
            'sku' => strtoupper(trim($validated['sku'])),
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'specification' => isset($validated['specification']) ? trim($validated['specification']) : null,
            'brand' => isset($validated['brand']) ? trim($validated['brand']) : null,
            'unit' => strtoupper(trim($validated['unit'])),
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'min_stock' => (float) ($validated['min_stock'] ?? 0),
            'unit_price' => (float) ($validated['unit_price'] ?? 0),
            'currency' => strtoupper(trim($validated['currency'] ?? 'IDR')),
            'is_active' => $request->boolean('is_active', true),
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('master.non-production-items.index')
            ->with('success', 'Master barang non-produksi berhasil ditambahkan.');
    }

    public function update(Request $request, NonProductionItem $nonProductionItem): RedirectResponse
    {
        $validated = $this->validateItemRequest($request, $nonProductionItem->id);

        $nonProductionItem->update([
            'sku' => strtoupper(trim($validated['sku'])),
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'specification' => isset($validated['specification']) ? trim($validated['specification']) : null,
            'brand' => isset($validated['brand']) ? trim($validated['brand']) : null,
            'unit' => strtoupper(trim($validated['unit'])),
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'min_stock' => (float) ($validated['min_stock'] ?? 0),
            'unit_price' => (float) ($validated['unit_price'] ?? 0),
            'currency' => strtoupper(trim($validated['currency'] ?? 'IDR')),
            'is_active' => $request->boolean('is_active', true),
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('master.non-production-items.index')
            ->with('success', "Barang non-produksi {$nonProductionItem->sku} berhasil diperbarui.");
    }

    public function destroy(NonProductionItem $nonProductionItem): RedirectResponse
    {
        $nonProductionItem->delete();

        return redirect()
            ->route('master.non-production-items.index')
            ->with('success', 'Barang non-produksi berhasil dihapus.');
    }

    private function validateItemRequest(Request $request, ?int $ignoreId = null): array
    {
        $uniqueSku = Rule::unique('non_production_items', 'sku');
        if ($ignoreId) {
            $uniqueSku = $uniqueSku->ignore($ignoreId);
        }

        return $request->validate([
            'sku' => ['required', 'string', 'max:40', $uniqueSku],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'specification' => ['nullable', 'string', 'max:180'],
            'brand' => ['nullable', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:20'],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'id')],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
    }
}