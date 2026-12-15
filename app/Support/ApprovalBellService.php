<?php

namespace App\Support;

use App\Models\ApprovalNotification;
use App\Models\Karyawan;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApprovalBellService
{
    public static function getSummary(): array
    {
        $pendingSoCount = Schema::hasTable('sales_orders')
            ? SalesOrder::where('status', 'pending_approval')->count()
            : 0;

        $pendingPrCount = Schema::hasTable('purchase_requisitions')
            ? PurchaseRequisition::where('status', 'pending_approval')->count()
            : 0;

        $totalPendingApproval = $pendingSoCount + $pendingPrCount;

        $items = collect();
        $unreadCount = 0;

        if (Schema::hasTable('approval_notifications')) {
            $baseQuery = ApprovalNotification::query();
            $unreadCount = (clone $baseQuery)->where('is_read', false)->count();

            $rows = (clone $baseQuery)
                ->orderBy('is_read')
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            foreach ($rows as $row) {
                $moduleKey = (string) ($row->module_key ?? 'sales_orders');
                $defaultUrl = $moduleKey === 'purchase_requisitions'
                    ? route('transaksi.approval.index', ['doc' => 'pr'])
                    : route('transaksi.approval.index', ['doc' => 'so']);

                $items->push((object) [
                    'id' => (int) $row->id,
                    'source' => 'approval_notifications',
                    'module_key' => $moduleKey,
                    'reference_code' => (string) ($row->reference_code ?? ''),
                    'event_type' => (string) ($row->event_type ?? 'info'),
                    'title' => (string) ($row->title ?? 'Notifikasi Approval'),
                    'message' => (string) ($row->message ?? ''),
                    'actor_name' => (string) ($row->actor_name ?? 'Sistem'),
                    'is_read' => (bool) $row->is_read,
                    'url' => $defaultUrl,
                    'created_at' => $row->created_at ? Carbon::parse($row->created_at) : null,
                ]);
            }
        }

        if ($items->isEmpty() && Schema::hasTable('purchase_requisition_notifications')) {
            $prUnread = DB::table('purchase_requisition_notifications')->where('is_read', 0)->count();
            $unreadCount += $prUnread;

            $prRows = DB::table('purchase_requisition_notifications')
                ->orderBy('is_read')
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            foreach ($prRows as $row) {
                $items->push((object) [
                    'id' => (int) $row->id,
                    'source' => 'purchase_requisition_notifications',
                    'module_key' => 'purchase_requisitions',
                    'reference_code' => (string) ($row->pr_number ?? ''),
                    'event_type' => (string) ($row->event_type ?? 'info'),
                    'title' => (string) ($row->title ?? 'Notifikasi PR'),
                    'message' => (string) ($row->message ?? ''),
                    'actor_name' => (string) ($row->actor_name ?? 'Sistem'),
                    'is_read' => (bool) $row->is_read,
                    'url' => (string) ($row->route_url ?: route('transaksi.approval.index', ['doc' => 'pr'])),
                    'created_at' => $row->created_at ? Carbon::parse($row->created_at) : null,
                ]);
            }
        }

        return [
            'unread_count' => $unreadCount,
            'items' => $items->take(10)->values(),
            'pending_so_count' => $pendingSoCount,
            'pending_pr_count' => $pendingPrCount,
            'total_pending_approval' => $totalPendingApproval,
        ];
    }

    public static function markAsRead(int $id, string $source = 'approval_notifications'): void
    {
        if ($source === 'purchase_requisition_notifications' && Schema::hasTable('purchase_requisition_notifications')) {
            DB::table('purchase_requisition_notifications')
                ->where('id', $id)
                ->update([
                    'is_read' => 1,
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);
            return;
        }

        if (Schema::hasTable('approval_notifications')) {
            $update = ['is_read' => true];
            if (Schema::hasColumn('approval_notifications', 'read_at')) {
                $update['read_at'] = now();
            }
            ApprovalNotification::where('id', $id)->update($update);
        }
    }

    public static function markAllAsRead(): void
    {
        if (Schema::hasTable('approval_notifications')) {
            $update = ['is_read' => true];
            if (Schema::hasColumn('approval_notifications', 'read_at')) {
                $update['read_at'] = now();
            }
            ApprovalNotification::where('is_read', false)->update($update);
        }

        if (Schema::hasTable('purchase_requisition_notifications')) {
            DB::table('purchase_requisition_notifications')
                ->where('is_read', 0)
                ->update([
                    'is_read' => 1,
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);
        }
    }

    public static function currentActorName(): string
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

        return 'Sistem';
    }

    public static function currentKaryawanId(): ?int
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
        if (is_string($authId) && $authId !== '') {
            $found = Karyawan::where('username', $authId)->value('id');
            return $found ? (int) $found : null;
        }

        return null;
    }
}