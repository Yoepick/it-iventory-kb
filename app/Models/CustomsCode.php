<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomsCode extends Model
{
    use HasFactory;

    protected $table = 'customs_codes';

    protected $fillable = [
        'category',
        'code',
        'name',
        'direction',
        'tariff_note',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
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
                        ->orWhere('tariff_note', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['category'] ?? null, function (Builder $q, string $category) {
                if (in_array($category, ['hs_code', 'bc_doc'], true)) {
                    $q->where('category', $category);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }

    public function scopeActiveHsCodes(Builder $query): Builder
    {
        return $query->where('category', 'hs_code')->where('is_active', true)->orderBy('code');
    }

    public function scopeActiveBcDocs(Builder $query): Builder
    {
        return $query->where('category', 'bc_doc')->where('is_active', true)->orderBy('code');
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'hs_code' => 'HS Code',
            'bc_doc' => 'Jenis Dokumen BC',
            default => strtoupper((string) $this->category),
        };
    }

    public function getDirectionLabelAttribute(): string
    {
        return match ($this->direction) {
            'inbound' => 'Pemasukan (Inbound)',
            'outbound' => 'Pengeluaran (Outbound)',
            'both' => 'Masuk & Keluar',
            default => '-',
        };
    }
}