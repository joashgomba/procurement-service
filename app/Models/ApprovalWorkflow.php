<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ApprovalWorkflow extends Model
{
    protected $fillable = [
        'company_id',
        'module',
        'name',
        'is_active',
        'conditions',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'conditions' => 'array',
    ];

    public function steps()
    {
        return $this->hasMany(ApprovalWorkflowStep::class, 'workflow_id')->orderBy('step_order');
    }
}
