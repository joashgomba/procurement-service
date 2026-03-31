<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ApprovalWorkflowStep extends Model
{
    protected $fillable = [
        'workflow_id',
        'step_order',
        'approval_type',
        'role_id',
        'user_id',
        'min_amount',
        'max_amount',
        'is_mandatory',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
    ];
}