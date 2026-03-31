<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class ProcurementPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            'dashboard',
            'requisitions',
            'rfqs',
            'evaluations',
            'purchase_orders',
            'receipts',
            'payments',
            'vendors',
            'contracts',
            'warehouses',
            'inventory',
            'budgets',
            'assets',
            'approvals',
            'roles_permissions',
        ];

        $actions = ['view', 'create', 'update', 'delete', 'submit', 'approve', 'reject', 'push_fms'];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $code = "{$module}.{$action}";
                DB::table('procurement_permissions')->updateOrInsert(
                    ['code' => $code],
                    [
                        'module' => $module,
                        'action' => $action,
                        'name' => ucwords(str_replace('_', ' ', "{$module} {$action}")),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }
}