<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_packs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->string('title');
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('status')->default('draft');
            $t->unsignedInteger('version')->default(1);
            $t->unsignedBigInteger('latest_revision_id')->nullable();
            $t->unsignedBigInteger('approved_revision_id')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key'], 'pack_request_key');
        });
        Schema::create('audit_pack_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pack_id')->constrained('audit_packs');
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->foreignId('actor_id')->constrained('client_users');
            $t->string('actor_name');
            $t->text('reason');
            $t->timestamps();
            $t->unique(['pack_id', 'number'], 'pack_revision_number');
        });
        Schema::table('audit_packs', function (Blueprint $t) {
            $t->foreign('latest_revision_id')->references('id')->on('audit_pack_revisions');
            $t->foreign('approved_revision_id')->references('id')->on('audit_pack_revisions');
        });
        Schema::create('audit_pack_decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pack_id')->constrained('audit_packs');
            $t->foreignId('revision_id')->constrained('audit_pack_revisions');
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->string('action');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->foreignId('actor_id')->constrained('client_users');
            $t->string('actor_name');
            $t->timestamps();
        });
        Schema::create('audit_pack_shares', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pack_id')->constrained('audit_packs');
            $t->foreignId('revision_id')->constrained('audit_pack_revisions');
            $t->foreignId('client_id')->constrained();
            $t->foreignId('client_module_id')->constrained();
            $t->foreignId('recipient_id')->constrained('client_users');
            $t->foreignId('granted_by')->constrained('client_users');
            $t->string('granted_by_name');
            $t->text('reason');
            $t->string('revision_hash', 64);
            $t->dateTime('expires_at');
            $t->dateTime('revoked_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['recipient_id', 'expires_at'], 'pack_recipient_expiry');
        });
    }

    public function down(): void
    {
        if (DB::table('client_users')->where('role', 'auditor')->exists()) {
            throw new RuntimeException('Explicitly migrate auditor-only accounts before removing pack support; older code must not treat them as ordinary workspace accounts.');
        }
        Schema::dropIfExists('audit_pack_shares');
        Schema::dropIfExists('audit_pack_decisions');
        Schema::table('audit_packs', function (Blueprint $t) {
            $t->dropForeign(['latest_revision_id']);
            $t->dropForeign(['approved_revision_id']);
        });
        Schema::dropIfExists('audit_pack_revisions');
        Schema::dropIfExists('audit_packs');
    }
};
