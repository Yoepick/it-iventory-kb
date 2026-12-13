<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    use HasFactory;

    protected $table = 'raw_materials';

    protected $fillable = [
        'sku',
        'name',
        'specification',
        'hs_code',
        'origin_type',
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
            ->when($filters['origin'] ?? null, function (Builder $q, string $origin) {
                if (in_array($origin, ['import', 'local', 'tpb'], true)) {
                    $q->where('origin_type', $origin);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }

    public function getOriginTypeLabelAttribute(): string
    {
        return match ($this->origin_type) {
            'import' => 'Impor (BC 2.3)',
            'local' => 'Lokal / TLDDP (BC 4.0)',
            'tpb' => 'Antar-TPB (BC 2.7)',
            default => strtoupper((string) $this->origin_type),
        };
    }
}