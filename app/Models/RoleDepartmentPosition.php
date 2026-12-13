<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleDepartmentPosition extends Model
{
    use HasFactory;

    protected $table = 'role_department_positions';

    protected $fillable = [
        'role_id',
        'department_id',
        'position_id',
        'hierarchy_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'hierarchy_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function getLevelLabelAttribute(): string
    {
        if (! $this->hierarchy_level) {
            return 'Semua Level';
        }

        return match ((int) $this->hierarchy_level) {
            1 => 'Level 1 — Staff / Operator',
            2 => 'Level 2 — Foreman / Leader',
            3 => 'Level 3 — Supervisor',
            4 => 'Level 4 — Manager',
            5 => 'Level 5 — General Manager / Director',
            default => 'Level ' . $this->hierarchy_level,
        };
    }
}