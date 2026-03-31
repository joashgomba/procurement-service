<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class GoodsReceipt extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id','number','purchase_order_id',
        'receipt_date','delivery_date',
        'status','inspection_status',
        'warehouse','delivery_note_number','delivery_note_path',
        'received_by','inspected_by','inspected_at',
        'ready_for_payment','notes','qc_checklist','meta',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'delivery_date' => 'date',
        'inspected_at' => 'datetime',
        'ready_for_payment' => 'boolean',
        'qc_checklist' => 'array',
        'meta' => 'array',
    ];
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}
