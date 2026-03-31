<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ApprovalAction extends Model
{
    protected $fillable = [
        'approval_request_id',
        'step_id',
        'acted_by',
        'action',
        'comments',
        'acted_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
    ];
}
