<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('management_reviews', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('title');
            $t->date('period_start');
            $t->date('period_end');
            $t->date('planned_on');
            $t->string('timezone', 64);
            $t->foreignId('chair_user_id')->constrained('client_users');
            $t->string('chair_name');
            $t->string('chair_role');
            $t->text('authority_basis');
            $t->json('snapshot');
            $t->json('data');
            $t->unsignedInteger('version')->default(1);
            $t->string('content_hash', 64);
            $t->string('status')->default('draft');
            $t->foreignId('approved_by')->nullable()->constrained('client_users');
            $t->string('approved_by_name')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key'], 'review_request_unique');
            $t->index(['client_module_id', 'status', 'planned_on'], 'review_programme_status');
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->foreignId('management_review_id')->nullable()->constrained('management_reviews');
            $t->unsignedSmallInteger('review_action_number')->nullable();
            $t->unique(['management_review_id', 'review_action_number'], 'review_task_unique');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropUnique('review_task_unique');
            $t->dropConstrainedForeignId('management_review_id');
            $t->dropColumn('review_action_number');
        });
        Schema::dropIfExists('management_reviews');
    }
};
