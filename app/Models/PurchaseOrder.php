<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class PurchaseOrder extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id','number','vendor_id','rfq_id','bid_id',
        'status','approval_status','requested_by','approved_by','approved_at',
        'issue_date','expected_delivery_date','delivery_address','billing_address',
        'incoterms','payment_terms','lead_time_days',
        'currency','total_amount','tax_amount','discount_amount','grand_total',
        'terms','meta',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expected_delivery_date' => 'date',
        'approved_at' => 'datetime',
        'terms' => 'array',
        'meta' => 'array',
        'total_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
}
