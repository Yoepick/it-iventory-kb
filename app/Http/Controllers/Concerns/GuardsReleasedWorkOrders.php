<?php

namespace App\Http\Controllers\Concerns;

use App\Models\SalesOrder;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Schema;

trait GuardsReleasedWorkOrders
{
    /**
     * Cek apakah Sales Order memiliki SPK/WO yang sudah di-release (atau sudah berjalan/selesai).
     */
    protected function hasReleasedWorkOrderForSalesOrder(int $salesOrderId): bool
    {
        if (! Schema::hasTable('work_orders')) {
            return false;
        }

        return WorkOrder::query()
            ->where('sales_order_id', $salesOrderId)
            ->whereIn('status', ['released', 'in_progress', 'completed'])
            ->exists();
    }

    /**
     * Ambil daftar nomor WO yang sudah release/berjalan/selesai pada SO tersebut.
     *
     * @return array<int, string>
     */
    protected function getReleasedWoNumbers(int $salesOrderId): array
    {
        if (! Schema::hasTable('work_orders')) {
            return [];
        }

        return WorkOrder::query()
            ->where('sales_order_id', $salesOrderId)
            ->whereIn('status', ['released', 'in_progress', 'completed'])
            ->orderBy('wo_number')
            ->pluck('wo_number')
            ->all();
    }

    /**
     * Cari ID Sales Order dari record Approval (mendukung berbagai nama kolom referensi).
     */
    protected function findLockedSalesOrderIdFromApproval(object $approval): ?int
    {
        if (! Schema::hasTable('sales_orders')) {
            return null;
        }

        foreach (['sales_order_id', 'reference_id', 'document_id', 'target_id'] as $col) {
            if (isset($approval->{$col}) && is_numeric($approval->{$col}) && (int) $approval->{$col} > 0) {
                $candidateId = (int) $approval->{$col};
                if (SalesOrder::query()->where('id', $candidateId)->exists()) {
                    return $candidateId;
                }
            }
        }

        foreach (['so_number', 'reference_number', 'document_number', 'code'] as $numCol) {
            if (! empty($approval->{$numCol})) {
                $soId = SalesOrder::query()
                    ->where('so_number', trim((string) $approval->{$numCol}))
                    ->value('id');
                if ($soId) {
                    return (int) $soId;
                }
            }
        }

        return null;
    }
}