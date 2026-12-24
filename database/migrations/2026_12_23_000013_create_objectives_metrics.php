<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_objectives', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('title');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->string('status')->default('draft');
            $t->unsignedInteger('version')->default(1);
            $t->unsignedInteger('next_index')->default(0);
            $t->text('generation_error')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('client_users');
            $t->string('approved_by_name')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['client_module_id', 'request_key'], 'objective_request_unique');
            $t->index(['client_module_id', 'status']);
        });
        Schema::create('objective_periods', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('objective_id')->constrained('performance_objectives');
            $t->unsignedInteger('sequence');
            $t->foreignId('owner_user_id')->constrained('client_users');
            $t->string('owner_name');
            $t->date('due_date');
            $t->dateTime('due_at');
            $t->json('origin');
            $t->string('definition_hash', 64);
            $t->string('status')->default('open');
            $t->unsignedInteger('version')->default(1);
            $t->unsignedBigInteger('latest_measurement_id')->nullable();
            $t->unsignedBigInteger('approved_measurement_id')->nullable();
            $t->timestamps();
            $t->unique(['objective_id', 'sequence'], 'objective_period_unique');
            $t->index(['client_module_id', 'status', 'due_at'], 'objective_period_status');
        });
        Schema::create('objective_measurements', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('objective_id')->constrained('performance_objectives');
            $t->foreignId('period_id')->constrained('objective_periods');
            $t->unsignedInteger('number');
            $t->json('data');
            $t->string('content_hash', 64);
            $t->string('status')->default('in_review');
            $t->string('outcome');
            $t->foreignId('submitted_by')->constrained('client_users');
            $t->string('submitted_by_name');
            $t->foreignId('approved_by')->nullable()->constrained('client_users');
            $t->string('approved_by_name')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['period_id', 'number'], 'measurement_number_unique');
            $t->index(['client_module_id', 'status']);
        });
        Schema::table('objective_periods', function (Blueprint $t): void {
            $t->foreign('latest_measurement_id')->references('id')->on('objective_measurements');
            $t->foreign('approved_measurement_id')->references('id')->on('objective_measurements');
        });
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->foreignId('objective_period_id')->nullable()->unique()->constrained('objective_periods');
            $t->foreignId('objective_measurement_id')->nullable()->unique()->constrained('objective_measurements');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_tasks', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('objective_measurement_id');
            $t->dropConstrainedForeignId('objective_period_id');
        });
        Schema::table('objective_periods', function (Blueprint $t): void {
            $t->dropForeign(['latest_measurement_id']);
            $t->dropForeign(['approved_measurement_id']);
        });
        Schema::dropIfExists('objective_measurements');
        Schema::dropIfExists('objective_periods');
        Schema::dropIfExists('performance_objectives');
    }
};
