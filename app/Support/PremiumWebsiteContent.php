<?php

namespace App\Support;

use App\Models\Page;

class PremiumWebsiteContent
{
    public static function sync(Page $page): void
    {
        $additions = static::sections()[$page->slug] ?? [];
        if ($additions === []) {
            return;
        }

        $existing = collect($page->sections ?? [])->map(function (array $section) use ($additions, $page): array {
            $default = collect($additions)->firstWhere('id', $section['id'] ?? null);
            if ($default) {
                foreach (['eyebrow', 'title', 'intro', 'body', 'note', 'quote', 'linkLabel', 'href'] as $key) {
                    if (! array_key_exists($key, $section) && array_key_exists($key, $default)) {
                        $section[$key] = $default[$key];
                    }
                }
                $section['labels'] = array_replace($default['labels'] ?? [], $section['labels'] ?? []);
            }

            if (($section['type'] ?? '') === 'cardGrid') {
                $section['cards'] = collect($section['cards'] ?? [])->map(function (array $card): array {
                    if (! empty($card['href']) && ! array_key_exists('linkLabel', $card)) {
                        $card['linkLabel'] = 'Learn more';
                    }

                    return $card;
                })->all();
            }

            if (($section['type'] ?? '') === 'insightList') {
                $section['items'] = collect($section['items'] ?? [])->map(function (array $item): array {
                    if (! empty($item['href']) && ! array_key_exists('linkLabel', $item)) {
                        $item['linkLabel'] = 'Read note';
                    }

                    return $item;
                })->all();
            }

            if (($section['type'] ?? '') === 'contactForm') {
                $section['formLabels'] = array_replace([
                    'eyebrow' => $page->slug === 'home' ? 'Start with a clear conversation' : 'Contact',
                    'frameworkPlaceholder' => 'Select framework',
                    'servicePlaceholder' => 'Select service',
                    'companySizePlaceholder' => 'Select company size',
                    'complianceStatePlaceholder' => 'Select current state',
                    'needDriverPlaceholder' => 'Select driver',
                ], $section['formLabels'] ?? []);
            }

            if (($section['id'] ?? '') === 'services-cta' && ! array_key_exists('eyebrow', $section)) {
                $section['eyebrow'] = 'A focused starting point';
            }
            if (($section['id'] ?? '') === 'frameworks-cta' && ! array_key_exists('eyebrow', $section)) {
                $section['eyebrow'] = 'Framework support';
            }
            if ($page->slug === 'home' && ($section['type'] ?? '') === 'processTimeline') {
                $section['labels'] = array_replace([
                    'stage' => 'Stage',
                    'outcome' => 'Engagement outcome',
                    'selected' => 'Selected',
                ], $section['labels'] ?? []);
                $section['steps'] = collect($section['steps'] ?? [])->map(function (array $step): array {
                    $step['outcome'] ??= $step['description'] ?? '';

                    return $step;
                })->all();
            }

            return $section;
        });
        $existingIds = $existing->pluck('id')->filter()->all();
        $missing = collect($additions)->reject(fn (array $section) => in_array($section['id'], $existingIds, true));

        $page->update(['sections' => $existing->concat($missing)->values()->all()]);
    }

    public static function sections(): array
    {
        return [
            'home' => static::home(),
            'services' => static::services(),
            'frameworks' => static::frameworks(),
            'about-us' => static::about(),
            'case-studies' => static::caseStudies(),
            'services/certification-audit-support' => static::certification(),
        ];
    }

