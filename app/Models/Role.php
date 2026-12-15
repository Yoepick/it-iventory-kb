<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $table = 'roles';

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RoleMenuPermission::class, 'role_id');
    }

    public function departmentPositions(): HasMany
    {
        return $this->hasMany(RoleDepartmentPosition::class, 'role_id');
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'role_id');
    }

    public function employees(): HasMany
    {
        return $this->karyawan();
    }

    /** @return array<string, string> */
    public static function menuCatalog(): array
    {
        return [
            // Master Data
            'customers' => 'Master Pelanggan',
            'suppliers' => 'Master Supplier',
            'raw_materials' => 'Master Bahan Baku',
            'semi_finished' => 'Master Barang Setengah Jadi',
            'finished_goods' => 'Master Barang Jadi',
            'employees' => 'Master Karyawan',
            'warehouses' => 'Master Gudang & Zona',
            'production_lines' => 'Master Lini Produksi',
            'units_currencies' => 'Master Satuan & Mata Uang',
            'customs_codes' => 'Master HS Code & Jenis BC',
            'bom' => 'Master BOM',
            'departments' => 'Master Departemen & Jabatan',
            'roles' => 'Master Role & Akses',
            'non_production_items' => 'Master Barang Non-Produksi',

            // SO, PO & Dokumen BC
            'sales_orders' => 'Sales Order (SO)',
            'purchase_orders' => 'Purchase Order (PO)',
            'approval_center' => 'Approval Center',
            'work_orders' => 'Work Order (SPK)',
            'purchase_requisitions' => 'Purchase Requisition (PR)',
            'grn' => 'Penerimaan (GRN)',
            'do' => 'Pengeluaran (DO)',

            // Produksi & Gudang
            'produksi_sfg' => 'Produksi Setengah Jadi',
            'produksi_fg' => 'Produksi Barang Jadi',
            'stock_opname' => 'Stock Opname & Scrap',

            // Laporan & Audit
            'stock_ledger' => 'Stock Ledger',
            'laporan_tpb' => 'Laporan Kawasan Berikat',
        ];
    }

    /** @return array<int, array{group: string, items: array<string, string>}> */
    public static function groupedMenuCatalog(): array
    {
        return [
            [
                'group' => 'Master Data',
                'items' => [
                    'customers' => 'Master Pelanggan',
                    'suppliers' => 'Master Supplier',
                    'raw_materials' => 'Master Bahan Baku',
                    'semi_finished' => 'Master Barang Setengah Jadi',
                    'finished_goods' => 'Master Barang Jadi',
                    'employees' => 'Master Karyawan',
                    'warehouses' => 'Master Gudang & Zona',
                    'production_lines' => 'Master Lini Produksi',
                    'units_currencies' => 'Master Satuan & Mata Uang',
                    'customs_codes' => 'Master HS Code & Jenis BC',
                    'bom' => 'Master BOM',
                    'departments' => 'Master Departemen & Jabatan',
                    'roles' => 'Master Role & Akses',
                    'non_production_items' => 'Master Barang Non-Produksi',
                ],
            ],
            [
                'group' => 'SO, PO & Dokumen BC',
                'items' => [
                    'sales_orders' => 'Sales Order (SO)',
                    'purchase_orders' => 'Purchase Order (PO)',
                    'approval_center' => 'Approval Center',
                    'work_orders' => 'Work Order (SPK)',
                    'purchase_requisitions' => 'Purchase Requisition (PR)',
                    'grn' => 'Penerimaan (GRN)',
                    'do' => 'Pengeluaran (DO)',
                ],
            ],
            [
                'group' => 'Produksi & Gudang',
                'items' => [
                    'produksi_sfg' => 'Produksi Setengah Jadi',
                    'produksi_fg' => 'Produksi Barang Jadi',
                    'stock_opname' => 'Stock Opname & Scrap',
                ],
            ],
            [
                'group' => 'Laporan & Audit',
                'items' => [
                    'stock_ledger' => 'Stock Ledger',
                    'laporan_tpb' => 'Laporan Kawasan Berikat',
                ],
            ],
        ];
    }

    /** @return array<int, string> */
    public static function levelCatalog(): array
    {
        return [
            1 => 'Level 1 — Staff / Operator',
            2 => 'Level 2 — Foreman / Leader',
            3 => 'Level 3 — Supervisor',
            4 => 'Level 4 — Manager',
            5 => 'Level 5 — General Manager / Director',
        ];
    }

    /**
     * Cari Role terbaik berdasarkan prioritas kecocokan:
     * 1. Departemen + Jabatan spesifik
     * 2. Departemen + Level Jabatan
     * 3. Jabatan spesifik (lintas departemen)
     * 4. Departemen saja
     */
    public static function resolveForAssignment(?int $departmentId, ?int $positionId, ?int $hierarchyLevel = null): ?self
    {
        $mappings = RoleDepartmentPosition::query()
            ->with('role')
            ->where('is_active', true)
            ->whereHas('role', fn (Builder $q) => $q->where('is_active', true))
            ->get();

        $bestMatch = null;
        $bestScore = 0;

        foreach ($mappings as $map) {
            if ($map->department_id !== null && (int) $map->department_id !== (int) $departmentId) {
                continue;
            }
            if ($map->position_id !== null && (int) $map->position_id !== (int) $positionId) {
                continue;
            }
            if ($map->hierarchy_level !== null && (int) $map->hierarchy_level !== (int) $hierarchyLevel) {
                continue;
            }

            $score = 1
                + ($map->department_id !== null ? 4 : 0)
                + ($map->position_id !== null ? 8 : 0)
                + ($map->hierarchy_level !== null ? 2 : 0);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $map->role;
            }
        }

        return $bestMatch;
    }

    public function canAccessMenu(string $menuKey, string $action = 'view'): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $perm = $this->permissions->firstWhere('menu_key', $menuKey);
        if (! $perm) {
            return false;
        }

        return match ($action) {
            'create' => (bool) $perm->can_create,
            'update' => (bool) $perm->can_update,
            'delete' => (bool) $perm->can_delete,
            'approve_l1' => (bool) $perm->can_approve_l1,
            'approve_l2' => (bool) $perm->can_approve_l2,
            'lock' => (bool) $perm->can_lock,
            default => (bool) $perm->can_view,
        };
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if ($filters['status'] === '1' || $filters['status'] === '0') {
                    $q->where('is_active', $filters['status'] === '1');
                }
            });
    }
}