<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class WebsiteDemoContentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo seeders are available only in local and testing environments.');
        }

        Page::withTrashed()->firstOrCreate(
            ['slug' => 'website-ui-demo'],
            [
                'title' => 'Website UI Demo',
                'template' => 'landing',
                'status' => 'published',
                'seo' => [
                    'metaTitle' => 'Website UI Demo',
                    'metaDescription' => 'Demo public page with every editable website section populated for visual testing.',
                ],
                'sections' => $this->sections(),
                'published_at' => now(),
            ],
        );
    }

    private function sections(): array
    {
        return [
            [
                'id' => 'demo-hero',
                'type' => 'hero',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'eyebrow' => 'Website preview',
                'title' => 'A fully populated compliance website page',
                'subtitle' => 'Use this page to check spacing, content rhythm, cards, buttons, forms, and long copy before entering final business content.',
                'body' => 'This demo uses realistic ISO consulting placeholder content across every editable page section type.',
                'image' => 'assets/images/iso-blueprint-hero.png',
                'imageAlt' => 'Compliance planning board with ISO process notes',
                'buttons' => [
                    ['label' => 'Start an enquiry', 'href' => '/contact-us', 'variant' => 'primary'],
                    ['label' => 'View services', 'href' => '/services', 'variant' => 'ghost'],
                ],
                'stats' => [
                    ['value' => '12', 'label' => 'section types tested'],
                    ['value' => '100%', 'label' => 'editable from admin'],
                ],
            ],
            [
                'id' => 'demo-rich-text',
                'type' => 'richText',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'eyebrow' => 'Overview',
                'title' => 'Sample long-form webpage content',
                'html' => '<p>This rich text block shows how paragraph content, headings, and supporting copy appear on a public page. Use it for service explanations, framework descriptions, policy notes, and case study detail.</p><p>The copy is intentionally realistic: it references gap assessments, evidence registers, internal audits, certification support, and maintenance routines without pretending to be final marketing text.</p>',
            ],
            [
                'id' => 'demo-features',
                'type' => 'featureGrid',
                'isVisible' => true,
                'background' => ['color' => 'light'],
                'eyebrow' => 'Feature grid',
                'title' => 'What the section can highlight',
                'intro' => 'Feature grids work well for benefits, service inclusions, framework requirements, and key outcomes.',
                'columns' => 3,
                'features' => [
                    ['title' => 'Evidence mapping', 'description' => 'Connect each requirement to records, owners, and proof points the auditor may ask to see.'],
                    ['title' => 'Lean documentation', 'description' => 'Replace scattered templates with controlled documents people can actually use.'],
                    ['title' => 'Action tracking', 'description' => 'Turn audit gaps into visible actions with dates, owners, and closure evidence.'],
                ],
            ],
            [
                'id' => 'demo-cards',
                'type' => 'cardGrid',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'eyebrow' => 'Card grid',
                'title' => 'Example service cards',
                'intro' => 'Cards are useful for linking visitors to frameworks, services, case studies, or insight notes.',
                'variant' => 'boxed',
                'cards' => [
                    ['title' => 'ISO 9001 readiness', 'description' => 'Prepare quality processes, records, reviews, and internal audit evidence.', 'href' => '/frameworks/iso-9001'],
                    ['title' => 'Internal audit support', 'description' => 'Plan and run practical audits that surface clear findings and improvement actions.', 'href' => '/services/internal-audit'],
                    ['title' => 'Ongoing maintenance', 'description' => 'Keep certified systems current through scheduled reviews, evidence checks, and updates.', 'href' => '/services/ongoing-maintenance'],
                ],
            ],
            [
                'id' => 'demo-metrics',
                'type' => 'metricStrip',
                'isVisible' => true,
                'background' => ['color' => 'dark'],
                'metrics' => [
                    ['value' => '5', 'label' => 'framework page examples'],
                    ['value' => '6', 'label' => 'service page examples'],
                    ['value' => '3', 'label' => 'case study patterns'],
                ],
            ],
            [
                'id' => 'demo-process',
                'type' => 'processTimeline',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'eyebrow' => 'Timeline',
                'title' => 'Example delivery process',
                'intro' => 'The timeline section shows staged work in order, which is ideal for service overview pages.',
                'steps' => [
                    ['title' => 'Review current state', 'description' => 'Collect existing policies, registers, reports, risks, and operational records.'],
                    ['title' => 'Map the gaps', 'description' => 'Compare evidence against the selected framework and prioritise what must be fixed first.'],
                    ['title' => 'Build the system', 'description' => 'Create or refine practical documents, workflows, review rhythms, and action tracking.'],
                    ['title' => 'Prepare for audit', 'description' => 'Organise evidence, brief owners, close findings, and support certification conversations.'],
                ],
            ],
            [
                'id' => 'demo-insights',
                'type' => 'insightList',
                'isVisible' => true,
                'background' => ['color' => 'light'],
                'eyebrow' => 'Insights',
                'title' => 'Sample article previews',
                'intro' => 'Use this section for merged blog/news content under Insights.',
                'items' => [
                    ['category' => 'ISO 9001', 'title' => 'What to prepare before a quality audit', 'description' => 'A practical checklist for records, owners, and management review evidence.', 'href' => '/insights'],
                    ['category' => 'Internal audit', 'title' => 'Making internal audits useful', 'description' => 'How to write findings that teams can actually close.', 'href' => '/insights'],
                    ['category' => 'Maintenance', 'title' => 'Keeping certification alive', 'description' => 'Simple routines that prevent a certified system from going stale.', 'href' => '/insights'],
                ],
            ],
            [
                'id' => 'demo-standards',
                'type' => 'standardsInfographic',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'title' => 'Framework focus examples',
                'items' => [
                    ['title' => 'ISO 9001', 'description' => 'Quality management, process control, customer requirements, and continual improvement.'],
                    ['title' => 'ISO 14001', 'description' => 'Environmental aspects, obligations, controls, monitoring, and improvement objectives.'],
                    ['title' => 'ISO 45001', 'description' => 'Safety risk controls, consultation, incident learning, competence, and audit evidence.'],
                    ['title' => 'NDIS', 'description' => 'Practice standards, participant safeguards, policies, evidence mapping, and readiness.'],
                ],
            ],
            [
                'id' => 'demo-difference',
                'type' => 'differenceWheel',
                'isVisible' => true,
                'background' => ['color' => 'light'],
                'title' => 'What makes the work practical',
                'items' => [
                    ['title' => 'Plain language', 'description' => 'Requirements are translated into everyday operating routines.'],
                    ['title' => 'Visible owners', 'description' => 'Each action has a person, date, and expected evidence output.'],
                    ['title' => 'Right-sized documents', 'description' => 'Templates stay lean, controlled, and proportionate to the business.'],
                    ['title' => 'Audit calm', 'description' => 'Evidence is prepared before the audit window, not in a rush at the end.'],
                ],
            ],
            [
                'id' => 'demo-testimonials',
                'type' => 'testimonialSlider',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'title' => 'Sample testimonial cards',
                'testimonials' => [
                    ['quote' => 'The process gave our team a clear path from messy folders to evidence we could explain.', 'name' => 'Operations Manager', 'company' => 'Manufacturing client'],
                    ['quote' => 'The audit preparation felt organised, calm, and practical from the first review.', 'name' => 'Quality Lead', 'company' => 'Logistics client'],
                    ['quote' => 'We finally had a maintenance rhythm that people could follow after certification.', 'name' => 'General Manager', 'company' => 'Care provider'],
                ],
            ],
            [
                'id' => 'demo-faq',
                'type' => 'faq',
                'isVisible' => true,
                'background' => ['color' => 'light'],
                'title' => 'Sample FAQ content',
                'items' => [
                    ['question' => 'Can existing documents be reused?', 'answer' => 'Yes. The preferred approach is to keep what works, simplify what is unclear, and only create what is missing.'],
                    ['question' => 'Can one page support multiple standards?', 'answer' => 'Yes. The editor allows framework, service, overview, and CTA sections to be combined on one page.'],
                    ['question' => 'Where do enquiries go?', 'answer' => 'The public contact form creates an enquiry in the admin request pipeline with framework and service fields separated.'],
                ],
            ],
            [
                'id' => 'demo-cta',
                'type' => 'cta',
                'isVisible' => true,
                'background' => ['color' => 'dark'],
                'title' => 'Ready to replace demo copy with real content?',
                'body' => 'Use Admin > Website pages to edit this page and see how the UI fields control the live public page.',
                'buttons' => [
                    ['label' => 'Open contact page', 'href' => '/contact-us', 'variant' => 'secondary'],
                ],
            ],
            [
                'id' => 'demo-contact',
                'type' => 'contactForm',
                'isVisible' => true,
                'background' => ['color' => 'light'],
                'title' => 'Demo contact form section',
                'body' => 'This shows all public enquiry fields: framework, service, company size, compliance state, and driver for the need.',
                'submitLabel' => 'Send demo enquiry',
            ],
        ];
    }
}
