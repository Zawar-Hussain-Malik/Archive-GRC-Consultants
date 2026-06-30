<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('name');
            $table->string('email')->index();
            $table->string('phone')->nullable();
            $table->string('company')->nullable()->index();
            $table->string('service')->nullable()->index();
            $table->text('message');
            $table->string('source_page')->nullable();
            $table->string('source')->nullable()->default('Website');
            $table->enum('status', [
                'new',
                'qualified',
                'proposal',
                'onboarding',
                'in_progress',
                'waiting_client',
                'completed',
                'closed',
            ])->default('new')->index();
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium')->index();
            $table->string('assignee')->nullable()->index();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->json('tags')->nullable();
            $table->timestamp('next_action_at')->nullable();
            $table->timestamp('last_contact_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
