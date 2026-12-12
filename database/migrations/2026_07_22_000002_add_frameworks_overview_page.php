<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pages')->where('slug', 'frameworks')->exists()) {
            return;
        }

        $sections = [
            [
                'id' => 'frameworks-hero',
                'type' => 'hero',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'eyebrow' => 'Standards & frameworks',
                'title' => 'Compliance frameworks translated into practical systems',
                'subtitle' => 'Explore the standards we support, what each one covers, and the consulting pathway that turns requirements into owners, controls and evidence.',
                'buttons' => [
                    ['label' => 'Discuss a framework', 'href' => '/contact-us', 'variant' => 'primary'],
                    ['label' => 'Explore services', 'href' => '/services', 'variant' => 'ghost'],
                ],
            ],
            [
                'id' => 'frameworks-list',
                'type' => 'cardGrid',
                'isVisible' => true,
                'background' => ['color' => 'light'],
                'eyebrow' => 'Framework library',
                'title' => 'Choose the standard relevant to your organisation',
                'intro' => 'Each framework page explains its focus, common evidence and the services that normally support readiness.',
                'variant' => 'open',
                'cards' => [
                    ['title' => 'ISO 9001', 'description' => 'Quality management systems, process control and customer-focused improvement.', 'href' => '/frameworks/iso-9001'],
                    ['title' => 'ISO 14001', 'description' => 'Environmental obligations, impacts, operational controls and improvement.', 'href' => '/frameworks/iso-14001'],
                    ['title' => 'ISO 45001', 'description' => 'Health and safety risk, consultation, competence and incident learning.', 'href' => '/frameworks/iso-45001'],
                    ['title' => 'NDIS Practice Standards', 'description' => 'Registration readiness, participant safeguards and evidence mapping.', 'href' => '/frameworks/ndis-practice-standards'],
                    ['title' => 'Aged Care Quality Standards', 'description' => 'Quality review readiness, evidence organisation and ongoing improvement.', 'href' => '/frameworks/aged-care-quality-standards'],
                ],
            ],
            [
                'id' => 'framework-evidence-path',
                'type' => 'processTimeline',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'eyebrow' => 'Evidence pathway',
                'title' => 'From obligation to audit-ready proof',
                'intro' => 'The same disciplined route keeps every framework practical and maintainable.',
                'steps' => [
                    ['title' => 'Translate', 'description' => 'Turn requirements into plain-language obligations and responsibilities.'],
                    ['title' => 'Build', 'description' => 'Put proportionate controls, policies, registers and routines in place.'],
                    ['title' => 'Assure', 'description' => 'Test the system through evidence review, internal audit and corrective action.'],
                    ['title' => 'Maintain', 'description' => 'Keep documents, records, reviews and improvement actions current.'],
                ],
            ],
        ];

        DB::table('pages')->insert([
            'title' => 'Standards & Frameworks',
            'slug' => 'frameworks',
            'template' => 'landing',
            'status' => 'published',
            'seo' => json_encode([
                'metaTitle' => 'Standards & Frameworks',
                'metaDescription' => 'Explore compliance frameworks supported by Achieve GRC Consultants.',
            ], JSON_THROW_ON_ERROR),
            'sections' => json_encode($sections, JSON_THROW_ON_ERROR),
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve content because an administrator may have edited this page after migration.
    }
};
