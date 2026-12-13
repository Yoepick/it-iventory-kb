<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Karyawan extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'karyawan';

    protected $fillable = [
        'nik',
        'nama',
        'jenis_kelamin',
        'tanggal_lahir',
        'department_id',
        'position_id',
        'departemen',
        'jabatan',
        'no_hp',
        'email',
        'foto',
        'username',
        'password',
        'is_login_enabled',
        'last_login_at',
        'alamat',
        'tanggal_masuk',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'last_login_at' => 'datetime',
            'is_login_enabled' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function getAuthIdentifierName(): string
    {
        return 'username';
    }

   
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('departemen', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('department', fn (Builder $dq) => $dq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('position', fn (Builder $pq) => $pq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['department_id'] ?? null, function (Builder $q, string $deptId) {
                if (ctype_digit($deptId)) {
                    $q->where('department_id', (int) $deptId);
                }
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
                if (in_array($filters['status'], ['aktif', 'nonaktif'], true)) {
                    $q->where('status', $filters['status']);
                }
            });
    }

    public function getDepartmentNameLabelAttribute(): string
    {
        return $this->department?->name ?? ($this->departemen ?: '-');
    }

    public function getPositionNameLabelAttribute(): string
    {
        return $this->position?->name ?? ($this->jabatan ?: '-');
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        $relativePath = ltrim($this->foto, '/');

        return file_exists(public_path($relativePath))
            ? asset($relativePath)
            : null;
    }
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function hasMenuAccess(string $menuKey, string $action = 'view'): bool
    {
        if (! $this->role || ! $this->role->is_active) {
            return false;
        }

        return $this->role->canAccessMenu($menuKey, $action);
    }
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    /**
     * Mengambil role yang berlaku secara efektif:
     * prioritas role_id langsung pada karyawan, atau fallback dari mapping departemen & level jabatan.
     */
    public function getEffectiveRoleAttribute(): ?Role
    {
        if ($this->role && $this->role->is_active) {
            return $this->role;
        }

        $level = $this->position?->level ? (int) $this->position->level : null;

        return Role::resolveForAssignment(
            $this->department_id ? (int) $this->department_id : null,
            $this->position_id ? (int) $this->position_id : null,
            $level
        );
    }
    public function managedWarehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class, 'pic_karyawan_id');
    }
}