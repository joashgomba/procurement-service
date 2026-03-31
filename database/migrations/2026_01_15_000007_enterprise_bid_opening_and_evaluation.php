<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        /**
         * BID OPENING REGISTER
         * - Timestamped opening session per RFQ
         * - Committee members list
         * - Minutes + location
         * - Totals snapshot (bids opened, currencies, amounts)
         * - Locking to prevent edits after signing off
         */
        Schema::create('bid_opening_registers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();

            $table->dateTime('opened_at')->nullable();
            $table->string('location')->nullable();
            $table->string('reference_no')->nullable();

            $table->longText('minutes')->nullable();
            $table->string('status')->default('draft'); // draft|opened|closed|locked
            $table->boolean('is_locked')->default(false);

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('locked_by')->nullable();
            $table->dateTime('locked_at')->nullable();

            $table->json('totals')->nullable(); // {bids_opened: n, totals_by_currency:{KES:123}, ...}

            $table->timestamps();
            $table->unique(['company_id','rfq_id']);
        });

        Schema::create('bid_opening_committee_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_opening_register_id')->constrained('bid_opening_registers')->cascadeOnDelete();

            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name')->nullable(); // if not a system user
            $table->string('role')->nullable(); // chair, secretary, member
            $table->string('signature_path')->nullable(); // optional signed file
            $table->timestamps();
        });

        Schema::create('bid_opening_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_opening_register_id')->constrained('bid_opening_registers')->cascadeOnDelete();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();

            // Snapshot values at opening time
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->decimal('bid_amount', 18, 2)->nullable();
            $table->string('bid_currency')->nullable();
            $table->unsignedInteger('validity_days')->nullable();
            $table->string('financial_proposal_path')->nullable();
            $table->string('technical_proposal_path')->nullable();

            $table->json('notes')->nullable(); // {received_on_time:true, sealed:true, remarks:"..."}
            $table->timestamps();
            $table->unique(['bid_opening_register_id','bid_id']);
        });

        Schema::create('bid_opening_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_opening_register_id')->constrained('bid_opening_registers')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });

        /**
         * EVALUATION GOVERNANCE
         * - Committee members per evaluation
         * - Member scoring records per criterion (bid_criterion_scores already exists; we complement it)
         * - Financial scoring snapshot + formula results
         * - Final ranking + award decision
         */
        Schema::create('bid_evaluation_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_evaluation_id')->constrained('bid_evaluations')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name')->nullable();
            $table->string('role')->nullable(); // chair, secretary, evaluator
            $table->timestamps();

            $table->unique(['bid_evaluation_id','user_id']);
        });

        // Member-level score entries (so we can average / consensus later)
        Schema::create('bid_member_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();

            $table->foreignId('bid_evaluation_id')->constrained('bid_evaluations')->cascadeOnDelete();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
            $table->foreignId('rfq_evaluation_criterion_id')->constrained('rfq_evaluation_criteria')->cascadeOnDelete();
            $table->unsignedBigInteger('member_user_id')->nullable(); // committee member

            $table->decimal('score', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['bid_evaluation_id','bid_id','rfq_evaluation_criterion_id','member_user_id'], 'uniq_member_score');
        });

        // Financial evaluation computed output per bid (normalized scores, pass/fail, etc.)
        Schema::create('bid_financial_evaluations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_evaluation_id')->constrained('bid_evaluations')->cascadeOnDelete();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();

            $table->decimal('bid_amount', 18, 2)->nullable();
            $table->string('bid_currency')->nullable();
            $table->unsignedInteger('validity_days')->nullable();

            $table->decimal('financial_score', 8, 2)->nullable();
            $table->boolean('passed')->default(true);
            $table->json('details')->nullable(); // {min_price:..., method:..., formula:...}

            $table->timestamps();
            $table->unique(['bid_evaluation_id','bid_id']);
        });

        // Overall ranking snapshot
        Schema::create('bid_evaluation_rankings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_evaluation_id')->constrained('bid_evaluations')->cascadeOnDelete();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();

            $table->decimal('technical_score', 8, 2)->nullable();
            $table->decimal('financial_score', 8, 2)->nullable();
            $table->decimal('overall_score', 8, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->boolean('recommended')->default(false);

            $table->json('explain')->nullable(); // explanation snapshot
            $table->timestamps();
            $table->unique(['bid_evaluation_id','bid_id']);
        });

        // Award decision record (ERP-grade audit)
        Schema::create('rfq_awards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->foreignId('bid_id')->nullable()->constrained('bids')->nullOnDelete();

            $table->string('status')->default('draft'); // draft|recommended|approved|rejected|cancelled
            $table->text('award_reason')->nullable();
            $table->text('approval_notes')->nullable();
            $table->unsignedBigInteger('recommended_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('recommended_at')->nullable();
            $table->dateTime('approved_at')->nullable();

            $table->timestamps();
            $table->unique(['company_id','rfq_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_awards');
        Schema::dropIfExists('bid_evaluation_rankings');
        Schema::dropIfExists('bid_financial_evaluations');
        Schema::dropIfExists('bid_member_scores');
        Schema::dropIfExists('bid_evaluation_members');
        Schema::dropIfExists('bid_opening_documents');
        Schema::dropIfExists('bid_opening_lines');
        Schema::dropIfExists('bid_opening_committee_members');
        Schema::dropIfExists('bid_opening_registers');
    }
};