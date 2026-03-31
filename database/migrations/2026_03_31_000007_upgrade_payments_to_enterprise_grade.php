<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->after('purchase_order_id')->index();
            $table->string('payment_type')->nullable()->after('invoice_number')->index(); // invoice, advance, reimbursement, retention, direct_payment
            $table->string('payment_method')->nullable()->after('payment_type')->index(); // bank_transfer, cheque, cash, mobile_money, card, fms_push
            $table->string('beneficiary_name')->nullable()->after('payment_method');
            $table->string('beneficiary_account')->nullable()->after('beneficiary_name');
            $table->string('beneficiary_bank')->nullable()->after('beneficiary_account');
            $table->string('beneficiary_bank_branch')->nullable()->after('beneficiary_bank');

            $table->date('invoice_received_date')->nullable()->after('invoice_date');
            $table->date('payment_date')->nullable()->after('due_date');
            $table->date('approved_at')->nullable()->after('payment_date');

            $table->decimal('tax_amount', 18, 2)->default(0)->after('invoice_amount');
            $table->decimal('withholding_tax_amount', 18, 2)->default(0)->after('tax_amount');
            $table->decimal('discount_amount', 18, 2)->default(0)->after('withholding_tax_amount');
            $table->decimal('net_amount', 18, 2)->default(0)->after('discount_amount');
            $table->decimal('balance_amount', 18, 2)->default(0)->after('paid_amount');

            $table->string('approval_status')->default('draft')->after('status')->index(); // draft, submitted, under_review, approved, rejected
            $table->unsignedBigInteger('requested_by')->nullable()->after('approval_status')->index();
            $table->unsignedBigInteger('approved_by')->nullable()->after('requested_by')->index();

            $table->string('matching_status')->default('unmatched')->after('approved_by')->index(); // unmatched, po_matched, grn_matched, exception
            $table->string('external_system')->nullable()->after('matching_status'); // FMS, SAP, Oracle, etc
            $table->string('integration_status')->default('not_pushed')->after('external_system')->index(); // not_pushed, queued, pushed, failed, synced
            $table->string('integration_reference')->nullable()->after('integration_status')->index();
            $table->json('integration_payload')->nullable()->after('integration_reference');
            $table->text('integration_error')->nullable()->after('integration_payload');
            $table->timestamp('pushed_at')->nullable()->after('integration_error');

            $table->json('documents')->nullable()->after('meta');
            $table->text('notes')->nullable()->after('documents');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_number',
                'payment_type',
                'payment_method',
                'beneficiary_name',
                'beneficiary_account',
                'beneficiary_bank',
                'beneficiary_bank_branch',
                'invoice_received_date',
                'payment_date',
                'approved_at',
                'tax_amount',
                'withholding_tax_amount',
                'discount_amount',
                'net_amount',
                'balance_amount',
                'approval_status',
                'requested_by',
                'approved_by',
                'matching_status',
                'external_system',
                'integration_status',
                'integration_reference',
                'integration_payload',
                'integration_error',
                'pushed_at',
                'documents',
                'notes',
            ]);
        });
    }
};