<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('client_users')) {
            Schema::table('client_users', function (Blueprint $table): void {
                if (! Schema::hasColumn('client_users', 'role')) {
                    $table->string('role')->default('member')->index()->after('email');
                }
                if (! Schema::hasColumn('client_users', 'must_change_password')) {
                    $table->boolean('must_change_password')->default(true)->after('is_active');
                }
                if (! Schema::hasColumn('client_users', 'invited_at')) {
                    $table->timestamp('invited_at')->nullable()->after('must_change_password');
                }
                if (! Schema::hasColumn('client_users', 'last_invitation_sent_at')) {
                    $table->timestamp('last_invitation_sent_at')->nullable()->after('invited_at');
                }
                if (! Schema::hasColumn('client_users', 'password_rotated_at')) {
                    $table->timestamp('password_rotated_at')->nullable()->after('last_invitation_sent_at');
                }
                if (! Schema::hasColumn('client_users', 'last_login_at')) {
                    $table->timestamp('last_login_at')->nullable()->after('password_rotated_at');
                }
            });
        }

        if (! Schema::hasTable('client_access_events')) {
            Schema::create('client_access_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('type')->index();
                $table->string('subject');
                $table->text('description')->nullable();
                $table->string('actor_name')->nullable();
                $table->string('actor_email')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_access_events');

        if (Schema::hasTable('client_users')) {
            $columns = array_values(array_filter([
                'role',
                'must_change_password',
                'invited_at',
                'last_invitation_sent_at',
                'password_rotated_at',
                'last_login_at',
            ], fn (string $column): bool => Schema::hasColumn('client_users', $column)));

            if ($columns !== []) {
                Schema::table('client_users', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
