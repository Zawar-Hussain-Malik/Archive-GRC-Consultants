<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_policies', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedInteger('raw_days');
            $t->unsignedInteger('review_days');
            $t->foreignId('selected_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('reason', 2000);
            $t->timestamps();
        });
        Schema::create('compliance_imports', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_module_id')->constrained()->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('status')->default('queued');
            $t->unsignedInteger('version')->default(0);
            $t->unsignedInteger('attempt')->default(1);
            $t->timestamp('started_at')->nullable();
            $t->string('message', 2000)->nullable();
            $t->timestamp('consented_at');
            $t->timestamp('raw_expires_at')->index();
            $t->timestamp('review_expires_at')->index();
            $t->timestamp('raw_disposed_at')->nullable();
            $t->timestamp('working_disposed_at')->nullable();
            $t->boolean('on_hold')->default(false);
            $t->foreignId('reviewed_by')->nullable()->constrained('client_users')->nullOnDelete();
            $t->string('reviewed_by_name')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->json('decisions')->nullable();
            $t->timestamps();
        });
        Schema::create('import_sources', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('import_id')->constrained('compliance_imports')->cascadeOnDelete();
            $t->boolean('is_upload')->default(false);
            $t->string('original_name', 500);
            $t->string('stored_path')->nullable();
            $t->string('sha256', 64)->nullable();
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->string('status')->default('queued');
            $t->string('message', 2000)->nullable();
            $t->string('scan_status')->nullable();
            $t->json('units')->nullable();
            $t->timestamps();
        });
        Schema::create('import_candidates', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('import_id')->constrained('compliance_imports')->cascadeOnDelete();
            $t->foreignId('source_id')->constrained('import_sources')->cascadeOnDelete();
            $t->string('target');
            $t->string('field');
            $t->text('value');
            $t->string('locator', 255);
            $t->text('excerpt');
            $t->string('method')->default('local-labelled-v1');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_candidates');
        Schema::dropIfExists('import_sources');
        Schema::dropIfExists('compliance_imports');
        Schema::dropIfExists('import_policies');
    }
};
