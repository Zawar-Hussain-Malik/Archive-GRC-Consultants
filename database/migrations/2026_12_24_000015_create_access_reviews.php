<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_review_scopes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('status')->default('draft');
            $t->string('lifecycle')->default('active');
            $t->unsignedInteger('version')->default(1);
            $t->unsignedBigInteger('latest_revision_id')->nullable();
            $t->unsignedBigInteger('approved_revision_id')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key'], 'access_scope_request');
            $t->index(['client_module_id', 'lifecycle']);
        });
        Schema::create('access_scope_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('scope_id')->constrained('access_review_scopes');
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->text('reason');
            $t->foreignId('created_by')->constrained('client_users');
            $t->string('created_by_name');
            $t->foreignId('approved_by')->nullable()->constrained('client_users');
            $t->string('approved_by_name')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedInteger('next_index')->default(0);
            $t->text('generation_error')->nullable();
            $t->timestamps();
            $t->unique(['scope_id', 'number'], 'access_scope_revision');
        });
        Schema::table('access_review_scopes', function (Blueprint $t): void {
            $t->foreign('latest_revision_id')->references('id')->on('access_scope_revisions');
            $t->foreign('approved_revision_id')->references('id')->on('access_scope_revisions');
        });
        Schema::create('access_review_periods', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('scope_id')->constrained('access_review_scopes');
            $t->foreignId('revision_id')->constrained('access_scope_revisions');
            $t->string('revision_hash', 64);
            $t->unsignedInteger('sequence');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->string('owner_name');
            $t->date('due_date');
            $t->dateTime('due_at');
            $t->json('origin');
            $t->string('status')->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->unsignedBigInteger('latest_submission_id')->nullable();
            $t->unsignedBigInteger('approved_submission_id')->nullable();
            $t->json('draft')->nullable();
            $t->timestamps();
            $t->unique(['revision_id', 'sequence'], 'access_period_sequence');
            $t->index(['client_module_id', 'status', 'due_at'], 'access_period_status');
        });
        Schema::create('access_review_submissions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('scope_id')->constrained('access_review_scopes');
            $t->foreignId('period_id')->constrained('access_review_periods');
            $t->foreignId('revision_id')->constrained('access_scope_revisions');
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->string('status')->default('in_review');
            $t->foreignId('submitted_by')->constrained('client_users');
            $t->string('submitted_by_name');
            $t->string('decision')->nullable();
            $t->text('decision_basis')->nullable();
            $t->string('decision_hash', 64)->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('client_users');
            $t->string('approved_by_name')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['period_id', 'number'], 'access_submission_number');
            $t->index(['client_module_id', 'status']);
        });
        Schema::table('access_review_periods', function (Blueprint $t): void {
            $t->foreign('latest_submission_id')->references('id')->on('access_review_submissions');
            $t->foreign('approved_submission_id')->references('id')->on('access_review_submissions');
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->foreignId('access_review_period_id')->nullable()->unique()->constrained('access_review_periods');
            $t->foreignId('access_review_submission_id')->nullable()->constrained('access_review_submissions');
            $t->unsignedSmallInteger('access_action_number')->nullable();
            $t->unique(['access_review_submission_id', 'access_action_number'], 'access_review_action_unique');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropForeign(['access_review_submission_id']);
            $t->dropForeign(['access_review_period_id']);
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropUnique('access_review_action_unique');
            $t->dropUnique(['access_review_period_id']);
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropColumn(['access_review_submission_id', 'access_review_period_id', 'access_action_number']);
        });
        Schema::table('access_review_periods', function (Blueprint $t): void {
            $t->dropForeign(['latest_submission_id']);
            $t->dropForeign(['approved_submission_id']);
        });
        Schema::dropIfExists('access_review_submissions');
        Schema::dropIfExists('access_review_periods');
        Schema::table('access_review_scopes', function (Blueprint $t): void {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_revision_id']);
        });
        Schema::dropIfExists('access_scope_revisions');
        Schema::dropIfExists('access_review_scopes');
    }
};
