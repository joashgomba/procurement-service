<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProcurementRole extends Model
{
    protected $table = 'procurement_roles';

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function permissions()
    {
        return $this->belongsToMany(
            ProcurementPermission::class,
            'procurement_role_permissions',
            'role_id',
            'permission_id'
        );
    }
}
