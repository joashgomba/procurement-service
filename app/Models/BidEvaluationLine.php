<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BidEvaluationLine extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id','bid_evaluation_id','bid_id','technical_score','commercial_score','overall_score',
        'recommendation','notes',
    ];

    protected $casts = [
        'technical_score' => 'decimal:2',
        'commercial_score' => 'decimal:2',
        'overall_score' => 'decimal:2',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(BidEvaluation::class, 'bid_evaluation_id');
    }

    public function bid(): BelongsTo
    {
        return $this->belongsTo(Bid::class);
    }
}
