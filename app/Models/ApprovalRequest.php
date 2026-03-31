<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ApprovalRequest extends Model
{
    protected $fillable = [
        'company_id',
        'module',
        'record_id',
        'record_number',
        'workflow_id',
        'requested_by',
        'current_step_id',
        'status',
        'amount',
        'snapshot',
        'remarks',
        'submitted_at',
        'resolved_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'submitted_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id');
    }

    public function actions()
    {
        return $this->hasMany(ApprovalAction::class);
    }
}
