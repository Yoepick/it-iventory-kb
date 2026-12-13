<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BomItem extends Model
{
    use HasFactory;

    protected $table = 'bom_items';

    protected $fillable = [
        'bom_header_id',
        'component_type',
        'component_sku',
        'component_name',
        'qty_per_unit',
        'scrap_factor_pct',
        'unit',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'qty_per_unit' => 'decimal:6',
            'scrap_factor_pct' => 'decimal:2',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(BomHeader::class, 'bom_header_id');
    }

    public function getGrossQtyAttribute(): float
    {
        $qty = (float) $this->qty_per_unit;
        $scrap = (float) $this->scrap_factor_pct;

        return $qty * (1 + ($scrap / 100));
    }

    public function getComponentTypeLabelAttribute(): string
    {
        return $this->component_type === 'semi_finished' ? 'SFG' : 'RM';
    }
}