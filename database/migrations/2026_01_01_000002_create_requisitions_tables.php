<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('requisitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('number')->index(); // PR-YYYY-XXX
            $table->string('title');
            $table->string('department')->nullable();
            $table->date('required_date')->nullable();
            $table->string('priority')->default('normal'); // low, normal, high, urgent
            $table->string('status')->default('draft'); // draft, submitted, under_review, approved, rejected, converted
            $table->string('currency')->default('USD');
            $table->string('gl_account')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable(); // user_id from auth payload
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('requisition_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('item_code')->nullable();
            $table->string('item_name');
            $table->string('uom')->nullable();
            $table->decimal('quantity', 18, 4)->default(1);
            $table->decimal('unit_price', 18, 4)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);
            $table->text('specification')->nullable();
            $table->string('budget_line')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisition_items');
        Schema::dropIfExists('requisitions');
    }
};
