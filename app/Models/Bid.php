<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Bid extends Model
{
    use BelongsToCompany;
    use SoftDeletes;
    
    protected $fillable = [
        'company_id','rfq_id','vendor_id','status','total_amount','commercial','meta',
        'bid_amount','bid_currency','validity_days','financial_proposal_path','technical_proposal_path',
    ];

    protected $casts = [
        'commercial' => 'array',
        'meta' => 'array',
        'total_amount' => 'decimal:2',
        'bid_amount' => 'decimal:2',
    ];
    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BidItem::class);
    }
}
