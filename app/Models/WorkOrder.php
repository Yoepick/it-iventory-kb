<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    protected $fillable = [
        'wo_number',
        'batch_code',
        'sales_order_id',
        'sales_order_item_id',
        'finished_good_id',
        'finished_good_sku',
        'item_name',
        'bom_header_id',
        'bom_code',
        'production_line_id',
        'production_line',
        'warehouse_id',
        'wo_date',
        'planned_start_date',
        'target_date',
        'target_qty',
        'completed_qty',
        'scrap_qty',
        'unit',
        'priority',
        'status',
        'notes',
        'created_by_karyawan_id',
        'released_at',
        'released_by_karyawan_id',
        'completed_at',
        'completed_by_karyawan_id',
    ];

    protected $casts = [
        'wo_date' => 'date',
        'planned_start_date' => 'date',
        'target_date' => 'date',
        'target_qty' => 'decimal:4',
        'completed_qty' => 'decimal:4',
        'scrap_qty' => 'decimal:4',
        'released_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function finishedGood(): BelongsTo
    {
        return $this->belongsTo(FinishedGood::class);
    }

    public function bomHeader(): BelongsTo
    {
        return $this->belongsTo(BomHeader::class);
    }

    public function productionLineMaster(): BelongsTo
    {
        return $this->belongsTo(ProductionLine::class, 'production_line_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(WorkOrderMaterial::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'created_by_karyawan_id');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'released_by_karyawan_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'completed_by_karyawan_id');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(! empty($filters['search']), function (Builder $q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('wo_number', 'like', $term)
                        ->orWhere('batch_code', 'like', $term)
                        ->orWhere('finished_good_sku', 'like', $term)
                        ->orWhere('item_name', 'like', $term)
                        ->orWhere('production_line', 'like', $term)
                        ->orWhereHas('productionLineMaster', function (Builder $pl) use ($term) {
                            $pl->where('code', 'like', $term)
                                ->orWhere('name', 'like', $term)
                                ->orWhere('process_type', 'like', $term);
                        })
                        ->orWhereHas('salesOrder', function (Builder $so) use ($term) {
                            $so->where('so_number', 'like', $term)
                                ->orWhere('customer_name', 'like', $term)
                                ->orWhere('customer_po_number', 'like', $term);
                        });
                });
            })
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['production_line']), function (Builder $q) use ($filters) {
                $lineVal = $filters['production_line'];
                $q->where(function (Builder $sub) use ($lineVal) {
                    $sub->where('production_line', $lineVal)
                        ->orWhereHas('productionLineMaster', fn (Builder $pl) => $pl->where('name', $lineVal));
                });
            })
            ->when(! empty($filters['sales_order_id']), fn (Builder $q) => $q->where('sales_order_id', (int) $filters['sales_order_id']));
    }

    public function getProgressPctAttribute(): float
    {
        $target = (float) $this->target_qty;
        if ($target <= 0) {
            return 0.0;
        }
        return min(100.0, round(((float) $this->completed_qty / $target) * 100, 1));
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft SPK',
            'released' => 'Dirilis (Released)',
            'in_progress' => 'Sedang Produksi',
            'completed' => 'Selesai (Completed)',
            'cancelled' => 'Dibatalkan',
            default => strtoupper((string) $this->status),
        };
    }
}