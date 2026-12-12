<?php

namespace App\Support;

use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;

class PublicWebsiteContent
{
    public function __construct(private readonly ?string $onlySlug = null) {}

    public static function initialize(Page $page): void
    {
        (new self($page->slug))->apply();
    }

    public function apply(): void
    {
        if ($this->onlySlug === null && Schema::hasTable('site_settings')) {
            $settings = SiteSetting::query()->first();

            if ($settings) {
                $content = $settings->content ?? [];
                data_set($content, 'brand.name', 'Achieve GRC Consultants');
                data_set($content, 'brand.short_name', 'Achieve GRC');
                data_set($content, 'brand.suffix', 'Consultants');
                data_set($content, 'footer.summary', 'Practical governance, risk and compliance systems your team can operate, explain and improve.');
                data_set($content, 'footer.tagline', 'Protecting what matters through compliance.');
                data_set($content, 'footer.copyright', 'Achieve GRC Consultants. All rights reserved.');
                data_set($content, 'navigation.footer_items', [
                    ['label' => 'Home', 'href' => '/'],
                    ['label' => 'Frameworks', 'href' => '/frameworks'],
                    ['label' => 'Services', 'href' => '/services'],
                    ['label' => 'About Us', 'href' => '/about-us'],
                    ['label' => 'Contact', 'href' => '/contact-us'],
                ]);

                if (blank(data_get($content, 'contact.email'))) {
                    data_set($content, 'contact.email', 'hello@achievegrc.com');
                }

                $settings->update(['content' => $content]);
            }
        }

        $this->updatePage('home', [
            'seo' => [
                'metaTitle' => 'Achieve GRC Consultants | Practical Governance, Risk and Compliance',
                'metaDescription' => 'Achieve GRC Consultants helps organisations turn compliance obligations into practical, proportionate and audit-ready systems.',
            ],
            'sections' => [
                'iso-consulting-services-hero' => [
                    'eyebrow' => 'Governance. Risk. Compliance.',
                    'title' => 'Helping organisations turn compliance obligations into practical systems.',
                    'subtitle' => 'Achieve GRC Consultants partners with organisations to build governance, risk and compliance systems that are practical, proportionate and audit-ready.',
                    'buttons' => [
                        ['label' => 'Book a consultation', 'href' => '/contact-us', 'variant' => 'primary'],
                        ['label' => 'About us', 'href' => '/about-us', 'variant' => 'ghost'],
                    ],
                ],
                'home-trust-strip' => [
                    'title' => 'Practical support for confident decisions',
                    'items' => [
                        ['title' => 'Practical advice that fits the real world'],
                        ['title' => 'Clear ownership at every level'],
                        ['title' => 'Audit-ready evidence you can rely on'],
                    ],
                ],
                'home-offers' => [
                    'eyebrow' => 'Practical support',
                    'title' => 'Services',
                    'intro' => 'Assess, implement, audit and maintain practical governance, risk and compliance systems.',
                ],
                'home-why-showcase' => [
                    'eyebrow' => 'About Achieve GRC',
                    'title' => 'Practical systems. Confident outcomes.',
                    'body' => 'We provide practical guidance and hands-on support so organisations can meet obligations, strengthen controls and be ready when it matters.',
                    'linkLabel' => 'Learn more about us',
                    'href' => '/about-us',
                ],
                'home-framework-constellation' => [
                    'eyebrow' => 'Standards made practical',
                    'title' => 'Frameworks',
                    'intro' => 'Build systems that meet ISO and industry requirements without unnecessary complexity.',
                ],
                'home-process' => [
                    'eyebrow' => 'Continuous improvement',
                    'title' => 'A better system, every cycle.',
                    'intro' => 'The official ISO Plan–Do–Check–Act cycle keeps your management system useful, measurable and current.',
                    'steps' => [
                        ['title' => 'Plan', 'description' => 'Understand context, obligations and objectives.'],
                        ['title' => 'Do', 'description' => 'Implement practical controls and build capability.'],
                        ['title' => 'Check', 'description' => 'Monitor performance and evaluate results.'],
                        ['title' => 'Act', 'description' => 'Improve processes and strengthen controls.'],
                    ],
                ],
                'contact' => [
                    'title' => 'Ready to strengthen your GRC system?',
                    'body' => 'Book a consultation to discuss your goals, challenges and next steps.',
                    'submitLabel' => 'Book a consultation',
                ],
            ],
        ]);

        $this->updatePage('frameworks', [
            'seo' => [
                'metaTitle' => 'Frameworks',
                'metaDescription' => 'Explore practical support for ISO and industry compliance frameworks.',
            ],
            'sections' => [
                'compliance-frameworks-translated-into-practical-systems-hero' => [
                    'eyebrow' => 'Framework navigator',
                    'title' => 'Turn standards into a system that works.',
                    'subtitle' => 'We help organisations interpret, implement and maintain the standards that matter—turning complex requirements into practical controls and better outcomes.',
                ],
                'framework-selector' => [
                    'eyebrow' => 'Explore frameworks',
                    'title' => 'Find the framework that fits your obligations.',
                    'intro' => 'Filter the published catalogue and open a framework to see where it fits and what it helps establish.',
                ],
                'framework-coverage-explorer' => [
                    'eyebrow' => 'Align. Simplify. Act.',
                    'title' => 'One system. Multiple obligations.',
                    'intro' => 'Different standards often ask for the same underlying disciplines. We map them into one practical control system so your team can focus on what matters.',
                ],
                'frameworks-cta' => [
                    'title' => 'Ready to strengthen your system?',
                    'body' => 'Book a consultation to discuss your goals, challenges and next steps.',
                    'buttons' => [['label' => 'Book a consultation', 'href' => '/contact-us', 'variant' => 'primary']],
                ],
            ],
        ]);

        $this->updatePage('services', [
            'seo' => [
                'metaTitle' => 'Services',
                'metaDescription' => 'Explore practical GRC services shaped around your organisation and its current stage.',
            ],
            'sections' => [
                'services-hero' => [
                    'eyebrow' => 'Practical GRC support',
                    'title' => 'Practical GRC support, shaped around you.',
                    'subtitle' => 'We help organisations build, strengthen and sustain governance, risk and compliance systems that are practical, proportionate and audit-ready.',
                ],
                'services-grid' => [
                    'eyebrow' => 'Services',
                    'title' => 'Where do you need support?',
                    'intro' => 'Choose a service to see the practical outcomes and a typical pathway.',
                ],
                'services-process' => [
                    'eyebrow' => 'Our approach',
                    'title' => 'A continuous improvement partnership.',
                    'intro' => 'Plan, Do, Check and Act connect every engagement to measurable improvement.',
                    'steps' => [
                        ['title' => 'Plan', 'description' => 'Understand context, stakeholders and objectives.'],
                        ['title' => 'Do', 'description' => 'Implement controls, documentation and capability.'],
                        ['title' => 'Check', 'description' => 'Monitor performance and test whether the system works.'],
                        ['title' => 'Act', 'description' => 'Close gaps and strengthen the system continuously.'],
                    ],
                ],
                'services-cta' => [
                    'title' => 'Ready to strengthen your GRC system?',
                    'body' => 'Book a consultation to discuss your goals, challenges and next steps.',
                    'buttons' => [['label' => 'Book a consultation', 'href' => '/contact-us', 'variant' => 'primary']],
                ],
            ],
        ]);

        $this->updatePage('about-us', [
            'seo' => [
                'metaTitle' => 'About Us',
                'metaDescription' => 'Learn how Achieve GRC Consultants turns obligations into practical systems and confident outcomes.',
            ],
            'sections' => [
                'a-calm-consulting-partner-for-high-stakes-compliance-work-hero' => [
                    'eyebrow' => 'About Achieve GRC',
                    'title' => 'Protecting what matters through practical compliance.',
                    'subtitle' => 'Achieve GRC turns governance, risk and compliance obligations into clear systems and confident decisions—so your organisation can move forward with assurance.',
                ],
                'about-story' => [
                    'eyebrow' => 'Our story',
                    'title' => 'Clarity before complexity.',
                    'items' => [
                        ['title' => 'Listen', 'description' => 'We start by understanding your context, obligations, pressures and priorities.'],
                        ['title' => 'Translate', 'description' => 'We interpret obligations through a practical lens and focus on what will make the biggest difference.'],
                        ['title' => 'Embed', 'description' => 'We build clear ownership, useful evidence and routines that work in the real world.'],
                    ],
                ],
                'about-values' => [
                    'eyebrow' => 'Our principles',
                    'title' => 'What guides our work.',
                    'features' => [
                        ['title' => 'Practical by design', 'description' => 'We focus on what is necessary and proportionate—creating systems that work in the real world.'],
                        ['title' => 'Clear ownership', 'description' => 'We define roles, clarify responsibilities and build confidence.'],
                        ['title' => 'Built to last', 'description' => 'We embed systems that adapt, improve and stand up to change.'],
                    ],
                ],
                'about-partnership' => [
                    'id' => 'about-partnership',
                    'type' => 'processTimeline',
                    'isVisible' => true,
                    'eyebrow' => 'How we partner',
                    'title' => 'A practical path to stronger GRC.',
                    'steps' => [
                        ['title' => 'Understand context', 'description' => 'We learn your business, risks, obligations and priorities.'],
                        ['title' => 'Shape the system', 'description' => 'We design practical frameworks and controls aligned to your context.'],
                        ['title' => 'Build capability', 'description' => 'We implement, document and equip your people to succeed.'],
                        ['title' => 'Improve continuously', 'description' => 'We monitor, review and refine to keep your system effective.'],
                    ],
                ],
                'contact' => ['submitLabel' => 'Book a consultation'],
            ],
        ]);

        $this->updatePage('contact-us', [
            'seo' => [
                'metaTitle' => 'Contact',
                'metaDescription' => 'Start a practical conversation with Achieve GRC Consultants.',
            ],
            'sections' => [
                'speak-with-a-compliance-consultant-hero' => [
                    'eyebrow' => 'Start a conversation',
                    'title' => 'Let’s make compliance clearer.',
                    'subtitle' => 'Tell us about your goals, challenges and priorities. We’ll listen carefully and share practical ideas for where to focus next.',
                ],
                'contact' => [
                    'title' => 'Tell us what you are working towards.',
                    'body' => 'A few practical details help us prepare a useful first conversation.',
                    'submitLabel' => 'Send enquiry',
                ],
            ],
        ]);
    }

    private function updatePage(string $slug, array $changes): void
    {
        if (($this->onlySlug !== null && $this->onlySlug !== $slug) || ! Schema::hasTable('pages')) {
            return;
        }

        $page = Page::query()->where('slug', $slug)->first();

        if (! $page) {
            return;
        }

        $sections = collect($page->sections ?? []);

        foreach ($changes['sections'] ?? [] as $id => $sectionChanges) {
            $index = $sections->search(fn (array $section): bool => ($section['id'] ?? null) === $id);

            if ($index === false) {
                $sections->push([
                    'id' => $id,
                    'type' => $sectionChanges['type'] ?? 'richText',
                    'isVisible' => true,
                    ...$sectionChanges,
                ]);

                continue;
            }

            $sections->put($index, [...$sections->get($index), ...$sectionChanges]);
        }

        $page->update([
            'seo' => [...($page->seo ?? []), ...($changes['seo'] ?? [])],
            'sections' => $sections->values()->all(),
        ]);
    }
}
