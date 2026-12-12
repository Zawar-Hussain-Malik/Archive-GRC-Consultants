<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Enquiry;
use App\Models\Page;
use App\Models\User;
use App\Support\PremiumWebsiteContent;
use App\Support\PublicWebsiteContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUsers();
        $this->call(ServicePageDetailSeeder::class);
        $this->seedPages();
        if (app()->environment(['local', 'testing']) && config('seeding.demo_data')) {
            $this->seedPortalRecords();
        }
    }

    private function seedUsers(): void
    {
        $adminEmail = env('ADMIN_EMAIL');
        $adminPassword = env('ADMIN_PASSWORD');

        if (blank($adminEmail) || blank($adminPassword)) {
            throw new RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD must be set before seeding the admin user.');
        }

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Zawar Hussain',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'is_active' => true,
            ],
        );
    }

    private function seedPages(): void
    {
        $pages = $this->pages();
        foreach ($pages as $page) {
            $record = Page::withTrashed()->firstOrCreate(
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
            if ($record->wasRecentlyCreated) {
                PremiumWebsiteContent::sync($record);
                PublicWebsiteContent::initialize($record);
            }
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
            $client = Client::withTrashed()->firstOrCreate(['reference' => $payload['reference']], $payload);
            $client->contacts()->firstOrCreate(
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
                'framework' => 'NDIS Practice Standards',
                'service' => null,
                'company_size' => '51-200',
                'current_compliance_state' => 'no_system',
                'need_driver' => 'client_requirement',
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
                'framework' => 'ISO 9001',
                'service' => null,
                'company_size' => '11-50',
                'current_compliance_state' => 'has_system_needs_review',
                'need_driver' => 'tender_requirement',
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
                'framework' => 'ISO 45001',
                'service' => null,
                'company_size' => '51-200',
                'current_compliance_state' => 'has_system_needs_review',
                'need_driver' => 'internal_initiative',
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
                'framework' => 'Aged Care Quality Standards',
                'service' => null,
                'company_size' => '201-500',
                'current_compliance_state' => 'certified_needs_maintenance',
                'need_driver' => 'internal_initiative',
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
                'framework' => 'ISO 14001',
                'service' => null,
                'company_size' => '51-200',
                'current_compliance_state' => 'certified_needs_maintenance',
                'need_driver' => 'other',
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

            $enquiry = Enquiry::withTrashed()->firstOrCreate(['reference' => $payload['reference']], $payload);
            $enquiry->activities()->firstOrCreate([
                'type' => 'created',
                'body' => 'Request received and added to the portal.',
                'author' => 'System',
            ]);
        }
    }

    private function pages(): array
    {
        $contact = $this->contactSection();
        $frameworks = $this->frameworks();
        $serviceOffers = $this->serviceOffers();
        $caseStudies = $this->caseStudies();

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
                'title' => 'Services',
                'slug' => 'services',
                'sections' => [
                    $this->hero(
                        'Services',
                        'Focused support across the compliance lifecycle',
                        'Choose a full implementation pathway or targeted help for gap assessment, risk documentation, internal audit, certification support, and ongoing maintenance.',
                        [
                            ['label' => 'Start with a gap review', 'href' => '/contact-us', 'variant' => 'primary'],
                            ['label' => 'Read insights', 'href' => '/insights', 'variant' => 'ghost'],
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
                        'cards' => array_map(
                            fn (array $service): array => [
                                'id' => $service['slug'],
                                'title' => $service['title'],
                                'description' => $service['summary'],
                                'href' => '/services/'.$service['slug'],
                            ],
                            $serviceOffers,
                        ),
                    ],
                    [
                        'id' => 'services-process',
                        'type' => 'processTimeline',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'eyebrow' => 'Delivery model',
                        'title' => 'The stages in order',
                        'intro' => 'The overview follows the normal path from first review through certification and maintenance, with each stage producing a clear output.',
                        'steps' => array_map(
                            fn (array $service): array => [
                                'title' => $service['title'],
                                'description' => $service['summary'],
                            ],
                            $serviceOffers,
                        ),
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
                        'html' => '<p>Achieve GRC Consultants works with organisations that need structure without unnecessary complexity. We focus on useful controls, evidence that can be found quickly, and internal owners who understand what happens next.</p><p>The result is a management system that feels less like a folder and more like an operating rhythm.</p>',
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
                'title' => 'Insights',
                'slug' => 'insights',
                'sections' => [
                    $this->hero(
                        'Insights',
                        'Clear notes for better management systems',
                        'Short, practical articles on ISO consulting, audit readiness, document control, risk thinking, and certification preparation.',
                    ),
                    [
                        'id' => 'insights-list',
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
                        'id' => 'insights-cta',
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
            $this->frameworksOverviewPage($frameworks),
            ...array_map(fn (array $framework): array => $this->frameworkPage($framework), $frameworks),
            ...array_map(fn (array $service): array => $this->serviceDetailPage($service), $serviceOffers),
            [
                'title' => 'Case Studies',
                'slug' => 'case-studies',
                'sections' => [
                    $this->hero(
                        'Case Studies',
                        'Anonymised examples of practical compliance work',
                        'A small set of anonymised examples showing how gap review, implementation, audit preparation, and maintenance support translate into usable systems.',
                    ),
                    [
                        'id' => 'case-studies-grid',
                        'type' => 'cardGrid',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'eyebrow' => 'Examples',
                        'title' => 'Recent project patterns',
                        'intro' => 'These examples are anonymised and focused on the type of work delivered, not client identity.',
                        'cards' => array_map(
                            fn (array $caseStudy): array => [
                                'id' => $caseStudy['slug'],
                                'title' => $caseStudy['title'],
                                'description' => $caseStudy['summary'],
                                'href' => '/case-studies/'.$caseStudy['slug'],
                            ],
                            $caseStudies,
                        ),
                    ],
                    [
                        'id' => 'case-studies-cta',
                        'type' => 'cta',
                        'isVisible' => true,
                        'background' => ['color' => 'dark'],
                        'title' => 'Want a similar pathway mapped for your organisation?',
                        'body' => 'Share the standard, audit date, or client requirement driving the work and we will help define the next practical step.',
                        'buttons' => [
                            ['label' => 'Start an enquiry', 'href' => '/contact-us', 'variant' => 'secondary'],
                        ],
                    ],
                ],
            ],
            ...array_map(fn (array $caseStudy): array => $this->caseStudyPage($caseStudy), $caseStudies),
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

    private function frameworks(): array
    {
        return [
            [
                'title' => 'ISO 9001',
                'slug' => 'iso-9001',
                'summary' => 'Quality management system support for organisations that need clearer processes, stronger records, and a practical certification pathway.',
                'html' => '<p>ISO 9001 work focuses on how the organisation controls quality, manages process risk, handles customer requirements, and improves over time.</p><p>Support can include a gap review, process mapping, document control, internal audit preparation, management review evidence, and certification audit readiness.</p>',
                'features' => [
                    ['title' => 'Process control', 'description' => 'Map core processes, owners, inputs, outputs, risks, and records so the system reflects how work is actually done.'],
                    ['title' => 'Lean documentation', 'description' => 'Build policies, procedures, registers, and forms that are useful without becoming document clutter.'],
                    ['title' => 'Audit readiness', 'description' => 'Prepare internal audit records, corrective actions, management review inputs, and evidence packs for certification.'],
                ],
            ],
            [
                'title' => 'ISO 14001',
                'slug' => 'iso-14001',
                'summary' => 'Environmental management system support for identifying aspects, obligations, controls, objectives, and audit-ready evidence.',
                'html' => '<p>ISO 14001 support turns environmental obligations and site-level controls into a management system your team can maintain.</p><p>The work usually covers environmental aspect review, legal and other obligations, operational controls, emergency preparedness, objectives, monitoring, internal audit, and management review evidence.</p>',
                'features' => [
                    ['title' => 'Aspect review', 'description' => 'Clarify environmental aspects, impacts, controls, obligations, and monitoring expectations.'],
                    ['title' => 'Operational controls', 'description' => 'Document the routines, responsibilities, inspections, and records needed to manage environmental risk.'],
                    ['title' => 'Improvement rhythm', 'description' => 'Connect objectives, incidents, audits, actions, and management review into one practical cycle.'],
                ],
            ],
            [
                'title' => 'ISO 45001',
                'slug' => 'iso-45001',
                'summary' => 'Occupational health and safety management system support for risk control, consultation, incident learning, and certification readiness.',
                'html' => '<p>ISO 45001 support helps organisations organise safety risk controls, worker consultation, competence, incident response, and monitoring into a clear system.</p><p>Engagements can include a safety system gap review, hazard and risk register structure, consultation evidence, operational controls, internal audits, corrective action tracking, and certification support.</p>',
                'features' => [
                    ['title' => 'Risk controls', 'description' => 'Align hazard identification, risk assessment, controls, inspections, and evidence with the standard.'],
                    ['title' => 'Consultation evidence', 'description' => 'Make worker participation and communication visible through practical records and meeting rhythms.'],
                    ['title' => 'Finding closure', 'description' => 'Track incidents, audits, corrective actions, and improvement items through to verified closure.'],
                ],
            ],
            [
                'title' => 'NDIS Practice Standards',
                'slug' => 'ndis-practice-standards',
                'summary' => 'NDIS registration and audit-readiness support for providers that need policy, evidence, and practice alignment.',
                'html' => '<p>NDIS Practice Standards support focuses on aligning policies, participant safeguards, worker screening, incident processes, complaints, risk, and evidence with registration expectations.</p><p>The work can include evidence mapping, document review, practice gap assessment, corrective action planning, and readiness support before verification or certification audit activity.</p>',
                'features' => [
                    ['title' => 'Evidence mapping', 'description' => 'Connect each requirement to the documents, records, interviews, and practice evidence an auditor may ask for.'],
                    ['title' => 'Policy alignment', 'description' => 'Review and update policies so they match current service delivery rather than sitting apart from operations.'],
                    ['title' => 'Readiness support', 'description' => 'Prepare owners, close gaps, and organise evidence before the audit window.'],
                ],
            ],
            [
                'title' => 'Aged Care Quality Standards',
                'slug' => 'aged-care-quality-standards',
                'summary' => 'Aged care quality review support for policy refresh, evidence organisation, internal review, and continuous improvement.',
                'html' => '<p>Aged Care Quality Standards support helps providers prepare for review activity, refresh policies, organise evidence, and keep improvement actions visible.</p><p>Support can include a current-state review, evidence register, policy and procedure updates, internal audit planning, action tracking, and management review preparation.</p>',
                'features' => [
                    ['title' => 'Current-state review', 'description' => 'Check whether policies, practice evidence, risk controls, and improvement records align with quality expectations.'],
                    ['title' => 'Evidence structure', 'description' => 'Organise records so staff can find what they need during review conversations.'],
                    ['title' => 'Ongoing improvement', 'description' => 'Keep actions, reviews, incidents, feedback, and governance records moving after the review.'],
                ],
            ],
        ];
    }

    private function serviceOffers(): array
    {
        return [
            [
                'title' => 'Gap Assessment',
                'slug' => 'gap-assessment',
                'summary' => 'Review the current system against the selected framework and turn gaps into a prioritised action plan.',
                'html' => '<p>A gap assessment compares your current documents, records, practices, and evidence against the selected standard or framework.</p><p>The output is a practical action plan that separates urgent audit risks from improvement work that can be staged sensibly.</p>',
            ],
            [
                'title' => 'Risk Documentation',
                'slug' => 'risk-documentation',
                'summary' => 'Build or clean up risk registers, controls, obligations, action tracking, and evidence expectations.',
                'html' => '<p>Risk documentation support helps turn scattered notes, templates, and informal controls into usable registers and records.</p><p>This can include risk criteria, obligations, process controls, action tracking, review cadence, and evidence expectations for audit conversations.</p>',
            ],
            [
                'title' => 'Implementation Support',
                'slug' => 'implementation-support',
                'summary' => 'Create the policies, procedures, registers, training records, and operating routines needed to run the system.',
                'html' => '<p>Implementation support builds the working parts of the management system: policies, procedures, registers, forms, responsibilities, training records, and review routines.</p><p>The goal is a system that staff can operate without needing to decode the standard every time a record is needed.</p>',
            ],
            [
                'title' => 'Internal Audit',
                'slug' => 'internal-audit',
                'summary' => 'Plan and run internal audits that test the system, surface useful findings, and prepare the team for external review.',
                'html' => '<p>Internal audit support covers audit planning, interview preparation, evidence review, finding write-up, and corrective action tracking.</p><p>The emphasis is on findings that are specific enough to improve the system and practical enough for owners to close.</p>',
            ],
            [
                'title' => 'Certification Audit Support',
                'slug' => 'certification-audit-support',
                'summary' => 'Prepare for certification activity, organise evidence, support responses, and keep findings moving to closure.',
                'html' => '<p>Certification audit support helps teams prepare evidence, understand likely audit questions, and respond calmly to findings.</p><p>Support can include readiness reviews, evidence packs, stage-one preparation, stage-two support, and corrective action responses after the audit.</p>',
            ],
            [
                'title' => 'Ongoing Maintenance',
                'slug' => 'ongoing-maintenance',
                'summary' => 'Keep the system current after certification through audits, reviews, action tracking, and evidence updates.',
                'html' => '<p>Ongoing maintenance keeps the management system alive after the certificate or review result is achieved.</p><p>Support can include internal audit scheduling, management review preparation, action follow-up, document updates, training record checks, and surveillance audit readiness.</p>',
            ],
        ];
    }

    private function caseStudies(): array
    {
        return [
            [
                'title' => 'Fabrication business prepares ISO 9001 evidence for a tender',
                'slug' => 'fabrication-iso-9001-tender-readiness',
                'category' => 'ISO 9001',
                'summary' => 'An anonymised fabrication team needed quality system evidence organised quickly before a tender deadline.',
                'html' => '<p>A mid-sized fabrication business needed to show a credible ISO 9001 pathway before a tender submission. The existing process knowledge was strong, but evidence was spread across folders, emails, and informal spreadsheets.</p><p>The engagement focused on mapping core processes, cleaning up document control, building a simple action register, and preparing internal audit and management review evidence.</p><p>The team finished with a clearer evidence pack, owners for remaining actions, and a certification pathway that could be explained confidently to the client.</p>',
            ],
            [
                'title' => 'Logistics operator maps ISO 45001 gaps across two depots',
                'slug' => 'logistics-iso-45001-gap-plan',
                'category' => 'ISO 45001',
                'summary' => 'An anonymised logistics operator needed a safety system gap plan that worked across more than one site.',
                'html' => '<p>A transport and logistics operator wanted to understand how close its safety system was to ISO 45001 expectations across two depots.</p><p>The review covered hazard and risk records, consultation evidence, training records, inspections, incidents, contractor controls, and management review inputs.</p><p>The result was a staged implementation plan that separated immediate safety evidence gaps from system improvements that could be built into routine operations.</p>',
            ],
            [
                'title' => 'Aged care provider refreshes quality review evidence',
                'slug' => 'aged-care-quality-standards-maintenance',
                'category' => 'Aged Care Quality Standards',
                'summary' => 'An anonymised aged care provider needed policy refresh and evidence structure before a quality review.',
                'html' => '<p>An aged care provider had an established quality system, but several policies, registers, and improvement records needed review before upcoming external activity.</p><p>The work focused on refreshing policy alignment, organising evidence by requirement, reviewing open actions, and clarifying which records owners needed to maintain.</p><p>The provider finished with a cleaner evidence structure and a maintenance rhythm for audits, reviews, actions, and document updates.</p>',
            ],
        ];
    }

    private function frameworkPage(array $framework): array
    {
        return [
            'title' => $framework['title'],
            'slug' => 'frameworks/'.$framework['slug'],
            'sections' => [
                $this->hero(
                    'Framework',
                    $framework['title'],
                    $framework['summary'],
                    [
                        ['label' => 'Discuss this framework', 'href' => '/contact-us', 'variant' => 'primary'],
                        ['label' => 'View services', 'href' => '/services', 'variant' => 'ghost'],
                    ],
                ),
                [
                    'id' => $framework['slug'].'-overview',
                    'type' => 'richText',
                    'isVisible' => true,
                    'background' => ['color' => 'white'],
                    'eyebrow' => 'Overview',
                    'title' => $framework['title'].' support',
                    'html' => $framework['html'],
                ],
                [
                    'id' => $framework['slug'].'-features',
                    'type' => 'featureGrid',
                    'isVisible' => true,
                    'background' => ['color' => 'light'],
                    'eyebrow' => 'Focus areas',
                    'title' => 'What the work usually covers',
                    'columns' => 3,
                    'features' => $framework['features'],
                ],
                [
                    'id' => $framework['slug'].'-cta',
                    'type' => 'cta',
                    'isVisible' => true,
                    'background' => ['color' => 'dark'],
                    'title' => 'Need a practical '.$framework['title'].' pathway?',
                    'body' => 'Share your current state, audit timing, and driver for the work, and we will help map the next step.',
                    'buttons' => [
                        ['label' => 'Start an enquiry', 'href' => '/contact-us', 'variant' => 'secondary'],
                    ],
                ],
            ],
        ];
    }

    private function frameworksOverviewPage(array $frameworks): array
    {
        return [
            'title' => 'Standards & Frameworks',
            'slug' => 'frameworks',
            'sections' => [
                $this->hero(
                    'Standards & frameworks',
                    'Compliance frameworks translated into practical systems',
                    'Explore the standards we support, what each one covers, and the consulting pathway that turns requirements into owners, controls and evidence.',
                    [
                        ['label' => 'Discuss a framework', 'href' => '/contact-us', 'variant' => 'primary'],
                        ['label' => 'Explore services', 'href' => '/services', 'variant' => 'ghost'],
                    ],
                ),
                [
                    'id' => 'frameworks-list',
                    'type' => 'cardGrid',
                    'isVisible' => true,
                    'background' => ['color' => 'light'],
                    'eyebrow' => 'Framework library',
                    'title' => 'Choose the standard relevant to your organisation',
                    'intro' => 'Each framework page explains its focus, common evidence and the services that normally support readiness.',
                    'variant' => 'open',
                    'cards' => array_map(fn (array $framework): array => [
                        'title' => $framework['title'],
                        'description' => $framework['summary'],
                        'href' => '/frameworks/'.$framework['slug'],
                    ], $frameworks),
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
                [
                    'id' => 'frameworks-cta',
                    'type' => 'cta',
                    'isVisible' => true,
                    'background' => ['color' => 'dark'],
                    'title' => 'Not sure which framework or service comes first?',
                    'body' => 'Share your customer requirement, audit date or current challenge and we will help identify a practical starting point.',
                    'buttons' => [['label' => 'Ask for a recommendation', 'href' => '/contact-us', 'variant' => 'secondary']],
                ],
            ],
        ];
    }

    private function serviceDetailPage(array $service): array
    {
        return [
            'title' => $service['title'],
            'slug' => 'services/'.$service['slug'],
            'sections' => [
                [
                    'id' => $service['slug'].'-overview',
                    'type' => 'richText',
                    'isVisible' => true,
                    'background' => ['color' => 'white'],
                    'eyebrow' => 'Service',
                    'title' => $service['title'],
                    'html' => $service['html'],
                ],
                [
                    'id' => $service['slug'].'-cta',
                    'type' => 'cta',
                    'isVisible' => true,
                    'background' => ['color' => 'dark'],
                    'title' => 'Need '.$service['title'].' support?',
                    'body' => 'Send a short note about the framework, timing, and current evidence. We will help define the right next step.',
                    'buttons' => [
                        ['label' => 'Send an enquiry', 'href' => '/contact-us', 'variant' => 'secondary'],
                    ],
                ],
            ],
        ];
    }

    private function caseStudyPage(array $caseStudy): array
    {
        return [
            'title' => $caseStudy['title'],
            'slug' => 'case-studies/'.$caseStudy['slug'],
            'template' => 'case-study',
            'sections' => [
                [
                    'id' => $caseStudy['slug'].'-detail',
                    'type' => 'richText',
                    'isVisible' => true,
                    'background' => ['color' => 'white'],
                    'eyebrow' => $caseStudy['category'].' case study',
                    'title' => $caseStudy['title'],
                    'html' => $caseStudy['html'],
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
    ): array {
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
        ];
    }
}
