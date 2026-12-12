<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engagements', function (Blueprint $table): void {
            $table->string('current_stage')->default('discovery')->index()->after('status');
            $table->text('client_summary')->nullable()->after('notes');
            $table->text('client_next_action')->nullable()->after('next_action');
            $table->timestamp('closed_at')->nullable()->after('completed_at');
        });

        Schema::create('engagement_milestones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('engagement_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('not_started')->index();
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('client_visible')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('engagement_deliverables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('engagement_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category')->default('other')->index();
            $table->text('description')->nullable();
            $table->string('status')->default('planned')->index();
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('client_visible')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_deliverables');
        Schema::dropIfExists('engagement_milestones');

        Schema::table('engagements', function (Blueprint $table): void {
            $table->dropColumn(['current_stage', 'client_summary', 'client_next_action', 'closed_at']);
        });
    }
};
