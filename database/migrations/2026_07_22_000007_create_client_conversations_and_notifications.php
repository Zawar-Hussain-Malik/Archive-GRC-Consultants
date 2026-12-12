<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_users', function (Blueprint $table): void {
            $table->string('title')->nullable()->after('name');
            $table->string('phone')->nullable()->after('email');
            $table->string('timezone')->default('Asia/Karachi')->after('role');
            $table->json('notification_preferences')->nullable()->after('timezone');
        });

        Schema::create('conversation_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('engagement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_client_user_id')->nullable()->constrained('client_users')->nullOnDelete();
            $table->string('subject');
            $table->string('status')->default('open')->index();
            $table->string('priority')->default('normal')->index();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('conversation_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_thread_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_type')->index();
            $table->text('body');
            $table->timestamp('read_by_admin_at')->nullable()->index();
            $table->timestamp('read_by_client_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('portal_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_user_id')->constrained()->cascadeOnDelete();
            $table->string('type')->index();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('url')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_notifications');
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversation_threads');

        Schema::table('client_users', function (Blueprint $table): void {
            $table->dropColumn(['title', 'phone', 'timezone', 'notification_preferences']);
        });
    }
};
