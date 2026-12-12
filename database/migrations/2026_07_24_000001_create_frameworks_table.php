<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('frameworks', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('meta')->nullable();
            $table->text('description')->nullable();
            $table->json('outputs')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        $now = now();

        $frameworks = [
            ['slug' => 'iso-9001', 'title' => 'ISO 9001', 'meta' => 'Quality management', 'description' => 'Process control, customer requirements, document control, internal audit, corrective action, and management review.', 'outputs' => json_encode(['Process maps', 'Document control', 'Internal audit', 'Management review', 'Action tracking'], JSON_THROW_ON_ERROR), 'order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'iso-14001', 'title' => 'ISO 14001', 'meta' => 'Environmental management', 'description' => 'Aspects and impacts, legal obligations, operational controls, monitoring, emergency planning, and improvement objectives.', 'outputs' => json_encode(['Aspect register', 'Legal obligations', 'Controls', 'Monitoring', 'Objectives'], JSON_THROW_ON_ERROR), 'order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'iso-45001', 'title' => 'ISO 45001', 'meta' => 'Health and safety management', 'description' => 'Hazards, risk controls, consultation, incidents, competence, contractors, operational controls, and audit evidence.', 'outputs' => json_encode(['Hazard controls', 'Consultation', 'Incident learning', 'Competence', 'Contractors'], JSON_THROW_ON_ERROR), 'order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'ndis-practice-standards', 'title' => 'NDIS Practice Standards', 'meta' => 'Registration and safeguards', 'description' => 'Policy evidence, participant safeguards, incidents, complaints, risk processes, practice evidence, and readiness mapping.', 'outputs' => json_encode(['Safeguards', 'Policy evidence', 'Incidents', 'Complaints', 'Practice proof'], JSON_THROW_ON_ERROR), 'order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'aged-care-quality-standards', 'title' => 'Aged Care Quality Standards', 'meta' => 'Quality review readiness', 'description' => 'Governance, policy refresh, evidence organisation, improvement actions, reviews, and ongoing compliance rhythm.', 'outputs' => json_encode(['Governance', 'Policy refresh', 'Evidence files', 'Improvement actions', 'Review rhythm'], JSON_THROW_ON_ERROR), 'order' => 5, 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('frameworks')->insert($frameworks);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('frameworks');
    }
};
