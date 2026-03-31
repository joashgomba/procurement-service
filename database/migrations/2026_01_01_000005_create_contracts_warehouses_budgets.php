<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('number')->index(); // CTR-YYYY-XXX
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('title');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('contract_value', 18, 2)->default(0);
            $table->string('currency')->default('KES');
            $table->string('status')->default('active'); // draft, active, expired, terminated
            $table->text('summary')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('code')->index();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('manager')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('fiscal_year')->index();
            $table->string('budget_line')->index();
            $table->string('department')->nullable();
            $table->decimal('allocated', 18, 2)->default(0);
            $table->decimal('committed', 18, 2)->default(0);
            $table->decimal('spent', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('contracts');
    }
};
