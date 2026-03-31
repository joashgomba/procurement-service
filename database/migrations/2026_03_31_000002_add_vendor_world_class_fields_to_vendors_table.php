<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            // Classification & Ownership
            $table->string('category')->nullable()->index();
            $table->string('service_description', 500)->nullable();
            $table->string('risk_tier')->nullable()->index(); // low, medium, high, critical
            $table->string('board_rag')->nullable()->index(); // green, amber, red
            $table->string('business_owner')->nullable();
            $table->string('vendor_manager')->nullable();

            // Data/Compliance Flags
            $table->boolean('handles_systems_data')->default(false);
            $table->boolean('handles_personal_data')->default(false);
            $table->boolean('cross_border')->default(false);
            $table->text('systems_data_notes')->nullable();

            // Contract & Review Lifecycle
            $table->date('contract_start_at')->nullable()->index();
            $table->date('contract_end_at')->nullable()->index();
            $table->string('sla')->nullable();
            $table->boolean('has_security_clauses')->default(false);
            $table->date('last_due_diligence_at')->nullable()->index();
            $table->date('next_review_at')->nullable()->index();
            $table->text('incident_history')->nullable();
            $table->text('exit_plan')->nullable();

            // Financial / Payment
            $table->string('payment_terms')->nullable(); // e.g. 30 days
            $table->string('currency', 10)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('swift_code')->nullable();
            $table->string('iban')->nullable();

            // Quality / Performance
            $table->string('onboarding_status')->default('draft')->index(); // draft, invited, verified, approved, rejected
            $table->decimal('performance_score', 5, 2)->nullable(); // 0-100
            $table->unsignedInteger('incidents_count')->default(0);
            $table->boolean('overdue_flag')->default(false)->index();

            // Flexible extensions (keeps your existing meta; adds structured json too)
            $table->json('contacts')->nullable();    // [{name, email, phone, role, is_primary}]
            $table->json('documents')->nullable();   // [{type, ref, expiry_at, notes}]
            $table->json('tags')->nullable();        // ["preferred","strategic"]
            $table->text('comments')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn([
                'category',
                'service_description',
                'risk_tier',
                'board_rag',
                'business_owner',
                'vendor_manager',
                'handles_systems_data',
                'handles_personal_data',
                'cross_border',
                'systems_data_notes',
                'contract_start_at',
                'contract_end_at',
                'sla',
                'has_security_clauses',
                'last_due_diligence_at',
                'next_review_at',
                'incident_history',
                'exit_plan',
                'payment_terms',
                'currency',
                'bank_name',
                'bank_branch',
                'bank_account_name',
                'bank_account_number',
                'swift_code',
                'iban',
                'onboarding_status',
                'performance_score',
                'incidents_count',
                'overdue_flag',
                'contacts',
                'documents',
                'tags',
                'comments',
            ]);
        });
    }
};