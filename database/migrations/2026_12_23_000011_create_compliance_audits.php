<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_audit_runs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('title');
            $t->text('scope');
            $t->text('criteria');
            $t->date('planned_on');
            $t->foreignId('auditor_user_id')->constrained('client_users');
            $t->foreignId('auditee_user_id')->constrained('client_users');
            $t->string('auditor_name');
            $t->string('auditee_name');
            $t->text('independence_basis');
            $t->json('sources');
            $t->string('status')->default('planned');
            $t->unsignedInteger('version')->default(1);
            $t->json('report')->nullable();
            $t->string('content_hash', 64)->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key'], 'audit_request_unique');
            $t->index(['client_module_id', 'status', 'planned_on'], 'audit_programme_status');
        });
        Schema::create('compliance_findings', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('audit_id')->nullable()->constrained('compliance_audit_runs');
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('title');
            $t->text('requirement');
            $t->text('observation');
            $t->text('evidence_reference');
            $t->text('source_reference');
            $t->string('severity');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->string('owner_name');
            $t->date('due_date');
            $t->string('status')->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->json('submission')->nullable();
            $t->string('content_hash', 64)->nullable();
            $t->json('verification')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key'], 'finding_request_unique');
            $t->index(['client_module_id', 'status', 'due_date'], 'finding_programme_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_findings');
        Schema::dropIfExists('compliance_audit_runs');
    }
};
