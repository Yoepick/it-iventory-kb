<?php

namespace App\Http\Controllers\Master;

use App\Exports\BomExport;
use App\Http\Controllers\Controller;
use App\Models\BomHeader;
use App\Models\FinishedGood;
use App\Models\RawMaterial;
use App\Models\SemiFinishedGood;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class BomController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'parent_type', 'status']),
            ['per_page' => $perPage]
        );

        $boms = BomHeader::query()
            ->with('items')
            ->filter($filters)
            ->orderBy('bom_code')
            ->paginate($perPage)
            ->withQueryString();

        $finishedGoods = FinishedGood::query()
            ->where('is_active', true)
            ->orderBy('sku')
            ->get(['sku', 'name', 'unit']);

        $semiFinishedGoods = SemiFinishedGood::query()
            ->where('is_active', true)
            ->orderBy('sku')
            ->get(['sku', 'name', 'unit']);

        $rawMaterials = RawMaterial::query()
            ->where('is_active', true)
            ->orderBy('sku')
            ->get(['sku', 'name', 'unit']);

        $units = Unit::query()->active()->get();

        $summary = [
            'total_bom' => BomHeader::count(),
            'fg_bom' => BomHeader::where('parent_type', 'finished_good')->count(),
            'sfg_bom' => BomHeader::where('parent_type', 'semi_finished')->count(),
            'total_items' => \App\Models\BomItem::count(),
        ];

        return view('master.bom.index', compact(
            'boms',
            'finishedGoods',
            'semiFinishedGoods',
            'rawMaterials',
            'units',
            'filters',
            'summary',
            'allowedPerPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBomRequest($request);

        DB::transaction(function () use ($request, $validated) {
            $parentInfo = $this->resolveParentInfo($validated['parent_type'], $validated['parent_sku']);

            $header = BomHeader::create([
                'bom_code' => strtoupper(trim($validated['bom_code'])),
                'parent_type' => $validated['parent_type'],
                'parent_sku' => $parentInfo['sku'],
                'parent_name' => $parentInfo['name'],
                'version' => strtoupper(trim($validated['version'])),
                'output_qty' => $validated['output_qty'],
                'output_unit' => strtoupper(trim($validated['output_unit'])),
                'effective_date' => $validated['effective_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $this->syncBomItems($header, $validated['items'] ?? []);
        });

        return redirect()
            ->route('master.bom.index')
            ->with('success', 'Master BOM berhasil ditambahkan.');
    }

    public function update(Request $request, BomHeader $bom): RedirectResponse
    {
        $validated = $this->validateBomRequest($request, $bom->id);

        DB::transaction(function () use ($request, $validated, $bom) {
            $parentInfo = $this->resolveParentInfo($validated['parent_type'], $validated['parent_sku']);

            $bom->update([
                'bom_code' => strtoupper(trim($validated['bom_code'])),
                'parent_type' => $validated['parent_type'],
                'parent_sku' => $parentInfo['sku'],
                'parent_name' => $parentInfo['name'],
                'version' => strtoupper(trim($validated['version'])),
                'output_qty' => $validated['output_qty'],
                'output_unit' => strtoupper(trim($validated['output_unit'])),
                'effective_date' => $validated['effective_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            $this->syncBomItems($bom, $validated['items'] ?? []);
        });

        return redirect()
            ->route('master.bom.index')
            ->with('success', 'Master BOM berhasil diperbarui.');
    }

    public function destroy(BomHeader $bom): RedirectResponse
    {
        $bom->delete();

        return redirect()
            ->route('master.bom.index')
            ->with('success', 'Master BOM berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'parent_type', 'status']);
        $filename = 'master-bom-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new BomExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'parent_type', 'status']);

        $boms = BomHeader::query()
            ->with('items')
            ->filter($filters)
            ->orderBy('bom_code')
            ->get();

        $filename = 'master-bom-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.bom.pdf', [
            'boms' => $boms,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }

    private function validateBomRequest(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = Rule::unique('bom_headers', 'bom_code');
        if ($ignoreId) {
            $uniqueRule = $uniqueRule->ignore($ignoreId);
        }

        return $request->validate([
            'bom_code' => ['required', 'string', 'max:40', $uniqueRule],
            'parent_type' => ['required', Rule::in(['finished_good', 'semi_finished'])],
            'parent_sku' => ['required', 'string', 'max:40'],
            'version' => ['required', 'string', 'max:20'],
            'output_qty' => ['required', 'numeric', 'gt:0'],
            'output_unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'effective_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.component_type' => ['required', Rule::in(['raw_material', 'semi_finished'])],
            'items.*.component_sku' => ['required', 'string', 'max:40'],
            'items.*.qty_per_unit' => ['required', 'numeric', 'gt:0'],
            'items.*.scrap_factor_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'items.*.remarks' => ['nullable', 'string', 'max:180'],
        ], [
            'items.required' => 'Minimal harus ada 1 komponen penyusun pada BOM.',
            'items.min' => 'Minimal harus ada 1 komponen penyusun pada BOM.',
        ]);
    }

    /** @return array{sku: string, name: string} */
    private function resolveParentInfo(string $parentType, string $sku): array
    {
        $cleanSku = strtoupper(trim($sku));

        if ($parentType === 'semi_finished') {
            $sfg = SemiFinishedGood::where('sku', $cleanSku)->first();
            return [
                'sku' => $cleanSku,
                'name' => $sfg?->name ?? $cleanSku,
            ];
        }

        $fg = FinishedGood::where('sku', $cleanSku)->first();
        return [
            'sku' => $cleanSku,
            'name' => $fg?->name ?? $cleanSku,
        ];
    }

    /** @return array{sku: string, name: string} */
    private function resolveComponentInfo(string $componentType, string $sku): array
    {
        $cleanSku = strtoupper(trim($sku));

        if ($componentType === 'semi_finished') {
            $sfg = SemiFinishedGood::where('sku', $cleanSku)->first();
            return [
                'sku' => $cleanSku,
                'name' => $sfg?->name ?? $cleanSku,
            ];
        }

        $rm = RawMaterial::where('sku', $cleanSku)->first();
        return [
            'sku' => $cleanSku,
            'name' => $rm?->name ?? $cleanSku,
        ];
    }

    /** @param array<int, array<string, mixed>> $items */
    private function syncBomItems(BomHeader $header, array $items): void
    {
        $header->items()->delete();

        foreach ($items as $row) {
            $compType = $row['component_type'];
            $compInfo = $this->resolveComponentInfo($compType, (string) $row['component_sku']);

            $header->items()->create([
                'component_type' => $compType,
                'component_sku' => $compInfo['sku'],
                'component_name' => $compInfo['name'],
                'qty_per_unit' => $row['qty_per_unit'],
                'scrap_factor_pct' => $row['scrap_factor_pct'] ?? 0,
                'unit' => strtoupper(trim((string) $row['unit'])),
                'remarks' => $row['remarks'] ?? null,
            ]);
        }
    }
}