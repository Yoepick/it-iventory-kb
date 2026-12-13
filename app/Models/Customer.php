<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $table = 'customers';

    protected $fillable = [
        'code',
        'name',
        'customer_type',
        'npwp_or_tax_id',
        'country',
        'address',
        'currency_code',
        'contact_person',
        'phone',
        'email',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function currencyMaster(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'customer_id');
    }

    public function getSuggestedBcDocCodeAttribute(): ?string
    {
        return match (strtolower((string) $this->customer_type)) {
            'export' => 'BC 3.0',
            'tlddp', 'tpb', 'local' => 'BC 2.5',
            default => null,
        };
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('npwp_or_tax_id', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%");
                });
            })
            ->when($filters['customer_type'] ?? null, function (Builder $q, string $type) {
                if ($type !== '') {
                    $q->where('customer_type', $type);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }
}