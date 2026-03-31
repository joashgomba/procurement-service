<?php

namespace App\Support\Procurement;

use Illuminate\Support\Facades\DB;

final class PermissionService
{
    public static function userPermissions(int $userId, ?int $companyId = null): array
    {
        return DB::table('procurement_user_roles as ur')
            ->join('procurement_role_permissions as rp', 'rp.role_id', '=', 'ur.role_id')
            ->join('procurement_permissions as p', 'p.id', '=', 'rp.permission_id')
            ->when($companyId, fn ($q) => $q->where('ur.company_id', $companyId))
            ->where('ur.user_id', $userId)
            ->distinct()
            ->pluck('p.code')
            ->values()
            ->all();
    }

    public static function hasPermission(int $userId, string $permission, ?int $companyId = null): bool
    {
        return in_array($permission, self::userPermissions($userId, $companyId), true);
    }
}
