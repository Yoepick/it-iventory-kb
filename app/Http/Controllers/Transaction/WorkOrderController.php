<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\BomHeader;
use App\Models\FinishedGood;
use App\Models\Karyawan;
use App\Models\ProductionLine;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Models\WorkOrderMaterial;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeMenuAction('view');

        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'status' => trim((string) $request->input('status', '')),
            'production_line' => trim((string) $request->input('production_line', '')),
            'sales_order_id' => trim((string) $request->input('sales_order_id', '')),
            'per_page' => $perPage,
        ];

        $workOrders = WorkOrder::query()
            ->with([
                'salesOrder.customer',
                'salesOrderItem',
                'finishedGood',
                'bomHeader',
                'productionLineMaster',
                'warehouse',
                'materials',
                'createdBy',
                'releasedBy',
                'completedBy',
            ])
            ->filter($filters)
            ->orderByDesc('wo_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $lockedSalesOrders = SalesOrder::query()
            ->with(['customer', 'warehouse', 'items.finishedGood', 'items.bomHeader.items'])
            ->where('status', 'locked')
            ->orderBy('delivery_date')
            ->orderBy('so_number')
            ->get();

        $scheduledBySoItem = WorkOrder::query()
            ->where('status', '!=', 'cancelled')
            ->selectRaw('sales_order_item_id, SUM(target_qty) as total_scheduled')
            ->groupBy('sales_order_item_id')
            ->pluck('total_scheduled', 'sales_order_item_id');

        $activeBomsBySku = BomHeader::query()
            ->with('items')
            ->where('parent_type', 'finished_good')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get()
            ->groupBy('parent_sku');

        $stockBySku = $this->resolveMaterialStockMap();

        $lockedSoQueue = $lockedSalesOrders->map(function (SalesOrder $so) use ($scheduledBySoItem, $activeBomsBySku) {
            $items = $so->items->map(function (SalesOrderItem $item) use ($scheduledBySoItem, $activeBomsBySku) {
                $ordered = (float) $item->qty;
                $scheduled = (float) ($scheduledBySoItem[$item->id] ?? 0);
                $remaining = max(0.0, round($ordered - $scheduled, 4));

                $bom = $item->bomHeader;
                if (! $bom && $activeBomsBySku->has($item->finished_good_sku)) {
                    $bom = $activeBomsBySku->get($item->finished_good_sku)->first();
                }

                return [
                    'sales_order_item_id' => $item->id,
                    'finished_good_id' => $item->finished_good_id,
                    'finished_good_sku' => $item->finished_good_sku,
                    'item_name' => $item->item_name,
                    'unit' => $item->unit,
                    'ordered_qty' => $ordered,
                    'scheduled_qty' => $scheduled,
                    'remaining_qty' => $remaining,
                    'delivery_date' => optional($item->delivery_date)->format('Y-m-d'),
                    'bom_header_id' => $bom?->id,
                    'bom_code' => $bom?->bom_code ?? $item->bom_code,
                    'bom_output_qty' => (float) ($bom?->output_qty ?: 1),
                    'bom_items' => $bom ? $bom->items->map(function ($comp) {
                        return [
                            'component_sku' => $comp->component_sku,
                            'component_name' => $comp->component_name,
                            'material_category' => $comp->component_type ?? 'raw_material',
                            'unit' => $comp->unit,
                            'qty_per_unit' => (float) ($comp->qty_per_unit ?? 0),
                            'scrap_factor_pct' => (float) ($comp->scrap_factor_pct ?? 0),
                        ];
                    })->values()->all() : [],
                ];
            })->values()->all();

            $totalRemaining = collect($items)->sum('remaining_qty');

            return [
                'id' => $so->id,
                'so_number' => $so->so_number,
                'customer_po_number' => $so->customer_po_number,
                'customer_name' => $so->customer?->name ?? $so->customer_name ?? '-',
                'so_date' => optional($so->so_date)->format('Y-m-d'),
                'delivery_date' => optional($so->delivery_date)->format('Y-m-d'),
                'warehouse_id' => $so->warehouse_id,
                'bc_doc_code' => $so->bc_doc_code,
                'total_remaining_qty' => round((float) $totalRemaining, 4),
                'items' => $items,
            ];
        })->values();

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $activeProductionLines = Schema::hasTable('production_lines')
            ? ProductionLine::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'process_type', 'warehouse_id'])
            : collect();

        $productionLines = $activeProductionLines->pluck('name')->unique()->values();

        $finishedGoods = Schema::hasTable('finished_goods')
            ? FinishedGood::query()->orderBy('sku')->get(['id', 'sku', 'name', 'unit'])
            : collect();

        $materialCatalog = collect();
        if (Schema::hasTable('raw_materials')) {
            foreach (DB::table('raw_materials')->orderBy('sku')->get() as $rm) {
                $materialCatalog->push([
                    'sku' => strtoupper((string) ($rm->sku ?? '')),
                    'name' => (string) ($rm->name ?? $rm->nama ?? $rm->sku ?? ''),
                    'unit' => strtoupper((string) ($rm->unit ?? $rm->satuan ?? 'PCS')),
                    'category' => 'raw_material',
                ]);
            }
        }
        if (Schema::hasTable('semi_finished')) {
            foreach (DB::table('semi_finished')->orderBy('sku')->get() as $sfg) {
                $materialCatalog->push([
                    'sku' => strtoupper((string) ($sfg->sku ?? '')),
                    'name' => (string) ($sfg->name ?? $sfg->nama ?? $sfg->sku ?? ''),
                    'unit' => strtoupper((string) ($sfg->unit ?? $sfg->satuan ?? 'PAIR')),
                    'category' => 'semi_finished',
                ]);
            }
        }

        $existingBoms = BomHeader::query()
            ->with('items')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $mrpSummary = $this->buildMrpSummary($stockBySku);

        $summary = [
            'locked_so_open' => $lockedSoQueue->where('total_remaining_qty', '>', 0)->count(),
            'draft_wo' => WorkOrder::where('status', 'draft')->count(),
            'active_wo' => WorkOrder::whereIn('status', ['released', 'in_progress'])->count(),
            'completed_wo' => WorkOrder::where('status', 'completed')->count(),
            'shortage_items' => collect($mrpSummary)->where('shortage_qty', '>', 0)->count(),
        ];

        $nextWoNumber = $this->generateNextWoNumber(now()->toDateString());
        $permissions = $this->resolvePermissions();

        return view('transaksi.work-orders.index', compact(
            'workOrders',
            'lockedSoQueue',
            'warehouses',
            'activeProductionLines',
            'productionLines',
            'finishedGoods',
            'materialCatalog',
            'existingBoms',
            'stockBySku',
            'mrpSummary',
            'filters',
            'summary',
            'allowedPerPage',
            'nextWoNumber',
            'permissions'
        ));
    }

    public function nextNumber(Request $request): JsonResponse
    {
        $this->authorizeMenuAction('view');

        $woDate = (string) $request->input('wo_date', now()->toDateString());
        try {
            $parsedDate = Carbon::parse($woDate)->toDateString();
        } catch (\Throwable) {
            $parsedDate = now()->toDateString();
        }

        return response()->json([
            'wo_number' => $this->generateNextWoNumber($parsedDate),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeMenuAction('create');

        $isAutoNumber = $request->boolean('auto_number', true);
        if ($isAutoNumber) {
            try {
                $dateStr = Carbon::parse((string) $request->input('wo_date', now()->toDateString()))->toDateString();
            } catch (\Throwable) {
                $dateStr = now()->toDateString();
            }
            $request->merge(['wo_number' => $this->generateNextWoNumber($dateStr)]);
        } else {
            $request->merge(['wo_number' => strtoupper(trim((string) $request->input('wo_number', '')))]);
        }

        $validated = $this->validateWorkOrderRequest($request);
        $releaseImmediately = ((string) $request->input('save_action', 'draft')) === 'release';

        $workOrder = DB::transaction(function () use ($validated, $isAutoNumber, $releaseImmediately) {
            $so = SalesOrder::query()->lockForUpdate()->findOrFail((int) $validated['sales_order_id']);
            if ($so->status !== 'locked') {
                throw ValidationException::withMessages([
                    'sales_order_id' => "Sales Order {$so->so_number} harus berstatus Locked sebelum dibuatkan WO / SPK.",
                ]);
            }

            $soItem = SalesOrderItem::query()
                ->where('sales_order_id', $so->id)
                ->findOrFail((int) $validated['sales_order_item_id']);

            $alreadyScheduled = (float) WorkOrder::query()
                ->where('sales_order_item_id', $soItem->id)
                ->where('status', '!=', 'cancelled')
                ->sum('target_qty');

            $remaining = round((float) $soItem->qty - $alreadyScheduled, 4);
            $targetQty = round((float) $validated['target_qty'], 4);

            if ($targetQty > $remaining + 0.0001) {
                throw ValidationException::withMessages([
                    'target_qty' => "Target Qty ({$targetQty}) melebihi sisa kuota SO yang belum dijadwalkan ({$remaining} {$soItem->unit}).",
                ]);
            }

            $bom = $this->resolveActiveBomForItem($soItem, $validated['bom_code'] ?? null);
            if (! $bom) {
                throw ValidationException::withMessages([
                    'bom_code' => "Master BOM aktif untuk SKU {$soItem->finished_good_sku} belum tersedia.",
                ]);
            }

            $lineMaster = ! empty($validated['production_line_id']) && Schema::hasTable('production_lines')
                ? ProductionLine::find((int) $validated['production_line_id'])
                : null;

            $productionLineLabel = $lineMaster
                ? ($lineMaster->process_type ? "{$lineMaster->name} ({$lineMaster->process_type})" : $lineMaster->name)
                : $this->nullableTrim($validated['production_line'] ?? null);

            $woNumber = $isAutoNumber
                ? $this->generateNextWoNumber((string) $validated['wo_date'])
                : strtoupper(trim((string) $validated['wo_number']));

            $actorId = $this->currentKaryawanId();

            $wo = WorkOrder::create([
                'wo_number' => $woNumber,
                'batch_code' => $this->nullableTrim($validated['batch_code'] ?? null),
                'sales_order_id' => $so->id,
                'sales_order_item_id' => $soItem->id,
                'finished_good_id' => $soItem->finished_good_id,
                'finished_good_sku' => $soItem->finished_good_sku,
                'item_name' => $soItem->item_name,
                'bom_header_id' => $bom->id,
                'bom_code' => $bom->bom_code,
                'production_line_id' => $lineMaster?->id,
                'production_line' => $productionLineLabel,
                'warehouse_id' => $validated['warehouse_id'] ?? $lineMaster?->warehouse_id ?? $so->warehouse_id,
                'wo_date' => $validated['wo_date'],
                'planned_start_date' => $validated['planned_start_date'] ?? null,
                'target_date' => $validated['target_date'] ?? $soItem->delivery_date ?? $so->delivery_date,
                'target_qty' => $targetQty,
                'completed_qty' => 0,
                'scrap_qty' => 0,
                'unit' => $soItem->unit,
                'priority' => $validated['priority'] ?? 'normal',
                'status' => $releaseImmediately ? 'released' : 'draft',
                'notes' => $this->nullableTrim($validated['notes'] ?? null),
                'created_by_karyawan_id' => $actorId,
                'released_at' => $releaseImmediately ? now() : null,
                'released_by_karyawan_id' => $releaseImmediately ? $actorId : null,
            ]);

            $this->syncWorkOrderMaterials($wo, $bom, $targetQty);

            return $wo;
        });

        $msg = $releaseImmediately
            ? "WO / SPK {$workOrder->wo_number} berhasil dibuat dan dirilis ke lantai produksi."
            : "Draft WO / SPK {$workOrder->wo_number} berhasil disimpan.";

        return redirect()->route('transaksi.work-orders.index')->with('success', $msg);
    }

    public function update(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorizeMenuAction('update');

        if ($workOrder->status !== 'draft') {
            return back()->with('error', "WO / SPK {$workOrder->wo_number} hanya bisa diubah saat berstatus Draft.");
        }

        $request->merge([
            'wo_number' => strtoupper(trim((string) $request->input('wo_number', $workOrder->wo_number))),
            'sales_order_id' => $workOrder->sales_order_id,
            'sales_order_item_id' => $workOrder->sales_order_item_id,
        ]);

        $validated = $this->validateWorkOrderRequest($request, $workOrder->id);
        $releaseImmediately = ((string) $request->input('save_action', 'draft')) === 'release';

        DB::transaction(function () use ($workOrder, $validated, $releaseImmediately) {
            $soItem = SalesOrderItem::findOrFail($workOrder->sales_order_item_id);

            $otherScheduled = (float) WorkOrder::query()
                ->where('sales_order_item_id', $soItem->id)
                ->where('id', '!=', $workOrder->id)
                ->where('status', '!=', 'cancelled')
                ->sum('target_qty');

            $remaining = round((float) $soItem->qty - $otherScheduled, 4);
            $targetQty = round((float) $validated['target_qty'], 4);

            if ($targetQty > $remaining + 0.0001) {
                throw ValidationException::withMessages([
                    'target_qty' => "Target Qty ({$targetQty}) melebihi sisa kuota SO ({$remaining} {$soItem->unit}).",
                ]);
            }

            $bom = $this->resolveActiveBomForItem($soItem, $validated['bom_code'] ?? $workOrder->bom_code);
            if (! $bom) {
                throw ValidationException::withMessages([
                    'bom_code' => "Master BOM aktif untuk SKU {$soItem->finished_good_sku} belum tersedia.",
                ]);
            }

            $lineMaster = ! empty($validated['production_line_id']) && Schema::hasTable('production_lines')
                ? ProductionLine::find((int) $validated['production_line_id'])
                : null;

            $productionLineLabel = $lineMaster
                ? ($lineMaster->process_type ? "{$lineMaster->name} ({$lineMaster->process_type})" : $lineMaster->name)
                : $this->nullableTrim($validated['production_line'] ?? $workOrder->production_line);

            $actorId = $this->currentKaryawanId();

            $workOrder->update([
                'wo_number' => strtoupper(trim((string) $validated['wo_number'])),
                'batch_code' => $this->nullableTrim($validated['batch_code'] ?? null),
                'bom_header_id' => $bom->id,
                'bom_code' => $bom->bom_code,
                'production_line_id' => $lineMaster?->id,
                'production_line' => $productionLineLabel,
                'warehouse_id' => $validated['warehouse_id'] ?? $lineMaster?->warehouse_id ?? $workOrder->warehouse_id,
                'wo_date' => $validated['wo_date'],
                'planned_start_date' => $validated['planned_start_date'] ?? null,
                'target_date' => $validated['target_date'] ?? null,
                'target_qty' => $targetQty,
                'priority' => $validated['priority'] ?? 'normal',
                'status' => $releaseImmediately ? 'released' : 'draft',
                'notes' => $this->nullableTrim($validated['notes'] ?? null),
                'released_at' => $releaseImmediately ? now() : $workOrder->released_at,
                'released_by_karyawan_id' => $releaseImmediately ? $actorId : $workOrder->released_by_karyawan_id,
            ]);

            $workOrder->materials()->delete();
            $this->syncWorkOrderMaterials($workOrder, $bom, $targetQty);
        });

        $msg = $releaseImmediately
            ? "WO / SPK {$workOrder->wo_number} diperbarui dan dirilis ke lantai produksi."
            : "Draft WO / SPK {$workOrder->wo_number} berhasil diperbarui.";

        return redirect()->route('transaksi.work-orders.index')->with('success', $msg);
    }

    public function storeBom(Request $request): RedirectResponse
    {
        $this->authorizeMenuAction('create');

        $validated = $request->validate([
            'bom_code' => ['required', 'string', 'max:50', Rule::unique('bom_headers', 'bom_code')],
            'parent_sku' => ['required', 'string', 'max:50'],
            'parent_name' => ['nullable', 'string', 'max:180'],
            'version' => ['nullable', 'string', 'max:30'],
            'output_qty' => ['required', 'numeric', 'gt:0'],
            'output_unit' => ['required', 'string', 'max:20'],
            'effective_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.component_sku' => ['required', 'string', 'max:50'],
            'items.*.component_name' => ['nullable', 'string', 'max:180'],
            'items.*.component_type' => ['required', Rule::in(['raw_material', 'semi_finished'])],
            'items.*.qty_per_unit' => ['required', 'numeric', 'gt:0'],
            'items.*.scrap_factor_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $bom = DB::transaction(function () use ($validated, $request) {
            $parentSku = strtoupper(trim($validated['parent_sku']));
            $fg = Schema::hasTable('finished_goods')
                ? FinishedGood::query()->where('sku', $parentSku)->first()
                : null;

            $parentName = $this->nullableTrim($validated['parent_name'] ?? null)
                ?? ($fg?->name ?? $parentSku);

            $isActive = $request->boolean('is_active', true);

            if ($isActive) {
                BomHeader::query()
                    ->where('parent_type', 'finished_good')
                    ->where('parent_sku', $parentSku)
                    ->update(['is_active' => false]);
            }

            $header = BomHeader::create([
                'bom_code' => strtoupper(trim($validated['bom_code'])),
                'parent_type' => 'finished_good',
                'parent_sku' => $parentSku,
                'parent_name' => $parentName,
                'version' => $this->nullableTrim($validated['version'] ?? null) ?? 'V1',
                'output_qty' => round((float) $validated['output_qty'], 4),
                'output_unit' => strtoupper(trim($validated['output_unit'])),
                'effective_date' => $validated['effective_date'] ?? now()->toDateString(),
                'notes' => $this->nullableTrim($validated['notes'] ?? null) ?? 'Dibuat dari PPIC',
                'is_active' => $isActive,
            ]);

            foreach ($validated['items'] as $row) {
                $compSku = strtoupper(trim($row['component_sku']));
                $header->items()->create([
                    'component_type' => $row['component_type'],
                    'component_sku' => $compSku,
                    'component_name' => $this->nullableTrim($row['component_name'] ?? null) ?? $compSku,
                    'qty_per_unit' => (float) $row['qty_per_unit'],
                    'scrap_factor_pct' => round((float) ($row['scrap_factor_pct'] ?? 0), 2),
                    'unit' => strtoupper(trim($row['unit'])),
                    'remarks' => $this->nullableTrim($row['remarks'] ?? null),
                ]);
            }

            return $header;
        });

        return redirect()
            ->route('transaksi.work-orders.index', ['tab' => 'bom'])
            ->with('success', "BOM PPIC {$bom->bom_code} berhasil disimpan dan otomatis masuk ke Master BOM.");
    }

    public function release(WorkOrder $workOrder): RedirectResponse
    {
        $this->authorizeMenuAction('update');

        if ($workOrder->status !== 'draft') {
            return back()->with('error', "WO / SPK {$workOrder->wo_number} tidak berstatus Draft.");
        }

        $workOrder->update([
            'status' => 'released',
            'released_at' => now(),
            'released_by_karyawan_id' => $this->currentKaryawanId(),
        ]);

        return back()->with('success', "WO / SPK {$workOrder->wo_number} berhasil dirilis (Released) ke Produksi & Gudang.");
    }

    public function updateProgress(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorizeMenuAction('update');

        if (! in_array($workOrder->status, ['released', 'in_progress'], true)) {
            return back()->with('error', "Realisasi produksi hanya dapat dicatat pada WO berstatus Released atau In Progress.");
        }

        $validated = $request->validate([
            'completed_qty' => ['required', 'numeric', 'min:0'],
            'scrap_qty' => ['nullable', 'numeric', 'min:0'],
            'mark_completed' => ['nullable', 'boolean'],
        ]);

        $completedQty = round((float) $validated['completed_qty'], 4);
        $scrapQty = round((float) ($validated['scrap_qty'] ?? 0), 4);
        $markCompleted = $request->boolean('mark_completed') || $completedQty >= (float) $workOrder->target_qty;

        $workOrder->update([
            'completed_qty' => $completedQty,
            'scrap_qty' => $scrapQty,
            'status' => $markCompleted ? 'completed' : ($completedQty > 0 ? 'in_progress' : $workOrder->status),
            'completed_at' => $markCompleted ? now() : null,
            'completed_by_karyawan_id' => $markCompleted ? $this->currentKaryawanId() : null,
        ]);

        return back()->with('success', "Realisasi produksi WO {$workOrder->wo_number} berhasil diperbarui.");
    }

    public function cancel(WorkOrder $workOrder): RedirectResponse
    {
        $this->authorizeMenuAction('delete');

        if (! in_array($workOrder->status, ['draft', 'released'], true) || (float) $workOrder->completed_qty > 0) {
            return back()->with('error', "WO / SPK {$workOrder->wo_number} tidak dapat dibatalkan karena sudah berjalan/selesai.");
        }

        $workOrder->update(['status' => 'cancelled']);

        return back()->with('success', "WO / SPK {$workOrder->wo_number} dibatalkan dan kuota dikembalikan ke antrean SO.");
    }

    public function cetakPdf(WorkOrder $workOrder): Response
    {
        $this->authorizeMenuAction('view');

        $workOrder->load([
            'salesOrder.customer',
            'salesOrderItem',
            'finishedGood',
            'bomHeader',
            'productionLineMaster',
            'warehouse',
            'materials',
            'createdBy',
            'releasedBy',
        ]);

        $filename = 'spk-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $workOrder->wo_number) . '.pdf';

        $pdf = Pdf::loadView('transaksi.work-orders.cetak-pdf', [
            'workOrder' => $workOrder,
            'printedAt' => now()->format('d/m/Y H:i'),
            'printedBy' => $this->currentActorName(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }

    private function validateWorkOrderRequest(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = Rule::unique('work_orders', 'wo_number');
        if ($ignoreId) {
            $uniqueRule = $uniqueRule->ignore($ignoreId);
        }

        $lineRule = Schema::hasTable('production_lines')
            ? ['nullable', 'integer', Rule::exists('production_lines', 'id')]
            : ['nullable', 'integer'];

        return $request->validate([
            'wo_number' => ['required', 'string', 'max:40', $uniqueRule],
            'batch_code' => ['nullable', 'string', 'max:40'],
            'sales_order_id' => ['required', 'integer', Rule::exists('sales_orders', 'id')],
            'sales_order_item_id' => ['required', 'integer', Rule::exists('sales_order_items', 'id')],
            'bom_code' => ['nullable', 'string', 'max:50'],
            'production_line_id' => $lineRule,
            'production_line' => ['nullable', 'string', 'max:60'],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'id')],
            'wo_date' => ['required', 'date'],
            'planned_start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'target_qty' => ['required', 'numeric', 'gt:0'],
            'priority' => ['nullable', Rule::in(['normal', 'high', 'urgent'])],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function resolveActiveBomForItem(SalesOrderItem $soItem, ?string $requestedBomCode = null): ?BomHeader
    {
        $query = BomHeader::query()
            ->with('items')
            ->where('parent_type', 'finished_good')
            ->where('parent_sku', $soItem->finished_good_sku)
            ->where('is_active', true);

        if ($requestedBomCode) {
            $matched = (clone $query)->where('bom_code', $requestedBomCode)->first();
            if ($matched) {
                return $matched;
            }
        }

        if ($soItem->bom_header_id) {
            $matched = (clone $query)->where('id', $soItem->bom_header_id)->first();
            if ($matched) {
                return $matched;
            }
        }

        return $query->orderByDesc('id')->first();
    }

    private function syncWorkOrderMaterials(WorkOrder $wo, BomHeader $bom, float $targetQty): void
    {
        $outputQty = (float) ($bom->output_qty ?: 1);
        $multiplier = $targetQty / ($outputQty > 0 ? $outputQty : 1);

        foreach ($bom->items as $comp) {
            $qtyPerUnit = (float) ($comp->qty_per_unit ?? 0);
            $scrapPct = (float) ($comp->scrap_factor_pct ?? 0);
            $grossReq = round($multiplier * $qtyPerUnit * (1 + ($scrapPct / 100)), 4);

            WorkOrderMaterial::create([
                'work_order_id' => $wo->id,
                'material_sku' => strtoupper(trim((string) $comp->component_sku)),
                'material_name' => (string) ($comp->component_name ?? $comp->component_sku),
                'material_category' => (string) ($comp->component_type ?? 'raw_material'),
                'unit' => strtoupper(trim((string) $comp->unit)),
                'qty_per_unit' => $qtyPerUnit,
                'scrap_factor_pct' => $scrapPct,
                'required_qty' => $grossReq,
                'allocated_qty' => 0,
                'issued_qty' => 0,
            ]);
        }
    }

    /** @return array<string, float> */
    private function resolveMaterialStockMap(): array
    {
        if (! Schema::hasTable('raw_materials')) {
            return [];
        }

        $stockCol = collect(['current_stock', 'stock_qty', 'qty_on_hand', 'stock'])
            ->first(fn (string $col) => Schema::hasColumn('raw_materials', $col));

        if (! $stockCol || ! Schema::hasColumn('raw_materials', 'sku')) {
            return [];
        }

        return DB::table('raw_materials')
            ->pluck($stockCol, 'sku')
            ->mapWithKeys(fn ($val, $sku) => [strtoupper(trim((string) $sku)) => (float) $val])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function buildMrpSummary(array $stockBySku): array
    {
        $rows = WorkOrderMaterial::query()
            ->whereHas('workOrder', fn ($q) => $q->whereIn('status', ['draft', 'released', 'in_progress']))
            ->selectRaw('material_sku, MAX(material_name) as material_name, MAX(material_category) as material_category, MAX(unit) as unit, SUM(required_qty) as total_required, SUM(issued_qty) as total_issued')
            ->groupBy('material_sku')
            ->orderBy('material_sku')
            ->get();

        return $rows->map(function ($row) use ($stockBySku) {
            $sku = strtoupper(trim((string) $row->material_sku));
            $required = round((float) $row->total_required, 4);
            $issued = round((float) $row->total_issued, 4);
            $openNeed = max(0.0, round($required - $issued, 4));
            $onHand = round((float) ($stockBySku[$sku] ?? 0), 4);
            $shortage = max(0.0, round($openNeed - $onHand, 4));

            return [
                'material_sku' => $sku,
                'material_name' => $row->material_name,
                'material_category' => $row->material_category,
                'unit' => $row->unit,
                'total_required' => $required,
                'total_issued' => $issued,
                'open_need' => $openNeed,
                'on_hand_qty' => $onHand,
                'shortage_qty' => $shortage,
            ];
        })->values()->all();
    }

    private function generateNextWoNumber(string $woDate): string
    {
        $prefix = 'WO-' . Carbon::parse($woDate)->format('Ym') . '-';

        $latest = WorkOrder::query()
            ->where('wo_number', 'like', $prefix . '%')
            ->orderByDesc('wo_number')
            ->value('wo_number');

        $nextSeq = 1;
        if ($latest && preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $latest, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            if (! WorkOrder::query()->where('wo_number', $candidate)->exists()) {
                return $candidate;
            }
            $nextSeq++;
        } while (true);
    }

    private function currentActorName(): string
    {
        $user = Auth::user();
        if ($user) {
            if (! empty($user->nama)) {
                return (string) $user->nama;
            }
            if (! empty($user->name)) {
                return (string) $user->name;
            }
        }
        $actorId = $this->currentKaryawanId();
        if ($actorId) {
            $nama = Karyawan::query()->where('id', $actorId)->value('nama');
            if ($nama) {
                return (string) $nama;
            }
        }
        return 'Sistem';
    }

    private function currentKaryawanId(): ?int
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }
        if (! empty($user->karyawan_id) && is_numeric($user->karyawan_id)) {
            return (int) $user->karyawan_id;
        }
        if (isset($user->id) && is_numeric($user->id)) {
            return (int) $user->id;
        }
        return null;
    }

    /** @return array{view: bool, create: bool, update: bool, delete: bool} */
    private function resolvePermissions(): array
    {
        $user = Auth::user();
        if (! $user || ! method_exists($user, 'hasMenuAccess')) {
            return ['view' => true, 'create' => true, 'update' => true, 'delete' => true];
        }

        $menuKey = 'work_orders';
        return [
            'view' => $user->hasMenuAccess($menuKey, 'view'),
            'create' => $user->hasMenuAccess($menuKey, 'create'),
            'update' => $user->hasMenuAccess($menuKey, 'update'),
            'delete' => $user->hasMenuAccess($menuKey, 'delete'),
        ];
    }

    private function authorizeMenuAction(string $action): void
    {
        $perms = $this->resolvePermissions();
        if (empty($perms[$action])) {
            abort(403, 'Anda tidak memiliki hak akses untuk tindakan ini.');
        }
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }
}