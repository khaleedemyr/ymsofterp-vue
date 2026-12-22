<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class StockOpname extends Model
{
    use HasFactory;

    protected $table = 'outlet_stock_opnames';

    protected $fillable = [
        'opname_number',
        'outlet_id',
        'warehouse_outlet_id',
        'opname_date',
        'status',
        'notes',
        'created_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected $casts = [
        'opname_date' => 'date',
        'voided_at' => 'datetime',
    ];

    // Relationships
    public function outlet()
    {
        return $this->belongsTo(\App\Models\Outlet::class, 'outlet_id', 'id_outlet');
    }

    public function warehouseOutlet()
    {
        return $this->belongsTo(\App\Models\WarehouseOutlet::class, 'warehouse_outlet_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voidedByUser()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items()
    {
        return $this->hasMany(StockOpnameItem::class, 'stock_opname_id');
    }

    public function approvalFlows()
    {
        return $this->hasMany(StockOpnameApprovalFlow::class, 'stock_opname_id')->orderBy('approval_level');
    }

    public function adjustments()
    {
        return $this->hasMany(StockOpnameAdjustment::class, 'stock_opname_id');
    }

    // Scopes
    public function scopeDraft($query)
    {
        return $query->where('status', 'DRAFT');
    }

    public function scopeSubmitted($query)
    {
        return $query->where('status', 'SUBMITTED');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'APPROVED');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'COMPLETED');
    }

    public function scopeVoided($query)
    {
        return $query->where('status', 'VOIDED');
    }

    // Methods
    public function isDraft()
    {
        return $this->status === 'DRAFT';
    }

    public function isSubmitted()
    {
        return $this->status === 'SUBMITTED';
    }

    public function isApproved()
    {
        return $this->status === 'APPROVED';
    }

    public function isCompleted()
    {
        return $this->status === 'COMPLETED';
    }

    public function isRejected()
    {
        return $this->status === 'REJECTED';
    }

    public function isVoided()
    {
        return $this->status === 'VOIDED';
    }

    // Draft, submitted, dan rejected masih boleh dibuka untuk dikoreksi.
    // Approved/completed/voided sudah mengunci angka opname.
    public function canBeEdited()
    {
        return in_array($this->status, ['DRAFT', 'SUBMITTED', 'REJECTED'], true);
    }

    // Setelah ditolak, dokumen yang sama bisa dikirim approval lagi tanpa buat baru.
    public function canBeSubmitted()
    {
        return in_array($this->status, ['DRAFT', 'REJECTED'], true) && $this->items()->count() > 0;
    }

    public function canBeProcessed()
    {
        return $this->status === 'APPROVED';
    }

    public function canBeVoided()
    {
        return $this->status === 'COMPLETED';
    }
}

