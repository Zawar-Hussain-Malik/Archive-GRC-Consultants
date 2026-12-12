<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_generation_runs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->uuid('request_key');
            $t->string('input_hash', 64);
            $t->foreignId('company_revision_id')->constrained('company_profile_revisions');
            $t->foreignId('activation_id')->constrained('module_activations');
            $t->string('engine')->default('local-original-templates-v1');
            $t->json('templates');
            $t->json('settings');
            $t->foreignId('created_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('created_by_name');
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key']);
        });
        Schema::create('programme_documents', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->string('template_code');
            $t->string('title');
            $t->string('status')->default('draft');
            $t->unsignedInteger('version')->default(0);
            $t->unsignedBigInteger('latest_revision_id')->nullable();
            $t->unsignedBigInteger('approved_revision_id')->nullable();
            $t->timestamp('review_due_at')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'template_code']);
        });
        Schema::create('programme_document_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained('programme_documents')->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->longText('body');
            $t->string('content_hash', 64);
            $t->string('template_code');
            $t->string('template_release');
            $t->json('settings');
            $t->foreignId('company_revision_id')->constrained('company_profile_revisions');
            $t->foreignId('activation_id')->constrained('module_activations');
            $t->foreignId('generation_run_id')->constrained('document_generation_runs');
            $t->foreignId('created_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('created_by_name');
            $t->timestamps();
            $t->unique(['document_id', 'number']);
        });
        Schema::table('programme_documents', function (Blueprint $t): void {
            $t->foreign('latest_revision_id')->references('id')->on('programme_document_revisions')->nullOnDelete();
            $t->foreign('approved_revision_id')->references('id')->on('programme_document_revisions')->nullOnDelete();
        });
        Schema::create('programme_document_approvals', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained('programme_documents')->cascadeOnDelete();
            $t->foreignId('revision_id')->unique()->constrained('programme_document_revisions')->cascadeOnDelete();
            $t->string('content_hash', 64);
            $t->foreignId('approved_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('approved_by_name');
            $t->timestamp('approved_at');
            $t->timestamps();
        });
        Schema::create('programme_document_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained('programme_documents')->cascadeOnDelete();
            $t->foreignId('revision_id')->constrained('programme_document_revisions')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('actor_name');
            $t->string('action');
            $t->text('reason');
            $t->json('changes');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_document_events');
        Schema::dropIfExists('programme_document_approvals');
        Schema::table('programme_documents', function (Blueprint $t): void {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_revision_id']);
        });
        Schema::dropIfExists('programme_document_revisions');
        Schema::dropIfExists('programme_documents');
        Schema::dropIfExists('document_generation_runs');
    }
};
