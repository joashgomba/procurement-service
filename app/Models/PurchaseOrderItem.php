<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PurchaseOrderItem extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id','purchase_order_id',
        'item_code','item_name','specification','uom',
        'quantity','unit_price','line_total',
        'tax_rate','tax_amount',
        'received_qty','meta',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'line_total' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2',
        'received_qty' => 'decimal:4',
        'meta' => 'array',
    ];
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
