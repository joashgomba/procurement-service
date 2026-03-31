<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Requisition extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id','number','title','department','required_date','priority','status','currency',
        'gl_account','description','requested_by','total_amount','meta',
    ];

    protected $casts = [
        'required_date' => 'date',
        'meta' => 'array',
        'total_amount' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(RequisitionItem::class);
    }
}
