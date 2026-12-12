<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Support\PremiumWebsiteContent;
use App\Support\PublicWebsiteContent;
use Illuminate\Database\Seeder;

class ServicePageDetailSeeder extends Seeder
{
    public function run(): void
    {
        $services = $this->services();

        $this->updateOverview($services);

        foreach ($services as $service) {
            Page::withTrashed()->firstOrCreate(
                ['slug' => 'services/'.$service['slug']],
                [
                    'title' => $service['title'],
                    'template' => 'standard',
                    'status' => 'published',
                    'seo' => [
                        'metaTitle' => $service['title'],
                        'metaDescription' => $service['summary'],
                    ],
                    'sections' => $this->detailSections($service),
                    'published_at' => now(),
                ],
            );
        }
    }

    private function updateOverview(array $services): void
    {
        $page = Page::withTrashed()->firstOrCreate(
            ['slug' => 'services'],
            [
                'title' => 'Services',
                'template' => 'landing',
                'status' => 'published',
                'seo' => [
                    'metaTitle' => 'Compliance Consulting Services',
                    'metaDescription' => 'Gap assessment, risk documentation, implementation, internal audit, certification support, and ongoing maintenance explained in plain language.',
                ],
                'sections' => [
                    [
                        'id' => 'services-hero',
                        'type' => 'hero',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'eyebrow' => 'Services',
                        'title' => 'Practical compliance support, from first gap to ongoing maintenance',
                        'subtitle' => 'Each service is designed to give you a clear next step: what is missing, what needs to be built, who owns it, and what evidence proves the system is working.',
                        'body' => 'Choose targeted help for one problem area or combine services into a full certification pathway.',
                        'buttons' => [
                            ['label' => 'Start with a gap review', 'href' => '/contact-us', 'variant' => 'primary'],
                            ['label' => 'Compare the services', 'href' => '#services-grid', 'variant' => 'ghost'],
                        ],
                    ],
                    [
                        'id' => 'services-grid',
                        'type' => 'cardGrid',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'eyebrow' => 'What we offer',
                        'title' => 'Choose the support that matches your current stage',
                        'intro' => 'These services are not abstract consulting labels. Each one produces practical outputs you can use with staff, management, clients, tender panels, and auditors.',
                        'variant' => 'boxed',
                        'cards' => array_map(
                            fn (array $service): array => [
                                'title' => $service['title'],
                                'description' => $service['summary'],
                                'href' => '/services/'.$service['slug'],
                            ],
                            $services,
                        ),
                    ],
                    [
                        'id' => 'services-outcomes',
                        'type' => 'featureGrid',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'eyebrow' => 'What customers receive',
                        'title' => 'Clear outputs, not vague advice',
                        'intro' => 'The work is structured around tangible deliverables so your team knows what changed and what to do next.',
                        'columns' => 3,
                        'features' => [
                            ['title' => 'A visible action plan', 'description' => 'Gaps become prioritised actions with owners, timeframes, and evidence expectations.'],
                            ['title' => 'Usable documents and registers', 'description' => 'Policies, procedures, risk registers, audit tools, and review templates are built around how your organisation works.'],
                            ['title' => 'Audit-ready evidence', 'description' => 'Records are organised so staff can explain the system and produce proof without a last-minute scramble.'],
                        ],
                    ],
                    [
                        'id' => 'services-process',
                        'type' => 'processTimeline',
                        'isVisible' => true,
                        'background' => ['color' => 'light'],
                        'eyebrow' => 'Pathway',
                        'title' => 'How the services connect',
                        'intro' => 'Most clients move through these stages, but you can also start at the point that matches your current system.',
                        'steps' => [
                            ['title' => 'Understand the gap', 'description' => 'Review the current system, evidence, responsibilities, and deadline pressure.'],
                            ['title' => 'Build what is missing', 'description' => 'Create or refine the documents, registers, controls, and review routines needed for the selected framework.'],
                            ['title' => 'Test the system', 'description' => 'Run internal audit checks, close findings, and prepare staff for external review questions.'],
                            ['title' => 'Maintain the rhythm', 'description' => 'Keep audits, reviews, actions, evidence updates, and improvement items active after certification or review.'],
                        ],
                    ],
                    [
                        'id' => 'services-faq',
                        'type' => 'faq',
                        'isVisible' => true,
                        'background' => ['color' => 'white'],
                        'title' => 'Service questions',
                        'items' => [
                            ['question' => 'Do we need every service?', 'answer' => 'No. If you already have a working system, you may only need internal audit, certification support, or maintenance. If you are starting from scattered documents, a gap assessment and implementation support usually come first.'],
                            ['question' => 'Can these services apply to ISO, NDIS, and aged care?', 'answer' => 'Yes. The framework changes the requirements, but the method stays practical: understand the gap, build the evidence, test the system, and keep it maintained.'],
                            ['question' => 'Will you replace our existing documents?', 'answer' => 'Only where needed. The aim is to reuse what works, simplify what is unclear, and build missing evidence without creating unnecessary paperwork.'],
                        ],
                    ],
                    [
                        'id' => 'services-cta',
                        'type' => 'cta',
                        'isVisible' => true,
                        'background' => ['color' => 'dark'],
                        'title' => 'Not sure which service you need?',
                        'body' => 'Send a short note about your framework, deadline, and current system. We will help identify the right starting point.',
                        'buttons' => [
                            ['label' => 'Ask for guidance', 'href' => '/contact-us', 'variant' => 'secondary'],
                        ],
                    ],
                ],
                'published_at' => now(),
            ],
        );
        if ($page->wasRecentlyCreated) {
            PremiumWebsiteContent::sync($page);
            PublicWebsiteContent::initialize($page);
        }
    }

