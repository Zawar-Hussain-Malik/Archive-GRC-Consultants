<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_modules', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('edition');
            $table->string('release');
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
        DB::table('compliance_modules')->insert(['code' => 'iso27001', 'name' => 'ISO 27001', 'edition' => 'ISO/IEC 27001:2022 · Amendment 1:2024', 'release' => '1.0', 'is_available' => true, 'created_at' => now(), 'updated_at' => now()]);

        Schema::create('client_staff_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['client_id', 'user_id']);
        });
        Schema::create('company_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('draft');
            $table->unsignedInteger('version')->default(0);
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->timestamps();
        });
        Schema::create('company_profile_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->json('data');
            $table->string('content_hash', 64);
            $table->foreignId('approved_by_client_user_id')->nullable()->constrained('client_users')->nullOnDelete();
            $table->string('approved_by_name');
            $table->timestamp('approved_at');
            $table->timestamps();
            $table->unique(['company_profile_id', 'number']);
        });
        Schema::table('company_profiles', function (Blueprint $table): void {
            $table->foreign('current_revision_id')->references('id')->on('company_profile_revisions')->nullOnDelete();
        });
        Schema::create('client_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('compliance_module_id')->constrained()->restrictOnDelete();
            $table->string('module_release');
            $table->string('access_status')->default('granted');
            $table->string('onboarding_status')->default('not_started');
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('granted_at')->nullable();
            $table->json('draft')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->foreignId('submitted_profile_revision_id')->nullable()->constrained('company_profile_revisions')->restrictOnDelete();
            $table->string('submitted_hash', 64)->nullable();
            $table->unsignedBigInteger('current_activation_id')->nullable();
            $table->timestamps();
            $table->unique(['client_id', 'compliance_module_id']);
        });
        Schema::create('client_module_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->timestamps();
            $table->unique(['client_module_id', 'client_user_id']);
        });
        Schema::create('module_activations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('company_profile_revision_id')->constrained()->restrictOnDelete();
            $table->json('context');
            $table->string('content_hash', 64);
            $table->foreignId('approved_by_client_user_id')->nullable()->constrained('client_users')->nullOnDelete();
            $table->string('approved_by_name');
            $table->timestamp('approved_at');
            $table->timestamps();
            $table->unique(['client_module_id', 'number']);
        });
        Schema::table('client_modules', function (Blueprint $table): void {
            $table->foreign('current_activation_id')->references('id')->on('module_activations')->nullOnDelete();
        });
        Schema::create('compliance_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_module_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('actor_type');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name');
            $table->string('action')->index();
            $table->json('metadata');
            $table->timestamps();
            $table->index(['client_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_events');
        Schema::table('client_modules', fn (Blueprint $table) => $table->dropForeign(['current_activation_id']));
        Schema::dropIfExists('module_activations');
        Schema::dropIfExists('client_module_members');
        Schema::dropIfExists('client_modules');
        Schema::table('company_profiles', fn (Blueprint $table) => $table->dropForeign(['current_revision_id']));
        Schema::dropIfExists('company_profile_revisions');
        Schema::dropIfExists('company_profiles');
        Schema::dropIfExists('client_staff_assignments');
        Schema::dropIfExists('compliance_modules');
    }
};
