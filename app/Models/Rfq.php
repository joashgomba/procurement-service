<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Rfq extends Model
{
    use BelongsToCompany;
    use SoftDeletes;


    protected $fillable = [
        'company_id','number','requisition_id','title','issue_date','closing_date','status','currency','notes','meta',
        'instructions_to_bidders','submission_requirements',
        'technical_weight','financial_weight','evaluation_mode','scoring_formula',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'closing_date' => 'date',
        'meta' => 'array',
        'scoring_formula' => 'array',
        'technical_weight' => 'decimal:2',
        'financial_weight' => 'decimal:2',
    ];


    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class);
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }
}
