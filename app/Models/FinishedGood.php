<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinishedGood extends Model
{
    use HasFactory;

    protected $table = 'finished_goods';

    protected $fillable = [
        'sku',
        'name',
        'specification',
        'hs_code',
        'destination_type',
        'unit',
        'valuation_method',
        'min_stock',
        'safety_stock',
        'standard_price',
        'currency_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:4',
            'safety_stock' => 'decimal:4',
            'standard_price' => 'decimal:4',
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
            ->when($filters['destination'] ?? null, function (Builder $q, string $destination) {
                if (in_array($destination, ['export', 'tlddp', 'tpb'], true)) {
                    $q->where('destination_type', $destination);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }

    public function getDestinationTypeLabelAttribute(): string
    {
        return match ($this->destination_type) {
            'export' => 'Ekspor (BC 3.0)',
            'tlddp' => 'Lokal / TLDDP (BC 2.5)',
            'tpb' => 'Antar-TPB (BC 2.7)',
            default => strtoupper((string) $this->destination_type),
        };
    }
}