<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequisition extends Model
{
    protected $fillable = [
        'pr_number',
        'pr_type',
        'sales_order_id',
        'so_number_snapshot',
        'department_code',
        'expense_category',
        'priority',
        'pr_date',
        'required_date',
        'warehouse_id',
        'bc_doc_code',
        'currency',
        'estimated_total',
        'status',
        'submitted_at',
        'submitted_by_karyawan_id',
        'approved_at',
        'approved_by_karyawan_id',
        'rejection_reason',
        'notes',
    ];

    protected $casts = [
        'pr_date' => 'date',
        'required_date' => 'date',
        'estimated_total' => 'decimal:2',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequisitionItem::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'submitted_by_karyawan_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'approved_by_karyawan_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'pending_approval' => 'Menunggu Approval',
            'approved' => 'Disetujui',
            'converted_to_po' => 'Sudah Jadi PO',
            'cancelled' => 'Dibatalkan',
            default => strtoupper((string) $this->status),
        };
    }

    public function getPrTypeLabelAttribute(): string
    {
        return match ($this->pr_type) {
            'production' => 'Produksi (BOM SO Locked)',
            'non_production' => 'Non-Produksi (IT / Listrik / Umum)',
            default => strtoupper((string) $this->pr_type),
        };
    }
}