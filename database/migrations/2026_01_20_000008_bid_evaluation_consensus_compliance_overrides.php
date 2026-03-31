<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // (A) Compliance checklist per RFQ
        if (!Schema::hasTable('rfq_required_documents')) {
            Schema::create('rfq_required_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
                $table->string('code')->nullable(); // e.g. tax_compliance
                $table->string('title');
                $table->text('description')->nullable();
                $table->boolean('required')->default(true);
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['rfq_id', 'required']);
            });
        }

        // (B) Consensus + Finalize/Lock governance fields on bid_evaluations
        Schema::table('bid_evaluations', function (Blueprint $table) {
            if (!Schema::hasColumn('bid_evaluations', 'consensus_method')) {
                $table->string('consensus_method')->default('average'); // average|median
            }
            if (!Schema::hasColumn('bid_evaluations', 'is_finalized')) {
                $table->boolean('is_finalized')->default(false);
            }
            if (!Schema::hasColumn('bid_evaluations', 'finalized_by')) {
                $table->unsignedBigInteger('finalized_by')->nullable();
            }
            if (!Schema::hasColumn('bid_evaluations', 'finalized_at')) {
                $table->dateTime('finalized_at')->nullable();
            }
        });

        // (C) Chair overrides (per bid, per criterion)
        if (!Schema::hasTable('bid_score_overrides')) {
            Schema::create('bid_score_overrides', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();

                $table->foreignId('bid_evaluation_id')->constrained('bid_evaluations')->cascadeOnDelete();
                $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
                $table->foreignId('rfq_evaluation_criterion_id')->constrained('rfq_evaluation_criteria')->cascadeOnDelete();

                $table->decimal('override_score', 8, 2)->default(0);
                $table->text('justification')->nullable();
                $table->unsignedBigInteger('overridden_by')->nullable();
                $table->timestamps();

                $table->unique(['bid_evaluation_id', 'bid_id', 'rfq_evaluation_criterion_id'], 'uniq_override');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bid_score_overrides');

        Schema::table('bid_evaluations', function (Blueprint $table) {
            foreach (['consensus_method', 'is_finalized', 'finalized_by', 'finalized_at'] as $c) {
                if (Schema::hasColumn('bid_evaluations', $c)) $table->dropColumn($c);
            }
        });

        Schema::dropIfExists('rfq_required_documents');
    }
};