<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovalNotification extends Model
{
    use HasFactory;

    protected $table = 'approval_notifications';

    protected $fillable = [
        'module_key',
        'reference_type',
        'reference_id',
        'reference_code',
        'event_type',
        'title',
        'message',
        'target_stage',
        'actor_name',
        'actor_karyawan_id',
        'requester_id',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function reads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApprovalNotificationRead::class, 'approval_notification_id');
    }
}