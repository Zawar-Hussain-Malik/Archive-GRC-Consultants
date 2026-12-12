<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $fillable = ['content'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    public static function defaults(): array
    {
        return [
            'brand' => [
                'name' => 'Achieve GRC Consultants',
                'short_name' => 'Achieve GRC',
                'suffix' => 'Consultants',
                'mark' => 'AG',
            ],
            'header' => [
                'home_label' => 'Home',
                'frameworks_label' => 'Frameworks',
                'services_label' => 'Services',
                'case_studies_label' => 'Case Studies',
                'insights_label' => 'Insights',
                'about_label' => 'About Us',
                'contact_label' => 'Contact',
                'portal_label' => 'Portal',
                'cta_label' => 'Book a call',
                'home_href' => '/',
                'frameworks_href' => '/frameworks',
                'services_href' => '/services',
                'case_studies_href' => '/case-studies',
                'insights_href' => '/insights',
                'about_href' => '/about-us',
                'contact_href' => '/contact-us',
                'portal_href' => '/admin/login',
                'cta_href' => '/contact-us',
            ],
            'navigation' => [
                'framework_items' => [
                    ['label' => 'Frameworks overview', 'href' => '/frameworks'],
                    ['label' => 'ISO 9001', 'href' => '/frameworks/iso-9001'],
                    ['label' => 'ISO 14001', 'href' => '/frameworks/iso-14001'],
                    ['label' => 'ISO 45001', 'href' => '/frameworks/iso-45001'],
                    ['label' => 'NDIS Practice Standards', 'href' => '/frameworks/ndis-practice-standards'],
                    ['label' => 'Aged Care Quality Standards', 'href' => '/frameworks/aged-care-quality-standards'],
                ],
                'service_items' => [
                    ['label' => 'Services overview', 'href' => '/services'],
                    ['label' => 'Gap Assessment', 'href' => '/services/gap-assessment'],
                    ['label' => 'Risk Documentation', 'href' => '/services/risk-documentation'],
                    ['label' => 'Implementation Support', 'href' => '/services/implementation-support'],
                    ['label' => 'Internal Audit', 'href' => '/services/internal-audit'],
                    ['label' => 'Certification Audit Support', 'href' => '/services/certification-audit-support'],
                    ['label' => 'Ongoing Maintenance', 'href' => '/services/ongoing-maintenance'],
                ],
                'footer_items' => [
                    ['label' => 'Home', 'href' => '/'],
                    ['label' => 'Frameworks', 'href' => '/frameworks'],
                    ['label' => 'Services', 'href' => '/services'],
                    ['label' => 'About Us', 'href' => '/about-us'],
                    ['label' => 'Contact', 'href' => '/contact-us'],
                ],
            ],
            'footer' => [
                'summary' => 'Practical governance, risk, compliance, and audit-readiness systems your team can explain.',
                'navigation_heading' => 'Navigate',
                'tagline' => 'Designed for calm, audit-ready momentum.',
                'copyright' => 'Achieve GRC Consultants. All rights reserved.',
            ],
            'contact' => [
                'email' => 'hello@achievegrc.com',
                'phones' => [
                    ['label' => 'Sydney', 'number' => '(+61) 02 8935 9472'],
                    ['label' => 'Melbourne', 'number' => '(+61) 03 9190 8986'],
                    ['label' => 'Brisbane', 'number' => '(+61) 07 3726 9590'],
                ],
            ],
            'frameworks' => [
                ['title' => 'ISO 9001', 'slug' => 'iso-9001', 'meta' => 'Quality management', 'description' => 'Process control, customer requirements, document control, internal audit, corrective action, and management review.'],
                ['title' => 'ISO 14001', 'slug' => 'iso-14001', 'meta' => 'Environmental management', 'description' => 'Aspects and impacts, legal obligations, operational controls, monitoring, emergency planning, and improvement objectives.'],
                ['title' => 'ISO 45001', 'slug' => 'iso-45001', 'meta' => 'Health and safety management', 'description' => 'Hazards, risk controls, consultation, incidents, competence, contractors, operational controls, and audit evidence.'],
                ['title' => 'NDIS Practice Standards', 'slug' => 'ndis-practice-standards', 'meta' => 'Registration and safeguards', 'description' => 'Policy evidence, participant safeguards, incidents, complaints, risk processes, practice evidence, and readiness mapping.'],
                ['title' => 'Aged Care Quality Standards', 'slug' => 'aged-care-quality-standards', 'meta' => 'Quality review readiness', 'description' => 'Governance, policy refresh, evidence organisation, improvement actions, reviews, and ongoing compliance rhythm.'],
            ],
            'services' => [
                ['title' => 'Gap Assessment', 'slug' => 'gap-assessment', 'description' => 'A structured review of documents, records, controls, and practices against the selected framework.', 'framework_slug' => ''],
                ['title' => 'Risk Documentation', 'slug' => 'risk-documentation', 'description' => 'Clean up risk registers, obligations, controls, action tracking, and the evidence needed to prove control.', 'framework_slug' => ''],
                ['title' => 'Implementation Support', 'slug' => 'implementation-support', 'description' => 'Build the policies, procedures, forms, registers, responsibilities, and review routines.', 'framework_slug' => ''],
                ['title' => 'Internal Audit', 'slug' => 'internal-audit', 'description' => 'Plan and run practical audits that surface findings, owner actions, and closure evidence.', 'framework_slug' => ''],
                ['title' => 'Certification Audit Support', 'slug' => 'certification-audit-support', 'description' => 'Organise evidence packs, brief process owners, support audit activity, and respond to findings.', 'framework_slug' => ''],
                ['title' => 'Ongoing Maintenance', 'slug' => 'ongoing-maintenance', 'description' => 'Keep documents, records, actions, reviews, audits, and evidence current between formal reviews.', 'framework_slug' => ''],
            ],
            'testimonials' => [
                ['quote' => 'Our team could finally see what mattered, who owned it and what evidence proved it.', 'name' => '', 'company' => '', 'role' => ''],
            ],
        ];
    }

    public static function resolvedContent(): array
    {
        if (! Schema::hasTable('site_settings')) {
            return static::defaults();
        }

        $stored = static::query()->first()?->content ?? [];

        $resolved = array_replace_recursive(static::defaults(), $stored);

        foreach (['footer_items'] as $key) {
            if (array_key_exists($key, $stored['navigation'] ?? [])) {
                $resolved['navigation'][$key] = array_values($stored['navigation'][$key] ?? []);
            }
        }

        foreach (['testimonials'] as $key) {
            if (array_key_exists($key, $stored)) {
                $resolved[$key] = array_values($stored[$key] ?? []);
            }
        }

        unset(
            $resolved['frameworks'],
            $resolved['services'],
            $resolved['navigation']['framework_items'],
            $resolved['navigation']['service_items'],
        );

        return $resolved;
    }
}
