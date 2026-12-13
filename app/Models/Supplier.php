<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'supplier_type',
        'npwp_or_tax_id',
        'country',
        'address',
        'currency_code',
        'lead_time_days',
        'contact_person',
        'phone',
        'email',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'lead_time_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('country', 'like', "%{$search}%")
                        ->orWhere('npwp_or_tax_id', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, function (Builder $q, string $type) {
                if (in_array($type, ['import', 'local', 'tpb'], true)) {
                    $q->where('supplier_type', $type);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }

    public function getSupplierTypeLabelAttribute(): string
    {
        return match ($this->supplier_type) {
            'import' => 'Impor (BC 2.3)',
            'local' => 'Lokal / TLDDP (BC 4.0)',
            'tpb' => 'Antar-TPB (BC 2.7)',
            default => strtoupper((string) $this->supplier_type),
        };
    }
}