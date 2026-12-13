<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NonProductionItem extends Model
{
    use HasFactory;

    protected $table = 'non_production_items';

    protected $fillable = [
        'sku',
        'name',
        'category',
        'specification',
        'brand',
        'unit',
        'warehouse_id',
        'min_stock',
        'unit_price',
        'currency',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return array<int, string> */
    public static function categories(): array
    {
        return [
            'Kelistrikan',
            'Penerangan',
            'Mekanikal & Tools',
            'Umum & Fasilitas',
            'IT & Jaringan',
            'K3 / APD',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('specification', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%");
                });
            })
            ->when($filters['category'] ?? null, function (Builder $q, string $category) {
                $q->where('category', $category);
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }
}