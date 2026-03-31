<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RfqItem extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id','rfq_id','item_code','item_name','uom','quantity','specification',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
    ];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }
}
