<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProcurementPermission extends Model
{
    protected $table = 'procurement_permissions';

    protected $fillable = [
        'module',
        'action',
        'code',
        'name',
    ];
}