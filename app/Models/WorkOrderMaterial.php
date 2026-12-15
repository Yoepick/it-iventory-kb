<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderMaterial extends Model
{
    protected $fillable = [
        'work_order_id',
        'material_sku',
        'material_name',
        'material_category',
        'unit',
        'qty_per_unit',
        'scrap_factor_pct',
        'required_qty',
        'allocated_qty',
        'issued_qty',
    ];

    protected $casts = [
        'qty_per_unit' => 'decimal:6',
        'scrap_factor_pct' => 'decimal:2',
        'required_qty' => 'decimal:4',
        'allocated_qty' => 'decimal:4',
        'issued_qty' => 'decimal:4',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }
}