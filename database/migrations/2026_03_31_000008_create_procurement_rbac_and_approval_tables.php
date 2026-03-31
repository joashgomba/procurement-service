<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('procurement_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('code')->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::create('procurement_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('module')->index();
            $table->string('action')->index();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('procurement_role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('procurement_roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('procurement_permissions')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['role_id', 'permission_id']);
        });

        Schema::create('procurement_user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->foreignId('role_id')->constrained('procurement_roles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'role_id']);
        });

        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('module')->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->json('conditions')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
            $table->unsignedInteger('step_order');
            $table->string('approval_type')->default('role'); // role, user
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->decimal('min_amount', 18, 2)->nullable();
            $table->decimal('max_amount', 18, 2)->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('module')->index();
            $table->unsignedBigInteger('record_id')->index();
            $table->string('record_number')->nullable()->index();
            $table->foreignId('workflow_id')->nullable()->constrained('approval_workflows')->nullOnDelete();
            $table->unsignedBigInteger('requested_by')->nullable()->index();
            $table->unsignedBigInteger('current_step_id')->nullable()->index();
            $table->string('status')->default('draft')->index(); // draft, pending, approved, rejected, cancelled
            $table->decimal('amount', 18, 2)->default(0);
            $table->json('snapshot')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['module', 'record_id']);
        });

        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained('approval_requests')->cascadeOnDelete();
            $table->unsignedBigInteger('step_id')->nullable()->index();
            $table->unsignedBigInteger('acted_by')->nullable()->index();
            $table->string('action')->index(); // submitted, approved, rejected, cancelled, reassigned
            $table->text('comments')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_workflow_steps');
        Schema::dropIfExists('approval_workflows');
        Schema::dropIfExists('procurement_user_roles');
        Schema::dropIfExists('procurement_role_permissions');
        Schema::dropIfExists('procurement_permissions');
        Schema::dropIfExists('procurement_roles');
    }
};