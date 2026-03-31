<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Warehouse extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'code', 'name', 'location', 'manager', 'status', 'warehouse_type',
        'contact_phone', 'contact_email', 'country', 'city', 'address', 'capacity_units',
        'temperature_controlled', 'allow_negative_stock', 'zones', 'meta',
    ];

    protected $casts = [
        'temperature_controlled' => 'boolean',
        'allow_negative_stock' => 'boolean',
        'zones' => 'array',
        'meta' => 'array',
    ];
}