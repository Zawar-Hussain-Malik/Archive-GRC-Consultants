<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_requirements', function (Blueprint $t): void {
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
            $t->unique(['client_module_id', 'request_key'], 'learning_request_unique');
            $t->index(['client_module_id', 'lifecycle']);
        });
        Schema::create('learning_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requirement_id')->constrained('learning_requirements');
            $t->unsignedInteger('number');
            $t->json('data');
            $t->foreignId('company_revision_id')->constrained('company_profile_revisions');
            $t->foreignId('activation_id')->constrained('module_activations');
            $t->foreignId('document_id')->nullable()->constrained('programme_documents');
            $t->foreignId('document_revision_id')->nullable()->constrained('programme_document_revisions');
            $t->string('document_hash', 64)->nullable();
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
            $t->unique(['requirement_id', 'number'], 'learning_revision_number');
        });
        Schema::table('learning_requirements', function (Blueprint $t): void {
            $t->foreign('latest_revision_id')->references('id')->on('learning_revisions');
            $t->foreign('approved_revision_id')->references('id')->on('learning_revisions');
        });
        Schema::create('learning_periods', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requirement_id')->constrained('learning_requirements');
            $t->foreignId('revision_id')->constrained('learning_revisions');
            $t->string('revision_hash', 64);
            $t->unsignedInteger('sequence');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->string('owner_name');
            $t->text('assessor_basis')->nullable();
            $t->date('due_date');
            $t->dateTime('due_at');
            $t->json('origin');
            $t->string('status')->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->unsignedBigInteger('latest_submission_id')->nullable();
            $t->unsignedBigInteger('approved_submission_id')->nullable();
            $t->json('draft')->nullable();
            $t->timestamps();
            $t->unique(['revision_id', 'sequence'], 'learning_period_sequence');
            $t->index(['client_module_id', 'status', 'due_at'], 'learning_period_status');
        });
        Schema::create('learning_submissions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requirement_id')->constrained('learning_requirements');
            $t->foreignId('period_id')->constrained('learning_periods');
            $t->foreignId('revision_id')->constrained('learning_revisions');
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->string('status')->default('in_review');
            $t->foreignId('submitted_by')->constrained('client_users');
            $t->string('submitted_by_name');
            $t->string('decision')->nullable();
            $t->text('decision_basis')->nullable();
            $t->string('decision_hash', 64)->nullable();
            $t->json('acknowledgement')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('client_users');
            $t->string('approved_by_name')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['period_id', 'number'], 'learning_submission_number');
            $t->index(['client_module_id', 'status']);
        });
        Schema::create('learning_acknowledgements', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->foreignId('period_id')->unique()->constrained('learning_periods');
            $t->foreignId('revision_id')->constrained('learning_revisions');
            $t->foreignId('participant_user_id')->constrained('client_users');
            $t->string('participant_name');
            $t->foreignId('document_id')->constrained('programme_documents');
            $t->foreignId('document_revision_id')->constrained('programme_document_revisions');
            $t->string('document_hash', 64);
            $t->string('requirement_hash', 64);
            $t->text('statement');
            $t->string('content_hash', 64);
            $t->dateTime('acknowledged_at');
            $t->timestamps();
        });
        Schema::table('learning_periods', function (Blueprint $t): void {
            $t->foreign('latest_submission_id')->references('id')->on('learning_submissions');
            $t->foreign('approved_submission_id')->references('id')->on('learning_submissions');
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->foreignId('learning_period_id')->nullable()->unique()->constrained('learning_periods');
            $t->foreignId('learning_submission_id')->nullable()->unique()->constrained('learning_submissions');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropForeign(['learning_period_id']);
            $t->dropForeign(['learning_submission_id']);
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropUnique(['learning_period_id']);
            $t->dropUnique(['learning_submission_id']);
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropColumn(['learning_period_id', 'learning_submission_id']);
        });
        Schema::dropIfExists('learning_acknowledgements');
        Schema::table('learning_periods', function (Blueprint $t): void {
            $t->dropForeign(['latest_submission_id']);
            $t->dropForeign(['approved_submission_id']);
        });
        Schema::dropIfExists('learning_submissions');
        Schema::dropIfExists('learning_periods');
        Schema::table('learning_requirements', function (Blueprint $t): void {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_revision_id']);
        });
        Schema::dropIfExists('learning_revisions');
        Schema::dropIfExists('learning_requirements');
    }
};
