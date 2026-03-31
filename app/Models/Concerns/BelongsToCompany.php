<?php

namespace App\Models\Concerns;

use App\Support\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::creating(function ($model) {
            if (!isset($model->company_id) && TenantManager::companyId() !== null) {
                $model->company_id = TenantManager::companyId();
            }
        });

        static::addGlobalScope('company', function (Builder $builder) {
            $companyId = TenantManager::companyId();
            if ($companyId !== null) {
                $builder->where($builder->getModel()->getTable() . '.company_id', $companyId);
            }
        });
    }
}
