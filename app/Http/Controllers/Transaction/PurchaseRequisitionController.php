<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\ApprovalNotification;
use App\Models\BomHeader;
use App\Models\Currency;
use App\Models\CustomsCode;
use App\Models\Karyawan;
use App\Models\NonProductionItem;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Models\SalesOrder;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseRequisitionController extends Controller
{
    public function index(Request $request): View
    {
        $perms = $this->resolvePermissions();
        abort_unless($perms['view'], 403, 'Anda tidak memiliki akses melihat Purchase Requisition.');

        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'pr_type' => trim((string) $request->input('pr_type', '')),
            'department_code' => strtoupper(trim((string) $request->input('department_code', ''))),
            'status' => trim((string) $request->input('status', '')),
            'per_page' => in_array((int) $request->input('per_page', 15), [10, 15, 25, 50, 100], true)
                ? (int) $request->input('per_page', 15)
                : 15,
        ];

        $query = PurchaseRequisition::query()
            ->with(['salesOrder', 'warehouse', 'items', 'submittedBy', 'approvedBy'])
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $s = $filters['search'];
                $q->where(function ($sub) use ($s) {
                    $sub->where('pr_number', 'like', "%{$s}%")
                        ->orWhere('so_number_snapshot', 'like', "%{$s}%")
                        ->orWhere('department_code', 'like', "%{$s}%")
                        ->orWhereHas('items', function ($iq) use ($s) {
                            $iq->where('item_sku', 'like', "%{$s}%")
                                ->orWhere('item_name', 'like', "%{$s}%")
                                ->orWhere('spec_detail', 'like', "%{$s}%");
                        });
                });
            })
            ->when($filters['pr_type'] !== '', fn ($q) => $q->where('pr_type', $filters['pr_type']))
            ->when($filters['department_code'] !== '', fn ($q) => $q->where('department_code', $filters['department_code']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('pr_date')
            ->orderByDesc('id');

        $requisitions = $query->paginate($filters['per_page'])->withQueryString();

        $lockedSalesOrders = SalesOrder::query()
            ->with(['customer', 'items.bomHeader.items'])
            ->where('status', 'locked')
            ->orderByDesc('locked_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (SalesOrder $so) {
                return [
                    'id' => $so->id,
                    'so_number' => $so->so_number,
                    'customer_name' => $so->customer?->name ?? $so->customer_name,
                    'delivery_date' => optional($so->delivery_date)->format('Y-m-d'),
                    'warehouse_id' => $so->warehouse_id,
                    'bc_doc_code' => $so->bc_doc_code,
                    'currency' => $so->currency ?: 'USD',
                    'total_qty' => (float) $so->total_qty,
                    'items_count' => $so->items->count(),
                ];
            })
            ->values();

        $nonProductionItems = $this->loadNonProductionMasterItems();

        $departments = [
            ['code' => 'IT', 'name' => 'IT & Infrastruktur Jaringan', 'default_category' => 'IT_HARDWARE'],
            ['code' => 'LISTRIK', 'name' => 'Listrik & Utility Pabrik', 'default_category' => 'ELECTRICAL'],
            ['code' => 'MAINTENANCE', 'name' => 'Maintenance & Sparepart', 'default_category' => 'MAINTENANCE_SPARE'],
            ['code' => 'GA', 'name' => 'General Affairs & Fasilitas', 'default_category' => 'FACILITY_GA'],
            ['code' => 'EXIM_BC', 'name' => 'Kepabeanan / Kawasan Berikat', 'default_category' => 'CUSTOMS_OPS'],
        ];

        $expenseCategories = [
            ['code' => 'IT_HARDWARE', 'name' => 'Perangkat IT (AP/Switch/PC/Server/Kabel)', 'dept' => 'IT'],
            ['code' => 'ELECTRICAL', 'name' => 'Material Listrik (MCB/Panel/Kabel/Lampu)', 'dept' => 'LISTRIK'],
            ['code' => 'MAINTENANCE_SPARE', 'name' => 'Suku Cadang & Perawatan Mesin', 'dept' => 'MAINTENANCE'],
            ['code' => 'FACILITY_GA', 'name' => 'Perlengkapan Kantor & Fasilitas Gedung', 'dept' => 'GA'],
            ['code' => 'CUSTOMS_OPS', 'name' => 'Kebutuhan Operasional Dokumen BC', 'dept' => 'EXIM_BC'],
        ];

        $currencies = Currency::query()->where('is_active', true)->orderByDesc('is_base')->orderBy('code')->get();
        $bcDocs = CustomsCode::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $units = Unit::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $nextPrNumber = $this->generateNextPrNumber(now()->toDateString());

        $summary = [
            'total_pr' => PurchaseRequisition::count(),
            'production_pr' => PurchaseRequisition::where('pr_type', 'production')->count(),
            'non_production_pr' => PurchaseRequisition::where('pr_type', 'non_production')->count(),
            'pending_pr' => PurchaseRequisition::where('status', 'pending_approval')->count(),
            'approved_pr' => PurchaseRequisition::where('status', 'approved')->count(),
        ];

        $notifications = $this->loadPrNotifications($perms);

        return view('transaksi.purchase-requisitions.index', compact(
            'requisitions',
            'lockedSalesOrders',
            'nonProductionItems',
            'departments',
            'expenseCategories',
            'currencies',
            'bcDocs',
            'warehouses',
            'units',
            'filters',
            'nextPrNumber',
            'summary',
            'perms',
            'notifications'
        ));
    }

    public function explodeLockedSo(SalesOrder $salesOrder): JsonResponse
    {
        if ($salesOrder->status !== 'locked') {
            return response()->json([
                'message' => "Sales Order {$salesOrder->so_number} belum berstatus Locked.",
                'items' => [],
            ], 422);
        }

        $salesOrder->load(['items.bomHeader.items']);
        $aggregated = [];

        foreach ($salesOrder->items as $soItem) {
            $fgSku = strtoupper(trim((string) $soItem->finished_good_sku));
            $bom = $soItem->bomHeader;

            if (! $bom) {
                $bom = BomHeader::query()
                    ->with('items')
                    ->where('parent_type', 'finished_good')
                    ->where('parent_sku', $fgSku)
                    ->where('is_active', true)
                    ->orderByDesc('id')
                    ->first();
            } else {
                $bom->loadMissing('items');
            }

            if (! $bom || $bom->items->isEmpty()) {
                continue;
            }

            $orderQty = (float) $soItem->qty;
            $bomOutputQty = (float) ($bom->output_qty ?: 1);
            $ratio = $bomOutputQty > 0 ? ($orderQty / $bomOutputQty) : $orderQty;

            foreach ($bom->items as $comp) {
                $compSku = strtoupper(trim((string) ($comp->component_sku ?? '')));
                $unit = strtoupper(trim((string) ($comp->unit ?? 'PCS')));
                $qtyPerUnit = (float) ($comp->qty_per_unit ?? 0);
                $scrapPct = (float) ($comp->scrap_factor_pct ?? 0);

                $baseQty = $qtyPerUnit * $ratio;
                $grossQty = round($baseQty * (1 + ($scrapPct / 100)), 4);

                $key = implode('|', [$compSku, $unit, $bom->bom_code, $fgSku]);
                if (! isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'sales_order_item_id' => $soItem->id,
                        'source_fg_sku' => $fgSku,
                        'bom_header_id' => $bom->id,
                        'bom_code' => $bom->bom_code,
                        'item_sku' => $compSku,
                        'item_name' => $comp->component_name ?: $compSku,
                        'spec_detail' => "BOM {$bom->bom_code} · FG {$fgSku} (Scrap {$scrapPct}%)",
                        'unit' => $unit,
                        'bom_qty_per_so' => round($baseQty, 4),
                        'scrap_factor_pct' => $scrapPct,
                        'suggested_qty' => $grossQty,
                        'qty_requested' => $grossQty,
                        'estimated_unit_price' => 0,
                        'required_date' => optional($soItem->delivery_date ?: $salesOrder->delivery_date)->format('Y-m-d'),
                        'remarks' => "Auto-BOM dari {$salesOrder->so_number}",
                    ];
                } else {
                    $aggregated[$key]['bom_qty_per_so'] = round((float) $aggregated[$key]['bom_qty_per_so'] + $baseQty, 4);
                    $aggregated[$key]['suggested_qty'] = round((float) $aggregated[$key]['suggested_qty'] + $grossQty, 4);
                    $aggregated[$key]['qty_requested'] = round((float) $aggregated[$key]['qty_requested'] + $grossQty, 4);
                }
            }
        }

        return response()->json([
            'sales_order' => [
                'id' => $salesOrder->id,
                'so_number' => $salesOrder->so_number,
                'bc_doc_code' => $salesOrder->bc_doc_code,
                'currency' => $salesOrder->currency ?: 'USD',
                'warehouse_id' => $salesOrder->warehouse_id,
                'delivery_date' => optional($salesOrder->delivery_date)->format('Y-m-d'),
            ],
            'items' => array_values($aggregated),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $perms =$this->resolvePermissions();
        abort_unless($perms['create'], 403, 'Anda tidak memiliki hak membuat pengajuan Purchase Requisition.');

        $validated =$request->validate([
            'pr_number' => ['nullable', 'string', 'max:40', Rule::unique('purchase_requisitions', 'pr_number')],
            'pr_type' => ['required', Rule::in(['production', 'non_production'])],
            'sales_order_id' => ['nullable', 'integer', Rule::exists('sales_orders', 'id')],
            'department_code' => ['nullable', 'string', 'max:30'],
            'expense_category' => ['nullable', 'string', 'max:40'],
            'priority' => ['required', Rule::in(['normal', 'urgent', 'critical'])],
            'pr_date' => ['required', 'date'],
            'required_date' => ['nullable', 'date'],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'id')],
            'bc_doc_code' => ['nullable', 'string', 'max:30', Rule::exists('customs_codes', 'code')],
            'currency' => ['required', 'string', 'max:10', Rule::exists('currencies', 'code')],
            'notes' => ['nullable', 'string'],
            'save_action' => ['nullable', Rule::in(['draft', 'submit_approval'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.non_production_item_id' => ['nullable', 'integer'],
            'items.*.item_sku' => ['nullable', 'string', 'max:50'],
            'items.*.item_name' => ['required', 'string', 'max:180'],
            'items.*.spec_detail' => ['nullable', 'string', 'max:255'],
            'items.*.unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'items.*.qty_requested' => ['required', 'numeric', 'gt:0'],
            'items.*.estimated_unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.required_date' => ['nullable', 'date'],
            'items.*.remarks' => ['nullable', 'string', 'max:200'],
            'items.*.sales_order_item_id' => ['nullable', 'integer'],
            'items.*.source_fg_sku' => ['nullable', 'string', 'max:40'],
            'items.*.bom_header_id' => ['nullable', 'integer'],
            'items.*.bom_code' => ['nullable', 'string', 'max:40'],
            'items.*.bom_qty_per_so' => ['nullable', 'numeric', 'min:0'],
            'items.*.scrap_factor_pct' => ['nullable', 'numeric', 'min:0'],
            'items.*.suggested_qty' => ['nullable', 'numeric', 'min:0'],
        ]);

        $salesOrder = null;
        if ($validated['pr_type'] === 'production') {
            if (empty($validated['sales_order_id'])) {
                return back()->withInput()->with('error', 'PR Produksi wajib memilih Sales Order berstatus Locked.');
            }
            $salesOrder = SalesOrder::findOrFail((int)$validated['sales_order_id']);
            if ($salesOrder->status !== 'locked') {
                return back()->withInput()->with('error', "Sales Order {$salesOrder->so_number} belum berstatus Locked.");
            }
        }

        $submitImmediately = ($validated['save_action'] ?? 'submit_approval') === 'submit_approval';
        $actorId =$this->currentKaryawanId();

        $pr = DB::transaction(function () use ($validated,$salesOrder, $submitImmediately,$actorId) {
            $prNumber = ! empty($validated['pr_number'])
                ? strtoupper(trim((string) $validated['pr_number']))
                : $this->generateNextPrNumber((string)$validated['pr_date']);

            $totalEstimated = 0.0;
            $preparedRows = [];

            foreach ($validated['items'] as $row) {$qtyReq = (float) $row['qty_requested'];$unitPrice = (float) ($row['estimated_unit_price'] ?? 0);$lineTotal = round($qtyReq * $unitPrice, 2);
                $totalEstimated +=$lineTotal;

                $preparedRows[] = [
                    'sales_order_item_id' => $validated['pr_type'] === 'production' ? ($row['sales_order_item_id'] ?? null) : null,
                    'source_fg_sku' => $validated['pr_type'] === 'production' ? ($row['source_fg_sku'] ?? null) : null,
                    'bom_header_id' => $validated['pr_type'] === 'production' ? ($row['bom_header_id'] ?? null) : null,
                    'bom_code' => $validated['pr_type'] === 'production' ? ($row['bom_code'] ?? null) : null,
                    'item_sku' => ! empty($row['item_sku']) ? strtoupper(trim((string) $row['item_sku'])) : null,
                    'item_name' => trim((string) $row['item_name']),
                    'spec_detail' => $this->nullableTrim($row['spec_detail'] ?? null),
                    'unit' => strtoupper(trim((string) $row['unit'])),
                    'bom_qty_per_so' => (float) ($row['bom_qty_per_so'] ?? 0),
                    'scrap_factor_pct' => (float) ($row['scrap_factor_pct'] ?? 0),
                    'suggested_qty' => (float) ($row['suggested_qty'] ?? $qtyReq),
                    'qty_requested' => $qtyReq,
                    'qty_ordered' => 0,
                    'estimated_unit_price' => $unitPrice,
                    'estimated_line_total' => $lineTotal,
                    'required_date' => $row['required_date'] ?? ($validated['required_date'] ?? null),
                    'remarks' => $this->nullableTrim($row['remarks'] ?? null),
                ];
            }

            $deptCode =$validated['pr_type'] === 'production'
                ? 'PPIC_PROD'
                : strtoupper(trim((string) ($validated['department_code'] ?? 'IT')));

            $header = PurchaseRequisition::create([
                'pr_number' => $prNumber,
                'pr_type' => $validated['pr_type'],
                'sales_order_id' => $salesOrder?->id,
                'so_number_snapshot' => $salesOrder?->so_number,
                'department_code' => $deptCode,
                'expense_category' => $validated['pr_type'] === 'non_production'
                    ? strtoupper(trim((string) ($validated['expense_category'] ?? 'IT_HARDWARE')))
                    : 'BOM_MATERIAL',
                'priority' => $validated['priority'],
                'pr_date' => $validated['pr_date'],
                'required_date' => $validated['required_date'] ?? null,
                'warehouse_id' => $validated['warehouse_id'] ?? ($salesOrder?->warehouse_id),
                'bc_doc_code' => $validated['bc_doc_code'] ?? ($salesOrder?->bc_doc_code),
                'currency' => strtoupper((string) $validated['currency']),
                'estimated_total' => round($totalEstimated, 2),
                'status' =>$submitImmediately ? 'pending_approval' : 'draft',
                'submitted_at' => $submitImmediately ? now() : null,
                'submitted_by_karyawan_id' => $submitImmediately ? $actorId : null,
                'notes' => $this->nullableTrim($validated['notes'] ?? null),
            ]);

            foreach ($preparedRows as$itemData) {
                PurchaseRequisitionItem::create(array_merge($itemData, [
                    'purchase_requisition_id' => $header->id,
                ]));
            }

            return $header;
        });

        if ($submitImmediately) {
            $this->notifyPrEvent($pr,
                'submitted',
                "PR {$pr->pr_number} masuk ke Approval Center untuk persetujuan Atasan (Tahap 1).",
                'APPROVER_L1',
                $pr->submitted_by_karyawan_id
            );
        }

        $msg =$submitImmediately
            ? "Purchase Requisition {$pr->pr_number} berhasil diajukan dan masuk ke Approval Center."
            : "Purchase Requisition {$pr->pr_number} disimpan sebagai Draft.";

        return redirect()
            ->route('transaksi.purchase-requisitions.index')
            ->with('success', $msg);
    }

    public function submit(PurchaseRequisition $purchaseRequisition): RedirectResponse
    {
        if ($purchaseRequisition->status !== 'draft') {
            return back()->with('error', "PR {$purchaseRequisition->pr_number} hanya dapat diajukan dari status Draft.");
        }

        $actorId = $this->resolveCurrentKaryawanId();
        $actorName = $this->resolveCurrentActorName($actorId);

        DB::transaction(function () use ($purchaseRequisition, $actorId) {
            $purchaseRequisition->update([
                'status' => 'pending_approval',
                'submitted_at' => now(),
                'submitted_by_karyawan_id' => $actorId,
                'rejection_reason' => null,
            ]);
        });

        if (Schema::hasTable('approval_notifications')) {
            $payload = [
                'module_key' => 'purchase_requisitions',
                'reference_type' => PurchaseRequisition::class,
                'reference_id' => $purchaseRequisition->id,
                'reference_code' => $purchaseRequisition->pr_number,
                'event_type' => 'submitted',
                'title' => "Pengajuan PR ({$purchaseRequisition->pr_number})",
                'message' => "PR {$purchaseRequisition->pr_number} diajukan dan menunggu approval atasan di Approval Center.",
                'target_stage' => 'l1',
                'actor_name' => $actorName,
                'actor_karyawan_id' => $actorId,
                'is_read' => false,
            ];

            if (Schema::hasColumn('approval_notifications', 'requester_id')) {
                $payload['requester_id'] = $actorId;
            }

            ApprovalNotification::create($payload);
        }

        return back()->with('success', "PR {$purchaseRequisition->pr_number} berhasil diajukan dan masuk antrean Approval Center.");
    
    }

    /**
     * Approval Atasan 1 Tahap dari Approval Center + update status material WO.
     */
    public function approveFromApprovalCenter(PurchaseRequisition $purchaseRequisition): RedirectResponse
    {
        $perms = $this->resolvePermissions();
        abort_unless($perms['approve_l1'], 403, 'Anda tidak memiliki hak Approval Atasan (Tahap 1) untuk PR di Approval Center.');

        if ($purchaseRequisition->status !== 'pending_approval') {
            return back()->with('error', "PR {$purchaseRequisition->pr_number} tidak sedang menunggu approval di Approval Center.");
        }

        DB::transaction(function () use ($purchaseRequisition) {
            $purchaseRequisition->update([
                'status' => 'approved',
                'approved_at' => now(),
                'approved_by_karyawan_id' => $this->currentKaryawanId(),
                'rejection_reason' => null,
            ]);

            $this->syncWorkOrderMaterialStatus($purchaseRequisition, 'pr_approved');
        });

        $this->notifyPrEvent(
            $purchaseRequisition,
            'approved',
            "PR {$purchaseRequisition->pr_number} disetujui di Approval Center; status kebutuhan material WO diperbarui menjadi PR Approved.",
            'REQUESTER',
            $purchaseRequisition->submitted_by_karyawan_id
        );

        return back()->with('success', "PR {$purchaseRequisition->pr_number} disetujui dan status kebutuhan material Work Order diperbarui.");
    }

    /**
     * Kembalikan PR ke Draft dari Approval Center dengan catatan revisi.
     */
    public function rejectFromApprovalCenter(Request $request, PurchaseRequisition $purchaseRequisition): RedirectResponse
    {
        $perms = $this->resolvePermissions();
        abort_unless($perms['approve_l1'], 403, 'Anda tidak memiliki hak mengembalikan PR untuk revisi.');

        if ($purchaseRequisition->status !== 'pending_approval') {
            return back()->with('error', "PR {$purchaseRequisition->pr_number} tidak sedang menunggu approval di Approval Center.");
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:200'],
        ]);

        $reason = trim((string) $validated['rejection_reason']);

        DB::transaction(function () use ($purchaseRequisition, $reason) {
            $purchaseRequisition->update([
                'status' => 'draft',
                'approved_at' => null,
                'approved_by_karyawan_id' => null,
                'rejection_reason' => mb_substr('[' . now()->format('d/m/Y H:i') . "] {$reason}", 0, 255),
            ]);

            $this->syncWorkOrderMaterialStatus($purchaseRequisition, 'pending_pr');
        });

        $this->notifyPrEvent(
            $purchaseRequisition,
            'rejected',
            "PR {$purchaseRequisition->pr_number} dikembalikan ke Draft dari Approval Center. Catatan: {$reason}",
            'REQUESTER',
            $purchaseRequisition->submitted_by_karyawan_id
        );

        return back()->with('success', "PR {$purchaseRequisition->pr_number} dikembalikan ke status Draft untuk revisi.");
    }

    public function markNotificationRead(int $notificationId): RedirectResponse
    {
        if (Schema::hasTable('purchase_requisition_notifications')) {
            DB::table('purchase_requisition_notifications')
                ->where('id', $notificationId)
                ->update([
                    'is_read' => 1,
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        return back();
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        if (Schema::hasTable('purchase_requisition_notifications')) {
            DB::table('purchase_requisition_notifications')
                ->where('is_read', 0)
                ->update([
                    'is_read' => 1,
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        return back()->with('success', 'Semua notifikasi Purchase Requisition telah ditandai dibaca.');
    }

    private function syncWorkOrderMaterialStatus(PurchaseRequisition $pr, string $targetMaterialStatus): void
    {
        if ($pr->pr_type !== 'production') {
            return;
        }

        $woTable = collect([
            'work_order_materials',
            'work_order_items',
            'wo_materials',
            'wo_items',
        ])->first(fn (string $t): bool => Schema::hasTable($t));

        $woHeaderTable = collect([
            'work_orders',
            'wo_headers',
        ])->first(fn (string $t): bool => Schema::hasTable($t));

        if (! $woTable && ! $woHeaderTable) {
            return;
        }

        $pr->loadMissing('items');
        $skus = $pr->items
            ->pluck('item_sku')
            ->filter()
            ->map(fn ($s) => strtoupper(trim((string) $s)))
            ->unique()
            ->values();

        if ($woTable) {
            $cols = Schema::getColumnListing($woTable);
            $hasCol = static fn (string $c): bool => in_array($c, $cols, true);

            $statusCol = collect(['material_status', 'requirement_status', 'pr_status', 'status'])
                ->first(fn (string $c): bool => $hasCol($c));

            if ($statusCol) {
                $updateData = [$statusCol => $targetMaterialStatus];

                if ($hasCol('purchase_requisition_id')) {
                    $updateData['purchase_requisition_id'] = $pr->id;
                }
                if ($hasCol('pr_number')) {
                    $updateData['pr_number'] = $pr->pr_number;
                }
                if ($hasCol('pr_approved_at')) {
                    $updateData['pr_approved_at'] = $targetMaterialStatus === 'pr_approved' ? now() : null;
                }
                if ($hasCol('updated_at')) {
                    $updateData['updated_at'] = now();
                }

                $query = DB::table($woTable);

                if ($pr->sales_order_id && $hasCol('sales_order_id')) {
                    $query->where('sales_order_id', $pr->sales_order_id);
                } elseif ($pr->sales_order_id && $woHeaderTable && $hasCol('work_order_id')) {
                    $woHeaderCols = Schema::getColumnListing($woHeaderTable);
                    if (in_array('sales_order_id', $woHeaderCols, true)) {
                        $woIds = DB::table($woHeaderTable)
                            ->where('sales_order_id', $pr->sales_order_id)
                            ->pluck('id');
                        if ($woIds->isNotEmpty()) {
                            $query->whereIn('work_order_id', $woIds);
                        }
                    }
                }

                $skuCol = collect(['material_sku', 'item_sku', 'component_sku', 'sku'])
                    ->first(fn (string $c): bool => $hasCol($c));

                if ($skuCol && $skus->isNotEmpty()) {
                    $query->whereIn(DB::raw("UPPER({$skuCol})"), $skus->all());
                }

                $query->update($updateData);
            }
        }

        if (! $woTable && $woHeaderTable && $pr->sales_order_id) {
            $hCols = Schema::getColumnListing($woHeaderTable);
            $hasHCol = static fn (string $c): bool => in_array($c, $hCols, true);
            $hStatusCol = collect(['material_status', 'requirement_status', 'pr_status'])
                ->first(fn (string $c): bool => $hasHCol($c));

            if ($hStatusCol && $hasHCol('sales_order_id')) {
                $hUpdate = [$hStatusCol => $targetMaterialStatus];
                if ($hasHCol('pr_number')) {
                    $hUpdate['pr_number'] = $pr->pr_number;
                }
                if ($hasHCol('updated_at')) {
                    $hUpdate['updated_at'] = now();
                }

                DB::table($woHeaderTable)
                    ->where('sales_order_id', $pr->sales_order_id)
                    ->update($hUpdate);
            }
        }
    }

    private function notifyPrEvent(
        PurchaseRequisition $pr,
        string $eventType,
        string $message,
        string $targetRole,
        ?int $recipientKaryawanId = null
    ): void {
        if (! Schema::hasTable('purchase_requisition_notifications')) {
            return;
        }

        $user = Auth::user();
        $actorName = $user?->name
            ?? $user?->nama
            ?? $user?->username
            ?? 'Sistem';

        $title = match ($eventType) {
            'submitted' => "PR Masuk Approval Center ({$pr->pr_number})",
            'approved' => "PR Disetujui di Approval Center ({$pr->pr_number})",
            'rejected' => "Revisi PR dari Approval Center ({$pr->pr_number})",
            default => "Update PR ({$pr->pr_number})",
        };

        DB::table('purchase_requisition_notifications')->insert([
            'purchase_requisition_id' => $pr->id,
            'pr_number' => $pr->pr_number,
            'event_type' => $eventType,
            'title' => $title,
            'message' => mb_substr($message, 0, 255),
            'target_role' => $targetRole,
            'recipient_user_id' => null,
            'recipient_karyawan_id' => $recipientKaryawanId,
            'actor_user_id' => isset($user?->id) && is_numeric($user->id) ? (int) $user->id : null,
            'actor_name' => mb_substr((string) $actorName, 0, 120),
            'route_url' => route('transaksi.approval.index', ['doc' => 'pr']),
            'is_read' => 0,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function loadPrNotifications(array $perms): array
    {
        if (! Schema::hasTable('purchase_requisition_notifications')) {
            return [
                'items' => collect(),
                'unread_count' => 0,
            ];
        }

        $currentKarId = $this->currentKaryawanId();
        $canApprove = ! empty($perms['approve_l1']);

        $baseQuery = DB::table('purchase_requisition_notifications')
            ->where(function ($q) use ($currentKarId, $canApprove) {
                if ($canApprove) {
                    $q->orWhere('target_role', 'APPROVER_L1');
                }
                if ($currentKarId) {
                    $q->orWhere('recipient_karyawan_id', $currentKarId);
                }
                if (! $canApprove && ! $currentKarId) {
                    $q->where('id', '>', 0);
                }
            });

        $unreadCount = (clone $baseQuery)->where('is_read', 0)->count();

        $items = (clone $baseQuery)
            ->orderBy('is_read')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(function ($row) {
                return (object) [
                    'id' => (int) $row->id,
                    'pr_number' => (string) $row->pr_number,
                    'event_type' => (string) $row->event_type,
                    'title' => (string) $row->title,
                    'message' => (string) $row->message,
                    'actor_name' => (string) ($row->actor_name ?? 'Sistem'),
                    'route_url' => (string) ($row->route_url ?: route('transaksi.approval.index', ['doc' => 'pr'])),
                    'is_read' => (bool) $row->is_read,
                    'created_at' => $row->created_at ? Carbon::parse($row->created_at) : null,
                ];
            });

        return [
            'items' => $items,
            'unread_count' => $unreadCount,
        ];
    }

    private function loadNonProductionMasterItems()
    {
        if (! Schema::hasTable('non_production_items')) {
            return collect();
        }

        $cols = Schema::getColumnListing('non_production_items');
        $hasCol = static fn (string $name): bool => in_array($name, $cols, true);

        $codeCol = collect(['code', 'sku', 'item_code', 'kode', 'material_code'])->first(fn ($c) => $hasCol($c));
        $nameCol = collect(['name', 'item_name', 'nama', 'nama_barang'])->first(fn ($c) => $hasCol($c));
        $deptCol = collect(['department_code', 'dept_code', 'department', 'departemen'])->first(fn ($c) => $hasCol($c));
        $catCol = collect(['expense_category', 'category_code', 'category', 'kategori'])->first(fn ($c) => $hasCol($c));
        $specCol = collect(['spec_detail', 'specification', 'spec', 'spesifikasi', 'description'])->first(fn ($c) => $hasCol($c));
        $unitCol = collect(['unit', 'uom', 'satuan'])->first(fn ($c) => $hasCol($c));
        $priceCol = collect(['estimated_unit_price', 'unit_price', 'default_price', 'price', 'harga'])->first(fn ($c) => $hasCol($c));

        $queryMaster = NonProductionItem::query()
            ->when($hasCol('is_active'), fn ($q) => $q->where('is_active', true));

        if ($deptCol) {
            $queryMaster->orderBy($deptCol);
        }
        if ($codeCol) {
            $queryMaster->orderBy($codeCol);
        } elseif ($nameCol) {
            $queryMaster->orderBy($nameCol);
        } else {
            $queryMaster->orderBy('id');
        }

        return $queryMaster->get()
            ->map(function (NonProductionItem $m) use ($codeCol, $nameCol, $deptCol, $catCol, $specCol, $unitCol, $priceCol) {
                return [
                    'id' => (int) $m->id,
                    'sku' => $codeCol ? strtoupper((string) ($m->{$codeCol} ?? '')) : ('NP-' . $m->id),
                    'name' => $nameCol ? (string) ($m->{$nameCol} ?? '') : ('Item #' . $m->id),
                    'department_code' => $deptCol ? strtoupper((string) ($m->{$deptCol} ?? 'IT')) : 'IT',
                    'expense_category' => $catCol ? strtoupper((string) ($m->{$catCol} ?? 'IT_HARDWARE')) : 'IT_HARDWARE',
                    'spec_detail' => $specCol ? (string) ($m->{$specCol} ?? '') : '',
                    'unit' => $unitCol ? strtoupper((string) ($m->{$unitCol} ?: 'PCS')) : 'PCS',
                    'estimated_unit_price' => $priceCol ? (float) ($m->{$priceCol} ?? 0) : 0,
                ];
            })
            ->values();
    }

    private function resolvePermissions(): array
    {
        $user = Auth::user();
        if (! $user || ! method_exists($user, 'hasMenuAccess')) {
            return [
                'view' => true,
                'create' => true,
                'update' => true,
                'delete' => true,
                'approve_l1' => true,
            ];
        }

        return [
            'view' => $user->hasMenuAccess('purchase_requisitions', 'view'),
            'create' => $user->hasMenuAccess('purchase_requisitions', 'create'),
            'update' => $user->hasMenuAccess('purchase_requisitions', 'update'),
            'delete' => $user->hasMenuAccess('purchase_requisitions', 'delete'),
            'approve_l1' => $user->hasMenuAccess('purchase_requisitions', 'approve_l1'),
        ];
    }

    private function generateNextPrNumber(string $prDate): string
    {
        $prefix = 'PR-' . Carbon::parse($prDate)->format('Ym') . '-';
        $latest = PurchaseRequisition::query()
            ->where('pr_number', 'like', $prefix . '%')
            ->orderByDesc('pr_number')
            ->value('pr_number');

        $seq = 1;
        if ($latest && preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            if (! PurchaseRequisition::where('pr_number', $candidate)->exists()) {
                return $candidate;
            }
            $seq++;
        } while (true);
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
        return isset($user->id) && is_numeric($user->id) ? (int) $user->id : null;
    }

    private function nullableTrim(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $t = trim($val);
        return $t === '' ? null : $t;
    }
    private function resolveCurrentKaryawanId(): ?int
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

    private function resolveCurrentActorName(?int $actorId): string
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

        if ($actorId) {
            $nama = Karyawan::query()->where('id', $actorId)->value('nama');
            if ($nama) {
                return (string) $nama;
            }
        }

        return 'Pengaju PR';
    }

}