<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'so_number',
        'customer_po_number',
        'po_attachment_path',
        'po_attachment_name',
        'customer_id',
        'customer_name',
        'so_date',
        'delivery_date',
        'warehouse_id',
        'bc_doc_code',
        'currency',
        'total_qty',
        'total_amount',
        'status',
        'submitted_at',
        'submitted_by_karyawan_id',
        'approved_l1_at',
        'approved_l1_by_karyawan_id',
        'approved_l2_at',
        'approved_l2_by_karyawan_id',
        'locked_at',
        'locked_by_karyawan_id',
        'rejection_reason',
        'notes',
    ];

    protected $appends = [
        'po_attachment_url',
    ];

    protected function casts(): array
    {
        return [
            'so_date' => 'date',
            'delivery_date' => 'date',
            'submitted_at' => 'datetime',
            'approved_l1_at' => 'datetime',
            'approved_l2_at' => 'datetime',
            'locked_at' => 'datetime',
            'total_qty' => 'decimal:4',
            'total_amount' => 'decimal:2',
        ];
    }

    public function getPoAttachmentUrlAttribute(): ?string
    {
        if (! $this->po_attachment_path) {
            return null;
        }

        return route('transaksi.sales-orders.po-attachment', $this->id);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function currencyMaster(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency', 'code');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_id')->orderBy('id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function customsCode(): BelongsTo
    {
        return $this->belongsTo(CustomsCode::class, 'bc_doc_code', 'code');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'submitted_by_karyawan_id');
    }

    public function approvedL1By(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'approved_l1_by_karyawan_id');
    }

    public function approvedL2By(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'approved_l2_by_karyawan_id');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'locked_by_karyawan_id');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('so_number', 'like', "%{$search}%")
                        ->orWhere('customer_po_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('bc_doc_code', 'like', "%{$search}%")
                        ->orWhere('currency', 'like', "%{$search}%")
                        ->orWhereHas('customer', function (Builder $custQ) use ($search) {
                            $custQ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('items', function (Builder $itemQ) use ($search) {
                            $itemQ->where('finished_good_sku', 'like', "%{$search}%")
                                ->orWhere('item_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['customer_id'] ?? null, function (Builder $q, string $customerId) {
                if (ctype_digit($customerId)) {
                    $q->where('customer_id', (int) $customerId);
                }
            })
            ->when($filters['currency'] ?? null, function (Builder $q, string $currency) {
                if ($currency !== '') {
                    $q->where('currency', strtoupper(trim($currency)));
                }
            })
            ->when($filters['status'] ?? null, function (Builder $q, string $status) {
                $allowed = ['draft', 'pending_approval', 'approved', 'locked', 'in_progress', 'completed', 'cancelled'];
                if (in_array($status, $allowed, true)) {
                    $q->where('status', $status);
                }
            })
            ->when($filters['bc_doc_code'] ?? null, function (Builder $q, string $bcCode) {
                $q->where('bc_doc_code', $bcCode);
            });
    }

    public function getCustomerNameLabelAttribute(): string
    {
        return $this->customer?->name ?? ($this->customer_name ?: '-');
    }

    public function getEstimatedIdrAmountAttribute(): float
    {
        $rate = (float) ($this->currencyMaster?->exchange_rate_to_idr ?? ($this->currency === 'IDR' ? 1 : 0));

        return round((float) $this->total_amount * $rate, 2);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'pending_approval' => $this->approved_l1_at
                ? 'Menunggu Approval Tahap 2 (PPIC/Exim)'
                : 'Menunggu Approval Tahap 1 (Marketing)',
            'approved' => 'Disetujui (Siap Lock)',
            'locked' => 'Terkunci (Locked)',
            'in_progress' => 'Diproses',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => strtoupper((string) $this->status),
        };
    }

    public function getIsEditableAttribute(): bool
    {
        return $this->status === 'draft';
    }
    public function workOrders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }
}