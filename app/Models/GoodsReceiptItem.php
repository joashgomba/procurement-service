<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GoodsReceiptItem extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id','goods_receipt_id','purchase_order_item_id',
        'item_name','uom','ordered_qty','unit_price','line_total',
        'received_qty','accepted_qty','rejected_qty','qc_notes','qc_checklist',
    ];

    protected $casts = [
        'ordered_qty' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'line_total' => 'decimal:2',
        'received_qty' => 'decimal:4',
        'accepted_qty' => 'decimal:4',
        'rejected_qty' => 'decimal:4',
        'qc_checklist' => 'array',
    ];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }
}
