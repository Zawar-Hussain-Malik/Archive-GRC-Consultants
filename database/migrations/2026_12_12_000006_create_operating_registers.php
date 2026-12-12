<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_methods', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->foreignId('document_revision_id')->constrained('programme_document_revisions');
            $t->string('document_hash', 64);
            $t->string('content_hash', 64);
            $t->unsignedTinyInteger('low_max');
            $t->unsignedTinyInteger('medium_max');
            $t->unsignedInteger('review_months');
            $t->foreignId('acceptance_authority_user_id')->constrained('client_users');
            $t->foreignId('approved_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('approved_by_name');
            $t->timestamp('approved_at');
            $t->timestamps();
            $t->unique(['client_module_id', 'number']);
        });
        Schema::create('isms_records', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->string('kind');
            $t->string('title');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->foreignId('parent_id')->nullable()->constrained('isms_records');
            $t->foreignId('related_record_id')->nullable()->constrained('isms_records');
            $t->foreignId('method_id')->nullable()->constrained('risk_methods');
            $t->json('data');
            $t->string('status')->default('draft');
            $t->unsignedInteger('version')->default(0);
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->unsignedBigInteger('latest_revision_id')->nullable();
            $t->unsignedBigInteger('approved_revision_id')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'kind', 'request_key']);
        });
        Schema::create('isms_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('record_id')->constrained('isms_records')->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->foreignId('created_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('created_by_name');
            $t->timestamps();
            $t->unique(['record_id', 'number']);
        });
        Schema::table('isms_records', function (Blueprint $t): void {
            $t->foreign('latest_revision_id')->references('id')->on('isms_revisions');
            $t->foreign('approved_revision_id')->references('id')->on('isms_revisions');
        });
        Schema::create('isms_record_links', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('revision_id')->constrained('isms_revisions')->cascadeOnDelete();
            $t->foreignId('target_record_id')->constrained('isms_records');
            $t->foreignId('target_revision_id')->constrained('isms_revisions');
            $t->string('relation');
        });
        Schema::create('isms_decisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('revision_id')->unique()->constrained('isms_revisions');
            $t->foreignId('approved_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('approved_by_name');
            $t->string('content_hash', 64);
            $t->timestamp('approved_at');
            $t->timestamps();
        });
        Schema::create('treatment_updates', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('record_id')->constrained('isms_records');
            $t->foreignId('revision_id')->constrained('isms_revisions');
            $t->string('execution_state');
            $t->text('evidence_reference')->nullable();
            $t->date('observed_at');
            $t->text('notes');
            $t->foreignId('actor_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('actor_name');
            $t->timestamps();
        });
        Schema::create('risk_acceptances', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('risk_id')->constrained('isms_records');
            $t->foreignId('risk_revision_id')->constrained('isms_revisions');
            $t->foreignId('observation_revision_id')->nullable()->constrained('isms_revisions');
            $t->foreignId('method_id')->constrained('risk_methods');
            $t->foreignId('owner_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('owner_name');
            $t->foreignId('authority_id')->constrained('client_users');
            $t->text('reason');
            $t->date('expires_at');
            $t->timestamps();
        });
        Schema::create('risk_acceptance_decisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('acceptance_id')->unique()->constrained('risk_acceptances');
            $t->string('decision');
            $t->foreignId('actor_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('actor_name');
            $t->text('reason');
            $t->timestamps();
        });
        Schema::create('soa_workspaces', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version')->default(0);
            $t->string('status')->default('draft');
            $t->unsignedBigInteger('latest_revision_id')->nullable();
            $t->unsignedBigInteger('approved_revision_id')->nullable();
            $t->timestamps();
        });
        Schema::create('soa_entries', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('workspace_id')->constrained('soa_workspaces')->cascadeOnDelete();
            $t->string('control_key');
            $t->string('theme');
            $t->text('description');
            $t->boolean('is_custom')->default(false);
            $t->unsignedInteger('version')->default(0);
            $t->string('applicability')->default('undecided');
            $t->text('justification')->nullable();
            $t->text('basis')->nullable();
            $t->text('scope')->nullable();
            $t->foreignId('owner_user_id')->nullable()->constrained('client_users');
            $t->string('implementation_state')->default('not_started');
            $t->text('implementation_description')->nullable();
            $t->text('evidence_requirements')->nullable();
            $t->text('evidence_reference')->nullable();
            $t->date('evidence_date')->nullable();
            $t->date('evidence_review_due')->nullable();
            $t->json('links');
            $t->string('content_hash', 64);
            $t->timestamps();
            $t->unique(['workspace_id', 'control_key']);
        });
        Schema::create('soa_entry_reviews', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('entry_id')->constrained('soa_entries');
            $t->unsignedInteger('entry_version');
            $t->string('content_hash', 64);
            $t->string('decision');
            $t->foreignId('actor_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('actor_name');
            $t->timestamps();
            $t->unique(['entry_id', 'entry_version']);
        });
        Schema::create('soa_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('workspace_id')->constrained('soa_workspaces');
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->foreignId('created_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('created_by_name');
            $t->timestamps();
            $t->unique(['workspace_id', 'number']);
        });
        Schema::table('soa_workspaces', function (Blueprint $t): void {
            $t->foreign('latest_revision_id')->references('id')->on('soa_revisions');
            $t->foreign('approved_revision_id')->references('id')->on('soa_revisions');
        });
        Schema::create('soa_approvals', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('revision_id')->unique()->constrained('soa_revisions');
            $t->string('content_hash', 64);
            $t->foreignId('approved_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('approved_by_name');
            $t->timestamps();
        });
        Schema::create('isms_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->string('subject_type');
            $t->unsignedBigInteger('subject_id');
            $t->string('action');
            $t->foreignId('actor_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('actor_name');
            $t->text('reason');
            $t->json('metadata');
            $t->timestamps();
            $t->index(['client_module_id', 'subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('isms_events');
        Schema::dropIfExists('soa_approvals');
        Schema::table('soa_workspaces', function (Blueprint $t): void {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_revision_id']);
        });
        foreach (['soa_revisions', 'soa_entry_reviews', 'soa_entries', 'soa_workspaces', 'risk_acceptance_decisions', 'risk_acceptances', 'treatment_updates', 'isms_decisions', 'isms_record_links'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('isms_records', function (Blueprint $t): void {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_revision_id']);
        });
        Schema::dropIfExists('isms_revisions');
        Schema::dropIfExists('isms_records');
        Schema::dropIfExists('risk_methods');
    }
};
