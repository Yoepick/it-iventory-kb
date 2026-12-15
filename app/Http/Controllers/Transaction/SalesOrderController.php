<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Concerns\GuardsReleasedWorkOrders;
use App\Http\Controllers\Controller;
use App\Models\ApprovalNotification;
use App\Models\BomHeader;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomsCode;
use App\Models\FinishedGood;
use App\Models\Karyawan;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Unit;
use App\Models\Warehouse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesOrderController extends Controller
{
    use GuardsReleasedWorkOrders;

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
            'customer_id' => trim((string) $request->input('customer_id', '')),
            'currency' => strtoupper(trim((string) $request->input('currency', ''))),
            'status' => trim((string) $request->input('status', '')),
            'bc_doc_code' => trim((string) $request->input('bc_doc_code', '')),
            'per_page' => $perPage,
        ];

        $salesOrders = SalesOrder::query()
            ->with([
                'customer',
                'currencyMaster',
                'items.finishedGood',
                'items.bomHeader',
                'warehouse',
                'customsCode',
                'submittedBy',
                'approvedL1By',
                'approvedL2By',
                'lockedBy',
            ])
            ->filter($filters)
            ->orderByDesc('so_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->map(function (Customer $c) {
                $type = strtolower((string) ($c->customer_type ?? ''));
                $suggestedBc = match ($type) {
                    'export', 'eksportir', 'luar_negeri', 'overseas' => 'BC 3.0',
                    'kb', 'kawasan_berikat', 'tpb' => 'BC 2.7',
                    'lokal', 'local', 'domestic' => 'BC 2.5',
                    default => 'BC 3.0',
                };

                return [
                    'id' => $c->id,
                    'code' => $c->code,
                    'name' => $c->name,
                    'customer_type' => $c->customer_type,
                    'currency_code' => strtoupper((string) ($c->currency_code ?: 'USD')),
                    'suggested_bc_doc_code' => $suggestedBc,
                ];
            })
            ->values();

        $currencies = Currency::query()
            ->where('is_active', true)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get();

        $finishedGoods = FinishedGood::query()
            ->where('is_active', true)
            ->orderBy('sku')
            ->get(['id', 'sku', 'name', 'unit', 'hs_code']);

        $activeBoms = BomHeader::query()
            ->with('items')
            ->where('parent_type', 'finished_good')
            ->where('is_active', true)
            ->orderBy('parent_sku')
            ->orderBy('bom_code')
            ->get()
            ->map(function (BomHeader $bom) {
                return [
                    'id' => $bom->id,
                    'bom_code' => $bom->bom_code,
                    'parent_sku' => $bom->parent_sku,
                    'version' => $bom->version ?? null,
                    'output_qty' => (float) ($bom->output_qty ?? 1),
                    'items' => $bom->items->map(function ($comp) {
                        return [
                            'component_sku' => $comp->component_sku,
                            'component_name' => $comp->component_name,
                            'unit' => $comp->unit,
                            'qty_per_unit' => (float) ($comp->qty_per_unit ?? 0),
                            'scrap_factor_pct' => (float) ($comp->scrap_factor_pct ?? 0),
                        ];
                    })->values(),
                ];
            })
            ->values();

        $bcDocs = CustomsCode::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $units = Unit::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $nextSoNumber = $this->generateNextSoNumber(now()->toDateString());
        $summary = $this->buildSummary();
        $permissions = $this->resolvePermissions();

        return view('transaksi.sales-orders.index', compact(
            'salesOrders',
            'customers',
            'currencies',
            'finishedGoods',
            'activeBoms',
            'bcDocs',
            'warehouses',
            'units',
            'filters',
            'summary',
            'allowedPerPage',
            'nextSoNumber',
            'permissions'
        ));
    }

    public function nextNumber(Request $request): JsonResponse
    {
        $this->authorizeMenuAction('view');

        $soDate = (string) $request->input('so_date', now()->toDateString());
        try {
            $parsedDate = Carbon::parse($soDate)->toDateString();
        } catch (\Throwable) {
            $parsedDate = now()->toDateString();
        }

        return response()->json([
            'so_number' => $this->generateNextSoNumber($parsedDate),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeMenuAction('create');

        $isAutoNumber = $request->boolean('auto_number', true);
        if ($isAutoNumber) {
            $soDateForNumber = (string) $request->input('so_date', now()->toDateString());
            try {
                $soDateForNumber = Carbon::parse($soDateForNumber)->toDateString();
            } catch (\Throwable) {
                $soDateForNumber = now()->toDateString();
            }

            $request->merge([
                'so_number' => $this->generateNextSoNumber($soDateForNumber),
            ]);
        } else {
            $request->merge([
                'so_number' => strtoupper(trim((string) $request->input('so_number', ''))),
            ]);
        }

        $validated = $this->validateSalesOrderRequest($request);
        $customer = Customer::findOrFail((int) $validated['customer_id']);
        $poFile = $this->resolvePoAttachmentData($request);

        $saveAction = (string) $request->input('save_action', 'draft');
        $submitImmediately = $saveAction === 'submit_approval';

        $salesOrder = DB::transaction(function () use ($validated, $customer, $poFile, $submitImmediately, $isAutoNumber) {
            $soNumber = strtoupper(trim((string) $validated['so_number']));
            if ($isAutoNumber) {
                $soNumber = $this->generateNextSoNumber((string) $validated['so_date']);
            }

            [$itemsPayload, $totalQty, $totalAmount] = $this->prepareItemsPayload($validated['items'], $validated['delivery_date'] ?? null);

            $actorId = $this->currentKaryawanId();

            $so = SalesOrder::create([
                'so_number' => $soNumber,
                'customer_po_number' => $this->nullableTrim($validated['customer_po_number'] ?? null),
                'po_attachment_path' => $poFile['path'],
                'po_attachment_name' => $poFile['name'],
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'so_date' => $validated['so_date'],
                'delivery_date' => $validated['delivery_date'] ?? null,
                'warehouse_id' => $validated['warehouse_id'] ?? null,
                'bc_doc_code' => $this->nullableTrim($validated['bc_doc_code'] ?? null),
                'currency' => strtoupper((string) $validated['currency']),
                'total_qty' => $totalQty,
                'total_amount' => $totalAmount,
                'status' => $submitImmediately ? 'pending_approval' : 'draft',
                'submitted_at' => $submitImmediately ? now() : null,
                'submitted_by_karyawan_id' => $submitImmediately ? $actorId : null,
                'approved_l1_at' => null,
                'approved_l1_by_karyawan_id' => null,
                'approved_l2_at' => null,
                'approved_l2_by_karyawan_id' => null,
                'locked_at' => null,
                'locked_by_karyawan_id' => null,
                'rejection_reason' => null,
                'notes' => $this->nullableTrim($validated['notes'] ?? null),
            ]);

            foreach ($itemsPayload as $row) {
                SalesOrderItem::create(array_merge($row, [
                    'sales_order_id' => $so->id,
                ]));
            }

            return $so;
        });

        if ($submitImmediately) {
            $this->recordApprovalNotification(
                $salesOrder,
                'submitted',
                'Pengajuan Approval SO',
                "SO {$salesOrder->so_number} diajukan untuk Approval Tahap 1 (Marketing).",
                'l1'
            );

            return redirect()
                ->route('transaksi.sales-orders.index')
                ->with('success', "Sales Order {$salesOrder->so_number} berhasil disimpan dan diajukan ke Approval Tahap 1 (Marketing).");
        }

        return redirect()
            ->route('transaksi.sales-orders.index')
            ->with('success', "Draft Sales Order {$salesOrder->so_number} berhasil disimpan.");
    }

    public function update(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorizeMenuAction('update');

        if ($salesOrder->status !== 'draft') {
            return back()->with('error', "Sales Order {$salesOrder->so_number} tidak dapat diubah karena statusnya {$salesOrder->status_label}.");
        }

        $request->merge([
            'so_number' => strtoupper(trim((string) $request->input('so_number', $salesOrder->so_number))),
        ]);

        $validated = $this->validateSalesOrderRequest($request, $salesOrder->id);
        $customer = Customer::findOrFail((int) $validated['customer_id']);
        $poFile = $this->resolvePoAttachmentData($request, $salesOrder);

        $saveAction = (string) $request->input('save_action', 'draft');
        $submitImmediately = $saveAction === 'submit_approval';

        DB::transaction(function () use ($salesOrder, $validated, $customer, $poFile, $submitImmediately) {
            [$itemsPayload, $totalQty, $totalAmount] = $this->prepareItemsPayload($validated['items'], $validated['delivery_date'] ?? null);

            $actorId = $this->currentKaryawanId();

            $salesOrder->update([
                'so_number' => strtoupper(trim((string) $validated['so_number'])),
                'customer_po_number' => $this->nullableTrim($validated['customer_po_number'] ?? null),
                'po_attachment_path' => $poFile['path'],
                'po_attachment_name' => $poFile['name'],
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'so_date' => $validated['so_date'],
                'delivery_date' => $validated['delivery_date'] ?? null,
                'warehouse_id' => $validated['warehouse_id'] ?? null,
                'bc_doc_code' => $this->nullableTrim($validated['bc_doc_code'] ?? null),
                'currency' => strtoupper((string) $validated['currency']),
                'total_qty' => $totalQty,
                'total_amount' => $totalAmount,
                'status' => $submitImmediately ? 'pending_approval' : 'draft',
                'submitted_at' => $submitImmediately ? now() : $salesOrder->submitted_at,
                'submitted_by_karyawan_id' => $submitImmediately ? $actorId : $salesOrder->submitted_by_karyawan_id,
                'rejection_reason' => $submitImmediately ? null : $salesOrder->rejection_reason,
                'notes' => $this->nullableTrim($validated['notes'] ?? null),
            ]);

            $salesOrder->items()->delete();
            foreach ($itemsPayload as $row) {
                SalesOrderItem::create(array_merge($row, [
                    'sales_order_id' => $salesOrder->id,
                ]));
            }
        });

        if ($submitImmediately) {
            $this->recordApprovalNotification(
                $salesOrder,
                'submitted',
                'Pengajuan Approval SO',
                "SO {$salesOrder->so_number} diajukan untuk Approval Tahap 1 (Marketing).",
                'l1'
            );

            return redirect()
                ->route('transaksi.sales-orders.index')
                ->with('success', "Sales Order {$salesOrder->so_number} diperbarui dan diajukan ke Approval Tahap 1 (Marketing).");
        }

        return redirect()
            ->route('transaksi.sales-orders.index')
            ->with('success', "Draft Sales Order {$salesOrder->so_number} berhasil diperbarui.");
    }

    public function destroy(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorizeMenuAction('delete');

        if ($salesOrder->status !== 'draft') {
            return back()->with('error', "Hanya Sales Order berstatus Draft yang dapat dihapus.");
        }

        $soNumber = $salesOrder->so_number;

        DB::transaction(function () use ($salesOrder) {
            if ($salesOrder->po_attachment_path && Storage::disk('local')->exists($salesOrder->po_attachment_path)) {
                Storage::disk('local')->delete($salesOrder->po_attachment_path);
            }
            $salesOrder->items()->delete();
            $salesOrder->delete();
        });

        return redirect()
            ->route('transaksi.sales-orders.index')
            ->with('success', "Draft Sales Order {$soNumber} berhasil dihapus.");
    }

    public function viewPoAttachment(SalesOrder $salesOrder): StreamedResponse
    {
        $this->authorizeMenuAction('view');

        if (! $salesOrder->po_attachment_path || ! Storage::disk('local')->exists($salesOrder->po_attachment_path)) {
            abort(404, 'File lampiran PO pelanggan tidak ditemukan.');
        }

        $downloadName = $salesOrder->po_attachment_name ?: basename($salesOrder->po_attachment_path);
        $mimeType = Storage::disk('local')->mimeType($salesOrder->po_attachment_path) ?: 'application/octet-stream';

        return Storage::disk('local')->response($salesOrder->po_attachment_path, $downloadName, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes($downloadName) . '"',
        ]);
    }

    public function submitApproval(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorizeMenuAction('create');

        if ($salesOrder->status !== 'draft') {
            return back()->with('error', "Sales Order {$salesOrder->so_number} tidak berstatus Draft.");
        }

        $salesOrder->load('items');
        if ($salesOrder->items->isEmpty()) {
            return back()->with('error', "Sales Order {$salesOrder->so_number} belum memiliki item barang jadi.");
        }

        $salesOrder->update([
            'status' => 'pending_approval',
            'submitted_at' => now(),
            'submitted_by_karyawan_id' => $this->currentKaryawanId(),
            'approved_l1_at' => null,
            'approved_l1_by_karyawan_id' => null,
            'approved_l2_at' => null,
            'approved_l2_by_karyawan_id' => null,
            'rejection_reason' => null,
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'submitted',
            'Pengajuan Approval SO',
            "SO {$salesOrder->so_number} diajukan untuk Approval Tahap 1 (Marketing).",
            'l1'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} diajukan untuk Approval Tahap 1 (Marketing).");
    }

    public function approveLevel1(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorizeMenuAction('approve_l1');

        if ($salesOrder->status !== 'pending_approval' || $salesOrder->approved_l1_at !== null) {
            return back()->with('error', "Sales Order {$salesOrder->so_number} tidak berada pada antrean Approval Tahap 1.");
        }

        $salesOrder->update([
            'approved_l1_at' => now(),
            'approved_l1_by_karyawan_id' => $this->currentKaryawanId(),
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'approved_l1',
            'Approval Tahap 1 Disetujui',
            "SO {$salesOrder->so_number} disetujui Marketing dan menunggu Approval Tahap 2 (PPIC/Exim).",
            'l2'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} disetujui pada Approval Tahap 1 (Marketing).");
    }

    public function approveLevel2(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorizeMenuAction('approve_l2');

        if ($salesOrder->status !== 'pending_approval' || $salesOrder->approved_l1_at === null || $salesOrder->approved_l2_at !== null) {
            return back()->with('error', "Sales Order {$salesOrder->so_number} belum melalui Tahap 1 atau sudah diproses.");
        }

        $salesOrder->load('items');
        $this->assertItemsHaveActiveBom($salesOrder);

        $salesOrder->update([
            'status' => 'approved',
            'approved_l2_at' => now(),
            'approved_l2_by_karyawan_id' => $this->currentKaryawanId(),
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'approved_l2',
            'Approval Tahap 2 Disetujui',
            "SO {$salesOrder->so_number} disetujui PPIC/Exim dan siap dikunci (Lock).",
            'lock'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} disetujui pada Approval Tahap 2 (PPIC/Exim) dan siap dikunci.");
    }

    public function rejectToDraft(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $perms = $this->resolvePermissions();
        if (! $perms['approve_l1'] && ! $perms['approve_l2']) {
            abort(403, 'Anda tidak memiliki hak untuk mengembalikan Sales Order ke Draft.');
        }

        if (! in_array($salesOrder->status, ['pending_approval', 'approved'], true)) {
            return back()->with('error', "Sales Order {$salesOrder->so_number} tidak dapat dikembalikan ke Draft pada status {$salesOrder->status_label}.");
        }

        if ($this->hasReleasedWorkOrderForSalesOrder((int) $salesOrder->id)) {
            $woList = implode(', ', $this->getReleasedWoNumbers((int) $salesOrder->id));

            return back()->with(
                'error',
                "Sales Order {$salesOrder->so_number} tidak dapat dikembalikan ke Draft karena SPK sudah di-release ({$woList})."
            );
        }

        $reason = trim((string) $request->input('rejection_reason', 'Dikembalikan ke Draft untuk revisi'));
        $actorName = $this->currentActorName();
        $formattedReason = '[' . now()->format('d/m/Y H:i') . " - {$actorName}] {$reason}";

        $salesOrder->update([
            'status' => 'draft',
            'approved_l1_at' => null,
            'approved_l1_by_karyawan_id' => null,
            'approved_l2_at' => null,
            'approved_l2_by_karyawan_id' => null,
            'rejection_reason' => mb_substr($formattedReason, 0, 255),
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'rejected',
            'SO Dikembalikan ke Draft',
            "SO {$salesOrder->so_number} dikembalikan ke Draft: {$reason}",
            'draft'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} dikembalikan ke status Draft.");
    }

    public function lock(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorizeMenuAction('lock');

        if ($salesOrder->status !== 'approved') {
            return back()->with('error', "Hanya Sales Order berstatus Disetujui (Approved) yang dapat dikunci.");
        }

        $salesOrder->load('items');
        $this->assertItemsHaveActiveBom($salesOrder);

        $salesOrder->update([
            'status' => 'locked',
            'locked_at' => now(),
            'locked_by_karyawan_id' => $this->currentKaryawanId(),
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'locked',
            'Sales Order Dikunci (Locked)',
            "SO {$salesOrder->so_number} dikunci sebagai acuan perencanaan bahan baku & dokumen BC.",
            'locked'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} berhasil dikunci (Locked).");
    }

    public function unlock(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorizeMenuAction('lock');

        if ($salesOrder->status !== 'locked') {
            return back()->with('error', "Sales Order {$salesOrder->so_number} tidak sedang terkunci.");
        }

        if ($this->hasReleasedWorkOrderForSalesOrder((int) $salesOrder->id)) {
            $woList = implode(', ', $this->getReleasedWoNumbers((int) $salesOrder->id));

            return back()->with(
                'error',
                "Sales Order {$salesOrder->so_number} tidak dapat dibuka kuncinya (Unlock) karena SPK sudah di-release ({$woList})."
            );
        }

        $salesOrder->update([
            'status' => 'draft',
            'approved_l1_at' => null,
            'approved_l1_by_karyawan_id' => null,
            'approved_l2_at' => null,
            'approved_l2_by_karyawan_id' => null,
            'locked_at' => null,
            'locked_by_karyawan_id' => null,
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'unlocked',
            'Kunci SO Dibuka',
            "Kunci SO {$salesOrder->so_number} dibuka kembali menjadi Draft.",
            'draft'
        );

        return back()->with('success', "Kunci Sales Order {$salesOrder->so_number} dibuka kembali menjadi Draft.");
    }

    public function cetakPdf(SalesOrder $salesOrder): Response
    {
        $this->authorizeMenuAction('view');

        $salesOrder->load([
            'customer',
            'currencyMaster',
            'items.finishedGood',
            'items.bomHeader',
            'warehouse',
            'customsCode',
            'submittedBy',
            'approvedL1By',
            'approvedL2By',
            'lockedBy',
        ]);

        $filename = 'sales-order-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $salesOrder->so_number) . '.pdf';

        $pdf = Pdf::loadView('transaksi.sales-orders.cetak-pdf', [
            'salesOrder' => $salesOrder,
            'printedAt' => now()->format('d/m/Y H:i'),
            'printedBy' => $this->currentActorName(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }

    private function validateSalesOrderRequest(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = Rule::unique('sales_orders', 'so_number');
        if ($ignoreId) {
            $uniqueRule = $uniqueRule->ignore($ignoreId);
        }

        return $request->validate([
            'so_number' => ['required', 'string', 'max:40', $uniqueRule],
            'customer_po_number' => ['nullable', 'string', 'max:60'],
            'po_attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'remove_po_attachment' => ['nullable', 'boolean'],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'so_date' => ['required', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'id')],
            'bc_doc_code' => ['nullable', 'string', 'max:30', Rule::exists('customs_codes', 'code')],
            'currency' => ['required', 'string', 'max:10', Rule::exists('currencies', 'code')],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.finished_good_sku' => ['required', 'string', 'max:40', Rule::exists('finished_goods', 'sku')],
            'items.*.bom_code' => ['nullable', 'string', 'max:40'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit' => ['required', 'string', 'max:20', Rule::exists('units', 'code')],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.delivery_date' => ['nullable', 'date'],
            'items.*.remarks' => ['nullable', 'string', 'max:180'],
        ], [
            'po_attachment.mimes' => 'File PO pelanggan harus berformat PDF, JPG, JPEG, PNG, atau WEBP.',
            'po_attachment.max' => 'Ukuran file PO pelanggan maksimal 5 MB.',
        ]);
    }

    /** @return array{path: ?string, name: ?string} */
    private function resolvePoAttachmentData(Request $request, ?SalesOrder $existingOrder = null): array
    {
        $currentPath = $existingOrder?->po_attachment_path;
        $currentName = $existingOrder?->po_attachment_name;

        if ($request->boolean('remove_po_attachment')) {
            if ($currentPath && Storage::disk('local')->exists($currentPath)) {
                Storage::disk('local')->delete($currentPath);
            }
            $currentPath = null;
            $currentName = null;
        }

        if ($request->hasFile('po_attachment')) {
            $file = $request->file('po_attachment');
            if ($file && $file->isValid()) {
                if ($currentPath && Storage::disk('local')->exists($currentPath)) {
                    Storage::disk('local')->delete($currentPath);
                }

                $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                $storedName = 'po-' . now()->format('YmdHis') . '-' . Str::uuid() . '.' . $ext;
                $storedPath = $file->storeAs('po-attachments', $storedName, 'local');

                return [
                    'path' => $storedPath,
                    'name' => $file->getClientOriginalName(),
                ];
            }
        }

        return [
            'path' => $currentPath,
            'name' => $currentName,
        ];
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: float, 2: float} */
    private function prepareItemsPayload(array $items, ?string $defaultDeliveryDate): array
    {
        $fgMap = FinishedGood::query()
            ->whereIn('sku', collect($items)->pluck('finished_good_sku')->filter()->unique()->values())
            ->get()
            ->keyBy('sku');

        $bomMap = BomHeader::query()
            ->where('parent_type', 'finished_good')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get()
            ->groupBy('parent_sku');

        $payload = [];
        $totalQty = 0.0;
        $totalAmount = 0.0;

        foreach ($items as $row) {
            $sku = strtoupper(trim((string) $row['finished_good_sku']));
            $fg = $fgMap->get($sku);
            $qty = (float) $row['qty'];
            $unitPrice = (float) ($row['unit_price'] ?? 0);
            $lineTotal = round($qty * $unitPrice, 2);

            $requestedBom = $this->nullableTrim($row['bom_code'] ?? null);
            $resolvedBomCode = $requestedBom;
            if (! $resolvedBomCode && $bomMap->has($sku)) {
                $resolvedBomCode = $bomMap->get($sku)->first()?->bom_code;
            }

            $bomHeaderId = null;
            if ($resolvedBomCode) {
                $bomHeaderId = BomHeader::query()
                    ->where('bom_code', $resolvedBomCode)
                    ->value('id');
            }

            $payload[] = [
                'finished_good_id' => $fg?->id,
                'finished_good_sku' => $sku,
                'item_name' => $fg?->name ?? $sku,
                'bom_header_id' => $bomHeaderId,
                'bom_code' => $resolvedBomCode,
                'qty' => $qty,
                'unit' => strtoupper(trim((string) $row['unit'])),
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'delivery_date' => $row['delivery_date'] ?? $defaultDeliveryDate,
                'remarks' => $this->nullableTrim($row['remarks'] ?? null),
            ];

            $totalQty += $qty;
            $totalAmount += $lineTotal;
        }

        return [$payload, round($totalQty, 4), round($totalAmount, 2)];
    }

    private function generateNextSoNumber(string $soDate): string
    {
        $prefix = 'SO-' . Carbon::parse($soDate)->format('Ym') . '-';

        $latestNumber = SalesOrder::query()
            ->where('so_number', 'like', $prefix . '%')
            ->orderByDesc('so_number')
            ->value('so_number');

        $nextSeq = 1;
        if ($latestNumber && preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $latestNumber, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = SalesOrder::query()->where('so_number', $candidate)->exists();
            if (! $exists) {
                return $candidate;
            }
            $nextSeq++;
        } while (true);
    }

    /** @return array<string, int> */
    private function buildSummary(): array
    {
        return [
            'total_so' => SalesOrder::count(),
            'pending_so' => SalesOrder::where('status', 'pending_approval')->count(),
            'approved_so' => SalesOrder::where('status', 'approved')->count(),
            'locked_so' => SalesOrder::where('status', 'locked')->count(),
        ];
    }

    private function recordApprovalNotification(
        SalesOrder $salesOrder,
        string $eventType,
        string $title,
        string $message,
        ?string $targetStage = null
    ): void {
        if (! Schema::hasTable('approval_notifications')) {
            return;
        }

        $actorId = $this->currentKaryawanId();
        $requesterId = $salesOrder->submitted_by_karyawan_id
            ? (int) $salesOrder->submitted_by_karyawan_id
            : ApprovalNotification::query()
                ->where('module_key', 'sales_orders')
                ->where('reference_id', $salesOrder->id)
                ->where('event_type', 'submitted')
                ->orderByDesc('id')
                ->value('requester_id');

        $requesterId = $requesterId ? (int) $requesterId : $actorId;

        $payload = [
            'module_key' => 'sales_orders',
            'reference_type' => SalesOrder::class,
            'reference_id' => $salesOrder->id,
            'reference_code' => $salesOrder->so_number,
            'event_type' => $eventType,
            'title' => $title,
            'message' => mb_substr($message, 0, 255),
            'target_stage' => $targetStage,
            'actor_name' => $this->currentActorName(),
            'actor_karyawan_id' => $actorId,
            'is_read' => false,
        ];

        if (Schema::hasColumn('approval_notifications', 'requester_id')) {
            $payload['requester_id'] = $requesterId;
        }

        ApprovalNotification::create($payload);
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

    /** @return array{view: bool, create: bool, update: bool, delete: bool, approve_l1: bool, approve_l2: bool, lock: bool} */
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
                'approve_l2' => true,
                'lock' => true,
            ];
        }

        return [
            'view' => $user->hasMenuAccess('sales_orders', 'view'),
            'create' => $user->hasMenuAccess('sales_orders', 'create'),
            'update' => $user->hasMenuAccess('sales_orders', 'update'),
            'delete' => $user->hasMenuAccess('sales_orders', 'delete'),
            'approve_l1' => $user->hasMenuAccess('sales_orders', 'approve_l1'),
            'approve_l2' => $user->hasMenuAccess('sales_orders', 'approve_l2'),
            'lock' => $user->hasMenuAccess('sales_orders', 'lock'),
        ];
    }

    private function authorizeMenuAction(string $action): void
    {
        $perms = $this->resolvePermissions();
        if (empty($perms[$action])) {
            abort(403, 'Anda tidak memiliki hak akses untuk tindakan ini.');
        }
    }

    private function assertItemsHaveActiveBom(SalesOrder $salesOrder): void
    {
        foreach ($salesOrder->items as $item) {
            $sku = strtoupper(trim((string) $item->finished_good_sku));
            $hasBom = BomHeader::query()
                ->where('parent_type', 'finished_good')
                ->where('parent_sku', $sku)
                ->where('is_active', true)
                ->exists();

            if (! $hasBom) {
                throw ValidationException::withMessages([
                    'items' => "SKU Barang Jadi {$sku} pada {$salesOrder->so_number} belum memiliki Master BOM aktif.",
                ]);
            }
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