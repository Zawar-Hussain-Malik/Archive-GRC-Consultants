<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Enquiry;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUsers();
        $this->seedPages();
        $this->seedPortalRecords();
    }

    private function seedUsers(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@isoprosolutions.com')],
            [
                'name' => 'Zawar Hussain',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password1234')),
                'role' => 'admin',
                'is_active' => true,
            ],
        );
    }

    private function seedPages(): void
    {
        $pages = $this->pages();
        $slugs = collect($pages)->pluck('slug')->all();

        Page::whereNotIn('slug', $slugs)->delete();

        foreach ($pages as $page) {
            Page::updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'template' => $page['template'] ?? 'landing',
                    'status' => 'published',
                    'seo' => [
                        'metaTitle' => $page['title'],
                        'metaDescription' => 'ISO consulting, certification support, NDIS compliance, and management system services.',
                    ],
                    'sections' => $page['sections'],
                    'published_at' => now(),
                ],
            );
        }
    }

    private function seedPortalRecords(): void
    {
        $clients = [
            [
                'reference' => 'CLI-2026-0205',
                'company' => 'Northstar Logistics',
                'contact_name' => 'Priya Nair',
                'email' => 'priya@northstarlogistics.com',
                'phone' => '+61 422 771 904',
                'website' => 'northstarlogistics.com',
                'industry' => 'Transport and Logistics',
                'location' => 'Melbourne, VIC',
                'status' => 'active',
                'owner' => 'Sarah Khan',
                'source' => 'Google',
                'standards' => ['ISO 45001'],
                'tags' => ['Growth account'],
                'notes' => 'Two depots. Safety system project is the first engagement.',
                'last_contact_at' => now()->subDays(11),
                'next_review_at' => now()->addDays(14),
            ],
            [
                'reference' => 'CLI-2026-0204',
                'company' => 'BrightPath Aged Care',
                'contact_name' => 'Marcus Lee',
                'email' => 'marcus@brightpathagedcare.com',
                'phone' => '+61 401 282 442',
                'industry' => 'Aged Care',
                'location' => 'Sydney, NSW',
                'status' => 'active',
                'owner' => 'Omar Ali',
                'source' => 'Referral',
                'standards' => ['Aged Care Quality Standards'],
                'tags' => ['Retainer'],
                'notes' => 'Quarterly compliance review client.',
                'last_contact_at' => now()->subDays(8),
                'next_review_at' => now()->addDays(7),
            ],
            [
                'reference' => 'CLI-2026-0203',
                'company' => 'Verdant Energy',
                'contact_name' => 'Elena Rossi',
                'email' => 'elena@verdantenergy.com',
                'industry' => 'Renewable Energy',
                'location' => 'Brisbane, QLD',
                'status' => 'active',
                'owner' => 'Zawar Hussain',
                'source' => 'LinkedIn',
                'standards' => ['ISO 14001'],
                'tags' => ['Training'],
                'last_contact_at' => now()->subDays(12),
                'next_review_at' => now()->addDays(4),
            ],
            [
                'reference' => 'CLI-2026-0202',
                'company' => 'Apex Civil',
                'contact_name' => 'Luke Bennett',
                'email' => 'luke@apexcivil.com',
                'phone' => '+61 455 903 115',
                'industry' => 'Construction',
                'location' => 'Perth, WA',
                'status' => 'completed',
                'owner' => 'Omar Ali',
                'source' => 'Referral',
                'standards' => ['ISO 9001', 'ISO 14001', 'ISO 45001'],
                'tags' => ['IMS'],
                'notes' => 'Certification project completed. Annual internal audit opportunity.',
                'last_contact_at' => now()->subDays(14),
                'next_review_at' => now()->addMonths(2),
            ],
            [
                'reference' => 'CLI-2026-0201',
                'company' => 'Bluebird Community Services',
                'contact_name' => 'Sophie Chen',
                'email' => 'sophie@bluebirdcs.org.au',
                'phone' => '+61 419 330 027',
                'industry' => 'Community Services',
                'location' => 'Adelaide, SA',
                'status' => 'prospect',
                'owner' => 'Sarah Khan',
                'source' => 'Website',
                'standards' => ['NDIS Practice Standards'],
                'tags' => ['Nurture'],
                'last_contact_at' => now()->subDays(15),
                'next_review_at' => now()->addDays(3),
            ],
        ];

        foreach ($clients as $payload) {
            $client = Client::updateOrCreate(['reference' => $payload['reference']], $payload);
            $client->contacts()->updateOrCreate(
                ['email' => $client->email],
                [
                    'name' => $client->contact_name,
                    'phone' => $client->phone,
                    'is_primary' => true,
                ],
            );
        }

        $enquiries = [
            [
                'reference' => 'REQ-2026-1008',
                'name' => 'Amelia Hart',
                'email' => 'amelia@harbourcare.com.au',
                'phone' => '+61 412 883 201',
                'company' => 'Harbour Care Group',
                'service' => 'NDIS Registration',
                'message' => 'We are preparing for our initial NDIS registration audit and need support with policies, evidence mapping and readiness.',
                'source' => 'Website',
                'status' => 'new',
                'priority' => 'urgent',
                'assignee' => 'Sarah Khan',
                'tags' => ['NDIS', 'New lead'],
                'next_action_at' => now()->subHours(3),
            ],
            [
                'reference' => 'REQ-2026-1007',
                'name' => 'Daniel Wong',
                'email' => 'daniel@kineticfab.com',
                'phone' => '+61 438 220 991',
                'company' => 'Kinetic Fabrication',
                'service' => 'ISO 9001',
                'message' => 'We have 35 staff across two sites and want to certify our quality management system before a major tender closes.',
                'source' => 'Referral',
                'status' => 'qualified',
                'priority' => 'high',
                'assignee' => 'Zawar Hussain',
                'tags' => ['ISO 9001', 'Tender'],
                'next_action_at' => now()->addDay(),
                'last_contact_at' => now()->subDay(),
            ],
            [
                'reference' => 'REQ-2026-1006',
                'name' => 'Priya Nair',
                'email' => 'priya@northstarlogistics.com',
                'company' => 'Northstar Logistics',
                'service' => 'ISO 45001',
                'message' => 'Need a gap assessment and implementation plan for an integrated safety system.',
                'source' => 'Google',
                'status' => 'proposal',
                'priority' => 'medium',
                'assignee' => 'Sarah Khan',
                'client_reference' => 'CLI-2026-0205',
                'tags' => ['ISO 45001'],
                'next_action_at' => now()->addDays(2),
                'last_contact_at' => now()->subDays(2),
            ],
            [
                'reference' => 'REQ-2026-1005',
                'name' => 'Marcus Lee',
                'email' => 'marcus@brightpathagedcare.com',
                'company' => 'BrightPath Aged Care',
                'service' => 'Aged Care Compliance',
                'message' => 'Support required for our upcoming quality review and policy refresh.',
                'source' => 'Website',
                'status' => 'in_progress',
                'priority' => 'high',
                'assignee' => 'Omar Ali',
                'client_reference' => 'CLI-2026-0204',
                'tags' => ['Aged Care', 'Review'],
                'next_action_at' => now()->addDay(),
                'last_contact_at' => now()->subDays(3),
            ],
            [
                'reference' => 'REQ-2026-1004',
                'name' => 'Elena Rossi',
                'email' => 'elena@verdantenergy.com',
                'company' => 'Verdant Energy',
                'service' => 'ISO 14001',
                'message' => 'Looking for support to migrate our environmental system and train internal auditors.',
                'source' => 'LinkedIn',
                'status' => 'waiting_client',
                'priority' => 'medium',
                'assignee' => 'Zawar Hussain',
                'client_reference' => 'CLI-2026-0203',
                'tags' => ['ISO 14001', 'Training'],
                'next_action_at' => now()->addDays(5),
                'last_contact_at' => now()->subDays(4),
            ],
        ];

        foreach ($enquiries as $payload) {
            $clientReference = $payload['client_reference'] ?? null;
            unset($payload['client_reference']);

            if ($clientReference) {
                $payload['client_id'] = Client::where('reference', $clientReference)->value('id');
            }

            $enquiry = Enquiry::updateOrCreate(['reference' => $payload['reference']], $payload);
            $enquiry->activities()->delete();
            $enquiry->activities()->create([
                'type' => 'created',
                'body' => 'Request received and added to the portal.',
                'author' => 'System',
            ]);
        }
    }

    private function pages(): array
    {
        $contact = $this->contactSection();

        return [
            [
                'title' => 'ISO Consulting Services',
                'slug' => 'home',
                'sections' => [
                    $this->hero(
                        'Your Compliance Partner',
                        'ISO Consulting Services',
                        'Practical certification, management system, and audit-readiness support for organisations that want clarity before the auditor walks in.',
                        [
                            ['label' => 'Plan a consultation', 'href' => '/contact-us', 'variant' => 'primary'],
                            ['label' => 'Explore ISO Consulting', 'href' => '/services', 'variant' => 'ghost'],
                        ],
                        'assets/images/iso-blueprint-hero.png',
                        'Blue and white ISO consulting workspace with process diagrams',
                        [
                            ['value' => '5', 'label' => 'focused site pages'],
                            ['value' => 'ISO', 'label' => 'systems made practical'],
                        ],
                    ),
                    [
                        'id' => 'home-metrics',
                        'type' => 'metricStrip',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'metrics' => [
                            ['value' => '01', 'label' => 'Gap review and evidence map'],
                            ['value' => '02', 'label' => 'Lean documentation build'],
                            ['value' => '03', 'label' => 'Audit preparation and support'],
                        ],
                    ],
                    [
                        'id' => 'home-offers',
                        'type' => 'cardGrid',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'eyebrow' => 'What we make easier',
                        'title' => 'Compliance work with less noise',
                        'intro' => 'Clear deliverables, direct advice, and a system your team can actually maintain after certification.',
                        'variant' => 'open',
                        'cards' => [
                            ['id' => 'iso-consulting', 'title' => 'ISO Consulting', 'description' => 'Build, simplify, and maintain ISO management systems without bloated documentation.', 'href' => '/services'],
                            ['id' => 'audit-readiness', 'title' => 'Audit Readiness', 'description' => 'Turn requirements into evidence, actions, owners, and a calm certification pathway.', 'href' => '/services'],
                            ['id' => 'advisory', 'title' => 'Practical Advisory', 'description' => 'Get senior guidance for risk, process control, training, and continuous improvement.', 'href' => '/about-us'],
                        ],
                    ],
                    [
                        'id' => 'home-process',
                        'type' => 'processTimeline',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'eyebrow' => 'Smooth pathway',
                        'title' => 'From scattered files to audit-ready evidence',
                        'intro' => 'The experience is paced, visible, and built around decisions your team can make quickly.',
                        'steps' => [
                            ['title' => 'Map', 'description' => 'Clarify scope, sites, processes, risks, and existing evidence.'],
                            ['title' => 'Build', 'description' => 'Create the lean policies, forms, registers, and controls your standard requires.'],
                            ['title' => 'Embed', 'description' => 'Train owners, close gaps, and prepare evidence before certification activity.'],
                            ['title' => 'Improve', 'description' => 'Keep reviews, audits, actions, and updates moving after the certificate arrives.'],
                        ],
                    ],
                    $contact,
                ],
            ],
            [
                'title' => 'ISO Consulting',
                'slug' => 'services',
                'sections' => [
                    $this->hero(
                        'ISO Consulting',
                        'Develop, implement, certify, and maintain your management system',
                        'Consulting support for ISO 9001, ISO 14001, ISO 45001, integrated systems, internal audits, and practical system maintenance.',
                        [
                            ['label' => 'Start with a gap review', 'href' => '/contact-us', 'variant' => 'primary'],
                            ['label' => 'Read our notes', 'href' => '/news-and-blogs', 'variant' => 'ghost'],
                        ],
                    ),
                    [
                        'id' => 'services-grid',
                        'type' => 'cardGrid',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'eyebrow' => 'Services',
                        'title' => 'Focused consulting support',
                        'intro' => 'Choose a full implementation pathway or targeted help where your system needs momentum.',
                        'cards' => [
                            ['id' => 'implementation', 'title' => 'Implementation Consulting', 'description' => 'Create policies, procedures, forms, registers, and controls needed for certification.'],
                            ['id' => 'gap', 'title' => 'Auditing and Gap Assessment', 'description' => 'Review the current system and prioritise work before audit.'],
                            ['id' => 'maintenance', 'title' => 'Ongoing System Maintenance', 'description' => 'Keep the system current through reviews, audits, and improvements.'],
                            ['id' => 'training', 'title' => 'Awareness Training', 'description' => 'Help teams understand the system and their role in making it work.'],
                        ],
                    ],
                    [
                        'id' => 'services-process',
                        'type' => 'processTimeline',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'eyebrow' => 'Delivery model',
                        'title' => 'A smoother way to get certified',
                        'intro' => 'Each stage has a defined output, so progress is visible from the first workshop.',
                        'steps' => [
                            ['title' => 'Discovery', 'description' => 'Confirm standards, scope, stakeholders, current documents, and urgent risks.'],
                            ['title' => 'Design', 'description' => 'Shape a system architecture that fits the organisation instead of copying templates.'],
                            ['title' => 'Implementation', 'description' => 'Build documents, registers, training records, internal audit plans, and review evidence.'],
                            ['title' => 'Certification Support', 'description' => 'Prepare for stage reviews, respond to findings, and keep corrective actions visible.'],
                        ],
                    ],
                    [
                        'id' => 'services-faq',
                        'type' => 'faq',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'title' => 'ISO consulting FAQ',
                        'items' => [
                            ['question' => 'Can you work with our existing documents?', 'answer' => 'Yes. We prefer to keep what works, simplify what is unclear, and only create new documents where the system needs them.'],
                            ['question' => 'Do you support integrated systems?', 'answer' => 'Yes. Quality, environment, safety, and other frameworks can be aligned around shared processes, risks, audits, and reviews.'],
                            ['question' => 'What happens after certification?', 'answer' => 'We can help maintain audit schedules, management reviews, action tracking, and evidence updates so the system stays useful.'],
                        ],
                    ],
                    $contact,
                ],
            ],
            [
                'title' => 'About Us',
                'slug' => 'about-us',
                'sections' => [
                    $this->hero(
                        'Who We Are',
                        'A calm consulting partner for high-stakes compliance work',
                        'We translate standards into practical routines, visible evidence, and a management system your people can keep alive.',
                    ),
                    [
                        'id' => 'about-story',
                        'type' => 'richText',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'eyebrow' => 'Our approach',
                        'title' => 'Designed for people who have to run the system',
                        'html' => '<p>ISO Pro Solutions works with organisations that need structure without unnecessary complexity. We focus on useful controls, evidence that can be found quickly, and internal owners who understand what happens next.</p><p>The result is a management system that feels less like a folder and more like an operating rhythm.</p>',
                    ],
                    [
                        'id' => 'about-values',
                        'type' => 'featureGrid',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'eyebrow' => 'Values',
                        'title' => 'Built around clarity, pace, and proof',
                        'columns' => 3,
                        'features' => [
                            ['id' => 'clarity', 'title' => 'Clarity', 'description' => 'Every requirement becomes a plain action, owner, and evidence expectation.'],
                            ['id' => 'pace', 'title' => 'Pace', 'description' => 'We keep the work moving with focused decisions and short feedback cycles.'],
                            ['id' => 'proof', 'title' => 'Proof', 'description' => 'Documents, records, reviews, and actions are arranged for confident audit conversations.'],
                        ],
                    ],
                    [
                        'id' => 'about-metrics',
                        'type' => 'metricStrip',
                        'isVisible' => true,
                        'background' => ['color' => 'dark'],
                        'metrics' => [
                            ['value' => 'Lean', 'label' => 'documentation first'],
                            ['value' => 'Live', 'label' => 'registers and action tracking'],
                            ['value' => 'Ready', 'label' => 'audit evidence packs'],
                        ],
                    ],
                    $contact,
                ],
            ],
            [
                'title' => 'News and Blog',
                'slug' => 'news-and-blogs',
                'sections' => [
                    $this->hero(
                        'News and Blog',
                        'Clear notes for better management systems',
                        'Short, practical articles on ISO consulting, audit readiness, document control, risk thinking, and certification preparation.',
                    ),
                    [
                        'id' => 'blog-list',
                        'type' => 'insightList',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'eyebrow' => 'Latest notes',
                        'title' => 'Read before your next audit conversation',
                        'intro' => 'These starter notes are designed to feel useful immediately, even before the full blog module grows.',
                        'items' => [
                            ['category' => 'Audit readiness', 'title' => 'What evidence should be ready before certification?', 'description' => 'A practical checklist for records, reviews, internal audits, actions, and process ownership.'],
                            ['category' => 'Documentation', 'title' => 'How lean can an ISO management system be?', 'description' => 'A note on avoiding document clutter while still meeting standard requirements.'],
                            ['category' => 'Improvement', 'title' => 'Turning findings into useful corrective actions', 'description' => 'How to write actions that address causes, assign owners, and improve the system.'],
                        ],
                    ],
                    [
                        'id' => 'blog-cta',
                        'type' => 'cta',
                        'isVisible' => true,
                        'background' => ['color' => 'dark'],
                        'title' => 'Need help applying this to your organisation?',
                        'body' => 'Bring your audit notes, current procedures, or customer requirements and we will help translate them into a practical plan.',
                        'buttons' => [
                            ['label' => 'Contact the team', 'href' => '/contact-us', 'variant' => 'secondary'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Contact',
                'slug' => 'contact-us',
                'sections' => [
                    $this->hero(
                        'Contact',
                        'Speak with a compliance consultant',
                        'Tell us where the system feels unclear. We will help you shape the right certification or maintenance pathway.',
                    ),
                    [
                        'id' => 'contact-prep',
                        'type' => 'featureGrid',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'eyebrow' => 'Before we talk',
                        'title' => 'Helpful details to include',
                        'columns' => 3,
                        'features' => [
                            ['title' => 'Standard or goal', 'description' => 'Tell us which ISO standard, tender, audit, or customer requirement is driving the project.'],
                            ['title' => 'Current state', 'description' => 'Mention whether you have existing procedures, registers, audit reports, or a certificate.'],
                            ['title' => 'Timeline', 'description' => 'Share key dates so we can recommend a realistic preparation pathway.'],
                        ],
                    ],
                    $contact,
                ],
            ],
        ];
    }

    private function hero(
        string $eyebrow,
        string $title,
        string $subtitle,
        array $buttons = [],
        ?string $image = null,
        ?string $imageAlt = null,
        array $stats = [],
    ): array
    {
        $hero = [
            'id' => str($title)->slug()->toString().'-hero',
            'type' => 'hero',
            'isVisible' => true,
            'eyebrow' => $eyebrow,
            'title' => $title,
            'subtitle' => $subtitle,
            'buttons' => $buttons ?: [
                ['label' => 'Enquire Now', 'href' => '/contact-us', 'variant' => 'secondary'],
            ],
        ];

        if ($image) {
            $hero['image'] = $image;
            $hero['imageAlt'] = $imageAlt;
        }

        if ($stats) {
            $hero['stats'] = $stats;
        }

        return $hero;
    }

    private function contactSection(): array
    {
        return [
            'id' => 'contact',
            'type' => 'contactForm',
            'isVisible' => true,
            'background' => ['color' => 'light'],
            'title' => 'Ready to discuss your compliance project?',
            'body' => 'Tell us what you need and the team will respond with the right certification or registration pathway.',
            'submitLabel' => 'Send enquiry',
            'serviceOptions' => ['ISO Consulting', 'ISO 9001', 'ISO 14001', 'ISO 45001', 'Integrated Management System', 'Internal Audit'],
        ];
    }
}
