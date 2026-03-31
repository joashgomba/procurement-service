<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

final class Budget extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'fiscal_year', 'budget_line', 'department', 'currency', 'cost_center',
        'account_code', 'owner', 'period_start', 'period_end',
        'allocated', 'revised_allocated', 'committed', 'encumbered', 'spent',
        'status', 'carry_forward_allowed', 'meta', 'notes',
    ];

    protected $casts = [
        'meta' => 'array',
        'carry_forward_allowed' => 'boolean',
        'period_start' => 'date',
        'period_end' => 'date',
    ];
}
