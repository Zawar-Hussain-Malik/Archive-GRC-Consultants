<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evidence_policies', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedInteger('retention_days');
            $t->text('reason');
            $t->foreignId('selected_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('evidence_items', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('status')->default('draft');
            $t->unsignedInteger('version')->default(0);
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->boolean('on_hold')->default(false);
            $t->unsignedBigInteger('latest_revision_id')->nullable();
            $t->unsignedBigInteger('approved_revision_id')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key']);
        });
        Schema::create('evidence_artifacts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('evidence_item_id')->constrained('evidence_items')->cascadeOnDelete();
            $t->string('stored_path');
            $t->string('original_name');
            $t->string('mime_type');
            $t->unsignedBigInteger('size_bytes');
            $t->string('sha256', 64);
            $t->string('scan_status');
            $t->text('scan_message');
            $t->timestamp('scanned_at');
            $t->unsignedInteger('retention_days');
            $t->text('retention_reason');
            $t->timestamp('expires_at')->index();
            $t->timestamp('disposed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('evidence_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('evidence_item_id')->constrained('evidence_items')->cascadeOnDelete();
            $t->foreignId('artifact_id')->constrained('evidence_artifacts');
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->text('change_reason');
            $t->foreignId('created_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('created_by_name');
            $t->timestamps();
            $t->unique(['evidence_item_id', 'number']);
        });
        Schema::create('evidence_links', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('revision_id')->constrained('evidence_revisions')->cascadeOnDelete();
            $t->foreignId('record_id')->nullable()->constrained('isms_records');
            $t->foreignId('record_revision_id')->nullable()->constrained('isms_revisions');
            $t->foreignId('entry_id')->nullable()->constrained('soa_entries');
            $t->unsignedInteger('entry_version')->nullable();
            $t->string('target_hash', 64);
            $t->json('snapshot');
            $t->timestamps();
            $t->index(['record_id', 'revision_id']);
            $t->index(['entry_id', 'revision_id']);
        });
        Schema::create('evidence_decisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('revision_id')->constrained('evidence_revisions')->cascadeOnDelete();
            $t->string('decision');
            $t->foreignId('actor_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('actor_name');
            $t->text('reason');
            $t->string('content_hash', 64);
            $t->timestamps();
        });
        Schema::table('evidence_items', function (Blueprint $t): void {
            $t->foreign('latest_revision_id')->references('id')->on('evidence_revisions');
            $t->foreign('approved_revision_id')->references('id')->on('evidence_revisions');
        });
    }

    public function down(): void
    {
        Schema::table('evidence_items', function (Blueprint $t): void {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_revision_id']);
        });
        foreach (['evidence_decisions', 'evidence_links', 'evidence_revisions', 'evidence_artifacts', 'evidence_items', 'evidence_policies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
