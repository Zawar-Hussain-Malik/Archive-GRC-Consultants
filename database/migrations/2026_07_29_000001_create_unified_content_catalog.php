<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table): void {
                $table->id();
                $table->string('slug')->unique();
                $table->string('title');
                $table->string('short_title')->nullable();
                $table->string('sentence')->nullable();
                $table->string('meta')->nullable();
                $table->text('description')->nullable();
                $table->json('outputs')->nullable();
                $table->unsignedInteger('order')->default(0);
                $table->boolean('is_published')->default(true)->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('frameworks')) {
            Schema::table('frameworks', function (Blueprint $table): void {
                if (! Schema::hasColumn('frameworks', 'short_title')) {
                    $table->string('short_title')->nullable()->after('title');
                }
                if (! Schema::hasColumn('frameworks', 'purpose')) {
                    $table->text('purpose')->nullable()->after('description');
                }
                if (! Schema::hasColumn('frameworks', 'category_label')) {
                    $table->string('category_label')->nullable()->after('purpose');
                }
                if (! Schema::hasColumn('frameworks', 'categories')) {
                    $table->json('categories')->nullable()->after('category_label');
                }
            });
        }

        if (! Schema::hasTable('framework_service')) {
            Schema::create('framework_service', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('framework_id')->constrained()->cascadeOnDelete();
                $table->foreignId('service_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('order')->default(0);
                $table->timestamps();
                $table->unique(['framework_id', 'service_id']);
            });
        }

        $now = now();
        $services = [
            ['slug' => 'gap-assessment', 'title' => 'Gap Assessment', 'short_title' => 'Know what is missing', 'sentence' => 'We are not sure where we stand', 'meta' => 'When the current state is unclear', 'description' => 'A structured review of documents, records, controls, and practices against the selected framework, ending with a plain-language action plan.', 'outputs' => ['Current-state review', 'Gap list', 'Priority plan'], 'order' => 1],
            ['slug' => 'risk-documentation', 'title' => 'Risk Documentation', 'short_title' => 'Structure control evidence', 'sentence' => 'Our risks and documents are messy', 'meta' => 'When records and controls are scattered', 'description' => 'Clean up risk registers, obligations, controls, action tracking, and the evidence needed to prove control.', 'outputs' => ['Risk register', 'Control map', 'Action tracker'], 'order' => 2],
            ['slug' => 'implementation-support', 'title' => 'Implementation Support', 'short_title' => 'Build the working system', 'sentence' => 'We need to build the system', 'meta' => 'When the system needs to be built', 'description' => 'Build the policies, procedures, forms, registers, responsibilities, and review routines needed to operate the framework.', 'outputs' => ['Policies and procedures', 'Registers and forms', 'Review rhythm'], 'order' => 3],
            ['slug' => 'internal-audit', 'title' => 'Internal Audit', 'short_title' => 'Test readiness', 'sentence' => 'We need to test readiness', 'meta' => 'When readiness must be tested', 'description' => 'Plan and run practical audits that surface findings, owner actions, and closure evidence before external review.', 'outputs' => ['Audit plan', 'Findings report', 'Closure evidence'], 'order' => 4],
            ['slug' => 'certification-audit-support', 'title' => 'Certification Audit Support', 'short_title' => 'Prepare for review', 'sentence' => 'Our audit is coming soon', 'meta' => 'When the audit date is close', 'description' => 'Organise evidence packs, brief process owners, support audit activity, and respond to findings with clarity.', 'outputs' => ['Evidence pack', 'Owner briefing', 'Finding response'], 'order' => 5],
            ['slug' => 'ongoing-maintenance', 'title' => 'Ongoing Maintenance', 'short_title' => 'Keep it alive', 'sentence' => 'We are already certified', 'meta' => 'When certification must stay alive', 'description' => 'Keep documents, records, actions, reviews, audits, and evidence current between formal reviews.', 'outputs' => ['Maintenance calendar', 'Evidence checks', 'Update support'], 'order' => 6],
        ];

        foreach ($services as $service) {
            DB::table('services')->updateOrInsert(
                ['slug' => $service['slug']],
                [...$service, 'outputs' => json_encode($service['outputs'], JSON_THROW_ON_ERROR), 'is_published' => true, 'created_at' => $now, 'updated_at' => $now],
            );
        }

        $frameworks = [
            ['slug' => 'iso-27001', 'title' => 'ISO/IEC 27001', 'short_title' => 'ISO/IEC 27001', 'meta' => 'Information security management', 'description' => 'Establish and continually improve an information security management system built around risk, controls, ownership, and evidence.', 'category_label' => 'Information Security · Privacy foundation', 'categories' => ['information-security', 'privacy'], 'outputs' => ['ISMS scope', 'Risk treatment plan', 'Statement of Applicability', 'Control evidence', 'Internal audit']],
            ['slug' => 'iso-22301', 'title' => 'ISO 22301', 'short_title' => 'ISO 22301', 'meta' => 'Business continuity management', 'description' => 'Build a business continuity management system that protects critical services and improves disruption and recovery readiness.', 'category_label' => 'Business Continuity', 'categories' => ['business-continuity'], 'outputs' => ['Business impact analysis', 'Continuity plans', 'Recovery priorities', 'Exercise records', 'Review actions']],
            ['slug' => 'nist-csf', 'title' => 'NIST Cybersecurity Framework', 'short_title' => 'NIST CSF', 'meta' => 'Cybersecurity risk management', 'description' => 'Organise cybersecurity outcomes across governance, identification, protection, detection, response, and recovery.', 'category_label' => 'Information Security', 'categories' => ['information-security'], 'outputs' => ['Current profile', 'Target profile', 'Control roadmap', 'Risk priorities', 'Improvement actions']],
            ['slug' => 'essential-eight', 'title' => 'Essential Eight', 'short_title' => 'Essential Eight', 'meta' => 'Cybersecurity maturity', 'description' => 'Prioritise practical mitigation strategies that reduce exposure to common and material cyber threats.', 'category_label' => 'Information Security', 'categories' => ['information-security'], 'outputs' => ['Maturity assessment', 'Gap register', 'Implementation plan', 'Control evidence', 'Review schedule']],
            ['slug' => 'iso-9001', 'short_title' => 'ISO 9001', 'category_label' => 'Industry Compliance · Quality', 'categories' => ['industry-compliance']],
            ['slug' => 'iso-14001', 'short_title' => 'ISO 14001', 'category_label' => 'Industry Compliance · Environment', 'categories' => ['industry-compliance']],
            ['slug' => 'iso-45001', 'short_title' => 'ISO 45001', 'category_label' => 'Industry Compliance · Health & Safety', 'categories' => ['industry-compliance']],
            ['slug' => 'ndis-practice-standards', 'short_title' => 'NDIS Standards', 'category_label' => 'Industry Compliance · Care', 'categories' => ['industry-compliance']],
            ['slug' => 'aged-care-quality-standards', 'short_title' => 'Aged Care Standards', 'category_label' => 'Industry Compliance · Care', 'categories' => ['industry-compliance']],
        ];

        foreach ($frameworks as $index => $framework) {
            $existing = DB::table('frameworks')->where('slug', $framework['slug'])->first();
            $attributes = [
                'short_title' => $framework['short_title'],
                'purpose' => $framework['description'] ?? $existing?->description,
                'category_label' => $framework['category_label'],
                'categories' => json_encode($framework['categories'], JSON_THROW_ON_ERROR),
                'order' => $index + 1,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table('frameworks')->where('id', $existing->id)->update($attributes);
            } else {
                DB::table('frameworks')->insert([
                    ...$attributes,
                    'slug' => $framework['slug'],
                    'title' => $framework['title'],
                    'meta' => $framework['meta'],
                    'description' => $framework['description'],
                    'outputs' => json_encode($framework['outputs'], JSON_THROW_ON_ERROR),
                    'is_published' => true,
                    'created_at' => $now,
                ]);
            }
        }

        $serviceIds = DB::table('services')->pluck('id', 'slug');
        $frameworkIds = DB::table('frameworks')->pluck('id', 'slug');
        $relationships = [
            'iso-27001' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'certification-audit-support', 'ongoing-maintenance'],
            'iso-22301' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'certification-audit-support', 'ongoing-maintenance'],
            'nist-csf' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'ongoing-maintenance'],
            'essential-eight' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'ongoing-maintenance'],
            'iso-9001' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'certification-audit-support', 'ongoing-maintenance'],
            'iso-14001' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'certification-audit-support', 'ongoing-maintenance'],
            'iso-45001' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'certification-audit-support', 'ongoing-maintenance'],
            'ndis-practice-standards' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'certification-audit-support', 'ongoing-maintenance'],
            'aged-care-quality-standards' => ['gap-assessment', 'risk-documentation', 'implementation-support', 'internal-audit', 'certification-audit-support', 'ongoing-maintenance'],
        ];

        foreach ($relationships as $frameworkSlug => $serviceSlugs) {
            foreach ($serviceSlugs as $order => $serviceSlug) {
                if (isset($frameworkIds[$frameworkSlug], $serviceIds[$serviceSlug])) {
                    DB::table('framework_service')->updateOrInsert(
                        ['framework_id' => $frameworkIds[$frameworkSlug], 'service_id' => $serviceIds[$serviceSlug]],
                        ['order' => $order + 1, 'created_at' => $now, 'updated_at' => $now],
                    );
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('framework_service');
        Schema::dropIfExists('services');

        if (Schema::hasTable('frameworks')) {
            $columns = collect(['short_title', 'purpose', 'category_label', 'categories'])
                ->filter(fn (string $column): bool => Schema::hasColumn('frameworks', $column))
                ->all();

            if ($columns !== []) {
                Schema::table('frameworks', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
