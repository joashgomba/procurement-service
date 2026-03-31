<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BidItem extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id','bid_id','item_name','quantity','unit_price','line_total','delivery_lead_time',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'line_total' => 'decimal:2',
    ];

    public function bid(): BelongsTo
    {
        return $this->belongsTo(Bid::class);
    }
}
