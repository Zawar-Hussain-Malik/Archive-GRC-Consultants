<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->foreignId('client_user_id')
                ->nullable()
                ->after('client_id')
                ->constrained('client_users')
                ->nullOnDelete();
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropIndex(['source']);
            $table->dropConstrainedForeignId('client_user_id');
        });
    }
};
