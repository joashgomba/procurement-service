<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\ProcurementPermission;
use App\Models\ProcurementRole;
use App\Support\Procurement\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ProcurementAccessController
{
    public function me(Request $request): JsonResponse
    {
        $userId = (int) ($request->attributes->get('user_id') ?? 0);
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $roles = DB::table('procurement_user_roles as ur')
            ->join('procurement_roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $userId)
            ->where('ur.company_id', $companyId)
            ->select(['r.id', 'r.code', 'r.name'])
            ->get();

        return response()->json([
            'user_id' => $userId,
            'company_id' => $companyId,
            'roles' => $roles,
            'permissions' => PermissionService::userPermissions($userId, $companyId),
        ]);
    }

    public function roles(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $roles = \App\Models\ProcurementRole::query()
            ->with('permissions:id,code,name,module,action')
            ->where(function ($q) use ($companyId) {
                $q->whereNull('company_id')->orWhere('company_id', $companyId);
            })
            ->orderBy('name')
            ->get();

        $roleUsers = \Illuminate\Support\Facades\DB::table('procurement_user_roles as ur')
            ->join('procurement_roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.company_id', $companyId)
            ->select('ur.role_id', 'ur.user_id')
            ->get()
            ->groupBy('role_id');

        $roles->transform(function ($role) use ($roleUsers) {
            $role->setRelation('users', collect($roleUsers->get($role->id, []))->map(function ($row) {
                return (object) ['id' => (int) $row->user_id];
            }));
            return $role;
        });

        return response()->json($roles);
    }

    public function permissions(): JsonResponse
    {
        return response()->json(
            ProcurementPermission::query()
                ->orderBy('module')
                ->orderBy('action')
                ->get()
        );
    }

    public function storeRole(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'permission_codes' => ['nullable', 'array'],
            'permission_codes.*' => ['string', 'exists:procurement_permissions,code'],
        ]);

        $role = DB::transaction(function () use ($data, $companyId) {
            $role = ProcurementRole::create([
                'company_id' => $companyId,
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_system' => false,
            ]);

            $permissionIds = ProcurementPermission::query()
                ->whereIn('code', $data['permission_codes'] ?? [])
                ->pluck('id')
                ->all();

            $role->permissions()->sync($permissionIds);

            return $role->load('permissions');
        });

        return response()->json($role, 201);
    }

    public function updateRole(Request $request, ProcurementRole $role): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'permission_codes' => ['nullable', 'array'],
            'permission_codes.*' => ['string', 'exists:procurement_permissions,code'],
        ]);

        DB::transaction(function () use ($role, $data) {
            $role->fill([
                'name' => $data['name'] ?? $role->name,
                'description' => $data['description'] ?? $role->description,
            ])->save();

            if (array_key_exists('permission_codes', $data)) {
                $permissionIds = ProcurementPermission::query()
                    ->whereIn('code', $data['permission_codes'])
                    ->pluck('id')
                    ->all();

                $role->permissions()->sync($permissionIds);
            }
        });

        return response()->json($role->fresh()->load('permissions'));
    }

    public function assignUserRoles(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'role_ids' => ['required', 'array'],
            'role_ids.*' => ['integer', 'exists:procurement_roles,id'],
        ]);

        DB::transaction(function () use ($data, $companyId) {
            DB::table('procurement_user_roles')
                ->where('company_id', $companyId)
                ->where('user_id', $data['user_id'])
                ->delete();

            $rows = collect($data['role_ids'])->map(fn ($roleId) => [
                'company_id' => $companyId,
                'user_id' => $data['user_id'],
                'role_id' => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();

            if ($rows) {
                DB::table('procurement_user_roles')->insert($rows);
            }
        });

        return response()->json(['assigned' => true]);
    }
}
