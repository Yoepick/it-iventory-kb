<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SemiFinishedGood extends Model
{
    use HasFactory;

    protected $table = 'semi_finished_goods';

    protected $fillable = [
        'sku',
        'name',
        'specification',
        'hs_code',
        'process_stage',
        'unit',
        'valuation_method',
        'min_stock',
        'safety_stock',
        'standard_cost',
        'currency_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:4',
            'safety_stock' => 'decimal:4',
            'standard_cost' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('hs_code', 'like', "%{$search}%")
                        ->orWhere('specification', 'like', "%{$search}%");
                });
            })
            ->when($filters['stage'] ?? null, function (Builder $q, string $stage) {
                if (in_array($stage, ['cutting', 'stitching', 'molding', 'sub_assy'], true)) {
                    $q->where('process_stage', $stage);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }

    public function getProcessStageLabelAttribute(): string
    {
        return match ($this->process_stage) {
            'cutting' => 'Cutting',
            'stitching' => 'Stitching / Sewing',
            'molding' => 'Molding / Outsole',
            'sub_assy' => 'Sub-Assembly',
            default => strtoupper((string) $this->process_stage),
        };
    }
}