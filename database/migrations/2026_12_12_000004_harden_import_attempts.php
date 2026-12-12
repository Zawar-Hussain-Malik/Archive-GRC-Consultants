<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compliance_imports', function (Blueprint $t): void {
            $t->uuid('request_key')->nullable();
            $t->string('payload_hash', 64)->nullable();
            $t->uuid('attempt_token')->nullable();
            $t->unsignedInteger('attempt_version')->default(0);
            $t->unique(['client_id', 'request_key']);
        });
    }

    public function down(): void
    {
        Schema::table('compliance_imports', function (Blueprint $t): void {
            $t->dropUnique(['client_id', 'request_key']);
            $t->dropColumn(['request_key', 'payload_hash', 'attempt_token', 'attempt_version']);
        });
    }
};
