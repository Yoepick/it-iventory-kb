<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\ApprovalNotification;
use App\Models\BomHeader;
use App\Models\Customer;
use App\Models\Karyawan;
use App\Models\SalesOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApprovalCenterController extends Controller
{
    public function index(Request $request): View
    {
        $perms = $this->resolvePermissions();
        if (! $perms['view']) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman Approval.');
        }

        $allowedTabs = ['all_pending', 'stage_1', 'stage_2', 'ready_lock', 'locked', 'history'];
        $tab = (string) $request->input('tab', 'all_pending');
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'all_pending';
        }

        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 15;
        }

        $filters = [
            'tab' => $tab,
            'search' => trim((string) $request->input('search', '')),
            'customer_id' => trim((string) $request->input('customer_id', '')),
            'per_page' => $perPage,
        ];

        $query = SalesOrder::query()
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
            ]);

        match ($tab) {
            'stage_1' => $query->where('status', 'pending_approval')->whereNull('approved_l1_at'),
            'stage_2' => $query->where('status', 'pending_approval')->whereNotNull('approved_l1_at')->whereNull('approved_l2_at'),
            'ready_lock' => $query->where('status', 'approved'),
            'locked' => $query->where('status', 'locked'),
            'history' => $query->where(function ($q) {
                $q->whereIn('status', ['locked', 'in_progress', 'completed', 'cancelled'])
                    ->orWhere(function ($sub) {
                        $sub->where('status', 'draft')->whereNotNull('rejection_reason');
                    });
            }),
            default => $query->whereIn('status', ['pending_approval', 'approved', 'locked']),
        };

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('so_number', 'like', "%{$search}%")
                    ->orWhere('customer_po_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('bc_doc_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items', function ($iq) use ($search) {
                        $iq->where('finished_good_sku', 'like', "%{$search}%")
                            ->orWhere('item_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($filters['customer_id'] !== '' && ctype_digit($filters['customer_id'])) {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        $orders = $query
            ->orderByRaw("CASE
                WHEN status = 'pending_approval' AND approved_l1_at IS NULL THEN 1
                WHEN status = 'pending_approval' AND approved_l1_at IS NOT NULL THEN 2
                WHEN status = 'approved' THEN 3
                WHEN status = 'locked' THEN 4
                ELSE 5
            END")
            ->orderByDesc('locked_at')
            ->orderByDesc('submitted_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $activeBomSkus = BomHeader::query()
            ->where('parent_type', 'finished_good')
            ->where('is_active', true)
            ->pluck('bom_code', 'parent_sku')
            ->all();

        $counts = [
            'all_pending' => SalesOrder::whereIn('status', ['pending_approval', 'approved', 'locked'])->count(),
            'stage_1' => SalesOrder::where('status', 'pending_approval')->whereNull('approved_l1_at')->count(),
            'stage_2' => SalesOrder::where('status', 'pending_approval')->whereNotNull('approved_l1_at')->whereNull('approved_l2_at')->count(),
            'ready_lock' => SalesOrder::where('status', 'approved')->count(),
            'locked' => SalesOrder::where('status', 'locked')->count(),
            'history' => SalesOrder::where(function ($q) {
                $q->whereIn('status', ['locked', 'in_progress', 'completed', 'cancelled'])
                    ->orWhere(function ($sub) {
                        $sub->where('status', 'draft')->whereNotNull('rejection_reason');
                    });
            })->count(),
        ];

        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return view('transaksi.approval.index', compact(
            'orders',
            'counts',
            'customers',
            'filters',
            'allowedPerPage',
            'perms',
            'activeBomSkus'
        ));
    }

    public function approveLevel1(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $perms = $this->resolvePermissions();
        if (! $perms['approve_l1']) {
            abort(403, 'Anda tidak memiliki hak Approval Tahap 1 (Marketing).');
        }

        if ($salesOrder->status !== 'pending_approval' || $salesOrder->approved_l1_at !== null) {
            return back()->with('error', "Sales Order {$salesOrder->so_number} tidak sedang menunggu Approval Tahap 1.");
        }

        $note = trim((string) $request->input('approval_note', ''));
        $updatedNotes = $this->appendAuditNote($salesOrder->notes, 'Appr. Tahap 1 (Marketing)', $note);

        $salesOrder->update([
            'approved_l1_at' => now(),
            'approved_l1_by_karyawan_id' => $this->currentKaryawanId(),
            'notes' => $updatedNotes,
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'approved_l1',
            'Approval Tahap 1 Disetujui',
            "SO {$salesOrder->so_number} disetujui Marketing dan menunggu Approval Tahap 2 (PPIC/Exim).",
            'l2'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} lulus Approval Tahap 1 (Marketing) dan masuk ke antrean Approval Tahap 2 (PPIC/Exim).");
    }

    public function approveLevel2(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $perms = $this->resolvePermissions();
        if (! $perms['approve_l2']) {
            abort(403, 'Anda tidak memiliki hak Approval Tahap 2 (PPIC/Exim).');
        }

        if ($salesOrder->status !== 'pending_approval' || $salesOrder->approved_l1_at === null || $salesOrder->approved_l2_at !== null) {
            return back()->with('error', "Sales Order {$salesOrder->so_number} belum lulus Tahap 1 atau sudah diproses.");
        }

        $salesOrder->load('items');
        $this->assertItemsHaveActiveBom($salesOrder);

        $note = trim((string) $request->input('approval_note', ''));
        $updatedNotes = $this->appendAuditNote($salesOrder->notes, 'Appr. Tahap 2 (PPIC/Exim)', $note);

        $salesOrder->update([
            'status' => 'approved',
            'approved_l2_at' => now(),
            'approved_l2_by_karyawan_id' => $this->currentKaryawanId(),
            'notes' => $updatedNotes,
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'approved_l2',
            'Approval Tahap 2 Disetujui',
            "SO {$salesOrder->so_number} disetujui PPIC/Exim dan siap dikunci (Lock).",
            'lock'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} lulus Approval Tahap 2 (PPIC/Exim) dan siap dikunci (Lock).");
    }

    public function reject(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $perms = $this->resolvePermissions();
        if (! $perms['approve_l1'] && ! $perms['approve_l2']) {
            abort(403, 'Anda tidak memiliki hak untuk menolak atau mengembalikan Sales Order.');
        }

        if (! in_array($salesOrder->status, ['pending_approval', 'approved'], true)) {
            return back()->with('error', "Sales Order {$salesOrder->so_number} tidak dapat dikembalikan ke draft pada status {$salesOrder->status_label}.");
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'rejection_reason.required' => 'Alasan pengembalian / revisi wajib diisi.',
        ]);

        $actorName = $this->currentActorName();
        $cleanReason = trim($validated['rejection_reason']);
        $reasonText = '[' . now()->format('d/m/Y H:i') . " - {$actorName}] {$cleanReason}";

        $salesOrder->update([
            'status' => 'draft',
            'approved_l1_at' => null,
            'approved_l1_by_karyawan_id' => null,
            'approved_l2_at' => null,
            'approved_l2_by_karyawan_id' => null,
            'rejection_reason' => mb_substr($reasonText, 0, 255),
        ]);

        $this->recordApprovalNotification(
            $salesOrder,
            'rejected',
            'SO Dikembalikan ke Draft',
            "SO {$salesOrder->so_number} dikembalikan ke Draft: {$cleanReason}",
            'draft'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} dikembalikan ke status Draft dengan catatan revisi.");
    }

    public function lock(SalesOrder $salesOrder): RedirectResponse
    {
        $perms = $this->resolvePermissions();
        if (! $perms['lock']) {
            abort(403, 'Anda tidak memiliki hak untuk mengunci (Lock) Sales Order.');
        }

        if ($salesOrder->status !== 'approved') {
            return back()->with('error', 'Hanya Sales Order yang telah disetujui (Tahap 1 & Tahap 2) yang dapat dikunci.');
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
            "SO {$salesOrder->so_number} dikunci sebagai baseline kebutuhan material & kepabeanan (tersimpan di history).",
            'locked'
        );

        return back()->with('success', "Sales Order {$salesOrder->so_number} berhasil dikunci (Locked) dan tetap tersimpan sebagai history.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action_type' => ['required', 'string', Rule::in(['approve_l1', 'approve_l2', 'lock'])],
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:sales_orders,id'],
        ]);

        $perms = $this->resolvePermissions();
        $action = $validated['action_type'];

        if (empty($perms[$action])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melakukan aksi massal ini.');
        }

        $orders = SalesOrder::with('items')
            ->whereIn('id', $validated['order_ids'])
            ->get();

        $processed = 0;
        $skipped = [];
        $actorId = $this->currentKaryawanId();

        DB::transaction(function () use ($orders, $action, &$processed, &$skipped, $actorId) {
            foreach ($orders as $so) {
                if ($action === 'approve_l1') {
                    if ($so->status === 'pending_approval' && $so->approved_l1_at === null) {
                        $so->update([
                            'approved_l1_at' => now(),
                            'approved_l1_by_karyawan_id' => $actorId,
                        ]);
                        $this->recordApprovalNotification(
                            $so,
                            'approved_l1',
                            'Approval Tahap 1 Disetujui',
                            "SO {$so->so_number} disetujui Marketing (massal) dan menunggu Approval Tahap 2 (PPIC/Exim).",
                            'l2'
                        );
                        $processed++;
                    } else {
                        $skipped[] = $so->so_number;
                    }
                } elseif ($action === 'approve_l2') {
                    if ($so->status === 'pending_approval' && $so->approved_l1_at !== null && $so->approved_l2_at === null) {
                        $hasMissingBom = false;
                        foreach ($so->items as $item) {
                            $exists = BomHeader::where('parent_type', 'finished_good')
                                ->where('parent_sku', $item->finished_good_sku)
                                ->where('is_active', true)
                                ->exists();
                            if (! $exists) {
                                $hasMissingBom = true;
                                break;
                            }
                        }

                        if ($hasMissingBom) {
                            $skipped[] = "{$so->so_number} (BOM belum aktif)";
                            continue;
                        }

                        $so->update([
                            'status' => 'approved',
                            'approved_l2_at' => now(),
                            'approved_l2_by_karyawan_id' => $actorId,
                        ]);
                        $this->recordApprovalNotification(
                            $so,
                            'approved_l2',
                            'Approval Tahap 2 Disetujui',
                            "SO {$so->so_number} disetujui PPIC/Exim (massal) dan siap dikunci (Lock).",
                            'lock'
                        );
                        $processed++;
                    } else {
                        $skipped[] = $so->so_number;
                    }
                } elseif ($action === 'lock') {
                    if ($so->status === 'approved') {
                        $so->update([
                            'status' => 'locked',
                            'locked_at' => now(),
                            'locked_by_karyawan_id' => $actorId,
                        ]);
                        $this->recordApprovalNotification(
                            $so,
                            'locked',
                            'Sales Order Dikunci (Locked)',
                            "SO {$so->so_number} dikunci (massal) sebagai baseline kebutuhan material & kepabeanan (tersimpan di history).",
                            'locked'
                        );
                        $processed++;
                    } else {
                        $skipped[] = $so->so_number;
                    }
                }
            }
        });

        $message = "{$processed} Sales Order berhasil diproses.";
        if (! empty($skipped)) {
            $message .= ' Dilewati: ' . implode(', ', $skipped) . '.';
        }

        return back()->with('success', $message);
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
        $lastSubmitted = ApprovalNotification::query()
            ->where('module_key', 'sales_orders')
            ->where('reference_id', $salesOrder->id)
            ->where('event_type', 'submitted')
            ->orderByDesc('id')
            ->first(['requester_id', 'actor_karyawan_id']);

        $requesterId = $salesOrder->submitted_by_karyawan_id
            ? (int) $salesOrder->submitted_by_karyawan_id
            : (int) ($lastSubmitted?->requester_id ?: ($lastSubmitted?->actor_karyawan_id ?: $actorId));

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

        return 'Approver';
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

        $authId = Auth::id();
        if (is_int($authId) || (is_string($authId) && ctype_digit($authId))) {
            return (int) $authId;
        }

        if (is_string($authId) && $authId !== '') {
            $foundId = Karyawan::query()
                ->where('username', $authId)
                ->value('id');

            return $foundId ? (int) $foundId : null;
        }

        return null;
    }

    /** @return array{view: bool, approve_l1: bool, approve_l2: bool, lock: bool} */
    private function resolvePermissions(): array
    {
        $user = Auth::user();
        if (! $user || ! method_exists($user, 'hasMenuAccess')) {
            return [
                'view' => true,
                'approve_l1' => true,
                'approve_l2' => true,
                'lock' => true,
            ];
        }

        return [
            'view' => $user->hasMenuAccess('approval_center', 'view') || $user->hasMenuAccess('sales_orders', 'view'),
            'approve_l1' => $user->hasMenuAccess('approval_center', 'approve_l1') || $user->hasMenuAccess('sales_orders', 'approve_l1'),
            'approve_l2' => $user->hasMenuAccess('approval_center', 'approve_l2') || $user->hasMenuAccess('sales_orders', 'approve_l2'),
            'lock' => $user->hasMenuAccess('approval_center', 'lock') || $user->hasMenuAccess('sales_orders', 'lock'),
        ];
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

    private function appendAuditNote(?string $existingNotes, string $stageLabel, string $newNote): ?string
    {
        if ($newNote === '') {
            return $existingNotes;
        }

        $actor = $this->currentActorName();
        $entry = "[{$stageLabel} - {$actor} " . now()->format('d/m H:i') . "]: {$newNote}";

        return $existingNotes ? ($existingNotes . ' | ' . $entry) : $entry;
    }
}