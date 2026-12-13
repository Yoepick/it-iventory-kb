<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BomHeader extends Model
{
    use HasFactory;

    protected $table = 'bom_headers';

    protected $fillable = [
        'bom_code',
        'parent_type',
        'parent_sku',
        'parent_name',
        'version',
        'output_qty',
        'output_unit',
        'effective_date',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'output_qty' => 'decimal:4',
            'effective_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BomItem::class, 'bom_header_id')->orderBy('id');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('bom_code', 'like', "%{$search}%")
                        ->orWhere('parent_sku', 'like', "%{$search}%")
                        ->orWhere('parent_name', 'like', "%{$search}%")
                        ->orWhere('version', 'like', "%{$search}%")
                        ->orWhereHas('items', function (Builder $itemQ) use ($search) {
                            $itemQ->where('component_sku', 'like', "%{$search}%")
                                ->orWhere('component_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['parent_type'] ?? null, function (Builder $q, string $type) {
                if (in_array($type, ['finished_good', 'semi_finished'], true)) {
                    $q->where('parent_type', $type);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }

    public function getParentTypeLabelAttribute(): string
    {
        return match ($this->parent_type) {
            'finished_good' => 'Barang Jadi (FG)',
            'semi_finished' => 'Barang Setengah Jadi (SFG)',
            default => strtoupper((string) $this->parent_type),
        };
    }
}