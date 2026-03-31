<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class BidEvaluation extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id','rfq_id','status','created_by','criteria',
        'consensus_method','is_finalized','finalized_by','finalized_at',
    ];

    protected $casts = [
        'criteria' => 'array',
        'is_finalized' => 'boolean',
        'finalized_at' => 'datetime',
    ];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BidEvaluationLine::class);
    }
}
