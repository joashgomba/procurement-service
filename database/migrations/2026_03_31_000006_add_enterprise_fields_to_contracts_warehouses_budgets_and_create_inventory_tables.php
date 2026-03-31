<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->string('contact_name')->nullable()->after('title');
            $table->string('contact_email')->nullable()->after('contact_name');
            $table->string('contact_phone')->nullable()->after('contact_email');
            $table->string('contract_type')->nullable()->index()->after('vendor_id');
            $table->text('description')->nullable()->after('summary');

            $table->date('signed_date')->nullable()->after('end_date');
            $table->boolean('auto_renew')->default(false)->after('status');
            $table->unsignedInteger('renewal_term_months')->nullable()->after('auto_renew');
            $table->unsignedInteger('renewal_notice_days')->default(30)->after('renewal_term_months');
            $table->date('next_renewal_date')->nullable()->index()->after('renewal_notice_days');
            $table->date('expiry_alert_date')->nullable()->index()->after('next_renewal_date');

            $table->string('owner')->nullable()->after('currency');
            $table->string('department')->nullable()->after('owner');
            $table->string('counterparty_reference')->nullable()->after('department');

            $table->string('signed_contract_path')->nullable()->after('counterparty_reference');
            $table->json('supporting_documents')->nullable()->after('signed_contract_path');
            $table->json('milestones')->nullable()->after('supporting_documents');
            $table->json('clauses')->nullable()->after('milestones');
            $table->json('terms')->nullable()->after('clauses');

            $table->decimal('amount_paid', 18, 2)->default(0)->after('contract_value');
            $table->decimal('amount_remaining', 18, 2)->default(0)->after('amount_paid');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('status')->default('active')->after('manager');
            $table->string('warehouse_type')->nullable()->after('status');
            $table->string('contact_phone')->nullable()->after('warehouse_type');
            $table->string('contact_email')->nullable()->after('contact_phone');
            $table->string('country')->nullable()->after('contact_email');
            $table->string('city')->nullable()->after('country');
            $table->text('address')->nullable()->after('city');
            $table->decimal('capacity_units', 18, 2)->nullable()->after('address');
            $table->boolean('temperature_controlled')->default(false)->after('capacity_units');
            $table->boolean('allow_negative_stock')->default(false)->after('temperature_controlled');
            $table->json('zones')->nullable()->after('allow_negative_stock');
            $table->json('meta')->nullable()->after('zones');
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->string('currency', 10)->default('KES')->after('department');
            $table->string('cost_center')->nullable()->index()->after('currency');
            $table->string('account_code')->nullable()->index()->after('cost_center');
            $table->string('owner')->nullable()->after('account_code');
            $table->date('period_start')->nullable()->after('owner');
            $table->date('period_end')->nullable()->after('period_start');
            $table->decimal('revised_allocated', 18, 2)->default(0)->after('allocated');
            $table->decimal('encumbered', 18, 2)->default(0)->after('committed');
            $table->string('status')->default('draft')->after('spent'); // draft, submitted, approved, locked, closed
            $table->boolean('carry_forward_allowed')->default(false)->after('status');
            $table->json('meta')->nullable()->after('carry_forward_allowed');
            $table->text('notes')->nullable()->after('meta');
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('sku')->index();
            $table->string('name');
            $table->string('uom')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('barcode')->nullable()->index();
            $table->decimal('reorder_level', 18, 4)->default(0);
            $table->decimal('reorder_qty', 18, 4)->default(0);
            $table->boolean('track_batches')->default(false);
            $table->boolean('track_serials')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('batch_number')->index();
            $table->date('manufactured_at')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->decimal('quantity_on_hand', 18, 4)->default(0);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_stock_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->decimal('quantity_on_hand', 18, 4)->default(0);
            $table->decimal('quantity_reserved', 18, 4)->default(0);
            $table->decimal('average_unit_cost', 18, 4)->default(0);
            $table->timestamps();

            $table->unique(['inventory_item_id', 'warehouse_id'], 'inventory_balances_item_wh_unique');
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('inventory_batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();

            $table->string('movement_type')->index(); // receipt, issue, adjustment, transfer
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_stock_balances');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_items');

        Schema::table('budgets', function (Blueprint $table) {
            $table->dropColumn([
                'currency', 'cost_center', 'account_code', 'owner',
                'period_start', 'period_end', 'revised_allocated', 'encumbered',
                'status', 'carry_forward_allowed', 'meta', 'notes',
            ]);
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropColumn([
                'status', 'warehouse_type', 'contact_phone', 'contact_email',
                'country', 'city', 'address', 'capacity_units',
                'temperature_controlled', 'allow_negative_stock', 'zones', 'meta',
            ]);
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn([
                'contact_name', 'contact_email', 'contact_phone', 'contract_type',
                'description', 'signed_date', 'auto_renew', 'renewal_term_months',
                'renewal_notice_days', 'next_renewal_date', 'expiry_alert_date',
                'owner', 'department', 'counterparty_reference',
                'signed_contract_path', 'supporting_documents', 'milestones',
                'clauses', 'terms', 'amount_paid', 'amount_remaining',
            ]);
        });
    }
};