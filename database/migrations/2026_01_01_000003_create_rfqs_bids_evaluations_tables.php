<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('number')->index(); // RFQ-YYYY-XXX
            $table->foreignId('requisition_id')->nullable()->constrained('requisitions')->nullOnDelete();
            $table->string('title');
            $table->date('issue_date')->nullable();
            $table->date('closing_date')->nullable();
            $table->string('status')->default('draft'); // draft, published, closed, evaluated, awarded, cancelled
            $table->string('currency')->default('KES');
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rfq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('item_code')->nullable();
            $table->string('item_name');
            $table->string('uom')->nullable();
            $table->decimal('quantity', 18, 4)->default(1);
            $table->text('specification')->nullable();
            $table->timestamps();
        });

        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('status')->default('submitted'); // submitted, withdrawn, under_review, shortlisted, rejected, awarded
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->json('commercial')->nullable(); // delivery, payment terms etc.
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bid_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('item_name');
            $table->decimal('quantity', 18, 4)->default(1);
            $table->decimal('unit_price', 18, 4)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);
            $table->string('delivery_lead_time')->nullable();
            $table->timestamps();
        });

        Schema::create('bid_evaluations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->string('status')->default('in_progress'); // in_progress, completed
            $table->unsignedBigInteger('created_by')->nullable();
            $table->json('criteria')->nullable(); // weights
            $table->timestamps();
        });

        Schema::create('bid_evaluation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bid_evaluation_id')->constrained('bid_evaluations')->cascadeOnDelete();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
            $table->decimal('technical_score', 8, 2)->default(0);
            $table->decimal('commercial_score', 8, 2)->default(0);
            $table->decimal('overall_score', 8, 2)->default(0);
            $table->string('recommendation')->nullable(); // award, shortlist, reject
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bid_evaluation_lines');
        Schema::dropIfExists('bid_evaluations');
        Schema::dropIfExists('bid_items');
        Schema::dropIfExists('bids');
        Schema::dropIfExists('rfq_items');
        Schema::dropIfExists('rfqs');
    }
};
