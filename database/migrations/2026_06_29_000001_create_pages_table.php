<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->enum('template', ['standard', 'landing', 'article'])->default('standard');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft')->index();
            $table->json('seo')->nullable();
            $table->json('sections')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['slug', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
