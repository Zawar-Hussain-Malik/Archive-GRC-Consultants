<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operational_cases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->string('kind', 20);
            $t->string('title');
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('status', 30)->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->string('owner_name');
            $t->foreignId('authority_user_id')->constrained('client_users');
            $t->string('authority_name');
            $t->string('authority_role');
            $t->text('authority_basis');
            $t->string('timezone', 100);
            $t->date('due_date');
            $t->dateTime('expires_at')->nullable();
            $t->unsignedBigInteger('latest_revision_id')->nullable();
            $t->unsignedBigInteger('approved_request_id')->nullable();
            $t->unsignedBigInteger('closed_revision_id')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key'], 'ops_request_key');
            $t->index(['client_module_id', 'kind', 'status'], 'ops_kind_status');
        });
        Schema::create('operational_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->foreignId('case_id')->constrained('operational_cases');
            $t->unsignedInteger('number');
            $t->string('phase', 20);
            $t->json('data');
            $t->string('content_hash', 64);
            $t->foreignId('company_revision_id')->constrained('company_profile_revisions');
            $t->foreignId('activation_id')->constrained('module_activations');
            $t->foreignId('risk_id')->nullable()->constrained('isms_records');
            $t->foreignId('risk_revision_id')->nullable()->constrained('isms_revisions');
            $t->string('risk_hash', 64)->nullable();
            $t->foreignId('actor_id')->constrained('client_users');
            $t->string('actor_name');
            $t->text('reason');
            $t->timestamps();
            $t->unique(['case_id', 'number'], 'ops_revision_number');
        });
        Schema::table('operational_cases', function (Blueprint $t) {
            $t->foreign('latest_revision_id')->references('id')->on('operational_revisions');
            $t->foreign('approved_request_id')->references('id')->on('operational_revisions');
            $t->foreign('closed_revision_id')->references('id')->on('operational_revisions');
        });
        Schema::create('operational_decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->foreignId('case_id')->constrained('operational_cases');
            $t->foreignId('revision_id')->constrained('operational_revisions');
            $t->string('action', 30);
            $t->json('data');
            $t->string('content_hash', 64);
            $t->foreignId('actor_id')->constrained('client_users');
            $t->string('actor_name');
            $t->timestamps();
        });
        Schema::table('compliance_tasks', function (Blueprint $t) {
            $t->foreignId('operational_case_id')->nullable()->constrained('operational_cases');
            $t->unique('operational_case_id', 'ops_case_task');
            $t->foreignId('operational_revision_id')->nullable()->constrained('operational_revisions');
            $t->unique('operational_revision_id', 'ops_result_task');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_tasks', function (Blueprint $t) {
            $t->dropForeign(['operational_case_id']);
            $t->dropForeign(['operational_revision_id']);
        });
        Schema::table('compliance_tasks', function (Blueprint $t) {
            $t->dropUnique('ops_case_task');
            $t->dropUnique('ops_result_task');
        });
        Schema::table('compliance_tasks', fn (Blueprint $t) => $t->dropColumn(['operational_case_id', 'operational_revision_id']));
        Schema::dropIfExists('operational_decisions');
        Schema::table('operational_cases', function (Blueprint $t) {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_request_id']);
            $t->dropForeign(['closed_revision_id']);
        });
        Schema::dropIfExists('operational_revisions');
        Schema::dropIfExists('operational_cases');
    }
};
