<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ----------------------------
        // RFQ enhancements
        // ----------------------------
        Schema::table('rfqs', function (Blueprint $table) {
            if (!Schema::hasColumn('rfqs', 'instructions_to_bidders')) {
                $table->longText('instructions_to_bidders')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('rfqs', 'submission_requirements')) {
                $table->longText('submission_requirements')->nullable()->after('instructions_to_bidders');
            }
            if (!Schema::hasColumn('rfqs', 'technical_weight')) {
                $table->decimal('technical_weight', 5, 2)->default(70)->after('currency');
            }
            if (!Schema::hasColumn('rfqs', 'financial_weight')) {
                $table->decimal('financial_weight', 5, 2)->default(30)->after('technical_weight');
            }
            if (!Schema::hasColumn('rfqs', 'evaluation_mode')) {
                // weighted_sum | pass_fail | qcbs etc.
                $table->string('evaluation_mode')->default('weighted_sum')->after('financial_weight');
            }
            if (!Schema::hasColumn('rfqs', 'scoring_formula')) {
                // JSON definition for formula (e.g. normalize min price etc.)
                $table->json('scoring_formula')->nullable()->after('evaluation_mode');
            }
        });

        // RFQ attachments (RFP/RFQ docs, addendums, etc.)
        Schema::create('rfq_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->string('type')->default('rfq_document'); // rfq_document|rfp|addendum|other
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('file_path'); // storage path
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });

        // Evaluation criteria (dynamic)
        Schema::create('rfq_evaluation_criteria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->string('category')->default('technical'); // technical|financial
            $table->string('criterion');
            $table->decimal('max_marks', 8, 2)->default(0);
            $table->decimal('weight', 8, 2)->nullable(); // optional per-criterion weighting
            $table->text('guideline')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        // Bidder questions (dynamic)
        Schema::create('rfq_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->string('type')->default('text'); // text|yes_no|file
            $table->string('question');
            $table->boolean('required')->default(false);
            $table->text('help_text')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        // ----------------------------
        // Bid enhancements
        // ----------------------------
        Schema::table('bids', function (Blueprint $table) {
            if (!Schema::hasColumn('bids', 'bid_amount')) {
                $table->decimal('bid_amount', 18, 2)->nullable()->after('total_amount');
            }
            if (!Schema::hasColumn('bids', 'bid_currency')) {
                $table->string('bid_currency')->nullable()->after('bid_amount');
            }
            if (!Schema::hasColumn('bids', 'validity_days')) {
                $table->unsignedInteger('validity_days')->nullable()->after('bid_currency');
            }
            if (!Schema::hasColumn('bids', 'financial_proposal_path')) {
                $table->string('financial_proposal_path')->nullable()->after('validity_days');
            }
            if (!Schema::hasColumn('bids', 'technical_proposal_path')) {
                $table->string('technical_proposal_path')->nullable()->after('financial_proposal_path');
            }
        });

        // Bid documents (certificates, references, etc.)
        Schema::create('bid_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
            $table->string('type')->default('required_doc'); // financial_proposal|technical_proposal|required_doc|other
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });

        // Answers to RFQ questions (text/yes-no/file)
        Schema::create('bid_question_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
            $table->foreignId('rfq_question_id')->constrained('rfq_questions')->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->boolean('answer_bool')->nullable();
            $table->string('answer_file_path')->nullable();
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();

            $table->unique(['bid_id', 'rfq_question_id']);
        });

        // Optional: store criterion scores per bid per evaluation run
        Schema::create('bid_criterion_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_evaluation_id')->constrained('bid_evaluations')->cascadeOnDelete();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
            $table->foreignId('rfq_evaluation_criterion_id')->constrained('rfq_evaluation_criteria')->cascadeOnDelete();
            $table->decimal('score', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['bid_evaluation_id','bid_id','rfq_evaluation_criterion_id'], 'uniq_eval_bid_crit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bid_criterion_scores');
        Schema::dropIfExists('bid_question_answers');
        Schema::dropIfExists('bid_documents');
        Schema::table('bids', function (Blueprint $table) {
            foreach (['technical_proposal_path','financial_proposal_path','validity_days','bid_currency','bid_amount'] as $c) {
                if (Schema::hasColumn('bids', $c)) $table->dropColumn($c);
            }
        });

        Schema::dropIfExists('rfq_questions');
        Schema::dropIfExists('rfq_evaluation_criteria');
        Schema::dropIfExists('rfq_documents');

        Schema::table('rfqs', function (Blueprint $table) {
            foreach ([
                'scoring_formula','evaluation_mode','financial_weight','technical_weight',
                'submission_requirements','instructions_to_bidders'
            ] as $c) {
                if (Schema::hasColumn('rfqs', $c)) $table->dropColumn($c);
            }
        });
    }
};