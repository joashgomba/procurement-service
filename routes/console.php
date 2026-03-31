<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tenant:backfill {--company=1} {--user=1} {--dry-run}', function () {
    $companyId = (int) $this->option('company');
    $userId = (int) $this->option('user');
    $dryRun = (bool) $this->option('dry-run');

    $tables = [
        'vendors',
        'requisitions',
        'requisition_items',
        'rfqs',
        'rfq_items',
        'bids',
        'bid_items',
        'bid_evaluations',
        'purchase_orders',
        'purchase_order_items',
        'goods_receipts',
        'goods_receipt_items',
        'payments',
        'contracts',
        'warehouses',
        'budgets',
        'fixed_assets',
        'inventory_items',
    ];

    $this->info("Backfilling company_id={$companyId} (dry-run=" . ($dryRun ? 'yes' : 'no') . ")");

    foreach ($tables as $table) {
        if (!Schema::hasTable($table)) {
            $this->warn("Skip: {$table} (table missing)");
            continue;
        }

        if (!Schema::hasColumn($table, 'company_id')) {
            $this->warn("Skip: {$table} (no company_id column)");
            continue;
        }

        $count = (int) DB::table($table)->whereNull('company_id')->count();
        if ($count === 0) {
            $this->line("OK: {$table} (no NULL company_id rows)");
            continue;
        }

        $this->warn("{$table}: {$count} rows will be updated");

        if (!$dryRun) {
            DB::table($table)->whereNull('company_id')->update(['company_id' => $companyId]);

            if (Schema::hasColumn($table, 'created_by')) {
                DB::table($table)->whereNull('created_by')->update(['created_by' => $userId]);
            }
        }
    }

    $this->info('Done.');
})->purpose('Backfill tenant fields (company_id) for dev/local data.');