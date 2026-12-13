<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    use HasFactory;

    protected $table = 'sales_order_items';

    protected $fillable = [
        'sales_order_id',
        'finished_good_sku',
        'item_name',
        'bom_code',
        'qty',
        'unit',
        'unit_price',
        'line_total',
        'delivery_date',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'line_total' => 'decimal:2',
            'delivery_date' => 'date',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function finishedGood(): BelongsTo
    {
        return $this->belongsTo(FinishedGood::class, 'finished_good_sku', 'sku');
    }

    public function bomHeader(): BelongsTo
    {
        return $this->belongsTo(BomHeader::class, 'bom_code', 'bom_code');
    }

    /**
     * Estimasi kebutuhan komponen berdasarkan qty SO, output_qty,
     * qty_per_unit, dan scrap_factor_pct pada bom_item.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBomRequirementPreviewAttribute(): array
    {
        $this->loadMissing('bomHeader.items');

        $bom =$this->bomHeader;
        if (! $bom) {
            return [];
        }

        $orderQty = (float) ($this->qty ?? 0);
        $outputQty = (float) ($bom->output_qty ?? 1);
        $ratio = $outputQty > 0 ? ($orderQty / $outputQty) :$orderQty;

        return ($bom->items ?? collect())->map(function ($detail) use ($ratio) {
            $qtyPerUnit = (float) ($detail->qty_per_unit ?? 0);
            $scrapPct = (float) ($detail->scrap_factor_pct ?? 0);
            $netQty = $qtyPerUnit * $ratio;
            $grossQty = $netQty * (1 + ($scrapPct / 100));

            return [
                'bom_item_id' => $detail->id,
                'component_type' => $detail->component_type ?? '-',
                'component_sku' => $detail->component_sku ?? '-',
                'component_name' => $detail->component_name ?? 'Komponen BOM',
                'unit' => $detail->unit ?? 'PCS',
                'qty_per_unit' => round($qtyPerUnit, 6),
                'scrap_factor_pct' => round($scrapPct, 2), 'net_qty' => round($netQty, 4),
                'gross_qty' => round($grossQty, 4), 'remarks' =>$detail->remarks ?? null,
            ];
        })->all();
    }
}