<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_schedules', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('instructions');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->string('owner_name');
            $t->string('cadence');
            $t->unsignedInteger('interval');
            $t->date('anchor_date');
            $t->string('timezone', 64);
            $t->unsignedSmallInteger('remind_days_before');
            $t->string('status')->default('active');
            $t->unsignedInteger('next_index')->default(0);
            $t->unsignedInteger('version')->default(0);
            $t->unsignedBigInteger('current_revision_id')->nullable();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key']);
        });
        Schema::create('task_schedule_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('schedule_id')->constrained('task_schedules')->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->text('reason');
            $t->foreignId('actor_id')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('actor_name');
            $t->timestamps();
            $t->unique(['schedule_id', 'number']);
        });
        Schema::table('task_schedules', function (Blueprint $t): void {
            $t->foreign('current_revision_id')->references('id')->on('task_schedule_revisions');
        });
        Schema::create('compliance_tasks', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('schedule_id')->nullable()->constrained('task_schedules');
            $t->foreignId('schedule_revision_id')->nullable()->constrained('task_schedule_revisions');
            $t->unsignedInteger('sequence')->nullable();
            $t->foreignId('evidence_item_id')->nullable()->constrained('evidence_items');
            $t->foreignId('evidence_revision_id')->nullable()->constrained('evidence_revisions');
            $t->string('title');
            $t->text('instructions');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->string('owner_name');
            $t->date('due_date');
            $t->dateTime('due_at');
            $t->string('timezone', 64);
            $t->unsignedSmallInteger('remind_days_before');
            $t->string('status')->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->json('origin');
            $t->json('submission')->nullable();
            $t->string('submission_hash', 64)->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['schedule_id', 'sequence']);
            $t->unique('evidence_revision_id');
            $t->index(['client_module_id', 'status', 'due_at']);
        });
        Schema::table('portal_notifications', function (Blueprint $t): void {
            $t->foreignId('client_module_id')->nullable()->constrained()->cascadeOnDelete();
        });
        Schema::create('compliance_task_reminders', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('task_id')->constrained('compliance_tasks')->cascadeOnDelete();
            $t->foreignId('client_user_id')->constrained()->cascadeOnDelete();
            $t->string('dedupe_key', 64)->unique();
            $t->date('notice_date');
            $t->string('stage');
            $t->foreignId('portal_notification_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_task_reminders');
        Schema::table('portal_notifications', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('client_module_id');
        });
        Schema::dropIfExists('compliance_tasks');
        Schema::table('task_schedules', function (Blueprint $t): void {
            $t->dropForeign(['current_revision_id']);
        });
        Schema::dropIfExists('task_schedule_revisions');
        Schema::dropIfExists('task_schedules');
    }
};
