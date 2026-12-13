<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warehouse extends Model
{
    use HasFactory;

    protected $table = 'warehouses';

    protected $fillable = [
        'code',
        'name',
        'zone_type',
        'location_detail',
        'capacity_info',
        'pic_name',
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
                        ->orWhere('location_detail', 'like', "%{$search}%")
                        ->orWhere('pic_name', 'like', "%{$search}%");
                });
            })
            ->when($filters['zone'] ?? null, function (Builder $q, string $zone) {
                if (in_array($zone, ['raw_material', 'wip_sfg', 'finished_good', 'scrap', 'bonded_hold'], true)) {
                    $q->where('zone_type', $zone);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('code');
    }

    public function getZoneTypeLabelAttribute(): string
    {
        return match ($this->zone_type) {
            'raw_material' => 'Gudang Bahan Baku',
            'wip_sfg' => 'Zona WIP / SFG',
            'finished_good' => 'Gudang Barang Jadi',
            'scrap' => 'Zona Scrap / Reject',
            'bonded_hold' => 'Zona Penimbunan / Hold BC',
            default => strtoupper((string) $this->zone_type),
        };
    }
    public function picKaryawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'pic_karyawan_id');
    }

    public function getPicDepartmentAttribute(): ?Department
    {
        return $this->picKaryawan?->department;
    }

    public function getPicPositionAttribute(): ?Position
    {
        return $this->picKaryawan?->position;
    }

    public function getPicLabelAttribute(): string
    {
        $emp = $this->picKaryawan;
        if (! $emp) {
            return $this->pic_name ?: '-';
        }

        $deptName = $emp->department?->name;
        $pos = $emp->position;
        $posLabel = $pos
            ? ($pos->name . (isset($pos->level_order) ? " [Order {$pos->level_order}]" : (isset($pos->level) ? " [Lv.{$pos->level}]" : '')))
            : ($emp->jabatan ?: null);

        $meta = array_filter([$deptName, $posLabel]);

        return $meta ? "{$emp->nama} (" . implode(' · ', $meta) . ')' : $emp->nama;
    }
}