    private static function block(string $id, string $type, array $content): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'isVisible' => true,
            'background' => ['color' => 'white'],
            ...$content,
        ];
    }

    private static function home(): array
    {
        return [
            static::block('home-security-ecosystem', 'securityEcosystem', [
                'title' => 'Security ecosystem',
                'note' => 'Practical advice. Clear ownership. No compliance theatre.',
                'labels' => [
                    'center' => 'Your Organisation',
                    'mobileCenter' => 'Connected operating system',
                    'detail' => 'Connected capability',
                    'outcomes' => 'Engagement outcomes',
                ],
                'items' => [
                    ['id' => 'governance', 'title' => 'Governance', 'description' => 'Clarify accountability, control ownership, reporting and the decisions leaders need to make.'],
                    ['id' => 'risk', 'title' => 'Risk Management', 'description' => 'Identify material risk, prioritise treatment and maintain evidence for proportionate decisions.'],
                    ['id' => 'compliance', 'title' => 'Compliance', 'description' => 'Translate obligations into practical controls, records, reviews and confident assurance.'],
                    ['id' => 'information-security', 'title' => 'Information Security', 'description' => 'Protect information through usable policies, controls, awareness and continual improvement.'],
                ],
                'relatedItems' => [
                    ['title' => 'Understand the risk', 'detail' => 'Scope, obligations and control gaps'],
                    ['title' => 'Build the system', 'detail' => 'Policies, controls, owners and routines'],
                    ['title' => 'Prove it works', 'detail' => 'Evidence, testing and corrective action'],
                ],
            ]),
            static::block('home-trust-strip', 'trustStrip', [
                'title' => 'Trusted, practical support for',
                'items' => [
                    ['title' => 'ISO-aligned programs'],
                    ['title' => 'Evidence-led audits'],
                    ['title' => 'Risk-based decisions'],
                    ['title' => 'Long-term capability'],
                ],
            ]),
            static::block('home-why-showcase', 'featureShowcase', [
                'eyebrow' => 'Why Achieve GRC',
                'title' => 'A working system, not a pile of documents.',
                'body' => 'Frameworks, services, evidence and outcomes connect to one clear promise: practical systems your team can operate, maintain and explain under audit pressure.',
                'linkLabel' => 'How we work',
                'href' => '/about-us',
                'items' => [
                    ['title' => 'Plain-language advice', 'description' => 'We shorten the distance between a requirement and what your team needs to do next.'],
                    ['title' => 'Evidence-first delivery', 'description' => 'Policies, registers, reports, review packs and evidence maps are built to be used, not filed away.'],
                    ['title' => 'Capability that lasts', 'description' => 'Clear owners and review routines keep the system current between audits and after certification.'],
                ],
            ]),
            static::block('home-framework-constellation', 'frameworkConstellation', [
                'eyebrow' => 'Frameworks supported',
                'title' => 'One operating system. Multiple obligations.',
                'intro' => 'Explore how the standards we support connect to a coherent set of controls, owners and evidence.',
                'linkLabel' => 'Explore related support',
                'labels' => [
                    'all' => 'All',
                    'center' => 'Governance, Risk & Compliance',
                    'mobileCenter' => 'Connected operating system',
                    'selected' => 'Selected',
                    'services' => 'Services provided',
                ],
                'items' => [
                    ['id' => 'iso-27001', 'title' => 'ISO/IEC 27001', 'short' => 'ISO/IEC 27001', 'purpose' => 'Establish and continually improve an information security management system built around risk, controls and evidence.', 'categoryLabel' => 'Information Security / Privacy foundation', 'categories' => "information-security\nprivacy", 'services' => "Gap assessment\nISMS implementation\nInternal audit", 'href' => '/services/implementation-support'],
                    ['id' => 'iso-22301', 'title' => 'ISO 22301', 'short' => 'ISO 22301', 'purpose' => 'Build a business continuity management system that protects critical services and improves recovery readiness.', 'categoryLabel' => 'Business Continuity', 'categories' => 'business-continuity', 'services' => "Business impact analysis\nContinuity planning\nExercises and review", 'href' => '/#service-business-continuity'],
                    ['id' => 'nist-csf', 'title' => 'NIST Cybersecurity Framework', 'short' => 'NIST CSF', 'purpose' => 'Organise cybersecurity outcomes across governance, identification, protection, detection, response and recovery.', 'categoryLabel' => 'Information Security', 'categories' => 'information-security', 'services' => "Current-state assessment\nRisk documentation\nControl roadmap", 'href' => '/services/risk-documentation'],
                    ['id' => 'essential-eight', 'title' => 'Essential Eight', 'short' => 'Essential Eight', 'purpose' => 'Prioritise practical mitigation strategies that reduce exposure to common and material cyber threats.', 'categoryLabel' => 'Information Security', 'categories' => 'information-security', 'services' => "Maturity assessment\nImplementation planning\nEvidence review", 'href' => '/services/implementation-support'],
                    ['id' => 'iso-9001', 'title' => 'ISO 9001', 'short' => 'ISO 9001', 'purpose' => 'Create a quality management system focused on reliable processes, customer requirements and continual improvement.', 'categoryLabel' => 'Industry Compliance / Quality', 'categories' => 'industry-compliance', 'services' => "Gap assessment\nQuality system implementation\nCertification support", 'href' => '/frameworks/iso-9001'],
                    ['id' => 'iso-14001', 'title' => 'ISO 14001', 'short' => 'ISO 14001', 'purpose' => 'Manage environmental obligations, operational impacts, controls and improvement objectives through a structured system.', 'categoryLabel' => 'Industry Compliance / Environment', 'categories' => 'industry-compliance', 'services' => "Aspect review\nSystem implementation\nInternal audit", 'href' => '/frameworks/iso-14001'],
                    ['id' => 'iso-45001', 'title' => 'ISO 45001', 'short' => 'ISO 45001', 'purpose' => 'Strengthen health and safety governance through risk controls, consultation, incident learning and assurance.', 'categoryLabel' => 'Industry Compliance / Health & Safety', 'categories' => 'industry-compliance', 'services' => "Safety system review\nRisk controls\nAudit readiness", 'href' => '/frameworks/iso-45001'],
                    ['id' => 'ndis', 'title' => 'NDIS Practice Standards', 'short' => 'NDIS Standards', 'purpose' => 'Align provider governance, safeguards, policies and practice evidence with registration and audit expectations.', 'categoryLabel' => 'Industry Compliance / Care', 'categories' => 'industry-compliance', 'services' => "Evidence mapping\nPolicy review\nReadiness support", 'href' => '/frameworks/ndis-practice-standards'],
                    ['id' => 'aged-care', 'title' => 'Aged Care Quality Standards', 'short' => 'Aged Care Standards', 'purpose' => 'Organise governance, policy evidence, improvement actions and review routines for quality compliance.', 'categoryLabel' => 'Industry Compliance / Care', 'categories' => 'industry-compliance', 'services' => "Current-state review\nPolicy refresh\nEvidence organisation", 'href' => '/frameworks/aged-care-quality-standards'],
                ],
            ]),
            static::block('home-results-story', 'resultStory', [
                'eyebrow' => 'Typical engagement result',
                'title' => 'From scattered evidence to an audit-ready program.',
                'body' => 'A growing organisation needed clearer ownership and reliable evidence before external review. We structured its risk register, connected policies to controls and introduced a practical review rhythm.',
                'quote' => 'Our team could finally see what mattered, who owned it and what evidence proved it.',
                'linkLabel' => 'Read our case studies',
                'href' => '/case-studies',
                'items' => [
                    ['title' => 'Clear ownership', 'description' => 'Control responsibilities mapped to accountable roles.'],
                    ['title' => 'Visible evidence', 'description' => 'Records, registers and review packs organised for assurance.'],
                    ['title' => 'Fewer surprises', 'description' => 'Findings surfaced early enough to take corrective action.'],
                ],
            ]),
        ];
    }

    private static function services(): array
    {
        return [
            static::block('services-orbit', 'serviceOrbit', [
                'eyebrow' => 'Connected GRC capabilities',
                'title' => 'See how the core services work together.',
                'intro' => 'Focus or hover a service to understand its role. Each capability connects to practical implementation, evidence and assurance.',
                'note' => 'Six connected service areas',
                'linkLabel' => 'Explore this service',
                'labels' => [
                    'center' => 'GRC Consulting',
                    'mobileCenter' => 'Central capability',
                    'detail' => 'Selected service',
                ],
                'items' => [
                    ['id' => 'iso-27001', 'title' => 'ISO 27001 Consulting', 'short' => "ISO 27001\nConsulting", 'description' => 'Scope and implement an ISMS with practical controls, clear ownership and evidence aligned to ISO 27001.', 'href' => '/services/implementation-support'],
                    ['id' => 'risk-management', 'title' => 'Risk Management', 'description' => 'Structure risk registers, treatment plans, controls and reporting so decisions remain proportionate and traceable.', 'href' => '/services/risk-documentation'],
                    ['id' => 'compliance-audits', 'title' => 'Compliance Audits', 'description' => 'Test control effectiveness, surface findings early and prepare clear evidence before external review.', 'href' => '/services/internal-audit'],
                    ['id' => 'policy-development', 'title' => 'Policy Development', 'description' => 'Create usable policies, procedures, registers and review routines that teams can operate and maintain.', 'href' => '/services/implementation-support'],
                    ['id' => 'business-continuity', 'title' => 'Business Continuity', 'description' => 'Build recovery responsibilities and continuity practices that protect essential services through disruption.', 'href' => '/#service-business-continuity'],
                    ['id' => 'third-party-risk', 'title' => 'Third-Party Risk Management', 'short' => "Third-Party Risk\nManagement", 'description' => 'Assess critical suppliers, document risk and apply proportionate assurance throughout the relationship.', 'href' => '/#service-risk-third-party'],
                ],
            ]),
            static::block('services-decision-guide', 'serviceDecision', [
                'eyebrow' => 'Service decision guide',
                'title' => 'Start with your current situation.',
                'intro' => 'Choose the statement that sounds familiar. The guide will show the most relevant service and its practical outputs.',
                'linkLabel' => 'Explore this service',
                'items' => [
                    ['title' => 'Gap Assessment', 'sentence' => 'We are not sure where we stand', 'meta' => 'When the current state is unclear', 'description' => 'A structured review of documents, records, controls, and practices against the selected framework, ending with a plain action plan.', 'outputs' => "Current-state review\nGap list\nPriority plan", 'href' => '/services/gap-assessment'],
                    ['title' => 'Risk Documentation', 'sentence' => 'Our risks and documents are messy', 'meta' => 'When records and controls are scattered', 'description' => 'Clean up risk registers, obligations, controls, action tracking, and the evidence needed to prove control.', 'outputs' => "Risk register\nControl map\nAction tracker", 'href' => '/services/risk-documentation'],
                    ['title' => 'Implementation Support', 'sentence' => 'We need to build the system', 'meta' => 'When the system needs to be built', 'description' => 'Build the policies, procedures, forms, registers, responsibilities, and review routines needed to operate the framework.', 'outputs' => "Policies\nRegisters\nReview rhythm", 'href' => '/services/implementation-support'],
                    ['title' => 'Internal Audit', 'sentence' => 'We need to test readiness', 'meta' => 'When readiness must be tested', 'description' => 'Plan and run practical audits that surface findings, owner actions, and closure evidence before external review.', 'outputs' => "Audit plan\nFindings report\nClosure evidence", 'href' => '/services/internal-audit'],
                    ['title' => 'Certification Audit Support', 'sentence' => 'Our audit is coming soon', 'meta' => 'When the audit date is close', 'description' => 'Organise evidence packs, brief process owners, support audit activity, and respond to findings with clarity.', 'outputs' => "Evidence pack\nOwner briefing\nFinding response", 'href' => '/services/certification-audit-support'],
                    ['title' => 'Ongoing Maintenance', 'sentence' => 'We are already certified', 'meta' => 'When certification must stay alive', 'description' => 'Keep documents, records, actions, reviews, audits, and evidence current between formal reviews.', 'outputs' => "Maintenance calendar\nEvidence checks\nUpdate support", 'href' => '/services/ongoing-maintenance'],
                ],
            ]),
            static::block('services-governance-lifecycle', 'governanceLifecycle', [
                'eyebrow' => 'Service lifecycle',
                'title' => 'A connected route from review to maintenance.',
                'intro' => 'Each service can stand alone. Together, they support the full path from understanding the gap to keeping evidence current.',
                'linkLabel' => 'Explore this service',
                'labels' => [
                    'center' => 'Governance Operating Cycle',
                    'mobileCenter' => 'Continuous operating cycle',
                    'stage' => 'Stage',
                    'support' => 'Related consulting support',
                ],
                'items' => [
                    ['id' => 'policy-development', 'title' => 'Policy Development', 'description' => 'Translate requirements and risk decisions into clear policies, procedures and responsibilities.', 'service' => 'Implementation Support', 'href' => '/services/implementation-support'],
                    ['id' => 'control-implementation', 'title' => 'Control Implementation', 'description' => 'Put proportionate controls, records and ownership into the organisation normal operating rhythm.', 'service' => 'Implementation Support', 'href' => '/services/implementation-support'],
                    ['id' => 'monitoring', 'title' => 'Monitoring', 'description' => 'Keep obligations, controls, evidence and action tracking visible between formal reviews.', 'service' => 'Ongoing Maintenance', 'href' => '/services/ongoing-maintenance'],
                    ['id' => 'internal-audit', 'title' => 'Internal Audit', 'description' => 'Test whether the system works, surface useful findings and identify evidence that needs attention.', 'service' => 'Internal Audit', 'href' => '/services/internal-audit'],
                    ['id' => 'management-review', 'title' => 'Management Review', 'description' => 'Give leaders a clear view of performance, risk, findings, resources and improvement priorities.', 'service' => 'Ongoing Maintenance', 'href' => '/services/ongoing-maintenance'],
                    ['id' => 'corrective-actions', 'title' => 'Corrective Actions', 'description' => 'Assign findings, address causes and retain clear closure evidence before the next assurance activity.', 'service' => 'Certification Audit Support', 'href' => '/services/certification-audit-support'],
                    ['id' => 'continuous-improvement', 'title' => 'Continuous Improvement', 'description' => 'Feed lessons, results and changing obligations back into policies, controls and operating routines.', 'service' => 'Ongoing Maintenance', 'href' => '/services/ongoing-maintenance'],
                ],
            ]),
        ];
    }

    private static function frameworks(): array
    {
        return [
            static::block('framework-selector', 'frameworkSelector', [
                'eyebrow' => 'Framework focus',
                'title' => 'See what each standard requires in practice.',
                'intro' => 'Select a framework to review its operational focus and the evidence your organisation will need to make visible.',
                'note' => 'Our framework approach',
                'linkLabel' => 'View framework support',
                'items' => [
                    ['slug' => 'iso-9001', 'title' => 'ISO 9001', 'meta' => 'Quality management', 'description' => 'Support focuses on process control, customer requirements, document control, internal audit, corrective action, and management review.', 'outputs' => "Process maps\nDocument control\nInternal audit\nManagement review\nAction tracking", 'href' => '/frameworks/iso-9001'],
                    ['slug' => 'iso-14001', 'title' => 'ISO 14001', 'meta' => 'Environmental management', 'description' => 'Support focuses on aspects and impacts, legal obligations, operational controls, monitoring, emergency planning, and improvement objectives.', 'outputs' => "Aspect register\nLegal obligations\nControls\nMonitoring\nObjectives", 'href' => '/frameworks/iso-14001'],
                    ['slug' => 'iso-45001', 'title' => 'ISO 45001', 'meta' => 'Health and safety management', 'description' => 'Support focuses on hazards, risk controls, consultation, incidents, competence, contractors, operational controls, and audit evidence.', 'outputs' => "Hazard controls\nConsultation\nIncident learning\nCompetence\nContractors", 'href' => '/frameworks/iso-45001'],
                    ['slug' => 'ndis-practice-standards', 'title' => 'NDIS Practice Standards', 'meta' => 'Registration and safeguards', 'description' => 'Support focuses on policy evidence, participant safeguards, incidents, complaints, risk processes, practice evidence, and readiness mapping.', 'outputs' => "Safeguards\nPolicy evidence\nIncidents\nComplaints\nPractice proof", 'href' => '/frameworks/ndis-practice-standards'],
                    ['slug' => 'aged-care-quality-standards', 'title' => 'Aged Care Quality Standards', 'meta' => 'Quality review readiness', 'description' => 'Support focuses on governance, policy refresh, evidence organisation, improvement actions, reviews, and ongoing compliance rhythm.', 'outputs' => "Governance\nPolicy refresh\nEvidence files\nImprovement actions\nReview rhythm", 'href' => '/frameworks/aged-care-quality-standards'],
                ],
                'relatedItems' => [
                    ['title' => 'Translate', 'description' => 'Clarify obligations'],
                    ['title' => 'Build', 'description' => 'Implement controls'],
                    ['title' => 'Assure', 'description' => 'Test the evidence'],
                    ['title' => 'Maintain', 'description' => 'Keep it current'],
                ],
            ]),
            static::block('framework-evidence-process', 'processTimeline', [
                'eyebrow' => 'Evidence map',
                'title' => 'Every framework becomes a clear proof trail.',
                'intro' => 'See the practical work behind certification or readiness without turning the project into a clause-by-clause exercise.',
                'steps' => [
                    ['title' => 'Translate', 'description' => 'Turn requirements into plain-language obligations, owners, controls and records.'],
                    ['title' => 'Collect', 'description' => 'Find current policies, procedures, registers, reviews, reports and evidence.'],
                    ['title' => 'Build', 'description' => 'Create or improve missing system pieces without adding pointless paperwork.'],
                    ['title' => 'Assure', 'description' => 'Use internal audit, action tracking and reviews to keep evidence ready.'],
                ],
            ]),
            static::block('framework-coverage-explorer', 'coverageExplorer', [
                'eyebrow' => 'Compliance coverage explorer',
                'title' => 'See which services support each framework.',
                'intro' => 'Select a framework or service to isolate the relationships and understand where the work connects.',
                'linkLabel' => 'Explore related support',
                'labels' => [
                    'frameworks' => 'Frameworks',
                    'services' => 'Consulting services',
                    'selectedFramework' => 'Selected framework',
                    'selectedService' => 'Selected service',
                ],
                'items' => [
                    ['id' => 'iso-9001', 'title' => 'ISO 9001', 'description' => 'Quality management support across process control, evidence, audit and improvement.', 'relations' => "gap-assessment\nimplementation\ninternal-audit\ncertification\nmaintenance", 'href' => '/frameworks/iso-9001'],
                    ['id' => 'iso-14001', 'title' => 'ISO 14001', 'description' => 'Environmental management support covering obligations, controls, monitoring and assurance.', 'relations' => "gap-assessment\nrisk-documentation\nimplementation\ninternal-audit\nmaintenance", 'href' => '/frameworks/iso-14001'],
                    ['id' => 'iso-45001', 'title' => 'ISO 45001', 'description' => 'Health and safety system support across hazards, controls, consultation and audit evidence.', 'relations' => "gap-assessment\nrisk-documentation\nimplementation\ninternal-audit\ncertification", 'href' => '/frameworks/iso-45001'],
                    ['id' => 'ndis', 'title' => 'NDIS Practice Standards', 'description' => 'Provider governance, safeguards, policy evidence and readiness support.', 'relations' => "gap-assessment\nrisk-documentation\nimplementation\ninternal-audit", 'href' => '/frameworks/ndis-practice-standards'],
                    ['id' => 'aged-care', 'title' => 'Aged Care Quality Standards', 'description' => 'Governance, policy refresh, evidence organisation and ongoing review support.', 'relations' => "gap-assessment\nimplementation\ninternal-audit\nmaintenance", 'href' => '/frameworks/aged-care-quality-standards'],
                ],
                'relatedItems' => [
                    ['id' => 'gap-assessment', 'title' => 'Gap Assessment', 'description' => 'Compare current evidence and practices against the selected framework.', 'href' => '/services/gap-assessment'],
                    ['id' => 'risk-documentation', 'title' => 'Risk Documentation', 'description' => 'Structure risk, obligations, controls and action tracking.', 'href' => '/services/risk-documentation'],
                    ['id' => 'implementation', 'title' => 'Implementation Support', 'description' => 'Build the policies, controls, registers and operating routines the framework needs.', 'href' => '/services/implementation-support'],
                    ['id' => 'internal-audit', 'title' => 'Internal Audit', 'description' => 'Test the system and surface useful findings before external review.', 'href' => '/services/internal-audit'],
                    ['id' => 'certification', 'title' => 'Certification Support', 'description' => 'Prepare evidence, owners and responses for certification activity.', 'href' => '/services/certification-audit-support'],
                    ['id' => 'maintenance', 'title' => 'Ongoing Maintenance', 'description' => 'Keep documents, evidence, reviews and actions current after assurance.', 'href' => '/services/ongoing-maintenance'],
                ],
            ]),
        ];
    }

    private static function about(): array
    {
        return [
            static::block('about-maturity-model', 'maturityModel', [
                'eyebrow' => 'Security maturity model',
                'title' => 'Understand where the operating system needs to mature next.',
                'intro' => 'Use the progression to compare typical characteristics, common risk and the most useful next step.',
                'linkLabel' => 'Explore the next step',
                'labels' => [
                    'stage' => 'Level',
                    'characteristics' => 'Typical characteristics',
                    'risk' => 'Common risk',
                    'next' => 'Recommended next step',
                    'support' => 'Relevant consulting support',
                ],
                'items' => [
                    ['title' => 'Initial', 'description' => 'Reactive and person-dependent.', 'characteristics' => 'Controls and evidence depend on individual effort, with limited shared structure.', 'risk' => 'Important obligations or actions can be missed when priorities or people change.', 'next' => 'Establish the current state and agree the highest-priority gaps.', 'service' => 'Gap Assessment', 'href' => '/services/gap-assessment'],
                    ['title' => 'Repeatable', 'description' => 'Some routines are documented.', 'characteristics' => 'Core registers and activities exist, but consistency varies between teams or review periods.', 'risk' => 'Evidence quality and control performance remain uneven and difficult to explain.', 'next' => 'Standardise risk, control and action records around clear owners.', 'service' => 'Risk Documentation', 'href' => '/services/risk-documentation'],
                    ['title' => 'Defined', 'description' => 'Roles and controls are established.', 'characteristics' => 'Policies, controls, responsibilities and review routines form a coherent operating system.', 'risk' => 'The design may be sound while practical adoption or evidence still varies.', 'next' => 'Embed controls through training, records, monitoring and management routines.', 'service' => 'Implementation Support', 'href' => '/services/implementation-support'],
                    ['title' => 'Managed', 'description' => 'Performance is measured and reviewed.', 'characteristics' => 'Leaders receive evidence on risk, controls, findings, actions and operating performance.', 'risk' => 'Measures can become reporting exercises unless they support decisions and improvement.', 'next' => 'Use internal audit and review results to test effectiveness and direct action.', 'service' => 'Internal Audit', 'href' => '/services/internal-audit'],
                    ['title' => 'Optimized', 'description' => 'Improvement is continuous.', 'characteristics' => 'Lessons, assurance results and changing obligations routinely improve the system.', 'risk' => 'Maturity can regress if ownership, maintenance and evidence rhythms are not sustained.', 'next' => 'Maintain the cycle and adjust controls as risk, operations and obligations change.', 'service' => 'Ongoing Maintenance', 'href' => '/services/ongoing-maintenance'],
                ],
            ]),
        ];
    }

    private static function caseStudies(): array
    {
        return [
            static::block('case-studies-industry-transformation', 'industryTransformation', [
                'eyebrow' => 'Industry transformation explorer',
                'title' => 'See how practical GRC work changes the operating picture.',
                'intro' => 'These anonymised project patterns use sectors and outcomes represented in our published case studies.',
                'linkLabel' => 'Read the case study',
                'labels' => [
                    'before' => 'Before',
                    'after' => 'After',
                    'change' => 'Structured change',
                    'services' => 'Services used',
                ],
                'items' => [
                    ['title' => 'Manufacturing', 'standard' => 'ISO 9001', 'description' => 'A fabrication team needed a credible quality-system pathway and organised evidence before a tender deadline.', 'before' => "Evidence spread across folders, emails and spreadsheets\nStrong process knowledge without a clear proof trail\nRemaining certification actions were difficult to explain", 'after' => "Core processes and document controls mapped\nA simple action register with accountable owners\nA clearer evidence pack and certification pathway", 'services' => "Gap assessment\nImplementation support\nAudit preparation", 'href' => '/case-studies/fabrication-iso-9001-tender-readiness'],
                    ['title' => 'Transport & Logistics', 'standard' => 'ISO 45001', 'description' => 'A two-depot operator needed to understand its safety-system gaps and separate urgent evidence work from staged improvement.', 'before' => "Safety evidence varied between two depots\nHazard, training and contractor records needed review\nImmediate gaps and longer-term improvements were mixed together", 'after' => "Current evidence reviewed across both locations\nImmediate assurance gaps clearly prioritised\nA staged implementation plan connected to routine operations", 'services' => "Gap assessment\nRisk documentation\nImplementation planning", 'href' => '/case-studies/logistics-iso-45001-gap-plan'],
                    ['title' => 'Aged Care', 'standard' => 'Aged Care Quality Standards', 'description' => 'An established provider needed refreshed policies and a cleaner evidence structure before external quality activity.', 'before' => "Policies and registers needed scheduled review\nEvidence was not consistently organised by requirement\nOpen actions and record ownership needed clarification", 'after' => "Policy alignment refreshed\nEvidence organised around review expectations\nA maintenance rhythm for audits, actions and updates", 'services' => "Policy review\nEvidence organisation\nOngoing maintenance", 'href' => '/case-studies/aged-care-quality-standards-maintenance'],
                ],
            ]),
        ];
    }

    private static function certification(): array
    {
        return [
            static::block('certification-readiness-pathway', 'certificationPathway', [
                'eyebrow' => 'Path to certification and trust',
                'title' => 'Make every milestone visible before the audit begins.',
                'intro' => 'The pathway does not promise instant certification. It makes the required work, evidence and decisions easier to understand and manage.',
                'linkLabel' => 'Discuss certification readiness',
                'href' => '/contact-us',
                'labels' => [
                    'milestone' => 'Milestone',
                    'deliverable' => 'Typical deliverable',
                    'milestoneOutcome' => 'Milestone outcome',
                ],
                'items' => [
                    ['title' => 'Scope Definition', 'description' => 'Confirm the framework, boundaries, sites, processes, interested parties and target audit timing.', 'deliverable' => 'Agreed scope and engagement plan', 'outcome' => 'Everyone understands what the system and audit will cover.'],
                    ['title' => 'Gap Assessment', 'description' => 'Compare current documents, practices and records with the selected framework.', 'deliverable' => 'Prioritised gap and action plan', 'outcome' => 'Urgent readiness issues are separated from staged improvement work.'],
                    ['title' => 'Risk Assessment', 'description' => 'Structure material risks, criteria, treatment decisions and control expectations.', 'deliverable' => 'Risk register and treatment priorities', 'outcome' => 'Controls and resources are connected to proportionate risk decisions.'],
                    ['title' => 'Policy & Control Implementation', 'description' => 'Build the policies, controls, responsibilities, forms and routines needed to operate the system.', 'deliverable' => 'Working management-system controls', 'outcome' => 'Teams have usable requirements and clear ownership.'],
                    ['title' => 'Evidence Collection', 'description' => 'Organise records, reviews, registers, training and operating evidence around the audit scope.', 'deliverable' => 'Structured evidence pack', 'outcome' => 'Process owners can find and explain the proof behind each control.'],
                    ['title' => 'Internal Audit', 'description' => 'Test the system, document findings and track corrective actions before external review.', 'deliverable' => 'Audit report and closure evidence', 'outcome' => 'Weaknesses are surfaced while there is still time to respond.'],
                    ['title' => 'Management Review', 'description' => 'Review performance, risk, findings, resources, objectives and improvement priorities.', 'deliverable' => 'Management review record and decisions', 'outcome' => 'Leadership oversight and required decisions are visible.'],
                    ['title' => 'Certification & Improvement', 'description' => 'Support certification activity, respond to findings and maintain the system after the audit.', 'deliverable' => 'Audit support and maintenance rhythm', 'outcome' => 'Assurance becomes an operating cycle rather than a one-time event.'],
                ],
            ]),
        ];
    }
}
