<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequisitionItem extends Model
{
    protected $fillable = [
        'purchase_requisition_id',
        'sales_order_item_id',
        'source_fg_sku',
        'bom_header_id',
        'bom_code',
        'item_sku',
        'item_name',
        'spec_detail',
        'unit',
        'bom_qty_per_so',
        'scrap_factor_pct',
        'suggested_qty',
        'qty_requested',
        'qty_ordered',
        'estimated_unit_price',
        'estimated_line_total',
        'required_date',
        'remarks',
    ];

    protected $casts = [
        'bom_qty_per_so' => 'decimal:4',
        'scrap_factor_pct' => 'decimal:2',
        'suggested_qty' => 'decimal:4',
        'qty_requested' => 'decimal:4',
        'qty_ordered' => 'decimal:4',
        'estimated_unit_price' => 'decimal:4',
        'estimated_line_total' => 'decimal:2',
        'required_date' => 'date',
    ];

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function bomHeader(): BelongsTo
    {
        return $this->belongsTo(BomHeader::class);
    }
}