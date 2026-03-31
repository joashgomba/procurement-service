<?php
// ============================================================================
// FILE: app/Console/Commands/TenantBackfill.php
// php artisan tenant:backfill --company=1 [--user=1] [--dry-run]
// ============================================================================
declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class TenantBackfill extends Command
{
    protected $signature = 'tenant:backfill {--company=1} {--user=1} {--dry-run}';
    protected $description = 'Backfill company_id (and optionally created_by) for dev/local data.';

    public function handle(): int
    {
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

        $this->info("Backfilling tenant fields: company_id={$companyId} (dry-run=" . ($dryRun ? 'yes' : 'no') . ")");

        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                $this->warn("Skip: {$table} (table missing)");
                continue;
            }

            if (!Schema::hasColumn($table, 'company_id')) {
                $this->warn("Skip: {$table} (no company_id column)");
                continue;
            }

            $q = DB::table($table)->whereNull('company_id');
            $count = (int) $q->count();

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
        return self::SUCCESS;
    }
}