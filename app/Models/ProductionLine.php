<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionLine extends Model
{
    protected $fillable = [
        'code',
        'name',
        'process_type',
        'department_id',
        'warehouse_id',
        'daily_capacity',
        'capacity_unit',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'daily_capacity' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(! empty($filters['search']), function (Builder $q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('process_type', 'like', $term);
                });
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                $q->where('is_active', (int) $filters['status']);
            });
    }
}