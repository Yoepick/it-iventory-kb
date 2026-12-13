<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleMenuPermission extends Model
{
    use HasFactory;

    protected $table = 'role_menu_permissions';

    protected $fillable = [
        'role_id',
        'menu_key',
        'can_view',
        'can_create',
        'can_update',
        'can_delete',
        'can_approve_l1',
        'can_approve_l2',
        'can_lock',
    ];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_create' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
            'can_approve_l1' => 'boolean',
            'can_approve_l2' => 'boolean',
            'can_lock' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}