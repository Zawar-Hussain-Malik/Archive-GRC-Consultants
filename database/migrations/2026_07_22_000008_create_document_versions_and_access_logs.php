<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('engagement_deliverables') && ! Schema::hasColumn('engagement_deliverables', 'owner')) {
            Schema::table('engagement_deliverables', function (Blueprint $table): void {
                $table->string('owner')->nullable()->after('description');
            });
        }

        if (! Schema::hasTable('document_versions')) {
            Schema::create('document_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('engagement_deliverable_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->string('original_name');
                $table->string('stored_path');
                $table->string('disk')->default('local');
                $table->string('mime_type');
                $table->string('extension', 20);
                $table->unsignedBigInteger('size_bytes');
                $table->string('sha256', 64);
                $table->foreignId('uploaded_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('release_notes')->nullable();
                $table->boolean('is_current')->default(false)->index();
                $table->string('scan_status')->default('pending')->index();
                $table->text('scan_message')->nullable();
                $table->timestamp('scanned_at')->nullable();
                $table->timestamps();
                $table->unique(['engagement_deliverable_id', 'version_number'], 'doc_versions_deliverable_version_unique');
            });
        }

        if (! Schema::hasTable('document_access_logs')) {
            Schema::create('document_access_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('document_version_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action')->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('document_versions');

        if (Schema::hasTable('engagement_deliverables') && Schema::hasColumn('engagement_deliverables', 'owner')) {
            Schema::table('engagement_deliverables', function (Blueprint $table): void {
                $table->dropColumn('owner');
            });
        }
    }
};