    private function detailSections(array $service): array
    {
        return [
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
                'id' => $service['slug'].'-deliverables',
                'type' => 'featureGrid',
                'isVisible' => true,
                'background' => ['color' => 'light'],
                'eyebrow' => 'What is included',
                'title' => 'What you get from this service',
                'intro' => $service['deliverableIntro'],
                'columns' => 3,
                'features' => $service['deliverables'],
            ],
            [
                'id' => $service['slug'].'-process',
                'type' => 'processTimeline',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'eyebrow' => 'How it works',
                'title' => 'A clear path from start to useful output',
                'intro' => 'The engagement is paced so your team can make decisions, review outputs, and understand what happens next.',
                'steps' => $service['steps'],
            ],
            [
                'id' => $service['slug'].'-cta',
                'type' => 'cta',
                'isVisible' => true,
                'background' => ['color' => 'dark'],
                'title' => 'Need '.$service['title'].' support?',
                'body' => $service['cta'],
                'buttons' => [
                    ['label' => 'Send an enquiry', 'href' => '/contact-us', 'variant' => 'secondary'],
                ],
            ],
        ];
    }

    private function services(): array
    {
        return [
            [
                'title' => 'Gap Assessment',
                'slug' => 'gap-assessment',
                'summary' => 'A structured review of your current documents, records, controls, and practices against the selected framework, ending with a plain-language action plan.',
                'html' => '<p>A gap assessment is the best starting point when you are unsure how close your current system is to ISO certification, NDIS registration, aged care review expectations, or a client requirement.</p><p>We review the documents and evidence you already have, compare them with the selected framework, and identify what is missing, weak, duplicated, or unclear. The focus is practical: what needs to be fixed first, what can wait, and what evidence will prove the system is working.</p><p>You finish with a prioritised action plan that separates urgent audit risks from improvement work that can be staged sensibly.</p>',
                'deliverableIntro' => 'The output helps management understand the true current state before committing to implementation work.',
                'deliverables' => [
                    ['title' => 'Current-state review', 'description' => 'A review of existing policies, procedures, registers, records, responsibilities, and evidence against the selected framework.'],
                    ['title' => 'Gap and risk list', 'description' => 'A clear list of missing, incomplete, outdated, or weak areas that could affect audit readiness or client confidence.'],
                    ['title' => 'Prioritised action plan', 'description' => 'Recommended actions grouped by urgency, owner, likely effort, and the evidence needed for closure.'],
                ],
                'steps' => [
                    ['title' => 'Confirm scope', 'description' => 'Agree the framework, sites, processes, deadline, and reason for the review.'],
                    ['title' => 'Review evidence', 'description' => 'Check documents, records, registers, reports, and operating practices against requirements.'],
                    ['title' => 'Map gaps', 'description' => 'Separate critical audit risks from minor improvements and duplicate documentation.'],
                    ['title' => 'Present next steps', 'description' => 'Walk through the action plan so your team understands what to fix and why.'],
                ],
                'cta' => 'Tell us the framework, deadline, and what documents you already have. We will help you understand the real gap.',
            ],
            [
                'title' => 'Risk Documentation',
                'slug' => 'risk-documentation',
                'summary' => 'Practical support to build or clean up risk registers, controls, obligations, action tracking, and evidence expectations.',
                'html' => '<p>Risk documentation turns informal knowledge into a system your team can maintain and an auditor can follow. This service is useful when risk registers are incomplete, controls are not linked to evidence, obligations are unclear, or actions are tracked across too many spreadsheets.</p><p>We help define risk criteria, document controls, connect obligations to actions, and create registers that support decision-making rather than becoming paperwork for its own sake.</p><p>The goal is a set of risk and control records that are clear, current, and connected to the way work actually happens.</p>',
                'deliverableIntro' => 'The work gives your team a cleaner way to record, review, and prove control of key risks.',
                'deliverables' => [
                    ['title' => 'Risk register structure', 'description' => 'A practical register with risk categories, ratings, controls, owners, review dates, and evidence links.'],
                    ['title' => 'Control and obligation mapping', 'description' => 'A clear link between framework requirements, legal or client obligations, operating controls, and records.'],
                    ['title' => 'Action tracking method', 'description' => 'A simple way to track corrective actions, improvement items, due dates, and closure evidence.'],
                ],
                'steps' => [
                    ['title' => 'Collect current records', 'description' => 'Review existing risk lists, incidents, obligations, audits, procedures, and spreadsheets.'],
                    ['title' => 'Define the structure', 'description' => 'Agree rating criteria, categories, controls, owners, and review rhythm.'],
                    ['title' => 'Build or clean registers', 'description' => 'Create usable risk, obligation, control, or action registers with clear evidence expectations.'],
                    ['title' => 'Handover the rhythm', 'description' => 'Show owners how to update, review, and use the registers in normal operations.'],
                ],
                'cta' => 'Share what registers or spreadsheets you currently use. We will help turn them into a controlled system.',
            ],
            [
                'title' => 'Implementation Support',
                'slug' => 'implementation-support',
                'summary' => 'Hands-on help to build the policies, procedures, registers, training records, and review routines needed to operate the management system.',
                'html' => '<p>Implementation support is for organisations that know what framework they need but do not yet have the working system in place. We help build the practical parts: documents, registers, forms, responsibilities, training records, review routines, and evidence expectations.</p><p>The work is paced around decisions your team can make. We avoid unnecessary document volume and focus on what staff need to do, what records must be kept, and how management can show the system is being reviewed and improved.</p><p>You finish with a management system that is easier to run, explain, and maintain.</p>',
                'deliverableIntro' => 'This service turns the action plan into usable system components and operating routines.',
                'deliverables' => [
                    ['title' => 'Policies and procedures', 'description' => 'Right-sized documents that describe responsibilities, controls, workflows, and review expectations.'],
                    ['title' => 'Registers and forms', 'description' => 'Practical tools for risks, obligations, incidents, training, audits, actions, suppliers, and management review.'],
                    ['title' => 'Implementation rhythm', 'description' => 'A clear rollout sequence so owners know what to use, when to update it, and what evidence to keep.'],
                ],
                'steps' => [
                    ['title' => 'Prioritise build items', 'description' => 'Confirm what must be created first based on audit risk, deadline, and current evidence.'],
                    ['title' => 'Draft practical tools', 'description' => 'Prepare documents, registers, forms, and templates that fit the organisation.'],
                    ['title' => 'Review with owners', 'description' => 'Refine content with the people who will use and maintain the system.'],
                    ['title' => 'Embed and handover', 'description' => 'Set up the review rhythm, action tracking, and evidence expectations before audit preparation.'],
                ],
                'cta' => 'Tell us what framework you are implementing and what you already have. We will help build the missing pieces.',
            ],
            [
                'title' => 'Internal Audit',
                'slug' => 'internal-audit',
                'summary' => 'Plan and run internal audits that test the system, identify useful findings, and prepare the team for external review.',
                'html' => '<p>Internal audit support helps you check whether the system is actually working before an external auditor, client, or regulator asks for evidence. The audit is not just a checklist exercise; it tests whether processes are understood, records are available, actions are closed, and controls are operating.</p><p>We can help prepare the audit plan, review evidence, interview process owners, write findings, and structure corrective actions that are clear enough to close.</p><p>The outcome is a useful audit record and a practical improvement list, not a confusing report that sits unused.</p>',
                'deliverableIntro' => 'The work gives you a defensible audit trail and clear findings your team can act on.',
                'deliverables' => [
                    ['title' => 'Audit plan and criteria', 'description' => 'A scoped audit schedule covering relevant clauses, processes, sites, documents, and evidence.'],
                    ['title' => 'Audit findings', 'description' => 'Clear findings with evidence references, risk context, and practical recommendations.'],
                    ['title' => 'Corrective action support', 'description' => 'Actions framed with owners, due dates, root cause thinking, and closure evidence.'],
                ],
                'steps' => [
                    ['title' => 'Set audit scope', 'description' => 'Confirm the framework, processes, sites, and timing for the internal audit.'],
                    ['title' => 'Review and interview', 'description' => 'Check records and speak with owners to test whether controls are operating.'],
                    ['title' => 'Write findings', 'description' => 'Document nonconformities, observations, strengths, and improvement actions.'],
                    ['title' => 'Support closure', 'description' => 'Help owners understand what evidence is needed to close findings properly.'],
                ],
                'cta' => 'If your external audit or review is approaching, an internal audit can show what still needs attention.',
            ],
            [
                'title' => 'Certification Audit Support',
                'slug' => 'certification-audit-support',
                'summary' => 'Preparation and support for certification or external audit activity, including evidence organisation, owner briefings, and finding responses.',
                'html' => '<p>Certification audit support is for teams that need to feel prepared before the auditor arrives. We help organise evidence, brief process owners, check likely audit questions, and make sure open actions are visible before external review.</p><p>Support can cover stage-one preparation, stage-two readiness, evidence packs, staff briefing, audit-day support, and responses to findings after the audit.</p><p>The focus is calm preparation: knowing where evidence is, who can explain each process, and how to respond if the auditor raises a finding.</p>',
                'deliverableIntro' => 'This service helps the organisation move from “we think we are ready” to a clear, evidence-backed audit position.',
                'deliverables' => [
                    ['title' => 'Readiness check', 'description' => 'A final review of required records, open actions, management review, internal audit, and evidence availability.'],
                    ['title' => 'Evidence pack structure', 'description' => 'A practical way to organise documents and records so owners can find proof quickly.'],
                    ['title' => 'Audit response support', 'description' => 'Help interpreting findings, preparing corrective action responses, and tracking closure evidence.'],
                ],
                'steps' => [
                    ['title' => 'Confirm audit requirements', 'description' => 'Review audit dates, scope, framework, auditor expectations, and known risks.'],
                    ['title' => 'Prepare evidence', 'description' => 'Organise documents, records, action logs, internal audit, and management review outputs.'],
                    ['title' => 'Brief process owners', 'description' => 'Help staff understand likely questions and how to explain their part of the system.'],
                    ['title' => 'Respond to findings', 'description' => 'Translate findings into corrective actions and evidence that can be accepted for closure.'],
                ],
                'cta' => 'Send your audit date, framework, and current evidence status. We will help prepare the right support plan.',
            ],
            [
                'title' => 'Ongoing Maintenance',
                'slug' => 'ongoing-maintenance',
                'summary' => 'Scheduled support to keep the system current after certification through audits, reviews, action tracking, document updates, and evidence checks.',
                'html' => '<p>Ongoing maintenance keeps the management system alive after the certificate or review result is achieved. Many organisations pass an audit and then lose momentum: documents drift, actions stay open, reviews are missed, and evidence becomes hard to find.</p><p>This service provides a regular rhythm for checking records, updating documents, preparing internal audits, supporting management reviews, and keeping improvement actions visible.</p><p>The aim is to make the next audit easier because the system has been maintained throughout the year, not rebuilt at the last minute.</p>',
                'deliverableIntro' => 'Maintenance support helps certified or reviewed organisations keep evidence current and reduce future audit pressure.',
                'deliverables' => [
                    ['title' => 'Maintenance calendar', 'description' => 'A schedule for audits, reviews, document updates, action checks, training records, and surveillance readiness.'],
                    ['title' => 'Evidence health checks', 'description' => 'Periodic checks of registers, records, actions, reviews, incidents, and improvement evidence.'],
                    ['title' => 'Update and review support', 'description' => 'Help refreshing documents, preparing management review inputs, and keeping actions moving.'],
                ],
                'steps' => [
                    ['title' => 'Set the rhythm', 'description' => 'Agree monthly, quarterly, or annual maintenance activities based on the framework and audit cycle.'],
                    ['title' => 'Check evidence', 'description' => 'Review records, registers, actions, audits, management review inputs, and open issues.'],
                    ['title' => 'Update the system', 'description' => 'Refresh documents, controls, responsibilities, and registers where the business has changed.'],
                    ['title' => 'Prepare the next review', 'description' => 'Keep the system ready for surveillance audits, client requests, or regulator review.'],
                ],
                'cta' => 'If your system is already certified or reviewed, maintenance support can keep it ready without another last-minute scramble.',
            ],
        ];
    }
}
