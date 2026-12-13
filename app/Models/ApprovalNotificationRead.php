<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalNotificationRead extends Model
{
    use HasFactory;

    protected $table = 'approval_notification_reads';

    protected $fillable = [
        'approval_notification_id',
        'reader_id',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(ApprovalNotification::class, 'approval_notification_id');
    }
}